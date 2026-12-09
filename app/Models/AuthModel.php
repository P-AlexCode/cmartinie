<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;
use Throwable;

class AuthModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function buscarParaLogin(string $rolTab, string $identificador): ?array
    {
        $idLimpio = trim($identificador);

        if ($rolTab === 'alumno') {
            $sql = "SELECT u.id, u.nombre, u.apellidos, u.correo, u.password_hash, u.foto_url, u.activo,
                           u.tema_oscuro, u.debe_cambiar_password, u.es_super_admin,
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           pa.matricula AS identificador_visible
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
                    WHERE r.clave = 'alumno'
                      AND pa.matricula = :id
                      AND u.eliminado_en IS NULL
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $idLimpio]);
            return $stmt->fetch() ?: null;
        }

        if ($rolTab === 'docente') {
            $soloDigitos = preg_match('/^\d+$/', $idLimpio) === 1;
            $conPrefijo  = $soloDigitos ? ('EMP-' . $idLimpio) : $idLimpio;
            $sinGuion    = strtoupper(str_replace(['-', ' '], '', $idLimpio));

            $sql = "SELECT u.id, u.nombre, u.apellidos, u.correo, u.password_hash, u.foto_url, u.activo,
                           u.tema_oscuro, u.debe_cambiar_password, u.es_super_admin,
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           pd.clave_empleado AS identificador_visible, pd.titulo_academico
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    INNER JOIN perfiles_docente pd ON pd.usuario_id = u.id
                    WHERE r.clave = 'docente'
                      AND (
                          UPPER(pd.clave_empleado) = UPPER(:id_exacto)
                          OR UPPER(pd.clave_empleado) = UPPER(:id_prefijo)
                          OR REPLACE(UPPER(pd.clave_empleado), '-', '') = :id_compacto
                      )
                      AND u.eliminado_en IS NULL
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_exacto'   => $idLimpio,
                ':id_prefijo'  => $conPrefijo,
                ':id_compacto' => $sinGuion,
            ]);
            return $stmt->fetch() ?: null;
        }

        if ($rolTab === 'directivo') {
            $sql = "SELECT u.id, u.nombre, u.apellidos, u.correo, u.username, u.password_hash, u.foto_url, u.activo,
                           u.tema_oscuro, u.debe_cambiar_password, u.es_super_admin,
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           COALESCE(NULLIF(u.username, ''), u.correo) AS identificador_visible
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    WHERE r.clave IN ('directivo', 'coordinacion_academica')
                      AND (LOWER(u.correo) = LOWER(:id_correo) OR LOWER(u.username) = LOWER(:id_user))
                      AND u.eliminado_en IS NULL
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_correo' => $idLimpio,
                ':id_user'   => $idLimpio,
            ]);
            return $stmt->fetch() ?: null;
        }

        if ($rolTab === 'tutor') {
            $soloDigitos = preg_match('/^\d+$/', $idLimpio) === 1;
            $conPrefijo  = $soloDigitos ? ('FAM-' . $idLimpio) : $idLimpio;
            $sinGuion    = strtoupper(str_replace(['-', ' '], '', $idLimpio));

            $sql = "SELECT DISTINCT u.id, u.nombre, u.apellidos, u.correo, u.password_hash, u.foto_url, u.activo,
                           u.tema_oscuro, u.debe_cambiar_password, u.es_super_admin,
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           pt.folio_familiar AS identificador_visible
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    INNER JOIN perfiles_tutor pt ON pt.usuario_id = u.id
                    LEFT JOIN tutor_alumno ta ON ta.tutor_id = u.id AND ta.activo = 1
                    LEFT JOIN perfiles_alumno pa ON pa.usuario_id = ta.alumno_id
                    WHERE r.clave = 'tutor'
                      AND (
                          UPPER(pt.folio_familiar) = UPPER(:id_folio)
                          OR UPPER(pt.folio_familiar) = UPPER(:id_prefijo)
                          OR REPLACE(UPPER(pt.folio_familiar), '-', '') = :id_compacto
                          OR UPPER(pa.curp) = UPPER(:id_curp)
                      )
                      AND u.eliminado_en IS NULL
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_folio'    => $idLimpio,
                ':id_prefijo'  => $conPrefijo,
                ':id_compacto' => $sinGuion,
                ':id_curp'     => $idLimpio,
            ]);
            return $stmt->fetch() ?: null;
        }

        return null;
    }

    public function consumirCookieRemember(string $cookieVal, string $ip): ?array
    {
        $partes = explode(':', $cookieVal, 2);
        if (count($partes) !== 2) {
            return null;
        }

        [$selector, $validator] = $partes;
        if (!preg_match('/^[a-f0-9]{24}$/i', $selector) || !preg_match('/^[a-f0-9]{64}$/i', $validator)) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT sr.id AS sesion_id, sr.usuario_id, sr.validator_hash,
                    u.nombre, u.apellidos, u.correo, u.username, u.foto_url,
                    u.tema_oscuro, u.debe_cambiar_password, u.es_super_admin,
                    r.clave AS rol_clave, r.nombre AS rol_nombre,
                    pd.titulo_academico, pd.clave_empleado,
                    pa.matricula, pt.folio_familiar
             FROM sesiones_recordadas sr
             INNER JOIN usuarios u ON u.id = sr.usuario_id
             INNER JOIN roles r ON r.id = u.rol_id
             LEFT JOIN perfiles_docente pd ON pd.usuario_id = u.id
             LEFT JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             LEFT JOIN perfiles_tutor pt ON pt.usuario_id = u.id
             WHERE sr.selector = :sel
               AND sr.activo = 1
               AND sr.expira_en >= NOW()
               AND u.activo = 1
               AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':sel' => $selector]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $calcHash = hash('sha256', $validator);
        if (!hash_equals((string)$row['validator_hash'], $calcHash)) {
            $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE id = :id")
                     ->execute([':id' => (int)$row['sesion_id']]);
            return null;
        }

        $nuevoValidator = bin2hex(random_bytes(32));
        $this->db->prepare(
            "UPDATE sesiones_recordadas
             SET validator_hash = :vh, expira_en = DATE_ADD(NOW(), INTERVAL 15 DAY)
             WHERE id = :id"
        )->execute([
            ':vh' => hash('sha256', $nuevoValidator),
            ':id' => (int)$row['sesion_id'],
        ]);

        $this->registrarAccesoExitoso((int)$row['usuario_id'], $ip);

        $identificador = match ($row['rol_clave']) {
            'alumno'  => (string)($row['matricula'] ?? $row['correo']),
            'docente' => (string)($row['clave_empleado'] ?? $row['correo']),
            'tutor'   => (string)($row['folio_familiar'] ?? $row['correo']),
            default   => (string)(!empty($row['username']) ? $row['username'] : $row['correo']),
        };

        return [
            'usuario'      => [
                'id'                    => (int)$row['usuario_id'],
                'nombre_completo'       => trim(($row['titulo_academico'] ?? '') . ' ' . $row['nombre'] . ' ' . $row['apellidos']),
                'correo'                => $row['correo'],
                'foto_url'              => $row['foto_url'],
                'rol_clave'             => $row['rol_clave'],
                'rol_nombre'            => $row['rol_nombre'],
                'identificador'         => $identificador,
                'es_super_admin'        => (int)($row['es_super_admin'] ?? 0) === 1,
                'tema_oscuro'           => (int)$row['tema_oscuro'] === 1,
                'debe_cambiar_password' => (int)$row['debe_cambiar_password'] === 1,
            ],
            'nueva_cookie' => $selector . ':' . $nuevoValidator,
        ];
    }

    public function actualizarPasswordObligatorio(int $usuarioId, string $nuevaPassword, string $ip): void
    {
        $this->db->prepare(
            "UPDATE usuarios
             SET password_hash = :hash, debe_cambiar_password = 0
             WHERE id = :uid AND eliminado_en IS NULL"
        )->execute([
            ':hash' => Security::hashPassword($nuevaPassword),
            ':uid'  => $usuarioId,
        ]);

        $this->revocarTokensUsuario($usuarioId);

        $this->db->prepare(
            "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
             VALUES (:uid, 'cambio_password_obligatorio', 'usuarios', :eid, :ip)"
        )->execute([
            ':uid' => $usuarioId,
            ':eid' => $usuarioId,
            ':ip'  => $ip,
        ]);
    }

    public function actualizarTemaOscuro(int $usuarioId, bool $oscuro): void
    {
        $this->db->prepare(
            "UPDATE usuarios SET tema_oscuro = :t WHERE id = :uid AND eliminado_en IS NULL"
        )->execute([
            ':t'   => $oscuro ? 1 : 0,
            ':uid' => $usuarioId,
        ]);
    }

    public function buscarDirectivoParaRecuperacion(string $identificador): ?array
    {
        $idLimpio = trim($identificador);
        $sql = "SELECT u.id, u.nombre, u.apellidos, u.correo, u.username
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE r.clave = 'directivo'
                  AND u.activo = 1
                  AND u.eliminado_en IS NULL
                  AND (LOWER(u.correo) = LOWER(:cor) OR LOWER(u.username) = LOWER(:usr))
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cor' => $idLimpio,
            ':usr' => $idLimpio,
        ]);
        return $stmt->fetch() ?: null;
    }

    public function excedioLimiteRecuperacion(int $usuarioId, string $ip): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM password_resets
             WHERE (usuario_id = :uid OR ip_address = :ip)
               AND creado_en >= (NOW() - INTERVAL 30 MINUTE)"
        );
        $stmt->execute([':uid' => $usuarioId, ':ip' => $ip]);
        return (int)$stmt->fetchColumn() >= 3;
    }

    public function crearTokenRecuperacion(int $usuarioId, string $ip): string
    {
        $tokenPlano = bin2hex(random_bytes(32));
        $tokenHash  = hash('sha256', $tokenPlano);

        $this->db->prepare(
            "UPDATE password_resets SET usado = 1 WHERE usuario_id = :uid AND usado = 0"
        )->execute([':uid' => $usuarioId]);

        $this->db->prepare(
            "INSERT INTO password_resets (usuario_id, token_hash, expira_en, usado, ip_address)
             VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE), 0, :ip)"
        )->execute([
            ':uid'  => $usuarioId,
            ':hash' => $tokenHash,
            ':ip'   => $ip,
        ]);

        return $tokenPlano;
    }

    public function validarTokenRecuperacion(string $tokenPlano): ?array
    {
        $tokenLimpio = trim($tokenPlano);
        if (!preg_match('/^[a-f0-9]{64}$/i', $tokenLimpio)) {
            return null;
        }

        $tokenHash = hash('sha256', strtolower($tokenLimpio));
        $stmt = $this->db->prepare(
            "SELECT pr.id AS reset_id, pr.usuario_id, u.nombre, u.apellidos, u.correo
             FROM password_resets pr
             INNER JOIN usuarios u ON u.id = pr.usuario_id
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE pr.token_hash = :hash
               AND pr.usado = 0
               AND pr.expira_en >= NOW()
               AND r.clave = 'directivo'
               AND u.activo = 1
               AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':hash' => $tokenHash]);
        return $stmt->fetch() ?: null;
    }

    public function completarRestablecimiento(int $resetId, int $usuarioId, string $nuevaPassword, string $ip): void
    {
        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE usuarios
                 SET password_hash = :hash, debe_cambiar_password = 0
                 WHERE id = :uid"
            )->execute([
                ':hash' => Security::hashPassword($nuevaPassword),
                ':uid'  => $usuarioId,
            ]);

            $this->db->prepare(
                "UPDATE password_resets SET usado = 1 WHERE id = :rid OR usuario_id = :uid"
            )->execute([
                ':rid' => $resetId,
                ':uid' => $usuarioId,
            ]);

            $this->revocarTokensUsuario($usuarioId);

            $this->db->prepare(
                "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
                 VALUES (:uid, 'recuperacion_password_directivo', 'usuarios', :eid, :ip)"
            )->execute([
                ':uid' => $usuarioId,
                ':eid' => $usuarioId,
                ':ip'  => $ip,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function estaBloqueado(string $identificador, string $ip): bool
    {
        $stmtId = $this->db->prepare(
            "SELECT COUNT(*) FROM intentos_login
             WHERE identificador = :id
               AND exitoso = 0
               AND creado_en >= (NOW() - INTERVAL 15 MINUTE)"
        );
        $stmtId->execute([':id' => mb_strtolower(trim($identificador))]);
        if ((int)$stmtId->fetchColumn() >= 5) {
            return true;
        }

        $stmtIp = $this->db->prepare(
            "SELECT COUNT(*) FROM intentos_login
             WHERE ip_address = :ip
               AND exitoso = 0
               AND creado_en >= (NOW() - INTERVAL 15 MINUTE)"
        );
        $stmtIp->execute([':ip' => $ip]);
        return (int)$stmtIp->fetchColumn() >= 30;
    }

    public function registrarIntento(string $rolTab, string $identificador, string $ip, bool $exitoso): void
    {
        $sql = "INSERT INTO intentos_login (rol_intentado, identificador, ip_address, exitoso)
                VALUES (:rol, :id, :ip, :ok)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':rol' => $rolTab,
            ':id'  => mb_strtolower(trim($identificador)),
            ':ip'  => $ip,
            ':ok'  => $exitoso ? 1 : 0,
        ]);
    }

    public function registrarAccesoExitoso(int $usuarioId, string $ip): void
    {
        $this->db->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id")
                 ->execute([':id' => $usuarioId]);

        $this->db->prepare(
            "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
             VALUES (:uid, 'login_exitoso', 'usuarios', :eid, :ip)"
        )->execute([
            ':uid' => $usuarioId,
            ':eid' => $usuarioId,
            ':ip'  => $ip,
        ]);
    }

    public function crearTokenRecordar(int $usuarioId): string
    {
        $selector  = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $hash      = hash('sha256', $validator);

        $sql = "INSERT INTO sesiones_recordadas (usuario_id, selector, validator_hash, expira_en)
                VALUES (:uid, :sel, :hash, DATE_ADD(NOW(), INTERVAL 15 DAY))";
        $this->db->prepare($sql)->execute([
            ':uid'  => $usuarioId,
            ':sel'  => $selector,
            ':hash' => $hash,
        ]);

        return $selector . ':' . $validator;
    }

    public function revocarTokensUsuario(int $usuarioId): void
    {
        $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :uid")
                 ->execute([':uid' => $usuarioId]);
    }
}