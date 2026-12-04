<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoCiclosModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCiclos(): array
    {
        return $this->db->query(
            "SELECT id, anio, tipo_periodo, nombre, nombre_corto,
                    fecha_inicio, fecha_fin, dias_efectivos,
                    habilitado_busquedas, es_actual, cerrado, cerrado_en, activo
             FROM ciclos_escolares
             WHERE eliminado_en IS NULL
             ORDER BY es_actual DESC, anio DESC, fecha_inicio DESC, id DESC"
        )->fetchAll();
    }

    public function obtenerCicloActual(): ?array
    {
        $row = $this->db->query(
            "SELECT id, anio, tipo_periodo, nombre, nombre_corto,
                    fecha_inicio, fecha_fin, dias_efectivos,
                    habilitado_busquedas, es_actual, cerrado
             FROM ciclos_escolares
             WHERE es_actual = 1 AND activo = 1 AND eliminado_en IS NULL
             LIMIT 1"
        )->fetch();

        return $row ?: null;
    }

    public function obtenerResumenCierre(?int $cicloId): array
    {
        $alumnosInscritos = (int)$this->db->query(
            "SELECT COUNT(*)
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE r.clave = 'alumno' AND u.activo = 1 AND u.eliminado_en IS NULL"
        )->fetchColumn();

        if ($cicloId === null) {
            return [
                'alumnos_inscritos'   => $alumnosInscritos,
                'promedio_general'    => 0,
                'alumnos_riesgo'      => 0,
                'pct_calificaciones'  => 100,
                'pct_hitos_evaluados' => 100,
                'total_evals'         => 0,
                'total_hitos'         => 0,
            ];
        }

        $stmtProm = $this->db->prepare(
            "SELECT AVG(eh.calificacion_100)
             FROM evaluaciones_hito eh
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             WHERE mg.ciclo_id = :cid AND eh.calificacion_100 IS NOT NULL"
        );
        $stmtProm->execute([':cid' => $cicloId]);
        $promRaw = $stmtProm->fetchColumn();
        $promedioGeneral = ($promRaw !== false && $promRaw !== null) ? (int)round((float)$promRaw) : 0;

        $stmtRiesgo = $this->db->prepare(
            "SELECT COUNT(DISTINCT eh.alumno_id)
             FROM evaluaciones_hito eh
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             INNER JOIN usuarios u ON u.id = eh.alumno_id
             WHERE mg.ciclo_id = :cid
               AND u.activo = 1
               AND u.eliminado_en IS NULL
               AND (eh.nivel_dominio = 'Preformal' OR eh.calificacion_100 < 70)"
        );
        $stmtRiesgo->execute([':cid' => $cicloId]);
        $alumnosRiesgo = (int)$stmtRiesgo->fetchColumn();

        $stmtEvals = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN eh.calificacion_100 IS NOT NULL THEN 1 ELSE 0 END) AS capturadas
             FROM evaluaciones_hito eh
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             WHERE mg.ciclo_id = :cid"
        );
        $stmtEvals->execute([':cid' => $cicloId]);
        $evRow = $stmtEvals->fetch() ?: ['total' => 0, 'capturadas' => 0];
        $totalEvals = (int)$evRow['total'];
        $pctCalif = $totalEvals > 0
            ? (int)round(((int)$evRow['capturadas'] / $totalEvals) * 100)
            : 100;

        $stmtHitos = $this->db->prepare(
            "SELECT h.id,
                    COUNT(eh.id) AS total_e,
                    SUM(CASE WHEN eh.estado = 'aprobada' THEN 1 ELSE 0 END) AS aprobadas
             FROM hitos h
             INNER JOIN proyectos_transversales pt ON pt.id = h.proyecto_id
             LEFT JOIN evaluaciones_hito eh ON eh.hito_id = h.id
             WHERE pt.ciclo_id = :cid
               AND pt.activo = 1
               AND pt.eliminado_en IS NULL
               AND h.activo = 1
               AND h.eliminado_en IS NULL
             GROUP BY h.id"
        );
        $stmtHitos->execute([':cid' => $cicloId]);
        $hitosRows = $stmtHitos->fetchAll();
        $totalHitos = count($hitosRows);
        $hitosCompletos = 0;

        foreach ($hitosRows as $hr) {
            if ((int)$hr['total_e'] > 0 && (int)$hr['aprobadas'] === (int)$hr['total_e']) {
                $hitosCompletos++;
            }
        }
        $pctHitos = $totalHitos > 0 ? (int)round(($hitosCompletos / $totalHitos) * 100) : 100;

        return [
            'alumnos_inscritos'   => $alumnosInscritos,
            'promedio_general'    => $promedioGeneral,
            'alumnos_riesgo'      => $alumnosRiesgo,
            'pct_calificaciones'  => $pctCalif,
            'pct_hitos_evaluados' => $pctHitos,
            'total_evals'         => $totalEvals,
            'total_hitos'         => $totalHitos,
        ];
    }

    public function existeTraslapeFechas(string $fechaInicio, string $fechaFin): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM ciclos_escolares
             WHERE eliminado_en IS NULL
               AND activo = 1
               AND fecha_inicio <= :fin
               AND fecha_fin >= :inicio"
        );
        $stmt->execute([
            ':inicio' => $fechaInicio,
            ':fin'    => $fechaFin,
        ]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function crearCiclo(array $d, int $actorId, string $ip): int
    {
        try {
            $this->db->beginTransaction();

            $tieneActual = (int)$this->db->query(
                "SELECT COUNT(*) FROM ciclos_escolares WHERE es_actual = 1 AND activo = 1 AND eliminado_en IS NULL"
            )->fetchColumn() > 0;

            $esActual = (!$tieneActual && $d['habilitado_busquedas'] === 1) ? 1 : 0;

            $stmt = $this->db->prepare(
                "INSERT INTO ciclos_escolares
                    (anio, tipo_periodo, nombre, nombre_corto, fecha_inicio, fecha_fin, dias_efectivos, habilitado_busquedas, es_actual, activo)
                 VALUES
                    (:anio, :tipo, :nombre, :corto, :inicio, :fin, :dias, :hab, :actual, 1)"
            );
            $stmt->execute([
                ':anio'   => $d['anio'],
                ':tipo'   => $d['tipo_periodo'],
                ':nombre' => $d['nombre'],
                ':corto'  => $d['nombre_corto'],
                ':inicio' => $d['fecha_inicio'],
                ':fin'    => $d['fecha_fin'],
                ':dias'   => $d['dias_efectivos'],
                ':hab'    => $d['habilitado_busquedas'],
                ':actual' => $esActual,
            ]);
            $cicloId = (int)$this->db->lastInsertId();

            if ($esActual === 1) {
                $this->sincronizarConfiguracionCiclo($cicloId);
            }

            $this->registrarBitacora($actorId, 'alta_ciclo_escolar', 'ciclos_escolares', $cicloId, $ip);
            $this->db->commit();

            return $cicloId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function alternarHabilitacion(int $cicloId, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare(
            "SELECT habilitado_busquedas, es_actual FROM ciclos_escolares WHERE id = :id AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':id' => $cicloId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('El periodo escolar no existe.');
        }

        if ((int)$row['es_actual'] === 1 && (int)$row['habilitado_busquedas'] === 1) {
            throw new RuntimeException('No puedes deshabilitar el ciclo escolar en curso. Primero ciérralo o activa otro periodo.');
        }

        $nuevo = (int)$row['habilitado_busquedas'] === 1 ? 0 : 1;
        $this->db->prepare("UPDATE ciclos_escolares SET habilitado_busquedas = :hab WHERE id = :id")
                 ->execute([':hab' => $nuevo, ':id' => $cicloId]);

        $this->registrarBitacora($actorId, $nuevo === 1 ? 'habilitar_ciclo' : 'deshabilitar_ciclo', 'ciclos_escolares', $cicloId, $ip);
        return $nuevo;
    }

    public function deshabilitarMasivo(array $ids, int $actorId, string $ip): int
    {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (empty($idsLimpios)) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE ciclos_escolares
                 SET habilitado_busquedas = 0
                 WHERE id = :id
                   AND es_actual = 0
                   AND eliminado_en IS NULL"
            );

            $afectados = 0;
            foreach ($idsLimpios as $id) {
                $stmt->execute([':id' => $id]);
                if ($stmt->rowCount() > 0) {
                    $afectados++;
                    $this->registrarBitacora($actorId, 'deshabilitar_ciclo_masivo', 'ciclos_escolares', $id, $ip);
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

    public function activarComoActual(int $cicloId, int $actorId, string $ip): void
    {
        $stmt = $this->db->prepare(
            "SELECT id, cerrado FROM ciclos_escolares WHERE id = :id AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':id' => $cicloId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('El ciclo escolar seleccionado no existe.');
        }
        if ((int)$row['cerrado'] === 1) {
            throw new RuntimeException('Un ciclo escolar ya cerrado no puede reactivarse como periodo en curso.');
        }

        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE ciclos_escolares SET es_actual = 0 WHERE es_actual = 1");
            $this->db->prepare(
                "UPDATE ciclos_escolares SET es_actual = 1, habilitado_busquedas = 1, activo = 1 WHERE id = :id"
            )->execute([':id' => $cicloId]);

            $this->sincronizarConfiguracionCiclo($cicloId);
            $this->registrarBitacora($actorId, 'activar_ciclo_actual', 'ciclos_escolares', $cicloId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cerrarCicloActual(int $cicloId, int $actorId, string $ip): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT id, nombre, es_actual, cerrado
             FROM ciclos_escolares
             WHERE id = :id AND eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $cicloId]);
        $ciclo = $stmt->fetch();

        if (!$ciclo || (int)$ciclo['es_actual'] !== 1 || (int)$ciclo['cerrado'] === 1) {
            throw new RuntimeException('El ciclo indicado no está activo o ya fue cerrado.');
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE ciclos_escolares
                 SET cerrado = 1, cerrado_en = NOW(), es_actual = 0
                 WHERE id = :id"
            )->execute([':id' => $cicloId]);

            $this->db->prepare(
                "UPDATE proyectos_transversales
                 SET estado = 'concluido'
                 WHERE ciclo_id = :cid AND estado = 'en_curso' AND activo = 1"
            )->execute([':cid' => $cicloId]);

            $siguiente = $this->db->prepare(
                "SELECT id, nombre
                 FROM ciclos_escolares
                 WHERE id <> :id AND cerrado = 0 AND activo = 1 AND eliminado_en IS NULL
                 ORDER BY fecha_inicio ASC
                 LIMIT 1"
            );
            $siguiente->execute([':id' => $cicloId]);
            $nextRow = $siguiente->fetch();

            if ($nextRow) {
                $nextId = (int)$nextRow['id'];
                $this->db->prepare(
                    "UPDATE ciclos_escolares SET es_actual = 1, habilitado_busquedas = 1 WHERE id = :id"
                )->execute([':id' => $nextId]);
                $this->sincronizarConfiguracionCiclo($nextId);
            } else {
                $this->sincronizarConfiguracionCiclo(null);
            }

            $this->registrarBitacora($actorId, 'cerrar_ciclo_escolar', 'ciclos_escolares', $cicloId, $ip);
            $this->db->commit();

            return $nextRow ? (string)$nextRow['nombre'] : null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function sincronizarConfiguracionCiclo(?int $cicloId): void
    {
        $existe = (int)$this->db->query("SELECT COUNT(*) FROM configuracion_colegio WHERE id = 1")->fetchColumn() > 0;
        if ($existe) {
            $stmt = $this->db->prepare("UPDATE configuracion_colegio SET ciclo_actual_id = :cid WHERE id = 1");
            $stmt->execute([':cid' => $cicloId]);
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO configuracion_colegio (id, nombre_institucion, cct, ciclo_actual_id)
                 VALUES (1, 'Colegio Martinie', '26PBH0123A', :cid)"
            );
            $stmt->execute([':cid' => $cicloId]);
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