<div class="page-head"><h1>Users</h1></div>
<?php if ($temp): ?>
    <div class="alert alert-success">Account created for <strong><?= e($temp['email']) ?></strong>. Temporary password (shown once, they must change it at first sign-in):
        <div class="secret-box"><?= e($temp['password']) ?></div></div>
<?php endif; ?>
<form method="post" action="/admin/users" class="panel">
    <?= csrf_field() ?>
    <h2>Add a staff member</h2>
    <div class="form-grid">
        <div class="form-group"><label for="nu_first">First name</label><input class="form-control" id="nu_first" name="first_name" value="<?= e($old['first_name'] ?? '') ?>"></div>
        <div class="form-group"><label for="nu_last">Last name</label><input class="form-control" id="nu_last" name="last_name" value="<?= e($old['last_name'] ?? '') ?>"></div>
        <div class="form-group"><label for="nu_email">Email</label><input class="form-control" id="nu_email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>"></div>
        <div class="form-group"><label for="nu_role">Role</label><select class="form-control" id="nu_role" name="role"><option value="consultant">Consultant</option><option value="finance">Finance officer</option><option value="admin">Administrator</option></select></div>
        <div class="form-group"><label for="nu_limit">Approval limit (R)</label><input class="form-control" id="nu_limit" name="approval_limit" inputmode="decimal" value="<?= e($old['approval_limit'] ?? '') ?>"></div>
    </div>
    <p class="form-hint">Approval limit: consultants and administrators only. Leave it blank for no approval authority.</p>
    <button class="btn btn-primary btn-sm" type="submit">Create account</button>
</form>
<div class="panel">
    <h2>All users</h2>
    <div class="table-wrap"><table class="table table--compact">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Approval limit</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
        <tbody><?php foreach ($users as $u): ?>
            <tr>
                <form method="post" action="/admin/users/<?= (int) $u['id'] ?>" id="uf<?= (int) $u['id'] ?>"><?= csrf_field() ?></form>
                <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td><td><?= e($u['email']) ?></td>
                <td><?php if ($u['role'] === 'applicant'): ?>Applicant<?php else: ?><select class="form-control form-inline" name="role" form="uf<?= (int) $u['id'] ?>" aria-label="Role"><?php foreach (['consultant', 'finance', 'admin'] as $r): ?><option value="<?= e($r) ?>"<?= $u['role'] === $r ? ' selected' : '' ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?></select><?php endif; ?></td>
                <td><?php if (in_array($u['role'], ['admin', 'consultant'], true)): ?><input class="form-control form-inline" name="approval_limit" form="uf<?= (int) $u['id'] ?>" value="<?= e($u['approval_limit']) ?>" aria-label="Approval limit"><?php endif; ?></td>
                <td><select class="form-control form-inline" name="status" form="uf<?= (int) $u['id'] ?>" aria-label="Status"><option value="active"<?= $u['status'] === 'active' ? ' selected' : '' ?>>Active</option><option value="suspended"<?= $u['status'] === 'suspended' ? ' selected' : '' ?>>Suspended</option></select></td>
                <td><?= e(date_fmt($u['last_login_at'], true)) ?></td>
                <td><button class="btn btn-outline btn-sm" type="submit" form="uf<?= (int) $u['id'] ?>">Save</button></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
</div>

<div class="panel">
    <h2>Privileges</h2>
    <p class="muted">Everyone starts with the full privileges of their role. Untick a privilege to take it away from one person. Administrators always have full access. Privileges marked Extra are off by default: tick one to give it to that person, for example finance duties for a consultant while one person does both jobs. Payouts and repayments still need a second person, another finance user or an administrator, to verify them.</p>
    <?php $catalogue = App\Services\Privileges::catalogue(); ?>
    <?php foreach ($users as $u): if (!isset($catalogue[$u['role']])) { continue; } $revoked = App\Services\Privileges::revoked($u); ?>
        <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/privileges" class="priv-row">
            <?= csrf_field() ?>
            <div class="priv-who"><strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong><small class="muted"><?= e(ucfirst($u['role'])) ?> &middot; <?= e($u['email']) ?></small></div>
            <div class="priv-list">
                <?php foreach ($catalogue[$u['role']] as $key => [$label, $desc]): ?>
                    <label class="check" title="<?= e($desc) ?>"><input type="checkbox" name="priv[]" value="<?= e($key) ?>"<?= in_array($key, $revoked, true) ? '' : ' checked' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
                <?php foreach (App\Services\Privileges::extras($u['role']) as $key => [$label, $desc]): ?>
                    <label class="check check--extra" title="<?= e($desc) ?>"><input type="checkbox" name="priv[]" value="<?= e($key) ?>"<?= in_array($key, App\Services\Privileges::granted($u), true) ? ' checked' : '' ?>> <?= e($label) ?> <span class="badge badge-warning">Extra</span></label>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-outline btn-sm" type="submit">Save</button>
        </form>
    <?php endforeach; ?>
</div>

