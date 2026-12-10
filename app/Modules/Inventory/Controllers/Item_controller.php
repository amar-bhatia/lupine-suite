<?php

namespace Modules\Inventory\Controllers;

use App\Libraries\Php_spreadsheets;

class Item_controller extends \CodeIgniter\Controller {
    function __construct()
	{
        $this->session = \Config\Services::session();
        $this->userdata = $this->session->get('user_data');

        $this->item_model = new \Modules\Inventory\Models\Item_model();
        $this->form_validation = \Config\Services::validation();
	}

    public function saveItem($item_id = 0){
        if(!empty($item_id) && $this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page.";
            exit;
        }

        $comp_id = $this->userdata['CompID'];

        $subscription_time_left = subscription_time_left();

        if(!empty($item_id)){
            $item_details = $this->item_model->fetchItemData($item_id,$comp_id);
            if(empty($item_details)){
                echo "Either the item does not exist or does not belong to you.";
                exit;
            }
        }

        if(!empty($_POST)){
            $this->form_validation->setRule('Item', 'Item', 'required|duplicateItem['.$item_id.']');
            $this->form_validation->setRule('ItemType', 'Type', 'required|in_list[Good,Service]');
            $this->form_validation->setRule('BarcodeNo', 'Barcode No', 'duplicateBarcode['.$item_id.']');
            $this->form_validation->setRule('BuyingPrice', 'Buying Price', 'permit_empty|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Buying Price should either be decimal or number.']);
            $this->form_validation->setRule('Price', 'Price', 'required|regex_match[/^\d*[.]?\d+$/m]',['regex_match' => 'Price should either be decimal or number.']);
            $this->form_validation->setRule('HSN', 'HSN', 'required');
            // $this->form_validation->setRule('Tax.*', 'Tax', 'required');
            $this->form_validation->setRule('TaxPercentage.*', 'Tax Rate', 'permit_empty|numeric|greater_than_equal_to[0]');

            if ($this->form_validation->withRequest($this->request)->run())
            {
                $item_data = [
                    'CompID' => $comp_id,
                    'Item' => $this->request->getPost('Item'),
                    'UOMID' => ($this->request->getPost('UOMID'))?$this->request->getPost('UOMID'):null,
                    'ItemType' => $this->request->getPost('ItemType'),
                    'ItemCategoryMasterID' => ($this->request->getPost('ItemCategoryMasterID'))?$this->request->getPost('ItemCategoryMasterID'):null,
                    'BarcodeNo' => ($this->request->getPost('BarcodeNo'))?$this->request->getPost('BarcodeNo'):null,
                    'BuyingPrice' => ($this->request->getPost('BuyingPrice'))?$this->request->getPost('BuyingPrice'):null,
                    'Price' => $this->request->getPost('Price'),
                    'HSN' => $this->request->getPost('HSN'),
                    'IsPerishable' => ($this->request->getPost('IsPerishable'))?$this->request->getPost('IsPerishable'):null
                ];

                if(empty($item_id)){
                    $item_data['AddedBy'] = $this->userdata['ID'];
                    $item_data['AddedDate'] = date('Y-m-d H:i:s');
                }else{
                    $item_data['UpdatedBy'] = $this->userdata['ID'];
                    $item_data['UpdatedDate'] = date('Y-m-d H:i:s');
                }

                $item_id = $this->item_model->saveItem($item_data, $comp_id, $item_id);

                if(!empty($_POST['TaxPercentage'])){
                    for($i=0;$i<count($_POST['Tax']);$i++){
                        if(!empty($_POST['Tax'][$i]) && !empty($_POST['TaxPercentage'][$i])){
                            $item_tax_data = [
                                'ItemID' => $item_id,
                                'Tax' => $_POST['Tax'][$i],
                                'TaxPercentage' => (!empty($_POST['TaxPercentage'][$i]))?$_POST['TaxPercentage'][$i]:'0',
                            ];

                            $item_tax_data_arr[] = $item_tax_data;
                        }
                    }

                    if(!empty($item_tax_data_arr)){
                        $this->item_model->saveItemTaxesBulk($item_tax_data_arr);
                    }else{
                        /* GST 0% and no cess: clear any rows saved earlier (otherwise a removed cess would linger) */
                        $this->item_model->clearItemTaxes($item_id);
                    }
                }

                $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Item Saved Succesfully!']);
                $this->response->redirect(base_url('manage-items'));
            }
        }

