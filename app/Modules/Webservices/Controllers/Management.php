<?php 

namespace Modules\Webservices\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\respondTrait;

class Management extends ResourceController {
    function __construct()
	{
		$this->session = \Config\Services::session();
        $this->user_data = $this->session->get('user_data');
        if(empty($this->user_data['ID'])){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Invalid User',
                 'data' => []
             ], 401);
            return false;
        }

        $this->roles_model = new \Modules\Management\Models\Roles_model();
        $this->industries_model = new \Modules\Management\Models\Industries_model();
        $this->services_model = new \Modules\Management\Models\Services_model();
        $this->uom_model = new \Modules\Management\Models\Uom_model();
        $this->asset_class_model = new \Modules\Management\Models\Asset_class_model();
        $this->asset_type_model = new \Modules\Management\Models\Asset_type_model();

        $this->form_validation = \Config\Services::validation();
	}

    public function save_role(){
        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] <= 0 && $subscription_time_left['months'] <= 0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
            return $this->respond([
                'status' => false,
                'msg' => 'Kindly re-new your subscription to start adding roles.',
                'error' => []
            ], 403);
        }

        $this->form_validation->setRule('Role', 'Role', 'required|validateRole[0]');

        if (!$this->form_validation->withRequest($this->request)->run()){
            return $this->respond([
                'status' => false,
                'msg' => 'Validation error',
                'err' => validation_errors()
            ], 501);
        }else{
            $role_data = [
                'Role' => $this->request->getPost('Role'),
                'CompID' => $this->user_data['CompID'],
                'AddedBy' => $this->user_data['ID'],
                'AddedDate' => date('Y-m-d H:i:s')
            ];

            $role_id = $this->roles_model->saveRole($role_data);

            return $this->respond([
                'status' => false,
                'msg' => 'Role added successfully!.',
                'data' => [
                    'RoleID' => $role_id
                ]
            ], 200);
        }
    }

    public function save_industry(){
        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] <= 0 && $subscription_time_left['months'] <= 0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
            return $this->respond([
                'status' => false,
                'msg' => 'Kindly re-new your subscription to start adding Business industries.',
                'error' => []
            ], 403);
        }

        $this->form_validation->setRule('BusinessIndustry', 'BusinessIndustry', 'required|validateBusinessIndustry[0]');

        if (!$this->form_validation->withRequest($this->request)->run()){
            return $this->respond([
                'status' => false,
                'msg' => 'Validation error',
                'err' => validation_errors()
            ], 501);
        }else{
            $business_industry_data = [
                'BusinessIndustry' => $this->request->getPost('BusinessIndustry'),
                'CompID' => $this->user_data['CompID'],
                'AddedBy' => $this->user_data['ID'],
                'AddedDate' => date('Y-m-d H:i:s')
            ];

            $business_industry_id = $this->industries_model->saveIndustry($business_industry_data);

            return $this->respond([
                'status' => false,
                'msg' => 'Industry added successfully!.',
                'data' => [
                    'BusinessIndustryID' => $business_industry_id
                ]
            ], 200);
        }
    }

    public function get_roles(){
        $offset = $this->request->getGet('iDisplayStart');

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch')
            ];
        }else{
            $limit = 10;
            $filter = [];
        }

        $sort_by = '';
        $sort_order = sort_direction($this->request->getGet('sSortDir_0'));

        switch ($this->request->getGet('iSortCol_0')) {
            case '1':
                $sort_by = 'RM.Role';
                break;
            case '2':
                $sort_by = 'RU.Name';
                break;
            
            default:
                // code...
                break;
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->roles_model->fetchRolesList($this->user_data['CompID'],$subscription_end_date,0,0,$filter,true);

        $roles_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->roles_model->fetchRolesList($this->user_data['CompID'],$subscription_end_date,$limit,$offset,$filter,0,$sort_by,$sort_order)
        ];
        
        return $this->respond($roles_list, 200);
    }

    public function get_industries(){
        $offset = $this->request->getGet('iDisplayStart');

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch')
            ];
        }else{
            $limit = 10;
            $filter = [];
        }

        $sort_by = '';
        $sort_order = sort_direction($this->request->getGet('sSortDir_0'));

        switch ($this->request->getGet('iSortCol_0')) {
            case '1':
                $sort_by = 'BIM.BusinessIndustry';
                break;
            case '2':
                $sort_by = 'RU.Name';
                break;
            
            default:
                // code...
                break;
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->industries_model->fetchIndustriesList($this->user_data['CompID'],$subscription_end_date,0,0,$filter,true);

        $industries_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->industries_model->fetchIndustriesList($this->user_data['CompID'],$subscription_end_date,$limit,$offset,$filter,0,$sort_by,$sort_order)
        ];
        
        return $this->respond($industries_list, 200);
    }

    public function save_service(){
        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] <= 0 && $subscription_time_left['months'] <= 0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
            return $this->respond([
                'status' => false,
                'msg' => 'Kindly re-new your subscription to start adding services.',
                'error' => []
            ], 403);
        }

        $this->form_validation->setRule('ServiceType', 'Service', 'required|validateService[0]');

        if (!$this->form_validation->withRequest($this->request)->run()){
            return $this->respond([
                'status' => false,
                'msg' => 'Validation error',
                'err' => validation_errors()
            ], 501);
        }else{
            $service_data = [
                'ServiceType' => $this->request->getPost('ServiceType'),
                'CompID' => $this->user_data['CompID'],
                'AddedBy' => $this->user_data['ID'],
                'AddedDate' => date('Y-m-d H:i:s')
            ];

            $service_id = $this->services_model->saveService($service_data);

            return $this->respond([
                'status' => false,
                'msg' => 'Service added successfully!.',
                'data' => [
                    'ServiceID' => $service_id
                ]
            ], 200);
        }
    }

    public function get_services(){
        $offset = $this->request->getGet('iDisplayStart');

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch')
            ];
        }else{
            $limit = 10;
            $filter = [];
        }

        $sort_by = '';
        $sort_order = sort_direction($this->request->getGet('sSortDir_0'));

        switch ($this->request->getGet('iSortCol_0')) {
            case '1':
                $sort_by = 'SM.ServiceType';
                break;
            case '2':
                $sort_by = 'RU.Name';
                break;
            
            default:
                // code...
                break;
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->services_model->fetchServicesList($this->user_data['CompID'],$subscription_end_date,0,0,$filter,true);

        $services_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->services_model->fetchServicesList($this->user_data['CompID'],$subscription_end_date,$limit,$offset,$filter,0,$sort_by,$sort_order)
        ];
        
        return $this->respond($services_list, 200);
    }

    public function get_uoms(){
        $offset = $this->request->getGet('iDisplayStart');

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch')
            ];
        }else{
            $limit = 10;
            $filter = [];
        }

        $sort_by = '';
        $sort_order = sort_direction($this->request->getGet('sSortDir_0'));

        switch ($this->request->getGet('iSortCol_0')) {
            case '1':
                $sort_by = 'UOM.UOM';
                break;
            case '2':
                $sort_by = 'RU.Name';
                break;
            
            default:
                // code...
                break;
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->uom_model->fetchUOMsList($this->user_data['CompID'],$subscription_end_date,0,0,$filter,true);

        $roles_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->uom_model->fetchUOMsList($this->user_data['CompID'],$subscription_end_date,$limit,$offset,$filter,0,$sort_by,$sort_order)
        ];
        
        return $this->respond($roles_list, 200);
    }
    
    public function save_uom(){
        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] <= 0 && $subscription_time_left['months'] <= 0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
            return $this->respond([
                'status' => false,
                'msg' => 'Kindly re-new your subscription to start adding UOMs.',
                'error' => []
            ], 403);
        }

        $this->form_validation->setRule('UOM', 'UOM', 'required|validateUOM[0]');

        if (!$this->form_validation->withRequest($this->request)->run()){
            return $this->respond([
                'status' => false,
                'msg' => 'Validation error',
                'err' => validation_errors()
            ], 501);
        }else{
            $uom_data = [
                'UOM' => $this->request->getPost('UOM'),
                'CompID' => $this->user_data['CompID'],
                'AddedBy' => $this->user_data['ID'],
                'AddedDate' => date('Y-m-d H:i:s')
            ];

            $uom_id = $this->uom_model->saveUOM($uom_data);

            return $this->respond([
                'status' => false,
                'msg' => 'UOM added successfully!.',
                'data' => [
                    'UOMID' => $uom_id
                ]
            ], 200);
        }
    }
    
    public function get_asset_classes(){
        $offset = $this->request->getGet('iDisplayStart');

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch')
            ];
        }else{
            $limit = 10;
            $filter = [];
        }

        $sort_by = '';
        $sort_order = sort_direction($this->request->getGet('sSortDir_0'));

        switch ($this->request->getGet('iSortCol_0')) {
            case '1':
                $sort_by = 'ACM.AssetClass';
                break;
            case '2':
                $sort_by = 'RU.Name';
                break;
            
            default:
                // code...
                break;
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->asset_class_model->fetchAssetClassList($this->user_data['CompID'],$subscription_end_date,0,0,$filter,true);

        $asset_class_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->asset_class_model->fetchAssetClassList($this->user_data['CompID'],$subscription_end_date,$limit,$offset,$filter,0,$sort_by,$sort_order)
        ];
        
        return $this->respond($asset_class_list, 200);
    }
    
    public function get_asset_types(){
        $offset = $this->request->getGet('iDisplayStart');

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch')
            ];
        }else{
            $limit = 10;
            $filter = [];
        }

        $sort_by = '';
        $sort_order = sort_direction($this->request->getGet('sSortDir_0'));

        switch ($this->request->getGet('iSortCol_0')) {
            case '1':
                $sort_by = 'AT.AssetTypeId';
                break;
            case '2':
                $sort_by = 'RU.Name';
                break;

            default:
                // code...
                break;
        }
        // echo 1;
        // exit;

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->asset_type_model->fetchAssetTypeList($this->user_data['CompID'],$subscription_end_date,0,0,$filter,true);

        $asset_type_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->asset_type_model->fetchAssetTypeList($this->user_data['CompID'],$subscription_end_date,$limit,$offset,$filter,0,$sort_by,$sort_order)
        ];
        
        return $this->respond($asset_type_list, 200);
    }
    
    public function get_depreciation_act_asset_classes(){
        $comp_id = $this->user_data['CompID'];
        $asset_depreciation_act_id = $this->request->getGet('AssetDepreciationActID');
        
        if(empty($asset_depreciation_act_id)){
            return $this->respond([
                'status' => false,
                'msg' => 'AssetDepreciationActID is required.',
                'data' => []
            ],501);
        }else{
            return $this->respond([
                'status' => true,
                'msg' => 'Following are the asset classes!',
                'data' => $this->asset_class_model->fetchAssetClasses($asset_depreciation_act_id,$comp_id)
            ], 200);
        }
    }

    public function get_asset_class_type(){
        
        $asset_class_id = $this->request->getGet('AssetClassID');

        if(empty($asset_class_id)){
            return $this->respond([
                'status' => false,
                'msg' => 'AssetClassID is required',
                'err' => ''
            ], 501);
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];
        
        return $this->respond([
            'status' => true,
            'msg' => 'Following are the asset class types',
            'data' => $this->asset_type_model->fetchClassAssetTypes($asset_class_id,$subscription_end_date,$this->user_data['CompID'])
        ], 200);
    }
    
    public function get_asset_depreciation_rate(){
        $asset_type_id = $this->request->getGet('AssetTypeID');
        $asset_depreciation_method_id = $this->request->getGet('AssetDepreciationMethodID');

        if(empty($asset_type_id)){
            return $this->respond([
                'status' => false,
                'msg' => 'AssetTypeID is required',
                'err' => ''
            ], 501);
        }
        
        if(empty($asset_depreciation_method_id)){
            return $this->respond([
                'status' => false,
                'msg' => 'AssetDepreciationMethodID is required',
                'err' => ''
            ], 501);
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];
        
        return $this->respond([
            'status' => true,
            'msg' => 'Following are the asset class types',
            'data' => $this->asset_type_model->fetchAssetTypeDepreciationRate($asset_type_id,$asset_depreciation_method_id)
        ], 200);
    }

    /* Depreciation schedule for what is on the asset form (nothing is saved). The same engine the saved asset uses. */
    public function depreciation_schedule(){
        $comp_id = $this->user_data['CompID'];
        $act_id = (int)$this->request->getGet('AssetDepreciationActID');
        $type_id = (int)$this->request->getGet('AssetTypeID');
        $cost = (float)$this->request->getGet('Cost');
        $date = (string)$this->request->getGet('PutToUseDate');

        $type = $this->asset_type_model->fetchUsableAssetType($type_id,$comp_id);
        $date_ok = (preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) && strtotime($date) !== false);

        if(!in_array($act_id,[1,2],true) || empty($type) || $cost <= 0 || !$date_ok){
            return $this->respond(['status' => false, 'msg' => 'Select the Act, asset type, cost and date put to use.', 'data' => []], 200);
        }

        $it_rate = $this->asset_type_model->fetchAssetTypeDepreciationRate($type_id,\App\Libraries\Depreciation::METHOD_WDV);
        $resolved = \App\Libraries\Depreciation::resolve([
            'act_id' => $act_id,
            'method' => $this->request->getGet('AssetDepreciationMethodID'),
            'life' => $this->request->getGet('UsefulLife'),
            'residual_pct' => $this->request->getGet('ResidualPercentage'),
            'shift' => $this->request->getGet('ShiftType'),
            'additional' => $this->request->getGet('AdditionalDepreciation'),
            'cash_paid' => $this->request->getGet('CashPaidAmount'),
            'cost' => $cost,
        ], $type, $it_rate['RateOfDepreciation'] ?? 0);

        $rows = \App\Libraries\Depreciation::schedule([
            'act_id' => $resolved['act_id'], 'cost' => $cost, 'put_to_use' => $date, 'method' => $resolved['method'],
            'rate' => $resolved['rate'], 'life' => $resolved['life'], 'residual_pct' => $resolved['residual_pct'],
            'shift' => $resolved['shift'], 'additional' => $resolved['additional'], 'cash_paid' => $resolved['cash_paid'],
        ]);

        return $this->respond([
            'status' => true,
            'msg' => 'Depreciation schedule',
            'data' => [
                'rate' => $resolved['rate'], 'method' => $resolved['method'], 'life' => $resolved['life'], 'residual_pct' => $resolved['residual_pct'],
                'allows_shift' => !empty($type['AllowsShiftLoading']), 'allows_additional' => !empty($type['AllowsAdditionalDepreciation']),
                'rows' => $rows,
            ]
        ], 200);
    }

    public function save_asset_class(){
        $act_id = (int)$this->request->getPost('AssetDepreciationActID');
        $asset_class = trim((string)$this->request->getPost('AssetClass'));
        $comp_id = $this->user_data['CompID'];

        $errors = [];
        if(!in_array($act_id,[1,2],true)){ $errors['AssetDepreciationActID'] = 'Select the Act.'; }
        if($asset_class === '' || strlen($asset_class) > 200){ $errors['AssetClass'] = 'Enter the asset class (up to 200 characters).'; }
        elseif($act_id && !empty($this->asset_class_model->checkDuplicateAssetClass($asset_class,$comp_id,$act_id))){ $errors['AssetClass'] = 'This asset class already exists under this Act.'; }

        if(!empty($errors)){
            return $this->respond(['status' => false, 'msg' => 'Validation error', 'err' => $errors], 501);
        }

        $asset_class_id = $this->asset_class_model->saveAssetClass([
            'AssetClass' => $asset_class,
            'AssetDepreciationActID' => $act_id,
            'CompID' => $comp_id,
            'AddedByRegisteredUserID' => $this->user_data['ID'],
            'AddedByRegisteredUserDate' => date('Y-m-d H:i:s'),
        ]);

        return $this->respond(['status' => true, 'msg' => 'Asset class added successfully!', 'data' => $asset_class_id], 200);
    }

    /* A company's own asset type: useful life (Companies Act) or block rate (Income Tax Act), and the rates derived from it. */
    public function save_asset_type(){
        $comp_id = $this->user_data['CompID'];
        $asset_class_id = (int)$this->request->getPost('AssetClassID');
        $asset_type = trim((string)$this->request->getPost('AssetType'));

        $class = $this->finance_db_fetch_class($asset_class_id,$comp_id);
        $errors = [];
        if(empty($class)){ $errors['AssetClassText'] = 'Select an asset class first.'; }
        if($asset_type === '' || strlen($asset_type) > 250){ $errors['AssetType'] = 'Enter the asset type.'; }
        elseif(!empty($class) && !empty($this->asset_type_model->checkDuplicateAssetType($asset_type,$comp_id,$asset_class_id))){ $errors['AssetType'] = 'This asset type already exists in this class.'; }

        $is_it = (!empty($class) && (int)$class['AssetDepreciationActID'] === \App\Libraries\Depreciation::ACT_INCOME_TAX);
        $life = (float)$this->request->getPost('UsefulLife');
        $rate = (float)$this->request->getPost('RateOfDepreciation');
        $residual = $this->request->getPost('ResidualPercentage');
        $residual = ($residual === null || $residual === '') ? 5.0 : min(\App\Libraries\Depreciation::MAX_RESIDUAL_PCT, max(0, (float)$residual));

        if(!empty($class)){
            if($is_it && ($rate <= 0 || $rate > 100)){ $errors['RateOfDepreciation'] = 'Enter the Income Tax block rate (0 to 100%).'; }
            if(!$is_it && ($life <= 0 || $life > 100)){ $errors['UsefulLife'] = 'Enter the useful life in years.'; }
        }

        if(!empty($errors)){
            return $this->respond(['status' => false, 'msg' => 'Validation error', 'err' => $errors], 501);
        }

        $asset_type_id = $this->asset_type_model->saveAssetType([
            'AssetClassID' => $asset_class_id,
            'AssetType' => $asset_type,
            'CompID' => $comp_id,
            'UsefulLife' => $is_it ? null : (int)round($life),
            'ResidualPercentage' => $is_it ? 0 : $residual,
            'AllowsAdditionalDepreciation' => ($is_it && $this->request->getPost('AllowsAdditionalDepreciation')) ? 1 : 0,
            'AllowsShiftLoading' => (!$is_it && $this->request->getPost('AllowsShiftLoading')) ? 1 : 0,
            'AddedByRegisteredUserID' => $this->user_data['ID'],
            'AddedByRegisteredUserDate' => date('Y-m-d H:i:s'),
        ]);

        $rates = $is_it ? [\App\Libraries\Depreciation::METHOD_WDV => $rate]
                        : [\App\Libraries\Depreciation::METHOD_SLM => \App\Libraries\Depreciation::slmRate((int)round($life),$residual)];
        if(!$is_it && $residual > 0){ $rates[\App\Libraries\Depreciation::METHOD_WDV] = \App\Libraries\Depreciation::wdvRate((int)round($life),$residual); }
        $this->asset_type_model->saveAssetTypeRates($asset_type_id,$rates);

        return $this->respond(['status' => true, 'msg' => 'Asset type added successfully!', 'data' => $asset_type_id], 200);
    }

    /* A class the company may use: a shared one (no CompID) or its own. */
    private function finance_db_fetch_class($asset_class_id,$comp_id){
        return \Config\Database::connect()->table(ASSET_CLASS_MASTER)
                    ->select('AssetClassID,AssetDepreciationActID')
                    ->where('(CompID is null or CompID = '.(int)$comp_id.')')
                    ->getWhere(['AssetClassID' => $asset_class_id])->getRowArray();
    }
}