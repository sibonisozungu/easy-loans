<section class="page-hero">
    <div class="container">
        <h1>Contact Us</h1>
        <p>Send us an enquiry, or reach us by email or telephone.</p>
    </div>
</section>

<section class="block">
    <div class="container">
        <div class="grid grid-2">
            <div>
                <h2>Get in touch</h2>
                <ul class="contact-list">
                    <?php if (company('email')): ?>
                        <li><?= icon('mail') ?><div><div class="muted">Business email</div><a href="mailto:<?= e(company('email')) ?>"><?= e(company('email')) ?></a></div></li>
                    <?php endif; ?>
                    <?php if (company('phone')): ?>
                        <li><?= icon('phone') ?><div><div class="muted">Telephone</div><a href="tel:<?= e(company('phone_e164')) ?>"><?= e(company('phone')) ?></a></div></li>
                    <?php endif; ?>
                    <?php if (company('website')): ?>
                        <li><?= icon('globe') ?><div><div class="muted">Website</div><?= e(company('website')) ?></div></li>
                    <?php endif; ?>
                    <?php if (company('address')): ?>
                        <li><?= icon('pin') ?><div><div class="muted">Office address</div><?= e(company('address')) ?></div></li>
                    <?php endif; ?>
                </ul>
                <p class="form-hint">Please do not send ID numbers, bank details or other sensitive documents by email. Upload them in your secure applicant portal.</p>
        <?php if (company('address') && company('show_map') !== '0'): ?>
            <?php $q = rawurlencode((string) company('address')); ?>
            <div class="map-wrap map-wrap--side">
                <h3>Find us</h3>
                
                <div class="map-embed">
                    <iframe title="Map showing the office at <?= e(company('address')) ?>" src="https://www.google.com/maps?q=<?= $q ?>&amp;output=embed" width="600" height="380" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
                <p>
                    <a class="btn btn-primary btn-sm" href="https://www.google.com/maps/search/?api=1&amp;query=<?= $q ?>" target="_blank" rel="noopener"><?= icon('pin', 'icon icon-sm') ?> Open in Google Maps</a>
                    <a class="btn btn-outline btn-sm" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= $q ?>" target="_blank" rel="noopener">Get directions</a>
                </p>
            </div>
        <?php endif; ?>
            </div>

            <div class="card">
                <h2>Enquiry form</h2>
                <form method="post" action="/contact" novalidate>
                    <?= csrf_field() ?>
                    <div class="hp" aria-hidden="true">
                        <label for="website">Leave this field empty</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="name">Your name</label>
                        <input class="form-control" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" autocomplete="name" maxlength="100" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email address</label>
                            <input class="form-control" type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone (optional)</label>
                            <input class="form-control" type="tel" id="phone" name="phone" value="<?= e($old['phone'] ?? '') ?>" autocomplete="tel">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <select class="form-control" id="subject" name="subject" required>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?= e($s) ?>"<?= ($old['subject'] ?? '') === $s ? ' selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea class="form-control" id="message" name="message" maxlength="2000" required><?= e($old['message'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group"><?= App\Services\Captcha::widget() ?></div>
                    <button class="btn btn-primary btn-block" type="submit">Send enquiry</button>
                    <p class="form-hint">By sending this form you agree to us using your details to respond, as described in our <a href="/privacy">Privacy Policy</a>.</p>
                </form>
            </div>
        </div>
    </div>
</section>