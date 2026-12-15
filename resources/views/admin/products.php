<div class="page-head"><h1>Loan products</h1>
    <p>A product is only offered to applicants, and shown in the website loan calculator, when it is switched on and every value below is filled in. Your changes apply immediately.</p></div>
<div class="alert alert-info">The National Credit Act limits the interest and fees a registered credit provider may charge. Check every rate and fee against the current limits with your legal adviser or the NCR before switching a product on.</div>
<?php foreach ($products as $p): $open = \App\Services\ApplicationService::productAvailable($p); ?>
<form method="post" action="/admin/products/<?= (int) $p['id'] ?>" class="panel">
    <?= csrf_field() ?>
    <div class="panel-head"><h2><?= e($p['name']) ?></h2><?= $open ? '<span class="badge badge-success">Open for applications</span>' : '<span class="badge badge-warning">Not open</span>' ?></div>
    <?php $idp = 'p' . (int) $p['id']; include BASE_PATH . '/resources/views/partials/product_fields.php'; ?>
    <button class="btn btn-primary btn-sm" type="submit">Save <?= e($p['name']) ?></button>
</form>
<?php endforeach; ?>
