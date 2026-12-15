<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Repayment reminders, run daily from cron. Each reminder is sent once per instalment:
 * a heads-up 3 days before the due date, then overdue notices at 1, 7, 14 and 30 days.
 * If the job misses a day it catches up with the most serious notice that applies.
 */
final class ReminderService
{
    private const OVERDUE_STEPS = [30, 14, 7, 1];

    /** @return array{upcoming: int, overdue: int} */
    public static function run(): array
    {
        $counts = ['upcoming' => 0, 'overdue' => 0];
        $rows = Db::all(
            'SELECT s.id, s.due_date, s.total_due, s.paid_amount, l.id AS loan_id, l.loan_number, l.applicant_id, DATEDIFF(CURDATE(), s.due_date) AS days_late
             FROM repayment_schedule s JOIN loans l ON l.id = s.loan_id JOIN users u ON u.id = l.applicant_id AND u.status = "active"
             WHERE l.status = "active" AND s.status <> "paid" AND s.due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)'
        );
        foreach ($rows as $s) {
            $left = money((float) $s['total_due'] - (float) $s['paid_amount']);
            $link = '/applicant/loans/' . $s['loan_id'];
            $daysLate = (int) $s['days_late'];
            if ($daysLate <= 0) {
                if (self::claim((int) $s['id'], 'upcoming')) {
                    NotificationService::notify((int) $s['applicant_id'], 'Instalment due soon', "{$left} is due on " . date_fmt($s['due_date']) . " for loan {$s['loan_number']}.", $link);
                    $counts['upcoming']++;
                }
                continue;
            }
            foreach (self::OVERDUE_STEPS as $step) {
                if ($daysLate >= $step) {
                    if (self::claim((int) $s['id'], 'overdue_' . $step)) {
                        NotificationService::notify((int) $s['applicant_id'], 'Instalment overdue', "{$left} was due on " . date_fmt($s['due_date']) . " ({$daysLate} days ago) for loan {$s['loan_number']}. Please pay as soon as you can.", $link);
                        $counts['overdue']++;
                    }
                    break;
                }
            }
        }
        if ($counts['overdue'] > 0) {
            NotificationService::notifyRole('finance', 'Overdue instalments', $counts['overdue'] . ' overdue notice(s) were sent today.', '/finance');
        }
        return $counts;
    }

    /** Records that a reminder was sent. Returns false if it was already sent. */
    private static function claim(int $scheduleId, string $kind): bool
    {
        return Db::exec('INSERT IGNORE INTO reminders_sent (schedule_id, kind) VALUES (?, ?)', [$scheduleId, $kind]) === 1;
    }
}
