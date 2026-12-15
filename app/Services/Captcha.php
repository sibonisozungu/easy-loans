<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/** Google reCAPTCHA v2 checkbox, enabled only when both keys are set (same approach as EasyQuote). */
final class Captcha
{
    public static function enabled(): bool
    {
        return Env::get('RECAPTCHA_SITE_KEY') !== null && Env::get('RECAPTCHA_SECRET_KEY') !== null;
    }

    public static function widget(): string
    {
        if (!self::enabled()) {
            return '';
        }
        // The widget is a fixed 304x78 box. The wrapper lets app.js scale it to the width of the form fields.
        return '<script src="https://www.google.com/recaptcha/api.js" async defer></script>'
            . '<div class="captcha-wrap" data-captcha-wrap><div class="g-recaptcha" data-sitekey="' . e(Env::get('RECAPTCHA_SITE_KEY')) . '"></div></div>';
    }

    public static function verify(?string $ip): bool
    {
        if (!self::enabled()) {
            return true;
        }
        $response = (string) ($_POST['g-recaptcha-response'] ?? '');
        if ($response === '') {
            return false;
        }
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_POSTFIELDS => http_build_query(['secret' => Env::get('RECAPTCHA_SECRET_KEY'), 'response' => $response, 'remoteip' => $ip]),
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        $data = is_string($body) ? json_decode($body, true) : null;
        return is_array($data) && !empty($data['success']);
    }
}
