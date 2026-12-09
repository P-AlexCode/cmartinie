<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoProyectosModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCarrerasActivas(): array
    {
        return $this->db->query(
            "SELECT id, clave_corta, nombre, es_tronco_comun
             FROM carreras
             WHERE activo = 1 AND eliminado_en IS NULL
             ORDER BY es_tronco_comun DESC, nombre ASC"
        )->fetchAll();
    }

    public function obtenerDocentesActivos(): array
    {
        return $this->db->query(
            "SELECT u.id,
                    TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    pd.clave_empleado
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = u.id
             WHERE r.clave = 'docente' AND u.activo = 1 AND u.eliminado_en IS NULL
             ORDER BY u.nombre ASC, u.apellidos ASC"
        )->fetchAll();
    }

    public function obtenerMateriasActivas(?int $cicloId): array
    {
        $sql = "SELECT mg.id, mg.clave, mg.nombre, mg.semestre, mg.grupo_codigo,
                       mg.carrera_id, mg.docente_id,
                       c.nombre AS carrera_nombre,
                       TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS docente_nombre
                FROM materias_grupos mg
                INNER JOIN carreras c ON c.id = mg.carrera_id
                INNER JOIN usuarios u ON u.id = mg.docente_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
                WHERE mg.activo = 1
                  AND mg.eliminado_en IS NULL";
        $params = [];

        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY mg.semestre ASC, mg.grupo_codigo ASC, mg.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerProyectos(?int $cicloId): array
    {
        $sql = "SELECT pt.id, pt.ciclo_id, pt.nombre, pt.descripcion, pt.metas,
                       pt.productos_esperados, pt.tipo_aprobacion,
                       pt.semestre, pt.grado, pt.docente_responsable_id,
                       TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS docente_nombre,
                       pd.clave_empleado AS docente_clave,
                       pt.fecha_inicio, pt.fecha_fin, pt.estado, pt.activo
                FROM proyectos_transversales pt
                INNER JOIN usuarios u ON u.id = pt.docente_responsable_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = pt.docente_responsable_id
                WHERE pt.eliminado_en IS NULL";
        $params = [];

        if ($cicloId !== null) {
            $sql .= " AND pt.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY pt.activo DESC, pt.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $proyectos = $stmt->fetchAll();

        if (empty($proyectos)) {
            return [];
        }

        $ids          = array_map(fn($p) => (int)$p['id'], $proyectos);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmtCar = $this->db->prepare(
            "SELECT pc.proyecto_id, c.id AS carrera_id, c.nombre, c.es_tronco_comun
             FROM proyecto_carreras pc
             INNER JOIN carreras c ON c.id = pc.carrera_id
             WHERE pc.proyecto_id IN ({$placeholders})
             ORDER BY c.es_tronco_comun DESC, c.nombre ASC"
        );
        $stmtCar->execute($ids);
        $carrerasPorProy = [];
        foreach ($stmtCar->fetchAll() as $row) {
            $pid = (int)$row['proyecto_id'];
            $carrerasPorProy[$pid][] = [
                'id'        => (int)$row['carrera_id'],
                'nombre'    => $row['nombre'],
                'es_tronco' => (int)$row['es_tronco_comun'] === 1,
            ];
        }

        $stmtMat = $this->db->prepare(
            "SELECT DISTINCT rel.proyecto_id, mg.id AS materia_id, mg.nombre, mg.grupo_codigo, mg.semestre,
                    TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS docente_nombre
             FROM (
                 SELECT proyecto_id, materia_grupo_id FROM clase_proyectos
                 UNION
                 SELECT proyecto_actual_id AS proyecto_id, id AS materia_grupo_id
                 FROM materias_grupos
                 WHERE proyecto_actual_id IS NOT NULL
             ) rel
             INNER JOIN materias_grupos mg ON mg.id = rel.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             INNER JOIN usuarios u ON u.id = mg.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
             WHERE rel.proyecto_id IN ({$placeholders})
             ORDER BY mg.grupo_codigo ASC, mg.nombre ASC"
        );
        $stmtMat->execute($ids);
        $materiasPorProy = [];
        foreach ($stmtMat->fetchAll() as $row) {
            $pid = (int)$row['proyecto_id'];
            $materiasPorProy[$pid][] = [
                'id'             => (int)$row['materia_id'],
                'nombre'         => $row['nombre'],
                'grupo_codigo'   => $row['grupo_codigo'],
                'semestre'       => (int)$row['semestre'],
                'docente_nombre' => $row['docente_nombre'],
                'label'          => $row['nombre'] . ' (Gpo ' . $row['grupo_codigo'] . ')',
            ];
        }

        $stmtHit = $this->db->prepare(
            "SELECT id, proyecto_id, orden, nombre, descripcion, fecha_limite, xp_base, peso_porcentual
             FROM hitos
             WHERE proyecto_id IN ({$placeholders})
               AND activo = 1
               AND eliminado_en IS NULL
             ORDER BY orden ASC, id ASC"
        );
        $stmtHit->execute($ids);
        $hitosRows = $stmtHit->fetchAll();

        $hitoMateriasMap = [];
        if (!empty($hitosRows)) {
            $hitoIds = array_map(fn($h) => (int)$h['id'], $hitosRows);
            $phHitos = implode(',', array_fill(0, count($hitoIds), '?'));
            $stmtHm  = $this->db->prepare(
                "SELECT hm.hito_id, mg.id AS materia_id, mg.nombre, mg.grupo_codigo
                 FROM hito_materias hm
                 INNER JOIN materias_grupos mg ON mg.id = hm.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
                 WHERE hm.hito_id IN ({$phHitos})
                 ORDER BY mg.grupo_codigo ASC, mg.nombre ASC"
            );
            $stmtHm->execute($hitoIds);
            foreach ($stmtHm->fetchAll() as $hm) {
                $hitoMateriasMap[(int)$hm['hito_id']][] = [
                    'id'    => (int)$hm['materia_id'],
                    'label' => $hm['nombre'] . ' (' . $hm['grupo_codigo'] . ')',
                ];
            }
        }

        $hitosPorProy = [];
        foreach ($hitosRows as $row) {
            $pid     = (int)$row['proyecto_id'];
            $hid     = (int)$row['id'];
            $peso    = (float)$row['peso_porcentual'];
            $matsH   = $hitoMateriasMap[$hid] ?? [];
            $numMats = count($matsH);
            $pctCada = $numMats > 0 ? round($peso / $numMats, 2) : $peso;

            $hitosPorProy[$pid][] = [
                'id'               => $hid,
                'orden'            => (int)$row['orden'],
                'nombre'           => $row['nombre'],
                'descripcion'      => $row['descripcion'] ?? '',
                'fecha'            => $row['fecha_limite'],
                'xp_base'          => (int)$row['xp_base'],
                'peso_porcentual'  => $peso,
                'materias_ids'     => array_map(fn($m) => (int)$m['id'], $matsH),
                'materias_detalle' => $matsH,
                'pct_por_materia'  => $pctCada,
            ];
        }

        $stmtCol = $this->db->prepare(
            "SELECT pdoc.proyecto_id, pdoc.docente_id, pdoc.rol_colegiado, pdoc.responsabilidades,
                    TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS docente_nombre,
                    pd.clave_empleado
             FROM proyecto_docentes pdoc
             INNER JOIN usuarios u ON u.id = pdoc.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = pdoc.docente_id
             WHERE pdoc.proyecto_id IN ({$placeholders})
               AND pdoc.activo = 1
             ORDER BY FIELD(pdoc.rol_colegiado, 'lider', 'colaborador'), u.nombre ASC"
        );
        $stmtCol->execute($ids);
        $colabsPorProy    = [];
        $liderRespPorProy = [];
        foreach ($stmtCol->fetchAll() as $row) {
            $pid = (int)$row['proyecto_id'];
            if ($row['rol_colegiado'] === 'lider') {
                $liderRespPorProy[$pid] = $row['responsabilidades'] ?? '';
                continue;
            }
            $colabsPorProy[$pid][] = [
                'docente_id'        => (int)$row['docente_id'],
                'label'             => $row['docente_nombre'] . ' (' . $row['clave_empleado'] . ')',
                'nombre'            => $row['docente_nombre'],
                'responsabilidades' => $row['responsabilidades'] ?? '',
            ];
        }

        foreach ($proyectos as &$p) {
            $pid = (int)$p['id'];
            $p['carreras']              = $carrerasPorProy[$pid] ?? [];
            $p['materias']              = $materiasPorProy[$pid] ?? [];
            $p['hitos']                 = $hitosPorProy[$pid] ?? [];
            $p['colaboradores']         = $colabsPorProy[$pid] ?? [];
            $p['lider_responsabilidad'] = $liderRespPorProy[$pid] ?? '';
        }
        unset($p);

        return $proyectos;
    }

    public function resolverDocentePorReferencia(string $ref): ?int
    {
        $limpio = trim($ref);
        if ($limpio === '') {
            return null;
        }

        if (preg_match('/\(([^)]+)\)$/', $limpio, $m)) {
            $clave = strtoupper(trim($m[1]));
            $stmt  = $this->db->prepare(
                "SELECT pd.usuario_id
                 FROM perfiles_docente pd
                 INNER JOIN usuarios u ON u.id = pd.usuario_id
                 WHERE UPPER(pd.clave_empleado) = :clave AND u.activo = 1 AND u.eliminado_en IS NULL
                 LIMIT 1"
            );
            $stmt->execute([':clave' => $clave]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int)$id;
            }
        }

        $stmt = $this->db->prepare(
            "SELECT pd.usuario_id
             FROM perfiles_docente pd
             INNER JOIN usuarios u ON u.id = pd.usuario_id
             WHERE u.activo = 1 AND u.eliminado_en IS NULL
               AND (
                   UPPER(pd.clave_empleado) = UPPER(:ref1)
                   OR LOWER(TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos))) = LOWER(:ref2)
               )
             LIMIT 1"
        );
        $stmt->execute([':ref1' => $limpio, ':ref2' => $limpio]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    public function crearProyecto(array $d, int $actorId, string $ip): int
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO proyectos_transversales
                    (ciclo_id, nombre, descripcion, metas, productos_esperados,
                     semestre, grado, docente_responsable_id, tipo_aprobacion,
                     fecha_inicio, fecha_fin, estado, activo)
                 VALUES
                    (:ciclo, :nombre, :desc, :metas, :prod,
                     :sem, :grado, :docente, :tipo_aprob,
                     :inicio, :fin, 'en_curso', 1)"
            );
            $stmt->execute([
                ':ciclo'      => $d['ciclo_id'],
                ':nombre'     => $d['nombre'],
                ':desc'       => $d['descripcion'] !== '' ? $d['descripcion'] : null,
                ':metas'      => $d['metas'] !== '' ? $d['metas'] : null,
                ':prod'       => $d['productos_esperados'] !== '' ? $d['productos_esperados'] : null,
                ':sem'        => $d['semestre'],
                ':grado'      => $d['grado'],
                ':docente'    => $d['docente_id'],
                ':tipo_aprob' => $d['tipo_aprobacion'],
                ':inicio'     => $d['fecha_inicio'],
                ':fin'        => $d['fecha_fin'],
            ]);
            $proyectoId = (int)$this->db->lastInsertId();

            $materiasProyecto = $this->sincronizarMateriasProyecto($proyectoId, $d['materias_ids'] ?? []);

            $this->sincronizarDocentesColegiados(
                $proyectoId,
                (int)$d['docente_id'],
                (string)($d['lider_responsabilidad'] ?? ''),
                $d['colaboradores'] ?? [],
                $materiasProyecto
            );

            $stmtCar = $this->db->prepare(
                "INSERT INTO proyecto_carreras (proyecto_id, carrera_id) VALUES (:pid, :cid)"
            );
            foreach ($d['carreras_ids'] as $cid) {
                $stmtCar->execute([
                    ':pid' => $proyectoId,
                    ':cid' => (int)$cid,
                ]);
            }

            $stmtHito = $this->db->prepare(
                "INSERT INTO hitos (proyecto_id, orden, nombre, descripcion, fecha_limite, xp_base, peso_porcentual, activo)
                 VALUES (:pid, :orden, :nombre, :desc, :fecha, :xp, :peso, 1)"
            );
            foreach ($d['hitos'] as $idx => $hito) {
                $stmtHito->execute([
                    ':pid'    => $proyectoId,
                    ':orden'  => $idx + 1,
                    ':nombre' => $hito['nombre'],
                    ':desc'   => $hito['descripcion'] !== '' ? $hito['descripcion'] : null,
                    ':fecha'  => $hito['fecha'],
                    ':xp'     => $hito['xp_base'],
                    ':peso'   => $hito['peso_porcentual'],
                ]);
                $hitoId = (int)$this->db->lastInsertId();
                $this->sincronizarMateriasHito($hitoId, $hito['materias_ids'] ?? [], $materiasProyecto);
            }

            $this->registrarBitacora($actorId, 'alta_proyecto_abp', 'proyectos_transversales', $proyectoId, $ip);
            $this->db->commit();

            return $proyectoId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function editarProyecto(int $proyectoId, array $d, int $actorId, string $ip): void
    {
        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE proyectos_transversales
                 SET nombre = :nombre,
                     descripcion = :desc,
                     metas = :metas,
                     productos_esperados = :prod,
                     semestre = :sem,
                     grado = :grado,
                     docente_responsable_id = :docente,
                     tipo_aprobacion = :tipo_aprob,
                     fecha_inicio = :inicio,
                     fecha_fin = :fin
                 WHERE id = :id AND eliminado_en IS NULL"
            )->execute([
                ':nombre'     => $d['nombre'],
                ':desc'       => $d['descripcion'] !== '' ? $d['descripcion'] : null,
                ':metas'      => $d['metas'] !== '' ? $d['metas'] : null,
                ':prod'       => $d['productos_esperados'] !== '' ? $d['productos_esperados'] : null,
                ':sem'        => $d['semestre'],
                ':grado'      => $d['grado'],
                ':docente'    => $d['docente_id'],
                ':tipo_aprob' => $d['tipo_aprobacion'],
                ':inicio'     => $d['fecha_inicio'],
                ':fin'        => $d['fecha_fin'],
                ':id'         => $proyectoId,
            ]);

            $materiasProyecto = $this->sincronizarMateriasProyecto($proyectoId, $d['materias_ids'] ?? []);

            $this->sincronizarDocentesColegiados(
                $proyectoId,
                (int)$d['docente_id'],
                (string)($d['lider_responsabilidad'] ?? ''),
                $d['colaboradores'] ?? [],
                $materiasProyecto
            );

            $this->db->prepare("DELETE FROM proyecto_carreras WHERE proyecto_id = :pid")
                     ->execute([':pid' => $proyectoId]);

            $stmtCar = $this->db->prepare(
                "INSERT INTO proyecto_carreras (proyecto_id, carrera_id) VALUES (:pid, :cid)"
            );
            foreach ($d['carreras_ids'] as $cid) {
                $stmtCar->execute([
                    ':pid' => $proyectoId,
                    ':cid' => (int)$cid,
                ]);
            }

            $stmtUpdHito = $this->db->prepare(
                "UPDATE hitos
                 SET orden = :orden, nombre = :nombre, descripcion = :desc,
                     fecha_limite = :fecha, xp_base = :xp, peso_porcentual = :peso,
                     activo = 1, eliminado_en = NULL
                 WHERE id = :hid AND proyecto_id = :pid"
            );
            $stmtInsHito = $this->db->prepare(
                "INSERT INTO hitos (proyecto_id, orden, nombre, descripcion, fecha_limite, xp_base, peso_porcentual, activo)
                 VALUES (:pid, :orden, :nombre, :desc, :fecha, :xp, :peso, 1)"
            );

            $hitosConservados = [];
            foreach ($d['hitos'] as $idx => $hito) {
                $hitoId = (int)($hito['id'] ?? 0);
                if ($hitoId > 0) {
                    $stmtUpdHito->execute([
                        ':orden'  => $idx + 1,
                        ':nombre' => $hito['nombre'],
                        ':desc'   => $hito['descripcion'] !== '' ? $hito['descripcion'] : null,
                        ':fecha'  => $hito['fecha'],
                        ':xp'     => $hito['xp_base'],
                        ':peso'   => $hito['peso_porcentual'],
                        ':hid'    => $hitoId,
                        ':pid'    => $proyectoId,
                    ]);
                } else {
                    $stmtInsHito->execute([
                        ':pid'    => $proyectoId,
                        ':orden'  => $idx + 1,
                        ':nombre' => $hito['nombre'],
                        ':desc'   => $hito['descripcion'] !== '' ? $hito['descripcion'] : null,
                        ':fecha'  => $hito['fecha'],
                        ':xp'     => $hito['xp_base'],
                        ':peso'   => $hito['peso_porcentual'],
                    ]);
                    $hitoId = (int)$this->db->lastInsertId();
                }

                $hitosConservados[] = $hitoId;
                $this->sincronizarMateriasHito($hitoId, $hito['materias_ids'] ?? [], $materiasProyecto);
            }

            // Baja logica para hitos que fueron retirados en la edicion
            if (!empty($hitosConservados)) {
                $phKeep = implode(',', array_fill(0, count($hitosConservados), '?'));
                $this->db->prepare(
                    "UPDATE hitos
                     SET activo = 0, eliminado_en = NOW()
                     WHERE proyecto_id = ?
                       AND activo = 1
                       AND eliminado_en IS NULL
                       AND id NOT IN ({$phKeep})"
                )->execute(array_merge([$proyectoId], $hitosConservados));
            }

            $this->registrarBitacora($actorId, 'editar_proyecto_abp', 'proyectos_transversales', $proyectoId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function alternarEstadoProyecto(int $proyectoId, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare(
            "SELECT activo, estado FROM proyectos_transversales WHERE id = :id AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':id' => $proyectoId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('El proyecto transversal no existe.');
        }

        $nuevoActivo = (int)$row['activo'] === 1 ? 0 : 1;
        $nuevoEstado = $nuevoActivo === 0
            ? 'baja'
            : ($row['estado'] === 'concluido' ? 'concluido' : 'en_curso');

        $this->db->prepare(
            "UPDATE proyectos_transversales SET activo = :act, estado = :est WHERE id = :id"
        )->execute([
            ':act' => $nuevoActivo,
            ':est' => $nuevoEstado,
            ':id'  => $proyectoId,
        ]);

        $this->registrarBitacora(
            $actorId,
            $nuevoActivo === 0 ? 'baja_proyecto_abp' : 'reactivar_proyecto_abp',
            'proyectos_transversales',
            $proyectoId,
            $ip
        );

        return $nuevoActivo;
    }

    public function bajaMasivaProyectos(array $ids, int $actorId, string $ip): int
    {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (empty($idsLimpios)) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE proyectos_transversales
                 SET activo = 0, estado = 'baja'
                 WHERE id = :id AND eliminado_en IS NULL"
            );

            $afectados = 0;
            foreach ($idsLimpios as $id) {
                $stmt->execute([':id' => $id]);
                if ($stmt->rowCount() > 0) {
                    $afectados++;
                    $this->registrarBitacora($actorId, 'baja_masiva_proyecto_abp', 'proyectos_transversales', $id, $ip);
                }
            }

            $this->db->commit();
            return $afectados;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function sincronizarMateriasProyecto(int $proyectoId, array $materiasIds): array
    {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $materiasIds), fn($id) => $id > 0)));

        $validos = [];
        if (!empty($idsLimpios)) {
            $ph      = implode(',', array_fill(0, count($idsLimpios), '?'));
            $stmtVal = $this->db->prepare(
                "SELECT id FROM materias_grupos WHERE id IN ({$ph}) AND activo = 1 AND eliminado_en IS NULL"
            );
            $stmtVal->execute($idsLimpios);
            $validos = array_map('intval', $stmtVal->fetchAll(PDO::FETCH_COLUMN));
        }

        if (empty($validos)) {
            $this->db->prepare("DELETE FROM clase_proyectos WHERE proyecto_id = :pid")
                     ->execute([':pid' => $proyectoId]);
            $this->db->prepare("UPDATE materias_grupos SET proyecto_actual_id = NULL WHERE proyecto_actual_id = :pid")
                     ->execute([':pid' => $proyectoId]);
            return [];
        }

        $phVal = implode(',', array_fill(0, count($validos), '?'));
        $this->db->prepare(
            "DELETE FROM clase_proyectos WHERE proyecto_id = ? AND materia_grupo_id NOT IN ({$phVal})"
        )->execute(array_merge([$proyectoId], $validos));

        $this->db->prepare(
            "UPDATE materias_grupos SET proyecto_actual_id = NULL WHERE proyecto_actual_id = ? AND id NOT IN ({$phVal})"
        )->execute(array_merge([$proyectoId], $validos));

        $stmtUpsertCp = $this->db->prepare(
            "INSERT INTO clase_proyectos (materia_grupo_id, proyecto_id, es_principal)
             VALUES (:mg, :pid, 1)
             ON DUPLICATE KEY UPDATE es_principal = 1"
        );
        $stmtUpdMg = $this->db->prepare(
            "UPDATE materias_grupos SET proyecto_actual_id = :pid WHERE id = :mg"
        );

        foreach ($validos as $mgId) {
            $stmtUpsertCp->execute([':mg' => $mgId, ':pid' => $proyectoId]);
            $stmtUpdMg->execute([':pid' => $proyectoId, ':mg' => $mgId]);
        }

        return $validos;
    }

    private function sincronizarMateriasHito(int $hitoId, array $materiasHitoIds, array $materiasProyecto): void
    {
        $this->db->prepare("DELETE FROM hito_materias WHERE hito_id = :hid")
                 ->execute([':hid' => $hitoId]);

        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $materiasHitoIds), fn($id) => $id > 0)));
        if (!empty($materiasProyecto)) {
            $idsLimpios = array_values(array_intersect($idsLimpios, $materiasProyecto));
            if (empty($idsLimpios)) {
                $idsLimpios = $materiasProyecto;
            }
        }

        if (empty($idsLimpios)) {
            return;
        }

        $stmtIns = $this->db->prepare(
            "INSERT IGNORE INTO hito_materias (hito_id, materia_grupo_id) VALUES (:hid, :mg)"
        );
        foreach ($idsLimpios as $mgId) {
            $stmtIns->execute([':hid' => $hitoId, ':mg' => $mgId]);
        }
    }

    private function sincronizarDocentesColegiados(
        int $proyectoId,
        int $liderId,
        string $liderResp,
        array $colaboradores,
        array $materiasProyecto = []
    ): void {
        $this->db->prepare(
            "UPDATE proyecto_docentes SET activo = 0 WHERE proyecto_id = :pid"
        )->execute([':pid' => $proyectoId]);

        $stmtUpsert = $this->db->prepare(
            "INSERT INTO proyecto_docentes (proyecto_id, docente_id, rol_colegiado, responsabilidades, activo)
             VALUES (:pid, :did, :rol, :resp, 1)
             ON DUPLICATE KEY UPDATE rol_colegiado = VALUES(rol_colegiado), responsabilidades = VALUES(responsabilidades), activo = 1"
        );

        $stmtUpsert->execute([
            ':pid'  => $proyectoId,
            ':did'  => $liderId,
            ':rol'  => 'lider',
            ':resp' => trim($liderResp) !== '' ? trim($liderResp) : null,
        ]);

        $registrados = [$liderId => true];

        foreach ($colaboradores as $col) {
            $colId = (int)($col['docente_id'] ?? 0);
            if ($colId <= 0 || isset($registrados[$colId])) {
                continue;
            }
            $registrados[$colId] = true;
            $resp = trim((string)($col['responsabilidades'] ?? ''));
            $stmtUpsert->execute([
                ':pid'  => $proyectoId,
                ':did'  => $colId,
                ':rol'  => 'colaborador',
                ':resp' => $resp !== '' ? $resp : null,
            ]);
        }

        if (!empty($materiasProyecto)) {
            $ph         = implode(',', array_fill(0, count($materiasProyecto), '?'));
            $stmtDocMat = $this->db->prepare(
                "SELECT docente_id, GROUP_CONCAT(CONCAT(nombre, ' (', grupo_codigo, ')') SEPARATOR ', ') AS mats
                 FROM materias_grupos
                 WHERE id IN ({$ph}) AND activo = 1 AND eliminado_en IS NULL
                 GROUP BY docente_id"
            );
            $stmtDocMat->execute($materiasProyecto);
            foreach ($stmtDocMat->fetchAll() as $dm) {
                $did = (int)$dm['docente_id'];
                if ($did <= 0 || isset($registrados[$did])) {
                    continue;
                }
                $registrados[$did] = true;
                $stmtUpsert->execute([
                    ':pid'  => $proyectoId,
                    ':did'  => $did,
                    ':rol'  => 'colaborador',
                    ':resp' => 'Titular de: ' . $dm['mats'],
                ]);
            }
        }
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