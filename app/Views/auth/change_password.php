<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="login-card"><div class="eyebrow">ACCOUNT SECURITY</div><h1>Change your password</h1><p class="muted">Choose a unique password with at least 14 characters.</p><form method="post" action="<?= site_url('account/password') ?>"><?= csrf_field() ?><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>New password<input type="password" name="new_password" minlength="14" autocomplete="new-password" required></label><label>Confirm new password<input type="password" name="confirm_password" minlength="14" autocomplete="new-password" required></label><button class="button primary full">Save password</button></form></section>
<?= $this->endSection() ?>
