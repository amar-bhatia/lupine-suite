<?php

namespace Modules\Finance\Controllers;

use App\Libraries\Php_spreadsheets;
use TCPDF;

class Credit_note_controller extends \CodeIgniter\Controller {
	public function __construct(){
		$this->session = \Config\Services::session();
        $this->userdata = $this->session->get('user_data');

        $this->credit_note_model = new \Modules\Finance\Models\Credit_note_model();
        $this->client_model = new \Modules\Clients\Models\Client_model();

        $this->form_validation = \Config\Services::validation();
	}

	public function saveCreditNote(){
		$comp_id = $this->userdata['CompID'];
		$subscription_time_left = subscription_time_left();
        

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        if(!empty($_POST)){
        	$this->form_validation->setRule('ClientID', 'Client', 'required');
	        $this->form_validation->setRule('CreditNoteDate', 'Credit Note Date', 'required');
	        $this->form_validation->setRule('InvoiceID', 'Invoice No.', 'required|checkInvoiceID');
	        $this->form_validation->setRule('PaymentStatus', 'Payment Status', 'required|in_list[Paid,Unpaid]');
	        $this->form_validation->setRule('Particular.*', 'Particular', 'required');

	        $particular_post_count = (!empty($_POST['Particular']))?count($_POST['Particular']):1;

        	$invoice_id = $this->request->getPost('InvoiceID');
			for($i=0;$i<$particular_post_count;$i++){
				
				$particular = $_POST['Particular'][$i];

				if(empty($_POST['ParticularType'][$i]) || $_POST['ParticularType'][$i] == 'Good'){
					$valid_particular = $_POST['Particular'][$i];
					$extra_data = $i.'|'.$invoice_id.'|'.$valid_particular;
					$this->form_validation->setRule('Quantity.'.$i, 'Quantity', 'required|regex_match[/^\d*[.]?\d+$/m]|checkSoldQty['.$extra_data.']|checkReturnableQty['.$extra_data.']',['regex_match' => 'Quantity should either be decimal or number.']);

					$this->form_validation->setRule('PricePerUnit.'.$i, 'Price Per Unit', 'required|regex_match[/^\d*[.]?\d+$/m]|greater_than[0]|checkPricePerUnit['.$extra_data.']',['regex_match' => 'Price Per Unit should either be decimal or number.']);
				}
			}

			$duplicate_particulars = array_diff_key( array_filter($_POST['Particular']) , array_filter(array_unique( $_POST['Particular'] )) );

    		if(!empty($duplicate_particulars)){
    			$duplicate_particular_keys = array_keys($duplicate_particulars);

    			for($i=0;$i<count($duplicate_particular_keys);$i++){
    				$this->form_validation->setRule('Particular.'.$duplicate_particular_keys[$i], 'Particular['.$i.']', 'valid_email',['valid_email' => 'Particular['.$i.'] item has already been selected. Please update the qty if you need to.']);	
    			}
    		}

    		if ($this->form_validation->withRequest($this->request)->run())
	        {
	        	$credit_note_data = [
	        		'CompID' => $comp_id,
	        		'CreditNoteNo' => ($this->request->getPost('CreditNoteNo'))?$this->request->getPost('CreditNoteNo'):null, /* blank = next consecutive number, generated inside the transaction below */
	        		'CreditNoteDate' => $this->request->getPost('CreditNoteDate'),
	        		'InvoiceID' => $invoice_id,
	        		'Reason' => ($this->request->getPost('Reason'))?$this->request->getPost('Reason'):null,
	        		'PaymentStatus' => ($this->request->getPost('PaymentStatus'))?$this->request->getPost('PaymentStatus'):'Unpaid',
	        		'AddedBy' => $this->userdata['ID'],
	        		'AddedDate' => date('Y-m-d H:i:s'),
	        	];

	        	$finance_db = \Config\Database::connect();
	        	$finance_db->transBegin();
	        	$inventory_updates = [];
	        	$credit_note_data['CreditNoteNo'] = $credit_note_data['CreditNoteNo'] ?: next_document_number(CREDIT_NOTES,'CreditNoteNo','CompID',$comp_id,'CN',$credit_note_data['CreditNoteDate']);
	        	$credit_note_details_tax_data = [];

	        	try {
	        	$credit_note_id = $this->credit_note_model->saveCreditNote($credit_note_data);

	        	$total_payable_amount = 0;

	        	for($i=0;$i<count($_POST['Particular']);$i++){
	        		$qty = (!empty($_POST['Quantity'][$i]))?$_POST['Quantity'][$i]:null;

	        		$fetched_invoice_particular_amt = $this->credit_note_model->fetchInvoiceParticularAmount($invoice_id,$_POST['Particular'][$i],$comp_id);

	        		// The posted price is the invoice's post-discount unit price (credit_note.js pre-fills it and
	        		// checkPricePerUnit caps it), so the discount must NOT be applied again. Same formula as saveInvoice:
	        		// line = round(base + base x tax% / 100, 2), base = qty x price.
	        		$particular_pre_tax_amount = $_POST['PricePerUnit'][$i];

	        		$particular_base_amount = (!empty($qty))?$particular_pre_tax_amount * $qty:$particular_pre_tax_amount;

	        		$particular_amount = round($particular_base_amount + $particular_base_amount * $fetched_invoice_particular_amt['TotalTaxPercentage'] / 100,2);

	        		$total_payable_amount += $particular_amount;

	        		$credit_note_details = [
	        			'CreditNoteID' => $credit_note_id,
	        			'Particular' => $_POST['Particular'][$i],
	        			'HSN' => $fetched_invoice_particular_amt['HSN'],
	        			'Qty' => $qty,
	        			'PricePerUnit' => $particular_pre_tax_amount
	        		];

	        		$credit_note_detail_id = $this->credit_note_model->saveCreditNoteDetails($credit_note_details);

	        		if(!empty($fetched_invoice_particular_amt['taxes'])){
	        			$particular_taxes_arr = explode(',', $fetched_invoice_particular_amt['taxes']);

	        			for($j=0;$j<count($particular_taxes_arr);$j++){
	        				$particular_tax_split = explode('|', $particular_taxes_arr[$j]);
	        				$credit_note_details_tax_data[] = [
			        			'CreditNoteDetailID' => $credit_note_detail_id,
			        			'Tax' => (!empty($particular_tax_split[0]))?$particular_tax_split[0]:'',
			        			'TaxPercentage' => (!empty($particular_tax_split[1]))?$particular_tax_split[1]:''
			        		];
	        			}
	        		}

	        		if($fetched_invoice_particular_amt['ParticularType'] == 'Good'){
	        			// inventory writes (other DB connection) run after the finance transaction commits
	        			$inventory_updates[] = [
	        				'Particular' => $_POST['Particular'][$i],
	        				'Qty' => $qty,
	        				'PricePerUnit' => $particular_pre_tax_amount,
	        				'invoice_particular' => $fetched_invoice_particular_amt
	        			];
	        		}
	        	}

	        	$credit_note_payable_data = [
	        		'PayableAmount' => round($total_payable_amount,2)
	        	];

	        	$this->credit_note_model->saveCreditNote($credit_note_payable_data,$credit_note_id);

	        	if(!empty($credit_note_details_tax_data)){
	        		$this->credit_note_model->saveCreditNoteDetailsTaxDataBatch($credit_note_details_tax_data);
	        	}

	        	$finance_db->transCommit();
	        	release_document_number_lock($comp_id,'CN');
	        	} catch (\Throwable $e) {
	        		$finance_db->transRollback();
	        		release_document_number_lock($comp_id,'CN');
	        		log_message('error','saveCreditNote failed and was rolled back: '.$e->getMessage());
	        		$this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Sorry, the credit note could not be saved. Nothing was created, please try again.']);
	        		return $this->response->redirect(base_url('create-credit-note'));
	        	}

	        	$inventory_failed = false;
	        	try {
	        		$item_model = new \Modules\Inventory\Models\Item_model();

	        		foreach ($inventory_updates as $inventory_update) {
	        			$fetched_invoice_particular_amt = $inventory_update['invoice_particular'];

	        			$item_category_master_id = null;
	        			$fetched_item_category_details = $item_model->fetchItemCategoryIDViaItemCategory($fetched_invoice_particular_amt['ItemCategory'],$comp_id);
	        			if(!empty($fetched_item_category_details['ItemCategoryMasterID'])){
	        				$item_category_master_id = $fetched_item_category_details['ItemCategoryMasterID'];
	        			}else if(!empty($fetched_invoice_particular_amt['ItemCategory'])){
	        				$item_category_data = [
	        					'ItemCategory' => $fetched_invoice_particular_amt['ItemCategory'],
	        					'CompID' => $comp_id,
	        					'AddedBy' => $this->userdata['ID'],
	        					'AddedDate' => date('Y-m-d H:i:s')
	        				];

	        				$item_category_master_id = $item_model->saveItemCategory($item_category_data, $comp_id);
	        			}

	        			$item_data = [
	        				'CompID' => $comp_id,
	        				'Item' => $inventory_update['Particular'],
	        				'ItemCategoryMasterID' => $item_category_master_id,
	        				'ItemType' => $fetched_invoice_particular_amt['ParticularType'],
	        				'BarcodeNo' => $fetched_invoice_particular_amt['BarcodeNo'],
	        				'Price' => $inventory_update['PricePerUnit'],
	        				'HSN' => $fetched_invoice_particular_amt['HSN'],
	        				'Qty' => $inventory_update['Qty'],
	        				'AddedBy' => $this->userdata['ID'],
	        				'AddedDate' => date('Y-m-d H:i:s'),
	        			];

	        			$this->credit_note_model->updateInventory($item_data);
	        		}
	        	} catch (\Throwable $e) {
	        		$inventory_failed = true;
	        		log_message('error','Stock update failed after saving credit note '.$credit_note_id.' (CompID '.$comp_id.'): '.$e->getMessage());
	        	}

	        	if($inventory_failed){
	        		$this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Credit note saved, but updating the stock failed. Please check the stock of the returned items.']);
	        		return $this->response->redirect(base_url('manage-credit-notes'));
	        	}

	        	$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Credit Note Saved Succesfully!']);
	        	$this->response->redirect(base_url('manage-credit-notes'));
	        }
        }

		$data = [
			'clients' => $this->client_model->fetchClients($comp_id,$subscription_end_date,30),
			'add_bel_global_js' => base_url('assets/js/credit_note.js')
		];
		return default_view('\Modules\Finance\Views\save_credit_note',$data);
	}

