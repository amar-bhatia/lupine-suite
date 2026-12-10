<?php

namespace Modules\Finance\Controllers;

use TCPDF;

class Delivery_challan_controller extends \CodeIgniter\Controller {
	public function __construct(){
	    $this->session = \Config\Services::session();    
        $this->userdata = $this->session->get('user_data');

        $this->finance_model = new \Modules\Finance\Models\Finance_model();
        $this->company_model = new \Modules\Company\Models\Company_model();
        $this->client_model = new \Modules\Clients\Models\Client_model();
        $this->delivery_challan_model = new \Modules\Finance\Models\Delivery_challan_model();
        $this->purchase_order_model = new \Modules\Finance\Models\Purchase_order_model();

        $this->form_validation = \Config\Services::validation();
	}

    public function createDeliveryChallan(){
		$comp_id = $this->userdata['CompID'];
		$subscription_time_left = subscription_time_left();

        india_gst_normalize_post(); /* GST split (CGST+SGST / IGST) is decided here from the two states, never trusted from the browser */
        if(!empty($_POST)){ india_apply_item_cess_post($comp_id); } /* Cess comes from the item master, not the browser */
        if(!empty($_POST)){
        	$this->form_validation->setRule('ClientID', 'Client', 'required');
			$this->form_validation->setRule('CompanyAddress', 'Company Address', 'required');
			$this->form_validation->setRule('ClientContactNo', 'Contact No', 'numeric|min_length[8]|max_length[15]');
			$this->form_validation->setRule('DeliveryDate', 'Delivery Date', 'required');
			$this->form_validation->setRule('ClientBillingAddress', 'Billing Address', 'required');
			$this->form_validation->setRule('ClientShippingAddress', 'Shipping Address', 'required');
			
			if(!empty($_POST['DeliveryDate']) && strtotime($_POST['DeliveryDate'], date('Ymd')) < date('Ymd')){
			    $this->form_validation->setRule('DeliveryDate', 'Delivery Date', 'valid_email',['valid_email' => 'Delivery date should be greater than current date']);    
			}

			if(!empty($_POST['ChallanNo'])){
				$this->form_validation->setRule('ChallanNo', 'Invoice No', 'permit_empty|duplicateChallan');		
			}

			$this->form_validation->setRule('Particular.*', 'Particular', 'required');
			$this->form_validation->setRule('PricePerUnit.*', 'Price Per Unit', 'required|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Paid Amount should either be decimal or number.']);
			$this->form_validation->setRule('HSN.*', 'HSN/SAC', 'required');
			$this->form_validation->setRule('Discount.*', 'Discount', 'permit_empty|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Discount should either be decimal or number.']);

