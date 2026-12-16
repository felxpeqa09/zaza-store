#!/usr/bin/env sh
set -eu
: "${ZAZA_BACKUP_DIR:?Configura el directorio de respaldos}"
: "${PGHOST:?Configura PGHOST}"
: "${PGUSER:?Configura PGUSER}"
: "${PGDATABASE:?Configura PGDATABASE}"
umask 077
mkdir -p "$ZAZA_BACKUP_DIR"
backup_dir=$(cd "$ZAZA_BACKUP_DIR" && pwd -P)
project_dir=$(CDPATH='' cd "$(dirname "$0")/.." && pwd -P)
timestamp=$(date -u +%Y%m%dT%H%M%SZ)
staging=$(mktemp -d "$backup_dir/.zaza-$timestamp-XXXXXX")
trap 'rm -rf -- "$staging"' EXIT
trap 'exit 1' HUP INT TERM
PGSSLMODE="${PGSSLMODE:-require}" pg_dump --no-password --format=custom --schema=public --file="$staging/database.dump"
(cd "$project_dir" && php artisan store:backup-media "$staging" --no-interaction)
backup_name=${staging##*/}
mv -- "$staging" "$backup_dir/${backup_name#.}"
