#!/usr/bin/env bash
# One command before a demo: starts everything and opens every window you need.
#   Docker → DDEV (site + database + Mailpit) → n8n → VS Code with the key files →
#   browser tabs → Terminal with the database overview → Claude Desktop (MCP).
set -uo pipefail
cd "$(dirname "$0")/.."
export PATH=/opt/homebrew/bin:/usr/local/bin:$PATH

step() { printf '\n\033[1;33m▶ %s\033[0m\n' "$1"; }

step "Docker"
if ! docker info >/dev/null 2>&1; then
  open -a Docker
  printf 'waiting for Docker'
  until docker info >/dev/null 2>&1; do printf '.'; sleep 2; done
  echo
fi
echo "Docker is running"

step "DDEV: website, database, Mailpit"
ddev start

step "n8n (restarted, so the shared folders are fresh after a sleep)"
docker restart n8n >/dev/null 2>&1 && echo "n8n is running: http://localhost:5678" || echo "n8n not found: run ./scripts/n8n-start.sh once"

step "Site check"
if ! grep -q 'loopcasts.ddev.site' /etc/hosts && ! host loopcasts.ddev.site >/dev/null 2>&1; then
  echo "This network can't look up loopcasts.ddev.site. Fix once with:"
  echo "  sudo sh -c 'echo \"127.0.0.1 loopcasts.ddev.site\" >> /etc/hosts'"
fi
code=$(curl -sk -o /dev/null -w '%{http_code}' --resolve loopcasts.ddev.site:443:127.0.0.1 https://loopcasts.ddev.site/courses)
echo "site answers: HTTP $code"

step "VS Code with the files you will show"
VSCODE=$(mdfind "kMDItemCFBundleIdentifier == 'com.microsoft.VSCode'" 2>/dev/null | head -1)
if [ -n "$VSCODE" ]; then
  open -a "$VSCODE" . \
    routes/web.php \
    app/Http/Controllers/CourseController.php \
    app/Models/Course.php \
    resources/views/courses/index.blade.php \
    app/Support/VatCalculator.php \
    app/Payments/OrderPayments.php \
    app/Support/SubscriptionCheck.php \
    n8n/support-triage.json
else
  echo "VS Code not found"
fi

step "Browser tabs"
for url in \
  https://loopcasts.ddev.site/courses \
  https://loopcasts.ddev.site/login \
  https://loopcasts.ddev.site/pricing \
  https://loopcasts.ddev.site/support \
  https://loopcasts.ddev.site/newsletter \
  https://loopcasts.ddev.site/admin/subscriptions \
  https://loopcasts.ddev.site/admin/newsletter \
  https://loopcasts.ddev.site:8026 \
  http://localhost:5678/home/workflows \
  https://github.com/Raja798990/loopcasts \
  https://github.com/users/Raja798990/projects/2; do
  open "$url"; sleep 0.5
done

step "Terminal with the database overview"
osascript -e 'tell application "Terminal" to do script "cd ~/loopcasts && ./scripts/show-database.sh"' >/dev/null

step "Docker Desktop window"
open -a Docker

step "Claude Desktop (MCP needs DDEV, which is running now)"
open -a Claude 2>/dev/null || echo "Claude Desktop not found"

printf '\n\033[1;32mReady for the demo.\033[0m\n'
