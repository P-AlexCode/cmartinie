<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\Mailer;
use App\Core\Theme;
use App\Core\View;
use App\Models\AuthModel;
use Throwable;

class AuthPresenter
{
    private AuthModel $authModel;
    private const ROLES_PERMITIDOS = ['alumno', 'docente', 'directivo', 'tutor'];

    public function __construct()
    {
        $this->authModel = new AuthModel();
    }

    public function mostrarLogin(?string $error = null, string $rolActivo = 'alumno', string $identificadorPrevio = ''): void
    {
        if (!empty($_SESSION['usuario'])) {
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

        $usuario = $this->authModel->buscarParaLogin($rolTab, $identificador);

        if (!$usuario || (int)$usuario['activo'] !== 1 || !password_verify($password, $usuario['password_hash'])) {
            $this->authModel->registrarIntento($rolTab, $identificador, $ip, false);
            $this->mostrarLogin('Credenciales inválidas o cuenta inactiva.', $rolTab, $identificador);
            return;
        }

        $this->authModel->registrarIntento($rolTab, $identificador, $ip, true);
        $this->authModel->registrarAccesoExitoso((int)$usuario['id'], $ip);

        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'              => (int)$usuario['id'],
            'nombre_completo' => trim(($usuario['titulo_academico'] ?? '') . ' ' . $usuario['nombre'] . ' ' . $usuario['apellidos']),
            'correo'          => $usuario['correo'],
            'foto_url'        => $usuario['foto_url'],
            'rol_clave'       => $usuario['rol_clave'],
            'rol_nombre'      => $usuario['rol_nombre'],
            'identificador'   => $usuario['identificador_visible'],
        ];

        if ($recordar) {
            $cookieVal = $this->authModel->crearTokenRecordar((int)$usuario['id']);
            $isHttps   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            setcookie('MARTINIE_REMEMBER', $cookieVal, [
                'expires'  => time() + (15 * 86400),
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $this->redirigirPorRol($usuario['rol_clave']);
    }

    public function mostrarRecuperar(?string $error = null, ?string $exito = null): void
    {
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
        } catch (Throwable) {
            $this->mostrarRecuperar('Ocurrió un error al procesar la solicitud de recuperación.');
        }
    }

    public function mostrarRestablecer(?string $error = null): void
    {
        $token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
        $datos = $this->authModel->validarTokenRecuperacion($token);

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

        if (strlen($nueva) < 8) {
            $this->mostrarRestablecer('La nueva contraseña debe tener al menos 8 caracteres.');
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
        } catch (Throwable) {
            $this->mostrarRestablecer('No se pudo actualizar la contraseña. Intenta nuevamente.');
        }
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            if (!empty($_SESSION['usuario']['id'])) {
                $this->authModel->revocarTokensUsuario((int)$_SESSION['usuario']['id']);
            }
            setcookie('MARTINIE_REMEMBER', '', time() - 3600, '/');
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
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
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