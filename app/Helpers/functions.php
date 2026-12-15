<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return '/assets/' . ltrim($path, '/') . $v;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function config(string $key, ?string $default = null): ?string
{
    return Env::get($key, $default);
}

/** Read a config/*.php file once. */
function config_file(string $name): array
{
    static $cache = [];
    return $cache[$name] ??= (require BASE_PATH . '/config/' . $name . '.php');
}

function company(string $key): ?string
{
    if ($key === 'phone_e164') {
        $raw = trim((string) company('phone'));
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }
        if ($raw[0] === '+') {
            return '+' . $digits;
        }
        return $digits[0] === '0' ? '+27' . substr($digits, 1) : '+' . $digits;
    }
    $v = \App\Services\Settings::get($key);
    if (!is_string($v) || trim($v) === '') {
        $v = config_file('company')[$key] ?? null;
    }
    if ($key === 'whatsapp' && $v !== null) {
        $v = preg_replace('/\D+/', '', (string) $v);
    }
    $v = $v === null ? null : trim((string) $v);
    return $v === '' ? null : $v;
}

/** URL of a branding image served by /brand, versioned so a new upload shows at once. */
function brand_url(string $file): string
{
    return '/brand/' . $file . '?v=' . \App\Services\BrandingImages::version();
}

/** URL of the generated brand colour stylesheet; the hash changes when the colour changes. */
function theme_url(): string
{
    return '/brand/theme.css?v=' . substr(md5(\App\Services\Theme::css()), 0, 10);
}

