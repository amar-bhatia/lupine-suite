<?php

namespace Modules\Finance\Controllers;

use \App\Libraries\Php_spreadsheets;

use TCPDF;

class Finance_controller extends \CodeIgniter\Controller {
	public function __construct(){
		$this->session = \Config\Services::session();	
        $this->userdata = $this->session->get('user_data');

        $this->finance_model = new \Modules\Finance\Models\Finance_model();
        $this->registered_user_model = new \Modules\Registered_users\Models\Registered_user_model();
        $this->company_model = new \Modules\Company\Models\Company_model();
        $this->client_model = new \Modules\Clients\Models\Client_model();
        $this->stock_model = new \Modules\Inventory\Models\Stock_model();

        $this->form_validation = \Config\Services::validation();
	}

	public function saveInvoice(){
		$comp_id = $this->userdata['CompID'];
		$subscription_time_left = subscription_time_left();

        india_gst_normalize_post(); /* GST split (CGST+SGST / IGST) is decided here from the two states, never trusted from the browser */
        $is_composition = false;
        if(!empty($_POST)){ india_apply_item_cess_post($comp_id); $is_composition = india_composition_normalize_post($comp_id); } /* Cess comes from the item master; a composition GSTIN charges no GST at all */
        if(!empty($_POST)){ /* only on submit: touching $_POST on a plain page load would make the page think a form was posted */
        /* Deductible at source is always TDS: keep it only when a percentage was entered (a blank TDS row would otherwise be required/saved as 0). */
	        $tds_percentage = trim((string)($_POST['DeductiblePercentage'][0] ?? ''));
	        $_POST['DeductibleType'] = ($tds_percentage !== '' && (float)$tds_percentage > 0)?['TDS']:[];
	        $_POST['DeductiblePercentage'] = ($tds_percentage !== '' && (float)$tds_percentage > 0)?[$tds_percentage]:[];
		        $tds_nature = trim((string)($_POST['DeductibleNature'][0] ?? ''));
		        $_POST['DeductibleNature'] = [array_key_exists($tds_nature, india_tds_natures()) ? $tds_nature : null]; /* only a nature from our own list is stored */
        }
        if(!empty($_POST)){
        	$this->form_validation->setRule('ClientID', 'Client', 'required');
			$this->form_validation->setRule('CompanyAddress', 'Company Address', 'required');
			$this->form_validation->setRule('ClientContactNo', 'Contact No', 'numeric|min_length[8]|max_length[15]');
			$this->form_validation->setRule('ClientInvoiceDate', 'Invoice Date', 'required');
			$this->form_validation->setRule('ClientInvoiceDueDate', 'Due Date', 'required');
			$this->form_validation->setRule('ClientBillingAddress', 'Billing Address', 'required');

			if(!empty($_POST['InvoiceNo'])){
				$this->form_validation->setRule('InvoiceNo', 'Invoice No', 'permit_empty|duplicateInvoice');		
			}

			$this->form_validation->setRule('Particular.*', 'Particular', 'required');
			$this->form_validation->setRule('PricePerUnit.*', 'Price Per Unit', 'required|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Paid Amount should either be decimal or number.']);
			$this->form_validation->setRule('HSN.*', 'HSN/SAC', 'required');
			$this->form_validation->setRule('Discount.*', 'Discount', 'permit_empty|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Discount should either be decimal or number.']);
			// $this->form_validation->setRule('Tax.*', 'Tax', 'required');
			// $this->form_validation->setRule('TaxPercentage.*', 'Tax Rate', 'required');

