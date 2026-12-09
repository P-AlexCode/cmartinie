<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Mailer;
use App\Core\Security;
use App\Core\Theme;
use App\Core\View;
use App\Models\AuthModel;
use Throwable;

class AuthPresenter
{
    private AuthModel $authModel;
    private const ROLES_PERMITIDOS = ['alumno', 'docente', 'directivo', 'tutor'];
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    public function __construct()
    {
        $this->authModel = new AuthModel();
    }

    public static function intentarAutoLogin(): void
    {
        if (!empty($_SESSION['usuario']) || empty($_COOKIE['MARTINIE_REMEMBER'])) {
            return;
        }

        try {
            $model = new AuthModel();
            $res   = $model->consumirCookieRemember((string)$_COOKIE['MARTINIE_REMEMBER'], Security::clientIp());

            if ($res === null) {
                setcookie('MARTINIE_REMEMBER', '', time() - 3600, '/');
                return;
            }

            session_regenerate_id(true);
            $_SESSION['usuario']                = $res['usuario'];
            $_SESSION['ua_hash']                = hash('sha256', substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255));
            $_SESSION['session_regenerated_at'] = time();
            $_SESSION['last_user_check']        = time();
            Security::rotateCsrfToken();

            setcookie('MARTINIE_REMEMBER', $res['nueva_cookie'], [
                'expires'  => time() + (15 * 86400),
                'path'     => '/',
                'secure'   => Security::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } catch (Throwable $e) {
            Security::logError('AuthPresenter::intentarAutoLogin', $e);
        }
    }

    public function mostrarLogin(?string $error = null, string $rolActivo = 'alumno', string $identificadorPrevio = ''): void
    {
        Security::sendNoCacheHeaders();

        if (!empty($_SESSION['usuario'])) {
            if (!empty($_SESSION['usuario']['debe_cambiar_password'])) {
                header('Location: /cambiar-password-obligatorio');
                exit;
            }
            $this->redirigirPorRol($_SESSION['usuario']['rol_clave']);
        }

        if (!in_array($rolActivo, self::ROLES_PERMITIDOS, true)) {
            $rolActivo = 'alumno';
        }

        $exito = $_SESSION['auth_exito'] ?? null;
        unset($_SESSION['auth_exito']);

        View::render('auth/login', [
            'csrf_token'          => Security::csrfToken(),
            'error'               => $error,
            'exito'               => $exito,
            'rolActivo'           => $rolActivo,
            'identificadorPrevio' => $identificadorPrevio,
        ]);
    }

    public function procesarLogin(): void
    {
        $rolTab        = (string)($_POST['rol'] ?? 'alumno');
        $identificador = trim((string)($_POST['identificador'] ?? ''));
        $password      = (string)($_POST['password'] ?? '');
        $recordar      = isset($_POST['recordar']);
        $ip            = Security::clientIp();

        if (!in_array($rolTab, self::ROLES_PERMITIDOS, true)) {
            $this->mostrarLogin('Rol de acceso no válido.', 'alumno');
            return;
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->mostrarLogin('La sesión del formulario expiró. Recarga e intenta nuevamente.', $rolTab, $identificador);
            return;
        }

        if ($identificador === '' || $password === '') {
            $this->mostrarLogin('Completa tu identificador y contraseña para ingresar.', $rolTab, $identificador);
            return;
        }

        if ($this->authModel->estaBloqueado($identificador, $ip)) {
            $this->mostrarLogin('Demasiados intentos fallidos. Espera 15 minutos e intenta de nuevo.', $rolTab, $identificador);
            return;
        }

        $usuario   = $this->authModel->buscarParaLogin($rolTab, $identificador);
        $hashCheck = $usuario ? (string)$usuario['password_hash'] : self::DUMMY_HASH;
        $pwdValida = password_verify($password, $hashCheck);

        if (!$usuario || (int)$usuario['activo'] !== 1 || !$pwdValida) {
            $this->authModel->registrarIntento($rolTab, $identificador, $ip, false);
            $this->mostrarLogin('Credenciales inválidas o cuenta inactiva.', $rolTab, $identificador);
            return;
        }

        $this->authModel->registrarIntento($rolTab, $identificador, $ip, true);
        $this->authModel->registrarAccesoExitoso((int)$usuario['id'], $ip);

        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'                    => (int)$usuario['id'],
            'nombre_completo'       => trim(($usuario['titulo_academico'] ?? '') . ' ' . $usuario['nombre'] . ' ' . $usuario['apellidos']),
            'correo'                => $usuario['correo'],
            'foto_url'              => $usuario['foto_url'],
            'rol_clave'             => $usuario['rol_clave'],
            'rol_nombre'            => $usuario['rol_nombre'],
            'identificador'         => $usuario['identificador_visible'],
            'es_super_admin'        => (int)($usuario['es_super_admin'] ?? 0) === 1,
            'tema_oscuro'           => (int)($usuario['tema_oscuro'] ?? 0) === 1,
            'debe_cambiar_password' => (int)($usuario['debe_cambiar_password'] ?? 0) === 1,
        ];
        $_SESSION['ua_hash']                = hash('sha256', substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255));
        $_SESSION['session_regenerated_at'] = time();
        $_SESSION['last_user_check']        = time();
        Security::rotateCsrfToken();

