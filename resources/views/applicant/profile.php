<?php
$v = fn(string $k) => $old[$k] ?? ($profile[$k] ?? '');
$sel = fn(string $k, string $val) => $v($k) === $val ? ' selected' : '';
?>
<div class="page-head"><h1>My profile</h1><p>We need these details to assess your application and pay out an approved loan.</p></div>
<?php if ($missing): ?>
    <div class="alert alert-warning">Still needed: <?= e(implode(', ', $missing)) ?>.</div>
<?php else: ?>
    <div class="alert alert-success">Your profile is complete.</div>
<?php endif; ?>
<form method="post" action="/applicant/profile" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="panel">
        <h2>Personal details</h2>
        <dl class="kv"><dt>Name</dt><dd><?= e($user['first_name'] . ' ' . $user['last_name']) ?></dd><dt>Email</dt><dd><?= e($user['email']) ?></dd></dl>
        <div class="form-grid">
            <div class="form-group">
                <label for="id_number">South African ID number</label>
                <input class="form-control" id="id_number" name="id_number" inputmode="numeric" maxlength="13" autocomplete="off" placeholder="<?= !empty($profile['id_number_last4']) ? 'Saved: ends ' . e($profile['id_number_last4']) : '13 digits' ?>" value="<?= e($old['id_number'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone number</label>
                <input class="form-control" id="phone" name="phone" type="tel" value="<?= e($v('phone')) ?>" autocomplete="tel">
            </div>
        </div>
        <?php if (!empty($profile['id_number_last4'])): ?><p class="form-hint">Leave the ID number blank to keep the one we have saved.</p><?php endif; ?>
    </div>
    <div class="panel">
        <h2>Address</h2>
        <div class="form-grid">
            <div class="form-group"><label for="address_line1">Street address</label><input class="form-control" id="address_line1" name="address_line1" value="<?= e($v('address_line1')) ?>"></div>
            <div class="form-group"><label for="address_line2">Suburb (optional)</label><input class="form-control" id="address_line2" name="address_line2" value="<?= e($v('address_line2')) ?>"></div>
            <div class="form-group"><label for="city">City / town</label><input class="form-control" id="city" name="city" value="<?= e($v('city')) ?>"></div>
            <div class="form-group"><label for="province">Province</label>
                <select class="form-control" id="province" name="province"><option value="">Choose...</option>
                    <?php foreach (\App\Services\ProfileService::PROVINCES as $p): ?><option<?= $sel('province', $p) ?>><?= e($p) ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label for="postal_code">Postal code</label><input class="form-control" id="postal_code" name="postal_code" inputmode="numeric" maxlength="4" value="<?= e($v('postal_code')) ?>"></div>
        </div>
    </div>
    <div class="panel">
        <h2>Employment and income</h2>
        <div class="form-grid">
            <div class="form-group"><label for="employment_status">Employment status</label>
                <select class="form-control" id="employment_status" name="employment_status"><option value="">Choose...</option>
                    <?php foreach (\App\Services\ProfileService::EMPLOYMENT as $k => $label): ?><option value="<?= e($k) ?>"<?= $sel('employment_status', $k) ?>><?= e($label) ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label for="employer_name">Employer (if employed)</label><input class="form-control" id="employer_name" name="employer_name" value="<?= e($v('employer_name')) ?>"></div>
            <div class="form-group"><label for="gross_monthly_income">Gross monthly income (R)</label><input class="form-control" id="gross_monthly_income" name="gross_monthly_income" inputmode="decimal" value="<?= e($v('gross_monthly_income')) ?>"></div>
        </div>
    </div>
    <div class="panel">
        <h2>Bank account for payment</h2>
        <p class="muted">An approved loan is paid into this account. It must be in your own name.<?= !empty($profile['bank_account_last4']) ? ' Leave the account number blank to keep the one we have saved.' : '' ?></p>
        <div class="form-grid">
            <div class="form-group"><label for="bank_name">Bank</label><input class="form-control" id="bank_name" name="bank_name" value="<?= e($v('bank_name')) ?>"></div>
            <div class="form-group"><label for="bank_account_holder">Account holder</label><input class="form-control" id="bank_account_holder" name="bank_account_holder" value="<?= e($v('bank_account_holder')) ?>"></div>
            <div class="form-group"><label for="bank_account_number">Account number</label><input class="form-control" id="bank_account_number" name="bank_account_number" inputmode="numeric" autocomplete="off" placeholder="<?= !empty($profile['bank_account_last4']) ? 'Saved: ends ' . e($profile['bank_account_last4']) : '' ?>"></div>
            <div class="form-group"><label for="bank_branch_code">Branch code</label><input class="form-control" id="bank_branch_code" name="bank_branch_code" inputmode="numeric" maxlength="6" value="<?= e($v('bank_branch_code')) ?>"></div>
            <div class="form-group"><label for="bank_account_type">Account type</label>
                <select class="form-control" id="bank_account_type" name="bank_account_type"><option value="">Choose...</option>
                    <?php foreach (\App\Services\ProfileService::ACCOUNT_TYPES as $k => $label): ?><option value="<?= e($k) ?>"<?= $sel('bank_account_type', $k) ?>><?= e($label) ?></option><?php endforeach; ?>
                </select></div>
<?php $PROOF = \App\Services\BankProofService::find(isset($profile['bank_proof_id']) ? (int) $profile['bank_proof_id'] : null); ?>
            <div class="form-group grid-span-full"><label for="bank_proof">Proof of bank account<?= !empty($PROOF) ? ' (only if you change the account)' : '' ?></label>
                <input class="form-control" type="file" id="bank_proof" name="bank_proof" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                <p class="form-hint"><?= e(\App\Services\BankProofService::HINT) ?><?php if (!empty($PROOF)): ?><br>On file: <a href="/bank-proofs/<?= (int) $PROOF['id'] ?>" target="_blank" rel="noopener"><?= e($PROOF['original_name']) ?></a>, uploaded <?= e(date_fmt($PROOF['created_at'])) ?>.<?php endif; ?></p></div>
        </div>
    </div>
    <button class="btn btn-primary" type="submit">Save profile</button>
</form>
