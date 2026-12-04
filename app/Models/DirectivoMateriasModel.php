<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoMateriasModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerTodasCarreras(): array
    {
        return $this->db->query(
            "SELECT id, clave_corta, nombre, es_tronco_comun, activo
             FROM carreras
             WHERE eliminado_en IS NULL AND es_tronco_comun = 0
             ORDER BY activo DESC, nombre ASC"
        )->fetchAll();
    }

    public function obtenerCarrerasParaSelect(): array
    {
        return $this->db->query(
            "SELECT id, clave_corta, nombre, es_tronco_comun
             FROM carreras
             WHERE eliminado_en IS NULL AND activo = 1
             ORDER BY es_tronco_comun DESC, nombre ASC"
        )->fetchAll();
    }

    public function crearCarrera(string $nombre, string $claveCorta, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO carreras (clave_corta, nombre, es_tronco_comun, activo)
             VALUES (:clave, :nombre, 0, 1)"
        );
        $stmt->execute([
            ':clave'  => strtoupper(trim($claveCorta)),
            ':nombre' => trim($nombre),
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->registrarBitacora($actorId, 'alta_carrera', 'carreras', $id, $ip);
        return $id;
    }

    public function alternarEstadoCarrera(int $carreraId, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare(
            "SELECT activo, es_tronco_comun FROM carreras WHERE id = :id AND eliminado_en IS NULL LIMIT 1"
        );
        $stmt->execute([':id' => $carreraId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('La carrera seleccionada no existe.');
        }
        if ((int)$row['es_tronco_comun'] === 1) {
            throw new RuntimeException('Tronco Común no puede desactivarse.');
        }

        $nuevo = (int)$row['activo'] === 1 ? 0 : 1;
        $this->db->prepare("UPDATE carreras SET activo = :est WHERE id = :id")
                 ->execute([':est' => $nuevo, ':id' => $carreraId]);

        $this->registrarBitacora($actorId, $nuevo === 1 ? 'reactivar_carrera' : 'desactivar_carrera', 'carreras', $carreraId, $ip);
        return $nuevo;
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

    public function obtenerProyectosDisponibles(?int $cicloId): array
    {
        $sql = "SELECT pt.id, pt.nombre, pt.docente_responsable_id,
                       COUNT(h.id) AS total_hitos
                FROM proyectos_transversales pt
                LEFT JOIN hitos h ON h.proyecto_id = pt.id AND h.activo = 1 AND h.eliminado_en IS NULL
                WHERE pt.activo = 1 AND pt.eliminado_en IS NULL";
        $params = [];
        if ($cicloId !== null) {
            $sql .= " AND pt.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }
        $sql .= " GROUP BY pt.id, pt.nombre, pt.docente_responsable_id
                  ORDER BY pt.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerMaterias(?int $cicloId): array
    {
        $sql = "SELECT mg.id, mg.ciclo_id, mg.clave, mg.nombre, mg.color_hex,
                       mg.carrera_id, c.nombre AS carrera_nombre,
                       mg.semestre, mg.grado, mg.grupo_codigo,
                       mg.docente_id,
                       TRIM(CONCAT(pd.titulo_academico, ' ', u.nombre, ' ', u.apellidos)) AS docente_nombre,
                       pd.clave_empleado AS docente_clave,
                       mg.proyecto_actual_id,
                       pt.nombre AS proyecto_nombre,
                       (SELECT COUNT(*) FROM hitos h WHERE h.proyecto_id = pt.id AND h.activo = 1 AND h.eliminado_en IS NULL) AS proyecto_hitos,
                       mg.activo
                FROM materias_grupos mg
                INNER JOIN carreras c ON c.id = mg.carrera_id
                INNER JOIN usuarios u ON u.id = mg.docente_id
                INNER JOIN perfiles_docente pd ON pd.usuario_id = mg.docente_id
                LEFT JOIN proyectos_transversales pt ON pt.id = mg.proyecto_actual_id
                WHERE mg.eliminado_en IS NULL";
        $params = [];
        if ($cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = $cicloId;
        }
        $sql .= " ORDER BY mg.activo DESC, mg.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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

    public function crearMateria(array $d, int $actorId, string $ip): int
    {
        $colores = ['#0284C7', '#D97706', '#10B981', '#7C3AED'];
        $colorHex = $colores[array_rand($colores)];

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO materias_grupos
                    (ciclo_id, clave, nombre, color_hex, carrera_id, semestre, grado, grupo_codigo, docente_id, proyecto_actual_id, activo)
                 VALUES
                    (:ciclo, :clave, :nombre, :color, :carrera, :sem, :grado, :grupo, :docente, :proyecto, 1)"
            );
            $stmt->execute([
                ':ciclo'    => $d['ciclo_id'],
                ':clave'    => $d['clave'],
                ':nombre'   => $d['nombre'],
                ':color'    => $colorHex,
                ':carrera'  => $d['carrera_id'],
                ':sem'      => $d['semestre'],
                ':grado'    => $d['grado'],
                ':grupo'    => $d['grupo_codigo'],
                ':docente'  => $d['docente_id'],
                ':proyecto' => $d['proyecto_actual_id'],
            ]);
            $materiaId = (int)$this->db->lastInsertId();

            if ($d['proyecto_actual_id'] !== null) {
                $this->vincularProyectoClase($materiaId, (int)$d['proyecto_actual_id']);
            }

            $this->sincronizarInscripcionesGrupo($materiaId, (int)$d['carrera_id'], (int)$d['semestre'], $d['grupo_codigo']);

            $this->registrarBitacora($actorId, 'alta_materia_grupo', 'materias_grupos', $materiaId, $ip);
            $this->db->commit();

            return $materiaId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function editarMateria(int $materiaId, array $d, int $actorId, string $ip): void
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "UPDATE materias_grupos
                 SET nombre = :nombre,
                     carrera_id = :carrera,
                     semestre = :sem,
                     grado = :grado,
                     grupo_codigo = :grupo,
                     docente_id = :docente,
                     proyecto_actual_id = :proyecto
                 WHERE id = :id AND eliminado_en IS NULL"
            );
            $stmt->execute([
                ':nombre'   => $d['nombre'],
                ':carrera'  => $d['carrera_id'],
                ':sem'      => $d['semestre'],
                ':grado'    => $d['grado'],
                ':grupo'    => $d['grupo_codigo'],
                ':docente'  => $d['docente_id'],
                ':proyecto' => $d['proyecto_actual_id'],
                ':id'       => $materiaId,
            ]);

            if ($d['proyecto_actual_id'] !== null) {
                $this->db->prepare("UPDATE clase_proyectos SET es_principal = 0 WHERE materia_grupo_id = :mg")
                         ->execute([':mg' => $materiaId]);
                $this->vincularProyectoClase($materiaId, (int)$d['proyecto_actual_id']);
            }

            $this->sincronizarInscripcionesGrupo($materiaId, (int)$d['carrera_id'], (int)$d['semestre'], $d['grupo_codigo']);
            $this->registrarBitacora($actorId, 'editar_materia_grupo', 'materias_grupos', $materiaId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function alternarEstadoMateria(int $materiaId, int $actorId, string $ip): int
    {
        $stmt = $this->db->prepare("SELECT activo FROM materias_grupos WHERE id = :id AND eliminado_en IS NULL LIMIT 1");
        $stmt->execute([':id' => $materiaId]);
        $actual = $stmt->fetchColumn();

        if ($actual === false) {
            throw new RuntimeException('La materia especificada no existe.');
        }

        $nuevo = (int)$actual === 1 ? 0 : 1;
        $this->db->prepare("UPDATE materias_grupos SET activo = :est WHERE id = :id")
                 ->execute([':est' => $nuevo, ':id' => $materiaId]);

        $this->registrarBitacora($actorId, $nuevo === 0 ? 'baja_materia_grupo' : 'reactivar_materia_grupo', 'materias_grupos', $materiaId, $ip);
        return $nuevo;
    }

    public function bajaMasivaMaterias(array $ids, int $actorId, string $ip): int
    {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (empty($idsLimpios)) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE materias_grupos SET activo = 0 WHERE id = :id AND eliminado_en IS NULL"
            );

            $afectados = 0;
            foreach ($idsLimpios as $id) {
                $stmt->execute([':id' => $id]);
                if ($stmt->rowCount() > 0) {
                    $afectados++;
                    $this->registrarBitacora($actorId, 'baja_masiva_materia', 'materias_grupos', $id, $ip);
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

    private function vincularProyectoClase(int $materiaId, int $proyectoId): void
    {
        $this->db->prepare(
            "INSERT INTO clase_proyectos (materia_grupo_id, proyecto_id, es_principal)
             VALUES (:mg, :proy, 1)
             ON DUPLICATE KEY UPDATE es_principal = 1"
        )->execute([
            ':mg'   => $materiaId,
            ':proy' => $proyectoId,
        ]);
    }

    private function sincronizarInscripcionesGrupo(int $materiaId, int $carreraId, int $semestre, string $grupoCodigo): void
    {
        $stmtCar = $this->db->prepare("SELECT es_tronco_comun FROM carreras WHERE id = :id LIMIT 1");
        $stmtCar->execute([':id' => $carreraId]);
        $esTronco = (int)$stmtCar->fetchColumn() === 1;

        $sqlAlumnos = "SELECT pa.usuario_id
                       FROM perfiles_alumno pa
                       INNER JOIN usuarios u ON u.id = pa.usuario_id
                       WHERE u.activo = 1
                         AND u.eliminado_en IS NULL
                         AND pa.semestre = :sem
                         AND pa.grupo_codigo = :gpo";
        $params = [
            ':sem' => $semestre,
            ':gpo' => $grupoCodigo,
        ];

        if (!$esTronco) {
            $sqlAlumnos .= " AND pa.carrera_id = :car";
            $params[':car'] = $carreraId;
        }

        $stmtAl = $this->db->prepare($sqlAlumnos);
        $stmtAl->execute($params);
        $alumnos = $stmtAl->fetchAll(PDO::FETCH_COLUMN);

        if (empty($alumnos)) {
            return;
        }

        $stmtIns = $this->db->prepare(
            "INSERT INTO inscripciones_clase (materia_grupo_id, alumno_id, activo)
             VALUES (:mg, :aid, 1)
             ON DUPLICATE KEY UPDATE activo = 1"
        );
        foreach ($alumnos as $aid) {
            $stmtIns->execute([
                ':mg'  => $materiaId,
                ':aid' => (int)$aid,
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