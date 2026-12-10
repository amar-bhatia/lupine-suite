<?php

namespace Modules\Management\Controllers;

class Uom_controller extends \CodeIgniter\Controller {
    function __construct()
    {
        
        $this->session = \Config\Services::session();    
        $this->userdata = $this->session->get('user_data');
        
        $this->uom_model = new \Modules\Management\Models\Uom_model();
        $this->form_validation = \Config\Services::validation();
    }

    public function saveUOM($uom_id = 0){
        $subscription_time_left = subscription_time_left();
        if($subscription_time_left['years'] <= 0 && $subscription_time_left['months'] <= 0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
            return 'Kindly re-new your subscription to start adding/editing UOM.';
            exit;
        }

        if(!empty($uom_id)){
            $uom_details = $this->uom_model->fetchUOMData($uom_id,$this->userdata['CompID']);
            if(empty($uom_details)){
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }
        }

        if(!empty($_POST)){
            $this->form_validation->setRule('UOM', 'UOM', 'required|validateUOM['.$uom_id.']');

            if ($this->form_validation->withRequest($this->request)->run()){
                $uom_data = [
                    'UOM' => $this->request->getPost('UOM'),
                    'CompID' => $this->userdata['CompID']
                ];

                if(empty($uom_id)){
                    $uom_data['AddedBy'] = $this->userdata['ID'];
                    $uom_data['AddedDate'] = date('Y-m-d H:i:s');
                }else{
                    $uom_data['UpdatedBy'] = $this->userdata['ID'];
                    $uom_data['UpdatedDate'] = date('Y-m-d H:i:s');
                }

                $uom_id = $this->uom_model->saveUOM($uom_data, $uom_id);

                $this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'UOM saved successfully!']);
                $this->response->redirect(base_url('manage-uoms'));
            }
        }

        if(!empty($uom_details)){
            foreach ($uom_details as $form_key => $form_value) {
                $_POST[$form_key] = $form_value;
            }
        }

        $data = [
            'uom_id' => $uom_id
        ];

        return default_view('\Modules\Management\Views\save_uom',$data);
    }

    public function manageUOMs(){
        
        $data = [
            'add_bel_global_js' => base_url('assets/js/management.js')
        ];

        return default_view('\Modules\Management\Views\manage_uoms',$data);
    }

    public function deleteUOM($uom_id){

        if($this->userdata['Privilege'] != 'Admin'){
            echo "Sorry, But you do not have authorization to access this page";
            exit;
        }

        $subscription_time_left = subscription_time_left();

        $uom_details = $this->uom_model->fetchUOMData($uom_id, $this->userdata['CompID']);
        if(!empty($uom_details)){
            $this->uom_model->deleteUOM($uom_id);
            $this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'UOM deleted successfully!']);
        }else{
            $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Either the UOM Does not Exist or Does not Belong to You.']);
        }

        $this->response->redirect(base_url('manage-uoms'));
    }
}