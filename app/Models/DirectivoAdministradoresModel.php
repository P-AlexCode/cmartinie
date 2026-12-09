<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoAdministradoresModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function esSuperAdmin(int $usuarioId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT u.es_super_admin
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id
               AND r.clave = 'directivo'
               AND u.activo = 1
               AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $usuarioId]);
        return (int)$stmt->fetchColumn() === 1;
    }

    public function obtenerCuentasAdministrativas(): array
    {
        return $this->db->query(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.username,
                    u.es_super_admin, u.activo, u.ultimo_acceso, u.creado_en,
                    r.clave AS rol_clave, r.nombre AS rol_nombre
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE r.clave IN ('directivo', 'coordinacion_academica')
               AND u.eliminado_en IS NULL
             ORDER BY u.es_super_admin DESC, FIELD(r.clave, 'directivo', 'coordinacion_academica'), u.id ASC"
        )->fetchAll();
    }

    public function crearCuentaAdministrativa(array $d, int $actorId, string $ip): int
    {
        $rolClave = (string)($d['rol_clave'] ?? 'coordinacion_academica');
        if (!in_array($rolClave, ['directivo', 'coordinacion_academica'], true)) {
            throw new RuntimeException('Rol administrativo no válido.');
        }

        $actorEsSuper = $this->esSuperAdmin($actorId);
        if ($rolClave === 'directivo' && !$actorEsSuper) {
            throw new RuntimeException('Solo el Super Administrador puede crear cuentas de Directivo / Administrador.');
        }

        $rolId = $this->obtenerRolId($rolClave);

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO usuarios
                    (rol_id, es_super_admin, nombre, apellidos, correo, username, password_hash, debe_cambiar_password, activo)
                 VALUES
                    (:rol, 0, :nom, :ape, :cor, :usr, :hash, 1, 1)"
            );
            $stmt->execute([
                ':rol'  => $rolId,
                ':nom'  => $d['nombre'],
                ':ape'  => $d['apellidos'],
                ':cor'  => $d['correo'],
                ':usr'  => $d['username'],
                ':hash' => Security::hashPassword($d['password']),
            ]);
            $nuevoId = (int)$this->db->lastInsertId();

            $this->registrarBitacora($actorId, 'alta_' . $rolClave, 'usuarios', $nuevoId, $ip);
            $this->db->commit();
            return $nuevoId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function editarCuentaAdministrativa(int $objetivoId, array $d, int $actorId, string $ip): void
    {
        $actorEsSuper = $this->esSuperAdmin($actorId);
        $objetivo     = $this->obtenerCuentaPorId($objetivoId);

        if (!$objetivo) {
            throw new RuntimeException('La cuenta administrativa seleccionada no existe.');
        }

        $objEsSuper  = (int)$objetivo['es_super_admin'] === 1;
        $rolActual   = (string)$objetivo['rol_clave'];
        $rolDeseado  = (string)($d['rol_clave'] ?? $rolActual);

        if (!in_array($rolDeseado, ['directivo', 'coordinacion_academica'], true)) {
            throw new RuntimeException('Rol administrativo no válido.');
        }

        if ($objEsSuper) {
            if ($objetivoId !== $actorId) {
                throw new RuntimeException('La cuenta del Super Administrador está protegida y solo puede ser editada por su titular.');
            }
            $rolDeseado = 'directivo';
            $d['nueva_password'] = '';
        } elseif ($rolActual === 'directivo') {
            if (!$actorEsSuper && $objetivoId !== $actorId) {
                throw new RuntimeException('Solo el Super Administrador puede modificar otras cuentas de Directivo.');
            }
            if (!$actorEsSuper) {
                $rolDeseado = 'directivo';
            }
        } else {
            if ($rolDeseado === 'directivo' && !$actorEsSuper) {
                throw new RuntimeException('Solo el Super Administrador puede promover una cuenta a Directivo.');
            }
        }

        $nuevoRolId = $this->obtenerRolId($rolDeseado);

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE usuarios
                 SET rol_id = :rol,
                     nombre = :nom,
                     apellidos = :ape,
                     correo = :cor,
                     username = :usr
                 WHERE id = :id AND eliminado_en IS NULL"
            )->execute([
                ':rol' => $nuevoRolId,
                ':nom' => $d['nombre'],
                ':ape' => $d['apellidos'],
                ':cor' => $d['correo'],
                ':usr' => $d['username'],
                ':id'  => $objetivoId,
            ]);

            if (!empty($d['nueva_password']) && !$objEsSuper) {
                $this->db->prepare(
                    "UPDATE usuarios
                     SET password_hash = :hash, debe_cambiar_password = 1
                     WHERE id = :id AND es_super_admin = 0 AND eliminado_en IS NULL"
                )->execute([
                    ':hash' => Security::hashPassword((string)$d['nueva_password']),
                    ':id'   => $objetivoId,
                ]);

                $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :id")
                         ->execute([':id' => $objetivoId]);

                $this->registrarBitacora($actorId, 'restablecer_password_' . $rolDeseado, 'usuarios', $objetivoId, $ip);
            }

            $this->registrarBitacora($actorId, 'editar_' . $rolDeseado, 'usuarios', $objetivoId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function alternarEstadoCuenta(int $objetivoId, int $actorId, string $ip): int
    {
        if ($objetivoId === $actorId) {
            throw new RuntimeException('No puedes desactivar tu propia cuenta administrativa.');
        }

        $objetivo = $this->obtenerCuentaPorId($objetivoId);
        if (!$objetivo) {
            throw new RuntimeException('La cuenta administrativa seleccionada no existe.');
        }

        if ((int)$objetivo['es_super_admin'] === 1) {
            throw new RuntimeException('Operación denegada: el Super Administrador no puede ser desactivado ni eliminado.');
        }

        $actorEsSuper = $this->esSuperAdmin($actorId);
        if ($objetivo['rol_clave'] === 'directivo' && !$actorEsSuper) {
            throw new RuntimeException('Solo el Super Administrador puede desactivar o reactivar a otro Directivo.');
        }

        $nuevoEstado = ((int)$objetivo['activo'] === 1) ? 0 : 1;

        $this->db->prepare(
            "UPDATE usuarios SET activo = :est WHERE id = :id AND es_super_admin = 0 AND eliminado_en IS NULL"
        )->execute([
            ':est' => $nuevoEstado,
            ':id'  => $objetivoId,
        ]);

        if ($nuevoEstado === 0) {
            $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :id")
                     ->execute([':id' => $objetivoId]);
        }

        $evento = ($nuevoEstado === 0 ? 'baja_' : 'reactivar_') . $objetivo['rol_clave'];
        $this->registrarBitacora($actorId, $evento, 'usuarios', $objetivoId, $ip);

        return $nuevoEstado;
    }

    private function obtenerCuentaPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.es_super_admin, u.activo, r.clave AS rol_clave
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id
               AND r.clave IN ('directivo', 'coordinacion_academica')
               AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function obtenerRolId(string $clave): int
    {
        $stmt = $this->db->prepare("SELECT id FROM roles WHERE clave = :cl LIMIT 1");
        $stmt->execute([':cl' => $clave]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Rol {$clave} no encontrado.");
        }
        return (int)$id;
    }

    private function registrarBitacora(int $actorId, string $evento, string $entidad, int $entidadId, string $ip): void
    {
        $this->db->prepare(
            "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
             VALUES (:uid, :ev, :ent, :eid, :ip)"
        )->execute([
            ':uid' => $actorId,
            ':ev'  => $evento,
            ':ent' => $entidad,
            ':eid' => $entidadId,
            ':ip'  => $ip,
        ]);
    }
}