<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class SeoController
{
    public function sitemap(Request $r): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (seo_indexable_pages() as $path => $priority) {
            $xml .= "  <url>\n    <loc>" . htmlspecialchars(seo_url($path), ENT_XML1) . "</loc>\n    <priority>" . number_format($priority, 1) . "</priority>\n  </url>\n";
        }
        return Response::text($xml . "</urlset>\n", 'application/xml')->indexable();
    }

    public function robots(Request $r): Response
    {
        $out = "User-agent: *\n";
        foreach (array_keys(seo_indexable_pages()) as $path) {
            $out .= 'Allow: ' . ($path === '/' ? '/$' : $path) . "\n";
        }
        $out .= "Allow: /assets/\n";
        // Portals and API are not listed as Disallow: they send noindex headers, which crawlers
        // only see if they may fetch the page.
        $out .= "\nSitemap: " . seo_url('sitemap.xml') . "\n";
        return Response::text($out)->indexable();
    }
}
