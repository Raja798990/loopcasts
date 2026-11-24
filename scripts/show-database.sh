#!/usr/bin/env bash
# Quick look inside the LoopCasts database (MariaDB in DDEV): tables, row counts and a few example rows.
# No customer emails are printed.
set -euo pipefail
cd "$(dirname "$0")/.."
export PATH=/opt/homebrew/bin:/usr/local/bin:$PATH

echo "== Tables in the LoopCasts database =="
ddev mysql -e "SHOW TABLES;"

echo
echo "== How many rows per table =="
ddev mysql -e "
SELECT 'courses' AS table_name, COUNT(*) AS rows_count FROM courses
UNION ALL SELECT 'videos', COUNT(*) FROM videos
UNION ALL SELECT 'users (customers + staff)', COUNT(*) FROM users
UNION ALL SELECT 'subscriptions', COUNT(*) FROM subscriptions
UNION ALL SELECT 'orders', COUNT(*) FROM orders
UNION ALL SELECT 'products', COUNT(*) FROM products;"

echo
echo "== Products (prices in cents) =="
ddev mysql -e "SELECT code, name, price_cents FROM products;"

echo
echo "== First 5 courses =="
ddev mysql -e "SELECT id, title, level, status, duration_minutes, single_price_cents FROM courses ORDER BY title LIMIT 5;"

echo
echo "== Latest 5 orders (no emails) =="
ddev mysql -e "SELECT id, invoice_nr, ordered_on, country, vat_rule, total_cents, status FROM orders ORDER BY id DESC LIMIT 5;"
