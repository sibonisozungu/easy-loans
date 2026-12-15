<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Db;

/**
 * Per-person privileges, managed by an administrator.
 * - Role privileges (config/privileges.php by role) are on by default and can be switched off.
 * - Extra privileges (config/privileges.php '_extra') are off by default and can be granted, for example
 *   finance duties for a consultant while one person does both jobs.
 * Administrators always have everything.
 */
final class Privileges
{
    /** @return array<string, array<string, array{0:string,1:string}>> role => key => [label, description] */
    public static function catalogue(): array
    {
        static $c = null;
        return $c ??= require dirname(__DIR__, 2) . '/config/privileges.php';
    }

    /** @return array<string, array{0:string,1:string}> extra privileges an administrator can grant to this role */
    public static function extras(string $role): array
    {
        return self::catalogue()['_extra'][$role] ?? [];
    }

    /** @return string[] */
    public static function revoked(array $user): array
    {
        return self::csv($user['revoked_privileges'] ?? '');
    }

    /** @return string[] */
    public static function granted(array $user): array
    {
        return self::csv($user['granted_privileges'] ?? '');
    }

    public static function has(array $user, string $key): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }
        if (isset(self::extras($user['role'])[$key])) {
            return in_array($key, self::granted($user), true);
        }
        return !in_array($key, self::revoked($user), true);
    }

    /** Finance officers, and consultants granted finance duties. Administrators are handled separately. */
    public static function doesFinance(array $user): bool
    {
        return $user['role'] === 'finance' || ($user['role'] === 'consultant' && self::has($user, 'finance'));
    }

    /** @param string[] $ticked keys left ticked on the form (role privileges and extras) */
    public static function save(array $admin, array $target, array $ticked): void
    {
        $role = array_keys(self::catalogue()[$target['role']] ?? []);
        $extra = array_keys(self::extras($target['role']));
        $revoked = array_values(array_diff($role, $ticked));
        $granted = array_values(array_intersect($extra, $ticked));
        Db::exec('UPDATE users SET revoked_privileges = ?, granted_privileges = ? WHERE id = ?', [
            $revoked ? implode(',', $revoked) : null, $granted ? implode(',', $granted) : null, $target['id'],
        ]);
        AuditLogger::log((int) $admin['id'], 'user.privileges', 'user', (int) $target['id'], ['revoked' => $revoked, 'granted' => $granted]);
    }

    /** @return string[] */
    private static function csv(?string $v): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $v))));
    }
}
