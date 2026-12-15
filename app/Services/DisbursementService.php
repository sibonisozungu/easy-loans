<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Manual bank-transfer disbursement with maker-checker control:
 * 1) a finance officer verifies the beneficiary banking details,
 * 2) a finance officer (the maker) records the transfer with its bank reference and proof of payment,
 * 3) a DIFFERENT finance officer (the checker) verifies it. Only then does the loan go live.
 */
final class DisbursementService
{
    public static function current(int $appId): ?array
    {
        return Db::one('SELECT * FROM disbursements WHERE application_id = ? ORDER BY id DESC LIMIT 1', [$appId]);
    }

    /** Decrypted beneficiary snapshot: bank name, holder, account number, branch code, type. */
    public static function beneficiary(array $disb): array
    {
        return json_decode((string) Crypto::decrypt($disb['beneficiary_enc']), true) ?: [];
    }

    public static function verifyBanking(array $app, array $user): void
    {
        if ($app['status'] !== 'awaiting_disbursement') {
            throw new \DomainException('This application is not awaiting payment.');
        }
        $cur = self::current((int) $app['id']);
        if ($cur && in_array($cur['status'], ['banking_verified', 'pending_verification', 'verified'], true)) {
            throw new \DomainException('Banking details have already been verified for this payment.');
        }
        $src = $app['category'] === 'business' && $app['business_id']
            ? Db::one('SELECT * FROM businesses WHERE id = ?', [$app['business_id']])
            : ProfileService::get((int) $app['applicant_id']);
        $account = Crypto::decrypt($src['bank_account_enc'] ?? null);
        if (!$src || !$account || empty($src['bank_name']) || empty($src['bank_account_holder']) || empty($src['bank_branch_code'])) {
            throw new \DomainException('The beneficiary banking details are incomplete. Ask the applicant to update them.');
        }
        $offer = OfferService::current((int) $app['id']);
        $snapshot = Crypto::encrypt((string) json_encode([
            'bank_name' => $src['bank_name'], 'holder' => $src['bank_account_holder'], 'account_number' => $account,
            'branch_code' => $src['bank_branch_code'], 'account_type' => $src['bank_account_type'],
        ]));
        $id = Db::insert(
            'INSERT INTO disbursements (application_id, amount, status, beneficiary_enc, banking_verified_by, banking_verified_at) VALUES (?, ?, "banking_verified", ?, ?, NOW())',
            [$app['id'], $offer['amount'], $snapshot, $user['id']]
        );
        AuditLogger::log((int) $user['id'], 'disbursement.banking_verified', 'disbursement', $id);
    }

    public static function record(array $app, array $user, string $paidDate, string $reference, array $proofFile): void
    {
        $d = self::current((int) $app['id']);
        if (!$d || $d['status'] !== 'banking_verified') {
            throw new \DomainException('Verify the beneficiary banking details first.');
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $paidDate);
        if (!$dt || $dt->format('Y-m-d') !== $paidDate || $dt > new \DateTimeImmutable('today')) {
            throw new \DomainException('Enter the date the money was sent (not in the future).');
        }
        $reference = trim($reference);
        if (!preg_match('/^[\w\- \/]{4,80}$/', $reference)) {
            throw new \DomainException('Enter the bank reference for the transfer (4 to 80 characters).');
        }
        if ((int) Db::value('SELECT COUNT(*) FROM disbursements WHERE bank_reference = ? AND status IN ("pending_verification","verified")', [$reference]) > 0) {
            throw new \DomainException('That bank reference has already been used for another payment.');
        }
        $stored = DocumentService::store($proofFile, (int) $app['id'], 'proof_of_payment', (int) $user['id']);
        if ($stored['errors']) {
            throw new \DomainException('Proof of payment: ' . implode(' ', $stored['errors']));
        }
        Db::exec(
            'UPDATE disbursements SET status = "pending_verification", maker_id = ?, paid_date = ?, bank_reference = ?, proof_document_id = ? WHERE id = ? AND status = "banking_verified"',
            [$user['id'], $paidDate, $reference, $stored['id'], $d['id']]
        );
        AuditLogger::log((int) $user['id'], 'disbursement.recorded', 'disbursement', (int) $d['id'], ['reference' => $reference]);
        NotificationService::notifyRole('finance', 'Disbursement needs verification', $app['reference'] . ' is waiting for a second finance officer to verify the payment.', '/finance/applications/' . $app['id']);
    }

