<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoComunicadosModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerMateriasActivas(?int $cicloId): array
    {
        $sql = "SELECT id, clave, nombre, semestre, grupo_codigo
                FROM materias_grupos
                WHERE activo = 1 AND eliminado_en IS NULL";
        $params = [];

        if ($cicloId !== null) {
            $sql .= " AND ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }

        $sql .= " ORDER BY semestre ASC, grupo_codigo ASC, nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerComunicados(): array
    {
        $sql = "SELECT c.id, c.autor_id, c.audiencia, c.prioridad,
                       c.filtro_semestre, c.filtro_grupo, c.filtro_materia_id,
                       c.titulo, c.mensaje, c.fecha_expiracion,
                       c.archivo_adjunto_url, c.activo, c.creado_en,
                       TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS autor_nombre,
                       mg.nombre AS materia_nombre,
                       mg.grupo_codigo AS materia_grupo,
                       (SELECT COUNT(*) FROM comunicado_lecturas cl WHERE cl.comunicado_id = c.id) AS total_lecturas
                FROM comunicados c
                INNER JOIN usuarios u ON u.id = c.autor_id
                LEFT JOIN materias_grupos mg ON mg.id = c.filtro_materia_id
                WHERE c.eliminado_en IS NULL
                ORDER BY c.activo DESC, c.creado_en DESC, c.id DESC";

        $rows = $this->db->query($sql)->fetchAll();
        $cacheDestinatarios = [];

        foreach ($rows as &$row) {
            $sem = $row['filtro_semestre'] !== null ? (int)$row['filtro_semestre'] : null;
            $gpo = $row['filtro_grupo'] !== null && $row['filtro_grupo'] !== '' ? (string)$row['filtro_grupo'] : null;
            $mat = $row['filtro_materia_id'] !== null ? (int)$row['filtro_materia_id'] : null;

            $cacheKey = $row['audiencia'] . '|' . ($sem ?? '') . '|' . ($gpo ?? '') . '|' . ($mat ?? '');
            if (!isset($cacheDestinatarios[$cacheKey])) {
                $dest = $this->obtenerDestinatarios($row['audiencia'], $sem, $gpo, $mat);
                $cacheDestinatarios[$cacheKey] = count($dest);
            }

            $totalDest = $cacheDestinatarios[$cacheKey];
            $lecturas  = (int)$row['total_lecturas'];

            $row['total_destinatarios'] = $totalDest;
            $row['porcentaje_lectura']  = $totalDest > 0
                ? min(100, (int)round(($lecturas / $totalDest) * 100))
                : 0;
        }
        unset($row);

        return $rows;
    }

    public function obtenerComunicadoPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, titulo, audiencia, filtro_semestre, filtro_grupo, filtro_materia_id,
                    fecha_expiracion, archivo_adjunto_url, activo
             FROM comunicados
             WHERE id = :id AND eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function usuarioPuedeVerComunicado(array $com, int $usuarioId, string $rolClave): bool
    {
        if (in_array($rolClave, ['directivo', 'coordinacion_academica'], true)) {
            return true;
        }

        if ((int)($com['activo'] ?? 0) !== 1) {
            return false;
        }

        $audiencia = (string)($com['audiencia'] ?? '');
        $audienciaValida = match ($rolClave) {
            'docente' => in_array($audiencia, ['Toda la Comunidad Escolar', 'Solo Docentes'], true),
            'alumno'  => in_array($audiencia, ['Toda la Comunidad Escolar', 'Solo Alumnos'], true),
            'tutor'   => in_array($audiencia, ['Toda la Comunidad Escolar', 'Solo Tutores / Padres'], true),
            default   => false,
        };

        if (!$audienciaValida) {
            return false;
        }

        $sem = $com['filtro_semestre'] !== null ? (int)$com['filtro_semestre'] : null;
        $gpo = !empty($com['filtro_grupo']) ? (string)$com['filtro_grupo'] : null;
        $mid = $com['filtro_materia_id'] !== null ? (int)$com['filtro_materia_id'] : null;

        if ($sem === null && $gpo === null && $mid === null) {
            return true;
        }

        if ($rolClave === 'alumno') {
            $sql = "SELECT COUNT(*)
                    FROM perfiles_alumno pa
                    LEFT JOIN inscripciones_clase ic ON ic.alumno_id = pa.usuario_id AND ic.activo = 1
                    WHERE pa.usuario_id = :uid";
            $params = [':uid' => $usuarioId];
            if ($sem !== null) {
                $sql .= " AND pa.semestre = :sem";
                $params[':sem'] = $sem;
            }
            if ($gpo !== null) {
                $sql .= " AND pa.grupo_codigo = :gpo";
                $params[':gpo'] = $gpo;
            }
            if ($mid !== null) {
                $sql .= " AND ic.materia_grupo_id = :mid";
                $params[':mid'] = $mid;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn() > 0;
        }

        if ($rolClave === 'docente') {
            $sql = "SELECT COUNT(*)
                    FROM materias_grupos mg
                    WHERE mg.docente_id = :uid
                      AND mg.activo = 1
                      AND mg.eliminado_en IS NULL";
            $params = [':uid' => $usuarioId];
            if ($sem !== null) {
                $sql .= " AND mg.semestre = :sem";
                $params[':sem'] = $sem;
            }
            if ($gpo !== null) {
                $sql .= " AND mg.grupo_codigo = :gpo";
                $params[':gpo'] = $gpo;
            }
            if ($mid !== null) {
                $sql .= " AND mg.id = :mid";
                $params[':mid'] = $mid;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn() > 0;
        }

        if ($rolClave === 'tutor') {
            $sql = "SELECT COUNT(*)
                    FROM tutor_alumno ta
                    INNER JOIN perfiles_alumno pa ON pa.usuario_id = ta.alumno_id
                    LEFT JOIN inscripciones_clase ic ON ic.alumno_id = ta.alumno_id AND ic.activo = 1
                    WHERE ta.tutor_id = :uid
                      AND ta.activo = 1";
            $params = [':uid' => $usuarioId];
            if ($sem !== null) {
                $sql .= " AND pa.semestre = :sem";
                $params[':sem'] = $sem;
            }
            if ($gpo !== null) {
                $sql .= " AND pa.grupo_codigo = :gpo";
                $params[':gpo'] = $gpo;
            }
            if ($mid !== null) {
                $sql .= " AND ic.materia_grupo_id = :mid";
                $params[':mid'] = $mid;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn() > 0;
        }

        return false;
    }

    public function registrarLecturaComunicado(int $comunicadoId, int $usuarioId): void
    {
        $this->db->prepare(
            "INSERT IGNORE INTO comunicado_lecturas (comunicado_id, usuario_id) VALUES (:cid, :uid)"
        )->execute([
            ':cid' => $comunicadoId,
            ':uid' => $usuarioId,
        ]);
    }

    public function crearComunicado(array $d, int $actorId, string $ip): array
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO comunicados
                    (autor_id, audiencia, prioridad, filtro_semestre, filtro_grupo, filtro_materia_id,
                     titulo, mensaje, fecha_expiracion, archivo_adjunto_url, activo)
                 VALUES
                    (:autor, :aud, :prio, :sem, :gpo, :mat, :titulo, :msg, :exp, :adj, 1)"
            );
            $stmt->execute([
                ':autor'  => $actorId,
                ':aud'    => $d['audiencia'],
                ':prio'   => $d['prioridad'],
                ':sem'    => $d['filtro_semestre'],
                ':gpo'    => $d['filtro_grupo'],
                ':mat'    => $d['filtro_materia_id'],
                ':titulo' => $d['titulo'],
                ':msg'    => $d['mensaje'],
                ':exp'    => $d['fecha_expiracion'],
                ':adj'    => $d['archivo_adjunto_url'],
            ]);
            $comunicadoId = (int)$this->db->lastInsertId();

            $destinatarios = $this->obtenerDestinatarios(
                $d['audiencia'],
                $d['filtro_semestre'],
                $d['filtro_grupo'],
                $d['filtro_materia_id']
            );

            if (!empty($destinatarios)) {
                $tituloNotif  = mb_substr($d['titulo'], 0, 150);
                $mensajeNotif = mb_substr(preg_replace('/\s+/', ' ', $d['mensaje']) ?? $d['mensaje'], 0, 250);

                $stmtNotif = $this->db->prepare(
                    "INSERT INTO notificaciones
                        (usuario_id, categoria, tipo, titulo, mensaje, url_destino, leida)
                     VALUES
                        (:uid, 'sistema', 'comunicado', :titulo, :msg, :url, 0)"
                );

                foreach ($destinatarios as $dest) {
                    $url = match ($dest['rol_clave']) {
                        'docente' => '/docente/notificaciones',
                        'alumno'  => '/alumno/notificaciones',
                        'tutor'   => '/tutor/notificaciones',
                        default   => '/directivo/comunicados',
                    };

                    $stmtNotif->execute([
                        ':uid'    => (int)$dest['id'],
                        ':titulo' => $tituloNotif,
                        ':msg'    => $mensajeNotif,
                        ':url'    => $url,
                    ]);
                }
            }

            $this->registrarBitacora($actorId, 'publicar_comunicado', 'comunicados', $comunicadoId, $ip);
            $this->db->commit();

            return [
                'id'            => $comunicadoId,
                'destinatarios' => count($destinatarios),
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function editarComunicado(int $comunicadoId, array $d, int $actorId, string $ip): void
    {
        $sql = "UPDATE comunicados
                SET audiencia = :aud,
                    prioridad = :prio,
                    filtro_semestre = :sem,
                    filtro_grupo = :gpo,
                    filtro_materia_id = :mat,
                    titulo = :titulo,
                    mensaje = :msg,
                    fecha_expiracion = :exp";

        $params = [
            ':aud'    => $d['audiencia'],
            ':prio'   => $d['prioridad'],
            ':sem'    => $d['filtro_semestre'],
            ':gpo'    => $d['filtro_grupo'],
            ':mat'    => $d['filtro_materia_id'],
            ':titulo' => $d['titulo'],
            ':msg'    => $d['mensaje'],
            ':exp'    => $d['fecha_expiracion'],
            ':id'     => $comunicadoId,
        ];

        if ($d['actualizar_adjunto']) {
            $sql .= ", archivo_adjunto_url = :adj";
            $params[':adj'] = $d['archivo_adjunto_url'];
        }

        $sql .= " WHERE id = :id AND eliminado_en IS NULL";

        $this->db->prepare($sql)->execute($params);
        $this->registrarBitacora($actorId, 'editar_comunicado', 'comunicados', $comunicadoId, $ip);
    }

    public function alternarEstadoComunicado(int $comunicadoId, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare(
            "SELECT activo FROM comunicados WHERE id = :id AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':id' => $comunicadoId]);
        $actual = $stmt->fetchColumn();

        if ($actual === false) {
            throw new RuntimeException('El comunicado especificado no existe.');
        }

        $nuevo = (int)$actual === 1 ? 0 : 1;
        $this->db->prepare("UPDATE comunicados SET activo = :est WHERE id = :id")
                 ->execute([':est' => $nuevo, ':id' => $comunicadoId]);

        $this->registrarBitacora(
            $actorId,
            $nuevo === 0 ? 'desactivar_comunicado' : 'reactivar_comunicado',
            'comunicados',
            $comunicadoId,
            $ip
        );

        return $nuevo;
    }

    public function bajaMasivaComunicados(array $ids, int $actorId, string $ip): int
    {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (empty($idsLimpios)) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE comunicados SET activo = 0 WHERE id = :id AND eliminado_en IS NULL"
            );

            $afectados = 0;
            foreach ($idsLimpios as $id) {
                $stmt->execute([':id' => $id]);
                if ($stmt->rowCount() > 0) {
                    $afectados++;
                    $this->registrarBitacora($actorId, 'baja_masiva_comunicado', 'comunicados', $id, $ip);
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

    private function obtenerDestinatarios(string $audiencia, ?int $semestre, ?string $grupo, ?int $materiaId): array
    {
        $resultado = [];

        $incluirAlumnos  = in_array($audiencia, ['Toda la Comunidad Escolar', 'Solo Alumnos'], true);
        $incluirTutores  = in_array($audiencia, ['Toda la Comunidad Escolar', 'Solo Tutores / Padres'], true);
        $incluirDocentes = in_array($audiencia, ['Toda la Comunidad Escolar', 'Solo Docentes'], true);

        if ($incluirAlumnos) {
            $sql = "SELECT DISTINCT u.id, 'alumno' AS rol_clave
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id";
            $params = [];

            if ($materiaId !== null) {
                $sql .= " INNER JOIN inscripciones_clase ic ON ic.alumno_id = u.id AND ic.activo = 1";
            }

            $sql .= " WHERE r.clave = 'alumno' AND u.activo = 1 AND u.eliminado_en IS NULL";

            if ($semestre !== null) {
                $sql .= " AND pa.semestre = :sem";
                $params[':sem'] = $semestre;
            }
            if ($grupo !== null) {
                $sql .= " AND pa.grupo_codigo = :gpo";
                $params[':gpo'] = $grupo;
            }
            if ($materiaId !== null) {
                $sql .= " AND ic.materia_grupo_id = :mat";
                $params[':mat'] = $materiaId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $resultado[(int)$row['id']] = $row;
            }
        }

        if ($incluirTutores) {
            $tieneFiltros = ($semestre !== null || $grupo !== null || $materiaId !== null);
            $sql = "SELECT DISTINCT u.id, 'tutor' AS rol_clave
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id";
            $params = [];

            if ($tieneFiltros) {
                $sql .= " INNER JOIN tutor_alumno ta ON ta.tutor_id = u.id AND ta.activo = 1
                          INNER JOIN usuarios ua ON ua.id = ta.alumno_id AND ua.activo = 1 AND ua.eliminado_en IS NULL
                          INNER JOIN perfiles_alumno pa ON pa.usuario_id = ua.id";
                if ($materiaId !== null) {
                    $sql .= " INNER JOIN inscripciones_clase ic ON ic.alumno_id = ua.id AND ic.activo = 1";
                }
            }

            $sql .= " WHERE r.clave = 'tutor' AND u.activo = 1 AND u.eliminado_en IS NULL";

            if ($semestre !== null) {
                $sql .= " AND pa.semestre = :sem";
                $params[':sem'] = $semestre;
            }
            if ($grupo !== null) {
                $sql .= " AND pa.grupo_codigo = :gpo";
                $params[':gpo'] = $grupo;
            }
            if ($materiaId !== null) {
                $sql .= " AND ic.materia_grupo_id = :mat";
                $params[':mat'] = $materiaId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $resultado[(int)$row['id']] = $row;
            }
        }

        if ($incluirDocentes) {
            $tieneFiltros = ($semestre !== null || $grupo !== null || $materiaId !== null);
            $sql = "SELECT DISTINCT u.id, 'docente' AS rol_clave
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id";
            $params = [];

            if ($tieneFiltros) {
                $sql .= " INNER JOIN materias_grupos mg ON mg.docente_id = u.id AND mg.activo = 1 AND mg.eliminado_en IS NULL";
            }

            $sql .= " WHERE r.clave = 'docente' AND u.activo = 1 AND u.eliminado_en IS NULL";

            if ($semestre !== null) {
                $sql .= " AND mg.semestre = :sem";
                $params[':sem'] = $semestre;
            }
            if ($grupo !== null) {
                $sql .= " AND mg.grupo_codigo = :gpo";
                $params[':gpo'] = $grupo;
            }
            if ($materiaId !== null) {
                $sql .= " AND mg.id = :mat";
                $params[':mat'] = $materiaId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $resultado[(int)$row['id']] = $row;
            }
        }

        return array_values($resultado);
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