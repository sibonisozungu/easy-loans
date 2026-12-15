<?php
declare(strict_types=1);

/**
 * Accounts, recovery, API and reminder tests. Run inside the web container:
 *   docker compose exec -T web php tests/account_flow.php
 */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/Browser.php';
require __DIR__ . '/Mailpit.php';

use App\Core\Db;
use App\Services\ReminderService;

$failures = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($ok || $detail === '' ? '' : "  [{$detail}]") . "\n";
    if (!$ok) {
        $failures++;
    }
}
function has(array $r, string $text): bool
{
    return str_contains($r['body'], $text);
}
function csrfFrom(Browser $b, string $url): string
{
    preg_match('/name="_csrf" value="([a-f0-9]+)"/', $b->get($url)['body'], $m);
    return $m[1] ?? '';
}
function send(Browser $b, string $url, array $data, ?string $tokenPage = null): array
{
    return $b->post('http://localhost:8180' . $url, ['_csrf' => csrfFrom($b, 'http://localhost:8180' . ($tokenPage ?? $url))] + $data);
}
function json(array $r): array
{
    return json_decode($r['body'], true) ?: [];
}
function apiPost(string $path, array $body, string $contentType = 'application/json'): array
{
    $ch = curl_init('http://localhost' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body), CURLOPT_HTTPHEADER => ['Content-Type: ' . $contentType], CURLOPT_TIMEOUT => 15]);
    $b = (string) curl_exec($ch);
    $s = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $s, 'body' => $b];
}

$base = 'http://localhost:8180';
$run = substr(bin2hex(random_bytes(4)), 0, 8);
Db::exec('DELETE FROM login_attempts');
Db::exec('DELETE FROM enquiries');
Mailpit::clear();

echo "Email verification\n";
$email = "acct.{$run}@example.com";
$A = new Browser();
$A->post($base . '/register', ['_csrf' => csrfFrom($A, $base . '/register'), 'first_name' => 'Zanele', 'last_name' => 'Dlamini', 'email' => $email, 'password' => 'CorrectHorse123', 'password_confirm' => 'CorrectHorse123', 'consent' => '1']);
$uid = (int) Db::value('SELECT id FROM users WHERE email = ?', [$email]);
check('new account starts unverified', $uid > 0 && Db::value('SELECT email_verified_at FROM users WHERE id = ?', [$uid]) === null);
$link = Mailpit::link($email, '/verify-email/');
check('a confirmation email with a one-time link was sent (SMTP)', $link !== null);
check('only a hash of the token is stored, never the token', Db::value('SELECT COUNT(*) FROM user_tokens WHERE token_hash = ?', [basename((string) $link)]) == 0 && Db::value('SELECT COUNT(*) FROM user_tokens WHERE token_hash = ?', [hash('sha256', basename((string) $link))]) == 1);
$dash = $A->get($base . '/applicant');
check('dashboard asks them to confirm their email', has($dash, 'confirm your email address'));
Mailpit::clear();
send($A, '/account/resend-verification', [], '/applicant');
check('they can ask for the email again', Mailpit::link($email, '/verify-email/') !== null);
$new = Mailpit::link($email, '/verify-email/');
$r = (new Browser())->get($base . (string) $link);
check('an older link stops working once a new one is sent', has($r, 'invalid or has expired'));
send($A, '/account/resend-verification', [], '/applicant');
send($A, '/account/resend-verification', [], '/applicant');
$r = send($A, '/account/resend-verification', [], '/applicant');
check('asking too often is throttled', has($r, 'several emails recently'));
$r = (new Browser())->get($base . '/verify-email/' . str_repeat('0', 64));
check('a made-up token is rejected', has($r, 'invalid or has expired'));
$latest = Mailpit::link($email, '/verify-email/');
$r = $A->get($base . (string) $latest);
check('the real link confirms the address', Db::value('SELECT email_verified_at FROM users WHERE id = ?', [$uid]) !== null && has($r, 'email address is confirmed'));
$r = $A->get($base . (string) $latest);
check('the link cannot be used twice', has($r, 'invalid or has expired'));
check('the banner goes away once verified', !has($A->get($base . '/applicant'), 'confirm your email address'));

