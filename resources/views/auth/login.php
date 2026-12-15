<div class="auth-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Sign in</h1>
            <form method="post" action="/login" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="username" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                </div>
                <div class="form-group"><?= App\Services\Captcha::widget() ?></div>
                <button class="btn btn-primary btn-block" type="submit">Sign in</button>
                <p class="auth-alt"><a href="/forgot-password">Forgot your password?</a></p>
            </form>
            <?php if (!empty($googleEnabled)): ?>
                <div class="divider">or</div>
                <a class="btn btn-outline btn-block btn-google" id="google-signin" href="/auth/google"><?= google_logo() ?> Continue with Google</a>
            <?php endif; ?>
            <p class="auth-alt">New to <?= e(company('short_name')) ?>? <a href="/register">Create an account</a></p>
        </div>
    </div>
</div>
