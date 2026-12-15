<?php
declare(strict_types=1);

// Run daily from cron (for example 07:00): repayment reminders and overdue notices.
require __DIR__ . '/../app/bootstrap.php';

use App\Services\ReminderService;

$n = ReminderService::run();
echo "Sent {$n['upcoming']} upcoming and {$n['overdue']} overdue reminder(s).\n";
