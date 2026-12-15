<?php
declare(strict_types=1);
/**
 * Company and branding settings tests. Run inside the web container:
 *   docker compose exec web php tests/branding.php
 */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/Browser.php';

use App\Core\Database;
use App\Services\BrandingImages;
use App\Services\Settings;
use App\Services\Theme;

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
$pass = 'ChangeMe!12345';
$pdo = Database::pdo();
$dir = BASE_PATH . '/storage/branding';
$tmp = sys_get_temp_dir() . '/branding-test-' . bin2hex(random_bytes(4));
mkdir($tmp);

function cleanup(): void
{
    global $pdo, $dir;
    $pdo->exec('DELETE FROM settings');
    foreach (glob($dir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    Settings::reload();
}
function files_in(string $dir): array
{
    return array_map('basename', glob($dir . '/*') ?: []);
}
/** A PNG with a coloured block on a transparent background. */
function make_png(string $path, int $w, int $h, array $rgb = [128, 0, 192]): string
{
    $img = imagecreatetruecolor($w, $h);
    imagealphablending($img, false);
    imagesavealpha($img, true);
    imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
    imagefilledrectangle($img, (int) ($w * 0.1), (int) ($h * 0.1), (int) ($w * 0.9), (int) ($h * 0.9), imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]));
    imagepng($img, $path);
    return $path;
}
function make_jpg(string $path, int $w, int $h): string
{
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
    imagefilledrectangle($img, (int) ($w * 0.1), (int) ($h * 0.1), (int) ($w * 0.9), (int) ($h * 0.9), imagecolorallocate($img, 200, 30, 30));
    imagejpeg($img, $path, 90);
    return $path;
}
function fields(array $over = []): array
{
    return array_merge([
        'name' => 'Acme Credit (Pty) Ltd', 'short_name' => 'Acme Credit', 'tagline' => 'Credit for Acme.', 'subtitle' => '',
        'email' => 'hello@acme.test', 'phone' => '082 123 4567', 'whatsapp' => '27821234567', 'website' => 'https://www.acme.test/',
        'address' => '1 Main Road, Cape Town', 'registration_number' => '2020/123456/07', 'ncr_number' => 'NCRCP9999',
        'show_map' => '1', 'brand_color_mode' => 'manual', 'brand_color' => Theme::color(),
    ], $over);
}
function save(Browser $b, string $base, array $data, ?string $file = null, string $type = 'image/png', ?string $name = null): array
{
    $data['_csrf'] = $b->csrf($base . '/admin/branding');
    if ($file !== null) {
        $data['logo'] = new CURLFile($file, $type, $name ?? basename($file));
    }
    return $b->post($base . '/admin/branding', $data);
}

cleanup();

