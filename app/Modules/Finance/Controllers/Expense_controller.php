<?php

namespace Modules\Finance\Controllers;

use App\Libraries\Php_spreadsheets;

class Expense_controller extends \CodeIgniter\Controller {
	public function __construct(){
	        $this->session = \Config\Services::session();
	        $this->userdata = $this->session->get('user_data');
            
            $this->expense_model = new \Modules\Finance\Models\Expense_model();
            $this->form_validation = \Config\Services::validation();
	}

	public function saveExpense(){
        $comp_id = $this->userdata['CompID'];
        $subscription_time_left = subscription_time_left();

        india_gst_normalize_post(); /* GST split (CGST+SGST / IGST) is decided here from the two states, never trusted from the browser */
        if(!empty($_POST)){
            $this->form_validation->setRule('VendorBillingCountryID', 'Vendor Billing Country', 'required');
            $this->form_validation->setRule('VendorBillingStateID', 'Vendor Billing State', 'required');
            $this->form_validation->setRule('ExpenseHeadMasterID', 'Expense Head', 'required');
            $this->form_validation->setRule('ExpenseType', 'Type', 'required|in_list[Good,Service]');
            $this->form_validation->setRule('ExpenseDate', 'Expense Date', 'required');
            $this->form_validation->setRule('ExpenseAmount', 'Amount', 'required|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Amount should either be decimal or number.']);
            $this->form_validation->setRule('InvoiceNo', 'Invoice No', 'permit_empty|validateVendorInvoice['.$this->request->getPost('VendorID').']');
            

            if(!empty($_FILES['AttachedDocumentPath']['name'])){
                if($_FILES['AttachedDocumentPath']['size'] == 0){
                    $this->form_validation->setRule('AttachedDocumentPath', 'Attached Document Path', 'required',['required' => 'Invalid image with 0 bytes.']);
                }
                
                if($_FILES['AttachedDocumentPath']['size'] > 2097152){
                    $this->form_validation->setRule('AttachedDocumentPath', 'Attached Document Path', 'required',['required' => 'File size should be maximum of 2MB.']);
                }
            }

            $this->form_validation->setRule('TaxType', 'Tax Type', 'required|in_list[Buying,RCM]',['in_list' => 'Taxes should be either On Buying or RCM']);
            // $this->form_validation->setRule('Tax.*', 'Tax', 'required');
            $this->form_validation->setRule('TaxPercentage.*', 'Tax Percentage', 'permit_empty|numeric');

            if ($this->form_validation->withRequest($this->request)->run())
            {
                $expense_data = [
                    'ExpenseHeadMasterID' => $this->request->getPost('ExpenseHeadMasterID'),
                    'ExpenseType' => $this->request->getPost('ExpenseType'),
                    'CompID' => $comp_id,
                    'CompanyServiceTaxIdentificationNumber' => $this->request->getPost('CompanyServiceTaxIdentificationNumber'),
                    'VendorID' => ($this->request->getPost('VendorID'))?$this->request->getPost('VendorID'):null,
                    'VendorServiceTaxIdentificationNumber' => ($this->request->getPost('VendorServiceTaxIdentificationNumber'))?$this->request->getPost('VendorServiceTaxIdentificationNumber'):null,
                    'VendorBillingCountryID' => ($this->request->getPost('VendorBillingCountryID'))?$this->request->getPost('VendorBillingCountryID'):null,
                    'VendorBillingStateID' => ($this->request->getPost('VendorBillingStateID'))?$this->request->getPost('VendorBillingStateID'):null,
                    'ExpenseDate' => $this->request->getPost('ExpenseDate'),
                    'ExpenseAmount' => $this->request->getPost('ExpenseAmount'),
                    'InvoiceNo' => ($this->request->getPost('InvoiceNo'))?$this->request->getPost('InvoiceNo'):null,
                    'Remarks' => ($this->request->getPost('Remarks'))?$this->request->getPost('Remarks'):null,
                    'AddedBy' => $this->userdata['ID'],
                    'AddedDate' => date('Y-m-d H:i:s')
                ];

                $upload_error = '';

                if(!empty($_FILES['AttachedDocumentPath']['name'])){
                    $expense_document_uploaded_data = upload_file('client-documents',$_FILES['AttachedDocumentPath']);
                    
                    if(!empty($expense_document_uploaded_data['status']) && !empty($expense_document_uploaded_data['data']['bucket_path'][0])){
                        $expense_data['AttachedDocumentPath'] = $expense_document_uploaded_data['data']['bucket_path'][0];
                    }else{
                        $upload_error = $expense_document_uploaded_data['msg'] ?? 'The attachment could not be uploaded.';
                    }
                }

                $expense_id = $this->expense_model->saveExpense($expense_data);

                if(!empty(array_filter($_POST['Tax'])) && !empty(array_filter($_POST['TaxPercentage']))){
                    for($i=0;$i<count($_POST['Tax']);$i++){
                        if(!empty($_POST['Tax'][$i]) && !empty($_POST['TaxPercentage'][$i])){
                            $expenses_taxes_data = [
                                'ExpenseID' => $expense_id,
                                'Tax' => $_POST['Tax'][$i],
                                'TaxPercentage' => (!empty($_POST['TaxPercentage'][$i]))?$_POST['TaxPercentage'][$i]:'0',
                                'TaxType' => (!empty($_POST['TaxType']))?$_POST['TaxType']:'Buying',
                            ];

                            $expenses_taxes_data_arr[] = $expenses_taxes_data;
                        }
                    }
                    
                    $this->expense_model->saveExpenseTaxesData($expenses_taxes_data_arr);
                }


                $this->session->setFlashdata('flashmsg',(!empty($upload_error))?['status' => false,'msg' => 'Expense saved, but the attachment was not uploaded: '.$upload_error]:['status' => true,'msg' => 'Expense saved successfully!']);
                $this->response->redirect(base_url('view-expenses'));
            }
        }

