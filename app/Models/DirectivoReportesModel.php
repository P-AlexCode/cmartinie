<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class DirectivoReportesModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCiclosDisponibles(): array
    {
        return $this->db->query(
            "SELECT id, nombre, nombre_corto, es_actual, cerrado
             FROM ciclos_escolares
             WHERE eliminado_en IS NULL
               AND (habilitado_busquedas = 1 OR es_actual = 1)
             ORDER BY es_actual DESC, anio DESC, fecha_inicio DESC"
        )->fetchAll();
    }

    public function obtenerCarrerasActivas(): array
    {
        return $this->db->query(
            "SELECT id, nombre
             FROM carreras
             WHERE activo = 1 AND eliminado_en IS NULL
             ORDER BY es_tronco_comun DESC, nombre ASC"
        )->fetchAll();
    }

    public function obtenerReporteAlumnos(?int $cicloId): array
    {
        $filtroCiclo = $cicloId !== null ? "AND mg.ciclo_id = :cid" : "";

        $sql = "SELECT u.id,
                       pa.matricula,
                       TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                       c.nombre AS carrera_nombre,
                       pa.semestre,
                       pa.grupo_codigo,
                       pa.xp_total,
                       ng.numero_nivel,
                       ng.titulo AS nivel_titulo,
                       COALESCE(ev.total_evals, 0) AS total_evals,
                       COALESCE(ev.aprobadas, 0) AS aprobadas,
                       COALESCE(ev.preformales, 0) AS preformales,
                       ev.promedio
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
                INNER JOIN carreras c ON c.id = pa.carrera_id
                INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
                LEFT JOIN (
                    SELECT eh.alumno_id,
                           COUNT(*) AS total_evals,
                           SUM(CASE WHEN eh.estado = 'aprobada' THEN 1 ELSE 0 END) AS aprobadas,
                           SUM(CASE WHEN eh.nivel_dominio = 'Preformal' THEN 1 ELSE 0 END) AS preformales,
                           CASE
                               WHEN SUM(h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1))) > 0
                               THEN SUM(eh.calificacion_100 * (h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1))))
                                    / SUM(h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1)))
                               ELSE AVG(eh.calificacion_100)
                           END AS promedio
                    FROM evaluaciones_hito eh
                    INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
                    INNER JOIN hitos h ON h.id = eh.hito_id AND h.activo = 1 AND h.eliminado_en IS NULL
                    LEFT JOIN (
                        SELECT hito_id, COUNT(*) AS cnt
                        FROM hito_materias
                        GROUP BY hito_id
                    ) hmc ON hmc.hito_id = h.id
                    WHERE eh.calificacion_100 IS NOT NULL
                      AND (
                          hmc.cnt IS NULL
                          OR EXISTS (
                              SELECT 1 FROM hito_materias hm1
                              WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id
                          )
                      )
                      {$filtroCiclo}
                    GROUP BY eh.alumno_id
                ) ev ON ev.alumno_id = u.id
                WHERE r.clave = 'alumno'
                  AND u.activo = 1
                  AND u.eliminado_en IS NULL
                ORDER BY (ev.promedio IS NULL) ASC, ev.promedio DESC, pa.semestre ASC, pa.grupo_codigo ASC, u.nombre ASC";

        $stmt = $this->db->prepare($sql);
        if ($cicloId !== null) {
            $stmt->bindValue(':cid', $cicloId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerReporteMaterias(?int $cicloId): array
    {
        $filtroCiclo = $cicloId !== null ? "AND mg.ciclo_id = :cid" : "";

        $sql = "SELECT mg.id,
                       mg.clave,
                       mg.nombre AS materia_nombre,
                       c.nombre AS carrera_nombre,
                       mg.semestre,
                       mg.grupo_codigo,
                       TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS docente_nombre,
                       COALESCE(ins.total_alumnos, 0) AS total_alumnos,
                       COALESCE(ev.total_evals, 0) AS total_evals,
                       COALESCE(ev.preformales, 0) AS preformales,
                       ev.promedio
                FROM materias_grupos mg
                INNER JOIN carreras c ON c.id = mg.carrera_id
                INNER JOIN usuarios u ON u.id = mg.docente_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
                LEFT JOIN (
                    SELECT materia_grupo_id, COUNT(*) AS total_alumnos
                    FROM inscripciones_clase
                    WHERE activo = 1
                    GROUP BY materia_grupo_id
                ) ins ON ins.materia_grupo_id = mg.id
                LEFT JOIN (
                    SELECT eh.materia_grupo_id,
                           COUNT(*) AS total_evals,
                           SUM(CASE WHEN eh.nivel_dominio = 'Preformal' THEN 1 ELSE 0 END) AS preformales,
                           CASE
                               WHEN SUM(h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1))) > 0
                               THEN SUM(eh.calificacion_100 * (h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1))))
                                    / SUM(h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1)))
                               ELSE AVG(eh.calificacion_100)
                           END AS promedio
                    FROM evaluaciones_hito eh
                    INNER JOIN hitos h ON h.id = eh.hito_id AND h.activo = 1 AND h.eliminado_en IS NULL
                    LEFT JOIN (
                        SELECT hito_id, COUNT(*) AS cnt
                        FROM hito_materias
                        GROUP BY hito_id
                    ) hmc ON hmc.hito_id = h.id
                    WHERE eh.calificacion_100 IS NOT NULL
                      AND (
                          hmc.cnt IS NULL
                          OR EXISTS (
                              SELECT 1 FROM hito_materias hm1
                              WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = eh.materia_grupo_id
                          )
                      )
                    GROUP BY eh.materia_grupo_id
                ) ev ON ev.materia_grupo_id = mg.id
                WHERE mg.activo = 1
                  AND mg.eliminado_en IS NULL
                  {$filtroCiclo}
                ORDER BY (ev.promedio IS NULL) ASC, ev.promedio DESC, mg.semestre ASC, mg.grupo_codigo ASC, mg.nombre ASC";

        $stmt = $this->db->prepare($sql);
        if ($cicloId !== null) {
            $stmt->bindValue(':cid', $cicloId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerReporteProyectos(?int $cicloId): array
    {
        $filtroCiclo = $cicloId !== null ? "AND pt.ciclo_id = :cid" : "";

        $sql = "SELECT pt.id,
                       pt.nombre AS proyecto_nombre,
                       pt.semestre,
                       pt.fecha_inicio,
                       pt.fecha_fin,
                       pt.estado,
                       TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS docente_nombre,
                       COALESCE(car.carreras_txt, 'General') AS carreras_txt,
                       COALESCE(ht.total_hitos, 0) AS total_hitos,
                       COALESCE(ev.total_evals, 0) AS total_evals,
                       COALESCE(ev.aprobadas, 0) AS aprobadas,
                       ev.promedio
                FROM proyectos_transversales pt
                INNER JOIN usuarios u ON u.id = pt.docente_responsable_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = pt.docente_responsable_id
                LEFT JOIN (
                    SELECT pc.proyecto_id, GROUP_CONCAT(c.nombre ORDER BY c.nombre SEPARATOR ', ') AS carreras_txt
                    FROM proyecto_carreras pc
                    INNER JOIN carreras c ON c.id = pc.carrera_id
                    GROUP BY pc.proyecto_id
                ) car ON car.proyecto_id = pt.id
                LEFT JOIN (
                    SELECT proyecto_id, COUNT(*) AS total_hitos
                    FROM hitos
                    WHERE activo = 1 AND eliminado_en IS NULL
                    GROUP BY proyecto_id
                ) ht ON ht.proyecto_id = pt.id
                LEFT JOIN (
                    SELECT h.proyecto_id,
                           COUNT(eh.id) AS total_evals,
                           SUM(CASE WHEN eh.estado = 'aprobada' THEN 1 ELSE 0 END) AS aprobadas,
                           CASE
                               WHEN SUM(h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1))) > 0
                               THEN SUM(eh.calificacion_100 * (h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1))))
                                    / SUM(h.peso_porcentual / GREATEST(1, COALESCE(hmc.cnt, 1)))
                               ELSE AVG(eh.calificacion_100)
                           END AS promedio
                    FROM hitos h
                    INNER JOIN evaluaciones_hito eh ON eh.hito_id = h.id
                    LEFT JOIN (
                        SELECT hito_id, COUNT(*) AS cnt
                        FROM hito_materias
                        GROUP BY hito_id
                    ) hmc ON hmc.hito_id = h.id
                    WHERE h.activo = 1
                      AND h.eliminado_en IS NULL
                      AND eh.calificacion_100 IS NOT NULL
                      AND (
                          hmc.cnt IS NULL
                          OR EXISTS (
                              SELECT 1 FROM hito_materias hm1
                              WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = eh.materia_grupo_id
                          )
                      )
                    GROUP BY h.proyecto_id
                ) ev ON ev.proyecto_id = pt.id
                WHERE pt.activo = 1
                  AND pt.eliminado_en IS NULL
                  {$filtroCiclo}
                ORDER BY pt.semestre ASC, pt.nombre ASC";

        $stmt = $this->db->prepare($sql);
        if ($cicloId !== null) {
            $stmt->bindValue(':cid', $cicloId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }
}