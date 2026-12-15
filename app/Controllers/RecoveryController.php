<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuditLogger;
use App\Services\AuthService;
use App\Services\Captcha;
use App\Services\TokenService;

/** Forgot password, reset password and email verification. */
final class RecoveryController extends Controller
{
    private const SAME_ANSWER = 'If an account exists for that email address, we have sent a link to reset the password. It is valid for 1 hour.';

    public function showForgot(Request $r): Response
    {
        return $this->private($this->view('auth/forgot', ['title' => 'Forgot password', 'old' => Session::pullOld()], 'public'));
    }

    public function forgot(Request $r): Response
    {
        if (!Captcha::verify($r->ip)) {
            return $this->fail('/forgot-password', 'Please confirm that you are not a robot.');
        }
        $email = strtolower($r->input('email'));
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? Db::one('SELECT * FROM users WHERE email = ? AND status = "active"', [$email]) : null;
        // The answer is identical whether or not the account exists, so this form cannot be used to find accounts.
        if ($user && !TokenService::throttled((int) $user['id'], 'reset_password')) {
            TokenService::sendReset($user);
            AuditLogger::log((int) $user['id'], 'auth.reset_requested', 'user', (int) $user['id']);
        }
        $this->flash('success', self::SAME_ANSWER);
        return $this->redirect('/login');
    }

    public function showReset(Request $r, string $token): Response
    {
        if (!TokenService::find($token, 'reset_password')) {
            return $this->fail('/forgot-password', 'This reset link is invalid or has expired. Request a new one.');
        }
        return $this->private($this->view('auth/reset', ['title' => 'Choose a new password', 'token' => $token], 'public'));
    }

    public function reset(Request $r, string $token): Response
    {
        $row = TokenService::find($token, 'reset_password');
        if (!$row) {
            return $this->fail('/forgot-password', 'This reset link is invalid or has expired. Request a new one.');
        }
        $new = (string) ($r->post['password'] ?? '');
        if (strlen($new) < 10 || strlen($new) > 72) {
            return $this->fail('/reset-password/' . $token, 'The new password must be 10 to 72 characters.');
        }
        if ($new !== (string) ($r->post['password_confirm'] ?? '')) {
            return $this->fail('/reset-password/' . $token, 'The passwords do not match.');
        }
        $user = Db::one('SELECT id, email FROM users WHERE id = ? AND status = "active"', [$row['user_id']]);
        if (!$user) {
            return $this->fail('/forgot-password', 'This reset link is invalid or has expired. Request a new one.');
        }
        Db::tx(function () use ($row, $new, $user) {
            Db::exec('UPDATE users SET password_hash = ?, must_change_password = 0, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            Db::exec('UPDATE user_tokens SET used_at = NOW() WHERE user_id = ? AND type = "reset_password" AND used_at IS NULL', [$user['id']]);
            Db::exec('DELETE FROM login_attempts WHERE email = ?', [$user['email']]);
        });
        AuditLogger::log((int) $user['id'], 'auth.password_reset', 'user', (int) $user['id']);
        $this->flash('success', 'Your password has been changed. You can sign in now.');
        return $this->redirect('/login');
    }

    public function verify(Request $r, string $token): Response
    {
        $row = TokenService::find($token, 'verify_email');
        $signedIn = AuthService::currentUser();
        if (!$row) {
            $this->flash('danger', 'This verification link is invalid or has expired. Sign in and request a new one.');
            return $this->redirect($signedIn ? '/portal' : '/login');
        }
        Db::exec('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?', [$row['user_id']]);
        TokenService::markUsed((int) $row['id']);
        AuditLogger::log((int) $row['user_id'], 'auth.email_verified', 'user', (int) $row['user_id']);
        $this->flash('success', 'Thank you. Your email address is confirmed.');
        return $this->private($this->redirect($signedIn ? '/portal' : '/login'));
    }

    public function resendVerification(Request $r): Response
    {
        $u = $this->user();
        if ($u['email_verified_at'] !== null) {
            return $this->redirect('/portal');
        }
        if (TokenService::throttled((int) $u['id'], 'verify_email')) {
            return $this->fail('/portal', 'You have asked for several emails recently. Please check your inbox and spam folder, or try again later.');
        }
        TokenService::sendVerification($u);
        $this->flash('success', 'We have sent a new confirmation email to ' . $u['email'] . '.');
        return $this->redirect('/portal');
    }

    /** Pages that carry or follow a secret link must not leak it in the Referer header. */
    private function private(Response $r): Response
    {
        $r->headers['Referrer-Policy'] = 'no-referrer';
        return $r;
    }
}
