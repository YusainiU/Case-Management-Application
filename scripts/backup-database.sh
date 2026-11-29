#!/usr/bin/env bash
set -euo pipefail
umask 077
if [[ $# != 3 ]]; then
    echo "Usage: bash $0 MYSQL_LOGIN_PATH DATABASE BACKUP_DIRECTORY" >&2
    exit 2
fi
login=$1 db=$2 dir=$3
[[ $db =~ ^[a-zA-Z0-9_]+$ && $login =~ ^[a-zA-Z0-9_-]+$ ]] || exit 2
mkdir -p -- "$dir"
[[ -d $dir && ! -L $dir && -O $dir ]] || exit 2
chmod 700 -- "$dir"
dir=$(cd -- "$dir" && pwd -P)
for cmd in mysql mysqldump gzip sha256sum; do command -v "$cmd" >/dev/null; done
mysql --login-path="$login" --database="$db" -Nse 'SELECT DATABASE()' | grep -Fx -- "$db" >/dev/null
tmp=$(mktemp -d "$dir/.backup.XXXXXXXX")
trap 'rm -rf -- "$tmp"' EXIT
name="$db-$(date -u +%Y%m%dT%H%M%SZ)-${tmp##*.}.sql.gz"
mysqldump --login-path="$login" --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF --routines --events --triggers -- "$db" | gzip -c > "$tmp/$name"
gzip -t "$tmp/$name"
(cd "$tmp" && sha256sum "$name" > "$name.sha256")
mv -- "$tmp/$name" "$tmp/$name.sha256" "$dir/"
printf 'Backup: %s\nChecksum: %s\n' "$dir/$name" "$dir/$name.sha256"
