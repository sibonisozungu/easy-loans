<?php
$base = '/applicant/applications/' . (int) $app['id'];
$editable = $app['status'] === 'draft';
$canUpload = in_array($app['status'], ['draft', 'documents_pending', 'in_review', 'submitted'], true);
$openRequests = array_filter($requests, fn($q) => $q['status'] === 'open');
?>
<div class="page-head panel-head">
    <div>
        <h1><?= e($app['reference']) ?> <?= status_badge($app['status']) ?></h1>
        <p><?= e($app['product_name']) ?> &middot; <?= e(money($app['amount_requested'])) ?> over <?= (int) $app['term_months'] ?> months</p>
    </div>
    <a class="btn btn-outline btn-sm" href="/applicant">Back to dashboard</a>
</div>

<?= application_progress($app['status'], (int) $app['id']) ?>
<div class="cols">
<div>

<?php if ($app['status'] === 'documents_pending' && $openRequests): ?>
    <div class="panel">
        <h2>We need more from you</h2>
        <ul class="checklist-todo">
            <?php foreach ($openRequests as $q): ?>
                <li><span class="todo"><?= icon('alert', 'icon icon-sm') ?></span><span><strong><?= e(\App\Services\DocumentTypes::label($q['doc_type'])) ?></strong>: <?= e($q['message']) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <p class="muted">Upload the documents below. Your consultant continues as soon as everything has arrived.</p>
    </div>
<?php endif; ?>

<?php if ($offer && $app['status'] === 'offer_issued' && $offer['status'] === 'issued'): ?>
    <div class="panel" id="offer">
        <h2>Your loan offer</h2>
        <p>Review the offer below. It is valid until <strong><?= e(date_fmt($offer['expires_at'], true)) ?></strong>.</p>
        <table class="table"><tbody>
            <tr><th>Loan amount</th><td><?= e(money($offer['amount'])) ?></td></tr>
            <tr><th>Initiation fee (<?= $offer['initiation_fee_mode'] === 'separate' ? 'charged on top of the loan, spread over the instalments' : 'added to the balance' ?>)</th><td><?= e(money($offer['initiation_fee'])) ?></td></tr>
            <tr><th>Interest rate</th><td><?= e(rate_label($offer['interest_rate'], $offer['interest_period'])) ?></td></tr>
            <tr><th>Monthly service fee</th><td><?= e(money($offer['monthly_service_fee'])) ?></td></tr>
            <tr><th>Number of monthly instalments</th><td><?= (int) $offer['term_months'] ?></td></tr>
            <tr><th>Monthly instalment</th><td><strong><?= e(money($offer['installment'])) ?></strong></td></tr>
            <tr><th>Total you will repay</th><td><strong><?= e(money($offer['total_repayable'])) ?></strong></td></tr>
        </tbody></table>
        <form method="post" action="<?= e($base) ?>/offer/accept" class="sign-box">
            <?= csrf_field() ?>
            <p><strong>Accept and sign</strong></p>
            <label class="check"><input type="checkbox" name="agree" value="1" required><span>I have read the offer and the loan agreement terms, and I accept them.</span></label>
            <div class="form-group"><label for="full_name">Type your full name to sign</label>
                <input class="form-control" id="full_name" name="full_name" autocomplete="off" placeholder="<?= e($app['applicant_first'] . ' ' . $app['applicant_last']) ?>" required></div>
            <button class="btn btn-gold" type="submit">Accept offer</button>
        </form>
        <form method="post" action="<?= e($base) ?>/offer/decline" class="mt">
            <?= csrf_field() ?>
            <button class="btn btn-outline btn-sm" type="submit" data-confirm-title="Decline this offer?" data-confirm="You will not receive this loan. You can apply again later.">Decline this offer</button>
        </form>
    </div>
