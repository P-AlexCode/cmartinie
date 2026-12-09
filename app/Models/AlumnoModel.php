<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class AlumnoModel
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

    public function obtenerPerfilGamificado(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.foto_url,
                    pa.matricula, pa.curp, pa.semestre, pa.grado, pa.grupo_codigo,
                    pa.xp_total, pa.racha_entregas_tiempo,
                    c.nombre AS carrera_nombre,
                    ng.numero_nivel, ng.titulo AS nivel_titulo, ng.xp_minimo AS nivel_xp_min
             FROM usuarios u
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             INNER JOIN carreras c ON c.id = pa.carrera_id
             INNER JOIN niveles_gamificacion ng ON ng.id = pa.nivel_id
             WHERE u.id = :al AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId]);
        $perfil = $stmt->fetch();

        if (!$perfil) {
            return [
                'matricula'             => '',
                'semestre'              => 1,
                'grupo_codigo'          => '101',
                'carrera_nombre'        => 'General',
                'xp_total'              => 0,
                'racha_entregas_tiempo' => 0,
                'numero_nivel'          => 1,
                'nivel_titulo'          => 'Iniciado',
                'nivel_xp_min'          => 0,
                'siguiente_nivel'       => null,
                'xp_faltante'           => 0,
                'pct_nivel'             => 100,
            ];
        }

        $stmtSig = $this->db->prepare(
            "SELECT numero_nivel, titulo, xp_minimo
             FROM niveles_gamificacion
             WHERE activo = 1 AND xp_minimo > :xp
             ORDER BY xp_minimo ASC
             LIMIT 1"
        );
        $stmtSig->execute([':xp' => (int)$perfil['xp_total']]);
        $sig = $stmtSig->fetch() ?: null;

        $xpActual = (int)$perfil['xp_total'];
        $xpBase   = (int)$perfil['nivel_xp_min'];

        if ($sig !== null) {
            $xpMeta = (int)$sig['xp_minimo'];
            $rango  = max(1, $xpMeta - $xpBase);
            $avance = max(0, $xpActual - $xpBase);
            $pct    = min(100, (int)round(($avance / $rango) * 100));
            $faltan = max(0, $xpMeta - $xpActual);
        } else {
            $pct    = 100;
            $faltan = 0;
        }

        $perfil['siguiente_nivel'] = $sig;
        $perfil['xp_faltante']     = $faltan;
        $perfil['pct_nivel']       = $pct;

        return $perfil;
    }

    public function obtenerNotificacionesTopbar(int $alumnoId, int $limite = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, categoria, tipo, titulo, mensaje, url_destino, leida, creada_en
             FROM notificaciones
             WHERE usuario_id = :uid
             ORDER BY leida ASC, creada_en DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':uid', $alumnoId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contarNotificacionesNoLeidas(int $alumnoId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notificaciones WHERE usuario_id = :uid AND leida = 0"
        );
        $stmt->execute([':uid' => $alumnoId]);
        return (int)$stmt->fetchColumn();
    }

    public function marcarTodasNotificacionesLeidas(int $alumnoId): void
    {
        $this->db->prepare(
            "UPDATE notificaciones SET leida = 1 WHERE usuario_id = :uid AND leida = 0"
        )->execute([':uid' => $alumnoId]);
    }

    public function obtenerClasesAlumno(int $alumnoId, ?int $cicloId): array
    {
        $sql = "SELECT mg.id, mg.clave, mg.nombre, mg.color_hex,
                       mg.semestre, mg.grado, mg.grupo_codigo,
                       c.nombre AS carrera_nombre,
                       TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre,
                       ud.correo AS docente_correo,
                       mg.proyecto_actual_id,
                       pt.nombre AS proyecto_nombre,
                       pt.estado AS proyecto_estado,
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
                        INNER JOIN hitos h ON h.id = eh.hito_id
                        WHERE eh.materia_grupo_id = mg.id
                          AND eh.alumno_id = :al1
                          AND h.proyecto_id = mg.proyecto_actual_id
                          AND h.activo = 1
                          AND h.eliminado_en IS NULL
                          AND eh.estado = 'aprobada'
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                          )) AS hitos_aprobados,
                       (SELECT COALESCE(SUM(
                            h.peso_porcentual / GREATEST(1, (SELECT COUNT(*) FROM hito_materias hm_c WHERE hm_c.hito_id = h.id))
                        ), 0)
                        FROM hitos h
                        WHERE h.proyecto_id = mg.proyecto_actual_id
                          AND h.activo = 1
                          AND h.eliminado_en IS NULL
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                          )) AS peso_total_materia,
                       (SELECT COALESCE(SUM(
                            h.peso_porcentual / GREATEST(1, (SELECT COUNT(*) FROM hito_materias hm_c2 WHERE hm_c2.hito_id = h.id))
                        ), 0)
                        FROM evaluaciones_hito eh
                        INNER JOIN hitos h ON h.id = eh.hito_id
                        WHERE eh.materia_grupo_id = mg.id
                          AND eh.alumno_id = :al6
                          AND h.proyecto_id = mg.proyecto_actual_id
                          AND h.activo = 1
                          AND h.eliminado_en IS NULL
                          AND eh.estado = 'aprobada'
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                          )) AS peso_aprobado_materia,
                       (SELECT eh2.nivel_dominio
                        FROM evaluaciones_hito eh2
                        WHERE eh2.materia_grupo_id = mg.id
                          AND eh2.alumno_id = :al2
                          AND eh2.nivel_dominio IS NOT NULL
                        ORDER BY eh2.evaluado_en DESC
                        LIMIT 1) AS ultimo_dominio,
                       (SELECT h2.nombre
                        FROM hitos h2
                        LEFT JOIN evaluaciones_hito eh3
                               ON eh3.hito_id = h2.id
                              AND eh3.materia_grupo_id = mg.id
                              AND eh3.alumno_id = :al3
                        WHERE h2.proyecto_id = mg.proyecto_actual_id
                          AND h2.activo = 1
                          AND h2.eliminado_en IS NULL
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h2.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h2.id AND hm1.materia_grupo_id = mg.id)
                          )
                          AND (eh3.id IS NULL OR eh3.estado <> 'aprobada')
                        ORDER BY h2.orden ASC
                        LIMIT 1) AS hito_siguiente_nombre,
                       (SELECT h3.orden
                        FROM hitos h3
                        LEFT JOIN evaluaciones_hito eh4
                               ON eh4.hito_id = h3.id
                              AND eh4.materia_grupo_id = mg.id
                              AND eh4.alumno_id = :al4
                        WHERE h3.proyecto_id = mg.proyecto_actual_id
                          AND h3.activo = 1
                          AND h3.eliminado_en IS NULL
                          AND (
                              NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h3.id)
                              OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h3.id AND hm1.materia_grupo_id = mg.id)
                          )
                          AND (eh4.id IS NULL OR eh4.estado <> 'aprobada')
                        ORDER BY h3.orden ASC
                        LIMIT 1) AS hito_siguiente_orden
                FROM inscripciones_clase ic
                INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id
                INNER JOIN carreras c ON c.id = mg.carrera_id
                INNER JOIN usuarios ud ON ud.id = mg.docente_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
                LEFT JOIN proyectos_transversales pt ON pt.id = mg.proyecto_actual_id
                WHERE ic.alumno_id = :al5
                  AND ic.activo = 1
                  AND mg.activo = 1
                  AND mg.eliminado_en IS NULL";

        $params = [
            ':al1' => $alumnoId,
            ':al2' => $alumnoId,
            ':al3' => $alumnoId,
            ':al4' => $alumnoId,
            ':al5' => $alumnoId,
            ':al6' => $alumnoId,
        ];

        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY mg.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $clases = $stmt->fetchAll();

        foreach ($clases as &$cl) {
            $pesoTot = (float)$cl['peso_total_materia'];
            $pesoApr = (float)$cl['peso_aprobado_materia'];
            if ($pesoTot > 0) {
                $cl['avance_pct'] = min(100, (int)round(($pesoApr / $pesoTot) * 100));
            } else {
                $tot = (int)$cl['total_hitos'];
                $apr = (int)$cl['hitos_aprobados'];
                $cl['avance_pct'] = $tot > 0 ? min(100, (int)round(($apr / $tot) * 100)) : 0;
            }
        }
        unset($cl);

        return $clases;
    }

    public function obtenerRetroalimentacionReciente(int $alumnoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT eh.nivel_dominio, eh.retroalimentacion, eh.evaluado_en,
                    TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre,
                    mg.nombre AS materia_nombre,
                    h.nombre AS hito_nombre
             FROM evaluaciones_hito eh
             INNER JOIN usuarios ud ON ud.id = eh.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = ud.id
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             INNER JOIN hitos h ON h.id = eh.hito_id
             WHERE eh.alumno_id = :al
               AND eh.retroalimentacion IS NOT NULL
               AND eh.retroalimentacion <> ''
             ORDER BY eh.evaluado_en DESC
             LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function obtenerDetalleClaseAlumno(int $alumnoId, int $materiaGrupoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT mg.id, mg.clave, mg.nombre, mg.color_hex,
                    mg.semestre, mg.grado, mg.grupo_codigo,
                    mg.proyecto_actual_id,
                    c.nombre AS carrera_nombre,
                    TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre,
                    ud.correo AS docente_correo
             FROM inscripciones_clase ic
             INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id
             INNER JOIN carreras c ON c.id = mg.carrera_id
             INNER JOIN usuarios ud ON ud.id = mg.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
             WHERE ic.alumno_id = :al
               AND ic.materia_grupo_id = :mg
               AND ic.activo = 1
               AND mg.activo = 1
               AND mg.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId, ':mg' => $materiaGrupoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function obtenerProyectosDeClaseAlumno(int $alumnoId, int $materiaGrupoId, ?int $proyectoActualId): array
    {
        $sql = "SELECT DISTINCT pt.id, pt.nombre, pt.descripcion, pt.metas, pt.productos_esperados,
                       pt.fecha_inicio, pt.fecha_fin, pt.estado
                FROM proyectos_transversales pt
                LEFT JOIN clase_proyectos cp ON cp.proyecto_id = pt.id AND cp.materia_grupo_id = :mg
                WHERE pt.activo = 1
                  AND pt.eliminado_en IS NULL
                  AND (cp.materia_grupo_id IS NOT NULL OR pt.id = :pact)
                ORDER BY (pt.id = :pact2) DESC, pt.fecha_inicio DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':mg'    => $materiaGrupoId,
            ':pact'  => (int)($proyectoActualId ?? 0),
            ':pact2' => (int)($proyectoActualId ?? 0),
        ]);
        $proyectos = $stmt->fetchAll();

        $stmtHitos = $this->db->prepare(
            "SELECT h.id, h.orden, h.nombre, h.descripcion, h.fecha_limite, h.xp_base, h.peso_porcentual,
                    eh.estado, eh.nivel_dominio, eh.calificacion_100,
                    eh.retroalimentacion, eh.xp_otorgado, eh.evaluado_en
             FROM hitos h
             LEFT JOIN evaluaciones_hito eh
                    ON eh.hito_id = h.id
                   AND eh.materia_grupo_id = :mg1
                   AND eh.alumno_id = :al
             WHERE h.proyecto_id = :pid
               AND h.activo = 1
               AND h.eliminado_en IS NULL
               AND (
                   NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                   OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = :mg2)
               )
             ORDER BY h.orden ASC, h.id ASC"
        );

        foreach ($proyectos as &$p) {
            $stmtHitos->execute([
                ':mg1' => $materiaGrupoId,
                ':mg2' => $materiaGrupoId,
                ':al'  => $alumnoId,
                ':pid' => (int)$p['id'],
            ]);
            $hitos = $stmtHitos->fetchAll();

            $matsPorHito = $this->obtenerMapaMateriasPorHitos(array_map(fn($h) => (int)$h['id'], $hitos));

            $aprobados    = 0;
            $xpSum        = 0;
            $pesoTotMat   = 0.0;
            $pesoAprMat   = 0.0;
            $calPondSum   = 0.0;
            $pesoEvalSum  = 0.0;
            $ultimoDom    = null;
            $tieneCorr    = false;

            foreach ($hitos as &$h) {
                $hid     = (int)$h['id'];
                $matsH   = $matsPorHito[$hid] ?? [];
                $divisor = !empty($matsH) ? count($matsH) : 1;
                $pesoH   = (float)$h['peso_porcentual'];
                $pesoMat = round($pesoH / $divisor, 2);

                $otras = [];
                foreach ($matsH as $m) {
                    if ((int)$m['id'] !== $materiaGrupoId) {
                        $otras[] = $m['nombre'] . ' (' . $m['grupo_codigo'] . ')';
                    }
                }

                $h['total_materias_hito'] = $divisor;
                $h['peso_en_materia']     = $pesoMat;
                $h['compartido_con']      = $otras;

                $pesoTotMat += $pesoMat;

                if ($h['estado'] === 'aprobada') {
                    $aprobados++;
                    $pesoAprMat += $pesoMat;
                }
                if ($h['estado'] === 'con_correcciones') {
                    $tieneCorr = true;
                }
                $xpSum += (int)($h['xp_otorgado'] ?? 0);
                if ($h['calificacion_100'] !== null) {
                    $calPondSum  += (float)$h['calificacion_100'] * $pesoMat;
                    $pesoEvalSum += $pesoMat;
                }
                if (!empty($h['nivel_dominio'])) {
                    $ultimoDom = $h['nivel_dominio'];
                }
            }
            unset($h);

            $totalHitos = count($hitos);
            $p['hitos']              = $hitos;
            $p['total_hitos']        = $totalHitos;
            $p['hitos_aprobados']    = $aprobados;
            $p['peso_total_materia'] = round($pesoTotMat, 2);
            $p['avance_pct']         = $pesoTotMat > 0
                ? min(100, (int)round(($pesoAprMat / $pesoTotMat) * 100))
                : ($totalHitos > 0 ? min(100, (int)round(($aprobados / $totalHitos) * 100)) : 0);
            $p['xp_ganado']          = $xpSum;
            $p['promedio']           = $pesoEvalSum > 0 ? round($calPondSum / $pesoEvalSum, 1) : null;
            $p['ultimo_dominio']     = $ultimoDom;
            $p['tiene_corr']         = $tieneCorr;
        }
        unset($p);

        return $proyectos;
    }

    public function obtenerAvisoActivoClase(int $alumnoId, int $materiaId, int $semestre, string $grupoCodigo): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, titulo, mensaje, prioridad, fecha_expiracion, archivo_adjunto_url
             FROM comunicados
             WHERE activo = 1
               AND eliminado_en IS NULL
               AND fecha_expiracion >= CURDATE()
               AND audiencia IN ('Toda la Comunidad Escolar', 'Solo Alumnos')
               AND (filtro_materia_id IS NULL OR filtro_materia_id = :mid)
               AND (filtro_semestre IS NULL OR filtro_semestre = :sem)
               AND (filtro_grupo IS NULL OR filtro_grupo = :gpo)
             ORDER BY (filtro_materia_id IS NOT NULL) DESC, FIELD(prioridad, 'Alta', 'Normal', 'Baja'), creado_en DESC
             LIMIT 1"
        );
        $stmt->execute([
            ':mid' => $materiaId,
            ':sem' => $semestre,
            ':gpo' => $grupoCodigo,
        ]);
        $aviso = $stmt->fetch();

        if ($aviso) {
            $this->db->prepare(
                "INSERT IGNORE INTO comunicado_lecturas (comunicado_id, usuario_id) VALUES (:cid, :uid)"
            )->execute([
                ':cid' => (int)$aviso['id'],
                ':uid' => $alumnoId,
            ]);
            return $aviso;
        }

        return null;
    }

    /**
     * Devuelve los proyectos transversales UNIFICADOS (1 tarjeta por proyecto)
     * con el desglose de materias y porcentajes divididos por hito.
     */
    public function obtenerTodosProyectosAlumno(int $alumnoId, ?int $cicloId): array
    {
        $sql = "SELECT DISTINCT
                       mg.id AS materia_grupo_id,
                       mg.nombre AS materia_nombre,
                       mg.grupo_codigo,
                       mg.color_hex,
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

        // Agrupar filas por proyecto_id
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
                'color_hex'        => $r['color_hex'],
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
            "SELECT eh.hito_id, eh.materia_grupo_id, eh.estado, eh.nivel_dominio,
                    eh.calificacion_100, eh.retroalimentacion, eh.xp_otorgado, eh.evaluado_en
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

            $matsPorHito = $this->obtenerMapaMateriasPorHitos(array_map(fn($h) => (int)$h['id'], $hitosRaw));
            $matsInscritas = $proy['materias'];

            $pesoTotalProyecto  = 0.0;
            $pesoAprobProyecto  = 0.0;
            $calPondSuma        = 0.0;
            $pesoEvalSuma       = 0.0;
            $hitosCompletos     = 0;
            $faseActual         = 1;
            $hitosArmados       = [];

            foreach ($hitosRaw as $idx => $h) {
                $hid     = (int)$h['id'];
                $pesoH   = (float)$h['peso_porcentual'];
                $matsDef = $matsPorHito[$hid] ?? [];

                // Determinar que materias inscritas del alumno aplican a este hito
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
                    $divisor = max(1, count($matsAplicables));
                }

                // Si el hito no corresponde a ninguna materia donde el alumno este inscrito, omitirlo
                if (empty($matsAplicables)) {
                    continue;
                }

                $pctPorMateria = round($pesoH / max(1, $divisor), 2);
                $pesoHitoAlumno = $pctPorMateria * count($matsAplicables);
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
                        'materia_grupo_id'  => $mid,
                        'materia_nombre'    => $mInfo['materia_nombre'],
                        'grupo_codigo'      => $mInfo['grupo_codigo'],
                        'docente_nombre'    => $mInfo['docente_nombre'],
                        'peso_slice'        => $pctPorMateria,
                        'estado'            => $est,
                        'nivel_dominio'     => $ev['nivel_dominio'] ?? null,
                        'calificacion_100'  => $ev['calificacion_100'] ?? null,
                        'retroalimentacion' => $ev['retroalimentacion'] ?? null,
                        'xp_otorgado'       => (int)($ev['xp_otorgado'] ?? 0),
                        'evaluado_en'       => $ev['evaluado_en'] ?? null,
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

            $totalH = count($hitosArmados);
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

    public function obtenerTareasUrgentesAlumno(int $alumnoId, ?int $cicloId, int $limite = 5): array
    {
        $sql = "SELECT mg.id AS materia_grupo_id, mg.nombre AS materia_nombre, mg.grupo_codigo,
                       pt.id AS proyecto_id, pt.nombre AS proyecto_nombre,
                       h.id AS hito_id, h.orden AS hito_orden, h.nombre AS hito_nombre, h.fecha_limite,
                       COALESCE(eh.estado, 'pendiente') AS estado,
                       DATEDIFF(h.fecha_limite, CURDATE()) AS dias_restantes
                FROM inscripciones_clase ic
                INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
                INNER JOIN proyectos_transversales pt ON pt.id = mg.proyecto_actual_id AND pt.activo = 1 AND pt.eliminado_en IS NULL
                INNER JOIN hitos h ON h.proyecto_id = pt.id AND h.activo = 1 AND h.eliminado_en IS NULL
                LEFT JOIN evaluaciones_hito eh
                       ON eh.hito_id = h.id
                      AND eh.materia_grupo_id = mg.id
                      AND eh.alumno_id = ic.alumno_id
                WHERE ic.alumno_id = :al
                  AND ic.activo = 1
                  AND (
                      NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                      OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                  )
                  AND (eh.id IS NULL OR eh.estado <> 'aprobada')";
        $params = [':al' => $alumnoId];
        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }
        $sql .= " ORDER BY (COALESCE(eh.estado, 'pendiente') = 'con_correcciones') DESC,
                           h.fecha_limite ASC, h.orden ASC
                  LIMIT " . max(1, $limite);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerEquiposAlumno(int $alumnoId, ?int $cicloId): array
    {
        $sql = "SELECT e.id AS equipo_id, e.nombre AS equipo_nombre,
                       e.proyecto_id, e.materia_grupo_id,
                       em.es_lider,
                       mg.nombre AS materia_nombre, mg.grupo_codigo,
                       pt.nombre AS proyecto_nombre
                FROM equipo_miembros em
                INNER JOIN equipos e ON e.id = em.equipo_id AND e.activo = 1 AND e.eliminado_en IS NULL
                INNER JOIN materias_grupos mg ON mg.id = e.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
                INNER JOIN proyectos_transversales pt ON pt.id = e.proyecto_id AND pt.activo = 1 AND pt.eliminado_en IS NULL
                WHERE em.alumno_id = :al
                  AND em.activo = 1";
        $params = [':al' => $alumnoId];
        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }
        $sql .= " ORDER BY e.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $equipos = $stmt->fetchAll();

        if (empty($equipos)) {
            return [];
        }

        $stmtTotH = $this->db->prepare(
            "SELECT COUNT(*)
             FROM hitos h
             WHERE h.proyecto_id = :pid
               AND h.activo = 1
               AND h.eliminado_en IS NULL
               AND (
                   NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                   OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = :mg)
               )"
        );
        $stmtMiembros = $this->db->prepare(
            "SELECT em.alumno_id, em.es_lider,
                    TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    (SELECT COUNT(DISTINCT eh.hito_id)
                     FROM evaluaciones_hito eh
                     INNER JOIN hitos h ON h.id = eh.hito_id AND h.proyecto_id = :pid AND h.activo = 1 AND h.eliminado_en IS NULL
                     WHERE eh.alumno_id = em.alumno_id
                       AND eh.materia_grupo_id = :mg1
                       AND eh.estado = 'aprobada'
                       AND (
                           NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                           OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = :mg2)
                       )) AS hitos_aprobados
             FROM equipo_miembros em
             INNER JOIN usuarios u ON u.id = em.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             WHERE em.equipo_id = :eid AND em.activo = 1
             ORDER BY em.es_lider DESC, u.nombre ASC"
        );

        foreach ($equipos as &$eq) {
            $pid = (int)$eq['proyecto_id'];
            $mg  = (int)$eq['materia_grupo_id'];

            $stmtTotH->execute([':pid' => $pid, ':mg' => $mg]);
            $totH = (int)$stmtTotH->fetchColumn();

            $stmtMiembros->execute([
                ':pid' => $pid,
                ':mg1' => $mg,
                ':mg2' => $mg,
                ':eid' => (int)$eq['equipo_id'],
            ]);
            $miembros = $stmtMiembros->fetchAll();

            $aprobPersonal = 0;
            $sumaAprobEq   = 0;
            foreach ($miembros as &$m) {
                $ap = (int)$m['hitos_aprobados'];
                $sumaAprobEq += $ap;
                if ((int)$m['alumno_id'] === $alumnoId) {
                    $aprobPersonal = $ap;
                }
                $m['avance_pct'] = $totH > 0 ? min(100, (int)round(($ap / $totH) * 100)) : 0;
            }
            unset($m);

            $eq['miembros']        = $miembros;
            $eq['avance_personal'] = $totH > 0 ? min(100, (int)round(($aprobPersonal / $totH) * 100)) : 0;
            $eq['avance_equipo']   = ($totH > 0 && !empty($miembros))
                ? min(100, (int)round(($sumaAprobEq / (count($miembros) * $totH)) * 100))
                : 0;
        }
        unset($eq);

        return $equipos;
    }

    private function obtenerMapaMateriasPorHitos(array $hitoIds): array
    {
        if (empty($hitoIds)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($hitoIds), '?'));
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