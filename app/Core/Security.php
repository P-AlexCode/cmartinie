<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

class Security
{
    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443)
            || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = self::isHttps();

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $isHttps ? '1' : '0');
        ini_set('session.cookie_samesite', 'Lax');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('MARTINIE_ABP_SID');
        session_start();

        $ahora     = time();
        $idleLimit = 1800; 

        if (isset($_SESSION['last_activity']) && ($ahora - (int)$_SESSION['last_activity']) > $idleLimit) {
            self::destroySession();
            session_start();
        }

        $uaHash = hash('sha256', substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255));
        if (!empty($_SESSION['usuario'])) {
            if (isset($_SESSION['ua_hash']) && !hash_equals((string)$_SESSION['ua_hash'], $uaHash)) {
                self::destroySession();
                session_start();
            } else {
                $_SESSION['ua_hash'] = $uaHash;
            }
        }

        if (!isset($_SESSION['session_regenerated_at'])) {
            $_SESSION['session_regenerated_at'] = $ahora;
        } elseif (($ahora - (int)$_SESSION['session_regenerated_at']) > 900) {
            session_regenerate_id(true);
            $_SESSION['session_regenerated_at'] = $ahora;
        }

        $_SESSION['last_activity'] = $ahora;
    }

    public static function sendHeaders(): void
    {
        header_remove('X-Powered-By');
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('X-Permitted-Cross-Domain-Policies: none');

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        header(
            "Content-Security-Policy: " .
            "default-src 'self'; " .
            "base-uri 'self'; " .
            "form-action 'self'; " .
            "frame-ancestors 'none'; " .
            "object-src 'none'; " .
            "img-src 'self' data:; " .
            "font-src 'self' https://fonts.gstatic.com; " .
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
            "script-src 'self' 'unsafe-inline';"
        );
    }

    public static function sendNoCacheHeaders(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function rotateCsrfToken(): string
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function hashPassword(string $plain): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($plain, $algo);
    }

    public static function validarFortalezaPassword(string $password): ?string
    {
        if (strlen($password) < 8) {
            return 'La contraseña debe tener al menos 8 caracteres.';
        }
        if (strlen($password) > 128) {
            return 'La contraseña no puede exceder 128 caracteres.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return 'La contraseña debe combinar al menos una letra y un número.';
        }
        return null;
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function sanitizarNombreDescarga(string $nombre, string $fallback = 'archivo'): string
    {
        $limpio = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($nombre));
        $limpio = ltrim((string)$limpio, '.');
        return $limpio !== '' ? $limpio : $fallback;
    }

    public static function guardarImagenSegura(array $file, string $prefijo, int $maxMb = 2): string
    {
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir la imagen.');
        }

        if ((int)($file['size'] ?? 0) <= 0 || (int)($file['size'] ?? 0) > $maxMb * 1024 * 1024) {
            throw new RuntimeException("La imagen no debe exceder {$maxMb} MB.");
        }

        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Archivo de imagen no válido.');
        }

        $extPermitidas = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];

        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!isset($extPermitidas[$ext])) {
            throw new RuntimeException('Formato de imagen no permitido. Usa PNG, JPG o WEBP.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($tmp);
        if ($mime !== $extPermitidas[$ext]) {
            throw new RuntimeException('El contenido del archivo no coincide con su extensión de imagen.');
        }

        $info = @getimagesize($tmp);
        if ($info === false || $info[0] <= 0 || $info[1] <= 0 || $info[0] > 6000 || $info[1] > 6000) {
            throw new RuntimeException('Dimensiones de imagen no válidas (máximo 6000x6000 px).');
        }

        $dirUploads = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($dirUploads) && !mkdir($dirUploads, 0755, true) && !is_dir($dirUploads)) {
            throw new RuntimeException('No se pudo preparar la carpeta de archivos del servidor.');
        }

        $extFinal    = $ext === 'jpeg' ? 'jpg' : $ext;
        $prefLimpio  = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefijo) ?: 'img';
        $nombreFinal = $prefLimpio . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $extFinal;
        $destino     = $dirUploads . DIRECTORY_SEPARATOR . $nombreFinal;

        $reencoded = false;
        if (function_exists('imagecreatetruecolor')) {
            $img = match ($info[2]) {
                IMAGETYPE_PNG  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($tmp) : false,
                IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($tmp) : false,
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
                default        => false,
            };

            if ($img !== false) {
                $w = imagesx($img);
                $h = imagesy($img);
                $lienzo = imagecreatetruecolor($w, $h);
                if ($lienzo !== false) {
                    if ($extFinal === 'png' || $extFinal === 'webp') {
                        imagealphablending($lienzo, false);
                        imagesavealpha($lienzo, true);
                        $transp = imagecolorallocatealpha($lienzo, 0, 0, 0, 127);
                        imagefilledrectangle($lienzo, 0, 0, $w, $h, $transp);
                    } else {
                        $blanco = imagecolorallocate($lienzo, 255, 255, 255);
                        imagefilledrectangle($lienzo, 0, 0, $w, $h, $blanco);
                    }
                    imagecopy($lienzo, $img, 0, 0, 0, 0, $w, $h);

                    $reencoded = match ($extFinal) {
                        'png'  => function_exists('imagepng') && imagepng($lienzo, $destino, 6),
                        'webp' => function_exists('imagewebp') && imagewebp($lienzo, $destino, 85),
                        default => function_exists('imagejpeg') && imagejpeg($lienzo, $destino, 88),
                    };
                    imagedestroy($lienzo);
                }
                imagedestroy($img);
            }
        }

        if (!$reencoded && !move_uploaded_file($tmp, $destino)) {
            throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
        }

        @chmod($destino, 0644);
        return '/assets/uploads/' . $nombreFinal;
    }

    public static function logError(string $contexto, Throwable $e): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $linea = sprintf(
            "[%s] [%s] [IP:%s] %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            $contexto,
            self::clientIp(),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        @file_put_contents($logDir . '/app.log', $linea, FILE_APPEND | LOCK_EX);
    }

    public static function mensajeSeguro(
        Throwable $e,
        string $contexto,
        string $fallback = 'Ocurrió un error interno al procesar la solicitud. Intenta nuevamente.'
    ): string {
        if ($e instanceof RuntimeException && !($e instanceof \PDOException)) {
            return $e->getMessage();
        }
        self::logError($contexto, $e);
        return $fallback;
    }

    public static function clientIp(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?: '',
                    'secure'   => (bool)$params['secure'],
                    'httponly' => (bool)$params['httponly'],
                    'samesite' => 'Lax',
                ]
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}