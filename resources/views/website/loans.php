<section class="page-hero">
    <div class="container">
        <h1>Our Loans</h1>
        <p>Personal and business finance, with the documents you need to apply.</p>
    </div>
</section>

<section class="block">
    <div class="container">
        <p><a href="/calculator" class="btn btn-primary">Try the loan calculator <?= icon('arrow') ?></a></p>
        <div class="notice">Loan amounts, interest rates, fees and terms are confirmed in your individual loan offer after assessment. All loans are subject to credit assessment and approval.</div>
    </div>
</section>

<?php foreach ($loans as $i => $loan): ?>
    <section class="block <?= $i % 2 === 0 ? 'alt' : '' ?>" id="<?= e($loan['slug']) ?>">
        <div class="container">
            <div class="grid grid-2">
                <div>
                    <span class="card-icon"><?= icon($loan['icon'], 'icon icon-lg') ?></span>
                    <h2><?= e($loan['name']) ?></h2>
                    <p><?= e($loan['description']) ?></p>
                    <p><a href="/apply" class="btn btn-primary">Apply Now <?= icon('arrow') ?></a></p>
                </div>
                <div class="card">
                    <h3>Required documentation</h3>
                    <ul class="checklist">
                        <?php foreach ($loan['documents'] as $doc): ?>
                            <li><?= icon('check', 'icon icon-sm') ?> <?= e($doc) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="form-hint">Eligibility is confirmed during assessment. We may ask for additional documents.</p>
                </div>
            </div>
        </div>
    </section>
<?php endforeach; ?>

<section class="cta">
    <div class="container">
        <h2>Ready to apply?</h2>
        <p>Create your account and start your application today.</p>
        <a href="/apply" class="btn btn-gold btn-lg">Apply Now <?= icon('arrow') ?></a>
    </div>
</section>