			if(!empty($_POST)){
				$particular_post_count = (!empty($_POST['Particular']))?count($_POST['Particular']):1;
				for($i=0;$i<$particular_post_count;$i++){
					$particular = $_POST['Particular'][$i];
					$particular_tax_key = $_POST['ParticularTaxKey'][$i];

					

					if($_POST['ItemType'][$i] == 'Good'){
						$this->form_validation->setRule('Quantity.'.$i, 'Quantity', 'required|regex_match[/^\d*[.]?\d+$/m]|checkQty['.$particular.']',['regex_match' => 'Quantity should either be decimal or number.']);
					}
				}

				if(!empty(array_filter($_POST['Particular']))){
					$duplicate_particulars = array_diff_key( $_POST['Particular'] , array_unique( $_POST['Particular'] ) );
		    		if(!empty($duplicate_particulars)){
		    			$duplicate_particular_keys = array_keys($duplicate_particulars);

		    			for($i=0;$i<count($duplicate_particular_keys);$i++){
		    				$this->form_validation->setRule('Particular.'.$duplicate_particular_keys[$i], 'Particular', 'valid_email',['valid_email' => 'This item has already been selected. Please update the qty if you need to.']);	
		    			}
		    		}
				}

			}

			if(!empty($_POST['DeductibleType']) && !empty(array_filter($_POST['DeductibleType']))){
				for($i=0;$i<count(array_filter($_POST['DeductibleType']));$i++){
					$this->form_validation->setRule('DeductiblePercentage.'.$i, 'Deductible Percentage', 'required');
				}
			}

