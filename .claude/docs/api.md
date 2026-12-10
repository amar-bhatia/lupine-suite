# Webservices (`api/*`)

`app/Modules/Webservices/Controllers/*` extend `CodeIgniter\RESTful\ResourceController` and are
routed generically: `api/<area>/(:any)` → `Controller::$1`, so **every public method is an endpoint**
(e.g. `api/finance/get_invoices`). Name helper methods `private`/`protected` or they become callable.

Almost all of them serve the app's own pages (DataTables lists, dropdowns, modal saves, emailing).

## Auth
| Route prefix | Filter | Identity source |
|---|---|---|
| `api/basic/*` | none | public lookups (states, cities) |
| everything else (incl. `api/finance/*`, `api/finance_reports/*`, `api/item/*`) | `api_auth_filter` | session; or `Authorization: <APIKey>` header |

`api_auth_filter` accepts a valid `registered_users.APIKey` (active user, unexpired subscription)
but does not put the user anywhere. Only `Stock` resolves it, in `initController()`:
```php
if (empty($this->user_data)) {
    $this->user_data = (new \Modules\Layouts\Models\User_model())->fetchUserDataViaApiKey($this->request->getHeaderLine('Authorization'));
}
```
That payload has only `ID`, `CompID`, `Privilege` (no `apps`), so code relying on
`$this->user_data['SubscriptionEndDate']` from the session or `subscription_time_left()` (reads session) won't work for API-key callers.
If you add API-key support elsewhere, copy this and avoid session-only helpers.

External integration endpoints (API key): `api/stock/check_stock_qty`, `api/stock/outward`
(look up items by `InternalReference`).

## Response formats

Action / lookup endpoints:
```php
return $this->respond(['status' => true,  'msg' => 'Widget saved!', 'data' => ['WidgetID' => $id]], 200);
return $this->respond(['status' => false, 'msg' => 'Kindly fix the following validation errors.', 'data' => [], 'err' => $this->form_validation->getErrors()], 501);
return $this->respond(['status' => false, 'msg' => 'Kindly Re-new your subscription ...', 'data' => []], 403);
```
(Existing code uses 501 for validation errors; keep it for consistency with the JS that checks it,
or use 422 in new endpoints whose JS you write yourself.)

DataTables list endpoints (legacy server-side protocol — no `draw` param):
```php
return $this->respond([
    'recordsTotal'    => $total,
    'recordsFiltered' => $total,
    'data'            => $rows,          // keys must match <th id="..."> in the view
    // optional extra aggregates, e.g. 'total_sales' => ...
], 200);
```

## List endpoint template
```php
public function get_widgets(){
    $offset = $this->request->getGet('iDisplayStart');
    $comp_id = $this->user_data['CompID'];
    $subscription_end_date = $this->user_data['SubscriptionEndDate'];

    $t = subscription_time_left();
    if($t['years'] >= 0 && $t['months'] >= 0 && $t['days'] >= 0 && $t['hours'] >= 0 && $t['minutes'] >= 0 && $t['seconds'] > 0){
        $limit = $this->request->getGet('iDisplayLength');
        $filter = [
            'search_txt' => $this->request->getGet('sSearch'),
            'ClientID'   => $this->request->getGet('ClientID'),
        ];
    }else{              // expired: no filters, first 10 rows only
        $limit = 10;
        $filter = [];
    }

    // whitelist sort columns; index 0 is the "Sr." column
    $sort_map = ['1' => 'W.WidgetName', '2' => 'W.Amount'];
    $sort_by = $sort_map[$this->request->getGet('iSortCol_0')] ?? '';
    $sort_order = sort_direction($this->request->getGet('sSortDir_0'));   // helper in common_helper.php: 'ASC'|'DESC'|''

    $total = $this->widget_model->fetchWidgetList($comp_id, $subscription_end_date, 0, 0, $filter, true);
    return $this->respond([
        'recordsTotal' => $total,
        'recordsFiltered' => $total,
        'data' => $this->widget_model->fetchWidgetList($comp_id, $subscription_end_date, $limit, $offset, $filter, false, $sort_by, $sort_order),
    ], 200);
}
```
Always pass `sSortDir_0` through `sort_direction()`; `$sort_by` must come from a whitelist `switch`/map. Models only sort when both are non-empty.

## Endpoint inventory (public methods)
- **Basic**: get_states, get_cities
- **Clients**: get_clients, get_client_data, get_all_clients
- **Company**: get_addresses, get_company_documents
- **Finance**: get_ifsc, get_micr, get_invoices, get_expenses, save_expense_heading, get_reports, get_purchase_orders, update_purchase_order_status, get_sales_data, mail_invoice, get_client_invoices, get_invoice_data, get_credit_notes, get_debit_notes, get_assets, mail_delivery_challan, get_delivery_challans (+ `duplicateExpenseHead`, which is public by accident)
- **Finance_reports**: get_gstr
- **Item**: get_items, save_item, get_item_categories, save_item_category
- **Leads**: get_leads, get_call_logs, delete_call_logs, get_meeting_logs, delete_meeting_logs, assign_lead, get_lead_forms, get_lead_status_overview
- **Management**: save_role, save_industry, get_roles, get_industries, save_service, get_services, get_uoms, save_uom, get_asset_classes, get_asset_types, get_depreciation_act_asset_classes, get_asset_class_type, get_asset_depreciation_rate
- **Projects**: get_projects, add_project_post
- **Registered_users**: get_registered_users, save_reminder, get_reminders, get_all_reminders, update_notification_token, get_referral_details
- **Stock**: get_inward_logs, get_outward_logs, get_inward_outward_reports, get_expiring_items_count, get_expiring_items, get_expiring_items_vendors, save_returned_expiring_item_post, get_returned_expiring_items, get_perishing_items, get_perishing_items_vendors, get_perished_items, check_stock_qty, outward
- **Vendors**: get_vendors, get_vendor_documents, get_vendor_document_data, get_all_vendors, get_vendor_data
