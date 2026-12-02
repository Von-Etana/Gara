<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f5f7f6">
  <title>Sign in · Gara Operations</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{font-family:"DM Sans",Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#17201d;background:#f4f7f5;font-synthesis:none;text-rendering:optimizeLegibility;-webkit-font-smoothing:antialiased}*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:28px}.login-shell{width:min(1120px,100%);min-height:680px;display:grid;grid-template-columns:1fr 1fr;background:#fff;border:1px solid #e6ece8;border-radius:24px;overflow:hidden;box-shadow:0 28px 90px rgba(19,43,32,.12)}.form-side{padding:48px clamp(34px,6vw,76px);display:flex;flex-direction:column}.brand{display:flex;align-items:center;gap:11px;font-weight:800;font-size:21px;letter-spacing:-.7px;color:inherit;text-decoration:none}.brand-mark{width:39px;height:39px;border-radius:12px;background:#18251f;display:grid;place-items:center;color:#ffca28;font-size:21px;font-weight:800}.brand small{display:block;margin-top:1px;font-size:11px;letter-spacing:.1px;color:#7d8982;font-weight:500}.form-content{width:100%;max-width:390px;margin:auto}.eyebrow{display:flex;align-items:center;gap:8px;color:#158768;font-weight:700;font-size:12px;letter-spacing:.3px}.live-dot{width:7px;height:7px;border-radius:50%;background:#18a779;box-shadow:0 0 0 4px #e6f5ef}.form-content h1{margin:14px 0 9px;font-size:34px;line-height:1.15;letter-spacing:-1.25px}.intro{margin:0 0 31px;color:#75817a;font-size:14px;line-height:1.65}.field{margin:0 0 18px}.field label{display:block;margin:0 0 8px;font-size:12px;font-weight:700;color:#38453e}.input-wrap{position:relative}.input-wrap svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);width:18px;height:18px;stroke:#88958d;fill:none;stroke-width:1.8;pointer-events:none}.field input{width:100%;height:50px;padding:0 14px 0 43px;border:1px solid #dfe6e1;border-radius:10px;background:#fff;color:#18231d;font-size:14px;font-family:inherit;font-weight:500;outline:none;transition:border-color .18s,box-shadow .18s}.field input::placeholder{color:#a0aaa4}.field input:focus{border-color:#15916c;box-shadow:0 0 0 3px rgba(21,145,108,.12)}.password-input{padding-right:58px!important}.show-password{position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:none;color:#68776e;font-size:11px;font-family:inherit;font-weight:700;cursor:pointer;padding:8px}.error{margin:0 0 17px;padding:11px 13px;border:1px solid #f2d0cd;border-radius:9px;background:#fff5f4;color:#a6332d;font-size:12px;line-height:1.45}.notice{margin:0 0 17px;padding:11px 13px;border:1px solid #f0dfaa;border-radius:9px;background:#fffae9;color:#755c0a;font-size:12px;line-height:1.5}.success{margin:0 0 17px;padding:11px 13px;border:1px solid #cce9da;border-radius:9px;background:#f0faf4;color:#24704b;font-size:12px}.submit{width:100%;height:51px;margin-top:5px;border:0;border-radius:10px;background:#168667;color:#fff;font-size:14px;font-family:inherit;font-weight:700;cursor:pointer;box-shadow:0 7px 16px rgba(22,134,103,.17);transition:transform .15s,background .15s}.submit:hover{background:#117758;transform:translateY(-1px)}.submit:focus-visible,.show-password:focus-visible{outline:3px solid rgba(21,145,108,.35);outline-offset:3px}.secure-note{display:flex;align-items:center;justify-content:center;gap:7px;margin-top:18px;color:#87928b;font-size:11px}.secure-note svg{width:14px;height:14px;stroke:#168667;fill:none;stroke-width:1.8}.footer{margin-top:auto;padding-top:30px;color:#9aa49e;font-size:11px}.visual{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;min-height:100%;padding:38px 42px;background:radial-gradient(ellipse at 75% 35%,rgba(44,139,104,.28),transparent 45%),linear-gradient(145deg,#17231e,#101713 74%);color:#fff}.visual:before,.visual:after{content:"";position:absolute;pointer-events:none;border:1px solid rgba(235,255,244,.08);border-radius:50%;width:590px;height:590px;left:10%;top:8%}.visual:after{width:430px;height:430px;left:24%;top:20%;border-color:rgba(235,255,244,.06)}.visual-top,.visual-bottom{position:relative;z-index:1}.live-badge{display:inline-flex;align-items:center;gap:8px;padding:8px 11px;border:1px solid rgba(255,255,255,.12);border-radius:999px;background:rgba(255,255,255,.07);font-size:11px;color:#d5e5dc}.live-badge i{width:7px;height:7px;border-radius:50%;background:#62dba7;box-shadow:0 0 12px #62dba7}.map-art{position:absolute;inset:15% 0 18%;opacity:.8}.map-art svg{width:100%;height:100%}.route-line{stroke:#f6c941;stroke-width:3;stroke-dasharray:8 9;fill:none;filter:drop-shadow(0 0 6px rgba(246,201,65,.34))}.map-road{stroke:rgba(207,235,218,.12);stroke-width:1.3;fill:none}.pin{fill:#f6c941;stroke:#fff;stroke-width:3}.map-label{fill:#dce9e1;font:600 11px "DM Sans",sans-serif}.panel-copy{max-width:400px}.panel-copy h2{font-size:30px;line-height:1.18;letter-spacing:-.8px;margin:0 0 12px}.panel-copy p{max-width:355px;margin:0;color:#b4c5bb;font-size:13px;line-height:1.7}.panel-footer{display:flex;align-items:center;justify-content:space-between;gap:16px;color:#a9bcb0;font-size:11px}.secure-tag{display:inline-flex;align-items:center;gap:7px}.secure-tag svg{width:15px;height:15px;stroke:#70d4a6;fill:none;stroke-width:1.8}.version{opacity:.7}@media(max-width:820px){body{padding:16px}.login-shell{max-width:560px;min-height:650px;grid-template-columns:1fr}.visual{display:none}.form-side{min-height:650px;padding:34px clamp(24px,8vw,54px)}}@media(max-width:420px){body{padding:0;background:#fff}.login-shell{min-height:100vh;border:0;border-radius:0;box-shadow:none}.form-side{padding:26px 23px;min-height:100vh}.form-content h1{font-size:30px}}
  </style>
</head>
<body>
  <main class="login-shell" aria-labelledby="login-title">
    <section class="form-side">
      <a class="brand" href="/admin/login" aria-label="Gara Operations home"><span class="brand-mark">G</span><span>Gara<small>OPERATIONS CONSOLE</small></span></a>
      <div class="form-content">
        <div class="eyebrow"><span class="live-dot"></span> ADMINISTRATOR ACCESS</div>
        <h1 id="login-title">Welcome back</h1>
        <p class="intro">Sign in to manage rides, partners, deliveries, and payments across Gara.</p>

        @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
        @if($errors->has('login'))<div class="notice" role="alert">{{ $errors->first('login') }} @unless($adminConfigured) Run <code>php artisan gara:configure-admin</code> on the server to set up the first administrator.@endunless</div>@endif
        @if($errors->has('credentials') || ($errors->any() && !$errors->has('login')))<div class="error" role="alert">{{ $errors->first('credentials') ?: 'Enter your administrator name and password to continue.' }}</div>@endif

        <form method="post" action="{{ route('admin.login.submit') }}" autocomplete="on">
          @csrf
          <div class="field">
            <label for="admin-name">Administrator name</label>
            <div class="input-wrap"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><input id="admin-name" name="name" type="text" value="{{ old('name') }}" placeholder="Enter your admin name" autocomplete="username" required autofocus maxlength="80"></div>
          </div>
          <div class="field">
            <label for="admin-password">Password</label>
            <div class="input-wrap"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v2"/></svg><input class="password-input" id="admin-password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required maxlength="200"><button class="show-password" type="button" aria-controls="admin-password" aria-label="Show password" onclick="const field=document.getElementById('admin-password');const reveal=field.type==='password';field.type=reveal?'text':'password';this.textContent=reveal?'Hide':'Show';this.setAttribute('aria-label',reveal?'Hide password':'Show password')">Show</button></div>
          </div>
          <button class="submit" type="submit">Sign in to dashboard <span aria-hidden="true">→</span></button>
        </form>
        <div class="secure-note"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>Your session is encrypted and protected</div>
      </div>
      <footer class="footer">© {{ now()->year }} Gara Mobility · Authorized administrators only</footer>
    </section>

    <aside class="visual" aria-label="Gara operations overview">
      <div class="visual-top"><span class="live-badge"><i></i> One connected operations platform</span></div>
      <div class="map-art" aria-hidden="true">
        <svg viewBox="0 0 520 440" preserveAspectRatio="xMidYMid meet">
          <path class="map-road" d="M-20 85 90 135 145 82 230 126 298 77 395 110 545 60M-18 215 82 180 143 231 210 184 276 225 358 177 540 215M12 360 82 310 175 348 239 292 306 340 390 285 525 324M78-20 106 73 97 142 125 209 112 286 158 465M222-18 204 75 245 139 225 201 272 272 249 459M376-20 338 70 373 133 343 197 391 265 369 458M463-10 420 74 454 146 427 220 464 305 439 450"/>
          <path class="map-road" d="m25 25 70 33 66-11 65 32 83-28 79 33 71-12m-439 231 91-35 66 38 71-40 76 44 76-27 74 32"/>
          <path class="route-line" d="M110 286c47-76 64-119 136-129 58-8 56 63 121 50 38-8 46-49 67-77"/>
          <circle class="pin" cx="110" cy="286" r="7"/><circle class="pin" cx="434" cy="130" r="7"/>
          <text class="map-label" x="82" y="316">VICTORIA ISLAND</text><text class="map-label" x="401" y="112">IKEJA</text>
          <g transform="translate(260 157)"><circle r="19" fill="#f6c941" opacity=".16"/><circle r="10" fill="#f6c941"/><path d="m-3 0 2 2 5-5" fill="none" stroke="#19231d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
        </svg>
      </div>
      <div class="visual-bottom">
        <div class="panel-copy"><h2>Every journey,<br>under control.</h2><p>One secure workspace for the people and services moving Nigeria forward. Your operations start here.</p></div>
        <div class="panel-footer"><span class="secure-tag"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>Secure operations access</span><span class="version">GARA · NIGERIA</span></div>
      </div>
    </aside>
  </main>
</body>
</html>
