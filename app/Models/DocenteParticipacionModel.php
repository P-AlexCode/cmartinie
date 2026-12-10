<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DocenteParticipacionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerAlumnosDeClaseConParticipacion(int $materiaGrupoId, string $fecha): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS alumno_id, pa.matricula,
                    TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    (SELECT COUNT(*) FROM participacion_clase pc
                     WHERE pc.materia_grupo_id = ic.materia_grupo_id AND pc.alumno_id = u.id) AS total_registros,
                    (SELECT ROUND(AVG(pc.calificacion), 1) FROM participacion_clase pc
                     WHERE pc.materia_grupo_id = ic.materia_grupo_id AND pc.alumno_id = u.id) AS promedio_part,
                    pch.id AS part_hoy_id, pch.calificacion AS calif_hoy,
                    pch.nivel_colaboracion AS nivel_hoy, pch.observaciones AS obs_hoy
             FROM inscripciones_clase ic
             INNER JOIN usuarios u ON u.id = ic.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             LEFT JOIN participacion_clase pch
                    ON pch.materia_grupo_id = ic.materia_grupo_id
                   AND pch.alumno_id = u.id
                   AND pch.fecha = :fec
             WHERE ic.materia_grupo_id = :mg AND ic.activo = 1
             ORDER BY u.apellidos ASC, u.nombre ASC"
        );
        $stmt->execute([':mg' => $materiaGrupoId, ':fec' => $fecha]);
        return $stmt->fetchAll();
    }

    public function obtenerRegistrosRecientes(int $materiaGrupoId, int $limite = 40): array
    {
        $stmt = $this->db->prepare(
            "SELECT pc.id, pc.fecha, pc.calificacion, pc.nivel_colaboracion, pc.observaciones, pc.creado_en,
                    pa.matricula, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS alumno_nombre
             FROM participacion_clase pc
             INNER JOIN usuarios u ON u.id = pc.alumno_id
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             WHERE pc.materia_grupo_id = :mg
             ORDER BY pc.fecha DESC, pc.id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':mg', $materiaGrupoId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function registrarParticipacion(
        int $materiaGrupoId,
        int $alumnoId,
        int $docenteId,
        string $fecha,
        string $nivelColab,
        ?float $califManual,
        string $observaciones,
        string $ip
    ): array {
        $stmtInsc = $this->db->prepare(
            "SELECT COUNT(*)
             FROM inscripciones_clase ic
             INNER JOIN usuarios u ON u.id = ic.alumno_id AND u.activo = 1 AND u.eliminado_en IS NULL
             WHERE ic.materia_grupo_id = :mg AND ic.alumno_id = :al AND ic.activo = 1"
        );
        $stmtInsc->execute([':mg' => $materiaGrupoId, ':al' => $alumnoId]);
        if ((int)$stmtInsc->fetchColumn() === 0) {
            throw new RuntimeException('El estudiante seleccionado no está inscrito en esta clase.');
        }

        $escala = [
            'Estrategico' => ['calif' => 100.00, 'xp' => 20, 'plumas' => 15],
            'Autonomo'    => ['calif' => 90.00,  'xp' => 15, 'plumas' => 10],
            'Resolutivo'  => ['calif' => 80.00,  'xp' => 10, 'plumas' => 6],
            'Receptivo'   => ['calif' => 70.00,  'xp' => 5,  'plumas' => 3],
            'Preformal'   => ['calif' => 50.00,  'xp' => 0,  'plumas' => 0],
        ];

        if (!isset($escala[$nivelColab])) {
            throw new RuntimeException('Nivel de colaboración no válido.');
        }

        $calif = ($califManual !== null && $califManual >= 0 && $califManual <= 100)
            ? round($califManual, 2)
            : $escala[$nivelColab]['calif'];

        try {
            $this->db->beginTransaction();

            $stmtPrev = $this->db->prepare(
                "SELECT id FROM participacion_clase
                 WHERE materia_grupo_id = :mg AND alumno_id = :al AND fecha = :fec
                 LIMIT 1"
            );
            $stmtPrev->execute([':mg' => $materiaGrupoId, ':al' => $alumnoId, ':fec' => $fecha]);
            $prevId = $stmtPrev->fetchColumn();

            $xpOtorgado     = 0;
            $plumasOtorgado = 0;

            if ($prevId !== false) {
                $partId = (int)$prevId;
                $this->db->prepare(
                    "UPDATE participacion_clase
                     SET docente_id = :doc, calificacion = :cal, nivel_colaboracion = :niv, observaciones = :obs
                     WHERE id = :id"
                )->execute([
                    ':doc' => $docenteId,
                    ':cal' => $calif,
                    ':niv' => $nivelColab,
                    ':obs' => trim($observaciones) !== '' ? mb_substr(trim($observaciones), 0, 255) : null,
                    ':id'  => $partId,
                ]);
            } else {
                $this->db->prepare(
                    "INSERT INTO participacion_clase
                        (materia_grupo_id, alumno_id, docente_id, fecha, calificacion, nivel_colaboracion, observaciones)
                     VALUES
                        (:mg, :al, :doc, :fec, :cal, :niv, :obs)"
                )->execute([
                    ':mg'  => $materiaGrupoId,
                    ':al'  => $alumnoId,
                    ':doc' => $docenteId,
                    ':fec' => $fecha,
                    ':cal' => $calif,
                    ':niv' => $nivelColab,
                    ':obs' => trim($observaciones) !== '' ? mb_substr(trim($observaciones), 0, 255) : null,
                ]);
                $partId         = (int)$this->db->lastInsertId();
                $xpOtorgado     = $escala[$nivelColab]['xp'];
                $plumasOtorgado = $escala[$nivelColab]['plumas'];

                if ($xpOtorgado > 0 || $plumasOtorgado > 0) {
                    $bonusEnergia = in_array($nivelColab, ['Resolutivo', 'Autonomo', 'Estrategico'], true) ? 1 : 0;

                    $this->db->prepare(
                        "UPDATE perfiles_alumno
                         SET xp_total = xp_total + :xp,
                             plumas_doradas = plumas_doradas + :plu,
                             energia_juegos = LEAST(5, energia_juegos + :en)
                         WHERE usuario_id = :al"
                    )->execute([
                        ':xp'  => $xpOtorgado,
                        ':plu' => $plumasOtorgado,
                        ':en'  => $bonusEnergia,
                        ':al'  => $alumnoId,
                    ]);

                    if ($xpOtorgado > 0) {
                        $this->db->prepare(
                            "INSERT INTO historial_xp (alumno_id, xp, motivo, origen, referencia_id)
                             VALUES (:al, :xp, :mot, 'participacion', :ref)"
                        )->execute([
                            ':al'  => $alumnoId,
                            ':xp'  => $xpOtorgado,
                            ':mot' => "Participación en aula ({$nivelColab}) - {$fecha}",
                            ':ref' => $partId,
                        ]);
                    }

                    $this->recalcularNivelAlumno($alumnoId);
                    $this->evaluarInsigniasParticipacion($alumnoId);
                }
            }

            $this->db->prepare(
                "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
                 VALUES (:uid, 'registrar_participacion', 'participacion_clase', :eid, :ip)"
            )->execute([
                ':uid' => $docenteId,
                ':eid' => $partId,
                ':ip'  => $ip,
            ]);

            $this->db->commit();
            return ['id' => $partId, 'xp' => $xpOtorgado, 'plumas' => $plumasOtorgado];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function recalcularNivelAlumno(int $alumnoId): void
    {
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

    private function evaluarInsigniasParticipacion(int $alumnoId): void
    {
        $stmtCnt = $this->db->prepare(
            "SELECT COUNT(*) FROM participacion_clase
             WHERE alumno_id = :al AND nivel_colaboracion IN ('Autonomo', 'Estrategico')"
        );
        $stmtCnt->execute([':al' => $alumnoId]);
        $partDest = (int)$stmtCnt->fetchColumn();

        $stmtXp = $this->db->prepare("SELECT xp_total FROM perfiles_alumno WHERE usuario_id = :al LIMIT 1");
        $stmtXp->execute([':al' => $alumnoId]);
        $xpTot = (int)$stmtXp->fetchColumn();

        $stmtIns = $this->db->prepare(
            "SELECT i.id, i.nombre, i.beneficio_texto, i.tipo_criterio, i.valor_meta, i.xp_extra
             FROM insignias i
             WHERE i.activo = 1
               AND i.tipo_criterio IN ('participaciones_destacadas', 'xp_acumulado')
               AND NOT EXISTS (
                   SELECT 1 FROM alumno_insignias ai
                   WHERE ai.alumno_id = :al AND ai.insignia_id = i.id
               )"
        );
        $stmtIns->execute([':al' => $alumnoId]);

        foreach ($stmtIns->fetchAll() as $ins) {
            $cumple = ($ins['tipo_criterio'] === 'participaciones_destacadas' && $partDest >= (int)$ins['valor_meta'])
                   || ($ins['tipo_criterio'] === 'xp_acumulado' && $xpTot >= (int)$ins['valor_meta']);

            if (!$cumple) {
                continue;
            }

            $insId = (int)$ins['id'];
            $this->db->prepare(
                "INSERT INTO alumno_insignias (alumno_id, insignia_id, visible_en_perfil)
                 VALUES (:al, :iid, 1)"
            )->execute([':al' => $alumnoId, ':iid' => $insId]);

            $xpExtra = (int)$ins['xp_extra'];
            if ($xpExtra > 0) {
                $this->db->prepare("UPDATE perfiles_alumno SET xp_total = xp_total + :xp, plumas_doradas = plumas_doradas + 20 WHERE usuario_id = :al")
                         ->execute([':xp' => $xpExtra, ':al' => $alumnoId]);
                $this->db->prepare(
                    "INSERT INTO historial_xp (alumno_id, xp, motivo, origen, referencia_id)
                     VALUES (:al, :xp, :mot, 'insignia', :ref)"
                )->execute([
                    ':al'  => $alumnoId,
                    ':xp'  => $xpExtra,
                    ':mot' => 'Insignia: ' . $ins['nombre'],
                    ':ref' => $insId,
                ]);
                $xpTot += $xpExtra;
                $this->recalcularNivelAlumno($alumnoId);
            }

            $msg = "Has desbloqueado la medalla {$ins['nombre']} ({$ins['beneficio_texto']}).";
            $this->db->prepare(
                "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                 VALUES (:al, 'evaluaciones', 'insignia', 'Nueva Insignia Desbloqueada', :msg, '/alumno/insignias', 0)"
            )->execute([
                ':al'  => $alumnoId,
                ':msg' => mb_substr($msg, 0, 255),
            ]);
        }
    }
}