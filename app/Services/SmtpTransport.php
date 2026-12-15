<?php
declare(strict_types=1);

namespace App\Services;

/** Minimal SMTP client: implicit TLS (port 465), STARTTLS (587) or plain (local test server), with AUTH LOGIN. */
final class SmtpTransport
{
    /**
     * @param string   $encryption none|tls|starttls
     * @param string[] $headers    message headers without To and Subject (see Mime::build)
     */
    public static function send(string $host, int $port, string $encryption, ?string $user, ?string $pass, string $from, string $to, string $subject, array $headers, string $body): bool
    {
        $remote = ($encryption === 'tls' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT);
        if (!$fp) {
            error_log("SMTP connect failed: {$errstr}");
            return false;
        }
        stream_set_timeout($fp, 15);
        try {
            self::expect($fp, [220]);
            $ehlo = 'EHLO ' . (parse_url((string) \App\Core\Env::get('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost');
            self::cmd($fp, $ehlo, [250]);
            if ($encryption === 'starttls') {
                self::cmd($fp, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('STARTTLS failed');
                }
                self::cmd($fp, $ehlo, [250]);
            }
            if ($user !== null && $user !== '') {
                self::cmd($fp, 'AUTH LOGIN', [334]);
                self::cmd($fp, base64_encode($user), [334]);
                self::cmd($fp, base64_encode((string) $pass), [235]);
            }
            self::cmd($fp, 'MAIL FROM:<' . $from . '>', [250]);
            self::cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::cmd($fp, 'DATA', [354]);
            $message = implode("\r\n", array_merge($headers, ['To: <' . $to . '>', 'Subject: ' . Mime::encode($subject)])) . "\r\n\r\n" . $body;
            // Dot-stuffing: a line that starts with "." would end the message early.
            $message = preg_replace('/^\./m', '..', $message) ?? $message;
            fwrite($fp, $message . "\r\n.\r\n");
            self::expect($fp, [250]);
            self::cmd($fp, 'QUIT', [221]);
            fclose($fp);
            return true;
        } catch (\Throwable $e) {
            error_log('SMTP error: ' . $e->getMessage());
            @fclose($fp);
            return false;
        }
    }

    private static function cmd($fp, string $line, array $ok): void
    {
        fwrite($fp, $line . "\r\n");
        try {
            self::expect($fp, $ok);
        } catch (\RuntimeException $e) {
            // Name the command (never the AUTH credentials) so a misconfigured mail server is easy to diagnose.
            throw new \RuntimeException($e->getMessage() . ' (after ' . (str_starts_with($line, 'AUTH') ? 'AUTH' : preg_replace('/[^\x20-\x7e]/', '', substr($line, 0, 40))) . ')');
        }
    }

    private static function expect($fp, array $codes): void
    {
        $code = 0;
        do {
            $line = fgets($fp, 515);
            if ($line === false) {
                throw new \RuntimeException('SMTP connection closed');
            }
            $code = (int) substr($line, 0, 3);
        } while (isset($line[3]) && $line[3] === '-');
        if (!in_array($code, $codes, true)) {
            throw new \RuntimeException('Unexpected SMTP reply: ' . trim($line));
        }
    }
}
