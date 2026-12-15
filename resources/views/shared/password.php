<div class="page-head"><h1>Change password</h1></div>
<?php if ($forced): ?><div class="alert alert-warning">Your account was created with a temporary password. Choose your own to continue.</div><?php endif; ?>
<form method="post" action="/account/password" class="panel" novalidate>
    <?= csrf_field() ?>
    <?php if ($hasPassword): ?>
        <div class="form-group"><label for="current_password">Current password</label><input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
    <?php endif; ?>
    <div class="form-group"><label for="password">New password</label><input class="form-control" type="password" id="password" name="password" autocomplete="new-password" minlength="10" required><div class="form-hint">10 to 72 characters.</div></div>
    <div class="form-group"><label for="password_confirm">Confirm new password</label><input class="form-control" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required></div>
    <button class="btn btn-primary" type="submit">Change password</button>
</form>
