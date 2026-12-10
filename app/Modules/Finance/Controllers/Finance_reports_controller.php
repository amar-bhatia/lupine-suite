<?php

namespace Modules\Finance\Controllers;

use \App\Libraries\Php_spreadsheets;

use TCPDF;

class Finance_reports_controller extends \CodeIgniter\Controller {
	public function __construct(){
		$this->session = \Config\Services::session();	
        $this->userdata = $this->session->get('user_data');

        $this->finance_model = new \Modules\Finance\Models\Finance_model();
        $this->finance_reports_model = new \Modules\Finance\Models\Finance_reports_model();
        $this->registered_user_model = new \Modules\Registered_users\Models\Registered_user_model();
	}

	public function financialReport(){
		$comp_id = $this->userdata['CompID'];
		$data = [
			'company_service_tax_master' => $this->finance_model->fetchCompanyServiceTaxMasterData($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
		];
		return default_view('\Modules\Finance\Views\financial_report',$data);
	}

	public function gstr(){
		$comp_id = $this->userdata['CompID'];
		$data = [
			'company_service_tax_master' => $this->finance_model->fetchCompanyServiceTaxMasterData($comp_id),
			'add_bel_global_js' => base_url('assets/js/finance.js')
		];
		return default_view('\Modules\Finance\Views\gstr',$data);
	}

	public function exportGSTR1Excel(){
		
		$subscription_time_left = subscription_time_left();

		$comp_id = $this->userdata['CompID'];

		$date_from = $this->request->getGet('DateFrom');
		$date_to = $this->request->getGet('DateTo');
		$gst_no = $this->request->getGet('CompanyGST');

		if(empty($gst_no)){
			$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Your GST No. is required']);
			return $this->response->redirect(base_url('gstr'));
			exit;
		}
		
		if(empty($date_from) || empty($date_to)){
			$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Invoice date from and invoice date to is required']);
			return $this->response->redirect(base_url('gstr'));
			exit;
		}else{
			
            $subscription_end_date = $this->userdata['SubscriptionEndDate'];

            $credit_note_model = new \Modules\Finance\Models\Credit_note_model();

			$filter = [
				'DateFrom' => $date_from,
				'DateTo' => $date_to,
				'CompanyGST' => $gst_no,
				'InvoiceType' => $this->request->getGet('InvoiceType'),
				'CreditNoteDateFrom' => $date_from,
        		'CreditNoteDateTo' => $date_to
			];

			$data['sheets'] = [
				[
					'sheet_title' => 'B2B',
					'headers' => ['Client Name','Client GST No.','HSN','Invoice No','Invoice Date','Invoice Value','Place of Supply','Reverse Charge','Applicable % of Tax Rate','Invoice Type','E-Commerce GSTIN','Rate','Taxable Value'],
					'data' => ($filter['InvoiceType'] != 'b2c')?$this->finance_reports_model->fetchFullGSTR1B2BReports($comp_id,$subscription_end_date,$filter):[]
				],
				[
					'sheet_title' => 'B2C',
					'headers' => ['Invoice No','HSN','Type','Place of Supply','Applicable % of Tax Rate','E-Commerce GSTIN','Rate','Taxable Value'],
					'data' => ($filter['InvoiceType'] != 'b2b')?$this->finance_reports_model->fetchFullGSTR1B2CReports($comp_id,$subscription_end_date,$filter):[]
				],
				[
					'sheet_title' => 'Credit Notes',
					'headers' => ['Client','Client GSTIN','Credit Note No','Credit Note Date','Original Invoice No','Particular','HSN/SAC','Qty','Price Per Unit','Taxable Amount','Taxes','Tax Amount','Total Amount','Payment Status','Reason'],
					'data' => $credit_note_model->fetchFullCreditNoteData($comp_id,$subscription_end_date,$filter)
				]
			];

	        $php_spreadsheets = new Php_spreadsheets();
	        $php_spreadsheets->export_excel([], $data);
		}
	}

	public function exportGSTR3BExcel(){
		$subscription_time_left = subscription_time_left();

		$comp_id = $this->userdata['CompID'];

		$date_from = $this->request->getGet('DateFrom');
		$date_to = $this->request->getGet('DateTo');
		$gst_no = $this->request->getGet('CompanyGST');

		if(empty($gst_no)){
			$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Your GST No. is required']);
			return $this->response->redirect(base_url('gstr'));
			exit;
		}
		
		if(empty($date_from) || empty($date_to)){
			$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Invoice date from and invoice date to is required']);
			return $this->response->redirect(base_url('gstr'));
			exit;
		}else{

			$fetched_comp_billing_details_via_gst = $this->finance_reports_model->fetchCompanyBillingDetailsViaGST($comp_id,$gst_no);

			if(empty($fetched_comp_billing_details_via_gst)){
				$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Either the GST No. does not belong to you or India is not billing country for the number you selected.']);
				return $this->response->redirect(base_url('gstr'));
				exit;
			}else{
	            $subscription_end_date = $this->userdata['SubscriptionEndDate'];
	            $filter = [
	            	'CompanyGST' => $gst_no,
	            	'DateFrom' => $date_from,
	            	'DateTo' => $date_to,
	            ];
				$gstr3b_local_sales_data = $this->finance_reports_model->fetchFullGSTR3BSalesReport($comp_id,$subscription_end_date,$filter);
				$gstr3b_international_sales_data = $this->finance_reports_model->fetchFullGSTR3BSalesReport($comp_id,$subscription_end_date,$filter,false);
				$gstr3b_local_expense_data = $this->finance_reports_model->fetchFullGSTR3BLocalExpensesReport($comp_id,$subscription_end_date,$filter);
				$gstr3b_local_debit_note_data = $this->finance_reports_model->fetchFullGSTR3BLocalDebitNoteReport($comp_id,$subscription_end_date,$filter);

				$all_other_itc_igst = 0;
				$all_other_itc_cgst = 0;
				$all_other_itc_sgst = 0;
				$all_other_itc_cess = 0;

				if(!empty($gstr3b_local_expense_data['IGST'])){
					$all_other_itc_igst = $gstr3b_local_expense_data['IGST'];
				}

				if(!empty($gstr3b_local_debit_note_data['IGSTTaxAmount'])){
					$all_other_itc_igst = $all_other_itc_igst - $gstr3b_local_debit_note_data['IGSTTaxAmount'];
				}

				if(!empty($gstr3b_local_expense_data['CGST'])){
					$all_other_itc_cgst = $gstr3b_local_expense_data['CGST'];
				}

				if(!empty($gstr3b_local_debit_note_data['CGSTTaxAmount'])){
					$all_other_itc_cgst = $all_other_itc_cgst - $gstr3b_local_debit_note_data['CGSTTaxAmount'];
				}

				if(!empty($gstr3b_local_expense_data['SGST'])){
					$all_other_itc_sgst = $gstr3b_local_expense_data['SGST'];
					
				}

				if(!empty($gstr3b_local_debit_note_data['SGSTTaxAmount'])){
					$all_other_itc_sgst = $all_other_itc_sgst - $gstr3b_local_debit_note_data['SGSTTaxAmount'];
				}

				if(!empty($gstr3b_local_expense_data['CESS'])){
					$all_other_itc_cess = $gstr3b_local_expense_data['CESS'];
					
				}

				if(!empty($gstr3b_local_debit_note_data['CESSAmount'])){
					$all_other_itc_cess = $all_other_itc_cess - $gstr3b_local_debit_note_data['CESSAmount'];
				}

				$gstr3b_international_expense_data = $this->finance_reports_model->fetchFullGSTR3BInternationalExpensesReport($comp_id,$subscription_end_date,$filter);

				$gstr3b_international_debit_note_data = $this->finance_reports_model->fetchFullGSTR3BInternationalDebitNoteReport($comp_id,$subscription_end_date,$filter);

				$international_expense_good_igst = 0;
				$international_expense_service_igst = 0;
				$international_expense_good_cess = 0;
				$international_expense_service_cess = 0;

				if(!empty($gstr3b_international_expense_data['IGST_good'])){
					$international_expense_good_igst = $gstr3b_international_expense_data['IGST_good'];
				}

				if(!empty($gstr3b_international_debit_note_data['IGSTTaxAmount_good'])){
					$international_expense_good_igst = $international_expense_good_igst - $gstr3b_international_debit_note_data['IGSTTaxAmount_good'];
				}

				if(!empty($gstr3b_international_expense_data['IGST_service'])){
					$international_expense_service_igst = $gstr3b_international_expense_data['IGST_service'];
				}

				if(!empty($gstr3b_international_debit_note_data['IGSTTaxAmount_service'])){
					$international_expense_service_igst = $international_expense_service_igst - $gstr3b_international_debit_note_data['IGSTTaxAmount_service'];
				}

				if(!empty($gstr3b_international_expense_data['CESS_good'])){
					$international_expense_good_cess = $gstr3b_international_expense_data['CESS_good'];
				}

				if(!empty($gstr3b_international_debit_note_data['CESSAmount_good'])){
					$international_expense_good_cess = $international_expense_good_cess - $gstr3b_international_debit_note_data['CESSAmount_good'];
				}

				if(!empty($gstr3b_international_expense_data['CESS_service'])){
					$international_expense_service_cess = $gstr3b_international_expense_data['CESS_service'];
				}

				if(!empty($gstr3b_international_debit_note_data['CESSAmount_service'])){
					$international_expense_service_cess = $international_expense_service_cess - $gstr3b_international_debit_note_data['CESSAmount_service'];
				}

				$gstr3b_rcm_data = $this->finance_reports_model->fetchFullGSTR3BRCMReport($comp_id,$subscription_end_date,$filter);

				$gstr3b_rcm_debit_note_data = $this->finance_reports_model->fetchFullGSTR3BRCMDebitNoteReport($comp_id,$subscription_end_date,$filter);

				$taxable_rcm_amount = 0;
				$rcm_igst = 0;
				$rcm_cgst = 0;
				$rcm_sgst = 0;
				$rcm_cess = 0;

				if(!empty($gstr3b_rcm_data['rcm_total'])){
					$taxable_rcm_amount = $gstr3b_rcm_data['rcm_total'];
				}

				if(!empty($gstr3b_rcm_debit_note_data['taxable_amount'])){
					$taxable_rcm_amount = $taxable_rcm_amount - $gstr3b_rcm_debit_note_data['taxable_amount'];
				}

				if(!empty($gstr3b_rcm_data['IGST'])){
					$rcm_igst = $gstr3b_rcm_data['IGST'];
				}

				if(!empty($gstr3b_rcm_debit_note_data['IGSTTaxAmount'])){
					$rcm_igst = $rcm_igst - $gstr3b_rcm_debit_note_data['IGSTTaxAmount'];
				}

				if(!empty($gstr3b_rcm_data['CGST'])){
					$rcm_cgst = $gstr3b_rcm_data['CGST'];
				}

				if(!empty($gstr3b_rcm_debit_note_data['CGSTTaxAmount'])){
					$rcm_cgst = $rcm_cgst - $gstr3b_rcm_debit_note_data['CGSTTaxAmount'];
				}

				if(!empty($gstr3b_rcm_data['SGST'])){
					$rcm_sgst = $gstr3b_rcm_data['SGST'];
				}

				if(!empty($gstr3b_rcm_debit_note_data['SGSTTaxAmount'])){
					$rcm_sgst = $rcm_sgst - $gstr3b_rcm_debit_note_data['SGSTTaxAmount'];
				}

				if(!empty($gstr3b_rcm_data['CESS'])){
					$rcm_cess = $gstr3b_rcm_data['CESS'];
				}

				if(!empty($gstr3b_rcm_debit_note_data['CESSAmount'])){
					$rcm_cess = $rcm_cess - $gstr3b_rcm_debit_note_data['CESSAmount'];
				}
				
				$php_spreadsheets = new Php_spreadsheets();
				
				$cell_values = [
					'B5' => $gst_no, // GST NO
					'F17' => $gstr3b_local_sales_data['TaxableAmount'], // Total Taxable Value (Local)
					'G17' => (!empty($gstr3b_local_sales_data['IGST']))?$gstr3b_local_sales_data['IGST']:'0', // SGST Value (Local)
					'H17' => (!empty($gstr3b_local_sales_data['CGST']))?$gstr3b_local_sales_data['CGST']:'0', // CGST Value (Local)
					'I17' => (!empty($gstr3b_local_sales_data['SGST']))?$gstr3b_local_sales_data['SGST']:'0', // SGST Value (Local)
					'J17' => (!empty($gstr3b_local_sales_data['CESS']))?$gstr3b_local_sales_data['CESS']:'0', // SGST Value (Local)
					'F18' => (!empty($gstr3b_international_sales_data['TaxableAmount']))?$gstr3b_international_sales_data['TaxableAmount']:'0', // Total Taxable Value (International)
					'G18' => (!empty($gstr3b_international_sales_data['IGST']))?$gstr3b_international_sales_data['IGST']:'0', // IGST Value (International)
					'J18' => (!empty($gstr3b_international_sales_data['CESS']))?$gstr3b_international_sales_data['CESS']:'0', // IGST Value (International),
					'F20' => (!empty($taxable_rcm_amount))?$taxable_rcm_amount:'0', // RCM Total Value (RCM),
					'G20' => (!empty($rcm_igst))?$rcm_igst:'0', // IGST Value (RCM),
					'H20' => (!empty($rcm_cgst))?$rcm_cgst:'0', // CGST Value (RCM),
					'I20' => (!empty($rcm_sgst))?$rcm_sgst:'0', // SGST Value (RCM),
					'J20' => (!empty($rcm_cess))?$rcm_cess:'0', // CESS Value (RCM),
					'G38' => (!empty($international_expense_good_igst))?$international_expense_good_igst:'0', // IGST EXPENSE Good Value (International),
					'J38' => (!empty($international_expense_good_cess))?$international_expense_good_cess:'0', // CESS EXPENSE Good Value (International),
					'G39' => (!empty($international_expense_service_igst))?$international_expense_service_igst:'0', // IGST EXPENSE Service Value (International),
					'J39' => (!empty($international_expense_service_cess))?$international_expense_service_cess:'0', // IGST EXPENSE Service Value (International),
					'G40' => (!empty($rcm_igst))?$rcm_igst:'0', // IGST Value (RCM),
					'H40' => (!empty($rcm_cgst))?$rcm_cgst:'0', // CGST Value (RCM),
					'I40' => (!empty($rcm_sgst))?$rcm_sgst:'0', // SGST Value (RCM),
					'J40' => (!empty($rcm_cess))?$rcm_cess:'0', // CESS Value (RCM),
					'G42' => (!empty($all_other_itc_igst))?$all_other_itc_igst:'0', // IGST EXPENSE Value (LOCAL),
					'H42' => (!empty($all_other_itc_cgst))?$all_other_itc_cgst:'0', // CGST EXPENSE Value (LOCAL),
					'I42' => (!empty($all_other_itc_sgst))?$all_other_itc_sgst:'0', // SGST EXPENSE Value (LOCAL)
					'J42' => (!empty($all_other_itc_cess))?$all_other_itc_cess:'0', // CESS EXPENSE Value (LOCAL)
				];

				$additional_rows = [];

				$comp_billing_state_id = $fetched_comp_billing_details_via_gst['BillingStateID'];

				$unregistered_interstate_supply = $this->finance_reports_model->fetchInterstateSupplies($subscription_end_date,$comp_id,$comp_billing_state_id,$filter,'unregistered');

				// echo "<pre>";
				// print_r($unregistered_interstate_supply);
				// exit;

				$registered_interstate_supply = $this->finance_reports_model->fetchInterstateSupplies($subscription_end_date,$comp_id,$comp_billing_state_id,$filter);


				if(!empty($registered_interstate_supply)){
					for($i=0;$i<2;$i++){
						if(!empty($registered_interstate_supply[$i])){
							$row_num = 31 +($i + 1);

							$cell_values['E'.$row_num] = $registered_interstate_supply[$i]['StateName'];
							$cell_values['G'.$row_num] = $registered_interstate_supply[$i]['taxable_value'];
							$cell_values['I'.$row_num] = $registered_interstate_supply[$i]['IGST'];

							unset($registered_interstate_supply[$i]);
						}
					}

					if(!empty($registered_interstate_supply)){
						$registered_interstate_supply = array_values($registered_interstate_supply);
						$registered_interstate_supply_arr = [
							'row' => '33',
							'merge_cells' => [
								'E:F',
								'G:H',
								'I:J'
							],
							'data' => $registered_interstate_supply
						];

						array_push($additional_rows,$registered_interstate_supply_arr);
					}
				}

				if(!empty($unregistered_interstate_supply)){
					for($i=0;$i<2;$i++){
						if(!empty($unregistered_interstate_supply[$i])){
							$row_num = 25 +($i + 1);

							$cell_values['E'.$row_num] = $unregistered_interstate_supply[$i]['StateName'];
							$cell_values['G'.$row_num] = $unregistered_interstate_supply[$i]['taxable_value'];
							$cell_values['I'.$row_num] = $unregistered_interstate_supply[$i]['IGST'];

							unset($unregistered_interstate_supply[$i]);
						}
					}

					if(!empty($unregistered_interstate_supply)){
						$unregistered_interstate_supply = array_values($unregistered_interstate_supply);
						$unregistered_interstate_supply_arr = [
							'row' => '27',
							'merge_cells' => [
								'E:F',
								'G:H',
								'I:J'
							],
							'data' => $unregistered_interstate_supply
						];

						array_push($additional_rows,$unregistered_interstate_supply_arr);
					}
				}

		        $php_spreadsheets->replace_excel_values("assets/samples/gstr-3b-sample.xlsx",$cell_values,$additional_rows);
			}
		}
	}
}

?>