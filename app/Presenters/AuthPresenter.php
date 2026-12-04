<?php
declare(strict_types=1);

namespace App\Presenters;

use App\Core\Security;
use App\Core\View;
use App\Models\AuthModel;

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

        View::render('auth/login', [
            'csrf_token'          => Security::csrfToken(),
            'error'               => $error,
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
            $this->mostrarLogin('Rol de acceso no valido.', 'alumno');
            return;
        }

        if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->mostrarLogin('La sesion del formulario expiro. Recarga e intenta nuevamente.', $rolTab, $identificador);
            return;
        }

        if ($identificador === '' || $password === '') {
            $this->mostrarLogin('Completa tu identificador y contrasena para ingresar.', $rolTab, $identificador);
            return;
        }

        if ($rolTab === 'directivo' && !filter_var($identificador, FILTER_VALIDATE_EMAIL)) {
            $this->mostrarLogin('Ingresa un correo electronico valido.', $rolTab, $identificador);
            return;
        }

        if ($this->authModel->estaBloqueado($identificador, $ip)) {
            $this->mostrarLogin('Demasiados intentos fallidos. Espera 15 minutos e intenta de nuevo.', $rolTab, $identificador);
            return;
        }

        $usuario = $this->authModel->buscarParaLogin($rolTab, $identificador);

        if (!$usuario || (int)$usuario['activo'] !== 1 || !password_verify($password, $usuario['password_hash'])) {
            $this->authModel->registrarIntento($rolTab, $identificador, $ip, false);
            $this->mostrarLogin('Credenciales invalidas o cuenta inactiva.', $rolTab, $identificador);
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