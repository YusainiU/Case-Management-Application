#!/usr/bin/env bash
set -euo pipefail
if [[ $# != 3 ]]; then
    echo "Usage: bash $0 MYSQL_LOGIN_PATH EMPTY_TARGET_DATABASE BACKUP.sql.gz" >&2
    exit 2
fi
login=$1 db=$2 archive=$3
[[ $db =~ ^[a-zA-Z0-9_]+$ && $login =~ ^[a-zA-Z0-9_-]+$ ]] || exit 2
[[ -f $archive && -f $archive.sha256 ]] || exit 2
dir=$(cd -- "$(dirname -- "$archive")" && pwd -P)
name=$(basename -- "$archive")
archive="$dir/$name"
expected=$(cut -d ' ' -f 1 < "$archive.sha256")
actual=$(sha256sum < "$archive")
[[ $expected =~ ^[a-f0-9]{64}$ && $expected == "${actual%% *}" ]] || { echo 'Checksum mismatch' >&2; exit 1; }
gzip -t "$archive"
mysql --login-path="$login" --database="$db" -Nse 'SELECT DATABASE()' | grep -Fx -- "$db" >/dev/null
check_empty() {
    [[ $(mysql --login-path="$login" --database="$db" -Nse "SELECT (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()) + (SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema=DATABASE()) + (SELECT COUNT(*) FROM information_schema.events WHERE event_schema=DATABASE())") == 0 ]]
}
check_empty || { echo 'Target must be empty.' >&2; exit 1; }
printf 'Restore %s into empty database %s. Type RESTORE %s: ' "$name" "$db" "$db"
read -r confirmation
[[ $confirmation == "RESTORE $db" ]] || exit 1
check_empty || exit 1
# Only restore trusted archives created by the companion backup script.
gzip -dc -- "$archive" | mysql --login-path="$login" --database="$db"
echo 'Restore completed. Verify schema and application data before use.'
