<?php 

namespace Modules\Webservices\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\respondTrait;

class Projects extends ResourceController {
    function __construct()
    {
        $this->session = \Config\Services::session();
        $this->user_data = $this->session->get('user_data');
        if(empty($this->user_data)){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Invalid User',
                 'data' => $this->user_data
             ], 401);
            return false;
        }

        $this->project_model = new \Modules\Projects\Models\Project_model();
    }

    public function get_projects(){
        $comp_id = $this->user_data['CompID'];
        $offset = $this->request->getGet('iDisplayStart');

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

            $limit = $this->request->getGet('iDisplayLength');
            $filter = [
                'search_txt' => $this->request->getGet('sSearch'),
            ];
        }else{
            $limit = 10;
            $filter = [];
        }

        $subscription_end_date = $this->user_data['SubscriptionEndDate'];

        $total_records = $this->project_model->fetchProjectsList($this->user_data,$subscription_end_date,0,0,$filter,true);
        $projects_list = [
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $this->project_model->fetchProjectsList($this->user_data,$subscription_end_date,$limit,$offset,$filter)
        ];
        
        return $this->respond($projects_list, 200);
    }

    public function add_project_post(){
        if($this->user_data['Privilege'] != 'Admin'){
            return $this->respond([
                 'status' => false,
                 'msg' => 'Sorry, But you do not have authorization to add project',
                 'err' => []
             ], 403);
            return false;
        }

        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0)
        {
            return $this->respond([
                 'status' => false,
                 'msg' => 'Kindly Re-new your subscription to start Adding/Editing Projects.',
                 'err' => []
             ], 403);
            return false;
        }

        $this->form_validation->set_rules('Project', 'Project Name', 'required');

        if ($this->form_validation->run($this) != FALSE)
        {
            $project_data = [
                'CompID' => $this->user_data['CompID'],
                'ClientID' => ($this->input->post('ClientID'))?$this->input->post('ClientID'):null,
                'Project' => $this->input->post('Project'),
                'ProjectDesc' => htmlentities($this->input->post('ProjectDesc')),
                'AddedBy' => $this->user_data['ID'],
                'AddedDate' => date('Y-m-d H:i:s')
            ];

            $this->load->model('tasks/project_model');

            $project_id = $this->project_model->saveProject($project_data);
            
            return $this->respond([
                'status' => false,
                'msg' => 'Project Added Successfully!',
                'data' => ['project_id' => $project_id],
            ],200);

        }else{
            return $this->respond([
                'status' => false,
                'msg' => 'Kindly fix the following validation errors.',
                'data' => [],
                'err' => $this->form_validation->getErrors()
            ],501);
            return false;
        }
    }
}