			if(!empty($_POST)){
				$particular_post_count = (!empty($_POST['Particular']))?count($_POST['Particular']):1;
				for($i=0;$i<$particular_post_count;$i++){
					$particular = $_POST['Particular'][$i];
					$particular_tax_key = $_POST['ParticularTaxKey'][$i];

					

					if($_POST['ItemType'][$i] == 'Good'){
						$this->form_validation->setRule('Quantity.'.$i, 'Quantity', 'required|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Quantity should either be decimal or number.']);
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
	        	$delivery_challan_data = [
	        		'ChallanNo' => ($this->request->getPost('ChallanNo'))?$this->request->getPost('ChallanNo'):null, /* blank = next consecutive number, generated just before the insert below */
	        		'PurchaseOrderNo' => ($this->request->getPost('PurchaseOrderNo'))?$this->request->getPost('PurchaseOrderNo'):null,
	        		'CompID' => $comp_id,
	        		'CompanyContactNumber' => $company_details['ContactNo'],
	        		'CompanyAddress' => $this->request->getPost('CompanyAddress'),
	        		'CompanyServiceTaxTypeID' => ($this->request->getPost('CompanyServiceTaxTypeID'))?$this->request->getPost('CompanyServiceTaxTypeID'):null,
	        		'CompanyServiceTaxIdentificationNumber' => ($this->request->getPost('CompanyServiceTaxIdentificationNumber'))?$this->request->getPost('CompanyServiceTaxIdentificationNumber'):null,
	        		'ClientID' => ($this->request->getPost('ClientID'))?$this->request->getPost('ClientID'):null,
	        		'ServiceTaxTypeID' => ($this->request->getPost('ServiceTaxTypeID'))?$this->request->getPost('ServiceTaxTypeID'):null,
	        		'ClientServiceTaxIdentificationNumber' => ($this->request->getPost('ClientServiceTaxIdentificationNumber'))?$this->request->getPost('ClientServiceTaxIdentificationNumber'):null,
	        		'ClientContactNo' => $this->request->getPost('ClientContactNo'),
	        		'DeliveryDate' => $this->request->getPost('DeliveryDate'),
	        		'ClientBillingCountryID' => $this->request->getPost('ClientBillingCountryID'),
	        		'ClientBillingStateID' => $this->request->getPost('ClientBillingStateID'),
	        		'ClientBillingAddress' => $this->request->getPost('ClientBillingAddress'),
	        		'ClientShippingAddress' => $this->request->getPost('ClientShippingAddress'),
	        		'CustomerNotes' => $this->request->getPost('CustomerNotes'),
	        		'TermsAndConditions' => ($this->request->getPost('TermsAndConditions'))?$this->request->getPost('TermsAndConditions'):null,
	        		'CreatedBy' => $this->userdata['ID'],
	        		'CreatedDate' => date('Y-m-d H:i:s')
	        	];

	        	if(empty($delivery_challan_data['ChallanNo'])){ $delivery_challan_data['ChallanNo'] = next_document_number(DELIVERY_CHALLAN,'ChallanNo','CompID',$comp_id,'DC',$delivery_challan_data['DeliveryDate']); }
	        	$delivery_challan_id = $this->delivery_challan_model->saveDeliveryChallan($delivery_challan_data);
	        	release_document_number_lock($comp_id,'DC');
	        	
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

	        		$total_tax_percentage = array_sum($_POST['TaxPercentage'][$particular_tax_key]);
	        		
	        		$delivery_challan_details_data = [
	        			'DeliveryChallanID' => $delivery_challan_id,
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

	        		$delivery_challan_detail_id = $this->delivery_challan_model->saveDeliveryChallanDetails($delivery_challan_details_data);

	        		$total_payable_amount += $delivery_challan_details_data['TotalAmount'];

	        		$tax_count = $_POST['Tax'][$particular_tax_key];
	        		if(!empty(array_filter($_POST['Tax'][$particular_tax_key]))){
						for($j=0;$j<count($tax_count);$j++){
							$delivery_challan_details_tax_data[] = [
				    			'DeliveryChallanDetailID' => $delivery_challan_detail_id,
				    			'Tax' => $_POST['Tax'][$particular_tax_key][$j],
				    			'TaxPercentage' => $_POST['TaxPercentage'][$particular_tax_key][$j],
				    		];
						}
	        		}
	        	}

	        	if(!empty($delivery_challan_details_tax_data)){
	    			$this->delivery_challan_model->saveDeliveryChallanDetailsTaxData($delivery_challan_details_tax_data);
	        	}

	        	

				$total_payable_amount = round($total_payable_amount,2);

				if(!empty(array_filter($_POST['AdditionalChargeType']))){
	        		$additional_charge_count = count(array_filter($_POST['AdditionalChargeType']));

					$total_additional_charge = 0;

					for($j=0;$j<$additional_charge_count;$j++){
						$delivery_challan_additional_charges_data[] = [
			    			'DeliveryChallanID' => $delivery_challan_id,
			    			'AdditionalChargeType' => $_POST['AdditionalChargeType'][$j],
			    			'AdditionalCharge' => $_POST['AdditionalCharge'][$j],
			    		];

			    		$total_additional_charge += (!empty($_POST['AdditionalCharge'][$j]))?$_POST['AdditionalCharge'][$j]:0;
					}

					$this->delivery_challan_model->saveDeliveryChallanAdditionalChargesData($delivery_challan_additional_charges_data);

					$total_payable_amount += $total_additional_charge;
	        	}

	        	$delivery_challan_payable_data = [
	        		'TotalPayableAmount' => $total_payable_amount
	        	];

	        	$this->delivery_challan_model->saveDeliveryChallan($delivery_challan_payable_data,$delivery_challan_id);

	        	$this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'Delivery Challan Created Successfully!']);
	        	
