<?php
/**
 * ========================================================================
 * FILE:        layouts/main.php
 * PROJECT:     BPDD - Basilan Provincial Development Data Bank
 * DESCRIPTION: The global layout of every authenticated BPDD page - the
 *              same shell PENMS/PGBIS use (AdminLTE 3 fixed navbar, floating
 *              sidebar, sticky page header band, fixed footer, SweetAlert
 *              flash messages), copied from PENMS's layouts/main.php.
 *
 *              A page extends it and fills up to three sections:
 *
 *                  <?= $this->extend('layouts/main') ?>
 *                  <?= $this->section('styles') ?>   ...page CSS...   <?= $this->endSection() ?>
 *                  <?= $this->section('content') ?>  ...page body...  <?= $this->endSection() ?>
 *                  <?= $this->section('scripts') ?>  ...page JS...    <?= $this->endSection() ?>
 *
 *              and passes $title, plus optional $pageIcon (Font Awesome
 *              class), $pageSubtitle and $pageParent for the header band.
 * LOCATION:    app/Views/layouts/
 * ========================================================================
 */

$user = $user ?? [];
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashMessage = session()->getFlashdata('message');

$routePath = trim((string) service('request')->getUri()->getRoutePath(), '/');

$pageIcon = $pageIcon ?? match (true) {
    $routePath === 'dashboard'              => 'fa-gauge-high',
    str_starts_with($routePath, 'observations') => 'fa-chart-column',
    str_starts_with($routePath, 'data')     => 'fa-file-arrow-up',
    str_starts_with($routePath, 'admin/data-forms') => 'fa-table',
    str_starts_with($routePath, 'data-tables')       => 'fa-book-open',
    str_starts_with($routePath, 'data-forms/review') => 'fa-clipboard-check',
    str_starts_with($routePath, 'data-forms')       => 'fa-table',
    str_starts_with($routePath, 'admin')    => 'fa-list-check',
    str_starts_with($routePath, 'account')  => 'fa-key',
    default                                 => 'fa-gauge-high',
};

$pageSubtitle = $pageSubtitle ?? 'Provincial development information and planning data';

$pageParent = $pageParent ?? match (true) {
    str_starts_with($routePath, 'observations') => 'Indicator data',
    str_starts_with($routePath, 'admin/data-forms') => 'Administration',
    str_starts_with($routePath, 'data-tables')       => 'Published tables',
    str_starts_with($routePath, 'data-forms/review') => 'Reviews',
    str_starts_with($routePath, 'data-forms')       => 'Data tables',
    str_starts_with($routePath, 'data')         => 'Import / export',
    str_starts_with($routePath, 'admin')        => 'Administration',
    str_starts_with($routePath, 'account')      => 'Account',
    default                                     => null,
};

$canEnterData = in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true);

