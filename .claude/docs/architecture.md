> **India single-company edition:** no tenants beyond company 1, no subscription model; the session carries `SubscriptionEndDate = NO_EXPIRY_DATE`. See `india-edition.md`.

# Architecture

## Request lifecycle

```
index.php (project root — no public/ dir; .htaccess rewrites to it)
  → app/Config/Routes.php           explicit routes, each points at a FQCN:
                                     '\Modules\Finance\Controllers\Finance_controller::saveInvoice'
  → filter (auth_filter | api_auth_filter | none)
  → Module controller               extends \CodeIgniter\Controller directly (NOT BaseController)
      __construct(): reads session 'user_data', news up models, gets validation service
  → Module model(s)                 extend CodeIgniter\Model but use Query Builder on the shared DB connection
  → default_view('\Modules\X\Views\y', $data)   wraps page in Layouts/Views/default_layout.php
```

Controllers do almost everything themselves: validation, building insert arrays, calling several
models, stock side-effects, redirects with flash messages. There is no service layer.

## Modules (`app/Modules/`)

| Module | Purpose | Main controllers |
|---|---|---|
| `Layouts` | Public pages: landing, login, register, forgot password, public lead forms; the shared layout | `Pilot` |
| `Registered_users` | Dashboard, users of a company, referral/bank details, reminders, password reset | `Registered_user_controller` |
| `Company` | Own company profile, GSTIN/VAT registrations (`company_service_tax_master`), addresses, bank details, documents | `Company_controller` |
| `Clients` | Customers + their GSTINs (`client_service_tax_type_mapper`) | `Client_controller` |
| `Vendors` | Suppliers + GSTINs + documents | `Vendor_controller` |
| `Projects` | Optional project tag on invoices | `Project_controller` |
| `Inventory` | Items, categories, UOM, stock inward (batches, expiry, perishables), stock reports | `Item_controller`, `Stock_controller` |
| `Finance` | Invoices, receipts, POS, credit notes, debit notes, expenses, POs, delivery challans, assets, GST reports, subscription purchase | `Finance_controller`, `Pos_controller`, `Credit_note_controller`, `Debit_note_controller`, `Expense_controller`, `Purchase_order_controller`, `Delivery_challan_controller`, `Assets_controller`, `Finance_reports_controller` |
| `Leads` | Mini-CRM: leads, calls, meetings, lead forms, quotations (PDF) | `Lead_controller`, `Quotation_controller` |
| `Management` | Master data per company: roles, industries, services, UOMs; region lookups | `Roles_controller`, `Industries_controller`, `Services_controller`, `Uom_controller` |
| `Webservices` | JSON endpoints used by the page JS (DataTables lists, dropdown lookups, modal saves, mailing) | one controller per area |
| `Cron` | CLI jobs: stock-expiry reminder mails, removing perished stock | `Cron_controller` |

`app/Controllers/` only has the unused CI starter `Home`/`BaseController`. `app/Models/` is empty.

## Session = identity

Login (`Pilot::login`) asks for **Organization name + email + password**, resolves the company,
then `User_model::fetchUserData()` stores this array in session key `user_data`:

```php
$this->userdata = [
  'ID'        => 12,              // registered_users.ID  (the user)
  'CompID'    => 4,               // company_master.CompID (the TENANT — scope everything by this)
  'Name', 'EmailID', 'Mobile', 'ReferralCode', 'InsertedBy', 'InsertedDate', 'Status',
  'Privilege' => 'Admin',         // 'Admin' | 'User'  (privileges_master)
  'SubscriptionEndDate' => '2027-01-01 00:00:00',   // from registered_user_subscriptions (latest row)
  'PlanName' => 'Trial',          // subscription_plans.PlanName
];
```

Common reads:
```php
$comp_id = $this->userdata['CompID'];
$subscription_end_date = $this->userdata['SubscriptionEndDate'];
$is_admin = $this->userdata['Privilege'] == 'Admin';
```

