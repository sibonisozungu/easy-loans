<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Db;

/**
 * Company and branding values an administrator can change. Stored as JSON in the settings table.
 * When the table does not exist yet (migration 020 not imported), every read returns the default.
 */
final class Settings
{
    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (Db::all('SELECT setting_key, setting_value FROM settings') as $row) {
                    self::$cache[(string) $row['setting_key']] = json_decode((string) $row['setting_value'], true);
                }
            } catch (\Throwable $e) {
                self::$cache = [];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    /** Save values (null deletes the key so the config default applies again). */
    public static function set(array $pairs, ?int $userId = null): void
    {
        foreach ($pairs as $key => $value) {
            if ($value === null) {
                Db::exec('DELETE FROM settings WHERE setting_key = ?', [$key]);
                continue;
            }
            Db::exec(
                'INSERT INTO settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)',
                [$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $userId]
            );
        }
        self::reload();
    }

    /** Forget the per-request cache (after a save, or when a test changes rows directly). */
    public static function reload(): void
    {
        self::$cache = null;
    }
}
