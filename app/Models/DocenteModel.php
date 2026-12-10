<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DocenteModel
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

    public function obtenerNotificacionesTopbar(int $docenteId, int $limite = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, categoria, tipo, titulo, mensaje, url_destino, leida, creada_en
             FROM notificaciones
             WHERE usuario_id = :uid
             ORDER BY leida ASC, creada_en DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':uid', $docenteId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contarNotificacionesNoLeidas(int $docenteId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notificaciones WHERE usuario_id = :uid AND leida = 0"
        );
        $stmt->execute([':uid' => $docenteId]);
        return (int)$stmt->fetchColumn();
    }

    public function marcarTodasNotificacionesLeidas(int $docenteId): void
    {
        $this->db->prepare(
            "UPDATE notificaciones SET leida = 1 WHERE usuario_id = :uid AND leida = 0"
        )->execute([':uid' => $docenteId]);
    }

    public function obtenerClasesDocente(int $docenteId, ?int $cicloId): array
    {
        $sql = "SELECT mg.id, mg.clave, mg.nombre, mg.color_hex,
                       mg.semestre, mg.grado, mg.grupo_codigo,
                       c.nombre AS carrera_nombre,
                       mg.proyecto_actual_id,
                       pt.nombre AS proyecto_nombre,
                       (SELECT COUNT(*)
                        FROM inscripciones_clase ic
                        INNER JOIN usuarios ua ON ua.id = ic.alumno_id AND ua.activo = 1 AND ua.eliminado_en IS NULL
                        WHERE ic.materia_grupo_id = mg.id AND ic.activo = 1) AS total_alumnos,
                       (SELECT COUNT(*)
                        FROM hitos h
                        WHERE h.proyecto_id = mg.proyecto_actual_id
                          AND h.activo = 1
                          AND h.eliminado_en IS NULL
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                          )) AS total_hitos,
                       (SELECT COUNT(*)
                        FROM evaluaciones_hito eh
                        INNER JOIN hitos h ON h.id = eh.hito_id AND h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1 AND h.eliminado_en IS NULL
                        WHERE eh.materia_grupo_id = mg.id
                          AND eh.estado = 'aprobada'
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                          )) AS evals_aprobadas,
                       (SELECT COUNT(*)
                        FROM evaluaciones_hito eh
                        INNER JOIN hitos h ON h.id = eh.hito_id AND h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1 AND h.eliminado_en IS NULL
                        WHERE eh.materia_grupo_id = mg.id
                          AND eh.estado = 'con_correcciones'
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                          )) AS evals_correcciones
                FROM materias_grupos mg
                INNER JOIN carreras c ON c.id = mg.carrera_id
                LEFT JOIN proyectos_transversales pt ON pt.id = mg.proyecto_actual_id
                WHERE mg.docente_id = :docente
                  AND mg.activo = 1
                  AND mg.eliminado_en IS NULL";
        $params = [':docente' => $docenteId];

        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY mg.semestre ASC, mg.grupo_codigo ASC, mg.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $clases = $stmt->fetchAll();

        foreach ($clases as &$cl) {
            $esperadas = (int)$cl['total_alumnos'] * (int)$cl['total_hitos'];
            $hechas    = (int)$cl['evals_aprobadas'];
            $cl['pendientes_evaluar'] = max(0, $esperadas - $hechas);
            $cl['porcentaje_avance']  = $esperadas > 0 ? min(100, (int)round(($hechas / $esperadas) * 100)) : 0;
        }
        unset($cl);

        return $clases;
    }

    public function obtenerEvaluacionesRecientesDocente(int $docenteId, int $limite = 6): array
    {
        $stmt = $this->db->prepare(
            "SELECT eh.id, eh.materia_grupo_id, eh.nivel_dominio, eh.estado, eh.evaluado_en,
                    mg.nombre AS materia_nombre, mg.grupo_codigo,
                    h.nombre AS hito_nombre,
                    TRIM(CONCAT(ua.nombre, ' ', ua.apellidos)) AS alumno_nombre,
                    pa.matricula
             FROM evaluaciones_hito eh
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             INNER JOIN hitos h ON h.id = eh.hito_id
             INNER JOIN usuarios ua ON ua.id = eh.alumno_id
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = ua.id
             WHERE eh.docente_id = :doc
               AND eh.evaluado_en IS NOT NULL
             ORDER BY eh.evaluado_en DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':doc', $docenteId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerComunicadosParaDocente(int $docenteId, ?int $materiaId = null, ?int $semestre = null, ?string $grupo = null, int $limite = 3): array
    {
        $sql = "SELECT id, titulo, mensaje, prioridad, fecha_expiracion, archivo_adjunto_url, creado_en
                FROM comunicados
                WHERE activo = 1
                  AND eliminado_en IS NULL
                  AND fecha_expiracion >= CURDATE()
                  AND audiencia IN ('Toda la Comunidad Escolar', 'Solo Docentes')";
        $params = [];

        if ($materiaId !== null) {
            $sql .= " AND (filtro_materia_id IS NULL OR filtro_materia_id = :mid)";
            $params[':mid'] = $materiaId;
        }
        if ($semestre !== null) {
            $sql .= " AND (filtro_semestre IS NULL OR filtro_semestre = :sem)";
            $params[':sem'] = $semestre;
        }
        if ($grupo !== null) {
            $sql .= " AND (filtro_grupo IS NULL OR filtro_grupo = :gpo)";
            $params[':gpo'] = $grupo;
        }

        $sql .= " ORDER BY FIELD(prioridad, 'Alta', 'Normal', 'Baja'), creado_en DESC LIMIT " . (int)$limite;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerDetalleClase(int $docenteId, int $materiaGrupoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT mg.id, mg.ciclo_id, mg.clave, mg.nombre, mg.color_hex,
                    mg.carrera_id, c.nombre AS carrera_nombre,
                    mg.semestre, mg.grado, mg.grupo_codigo,
                    mg.docente_id, mg.proyecto_actual_id
             FROM materias_grupos mg
             INNER JOIN carreras c ON c.id = mg.carrera_id
             WHERE mg.id = :mgid
               AND mg.activo = 1
               AND mg.eliminado_en IS NULL
               AND (
                   mg.docente_id = :did1
                   OR EXISTS (
                       SELECT 1
                       FROM proyectos_transversales pt
                       LEFT JOIN clase_proyectos cp ON cp.proyecto_id = pt.id AND cp.materia_grupo_id = mg.id
                       INNER JOIN proyecto_docentes pdoc ON pdoc.proyecto_id = pt.id AND pdoc.docente_id = :did2 AND pdoc.activo = 1
                       WHERE pt.activo = 1
                         AND pt.eliminado_en IS NULL
                         AND (cp.materia_grupo_id IS NOT NULL OR pt.id = mg.proyecto_actual_id)
                   )
               )
             LIMIT 1"
        );
        $stmt->execute([
            ':mgid' => $materiaGrupoId,
            ':did1' => $docenteId,
            ':did2' => $docenteId,
        ]);
        $clase = $stmt->fetch();
        return $clase ?: null;
    }

    public function obtenerProyectosDeClase(int $materiaGrupoId, ?int $proyectoActualId): array
    {
        $sql = "SELECT DISTINCT pt.id, pt.nombre, pt.descripcion, pt.metas,
                       pt.productos_esperados, pt.tipo_aprobacion,
                       pt.docente_responsable_id, pt.fecha_inicio, pt.fecha_fin, pt.estado,
                       TRIM(CONCAT(pd.titulo_academico, ' ', ul.nombre, ' ', ul.apellidos)) AS lider_nombre
                FROM proyectos_transversales pt
                INNER JOIN usuarios ul ON ul.id = pt.docente_responsable_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = pt.docente_responsable_id
                LEFT JOIN clase_proyectos cp ON cp.proyecto_id = pt.id AND cp.materia_grupo_id = :mgid
                WHERE pt.activo = 1
                  AND pt.eliminado_en IS NULL
                  AND (cp.materia_grupo_id IS NOT NULL OR pt.id = :pact)
                ORDER BY (pt.id = :pact2) DESC, pt.fecha_inicio DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':mgid'  => $materiaGrupoId,
            ':pact'  => (int)($proyectoActualId ?? 0),
            ':pact2' => (int)($proyectoActualId ?? 0),
        ]);
        return $stmt->fetchAll();
    }

    public function obtenerHitosDeProyecto(int $proyectoId, ?int $materiaGrupoId = null): array
    {
        $sql = "SELECT h.id, h.proyecto_id, h.orden, h.nombre, h.descripcion,
                       h.fecha_limite, h.xp_base, h.peso_porcentual
                FROM hitos h
                WHERE h.proyecto_id = :pid
                  AND h.activo = 1
                  AND h.eliminado_en IS NULL";
        $params = [':pid' => $proyectoId];

        if ($materiaGrupoId !== null) {
            $sql .= " AND (
                          NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                          OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = :mg)
                      )";
            $params[':mg'] = $materiaGrupoId;
        }

        $sql .= " ORDER BY h.orden ASC, h.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $hitos = $stmt->fetchAll();

        if (empty($hitos)) {
            return [];
        }

        $hitoIds = array_map(fn($h) => (int)$h['id'], $hitos);
        $ph      = implode(',', array_fill(0, count($hitoIds), '?'));
        $stmtHm  = $this->db->prepare(
            "SELECT hm.hito_id, mg.id AS materia_id, mg.nombre, mg.grupo_codigo
             FROM hito_materias hm
             INNER JOIN materias_grupos mg ON mg.id = hm.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             WHERE hm.hito_id IN ({$ph})
             ORDER BY mg.nombre ASC"
        );
        $stmtHm->execute($hitoIds);

        $matsPorHito = [];
        foreach ($stmtHm->fetchAll() as $hm) {
            $matsPorHito[(int)$hm['hito_id']][] = [
                'id'     => (int)$hm['materia_id'],
                'nombre' => $hm['nombre'] . ' (' . $hm['grupo_codigo'] . ')',
            ];
        }

        foreach ($hitos as &$h) {
            $hid    = (int)$h['id'];
            $peso   = (float)$h['peso_porcentual'];
            $xpBase = max(50, (int)$h['xp_base']);
            $mats   = $matsPorHito[$hid] ?? [];
            $num    = count($mats);

            $otras = [];
            foreach ($mats as $m) {
                if ($materiaGrupoId === null || $m['id'] !== $materiaGrupoId) {
                    $otras[] = $m['nombre'];
                }
            }

            $divisor = $num > 0 ? $num : 1;
            $h['total_materias_hito'] = $divisor;
            $h['peso_en_materia']     = round($peso / $divisor, 2);
            $h['xp_en_materia']       = max(25, (int)round(($xpBase * 0.60) / $divisor));
            $h['compartido_con']      = $otras;
        }
        unset($h);

        return $hitos;
    }

    public function obtenerAlumnosConEvaluacionEnHito(int $materiaGrupoId, ?int $hitoId): array
    {
        $sql = "SELECT u.id AS alumno_id,
                       pa.matricula,
                       TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                       pa.xp_total,
                       ng.numero_nivel,
                       ng.titulo AS nivel_titulo,
                       eh.id AS evaluacion_id,
                       eh.estado,
                       eh.nivel_dominio,
                       eh.calificacion_100,
                       eh.retroalimentacion,
                       eh.entregado_a_tiempo,
                       eh.xp_otorgado,
                       eh.evaluado_en,
                       eh.enterado_tutor
                FROM inscripciones_clase ic
                INNER JOIN usuarios u ON u.id = ic.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
                INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
                INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
                LEFT JOIN evaluaciones_hito eh
                       ON eh.alumno_id = u.id
                      AND eh.materia_grupo_id = ic.materia_grupo_id
                      AND eh.hito_id = :hid
                WHERE ic.materia_grupo_id = :mgid
                  AND ic.activo = 1
                ORDER BY u.apellidos ASC, u.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':mgid' => $materiaGrupoId,
            ':hid'  => (int)($hitoId ?? 0),
        ]);
        return $stmt->fetchAll();
    }

    public function registrarEvaluacionHito(array $d, int $docenteId, string $docenteNombre, string $ip): array
    {
        $materiaId = (int)$d['materia_grupo_id'];
        $hitoId    = (int)$d['hito_id'];
        $alumnoId  = (int)$d['alumno_id'];
        $nivel     = (string)$d['nivel_dominio'];
        $estado    = (string)$d['estado'];
        $retro     = trim((string)$d['retroalimentacion']);
        $aTiempo   = (int)$d['entregado_a_tiempo'] === 1 ? 1 : 0;

        $clase = $this->obtenerDetalleClase($docenteId, $materiaId);
        if (!$clase) {
            throw new RuntimeException('No tienes permiso para evaluar esta clase.');
        }

        $stmtIns = $this->db->prepare(
            "SELECT COUNT(*) FROM inscripciones_clase
             WHERE materia_grupo_id = :mg AND alumno_id = :al AND activo = 1"
        );
        $stmtIns->execute([':mg' => $materiaId, ':al' => $alumnoId]);
        if ((int)$stmtIns->fetchColumn() === 0) {
            throw new RuntimeException('El estudiante seleccionado no está inscrito en esta clase.');
        }

        $stmtHito = $this->db->prepare(
            "SELECT h.id, h.proyecto_id, h.orden, h.nombre AS hito_nombre, h.fecha_limite, h.xp_base,
                    pt.nombre AS proyecto_nombre, pt.tipo_aprobacion, pt.docente_responsable_id
             FROM hitos h
             INNER JOIN proyectos_transversales pt ON pt.id = h.proyecto_id
             LEFT JOIN clase_proyectos cp ON cp.proyecto_id = pt.id AND cp.materia_grupo_id = :mg
             WHERE h.id = :hid
               AND h.activo = 1
               AND h.eliminado_en IS NULL
               AND (cp.materia_grupo_id IS NOT NULL OR pt.id = :pact)
             LIMIT 1"
        );
        $stmtHito->execute([
            ':mg'   => $materiaId,
            ':hid'  => $hitoId,
            ':pact' => (int)($clase['proyecto_actual_id'] ?? 0),
        ]);
        $hito = $stmtHito->fetch();
        if (!$hito) {
            throw new RuntimeException('El hito indicado no pertenece a un proyecto vinculado a esta clase.');
        }

        // Validar que el hito pertenezca a esta materia y dividir el XP entre las materias asignadas
        $stmtHm = $this->db->prepare(
            "SELECT hm.materia_grupo_id
             FROM hito_materias hm
             INNER JOIN materias_grupos mg ON mg.id = hm.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             WHERE hm.hito_id = :hid"
        );
        $stmtHm->execute([':hid' => $hitoId]);
        $hmIds = array_map('intval', $stmtHm->fetchAll(PDO::FETCH_COLUMN));

        if (!empty($hmIds) && !in_array($materiaId, $hmIds, true)) {
            throw new RuntimeException('Este hito está asignado a otra materia del proyecto transversal.');
        }

        $divisorMaterias = !empty($hmIds) ? count($hmIds) : 1;
        $xpBaseRaw       = max(50, (int)($hito['xp_base'] ?? 150));
        $xpBase          = max(25, (int)round(($xpBaseRaw * 0.60) / $divisorMaterias));

        $escala = [
            'Estrategico' => ['calif' => 100.00, 'xp' => (int)round($xpBase * 1.25), 'plumas' => max(8, (int)round(35 / $divisorMaterias)), 'label' => 'Estratégico'],
            'Autonomo'    => ['calif' => 90.00,  'xp' => (int)round($xpBase * 1.00), 'plumas' => max(6, (int)round(25 / $divisorMaterias)), 'label' => 'Autónomo'],
            'Resolutivo'  => ['calif' => 80.00,  'xp' => (int)round($xpBase * 0.75), 'plumas' => max(5, (int)round(18 / $divisorMaterias)), 'label' => 'Resolutivo'],
            'Receptivo'   => ['calif' => 70.00,  'xp' => (int)round($xpBase * 0.50), 'plumas' => max(4, (int)round(10 / $divisorMaterias)), 'label' => 'Receptivo'],
            'Preformal'   => ['calif' => 50.00,  'xp' => 0,                          'plumas' => 0,                                           'label' => 'Preformal'],
        ];

        // Evaluación por rúbrica analítica (si el docente seleccionó criterios)
        $detallesRubrica = [];
        $califCalculada  = null;
        $criteriosInput  = is_array($d['criterios_niveles'] ?? null) ? $d['criterios_niveles'] : [];

        if (!empty($criteriosInput)) {
            $sumaPonderada = 0.0;
            $sumaPesos     = 0.0;

            $stmtValCrit = $this->db->prepare(
                "SELECT rc.id AS criterio_id, rc.peso_porcentual, rn.id AS nivel_id, rn.puntaje_base
                 FROM rubrica_criterios rc
                 INNER JOIN rubrica_niveles rn ON rn.criterio_id = rc.id AND rn.id = :nid
                 WHERE rc.id = :cid AND rc.activo = 1
                 LIMIT 1"
            );

            foreach ($criteriosInput as $cidRaw => $nidRaw) {
                $cid = (int)$cidRaw;
                $nid = (int)$nidRaw;
                if ($cid <= 0 || $nid <= 0) {
                    continue;
                }
                $stmtValCrit->execute([':cid' => $cid, ':nid' => $nid]);
                $rowCrit = $stmtValCrit->fetch();
                if (!$rowCrit) {
                    continue;
                }
                $peso   = (float)$rowCrit['peso_porcentual'];
                $pts    = (float)$rowCrit['puntaje_base'];
                $aporte = round(($pts * $peso) / 100.0, 2);

                $sumaPonderada += $aporte;
                $sumaPesos     += $peso;
                $detallesRubrica[] = [
                    'criterio_id'      => (int)$rowCrit['criterio_id'],
                    'nivel_id'         => (int)$rowCrit['nivel_id'],
                    'puntaje_obtenido' => $aporte,
                ];
            }

            if (!empty($detallesRubrica) && $sumaPesos > 0) {
                $califCalculada = round(($sumaPonderada / $sumaPesos) * 100.0, 2);
                $nivel = match (true) {
                    $califCalculada >= 95.0 => 'Estrategico',
                    $califCalculada >= 85.0 => 'Autonomo',
                    $califCalculada >= 75.0 => 'Resolutivo',
                    $califCalculada >= 60.0 => 'Receptivo',
                    default                 => 'Preformal',
                };
            }
        }

        if (!isset($escala[$nivel])) {
            throw new RuntimeException('Nivel de dominio socioformativo no válido.');
        }

        if ($nivel === 'Preformal') {
            $estadoFinal = 'con_correcciones';
        } elseif (in_array($estado, ['en_revision', 'con_correcciones', 'aprobada'], true)) {
            $estadoFinal = $estado;
        } else {
            $estadoFinal = 'aprobada';
        }

        // Regla de aprobación colegiada
        if (
            $hito['tipo_aprobacion'] === 'docente_lider'
            && $estadoFinal === 'aprobada'
            && $docenteId !== (int)$hito['docente_responsable_id']
        ) {
            throw new RuntimeException(
                'Este proyecto requiere aprobación final del docente líder. Puedes guardar tu seguimiento como "En revisión" o "Con correcciones".'
            );
        }

        $calif100   = $califCalculada !== null ? $califCalculada : $escala[$nivel]['calif'];
        $xpObjetivo = ($estadoFinal === 'aprobada') ? $escala[$nivel]['xp'] : 0;
        $labelNivel = $escala[$nivel]['label'];

        try {
            $this->db->beginTransaction();

            $stmtPrev = $this->db->prepare(
                "SELECT id, estado, xp_otorgado
                 FROM evaluaciones_hito
                 WHERE hito_id = :hid AND materia_grupo_id = :mg AND alumno_id = :al
                 LIMIT 1"
            );
            $stmtPrev->execute([':hid' => $hitoId, ':mg' => $materiaId, ':al' => $alumnoId]);
            $prev = $stmtPrev->fetch();

            $xpPrevio       = $prev ? (int)$prev['xp_otorgado'] : 0;
            $xpGuardado     = max($xpPrevio, $xpObjetivo);
            $xpDelta        = max(0, $xpGuardado - $xpPrevio);
            $eraAprobada    = $prev && $prev['estado'] === 'aprobada';
            $tuvoCorreccion = $prev && $prev['estado'] === 'con_correcciones';

            if ($prev) {
                $evalId = (int)$prev['id'];
                $this->db->prepare(
                    "UPDATE evaluaciones_hito
                     SET docente_id = :doc,
                         estado = :est,
                         nivel_dominio = :niv,
                         calificacion_100 = :cal,
                         retroalimentacion = :ret,
                         entregado_a_tiempo = :tie,
                         xp_otorgado = :xp,
                         evaluado_en = NOW(),
                         enterado_tutor = 0,
                         enterado_tutor_por = NULL,
                         enterado_tutor_en = NULL
                     WHERE id = :id"
                )->execute([
                    ':doc' => $docenteId,
                    ':est' => $estadoFinal,
                    ':niv' => $nivel,
                    ':cal' => $calif100,
                    ':ret' => $retro,
                    ':tie' => $aTiempo,
                    ':xp'  => $xpGuardado,
                    ':id'  => $evalId,
                ]);
            } else {
                $this->db->prepare(
                    "INSERT INTO evaluaciones_hito
                        (hito_id, materia_grupo_id, alumno_id, docente_id, estado, nivel_dominio,
                         calificacion_100, retroalimentacion, entregado_a_tiempo, xp_otorgado, evaluado_en)
                     VALUES
                        (:hid, :mg, :al, :doc, :est, :niv, :cal, :ret, :tie, :xp, NOW())"
                )->execute([
                    ':hid' => $hitoId,
                    ':mg'  => $materiaId,
                    ':al'  => $alumnoId,
                    ':doc' => $docenteId,
                    ':est' => $estadoFinal,
                    ':niv' => $nivel,
                    ':cal' => $calif100,
                    ':ret' => $retro,
                    ':tie' => $aTiempo,
                    ':xp'  => $xpGuardado,
                ]);
                $evalId = (int)$this->db->lastInsertId();
            }

            if (!empty($detallesRubrica)) {
                $this->db->prepare("DELETE FROM evaluacion_detalle_criterio WHERE evaluacion_hito_id = :eid")
                         ->execute([':eid' => $evalId]);

                $stmtDet = $this->db->prepare(
                    "INSERT INTO evaluacion_detalle_criterio (evaluacion_hito_id, criterio_id, nivel_id, puntaje_obtenido)
                     VALUES (:eid, :cid, :nid, :pts)"
                );
                foreach ($detallesRubrica as $det) {
                    $stmtDet->execute([
                        ':eid' => $evalId,
                        ':cid' => $det['criterio_id'],
                        ':nid' => $det['nivel_id'],
                        ':pts' => $det['puntaje_obtenido'],
                    ]);
                }
            }

            $this->db->prepare(
                "INSERT INTO historial_revisiones_hito
                    (evaluacion_hito_id, docente_id, estado_registrado, nivel_dominio, calificacion_100, retroalimentacion)
                 VALUES
                    (:eid, :doc, :est, :niv, :cal, :ret)"
            )->execute([
                ':eid' => $evalId,
                ':doc' => $docenteId,
                ':est' => $estadoFinal,
                ':niv' => $nivel,
                ':cal' => $calif100,
                ':ret' => $retro,
            ]);

            if ($xpDelta > 0) {
                $this->sumarXpAlumno(
                    $alumnoId,
                    $xpDelta,
                    "Evaluación {$hito['hito_nombre']} ({$labelNivel})",
                    'evaluacion',
                    $evalId
                );
            }

            $plumasGanadas   = 0;
            $escudoConsumido = false;

            if ($estadoFinal === 'aprobada' && !$eraAprobada) {
                $plumasGanadas = (int)($escala[$nivel]['plumas'] ?? 0);

                if ($plumasGanadas > 0) {
                    $this->db->prepare(
                        "UPDATE perfiles_alumno
                         SET plumas_doradas = plumas_doradas + :plu,
                             energia_juegos = LEAST(5, energia_juegos + 1)
                         WHERE usuario_id = :al"
                    )->execute([
                        ':plu' => $plumasGanadas,
                        ':al'  => $alumnoId,
                    ]);
                }

                if ($aTiempo === 1) {
                    $this->db->prepare(
                        "UPDATE perfiles_alumno SET racha_entregas_tiempo = racha_entregas_tiempo + 1 WHERE usuario_id = :al"
                    )->execute([':al' => $alumnoId]);
                } else {
                    $stmtEsc = $this->db->prepare(
                        "SELECT escudos_racha, racha_entregas_tiempo FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1"
                    );
                    $stmtEsc->execute([':al' => $alumnoId]);
                    $escRow = $stmtEsc->fetch() ?: ['escudos_racha' => 0, 'racha_entregas_tiempo' => 0];

                    if ((int)$escRow['escudos_racha'] > 0 && (int)$escRow['racha_entregas_tiempo'] > 0) {
                        $this->db->prepare(
                            "UPDATE perfiles_alumno SET escudos_racha = escudos_racha - 1 WHERE usuario_id = :al"
                        )->execute([':al' => $alumnoId]);
                        $escudoConsumido = true;
                    } else {
                        $this->db->prepare(
                            "UPDATE perfiles_alumno SET racha_entregas_tiempo = 0 WHERE usuario_id = :al"
                        )->execute([':al' => $alumnoId]);
                    }
                }
            }

            $insigniasNuevas = $this->evaluarInsigniasAutomaticas(
                $alumnoId,
                (int)$hito['proyecto_id'],
                (int)$hito['orden'],
                $nivel,
                $estadoFinal,
                $aTiempo,
                $tuvoCorreccion
            );

            $estadoTexto = match ($estadoFinal) {
                'aprobada'         => 'aprobó',
                'con_correcciones' => 'solicitó correcciones en',
                default            => 'marcó en revisión',
            };

            $extras = [];
            if ($xpDelta > 0) {
                $extras[] = "+{$xpDelta} XP";
            }
            if ($plumasGanadas > 0) {
                $extras[] = "+{$plumasGanadas} Plumas";
            }
            $sufijoPremio = !empty($extras) ? ' (' . implode(', ', $extras) . ').' : '.';

            $msgAlumno = "{$docenteNombre} {$estadoTexto} {$hito['hito_nombre']} ({$hito['proyecto_nombre']}) con nivel {$labelNivel}{$sufijoPremio}";
            $this->db->prepare(
                "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                 VALUES (:uid, 'evaluaciones', 'evaluacion', 'Evaluación Registrada', :msg, :url, 0)"
            )->execute([
                ':uid' => $alumnoId,
                ':msg' => mb_substr($msgAlumno, 0, 255),
                ':url' => '/alumno/clase/' . $materiaId,
            ]);

            if ($escudoConsumido) {
                $this->db->prepare(
                    "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                     VALUES (:uid, 'evaluaciones', 'insignia', 'Escudo de Racha Activado', 'Tu Escudo de Racha protegió tu conteo de entregas puntuales tras esta revisión.', '/alumno/personaje', 0)"
                )->execute([':uid' => $alumnoId]);
            }

            $stmtAl = $this->db->prepare(
                "SELECT TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre, pa.matricula
                 FROM usuarios u
                 INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
                 WHERE u.id = :al LIMIT 1"
            );
            $stmtAl->execute([':al' => $alumnoId]);
            $alInfo = $stmtAl->fetch() ?: ['nombre' => 'Estudiante', 'matricula' => ''];

            $stmtTut = $this->db->prepare(
                "SELECT ta.tutor_id
                 FROM tutor_alumno ta
                 INNER JOIN usuarios ut ON ut.id = ta.tutor_id AND ut.activo = 1 AND ut.eliminado_en IS NULL
                 WHERE ta.alumno_id = :al AND ta.activo = 1"
            );
            $stmtTut->execute([':al' => $alumnoId]);
            $tutoresIds = $stmtTut->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($tutoresIds)) {
                $msgTutor = "{$docenteNombre} {$estadoTexto} {$hito['hito_nombre']} de {$alInfo['nombre']} ({$clase['nombre']}) con nivel {$labelNivel}.";
                $stmtNT = $this->db->prepare(
                    "INSERT INTO notificaciones (usuario_id, alumno_relacionado_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                     VALUES (:tid, :al, 'evaluaciones', 'evaluacion', 'Evaluación Registrada', :msg, '/tutor/historial', 0)"
                );
                foreach ($tutoresIds as $tid) {
                    $stmtNT->execute([
                        ':tid' => (int)$tid,
                        ':al'  => $alumnoId,
                        ':msg' => mb_substr($msgTutor, 0, 255),
                    ]);
                }
            }

            if ($nivel === 'Preformal') {
                $stmtChkA = $this->db->prepare(
                    "SELECT COUNT(*) FROM alertas_tempranas
                     WHERE tipo = 'nivel_preformal'
                       AND alumno_id = :al
                       AND materia_grupo_id = :mg
                       AND estado <> 'resuelta'"
                );
                $stmtChkA->execute([':al' => $alumnoId, ':mg' => $materiaId]);

                if ((int)$stmtChkA->fetchColumn() === 0) {
                    $descAlerta = "{$alInfo['nombre']} ({$alInfo['matricula']}) obtuvo nivel Preformal en {$hito['hito_nombre']} de {$clase['nombre']} (Gpo {$clase['grupo_codigo']}).";
                    $this->db->prepare(
                        "INSERT INTO alertas_tempranas
                            (tipo, severidad, alumno_id, materia_grupo_id, proyecto_id, titulo, descripcion, url_accion, leida, estado)
                         VALUES
                            ('nivel_preformal', 'critical', :al, :mg, :pid, 'Alumno en Nivel Preformal', :desc, '/directivo/reportes?tab=alumnos', 0, 'activa')"
                    )->execute([
                        ':al'   => $alumnoId,
                        ':mg'   => $materiaId,
                        ':pid'  => (int)$hito['proyecto_id'],
                        ':desc' => mb_substr($descAlerta, 0, 255),
                    ]);
                }

                // Notificar al docente líder si otro docente registró nivel Preformal y tiene activa la preferencia
                $liderId = (int)$hito['docente_responsable_id'];
                if ($liderId !== $docenteId) {
                    $stmtPref = $this->db->prepare("SELECT notif_foco_rojo FROM perfiles_docente WHERE usuario_id = :uid LIMIT 1");
                    $stmtPref->execute([':uid' => $liderId]);
                    if ((int)$stmtPref->fetchColumn() === 1) {
                        $msgLider = "Foco rojo: {$alInfo['nombre']} obtuvo Preformal en {$hito['hito_nombre']} ({$clase['nombre']}).";
                        $this->db->prepare(
                            "INSERT INTO notificaciones (usuario_id, alumno_relacionado_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                             VALUES (:lid, :al, 'evaluaciones', 'alerta_rendimiento', 'Alerta de Foco Rojo', :msg, :url, 0)"
                        )->execute([
                            ':lid' => $liderId,
                            ':al'  => $alumnoId,
                            ':msg' => mb_substr($msgLider, 0, 255),
                            ':url' => '/docente/clase/' . $materiaId,
                        ]);
                    }
                }
            }

            $this->db->prepare(
                "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
                 VALUES (:uid, 'evaluar_hito', 'evaluaciones_hito', :eid, :ip)"
            )->execute([
                ':uid' => $docenteId,
                ':eid' => $evalId,
                ':ip'  => $ip,
            ]);

            $this->db->commit();

            return [
                'evaluacion_id'    => $evalId,
                'xp_delta'         => $xpDelta,
                'insignias_nuevas' => $insigniasNuevas,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function sumarXpAlumno(int $alumnoId, int $xp, string $motivo, string $origen, int $referenciaId): void
    {
        if ($xp <= 0) {
            return;
        }

        $this->db->prepare(
            "UPDATE perfiles_alumno SET xp_total = xp_total + :xp WHERE usuario_id = :al"
        )->execute([':xp' => $xp, ':al' => $alumnoId]);

        $this->db->prepare(
            "INSERT INTO historial_xp (alumno_id, xp, motivo, origen, referencia_id)
             VALUES (:al, :xp, :mot, :org, :ref)"
        )->execute([
            ':al'  => $alumnoId,
            ':xp'  => $xp,
            ':mot' => mb_substr($motivo, 0, 180),
            ':org' => $origen,
            ':ref' => $referenciaId,
        ]);

        $stmtXp = $this->db->prepare("SELECT xp_total FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1");
        $stmtXp->execute([':al' => $alumnoId]);
        $xpTotal = (int)$stmtXp->fetchColumn();

        $stmtNiv = $this->db->prepare(
            "SELECT id FROM niveles_gamificacion
             WHERE activo = 1 AND xp_minimo <= :xp
             ORDER BY xp_minimo DESC
             LIMIT 1"
        );
        $stmtNiv->execute([':xp' => $xpTotal]);
        $nuevoNivelId = $stmtNiv->fetchColumn();

        if ($nuevoNivelId !== false) {
            $this->db->prepare("UPDATE perfiles_alumno SET nivel_id = :nid WHERE usuario_id = :al")
                     ->execute([':nid' => (int)$nuevoNivelId, ':al' => $alumnoId]);
        }
    }

    private function evaluarInsigniasAutomaticas(
        int $alumnoId,
        int $proyectoId,
        int $ordenHito,
        string $nivel,
        string $estadoFinal,
        int $aTiempo,
        bool $tuvoCorreccion
    ): array {
        if ($estadoFinal !== 'aprobada') {
            return [];
        }

        $desbloqueadas = [];

        // 1. Puntualidad de Bronce
        if ($aTiempo === 1) {
            $this->intentarOtorgarInsignia($alumnoId, 'puntualidad_bronce', $desbloqueadas);
        }

        // 2. Arranque Estratégico
        if ($ordenHito === 1 && in_array($nivel, ['Autonomo', 'Estrategico'], true) && !$tuvoCorreccion) {
            $this->intentarOtorgarInsignia($alumnoId, 'arranque_estrategico', $desbloqueadas);
        }

        // 3. Racha de Fuego (meta configurable)
        $metaRacha = $this->obtenerMetaInsignia('racha_fuego', 3);
        $stmtRacha = $this->db->prepare("SELECT racha_entregas_tiempo FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1");
        $stmtRacha->execute([':al' => $alumnoId]);
        if ((int)$stmtRacha->fetchColumn() >= $metaRacha) {
            $this->intentarOtorgarInsignia($alumnoId, 'racha_fuego', $desbloqueadas);
        }

        // 4. Resiliencia Académica
        if ($tuvoCorreccion && in_array($nivel, ['Autonomo', 'Estrategico'], true)) {
            $this->intentarOtorgarInsignia($alumnoId, 'resiliencia_academica', $desbloqueadas);
        }

        // 5. Sabiduría Compartida (meta configurable)
        $metaSabiduria = $this->obtenerMetaInsignia('sabiduria_compartida', 5);
        $stmtDest = $this->db->prepare(
            "SELECT COUNT(*) FROM evaluaciones_hito
             WHERE alumno_id = :al AND estado = 'aprobada' AND nivel_dominio IN ('Autonomo', 'Estrategico')"
        );
        $stmtDest->execute([':al' => $alumnoId]);
        if ((int)$stmtDest->fetchColumn() >= $metaSabiduria) {
            $this->intentarOtorgarInsignia($alumnoId, 'sabiduria_compartida', $desbloqueadas);
        }

        // 6. El Perfeccionista (N Estratégicos seguidos, meta configurable)
        $metaPerf = max(1, $this->obtenerMetaInsignia('perfeccionista', 3));
        $stmtUlt = $this->db->prepare(
            "SELECT nivel_dominio FROM evaluaciones_hito
             WHERE alumno_id = :al AND estado = 'aprobada'
             ORDER BY evaluado_en DESC
             LIMIT {$metaPerf}"
        );
        $stmtUlt->execute([':al' => $alumnoId]);
        $ultimas = $stmtUlt->fetchAll(PDO::FETCH_COLUMN);
        if (count($ultimas) === $metaPerf && count(array_filter($ultimas, fn($n) => $n === 'Estrategico')) === $metaPerf) {
            $this->intentarOtorgarInsignia($alumnoId, 'perfeccionista', $desbloqueadas);
        }

        // 7. Pionero ABP (100% de hitos del proyecto actual)
        $stmtTotH = $this->db->prepare("SELECT COUNT(*) FROM hitos WHERE proyecto_id = :pid AND activo = 1 AND eliminado_en IS NULL");
        $stmtTotH->execute([':pid' => $proyectoId]);
        $totalHitosProy = (int)$stmtTotH->fetchColumn();

        if ($totalHitosProy > 0) {
            $stmtAprobH = $this->db->prepare(
                "SELECT COUNT(DISTINCT eh.hito_id)
                 FROM evaluaciones_hito eh
                 INNER JOIN hitos h ON h.id = eh.hito_id
                 WHERE eh.alumno_id = :al AND h.proyecto_id = :pid AND eh.estado = 'aprobada'"
            );
            $stmtAprobH->execute([':al' => $alumnoId, ':pid' => $proyectoId]);
            if ((int)$stmtAprobH->fetchColumn() >= $totalHitosProy) {
                $this->intentarOtorgarInsignia($alumnoId, 'pionero_abp', $desbloqueadas);
            }
        }

        // 8. Mente Analítica (fases intermedias orden=2 aprobadas sin correcciones previas)
        $metaAnalit = $this->obtenerMetaInsignia('mente_analitica', 2);
        $stmtAnalit = $this->db->prepare(
            "SELECT COUNT(*)
             FROM evaluaciones_hito eh
             INNER JOIN hitos h ON h.id = eh.hito_id
             WHERE eh.alumno_id = :al
               AND eh.estado = 'aprobada'
               AND h.orden = 2
               AND NOT EXISTS (
                   SELECT 1 FROM historial_revisiones_hito hr
                   WHERE hr.evaluacion_hito_id = eh.id AND hr.estado_registrado = 'con_correcciones'
               )"
        );
        $stmtAnalit->execute([':al' => $alumnoId]);
        if ((int)$stmtAnalit->fetchColumn() >= $metaAnalit) {
            $this->intentarOtorgarInsignia($alumnoId, 'mente_analitica', $desbloqueadas);
        }

        // 9. Comunicador Experto (cierres de proyecto en nivel Estratégico)
        $metaCom = $this->obtenerMetaInsignia('comunicador_experto', 2);
        $stmtCom = $this->db->prepare(
            "SELECT COUNT(*)
             FROM evaluaciones_hito eh
             INNER JOIN hitos h ON h.id = eh.hito_id
             WHERE eh.alumno_id = :al
               AND eh.estado = 'aprobada'
               AND eh.nivel_dominio = 'Estrategico'
               AND h.orden = (
                   SELECT MAX(h2.orden) FROM hitos h2
                   WHERE h2.proyecto_id = h.proyecto_id AND h2.activo = 1 AND h2.eliminado_en IS NULL
               )"
        );
        $stmtCom->execute([':al' => $alumnoId]);
        if ((int)$stmtCom->fetchColumn() >= $metaCom) {
            $this->intentarOtorgarInsignia($alumnoId, 'comunicador_experto', $desbloqueadas);
        }

        // 10. Sinergia Transversal (Hitos 1 y 2 asignados a sus clases activas aprobados)
        $stmtSin = $this->db->prepare(
            "SELECT COUNT(h.id) AS esperados,
                    COUNT(CASE WHEN eh.estado = 'aprobada' THEN 1 END) AS aprobados
             FROM inscripciones_clase ic
             INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             INNER JOIN hitos h ON h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1 AND h.eliminado_en IS NULL AND h.orden IN (1, 2)
             LEFT JOIN evaluaciones_hito eh
                    ON eh.hito_id = h.id AND eh.materia_grupo_id = mg.id AND eh.alumno_id = ic.alumno_id
             WHERE ic.alumno_id = :al
               AND ic.activo = 1
               AND (
                   NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                   OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
               )"
        );
        $stmtSin->execute([':al' => $alumnoId]);
        $sinRow = $stmtSin->fetch() ?: ['esperados' => 0, 'aprobados' => 0];
        if ((int)$sinRow['esperados'] >= 2 && (int)$sinRow['aprobados'] >= (int)$sinRow['esperados']) {
            $this->intentarOtorgarInsignia($alumnoId, 'sinergia_transversal', $desbloqueadas);
        }

        // 11. Proyecto Final Épico (100% de hitos asignados a sus clases activas aprobados)
        $stmtTotAct = $this->db->prepare(
            "SELECT COUNT(h.id) AS total_hitos,
                    COUNT(CASE WHEN eh.estado = 'aprobada' THEN 1 END) AS aprobados
             FROM inscripciones_clase ic
             INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             INNER JOIN hitos h ON h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1 AND h.eliminado_en IS NULL
             LEFT JOIN evaluaciones_hito eh
                    ON eh.hito_id = h.id AND eh.materia_grupo_id = mg.id AND eh.alumno_id = ic.alumno_id
             WHERE ic.alumno_id = :al
               AND ic.activo = 1
               AND (
                   NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                   OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
               )"
        );
        $stmtTotAct->execute([':al' => $alumnoId]);
        $totActRow = $stmtTotAct->fetch() ?: ['total_hitos' => 0, 'aprobados' => 0];
        $todoAl100 = (int)$totActRow['total_hitos'] > 0 && (int)$totActRow['aprobados'] >= (int)$totActRow['total_hitos'];

        if ($todoAl100) {
            $this->intentarOtorgarInsignia($alumnoId, 'proyecto_final_epico', $desbloqueadas);
        }

        // 12. Leyenda Martinie (se evalúa al final tras sumar XP de insignias previas)
        if ($todoAl100) {
            $metaLeyenda = $this->obtenerMetaInsignia('leyenda_martinie', 15000);
            $stmtXpFin   = $this->db->prepare("SELECT xp_total FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1");
            $stmtXpFin->execute([':al' => $alumnoId]);
            if ((int)$stmtXpFin->fetchColumn() >= $metaLeyenda) {
                $this->intentarOtorgarInsignia($alumnoId, 'leyenda_martinie', $desbloqueadas);
            }
        }

        // 13. Insignias personalizadas adicionales creadas desde el CRUD Directivo
        $this->evaluarInsigniasPersonalizadas($alumnoId, $desbloqueadas);

        return $desbloqueadas;
    }

    private function evaluarInsigniasPersonalizadas(int $alumnoId, array &$desbloqueadas): void
    {
        $stmtPend = $this->db->prepare(
            "SELECT i.clave, i.tipo_criterio, i.valor_meta
             FROM insignias i
             WHERE i.activo = 1
               AND i.tipo_criterio IN ('xp_acumulado', 'hitos_aprobados_total', 'racha_entregas', 'fases_destacadas_acumuladas')
               AND NOT EXISTS (
                   SELECT 1 FROM alumno_insignias ai
                   WHERE ai.alumno_id = :al AND ai.insignia_id = i.id
               )"
        );
        $stmtPend->execute([':al' => $alumnoId]);
        $pendientes = $stmtPend->fetchAll();

        if (empty($pendientes)) {
            return;
        }

        $stmtPerf = $this->db->prepare(
            "SELECT xp_total, racha_entregas_tiempo FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1"
        );
        $stmtPerf->execute([':al' => $alumnoId]);
        $perf = $stmtPerf->fetch() ?: ['xp_total' => 0, 'racha_entregas_tiempo' => 0];

        $stmtTotApr = $this->db->prepare(
            "SELECT COUNT(*) FROM evaluaciones_hito WHERE alumno_id = :al AND estado = 'aprobada'"
        );
        $stmtTotApr->execute([':al' => $alumnoId]);
        $hitosAprobados = (int)$stmtTotApr->fetchColumn();

        $stmtDest = $this->db->prepare(
            "SELECT COUNT(*) FROM evaluaciones_hito
             WHERE alumno_id = :al AND estado = 'aprobada' AND nivel_dominio IN ('Autonomo', 'Estrategico')"
        );
        $stmtDest->execute([':al' => $alumnoId]);
        $fasesDest = (int)$stmtDest->fetchColumn();

        foreach ($pendientes as $p) {
            $meta   = max(1, (int)$p['valor_meta']);
            $cumple = match ($p['tipo_criterio']) {
                'xp_acumulado'                => (int)$perf['xp_total'] >= $meta,
                'hitos_aprobados_total'       => $hitosAprobados >= $meta,
                'racha_entregas'              => (int)$perf['racha_entregas_tiempo'] >= $meta,
                'fases_destacadas_acumuladas' => $fasesDest >= $meta,
                default                       => false,
            };

            if ($cumple) {
                $this->intentarOtorgarInsignia($alumnoId, (string)$p['clave'], $desbloqueadas);
            }
        }
    }

    private function obtenerMetaInsignia(string $clave, int $default): int
    {
        $stmt = $this->db->prepare("SELECT valor_meta FROM insignias WHERE clave = :cl AND activo = 1 LIMIT 1");
        $stmt->execute([':cl' => $clave]);
        $val = $stmt->fetchColumn();
        return ($val !== false && (int)$val > 0) ? (int)$val : $default;
    }

    private function intentarOtorgarInsignia(int $alumnoId, string $claveInsignia, array &$desbloqueadas): void
    {
        $stmtIns = $this->db->prepare(
            "SELECT id, nombre, beneficio_texto, xp_extra FROM insignias WHERE clave = :cl AND activo = 1 LIMIT 1"
        );
        $stmtIns->execute([':cl' => $claveInsignia]);
        $ins = $stmtIns->fetch();
        if (!$ins) {
            return;
        }

        $insId = (int)$ins['id'];
        $stmtYa = $this->db->prepare(
            "SELECT COUNT(*) FROM alumno_insignias WHERE alumno_id = :al AND insignia_id = :iid"
        );
        $stmtYa->execute([':al' => $alumnoId, ':iid' => $insId]);
        if ((int)$stmtYa->fetchColumn() > 0) {
            return;
        }

        $this->db->prepare(
            "INSERT INTO alumno_insignias (alumno_id, insignia_id, visible_en_perfil)
             VALUES (:al, :iid, 1)"
        )->execute([':al' => $alumnoId, ':iid' => $insId]);

        $this->db->prepare(
            "UPDATE perfiles_alumno SET plumas_doradas = plumas_doradas + 25 WHERE usuario_id = :al"
        )->execute([':al' => $alumnoId]);

        $xpExtra = (int)$ins['xp_extra'];
        if ($xpExtra > 0) {
            $this->sumarXpAlumno($alumnoId, $xpExtra, 'Insignia: ' . $ins['nombre'], 'insignia', $insId);
        }

        $stmtTieneTraje = $this->db->prepare(
            "SELECT COUNT(*) FROM insignia_trajes WHERE insignia_id = :iid"
        );
        $stmtTieneTraje->execute([':iid' => $insId]);
        $tieneTraje = (int)$stmtTieneTraje->fetchColumn() > 0;

        $msg = "Has desbloqueado automáticamente la medalla {$ins['nombre']} ({$ins['beneficio_texto']}) +25 Plumas Doradas.";
        $url = $tieneTraje ? '/alumno/personaje' : '/alumno/insignias';

        $this->db->prepare(
            "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
             VALUES (:al, 'evaluaciones', 'insignia', 'Nueva Insignia Desbloqueada', :msg, :url, 0)"
        )->execute([
            ':al'  => $alumnoId,
            ':msg' => mb_substr($msg, 0, 255),
            ':url' => $url,
        ]);

        $desbloqueadas[] = $ins['nombre'];
    }
}