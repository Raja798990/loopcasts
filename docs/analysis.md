# Analysis: what is worth automating at LoopCasts

Source: the internal handbook (chapters 01–07) and the Dropbox copy. Times are the ones the team gives in the
handbook; where they give a range, the middle is used.

## As-is in one paragraph

LoopCasts (5 people, about 1,400 customers, 60 courses, 2 videos a week) runs on Excel files in Dropbox and on
Outlook. An order is an e-mail that Lotte types into `orders 2026.xlsx`; on Friday Marieke types the invoice in Word,
calculates the VAT on her phone and matches bank transfers by hand; after that Lotte creates the login in phpMyAdmin.
A customer who pays on Monday waits until Friday evening for access. Renewals, password resets, the newsletter list,
backups and the website pages are all done by hand. See the as-is model: [bpmn/as-is-ordering.svg](bpmn/as-is-ordering.svg).

## Opportunity log

| # | Process (handbook) | Who | How often · time today | Problem | Decision | Solved by |
|---|---|---|---|---|---|---|
| 1 | Order by e-mail, typed into Excel (ch. 3) | Lotte | ~35/week · 5 min, 15 min when details are missing (1 in 3) | Missing VAT numbers and addresses, conflicted copies of the sheet | **Automate** | Order form with validation (#11) |
| 2 | Invoice in Word, VAT on a phone, register in Excel (ch. 3) | Marieke | 30–35/week · 8 min; ~210 monthly invoices on one Friday | Duplicate invoice number 2026-0071, wrong VAT (2026-0015), PDF to the wrong customer | **Automate** | VAT calculator + locked invoice counter (#12, #13) |
| 3 | Matching bank transfers by hand (ch. 3) | Marieke | Friday afternoon | Half the payments have no invoice number; € 4,000 open "I think" | **Automate** | Mollie: the status comes from the payment provider (#13) |
| 4 | Creating logins in phpMyAdmin with MD5 (ch. 3) | Lotte | ~35/week · 5 min | Days of waiting for access, made-up passwords mailed in plain text | **Automate** | Instant access after payment, own password, bcrypt (#8–#10) |
| 5 | Finance gets the invoice details (ch. 3) | Marieke | per order | Retyping in the register | **Automate** | n8n *Order paid*: register + mail (#16) |
| 6 | Renewal mails and switching off ended accounts (ch. 6) | Lotte | 80–100 mails/month, "most of a day"; deactivation "slips" | ~120 ended accounts still worked, some for a year | **Automate, with a person deciding** | Daily check, reminder, staff approve/keep (#19) |
| 7 | Password resets by hand (ch. 6) | Lotte | 15–20/week · 5 min | Nobody checks who asks; passwords mailed | **Automate** | "Forgot password" link (#8) |
| 8 | Support inbox, no tickets (ch. 6) | Lotte, Pieter, Marieke | 60–80 mails/week | Double answers or none; answers from memory | **Automate the sorting and the draft, not the sending** | n8n *Support triage* with AI + approval (#17, #18) |
| 9 | Newsletter list: sign-ups pasted, unsubscribes searched in the inbox (ch. 5) | Yasmine | Every Wednesday | Unsubscribed people still mailed; GDPR complaint | **Automate** | Double opt-in, signed unsubscribe link, n8n *Newsletter replies* (#20) |
| 10 | Website pages copied by hand per course and video (ch. 2) | Tom | 2 h per course, 20 min per video | Site and catalogue disagree; no test site | **Automate** | Pages from the database, sitemap, admin page (#6, #7, #22) |
| 11 | Messy Excel data (catalogue, orders, users) (ch. 3, 4) | everybody | continuous | 1h20 / 80 min / 1:20:00, wrong countries and dates | **Automate once** | Import with cleaning + data-quality report (#1–#5) |
| 12 | Backups to a USB stick, never tested (ch. 7) | Marieke | Friday, 40 min, 2 out of 3 weeks | Last database export 6 weeks old | **Automate** | Nightly `backup:run` (#21) |
| 13 | Nobody knows when the site is down (ch. 7) | – | – | "We find out when a customer mails us" | **Automate** | n8n uptime check (#21) |
| 14 | Passwords in `paswoorden.xlsx` (ch. 7) | everybody | – | Shared logins, ex-intern still has access | **Process change, not automation** | [password-migration.md](password-migration.md) (1Password) |
| 15 | Questions for staff about orders and data | Lotte, Marieke | daily | Searching Excel | **Automate (read-only)** | MCP server with 5 tools (#25–#29) |

## Deliberately NOT automated

| Process | Why not |
|---|---|
| Writing course scripts and recording (ch. 4) | Creative core of the company; Marieke: "that is the real work and I enjoy it" |
| Video editing (ch. 4) | Craft work, no repeatable rules |
| Workshop quotes (ch. 3) | 4–6 a year, every one different, and Marieke likes doing them: no gain |
| Sending a support answer without a person | An AI can be wrong or manipulated (inbox mail 496 tries); a person approves every answer |
| Removing a subscription without a person | A wrong removal costs a paying customer; staff approve or give 14 extra days |
| Social posts in four tones, thumbnails, subtitles, Vimeo upload checklist (ch. 4, 5) | Good candidates for later (AI drafts, Vimeo API, € 1.50/min subtitles vs speech-to-text), but outside the order-to-access chain chosen for this project |
| Sending the newsletter itself | Needs a mailing service; the portal now delivers a clean list with a personal unsubscribe link per person to put into one |

## Scope

The chain from **"a customer wants a course" to "the customer is watching and finance has the invoice"**, plus what
keeps that chain healthy: renewals, support, the newsletter list, backups and monitoring. Chosen because it takes the
most hours (Lotte and Marieke spend most of their week on it, handbook ch. 3), causes the expensive mistakes (duplicate
invoice numbers, wrong VAT, free access for ended accounts) and is rule-based, so it can be automated reliably.

To-be models: [ordering](bpmn/to-be-ordering.svg), [subscription check](bpmn/to-be-subscription-check.svg),
[support](bpmn/to-be-support.svg).

## Requirements

**Functional**
1. A customer orders and pays online without anybody typing anything (form → Mollie → access).
2. VAT follows the rules: Belgium 21 %, EU company with a valid VAT number 0 % reverse charge, outside the EU 0 %.
3. Invoice numbers are consecutive per year, without gaps or duplicates, also when two payments arrive at once.
4. Access starts the moment the payment is confirmed; a failed or cancelled payment gives no access.
5. Finance receives every paid order in the invoice register and by mail.
6. Customers manage their own details, password and invoices.
7. Subscriptions get a reminder before the end; ended ones are closed only after a person approves.
8. Support questions are sorted and get a draft answer; a person approves before anything is sent.
9. People can sign up for and leave the newsletter themselves; unsubscribe replies are handled.
10. Staff can fix course data and look up customers without Excel.

**Non-functional**
- Reliability: n8n or OpenAI being down never blocks a payment or access; every failing flow sends an alert; the site is checked every 5 minutes; nightly backups.
- Security: no secrets in git or in workflow files; webhooks need a secret token; staff pages need the admin role; signed links; payment status always asked from Mollie.
- Privacy: only the data a step needs (OpenAI gets the question and a few account facts, never passwords); double opt-in; customer data out of git.
- Maintainability: every change through a pull request with green tests (ruleset); the environment is code (DDEV); workflows are files in git.
- Usability: one form per task, clear errors, works on a phone.

Every requirement is a ticket on the GitHub Project board; all 28 are *Validated*.
