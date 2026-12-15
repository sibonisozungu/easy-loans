<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/** In-app notifications plus a short email. Emails never contain loan details, only a prompt to sign in. */
final class NotificationService
{
    public static function notify(int $userId, string $title, string $body = '', string $link = ''): void
    {
        Db::exec('INSERT INTO notifications (user_id, title, body, link) VALUES (?, ?, ?, ?)', [$userId, mb_substr($title, 0, 150), mb_substr($body, 0, 500), $link ?: null]);
        $u = Db::one('SELECT email, first_name FROM users WHERE id = ? AND status = "active"', [$userId]);
        if ($u) {
            Mailer::sendTemplate($u['email'], company('short_name') . ': ' . $title, [
                'heading' => $title,
                'greeting' => 'Hello ' . $u['first_name'] . ',',
                'paragraphs' => ['There is an update on your ' . company('short_name') . ' account. For your security the details are only shown after you sign in.'],
                'button' => ['label' => 'Open in your portal', 'url' => EmailTemplate::appUrl($link ?: '/portal')],
                'preheader' => $title,
            ]);
        }
    }
    /** Notify every active user with the given role. */
    public static function notifyRole(string $role, string $title, string $body = '', string $link = ''): void
    {
        $sql = 'SELECT id FROM users WHERE role = ? AND status = "active"';
        if ($role === 'finance') {
            // Consultants granted finance duties count as finance. With fewer than two such people, administrators
            // are included too, because payouts and repayments need a second person to verify them.
            $sql = 'SELECT id FROM users WHERE status = "active" AND (role = ? OR (role = "consultant" AND FIND_IN_SET("finance", granted_privileges)))';
            $people = Db::all($sql, [$role]);
            if (count($people) < 2) {
                $people = array_merge($people, Db::all('SELECT id FROM users WHERE role = "admin" AND status = "active"'));
            }
            foreach ($people as $u) {
                self::notify((int) $u['id'], $title, $body, $link);
            }
            return;
        }
        foreach (Db::all($sql, [$role]) as $u) {
            self::notify((int) $u['id'], $title, $body, $link);
        }
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }
}
