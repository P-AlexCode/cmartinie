<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;
use RuntimeException;

class AlumnoGestionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerHistorialEvaluaciones(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT eh.id, eh.estado, eh.nivel_dominio, eh.calificacion_100,
                    eh.retroalimentacion, eh.xp_otorgado, eh.evaluado_en,
                    mg.id AS materia_grupo_id, mg.nombre AS materia_nombre, mg.grupo_codigo,
                    pt.id AS proyecto_id, pt.nombre AS proyecto_nombre, pt.estado AS proyecto_estado,
                    h.orden AS hito_orden, h.nombre AS hito_nombre,
                    TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre
             FROM evaluaciones_hito eh
             INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
             INNER JOIN hitos h ON h.id = eh.hito_id
             INNER JOIN proyectos_transversales pt ON pt.id = h.proyecto_id
             INNER JOIN usuarios ud ON ud.id = eh.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = ud.id
             WHERE eh.alumno_id = :al
               AND eh.evaluado_en IS NOT NULL
             ORDER BY eh.evaluado_en DESC, eh.id DESC"
        );
        $stmt->execute([':al' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public function obtenerCatalogoInsigniasAlumno(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT i.id, i.clave, i.nombre, i.descripcion, i.beneficio_texto,
                    i.regla_texto, i.tipo_criterio, i.valor_meta, i.xp_extra, i.emblema_css,
                    ai.obtenida_en
             FROM insignias i
             LEFT JOIN alumno_insignias ai
                    ON ai.insignia_id = i.id
                   AND ai.alumno_id = :al
             WHERE i.activo = 1
             ORDER BY i.id ASC"
        );
        $stmt->execute([':al' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public function obtenerMetricasProgresoInsignias(int $alumnoId, ?int $cicloId): array
    {
        $stmtRec = $this->db->prepare(
            "SELECT nivel_dominio
             FROM evaluaciones_hito
             WHERE alumno_id = :al AND estado = 'aprobada'
             ORDER BY evaluado_en DESC
             LIMIT 10"
        );
        $stmtRec->execute([':al' => $alumnoId]);
        $rachaEstrategico = 0;
        foreach ($stmtRec->fetchAll(PDO::FETCH_COLUMN) as $niv) {
            if ($niv === 'Estrategico') {
                $rachaEstrategico++;
            } else {
                break;
            }
        }

        $stmtDest = $this->db->prepare(
            "SELECT COUNT(*)
             FROM evaluaciones_hito
             WHERE alumno_id = :al
               AND estado = 'aprobada'
               AND nivel_dominio IN ('Autonomo', 'Estrategico')"
        );
        $stmtDest->execute([':al' => $alumnoId]);
        $fasesDestacadas = (int)$stmtDest->fetchColumn();

        $stmtInter = $this->db->prepare(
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
        $stmtInter->execute([':al' => $alumnoId]);
        $fasesIntermedias = (int)$stmtInter->fetchColumn();

        $stmtCierre = $this->db->prepare(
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
        $stmtCierre->execute([':al' => $alumnoId]);
        $cierresEstrategicos = (int)$stmtCierre->fetchColumn();

        $sqlSin = "SELECT COUNT(*)
                   FROM evaluaciones_hito eh
                   INNER JOIN hitos h ON h.id = eh.hito_id
                   INNER JOIN materias_grupos mg ON mg.id = eh.materia_grupo_id
                   WHERE eh.alumno_id = :al
                     AND eh.estado = 'aprobada'
                     AND h.orden IN (1, 2)
                     AND mg.activo = 1";
        $params = [':al' => $alumnoId];
        if ($cicloId !== null) {
            $sqlSin .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }
        $stmtSin = $this->db->prepare($sqlSin);
        $stmtSin->execute($params);
        $fasesIniciales = (int)$stmtSin->fetchColumn();

        $sqlTot = "SELECT COUNT(h.id) AS total_hitos,
                          COUNT(CASE WHEN eh.estado = 'aprobada' THEN 1 END) AS aprobados
                   FROM inscripciones_clase ic
                   INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id
                   INNER JOIN hitos h ON h.proyecto_id = mg.proyecto_actual_id AND h.activo = 1 AND h.eliminado_en IS NULL
                   LEFT JOIN evaluaciones_hito eh
                          ON eh.hito_id = h.id
                         AND eh.materia_grupo_id = mg.id
                         AND eh.alumno_id = ic.alumno_id
                   WHERE ic.alumno_id = :al
                     AND ic.activo = 1
                     AND mg.activo = 1
                     AND mg.eliminado_en IS NULL";
        if ($cicloId !== null) {
            $sqlTot .= " AND mg.ciclo_id = :cid";
        }
        $stmtTot = $this->db->prepare($sqlTot);
        $stmtTot->execute($params);
        $totRow = $stmtTot->fetch() ?: ['total_hitos' => 0, 'aprobados' => 0];

        $stmtCorr = $this->db->prepare(
            "SELECT COUNT(*)
             FROM evaluaciones_hito eh
             WHERE eh.alumno_id = :al
               AND eh.estado = 'con_correcciones'"
        );
        $stmtCorr->execute([':al' => $alumnoId]);
        $correccionesActivas = (int)$stmtCorr->fetchColumn();

        return [
            'racha_estrategico'    => $rachaEstrategico,
            'fases_destacadas'     => $fasesDestacadas,
            'fases_intermedias'    => $fasesIntermedias,
            'cierres_estrategicos' => $cierresEstrategicos,
            'fases_iniciales'      => $fasesIniciales,
            'total_hitos'          => (int)$totRow['total_hitos'],
            'hitos_aprobados'      => (int)$totRow['aprobados'],
            'correcciones_activas' => $correccionesActivas,
        ];
    }

    public function obtenerNotificaciones(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, categoria, tipo, titulo, mensaje, url_destino, leida, creada_en
             FROM notificaciones
             WHERE usuario_id = :uid
             ORDER BY leida ASC, creada_en DESC, id DESC"
        );
        $stmt->execute([':uid' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public function marcarNotificacionLeida(int $notifId, int $alumnoId): void
    {
        $this->db->prepare(
            "UPDATE notificaciones SET leida = 1 WHERE id = :id AND usuario_id = :uid"
        )->execute([':id' => $notifId, ':uid' => $alumnoId]);
    }

    public function obtenerPerfilConfig(int $alumnoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.foto_url,
                    pa.matricula, pa.curp, pa.semestre, pa.grupo_codigo,
                    c.nombre AS carrera_nombre
             FROM usuarios u
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             INNER JOIN carreras c ON c.id = pa.carrera_id
             WHERE u.id = :uid AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':uid' => $alumnoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function actualizarPerfil(int $alumnoId, array $d, string $ip): void
    {
        $sql = "UPDATE usuarios SET nombre = :nom, apellidos = :ape, correo = :cor";
        $params = [
            ':nom' => $d['nombre'],
            ':ape' => $d['apellidos'],
            ':cor' => $d['correo'],
            ':uid' => $alumnoId,
        ];

        if ($d['actualizar_foto']) {
            $sql .= ", foto_url = :foto";
            $params[':foto'] = $d['foto_url'];
        }
        $sql .= " WHERE id = :uid";

        $this->db->prepare($sql)->execute($params);
        $this->registrarBitacora($alumnoId, 'actualizar_perfil_alumno', 'usuarios', $alumnoId, $ip);
    }

    public function actualizarPassword(int $alumnoId, string $actual, string $nueva, string $ip): void
    {
        $stmt = $this->db->prepare(
            "SELECT password_hash FROM usuarios WHERE id = :uid AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':uid' => $alumnoId]);
        $hash = $stmt->fetchColumn();

        if (!is_string($hash) || !password_verify($actual, $hash)) {
            throw new RuntimeException('La contraseña actual es incorrecta.');
        }

        $this->db->prepare(
            "UPDATE usuarios SET password_hash = :hash, debe_cambiar_password = 0 WHERE id = :uid"
        )->execute([
            ':hash' => Security::hashPassword($nueva),
            ':uid'  => $alumnoId,
        ]);

        $this->registrarBitacora($alumnoId, 'cambiar_password', 'usuarios', $alumnoId, $ip);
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