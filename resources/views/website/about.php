<section class="page-hero">
    <div class="container">
        <h1>About Us</h1>
        <p><?= e(company('tagline')) ?></p>
    </div>
</section>

<section class="block">
    <div class="container split">
        <div>
            <span class="eyebrow">Who we are</span>
            <h2>OLUDNAM INVESTMENT HOLDINGS</h2>
            <p class="section-intro">OLUDNAM INVESTMENT HOLDINGS provides finance solutions for individuals and businesses. We combine an online application process with personal support from our consultants, so you always know where your application stands.</p>
            <p class="section-intro">Our approach is simple: assess each application carefully and fairly, communicate clearly, and give you the information you need before you commit to a loan.</p>
            <ul class="checklist">
                <li><?= icon('check', 'icon icon-sm') ?> Lend responsibly and assess affordability.</li>
                <li><?= icon('check', 'icon icon-sm') ?> Explain the terms of every offer in plain language.</li>
                <li><?= icon('check', 'icon icon-sm') ?> Protect the personal information entrusted to us.</li>
                <li><?= icon('check', 'icon icon-sm') ?> Treat every applicant with respect.</li>
            </ul>
        </div>
        <figure class="photo">
            <img src="<?= e(asset('images/office-1.jpg')) ?>" alt="The OLUDNAM reception area with the company logo on the wall" width="1200" height="800" loading="lazy">
        </figure>
    </div>
</section>

<section class="block alt" id="founder">
    <div class="container split split-reverse">
        <figure class="photo photo-portrait">
            <img src="<?= e(asset('images/founder.jpg')) ?>" alt="Mr Ndumiso Thusini, Founder and CEO of OLUDNAM INVESTMENT HOLDINGS" width="720" height="901" loading="lazy">
        </figure>
        <div>
            <span class="eyebrow">Leadership</span>
            <h2>Mr Ndumiso Thusini</h2>
            <p class="role">Founder and CEO</p>
            <blockquote class="pull">Leading with vision.<br>Building with purpose.<br>Investing in a better tomorrow.</blockquote>
            <div class="pillars">
                <span class="pillar"><?= icon('chart') ?> Strategic Investment</span>
                <span class="pillar"><?= icon('users') ?> Sustainable Growth</span>
                <span class="pillar"><?= icon('shield') ?> Long-Term Value</span>
            </div>
        </div>
    </div>
</section>

<section class="block">
    <div class="container">
        <div class="grid grid-2">
            <div class="card"><span class="card-icon"><?= icon('globe', 'icon icon-lg') ?></span><h3>Our vision</h3><p>To be a trusted finance partner that helps people and businesses grow.</p></div>
            <div class="card"><span class="card-icon"><?= icon('briefcase', 'icon icon-lg') ?></span><h3>Our mission</h3><p>To provide accessible, transparent finance solutions supported by responsible assessment and dependable service.</p></div>
        </div>
    </div>
</section>

<section class="block alt">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">Our values</span>
            <h2>What guides us</h2>
        </div>
        <div class="grid grid-4">
            <div class="card"><span class="card-icon"><?= icon('shield', 'icon icon-lg') ?></span><h3>Integrity</h3><p>We do what we say and keep our dealings honest.</p></div>
            <div class="card"><span class="card-icon"><?= icon('file', 'icon icon-lg') ?></span><h3>Transparency</h3><p>You see the terms of your offer before you accept.</p></div>
            <div class="card"><span class="card-icon"><?= icon('users', 'icon icon-lg') ?></span><h3>Respect</h3><p>We treat applicants and clients fairly and with dignity.</p></div>
            <div class="card"><span class="card-icon"><?= icon('chart', 'icon icon-lg') ?></span><h3>Growth</h3><p>We measure our success by the growth of the people and businesses we serve.</p></div>
        </div>
    </div>
</section>

<section class="block">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">Our offices</span>
            <h2>Where we work</h2>
            <p class="section-intro">Our offices are designed around clear, open service for every client.</p>
        </div>
        <div class="grid grid-2">
            <figure class="photo"><img src="<?= e(asset('images/office-1.jpg')) ?>" alt="OLUDNAM reception and meeting rooms" width="1200" height="800" loading="lazy"></figure>
            <figure class="photo"><img src="<?= e(asset('images/office-2.jpg')) ?>" alt="OLUDNAM reception with staff and visitors" width="1200" height="800" loading="lazy"></figure>
        </div>
    </div>
</section>

<?php $businesses = config_file('businesses'); ?>
<?php if ($businesses): ?>
<section class="block alt" id="businesses">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">The OLUDNAM family</span>
            <h2>Other businesses under OLUDNAM</h2>
        </div>
        <div class="grid grid-3 biz-grid">
            <?php foreach ($businesses as $b): ?>
                <?php $tag = $b['url'] ? 'a' : 'div'; ?>
                <<?= $tag ?> class="card biz"<?= $b['url'] ? ' href="' . e($b['url']) . '" target="_blank" rel="noopener"' : '' ?>>
                    <span class="biz-logo biz-<?= e($b['logo_bg']) ?>"><img src="<?= e(asset($b['logo'])) ?>" alt="<?= e($b['name']) ?> logo" width="<?= (int) $b['width'] ?>" height="<?= (int) $b['height'] ?>" loading="lazy"></span>
                    <h3><?= e($b['name']) ?></h3>
                    <p><?= e($b['description']) ?></p>
                </<?= $tag ?>>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="cta">
    <div class="container">
        <h2>Let's talk about your finance needs</h2>
        <p>Apply online or get in touch with our team.</p>
        <a href="/apply" class="btn btn-gold btn-lg">Apply Now <?= icon('arrow') ?></a>
        <a href="/contact" class="btn btn-outline-light btn-lg">Contact Us</a>
    </div>
</section>
