<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">OPERATIONS</div>
        <h1>Mail settings</h1>
        <p class="muted">SMTP used by the notification queue. Values here override <code>.env</code>; the password is stored encrypted.</p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('admin/mail') ?>">Mail queue</a>
    </div>
</div>

<?php if (! $configured): ?>
    <div class="callout"><strong>Email is off</strong><span>Queued notifications will wait until an enabled SMTP host is saved here or in <code>.env</code>.</span></div>
<?php endif ?>

<section class="panel">
    <h2>SMTP</h2>
    <form method="post" action="<?= site_url('admin/mail/settings') ?>" class="admin-form">
        <?= csrf_field() ?>
        <label style="display:flex;align-items:center;gap:8px;font-weight:400;">
            <input type="checkbox" name="enabled" value="1" <?= $enabled ? 'checked' : '' ?>>
            Send notification emails through SMTP
        </label>
        <label>SMTP host
            <input type="text" name="host" maxlength="190" value="<?= esc($values['host']) ?>" placeholder="smtp.example.com">
        </label>
        <label>Port
            <input type="number" name="port" min="1" value="<?= (int) $values['port'] ?>">
        </label>
        <label>Username
            <input type="text" name="username" maxlength="190" autocomplete="off" value="<?= esc($values['username']) ?>">
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="new-password" placeholder="<?= $hasStoredPassword ? 'Stored — leave blank to keep' : 'SMTP password' ?>">
        </label>
        <label>Encryption
            <select name="crypto">
                <?php foreach (['tls' => 'TLS', 'ssl' => 'SSL', '' => 'None'] as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $values['crypto'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>From e-mail
            <input type="email" name="from_email" maxlength="190" value="<?= esc($values['from_email']) ?>" placeholder="no-reply@bpdd.example">
        </label>
        <label>From name
            <input type="text" name="from_name" maxlength="120" value="<?= esc($values['from_name']) ?>" placeholder="BPDD">
        </label>
        <div class="form-actions">
            <button class="button primary">Save mail settings</button>
        </div>
    </form>
</section>

<section class="panel">
    <h2>Send a test message</h2>
    <form method="post" action="<?= site_url('admin/mail/settings/test') ?>" class="form-actions" style="justify-content:flex-start">
        <?= csrf_field() ?>
        <input type="email" name="test_to" required value="<?= esc($user['email']) ?>" style="max-width:320px">
        <button class="button secondary">Send test</button>
    </form>
    <p class="muted small-note">Failures are recorded in the Mail queue, with the SMTP error.</p>
</section>
<?= $this->endSection() ?>
