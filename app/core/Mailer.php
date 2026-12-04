<?php

namespace App\Core;

/**
 * Envío de correo SIN dependencias externas (no requiere Composer/PHPMailer).
 *
 * Tres modos, según MAIL_DRIVER:
 *   - "log"  (por defecto): NO envía nada; escribe el correo completo en
 *            storage/correos.log. Ideal para desarrollo/XAMPP sin SMTP.
 *   - "smtp": habla SMTP real (STARTTLS en 587, SSL en 465, o sin cifrado).
 *   - "brevo": API HTTPS de Brevo (plan gratis). Es la opción para Railway:
 *            sus planes Free/Trial/Hobby tienen el SMTP saliente bloqueado.
 *
 * Variables: MAIL_DRIVER, MAIL_FROM, MAIL_FROM_NAME (todos los modos);
 *            smtp:  MAIL_HOST, MAIL_PORT, MAIL_SECURE (tls|ssl|none), MAIL_USER, MAIL_PASS;
 *            brevo: BREVO_API_KEY (y MAIL_FROM debe ser un remitente verificado en Brevo).
 */
class Mailer
{
    public static function esModoLog(): bool
    {
        return !in_array(strtolower(Config::get('MAIL_DRIVER', 'log')), ['smtp', 'brevo'], true);
    }

    /** Envía un correo con versión HTML y texto plano. Devuelve true si se aceptó el envío. */
    public static function enviar(string $para, string $asunto, string $html, string $texto): bool
    {
        // $para viene validado con FILTER_VALIDATE_EMAIL; esto es defensa extra contra inyección de cabeceras.
        if (!filter_var($para, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $para)) {
            return false;
        }

        if (self::esModoLog()) {
            return self::escribirLog($para, $asunto, $texto);
        }

        try {
            return strtolower(Config::get('MAIL_DRIVER', 'log')) === 'brevo'
                ? self::enviarBrevo($para, $asunto, $html, $texto)
                : self::enviarSmtp($para, $asunto, $html, $texto);
        } catch (\Throwable $e) {
            error_log('Mailer SMTP: ' . $e->getMessage());
            return false;
        }
    }

