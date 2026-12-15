<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Recommendation and approval workflow with segregation of duties:
 * the approver must hold an approval limit that covers the amount, and cannot be the consultant
 * who assessed the application or the person who recommended it. Escalated cases need an administrator.
 */
final class ApprovalService
{
    public static function recommend(array $app, array $user, string $recommendation, ?float $amount, ?int $term, string $reason): void
    {
        if (!ApplicationService::isHandler($user, $app)) {
            throw new \DomainException('Only the allocated consultant or an administrator can make a recommendation.');
        }
        if ($app['status'] !== 'in_review') {
            throw new \DomainException('The application must be in review to make a recommendation.');
        }
        if (!in_array($recommendation, ['approve', 'decline', 'refer'], true)) {
            throw new \DomainException('Choose a recommendation.');
        }
        if (trim($reason) === '') {
            throw new \DomainException('Give a reason for your recommendation.');
        }
        if (!Db::one('SELECT id FROM assessments WHERE application_id = ? LIMIT 1', [$app['id']])) {
            throw new \DomainException('Complete the income and expense assessment first.');
        }
        if ((int) Db::value('SELECT COUNT(*) FROM document_requests WHERE application_id = ? AND status = "open"', [$app['id']]) > 0) {
            throw new \DomainException('There are outstanding document requests.');
        }
        if ($recommendation === 'approve') {
            if (!ApplicationService::allDocumentsVerified($app)) {
                throw new \DomainException('Verify every required document before recommending approval.');
            }
            $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
            $problems = $amount === null || $term === null
                ? ['Enter the recommended amount and term.']
                : ApplicationService::termProblems($product, $amount, $term);
            if ($amount !== null && $amount > (float) $app['amount_requested']) {
                $problems[] = 'The recommended amount cannot exceed the amount requested.';
            }
            if ($problems) {
                throw new \DomainException(implode(' ', $problems));
            }
        }
        Db::tx(function () use ($app, $user, $recommendation, $amount, $term, $reason) {
            Db::exec(
                'INSERT INTO recommendations (application_id, consultant_id, recommendation, recommended_amount, recommended_term, reason) VALUES (?, ?, ?, ?, ?, ?)',
                [$app['id'], $user['id'], $recommendation, $recommendation === 'approve' ? $amount : null, $recommendation === 'approve' ? $term : null, mb_substr($reason, 0, 1000)]
            );
            ApplicationService::transition((int) $app['id'], 'pending_approval', (int) $user['id'], 'Recommendation: ' . $recommendation, [
                'recommended_by' => $user['id'], 'escalated' => $recommendation === 'refer' ? 1 : 0,
            ]);
        });
        NotificationService::notifyRole('admin', 'Application awaiting approval', $app['reference'] . ' (' . $recommendation . ')', '/admin/applications/' . $app['id']);
    }

    /** @throws \DomainException when $user may not decide this application */
    public static function assertCanDecide(array $app, array $user, ?float $amount = null): void
    {
        if (!in_array($user['role'], ['admin', 'consultant'], true) || $user['approval_limit'] === null) {
            throw new \DomainException('You do not hold approval authority.');
        }
        if ($app['status'] !== 'pending_approval') {
            throw new \DomainException('This application is not awaiting a decision.');
        }
        if ((int) $app['recommended_by'] === (int) $user['id'] || (int) $app['consultant_id'] === (int) $user['id']) {
            throw new \DomainException('You cannot approve an application you assessed or recommended. Another approver must decide it.');
        }
        if ((int) $app['escalated'] === 1 && $user['role'] !== 'admin') {
            throw new \DomainException('This application was escalated and needs an administrator.');
        }
        if ($amount !== null && $amount > (float) $user['approval_limit']) {
            throw new \DomainException('The amount is above your approval limit of ' . money($user['approval_limit']) . '.');
        }
    }

    public static function approve(array $app, array $user, float $amount, int $term, string $reason): int
    {
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
        if (!ApplicationService::productAvailable($product)) {
            throw new \DomainException('This product is no longer configured for lending.');
        }
        self::assertCanDecide($app, $user, $amount);
        $problems = ApplicationService::termProblems($product, $amount, $term);
        if ($amount > (float) $app['amount_requested']) {
            $problems[] = 'The approved amount cannot exceed the amount requested.';
        }
        if ($problems) {
            throw new \DomainException(implode(' ', $problems));
        }
        $offerId = Db::tx(function () use ($app, $user, $amount, $term, $reason) {
            $approvalId = Db::insert(
                'INSERT INTO approvals (application_id, approver_id, decision, approved_amount, approved_term, reason) VALUES (?, ?, "approved", ?, ?, ?)',
                [$app['id'], $user['id'], $amount, $term, mb_substr($reason, 0, 1000) ?: null]
            );
            $offerId = OfferService::issue($approvalId, $app, $amount, $term);
            ApplicationService::transition((int) $app['id'], 'offer_issued', (int) $user['id'], 'Approved', ['decided_at' => date('Y-m-d H:i:s')]);
            AuditLogger::log((int) $user['id'], 'application.approved', 'application', (int) $app['id'], ['amount' => $amount, 'term' => $term]);
            return $offerId;
        });
        NotificationService::notify((int) $app['applicant_id'], 'Your loan offer is ready', 'Review and accept your offer in the portal.', '/applicant/applications/' . $app['id']);
        return (int) $offerId;
    }

    public static function decline(array $app, array $user, string $reason): void
    {
        self::assertCanDecide($app, $user);
        if (trim($reason) === '') {
            throw new \DomainException('Give a reason for declining.');
        }
        Db::tx(function () use ($app, $user, $reason) {
            Db::exec('INSERT INTO approvals (application_id, approver_id, decision, reason) VALUES (?, ?, "declined", ?)', [$app['id'], $user['id'], mb_substr($reason, 0, 1000)]);
            ApplicationService::transition((int) $app['id'], 'declined', (int) $user['id'], 'Declined', ['decided_at' => date('Y-m-d H:i:s')]);
            AuditLogger::log((int) $user['id'], 'application.declined', 'application', (int) $app['id']);
        });
        NotificationService::notify((int) $app['applicant_id'], 'Update on your application', 'A decision has been made on ' . $app['reference'] . '.', '/applicant/applications/' . $app['id']);
    }

    public static function returnToReview(array $app, array $user, string $reason): void
    {
        self::assertCanDecide($app, $user);
        if (trim($reason) === '') {
            throw new \DomainException('Say what the consultant needs to look at again.');
        }
        ApplicationService::transition((int) $app['id'], 'in_review', (int) $user['id'], 'Returned for review: ' . $reason);
        if ($app['consultant_id']) {
            NotificationService::notify((int) $app['consultant_id'], 'Application returned for review', $reason, '/consultant/applications/' . $app['id']);
        }
    }
}
