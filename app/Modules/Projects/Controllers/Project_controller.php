<?php

namespace Modules\Projects\Controllers;

class Project_controller extends \CodeIgniter\Controller {
    function __construct()
    {
        $this->session = \Config\Services::session();
        $this->userdata = $this->session->get('user_data');
       
        $this->form_validation = \Config\Services::validation();
        $this->registered_user_model = new \Modules\Registered_users\Models\Registered_user_model();
        $this->project_model = new \Modules\Projects\Models\Project_model();
    }

    public function saveProject($project_id = 0){
        $comp_id = $this->userdata['CompID'];
        $subscription_time_left = subscription_time_left();

        if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page";
            exit;
        }

        

        if(!empty($project_id)){
            $project_details = $this->project_model->fetchProjectData($this->userdata, $project_id);
            if(empty($project_details)){
                return show_404();
                exit;
            }
        }

        if(!empty($_POST)){
            $this->form_validation->setRule('Project', 'Project Name', 'required');

            if ($this->form_validation->withRequest($this->request)->run())
            {
                $project_data = [
                    'CompID' => $this->userdata['CompID'],
                    'ClientID' => ($this->request->getPost('ClientID'))?$this->request->getPost('ClientID'):null,
                    'Project' => $this->request->getPost('Project'),
                    'ProjectDesc' => htmlentities($this->request->getPost('ProjectDesc')),
                ];

                if(empty($project_id)){
                    $project_data['AddedBy'] = $this->userdata['ID'];
                    $project_data['AddedDate'] = date('Y-m-d H:i:s');
                }else{
                    $project_data['UpdatedBy'] = $this->userdata['ID'];
                    $project_data['UpdatedDate'] = date('Y-m-d H:i:s');
                }

                $this->project_model->saveProject($project_data, $project_id);

                $this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'Project saved successfully!']);

                $this->response->redirect(base_url('manage-projects'));
            }
        }

        $client_model = new \Modules\Clients\Models\Client_model();

        $subscription_end_date = $this->userdata['SubscriptionEndDate'];

        if(!empty($project_id)){
            foreach ($project_details as $form_key => $form_value) {
                if(empty($_POST[$form_key])){
                    $_POST[$form_key] = $form_value;
                }
            }
        }

        $data = [
            'project_id' => $project_id,
            'clients' => $client_model->fetchClients($comp_id,$subscription_end_date,30),
            'add_bel_global_js' => base_url('assets/js/project.js')
        ];
        return default_view('\Modules\Projects\Views\save_project',$data);
    }

    public function manageProjects(){
        $data = ['add_bel_global_js' => base_url('assets/js/project.js')];
        return default_view('\Modules\Projects\Views\manage_projects',$data);
    }

    public function deleteProject($project_id){
        
        if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to delete this project";
            exit;
        }

        $subscription_time_left = subscription_time_left();

        $project_details = $this->project_model->fetchProjectData($this->userdata, $project_id);

        if(!empty($project_details)){
            $this->project_model->deleteProject($project_id);
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Project deleted successfully!']);
        }else{
            $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Either the Project Does not Exist or Does not Belong to You.']);
        }

        $this->response->redirect(base_url('manage-projects'));
    }
}