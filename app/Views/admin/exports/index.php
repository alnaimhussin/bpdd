<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA PROTECTION</div>
        <h1>Export approvals</h1>
        <p class="muted">Confidential and restricted downloads need an approved request. An approval lasts seven days and covers one dataset or table.</p>
    </div>
</div>

<style>section.panel + section.panel{margin-top:24px}</style>
<section class="panel">
    <h2>Request an export</h2>
    <form method="post" action="<?= site_url('export-approvals') ?>" class="admin-form">
        <?= csrf_field() ?>
        <label>Dataset
            <select name="dataset" required>
                <option value="">Choose a dataset</option>
                <option value="restricted_observations" <?= $dataset === 'restricted_observations' ? 'selected' : '' ?>>Restricted observations (CSV)</option>
                <option value="data_table" <?= $dataset === 'data_table' ? 'selected' : '' ?>>One confidential or restricted data table</option>
            </select>
        </label>
        <label>Table id (for a data table)
            <input type="number" name="resource_id" min="1" value="<?= $resource > 0 ? (int) $resource : '' ?>" placeholder="Submission id">
        </label>
        <label class="wide">Why is the export needed?
            <textarea name="justification" rows="3" required minlength="10" placeholder="Purpose, recipient and retention of the exported file."></textarea>
        </label>
        <div class="form-actions">
            <button class="button primary">Request approval</button>
        </div>
    </form>
</section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">My requests</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Dataset</th><th>Table</th><th>Justification</th><th>Status</th><th>Decided</th></tr></thead>
            <tbody>
            <?php if (! $requests): ?>
                <tr><td colspan="5" class="empty">You have not requested an export yet.</td></tr>
            <?php endif ?>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><?= esc(str_replace('_', ' ', $request['dataset'])) ?></td>
                    <td><?= $request['resource_id'] ? (int) $request['resource_id'] : '—' ?></td>
                    <td><?= esc($request['justification']) ?></td>
                    <td><span class="status status-<?= esc($request['status']) ?>"><?= esc(ucfirst($request['status'])) ?></span></td>
                    <td><?= esc($request['decided_at'] ?: '—') ?><?= $request['decided_by_name'] ? ' · ' . esc($request['decided_by_name']) : '' ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($isApprover): ?>
<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Waiting for a decision <small><?= count($pending) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Requester</th><th>Dataset</th><th>Table</th><th>Justification</th><th>Decision</th></tr></thead>
            <tbody>
            <?php if (! $pending): ?>
                <tr><td colspan="5" class="empty">No request is waiting.</td></tr>
            <?php endif ?>
            <?php foreach ($pending as $request): ?>
                <tr>
                    <td><?= esc($request['requester_name'] ?? 'Account removed') ?></td>
                    <td><?= esc(str_replace('_', ' ', $request['dataset'])) ?></td>
                    <td><?= $request['resource_id'] ? (int) $request['resource_id'] : '—' ?></td>
                    <td><?= esc($request['justification']) ?></td>
                    <td>
                        <?php if ((int) $request['requester_id'] === (int) $user['id']): ?>
                            <span class="muted small-note">Your own request — another approver must decide.</span>
                        <?php else: ?>
                            <form method="post" action="<?= site_url('export-approvals/' . $request['id'] . '/decide') ?>" class="inline-action">
                                <?= csrf_field() ?>
                                <input type="text" name="note" placeholder="Decision note (optional)">
                                <button class="button primary compact" name="decision" value="approve">Approve</button>
                                <button class="button danger compact" name="decision" value="reject">Reject</button>
                            </form>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
