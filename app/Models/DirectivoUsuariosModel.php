<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;
use RuntimeException;
use Throwable;

class DirectivoUsuariosModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerCarrerasActivas(): array
    {
        return $this->db->query(
            "SELECT id, clave_corta, nombre
             FROM carreras
             WHERE activo = 1 AND es_tronco_comun = 0 AND eliminado_en IS NULL
             ORDER BY nombre ASC"
        )->fetchAll();
    }

    public function obtenerUsuariosRegistrados(): array
    {
        $alumnos = $this->db->query(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.activo,
                    pa.matricula, pa.curp, pa.carrera_id, pa.semestre, pa.grado, pa.grupo_codigo,
                    c.nombre AS carrera_nombre
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             INNER JOIN carreras c ON c.id = pa.carrera_id
             WHERE r.clave = 'alumno' AND u.eliminado_en IS NULL
             ORDER BY u.id DESC"
        )->fetchAll();

        $docentes = $this->db->query(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.activo,
                    pd.titulo_academico, pd.clave_empleado
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             INNER JOIN perfiles_docente pd ON pd.usuario_id = u.id
             WHERE r.clave = 'docente' AND u.eliminado_en IS NULL
             ORDER BY u.id DESC"
        )->fetchAll();

        $tutores = $this->db->query(
            "SELECT u.id, u.nombre, u.apellidos, u.correo, u.activo,
                    pt.folio_familiar, pt.telefono
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             INNER JOIN perfiles_tutor pt ON pt.usuario_id = u.id
             WHERE r.clave = 'tutor' AND u.eliminado_en IS NULL
             ORDER BY u.id DESC"
        )->fetchAll();

        $vinculosRows = $this->db->query(
            "SELECT ta.tutor_id, ta.alumno_id, ta.parentesco,
                    pt.folio_familiar,
                    TRIM(CONCAT(ut.nombre, ' ', ut.apellidos)) AS tutor_nombre,
                    pa.matricula,
                    TRIM(CONCAT(ua.nombre, ' ', ua.apellidos)) AS alumno_nombre
             FROM tutor_alumno ta
             INNER JOIN usuarios ut ON ut.id = ta.tutor_id AND ut.eliminado_en IS NULL
             INNER JOIN perfiles_tutor pt ON pt.usuario_id = ta.tutor_id
             INNER JOIN usuarios ua ON ua.id = ta.alumno_id AND ua.eliminado_en IS NULL
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = ta.alumno_id
             WHERE ta.activo = 1
             ORDER BY ta.id ASC"
        )->fetchAll();

        $tutoresPorAlumno  = [];
        $hijosPorTutor     = [];
        $parentescoTutor   = [];

        foreach ($vinculosRows as $v) {
            $aid = (int)$v['alumno_id'];
            $tid = (int)$v['tutor_id'];

            $tutoresPorAlumno[$aid][] = [
                'id'         => $tid,
                'folio'      => $v['folio_familiar'],
                'label'      => $v['folio_familiar'] . ' - ' . $v['tutor_nombre'],
                'name'       => $v['tutor_nombre'],
                'parentesco' => $v['parentesco'],
            ];

            $hijosPorTutor[$tid][] = [
                'id'    => $aid,
                'label' => $v['matricula'] . ' - ' . $v['alumno_nombre'],
            ];

            if (!isset($parentescoTutor[$tid]) && !empty($v['parentesco'])) {
                $parentescoTutor[$tid] = $v['parentesco'];
            }
        }

        foreach ($alumnos as &$al) {
            $aid = (int)$al['id'];
            $al['tutores']                = $tutoresPorAlumno[$aid] ?? [];
            $al['tutor_principal_nombre'] = !empty($al['tutores']) ? $al['tutores'][0]['name'] : 'Sin vincular';
            $al['tutor_principal_label']  = !empty($al['tutores']) ? $al['tutores'][0]['label'] : '';
        }
        unset($al);

        foreach ($tutores as &$tut) {
            $tid = (int)$tut['id'];
            $tut['hijos']      = $hijosPorTutor[$tid] ?? [];
            $tut['parentesco'] = $parentescoTutor[$tid] ?? 'Padre/Tutor';
        }
        unset($tut);

        return [
            'alumnos'  => $alumnos,
            'docentes' => $docentes,
            'tutores'  => $tutores,
        ];
    }

    public function crearAlumno(array $d, int $actorId, string $ip): int
    {
        $rolId   = $this->obtenerRolId('alumno');
        $nivelId = $this->obtenerNivelInicialId();

        try {
            $this->db->beginTransaction();

            $stmtUsr = $this->db->prepare(
                "INSERT INTO usuarios (rol_id, nombre, apellidos, correo, password_hash, debe_cambiar_password, activo)
                 VALUES (:rol_id, :nombre, :apellidos, :correo, :hash, 1, 1)"
            );
            $stmtUsr->execute([
                ':rol_id'    => $rolId,
                ':nombre'    => $d['nombre'],
                ':apellidos' => $d['apellidos'],
                ':correo'    => $d['correo'],
                ':hash'      => Security::hashPassword($d['password']),
            ]);
            $alumnoId = (int)$this->db->lastInsertId();

            $stmtPerf = $this->db->prepare(
                "INSERT INTO perfiles_alumno (usuario_id, matricula, curp, carrera_id, semestre, grado, grupo_codigo, nivel_id)
                 VALUES (:uid, :mat, :curp, :car, :sem, :grad, :gpo, :niv)"
            );
            $stmtPerf->execute([
                ':uid'  => $alumnoId,
                ':mat'  => $d['matricula'],
                ':curp' => $d['curp'],
                ':car'  => $d['carrera_id'],
                ':sem'  => $d['semestre'],
                ':grad' => $d['grado'],
                ':gpo'  => $d['grupo_codigo'],
                ':niv'  => $nivelId,
            ]);

            if (!empty($d['tutor_ref'])) {
                $tutorId = $this->resolverTutorPorReferencia($d['tutor_ref']);
                if ($tutorId !== null) {
                    $this->vincularTutorAlumno($tutorId, $alumnoId, 'Padre/Tutor');
                }
            }

            // Inscripcion retroactiva automatica en las materias activas del grupo
            $this->inscribirAlumnoEnMateriasDeGrupo(
                $alumnoId,
                (int)$d['carrera_id'],
                (int)$d['semestre'],
                (string)$d['grupo_codigo']
            );

            $this->registrarBitacora($actorId, 'alta_alumno', 'usuarios', $alumnoId, $ip);
            $this->db->commit();

            return $alumnoId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function crearTutor(array $d, int $actorId, string $ip): int
    {
        $rolId      = $this->obtenerRolId('tutor');
        $parentesco = trim((string)($d['parentesco'] ?? 'Padre/Tutor')) ?: 'Padre/Tutor';

        try {
            $this->db->beginTransaction();

            $stmtUsr = $this->db->prepare(
                "INSERT INTO usuarios (rol_id, nombre, apellidos, correo, password_hash, debe_cambiar_password, activo)
                 VALUES (:rol_id, :nombre, '', :correo, :hash, 1, 1)"
            );
            $stmtUsr->execute([
                ':rol_id' => $rolId,
                ':nombre' => $d['nombre_completo'],
                ':correo' => $d['correo'],
                ':hash'   => Security::hashPassword($d['password']),
            ]);
            $tutorId = (int)$this->db->lastInsertId();

            $this->db->prepare(
                "INSERT INTO perfiles_tutor (usuario_id, folio_familiar, telefono)
                 VALUES (:uid, :folio, :tel)"
            )->execute([
                ':uid'   => $tutorId,
                ':folio' => $d['folio_familiar'],
                ':tel'   => $d['telefono'],
            ]);

            foreach ($d['hijos_ids'] as $alumnoId) {
                $this->vincularTutorAlumno($tutorId, (int)$alumnoId, $parentesco);
            }

            $this->registrarBitacora($actorId, 'alta_tutor', 'usuarios', $tutorId, $ip);
            $this->db->commit();

            return $tutorId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function crearDocente(array $d, int $actorId, string $ip): int
    {
        $rolId = $this->obtenerRolId('docente');

        try {
            $this->db->beginTransaction();

            $stmtUsr = $this->db->prepare(
                "INSERT INTO usuarios (rol_id, nombre, apellidos, correo, password_hash, debe_cambiar_password, activo)
                 VALUES (:rol_id, :nombre, :apellidos, :correo, :hash, 1, 1)"
            );
            $stmtUsr->execute([
                ':rol_id'    => $rolId,
                ':nombre'    => $d['nombre'],
                ':apellidos' => $d['apellidos'],
                ':correo'    => $d['correo'],
                ':hash'      => Security::hashPassword($d['password']),
            ]);
            $docenteId = (int)$this->db->lastInsertId();

            $this->db->prepare(
                "INSERT INTO perfiles_docente (usuario_id, titulo_academico, clave_empleado)
                 VALUES (:uid, :titulo, :clave)"
            )->execute([
                ':uid'    => $docenteId,
                ':titulo' => $d['titulo_academico'],
                ':clave'  => $d['clave_empleado'],
            ]);

            $this->registrarBitacora($actorId, 'alta_docente', 'usuarios', $docenteId, $ip);
            $this->db->commit();

            return $docenteId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function editarUsuario(int $usuarioId, string $rolTipo, array $d, int $actorId, string $ip): void
    {
        if (!in_array($rolTipo, ['alumno', 'docente', 'tutor'], true)) {
            throw new RuntimeException('Tipo de usuario no permitido para esta operación.');
        }

        $stmtObj = $this->db->prepare(
            "SELECT u.id, u.es_super_admin, r.clave AS rol_clave
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmtObj->execute([':id' => $usuarioId]);
        $objetivo = $stmtObj->fetch();

        if (!$objetivo || (int)$objetivo['es_super_admin'] === 1 || $objetivo['rol_clave'] !== $rolTipo) {
            throw new RuntimeException('No tienes autorización para modificar la cuenta indicada.');
        }

        try {
            $this->db->beginTransaction();

            if ($rolTipo === 'alumno') {
                [$nombre, $apellidos] = $this->separarNombreCompleto($d['nombre_completo']);

                $this->db->prepare(
                    "UPDATE usuarios SET nombre = :nom, apellidos = :ape, correo = :cor WHERE id = :id"
                )->execute([
                    ':nom' => $nombre,
                    ':ape' => $apellidos,
                    ':cor' => $d['correo'],
                    ':id'  => $usuarioId,
                ]);

                $this->db->prepare(
                    "UPDATE perfiles_alumno
                     SET carrera_id = :car, semestre = :sem, grado = :grad, grupo_codigo = :gpo, curp = :curp
                     WHERE usuario_id = :id"
                )->execute([
                    ':car'  => $d['carrera_id'],
                    ':sem'  => $d['semestre'],
                    ':grad' => $d['grado'],
                    ':gpo'  => $d['grupo_codigo'],
                    ':curp' => $d['curp'],
                    ':id'   => $usuarioId,
                ]);

                if (isset($d['tutor_ref'])) {
                    $tutorRef = trim((string)$d['tutor_ref']);
                    if ($tutorRef === '' || mb_strtolower($tutorRef) === 'sin vincular') {
                        $this->db->prepare("UPDATE tutor_alumno SET activo = 0 WHERE alumno_id = :aid")
                                 ->execute([':aid' => $usuarioId]);
                    } else {
                        $tutorId = $this->resolverTutorPorReferencia($tutorRef);
                        if ($tutorId !== null) {
                            $this->db->prepare("UPDATE tutor_alumno SET activo = 0 WHERE alumno_id = :aid")
                                     ->execute([':aid' => $usuarioId]);
                            $this->vincularTutorAlumno($tutorId, $usuarioId, 'Padre/Tutor');
                        }
                    }
                }

                $this->inscribirAlumnoEnMateriasDeGrupo(
                    $usuarioId,
                    (int)$d['carrera_id'],
                    (int)$d['semestre'],
                    (string)$d['grupo_codigo']
                );
            } elseif ($rolTipo === 'tutor') {
                $parentesco = trim((string)($d['parentesco'] ?? 'Padre/Tutor')) ?: 'Padre/Tutor';

                $this->db->prepare(
                    "UPDATE usuarios SET nombre = :nom, apellidos = '', correo = :cor WHERE id = :id"
                )->execute([
                    ':nom' => $d['nombre_completo'],
                    ':cor' => $d['correo'],
                    ':id'  => $usuarioId,
                ]);

                $this->db->prepare(
                    "UPDATE perfiles_tutor SET telefono = :tel WHERE usuario_id = :id"
                )->execute([
                    ':tel' => $d['telefono'],
                    ':id'  => $usuarioId,
                ]);

                $this->db->prepare("UPDATE tutor_alumno SET activo = 0 WHERE tutor_id = :tid")
                         ->execute([':tid' => $usuarioId]);

                foreach ($d['hijos_ids'] as $alumnoId) {
                    $this->vincularTutorAlumno($usuarioId, (int)$alumnoId, $parentesco);
                }
            } elseif ($rolTipo === 'docente') {
                [$titulo, $nombre, $apellidos] = $this->separarNombreDocente($d['nombre_completo']);

                $this->db->prepare(
                    "UPDATE usuarios SET nombre = :nom, apellidos = :ape, correo = :cor WHERE id = :id"
                )->execute([
                    ':nom' => $nombre,
                    ':ape' => $apellidos,
                    ':cor' => $d['correo'],
                    ':id'  => $usuarioId,
                ]);

                if ($titulo !== null) {
                    $this->db->prepare(
                        "UPDATE perfiles_docente SET titulo_academico = :tit WHERE usuario_id = :id"
                    )->execute([
                        ':tit' => $titulo,
                        ':id'  => $usuarioId,
                    ]);
                }
            }

            if (!empty($d['nueva_password'])) {
                $this->db->prepare(
                    "UPDATE usuarios
                     SET password_hash = :hash, debe_cambiar_password = 1
                     WHERE id = :id AND es_super_admin = 0 AND eliminado_en IS NULL"
                )->execute([
                    ':hash' => Security::hashPassword((string)$d['nueva_password']),
                    ':id'   => $usuarioId,
                ]);

                $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :id")
                         ->execute([':id' => $usuarioId]);

                $this->registrarBitacora($actorId, 'restablecer_password_' . $rolTipo, 'usuarios', $usuarioId, $ip);
            }

            $this->registrarBitacora($actorId, 'editar_' . $rolTipo, 'usuarios', $usuarioId, $ip);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function alternarEstadoUsuario(int $usuarioId, int $actorId, string $ip): int
    {
        if ($usuarioId === $actorId) {
            throw new RuntimeException('No puedes desactivar tu propia cuenta.');
        }

        $stmt = $this->db->prepare(
            "SELECT u.activo, u.es_super_admin, r.clave AS rol_clave
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':id' => $usuarioId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('El usuario especificado no existe.');
        }

        if ((int)$row['es_super_admin'] === 1 || !in_array($row['rol_clave'], ['alumno', 'docente', 'tutor'], true)) {
            throw new RuntimeException('No tienes autorización para cambiar el estado de esta cuenta.');
        }

        $nuevoEstado = ((int)$row['activo'] === 1) ? 0 : 1;
        $this->db->prepare("UPDATE usuarios SET activo = :est WHERE id = :id AND es_super_admin = 0")
                 ->execute([':est' => $nuevoEstado, ':id' => $usuarioId]);

        if ($nuevoEstado === 0) {
            $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :id")
                     ->execute([':id' => $usuarioId]);
        }

        $evento = $nuevoEstado === 0 ? 'baja_logica_usuario' : 'reactivar_usuario';
        $this->registrarBitacora($actorId, $evento, 'usuarios', $usuarioId, $ip);

        return $nuevoEstado;
    }

    public function bajaMasivaUsuarios(array $ids, int $actorId, string $ip): int
    {
        $idsLimpios = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            fn($id) => $id > 0 && $id !== $actorId
        )));
        if (empty($idsLimpios)) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE usuarios u
                 INNER JOIN roles r ON r.id = u.rol_id
                 SET u.activo = 0
                 WHERE u.id = :id
                   AND u.es_super_admin = 0
                   AND r.clave IN ('alumno', 'docente', 'tutor')
                   AND u.eliminado_en IS NULL"
            );
            $stmtRev = $this->db->prepare("UPDATE sesiones_recordadas SET activo = 0 WHERE usuario_id = :id");

            $afectados = 0;
            foreach ($idsLimpios as $id) {
                $stmt->execute([':id' => $id]);
                if ($stmt->rowCount() > 0) {
                    $stmtRev->execute([':id' => $id]);
                    $afectados++;
                    $this->registrarBitacora($actorId, 'baja_masiva_usuario', 'usuarios', $id, $ip);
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

    public function buscarAlumnoIdPorMatricula(string $matricula): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT pa.usuario_id
             FROM perfiles_alumno pa
             INNER JOIN usuarios u ON u.id = pa.usuario_id
             WHERE pa.matricula = :mat AND u.eliminado_en IS NULL
             LIMIT 1"
        );
        $stmt->execute([':mat' => trim($matricula)]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    public function buscarCarreraIdPorNombreOClave(string $texto): ?int
    {
        $limpio = trim($texto);
        $stmt = $this->db->prepare(
            "SELECT id FROM carreras
             WHERE activo = 1 AND eliminado_en IS NULL
               AND (LOWER(nombre) = LOWER(:nom) OR UPPER(clave_corta) = UPPER(:cla))
             LIMIT 1"
        );
        $stmt->execute([':nom' => $limpio, ':cla' => $limpio]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    public function resolverTutorPorReferencia(string $ref): ?int
    {
        $limpio = trim($ref);
        if ($limpio === '') {
            return null;
        }
        $folio = strtoupper(trim(explode(' - ', $limpio)[0]));

        $stmt = $this->db->prepare(
            "SELECT pt.usuario_id
             FROM perfiles_tutor pt
             INNER JOIN usuarios u ON u.id = pt.usuario_id
             WHERE u.eliminado_en IS NULL
               AND (UPPER(pt.folio_familiar) = :fol OR LOWER(TRIM(CONCAT(u.nombre, ' ', u.apellidos))) = LOWER(:nom))
             LIMIT 1"
        );
        $stmt->execute([':fol' => $folio, ':nom' => $limpio]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    private function inscribirAlumnoEnMateriasDeGrupo(int $alumnoId, int $carreraId, int $semestre, string $grupoCodigo): void
    {
        $cicloId = $this->db->query("SELECT ciclo_actual_id FROM configuracion_colegio WHERE id = 1 LIMIT 1")->fetchColumn();

        $sql = "SELECT mg.id
                FROM materias_grupos mg
                INNER JOIN carreras c ON c.id = mg.carrera_id
                WHERE mg.activo = 1
                  AND mg.eliminado_en IS NULL
                  AND mg.semestre = :sem
                  AND mg.grupo_codigo = :gpo
                  AND (mg.carrera_id = :car OR c.es_tronco_comun = 1)";
        $params = [
            ':sem' => $semestre,
            ':gpo' => $grupoCodigo,
            ':car' => $carreraId,
        ];

        if ($cicloId !== false && $cicloId !== null) {
            $sql .= " AND mg.ciclo_id = :cid";
            $params[':cid'] = (int)$cicloId;
        }

        $stmtMat = $this->db->prepare($sql);
        $stmtMat->execute($params);
        $materiasIds = $stmtMat->fetchAll(PDO::FETCH_COLUMN);

        if (empty($materiasIds)) {
            return;
        }

        $stmtInsc = $this->db->prepare(
            "INSERT INTO inscripciones_clase (materia_grupo_id, alumno_id, activo)
             VALUES (:mg, :al, 1)
             ON DUPLICATE KEY UPDATE activo = 1"
        );
        foreach ($materiasIds as $mgId) {
            $stmtInsc->execute([
                ':mg' => (int)$mgId,
                ':al' => $alumnoId,
            ]);
        }
    }

    private function vincularTutorAlumno(int $tutorId, int $alumnoId, string $parentesco = 'Padre/Tutor'): void
    {
        $sql = "INSERT INTO tutor_alumno (tutor_id, alumno_id, parentesco, activo)
                VALUES (:tid, :aid, :par, 1)
                ON DUPLICATE KEY UPDATE parentesco = VALUES(parentesco), activo = 1";
        $this->db->prepare($sql)->execute([
            ':tid' => $tutorId,
            ':aid' => $alumnoId,
            ':par' => mb_substr($parentesco, 0, 50),
        ]);
    }

    private function obtenerRolId(string $clave): int
    {
        $stmt = $this->db->prepare("SELECT id FROM roles WHERE clave = :clave LIMIT 1");
        $stmt->execute([':clave' => $clave]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Rol {$clave} no encontrado.");
        }
        return (int)$id;
    }

    private function obtenerNivelInicialId(): int
    {
        $id = $this->db->query("SELECT id FROM niveles_gamificacion ORDER BY numero_nivel ASC LIMIT 1")->fetchColumn();
        return $id !== false ? (int)$id : 1;
    }

    private function separarNombreCompleto(string $texto): array
    {
        $partes = preg_split('/\s+/', trim($texto)) ?: [];
        if (count($partes) <= 1) {
            return [$partes[0] ?? '', ''];
        }
        $nombre = array_shift($partes);
        return [$nombre, implode(' ', $partes)];
    }

    private function separarNombreDocente(string $texto): array
    {
        $titulos = ['Dra.', 'Dr.', 'Mtra.', 'Mtro.', 'Ing.', 'Lic.'];
        $limpio  = trim($texto);
        $titulo  = null;

        foreach ($titulos as $t) {
            if (str_starts_with($limpio, $t . ' ')) {
                $titulo = $t;
                $limpio = trim(substr($limpio, strlen($t)));
                break;
            }
        }

        [$nombre, $apellidos] = $this->separarNombreCompleto($limpio);
        return [$titulo, $nombre, $apellidos];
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