<h2>Sign in</h2>
<form method="post" action="<?= e(url('login')) ?>" class="form">
    <?= csrf_field() ?>
    <label>
        Email
        <input type="email" name="email" value="<?= e($old_email ?? '') ?>" autofocus required>
    </label>
    <label>
        Password
        <input type="password" name="password" required>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Sign in</button>
</form>
<p class="muted small">
    Default admin: <code>admin@store.local</code> / <code>admin123</code><br>
    Change this password after first login.
</p>
