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

        $ids = array_map(fn($p) => (int)$p['id'], $proyectos);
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

        $stmtHit = $this->db->prepare(
            "SELECT id, proyecto_id, orden, nombre, descripcion, fecha_limite, xp_base
             FROM hitos
             WHERE proyecto_id IN ({$placeholders})
               AND activo = 1
               AND eliminado_en IS NULL
             ORDER BY orden ASC, id ASC"
        );
        $stmtHit->execute($ids);
        $hitosPorProy = [];
        foreach ($stmtHit->fetchAll() as $row) {
            $pid = (int)$row['proyecto_id'];
            $hitosPorProy[$pid][] = [
                'id'          => (int)$row['id'],
                'orden'       => (int)$row['orden'],
                'nombre'      => $row['nombre'],
                'descripcion' => $row['descripcion'] ?? '',
                'fecha'       => $row['fecha_limite'],
                'xp_base'     => (int)$row['xp_base'],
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
        $colabsPorProy = [];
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
            $stmt = $this->db->prepare(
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

            $this->sincronizarDocentesColegiados(
                $proyectoId,
                (int)$d['docente_id'],
                (string)($d['lider_responsabilidad'] ?? ''),
                $d['colaboradores'] ?? []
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
                "INSERT INTO hitos (proyecto_id, orden, nombre, descripcion, fecha_limite, xp_base, activo)
                 VALUES (:pid, :orden, :nombre, :desc, :fecha, :xp, 1)"
            );
            foreach ($d['hitos'] as $idx => $hito) {
                $stmtHito->execute([
                    ':pid'    => $proyectoId,
                    ':orden'  => $idx + 1,
                    ':nombre' => $hito['nombre'],
                    ':desc'   => $hito['descripcion'] !== '' ? $hito['descripcion'] : null,
                    ':fecha'  => $hito['fecha'],
                    ':xp'     => $hito['xp_base'],
                ]);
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

            $this->sincronizarDocentesColegiados(
                $proyectoId,
                (int)$d['docente_id'],
                (string)($d['lider_responsabilidad'] ?? ''),
                $d['colaboradores'] ?? []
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
                 SET orden = :orden, nombre = :nombre, descripcion = :desc, fecha_limite = :fecha, xp_base = :xp
                 WHERE id = :hid AND proyecto_id = :pid AND eliminado_en IS NULL"
            );
            $stmtInsHito = $this->db->prepare(
                "INSERT INTO hitos (proyecto_id, orden, nombre, descripcion, fecha_limite, xp_base, activo)
                 VALUES (:pid, :orden, :nombre, :desc, :fecha, :xp, 1)"
            );

            foreach ($d['hitos'] as $idx => $hito) {
                $hitoId = (int)($hito['id'] ?? 0);
                if ($hitoId > 0) {
                    $stmtUpdHito->execute([
                        ':orden'  => $idx + 1,
                        ':nombre' => $hito['nombre'],
                        ':desc'   => $hito['descripcion'] !== '' ? $hito['descripcion'] : null,
                        ':fecha'  => $hito['fecha'],
                        ':xp'     => $hito['xp_base'],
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
                    ]);
                }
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

    private function sincronizarDocentesColegiados(int $proyectoId, int $liderId, string $liderResp, array $colaboradores): void
    {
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

        foreach ($colaboradores as $col) {
            $colId = (int)($col['docente_id'] ?? 0);
            if ($colId <= 0 || $colId === $liderId) {
                continue;
            }
            $resp = trim((string)($col['responsabilidades'] ?? ''));
            $stmtUpsert->execute([
                ':pid'  => $proyectoId,
                ':did'  => $colId,
                ':rol'  => 'colaborador',
                ':resp' => $resp !== '' ? $resp : null,
            ]);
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