    public static function check(array $app, array $user, bool $approve, string $note): void
    {
        $d = self::current((int) $app['id']);
        if (!$d || $d['status'] !== 'pending_verification') {
            throw new \DomainException('There is no payment waiting for verification.');
        }
        if ((int) $d['maker_id'] === (int) $user['id']) {
            throw new \DomainException('You recorded this payment, so a different finance officer must verify it.');
        }
        if (!$approve) {
            if (trim($note) === '') {
                throw new \DomainException('Say why the payment is rejected.');
            }
            Db::exec('UPDATE disbursements SET status = "rejected", checker_id = ?, checked_at = NOW(), check_note = ? WHERE id = ?', [$user['id'], mb_substr($note, 0, 500), $d['id']]);
            AuditLogger::log((int) $user['id'], 'disbursement.rejected', 'disbursement', (int) $d['id']);
            NotificationService::notify((int) $d['maker_id'], 'Disbursement rejected', $app['reference'] . ': ' . $note, '/finance/applications/' . $app['id']);
            return;
        }
        $offer = OfferService::current((int) $app['id']);
        $loanId = Db::tx(function () use ($app, $user, $d, $offer, $note) {
            Db::exec('UPDATE disbursements SET status = "verified", checker_id = ?, checked_at = NOW(), check_note = ? WHERE id = ?', [$user['id'], mb_substr($note, 0, 500) ?: null, $d['id']]);
            $paid = new \DateTimeImmutable((string) $d['paid_date']);
            $first = LoanCalculator::addMonths($paid, 1);
            $q = LoanCalculator::quoteFrom($offer, (float) $offer['amount'], (int) $offer['term_months'], $first);
            $loanId = Db::insert(
                'INSERT INTO loans (application_id, applicant_id, loan_number, principal, interest_rate, interest_period, term_months, installment, initiation_fee, initiation_fee_mode, monthly_service_fee, total_repayable, disbursed_on, first_due_date)
                 VALUES (?, ?, "PENDING", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$app['id'], $app['applicant_id'], $offer['amount'], $offer['interest_rate'], $offer['interest_period'], $offer['term_months'], $offer['installment'], $offer['initiation_fee'], $offer['initiation_fee_mode'], $offer['monthly_service_fee'], $q['total_repayable'], $d['paid_date'], $first->format('Y-m-d')]
            );
            Db::exec('UPDATE loans SET loan_number = CONCAT("LN-", YEAR(NOW()), "-", LPAD(id, 6, "0")) WHERE id = ?', [$loanId]);
            foreach ($q['schedule'] as $row) {
                Db::exec(
                    'INSERT INTO repayment_schedule (loan_id, number, due_date, principal_due, interest_due, fee_due, total_due) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$loanId, $row['number'], $row['due_date'], $row['principal_due'], $row['interest_due'], $row['fee_due'], $row['total_due']]
                );
            }
            ApplicationService::transition((int) $app['id'], 'active', (int) $user['id'], 'Disbursement verified; loan active');
            AuditLogger::log((int) $user['id'], 'disbursement.verified', 'disbursement', (int) $d['id'], ['loan_id' => $loanId]);
            return $loanId;
        });
        NotificationService::notify((int) $app['applicant_id'], 'Your loan has been paid out', 'Your loan is now active. See your repayment schedule in the portal.', '/applicant/loans/' . $loanId);
    }
}
