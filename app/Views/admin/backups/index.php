<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">OPERATIONS</div>
        <h1>Backups</h1>
        <p class="muted">A backup is a ZIP of the full database as SQL plus the source files under <code>writable/uploads</code>.</p>
    </div>
    <form method="post" action="<?= site_url('admin/backups/create') ?>">
        <?= csrf_field() ?>
        <button class="button primary">Create a backup now</button>
    </form>
</div>

<style>section.panel + section.panel{margin-top:24px}</style>
<section class="callout">
    <strong>Restore is a command-line action</strong>
    <span>
        Put the site in maintenance mode, then run the restore; a safety backup is taken automatically before anything is replaced.
        The last <?= number_format($keep) ?> backups are kept (adjust with <code>backup.keep</code> in <code>.env</code>).
    </span>
</section>

<section class="panel">
    <h2>Restore procedure</h2>
    <ol class="simple-list" style="display:block;">
        <li><strong>Keep a copy</strong><span>Download the chosen backup, or copy the file from <code>writable/backups</code>.</span></li>
        <li><strong>Stop the site</strong><span><code>php spark down</code></span></li>
        <li><strong>Restore</strong><span><code>php spark bpdd:restore <?= esc($backups[0]['name'] ?? 'bpdd-backup-YYYYmmdd-HHMMSS-abcdef.zip') ?> --force</code></span></li>
        <li><strong>Check and start</strong><span>Sign in, confirm the dashboard and a source document, then <code>php spark up</code>.</span></li>
    </ol>
</section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Available backups <small><?= count($backups) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>File</th><th>Created</th><th>Size</th><th></th></tr></thead>
            <tbody>
            <?php if (! $backups): ?>
                <tr><td colspan="4" class="empty">No backup has been created yet.</td></tr>
            <?php endif ?>
            <?php foreach ($backups as $backup): ?>
                <tr>
                    <td><code><?= esc($backup['name']) ?></code></td>
                    <td><?= esc(date('Y-m-d H:i', $backup['created'])) ?></td>
                    <td><?= number_format($backup['size'] / 1024, 1) ?> KB</td>
                    <td>
                        <div class="inline-action">
                            <a class="table-link" href="<?= site_url('admin/backups/' . $backup['name'] . '/download') ?>">Download</a>
                            <form method="post" action="<?= site_url('admin/backups/' . $backup['name'] . '/delete') ?>" onsubmit="return confirm('Delete this backup file?');">
                                <?= csrf_field() ?>
                                <button class="button danger compact">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Where the files live</h2>
    <p class="muted small-note"><?= esc($directory) ?> — outside the web root, readable only by the server account.</p>
</section>
<?= $this->endSection() ?>
