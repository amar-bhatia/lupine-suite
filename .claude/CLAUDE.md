# Lupine Suite — single-company, India edition (POS / Finance) — project memory

**This is NOT the SaaS product.** It is a separate project (folder `pos_single`, database `pos_single`,
`http://localhost/pos_single/`) cloned from the multi-tenant SaaS app (`../pos`, database `lupine`) and
reduced to **one company, India only**: GST invoicing, POS billing, receipts, credit/debit notes,
expenses, purchase orders, delivery challans, inventory with batch/expiry tracking, fixed assets,
GSTR-1/GSTR-3B exports, plus a small CRM (leads, quotations). No sign-up, plans, payments or referrals.
Read `.claude/docs/india-edition.md` first: it lists exactly what differs from the SaaS app.

**This is accounting software: a wrong number or a stock count that drifts is a production incident.**
Prefer correctness over cleverness.

## Stack
- CodeIgniter **4.6.0**, PHP 8.3 (WAMP, `D:\apps\wamp64`), MySQL 8.4, served at `http://localhost/pos/`
- AdminLTE 2 + Bootstrap 3 + jQuery + DataTables (legacy `iDisplayStart`/`sSearch` params)
- TCPDF (PDFs), PhpSpreadsheet (Excel import/export), PHPMailer, Razorpay SDK
- No tests, no build step. Schema changes go through CI4 migrations (rule 11). Front-end JS is plain files in `assets/js/`.

## Where things live
| What | Where |
|---|---|
| All routes (explicit, no auto-routing) | `app/Config/Routes.php` |
| Feature code (HMVC-style) | `app/Modules/<Module>/{Controllers,Models,Views}` (namespace `Modules\…`) |
| AJAX/JSON endpoints for the UI | `app/Modules/Webservices/Controllers/*` → `api/<module>/<method>` |
| Table-name constants (`INVOICE`, `ITEMS`…) | `app/Config/Constants.php` |
| Custom validation rules (`checkQty`, `duplicateInvoice`…) | `app/Config/CustomValidationRules.php` |
| Global helpers (`default_view`, `upload_file`, India GST helpers `gst_*`, `india_*`) | `app/Helpers/common_helper.php` (autoloaded) |
| Auth filters | `app/Filters/Auth_filter.php`, `Api_auth_filter.php` |
| Mail / Excel / Razorpay wrappers | `app/Libraries/` |
| Page JS (one file per area) | `assets/js/<area>.js` (e.g. `finance.js`) |
| End-user guide (static HTML + annotated screenshots) | `help/` (sources + regeneration: `.claude/help-docs-src/README.md`) — update it when a screen's fields or flow change |

## Rules that must never be broken
1. **Company scoping.** There is one company (`SINGLE_COMP_ID` = 1) but the schema still carries `CompID`
   everywhere, so keep filtering by `CompID = $this->userdata['CompID']` (never a CompID from the request) and
   keep taking `$comp_id` in fetch-by-ID methods. Do not strip `CompID` from queries/tables.
2. **Auth on every route.** New web routes get `['filter' => 'auth_filter']`; new API routes
   get `['filter' => 'api_auth_filter']`. Pass options as the **3rd** arg; a 4th arg is ignored.
3. **No subscription gate.** Nothing expires: login sets `SubscriptionEndDate = NO_EXPIRY_DATE` (2099-12-31)
   so the inherited `<= $subscription_end_date` list caps and `subscription_time_left()` calls are harmless
   no-ops. Do not add new gates; a few dead "Re-new your subscription" branches remain in `Webservices/*`.
4. **Money**: columns are `DECIMAL(10,2)`; round only at line-total level with `round($x, 2)`;
   never store floats computed in JS without recomputing server-side.
5. **GST split is server-authoritative.** Items carry ONE GST rate; CGST/SGST/UTGST/IGST rows are derived from the
   supplier vs place-of-supply state (`india_gst_normalize_post()` in every document save). Never trust tax names from the browser.
6. **Stock moves in lockstep with documents.** A Good line on an invoice/POS/debit note decreases
   `items.Qty` + `stock_inward_logs.RemainingQty` + `inward_outward_reports`; credit notes and stock
   inward increase them. Change one path → check the others. See `docs/domain.md`.
7. **No raw SQL string concatenation with request data.** Use Query Builder bindings or
   `$db->escape()`. Existing code does this in places; don't copy it.
8. **Escape output** in views (`esc()`) for anything user-entered. CSRF is globally **off**.
9. Do not run DDL/DML against the local DB without asking. Read-only `SELECT`/`information_schema` is fine.
10. Never commit `.env` or print secrets from it.
11. **Schema and master-data changes: one migration, no loose SQL files.** Adding or changing a table/column/index = a CI4 migration class in
    `app/Database/Migrations/` (`YYYY-MM-DD-HHMMSS_Name.php`, with `up()` and `down()`), AND the same change folded into BOTH
    `database/pos_single_fresh_install.sql` and `database/pos_single_demo.sql` (the only SQL files; never create another). Seed/master rows
    (asset types, rates...) go in the same migration and the same two files. Do not run it on the local DB without asking (rule 9). Details: `.claude/docs/database.md` > Schema changes.

## Reference docs (read the one you need before working in that area)
- `.claude/docs/india-edition.md` — **what differs from the SaaS app** (read first)
- `.claude/docs/architecture.md` — request lifecycle, session shape, single-DB (`lupine`) setup, layout/view system
- `.claude/docs/domain.md` — business purpose, every document type, money & GST math, stock flows
- `.claude/docs/database.md` — the single `lupine` database, which table lives where, conventions, how to inspect schema
- `.claude/docs/conventions.md` — copy-paste templates for controller / model / view / API / JS
- `.claude/docs/api.md` — `api/*` endpoints, auth, DataTables response format
- `.claude/docs/known-issues.md` — verified bugs & security gaps (check before "fixing" odd code)

## Skills (in `.claude/skills/`)
- `ci4-feature` — add a page/CRUD feature end-to-end in this codebase's style
- `finance-document` — create or change an invoice-like document (lines, taxes, stock, numbering, GSTR)
- `db-schema` — look up real table/column definitions from the local MySQL
- `finance-review` — pre-commit review checklist for anything touching money, tenants or stock

## Commands
```bash
# PHP lint a changed file (PHP is on PATH via WAMP)
php -l app/Modules/Finance/Controllers/Finance_controller.php
# List routes
php spark routes
# Run a cron job locally (CLI-only routes; index.php is in the project root, not public/)
php index.php cron/stock-expiry-mail
php index.php cron/remove-perished-stock
# Read-only schema lookup
/d/apps/wamp64/bin/mysql/mysql8.4.7/bin/mysql.exe -uroot -e "DESCRIBE pos_single.invoice"
```

## Working style for this repo
- **CSS:** never add a `<style>` tag to a page/view (unless that file already has one). Custom CSS goes in `assets/css/brain.css`, scoped under a page wrapper class (e.g. `.pricing-page`). The public landing page uses its own `assets/frontend/css/style.css`.
- Match the surrounding code style (tabs in older Finance files, `$this->userdata`, snake_case
  method params, PascalCase DB columns) instead of refactoring while fixing.
- Fix a bug in the smallest place; list related occurrences (copy-pasted logic is common) and ask
  before sweeping changes.
- This folder is not a git repo yet (it was copied without history). Commit only when asked.
