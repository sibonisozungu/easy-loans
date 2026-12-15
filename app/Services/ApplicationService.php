<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

final class ApplicationService
{
    public const TRANSITIONS = [
        'draft' => ['submitted', 'withdrawn'],
        'submitted' => ['in_review', 'withdrawn'],
        'in_review' => ['documents_pending', 'pending_approval', 'withdrawn'],
        'documents_pending' => ['in_review', 'withdrawn'],
        'pending_approval' => ['offer_issued', 'declined', 'in_review'],
        'offer_issued' => ['awaiting_disbursement', 'withdrawn', 'expired'],
        'awaiting_disbursement' => ['active'],
        'active' => ['settled'],
    ];
    /** Columns a transition may set alongside the status. */
    private const SETTABLE = ['submitted_at', 'decided_at', 'consultant_id', 'recommended_by', 'escalated'];

    public static function find(int $id): ?array
    {
        return Db::one(
            'SELECT a.*, p.name AS product_name, p.slug AS product_slug, p.category, p.interest_rate AS product_rate,
                    p.initiation_fee AS product_init_fee, p.monthly_service_fee AS product_service_fee,
                    p.min_amount, p.max_amount, p.min_term_months, p.max_term_months,
                    u.first_name AS applicant_first, u.last_name AS applicant_last, u.email AS applicant_email,
                    c.first_name AS consultant_first, c.last_name AS consultant_last
             FROM applications a
             JOIN loan_products p ON p.id = a.product_id
             JOIN users u ON u.id = a.applicant_id
             LEFT JOIN users c ON c.id = a.consultant_id
             WHERE a.id = ?',
            [$id]
        );
    }

    public static function productAvailable(array $p): bool
    {
        foreach (['min_amount', 'max_amount', 'min_term_months', 'max_term_months', 'interest_rate', 'initiation_fee', 'monthly_service_fee'] as $c) {
            if (!isset($p[$c]) || $p[$c] === '') {
                return false;
            }
        }
        return (int) ($p['is_active'] ?? 0) === 1;
    }

    /** @return string[] */
    public static function termProblems(array $product, float $amount, int $term): array
    {
        $e = [];
        if ($amount < (float) $product['min_amount'] || $amount > (float) $product['max_amount']) {
            $e[] = 'The amount must be between ' . money($product['min_amount']) . ' and ' . money($product['max_amount']) . '.';
        }
        if ($term < (int) $product['min_term_months'] || $term > (int) $product['max_term_months']) {
            $e[] = 'The term must be between ' . $product['min_term_months'] . ' and ' . $product['max_term_months'] . ' months.';
        }
        return $e;
    }

    public static function createDraft(int $userId, array $product, ?int $businessId, float $amount, int $term, string $purpose): int
    {
        return Db::tx(function () use ($userId, $product, $businessId, $amount, $term, $purpose) {
            $id = Db::insert(
                'INSERT INTO applications (applicant_id, product_id, business_id, amount_requested, term_months, purpose, status) VALUES (?, ?, ?, ?, ?, ?, "draft")',
                [$userId, $product['id'], $businessId, $amount, $term, mb_substr($purpose, 0, 255) ?: null]
            );
            Db::exec('UPDATE applications SET reference = CONCAT("OLD-", YEAR(NOW()), "-", LPAD(id, 6, "0")) WHERE id = ?', [$id]);
            Db::exec('INSERT INTO application_status_history (application_id, from_status, to_status, changed_by) VALUES (?, NULL, "draft", ?)', [$id, $userId]);
            AuditLogger::log($userId, 'application.created', 'application', $id);
            return $id;
        });
    }

