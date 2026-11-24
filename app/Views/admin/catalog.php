<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading"><div><div class="eyebrow">SYSTEM CONFIGURATION</div><h1>Planning catalogs</h1><p class="muted">Configure offices, indicators, reporting periods, geographic units, and user accounts.</p></div></div>

<style>
.catalog-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 20px;border-bottom:1px solid var(--line);padding-bottom:10px}
.catalog-tab{border:1px solid var(--line);background:#fff;color:var(--navy);padding:9px 14px;border-radius:8px;font:inherit;font-size:13px;font-weight:650;cursor:pointer}
.catalog-tab.active{background:var(--teal);border-color:var(--teal);color:#fff}
.catalog-pane{display:none}
.catalog-pane.active{display:block}
</style>
<div class="catalog-tabs" role="tablist"><button type="button" class="catalog-tab active" data-tab="sectors" role="tab">Sectors and sub-sectors</button><button type="button" class="catalog-tab" data-tab="offices" role="tab">Offices</button><button type="button" class="catalog-tab" data-tab="indicators" role="tab">Indicators</button><button type="button" class="catalog-tab" data-tab="periods" role="tab">Reporting periods</button><button type="button" class="catalog-tab" data-tab="geography" role="tab">Geography</button><button type="button" class="catalog-tab" data-tab="users" role="tab">User accounts</button></div>

<div class="catalog-pane active" id="pane-sectors" role="tabpanel">
<section class="panel catalog"><h2>Sectors</h2><div class="table-scroll"><table><thead><tr><th>Code</th><th>Sector</th><th>Status</th></tr></thead><tbody>
<?php foreach ($sectors as $sector): ?><tr><td><code><?= esc($sector['code']) ?></code></td><td><?= esc($sector['name']) ?></td><td><?= $sector['is_active'] ? 'Active' : 'Inactive' ?></td></tr><?php endforeach ?>
</tbody></table></div></section>

<section class="panel catalog"><h2>Add sub-sector</h2><form class="admin-form" method="post" action="<?= site_url('admin/sub-sectors') ?>"><?= csrf_field() ?><label>Sector<select name="sector_id" required><?php foreach ($sectors as $sector): ?><option value="<?= $sector['id'] ?>"><?= esc($sector['name']) ?></option><?php endforeach ?></select></label><label>Sub-sector name<input name="name" maxlength="120" required placeholder="Health"></label><div class="form-actions"><button class="button primary">Add sub-sector</button></div></form><p class="muted small-note">The code is generated from the sector and name, e.g. Social Development + Health &rarr; <b>soc-health</b>.</p><h2 class="subhead">Sub-sectors <small><?= count($subsectors) ?></small></h2>
<?php if (! $subsectors): ?><p class="muted">No sub-sector has been added yet.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Code</th><th>Sub-sector</th><th>Sector</th></tr></thead><tbody>
<?php foreach ($subsectors as $subsector): ?><tr><td><code><?= esc($subsector['code']) ?></code></td><td><?= esc($subsector['name']) ?></td><td><?= esc($subsector['sector_name']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?></section>

</div>
<div class="catalog-pane" id="pane-offices" role="tabpanel">
<section class="panel catalog"><h2>Add an office</h2><form class="admin-form" method="post" action="<?= site_url('admin/offices') ?>"><?= csrf_field() ?><label>Office / agency name<input name="name" maxlength="190" required></label><label>Acronym<input name="acronym" maxlength="40"></label><label>Type<select name="office_type"><option value="provincial">Provincial office</option><option value="city">Component city</option><option value="municipal">Municipality</option><option value="partner">Partner agency</option></select></label><label>Contact email<input name="contact_email" type="email"></label><div class="form-actions"><button class="button primary">Add office</button></div></form><h2 class="subhead">Offices <small><?= count($offices) ?></small></h2>
<?php if (! $offices): ?><p class="muted">No offices have been entered yet.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Acronym</th><th>Office</th><th>Type</th><th>Contact</th></tr></thead><tbody>
<?php foreach ($offices as $office): ?><tr><td><code><?= esc($office['acronym'] ?: '—') ?></code></td><td><?= esc($office['name']) ?></td><td><?= esc($office['office_type']) ?></td><td><?= esc($office['contact_email'] ?: '—') ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?></section>

</div>
<div class="catalog-pane" id="pane-indicators" role="tabpanel">
<section class="panel catalog"><h2>Add an indicator</h2><form class="admin-form" method="post" action="<?= site_url('admin/indicators') ?>"><?= csrf_field() ?><label>Sector<select name="sector_id" required><?php foreach ($sectors as $sector): ?><option value="<?= $sector['id'] ?>"><?= esc($sector['name']) ?></option><?php endforeach ?></select></label><label>Sub-sector<select name="sub_sector_id"><option value="">No sub-sector</option><?php foreach ($subsectors as $subsector): ?><option value="<?= $subsector['id'] ?>"><?= esc($subsector['sector_name'].' · '. $subsector['name']) ?></option><?php endforeach ?></select></label><label>Indicator code<input name="code" maxlength="64" required></label><label>Indicator name<input name="name" maxlength="200" required></label><label>Unit<input name="unit" maxlength="80" required placeholder="percent, persons, hectares, PHP"></label><label>Assigned office<select name="office_id" required><?php foreach ($offices as $office): ?><option value="<?= $office['id'] ?>"><?= esc($office['name']) ?></option><?php endforeach ?></select></label><label>Default classification<select name="classification"><option>public</option><option selected>internal</option><option>confidential</option><option>restricted</option></select></label><label>Submission due day<input name="due_day" type="number" min="1" max="31"></label><label>Minimum allowed value<input name="minimum_value" type="number" step="any"></label><label>Maximum allowed value<input name="maximum_value" type="number" step="any"></label><label class="wide">Definition<textarea name="definition" rows="2" required></textarea></label><label class="wide">Computation method<textarea name="computation_method" rows="2"></textarea></label><div class="form-actions"><button class="button primary">Add indicator and office assignment</button></div></form></section>



<section class="panel catalog"><h2>Indicators <small><?= count($indicators) ?> shown</small></h2><div class="table-scroll"><table><thead><tr><th>Code</th><th>Indicator</th><th>Sector</th><th>Unit</th><th>Active</th></tr></thead><tbody><?php foreach ($indicators as $item): ?><tr><td><?= esc($item['code']) ?></td><td><?= esc($item['name']) ?></td><td><?= esc($item['sector_name']) ?></td><td><?= esc($item['unit']) ?></td><td><?= $item['is_active'] ? 'Yes' : 'No' ?></td></tr><?php endforeach ?></tbody></table></div></section>
<section class="panel catalog"><h2>Assign an indicator to an office</h2><form class="admin-form" method="post" action="<?= site_url('admin/assignments') ?>"><?= csrf_field() ?><label>Indicator<select name="indicator_id" required><?php foreach ($indicators as $item): ?><option value="<?= $item['id'] ?>"><?= esc($item['code'].' · '.$item['name']) ?></option><?php endforeach ?></select></label><label>Office<select name="office_id" required><?php foreach ($offices as $office): ?><option value="<?= $office['id'] ?>"><?= esc($office['name']) ?></option><?php endforeach ?></select></label><label>Data steward<select name="data_steward_id"><option value="">Not assigned</option><?php foreach ($users as $account): ?><option value="<?= $account['id'] ?>"><?= esc($account['full_name']) ?></option><?php endforeach ?></select></label><label>Alternate steward<select name="alternate_steward_id"><option value="">Not assigned</option><?php foreach ($users as $account): ?><option value="<?= $account['id'] ?>"><?= esc($account['full_name']) ?></option><?php endforeach ?></select></label><label>Due day<input name="due_day" type="number" min="1" max="31"></label><div class="form-actions"><button class="button primary">Save assignment</button></div></form>
<h2 class="subhead">Indicator office assignments <small><?= count($assignments) ?></small></h2>
<?php if (! $assignments): ?><p class="muted">No indicator has been assigned to an office yet.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Indicator</th><th>Office</th><th>Data steward</th><th>Due day</th></tr></thead><tbody>
<?php foreach ($assignments as $assignment): ?><tr><td><?= esc($assignment['indicator_code']) ?><small><?= esc($assignment['indicator_name']) ?></small></td><td><?= esc($assignment['office_name']) ?></td><td><?= esc($assignment['steward_name'] ?? '—') ?></td><td><?= esc($assignment['due_day'] ?: '—') ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?></section>

</div>
<div class="catalog-pane" id="pane-periods" role="tabpanel">
<section class="panel catalog"><h2>Add reporting period</h2><form class="admin-form" method="post" action="<?= site_url('admin/periods') ?>"><?= csrf_field() ?><label>Period label<input name="label" maxlength="80" required placeholder="2026 Annual"></label><label>Type<select name="period_type"><option>annual</option><option>quarterly</option><option>monthly</option><option>one_time</option></select></label><label>Starts on<input name="starts_on" type="date" required></label><label>Ends on<input name="ends_on" type="date" required></label><label>Submission due date<input name="due_on" type="date"></label><div class="form-actions"><button class="button primary">Add reporting period</button></div></form><h2 class="subhead">Reporting periods <small><?= count($periods) ?></small></h2>
<?php if (! $periods): ?><p class="muted">No reporting period has been added yet.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Period</th><th>Type</th><th>Starts</th><th>Ends</th><th>Due</th><th>Status</th></tr></thead><tbody>
<?php foreach ($periods as $period): ?><tr><td><?= esc($period['label']) ?></td><td><?= esc($period['period_type']) ?></td><td><?= esc($period['starts_on']) ?></td><td><?= esc($period['ends_on']) ?></td><td><?= esc($period['due_on'] ?: '—') ?></td><td><?= $period['is_open'] ? 'Open' : 'Closed' ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?></section>

</div>
<div class="catalog-pane" id="pane-geography" role="tabpanel">
<section class="panel catalog"><h2>Add geographic unit</h2><form class="admin-form" method="post" action="<?= site_url('admin/geographies') ?>"><?= csrf_field() ?><label>Name<input name="name" maxlength="160" required></label><label>Level<select name="level"><option>province</option><option>city</option><option>municipality</option><option>barangay</option><option>other</option></select></label><label>PSGC code<input name="psgc_code" maxlength="20"></label><label>Parent unit<select name="parent_id"><option value="">No parent</option><?php foreach ($geographies as $geo): ?><option value="<?= $geo['id'] ?>"><?= esc($geo['name'].' · '.$geo['level']) ?></option><?php endforeach ?></select></label><div class="form-actions"><button class="button primary">Add geographic unit</button></div></form>
<h2 class="subhead">Geographic units <small><?= count($geographies) ?></small></h2>
<?php if (! $geographies): ?><p class="muted">No geographic unit has been added yet.</p><?php else: ?>
<?php $parents = array_column($geographies, 'name', 'id'); ?>
<div class="table-scroll"><table><thead><tr><th>Name</th><th>Level</th><th>PSGC code</th><th>Parent</th><th>Status</th></tr></thead><tbody>
<?php foreach ($geographies as $geo): ?><tr><td><?= esc($geo['name']) ?></td><td><?= esc(ucfirst($geo['level'])) ?></td><td><?= esc($geo['psgc_code'] ?: '—') ?></td><td><?= esc($parents[$geo['parent_id']] ?? '—') ?></td><td><?= $geo['is_active'] ? 'Active' : 'Inactive' ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?></section>

</div>
<div class="catalog-pane" id="pane-users" role="tabpanel">
<section class="panel catalog"><h2>Create user account</h2><p class="muted">Initial passwords must be at least 8 characters and are changed by the user at first sign-in.</p><form class="admin-form" method="post" action="<?= site_url('admin/users') ?>"><?= csrf_field() ?><label>Full name<input name="full_name" maxlength="160" required></label><label>Email (optional)<input name="email" type="email" maxlength="190"></label><label>Role<select name="role"><option>office_submitter</option><option>office_data_steward</option><option>ppdo_reviewer</option><option>ppdo_approver</option><option>ppdo_administrator</option><option>executive_read_only</option><option>public_viewer</option><option>data_protection_officer</option><option>system_administrator</option></select></label><label>Assigned office<select name="office_id"><option value="">No office</option><?php foreach ($offices as $office): ?><option value="<?= $office['id'] ?>"><?= esc($office['name']) ?></option><?php endforeach ?></select></label><label>Temporary password<input name="password" type="password" minlength="8" required autocomplete="new-password"></label><div class="form-actions"><button class="button primary">Create account</button></div></form><h2 class="subhead">User accounts <small><?= count($users) ?></small></h2><div class="table-scroll"><table><thead><tr><th>Account</th><th>Role and office</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($users as $account): ?><tr><td><?= esc($account['full_name']) ?><small><?= esc($account['email']) ?></small></td><td><form class="inline-assignment" method="post" action="<?= site_url('admin/users/'.$account['id'].'/update') ?>"><?= csrf_field() ?><select name="role" aria-label="Role"><?php foreach ($roles as $roleOption): ?><option value="<?= esc($roleOption, 'attr') ?>"<?= $roleOption === $account['role'] ? ' selected' : '' ?>><?= esc(str_replace('_',' ',$roleOption)) ?></option><?php endforeach ?></select><select name="office_id" aria-label="Office"><option value="">No office</option><?php foreach ($offices as $office): ?><option value="<?= $office['id'] ?>"<?= (int) $account['office_id'] === (int) $office['id'] ? ' selected' : '' ?>><?= esc($office['name']) ?></option><?php endforeach ?></select><button class="button secondary compact">Save</button></form></td><td><?= $account['is_active'] ? 'Active' : 'Inactive' ?></td><td><?php if ((int)$account['id'] !== (int)$user['id']): ?><form method="post" action="<?= site_url('admin/users/'.$account['id'].'/toggle') ?>"><?= csrf_field() ?><button class="button secondary compact"><?= $account['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php else: ?>Current account<?php endif ?></td></tr><?php endforeach ?></tbody></table></div></section>

</div>

<script>
(function () {
  const tabs = document.querySelectorAll('.catalog-tab');
  const panes = document.querySelectorAll('.catalog-pane');
  function show(id) {
    tabs.forEach(function (tab) { tab.classList.toggle('active', tab.dataset.tab === id); });
    panes.forEach(function (pane) { pane.classList.toggle('active', pane.id === 'pane-' + id); });
    history.replaceState(null, '', '#' + id);
  }
  tabs.forEach(function (tab) { tab.addEventListener('click', function () { show(tab.dataset.tab); }); });
  if (location.hash) {
    const id = location.hash.slice(1);
    if (document.getElementById('pane-' + id)) show(id);
  }
})();
</script>
<?= $this->endSection() ?>
