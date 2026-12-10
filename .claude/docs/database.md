# Database

> **India single-company edition:** database `pos_single` (own copy of the schema + masters; see `india-edition.md`). Subscription/plan/transaction/referral tables do not exist here, and the master tables hold India-only data. Anything below about plans, `registered_user_subscriptions`, `transactions` or the SaaS `lupine` DB applies to the SaaS app only.

MySQL 8.4 (local WAMP: `root`, no password). Existing schema was applied from the install files, not migrations; the live schema is the source of truth (use the `db-schema` skill). **New** schema changes are CI4 migrations (see "Schema changes").

## Connections → databases

**One database, `lupine`**, holds all 115 tables (merged from the former `core`, `finance`, `inventory`
and `lead_management` with `database/merge_into_lupine.sh`). `Config\Database` has a single group,
`default`, plus `tests`; the old `user_db`/`finance`/`inventory` groups no longer exist.

Models still declare `$this->user_db`, `$this->finance_db`, `$this->inventory_db` (and `$this->db`), but all are
`\Config\Database::connect()` — the **same shared connection**. **Never call `connect('user_db'|'finance'|'inventory')`** —
it throws "invalid DB group". The `$this->db_name.'.'.TABLE` join prefixes in older code still work (they resolve
to `lupine`); in new code you may just join `TABLE` directly. Pick the property that matches the area (a naming
convention only).

Credentials are hard-coded in `app/Config/Database.php` for local dev (overridable via `.env` `database.default.*`).

## Which table lives where

Table names are referenced only through constants in `app/Config/Constants.php`
(`INVOICE` → `'invoice'`). Use the constant, and the "database" labels below are the *former* DBs, kept to show which area a table belongs to:

- **core** (50 tables): `registered_users`, `company_master`, `company_address`, `company_banking_details`,
  `company_documents`, `clients`, `client_users`, `client_documents`, `vendors`, `vendor_*`, `projects`,
  `subscription_plans`, `registered_user_subscriptions`, `registered_user_subscription_logs`,
  `privileges_master`, `roles_master`, `firm_type_master`, `countries_master`, `states_master`,
  `cities_master`, `banks_master`, `bank_details` (IFSC/MICR), `service_master`, `business_industry_master`,
  `tax_identification_type_master`, `reminder`, …
- **finance** (43): `invoice*`, `receipts`, `payment_mode_master`, `credit_note*`, `debit_note*`,
  `expenses`, `expense_taxes`, `expense_heads_master`, `purchase_order*`, `delivery_challan*`,
  `lead_quotation*`, `assets`, `asset_*`, `company_service_tax_master`, `client_service_tax_type_mapper`,
  `vendor_service_tax_type_mapper`, `service_tax_types_master`, `tax_types_master`, `invoice_settings`,
  `transactions`, `registered_user_bank_account_details`
- **inventory** (8): `items`, `item_taxes`, `item_category_master`, `uom_master`, `stock_inward_logs`,
  `stock_inward_taxes`, `inward_outward_reports`, `returned_expiring_stocks`
- **lead_management** (14): `leads`, `lead_logs`, `lead_assigned_logs`, `call_logs`, `meeting_logs`,
  `lead_form*`, `*_status_master`, `source_master`, `registered_user_notifications`

Gotcha: `DEBIT_NOTES`, `DEBIT_NOTE_DETAILS`, `DEBIT_NOTE_DETAILS_TAX_DATA` constants have a
**leading space** (`' debit_notes'`). MySQL tolerates it (even in `finance. debit_notes`), but
`trim()` it if you use the constant outside SQL (array keys, comparisons, file names).

## Conventions
- Columns are **PascalCase** (`InvoiceID`, `ClientInvoiceDate`, `TotalPayableAmount`). PKs are `<Entity>ID`
  (exception: `registered_users.ID`, `invoice_details_tax_data.invoiceDetailsTaxDataID`).
- Tenant column: `CompID` (present on ~35 tables). Child tables (`invoice_details`, `receipts`…) have no
  `CompID` — scope them by joining the parent and filtering the parent's `CompID`.
- Audit columns vary by table: `CreatedBy/CreatedDate`, `AddedBy/AddedDate`, `UpdatedBy/UpdatedDate`,
  `InsertedBy/InsertedDate`. Check the table before writing.
- Money: `DECIMAL(10,2)`. Quantities: `DECIMAL(10,2)`. Dates: `date` for business dates,
  `datetime` for audit stamps.
