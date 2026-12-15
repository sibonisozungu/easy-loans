<?php
declare(strict_types=1);

/**
 * Public website tests. Run inside the web container:
 *   docker compose exec web php tests/website_smoke.php
 */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/Browser.php';
require __DIR__ . '/Mailpit.php';

use App\Core\Database;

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

$base = 'http://localhost:8180';
$pdo = Database::pdo();
$pdo->exec('DELETE FROM enquiries');
$pdo->exec('DELETE FROM login_attempts');
Mailpit::clear();

$pages = ['/' => 'Your Financial Growth Starts Here.', '/about' => 'About Us', '/loans' => 'Our Loans', '/how-it-works' => 'How It Works',
    '/contact' => 'Contact Us', '/faq' => 'Frequently Asked Questions', '/privacy' => 'Privacy Policy', '/terms' => 'Terms and Conditions',
    '/disclaimer' => 'Disclaimer and Credit Disclosures', '/login' => 'Sign in', '/register' => 'Create your account'];

echo "Pages\n";
$b = new Browser();
$all = '';
foreach ($pages as $path => $heading) {
    $r = $b->get($base . $path);
    $all .= strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $r['body']));
    $h = $b->lastHeaders;
    $ok = $r['status'] === 200 && str_contains(strip_tags($r['body']), $heading)
        && str_contains($r['body'], 'rel="canonical"') && str_contains($r['body'], 'name="description"')
        && !str_contains($h['x-robots-tag'] ?? '', 'noindex');
    check("{$path} loads, has heading, canonical, description, is indexable", $ok, (string) $r['status']);
}

echo "Navigation and layout\n";
$home = $b->get($base . '/');
foreach (['Home', 'About Us', 'Our Loans', 'How It Works', 'Contact Us', 'Login', 'Apply Now'] as $label) {
    check("nav has '{$label}'", str_contains($home['body'], '>' . $label . '<'));
}
check('skip link and mobile menu button present', str_contains($home['body'], 'class="skip-link"') && str_contains($home['body'], 'data-nav-toggle'));
check('footer links to legal pages', str_contains($home['body'], '/privacy') && str_contains($home['body'], '/terms') && str_contains($home['body'], '/disclaimer'));
check('all four loan products on home', substr_count($home['body'], 'card-link') >= 4);
check('home has JSON-LD with FAQPage and FinancialService', str_contains($home['body'], 'application/ld+json') && str_contains($home['body'], 'FAQPage') && str_contains($home['body'], 'FinancialService'));
$css = $b->get($base . '/assets/css/app.css');
$js = $b->get($base . '/assets/js/app.js');
check('stylesheet and script are served', $css['status'] === 200 && $js['status'] === 200);
$b->get($base . '/');
check('CSP allows fonts and has no CDN script sources', str_contains($b->lastHeaders['content-security-policy'] ?? '', 'fonts.googleapis.com') && !str_contains($b->lastHeaders['content-security-policy'] ?? '', 'jsdelivr'));

echo "Content restrictions (spec 2.3)\n";
check('no percentages or rand amounts published', !preg_match('/\d\s?%/', $all) && !preg_match('/\bR\s?\d/', $all));
check('no guaranteed-approval or payout-time promises', !preg_match('/guaranteed approval|instant(ly)? (approval|payout)|same[- ]day|within \d+ (hours|minutes|days)/i', $all));
check('no NCR number or registration claim while unverified', !preg_match('/NCRCP\d|registered credit provider/i', $all));
$contact = $b->get($base . '/contact')['body'];
check('confirmed office address, map and directions shown on contact page', str_contains($contact, '6 Liandri Close, Blue Downs, Western Cape, 7100, South Africa') && str_contains($contact, 'google.com/maps?q=') && str_contains($contact, 'Get directions'));
check('address in footer and structured data', str_contains($home['body'], 'Blue Downs') && str_contains($home['body'], 'PostalAddress'));
check('credit disclosures say approval is not guaranteed', str_contains($b->get($base . '/disclaimer')['body'], 'Approval is not guaranteed'));

