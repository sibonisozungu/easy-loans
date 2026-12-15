<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

$https = Session::isHttps();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
// reCAPTCHA is only loaded on the pages that carry the "I'm not a robot" widget, and only those pages
// get the extra sources it needs (it injects inline styles, like on EasyQuote).
$captchaPage = App\Services\Captcha::enabled()
    && in_array('/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'), ['/login', '/register', '/contact', '/forgot-password'], true);
$csp = "default-src 'self'; "
    . "style-src 'self' https://fonts.googleapis.com" . ($captchaPage ? " https://www.gstatic.com 'unsafe-inline'" : '') . '; '
    . 'font-src https://fonts.gstatic.com; '
    . "script-src 'self'" . ($captchaPage ? ' https://www.google.com https://www.gstatic.com' : '') . '; '
    . 'frame-src https://www.google.com' . ($captchaPage ? ' https://recaptcha.google.com' : '') . '; '
    . ($captchaPage ? "connect-src 'self' https://www.google.com; " : '')
    . "img-src 'self' data:" . ($captchaPage ? ' https://www.gstatic.com' : '') . "; frame-ancestors 'none'; base-uri 'self'; form-action 'self'";
header('Content-Security-Policy: ' . $csp);
if ($https) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
header('Cache-Control: no-store');

try {
    Session::start();
    $router = new Router();
    require BASE_PATH . '/routes/web.php';
    require BASE_PATH . '/routes/api.php';
    $response = $router->dispatch(Request::capture());
} catch (Throwable $e) {
    error_log((string) $e);
    $debugMode = App\Core\Env::bool('APP_DEBUG') && !App\Core\Env::isProduction();
    $response = Response::html(
        View::render('errors/message', [
            'title' => 'Something went wrong',
            'message' => $debugMode ? $e->getMessage() : 'An unexpected error occurred. Please try again later.',
        ]),
        500
    );
}
$response->send();