- Soft delete (`IsDeleted`/`Deleted`) exists only on: `invoice` (**in use**: every invoice query must filter `IsDeleted != 1`; `checkInvoiceNo` deliberately doesn't, so numbers stay reserved), `items`,
  `leads|call_logs|meeting_logs`, `client_users|vendor_users|brands`
  (`registered_users` uses `Deleted`). Everything else is hard-deleted.
- Engine InnoDB with ~240 foreign keys, many `ON DELETE CASCADE`
  (e.g. deleting an `invoice` cascades to details, tax rows, deductibles, charges, **receipts and credit notes**).
- Masters with optional tenant: `roles_master`, `uom_master`, `expense_heads_master`, etc. hold global
  rows (`CompID IS NULL`) plus per-company rows: `where('(CompID is null or CompID = '.$comp_id.')')`.

## Query patterns used in models

```php
// list endpoint: same method returns rows or a count
public function fetchXList($comp_id, $subscription_end_date, $limit = 10, $offset = 0, $filter = [], $count = false, $sort_by = '', $sort_order = '')
{
    $builder = $this->finance_db->table(X.' X');
    if ($count == false) { $builder->groupBy('X.XID')->limit($limit, $offset); }
    if (!empty($filter['ClientID'])) { $builder->where('X.ClientID', $filter['ClientID']); }
    if (!empty($filter['search_txt'])) {
        $builder->groupStart()->like('X.Name', $filter['search_txt'])->orLike('X.No', $filter['search_txt'])->groupEnd();
    }
    if (!empty($sort_by) && !empty($sort_order)) { $builder->orderBy($sort_by, $sort_order); }

    $select = ($count == false) ? 'X.XID, X.No, C.ClientName' : 'count(DISTINCT X.XID) as total_rows';
    $query = $builder->select($select)
        ->join($this->db_name.'.'.CLIENTS.' C', 'C.ClientID = X.ClientID', 'left')
        ->getWhere(['X.CompID' => $comp_id, 'X.AddedDate <=' => $subscription_end_date])
        ->getResultArray();

    return ($count == false) ? $query : $query[0]['total_rows'];
}

// save: insert when id is 0, else update; returns insert id on insert
public function saveX($data, $x_id = 0) {
    if (empty($x_id)) { $this->finance_db->table(X)->insert($data); return $this->finance_db->insertID(); }
    $this->finance_db->table(X)->update($data, ['XID' => $x_id]);
}
```

Prefer `groupStart()/like()` over the older `where('(a like "%'.$txt.'%" ...)')` string style.

## Transactions
Document saves (`saveInvoice`, POS, credit note, debit note) use one explicit pattern: `$finance_db = \Config\Database::connect()`
(shared instance, same as the models'), `transBegin()`, `try { ...all finance writes...; transCommit(); } catch (\Throwable $e) { transRollback(); log; flash; redirect }`.
Inventory writes (historically a separate connection; now the same one, but still deliberately kept outside the transaction) are collected during the loop and run **after** the commit
(`Stock_model::applyOutwardMovements`, `Credit_note_model::updateInventory`); if they fail the document stays, the error is logged and the user is told.
Since everything is now one connection, stock writes *could* move inside the transaction for real atomicity; not done.

## Multi-app removal
The old `apps` table, all `AppID`/`App` columns and `.env` `app`/`app_id` are gone. Subscription data of the former app 6 was kept; `registered_user_subscriptions` has one row per user (unique on RegisteredUserID). Sessions created before this change lack `SubscriptionEndDate` — users must log in again.

## Schema changes
**One place for each thing; never a loose `.sql` file.**
1. Write a CI4 migration in `app/Database/Migrations/` named `YYYY-MM-DD-HHMMSS_Description.php` (namespace `App\Database\Migrations`, extends `CodeIgniter\Database\Migration`, with `up()` and `down()`). Table changes, new columns, indexes and the seed/master rows they need all go in it.
2. Fold the same change into BOTH `database/pos_single_fresh_install.sql` and `database/pos_single_demo.sql` so a new install has it. These are the only SQL files in the project. Keep them re-importable (`DROP TABLE IF EXISTS` before new `CREATE TABLE`).
3. Do not run the migration on the local DB unless the user says so (rule 9). Test it on a throwaway copy, then drop the copy.
4. Add a constant in `Constants.php` for any new table.
5. Note the change in `india-edition.md` if it changes behaviour.

The fixed-asset schema (asset_events, asset_verifications, asset_settings, new `assets`/`asset_type` columns, Schedule II ship/aircraft/hospital types) was applied before this rule and lives as marked blocks at the end of the two install files (search `Fixed-asset engine upgrade`).