echo "SEO endpoints\n";
$robots = $b->get($base . '/robots.txt');
check('robots.txt references the sitemap', $robots['status'] === 200 && str_contains($robots['body'], 'Sitemap:'));
$sitemap = $b->get($base . '/sitemap.xml');
$xml = @simplexml_load_string($sitemap['body']);
check('sitemap.xml is valid XML listing the public pages', $xml !== false && count($xml->url) === 12 && str_contains($sitemap['body'], '/loans'));
$u = new Browser();
$u->login('applicant@easyloans.local', 'ChangeMe!12345');
$dash = $u->get($base . '/applicant');
check('portal pages are noindex (header and meta)', str_contains($u->lastHeaders['x-robots-tag'] ?? '', 'noindex') && str_contains($dash['body'], 'name="robots" content="noindex'));
check('portal uses the sidebar layout', str_contains($dash['body'], 'class="sidebar"') && str_contains($dash['body'], 'Applicant dashboard'));
$nf = $b->get($base . '/does-not-exist');
check('404 page is noindex', $nf['status'] === 404 && str_contains($b->lastHeaders['x-robots-tag'] ?? '', 'noindex'));

echo "Application entry point\n";
$a = (new Browser())->get($base . '/apply');
check('anonymous /apply sends visitor to registration', str_ends_with($a['url'], '/register') && str_contains($a['body'], 'Create an account or sign in'));
$a = $u->get($base . '/apply');
check('signed-in applicant /apply goes to their dashboard', str_ends_with($a['url'], '/applicant'));

echo "Enquiry form\n";
$form = ['name' => 'Test Person', 'email' => 'enquirer@example.com', 'phone' => '082 000 0000', 'subject' => 'Personal loans', 'message' => 'I would like to know how to apply for a personal loan.', 'website' => ''];
$token = static function (Browser $c) use ($base): string {
    $page = $c->get($base . '/contact');
    preg_match('/name="_csrf" value="([a-f0-9]+)"/', $page['body'], $m);
    return $m[1] ?? '';
};
$count = static fn(): int => (int) Database::pdo()->query('SELECT COUNT(*) FROM enquiries')->fetchColumn();

$c = new Browser();
$r = $c->post($base . '/contact', $form);
check('POST without CSRF token rejected', $r['status'] === 403);

$c = new Browser();
$t = $token($c);
$r = $c->post($base . '/contact', ['_csrf' => $t] + $form);
check('instant submission looks like a bot: thanked but not stored', str_contains($r['body'], 'Thank you') && $count() === 0);

$c = new Browser();
$t = $token($c);
sleep(4);
$r = $c->post($base . '/contact', ['_csrf' => $t, 'website' => 'http://spam.example'] + $form);
check('filled honeypot is thanked but not stored', str_contains($r['body'], 'Thank you') && $count() === 0);

$c = new Browser();
$t = $token($c);
sleep(4);
$r = $c->post($base . '/contact', ['_csrf' => $t, 'message' => 'short'] + $form);
check('too-short message rejected with a reason', str_contains($r['body'], 'between 10 and 2000') && $count() === 0);
check('rejected form keeps what the user typed', str_contains($r['body'], 'enquirer@example.com'));

$c = new Browser();
$t = $token($c);
sleep(4);
$r = $c->post($base . '/contact', ['_csrf' => $t, 'email' => 'not-an-email'] + $form);
check('invalid email rejected', str_contains($r['body'], 'valid email') && $count() === 0);

$c = new Browser();
$t = $token($c);
sleep(4);
$r = $c->post($base . '/contact', ['_csrf' => $t, 'subject' => 'Hacked'] + $form);
check('unknown subject rejected', str_contains($r['body'], 'Choose a subject') && $count() === 0);

$c = new Browser();
$t = $token($c);
sleep(4);
$r = $c->post($base . '/contact', ['_csrf' => $t] + $form);
$row = Database::pdo()->query('SELECT * FROM enquiries ORDER BY id DESC LIMIT 1')->fetch();
check('valid enquiry is stored and acknowledged', str_contains($r['body'], 'Thank you') && $count() === 1 && $row['email'] === 'enquirer@example.com' && $row['status'] === 'new');
$mails = Mailpit::to('investment@oludnam.co.za');
check('enquiry is emailed to the business address with the sender as reply-to', count($mails) >= 1 && str_contains($mails[0]['subject'], '[Website enquiry #') && in_array('enquirer@example.com', $mails[0]['reply_to'], true));

for ($i = 0; $i < 4; $i++) {
    Database::pdo()->prepare("INSERT INTO enquiries (name,email,subject,message,ip_address) VALUES ('x','x@example.com','Other','0123456789','127.0.0.1')")->execute();
}
$c = new Browser();
$t = $token($c);
sleep(4);
$r = $c->post($base . '/contact', ['_csrf' => $t] + $form);
check('6th enquiry within an hour is rate limited', str_contains($r['body'], 'several enquiries') && $count() === 5);

