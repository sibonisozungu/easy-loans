<?php
use App\Services\DocumentTypes;
$act = '/staff/applications/' . (int) $app['id'];
$custom = $user['role'] === 'admin' ? 'admin' : 'consultant';
$pending = array_filter($requests, fn($q) => $q['status'] === 'open');
$name = trim($app['applicant_first'] . ' ' . $app['applicant_last']);
?>
<div class="page-head panel-head">
    <div>
        <h1><?= e($app['reference']) ?> <?= status_badge($app['status']) ?><?= (int) $app['escalated'] === 1 ? ' <span class="badge badge-danger">Escalated</span>' : '' ?></h1>
        <p><?= e($name) ?> &middot; <?= e($app['product_name']) ?> &middot; <?= e(money($app['amount_requested'])) ?> over <?= (int) $app['term_months'] ?> months</p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= $user['role'] === 'admin' ? '/admin/applications' : '/consultant' ?>">Back</a>
</div>

<div class="cols">
<div>

<?php if ($canDecide): ?>
<div class="panel" id="decision">
    <h2>Decision</h2>
    <?php if ($recommendation): ?>
        <p><strong>Recommendation by <?= e($recommendation['first_name'] . ' ' . $recommendation['last_name']) ?>:</strong> <?= e(ucfirst($recommendation['recommendation'])) ?>
        <?php if ($recommendation['recommended_amount']): ?> (<?= e(money($recommendation['recommended_amount'])) ?> over <?= (int) $recommendation['recommended_term'] ?> months)<?php endif; ?>
        <br><span class="muted"><?= e($recommendation['reason']) ?></span></p>
    <?php endif; ?>
    <p class="muted">Your approval limit is <?= e(money($user['approval_limit'])) ?>.</p>
    <div class="cols-2">
        <form method="post" action="<?= e($act) ?>/approve">
            <?= csrf_field() ?>
            <h3>Approve</h3>
            <div class="form-group"><label for="ap_amount">Approved amount (R)</label><input class="form-control" id="ap_amount" name="amount" value="<?= e($recommendation['recommended_amount'] ?? $app['amount_requested']) ?>"></div>
            <div class="form-group"><label for="ap_term">Term (months)</label><input class="form-control" id="ap_term" name="term_months" value="<?= (int) ($recommendation['recommended_term'] ?? $app['term_months']) ?>"></div>
            <div class="form-group"><label for="ap_reason">Note (optional)</label><input class="form-control" id="ap_reason" name="reason" maxlength="500"></div>
            <button class="btn btn-gold" type="submit" data-confirm-title="Approve this application?" data-confirm="This issues a loan offer to the applicant. It cannot be undone.">Approve and issue offer</button>
        </form>
        <div>
            <form method="post" action="<?= e($act) ?>/decline">
                <?= csrf_field() ?>
                <h3>Decline</h3>
                <div class="form-group"><label for="dc_reason">Reason (kept internally)</label><input class="form-control" id="dc_reason" name="reason" maxlength="500"></div>
                <button class="btn btn-outline" type="submit" data-confirm-title="Decline this application?" data-confirm="The applicant will be told the application was declined.">Decline application</button>
            </form>
            <form method="post" action="<?= e($act) ?>/return" class="mt">
                <?= csrf_field() ?>
                <h3>Return for more work</h3>
                <div class="form-group"><label for="rt_reason">What should the consultant look at?</label><input class="form-control" id="rt_reason" name="reason" maxlength="500"></div>
                <button class="btn btn-outline" type="submit">Return to consultant</button>
            </form>
        </div>
    </div>
</div>
<?php elseif ($app['status'] === 'pending_approval'): ?>
    <div class="alert alert-info">This application is waiting for an approver. <?= (int) $app['escalated'] === 1 ? 'It was escalated, so an administrator must decide it.' : '' ?></div>
<?php endif; ?>

