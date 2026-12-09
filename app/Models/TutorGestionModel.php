<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;
use RuntimeException;
use Throwable;

class TutorGestionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerHistorialHijo(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT eh.id, eh.estado, eh.nivel_dominio, eh.calificacion_100,
                    eh.retroalimentacion, eh.xp_otorgado, eh.evaluado_en,
                    eh.enterado_tutor, eh.enterado_tutor_en,
                    mg.nombre AS materia_nombre, mg.grupo_codigo,
                    pt.nombre AS proyecto_nombre, pt.estado AS proyecto_estado,
                    h.orden AS hito_orden, h.nombre AS hito_nombre,
                    TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre
             FROM evaluaciones_hito eh
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             INNER JOIN hitos h ON h.id = eh.hito_id
             INNER JOIN proyectos_transversales pt ON pt.id = h.proyecto_id
             INNER JOIN usuarios ud ON ud.id = eh.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = ud.id
             WHERE eh.alumno_id = :al
               AND eh.evaluado_en IS NOT NULL
             ORDER BY eh.evaluado_en DESC, eh.id DESC"
        );
        $stmt->execute([':al' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public function obtenerNotificacionesTutor(int $tutorId): array
    {
        $stmt = $this->db->prepare(
            "SELECT n.id, n.alumno_relacionado_id, n.categoria, n.tipo,
                    n.titulo, n.mensaje, n.url_destino, n.leida, n.creada_en,
                    TRIM(CONCAT(ua.nombre, ' ', ua.apellidos)) AS alumno_nombre,
                    pa.matricula AS alumno_matricula
             FROM notificaciones n
             LEFT JOIN usuarios ua ON ua.id = n.alumno_relacionado_id
             LEFT JOIN perfiles_alumno pa ON pa.usuario_id = n.alumno_relacionado_id
             WHERE n.usuario_id = :uid
             ORDER BY n.leida ASC, n.creada_en DESC, n.id DESC"
        );
        $stmt->execute([':uid' => $tutorId]);
        return $stmt->fetchAll();
    }

    public function marcarNotificacionLeida(int $notifId, int $tutorId): void
    {
        $this->db->prepare(
            "UPDATE notificaciones SET leida = 1 WHERE id = :id AND usuario_id = :uid"
        )->execute([
            ':id'  => $notifId,
            ':uid' => $tutorId,
        ]);
    }

    public function obtenerPerfilTutor(int $tutorId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.foto_url,
                    pt.folio_familiar, pt.telefono
             FROM usuarios u
             INNER JOIN perfiles_tutor pt ON pt.usuario_id = u.id
             WHERE u.id = :uid AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':uid' => $tutorId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function actualizarPerfil(int $tutorId, array $d, string $ip): void
    {
        try {
            $this->db->beginTransaction();

            $sql = "UPDATE usuarios SET nombre = :nom, apellidos = :ape, correo = :cor";
            $params = [
                ':nom' => $d['nombre'],
                ':ape' => $d['apellidos'],
                ':cor' => $d['correo'],
                ':uid' => $tutorId,
            ];

            if ($d['actualizar_foto']) {
                $sql .= ", foto_url = :foto";
                $params[':foto'] = $d['foto_url'];
            }
            $sql .= " WHERE id = :uid";

            $this->db->prepare($sql)->execute($params);

            $this->db->prepare(
                "UPDATE perfiles_tutor SET telefono = :tel WHERE usuario_id = :uid"
            )->execute([
                ':tel' => $d['telefono'],
                ':uid' => $tutorId,
            ]);

            $this->registrarBitacora($tutorId, 'actualizar_perfil_tutor', 'usuarios', $tutorId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizarPassword(int $tutorId, string $actual, string $nueva, string $ip): void
    {
        $stmt = $this->db->prepare(
            "SELECT password_hash FROM usuarios WHERE id = :uid AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':uid' => $tutorId]);
        $hash = $stmt->fetchColumn();

        if (!is_string($hash) || !password_verify($actual, $hash)) {
            throw new RuntimeException('La contraseña actual es incorrecta.');
        }

        $this->db->prepare(
            "UPDATE usuarios SET password_hash = :hash, debe_cambiar_password = 0 WHERE id = :uid"
        )->execute([
            ':hash' => Security::hashPassword($nueva),
            ':uid'  => $tutorId,
        ]);

        $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :uid")
                 ->execute([':uid' => $tutorId]);

        $this->registrarBitacora($tutorId, 'cambiar_password', 'usuarios', $tutorId, $ip);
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