Passwords are stored as unsalted `md5()` (see known-issues). The `api_auth_filter` also accepts an
`Authorization: <APIKey>` header (`registered_users.APIKey`) but **does not populate the session**,
so Webservices controllers that read `$this->user_data['CompID']` only work for logged-in browser sessions.

## Authorization

- `auth_filter`: redirects to `login` if no `user_data['ID']`. That's all — no role check.
- Role checks are inline: `if($this->userdata['Privilege'] != 'Admin'){ echo "Sorry..."; exit; }`.
- `roles_master` / `registered_user_role_mapper` exist (job roles), but are not a permission system.

## Subscription model

Each user has exactly one row in `registered_user_subscriptions` (SubscriptionPlanID,
SubscriptionStartDate, SubscriptionEndDate). Expired users:
- are blocked from create/edit/delete/export actions by an inline `subscription_time_left()` check
  that redirects to `plan-renewal`;
- can still read lists, but lists are capped to rows created before `SubscriptionEndDate`
  (`'I.CreatedDate <=' => $subscription_end_date`), and Webservices list endpoints drop filters
  and return 10 rows.
- `default_view()` injects `subscription_plans` into the layout when ≤15 days remain (Admins only), for the renewal banner.

Purchase flow: `view-pricing-plans` → `user-subscription/{userId}?plan=` (Admin only; renders
Razorpay checkout from `Payment_gateways::razorPay`) → Razorpay callback
`user-subscription-response/{userId}?order_id=&plan=` → verifies order with Razorpay API, writes
`transactions`, extends `registered_user_subscriptions`, logs to
`registered_user_subscription_logs`, mails `acknowledgement_receipt`, updates session.
Referrers earn `ReferrerCommissionPercentage`.

## Database (single DB `lupine`)

One MySQL database, one `default` connection group. Former split (still the logical areas of the schema):
`core` (users, companies, clients, vendors, masters), `finance` (invoices, receipts, notes, expenses, POs,
challans, assets, tax masters), `inventory` (items, stock, UOM), `lead_management` (leads, calls, meetings).

Models call `\Config\Database::connect()` in `__construct` and assign it to `$this->user_db` / `$this->finance_db` /
`$this->inventory_db` as needed — all the same shared instance. Older joins still use
`$this->db_name.'.'.CLIENTS` (resolves to `lupine`). See `database.md`.

## Views & layout

- `default_view($view, $data)` (helper) merges global data (user_data, plan, subscription time,
  apps list) and renders `Modules\Layouts\Views\default_layout` which `echo view($view)`s the page.
  Page views receive the merged `$data` array keys as variables.
- Per-page JS: pass `'add_bel_global_js' => base_url('assets/js/finance.js')` (string or array);
  the layout appends `<script>` tags at the bottom.
- Flash messages: `$this->session->setFlashdata('flashmsg', ['status' => true|false, 'msg' => '...'])`;
  the layout renders them.
- Form repopulation uses `set_value('Field')` and errors use `validation_show_error('Field')`.
  Edit pages pre-fill by writing DB values into `$_POST` before rendering (see `invoiceSettings()`).
- Public pages (login, register) call `view()` directly, not `default_view()`.
- PDFs: build HTML with `view('...download_...')`, feed to `TCPDF::writeHTML`, `Output(name, 'D')`.
- Emails: `view('...mail template...')` as content, sent via `App\Libraries\Php_mail::php_send_mail([...recipents, subject, content])`.

## External services

| Service | Where | Config |
|---|---|---|
| File uploads (local `assets/uploads/`) | `upload_file($bucket, $_FILES['x'])`, `file_url($path)` in helper | none |
| Razorpay | `app/Libraries/Payment_gateways.php` | `.env` `razorpay_key_id/secret` |
| SMTP | `app/Libraries/Php_mail.php` | inside the library |
| Google reCAPTCHA | `google_recaptcha()` helper | `Constants.php` |

## Cron (CLI routes)
- `php index.php cron/stock-expiry-mail` — mails companies about batches nearing `ExpiryDate`, advances next reminder date.
- `php index.php cron/remove-perished-stock` — deducts perished batch qty and mails the company.
