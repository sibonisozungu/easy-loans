<div class="page-head"><h1>Reports</h1><p>Management view of the pipeline, the loan book and arrears.</p></div>
<div class="stat-cards stat-cards--3">
    <div class="stat-card"><div class="stat-label-d">Loans paid out</div><div class="stat-num"><?= (int) $book['loans'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Total disbursed</div><div class="stat-num"><?= e(money($book['disbursed'])) ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Active loans</div><div class="stat-num"><?= (int) $book['active_loans'] ?></div></div>
    <div class="stat-card"><div class="stat-label-d">Still owed to us</div><div class="stat-num"><?= e(money($outstanding)) ?></div></div>
    <div class="stat-card"><div class="stat-label-d">In arrears</div><div class="stat-num"><?= e(money($arrears['amount'])) ?></div><small class="muted"><?= (int) $arrears['loans'] ?> loan(s)</small></div>
    <div class="stat-card"><div class="stat-label-d">Approved / declined</div><div class="stat-num"><?= (int) ($decisions['approved'] ?? 0) ?> / <?= (int) ($decisions['declined'] ?? 0) ?></div></div>
</div>
<div class="cols-2">
    <div class="panel"><h2>Pipeline</h2>
        <table class="table"><thead><tr><th>Status</th><th class="num">Applications</th><th class="num">Amount requested</th></tr></thead>
        <tbody><?php foreach ($pipeline as $p): ?><tr><td><?= status_badge($p['status']) ?></td><td class="num"><?= (int) $p['n'] ?></td><td class="num"><?= e(money($p['amount'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <div class="panel"><h2>Consultant turnaround</h2>
        <table class="table"><thead><tr><th>Consultant</th><th class="num">Handled</th><th class="num">Open</th><th class="num">Avg days to decision</th></tr></thead>
        <tbody><?php foreach ($consultants as $c): ?><tr><td><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td><td class="num"><?= (int) $c['total'] ?></td><td class="num"><?= (int) $c['open_count'] ?></td><td class="num"><?= $c['avg_hours'] !== null ? e(number_format((float) $c['avg_hours'] / 24, 1)) : 'n/a' ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