	        	return $this->response->redirect(base_url('view-challan-details/'.$delivery_challan_id));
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
			'items' => $item_model->fetchAllGoods($comp_id),
			'uom' => $item_model->fetchUOM($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
		];
		
		return default_view('\Modules\Finance\Views\create_delivery_challan',$data);
	}
	
	public function manageDeliveryChallans(){
		$finance_model = new \Modules\Finance\Models\Finance_model();
        $comp_id = $this->userdata['CompID'];
		$client_id = $this->request->getGet('client_id');

		$data = [
			'client_id' => $client_id,
			'company_service_tax_master' => $finance_model->fetchCompanyServiceTaxMasterData($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
		];

		return default_view('\Modules\Finance\Views\manage_delivery_challans',$data);
	}
	
	public function viewDeliveryChallanDetails($delivery_challan_id){
		$comp_id = $this->userdata['CompID'];
		$delivery_challan_data = $this->delivery_challan_model->fetchDeliveryChallanData($delivery_challan_id,$comp_id);

		if(empty($delivery_challan_data)){
			echo "Either the challan does not exist or does not belong to you.";
			exit;
		}

		$data = [
			'delivery_challan_id' => $delivery_challan_id,
			'delivery_challan_data' => $delivery_challan_data,
			'delivery_challan_details_data' => $this->delivery_challan_model->fetchDeliveryChallanDetails($delivery_challan_id,$comp_id),
			'delivery_challan_details_tax_data' => $this->delivery_challan_model->fetchDeliveryChallanDetailsTaxData($delivery_challan_id,$comp_id),
			'delivery_challan_additional_charges_data' => $this->delivery_challan_model->fetchDeliveryChallanAdditionalChargesData($delivery_challan_id,$comp_id),
			'company_banking_details' => $this->company_model->fetchCompanyBankingDetails($comp_id),
			'add_bel_global_js' => ['https://html2canvas.hertzen.com/dist/html2canvas.min.js',base_url('assets/js/finance.js')]
		];

		return default_view('\Modules\Finance\Views\view_delivery_challan_details',$data);
	}
	
	public function downloadDeliveryChallan($delivery_challan_id){
		$comp_id = $this->userdata['CompID'];
		$delivery_challan_data = $this->delivery_challan_model->fetchDeliveryChallanData($delivery_challan_id,$comp_id);

		if(empty($delivery_challan_data)){
			echo "Either the invoice does not exist or does not belong to you.";
			exit;
		}

		$data = [
			'delivery_challan_data' => $delivery_challan_data,
			'delivery_challan_details_data' => $this->delivery_challan_model->fetchDeliveryChallanDetails($delivery_challan_id,$comp_id),
			'delivery_challan_details_tax_data' => $this->delivery_challan_model->fetchDeliveryChallanDetailsTaxData($delivery_challan_id,$comp_id),
			'delivery_challan_additional_charges_data' => $this->delivery_challan_model->fetchDeliveryChallanAdditionalChargesData($delivery_challan_id,$comp_id),
			'company_banking_details' => $this->company_model->fetchCompanyBankingDetails($comp_id)
		];

		$html = view('\Modules\Finance\Views\download_delivery_challan_details',$data);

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
		$pdf->AddPage('P', 'A5');

		

		// print a block of text using Write()
		$pdf->writeHTML($html, true, false, true, false, '');

		// ---------------------------------------------------------

		//Close and output PDF document
		$pdf->Output($delivery_challan_data['ChallanNo'].'.pdf', 'D');
	}
	
	public function deleteDeliveryChallan($delivery_challan_id){

        if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page";
            exit;
        }
        
        $comp_id = $this->userdata['CompID'];

        $subscription_time_left = subscription_time_left();

        $delivery_challan_details = $this->delivery_challan_model->fetchDeliveryChallanDetails($delivery_challan_id,$comp_id);

        if(!empty($delivery_challan_details)){
            $this->delivery_challan_model->deleteDeliveryChallan($delivery_challan_id,$comp_id);
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Challan deleted successfully!']);
        }else{
            $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Either the challan Does not Exist or Does not Belong to You.']);
        }

        $this->response->redirect(base_url('manage-delivery-challans'));
    }
}