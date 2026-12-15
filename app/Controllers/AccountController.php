<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditLogger;

final class AccountController extends Controller
{
    public function password(Request $r): Response
    {
        $u = $this->user();
        return $this->view('shared/password', ['title' => 'Change password', 'forced' => (bool) $u['must_change_password'], 'hasPassword' => $u['password_hash'] !== null]);
    }

    public function savePassword(Request $r): Response
    {
        $u = $this->user();
        $new = (string) ($r->post['password'] ?? '');
        $errors = [];
        if ($u['password_hash'] !== null && !password_verify((string) ($r->post['current_password'] ?? ''), $u['password_hash'])) {
            $errors[] = 'Your current password is not correct.';
        }
        if (strlen($new) < 10 || strlen($new) > 72) {
            $errors[] = 'The new password must be 10 to 72 characters.';
        } elseif ($new !== (string) ($r->post['password_confirm'] ?? '')) {
            $errors[] = 'The new passwords do not match.';
        }
        if ($errors) {
            return $this->fail('/account/password', $errors);
        }
        Db::exec('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        AuditLogger::log((int) $u['id'], 'auth.password_changed', 'user', (int) $u['id']);
        $this->flash('success', 'Your password has been changed.');
        return $this->redirect('/portal');
    }
}
