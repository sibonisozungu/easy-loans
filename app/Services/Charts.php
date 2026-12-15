<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Db;

/** Small server-rendered SVG bar charts and the data behind the dashboard charts. No JavaScript needed. */
final class Charts
{
    /**
     * @param string[] $labels
     * @param array<int, array{values: float[], class?: string, name?: string}> $series one or two series
     */
    public static function bars(array $labels, array $series, bool $money = false, string $title = ''): string
    {
        $w = 560;
        $h = 220;
        $left = $money ? 58 : 34;
        $bottom = 26;
        $top = 18;
        $plotW = $w - $left - 8;
        $plotH = $h - $top - $bottom;
        $max = 0.0;
        foreach ($series as $s) {
            $max = max($max, ...array_map('floatval', $s['values'] ?: [0]));
        }
        $max = self::niceMax($max);
        $n = max(1, count($labels));
        $group = $plotW / $n;
        $k = count($series);
        $barW = min(34, ($group * 0.7) / $k);
        $fmt = fn(float $v) => $money ? self::short($v) : (string) (int) round($v);

        $svg = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . e($title) . '">';
        for ($i = 0; $i <= 4; $i++) {
            $y = $top + $plotH - ($plotH * $i / 4);
            $svg .= '<line class="grid-line" x1="' . $left . '" x2="' . ($w - 8) . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '"/>';
            $svg .= '<text class="axis" x="' . ($left - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end">' . e($fmt($max * $i / 4)) . '</text>';
        }
        foreach ($labels as $i => $label) {
            $gx = $left + $group * $i + ($group - $barW * $k) / 2;
            foreach ($series as $j => $s) {
                $v = (float) ($s['values'][$i] ?? 0);
                $bh = $max > 0 ? $plotH * $v / $max : 0;
                $x = $gx + $barW * $j;
                $y = $top + $plotH - $bh;
                $tip = ($s['name'] ?? '') !== '' ? $s['name'] . ', ' : '';
                $svg .= '<rect class="bar ' . e($s['class'] ?? '') . '" x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barW - 2, 1) . '" height="' . round(max($bh, $v > 0 ? 1.5 : 0), 1) . '" rx="3"><title>' . e($tip . $label . ': ' . ($money ? money($v) : (int) $v)) . '</title></rect>';
                if ($k === 1 && $v > 0) {
                    $svg .= '<text class="val" x="' . round($x + ($barW - 2) / 2, 1) . '" y="' . round($y - 5, 1) . '" text-anchor="middle">' . e($fmt($v)) . '</text>';
                }
            }
            $svg .= '<text class="axis" x="' . round($left + $group * $i + $group / 2, 1) . '" y="' . ($h - 8) . '" text-anchor="middle">' . e($label) . '</text>';
        }
        return $svg . '</svg>';
    }

    /** Applications submitted in each of the last $weeks weeks (Monday to Sunday). */
    public static function applicationsPerWeek(int $weeks = 8): array
    {
        $start = new \DateTimeImmutable('monday this week');
        $labels = [];
        $values = [];
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $from = $start->modify("-{$i} week");
            $labels[] = $from->format('j M');
            $values[] = (int) Db::value('SELECT COUNT(*) FROM applications WHERE submitted_at >= ? AND submitted_at < ?', [$from->format('Y-m-d'), $from->modify('+1 week')->format('Y-m-d')]);
        }
        return [$labels, $values];
    }

    /** Money paid out and money received in each of the last $months months. */
    public static function cashPerMonth(int $months = 6): array
    {
        $start = new \DateTimeImmutable('first day of this month');
        $labels = [];
        $out = [];
        $in = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $from = $start->modify("-{$i} month");
            $to = $from->modify('+1 month');
            $labels[] = $from->format('M');
            $out[] = (float) Db::value('SELECT COALESCE(SUM(principal), 0) FROM loans WHERE disbursed_on >= ? AND disbursed_on < ?', [$from->format('Y-m-d'), $to->format('Y-m-d')]);
            $in[] = (float) Db::value('SELECT COALESCE(SUM(amount), 0) FROM repayments WHERE paid_date >= ? AND paid_date < ?', [$from->format('Y-m-d'), $to->format('Y-m-d')]);
        }
        return [$labels, $out, $in];
    }

    /** Overdue amounts on active loans, by how many days late the instalment is. */
    public static function arrearsAgeing(): array
    {
        $row = Db::one(
            'SELECT
                COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), s.due_date) BETWEEN 1 AND 30 THEN s.total_due - s.paid_amount END), 0) AS b1,
                COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), s.due_date) BETWEEN 31 AND 60 THEN s.total_due - s.paid_amount END), 0) AS b2,
                COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), s.due_date) BETWEEN 61 AND 90 THEN s.total_due - s.paid_amount END), 0) AS b3,
                COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), s.due_date) > 90 THEN s.total_due - s.paid_amount END), 0) AS b4
             FROM repayment_schedule s JOIN loans l ON l.id = s.loan_id
             WHERE l.status = "active" AND s.status <> "paid" AND s.due_date < CURDATE()'
        ) ?? [];
        return [['1-30 days', '31-60 days', '61-90 days', '90+ days'], [(float) ($row['b1'] ?? 0), (float) ($row['b2'] ?? 0), (float) ($row['b3'] ?? 0), (float) ($row['b4'] ?? 0)]];
    }

    private static function niceMax(float $v): float
    {
        if ($v <= 0) {
            return 4;
        }
        // Pick a round step so the four grid lines land on round numbers.
        $step = $v / 4;
        $mag = 10 ** floor(log10($step));
        foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) {
            if ($step <= $m * $mag) {
                return max(4, 4 * $m * $mag);
            }
        }
        return 40 * $mag;
    }

    private static function short(float $v): string
    {
        if ($v >= 1_000_000) {
            return 'R' . rtrim(rtrim(number_format($v / 1_000_000, 1, '.', ''), '0'), '.') . 'm';
        }
        if ($v >= 1000) {
            return 'R' . rtrim(rtrim(number_format($v / 1000, 1, '.', ''), '0'), '.') . 'k';
        }
        return 'R' . (int) round($v);
    }
}
