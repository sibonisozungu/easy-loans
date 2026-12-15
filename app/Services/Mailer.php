<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/**
 * Outgoing email. Transport is chosen by MAIL_TRANSPORT: smtp, mail (PHP mail() with an envelope sender,
 * as EasyQuote does on Afrihost) or log (writes to storage/logs/mail.log, the default in local development).
 *
 * Use sendTemplate() for anything a customer sees: it sends the branded HTML layout with a plain-text fallback.
 */
final class Mailer
{
    /** Branded HTML email (logo, message, button, contact details) with a plain-text alternative. */
    public static function sendTemplate(string $to, string $subject, array $content, ?string $replyTo = null): bool
    {
        $r = EmailTemplate::render($content);
        $logo = [['cid' => EmailTemplate::LOGO_CID, 'path' => EmailTemplate::logoPath(), 'mime' => 'image/png', 'name' => 'brand-logo.png']];
        return self::deliver($to, $subject, $r['text'], $r['html'], $logo, $replyTo);
    }

    public static function send(string $to, string $subject, string $textBody, ?string $replyTo = null): bool
    {
        return self::deliver($to, $subject, $textBody, null, [], $replyTo);
    }

    private static function deliver(string $to, string $subject, string $text, ?string $html, array $inline, ?string $replyTo): bool
    {
        $from = (string) Env::get('MAIL_FROM', company('email') ?: 'noreply@localhost');
        $subject = self::header($subject);
        $replyTo = $replyTo !== null ? self::header($replyTo) : null;
        $to = self::header($to);
        $transport = Env::get('MAIL_TRANSPORT') ?? (Env::get('SMTP_HOST') ? 'smtp' : (Env::get('APP_ENV') === 'local' ? 'log' : 'mail'));

        if ($transport === 'log') {
            $line = "---- " . date('c') . "\nTo: {$to}\nFrom: {$from}\nReply-To: {$replyTo}\nSubject: {$subject}\n\n{$text}\n\n";
            return file_put_contents(BASE_PATH . '/storage/logs/mail.log', $line, FILE_APPEND | LOCK_EX) !== false;
        }

        $m = Mime::build($from, (string) company('short_name'), $text, $html, $inline, $replyTo);
        if ($transport === 'smtp') {
            return SmtpTransport::send(
                (string) Env::get('SMTP_HOST', 'localhost'), (int) Env::get('SMTP_PORT', '587'), (string) Env::get('SMTP_ENCRYPTION', 'starttls'),
                Env::get('SMTP_USER'), Env::get('SMTP_PASS'), $from, $to, $subject, $m['headers'], $m['body']
            );
        }
        return @mail($to, Mime::encode($subject), $m['body'], implode("\r\n", $m['headers']), '-f' . $from);
    }

    /** Strip CR/LF to prevent header injection. */
    private static function header(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], ' ', $value));
    }
}