        if ($recordar) {
            $cookieVal = $this->authModel->crearTokenRecordar((int)$usuario['id']);
            setcookie('MARTINIE_REMEMBER', $cookieVal, [
                'expires'  => time() + (15 * 86400),
                'path'     => '/',
                'secure'   => Security::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        if ($_SESSION['usuario']['debe_cambiar_password']) {
            header('Location: /cambiar-password-obligatorio');
            exit;
        }

        $this->redirigirPorRol($usuario['rol_clave']);
    }

    public function mostrarCambioObligatorio(?string $error = null): void
    {
        if (empty($_SESSION['usuario'])) {
            header('Location: /login');
            exit;
        }

        if (empty($_SESSION['usuario']['debe_cambiar_password'])) {
            $this->redirigirPorRol($_SESSION['usuario']['rol_clave']);
        }

        View::render('auth/cambiar_password', [
            'csrf_token'    => Security::csrfToken(),
            'nombreUsuario' => $_SESSION['usuario']['nombre_completo'] ?? 'Usuario',
            'error'         => $error,
        ]);
    }

    public function procesarCambioObligatorio(): void
    {
        if (empty($_SESSION['usuario'])) {
            header('Location: /login');
            exit;
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->mostrarCambioObligatorio('La sesión del formulario expiró. Intenta nuevamente.');
            return;
        }

        $nueva    = (string)($_POST['password_nueva'] ?? '');
        $confirma = (string)($_POST['password_confirma'] ?? '');

        $errorPwd = Security::validarFortalezaPassword($nueva);
        if ($errorPwd !== null) {
            $this->mostrarCambioObligatorio($errorPwd);
            return;
        }

        if ($nueva !== $confirma) {
            $this->mostrarCambioObligatorio('La nueva contraseña y su confirmación no coinciden.');
            return;
        }

        try {
            $uid = (int)$_SESSION['usuario']['id'];
            $this->authModel->actualizarPasswordObligatorio($uid, $nueva, Security::clientIp());
            $_SESSION['usuario']['debe_cambiar_password'] = false;
            session_regenerate_id(true);
            Security::rotateCsrfToken();
            $this->redirigirPorRol($_SESSION['usuario']['rol_clave']);
        } catch (Throwable $e) {
            Security::logError('AuthPresenter::procesarCambioObligatorio', $e);
            $this->mostrarCambioObligatorio('No se pudo actualizar tu contraseña. Intenta nuevamente.');
        }
    }

    public function guardarTemaOscuro(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        if (empty($_SESSION['usuario']['id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false]);
            exit;
        }

        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            http_response_code(403);
            echo json_encode(['ok' => false]);
            exit;
        }

        $oscuro = ((string)($_POST['tema_oscuro'] ?? '0')) === '1';

        try {
            $this->authModel->actualizarTemaOscuro((int)$_SESSION['usuario']['id'], $oscuro);
            $_SESSION['usuario']['tema_oscuro'] = $oscuro;
            echo json_encode(['ok' => true, 'tema_oscuro' => $oscuro ? 1 : 0]);
        } catch (Throwable $e) {
            Security::logError('AuthPresenter::guardarTemaOscuro', $e);
            http_response_code(500);
            echo json_encode(['ok' => false]);
        }
        exit;
    }

    public function mostrarRecuperar(?string $error = null, ?string $exito = null): void
    {
        Security::sendNoCacheHeaders();

        if (!empty($_SESSION['usuario'])) {
            $this->redirigirPorRol($_SESSION['usuario']['rol_clave']);
        }

        View::render('auth/recuperar', [
            'csrf_token' => Security::csrfToken(),
            'error'      => $error,
            'exito'      => $exito,
        ]);
    }

    public function enviarRecuperacion(): void
    {
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->mostrarRecuperar('La sesión del formulario expiró. Intenta nuevamente.');
            return;
        }

        $identificador = trim((string)($_POST['identificador'] ?? ''));
        if ($identificador === '') {
            $this->mostrarRecuperar('Ingresa tu correo electrónico o nombre de usuario de Directivo.');
            return;
        }

        $ip = Security::clientIp();
        $mensajeGenerico = 'Si el correo o usuario corresponde a una cuenta activa de Directivo, enviamos un enlace de recuperación (válido por 30 minutos). Revisa también tu carpeta de spam.';

        try {
            $directivo = $this->authModel->buscarDirectivoParaRecuperacion($identificador);

            if ($directivo !== null && !$this->authModel->excedioLimiteRecuperacion((int)$directivo['id'], $ip)) {
                $token   = $this->authModel->crearTokenRecuperacion((int)$directivo['id'], $ip);
                $enlace  = $this->construirUrlBase() . '/restablecer-password?token=' . urlencode($token);
                $enviado = $this->enviarCorreoRecuperacion(
                    (string)$directivo['correo'],
                    trim($directivo['nombre'] . ' ' . $directivo['apellidos']),
                    $enlace
                );

                if (!$enviado) {
                    $this->mostrarRecuperar('No fue posible enviar el correo desde el servidor. Verifica la configuración de correo del alojamiento.');
                    return;
                }
            }

            $this->mostrarRecuperar(null, $mensajeGenerico);
        } catch (Throwable $e) {
            Security::logError('AuthPresenter::enviarRecuperacion', $e);
            $this->mostrarRecuperar('Ocurrió un error al procesar la solicitud de recuperación.');
        }
    }

    public function mostrarRestablecer(?string $error = null): void
    {
        Security::sendNoCacheHeaders();

        $token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
        $datos = null;

        try {
            $datos = $this->authModel->validarTokenRecuperacion($token);
        } catch (Throwable $e) {
            Security::logError('AuthPresenter::mostrarRestablecer', $e);
            $error = $error ?? 'No se pudo verificar el enlace de recuperación. Solicita uno nuevo.';
        }

        View::render('auth/restablecer', [
            'csrf_token'   => Security::csrfToken(),
            'token'        => $token,
            'tokenValido'  => $datos !== null,
            'nombreCuenta' => $datos ? trim($datos['nombre'] . ' ' . $datos['apellidos']) : '',
            'error'        => $error,
        ]);
    }

    public function procesarRestablecer(): void
    {
        $token = trim((string)($_POST['token'] ?? ''));

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->mostrarRestablecer('La sesión del formulario expiró. Intenta nuevamente.');
            return;
        }

        $datos = $this->authModel->validarTokenRecuperacion($token);
        if ($datos === null) {
            $this->mostrarRestablecer('El enlace de recuperación es inválido o ya expiró. Solicita uno nuevo.');
            return;
        }

        $nueva    = (string)($_POST['password_nueva'] ?? '');
        $confirma = (string)($_POST['password_confirma'] ?? '');

        $errorPwd = Security::validarFortalezaPassword($nueva);
        if ($errorPwd !== null) {
            $this->mostrarRestablecer($errorPwd);
            return;
        }

        if ($nueva !== $confirma) {
            $this->mostrarRestablecer('La nueva contraseña y su confirmación no coinciden.');
            return;
        }

        try {
            $this->authModel->completarRestablecimiento(
                (int)$datos['reset_id'],
                (int)$datos['usuario_id'],
                $nueva,
                Security::clientIp()
            );

            $_SESSION['auth_exito'] = 'Contraseña actualizada correctamente. Ya puedes iniciar sesión como Directivo.';
            header('Location: /login');
            exit;
        } catch (Throwable $e) {
            Security::logError('AuthPresenter::procesarRestablecer', $e);
            $this->mostrarRestablecer('No se pudo actualizar la contraseña. Intenta nuevamente.');
        }
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            if (!empty($_SESSION['usuario']['id'])) {
                $this->authModel->revocarTokensUsuario((int)$_SESSION['usuario']['id']);
            }
            setcookie('MARTINIE_REMEMBER', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'secure'   => Security::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            Security::destroySession();
        }
        header('Location: /login');
        exit;
    }

    private function construirUrlBase(): string
    {
        $envUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        if ($envUrl !== '') {
            return $envUrl;
        }
        $scheme = Security::isHttps() ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host;
    }

    private function enviarCorreoRecuperacion(string $correoDestino, string $nombreDestino, string $enlace): bool
    {
        $config     = Theme::obtenerConfig();
        $nombreInst = (string)($config['nombre_institucion'] ?? 'Colegio Martinie');
        $asunto     = "Recuperación de acceso - {$nombreInst}";

        $cuerpoTexto = "Hola {$nombreDestino},\n\n"
            . "Recibimos una solicitud para restablecer la contraseña de tu cuenta administrativa de Directivo en {$nombreInst}.\n\n"
            . "Abre el siguiente enlace (válido por 30 minutos y de un solo uso):\n"
            . "{$enlace}\n\n"
            . "Si no solicitaste este cambio, puedes ignorar este correo.";

        $cuerpoHtml = "<!DOCTYPE html><html lang=\"es\"><body style=\"font-family:Arial,sans-serif;background:#F8FAFC;padding:24px;color:#1E293B;\">"
            . "<div style=\"max-width:520px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:16px;padding:28px;\">"
            . "<h2 style=\"margin:0 0 12px;color:#0284C7;\">" . htmlspecialchars($nombreInst, ENT_QUOTES, 'UTF-8') . "</h2>"
            . "<p>Hola <strong>" . htmlspecialchars($nombreDestino, ENT_QUOTES, 'UTF-8') . "</strong>,</p>"
            . "<p>Recibimos una solicitud para restablecer la contraseña de tu cuenta administrativa de Directivo.</p>"
            . "<p style=\"margin:24px 0;\"><a href=\"" . htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8') . "\" "
            . "style=\"display:inline-block;padding:12px 22px;background:#0284C7;color:#FFFFFF;text-decoration:none;border-radius:10px;font-weight:bold;\">"
            . "Restablecer contraseña</a></p>"
            . "<p style=\"font-size:13px;color:#64748B;\">Este enlace es de un solo uso y expirará en 30 minutos. Si no solicitaste este cambio, ignora este mensaje.</p>"
            . "<p style=\"font-size:12px;color:#94A3B8;word-break:break-all;\">Enlace directo: " . htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8') . "</p>"
            . "</div></body></html>";

        return Mailer::enviar($correoDestino, $nombreDestino, $asunto, $cuerpoHtml, $cuerpoTexto);
    }

    private function redirigirPorRol(string $rolClave): void
    {
        $rutas = [
            'directivo'              => '/directivo/dashboard',
            'coordinacion_academica' => '/directivo/dashboard',
            'docente'                => '/docente/dashboard',
            'alumno'                 => '/alumno/dashboard',
            'tutor'                  => '/tutor/dashboard',
        ];
        header('Location: ' . ($rutas[$rolClave] ?? '/login'));
        exit;
    }
}