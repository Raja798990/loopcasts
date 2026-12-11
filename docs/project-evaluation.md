# Evaluation: time saved, cost, reliability, security, privacy

All "before" times come from the handbook (chapters 2–7). "After" is what a person still does with the portal.
These are estimates from the team's own numbers, not measurements in a running company.

## Time saved per week

| Task | Before (handbook) | After | Saved / week |
|---|---|---|---|
| Typing orders, mailing back for missing details (Lotte) | 35 orders × 5 min, 1 in 3 takes 15 min ≈ 4.9 h | Customer fills in a validated form | ≈ 4.9 h |
| Making invoices in Word (Marieke) | 30–35 × 8 min ≈ 4.3 h | Number, VAT and register are automatic | ≈ 4.3 h |
| Monthly invoices for ~210 monthly subscribers | "a very long day" a month ≈ 2 h/week | Invoice made when the payment is confirmed | ≈ 2 h |
| Matching bank transfers (Marieke) | Friday afternoon ≈ 2 h | Mollie gives the status | ≈ 2 h |
| Creating logins in phpMyAdmin (Lotte) | 35 × 5 min ≈ 2.9 h | Access starts by itself | ≈ 2.9 h |
| Renewal mails (Lotte) | 80–100 a month, "most of a day" ≈ 1.5 h/week | Reminder by itself; staff click Approve/Keep (≈ 10 min) | ≈ 1.3 h |
| Password resets (Lotte) | 15–20 × 5 min ≈ 1.5 h | Customers reset it themselves | ≈ 1.5 h |
| Support answers (team) | 60–80 mails, answered from memory | Sorted + draft with the customer's facts; check and approve. Assumed 2 min saved on the ~60 % that get a draft | ≈ 1.5 h |
| Newsletter list upkeep (Yasmine) | Wednesday: paste sign-ups, search unsubscribes ≈ 1 h | Sign-ups and unsubscribes handle themselves | ≈ 1 h |
| Website pages for new videos and courses (Tom) | 2 × 20 min per week + 2 h per new course | Pages come from the database | ≈ 0.7 h |
| Backup to USB (Marieke) | 40 min, 2 Fridays out of 3 | Nightly, automatic | ≈ 0.5 h |
| **Total** | | | **≈ 22 hours a week** |

That is more than half a full-time job, in a team of five. Not counted: sending the newsletter (3 h every Thursday)
still needs a mailing service; the portal only delivers the clean list.

## Mistakes that cannot happen any more

| Before (seen in the data or the handbook) | Now |
|---|---|
| Invoice number 2026-0071 used twice | Locked counter per year; tested with two payments at the same moment |
| 21 % VAT on a reverse-charge invoice (2026-0015) | VatCalculator with tests for every rule |
| PDF of customer A sent to customer B | The access mail goes to the account that paid |
| ~120 ended accounts that still worked, some for a year | Daily check; ended subscriptions go to staff for a decision |
| Waiting from Monday to Friday for a login | Access seconds after the payment |
| People unsubscribing three times, GDPR complaint | One-click signed unsubscribe link + replies handled by n8n |
| Last database backup six weeks old, never tested | Nightly dump, 14 days kept, restore = `ddev import-db` |
| Nobody notices the site is down | Mail within 5 minutes, and again when it is back |

## Cost

| Item | Cost | Note |
|---|---|---|
| n8n | € 0 licence | Self-hosted in Docker (Community Edition) |
| OpenAI gpt-4o-mini | well under $ 1 a month | $ 0.15 per million input tokens, $ 0.60 per million output tokens (OpenAI price, December 2026). Support: ~80 mails × ~3,500 input + 300 output tokens ≈ $ 0.06 a week. Newsletter replies: a few hundred short ones ≈ $ 0.03 a week |
| Mollie | no monthly fee, a fee per payment | Check the current rates on mollie.com; today bank transfers are free but cost hours of matching |
| Hosting | more than today's € 9/month shared hosting | n8n needs Docker, so a small VPS; the Laravel site can run on the same machine |
| Building it | one student, one semester | Everything is in git, with tests, so a developer can take over |

Against ≈ 22 hours a week saved, the running cost is a few euros a month plus the payment fees.

## Reliability: what breaks first, and what happens then

| If this fails | Then | Measure |
|---|---|---|
| n8n is down | Payment, invoice number and access still work; only the register line and the mail to finance are missing | Laravel waits max. 5 s and logs it; the error workflow mails when a flow fails |
| OpenAI is down or has no key | Support and newsletter replies are sorted by keyword rules | Error output of the OpenAI node; the mail says which path sorted it |
| Mollie's webhook does not arrive | The customer returns to the site, which asks Mollie itself | Status always read from Mollie, safe to repeat |
| The same webhook arrives twice | One invoice number, one subscription | Row lock + "already paid" check |
| The database or the site is down | Customers see an error | Uptime check mails within 5 minutes; nightly backup |
| A bad code change | Cannot reach `main` or `staging` | 208 tests on every pull request + ruleset (proof: PR #49) |
| The Mac sleeps (local setup) | Scheduler and n8n stop | Production would run on a server; `demo-start.sh` restarts everything |

## Security

- No passwords, keys or tokens in git or in the n8n workflow files; the OpenAI key lives only in n8n's encrypted credentials.
- Webhooks between Laravel and n8n need a secret token (wrong token = 401).
- Staff pages need the admin role; staff rights are only given in the terminal.
- Old MD5 passwords are replaced by bcrypt at the first login.
- Signed links for unsubscribe and confirmation (changed link = 403).
- The AI cannot act: no tools, no database. Prompt-injection mail 496 and phishing mail 497 were flagged, not answered.
- Rate limits on login, support and newsletter forms; a honeypot against bots.
- `composer audit` is clean; packages updated (PR #42).

## Privacy (where does the customer's data go?)

| Data | Goes to | Why | Limit |
|---|---|---|---|
| Name, e-mail, VAT number, orders | Portal database (MariaDB) | To deliver and invoice | Read-only MCP tools never return passwords |
| Payment | Mollie | To pay | Card details never touch the portal |
| Paid order details | n8n → invoice register (CSV) + mail to finance | Bookkeeping (7 years by law) | File stays local, not in git |
| Support question + a few account facts | OpenAI | To sort and draft | No passwords, no other customers; a person approves the answer |
| Newsletter reply | OpenAI | To recognise "unsubscribe" | Only the reply text and sender |
| Newsletter e-mail | Portal database | To send the newsletter | Double opt-in; unsubscribe in one click |

Still to do outside this project: a register of processing activities, a privacy policy that names OpenAI and
Mollie, and a data processing agreement with OpenAI (handbook ch. 7: "we should do something about GDPR").

## Accuracy of the AI steps

- Support sorting: 100 of 102 on the real inbox export ([evaluation.md](evaluation.md)).
- Newsletter replies: 46 of 46 ([evaluation-newsletter.md](evaluation-newsletter.md)).
- Both measured with the keyword fallback because no OpenAI key was set; rerun the scripts after adding the key.

## With two more weeks

1. Recurring payments with Mollie mandates, so monthly subscribers no longer reorder.
2. Connect a mailing service (with the CSV export) so the newsletter is sent in one click.
3. Vimeo API: upload, privacy setting and chapters by script (handbook ch. 4: an hour per video).
4. Move from the laptop to a small server with HTTPS, so Mollie's webhook and the scheduler run 24/7.
