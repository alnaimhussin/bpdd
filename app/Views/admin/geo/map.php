<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<div class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRATION</div>
        <h1>Geography map</h1>
        <p class="muted">Import the PSGC register as CSV, or boundaries as GeoJSON. Units with a shape appear on the OpenStreetMap basemap.</p>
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
        <div id="geo-map" role="img" aria-label="OpenStreetMap with imported geographic boundaries"></div>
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

<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script>
(function () {
    const tabs = document.querySelectorAll('.geo-tab');
    const panes = document.querySelectorAll('.geo-pane');
    function show(id) {
        tabs.forEach(function (tab) { tab.classList.toggle('active', tab.dataset.tab === id); });
        panes.forEach(function (pane) { pane.classList.toggle('active', pane.id === 'pane-' + id); });
        history.replaceState(null, '', '#' + id);
        if (id === 'map' && window.bpddGeoMap) { setTimeout(function () { window.bpddGeoMap.invalidateSize(); }, 60); }
    }
    tabs.forEach(function (tab) { tab.addEventListener('click', function () { show(tab.dataset.tab); }); });
    if (location.hash && document.getElementById('pane-' + location.hash.slice(1))) {
        show(location.hash.slice(1));
    }
})();
</script><style>
    .geo-map-wrap { position: relative; margin: 0 20px 20px; background: #eef4f8; border: 1px solid #dbe5ec; border-radius: 12px; overflow: hidden; }
    #geo-map { width: 100%; height: 560px; background: #e8eef3; }
    .leaflet-container { font-family: inherit; }
    .geo-map-info { position: absolute; left: 14px; bottom: 14px; z-index: 600; background: #fff; border: 1px solid #d7e0e8; border-radius: 10px; padding: 10px 12px; font-size: 13px; max-width: 340px; box-shadow: 0 6px 18px rgba(15, 23, 42, .12); }
    .geo-map-info strong { display: block; margin-bottom: 2px; }
</style>
<script>
(function () {
    const el = document.getElementById('geo-map');
    const info = document.getElementById('geo-map-info');
    if (!el || !window.L) {
        if (info) info.textContent = 'The map library could not be loaded.';
        return;
    }

    const obsUrl = <?= json_encode(site_url('observations')) ?>;
    const colors = { region: '#7c3aed', province: '#b91c1c', city: '#0f766e', municipality: '#1d4ed8', barangay: '#64748b', district: '#b45309' };
    const map = L.map(el, { scrollWheelZoom: true, minZoom: 5 }).setView([6.55, 122.05], 9);
    window.bpddGeoMap = map;

    const osmAttribution = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
    const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png?v=20261124', {
        maxZoom: 16,
        attribution: osmAttribution
    });
    let osmErrors = 0;
    let tileFallback = false;
    osm.on('tileerror', function () {
        osmErrors++;
        if (!tileFallback && osmErrors >= 2) {
            tileFallback = true;
            map.removeLayer(osm);
            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                subdomains: 'abcd',
                maxZoom: 20,
                attribution: osmAttribution + ' &copy; <a href="https://carto.com/attributions" target="_blank" rel="noopener">CARTO</a>'
            }).addTo(map);
        }
    });
    osm.addTo(map);

    function style(feature) {
        const level = feature.properties.level || 'province';
        return { color: '#0f172a', weight: 1, fillColor: colors[level] || '#64748b', fillOpacity: 0.35 };
    }

    function showInfo(feature) {
        const level = feature.properties.level || 'province';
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
    }

    fetch(<?= json_encode(site_url('admin/geo-map/units.geojson')) ?>, { headers: { 'Accept': 'application/json' } })
        .then(function (response) { return response.json(); })
        .then(function (collection) {
            const features = (collection.features || []).filter(function (feature) {
                return feature.geometry && ['Polygon', 'MultiPolygon'].indexOf(feature.geometry.type) !== -1;
            });
            if (!features.length) {
                return;
            }
            const boundaries = L.geoJSON(collection, {
                style: style,
                onEachFeature: function (feature, layer) {
                    const level = feature.properties.level || 'province';
                    layer.bindTooltip(feature.properties.name + ' (' + level + ')', { sticky: true });
                    layer.on('click', function () { showInfo(feature); });
                    layer.on('mouseover', function () { layer.setStyle({ weight: 2, fillOpacity: 0.55 }); });
                    layer.on('mouseout', function () { layer.setStyle(style(feature)); });
                }
            }).addTo(map);
            const bounds = boundaries.getBounds();
            if (bounds.isValid()) {
                map.fitBounds(bounds.pad(0.03));
            }
        })
        .catch(function () {
            info.textContent = 'The boundaries could not be loaded.';
        });
})();
</script>

<?= $this->endSection() ?>
