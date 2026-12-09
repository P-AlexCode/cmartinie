<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DocenteEquiposModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerEquiposDeClaseProyecto(int $materiaGrupoId, int $proyectoId): array
    {
        $stmtEq = $this->db->prepare(
            "SELECT e.id, e.nombre, e.proyecto_id, e.materia_grupo_id, e.creado_en
             FROM equipos e
             WHERE e.materia_grupo_id = :mg
               AND e.proyecto_id = :pid
               AND e.activo = 1
               AND e.eliminado_en IS NULL
             ORDER BY e.id ASC"
        );
        $stmtEq->execute([':mg' => $materiaGrupoId, ':pid' => $proyectoId]);
        $equipos = $stmtEq->fetchAll();

        if (empty($equipos)) {
            return [];
        }

        $stmtTotH = $this->db->prepare(
            "SELECT COUNT(*) FROM hitos WHERE proyecto_id = :pid AND activo = 1 AND eliminado_en IS NULL"
        );
        $stmtTotH->execute([':pid' => $proyectoId]);
        $totalHitos = (int)$stmtTotH->fetchColumn();

        $eqIds = array_map(fn($e) => (int)$e['id'], $equipos);
        $ph    = implode(',', array_fill(0, count($eqIds), '?'));

        $stmtM = $this->db->prepare(
            "SELECT em.id AS miembro_id, em.equipo_id, em.alumno_id, em.es_lider,
                    pa.matricula,
                    TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    (SELECT COUNT(DISTINCT eh.hito_id)
                     FROM evaluaciones_hito eh
                     INNER JOIN hitos h ON h.id = eh.hito_id AND h.proyecto_id = e.proyecto_id AND h.activo = 1 AND h.eliminado_en IS NULL
                     WHERE eh.alumno_id = em.alumno_id
                       AND eh.materia_grupo_id = e.materia_grupo_id
                       AND eh.estado = 'aprobada') AS hitos_aprobados
             FROM equipo_miembros em
             INNER JOIN equipos e ON e.id = em.equipo_id
             INNER JOIN usuarios u ON u.id = em.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             WHERE em.equipo_id IN ({$ph})
               AND em.activo = 1
             ORDER BY em.es_lider DESC, u.apellidos ASC, u.nombre ASC"
        );
        $stmtM->execute($eqIds);

        $miembrosPorEq = [];
        foreach ($stmtM->fetchAll() as $m) {
            $m['avance_personal'] = $totalHitos > 0
                ? min(100, (int)round(((int)$m['hitos_aprobados'] / $totalHitos) * 100))
                : 0;
            $miembrosPorEq[(int)$m['equipo_id']][] = $m;
        }

        foreach ($equipos as &$eq) {
            $lista = $miembrosPorEq[(int)$eq['id']] ?? [];
            $eq['miembros']       = $lista;
            $eq['total_miembros'] = count($lista);
            $eq['total_hitos']    = $totalHitos;

            if (!empty($lista) && $totalHitos > 0) {
                $sumaAprob = array_sum(array_map(fn($m) => (int)$m['hitos_aprobados'], $lista));
                $eq['avance_global'] = min(100, (int)round(($sumaAprob / (count($lista) * $totalHitos)) * 100));
            } else {
                $eq['avance_global'] = 0;
            }
        }
        unset($eq);

        return $equipos;
    }

    public function obtenerAlumnosSinEquipo(int $materiaGrupoId, int $proyectoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS alumno_id, pa.matricula,
                    TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo
             FROM inscripciones_clase ic
             INNER JOIN usuarios u ON u.id = ic.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             WHERE ic.materia_grupo_id = :mg
               AND ic.activo = 1
               AND NOT EXISTS (
                   SELECT 1
                   FROM equipo_miembros em
                   INNER JOIN equipos e ON e.id = em.equipo_id
                   WHERE em.alumno_id = ic.alumno_id
                     AND em.activo = 1
                     AND e.materia_grupo_id = :mg2
                     AND e.proyecto_id = :pid
                     AND e.activo = 1
                     AND e.eliminado_en IS NULL
               )
             ORDER BY u.apellidos ASC, u.nombre ASC"
        );
        $stmt->execute([
            ':mg'  => $materiaGrupoId,
            ':mg2' => $materiaGrupoId,
            ':pid' => $proyectoId,
        ]);
        return $stmt->fetchAll();
    }

    public function crearEquipo(int $materiaGrupoId, int $proyectoId, string $nombre, array $miembrosIds, int $liderId, int $docenteId, string $ip): int
    {
        $nombreLimpio = trim($nombre);
        if ($nombreLimpio === '') {
            throw new RuntimeException('Ingresa un nombre válido para el equipo.');
        }

        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $miembrosIds), fn($id) => $id > 0)));
        if (empty($idsLimpios)) {
            throw new RuntimeException('Selecciona al menos un estudiante para conformar el equipo.');
        }

        // Validar que todos los alumnos seleccionados esten inscritos en esta clase
        $ph = implode(',', array_fill(0, count($idsLimpios), '?'));
        $stmtVal = $this->db->prepare(
            "SELECT ic.alumno_id
             FROM inscripciones_clase ic
             INNER JOIN usuarios u ON u.id = ic.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             WHERE ic.materia_grupo_id = ?
               AND ic.activo = 1
               AND ic.alumno_id IN ({$ph})"
        );
        $stmtVal->execute(array_merge([$materiaGrupoId], $idsLimpios));
        $idsInscritos = array_map('intval', $stmtVal->fetchAll(PDO::FETCH_COLUMN));

        if (count($idsInscritos) !== count($idsLimpios)) {
            throw new RuntimeException('Uno o más estudiantes seleccionados no están inscritos en esta clase.');
        }

        if ($liderId <= 0 || !in_array($liderId, $idsInscritos, true)) {
            $liderId = $idsInscritos[0];
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "INSERT INTO equipos (proyecto_id, materia_grupo_id, nombre, activo)
                 VALUES (:pid, :mg, :nom, 1)"
            )->execute([
                ':pid' => $proyectoId,
                ':mg'  => $materiaGrupoId,
                ':nom' => mb_substr($nombreLimpio, 0, 100),
            ]);
            $equipoId = (int)$this->db->lastInsertId();

            $stmtDesactOtro = $this->db->prepare(
                "UPDATE equipo_miembros em
                 INNER JOIN equipos e ON e.id = em.equipo_id
                 SET em.activo = 0, em.es_lider = 0
                 WHERE em.alumno_id = :al
                   AND e.materia_grupo_id = :mg
                   AND e.proyecto_id = :pid
                   AND em.activo = 1"
            );

            $stmtInsM = $this->db->prepare(
                "INSERT INTO equipo_miembros (equipo_id, alumno_id, es_lider, activo)
                 VALUES (:eid, :al, :lid, 1)
                 ON DUPLICATE KEY UPDATE es_lider = VALUES(es_lider), activo = 1"
            );

            foreach ($idsInscritos as $alId) {
                $stmtDesactOtro->execute([':al' => $alId, ':mg' => $materiaGrupoId, ':pid' => $proyectoId]);
                $stmtInsM->execute([
                    ':eid' => $equipoId,
                    ':al'  => $alId,
                    ':lid' => ($alId === $liderId) ? 1 : 0,
                ]);
            }

            $this->otorgarInsigniaLiderSiAplica($liderId);
            $this->registrarBitacora($docenteId, 'crear_equipo', 'equipos', $equipoId, $ip);
            $this->db->commit();

            return $equipoId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function agregarMiembro(int $materiaGrupoId, int $equipoId, int $alumnoId, int $docenteId, string $ip): void
    {
        $eq = $this->obtenerEquipoActivoDeClase($equipoId, $materiaGrupoId);
        if (!$eq) {
            throw new RuntimeException('El equipo no pertenece a esta clase o fue desactivado.');
        }

        if (!$this->estaAlumnoInscritoEnClase($alumnoId, $materiaGrupoId)) {
            throw new RuntimeException('El estudiante seleccionado no está inscrito en esta clase.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE equipo_miembros em
                 INNER JOIN equipos e ON e.id = em.equipo_id
                 SET em.activo = 0, em.es_lider = 0
                 WHERE em.alumno_id = :al
                   AND e.materia_grupo_id = :mg
                   AND e.proyecto_id = :pid
                   AND em.activo = 1"
            )->execute([
                ':al'  => $alumnoId,
                ':mg'  => $materiaGrupoId,
                ':pid' => (int)$eq['proyecto_id'],
            ]);

            $this->db->prepare(
                "INSERT INTO equipo_miembros (equipo_id, alumno_id, es_lider, activo)
                 VALUES (:eid, :al, 0, 1)
                 ON DUPLICATE KEY UPDATE activo = 1"
            )->execute([
                ':eid' => $equipoId,
                ':al'  => $alumnoId,
            ]);

            $this->registrarBitacora($docenteId, 'agregar_miembro_equipo', 'equipos', $equipoId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function quitarMiembro(int $materiaGrupoId, int $equipoId, int $alumnoId, int $docenteId, string $ip): void
    {
        if (!$this->obtenerEquipoActivoDeClase($equipoId, $materiaGrupoId)) {
            throw new RuntimeException('El equipo no pertenece a esta clase.');
        }

        $this->db->prepare(
            "UPDATE equipo_miembros SET activo = 0, es_lider = 0
             WHERE equipo_id = :eid AND alumno_id = :al"
        )->execute([':eid' => $equipoId, ':al' => $alumnoId]);

        $this->registrarBitacora($docenteId, 'quitar_miembro_equipo', 'equipos', $equipoId, $ip);
    }

    public function designarLider(int $materiaGrupoId, int $equipoId, int $alumnoId, int $docenteId, string $ip): void
    {
        if (!$this->obtenerEquipoActivoDeClase($equipoId, $materiaGrupoId)) {
            throw new RuntimeException('El equipo no pertenece a esta clase.');
        }

        $stmtChk = $this->db->prepare(
            "SELECT COUNT(*) FROM equipo_miembros WHERE equipo_id = :eid AND alumno_id = :al AND activo = 1"
        );
        $stmtChk->execute([':eid' => $equipoId, ':al' => $alumnoId]);
        if ((int)$stmtChk->fetchColumn() === 0) {
            throw new RuntimeException('El estudiante indicado no es integrante activo de este equipo.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare("UPDATE equipo_miembros SET es_lider = 0 WHERE equipo_id = :eid")
                     ->execute([':eid' => $equipoId]);

            $this->db->prepare(
                "UPDATE equipo_miembros SET es_lider = 1
                 WHERE equipo_id = :eid AND alumno_id = :al AND activo = 1"
            )->execute([':eid' => $equipoId, ':al' => $alumnoId]);

            $this->otorgarInsigniaLiderSiAplica($alumnoId);
            $this->registrarBitacora($docenteId, 'designar_lider_equipo', 'equipos', $equipoId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function desactivarEquipo(int $materiaGrupoId, int $equipoId, int $docenteId, string $ip): void
    {
        if (!$this->obtenerEquipoActivoDeClase($equipoId, $materiaGrupoId)) {
            throw new RuntimeException('El equipo no pertenece a esta clase.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE equipos SET activo = 0, eliminado_en = NOW() WHERE id = :eid AND materia_grupo_id = :mg"
            )->execute([':eid' => $equipoId, ':mg' => $materiaGrupoId]);

            $this->db->prepare(
                "UPDATE equipo_miembros SET activo = 0, es_lider = 0 WHERE equipo_id = :eid"
            )->execute([':eid' => $equipoId]);

            $this->registrarBitacora($docenteId, 'baja_equipo', 'equipos', $equipoId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function obtenerEquipoActivoDeClase(int $equipoId, int $materiaGrupoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, proyecto_id, materia_grupo_id, nombre
             FROM equipos
             WHERE id = :eid AND materia_grupo_id = :mg AND activo = 1 AND eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':eid' => $equipoId, ':mg' => $materiaGrupoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function estaAlumnoInscritoEnClase(int $alumnoId, int $materiaGrupoId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM inscripciones_clase ic
             INNER JOIN usuarios u ON u.id = ic.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             WHERE ic.materia_grupo_id = :mg AND ic.alumno_id = :al AND ic.activo = 1"
        );
        $stmt->execute([':mg' => $materiaGrupoId, ':al' => $alumnoId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function otorgarInsigniaLiderSiAplica(int $alumnoId): void
    {
        $stmtIns = $this->db->prepare(
            "SELECT id, nombre, beneficio_texto, xp_extra FROM insignias WHERE clave = 'lider_equipo' AND activo = 1 LIMIT 1"
        );
        $stmtIns->execute();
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
            "INSERT INTO alumno_insignias (alumno_id, insignia_id, visible_en_perfil) VALUES (:al, :iid, 1)"
        )->execute([':al' => $alumnoId, ':iid' => $insId]);

        $xpExtra = (int)$ins['xp_extra'];
        if ($xpExtra > 0) {
            $this->db->prepare("UPDATE perfiles_alumno SET xp_total = xp_total + :xp WHERE usuario_id = :al")
                     ->execute([':xp' => $xpExtra, ':al' => $alumnoId]);

            $this->db->prepare(
                "INSERT INTO historial_xp (alumno_id, xp, motivo, origen, referencia_id)
                 VALUES (:al, :xp, 'Insignia: Líder de Equipo', 'insignia', :ref)"
            )->execute([':al' => $alumnoId, ':xp' => $xpExtra, ':ref' => $insId]);

            $stmtXp = $this->db->prepare("SELECT xp_total FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1");
            $stmtXp->execute([':al' => $alumnoId]);
            $xpTot = (int)$stmtXp->fetchColumn();

            $stmtNiv = $this->db->prepare(
                "SELECT id FROM niveles_gamificacion WHERE activo = 1 AND xp_minimo <= :xp ORDER BY xp_minimo DESC LIMIT 1"
            );
            $stmtNiv->execute([':xp' => $xpTot]);
            $nivId = $stmtNiv->fetchColumn();
            if ($nivId !== false) {
                $this->db->prepare("UPDATE perfiles_alumno SET nivel_id = :nid WHERE usuario_id = :al")
                         ->execute([':nid' => (int)$nivId, ':al' => $alumnoId]);
            }
        }

        $this->db->prepare(
            "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
             VALUES (:al, 'evaluaciones', 'insignia', 'Nueva Insignia: Líder de Equipo', :msg, '/alumno/personaje', 0)"
        )->execute([
            ':al'  => $alumnoId,
            ':msg' => mb_substr("Fuiste designado líder de equipo y desbloqueaste la medalla {$ins['nombre']} ({$ins['beneficio_texto']}).", 0, 255),
        ]);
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