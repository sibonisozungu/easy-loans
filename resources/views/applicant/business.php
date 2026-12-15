<?php
$v = fn(string $k) => $old[$k] ?? ($business[$k] ?? '');
$sel = fn(string $k, string $val) => $v($k) === $val ? ' selected' : '';
?>
<div class="page-head"><h1>My business</h1><p>Needed for business loan applications.</p></div>
<form method="post" action="/applicant/business" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="panel">
        <h2>Business details</h2>
        <div class="form-grid">
            <div class="form-group"><label for="name">Registered business name</label><input class="form-control" id="name" name="name" value="<?= e($v('name')) ?>"></div>
            <div class="form-group"><label for="registration_number">Registration number</label><input class="form-control" id="registration_number" name="registration_number" value="<?= e($v('registration_number')) ?>"></div>
            <div class="form-group"><label for="vat_number">VAT number (optional)</label><input class="form-control" id="vat_number" name="vat_number" value="<?= e($v('vat_number')) ?>"></div>
            <div class="form-group"><label for="industry">Industry</label><input class="form-control" id="industry" name="industry" value="<?= e($v('industry')) ?>"></div>
            <div class="form-group"><label for="trading_since">Trading since</label><input class="form-control" id="trading_since" name="trading_since" type="date" value="<?= e($v('trading_since')) ?>"></div>
            <div class="form-group"><label for="monthly_turnover">Average monthly turnover (R)</label><input class="form-control" id="monthly_turnover" name="monthly_turnover" inputmode="decimal" value="<?= e($v('monthly_turnover')) ?>"></div>
        </div>
        <div class="form-group"><label for="address">Business address</label><input class="form-control" id="address" name="address" value="<?= e($v('address')) ?>"></div>
    </div>
    <div class="panel">
        <h2>Business bank account for payment</h2>
        <div class="form-grid">
            <div class="form-group"><label for="bank_name">Bank</label><input class="form-control" id="bank_name" name="bank_name" value="<?= e($v('bank_name')) ?>"></div>
            <div class="form-group"><label for="bank_account_holder">Account holder</label><input class="form-control" id="bank_account_holder" name="bank_account_holder" value="<?= e($v('bank_account_holder')) ?>"></div>
            <div class="form-group"><label for="bank_account_number">Account number</label><input class="form-control" id="bank_account_number" name="bank_account_number" inputmode="numeric" autocomplete="off" placeholder="<?= !empty($business['bank_account_last4']) ? 'Saved: ends ' . e($business['bank_account_last4']) : '' ?>"></div>
            <div class="form-group"><label for="bank_branch_code">Branch code</label><input class="form-control" id="bank_branch_code" name="bank_branch_code" inputmode="numeric" maxlength="6" value="<?= e($v('bank_branch_code')) ?>"></div>
            <div class="form-group"><label for="bank_account_type">Account type</label>
                <select class="form-control" id="bank_account_type" name="bank_account_type"><option value="">Choose...</option>
                    <?php foreach (\App\Services\ProfileService::ACCOUNT_TYPES as $k => $label): ?><option value="<?= e($k) ?>"<?= $sel('bank_account_type', $k) ?>><?= e($label) ?></option><?php endforeach; ?>
                </select></div>
<?php $PROOF = \App\Services\BankProofService::find(isset($business['bank_proof_id']) ? (int) $business['bank_proof_id'] : null); ?>
            <div class="form-group grid-span-full"><label for="bank_proof">Proof of bank account<?= !empty($PROOF) ? ' (only if you change the account)' : '' ?></label>
                <input class="form-control" type="file" id="bank_proof" name="bank_proof" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                <p class="form-hint"><?= e(\App\Services\BankProofService::HINT) ?><?php if (!empty($PROOF)): ?><br>On file: <a href="/bank-proofs/<?= (int) $PROOF['id'] ?>" target="_blank" rel="noopener"><?= e($PROOF['original_name']) ?></a>, uploaded <?= e(date_fmt($PROOF['created_at'])) ?>.<?php endif; ?></p></div>
        </div>
    </div>
    <button class="btn btn-primary" type="submit">Save business</button>
</form>
