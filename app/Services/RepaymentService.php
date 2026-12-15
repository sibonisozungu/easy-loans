<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

final class RepaymentService
{
    public static function schedule(int $loanId): array
    {
        return Db::all('SELECT * FROM repayment_schedule WHERE loan_id = ? ORDER BY number', [$loanId]);
    }

    /** @return array{outstanding: float, overdue_amount: float, overdue_count: int, paid: float, next_due: ?array} */
    public static function summary(int $loanId): array
    {
        $rows = self::schedule($loanId);
        $out = 0.0;
        $over = 0.0;
        $overCount = 0;
        $paid = 0.0;
        $next = null;
        foreach ($rows as $s) {
            $left = round((float) $s['total_due'] - (float) $s['paid_amount'], 2);
            $paid += (float) $s['paid_amount'];
            if ($left > 0) {
                $out += $left;
                if ($s['due_date'] < date('Y-m-d')) {
                    $over += $left;
                    $overCount++;
                }
                $next ??= $s + ['left' => $left];
            }
        }
        return ['outstanding' => round($out, 2), 'overdue_amount' => round($over, 2), 'overdue_count' => $overCount, 'paid' => round($paid, 2), 'next_due' => $next];
    }

    public static function record(array $loan, array $user, ?float $amount, string $paidDate, string $method, string $reference, string $note): int
    {
        if ($loan['status'] !== 'active') {
            throw new \DomainException('This loan is not active.');
        }
        if ($amount === null || $amount <= 0) {
            throw new \DomainException('Enter the amount received.');
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $paidDate);
        if (!$dt || $dt->format('Y-m-d') !== $paidDate || $dt > new \DateTimeImmutable('today') || $dt < new \DateTimeImmutable($loan['disbursed_on'])) {
            throw new \DomainException('Enter the date the payment was received (after the loan was paid out, not in the future).');
        }
        if (!in_array($method, ['eft', 'cash_deposit', 'debit_order', 'other'], true)) {
            throw new \DomainException('Choose the payment method.');
        }
        $reference = trim($reference);
        if (!preg_match('/^[\w\- \/]{3,80}$/', $reference)) {
            throw new \DomainException('Enter the bank reference (3 to 80 characters).');
        }
        if ((int) Db::value('SELECT COUNT(*) FROM repayments WHERE bank_reference = ?', [$reference]) > 0) {
            throw new \DomainException('That bank reference has already been recorded.');
        }

        return (int) Db::tx(function () use ($loan, $user, $amount, $paidDate, $method, $reference, $note) {
            // Lock the schedule so two officers cannot allocate the same instalment twice.
            $rows = Db::all('SELECT * FROM repayment_schedule WHERE loan_id = ? ORDER BY number FOR UPDATE', [$loan['id']]);
            $outstanding = 0.0;
            foreach ($rows as $s) {
                $outstanding += (float) $s['total_due'] - (float) $s['paid_amount'];
            }
            if ($amount > round($outstanding, 2) + 0.004) {
                throw new \DomainException('The amount is more than the ' . money($outstanding) . ' still owing on this loan.');
            }
            $repId = Db::insert(
                'INSERT INTO repayments (loan_id, amount, paid_date, method, bank_reference, note, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$loan['id'], $amount, $paidDate, $method, $reference, mb_substr($note, 0, 255) ?: null, $user['id']]
            );
            $remaining = round($amount, 2);
            foreach ($rows as $s) {
                if ($remaining <= 0) {
                    break;
                }
                $left = round((float) $s['total_due'] - (float) $s['paid_amount'], 2);
                if ($left <= 0) {
                    continue;
                }
                $apply = min($left, $remaining);
                $newPaid = round((float) $s['paid_amount'] + $apply, 2);
                $full = $newPaid >= round((float) $s['total_due'], 2);
                Db::exec('INSERT INTO repayment_allocations (repayment_id, schedule_id, amount) VALUES (?, ?, ?)', [$repId, $s['id'], $apply]);
                Db::exec('UPDATE repayment_schedule SET paid_amount = ?, status = ?, paid_at = ? WHERE id = ?', [$newPaid, $full ? 'paid' : 'partial', $full ? date('Y-m-d H:i:s') : null, $s['id']]);
                $remaining = round($remaining - $apply, 2);
            }
            AuditLogger::log((int) $user['id'], 'repayment.recorded', 'repayment', $repId, ['loan_id' => $loan['id'], 'amount' => $amount]);
            if (round($outstanding - $amount, 2) <= 0.004) {
                Db::exec('UPDATE loans SET status = "settled", settled_at = NOW() WHERE id = ?', [$loan['id']]);
                ApplicationService::transition((int) $loan['application_id'], 'settled', (int) $user['id'], 'Loan fully repaid');
                NotificationService::notify((int) $loan['applicant_id'], 'Your loan is fully repaid', 'Thank you. Loan ' . $loan['loan_number'] . ' is settled.', '/applicant/loans/' . $loan['id']);
            }
            return $repId;
        });
    }

    public static function reconcile(int $repaymentId, array $user): void
    {
        $rep = Db::one('SELECT * FROM repayments WHERE id = ?', [$repaymentId]);
        if (!$rep) {
            throw new \DomainException('Payment not found.');
        }
        if ($rep['reconciled_at'] !== null) {
            throw new \DomainException('This payment is already reconciled.');
        }
        if ((int) $rep['recorded_by'] === (int) $user['id']) {
            throw new \DomainException('You recorded this payment, so a different finance officer must reconcile it against the bank statement.');
        }
        Db::exec('UPDATE repayments SET reconciled_by = ?, reconciled_at = NOW() WHERE id = ? AND reconciled_at IS NULL', [$user['id'], $repaymentId]);
        AuditLogger::log((int) $user['id'], 'repayment.reconciled', 'repayment', $repaymentId);
    }

    /** Indicative early-settlement figure: instalments already due in full, plus capital still to come. */
    public static function settlementFigure(int $loanId): float
    {
        $total = 0.0;
        foreach (self::schedule($loanId) as $s) {
            $paid = (float) $s['paid_amount'];
            if ($s['due_date'] <= date('Y-m-d')) {
                $total += max(0.0, (float) $s['total_due'] - $paid);
            } else {
                $total += max(0.0, (float) $s['principal_due'] - max(0.0, $paid - (float) $s['interest_due'] - (float) $s['fee_due']));
            }
        }
        return round($total, 2);
    }
}
