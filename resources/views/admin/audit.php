<div class="page-head"><h1>Audit log</h1><p>Records of sign-ins, decisions, payments and changes. Entries cannot be edited or deleted.</p></div>
<div class="panel">
    <form method="get" action="/admin/audit" class="actions no-print"><label for="action" class="form-label">Action starts with</label><input class="form-control form-inline" id="action" name="action" value="<?= e($action) ?>" placeholder="e.g. application, auth, disbursement"><button class="btn btn-outline btn-sm" type="submit">Filter</button></form>
    <div class="table-wrap mt"><table class="table">
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Record</th><th>IP</th><th>Details</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr><td><?= e(date_fmt($r['created_at'], true)) ?></td><td><?= e($r['email'] ?? 'system') ?></td><td><?= e($r['action']) ?></td><td><?= e(trim(($r['entity_type'] ?? '') . ' ' . ($r['entity_id'] ?? ''))) ?></td><td><?= e($r['ip_address']) ?></td><td><small><?= e($r['details']) ?></small></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</div>