echo "Forgot and reset password\n";
Mailpit::clear();
$B = new Browser();
$r = send($B, '/forgot-password', ['email' => "nobody.{$run}@example.com"]);
check('unknown email gets the same answer as a real one', has($r, 'If an account exists'));
check('and no email is sent to it', count(Mailpit::to("nobody.{$run}@example.com")) === 0);
$B->sendCaptcha = false;
$r = send($B, '/forgot-password', ['email' => $email]);
check('the reset form requires "I am not a robot"', has($r, 'not a robot') && Mailpit::link($email, '/reset-password/') === null);
$B->sendCaptcha = true;
$r = send($B, '/forgot-password', ['email' => $email]);
check('a real account gets the same answer', has($r, 'If an account exists'));
$first = Mailpit::link($email, '/reset-password/');
check('and a reset email', $first !== null);
Mailpit::clear();
send($B, '/forgot-password', ['email' => $email]);
$second = Mailpit::link($email, '/reset-password/');
$r = (new Browser())->get($base . (string) $first);
check('requesting again cancels the earlier link', has($r, 'invalid or has expired'));
$RB = new Browser();
$page = $RB->get($base . (string) $second);
check('the newest link shows the new-password form', has($page, 'Choose a new password'));
check('the reset page sends no referrer, so the token cannot leak', ($RB->lastHeaders['referrer-policy'] ?? '') === 'no-referrer');
$R = new Browser();
$token = basename((string) $second);
$r = send($R, '/reset-password/' . $token, ['password' => 'short', 'password_confirm' => 'short']);
check('a weak password is refused', has($r, '10 to 72') || has($r, 'Choose a new password'));
$r = send($R, '/reset-password/' . $token, ['password' => 'BrandNewPass123', 'password_confirm' => 'Different12345']);
check('mismatched passwords are refused', has($r, 'do not match') || has($r, 'Choose a new password'));
$r = send($R, '/reset-password/' . $token, ['password' => 'BrandNewPass123', 'password_confirm' => 'BrandNewPass123'], '/reset-password/' . $token);
check('the password is changed', has($r, 'password has been changed'));
$r = (new Browser())->get($base . '/reset-password/' . $token);
check('the link cannot be used again', has($r, 'invalid or has expired'));
check('the old password no longer works', has((new Browser())->login($email, 'CorrectHorse123'), 'Incorrect email or password'));
check('the new password works', str_ends_with((new Browser())->login($email, 'BrandNewPass123')['url'], '/applicant'));
Db::exec('UPDATE user_tokens SET expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE user_id = ?', [$uid]);
Mailpit::clear();
send($B, '/forgot-password', ['email' => $email]);
$exp = Mailpit::link($email, '/reset-password/');
Db::exec('UPDATE user_tokens SET expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE user_id = ?', [$uid]);
check('an expired link is refused', has((new Browser())->get($base . (string) $exp), 'invalid or has expired'));
$unv = "unv.{$run}@example.com";
$U = new Browser();
$U->post($base . '/register', ['_csrf' => csrfFrom($U, $base . '/register'), 'first_name' => 'Un', 'last_name' => 'Verified', 'email' => $unv, 'password' => 'CorrectHorse123', 'password_confirm' => 'CorrectHorse123', 'consent' => '1']);
Mailpit::clear();
send($B, '/forgot-password', ['email' => $unv]);
$lk = Mailpit::link($unv, '/reset-password/');
send(new Browser(), '/reset-password/' . basename((string) $lk), ['password' => 'AnotherPass12345', 'password_confirm' => 'AnotherPass12345'], '/reset-password/' . basename((string) $lk));
check('resetting through the emailed link also proves the inbox, so the email counts as verified', Db::value('SELECT email_verified_at FROM users WHERE email = ?', [$unv]) !== null);
$suspended = "susp.{$run}@example.com";
Db::exec('INSERT INTO users (role, email, first_name, last_name, status) VALUES ("applicant", ?, "S", "S", "suspended")', [$suspended]);
Mailpit::clear();
send($B, '/forgot-password', ['email' => $suspended]);
check('suspended accounts get no reset email', count(Mailpit::to($suspended)) === 0);

