<?php

namespace Modules\Leads\Controllers;

use \TCPDF;

class Quotation_controller extends \CodeIgniter\Controller {

 	public function __construct()
   	{
        $this->session = \Config\Services::session();
		$this->userdata = $this->session->get('user_data');
        
        if(empty($this->userdata['ID'])){
            header('location:'.base_url().'login');
        	exit();
        }

        $this->lead_model = new \Modules\Leads\Models\Lead_model();
        $this->quotation_model = new \Modules\Leads\Models\Quotation_model();
		$this->user_model = new \Modules\Layouts\Models\User_model();
		$this->item_model = new \Modules\Inventory\Models\Item_model();
		$this->company_model = new \Modules\Company\Models\Company_model();

		$this->form_validation = \Config\Services::validation();
   	}

   	public function manageQuotations($lead_id){
   		$comp_id = $this->userdata['CompID'];
   		$lead_details = $this->lead_model->fetchLeadDetails($lead_id,$comp_id);
    	if(empty($lead_details)){
    		show_404();
    		exit;
    	}

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

    	$data = [
    		'lead_id' => $lead_id,
    		'lead_details' => $lead_details,
    		'quotation_list' => $this->quotation_model->fetchQuotationList($lead_id,$comp_id,$subscription_end_date)
    	];

   		return default_view('\Modules\Leads\Views\manage_quotations',$data);
   	}

