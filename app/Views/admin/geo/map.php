<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRATION</div>
        <h1>Geography map</h1>
        <p class="muted">Import the PSGC register as CSV, or boundaries as GeoJSON. Units with a shape appear on the map.</p>
    </div>
    <a class="button secondary" href="<?= site_url('admin/geo-map/template.csv') ?>">Download CSV template</a>
</div>

<style>
    .geo-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 20px;border-bottom:1px solid var(--line);padding-bottom:10px}
    .geo-tab{border:1px solid var(--line);background:#fff;color:var(--navy);padding:9px 14px;border-radius:8px;font:inherit;font-size:13px;font-weight:650;cursor:pointer}
    .geo-tab.active{background:var(--teal);border-color:var(--teal);color:#fff}
    .geo-pane{display:none}
    .geo-pane.active{display:block}
    .geo-pane .panel{margin-bottom:16px}
</style><div class="geo-tabs" role="tablist">
    <button type="button" class="geo-tab active" data-tab="map" role="tab">Map</button>
    <button type="button" class="geo-tab" data-tab="units" role="tab">Geographic units</button>
    <button type="button" class="geo-tab" data-tab="manage" role="tab">Add or import</button>
</div>

<div class="geo-pane active" id="pane-map" role="tabpanel"><section class="panel">
    <h2>Boundaries <small><?= number_format($withGeometry) ?> of <?= number_format(count($units)) ?> units drawn</small></h2>
    <?php if ($withGeometry === 0): ?>
        <p class="muted">No unit has a boundary yet. Import a GeoJSON file to draw the map.</p>
    <?php endif ?>
    <div class="geo-map-wrap">
        <svg id="geo-map-svg" viewBox="0 0 900 520" role="img" aria-label="Map of imported geographic boundaries"></svg>
        <div id="geo-map-info" class="geo-map-info">Click a boundary to see the unit.</div>
    </div>
</section>

</div>

<div class="geo-pane" id="pane-units" role="tabpanel"><section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Geographic units <small><?= count($units) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Name</th><th>Level</th><th>PSGC</th><th>Parent</th><th>Boundary</th></tr></thead>
            <tbody>
            <?php if (! $units): ?>
                <tr><td colspan="5" class="empty">No geographic unit is recorded.</td></tr>
            <?php endif ?>
            <?php $byId = array_column($units, 'name', 'id'); ?>
            <?php foreach ($units as $unit): ?>
                <tr>
                    <td><?= esc($unit['name']) ?></td>
                    <td><?= esc(ucfirst($unit['level'])) ?></td>
                    <td><?= esc($unit['psgc_code'] ?: '—') ?></td>
                    <td><?= esc($byId[$unit['parent_id']] ?? '—') ?></td>
                    <td><?= $unit['geometry_json'] ? 'Drawn' : 'No shape' ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

</div>

<div class="geo-pane" id="pane-manage" role="tabpanel"><section class="panel">
    <h2>Add a city or municipality</h2>
    <p class="muted small-note">Use this for a single unit. For a whole province, import the official PSGC CSV or GeoJSON above; adding the same PSGC code twice is refused.</p>
    <form method="post" action="<?= site_url('admin/geo-map/units') ?>" class="admin-form">
        <?= csrf_field() ?>
        <label>Name
            <input type="text" name="name" maxlength="160" required placeholder="Isabela City">
        </label>
        <label>Level
            <select name="level" required>
                <option value="city">City</option>
                <option value="municipality">Municipality</option>
                <option value="barangay">Barangay</option>
                <option value="province">Province</option>
            </select>
        </label>
        <label>PSGC code (optional)
            <input type="text" name="psgc_code" maxlength="20" placeholder="150701000">
        </label>
        <label>Parent unit
            <select name="parent_id">
                <option value="">No parent</option>
                <?php foreach ($units as $unit): ?>
                    <option value="<?= (int) $unit['id'] ?>"><?= esc($unit['name'] . ' · ' . $unit['level']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <div class="form-actions">
            <button class="button primary">Add geographic unit</button>
        </div>
    </form>
</section>


<section class="panel">
    <h2>Import geography</h2>
    <form method="post" action="<?= site_url('admin/geo-map/import') ?>" enctype="multipart/form-data" class="admin-form">
        <?= csrf_field() ?>
        <label class="wide">File
            <input type="file" name="sheet" accept=".csv,.json,.geojson" required>
        </label>
        <p class="muted small-note" style="grid-column:1/-1">
            CSV columns: <code>psgc_code,name,level,parent_psgc</code> (levels: region, province, city, municipality, barangay, district).
            GeoJSON: a FeatureCollection whose features have <code>properties.name</code>, <code>properties.level</code>, optional
            <code>properties.psgc_code</code> and <code>properties.parent_psgc</code>, plus a Polygon or MultiPolygon geometry.
            Importing the same PSGC code updates the unit instead of duplicating it.
        </p>
        <div class="form-actions">
            <button class="button primary">Import geography</button>
        </div>
    </form>
</section>

</div>

<script>
(function () {
    const tabs = document.querySelectorAll('.geo-tab');
    const panes = document.querySelectorAll('.geo-pane');
    function show(id) {
        tabs.forEach(function (tab) { tab.classList.toggle('active', tab.dataset.tab === id); });
        panes.forEach(function (pane) { pane.classList.toggle('active', pane.id === 'pane-' + id); });
        history.replaceState(null, '', '#' + id);
    }
    tabs.forEach(function (tab) { tab.addEventListener('click', function () { show(tab.dataset.tab); }); });
    if (location.hash && document.getElementById('pane-' + location.hash.slice(1))) {
        show(location.hash.slice(1));
    }
})();
</script><style>
    .geo-map-wrap { position: relative; margin: 0 20px 20px; background: #eef4f8; border: 1px solid #dbe5ec; border-radius: 12px; overflow: hidden; }
    #geo-map-svg { display: block; width: 100%; height: 520px; }
    #geo-map-svg path { cursor: pointer; transition: fill-opacity .12s ease; }
    #geo-map-svg path:hover { fill-opacity: .75; }
    .geo-map-info { position: absolute; left: 14px; bottom: 14px; background: #fff; border: 1px solid #d7e0e8; border-radius: 10px; padding: 10px 12px; font-size: 13px; max-width: 340px; box-shadow: 0 6px 18px rgba(15, 23, 42, .12); }
    .geo-map-info strong { display: block; margin-bottom: 2px; }
</style>
<script>
(function () {
    const svg = document.getElementById('geo-map-svg');
    const info = document.getElementById('geo-map-info');
    const obsUrl = <?= json_encode(site_url('observations')) ?>;
    const colors = { region: '#7c3aed', province: '#b91c1c', city: '#0f766e', municipality: '#1d4ed8', barangay: '#64748b', district: '#b45309' };

    function eachPolygon(geometry, callback) {
        if (!geometry || !geometry.coordinates) return;
        if (geometry.type === 'Polygon') callback(geometry.coordinates);
        if (geometry.type === 'MultiPolygon') geometry.coordinates.forEach(callback);
    }
    function walk(coords, callback) {
        if (typeof coords[0] === 'number') { callback(coords[0], coords[1]); return; }
        coords.forEach(function (part) { walk(part, callback); });
    }

    fetch(<?= json_encode(site_url('admin/geo-map/units.geojson')) ?>, { headers: { 'Accept': 'application/json' } })
        .then(function (response) { return response.json(); })
        .then(function (collection) {
            const features = (collection.features || []).filter(function (feature) {
                return feature.geometry && ['Polygon', 'MultiPolygon'].indexOf(feature.geometry.type) !== -1;
            });
            if (!features.length) return;

            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            features.forEach(function (feature) {
                eachPolygon(feature.geometry, function (polygon) {
                    polygon.forEach(function (ring) { walk(ring, function (x, y) {
                        if (x < minX) minX = x; if (x > maxX) maxX = x;
                        if (y < minY) minY = y; if (y > maxY) maxY = y;
                    }); });
                });
            });
            if (!isFinite(minX)) return;

            const width = 900, height = 520, pad = 24;
            const spanX = (maxX - minX) || 1, spanY = (maxY - minY) || 1;
            const scale = Math.min((width - pad * 2) / spanX, (height - pad * 2) / spanY);
            const project = function (point) {
                const x = pad + (point[0] - minX) * scale;
                const y = height - pad - (point[1] - minY) * scale;
                return [Math.round(x * 10) / 10, Math.round(y * 10) / 10];
            };
            const ringPath = function (ring) {
                return ring.map(function (point, index) {
                    const p = project(point);
                    return (index === 0 ? 'M' : 'L') + p[0] + ',' + p[1];
                }).join(' ') + ' Z';
            };

            features.forEach(function (feature) {
                let pathData = '';
                eachPolygon(feature.geometry, function (polygon) {
                    polygon.forEach(function (ring) { pathData += ringPath(ring) + ' '; });
                });
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', pathData.trim());
                const level = feature.properties.level || 'province';
                path.setAttribute('fill', colors[level] || '#64748b');
                path.setAttribute('fill-opacity', '0.45');
                path.setAttribute('stroke', '#0f172a');
                path.setAttribute('stroke-width', '1');
                const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
                title.textContent = feature.properties.name + ' (' + level + ')';
                path.appendChild(title);
                path.addEventListener('click', function () {
                    info.innerHTML = '';
                    const strong = document.createElement('strong');
                    strong.textContent = feature.properties.name;
                    info.appendChild(strong);
                    const line = document.createElement('div');
                    line.textContent = 'Level: ' + level + (feature.properties.psgc_code ? ' · PSGC ' + feature.properties.psgc_code : '');
                    info.appendChild(line);
                    const link = document.createElement('a');
                    link.href = obsUrl + '?geographic_unit_id=' + feature.properties.id;
                    link.textContent = 'Open observations for this unit →';
                    link.style.display = 'block';
                    link.style.marginTop = '6px';
                    info.appendChild(link);
                });
                svg.appendChild(path);
            });
        })
        .catch(function () {
            info.textContent = 'The boundaries could not be loaded.';
        });
})();
</script>

<?= $this->endSection() ?>
