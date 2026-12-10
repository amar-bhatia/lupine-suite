---
name: finance-document
description: Create or modify a financial document flow in Lupine POS (invoice, POS bill, receipt, credit note, debit note, expense, stock inward, purchase order, delivery challan, quotation, asset) — line items, discounts, per-line taxes, deductibles, additional charges, totals, stock side-effects, numbering, PDFs/Excel and GSTR impact. Use for any change to how amounts, taxes or stock are calculated or stored.
---

# Financial document work

Read `.claude/docs/domain.md` fully before starting. It has the reference money formula, the
side-effect table per document type, and the stock model.

## Step 1 — Map the blast radius
For the document you're touching, find every place that computes or reads its amounts:
```bash
# server-side save + model
grep -rn "TotalPayableAmount\|PayableAmount\|TotalAmount" app/Modules/Finance --include=*.php -l
# live JS totals (must match server math)
grep -n "function sumParticular\|tax-percentage\|deductible" assets/js/finance.js assets/js/credit_note.js assets/js/debit_note.js
# display + PDF + mail templates
ls app/Modules/Finance/Views | grep -i "<doc>"
# GST reports that aggregate it
grep -n "<TABLE_CONSTANT>" app/Modules/Finance/Models/Finance_reports_model.php app/Modules/Finance/Models/Finance_model.php
```
Write down the list (save action, JS, detail view, download_* PDF view, Excel export, GSTR-1/3B, dashboard
queries like `fetchTotalSales`/`fetchMOMSalesGrowth`). A change is not done until all of them agree.

## Step 2 — Server is the source of truth
- Recompute every amount server-side from posted **quantities, prices, discount %, tax %**; never
  trust a posted total.
- Line formula (invoice reference): discount first, then tax on the discounted amount, round the
  line total to 2 dp. Deductibles apply to the **pre-tax** sum. Additional charges are flat, untaxed.
- Use `round($x, 2)` (not `round($x, PHP_ROUND_HALF_DOWN)`).
- Validate numbers with `decimal`/`greater_than_equal_to[0]` (or the existing regex), and qty for Good
  lines with `checkQty[<item name>]` (sales) / `checkSoldQty` + `checkReturnableQty` (credit notes).
- Tax rows: `Tax[ParticularTaxKey][]` + `TaxPercentage[ParticularTaxKey][]`. Keep names exactly
  `CGST`/`SGST`/`IGST` — GSTR-3B matches on them. Guard `array_sum` against empty tax arrays.
- Snapshot party data (company/client name, address, GSTIN, state) onto the header row.

## Step 3 — Stock side-effects (Good lines only)
| Direction | Calls |
|---|---|
| decrease (invoice, POS, debit note) | `reduceItemQty` (mind the arg order — Finance vs Item model differ) → `Stock_model::saveOutwardReports` → `Stock_model::updateStockInwardLogQty` |
| increase (credit note, stock inward) | follow `Credit_note_model::updateInventory` / `Stock_controller::saveStock` (items.Qty, inward log, inward/outward report) |
Items are matched by **name** + `CompID`. If a document can be edited or deleted, the reverse
movement must happen too (today, deleting an invoice does not restore stock — known issue F1).

## Step 4 — Persistence
- Header insert → lines → tax rows (`insertBatch`) → deductibles/charges → stock → final header UPDATE
  with the total. For new code on one connection, wrap the `finance_db` writes in
  `transStart()/transComplete()` and check `transStatus()`; stock writes use `inventory_db`
  (same connection since the DB merge, but the existing pattern runs them after the finance transaction commits).
- Number generation: keep existing prefixes (`POS-` drives B2C classification; `CN-`, `DN-`).
  Uniqueness is per `CompID` and enforced by a validation rule — add one for any new user-enterable number.
- Prefer soft delete (`IsDeleted`, `DeletedBy`, `DeletedDate` exist on `invoice`) over hard delete;
  hard deletes cascade to receipts and credit notes.

## Step 5 — Outputs
- Detail page (`manage_*_details.php`), PDF (`download_*_details.php` → TCPDF; TCPDF's HTML support is
  limited: tables + inline styles, no flex/grid), Excel export headers, emails (`mail_invoice`) all read
  the stored values — don't recompute differently in views.
- `numberToWords()` helper renders amount-in-words on documents.

## Step 6 — GST check
If the change affects taxable value, tax amounts, place of supply, B2B/B2C or dates, re-read the
relevant `Finance_reports_model::fetchFullGSTR1*` / `fetchFullGSTR3B*` queries and confirm they still
compute the same figures. State in your report whether GSTR output changes.

## Step 7 — Verify with numbers
Work one example by hand and compare with what the code stores, e.g.:
```
2 × 500.00, 10% discount, CGST 9 + SGST 9, TDS 2%, freight 50
base 1000 → 900 after discount → tax 162 → line 1062.00
payable = 1062 − 900×2% (18) + 50 = 1094.00
```
Then query it read-only:
```bash
/d/apps/wamp64/bin/mysql/mysql8.4.7/bin/mysql.exe -uroot -e "SELECT InvoiceNo,TotalPayableAmount FROM lupine.invoice ORDER BY InvoiceID DESC LIMIT 1"
```
Run `php -l` on changed files. Finish with the `finance-review` checklist.