			if(!empty($_POST['AdditionalChargeType']) && !empty(array_filter($_POST['AdditionalChargeType']))){
				$additional_charge_count = count(array_filter($_POST['AdditionalChargeType']));

				for($j=0;$j<$additional_charge_count;$j++){
					$this->form_validation->setRule('AdditionalChargeType.'.$j, 'Charge Type', 'required');
					$this->form_validation->setRule('AdditionalCharge.'.$j, 'Rate', 'required|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Rate should either be decimal or number.']);
				}
			}



			$company_details = $this->company_model->fetchCompDetails($comp_id);
			
			if ($this->form_validation->withRequest($this->request)->run())
	        {
	        	$invoice_settings_details = $this->finance_model->fetchInvoiceSettings($comp_id);

	        	$invoice_data = [
	        		'DocumentType' => $is_composition ? 'Bill of Supply' : 'Tax Invoice',
	        		'InvoiceNo' => ($this->request->getPost('InvoiceNo'))?$this->request->getPost('InvoiceNo'):null, /* blank = next consecutive number, generated inside the transaction below */
	        		'PurchaseOrderNo' => ($this->request->getPost('PurchaseOrderNo'))?$this->request->getPost('PurchaseOrderNo'):null,
	        		'CompID' => $comp_id,
	        		'CompanyName' => $company_details['CompName'],
	        		'FirmTypeID' => $company_details['FirmTypeID'],
	        		'CompanyContactNumber' => $company_details['ContactNo'],
	        		'CompanyAddress' => $this->request->getPost('CompanyAddress'),
	        		'CompanyServiceTaxTypeID' => ($this->request->getPost('CompanyServiceTaxTypeID'))?$this->request->getPost('CompanyServiceTaxTypeID'):null,
	        		'CompanyServiceTaxIdentificationNumber' => ($this->request->getPost('CompanyServiceTaxIdentificationNumber'))?$this->request->getPost('CompanyServiceTaxIdentificationNumber'):null,
	        		'ProjectID' => ($this->request->getPost('ProjectID'))?$this->request->getPost('ProjectID'):null,
	        		'ClientID' => ($this->request->getPost('ClientID'))?$this->request->getPost('ClientID'):null,
	        		'ServiceTaxTypeID' => ($this->request->getPost('ServiceTaxTypeID'))?$this->request->getPost('ServiceTaxTypeID'):null,
	        		'ClientServiceTaxIdentificationNumber' => ($this->request->getPost('ClientServiceTaxIdentificationNumber'))?$this->request->getPost('ClientServiceTaxIdentificationNumber'):null,
	        		'ClientContactNo' => $this->request->getPost('ClientContactNo'),
	        		'ClientInvoiceDate' => $this->request->getPost('ClientInvoiceDate'),
	        		'ClientInvoiceDueDate' => $this->request->getPost('ClientInvoiceDueDate'),
	        		'ClientBillingCountryID' => $this->request->getPost('ClientBillingCountryID'),
	        		'ClientBillingStateID' => $this->request->getPost('ClientBillingStateID'),
	        		'ClientBillingAddress' => $this->request->getPost('ClientBillingAddress'),
	        		'ClientShippingAddress' => $this->request->getPost('ClientShippingAddress'),
	        		'CustomerNotes' => $this->request->getPost('CustomerNotes'),
	        		'TermsAndConditions' => ($this->request->getPost('TermsAndConditions'))?$this->request->getPost('TermsAndConditions'):null,
	        		'CreatedBy' => $this->userdata['ID'],
	        		'CreatedDate' => date('Y-m-d H:i:s')
	        	];

	        	$finance_db = \Config\Database::connect();
	        	$finance_db->transBegin();
	        	$stock_movements = [];

	        	try {
	        	if(empty($invoice_data['InvoiceNo'])){ $invoice_data['InvoiceNo'] = next_document_number(INVOICE,'InvoiceNo','CompID',$comp_id,'INV',$invoice_data['ClientInvoiceDate']); }
	        	$invoice_id = $this->finance_model->saveInvoice($invoice_data);
	        	
	        	$total_payable_amount = 0;
	        	$paid_amount = 0;
	        	$particular_total_amount = 0;
	        	
	        	for($i=0;$i<$particular_post_count;$i++){
	        		$particular_tax_key = $_POST['ParticularTaxKey'][$i];

	        		$total_amount = (!empty($_POST['Quantity'][$i]) && !empty($_POST['UOM'][$i]) )?$_POST['Quantity'][$i] * $_POST['PricePerUnit'][$i]:$_POST['PricePerUnit'][$i];

	        		if(!empty($_POST['Discount'][$i])){
	        			$discount_amt = ($total_amount * $_POST['Discount'][$i]) / 100;
	        			$total_amount = $total_amount - $discount_amt;
	        		}

	        		$particular_total_amount += $total_amount;

					$total_tax_percentage = 0;
					if (!empty(array_filter($_POST['TaxPercentage'][$particular_tax_key]))) {
						$total_tax_percentage = array_sum($_POST['TaxPercentage'][$particular_tax_key]);
					}
	        		
	        		$invoice_details_data = [
	        			'InvoiceID' => $invoice_id,
	        			'Particular' => $_POST['Particular'][$i],
	        			'ParticularType' => $_POST['ItemType'][$i],
	        			'ItemCategory' => ($_POST['ItemCategory'][$i])?$_POST['ItemCategory'][$i]:null,
	        			'SerialNo' => (!empty($_POST['SerialNo'][$i]))?$_POST['SerialNo'][$i]:null,
	        			'Quantity' => (!empty($_POST['Quantity'][$i]) && !empty($_POST['UOM'][$i]))?$_POST['Quantity'][$i]:null,
	        			'UOM' => (!empty($_POST['UOM'][$i]))?$_POST['UOM'][$i]:null,
	        			'PricePerUnit' => $_POST['PricePerUnit'][$i],
	        			'TotalTaxPercentage' => $total_tax_percentage,
	        			'TotalAmount' => round($total_amount + ($total_amount) * $total_tax_percentage / 100,2, PHP_ROUND_HALF_DOWN),
	        			'HSN' => $_POST['HSN'][$i],
	        			'BarcodeNo' => (!empty($_POST['BarcodeNo'][$i]))?$_POST['BarcodeNo'][$i]:null,
	        			'Discount' => $_POST['Discount'][$i],
	        		];

	        		$invoice_detail_id = $this->finance_model->saveInvoiceDetails($invoice_details_data);

	        		$total_payable_amount += $invoice_details_data['TotalAmount'];

	        		$tax_count = $_POST['Tax'][$particular_tax_key];
	        		if(!empty(array_filter($_POST['Tax'][$particular_tax_key]))){
						for($j=0;$j<count($tax_count);$j++){
							$invoice_details_tax_data[] = [
				    			'InvoiceDetailID' => $invoice_detail_id,
				    			'Tax' => $_POST['Tax'][$particular_tax_key][$j],
				    			'TaxPercentage' => $_POST['TaxPercentage'][$particular_tax_key][$j],
				    		];
						}
	        		}

					if($invoice_details_data['ParticularType'] == 'Good' && !empty($invoice_details_data['Quantity'])){
						// stock is moved after the finance transaction commits (separate DB connection)
						$stock_movements[] = [
							'Item' => $invoice_details_data['Particular'],
							'HSN' => $invoice_details_data['HSN'],
							'Quantity' => $invoice_details_data['Quantity']
						];
					}

	        	}

	        	if(!empty($invoice_details_tax_data)){
	    			$this->finance_model->saveInvoiceDetailsTaxData($invoice_details_tax_data);
	        	}

	        	$total_deductible_percentage = 0;

	        	if(!empty(array_filter($_POST['DeductibleType']))){
					for($i=0;$i<count(array_filter($_POST['DeductibleType']));$i++){
						$total_deductible_percentage += $_POST['DeductiblePercentage'][$i];

						$invoice_deductibles_data[] = [
							'InvoiceID' => $invoice_id,
							'DeductibleType' => $_POST['DeductibleType'][$i],
							'DeductiblePercentage' => $_POST['DeductiblePercentage'][$i],
							'DeductibleNature' => $_POST['DeductibleNature'][$i] ?? null,
						];
					}

					$this->finance_model->saveInvoiceDeductiblesData($invoice_deductibles_data);
				}

				$total_payable_amount = round($total_payable_amount - ($particular_total_amount*$total_deductible_percentage/100),2);

				if(!empty(array_filter($_POST['AdditionalChargeType']))){
	        		$additional_charge_count = count(array_filter($_POST['AdditionalChargeType']));

					$total_additional_charge = 0;

					for($j=0;$j<$additional_charge_count;$j++){
						$invoice_additional_charges_data[] = [
			    			'InvoiceID' => $invoice_id,
			    			'AdditionalChargeType' => $_POST['AdditionalChargeType'][$j],
			    			'AdditionalCharge' => $_POST['AdditionalCharge'][$j],
			    		];

			    		$total_additional_charge += (!empty($_POST['AdditionalCharge'][$j]))?$_POST['AdditionalCharge'][$j]:0;
					}

					$this->finance_model->saveInvoiceAdditionalChargesData($invoice_additional_charges_data);

					$total_payable_amount += $total_additional_charge;
	        	}

	        	$invoice_payable_data = [
	        		'TotalPayableAmount' => $total_payable_amount
	        	];

	        	$this->finance_model->saveInvoice($invoice_payable_data,$invoice_id);

	        	$finance_db->transCommit();
	        	release_document_number_lock($comp_id,'INV');
	        	} catch (\Throwable $e) {
	        		$finance_db->transRollback();
	        		release_document_number_lock($comp_id,'INV');
	        		log_message('error','saveInvoice failed and was rolled back: '.$e->getMessage());
	        		$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Sorry, the invoice could not be saved. Nothing was created, please try again.']);
	        		return $this->response->redirect(base_url('create-invoice'));
	        	}

	        	if(!$this->stock_model->applyOutwardMovements($comp_id,$stock_movements)){
	        		$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Invoice created, but updating the stock failed. Please check the stock of the items on this invoice.']);
	        		return $this->response->redirect(base_url('manage-invoice-details/'.$invoice_id));
	        	}

	        	$this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'Invoice Created Successfully!']);
	        	// return $this->response->redirect(base_url('create-receipt/'.$invoice_id));
	        	return $this->response->redirect(base_url('manage-invoice-details/'.$invoice_id));
	        }
        }

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        $item_model = new \Modules\Inventory\Models\Item_model();
        $region_model = new \Modules\Management\Models\Region_model();

		$data = [
			'clients' => $this->client_model->fetchClients($comp_id,$subscription_end_date,30),
			'invoice_settings_details' => $this->finance_model->fetchInvoiceSettings($comp_id),
			'company_service_tax_master' => $this->finance_model->fetchCompanyServiceTaxMasterData($comp_id),
			'countries' => $region_model->fetchCountries(),
			'items' => $item_model->fetchAllItems($comp_id),
			'uom' => $item_model->fetchUOM($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
		];
		
		return default_view('\Modules\Finance\Views\save_invoice',$data);
	}

	public function manageInvoices(){
		$finance_model = new \Modules\Finance\Models\Finance_model();
        $comp_id = $this->userdata['CompID'];
		$client_id = $this->request->getGet('client_id');
		
		$subscription_end_date = $this->userdata['SubscriptionEndDate'];

		$data = [
		    'clients' => $this->client_model->fetchClients($comp_id,$subscription_end_date,30),
			'client_id' => $client_id,
			'company_service_tax_master' => $finance_model->fetchCompanyServiceTaxMasterData($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
		];

		return default_view('\Modules\Finance\Views\manage_invoices',$data);
	}

	public function manageInvoiceDetails($invoice_id){
		$comp_id = $this->userdata['CompID'];
		$invoice_data = $this->finance_model->fetchInvoiceData($invoice_id,$comp_id);

		if(empty($invoice_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}

		$data = [
			'invoice_id' => $invoice_id,
			'invoice_data' => $invoice_data,
			'comp_details' => $this->company_model->fetchCompDetails($comp_id),
			'invoice_details_data' => $this->finance_model->fetchInvoiceDetails($invoice_id,$comp_id),
			'invoice_details_tax_data' => $this->finance_model->fetchInvoiceDetailsTaxData($invoice_id,$comp_id),
			'deductibles_data' => $this->finance_model->fetchDeductiblesDetails($invoice_id,$comp_id),
			'invoice_additional_charges_data' => $this->finance_model->fetchInvoiceAdditionalChargesData($invoice_id,$comp_id),
			'company_banking_details' => $this->company_model->fetchCompanyBankingDetails($comp_id),
			'add_bel_global_js' => ['https://html2canvas.hertzen.com/dist/html2canvas.min.js',base_url('assets/js/finance.js')]
		];

		return default_view('\Modules\Finance\Views\manage_invoice_details',$data);
	}

	
	public function invoiceSettings(){
	    $comp_id = $this->userdata['CompID'];
	    $invoice_settings_details = $this->finance_model->fetchInvoiceSettings($comp_id);
	    
	    if(!empty($_POST)){
		    $this->form_validation->setRule('TermsAndConditions', 'Invoice Terms And Conditions', 'required');

			if ($this->form_validation->withRequest($this->request)->run())
	        {
	        	$invoice_setting_id = (!empty($invoice_settings_details['InvoiceSettingID']))?$invoice_settings_details['InvoiceSettingID']:0;
		        $invoice_settings_data = [
		            'CompID' => $comp_id,
		            'TermsAndConditions' => ($this->request->getPost('TermsAndConditions'))?$this->request->getPost('TermsAndConditions'):null
		        ];
		        
		        if(empty($invoice_settings_details)){
		            $invoice_settings_data['AddedBy'] = $this->userdata['CompID'];
		            $invoice_settings_data['AddedDate'] = date('Y-m-d H:i:s');
		        }else{
		            $invoice_settings_data['UpdatedBy'] = $this->userdata['CompID'];
		            $invoice_settings_data['UpdatedDate'] = date('Y-m-d H:i:s');
		        }

		        $this->finance_model->saveInvoiceSettings($invoice_settings_data, $invoice_setting_id);
		        $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Invoice Saved Succesfully!']);
		        return $this->response->redirect(base_url('invoice-settings'));
	        }
	    }


	    if(!empty($invoice_settings_details)){
	    	foreach ($invoice_settings_details as $form_key => $form_value) {
	    		if(empty($_POST[$form_key])){
	    			$_POST[$form_key] = $form_value;
	    		}
	    	}
	    }

	    return default_view('\Modules\Finance\Views\invoice_settings');
	}

	public function manageReceipts($invoice_id){
		$comp_id = $this->userdata['CompID'];
		$invoice_data = $this->finance_model->fetchInvoiceData($invoice_id,$comp_id);

		if(empty($invoice_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}

		$subscription_end_date = $this->userdata['SubscriptionEndDate'];

		$invoice_details_data = $this->finance_model->fetchInvoiceDetailsData($invoice_id,$comp_id);
		$invoice_receipt_data = $this->finance_model->fetchInvoiceReceiptData($invoice_id,$comp_id);

		$data = [
			'invoice_id' => $invoice_id,
			'invoice_data' => $invoice_data,
			'invoice_details' => $invoice_details_data,
			'invoice_receipt_data' => $invoice_receipt_data,
			'receipts' => $this->finance_model->fetchReceipts($invoice_id,$comp_id)
		];

		// echo "<pre>";
		// print_r($data['invoice_data']);
		// exit;

		return default_view('\Modules\Finance\Views\manage_receipts',$data);
	}

	public function createReceipt($invoice_id){

		$subscription_time_left = subscription_time_left();

		$comp_id = $this->userdata['CompID'];
		$invoice_data = $this->finance_model->fetchInvoiceData($invoice_id,$comp_id);
		if(empty($invoice_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}

		$invoice_receipt_data = $this->finance_model->fetchInvoiceReceiptData($invoice_id,$comp_id);

		$total_payable_amount = $invoice_data['TotalPayableAmount'] - $invoice_receipt_data['TotalPaidAmount'];

		if(!empty($_POST)){
			$this->form_validation->setRule('PaidAmount', 'Paid Amount', 'required|regex_match[/^\d*[.]?\d+$/m]|less_than_equal_to['.$total_payable_amount.']|greater_than[0]',['regex_match' => 'Paid Amount should either be decimal or number.']);
			$this->form_validation->setRule('ReceiptDate', 'Payment Date', 'required');
			$this->form_validation->setRule('PaymentModeID', 'Payment Mode', 'required');

			if(!empty($_POST['ReceiptDate']) && $_POST['ReceiptDate'] < $invoice_data['ClientInvoiceDate']){
				$this->form_validation->setRule('ReceiptDate', 'Payment Date', 'valid_email',['valid_email' => 'Receipt date should be greater than or equal to invoice date.']);
			}

			if ($this->form_validation->withRequest($this->request)->run())
	        {
	        	$receipt_data = [
	        		'ReceiptNo' => next_document_number(RECEIPTS.' R JOIN '.INVOICE.' RI ON RI.InvoiceID = R.InvoiceID','R.ReceiptNo','RI.CompID',$comp_id,'RC',$this->request->getPost('ReceiptDate')),
	        		'InvoiceID' => $invoice_id,
	        		'PaidAmount' => $this->request->getPost('PaidAmount'),
	        		'ReceiptDate' => $this->request->getPost('ReceiptDate'),
	        		'PaymentModeID' => $this->request->getPost('PaymentModeID'),
	        		'AddedBy' => $this->userdata['ID'],
	        		'AddedDate' => date('Y-m-d H:i:s'),
	        	];

	        	$receipt_id = $this->finance_model->saveReceipt($receipt_data);
	        	release_document_number_lock($comp_id,'RC');

	        	$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Receipt Created Successfully!']);
	        	return $this->response->redirect(base_url('view-receipt-details/'.$receipt_id));
	        }
		}


		$data = [
			'invoice_id' => $invoice_id,
			'invoice_data' => $invoice_data,
			'invoice_receipt_data' => $invoice_receipt_data,
			'payment_modes' => $this->finance_model->fetchPaymentModes()
		];

		return default_view('\Modules\Finance\Views\create_receipt',$data);
	}

	public function viewReceiptDetails($receipt_id){
		$comp_id = $this->userdata['CompID'];
		$receipt_data = $this->finance_model->fetchReceiptData($receipt_id,$comp_id);
		if(empty($receipt_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}

		$data = [
			'receipt_id' => $receipt_id,
			'receipt_data' => $receipt_data
		];
		return default_view('\Modules\Finance\Views\view_receipt_details',$data);
	}

	public function downloadInvoice($invoice_id){
		$comp_id = $this->userdata['CompID'];
		$invoice_data = $this->finance_model->fetchInvoiceData($invoice_id,$comp_id);

		if(empty($invoice_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}

		$data = [
			'invoice_id' => $invoice_id,
			'comp_details' => $this->company_model->fetchCompDetails($comp_id),
			'invoice_data' => $invoice_data,
			'invoice_details_data' => $this->finance_model->fetchInvoiceDetails($invoice_id,$comp_id),
			'invoice_details_tax_data' => $this->finance_model->fetchInvoiceDetailsTaxData($invoice_id,$comp_id),
			'invoice_additional_charges_data' => $this->finance_model->fetchInvoiceAdditionalChargesData($invoice_id,$comp_id),
			'company_banking_details' => $this->company_model->fetchCompanyBankingDetails($comp_id),
			'deductibles' => $this->finance_model->fetchDeductiblesDetails($invoice_id,$comp_id),
			'place_of_supply' => gst_place_of_supply($invoice_data['ClientServiceTaxIdentificationNumber'] ?? '', $invoice_data['ClientBillingStateID'] ?? 0)
		];

		$html = view('\Modules\Finance\Views\download_invoice_details',$data);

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
		$pdf->SetFont('dejavusans', '', 8); // DejaVu has the rupee sign; the core helvetica font does not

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
		$pdf->Output($invoice_data['InvoiceNo'].'.pdf', 'D');
	}

	public function downloadReceipt($receipt_id){
		$comp_id = $this->userdata['CompID'];
		$receipt_data = $this->finance_model->fetchReceiptData($receipt_id,$comp_id);
		if(empty($receipt_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}

		$data = [
			'receipt_id' => $receipt_id,
			'receipt_data' => $receipt_data,
			'invoice_data' => $this->finance_model->fetchInvoiceData($receipt_data['InvoiceID'],$comp_id)
		];

		$html = view('\Modules\Finance\Views\download_receipt_details',$data);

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
		$pdf->SetFont('dejavusans', '', 10);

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
		$pdf->Output($receipt_data['ReceiptNo'].'.pdf', 'D');
	}

    public function deleteInvoice($invoice_id){
		$subscription_time_left = subscription_time_left();

        $comp_id = $this->userdata['CompID'];
		$invoice_data = $this->finance_model->fetchInvoiceData($invoice_id,$comp_id);

		if(empty($invoice_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}else{
			if($this->finance_model->countInvoiceReceipts($invoice_id,$comp_id) > 0){
				$this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'This invoice has receipts against it and cannot be deleted.']);
				return $this->response->redirect(base_url('manage-invoices'));
			}

			if($this->finance_model->countInvoiceCreditNotes($invoice_id,$comp_id) > 0){
				$this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'This invoice has credit notes against it and cannot be deleted.']);
				return $this->response->redirect(base_url('manage-invoices'));
			}

			$good_lines = $this->finance_model->fetchInvoiceGoodLines($invoice_id,$comp_id);

			if($this->finance_model->deleteInvoice($invoice_id,$comp_id,$this->userdata['ID']) > 0 && !empty($good_lines)){
				if(!$this->stock_model->restoreStockForDeletedInvoice($comp_id,$this->userdata['ID'],$good_lines)){
					$this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Invoice deleted, but restoring its stock failed. Please check the stock of the items on this invoice.']);
					return $this->response->redirect(base_url('manage-invoices'));
				}
			}

			$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Invoice deleted successfully!']);
			return $this->response->redirect(base_url('manage-invoices'));
		}
    }

    public function exportExcelInvoices(){

    	$subscription_time_left = subscription_time_left();

        $comp_id = $this->userdata['CompID'];
        $client_id = $this->request->getGet('ClientID');

        $filter = [
        	'ClientID' => $client_id,
        	'ProjectID' => $this->request->getGet('ProjectID'),
        	'CompanyGST' => $this->request->getGet('CompanyGST'),
        	'InvoiceDateFrom' => $this->request->getGet('InvoiceDateFrom'),
        	'InvoiceDateTo' => $this->request->getGet('InvoiceDateTo'),
        	'DueDateFrom' => $this->request->getGet('DueDateFrom'),
        	'amountFilter' => $this->request->getGet('amountFilter'),
        ];

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        $full_invoice_data = $this->finance_model->fetchFullInvoiceData($comp_id,$subscription_end_date,$filter);

        $headers = ['Invoice No','Your GSTIN','Invoice Date','Invoice Due Date','Project','Client','Client Tax Identifier','Client GSTIN','Particular','HSN','Price Per Unit','Qty','Taxes','Total Tax Percentage','Total taxable amount','Total Amount'];

        $php_spreadsheets = new Php_spreadsheets();
        $php_spreadsheets->export_excel($headers, $full_invoice_data);
    }
}