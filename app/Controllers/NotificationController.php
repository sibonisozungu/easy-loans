<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;

final class NotificationController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        $rows = Db::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100', [$u['id']]);
        return $this->view('shared/notifications', ['title' => 'Notifications', 'rows' => $rows]);
    }

    /** Marks everything read, or one item, then goes to its link (links are always local paths). */
    public function open(Request $r, string $id): Response
    {
        $u = $this->user();
        $n = Db::one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int) $id, $u['id']]) ?? $this->abort(404);
        Db::exec('UPDATE notifications SET read_at = NOW() WHERE id = ? AND read_at IS NULL', [$n['id']]);
        $link = (string) $n['link'];
        return $this->redirect(str_starts_with($link, '/') && !str_starts_with($link, '//') ? $link : '/notifications');
    }

    public function readAll(Request $r): Response
    {
        $u = $this->user();
        Db::exec('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$u['id']]);
        return $this->redirect('/notifications');
    }
}
