<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="login-card">
    <div class="eyebrow">PROVINCIAL PLANNING AND DEVELOPMENT OFFICE</div>
    <h1>Sign in to BPDD</h1>
    <p class="muted">Access authorized provincial development statistics, submissions, and planning information.</p>
    <form method="post" action="<?= site_url('login') ?>">
        <?= csrf_field() ?>
        <label>Email address<input type="email" name="email" value="<?= esc(old('email')) ?>" autocomplete="username" required autofocus></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="button primary full" type="submit">Sign in</button>
    </form>
    <p class="notice">For access assistance, contact your BPDD administrator.</p>
</section>
<?= $this->endSection() ?>