echo "Loan maths and calculator\n";
$LC = \App\Services\LoanCalculator::class;
$q = $LC::quote(1000, 1, 40, 'month', 1400, 0, 'separate');
check('R1 000 at 40% a month for 1 month, R1 400 initiation fee on top, no service fee, is R2 800 to repay', abs($q['total_repayable'] - 2800) < 0.005 && abs($q['installment'] - 2800) < 0.005 && abs($q['interest_total'] - 400) < 0.005 && abs($q['fees_total'] - 1400) < 0.005);
$q = $LC::quote(1000, 1, 40, 'month', 1400, 0, 'capitalised');
check('if the initiation fee is added to the loan and earns interest, the same loan is R3 360', abs($q['total_repayable'] - 3360) < 0.005 && abs($q['interest_total'] - 960) < 0.005);
$a = $LC::quote(5000, 6, 24, 'year', 100, 40, 'capitalised');
$b = $LC::quote(5000, 6, 2, 'month', 100, 40, 'capitalised');
check('24% a year and 2% a month give the same loan', abs($a['total_repayable'] - $b['total_repayable']) < 0.005 && abs($a['installment'] - $b['installment']) < 0.005);
foreach (['capitalised', 'separate'] as $mode) {
    $s = $LC::quote(5000, 7, 30, 'month', 300, 40, $mode);
    $capital = $mode === 'separate' ? 5000 : 5300;
    check("{$mode}: capital, fees and interest add up and the schedule clears exactly", abs(array_sum(array_column($s['schedule'], 'principal_due')) - $capital) < 0.005
        && abs(array_sum(array_column($s['schedule'], 'fee_due')) - ($mode === 'separate' ? 300 + 280 : 280)) < 0.005
        && abs(array_sum(array_column($s['schedule'], 'total_due')) - $s['total_repayable']) < 0.005 && abs($s['total_repayable'] - (5000 + 300 + $s['interest_total'] + 280)) < 0.005);
}
check('a loan with no interest is split evenly', abs($LC::quote(1200, 12, 0, 'year', 0, 0)['installment'] - 100) < 0.005);

