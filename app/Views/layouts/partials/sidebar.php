<?php
/**
 * ========================================================================
 * FILE:        layouts/partials/sidebar.php
 * PROJECT:     BPDD - Basilan Provincial Development Data Bank
 * DESCRIPTION: The sidebar every authenticated page gets from
 *              layouts/main.php - brand, menu search, the BPDD menu, and a
 *              footer with Change Password, Log Out and the signed-in user.
 *              Same markup and styling as PENMS's sidebar
 *              (layouts/partials/sidebar_style.php).
 *
 *              Add or reorder pages in $menu below, once, for all pages.
 * LOCATION:    app/Views/layouts/partials/
 * ========================================================================
 */

$sbUser  = session()->get('bpdd_user') ?? [];
$sbRole  = (string) ($sbUser['role'] ?? '');
$sbName  = (string) ($sbUser['name'] ?? 'Guest User');
$sbEmail = (string) ($sbUser['email'] ?? '');
$sbLabel = str_replace('_', ' ', $sbRole);

$currentPath = trim((string) service('request')->getUri()->getRoutePath(), '/');
$isActive    = static fn (string $path): string => $currentPath === $path ? 'active' : '';

$canEnterData = in_array($sbRole, ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true);
$isAdmin      = in_array($sbRole, ['system_administrator', 'ppdo_administrator'], true);
$canReview    = in_array($sbRole, ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true);
$isDataProtection = in_array($sbRole, ['system_administrator', 'data_protection_officer'], true);

$menu = [
    'Overview' => [
        'dashboard' => ['Overview', 'fa-gauge-high'],
    ],
];

$dataEntry = [];
if ($canEnterData) {
    $dataEntry = [
        'observations/new' => ['Enter data', 'fa-square-plus'],
        'data-forms'       => ['Data tables', 'fa-table'],
        'projects'         => ['Projects', 'fa-diagram-project'],
    ];
}
if ($isAdmin) {
    $dataEntry['admin/maps'] = ['Maps', 'fa-map'];
}
$dataEntry['data'] = ['Import / export', 'fa-file-arrow-up'];
$menu['Data entry'] = $dataEntry;

$menu['Data library'] = [
    'observations' => ['Indicator data', 'fa-chart-column'],
    'data-tables'  => ['Published tables', 'fa-book-open'],
];

$reports = [];
if ($isAdmin || $canReview) {
    $reports['summary-report'] = ['Summary report', 'fa-file-lines'];
    $reports['submission-progress'] = ['Submission progress', 'fa-list-check'];
}
if ($isAdmin) {
    $reports['admin/table-report'] = ['Data register report', 'fa-table-list'];
}
if ($reports !== []) {
    $menu['Reports'] = $reports;
}

$reviews = [];
if ($canReview) {
    $reviews['data-forms/review'] = ['Data reviews', 'fa-clipboard-check'];
}
$reviews['export-approvals'] = ['Export approvals', 'fa-file-signature'];
$menu['Reviews and approvals'] = $reviews;

if ($isAdmin) {
    $menu['Data configuration'] = [
        'admin/catalog'    => ['Catalogs and offices', 'fa-list-check'],
        'admin/data-forms' => ['Table register', 'fa-table'],
        'admin/geo-map'    => ['Geography map', 'fa-map-location-dot'],
        'admin/tags'       => ['Cross-cutting tags', 'fa-tags'],
    ];
    $menu['System administration'] = [
        'admin/users' => ['User accounts', 'fa-users'],
    ];
    if ($sbRole === 'system_administrator') {
        $menu['System administration']['admin/mail'] = ['Mail queue', 'fa-envelope'];
        $menu['System administration']['admin/backups'] = ['Backups', 'fa-database'];
    }
}

$menu['Help'] = [
    'presentation' => ['Presentation', 'fa-person-chalkboard'],
    'user-guide' => ['User guide', 'fa-book-open'],
];

if ($isDataProtection) {
    $menu['Data protection'] = [
        'restricted-data' => ['Restricted data', 'fa-lock'],
        'admin/audit'     => ['Audit log', 'fa-clipboard-list'],
    ];
}
if ($isAdmin || $canReview) {
    $menu['Overview']['data-dashboard'] = ['Data dashboard', 'fa-chart-pie'];
}

