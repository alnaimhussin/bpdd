<?php
$user = $user ?? [];
$title = $title ?? 'BPDD';
$path = trim((string) service('request')->getUri()->getRoutePath(), '/');
$canEnterData = in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true);
$headerIcon = $path === 'dashboard' ? 'fa-gauge-high' : (str_starts_with($path, 'observations') ? 'fa-chart-column' : (str_starts_with($path, 'data') ? 'fa-file-arrow-up' : (str_starts_with($path, 'admin') ? 'fa-list-check' : 'fa-key')));
$items = [
    'Planning' => [
        ['dashboard', 'Overview', 'fa-gauge-high'],
        ['observations', 'Indicator data', 'fa-chart-column'],
    ],
    'Data services' => [
        ['data', 'Import / export', 'fa-file-arrow-up'],
    ],
];
if (in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true)) {
    array_splice($items['Planning'], 2, 0, [['observations/new', 'Enter data', 'fa-square-plus']]);
}
if (in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true)) {
    $items['Administration'] = [['admin/catalog', 'Catalogs and offices', 'fa-list-check']];
}
$roleLabel = ucwords(str_replace('_', ' ', (string) ($user['role'] ?? '')));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Basilan Provincial Development Data Bank">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-token-value" content="<?= csrf_hash() ?>">
    <title><?= esc($title) ?> - BPDD</title>
    <link rel="icon" href="<?= base_url('img/seal_128x128.png') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font/source-sans-pro.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/solid.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/admin-lte/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
      :root{--bpdd-red:#991b1b;--bpdd-red-dark:#450a0a;--bpdd-accent:#f87171}
      body{font-family:'Source Sans Pro',Arial,sans-serif;background:#f4f6f9}
      .main-header.navbar{background:linear-gradient(110deg,#450a0a,#7f1d1d 58%,#991b1b);border:0;min-height:58px;padding:.35rem .75rem}
      .main-header .nav-link{color:#fff!important}.bpdd-top-brand{display:flex;align-items:center;gap:10px;min-width:0;color:#fff;margin-left:8px}
      .bpdd-top-brand img{width:38px;height:38px;border-radius:50%;background:#fff;padding:2px;object-fit:contain;flex:none}
      .bpdd-top-brand small{display:block;font-size:11px;line-height:1.2;color:#f1caca}.bpdd-top-brand strong{display:block;font-size:16px;line-height:1.2;color:#fff}
      .bpdd-top-meta{margin-left:auto;color:#f7dede;font-size:12px;padding:0 10px;white-space:nowrap}
      .content-wrapper{background:#f4f6f9;min-height:calc(100vh - 110px);padding-bottom:58px}
      .content-header-pro{background:#fff;padding:18px 24px 0;border-bottom:1px solid #e5e7eb;margin-bottom:18px}
      .content-header-inner{display:flex;align-items:center;justify-content:space-between;gap:18px;max-width:1500px;margin:auto;padding-bottom:16px}
      .header-title-section{display:flex;align-items:center;gap:13px;min-width:0}.header-icon-circle{width:42px;height:42px;border-radius:12px;background:#fef2f2;color:var(--bpdd-red);display:grid;place-items:center;font-size:17px;flex:none}
      .header-title-wrap h1{font-size:22px;font-weight:700;color:#1f2937;margin:0;line-height:1.2}.header-subtitle{font-size:12px;color:#77818d;margin:4px 0 0}
      .header-breadcrumb{font-size:12px;color:#77818d;white-space:nowrap}.breadcrumb-clean{list-style:none;display:flex;gap:8px;margin:0;padding:0}.breadcrumb-clean li+li:before{content:'›';margin-right:8px;color:#c0c5cb}.breadcrumb-clean a{color:var(--bpdd-red);text-decoration:none}.header-bottom-line{height:3px;width:56px;background:var(--bpdd-red);margin-left:max(0px,calc((100% - 1500px)/2))}
      .content{padding:0 18px}.container-fluid{max-width:1500px;padding:0}
      .content .page-heading .eyebrow,.content .page-heading h1{display:none}
      body:not(.bpdd-can-enter) .content .page-heading a.button.primary{display:none}
      .main-footer{padding:9px 16px;background:#fff;border-top:1px solid #e5e7eb;z-index:1000;font-size:12px;text-align:left;color:#64748b}.main-footer strong{color:#49525b}.main-footer small{color:#8a939c}
      .main-sidebar.sb-modern{--sb-bg:#1c0a0a;--sb-line:rgba(255,255,255,.08);--sb-text:rgba(255,255,255,.68);--sb-text-dim:rgba(255,255,255,.4);--sb-hover:rgba(255,255,255,.06);--sb-active:rgba(255,255,255,.1);--sb-accent:#f87171;top:10px;bottom:10px;left:10px;height:auto;min-height:0;width:226px!important;display:flex;flex-direction:column;background:var(--sb-bg)!important;border:1px solid var(--sb-line);border-radius:20px;box-shadow:0 12px 32px rgba(28,10,10,.28)!important;overflow:hidden}
      .main-sidebar.sb-modern:before{display:none}.main-sidebar.sb-modern .sb-brand{display:flex;align-items:center;gap:10px;padding:14px 12px 10px}.sb-brand-link{display:flex;gap:10px;align-items:center;min-width:0;flex:1;color:#fff;text-decoration:none}.sb-logo{width:36px;height:36px;display:grid;place-items:center;border-radius:11px;background:rgba(255,255,255,.08);color:#fecaca;font-weight:800}.sb-brand-text{display:flex;flex-direction:column;line-height:1.2}.sb-brand-text small{font-size:10px;color:var(--sb-text-dim)}.sb-brand-text strong{font-size:15px;color:#fff}.sb-collapse{width:28px;height:28px;border:1px solid var(--sb-line);border-radius:8px;background:none;color:var(--sb-text);cursor:pointer}
      .main-sidebar.sb-modern>.sidebar{flex:1;min-height:0;height:auto!important;margin-top:0!important;padding:0 8px;overflow-y:auto;overflow-x:hidden}.sb-search{position:relative;margin:4px 0 10px}.sb-search input{height:36px!important;border:1px solid var(--sb-line)!important;border-radius:10px!important;background:rgba(255,255,255,.05)!important;color:white!important;padding-left:34px!important;font-size:12px!important}.sb-search input::placeholder{color:var(--sb-text-dim)}.sb-search i{position:absolute;left:12px;top:11px;color:var(--sb-text-dim);font-size:12px}
      .main-sidebar.sb-modern .nav-header{font-size:9px;letter-spacing:.12em;color:var(--sb-text-dim)!important;padding:14px 10px 5px}.main-sidebar.sb-modern .nav-sidebar .nav-link{color:var(--sb-text);border-radius:9px;padding:9px 10px;font-size:13px}.main-sidebar.sb-modern .nav-sidebar .nav-link p{font-size:13px}.main-sidebar.sb-modern .nav-sidebar .nav-link .nav-icon{font-size:14px;width:22px;color:rgba(255,255,255,.45)}.main-sidebar.sb-modern .nav-sidebar .nav-link:hover{background:var(--sb-hover);color:#fff}.main-sidebar.sb-modern .nav-sidebar .nav-link.active{background:var(--sb-active);color:#fff;box-shadow:inset 3px 0 var(--sb-accent)}.main-sidebar.sb-modern .nav-link.active .nav-icon{color:var(--sb-accent)}
      .sb-footer{flex:none;border-top:1px solid var(--sb-line);padding:8px 12px 10px}.sb-footer-nav{list-style:none;padding:0;margin:0}.sb-footer-nav a,.sb-footer-nav button{display:flex;align-items:center;gap:10px;padding:8px 4px;color:var(--sb-text);font-size:12px;text-decoration:none}.sb-footer-nav a:hover,.sb-footer-nav button:hover{color:#fff}.sb-footer-nav form{margin:0}.sb-footer-nav button{width:100%;border:0;background:none;text-align:left;cursor:pointer}.sb-footer-nav .sb-logout{color:#fecaca}.sb-user{display:flex;align-items:center;gap:9px;padding-top:9px;margin-top:5px;border-top:1px solid var(--sb-line)}.sb-avatar{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#7f1d1d;color:#fff;font-weight:700}.sb-user-info{min-width:0;display:flex;flex-direction:column}.sb-user-info strong{font-size:12px;color:#fff;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.sb-user-info small{font-size:10px;color:var(--sb-text-dim)}
      @media(min-width:992px){.sidebar-mini.sidebar-collapse .content-wrapper,.sidebar-mini.sidebar-collapse .main-footer,.sidebar-mini.sidebar-collapse .main-header{margin-left:5rem!important}}
      @media(min-width:992px){.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern{width:56px!important}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-brand-text,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-collapse,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-search,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .nav-header,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .nav-link p,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-footer-nav span,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-user-info{display:none}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-brand{justify-content:center;padding:12px 4px}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-brand-link{justify-content:center}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .nav-sidebar .nav-link{justify-content:center;padding:10px 4px}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .nav-sidebar .nav-icon{margin:0}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-footer{padding:8px 4px}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-footer-nav button{justify-content:center}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern .sb-user{justify-content:center}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover{width:226px!important}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .sb-brand-text,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .sb-collapse,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .sb-search,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .nav-header,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .nav-link p,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .sb-footer-nav span,.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .sb-user-info{display:flex}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .nav-sidebar .nav-link{justify-content:flex-start;padding:9px 10px}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .nav-sidebar .nav-icon{margin-right:.5rem}.sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover .sb-user{justify-content:flex-start}}
      @media(max-width:991.98px){.main-sidebar.sb-modern{top:0;bottom:0;left:0;border-radius:0}.content-header-pro{padding-left:16px;padding-right:16px}.content-header-inner{align-items:flex-start}.header-breadcrumb{display:none}}
      @media(max-width:575.98px){.bpdd-top-brand img{width:32px;height:32px}.bpdd-top-brand small{font-size:9px}.bpdd-top-brand strong{font-size:13px}.bpdd-top-meta{display:none}.content-header-pro{padding:14px 12px 0}.header-title-wrap h1{font-size:19px}.header-subtitle{font-size:11px}.content{padding:0 10px}.main-footer small{display:none}}
      .shell-auth{max-width:560px;min-height:calc(100vh - 72px);margin:0 auto;padding:22px;display:flex;align-items:center}.shell-auth .login-card{width:100%}
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed <?= $canEnterData ? 'bpdd-can-enter' : '' ?>">
<div class="wrapper">
    <?php if ($user): ?>
    <nav class="main-header navbar navbar-expand navbar-dark">
        <ul class="navbar-nav"><li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></a></li></ul>
        <div class="bpdd-top-brand"><img src="<?= base_url('img/seal_128x128.png') ?>" alt="Province of Basilan seal"><span><small>Provincial Government of Basilan · PPDO</small><strong>Provincial Development Data Bank</strong></span></div>
        <div class="bpdd-top-meta"><?= date('F j, Y') ?></div>
    </nav>
    <aside class="main-sidebar sb-modern">
        <div class="sb-brand"><a class="sb-brand-link" href="<?= site_url('dashboard') ?>"><span class="sb-logo">B</span><span class="sb-brand-text"><small>BASILAN PROVINCE</small><strong>BPDD</strong></span></a><button type="button" class="sb-collapse" data-widget="pushmenu" aria-label="Collapse sidebar"><i class="fas fa-angle-double-left"></i></button></div>
        <div class="sidebar">
            <div class="sb-search"><i class="fas fa-search"></i><input id="menuSearch" type="search" placeholder="Search menu" aria-label="Search menu" autocomplete="off"></div>
            <nav><ul class="nav nav-pills nav-sidebar flex-column" role="menu" id="sidebarMenu">
                <?php foreach ($items as $heading => $links): ?><li class="nav-header text-uppercase"><?= esc($heading) ?></li>
                    <?php foreach ($links as [$route, $label, $icon]): $active = $path === $route || ($route === 'observations' && str_starts_with($path, 'observations/') && ! str_starts_with($path, 'observations/new')) || ($route === 'data' && str_starts_with($path, 'data/')) || ($route === 'admin/catalog' && str_starts_with($path, 'admin/')); ?>
                    <li class="nav-item"><a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= site_url($route) ?>"><i class="nav-icon fa-solid <?= esc($icon) ?>"></i><p><?= esc($label) ?></p></a></li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <li class="nav-header text-uppercase">Account</li><li class="nav-item"><a class="nav-link <?= str_starts_with($path, 'account/password') ? 'active' : '' ?>" href="<?= site_url('account/password') ?>"><i class="nav-icon fa-solid fa-key"></i><p>Change password</p></a></li>
            </ul></nav>
        </div>
        <div class="sb-footer"><ul class="sb-footer-nav"><li><form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button type="submit" class="sb-logout"><i class="fas fa-sign-out-alt"></i><span>Sign out</span></button></form></li></ul><div class="sb-user"><span class="sb-avatar"><?= esc(mb_strtoupper(mb_substr((string) ($user['name'] ?? 'U'), 0, 1))) ?></span><span class="sb-user-info"><strong><?= esc($user['name'] ?? 'User') ?></strong><small><?= esc($roleLabel) ?></small></span></div></div>
    </aside>
    <div class="content-wrapper">
        <section class="content-header-pro"><div class="content-header-inner"><div class="header-title-section"><div class="header-icon-circle"><i class="fa-solid <?= esc($headerIcon ?? 'fa-gauge-high') ?>"></i></div><div class="header-title-wrap"><h1><?= esc($title) ?></h1><p class="header-subtitle">Provincial development information and planning data</p></div></div><nav class="header-breadcrumb" aria-label="breadcrumb"><ol class="breadcrumb-clean"><li><a href="<?= site_url('dashboard') ?>"><i class="fas fa-home"></i> BPDD</a></li><li aria-current="page"><?= esc($title) ?></li></ol></nav></div><div class="header-bottom-line"></div></section>
        <section class="content"><div class="container-fluid">
            <?php if ($message = session()->getFlashdata('error')): ?><div class="flash error" role="alert"><?= esc($message) ?></div><?php endif ?>
            <?php if ($message = session()->getFlashdata('message')): ?><div class="flash success" role="status"><?= esc($message) ?></div><?php endif ?>
            <?= $this->renderSection('content') ?>
        </div></section>
    </div>
    <footer class="main-footer fixed-bottom"><div class="d-flex justify-content-between align-items-center"><div><strong>Provincial Government of Basilan</strong><small> · Provincial Planning and Development Office</small></div><small><b>BPDD</b> · v1.0</small></div></footer>
    <?php else: ?>
    <main class="shell shell-auth">
        <?php if ($message = session()->getFlashdata('error')): ?><div class="flash error" role="alert"><?= esc($message) ?></div><?php endif ?>
        <?php if ($message = session()->getFlashdata('message')): ?><div class="flash success" role="status"><?= esc($message) ?></div><?php endif ?>
        <?= $this->renderSection('content') ?>
    </main>
    <footer class="text-center text-muted p-3">Provincial Government of Basilan · PPDO planning information system</footer>
    <?php endif ?>
</div>
<script src="<?= base_url('assets/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/admin-lte/js/adminlte.min.js') ?>"></script>
<script>
(function(){var input=document.getElementById('menuSearch');if(!input)return;input.addEventListener('input',function(){var q=this.value.trim().toLowerCase();document.querySelectorAll('#sidebarMenu .nav-item').forEach(function(item){item.hidden=q!==''&&!item.textContent.toLowerCase().includes(q)});document.querySelectorAll('#sidebarMenu .nav-header').forEach(function(h){var next=h.nextElementSibling,visible=false;while(next&&!next.classList.contains('nav-header')){if(!next.hidden)visible=true;next=next.nextElementSibling}h.hidden=q!==''&&!visible})})();})();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
