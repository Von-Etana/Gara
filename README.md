# Gara

Gara is a React Native Expo application with a Laravel 12 API and operations dashboard. The supplied reference has separate rider and driver binaries backed by Laravel and Firebase. This project brings the customer and three partner experiences into one mobile client. The supplied PRD's original logo artwork is embedded in the app.

## Open the local preview

From the project directory on Windows, run `.\Start-Gara.ps1` when the preview server is stopped. The script runs Laravel on port 8765 and opens Expo for web. For a phone on the same trusted Wi-Fi network, use `.\Start-Gara.ps1 -Lan` and open the Metro QR code with an SDK 58 compatible Expo client. Set `EXPO_PUBLIC_API_URL` to the reachable Laravel URL ending in `/api` if automatic host detection does not match your network.

The first visit creates an isolated preview account in Laravel's local environment. The role control beside the logo lists the roles granted to that account. Booking history survives reloads. Sample vehicles are preapproved only in the isolated preview. Use sample information for these sessions.

1. Open **Customer → Book a ride**, choose stops, passenger and luggage counts, and check the estimate. Confirm the booking.
2. Switch to **Mobility Partner**, accept the request and advance the trip through arrival, pickup and completion. **Earnings** shows the server-calculated result.
3. Switch to **Service Partner → Send a package**. Enter a customer reference, package dimensions and handling needs. Review the Flexi, Economy or Swift quote.
4. Switch to **Pilot**. Accept the package, record pickup evidence, mark the delivery point and record handover or failed delivery and return. Both workspaces show the same booking.

## Project layout

| Directory | Responsibility |
| --- | --- |
| `apps/mobile` | Expo Router, accessible controls, role-specific workspaces, booking and quote review, proof records, vehicle applications, earnings and support |
| `services/laravel` | Bearer authentication, account grants, fare snapshots, dispatch limits, waiting receipts, referral ledger, private document storage and administrative review |
| `services/firebase` | Cloud Functions source retained from the reference project. The new local app synchronizes through Laravel. Production notification delivery requires a deployment and integration with the new booking events. |

Local development defaults to SQLite. The Render deployment provisions a managed PostgreSQL database (`gara-postgres`) and Laravel connects through Render's `DATABASE_URL`. Every booking has a stable ID and a quoted tariff version. Status changes are validated on the server. Existing account grants determine which role views an operator may open. The independent partner access command can issue single-role accounts in a shared workspace.

For local PostgreSQL development, set `DB_CONNECTION=pgsql` and `DATABASE_URL` to a PostgreSQL connection URL, then run `php artisan migrate`. The PHP runtime must have `pdo_pgsql` enabled. Local SQLite data is not copied into PostgreSQL automatically; migrate and back up data separately before changing an existing environment.

## Clean installation

Requires Node 24, npm, PHP 8.3 with PDO SQLite for the default local setup, and Composer. PostgreSQL environments also require `pdo_pgsql` and a valid `DATABASE_URL`.

```powershell
cd services/laravel
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -Type File database/database.sqlite
php artisan migrate
cd ../../apps/mobile
npm ci
cd ../..
.\Start-Gara.ps1
```

Run the installation commands on a fresh checkout. The current workspace already has dependencies, a generated application key and a migrated local database.

## Administration

Set `GARA_ADMIN_NAME` and `GARA_ADMIN_HASH` in the backend's private environment. The hash must be a PHP `password_hash` result. Run `php artisan gara:configure-admin` inside `services/laravel` to enter an administrator name and password locally. The dashboard opens at `/admin/login`, uses a session-backed sign-in, and includes a sign-out action. On Render, set the name and generated password hash as private environment variables. Administrative access in a hosted environment requires HTTPS.

The dashboard supports effective-dated tariffs, package surcharges, fee allocation, shared-seat and batch limits, eligible vehicle models, document approval, referral campaigns, support replies and job history. A saved tariff version applies to new quotes. Quote confirmation expires after ten minutes.

Use `php artisan gara:issue-access "Partner name" lagos "Mobility Partner"` to provision an approved role. Multiple role arguments are supported. Add `--referral=CODE` for registration attribution. The command prints a new private access key once. Enter it through **Account → Connect an approved account**. Registered Mobility Partners submit their vehicle and documents for review.

## Verification and launch scope

Run `php artisan test` from the backend. From the mobile directory, run `npx eslint src`, `npx tsc --noEmit` and `npx expo export --platform all` for lint, project configuration and platform bundles. The UI source is JavaScript. A successful export verifies bundling and does not exercise a hardware device.

The local build uses four illustrative Lagos locations, estimated travel times, sample tariffs and configurable capacity limits. Its map is a route illustration. Account provisioning and admin review are local operational workflows. Preview arrival is simulated. Provisioned partner accounts must supply foreground GPS near the pickup or delivery point. Customer acknowledgement starts eligible waiting. A dispute waives that stage, and the receipt distinguishes pickup and destination waiting.

Production acceptance still requires live address search, traffic-aware routing and tracking, background push delivery, payment collection and payouts, verified identity, migration of legacy users and transactions, market-approved tariffs and insurance rules, and device field tests. Referral rewards represent earned amounts. Settlement, fraud reversals, withdrawal reconciliation and monthly performance awards require additional payment and operations work.
