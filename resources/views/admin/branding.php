<?php
use App\Services\BrandingImages;
use App\Services\Theme;

/** @var array $values @var bool $hasLogo */
$color = (string) $values['brand_color'];
$logoMode = ($values['brand_color_mode'] ?? 'logo') === 'logo';
$white = Theme::contrast('#ffffff', $color);
$navy = Theme::contrast(Theme::NAVY_TEXT, $color);
$fmt = static fn (float $n): string => number_format($n, 1) . ':1 ' . ($n >= 4.5 ? '(passes)' : '(too low)');
?>
<div class="page-head"><h1>Company and branding</h1>
    <p>These details and your logo appear on the website, in the portals, in emails and on loan agreements. Changes apply straight away.</p></div>
<form method="post" action="/admin/branding" enctype="multipart/form-data" class="panel">
    <?= csrf_field() ?>
    <div class="panel-head"><h2>Company details</h2></div>
    <div class="form-grid">
        <div class="form-group"><label for="b-name">Legal name</label><input class="form-control" id="b-name" name="name" maxlength="120" required value="<?= e($values['name']) ?>"></div>
        <div class="form-group"><label for="b-short">Short name</label><input class="form-control" id="b-short" name="short_name" maxlength="40" required value="<?= e($values['short_name']) ?>"></div>
        <div class="form-group"><label for="b-tagline">Tagline</label><input class="form-control" id="b-tagline" name="tagline" maxlength="160" value="<?= e($values['tagline']) ?>"></div>
        <div class="form-group"><label for="b-sub">Header subtitle (optional)</label><input class="form-control" id="b-sub" name="subtitle" maxlength="60" value="<?= e($values['subtitle']) ?>"><div class="form-hint">Small text under the name in the site header.</div></div>
        <div class="form-group"><label for="b-email">Business email</label><input class="form-control" id="b-email" name="email" type="email" maxlength="120" value="<?= e($values['email']) ?>"></div>
        <div class="form-group"><label for="b-phone">Telephone</label><input class="form-control" id="b-phone" name="phone" maxlength="30" value="<?= e($values['phone']) ?>"></div>
        <div class="form-group"><label for="b-wa">WhatsApp number</label><input class="form-control" id="b-wa" name="whatsapp" inputmode="numeric" maxlength="20" value="<?= e($values['whatsapp']) ?>"><div class="form-hint">Digits only, with the country code and no plus, for example 27821234567. Empty hides the WhatsApp button.</div></div>
        <div class="form-group"><label for="b-site">Website</label><input class="form-control" id="b-site" name="website" maxlength="120" value="<?= e($values['website']) ?>"></div>
        <div class="form-group"><label for="b-reg">Registration number</label><input class="form-control" id="b-reg" name="registration_number" maxlength="40" value="<?= e($values['registration_number']) ?>"></div>
        <div class="form-group"><label for="b-ncr">NCR registration number</label><input class="form-control" id="b-ncr" name="ncr_number" maxlength="40" value="<?= e($values['ncr_number']) ?>"><div class="form-hint">Enter this only once it is verified. It is shown in the footer and in emails.</div></div>
    </div>
    <div class="form-group"><label for="b-addr">Address</label><input class="form-control" id="b-addr" name="address" maxlength="255" value="<?= e($values['address']) ?>"></div>
    <div class="form-group"><label><input type="checkbox" name="show_map" value="1"<?= $values['show_map'] === '0' ? '' : ' checked' ?>> Show a map on the contact page (only when an address is set)</label></div>

    <div class="panel-head"><h2>Logo and colour</h2></div>
    <div class="form-group">
        <label>Current logo</label>
        <div><img src="/brand/logo.png?v=<?= e(BrandingImages::version()) ?>" alt="Current logo" style="max-height:84px;max-width:240px;background:#fff;border:1px solid var(--border);border-radius:8px;padding:8px"></div>
        <div class="form-hint"><?= $hasLogo ? 'Your uploaded logo.' : 'The default placeholder logo. Upload your own below.' ?></div>
    </div>
    <div class="form-group"><label for="b-logo">Upload a new logo</label><input class="form-control" id="b-logo" name="logo" type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
        <div class="form-hint">PNG or JPG, up to 2 MB, between 64 and 4000 pixels on each side. A transparent PNG works best. We create the header logo, email logo, favicon, phone icon and sharing image from it.</div></div>
    <fieldset class="form-group form-fieldset" data-brand-mode>
        <legend class="form-label">Brand colour</legend>
        <label><input type="radio" name="brand_color_mode" value="logo"<?= $logoMode ? ' checked' : '' ?>> Pick the colour from the logo</label>
        <label><input type="radio" name="brand_color_mode" value="manual"<?= $logoMode ? '' : ' checked' ?>> Choose the colour myself</label>
        <div class="actions">
            <input id="b-color" name="brand_color_picker" type="color" value="<?= e($color) ?>" aria-label="Pick brand colour" data-brand-picker<?= $logoMode ? ' disabled' : '' ?>>
            <input class="form-control form-inline" name="brand_color" value="<?= e($color) ?>" maxlength="7" pattern="#[0-9a-fA-F]{6}" aria-label="Brand colour hex" data-brand-hex<?= $logoMode ? ' disabled' : '' ?>>
        </div>
        <div class="form-hint" data-mode-hint="logo"<?= $logoMode ? '' : ' hidden' ?>><?= $hasLogo ? 'The colour is taken from your logo, and again each time you upload a new one. The colour shown is the current one.' : 'The colour will be taken from the logo you upload. Until then the default colour is used.' ?></div>
        <div class="form-hint" data-mode-hint="manual"<?= $logoMode ? ' hidden' : '' ?>>This colour stays the same when you upload a new logo.</div>
    </fieldset>
    <div class="alert alert-info" data-brand-contrast>
        <strong>Readability of this colour</strong><br>
        White text on the colour: <span data-contrast-white><?= e($fmt($white)) ?></span><br>
        Dark navy text on the colour: <span data-contrast-navy><?= e($fmt($navy)) ?></span>
        <div data-contrast-warning<?= max($white, $navy) >= 4.5 ? ' hidden' : '' ?>>Neither text colour reaches the 4.5:1 level for easy reading. Buttons in this colour may be hard to read. Pick a darker or lighter colour.</div>
    </div>
    <button class="btn btn-primary" type="submit">Save</button>
</form>
