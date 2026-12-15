<div class="page-head"><h1>Loans</h1></div>
<div class="panel"><div class="table-wrap"><table class="table">
    <thead><tr><th>Loan</th><th>Borrower</th><th class="num">Principal</th><th class="num">Instalment</th><th class="num">Owing</th><th>Paid out</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $l): ?>
        <tr><td><a href="/finance/loans/<?= (int) $l['id'] ?>"><?= e($l['loan_number']) ?></a></td><td><?= e($l['first_name'] . ' ' . $l['last_name']) ?></td><td class="num"><?= e(money($l['principal'])) ?></td><td class="num"><?= e(money($l['installment'])) ?></td><td class="num"><?= e(money($l['outstanding'])) ?></td><td><?= e(date_fmt($l['disbursed_on'])) ?></td>
            <td><?= status_badge($l['status']) ?><?= (int) $l['overdue'] > 0 ? ' <span class="badge badge-danger">' . (int) $l['overdue'] . ' overdue</span>' : '' ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">No loans yet.</td></tr><?php endif; ?></tbody>
</table></div></div>