<?php elseif ($agreement): ?>
    <div class="panel">
        <h2>Agreement signed</h2>
        <p>You signed agreement <strong><?= e($agreement['reference']) ?></strong> on <?= e(date_fmt($agreement['accepted_at'], true)) ?>.
        <a href="<?= e($base) ?>/agreement">View the agreement</a><?php if (\App\Services\AgreementPdf::available()): ?> &middot; <a href="/agreements/<?= (int) $agreement['id'] ?>/pdf">Download PDF</a><br><small class="muted">The PDF is password protected. Open it with your 13-digit ID number.</small><?php endif; ?></p>
        <?php if ($app['status'] === 'awaiting_disbursement'): ?><p class="muted">We are arranging payment of your loan to your verified bank account.</p><?php endif; ?>
        <?php if ($loan): ?><p><a class="btn btn-primary btn-sm" href="/applicant/loans/<?= (int) $loan['id'] ?>">View my loan and repayments</a></p><?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($app['status'] === 'declined'): ?>
    <div class="panel"><h2>Decision</h2><p>We are sorry, we could not approve this application. You are welcome to contact us to discuss it.</p></div>
<?php elseif ($app['status'] === 'expired'): ?>
    <div class="panel"><h2>Offer expired</h2><p>The offer was not accepted in time. Please contact us if you still need finance.</p></div>
<?php endif; ?>

<div class="panel">
    <h2>Application details</h2>
    <?php if ($editable): ?>
        <form method="post" action="<?= e($base) ?>/update">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group"><label for="amount">Amount (R)</label><input class="form-control" id="amount" name="amount" value="<?= e($app['amount_requested']) ?>"></div>
                <div class="form-group"><label for="term_months">Term (months)</label><input class="form-control" id="term_months" name="term_months" value="<?= (int) $app['term_months'] ?>"></div>
            </div>
            <div class="form-group"><label for="purpose">Purpose</label><input class="form-control" id="purpose" name="purpose" value="<?= e($app['purpose']) ?>"></div>
            <button class="btn btn-outline btn-sm" type="submit">Save changes</button>
        </form>
        <?php if ($estimate): ?><p class="form-hint">Estimated monthly instalment: <strong><?= e(money($estimate['installment'])) ?></strong>. This is an estimate. The final amounts are in your loan offer if you are approved.</p><?php endif; ?>
    <?php else: ?>
        <dl class="kv">
            <dt>Loan</dt><dd><?= e($app['product_name']) ?></dd>
            <dt>Amount requested</dt><dd><?= e(money($app['amount_requested'])) ?></dd>
            <dt>Term</dt><dd><?= (int) $app['term_months'] ?> months</dd>
            <dt>Purpose</dt><dd><?= e($app['purpose'] ?: 'Not given') ?></dd>
            <dt>Submitted</dt><dd><?= e(date_fmt($app['submitted_at'], true)) ?></dd>
            <?php if ($app['consultant_first']): ?><dt>Your consultant</dt><dd><?= e($app['consultant_first'] . ' ' . $app['consultant_last']) ?></dd><?php endif; ?>
        </dl>
    <?php endif; ?>
</div>

