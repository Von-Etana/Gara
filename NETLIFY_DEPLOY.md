# Deploy the Gara admin with Netlify

Netlify cannot run this Laravel application as a native PHP Function. Netlify's PHP support installs dependencies during builds; its Functions documentation lists Node.js and Go handlers, not PHP. The admin pages are rendered by Laravel, so the app needs a Laravel-capable host.

Use the included Render Blueprint for the Laravel app and PostgreSQL. Netlify can proxy a custom domain to Render once its hostname is known, but a Netlify deployment cannot be prepared fully before Render creates the service. Netlify redirect destinations are static strings, not environment-variable substitutions.

## Setup

1. Deploy `render.yaml` from the repository in Render.
2. Set the Render service's `APP_KEY`, `APP_URL`, and admin credentials environment variables. Use the Render service URL for `APP_URL` unless the Netlify custom domain is already connected.
3. Replace the placeholder `gara-admin-REPLACE-WITH-RENDER-SERVICE.onrender.com` in `netlify.toml` with the deployed Render hostname, then deploy this repository in Netlify. The redirect file is not deployable as-is.
4. Point your custom domain's DNS to Netlify and update `APP_URL` to that domain. Confirm Laravel proxy and secure session-cookie settings for the custom domain before using admin sign-in.

The Render origin remains directly reachable unless you add an access policy there. Netlify proxying does not replace Laravel authentication or authorization.

For fewer moving parts, deploy and use the Render URL directly. See [RENDER_DEPLOY.md](RENDER_DEPLOY.md).