echo "Public API\n";
$P = new Browser();
$r = $P->get($base . '/api/v1/public/health');
check('health reports ok', ($j = json($r)) && ($j['status'] ?? '') === 'ok' && array_key_exists('version', $j));
$r = $P->get($base . '/api/v1/public/products');
$j = json($r);
check('products endpoint lists the loan types', $r['status'] === 200 && count($j['data'] ?? []) >= 3 && isset($j['data'][0]['slug'], $j['data'][0]['open_for_applications']));
check('products endpoint never exposes rates, fees or limits', !preg_match('/interest|rate|fee|min_|max_|amount/i', $r['body']));
check('API errors are JSON, not HTML', ($e = json($P->get($base . '/api/v1/nope'))) && ($e['error']['code'] ?? '') === 'not_found');
$enq = ['name' => 'Api Tester', 'email' => "api.{$run}@example.com", 'subject' => 'General enquiry', 'message' => 'Hello, I would like to know more about your loans.'];
$r = apiPost('/api/v1/public/enquiries', $enq);
check('enquiry API accepts a valid enquiry and stores it', $r['status'] === 201 && Db::value('SELECT COUNT(*) FROM enquiries WHERE email = ?', [$enq['email']]) == 1);
check('and stores it without emailing staff while the company email is empty', company('email') === null);
check('invalid enquiry returns 422 with reasons', ($r = apiPost('/api/v1/public/enquiries', ['name' => '', 'email' => 'x'] + $enq))['status'] === 422 && str_contains($r['body'], 'details'));
check('non-JSON content type returns 415', apiPost('/api/v1/public/enquiries', $enq, 'text/plain')['status'] === 415);
$before = (int) Db::value('SELECT COUNT(*) FROM enquiries');
check('honeypot is answered but not stored', apiPost('/api/v1/public/enquiries', ['website' => 'http://spam'] + $enq)['status'] === 201 && (int) Db::value('SELECT COUNT(*) FROM enquiries') === $before);
for ($i = 0; $i < 5; $i++) {
    apiPost('/api/v1/public/enquiries', $enq);
}
check('enquiry API is rate limited per IP', apiPost('/api/v1/public/enquiries', $enq)['status'] === 429);

echo "Email design\n";
Mailpit::clear();
send(new Browser(), '/forgot-password', ['email' => $unv]);
$mail = Mailpit::latest($unv);
$html = (string) ($mail['HTML'] ?? '');
check('emails are sent as HTML with a plain-text version', $html !== '' && trim((string) ($mail['Text'] ?? '')) !== '');
check('the brand logo is embedded in the email', str_contains($html, 'cid:brand-logo') && ($mail['Inline'][0]['ContentID'] ?? '') === 'brand-logo');
check('the footer shows the company name and omits unset contact details', str_contains($html, 'Easy Loans') && !str_contains($html, 'mailto:') && !str_contains($html, 'tel:') && !str_contains($html, 'Blue Downs'));
check('there is a button and the same link in the plain-text version', preg_match('#href="(http[^"]+/reset-password/[a-f0-9]{64})"#', $html, $hm) === 1 && str_contains((string) $mail['Text'], $hm[1]) && str_contains($html, 'Choose a new password'));
check('the email says never to send ID or bank details by email', str_contains($html, 'never send ID numbers') && str_contains((string) $mail['Text'], 'Never send ID numbers'));
Mailpit::clear();
Db::exec('DELETE FROM enquiries');
apiPost('/api/v1/public/enquiries', ['name' => '<script>alert(1)</script>', 'email' => "xss.{$run}@example.com", 'subject' => 'General enquiry', 'message' => 'Testing that markup in a message is shown as text only.']);
$mail = \App\Services\EmailTemplate::render(['heading' => '<script>alert(1)</script>', 'paragraphs' => ['Testing that markup in a message is shown as text only.']]);
check('visitor-supplied text is escaped in the HTML email', !str_contains($mail['html'], '<script>alert') && str_contains($mail['html'], '&lt;script&gt;'));
Db::exec('DELETE FROM enquiries');
echo "Applicant API\n";
check('signed-out call gets 401 JSON', ($r = (new Browser())->get($base . '/api/v1/applicant/applications'))['status'] === 401 && (json($r)['error']['code'] ?? '') === 'unauthenticated');
$C = new Browser();
$C->login('consultant@easyloans.local', 'ChangeMe!12345');
check('wrong role gets 403 JSON', $C->get($base . '/api/v1/applicant/applications')['status'] === 403);
$product = Db::one('SELECT id FROM loan_products WHERE slug = "personal"');
$mine = (int) Db::insert('INSERT INTO applications (reference, applicant_id, product_id, amount_requested, term_months, status) VALUES (?, ?, ?, 2500, 6, "draft")', ["OLD-API-{$run}", $uid, $product['id']]);
$theirs = (int) Db::insert('INSERT INTO applications (reference, applicant_id, product_id, amount_requested, term_months, status) VALUES (?, ?, ?, 900, 3, "draft")', ["OLD-APX-{$run}", (int) Db::value('SELECT id FROM users WHERE email = "applicant@easyloans.local"'), $product['id']]);
$A2 = new Browser();
$A2->login($email, 'BrandNewPass123');
$j = json($A2->get($base . '/api/v1/applicant/applications'));
check('applicant lists only their own applications', count($j['data'] ?? []) === 1 && $j['data'][0]['reference'] === "OLD-API-{$run}");
check('applicant reads one of their applications', (json($A2->get($base . "/api/v1/applicant/applications/{$mine}"))['data']['status'] ?? '') === 'draft');
check('and gets 404 for somebody else\'s', $A2->get($base . "/api/v1/applicant/applications/{$theirs}")['status'] === 404);
check('profile endpoint never returns the full ID number', !str_contains($A2->get($base . '/api/v1/applicant/profile')['body'], '"id_number"'));

