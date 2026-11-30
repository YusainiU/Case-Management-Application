#!/usr/bin/env bash
# In-place update of a dedicated manual Apache checkout; never migrates.
set -Eeuo pipefail
umask 0027
trap 'echo "Update failed at line $LINENO; checkout may be partially updated." >&2' ERR
[[ $# == 0 && $EUID != 0 ]] || { echo "Run without arguments as the deployment owner." >&2; exit 2; }
cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
[[ "$(pwd -P)" == /var/www/case-management ]] || { echo "Unsupported checkout path." >&2; exit 2; }
[[ "$(git branch --show-current)" == main ]] || { echo "Switch to main first." >&2; exit 2; }
[[ -z "$(git status --porcelain --untracked-files=no)" ]] || { echo "Tracked changes present." >&2; exit 2; }
[[ -f .env && ! -L .env && -d storage && ! -L storage ]] || { echo "Expected private local environment and storage; review deployment manually." >&2; exit 2; }
for cmd in php8.5 composer npm git sudo flock; do command -v "$cmd" >/dev/null; done
exec 9>.git/manual-deployment.lock
flock -n 9 || { echo "Another manual update is running." >&2; exit 1; }
sudo -v
git fetch origin main
git merge --ff-only origin/main
[[ "$(git rev-parse HEAD)" == "$(git rev-parse origin/main)" ]] || { echo "Local main differs from origin/main." >&2; exit 1; }
# Normalize only known application directories; do not follow symlinks.
permissions() {
  local dir
  for dir in app bootstrap config database packages resources routes vendor public; do
    [[ -d "$dir" && ! -L "$dir" ]] || continue
    sudo find "$dir" -type d -exec chgrp www-data {} + -exec chmod g+rx,g+s {} +
    sudo find "$dir" -type f -exec chgrp www-data {} + -exec chmod g+r {} +
  done
  for dir in bootstrap/cache storage; do
    [[ -d "$dir" && ! -L "$dir" ]] || return 1
    sudo find "$dir" -type d -exec chgrp www-data {} + -exec chmod g+rwx,g+s {} +
    sudo find "$dir" -type f -exec chgrp www-data {} + -exec chmod g+rw {} +
  done
}
permissions
# Explicit PHP version; avoid running package discovery until permissions are fixed.
php8.5 "$(command -v composer)" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts
php8.5 "$(command -v composer)" audit --no-dev
php8.5 "$(command -v composer)" check-platform-reqs --no-dev
npm ci
npm run build
rm -f public/hot
permissions
sudo -u www-data test -r .env
sudo -u www-data php8.5 -r 'require "vendor/autoload.php";'
# Clear only checkout-local generated caches; never clear shared application cache.
php8.5 artisan config:clear
php8.5 artisan route:clear
php8.5 artisan event:clear
php8.5 artisan view:clear
php8.5 artisan package:discover --ansi
php8.5 artisan optimize
permissions
sudo -u www-data test -r public/build/manifest.json
sudo -u www-data test -w storage
sudo -u www-data test -w bootstrap/cache
sudo -u www-data php8.5 artisan --version
sudo -u www-data php8.5 artisan migrations:check-deployment
echo "Manual update checks passed. Verify HTTP and login in the browser."
