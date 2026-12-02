import { mkdir, writeFile } from 'node:fs/promises';

const output = new URL('../netlify-site/', import.meta.url);
const backendValue = process.env.GARA_BACKEND_URL?.trim();

await mkdir(output, { recursive: true });

if (backendValue) {
  let backend;

  try {
    backend = new URL(backendValue);
  } catch {
    throw new Error('GARA_BACKEND_URL must be a valid HTTPS URL for the deployed Laravel service.');
  }

  if (backend.protocol !== 'https:' || backend.username || backend.password || backend.search || backend.hash) {
    throw new Error('GARA_BACKEND_URL must use HTTPS and must not contain credentials, a query, or a fragment.');
  }

  const target = `${backend.origin}${backend.pathname.replace(/\/$/, '')}/:splat`;
  await writeFile(new URL('_redirects', output), `/* ${target} 200!\n`, 'utf8');
  await writeFile(new URL('index.html', output), '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Gara Operations</title></head><body><p>Loading Gara Operations…</p></body></html>\n', 'utf8');
  console.log('Generated the Netlify proxy rule for the configured Gara backend.');
} else {
  await writeFile(new URL('index.html', output), `<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#17231e">
  <title>Gara Operations · Deployment setup</title>
  <style>
    *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#f4f7f5;color:#17201d;font:15px/1.6 Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}.card{width:min(620px,100%);padding:clamp(28px,6vw,54px);border:1px solid #e3eae5;border-radius:22px;background:white;box-shadow:0 24px 70px #183c2914}.brand{display:flex;align-items:center;gap:11px;font-weight:800;font-size:20px}.mark{display:grid;place-items:center;width:40px;height:40px;border-radius:12px;background:#17231e;color:#ffca28;font-size:22px}.eyebrow{margin:32px 0 8px;color:#148768;font-size:11px;font-weight:800;letter-spacing:.1em}.card h1{margin:0 0 12px;font-size:30px;line-height:1.2;letter-spacing:-.04em}.card p{margin:0;color:#6f7b73}.steps{margin:25px 0 0;padding:18px 20px;border-radius:12px;background:#f4f7f5;color:#45534a;font-size:13px}.steps strong{color:#17201d}.steps code{color:#117758;font-weight:700}.note{margin-top:22px!important;font-size:12px}
  </style>
</head>
<body><main class="card"><div class="brand"><span class="mark">G</span><span>Gara <span style="color:#148768">Operations</span></span></div><div class="eyebrow">DEPLOYMENT SETUP</div><h1>Connect your Laravel service</h1><p>The Netlify site is built and ready. The admin dashboard runs on Laravel, so connect the Render backend to route dashboard requests here.</p><div class="steps"><strong>In Netlify → Site configuration → Environment variables</strong><br>Add <code>GARA_BACKEND_URL</code> with your Render service URL, for example <code>https://gara-admin.onrender.com</code>. Then trigger a new deploy.</div><p class="note">Your Render service must be deployed first. Keep admin passwords and APP_KEY in Render’s private environment variables.</p></main></body>
</html>\n`, 'utf8');
  console.log('Built the Netlify setup page. Set GARA_BACKEND_URL to enable the dashboard proxy.');
}
