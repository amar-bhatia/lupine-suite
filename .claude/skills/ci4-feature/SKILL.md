---
name: ci4-feature
description: Add a new page, CRUD screen, list, export or JSON endpoint to the Lupine POS/Finance CodeIgniter 4 app, following its module/route/model/view/DataTables conventions with tenant isolation and subscription gating. Use when asked to build or extend a feature, screen, report or API endpoint in this repo.
---

# Add a feature to this CI4 app

Read first: `.claude/docs/conventions.md` (templates), `.claude/docs/architecture.md` (session, DBs).
If the feature creates or edits a financial document, also use the `finance-document` skill.

## 1. Locate
- Pick the owning module in `app/Modules/` (see table in architecture.md). Create a new module only
  for a genuinely new area: `app/Modules/<Name>/{Controllers,Models,Views}`, namespace `Modules\<Name>\...`
  (PSR-4 `Modules` → `app/Modules` is already configured).
- Find the closest existing feature and mirror it. Good references:
  - simple master CRUD: `Management/Controllers/Uom_controller.php` + `Webservices/Management::get_uoms`
  - CRUD with file upload: `Company_controller::saveCompanyDocuments`
  - list + filters + export: `Finance/Expense_controller` + `Webservices/Finance::get_expenses`
  - line-item document: `Finance_controller::saveInvoice`

## 2. Data
- Confirm the table/columns with the `db-schema` skill. If new tables/columns are needed, write the
  SQL for the user (don't run DDL) and add a table constant to `app/Config/Constants.php` in the right DB section.
- There is one database (`lupine`) and one connection: `\Config\Database::connect()`. Use the model property that matches the area (`user_db`=core tables, `finance_db`, `inventory_db`, `db`=leads) — they are all the same connection.

## 3. Build (in this order)
1. **Model** methods: `fetchXList(...,$count)` / `fetchXData($id, $comp_id)` / `saveX($data, $id=0)` / `deleteX($id, $comp_id)`.
   Every query has `CompID = $comp_id`. Use Query Builder bindings, never concatenate request values.
2. **Controller** action(s): session-based `$comp_id`, no subscription gate in this edition, ownership
   check on edit/delete, validation, flash message, redirect. Admin-only? inline `Privilege` check.
3. **Routes** in the module's block of `app/Config/Routes.php`, with `['filter' => 'auth_filter']`
   as the 3rd argument (or `api_auth_filter` for `api/*`). New state-changing routes: POST only.
4. **View(s)** under the module, rendered with `default_view('\Modules\X\Views\y', $data)`.
   `esc()` user data, `set_value()` + `validation_show_error()` for forms.
5. **List** = `<table class="commonDataTable" data-url="...">` + Webservices `get_*` method returning
   `recordsTotal/recordsFiltered/data`; whitelist sort columns.
6. **JS** in `assets/js/<area>.js`, passed via `'add_bel_global_js'`.
7. **Menu link**: sidebar lives in `app/Modules/Layouts/Views/default_layout.php`; add an entry next to siblings
   (respect any `Privilege == 'Admin'` wrapping there).

## 4. Verify
```bash
php -l <each changed php file>
php spark routes | grep <slug>
```
Then ask the user to click through at `http://localhost/pos/<slug>` (requires login with an org name,
email and password) — or, if they want, run it yourself with the `run` skill. Check: second
company can't see/edit the rows (try another company's ID in the URL), (no subscription checks here)
from writing, validation errors re-render with values kept.

## 5. Report
List files changed, the SQL the user must run (if any), and anything from `.claude/docs/known-issues.md`
you noticed nearby but did not touch.
