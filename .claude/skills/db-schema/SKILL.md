---
name: db-schema
description: Look up real table and column definitions, foreign keys, enums and master data for the Lupine POS database (`lupine`; formerly core, finance, inventory, lead_management) from the local WAMP MySQL, read-only. Use before writing queries, adding columns, or when unsure which database a table is in or which audit/tenant columns it has.
---

# Inspect the schema (read-only)

There are no migrations; the local MySQL is the schema reference. Mapping of table → DB → CI
connection is in `.claude/docs/database.md`.

```bash
MYSQL=/d/apps/wamp64/bin/mysql/mysql8.4.7/bin/mysql.exe   # root, no password, localhost
```

Common lookups:
```bash
# which area/DB holds a table (old DBs still exist until dropped)
$MYSQL -uroot -N -e "SELECT TABLE_SCHEMA FROM information_schema.TABLES WHERE TABLE_NAME='receipts'"

# columns with types / nullability / defaults
$MYSQL -uroot -e "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='lupine' AND TABLE_NAME='invoice' ORDER BY ORDINAL_POSITION"

# full DDL (indexes, FKs, cascade rules)
$MYSQL -uroot -e "SHOW CREATE TABLE lupine.credit_notes\G"

# what gets deleted with a row (cascade map)
$MYSQL -uroot -e "SELECT TABLE_NAME, CONSTRAINT_NAME, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE REFERENCED_TABLE_NAME='invoice'"

# tables with a tenant column
$MYSQL -uroot -N -e "SELECT TABLE_SCHEMA, TABLE_NAME FROM information_schema.COLUMNS WHERE COLUMN_NAME='CompID' ORDER BY 1,2"

# find a column anywhere
$MYSQL -uroot -e "SELECT TABLE_SCHEMA, TABLE_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE COLUMN_NAME LIKE '%Expiry%' AND TABLE_SCHEMA = 'lupine'"

# master/lookup values
$MYSQL -uroot -e "SELECT * FROM lupine.payment_mode_master; SELECT * FROM lupine.service_tax_types_master; SELECT * FROM lupine.privileges_master"
```

Rules:
- Only `SELECT`, `SHOW`, `DESCRIBE`, `information_schema`. No `INSERT/UPDATE/DELETE/ALTER/DROP/TRUNCATE`
  unless the user explicitly asks in this conversation.
- Don't dump tenant data (names, emails, phone numbers, GSTINs) into the chat; use `COUNT(*)`
  or `LIMIT 1` with only the columns you need.
- The local DB may lag production; if code references a column that doesn't exist locally, say so
  instead of assuming the code is wrong.
- When proposing a schema change, output the SQL (with the target DB qualified, e.g. `ALTER TABLE lupine.invoice ...`)
  and add a matching constant in `app/Config/Constants.php` for new tables.