   	public function saveQuotation($lead_id){
		$subscription_time_left = subscription_time_left();

        $comp_id = $this->userdata['CompID'];
   		$lead_details = $this->lead_model->fetchLeadDetails($lead_id,$comp_id);
    	if(empty($lead_details)){
    		echo "either the lead does not exist or does not belong to you.";
    		exit;
    	}

    	india_gst_normalize_post(); /* GST split (CGST+SGST / IGST) is decided here from the two states, never trusted from the browser */
    	if(!empty($_POST)){ india_apply_item_cess_post($comp_id); } /* Cess comes from the item master, not the browser */
    	if(!empty($_POST)){
			$particular_post_count = (!empty($_POST['Particular']))?count($_POST['Particular']):1;

			$validation_arr = [
				'CompBillingAddress' => [
					'rules' => 'required',
					'errors' => [
						'required' => 'Your billing address is required'
					]
				],
				'Particular.*' => [
					'rules' => 'required',
					'errors' => [
		                'required' => 'Particular field is required.',
		            ]
				],
				'HSN.*' => [
					'rules' => 'required',
					'errors' => [
		                'required' => 'HSN field is required.',
		            ]
				],
				'PricePerUnit.*' => [
					'rules' => 'required|regex_match[/^\d*[.]?\d+$/m]',
					'errors' => [
		                'required' => 'Price Per Unit field is required.',
		                'regex_match' => 'Price Per Unit should either be decimal or number.'
		            ]
				],
				'PricePerUnit.*' => [
					'rules' => 'required|regex_match[/^\d*[.]?\d+$/m]',
					'errors' => [
		                'required' => 'Price Per Unit field is required.',
		                'regex_match' => 'Price Per Unit should either be decimal or number.'
		            ]
				],
				'Tax.*' => [
					'rules' => 'required',
					'errors' => [
		                'required' => 'Tax Name field is required.',
		            ]
				],
				'TaxPercentage.*' => [
					'rules' => 'required|regex_match[/^\d*[.]?\d+$/m]',
					'errors' => [
		                'required' => 'Tax Percentage field is required.',
		                'regex_match' => 'Tax Rate should either be decimal or number.'
		            ]
				]
			];

			
			$particular_post_count = (!empty($_POST['Particular']))?count($_POST['Particular']):1;
			for($i=0;$i<$particular_post_count;$i++){
				if(!empty($_POST['ItemType']) && $_POST['ItemType'] == 'Good'){
					$validation_arr['Quantity.'.$i] = [
						'rules' => 'required|regex_match[/^\d*[.]?\d+$/m]',
						'errors' => [
							'required' => 'Quantity field is required.',
							'regex_match' => 'Quantity should either be decimal or number.'
						]
					];
				}
			}

			if(!empty($_POST['AdditionalChargeType']) && !empty(array_filter($_POST['AdditionalChargeType']))){
				$validation_arr['AdditionalChargeType.*'] = [
					'rules' => 'required',
				];

				$validation_arr['AdditionalCharge.*'] = [
					'rules' => 'required|regex_match[/^\d*[.]?\d+$/m]',
					'errors' => [
						'required' => 'Additional Charge field is required.',
						'regex_match' => 'Additional Charge should either be decimal or number.'
					]
				];
			}

			$this->form_validation->setRules($validation_arr);
		}
		
		if ($this->form_validation->withRequest($this->request)->run())
        {
        	$quotation_current_year = date('y');
        	$quotation_next_year = $quotation_current_year+1;
        	$quotation_year = $quotation_current_year.'-'.$quotation_next_year;
        	$quotation_random_no = substr(md5(date('YmdHis')), 0, 4);

        	$lead_quotation_data = [
        		'LeadID' => $lead_id,
        		'CompID' => $comp_id,
        		'CompBillingAddress' => $this->request->getPost('CompBillingAddress'),
        		'QuotationNo' => $quotation_random_no.'/'.$quotation_year,
        		'TermsAndConditions' => (!empty($this->request->getPost('TermsAndConditions')))?$this->request->getPost('TermsAndConditions'):null,
        		'Notes' => ($this->request->getPost('Notes'))?$this->request->getPost('Notes'):null,
        		'AddedBy' => $this->userdata['ID'],
        		'AddedDate' => date('Y-m-d H:i:s')
        	];

        	$lead_quotation_id = $this->quotation_model->saveQuotation($lead_quotation_data);

        	$total_payable_amount = 0;

        	for($i=0;$i<$particular_post_count;$i++){
        		$particular_tax_key = $_POST['ParticularTaxKey'][$i];

        		if(!empty($_POST['ItemType']) && $_POST['ItemType'] == 'Good'){
        			$total_amount = $_POST['Quantity'][$i] * $_POST['PricePerUnit'][$i];
        		}else{
        			$total_amount = $_POST['PricePerUnit'][$i];
        		}

        		$total_tax_percentage = array_sum($_POST['TaxPercentage'][$particular_tax_key]);
        		
        		$lead_quotation_details_data = [
        			'LeadQuotationID' => $lead_quotation_id,
        			'Particular' => $_POST['Particular'][$i],
        			'Quantity' => $_POST['Quantity'][$i],
        			'UOM' => (!empty($_POST['UOM'][$i]))?$_POST['UOM'][$i]:null,
        			'PricePerUnit' => $_POST['PricePerUnit'][$i],
        			'TotalTaxPercentage' => $total_tax_percentage,
        			'TotalAmount' => round($total_amount + ($total_amount) * $total_tax_percentage / 100,2, PHP_ROUND_HALF_DOWN),
        			'HSN' => $_POST['HSN'][$i]
        		];

        		$lead_quotation_detail_id = $this->quotation_model->saveQuotationDetails($lead_quotation_details_data);

        		$total_payable_amount += $lead_quotation_details_data['TotalAmount'];

        		$tax_count = $_POST['Tax'][$particular_tax_key];
				for($j=0;$j<count($tax_count);$j++){
					$lead_quotation_details_tax_data = [
		    			'LeadQuotationDetailID ' => $lead_quotation_detail_id,
		    			'Tax' => $_POST['Tax'][$particular_tax_key][$j],
		    			'TaxPercentage' => $_POST['TaxPercentage'][$particular_tax_key][$j],
		    		];

		    		
		    		$this->quotation_model->saveQuotationDetailsTaxData($lead_quotation_details_tax_data);
				}
        	}

        	if(!empty(array_filter($_POST['AdditionalChargeType']))){
        		$additional_charge_count = count(array_filter($_POST['AdditionalChargeType']));

				$total_additional_charge = 0;

				for($j=0;$j<$additional_charge_count;$j++){
					$lead_quotation_additional_charges_data[] = [
		    			'LeadQuotationID' => $lead_quotation_id,
		    			'AdditionalChargeType' => $_POST['AdditionalChargeType'][$j],
		    			'AdditionalCharge' => $_POST['AdditionalCharge'][$j],
		    		];

		    		$total_additional_charge += (!empty($_POST['AdditionalCharge'][$j]))?$_POST['AdditionalCharge'][$j]:0;
				}

				$this->quotation_model->saveQuotationAdditionalChargesData($lead_quotation_additional_charges_data);

				$total_payable_amount += $total_additional_charge;
        	}

        	$lead_quotation_payable_data = [
        		'TotalPayableAmount' => $total_payable_amount
        	];

        	$this->quotation_model->saveQuotation($lead_quotation_payable_data,$lead_quotation_id);

        	return redirect()->to(base_url('manage-quotations/'.$lead_id));
        }

    	$finance_model = new \Modules\Finance\Models\Finance_model();
    	$company_model = new \Modules\Company\Models\Company_model();

    	$data = [
    		'lead_id' => $lead_id,
    		'lead_details' => $lead_details,
    		'invoice_settings_details' => $finance_model->fetchInvoiceSettings($comp_id),
    		'company_service_tax_master' => $company_model->fetchCompanyServiceTaxes($comp_id),
    		'items' => $this->item_model->fetchAllItems($comp_id),
    		'uom' => $this->item_model->fetchUOM($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
    	];

   		return default_view('\Modules\Leads\Views\save_quotation',$data);
   	}

   	public function viewLeadQuotationDetails($lead_quotation_id){
   		$comp_id = $this->userdata['CompID'];
   		$lead_quotation_data = $this->quotation_model->fetchLeadQuotationData($lead_quotation_id,$comp_id);
   		
    	if(empty($lead_quotation_data)){
    		echo "Either the quotation does not exist or does not belong to you.";
    		exit;
    	}

    	$data = [
    		'lead_quotation_id' => $lead_quotation_id,
    		'company_details' => $this->company_model->fetchCompDetails($comp_id),
    		'lead_quotation_data' => $lead_quotation_data,
    		'lead_quotation_additional_charges' => $this->quotation_model->fetchLeadQuotationAdditionalChargesData($lead_quotation_id),
    		'lead_quotation_details' => $this->quotation_model->fetchLeadQuotationDetails($lead_quotation_id),
    		'add_bel_global_js' => ['https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/1.4.0/clipboard.min.js',base_url('assets/js/finance.js')]
    	];

   		return default_view('\Modules\Leads\Views\view_lead_quotation_details', $data);
   	}

   	public function downloadLeadQuotationPDF($lead_quotation_id){
   		$comp_id = $this->userdata['CompID'];
   		$lead_quotation_data = $this->quotation_model->fetchLeadQuotationData($lead_quotation_id,$comp_id);
   		
    	if(empty($lead_quotation_data)){
    		echo "Either the quotation does not exist or does not belong to you.";
    		exit;
    	}

    	$data = [
    		'company_details' => $this->company_model->fetchCompDetails($comp_id),
    		'lead_data' => $this->lead_model->fetchLeadDetails($lead_quotation_data['LeadID'],$comp_id),
    		'lead_quotation_data' => $lead_quotation_data,
    		'lead_quotation_additional_charges' => $this->quotation_model->fetchLeadQuotationAdditionalChargesData($lead_quotation_id),
    		'lead_quotation_details' => $this->quotation_model->fetchLeadQuotationDetails($lead_quotation_id)
    	];

   		$html = view('\Modules\Leads\Views\download_lead_quotation_details_pdf',$data);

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
		$pdf->writeHTML($html, true, false, true, false, 'D');

		// ---------------------------------------------------------
		//Close and output PDF document
		$this->response->setHeader("Content-Type", "application/pdf");
		$pdf->Output(str_replace('/', '_', $lead_quotation_data['QuotationNo'].'.pdf'), 'D');
   	}
}