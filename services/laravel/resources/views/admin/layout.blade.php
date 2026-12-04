<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $title ?? 'Gara Operations' }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{--primary:#202020;--gold:#ffca20;--green:#199675;--green-soft:#eaf6f3;--side:linear-gradient(178.98deg,#199675 -453.29%,#212121 91.53%);--body:#f6f7f7;--card:#fff;--border:#e8ebf2;--text:#222;--muted:#777;--radius:12px;--shadow:0 4px 18px rgba(17,24,39,.05)}
    *{box-sizing:border-box}body{margin:0;font:14px/1.5 Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:var(--body);color:var(--text)}a{color:inherit;text-decoration:none}.shell{display:flex;min-height:100vh}.side{width:256px;flex-shrink:0;background:var(--side);color:white;position:fixed;inset:0 auto 0 0;padding:18px 12px;overflow-y:auto}.brand{font-size:20px;font-weight:800;padding:8px 12px 22px;border-bottom:1px solid #ffffff18}.brand span{color:var(--gold)}.brand small{display:block;font-size:11px;color:#ffffff90;font-weight:500}.nav-search{position:relative;margin:12px 5px 8px}.nav-search input{width:100%;height:36px;border:1px solid #ffffff24;border-radius:8px;background:#ffffff10;color:white;padding:0 34px 0 11px;font:12px Inter,sans-serif;outline:none}.nav-search input::placeholder{color:#ffffff8a}.nav-search input:focus{border-color:#ffca20}.nav-search svg{position:absolute;right:10px;top:10px;width:16px;height:16px;stroke:#ffffff8a;fill:none}.nav-title{font-size:10px;font-weight:700;letter-spacing:.9px;color:#ffffff73;text-transform:uppercase;padding:17px 12px 6px}.nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;color:#ffffffd1;font-size:13px;margin:2px 0;transition:background .18s,color .18s}.nav a:hover,.nav a.active{background:#ffffff20;color:white}.nav a.active{box-shadow:inset 3px 0 var(--gold)}.nav svg{width:17px;height:17px;stroke:currentColor;fill:none;flex-shrink:0}.badge{margin-left:auto;background:var(--gold);color:#111;border-radius:999px;padding:2px 7px;font-size:10px;font-weight:700}.content{margin-left:256px;width:calc(100% - 256px);min-width:0}.header{height:62px;position:sticky;top:0;background:var(--card);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 28px;z-index:5}.header-title{font-weight:700}.admin{font-size:12px;color:var(--muted)}main{max-width:1500px;margin:auto;padding:28px}.page-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:22px}.eyebrow{font-size:11px;text-transform:uppercase;letter-spacing:.8px;color:var(--green);font-weight:700}.h1{font-size:26px;line-height:1.2;margin:4px 0;font-weight:800;letter-spacing:-.5px}.muted{color:var(--muted)}.cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}.metric-card,.panel{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}.metric-card{padding:17px}.metric-label{font-size:12px;color:var(--muted);font-weight:600}.metric{font-size:24px;font-weight:800;margin-top:7px}.metric-note{font-size:11px;color:var(--muted);margin-top:3px}.panel{padding:20px;margin-bottom:18px}.panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.panel-title{font-size:15px;font-weight:700;margin:0}.toolbar{display:flex;align-items:center;gap:10px;margin-bottom:14px}.search{height:38px;border:1px solid var(--border);border-radius:8px;padding:0 12px;font:inherit;min-width:230px;background:var(--card);color:var(--text)}.btn{border:0;border-radius:8px;padding:9px 12px;background:var(--green);color:#fff;font:600 12px Inter,sans-serif;cursor:pointer;white-space:nowrap}.btn-light{background:var(--green-soft);color:var(--green)}.table-wrap{overflow:auto}.table{width:100%;border-collapse:collapse;font-size:12.5px}.table th{text-align:left;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.55px;font-weight:700;white-space:nowrap}.table th,.table td{padding:12px 10px;border-bottom:1px solid var(--border);vertical-align:middle;white-space:nowrap}.table tbody tr:hover{background:#19967508}.pill{display:inline-flex;align-items:center;border-radius:999px;padding:4px 9px;font-size:10.5px;font-weight:700;background:#f1f3f5;color:#555}.pill.green{background:#e5f5ed;color:#18794e}.pill.amber{background:#fff3d2;color:#9a6700}.pill.red{background:#fde9e7;color:#b42318}.empty{padding:30px;text-align:center;color:var(--muted)}.pagination{padding-top:16px}.pagination nav{display:flex;justify-content:space-between;align-items:center}.pagination a,.pagination span{padding:7px 10px;border:1px solid var(--border);border-radius:7px;font-size:12px}.split{display:grid;grid-template-columns:1fr 1fr;gap:18px}
    @media(max-width:1000px){.cards{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.side{position:static;width:100%;padding:10px}.shell{display:block}.nav{display:flex;overflow:auto;gap:4px;padding-bottom:4px}.nav-group{display:contents}.nav-title{display:none}.nav-search{margin:8px 4px}.nav-search input{max-width:360px}.nav a{white-space:nowrap;padding:9px 10px}.brand{padding:4px 10px 12px}.content{margin:0;width:100%}.header{position:static;padding:0 18px}main{padding:18px}.page-head{display:block}.split{grid-template-columns:1fr}}@media(max-width:480px){.cards{grid-template-columns:1fr 1fr}.metric{font-size:20px}.search{min-width:0;width:100%}.panel{padding:14px}}
  </style>
</head>
<body><div class="shell"><aside class="side"><div class="brand">Gara<span>.</span><small>Nigeria Operations</small></div>
  <div class="nav-search"><input id="admin-menu-search" type="search" placeholder="Search menu" aria-label="Search menu"><svg viewBox="0 0 24 24" stroke-width="2"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg></div>
  <nav class="nav" id="admin-menu">
    <section class="nav-group"><div class="nav-title">Home</div>
      <a href="/" data-menu-item class="{{ request()->path() === '/' ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard</a>
    </section>
    <section class="nav-group"><div class="nav-title">User management</div>
      <a href="/admin/users" data-menu-item class="{{ request()->is('admin/users') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M17 14a5 5 0 0 1 4 6"/></svg>Users &amp; partners</a>
      <a href="/admin/fleet" data-menu-item class="{{ request()->is('admin/fleet') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1L2 12v4h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>Fleet &amp; compliance</a>
    </section>
    <section class="nav-group"><div class="nav-title">Ride &amp; delivery management</div>
      <a href="/admin/orders" data-menu-item class="{{ request()->is('admin/orders') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>Rides &amp; dispatch</a>
      <a href="/admin/deliveries" data-menu-item class="{{ request()->is('admin/deliveries') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M3 6h13v12H3zM16 10h3l3 3v5h-6z"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/></svg>Deliveries</a>
    </section>
    <section class="nav-group"><div class="nav-title">Financial management</div>
      <a href="/admin/finance" data-menu-item class="{{ request()->is('admin/finance') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg>Finance &amp; payouts</a>
      <a href="/admin/pricing" data-menu-item class="{{ request()->is('admin/pricing') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>Pricing &amp; policies</a>
    </section>
    <section class="nav-group"><div class="nav-title">Service &amp; system management</div>
      <a href="/admin/support" data-menu-item class="{{ request()->is('admin/support') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>Support &amp; safety</a>
      <a href="/admin/audit" data-menu-item class="{{ request()->is('admin/audit') ? 'active' : '' }}"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg>Audit &amp; activity</a>
    </section>
  </nav></aside><div class="content"><header class="header"><span class="header-title">Gara Operations Console</span><div style="display:flex;align-items:center;gap:16px"><span class="admin">{{ $actor ?? 'Operations Admin' }} · Admin</span><form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" class="btn btn-light" style="padding:8px 11px">Sign out</button></form></div></header><main>@yield('content')</main></div></div>
<script>
  (() => {
    const input = document.getElementById('admin-menu-search');
    const groups = [...document.querySelectorAll('#admin-menu .nav-group')];
    input?.addEventListener('input', () => {
      const query = input.value.trim().toLocaleLowerCase();
      groups.forEach(group => {
        const items = [...group.querySelectorAll('[data-menu-item]')];
        let visible = 0;
        items.forEach(item => {
          const match = item.textContent.toLocaleLowerCase().includes(query);
          item.hidden = !match;
          if (match) visible++;
        });
        group.hidden = visible === 0;
      });
    });
  })();
</script>
</body></html>
