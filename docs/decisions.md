# Decisions and assumptions

Choices made during the project, with the reason. Newest at the bottom.

## Data import (Step 3)
| Decision | Why |
|---|---|
| A missing level, price or duration is imported as empty (NULL) and reported, never guessed | A wrong value misleads customers; a person fills it in via /admin |
| Empty single price = "only available with a subscription" | Matches how the old site sold these courses |
| `active = 1` with an end date in the past is imported as **expired** | 345 members (18%) still looked active; access is decided on dates |
| An order with an invoice number = paid, without = pending | The order sheet has no payment column; the number was only given after payment |
| Duplicate invoice numbers and possible double orders are imported and reported, not removed | Only a person can decide which one is right |
| VAT on imported orders is left empty | The old files don't show it reliably; recalculated by the VAT calculator (Step 6) |
| Ambiguous dates like `06/10/2026` are read so they are not after the export date (30 June 2026) | Most dates are day/month, some month/day; a date in the future is impossible |
| The cleaner uses general rules (patterns + short translation lists), no per-row fixes | Works on new data too; every rule has unit tests |
| Video titles follow the course title (`mollie payments - 01` → `Mollie payments — 01`) | Same spelling everywhere, brand names keep their capitals |
| After the first import the database is the source of truth: a re-run only fills empty fields | Corrections made in /admin are never overwritten |

## Website and admin (Step 4)
| Decision | Why |
|---|---|
| Plain CSS in `public/css/style.css`, no front-end build | Simple to run and explain; reuses the old site's look |
| Draft and retired courses give 404 and are left out of the sitemap | Unfinished or old content stays hidden |
| Old `.html` links redirect (301) to the new pages | Search engines and bookmarks keep working |
| The slug (web address) never changes when a title is edited | Links stay valid |
| `is_admin` cannot be set through a form (not mass-assignable); staff accounts are made with `loopcasts:make-admin` | Nobody can make themselves admin; the password is typed hidden and never stored in a file |

## MCP server (Step 4b, course requirement)
| Decision | Why |
|---|---|
| Official `laravel/mcp` package, **local** server (stdio) | Stays inside the Laravel stack; nothing exposed to the internet |
| Five tools, all read-only | An AI client can look things up but never change, delete or send anything |
| Passwords and MD5 hashes are never returned; the data quality tool returns counts only | Privacy by design |

## Login and members area (Step 5)
| Decision | Why |
|---|---|
| **Laravel Fortify** instead of Breeze | Breeze is no longer offered for new Laravel versions. Fortify is Laravel's official login back-end, so the pages use our own design and no separate front-end build is needed |
| Old MD5 passwords work once, then are replaced by bcrypt and the MD5 is deleted | Old customers don't need a new account, and the weak hash disappears |
| A password reset also deletes the MD5 hash | No weak hash left behind |
| One access rule for everything (`User::canWatch`): running subscription **or** the course bought and paid | The members pages, MCP and later n8n give the same answer |
| Emails are stored in lowercase, also on register | No duplicate accounts by typing capitals |
| Login is limited to 5 tries per minute | Protects against password guessing |
| Layout refresh: one spacing and type scale, content left + sticky buy box right, 3-step checkout indicator, 44 px touch targets | Clearer proportions and a calmer checkout; works on phones (stacks to one column) |
| Accent colour darkened to #c2410c, visible keyboard focus, reduced motion respected | Text and buttons meet WCAG AA contrast (white on the old orange was only about 3.6:1) |
| Video player is a placeholder | The Vimeo export contains test ids; with real ids it becomes a Vimeo embed |

## Orders and payments (Step 6)
| Decision | Why |
|---|---|
| VAT rules live in one class (`VatCalculator`) with a test per rule, including the 2026-0015 case | Typing 21% on a reverse-charge invoice (credit note 2026-0029) can't happen any more |
| The customer sees price, VAT and total before paying | No surprises, no correction afterwards |
| VAT number: format check against the chosen country, no VIES lookup yet | Same level as today ("I do not check whether the number is valid"); VIES is a possible next step |
| Invoice numbers come from a locked counter per year, only when a payment is confirmed | Consecutive without gaps and never twice (the February double number) |
| The paid status is always asked from Mollie itself, by the webhook and when the customer returns | The webhook body or the browser can't fake a payment; also works locally without a public webhook URL |
| Paying twice (webhook + return page) gives access, an invoice number and an email only once | Database lock + check inside a transaction |
| Monthly = 1 month access, yearly and team = 1 year, single course = that course for good | One-off payments for now; automatic monthly renewal is a later step |
| Access email is sent right after payment | Customers no longer wait until Friday for their login |
| A fake payment page (`PAYMENT_GATEWAY=fake`) for tests and a demo without a Mollie key; refused in production | The whole flow can be shown and tested without real money or a key |
| Imported orders got their VAT recalculated with the same rules (`orders:recalculate-vat`): 191 Belgium, 54 EU private, 38 reverse charge, 17 outside EU | One way of calculating VAT for old and new orders |
| `legacy_invoice_nr` renamed to `invoice_nr` | Numbers are no longer only from the old files |

## n8n (Step 8)
| Decision | Why |
|---|---|
| n8n runs free in Docker on the laptop, on the DDEV network | Same local setup as the rest; n8n Cloud could not reach the local site without extra tunnels |
| Laravel calls n8n after the payment is fully processed, with a 5 s timeout, and only logs errors | The customer's access never depends on n8n being up (tested) |
| The webhook checks a secret token header (from `.env`, never in git); a wrong token gets 401 | Nobody else can write into the invoice register |
| Invoice register as a CSV file (`n8n-files/`, not in git) instead of Google Sheets | No account needed, customer data stays on the laptop; swapping in a Sheets node is one node |
| Workflows are files in `n8n/` and loaded with `scripts/n8n-import.sh` | Versioned in git, reproducible, no secrets inside |
| Error workflow mails the team when any flow fails; file and mail nodes retry 3 times | Problems are noticed without someone watching n8n |