    private static function escribirLog(string $para, string $asunto, string $texto): bool
    {
        $dir = __DIR__ . '/../../storage';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            error_log('Mailer: no se pudo crear storage/');
            return false;
        }
        $entrada = '[' . date('Y-m-d H:i:s') . "] Para: {$para}\nAsunto: {$asunto}\n{$texto}\n" . str_repeat('-', 60) . "\n";
        return @file_put_contents($dir . '/correos.log', $entrada, FILE_APPEND | LOCK_EX) !== false;
    }

    /** Envío por la API HTTPS de Brevo (no usa puertos SMTP, funciona en cualquier plan de Railway). */
    private static function enviarBrevo(string $para, string $asunto, string $html, string $texto): bool
    {
        $clave  = Config::get('BREVO_API_KEY');
        $desde  = Config::get('MAIL_FROM');
        $nombre = Config::get('MAIL_FROM_NAME', 'Taller Mecánico');

        if (!$clave || !$desde || !filter_var($desde, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Configuración de Brevo incompleta (BREVO_API_KEY / MAIL_FROM).');
        }

        $cuerpo = json_encode([
            'sender'      => ['name' => $nombre, 'email' => $desde],
            'to'          => [['email' => $para]],
            'subject'     => $asunto,
            'htmlContent' => $html,
            'textContent' => $texto,
        ], JSON_UNESCAPED_UNICODE);

        $contexto = stream_context_create(['http' => [
            'method'        => 'POST',
            'timeout'       => 15,
            'ignore_errors' => true,   // para poder leer el cuerpo de un 4xx y registrarlo
            'header'        => "accept: application/json\r\ncontent-type: application/json\r\napi-key: {$clave}\r\n",
            'content'       => $cuerpo,
        ]]);

        $respuesta = @file_get_contents('https://api.brevo.com/v3/smtp/email', false, $contexto);
        $estado = 0;
        if (!empty($http_response_header[0]) && preg_match('#HTTP/\S+\s+(\d{3})#', $http_response_header[0], $m)) {
            $estado = (int) $m[1];
        }

        if ($estado < 200 || $estado >= 300) {
            throw new \RuntimeException("Brevo respondió HTTP {$estado}: " . substr((string) $respuesta, 0, 300));
        }
        return true;
    }

    private static function enviarSmtp(string $para, string $asunto, string $html, string $texto): bool
    {
        $host   = Config::get('MAIL_HOST');
        $puerto = (int) Config::get('MAIL_PORT', '587');
        $modo   = strtolower(Config::get('MAIL_SECURE', 'tls'));
        $user   = Config::get('MAIL_USER', '');
        $pass   = Config::get('MAIL_PASS', '');
        $desde  = Config::get('MAIL_FROM', $user);
        $nombre = Config::get('MAIL_FROM_NAME', 'Taller Mecánico');

        if (!$host || !$desde || !filter_var($desde, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Configuración SMTP incompleta (MAIL_HOST / MAIL_FROM).');
        }

        $destino = ($modo === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $puerto;
        $fp = @stream_socket_client($destino, $errno, $errstr, 15);
        if (!$fp) {
            throw new \RuntimeException("No se pudo conectar a {$host}:{$puerto} ({$errstr})");
        }
        stream_set_timeout($fp, 15);

        try {
            self::leer($fp, [220]);
            self::cmd($fp, 'EHLO taller.local', [250]);

            if ($modo === 'tls') {
                self::cmd($fp, 'STARTTLS', [220]);
                $metodo = STREAM_CRYPTO_METHOD_TLS_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $metodo |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!stream_socket_enable_crypto($fp, true, $metodo)) {
                    throw new \RuntimeException('Falló el cifrado STARTTLS.');
                }
                self::cmd($fp, 'EHLO taller.local', [250]);
            }

            if ($user !== '') {
                self::cmd($fp, 'AUTH LOGIN', [334]);
                self::cmd($fp, base64_encode($user), [334]);
                self::cmd($fp, base64_encode((string) $pass), [235]);
            }

            self::cmd($fp, "MAIL FROM:<{$desde}>", [250]);
            self::cmd($fp, "RCPT TO:<{$para}>", [250, 251]);
            self::cmd($fp, 'DATA', [354]);

            $limite = 'b' . bin2hex(random_bytes(12));
            $nombreCodificado = '=?UTF-8?B?' . base64_encode($nombre) . '?=';
            $cabeceras = [
                "From: {$nombreCodificado} <{$desde}>",
                "To: <{$para}>",
                'Subject: =?UTF-8?B?' . base64_encode($asunto) . '?=',
                'Date: ' . date('r'),
                'Message-ID: <' . bin2hex(random_bytes(10)) . '@taller.local>',
                'MIME-Version: 1.0',
                "Content-Type: multipart/alternative; boundary=\"{$limite}\"",
            ];

            $cuerpo  = "--{$limite}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
            $cuerpo .= chunk_split(base64_encode($texto)) . "\r\n";
            $cuerpo .= "--{$limite}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
            $cuerpo .= chunk_split(base64_encode($html)) . "\r\n--{$limite}--\r\n";

            // base64 nunca produce líneas que empiecen con "." así que no hace falta dot-stuffing.
            fwrite($fp, implode("\r\n", $cabeceras) . "\r\n\r\n" . $cuerpo . "\r\n.\r\n");
            self::leer($fp, [250]);

            @fwrite($fp, "QUIT\r\n");
            fclose($fp);
            return true;
        } catch (\Throwable $e) {
            @fclose($fp);
            throw $e;
        }
    }

    private static function cmd($fp, string $comando, array $esperados): void
    {
        fwrite($fp, $comando . "\r\n");
        self::leer($fp, $esperados);
    }

    /** Lee una respuesta SMTP (posiblemente multilínea "250-...") y valida el código. */
    private static function leer($fp, array $esperados): void
    {
        $respuesta = '';
        while (($linea = fgets($fp, 515)) !== false) {
            $respuesta .= $linea;
            if (strlen($linea) < 4 || $linea[3] === ' ') {
                break;
            }
        }
        $codigo = (int) substr($respuesta, 0, 3);
        if (!in_array($codigo, $esperados, true)) {
            throw new \RuntimeException('Respuesta SMTP inesperada: ' . trim($respuesta));
        }
    }
}
