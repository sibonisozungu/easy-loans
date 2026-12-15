<div class="page-head"><h1>Website enquiries</h1></div>
<div class="panel">
    <?php if (!$rows): ?><p class="muted">No enquiries yet.</p><?php endif; ?>
    <?php foreach ($rows as $q): ?>
        <div class="doc-row">
            <div class="doc-name"><strong><?= e($q['name']) ?></strong> &middot; <a href="mailto:<?= e($q['email']) ?>"><?= e($q['email']) ?></a><?= $q['phone'] ? ' &middot; ' . e($q['phone']) : '' ?><br>
                <small class="muted"><?= e($q['subject']) ?> &middot; <?= e(date_fmt($q['created_at'], true)) ?></small><br><?= nl2br(e($q['message'])) ?></div>
            <?= status_badge($q['status'] === 'new' ? 'submitted' : 'settled') ?>
            <form method="post" action="/admin/enquiries/<?= (int) $q['id'] ?>" class="inline-form"><?= csrf_field() ?>
                <select class="form-control form-inline" name="status" aria-label="Status"><?php foreach (['new', 'read', 'replied'] as $s): ?><option value="<?= e($s) ?>"<?= $q['status'] === $s ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select>
                <button class="btn btn-outline btn-sm" type="submit">Update</button></form>
        </div>
    <?php endforeach; ?>
</div>