## Accounts and subscriptions
| Decision | Why |
|---|---|
| Customers manage their own details and password on `/account`; staff only look (`/admin/users`) | Fewer people touching customer data; staff rights are given in the terminal (`loopcasts:make-admin`), never through a form |
| A daily check (`subscriptions:check`, 07:00, Laravel scheduler in DDEV) sends a reminder 7 days before the end | Customers can renew in time; each mail is sent only once (timestamp per subscription) |
| An ended subscription is never removed automatically: it becomes "waiting for approval" and staff get one mail | A wrong removal costs a customer; a person decides. The customer keeps access until then |
| Approve = ended + mail to the customer; Keep = 14 extra days | Simple choices, both logged on the subscription |
| Renewing early starts the new period the day after the current one | No paid days are lost |
| Done in Laravel instead of n8n | The rules need the database and are covered by tests; n8n stays for mails to finance and alerts |

## Support flow (n8n + AI)
| Decision | Why |
|---|---|
| Questions come in through a form on the site (`/support`) instead of the shared mailbox | One entry point, nothing gets lost; if n8n is down Laravel mails the question to support@ itself |
| n8n asks the portal for the facts of that one customer (`/n8n/support-context`, token, read-only) | Drafts use real data (access until…, order status) instead of guesses; no passwords, no other customers |
| OpenAI only sorts and drafts; it has no tools and no database access | A mail can try to give the AI orders (mail 496 does). The worst it can do is write a bad draft |
| Every draft is approved by a person before it is sent ("Send this answer" / "I answer myself") | AI makes mistakes; the customer only ever gets text a person accepted |
| Refunds, team seats, lesson content and anything suspicious get no draft, they go to Lotte | Money and access changes need a person (handbook: "discuss with Marieke") |
| A safety check before the AI and a check of the AI answer after it (category from a fixed list, no passwords) | Never trust the model output blindly |
| Keyword rules take over when OpenAI fails or has no key | The flow keeps working; the mail says which path sorted it |
| Customer text is escaped with numeric entities in the approval mail | n8n's mail node turns `&lt;` back into `<`; found in testing, numeric entities survive |
| The OpenAI key lives only in n8n's encrypted credentials; `n8n-import.sh` creates a placeholder once and never overwrites it | No secret in git |
| Accuracy is measured on the real inbox export (`scripts/support-eval.py`, [evaluation.md](evaluation.md)), counts only | We know how good it is instead of guessing; no mail text in the repo |

## Newsletter
| Decision | Why |
|---|---|
| The Excel list (6,195 rows) is imported once with `newsletter:import`: obvious typos repaired (mailto:, ;, @@, " at "), 230 duplicates merged, 17 unusable addresses reported, not guessed | Same rule as the other imports: fix what is certain, report the rest |
| Double opt-in for new sign-ups (confirmation link, valid 7 days) | Only the owner of a mailbox can add it; GDPR proof of consent |
| Signed unsubscribe link per person (Laravel `signed` middleware) | Changing the id or the signature gives 403, so nobody can unsubscribe someone else |
| The link opens a page with a button; the button unsubscribes | Mail scanners open links automatically, people press buttons |
| Same message whether an address was already subscribed or not | The form cannot be used to find out who is on the list |
| Honeypot field + 5 sign-ups per minute | Stops simple bots without a CAPTCHA |
| Unsubscribe replies are handled by n8n *automatically* (no approval) | Unlike support answers, a wrong unsubscribe costs little and a missed one breaks the GDPR; angry replies also go to Yasmine |
| Out-of-office replies are ignored, real questions are forwarded to Yasmine | Her inbox only shows what needs a person |
| Admin export: CSV of confirmed subscribers with their own unsubscribe link | Ready for a mailing tool; no more 69 BCC batches and no more CC accidents |

## Backups and monitoring
| Decision | Why |
|---|---|
| Nightly backup by the Laravel scheduler (already running in DDEV), not a separate cron | One place for all scheduled jobs; it runs whenever the project runs |
| The dump password goes in a private temporary option file, not on the command line | Other processes can read command lines; `--defaults-file` also ignores DDEV's root config |
| 14 days kept, backups not in git | Enough to go back two weeks; dumps contain customer data |
| Uptime check opens `/courses`, not `/up` | `/up` keeps answering in maintenance mode; the course page is what customers see and needs PHP, Laravel and the database. `/up` also checks the database now |
| n8n remembers the last state and only mails on a change | One "down" and one "back up" mail instead of a mail every 5 minutes |
| Every check is also written to `n8n-files/uptime-log.csv` | Locally Mailpit runs inside DDEV: when all of DDEV is stopped the mail cannot go out, the log still shows it. In production the alert would use a mail server outside the site |

## Way of working
| Decision | Why |
|---|---|
| Everything runs locally (DDEV); the client reviews via `ddev share` (ngrok) | No hosting needed for this project |
| feature branch → PR to staging → client OK → PR to main | Main only holds validated work |
| Tests run on GitHub for every PR (GitHub Actions) | A change that breaks something is visible before merging |
| Ruleset on `main` and `staging`: only through a pull request with a green PHPUnit check, no force push, no deletion | Became possible when the repo went public. Proof: a deliberate VAT bug (PR #49) turned the check red and GitHub refused the merge (`BLOCKED`), see `docs/screenshots/failing-test-blocks-merge.png` |
