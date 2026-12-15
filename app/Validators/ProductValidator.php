<?php
declare(strict_types=1);

namespace App\Validators;

use App\Services\ProfileService;

/** Validates the loan product form. Used by the administrator screen and by staff change requests. */
final class ProductValidator
{
    /** @return array{errors: string[], values: array<string, mixed>} */
    public static function fromInput(array $in): array
    {
        $n = fn(string $k) => ProfileService::money($in[$k] ?? '');
        $min = $n('min_amount');
        $max = $n('max_amount');
        $rate = $n('interest_rate');
        $init = $n('initiation_fee');
        $svc = $n('monthly_service_fee');
        $minT = (int) ($in['min_term_months'] ?? 0);
        $maxT = (int) ($in['max_term_months'] ?? 0);
        $period = (string) ($in['interest_period'] ?? '');
        $mode = (string) ($in['initiation_fee_mode'] ?? '');

        $errors = [];
        if ($min === null || $max === null || $min <= 0 || $max < $min) {
            $errors[] = 'Enter a minimum and a maximum amount (maximum not below minimum).';
        }
        if ($minT < 1 || $maxT < $minT || $maxT > 120) {
            $errors[] = 'Enter a minimum and maximum term in months (1 to 120).';
        }
        if (!in_array($period, ['year', 'month'], true)) {
            $errors[] = 'Choose whether the interest rate is per month or per year.';
        }
        if ($rate === null || $rate < 0 || $rate > 100) {
            $errors[] = 'Enter the interest rate as a percentage between 0 and 100.';
        }
        if ($init === null || $init < 0 || $svc === null || $svc < 0) {
            $errors[] = 'Enter the initiation fee and the monthly service fee (0 if none).';
        }
        if (!in_array($mode, ['capitalised', 'separate'], true)) {
            $errors[] = 'Choose how the initiation fee is charged.';
        }
        return ['errors' => $errors, 'values' => [
            'description' => mb_substr(trim((string) ($in['description'] ?? '')), 0, 255) ?: null,
            'min_amount' => $min, 'max_amount' => $max, 'min_term_months' => $minT, 'max_term_months' => $maxT,
            'interest_rate' => $rate, 'interest_period' => $period, 'initiation_fee' => $init, 'initiation_fee_mode' => $mode,
            'monthly_service_fee' => $svc, 'is_active' => ($in['is_active'] ?? '') === '1' ? 1 : 0,
        ]];
    }
}
