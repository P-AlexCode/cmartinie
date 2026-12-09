<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;
use RuntimeException;
use Throwable;

class DocenteGestionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerFilaRevision(int $docenteId, ?int $cicloId): array
    {
        $sql = "SELECT mg.id AS materia_grupo_id,
                       mg.clave AS materia_clave,
                       mg.nombre AS materia_nombre,
                       mg.grupo_codigo,
                       pt.id AS proyecto_id,
                       pt.nombre AS proyecto_nombre,
                       h.id AS hito_id,
                       h.orden AS hito_orden,
                       h.nombre AS hito_nombre,
                       h.fecha_limite,
                       u.id AS alumno_id,
                       pa.matricula,
                       TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS alumno_nombre,
                       eh.id AS evaluacion_id,
                       COALESCE(eh.estado, 'pendiente') AS estado,
                       eh.nivel_dominio,
                       eh.retroalimentacion,
                       eh.entregado_a_tiempo,
                       eh.evaluado_en
                FROM materias_grupos mg
                INNER JOIN proyectos_transversales pt
                        ON pt.id = mg.proyecto_actual_id
                       AND pt.activo = 1
                       AND pt.eliminado_en IS NULL
                INNER JOIN hitos h
                        ON h.proyecto_id = pt.id
                       AND h.activo = 1
                       AND h.eliminado_en IS NULL
                INNER JOIN inscripciones_clase ic
                        ON ic.materia_grupo_id = mg.id
                       AND ic.activo = 1
                INNER JOIN usuarios u
                        ON u.id = ic.alumno_id
                       AND u.activo = 1
                       AND u.eliminado_en IS NULL
                INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
                LEFT JOIN evaluaciones_hito eh
                       ON eh.hito_id = h.id
                      AND eh.materia_grupo_id = mg.id
                      AND eh.alumno_id = u.id
                WHERE mg.docente_id = :doc
                  AND mg.activo = 1
                  AND mg.eliminado_en IS NULL
                  AND (
                      NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                      OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                  )
                  AND (eh.id IS NULL OR eh.estado IN ('pendiente', 'en_revision', 'con_correcciones'))";

        $params = [':doc' => $docenteId];
        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY (eh.estado = 'con_correcciones') DESC, h.fecha_limite ASC, mg.grupo_codigo ASC, u.apellidos ASC, u.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerProyectosDocente(int $docenteId, ?int $cicloId): array
    {
        $sql = "SELECT DISTINCT
                       mg.id AS materia_grupo_id,
                       mg.nombre AS materia_nombre,
                       mg.grupo_codigo,
                       mg.color_hex,
                       pt.id AS proyecto_id,
                       pt.nombre AS proyecto_nombre,
                       pt.fecha_inicio,
                       pt.fecha_fin,
                       pt.estado,
                       (SELECT COUNT(*)
                        FROM inscripciones_clase ic
                        INNER JOIN usuarios ua ON ua.id = ic.alumno_id AND ua.activo = 1 AND ua.eliminado_en IS NULL
                        WHERE ic.materia_grupo_id = mg.id AND ic.activo = 1) AS total_alumnos
                FROM materias_grupos mg
                INNER JOIN (
                    SELECT materia_grupo_id, proyecto_id FROM clase_proyectos
                    UNION
                    SELECT id AS materia_grupo_id, proyecto_actual_id AS proyecto_id
                    FROM materias_grupos
                    WHERE proyecto_actual_id IS NOT NULL
                ) rel ON rel.materia_grupo_id = mg.id
                INNER JOIN proyectos_transversales pt
                        ON pt.id = rel.proyecto_id
                       AND pt.activo = 1
                       AND pt.eliminado_en IS NULL
                WHERE mg.docente_id = :doc
                  AND mg.activo = 1
                  AND mg.eliminado_en IS NULL";

        $params = [':doc' => $docenteId];
        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY (pt.estado = 'en_curso') DESC, pt.fecha_inicio DESC, mg.grupo_codigo ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $stmtHitos = $this->db->prepare(
            "SELECT h.id, h.orden, h.nombre, h.fecha_limite, h.peso_porcentual,
                    (SELECT COUNT(*) FROM hito_materias hm2 WHERE hm2.hito_id = h.id) AS total_mats_hito,
                    COUNT(CASE WHEN eh.estado = 'aprobada' THEN 1 END) AS aprobadas,
                    COUNT(CASE WHEN eh.estado = 'con_correcciones' THEN 1 END) AS correcciones,
                    AVG(eh.calificacion_100) AS promedio
             FROM hitos h
             LEFT JOIN evaluaciones_hito eh
                    ON eh.hito_id = h.id
                   AND eh.materia_grupo_id = :mg1
             WHERE h.proyecto_id = :pid
               AND h.activo = 1
               AND h.eliminado_en IS NULL
               AND (
                   NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                   OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = :mg2)
               )
             GROUP BY h.id, h.orden, h.nombre, h.fecha_limite, h.peso_porcentual
             ORDER BY h.orden ASC, h.id ASC"
        );

        foreach ($rows as &$row) {
            $stmtHitos->execute([
                ':mg1' => (int)$row['materia_grupo_id'],
                ':mg2' => (int)$row['materia_grupo_id'],
                ':pid' => (int)$row['proyecto_id'],
            ]);
            $hitos = $stmtHitos->fetchAll();

            $totalAl       = (int)$row['total_alumnos'];
            $totalHitos    = count($hitos);
            $totalAprob    = 0;
            $sumaProm      = 0.0;
            $hitosConProm  = 0;
            $hitoActualNum = 1;

            foreach ($hitos as $idx => &$h) {
                $ap = (int)$h['aprobadas'];
                $totalAprob += $ap;
                $h['pct_grupo'] = $totalAl > 0 ? min(100, (int)round(($ap / $totalAl) * 100)) : 0;

                if ($h['promedio'] !== null) {
                    $sumaProm += (float)$h['promedio'];
                    $hitosConProm++;
                }
                if ($totalAl > 0 && $ap >= $totalAl) {
                    $hitoActualNum = min($totalHitos, $idx + 2);
                }
            }
            unset($h);

            $esperadas = $totalAl * $totalHitos;
            $row['hitos']            = $hitos;
            $row['total_hitos']      = $totalHitos;
            $row['hito_actual_num']  = $totalHitos > 0 ? min($hitoActualNum, $totalHitos) : 0;
            $row['avance_pct']       = $esperadas > 0 ? min(100, (int)round(($totalAprob / $esperadas) * 100)) : 0;
            $row['promedio_general'] = $hitosConProm > 0 ? round($sumaProm / $hitosConProm, 1) : null;
        }
        unset($row);

        return $rows;
    }

    public function obtenerHistorialEvaluaciones(int $docenteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT eh.id, eh.materia_grupo_id, eh.hito_id, eh.alumno_id,
                    eh.estado, eh.nivel_dominio, eh.calificacion_100,
                    eh.retroalimentacion, eh.xp_otorgado, eh.evaluado_en, eh.enterado_tutor,
                    mg.nombre AS materia_nombre, mg.grupo_codigo,
                    pt.id AS proyecto_id, pt.nombre AS proyecto_nombre,
                    h.orden AS hito_orden, h.nombre AS hito_nombre,
                    pa.matricula,
                    TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS alumno_nombre
             FROM evaluaciones_hito eh
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             INNER JOIN hitos h ON h.id = eh.hito_id
             INNER JOIN proyectos_transversales pt ON pt.id = h.proyecto_id
             INNER JOIN usuarios u ON u.id = eh.alumno_id
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             WHERE eh.docente_id = :doc
               AND eh.evaluado_en IS NOT NULL
             ORDER BY eh.evaluado_en DESC, eh.id DESC"
        );
        $stmt->execute([':doc' => $docenteId]);
        return $stmt->fetchAll();
    }

    public function obtenerNotificaciones(int $docenteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, categoria, tipo, titulo, mensaje, url_destino, leida, creada_en
             FROM notificaciones
             WHERE usuario_id = :uid
             ORDER BY leida ASC, creada_en DESC, id DESC"
        );
        $stmt->execute([':uid' => $docenteId]);
        return $stmt->fetchAll();
    }

    public function marcarNotificacionLeida(int $notifId, int $docenteId): void
    {
        $this->db->prepare(
            "UPDATE notificaciones SET leida = 1 WHERE id = :id AND usuario_id = :uid"
        )->execute([':id' => $notifId, ':uid' => $docenteId]);
    }

    public function obtenerPerfilDocente(int $docenteId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.foto_url,
                    pd.titulo_academico, pd.clave_empleado,
                    pd.notif_recordatorios, pd.notif_foco_rojo, pd.notif_avisos_tutoria
             FROM usuarios u
             INNER JOIN perfiles_docente pd ON pd.usuario_id = u.id
             WHERE u.id = :uid AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':uid' => $docenteId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function actualizarPerfil(int $docenteId, array $d, string $ip): void
    {
        try {
            $this->db->beginTransaction();

            $sqlUsr = "UPDATE usuarios SET nombre = :nom, apellidos = :ape, correo = :cor";
            $params = [
                ':nom' => $d['nombre'],
                ':ape' => $d['apellidos'],
                ':cor' => $d['correo'],
                ':uid' => $docenteId,
            ];

            if ($d['actualizar_foto']) {
                $sqlUsr .= ", foto_url = :foto";
                $params[':foto'] = $d['foto_url'];
            }
            $sqlUsr .= " WHERE id = :uid";

            $this->db->prepare($sqlUsr)->execute($params);

            $this->db->prepare(
                "UPDATE perfiles_docente SET titulo_academico = :tit WHERE usuario_id = :uid"
            )->execute([
                ':tit' => $d['titulo_academico'],
                ':uid' => $docenteId,
            ]);

            $this->registrarBitacora($docenteId, 'actualizar_perfil_docente', 'usuarios', $docenteId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizarPassword(int $docenteId, string $actual, string $nueva, string $ip): void
    {
        $stmt = $this->db->prepare(
            "SELECT password_hash FROM usuarios WHERE id = :uid AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':uid' => $docenteId]);
        $hash = $stmt->fetchColumn();

        if (!is_string($hash) || !password_verify($actual, $hash)) {
            throw new RuntimeException('La contraseña actual es incorrecta.');
        }

        $this->db->prepare(
            "UPDATE usuarios SET password_hash = :hash, debe_cambiar_password = 0 WHERE id = :uid"
        )->execute([
            ':hash' => Security::hashPassword($nueva),
            ':uid'  => $docenteId,
        ]);

        $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :uid")
                 ->execute([':uid' => $docenteId]);

        $this->registrarBitacora($docenteId, 'cambiar_password', 'usuarios', $docenteId, $ip);
    }

    public function actualizarPreferenciasNotif(int $docenteId, array $prefs, string $ip): void
    {
        $this->db->prepare(
            "UPDATE perfiles_docente
             SET notif_recordatorios = :rec,
                 notif_foco_rojo = :foco,
                 notif_avisos_tutoria = :tut
             WHERE usuario_id = :uid"
        )->execute([
            ':rec'  => (int)$prefs['notif_recordatorios'],
            ':foco' => (int)$prefs['notif_foco_rojo'],
            ':tut'  => (int)$prefs['notif_avisos_tutoria'],
            ':uid'  => $docenteId,
        ]);

        $this->registrarBitacora($docenteId, 'actualizar_preferencias_notif', 'perfiles_docente', $docenteId, $ip);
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