/** Inline stroke icon (24x24). Unknown names render nothing. */
function icon(string $name, string $class = 'icon'): string
{
    static $paths = [
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x' => '<path d="M18 6L6 18M6 6l12 12"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 13h20"/>',
        'alert' => '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'file' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
        'pin' => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'arrow' => '<path d="M5 12h14M13 5l7 7-7 7"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'chat' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.2A8.4 8.4 0 1 1 21 11.5z"/>',
        'wallet' => '<rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 14l2 2 4-4"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'arrow-up' => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'code' => '<path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/>',
        'zap' => '<path d="M13 2L3 14h9l-1 8 10-12h-9z"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        'repeat' => '<path d="M17 2l4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
        'bank' => '<path d="M3 10l9-6 9 6"/><path d="M5 10v8M9 10v8M15 10v8M19 10v8M3 21h18"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    $size = str_contains($class, 'icon-sm') ? 16 : (str_contains($class, 'icon-lg') ? 28 : 20);
    return '<svg class="' . e($class) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

/** South African rand display, e.g. R 12 345.60 */
function money(null|int|float|string $amount): string
{
    // Non-breaking spaces keep an amount such as R 12 345.60 on one line.
    return 'R' . "\u{00A0}" . str_replace(' ', "\u{00A0}", number_format((float) $amount, 2, '.', ' '));
}

function date_fmt(?string $date, bool $time = false): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $ts = strtotime($date);
    return $ts === false ? '' : date($time ? 'j M Y, H:i' : 'j M Y', $ts);
}

function status_label(string $status): string
{
    return [
        'draft' => 'Draft', 'submitted' => 'Submitted', 'in_review' => 'In review', 'documents_pending' => 'Documents needed',
        'pending_approval' => 'Awaiting approval', 'declined' => 'Declined', 'offer_issued' => 'Offer issued',
        'awaiting_disbursement' => 'Awaiting payment', 'active' => 'Active loan', 'settled' => 'Settled',
        'withdrawn' => 'Withdrawn', 'expired' => 'Expired',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function status_badge(string $status): string
{
    $tone = match ($status) {
        'active', 'settled', 'offer_issued', 'verified', 'paid' => 'success',
        'declined', 'withdrawn', 'expired', 'rejected', 'overdue' => 'danger',
        'documents_pending', 'pending_approval', 'pending', 'partial' => 'warning',
        default => 'info',
    };
    return '<span class="badge badge-' . $tone . '">' . e(status_label($status)) . '</span>';
}

function role_home(string $role): string
{
    return ['applicant' => '/applicant', 'consultant' => '/consultant', 'admin' => '/admin', 'finance' => '/finance'][$role] ?? '/portal';
}

/** The multicolour Google "G" for the sign-in buttons (brand colours, not themed). */
function google_logo(): string
{
    return '<svg class="google-g" width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
        . '<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>'
        . '<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>'
        . '<path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>'
        . '<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>'
        . '</svg>';
}

/** "40% per month" or "24% per year". */
function rate_label(null|int|float|string $rate, ?string $period): string
{
    $n = rtrim(rtrim(number_format((float) $rate, 3, '.', ''), '0'), '.');
    return $n . '% per ' . ($period === 'month' ? 'month' : 'year');
}

/**
 * Application progress: Applied, In review, Approved, Offer accepted, Paid out, Repaying, Settled.
 * A declined, withdrawn or expired application shows where it stopped. $mini renders the small
 * dashboard version (dots and the current step only).
 */
function application_progress(string $status, ?int $appId = null, bool $mini = false): string
{
    $steps = ['Applied', 'In review', 'Approved', 'Offer accepted', 'Paid out', 'Repaying', 'Settled'];
    $at = [
        'draft' => 0, 'submitted' => 1, 'in_review' => 1, 'documents_pending' => 1, 'pending_approval' => 2,
        'offer_issued' => 3, 'awaiting_disbursement' => 4, 'active' => 5, 'settled' => 7,
    ];
    $next = [
        'draft' => ['Finish and submit', 'Complete your details, upload the documents and submit the application.'],
        'submitted' => ['Your application is in the queue', 'A consultant will start your review shortly.'],
        'in_review' => ['A consultant is reviewing your application', 'No action needed from you unless we ask for something.'],
        'documents_pending' => ['We need something from you', 'Upload the requested documents so the review can continue.'],
        'pending_approval' => ['Waiting for approval', 'Your review is done and the application is with an approver.'],
        'offer_issued' => ['You are approved. Your loan offer is ready', 'Read the offer and accept or decline it below.'],
        'awaiting_disbursement' => ['Offer accepted. We are paying you out', 'The money goes to your verified bank account.'],
        'active' => ['Paid out. Your loan is active', 'Pay each instalment on time. You can follow it under your loan.'],
        'settled' => ['This loan is fully paid', 'Thank you. You are welcome to apply again.'],
        'declined' => ['Your application was not approved', 'You are welcome to contact us to discuss it, or apply again later.'],
        'withdrawn' => ['This application was withdrawn', 'You are welcome to apply again.'],
        'expired' => ['The loan offer expired', 'The offer was not accepted in time. You are welcome to apply again.'],
    ];

    // Where a closed application stopped, and what to call that step.
    $stop = null;
    $stopLabel = '';
    if ($status === 'declined') {
        [$stop, $stopLabel] = [2, 'Declined'];
    } elseif ($status === 'expired') {
        [$stop, $stopLabel] = [3, 'Offer expired'];
    } elseif ($status === 'withdrawn') {
        $from = $appId ? App\Core\Db::value('SELECT from_status FROM application_status_history WHERE application_id = ? AND to_status = "withdrawn" ORDER BY id DESC LIMIT 1', [$appId]) : null;
        $stop = max(0, min(3, $at[(string) $from] ?? 1));
        $stopLabel = $from === 'offer_issued' ? 'Offer declined' : 'Withdrawn';
    }
    $cur = $stop ?? ($at[$status] ?? 0);

    $html = '<ol class="stepper' . ($mini ? ' stepper--mini' : '') . '" aria-label="Application progress: ' . e(status_label($status)) . '">';
    foreach ($steps as $i => $label) {
        if ($stop !== null && $i === $stop) {
            $cls = 'failed';
            $label = $stopLabel;
            $dot = '&#10005;';
        } elseif ($i < $cur || ($stop === null && $status === 'settled')) {
            $cls = 'done';
            $dot = '&#10003;';
        } elseif ($stop === null && $i === $cur) {
            $cls = 'active';
            $dot = (string) ($i + 1);
        } else {
            $cls = $stop !== null ? 'skipped' : '';
            $dot = (string) ($i + 1);
        }
        $current = ($stop !== null && $i === $stop) || ($stop === null && $i === min($cur, 6));
        $html .= '<li class="' . $cls . '"' . ($current ? ' aria-current="step"' : '') . '><span class="dot" aria-hidden="true">' . $dot . '</span><span class="step-label">' . e($label) . '</span></li>';
    }
    $html .= '</ol>';
    if (!$mini && isset($next[$status])) {
        $tone = in_array($status, ['declined', 'withdrawn', 'expired'], true) ? ' next-step--closed' : '';
        $html .= '<div class="next-step' . $tone . '"><div><strong>' . e($next[$status][0]) . '</strong>' . e($next[$status][1]) . '</div></div>';
    }
    return $html;
}
