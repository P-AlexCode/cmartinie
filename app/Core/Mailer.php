<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class Mailer
{
    public static function enviar(
        string $paraCorreo,
        string $paraNombre,
        string $asunto,
        string $cuerpoHtml,
        string $cuerpoTexto = ''
    ): bool {
        $host       = trim((string)($_ENV['SMTP_HOST'] ?? ''));
        $port       = (int)($_ENV['SMTP_PORT'] ?? 587);
        $encryption = strtolower(trim((string)($_ENV['SMTP_ENCRYPTION'] ?? 'tls')));
        $user       = trim((string)($_ENV['SMTP_USER'] ?? ''));
        $pass       = (string)($_ENV['SMTP_PASS'] ?? '');
        $fromEmail  = trim((string)($_ENV['MAIL_FROM'] ?? $user));
        $fromName   = trim((string)($_ENV['MAIL_FROM_NAME'] ?? 'Colegio Martinie'));

        if ($host === '' || $user === '' || $pass === '' || $fromEmail === '') {
            error_log('Mailer: Faltan variables SMTP_HOST, SMTP_USER, SMTP_PASS o MAIL_FROM en .env');
            return false;
        }

        if ($cuerpoTexto === '') {
            $cuerpoTexto = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $cuerpoHtml)));
        }

        $endpoint = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context  = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client($endpoint, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) {
            error_log("Mailer: No se pudo conectar a {$endpoint} ({$errno}: {$errstr})");
            return false;
        }

        stream_set_timeout($socket, 15);

        try {
            self::esperarCodigo($socket, [220]);

            $heloDomain = self::obtenerDominioHelo($fromEmail);
            self::comando($socket, "EHLO {$heloDomain}", [250]);

            if ($encryption === 'tls') {
                self::comando($socket, 'STARTTLS', [220]);
                $crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!@stream_socket_enable_crypto($socket, true, $crypto)) {
                    throw new RuntimeException('No se pudo activar cifrado STARTTLS con el servidor SMTP.');
                }
                self::comando($socket, "EHLO {$heloDomain}", [250]);
            }

            self::comando($socket, 'AUTH LOGIN', [334]);
            self::comando($socket, base64_encode($user), [334]);
            self::comando($socket, base64_encode($pass), [235]);

            self::comando($socket, 'MAIL FROM:<' . self::limpiarCorreo($fromEmail) . '>', [250]);
            self::comando($socket, 'RCPT TO:<' . self::limpiarCorreo($paraCorreo) . '>', [250, 251]);
            self::comando($socket, 'DATA', [354]);

            $boundary   = 'bnd_' . bin2hex(random_bytes(12));
            $messageId  = '<' . bin2hex(random_bytes(16)) . '@' . $heloDomain . '>';
            $fromHeader = self::codificarHeader($fromName) . ' <' . self::limpiarCorreo($fromEmail) . '>';
            $toHeader   = $paraNombre !== ''
                ? self::codificarHeader($paraNombre) . ' <' . self::limpiarCorreo($paraCorreo) . '>'
                : self::limpiarCorreo($paraCorreo);

            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'Message-ID: ' . $messageId,
                'From: ' . $fromHeader,
                'Reply-To: ' . self::limpiarCorreo($fromEmail),
                'To: ' . $toHeader,
                'Subject: ' . self::codificarHeader($asunto),
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $payload  = implode("\r\n", $headers) . "\r\n\r\n";
            $payload .= "--{$boundary}\r\n";
            $payload .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $payload .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $payload .= chunk_split(base64_encode($cuerpoTexto)) . "\r\n";
            $payload .= "--{$boundary}\r\n";
            $payload .= "Content-Type: text/html; charset=UTF-8\r\n";
            $payload .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $payload .= chunk_split(base64_encode($cuerpoHtml)) . "\r\n";
            $payload .= "--{$boundary}--\r\n";

            fwrite($socket, $payload . ".\r\n");
            self::esperarCodigo($socket, [250]);

            @fwrite($socket, "QUIT\r\n");
            fclose($socket);
            return true;
        } catch (\Throwable $e) {
            error_log('Mailer error: ' . $e->getMessage());
            @fwrite($socket, "QUIT\r\n");
            fclose($socket);
            return false;
        }
    }

    /**
     * @param resource $socket
     * @param int[] $codigosValidos
     */
    private static function comando($socket, string $cmd, array $codigosValidos): void
    {
        fwrite($socket, $cmd . "\r\n");
        self::esperarCodigo($socket, $codigosValidos);
    }

    /**
     * @param resource $socket
     * @param int[] $codigosValidos
     */
    private static function esperarCodigo($socket, array $codigosValidos): string
    {
        $respuesta = '';
        while (($linea = fgets($socket, 515)) !== false) {
            $respuesta .= $linea;
            if (strlen($linea) >= 4 && $linea[3] === ' ') {
                break;
            }
        }

        $codigo = (int)substr($respuesta, 0, 3);
        if (!in_array($codigo, $codigosValidos, true)) {
            throw new RuntimeException("Respuesta SMTP inesperada ({$codigo}): " . trim($respuesta));
        }

        return $respuesta;
    }

    private static function codificarHeader(string $texto): string
    {
        $limpio = preg_replace('/[\r\n]+/', ' ', trim($texto)) ?? '';
        return '=?UTF-8?B?' . base64_encode($limpio) . '?=';
    }

    private static function limpiarCorreo(string $correo): string
    {
        return preg_replace('/[\r\n<>]+/', '', trim($correo)) ?? '';
    }

    private static function obtenerDominioHelo(string $correo): string
    {
        $partes  = explode('@', $correo);
        $dominio = strtolower(trim($partes[1] ?? 'localhost'));
        $limpio  = preg_replace('/[^a-z0-9.-]/', '', $dominio) ?? 'localhost';
        return $limpio !== '' ? $limpio : 'localhost';
    }
}