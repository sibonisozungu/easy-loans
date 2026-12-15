<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const ROTATE_EVERY = 900; // 15 minutes

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $idle = (int) Env::get('SESSION_IDLE_LIFETIME', '1800');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) max($idle, 1440));
        session_name('oludnam_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        $absolute = (int) Env::get('SESSION_ABSOLUTE_LIFETIME', '43200');
        $expired = (isset($_SESSION['_last']) && $now - $_SESSION['_last'] > $idle)
            || (isset($_SESSION['_auth_time']) && $now - $_SESSION['_auth_time'] > $absolute);
        if ($expired) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last'] = $now;

        if (isset($_SESSION['user_id'])) {
            $_SESSION['_rotated'] ??= $now;
            if ($now - $_SESSION['_rotated'] > self::ROTATE_EVERY) {
                session_regenerate_id(true);
                $_SESSION['_rotated'] = $now;
            }
        }
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['_auth_time'] = time();
        $_SESSION['_rotated'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $p['path'],
                'secure' => $p['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    /** One-time value shown once, e.g. a generated temporary password. */
    public static function setTemp(array $v): void
    {
        $_SESSION['_temp'] = $v;
    }

    public static function pullTemp(): ?array
    {
        $v = $_SESSION['_temp'] ?? null;
        unset($_SESSION['_temp']);
        return $v;
    }

    public static function old(array $fields): void
    {
        $_SESSION['_old'] = $fields;
    }

    public static function pullOld(): array
    {
        $o = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return $o;
    }
}
