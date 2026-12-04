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
                        WHERE h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1 AND h.eliminado_en IS NULL) AS total_hitos,
                       (SELECT COUNT(*)
                        FROM evaluaciones_hito eh
                        INNER JOIN hitos h ON h.id = eh.hito_id AND h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1
                        WHERE eh.materia_grupo_id = mg.id AND eh.estado = 'aprobada') AS evals_aprobadas,
                       (SELECT COUNT(*)
                        FROM evaluaciones_hito eh
                        INNER JOIN hitos h ON h.id = eh.hito_id AND h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1
                        WHERE eh.materia_grupo_id = mg.id AND eh.estado = 'con_correcciones') AS evals_correcciones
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
        $sql = "SELECT id, titulo, mensaje, prioridad, fecha_expiracion, creado_en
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
                    mg.proyecto_actual_id
             FROM materias_grupos mg
             INNER JOIN carreras c ON c.id = mg.carrera_id
             WHERE mg.id = :mgid
               AND mg.docente_id = :did
               AND mg.activo = 1
               AND mg.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([
            ':mgid' => $materiaGrupoId,
            ':did'  => $docenteId,
        ]);
        $clase = $stmt->fetch();
        return $clase ?: null;
    }

    public function obtenerProyectosDeClase(int $materiaGrupoId, ?int $proyectoActualId): array
    {
        $sql = "SELECT DISTINCT pt.id, pt.nombre, pt.descripcion, pt.fecha_inicio, pt.fecha_fin, pt.estado
                FROM proyectos_transversales pt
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

    public function obtenerHitosDeProyecto(int $proyectoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, proyecto_id, orden, nombre, descripcion, fecha_limite, xp_base
             FROM hitos
             WHERE proyecto_id = :pid AND activo = 1 AND eliminado_en IS NULL
             ORDER BY orden ASC, id ASC"
        );
        $stmt->execute([':pid' => $proyectoId]);
        return $stmt->fetchAll();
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
        $materiaId   = (int)$d['materia_grupo_id'];
        $hitoId      = (int)$d['hito_id'];
        $alumnoId    = (int)$d['alumno_id'];
        $nivel       = (string)$d['nivel_dominio'];
        $estado      = (string)$d['estado'];
        $retro       = trim((string)$d['retroalimentacion']);
        $aTiempo     = (int)$d['entregado_a_tiempo'] === 1 ? 1 : 0;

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
            "SELECT h.id, h.proyecto_id, h.orden, h.nombre AS hito_nombre, h.fecha_limite,
                    pt.nombre AS proyecto_nombre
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

        $escala = [
            'Estrategico' => ['calif' => 100.00, 'xp' => 250, 'label' => 'Estratégico'],
            'Autonomo'    => ['calif' => 90.00,  'xp' => 200, 'label' => 'Autónomo'],
            'Resolutivo'  => ['calif' => 80.00,  'xp' => 150, 'label' => 'Resolutivo'],
            'Receptivo'   => ['calif' => 70.00,  'xp' => 100, 'label' => 'Receptivo'],
            'Preformal'   => ['calif' => 50.00,  'xp' => 0,   'label' => 'Preformal'],
        ];

        if (!isset($escala[$nivel])) {
            throw new RuntimeException('Nivel de dominio socioformativo no válido.');
        }

        if ($nivel === 'Preformal') {
            $estado = 'con_correcciones';
        }
        $estadoFinal = ($estado === 'con_correcciones') ? 'con_correcciones' : 'aprobada';
        $calif100    = $escala[$nivel]['calif'];
        $xpObjetivo  = ($estadoFinal === 'aprobada') ? $escala[$nivel]['xp'] : 0;
        $labelNivel  = $escala[$nivel]['label'];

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

            $xpPrevio        = $prev ? (int)$prev['xp_otorgado'] : 0;
            $xpGuardado      = max($xpPrevio, $xpObjetivo);
            $xpDelta         = max(0, $xpGuardado - $xpPrevio);
            $eraAprobada     = $prev && $prev['estado'] === 'aprobada';
            $tuvoCorreccion  = $prev && $prev['estado'] === 'con_correcciones';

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

            if ($estadoFinal === 'aprobada' && !$eraAprobada) {
                if ($aTiempo === 1) {
                    $this->db->prepare(
                        "UPDATE perfiles_alumno SET racha_entregas_tiempo = racha_entregas_tiempo + 1 WHERE usuario_id = :al"
                    )->execute([':al' => $alumnoId]);
                } else {
                    $this->db->prepare(
                        "UPDATE perfiles_alumno SET racha_entregas_tiempo = 0 WHERE usuario_id = :al"
                    )->execute([':al' => $alumnoId]);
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

            $msgAlumno = "{$docenteNombre} evaluó {$hito['hito_nombre']} ({$hito['proyecto_nombre']}) con nivel {$labelNivel}" . ($xpDelta > 0 ? " (+{$xpDelta} XP)." : '.');
            $this->db->prepare(
                "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                 VALUES (:uid, 'evaluaciones', 'evaluacion', 'Evaluación Registrada', :msg, :url, 0)"
            )->execute([
                ':uid' => $alumnoId,
                ':msg' => mb_substr($msgAlumno, 0, 255),
                ':url' => '/alumno/clase/' . $materiaId,
            ]);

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
                $msgTutor = "{$docenteNombre} evaluó a {$alInfo['nombre']} en {$hito['hito_nombre']} ({$clase['nombre']}) con nivel {$labelNivel}.";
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

        if ($aTiempo === 1) {
            $this->intentarOtorgarInsignia($alumnoId, 'puntualidad_bronce', $desbloqueadas);
        }

        if ($ordenHito === 1 && in_array($nivel, ['Autonomo', 'Estrategico'], true) && !$tuvoCorreccion) {
            $this->intentarOtorgarInsignia($alumnoId, 'arranque_estrategico', $desbloqueadas);
        }

        $stmtRacha = $this->db->prepare("SELECT racha_entregas_tiempo FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1");
        $stmtRacha->execute([':al' => $alumnoId]);
        if ((int)$stmtRacha->fetchColumn() >= 3) {
            $this->intentarOtorgarInsignia($alumnoId, 'racha_fuego', $desbloqueadas);
        }

        if ($tuvoCorreccion && in_array($nivel, ['Autonomo', 'Estrategico'], true)) {
            $this->intentarOtorgarInsignia($alumnoId, 'resiliencia_academica', $desbloqueadas);
        }

        $stmtDest = $this->db->prepare(
            "SELECT COUNT(*) FROM evaluaciones_hito
             WHERE alumno_id = :al AND estado = 'aprobada' AND nivel_dominio IN ('Autonomo', 'Estrategico')"
        );
        $stmtDest->execute([':al' => $alumnoId]);
        if ((int)$stmtDest->fetchColumn() >= 5) {
            $this->intentarOtorgarInsignia($alumnoId, 'sabiduria_compartida', $desbloqueadas);
        }

        $stmtUlt3 = $this->db->prepare(
            "SELECT nivel_dominio FROM evaluaciones_hito
             WHERE alumno_id = :al AND estado = 'aprobada'
             ORDER BY evaluado_en DESC
             LIMIT 3"
        );
        $stmtUlt3->execute([':al' => $alumnoId]);
        $ult3 = $stmtUlt3->fetchAll(PDO::FETCH_COLUMN);
        if (count($ult3) === 3 && count(array_filter($ult3, fn($n) => $n === 'Estrategico')) === 3) {
            $this->intentarOtorgarInsignia($alumnoId, 'perfeccionista', $desbloqueadas);
        }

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

        return $desbloqueadas;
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

        $xpExtra = (int)$ins['xp_extra'];
        if ($xpExtra > 0) {
            $this->sumarXpAlumno($alumnoId, $xpExtra, 'Insignia: ' . $ins['nombre'], 'insignia', $insId);
        }

        $msg = "Has desbloqueado automáticamente la medalla {$ins['nombre']} ({$ins['beneficio_texto']}).";
        $this->db->prepare(
            "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
             VALUES (:al, 'evaluaciones', 'insignia', 'Nueva Insignia Desbloqueada', :msg, '/alumno/insignias', 0)"
        )->execute([
            ':al'  => $alumnoId,
            ':msg' => mb_substr($msg, 0, 255),
        ]);

        $desbloqueadas[] = $ins['nombre'];
    }
}