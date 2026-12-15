<?php
$labels = ['description' => 'Description', 'min_amount' => 'Minimum amount', 'max_amount' => 'Maximum amount', 'min_term_months' => 'Minimum term (months)', 'max_term_months' => 'Maximum term (months)', 'interest_rate' => 'Interest rate (%)', 'interest_period' => 'Interest charged', 'initiation_fee' => 'Initiation fee', 'initiation_fee_mode' => 'Initiation fee is', 'monthly_service_fee' => 'Monthly service fee', 'is_active' => 'Open for applications', 'role' => 'Role', 'approval_limit' => 'Approval limit'];
$show = function ($k, $v) {
    if ($v === null || $v === '') { return 'none'; }
    if ($k === 'is_active') { return (int) $v === 1 ? 'Yes' : 'No'; }
    if ($k === 'interest_period') { return $v === 'month' ? 'per month' : 'per year'; }
    if ($k === 'initiation_fee_mode') { return $v === 'separate' ? 'charged on top, no interest' : 'added to the loan, earns interest'; }
    return in_array($k, ['min_amount', 'max_amount', 'initiation_fee', 'monthly_service_fee', 'approval_limit'], true) ? money($v) : (string) $v;
};
?>
<div class="page-head"><h1>Requests</h1>
    <p>Consultants and finance officers cannot change settings themselves. They ask here, and an administrator approves or rejects. Your own changes on the Loan products and Users pages apply immediately.</p></div>
<?php if (!$rows): ?><div class="panel"><p class="muted">No requests yet.</p></div><?php endif; ?>
<?php foreach ($rows as $c): ?>
<div class="panel">
    <div class="panel-head"><h2><?= e($c['summary']) ?></h2>
        <?= $c['status'] === 'pending' ? '<span class="badge badge-warning">Waiting</span>' : ($c['status'] === 'approved' ? '<span class="badge badge-success">Approved</span>' : '<span class="badge badge-danger">' . e(ucfirst($c['status'])) . '</span>') ?></div>
    <p class="muted">Requested by <?= e($c['p_first'] . ' ' . $c['p_last']) ?> (<?= e($c['p_role']) ?>) on <?= e(date_fmt($c['created_at'], true)) ?><?= $c['d_first'] ? '. ' . e(ucfirst($c['status'])) . ' by ' . e($c['d_first'] . ' ' . $c['d_last']) . ' on ' . e(date_fmt($c['decided_at'], true)) : '' ?><?= $c['decision_note'] ? ' (' . e($c['decision_note']) . ')' : '' ?></p>
    <?php if ($c['reason']): ?><p><strong>Reason:</strong> <?= nl2br(e($c['reason'])) ?></p><?php endif; ?>
    <?php if ($c['kind'] !== 'other'): ?>
    <table class="table"><thead><tr><th>Setting</th><th>Now</th><th>Requested</th></tr></thead><tbody>
        <?php foreach ($c['values'] as $k => $v): $now = $c['current'][$k] ?? null; if ((string) $now === (string) $v && $c['status'] === 'pending') { continue; } ?>
            <tr><td><?= e($labels[$k] ?? $k) ?></td><td><?= e($show($k, $now)) ?></td><td><strong><?= e($show($k, $v)) ?></strong></td></tr>
        <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
    <?php if ($c['status'] === 'pending'): ?>
        <form method="post" action="/admin/changes/<?= (int) $c['id'] ?>" class="actions mt"><?= csrf_field() ?>
            <input class="form-control form-inline" name="note" placeholder="Note (required to reject)" maxlength="255" aria-label="Note">
            <button class="btn btn-gold btn-sm" type="submit" name="decision" value="approve"><?= $c['kind'] === 'other' ? 'Mark as done' : 'Approve and apply' ?></button>
            <button class="btn btn-outline btn-sm" type="submit" name="decision" value="reject">Reject</button></form>
    <?php endif; ?>
</div>
<?php endforeach; ?>
