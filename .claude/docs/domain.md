# Business domain

> **India single-company edition:** one company, India only, no subscriptions/payments/referrals. The GST rules below are implemented server-side (see `india-edition.md`). Sections about signup, trial plans, Razorpay and the *Subscription transaction* row describe the SaaS app only.

## What the product is
**Lupine Suite** is an online billing + inventory + GST compliance tool
for Indian SMBs (shops, traders, service firms). A *company* (tenant, `CompID`) signs up, gets a
trial plan, adds users, clients, vendors and items, then:

- bills customers (tax invoices or quick **POS** bills) and records payments against them,
- handles returns/adjustments (**credit notes** to customers, **debit notes** to vendors),
- records purchases & overheads (**expenses**, **stock inward**, **assets**),
- issues **purchase orders**, **delivery challans**, and CRM **quotations**,
- tracks stock by batch with expiry/perishable alerts,
- exports **GSTR-1** and **GSTR-3B** Excel files for tax filing,
- (SaaS app only) pays the vendor for its own subscription via Razorpay.

Tax regime is India **GST** (CGST+SGST intra-state, IGST inter-state), with **VAT** also
supported as a "service tax type" for non-Indian registrations. Currency is effectively INR.

## Glossary

| Term in code | Meaning |
|---|---|
| `CompID` | Tenant (the user's company) |
| `Particular` | A line item on a document. **Stored as the item's name (text), not an ID.** |
| `ParticularType` / `ItemType` | `Good` (stock-tracked) or `Service` (no stock) |
| `HSN` | HSN (goods) / SAC (services) code — required on every line, drives GSTR-1 grouping |
| `ServiceTaxType` | `GST` or `VAT` (`finance.service_tax_types_master`) |
| `ServiceTaxIdentificationNumber` | GSTIN / VAT number |
| `TaxIdentificationNumber` | PAN-like identifier (`tax_identification_type_master`) |
| `company_service_tax_master` | The company's own registrations; one company can have **multiple GSTINs**, each with a billing state & registered address. The invoice's `CompanyAddress` dropdown picks one. |
| `Deductible` | Percentage deductions on an invoice (e.g. TDS) |
| `AdditionalCharge` | Flat add-ons on an invoice (freight, packing) |
| RCM | Reverse Charge Mechanism — expense taxes with `TaxType = 'RCM'` (vs `'Buying'` = normal ITC) |
| ITC | Input Tax Credit — tax paid on expenses/purchases, offset in GSTR-3B |
| B2B / B2C | Invoice to a registered business vs. consumer. **Determined by invoice number prefix: `POS%` = B2C, anything else = B2B.** |
| Place of supply | Client billing state (`ClientBillingStateID`); for POS, the company's GSTIN state |

## Document types and their side-effects

| Document | Tables (DB) | Created in | Stock effect | Number format |
|---|---|---|---|---|
| **Invoice** | `invoice`, `invoice_details`, `invoice_details_tax_data`, `invoice_deductibles`, `invoice_additional_charges` (finance) | `Finance_controller::saveInvoice` | Good lines: **decrease** | user-entered (unique per CompID via `duplicateInvoice`) or `Ymd-RRR` |
| **POS bill** | same as invoice + one `receipts` row | `Pos_controller::pos` | Good lines: **decrease** | `POS-Ymd-RRR` (prefix is load-bearing for GSTR B2C) |
| **Receipt** (payment) | `receipts` | `Finance_controller::createReceipt` | none | random 16 digits |
| **Credit note** (sales return; line = `round(qty × post-discount price × (1+tax%), 2)`, no second discount) | `credit_notes`, `credit_note_details`, `credit_note_details_tax_data` | `Credit_note_controller::saveCreditNote` | Good lines: **increase** (`Credit_note_model::updateInventory`, creates item if missing, adds inward log) | `CN-Ymd-RRR` or user-entered |
| **Debit note** (purchase return to vendor) | `debit_notes`, `debit_note_details`, `debit_note_details_tax_data` | `Debit_note_controller::saveDebitNote` | Good lines: **decrease** (`Item_model::reduceItemQty`) | `DN-Ymd-RRR` or user-entered |
| **Stock inward** (purchase) | `inventory.stock_inward_logs`, `stock_inward_taxes`, `inward_outward_reports`; optionally a `finance.expenses` row under head "Stock Purchase" | `Stock_controller::saveStock` | **increase**; requires unique `BatchNo`; optional `ExpiryDate`/`ExpiryReminderDate` | — |
| **Expense** | `expenses`, `expense_taxes` | `Expense_controller::saveExpense` | none | vendor's invoice no (optional) |
| **Purchase order** | `purchase_order`, `purchase_order_details`, `purchase_order_settings` | `Purchase_order_controller` | none | user-entered / generated |
| **Delivery challan** | `delivery_challan*` | `Delivery_challan_controller` | **none** | generated |
| **Quotation** | `finance.lead_quotation*` (lead itself is in `lead_management.leads`) | `Quotation_controller` (per lead) | none | generated |
| **Asset** | `assets`, `asset_taxes` + masters for class/type/depreciation act/method/rates | `Assets_controller` | none | `AssetCode` |
| **Subscription transaction** | `finance.transactions`, `registered_user_subscriptions`, `core.registered_user_subscription_logs` | `Finance_controller::userAppSubscriptionResponse` | none | `Ymd-RRR` |

**Documents snapshot their parties.** An invoice copies company name, address, GSTIN, client
contact, billing address, etc. at creation time. Display/PDF code must read the snapshot columns
from `invoice`, not the live client/company record (live joins are used only for names/labels).

## Invoice money math (the reference implementation)

From `Finance_controller::saveInvoice` — any new invoice-like document should follow this, and
any change here must be mirrored in `assets/js/finance.js` (live totals) and the PDF/detail views.

```
for each line i:
    base_i      = (Quantity && UOM) ? Quantity × PricePerUnit : PricePerUnit   # service lines may have no qty
    base_i     -= base_i × Discount% / 100                                      # discount is a percentage
    taxpct_i    = Σ TaxPercentage[ParticularTaxKey_i][*]                         # e.g. CGST 9 + SGST 9 = 18
    line_total  = round(base_i + base_i × taxpct_i / 100, 2)                    # stored in invoice_details.TotalAmount
pretax_sum    = Σ base_i
payable       = Σ line_total
payable       = round(payable − pretax_sum × Σ DeductiblePercentage / 100, 2)    # deductibles on pre-tax value
payable      += Σ AdditionalCharge                                              # flat amounts, untaxed
invoice.TotalPayableAmount = payable   (written by a second UPDATE after lines are inserted)
```

Taxes per line are posted as parallel arrays keyed by a per-row `ParticularTaxKey`:
`Tax[key][] = 'CGST'`, `TaxPercentage[key][] = 9`. Tax **names are free text** but GSTR-3B
aggregates by exact names `IGST`, `CGST`, `SGST` — keep those spellings.

**Outstanding** = `TotalPayableAmount − SUM(receipts.PaidAmount)`. A receipt may not exceed the
outstanding amount nor predate the invoice date (validated in `createReceipt`).

Invoice list filters (`amountFilter`): `received` (has any payment), `receivables` (unpaid/partial
and not yet due), `overdue` (past due and unpaid/partial).

## Stock model

Three representations must stay consistent:

1. `inventory.items.Qty` — current on-hand per (CompID, Item name).
2. `inventory.stock_inward_logs` — one row per inward batch; `RemainingQty` is consumed FIFO
   (`Stock_model::updateStockInwardLogQty` consumes oldest `StockInwardHistoryID` first **across batches** and never goes below 0; the perished cron uses `updateStockInwardLogQtyViaBatch`). Drives expiry/perish alerts.
3. `inventory.inward_outward_reports` — one row per (CompID, Item, ReportDate) with Opening /
   Inward / Outward / Closing qty for the stock report.

Selling a Good: validate with `checkQty[<item name>]`, write the document in a finance transaction, then after commit call
`Stock_model::applyOutwardMovements($comp_id, $movements)` (= `Finance_model::reduceItemQty` → `saveOutwardReports` → `updateStockInwardLogQty`).
Deleting an invoice is a **soft delete** (`IsDeleted=1`), refused when receipts or credit notes exist; its Good lines are put back via `Stock_model::restoreStockForDeletedInvoice`.

Watch out: `Finance_model::reduceItemQty($item, $qty, $comp_id)` and
`Item_model::reduceItemQty($comp_id, $item, $qty)` have **different argument orders**.

## GST reports (`Finance_reports_controller`, `Finance_reports_model`)

- **GSTR-1** (outward supplies): invoice lines grouped by HSN, B2B/B2C, date, client GSTIN, place
  of supply; taxable value = Σ PricePerUnit × Qty. Exported as two sheets (B2B, B2C).
- **GSTR-3B** (summary): outward sales (local vs. inter-state), ITC from expenses
  (local / international goods & services) minus debit notes, RCM liability minus RCM debit notes,
  inter-state supplies to unregistered/registered persons by state. Filtered by `CompanyGST`
  and date range.
- **Financial report**: sales vs. expenses vs. credit/debit notes; dashboards show MoM sales growth and category-wise sales.

When changing invoice/expense/note storage, re-check these queries — they compute tax amounts
in SQL from `TotalTaxPercentage` and tax names.

## Fixed assets
Asset register with class/type, vendor invoice, location, and depreciation under an *act*
(`asset_depreciation_acts_master`, by country — e.g. Companies Act vs Income Tax Act) and *method*
(SLM/WDV via `asset_depreciation_methods_master`, rates in `asset_type_depreciation_method_rates`).
Act id `1` forces method id `2`.

## Indian business rules worth remembering
- GST invoice numbers must be unique and **sequential within a financial year (Apr–Mar)**,
  max 16 chars. Current auto-numbering (`Ymd-<random 3 digits>`) is neither — flag this if asked
  about compliance, don't silently change numbering (existing data depends on the `POS` prefix).
- Intra-state supply → CGST + SGST (half each); inter-state → IGST. The UI picks taxes from the
  item's configured taxes (`inventory.item_taxes`); the server does not derive them from states.
- Credit/debit notes must reference the original invoice (credit notes do via `InvoiceID`).
- Rounding: amounts are stored to 2 decimals (`DECIMAL(10,2)`, max 99,999,999.99).
