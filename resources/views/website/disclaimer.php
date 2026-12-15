<section class="page-hero">
    <div class="container">
        <h1>Disclaimer and Credit Disclosures</h1>
    </div>
</section>

<section class="block">
    <div class="container prose">
        <h2>Credit disclosures</h2>
        <ul>
            <li>All loans are subject to credit assessment, affordability checks and approval. Approval is not guaranteed.</li>
            <li>The cost of credit, including interest and fees, the loan term and the repayment schedule are set out in your individual loan offer. Read it carefully before you accept.</li>
            <li>Borrow only what you can afford to repay. Failing to repay a loan can have consequences, including costs and a negative effect on your credit record.</li>
            <?php if (company('ncr_number')): ?>
                <li><?= e(company('name')) ?> is a registered credit provider, NCR registration number <?= e(company('ncr_number')) ?>.</li>
            <?php endif; ?>
        </ul>

        <h2>Website disclaimer</h2>
        <p>The information on this website is general and is not financial, legal or tax advice. We aim to keep it accurate, but it may change without notice. Nothing on this website is an offer or a promise of credit, or of the time in which a loan will be paid.</p>

        <h2>Related policies</h2>
        <p>See our <a href="/privacy">Privacy Policy</a> and <a href="/terms">Terms and Conditions</a>.</p>
    </div>
</section>
