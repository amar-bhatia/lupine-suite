# Coding conventions & templates

Follow existing patterns so new code is familiar to the team; improve safety (bindings, escaping,
tenant checks) without restyling surrounding code.

## Naming
| Thing | Convention | Example |
|---|---|---|
| Module dir | PascalCase / Snake_Case | `Finance`, `Registered_users` |
| Controller class & file | `Thing_controller` | `Credit_note_controller.php` |
| Model class & file | `Thing_model` | `Credit_note_model.php` |
| Controller actions | camelCase, `save*` for create+edit, `manage*` for list, `delete*`, `export*`, `download*` | `saveCreditNote`, `manageCreditNotes` |
| Model methods | `fetch*`, `save*`, `delete*`, `check*` | `fetchInvoiceData($invoice_id, $comp_id)` |
| URL slugs | kebab-case | `create-credit-note`, `manage-credit-note-details/(:num)` |
| API methods (Webservices) | snake_case | `get_invoices`, `mail_invoice` |
| Views | snake_case | `save_invoice.php`, `manage_invoices.php` |
| POST field names | PascalCase = DB column | `ClientInvoiceDate`, `Particular[]`, `Tax[key][]` |
| PHP variables | snake_case | `$invoice_details_data` |

## Route (app/Config/Routes.php — add inside the module's block)
```php
/* <Module> module routes start */
$routes->add('add-widget', '\Modules\Widgets\Controllers\Widget_controller::saveWidget', ['filter' => 'auth_filter']);
$routes->add('edit-widget/(:num)', '\Modules\Widgets\Controllers\Widget_controller::saveWidget/$1', ['filter' => 'auth_filter']);
$routes->get('manage-widgets', '\Modules\Widgets\Controllers\Widget_controller::manageWidgets', ['filter' => 'auth_filter']);
$routes->get('delete-widget/(:num)', '\Modules\Widgets\Controllers\Widget_controller::deleteWidget/$1', ['filter' => 'auth_filter']);
$routes->add('api/widgets/(:any)', '\Modules\Webservices\Controllers\Widgets::$1', ['filter' => 'api_auth_filter']);
```
`add()` matches every verb; options (`filter`) are the **3rd** argument. A `['get','post']` array in 3rd/4th position is a no-op (left only on the public login/register/lead-form routes).
Prefer `$routes->match(['get','post'], ...)` for new form routes. **State-changing actions should be POST**
(old code uses GET links for delete — don't add new ones).

## Controller
```php
<?php

namespace Modules\Widgets\Controllers;

class Widget_controller extends \CodeIgniter\Controller {
	public function __construct(){
		$this->session = \Config\Services::session();
		$this->userdata = $this->session->get('user_data');
		$this->widget_model = new \Modules\Widgets\Models\Widget_model();
		$this->form_validation = \Config\Services::validation();
	}

	public function saveWidget($widget_id = 0){
		$comp_id = $this->userdata['CompID'];

		// 1. subscription gate (every write/export)
		$t = subscription_time_left();
		if($t['years'] <= 0 && $t['months'] <= 0 && $t['days'] <= 0 && $t['hours'] <= 0 && $t['minutes'] <= 0 && $t['seconds'] <= 0){
			$this->session->setFlashdata('flashmsg', ['status' => false, 'msg' => 'Kindly Re-new your subscription to continue.']);
			return $this->response->redirect(base_url('plan-renewal'));
		}

		// 2. ownership check on edit — always pass $comp_id
		$widget_data = [];
		if(!empty($widget_id)){
			$widget_data = $this->widget_model->fetchWidgetData($widget_id, $comp_id);
			if(empty($widget_data)){
				echo "Either the widget does not exist or does not belong to you.";
				exit;
			}
		}

		if($this->request->getMethod() === 'POST'){
			$this->form_validation->setRule('WidgetName', 'Widget Name', 'required|max_length[100]');
			$this->form_validation->setRule('Amount', 'Amount', 'required|decimal|greater_than_equal_to[0]');

			if($this->form_validation->withRequest($this->request)->run()){
				$save_data = [
					'CompID' => $comp_id,                                   // from session, never from POST
					'WidgetName' => $this->request->getPost('WidgetName'),
					'Amount' => round((float)$this->request->getPost('Amount'), 2),
				];
				if(empty($widget_id)){
					$save_data['AddedBy'] = $this->userdata['ID'];
					$save_data['AddedDate'] = date('Y-m-d H:i:s');
				}else{
					$save_data['UpdatedBy'] = $this->userdata['ID'];
					$save_data['UpdatedDate'] = date('Y-m-d H:i:s');
				}
				$this->widget_model->saveWidget($save_data, $widget_id);

				$this->session->setFlashdata('flashmsg', ['status' => true, 'msg' => 'Widget saved successfully!']);
				return $this->response->redirect(base_url('manage-widgets'));
			}
		}

		// 3. pre-fill edit form (existing pattern: push DB values into $_POST for set_value())
		foreach($widget_data as $k => $v){ if(!isset($_POST[$k])) $_POST[$k] = $v; }

		$data = [
			'widget_id' => $widget_id,
			'add_bel_global_js' => base_url('assets/js/widget.js'),
		];
		return default_view('\Modules\Widgets\Views\save_widget', $data);
	}
}
```
Notes:
- Admin-only action: `if($this->userdata['Privilege'] != 'Admin'){ echo "Sorry, But you do not have authorization to access this page"; exit; }`
- Line-item arrays: validate with `'Field.*'` rules or per-index `'Field.'.$i`. Existing code reads
  `$_POST['Field'][$i]` directly; `$this->request->getPost('Field')` returns the same array.
- Custom "always fail with message" trick in old code: `setRule('X', 'X', 'valid_email', ['valid_email' => 'msg'])`.
  For new code write a proper rule in `CustomValidationRules.php` instead.

## Custom validation rule (app/Config/CustomValidationRules.php)
```php
// usage: 'required|duplicateWidget['.$widget_id.']'
public function duplicateWidget($name, $widget_id, $data, ?string &$error = null){
    $row = $this->widget_model->checkWidgetName($name, $this->userdata['CompID'], $widget_id);
    if(!empty($row)){ $error = 'This widget already exists.'; return FALSE; }
    return TRUE;
}
```
Any model a rule uses must be instantiated in the class constructor (see `duplicatePurchaseOrder` bug in known-issues).

## Model
```php
<?php

namespace Modules\Widgets\Models;

use CodeIgniter\Model;

class Widget_model extends Model {
    function __construct(){
        parent::__construct();
        $this->user_db = \Config\Database::connect();   // single DB: every property is the same connection
        $this->db_name = $this->user_db->database;
        $this->finance_db = \Config\Database::connect();
    }

    public function fetchWidgetData($widget_id, $comp_id){
        return $this->finance_db->table(WIDGETS)
                                ->getWhere(['WidgetID' => $widget_id, 'CompID' => $comp_id])
                                ->getRowArray();
    }

    public function saveWidget($data, $widget_id = 0){
        if(empty($widget_id)){
            $this->finance_db->table(WIDGETS)->insert($data);
            return $this->finance_db->insertID();
        }
        $this->finance_db->table(WIDGETS)->update($data, ['WidgetID' => $widget_id, 'CompID' => $data['CompID']]);
    }

    public function deleteWidget($widget_id, $comp_id){
        $this->finance_db->table(WIDGETS)->delete(['WidgetID' => $widget_id, 'CompID' => $comp_id]);
    }
}
```
Return arrays (`getRowArray()` / `getResultArray()`), not objects — views index arrays everywhere.

## View (form page) — `app/Modules/Widgets/Views/save_widget.php`

> **CSS rule:** no `<style>` tags in views (unless the file already has one). Put custom CSS in `assets/css/brain.css`, scoped under a page wrapper class (e.g. `.pricing-page`).
Rendered inside the layout; no `<html>`. Bootstrap 3 / AdminLTE markup.
```php
<section class="content">
  <div class="box box-primary">
    <form method="post" enctype="multipart/form-data">
      <div class="box-body">
        <div class="form-group col-md-4">
          <label>Widget Name <span class="text-danger">*</span></label>
          <input type="text" name="WidgetName" class="form-control" value="<?php echo esc(set_value('WidgetName')); ?>">
          <span class="text-danger"><?php echo validation_show_error('WidgetName'); ?></span>
        </div>
      </div>
      <div class="box-footer"><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
  </div>
</section>
```

## List page = server-side DataTable
View:
```php
<form id="form-filter"> ...filter inputs named like the API GET params... <button type="button" id="form-filter-btn">Filter</button></form>
<table class="table table-bordered commonDataTable" data-url="<?php echo base_url('api/widgets/get_widgets'); ?>" data-responsive="true">
  <thead><tr>
    <th data-sortable="false">Sr.</th>
    <th id="WidgetName">Name</th>                 <!-- id = JSON key -->
    <th id="Amount">Amount</th>
    <th data-sortable="false" data-render="true"
        data-render_html='<a href="<?php echo base_url('edit-widget/'); ?>{WidgetID}" class="btn btn-info btn-xs"><i class="fa fa-pencil"></i></a>'>Action</th>
  </tr></thead>
</table>
```
`assets/js/dynamic_datatable.js` (loaded by the layout) wires every `.commonDataTable`. Column index
from `iSortCol_0` counts the `Sr.` column as 0 — map indexes to columns in the API's `switch`.
Use `data-condition_render='{"Field":{"value":{"html":"..."},"default":{"html":"..."}}}'` for per-row variants.

## Webservices (JSON) endpoint — `app/Modules/Webservices/Controllers/Widgets.php`
See `api.md` for the list-endpoint template and response formats.

## JavaScript (`assets/js/<area>.js`)
- jQuery, delegated events: `$(document).on('click', '.delete-widget', function(){ ... })`.
- URLs via `base_url('api/widgets/save')` (defined in `custom.js`, reads `body[data-base_url]`).
- Confirmations use SweetAlert (`swal`), then `window.location.href = base_url('delete-widget/'+id)`.
- AJAX JSON responses are `{status, msg, data}`; show `msg`.
- Any amount the JS computes for display must also be computed server-side on save.

## Excel / PDF / Mail
```php
(new \App\Libraries\Php_spreadsheets())->export_excel($headers, $rows);           // streams download
$html = view('\Modules\Finance\Views\download_invoice_details', $data);           // then TCPDF writeHTML
(new \App\Libraries\Php_mail())->php_send_mail(['recipents' => [$to], 'subject' => $s, 'content' => $html]);
$res = upload_file('bucket-name', $_FILES['Document']);                           // saved under assets/uploads/; store returned path
```

## Error/not-found responses
Old pattern: `echo "Either the X does not exist or does not belong to you."; exit;`. It's acceptable
for consistency; for new code `throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();` is cleaner.

## Tenant-scoped model methods (rule since Phase 1 fixes)
- A fetch/update/delete **by ID** takes `$comp_id` and uses it. Child tables (no `CompID`) join the parent:
  `->join(INVOICE.' I','I.InvoiceID = R.InvoiceID')->getWhere(['R.InvoiceID'=>$id,'I.CompID'=>$comp_id])`.
  Examples: `fetchReceiptData($receipt_id,$comp_id)`, `fetchDeductiblesDetails($invoice_id,$comp_id)`, `deleteInvoice($invoice_id,$comp_id)`.
- Never concatenate request data into SQL. For hand-written fragments use `$this->finance_db->escape($v)` (adds quotes);
  inside `like "%…%"` strings use `escapeString()` from **the same model's connection** (`BaseBuilder` has no `escapeString`).
- Use `round($x, 2)`. `round($x, 2, PHP_ROUND_HALF_DOWN)` (3 args) is deliberate half-down rounding on line totals — don't "simplify" it.

## Output escaping (views and JS)
- Views: `<?php echo esc($row['Field']); ?>` for every DB/user text (attributes too). `set_value()` already escapes. Don't `esc()` variables that hold
  intentional HTML you built (`$action_btn`, `*_html`). Rich text saved from CKEditor is shown with `safe_html($html)` (allowlist sanitizer in `common_helper.php`), never raw.
- Never `html_entity_decode()` user text, and don't concatenate user text into HTML in controllers/views without `esc()`.
- JS: wrap API/user fields in `escapeHtml()` (defined in `custom.js`) whenever you build HTML strings. DataTables: every cell is escaped by
  `dynamic_datatable.js`; a column that must render server HTML needs `data-allow_html="true"` on its `<th>` (none do today).

## File uploads (local)
- `upload_file($bucket, $_FILES['x'])` (common_helper) stores to `assets/uploads/<bucket>/<random>.<ext>` and returns
  `['status','msg','data'=>['bucket_path'=>[...]]]`. **Always check `status` / a non-empty `bucket_path[0]`**; on failure nothing is stored.
  Allowed: jpg, jpeg, png, gif, webp, pdf, doc(x), xls(x), csv, txt (extension + real MIME must match), max 5MB (also limited by php.ini `upload_max_filesize`).
  Buckets in use: `client-documents`, `cms-documents`, `company-documents`, `vendor-documents`.
- The DB stores the relative path (`assets/uploads/...`). Show it with `file_url($path)` (PHP) / `file_url(path)` (JS): returns `base_url($path)`, or `''` for an empty path.
  DataTables templates can't call it: add a URL field in the endpoint with `add_media_url($rows, 'PathField', 'UrlField')`.
- Replace a file: upload the new one first, then `delete_media_file($old_path)` (only deletes inside `assets/uploads/`; other paths are left alone).
- `assets/uploads/.htaccess` blocks script execution/listing; user files are git-ignored.
