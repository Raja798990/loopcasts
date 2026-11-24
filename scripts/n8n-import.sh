#!/usr/bin/env bash
# Load the LoopCasts workflows from ./n8n into the running n8n container and publish them.
# Run after scripts/n8n-start.sh, and again after changing a workflow file.
# The files in ./n8n contain no secrets: the webhook token comes from the container environment.
set -euo pipefail
cd "$(dirname "$0")/.."

docker exec n8n n8n import:credentials --input=/workflows/credentials-mailpit.json >/dev/null

for file in n8n/*.json; do
  case "$file" in *credentials*) continue ;; esac
  docker exec n8n n8n import:workflow --input="/workflows/$(basename "$file")" >/dev/null
  id="$(grep -m1 '"id"' "$file" | sed -E 's/.*"id": *"([^"]+)".*/\1/')"
  docker exec n8n n8n publish:workflow --id="$id" >/dev/null
  echo "imported + published: $file"
done

docker restart n8n >/dev/null
echo "n8n restarted: http://localhost:5678"