    public static function transition(int $appId, string $to, ?int $by, ?string $note = null, array $set = []): void
    {
        Db::tx(function () use ($appId, $to, $by, $note, $set) {
            $row = Db::one('SELECT status FROM applications WHERE id = ? FOR UPDATE', [$appId]);
            if (!$row) {
                throw new \DomainException('Application not found.');
            }
            $from = $row['status'];
            if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
                throw new \DomainException('This application cannot move from "' . status_label($from) . '" to "' . status_label($to) . '".');
            }
            $sets = ['status = :status'];
            $params = ['status' => $to, 'id' => $appId];
            foreach ($set as $col => $val) {
                if (!in_array($col, self::SETTABLE, true)) {
                    throw new \LogicException("Column {$col} is not settable.");
                }
                $sets[] = "{$col} = :{$col}";
                $params[$col] = $val;
            }
            Db::exec('UPDATE applications SET ' . implode(', ', $sets) . ' WHERE id = :id', $params);
            Db::exec('INSERT INTO application_status_history (application_id, from_status, to_status, changed_by, note) VALUES (?, ?, ?, ?, ?)', [$appId, $from, $to, $by, $note ? mb_substr($note, 0, 500) : null]);
            AuditLogger::log($by, 'application.status', 'application', $appId, ['from' => $from, 'to' => $to]);
        });
    }

    /** @return string[] doc types the applicant must still provide before submitting */
    public static function missingDocuments(array $app): array
    {
        $profile = ProfileService::get((int) $app['applicant_id']);
        $have = array_column(Db::all('SELECT DISTINCT doc_type FROM documents WHERE application_id = ? AND status <> "rejected"', [$app['id']]), 'doc_type');
        return array_values(array_diff(DocumentTypes::required($app['category'], $profile['employment_status'] ?? null), $have));
    }

    /** @return string[] reasons the draft cannot be submitted yet */
    public static function submissionProblems(array $app): array
    {
        $problems = [];
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
        if (!$product || !self::productAvailable($product)) {
            return ['This loan product is not open for applications yet.'];
        }
        $problems = array_merge($problems, self::termProblems($product, (float) $app['amount_requested'], (int) $app['term_months']));
        if (Db::value('SELECT email_verified_at FROM users WHERE id = ?', [$app['applicant_id']]) === null) {
            $problems[] = 'Confirm your email address first. We sent you a link when you registered.';
        }
        $missing = ProfileService::missing((int) $app['applicant_id']);
        if ($missing) {
            $problems[] = 'Complete your profile first: ' . implode(', ', $missing) . '.';
        }
        if ($app['category'] === 'business') {
            $biz = $app['business_id'] ? Db::one('SELECT * FROM businesses WHERE id = ? AND user_id = ?', [$app['business_id'], $app['applicant_id']]) : null;
            if (!$biz) {
                $problems[] = 'Add your business details first.';
            } elseif (empty($biz['bank_account_enc'])) {
                $problems[] = 'Add the business bank account details.';
            } elseif (empty($biz['bank_proof_id'])) {
                $problems[] = 'Attach proof of the business bank account.';
            }
        }
        foreach (self::missingDocuments($app) as $type) {
            $problems[] = 'Upload: ' . DocumentTypes::label($type) . '.';
        }
        return $problems;
    }

    public static function allDocumentsVerified(array $app): bool
    {
        foreach (DocumentTypes::required($app['category'], ProfileService::get((int) $app['applicant_id'])['employment_status'] ?? null) as $type) {
            $ok = Db::value('SELECT COUNT(*) FROM documents WHERE application_id = ? AND doc_type = ? AND status = "verified"', [$app['id'], $type]);
            if ((int) $ok === 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * Pick the active consultant with the fewest open applications (the only
     * consultant when there is just one; ties go to whoever was allocated longest ago).
     */
    public static function leastLoadedConsultant(): ?int
    {
        $row = Db::one(
            'SELECT u.id, (SELECT COUNT(*) FROM applications a WHERE a.consultant_id = u.id AND a.status IN ("in_review", "documents_pending", "pending_approval")) AS open_count,
                    (SELECT MAX(s.created_at) FROM application_assignments s WHERE s.consultant_id = u.id) AS last_assigned
             FROM users u WHERE u.role = "consultant" AND u.status = "active"
             ORDER BY open_count ASC, last_assigned IS NOT NULL, last_assigned ASC, u.id ASC LIMIT 1'
        );
        return $row ? (int) $row['id'] : null;
    }

    /** Allocate a freshly submitted application by workload. Returns the consultant id, or null if none is available. */
    public static function autoAllocate(int $appId, int $systemUserId): ?int
    {
        $consultantId = self::leastLoadedConsultant();
        if ($consultantId === null) {
            return null;
        }
        self::assign($appId, $consultantId, $systemUserId);
        return $consultantId;
    }

    public static function assign(int $appId, int $consultantId, int $byUserId): void
    {
        $consultant = Db::one('SELECT id, first_name, last_name FROM users WHERE id = ? AND role = "consultant" AND status = "active"', [$consultantId]);
        if (!$consultant) {
            throw new \DomainException('Choose an active consultant.');
        }
        Db::tx(function () use ($appId, $consultantId, $byUserId) {
            $app = Db::one('SELECT status FROM applications WHERE id = ? FOR UPDATE', [$appId]);
            if (!$app || !in_array($app['status'], ['submitted', 'in_review', 'documents_pending'], true)) {
                throw new \DomainException('This application cannot be allocated in its current status.');
            }
            Db::exec('INSERT INTO application_assignments (application_id, consultant_id, assigned_by) VALUES (?, ?, ?)', [$appId, $consultantId, $byUserId]);
            if ($app['status'] === 'submitted') {
                self::transition($appId, 'in_review', $byUserId, 'Allocated to consultant', ['consultant_id' => $consultantId]);
            } else {
                Db::exec('UPDATE applications SET consultant_id = ? WHERE id = ?', [$consultantId, $appId]);
                AuditLogger::log($byUserId, 'application.reallocated', 'application', $appId, ['consultant_id' => $consultantId]);
            }
        });
        NotificationService::notify($consultantId, 'New application allocated', 'An application has been allocated to you.', '/consultant/applications/' . $appId);
    }

    public static function history(int $appId): array
    {
        return Db::all(
            'SELECT h.*, u.first_name, u.last_name, u.role FROM application_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.application_id = ? ORDER BY h.id',
            [$appId]
        );
    }

    /** Whether $user may open this application (and its documents). */
    public static function canView(array $user, array $app): bool
    {
        switch ($user['role']) {
            case 'applicant':
                return (int) $app['applicant_id'] === (int) $user['id'];
            case 'admin':
                return true;
            case 'consultant':
                if ((int) $app['consultant_id'] === (int) $user['id']) {
                    return true;
                }
                if (Privileges::has($user, 'finance') && in_array($app['status'], ['awaiting_disbursement', 'active', 'settled'], true)) {
                    return true;
                }
                if ($user['approval_limit'] !== null && $app['status'] === 'pending_approval') {
                    return true;
                }
                return (int) Db::value('SELECT COUNT(*) FROM approvals WHERE application_id = ? AND approver_id = ?', [$app['id'], $user['id']]) > 0;
            case 'finance':
                return in_array($app['status'], ['awaiting_disbursement', 'active', 'settled'], true);
        }
        return false;
    }

    /** Admin, or the consultant the application is allocated to. */
    public static function isHandler(array $user, array $app): bool
    {
        return $user['role'] === 'admin' || ($user['role'] === 'consultant' && (int) $app['consultant_id'] === (int) $user['id']);
    }
}
