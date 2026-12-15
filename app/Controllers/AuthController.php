<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\AuthService;
use App\Services\GoogleOAuth;

final class AuthController
{
    private AuthService $auth;
    private GoogleOAuth $google;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->google = new GoogleOAuth();
    }

    public function showLogin(Request $r): Response
    {
        return Response::html(View::render('auth/login', [
            'title' => 'Sign in',
            'seo' => ['title' => 'Sign in | ' . company('name'), 'description' => 'Sign in to your ' . company('name') . ' applicant portal.', 'path' => '/login'],
            'old' => Session::pullOld(),
            'googleEnabled' => $this->google->isConfigured(),
        ]))->indexable();
    }

    public function login(Request $r): Response
    {
        if (!\App\Services\Captcha::verify($r->ip)) {
            Session::flash('danger', 'Please confirm that you are not a robot.');
            Session::old(['email' => $r->input('email')]);
            return Response::redirect('/login');
        }
        $result = $this->auth->attempt($r->input('email'), (string) ($r->post['password'] ?? ''));
        if ($result['user'] === null) {
            Session::flash('danger', $result['error']);
            Session::old(['email' => $r->input('email')]);
            return Response::redirect('/login');
        }
        return Response::redirect('/portal');
    }

    public function showRegister(Request $r): Response
    {
        return Response::html(View::render('auth/register', [
            'title' => 'Create your account',
            'seo' => ['title' => 'Register | ' . company('name'), 'description' => 'Create your ' . company('name') . ' account to apply for a personal or business loan online.', 'path' => '/register'],
            'old' => Session::pullOld(),
            'googleEnabled' => $this->google->isConfigured(),
        ]))->indexable();
    }

    public function register(Request $r): Response
    {
        $input = [
            'first_name' => $r->input('first_name'),
            'last_name' => $r->input('last_name'),
            'email' => $r->input('email'),
            'password' => (string) ($r->post['password'] ?? ''),
            'password_confirm' => (string) ($r->post['password_confirm'] ?? ''),
            'consent' => $r->input('consent'),
        ];
        if (!\App\Services\Captcha::verify($r->ip)) {
            Session::flash('danger', 'Please confirm that you are not a robot.');
            Session::old(['first_name' => $input['first_name'], 'last_name' => $input['last_name'], 'email' => $input['email']]);
            return Response::redirect('/register');
        }
        $result = $this->auth->register($input);
        if ($result['errors']) {
            Session::flash('danger', implode(' ', $result['errors']));
            Session::old(['first_name' => $input['first_name'], 'last_name' => $input['last_name'], 'email' => $input['email']]);
            return Response::redirect('/register');
        }
        // Sign the new applicant straight in.
        $login = $this->auth->attempt($input['email'], $input['password']);
        if ($login['user'] === null) {
            Session::flash('success', 'Account created. Please sign in.');
            return Response::redirect('/login');
        }
        Session::flash('success', 'Welcome to ' . company('short_name') . '. Your account has been created.');
        return Response::redirect('/portal');
    }

    public function logout(Request $r): Response
    {
        $this->auth->logout();
        Session::start();
        Session::flash('success', 'You have been signed out.');
        return Response::redirect('/login');
    }

    public function googleRedirect(Request $r): Response
    {
        if (!$this->google->isConfigured()) {
            return Response::redirect('/login');
        }
        $state = bin2hex(random_bytes(24));
        $_SESSION['google_state'] = $state;
        return Response::redirect($this->google->authorizationUrl($state));
    }

    public function googleCallback(Request $r): Response
    {
        $expected = $_SESSION['google_state'] ?? null;
        unset($_SESSION['google_state']);
        $state = (string) ($r->query['state'] ?? '');

        if (!$this->google->isConfigured() || !is_string($expected) || !hash_equals($expected, $state)) {
            return $this->googleFail('Google sign-in could not be verified. Please try again.', 'state_mismatch');
        }
        if (!empty($r->query['error']) || empty($r->query['code']) || !is_string($r->query['code'])) {
            return $this->googleFail('Google sign-in was cancelled.', 'cancelled');
        }
        try {
            $profile = $this->google->fetchProfile($r->query['code']);
        } catch (\Throwable $e) {
            error_log('Google OAuth error: ' . $e->getMessage());
            $profile = null;
        }
        if ($profile === null) {
            return $this->googleFail('We could not complete sign-in with Google. Please try again.', 'profile_failed');
        }
        $result = $this->auth->loginWithGoogle($profile);
        if ($result['user'] === null) {
            return $this->googleFail($result['error'], 'rejected');
        }
        return Response::redirect('/portal');
    }

    private function googleFail(string $message, string $reason): Response
    {
        AuditLogger::log(null, 'auth.google_failed', null, null, ['reason' => $reason]);
        Session::flash('danger', $message);
        return Response::redirect('/login');
    }
}