<div class="panel" id="documents">
    <h2>Documents</h2>
    <p class="muted">Accepted files: PDF, JPG or PNG, up to 5 MB each.</p>
    <p><strong>Required:</strong>
        <?php foreach ($required as $t): $have = array_filter($docs, fn($d) => $d['doc_type'] === $t && $d['status'] !== 'rejected'); ?>
            <span class="badge <?= $have ? 'badge-success' : 'badge-warning' ?>"><?= e(\App\Services\DocumentTypes::label($t)) ?></span>
        <?php endforeach; ?>
    </p>
    <?php foreach ($docs as $d): ?>
        <div class="doc-row">
            <div class="doc-name"><a href="/documents/<?= (int) $d['id'] ?>" target="_blank" rel="noopener"><?= e($d['original_name']) ?></a><br><small class="muted"><?= e(\App\Services\DocumentTypes::label($d['doc_type'])) ?> &middot; <?= e(date_fmt($d['created_at'], true)) ?></small>
                <?php if ($d['status'] === 'rejected'): ?><br><small class="badge badge-danger">Rejected: <?= e($d['reject_reason']) ?></small><?php endif; ?></div>
            <?= status_badge($d['status']) ?>
            <?php if ($editable && (int) $d['uploaded_by'] === (int) $user['id']): ?>
                <form method="post" action="<?= e($base) ?>/documents/<?= (int) $d['id'] ?>/delete" class="inline-form"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Remove</button></form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if (!$docs): ?><p class="muted">No documents uploaded yet.</p><?php endif; ?>

    <?php if ($canUpload): ?>
        <form method="post" action="<?= e($base) ?>/documents" enctype="multipart/form-data" class="sign-box">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group"><label for="doc_type">Document type</label>
                    <select class="form-control" id="doc_type" name="doc_type">
                        <?php foreach ($docTypes as $t): ?><option value="<?= e($t) ?>"><?= e(\App\Services\DocumentTypes::label($t)) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="form-group"><label for="document">File</label><input class="form-control" id="document" name="document" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></div>
            </div>
            <button class="btn btn-primary btn-sm" type="submit">Upload</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($app['status'] !== 'draft'): ?>
<div class="panel" id="messages">
    <h2>Messages with your consultant</h2>
    <div class="thread">
        <?php foreach ($messages as $m): ?>
            <div class="msg<?= (int) $m['sender_id'] === (int) $user['id'] ? ' mine' : '' ?>"><small><?= e($m['first_name'] . ' ' . $m['last_name']) ?> &middot; <?= e(date_fmt($m['created_at'], true)) ?></small><?= nl2br(e($m['body'])) ?></div>
        <?php endforeach; ?>
        <?php if (!$messages): ?><p class="muted">No messages yet.</p><?php endif; ?>
    </div>
    <form method="post" action="<?= e($base) ?>/messages">
        <?= csrf_field() ?>
        <div class="form-group"><label for="body">New message</label><textarea class="form-control" id="body" name="body" maxlength="2000"></textarea></div>
        <button class="btn btn-primary btn-sm" type="submit">Send</button>
    </form>
</div>
<?php endif; ?>

</div>
<aside>
    <?php if ($editable): ?>
    <div class="panel">
        <h2>Ready to submit?</h2>
        <?php if ($problems): ?>
            <ul class="checklist-todo"><?php foreach ($problems as $p): ?><li><span class="todo"><?= icon('alert', 'icon icon-sm') ?></span><span><?= e($p) ?></span></li><?php endforeach; ?></ul>
            <p class="muted">Finish these, then submit.</p>
        <?php else: ?>
            <p><span class="ok"><?= icon('check', 'icon icon-sm') ?></span> Everything needed is in place.</p>
        <?php endif; ?>
        <form method="post" action="<?= e($base) ?>/submit"><?= csrf_field() ?><button class="btn btn-gold btn-block" type="submit"<?= $problems ? ' disabled' : '' ?>>Submit application</button></form>
    </div>
    <?php endif; ?>
    <?php if ($history): ?>
    <div class="panel">
        <h2>History</h2>
        <ul class="timeline">
            <?php foreach ($history as $h): ?>
                <li><strong><?= e(status_label($h['to_status'])) ?></strong><small><?= e(date_fmt($h['created_at'], true)) ?><?= $h['role'] && $h['role'] !== 'applicant' ? ' &middot; ' . e(ucfirst($h['role'])) : '' ?></small></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
    <?php if (in_array($app['status'], ['draft', 'submitted', 'in_review', 'documents_pending', 'offer_issued'], true)): ?>
        <form method="post" action="<?= e($base) ?>/withdraw"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit" data-confirm-title="Withdraw your application?" data-confirm="Your application will be closed. You can apply again later.">Withdraw application</button></form>
    <?php endif; ?>
</aside>
</div>
