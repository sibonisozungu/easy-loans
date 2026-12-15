<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\BrandingImages;
use App\Services\Theme;

/** Serves the logo set: the uploaded files when present, else the defaults in public/assets/images. */
final class BrandController extends Controller
{
    public function file(Request $r, string $file): Response
    {
        if ($file === 'theme.css') {
            return new Response(200, Theme::css(), [
                'Content-Type' => 'text/css; charset=utf-8',
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }
        if (!in_array($file, BrandingImages::FILES, true)) {
            $this->abort(404);
        }
        $path = BrandingImages::path($file) ?? BASE_PATH . '/public/assets/images/' . $file;
        if (!is_file($path)) {
            $this->abort(404);
        }
        return new Response(200, (string) file_get_contents($path), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