<div class="panel">
    <h2>Applicant</h2>
    <dl class="kv">
        <dt>Name</dt><dd><?= e($name) ?></dd>
        <dt>Email</dt><dd><?= e($app['applicant_email']) ?></dd>
        <dt>Phone</dt><dd><?= e($profile['phone'] ?? '') ?></dd>
        <dt>ID number</dt><dd><?= !empty($profile['id_number_last4']) ? 'ending ' . e($profile['id_number_last4']) : 'Not provided' ?></dd>
        <dt>Date of birth</dt><dd><?= e(date_fmt($profile['date_of_birth'] ?? null)) ?></dd>
        <dt>Address</dt><dd><?= e(implode(', ', array_filter([$profile['address_line1'] ?? '', $profile['address_line2'] ?? '', $profile['city'] ?? '', $profile['province'] ?? '', $profile['postal_code'] ?? '']))) ?></dd>
        <dt>Employment</dt><dd><?= e(\App\Services\ProfileService::EMPLOYMENT[$profile['employment_status'] ?? ''] ?? '') ?><?= !empty($profile['employer_name']) ? ' at ' . e($profile['employer_name']) : '' ?></dd>
        <dt>Stated gross income</dt><dd><?= isset($profile['gross_monthly_income']) ? e(money($profile['gross_monthly_income'])) : '' ?></dd>
        <dt>Purpose</dt><dd><?= e($app['purpose'] ?: 'Not given') ?></dd>
    </dl>
    <?php if ($business): ?>
        <h3>Business</h3>
        <dl class="kv">
            <dt>Name</dt><dd><?= e($business['name']) ?></dd><dt>Registration</dt><dd><?= e($business['registration_number']) ?></dd>
            <dt>Industry</dt><dd><?= e($business['industry']) ?></dd><dt>Trading since</dt><dd><?= e(date_fmt($business['trading_since'])) ?></dd>
            <dt>Monthly turnover</dt><dd><?= e(money($business['monthly_turnover'])) ?></dd>
        </dl>
    <?php endif; ?>
</div>