$assetUrl = static function (string $relative): string {
    $stamp = 0;
    foreach ([FCPATH, ROOTPATH] as $base) {
        $file = $base . $relative;
        if (is_file($file)) {
            $stamp = max($stamp, (int) filemtime($file));
        }
    }

    return base_url($relative) . '?v=' . ($stamp ?: '1');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
<meta name="referrer" content="no-referrer">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-token-value" content="<?= csrf_hash() ?>">
    <script>
    /* Attach the CSRF token to every write request - patches XMLHttpRequest/fetch
       directly so it works regardless of which jQuery instance ends up issuing
       the request (jQuery.ajaxSetup() on one instance doesn't cover others). */
    (function () {
        var tokenValue = document.querySelector('meta[name="csrf-token-value"]');
        tokenValue = tokenValue ? tokenValue.getAttribute('content') : null;
        if (!tokenValue) return;

        var WRITE_METHODS = ['POST', 'PUT', 'DELETE', 'PATCH'];

        var origOpen = XMLHttpRequest.prototype.open;
        XMLHttpRequest.prototype.open = function (method) {
            this.__csrfMethod = String(method || '').toUpperCase();
            return origOpen.apply(this, arguments);
        };
        var origSend = XMLHttpRequest.prototype.send;
        XMLHttpRequest.prototype.send = function () {
            if (WRITE_METHODS.indexOf(this.__csrfMethod) !== -1) {
                try { this.setRequestHeader('X-CSRF-TOKEN', tokenValue); } catch (e) {}
            }
            return origSend.apply(this, arguments);
        };

        if (window.fetch) {
            var origFetch = window.fetch;
            window.fetch = function (input, init) {
                init = init || {};
                var method = String(init.method || (input && input.method) || 'GET').toUpperCase();
                if (WRITE_METHODS.indexOf(method) !== -1) {
                    init.headers = new Headers(init.headers || {});
                    if (!init.headers.has('X-CSRF-TOKEN')) {
                        init.headers.set('X-CSRF-TOKEN', tokenValue);
                    }
                }
                return origFetch.call(this, input, init);
            };
        }
    })();
    </script>
    <title><?= esc($title ?? 'BPDD') ?> - BPDD</title>
    <link rel="icon" href="<?= base_url('img/seal_128x128.png') ?>">

    <!-- Fonts: self-hosted (assets/vendor/font), so the page reaches no font CDN -->
    <link href="<?= $assetUrl('assets/vendor/font/source-sans-pro.css') ?>" rel="stylesheet">

    <!-- Font Awesome: core plus the solid family -->
    <link rel="stylesheet" href="<?= $assetUrl('assets/vendor/font-awesome/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= $assetUrl('assets/vendor/font-awesome/css/solid.min.css') ?>">

    <!-- AdminLTE 3 theme (bundles Bootstrap 4) -->
    <link rel="stylesheet" href="<?= $assetUrl('assets/vendor/admin-lte/css/adminlte.min.css') ?>">

    <!-- Global layout styles -->
    <?= $this->include('layouts/partials/layout_style') ?>
    <?= $this->include('layouts/partials/sidebar_style') ?>
    <?= $this->include('layouts/partials/page_style') ?>

    <!-- BPDD page components -->
    <link rel="stylesheet" href="<?= $assetUrl('assets/css/app.css') ?>">

    <!-- Page styles -->
    <?= $this->renderSection('styles') ?>

    <style>
        /* The page header band already carries the title; keep only the
           supporting line of each page's own heading block. */
        .content .page-heading .eyebrow,
        .content .page-heading h1 { display: none; }

        /* The dashboard's "Enter data" shortcut belongs to submitting roles only. */
        body:not(.bpdd-can-enter) .content .page-heading a.button.primary { display: none; }
    </style>
</head>

<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed <?= $canEnterData ? 'bpdd-can-enter' : '' ?>">
    <div class="wrapper">

        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-dark navbar-primary">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle Sidebar">
                        <i class="fas fa-bars"></i>
                    </a>
                </li>
            </ul>

            <div class="bpdd-topbar-brand">
                <img src="<?= base_url('img/seal_128x128.png') ?>" alt="Seal of the Province of Basilan">
                <div class="names">
                    <div class="org">Provincial Government of Basilan<span class="org-more"> &middot; Provincial Planning and Development Office</span></div>
                    <div class="module-title">Basilan Provincial Development Data Bank</div>
                </div>
            </div>

            <div class="bpdd-topbar-meta">
                <span class="updated"><?= date('F j, Y g:i A') ?><br></span>
            </div>
        </nav>

        <!-- Sidebar -->
        <?= $this->include('layouts/partials/sidebar') ?>

        <!-- Page -->
        <div class="content-wrapper" style="padding-bottom:60px">
            <section class="content-header-pro">
                <div class="content-header-inner">
                    <div class="header-title-section">
                        <div class="header-icon-circle"><i class="fa-solid <?= esc($pageIcon) ?>"></i></div>
                        <div class="header-title-wrap">
                            <h1><?= esc($title ?? 'BPDD') ?></h1>
                            <p class="header-subtitle"><?= esc($pageSubtitle) ?></p>
                        </div>
                    </div>
                    <div class="header-actions">
                        <nav class="header-breadcrumb" aria-label="breadcrumb">
                            <ol class="breadcrumb-clean">
                                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="fas fa-home mr-1"></i>BPDD</a></li>
                                <?php if (!empty($pageParent)): ?>
                                    <li class="breadcrumb-item"><?= esc($pageParent) ?></li>
                                <?php endif; ?>
                                <li class="breadcrumb-item active" aria-current="page"><?= esc($title ?? '') ?></li>
                            </ol>
                        </nav>
                    </div>
                </div>
                <div class="header-bottom-line"></div>
            </section>

            <section class="content">
                <div class="container-fluid">
                    <?= $this->renderSection('content') ?>
                </div>
            </section>
        </div>

        <!-- Footer -->
        <footer class="main-footer fixed-bottom">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted bpdd-footer-credit">
                        <strong>Provincial Government of Basilan</strong>
                        <small><span class="d-none d-md-inline">&middot;</span> Developed and maintained by the Information and Communication Division &ndash; Basilan</small>
                    </div>
                    <div class="float-right d-none d-sm-inline-block text-muted">
                        <small><b>BPDD</b> 1.0</small>
                    </div>
                </div>
            </div>
        </footer>

    </div><!-- /.wrapper -->

    <!-- Scripts -->
    <script src="<?= $assetUrl('assets/vendor/jquery/jquery.min.js') ?>"></script>
    <script src="<?= $assetUrl('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= $assetUrl('assets/vendor/admin-lte/js/adminlte.min.js') ?>"></script>
    <script src="<?= $assetUrl('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>

    <?= $this->include('layouts/partials/menu_search') ?>

    <script>
    /** Show success SweetAlert from session flashdata */
    function show(msg) {
        if (msg && msg.trim() !== '') {
            Swal.fire({
                title: 'Success!', text: msg, icon: 'success',
                confirmButtonText: 'OK', confirmButtonColor: '#b91c1c',
                timer: 3000, timerProgressBar: true
            });
        }
    }

    /** Show customizable alert dialog */
    function showAlert(type, title, msg) {
        if (msg && msg.trim() !== '') {
            Swal.fire({
                title: title || 'Notification', text: msg, icon: type || 'info',
                confirmButtonText: 'OK', confirmButtonColor: '#b91c1c'
            });
        }
    }

    <?php if (!empty($flashSuccess)): ?>
        $(function () { show(<?= json_encode($flashSuccess) ?>); });
    <?php endif; ?>
    <?php if (!empty($flashMessage)): ?>
        $(function () { show(<?= json_encode($flashMessage) ?>); });
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        $(function () { showAlert('error', 'Error!', <?= json_encode($flashError) ?>); });
    <?php endif; ?>
    </script>

    <!-- Every password box gets an eye button that shows or hides what is typed -->
    <style>
    .pw-wrap { position: relative; display: block; }
    .pw-wrap > input { padding-right: 44px !important; }
    .pw-toggle { position: absolute; right: 4px; top: 50%; transform: translateY(-50%); width: 36px; height: 36px; border: 0; background: transparent; color: #78716c; cursor: pointer; border-radius: 8px; display: flex; align-items: center; justify-content: center; }
    .pw-toggle:hover, .pw-toggle:focus-visible { color: #991b1b; background: #fef2f2; outline: none; }
    </style>
    <script>
    (function () {
        document.querySelectorAll('input[type="password"]').forEach(function (input) {
            var wrap = document.createElement('span');
            wrap.className = 'pw-wrap';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'pw-toggle';
            button.setAttribute('aria-label', 'Show password');
            button.setAttribute('aria-pressed', 'false');
            button.title = 'Show password';
            button.innerHTML = '<i class="fa-solid fa-eye"></i>';
            button.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                button.title = show ? 'Hide password' : 'Show password';
                button.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
                input.focus();
            });
            wrap.appendChild(button);
        });
    })();
    </script>

    <!-- Page scripts -->
    <?= $this->renderSection('scripts') ?>
</body>
</html>
