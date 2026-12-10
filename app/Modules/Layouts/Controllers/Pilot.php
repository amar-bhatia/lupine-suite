<?php 

namespace Modules\Layouts\Controllers;

use Config\Services;
use App\Libraries\Php_mail;

class Pilot extends \CodeIgniter\Controller{

	function __construct()
	{
		$this->session = \Config\Services::session();
		$this->form_validation = \Config\Services::validation();
		$this->user_model = new \Modules\Layouts\Models\User_model();
        $this->company_model = new \Modules\Company\Models\Company_model();
        $this->registered_user_model = new \Modules\Registered_users\Models\Registered_user_model();
        $this->php_mail = new Php_mail();
	}


	public function index(){
		return redirect()->to(base_url('login'));
	}

	public function login(){
        if($this->session->get('user_data')){
            return redirect()->to(base_url('dashboard'));
        }

        
        if(!empty($_POST)){
	        $this->form_validation->setRule('Username', 'Username', 'required');
	        $this->form_validation->setRule('Password', 'Password', 'required');
	        
	        if ($this->form_validation->withRequest($this->request)->run())
	        {
	            $username = $this->request->getPost('Username');
	            $password = md5($this->request->getPost('Password'));
	            $device_id = $this->request->getPost('DeviceID');

	            /* Same email can exist in more than one organization (unique key is CompID+EmailID): only log in when exactly one account matches. */
	            $comp_ids = $this->user_model->fetchCompIDsViaCredentials($username,$password);
	            $user_data = (count($comp_ids) === 1)?$this->user_model->fetchUserData($username,$password,$comp_ids[0],$device_id):null;
	            
	            if(count($comp_ids) > 1){
	                $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'This email ID and password match more than one organization. Please contact support to sort out your accounts.']);
	            }elseif(!empty($user_data)){
	                $this->session->set('user_data',$user_data);
	                return redirect()->to(base_url('dashboard'));
	            }else{
	                $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Credentials provided by you do not match, Please try again.']);
	            }
	            
	        }
        }

        
        return view('Modules\Layouts\Views\login');
    }


    public function logout(){
        $this->session->remove('user_data');
        $this->session->destroy();

        return redirect()->to(base_url('login'));
    }

    public function forgotPassword(){

        if(!empty($_POST)){
            $this->form_validation->setRule('Username', 'Username', 'required');

            if ($this->form_validation->withRequest($this->request)->run())
            {
                $company_details = ['CompID' => SINGLE_COMP_ID];
                $username = $this->request->getPost('Username');

                $user_data = $this->user_model->fetchUserDataViaUserName($username,$company_details['CompID']);
                
                if(empty($user_data)){
                    $this->session->setFlashdata('flashmsg',['status' => false, 'msg' => 'Username not found in company database']);
                }else{
                    $password = rand(11111,99999);
                    $user_save_data = [
                        'Password' => md5($password)
                    ];
                    $this->registered_user_model->saveUser($user_save_data,$user_data['ID']);

                    $mailer_data = [
                        'recipents' => $user_data['EmailID'],
                        'subject' => 'Lupine Suite - Your new password',
                        'content' => '<b>'.$password.'</b> is your new password, You may change it after logging in.'
                    ];
                    $this->php_mail->php_send_mail($mailer_data);

                    $this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'New Password has been sent on your registered email ID.']);
                    redirect()->to(base_url('login'));
                }
            }
        }

        return view('Modules\Layouts\Views\forgot_password');
    }
    
    public function leadForm($form_key){
        $lead_model = new \Modules\Leads\Models\Lead_model();
        $region_model = new \Modules\Management\Models\Region_model();

        $lead_details = $lead_model->fetchLeadFormIDViaFormKey($form_key);

        if(empty($lead_details)){
            show_404();
        }

        $fetched_form_data = $lead_model->fetchLeadFormViaFormKey($form_key);
        $form_name_arr = [];
        for($i=0;$i<count($fetched_form_data);$i++){
            $form_name = str_replace(' ','',$fetched_form_data[$i]['Question']);

            if($fetched_form_data[$i]['Mandatory'] == 'yes'){
                $this->form_validation->setRule($form_name, $fetched_form_data[$i]['Question'], 'required');
                array_push($form_name_arr, $form_name);
            }

            switch ($form_name) {
                case 'ContactName':
                    $this->form_validation->setRule($form_name,'ContactName', 'required');
                    break;
                case 'EmailID':
                    $this->form_validation->setRule($form_name,'EmailID', 'required|valid_email');
                    break;
                case 'ContactNo':
                    $this->form_validation->setRule($form_name,'ContactNo', 'required|numeric|min_length[8]|max_length[15]');
                    break;
                case 'Country':
                    $country_exists = true;
                    break;
                case 'State':
                    break;
                case 'City':
                    array_push($form_name_arr, 'CityID');
                    break;
                case 'Role':
                    array_push($form_name_arr, 'RoleID');
                    $role_exists = true;
                    break;
                case 'Industry':
                    array_push($form_name_arr, 'BusinessIndustryID');
                    $industry_exists = true;
                    break;
            }
            
        }

        if(!empty($_POST)){
            $captcha_response = google_recaptcha();
            
            if (empty($captcha_response->success)) {
                $this->form_validation->setRule('g-recaptcha', 'g-recaptcha', 'required');
                $this->session->setFlashdata('flashmsg',['status' => false,'msg' => 'Error in Google reCAPTACHA']);
            }
            
            if ($this->form_validation->withRequest($this->request)->run())
            {
                $lead_source = $lead_model->fetchLeadSourceViaSourceName('Lead Form');
                $lead_status = $lead_model->fetchLeadStatusViaStatusName('Open');

                $lead_data = [
                    'CompID' => $lead_details['CompID'],
                    'ContactName' => $this->request->getPost('ContactName'),
                    'BusinessName' => ($this->request->getPost('BusinessName'))?$this->request->getPost('BusinessName'):null,
                    'RoleID' => ($this->request->getPost('Role'))?$this->request->getPost('Role'):null,
                    'ContactNo' => $this->request->getPost('ContactNo'),
                    'EmailID' => $this->request->getPost('EmailID'),
                    'CountryID' => ($this->request->getPost('Country'))?$this->request->getPost('Country'):null,
                    'StateID' => ($this->request->getPost('State'))?$this->request->getPost('State'):null,
                    'CityID' => ($this->request->getPost('City'))?$this->request->getPost('City'):null,
                    'Address' => ($this->request->getPost('Address'))?$this->request->getPost('Address'):null,
                    'Website' => ($this->request->getPost('Website'))?$this->request->getPost('Website'):null,
                    'BusinessIndustryID' => ($this->request->getPost('Industry'))?$this->request->getPost('Industry'):null,
                    'LeadFormID' => $lead_details['LeadFormID'],
                    'SourceID' => (!empty($lead_source['SourceID']))?$lead_source['SourceID']:null,
                    'LeadStatusID' => (!empty($lead_status['LeadStatusID']))?$lead_status['LeadStatusID']:null,
                    'AddedDate' => date('Y-m-d H:i:s')                
                ];

                $lead_id = $lead_model->saveLead($lead_data);

                for($i=0;$i<count($fetched_form_data);$i++){
                    $form_name = str_replace(' ','',$fetched_form_data[$i]['Question']);

                    if(!empty($_POST[$form_name])){
                        $lead_form_data[] = [
                            'LeadFormQuestionID' => $fetched_form_data[$i]['LeadFormQuestionID'],
                            'LeadID' => $lead_id,
                            'Data' => $_POST[$form_name]
                        ];
                    }
                }

                $lead_model->saveLeadFormData($lead_form_data);

                return redirect()->to(base_url('lead-form-thank-you'));
            }
        }


        $data = [
            'lead_details' => $lead_details,
            'form_data' => $fetched_form_data,
            
        ];

        if(!empty($country_exists)){
            $data['countries'] = $region_model->fetchCountries();
        }

        if(!empty($role_exists)){
            $data['roles'] = $this->user_model->fetchRoles();
        }

        if(!empty($industry_exists)){
            $data['industries'] = $this->user_model->businessIndustries();
        }

        return view('\Modules\Layouts\Views\lead_form',$data);
    }
    
    public function leadFormThankYou(){
        return view('\Modules\Layouts\Views\lead_form_thank_you');       
    }
    

}

?>