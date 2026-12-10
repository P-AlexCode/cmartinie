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
        $evals = $stmt->fetchAll();

        if (empty($evals)) {
            return [];
        }

        $ids     = array_map(fn($e) => (int)$e['id'], $evals);
        $ph      = implode(',', array_fill(0, count($ids), '?'));
        $stmtRev = $this->db->prepare(
            "SELECT hr.evaluacion_hito_id, hr.estado_registrado, hr.nivel_dominio,
                    hr.calificacion_100, hr.retroalimentacion, hr.creado_en,
                    TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre
             FROM historial_revisiones_hito hr
             INNER JOIN usuarios ud ON ud.id = hr.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = ud.id
             WHERE hr.evaluacion_hito_id IN ({$ph})
             ORDER BY hr.creado_en DESC, hr.id DESC"
        );
        $stmtRev->execute($ids);
        $revsPorEval = [];
        foreach ($stmtRev->fetchAll() as $rev) {
            $revsPorEval[(int)$rev['evaluacion_hito_id']][] = $rev;
        }

        foreach ($evals as &$ev) {
            $ev['revisiones'] = $revsPorEval[(int)$ev['id']] ?? [];
        }
        unset($ev);

        return $evals;
    }

    public function obtenerHistorialXp(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, xp, motivo, origen, creado_en
             FROM historial_xp
             WHERE alumno_id = :al
             ORDER BY creado_en DESC, id DESC
             LIMIT 100"
        );
        $stmt->execute([':al' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public function obtenerCatalogoInsigniasAlumno(int $alumnoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT i.id, i.clave, i.nombre, i.descripcion, i.beneficio_texto,
                    i.regla_texto, i.tipo_criterio, i.valor_meta, i.xp_extra, i.emblema_css,
                    ai.obtenida_en, ai.visible_en_perfil,
                    cb.id AS canje_id, cb.estado AS canje_estado,
                    cb.materia_grupo_id AS canje_materia_id,
                    mg.nombre AS canje_materia_nombre, mg.grupo_codigo AS canje_grupo
             FROM insignias i
             LEFT JOIN alumno_insignias ai
                    ON ai.insignia_id = i.id
                   AND ai.alumno_id = :al1
             LEFT JOIN canjes_beneficios cb
                    ON cb.id = (
                        SELECT cb2.id
                        FROM canjes_beneficios cb2
                        WHERE cb2.alumno_id = :al2 AND cb2.insignia_id = i.id
                        ORDER BY cb2.id DESC
                        LIMIT 1
                    )
             LEFT JOIN materias_grupos mg ON mg.id = cb.materia_grupo_id
             WHERE i.activo = 1
             ORDER BY i.id ASC"
        );
        $stmt->execute([':al1' => $alumnoId, ':al2' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public function solicitarCanjeBeneficio(int $alumnoId, int $insigniaId, ?int $materiaGrupoId, string $ip): array
    {
        if ($materiaGrupoId === null || $materiaGrupoId <= 0) {
            throw new RuntimeException('Debes seleccionar la materia donde deseas aplicar este beneficio.');
        }

        $stmtIns = $this->db->prepare(
            "SELECT i.id, i.nombre, i.beneficio_texto
             FROM alumno_insignias ai
             INNER JOIN insignias i ON i.id = ai.insignia_id AND i.activo = 1
             WHERE ai.alumno_id = :al AND ai.insignia_id = :iid
             LIMIT 1"
        );
        $stmtIns->execute([':al' => $alumnoId, ':iid' => $insigniaId]);
        $ins = $stmtIns->fetch();

        if (!$ins) {
            throw new RuntimeException('Aún no has desbloqueado esta insignia.');
        }

        $stmtPrev = $this->db->prepare(
            "SELECT id, estado FROM canjes_beneficios
             WHERE alumno_id = :al AND insignia_id = :iid
             ORDER BY id DESC LIMIT 1"
        );
        $stmtPrev->execute([':al' => $alumnoId, ':iid' => $insigniaId]);
        $prev = $stmtPrev->fetch();

        if ($prev && in_array($prev['estado'], ['solicitado', 'aplicado'], true)) {
            throw new RuntimeException(
                $prev['estado'] === 'aplicado'
                    ? 'El beneficio de esta insignia ya fue aplicado anteriormente.'
                    : 'Ya tienes una solicitud de canje pendiente de revisión con tu docente para esta insignia.'
            );
        }

        $stmtMat = $this->db->prepare(
            "SELECT mg.id, mg.nombre, mg.grupo_codigo, mg.docente_id,
                    TRIM(CONCAT(pd.titulo_academico, ' ', ud.nombre, ' ', ud.apellidos)) AS docente_nombre
             FROM inscripciones_clase ic
             INNER JOIN materias_grupos mg ON mg.id = ic.materia_grupo_id AND mg.activo = 1 AND mg.eliminado_en IS NULL
             INNER JOIN usuarios ud ON ud.id = mg.docente_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
             WHERE ic.alumno_id = :al AND ic.materia_grupo_id = :mg AND ic.activo = 1
             LIMIT 1"
        );
        $stmtMat->execute([':al' => $alumnoId, ':mg' => $materiaGrupoId]);
        $mat = $stmtMat->fetch();
        if (!$mat) {
            throw new RuntimeException('La clase seleccionada no corresponde a tus materias inscritas.');
        }

        $materiaValida = (int)$mat['id'];
        $docenteNotif  = (int)$mat['docente_id'];
        $docenteNombre = (string)$mat['docente_nombre'];
        $nombreClase   = $mat['nombre'] . ' (Gpo ' . $mat['grupo_codigo'] . ')';

        if ($prev && $prev['estado'] === 'rechazado') {
            $this->db->prepare(
                "UPDATE canjes_beneficios
                 SET materia_grupo_id = :mg, estado = 'solicitado', aprobado_por = NULL
                 WHERE id = :cid"
            )->execute([
                ':mg'  => $materiaValida,
                ':cid' => (int)$prev['id'],
            ]);
            $canjeId = (int)$prev['id'];
        } else {
            $this->db->prepare(
                "INSERT INTO canjes_beneficios (alumno_id, insignia_id, materia_grupo_id, estado)
                 VALUES (:al, :iid, :mg, 'solicitado')"
            )->execute([
                ':al'  => $alumnoId,
                ':iid' => $insigniaId,
                ':mg'  => $materiaValida,
            ]);
            $canjeId = (int)$this->db->lastInsertId();
        }

        $stmtAl = $this->db->prepare("SELECT TRIM(CONCAT(nombre, ' ', apellidos)) FROM usuarios WHERE id = :al LIMIT 1");
        $stmtAl->execute([':al' => $alumnoId]);
        $alNombre = (string)($stmtAl->fetchColumn() ?: 'Estudiante');

        $descMsg = "{$alNombre} solicitó aplicar \"{$ins['beneficio_texto']}\" ({$ins['nombre']}) en {$nombreClase}.";

        // Notificación directa al docente titular (es quien aprueba o rechaza el beneficio en su clase)
        $this->db->prepare(
            "INSERT INTO notificaciones (usuario_id, alumno_relacionado_id, categoria, tipo, titulo, mensaje, url_destino, leida)
             VALUES (:doc, :al, 'evaluaciones', 'insignia', 'Solicitud de Canje en tu Materia', :msg, '/docente/canjes', 0)"
        )->execute([
            ':doc' => $docenteNotif,
            ':al'  => $alumnoId,
            ':msg' => mb_substr($descMsg, 0, 255),
        ]);

        // Registro informativo para seguimiento en panel directivo
        $this->db->prepare(
            "INSERT INTO alertas_tempranas (tipo, severidad, alumno_id, materia_grupo_id, titulo, descripcion, url_accion, leida, estado)
             VALUES ('sistema', 'info', :al, :mg, 'Solicitud de Canje (Revisión Docente)', :desc, '/directivo/gamificacion?tab=canjes', 0, 'activa')"
        )->execute([
            ':al'   => $alumnoId,
            ':mg'   => $materiaValida,
            ':desc' => mb_substr($descMsg . " Asignada a {$docenteNombre}.", 0, 255),
        ]);

        $this->registrarBitacora($alumnoId, 'solicitar_canje_beneficio', 'canjes_beneficios', $canjeId, $ip);

        return [
            'beneficio' => (string)$ins['beneficio_texto'],
            'clase'     => $nombreClase,
            'docente'   => $docenteNombre,
        ];
    }

    public function alternarVisibilidadInsignia(int $alumnoId, int $insigniaId, string $ip): int
    {
        $stmt = $this->db->prepare(
            "SELECT visible_en_perfil FROM alumno_insignias
             WHERE alumno_id = :al AND insignia_id = :iid LIMIT 1"
        );
        $stmt->execute([':al' => $alumnoId, ':iid' => $insigniaId]);
        $actual = $stmt->fetchColumn();

        if ($actual === false) {
            throw new RuntimeException('No cuentas con esta insignia desbloqueada.');
        }

        $nuevo = (int)$actual === 1 ? 0 : 1;
        $this->db->prepare(
            "UPDATE alumno_insignias SET visible_en_perfil = :vis
             WHERE alumno_id = :al AND insignia_id = :iid"
        )->execute([
            ':vis' => $nuevo,
            ':al'  => $alumnoId,
            ':iid' => $insigniaId,
        ]);

        $this->registrarBitacora($alumnoId, 'visibilidad_insignia', 'alumno_insignias', $insigniaId, $ip);
        return $nuevo;
    }

    public function obtenerPerfilConfig(int $alumnoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.foto_url,
                    pa.matricula, pa.curp, pa.semestre, pa.grupo_codigo,
                    pa.avatar_clave, pa.mostrar_insignias,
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
        $sql    = "UPDATE usuarios SET nombre = :nom, apellidos = :ape, correo = :cor";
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

        $this->db->prepare(
            "UPDATE perfiles_alumno SET mostrar_insignias = :mi WHERE usuario_id = :uid"
        )->execute([
            ':mi'  => !empty($d['mostrar_insignias']) ? 1 : 0,
            ':uid' => $alumnoId,
        ]);

        $this->registrarBitacora($alumnoId, 'actualizar_perfil_alumno', 'usuarios', $alumnoId, $ip);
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
                     AND mg.activo = 1
                     AND (
                         NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                         OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                     )";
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
                     AND mg.eliminado_en IS NULL
                     AND (
                         NOT EXISTS (SELECT 1 FROM hito_materias hm0 WHERE hm0.hito_id = h.id)
                         OR EXISTS (SELECT 1 FROM hito_materias hm1 WHERE hm1.hito_id = h.id AND hm1.materia_grupo_id = mg.id)
                     )";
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

        $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :uid")
                 ->execute([':uid' => $alumnoId]);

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