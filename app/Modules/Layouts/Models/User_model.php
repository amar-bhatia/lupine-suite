<?php 
	namespace Modules\Layouts\Models;

	use CodeIgniter\Model;

	class User_model extends Model
	{
		
		function __construct()
		{
			parent::__construct();
        
	        $this->db = \Config\Database::connect('default');

	        $this->user_db = \Config\Database::connect();
	        $this->db_name = $this->user_db->database;

	        $this->finance_db = \Config\Database::connect();
	        $this->finance_db_name = $this->finance_db->database;

	        $this->inventory_db = \Config\Database::connect();
	        $this->inventory_db_name = $this->inventory_db->database;
		}

		public function fetchUserData($username, $password, $comp_id, $device_id = ''){
	        $query = $this->user_db->table(REGISTERED_USERS.' RU')->select('RU.ID,RU.Name,RU.EmailID,RU.CompID,RU.InsertedBy,PM.Privilege,RU.Status,RU.Mobile,RU.ReferralCode,DATE_FORMAT(RU.InsertedDate,"%d %M %Y") as InsertedDate')
	                               ->join(PRIVILEGES_MASTER.' PM','PM.PrivilegeID = RU.PrivilegeID','left')
	                               ->groupBy('RU.ID')
	                               ->getWhere(['RU.EmailID' => $username, 'Password' => $password,'RU.Deleted !=' => '1','RU.CompID' => $comp_id])
	                               ->getRowArray();

	        if(!empty($query)){
	            /* Single-company edition: no subscriptions. Pages still pass a SubscriptionEndDate to list queries; it never expires. */
	            $query['SubscriptionEndDate'] = NO_EXPIRY_DATE;
	        }

	        return $query;
	    }

	    public function fetchCompIDsViaCredentials($username, $password){
	        $query = $this->user_db->table(REGISTERED_USERS)->select('CompID')
	                               ->getWhere(['EmailID' => $username, 'Password' => $password,'Deleted !=' => '1'])
	                               ->getResultArray();

	        return array_column($query,'CompID');
	    }

	    public function fetchUserDataViaApiKey($api_key){
	        $query = $this->user_db->table(REGISTERED_USERS.' RU')->select('RU.ID,RU.CompID,PM.Privilege')
	                               ->join(PRIVILEGES_MASTER.' PM','PM.PrivilegeID = RU.PrivilegeID','left')
	                               ->groupBy('RU.ID')
	                               ->getWhere(['RU.APIKey' => $api_key,'RU.Deleted !=' => '1','RU.Status' => 'Active'])
	                               ->getRowArray();

	        return $query;
	    }

	    
	    public function fetchFirmTypes(){
	        $query = $this->user_db->table(FIRM_TYPE_MASTER)
	        					   ->get()
	        					   ->getResultArray();
	        
	        return $query;
	    }
	    
	    public function fetchRoles($comp_id = 0){
	        $query = $this->user_db->table(ROLES_MASTER)->where('(CompID is null or CompID = "'.$comp_id.'")')
	                               ->get()
	                               ->getResultArray();
	        
	        return $query;
	    }
	    
	    public function fetchBanks(){
	        $query = $this->user_db->table(BANKS_MASTER)
	        				  	   ->get()
	                          	   ->getResultArray();
	        return $query;
	    }
	    
	    public function fetchServices(){
	        $query = $this->user_db->table(SERVICE_MASTER)
	        					   ->get()
	                          	   ->getResultArray();
	        
	        return $query;
	    }
	    
	    public function businessIndustries($comp_id = 0){
	        $query = $this->user_db->table(BUSINESS_INDUSTRY_MASTER)
	        					   ->where('(CompID is null or CompID = "'.$comp_id.'")')
	                               ->get()
	                               ->getResultArray();
	        
	        return $query;
	    }

	    public function fetchPrivileges(){
	        $query = $this->user_db->table(PRIVILEGES_MASTER)
	        				  	   ->get()
	                          	   ->getResultArray();

	        return $query;
	    }

	    public function fetchCompDetailsViaName($comp_name){
	        $query = $this->user_db->table(COMPANY_MASTER.' CM')
	        					   ->select('CompID')
	                               ->getWhere(['CM.CompName' => $comp_name])
	                               ->getRowArray();

	        return $query;
	    }

	    public function fetchUserDataViaUserName($username, $comp_id){
	        $query = $this->user_db->table(REGISTERED_USERS.' RU')->select('RU.ID,RU.Name,RU.EmailID,RU.CompID,RU.InsertedBy,PM.Privilege,RU.Status')
	                               ->join(PRIVILEGES_MASTER.' PM','PM.PrivilegeID = RU.PrivilegeID','left')
	                               ->getWhere(['RU.EmailID' => $username ,'RU.Deleted !=' => '1','RU.CompID' => $comp_id])
	                               ->getRowArray();
	        return $query;
	    }

	    public function fetchCompDetailsViaNameAndFirmType($comp_name,$firm_type_id){
	        $query = $this->user_db->table(COMPANY_MASTER.' CM')
	        					   ->select('CompID')
	                          	   ->getWhere(['CM.CompName' => $comp_name,'FirmTypeID' => $firm_type_id])
	                          	   ->getRowArray();

	        return $query;
	    }

	    public function fetchPrivilegeIDViaPrivelege($privilege){
	        $query = $this->user_db->table(PRIVILEGES_MASTER)->getWhere(['Privilege' => $privilege])
	                               ->getRowArray();

	        return $query;
	    }

	}

?>