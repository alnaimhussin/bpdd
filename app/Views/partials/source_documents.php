<?php
/**
 * Shared source-document panel. Expects: $documents, $canAttach, $uploadUrl and $user.
 */
?>
<section class="panel" id="documents">
    <h2>Source documents <small><?= count($documents) ?></small></h2>
    <?php if (! $documents): ?>
        <p class="muted">No source document has been attached yet.</p>
    <?php else: ?>
        <ul class="simple-list">
            <?php foreach ($documents as $document): ?>
                <?php
                $size = $document['file_size'] ? number_format(((int) $document['file_size']) / 1024, 1) . ' KB' : '';
                $canDelete = (int) ($document['uploaded_by'] ?? 0) === (int) ($user['id'] ?? 0)
                    || in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true);
                ?>
                <li>
                    <span>
                        <strong><?= esc($document['source_title']) ?></strong>
                        <?= $document['source_agency'] ? ' · ' . esc($document['source_agency']) : '' ?>
                        <?= $document['original_filename'] ? ' · ' . esc($document['original_filename']) . ($size ? ' (' . $size . ')' : '') : '' ?>
                    </span>
                    <span class="inline-action">
                        <?php if (! empty($document['storage_path'])): ?>
                            <a class="table-link" href="<?= site_url('documents/' . $document['id'] . '/download') ?>">Download</a>
                        <?php endif ?>
                        <?php if (! empty($document['source_url'])): ?>
                            <a class="table-link" href="<?= esc($document['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Open link</a>
                        <?php endif ?>
                        <?php if ($canDelete): ?>
                            <form method="post" action="<?= site_url('documents/' . $document['id'] . '/delete') ?>" onsubmit="return confirm('Remove this source document?');">
                                <?= csrf_field() ?>
                                <button class="button danger compact">Remove</button>
                            </form>
                        <?php endif ?>
                    </span>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>

    <?php if ($canAttach): ?>
        <h3 style="margin-top:18px;">Attach a source document</h3>
        <p class="muted small-note">PDF, Word, Excel, CSV or an image up to 10 MB. Files are stored outside the web root.</p>
        <form method="post" action="<?= $uploadUrl ?>" enctype="multipart/form-data" class="admin-form">
            <?= csrf_field() ?>
            <label>Title
                <input type="text" name="source_title" maxlength="255" required placeholder="PSA 2020 Census, Table 1">
            </label>
            <label>Issuing agency
                <input type="text" name="source_agency" maxlength="190" placeholder="Philippine Statistics Authority">
            </label>
            <label>Source link
                <input type="url" name="source_url" maxlength="1000" placeholder="https://">
            </label>
            <label>File
                <input type="file" name="document" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.png,.jpg,.jpeg">
            </label>
            <div class="form-actions">
                <button class="button secondary">Attach the document</button>
            </div>
        </form>
    <?php endif ?>
</section>
