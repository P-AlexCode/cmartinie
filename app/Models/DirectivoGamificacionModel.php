<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoGamificacionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCanjes(): array
    {
        return $this->db->query(
            "SELECT cb.id, cb.estado, cb.actualizado_en,
                    cb.alumno_id, pa.matricula, pa.grupo_codigo,
                    TRIM(CONCAT(ua.nombre, ' ', ua.apellidos)) AS alumno_nombre,
                    i.nombre AS insignia_nombre, i.beneficio_texto,
                    mg.nombre AS materia_nombre, mg.grupo_codigo AS materia_grupo,
                    TRIM(CONCAT(COALESCE(uap.nombre, ''), ' ', COALESCE(uap.apellidos, ''))) AS aprobado_por_nombre
             FROM canjes_beneficios cb
             INNER JOIN usuarios ua ON ua.id = cb.alumno_id
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = cb.alumno_id
             INNER JOIN insignias i ON i.id = cb.insignia_id
             LEFT JOIN materias_grupos mg ON mg.id = cb.materia_grupo_id
             LEFT JOIN usuarios uap ON uap.id = cb.aprobado_por
             ORDER BY FIELD(cb.estado, 'solicitado', 'disponible', 'aplicado', 'rechazado'), cb.actualizado_en DESC"
        )->fetchAll();
    }

    public function resolverCanje(int $canjeId, string $nuevoEstado, int $actorId, string $ip): void
    {
        if (!in_array($nuevoEstado, ['aplicado', 'rechazado'], true)) {
            throw new RuntimeException('Estado de resolución no válido.');
        }

        $stmt = $this->db->prepare(
            "SELECT cb.id, cb.alumno_id, cb.estado, i.nombre AS insignia_nombre, i.beneficio_texto
             FROM canjes_beneficios cb
             INNER JOIN insignias i ON i.id = cb.insignia_id
             WHERE cb.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $canjeId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('La solicitud de canje no existe.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE canjes_beneficios
                 SET estado = :est, aprobado_por = :actor
                 WHERE id = :id"
            )->execute([
                ':est'   => $nuevoEstado,
                ':actor' => $actorId,
                ':id'    => $canjeId,
            ]);

            $titulo = $nuevoEstado === 'aplicado'
                ? 'Beneficio de Insignia Aprobado'
                : 'Solicitud de Canje No Aprobada';
            $msg = $nuevoEstado === 'aplicado'
                ? "Se aprobó y aplicó tu beneficio \"{$row['beneficio_texto']}\" de la insignia {$row['insignia_nombre']}."
                : "Tu solicitud de canje para \"{$row['beneficio_texto']}\" ({$row['insignia_nombre']}) fue rechazada. Consulta en Coordinación Académica.";

            $this->db->prepare(
                "INSERT INTO notificaciones (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                 VALUES (:al, 'evaluaciones', 'insignia', :tit, :msg, '/alumno/insignias', 0)"
            )->execute([
                ':al'  => (int)$row['alumno_id'],
                ':tit' => $titulo,
                ':msg' => mb_substr($msg, 0, 255),
            ]);

            $this->registrarBitacora($actorId, 'canje_' . $nuevoEstado, 'canjes_beneficios', $canjeId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerInsignias(): array
    {
        return $this->db->query(
            "SELECT i.*,
                    (SELECT COUNT(*) FROM alumno_insignias ai WHERE ai.insignia_id = i.id) AS total_otorgadas
             FROM insignias i
             ORDER BY i.id ASC"
        )->fetchAll();
    }

    public function actualizarInsignia(int $id, array $d, int $actorId, string $ip): void
    {
        $this->db->prepare(
            "UPDATE insignias
             SET nombre = :nom,
                 descripcion = :desc,
                 beneficio_texto = :ben,
                 regla_texto = :reg,
                 valor_meta = :meta,
                 xp_extra = :xp
             WHERE id = :id"
        )->execute([
            ':nom'  => mb_substr($d['nombre'], 0, 100),
            ':desc' => mb_substr($d['descripcion'], 0, 255),
            ':ben'  => mb_substr($d['beneficio_texto'], 0, 120),
            ':reg'  => mb_substr($d['regla_texto'], 0, 255),
            ':meta' => max(1, (int)$d['valor_meta']),
            ':xp'   => max(0, min(5000, (int)$d['xp_extra'])),
            ':id'   => $id,
        ]);

        $this->registrarBitacora($actorId, 'editar_insignia', 'insignias', $id, $ip);
    }

    public function alternarEstadoInsignia(int $id, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare("SELECT activo FROM insignias WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $actual = $stmt->fetchColumn();
        if ($actual === false) {
            throw new RuntimeException('Insignia no encontrada.');
        }

        $nuevo = (int)$actual === 1 ? 0 : 1;
        $this->db->prepare("UPDATE insignias SET activo = :act WHERE id = :id")
                 ->execute([':act' => $nuevo, ':id' => $id]);

        $this->registrarBitacora($actorId, $nuevo === 1 ? 'activar_insignia' : 'desactivar_insignia', 'insignias', $id, $ip);
        return $nuevo;
    }

    public function obtenerEventosTemporada(): array
    {
        return $this->db->query(
            "SELECT e.*, i.nombre AS insignia_nombre
             FROM eventos_temporada e
             LEFT JOIN insignias i ON i.clave = e.insignia_clave
             ORDER BY e.mes_inicio ASC, e.dia_inicio ASC"
        )->fetchAll();
    }

    public function actualizarEventoTemporada(int $id, array $d, int $actorId, string $ip): void
    {
        $this->db->prepare(
            "UPDATE eventos_temporada
             SET nombre = :nom,
                 descripcion = :desc,
                 mes_inicio = :mi,
                 dia_inicio = :di,
                 mes_fin = :mf,
                 dia_fin = :df,
                 criterio_meta = :meta,
                 color_hex = :col,
                 activo = :act
             WHERE id = :id"
        )->execute([
            ':nom'  => mb_substr($d['nombre'], 0, 120),
            ':desc' => mb_substr($d['descripcion'], 0, 255),
            ':mi'   => max(1, min(12, (int)$d['mes_inicio'])),
            ':di'   => max(1, min(31, (int)$d['dia_inicio'])),
            ':mf'   => max(1, min(12, (int)$d['mes_fin'])),
            ':df'   => max(1, min(31, (int)$d['dia_fin'])),
            ':meta' => max(1, min(30, (int)$d['criterio_meta'])),
            ':col'  => preg_match('/^#[0-9A-Fa-f]{6}$/', $d['color_hex']) ? strtoupper($d['color_hex']) : '#0284C7',
            ':act'  => !empty($d['activo']) ? 1 : 0,
            ':id'   => $id,
        ]);

        $this->registrarBitacora($actorId, 'editar_evento_temporada', 'eventos_temporada', $id, $ip);
    }

    public function obtenerNiveles(): array
    {
        return $this->db->query(
            "SELECT id, numero_nivel, titulo, xp_minimo, activo
             FROM niveles_gamificacion
             ORDER BY numero_nivel ASC"
        )->fetchAll();
    }

    public function actualizarNivel(int $id, string $titulo, int $xpMinimo, int $actorId, string $ip): void
    {
        $this->db->prepare(
            "UPDATE niveles_gamificacion SET titulo = :tit, xp_minimo = :xp WHERE id = :id"
        )->execute([
            ':tit' => mb_substr(trim($titulo), 0, 80),
            ':xp'  => max(0, $xpMinimo),
            ':id'  => $id,
        ]);

        $this->registrarBitacora($actorId, 'editar_nivel_gamificacion', 'niveles_gamificacion', $id, $ip);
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