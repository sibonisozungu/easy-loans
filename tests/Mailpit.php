<?php
declare(strict_types=1);

/** Reads the emails the app sent, from the Mailpit container that catches all outgoing mail in Docker. */
final class Mailpit
{
    private const BASE = 'http://mailpit:8025/api/v1';

    private static function get(string $path): array
    {
        $ch = curl_init(self::BASE . $path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        $body = (string) curl_exec($ch);
        curl_close($ch);
        return json_decode($body, true) ?: [];
    }

    public static function clear(): void
    {
        $ch = curl_init(self::BASE . '/messages');
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($ch);
        curl_close($ch);
    }

    /** @return array<int, array{subject: string, text: string, reply_to: string[]}> newest first */
    public static function to(string $email): array
    {
        $out = [];
        foreach (self::get('/search?query=' . rawurlencode('to:' . $email))['messages'] ?? [] as $m) {
            $full = self::get('/message/' . $m['ID']);
            $out[] = ['subject' => (string) ($m['Subject'] ?? ''), 'text' => (string) ($full['Text'] ?? ''), 'reply_to' => array_map(fn($a) => (string) ($a['Address'] ?? ''), $full['ReplyTo'] ?? [])];
        }
        return $out;
    }

    /** The newest full message (HTML, text, inline parts) sent to $email, or null. */
    public static function latest(string $email): ?array
    {
        $first = self::get('/search?query=' . rawurlencode('to:' . $email))['messages'][0] ?? null;
        return $first ? self::get('/message/' . $first['ID']) : null;
    }

    /** Path of the newest link containing $prefix (for example "/verify-email/") sent to $email, or null. */
    public static function link(string $email, string $prefix): ?string
    {
        foreach (self::to($email) as $m) {
            if (preg_match('#https?://[^\s/]+(' . preg_quote($prefix, '#') . '[a-f0-9]{64})#', $m['text'], $x)) {
                return $x[1];
            }
        }
        return null;
    }
}
