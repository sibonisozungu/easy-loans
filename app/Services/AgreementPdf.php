<?php
declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Renders a signed agreement as a PDF. Needs the dompdf package (composer install). */
final class AgreementPdf
{
    public static function available(): bool
    {
        return class_exists(Dompdf::class);
    }

    /**
     * @param string|null $password opens the PDF (the applicant's ID number). Without it the file cannot be read.
     *                              Editing and copying are blocked; printing is allowed.
     */
    public static function render(array $agreement, ?string $password = null): string
    {
        $cache = BASE_PATH . '/storage/cache/dompdf';
        if (!is_dir($cache)) {
            mkdir($cache, 0750, true);
        }
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('chroot', [BASE_PATH . '/public/assets', BASE_PATH . '/storage/branding']);
        $options->set('fontDir', $cache);
        $options->set('fontCache', $cache);
        $options->set('tempDir', $cache);
        $options->set('defaultFont', 'Helvetica');

        $logo = BrandingImages::path('logo.png') ?? BASE_PATH . '/public/assets/images/logo.png';
        $t = Theme::email();
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<html><head><meta charset="utf-8"><style>
            body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #1f2937; }
            h2 { font-size: 18px; color: ' . $t['navy'] . '; margin: 14px 0 4px; } h3 { font-size: 12px; color: ' . $t['navy'] . '; margin: 14px 0 3px; }
            p { margin: 0 0 6px; line-height: 1.45; }
            table.table { width: 100%; border-collapse: collapse; margin: 6px 0; } table.table th, table.table td { text-align: left; padding: 5px 8px; border-bottom: 1px solid #d1d5db; }
            table.table th { width: 55%; font-weight: normal; color: #4b5563; }
            .head { border-bottom: 2px solid ' . $t['accent'] . '; padding-bottom: 8px; margin-bottom: 10px; } .head img { height: 44px; }
            .sign { margin-top: 18px; border: 1px solid #9ca3af; padding: 10px; } .muted { color: #6b7280; font-size: 9px; }
        </style></head><body>'
            . '<div class="head">' . (is_file($logo) ? '<img src="' . $e($logo) . '"> ' : '') . '<strong style="font-size:14px">' . $e(company('name')) . '</strong><br><span class="muted">' . $e(company('tagline')) . ' &middot; ' . $e(company('email')) . ' &middot; ' . $e(company('phone')) . '</span></div>'
            . $agreement['body_html']
            . '<div class="sign"><strong>Signed electronically</strong><br>' . $e($agreement['accepted_name']) . '<br>' . $e(date_fmt($agreement['accepted_at'], true)) . ' &middot; network address ' . $e($agreement['accepted_ip']) . '<br><span class="muted">Agreement reference ' . $e($agreement['reference']) . '</span></div>'
            . '</body></html>';

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        if ($password !== null && $password !== '') {
            $owner = bin2hex(random_bytes(16));
            $pdf->getCanvas()->get_cpdf()->setEncryption($password, $owner, ['print']);
        }
        return (string) $pdf->output();
    }
}
