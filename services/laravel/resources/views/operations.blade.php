<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Gara Operations — Admin Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary-color: #202020;
      --accent-gold: #FFCA20;
      --emerald: #199675;
      --emerald-soft: #eaf6f3;
      --sidebar-bg: linear-gradient(178.98deg, #199675 -453.29%, #212121 91.53%);
      --body-bg: #f6f7f7;
      --card-bg: #ffffff;
      --border: #e8ebf2;
      --text: #222222;
      --muted: #777777;
      --requested: #47a1e5;
      --scheduled: #ad46ff;
      --accepted: #199675;
      --cancelled: #d94238;
      --started: #ecb238;
      --completed: #27a644;
      --radius: 12px;
      --shadow: 0 4px 18px rgba(17, 24, 39, 0.05);
    }

    body.dark {
      --body-bg: #171717;
      --card-bg: #212121;
      --border: #323232;
      --text: #f3f4f6;
      --muted: #9ca3af;
      --emerald-soft: rgba(25, 150, 117, 0.16);
      --shadow: 0 4px 20px rgba(0, 0, 0, 0.35);
    }

    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      margin: 0;
      font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background: var(--body-bg);
      color: var(--text);
      font-size: 14px;
      line-height: 1.5;
    }

    a { color: inherit; text-decoration: none; }
    button, input, select { font-family: inherit; }

    /* Layout Shell */
    .page-wrapper { display: flex; min-height: 100vh; }

    /* GoCab Sidebar */
    .page-sidebar {
      width: 256px;
      flex-shrink: 0;
      background: var(--sidebar-bg);
      color: #fff;
      display: flex;
      flex-direction: column;
      position: sticky;
      top: 0;
      height: 100vh;
      z-index: 40;
      transition: transform 0.25s ease;
    }
    .sidebar-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 18px 18px 14px;
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .brand-link { display: flex; align-items: center; gap: 10px; }
    .brand-logo {
      width: 38px; height: 38px; border-radius: 10px;
      object-fit: contain; background: #000;
    }
    .brand-title { font-weight: 800; font-size: 17px; letter-spacing: -0.3px; }
    .brand-sub { font-size: 11px; color: rgba(255,255,255,0.58); display: block; }

    .search-menu { padding: 14px 14px 8px; position: relative; }
    .search-menu input {
      width: 100%; padding: 9px 12px 9px 34px; border-radius: 8px; border: none;
      background: rgba(255,255,255,0.09); color: #fff; font-size: 13px; outline: none;
    }
    .search-menu input::placeholder { color: rgba(255,255,255,0.65); }
    .search-menu svg {
      position: absolute; left: 24px; top: 50%; transform: translateY(-25%);
      width: 15px; height: 15px; stroke: rgba(255,255,255,0.7); fill: none;
    }

    .sidebar-menu {
      list-style: none; margin: 0; padding: 6px 10px 24px;
      overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 2px;
    }
    .sidebar-main-title {
      font-size: 11px; font-weight: 700; letter-spacing: 0.8px;
      color: rgba(255,255,255,0.45); text-transform: uppercase;
      padding: 14px 12px 6px;
    }
    .sidebar-link {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 12px; border-radius: 8px;
      color: rgba(255,255,255,0.82); font-weight: 500; font-size: 13.5px;
      transition: background 0.18s, color 0.18s;
    }
    .sidebar-link svg { width: 17px; height: 17px; stroke: currentColor; fill: none; flex-shrink: 0; }
    .sidebar-link:hover, .sidebar-link.active {
      background: rgba(255, 255, 255, 0.12);
      color: #fff;
    }
    .sidebar-link.active {
      background: rgba(25, 150, 117, 0.28);
      box-shadow: inset 3px 0 0 var(--accent-gold);
      color: #fff; font-weight: 600;
    }
    .nav-badge {
      margin-left: auto; font-size: 11px; font-weight: 700;
      padding: 2px 7px; border-radius: 999px;
      background: var(--accent-gold); color: #020200;
    }
    .nav-badge.danger { background: var(--cancelled); color: #fff; }

    /* Main Content Area */
    .page-body-wrapper { flex: 1; min-width: 0; display: flex; flex-direction: column; }

    /* GoCab Main Header */
    .page-main-header {
      background: var(--card-bg);
      border-bottom: 1px solid var(--border);
      padding: 12px 24px;
      display: flex; align-items: center; justify-content: space-between; gap: 14px;
      position: sticky; top: 0; z-index: 30;
    }
    .header-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .mobile-toggle {
      display: none; background: var(--body-bg); border: 1px solid var(--border);
      border-radius: 8px; width: 38px; height: 38px; align-items: center; justify-content: center;
      cursor: pointer; color: var(--text);
    }
    .quick-dropdown { position: relative; }
    .quick-btn {
      display: inline-flex; align-items: center; gap: 6px;
      background: var(--emerald-soft); color: var(--emerald);
      border: 1px solid rgba(25, 150, 117, 0.22);
      padding: 8px 14px; border-radius: 8px; font-weight: 600; font-size: 13px; cursor: pointer;
    }
    .quick-menu {
      display: none; position: absolute; top: calc(100% + 8px); left: 0; min-width: 220px;
      background: var(--card-bg); border: 1px solid var(--border); border-radius: 10px;
      box-shadow: var(--shadow); padding: 6px; z-index: 50;
    }
    .quick-dropdown:hover .quick-menu, .quick-dropdown.open .quick-menu { display: block; }
    .quick-menu a {
      display: flex; align-items: center; gap: 8px; padding: 9px 12px;
      border-radius: 7px; font-size: 13px; font-weight: 500;
    }
    .quick-menu a:hover { background: var(--body-bg); }

    .nation-pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;
      background: #fff7e5; color: #785500; border: 1px solid #f7dc88;
    }
    .nation-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--completed); }

    .header-right { display: flex; align-items: center; gap: 10px; }
    .icon-btn {
      width: 38px; height: 38px; border-radius: 8px; border: 1px solid var(--border);
      background: var(--body-bg); color: var(--text);
      display: inline-flex; align-items: center; justify-content: center;
      cursor: pointer; position: relative;
    }
    .icon-btn svg { width: 18px; height: 18px; stroke: currentColor; fill: none; }
    .icon-btn .dot-count {
      position: absolute; top: -5px; right: -5px; min-width: 18px; height: 18px;
      border-radius: 9px; background: var(--cancelled); color: #fff;
      font-size: 10px; font-weight: 700; display: grid; place-items: center; padding: 0 4px;
    }
    .operator-pill {
      display: flex; align-items: center; gap: 9px;
      padding: 4px 12px 4px 5px; border-radius: 999px;
      background: var(--body-bg); border: 1px solid var(--border);
    }
    .operator-avatar {
      width: 30px; height: 30px; border-radius: 50%;
      background: var(--accent-gold); color: #020200;
      font-weight: 800; font-size: 13px; display: grid; place-items: center;
    }

    /* Page Body */
    .page-body { padding: 22px 24px 40px; max-width: 1480px; width: 100%; margin: 0 auto; }

    .page-title-bar {
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px; flex-wrap: wrap; margin-bottom: 18px;
    }
    .page-title-bar h1 { margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -0.4px; }
    .page-title-bar p { margin: 2px 0 0; font-size: 13px; color: var(--muted); }
    .dashboard-controls { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
    .range-form { display:flex; align-items:center; gap:8px; padding:5px; border:1px solid var(--border); border-radius:10px; background:var(--card-bg); box-shadow:var(--shadow); }
    .range-form label { padding-left:8px; color:var(--muted); font-size:11px; font-weight:700; }
    .range-form select { border:0; outline:0; background:transparent; color:var(--text); padding:7px 25px 7px 7px; font-size:12px; font-weight:700; cursor:pointer; }
    .range-form button { border:0; border-radius:7px; background:var(--emerald); color:#fff; padding:8px 12px; font-size:12px; font-weight:700; cursor:pointer; }
    .export-link { display:inline-flex; align-items:center; gap:7px; padding:9px 12px; border:1px solid var(--border); border-radius:9px; background:var(--card-bg); color:var(--text); font-size:12px; font-weight:700; }
    .table-search { width:min(100%,280px); height:36px; border:1px solid var(--border); border-radius:8px; padding:0 11px; background:var(--card-bg); color:var(--text); font-size:12px; outline:none; }
    .table-search:focus { border-color:var(--emerald); box-shadow:0 0 0 3px rgba(25,150,117,.12); }
    .sidebar-empty { display:none; padding:12px; color:rgba(255,255,255,.55); font-size:12px; }

    /* Alerts */
    .alert-banner {
      padding: 12px 16px; border-radius: 10px; margin-bottom: 16px;
      font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 10px;
    }
    .alert-banner.success { background: var(--emerald-soft); color: var(--emerald); border: 1px solid rgba(25,150,117,0.3); }
    .alert-banner.error { background: #feebeb; color: var(--cancelled); border: 1px solid #f5c2be; }

    /* Grids */
    .grid-12 { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 18px; }
    .col-4 { grid-column: span 4; }
    .col-5 { grid-column: span 5; }
    .col-6 { grid-column: span 6; }
    .col-7 { grid-column: span 7; }
    .col-8 { grid-column: span 8; }
    .col-12 { grid-column: span 12; }

    /* Cards */
    .card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: 18px;
    }
    .card-head {
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px; margin-bottom: 14px; flex-wrap: wrap;
    }
    .card-head h2, .card-head h3 { margin: 0; font-size: 16px; font-weight: 700; }

    /* GoCab Welcome Card */
    .welcome-card {
      background-color: #202020;
      background-image: url('/images/dashboard/welcome.png');
      background-size: cover;
      background-position: right center;
      color: #fff;
      border: none;
      padding: 22px;
      margin-bottom: 18px;
    }
    .welcome-card h2 {
      margin: 0; font-size: 21px; font-weight: 700;
      display: flex; align-items: center; gap: 8px;
    }
    .welcome-card h2 img { width: 24px; height: 24px; }
    .welcome-card p { margin: 6px 0 18px; color: rgba(255,255,255,0.68); font-size: 13px; max-width: 280px; }
    .btn-light-cta {
      display: inline-flex; align-items: center; gap: 6px;
      background: #fff; color: #111; font-weight: 700; font-size: 13px;
      padding: 9px 16px; border-radius: 8px; border: none; cursor: pointer;
    }

    /* GoCab Ride Status Mini Widgets (2x3) */
    .status-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .widget-mini {
      display: flex; align-items: center; gap: 12px; position: relative;
      padding: 14px; border-radius: var(--radius);
      background: var(--card-bg); border: 1px solid var(--border);
      box-shadow: var(--shadow); transition: transform 0.15s;
    }
    .widget-mini:hover { transform: translateY(-2px); }
    .widget-mini .svg-box {
      width: 44px; height: 44px; border-radius: 10px;
      background: var(--body-bg); display: grid; place-items: center; flex-shrink: 0;
    }
    .widget-mini .svg-box svg { width: 21px; height: 21px; fill: none; stroke: var(--muted); }
    .widget-mini h3 { margin: 0; font-size: 20px; font-weight: 800; font-variant-numeric: tabular-nums; }
    .widget-mini p { margin: 0; font-size: 12.5px; color: var(--muted); }
    .widget-mini .arrow-pill {
      position: absolute; top: 10px; right: 10px; width: 22px; height: 22px;
      border-radius: 50%; background: var(--body-bg); display: grid; place-items: center;
    }
    .widget-mini .arrow-pill svg { width: 13px; height: 13px; stroke: var(--text); fill: none; }

    /* GoCab Widgets2 KPI Cards */
    .kpi-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .widget-kpi {
      background: var(--card-bg); border: 1px solid var(--border);
      border-bottom: 4px solid rgba(119, 119, 119, 0.25);
      border-radius: var(--radius); padding: 16px; box-shadow: var(--shadow);
    }
    .widget-kpi.gold-bar { border-bottom-color: var(--accent-gold); }
    .widget-kpi.green-bar { border-bottom-color: var(--emerald); }
    .widget-kpi.blue-bar { border-bottom-color: var(--requested); }
    .widget-kpi.amber-bar { border-bottom-color: var(--started); }
    .widget-kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
    .widget-kpi-icon {
      width: 46px; height: 46px; border-radius: 10px; background: var(--body-bg);
      display: grid; place-items: center;
    }
    .widget-kpi-icon svg { width: 22px; height: 22px; stroke: var(--text); fill: none; }
    .widget-kpi h3 { margin: 0; font-size: 22px; font-weight: 800; font-variant-numeric: tabular-nums; }
    .widget-kpi h4 { margin: 0 0 6px; font-size: 13.5px; font-weight: 600; }
    .trend-chip {
      display: inline-flex; align-items: center; gap: 4px;
      font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 6px;
      background: var(--emerald-soft); color: var(--emerald);
    }
    .trend-chip.warn { background: #fff7e5; color: #9c6d00; }

    /* Tables & Tabs */
    .tab-strip { display: flex; gap: 6px; border-bottom: 1px solid var(--border); padding-bottom: 10px; margin-bottom: 12px; flex-wrap: wrap; }
    .tab-btn {
      padding: 6px 13px; border-radius: 8px; border: 1px solid transparent;
      background: transparent; color: var(--muted); font-weight: 600; font-size: 13px; cursor: pointer;
    }
    .tab-btn.active { background: var(--accent-gold); color: #020200; }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th {
      text-align: left; padding: 11px 12px; font-weight: 700; font-size: 12px;
      text-transform: uppercase; letter-spacing: 0.4px; color: var(--muted);
      background: var(--body-bg); border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }
    td { padding: 11px 12px; border-bottom: 1px solid var(--border); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }

    .id-chip {
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      font-size: 12px; font-weight: 700; padding: 3px 8px; border-radius: 6px;
      background: var(--body-bg); color: var(--text);
    }
    .status-pill {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap;
    }
    .status-pill.requested { background: #ecf4fb; color: #1b6cb5; }
    .status-pill.accepted { background: var(--emerald-soft); color: var(--emerald); }
    .status-pill.active { background: #fff7e5; color: #9c6d00; }
    .status-pill.completed { background: #e8f7ec; color: #1a7a34; }
    .status-pill.cancelled { background: #feebeb; color: var(--cancelled); }
    .status-pill.scheduled { background: #f2e5ff; color: #6a00d6; }

    .driver-cell { display: flex; align-items: center; gap: 10px; }
    .initial-circle {
      width: 32px; height: 32px; border-radius: 50%;
      background: var(--primary-color); color: #fff;
      font-weight: 700; font-size: 12px; display: grid; place-items: center; flex-shrink: 0;
    }

    .empty-state { text-align: center; padding: 28px 14px; color: var(--muted); }
    .empty-state img { width: 110px; margin-bottom: 8px; }

    /* Forms */
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 12px; }
    .field { display: flex; flex-direction: column; gap: 5px; }
    .field label { font-size: 12px; font-weight: 600; color: var(--muted); }
    .field input, .field select {
      padding: 9px 11px; border-radius: 8px; border: 1px solid var(--border);
      background: var(--body-bg); color: var(--text); font-size: 13.5px;
    }
    .field input:focus, .field select:focus { outline: 2px solid var(--accent-gold); border-color: transparent; }

    .btn-primary {
      background: var(--accent-gold); color: #020200; border: none;
      padding: 10px 18px; border-radius: 8px; font-weight: 700; font-size: 13.5px; cursor: pointer;
    }
    .btn-primary:hover { filter: brightness(0.96); }
    .btn-dark {
      background: var(--primary-color); color: #fff; border: none;
      padding: 9px 15px; border-radius: 8px; font-weight: 600; font-size: 13px; cursor: pointer;
    }
    .btn-danger {
      background: #feebeb; color: var(--cancelled); border: 1px solid #f5c2be;
      padding: 9px 15px; border-radius: 8px; font-weight: 600; font-size: 13px; cursor: pointer;
    }
    .btn-outline {
      background: transparent; color: var(--text); border: 1px solid var(--border);
      padding: 6px 11px; border-radius: 7px; font-size: 12px; font-weight: 600; cursor: pointer;
      display: inline-flex; align-items: center; gap: 5px;
    }

    .vehicle-review-item {
      border: 1px solid var(--border); border-radius: 10px; padding: 14px;
      display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
      margin-bottom: 10px;
    }
    .support-card {
      border: 1px solid var(--border); border-radius: 10px; padding: 14px; margin-bottom: 10px;
    }

    .section-anchor { scroll-margin-top: 76px; margin-top: 18px; }

    @media (max-width: 1180px) {
      .col-4, .col-5, .col-7, .col-8 { grid-column: span 12; }
      .kpi-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 900px) {
      .page-sidebar {
        position: fixed; left: 0; top: 0; bottom: 0;
        transform: translateX(-100%);
      }
      .page-sidebar.open { transform: translateX(0); }
      .mobile-toggle { display: inline-flex; }
    }
    @media (max-width: 580px) {
      .kpi-grid-4, .status-grid { grid-template-columns: 1fr; }
      .page-body { padding: 16px; }
    }
  </style>
</head>
<body>
<div class="page-wrapper">
  <!-- GoCab Sidebar -->
  <aside class="page-sidebar" id="sidebar">
    <div class="sidebar-top">
      <a href="#sec-dashboard" class="brand-link">
        <img src="/images/gara.jpg" alt="Gara" class="brand-logo">
        <div>
          <span class="brand-title">Gara Admin</span>
          <span class="brand-sub">Nigeria Operations</span>
        </div>
      </a>
    </div>

    <div class="search-menu">
      <svg viewBox="0 0 24 24" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="text" id="menu-item-search" placeholder="Search menu..." onkeyup="filterSidebar()">
    </div>

    <ul class="sidebar-menu" id="sidebar-menu">
      <li class="sidebar-empty" id="sidebar-empty">No matching sections</li>
      <li class="sidebar-main-title">Overview</li>
      <li><a class="sidebar-link active" href="#sec-dashboard"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span></a></li>
      <li><a class="sidebar-link" href="/admin/orders"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/><circle cx="7" cy="6" r="1"/><circle cx="7" cy="12" r="1"/><circle cx="7" cy="18" r="1"/></svg><span>Orders &amp; Dispatch</span><span class="nav-badge">Open</span></a></li>
      <li><a class="sidebar-link" href="/admin/deliveries"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M3 6h13v12H3zM16 10h3l3 3v5h-6z"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/></svg><span>Deliveries</span></a></li>
      <li><a class="sidebar-link" href="/admin/users"><svg viewBox="0 0 24 24" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M17 14a5 5 0 0 1 4 6"/></svg><span>Users &amp; Partners</span></a></li>
      <li><a class="sidebar-link" href="/admin/finance"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg><span>Finance</span></a></li>
      <li><a class="sidebar-link" href="#sec-rides"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M5 17H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-1"/><polygon points="12 15 17 21 7 21 12 15"/></svg><span>Rides &amp; Dispatch</span><span class="nav-badge">{{ $stats['totalJobs'] }}</span></a></li>

      <li class="sidebar-main-title">Pricing &amp; Policy</li>
      <li><a class="sidebar-link" href="#sec-tariffs"><svg viewBox="0 0 24 24" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg><span>Tariffs &amp; Pricing</span></a></li>
      <li><a class="sidebar-link" href="#sec-dispatch"><svg viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1.02 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg><span>Dispatch Limits</span></a></li>

      <li class="sidebar-main-title">Fleet &amp; Partners</li>
      <li><a class="sidebar-link" href="#sec-vehicles"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg><span>Vehicle Verification</span>@if($stats['pendingVehicles'] > 0)<span class="nav-badge">{{ $stats['pendingVehicles'] }}</span>@endif</a></li>
      <li><a class="sidebar-link" href="#sec-models"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg><span>Eligible Models</span></a></li>
      <li><a class="sidebar-link" href="#sec-campaigns"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/></svg><span>Referral Campaigns</span></a></li>

      <li class="sidebar-main-title">Operations</li>
      <li><a class="sidebar-link" href="#sec-support"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><span>Support &amp; Incidents</span>@if($stats['openReports'] > 0)<span class="nav-badge danger">{{ $stats['openReports'] }}</span>@endif</a></li>
      <li><a class="sidebar-link" href="#sec-events"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg><span>Job Event Log</span></a></li>
    </ul>
  </aside>

  <!-- Main Workspace -->
  <div class="page-body-wrapper">
    <!-- Top Bar -->
    <header class="page-main-header">
      <div class="header-left">
        <button type="button" class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Toggle navigation">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <div class="quick-dropdown">
          <button type="button" class="quick-btn" onclick="this.parentElement.classList.toggle('open')">
            <span>Quick Links</span>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          </button>
          <div class="quick-menu">
            <a href="#sec-tariffs">+ New Tariff Version</a>
            <a href="#sec-models">+ Add Eligible Vehicle Model</a>
            <a href="#sec-campaigns">+ Create Referral Campaign</a>
            <a href="#sec-vehicles">Review Pending Vehicles ({{ $stats['pendingVehicles'] }})</a>
            <a href="#sec-support">Resolve Open Reports ({{ $stats['openReports'] }})</a>
          </div>
        </div>

        <span class="nation-pill"><span class="nation-dot"></span> Nigeria Operations Console</span>
      </div>

      <div class="header-right">
        <button type="button" class="icon-btn" onclick="toggleTheme()" title="Toggle dark mode" aria-label="Toggle dark mode">
          <svg viewBox="0 0 24 24" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>
        <a href="#sec-support" class="icon-btn" title="Support alerts" aria-label="Support alerts">
          <svg viewBox="0 0 24 24" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          @if($stats['openReports'] > 0)<span class="dot-count">{{ $stats['openReports'] }}</span>@endif
        </a>
        <div class="operator-pill">
          <div class="operator-avatar">{{ strtoupper(substr($actor, 0, 1)) }}</div>
          <div>
            <div style="font-size:12.5px;font-weight:700;line-height:1.1">{{ $actor }}</div>
            <div style="font-size:10.5px;color:var(--muted)">Operations Admin</div>
          </div>
        </div>
      </div>
    </header>

    <main class="page-body">
      <div class="page-title-bar" id="sec-dashboard">
        <div>
          <h1>Operations overview</h1>
          <p>{{ $rangeLabel }} · Ride, parcel, partner, safety and revenue performance across Nigeria</p>
        </div>
        <div class="dashboard-controls">
          <form class="range-form" method="get" action="{{ route('admin.dashboard') }}">
            <label for="dashboard-range">Period</label>
            <select id="dashboard-range" name="range" onchange="this.form.requestSubmit()" aria-label="Dashboard reporting period">
              @foreach(['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'all' => 'All time'] as $value => $label)
                <option value="{{ $value }}" @selected($range === $value)>{{ $label }}</option>
              @endforeach
            </select>
            <button type="submit">Apply</button>
          </form>
          <a class="export-link" href="{{ route('admin.dashboard', ['range' => $range, 'export' => 'csv']) }}" aria-label="Export current dashboard jobs as CSV">↓ Export CSV</a>
        </div>
      </div>

      @if(session('saved'))
        <div class="alert-banner success" role="status">{{ session('saved') }}</div>
      @endif
      @foreach($errors->all() as $error)
        <div class="alert-banner error" role="alert">{{ $error }}</div>
      @endforeach

      <!-- Row 1: GoCab Welcome + 6 Status Cards | 8 KPI Cards -->
      <div class="grid-12">
        <div class="col-4">
          <div class="card welcome-card">
            <h2>Hello, {{ $actor }} <img src="/images/dashboard/hand.gif" alt=""></h2>
            <p>Monitor rides, parcel deliveries, partner payouts, and regulatory compliance across Nigeria.</p>
            <a href="#sec-tariffs" class="btn-light-cta">Configure Tariffs &rarr;</a>
          </div>

          <div class="status-grid">
            <a href="#sec-rides" class="widget-mini" onclick="filterRides('Requested')">
              <div class="svg-box"><svg viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
              <div><h3>{{ $stats['requested'] }}</h3><p>Requested</p></div>
              <span class="arrow-pill"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="#sec-rides" class="widget-mini" onclick="filterRides('Accepted')">
              <div class="svg-box"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
              <div><h3>{{ $stats['accepted'] }}</h3><p>Accepted</p></div>
              <span class="arrow-pill"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="#sec-rides" class="widget-mini" onclick="filterRides('Active')">
              <div class="svg-box"><svg viewBox="0 0 24 24" stroke-width="2"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg></div>
              <div><h3>{{ $stats['active'] }}</h3><p>Started</p></div>
              <span class="arrow-pill"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="#sec-rides" class="widget-mini" onclick="filterRides('Scheduled')">
              <div class="svg-box"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
              <div><h3>{{ $stats['scheduled'] }}</h3><p>Scheduled</p></div>
              <span class="arrow-pill"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="#sec-rides" class="widget-mini" onclick="filterRides('Cancelled')">
              <div class="svg-box"><svg viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
              <div><h3>{{ $stats['cancelled'] }}</h3><p>Cancelled</p></div>
              <span class="arrow-pill"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="#sec-rides" class="widget-mini" onclick="filterRides('Completed')">
              <div class="svg-box"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
              <div><h3>{{ $stats['completed'] }}</h3><p>Completed</p></div>
              <span class="arrow-pill"><svg viewBox="0 0 24 24" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
          </div>
        </div>

        <div class="col-8" style="display:flex;flex-direction:column;gap:14px;">
          <div class="kpi-grid-4">
            <div class="widget-kpi green-bar">
              <div class="widget-kpi-top">
                <div class="widget-kpi-icon"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                <h3>{{ $stats['approvedVehicles'] }}</h3>
              </div>
              <h4>Verified Fleet</h4>
              <span class="trend-chip">Active vehicles</span>
            </div>
            <div class="widget-kpi gold-bar">
              <div class="widget-kpi-top">
                <div class="widget-kpi-icon"><svg viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
                <h3>{{ $stats['pendingVehicles'] }}</h3>
              </div>
              <h4>Pending Verification</h4>
              <span class="trend-chip {{ $stats['pendingVehicles'] > 0 ? 'warn' : '' }}">{{ $stats['pendingVehicles'] > 0 ? 'Needs review' : 'Queue clear' }}</span>
            </div>
            <div class="widget-kpi blue-bar">
              <div class="widget-kpi-top">
                <div class="widget-kpi-icon"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
                <h3>₦{{ number_format($stats['grossVolume']) }}</h3>
              </div>
              <h4>Gross Volume</h4>
              <span class="trend-chip">Completed fares</span>
            </div>
            <div class="widget-kpi amber-bar">
              <div class="widget-kpi-top">
                <div class="widget-kpi-icon"><svg viewBox="0 0 24 24" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                <h3>₦{{ number_format($stats['totalCommission']) }}</h3>
              </div>
              <h4>Platform Revenue</h4>
              <span class="trend-chip">Partner payouts ₦{{ number_format($stats['partnerPayouts']) }}</span>
            </div>
          </div>

          <!-- GoCab Charts Row: Service Revenue Bar Chart & Service Split -->
          <div class="grid-12" style="flex:1;">
            <div class="col-7">
              <div class="card" style="height:100%">
                <div class="card-head">
                  <h3>Category Volume &amp; Revenue</h3>
                  <span style="font-size:12px;color:var(--muted)">Completed ₦ by tier</span>
                </div>
                @php
                  $maxRev = max(1, collect($categoryStats)->max('revenue'));
                  $maxCnt = max(1, collect($categoryStats)->max('count'));
                @endphp
                <div style="display:flex;flex-direction:column;gap:12px;margin-top:8px;">
                  @foreach($categoryStats as $catName => $catRow)
                    @php
                      $pct = $catRow['revenue'] > 0 ? max(6, round($catRow['revenue'] / $maxRev * 100)) : ($catRow['count'] > 0 ? max(6, round($catRow['count'] / $maxCnt * 100)) : 2);
                    @endphp
                    <div>
                      <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
                        <span style="font-weight:600">{{ $catName }}</span>
                        <span style="color:var(--muted)">{{ $catRow['count'] }} jobs · <strong>₦{{ number_format($catRow['revenue']) }}</strong></span>
                      </div>
                      <div style="height:9px;background:var(--body-bg);border-radius:999px;overflow:hidden;">
                        <div style="height:100%;width:{{ $pct }}%;background:{{ in_array($catName, ['Swift','Economy Delivery','Flexi']) ? 'var(--emerald)' : 'var(--accent-gold)' }};border-radius:999px;"></div>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>

            <div class="col-5">
              <div class="card" style="height:100%;display:flex;flex-direction:column;justify-content:space-between;">
                <div class="card-head">
                  <h3>Workspace Mix</h3>
                  <span style="font-size:12px;color:var(--muted)">{{ $stats['totalOperators'] }} accounts</span>
                </div>
                @php
                  $totalTyped = max(1, $stats['rideJobs'] + $stats['deliveryJobs']);
                  $ridePct = round($stats['rideJobs'] / $totalTyped * 100);
                  $delivPct = 100 - $ridePct;
                @endphp
                <div style="display:flex;align-items:center;gap:18px;margin:6px 0;">
                  <svg width="96" height="96" viewBox="0 0 36 36">
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="var(--body-bg)" stroke-width="3.8"></circle>
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="var(--accent-gold)" stroke-width="3.8" stroke-dasharray="{{ $ridePct }} {{ 100 - $ridePct }}" stroke-dashoffset="25"></circle>
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="var(--emerald)" stroke-width="3.8" stroke-dasharray="{{ $delivPct }} {{ 100 - $delivPct }}" stroke-dashoffset="{{ 25 - $ridePct }}"></circle>
                    <text x="18" y="19.5" text-anchor="middle" font-size="6.5" font-weight="800" fill="currentColor">{{ $stats['totalJobs'] }}</text>
                  </svg>
                  <div style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;">
                    <div style="display:flex;align-items:center;gap:7px;"><span style="width:10px;height:10px;border-radius:3px;background:var(--accent-gold)"></span> Mobility Rides: <strong>{{ $stats['rideJobs'] }}</strong></div>
                    <div style="display:flex;align-items:center;gap:7px;"><span style="width:10px;height:10px;border-radius:3px;background:var(--emerald)"></span> Parcel Deliveries: <strong>{{ $stats['deliveryJobs'] }}</strong></div>
                    <div style="display:flex;align-items:center;gap:7px;"><span style="width:10px;height:10px;border-radius:3px;background:var(--requested)"></span> Eligible Models: <strong>{{ $stats['eligibleModels'] }}</strong></div>
                    <div style="display:flex;align-items:center;gap:7px;"><span style="width:10px;height:10px;border-radius:3px;background:var(--scheduled)"></span> Campaigns: <strong>{{ $stats['activeCampaigns'] }}</strong></div>
                  </div>
                </div>
                <div style="font-size:12px;color:var(--muted);border-top:1px solid var(--border);padding-top:10px;">
                  Active policy: max {{ $policy->max_kg ?? 12 }} kg · {{ $policy->wait_limit ?? 30 }} min wait cap · {{ $policy->service_percent ?? 3 }}% service fee
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Seven-day operating trend and partner onboarding -->
      <div class="grid-12 section-anchor" style="margin-top:18px" id="sec-performance">
        <div class="col-8">
          <section class="card" aria-labelledby="weekly-activity-title">
            <div class="card-head"><div><h2 id="weekly-activity-title">Operations · {{ $trendLabel }}</h2><div style="font-size:12px;color:var(--muted)">Daily completed fare value and total ride / delivery requests</div></div><a class="btn-light-cta" href="/admin/orders">Open dispatch &rarr;</a></div>
            @php
              $maxDailyJobs = max(1, $dailyActivity->max('jobs'));
              $maxDailyRevenue = max(1, $dailyActivity->max('revenue'));
            @endphp
            <div style="overflow-x:auto"><div style="display:grid;grid-template-columns:repeat({{ $trendDays }},minmax(0,1fr));{{ $trendDays > 7 ? 'min-width:900px;' : '' }}gap:12px;align-items:end;min-height:190px;padding:16px 4px 0">
              @foreach($dailyActivity as $day)
                @php
                  $jobHeight = $day['jobs'] ? max(8, round($day['jobs'] / $maxDailyJobs * 100)) : 3;
                  $revenueHeight = $day['revenue'] ? max(8, round($day['revenue'] / $maxDailyRevenue * 100)) : 3;
                @endphp
                <div style="display:flex;flex-direction:column;align-items:center;justify-content:end;height:170px;gap:8px" title="{{ $day['date'] }}: {{ $day['jobs'] }} jobs, ₦{{ number_format($day['revenue']) }} completed fares">
                  <div style="height:132px;width:100%;display:flex;align-items:end;justify-content:center;gap:5px;border-bottom:1px solid var(--border)"><span style="height:{{ $jobHeight }}%;width:14px;max-width:32%;min-height:3px;border-radius:5px 5px 0 0;background:var(--accent-gold)"></span><span style="height:{{ $revenueHeight }}%;width:14px;max-width:32%;min-height:3px;border-radius:5px 5px 0 0;background:var(--emerald)"></span></div>
                  <strong style="font-size:11px">{{ $day['label'] }}</strong><span style="font-size:10px;color:var(--muted)">{{ $day['jobs'] }} jobs</span>
                </div>
              @endforeach
            </div></div>
            <div style="display:flex;gap:18px;margin-top:10px;font-size:11px;color:var(--muted)"><span><i style="display:inline-block;width:9px;height:9px;background:var(--accent-gold);border-radius:2px;margin-right:5px"></i>Jobs created</span><span><i style="display:inline-block;width:9px;height:9px;background:var(--emerald);border-radius:2px;margin-right:5px"></i>Completed fare value</span><span style="margin-left:auto">{{ $today->format('d M Y') }}</span></div>
          </section>
        </div>
        <div class="col-4">
          <section class="card" aria-labelledby="partner-health-title" style="height:100%">
            <div class="card-head"><div><h2 id="partner-health-title">Partner network</h2><div style="font-size:12px;color:var(--muted)">Coverage and onboarding</div></div><a class="btn-light-cta" href="/admin/fleet">Manage fleet &rarr;</a></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:14px 0">
              @foreach([['Customers',$stats['customers'],'/admin/users'],['Mobility',$stats['mobilityPartners'],'/admin/users'],['Pilots',$stats['pilots'],'/admin/users'],['Online now',$stats['onlinePartners'],'/admin/users']] as $tile)
                <a href="{{ $tile[2] }}" style="padding:13px;border:1px solid var(--border);border-radius:10px;background:var(--body-bg)"><span style="display:block;font-size:11px;color:var(--muted)">{{ $tile[0] }}</span><strong style="font-size:22px">{{ number_format($tile[1]) }}</strong></a>
              @endforeach
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-top:12px;border-top:1px solid var(--border);font-size:12px"><span><span class="status-pill completed">{{ $stats['verifiedPartners'] }} verified</span></span><span><span class="status-pill active">{{ $stats['unverifiedPartners'] }} need vehicle verification</span></span></div>
          </section>
        </div>
      </div>

      <div class="grid-12 section-anchor" style="margin-top:18px" id="sec-partner-activity">
        <div class="col-7">
          <section class="card"><div class="card-head"><div><h2>New partner registrations</h2><div style="font-size:12px;color:var(--muted)">Latest mobility, pilot and service accounts</div></div><a class="btn-light-cta" href="/admin/users">View directory &rarr;</a></div>
            <div class="table-wrap"><table><thead><tr><th>Partner</th><th>Role</th><th>Joined</th><th>Verification</th></tr></thead><tbody>
              @forelse($recentPartners as $partner)
                @php
                  $roles = json_decode($partner->roles, true) ?: [];
                  $isVerified = $verifiedPartnerIds->contains($partner->id);
                @endphp
                <tr><td><strong>{{ $partner->name }}</strong><div style="font-size:11px;color:var(--muted)">Account #{{ $partner->id }}</div></td><td><div class="role-list">@foreach(array_intersect($partnerRoles, $roles) as $role)<span class="status-pill">{{ $role }}</span>@endforeach</div></td><td>{{ \Illuminate\Support\Carbon::parse($partner->created_at)->format('d M Y') }}</td><td><span class="status-pill {{ $isVerified ? 'completed' : 'active' }}">{{ $isVerified ? 'Vehicle verified' : 'Needs verification' }}</span></td></tr>
              @empty<tr><td colspan="4" style="padding:24px;text-align:center;color:var(--muted)">No partner accounts registered yet.</td></tr>@endforelse
            </tbody></table></div>
          </section>
        </div>
        <div class="col-5">
          <section class="card" style="height:100%"><div class="card-head"><div><h2>Needs attention</h2><div style="font-size:12px;color:var(--muted)">Outstanding operational queues</div></div></div>
            <a href="/admin/orders?assignment=unassigned" style="display:flex;justify-content:space-between;align-items:center;padding:13px 0;border-bottom:1px solid var(--border)"><span>Unassigned ride &amp; delivery requests</span><span class="status-pill {{ $stats['unassignedBacklog'] ? 'active' : 'completed' }}">{{ $stats['unassignedBacklog'] }} waiting</span></a>
            <a href="/admin/deliveries" style="display:flex;justify-content:space-between;align-items:center;padding:13px 0;border-bottom:1px solid var(--border)"><span>Unresolved delivery exceptions</span><span class="status-pill {{ $stats['openDeliveryExceptions'] ? 'cancelled' : 'completed' }}">{{ $stats['openDeliveryExceptions'] }} open</span></a>
            <a href="/admin/fleet" style="display:flex;justify-content:space-between;align-items:center;padding:13px 0;border-bottom:1px solid var(--border)"><span>Vehicle applications</span><span class="status-pill {{ $stats['pendingVehicles'] ? 'active' : 'completed' }}">{{ $stats['pendingVehicles'] }} pending</span></a>
            <a href="/admin/support" style="display:flex;justify-content:space-between;align-items:center;padding:13px 0;border-bottom:1px solid var(--border)"><span>Support reports</span><span class="status-pill {{ $stats['openReports'] ? 'cancelled' : 'completed' }}">{{ $stats['openReports'] }} open</span></a>
            <a href="/admin/support" style="display:flex;justify-content:space-between;align-items:center;padding:13px 0"><span>Safety SOS alerts</span><span class="status-pill {{ $stats['openSos'] ? 'cancelled' : 'completed' }}">{{ $stats['openSos'] }} active</span></a>
          </section>
        </div>
      </div>

      <!-- Row 2: Recent Rides & Dispatches + Top Partners -->
      <div class="grid-12 section-anchor" id="sec-rides">
        <div class="col-8">
          <div class="card">
            <div class="card-head" style="flex-wrap:wrap">
              <div><h2>Recent Rides &amp; Parcel Dispatches</h2><span style="font-size:12px;color:var(--muted)">Latest {{ $jobs->count() }} jobs in {{ strtolower($rangeLabel) }}</span></div>
              <a class="btn-light-cta" href="/admin/orders">All orders &rarr;</a>
              <input class="table-search" type="search" id="job-search" placeholder="Search ID, route, customer or partner · /" oninput="applyRideFilters()" aria-label="Search recent jobs">
            </div>
            <div class="tab-strip" id="ride-filter-tabs">
              <button type="button" class="tab-btn active" data-filter="All" onclick="filterRides('All', this)">All</button>
              <button type="button" class="tab-btn" data-filter="Unassigned" onclick="filterRides('Unassigned', this)">Unassigned ({{ $visibleUnassignedJobs }})</button>
              <button type="button" class="tab-btn" data-filter="Requested" onclick="filterRides('Requested', this)">Requested</button>
              <button type="button" class="tab-btn" data-filter="Accepted" onclick="filterRides('Accepted', this)">Accepted</button>
              <button type="button" class="tab-btn" data-filter="Active" onclick="filterRides('Active', this)">In Progress</button>
              <button type="button" class="tab-btn" data-filter="Scheduled" onclick="filterRides('Scheduled', this)">Scheduled</button>
              <button type="button" class="tab-btn" data-filter="Completed" onclick="filterRides('Completed', this)">Completed</button>
              <button type="button" class="tab-btn" data-filter="Cancelled" onclick="filterRides('Cancelled', this)">Cancelled</button>
            </div>

            @if($jobs->count())
              <div class="table-wrap">
                <table id="recent-rides-table">
                  <thead>
                    <tr>
                      <th>Job ID</th>
                      <th>Route &amp; Schedule</th>
                      <th>Tier</th>
                      <th>Customer / Partner</th>
                      <th>Fare</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($jobs as $job)
                      @php
                        $st = $job['status'];
                        $isSched = (($job['details']['schedule'] ?? 0) > 0);
                        $pillClass = match($st) {
                          'Requested' => 'requested',
                          'Accepted' => 'accepted',
                          'Arrived', 'In progress', 'At destination' => 'active',
                          'Completed' => 'completed',
                          default => 'cancelled'
                        };
                        $filterGroup = in_array($st, ['Arrived','In progress','At destination']) ? 'Active' : (in_array($st, ['Cancelled','Delivery failed','Returned']) ? 'Cancelled' : $st);
                      @endphp
                      <tr data-status="{{ $filterGroup }}" data-scheduled="{{ $isSched ? '1' : '0' }}" data-unassigned="{{ empty($job['assignee_id']) && $st === 'Requested' ? '1' : '0' }}" data-search="{{ strtolower($job['code'].' '.$job['id'].' '.($job['details']['pickup'] ?? '').' '.($job['details']['destination'] ?? '').' '.($job['details']['category'] ?? '').' '.$job['creator_name'].' '.($job['assignee_name'] ?? '').' '.$st) }}">
                        <td><span class="id-chip">{{ $job['code'] }}</span></td>
                        <td>
                          <div style="font-weight:600">{{ $job['details']['pickup'] ?? '—' }} &rarr; {{ $job['details']['destination'] ?? '—' }}</div>
                          <div style="font-size:11.5px;color:var(--muted)">
                            {{ $job['quote']['distance'] ?? 0 }} km
                            @if($isSched)
                              · <span style="color:var(--scheduled);font-weight:600">{{ $job['details']['scheduled_at'] ?? (($job['details']['schedule'] ?? 0).' min') }}</span>
                            @endif
                          </div>
                        </td>
                        <td><span style="font-weight:600">{{ $job['details']['category'] ?? '—' }}</span></td>
                        <td>
                          <div>{{ $job['creator_name'] }}</div>
                          @if($job['assignee_name'])
                            <div style="font-size:11.5px;color:var(--muted)">Assigned: {{ $job['assignee_name'] }}</div>
                          @endif
                        </td>
                        <td style="font-weight:700;font-variant-numeric:tabular-nums">₦{{ number_format(($job['quote']['fare'] ?? 0) + $job['wait_fee']) }}</td>
                        <td><span class="status-pill {{ $pillClass }}">{{ $st }}</span></td>
                      </tr>
                    @endforeach
                    <tr id="no-job-results" hidden><td colspan="6" style="padding:22px;text-align:center;color:var(--muted)">No jobs match this filter. Try another status or search term.</td></tr>
                  </tbody>
                </table>
              </div>
            @else
              <div class="empty-state">
                <img src="/images/dashboard/data-not-found.svg" alt="No rides">
                <div>No ride or parcel bookings recorded yet.</div>
              </div>
            @endif
          </div>
        </div>

        <div class="col-4">
          <div class="card" style="height:100%">
            <div class="card-head">
              <h2>Top Partners</h2>
              <span style="font-size:12px;color:var(--muted)">By net earnings</span>
            </div>
            @if($topOperators->count())
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Partner</th><th>Jobs</th><th>Earnings</th></tr></thead>
                  <tbody>
                    @foreach($topOperators as $op)
                      <tr>
                        <td>
                          <div class="driver-cell">
                            <div class="initial-circle">{{ strtoupper(substr($op['name'], 0, 1)) }}</div>
                            <strong>{{ $op['name'] }}</strong>
                          </div>
                        </td>
                        <td>{{ $op['jobs'] }}</td>
                        <td style="font-weight:700;color:var(--emerald)">₦{{ number_format($op['earnings']) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <div class="empty-state">
                <img src="/images/dashboard/data-not-found.svg" alt="No partners">
                <div>Completed partner payouts appear here.</div>
              </div>
            @endif
          </div>
        </div>
      </div>

      <!-- Vehicle Verification & Fleet -->
      <section class="card section-anchor" id="sec-vehicles">
        <div class="card-head">
          <h2>Vehicle verification</h2>
          <span class="status-pill {{ $vehicles->count() ? 'active' : 'completed' }}">{{ $vehicles->count() }} awaiting review</span>
        </div>
        @forelse($vehicles as $v)
          <div class="vehicle-review-item">
            <div>
              <h3 style="margin:0 0 4px;font-size:15px">{{ $v->make }} {{ $v->model }} · {{ $v->year }}</h3>
              <div style="color:var(--muted);font-size:13px">{{ $v->registration }} · {{ $v->category }} · {{ $v->seats }} seats · {{ $v->bags }} bags · {{ $v->condition }}</div>
              <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;">
                @foreach(json_decode($v->files, true) as $type => $file)
                  <a href="/vehicles/{{ $v->id }}/{{ $type }}" class="btn-outline">{{ $type }} &darr;</a>
                @endforeach
              </div>
            </div>
            <form method="post" action="/vehicles/{{ $v->id }}" style="display:flex;gap:8px;flex-wrap:wrap;">
              @csrf
              <button name="decision" value="Approved" class="btn-primary">Verify documents, condition and approve</button>
              <button name="decision" value="Declined" class="btn-danger">Decline</button>
            </form>
          </div>
        @empty
          <p style="color:var(--muted);margin:0 0 14px">No vehicles awaiting review.</p>
        @endforelse

        @if($allVehicles->count())
          <div class="table-wrap" style="margin-top:12px;">
            <table>
              <thead><tr><th>Vehicle</th><th>Plate</th><th>Class</th><th>Capacity</th><th>Status</th><th>Reviewer</th></tr></thead>
              <tbody>
                @foreach($allVehicles as $fv)
                  <tr>
                    <td><strong>{{ $fv->make }} {{ $fv->model }}</strong> ({{ $fv->year }})</td>
                    <td><span class="id-chip">{{ $fv->registration }}</span></td>
                    <td>{{ $fv->category }}</td>
                    <td>{{ $fv->seats }} seats · {{ $fv->bags }} bags</td>
                    <td><span class="status-pill {{ $fv->status === 'Approved' ? 'completed' : ($fv->status === 'Pending review' ? 'active' : 'cancelled') }}">{{ $fv->status }}</span></td>
                    <td style="color:var(--muted)">{{ $fv->reviewer ?? '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </section>

      <!-- Tariffs & Pricing -->
      <div class="grid-12 section-anchor" id="sec-tariffs">
        <div class="col-5">
          <div class="card">
            <div class="card-head"><h2>New tariff version</h2></div>
            <form method="post" action="/tariffs" class="form-grid">
              @csrf
              <div class="field">
                <label>Category</label>
                <select name="category">
                  @foreach($rules->unique('category') as $rule)
                    <option>{{ $rule->category }}</option>
                  @endforeach
                </select>
              </div>
              @foreach(['base'=>'Base fare (NGN)','per_km'=>'Per kilometre (NGN)','per_kg'=>'Package kilogram (NGN)','per_litre'=>'Package litre (NGN)','handling'=>'Extra handling (NGN)','commission'=>'Commission (%)','grace'=>'Free waiting (minutes)','waiting'=>'Waiting rate (NGN/min)'] as $key => $label)
                <div class="field">
                  <label>{{ $label }}</label>
                  <input name="{{ $key }}" type="number" min="0" required>
                </div>
              @endforeach
              <div class="field">
                <label>Effective from (UTC)</label>
                <input name="effective_at" type="datetime-local" required>
              </div>
              <div class="field">
                <label>Reason</label>
                <input name="reason" maxlength="200" required placeholder="e.g. Fuel index adjustment">
              </div>
              <div style="grid-column:1 / -1;">
                <button class="btn-primary">Save tariff</button>
              </div>
            </form>
          </div>
        </div>

        <div class="col-7">
          <div class="card" style="height:100%">
            <div class="card-head">
              <h2>Tariff history</h2>
              <span style="font-size:12px;color:var(--muted)">{{ $rules->count() }} versions</span>
            </div>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Category</th><th>Effective (UTC)</th><th>Base + per km</th><th>Wait / Grace</th><th>Commission</th><th>Changed by</th><th>Reason</th></tr></thead>
                <tbody>
                  @foreach($rules as $rule)
                    <tr>
                      <td><strong>{{ $rule->category }}</strong></td>
                      <td style="white-space:nowrap">{{ $rule->effective_at }}</td>
                      <td>₦{{ number_format($rule->base) }} + ₦{{ number_format($rule->per_km) }}</td>
                      <td>₦{{ $rule->waiting }}/min ({{ $rule->grace }}m)</td>
                      <td>{{ $rule->commission }}%</td>
                      <td>{{ $rule->actor }}</td>
                      <td style="color:var(--muted)">{{ $rule->reason }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Dispatch Limits & Eligible Models -->
      <div class="grid-12 section-anchor" id="sec-dispatch">
        <div class="col-6">
          <div class="card">
            <div class="card-head"><h2>Dispatch limits and compensation</h2></div>
            <form method="post" action="/dispatch" class="form-grid">
              @csrf
              @foreach(['flexi_limit'=>'Flexi batch maximum (1–10)','max_kg'=>'Load limit (kg)','max_litres'=>'Volume limit (litres)','max_side_cm'=>'Longest package side (cm)','shared_seats'=>'Shared passenger limit (1–4)','wait_limit'=>'Maximum billable minutes','service_percent'=>'Service commission (%)'] as $key => $label)
                <div class="field">
                  <label>{{ $label }}</label>
                  <input name="{{ $key }}" type="number" value="{{ $policy->$key ?? '' }}" required>
                </div>
              @endforeach
              <div class="field">
                <label>Reason</label>
                <input name="reason" required placeholder="Policy update note">
              </div>
              <div style="grid-column:1 / -1;">
                <button class="btn-primary">Update policy</button>
              </div>
            </form>
          </div>
        </div>

        <div class="col-6" id="sec-models">
          <div class="card">
            <div class="card-head"><h2>Eligible vehicle models</h2></div>
            <form action="/models" method="post" class="form-grid" style="margin-bottom:16px;">
              @csrf
              <div class="field"><label>Make</label><input name="make" required placeholder="e.g. Honda"></div>
              <div class="field"><label>Model</label><input name="model" required placeholder="e.g. Accord"></div>
              <div class="field"><label>Minimum year</label><input name="min_year" type="number" required placeholder="2020"></div>
              <div class="field">
                <label>Classification</label>
                <select name="category"><option>Economy Ride</option><option>VIP</option><option>First Class</option></select>
              </div>
              <div style="grid-column:1 / -1;">
                <button class="btn-dark">Add eligibility rule</button>
              </div>
            </form>

            <div class="table-wrap">
              <table>
                <thead><tr><th>Make &amp; Model</th><th>Min Year</th><th>Class</th><th>Added By</th></tr></thead>
                <tbody>
                  @foreach($models as $m)
                    <tr>
                      <td><strong>{{ $m->make }} {{ $m->model }}</strong></td>
                      <td>{{ $m->min_year }}+</td>
                      <td><span class="status-pill accepted">{{ $m->category }}</span></td>
                      <td style="color:var(--muted)">{{ $m->actor }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Referral Campaigns & Support -->
      <div class="grid-12 section-anchor" id="sec-campaigns">
        <div class="col-5">
          <div class="card">
            <div class="card-head"><h2>Create referral campaign</h2></div>
            <form method="post" action="/campaigns" class="form-grid">
              @csrf
              <div class="field"><label>Campaign name</label><input name="title" required placeholder="e.g. Abuja Launch Bonus"></div>
              <div class="field"><label>Completed jobs per referral</label><input type="number" min="1" name="target" required></div>
              <div class="field"><label>Bonus (NGN)</label><input type="number" min="1" name="reward" required></div>
              <div class="field"><label>Starts (UTC)</label><input name="starts" type="datetime-local" required></div>
              <div class="field"><label>Ends (UTC)</label><input name="ends" type="datetime-local" required></div>
              <div style="grid-column:1 / -1;">
                <button class="btn-primary">Create campaign</button>
              </div>
            </form>

            @if($campaigns->count())
              <div class="table-wrap" style="margin-top:16px;">
                <table>
                  <thead><tr><th>Campaign</th><th>Target</th><th>Bonus</th><th>Window (UTC)</th></tr></thead>
                  <tbody>
                    @foreach($campaigns as $camp)
                      <tr>
                        <td><strong>{{ $camp->title }}</strong></td>
                        <td>{{ $camp->target }} jobs</td>
                        <td style="font-weight:700;color:var(--emerald)">₦{{ number_format($camp->reward) }}</td>
                        <td style="font-size:11.5px;color:var(--muted)">{{ $camp->starts }} &rarr; {{ $camp->ends }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
          </div>
        </div>

        <div class="col-7" id="sec-support">
          <div class="card">
            <div class="card-head">
              <h2>Support and incidents</h2>
              <span class="status-pill {{ $stats['openReports'] ? 'cancelled' : 'completed' }}">{{ $stats['openReports'] }} open</span>
            </div>
            @forelse($reports as $report)
              <div class="support-card">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                  <span class="id-chip">Booking {{ substr($report->job_id, 0, 8) }}</span>
                  <span class="status-pill {{ $report->status === 'Open' ? 'cancelled' : 'completed' }}">{{ $report->status }}</span>
                </div>
                <p style="margin:0 0 8px;font-weight:500">{{ $report->message }}</p>
                @if($report->status === 'Open')
                  <form method="post" action="/support/{{ $report->id }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">
                    @csrf
                    <div class="field" style="flex:1;min-width:200px;">
                      <label>Reply</label>
                      <input name="reply" required maxlength="240" placeholder="Resolution details for customer/partner">
                    </div>
                    <button class="btn-primary">Resolve report</button>
                  </form>
                @else
                  <div style="font-size:12.5px;color:var(--emerald);font-weight:600">Resolved: {{ $report->reply }}</div>
                @endif
              </div>
            @empty
              <p style="color:var(--muted);margin:0">No reports yet.</p>
            @endforelse
          </div>
        </div>
      </div>

      <!-- Live SOS Alerts, Online Partners & Admin Audit Trail -->
      <div class="grid-12 section-anchor" id="sec-safety">
        <div class="col-5">
          <div class="card">
            <div class="card-head">
              <h2>Safety SOS &amp; Online Partners</h2>
              <span class="status-pill accepted">{{ $onlinePartners->count() }} online</span>
            </div>
            @forelse($sosAlerts as $sos)
              <div class="support-card" style="border-color:{{ $sos->status === 'open' ? '#f5c2be' : 'var(--border)' }}">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                  <span class="id-chip">SOS #{{ $sos->id }}</span>
                  <span class="status-pill {{ $sos->status === 'open' ? 'cancelled' : 'completed' }}">{{ strtoupper($sos->status) }}</span>
                </div>
                <p style="margin:0 0 8px;font-weight:500">{{ $sos->message }}</p>
                @if($sos->status === 'open')
                  <form method="post" action="/sos/{{ $sos->id }}">
                    @csrf
                    <button class="btn-danger">Resolve SOS</button>
                  </form>
                @else
                  <div style="font-size:12px;color:var(--muted)">Resolved by {{ $sos->resolved_by }}</div>
                @endif
              </div>
            @empty
              <p style="color:var(--muted);margin:0 0 12px">No active SOS alerts.</p>
            @endforelse

            @if($onlinePartners->count())
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Partner</th><th>Role</th><th>City</th></tr></thead>
                  <tbody>
                    @foreach($onlinePartners as $op)
                      <tr>
                        <td><strong>{{ $op->name }}</strong></td>
                        <td>{{ $op->role }}</td>
                        <td>{{ $op->city }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
          </div>
        </div>

        <div class="col-7">
          <div class="card">
            <div class="card-head">
              <h2>Admin audit history</h2>
              <span style="font-size:12px;color:var(--muted)">Latest {{ $auditLogs->count() }} changes</span>
            </div>
            @if($auditLogs->count())
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Actor</th><th>Action</th><th>Entity</th><th>Reason</th><th>Timestamp (UTC)</th></tr></thead>
                  <tbody>
                    @foreach($auditLogs as $log)
                      <tr>
                        <td><strong>{{ $log->actor }}</strong></td>
                        <td><span class="id-chip">{{ $log->action }}</span></td>
                        <td>{{ $log->entity_type }} #{{ substr($log->entity_id, 0, 8) }}</td>
                        <td style="color:var(--muted)">{{ $log->reason ?: '—' }}</td>
                        <td style="white-space:nowrap;color:var(--muted)">{{ $log->created_at }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <p style="color:var(--muted);margin:0">No admin changes recorded yet.</p>
            @endif
          </div>
        </div>
      </div>

      <!-- Delivery Batches & Exceptions -->
      <div class="grid-12 section-anchor" id="sec-deliveries">
        <div class="col-6">
          <div class="card">
            <div class="card-head">
              <h2>Active Flexi delivery batches</h2>
              <span style="font-size:12px;color:var(--muted)">{{ $deliveryBatches->count() }} batches</span>
            </div>
            @if($deliveryBatches->count())
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Batch</th><th>Packages</th><th>Weight</th><th>Volume</th><th>Status</th></tr></thead>
                  <tbody>
                    @foreach($deliveryBatches as $batch)
                      <tr>
                        <td><span class="id-chip">{{ $batch->batch_code }}</span></td>
                        <td>{{ $batch->package_count }} / 10</td>
                        <td>{{ $batch->total_weight_kg }} kg</td>
                        <td>{{ $batch->total_litres }} L</td>
                        <td><span class="status-pill accepted">{{ $batch->status }}</span></td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <p style="color:var(--muted);margin:0">No Flexi batches active yet.</p>
            @endif
          </div>
        </div>

        <div class="col-6">
          <div class="card">
            <div class="card-head">
              <h2>Delivery exceptions &amp; returns</h2>
              <span style="font-size:12px;color:var(--muted)">{{ $deliveryExceptions->count() }} logged</span>
            </div>
            @if($deliveryExceptions->count())
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Order</th><th>Reason</th><th>Notes</th><th>Return</th></tr></thead>
                  <tbody>
                    @foreach($deliveryExceptions as $ex)
                      <tr>
                        <td><span class="id-chip">{{ substr($ex->order_id, 0, 8) }}</span></td>
                        <td>{{ str_replace('_', ' ', $ex->reason_code) }}</td>
                        <td style="color:var(--muted)">{{ $ex->notes }}</td>
                        <td><span class="status-pill {{ $ex->return_initiated ? 'cancelled' : 'requested' }}">{{ $ex->return_initiated ? 'Return' : 'Hold' }}</span></td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <p style="color:var(--muted);margin:0">No failed delivery exceptions logged.</p>
            @endif
          </div>
        </div>
      </div>

      <!-- Latest Job Events Audit Log -->
      <section class="card section-anchor" id="sec-events">
        <div class="card-head">
          <h2>Latest job events</h2>
          <span style="font-size:12px;color:var(--muted)">Audit trail</span>
        </div>
        @if($events->count())
          <div class="table-wrap">
            <table>
              <thead><tr><th>Status</th><th>Booking</th><th>Account</th><th>Timestamp (UTC)</th><th>Note</th></tr></thead>
              <tbody>
                @foreach($events as $event)
                  <tr>
                    <td><span class="status-pill accepted">{{ $event->status }}</span></td>
                    <td><span class="id-chip">{{ substr($event->job_id, 0, 8) }}</span></td>
                    <td>#{{ $event->actor }}</td>
                    <td style="white-space:nowrap;color:var(--muted)">{{ $event->created_at }}</td>
                    <td>{{ $event->note ?: '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <p style="color:var(--muted);margin:0">No booking events yet.</p>
        @endif
      </section>
    </main>
  </div>
</div>

<script>
  function toggleTheme() {
    document.body.classList.toggle('dark');
    try {
      localStorage.setItem('gara-admin-dark', document.body.classList.contains('dark') ? '1' : '0');
    } catch (e) {}
  }
  try {
    if (localStorage.getItem('gara-admin-dark') === '1') {
      document.body.classList.add('dark');
    }
  } catch (e) {}

  function filterSidebar() {
    var q = (document.getElementById('menu-item-search').value || '').trim().toLowerCase();
    var items = Array.from(document.querySelectorAll('#sidebar-menu > li'));
    var anyMatch = false;
    items.forEach(function(item, index) {
      if (item.classList.contains('sidebar-empty')) return;
      if (item.classList.contains('sidebar-main-title')) {
        var groupMatches = !q;
        for (var next = index + 1; next < items.length && !items[next].classList.contains('sidebar-main-title'); next++) {
          var groupLink = items[next].querySelector('.sidebar-link');
          if (groupLink && groupLink.textContent.toLowerCase().includes(q)) groupMatches = true;
        }
        item.style.display = groupMatches ? '' : 'none';
        return;
      }
      var link = item.querySelector('.sidebar-link');
      if (!link) return;
      var visible = !q || link.textContent.toLowerCase().includes(q);
      item.style.display = visible ? '' : 'none';
      anyMatch = anyMatch || visible;
    });
    document.getElementById('sidebar-empty').style.display = q && !anyMatch ? 'block' : 'none';
  }

  var activeRideFilter = 'All';
  function applyRideFilters() {
    var query = (document.getElementById('job-search')?.value || '').trim().toLowerCase();
    var visibleCount = 0;
    document.querySelectorAll('#recent-rides-table tbody tr[data-status]').forEach(function(tr) {
      var statusMatches = activeRideFilter === 'All'
        || (activeRideFilter === 'Scheduled' && tr.dataset.scheduled === '1')
        || (activeRideFilter === 'Unassigned' && tr.dataset.unassigned === '1')
        || tr.dataset.status === activeRideFilter;
      var textMatches = !query || (tr.dataset.search || '').includes(query);
      tr.hidden = !(statusMatches && textMatches);
      if (!tr.hidden) visibleCount++;
    });
    var emptyRow = document.getElementById('no-job-results');
    if (emptyRow) emptyRow.hidden = visibleCount > 0;
  }

  function filterRides(status, btn) {
    activeRideFilter = status;
    document.querySelectorAll('#ride-filter-tabs .tab-btn').forEach(function(button) {
      button.classList.toggle('active', button === btn || (!btn && button.dataset.filter === status));
    });
    applyRideFilters();
  }

  document.querySelectorAll('#sidebar-menu .sidebar-link').forEach(function(link) {
    link.addEventListener('click', function() {
      document.querySelectorAll('#sidebar-menu .sidebar-link').forEach(function(l) { l.classList.remove('active'); });
      link.classList.add('active');
      document.getElementById('sidebar').classList.remove('open');
    });
  });

  if ('IntersectionObserver' in window) {
    var sectionObserver = new IntersectionObserver(function(entries) {
      entries.forEach(function(entry) {
        if (!entry.isIntersecting) return;
        var activeLink = document.querySelector('#sidebar-menu .sidebar-link[href="#' + entry.target.id + '"]');
        if (!activeLink) return;
        document.querySelectorAll('#sidebar-menu .sidebar-link').forEach(function(link) { link.classList.remove('active'); });
        activeLink.classList.add('active');
      });
    }, { rootMargin: '-16% 0px -72% 0px', threshold: 0 });
    document.querySelectorAll('main [id^="sec-"]').forEach(function(section) { sectionObserver.observe(section); });
  }

  document.querySelectorAll('.quick-menu a').forEach(function(link) {
    link.addEventListener('click', function() { link.closest('.quick-dropdown').classList.remove('open'); });
  });
  document.addEventListener('click', function(event) {
    document.querySelectorAll('.quick-dropdown.open').forEach(function(menu) {
      if (!menu.contains(event.target)) menu.classList.remove('open');
    });
  });
  document.addEventListener('keydown', function(event) {
    if (event.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
      event.preventDefault();
      document.getElementById('job-search')?.focus();
    }
    if (event.key === 'Escape') {
      document.querySelectorAll('.quick-dropdown.open').forEach(function(menu) { menu.classList.remove('open'); });
      var search = document.getElementById('job-search');
      if (document.activeElement === search) { search.value = ''; applyRideFilters(); search.blur(); }
    }
  });
</script>
</body>
</html>
