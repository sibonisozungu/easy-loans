<?php $isConsultant = $user['role'] === 'consultant'; ?>
<div class="page-head"><h1>Requests</h1>
    <p>You cannot change loan products or approval limits yourself. Send a request here and an administrator will approve or reject it. Nothing changes until they approve.</p></div>

<div class="panel">
    <h2>Ask for something else</h2>
    <form method="post" action="/staff/requests/other"><?= csrf_field() ?>
        <div class="form-group"><label for="request">What do you need changed, and why?</label><textarea class="form-control" id="request" name="request" maxlength="500" required></textarea></div>
        <button class="btn btn-primary btn-sm" type="submit">Send request</button>
    </form>
</div>

<?php if ($isConsultant): ?>
<div class="panel">
    <h2>Approval limit</h2>
    <p class="muted">Your current limit: <?= $user['approval_limit'] !== null ? e(money($user['approval_limit'])) : 'none' ?>. Approvers cannot approve cases they assessed or recommended.</p>
    <form method="post" action="/staff/requests/limit"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group"><label for="approval_limit">Limit you are asking for (R)</label><input class="form-control" id="approval_limit" name="approval_limit" inputmode="decimal"></div>
            <div class="form-group"><label for="lreason">Why</label><input class="form-control" id="lreason" name="reason" maxlength="500" required></div>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Request this limit</button>
    </form>
</div>
<?php endif; ?>

<div class="panel">
    <h2>Loan product changes</h2>
    <p class="muted">Change the values you think should be different, say why, and send it. The current values are filled in.</p>
</div>
<?php foreach ($products as $p): ?>
<form method="post" action="/staff/requests/product/<?= (int) $p['id'] ?>" class="panel">
    <?= csrf_field() ?>
    <div class="panel-head"><h2><?= e($p['name']) ?></h2><?= \App\Services\ApplicationService::productAvailable($p) ? '<span class="badge badge-success">Open for applications</span>' : '<span class="badge badge-warning">Not open</span>' ?></div>
    <?php $idp = 'r' . (int) $p['id']; include BASE_PATH . '/resources/views/partials/product_fields.php'; ?>
    <div class="form-group"><label for="rr<?= (int) $p['id'] ?>">Reason for the change</label><input class="form-control" id="rr<?= (int) $p['id'] ?>" name="reason" maxlength="500" required></div>
    <button class="btn btn-primary btn-sm" type="submit">Request change to <?= e($p['name']) ?></button>
</form>
<?php endforeach; ?>

<div class="panel">
    <h2>My requests</h2>
    <?php if (!$mine): ?><p class="muted">You have not sent any requests.</p><?php endif; ?>
    <?php foreach ($mine as $c): ?>
        <div class="doc-row">
            <div class="doc-name"><strong><?= e($c['summary']) ?></strong><br><small class="muted"><?= e(date_fmt($c['created_at'], true)) ?><?= $c['d_first'] ? ' &middot; ' . e(ucfirst($c['status'])) . ' by ' . e($c['d_first'] . ' ' . $c['d_last']) : '' ?><?= $c['decision_note'] ? ' &middot; ' . e($c['decision_note']) : '' ?></small></div>
            <?= $c['status'] === 'pending' ? '<span class="badge badge-warning">Waiting</span>' : ($c['status'] === 'approved' ? '<span class="badge badge-success">Approved</span>' : '<span class="badge badge-danger">' . e(ucfirst($c['status'])) . '</span>') ?>
        </div>
    <?php endforeach; ?>
</div>
