<?php

namespace Modules\Leads\Models;

use \CodeIgniter\Model;

class Quotation_model extends Model {

    function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->lead_db_name = $this->db->database;

        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;


        $this->finance_db = \Config\Database::connect();
        $this->finance_db_name = $this->finance_db->database;
    }

    public function saveQuotation($quotation_data, $lead_quotation_id = 0){
        if(empty($lead_quotation_id)){
            $this->finance_db->table(LEAD_QUOTATION)->insert($quotation_data);
            return $this->finance_db->insertID();
        }else{
            $this->finance_db->table(LEAD_QUOTATION)->update($quotation_data,['LeadQuotationID' => $lead_quotation_id]);
            return $lead_quotation_id;
        }
    }

    public function fetchQuotationList($lead_id,$comp_id,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false, $sort_by = '', $sort_order = ''){
        
        $builder = $this->finance_db->table(LEAD_QUOTATION.' LQ');

        if($count == false){
            $query = $builder->groupBy('LQ.LeadQuotationID')
                                      ->limit($limit,$offset);

            if(empty($sort_by)){
                $query = $builder->orderBy('LQ.LeadQuotationID','DESC');
            }
        }

        if(!empty($sort_by) && !empty($sort_order)){
            $builder->orderBy($sort_by, $sort_order);
        }

        
        if(!empty($filter['search_txt'])){
           $query = $builder->where('(LQ.QuotationNo like "%'.$this->finance_db->escapeString($filter['search_txt']).'%" or LQ.TotalPayableAmount like "%'.$this->finance_db->escapeString($filter['search_txt']).'%" or RU.Name like "%'.$this->finance_db->escapeString($filter['search_txt']).'%" or LQ.AddedDate like "%'.$this->finance_db->escapeString($filter['search_txt']).'%")');
        }
        
        $select = ($count == false)?'LQ.LeadQuotationID,LQ.QuotationNo,LQ.TotalPayableAmount,RU.Name,LQ.AddedDate':'count(DISTINCT(LQ.LeadQuotationID)) as total_rows';
        $query = $builder->select($select)
                                  ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = LQ.AddedBy','LEFT')
                                  ->orderBy('LQ.LeadQuotationID','DESC')
                                  ->getWhere(['LQ.LeadID' => $lead_id,'LQ.CompID' => $comp_id,'LQ.AddedDate <=' => $subscription_end_date])
                                  ->getResultArray();
        // echo $this->finance_db->last_query();
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function saveQuotationDetails($quotation_details_data, $lead_quotation_id = 0){
        $this->finance_db->table(LEAD_QUOTATION_DETAILS)->insert($quotation_details_data);
        return $this->finance_db->insertID();
        
    }

    public function saveQuotationDetailsTaxData($quotation_details_tax_data){
        $this->finance_db->table(LEAD_QUOTATION_DETAILS_TAX_DATA)->insert($quotation_details_tax_data);
        return $this->finance_db->insertID();
    }

    public function saveQuotationAdditionalChargesData($lead_quotation_additional_charges_data){
        $this->finance_db->table(LEAD_QUOTATION_ADDITIONAL_CHARGES)->insertBatch($lead_quotation_additional_charges_data);
    }

    public function fetchLeadQuotationData($lead_quotation_id,$comp_id){
        $query = $this->finance_db->table(LEAD_QUOTATION.' LQ')->select('LQ.LeadID,LQ.QuotationNo,LQ.TotalPayableAmount,LQ.TermsAndConditions,LQ.Notes,L.BusinessName,L.ContactName,LQ.AddedDate,LQ.CompBillingAddress,L.Address,L.ContactNo')
                          ->join($this->lead_db_name.'.'.LEADS.' L','L.LeadID = LQ.LeadID','LEFT')
                          ->getWhere(['LQ.LeadQuotationID' => $lead_quotation_id,'LQ.CompID' => $comp_id])
                          ->getRowArray();
        return $query;
    }

    public function fetchLeadQuotationAdditionalChargesData($lead_quotation_id){
        $query = $this->finance_db->table(LEAD_QUOTATION_ADDITIONAL_CHARGES)
                                  ->select('AdditionalChargeType,AdditionalCharge')
                                  ->getWhere(['LeadQuotationID' => $lead_quotation_id])
                                  ->getResultArray();

        return $query;
    }

    public function fetchLeadQuotationDetails($lead_quotation_id){
        $query = $this->finance_db->table(LEAD_QUOTATION_DETAILS.' LQD')
                                  ->select('LQD.Particular,LQD.Quantity,LQD.UOM,LQD.PricePerUnit,LQD.TotalTaxPercentage,GROUP_CONCAT(CONCAT(LQDTA.Tax, "-", LQDTA.TaxPercentage,"%")) as taxes,LQD.TotalAmount,LQD.HSN')
                                  ->join(LEAD_QUOTATION_DETAILS_TAX_DATA.' LQDTA','LQDTA.LeadQuotationDetailID = LQD.LeadQuotationDetailID','LEFT')
                                  ->groupBy('LQD.LeadQuotationDetailID')
                                  ->getWhere(['LQD.LeadQuotationID' => $lead_quotation_id])
                                  ->getResultArray();

        return $query;
    }

    public function fetchLeadQuotationTaxData($lead_quotation_id){
        $query = $this->finance_db->select('Tax,TaxPercentage')
                                  ->getWhere(LEAD_QUOTATION_DETAILS_TAX_DATA)
                                  ->getResultArray();

        return $query;
    }
}