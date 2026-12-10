<?php

namespace Modules\Leads\Models;

use \CodeIgniter\Model;

class Lead_model extends Model {

    function __construct()
    {
        $this->db = \Config\Database::connect();

        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;
    }

    public function saveLead($lead_data, $lead_id = 0){
        if($lead_id == 0){
            $this->db->table(LEADS)->insert($lead_data);
            return $this->db->insertID();
        }else{
            $this->db->table(LEADS)->update($lead_data,['LeadID' => $lead_id]);
            return $lead_id;
        }
    }

    public function fetchLeadSources(){
        $query = $this->db->table(SOURCE_MASTER)
                          ->select('SourceID,Source')
                          ->getWhere()
                          ->getResultArray();
        return $query;
    }

    public function fetchLeadStatuses(){
        $query = $this->db->table(LEAD_STATUS_MASTER)
                          ->get()
                          ->getResultArray();

        return $query;
    }

    public function fetchLeadList($comp_id,$logged_in_user_data,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false, $sort_by = '', $sort_order = ''){

        $builder = $this->db->table(LEADS.' L');
        
        if($count == false){
            $query = $builder->groupBy('L.LeadID')
                              ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = L.LeadAssignedTo','left') /* Lead Assigned to Employees join */
                              ->limit($limit,$offset);

            if(empty($sort_by)){
                $query = $builder->orderBy('(CASE WHEN LSM.LeadStatus = "Hot" THEN 1 WHEN LSM.LeadStatus = "Warm" THEN 2 WHEN LSM.LeadStatus = "Cold" THEN 3 WHEN LSM.LeadStatus = "Not Interested" THEN 4 WHEN LSM.LeadStatus = "Closed" THEN 5 END)','ASC');
            }
        }

        if($logged_in_user_data['Privilege'] != 'Admin'){
            $query = $builder->where('(L.LeadAssignedTo = "'.$logged_in_user_data['ID'].'" or L.LeadAssignedTo is null or L.LeadAssignedBy = "'.$logged_in_user_data['ID'].'")');
        }

        if(!empty($filter['LeadFormID'])){
            $query = $builder->where('L.LeadFormID',$filter['LeadFormID']);
        }

        if(!empty($filter['LeadID'])){
            $query = $builder->where('L.LeadID',$filter['LeadID']);
        }

        if(!empty($sort_by) && !empty($sort_order)){
            $builder->orderBy($sort_by, $sort_order);
        }

        if(!empty($filter['LeadAssignedTo'])){
            switch ($filter['LeadAssignedTo']) {
                case 'unassigned':
                    $query = $builder->where('L.LeadAssignedTo is null');
                    break;
                case 'assigned':
                    $query = $builder->where('L.LeadAssignedTo is not null');
                    break;
            }
        }

        if(!empty($filter['LeadStatusID'])){
            $query = $builder->where('L.LeadStatusID',$filter['LeadStatusID']);
        }

        if(!empty($filter['SourceID'])){
           $query = $builder->where('L.SourceID',$filter['SourceID']);
        }

        if(!empty($filter['RoleID'])){
           $query = $builder->where('L.RoleID',$filter['RoleID']);
        }
        
        if(!empty($filter['search_txt'])){
           $query = $builder->where('(L.ContactName like "%'.$this->db->escapeString($filter['search_txt']).'%" or L.BusinessName like "%'.$this->db->escapeString($filter['search_txt']).'%" or SM.Source like "%'.$this->db->escapeString($filter['search_txt']).'%" or L.ContactNo like "%'.$this->db->escapeString($filter['search_txt']).'%" or L.EmailID like "%'.$this->db->escapeString($filter['search_txt']).'%" or L.Website like "%'.$this->db->escapeString($filter['search_txt']).'%" or BIM.BusinessIndustry like "%'.$this->db->escapeString($filter['search_txt']).'%" or LSM.LeadStatus like "%'.$this->db->escapeString($filter['search_txt']).'%")');
        }
        
        $select = ($count == false)?'L.LeadID,L.ContactName,L.BusinessName,SM.Source,L.ContactNo,L.EmailID,L.Website,BIM.BusinessIndustry,LSM.LeadStatus,REPLACE(LeadStatus," ","-") as lead_status_class,RU.Name as LeadAssignedToEmployee,L.LeadAssignedTo':'count(DISTINCT(L.LeadID)) as total_rows';
       $query = $builder->select($select)
                               ->join($this->db_name.'.'.BUSINESS_INDUSTRY_MASTER.' BIM','BIM.BusinessIndustryID = L.BusinessIndustryID','left')
                               ->join(SOURCE_MASTER.' SM','SM.SourceID = L.SourceID','left')
                               ->join(LEAD_STATUS_MASTER.' LSM','LSM.LeadStatusID = L.LeadStatusID','left')
                               ->getWhere(['L.IsDeleted !=' => '1','L.CompID' => $comp_id,'L.AddedDate <=' => $subscription_end_date])
                               ->getResultArray();
        // echo $this->db->last_query();
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function fetchLeadDetails($lead_id,$comp_id){
        $query = $this->db->table(LEADS)
                          ->getWhere(['LeadID' => $lead_id])
                          ->getRowArray();

        return $query;
    }

    public function fetchLeadProfileDetails($lead_id,$comp_id){
        $query = $this->db->table(LEADS.' L')->select('L.ContactName,L.BusinessName,SM.Source,L.ContactNo,L.EmailID,L.Website,BIM.BusinessIndustry,LSM.LeadStatus,RU.Name,L.AddedDate,L.Requirement,CM.CountryName,STM.StateName,CYM.CityName,L.Address,RM.Role,L.LeadValue')
                          ->join($this->db_name.'.'.BUSINESS_INDUSTRY_MASTER.' BIM','BIM.BusinessIndustryID = L.BusinessIndustryID','left')
                          ->join(SOURCE_MASTER.' SM','SM.SourceID = L.SourceID','left')
                          ->join(LEAD_STATUS_MASTER.' LSM','LSM.LeadStatusID = L.LeadStatusID','left')
                          ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = L.AddedBy','left')
                          ->join($this->db_name.'.'.COUNTRIES_MASTER.' CM','CM.CountryID = L.CountryID','left')
                          ->join($this->db_name.'.'.STATES_MASTER.' STM','STM.StateID = L.StateID','left')
                          ->join($this->db_name.'.'.CITIES_MASTER.' CYM','CYM.CityID = L.CityID','left')
                          ->join($this->db_name.'.'.ROLES_MASTER.' RM','RM.RoleID = L.RoleID','left')
                          ->getWhere(['L.LeadID' => $lead_id,'L.CompID' => $comp_id])
                          ->getRowArray();

        return $query;
    }

    public function fetchCallStatuses(){
        $query = $this->db->table(CALL_STATUS_MASTER)
                          ->get()
                          ->getResultArray();

        return $query;
    }

    public function saveLeadCall($lead_call_data,$call_log_id = 0){
        if(empty($call_log_id)){
            $this->db->table(CALL_LOGS)->insert($lead_call_data);
        }else{
            $this->db->table(CALL_LOGS)->update($lead_call_data,['CallLogID' => $call_log_id]);
        }

      if(!empty($lead_call_data['CallStatusID'])){
         $call_status = $this->fetchCallStatusesViaCallStatusID($lead_call_data['CallStatusID']);
         if(!empty($call_status)){
            $lead_status_id = $this->fetchLeadStatusIDViaStatus($call_status['CallStatus']);
            
            if(!empty($lead_status_id)){
                $lead_data = [
                    'LeadID' => $lead_call_data['LeadID'],
                    'LeadStatusID' => $lead_status_id['LeadStatusID']
                ];

                $this->saveLead($lead_data,$lead_call_data['LeadID']);
            }
         }
      }
    }

    public function fetchLeadCallLogs($lead_id,$comp_id, $offset = 0){
        $query = $this->db->table(CALL_LOGS.' CL')
                          ->select('CL.CallLogID,CL.LeadName,CL.CallDate,CL.CallType,CLM.CallStatus,CL.Description,RU.Name,CL.AddedDate')
                          ->join(CALL_STATUS_MASTER.' CLM','CLM.CallStatusID = CL.CallStatusID')
                          ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = CL.AddedBy','left')
                          ->join(LEADS.' L','L.LeadID = CL.LeadID','left')
                          ->limit(10,$offset)
                          ->orderBy('CL.AddedDate','DESC')
                          ->getWhere(['CL.LeadID' => $lead_id,'CL.IsDeleted !=' => '1','L.CompID' => $comp_id])
                          ->getResultArray();
        return $query;
    }

    public function fetchLeadCallLogsCount($lead_id, $comp_id){
        $query = $this->db->table(CALL_LOGS.' CL')
                          ->select('COUNT(CL.CallLogID) as total_rows')
                          ->join(LEADS.' L','L.LeadID = CL.LeadID','left')
                          ->getWhere(['CL.LeadID' => $lead_id,'L.CompID' => $comp_id])
                          ->getRowArray();
        return $query;
    }

    public function fetchMeetingStatuses(){
        $query = $this->db->table(MEETING_STATUS_MASTER)
                          ->get()
                          ->getResultArray();

        return $query;
    }

    public function fetchMeetingTypes(){
        $query = $this->db->table(MEETING_LOCATION_MASTER)
                          ->get()
                          ->getResultArray();

        return $query;
    }

    public function saveLeadMeeting($lead_meeting_data,$meeting_log_id = 0){
        if(empty($meeting_log_id)){
            $this->db->table(MEETING_LOGS)->insert($lead_meeting_data);
        }else{
            $this->db->table(MEETING_LOGS)->update($lead_meeting_data,['MeetingLogID' => $meeting_log_id]);
        }

        if(!empty($lead_meeting_data['MeetingStatusID'])){
         $meeting_status = $this->fetchMeetingStatusesViaMeetingStatusID($lead_meeting_data['MeetingStatusID']);

         if(!empty($meeting_status)){

            $lead_status_id = $this->fetchLeadStatusIDViaStatus($meeting_status['MeetingStatus']);
            if(!empty($lead_status_id)){
                $lead_data = [
                    'LeadID' => $lead_meeting_data['LeadID'],
                    'LeadStatusID' => $lead_status_id['LeadStatusID']
                ];

                $this->saveLead($lead_data,$lead_meeting_data['LeadID']);
            }
         }
      }
    }

    public function fetchLeadMeetingLogs($lead_id,$comp_id, $offset = 0){
        $query = $this->db->table(MEETING_LOGS.' ML')
                          ->select('ML.MeetingLogID,ML.LeadName,ML.MeetingDate,MLM.MeetingLocation,MSM.MeetingStatus,ML.Description,RU.Name,ML.AddedDate,MLM.MeetingLocation')
                    ->join(LEADS.' L','L.LeadID = ML.LeadID','left')
                          ->join(MEETING_STATUS_MASTER.' MSM','MSM.MeetingStatusID = ML.MeetingStatusID')
                          ->join(MEETING_LOCATION_MASTER.' MLM','MLM.MeetingLocationID = ML.MeetingLocationID')
                          ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = ML.AddedBy','left')
                          ->limit(10,$offset)
                          ->orderBy('ML.MeetingDate,ML.MeetingLogID','DESC')
                          ->getWhere(['ML.LeadID' => $lead_id,'ML.IsDeleted !=' => '1','L.CompID' => $comp_id])
                          ->getResultArray();
        return $query;
    }

    public function fetchLeadMeetingLogsCount($lead_id, $comp_id){
        $query = $this->db->table(MEETING_LOGS.' ML')
                          ->select('COUNT(ML.MeetingLogID) as total_rows')
                          ->join(LEADS.' L','L.LeadID = ML.LeadID','left')
                          ->getWhere(['ML.LeadID' => $lead_id,'L.CompID' => $comp_id])
                          ->getRowArray();
        return $query;
    }

    public function fetchCallStatusesViaCallStatusID($call_status_id){
       $query = $this->db->table(CALL_STATUS_MASTER)
                         ->select('CallStatus')
                         ->getWhere(['CallStatusID' => $call_status_id])
                         ->getRowArray();

        return $query;
    }

    public function fetchLeadStatusIDViaStatus($lead_status){
       $query = $this->db->table(LEAD_STATUS_MASTER)
                         ->getWhere(['LeadStatus' => $lead_status])
                         ->getRowArray();

        return $query;
    }

    public function fetchLeadCallDetails($call_log_id, $comp_id){
      $query = $this->db->table(CALL_LOGS.' CL')
                        ->select('CL.CallLogID')
                        ->join(LEADS.' L','L.LeadID = CL.LeadID','left')
                        ->getWhere(['CL.CallLogID' => $call_log_id, 'L.CompID' => $comp_id])
                        ->getRowArray();

      return $query;
    }

    public function fetchLeadMeetingDetails($meeting_log_id, $comp_id){
      $query = $this->db->table(MEETING_LOGS.' ML')
                        ->select('ML.MeetingLogID')
                        ->join(LEADS.' L','L.LeadID = ML.LeadID','left')
                        ->getWhere(['ML.MeetingLogID' => $meeting_log_id, 'L.CompID' => $comp_id])
                        ->getRowArray();

      return $query;
    }

    public function fetchLeadsCount($comp_id){
        $query = $this->db->table(LEADS.' L')
                          ->select('LSM.LeadStatus,count(L.LeadID) as total_rows')
                          ->join(LEAD_STATUS_MASTER.' LSM','LSM.LeadStatusID = L.LeadStatusID','left')
                          ->whereNotIn('LSM.LeadStatus',['Closed'])
                          ->groupBy('L.LeadStatusID')
                          ->getWhere(['L.IsDeleted !=' => '1','L.CompID' => $comp_id])
                          ->getResultArray();
        return $query;
    }

    public function saveLeadAssignedLogs($lead_assign_logs_data){
        $this->db->table(LEAD_ASSIGNED_LOGS)->insert($lead_assign_logs_data);
    }

    public function fetchDashboardLead($comp_id,$user_id,$subscription_end_date,$limit = 10,$offset = 0){
        $query = $this->db->table(LEADS.' L')->select('L.LeadID,L.ContactName,SM.Source,L.EmailID,L.ContactNo,LSM.LeadStatus,L.LeadAssignedTo')
                          ->join(SOURCE_MASTER.' SM','SM.SourceID = L.SourceID','left')
                          ->join(LEAD_STATUS_MASTER.' LSM','LSM.LeadStatusID = L.LeadStatusID','left')
                          ->where('L.AddedDate <=',$subscription_end_date)
                          ->where('(L.LeadAssignedTo = "'.$user_id.'" or L.LeadAssignedTo is null)')
                          ->whereIn('LSM.LeadStatus',['Hot','Warm','Cold'])
                          ->orderBy('(CASE WHEN LSM.LeadStatus = "Hot" THEN 1 WHEN LSM.LeadStatus = "Warm" THEN 2 WHEN LSM.LeadStatus = "Cold" THEN 3 END)','ASC')
                          ->limit($limit,$offset)
                          ->getWhere(['L.CompID' => $comp_id])
                          ->getResultArray();

        return $query;
    }

    public function saveLeadsBatch($lead_data){
        $this->db->table(LEADS)->insertBatch($lead_data);
    }

    public function fetchLeadFullData($comp_id,$logged_in_user_data,$subscription_end_date){

        $builder = $this->db->table(LEADS.' L');

        if($logged_in_user_data['Privilege'] != 'Admin'){
            $query = $builder->where('(L.LeadAssignedTo = "'.$logged_in_user_data['ID'].'" or L.LeadAssignedTo is null)');
        }
        
       $query = $builder->select('L.ContactName,L.BusinessName,SM.Source,L.ContactNo,L.EmailID,L.Website,BIM.BusinessIndustry,LSM.LeadStatus,RU.Name as LeadAssignedToEmployee')
                               ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = L.LeadAssignedTo','left')
                               ->join($this->db_name.'.'.BUSINESS_INDUSTRY_MASTER.' BIM','BIM.BusinessIndustryID = L.BusinessIndustryID','left')
                               ->join(SOURCE_MASTER.' SM','SM.SourceID = L.SourceID','left')
                               ->join(LEAD_STATUS_MASTER.' LSM','LSM.LeadStatusID = L.LeadStatusID','left')
                               ->groupBy('L.LeadID')
                               ->orderBy('(CASE WHEN LSM.LeadStatus = "Hot" THEN 1 WHEN LSM.LeadStatus = "Warm" THEN 2 WHEN LSM.LeadStatus = "Cold" THEN 3 WHEN LSM.LeadStatus = "Not Interested" THEN 4 WHEN LSM.LeadStatus = "Closed" THEN 5 END)','ASC')
                               ->getWhere(['L.IsDeleted !=' => '1','L.CompID' => $comp_id,'L.AddedDate <=' => $subscription_end_date])
                               ->getResultArray();
        
        return $query;
    }

    public function saveLeadForm($lead_form_data){
        $this->db->table(LEAD_FORM)->insert($lead_form_data);
        return $this->db->insertID();
    }

    public function saveLeadFormQuestions($lead_form_data){
        $this->db->table(LEAD_FORM_QUESTIONS)->insertBatch($lead_form_data);
        return $this->db->insertID();
    }

    public function fetchLeadFormList($comp_id,$logged_in_user_data,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false){
        
        $builder = $this->db->table(LEAD_FORM.' LF');

        if($count == false){
           $query = $builder->groupBy('LF.LeadFormID')
                              ->limit($limit,$offset);
        }

        if($logged_in_user_data['Privilege'] != 'Admin'){
            $query = $builder->where('(LF.AddedBy = "'.$logged_in_user_data['ID'].'")');
        }
        
        
        if(!empty($filter['search_txt'])){
           $query = $builder->where('(LF.FormName like "%'.$this->db->escapeString($filter['search_txt']).'%" or LF.FormKey like "%'.$this->db->escapeString($filter['search_txt']).'%")');
        }
        
        $select = ($count == false)?'LF.LeadFormID,LF.FormName,LF.ExpiryDate,LF.FormKey':'count(DISTINCT(LF.LeadFormID)) as total_rows';
       $query = $builder->select($select)
                               ->getWhere(['LF.CompID' => $comp_id,'LF.AddedDate <=' => $subscription_end_date])
                               ->getResultArray();
        // echo $this->db_name->last_query();
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function fetchLeadFormData($lead_form_id, $logged_in_user_data){
        
        if($logged_in_user_data['Privilege'] != 'Admin'){
            $query = $this->db->where('(LF.AddedBy = "'.$logged_in_user_data['ID'].'")');
        }

        $query = $this->db->table(LEAD_FORM.' LF')
                          ->select('LF.LeadFormID')
                          ->getWhere(['LF.LeadFormID' => $lead_form_id,'LF.AddedBy' => $logged_in_user_data['ID']])
                          ->getRowArray();

        return $query;
    }

    public function deleteLeadForm($lead_form_id){
        $this->db->table(LEAD_FORM)->delete(['LeadFormID' => $lead_form_id]);
    }

    public function fetchLeadFormViaFormKey($lead_form_key){
        $query = $this->db->table(LEAD_FORM.' LF')
                          ->select('LFQ.Question,LFQ.LeadFormQuestionID,LFQ.Mandatory')
                          ->join(LEAD_FORM_QUESTIONS.' LFQ','LFQ.LeadFormID = LF.LeadFormID','LEFT')
                          ->where('(LF.ExpiryDate >= "'.date('Y-m-d').'" or LF.ExpiryDate is null)')
                          ->orderBy('LeadFormQuestionID','ASC')
                          ->getWhere(['LF.FormKey' => $lead_form_key])
                          ->getResultArray();

        return $query;
    }

    public function fetchLeadSourceViaSourceName($source){
        $query = $this->db->table(SOURCE_MASTER.' SM')
                          ->select('SourceID')
                          ->getWhere(['SM.Source' => $source])
                          ->getRowArray();

        return $query;
    }

    public function fetchLeadFormIDViaFormKey($lead_form_key){
        $query = $this->db->table(LEAD_FORM.' LF')
                          ->select('LF.LeadFormID,LF.FormName,LF.CompID')
                          ->where('(LF.ExpiryDate >= "'.date('Y-m-d').'" or LF.ExpiryDate is null)')
                          ->getWhere(['LF.FormKey' => $lead_form_key])
                          ->getRowArray();
        
        return $query;
    }

    public function fetchLeadStatusViaStatusName($lead_status){
        $query = $this->db->table(LEAD_STATUS_MASTER)
                          ->select('LeadStatusID')
                          ->getWhere(['LeadStatus' => $lead_status])
                          ->getRowArray();

        return $query;
    }

    public function fetchMeetingStatusesViaMeetingStatusID($meeting_status_id){
       $query = $this->db->table(MEETING_STATUS_MASTER)
                          ->select('MeetingStatus')
                          ->getWhere(['MeetingStatusID' => $meeting_status_id])
                          ->getRowArray();

        return $query;
    }

    public function saveLeadFormData($lead_form_data){
        $this->db->table(LEAD_FORM_DATA)->insertBatch($lead_form_data);
    }

    public function fetchLeadFormDetail($lead_id){
        $query = $this->db->table(LEAD_FORM_DATA.' LFD')->select('LFQ.Question,LFD.Data')
                        ->join(LEAD_FORM_QUESTIONS.' LFQ','LFQ.LeadFormQuestionID = LFD.LeadFormQuestionID')
                        ->whereNotIn('LFQ.Question',['Contact Name','Email ID','Contact No','Business Name','Country','State','City','Industry','Role','Requirement'])
                        ->getWhere(['LFD.LeadID' => $lead_id])
                        ->getResultArray();

        return $query;
    }

    public function fetchLeadStatusOverviewData($comp_id,$added_date,$registered_user_id = ''){

      $builder = $this->db->table(LEADS.' L');

      $where_cond = '';
      if(!empty($registered_user_id)){
        $query = $builder->where('L.LeadAssignedTo',$registered_user_id);
        $where_cond .= ' and AddedBy = "'.$registered_user_id.'"';
      }

      $query = $builder->select('LSM.LeadStatus,COUNT(DISTINCT(L.LeadID)) as total_leads_count,CL.total_call_logs_count,L.LeadValue')
                        ->join(LEAD_STATUS_MASTER.' LSM','LSM.LeadStatusID = L.LeadStatusID')
                        ->join('(select LeadID,COUNT(CallLogID) as total_call_logs_count from '.CALL_LOGS.' where DATE_FORMAT(AddedDate,"%Y-%m-%d") >= "'.$added_date.'" '.$where_cond.' GROUP BY LeadID) as CL','CL.LeadID = L.LeadID','LEFT')
                        ->groupBy('LSM.LeadStatus')
                        ->getWhere(['L.CompID' => $comp_id,'DATE_FORMAT(L.AddedDate,"%Y-%m-%d") >=' => $added_date])
                        ->getResultArray();

      return $query;
    }

    public function deleteLead($lead_id, $comp_id){
        $this->db->table(LEADS)->delete(['LeadID' => $lead_id,'CompID' => $comp_id]);
    }

    public function checkLead($lead_id,$comp_id){
        $query = $this->db->table(LEADS)
                          ->select('LeadID')
                          ->getWhere(['LeadID' => $lead_id,'CompID' => $comp_id])
                          ->getRowArray();

        return $query;
    }
}