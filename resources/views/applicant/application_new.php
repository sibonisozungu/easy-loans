<div class="page-head"><h1>New application</h1><p>Choose a loan and tell us how much you need.</p></div>
<form method="post" action="/applicant/applications" class="panel" novalidate>
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Loan type</label>
        <?php foreach ($products as $p): ?>
            <?php $open = \App\Services\ApplicationService::productAvailable($p); ?>
            <label class="check">
                <input type="radio" name="product_id" value="<?= (int) $p['id'] ?>"<?= $open ? '' : ' disabled' ?><?= ((int) ($old['product_id'] ?? 0) === (int) $p['id']) ? ' checked' : '' ?>>
                <span><strong><?= e($p['name']) ?></strong>
                    <?php if ($open): ?>
                        <br><span class="muted"><?= e($p['description']) ?> From <?= e(money($p['min_amount'])) ?> to <?= e(money($p['max_amount'])) ?> over <?= (int) $p['min_term_months'] ?> to <?= (int) $p['max_term_months'] ?> months.<?= $p['category'] === 'business' && !$business ? ' You will need to <a href="/applicant/business">add your business details</a> first.' : '' ?></span>
                    <?php else: ?>
                        <br><span class="muted">Not open for applications yet.</span>
                    <?php endif; ?>
                </span>
            </label>
        <?php endforeach; ?>
    </div>
    <div class="form-grid">
        <div class="form-group"><label for="amount">Amount needed (R)</label><input class="form-control" id="amount" name="amount" inputmode="decimal" value="<?= e($old['amount'] ?? '') ?>" required></div>
        <div class="form-group"><label for="term_months">Repayment term (months)</label><input class="form-control" id="term_months" name="term_months" inputmode="numeric" value="<?= e($old['term_months'] ?? '') ?>" required></div>
    </div>
    <div class="form-group"><label for="purpose">What is the loan for?</label><input class="form-control" id="purpose" name="purpose" maxlength="255" value="<?= e($old['purpose'] ?? '') ?>"></div>
    <button class="btn btn-primary" type="submit">Save as draft</button>
    <p class="form-hint">Your application is only sent to us when you press Submit on the next page.</p>
</form>
