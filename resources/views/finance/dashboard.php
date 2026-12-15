<div class="page-head"><h1 id="dashboard-role">Finance dashboard</h1><p>Disbursements, repayments and reconciliation.</p></div>
<?php [$aLabels, $aValues] = App\Services\Charts::arrearsAgeing(); [$mLabels, $mOut, $mIn] = App\Services\Charts::cashPerMonth(); ?>
<div class="charts">
    <div class="panel chart-panel">
        <h2>Arrears by age</h2>
        <p class="muted">Unpaid overdue instalments on active loans, by days late.</p>
        <?= App\Services\Charts::bars($aLabels, [['values' => $aValues, 'class' => 'bar--warn']], true, 'Overdue amounts by days late') ?>
    </div>
    <div class="panel chart-panel">
        <h2>Paid out and received</h2>
        <p class="muted">Loans paid out against repayments received, last 6 months.</p>
        <?= App\Services\Charts::bars($mLabels, [['values' => $mOut, 'name' => 'Paid out'], ['values' => $mIn, 'class' => 'bar--alt', 'name' => 'Received']], true, 'Money paid out and received per month') ?>
        <div class="chart-legend"><span>Paid out</span><span class="alt">Received</span></div>
    </div>
</div>
<div class="panel"><h2>Approved loans awaiting payment</h2>
    <?php if (!$awaiting): ?><div class="empty-state"><span class="card-icon"><?= icon('bank', 'icon icon-lg') ?></span><h2>Nothing to pay out</h2><p>Accepted loans appear here.</p></div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Reference</th><th>Applicant</th><th>Loan</th><th class="num">Amount</th><th>Step</th></tr></thead>
        <tbody><?php foreach ($awaiting as $q): ?>
            <tr><td><a href="/finance/applications/<?= (int) $q['id'] ?>"><?= e($q['reference']) ?></a></td><td><?= e($q['first_name'] . ' ' . $q['last_name']) ?></td><td><?= e($q['product_name']) ?></td><td class="num"><?= e(money($q['amount_requested'])) ?></td>
                <td><?php
                    $s = $q['disb_status'];
                    echo $s === 'pending_verification'
                        ? ((int) $q['maker_id'] === (int) $user['id'] ? '<span class="badge badge-warning">Waiting for another officer to verify</span>' : '<span class="badge badge-info">Ready for you to verify</span>')
                        : ($s === 'banking_verified' ? '<span class="badge badge-info">Record the transfer</span>' : ($s === 'rejected' ? '<span class="badge badge-danger">Rejected, redo</span>' : '<span class="badge badge-warning">Verify banking details</span>'));
                ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<div class="panel"><h2>Payments to reconcile <?php if ($unreconciled): ?><span class="count-pill"><?= count($unreconciled) ?></span><?php endif; ?></h2>
        <?php if (!$unreconciled): ?><p class="muted">All payments are reconciled.</p><?php else: ?>
        <div class="table-wrap"><table class="table" data-limit="10"><thead><tr><th>Loan</th><th class="num">Amount</th><th>Reference</th><th></th></tr></thead>
            <tbody><?php foreach ($unreconciled as $p): ?>
                <tr><td><a href="/finance/loans/<?= (int) $p['loan_id'] ?>"><?= e($p['loan_number']) ?></a></td><td class="num"><?= e(money($p['amount'])) ?></td><td><?= e($p['bank_reference']) ?></td>
                    <td><?php if ((int) $p['recorded_by'] === (int) $user['id']): ?><small class="muted">recorded by you</small><?php else: ?>
                        <form method="post" action="/finance/repayments/<?= (int) $p['id'] ?>/reconcile" class="inline-form"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Reconcile</button></form><?php endif; ?></td></tr>
            <?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="panel"><h2>Loans in arrears <?php if ($arrears): ?><span class="count-pill"><?= count($arrears) ?></span><?php endif; ?></h2>
        <?php if (!$arrears): ?><p class="muted">No loans are in arrears.</p><?php else: ?>
        <div class="table-wrap"><table class="table" data-limit="10"><thead><tr><th>Loan</th><th>Borrower</th><th class="num">Missed</th><th class="num">Overdue amount</th><th>Since</th></tr></thead>
            <tbody><?php foreach ($arrears as $a): ?><tr><td><a href="/finance/loans/<?= (int) $a['id'] ?>"><?= e($a['loan_number']) ?></a></td><td><?= e($a['first_name'] . ' ' . $a['last_name']) ?></td><td class="num"><?= (int) $a['missed'] ?></td><td class="num"><?= e(money($a['amount'])) ?></td><td><?= e(date_fmt($a['since'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="panel"><h2>Settlement requests</h2>
    <?php if (!$settlements): ?><p class="muted">None waiting.</p><?php endif; ?>
    <?php foreach ($settlements as $s): ?>
        <div class="doc-row"><div class="doc-name"><a href="/finance/loans/<?= (int) $s['loan_id'] ?>"><?= e($s['loan_number']) ?></a> &middot; <?= e($s['first_name'] . ' ' . $s['last_name']) ?> <small class="muted">requested <?= e(date_fmt($s['created_at'])) ?></small></div>
            <form method="post" action="/finance/settlements/<?= (int) $s['id'] ?>/provide" class="inline-form"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit">Calculate and send figure</button></form></div>
    <?php endforeach; ?>
</div>
