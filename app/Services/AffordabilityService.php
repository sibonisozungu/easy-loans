<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/**
 * Affordability test used by consultants. The maximum share of disposable income that the instalment
 * may take (AFFORDABILITY_MAX_RATIO) is a placeholder until the company supplies its lending policy.
 */
final class AffordabilityService
{
    public static function maxRatio(): float
    {
        return min(1.0, max(0.05, (float) Env::get('AFFORDABILITY_MAX_RATIO', '0.40')));
    }

    /** @return array<string, float|bool> */
    public static function calculate(float $netIncome, array $expenses, float $installment): array
    {
        $totalExpenses = round(array_sum($expenses), 2);
        $disposable = round($netIncome - $totalExpenses, 2);
        $ratio = self::maxRatio();
        return [
            'total_expenses' => $totalExpenses,
            'disposable' => $disposable,
            'max_ratio' => $ratio,
            'max_installment' => max(0.0, round($disposable * $ratio, 2)),
            'affordable' => $disposable > 0 && $installment <= $disposable * $ratio,
        ];
    }
}
