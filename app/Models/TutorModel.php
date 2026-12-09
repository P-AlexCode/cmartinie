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
                            COALESCE(SUM(
                                h.peso_porcentual / GREATEST(1, (SELECT COUNT(*) FROM hito_materias hm_c1 WHERE hm_c1.hito_id = h.id))
                            ), 0) AS peso_total,
                            COALESCE(SUM(
                                CASE WHEN eh.estado = 'aprobada'
                                     THEN h.peso_porcentual / GREATEST(1, (SELECT COUNT(*) FROM hito_materias hm_c2 WHERE hm_c2.hito_id = h.id))
                                     ELSE 0 END
                            ), 0) AS peso_aprobado,
                            COALESCE(SUM(
                                CASE WHEN eh.calificacion_100 IS NOT NULL
                                     THEN eh.calificacion_100 * (h.peso_porcentual / GREATEST(1, (SELECT COUNT(*) FROM hito_materias hm_c3 WHERE hm_c3.hito_id = h.id)))
                                     ELSE 0 END
                            ), 0) AS cal_pond_sum,
                            COALESCE(SUM(
                                CASE WHEN eh.calificacion_100 IS NOT NULL
                                     THEN h.peso_porcentual / GREATEST(1, (SELECT COUNT(*) FROM hito_materias hm_c4 WHERE hm_c4.hito_id = h.id))
                                     ELSE 0 END
                            ), 0) AS peso_eval_sum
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
                       AND mg.eliminado_en IS NULL
                       AND (
                           NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                           OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                       )";
        $params = [':al' => $alumnoId];
        if ($cicloId !== null) {
            $sqlHitos .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $stmt = $this->db->prepare($sqlHitos);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [
            'total_hitos'     => 0,
            'hitos_aprobados' => 0,
            'peso_total'      => 0,
            'peso_aprobado'   => 0,
            'cal_pond_sum'    => 0,
            'peso_eval_sum'   => 0,
        ];

        $totalH    = (int)$row['total_hitos'];
        $aprobH    = (int)$row['hitos_aprobados'];
        $pesoTot   = (float)$row['peso_total'];
        $pesoApr   = (float)$row['peso_aprobado'];
        $pesoEval  = (float)$row['peso_eval_sum'];

        if ($pesoTot > 0) {
            $avance = min(100, (int)round(($pesoApr / $pesoTot) * 100));
        } else {
            $avance = $totalH > 0 ? min(100, (int)round(($aprobH / $totalH) * 100)) : 0;
        }

        $promedio = $pesoEval > 0 ? round(((float)$row['cal_pond_sum']) / $pesoEval, 1) : null;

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
            'promedio'             => $promedio,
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
            "SELECT id, titulo, mensaje, prioridad, fecha_expiracion, archivo_adjunto_url, creado_en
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

    /**
     * Devuelve los proyectos transversales del hijo UNIFICADOS (1 tarjeta por proyecto)
     * con avance ponderado por porcentaje dividido y desglose por materia en cada hito.
     */
    public function obtenerProyectosHijo(int $alumnoId, ?int $cicloId): array
    {
        $sql = "SELECT DISTINCT
                       mg.id AS materia_grupo_id,
                       mg.nombre AS materia_nombre,
                       mg.grupo_codigo,
                       TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre,
                       pt.id AS proyecto_id,
                       pt.nombre AS proyecto_nombre,
                       pt.descripcion AS proyecto_descripcion,
                       pt.metas AS proyecto_metas,
                       pt.productos_esperados AS proyecto_productos,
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

        if (empty($rows)) {
            return [];
        }

        $proyectosMap = [];
        foreach ($rows as $r) {
            $pid = (int)$r['proyecto_id'];
            if (!isset($proyectosMap[$pid])) {
                $proyectosMap[$pid] = [
                    'proyecto_id'          => $pid,
                    'proyecto_nombre'      => $r['proyecto_nombre'],
                    'proyecto_descripcion' => $r['proyecto_descripcion'],
                    'proyecto_metas'       => $r['proyecto_metas'],
                    'proyecto_productos'   => $r['proyecto_productos'],
                    'fecha_inicio'         => $r['fecha_inicio'],
                    'fecha_fin'            => $r['fecha_fin'],
                    'estado'               => $r['estado'],
                    'materias'             => [],
                ];
            }
            $proyectosMap[$pid]['materias'][(int)$r['materia_grupo_id']] = [
                'materia_grupo_id' => (int)$r['materia_grupo_id'],
                'materia_nombre'   => $r['materia_nombre'],
                'grupo_codigo'     => $r['grupo_codigo'],
                'docente_nombre'   => $r['docente_nombre'],
            ];
        }

        $stmtHitos = $this->db->prepare(
            "SELECT id, orden, nombre, descripcion, fecha_limite, xp_base, peso_porcentual
             FROM hitos
             WHERE proyecto_id = :pid AND activo = 1 AND eliminado_en IS NULL
             ORDER BY orden ASC, id ASC"
        );

        $stmtEvals = $this->db->prepare(
            "SELECT eh.id AS evaluacion_id, eh.hito_id, eh.materia_grupo_id, eh.estado, eh.nivel_dominio,
                    eh.calificacion_100, eh.retroalimentacion, eh.evaluado_en, eh.enterado_tutor
             FROM evaluaciones_hito eh
             INNER JOIN hitos h ON h.id = eh.hito_id
             WHERE eh.alumno_id = :al
               AND h.proyecto_id = :pid
               AND h.activo = 1
               AND h.eliminado_en IS NULL"
        );

        $resultado = [];
        foreach ($proyectosMap as $pid => $proy) {
            $stmtHitos->execute([':pid' => $pid]);
            $hitosRaw = $stmtHitos->fetchAll();

            $stmtEvals->execute([':al' => $alumnoId, ':pid' => $pid]);
            $evalsMap = [];
            foreach ($stmtEvals->fetchAll() as $ev) {
                $evalsMap[(int)$ev['hito_id']][(int)$ev['materia_grupo_id']] = $ev;
            }

            $matsPorHito   = $this->obtenerMapaMateriasPorHitos(array_map(fn($h) => (int)$h['id'], $hitosRaw));
            $matsInscritas = $proy['materias'];

            $pesoTotalProyecto = 0.0;
            $pesoAprobProyecto = 0.0;
            $calPondSuma       = 0.0;
            $pesoEvalSuma      = 0.0;
            $hitosCompletos    = 0;
            $faseActual        = 1;
            $hitosArmados      = [];

            foreach ($hitosRaw as $idx => $h) {
                $hid     = (int)$h['id'];
                $pesoH   = (float)$h['peso_porcentual'];
                $matsDef = $matsPorHito[$hid] ?? [];

                $matsAplicables = [];
                if (!empty($matsDef)) {
                    foreach ($matsDef as $md) {
                        $mid = (int)$md['id'];
                        if (isset($matsInscritas[$mid])) {
                            $matsAplicables[] = $matsInscritas[$mid];
                        }
                    }
                    $divisor = count($matsDef);
                } else {
                    $matsAplicables = array_values($matsInscritas);
                    $divisor        = max(1, count($matsAplicables));
                }

                if (empty($matsAplicables)) {
                    continue;
                }

                $pctPorMateria      = round($pesoH / max(1, $divisor), 2);
                $pesoHitoAlumno     = $pctPorMateria * count($matsAplicables);
                $pesoTotalProyecto += $pesoHitoAlumno;

                $evaluacionesHito = [];
                $aprobHito        = 0;
                $corrHito         = 0;
                $revHito          = 0;
                $pctGanadoHito    = 0.0;

                foreach ($matsAplicables as $mInfo) {
                    $mid = (int)$mInfo['materia_grupo_id'];
                    $ev  = $evalsMap[$hid][$mid] ?? null;
                    $est = $ev['estado'] ?? 'pendiente';

                    if ($est === 'aprobada') {
                        $aprobHito++;
                        $pctGanadoHito     += $pctPorMateria;
                        $pesoAprobProyecto += $pctPorMateria;
                    } elseif ($est === 'con_correcciones') {
                        $corrHito++;
                    } elseif ($est === 'en_revision') {
                        $revHito++;
                    }

                    if ($ev !== null && $ev['calificacion_100'] !== null) {
                        $calPondSuma  += (float)$ev['calificacion_100'] * $pctPorMateria;
                        $pesoEvalSuma += $pctPorMateria;
                    }

                    $evaluacionesHito[] = [
                        'evaluacion_id'     => $ev !== null ? (int)$ev['evaluacion_id'] : null,
                        'materia_grupo_id'  => $mid,
                        'materia_nombre'    => $mInfo['materia_nombre'],
                        'grupo_codigo'      => $mInfo['grupo_codigo'],
                        'docente_nombre'    => $mInfo['docente_nombre'],
                        'peso_slice'        => $pctPorMateria,
                        'estado'            => $est,
                        'nivel_dominio'     => $ev['nivel_dominio'] ?? null,
                        'calificacion_100'  => $ev['calificacion_100'] ?? null,
                        'retroalimentacion' => $ev['retroalimentacion'] ?? null,
                        'evaluado_en'       => $ev['evaluado_en'] ?? null,
                        'enterado_tutor'    => $ev !== null ? (int)$ev['enterado_tutor'] : 0,
                    ];
                }

                $esperadasHito = count($matsAplicables);
                if ($aprobHito >= $esperadasHito) {
                    $estadoGlobal = 'aprobada';
                    $hitosCompletos++;
                    $faseActual = min(count($hitosRaw), $idx + 2);
                } elseif ($corrHito > 0) {
                    $estadoGlobal = 'con_correcciones';
                } elseif ($aprobHito > 0) {
                    $estadoGlobal = 'parcial';
                } elseif ($revHito > 0) {
                    $estadoGlobal = 'en_revision';
                } else {
                    $estadoGlobal = 'pendiente';
                }

                $hitosArmados[] = [
                    'id'                  => $hid,
                    'orden'               => (int)$h['orden'],
                    'nombre'              => $h['nombre'],
                    'descripcion'         => $h['descripcion'] ?? '',
                    'fecha_limite'        => $h['fecha_limite'],
                    'peso_porcentual'     => $pesoH,
                    'pct_por_materia'     => $pctPorMateria,
                    'pct_ganado_hito'     => round($pctGanadoHito, 2),
                    'total_materias_hito' => max(1, $divisor),
                    'aprobadas_count'     => $aprobHito,
                    'esperadas_count'     => $esperadasHito,
                    'estado_global'       => $estadoGlobal,
                    'evaluaciones'        => $evaluacionesHito,
                ];
            }

            $totalH    = count($hitosArmados);
            $avancePct = $pesoTotalProyecto > 0
                ? min(100, (int)round(($pesoAprobProyecto / $pesoTotalProyecto) * 100))
                : 0;

            $proy['materias']        = array_values($matsInscritas);
            $proy['hitos']           = $hitosArmados;
            $proy['total_hitos']     = $totalH;
            $proy['hitos_aprobados'] = $hitosCompletos;
            $proy['fase_actual_num'] = $totalH > 0 ? min($faseActual, $totalH) : 0;
            $proy['avance_pct']      = $avancePct;
            $proy['pct_acumulado']   = round($pesoAprobProyecto, 1);
            $proy['pct_total']       = round($pesoTotalProyecto, 1);
            $proy['promedio']        = $pesoEvalSuma > 0 ? round($calPondSuma / $pesoEvalSuma, 1) : null;

            $resultado[] = $proy;
        }

        return $resultado;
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

    private function obtenerMapaMateriasPorHitos(array $hitoIds): array
    {
        if (empty($hitoIds)) {
            return [];
        }
        $ph   = implode(',', array_fill(0, count($hitoIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT hm.hito_id, mg.id, mg.nombre, mg.grupo_codigo
             FROM hito_materias hm
             INNER JOIN materias_grupos mg ON mg.id = hm.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             WHERE hm.hito_id IN ({$ph})
             ORDER BY mg.nombre ASC"
        );
        $stmt->execute($hitoIds);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int)$row['hito_id']][] = [
                'id'           => (int)$row['id'],
                'nombre'       => $row['nombre'],
                'grupo_codigo' => $row['grupo_codigo'],
            ];
        }
        return $map;
    }
}