<div class="auth-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Create your account</h1>
            <form method="post" action="/register" novalidate>
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First name</label>
                        <input class="form-control" id="first_name" name="first_name" value="<?= e($old['first_name'] ?? '') ?>" autocomplete="given-name" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last name</label>
                        <input class="form-control" id="last_name" name="last_name" value="<?= e($old['last_name'] ?? '') ?>" autocomplete="family-name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" minlength="10" required>
                    <div class="form-hint">At least 10 characters.</div>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirm password</label>
                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                </div>
                <label class="check">
                    <input type="checkbox" id="consent" name="consent" value="1" required>
                    <span>I accept the <a href="/privacy">Privacy Policy</a> and <a href="/terms">Terms and Conditions</a>.</span>
                </label>
                <div class="form-group"><?= App\Services\Captcha::widget() ?></div>
                <button class="btn btn-primary btn-block" type="submit">Create account</button>
            </form>
            <?php if (!empty($googleEnabled)): ?>
                <div class="divider">or</div>
                <a class="btn btn-outline btn-block btn-google" href="/auth/google"><?= google_logo() ?> Sign up with Google</a>
            <?php endif; ?>
            <p class="auth-alt">Already registered? <a href="/login">Sign in</a></p>
        </div>
    </div>
</div>
