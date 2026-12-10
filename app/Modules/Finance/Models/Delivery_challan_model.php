<?php

namespace Modules\Finance\Models;

use \CodeIgniter\Model;

class Delivery_challan_model extends Model {
    function __construct()
	{
        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;

        $this->finance_db = \Config\Database::connect();
        $this->finance_db_name = $this->finance_db->database;
	}
	
	public function saveDeliveryChallan($delivery_challan_data, $delivery_challan_id = 0){
        if(empty($delivery_challan_id)){
            $this->finance_db->table(DELIVERY_CHALLAN)->insert($delivery_challan_data);
            return $this->finance_db->insertID();
        }else{
            $this->finance_db->table(DELIVERY_CHALLAN)->update($delivery_challan_data,['DeliveryChallanID' => $delivery_challan_id]);
            return $delivery_challan_id;
        }
    }
    
    public function saveDeliveryChallanDetails($delivery_challan_details_data){
        $this->finance_db->table(DELIVERY_CHALLAN_DETAILS)->insert($delivery_challan_details_data);
        return $this->finance_db->insertID();
    }

    public function saveDeliveryChallanDetailsTaxData($delivery_challan_details_data){
        $this->finance_db->table(DELIVERY_CHALLAN_DETAILS_TAX_DATA)->insertBatch($delivery_challan_details_data);
    }
    
    public function saveDeliveryChallanAdditionalChargesData($delivery_challan_additional_charges_data){
        $this->finance_db->table(DELIVERY_CHALLAN_ADDITIONAL_CHARGES)->insertBatch($delivery_challan_additional_charges_data);
    }
    
    public function fetchDeliveryChallanData($delivery_challan_id,$comp_id){
        $query = $this->finance_db->table(DELIVERY_CHALLAN.' DC')
                                  ->select('DC.ChallanNo,DC.PurchaseOrderNo,DC.PurchaseOrderNo,CM.CompName,DC.CompanyAddress,STTM.ServiceTaxType as company_tax_type,DC.CompanyServiceTaxIdentificationNumber,FTM.FirmType,DC.CreatedDate,DC.DeliveryDate,STTM_ct.ServiceTaxType,DC.ClientServiceTaxIdentificationNumber,DC.ClientBillingAddress,DC.ClientShippingAddress,DC.ClientContactNo,C.ClientName,FTM_c.FirmType as client_FirmType,DC.CustomerNotes,CM.EmailID,DC.CompanyContactNumber,TITM.TaxIdentificationType,C.TaxIdentificationNumber,DC.TotalPayableAmount,CU.ClientUserEmailID,CM.SignatureImgPath,CM.CompLogoPath')
                                  ->join($this->db_name.'.'.CLIENTS.' C','C.ClientID = DC.ClientID','LEFT')
                                  ->join($this->db_name.'.'.FIRM_TYPE_MASTER.' FTM_c','FTM_c.FirmTypeID = C.FirmTypeID','LEFT')
                                  ->join('(SELECT ClientID, ClientUserEmailID from '.$this->db_name.'.'.CLIENT_USERS.' GROUP BY ClientID) as CU','CU.ClientID = C.ClientID','LEFT')
                                  ->join(SERVICE_TAX_TYPES_MASTER.' STTM','STTM.ServiceTaxTypeID = DC.CompanyServiceTaxTypeID','left')
                                  ->join(SERVICE_TAX_TYPES_MASTER.' STTM_ct','STTM_ct.ServiceTaxTypeID = DC.ServiceTaxTypeID','left')
                                  ->join($this->db_name.'.'.COMPANY_MASTER.' CM','CM.CompID = DC.CompID','left')
                                  ->join($this->db_name.'.'.FIRM_TYPE_MASTER.' FTM','FTM.FirmTypeID = CM.FirmTypeID','LEFT')
                                  ->join($this->db_name.'.'.TAX_IDENTIFICATION_TYPE_MASTER.' TITM','TITM.TaxIdentificationTypeID = C.TaxIdentificationTypeID','LEFT')
                                  ->groupBy('DC.DeliveryChallanID')
                                  ->getWhere(['DC.DeliveryChallanID' => $delivery_challan_id,'DC.CompID' => $comp_id])
                                  ->getRowArray();

        return $query;
    }
    
