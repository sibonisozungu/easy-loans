<section class="page-hero">
    <div class="container">
        <h1>Privacy Policy</h1>
        <p>Last updated: <?= e(company('legal_updated')) ?></p>
    </div>
</section>

<section class="block">
    <div class="container prose">
        <p>This policy explains how <?= e(company('name')) ?> ("we", "us") collects, uses and protects personal information, in line with the Protection of Personal Information Act, 2013 (POPIA).</p>

        <h2>Information we collect</h2>
        <ul>
            <li>Identity and contact details: name, email address, telephone number, ID number and address.</li>
            <li>Financial information you give us for a loan application: employment, income, expenses, bank statements and bank account details.</li>
            <li>Business information for business loans: registration documents, financial statements and owner details.</li>
            <li>Technical information: IP address, browser type and a session cookie needed to keep you signed in.</li>
            <li>Messages and enquiries you send us.</li>
        </ul>

        <h2>Why we use it</h2>
        <ul>
            <li>To assess and process your loan application, and to manage your loan if it is approved.</li>
            <li>To verify your identity and the documents you provide.</li>
            <li>To communicate with you about your application or enquiry.</li>
            <li>To keep our systems secure and to meet legal and regulatory obligations.</li>
        </ul>

        <h2>Sharing</h2>
        <p>We share personal information only where needed to assess your application or manage your loan, where the law requires it, or with service providers who process it on our behalf under confidentiality obligations. We do not sell personal information.</p>

        <h2>Storage and security</h2>
        <p>Documents you upload are stored privately and are available only to authorised staff. We use access controls, encrypted connections and activity logs to protect information.</p>

        <h2>Retention</h2>
        <p>We keep personal information only for as long as needed for the purposes above or as required by law.</p>

        <h2>Cookies</h2>
        <p>We use a session cookie to keep you signed in and to protect forms. We do not use advertising cookies.</p>

        <h2>Your rights</h2>
        <p>You may ask to access, correct or delete your personal information, or object to its processing, by contacting us. You may also lodge a complaint with the Information Regulator of South Africa.</p>

        <h2>Contact</h2>
        <?php if (company('email') || company('phone')): ?>
            <p><?php if (company('email')): ?>Email <a href="mailto:<?= e(company('email')) ?>"><?= e(company('email')) ?></a><?php endif; ?><?php if (company('email') && company('phone')): ?> or call <?php elseif (company('phone')): ?>Call <?php endif; ?><?php if (company('phone')): ?><?= e(company('phone')) ?><?php endif; ?>.</p>
        <?php else: ?>
            <p>Use the enquiry form on the Contact Us page.</p>
        <?php endif; ?>

        <h2>Changes</h2>
        <p>We may update this policy. The date at the top shows when it was last changed.</p>
    </div>
</section>
