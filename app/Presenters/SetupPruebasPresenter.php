<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Database;
use App\Core\Security;
use App\Core\View;
use PDO;
use Throwable;

class SetupPruebasPresenter
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function index(?string $exito = null, ?string $error = null): void
    {
        $carreras = $this->db->query(
            "SELECT id, clave_corta, nombre FROM carreras WHERE activo = 1 AND es_tronco_comun = 0 ORDER BY nombre ASC"
        )->fetchAll();

        $alumnos = $this->db->query(
            "SELECT u.id, pa.matricula, CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo
             FROM usuarios u
             INNER JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             WHERE u.eliminado_en IS NULL
             ORDER BY u.id DESC"
        )->fetchAll();

        $usuarios = $this->db->query(
            "SELECT u.id,
                    r.clave AS rol_clave,
                    r.nombre AS rol_nombre,
                    TRIM(CONCAT(IFNULL(pd.titulo_academico, ''), ' ', u.nombre, ' ', u.apellidos)) AS nombre_completo,
                    u.correo,
                    COALESCE(pa.matricula, pd.clave_empleado, pt.folio_familiar, u.correo) AS identificador_login,
                    pa.curp,
                    u.activo,
                    u.creado_en
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             LEFT JOIN perfiles_alumno pa ON pa.usuario_id = u.id
             LEFT JOIN perfiles_docente pd ON pd.usuario_id = u.id
             LEFT JOIN perfiles_tutor pt ON pt.usuario_id = u.id
             WHERE u.eliminado_en IS NULL
             ORDER BY u.id DESC"
        )->fetchAll();

        View::render('setup/pruebas', [
            'csrf_token' => Security::csrfToken(),
            'carreras'   => $carreras,
            'alumnos'    => $alumnos,
            'usuarios'   => $usuarios,
            'exito'      => $exito,
            'error'      => $error,
        ]);
    }

    public function procesar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->index(null, 'Token CSRF invalido o expirado. Recarga la pagina.');
            return;
        }

        $accion = (string)($_POST['accion'] ?? '');

        if ($accion === 'seed_rapido') {
            $this->ejecutarSeedRapido();
            return;
        }

        if ($accion === 'crear_manual') {
            $this->crearUsuarioManual();
            return;
        }

        $this->index(null, 'Accion no reconocida.');
    }

    private function crearUsuarioManual(): void
    {
        $rolClave  = trim((string)($_POST['rol_clave'] ?? ''));
        $nombre    = trim((string)($_POST['nombre'] ?? ''));
        $apellidos = trim((string)($_POST['apellidos'] ?? ''));
        $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
        $password  = (string)($_POST['password'] ?? '');

        $rolesValidos = ['directivo', 'coordinacion_academica', 'docente', 'alumno', 'tutor'];
        if (!in_array($rolClave, $rolesValidos, true)) {
            $this->index(null, 'Selecciona un rol valido.');
            return;
        }

        if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $this->index(null, 'Completa nombre, correo valido y contrasena de al menos 6 caracteres.');
            return;
        }

        $rolId = $this->obtenerRolId($rolClave);
        if ($rolId === null) {
            $this->index(null, 'El rol no existe en la tabla roles. Verifica que importaste el SQL completo.');
            return;
        }

        try {
            $this->db->beginTransaction();

            $stmtUsr = $this->db->prepare(
                "INSERT INTO usuarios (rol_id, nombre, apellidos, correo, password_hash, debe_cambiar_password, activo)
                 VALUES (:rol_id, :nombre, :apellidos, :correo, :hash, 0, 1)"
            );
            $stmtUsr->execute([
                ':rol_id'    => $rolId,
                ':nombre'    => $nombre,
                ':apellidos' => $apellidos,
                ':correo'    => $correo,
                ':hash'      => Security::hashPassword($password),
            ]);
            $usuarioId = (int)$this->db->lastInsertId();

            if ($rolClave === 'docente') {
                $titulo = (string)($_POST['titulo_academico'] ?? 'Lic.');
                $titulosValidos = ['Dra.', 'Dr.', 'Mtra.', 'Mtro.', 'Ing.', 'Lic.'];
                if (!in_array($titulo, $titulosValidos, true)) {
                    $titulo = 'Lic.';
                }
                $claveEmpleado = strtoupper(trim((string)($_POST['clave_empleado'] ?? '')));
                if ($claveEmpleado === '') {
                    throw new \RuntimeException('La clave de empleado es obligatoria para docente.');
                }

                $this->db->prepare(
                    "INSERT INTO perfiles_docente (usuario_id, titulo_academico, clave_empleado)
                     VALUES (:uid, :titulo, :clave)"
                )->execute([
                    ':uid'    => $usuarioId,
                    ':titulo' => $titulo,
                    ':clave'  => $claveEmpleado,
                ]);
            }

            if ($rolClave === 'alumno') {
                $matricula = trim((string)($_POST['matricula'] ?? ''));
                $curp      = strtoupper(trim((string)($_POST['curp'] ?? '')));
                $carreraId = (int)($_POST['carrera_id'] ?? 0);
                $semestre  = (int)($_POST['semestre'] ?? 4);
                $grupo     = trim((string)($_POST['grupo_codigo'] ?? ''));

                if ($matricula === '' || strlen($curp) !== 18 || $carreraId <= 0 || !preg_match('/^\d{3}$/', $grupo)) {
                    throw new \RuntimeException('Para alumno debes llenar matricula, CURP de 18 caracteres, carrera y grupo de 3 digitos.');
                }

                $semestre = max(1, min(6, $semestre));
                $grado    = (int)ceil($semestre / 2);
                $nivelId  = (int)$this->db->query("SELECT id FROM niveles_gamificacion ORDER BY numero_nivel ASC LIMIT 1")->fetchColumn();

                $this->db->prepare(
                    "INSERT INTO perfiles_alumno (usuario_id, matricula, curp, carrera_id, semestre, grado, grupo_codigo, nivel_id)
                     VALUES (:uid, :mat, :curp, :car, :sem, :grad, :gpo, :niv)"
                )->execute([
                    ':uid'  => $usuarioId,
                    ':mat'  => $matricula,
                    ':curp' => $curp,
                    ':car'  => $carreraId,
                    ':sem'  => $semestre,
                    ':grad' => $grado,
                    ':gpo'  => $grupo,
                    ':niv'  => $nivelId > 0 ? $nivelId : 1,
                ]);
            }

            if ($rolClave === 'tutor') {
                $folio    = strtoupper(trim((string)($_POST['folio_familiar'] ?? '')));
                $telefono = trim((string)($_POST['telefono'] ?? ''));
                $hijosIds = $_POST['alumnos_vinculados'] ?? [];

                if ($folio === '' || $telefono === '') {
                    throw new \RuntimeException('Para tutor debes ingresar folio familiar y telefono.');
                }

                $this->db->prepare(
                    "INSERT INTO perfiles_tutor (usuario_id, folio_familiar, telefono)
                     VALUES (:uid, :folio, :tel)"
                )->execute([
                    ':uid'   => $usuarioId,
                    ':folio' => $folio,
                    ':tel'   => $telefono,
                ]);

                if (is_array($hijosIds) && !empty($hijosIds)) {
                    $stmtVinc = $this->db->prepare(
                        "INSERT INTO tutor_alumno (tutor_id, alumno_id, parentesco, activo)
                         VALUES (:tid, :aid, 'Padre/Tutor', 1)"
                    );
                    foreach ($hijosIds as $aid) {
                        $aidInt = (int)$aid;
                        if ($aidInt > 0) {
                            $stmtVinc->execute([':tid' => $usuarioId, ':aid' => $aidInt]);
                        }
                    }
                }
            }

            $this->db->commit();
            $this->index("Usuario {$nombre} ({$rolClave}) creado correctamente. Ya puedes probarlo en /login.");
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->index(null, 'No se pudo crear el usuario: ' . $e->getMessage());
        }
    }

    private function ejecutarSeedRapido(): void
    {
        try {
            $this->db->beginTransaction();

            $cicloId = $this->db->query("SELECT id FROM ciclos_escolares WHERE es_actual = 1 LIMIT 1")->fetchColumn();
            if (!$cicloId) {
                $this->db->exec(
                    "INSERT INTO ciclos_escolares (anio, tipo_periodo, nombre, nombre_corto, fecha_inicio, fecha_fin, dias_efectivos, habilitado_busquedas, es_actual, activo)
                     VALUES (2026, 'Enero - Junio', 'Enero - Junio 2026', 'Ene-Jun/26', '2026-01-19', '2026-06-26', 95, 1, 1, 1)"
                );
                $cicloId = (int)$this->db->lastInsertId();
            }

            $this->db->prepare(
                "INSERT IGNORE INTO configuracion_colegio (id, nombre_institucion, cct, ciclo_actual_id)
                 VALUES (1, 'Colegio Martinie', '26PBH0123A', :ciclo_id)"
            )->execute([':ciclo_id' => $cicloId]);

            $carreraProgId = (int)$this->db->query("SELECT id FROM carreras WHERE clave_corta = 'PROG' LIMIT 1")->fetchColumn();
            $nivel1Id      = (int)$this->db->query("SELECT id FROM niveles_gamificacion WHERE numero_nivel = 1 LIMIT 1")->fetchColumn();
            $nivel4Id      = (int)$this->db->query("SELECT id FROM niveles_gamificacion WHERE numero_nivel = 4 LIMIT 1")->fetchColumn();

            $creados = [];

            if (!$this->existeCorreo('direccion@gmail.com')) {
                $this->insertarBase('directivo', 'Direccion', 'General', 'direccion@gmail.com', 'Admin2026*');
                $creados[] = 'Directivo (direccion@gmail.com / Admin2026*)';
            }

            if (!$this->existeCorreo('coordinacion@gmail.com')) {
                $this->insertarBase('coordinacion_academica', 'Coordinacion', 'Academica', 'coordinacion@gmail.com', 'Coord2026*');
                $creados[] = 'Coordinacion (coordinacion@gmail.com / Coord2026*)';
            }

            if (!$this->existeCorreo('e.santillan@gmail.com')) {
                $docId = $this->insertarBase('docente', 'Elizabeth', 'Santillan', 'e.santillan@gmail.com', 'Docente2026*');
                $this->db->prepare(
                    "INSERT INTO perfiles_docente (usuario_id, titulo_academico, clave_empleado)
                     VALUES (:uid, 'Dra.', 'EMP-1042')"
                )->execute([':uid' => $docId]);
                $creados[] = 'Docente (EMP-1042 / Docente2026*)';
            }

            $alumnoId = $this->obtenerIdPorCorreo('madai@gmail.com');
            if ($alumnoId === null) {
                $alumnoId = $this->insertarBase('alumno', 'Madai', 'Bello Regino', 'madai@gmail.com', 'Martinie2026*');
                $this->db->prepare(
                    "INSERT INTO perfiles_alumno (usuario_id, matricula, curp, carrera_id, semestre, grado, grupo_codigo, nivel_id, xp_total, racha_entregas_tiempo)
                     VALUES (:uid, '22750121', 'BERM070505HSRGR90', :car, 4, 2, '401', :niv, 1250, 3)"
                )->execute([
                    ':uid' => $alumnoId,
                    ':car' => $carreraProgId > 0 ? $carreraProgId : 2,
                    ':niv' => $nivel4Id > 0 ? $nivel4Id : ($nivel1Id > 0 ? $nivel1Id : 1),
                ]);
                $creados[] = 'Alumno (22750121 / Martinie2026*)';
            }

            if (!$this->existeCorreo('rbello@gmail.com')) {
                $tutorId = $this->insertarBase('tutor', 'Sr. Roberto', 'Bello', 'rbello@gmail.com', 'Tutor2026*');
                $this->db->prepare(
                    "INSERT INTO perfiles_tutor (usuario_id, folio_familiar, telefono)
                     VALUES (:uid, 'FAM-8492', '633 123 4567')"
                )->execute([':uid' => $tutorId]);

                $this->db->prepare(
                    "INSERT IGNORE INTO tutor_alumno (tutor_id, alumno_id, parentesco, activo)
                     VALUES (:tid, :aid, 'Padre', 1)"
                )->execute([':tid' => $tutorId, ':aid' => $alumnoId]);

                $creados[] = 'Tutor (FAM-8492 o CURP BERM070505HSRGR90 / Tutor2026*)';
            }

            $this->db->commit();

            if (empty($creados)) {
                $this->index('Los usuarios base de prueba ya existian en la base de datos.');
            } else {
                $this->index('Usuarios creados: ' . implode(' | ', $creados));
            }
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->index(null, 'Error al generar datos de prueba: ' . $e->getMessage());
        }
    }

    private function obtenerRolId(string $rolClave): ?int
    {
        $stmt = $this->db->prepare("SELECT id FROM roles WHERE clave = :clave LIMIT 1");
        $stmt->execute([':clave' => $rolClave]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    private function existeCorreo(string $correo): bool
    {
        return $this->obtenerIdPorCorreo($correo) !== null;
    }

    private function obtenerIdPorCorreo(string $correo): ?int
    {
        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE LOWER(correo) = LOWER(:c) LIMIT 1");
        $stmt->execute([':c' => $correo]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    private function insertarBase(string $rolClave, string $nombre, string $apellidos, string $correo, string $password): int
    {
        $rolId = $this->obtenerRolId($rolClave);
        if ($rolId === null) {
            throw new \RuntimeException("Rol {$rolClave} no encontrado.");
        }

        $stmt = $this->db->prepare(
            "INSERT INTO usuarios (rol_id, nombre, apellidos, correo, password_hash, debe_cambiar_password, activo)
             VALUES (:rol_id, :nombre, :apellidos, :correo, :hash, 0, 1)"
        );
        $stmt->execute([
            ':rol_id'    => $rolId,
            ':nombre'    => $nombre,
            ':apellidos' => $apellidos,
            ':correo'    => $correo,
            ':hash'      => Security::hashPassword($password),
        ]);

        return (int)$this->db->lastInsertId();
    }
}