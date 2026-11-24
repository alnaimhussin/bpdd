<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($row['indicator_code']) ?> · <?= esc($row['sector_name']) ?></div>
        <h1><?= esc($row['indicator_name']) ?></h1>
        <p class="muted"><?= esc($row['period_label']) ?> · <?= esc($row['geography']) ?></p>
    </div>
    <a class="button secondary" href="<?= site_url('published-observations') ?>">All published observations</a>
</div>

<section class="panel">
    <div class="detail-value" style="font-size:28px;margin-bottom:10px;">
        <?= $row['numeric_value'] === null ? esc(ucwords(str_replace('_', ' ', $row['value_state']))) : esc(\App\Libraries\Display::number($row['numeric_value'], (string) $row['unit']) . ' ' . $row['unit']) ?>
    </div>
    <ul class="simple-list">
        <li><strong>Sector</strong><span><?= esc($row['sector_name']) ?></span></li>
        <li><strong>Reporting period</strong><span><?= esc($row['period_label']) ?></span></li>
        <li><strong>Geography</strong><span><?= esc($row['geography']) ?></span></li>
        <li><strong>Observation date</strong><span><?= esc($row['observed_on'] ?: 'Not supplied') ?></span></li>
        <li><strong>Submitting office</strong><span><?= esc($row['office_name']) ?></span></li>
        <li><strong>Definition</strong><span><?= esc($row['definition']) ?></span></li>
        <li><strong>Computation</strong><span><?= esc($row['computation_method'] ?: 'Not specified') ?></span></li>
        <li><strong>Source</strong><span><?= esc($row['source_name']) ?><?php if (! empty($row['source_url'])): ?> · <a href="<?= esc($row['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Open source</a><?php endif ?></span></li>
        <li><strong>Quality note</strong><span><?= esc($row['quality_note'] ?: 'No note supplied') ?></span></li>
    </ul>
</section>
<?= $this->endSection() ?>
