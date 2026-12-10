<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DocenteCanjesModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCanjesDocente(int $docenteId, ?int $cicloId): array
    {
        $sql = "SELECT cb.id, cb.estado, cb.actualizado_en,
                       cb.alumno_id, cb.materia_grupo_id,
                       pa.matricula, pa.grupo_codigo,
                       TRIM(CONCAT(ua.nombre, ' ', ua.apellidos)) AS alumno_nombre,
                       i.nombre AS insignia_nombre, i.beneficio_texto,
                       mg.nombre AS materia_nombre, mg.grupo_codigo AS materia_grupo,
                       TRIM(CONCAT(COALESCE(uap.nombre, ''), ' ', COALESCE(uap.apellidos, ''))) AS aprobado_por_nombre
                FROM canjes_beneficios cb
                INNER JOIN materias_grupos mg ON mg.id = cb.materia_grupo_id
                INNER JOIN usuarios ua ON ua.id = cb.alumno_id
                INNER JOIN perfiles_alumno pa ON pa.usuario_id = cb.alumno_id
                INNER JOIN insignias i ON i.id = cb.insignia_id
                LEFT JOIN usuarios uap ON uap.id = cb.aprobado_por
                WHERE mg.docente_id = :doc
                  AND mg.activo = 1
                  AND mg.eliminado_en IS NULL";
        $params = [':doc' => $docenteId];

        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY FIELD(cb.estado, 'solicitado', 'disponible', 'aplicado', 'rechazado'), cb.actualizado_en DESC, cb.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function resolverCanjeDocente(int $canjeId, string $nuevoEstado, int $docenteId, string $docenteNombre, string $ip): void
    {
        if (!in_array($nuevoEstado, ['aplicado', 'rechazado'], true)) {
            throw new RuntimeException('Estado de resolución no válido.');
        }

        $stmt = $this->db->prepare(
            "SELECT cb.id, cb.alumno_id, cb.estado, cb.materia_grupo_id,
                    i.nombre AS insignia_nombre, i.beneficio_texto,
                    mg.nombre AS materia_nombre, mg.grupo_codigo, mg.docente_id
             FROM canjes_beneficios cb
             INNER JOIN materias_grupos mg ON mg.id = cb.materia_grupo_id
             INNER JOIN insignias i ON i.id = cb.insignia_id
             WHERE cb.id = :id
               AND mg.docente_id = :doc
               AND mg.activo = 1
               AND mg.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $canjeId, ':doc' => $docenteId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('No tienes permiso para resolver esta solicitud de canje.');
        }

        if (in_array((string)$row['estado'], ['aplicado', 'rechazado'], true)) {
            throw new RuntimeException('Esta solicitud de canje ya fue atendida anteriormente.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE canjes_beneficios
                 SET estado = :est, aprobado_por = :doc
                 WHERE id = :id"
            )->execute([
                ':est' => $nuevoEstado,
                ':doc' => $docenteId,
                ':id'  => $canjeId,
            ]);

            $claseTxt = $row['materia_nombre'] . ' (Gpo ' . $row['grupo_codigo'] . ')';
            $titulo   = $nuevoEstado === 'aplicado'
                ? 'Beneficio Aprobado por tu Docente'
                : 'Solicitud de Beneficio No Aprobada';
            $msg = $nuevoEstado === 'aplicado'
                ? "{$docenteNombre} aprobó y aplicó tu beneficio \"{$row['beneficio_texto']}\" ({$row['insignia_nombre']}) en {$claseTxt}."
                : "{$docenteNombre} rechazó tu solicitud de \"{$row['beneficio_texto']}\" ({$row['insignia_nombre']}) en {$claseTxt}. Puedes solicitarlo en otra clase o consultarlo con tu docente.";

            $this->db->prepare(
                "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                 VALUES (:al, 'evaluaciones', 'insignia', :tit, :msg, '/alumno/insignias', 0)"
            )->execute([
                ':al'  => (int)$row['alumno_id'],
                ':tit' => $titulo,
                ':msg' => mb_substr($msg, 0, 255),
            ]);

            $this->db->prepare(
                "INSERT INTO bitacora_actividad (usuario_id, evento, entidad, entidad_id, ip_address)
                 VALUES (:uid, :ev, 'canjes_beneficios', :eid, :ip)"
            )->execute([
                ':uid' => $docenteId,
                ':ev'  => 'docente_canje_' . $nuevoEstado,
                ':eid' => $canjeId,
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
}