echo "Access\n";
$anon = new Browser();
$r = $anon->get($base . '/admin/branding');
check('anonymous visitor is sent to sign in', str_contains($r['url'], '/login') || has($r, 'Sign in'));
$app = new Browser();
$app->login('applicant@easyloans.local', $pass);
check('applicant gets 403 on /admin/branding', $app->get($base . '/admin/branding')['status'] === 403);
$app->post($base . '/admin/branding', ['_csrf' => $app->csrf($base . '/applicant'), 'name' => 'Hacked', 'short_name' => 'Hacked']);
check('applicant POST changes nothing', Settings::get('name') === null && (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() === 0);
$admin = new Browser();
$admin->login('admin@easyloans.local', $pass);
$page = $admin->get($base . '/admin/branding');
check('admin opens /admin/branding', $page['status'] === 200 && has($page, 'Company and branding') && has($page, 'enctype="multipart/form-data"'));
check('menu has the branding entry', has($page, 'href="/admin/branding"'));
check('form shows the contrast panel', has($page, 'Readability of this colour'));
$noCsrf = $admin->post($base . '/admin/branding', fields(['name' => 'No Token Ltd']), false);
check('POST without CSRF token is refused', in_array($noCsrf['status'], [403, 419], true) && Settings::get('name') === null, (string) $noCsrf['status']);

echo "Default brand files\n";
$r = $anon->get($base . '/brand/logo.png');
check('/brand/logo.png serves the default logo', $r['status'] === 200 && str_starts_with($r['body'], "\x89PNG") && ($anon->lastHeaders['content-type'] ?? '') === 'image/png');
check('brand files are cacheable and nosniff', str_contains($anon->lastHeaders['cache-control'] ?? '', 'max-age=31536000') && ($anon->lastHeaders['x-content-type-options'] ?? '') === 'nosniff');
foreach (['x.php', 'logo.png.php', 'logo.jpg', 'settings.json', '..%2f..%2f.env', 'logo.PNG'] as $bad) {
    check('/brand/' . $bad . ' is 404', $anon->get($base . '/brand/' . $bad)['status'] === 404);
}

echo "Upload validation (nothing may be written)\n";
$cases = [];
file_put_contents($tmp . '/text.png', "This is not an image.\n<?php echo 1; ?>");
$cases['text file named .png'] = [$tmp . '/text.png', 'image/png', 'PNG or JPG'];
$big = make_png($tmp . '/big.png', 500, 500);
file_put_contents($big, str_repeat("\0", 3 * 1024 * 1024), FILE_APPEND);
$cases['file over 2 MB'] = [$big, 'image/png', '2 MB'];
$gif = imagecreatetruecolor(200, 200);
imagegif($gif, $tmp . '/a.gif');
$cases['GIF'] = [$tmp . '/a.gif', 'image/gif', 'PNG or JPG'];
if (function_exists('imagewebp')) {
    imagewebp(imagecreatetruecolor(200, 200), $tmp . '/a.webp');
    $cases['WebP'] = [$tmp . '/a.webp', 'image/webp', 'PNG or JPG'];
}
file_put_contents($tmp . '/a.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><script>alert(1)</script></svg>');
$cases['SVG'] = [$tmp . '/a.svg', 'image/svg+xml', 'PNG or JPG'];
$cases['32x32 PNG (too small)'] = [make_png($tmp . '/small.png', 32, 32), 'image/png', 'at least 64'];
$cases['5000x100 PNG (too large)'] = [make_png($tmp . '/wide.png', 5000, 100), 'image/png', 'at most 4000'];
foreach ($cases as $label => [$file, $type, $expect]) {
    $r = save($admin, $base, fields(['name' => 'Rejected Ltd']), $file, $type);
    check('rejects ' . $label, has($r, $expect), 'status ' . $r['status']);
    check('  nothing written for ' . $label, files_in($dir) === [] && Settings::get('name') === null && (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() === 0);
}
$r = save($admin, $base, fields(['name' => '']));
check('empty legal name is rejected', has($r, 'Legal name is required') && Settings::get('name') === null);
$r = save($admin, $base, fields(['email' => 'not-an-email']));
check('invalid email is rejected', has($r, 'valid email') && Settings::get('email') === null);
$r = save($admin, $base, fields(['brand_color' => 'red']));
check('invalid colour is rejected', has($r, 'brand colour') && Settings::get('brand_color') === null);
$r = save($admin, $base, fields(['brand_color' => '#12345']));
check('short hex colour is rejected', has($r, 'brand colour') && Settings::get('brand_color') === null);
$r = save($admin, $base, fields(['brand_color_mode' => 'logo']));
check('logo mode with no logo yet saves and keeps the default colour', has($r, 'Company and branding saved') && Theme::color() === Theme::DEFAULT_COLOR && Theme::colorMode() === 'logo' && files_in($dir) === []);
cleanup();

echo "Settings save and company() override\n";
$before = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs WHERE action = "settings.branding"')->fetchColumn();
$r = save($admin, $base, fields());
check('save succeeds', $r['status'] === 200 && has($r, 'Company and branding saved'));
Settings::reload();
check('company(name) returns the saved legal name', company('name') === 'Acme Credit (Pty) Ltd');
check('company(short_name)', company('short_name') === 'Acme Credit');
check('company(email)', company('email') === 'hello@acme.test');
check('company(phone_e164) derives from the phone', company('phone_e164') === '+27821234567');
check('company(whatsapp) is digits only', company('whatsapp') === '27821234567');
check('website scheme and trailing slash are stripped', company('website') === 'www.acme.test');
check('company(address) and ncr_number', company('address') === '1 Main Road, Cape Town' && company('ncr_number') === 'NCRCP9999');
check('company() still falls back to config for unset keys', company('developer_name') === 'NkazTech');
$after = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs WHERE action = "settings.branding"')->fetchColumn();
check('audit log row settings.branding written', $after === $before + 1);
$row = $pdo->query('SELECT user_id, details FROM audit_logs WHERE action = "settings.branding" ORDER BY id DESC LIMIT 1')->fetch();
check('audit row records the admin and the changed keys', (int) $row['user_id'] > 0 && isset(json_decode((string) $row['details'], true)['changed']) && json_decode((string) $row['details'], true)['logo_uploaded'] === false);
$contact = $anon->get($base . '/contact');
check('contact page shows email, phone and address', has($contact, 'hello@acme.test') && has($contact, '082 123 4567') && has($contact, '1 Main Road, Cape Town'));
check('contact page shows the map', has($contact, '<iframe'));
$home = $anon->get($base . '/');
check('website shows the new short name', has($home, 'Acme Credit'));
$data = fields();
unset($data['show_map']);
save($admin, $base, $data);
$contact = $anon->get($base . '/contact');
check('map checkbox off hides the iframe', !has($contact, '<iframe') && has($contact, '1 Main Road, Cape Town'));
save($admin, $base, fields(['address' => '', 'show_map' => '1']));
$contact = $anon->get($base . '/contact');
check('empty address hides the address row and map', !has($contact, 'Office address') && !has($contact, '<iframe'));
save($admin, $base, fields());

echo "Logo upload (PNG)\n";
$png = make_png($tmp . '/logo-in.png', 1000, 400, [128, 0, 192]);
$r = save($admin, $base, fields(['brand_color_mode' => 'logo']), $png);
check('valid PNG upload succeeds', $r['status'] === 200 && has($r, 'Company and branding saved'));
$expect = ['logo.png' => [420, 168], 'email-logo.png' => [160, 64], 'favicon.png' => [64, 64], 'apple-touch-icon.png' => [180, 180], 'og-image.png' => [1200, 630]];
foreach ($expect as $name => [$w, $h]) {
    $p = $dir . '/' . $name;
    $info = is_file($p) ? getimagesize($p) : false;
    check($name . ' is ' . $w . 'x' . $h . ' PNG', $info !== false && $info[0] === $w && $info[1] === $h && $info[2] === IMAGETYPE_PNG, $info ? $info[0] . 'x' . $info[1] : 'missing');
}
check('only the five files exist (no temp files)', array_diff(files_in($dir), array_keys($expect)) === [] && count(files_in($dir)) === 5, implode(',', files_in($dir)));
check('files are re-encoded, not the original bytes', md5_file($dir . '/logo.png') !== md5_file($png));
check('logo.png keeps transparency', (imagecolorat(imagecreatefrompng($dir . '/logo.png'), 0, 0) >> 24 & 0x7F) > 100);
Settings::reload();
check('colour taken from the logo when left unchanged', preg_match('/^#[0-9a-f]{6}$/', Theme::color()) === 1 && Theme::color() !== '#0a7cff', Theme::color());
[$cr, $cg, $cb] = sscanf(Theme::color(), '#%02x%02x%02x');
check('picked colour is close to the logo purple', abs($cr - 128) < 24 && abs($cg - 0) < 24 && abs($cb - 192) < 24, Theme::color());
$r = $anon->get($base . '/brand/logo.png');
check('/brand/logo.png serves the uploaded logo', $r['status'] === 200 && $r['body'] === file_get_contents($dir . '/logo.png'));
check('BrandingImages::exists() and version()', BrandingImages::exists() && (int) BrandingImages::version() > 0);
$last = $pdo->query('SELECT details FROM audit_logs WHERE action = "settings.branding" ORDER BY id DESC LIMIT 1')->fetchColumn();
check('audit row notes the logo upload', (json_decode((string) $last, true)['logo_uploaded'] ?? false) === true);
$page = $admin->get($base . '/admin/branding');
check('admin page previews the uploaded logo', has($page, '/brand/logo.png?v=' . BrandingImages::version()) && has($page, 'Your uploaded logo'));

echo "Logo upload (JPG with trailing code)\n";
$jpg = make_jpg($tmp . '/logo-in.jpg', 600, 300);
file_put_contents($jpg, "\n<?php system('id'); ?>", FILE_APPEND);
$r = save($admin, $base, fields(['brand_color_mode' => 'logo']), $jpg, 'image/jpeg', 'logo.jpg');
check('JPG upload succeeds', has($r, 'Company and branding saved'));
$leak = false;
foreach (files_in($dir) as $f) {
    $leak = $leak || str_contains((string) file_get_contents($dir . '/' . $f), 'system(');
}
check('trailing PHP code is not in any generated file', !$leak);
Settings::reload();
[$cr, $cg, $cb] = sscanf(Theme::color(), '#%02x%02x%02x');
check('colour taken from the red JPG logo', $cr > 150 && $cg < 80 && $cb < 80, Theme::color());
foreach (['logo.png' => [336, 168], 'og-image.png' => [1200, 630]] as $name => [$w, $h]) {
    $info = getimagesize($dir . '/' . $name);
    check($name . ' replaced by the JPG set (' . $w . 'x' . $h . ')', $info !== false && $info[0] === $w && $info[1] === $h, $info ? $info[0] . 'x' . $info[1] : 'missing');
}

echo "Colour\n";
$r = save($admin, $base, fields(['brand_color' => '#112233']));
Settings::reload();
check('explicit colour is saved', Theme::color() === '#112233');
$r = save($admin, $base, fields(['brand_color' => '#abcdef']), $png);
Settings::reload();
check('explicit colour wins over the logo colour', Theme::color() === '#abcdef', Theme::color());
check('failed save keeps the old files', count(files_in($dir)) === 5);
$page = $admin->get($base . '/admin/branding');
check('manual mode is selected and the picker is enabled', has($page, 'value="manual" checked') && !has($page, 'data-brand-picker disabled'));
echo "Colour from the logo\n";
$r = save($admin, $base, fields(['brand_color_mode' => 'logo', 'brand_color' => 'not-a-colour']));
Settings::reload();
check('logo mode ignores the colour field and re-reads the saved logo', has($r, 'Company and branding saved') && Theme::color() === BrandingImages::logoColor() && Theme::color() !== '#abcdef', Theme::color());
check('logo mode is saved', Theme::colorMode() === 'logo');
$page = $admin->get($base . '/admin/branding');
check('logo mode is selected and the picker is locked', has($page, 'value="logo" checked') && has($page, 'data-brand-picker disabled') && has($page, 'data-brand-hex disabled'));
$logoColour = Theme::color();
$grey = make_png($tmp . '/grey.png', 400, 200, [128, 128, 128]);
$r = save($admin, $base, fields(['brand_color_mode' => 'logo']), $grey);
Settings::reload();
check('a logo with no clear colour keeps the old colour and warns', has($r, 'No clear colour could be found in the new logo') && Theme::color() === $logoColour, Theme::color());
check('  and switches to manual', Theme::colorMode() === 'manual');
$r = save($admin, $base, fields(['brand_color_mode' => 'logo']));
check('logo mode without a clear logo colour is refused', has($r, 'No clear colour could be found in your logo') && Theme::colorMode() === 'manual');
$page = $admin->get($base . '/admin/branding');
check('page shows contrast ratios', has($page, '(passes)') || has($page, '(too low)'));
check('contrast black on white is 21.0', abs(Theme::contrast('#000000', '#ffffff') - 21.0) < 0.01);
check('contrast of identical colours is 1.0', abs(Theme::contrast('#336699', '#336699') - 1.0) < 0.001);
$p = Theme::palette('#0a7cff');
check('palette has the light and dark variable maps', isset($p['light']['--blue'], $p['light']['--blue-hover'], $p['light']['--link'], $p['dark']['--surface'], $p['dark']['--link']) && $p['light']['--blue'] === '#0a7cff');
check('link colours reach 4.5:1 on their surface', Theme::contrast($p['light']['--link'], '#ffffff') >= 4.5 && Theme::contrast($p['dark']['--link'], $p['dark']['--surface']) >= 4.5);
check('Theme::css() sets :root and dark variables', str_contains(Theme::css(), ':root{--blue:' . Theme::color() . ';') && str_contains(Theme::css(), 'html[data-theme="dark"]{'));

echo "Brand applied everywhere\n";
$r = save($admin, $base, fields(['brand_color' => '#7a1fa2']), $png);
Settings::reload();
check('colour saved for the applied checks', Theme::color() === '#7a1fa2', Theme::color());
$home = $anon->get($base . '/');
$css = $anon->get($base . '/brand/theme.css');
check('theme.css sets --blue to the saved colour and has a dark block', $css['status'] === 200 && str_starts_with($css['body'], ':root{--blue:#7a1fa2;') && str_contains($css['body'], 'html[data-theme="dark"]{') && str_contains($anon->lastHeaders['content-type'] ?? '', 'text/css'));
check('website links theme.css (inline <style> is blocked by the CSP)', has($home, 'href="/brand/theme.css?v=') && !has($home, '<style>:root'));
check('website uses versioned /brand/ logo, favicon and og image', has($home, '/brand/logo.png?v=') && has($home, '/brand/favicon.png?v=') && has($home, '/brand/apple-touch-icon.png?v=') && has($home, '/brand/og-image.png?v='));
check('website no longer links the default logo file', !has($home, '/assets/images/logo.png'));
$ver = BrandingImages::version();
check('asset URLs carry the current version', has($home, '/brand/logo.png?v=' . $ver));
check('theme-color meta follows the brand', preg_match('/<meta name="theme-color" content="#[0-9a-f]{6}">/', $home['body']) === 1 && !has($home, 'content="#071a3d"'));
$portal = $admin->get($base . '/admin');
check('portal links theme.css', $portal['status'] === 200 && has($portal, 'href="/brand/theme.css?v=') && has($portal, '/brand/logo.png?v='));
check('JSON-LD carries the saved name and logo', has($home, '"name":"Acme Credit (Pty) Ltd"') && has($home, '"logo":"') && has($home, '/brand/logo.png?v='));
check('og:image points at the brand og image', preg_match('~og:image" content="[^"]*/brand/og-image\.png\?v=~', $home['body']) === 1);
$mail = \App\Services\EmailTemplate::render(['heading' => 'Hello', 'paragraphs' => ['Body text.'], 'button' => ['label' => 'Open', 'url' => 'https://example.com/x']]);
check('email HTML uses the saved colour', str_contains($mail['html'], '#7a1fa2'));
check('email HTML has no hard-coded default colours', !str_contains($mail['html'], '#0a7cff') && !str_contains($mail['html'], '#071a3d') && !str_contains($mail['html'], '#0a64d6'));
check('email shows the saved short name', str_contains($mail['html'], 'Acme Credit'));
check('email logo is the uploaded email-logo.png', realpath(\App\Services\EmailTemplate::logoPath()) === realpath($dir . '/email-logo.png'));
if (\App\Services\AgreementPdf::available()) {
    $pdf = \App\Services\AgreementPdf::render(['body_html' => '<h2>Agreement</h2><p>Terms.</p>', 'accepted_name' => 'Test Person', 'accepted_at' => date('Y-m-d H:i:s'), 'accepted_ip' => '127.0.0.1', 'reference' => 'TEST-1']);
    check('agreement PDF renders with the uploaded logo', str_starts_with($pdf, '%PDF') && strlen($pdf) > 1000);
    check('agreement PDF embeds the logo image', str_contains($pdf, '/Subtype /Image'));
} else {
    check('agreement PDF renderer available', false, 'dompdf missing');
}
foreach (glob($dir . '/*') ?: [] as $f) {
    @unlink($f);
}
$def = $anon->get($base . '/brand/logo.png');
check('without an upload /brand/logo.png serves the default set', $def['status'] === 200 && $def['body'] === file_get_contents(BASE_PATH . '/public/assets/images/logo.png'));
cleanup();
foreach (glob($tmp . '/*') ?: [] as $f) {
    @unlink($f);
}
@rmdir($tmp);
check('cleanup leaves storage/branding empty and no settings', files_in($dir) === [] && (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() === 0);
echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
