<?php
declare(strict_types=1);

use App\Core\Env;

/** Absolute URL for a path on this site, built from APP_URL. */
function seo_url(string $path = ''): string
{
    return rtrim((string) Env::get('APP_URL', ''), '/') . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

/** Pages that search engines may index: path => priority. Used by sitemap.xml and robots.txt. */
function seo_indexable_pages(): array
{
    return ['/' => 1.0, '/about' => 0.8, '/loans' => 0.9, '/calculator' => 0.8, '/how-it-works' => 0.8, '/contact' => 0.7,
        '/faq' => 0.7, '/privacy' => 0.4, '/terms' => 0.4, '/disclaimer' => 0.4, '/login' => 0.3, '/register' => 0.5];
}

/**
 * Head tags for an indexable public page: description, canonical, Open Graph, Twitter card, JSON-LD.
 * $o keys: title, description, path, jsonld (array|null)
 */
function seo_head(array $o): string
{
    $company = company('name');
    $desc = (string) ($o['description'] ?? '');
    $url = seo_url((string) ($o['path'] ?? ''));
    $title = (string) ($o['title'] ?? $company);
    $out = '<meta name="description" content="' . e($desc) . '">' . "\n";
    $out .= '<meta name="robots" content="index, follow, max-image-preview:large">' . "\n";
    $out .= '<link rel="canonical" href="' . e($url) . '">' . "\n";
    $out .= '<meta property="og:type" content="website">' . "\n";
    $out .= '<meta property="og:site_name" content="' . e($company) . '">' . "\n";
    $out .= '<meta property="og:locale" content="en_ZA">' . "\n";
    $out .= '<meta property="og:title" content="' . e($title) . '">' . "\n";
    $out .= '<meta property="og:description" content="' . e($desc) . '">' . "\n";
    $out .= '<meta property="og:url" content="' . e($url) . '">' . "\n";
    $img = seo_url('assets/images/og-image.png');
    $out .= '<meta property="og:image" content="' . e($img) . '">' . "\n";
    $out .= '<meta property="og:image:width" content="1200">' . "\n";
    $out .= '<meta property="og:image:height" content="630">' . "\n";
    $out .= '<meta property="og:image:alt" content="' . e($company) . ' logo">' . "\n";
    $out .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $out .= '<meta name="twitter:image" content="' . e($img) . '">' . "\n";
    $out .= '<meta name="twitter:title" content="' . e($title) . '">' . "\n";
    $out .= '<meta name="twitter:description" content="' . e($desc) . '">' . "\n";
    if (!empty($o['jsonld'])) {
        $json = json_encode($o['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        $out .= '<script type="application/ld+json">' . $json . '</script>' . "\n";
    }
    return $out;
}

/** Organization structured data shared by pages. NCR and address are only included when set. */
function seo_organization(): array
{
    $org = [
        '@type' => 'FinancialService',
        '@id' => seo_url('#organization'),
        'name' => company('name'),
        'url' => seo_url(),
        'slogan' => company('tagline'),
        'email' => company('email'),
        'telephone' => company('phone_e164'),
        'areaServed' => 'ZA',
    ];
    if (company('address')) {
        $p = config_file('company')['address_parts'];
        $org['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $p['street'], 'addressLocality' => $p['locality'], 'addressRegion' => $p['region'], 'postalCode' => $p['postal_code'], 'addressCountry' => $p['country']];
    }
    return $org;
}
