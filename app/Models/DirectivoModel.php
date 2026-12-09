<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class DirectivoModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerConfiguracionColegio(): array
    {
        $sql = "SELECT c.nombre_institucion, c.cct, c.logo_url, c.ciclo_actual_id,
                       c.umbral_inactividad_dias, ce.nombre AS ciclo_nombre
                FROM configuracion_colegio c
                LEFT JOIN ciclos_escolares ce ON ce.id = c.ciclo_actual_id
                WHERE c.id = 1
                LIMIT 1";
        $row = $this->db->query($sql)->fetch();

        if ($row) {
            return $row;
        }

        $ciclo = $this->db->query(
            "SELECT id, nombre FROM ciclos_escolares WHERE es_actual = 1 AND activo = 1 AND eliminado_en IS NULL LIMIT 1"
        )->fetch();

        return [
            'nombre_institucion'      => 'Colegio Martinie',
            'cct'                     => '26PBH0123A',
            'logo_url'                => null,
            'ciclo_actual_id'         => $ciclo ? (int)$ciclo['id'] : null,
            'ciclo_nombre'            => $ciclo ? $ciclo['nombre'] : 'Sin ciclo activo',
            'umbral_inactividad_dias' => 5,
        ];
    }

    public function ejecutarMotorAlertasTempranas(?int $cicloId): array
    {
        $config = $this->obtenerConfiguracionColegio();
        $umbral = max(1, (int)($config['umbral_inactividad_dias'] ?? 5));
        $nuevasInactividad = 0;
        $nuevasVencidos    = 0;
        $resueltasAuto     = 0;

        // 1. Auto-resolver alertas de inactividad si el alumno ya accedió recientemente
        $stmtAutoRes = $this->db->prepare(
            "UPDATE alertas_tempranas a
             INNER JOIN usuarios u ON u.id = a.alumno_id
             SET a.estado = 'resuelta', a.resuelta_en = NOW(), a.leida = 1
             WHERE a.tipo = 'inactividad'
               AND a.estado <> 'resuelta'
               AND u.ultimo_acceso IS NOT NULL
               AND u.ultimo_acceso >= (NOW() - INTERVAL :umbral DAY)"
        );
        $stmtAutoRes->execute([':umbral' => $umbral]);
        $resueltasAuto = $stmtAutoRes->rowCount();

        // 2. Detectar alumnos activos con inactividad >= umbral_inactividad_dias
        $stmtInact = $this->db->prepare(
            "SELECT u.id, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre,
                    pa.matricula, pa.grupo_codigo,
                    TIMESTAMPDIFF(
                        DAY,
                        COALESCE(
                            u.ultimo_acceso,
                            (SELECT MAX(b.creado_en) FROM bitacora_actividad b WHERE b.usuario_id = u.id),
                            u.creado_en
                        ),
                        NOW()
                    ) AS dias_inactivo
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             WHERE r.clave = 'alumno'
               AND u.activo = 1
               AND u.eliminado_en IS NULL
             HAVING dias_inactivo >= :umbral"
        );
        $stmtInact->execute([':umbral' => $umbral]);
        $inactivos = $stmtInact->fetchAll();

        $stmtChkInact = $this->db->prepare(
            "SELECT COUNT(*) FROM alertas_tempranas
             WHERE tipo = 'inactividad' AND alumno_id = :al AND estado <> 'resuelta'"
        );
        $stmtInsAlerta = $this->db->prepare(
            "INSERT INTO alertas_tempranas
                (tipo, severidad, alumno_id, materia_grupo_id, proyecto_id, titulo, descripcion, url_accion, leida, estado)
             VALUES
                (:tipo, :sev, :al, :mg, :pid, :tit, :desc, :url, 0, 'activa')"
        );
        $stmtDocFoco = $this->db->prepare(
            "SELECT DISTINCT mg.docente_id
             FROM inscripciones_clase ic
             INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id AND pd.notif_foco_rojo = 1
             WHERE ic.alumno_id = :al AND ic.activo = 1"
        );
        $stmtNotifDoc = $this->db->prepare(
            "INSERT INTO notificaciones (usuario_id, alumno_relacionado_id, categoria, tipo, titulo, mensaje, url_destino, leida)
             VALUES (:doc, :al, 'evaluaciones', :tipo, :tit, :msg, :url, 0)"
        );

        foreach ($inactivos as $al) {
            $alId = (int)$al['id'];
            $stmtChkInact->execute([':al' => $alId]);
            if ((int)$stmtChkInact->fetchColumn() > 0) {
                continue;
            }

            $dias = (int)$al['dias_inactivo'];
            $sev  = ($dias >= $umbral * 2) ? 'critical' : 'warning';
            $desc = "{$al['nombre']} ({$al['matricula']}, Gpo {$al['grupo_codigo']}) acumula {$dias} días sin actividad. Recomendación: contactar al estudiante y a su tutor.";

            $stmtInsAlerta->execute([
                ':tipo' => 'inactividad',
                ':sev'  => $sev,
                ':al'   => $alId,
                ':mg'   => null,
                ':pid'  => null,
                ':tit'  => 'Foco Rojo: Inactividad Estudiantil',
                ':desc' => mb_substr($desc, 0, 255),
                ':url'  => '/directivo/reportes?tab=alumnos',
            ]);
            $nuevasInactividad++;

            $stmtDocFoco->execute([':al' => $alId]);
            foreach ($stmtDocFoco->fetchAll(PDO::FETCH_COLUMN) as $docId) {
                $stmtNotifDoc->execute([
                    ':doc'  => (int)$docId,
                    ':al'   => $alId,
                    ':tipo' => 'alerta_rendimiento',
                    ':tit'  => 'Foco Rojo por Inactividad',
                    ':msg'  => mb_substr("{$al['nombre']} ({$al['matricula']}) lleva {$dias} días sin acceso a la plataforma.", 0, 255),
                    ':url'  => '/docente/revision',
                ]);
            }
        }

        // 3. Detectar hitos vencidos con alumnos pendientes (solo en materias asignadas a cada hito)
        $sqlVenc = "SELECT mg.id AS materia_grupo_id, mg.nombre AS materia_nombre, mg.grupo_codigo,
                           mg.docente_id, pd.notif_recordatorios,
                           pt.id AS proyecto_id, pt.nombre AS proyecto_nombre,
                           h.id AS hito_id, h.orden, h.nombre AS hito_nombre, h.fecha_limite,
                           COUNT(ic.alumno_id) AS pendientes
                    FROM materias_grupos mg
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
                           AND pt.estado = 'en_curso'
                           AND pt.activo = 1
                           AND pt.eliminado_en IS NULL
                    INNER JOIN hitos h ON h.proyecto_id = pt.id AND h.activo = 1 AND h.eliminado_en IS NULL
                    INNER JOIN inscripciones_clase ic ON ic.materia_grupo_id = mg.id AND ic.activo = 1
                    INNER JOIN usuarios ua ON ua.id = ic.alumno_id AND ua.activo = 1 AND ua.eliminado_en IS NULL
                    LEFT JOIN evaluaciones_hito eh
                           ON eh.hito_id = h.id AND eh.materia_grupo_id = mg.id AND eh.alumno_id = ic.alumno_id
                    WHERE mg.activo = 1
                      AND mg.eliminado_en IS NULL
                      AND h.fecha_limite < CURDATE()
                      AND (
                          NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                          OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                      )
                      AND (eh.id IS NULL OR eh.estado IN ('pendiente', 'en_revision'))";
        $paramsV = [];
        if ($cicloId !== null) {
            $sqlVenc .= " AND mg.ciclo_id = :cid";
            $paramsV[':cid'] = $cicloId;
        }
        $sqlVenc .= " GROUP BY mg.id, mg.nombre, mg.grupo_codigo, mg.docente_id, pd.notif_recordatorios,
                               pt.id, pt.nombre, h.id, h.orden, h.nombre, h.fecha_limite
                      HAVING pendientes > 0";

        $stmtVenc = $this->db->prepare($sqlVenc);
        $stmtVenc->execute($paramsV);
        $vencidos = $stmtVenc->fetchAll();

        $stmtChkVenc = $this->db->prepare(
            "SELECT COUNT(*) FROM alertas_tempranas
             WHERE tipo = 'hito_vencido_sin_evaluar'
               AND materia_grupo_id = :mg
               AND proyecto_id = :pid
               AND titulo = :tit
               AND estado <> 'resuelta'"
        );

        foreach ($vencidos as $v) {
            $titulo = "Hito {$v['orden']} vencido sin evaluar ({$v['materia_nombre']})";
            $stmtChkVenc->execute([
                ':mg'  => (int)$v['materia_grupo_id'],
                ':pid' => (int)$v['proyecto_id'],
                ':tit' => mb_substr($titulo, 0, 160),
            ]);
            if ((int)$stmtChkVenc->fetchColumn() > 0) {
                continue;
            }

            $desc = "El hito \"{$v['hito_nombre']}\" ({$v['proyecto_nombre']}) en {$v['materia_nombre']} Gpo {$v['grupo_codigo']} venció el {$v['fecha_limite']} con {$v['pendientes']} alumno(s) pendiente(s).";

            $stmtInsAlerta->execute([
                ':tipo' => 'hito_vencido_sin_evaluar',
                ':sev'  => 'warning',
                ':al'   => null,
                ':mg'   => (int)$v['materia_grupo_id'],
                ':pid'  => (int)$v['proyecto_id'],
                ':tit'  => mb_substr($titulo, 0, 160),
                ':desc' => mb_substr($desc, 0, 255),
                ':url'  => '/directivo/reportes?tab=proyectos',
            ]);
            $nuevasVencidos++;

            if ((int)$v['notif_recordatorios'] === 1) {
                $stmtNotifDoc->execute([
                    ':doc'  => (int)$v['docente_id'],
                    ':al'   => null,
                    ':tipo' => 'recordatorio',
                    ':tit'  => 'Recordatorio: Hito Vencido',
                    ':msg'  => mb_substr($desc, 0, 255),
                    ':url'  => '/docente/clase/' . (int)$v['materia_grupo_id'] . '?proyecto=' . (int)$v['proyecto_id'] . '&hito=' . (int)$v['hito_id'],
                ]);
            }
        }

        return [
            'inactividad'    => $nuevasInactividad,
            'hitos_vencidos' => $nuevasVencidos,
            'resueltas'      => $resueltasAuto,
        ];
    }

    public function obtenerAlertasTopbar(int $limite = 5): array
    {
        $sql = "SELECT id, tipo, severidad, titulo, descripcion, url_accion, leida, creada_en
                FROM alertas_tempranas
                WHERE estado <> 'resuelta'
                ORDER BY leida ASC, creada_en DESC
                LIMIT :limite";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function contarAlertasNoLeidas(): int
    {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM alertas_tempranas WHERE leida = 0 AND estado <> 'resuelta'"
        )->fetchColumn();
    }

    public function obtenerResumenDashboard(?int $cicloId): array
    {
        $totalAlumnos = (int)$this->db->query(
            "SELECT COUNT(*)
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE r.clave = 'alumno' AND u.activo = 1 AND u.eliminado_en IS NULL"
        )->fetchColumn();

        $alumnosNuevos = (int)$this->db->query(
            "SELECT COUNT(*)
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE r.clave = 'alumno'
               AND u.activo = 1
               AND u.eliminado_en IS NULL
               AND u.creado_en >= (NOW() - INTERVAL 30 DAY)"
        )->fetchColumn();

        $sqlProm = "SELECT CASE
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
                      AND mg.activo = 1
                      AND mg.eliminado_en IS NULL
                      AND (
                          hmc.cnt IS NULL
                          OR EXISTS (
                              SELECT 1 FROM hito_materias hm1
                              WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id
                          )
                      )";
        $paramsCiclo = [];
        if ($cicloId !== null) {
            $sqlProm .= " AND mg.ciclo_id = :ciclo_id";
            $paramsCiclo[':ciclo_id'] = $cicloId;
        }
        $stmtProm = $this->db->prepare($sqlProm);
        $stmtProm->execute($paramsCiclo);
        $promedioRaw = $stmtProm->fetchColumn();
        $promedioInstitucional = $promedioRaw !== false && $promedioRaw !== null
            ? (int)round((float)$promedioRaw)
            : 0;

        $sqlPref = "SELECT COUNT(DISTINCT eh.alumno_id)
                    FROM evaluaciones_hito eh
                    INNER JOIN usuarios u ON u.id = eh.alumno_id
                    INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
                    INNER JOIN hitos h ON h.id = eh.hito_id AND h.activo = 1 AND h.eliminado_en IS NULL
                    WHERE eh.nivel_dominio = 'Preformal'
                      AND u.activo = 1
                      AND u.eliminado_en IS NULL
                      AND mg.activo = 1
                      AND mg.eliminado_en IS NULL
                      AND (
                          NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                          OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                      )";
        if ($cicloId !== null) {
            $sqlPref .= " AND mg.ciclo_id = :ciclo_id";
        }
        $stmtPref = $this->db->prepare($sqlPref);
        $stmtPref->execute($paramsCiclo);
        $alumnosPreformal = (int)$stmtPref->fetchColumn();

        $sqlProy = "SELECT COUNT(*)
                    FROM proyectos_transversales
                    WHERE estado = 'en_curso' AND activo = 1 AND eliminado_en IS NULL";
        if ($cicloId !== null) {
            $sqlProy .= " AND ciclo_id = :ciclo_id";
        }
        $stmtProy = $this->db->prepare($sqlProy);
        $stmtProy->execute($paramsCiclo);
        $proyectosActivos = (int)$stmtProy->fetchColumn();

        $totalCarreras = (int)$this->db->query(
            "SELECT COUNT(*) FROM carreras WHERE activo = 1 AND es_tronco_comun = 0 AND eliminado_en IS NULL"
        )->fetchColumn();

        $sqlHitos = "SELECT h.id, h.fecha_limite, h.peso_porcentual,
                            COUNT(eh.id) AS total_evals,
                            SUM(CASE WHEN eh.estado = 'aprobada' THEN 1 ELSE 0 END) AS aprobadas
                     FROM hitos h
                     INNER JOIN proyectos_transversales pt ON pt.id = h.proyecto_id
                     LEFT JOIN evaluaciones_hito eh
                            ON eh.hito_id = h.id
                           AND (
                               NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                               OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = eh.materia_grupo_id)
                           )
                     WHERE h.activo = 1
                       AND h.eliminado_en IS NULL
                       AND pt.activo = 1
                       AND pt.eliminado_en IS NULL";
        if ($cicloId !== null) {
            $sqlHitos .= " AND pt.ciclo_id = :ciclo_id";
        }
        $sqlHitos .= " GROUP BY h.id, h.fecha_limite, h.peso_porcentual";

        $stmtHitos = $this->db->prepare($sqlHitos);
        $stmtHitos->execute($paramsCiclo);
        $hitosRows = $stmtHitos->fetchAll();

        $hitosCompletados = 0;
        $hitosPendientes  = 0;
        $hitosRetrasados  = 0;
        $pesoTotalHitos   = 0.0;
        $pesoCompHitos    = 0.0;
        $hoy = date('Y-m-d');

        foreach ($hitosRows as $h) {
            $totalEvals = (int)$h['total_evals'];
            $aprobadas  = (int)$h['aprobadas'];
            $pesoH      = (float)$h['peso_porcentual'];
            $pesoTotalHitos += $pesoH;

            if ($totalEvals > 0 && $aprobadas === $totalEvals) {
                $hitosCompletados++;
                $pesoCompHitos += $pesoH;
            } elseif ($h['fecha_limite'] < $hoy) {
                $hitosRetrasados++;
            } else {
                $hitosPendientes++;
            }
        }

        $totalHitos = count($hitosRows);
        if ($pesoTotalHitos > 0) {
            $porcentajeAvance = min(100, (int)round(($pesoCompHitos / $pesoTotalHitos) * 100));
        } else {
            $porcentajeAvance = $totalHitos > 0
                ? (int)round(($hitosCompletados / $totalHitos) * 100)
                : 0;
        }

        $sqlTopMat = "SELECT mg.id, mg.nombre AS materia_nombre,
                             c.nombre AS carrera_nombre, c.es_tronco_comun,
                             ev.promedio
                      FROM materias_grupos mg
                      INNER JOIN carreras c ON c.id = mg.carrera_id
                      LEFT JOIN (
                          SELECT eh.materia_grupo_id,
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
                      WHERE mg.activo = 1 AND mg.eliminado_en IS NULL";
        if ($cicloId !== null) {
            $sqlTopMat .= " AND mg.ciclo_id = :ciclo_id";
        }
        $sqlTopMat .= " ORDER BY (ev.promedio IS NULL) ASC, ev.promedio DESC, mg.nombre ASC
                        LIMIT 5";

        $stmtTop = $this->db->prepare($sqlTopMat);
        $stmtTop->execute($paramsCiclo);
        $topMaterias = $stmtTop->fetchAll();

        $alertasDashboard = $this->db->query(
            "SELECT id, severidad, titulo, descripcion, url_accion
             FROM alertas_tempranas
             WHERE estado <> 'resuelta'
             ORDER BY FIELD(severidad, 'critical', 'warning', 'info'), creada_en DESC
             LIMIT 4"
        )->fetchAll();

        $sqlPart = "SELECT COUNT(pc.id) AS total_regs, AVG(pc.calificacion) AS promedio
                    FROM participacion_clase pc
                    INNER JOIN materias_grupos mg ON mg.id = pc.materia_grupo_id
                    WHERE mg.activo = 1 AND mg.eliminado_en IS NULL";
        if ($cicloId !== null) {
            $sqlPart .= " AND mg.ciclo_id = :ciclo_id";
        }
        $stmtPart = $this->db->prepare($sqlPart);
        $stmtPart->execute($paramsCiclo);
        $partRow = $stmtPart->fetch() ?: ['total_regs' => 0, 'promedio' => null];

        return [
            'total_alumnos'          => $totalAlumnos,
            'alumnos_nuevos'         => $alumnosNuevos,
            'promedio_institucional' => $promedioInstitucional,
            'proyectos_activos'      => $proyectosActivos,
            'total_carreras'         => $totalCarreras,
            'alumnos_preformal'      => $alumnosPreformal,
            'hitos_completados'      => $hitosCompletados,
            'hitos_pendientes'       => $hitosPendientes,
            'hitos_retrasados'       => $hitosRetrasados,
            'porcentaje_avance'      => $porcentajeAvance,
            'top_materias'           => $topMaterias,
            'alertas_dashboard'      => $alertasDashboard,
            'participacion_promedio' => $partRow['promedio'] !== null ? round((float)$partRow['promedio'], 1) : 0.0,
            'participacion_total'    => (int)$partRow['total_regs'],
        ];
    }

    public function obtenerTodasAlertas(): array
    {
        return $this->db->query(
            "SELECT a.id, a.tipo, a.severidad, a.titulo, a.descripcion, a.url_accion,
                    a.leida, a.estado, a.creada_en, a.resuelta_en,
                    TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS atendida_por_nombre
             FROM alertas_tempranas a
             LEFT JOIN usuarios u ON u.id = a.atendida_por
             ORDER BY FIELD(a.estado, 'activa', 'en_seguimiento', 'resuelta'), a.leida ASC, a.creada_en DESC"
        )->fetchAll();
    }

    public function actualizarEstadoAlerta(int $alertaId, string $nuevoEstado, int $usuarioId): void
    {
        if (!in_array($nuevoEstado, ['activa', 'en_seguimiento', 'resuelta'], true)) {
            return;
        }

        $resueltaExpr = $nuevoEstado === 'resuelta' ? 'NOW()' : 'NULL';
        $stmt = $this->db->prepare(
            "UPDATE alertas_tempranas
             SET estado = :est,
                 leida = 1,
                 atendida_por = :uid,
                 resuelta_en = {$resueltaExpr}
             WHERE id = :id"
        );
        $stmt->execute([
            ':est' => $nuevoEstado,
            ':uid' => $usuarioId,
            ':id'  => $alertaId,
        ]);
    }

    public function marcarAlertaLeida(int $alertaId, int $usuarioId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE alertas_tempranas
             SET leida = 1, atendida_por = COALESCE(atendida_por, :uid)
             WHERE id = :id"
        );
        $stmt->execute([
            ':uid' => $usuarioId,
            ':id'  => $alertaId,
        ]);
    }

    public function marcarTodasAlertasLeidas(int $usuarioId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE alertas_tempranas
             SET leida = 1, atendida_por = COALESCE(atendida_por, :uid)
             WHERE leida = 0"
        );
        $stmt->execute([':uid' => $usuarioId]);
    }
}