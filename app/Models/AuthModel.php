<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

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
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           pa.matricula AS identificador_visible
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
                    WHERE r.clave = 'alumno'
                      AND pa.matricula = :id
                      AND u.eliminado_en IS NULL
                    LIMIT 1";
        } elseif ($rolTab === 'docente') {
            $sql = "SELECT u.id, u.nombre, u.apellidos, u.correo, u.password_hash, u.foto_url, u.activo,
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           pd.clave_empleado AS identificador_visible, pd.titulo_academico
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    INNER JOIN perfiles_docente pd ON pd.usuario_id = u.id
                    WHERE r.clave = 'docente'
                      AND UPPER(pd.clave_empleado) = UPPER(:id)
                      AND u.eliminado_en IS NULL
                    LIMIT 1";
        } elseif ($rolTab === 'directivo') {
            $sql = "SELECT u.id, u.nombre, u.apellidos, u.correo, u.password_hash, u.foto_url, u.activo,
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           u.correo AS identificador_visible
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    WHERE r.clave IN ('directivo', 'coordinacion_academica')
                      AND LOWER(u.correo) = LOWER(:id)
                      AND u.eliminado_en IS NULL
                    LIMIT 1";
        } elseif ($rolTab === 'tutor') {
            $sql = "SELECT DISTINCT u.id, u.nombre, u.apellidos, u.correo, u.password_hash, u.foto_url, u.activo,
                           r.clave AS rol_clave, r.nombre AS rol_nombre,
                           pt.folio_familiar AS identificador_visible
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    INNER JOIN perfiles_tutor pt ON pt.usuario_id = u.id
                    LEFT JOIN tutor_alumno ta ON ta.tutor_id = u.id AND ta.activo = 1
                    LEFT JOIN perfiles_alumno pa ON pa.usuario_id = ta.alumno_id
                    WHERE r.clave = 'tutor'
                      AND (UPPER(pt.folio_familiar) = UPPER(:id_folio) OR UPPER(pa.curp) = UPPER(:id_curp))
                      AND u.eliminado_en IS NULL
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_folio' => $idLimpio,
                ':id_curp'  => $idLimpio,
            ]);
            return $stmt->fetch() ?: null;
        } else {
            return null;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idLimpio]);
        return $stmt->fetch() ?: null;
    }

    public function estaBloqueado(string $identificador, string $ip): bool
    {
        $sql = "SELECT COUNT(*) FROM intentos_login
                WHERE (identificador = :id OR ip_address = :ip)
                  AND exitoso = 0
                  AND creado_en >= (NOW() - INTERVAL 15 MINUTE)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id' => mb_strtolower(trim($identificador)),
            ':ip' => $ip,
        ]);
        return (int)$stmt->fetchColumn() >= 5;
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