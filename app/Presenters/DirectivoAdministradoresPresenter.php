<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\ExcelReport;
use App\Core\PdfReport;
use App\Core\Security;
use App\Core\View;
use App\Models\DirectivoAdministradoresModel;
use App\Models\DirectivoModel;
use PDOException;
use Throwable;

class DirectivoAdministradoresPresenter
{
    private DirectivoModel $directivoModel;
    private DirectivoAdministradoresModel $adminModel;

    public function __construct()
    {
        $this->directivoModel = new DirectivoModel();
        $this->adminModel     = new DirectivoAdministradoresModel();
    }

    public function index(): void
    {
        $actorId      = (int)($_SESSION['usuario']['id'] ?? 0);
        $actorEsSuper = $this->adminModel->esSuperAdmin($actorId);
        $cuentas      = $this->adminModel->obtenerCuentasAdministrativas();
        $base         = $this->datosBaseLayout('administradores', 'Administradores y Coordinación - Colegio Martinie', 'ADMINISTRADORES Y COORDINACIÓN');

        $flashExito = $_SESSION['flash_exito'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

        View::render('directivo/administradores', array_merge($base, [
            'cuentas'      => $cuentas,
            'actorId'      => $actorId,
            'actorEsSuper' => $actorEsSuper,
            'flashExito'   => $flashExito,
            'flashError'   => $flashError,
        ]), 'directivo');
    }

    public function crear(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró. Intenta nuevamente.');
        }

        $actorId   = (int)($_SESSION['usuario']['id'] ?? 0);
        $rolClave  = trim((string)($_POST['rol_clave'] ?? 'coordinacion_academica'));
        $nombre    = trim((string)($_POST['nombre'] ?? ''));
        $apellidos = trim((string)($_POST['apellidos'] ?? ''));
        $username  = mb_strtolower(trim((string)($_POST['username'] ?? '')));
        $correo    = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
        $password  = (string)($_POST['password'] ?? '');

        if ($nombre === '' || $apellidos === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->redirigir(null, 'Completa nombre, apellidos y un correo electrónico válido.');
        }

        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $this->redirigir(null, 'El nombre de usuario debe tener entre 3 y 50 caracteres (solo letras, números, punto, guion o guion bajo).');
        }

        $errPwd = Security::validarFortalezaPassword($password);
        if ($errPwd !== null) {
            $this->redirigir(null, $errPwd);
        }

