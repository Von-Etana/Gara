# Deploy Gara to Render

The Render Blueprint (`render.yaml`) creates a Laravel web service and PostgreSQL database. It is the recommended deployment for the complete app and admin dashboard. The service root is `services/laravel`, so the Dockerfile path is `Dockerfile` relative to that root. Follow the Render dashboard prompts for `APP_KEY`, `APP_URL`, `GARA_ADMIN_NAME`, and `GARA_ADMIN_HASH`.

If you created the web service manually instead of applying the Blueprint, either set **Root Directory** to `services/laravel` and **Dockerfile Path** to `Dockerfile`, or keep the repository root as the root and use the root-level `Dockerfile` committed with the project. The root Dockerfile copies the Laravel app from `services/laravel`. Then trigger a fresh deploy.

## Demo records

Set `SEED_DEMO_DATA=true` for the first deploy if the admin preview should contain demo records. The seeder skips if it finds demo orders. Set the variable to `false` afterward. Its preview bearer tokens are intentionally for demo use only.

## Before production

- Delivery proof uploads currently use local storage. Set up durable S3-compatible storage before relying on uploads across deploys.
- Configure OTP delivery, live payment credentials, maps, and webhook URLs separately.
- Keep `APP_DEBUG=false`; don't commit `.env`, passwords, or keys.

Netlify can optionally proxy a custom domain to this Render service. See `NETLIFY_DEPLOY.md`; Netlify does not run the Laravel PHP application itself.
