<?php

namespace Modules\Management\Models;

use \CodeIgniter\Model;

class Asset_class_model extends Model {
    function __construct()
	{
        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;

        $this->finance_db = \Config\Database::connect();
        $this->finance_db_name = $this->finance_db->database;
	}

    public function fetchAssetClassList($comp_id,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false,$sort_by = '',$sort_order = ''){

        $builder = $this->finance_db->table(ASSET_CLASS_MASTER.' ACM');

        if($count == false){
            $query = $builder->groupBy('ACM.AssetClassID')
                             ->limit($limit,$offset);
        }
        
        if(!empty($filter['search_txt'])){
            $search_txt = $this->finance_db->escapeString($filter['search_txt']);
            $query = $builder->where('(ACM.AssetClass like "%'.$search_txt.'%" or RU.Name like "%'.$search_txt.'%")');
        }

        if(!empty($sort_by) && !empty($sort_order)){
            $builder->orderBy($sort_by, $sort_order);
        }
        
        $select = ($count == false)?'ACM.AssetClassID,ACM.AssetClass,RU.Name,ADCA.AssetDepreciationAct':'count(DISTINCT(ACM.AssetClassID)) as total_rows';

        $query = $builder->select($select)
                         ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = ACM.AddedByRegisteredUserID','left')
                         ->join(ASSET_DEPRECIATION_ACTS_MASTER.' ADCA', 'ADCA.AssetDepreciationActID = ACM.AssetDepreciationActID', 'left')
                         ->getWhere(['ACM.CompID' => $comp_id,'ACM.AddedByRegisteredUserDate <=' => $subscription_end_date])
                         ->getResultArray();
        
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function checkDuplicateAssetClass($asset_class,$comp_id,$asset_depreciation_act_id,$asset_class_id = 0){
        $query = $this->finance_db->table(ASSET_CLASS_MASTER)
                                  ->select('AssetClassID')
                                  ->where('(CompID is null or CompID = "'.$comp_id.'")')
                                  ->getWhere(['AssetClass' => $asset_class,'AssetDepreciationActID' => $asset_depreciation_act_id, 'AssetClassID !=' => $asset_class_id])
                                  ->getRowArray();

        return $query;
    }

    public function fetchAssetClasses($asset_depreciation_act_id,$comp_id = 0){
        $builder = $this->finance_db->table(ASSET_CLASS_MASTER);

        $query = $builder->select('AssetClassID,AssetClass')
                         ->where('(CompID is null or CompID = "'.$comp_id.'")')
                         ->getWhere(['AssetDepreciationActID' => $asset_depreciation_act_id])
                         ->getResultArray();

        return $query;
    }

    public function saveAssetClass($asset_class_data, $asset_class_id = 0){
        if(empty($asset_class_id)){
            $this->finance_db->table(ASSET_CLASS_MASTER)->insert($asset_class_data);
            return $this->finance_db->insertID();
        }else{
            $this->finance_db->table(ASSET_CLASS_MASTER)->update($asset_class_data,['AssetClassID' => $asset_class_id,'CompID' => $asset_class_data['CompID']]);
            return $asset_class_id;
        }
    }

    public function fetchAssetClassData($asset_class_id, $comp_id){
        $query = $this->finance_db->table(ASSET_CLASS_MASTER.' ACM')
                               ->select('ACM.AssetClassID,ACM.AssetClass,ACM.AssetDepreciationActID')
                               ->getWhere(['ACM.AssetClassID' => $asset_class_id,'ACM.CompID' => $comp_id])
                               ->getRowArray();
        return $query;
    }

    public function deleteAssetClass($asset_class_id){
        $this->finance_db->table(ASSET_CLASS_MASTER)->delete(['AssetClassID' => $asset_class_id]);
    }
}