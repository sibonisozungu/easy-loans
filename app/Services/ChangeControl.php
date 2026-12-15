<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Administrators have full access: their changes to loan products, roles and approval limits apply at once
 * (and are written to the audit log). Other staff cannot change these things themselves. They send a change
 * request, and an administrator approves or rejects it.
 */
final class ChangeControl
{
    public const PRODUCT_FIELDS = [
        'description', 'min_amount', 'max_amount', 'min_term_months', 'max_term_months', 'interest_rate', 'interest_period',
        'initiation_fee', 'initiation_fee_mode', 'monthly_service_fee', 'is_active',
    ];

    // ---- Administrators: applied immediately -------------------------------------------------------------

    public static function applyProduct(array $admin, array $current, array $values): void
    {
        self::writeProduct((int) $current['id'], $values);
        AuditLogger::log((int) $admin['id'], 'product.updated', 'loan_product', (int) $current['id'], [
            'before' => array_intersect_key($current, array_flip(self::PRODUCT_FIELDS)), 'after' => array_intersect_key($values, array_flip(self::PRODUCT_FIELDS)),
        ]);
    }

    public static function applyUser(array $admin, array $target, string $role, string $status, ?float $limit): void
    {
        $before = ['role' => $target['role'], 'status' => $target['status'], 'approval_limit' => $target['approval_limit']];
        $limit = in_array($role, ['admin', 'consultant'], true) ? $limit : null;
        Db::exec('UPDATE users SET role = ?, status = ?, approval_limit = ? WHERE id = ?', [$role, $status, $limit, $target['id']]);
        AuditLogger::log((int) $admin['id'], 'user.updated', 'user', (int) $target['id'], ['before' => $before, 'after' => ['role' => $role, 'status' => $status, 'approval_limit' => $limit]]);
    }

    // ---- Other staff: requests that wait for an administrator -------------------------------------------------

    public static function requestProduct(array $user, array $current, array $values, string $reason): int
    {
        self::assertReason($reason);
        $values = array_intersect_key($values, array_flip(self::PRODUCT_FIELDS));
        Db::exec('UPDATE pending_changes SET status = "cancelled", decision_note = "Replaced by a newer request", decided_at = NOW() WHERE kind = "product" AND target_id = ? AND proposed_by = ? AND status = "pending"', [$current['id'], $user['id']]);
        return self::create('product', (int) $current['id'], 'Change ' . $current['name'] . ' settings', $values, $user, $reason);
    }

    public static function requestLimit(array $user, ?float $limit, string $reason): int
    {
        self::assertReason($reason);
        if ($user['role'] !== 'consultant') {
            throw new \DomainException('Only consultants can ask for an approval limit.');
        }
        $label = $limit === null ? 'no approval authority' : 'an approval limit of ' . money($limit);
        Db::exec('UPDATE pending_changes SET status = "cancelled", decision_note = "Replaced by a newer request", decided_at = NOW() WHERE kind = "user" AND target_id = ? AND proposed_by = ? AND status = "pending"', [$user['id'], $user['id']]);
        return self::create('user', (int) $user['id'], $user['first_name'] . ' ' . $user['last_name'] . ' asks for ' . $label, ['role' => $user['role'], 'approval_limit' => $limit], $user, $reason);
    }

    public static function requestOther(array $user, string $text): int
    {
        self::assertReason($text);
        return self::create('other', 0, mb_substr('Request from ' . $user['first_name'] . ' ' . $user['last_name'], 0, 255), ['request' => mb_substr($text, 0, 500)], $user, $text);
    }

    /** An administrator approves (and applies) or rejects a request. */
    public static function decide(int $changeId, array $admin, bool $approve, string $note): void
    {
        if ($admin['role'] !== 'admin') {
            throw new \DomainException('Only an administrator can decide change requests.');
        }
        Db::tx(function () use ($changeId, $admin, $approve, $note) {
            $c = Db::one('SELECT * FROM pending_changes WHERE id = ? FOR UPDATE', [$changeId]);
            if (!$c || $c['status'] !== 'pending') {
                throw new \DomainException('This request has already been dealt with.');
            }
            if (!$approve && trim($note) === '') {
                throw new \DomainException('Say why the request is rejected.');
            }
            $values = json_decode((string) $c['payload'], true) ?: [];
            if ($approve) {
                if ($c['kind'] === 'product') {
                    self::writeProduct((int) $c['target_id'], $values);
                } elseif ($c['kind'] === 'user') {
                    $role = in_array($values['role'] ?? '', ['consultant', 'admin'], true) ? $values['role'] : null;
                    if ($role !== null) {
                        $lim = $values['approval_limit'] ?? null;
                        Db::exec('UPDATE users SET approval_limit = ? WHERE id = ? AND role = ?', [$lim, $c['target_id'], $role]);
                    }
                }
            }
            Db::exec('UPDATE pending_changes SET status = ?, decided_by = ?, decided_at = NOW(), decision_note = ? WHERE id = ?', [$approve ? 'approved' : 'rejected', $admin['id'], mb_substr($note, 0, 255) ?: null, $changeId]);
            AuditLogger::log((int) $admin['id'], $approve ? 'change.approved' : 'change.rejected', 'pending_change', $changeId, ['kind' => $c['kind'], 'target' => $c['target_id'], 'requested_by' => $c['proposed_by'], 'values' => $values]);
            NotificationService::notify((int) $c['proposed_by'], 'Your request was ' . ($approve ? 'approved' : 'not approved'), mb_substr((string) $c['summary'] . ($note !== '' ? ': ' . $note : ''), 0, 200), '/staff/requests');
        });
    }

    private static function create(string $kind, int $targetId, string $summary, array $payload, array $user, string $reason): int
    {
        $id = Db::insert(
            'INSERT INTO pending_changes (kind, target_id, summary, reason, payload, proposed_by) VALUES (?, ?, ?, ?, ?, ?)',
            [$kind, $targetId, mb_substr($summary, 0, 255), mb_substr(trim($reason), 0, 500), json_encode($payload), $user['id']]
        );
        AuditLogger::log((int) $user['id'], 'change.requested', 'pending_change', $id, ['kind' => $kind, 'target' => $targetId]);
        NotificationService::notifyRole('admin', 'Change request to review', mb_substr($summary, 0, 200), '/admin/changes');
        return $id;
    }

    private static function assertReason(string $reason): void
    {
        if (mb_strlen(trim($reason)) < 5) {
            throw new \DomainException('Explain what you need and why (at least a few words).');
        }
    }

    private static function writeProduct(int $id, array $v): void
    {
        $sets = [];
        $params = [];
        foreach (self::PRODUCT_FIELDS as $f) {
            if (array_key_exists($f, $v)) {
                $sets[] = "{$f} = ?";
                $params[] = $v[$f];
            }
        }
        if ($sets) {
            Db::exec('UPDATE loan_products SET ' . implode(', ', $sets) . ' WHERE id = ?', [...$params, $id]);
        }
    }
}
