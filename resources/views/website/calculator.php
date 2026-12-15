<section class="page-hero">
    <div class="container">
        <h1>Loan Calculator</h1>
        <p>See what a loan could cost. Choose a loan, the amount and how long you want to repay it.</p>
    </div>
</section>

<section class="block">
    <div class="container">
        <?php if (!$products): ?>
            <div class="notice">Our loan calculator is not available yet. Please <a href="/contact">contact us</a> and we will be glad to help.</div>
        <?php else: ?>
        <div class="split calc">
            <form method="get" action="/calculator" class="card" novalidate>
                <h2>Your loan</h2>
                <div class="form-group"><label for="product">Loan type</label>
                    <select class="form-control" id="product" name="product">
                        <?php foreach ($products as $p): ?><option value="<?= e($p['slug']) ?>"<?= $p['slug'] === $selected['slug'] ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="form-group"><label for="amount">Amount you want to borrow (R)</label>
                    <input class="form-control" id="amount" name="amount" inputmode="decimal" value="<?= e((string) ($amount ?? '')) ?>">
                    <div class="form-hint">From <?= e(money($selected['min_amount'])) ?> to <?= e(money($selected['max_amount'])) ?></div></div>
                <div class="form-group"><label for="term">Repay over (months)</label>
                    <input class="form-control" id="term" name="term" inputmode="numeric" value="<?= e((string) ($term ?? '')) ?>">
                    <div class="form-hint"><?= (int) $selected['min_term_months'] ?> to <?= (int) $selected['max_term_months'] ?> months</div></div>
                <?php foreach ($errors as $err): ?><div class="alert alert-danger alert-inline" role="alert"><?= e($err) ?></div><?php endforeach; ?>
                <button class="btn btn-primary btn-block" type="submit">Calculate</button>
                <p class="form-hint">Choosing a different loan type? Select it and press Calculate to update the limits.</p>
            </form>

            <div>
                <?php if ($result): ?>
                <div class="card calc-result" id="result">
                    <h2>Your estimate</h2>
                    <p class="calc-big"><?= e(money($result['installment'])) ?><small> <?= (int) $term === 1 ? 'to repay in one payment' : 'a month for ' . (int) $term . ' months' ?></small></p>
                    <table class="table"><tbody>
                        <tr><th>Amount you receive</th><td class="num"><?= e(money($amount)) ?></td></tr>
                        <tr><th>Initiation fee<?= $selected['initiation_fee_mode'] === 'separate' ? '' : ' (added to the loan)' ?></th><td class="num"><?= e(money($selected['initiation_fee'])) ?></td></tr>
                        <tr><th>Interest at <?= e(rate_label($selected['interest_rate'], $selected['interest_period'])) ?></th><td class="num"><?= e(money($result['interest_total'])) ?></td></tr>
                        <tr><th>Monthly service fee<?= (int) $term > 1 ? ' (' . (int) $term . ' months)' : '' ?></th><td class="num"><?= e(money((float) $selected['monthly_service_fee'] * (int) $term)) ?></td></tr>
                        <tr class="calc-total"><th>Total you repay</th><td class="num"><?= e(money($result['total_repayable'])) ?></td></tr>
                    </tbody></table>
                    <?php if ((int) $term > 1): ?>
                    <details class="calc-schedule"><summary>See the month-by-month schedule</summary>
                        <div class="table-wrap"><table class="table">
                            <thead><tr><th>#</th><th class="num">Capital</th><th class="num">Interest</th><th class="num">Fees</th><th class="num">Payment</th></tr></thead>
                            <tbody><?php foreach ($result['schedule'] as $row): ?>
                                <tr><td><?= (int) $row['number'] ?></td><td class="num"><?= e(money($row['principal_due'])) ?></td><td class="num"><?= e(money($row['interest_due'])) ?></td><td class="num"><?= e(money($row['fee_due'])) ?></td><td class="num"><?= e(money($row['total_due'])) ?></td></tr>
                            <?php endforeach; ?></tbody>
                        </table></div>
                    </details>
                    <?php endif; ?>
                    <p><a href="/apply" class="btn btn-gold">Apply Now <?= icon('arrow') ?></a></p>
                </div>
                <?php endif; ?>
                <div class="notice">This calculator gives an estimate only and is not an offer of credit. Every loan is subject to a credit and affordability assessment and approval. Your loan offer shows the final amounts, and you only accept it if you are happy with it.<?= company('ncr_number') ? ' NCR registered credit provider ' . e(company('ncr_number')) . '.' : '' ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
