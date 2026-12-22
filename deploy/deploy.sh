#!/usr/bin/env bash
# Deploy GymPemula (06 §10). Jalankan di server dari root aplikasi: ./deploy/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."

php artisan down --retry=10 || true
trap 'php artisan up' EXIT

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan queue:restart

echo "Deploy selesai: $(git rev-parse --short HEAD)"
