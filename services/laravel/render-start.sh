#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

if [[ -z "${APP_KEY:-}" ]]; then
  echo "APP_KEY is required. Generate one with: php artisan key:generate --show" >&2
  exit 1
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

if [[ "${SEED_DEMO_DATA:-false}" == "true" ]]; then
  php artisan db:seed --class=DemoDashboardSeeder --force
fi

exec php artisan serve --host 0.0.0.0 --port "${PORT:-10000}"
