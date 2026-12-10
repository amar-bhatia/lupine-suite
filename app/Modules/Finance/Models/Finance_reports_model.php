<?php

namespace Modules\Finance\Models;

use CodeIgniter\Model;

class Finance_reports_model extends Model {
    function __construct()
	{
		parent::__construct();
        
        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;

        $this->finance_db = \Config\Database::connect();
        $this->finance_db_name = $this->finance_db->database;
	}

    public function fetchGSTR1Reports($comp_id,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false){

        $builder = $this->finance_db->table(INVOICE.' I');

        if(!empty($filter['search_txt'])){
            $search_txt = $this->finance_db->escapeString($filter['search_txt']);
            $query = $builder->where('(I.InvoiceNo like "%'.$search_txt.'%" or I.ClientServiceTaxIdentificationNumber like "%'.$search_txt.'%")');
        }

        if(!empty($filter['CompanyGST'])){
            $query = $builder->where('I.CompanyServiceTaxIdentificationNumber',$filter['CompanyGST']);
        }

        if(!empty($filter['DateFrom'])){
            $query = $builder->where('I.ClientInvoiceDate >=',$filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('I.ClientInvoiceDate <=',$filter['DateTo']);
        }

        if(!empty($filter['InvoiceType'])){
            if($filter['InvoiceType'] == 'b2c'){
                $query = $builder->like('I.InvoiceNo','POS','after');
            }

            if($filter['InvoiceType'] == 'b2b'){
                $query = $builder->notLike('I.InvoiceNo','POS','after');
            }
        }

        if($count == false){
            $query = $builder->join($this->db_name.'.'.CLIENTS.' C','C.ClientID = I.ClientID','LEFT')
                             ->join($this->db_name.'.'.STATES_MASTER.' SM','SM.StateID = I.ClientBillingStateID','LEFT')
                             ->join(COMPANY_SERVICE_TAX_MASTER.' CSTM','CSTM.ServiceTaxIdentificationNumber = I.CompanyServiceTaxIdentificationNumber','LEFT')
                             ->join($this->db_name.'.'.STATES_MASTER.' comp_SM','comp_SM.StateID = CSTM.BillingStateID','LEFT')
                             ->groupBy('ID.HSN,(CASE WHEN I.InvoiceNo like "POS%" THEN "b2c" else "b2b" END),I.ClientInvoiceDate,I.ClientServiceTaxIdentificationNumber,SM.StateID')
                             ->orderBy('I.ClientInvoiceDate','ASC')
                             ->limit($limit,$offset);
        }

        $select = ($count == false)?'ID.HSN,C.ClientName,I.ClientServiceTaxIdentificationNumber,C.ClientName,I.ClientInvoiceDate,SUM(TotalAmount) as TotalAmount,CONCAT((SM.StateCode),"-",(CASE WHEN I.InvoiceNo LIKE "POS%" THEN comp_SM.StateName ELSE SM.StateName END)) as place_of_supply,(CASE WHEN I.InvoiceNo like "POS%" THEN "Regular B2C" ELSE "Regular B2B" END) as invoice_type,ID.TotalTaxPercentage,ROUND(SUM(PricePerUnit * CASE WHEN Quantity is not null THEN Quantity ELSE 1 END),2) as taxable_value':'count(DISTINCT ID.HSN,(CASE WHEN I.InvoiceNo like "POS%" THEN "b2c" else "b2b" END),I.ClientInvoiceDate) as total_rows';

        $query = $builder->select($select)
                         ->join(INVOICE_DETAILS.' ID','ID.InvoiceID = I.InvoiceID','LEFT')
                         ->limit($limit,$offset)
                         ->getWhere(['I.IsDeleted !=' => '1','I.CompID' => $comp_id,'I.CreatedDate <=' => $subscription_end_date])
                         ->getResultArray();
        
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function fetchFullGSTR1B2BReports($comp_id,$subscription_end_date,$filter = []){

        $builder = $this->finance_db->table(INVOICE.' I');    

        $query = $builder->select('C.ClientName,I.ClientServiceTaxIdentificationNumber,ID.HSN,I.InvoiceNo,I.ClientInvoiceDate,SUM(TotalAmount) as TotalAmount,CONCAT( (CASE WHEN I.ClientServiceTaxIdentificationNumber is not null THEN LEFT(I.ClientServiceTaxIdentificationNumber,2) ELSE SM.StateCode END),"-",SM.StateName) as place_of_supply,"N" as reverse_charge,"" as applicable_tax_rate,"Regular B2B" as invoice_type,"" as e_commerce_gstin,ID.TotalTaxPercentage,SUM(PricePerUnit * CASE WHEN Quantity is not null THEN Quantity ELSE 1 END) as taxable_value')
                         ->join(INVOICE_DETAILS.' ID','ID.InvoiceID = I.InvoiceID','LEFT')
                         ->join($this->db_name.'.'.CLIENTS.' C','C.ClientID = I.ClientID','LEFT')
                         ->join($this->db_name.'.'.STATES_MASTER.' SM','SM.StateID = I.ClientBillingStateID','LEFT')
                         ->where('I.ClientInvoiceDate >=',$filter['DateFrom'])
                         ->where('I.ClientInvoiceDate <=',$filter['DateTo'])
                         ->notLike('I.InvoiceNo','POS','after')
                         ->groupBy('I.InvoiceNo,ID.HSN,I.ClientInvoiceDate,I.ClientServiceTaxIdentificationNumber,SM.StateID')
                         ->orderBy('I.ClientInvoiceDate','ASC')
                         ->getWhere(['I.IsDeleted !=' => '1','I.CompID' => $comp_id,'I.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST'],'I.CreatedDate <=' => $subscription_end_date])
                         ->getResultArray();

        return $query;
    }

    public function fetchFullGSTR1B2CReports($comp_id,$subscription_end_date,$filter = []){

        $builder = $this->finance_db->table(INVOICE.' I');        

        $query = $builder->select('I.InvoiceNo,ID.HSN,"",CONCAT(LEFT(I.CompanyServiceTaxIdentificationNumber,2),"-",SM.StateName) as place_of_supply,"" as applicable_tax_rate,"" as e_commerce_gstin,ID.TotalTaxPercentage,SUM(PricePerUnit * CASE WHEN Quantity is not null THEN Quantity ELSE 1 END) as taxable_value,"","" as e_commerce_gstin')
                         ->join(INVOICE_DETAILS.' ID','ID.InvoiceID = I.InvoiceID','LEFT')
                         ->join($this->db_name.'.'.CLIENTS.' C','C.ClientID = I.ClientID','LEFT')
                         ->join($this->db_name.'.'.STATES_MASTER.' SM','SM.StateID = I.ClientBillingStateID','LEFT')
                         ->where('I.ClientInvoiceDate >=',$filter['DateFrom'])
                         ->where('I.ClientInvoiceDate <=',$filter['DateTo'])
                         ->Like('I.InvoiceNo','POS','after')
                         ->groupBy('I.InvoiceNo,ID.HSN,I.ClientInvoiceDate,SM.StateID')
                         ->orderBy('I.ClientInvoiceDate','ASC')
                         ->getWhere(['I.IsDeleted !=' => '1','I.CompID' => $comp_id,'I.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST'],'I.CreatedDate <=' => $subscription_end_date])
                         ->getResultArray();
        
        return $query;
    }