$saved = \App\Core\Db::all('SELECT * FROM loan_products');
$setProduct = function (string $slug, array $v) {
    \App\Core\Db::exec('UPDATE loan_products SET min_amount = ?, max_amount = ?, min_term_months = ?, max_term_months = ?, interest_rate = ?, interest_period = ?, initiation_fee = ?, initiation_fee_mode = ?, monthly_service_fee = ?, is_active = 1 WHERE slug = ?',
        [$v[0], $v[1], $v[2], $v[3], $v[4], $v[5], $v[6], $v[7], $v[8], $slug]);
};
$setProduct('emergency', [500, 5000, 1, 6, 40, 'month', 1400, 'separate', 0]);
$cb = new Browser();
$r = $cb->get($base . '/calculator?product=emergency&amount=1000&term=1');
check('calculator page shows the example: R1 000, 40% per month, R1 400 fee, R2 800 to repay', $r['status'] === 200 && has($r, money(2800.00)) && has($r, '40% per month') && has($r, money(1400.00)) && has($r, money(1000.00)));
check('calculator is indexable and carries the "not an offer" disclaimer', !str_contains($cb->lastHeaders['x-robots-tag'] ?? '', 'noindex') && has($r, 'not an offer of credit'));
$setProduct('emergency', [500, 5000, 1, 6, 40, 'month', 1400, 'capitalised', 0]);
check('calculator follows the product\'s fee setting (fee added to the loan: R3 360)', has($cb->get($base . '/calculator?product=emergency&amount=1000&term=1'), money(3360.00)));
check('amount outside the product limits is refused with the limits shown', has($cb->get($base . '/calculator?product=emergency&amount=100&term=1'), 'must be between'));
check('term outside the product limits is refused', has($cb->get($base . '/calculator?product=emergency&amount=1000&term=99'), 'term must be between'));
check('nonsense input does not break the page', $cb->get($base . '/calculator?product=%3Cscript%3E&amount=abc&term=x')['status'] === 200);
check('the calculator is linked from the loans page, home page and footer', has($cb->get($base . '/loans'), '/calculator') && has($cb->get($base . '/'), '/calculator'));
\App\Core\Db::exec('UPDATE loan_products SET is_active = 0');
check('with no product switched on, the calculator says it is not available', has($cb->get($base . '/calculator'), 'not available yet'));
foreach ($saved as $p) {
    \App\Core\Db::exec('UPDATE loan_products SET min_amount = ?, max_amount = ?, min_term_months = ?, max_term_months = ?, interest_rate = ?, interest_period = ?, initiation_fee = ?, initiation_fee_mode = ?, monthly_service_fee = ?, is_active = ? WHERE id = ?',
        [$p['min_amount'], $p['max_amount'], $p['min_term_months'], $p['max_term_months'], $p['interest_rate'], $p['interest_period'], $p['initiation_fee'], $p['initiation_fee_mode'], $p['monthly_service_fee'], $p['is_active'], $p['id']]);
}
echo "Initiation fee: zero stays zero, a value is used as entered\n";
$z1 = $LC::quote(1000, 1, 40, 'month', 0, 0, 'capitalised');
$z2 = $LC::quote(1000, 1, 40, 'month', 0, 0, 'separate');
check('with a fee of 0 the loan is just the loan plus interest (R1 000 at 40% a month = R1 400), whichever fee setting is chosen', abs($z1['total_repayable'] - 1400) < 0.005 && abs($z2['total_repayable'] - 1400) < 0.005 && abs($z1['fees_total']) < 0.005);
$z3 = $LC::quote(1000, 3, 40, 'month', 0, 25, 'separate');
check('a fee of 0 adds nothing to any instalment, other than the service fee', abs(array_sum(array_column($z3['schedule'], 'fee_due')) - 75) < 0.005);
$v0 = \App\Validators\ProductValidator::fromInput(['min_amount' => '500', 'max_amount' => '5000', 'min_term_months' => '1', 'max_term_months' => '6', 'interest_rate' => '40', 'interest_period' => 'month', 'initiation_fee' => '0', 'initiation_fee_mode' => 'separate', 'monthly_service_fee' => '0.00']);
check('the product form accepts 0 for both fees', $v0['errors'] === [] && $v0['values']['initiation_fee'] === 0.0 && $v0['values']['monthly_service_fee'] === 0.0);
$v1 = \App\Validators\ProductValidator::fromInput(['min_amount' => '500', 'max_amount' => '5000', 'min_term_months' => '1', 'max_term_months' => '6', 'interest_rate' => '40', 'interest_period' => 'month', 'initiation_fee' => '1400', 'initiation_fee_mode' => 'separate', 'monthly_service_fee' => '0']);
check('and uses the value as entered when there is one (R1 400 stays R1 400)', $v1['errors'] === [] && $v1['values']['initiation_fee'] === 1400.0);
$vBlank = \App\Validators\ProductValidator::fromInput(['min_amount' => '500', 'max_amount' => '5000', 'min_term_months' => '1', 'max_term_months' => '6', 'interest_rate' => '40', 'interest_period' => 'month', 'initiation_fee' => '', 'initiation_fee_mode' => 'separate', 'monthly_service_fee' => '0']);
check('a blank fee is not silently treated as 0 (so a forgotten field cannot undercharge)', $vBlank['errors'] !== []);
$zeroProduct = ['min_amount' => '500.00', 'max_amount' => '5000.00', 'min_term_months' => 1, 'max_term_months' => 6, 'interest_rate' => '40.000', 'initiation_fee' => '0.00', 'monthly_service_fee' => '0.00', 'is_active' => 1];
check('a product whose fees are 0.00 counts as fully configured and open', \App\Services\ApplicationService::productAvailable($zeroProduct));
check('while a product with no fee entered at all is not open', !\App\Services\ApplicationService::productAvailable(['initiation_fee' => null] + $zeroProduct));
$setProduct('emergency', [500, 5000, 1, 6, 40, 'month', 0, 'capitalised', 0]);
$zr = $cb->get($base . '/calculator?product=emergency&amount=1000&term=1');
check('the calculator shows a 0 fee as R 0.00 and a total of R 1 400.00', has($zr, money(1400.00)) && has($zr, money(0.00)));
$setProduct('emergency', [500, 5000, 1, 6, 40, 'month', 1400, 'separate', 0]);
check('and the configured R 1 400.00 fee when a value is set', has($cb->get($base . '/calculator?product=emergency&amount=1000&term=1'), money(2800.00)));
foreach ($saved as $p) {
    \App\Core\Db::exec('UPDATE loan_products SET min_amount = ?, max_amount = ?, min_term_months = ?, max_term_months = ?, interest_rate = ?, interest_period = ?, initiation_fee = ?, initiation_fee_mode = ?, monthly_service_fee = ?, is_active = ? WHERE id = ?',
        [$p['min_amount'], $p['max_amount'], $p['min_term_months'], $p['max_term_months'], $p['interest_rate'], $p['interest_period'], $p['initiation_fee'], $p['initiation_fee_mode'], $p['monthly_service_fee'], $p['is_active'], $p['id']]);
}
echo "\n" . ($failures === 0 ? 'ALL PASSED' : "{$failures} FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
