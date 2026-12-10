<?php

namespace Modules\Leads\Controllers;

use App\Libraries\Php_spreadsheets;

class Lead_controller extends \CodeIgniter\Controller {

	public function __construct()
	{
		$this->session = \Config\Services::session();
		$this->userdata = $this->session->get('user_data');
		$this->form_validation = \Config\Services::validation();

		$this->lead_model = new \Modules\Leads\Models\Lead_model();
		$this->user_model = new \Modules\Layouts\Models\User_model();
		$this->registered_user_model = new \Modules\Registered_users\Models\Registered_user_model();
		$this->region_model = new \Modules\Management\Models\Region_model();
	}

	public function saveLead($lead_id = 0){
		$comp_id = $this->userdata['CompID'];

		$subscription_time_left = subscription_time_left();

		if(!empty($_POST)){
			$this->form_validation->setRule('ContactName', 'Contact Name', 'required');
			$this->form_validation->setRule('SourceID', 'Souce', 'required');

			if(empty($_POST['ContactNo']) && empty($_POST['EmailID']) ){
				$this->form_validation->setRule('ContactNo', 'Contact No', 'required',['required' => 'Please provide Contact No or Email ID']);
			}

			if(!empty($_POST['ContactNo'])){
				$this->form_validation->setRule('ContactNo', 'Contact No', 'numeric|min_length[8]|max_length[10]');
			}

			if(!empty($_POST['EmailID'])){
				$this->form_validation->setRule('EmailID', 'Email ID', 'valid_email|max_length[254]');
			}

			$this->form_validation->setRule('CountryID', 'Country', 'required');
			$this->form_validation->setRule('LeadStatusID', 'Status', 'required');
			$this->form_validation->setRule('Requirement', 'Requirement', 'required');
			$this->form_validation->setRule('LeadValue', 'Lead Value', 'permit_empty|numeric');

			if ($this->form_validation->withRequest($this->request)->run())
			{
				$lead_data = [
					'ContactName' => $this->request->getPost('ContactName'),
					'BusinessName' => $this->request->getPost('BusinessName'),
					'SourceID' => $this->request->getPost('SourceID'),
					'RoleID' => ($this->request->getPost('RoleID'))?$this->request->getPost('RoleID'):null,
					'ContactNo' => ($this->request->getPost('ContactNo'))?$this->request->getPost('ContactNo'):null,
					'EmailID' => ($this->request->getPost('EmailID'))?$this->request->getPost('EmailID'):null,
					'Website' => $this->request->getPost('Website'),
					'CountryID' => $this->request->getPost('CountryID'),
					'StateID' => ($this->request->getPost('StateID'))?$this->request->getPost('StateID'):null,
					'CityID' => ($this->request->getPost('CityID'))?$this->request->getPost('CityID'):null,
					'Address' => ($this->request->getPost('Address'))?$this->request->getPost('Address'):null,
					'BusinessIndustryID' => ($this->request->getPost('BusinessIndustryID'))?$this->request->getPost('BusinessIndustryID'):null,
					'LeadStatusID' => $this->request->getPost('LeadStatusID'),
					'LeadValue' => $this->request->getPost('LeadValue'),
					'Requirement' => $this->request->getPost('Requirement'),
					'CompID' => $comp_id
				];

				if(empty($lead_id)){
					$lead_data['AddedBy'] = $this->userdata['ID'];
					$lead_data['AddedDate'] = date('Y-m-d H:i:s');
					$lead_data['LeadAssignedBy'] = $this->userdata['ID'];
					$lead_data['LeadAssignedTo'] = ($this->request->getPost('LeadAssignedTo'))?$this->request->getPost('LeadAssignedTo'):$this->userdata['ID'];
					$lead_data['LeadAssignedDate'] = date('Y-m-d H:i:s');
				}else{
					$lead_data['UpdatedBy'] = $this->userdata['ID'];
					$lead_data['UpdatedDate'] = date('Y-m-d H:i:s');
				}

				$saved_lead_id = $this->lead_model->saveLead($lead_data,$lead_id);

				if(empty($lead_id)){
					$lead_assigned_log_data = [
						'LeadID' => $saved_lead_id,
						'LeadAssignedBy' => $lead_data['LeadAssignedBy'],
						'LeadAssignedTo' => $lead_data['LeadAssignedTo'],
						'LeadAssignedDate' => date('Y-m-d H:i:s')
					];

					$this->lead_model->saveLeadAssignedLogs($lead_assigned_log_data);

					if($lead_data['LeadAssignedTo'] != $this->userdata['ID']){

						$registered_users_notification = [
							'RegisteredUserID' => $lead_data['LeadAssignedTo'],
							'NotifierRegisteredUserID' => $this->userdata['ID'],
							'Notification' => 'has assigned a lead to you.',
							'RedirectURL' => 'manage-leads?LeadID='.$saved_lead_id,
							'NotificationDate' => date('Y-m-d H:i:s')
						];

						$this->registered_user_model->saveUserNotification($registered_users_notification);
					}
				}

				$this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'Lead saved successfully!']);
				$this->response->redirect(base_url('manage-leads'));
			}
		}

		if(!empty($lead_id)){
			$lead_details = $this->lead_model->fetchLeadDetails($lead_id,$this->userdata['CompID']);
			foreach($lead_details as $lead_key => $lead_value){
				if(empty($_POST[$lead_key])){
					$_POST[$lead_key] = $lead_value;
				}
			}
		}


		$subscription_end_date = $this->userdata['SubscriptionEndDate'];

		$data = [
			'lead_id' => $lead_id,
			'sources' => $this->lead_model->fetchLeadSources(),
			'statuses' => $this->lead_model->fetchLeadStatuses(),
			'business_industries' => $this->user_model->businessIndustries($comp_id),
			'countries' => $this->region_model->fetchCountries(),
			'roles' => $this->user_model->fetchRoles($comp_id),
			'add_bel_global_js' => base_url('assets/js/lead.js')
		];

		if(empty($lead_id)){
			$data['employees'] = $this->registered_user_model->fetchUserList($comp_id,$subscription_end_date,100,0,[],false,$this->userdata['ID']);
		}

		return default_view('\Modules\Leads\Views\save_lead',$data);
	}

	public function manageLeads(){

		if(!empty($_FILES['LeadExcel'])){
			$this->uploadLeads();
		}

		$data = [
			'statuses' => $this->lead_model->fetchLeadStatuses(),
			'sources' => $this->lead_model->fetchLeadSources(),
			'roles' => $this->user_model->fetchRoles(),
			'add_bel_global_js' => base_url('assets/js/lead.js')
		];

		return default_view('\Modules\Leads\Views\manage_leads',$data);
	}

	private function uploadLeads(){
		$subscription_time_left = subscription_time_left();

		$_POST['NA'] = 'NA';
		$this->form_validation->setRule('NA', 'NA', 'permit_empty');

		if(!empty($_FILES['LeadExcel']['name'])){
			if($_FILES['LeadExcel']['size'] == 0){
				$this->form_validation->setRule('LeadExcel', 'Lead Excel', 'required',['required' => 'Invalid file with 0 bytes.']);
			}

			if($_FILES['LeadExcel']['size'] > 2097152){
				$this->form_validation->setRule('LeadExcel', 'Lead Excel', 'required',['required' => 'File size should be maximum of 2MB.']);
			}
		}

		if ($this->form_validation->withRequest($this->request)->run())
		{
			$file_validation = $this->validate([
				'LeadExcel' => [
					'uploaded[LeadExcel]',
					'max_size[LeadExcel,2048]',
					'ext_in[LeadExcel,xlsx,xls,csv]',
				],
			]);


			if (!$file_validation) {
				$error = $this->validator->getErrors()['LeadExcel'];
				$this->session->setFlashdata('flashmsg',['status' => false, 'msg' => $error]);
				$this->response->redirect(base_url('manage-leads'));
			} else {
				$file = $this->request->getFile('LeadExcel');
				$encrypted_file_name = $file->getRandomName();
				$upload_path = 'assets/uploads/excel/';
				$file->move($upload_path,$encrypted_file_name);

				$lead_excel_path = $upload_path.$encrypted_file_name;
				$this->importLeads($lead_excel_path);
			}
		}
	}

	private function importLeads($lead_excel_path){
		$php_spreadsheets = new Php_spreadsheets();

		$lead_import_data = $php_spreadsheets->import_excel($lead_excel_path);
		$worksheet_name = $lead_import_data['worksheet_name'][0];
		$worksheet_header = $lead_import_data['headers'][$worksheet_name]['og'];
		$worksheet_data = $lead_import_data['data'][$worksheet_name];
		$error = '';
		$required_headers = ['Contact Name','Business Name'];
		for($i=0;$i<count($required_headers);$i++){
			if(!in_array($required_headers[$i], $worksheet_header)){
				$error .= ' '.$required_headers[$i].',';
			}
		}

		$error_arr = [];

		if(!empty($error)){
			$excel_header_arr = [
				'title' => 'Following headers are missing in excel:',
				'msg' => rtrim($error,',')
			];

			array_push($error_arr, $excel_header_arr);
		}

		if(empty($worksheet_data)){
			$excel_data_arr = [
				'title' => 'Data Error:',
				'msg' => 'your excel has no data'
			];

			array_push($error_arr, $excel_data_arr);
		}

		if(!empty($error_arr)){
			unlink($lead_excel_path);
			
			$error_msg = 'No Leads were imported, Kindly fix the following problems.';
            $this->session->setFlashdata('excel_err',['status' => false,'msg' => $error_msg,'data' => $error_arr]);
			$this->response->redirect(base_url('manage-leads'));
		}else{
			for($i=0;$i<count($worksheet_data);$i++){

				$country_id = null;
				$state_id = null;
				$city_id = null;
				$lead_status_id = null;

				if(!empty($worksheet_data[$i]['Country'])){
					$fetched_country_id = $this->region_model->getCountryIDByName($worksheet_data[$i]['Country']);

					$country_id = (!empty($fetched_country_id))?$fetched_country_id['CountryID']:null;
				}

				if(!empty($country_id) && !empty($worksheet_data[$i]['State'])){
					$fetched_state_id = $this->region_model->getStateIDByName($worksheet_data[$i]['State'], $country_id);
					$state_id = (!empty($fetched_state_id))?$fetched_state_id['StateID']:null;
				}

				if(!empty($state_id) && !empty($worksheet_data[$i]['City'])){
					$fetched_city_id = $this->region_model->getCityIDByName($worksheet_data[$i]['City'], $state_id);

					$city_id = (!empty($fetched_city_id))?$fetched_city_id['CityID']:null;
				}

				if(!empty($worksheet_data[$i]['Status'])){
					$fetch_status_data = $this->lead_model->fetchLeadStatusIDViaStatus($worksheet_data[$i]['Status']);

					$lead_status_id = (!empty($fetch_status_data))?$fetch_status_data['LeadStatusID']:null;
				}

				$lead_data[] = [
					'ContactName' => $worksheet_data[$i]['ContactName'],
					'BusinessName' => $worksheet_data[$i]['BusinessName'],
					'ContactNo' => ($worksheet_data[$i]['ContactNo'])?$worksheet_data[$i]['ContactNo']:null,
					'EmailID' => ($worksheet_data[$i]['EmailID'])?$worksheet_data[$i]['EmailID']:null,
					'CountryID' => $country_id,
					'StateID' => $state_id,
					'CityID' => $city_id,
					'Website' => ($worksheet_data[$i]['Website'])?$worksheet_data[$i]['Website']:null,
					'LeadStatusID' => $lead_status_id,
					'LeadValue' => ($worksheet_data[$i]['LeadValue'])?$worksheet_data[$i]['LeadValue']:null,
					'Address' => ($worksheet_data[$i]['Address'])?$worksheet_data[$i]['Address']:null,
					'Requirement' => ($worksheet_data[$i]['Requirement'])?$worksheet_data[$i]['Requirement']:null,
					'CompID' => $this->userdata['CompID'],
					'AddedBy' => $this->userdata['ID'],
					'AddedDate' => date('Y-m-d H:i:s')
				];
			}

			$this->lead_model->saveLeadsBatch($lead_data);
			unlink($lead_excel_path);

			$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Leads Imported Successfully!']);
			$this->response->redirect(base_url('manage-leads'));
		}
	}

	public function deleteLead($lead_id){
		if($this->userdata['Privilege'] != 'Admin'){
			echo "Sorry, But you do not have authorization to access this page";
			exit;
		}else{
			$comp_id = $this->userdata['CompID'];

			$subscription_time_left = subscription_time_left();

			$comp_id = $this->userdata['CompID'];
			$valid_lead = $this->lead_model->checkLead($lead_id,$comp_id);

			if(!empty($valid_lead)){
				$this->lead_model->deleteLead($lead_id,$comp_id);

				$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Lead deleted successfully!']);
				$this->response->redirect(base_url('manage-leads'));
			}else{
				echo "Either the lead does not exist or does not belong to you.";
				exit;
			}
		}
	}

	public function manageLeadDetails($lead_id){
		$data = [
			'lead_id' => $lead_id,
			'lead_profile_details' => $this->lead_model->fetchLeadProfileDetails($lead_id,$this->userdata['CompID']),
			'lead_form_details' => $this->lead_model->fetchLeadFormDetail($lead_id),
			'add_bel_global_js' => base_url('assets/js/lead.js'),
		];
		return default_view('\Modules\Leads\Views\manage_lead_details', $data);
	}

	public function manageLeadCalls($lead_id, $call_log_id = 0){
		$lead_details = $this->lead_model->fetchLeadDetails($lead_id,$this->userdata['CompID']);
		if(empty($lead_details)){
			return throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();;
			exit;
		}

		if(!empty($_POST)){
			$subscription_time_left = subscription_time_left();

			$this->form_validation->setRule('CallDate', 'Call Date', 'required');
			$this->form_validation->setRule('Description', 'Description', 'required');
			$this->form_validation->setRule('CallType', 'Call Type', 'required');
			$this->form_validation->setRule('CallStatusID', 'Call Status', 'required');

			if ($this->form_validation->withRequest($this->request)->run())
			{
				$lead_call_data = [
					'LeadID' => $lead_id,
					'LeadName' => $lead_details['ContactName'],
					'CallDate' => $this->request->getPost('CallDate'),
					'CallType' => $this->request->getPost('CallType'),
					'CallStatusID' => $this->request->getPost('CallStatusID'),
					'Description' => $this->request->getPost('Description')
				];

				if(empty($call_log_id)){
					$lead_call_data['AddedBy'] = $this->userdata['ID'];
					$lead_call_data['AddedDate'] = date('Y-m-d H:i:s');
				}else{
					$lead_call_data['UpdatedBy'] = $this->userdata['ID'];
					$lead_call_data['UpdatedDate'] = date('Y-m-d H:i:s');
				}

				$this->lead_model->saveLeadCall($lead_call_data,$call_log_id);

				if(!empty($_POST['CallReminderDate']) && !empty($_POST['CallTask'])){
					$reminder_data = [
						'Task' => $_POST['CallTask'],
						'ReminderDate' => $_POST['CallReminderDate'],
						'AddedBy' => $this->userdata['ID'],
						'AddedDate' => date('Y-m-d H:i:s')
					];

					$this->registered_user_model->saveReminder($reminder_data);
				}

				$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Call saved successfully!']);
				$this->response->redirect(base_url('manage-lead-calls/'.$lead_id));
			}
		}


		$data = [
			'lead_id' => $lead_id,
			'call_statuses' => $this->lead_model->fetchCallStatuses(),
			'lead_details' => $lead_details,
			'add_bel_global_js' => base_url('assets/js/lead.js'),
		];

		return default_view('\Modules\Leads\Views\manage_lead_calls', $data);
	}

	public function manageLeadMeetings($lead_id, $meeting_log_id = 0){
		$lead_details = $this->lead_model->fetchLeadDetails($lead_id,$this->userdata['CompID']);
		if(empty($lead_details)){
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();;
			exit;
		}

		if(!empty($_POST)){
			$subscription_time_left = subscription_time_left();
			$this->form_validation->setRule('MeetingDate', 'Meeting Date', 'required');
			$this->form_validation->setRule('Description', 'Description', 'required');
			$this->form_validation->setRule('MeetingLocationID', 'Meeting Location', 'required');
			$this->form_validation->setRule('MeetingStatusID', 'Meeting Status', 'required');

			if ($this->form_validation->withRequest($this->request)->run())
			{
				$lead_meeting_data = [
					'LeadID' => $lead_id,
					'LeadName' => $lead_details['ContactName'],
					'MeetingDate' => $this->request->getPost('MeetingDate'),
					'Description' => $this->request->getPost('Description'),
					'MeetingLocationID' => $this->request->getPost('MeetingLocationID'),
					'MeetingStatusID' => $this->request->getPost('MeetingStatusID'),
				];

				if(empty($meeting_log_id)){
					$lead_meeting_data['AddedBy'] = $this->userdata['ID'];
					$lead_meeting_data['AddedDate'] = date('Y-m-d H:i:s');
				}else{
					$lead_meeting_data['UpdatedBy'] = $this->userdata['ID'];
					$lead_meeting_data['UpdatedDate'] = date('Y-m-d H:i:s');
				}

				$this->lead_model->saveLeadMeeting($lead_meeting_data,$meeting_log_id);
				$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Meeting saved successfully!']);
				redirect()->to(base_url('manage-lead-meetings/'.$lead_id));
			}
		}


		$data = [
			'lead_id' => $lead_id,
			'meeting_statuses' => $this->lead_model->fetchMeetingStatuses(),
			'meeting_types' => $this->lead_model->fetchMeetingTypes(),
			'lead_details' => $lead_details,
			'add_bel_global_js' => base_url('assets/js/lead.js'),
		];

		return default_view('\Modules\Leads\Views\manage_lead_meetings', $data);
	}

	public function exportLeads(){
		$subscription_time_left = subscription_time_left();

		$subscription_end_date = $this->userdata['SubscriptionEndDate'];

		$lead_data = $this->lead_model->fetchLeadFullData($this->userdata['CompID'],$this->userdata,$subscription_end_date);

		$headers = ['Contact Name','Business Name','Source','Contact No','Email ID','Website','BusinessIndustry','LeadStatus','Lead Assigned To'];

		
		$php_spreadsheets = new \App\Libraries\Php_spreadsheets();
		$php_spreadsheets->export_excel($headers,$lead_data);

	}

	public function manageLeadForms(){
		$data = ['add_bel_global_js' => base_url('assets/js/lead.js')];
		return default_view('\Modules\Leads\Views\manage_lead_forms',$data);
	}

	public function saveLeadForm(){
		$subscription_time_left = subscription_time_left();

		if(!empty($_POST)){
			$this->form_validation->setRule('FormName', 'Form Name', 'required');

			if(!empty($_POST['ExpiryDate']) && $_POST['ExpiryDate'] < date('Y-m-d')){
				$this->form_validation->setRule('ExpiryDate', 'Expiry Date', 'valid_email',['valid_email' => 'Form Expiry date needs to be equal to or greater then current date.']);    		
			}

			if ($this->form_validation->withRequest($this->request)->run())
			{
				$lead_form_data = [
					'FormName' => $this->request->getPost('FormName'),
					'ExpiryDate' => ($this->request->getPost('ExpiryDate'))?$this->request->getPost('ExpiryDate'):null,
					'CompID' => $this->userdata['CompID'],
					'AddedBy' => $this->userdata['ID'],
					'AddedDate' => date('Y-m-d H:i:s'),
					'FormKey' => md5(date('YmdHis'))
				];

				$lead_form_id = $this->lead_model->saveLeadForm($lead_form_data);

				$lead_form_questions_arr = [
					[
						'LeadFormID' => $lead_form_id,
						'Question' => 'Contact Name',
						'Mandatory' => 'yes'
					],
					[
						'LeadFormID' => $lead_form_id,
						'Question' => 'Email ID',
						'Mandatory' => 'yes'
					],
					[
						'LeadFormID' => $lead_form_id,
						'Question' => 'Contact No',
						'Mandatory' => 'yes'
					],
				];

				if(!empty($_POST['Question']) && !empty(array_filter($_POST['Question']))){
					for($i=0;$i<count(array_filter($_POST['Question']));$i++){
						$lead_form_questions = [
							'LeadFormID' => $lead_form_id,
							'Question' => str_replace('/', '', $_POST['Question'][$i]),
							'Mandatory' => (!empty($_POST['Mandatory'][$i]))?$_POST['Mandatory'][$i]:'no'
						];

						array_push($lead_form_questions_arr, $lead_form_questions);
					}
				}

				$this->lead_model->saveLeadFormQuestions($lead_form_questions_arr);

				$this->session->setFlashdata('flashmsg',['status' => true,'msg' => 'Lead form saved successfully!']);
				$this->response->redirect(base_url('manage-lead-forms'));
			}
		}

		$data = [
			'add_bel_global_js' => base_url('assets/js/lead.js')
		];

		return default_view('\Modules\Leads\Views\save_lead_form',$data);
	}

	public function deleteLeadForm($lead_form_id){
		$subscription_time_left = subscription_time_left();

		$lead_form_data = $this->lead_model->fetchLeadFormData($lead_form_id,$this->userdata);
		if(empty($lead_form_data)){
			echo "Either the form does not exist or does not belong to you.";
			exit;
		}else{
			$this->lead_model->deleteLeadForm($lead_form_id);

			$this->session->setFlashdata('flashmsg',['status' => true, 'msg' => 'Form deleted successfully!']);

			$this->response->redirect(base_url('manage-lead-forms'));
		}
	}
}