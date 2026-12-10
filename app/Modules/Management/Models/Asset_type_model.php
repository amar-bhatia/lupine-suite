<?php

namespace Modules\Management\Models;

use \CodeIgniter\Model;

class Asset_type_model extends Model {
    function __construct()
	{
        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;

        $this->finance_db = \Config\Database::connect();
        $this->finance_db_name = $this->finance_db->database;
	}

    public function fetchAssetTypeList($comp_id,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false,$sort_by = '',$sort_order = ''){

        $builder = $this->finance_db->table(ASSET_TYPE.' AT');

        if($count == false){
            $query = $builder->groupBy('AT.AssetTypeID')
                             ->limit($limit,$offset);
        }
        
        if(!empty($filter['search_txt'])){
            $search_txt = $this->finance_db->escapeString($filter['search_txt']);
            $query = $builder->where('(AT.AssetTypeID like "%'.$search_txt.'%" or RU.Name like "%'.$search_txt.'%")');
        }

        if(!empty($sort_by) && !empty($sort_order)){
            $builder->orderBy($sort_by, $sort_order);
        }
        
      $select = ($count == false) ? 'AT.AssetTypeID, AT.AssetType, ACM.AssetClass, RU.Name, ADCA.AssetDepreciationAct' : 'count(DISTINCT(AT.AssetClassID)) as total_rows';

      $query = $builder->select($select)
            ->join($this->db_name . '.' . REGISTERED_USERS . ' RU', 'RU.ID = AT.AddedByRegisteredUserID', 'left')
            ->join(ASSET_CLASS_MASTER.' ACM', 'ACM.AssetClassID = AT.AssetClassID', 'left')
            ->join(ASSET_DEPRECIATION_ACTS_MASTER.' ADCA', 'ADCA.AssetDepreciationActID = ACM.AssetDepreciationActID', 'left')
            ->getWhere(['AT.CompID' => $comp_id, 'AT.AddedByRegisteredUserDate <=' => $subscription_end_date])
            ->getResultArray();

        
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function checkDuplicateAssetType($asset_type,$comp_id,$asset_class_id,$asset_type_id = 0){

        $query = $this->finance_db->table(ASSET_TYPE)
                                  ->select('AssetTypeID')
                                  ->where('(CompID is null or CompID = "'.$comp_id.'")')
                                  ->getWhere(['AssetType' => $asset_type,'AssetClassID' => $asset_class_id, 'AssetTypeID !=' => $asset_type_id])
                                  ->getRowArray();

        return $query;
    }

    public function fetchAssetTypes($comp_id = 0){
        $builder = $this->finance_db->table(ASSET_TYPE);

        $query = $builder->select('AssetTypeID,AssetType')
                         ->where('(CompID is null or CompID = "'.$comp_id.'")')
                         ->get()
                         ->getResultArray();

        return $query;
    }

    public function saveAssetType($asset_type_data, $asset_type_id = 0){
        if(empty($asset_type_id)){
            $this->finance_db->table(ASSET_TYPE)->insert($asset_type_data);
            return $this->finance_db->insertID();
        }else{
            $this->finance_db->table(ASSET_TYPE)->update($asset_type_data,['AssetTypeID' => $asset_type_id,'CompID' => $asset_type_data['CompID']]);
            return $asset_type_id;
        }
    }

    public function fetchAssetTypeData($asset_type_id, $comp_id = 0){
        $builder = $this->finance_db->table(ASSET_TYPE.' AT');
        
        if(!empty($comp_id)){
            $query = $builder->where('AT.CompID',$comp_id);
        }
        
        $query = $builder->select('AT.AssetTypeID,AT.AssetType,AT.UsefulLife,AT.ResidualPercentage,AT.AllowsAdditionalDepreciation,AT.AllowsShiftLoading,AT.IsDepreciable')
                         ->getWhere(['AT.AssetTypeID' => $asset_type_id])
                         ->getRowArray();
        return $query;
    }

    public function deleteAssetType($asset_type_id){
        $this->finance_db->table(ASSET_TYPE)->delete(['AssetTypeID' => $asset_type_id]);
    }

    public function fetchClassAssetTypes($asset_class_id,$subscription_end_date,$comp_id){
        $query = $this->finance_db->table(ASSET_TYPE.' AT')
                               ->select('AT.AssetTypeID,AT.AssetType,AT.UsefulLife,AT.ResidualPercentage,AT.AllowsAdditionalDepreciation,AT.AllowsShiftLoading,AT.IsDepreciable')
                               ->where('(AT.CompID is NULL OR AT.CompID = "'.$comp_id.'")')
                               ->getWhere(['AT.AssetClassID' => $asset_class_id])
                               ->getResultArray();
                               
        return $query;
    }
    
    /* Same as fetchAssetTypeData but refuses another company's custom type. */
    public function fetchUsableAssetType($asset_type_id,$comp_id){
        return $this->finance_db->table(ASSET_TYPE.' AT')
                                ->select('AT.AssetTypeID,AT.AssetClassID,AT.AssetType,AT.UsefulLife,AT.ResidualPercentage,AT.AllowsAdditionalDepreciation,AT.AllowsShiftLoading,AT.IsDepreciable')
                                ->where('(AT.CompID is NULL OR AT.CompID = '.(int)$comp_id.')')
                                ->getWhere(['AT.AssetTypeID' => $asset_type_id])
                                ->getRowArray();
    }

    public function saveAssetTypeRates($asset_type_id,$rates){
        $this->finance_db->table(ASSET_TYPE_DEPRECIATION_METHOD_RATES)->delete(['AssetTypeID' => $asset_type_id]);
        $batch = [];
        foreach($rates as $method_id => $rate){ $batch[] = ['AssetTypeID' => $asset_type_id,'AssetDepreciationMethodID' => $method_id,'RateOfDepreciation' => $rate]; }
        if(!empty($batch)){ $this->finance_db->table(ASSET_TYPE_DEPRECIATION_METHOD_RATES)->insertBatch($batch); }
    }

    public function fetchAssetTypeDepreciationRate($asset_type_id,$asset_depreciation_method_id){
        $query = $this->finance_db->table(ASSET_TYPE_DEPRECIATION_METHOD_RATES)
                                  ->select('RateOfDepreciation')
                                  ->getWhere(['AssetTypeID' => $asset_type_id, 'AssetDepreciationMethodID' => $asset_depreciation_method_id])
                                  ->getRowArray();
        return $query;
    }
}