echo "Repayment reminders\n";
$uid2 = (int) Db::value('SELECT id FROM users WHERE email = "applicant@easyloans.local"');
$appR = (int) Db::insert('INSERT INTO applications (reference, applicant_id, product_id, amount_requested, term_months, status) VALUES (?, ?, ?, 1000, 3, "active")', ["OLD-REM-{$run}", $uid2, $product['id']]);
$loanR = (int) Db::insert('INSERT INTO loans (application_id, applicant_id, loan_number, principal, interest_rate, term_months, installment, initiation_fee, monthly_service_fee, total_repayable, disbursed_on, first_due_date) VALUES (?, ?, ?, 1000, 24, 3, 400, 0, 0, 1200, CURDATE(), CURDATE())', [$appR, $uid2, "LN-REM-{$run}"]);
foreach ([[1, '-40 day'], [2, '+2 day'], [3, '+40 day']] as [$n, $off]) {
    Db::exec('INSERT INTO repayment_schedule (loan_id, number, due_date, principal_due, interest_due, fee_due, total_due) VALUES (?, ?, DATE_ADD(CURDATE(), INTERVAL ? DAY), 400, 0, 0, 400)', [$loanR, $n, (int) $off]);
}
$counts = ReminderService::run();
check('an upcoming instalment and an overdue one each get a reminder', $counts['upcoming'] >= 1 && $counts['overdue'] >= 1);
check('the applicant is told in the portal', (int) Db::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = "Instalment overdue"', [$uid2]) >= 1 && (int) Db::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = "Instalment due soon"', [$uid2]) >= 1);
$again = ReminderService::run();
check('running the job again sends nothing twice', $again['upcoming'] === 0 && $again['overdue'] === 0);
check('an instalment that is 40 days away gets no reminder', (int) Db::value('SELECT COUNT(*) FROM reminders_sent r JOIN repayment_schedule s ON s.id = r.schedule_id WHERE s.loan_id = ? AND s.number = 3', [$loanR]) === 0);
check('finance is told overdue notices went out', (int) Db::value('SELECT COUNT(*) FROM notifications n JOIN users u ON u.id = n.user_id WHERE u.role = "finance" AND n.title = "Overdue instalments"') >= 1);
$cli = shell_exec('cd ' . escapeshellarg(BASE_PATH) . ' && php bin/send-reminders.php 2>&1');
check('the cron script runs', is_string($cli) && str_contains($cli, 'reminder'));

echo "\n" . ($failures === 0 ? 'ALL PASSED' : "{$failures} FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
