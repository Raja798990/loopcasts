#!/usr/bin/env bash
# Load the LoopCasts workflows from ./n8n into the running n8n container and publish them.
# Run after scripts/n8n-start.sh, and again after changing a workflow file.
# The files in ./n8n contain no secrets: the webhook token comes from the container environment.
set -euo pipefail
cd "$(dirname "$0")/.."

docker exec n8n n8n import:credentials --input=/workflows/credentials-mailpit.json >/dev/null

# OpenAI credential for the support flow: created once with a placeholder, never overwritten,
# so the real key you paste in n8n (Credentials → "OpenAI (LoopCasts)") stays there and out of git.
if ! docker exec n8n n8n export:credentials --id=LcOpenAiKey00001 --output=/tmp/openai-check.json >/dev/null 2>&1; then
  docker exec n8n sh -c 'cat > /tmp/openai-placeholder.json <<EOF
[{"id":"LcOpenAiKey00001","name":"OpenAI (LoopCasts)","type":"openAiApi","data":{"apiKey":"paste-your-key-here","url":"https://api.openai.com/v1"}}]
EOF
n8n import:credentials --input=/tmp/openai-placeholder.json >/dev/null && rm /tmp/openai-placeholder.json'
  echo "created credential placeholder: OpenAI (LoopCasts), paste your key in n8n"
fi
docker exec n8n rm -f /tmp/openai-check.json

for file in n8n/*.json; do
  case "$file" in *credentials*) continue ;; esac
  docker exec n8n n8n import:workflow --input="/workflows/$(basename "$file")" >/dev/null
  id="$(grep -m1 '"id"' "$file" | sed -E 's/.*"id": *"([^"]+)".*/\1/')"
  docker exec n8n n8n publish:workflow --id="$id" >/dev/null
  echo "imported + published: $file"
done

docker restart n8n >/dev/null
echo "n8n restarted: http://localhost:5678"
