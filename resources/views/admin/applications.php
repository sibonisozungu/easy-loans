<div class="page-head"><h1>Applications</h1></div>
<div class="panel">
    <form method="get" action="/admin/applications" class="actions no-print">
        <label for="status" class="form-label">Status</label>
        <select class="form-control form-inline" id="status" name="status">
            <option value="">All (except drafts)</option>
            <?php foreach (['submitted', 'in_review', 'documents_pending', 'pending_approval', 'offer_issued', 'awaiting_disbursement', 'active', 'settled', 'declined', 'withdrawn', 'expired'] as $s): ?>
                <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline btn-sm" type="submit">Filter</button>
    </form>
    <div class="table-wrap mt"><table class="table">
        <thead><tr><th>Reference</th><th>Applicant</th><th>Loan</th><th class="num">Amount</th><th>Consultant</th><th>Submitted</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($rows as $q): ?>
            <tr><td><a href="/admin/applications/<?= (int) $q['id'] ?>"><?= e($q['reference']) ?></a></td><td><?= e($q['first_name'] . ' ' . $q['last_name']) ?></td><td><?= e($q['product_name']) ?></td>
                <td class="num"><?= e(money($q['amount_requested'])) ?></td><td><?= e(trim(($q['c_first'] ?? '') . ' ' . ($q['c_last'] ?? ''))) ?></td><td><?= e(date_fmt($q['submitted_at'])) ?></td><td><?= status_badge($q['status']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="muted">No applications.</td></tr><?php endif; ?></tbody>
    </table></div>
</div>
