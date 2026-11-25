<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading"><div><div class="eyebrow">PPDO SOCIO-ECONOMIC PROFILE AND PLANNING INFORMATION SYSTEM</div><h1>Planning overview</h1><p class="muted">A source-attributed repository for validated provincial development information.</p></div><a class="button primary" href="<?= site_url('observations/new') ?>">＋ Enter data</a></div>
<section class="metric-grid">
    <article class="metric"><span>Planning sectors</span><strong><?= number_format($counts['sectors']) ?></strong><small>Configured sectors</small></article>
    <article class="metric"><span>Active indicators</span><strong><?= number_format($counts['indicators']) ?></strong><small>Across the six sectors</small></article>
    <article class="metric"><span>Observations</span><strong><?= number_format($counts['observations']) ?></strong><small>Submitted and draft records</small></article>
    <article class="metric"><span>Needs PPDO review</span><strong><?= number_format($counts['awaiting_review']) ?></strong><small><?= number_format($counts['awaiting_review']) ?> observation(s) · <?= number_format($counts['awaiting_tables']) ?> table(s)</small></article>
</section>
<?php if (! empty($reminders)): ?>
<section class="section-head"><div><h2>Reminders</h2><p class="muted">What needs attention now.</p></div></section>
<div class="data-grid">
<?php foreach ($reminders as $reminder): ?>
    <section class="callout"><strong><?= esc($reminder['title']) ?></strong><span><?= esc($reminder['detail']) ?> <?php if (! empty($reminder['url'])): ?><a href="<?= esc($reminder['url'], 'attr') ?>">Open &rarr;</a><?php endif ?></span></section>
<?php endforeach ?>
</div>
<?php endif ?>

<section class="section-head"><div><h2>Development sectors</h2><p class="muted">Indicator and observation counts from the BPDD catalog.</p></div><a href="<?= site_url('observations') ?>">View observations →</a></section>
<div class="sector-grid">
<?php foreach ($sectors as $sector): ?><article class="sector-card"><div class="sector-code"><?= esc($sector['code']) ?></div><h3><?= esc($sector['name']) ?></h3><div class="sector-stats"><span><strong><?= number_format($sector['indicator_count']) ?></strong> indicators</span><span><strong><?= number_format($sector['observation_count']) ?></strong> observations</span></div><a href="<?= site_url('observations') ?>">Open sector data →</a></article><?php endforeach ?>
</div>
<section class="section-head"><div><h2>Indicators</h2><p class="muted">Every active indicator, its sector, unit and visible observations.</p></div><a href="<?= site_url('observations') ?>">Open indicator data →</a></section>
<section class="panel table-panel">
    <div class="table-scroll">
        <table class="indicator-table">
            <thead><tr><th>Code</th><th>Indicator</th><th>Sector</th><th>Unit</th><th>Classification</th><th>Entries</th><th>Latest value</th><th>Period</th><th>Geography</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (! $indicators): ?>
                <tr><td colspan="10" class="empty">No indicator is visible yet.</td></tr>
            <?php endif ?>
            <?php foreach ($indicators as $indicator): ?>
                <tr>
                    <td><a class="table-link" href="<?= site_url('observations?q=' . rawurlencode($indicator['code'])) ?>"><code><?= esc($indicator['code']) ?></code></a></td>
                    <td><?= esc($indicator['name']) ?><small><?= esc($indicator['definition']) ?></small></td>
                    <td><?= esc($indicator['sector_name']) ?></td>
                    <td><?= esc($indicator['unit']) ?></td>
                    <td><?= esc(ucfirst($indicator['default_classification'])) ?></td>
                    <td><?= number_format((int) $indicator['observation_count']) ?></td>
                    <td>
                        <?php if ($indicator['latest']): ?>
                            <?php if ($indicator['latest']['numeric_value'] !== null): ?>
                                <a class="table-link" href="<?= site_url('observations/' . $indicator['latest']['id']) ?>"><?= esc(\App\Libraries\Display::number($indicator['latest']['numeric_value'], (string) $indicator['unit'])) ?><?= $indicator['unit'] ? ' ' . esc($indicator['unit']) : '' ?></a>
                            <?php else: ?>
                                <?= esc(ucwords(str_replace('_', ' ', $indicator['latest']['value_state']))) ?>
                            <?php endif ?>
                        <?php else: ?>—<?php endif ?>
                    </td>
                    <td><?= esc($indicator['latest']['period_label'] ?? '—') ?></td>
                    <td><?= esc($indicator['latest']['geo_name'] ?? '—') ?></td>
                    <td><?= esc($indicator['latest'] ? ucwords(str_replace('_', ' ', $indicator['latest']['workflow_status'])) : '—') ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<div class="callout"><strong>Data handling</strong><span>Values are not presented as official statistics until validated and published. Always check the source, reference period, geography, and classification.</span></div>
<style>
    .indicator-table td{vertical-align:top}
    .indicator-table td small{display:block;color:#81909b;font-size:11px;margin-top:2px;max-width:520px}
    .indicator-table th:nth-child(1){width:130px}
    .indicator-table th:nth-child(4),.indicator-table th:nth-child(5),.indicator-table th:nth-child(6),.indicator-table th:nth-child(10){width:110px}
</style>
<style>
    .metric-grid { margin-bottom: 10px; }
    .section-head { margin: 30px 0 14px; }
    .sector-grid { margin-bottom: 10px; }
    .panel.table-panel { margin-bottom: 0; }
    .callout { margin-top: 28px; }
</style>
<?= $this->endSection() ?>
