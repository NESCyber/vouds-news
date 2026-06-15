<?php
declare(strict_types=1);

class SMTPMailer
{
    private static function readResponse($socket, string $expectedCode): string
    {
        $response = '';
        while ($line = fgets($socket, 512)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        $code = substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new Exception("SMTP Error: Expected code {$expectedCode}, received response: {$response}");
        }
        return $response;
    }

    private static function sendCommand($socket, string $command, string $expectedCode): string
    {
        fwrite($socket, $command . "\r\n");
        return self::readResponse($socket, $expectedCode);
    }

    public static function send(string $to, string $subject, string $message): bool
    {
        $host = SMTP_HOST;
        if (empty($host)) {
            // Fallback to PHP native mail()
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
                'Reply-To: ' . SMTP_FROM_EMAIL,
                'X-Mailer: PHP/' . phpversion()
            ];
            
            $htmlMessage = "<html><body>" . nl2br($message) . "</body></html>";
            return mail($to, $subject, $htmlMessage, implode("\r\n", $headers));
        }

        $port = (int) SMTP_PORT;
        $username = SMTP_USER;
        $password = SMTP_PASS;
        $secure = strtolower(SMTP_SECURE);
        $fromEmail = SMTP_FROM_EMAIL;
        $fromName = SMTP_FROM_NAME;

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);

        $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);

        if (!$socket) {
            error_log("SMTP connection failed to {$remote}: {$errno} - {$errstr}");
            return false;
        }

        try {
            self::readResponse($socket, '220');

            $helloHost = isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost';
            self::sendCommand($socket, "EHLO " . $helloHost, '250');

            if ($secure === 'tls') {
                self::sendCommand($socket, "STARTTLS", '220');
                
                // Enable crypto on the socket
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_ANY_CLIENT)) {
                    throw new Exception("SMTP Error: Failed to enable TLS encryption.");
                }
                
                self::sendCommand($socket, "EHLO " . $helloHost, '250');
            }

            if (!empty($username)) {
                self::sendCommand($socket, "AUTH LOGIN", '334');
                self::sendCommand($socket, base64_encode($username), '334');
                self::sendCommand($socket, base64_encode($password), '235');
            }

            self::sendCommand($socket, "MAIL FROM: <" . $fromEmail . ">", '250');
            self::sendCommand($socket, "RCPT TO: <" . $to . ">", '250');
            self::sendCommand($socket, "DATA", '354');

            // Format body with standard MIME headers for HTML email
            $headersStr = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <" . $fromEmail . ">\r\n" .
                          "To: <" . $to . ">\r\n" .
                          "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n" .
                          "MIME-Version: 1.0\r\n" .
                          "Content-Type: text/html; charset=UTF-8\r\n" .
                          "Content-Transfer-Encoding: 8bit\r\n" .
                          "Date: " . date('r') . "\r\n" .
                          "X-Mailer: PHP/" . phpversion() . "\r\n";

            $htmlMessage = "<html><head><meta charset='UTF-8'></head><body>" . nl2br($message) . "</body></html>";
            
            // SMTP data must terminate with \r\n.\r\n
            $escapedBody = preg_replace('/^\./m', '..', $htmlMessage);

            fwrite($socket, $headersStr . "\r\n" . $escapedBody . "\r\n.\r\n");
            self::readResponse($socket, '250');

            fwrite($socket, "QUIT\r\n");
            fclose($socket);
            return true;
        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            @fwrite($socket, "QUIT\r\n");
            @fclose($socket);
            return false;
        }
    }
}
