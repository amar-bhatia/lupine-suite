# Known issues (verified 2026-12-09; Phase 1 fixes applied 2026-12-09)

Each item was confirmed by reading the code / live schema. Line numbers drift, so re-check before
fixing. **Don't fix these opportunistically inside unrelated tasks**: mention them and ask, since several
change behaviour that users or data depend on. Remove an entry once it's fixed.

## Security — tenant isolation & auth

| # | Issue | Where | Impact |
|---|---|---|---|
| S5 | CSRF filter disabled globally; deletes are GET links | `Config/Filters.php` `$globals` | CSRF on all writes **Owner decision (2026-12-09): CSRF stays disabled, do not enable it.** |
| S6 | Passwords stored as unsalted `md5()` | `Layouts/Controllers/Pilot.php` login/register; `Registered_users` | Weak hashing. Migration needs `password_hash` + rehash-on-login |
| S11 | `save*($data,$id)` update paths (`saveCreditNote`, `saveDebitNote`, `saveExpense`, `saveAsset`, `savePurchaseOrder`, `saveDeliveryChallan`, `saveClient`, `saveVendor`, …) update by primary key only; safe only because every caller does a `$comp_id`-scoped fetch first (`markCreditNotePaid` didn't — fixed) | models | Keep the ownership fetch before every save; consider adding `CompID` to the WHERE |
| S12 | `api_auth_filter` accepts a valid API-key header but never populates the session, so controllers that read `session('user_data')` get null `CompID` for key-only callers; also many 401/403 JSON bodies still say `'status' => true` (`Webservices/Finance::get_expenses`, `Item`/`Vendors` "Invalid User", …) | `Filters/Api_auth_filter.php`, `Webservices/*` | API-key access is effectively broken outside `Stock`; clients can't rely on `status` |
| S10 | reCAPTCHA secret key committed | `app/Config/Constants.php` ~L89 | Rotate & move to `.env` |

## Accounting correctness

| # | Issue | Where | Impact |
|---|---|---|---|
| F11 | After a post-commit stock failure (stock writes run after the commit) the document exists without its stock movement; the user is told via flash and the error is logged (`log_message('error', ...)`). Same for restoring stock on invoice delete | `Stock_model::applyOutwardMovements`, `restoreStockForDeletedInvoice` | Manual stock correction needed; stock writes can now go inside the transaction (single DB/connection) |
| F5 | Auto document numbers are `Ymd-` + `mt_rand(111,999)` (invoice, CN, DN, transactions) and receipts `mt_rand(16 digits)`; no uniqueness retry | `saveInvoice` ~L101, `Pos_controller`, notes | Collisions (~1/889 per day per pair); not GST-compliant sequential numbering |
| F6 | Items referenced by **name** across documents and stock (`Particular` = `items.Item`) | everywhere | Renaming an item breaks stock links & credit-note lookups |
| F8 | Concurrent sales can oversell: `checkQty` validates, then `Qty = Qty - n` runs later without locking | `checkQty` + `reduceItemQty` | Negative stock under concurrency |
| F9 | B2B/B2C classification depends on `InvoiceNo LIKE 'POS%'`; a user-typed invoice number starting with "POS" becomes B2C | `Finance_reports_model` | Wrong GSTR-1 section |

## Code bugs

| # | Issue | Where |
|---|---|---|
| B2 | `Finance_model::reduceItemQty($item,$qty,$comp_id)` vs `Item_model::reduceItemQty($comp_id,$item,$qty)` — same name, different arg order | Finance & Inventory models |
| B7 | Dead/broken CI3-style code: `Webservices/Stock::save_returned_expiring_item_post` uses `$this->input->post`, `set_rules`; `Credit_note_model::fetchItemIDViaItemName` queries `finance_db` for the inventory `items` table; `Webservices/Finance::mail_invoice` validates `InvoiceNo` but loads data by the separate `InvoiceID` POST field (data calls are comp-scoped so it just renders empty) | listed files | Fatal/empty output when used |
| B6 | Dynamic properties on controllers/models (no declared props) — deprecated in PHP 8.2+, will be fatal in PHP 9 | all modules |

## Fixed in Phase 2 (2026-12-09, uncommitted)
F1 (soft delete, blocked when receipts/credit notes exist, stock restored; every invoice query now excludes `IsDeleted`), F2 (credit note payable = round(qty x post-discount price x (1+tax%), 2)), F3 (FIFO across batches; perished cron targets its batch), F4 (finance writes in a transaction, stock after commit), S9 (views `esc()`, DataTables/JS escaping, `safe_html()` for CKEditor text). Also fixed: debit notes re-inserted earlier lines' tax rows on every line, and never reduced `stock_inward_logs`.
Not done: S5 (CSRF) — owner decided to leave it disabled.

## Fixed in Phase 1 (2026-12-09, uncommitted)
S1, S2, S3, S4, S7, S8, B1, B3, B4, B5, F7 — plus tenant scoping of ~25 by-ID model methods, `CompID` on the six GSTR-3B expense/debit-note queries, `fetchInwardedStockData` (had no WHERE at all), search fatals in `Roles/Uom/Industries/Item` models. See git diff.

## Uncommitted work before Phase 1
- `Finance_controller::saveInvoice` — guards `array_sum` when a line has no taxes.
- `Registered_user_controller` — new users' trial `SubscriptionEndDate` now uses `$subscription_end_date` instead of "now".

## Uploads
The remote media server has been removed. Old records created before the move still hold `assets/buckets/...` paths in the DB
(about 44 rows: clients.LogoPath, company_master.SignatureImgPath, company_banking_details.QRCode, expenses.AttachedDocumentPath, client/vendor
document tables, apps.IconPath…). Those files don't exist locally, so they show as broken images / dead links until re-uploaded or cleared.
New uploads go to `assets/uploads/`.