        if(!empty($item_details)){
            foreach ($item_details as $form_key => $form_value) {
                if(empty($_POST[$form_key])){
                    $_POST[$form_key] = $form_value;
                }
            }

            $item_tax_details = $this->item_model->fetchItemTaxesDataViaItemID($item_id,$comp_id);

            for($i=0; $i <count($item_tax_details) ; $i++) { 
                foreach ($item_tax_details[$i] as $form_key => $form_value) {
                    if(empty($_POST[$form_key][$i])){
                        $_POST[$form_key][$i] = $form_value;
                    }
                }                  
            }
        }

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        $data = [
            'item_categories' => $this->item_model->fetchAllItemCategories($comp_id,$subscription_end_date),
            'uom' => $this->item_model->fetchUOM($comp_id),
            'add_bel_global_js' => base_url('assets/js/item.js')
        ];

        return default_view('\Modules\Inventory\Views\save_item',$data);
    }

    public function manageItems(){
        $data = ['add_bel_global_js' => base_url('assets/js/item.js')];
        return default_view('\Modules\Inventory\Views\manage_items', $data);
    }

    public function manageItemCategories(){
        return default_view('\Modules\Inventory\Views\manage_item_categories');
    }

    public function saveItemCategory($item_category_master_id = 0){
        $comp_id = $this->userdata['CompID'];

        $subscription_time_left = subscription_time_left();

        if(!empty($item_category_master_id)){
            $item_category_details = $this->item_model->fetchItemCategoryData($item_category_master_id,$comp_id);
            if(empty($item_category_details)){
                echo "Either the item Category does not exist or does not belong to you.";
                exit;
            }
        }

        if(!empty($_POST)){
            $this->form_validation->setRule('ItemCategory', 'ItemCategory', 'required|duplicateItemCategory['.$item_category_master_id.']');

            if ($this->form_validation->withRequest($this->request)->run())
            {
                $item_category_data = [
                    'CompID' => $comp_id,
                    'ItemCategory' => $this->request->getPost('ItemCategory'),
                ];

                if(empty($item_category_master_id)){
                    $item_category_data['AddedBy'] = $this->userdata['ID'];
                    $item_category_data['AddedDate'] = date('Y-m-d H:i:s');
                }else{
                    $item_category_data['UpdatedBy'] = $this->userdata['ID'];
                    $item_category_data['UpdatedDate'] = date('Y-m-d H:i:s');
                }

                $item_category_master_id = $this->item_model->saveItemCategory($item_category_data, $comp_id, $item_category_master_id);
                
                $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Item category Saved Succesfully!']);
                $this->response->redirect(base_url('manage-item-categories'));
            }
        }


        if(!empty($item_category_details)){
            foreach ($item_category_details as $form_key => $form_value) {
                $_POST[$form_key] = $form_value;
            }
        }

        $data = [
            'item_category_master_id' => $item_category_master_id,
            'add_bel_global_js' => base_url('assets/js/item.js')
        ];

        return default_view('\Modules\Inventory\Views\save_item_category',$data);
    }

    public function uploadItems(){
        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
            $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Kindly Re-new your subscription to start importing items.']);
            return $this->response->redirect(base_url('manage-items'));
        }

        // $_POST['NA'] = 'abc';

        $this->form_validation->setRule('NA', 'NA', 'required');

        if(!empty($_FILES['ItemsExcel']['name'])){
            if($_FILES['ItemsExcel']['size'] == 0){
                $this->form_validation->setRule('ItemsExcel', 'Items Excel', 'required',['required' => 'Invalid file with 0 bytes.']);
            }
            
            if($_FILES['ItemsExcel']['size'] > 2097152){
                $this->form_validation->setRule('ItemsExcel', 'Items Excel', 'required',['required' => 'File size should be maximum of 2MB.']);
            }
        }

        if ($this->form_validation->withRequest($this->request)->run())
        {
            $config['upload_path'] = 'assets/uploads/excel/';
            $config['allowed_types'] = 'xlsx|xls|csv';
            $config['encrypt_name'] = TRUE;
            $config['max_size'] = 2048;

            $file_validation = $this->validate([
                'ItemsExcel' => [
                    'uploaded[ItemsExcel]',
                    'max_size[ItemsExcel,2048]',
                    'ext_in[ItemsExcel,xlsx,xls,csv]',
                ],
            ]);

            if (!$file_validation) {
                $error = $this->validator->getErrors()['ItemsExcel'];
                $this->session->setFlashdata('flashmsg',['status' => false, 'msg' => $error]);
                return $this->response->redirect(base_url('manage-items'));
            }else
            {
                $file = $this->request->getFile('ItemsExcel');
                $encrypted_file_name = $file->getRandomName();
                $upload_path = 'assets/uploads/excel/';
                $file->move($upload_path,$encrypted_file_name);

                $item_excel_path = $upload_path.$encrypted_file_name;
                $this->importItems($item_excel_path);
            }
            
        }else{
            $this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Please upload a xlsx,xls or csv file']);
            return $this->response->redirect(base_url('manage-items'));
        }
     }

     private function importItems($item_excel_path){
        $uom_model = new \Modules\Management\Models\Uom_model();
        $php_spreadsheets = new Php_spreadsheets();
        $item_import_data = $php_spreadsheets->import_excel($item_excel_path);
        $worksheet_name = $item_import_data['worksheet_name'][0];
        $worksheet_header = $item_import_data['headers'][$worksheet_name]['og'];
        $worksheet_data = $item_import_data['data'][$worksheet_name];
        $error = '';
        $required_headers = ['Item','Selling Price Per Unit','Type','HSN'];
        for($i=0;$i<count($required_headers);$i++){
            if(!in_array($required_headers[$i], $worksheet_header)){
                $error .= ' '.$required_headers[$i].',';
            }
        }

        $error_arr = [];

        if(!empty($error)){
            $excel_header_arr = [
                'title' => 'Following headers are missing in excel:',
                'msg' => rtrim($error,',')
            ];

            array_push($error_arr, $excel_header_arr);
        }

        if(empty($worksheet_data)){
            $excel_data_arr = [
                'title' => 'Data Error:',
                'msg' => 'your excel has no data'
            ];

            array_push($error_arr, $excel_data_arr);
        }

        if(!empty($error_arr)){
            unlink($item_excel_path);

            $this->session->setFlashdata('excel_err',['msg' => 'Following errors occured while importing data:','data' => $error_arr]);
            $this->response->redirect(base_url('manage-items'));
        }else{
            $comp_id = $this->userdata['CompID'];
            $imported_items_count = 0;
            for($i=0;$i<count($worksheet_data);$i++){
                $item_id = 0;
                $line_no = $i+2;
                $item_category_id = null;
                $tax = null;
                $item_import_err_msg = '';
                $error = 0;

                if(empty($worksheet_data[$i]['Item'])){
                    $error = 1;
                    $item_import_err_msg .= 'Item, ';
                }

                if(empty($worksheet_data[$i]['SellingPricePerUnit'])){
                    $error = 1;
                    $item_import_err_msg .= 'Selling Price Per Unit, ';

                }

                if(empty($worksheet_data[$i]['Type'])){
                    $error = 1;
                    $item_import_err_msg .= 'Type';
                }

                if($item_import_err_msg != ''){
                    $item_import_err_msg = rtrim($item_import_err_msg,', ');
                    $item_import_err_msg_pos = strrpos($item_import_err_msg, ', ', -strlen($item_import_err_msg) + strrpos($item_import_err_msg, ', '));

                    if ($item_import_err_msg_pos !== false) {
                        // Replace the second last comma with "and"
                        $item_import_err_msg = substr_replace($item_import_err_msg, ' and ', $item_import_err_msg_pos, 2);
                    }

                    $item_import_err_arr = [
                        'title' => 'Import Error:',
                        'msg' => $item_import_err_msg.' is missing on line no '.$line_no.' of your excel.'
                    ];

                    array_push($error_arr, $item_import_err_arr);
                }

                if(!empty($worksheet_data[$i]['Item']) && !empty($worksheet_data[$i]['SellingPricePerUnit']) && !empty($worksheet_data[$i]['Type'])){

                    $check_item = $this->item_model->checkDuplicateItem($worksheet_data[$i]['Item'],$comp_id);

                    if(!empty($check_item)){
                        // $error = 1;
                        // $item_import_err_arr = [
                        //     'title' => 'Import Error:',
                        //     'msg' => 'Item named "'.$worksheet_data[$i]['Item'].'" on line no '.$line_no.' of your excel already exists in database.'
                        // ];

                        // array_push($error_arr, $item_import_err_arr);

                        $item_id = $check_item['ItemID'];
                    }

                    if(!empty($worksheet_data[$i]['BarcodeNo'])){
                        $check_barcode_no = $this->item_model->checkDuplicateBarcode($worksheet_data[$i]['BarcodeNo'],$comp_id);

                        if(!empty($check_barcode_no)){
                            $error = 1;
                            $item_import_err_arr = [
                                'title' => 'Import Error:',
                                'msg' => 'Barcode No "'.$worksheet_data[$i]['BarcodeNo'].'" on line no '.$line_no.' of your excel already exists in database.'
                            ];

                            array_push($error_arr, $item_import_err_arr);
                        }
                    }

                    if(empty($error)){

                        if(!empty($worksheet_data[$i]['ItemCategory'])){
                            $item_category_id = $this->item_model->checkDuplicateItemCategory($worksheet_data[$i]['ItemCategory'],$comp_id)['ItemCategoryMasterID'];

                            if(empty($item_category_id)){
                                $item_category_data = [
                                    'ItemCategory' => $worksheet_data[$i]['ItemCategory'],
                                    'CompID' => $comp_id,
                                    'AddedBy' => $this->userdata['ID'],
                                    'AddedDate' => date('Y-m-d H:i:s')
                                ];
                                
                                $item_category_id = $this->item_model->saveItemCategory($item_category_data, $comp_id);
                            }
                        }

                        if(!empty($worksheet_data[$i]['UOM'])){
                            $uom_id = $uom_model->checkUOM($worksheet_data[$i]['UOM'],$this->userdata['CompID']);
                            if(empty($uom_id)){
                                $uom_data = [
                                    'UOM' => $worksheet_data[$i]['UOM'],
                                    'CompID' => $this->userdata['CompID'],
                                    'AddedBy' => $this->userdata['ID'],
                                    'AddedDate' => date('Y-m-d H:i:s')
                                ];

                                $uom_id = $uom_model->saveUOM($uom_data);
                            }
                        }

                        $item_data = [
                            'CompID' => $comp_id,
                            'Item' => $worksheet_data[$i]['Item'],
                            'InternalReference' => (!empty($worksheet_data[$i]['InternalReference']))?$worksheet_data[$i]['InternalReference']:null,
                            'UOMID' => (!empty($uom_id['UOMID']))?$uom_id['UOMID']:null,
                            'ItemCategoryMasterID' => $item_category_id,
                            'ItemType' => $worksheet_data[$i]['Type'],
                            'HSN' => $worksheet_data[$i]['HSN'],
                            'Qty' => (!empty($worksheet_data[$i]['Qty']))?$worksheet_data[$i]['Qty']:0,
                            'BarcodeNo' => (!empty($worksheet_data[$i]['BarcodeNo']))?$worksheet_data[$i]['BarcodeNo']:null,
                            'BuyingPrice' => (!empty($worksheet_data[$i]['BuyingPricePerUnit']))?$worksheet_data[$i]['BuyingPricePerUnit']:null,
                            'Price' => (!empty($worksheet_data[$i]['SellingPricePerUnit']))?$worksheet_data[$i]['SellingPricePerUnit']:null,
                            'AddedBy' => $this->userdata['ID'],
                            'AddedDate' => date('Y-m-d H:i:s'),
                        ];

                        if($item_data['ItemType'] == 'Good'){
                            $item_data['IsPerishable'] = (!empty($worksheet_data[$i]['IsPerishable'] && in_array($worksheet_data[$i]['IsPerishable'], ['Yes','yes'])))?'1':null;
                        }
                        
                        echo "<pre>";
                        print_r($item_data);

                        $item_id = $this->item_model->saveItem($item_data,$comp_id,$item_id);

                        $imported_items_count += 1;

                        if(!empty($worksheet_data[$i]['Tax'])){
                            /* Accepts "18", "GST:18" or the legacy "CGST:9|SGST:9"; stored as one GST rate. */
                            $tax_names = []; $tax_pcts = [];
                            foreach (explode('|', str_replace(' ','',$worksheet_data[$i]['Tax'])) as $tax_token) {
                                $tax_split = explode(':', $tax_token);
                                if(count($tax_split) == 1 && is_numeric($tax_split[0])){
                                    $tax_names[] = 'GST'; $tax_pcts[] = $tax_split[0];
                                }else{
                                    $tax_names[] = $tax_split[0]; $tax_pcts[] = (!empty($tax_split[1]))?$tax_split[1]:'0';
                                }
                            }

                            $imported_gst_rate = gst_total_rate($tax_names,$tax_pcts);
                            if(!empty($imported_gst_rate)){
                                $item_taxes_data[] = [
                                    'ItemID' => $item_id,
                                    'Tax' => 'GST',
                                    'TaxPercentage' => $imported_gst_rate,
                                ];
                            }
                        }
                    }
                }
            }

            if(!empty($item_taxes_data)){
                $this->item_model->saveItemTaxesBulk($item_taxes_data);
            }

            if(empty($error_arr)){
                $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Items Imported Successfully!']);
            }else{
                $error_msg = ($imported_items_count > 0)?$imported_items_count.' Items Imported Successfully but following problems need to be fixed!':'No items were imported, Kindly fix the following problems.';
                $this->session->setFlashdata('excel_err',['status' => false,'msg' => $error_msg,'data' => $error_arr]);
            }

            $this->response->redirect(base_url('manage-items'));
        }
    }

    public function deleteItem($item_id){

        if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page";
            exit;
        }

        $subscription_time_left = subscription_time_left();

        $comp_id = $this->userdata['CompID'];

        $item_details = $this->item_model->fetchItemData($item_id,$comp_id);
        if(empty($item_details)){
            echo "Either the item does not exist or does not belong to you.";
            exit;
        }

        if(!empty($item_details)){
            $this->item_model->deleteItem($item_id,$comp_id);
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Item deleted successfully!']);
        }else{
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Either the Item Does not Exist or Does not Belong to You.']);
        }

        $this->response->redirect(base_url('manage-items'));
    }
}