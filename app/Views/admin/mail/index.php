<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">OPERATIONS</div>
        <h1>Mail queue</h1>
        <p class="muted">Notifications are stored here first. Without SMTP they stay queued until delivery is configured.</p>
    </div>
    <a class="button secondary" href="<?= site_url('admin/mail/settings') ?>">SMTP settings</a>
</div>

<?php if (! $configured): ?>
    <section class="callout">
        <strong>SMTP is not configured</strong>
        <span>Set <code>email.SMTPHost</code>, <code>email.SMTPUser</code>, <code>email.SMTPPass</code>, <code>email.SMTPPort</code>, <code>email.SMTPCrypto</code>, <code>email.fromEmail</code> and <code>email.fromName</code> in <code>.env</code>, then run <code>php spark bpdd:mail</code> or resend a message here.</span>
    </section>
<?php endif ?>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Recent messages <small><?= count($messages) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Created</th><th>To</th><th>Subject</th><th>Status</th><th>Attempts</th><th>Error</th><th></th></tr></thead>
            <tbody>
            <?php if (! $messages): ?>
                <tr><td colspan="7" class="empty">No notification has been queued yet.</td></tr>
            <?php endif ?>
            <?php foreach ($messages as $message): ?>
                <tr>
                    <td><?= esc($message['created_at']) ?></td>
                    <td><?= esc($message['to_email']) ?></td>
                    <td><?= esc($message['subject']) ?></td>
                    <td><span class="status status-<?= esc($message['status']) ?>"><?= esc(ucfirst($message['status'])) ?></span></td>
                    <td><?= (int) $message['attempts'] ?></td>
                    <td><?= esc($message['error'] ?: '—') ?></td>
                    <td>
                        <?php if ($message['status'] !== 'sent'): ?>
                            <form method="post" action="<?= site_url('admin/mail/' . $message['id'] . '/resend') ?>">
                                <?= csrf_field() ?>
                                <button class="button secondary compact">Send</button>
                            </form>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
