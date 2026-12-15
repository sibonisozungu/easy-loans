<?php $c = fn(string $s) => (int) ($counts[$s] ?? 0); ?>
<div class="page-head"><h1 id="dashboard-role">Admin dashboard</h1><p>Pipeline overview, allocation and approvals.</p></div>
<div class="stat-cards">
    <div class="stat-card"><div class="stat-label-d">To allocate</div><div class="stat-num"><?= $c('submitted') ?></div></div>
    <div class="stat-card"><div class="stat-label-d">In review</div><div class="stat-num"><?= $c('in_review') + $c('documents_pending') ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Awaiting approval</div><div class="stat-num"><?= $c('pending_approval') ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Offers out</div><div class="stat-num"><?= $c('offer_issued') ?></div></div>
    <div class="stat-card"><div class="stat-label-d">To pay out</div><div class="stat-num"><?= $c('awaiting_disbursement') ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Active loans</div><div class="stat-num"><?= $c('active') ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Requests</div><div class="stat-num"><a href="/admin/changes"><?= (int) $pendingChanges ?></a></div></div>
    <div class="stat-card"><div class="stat-label-d">New enquiries</div><div class="stat-num"><a href="/admin/enquiries"><?= (int) $newEnquiries ?></a></div></div>
</div>
<?php [$wkLabels, $wkValues] = App\Services\Charts::applicationsPerWeek(); [$mLabels, $mOut, $mIn] = App\Services\Charts::cashPerMonth(); ?>
<div class="charts">
    <div class="panel chart-panel">
        <h2>Applications per week</h2>
        <p class="muted">Submitted applications, last 8 weeks.</p>
        <?= App\Services\Charts::bars($wkLabels, [['values' => $wkValues]], false, 'Applications submitted per week') ?>
    </div>
    <div class="panel chart-panel">
        <h2>Paid out and received</h2>
        <p class="muted">Loans paid out against repayments received, last 6 months.</p>
        <?= App\Services\Charts::bars($mLabels, [['values' => $mOut, 'name' => 'Paid out'], ['values' => $mIn, 'class' => 'bar--alt', 'name' => 'Received']], true, 'Money paid out and received per month') ?>
        <div class="chart-legend"><span>Paid out</span><span class="alt">Received</span></div>
    </div>
</div>
<div class="panel"><h2>Waiting to be allocated</h2>
    <?php if (!$unallocated): ?><p class="muted">Nothing waiting.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Reference</th><th>Applicant</th><th>Loan</th><th class="num">Amount</th><th>Submitted</th></tr></thead>
        <tbody><?php foreach ($unallocated as $q): ?><tr><td><a href="/admin/applications/<?= (int) $q['id'] ?>"><?= e($q['reference']) ?></a></td><td><?= e($q['first_name'] . ' ' . $q['last_name']) ?></td><td><?= e($q['product_name']) ?></td><td class="num"><?= e(money($q['amount_requested'])) ?></td><td><?= e(date_fmt($q['submitted_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<div class="panel"><h2>Waiting for a decision</h2>
    <?php if (!$approvals): ?><p class="muted">Nothing waiting.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Reference</th><th>Applicant</th><th>Loan</th><th class="num">Amount</th><th></th></tr></thead>
        <tbody><?php foreach ($approvals as $q): ?><tr><td><a href="/admin/applications/<?= (int) $q['id'] ?>"><?= e($q['reference']) ?></a></td><td><?= e($q['first_name'] . ' ' . $q['last_name']) ?></td><td><?= e($q['product_name']) ?></td><td class="num"><?= e(money($q['amount_requested'])) ?></td><td><?= (int) $q['escalated'] === 1 ? '<span class="badge badge-danger">Escalated</span>' : '' ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
