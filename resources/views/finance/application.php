<?php
$base = '/finance/applications/' . (int) $app['id'];
$status = $disb['status'] ?? null;
$iAmMaker = $disb && (int) $disb['maker_id'] === (int) $user['id'];
?>
<div class="page-head panel-head">
    <div><h1><?= e($app['reference']) ?> <?= status_badge($app['status']) ?></h1>
    <p><?= e($app['applicant_first'] . ' ' . $app['applicant_last']) ?> &middot; <?= e($app['product_name']) ?></p></div>
    <a class="btn btn-outline btn-sm" href="/finance">Back</a>
</div>
<div class="cols">
<div>
<div class="panel">
    <h2>Payment to make</h2>
    <dl class="kv">
        <dt>Amount to pay</dt><dd><strong><?= e(money($offer['amount'])) ?></strong></dd>
        <dt>Agreed term</dt><dd><?= (int) $offer['term_months'] ?> months at <?= e(money($offer['installment'])) ?> a month</dd>
        <dt>Bank on file</dt><dd><?= e(($bankSummary['bank_name'] ?? '') . ' � ' . ($bankSummary['bank_account_holder'] ?? '') . ' � account ending ' . ($bankSummary['bank_account_last4'] ?? '')) ?></dd>
                <dt>Proof of bank account</dt><dd><?php $bp = \App\Services\BankProofService::find(isset($bankSummary['bank_proof_id']) ? (int) $bankSummary['bank_proof_id'] : null); ?><?php if ($bp): ?><a href="/bank-proofs/<?= (int) $bp['id'] ?>" target="_blank" rel="noopener"><?= e($bp['original_name']) ?></a> <span class="muted">(uploaded <?= e(date_fmt($bp['created_at'])) ?><?= $bp['account_last4'] ? ', account ending ' . e($bp['account_last4']) : '' ?>)</span><?php else: ?><span class="badge badge-danger">Not uploaded</span><?php endif; ?></dd>
    </dl>
</div>

<?php if ($app['status'] === 'awaiting_disbursement'): ?>
<div class="panel">
    <h2>Step 1: verify the beneficiary banking details</h2>
    <?php if (!$disb || $status === 'rejected'): ?>
        <?php if ($status === 'rejected'): ?><div class="alert alert-danger alert-inline">The last payment record was rejected: <?= e($disb['check_note']) ?>. Verify the banking details again and re-record the transfer.</div><?php endif; ?>
        <p class="muted">Confirm the account belongs to the borrower (or the business, for business loans) before paying. The full details are shown to you once you verify.</p>
        <form method="post" action="<?= e($base) ?>/verify-banking"><?= csrf_field() ?><button class="btn btn-primary" type="submit">I have checked the banking details</button></form>
    <?php else: ?>
        <p><span class="badge badge-success">Verified</span> by banking verification on <?= e(date_fmt($disb['banking_verified_at'], true)) ?></p>
        <?php if ($beneficiary): ?>
            <dl class="kv"><dt>Bank</dt><dd><?= e($beneficiary['bank_name']) ?></dd><dt>Account holder</dt><dd><?= e($beneficiary['holder']) ?></dd><dt>Account number</dt><dd><?= e($beneficiary['account_number']) ?></dd><dt>Branch code</dt><dd><?= e($beneficiary['branch_code']) ?></dd><dt>Account type</dt><dd><?= e($beneficiary['account_type']) ?></dd></dl>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if ($status === 'banking_verified'): ?>
<div class="panel">
    <h2>Step 2: record the bank transfer (maker)</h2>
    <form method="post" action="<?= e($base) ?>/disburse" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group"><label for="paid_date">Date sent</label><input class="form-control" id="paid_date" name="paid_date" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="form-group"><label for="bank_reference">Bank reference</label><input class="form-control" id="bank_reference" name="bank_reference" required></div>
            <div class="form-group"><label for="proof">Proof of payment (PDF, JPG, PNG)</label><input class="form-control" id="proof" name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png" required></div>
        </div>
        <button class="btn btn-gold" type="submit" data-confirm-title="Record this payout?" data-confirm="Confirm that you have transferred the money. A second finance officer must then verify it." >Record transfer of <?= e(money($offer['amount'])) ?></button>
    </form>
</div>
<?php elseif ($status === 'pending_verification'): ?>
<div class="panel">
    <h2>Step 3: verify the payment (checker)</h2>
    <dl class="kv"><dt>Amount</dt><dd><?= e(money($disb['amount'])) ?></dd><dt>Date sent</dt><dd><?= e(date_fmt($disb['paid_date'])) ?></dd><dt>Bank reference</dt><dd><?= e($disb['bank_reference']) ?></dd>
        <dt>Recorded by</dt><dd><?= e($history[0]['m_first'] . ' ' . $history[0]['m_last']) ?></dd>
        <?php if ($proof): ?><dt>Proof of payment</dt><dd><a href="/documents/<?= (int) $proof['id'] ?>" target="_blank" rel="noopener"><?= e($proof['original_name']) ?></a></dd><?php endif; ?></dl>
    <?php if ($iAmMaker): ?>
        <div class="alert alert-info alert-inline">You recorded this payment. A different finance officer must verify it before the loan goes live.</div>
    <?php else: ?>
        <form method="post" action="<?= e($base) ?>/check"><?= csrf_field() ?>
            <div class="form-group"><label for="note">Note (required if rejecting)</label><input class="form-control" id="note" name="note" maxlength="500"></div>
            <div class="actions"><button class="btn btn-gold" type="submit" name="decision" value="verify" data-confirm-title="Verify and activate?" data-confirm="This confirms the payment and starts the loan repayments.">Verify payment and activate loan</button>
            <button class="btn btn-outline" type="submit" name="decision" value="reject" data-confirm-title="Reject this payment?" data-confirm="The payout goes back to the first finance officer.">Reject</button></div></form>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if ($loan): ?><div class="panel"><h2>Loan</h2><p>This payment created loan <a href="/finance/loans/<?= (int) $loan['id'] ?>"><?= e($loan['loan_number']) ?></a>.</p></div><?php endif; ?>
</div>
<aside>
    <div class="panel"><h2>Payment history</h2>
        <?php if (!$history): ?><p class="muted">Nothing recorded yet.</p><?php endif; ?>
        <ul class="timeline"><?php foreach ($history as $h): ?>
            <li><strong><?= e(status_label($h['status'])) ?></strong><small><?= e(date_fmt($h['created_at'], true)) ?><?= $h['m_first'] ? ' &middot; maker ' . e($h['m_first'] . ' ' . $h['m_last']) : '' ?><?= $h['c_first'] ? ' &middot; checker ' . e($h['c_first'] . ' ' . $h['c_last']) : '' ?></small></li>
        <?php endforeach; ?></ul></div>
</aside>
</div>
