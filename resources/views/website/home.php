<section class="hero">
    <span class="blob blob-a"></span><span class="blob blob-b"></span>
    <div class="container">
        <div class="hero-grid">
            <div>
                <span class="pill">Personal and business finance</span>
                <h1>Your Financial <span class="grad-text">Growth</span> Starts Here.</h1>
                <p class="lead">Finance solutions designed to support your personal ambitions and business goals.</p>
                <p class="tagline"><?= e(company('tagline')) ?></p>
                <div class="hero-actions">
                    <a href="/apply" class="btn btn-gold btn-lg">Apply Now <?= icon('arrow') ?></a>
                    <a href="/loans" class="btn btn-outline-light btn-lg">Explore our financial solutions</a>
                </div>
                <div class="trust">
                    <span><?= icon('check', 'icon icon-sm') ?> Apply online, any time</span>
                    <span><?= icon('check', 'icon icon-sm') ?> Private document upload</span>
                    <span><?= icon('check', 'icon icon-sm') ?> Track every step</span>
                    <span><?= icon('check', 'icon icon-sm') ?> A consultant to guide you</span>
                </div>
            </div>

            <div class="reveal-on-scroll">
                <div class="tracker" role="img" aria-label="Illustration of the application progress tracker in the applicant portal">
                    <div class="tracker-head"><strong>Application progress</strong><span class="tag">Example</span></div>
                    <ol>
                        <li class="done"><span class="dot"><?= icon('check', 'icon icon-sm') ?></span> Account registered</li>
                        <li class="done"><span class="dot"><?= icon('check', 'icon icon-sm') ?></span> Application submitted</li>
                        <li class="done"><span class="dot"><?= icon('check', 'icon icon-sm') ?></span> Documents uploaded</li>
                        <li class="active"><span class="dot"><?= icon('search', 'icon icon-sm') ?></span> Assessment in progress</li>
                        <li><span class="dot"><?= icon('file', 'icon icon-sm') ?></span> Decision and offer</li>
                    </ol>
                    <p class="tracker-note">An illustration of the progress tracker in your applicant portal.</p>
                </div>
                <div class="hero-chips">
                    <div class="chip"><?= icon('lock') ?> Private document storage</div>
                    <div class="chip"><?= icon('chat') ?> Message your consultant</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="block" id="products">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">Our solutions</span>
            <h2>Finance for your personal and business needs</h2>
            <p class="section-intro">Choose the loan that fits your situation. Every application is assessed individually.</p>
        </div>
        <div class="grid grid-4">
            <?php foreach ($loans as $loan): ?>
                <article class="card">
                    <span class="card-icon"><?= icon($loan['icon'], 'icon icon-lg') ?></span>
                    <h3><?= e($loan['name']) ?></h3>
                    <p><?= e($loan['summary']) ?></p>
                    <a class="card-link" href="/loans#<?= e($loan['slug']) ?>">Learn more <?= icon('arrow', 'icon icon-sm') ?></a>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="text-center mt"><a href="/calculator" class="btn btn-primary">Estimate your repayments <?= icon('arrow') ?></a></p>
    </div>
</section>

<section class="block alt">
    <div class="container split">
        <div>
            <span class="eyebrow">Why <?= e(company('short_name')) ?></span>
            <h2>Clear, secure and easy to follow</h2>
            <p class="section-intro">Everything happens in your secure applicant portal, from your first application to your repayments, with a consultant available to help.</p>
            <ul class="checklist">
                <li><?= icon('check', 'icon icon-sm') ?> Save a draft application and finish it later.</li>
                <li><?= icon('check', 'icon icon-sm') ?> Upload documents from your phone or computer.</li>
                <li><?= icon('check', 'icon icon-sm') ?> See your decision, offer and agreement in one place.</li>
                <li><?= icon('check', 'icon icon-sm') ?> Follow your repayments and request settlement figures.</li>
            </ul>
            <p><a href="/how-it-works" class="btn btn-primary">See how it works <?= icon('arrow') ?></a></p>
        </div>
        <div class="emblem">
            <img class="emblem-logo" src="<?= e(asset('images/logo.png')) ?>" alt="<?= e(company('name')) ?> logo" width="120" height="120">
            <strong><?= e(company('tagline')) ?></strong>
            <div class="stats">
                <div class="stat"><div class="stat-value"><span data-count="4">4</span></div><div class="stat-label">Loan solutions</div></div>
                <div class="stat"><div class="stat-value"><span data-count="6">6</span></div><div class="stat-label">Clear steps</div></div>
                <div class="stat"><div class="stat-value"><span data-count="1">1</span></div><div class="stat-label">Secure portal</div></div>
            </div>
        </div>
    </div>
</section>

<section class="block" aria-labelledby="how">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">How it works</span>
            <h2 id="how">Apply online in a few clear steps</h2>
            <p class="section-intro">From registration to payout, you always know where you are.</p>
        </div>
        <ol class="steps">
            <li><h3>Register</h3><p>Create your account with your email or Google.</p></li>
            <li><h3>Apply</h3><p>Complete a personal or business loan application. Save a draft and return any time.</p></li>
            <li><h3>Upload documents</h3><p>Add your ID, proof of address, bank statements and other supporting documents.</p></li>
            <li><h3>Assessment</h3><p>A consultant reviews your application and documents.</p></li>
            <li><h3>Decision and offer</h3><p>Receive the decision and, if approved, your loan offer to review.</p></li>
            <li><h3>Agreement and payout</h3><p>Accept your agreement and receive payment by bank transfer.</p></li>
        </ol>
    </div>
</section>

<section class="block alt">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">Your portal</span>
            <h2>Everything in one secure place</h2>
        </div>
        <div class="grid grid-3">
            <div class="feature"><span class="card-icon"><?= icon('clipboard') ?></span><div><h3>Track your application</h3><p>See each stage and respond to document requests.</p></div></div>
            <div class="feature"><span class="card-icon"><?= icon('lock') ?></span><div><h3>Private document storage</h3><p>Documents are stored privately and seen only by authorised staff.</p></div></div>
            <div class="feature"><span class="card-icon"><?= icon('chat') ?></span><div><h3>Secure messaging</h3><p>Ask your consultant questions without leaving the portal.</p></div></div>
            <div class="feature"><span class="card-icon"><?= icon('file') ?></span><div><h3>Offers and agreements</h3><p>Review and accept your agreement online.</p></div></div>
            <div class="feature"><span class="card-icon"><?= icon('bank') ?></span><div><h3>Disbursement details</h3><p>See how and where your approved loan is paid.</p></div></div>
            <div class="feature"><span class="card-icon"><?= icon('wallet') ?></span><div><h3>Repayments</h3><p>Follow your repayments and request settlement information.</p></div></div>
        </div>
    </div>
</section>

<section class="block" aria-labelledby="faq-title">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">FAQ</span>
            <h2 id="faq-title">Questions, answered</h2>
        </div>
        <div class="faq center">
            <?php foreach ($faqs as [$q, $a]): ?>
                <details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
            <?php endforeach; ?>
        </div>
        <p class="text-center"><a href="/faq">See all questions</a></p>
    </div>
</section>

<section class="cta">
    <div class="container">
        <h2>Ready to start your application?</h2>
        <p>Register in minutes. All loans are subject to credit assessment and approval.</p>
        <a href="/apply" class="btn btn-gold btn-lg">Apply Now <?= icon('arrow') ?></a>
        <a href="/contact" class="btn btn-outline-light btn-lg">Talk to us</a>
    </div>
</section>
