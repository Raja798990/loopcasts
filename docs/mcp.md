# LoopCasts MCP server

The portal has its own MCP (Model Context Protocol) server, so an AI client can answer questions
from the LoopCasts database instead of from spreadsheets. It is built with the official `laravel/mcp` package.

## Why
| Problem in the handbook | Tool | Who |
|---|---|---|
| Support searches Excel files to answer "do I have access?" | `find-customer` | Lotte (support), n8n support flow |
| Invoice questions take long, invoice numbers are unreliable | `order-status` | Marieke (finance) |
| Nobody sees which memberships run out | `subscriptions-ending` | Sales |
| The catalogue lives in a spreadsheet | `search-courses` | Everyone |
| Data problems are invisible | `data-quality-report` | Owner / defence |

## Safety rules
- Every tool is **read-only** (`#[IsReadOnly]`): nothing can be changed, deleted or sent.
- Passwords, old MD5 hashes and remember tokens are never returned (they are `#[Hidden]` on the User model and the tools only pick named fields).
- It is a **local** server (`Mcp::local` in `routes/ai.php`): it runs on this laptop over stdio, there is no URL on the internet.
- Input is validated (email format, invoice number length, allowed levels and statuses).
- "Has access" uses the same rule the members area will use (`User::currentSubscription()`):
  status active **and** today between start and end date. The old data had 345 rows marked active that had already ended.

## Start it
The client starts the server itself with:

```bash
cd ~/loopcasts && ddev exec -s web php artisan mcp:start loopcasts
```

Client configuration (same JSON shape for most desktop MCP clients):

```json
{
  "mcpServers": {
    "loopcasts": {
      "command": "/bin/zsh",
      "args": ["-lc", "cd ~/loopcasts && ddev exec -s web php artisan mcp:start loopcasts"]
    }
  }
}
```

DDEV has to be running (`ddev start`).

## Try it
- "Does jan@… have access, and until when?" → `find-customer`
- "What is the status of invoice 2026-0071?" → `order-status` (warns that the number is used twice)
- "Which yearly subscriptions end in the next 14 days?" → `subscriptions-ending`
- "Which advanced courses about webhooks do we have?" → `search-courses`
- "How healthy is our data?" → `data-quality-report`

Test without a client: `ddev artisan test --filter=Mcp` (tests per tool), or
`npx @modelcontextprotocol/inspector` with the command above.

## Results on the real data (24 Nov 2026)
`data-quality-report`: 60 courses (53 live), 599 videos, 2,024 customers, 1,780 subscriptions, 300 orders.
Open problems: 49 subscriptions still marked active after their end date (they ended after the June export,
so this keeps growing until an automatic job switches them off), 20 orders without invoice number,
1 duplicate invoice number (2026-0071), 4 courses without level, 11 without single price.