    public function fetchFullGSTR3BSalesReport($comp_id,$subscription_end_date,$filter = [], $local = true){
        
        $builder = $this->finance_db->table(INVOICE_DETAILS.' ID');
        $cn_query = '';

        if(!empty($filter['DateFrom'])){
            $query = $builder->where('I.ClientInvoiceDate >=',$filter['DateFrom']);
            $cn_query .= ' and CN.CreditNoteDate >= '.$this->finance_db->escape($filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('I.ClientInvoiceDate <=',$filter['DateTo']);
            $cn_query .= ' and CN.CreditNoteDate <= '.$this->finance_db->escape($filter['DateTo']);
        }

        if($local == true){
            $query = $builder->where('I.ClientBillingCountryID','101');
        }else{
            $query = $builder->where('( (I.ClientBillingCountryID != 101 or I.ClientBillingCountryID is null) and I.InvoiceNo not like "POS%" )');
        }

        $query = $builder->select('SUM(ID.PricePerUnit*(CASE WHEN ID.Quantity is not null THEN ID.Quantity ELSE 1 END)) - (CASE WHEN SUM(CN.ReturnableAmount) is not null THEN SUM(CN.ReturnableAmount) ELSE 0 END) as TaxableAmount,SUM( (ID.PricePerUnit*(CASE WHEN ID.Quantity is not null THEN ID.Quantity ELSE 1 END)) * IDTD_CGST.TaxPercentage / 100) - (CASE WHEN SUM(CN.CGSTAmount) is not null THEN SUM(CN.CGSTAmount) ELSE 0 END) as CGST,
            SUM( (ID.PricePerUnit*(CASE WHEN ID.Quantity is not null THEN ID.Quantity ELSE 1 END)) * IDTD_SGST.TaxPercentage / 100) - (CASE WHEN SUM(CN.SGSTAmount) is not null THEN SUM(CN.SGSTAmount) ELSE 0 END) as SGST,
            SUM( (ID.PricePerUnit*(CASE WHEN ID.Quantity is not null THEN ID.Quantity ELSE 1 END)) * IDTD_IGST.TaxPercentage / 100) - (CASE WHEN SUM(CN.IGSTAmount) is not null THEN SUM(CN.IGSTAmount) ELSE 0 END) as IGST,
            SUM( (ID.PricePerUnit*(CASE WHEN ID.Quantity is not null THEN ID.Quantity ELSE 1 END)) * IDTD_CESS.TaxPercentage / 100) - (CASE WHEN SUM(CN.CESSAmount) is not null THEN SUM(CN.CESSAmount) ELSE 0 END) as CESS')
                         ->join(INVOICE.' I','I.InvoiceID = ID.InvoiceID')
                         ->join(INVOICE_DETAILS_TAX_DATA.' IDTD_CGST','IDTD_CGST.InvoiceDetailID = ID.InvoiceDetailID and IDTD_CGST.Tax = "CGST"','LEFT')
                         ->join(INVOICE_DETAILS_TAX_DATA.' IDTD_SGST','IDTD_SGST.InvoiceDetailID = ID.InvoiceDetailID and IDTD_SGST.Tax = "SGST"','LEFT')
                         ->join(INVOICE_DETAILS_TAX_DATA.' IDTD_IGST','IDTD_IGST.InvoiceDetailID = ID.InvoiceDetailID and IDTD_IGST.Tax = "IGST"','LEFT')
                         ->join(INVOICE_DETAILS_TAX_DATA.' IDTD_CESS','IDTD_CESS.InvoiceDetailID = ID.InvoiceDetailID and IDTD_CESS.Tax = "CESS"','LEFT')
                         ->join('(SELECT CN.InvoiceID, SUM(CND.PricePerUnit * (CASE WHEN CND.Qty is NOT NULL THEN CND.Qty ELSE 1 END) ) as ReturnableAmount, SUM( (CND.PricePerUnit * (CASE WHEN CND.Qty is NOT NULL THEN CND.Qty ELSE 1 END)) * CNDTD.CGSTTaxPercentage / 100 ) as CGSTAmount, SUM( (CND.PricePerUnit * (CASE WHEN CND.Qty is NOT NULL THEN CND.Qty ELSE 1 END)) * CNDTD.SGSTTaxPercentage / 100 ) as SGSTAmount, SUM( (CND.PricePerUnit * (CASE WHEN CND.Qty is NOT NULL THEN CND.Qty ELSE 1 END)) * CNDTD.IGSTTaxPercentage / 100 ) as IGSTAmount, SUM( (CND.PricePerUnit * (CASE WHEN CND.Qty is NOT NULL THEN CND.Qty ELSE 1 END)) * CNDTD.CESSTaxPercentage / 100 ) as CESSAmount FROM credit_notes CN LEFT JOIN credit_note_details CND on CND.CreditNoteID = CN.CreditNoteID LEFT JOIN (SELECT CreditNoteDetailID,(SUM(CASE WHEN Tax = "CGST" THEN TaxPercentage ELSE 0 END )) as CGSTTaxPercentage,(SUM(CASE WHEN Tax = "SGST" THEN TaxPercentage ELSE 0 END )) as SGSTTaxPercentage,(SUM(CASE WHEN Tax = "IGST" THEN TaxPercentage ELSE 0 END )) as IGSTTaxPercentage,(SUM(CASE WHEN Tax = "CESS" THEN TaxPercentage ELSE 0 END )) as CESSTaxPercentage from credit_note_details_tax_data GROUP BY CreditNoteDetailID) as CNDTD on CNDTD.CreditNoteDetailID = CND.CreditNoteDetailID WHERE CN.CompID = "'.$comp_id.'" '.$cn_query.'GROUP BY CN.CreditNoteID) as CN','CN.InvoiceID = I.InvoiceID','LEFT')
                         ->getWhere(['I.IsDeleted !=' => '1','I.CompID' => $comp_id,'I.CreatedDate <=' => $subscription_end_date,'I.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST']])
                         ->getRowArray();

        return $query;
    }

    public function fetchFullGSTR3BLocalExpensesReport($comp_id,$subscription_end_date,$filter = []){
        $builder = $this->finance_db->table(EXPENSES.' E');

        $query = $builder->where('E.VendorBillingCountryID','101');
        
        if(!empty($filter['DateFrom'])){
            $query = $builder->where('E.ExpenseDate >=',$filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('E.ExpenseDate <=',$filter['DateTo']);
        }

        $query = $builder->select('ROUND(SUM( (E.ExpenseAmount) * ET_CGST.TaxPercentage / 100),2) as CGST,ROUND(SUM( (E.ExpenseAmount) * ET_SGST.TaxPercentage / 100),2) as SGST,ROUND(SUM( (E.ExpenseAmount) * ET_IGST.TaxPercentage / 100),2) as IGST')
                         ->join(EXPENSE_TAXES.' ET_CGST','ET_CGST.ExpenseID = E.ExpenseID and ET_CGST.Tax = "CGST" and ET_CGST.TaxType != "RCM" ',"LEFT")
                         ->join(EXPENSE_TAXES.' ET_SGST','ET_SGST.ExpenseID = E.ExpenseID and ET_SGST.Tax = "SGST" and ET_SGST.TaxType != "RCM"',"LEFT")
                         ->join(EXPENSE_TAXES.' ET_IGST','ET_IGST.ExpenseID = E.ExpenseID and ET_IGST.Tax = "IGST" and ET_IGST.TaxType != "RCM"',"LEFT")
                         ->where('(ET_IGST.ExpenseID is not null OR ET_CGST.ExpenseID is not null or ET_SGST.ExpenseID is not null)')
                         ->getWhere(['E.CompID' => $comp_id,'E.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST']])
                         ->getRowArray();

        return $query;
    }

    public function fetchFullGSTR3BInternationalExpensesReport($comp_id,$subscription_end_date,$filter = []){
        $builder = $this->finance_db->table(EXPENSES.' E');

        $query = $builder->where('E.VendorBillingCountryID !=','101');

        if(!empty($filter['DateFrom'])){
            $query = $builder->where('E.ExpenseDate >=',$filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('E.ExpenseDate <=',$filter['DateTo']);
        }

        $query = $builder->select('ROUND(SUM(CASE WHEN E.ExpenseType = "Good" THEN (E.ExpenseAmount) * ET_IGST.TaxPercentage / 100 ELSE 0 END),2) as IGST_good,ROUND(SUM(CASE WHEN E.ExpenseType = "Good" THEN (E.ExpenseAmount) * ET_CESS.TaxPercentage / 100 ELSE 0 END),2) as CESS_good,ROUND(SUM(CASE WHEN E.ExpenseType = "Service" THEN (E.ExpenseAmount) * ET_IGST.TaxPercentage / 100 ELSE 0 END),2) as IGST_service,ROUND(SUM(CASE WHEN E.ExpenseType = "Service" THEN (E.ExpenseAmount) * ET_CESS.TaxPercentage / 100 ELSE 0 END),2) as CESS_service')
                         ->join(EXPENSE_TAXES.' ET_IGST','ET_IGST.ExpenseID = E.ExpenseID and ET_IGST.Tax = "IGST" and ET_IGST.TaxType != "RCM"',"LEFT")
                         ->join(EXPENSE_TAXES.' ET_CESS','ET_CESS.ExpenseID = E.ExpenseID and ET_CESS.Tax = "CESS" and ET_CESS.TaxType != "RCM"',"LEFT")
                         ->where('(ET_IGST.ExpenseID is not null or ET_CESS.ExpenseID is not null)')
                         ->getWhere(['E.CompID' => $comp_id,'E.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST']])
                         ->getRowArray();

        return $query;
    }

    public function fetchFullGSTR3BRCMReport($comp_id,$subscription_end_date,$filter = []){
        $builder = $this->finance_db->table(EXPENSES.' E');
        
        if(!empty($filter['DateFrom'])){
            $query = $builder->where('E.ExpenseDate >=',$filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('E.ExpenseDate <=',$filter['DateTo']);
        }

        $query = $builder->select('SUM(E.ExpenseAmount) as rcm_total,ROUND(SUM( (E.ExpenseAmount) * ET_CGST.TaxPercentage / 100),2) as CGST,ROUND(SUM( (E.ExpenseAmount) * ET_SGST.TaxPercentage / 100),2) as SGST,ROUND(SUM( (E.ExpenseAmount) * ET_IGST.TaxPercentage / 100),2) as IGST,ROUND(SUM( (E.ExpenseAmount) * ET_CESS.TaxPercentage / 100),2) as CESS')
                         // ->join($this->db_name.'.'.VENDORS.' V','V.VendorID = E.VendorID')
                         ->join(VENDOR_SERVICE_TAX_TYPE_MAPPER.' VSTTM','VSTTM.ServiceTaxNumber = E.VendorServiceTaxIdentificationNumber','LEFT')
                         ->join(EXPENSE_TAXES.' ET_CGST','ET_CGST.ExpenseID = E.ExpenseID and ET_CGST.Tax = "CGST" and ET_CGST.TaxType = "RCM"',"LEFT")
                         ->join(EXPENSE_TAXES.' ET_SGST','ET_SGST.ExpenseID = E.ExpenseID and ET_SGST.Tax = "SGST" and ET_SGST.TaxType = "RCM"',"LEFT")
                         ->join(EXPENSE_TAXES.' ET_IGST','ET_IGST.ExpenseID = E.ExpenseID and ET_IGST.Tax = "IGST"  and ET_IGST.TaxType = "RCM"',"LEFT")
                         ->join(EXPENSE_TAXES.' ET_CESS','ET_CESS.ExpenseID = E.ExpenseID and ET_CESS.Tax = "CESS"  and ET_CESS.TaxType = "RCM"',"LEFT")
                         ->where('(ET_CGST.TaxType = "RCM" OR ET_SGST.TaxType = "RCM" OR ET_IGST.TaxType = "RCM" OR ET_CESS.TaxType = "RCM")')
                         ->getWhere(['E.CompID' => $comp_id,'E.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST']])
                         ->getRowArray();

        return $query;
    }

    public function fetchCompanyBillingDetailsViaGST($comp_id,$gst_no){
        $query = $this->finance_db->table(COMPANY_SERVICE_TAX_MASTER.' CSTM')
                                  ->select('CSTM.BillingStateID')
                                  ->getWhere(['CSTM.CompID' => $comp_id,'CSTM.ServiceTaxIdentificationNumber' => $gst_no,'BillingCountryID' => '101'])
                                  ->getRowArray();

        return $query;
    }

    public function fetchInterstateSupplies($subscription_end_date,$comp_id,$comp_billing_state_id,$filter,$business_type='registered'){
        $builder = $this->finance_db->table(INVOICE.' I');
        $cn_query = '';

        if($business_type == 'registered'){
            $query = $builder->where('I.ClientServiceTaxIdentificationNumber is not null');
            $place_of_supply = 'CONCAT(LEFT(I.ClientServiceTaxIdentificationNumber,2),"-",SM.StateName) as StateName';
        }else{
            $query = $builder->where('I.ClientServiceTaxIdentificationNumber is null');
            $place_of_supply = 'CONCAT(SM.StateCode,"-",SM.StateName) as StateName';
        }

        if(!empty($filter['DateFrom'])){
            $query = $builder->where('I.ClientInvoiceDate >=',$filter['DateFrom']);
            $cn_query .= ' and CN.CreditNoteDate >= '.$this->finance_db->escape($filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('I.ClientInvoiceDate <=',$filter['DateTo']);
            $cn_query .= ' and CN.CreditNoteDate <= '.$this->finance_db->escape($filter['DateTo']);
        }

        $query = $builder->select($place_of_supply.',SUM(PricePerUnit * CASE WHEN Quantity is not null THEN Quantity ELSE 1 END) - (CASE WHEN SUM(CN.ReturnableAmount) is not null THEN SUM(CN.ReturnableAmount) ELSE 0 END) as taxable_value,ROUND(SUM((ID.PricePerUnit * CASE WHEN ID.Quantity is NOT NULL THEN ID.Quantity ELSE 1 END) * ID.TotalTaxPercentage / 100) - (CASE WHEN SUM(CN.IGSTAmount) is not null THEN SUM(CN.IGSTAmount) ELSE 0 END),2) as IGST')
                         ->join(INVOICE_DETAILS.' ID','ID.InvoiceID = I.InvoiceID','LEFT')
                         ->join($this->db_name.'.'.STATES_MASTER.' SM','SM.StateID = I.ClientBillingStateID','LEFT')
                         ->join(INVOICE_DETAILS_TAX_DATA.' IDTD_IGST','IDTD_IGST.InvoiceDetailID = ID.InvoiceDetailID and IDTD_IGST.Tax = "IGST"','LEFT')
                         ->join('(SELECT CN.InvoiceID, SUM(CND.PricePerUnit * (CASE WHEN CND.Qty is NOT NULL THEN CND.Qty ELSE 1 END) ) as ReturnableAmount, SUM( (CND.PricePerUnit * (CASE WHEN CND.Qty is NOT NULL THEN CND.Qty ELSE 1 END)) * CNDTD.IGSTTaxPercentage / 100 ) as IGSTAmount FROM credit_notes CN LEFT JOIN credit_note_details CND on CND.CreditNoteID = CN.CreditNoteID LEFT JOIN (SELECT CreditNoteDetailID,(SUM(CASE WHEN Tax = "IGST" THEN TaxPercentage ELSE 0 END )) as IGSTTaxPercentage from credit_note_details_tax_data GROUP BY CreditNoteDetailID) as CNDTD on CNDTD.CreditNoteDetailID = CND.CreditNoteDetailID WHERE CN.CompID = "'.$comp_id.'" '.$cn_query.'GROUP BY CN.CreditNoteID) as CN','CN.InvoiceID = I.InvoiceID','LEFT')
                         ->notLike('I.InvoiceNo','POS','after')
                         ->groupBy('SM.StateID')
                         ->orderBy('I.ClientInvoiceDate','ASC')
                         ->getWhere(['I.IsDeleted !=' => '1','I.CompID' => $comp_id,'I.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST'],'I.CreatedDate <=' => $subscription_end_date,'I.ClientBillingCountryID' => '101','I.ClientBillingStateID !=' => $comp_billing_state_id])
                         ->getResultArray();
        
        return $query;
    }

    public function fetchFullGSTR3BLocalDebitNoteReport($comp_id,$subscription_end_date,$filter = []){
        
        $builder = $this->finance_db->table(DEBIT_NOTES.' DN');

        if(!empty($filter['DateFrom'])){
            $query = $builder->where('DN.DebitNoteDate >=',$filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('DN.DebitNoteDate <=',$filter['DateTo']);
        }

        $query = $builder->select('SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.CGST_TaxPercentage / 100) as CGSTTaxAmount,SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.SGST_TaxPercentage / 100) as SGSTTaxAmount,SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.IGST_TaxPercentage / 100) as IGSTTaxAmount,SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.CESS_TaxPercentage / 100) as CESSAmount')
                                  ->join(DEBIT_NOTE_DETAILS.' DND','DND.DebitNoteID = DN.DebitNoteID')
                                  ->join('(select DebitNoteDetailID,TaxType,SUM(CASE WHEN Tax = "CGST" THEN TaxPercentage ELSE 0 END) as CGST_TaxPercentage,SUM(CASE WHEN Tax = "SGST" THEN TaxPercentage ELSE 0 END) as SGST_TaxPercentage,SUM(CASE WHEN Tax = "IGST" THEN TaxPercentage ELSE 0 END) as IGST_TaxPercentage,SUM(CASE WHEN Tax = "CESS" THEN TaxPercentage ELSE 0 END) as CESS_TaxPercentage FROM '.DEBIT_NOTE_DETAILS_TAX_DATA.' where TaxType = "Buying" GROUP BY DebitNoteDetailID) as DNDTD','DNDTD.DebitNoteDetailID = DND.DebitNoteDetailID','LEFT')
                                  ->getWhere(['DN.CompID' => $comp_id,'DATE_FORMAT(AddedDate,"%Y-%m-%d") <=' => $subscription_end_date,'DN.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST'],'DN.VendorBillingCountryID' => '101','DNDTD.TaxType' => 'Buying'])
                                  ->getRowArray();

        return $query;
    }

    public function fetchFullGSTR3BInternationalDebitNoteReport($comp_id,$subscription_end_date,$filter = []){
        
        $builder = $this->finance_db->table(DEBIT_NOTES.' DN');

        if(!empty($filter['DateFrom'])){
            $query = $builder->where('DN.DebitNoteDate >=',$filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('DN.DebitNoteDate <=',$filter['DateTo']);
        }

        $query = $builder->select('SUM(CASE WHEN DND.ItemType = "Service" THEN (DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.IGST_TaxPercentage / 100 ELSE 0 END) as IGSTTaxAmount_service,SUM(CASE WHEN DND.ItemType = "Good" THEN (DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.IGST_TaxPercentage / 100 ELSE 0 END) as IGSTTaxAmount_good,SUM(CASE WHEN DND.ItemType = "Service" THEN (DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.CESS_TaxPercentage / 100 ELSE 0 END) as CESSAmount_service,SUM(CASE WHEN DND.ItemType = "Good" THEN (DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.CESS_TaxPercentage / 100 ELSE 0 END) as CESSAmount_good')
                                  ->join(DEBIT_NOTE_DETAILS.' DND','DND.DebitNoteID = DN.DebitNoteID')
                                  ->join('(select DebitNoteDetailID,TaxType,SUM(CASE WHEN Tax = "CGST" THEN TaxPercentage ELSE 0 END) as CGST_TaxPercentage,SUM(CASE WHEN Tax = "SGST" THEN TaxPercentage ELSE 0 END) as SGST_TaxPercentage,SUM(CASE WHEN Tax = "IGST" THEN TaxPercentage ELSE 0 END) as IGST_TaxPercentage,SUM(CASE WHEN Tax = "CESS" THEN TaxPercentage ELSE 0 END) as CESS_TaxPercentage FROM '.DEBIT_NOTE_DETAILS_TAX_DATA.' where TaxType = "Buying" GROUP BY DebitNoteDetailID) as DNDTD','DNDTD.DebitNoteDetailID = DND.DebitNoteDetailID','LEFT')
                                  ->getWhere(['DN.CompID' => $comp_id,'DATE_FORMAT(AddedDate,"%Y-%m-%d") <=' => $subscription_end_date,'DN.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST'],'DN.VendorBillingCountryID !=' => '101','DNDTD.TaxType' => 'Buying'])
                                  ->getRowArray();

        return $query;
    }

    public function fetchFullGSTR3BRCMDebitNoteReport($comp_id,$subscription_end_date,$filter = []){
        
        $builder = $this->finance_db->table(DEBIT_NOTES.' DN');

        if(!empty($filter['DateFrom'])){
            $query = $builder->where('DN.DebitNoteDate >=',$filter['DateFrom']);
        }

        if(!empty($filter['DateTo'])){
            $query = $builder->where('DN.DebitNoteDate <=',$filter['DateTo']);
        }

        $query = $builder->select('SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END)) as taxable_amount,SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.CGST_TaxPercentage / 100) as CGSTTaxAmount,SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.SGST_TaxPercentage / 100) as SGSTTaxAmount,SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.IGST_TaxPercentage / 100) as IGSTTaxAmount,SUM((DND.PricePerUnit * CASE WHEN DND.Quantity > 0 THEN DND.Quantity ELSE 1 END) * DNDTD.CESS_TaxPercentage / 100) as CESSAmount')
                                  ->join(DEBIT_NOTE_DETAILS.' DND','DND.DebitNoteID = DN.DebitNoteID')
                                  ->join('(select DebitNoteDetailID,TaxType,SUM(CASE WHEN Tax = "CGST" THEN TaxPercentage ELSE 0 END) as CGST_TaxPercentage,SUM(CASE WHEN Tax = "SGST" THEN TaxPercentage ELSE 0 END) as SGST_TaxPercentage,SUM(CASE WHEN Tax = "IGST" THEN TaxPercentage ELSE 0 END) as IGST_TaxPercentage,SUM(CASE WHEN Tax = "CESS" THEN TaxPercentage ELSE 0 END) as CESS_TaxPercentage FROM '.DEBIT_NOTE_DETAILS_TAX_DATA.' where TaxType = "RCM" GROUP BY DebitNoteDetailID) as DNDTD','DNDTD.DebitNoteDetailID = DND.DebitNoteDetailID','LEFT')
                                  ->getWhere(['DN.CompID' => $comp_id,'DATE_FORMAT(AddedDate,"%Y-%m-%d") <=' => $subscription_end_date,'DN.CompanyServiceTaxIdentificationNumber' => $filter['CompanyGST'],'DNDTD.TaxType' => 'RCM'])
                                  ->getRowArray();

        return $query;
    }
}