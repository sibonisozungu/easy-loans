<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Core\Env;

/** Email verification and password reset links. */
final class TokenService
{
    private const TTL_MINUTES = ['verify_email' => 60 * 48, 'reset_password' => 60];
    private const MAX_PER_HOUR = 3;

    /** True when the user already asked for too many links of this type in the last hour. */
    public static function throttled(int $userId, string $type): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM user_tokens WHERE user_id = ? AND type = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$userId, $type]) >= self::MAX_PER_HOUR;
    }

    /** Creates a token (replacing any unused one) and returns the raw value to put in the link. */
    public static function create(int $userId, string $type): string
    {
        $raw = bin2hex(random_bytes(32));
        Db::exec('UPDATE user_tokens SET used_at = NOW() WHERE user_id = ? AND type = ? AND used_at IS NULL', [$userId, $type]);
        Db::exec(
            'INSERT INTO user_tokens (user_id, type, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
            [$userId, $type, hash('sha256', $raw), self::TTL_MINUTES[$type]]
        );
        return $raw;
    }

    /** @return array<string, mixed>|null the token row when it is valid and unused */
    public static function find(string $raw, string $type): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $raw)) {
            return null;
        }
        return Db::one('SELECT * FROM user_tokens WHERE token_hash = ? AND type = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $raw), $type]);
    }

    public static function markUsed(int $tokenId): void
    {
        Db::exec('UPDATE user_tokens SET used_at = NOW() WHERE id = ?', [$tokenId]);
    }

    public static function sendVerification(array $user): void
    {
        $token = self::create((int) $user['id'], 'verify_email');
        Mailer::sendTemplate($user['email'], 'Confirm your email address', [
            'heading' => 'Confirm your email address',
            'greeting' => 'Hello ' . $user['first_name'] . ',',
            'paragraphs' => ['Thank you for registering with ' . company('short_name') . '. Please confirm your email address so you can submit a loan application.'],
            'button' => ['label' => 'Confirm my email address', 'url' => self::link('/verify-email/' . $token)],
            'note' => 'This link is valid for 48 hours. If you did not create an ' . company('short_name') . ' account, you can ignore this email.',
            'preheader' => 'Confirm your email address to finish setting up your account.',
        ]);
    }

    public static function sendReset(array $user): void
    {
        $token = self::create((int) $user['id'], 'reset_password');
        Mailer::sendTemplate($user['email'], 'Reset your password', [
            'heading' => 'Reset your password',
            'greeting' => 'Hello ' . $user['first_name'] . ',',
            'paragraphs' => ['We received a request to reset the password on your ' . company('short_name') . ' account. Use the button below to choose a new one.'],
            'button' => ['label' => 'Choose a new password', 'url' => self::link('/reset-password/' . $token)],
            'note' => 'This link is valid for 1 hour and can be used once. If you did not ask for this, ignore this email and your password will stay the same.',
            'preheader' => 'Use this link within 1 hour to choose a new password.',
        ]);
    }
    private static function link(string $path): string
    {
        return rtrim((string) Env::get('APP_URL', ''), '/') . $path;
    }
}