<div class="panel" id="documents">
    <h2>Documents and verification</h2>
    <p><strong>Required:</strong>
        <?php foreach ($required as $t): $ver = array_filter($docs, fn($d) => $d['doc_type'] === $t && $d['status'] === 'verified'); $any = array_filter($docs, fn($d) => $d['doc_type'] === $t && $d['status'] !== 'rejected'); ?>
            <span class="badge <?= $ver ? 'badge-success' : ($any ? 'badge-warning' : 'badge-danger') ?>"><?= e(DocumentTypes::label($t)) ?>: <?= $ver ? 'verified' : ($any ? 'to verify' : 'missing') ?></span>
        <?php endforeach; ?>
    </p>
    <?php foreach ($docs as $d): ?>
        <div class="doc-row">
            <div class="doc-name"><a href="/documents/<?= (int) $d['id'] ?>" target="_blank" rel="noopener"><?= e($d['original_name']) ?></a><br>
                <small class="muted"><?= e(DocumentTypes::label($d['doc_type'])) ?> &middot; <?= round($d['size_bytes'] / 1024) ?> KB &middot; <?= e(date_fmt($d['created_at'], true)) ?></small>
                <?php if ($d['reject_reason']): ?><br><small class="badge badge-danger"><?= e($d['reject_reason']) ?></small><?php endif; ?></div>
            <?= status_badge($d['status']) ?>
            <?php if ($isHandler && $d['doc_type'] !== 'proof_of_payment' && in_array($app['status'], ['in_review', 'documents_pending'], true) && $d['status'] === 'pending'): ?>
                <form method="post" action="<?= e($act) ?>/documents/<?= (int) $d['id'] ?>/verify" class="inline-form"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit">Verify</button></form>
                <form method="post" action="<?= e($act) ?>/documents/<?= (int) $d['id'] ?>/reject" class="inline-form"><?= csrf_field() ?>
                    <input class="form-control form-inline" name="reason" placeholder="Reason for rejecting" maxlength="255" aria-label="Reason for rejecting"><button class="btn btn-outline btn-sm" type="submit">Reject</button></form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if (!$docs): ?><p class="muted">No documents uploaded.</p><?php endif; ?>

    <?php if ($pending): ?>
        <h3>Outstanding requests</h3>
        <ul class="checklist-todo"><?php foreach ($pending as $q): ?><li><span class="todo"><?= icon('alert', 'icon icon-sm') ?></span><span><?= e(DocumentTypes::label($q['doc_type'])) ?>: <?= e($q['message']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <?php if ($isHandler && in_array($app['status'], ['in_review', 'documents_pending'], true)): ?>
        <form method="post" action="<?= e($act) ?>/request-documents" class="sign-box">
            <?= csrf_field() ?>
            <strong>Request an additional document</strong>
            <div class="form-grid mt">
                <div class="form-group"><label for="rq_type">Document</label><select class="form-control" id="rq_type" name="doc_type"><?php foreach ($docTypes as $t): ?><option value="<?= e($t) ?>"><?= e(DocumentTypes::label($t)) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="rq_msg">Message (optional)</label><input class="form-control" id="rq_msg" name="message" maxlength="500"></div>
            </div>
            <button class="btn btn-outline btn-sm" type="submit">Send request</button>
        </form>
    <?php endif; ?>
</div>

<div class="panel" id="assessment">
    <h2>Income, expenses and affordability</h2>
    <?php if ($assessment): ?>
        <div class="alert alert-<?= $assessment['affordable'] ? 'success' : 'warning' ?> alert-inline">
            <?= $assessment['affordable'] ? 'Affordable' : 'Not affordable' ?>: instalment <?= e(money($assessment['proposed_installment'])) ?> against disposable income <?= e(money($assessment['disposable_income'])) ?>
            (limit <?= e(number_format((float) $assessment['max_ratio'] * 100)) ?>% of disposable income = <?= e(money(max(0, (float) $assessment['disposable_income'] * (float) $assessment['max_ratio']))) ?>).
            By <?= e($assessment['first_name'] . ' ' . $assessment['last_name']) ?>, <?= e(date_fmt($assessment['created_at'], true)) ?>.
        </div>
        <dl class="kv">
            <dt>Gross / net income</dt><dd><?= e(money($assessment['gross_income'])) ?> / <?= e(money($assessment['net_income'])) ?></dd>
            <dt>Rent or bond</dt><dd><?= e(money($assessment['exp_rent'])) ?></dd><dt>Transport</dt><dd><?= e(money($assessment['exp_transport'])) ?></dd>
            <dt>Food</dt><dd><?= e(money($assessment['exp_food'])) ?></dd><dt>Existing debt repayments</dt><dd><?= e(money($assessment['exp_debt'])) ?></dd>
            <dt>Other expenses</dt><dd><?= e(money($assessment['exp_other'])) ?></dd>
            <?php if ($assessment['notes']): ?><dt>Notes</dt><dd><?= e($assessment['notes']) ?></dd><?php endif; ?>
        </dl>
    <?php else: ?><p class="muted">No assessment yet.</p><?php endif; ?>
    <?php if ($isHandler && $app['status'] === 'in_review'): ?>
        <?php if ($quote): ?><p class="form-hint">Instalment at the requested amount and term: <strong><?= e(money($quote['installment'])) ?></strong>. The affordability limit is <?= e(number_format($maxRatio * 100)) ?>% of disposable income (a placeholder until the company lending policy is supplied).</p><?php endif; ?>
        <form method="post" action="<?= e($act) ?>/assessment" class="sign-box">
            <?= csrf_field() ?>
            <strong><?= $assessment ? 'Redo the assessment' : 'Complete the assessment' ?></strong>
            <div class="form-grid mt">
                <?php foreach (['gross_income' => 'Gross monthly income', 'net_income' => 'Net monthly income', 'exp_rent' => 'Rent or bond', 'exp_transport' => 'Transport', 'exp_food' => 'Food and groceries', 'exp_debt' => 'Existing debt repayments', 'exp_other' => 'Other expenses'] as $k => $label): ?>
                    <div class="form-group"><label for="as_<?= e($k) ?>"><?= e($label) ?> (R)</label><input class="form-control" id="as_<?= e($k) ?>" name="<?= e($k) ?>" inputmode="decimal" value="<?= e($assessment[$k] ?? ($k === 'gross_income' ? ($profile['gross_monthly_income'] ?? '') : '')) ?>" required></div>
                <?php endforeach; ?>
            </div>
            <div class="form-group"><label for="as_notes">Notes</label><input class="form-control" id="as_notes" name="notes" maxlength="1000"></div>
            <button class="btn btn-primary btn-sm" type="submit">Save assessment</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($isHandler && $app['status'] === 'in_review'): ?>
<div class="panel" id="recommend">
    <h2>Recommendation</h2>
    <form method="post" action="<?= e($act) ?>/recommend">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group"><label for="rc_rec">Recommendation</label><select class="form-control" id="rc_rec" name="recommendation"><option value="approve">Approve</option><option value="decline">Decline</option><option value="refer">Escalate to an administrator</option></select></div>
            <div class="form-group"><label for="rc_amount">Amount if approving (R)</label><input class="form-control" id="rc_amount" name="amount" value="<?= e($app['amount_requested']) ?>"></div>
            <div class="form-group"><label for="rc_term">Term if approving (months)</label><input class="form-control" id="rc_term" name="term_months" value="<?= (int) $app['term_months'] ?>"></div>
        </div>
        <div class="form-group"><label for="rc_reason">Reason</label><input class="form-control" id="rc_reason" name="reason" maxlength="1000" required></div>
        <button class="btn btn-gold" type="submit">Submit for decision</button>
        <p class="form-hint">Approval needs every required document verified and a completed assessment. Someone other than you must approve it.</p>
    </form>
</div>
<?php endif; ?>

<?php if ($offer): ?>
<div class="panel"><h2>Offer</h2>
    <dl class="kv"><dt>Status</dt><dd><?= status_badge($offer['status'] === 'issued' ? 'offer_issued' : $offer['status']) ?></dd><dt>Amount and term</dt><dd><?= e(money($offer['amount'])) ?> over <?= (int) $offer['term_months'] ?> months</dd>
    <dt>Instalment</dt><dd><?= e(money($offer['installment'])) ?></dd><dt>Valid until</dt><dd><?= e(date_fmt($offer['expires_at'], true)) ?></dd></dl></div>
<?php endif; ?>

<div class="panel" id="messages">
    <h2>Messages with the applicant</h2>
    <div class="thread">
        <?php foreach ($messages as $m): ?>
            <div class="msg<?= $m['role'] !== 'applicant' ? ' mine' : '' ?>"><small><?= e($m['first_name'] . ' ' . $m['last_name']) ?> &middot; <?= e(date_fmt($m['created_at'], true)) ?></small><?= nl2br(e($m['body'])) ?></div>
        <?php endforeach; ?>
        <?php if (!$messages): ?><p class="muted">No messages yet.</p><?php endif; ?>
    </div>
    <?php if ($isHandler): ?>
    <form method="post" action="<?= e($act) ?>/messages"><?= csrf_field() ?>
        <div class="form-group"><label for="m_body">Message to the applicant</label><textarea class="form-control" id="m_body" name="body" maxlength="2000"></textarea></div>
        <button class="btn btn-primary btn-sm" type="submit">Send</button></form>
    <?php endif; ?>
</div>

<div class="panel" id="notes">
    <h2>Internal notes <small class="muted">(the applicant cannot see these)</small></h2>
    <?php foreach ($notes as $n): ?><div class="doc-row"><div class="doc-name"><?= nl2br(e($n['body'])) ?><br><small class="muted"><?= e($n['first_name'] . ' ' . $n['last_name']) ?> &middot; <?= e(date_fmt($n['created_at'], true)) ?></small></div></div><?php endforeach; ?>
    <form method="post" action="<?= e($act) ?>/notes" class="mt"><?= csrf_field() ?>
        <div class="form-group"><label for="n_body">Add a note</label><textarea class="form-control" id="n_body" name="body" maxlength="2000"></textarea></div>
        <button class="btn btn-outline btn-sm" type="submit">Add note</button></form>
</div>

</div>
<aside>
    <?php if ($canAllocate): ?>
    <div class="panel">
        <h2>Allocation</h2>
        <p class="muted">Currently: <?= $app['consultant_first'] ? e($app['consultant_first'] . ' ' . $app['consultant_last']) : 'not allocated' ?></p>
        <form method="post" action="/admin/applications/<?= (int) $app['id'] ?>/allocate"><?= csrf_field() ?>
            <div class="form-group"><label for="consultant_id">Consultant</label>
                <select class="form-control" id="consultant_id" name="consultant_id"><?php foreach ($consultants as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $app['consultant_id'] ? ' selected' : '' ?>><?= e($c['first_name'] . ' ' . $c['last_name']) ?></option><?php endforeach; ?></select></div>
            <button class="btn btn-primary btn-sm" type="submit"><?= $app['consultant_id'] ? 'Reallocate' : 'Allocate' ?></button>
        </form>
    </div>
    <?php elseif ($app['consultant_first']): ?>
    <div class="panel"><h2>Consultant</h2><p><?= e($app['consultant_first'] . ' ' . $app['consultant_last']) ?></p></div>
    <?php endif; ?>
    <div class="panel">
        <h2>History</h2>
        <ul class="timeline">
            <?php foreach ($history as $h): ?>
                <li><strong><?= e(status_label($h['to_status'])) ?></strong><small><?= e(date_fmt($h['created_at'], true)) ?> &middot; <?= $h['first_name'] ? e($h['first_name'] . ' ' . $h['last_name']) : 'System' ?></small><?php if ($h['note']): ?><small><?= e($h['note']) ?></small><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>
</div>
