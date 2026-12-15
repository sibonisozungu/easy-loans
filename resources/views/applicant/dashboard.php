<div class="page-head">
    <h1 id="dashboard-role">Applicant dashboard</h1>
    <p>Welcome, <?= e($user['first_name']) ?>. Track your applications and loans here.</p>
</div>

<?php if ($missing): ?>
    <div class="alert alert-warning">Your profile is incomplete (<?= e(implode(', ', $missing)) ?>). <a href="/applicant/profile">Complete your profile</a> so you can submit an application.</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">
        <h2>My applications</h2>
        <a class="btn btn-primary btn-sm" href="/applicant/applications/new">Start a new application</a>
    </div>
    <?php if (!$apps): ?>
        <div class="empty-state">
            <span class="card-icon"><?= icon('clipboard', 'icon icon-lg') ?></span>
            <h2>No applications yet</h2>
            <p>Start an application for a personal or business loan. You can save a draft and finish later.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Reference</th><th>Loan</th><th class="num">Amount</th><th>Term</th><th>Progress</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($apps as $a): ?>
                <tr>
                    <td><a href="/applicant/applications/<?= (int) $a['id'] ?>"><?= e($a['reference']) ?></a></td>
                    <td><?= e($a['product_name']) ?></td>
                    <td class="num"><?= e(money($a['amount_requested'])) ?></td>
                    <td><?= (int) $a['term_months'] ?> months</td>
                    <td><div class="progress-cell"><div><?= status_badge($a['status']) ?><?php if ((int) $a['open_requests'] > 0): ?> <span class="badge badge-warning"><?= (int) $a['open_requests'] ?> request(s)</span><?php endif; ?></div><?= application_progress($a['status'], (int) $a['id'], true) ?></div></td>
                    <td><a href="/applicant/applications/<?= (int) $a['id'] ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>

<?php if ($loans): ?>
<div class="panel">
    <h2>My loans</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Loan</th><th class="num">Principal</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($loans as $l): ?>
            <tr><td><?= e($l['loan_number']) ?></td><td class="num"><?= e(money($l['principal'])) ?></td><td><?= status_badge($l['status']) ?></td><td><a href="/applicant/loans/<?= (int) $l['id'] ?>">Repayments</a></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endif; ?>