        try {
            $this->adminModel->crearCuentaAdministrativa([
                'rol_clave' => $rolClave,
                'nombre'    => $nombre,
                'apellidos' => $apellidos,
                'username'  => $username,
                'correo'    => $correo,
                'password'  => $password,
            ], $actorId, Security::clientIp());

            $etiqueta = $rolClave === 'directivo' ? 'Directivo / Administrador' : 'Coordinación Académica';
            $this->redirigir("Cuenta de {$etiqueta} ({$username}) creada correctamente.");
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigir(null, 'El correo electrónico o nombre de usuario ya está registrado en otra cuenta.');
            }
            Security::logError(__METHOD__, $e);
            $this->redirigir(null, 'No se pudo registrar la cuenta administrativa.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo registrar la cuenta administrativa.'));
        }
    }

    public function editar(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'La sesión del formulario expiró.');
        }

        $actorId       = (int)($_SESSION['usuario']['id'] ?? 0);
        $objetivoId    = (int)($_POST['usuario_id'] ?? 0);
        $rolClave      = trim((string)($_POST['rol_clave'] ?? 'coordinacion_academica'));
        $nombre        = trim((string)($_POST['nombre'] ?? ''));
        $apellidos     = trim((string)($_POST['apellidos'] ?? ''));
        $username      = mb_strtolower(trim((string)($_POST['username'] ?? '')));
        $correo        = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
        $nuevaPassword = trim((string)($_POST['nueva_password'] ?? ''));

        if ($objetivoId <= 0 || $nombre === '' || $apellidos === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->redirigir(null, 'Verifica el nombre, apellidos y correo electrónico de la cuenta.');
        }

        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $this->redirigir(null, 'El nombre de usuario debe tener entre 3 y 50 caracteres válidos.');
        }

        if ($nuevaPassword !== '') {
            $errPwd = Security::validarFortalezaPassword($nuevaPassword);
            if ($errPwd !== null) {
                $this->redirigir(null, $errPwd);
            }
        }

        try {
            $this->adminModel->editarCuentaAdministrativa($objetivoId, [
                'rol_clave'      => $rolClave,
                'nombre'         => $nombre,
                'apellidos'      => $apellidos,
                'username'       => $username,
                'correo'         => $correo,
                'nueva_password' => $nuevaPassword,
            ], $actorId, Security::clientIp());

            if ($objetivoId === $actorId) {
                $_SESSION['usuario']['nombre_completo'] = trim($nombre . ' ' . $apellidos);
                $_SESSION['usuario']['correo']          = $correo;
                $_SESSION['usuario']['identificador']   = $username;
            }

            $msg = $nuevaPassword !== ''
                ? 'Cuenta administrativa y contraseña temporal actualizadas correctamente.'
                : 'Cuenta administrativa actualizada correctamente.';
            $this->redirigir($msg);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $this->redirigir(null, 'El correo electrónico o nombre de usuario ya pertenece a otra cuenta.');
            }
            Security::logError(__METHOD__, $e);
            $this->redirigir(null, 'No se pudieron guardar los cambios de la cuenta.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudieron guardar los cambios de la cuenta.'));
        }
    }

    public function cambiarEstado(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir(null, 'Token de seguridad inválido.');
        }

        $actorId    = (int)($_SESSION['usuario']['id'] ?? 0);
        $objetivoId = (int)($_POST['usuario_id'] ?? 0);

        try {
            $nuevo = $this->adminModel->alternarEstadoCuenta($objetivoId, $actorId, Security::clientIp());
            $this->redirigir($nuevo === 0 ? 'Cuenta desactivada correctamente (baja lógica).' : 'Cuenta reactivada correctamente.');
        } catch (Throwable $e) {
            $this->redirigir(null, Security::mensajeSeguro($e, __METHOD__, 'No se pudo cambiar el estado de la cuenta.'));
        }
    }

    public function exportar(): void
    {
        [$headers, $rows] = $this->prepararExportacion();
        ExcelReport::descargar('Personal Directivo y Coordinación', 'Administradores', $headers, $rows, 'administradores_' . date('Ymd') . '.xlsx');
    }

    public function exportarPdf(): void
    {
        [$headers, $rows] = $this->prepararExportacion();
        PdfReport::generarTabla(
            'Personal Directivo y Coordinación',
            'Directorio de Cuentas Administrativas',
            $headers,
            $rows,
            'administradores_' . date('Ymd') . '.pdf',
            [14, 24, 24, 18, 12, 8]
        );
    }

    private function prepararExportacion(): array
    {
        $headers = ['Usuario', 'Nombre Completo', 'Correo Electrónico', 'Nivel de Acceso', 'Último Acceso', 'Estado'];
        $rows    = [];
        foreach ($this->adminModel->obtenerCuentasAdministrativas() as $c) {
            $nivel = (int)$c['es_super_admin'] === 1
                ? 'Super Administrador'
                : ($c['rol_clave'] === 'directivo' ? 'Directivo' : 'Coordinación Académica');
            $rows[] = [
                $c['username'] ?: '—',
                trim($c['nombre'] . ' ' . $c['apellidos']),
                $c['correo'],
                $nivel,
                !empty($c['ultimo_acceso']) ? substr((string)$c['ultimo_acceso'], 0, 16) : 'Sin acceso',
                (int)$c['activo'] === 1 ? 'Activo' : 'Baja',
            ];
        }
        return [$headers, $rows];
    }

    private function redirigir(?string $exito = null, ?string $error = null): never
    {
        if ($exito !== null) $_SESSION['flash_exito'] = $exito;
        if ($error !== null) $_SESSION['flash_error'] = $error;
        header('Location: /directivo/administradores');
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