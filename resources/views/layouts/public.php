<?php
use App\Core\Session;
use App\Services\AuthService;

$authUser = AuthService::currentUser();
$flashes = Session::pullFlash();
$current = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$pageTitle = $title ?? company('name');
$darkTop = $darkTop ?? false;
$nav = [
    '/' => 'Home',
    '/about' => 'About Us',
    '/loans' => 'Our Loans',
    '/how-it-works' => 'How It Works',
    '/contact' => 'Contact Us',
];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($pageTitle) ?><?= str_contains($pageTitle, company('short_name')) ? '' : ' | ' . e(company('name')) ?></title>
    <meta name="theme-color" content="<?= e(\App\Services\Theme::email()['navy']) ?>">
    <?php if (!empty($seo)): ?>
        <?= seo_head($seo) ?>
    <?php else: ?>
        <meta name="robots" content="noindex, nofollow, noarchive">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="<?= e(brand_url('favicon.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(brand_url('apple-touch-icon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(theme_url()) ?>">
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
</head>
<body class="site<?= $darkTop ? ' has-hero' : '' ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header<?= $darkTop ? ' over-hero' : '' ?>" id="siteHeader">
    <div class="container header-inner">
        <a href="/" class="brand" aria-label="<?= e(company('name')) ?> home">
            <img class="brand-logo" src="<?= e(brand_url('logo.png')) ?>" alt="" height="42">
            <span class="brand-text"><strong><?= e(company('short_name')) ?></strong><?php if (company('subtitle')): ?><small><?= e(company('subtitle')) ?></small><?php endif; ?></span>
        </a>
        <nav class="site-nav" id="siteNav" aria-label="Main navigation">
            <?php foreach ($nav as $href => $label): ?>
                <a href="<?= e($href) ?>" class="<?= $current === $href ? 'active' : '' ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if ($authUser): ?>
                <a href="/portal" class="nav-login">Dashboard</a>
                <form method="post" action="/logout" class="nav-form">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a href="/login" class="nav-login <?= $current === '/login' ? 'active' : '' ?>">Login</a>
                <a href="/apply" class="btn btn-gold btn-sm">Apply Now</a>
            <?php endif; ?>
        </nav>
        <div class="header-tools">
            <button class="icon-toggle" type="button" data-theme-toggle aria-label="Switch between light and dark theme">
                <?= icon('moon', 'icon icon-moon') ?><?= icon('sun', 'icon icon-sun') ?>
            </button>
            <button class="nav-toggle" type="button" aria-label="Open menu" aria-controls="siteNav" aria-expanded="false" data-nav-toggle>
                <?= icon('menu') ?>
            </button>
        </div>
    </div>
</header>

<main id="main">
    <?php if ($flashes): ?>
        <div class="container flash-wrap">
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <div class="brand brand-light">
                <img class="brand-logo" src="<?= e(brand_url('logo.png')) ?>" alt="" height="42">
                <span class="brand-text"><strong><?= e(company('short_name')) ?></strong><?php if (company('subtitle')): ?><small><?= e(company('subtitle')) ?></small><?php endif; ?></span>
            </div>
            <p class="footer-about">Finance solutions designed to support your personal ambitions and business goals.</p>
            <p class="footer-tag"><?= e(company('tagline')) ?></p>
        </div>
        <div>
            <h3>Company</h3>
            <ul>
                <li><a href="/about">About Us</a></li>
                <li><a href="/loans">Our Loans</a></li>
                <li><a href="/how-it-works">How It Works</a></li>
                <li><a href="/calculator">Loan Calculator</a></li>
                <li><a href="/faq">FAQ</a></li>
                <li><a href="/contact">Contact Us</a></li>
            </ul>
        </div>
        <div>
            <h3>Legal</h3>
            <ul>
                <li><a href="/privacy">Privacy Policy</a></li>
                <li><a href="/terms">Terms and Conditions</a></li>
                <li><a href="/disclaimer">Disclaimer and Credit Disclosures</a></li>
            </ul>
        </div>
        <div>
            <h3>Contact</h3>
            <ul class="footer-contact">
                <?php if (company('email')): ?><li><?= icon('mail', 'icon icon-sm') ?><a href="mailto:<?= e(company('email')) ?>"><?= e(company('email')) ?></a></li><?php endif; ?>
                <?php if (company('phone')): ?><li><?= icon('phone', 'icon icon-sm') ?><a href="tel:<?= e(company('phone_e164')) ?>"><?= e(company('phone')) ?></a></li><?php endif; ?>
                <?php if (company('address')): ?><li><?= icon('pin', 'icon icon-sm') ?><span><?= e(company('address')) ?></span></li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e(company('name')) ?>.<?php if (company('ncr_number')): ?> NCR registered credit provider <?= e(company('ncr_number')) ?>.<?php endif; ?></span>
        <a class="dev-credit" href="<?= e(company('developer_url')) ?>" target="_blank" rel="noopener">
            Website and portal developed by
            <img src="<?= e(asset('images/nkaztech-logo.png')) ?>" alt="" width="36" height="24">
            <strong><?= e(company('developer_name')) ?></strong>
        </a>
    </div>
</footer>

<?php if (company('whatsapp')): ?>
    <a class="float-btn float-whatsapp" href="https://wa.me/<?= e(company('whatsapp')) ?>?text=<?= rawurlencode('Hello ' . company('short_name') . ', I would like to make an enquiry.') ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><?= icon('chat', 'icon icon-lg') ?></a>
<?php endif; ?>
<button class="float-btn float-top" type="button" data-scroll-top aria-label="Scroll to top"><?= icon('arrow-up') ?></button>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
