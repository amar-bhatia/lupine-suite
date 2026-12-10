<?php 

namespace Modules\Webservices\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\respondTrait;

class Leads extends ResourceController {
    function __construct()
    {
        $this->session = \Config\Services::session();
        $this->user_data = $this->session->get('user_data');
        if(empty($this->user_data)){
            return $this->respond([
                'status' => 401,
                'msg' => 'Invoice Date is required!',
                'error' => '',
             ]);
        }

        $this->lead_model = new \Modules\Leads\Models\Lead_model();
        $this->registered_user_model = new \Modules\Registered_users\Models\Registered_user_model();
    }

    public function get_leads(){
        $comp_id = $this->user_data['CompID'];
        
        $offset = $this->request->getGet('iDisplayStart');
        $subscription_time_left = subscription_time_left();

        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch'),
                'LeadID' => $this->request->getGet('LeadID'),
                'LeadFormID' => $this->request->getGet('LeadFormID'),
                'LeadStatusID' => $this->request->getGet('LeadStatusID'),
                'SourceID' => $this->request->getGet('SourceID'),
                'RoleID' => $this->request->getGet('RoleID'),
                'LeadAssignedTo' => $this->request->getGet('LeadAssignedTo'),
            ];
        }else{
            $limit = 10;
            $filter = [];
        }


        $sort_by = '';
        $sort_order = sort_direction($this->request->getGet('sSortDir_0'));

        switch ($this->request->getGet('iSortCol_0')) {
            case '1':
                $sort_by = 'L.BusinessName';
                break;
            case '2':
                $sort_by = 'L.ContactName';
                break;
            case '3':
                $sort_by = 'SM.Source';
                break;
            case '4':
                $sort_by = 'L.ContactNo';
                break;
            case '5':
                $sort_by = 'L.EmailID';
                break;
            case '6':
                $sort_by = 'L.LeadAssignedTo';
                break;
            
            default:
                // code...
                break;
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->lead_model->fetchLeadList($comp_id,$this->user_data,$subscription_end_date,0,0,$filter,true);
        $leads_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->lead_model->fetchLeadList($comp_id,$this->user_data,$subscription_end_date,$limit,$offset,$filter,false,$sort_by, $sort_order)
        ];
        
        return $this->respond($leads_list, 200);
    }

    public function get_call_logs(){
        $lead_id = $this->request->getGet('lead_id');
        if(empty($lead_id)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Lead ID is required',
                 'data' => []
             ], 501);
            return false;
        }else{
            $offset = $this->request->getGet('offset');
            $total_call_logs_count = $this->lead_model->fetchLeadCallLogsCount($lead_id,$this->user_data['CompID']);
            if(!empty($total_call_logs_count) && $total_call_logs_count['total_rows'] > 0){
                return $this->respond([
                    'status' => true,
                    'msg' => 'Following are the call logs',
                    'data' => [
                        'count' => $total_call_logs_count['total_rows'],
                        'data' => $this->lead_model->fetchLeadCallLogs($lead_id,$this->user_data['CompID'],$offset)
                    ]
                ], 200);
            }else{
                return $this->respond([
                     'status' => false,
                     'msg' => 'No call logs found',
                     'data' => []
                 ], 404);
                return false;
            }

            return true;
        }
    }

    public function delete_call_logs(){
        $call_log_id = $this->request->getPost('call_log_id');

        if(empty($call_log_id)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Call Log ID is required',
                 'data' => []
             ], 501);
            return false;
        }else{

            if($this->user_data['Privilege'] != 'Admin'){
                return $this->respond([
                     'status' => false,
                     'msg' => 'Sorry, But you do not have authorization to delete data.',
                     'data' => []
                 ], 403);
                return false;
            }else{

                $subscription_time_left = subscription_time_left();
                if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
                        return $this->respond([
                         'status' => false,
                         'msg' => 'Kindly Re-new your subscription to start Deleting Call Logs.',
                         'data' => []
                     ], 403);
                    return false;
                }

                $call_log_details = $this->lead_model->fetchLeadCallDetails($call_log_id,$this->user_data['CompID']);
            
                if(empty($call_log_details)){
                    return $this->respond([
                         'status' => false,
                         'msg' => 'Call Log Does not Exist or Does not Belong to You.',
                         'data' => []
                     ], 403);
                    return false;
                }

                $lead_call_data = [
                    'IsDeleted' => 1,
                    'DeletedBy' => $this->user_data['ID'],
                    'DeletedDate' => date('Y-m-d H:i:s')
                ];
                $this->lead_model->saveLeadCall($lead_call_data,$call_log_id);
                return $this->respond([
                    'status' => true,
                    'msg' => 'Call Log ID deleted',
                    'data' => []
                ], 200);
            }
        }
    }

    public function get_meeting_logs(){
        $lead_id = $this->request->getGet('lead_id');
        if(empty($lead_id)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Lead ID is required',
                 'data' => []
             ], 501);
            return false;
        }else{
            $offset = $this->request->getGet('offset');
            $total_meeting_logs_count = $this->lead_model->fetchLeadMeetingLogsCount($lead_id,$this->user_data['CompID']);
            if(!empty($total_meeting_logs_count) && $total_meeting_logs_count['total_rows'] > 0){
                return $this->respond([
                    'status' => true,
                    'msg' => 'Following are the meeting logs',
                    'data' => [
                        'count' => $total_meeting_logs_count['total_rows'],
                        'data' => $this->lead_model->fetchLeadMeetingLogs($lead_id,$this->user_data['CompID'],$offset)
                    ]
                ], 200);
            }else{
                return $this->respond([
                     'status' => false,
                     'msg' => 'No meeting logs found',
                     'data' => []
                 ], 404);
                return false;
            }

            return true;
        }
    }

    public function delete_meeting_logs(){
        $meeting_log_id = $this->request->getPost('meeting_log_id');

        if(empty($meeting_log_id)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Meeting Log ID is required',
                 'data' => []
             ], 501);
            return false;
        }else{
            if($this->user_data['Privilege'] != 'Admin'){
                return $this->respond([
                     'status' => false,
                     'msg' => 'Sorry, But you do not have authorization to delete data.',
                     'data' => []
                 ], 403);
                return false;
            }else{
                $meeting_log_details = $this->lead_model->fetchLeadMeetingDetails($meeting_log_id,$this->user_data['CompID']);
                if(empty($meeting_log_details)){
                    return $this->respond([
                         'status' => false,
                         'msg' => 'Meeting Log Does not Exist or Does not Belong to You.',
                         'data' => []
                     ], 403);
                    return false;
                }

                $subscription_time_left = subscription_time_left();
                if($subscription_time_left['years'] <=0 && $subscription_time_left['months'] <=0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
                        return $this->respond([
                         'status' => false,
                         'msg' => 'Kindly Re-new your subscription to start Deleting Meeting Logs.',
                         'data' => []
                     ], 403);
                    return false;
                }

                $lead_meeting_data = [
                    'IsDeleted' => 1,
                    'DeletedBy' => $this->user_data['ID'],
                    'DeletedDate' => date('Y-m-d H:i:s')
                ];
                $this->lead_model->saveLeadMeeting($lead_meeting_data,$meeting_log_id);
                return $this->respond([
                    'status' => true,
                    'msg' => 'Meeting Log ID deleted',
                    'data' => []
                ], 200);
            }
        }
    }

    public function assign_lead(){
        $lead_id = $this->request->getPost('lead_id');
        $registered_user_id = $this->request->getPost('registered_user_id');

        if(empty($lead_id)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Lead ID is required',
                 'data' => []
             ], 501);
            return false;
        }

        if(empty($registered_user_id)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Employee ID is required',
                 'data' => []
            ], 501);
            return false;
        }

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] <=0 && $subscription_time_left['months'] <=0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Kindly renew your plan to start assigning leads.',
                 'data' => []
             ], 403);
            return false;
        }

        $comp_id = $this->user_data['CompID'];

        $employee_details = $this->registered_user_model->fetchUserBasicDetails($registered_user_id, $comp_id);

        if(empty($employee_details)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Either the user does not exist or does not belong to your company.',
                 'data' => []
            ], 403);
        }else{
            $lead_data = [
                'LeadAssignedBy' => $this->user_data['ID'],
                'LeadAssignedTo' => $registered_user_id,
                'LeadAssignedDate' => date('Y-m-d H:i:s'),
                'UpdatedBy' => $this->user_data['ID'],
                'UpdatedDate' => date('Y-m-d H:i:s')
            ];

            $lead_assigned_log_data = [
                'LeadID' => $lead_id,
                'LeadAssignedBy' => $lead_data['LeadAssignedBy'],
                'LeadAssignedTo' => $lead_data['LeadAssignedTo'],
                'LeadAssignedDate' => $lead_data['LeadAssignedDate']
            ];

            $this->lead_model->saveLead($lead_data, $lead_id);
            $this->lead_model->saveLeadAssignedLogs($lead_assigned_log_data);

            if($lead_data['LeadAssignedTo'] != $this->user_data['ID']){

                $registered_users_notification = [
                    'RegisteredUserID' => $lead_data['LeadAssignedTo'],
                    'NotifierRegisteredUserID' => $this->user_data['ID'],
                    'Notification' => 'has assigned a lead to you.',
                    'RedirectURL' => 'manage-leads?LeadID='.$lead_id,
                    'NotificationDate' => date('Y-m-d H:i:s')
                ];

                $notification_id = $this->registered_user_model->saveUserNotification($registered_users_notification);
            }

            return $this->respond([
                 'status' => true,
                 'msg' => 'Lead Assigned Successfully!',
                 'data' => []
            ], 200);

        }
    }

    public function get_lead_forms(){
        $comp_id = $this->user_data['CompID'];
        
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

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->lead_model->fetchLeadFormList($comp_id,$this->user_data,$subscription_end_date,0,0,$filter,true);
        $lead_forms_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->lead_model->fetchLeadFormList($comp_id,$this->user_data,$subscription_end_date,$limit,$offset,$filter)
        ];
        
        return $this->respond($lead_forms_list, 200);
    }

    public function get_lead_status_overview(){
        $lead_date = ($this->request->getGet('lead_date'))?$this->request->getGet('lead_date'):date('Y-m-d', strtotime('-30 days'));

        if($this->user_data['Privilege'] == 'Admin'){
            $registered_user_id = $this->request->getGet('user_id');
        }else{
            $registered_user_id = $this->user_data['ID'];
        }

        $comp_id = $this->user_data['CompID'];

        return $this->respond([
            'status' => 200,
            'msg' => 'Following is the lead status overview data!',
            'data' => $this->lead_model->fetchLeadStatusOverviewData($comp_id,$lead_date,$registered_user_id)
        ]);

    }
}