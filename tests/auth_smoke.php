<?php
declare(strict_types=1);

/**
 * End-to-end login tests. Run inside the web container:
 *   docker compose exec web php tests/auth_smoke.php
 * Talks to the running Apache over HTTP and to the mock Google server.
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

require __DIR__ . '/Browser.php';

const SEED_PASSWORD = 'ChangeMe!12345';

$failures = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($ok || $detail === '' ? '' : "  [{$detail}]") . "\n";
    if (!$ok) {
        $failures++;
    }
}

function row(string $email): ?array
{
    $s = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
    $s->execute([$email]);
    return $s->fetch() ?: null;
}

$base = 'http://localhost:8180';
$pdo = Database::pdo();

// Clean slate so the suite can be re-run.
$pdo->exec('DELETE FROM login_attempts');
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
$pdo->exec("DELETE FROM users WHERE email LIKE '%@example.com'");
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
$pdo->exec("UPDATE users SET google_id = NULL WHERE email LIKE '%@easyloans.local'");

echo "Public pages and headers\n";
$b = new Browser();
$home = $b->get($base . '/');
check('home page loads', $home['status'] === 200 && str_contains(strip_tags($home['body']), 'Your Financial Growth Starts Here.'));
check('CSP header present', isset($b->lastHeaders['content-security-policy']));
check('X-Frame-Options DENY', ($b->lastHeaders['x-frame-options'] ?? '') === 'DENY');
$cookieHeaderSeen = true;
$health = $b->get($base . '/api/v1/public/health');
check('public API health returns JSON', $health['status'] === 200 && str_contains($health['body'], '"status":"ok"'));
$missing = $b->get($base . '/nope');
check('unknown route returns 404', $missing['status'] === 404);

echo "Access control\n";
$anon = $b->get($base . '/admin');
check('anonymous /admin redirects to login', str_ends_with($anon['url'], '/login') && $anon['status'] === 200);
$noCsrf = $b->post($base . '/login', ['email' => 'x@example.com', 'password' => 'whatever'], false);
check('POST without CSRF token rejected (403)', $noCsrf['status'] === 403);

echo "Password login for each role\n";
foreach (['applicant', 'consultant', 'admin', 'finance'] as $role) {
    $u = new Browser();
    $r = $u->login("{$role}@easyloans.local", SEED_PASSWORD);
    check("{$role} signs in and lands on /{$role}", str_ends_with($r['url'], "/{$role}") && str_contains($r['body'], ucfirst($role) . ' dashboard'), $r['url']);
    if ($role === 'applicant') {
        $forbidden = $u->get($base . '/admin');
        check('applicant blocked from /admin (403)', $forbidden['status'] === 403);
        $out = $u->logout();
        check('logout returns to login', str_ends_with($out['url'], '/login') && str_contains($out['body'], 'signed out'));
        $after = $u->get($base . '/applicant');
        check('session ended after logout', str_ends_with($after['url'], '/login'));
    }
}

echo "I'm not a robot (reCAPTCHA)\n";
$cp = new Browser();
$page = $cp->get($base . '/login');
check('login page shows the reCAPTCHA widget and loads Google script', str_contains($page['body'], 'g-recaptcha') && str_contains($page['body'], 'google.com/recaptcha/api.js'));
check('CSP allows reCAPTCHA on the login page only', str_contains($cp->lastHeaders['content-security-policy'] ?? '', 'recaptcha.google.com'));
$cp->get($base . '/about');
check('CSP on other pages stays strict', !str_contains($cp->lastHeaders['content-security-policy'] ?? '', 'unsafe-inline') && !str_contains($cp->lastHeaders['content-security-policy'] ?? '', 'recaptcha'));
$cp->sendCaptcha = false;
$r = $cp->login('applicant@easyloans.local', SEED_PASSWORD);
check('password login without the captcha token is refused', str_contains($r['body'], 'not a robot') && str_ends_with($r['url'], '/login'));
$r = $cp->post($base . '/register', ['_csrf' => $cp->csrf($base . '/register'), 'first_name' => 'No', 'last_name' => 'Captcha', 'email' => 'nocaptcha@example.com', 'password' => 'CorrectHorse123', 'password_confirm' => 'CorrectHorse123', 'consent' => '1']);
check('registration without the captcha token is refused', str_contains($r['body'], 'not a robot') && row('nocaptcha@example.com') === null);
$cp->sendCaptcha = true;
$r = $cp->login('applicant@easyloans.local', SEED_PASSWORD);
check('login with a captcha token succeeds', str_ends_with($r['url'], '/applicant'), $r['url']);
echo "Bad credentials and throttling\n";
$bad = new Browser();
$r = $bad->login('applicant@easyloans.local', 'wrong-password');
check('wrong password shows generic error', str_contains($r['body'], 'Incorrect email or password.'));
$r = $bad->login('nobody@example.com', 'wrong-password');
check('unknown email shows the same generic error', str_contains($r['body'], 'Incorrect email or password.'));
$t = new Browser();
$t->post($base . '/register', ['_csrf' => $t->csrf($base . '/register'), 'first_name' => 'Thro', 'last_name' => 'Ttle', 'email' => 'throttle@example.com', 'password' => 'CorrectHorse123', 'password_confirm' => 'CorrectHorse123', 'consent' => '1']);
$t->logout();
for ($i = 0; $i < 5; $i++) {
    $t->login('throttle@example.com', 'bad-guess-' . $i);
}
$r = $t->login('throttle@example.com', 'CorrectHorse123');
check('6th attempt is throttled even with the correct password', str_contains($r['body'], 'Too many failed attempts'));

echo "Registration\n";
$reg = new Browser();
$form = ['first_name' => 'Reg', 'last_name' => 'Tester', 'email' => 'reg.tester@example.com', 'password' => 'CorrectHorse123', 'password_confirm' => 'CorrectHorse123', 'consent' => '1'];
$r = $reg->post($base . '/register', ['_csrf' => $reg->csrf($base . '/register')] + $form);
check('valid registration lands on applicant dashboard', str_ends_with($r['url'], '/applicant'), $r['url']);
$u = row('reg.tester@example.com');
check('password stored hashed, role applicant, consent recorded', $u && $u['role'] === 'applicant' && str_starts_with((string) $u['password_hash'], '$') && $u['consent_at'] !== null);
$reg->logout();
$r = $reg->post($base . '/register', ['_csrf' => $reg->csrf($base . '/register')] + $form);
check('duplicate email rejected', str_contains($r['body'], 'already exists'));
$r = $reg->post($base . '/register', ['_csrf' => $reg->csrf($base . '/register')] + ['email' => 'weak@example.com', 'password' => 'short', 'password_confirm' => 'short'] + $form);
check('short password rejected', str_contains($r['body'], 'at least 10 characters') && row('weak@example.com') === null);
$r = $reg->post($base . '/register', ['_csrf' => $reg->csrf($base . '/register'), 'consent' => ''] + ['email' => 'noconsent@example.com'] + $form);
check('missing consent rejected', str_contains($r['body'], 'must accept') && row('noconsent@example.com') === null);

echo "Google sign-in (mock provider)\n";
$g = new Browser();
$login = $g->get($base . '/login');
check('Google button shown when configured', str_contains($login['body'], 'Continue with Google'));

$google = static function (Browser $br, string $mockUser, ?string $state = null): array {
    $start = $br->get('http://localhost:8180/auth/google', false);
    $loc = (string) $start['location'];
    if ($state !== null) {
        $loc = preg_replace('/state=[a-f0-9]+/', 'state=' . $state, $loc);
    }
    return $br->get($loc . '&mock_user=' . $mockUser);
};

$r = $google($g, 'newuser');
check('new Google user lands on applicant dashboard', str_ends_with($r['url'], '/applicant'), $r['url']);
$u = row('new.google.user@example.com');
check('account created: applicant, google_id set, no password, email verified', $u && $u['role'] === 'applicant' && $u['google_id'] === 'g-1001' && $u['password_hash'] === null && $u['email_verified_at'] !== null);
$g->logout();
$r = $google($g, 'newuser');
check('returning Google user signs in again without duplicate', str_ends_with($r['url'], '/applicant') && (int) $pdo->query("SELECT COUNT(*) FROM users WHERE google_id = 'g-1001'")->fetchColumn() === 1);
$g->logout();

$r = $g->login('new.google.user@example.com', 'anything-at-all');
check('Google-only account cannot sign in with a password', str_contains($r['body'], 'Incorrect email or password.'));

$r = $google(new Browser(), 'unverified');
check('Google account with unverified email is rejected', str_ends_with($r['url'], '/login') && str_contains($r['body'], 'verified email') && row('unverified@example.com') === null);

$bad = new Browser();
$r = $google($bad, 'newuser', str_repeat('a', 48));
check('tampered state parameter is rejected', str_ends_with($r['url'], '/login') && str_contains($r['body'], 'could not be verified'));

$r = (new Browser())->get($base . '/auth/google/callback?code=code-newuser&state=abc');
check('callback without a prior session state is rejected', str_ends_with($r['url'], '/login') && str_contains($r['body'], 'could not be verified'));

$cancel = new Browser();
$start = $cancel->get($base . '/auth/google', false);
parse_str((string) parse_url((string) $start['location'], PHP_URL_QUERY), $q);
$r = $cancel->get($base . '/auth/google/callback?error=access_denied&state=' . $q['state']);
check('cancelled Google sign-in returns to login with a message', str_ends_with($r['url'], '/login') && str_contains($r['body'], 'cancelled'));

$r = $google(new Browser(), 'admin');
check('existing staff account signs in via Google and keeps its role', str_ends_with($r['url'], '/admin'), $r['url']);
$a = row('admin@easyloans.local');
check('Google identity linked to existing verified account', $a['google_id'] === 'g-1005' && $a['password_hash'] !== null);

echo "Account takeover protection\n";
$v = new Browser();
$v->post($base . '/register', ['_csrf' => $v->csrf($base . '/register'), 'first_name' => 'Evil', 'last_name' => 'Pre', 'email' => 'victim@example.com', 'password' => 'AttackerKnows123', 'password_confirm' => 'AttackerKnows123', 'consent' => '1']);
$v->logout();
$r = $google(new Browser(), 'preregistered');
check('real owner signs in with Google', str_ends_with($r['url'], '/applicant'), $r['url']);
$u = row('victim@example.com');
check('pre-registered password is removed when Google verifies the address', $u['password_hash'] === null && $u['google_id'] === 'g-1004');
$r = (new Browser())->login('victim@example.com', 'AttackerKnows123');
check('attacker password no longer works', str_contains($r['body'], 'Incorrect email or password.'));

echo "Audit trail\n";
$n = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('auth.login','auth.login_failed','auth.google_linked','auth.google_failed','auth.logout','auth.forbidden')")->fetchColumn();
check('login events written to audit_logs', $n >= 10, (string) $n);

echo "\n" . ($failures === 0 ? 'ALL PASSED' : "{$failures} FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
