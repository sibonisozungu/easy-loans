<section class="page-hero">
    <div class="container">
        <h1>Frequently Asked Questions</h1>
        <p>Answers to common questions about applying with us.</p>
    </div>
</section>

<section class="block">
    <div class="container">
        <div class="faq">
            <?php foreach ($faqs as [$q, $a]): ?>
                <details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
            <?php endforeach; ?>
        </div>
        <p>Can't find your answer? <a href="/contact">Contact us</a>.</p>
    </div>
</section>
