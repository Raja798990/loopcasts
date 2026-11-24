#!/usr/bin/env bash
# Start n8n in Docker next to DDEV.
# - joins the DDEV network, so Laravel reaches it at http://n8n:5678 and n8n reaches Mailpit at ddev-loopcasts-web:1025
# - workflows and credentials live in the "n8n_data" volume, files (invoice register CSV) in ./n8n-files
# - the webhook token is read from .env and never written to a tracked file
set -euo pipefail
cd "$(dirname "$0")/.."

TOKEN="$(grep '^N8N_WEBHOOK_TOKEN=' .env | cut -d= -f2-)"
if [ -z "$TOKEN" ]; then
  echo "N8N_WEBHOOK_TOKEN missing in .env" >&2
  exit 1
fi

mkdir -p n8n-files
docker volume create n8n_data >/dev/null

if docker ps -a --format '{{.Names}}' | grep -qx n8n; then
  docker start n8n >/dev/null
else
  docker run -d --name n8n --restart unless-stopped \
    --network ddev_default \
    -p 5678:5678 \
    -v n8n_data:/home/node/.n8n \
    -v "$PWD/n8n-files:/files" \
    -v "$PWD/n8n:/workflows:ro" \
    -e GENERIC_TIMEZONE=Europe/Brussels \
    -e TZ=Europe/Brussels \
    -e N8N_RESTRICT_FILE_ACCESS_TO=/files \
    -e N8N_BLOCK_ENV_ACCESS_IN_NODE=false \
    -e LOOPCASTS_WEBHOOK_TOKEN="$TOKEN" \
    -e N8N_DIAGNOSTICS_ENABLED=false \
    docker.n8n.io/n8nio/n8n >/dev/null
fi

echo "n8n is running: http://localhost:5678"
