#!/usr/bin/env bash
# Backup by hand (the same backup also runs every night at 02:30 through the Laravel scheduler).
#   ./scripts/backup.sh            → storage/app/backups/loopcasts-<date>.sql.gz + invoice register copy
#   ./scripts/backup.sh --ddev     → full DDEV export (ddev export-db) in backups/
# Restore: ddev import-db --file=<backup>.sql.gz
set -euo pipefail
cd "$(dirname "$0")/.."
export PATH=/opt/homebrew/bin:/usr/local/bin:$PATH

if [ "${1:-}" = "--ddev" ]; then
  mkdir -p backups
  file="backups/loopcasts-$(date +%Y-%m-%d_%H%M%S).sql.gz"
  ddev export-db --file="$file"
  gzip -t "$file" && echo "OK: $file ($(du -h "$file" | cut -f1))"
else
  ddev artisan backup:run
fi
