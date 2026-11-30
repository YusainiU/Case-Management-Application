#!/usr/bin/env bash
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.."
installer=scripts/install-case-management.sh
updater=scripts/update-manual-deployment.sh
restorer=scripts/restore-permissions.sh
bash -n "$restorer"
bash -n "$installer"
bash -n "$updater"
shellcheck "$installer" "$updater" "$restorer"
if bash "$restorer" --invalid-option >/dev/null 2>&1; then
  echo "Restorer accepted invalid option" >&2
  exit 1
fi
bash "$installer" --help >/dev/null
if bash "$installer" --invalid-option >/dev/null 2>&1; then
  echo "Installer accepted invalid option" >&2
  exit 1
fi
if bash "$updater" --invalid-option >/dev/null 2>&1; then
  echo "Updater accepted invalid option" >&2
  exit 1
fi
if [[ "$(pwd -P)" != /var/www/case-management ]]; then
  if bash "$updater" >/dev/null 2>&1; then
    echo "Updater accepted unsupported checkout" >&2
    exit 1
  fi
fi
bash "$installer" --check-only
echo "Non-destructive smoke checks passed."