    public function manageCreditNotes(){
    	
    	$comp_id = $this->userdata['CompID'];
    	$finance_model = new \Modules\Finance\Models\Finance_model();

    	$data = [
    		'client_id' => $this->request->getGet('ClientID'),
    		'company_service_tax_master' => $finance_model->fetchCompanyServiceTaxMasterData($comp_id),
    		'add_bel_global_js' => base_url('assets/js/credit_note.js')
    	];

    	return default_view('\Modules\Finance\Views\manage_credit_notes',$data);
    }

    public function deleteCreditNote($credit_note_id){
    	$comp_id = $this->userdata['CompID'];
    	$credit_note_basic_data = $this->credit_note_model->fetchCreditNoteBasicDetails($credit_note_id,$comp_id);

    	if(empty($credit_note_basic_data)){
    		$this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'either the credit note does not exist or does not belong to you.']);
    	}

    	if(!empty($credit_note_basic_data) && $credit_note_basic_data['PaymentStatus'] == 'Paid'){
    		$this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Sorry, This credit note cannot be delete because payment against this credit note has been made.']);
    	}

    	if(!empty($credit_note_basic_data) && $credit_note_basic_data['PaymentStatus'] == 'Unpaid'){
    		$this->credit_note_model->deleteCreditNote($credit_note_id,$comp_id);
    		$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Credit note deleted successfully!']);
    	}

    	$this->response->redirect(base_url('manage-credit-notes'));
    }

    public function exportCreditNotes(){

    	$subscription_time_left = subscription_time_left();

    	$comp_id = $this->userdata['CompID'];
    	$client_id = $this->request->getGet('ClientID');

    	$filter = [
    		'ClientID' => $client_id,
        	'CreditNoteDateFrom' => $this->request->getGet('CreditNoteDateFrom'),
        	'CreditNoteDateTo' => $this->request->getGet('CreditNoteDateTo'),
        	'CompanyGST' => $this->request->getGet('CompanyGST')
    	];

    	$headers = ['Client','Client GSTIN','Credit Note No','Credit Note Date','Original Invoice No','Particular','HSN/SAC','Qty','Price Per Unit','Taxable Amount','Taxes','Tax Amount','Total Amount','Payment Status','Reason'];

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

    	$full_credit_notes_data = $this->credit_note_model->fetchFullCreditNoteData($comp_id,$subscription_end_date,$filter);

    	$php_spreadsheets = new Php_spreadsheets();
        $php_spreadsheets->export_excel($headers, $full_credit_notes_data);
    }

    public function manageCreditNoteDetails($credit_note_id){

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];
        $comp_id = $this->userdata['CompID'];

        $credit_note_data = $this->credit_note_model->fetchCreditNoteData($credit_note_id,$comp_id,$subscription_end_date);

        if(empty($credit_note_data)){
        	echo "Either the credit note does not exist, does not belong to you or your subscription might have ended.";
        	exit;
        }

    	$data = [
    		'credit_note_id' => $credit_note_id,
    		'credit_note_data' => $credit_note_data,
    		'credit_note_details' => $this->credit_note_model->fetchCreditNoteDetails($credit_note_id,$comp_id)
    	];
    	return default_view('\Modules\Finance\Views\manage_credit_note_details',$data);
    }

    public function markCreditNotePaid($credit_note_id){
    	$credit_note_details = $this->credit_note_model->fetchCreditNoteBasicDetails($credit_note_id,$this->userdata['CompID']);
    	if(empty($credit_note_details)){
			echo "Either this credit note does not exist or does not belong to you.";
			exit;
		}else{
			$credit_note_data = [
				'PaymentStatus' => 'Paid'
			];

			$this->credit_note_model->saveCreditNote($credit_note_data,$credit_note_id);
			$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Marked credit note as paid']);
			$this->response->redirect(base_url('manage-credit-note-details/'.$credit_note_id));
		}
    }

    public function downloadCreditNote($credit_note_id){
        $subscription_end_date = $this->userdata['SubscriptionEndDate'];
        $comp_id = $this->userdata['CompID'];

        $credit_note_data = $this->credit_note_model->fetchCreditNoteData($credit_note_id,$comp_id,$subscription_end_date);

        if(empty($credit_note_data)){
        	echo "Either the credit note does not exist, does not belong to you or your subscription might have ended.";
        	exit;
        }

        $data = [
        	'credit_note_data' => $credit_note_data,
        	'credit_note_details' => $this->credit_note_model->fetchCreditNoteDetails($credit_note_id,$comp_id),
        	'place_of_supply' => gst_place_of_supply($credit_note_data['ClientServiceTaxIdentificationNumber'] ?? '', $credit_note_data['ClientBillingStateID'] ?? 0)
        ];

    	$html = view('\Modules\Finance\Views\download_credit_note',$data);

		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

		// remove default header/footer
		$pdf->setPrintHeader(false);
		$pdf->setPrintFooter(false);

		// set default monospaced font
		$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

		// set margins
		$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
		$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
		$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

		// set font
		$pdf->SetFont('dejavusans', '', 8); // DejaVu has the rupee sign

		// set auto page breaks
		$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

		// set image scale factor
		$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

		// ---------------------------------------------------------

		// add a page
		$pdf->AddPage();

		

		// print a block of text using Write()
		$pdf->writeHTML($html, true, false, true, false, '');

		// ---------------------------------------------------------

		//Close and output PDF document
		$pdf->Output($credit_note_data['CreditNoteNo'].'.pdf', 'D');
    }
}