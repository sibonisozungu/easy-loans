<div class="page-head"><h1>My reports</h1><p>Your application history and turnaround.</p></div>
<div class="stat-cards stat-cards--5">
    <div class="stat-card"><div class="stat-label-d">Applications handled</div><div class="stat-num"><?= (int) $stats['total'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Open</div><div class="stat-num"><?= (int) $stats['open_count'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Approved</div><div class="stat-num"><?= (int) $stats['approved_count'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Declined</div><div class="stat-num"><?= (int) $stats['declined_count'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Average turnaround</div><div class="stat-num"><?= $stats['avg_hours'] !== null ? e(number_format((float) $stats['avg_hours'] / 24, 1)) . ' days' : 'n/a' ?></div></div>
</div>
<div class="panel"><h2>History</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Reference</th><th>Loan</th><th class="num">Amount</th><th>Submitted</th><th>Decided</th><th>Turnaround</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($history as $h): ?>
            <tr><td><a href="/consultant/applications/<?= (int) $h['id'] ?>"><?= e($h['reference']) ?></a></td><td><?= e($h['product_name']) ?></td><td class="num"><?= e(money($h['amount_requested'])) ?></td>
                <td><?= e(date_fmt($h['submitted_at'])) ?></td><td><?= e(date_fmt($h['decided_at'])) ?></td><td><?= $h['hours'] !== null ? e(number_format((float) $h['hours'] / 24, 1)) . ' days' : '' ?></td><td><?= status_badge($h['status']) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</div>