$isActiveFor = static function (string $path) use ($currentPath): string {
    if ($path === 'observations') {
        return str_starts_with($currentPath, 'observations') && ! str_starts_with($currentPath, 'observations/new') ? 'active' : '';
    }

    if ($path === 'data-forms/review') {
        return str_starts_with($currentPath, 'data-forms/review') ? 'active' : '';
    }

    if ($path === 'projects') {
        return str_starts_with($currentPath, 'projects') ? 'active' : '';
    }

    if ($path === 'data-forms') {
        return str_starts_with($currentPath, 'data-forms') && ! str_starts_with($currentPath, 'data-forms/review') ? 'active' : '';
    }

    if ($path === 'export-approvals') {
        return str_starts_with($currentPath, 'export-approvals') ? 'active' : '';
    }

    if ($path === 'data-tables') {
        return str_starts_with($currentPath, 'data-tables') ? 'active' : '';
    }

    if ($path === 'data') {
        return str_starts_with($currentPath, 'data') && ! str_starts_with($currentPath, 'data-forms') && ! str_starts_with($currentPath, 'data-tables') && ! str_starts_with($currentPath, 'export-approvals') ? 'active' : '';
    }

    if ($path === 'admin/data-forms') {
        return str_starts_with($currentPath, 'admin/data-forms') ? 'active' : '';
    }

    if ($path === 'restricted-data') {
        return str_starts_with($currentPath, 'restricted-data') ? 'active' : '';
    }

    if ($path === 'admin/mail') {
        return str_starts_with($currentPath, 'admin/mail') ? 'active' : '';
    }

    if ($path === 'admin/audit') {
        return str_starts_with($currentPath, 'admin/audit') ? 'active' : '';
    }

    if ($path === 'admin/backups') {
        return str_starts_with($currentPath, 'admin/backups') ? 'active' : '';
    }

    if ($path === 'admin/table-report') {
        return str_starts_with($currentPath, 'admin/table-report') ? 'active' : '';
    }

    if ($path === 'admin/geo-map') {
        return str_starts_with($currentPath, 'admin/geo-map') ? 'active' : '';
    }

    if ($path === 'admin/maps') {
        return str_starts_with($currentPath, 'admin/maps') ? 'active' : '';
    }

    if ($path === 'admin/users') {
        return str_starts_with($currentPath, 'admin/users') ? 'active' : '';
    }

    if ($path === 'admin/tags') {
        return str_starts_with($currentPath, 'admin/tags') ? 'active' : '';
    }

    if ($path === 'admin/catalog') {
        return str_starts_with($currentPath, 'admin/') && ! str_starts_with($currentPath, 'admin/data-forms') && ! str_starts_with($currentPath, 'admin/tags') && ! str_starts_with($currentPath, 'admin/geo-map') && ! str_starts_with($currentPath, 'admin/maps') && ! str_starts_with($currentPath, 'admin/table-report') && ! str_starts_with($currentPath, 'admin/users') && ! str_starts_with($currentPath, 'admin/backups') && ! str_starts_with($currentPath, 'admin/audit') && ! str_starts_with($currentPath, 'admin/mail') ? 'active' : '';
    }

    return $currentPath === $path ? 'active' : '';
};
?>
<aside class="main-sidebar sb-modern">

  <!-- Brand -->
  <div class="sb-brand">
    <a href="<?= base_url('dashboard') ?>" class="sb-brand-link" title="BPDD">
      <span class="sb-logo">
        <img src="<?= base_url('img/seal_128x128.png') ?>" alt="Province of Basilan Seal">
      </span>
      <span class="sb-brand-text">
        <small>Province of Basilan</small>
        <strong>BPDD</strong>
      </span>
    </a>
    <button type="button" class="sb-collapse" data-widget="pushmenu" aria-label="Collapse sidebar" title="Collapse sidebar">
      <i class="fas fa-angle-double-left"></i>
    </button>
  </div>

  <div class="sidebar">
    <!-- Sidebar Search -->
    <div class="sb-search">
      <button class="sb-search-btn" type="button" id="menuSearchBtn" aria-label="Search menu">
        <i class="fas fa-search"></i>
      </button>
      <input class="sb-search-input" type="search" id="menuSearchInput"
             placeholder="Search menu..." aria-label="Search Menu"
             autocomplete="off">
    </div>

    <!-- Navigation Menu -->
    <nav>
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="true" id="sidebarMenu">
        <?php foreach ($menu as $heading => $pages): ?>
          <li class="nav-header text-uppercase text-muted"><?= esc($heading) ?></li>

          <?php foreach ($pages as $path => [$label, $icon]): ?>
            <li class="nav-item">
              <a href="<?= base_url($path) ?>" class="nav-link <?= $isActiveFor($path) ?>">
                <i class="nav-icon fa-solid <?= $icon ?>"></i>
                <p><?= esc($label) ?></p>
              </a>
            </li>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>

  <!-- Footer: account links, Log Out and the signed-in user -->
  <div class="sb-footer">
    <ul class="sb-footer-nav">
      <li>
        <a href="<?= base_url('account/password') ?>" class="<?= str_starts_with($currentPath, 'account/password') ? 'sb-current' : '' ?>" title="Change My Password">
          <i class="fas fa-key"></i><span>Change My Password</span>
        </a>
      </li>
      <li>
        <form method="post" action="<?= base_url('logout') ?>">
          <?= csrf_field() ?>
          <button type="submit" class="sb-logout" title="Log Out">
            <i class="fas fa-sign-out-alt"></i><span>Log Out</span>
          </button>
        </form>
      </li>
    </ul>

    <div class="sb-user">
      <span class="sb-avatar"><?= esc(strtoupper(mb_substr($sbName, 0, 1))) ?></span>
      <div class="sb-user-info">
        <a href="<?= base_url('dashboard') ?>"><?= esc($sbName) ?></a>
        <span title="<?= esc($sbEmail, 'attr') ?>"><?= esc(ucwords($sbLabel)) ?></span>
      </div>
    </div>
  </div>
</aside>
