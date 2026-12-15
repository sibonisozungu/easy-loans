<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class AuditLogger
{
    public static function log(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
    {
        try {
            Database::pdo()->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, details)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $userId,
                $action,
                $entityType,
                $entityId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                $details ? json_encode($details) : null,
            ]);
        } catch (\Throwable $e) {
            error_log('Audit log failure: ' . $e->getMessage());
        }
    }
}
