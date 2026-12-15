<?php
declare(strict_types=1);

namespace App\Services;

/** Builds the headers and body of an email: plain text, or HTML with a text fallback and inline images. */
final class Mime
{
    /**
     * @param array<int, array{cid: string, path: string, mime: string, name: string}> $inline images referenced as cid:... in the HTML
     * @return array{headers: string[], body: string} headers exclude To and Subject, which the transport adds
     */
    public static function build(string $fromEmail, string $fromName, string $text, ?string $html = null, array $inline = [], ?string $replyTo = null): array
    {
        $domain = explode('@', $fromEmail)[1] ?? 'localhost';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::encode($fromName) . ' <' . $fromEmail . '>',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
        ];
        if ($replyTo) {
            $headers[] = 'Reply-To: <' . $replyTo . '>';
        }

        if ($html === null) {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            return ['headers' => $headers, 'body' => self::b64($text)];
        }

        $alt = 'alt_' . bin2hex(random_bytes(8));
        $headers[] = 'Content-Type: multipart/alternative; boundary="' . $alt . '"';
        $body = "--{$alt}\r\n" . self::part('text/plain; charset=UTF-8', $text) . "\r\n";

        $images = array_values(array_filter($inline, fn($i) => is_file($i['path'])));
        if ($images) {
            $rel = 'rel_' . bin2hex(random_bytes(8));
            $body .= "--{$alt}\r\nContent-Type: multipart/related; boundary=\"{$rel}\"\r\n\r\n";
            $body .= "--{$rel}\r\n" . self::part('text/html; charset=UTF-8', $html) . "\r\n";
            foreach ($images as $img) {
                $body .= "--{$rel}\r\n"
                    . "Content-Type: {$img['mime']}; name=\"{$img['name']}\"\r\n"
                    . "Content-Transfer-Encoding: base64\r\n"
                    . "Content-ID: <{$img['cid']}>\r\n"
                    . "Content-Disposition: inline; filename=\"{$img['name']}\"\r\n\r\n"
                    . self::b64((string) file_get_contents($img['path'])) . "\r\n";
            }
            $body .= "--{$rel}--\r\n";
        } else {
            $body .= "--{$alt}\r\n" . self::part('text/html; charset=UTF-8', $html) . "\r\n";
        }
        $body .= "--{$alt}--\r\n";
        return ['headers' => $headers, 'body' => $body];
    }

    public static function encode(string $v): string
    {
        $v = trim(str_replace(["\r", "\n"], ' ', $v));
        return preg_match('/^[\x20-\x7e]*$/', $v) ? $v : '=?UTF-8?B?' . base64_encode($v) . '?=';
    }

    private static function part(string $type, string $content): string
    {
        return "Content-Type: {$type}\r\nContent-Transfer-Encoding: base64\r\n\r\n" . self::b64($content);
    }

    private static function b64(string $s): string
    {
        return chunk_split(base64_encode($s), 76, "\r\n");
    }
}
