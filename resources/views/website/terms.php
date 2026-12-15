<section class="page-hero">
    <div class="container">
        <h1>Terms and Conditions</h1>
        <p>Last updated: <?= e(company('legal_updated')) ?></p>
    </div>
</section>

<section class="block">
    <div class="container prose">
        <p>These terms apply to your use of the <?= e(company('name')) ?> website and online application portal. By using them you agree to these terms.</p>

        <h2>Information on this website</h2>
        <p>The website gives general information about our products. It is not an offer of credit. A loan is only offered to you in a written loan offer after we have assessed your application.</p>

        <h2>Applications</h2>
        <ul>
            <li>Every application is subject to credit and affordability assessment and approval.</li>
            <li>You must give true, complete and current information and genuine documents.</li>
            <li>We may decline an application, or ask for more information, at our discretion and in line with applicable law.</li>
        </ul>

        <h2>Your account</h2>
        <p>You are responsible for keeping your sign-in details secure and for activity on your account. Tell us at once if you suspect unauthorised use.</p>

        <h2>Acceptable use</h2>
        <p>You may not misuse the site, attempt to access it without permission, upload harmful or unlawful content, or submit false or misleading information.</p>

        <h2>Intellectual property</h2>
        <p>The content, name and branding of this website belong to <?= e(company('name')) ?> and may not be copied without our written permission.</p>

        <h2>Liability</h2>
        <p>We take reasonable care to keep the website accurate and available, but we do not guarantee that it is free of errors or interruptions. To the extent the law allows, we are not liable for loss arising from your use of the website.</p>

        <h2>Governing law</h2>
        <p>These terms are governed by the laws of the Republic of South Africa.</p>

        <h2>Contact</h2>
        <?php if (company('email')): ?>
            <p>Email <a href="mailto:<?= e(company('email')) ?>"><?= e(company('email')) ?></a>.</p>
        <?php else: ?>
            <p>Use the enquiry form on the Contact Us page.</p>
        <?php endif; ?>
    </div>
</section>
