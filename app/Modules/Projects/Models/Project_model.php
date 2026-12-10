<?php

namespace Modules\Projects\Models;

use \CodeIgniter\Model;

class Project_model extends Model {
    function __construct()
    {
        parent::__construct();
        
        $this->user_db = \Config\Database::connect();

        $this->user_db_name = $this->user_db->database;
    }

    public function saveProject($project_data, $project_id = 0){
        if(empty($project_id)){
            $this->user_db->table(PROJECTS)->insert($project_data);
            return $this->user_db->insertID();
        }else{
            $this->user_db->table(PROJECTS)->update($project_data,['ProjectID' => $project_id]);
            return $project_id;
        }
    }

    public function fetchProjectsList($logged_in_user_data,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false){
        
        $builder = $this->user_db->table(PROJECTS.' P');

        if($count == false){
           $query = $builder->groupBy('P.ProjectID')
                            ->orderBy('P.ProjectID','DESC')
                            ->limit($limit,$offset);
        }

        if($logged_in_user_data['Privilege'] != 'Admin'){
            $query = $builder->where('(P.AddedBy = "'.$logged_in_user_data['ID'].'")');
        }
        
        if(!empty($filter['search_txt'])){
           $query = $builder->where('(P.Project like "%'.$this->user_db->escapeString($filter['search_txt']).'%" or C.ClientName like "%'.$this->user_db->escapeString($filter['search_txt']).'%")');
        }
        
        $select = ($count == false)?'P.ProjectID,P.Project,C.ClientName':'count(DISTINCT(P.ProjectID)) as total_rows';
       $query = $builder->select($select)
                        ->join(CLIENTS.' C','C.ClientID = P.CLientID','left')
                               
                        ->getWhere(['P.AddedDate <=' => $subscription_end_date,'P.CompID' => $logged_in_user_data['CompID']])
                        ->getResultArray();
        
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function fetchProjectData($logged_in_user_data,$project_id)
    {
        $query = $this->user_db->table(PROJECTS.' P')
                               ->select('P.ClientID,P.Project,P.ProjectDesc')
                               ->getWhere(['P.ProjectID' => $project_id,'P.CompID' => $logged_in_user_data['CompID']])
                               ->getRowArray();

        return $query;
    }

    public function deleteProject($project_id){
        $this->user_db->table(PROJECTS)->delete(['ProjectID' => $project_id]);
    }
    
    public function fetchClientProjects($client_id){
        $query = $this->user_db->table(PROJECTS.' P')
                               ->select('ProjectID,Project')
                               ->getWhere(['ClientID' => $client_id])
                               ->getResultArray();
        
        return $query;
    }
}