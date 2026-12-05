<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class TutorModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerConfiguracionColegio(): array
    {
        $row = $this->db->query(
            "SELECT c.nombre_institucion, c.cct, c.logo_url, c.ciclo_actual_id,
                    ce.nombre AS ciclo_nombre
             FROM configuracion_colegio c
             LEFT JOIN ciclos_escolares ce ON ce.id = c.ciclo_actual_id
             WHERE c.id = 1
             LIMIT 1"
        )->fetch();

        return $row ?: [
            'nombre_institucion' => 'Colegio Martinie',
            'cct'                => '26PBH0123A',
            'logo_url'           => null,
            'ciclo_actual_id'    => null,
            'ciclo_nombre'       => 'Sin ciclo activo',
        ];
    }

    public function obtenerNotificacionesTopbar(int $tutorId, int $limite = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, alumno_relacionado_id, categoria, tipo, titulo, mensaje, url_destino, leida, creada_en
             FROM notificaciones
             WHERE usuario_id = :uid
             ORDER BY leida ASC, creada_en DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':uid', $tutorId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contarNotificacionesNoLeidas(int $tutorId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notificaciones WHERE usuario_id = :uid AND leida = 0"
        );
        $stmt->execute([':uid' => $tutorId]);
        return (int)$stmt->fetchColumn();
    }

    public function marcarTodasNotificacionesLeidas(int $tutorId): void
    {
        $this->db->prepare(
            "UPDATE notificaciones SET leida = 1 WHERE usuario_id = :uid AND leida = 0"
        )->execute([':uid' => $tutorId]);
    }

    public function obtenerHijosVinculados(int $tutorId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.foto_url,
                    pa.matricula, pa.semestre, pa.grado, pa.grupo_codigo,
                    pa.xp_total, pa.racha_entregas_tiempo,
                    c.nombre AS carrera_nombre,
                    ng.numero_nivel, ng.titulo AS nivel_titulo,
                    (SELECT COUNT(*)
                     FROM evaluaciones_hito eh
                     WHERE eh.alumno_id = u.id
                       AND (eh.estado = 'con_correcciones' OR eh.nivel_dominio = 'Preformal')) AS alertas_academicas
             FROM tutor_alumno ta
             INNER JOIN usuarios u ON u.id = ta.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             INNER JOIN carreras c ON c.id = pa.carrera_id
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE ta.tutor_id = :tid
               AND ta.activo = 1
             ORDER BY u.nombre ASC, u.apellidos ASC"
        );
        $stmt->execute([':tid' => $tutorId]);
        $hijos = $stmt->fetchAll();

        foreach ($hijos as &$h) {
            $h['nombre_completo'] = trim($h['nombre'] . ' ' . $h['apellidos']);
            $h['iniciales']       = mb_strtoupper(
                mb_substr($h['nombre'] ?: 'E', 0, 1) .
                mb_substr($h['apellidos'] ?: ($h['nombre'] ?: 'S'), 0, 1)
            );
            $h['al_corriente']    = (int)$h['alertas_academicas'] === 0;
        }
        unset($h);

        return $hijos;
    }

    public function obtenerResumenAcademicoHijo(int $alumnoId, ?int $cicloId): array
    {
        $sqlHitos = "SELECT COUNT(h.id) AS total_hitos,
                            COUNT(CASE WHEN eh.estado = 'aprobada' THEN 1 END) AS hitos_aprobados,
                            AVG(eh.calificacion_100) AS promedio
                     FROM inscripciones_clase ic
                     INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id
                     INNER JOIN hitos h ON h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1 AND h.eliminado_en IS NULL
                     LEFT JOIN evaluaciones_hito eh
                            ON eh.hito_id = h.id
                           AND eh.materia_grupo_id = mg.id
                           AND eh.alumno_id = ic.alumno_id
                     WHERE ic.alumno_id = :al
                       AND ic.activo = 1
                       AND mg.activo = 1
                       AND mg.eliminado_en IS NULL";
        $params = [':al' => $alumnoId];
        if ($cicloId !== null) {
            $sqlHitos .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $stmt = $this->db->prepare($sqlHitos);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: ['total_hitos' => 0, 'hitos_aprobados' => 0, 'promedio' => null];

        $totalH = (int)$row['total_hitos'];
        $aprobH = (int)$row['hitos_aprobados'];
        $avance = $totalH > 0 ? min(100, (int)round(($aprobH / $totalH) * 100)) : 0;

        $stmtIns = $this->db->prepare("SELECT COUNT(*) FROM alumno_insignias WHERE alumno_id = :al");
        $stmtIns->execute([':al' => $alumnoId]);
        $totalInsignias = (int)$stmtIns->fetchColumn();

        $stmtSinConf = $this->db->prepare(
            "SELECT COUNT(*) FROM evaluaciones_hito
             WHERE alumno_id = :al AND evaluado_en IS NOT NULL AND enterado_tutor = 0"
        );
        $stmtSinConf->execute([':al' => $alumnoId]);
        $pendientesConfirmar = (int)$stmtSinConf->fetchColumn();

        return [
            'total_hitos'          => $totalH,
            'hitos_aprobados'      => $aprobH,
            'avance_pct'           => $avance,
            'promedio'             => $row['promedio'] !== null ? round((float)$row['promedio'], 1) : null,
            'total_insignias'      => $totalInsignias,
            'pendientes_confirmar' => $pendientesConfirmar,
        ];
    }

    public function obtenerEvaluacionesRecientesHijo(int $alumnoId, int $limite = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT eh.id, eh.estado, eh.nivel_dominio, eh.retroalimentacion,
                    eh.xp_otorgado, eh.evaluado_en, eh.enterado_tutor,
                    mg.nombre AS materia_nombre, mg.grupo_codigo,
                    pt.nombre AS proyecto_nombre,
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
             ORDER BY eh.evaluado_en DESC, eh.id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':al', $alumnoId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerComunicadosParaTutor(int $tutorId, int $semestre, string $grupo, int $limite = 4): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, titulo, mensaje, prioridad, fecha_expiracion, creado_en
             FROM comunicados
             WHERE activo = 1
               AND eliminado_en IS NULL
               AND fecha_expiracion >= CURDATE()
               AND audiencia IN ('Toda la Comunidad Escolar', 'Solo Tutores / Padres')
               AND (filtro_semestre IS NULL OR filtro_semestre = :sem)
               AND (filtro_grupo IS NULL OR filtro_grupo = :gpo)
             ORDER BY FIELD(prioridad, 'Alta', 'Normal', 'Baja'), creado_en DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':sem', $semestre, PDO::PARAM_INT);
        $stmt->bindValue(':gpo', $grupo, PDO::PARAM_STR);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        $avisos = $stmt->fetchAll();

        if (!empty($avisos)) {
            $stmtLec = $this->db->prepare(
                "INSERT IGNORE INTO comunicado_lecturas (comunicado_id, usuario_id) VALUES (:cid, :uid)"
            );
            foreach ($avisos as $av) {
                $stmtLec->execute([':cid' => (int)$av['id'], ':uid' => $tutorId]);
            }
        }

        return $avisos;
    }

    public function obtenerProyectosHijo(int $alumnoId, ?int $cicloId): array
    {
        $sql = "SELECT DISTINCT
                       mg.id AS materia_grupo_id,
                       mg.nombre AS materia_nombre,
                       mg.grupo_codigo,
                       TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre,
                       pt.id AS proyecto_id,
                       pt.nombre AS proyecto_nombre,
                       pt.fecha_inicio,
                       pt.fecha_fin,
                       pt.estado
                FROM inscripciones_clase ic
                INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id
                INNER JOIN usuarios ud ON ud.id = mg.docente_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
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
                WHERE ic.alumno_id = :al
                  AND ic.activo = 1
                  AND mg.activo = 1
                  AND mg.eliminado_en IS NULL";

        $params = [':al' => $alumnoId];
        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY (pt.estado = 'en_curso') DESC, pt.fecha_inicio DESC, mg.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $stmtHitos = $this->db->prepare(
            "SELECT h.id, h.orden, h.nombre, h.fecha_limite,
                    eh.id AS evaluacion_id, eh.estado, eh.nivel_dominio,
                    eh.calificacion_100, eh.retroalimentacion, eh.evaluado_en, eh.enterado_tutor
             FROM hitos h
             LEFT JOIN evaluaciones_hito eh
                    ON eh.hito_id = h.id
                   AND eh.materia_grupo_id = :mg
                   AND eh.alumno_id = :al
             WHERE h.proyecto_id = :pid
               AND h.activo = 1
               AND h.eliminado_en IS NULL
             ORDER BY h.orden ASC, h.id ASC"
        );

        foreach ($rows as &$row) {
            $stmtHitos->execute([
                ':mg'  => (int)$row['materia_grupo_id'],
                ':al'  => $alumnoId,
                ':pid' => (int)$row['proyecto_id'],
            ]);
            $hitos = $stmtHitos->fetchAll();

            $aprobados = 0;
            $sumaCal   = 0.0;
            $cntCal    = 0;
            $faseAct   = 1;

            foreach ($hitos as $idx => $h) {
                if ($h['estado'] === 'aprobada') {
                    $aprobados++;
                    $faseAct = min(count($hitos), $idx + 2);
                }
                if ($h['calificacion_100'] !== null) {
                    $sumaCal += (float)$h['calificacion_100'];
                    $cntCal++;
                }
            }

            $totalH = count($hitos);
            $row['hitos']           = $hitos;
            $row['total_hitos']     = $totalH;
            $row['hitos_aprobados'] = $aprobados;
            $row['fase_actual_num'] = $totalH > 0 ? min($faseAct, $totalH) : 0;
            $row['avance_pct']      = $totalH > 0 ? min(100, (int)round(($aprobados / $totalH) * 100)) : 0;
            $row['promedio']        = $cntCal > 0 ? round($sumaCal / $cntCal, 1) : null;
        }
        unset($row);

        return $rows;
    }

    public function confirmarEnteradoEvaluacion(int $evaluacionId, int $tutorId, string $tutorNombre, string $ip): void
    {
        $stmt = $this->db->prepare(
            "SELECT eh.id, eh.docente_id, eh.alumno_id, eh.enterado_tutor,
                    h.nombre AS hito_nombre,
                    mg.nombre AS materia_nombre, mg.grupo_codigo,
                    TRIM(CONCAT(ua.nombre, ' ', ua.apellidos)) AS alumno_nombre
             FROM evaluaciones_hito eh
             INNER JOIN tutor_alumno ta
                     ON ta.alumno_id = eh.alumno_id
                    AND ta.tutor_id = :tid
                    AND ta.activo = 1
             INNER JOIN hitos h ON h.id = eh.hito_id
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             INNER JOIN usuarios ua ON ua.id = eh.alumno_id
             WHERE eh.id = :eid
             LIMIT 1"
        );
        $stmt->execute([
            ':tid' => $tutorId,
            ':eid' => $evaluacionId,
        ]);
        $eval = $stmt->fetch();

        if (!$eval) {
            throw new RuntimeException('No tienes autorización para confirmar esta evaluación.');
        }

        if ((int)$eval['enterado_tutor'] === 1) {
            return;
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE evaluaciones_hito
                 SET enterado_tutor = 1,
                     enterado_tutor_por = :tid,
                     enterado_tutor_en = NOW()
                 WHERE id = :eid"
            )->execute([
                ':tid' => $tutorId,
                ':eid' => $evaluacionId,
            ]);

            $stmtPrefDoc = $this->db->prepare(
                "SELECT notif_avisos_tutoria FROM perfiles_docente WHERE usuario_id = :doc LIMIT 1"
            );
            $stmtPrefDoc->execute([':doc' => (int)$eval['docente_id']]);

            if ((int)$stmtPrefDoc->fetchColumn() === 1) {
                $msgDoc = "{$tutorNombre} confirmó de enterado la evaluación de {$eval['alumno_nombre']} en {$eval['hito_nombre']} ({$eval['materia_nombre']} - Gpo {$eval['grupo_codigo']}).";
                $this->db->prepare(
                    "INSERT INTO notificaciones (usuario_id, alumno_relacionado_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                     VALUES (:doc, :al, 'evaluaciones', 'visita_tutor', 'Confirmación de Enterado Familiar', :msg, '/docente/historial', 0)"
                )->execute([
                    ':doc' => (int)$eval['docente_id'],
                    ':al'  => (int)$eval['alumno_id'],
                    ':msg' => mb_substr($msgDoc, 0, 255),
                ]);
            }

            $this->db->prepare(
                "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
                 VALUES (:uid, 'confirmar_enterado_tutor', 'evaluaciones_hito', :eid, :ip)"
            )->execute([
                ':uid' => $tutorId,
                ':eid' => $evaluacionId,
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
}