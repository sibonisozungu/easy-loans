<div class="auth-wrap"><div class="container"><div class="auth-card">
    <h1>Choose a new password</h1>
    <form method="post" action="/reset-password/<?= e($token) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="password">New password</label><input type="password" class="form-control" id="password" name="password" autocomplete="new-password" minlength="10" required autofocus><div class="form-hint">10 to 72 characters.</div></div>
        <div class="form-group"><label for="password_confirm">Confirm new password</label><input type="password" class="form-control" id="password_confirm" name="password_confirm" autocomplete="new-password" required></div>
        <button class="btn btn-primary btn-block" type="submit">Change password</button>
    </form>
</div></div></div>
