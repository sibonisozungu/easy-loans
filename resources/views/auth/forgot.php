<div class="auth-wrap"><div class="container"><div class="auth-card">
    <h1>Forgot your password?</h1>
    <p class="muted">Enter your email address and we will send you a link to choose a new one.</p>
    <form method="post" action="/forgot-password" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="email">Email address</label><input type="email" class="form-control" id="email" name="email" autocomplete="email" required autofocus></div>
        <?= App\Services\Captcha::widget() ?>
        <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
    </form>
    <p class="auth-alt"><a href="/login">Back to sign in</a></p>
</div></div></div>
