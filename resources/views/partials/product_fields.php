<?php /** @var array $p a loan_products row; $idp unique id prefix */ ?>
<div class="form-group"><label for="<?= e($idp) ?>d">Description</label><input class="form-control" id="<?= e($idp) ?>d" name="description" maxlength="255" value="<?= e($p['description']) ?>"></div>
<div class="form-grid form-grid-4">
    <div class="form-group"><label>Minimum amount (R)</label><input class="form-control" name="min_amount" inputmode="decimal" value="<?= e($p['min_amount']) ?>"></div>
    <div class="form-group"><label>Maximum amount (R)</label><input class="form-control" name="max_amount" inputmode="decimal" value="<?= e($p['max_amount']) ?>"></div>
    <div class="form-group"><label>Minimum term (months)</label><input class="form-control" name="min_term_months" inputmode="numeric" value="<?= e($p['min_term_months']) ?>"></div>
    <div class="form-group"><label>Maximum term (months)</label><input class="form-control" name="max_term_months" inputmode="numeric" value="<?= e($p['max_term_months']) ?>"></div>
    <div class="form-group"><label>Interest rate (%)</label><input class="form-control" name="interest_rate" inputmode="decimal" value="<?= e($p['interest_rate']) ?>"></div>
    <div class="form-group"><label>Interest rate is charged</label>
        <select class="form-control" name="interest_period">
            <option value="year"<?= ($p['interest_period'] ?? 'year') === 'year' ? ' selected' : '' ?>>Per year</option>
            <option value="month"<?= ($p['interest_period'] ?? '') === 'month' ? ' selected' : '' ?>>Per month</option>
        </select></div>
    <div class="form-group"><label>Initiation fee (R)</label><input class="form-control" name="initiation_fee" inputmode="decimal" value="<?= e($p['initiation_fee']) ?>"></div>
    <div class="form-group"><label>Initiation fee is</label>
        <select class="form-control" name="initiation_fee_mode">
            <option value="capitalised"<?= ($p['initiation_fee_mode'] ?? 'capitalised') === 'capitalised' ? ' selected' : '' ?>>Added to the loan</option>
            <option value="separate"<?= ($p['initiation_fee_mode'] ?? '') === 'separate' ? ' selected' : '' ?>>Charged on top</option>
        </select></div>
    <div class="form-group"><label>Monthly service fee (R)</label><input class="form-control" name="monthly_service_fee" inputmode="decimal" value="<?= e($p['monthly_service_fee']) ?>"></div>
    <label class="check grid-span-3"><input type="checkbox" name="is_active" value="1"<?= (int) $p['is_active'] === 1 ? ' checked' : '' ?>><span>Open for applications (and shown in the website loan calculator)</span></label>
</div>
<p class="form-hint">Added to the loan: the fee is borrowed with the loan and earns interest. Charged on top: the fee is paid in addition, with no interest on it, spread over the instalments.</p>
