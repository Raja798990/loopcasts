# Data quality report — LoopCasts import

Result of `ddev artisan import:loopcasts` on the Dropbox exports of 30 June 2026 (run on 27 October 2026).
This file only holds counts. The full list with file, row and reason is written to
`storage/logs/import-report.txt` on every run; it contains customer emails, so it stays out of git.

## How to read it
- **fixed** — the value was messy and was cleaned automatically (e.g. `België` → `BE`).
- **skipped** — the row could not be used and was not imported.
- **note** — imported, but someone should look at it (duplicates, missing data).

## Per file

| File | Rows in file | Imported | Fixes | Skipped | Notes |
|---|---:|---:|---:|---:|---:|
| course catalogue.xlsx | 60 | 60 | 69 | 0 | 20 |
| vimeo export 2026-06-30.csv | 599 | 599 | 26 | 0 | 0 |
| users table export 2026-06-30.sql | 1,961 | 1,961 | 345 | 0 | 189 |
| orders 2026.xlsx | 300 | 300 | 272 | 0 | 31 |

Every row of every file was imported. Before the cleaning step, only 38 courses, 414 videos and 21 of the
300 orders could be imported.

## Per problem type

| Type | What | Count |
|---|---|---:|
| fixed | subscription marked active but end date already passed → expired | 345 |
| fixed | order country (`belgie`, `België`, `Belgium`, `B`, `Holland`, `UK`, … → ISO code) | 106 |
| fixed | order date (`5-1-26`, `6 jan`, `03.02.2026`, `01/15/2026`, …) | 72 |
| fixed | order price (`€ 149`, `149,00`, `149.00` → cents) | 44 |
| fixed | course duration (`1h20`, `55 min`, `1:45:00` → minutes) | 36 |
| fixed | order email (spaces, capitals) | 29 |
| fixed | course name in order remark (`course: webhooks` → full title) | 21 |
| fixed | course publish date | 19 |
| fixed | course level (`easy`/`medium`/`expert`, capitals) | 14 |
| fixed | video title (`mollie payments - 01` → `Mollie payments — 01`) | 26 |
| note | single-course member in old site, unknown which course (no access row created) | 168 |
| note | same email twice in the members export | 21 |
| note | order without invoice number (`waiting` or empty) → imported as pending | 20 |
| note | course without single price → only via subscription | 11 |
| note | possible duplicate order (same customer + product within 31 days) | 10 |
| note | course level empty → left empty | 4 |
| note | course publish date empty or without year → left empty | 3 |
| note | course duration empty or `?` → left empty | 2 |
| note | duplicate invoice number (`2026-0071` used twice) | 1 |

## Key findings
1. **Status in the old members table can't be trusted.** 345 of 1,961 members (18%) are marked active
   while their end date has passed. Access was never switched off by hand.
2. **There is no single format for anything typed by hand.** In the orders file, 35% of the countries,
   24% of the dates and 15% of the prices were written in a non-standard way. One date (`06/10/2026`) was
   month/day while most are day/month; it could only be resolved because the export is from June.
3. **Invoice numbers are not reliable.** 20 orders have no number and one number is used twice. Numbers must
   come from the system, not from a person (handled in Step 6).
4. **Single-course purchases lose information.** The old site doesn't store which course was bought
   (168 members), and in the orders file the course is only in a free-text remark, sometimes shortened.
5. **The same customer appears more than once.** 21 duplicate emails in the members export and 10 orders
   that look like a second order by mistake (one remark literally says "same person?").
6. **The catalogue is incomplete.** 4 courses have no level, 11 no single price, 2 no duration, and one
   publish date has no year (`24 okt`).

## Decisions taken
- A missing level or price never blocks a course: it is imported with an empty value and reported.
  An empty price means "only via subscription"; no price is invented.
- `active = 1` with a past end date is imported as `expired`.
- Orders with an invoice number are `paid`, without one `pending`.
- Duplicate invoice numbers and possible duplicate orders are imported and reported, not removed:
  a person has to decide which one is right.
- VAT on imported orders is left empty (unknown) and is recalculated with the VAT calculator in Step 6.