        $vendor_model = new \Modules\Vendors\Models\Vendor_model();

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        $posted_vendor_id = $this->request->getPost('VendorID');
        $finance_model = new \Modules\Finance\Models\Finance_model();
        $region_model = new \Modules\Management\Models\Region_model();

        $data = [
            'expense_heads' => $this->expense_model->fetchExpenseHeads($this->userdata['CompID']),
            'vendors' => $vendor_model->fetchVendors($comp_id,$subscription_end_date,30,0,[],false,$posted_vendor_id),
            'countries' => $region_model->fetchCountries(),
            'company_service_tax_master' => $finance_model->fetchCompanyServiceTaxMasterData($comp_id),
            'add_bel_global_js' => base_url('assets/js/finance.js')
        ];

        return default_view('\Modules\Finance\Views\save_expense', $data);
    }

	public function viewExpenses(){
        if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page";
            exit;
        }
        
        $comp_id = $this->userdata['CompID'];
        $finance_model = new \Modules\Finance\Models\Finance_model();

		$data = [
            'company_service_tax_master' => $finance_model->fetchCompanyServiceTaxMasterData($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
		];

		return default_view('\Modules\Finance\Views\view_expenses',$data);
	}

	public function deleteExpense($expense_id){
		if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page";
            exit;
        }

        $subscription_time_left = subscription_time_left();

        $expense_details = $this->expense_model->fetchExpenseData($expense_id, $this->userdata['CompID']);
        if(!empty($expense_details)){
            $this->expense_model->deleteExpense($expense_id,$this->userdata['CompID']);

            delete_media_file($expense_details['AttachedDocumentPath'] ?? '');
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Expense deleted successfully!']);
        }else{
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Either the Expense detail Does not Exist or Does not Belong to You.']);
        }

        $this->response->redirect(base_url('view-expenses'));
	}

    public function exportExcelExpenses(){
        $subscription_time_left = subscription_time_left();

        $comp_id = $this->userdata['CompID'];
        $client_id = $this->request->getGet('ClientID');

        $filter = [
            'ClientID' => $client_id,
            'ExpenseDateFrom' => $this->request->getGet('ExpenseDateFrom'),
            'ExpenseDateTo' => $this->request->getGet('ExpenseDateTo'),
            'TaxAmount' => $this->request->getGet('TaxAmount'),
        ];

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        $full_expense_data = $this->expense_model->fetchFullExpenseData($comp_id,$subscription_end_date,$filter);

        $headers = ['Your GSTIN','Expense Head','Vendor','Expense Date','Expense Amount','Taxes','Tax Amount','Total Expense Amount','Remarks'];

        $php_spreadsheets = new Php_spreadsheets();
        $php_spreadsheets->export_excel($headers, $full_expense_data);
    }
}