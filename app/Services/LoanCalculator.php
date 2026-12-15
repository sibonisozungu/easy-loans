<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Amortising loan maths. Interest can be quoted per month or per year, and the initiation fee can be:
 *  - capitalised: added to the amount borrowed, so it earns interest and is repaid inside the instalments, or
 *  - separate: charged on top of the loan with no interest on it, spread evenly over the instalments.
 * The monthly service fee is added to every instalment. Everything is rounded to cents and the last
 * instalment absorbs rounding differences, so the schedule always clears the balance exactly.
 */
final class LoanCalculator
{
    /**
     * @return array{installment: float, total_repayable: float, interest_total: float, fees_total: float, capital: float,
     *               schedule: array<int, array<string, mixed>>}
     */
    public static function quote(float $amount, int $months, float $rate, string $period, float $initiationFee, float $serviceFee, string $mode = 'capitalised', ?\DateTimeImmutable $firstDue = null): array
    {
        $firstDue ??= new \DateTimeImmutable('today +1 month');
        $monthly = $period === 'month' ? $rate / 100 : $rate / 100 / 12;
        $separate = $mode === 'separate';
        $capital = $separate ? round($amount, 2) : round($amount + $initiationFee, 2);

        $base = $monthly > 0 ? $capital * $monthly / (1 - pow(1 + $monthly, -$months)) : $capital / $months;
        $base = round($base, 2);
        $feeShare = $separate ? round($initiationFee / $months, 2) : 0.0;

        $balance = $capital;
        $rows = [];
        $total = 0.0;
        $interestTotal = 0.0;
        $feeLeft = $separate ? round($initiationFee, 2) : 0.0;
        for ($i = 1; $i <= $months; $i++) {
            $interest = round($balance * $monthly, 2);
            $principal = $i === $months ? round($balance, 2) : round($base - $interest, 2);
            $balance = round($balance - $principal, 2);
            $share = $i === $months ? $feeLeft : $feeShare;
            $feeLeft = round($feeLeft - $share, 2);
            $fee = round($serviceFee + $share, 2);
            $rowTotal = round($principal + $interest + $fee, 2);
            $total += $rowTotal;
            $interestTotal += $interest;
            $rows[] = [
                'number' => $i,
                'due_date' => self::addMonths($firstDue, $i - 1)->format('Y-m-d'),
                'principal_due' => $principal,
                'interest_due' => $interest,
                'fee_due' => $fee,
                'total_due' => $rowTotal,
            ];
        }
        return [
            'installment' => round($base + $serviceFee + $feeShare, 2),
            'total_repayable' => round($total, 2),
            'interest_total' => round($interestTotal, 2),
            'fees_total' => round($initiationFee + $serviceFee * $months, 2),
            'capital' => $capital,
            'schedule' => $rows,
        ];
    }

    /** Quote using a product, offer or loan row (they all carry the same pricing columns). */
    public static function quoteFrom(array $pricing, float $amount, int $months, ?\DateTimeImmutable $firstDue = null): array
    {
        return self::quote(
            $amount, $months, (float) $pricing['interest_rate'], (string) ($pricing['interest_period'] ?? 'year'),
            (float) $pricing['initiation_fee'], (float) $pricing['monthly_service_fee'], (string) ($pricing['initiation_fee_mode'] ?? 'capitalised'), $firstDue
        );
    }

    /** Add months keeping the original day where possible (31 Jan + 1 month = 28/29 Feb). */
    public static function addMonths(\DateTimeImmutable $date, int $months): \DateTimeImmutable
    {
        $day = (int) $date->format('j');
        $first = $date->modify('first day of this month')->modify("+{$months} month");
        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), min($day, (int) $first->format('t')));
    }
}
