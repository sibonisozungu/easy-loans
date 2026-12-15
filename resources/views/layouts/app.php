<?php
use App\Core\Session;
use App\Services\AuthService;

$authUser = AuthService::currentUser();
$flashes = Session::pullFlash();
$role = $authUser['role'] ?? 'applicant';
$current = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$initial = mb_strtoupper(mb_substr((string) ($authUser['first_name'] ?? 'U'), 0, 1));

// Menu per role.
$unread = $authUser ? \App\Services\NotificationService::unreadCount((int) $authUser['id']) : 0;
$menus = [
    'applicant' => [['/applicant', 'dashboard', 'Dashboard'], ['/applicant/applications/new', 'file', 'New application'], ['/applicant/profile', 'user', 'My profile'], ['/applicant/business', 'briefcase', 'My business']],
    'consultant' => [['/consultant', 'dashboard', 'Dashboard'], ['/consultant/reports', 'chart', 'My reports'], ['/staff/requests', 'clipboard', 'Requests']],
    'admin' => [['/admin', 'dashboard', 'Dashboard'], ['/admin/applications', 'file', 'Applications'], ['/admin/products', 'wallet', 'Loan products'], ['/admin/reports', 'chart', 'Reports'], ['/admin/enquiries', 'mail', 'Enquiries'], ['/admin/changes', 'clipboard', 'Requests'], ['/admin/audit', 'shield', 'Audit log']],
    'finance' => [['/finance', 'dashboard', 'Dashboard'], ['/finance/loans', 'bank', 'Loans'], ['/staff/requests', 'clipboard', 'Requests']],
];
$menus['applicant'][] = ['/notifications', 'chat', 'Notifications'];
foreach (['consultant', 'admin', 'finance'] as $__r) {
    $menus[$__r][] = ['/notifications', 'chat', 'Notifications'];
}
// Administrators, and consultants granted finance duties, also get the finance pages.
if ($role === 'admin' || ($role === 'consultant' && $authUser && App\Services\Privileges::has($authUser, 'finance'))) {
    array_splice($menus[$role], $role === 'admin' ? 3 : 2, 0, [['/finance', 'bank', 'Finance'], ['/finance/loans', 'wallet', 'Loans']]);
}
if ($role === 'admin') {
    $menus['admin'][] = ['/admin/users', 'users', 'Users'];
    $menus['admin'][] = ['/admin/branding', 'briefcase', 'Company and branding'];
}
$menu = $menus[$role] ?? [];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="theme-color" content="<?= e(\App\Services\Theme::email()['navy']) ?>">
    <title><?= e($title ?? 'Dashboard') ?> | <?= e(company('short_name')) ?></title>
    <link rel="icon" type="image/png" href="<?= e(brand_url('favicon.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(brand_url('apple-touch-icon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(theme_url()) ?>">
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
</head>
<body class="portal">
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-layout">
    <header class="mobile-topbar">
        <button class="mobile-menu-btn" type="button" aria-label="Open menu" aria-controls="sidebar" data-sidebar-toggle><?= icon('menu') ?></button>
        <span class="mobile-title"><a href="/portal" class="brand-link"><?= e(company('short_name')) ?></a></span>
        <span class="avatar avatar-sm" aria-hidden="true"><?= e($initial) ?></span>
    </header>
    <div class="sidebar-overlay" data-sidebar-toggle></div>

    <aside class="sidebar" id="sidebar" aria-label="Portal navigation">
        <div class="sidebar-brand">
            <a href="/portal" class="brand brand-light">
                <img class="brand-logo" src="<?= e(brand_url('logo.png')) ?>" alt="" height="42">
                <span class="brand-text"><strong><?= e(company('short_name')) ?></strong><small><?= e(ucfirst($role)) ?> portal</small></span>
            </a>
            <button class="sidebar-close" type="button" aria-label="Close menu" data-sidebar-toggle><?= icon('x') ?></button>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as [$href, $ico, $label]): ?>
                <a href="<?= e($href) ?>" class="<?= $current === $href || ($href !== '/applicant' && $href !== '/consultant' && $href !== '/admin' && $href !== '/finance' && str_starts_with($current, $href)) ? 'active' : '' ?>">
                    <span class="nav-icon"><?= icon($ico) ?></span> <?= e($label) ?><?php if ($href === '/notifications' && $unread > 0): ?> <span class="count-pill"><?= (int) $unread ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <a href="/"><span class="nav-icon"><?= icon('globe') ?></span> Public website</a>
        </nav>
        <div class="sidebar-user">
            <span class="avatar" aria-hidden="true"><?= e($initial) ?></span>
            <div class="sidebar-user-text">
                <strong><?= e(trim(($authUser['first_name'] ?? '') . ' ' . ($authUser['last_name'] ?? ''))) ?></strong>
                <small><?= e($authUser['email'] ?? '') ?></small>
            </div>
            <form method="post" action="/logout">
                <?= csrf_field() ?>
                <button class="icon-btn" type="submit" aria-label="Sign out" title="Sign out"><?= icon('logout') ?></button>
            </form>
        </div>
    </aside>

    <main class="main-content" id="main">
        <?php if ($authUser && $authUser['email_verified_at'] === null): ?>
            <div class="alert alert-warning" role="alert">Please confirm your email address (<?= e($authUser['email']) ?>). You need to before you can submit an application.
                <form method="post" action="/account/resend-verification" class="inline-form"><?= csrf_field() ?> <button class="btn btn-outline btn-sm" type="submit">Send the email again</button></form></div>
        <?php endif; ?>
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" role="alert" data-flash><?= e($f['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
</div>
<div class="app-footer">
    <a href="/privacy">Privacy Policy</a>
    <a href="/terms">Terms and Conditions</a>
    <a href="/contact">Contact</a>
    <span>&copy; <?= date('Y') ?> <?= e(company('name')) ?></span>
    <a class="dev-credit" href="<?= e(company('developer_url')) ?>" target="_blank" rel="noopener">Developed by <strong><?= e(company('developer_name')) ?></strong></a>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
