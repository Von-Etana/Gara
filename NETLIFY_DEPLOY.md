# Deploy Gara Admin through Netlify

The dashboard is rendered by Laravel, so Render runs the application and database. Netlify hosts the front door and proxies dashboard requests to that Render service. The Netlify build script creates its publish directory on every build, which avoids the missing `netlify-site` directory error.

## Setup

1. Deploy the repository's `render.yaml` Blueprint in Render.
2. In Render, set `APP_KEY`, `APP_URL`, `GARA_ADMIN_NAME`, and `GARA_ADMIN_HASH` as private environment variables. Generate an app key with `php artisan key:generate --show`; create the admin name and password hash with `php artisan gara:configure-admin` and copy the resulting values into Render. Use HTTPS URLs.
3. Import the same GitHub repository into Netlify. Leave the base directory at the repository root and let Netlify read `netlify.toml` for the build command and publish directory.
4. In Netlify, add the environment variable `GARA_BACKEND_URL` with the Render service's public origin, such as `https://gara-admin.onrender.com`. Do not add a path, credentials, query, or trailing slash.
5. Trigger a new Netlify deploy. The build script generates a forced proxy rule from Netlify to Render. Open your Netlify site and sign in at `/admin/login`.
6. Set Render's `APP_URL` to your Netlify site origin if it is the admin URL you want Laravel to generate. Redeploy the Render service after changing it.

If `GARA_BACKEND_URL` is not set, Netlify still builds and publishes a setup page explaining what to configure. Set the variable and redeploy to enable the dashboard proxy.

The Render origin remains directly reachable unless you add an access policy there. Netlify proxying does not replace Laravel authentication or authorization. Do not put admin passwords, password hashes, or `APP_KEY` in Netlify; keep them in Render's private environment settings.

For fewer moving parts, open the Render URL directly. See [RENDER_DEPLOY.md](RENDER_DEPLOY.md).
