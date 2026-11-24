<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading"><div><div class="eyebrow"><?= esc($row['indicator_code']) ?> · <?= esc($row['sector_name']) ?></div><h1><?= esc($row['indicator_name']) ?></h1><p class="muted"><?= esc($row['period_label']) ?> · <?= esc($row['geography']) ?></p></div><a class="button secondary" href="<?= site_url('observations') ?>">Back</a></div>
<section class="detail-grid"><article class="panel detail-card"><div class="detail-value"><?= $row['numeric_value'] === null ? esc(ucwords(str_replace('_',' ',$row['value_state']))) : esc($row['numeric_value'].' '.$row['unit']) ?></div><span class="status status-<?= esc($row['workflow_status']) ?>"><?= esc(ucwords(str_replace('_',' ',$row['workflow_status']))) ?></span><dl><dt>Definition</dt><dd><?= esc($row['definition']) ?></dd><dt>Computation</dt><dd><?= esc($row['computation_method'] ?: 'Not specified') ?></dd><dt>Reporting period</dt><dd><?= esc($row['period_label']) ?></dd><dt>Observation date</dt><dd><?= esc($row['observed_on'] ?: 'Not supplied') ?></dd><dt>Geographic unit</dt><dd><?= esc($row['geography']) ?></dd><dt>Submitting office</dt><dd><?= esc($row['office_name']) ?></dd><dt>Source</dt><dd><?= esc($row['source_name']) ?> · <?= esc(ucfirst($row['source_method'])) ?><?php $sourceUrl = (string) ($row['source_url'] ?? ''); $sourceScheme = strtolower((string) parse_url($sourceUrl, PHP_URL_SCHEME)); if ($sourceUrl !== '' && in_array($sourceScheme, ['http', 'https'], true)): ?> · <a href="<?= esc($sourceUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Open source</a><?php endif ?></dd><dt>Received</dt><dd><?= esc($row['received_at'] ?: '—') ?></dd><dt>Classification</dt><dd><?= esc(ucfirst($row['classification'])) ?></dd><dt>Quality note</dt><dd><?= esc($row['quality_note'] ?: 'No note supplied') ?></dd></dl></article>
<article class="panel detail-card"><h2>Workflow</h2><ol class="timeline"><?php foreach ($events as $event): ?><li><strong><?= esc(ucwords(str_replace('_',' ',$event['action']))) ?></strong><span><?= esc($event['comment'] ?: 'No comment') ?></span><small><?= esc($event['created_at']) ?></small></li><?php endforeach ?></ol></article></section>
<section class="panel revision-panel"><h2>Revision history</h2><div class="table-scroll"><table><thead><tr><th>Revision</th><th>Value / state</th><th>Source</th><th>Changed by</th><th>Reason</th><th>Date</th></tr></thead><tbody><?php foreach ($revisions as $revision): $snapshot = $revision['snapshot']; ?><tr><td>v<?= number_format($revision['revision_no']) ?></td><td><?= ($snapshot['numeric_value'] ?? null) === null ? esc(ucwords(str_replace('_',' ',$snapshot['value_state'] ?? 'unknown'))) : esc($snapshot['numeric_value'].' '.$row['unit']) ?></td><td><?= esc($snapshot['source_name'] ?? '—') ?></td><td><?= esc($revision['changed_by_name'] ?? 'Account removed') ?></td><td><?= esc($revision['change_reason'] ?? '—') ?></td><td><?= esc($revision['created_at']) ?></td></tr><?php endforeach ?></tbody></table></div></section>
<?php if (in_array($user['role'], ['system_administrator','ppdo_administrator','office_submitter','office_data_steward'], true) && in_array($row['workflow_status'], ['draft','returned_for_correction'], true)): ?><div class="inline-action"><a class="button secondary" href="<?= site_url('observations/'.$row['id'].'/edit') ?>">Edit draft</a><form method="post" action="<?= site_url('observations/'.$row['id'].'/submit') ?>"><?= csrf_field() ?><input type="text" name="comment" placeholder="Optional note to PPDO"><button class="button primary">Submit to PPDO</button></form></div><?php endif ?>
<?php if (in_array($user['role'], ['system_administrator','ppdo_administrator','ppdo_reviewer'], true) && $row['workflow_status'] === 'submitted'): ?><form class="inline-action review-action" method="post" action="<?= site_url('observations/'.$row['id'].'/review') ?>"><?= csrf_field() ?><input type="text" name="comment" placeholder="Review note; required when returning"><button class="button primary" name="decision" value="validate">Validate</button><button class="button danger" name="decision" value="return">Return for correction</button></form><?php endif ?>
<?php if (in_array($user['role'], ['system_administrator','ppdo_administrator','ppdo_approver'], true) && $row['workflow_status'] === 'validated'): ?><form class="inline-action" method="post" action="<?= site_url('observations/'.$row['id'].'/approve') ?>"><?= csrf_field() ?><input type="text" name="comment" placeholder="Optional publication note"><button class="button primary">Approve and publish</button></form><?php endif ?>
<section class="panel" id="documents">
    <h2>Source documents <small><?= count($documents) ?></small></h2>
    <?php if (! $documents): ?>
        <p class="muted">No source document has been attached to this record.</p>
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
        <form method="post" action="<?= site_url('observations/' . $row['id'] . '/documents') ?>" enctype="multipart/form-data" class="admin-form">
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
<?= $this->endSection() ?>
