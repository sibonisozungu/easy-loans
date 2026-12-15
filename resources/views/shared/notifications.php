<div class="page-head panel-head"><div><h1>Notifications</h1></div>
    <form method="post" action="/notifications/read-all"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Mark all as read</button></form></div>
<div class="panel">
    <?php if (!$rows): ?><p class="muted">Nothing here yet.</p><?php endif; ?>
    <?php foreach ($rows as $n): ?>
        <div class="doc-row">
            <div class="doc-name"><a href="/notifications/<?= (int) $n['id'] ?>/open"><strong><?= e($n['title']) ?></strong></a><?php if ($n['body']): ?><br><small class="muted"><?= e($n['body']) ?></small><?php endif; ?></div>
            <small class="muted"><?= e(date_fmt($n['created_at'], true)) ?></small>
            <?= $n['read_at'] ? '' : '<span class="badge badge-info">New</span>' ?>
        </div>
    <?php endforeach; ?>
</div>
