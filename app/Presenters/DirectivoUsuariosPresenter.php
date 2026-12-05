<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\View;
use App\Models\DirectivoModel;
use App\Models\DirectivoUsuariosModel;
use PDOException;
use Throwable;

class DirectivoUsuariosPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoUsuariosModel $usuariosModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->usuariosModel  = new DirectivoUsuariosModel();
    }

    public function index(): void
    {
        $tipo = (string)($_GET['tipo'] ?? 'alumno');
        if (!in_array($tipo, ['alumno', 'tutor', 'docente'], true)) {
            $tipo = 'alumno';
        }

        $base     = $this->datosBaseLayout('usuarios_' . $tipo, 'Alta de Usuarios - Colegio Martinie', 'GESTIÓN DE USUARIOS');
        $carreras = $this->usuariosModel->obtenerCarrerasActivas();
        $datos    = $this->usuariosModel->obtenerUsuariosRegistrados();

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/alta_usuarios', array_merge($base, [
            'tipoActivo' => $tipo,
            'carreras'   => $carreras,
            'alumnos'    => $datos['alumnos'],
            'docentes'   => $datos['docentes'],
            'tutores'    => $datos['tutores'],
            'flashExito' => $flashExito,
            'flashError' => $flashError,
        ]), 'directivo');
    }

    public function crear(): void
    {
        $tipo = (string)($_POST['tipo_usuario'] ?? 'alumno');
        if (!in_array($tipo, ['alumno', 'tutor', 'docente'], true)) {
            $tipo = 'alumno';
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConMensaje($tipo, null, 'La sesión del formulario expiró. Intenta nuevamente.');
        }

        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $ip      = Security::clientIp();

        try {
            if ($tipo === 'alumno') {
                $nombre    = trim((string)($_POST['nombre'] ?? ''));
                $apellidos = trim((string)($_POST['apellidos'] ?? ''));
                $matricula = trim((string)($_POST['matricula'] ?? ''));
                $curp      = strtoupper(trim((string)($_POST['curp'] ?? '')));
                $carreraId = (int)($_POST['carrera_id'] ?? 0);
                $semestre  = max(1, min(6, (int)($_POST['semestre'] ?? 4)));
                $grado     = (int)ceil($semestre / 2);
                $grupo     = trim((string)($_POST['grupo_codigo'] ?? ''));
                $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
                $password  = (string)($_POST['password'] ?? '');
                $tutorRef  = trim((string)($_POST['tutor_ref'] ?? ''));

                if ($nombre === '' || $apellidos === '' || $matricula === '' || strlen($curp) !== 18 || $carreraId <= 0 || !preg_match('/^\d{3}$/', $grupo) || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                    $this->redirigirConMensaje('alumno', null, 'Completa todos los campos obligatorios: CURP de 18 caracteres, grupo de 3 dígitos, correo válido y contraseña de al menos 6 caracteres.');
                }

                $this->usuariosModel->crearAlumno([
                    'nombre'       => $nombre,
                    'apellidos'    => $apellidos,
                    'matricula'    => $matricula,
                    'curp'         => $curp,
                    'carrera_id'   => $carreraId,
                    'semestre'     => $semestre,
                    'grado'        => $grado,
                    'grupo_codigo' => $grupo,
                    'correo'       => $correo,
                    'password'     => $password,
                    'tutor_ref'    => $tutorRef,
                ], $actorId, $ip);

                $this->redirigirConMensaje('alumno', "Alumno {$nombre} {$apellidos} registrado correctamente.");
            }

            if ($tipo === 'tutor') {
                $nombre   = trim((string)($_POST['nombre_completo'] ?? ''));
                $telefono = trim((string)($_POST['telefono'] ?? ''));
                $folio    = strtoupper(trim((string)($_POST['folio_familiar'] ?? '')));
                $correo   = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
                $password = (string)($_POST['password'] ?? '');
                $hijosRaw = $_POST['hijos_ids'] ?? [];
                $hijosIds = array_values(array_unique(array_filter(array_map('intval', is_array($hijosRaw) ? $hijosRaw : []), fn($id) => $id > 0)));

                if ($nombre === '' || $telefono === '' || $folio === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || empty($hijosIds)) {
                    $this->redirigirConMensaje('tutor', null, 'Completa todos los datos del tutor y vincula al menos un estudiante.');
                }

                $this->usuariosModel->crearTutor([
                    'nombre_completo' => $nombre,
                    'telefono'        => $telefono,
                    'folio_familiar'  => $folio,
                    'correo'          => $correo,
                    'password'        => $password,
                    'hijos_ids'       => $hijosIds,
                    'parentesco' => trim((string)($_POST['parentesco'] ?? 'Padre/Tutor')) ?: 'Padre/Tutor',
                ], $actorId, $ip);

                $this->redirigirConMensaje('tutor', "Tutor {$nombre} ({$folio}) registrado y vinculado correctamente.");
            }

            if ($tipo === 'docente') {
                $titulo    = (string)($_POST['titulo_academico'] ?? 'Lic.');
                $nombre    = trim((string)($_POST['nombre'] ?? ''));
                $apellidos = trim((string)($_POST['apellidos'] ?? ''));
                $clave     = strtoupper(trim((string)($_POST['clave_empleado'] ?? '')));
                $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
                $password  = (string)($_POST['password'] ?? '');

                $titulosValidos = ['Dra.', 'Dr.', 'Mtra.', 'Mtro.', 'Ing.', 'Lic.'];
                if (!in_array($titulo, $titulosValidos, true)) {
                    $titulo = 'Lic.';
                }

                if ($nombre === '' || $apellidos === '' || $clave === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                    $this->redirigirConMensaje('docente', null, 'Completa los datos obligatorios del docente y verifica el correo.');
                }

                $this->usuariosModel->crearDocente([
                    'titulo_academico' => $titulo,
                    'nombre'           => $nombre,
                    'apellidos'        => $apellidos,
                    'clave_empleado'   => $clave,
                    'correo'           => $correo,
                    'password'         => $password,
                ], $actorId, $ip);

                $this->redirigirConMensaje('docente', "Docente {$titulo} {$nombre} {$apellidos} registrado correctamente.");
            }
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigirConMensaje($tipo, null, 'Ya existe un usuario con ese correo, matrícula, CURP, clave o folio familiar.');
            }
            $this->redirigirConMensaje($tipo, null, 'Error al guardar el registro en base de datos.');
        } catch (Throwable $e) {
            $this->redirigirConMensaje($tipo, null, $e->getMessage());
        }
    }

    public function editar(): void
    {
        $tipo = (string)($_POST['rol_tipo'] ?? 'alumno');
        if (!in_array($tipo, ['alumno', 'tutor', 'docente'], true)) {
            $tipo = 'alumno';
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConMensaje($tipo, null, 'La sesión del formulario expiró.');
        }

        $usuarioId = (int)($_POST['usuario_id'] ?? 0);
        $nombre    = trim((string)($_POST['nombre_completo'] ?? ''));
        $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));

        $nuevaPassword = trim((string)($_POST['nueva_password'] ?? ''));
        if ($nuevaPassword !== '' && strlen($nuevaPassword) < 6) {
            $this->redirigirConMensaje($tipo, null, 'La nueva contraseña temporal debe tener al menos 6 caracteres (o déjala vacía para no cambiarla).');
        }

        if ($usuarioId <= 0 || $nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->redirigirConMensaje($tipo, null, 'Verifica el nombre y correo electrónico del usuario.');
        }

        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $ip      = Security::clientIp();

        try {
            $payload = [
                'nombre_completo' => $nombre,
                'correo'          => $correo,
                'nueva_password' => $nuevaPassword,
            ];

            if ($tipo === 'alumno') {
                $carreraId = (int)($_POST['carrera_id'] ?? 0);
                $semestre  = max(1, min(6, (int)($_POST['semestre'] ?? 4)));
                $grupo     = trim((string)($_POST['grupo_codigo'] ?? ''));
                $curp      = strtoupper(trim((string)($_POST['curp'] ?? '')));

                if ($carreraId <= 0 || !preg_match('/^\d{3}$/', $grupo) || strlen($curp) !== 18) {
                    $this->redirigirConMensaje('alumno', null, 'CURP (18 caracteres), carrera y grupo (3 dígitos) son obligatorios.');
                }

                $payload['carrera_id']   = $carreraId;
                $payload['semestre']     = $semestre;
                $payload['grado']        = (int)ceil($semestre / 2);
                $payload['grupo_codigo'] = $grupo;
                $payload['curp']         = $curp;
                $payload['tutor_ref']    = trim((string)($_POST['tutor_ref'] ?? ''));
                
            } elseif ($tipo === 'tutor') {
                $telefono = trim((string)($_POST['telefono'] ?? ''));
                $hijosRaw = $_POST['hijos_ids'] ?? [];
                $hijosIds = array_values(array_unique(array_filter(array_map('intval', is_array($hijosRaw) ? $hijosRaw : []), fn($id) => $id > 0)));

                if ($telefono === '' || empty($hijosIds)) {
                    $this->redirigirConMensaje('tutor', null, 'El tutor debe conservar su teléfono y al menos un estudiante vinculado.');
                }

                $payload['telefono']  = $telefono;
                $payload['hijos_ids'] = $hijosIds;
                $payload['parentesco'] = trim((string)($_POST['parentesco'] ?? 'Padre/Tutor')) ?: 'Padre/Tutor';
                
            }

            $this->usuariosModel->editarUsuario($usuarioId, $tipo, $payload, $actorId, $ip);
            $msgExito = $nuevaPassword !== ''
            ? 'Información y contraseña temporal del usuario actualizadas correctamente.'
            : 'Información del usuario actualizada correctamente.';
            $this->redirigirConMensaje($tipo, $msgExito);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigirConMensaje($tipo, null, 'El correo o CURP ingresado ya pertenece a otro usuario.');
            }
            $this->redirigirConMensaje($tipo, null, 'No se pudieron guardar los cambios.');
        } catch (Throwable $e) {
            $this->redirigirConMensaje($tipo, null, $e->getMessage());
        }
    }

    public function cambiarEstado(): void
    {
        $tipo = (string)($_POST['tipo_actual'] ?? 'alumno');
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConMensaje($tipo, null, 'Token de seguridad inválido.');
        }

        $usuarioId = (int)($_POST['usuario_id'] ?? 0);
        $actorId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $ip        = Security::clientIp();

        try {
            $nuevo = $this->usuariosModel->alternarEstadoUsuario($usuarioId, $actorId, $ip);
            $msg = $nuevo === 0 ? 'Usuario desactivado (baja lógica aplicada).' : 'Usuario reactivado correctamente.';
            $this->redirigirConMensaje($tipo, $msg);
        } catch (Throwable $e) {
            $this->redirigirConMensaje($tipo, null, $e->getMessage());
        }
    }

    public function bajaMasiva(): void
    {
        $tipo = (string)($_POST['tipo_actual'] ?? 'alumno');
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConMensaje($tipo, null, 'Token de seguridad inválido.');
        }

        $ids     = $_POST['usuario_ids'] ?? [];
        $actorId = (int)($_SESSION['usuario']['id'] ?? 0);
        $ip      = Security::clientIp();

        try {
            $total = $this->usuariosModel->bajaMasivaUsuarios(is_array($ids) ? $ids : [], $actorId, $ip);
            $this->redirigirConMensaje($tipo, "Se aplicó baja lógica a {$total} usuario(s).");
        } catch (Throwable $e) {
            $this->redirigirConMensaje($tipo, null, 'No se pudo completar la baja masiva.');
        }
    }

    public function importar(): void
    {
        $tipo = (string)($_POST['tipo_importacion'] ?? 'alumno');
        if (!in_array($tipo, ['alumno', 'tutor'], true)) {
            $tipo = 'alumno';
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigirConMensaje($tipo, null, 'Token de seguridad inválido.');
        }

        if (empty($_FILES['archivo_csv']['tmp_name']) || (int)$_FILES['archivo_csv']['error'] !== UPLOAD_ERR_OK) {
            $this->redirigirConMensaje($tipo, null, 'Selecciona un archivo CSV válido para importar.');
        }

        if ((int)$_FILES['archivo_csv']['size'] > 2 * 1024 * 1024) {
            $this->redirigirConMensaje($tipo, null, 'El archivo supera el límite máximo de 2 MB.');
        }

        $ext = strtolower(pathinfo((string)$_FILES['archivo_csv']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            $this->redirigirConMensaje($tipo, null, 'Guarda tu hoja de Excel como CSV (UTF-8 delimitado por comas) antes de subirla.');
        }

        $handle = fopen($_FILES['archivo_csv']['tmp_name'], 'r');
        if ($handle === false) {
            $this->redirigirConMensaje($tipo, null, 'No fue posible leer el archivo cargado.');
        }

        $actorId    = (int)($_SESSION['usuario']['id'] ?? 0);
        $ip         = Security::clientIp();
        $importados = 0;
        $omitidos   = 0;
        $linea      = 0;

        while (($cols = fgetcsv($handle, 0, ',')) !== false) {
            $linea++;
            if ($linea === 1) {
                continue; 
            }
            $cols = array_map(fn($c) => trim((string)preg_replace('/^\xEF\xBB\xBF/', '', (string)$c)), $cols);
            if (empty(array_filter($cols, fn($v) => $v !== ''))) {
                continue;
            }

            try {
                if ($tipo === 'alumno' && count($cols) >= 8) {
                    $carreraId = $this->usuariosModel->buscarCarreraIdPorNombreOClave($cols[4]);
                    $semestre  = max(1, min(6, (int)$cols[5]));
                    $curp      = strtoupper($cols[3]);

                    if ($carreraId === null || strlen($curp) !== 18 || !preg_match('/^\d{3}$/', $cols[6]) || !filter_var($cols[7], FILTER_VALIDATE_EMAIL)) {
                        $omitidos++;
                        continue;
                    }

                    $this->usuariosModel->crearAlumno([
                        'nombre'       => $cols[0],
                        'apellidos'    => $cols[1],
                        'matricula'    => $cols[2],
                        'curp'         => $curp,
                        'carrera_id'   => $carreraId,
                        'semestre'     => $semestre,
                        'grado'        => (int)ceil($semestre / 2),
                        'grupo_codigo' => $cols[6],
                        'correo'       => mb_strtolower($cols[7]),
                        'password'     => !empty($cols[8]) ? $cols[8] : 'Martinie2026*',
                        'tutor_ref'    => '',
                    ], $actorId, $ip);
                    $importados++;
                } elseif ($tipo === 'tutor' && count($cols) >= 5) {
                    $matriculas = array_filter(array_map('trim', explode('|', $cols[4])));
                    $hijosIds   = [];
                    foreach ($matriculas as $mat) {
                        $aid = $this->usuariosModel->buscarAlumnoIdPorMatricula($mat);
                        if ($aid !== null) {
                            $hijosIds[] = $aid;
                        }
                    }

                    if (empty($hijosIds) || !filter_var($cols[3], FILTER_VALIDATE_EMAIL)) {
                        $omitidos++;
                        continue;
                    }

                    $this->usuariosModel->crearTutor([
                        'nombre_completo' => $cols[0],
                        'telefono'        => $cols[1],
                        'folio_familiar'  => strtoupper($cols[2]),
                        'correo'          => mb_strtolower($cols[3]),
                        'password'        => !empty($cols[5]) ? $cols[5] : 'Tutor2026*',
                        'hijos_ids'       => array_values(array_unique($hijosIds)),
                    ], $actorId, $ip);
                    $importados++;
                } else {
                    $omitidos++;
                }
            } catch (Throwable) {
                $omitidos++;
            }
        }
        fclose($handle);

        $this->redirigirConMensaje($tipo, "Importación finalizada: {$importados} registro(s) creados, {$omitidos} fila(s) omitidas por duplicado o formato.");
    }

    public function descargarPlantilla(): void
    {
        $tipo = (string)($_GET['tipo'] ?? 'alumno');
        $nombreArchivo = $tipo === 'tutor' ? 'Plantilla_Tutores.csv' : 'Plantilla_Alumnos.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        if ($tipo === 'tutor') {
            fputcsv($out, ['nombre_completo', 'telefono', 'folio_familiar', 'correo', 'matriculas_alumnos_pipe', 'password_temporal']);
            fputcsv($out, ['Sr. Roberto Bello', '633 123 4567', 'FAM-8492', 'rbello@gmail.com', '22750121|2024088', 'Tutor2026*']);
        } else {
            fputcsv($out, ['nombre', 'apellidos', 'matricula', 'curp', 'carrera', 'semestre', 'grupo', 'correo', 'password_temporal']);
            fputcsv($out, ['Madai', 'Bello Regino', '22750121', 'BERM070505HSRGR90', 'Programacion', '4', '401', 'madai@gmail.com', 'Martinie2026*']);
        }

        fclose($out);
        exit;
    }

    public function exportar(): void
    {
        [$titulo, $hoja, $headers, $rows] = $this->prepararDatosExportacion();
        $tipo = (string)($_GET['tipo'] ?? 'alumno');
        ExcelReport::descargar($titulo, $hoja, $headers, $rows, "usuarios_{$tipo}_" . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$titulo, $subtitulo, $headers, $rows, $weights] = $this->prepararDatosExportacion();
        $tipo = (string)($_GET['tipo'] ?? 'alumno');
        PdfReport::generarTabla($titulo, $subtitulo, $headers, $rows, "usuarios_{$tipo}_" . date('Ymd') . '.pdf', $weights);
    }

    private function prepararDatosExportacion(): array
    {
        $tipo = (string)($_GET['tipo'] ?? 'alumno');
        if (!in_array($tipo, ['alumno', 'tutor', 'docente'], true)) {
            $tipo = 'alumno';
        }
        $datos = $this->usuariosModel->obtenerUsuariosRegistrados();
        $rows  = [];

        if ($tipo === 'alumno') {
            $headers = ['Matrícula', 'Nombre Completo', 'CURP', 'Correo', 'Carrera', 'Sem/Gpo', 'Tutor', 'Estado'];
            $weights = [10, 18, 15, 16, 13, 8, 13, 7];
            foreach ($datos['alumnos'] as $a) {
                $rows[] = [
                    $a['matricula'],
                    trim($a['nombre'] . ' ' . $a['apellidos']),
                    $a['curp'],
                    $a['correo'],
                    $a['carrera_nombre'],
                    $a['semestre'] . '° - ' . $a['grupo_codigo'],
                    $a['tutor_principal_nombre'],
                    (int)$a['activo'] === 1 ? 'Activo' : 'Baja',
                ];
            }
            return ['Padrón de Alumnos Registrados', 'Alumnos', $headers, $rows, $weights];
        }

        if ($tipo === 'tutor') {
            $headers = ['Folio', 'Nombre Completo', 'Teléfono', 'Correo', 'Alumnos Vinculados', 'Estado'];
            $weights = [11, 20, 13, 18, 30, 8];
            foreach ($datos['tutores'] as $t) {
                $hijos = implode(' | ', array_map(fn($h) => $h['label'], $t['hijos']));
                $rows[] = [
                    $t['folio_familiar'],
                    trim($t['nombre'] . ' ' . $t['apellidos']),
                    $t['telefono'],
                    $t['correo'],
                    $hijos ?: 'Sin vincular',
                    (int)$t['activo'] === 1 ? 'Activo' : 'Baja',
                ];
            }
            return ['Padrón de Tutores Familiares', 'Tutores', $headers, $rows, $weights];
        }

        $headers = ['Clave Empleado', 'Nombre Completo', 'Correo Electrónico', 'Estado'];
        $weights = [18, 36, 34, 12];
        foreach ($datos['docentes'] as $d) {
            $rows[] = [
                $d['clave_empleado'],
                trim($d['titulo_academico'] . ' ' . $d['nombre'] . ' ' . $d['apellidos']),
                $d['correo'],
                (int)$d['activo'] === 1 ? 'Activo' : 'Baja',
            ];
        }
        return ['Padrón de Personal Docente', 'Docentes', $headers, $rows, $weights];
    }

    private function sanitizarCeldaCsv(string $valor): string
    {
        if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $valor;
        }
        return $valor;
    }

    private function redirigirConMensaje(string $tipo, ?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) {
            $_SESSION['flash_exito'] = $exito;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: /directivo/usuarios?tipo=' . urlencode($tipo));
        exit;
    }

    private function datosBaseLayout(string $paginaActiva, string $tituloPagina, string $tituloTopbar): array
    {
        $alertasTopbarRaw = $this->directivoModel->obtenerAlertasTopbar(5);
        $alertasTopbar = [];
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        foreach ($alertasTopbarRaw as $a) {
            $ts = strtotime($a['creada_en']);
            $a['fecha_legible'] = $ts !== false
                ? sprintf('%02d de %s, %s', (int)date('d', $ts), $meses[(int)date('n', $ts)], date('h:i A', $ts))
                : $a['creada_en'];
            $alertasTopbar[] = $a;
        }

        return [
            'paginaActiva'         => $paginaActiva,
            'tituloPagina'         => $tituloPagina,
            'tituloTopbar'         => $tituloTopbar,
            'configColegio'        => $this->directivoModel->obtenerConfiguracionColegio(),
            'alertasTopbar'        => $alertasTopbar,
            'totalAlertasNoLeidas' => $this->directivoModel->contarAlertasNoLeidas(),
            'csrf_token'           => Security::csrfToken(),
        ];
    }
}