    public function fetchDeliveryChallanDetails($delivery_challan_id,$comp_id){
        $query = $this->finance_db->table(DELIVERY_CHALLAN_DETAILS.' DCD')
                                  ->select('DCD.Particular,DCD.ParticularType,DCD.BarcodeNo,DCD.Quantity,DCD.UOM,DCD.PricePerUnit,DCD.TotalAmount,DCD.HSN,DCD.Discount,DCD.TotalTaxPercentage')
                                  ->join(DELIVERY_CHALLAN.' DC','DC.DeliveryChallanID = DCD.DeliveryChallanID and DC.CompID = '.$comp_id)
                                  ->groupBy('DCD.DeliveryChallanDetailID')
                                  ->getWhere(['DC.DeliveryChallanID' => $delivery_challan_id,'DC.CompID' => $comp_id])
                                  ->getResultArray();

        return $query;
    }
    
    public function fetchDeliveryChallanDetailsTaxData($delivery_challan_id,$comp_id){
        $query = $this->finance_db->table(DELIVERY_CHALLAN_DETAILS_TAX_DATA.' DCDTD')
                                  ->select('DCD.Particular,DCDTD.Tax,DCDTD.TaxPercentage,DCD.Quantity,DCD.PricePerUnit,DCD.Discount')
                                  ->join(DELIVERY_CHALLAN_DETAILS.' DCD','DCD.DeliveryChallanDetailID = DCDTD.DeliveryChallanDetailID')
                                  ->join(DELIVERY_CHALLAN.' DC','DC.DeliveryChallanID = DCD.DeliveryChallanID')
                                  ->getWhere(['DCD.DeliveryChallanID' => $delivery_challan_id,'DC.CompID' => $comp_id])
                                  ->getResultArray();

        return $query;
    }
    
    public function fetchDeliveryChallanAdditionalChargesData($delivery_challan_id,$comp_id){
        $query = $this->finance_db->table(DELIVERY_CHALLAN_ADDITIONAL_CHARGES.' DCAC')
                                  ->select('DCAC.AdditionalChargeType,DCAC.Additionalcharge')
                                  ->join(DELIVERY_CHALLAN.' DC','DC.DeliveryChallanID = DCAC.DeliveryChallanID')
                                  ->getWhere(['DCAC.DeliveryChallanID' => $delivery_challan_id,'DC.CompID' => $comp_id])
                                  ->getResultArray();

        return $query;
    }
    
    public function fetchDeliveryChallanList($comp_id,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false,$sort_by = '',$sort_order = ''){

        $builder = $this->finance_db->table(DELIVERY_CHALLAN.' DC');

        if($count == false){
            $query = $builder->groupBy('DC.DeliveryChallanID')
                             ->limit($limit,$offset);
        }

        if(!empty($sort_by) && !empty($sort_order)){
            $builder->orderBy($sort_by, $sort_order);
        }

        if(!empty($filter['ClientID'])){
            $query = $builder->where('DC.ClientID',$filter['ClientID']);
        }

        if(!empty($filter['CompanyGST'])){
            $query = $builder->where('DC.CompanyServiceTaxIdentificationNumber',$filter['CompanyGST']);
        }
        
        if(!empty($filter['search_txt'])){
            $query = $builder->where('(C.ClientName like "%'.$this->finance_db->escapeString($filter['search_txt']).'%" or DC.ChallanNo like "%'.$this->finance_db->escapeString($filter['search_txt']).'%")');
        }
    
        $overdue_query_where = '';
        
        if(!empty($filter['DeliveryDateFrom'])){
            $query = $builder->where('DC.DeliveryDate >=',$filter['DeliveryDateFrom']);
        }

        if(!empty($filter['DeliveryDateTo'])){
            $query = $builder->where('DC.DeliveryDate <=',$filter['DeliveryDateTo']);
        }
        
        
        
        $select = ($count == false)?'DC.DeliveryChallanID,DC.ChallanNo,DC.PurchaseOrderNo,DC.CompanyServiceTaxIdentificationNumber,DC.ClientServiceTaxIdentificationNumber,DC.ClientContactNo,DC.DeliveryDate,C.ClientName,DC.TotalPayableAmount':'count(DISTINCT(DC.DeliveryChallanID)) as total_rows';
        $query = $builder->select($select)
                         ->join($this->db_name.'.'.CLIENTS.' C','C.ClientID = DC.ClientID','left')
                         ->getWhere(['DC.CompID' => $comp_id,'DC.DeliveryDate <=' => $subscription_end_date])
                         ->getResultArray();

        return ($count == false)?$query:$query[0]['total_rows'];
    }
    
    public function deleteDeliveryChallan($delivery_challan_id,$comp_id){
        $this->finance_db->table(DELIVERY_CHALLAN.' DC')
                        ->delete(['DeliveryChallanID' => $delivery_challan_id,'CompID' => $comp_id]);
    }
}