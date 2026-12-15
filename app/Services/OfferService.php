<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Core\Env;

final class OfferService
{
    public static function current(int $appId): ?array
    {
        return Db::one('SELECT * FROM offers WHERE application_id = ? ORDER BY id DESC LIMIT 1', [$appId]);
    }

    /** Create the offer that follows an approval. Terms come from the approval and the product at that moment. */
    public static function issue(int $approvalId, array $app, float $amount, int $term): int
    {
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
        $q = LoanCalculator::quoteFrom($product, $amount, $term);
        $days = max(1, (int) Env::get('OFFER_VALID_DAYS', '7'));
        return Db::insert(
            'INSERT INTO offers (application_id, approval_id, amount, term_months, interest_rate, interest_period, initiation_fee, initiation_fee_mode, monthly_service_fee, installment, total_repayable, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))',
            [$app['id'], $approvalId, $amount, $term, $product['interest_rate'], $product['interest_period'], $product['initiation_fee'], $product['initiation_fee_mode'], $product['monthly_service_fee'], $q['installment'], $q['total_repayable'], $days]
        );
    }

    public static function expire(array $offer, array $app): void
    {
        Db::exec('UPDATE offers SET status = "expired", responded_at = NOW() WHERE id = ? AND status = "issued"', [$offer['id']]);
        if ($app['status'] === 'offer_issued') {
            ApplicationService::transition((int) $app['id'], 'expired', null, 'Offer expired');
        }
    }

    public static function accept(array $app, array $user, string $typedName, bool $agreed, string $ip): void
    {
        $offer = self::current((int) $app['id']);
        if (!$offer || $offer['status'] !== 'issued' || $app['status'] !== 'offer_issued') {
            throw new \DomainException('There is no open offer to accept.');
        }
        if (strtotime($offer['expires_at']) < time()) {
            self::expire($offer, $app);
            throw new \DomainException('This offer has expired. Please contact us.');
        }
        if (!$agreed) {
            throw new \DomainException('Tick the box to confirm that you have read and accept the agreement.');
        }
        $expected = mb_strtolower(trim($user['first_name'] . ' ' . $user['last_name']));
        if (mb_strtolower(trim(preg_replace('/\s+/', ' ', $typedName) ?? '')) !== $expected) {
            throw new \DomainException('Type your full name exactly as it appears on your account to sign.');
        }
        Db::tx(function () use ($app, $user, $offer, $typedName, $ip) {
            Db::exec('UPDATE offers SET status = "accepted", responded_at = NOW() WHERE id = ? AND status = "issued"', [$offer['id']]);
            $ref = 'AGR-' . date('Y') . '-' . str_pad((string) $offer['id'], 6, '0', STR_PAD_LEFT);
            $agId = Db::insert(
                'INSERT INTO agreements (offer_id, application_id, reference, body_html, accepted_by, accepted_name, accepted_ip, accepted_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [$offer['id'], $app['id'], $ref, AgreementTemplate::render($app, $offer, $user), $user['id'], mb_substr(trim($typedName), 0, 190), $ip]
            );
            ApplicationService::transition((int) $app['id'], 'awaiting_disbursement', (int) $user['id'], 'Offer accepted and agreement signed');
            AuditLogger::log((int) $user['id'], 'agreement.signed', 'agreement', $agId, ['reference' => $ref]);
        });
        NotificationService::notifyRole('finance', 'Loan awaiting payment', $app['reference'] . ' has been accepted and is ready for disbursement.', '/finance/applications/' . $app['id']);
        if ($app['consultant_id']) {
            NotificationService::notify((int) $app['consultant_id'], 'Offer accepted', $app['reference'], '/consultant/applications/' . $app['id']);
        }
    }

    public static function decline(array $app, array $user): void
    {
        $offer = self::current((int) $app['id']);
        if (!$offer || $offer['status'] !== 'issued' || $app['status'] !== 'offer_issued') {
            throw new \DomainException('There is no open offer to decline.');
        }
        Db::tx(function () use ($app, $user, $offer) {
            Db::exec('UPDATE offers SET status = "declined", responded_at = NOW() WHERE id = ?', [$offer['id']]);
            ApplicationService::transition((int) $app['id'], 'withdrawn', (int) $user['id'], 'Offer declined by applicant');
        });
    }
}
