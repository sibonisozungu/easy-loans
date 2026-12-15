<?php
$counts = ['all' => count($queue), 'mine' => 0, 'applicant' => 0, 'approver' => 0];
foreach ($queue as $q) { $counts[$q['bucket']]++; }
$chips = ['mine' => 'Needs my action', 'applicant' => 'Waiting for applicant', 'approver' => 'With approver', 'all' => 'All'];
?>
<div class="page-head"><h1 id="dashboard-role">Consultant dashboard</h1><p>Welcome, <?= e($user['first_name']) ?>. Your allocated applications, with what each one needs next.</p></div>
<div class="stat-cards stat-cards--3">
    <div class="stat-card"><div class="stat-label-d">Needs my action</div><div class="stat-num"><?= (int) $counts['mine'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Waiting for applicant</div><div class="stat-num"><?= (int) $counts['applicant'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">With approver</div><div class="stat-num"><?= (int) $counts['approver'] ?></div></div>
</div>
<div class="panel" data-queue>
    <div class="panel-head">
        <h2>My queue</h2>
        <?php if ($queue): ?><input class="form-control form-inline queue-search" type="search" placeholder="Search reference or name" aria-label="Search the queue" data-queue-search><?php endif; ?>
    </div>
    <?php if (!$queue): ?>
        <div class="empty-state"><span class="card-icon"><?= icon('clipboard', 'icon icon-lg') ?></span><h2>Nothing allocated to you</h2><p>New applications are shared out by workload and appear here.</p></div>
    <?php else: ?>
    <div class="qchips" role="group" aria-label="Filter the queue">
        <?php foreach ($chips as $key => $label): ?>
            <button type="button" class="qchip<?= $key === ($counts['mine'] ? 'mine' : 'all') ? ' active' : '' ?>" data-chip="<?= e($key) ?>" aria-pressed="<?= $key === ($counts['mine'] ? 'mine' : 'all') ? 'true' : 'false' ?>"><?= e($label) ?> <span class="qchip-count"><?= (int) $counts[$key] ?></span></button>
        <?php endforeach; ?>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Reference</th><th>Applicant</th><th>Loan</th><th class="num">Amount</th><th>Next step</th><th>Waiting</th></tr></thead>
        <tbody><?php foreach ($queue as $q):
            $days = $q['submitted_at'] ? (int) floor((time() - strtotime($q['submitted_at'])) / 86400) : 0;
            $ageTone = $days >= 5 ? 'badge-danger' : ($days >= 3 ? 'badge-warning' : 'badge-muted'); ?>
            <tr data-bucket="<?= e($q['bucket']) ?>" data-search="<?= e(mb_strtolower($q['reference'] . ' ' . $q['first_name'] . ' ' . $q['last_name'])) ?>">
                <td><a href="/consultant/applications/<?= (int) $q['id'] ?>"><?= e($q['reference']) ?></a></td>
                <td><?= e($q['first_name'] . ' ' . $q['last_name']) ?></td>
                <td><?= e($q['product_name']) ?></td>
                <td class="num"><?= e(money($q['amount_requested'])) ?></td>
                <td><?php if ($q['bucket'] === 'mine'): ?><a class="next-action" href="/consultant/applications/<?= (int) $q['id'] ?>"><?= e($q['action']) ?> &rarr;</a><?php else: ?><span class="muted"><?= e($q['action']) ?></span><?php endif; ?></td>
                <td><span class="badge <?= $ageTone ?>"><?= $days === 0 ? 'Today' : $days . ' day' . ($days === 1 ? '' : 's') ?></span></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <p class="muted queue-empty" hidden>Nothing here.</p>
    <?php endif; ?>
</div>
<?php if ($user['approval_limit'] !== null): ?>
<div class="panel">
    <h2>Approvals waiting for you <small class="muted">(limit <?= e(money($user['approval_limit'])) ?>)</small></h2>
    <?php if (!$approvals): ?><p class="muted">No applications are waiting for your decision.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Reference</th><th>Applicant</th><th>Loan</th><th class="num">Amount</th></tr></thead>
        <tbody><?php foreach ($approvals as $q): ?>
            <tr><td><a href="/consultant/applications/<?= (int) $q['id'] ?>"><?= e($q['reference']) ?></a></td><td><?= e($q['first_name'] . ' ' . $q['last_name']) ?></td><td><?= e($q['product_name']) ?></td><td class="num"><?= e(money($q['amount_requested'])) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</div>
<?php endif; ?>
