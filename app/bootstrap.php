<?php
declare(strict_types=1);

use App\Core\Env;

define('BASE_PATH', dirname(__DIR__));

// Dependency-free PSR-4 autoloader so the app runs on shared hosting without Composer.
// If vendor/autoload.php exists (composer install), it is used as well.
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
require_once BASE_PATH . '/app/Helpers/functions.php';
require_once BASE_PATH . '/app/Helpers/seo.php';

// Third-party libraries (dompdf) when composer install has been run.
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

Env::load(BASE_PATH . '/.env');
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Africa/Johannesburg'));

$debug = Env::bool('APP_DEBUG', false) && !Env::isProduction();
// Writable folders are not deployed (they hold live data), so create them on first run.
foreach (['storage/logs', 'storage/cache', 'storage/documents'] as $dir) {
    if (!is_dir(BASE_PATH . '/' . $dir)) {
        @mkdir(BASE_PATH . '/' . $dir, 0750, true);
    }
}

ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
error_reporting(E_ALL);
