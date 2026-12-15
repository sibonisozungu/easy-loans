<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/** AES-256-GCM encryption for ID numbers and bank account numbers. Key comes from APP_KEY in .env. */
final class Crypto
{
    private static function key(): string
    {
        $k = Env::get('APP_KEY');
        if ($k === null) {
            throw new \RuntimeException('APP_KEY is not set. Run: php bin/generate-key.php');
        }
        $raw = base64_decode(str_starts_with($k, 'base64:') ? substr($k, 7) : $k, true);
        if ($raw === false || strlen($raw) !== 32) {
            throw new \RuntimeException('APP_KEY must be 32 bytes, base64 encoded.');
        }
        return $raw;
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) {
            throw new \RuntimeException('Encryption failed.');
        }
        return base64_encode($iv . $tag . $ct);
    }

    public static function decrypt(?string $payload): ?string
    {
        if ($payload === null || $payload === '') {
            return null;
        }
        $bin = base64_decode($payload, true);
        if ($bin === false || strlen($bin) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($bin, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($bin, 0, 12), substr($bin, 12, 16));
        return $plain === false ? null : $plain;
    }
}
