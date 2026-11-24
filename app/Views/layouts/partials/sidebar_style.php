<?php
/**
 * ========================================================================
 * FILE:        sidebar_style.php
 * PROJECT:     BPDD - Basilan Provincial Development Data Bank
 * DESCRIPTION: Styles for the sidebar in layouts/partials/sidebar.php: a
 *              dark rounded panel floating inside the page, brand header,
 *              search field, monochrome menu, and a footer with the
 *              signed-in user. Collapses to a slim icon rail and expands
 *              again on hover. Copied from PGBIS's menu/sidebar_modern.php;
 *              everything is scoped under `.main-sidebar.sb-modern`.
 * LOCATION:    app/Views/layouts/partials/
 * ========================================================================
 */
?>
<style>
  /* ============================================
     1. PANEL
     ============================================ */
  .main-sidebar.sb-modern {
    --sb-bg: #1c0a0a;
    --sb-line: rgba(255, 255, 255, 0.07);
    --sb-text: rgba(255, 255, 255, 0.62);
    --sb-text-dim: rgba(255, 255, 255, 0.34);
    --sb-hover: rgba(255, 255, 255, 0.06);
    --sb-active: rgba(255, 255, 255, 0.1);
    --sb-accent: #f87171;
    --sb-gap: 12px;
    --sb-w: 226px;
    --sb-w-mini: 56px;

    top: var(--sb-gap);
    bottom: var(--sb-gap);
    left: var(--sb-gap);
    height: auto;
    min-height: 0;
    width: var(--sb-w) !important;
    display: flex;
    flex-direction: column;
    background: var(--sb-bg) !important;
    border: 1px solid var(--sb-line);
    border-radius: 22px;
    box-shadow: 0 12px 32px rgba(28, 10, 10, 0.3) !important;
    overflow: hidden;
    font-size: 0.9rem;
    color: var(--sb-text);
  }

  /* AdminLTE draws a full-height backdrop with ::before - not wanted here. */
  .main-sidebar.sb-modern::before {
    display: none;
  }

  /* Content moves over by panel + gutters (12 + 226 + 12 = 250, AdminLTE's own margin). */
  @media (min-width: 992px) {
    .sidebar-mini.sidebar-collapse .content-wrapper,
    .sidebar-mini.sidebar-collapse .main-footer,
    .sidebar-mini.sidebar-collapse .main-header {
      margin-left: 5rem !important;          /* 12 + 56 + 12 */
    }
  }

  /* Off-canvas on small screens: no stray shadow while hidden. */
  @media (max-width: 991.98px) {
    .sidebar-collapse .main-sidebar.sb-modern {
      box-shadow: none !important;
    }
  }

  /* ============================================
     2. BRAND HEADER
     ============================================ */
  .main-sidebar.sb-modern .sb-brand {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.85rem 0.85rem 0.6rem;
  }

  .main-sidebar.sb-modern .sb-brand-link {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    color: #fff;
    text-decoration: none;
  }

  .main-sidebar.sb-modern .sb-logo {
    flex: 0 0 auto;
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }

  .main-sidebar.sb-modern .sb-logo img {
    width: 30px;
    height: 30px;
    object-fit: contain;
  }

  .main-sidebar.sb-modern .sb-brand-text {
    display: flex;
    flex-direction: column;
    min-width: 0;
    line-height: 1.2;
  }

  .main-sidebar.sb-modern .sb-brand-text small {
    font-size: 0.68rem;
    color: var(--sb-text-dim);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .main-sidebar.sb-modern .sb-brand-text strong {
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    color: #fff;
  }

  .main-sidebar.sb-modern .sb-collapse {
    flex: 0 0 auto;
    width: 30px;
    height: 30px;
    padding: 0;
    border: 1px solid var(--sb-line);
    border-radius: 9px;
    background: transparent;
    color: var(--sb-text);
    font-size: 0.8rem;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
  }

  .main-sidebar.sb-modern .sb-collapse:hover {
    background: var(--sb-hover);
    color: #fff;
  }

  /* ============================================
     3. SEARCH
     ============================================ */
  .main-sidebar.sb-modern .sb-search {
    position: relative;
    margin: 0.3rem 0.35rem 0.3rem;
  }

  .main-sidebar.sb-modern .sb-search-btn {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 2.5rem;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--sb-text-dim);
    font-size: 0.85rem;
  }

  .main-sidebar.sb-modern .sb-search-input {
    width: 100%;
    height: 2.5rem;
    padding: 0 0.85rem 0 2.5rem;
    border: 1px solid var(--sb-line);
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.04);
    color: #fff;
    font-size: 0.86rem;
    outline: 0;
    transition: border-color 0.15s ease, background 0.15s ease;
  }

  .main-sidebar.sb-modern .sb-search-input::placeholder {
    color: var(--sb-text-dim);
  }

  .main-sidebar.sb-modern .sb-search-input:focus {
    border-color: rgba(248, 113, 113, 0.55);
    background: rgba(255, 255, 255, 0.07);
  }

  .main-sidebar.sb-modern .sb-search-input::-webkit-search-cancel-button {
    filter: invert(1) opacity(0.5);
  }

  /* ============================================
     4. MENU (scrolling area)
     ============================================ */
  /* .wrapper prefix: AdminLTE's fixed-navbar layout gives .sidebar a 3.5rem top margin
     and a viewport-based height for its own brand bar, neither wanted in a flex column. */
  .wrapper .main-sidebar.sb-modern > .sidebar {
    flex: 1 1 auto;
    min-height: 0;
    height: auto !important;
    margin-top: 0 !important;
    padding: 0 0.5rem;
    /* The menu is longer than a laptop screen is tall: this area scrolls on its own,
       between the brand above and the Log Out / user footer below, which stay put. */
    overflow-y: auto !important;
    overflow-x: hidden;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.28) transparent;
  }

  /* Column flex + wrap sizes the single line to the widest label; keep it to the panel width. */
  .main-sidebar.sb-modern .nav-sidebar {
    flex-wrap: nowrap;
  }

  .main-sidebar.sb-modern .sidebar::-webkit-scrollbar {
    width: 6px;
  }

  .main-sidebar.sb-modern .sidebar::-webkit-scrollbar-track {
    background: transparent;
  }

  .main-sidebar.sb-modern .sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.28);
    border-radius: 10px;
  }

  .main-sidebar.sb-modern .sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.45);
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-item {
    margin: 0 0 2px;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-link {
    position: relative;
    display: flex;
    align-items: center;
    margin: 0;
    padding: 0.42rem 0.75rem;
    border-radius: 12px;
    background: transparent;
    box-shadow: none;
    color: var(--sb-text);
    transition: background 0.15s ease, color 0.15s ease;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-link:hover {
    background: var(--sb-hover);
    color: #fff;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-link:focus-visible {
    outline: 2px solid rgba(248, 113, 113, 0.6);
    outline-offset: -2px;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-link > p {
    flex: 1 1 auto;
    min-width: 0;
    margin: 0;
    color: inherit;
    font-weight: 500;
    line-height: 1.25;
    white-space: normal;           /* long labels wrap instead of being cut off */
    animation: none;               /* AdminLTE fades labels in; while the menu scrolls that leaves ghosted text */
  }

  /* Icons: one muted tone instead of the per-item text-primary/-info/... colours. */
  .main-sidebar.sb-modern .nav-sidebar .nav-icon {
    flex: 0 0 auto;
    width: 1.5rem;
    margin: 0 0.6rem 0 0;
    font-size: 0.95rem;
    text-align: center;
    color: var(--sb-text) !important;
    transition: color 0.15s ease;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-link:hover .nav-icon {
    color: #fff !important;
  }

  /* Current page / group that contains the current page. */
  .main-sidebar.sb-modern .nav-sidebar .nav-link.active {
    background: var(--sb-active);
    color: #fff;
    box-shadow: none;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-link.active .nav-icon {
    color: var(--sb-accent) !important;
  }

  /* Chevron on the right: > when closed, ^ when open. */
  .main-sidebar.sb-modern .nav-sidebar .nav-link .right {
    position: absolute;
    right: 0.85rem;
    top: 50%;
    margin: 0;
    font-size: 0.8rem;
    color: var(--sb-text-dim);
    transform: translateY(-50%) rotate(180deg);
    transition: transform 0.2s ease, color 0.15s ease;
  }

  .main-sidebar.sb-modern .nav-sidebar .menu-open > .nav-link .right {
    transform: translateY(-50%) rotate(90deg);
    color: var(--sb-text);
  }

  /* Section labels. */
  .main-sidebar.sb-modern .nav-sidebar .nav-header {
    padding: 0.7rem 0.75rem 0.25rem;
    font-size: 0.66rem;
    font-weight: 600;
    letter-spacing: 0.09em;
    color: var(--sb-text-dim) !important;
    pointer-events: none;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-header i {
    display: none;
  }

  /* ============================================
     5. SUB-MENUS
     ============================================ */
  .main-sidebar.sb-modern .nav-sidebar .nav-treeview {
    margin: 2px 0 6px 1.3rem;
    padding: 0 0 0 0.5rem;
    border-left: 1px solid var(--sb-line);
    background: transparent;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-treeview .nav-link {
    padding: 0.45rem 0.6rem;
    margin: 1px 0;
    font-size: 0.85rem;
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-treeview .nav-link.active {
    background: var(--sb-hover);
  }

  .main-sidebar.sb-modern .nav-sidebar .nav-treeview .nav-icon {
    width: 1rem;
    margin-right: 0.5rem;
    font-size: 0.4rem;
  }

  /* ============================================
     6. FOOTER: quick links + user
     ============================================ */
  .main-sidebar.sb-modern .sb-footer {
    flex: 0 0 auto;
    padding: 0.35rem 0.5rem 0.6rem;
  }

  .main-sidebar.sb-modern .sb-footer-nav {
    list-style: none;
    margin: 0 0 0.35rem;
    padding: 0.5rem 0 0;
    border-top: 1px solid var(--sb-line);
  }

  .main-sidebar.sb-modern .sb-footer-nav a {
    display: flex;
    align-items: center;
    padding: 0.5rem 0.75rem;
    border-radius: 12px;
    color: var(--sb-text);
    font-weight: 500;
    text-decoration: none;
    transition: background 0.15s ease, color 0.15s ease;
  }

  .main-sidebar.sb-modern .sb-footer-nav a:hover {
    background: var(--sb-hover);
    color: #fff;
  }

  /* The footer link of the page being viewed (User Accounts). */
  .main-sidebar.sb-modern .sb-footer-nav a.sb-current {
    background: var(--sb-active);
    color: #fff;
  }

  .main-sidebar.sb-modern .sb-footer-nav a.sb-current i {
    color: var(--sb-accent);
  }

  .main-sidebar.sb-modern .sb-footer-nav form {
    margin: 0;
  }

  .main-sidebar.sb-modern .sb-footer-nav .sb-logout {
    display: flex;
    align-items: center;
    width: 100%;
    padding: 0.5rem 0.75rem;
    border: 0;
    border-radius: 12px;
    background: transparent;
    color: var(--sb-text);
    font: inherit;
    font-weight: 500;
    text-align: left;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
  }

  .main-sidebar.sb-modern .sb-footer-nav .sb-logout:hover {
    background: var(--sb-hover);
    color: #fff;
  }

  .main-sidebar.sb-modern .sb-footer-nav .sb-logout:focus-visible {
    outline: 2px solid rgba(248, 113, 113, 0.6);
    outline-offset: -2px;
  }

  .main-sidebar.sb-modern .sb-footer-nav .sb-logout i {
    width: 1.5rem;
    margin-right: 0.6rem;
    font-size: 0.95rem;
    text-align: center;
  }
  .main-sidebar.sb-modern .sb-footer-nav a:focus-visible {
    outline: 2px solid rgba(248, 113, 113, 0.6);
    outline-offset: -2px;
  }

  .main-sidebar.sb-modern .sb-footer-nav i {
    width: 1.5rem;
    margin-right: 0.6rem;
    font-size: 0.95rem;
    text-align: center;
  }

  .main-sidebar.sb-modern .sb-footer-nav .sb-logout:hover {
    color: #ff8f8f;
  }

  .main-sidebar.sb-modern .sb-user {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.65rem 0.5rem 0;
    border-top: 1px solid var(--sb-line);
  }

  .main-sidebar.sb-modern .sb-avatar {
    flex: 0 0 auto;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
    color: #fff;
    font-weight: 700;
    font-size: 0.95rem;
  }

  .main-sidebar.sb-modern .sb-user-info {
    min-width: 0;
    display: flex;
    flex-direction: column;
    line-height: 1.25;
  }

  .main-sidebar.sb-modern .sb-user-info a,
  .main-sidebar.sb-modern .sb-user-info span {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .main-sidebar.sb-modern .sb-user-info a {
    color: #fff;
    font-weight: 600;
    font-size: 0.86rem;
    text-decoration: none;
  }

  .main-sidebar.sb-modern .sb-user-info span {
    color: var(--sb-text-dim);
    font-size: 0.72rem;
  }

  /* ============================================
     7. COLLAPSED (icon rail) - expands again on hover
     ============================================ */
  @media (min-width: 992px) {
    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern {
      width: var(--sb-w-mini) !important;
      margin-left: 0;
      overflow: hidden;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:hover,
    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern.sidebar-focused {
      width: var(--sb-w) !important;
    }

    /* brand: logo only */
    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sb-brand {
      justify-content: center;
      padding: 0.85rem 0 0.6rem;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) :is(.sb-brand-text, .sb-collapse, .sb-search, .sb-user-info, .sb-footer-nav span, .nav-sidebar .nav-link > p) {
      display: none;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sb-brand-link {
      flex: 0 0 auto;
    }

    /* menu: icons only, centred (no scrollbar on the narrow rail) */
    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sidebar {
      padding: 0 0.4rem;
      scrollbar-width: none;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sidebar::-webkit-scrollbar {
      display: none;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .nav-sidebar .nav-link {
      justify-content: center;
      padding: 0.65rem 0;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .nav-sidebar .nav-icon {
      margin: 0;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .nav-sidebar .nav-link .right {
      display: none;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .nav-sidebar .nav-treeview {
      display: none !important;
    }

    /* footer: icons only, avatar centred */
    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sb-footer {
      padding: 0.35rem 0.4rem 0.6rem;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sb-footer-nav a {
      justify-content: center;
      padding: 0.6rem 0;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sb-footer-nav i {
      margin: 0;
    }

    .sidebar-mini.sidebar-collapse .main-sidebar.sb-modern:not(:hover):not(.sidebar-focused) .sb-user {
      justify-content: center;
      padding: 0.65rem 0 0;
    }
  }
</style>
