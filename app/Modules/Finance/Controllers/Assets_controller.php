<?php

namespace Modules\Finance\Controllers;

use App\Libraries\Php_spreadsheets;

class Assets_controller extends \CodeIgniter\Controller {
	public function __construct(){
		$this->session = \Config\Services::session();
        $this->userdata = $this->session->get('user_data');

        $this->asset_model = new \Modules\Finance\Models\Assets_model();
        $this->finance_model = new \Modules\Finance\Models\Finance_model();
        $this->asset_class_model = new \Modules\Management\Models\Asset_class_model();
        $this->asset_type_model = new \Modules\Management\Models\Asset_type_model();
        $this->form_validation = \Config\Services::validation();
	}

	public function saveAsset($asset_id = 0, $link_from = 0, $parent_from = 0){
		$comp_id = $this->userdata['CompID'];
		$subscription_time_left = subscription_time_left();
        

        $posted_vendor_id = '';
        
        $asset_details = $this->asset_model->fetchAssetData($asset_id,$comp_id);

        if(!empty($asset_id) && empty($asset_details)){
            echo "Either the asset does not exist or does not belong to you.";
            exit;
        }

        /* Book <-> tax link. New entry made "from" another asset: the other Act, same purchase facts, linked on save.
           Existing linked entry: its Act is fixed (changing it would break the pair). */
        $link_source = null;
        $locked_act = '';
        if(!empty($link_from)){
            $link_source = $this->asset_model->fetchAssetData($link_from,$comp_id);
            if(empty($link_source)){
                echo "Either the asset does not exist or does not belong to you.";
                exit;
            }
            if(!empty($link_source['LinkedAssetID'])){
                $this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'This asset already has its matching entry under the other Act.']);
                return $this->response->redirect(base_url('manage-assets'));
            }
            if(!empty($link_source['ParentAssetID'])){
                $this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'A component is a book (Companies Act) split of its parent asset: make the tax entry for the parent asset instead.']);
                return $this->response->redirect(base_url('manage-assets'));
            }
            $locked_act = ((int)$link_source['AssetDepreciationActID'] === \App\Libraries\Depreciation::ACT_INCOME_TAX) ? \App\Libraries\Depreciation::ACT_COMPANIES : \App\Libraries\Depreciation::ACT_INCOME_TAX;
        }elseif(!empty($asset_details['LinkedAssetID'])){
            $locked_act = (int)$asset_details['AssetDepreciationActID'];
        }

        /* Component of a bigger asset (Schedule II: a significant part with a different life is depreciated on its own). Book only. */
        $parent_id = !empty($asset_details['ParentAssetID']) ? (int)$asset_details['ParentAssetID'] : (int)$parent_from;
        $parent_asset = null;
        if(!empty($parent_id)){
            $parent_asset = $this->asset_model->fetchAssetData($parent_id,$comp_id);
            if(empty($parent_asset) || (int)$parent_asset['AssetDepreciationActID'] !== \App\Libraries\Depreciation::ACT_COMPANIES || !empty($parent_asset['ParentAssetID']) || !empty($link_from)){
                $this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Components can only be carved out of a Companies Act asset that is not itself a component.']);
                return $this->response->redirect(base_url('manage-assets'));
            }
            if($locked_act === ''){ $locked_act = \App\Libraries\Depreciation::ACT_COMPANIES; }
        }
        if(!empty($asset_id) && empty($parent_id) && $this->asset_model->fetchComponentCost($asset_id,$comp_id) > 0){ $has_components = true; }else{ $has_components = false; }

        if($locked_act !== '' && !empty($_POST)){ $_POST['AssetDepreciationActID'] = $locked_act; }   /* the Act of a linked entry cannot be changed from the browser */

        if(!empty($_POST)){
            $posted_vendor_id = $this->request->getPost('VendorID');
            $asset_depreciation_act_id = ($locked_act !== '') ? $locked_act : $this->request->getPost('AssetDepreciationActID');
            
            $this->form_validation->setRule('AssetName', 'Asset Name', 'required');
            $this->form_validation->setRule('AssetClassID', 'Asset Class', 'required');
            $this->form_validation->setRule('AssetTypeID', 'Asset Type', 'required');
            $this->form_validation->setRule('AssetCode', 'Asset Code', 'required');
            $this->form_validation->setRule('AssetLocation', 'Asset Location', 'required');
            $this->form_validation->setRule('VendorID', 'Vendor', 'required');
            $this->form_validation->setRule('InvoiceDate', 'Invoice Date', 'required');
            $this->form_validation->setRule('TotalInvoiceAmt', 'Total Invoice Amount', 'required|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Total Invoice Amount should either be decimal or number.']);
            
            $this->form_validation->setRule('AssetDepreciationActID', 'Depreciation Under (Act)', 'required|in_list[1,2]');

            if($asset_depreciation_act_id != '1'){
                $this->form_validation->setRule('AssetDepreciationMethodID', 'Depreciation Method', 'required|in_list[1,2]');
            }

            $this->form_validation->setRule('PutToUseDate', 'Date put to use', 'permit_empty|valid_date[Y-m-d]');
            $this->form_validation->setRule('ResidualPercentage', 'Residual value', 'permit_empty|numeric|greater_than_equal_to[0]|less_than_equal_to[5]',['less_than_equal_to' => 'Schedule II allows a residual value of at most 5% of cost.']);
            $this->form_validation->setRule('UsefulLife', 'Useful life', 'permit_empty|numeric|greater_than[0]|less_than_equal_to[100]');
            $this->form_validation->setRule('CashPaidAmount', 'Cash paid', 'permit_empty|numeric|greater_than_equal_to[0]');

            $this->form_validation->setRule('BusinessUsePercent', 'Business use', 'permit_empty|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',['less_than_equal_to' => 'Business use is a percentage from 0 to 100.']);
            $this->form_validation->setRule('Quantity', 'Quantity', 'permit_empty|numeric|greater_than[0]');
            $this->form_validation->setRule('SerialNumber', 'Serial number', 'permit_empty|max_length[100]');
            $this->form_validation->setRule('Custodian', 'Custodian', 'permit_empty|max_length[100]');
            $this->form_validation->setRule('TitleDetails', 'Title / registration details', 'permit_empty|max_length[255]');

            if(!empty($_POST['PutToUseDate']) && !empty($_POST['InvoiceDate']) && $_POST['PutToUseDate'] < $_POST['InvoiceDate']){
                $this->form_validation->setRule('PutToUseDate', 'Date put to use', 'valid_email',['valid_email' => 'The date put to use cannot be before the invoice date.']);
            }

            $usable_asset_type = $this->asset_type_model->fetchUsableAssetType($this->request->getPost('AssetTypeID'),$comp_id);
            if(empty($usable_asset_type)){
                $this->form_validation->setRule('AssetTypeID', 'Asset Type', 'valid_email',['valid_email' => 'Please select a valid asset type.']);
            }else{
                $is_depreciable_type = (!isset($usable_asset_type['IsDepreciable']) || (int)$usable_asset_type['IsDepreciable'] === 1);
                if(!$is_depreciable_type && (string)$asset_depreciation_act_id === '1'){
                    $this->form_validation->setRule('AssetTypeID', 'Asset Type', 'valid_email',['valid_email' => 'Land is not depreciable under the Income Tax Act: it needs no tax entry (the cost goes into capital gains on sale).']);
                }
                if($is_depreciable_type && (string)$asset_depreciation_act_id === '2' && (float)$this->request->getPost('UsefulLife') <= 0 && (float)($usable_asset_type['UsefulLife'] ?? 0) <= 0){
                    $this->form_validation->setRule('UsefulLife', 'Useful life', 'valid_email',['valid_email' => 'Enter the useful life in years (this asset type has no fixed life in Schedule II, e.g. leasehold land: the lease term).']);
                }
            }

            if(!empty($asset_id) && !empty($asset_details) && (string)$asset_depreciation_act_id !== (string)$asset_details['AssetDepreciationActID'] && $this->asset_model->countEvents($asset_id,$comp_id) > 0){
                $this->form_validation->setRule('AssetDepreciationActID', 'Depreciation Under (Act)', 'valid_email',['valid_email' => 'This asset already has history (additions, disposal, ...) under its Act; the Act cannot be changed.']);
            }

            if($parent_asset !== null){
                $others = $this->asset_model->fetchComponentCost($parent_id,$comp_id,$asset_id);
                if((float)$this->request->getPost('TotalInvoiceAmt') + $others > (float)$parent_asset['TotalInvoiceAmt'] + 0.004){
                    $this->form_validation->setRule('TotalInvoiceAmt', 'Total Invoice Amount', 'valid_email',['valid_email' => 'The components together (Rs '.number_format($others + (float)$this->request->getPost('TotalInvoiceAmt'),2).') cannot cost more than the asset they are carved out of (Rs '.number_format((float)$parent_asset['TotalInvoiceAmt'],2).').']);
                }
            }
            if($has_components && (float)$this->request->getPost('TotalInvoiceAmt') < $this->asset_model->fetchComponentCost($asset_id,$comp_id) - 0.004){
                $this->form_validation->setRule('TotalInvoiceAmt', 'Total Invoice Amount', 'valid_email',['valid_email' => 'The cost cannot be less than the components already carved out of this asset (Rs '.number_format($this->asset_model->fetchComponentCost($asset_id,$comp_id),2).').']);
            }
            
            if(!empty($_FILES['InvoiceFilePath']['name'])){
                if($_FILES['InvoiceFilePath']['size'] == 0){
                    $this->form_validation->setRule('InvoiceFilePath', 'Attached Document Path', 'required',['required' => 'Invalid file with 0 bytes.']);
                }
                
                $file_extensions = ['png','jpg','jpeg','jfif','pdf'];
                $ext = pathinfo($_FILES['InvoiceFilePath']['name'], PATHINFO_EXTENSION);
                if(!in_array(strtolower($ext),$file_extensions)){
                    $this->form_validation->setRule('InvoiceFilePath', 'Invoice File Path', 'required',['required' => 'Invalid file extension.']);
                }
                
                if($_FILES['InvoiceFilePath']['size'] > 2097152){
                    $this->form_validation->setRule('InvoiceFilePath', 'Attached Document Path', 'required',['required' => 'File size should be maximum of 2MB.']);
                }
            }

            if ($this->form_validation->withRequest($this->request)->run())
            {
                $asset_type_id = $this->request->getPost('AssetTypeID');
                $it_rate_row = $this->asset_type_model->fetchAssetTypeDepreciationRate($asset_type_id,\App\Libraries\Depreciation::METHOD_WDV);

                /* What is saved is what the depreciation engine allows for this Act and asset type, not what the browser sent. */
                $resolved = \App\Libraries\Depreciation::resolve([
                    'act_id' => $asset_depreciation_act_id,
                    'method' => $this->request->getPost('AssetDepreciationMethodID'),
                    'life' => $this->request->getPost('UsefulLife'),
                    'residual_pct' => $this->request->getPost('ResidualPercentage'),
                    'shift' => $this->request->getPost('ShiftType'),
                    'additional' => $this->request->getPost('AdditionalDepreciation'),
                    'cash_paid' => $this->request->getPost('CashPaidAmount'),
                    'cost' => $this->request->getPost('TotalInvoiceAmt'),
                ], $usable_asset_type, $it_rate_row['RateOfDepreciation'] ?? 0);

                if(isset($usable_asset_type['IsDepreciable']) && (int)$usable_asset_type['IsDepreciable'] === 0){
                    /* land: nothing to depreciate */
                    $resolved = ['act_id' => \App\Libraries\Depreciation::ACT_COMPANIES, 'method' => \App\Libraries\Depreciation::METHOD_SLM, 'rate' => 0, 'life' => null, 'residual_pct' => 0, 'shift' => 'Single', 'additional' => 0, 'cash_paid' => 0];
                }

                $invoice_date = $this->request->getPost('InvoiceDate');
                $is_cwip = $this->request->getPost('IsCWIP') ? 1 : 0;

                $asset_data = [
                    'CompID' => $comp_id,
                    'ServiceTaxIdentificationNumber' => $this->request->getPost('ServiceTaxIdentificationNumber'),
                    'AssetName' => $this->request->getPost('AssetName'),
                    'AssetClassID' => $usable_asset_type['AssetClassID'],
                    'AssetTypeID' => $asset_type_id,
                    'AssetCode' => $this->request->getPost('AssetCode'),
                    'AssetLocation' => $this->request->getPost('AssetLocation'),
                    'VendorID' => $posted_vendor_id,
                    'VendorServiceTaxIdentificationNumber' => $this->request->getPost('VendorServiceTaxIdentificationNumber'),
                    'InvoiceDate' => $invoice_date,
                    'IsCWIP' => $is_cwip,
                    'PutToUseDate' => $is_cwip ? null : ($this->request->getPost('PutToUseDate') ?: $invoice_date),
                    'Quantity' => $this->request->getPost('Quantity') !== '' && $this->request->getPost('Quantity') !== null ? $this->request->getPost('Quantity') : 1,
                    'SerialNumber' => trim((string)$this->request->getPost('SerialNumber')) ?: null,
                    'Custodian' => trim((string)$this->request->getPost('Custodian')) ?: null,
                    'TitleDetails' => trim((string)$this->request->getPost('TitleDetails')) ?: null,
                    'TotalInvoiceAmt' => $this->request->getPost('TotalInvoiceAmt'),
                    'AssetDepreciationActID' => $resolved['act_id'],
                    'AssetDepreciationMethodID' => $resolved['method'],
                    'DepreciationPercentage' => $resolved['rate'],
                    'UsefulLife' => $resolved['life'],
                    'ResidualPercentage' => $resolved['residual_pct'],
                    'ShiftType' => $resolved['shift'],
                    'AdditionalDepreciation' => $resolved['additional'],
                    'CashPaidAmount' => $resolved['cash_paid'],
                    /* sec 38(2): only the Income Tax Act entry carries a personal-use share */
                    'BusinessUsePercent' => ((int)$resolved['act_id'] === \App\Libraries\Depreciation::ACT_INCOME_TAX && $this->request->getPost('BusinessUsePercent') !== '' && $this->request->getPost('BusinessUsePercent') !== null) ? $this->request->getPost('BusinessUsePercent') : 100,
                ];

                if(empty($asset_id)){
                    if($parent_asset !== null){ $asset_data['ParentAssetID'] = $parent_id; }
                    $asset_data['AddedByRegisteredUserID'] = $this->userdata['ID'];
                    $asset_data['AddedByRegisteredUserDate'] = date('Y-m-d H:i:s');
                }else{
                    $asset_data['UpdatedByRegisteredUserID'] = $this->userdata['ID'];
                    $asset_data['UpdatedByRegisteredUserDate'] = date('Y-m-d H:i:s');
                }
                
                $upload_error = '';

                if(!empty($_FILES['InvoiceFilePath']['name'])){
                    $asset_invoice_uploaded_data = upload_file('client-documents',$_FILES['InvoiceFilePath']);

                    if(!empty($asset_invoice_uploaded_data['status']) && !empty($asset_invoice_uploaded_data['data']['bucket_path'][0])){
                        delete_media_file($asset_details['InvoiceFilePath'] ?? '');
                        $asset_data['InvoiceFilePath'] = $asset_invoice_uploaded_data['data']['bucket_path'][0];
                    }else{
                        $upload_error = $asset_invoice_uploaded_data['msg'] ?? 'The invoice file could not be uploaded.';
                    }
                }
                
                if($link_source !== null && empty($asset_data['InvoiceFilePath']) && !empty($link_source['InvoiceFilePath'])){
                    $asset_data['InvoiceFilePath'] = $link_source['InvoiceFilePath'];   /* same invoice, same file */
                }

                $is_new_asset = empty($asset_id);
                $asset_id = $this->asset_model->saveAsset($asset_data, $asset_id);

                if($link_source !== null){
                    $this->asset_model->linkAssets($asset_id,$link_from,$comp_id);
                }elseif(!empty($asset_details['LinkedAssetID'])){
                    /* the purchase facts are the same under both Acts: keep the partner in step */
                    $shared = [
                        'ServiceTaxIdentificationNumber' => $asset_data['ServiceTaxIdentificationNumber'],
                        'AssetName' => $asset_data['AssetName'],
                        'AssetCode' => $asset_data['AssetCode'],
                        'AssetLocation' => $asset_data['AssetLocation'],
                        'VendorID' => $asset_data['VendorID'],
                        'VendorServiceTaxIdentificationNumber' => $asset_data['VendorServiceTaxIdentificationNumber'],
                        'InvoiceDate' => $asset_data['InvoiceDate'],
                        'IsCWIP' => $asset_data['IsCWIP'],
                        'PutToUseDate' => $asset_data['PutToUseDate'],
                        'TotalInvoiceAmt' => $asset_data['TotalInvoiceAmt'],
                    ];
                    if(isset($asset_data['InvoiceFilePath'])){ $shared['InvoiceFilePath'] = $asset_data['InvoiceFilePath']; }
                    $this->asset_model->syncLinkedAsset($asset_id,$comp_id,$shared);
                }
                
                if(!empty($_POST['TaxPercentage'])){
                    for($i=0;$i<count($_POST['Tax']);$i++){
                        if(!empty($_POST['Tax'][$i]) && !empty($_POST['TaxPercentage'][$i])){
                            $asset_tax_data = [
                                'AssetID' => $asset_id,
                                'Tax' => $_POST['Tax'][$i],
                                'TaxPercentage' => (!empty($_POST['TaxPercentage'][$i]))?$_POST['TaxPercentage'][$i]:'0',
                            ];

                            $asset_tax_data_arr[] = $asset_tax_data;
                        }
                    }

                    if(!empty($asset_tax_data_arr)){
                        $this->asset_model->saveAssetTaxesBulk($asset_tax_data_arr);
                    }
                }

                if(!empty($upload_error)){
                    $this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Asset saved, but the invoice file was not uploaded: '.$upload_error]);
                }else{
                    $this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'Asset Saved Successfully!']);
                }
                
                if($is_new_asset && $link_source === null && $this->request->getPost('CreateLinkedEntry')){
                    return $this->response->redirect(base_url('add-linked-asset/'.$asset_id));   /* straight on to the matching entry */
                }

                return $this->response->redirect(base_url('manage-assets'));
            }
        }

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        $vendor_model = new \Modules\Vendors\Models\Vendor_model();

        if(!empty($asset_details)){
            foreach ($asset_details as $form_key => $form_value) {
                if(empty($_POST[$form_key])){
                    $_POST[$form_key] = $form_value;
                }
            }
            
            $asset_tax_details = $this->asset_model->fetchAssetTaxesDataViaAssetID($asset_id,$comp_id);

            for($i=0; $i <count($asset_tax_details) ; $i++) { 
                foreach ($asset_tax_details[$i] as $form_key => $form_value) {
                    if(empty($_POST[$form_key][$i])){
                        $_POST[$form_key][$i] = $form_value;
                    }
                }                  
            }
        }

        if($link_source !== null && empty($_POST)){
            foreach(['ServiceTaxIdentificationNumber','AssetName','AssetCode','AssetLocation','VendorID','VendorServiceTaxIdentificationNumber','InvoiceDate','PutToUseDate','TotalInvoiceAmt'] as $shared_key){
                $_POST[$shared_key] = $link_source[$shared_key] ?? '';
            }
            $_POST['AssetDepreciationActID'] = $locked_act;
            $posted_vendor_id = $link_source['VendorID'];
        }

        if($parent_asset !== null && empty($asset_id) && empty($_POST)){
            foreach(['ServiceTaxIdentificationNumber','AssetLocation','VendorID','VendorServiceTaxIdentificationNumber','InvoiceDate','PutToUseDate','Custodian'] as $shared_key){
                $_POST[$shared_key] = $parent_asset[$shared_key] ?? '';
            }
            $_POST['AssetDepreciationActID'] = \App\Libraries\Depreciation::ACT_COMPANIES;
            $posted_vendor_id = $parent_asset['VendorID'];
        }

        $data = [
        	'parent_asset' => $parent_asset,
        	'parent_id' => $parent_id,
        	'parent_room' => ($parent_asset !== null) ? round((float)$parent_asset['TotalInvoiceAmt'] - $this->asset_model->fetchComponentCost($parent_id,$comp_id,$asset_id),2) : null,
        	'link_source' => $link_source,
        	'linked_asset' => (!empty($asset_id)) ? $this->asset_model->fetchLinkedAsset($asset_id,$comp_id) : null,
        	'locked_act' => $locked_act,
        	'asset_id' => $asset_id,
        	'company_service_tax_master' => $this->finance_model->fetchCompanyServiceTaxMasterData($comp_id),
        	'vendors' => $vendor_model->fetchVendors($comp_id,$subscription_end_date,30,0,[],false,$posted_vendor_id),
        	'asset_depreciation_acts' => $this->asset_model->fetchAssetDepreciationActs('101'),
        	'asset_depreciation_methods' => $this->asset_model->fetchAssetDepreciationMethods(),
            'add_bel_global_js' => [base_url('assets/js/finance.js'),base_url('assets/js/management.js')]
        ];

        return default_view('\Modules\Finance\Views\save_asset',$data);
	}

	/* ================================================================================================
	   Shared helpers for the asset screens and reports. All figures come from App\Libraries\Asset_engine.
	   ================================================================================================ */

	private function engineData($comp_id){
		return [$this->asset_model->fetchAssetsForDepreciation($comp_id), $this->asset_model->fetchEventsByAsset($comp_id), $this->asset_model->fetchSettings($comp_id)];
	}

	private function isBook(array $a){ return (int)$a['AssetDepreciationActID'] === \App\Libraries\Depreciation::ACT_COMPANIES; }

	/* Book ledgers of every Companies Act asset up to financial year $to_fy: [AssetID => rows]. */
	private function bookLedgers(array $assets, array $events, array $settings, $to_fy){
		$out = [];
		foreach($assets as $a){
			if(!$this->isBook($a)){ continue; }
			$out[(int)$a['AssetID']] = \App\Libraries\Asset_engine::bookLedger($a, $events[(int)$a['AssetID']] ?? [], ['to_fy' => $to_fy, 'low_value_limit' => (float)$settings['LowValueLimit']]);
		}
		return $out;
	}

	/* Income Tax Act assets that have been put to use, and the block engine's result up to $to_fy. */
	private function taxBlocks(array $assets, array $events, array $settings, $to_fy){
		$tax_assets = [];
		foreach($assets as $a){ if(!$this->isBook($a) && !empty($a['PutToUseDate'])){ $tax_assets[] = $a; } }
		return [\App\Libraries\Asset_engine::taxBlocks($tax_assets, $events, $settings, $to_fy), $tax_assets];
	}

	/* First financial year in which anything happened to any asset. */
	private function firstFy(array $assets, array $events){
		$first = \App\Libraries\Depreciation::fyStartYear(date('Y-m-d'));
		foreach($assets as $a){ $d = !empty($a['PutToUseDate']) ? $a['PutToUseDate'] : $a['InvoiceDate']; if(!empty($d)){ $first = min($first, \App\Libraries\Depreciation::fyStartYear($d)); } }
		foreach($events as $evs){ foreach($evs as $e){ $first = min($first, \App\Libraries\Depreciation::fyStartYear($e['EventDate'])); } }
		return $first;
	}

	private function pickFy($first_fy, $current_fy){
		$fy = (int)$this->request->getGet('fy');
		return ($fy < $first_fy || $fy > $current_fy) ? $current_fy : $fy;
	}

	private function fyOptions($first_fy, $current_fy){
		$o = [];
		for($y = $current_fy; $y >= $first_fy; $y--){ $o[] = $y; }
		return $o;
	}

	private function csvResponse(array $rows, $filename){
		$out = fopen('php://temp','r+');
		foreach($rows as $r){ fputcsv($out,$r); }
		rewind($out);
		$csv = stream_get_contents($out);
		fclose($out);
		return $this->response->setHeader('Content-Type','text/csv; charset=UTF-8')
		                      ->setHeader('Content-Disposition','attachment; filename="'.$filename.'"')
		                      ->setBody("\xEF\xBB\xBF".$csv);
	}

	private function flashBack($status, $msg, $url){
		$this->session->setFlashdata('flashmsg',['status' => $status, 'msg' => $msg]);
		return $this->response->redirect(base_url($url));
	}

	private function validDate($d){
		return (is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/',$d) && strtotime($d) !== false && date('Y-m-d',strtotime($d)) === $d);
	}

	/* ================================================================================================
	   ASSET CARD: one asset with its whole life under the Act it was entered for, and what can be done to it.
	   ================================================================================================ */
	public function assetCard($asset_id){
		$comp_id = $this->userdata['CompID'];
		$found = $this->asset_model->fetchAssetsForDepreciation($comp_id,$asset_id);
		if(empty($found)){
			echo "Either the asset does not exist or does not belong to you.";
			exit;
		}

		$asset = $found[0];
		$settings = $this->asset_model->fetchSettings($comp_id);
		$events = $this->asset_model->fetchEventsByAsset($comp_id,$asset_id)[(int)$asset_id] ?? [];
		$current_fy = \App\Libraries\Depreciation::fyStartYear(date('Y-m-d'));
		$is_book = $this->isBook($asset);

		$disposal = null;
		foreach($events as $e){ if($e['EventType'] === \App\Libraries\Asset_engine::EV_DISPOSAL){ $disposal = $e; } }

		$ledger = [];
		$block_rows = [];
		$tax_schedule = [];
		if($is_book){
			$first = !empty($asset['PutToUseDate']) ? \App\Libraries\Depreciation::fyStartYear($asset['PutToUseDate']) : $current_fy;
			$horizon = max($current_fy, $first + (int)ceil((float)$asset['UsefulLife']) + 1);
			$horizon = min($horizon, $first + 60);
			$ledger = \App\Libraries\Asset_engine::bookLedger($asset, $events, ['to_fy' => $horizon, 'low_value_limit' => (float)$settings['LowValueLimit']]);
			while(count($ledger) > 1){      /* drop the flat tail after the asset is fully written down or gone */
				$l = end($ledger);
				if($l['fy_start'] > $current_fy && (float)$l['dep_charge'] == 0.0 && empty($l['notes']) && $l['status'] !== 'CWIP'){ array_pop($ledger); } else { break; }
			}
		}elseif(!empty($asset['PutToUseDate'])){
			list($assets, $all_events, $settings) = $this->engineData($comp_id);
			list($tax, $tax_assets) = $this->taxBlocks($assets, $all_events, $settings, $current_fy);
			$key = (int)$asset['AssetClassID'].'|'.number_format((float)$asset['DepreciationPercentage'],2,'.','');
			foreach($tax['blocks'] as $fy => $lines){ if(isset($lines[$key])){ $block_rows[$fy] = $lines[$key]; } }
			$tax_schedule = \App\Libraries\Depreciation::scheduleForAsset($asset, 30);
		}

		return default_view('\Modules\Finance\Views\asset_card',[
			'asset' => $asset,
			'is_book' => $is_book,
			'events' => $events,
			'disposal' => $disposal,
			'ledger' => $ledger,
			'block_rows' => $block_rows,
			'tax_schedule' => $tax_schedule,
			'verifications' => $this->asset_model->fetchVerifications($asset_id,$comp_id),
			'components' => $this->asset_model->fetchComponents($asset_id,$comp_id),
			'parent' => !empty($asset['ParentAssetID']) ? $this->asset_model->fetchAssetData($asset['ParentAssetID'],$comp_id) : null,
			'linked_asset' => $this->asset_model->fetchLinkedAsset($asset_id,$comp_id),
			'event_types' => $is_book ? \App\Libraries\Asset_engine::eventTypes() : array_intersect_key(\App\Libraries\Asset_engine::eventTypes(), array_flip([\App\Libraries\Asset_engine::EV_CAPEX,\App\Libraries\Asset_engine::EV_DISPOSAL,\App\Libraries\Asset_engine::EV_OPENING])),
			'asset_depreciation_methods' => $this->asset_model->fetchAssetDepreciationMethods(),
			'settings' => $settings,
			'current_fy' => $current_fy,
			'is_admin' => ($this->userdata['Privilege'] == 'Admin'),
		]);
	}

	/* Capitalise a capital-work-in-progress asset: it starts depreciating from the date given. */
	public function capitaliseAsset($asset_id){
		$comp_id = $this->userdata['CompID'];
		$asset = $this->asset_model->fetchAssetData($asset_id,$comp_id);
		$back = 'asset/'.(int)$asset_id;
		if(empty($asset)){ return $this->flashBack(false,'Either the asset does not exist or does not belong to you.','manage-assets'); }
		if(empty($asset['IsCWIP'])){ return $this->flashBack(false,'This asset is already in use.',$back); }

		$date = (string)$this->request->getPost('PutToUseDate');
		if(!$this->validDate($date) || $date < $asset['InvoiceDate'] || $date > date('Y-m-d')){
			return $this->flashBack(false,'Enter the date the asset was put to use: not before its invoice date and not in the future.',$back);
		}

		$update = ['IsCWIP' => 0, 'PutToUseDate' => $date, 'UpdatedByRegisteredUserID' => $this->userdata['ID'], 'UpdatedByRegisteredUserDate' => date('Y-m-d H:i:s')];
		$db = \Config\Database::connect();
		$db->transStart();
		$this->asset_model->updateAsset($asset_id,$comp_id,$update);
		if(!empty($asset['LinkedAssetID'])){ $this->asset_model->updateAsset($asset['LinkedAssetID'],$comp_id,['IsCWIP' => 0, 'PutToUseDate' => $date]); }
		$db->transComplete();

		return $this->flashBack(true,'Asset capitalised: depreciation starts on '.date('d-m-Y',strtotime($date)).'.',$back);
	}

	/* ================================================================================================
	   EVENTS: addition, revaluation, impairment, life revision, opening balance, disposal
	   ================================================================================================ */
	public function saveEvent($asset_id){
		$comp_id = $this->userdata['CompID'];
		$found = $this->asset_model->fetchAssetsForDepreciation($comp_id,$asset_id);
		if(empty($found)){ return $this->flashBack(false,'Either the asset does not exist or does not belong to you.','manage-assets'); }
		$asset = $found[0];
		$back = 'asset/'.(int)$asset_id;
		if(empty($_POST)){ return $this->response->redirect(base_url($back)); }

		$E = '\App\Libraries\Asset_engine';
		$is_book = $this->isBook($asset);
		$allowed = $is_book ? array_keys($E::eventTypes()) : [$E::EV_CAPEX,$E::EV_DISPOSAL,$E::EV_OPENING];
		$type = (string)$this->request->getPost('EventType');
		$date = (string)$this->request->getPost('EventDate');
		$amount_raw = trim((string)$this->request->getPost('Amount'));
		$errors = [];

		if(!in_array($type,$allowed,true)){ return $this->flashBack(false,'Choose what happened to the asset.',$back); }
		if(!$this->validDate($date)){ return $this->flashBack(false,'Enter a valid date.',$back); }
		if($date > date('Y-m-d')){ return $this->flashBack(false,'The date cannot be in the future.',$back); }
		if(empty($asset['PutToUseDate'])){ return $this->flashBack(false,'This asset is still capital work in progress. Put it to use (capitalise it) before recording anything else.',$back); }

		$events = $this->asset_model->fetchEventsByAsset($comp_id,$asset_id)[(int)$asset_id] ?? [];
		$last_date = '';
		foreach($events as $e){
			if($e['EventType'] === $E::EV_DISPOSAL){ $errors[] = 'This asset has already been disposed of. Delete the disposal first to record anything else.'; }
			$last_date = max($last_date,$e['EventDate']);
		}
		if($type !== $E::EV_OPENING && $date < $asset['PutToUseDate']){ $errors[] = 'The date cannot be before the date the asset was put to use ('.date('d-m-Y',strtotime($asset['PutToUseDate'])).').'; }
		if($last_date !== '' && $date < $last_date && $type !== $E::EV_OPENING){ $errors[] = 'Events must be entered in date order: the latest event on this asset is dated '.date('d-m-Y',strtotime($last_date)).'.'; }

		if($amount_raw === '' || !is_numeric($amount_raw) || (float)$amount_raw < 0){ $errors[] = 'Enter the amount (a number, not negative).'; }
		$amount = round((float)$amount_raw,2);
		if(in_array($type,[$E::EV_CAPEX,$E::EV_REVAL,$E::EV_IMPAIR,$E::EV_IMPAIR_REV],true) && $amount <= 0){ $errors[] = 'The amount must be more than zero.'; }

		$new_life = trim((string)$this->request->getPost('NewLife'));
		$new_residual = trim((string)$this->request->getPost('NewResidualAmount'));
		$new_method = (int)$this->request->getPost('NewMethodID');
		if($new_life !== '' && (!is_numeric($new_life) || (float)$new_life <= 0 || (float)$new_life > 100)){ $errors[] = 'The life must be between 0 and 100 years.'; }
		if($new_residual !== '' && (!is_numeric($new_residual) || (float)$new_residual < 0)){ $errors[] = 'The residual value must be a number, not negative.'; }
		if($new_method && !in_array($new_method,[1,2],true)){ $errors[] = 'Choose a valid method.'; }

		$cash_paid = round((float)$this->request->getPost('CashPaid'),2);
		$expenses = round((float)$this->request->getPost('ExpensesOnSale'),2);
		$disposal_type = (string)$this->request->getPost('DisposalType');
		$cost = (float)$asset['TotalInvoiceAmt'] - (float)$asset['ComponentCost'];

		switch($type){
			case $E::EV_CAPEX:
				if($cash_paid < 0 || $cash_paid > $amount){ $errors[] = 'Cash paid cannot be more than the amount.'; }
				if(!$is_book && $new_life !== ''){ $new_life = ''; }
				break;
			case $E::EV_OPENING:
				if(substr($date,5) !== '04-01'){ $errors[] = 'An opening balance is "as on 1 April": choose the 1st of April of the year you start in this software.'; }
				foreach($events as $e){ if($e['EventType'] === $E::EV_OPENING){ $errors[] = 'This asset already has an opening balance. Delete it first to change it.'; } }
				if($date < $asset['PutToUseDate']){ $errors[] = 'The opening balance date cannot be before the date the asset was put to use.'; }
				$gross = $cost;
				foreach($events as $e){ if($e['EventType'] === $E::EV_CAPEX && $e['EventDate'] < $date){ $gross += (float)$e['Amount']; } }
				if($amount > $gross + 0.004){ $errors[] = 'The brought-forward value cannot be more than the cost (Rs '.number_format($gross,2).').'; }
				if($is_book && $new_life === '' && (float)$asset['UsefulLife'] <= 0 && (int)($asset['IsDepreciable'] ?? 1) === 1){ $errors[] = 'Enter the remaining useful life in years.'; }
				break;
			case $E::EV_DISPOSAL:
				if(!in_array($disposal_type,['Sale','Scrap','WriteOff','Transfer','LostOrStolen'],true)){ $errors[] = 'Choose how the asset was disposed of.'; }
				if($expenses < 0){ $errors[] = 'Expenses on sale cannot be negative.'; }
				if(in_array($disposal_type,['WriteOff','LostOrStolen'],true) && $amount > 0){ $errors[] = 'A write-off or loss has no sale proceeds (enter an insurance claim or scrap value as a Sale or Scrap).'; }
				break;
			case $E::EV_LIFE:
				if($new_life === '' && $new_residual === '' && !$new_method){ $errors[] = 'Enter at least one of: the remaining life, the residual value, or the method.'; }
				break;
		}

		/* the same purchase on the other Act's books (additions and disposals are facts about the asset, not about the Act) */
		$partner = null;
		if(empty($errors) && in_array($type,$E::sharedEventTypes(),true) && !empty($asset['LinkedAssetID'])){
			$pf = $this->asset_model->fetchAssetsForDepreciation($comp_id,$asset['LinkedAssetID']);
			if(!empty($pf)){
				$partner = $pf[0];
				$p_events = $this->asset_model->fetchEventsByAsset($comp_id,$partner['AssetID'])[(int)$partner['AssetID']] ?? [];
				if(empty($partner['PutToUseDate'])){ $errors[] = 'The linked '.$partner['AssetDepreciationAct'].' entry is still capital work in progress.'; }
				elseif($date < $partner['PutToUseDate']){ $errors[] = 'The date is before the linked entry was put to use ('.date('d-m-Y',strtotime($partner['PutToUseDate'])).').'; }
				foreach($p_events as $pe){
					if($pe['EventType'] === $E::EV_DISPOSAL){ $errors[] = 'The linked entry has already been disposed of.'; }
					if($pe['EventDate'] > $date){ $errors[] = 'The linked entry has an event dated after this one ('.date('d-m-Y',strtotime($pe['EventDate'])).'): enter events in date order on both.'; }
				}
			}
		}

		if(!empty($errors)){ return $this->flashBack(false,implode(' ',array_unique($errors)),$back); }

		$row = [
			'CompID' => $comp_id, 'AssetID' => $asset_id, 'EventType' => $type, 'EventDate' => $date, 'Amount' => $amount,
			'NewLife' => ($new_life !== '') ? $new_life : null,
			'NewResidualAmount' => ($new_residual !== '') ? round((float)$new_residual,2) : null,
			'NewMethodID' => $new_method ?: null,
			'CashPaid' => ($type === $E::EV_CAPEX && !$is_book) ? $cash_paid : 0,
			'ExpensesOnSale' => ($type === $E::EV_DISPOSAL) ? $expenses : 0,
			'DisposalType' => ($type === $E::EV_DISPOSAL) ? $disposal_type : null,
			'Party' => trim((string)$this->request->getPost('Party')) ?: null,
			'Reference' => trim((string)$this->request->getPost('Reference')) ?: null,
			'Remarks' => trim((string)$this->request->getPost('Remarks')) ?: null,
			'AddedByRegisteredUserID' => $this->userdata['ID'],
			'AddedByRegisteredUserDate' => date('Y-m-d H:i:s'),
		];

		$db = \Config\Database::connect();
		$db->transStart();
		$event_id = $this->asset_model->saveEvent($row);
		if($partner !== null){
			$p_is_book = $this->isBook($partner);
			$prow = $row;
			$prow['AssetID'] = $partner['AssetID'];
			$prow['NewLife'] = $p_is_book ? $row['NewLife'] : null;
			$prow['NewResidualAmount'] = null;
			$prow['NewMethodID'] = null;
			$prow['CashPaid'] = ($type === $E::EV_CAPEX && !$p_is_book) ? min($cash_paid,$amount) : 0;
			$partner_event_id = $this->asset_model->saveEvent($prow);
			$this->asset_model->pairEvents($event_id,$partner_event_id,$comp_id);
		}
		$db->transComplete();

		if(!$db->transStatus()){ return $this->flashBack(false,'The entry could not be saved. Nothing was changed.',$back); }
		$msg = $E::eventTypes()[$type].' recorded.'.($partner !== null ? ' The same entry was made on the linked '.$partner['AssetDepreciationAct'].' asset.' : '');
		return $this->flashBack(true,$msg,$back);
	}

	public function deleteEvent($event_id){
		if($this->userdata['Privilege'] != 'Admin'){
			echo "Sorry, But you do not have authorization to access this page";
			exit;
		}
		$comp_id = $this->userdata['CompID'];
		$event = $this->asset_model->fetchEvent($event_id,$comp_id);
		if(empty($event)){ return $this->flashBack(false,'Either the entry does not exist or does not belong to you.','manage-assets'); }
		$this->asset_model->deleteEvent($event_id,$comp_id);
		return $this->flashBack(true,'Entry deleted'.(!empty($event['PairEventID']) ? ' (and its mirror on the linked asset)' : '').'.','asset/'.(int)$event['AssetID']);
	}

	public function saveVerification($asset_id){
		$comp_id = $this->userdata['CompID'];
		$asset = $this->asset_model->fetchAssetData($asset_id,$comp_id);
		if(empty($asset)){ return $this->flashBack(false,'Either the asset does not exist or does not belong to you.','manage-assets'); }
		$back = (string)$this->request->getPost('Back') === 'report' ? 'asset-verification' : 'asset/'.(int)$asset_id;

		$date = (string)$this->request->getPost('VerifiedOn');
		$by = trim((string)$this->request->getPost('VerifiedBy'));
		$outcome = (string)$this->request->getPost('Outcome');
		if(!$this->validDate($date) || $date > date('Y-m-d')){ return $this->flashBack(false,'Enter the date of verification (not in the future).',$back); }
		if($by === '' || strlen($by) > 100){ return $this->flashBack(false,'Enter who verified the asset.',$back); }
		if(!in_array($outcome,['Found','Missing','Damaged','Idle','Obsolete'],true)){ return $this->flashBack(false,'Choose the outcome of the verification.',$back); }

		$this->asset_model->saveVerification([
			'CompID' => $comp_id, 'AssetID' => $asset_id, 'VerifiedOn' => $date, 'VerifiedBy' => $by, 'Outcome' => $outcome,
			'LocationSeen' => trim((string)$this->request->getPost('LocationSeen')) ?: null,
			'Remarks' => trim((string)$this->request->getPost('Remarks')) ?: null,
			'AddedByRegisteredUserID' => $this->userdata['ID'], 'AddedByRegisteredUserDate' => date('Y-m-d H:i:s'),
		]);
		return $this->flashBack(true,'Verification recorded.',$back);
	}

	public function deleteVerification($verification_id){
		if($this->userdata['Privilege'] != 'Admin'){
			echo "Sorry, But you do not have authorization to access this page";
			exit;
		}
		$asset_id = (int)$this->request->getPost('asset');
		$this->asset_model->deleteVerification($verification_id,$this->userdata['CompID']);
		return $this->flashBack(true,'Verification deleted.','asset/'.$asset_id);
	}

	/* Physical verification status of every asset still held (CARO 2020 clause 3(i)(b)). */
	public function verificationReport(){
		$comp_id = $this->userdata['CompID'];
		list($assets,$events,$settings) = $this->engineData($comp_id);
		$latest = $this->asset_model->fetchLatestVerifications($comp_id);
		$months = max(1,(int)$settings['VerificationMonths']);
		$due_before = date('Y-m-d',strtotime('-'.$months.' months'));

		$lines = [];
		foreach($assets as $a){
			if(!empty($a['IsCWIP'])){ continue; }
			$disposed = false;
			foreach(($events[(int)$a['AssetID']] ?? []) as $e){ if($e['EventType'] === \App\Libraries\Asset_engine::EV_DISPOSAL){ $disposed = true; } }
			if($disposed){ continue; }
			if(!$this->isBook($a)){ continue; }     /* one physical asset: verify it once, on the book entry */
			$v = $latest[(int)$a['AssetID']] ?? null;
			$a['Last'] = $v;
			$a['Due'] = ($v === null || $v['VerifiedOn'] < $due_before);
			$lines[] = $a;
		}

		if($this->request->getGet('export') === 'csv'){
			$csv = [['Asset code','Asset','Class','Location','Custodian','Serial number','Last verified','Verified by','Outcome','Due']];
			foreach($lines as $l){ $csv[] = [$l['AssetCode'],$l['AssetName'],$l['AssetClass'],$l['AssetLocation'],$l['Custodian'],$l['SerialNumber'],$l['Last']['VerifiedOn'] ?? '',$l['Last']['VerifiedBy'] ?? '',$l['Last']['Outcome'] ?? '',$l['Due'] ? 'Yes' : 'No']; }
			return $this->csvResponse($csv,'asset-verification.csv');
		}

		return default_view('\Modules\Finance\Views\asset_verification',['lines' => $lines, 'months' => $months, 'today' => date('Y-m-d')]);
	}

	/* The company's own accounting choices. */
	public function assetSettings(){
		$comp_id = $this->userdata['CompID'];
		if(!empty($_POST)){
			if($this->userdata['Privilege'] != 'Admin'){ return $this->flashBack(false,'Only an admin can change these settings.','asset-settings'); }
			$regime = (string)$this->request->getPost('TaxRegime');
			$rate = (string)$this->request->getPost('DeferredTaxRate');
			$low = (string)$this->request->getPost('LowValueLimit');
			$from = trim((string)$this->request->getPost('RegimeFromFY'));
			$months = (string)$this->request->getPost('VerificationMonths');
			if(!in_array($regime,['Normal','115BAA','115BAB'],true)){ return $this->flashBack(false,'Choose the tax regime.','asset-settings'); }
			$current_fy = \App\Libraries\Depreciation::fyStartYear(date('Y-m-d'));
			if($regime !== 'Normal' && (!ctype_digit($from) || (int)$from < 2019 || (int)$from > $current_fy + 1)){ return $this->flashBack(false,'Choose the first financial year the concessional regime applies to (2019-20 or later).','asset-settings'); }
			if(!is_numeric($rate) || $rate < 0 || $rate > 100){ return $this->flashBack(false,'The deferred tax rate must be between 0 and 100.','asset-settings'); }
			if($low === '' || !is_numeric($low) || $low < 0 || $low > 100000){ return $this->flashBack(false,'The low-value limit must be between 0 and 1,00,000 (0 = switched off).','asset-settings'); }
			if(!ctype_digit($months) || $months < 1 || $months > 60){ return $this->flashBack(false,'Verification frequency must be 1 to 60 months.','asset-settings'); }

			$this->asset_model->saveSettings($comp_id,['TaxRegime' => $regime,'RegimeFromFY' => ($regime === 'Normal') ? null : (int)$from,'DeferredTaxRate' => $rate,'LowValueLimit' => $low,'VerificationMonths' => (int)$months,
				'UpdatedByRegisteredUserID' => $this->userdata['ID'],'UpdatedByRegisteredUserDate' => date('Y-m-d H:i:s')]);
			return $this->flashBack(true,'Settings saved. Every report now uses them.','asset-settings');
		}
		return default_view('\Modules\Finance\Views\asset_settings',['settings' => $this->asset_model->fetchSettings($comp_id),'is_admin' => ($this->userdata['Privilege'] == 'Admin')]);
	}

	/* ================================================================================================
	   REPORTS
	   ================================================================================================ */

	/* Depreciation register, Companies Act: every asset's movement in the year, disposals, deferred tax. */
	public function depreciationRegister(){
		$comp_id = $this->userdata['CompID'];
		list($assets,$events,$settings) = $this->engineData($comp_id);
		$current_fy = \App\Libraries\Depreciation::fyStartYear(date('Y-m-d'));
		$first_fy = $this->firstFy($assets,$events);
		$fy = $this->pickFy($first_fy,$current_fy);

		$ledgers = $this->bookLedgers($assets,$events,$settings,$fy);
		$lines = [];
		$totals = array_fill_keys(['gross_open','additions','revaluation','disposals','gross_close','dep_open','dep_charge','impairment','dep_disposal','dep_close','nbv_open','nbv_close'],0.0);
		$disposals = [];
		$book_nbv_close = $book_nbv_open = 0.0;
		$book_assets = 0;

		foreach($assets as $a){
			$id = (int)$a['AssetID'];
			if(!isset($ledgers[$id])){ continue; }
			$row = \App\Libraries\Asset_engine::ledgerRow($ledgers[$id],$fy);
			if($row === null){ continue; }
			if($row['status'] === 'Disposed' && $row['disposal'] === null){ continue; }
			$depr = ((int)($a['IsDepreciable'] ?? 1) === 1 && (float)$a['UsefulLife'] > 0);
			if($depr){
				$book_nbv_close += $row['nbv_close'];
				$prev = \App\Libraries\Asset_engine::ledgerRow($ledgers[$id],$fy - 1);
				$book_nbv_open += ($prev !== null) ? $prev['nbv_close'] : 0;
				$book_assets++;
			}
			$line = $row + ['AssetID' => $id, 'AssetName' => $a['AssetName'], 'AssetCode' => $a['AssetCode'], 'AssetClass' => $a['AssetClass'], 'AssetType' => $a['AssetType'],
			                'PutToUseDate' => $a['PutToUseDate'], 'ParentAssetID' => $a['ParentAssetID'],
			                'Method' => !$depr ? 'Not depreciated' : (((int)$a['AssetDepreciationMethodID'] === \App\Libraries\Depreciation::METHOD_WDV) ? 'WDV' : 'SLM'), 'Rate' => $a['DepreciationPercentage']];
			$lines[] = $line;
			foreach($totals as $k => $v){ $totals[$k] = round($totals[$k] + $row[$k],2); }
			if($row['disposal'] !== null){ $disposals[] = ['AssetID' => $id, 'AssetName' => $a['AssetName'], 'AssetCode' => $a['AssetCode']] + $row['disposal'] + ['gross' => $row['disposals'], 'dep' => $row['dep_disposal']]; }
		}

		/* Income tax side for the same year: blocks, and the capital gains that come out of them */
		list($tax,$tax_assets) = $this->taxBlocks($assets,$events,$settings,$fy);
		$tax_lines = $tax['blocks'][$fy] ?? [];
		$tax_totals = \App\Libraries\Asset_engine::blockTotals($tax_lines);
		$tax_prev = \App\Libraries\Asset_engine::blockTotals($tax['blocks'][$fy - 1] ?? []);

		$rate = $this->request->getGet('taxrate');
		$rate = (is_numeric($rate) && $rate >= 0 && $rate <= 100) ? (float)$rate : (float)$settings['DeferredTaxRate'];
		$dt_close = \App\Libraries\Asset_engine::deferredTax($book_nbv_close,$tax_totals['closing'],$rate);
		$dt_open = \App\Libraries\Asset_engine::deferredTax($book_nbv_open,$tax_prev['closing'],$rate);

		if($this->request->getGet('export') === 'csv'){
			$csv = [['Depreciation register (Companies Act, Schedule II) FY '.\App\Libraries\Depreciation::fyLabel($fy)],
			        ['Asset code','Asset','Class','Type','Put to use','Method','Gross opening','Additions','Revaluation','Disposals','Gross closing','Acc. dep. opening','Depreciation','Impairment','On disposals','Acc. dep. closing','Net block opening','Net block closing']];
			foreach($lines as $l){ $csv[] = [$l['AssetCode'],$l['AssetName'],$l['AssetClass'],$l['AssetType'],$l['PutToUseDate'],$l['Method'],$l['gross_open'],$l['additions'],$l['revaluation'],$l['disposals'],$l['gross_close'],$l['dep_open'],$l['dep_charge'],$l['impairment'],$l['dep_disposal'],$l['dep_close'],$l['nbv_open'],$l['nbv_close']]; }
			$csv[] = ['','TOTAL','','','','',$totals['gross_open'],$totals['additions'],$totals['revaluation'],$totals['disposals'],$totals['gross_close'],$totals['dep_open'],$totals['dep_charge'],$totals['impairment'],$totals['dep_disposal'],$totals['dep_close'],$totals['nbv_open'],$totals['nbv_close']];
			$csv[] = [];
			$csv[] = ['Disposals','Asset code','Asset','Date','Type','Proceeds','Expenses','Net block at disposal','Profit / (loss)'];
			foreach($disposals as $d){ $csv[] = ['',$d['AssetCode'],$d['AssetName'],$d['date'],$d['type'],$d['proceeds'],$d['expenses'],$d['nbv'],$d['profit_loss']]; }
			return $this->csvResponse($csv,'depreciation-register-'.\App\Libraries\Depreciation::fyLabel($fy).'.csv');
		}

		return default_view('\Modules\Finance\Views\depreciation_register',[
			'fy' => $fy, 'fy_options' => $this->fyOptions($first_fy,$current_fy),
			'lines' => $lines, 'totals' => $totals, 'disposals' => $disposals,
			'tax_totals' => $tax_totals, 'tax_line_count' => count($tax_lines),
			'dt_close' => $dt_close, 'dt_open' => $dt_open, 'dt_rate' => $rate, 'book_assets' => $book_assets, 'tax_asset_count' => count($tax_assets),
			'book_nbv_close' => round($book_nbv_close,2), 'book_nbv_open' => round($book_nbv_open,2), 'tax_open_wdv' => $tax_prev['closing'], 'settings' => $settings,
		]);
	}

	/* Schedule III, note on property, plant and equipment: class-wise gross block, accumulated depreciation, net block. */
	public function fixedAssetSchedule(){
		$comp_id = $this->userdata['CompID'];
		list($assets,$events,$settings) = $this->engineData($comp_id);
		$current_fy = \App\Libraries\Depreciation::fyStartYear(date('Y-m-d'));
		$first_fy = $this->firstFy($assets,$events);
		$fy = $this->pickFy($first_fy,$current_fy);
		$fy_end = ($fy + 1).'-03-31';

		$ledgers = $this->bookLedgers($assets,$events,$settings,$fy);
		$keys = ['gross_open','additions','revaluation','disposals','gross_close','dep_open','dep_charge','impairment','dep_disposal','dep_close','nbv_open','nbv_close'];
		$classes = [];
		$total = array_fill_keys($keys,0.0);
		$profit_loss = 0.0;

		foreach($assets as $a){
			$id = (int)$a['AssetID'];
			if(!isset($ledgers[$id])){ continue; }
			$row = \App\Libraries\Asset_engine::ledgerRow($ledgers[$id],$fy);
			if($row === null){ continue; }
			$name = $a['AssetClass'] ?: 'Unclassified';
			if(!isset($classes[$name])){ $classes[$name] = array_fill_keys($keys,0.0) + ['count' => 0]; }
			foreach($keys as $k){ $classes[$name][$k] = round($classes[$name][$k] + $row[$k],2); $total[$k] = round($total[$k] + $row[$k],2); }
			if($row['status'] !== 'Disposed'){ $classes[$name]['count']++; }
			if($row['disposal'] !== null){ $profit_loss += $row['disposal']['profit_loss']; }
		}
		ksort($classes);

		/* capital work in progress at the year end: invoiced, not yet put to use */
		$cwip = [];
		$cwip_total = 0.0;
		foreach($assets as $a){
			if(!$this->isBook($a)){ continue; }
			if($a['InvoiceDate'] > $fy_end){ continue; }
			if(!empty($a['IsCWIP']) || (!empty($a['PutToUseDate']) && $a['PutToUseDate'] > $fy_end)){
				$amt = round((float)$a['TotalInvoiceAmt'] - (float)$a['ComponentCost'],2);
				$cwip[] = ['AssetID' => $a['AssetID'], 'AssetName' => $a['AssetName'], 'AssetCode' => $a['AssetCode'], 'InvoiceDate' => $a['InvoiceDate'], 'Amount' => $amt];
				$cwip_total += $amt;
			}
		}

		if($this->request->getGet('export') === 'csv'){
			$csv = [['Fixed asset schedule (Schedule III) FY '.\App\Libraries\Depreciation::fyLabel($fy)],
			        ['Class','Gross block opening','Additions','Revaluation','Disposals','Gross block closing','Acc. depreciation opening','Charge for the year','Impairment (net)','On disposals','Acc. depreciation closing','Net block opening','Net block closing']];
			foreach($classes as $n => $c){ $csv[] = [$n,$c['gross_open'],$c['additions'],$c['revaluation'],$c['disposals'],$c['gross_close'],$c['dep_open'],$c['dep_charge'],$c['impairment'],$c['dep_disposal'],$c['dep_close'],$c['nbv_open'],$c['nbv_close']]; }
			$csv[] = ['TOTAL',$total['gross_open'],$total['additions'],$total['revaluation'],$total['disposals'],$total['gross_close'],$total['dep_open'],$total['dep_charge'],$total['impairment'],$total['dep_disposal'],$total['dep_close'],$total['nbv_open'],$total['nbv_close']];
			$csv[] = ['Capital work-in-progress','','','','','','','','','','','',round($cwip_total,2)];
			$csv[] = ['Profit / (loss) on disposal','','','','','','','','','','','',round($profit_loss,2)];
			return $this->csvResponse($csv,'fixed-asset-schedule-'.\App\Libraries\Depreciation::fyLabel($fy).'.csv');
		}

		return default_view('\Modules\Finance\Views\fixed_asset_schedule',[
			'fy' => $fy, 'fy_options' => $this->fyOptions($first_fy,$current_fy), 'classes' => $classes, 'total' => $total,
			'cwip' => $cwip, 'cwip_total' => round($cwip_total,2), 'profit_loss' => round($profit_loss,2), 'settings' => $settings,
		]);
	}

	/* Income-tax depreciation, block by block (ITR Schedule DPM / DOA / DEP / DCG, Form 3CD clause 18). */
	public function taxDepreciation(){
		$comp_id = $this->userdata['CompID'];
		list($assets,$events,$settings) = $this->engineData($comp_id);
		$current_fy = \App\Libraries\Depreciation::fyStartYear(date('Y-m-d'));
		$first_fy = $this->firstFy($assets,$events);
		$fy = $this->pickFy($first_fy,$current_fy);

		list($tax,$tax_assets) = $this->taxBlocks($assets,$events,$settings,$fy);
		$lines = $tax['blocks'][$fy] ?? [];
		$totals = \App\Libraries\Asset_engine::blockTotals($lines);

		/* unabsorbed depreciation: needs the year's income, which only the user knows */
		$tax_years = $this->asset_model->fetchTaxYears($comp_id);
		$allowable = [];
		foreach($tax['blocks'] as $by => $by_lines){ $allowable[$by] = \App\Libraries\Asset_engine::blockTotals($by_lines)['allowable']; }
		$regime_from = ($settings['TaxRegime'] !== 'Normal' && $settings['RegimeFromFY'] !== null && $settings['RegimeFromFY'] !== '') ? (int)$settings['RegimeFromFY'] : null;
		$absorption = \App\Libraries\Asset_engine::absorption($tax_years,$allowable,$fy,$regime_from);
		$first_entered = !empty($tax_years) ? (int)array_key_first($tax_years) : null;

		$names = [];
		foreach($tax_assets as $a){ $names[(int)$a['AssetID']] = $a['AssetName'].' ('.$a['AssetCode'].')'; }

		if($this->request->getGet('export') === 'csv'){
			$csv = [['Depreciation under the Income Tax Act, block-wise, FY '.\App\Libraries\Depreciation::fyLabel($fy).'  (tax regime: '.$settings['TaxRegime'].')'],
			        ['Sections (Income-tax Act 2025; 1961 in brackets): block rate '.\App\Libraries\Tax_refs::short('block_rate').'; half rate '.\App\Libraries\Tax_refs::short('half_rate').'; additional '.\App\Libraries\Tax_refs::short('additional').'; personal use '.\App\Libraries\Tax_refs::short('personal_use').'; WDV '.\App\Libraries\Tax_refs::short('wdv_block').'; capital gain '.\App\Libraries\Tax_refs::short('block_sale_gain')],
			        ['Block','Rate %','WDV on 1 April','Additions 180 days or more','Additions under 180 days','Sale proceeds (full-rate part)','Sale proceeds (half-rate part)','Amount at full rate','Amount at half rate','Depreciation at full rate','Depreciation at half rate','Additional depreciation','Total depreciation','WDV on 31 March','Short-term capital gain (excess of sale over block)','Capital gain / (loss) on block ceasing','Disallowed: personal use','Depreciation allowable']];
			foreach($lines as $l){ $csv[] = [$l['name'],$l['rate'],$l['opening'],$l['add_full'],$l['add_half'],$l['sale_full'],$l['sale_half'],$l['base_full'],$l['base_half'],$l['dep_full'],$l['dep_half'],$l['additional'],$l['depreciation'],$l['closing'],$l['deemed_gain'],$l['gain_loss'],$l['personal_disallowed'],$l['allowable']]; }
			$csv[] = ['TOTAL','',$totals['opening'],$totals['add_full'],$totals['add_half'],$totals['sale_full'],$totals['sale_half'],$totals['base_full'],$totals['base_half'],$totals['dep_full'],$totals['dep_half'],$totals['additional'],$totals['depreciation'],$totals['closing'],$totals['deemed_gain'],$totals['gain_loss'],$totals['personal_disallowed'],$totals['allowable']];
			if(isset($absorption[$fy])){
				$a = $absorption[$fy];
				$csv[] = [];
				$csv[] = ['Unabsorbed depreciation FY '.\App\Libraries\Depreciation::fyLabel($fy)];
				foreach([['Income before depreciation',$a['income']],['Depreciation allowable for the year',$a['depreciation']],['Absorbed by the year\'s income',$a['absorbed_current']],['Business losses of earlier years set off',$a['loss']],['Unabsorbed depreciation brought forward',$a['opening']],['Forfeited on opting into the concessional regime (add to block WDV)',$a['forfeited']],['Brought-forward depreciation absorbed',$a['absorbed_bf']],['Unabsorbed depreciation of this year',$a['carried_current']],['Unabsorbed depreciation carried forward',$a['closing']]] as $r){ $csv[] = $r; }
			}
			return $this->csvResponse($csv,'tax-depreciation-blocks-'.\App\Libraries\Depreciation::fyLabel($fy).'.csv');
		}

		return default_view('\Modules\Finance\Views\tax_depreciation',[
			'fy' => $fy, 'fy_options' => $this->fyOptions($first_fy,$current_fy), 'lines' => $lines, 'totals' => $totals, 'asset_names' => $names, 'settings' => $settings,
			'absorption' => $absorption, 'tax_years' => $tax_years, 'first_entered' => $first_entered, 'regime_from' => $regime_from,
			'addback_allowed' => ($regime_from === self::ADDBACK_FY),
			'addback_blocks' => ($regime_from !== null && $regime_from <= $fy) ? ($tax['blocks'][$regime_from] ?? []) : [],
			'addback_values' => $settings['BlockAdjustments'][$regime_from ?? 0] ?? [],
		]);
	}

	/* The proviso to 115BAA(3) adds forfeited unabsorbed additional depreciation back to the block WDV as on 1 April 2019, i.e. for the option
	   exercised for AY 2020-21 (FY 2019-20). Later options get no add-back (as summarised in CBDT Circular 29/2019 and commentary: confirm). */
	const ADDBACK_FY = 2019;

	/* Assign the forfeited amount to the blocks it belongs to (increases their opening WDV in the first regime year). */
	public function saveBlockAddBack(){
		$comp_id = $this->userdata['CompID'];
		$back = 'tax-depreciation';
		if($this->userdata['Privilege'] != 'Admin'){ return $this->flashBack(false,'Only an admin can change these figures.',$back); }

		list($assets,$events,$settings) = $this->engineData($comp_id);
		$regime_from = ($settings['TaxRegime'] !== 'Normal' && $settings['RegimeFromFY'] !== null && $settings['RegimeFromFY'] !== '') ? (int)$settings['RegimeFromFY'] : null;
		if($regime_from !== self::ADDBACK_FY){ return $this->flashBack(false,'The WDV add-back applies only to the option exercised for FY 2019-20 (AY 2020-21).',$back); }
		$back = 'tax-depreciation?fy='.(int)$this->request->getPost('fy');

		/* what was forfeited, recomputed here rather than trusted from the browser */
		$tax_years = $this->asset_model->fetchTaxYears($comp_id);
		list($tax,$tax_assets) = $this->taxBlocks($assets,$events,$settings,$regime_from);
		$allowable = [];
		foreach($tax['blocks'] as $by => $by_lines){ $allowable[$by] = \App\Libraries\Asset_engine::blockTotals($by_lines)['allowable']; }
		$ab = \App\Libraries\Asset_engine::absorption($tax_years,$allowable,$regime_from,$regime_from);
		$forfeited = $ab[$regime_from]['forfeited'] ?? 0;
		if($forfeited <= 0){ return $this->flashBack(false,'Nothing was forfeited, so there is nothing to add back.',$back); }

		$valid_keys = array_keys($tax['blocks'][$regime_from] ?? []);
		$posted = $this->request->getPost('AddBack');
		$amounts = [];
		$sum = 0.0;
		if(is_array($posted)){
			foreach($posted as $key => $v){
				$v = trim((string)$v);
				if($v === ''){ continue; }
				if(!in_array((string)$key,$valid_keys,true)){ return $this->flashBack(false,'Unknown block.',$back); }
				if(!is_numeric($v) || (float)$v < 0){ return $this->flashBack(false,'Each amount must be a number, not negative.',$back); }
				$amounts[(string)$key] = round((float)$v,2);
				$sum += round((float)$v,2);
			}
		}
		if($sum > $forfeited + 0.004){ return $this->flashBack(false,'The amounts add up to '.number_format($sum,2).', more than the '.number_format($forfeited,2).' forfeited.',$back); }

		$this->asset_model->saveBlockAdjustments($comp_id,$regime_from,$amounts,$this->userdata['ID']);
		return $this->flashBack(true,'WDV add-back saved: '.number_format($sum,2).' of '.number_format($forfeited,2).' assigned to blocks. The block statement is recomputed.',$back);
	}

	/* Save (or clear) the income figures that drive the unabsorbed-depreciation carry-forward for one financial year. */
	public function saveTaxYear(){
		$comp_id = $this->userdata['CompID'];
		$fy = (int)$this->request->getPost('fy');
		$back = 'tax-depreciation?fy='.$fy;
		if($this->userdata['Privilege'] != 'Admin'){ return $this->flashBack(false,'Only an admin can change these figures.',$back); }

		list($assets,$events,$settings) = $this->engineData($comp_id);
		$first_fy = $this->firstFy($assets,$events);
		$current_fy = \App\Libraries\Depreciation::fyStartYear(date('Y-m-d'));
		if($fy < $first_fy || $fy > $current_fy){ return $this->flashBack(false,'Choose a financial year in which you have assets.','tax-depreciation'); }

		if($this->request->getPost('Delete')){
			$this->asset_model->deleteTaxYear($comp_id,$fy);
			return $this->flashBack(true,'Figures for FY '.\App\Libraries\Depreciation::fyLabel($fy).' cleared.',$back);
		}

		$income = trim((string)$this->request->getPost('IncomeBeforeDepreciation'));
		$loss = trim((string)$this->request->getPost('LossSetOff'));
		$opening = trim((string)$this->request->getPost('OpeningUnabsorbed'));
		$addl_part = trim((string)$this->request->getPost('OpeningAdditionalPart'));
		if($income === '' || !is_numeric($income) || abs((float)$income) > 99999999999){ return $this->flashBack(false,'Enter the income before depreciation (a number; negative if there is a loss).',$back); }
		if($loss !== '' && (!is_numeric($loss) || (float)$loss < 0)){ return $this->flashBack(false,'Business losses set off must be a number, not negative.',$back); }
		if($opening !== '' && (!is_numeric($opening) || (float)$opening < 0)){ return $this->flashBack(false,'Brought-forward unabsorbed depreciation must be a number, not negative.',$back); }
		if($addl_part !== '' && (!is_numeric($addl_part) || (float)$addl_part < 0)){ return $this->flashBack(false,'The part due to additional depreciation must be a number, not negative.',$back); }

		/* the opening figure only means something for the first year entered; later years chain from the previous closing */
		$existing = $this->asset_model->fetchTaxYears($comp_id);
		$earlier = false;
		foreach($existing as $y => $x){ if($y < $fy){ $earlier = true; } }
		$opening_value = $earlier ? 0 : round((float)$opening,2);
		if(!$earlier){
			/* entering an earlier year than any existing one makes the existing opening figures redundant: clear them */
			foreach($existing as $y => $x){ if($y > $fy && $x['opening'] != 0){ $this->asset_model->saveTaxYear($comp_id,$y,['OpeningUnabsorbed' => 0]); } }
		}

		$this->asset_model->saveTaxYear($comp_id,$fy,[
			'IncomeBeforeDepreciation' => round((float)$income,2),
			'LossSetOff' => ($loss === '') ? 0 : round((float)$loss,2),
			'OpeningUnabsorbed' => $opening_value,
			'OpeningAdditionalPart' => ($addl_part === '') ? 0 : round((float)$addl_part,2),
			'UpdatedByRegisteredUserID' => $this->userdata['ID'],
			'UpdatedByRegisteredUserDate' => date('Y-m-d H:i:s'),
		]);
		return $this->flashBack(true,'Saved for FY '.\App\Libraries\Depreciation::fyLabel($fy).'. The carry-forward below is recomputed.',$back);
	}

	public function manageAssets(){
        $data = [
            'add_bel_global_js' => [base_url('assets/js/finance.js')]
        ];
        return default_view('\Modules\Finance\Views\manage_assets',$data);
	}

    public function deleteAsset($asset_id){

        if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page";
            exit;
        }

        $subscription_time_left = subscription_time_left();

        $asset_details = $this->asset_model->fetchAssetData($asset_id,$this->userdata['CompID']);

        if(!empty($asset_details) && $this->asset_model->fetchComponentCost($asset_id,$this->userdata['CompID']) > 0){
            $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'This asset has components carved out of it. Delete the components first, or the cost would be counted twice.']);
        }elseif(!empty($asset_details)){
            $this->asset_model->deleteAsset($asset_id,$this->userdata['CompID']);
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Asset deleted successfully!']);
        }else{
            $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Either the Asset Does not Exist or Does not Belong to You.']);
        }

        $this->response->redirect(base_url('manage-assets'));
    }
}