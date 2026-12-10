<?php

namespace Modules\Management\Models;

use \CodeIgniter\Model;

class Uom_model extends Model {
    function __construct()
	{
		parent::__construct();

        $this->inventory_db = \Config\Database::connect();
        $this->inventory_db_name = $this->inventory_db->database;

        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;
	}

	public function saveUOM($uom_data, $uom_id = 0){
        if(empty($uom_id)){
            $this->inventory_db->table(UOM_MASTER)->insert($uom_data);
            return $this->inventory_db->insertID();
        }else{
            $this->inventory_db->table(UOM_MASTER)->update($uom_data,['UOMID' => $uom_id]);
            return $uom_id;
        }
    }

    public function checkUOM($uom,$comp_id, $uom_id = 0){
        $builder = $this->inventory_db->table(UOM_MASTER.' UM');

        if(!empty($uom_id)){
            $query = $builder->where('UM.UOMID !=',$uom_id);
        }

        $query = $builder->select('UM.UOMID')
        				 ->where('UM.UOM',$uom)
                         ->where('(UM.CompID = "'.$comp_id.'" or UM.CompID is null)')
                         ->get()
                         ->getRowArray();

        return $query;
    }

    public function fetchUOMsList($comp_id,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false,$sort_by = '',$sort_order = ''){

        $builder = $this->inventory_db->table(UOM_MASTER.' UM');

        if($count == false){
            $query = $builder->groupBy('UM.UOMID')
                             ->limit($limit,$offset);
        }
        
        if(!empty($filter['search_txt'])){
            $search_txt = $this->inventory_db->escapeString($filter['search_txt']);
            $query = $builder->where('(UM.UOM like "%'.$search_txt.'%" or RU.Name like "%'.$search_txt.'%")');
        }

        if(!empty($sort_by) && !empty($sort_order)){
            $builder->orderBy($sort_by, $sort_order);
        }
        
        $select = ($count == false)?'UM.UOMID,UM.UOM,RU.Name':'count(DISTINCT(UM.UOMID)) as total_rows';

        $query = $builder->select($select)
                         ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = UM.AddedBy','left')
                         ->getWhere(['UM.CompID' => $comp_id,'UM.AddedDate <=' => $subscription_end_date])
                         ->getResultArray();
        
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function fetchUOMData($role_id, $comp_id){
        $query = $this->inventory_db->table(UOM_MASTER.' UM')
                               ->select('UM.UOM')
                               ->getWhere(['UM.UOMID' => $role_id,'UM.CompID' => $comp_id])
                               ->getRowArray();

        return $query;
    }

    public function deleteUOM($uom_id){
        $this->inventory_db->table(UOM_MASTER)->delete(['UOMID' => $uom_id]);
    }
}