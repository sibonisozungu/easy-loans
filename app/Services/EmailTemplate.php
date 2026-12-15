<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/**
 * The Easy Loans email layout: logo header, a white card with the message and one button, and a footer with
 * contact details. It is table-based with inline styles because email programs ignore stylesheets. Every
 * value passed in is escaped. A plain-text version is produced from the same content.
 */
final class EmailTemplate
{
    public const LOGO_CID = 'brand-logo';

    /**
     * @param array{heading: string, greeting?: string, paragraphs?: string[], button?: array{label: string, url: string},
     *              facts?: array<string, string>, note?: string, preheader?: string} $c
     * @return array{html: string, text: string}
     */
    public static function render(array $c): array
    {
        $e = static fn(?string $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $nl = static fn(?string $v): string => nl2br(htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);

        $name = company('name');
        $email = (string) company('email');
        $phone = (string) company('phone');
        $website = (string) company('website');
        $site = 'https://' . $website;
        $address = company('address');
        $ncr = company('ncr_number');
        $t = Theme::email();
        $logo = is_file(self::logoPath());

        $font = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
        $paras = '';
        foreach ($c['paragraphs'] ?? [] as $p) {
            $paras .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.6;color:#334155;">' . $nl($p) . '</p>';
        }

        $button = '';
        if (!empty($c['button'])) {
            $b = $c['button'];
            $button = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 20px;"><tr>'
                . '<td align="center" bgcolor="' . $t['accent'] . '" style="border-radius:10px;background:' . $t['accent'] . ';">'
                . '<a href="' . $e($b['url']) . '" target="_blank" style="display:inline-block;padding:14px 30px;font-family:' . $font . ';font-size:16px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;">' . $e($b['label']) . '</a>'
                . '</td></tr></table>'
                . '<p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#64748b;">If the button does not work, copy this link into your browser:<br>'
                . '<a href="' . $e($b['url']) . '" target="_blank" style="color:' . $t['link'] . ';word-break:break-all;">' . $e($b['url']) . '</a></p>';
        }

        $facts = '';
        if (!empty($c['facts'])) {
            $facts = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 18px;border:1px solid #e2e8f0;border-radius:10px;">';
            foreach ($c['facts'] as $label => $value) {
                $facts .= '<tr><td valign="top" width="32%" style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:13px;font-weight:700;color:#64748b;">' . $e((string) $label) . '</td>'
                    . '<td valign="top" style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:15px;line-height:1.5;color:#0f172a;">' . $nl($value) . '</td></tr>';
            }
            $facts .= '</table>';
        }

        $note = !empty($c['note']) ? '<p style="margin:16px 0 0;font-size:13px;line-height:1.5;color:#64748b;">' . $nl($c['note']) . '</p>' : '';
        $greeting = !empty($c['greeting']) ? '<p style="margin:0 0 16px;font-size:16px;line-height:1.6;color:#334155;">' . $e($c['greeting']) . '</p>' : '';
        $pre = $e($c['preheader'] ?? $c['heading']);

        $brandText = '<td valign="middle" style="font-family:' . $font . ';">'
            . '<div style="font-size:21px;font-weight:800;letter-spacing:2px;color:' . $t['navy'] . ';line-height:1.1;">' . $e((string) company('short_name')) . '</div>'
            . (company('subtitle') ? '<div style="font-size:12px;letter-spacing:1px;color:#64748b;line-height:1.4;">' . $e((string) company('subtitle')) . '</div>' : '') . '</td>';
        $logoCell = '';
        if ($logo) {
            $size = @getimagesize(self::logoPath()) ?: [1, 1];
            $scale = min(52 / max(1, $size[1]), 120 / max(1, $size[0]), 1.0);
            $lw = max(1, (int) round($size[0] * $scale));
            $lh = max(1, (int) round($size[1] * $scale));
            $logoCell = '<td valign="middle" width="' . ($lw + 12) . '" style="padding-right:12px;"><img src="cid:' . self::LOGO_CID . '" width="' . $lw . '" height="' . $lh . '" alt="" style="display:block;border:0;width:' . $lw . 'px;height:' . $lh . 'px;"></td>';
        }
        $linkStyle = 'color:' . $t['light'] . ';text-decoration:none;';
        $contactParts = [];
        if ($email !== '') {
            $contactParts[] = '<a href="mailto:' . $e($email) . '" style="' . $linkStyle . '">' . $e($email) . '</a>';
        }
        if ($phone !== '') {
            $contactParts[] = '<a href="tel:' . $e((string) company('phone_e164')) . '" style="' . $linkStyle . '">' . $e($phone) . '</a>';
        }
        if ($website !== '') {
            $contactParts[] = '<a href="' . $e($site) . '" style="' . $linkStyle . '">' . $e($website) . '</a>';
        }
        $contact = $contactParts ? '<div>' . implode(' &nbsp;&middot;&nbsp; ', $contactParts) . '</div>' : '';
        $addrLine = $address ? '<div style="margin-top:6px;">' . $e($address) . '</div>' : '';
        $ncrLine = $ncr ? '<div style="margin-top:6px;">NCR registered credit provider ' . $e($ncr) . '</div>' : '';

        $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="x-apple-disable-message-reformatting"><title>' . $e($c['heading']) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f1f5f9;">'
            . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f1f5f9;">' . $pre . '</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9" style="background:#f1f5f9;"><tr><td align="center" style="padding:28px 12px;">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">'
            // accent bar
            . '<tr><td height="5" bgcolor="' . $t['accent'] . '" style="height:5px;line-height:5px;font-size:0;background:' . $t['accent'] . ';border-radius:14px 14px 0 0;">&nbsp;</td></tr>'
            // header
            . '<tr><td bgcolor="#ffffff" style="background:#ffffff;padding:22px 32px;border-left:1px solid #e2e8f0;border-right:1px solid #e2e8f0;">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>' . $logoCell . $brandText . '</tr></table></td></tr>'
            // body card
            . '<tr><td bgcolor="#ffffff" style="background:#ffffff;padding:8px 32px 30px;border-left:1px solid #e2e8f0;border-right:1px solid #e2e8f0;font-family:' . $font . ';">'
            . '<h1 style="margin:0 0 18px;font-size:26px;line-height:1.25;font-weight:800;color:' . $t['navy'] . ';">' . $e($c['heading']) . '</h1>'
            . $greeting . $paras . $facts . $button . $note
            . '</td></tr>'
            // footer
            . '<tr><td bgcolor="' . $t['navy'] . '" style="background:' . $t['navy'] . ';padding:24px 32px;border-radius:0 0 14px 14px;font-family:' . $font . ';font-size:13px;line-height:1.6;color:#b6c4dc;">'
            . '<div style="font-size:14px;font-weight:700;color:#ffffff;">' . $e($name) . '</div>'
            . '<div style="color:' . $t['light'] . ';font-style:italic;margin-bottom:10px;">' . $e((string) company('tagline')) . '</div>'
            . $contact . $addrLine . $ncrLine
            . '<div style="margin-top:14px;padding-top:12px;border-top:1px solid ' . $t['border'] . ';font-size:12px;color:#8fa3c4;">'
            . 'You received this email because of activity on your ' . $e((string) company('short_name')) . ' account or enquiry. For your safety, never send ID numbers, bank details or documents by email: upload them in your secure portal.'
            . '</div></td></tr>'
            . '</table></td></tr></table></body></html>';

        // Plain-text version of the same message.
        $lines = [strtoupper($name), str_repeat('-', 40), '', $c['heading'], ''];
        if (!empty($c['greeting'])) {
            $lines[] = $c['greeting'];
            $lines[] = '';
        }
        foreach ($c['paragraphs'] ?? [] as $p) {
            $lines[] = $p;
            $lines[] = '';
        }
        foreach ($c['facts'] ?? [] as $label => $value) {
            $lines[] = $label . ': ' . $value;
        }
        if (!empty($c['facts'])) {
            $lines[] = '';
        }
        if (!empty($c['button'])) {
            $lines[] = $c['button']['label'] . ':';
            $lines[] = $c['button']['url'];
            $lines[] = '';
        }
        if (!empty($c['note'])) {
            $lines[] = $c['note'];
            $lines[] = '';
        }
        $lines[] = str_repeat('-', 40);
        $lines[] = $name . ' - ' . company('tagline');
        $contactText = array_filter([
            $email !== '' ? 'Email: ' . $email : '',
            $phone !== '' ? 'Phone: ' . $phone : '',
            $website !== '' ? 'Web: ' . $website : '',
        ]);
        if ($contactText) {
            $lines[] = implode('  ', $contactText);
        }
        if ($address) {
            $lines[] = 'Address: ' . $address;
        }
        if ($ncr) {
            $lines[] = 'NCR registered credit provider ' . $ncr;
        }
        $lines[] = 'Never send ID numbers, bank details or documents by email. Upload them in your secure portal.';

        return ['html' => $html, 'text' => implode("\n", $lines) . "\n"];
    }

    public static function logoPath(): string
    {
        return BrandingImages::path('email-logo.png') ?? (defined('PUBLIC_PATH') ? PUBLIC_PATH : BASE_PATH . '/public') . '/assets/images/email-logo.png';
    }

    public static function appUrl(string $path = ''): string
    {
        return rtrim((string) Env::get('APP_URL', ''), '/') . $path;
    }
}
