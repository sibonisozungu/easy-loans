<?php $payBase = $staff ? '/finance' : '/applicant'; ?>
<div class="page-head panel-head">
    <div>
        <h1><?= e($loan['loan_number']) ?> <?= status_badge($loan['status']) ?></h1>
        <p><?= e($borrower['first_name'] . ' ' . $borrower['last_name']) ?> &middot; Paid out <?= e(date_fmt($loan['disbursed_on'])) ?></p>
    </div>
    <div class="actions no-print"><button class="btn btn-outline btn-sm" type="button" data-print>Print statement</button> <a class="btn btn-outline btn-sm" href="<?= e($back) ?>">Back</a></div>
</div>

<div class="stat-cards stat-cards--3">
    <div class="stat-card"><div class="stat-label-d">Loan amount</div><div class="stat-num"><?= e(money($loan['principal'])) ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Monthly instalment</div><div class="stat-num"><?= e(money($loan['installment'])) ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Total repayable</div><div class="stat-num"><?= e(money($loan['total_repayable'])) ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Paid so far</div><div class="stat-num"><?= e(money($summary['paid'])) ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Still owing</div><div class="stat-num"><?= e(money($summary['outstanding'])) ?></div></div>
    <?php if ($summary['overdue_count'] > 0): ?><div class="stat-card"><div class="stat-label-d">Overdue</div><div class="stat-num"><?= e(money($summary['overdue_amount'])) ?></div></div>
    <?php else: ?><div class="stat-card"><div class="stat-label-d">Next payment due</div><div class="stat-num"><?= $summary['next_due'] ? e(date_fmt($summary['next_due']['due_date'])) : 'None' ?></div></div><?php endif; ?>
</div>

<?php if ($summary['overdue_count'] > 0 && !$staff): ?>
    <div class="alert alert-danger">You have <?= (int) $summary['overdue_count'] ?> overdue instalment(s) totalling <?= e(money($summary['overdue_amount'])) ?>. Please pay as soon as you can, or contact us.</div>
<?php endif; ?>

<div class="panel">
    <h2>Repayment schedule</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>Due</th><th class="num">Capital</th><th class="num">Interest</th><th class="num">Fee</th><th class="num">Instalment</th><th class="num">Paid</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($schedule as $s): $over = $s['status'] !== 'paid' && $s['due_date'] < date('Y-m-d'); ?>
            <tr>
                <td><?= (int) $s['number'] ?></td><td><?= e(date_fmt($s['due_date'])) ?></td>
                <td class="num"><?= e(money($s['principal_due'])) ?></td><td class="num"><?= e(money($s['interest_due'])) ?></td><td class="num"><?= e(money($s['fee_due'])) ?></td>
                <td class="num"><?= e(money($s['total_due'])) ?></td><td class="num"><?= e(money($s['paid_amount'])) ?></td>
                <td><?= $over ? '<span class="badge badge-danger">Overdue</span>' : status_badge($s['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<div class="panel">
    <h2>Payments received</h2>
    <?php if (!$repayments): ?><p class="muted">No payments recorded yet.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Date</th><th class="num">Amount</th><th>Method</th><th>Reference</th><?php if ($staff): ?><th>Recorded by</th><th>Reconciliation</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($repayments as $p): ?>
            <tr>
                <td><?= e(date_fmt($p['paid_date'])) ?></td><td class="num"><?= e(money($p['amount'])) ?></td><td><?= e(['eft' => 'EFT', 'cash_deposit' => 'Cash deposit', 'debit_order' => 'Debit order'][$p['method']] ?? 'Other') ?></td><td><?= e($p['bank_reference']) ?></td>
                <?php if ($staff): ?>
                    <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
                    <td><?php if ($p['reconciled_at']): ?><span class="badge badge-success">Reconciled by <?= e($p['c_first'] . ' ' . $p['c_last']) ?></span>
                        <?php else: ?><form method="post" action="/finance/repayments/<?= (int) $p['id'] ?>/reconcile" class="inline-form"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Reconcile</button></form><?php endif; ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<?php if ($staff && $loan['status'] === 'active'): ?>
<div class="panel no-print">
    <h2>Record a payment received</h2>
    <form method="post" action="/finance/loans/<?= (int) $loan['id'] ?>/repayments">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group"><label for="amount">Amount (R)</label><input class="form-control" id="amount" name="amount" inputmode="decimal" required></div>
            <div class="form-group"><label for="paid_date">Date received</label><input class="form-control" id="paid_date" name="paid_date" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="form-group"><label for="method">Method</label><select class="form-control" id="method" name="method"><option value="eft">EFT</option><option value="cash_deposit">Cash deposit</option><option value="debit_order">Debit order</option><option value="other">Other</option></select></div>
            <div class="form-group"><label for="bank_reference">Bank reference</label><input class="form-control" id="bank_reference" name="bank_reference" required></div>
        </div>
        <div class="form-group"><label for="note">Note (optional)</label><input class="form-control" id="note" name="note" maxlength="255"></div>
        <button class="btn btn-primary" type="submit">Record payment</button>
        <p class="form-hint">Payments are applied to the oldest unpaid instalment first. A second finance officer reconciles the payment against the bank statement.</p>
    </form>
</div>
<?php endif; ?>

<div class="panel">
    <h2>Settlement</h2>
    <?php foreach ($settlements as $st): ?>
        <p>Requested <?= e(date_fmt($st['created_at'])) ?>:
            <?php if ($st['status'] === 'provided'): ?>
                settlement figure <strong><?= e(money($st['settlement_amount'])) ?></strong>, valid until <?= e(date_fmt($st['valid_until'])) ?>.
            <?php else: ?>waiting for finance to reply.<?php endif; ?></p>
    <?php endforeach; ?>
    <?php if (!$staff && $loan['status'] === 'active'): ?>
        <form method="post" action="/applicant/loans/<?= (int) $loan['id'] ?>/settlement" class="no-print"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Request a settlement figure</button></form>
    <?php elseif (!$settlements): ?><p class="muted">No settlement requests.</p><?php endif; ?>
</div>
