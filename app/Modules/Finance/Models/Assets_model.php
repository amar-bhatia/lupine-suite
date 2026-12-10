<?php

namespace Modules\Finance\Models;

use \CodeIgniter\Model;

class Assets_model extends Model {
    function __construct()
	{
        $this->user_db = \Config\Database::connect();
        $this->db_name = $this->user_db->database;

        $this->finance_db = \Config\Database::connect();
        $this->finance_db_name = $this->finance_db->database;
	}

    public function saveAsset($asset_data, $asset_id = 0){
        if(empty($asset_id)){
            $this->finance_db->table(ASSETS)->insert($asset_data);
            return $this->finance_db->insertID();
        }else{
            $this->finance_db->table(ASSETS)->update($asset_data,['AssetID' => $asset_id,'CompID' => $asset_data['CompID']]);
            return $asset_id;
        }
    }

    /* Partial update of one asset of the company. */
    public function updateAsset($asset_id,$comp_id,$data){
        $this->finance_db->table(ASSETS)->update($data,['AssetID' => $asset_id,'CompID' => $comp_id]);
    }

    public function fetchAssetsList($comp_id,$subscription_end_date,$limit = 10,$offset = 0,$filter = [],$count = false,$sort_by = '',$sort_order = ''){

        $builder = $this->finance_db->table(ASSETS.' A');

        if($count == false){
            $query = $builder->groupBy('A.AssetID')
                             ->limit($limit,$offset);
        }
        
        if(!empty($filter['search_txt'])){
            $search_txt = $this->finance_db->escapeString($filter['search_txt']);
            $query = $builder->where('(A.AssetName like "%'.$search_txt.'%" or ACM.AssetClass like "%'.$search_txt.'%" or AT.AssetType like "%'.$search_txt.'%" or A.AssetCode like "%'.$search_txt.'%" or A.AssetLocation like "%'.$search_txt.'%" or V.VendorName like "%'.$search_txt.'%" or A.InvoiceDate like "%'.$search_txt.'%" or A.TotalInvoiceAmt like "%'.$search_txt.'%" or A.DepreciationPercentage like "%'.$search_txt.'%" or RU.Name like "%'.$search_txt.'%")');
        }

        if(!empty($sort_by) && !empty($sort_order)){
            $builder->orderBy($sort_by, $sort_order);
        }
        
        $select = ($count == false)?'A.AssetID,A.AssetName,ADCA.AssetDepreciationAct,ACM.AssetClass,AT.AssetType,A.AssetCode,A.AssetLocation,V.VendorName,A.InvoiceDate,A.TotalInvoiceAmt,A.DepreciationPercentage,RU.Name':'count(DISTINCT(A.AssetID)) as total_rows';

        $query = $builder->select($select)
                         ->join(ASSET_TYPE.' AT','AT.AssetTypeID = A.AssetTypeID','left')
                         ->join(ASSET_CLASS_MASTER.' ACM','ACM.AssetClassID = A.AssetClassID','left')
                         ->join(ASSET_DEPRECIATION_ACTS_MASTER.' ADCA', 'ADCA.AssetDepreciationActID = ACM.AssetDepreciationActID', 'left')
                         ->join($this->db_name.'.'.VENDORS.' V','V.VendorID = A.VendorID','left')
                         ->join($this->db_name.'.'.REGISTERED_USERS.' RU','RU.ID = A.AddedByRegisteredUserID','left')
                         ->getWhere(['A.CompID' => $comp_id,'A.AddedByRegisteredUserDate <=' => $subscription_end_date])
                         ->getResultArray();
        
        return ($count == false)?$query:$query[0]['total_rows'];
    }

    public function fetchAssetData($asset_id,$comp_id)
    {
        $query = $this->finance_db->table(ASSETS.' A')
                                  ->select('A.ServiceTaxIdentificationNumber,A.AssetName,A.AssetClassID,A.AssetTypeID,A.AssetCode,A.AssetLocation,A.VendorID,A.VendorServiceTaxIdentificationNumber,A.InvoiceDate,A.TotalInvoiceAmt,A.AssetDepreciationActID,A.DepreciationPercentage,A.UsefulLife,A.AssetDepreciationMethodID,A.InvoiceFilePath,A.PutToUseDate,A.ResidualPercentage,A.ShiftType,A.AdditionalDepreciation,A.CashPaidAmount,A.BusinessUsePercent,A.LinkedAssetID,A.ParentAssetID,A.IsCWIP,A.Quantity,A.SerialNumber,A.Custodian,A.TitleDetails')
                                  ->getWhere(['A.CompID' => $comp_id,'A.AssetID' => $asset_id])
                                  ->getRowArray();

        return $query;
    }

    /* Every asset of the company with what the depreciation engine needs (one asset when $asset_id is given).
       PutToUseDate is NULL for capital work in progress. ComponentCost = cost of the components carved out of this asset. */
    public function fetchAssetsForDepreciation($comp_id,$asset_id = 0){
        $builder = $this->finance_db->table(ASSETS.' A')
                                    ->select('A.AssetID,A.AssetName,A.AssetCode,A.AssetLocation,A.AssetClassID,A.AssetTypeID,A.AssetDepreciationActID,ADCA.AssetDepreciationAct,ACM.AssetClass,AT.AssetType,AT.IsDepreciable,A.AssetDepreciationMethodID,A.DepreciationPercentage,A.UsefulLife,A.ResidualPercentage,A.ShiftType,A.AdditionalDepreciation,A.CashPaidAmount,A.BusinessUsePercent,A.LinkedAssetID,A.ParentAssetID,A.IsCWIP,A.Quantity,A.SerialNumber,A.Custodian,A.TitleDetails,A.InvoiceDate,IF(A.IsCWIP = 1,NULL,COALESCE(A.PutToUseDate,A.InvoiceDate)) as PutToUseDate,A.TotalInvoiceAmt,(SELECT COALESCE(SUM(C.TotalInvoiceAmt),0) FROM '.ASSETS.' C WHERE C.ParentAssetID = A.AssetID AND C.CompID = A.CompID) as ComponentCost',false)
                                    ->join(ASSET_TYPE.' AT','AT.AssetTypeID = A.AssetTypeID','left')
                                    ->join(ASSET_CLASS_MASTER.' ACM','ACM.AssetClassID = A.AssetClassID','left')
                                    ->join(ASSET_DEPRECIATION_ACTS_MASTER.' ADCA','ADCA.AssetDepreciationActID = A.AssetDepreciationActID','left')
                                    ->where('A.CompID',$comp_id);
        if(!empty($asset_id)){ $builder->where('A.AssetID',$asset_id); }
        return $builder->orderBy('A.AssetDepreciationActID')->orderBy('A.InvoiceDate')->orderBy('A.AssetID')->get()->getResultArray();
    }

    /* ---------- events (capex, revaluation, impairment, life revision, opening balance, disposal) ---------- */

    /* All events of the company grouped by asset: [AssetID => [event rows in date order]]. */
    public function fetchEventsByAsset($comp_id,$asset_id = 0){
        $builder = $this->finance_db->table(ASSET_EVENTS.' E')->select('E.*')->where('E.CompID',$comp_id);
        if(!empty($asset_id)){ $builder->where('E.AssetID',$asset_id); }
        $rows = $builder->orderBy('E.EventDate')->orderBy('E.EventID')->get()->getResultArray();
        $by = [];
        foreach($rows as $r){ $by[(int)$r['AssetID']][] = $r; }
        return $by;
    }

    public function countEvents($asset_id,$comp_id){
        return $this->finance_db->table(ASSET_EVENTS)->where(['AssetID' => $asset_id,'CompID' => $comp_id])->countAllResults();
    }

    public function fetchEvent($event_id,$comp_id){
        return $this->finance_db->table(ASSET_EVENTS)->getWhere(['EventID' => $event_id,'CompID' => $comp_id])->getRowArray();
    }

    public function saveEvent($data){
        $this->finance_db->table(ASSET_EVENTS)->insert($data);
        return $this->finance_db->insertID();
    }

    public function pairEvents($event_id,$partner_id,$comp_id){
        $this->finance_db->table(ASSET_EVENTS)->update(['PairEventID' => $partner_id],['EventID' => $event_id,'CompID' => $comp_id]);
        $this->finance_db->table(ASSET_EVENTS)->update(['PairEventID' => $event_id],['EventID' => $partner_id,'CompID' => $comp_id]);
    }

    /* Deletes the event and the mirror it made on the linked entry. */
    public function deleteEvent($event_id,$comp_id){
        $e = $this->fetchEvent($event_id,$comp_id);
        if(empty($e)){ return false; }
        $this->finance_db->table(ASSET_EVENTS)->delete(['EventID' => $event_id,'CompID' => $comp_id]);
        if(!empty($e['PairEventID'])){ $this->finance_db->table(ASSET_EVENTS)->delete(['EventID' => $e['PairEventID'],'CompID' => $comp_id]); }
        return $e;
    }

    /* ---------- physical verification ---------- */

    public function saveVerification($data){
        $this->finance_db->table(ASSET_VERIFICATIONS)->insert($data);
        return $this->finance_db->insertID();
    }

    public function fetchVerifications($asset_id,$comp_id){
        return $this->finance_db->table(ASSET_VERIFICATIONS)->where(['AssetID' => $asset_id,'CompID' => $comp_id])->orderBy('VerifiedOn','DESC')->orderBy('VerificationID','DESC')->get()->getResultArray();
    }

    public function deleteVerification($verification_id,$comp_id){
        $this->finance_db->table(ASSET_VERIFICATIONS)->delete(['VerificationID' => $verification_id,'CompID' => $comp_id]);
    }

    /* Latest verification of every asset: [AssetID => row]. */
    public function fetchLatestVerifications($comp_id){
        $rows = $this->finance_db->table(ASSET_VERIFICATIONS.' V')->select('V.*')
                     ->where('V.CompID',$comp_id)
                     ->where('V.VerificationID = (SELECT V2.VerificationID FROM '.ASSET_VERIFICATIONS.' V2 WHERE V2.AssetID = V.AssetID ORDER BY V2.VerifiedOn DESC, V2.VerificationID DESC LIMIT 1)',null,false)
                     ->get()->getResultArray();
        $by = [];
        foreach($rows as $r){ $by[(int)$r['AssetID']] = $r; }
        return $by;
    }

    /* ---------- company settings ---------- */

    public static function settingDefaults(){
        return ['TaxRegime' => 'Normal','RegimeFromFY' => null,'DeferredTaxRate' => 25.17,'LowValueLimit' => 0.0,'VerificationMonths' => 12];
    }

    public function fetchSettings($comp_id){
        $row = $this->finance_db->table(ASSET_SETTINGS)->getWhere(['CompID' => $comp_id])->getRowArray();
        $settings = array_merge(self::settingDefaults(),is_array($row) ? $row : []);
        $settings['BlockAdjustments'] = $this->fetchBlockAdjustments($comp_id);   /* used by Asset_engine::taxBlocks */
        return $settings;
    }

    public function saveSettings($comp_id,$data){
        $exists = $this->finance_db->table(ASSET_SETTINGS)->where('CompID',$comp_id)->countAllResults();
        if($exists){ $this->finance_db->table(ASSET_SETTINGS)->update($data,['CompID' => $comp_id]); }
        else{ $this->finance_db->table(ASSET_SETTINGS)->insert($data + ['CompID' => $comp_id]); }
    }

    /* ---------- unabsorbed depreciation inputs (one row per financial year) ---------- */

    /* [FYStart => ['income','loss','opening']] */
    public function fetchTaxYears($comp_id){
        $rows = $this->finance_db->table(ASSET_TAX_YEARS)->where('CompID',$comp_id)->orderBy('FYStart')->get()->getResultArray();
        $by = [];
        foreach($rows as $r){ $by[(int)$r['FYStart']] = ['income' => (float)$r['IncomeBeforeDepreciation'], 'loss' => (float)$r['LossSetOff'], 'opening' => (float)$r['OpeningUnabsorbed'], 'additional' => (float)$r['OpeningAdditionalPart']]; }
        return $by;
    }

    public function saveTaxYear($comp_id,$fy,$data){
        $exists = $this->finance_db->table(ASSET_TAX_YEARS)->where(['CompID' => $comp_id,'FYStart' => $fy])->countAllResults();
        if($exists){ $this->finance_db->table(ASSET_TAX_YEARS)->update($data,['CompID' => $comp_id,'FYStart' => $fy]); }
        else{ $this->finance_db->table(ASSET_TAX_YEARS)->insert($data + ['CompID' => $comp_id,'FYStart' => $fy]); }
    }

    public function deleteTaxYear($comp_id,$fy){
        $this->finance_db->table(ASSET_TAX_YEARS)->delete(['CompID' => $comp_id,'FYStart' => $fy]);
    }

    /* ---------- block WDV add-back (115BAA proviso) ---------- */

    /* [FYStart => [BlockKey => amount]] */
    public function fetchBlockAdjustments($comp_id){
        $rows = $this->finance_db->table(ASSET_BLOCK_ADJUSTMENTS)->where('CompID',$comp_id)->get()->getResultArray();
        $by = [];
        foreach($rows as $r){ $by[(int)$r['FYStart']][$r['BlockKey']] = (float)$r['WdvAddBack']; }
        return $by;
    }

    /* Replaces every add-back of the year with $amounts ([BlockKey => amount]; zero amounts are not stored). */
    public function saveBlockAdjustments($comp_id,$fy,$amounts,$user_id){
        $this->finance_db->table(ASSET_BLOCK_ADJUSTMENTS)->delete(['CompID' => $comp_id,'FYStart' => $fy]);
        foreach($amounts as $key => $amt){
            if($amt > 0){
                $this->finance_db->table(ASSET_BLOCK_ADJUSTMENTS)->insert(['CompID' => $comp_id,'FYStart' => $fy,'BlockKey' => $key,'WdvAddBack' => $amt,
                    'UpdatedByRegisteredUserID' => $user_id,'UpdatedByRegisteredUserDate' => date('Y-m-d H:i:s')]);
            }
        }
    }

    /* Cost of the components already carved out of a parent (optionally leaving one component out, when it is being edited). */
    public function fetchComponentCost($parent_id,$comp_id,$except_id = 0){
        $b = $this->finance_db->table(ASSETS)->selectSum('TotalInvoiceAmt','total')->where(['ParentAssetID' => $parent_id,'CompID' => $comp_id]);
        if(!empty($except_id)){ $b->where('AssetID !=',$except_id); }
        return (float)($b->get()->getRow()->total ?? 0);
    }

    public function fetchComponents($parent_id,$comp_id){
        return $this->finance_db->table(ASSETS)->select('AssetID,AssetName,AssetCode,TotalInvoiceAmt')->where(['ParentAssetID' => $parent_id,'CompID' => $comp_id])->get()->getResultArray();
    }

    /* The other-Act partner of an asset (book <-> tax) with the Act it is under, or null. */
    public function fetchLinkedAsset($asset_id,$comp_id){
        return $this->finance_db->table(ASSETS.' P')
                                ->select('P.AssetID,P.AssetCode,P.AssetName,P.AssetDepreciationActID,ADCA.AssetDepreciationAct')
                                ->join(ASSETS.' A','A.LinkedAssetID = P.AssetID')
                                ->join(ASSET_DEPRECIATION_ACTS_MASTER.' ADCA','ADCA.AssetDepreciationActID = P.AssetDepreciationActID','left')
                                ->where(['A.AssetID' => $asset_id,'A.CompID' => $comp_id,'P.CompID' => $comp_id])
                                ->get()->getRowArray();
    }

    /* Pair two entries of the same company (both directions). */
    public function linkAssets($asset_id,$partner_id,$comp_id){
        $this->finance_db->table(ASSETS)->update(['LinkedAssetID' => $partner_id],['AssetID' => $asset_id,'CompID' => $comp_id]);
        $this->finance_db->table(ASSETS)->update(['LinkedAssetID' => $asset_id],['AssetID' => $partner_id,'CompID' => $comp_id]);
    }

    /* Copy the purchase facts both Acts share onto the partner entry. */
    public function syncLinkedAsset($asset_id,$comp_id,$shared){
        $this->finance_db->table(ASSETS)->update($shared,['LinkedAssetID' => $asset_id,'CompID' => $comp_id]);
    }

    public function deleteAsset($asset_id,$comp_id){
        $this->finance_db->table(ASSETS)->delete(['AssetID' => $asset_id,'CompID' => $comp_id]);
    }
    
    public function saveAssetTaxesBulk($asset_tax_data_arr){
		$asset_id = $asset_tax_data_arr[0]['AssetID'];
		$this->finance_db->table(ASSET_TAXES)->delete(['AssetID' => $asset_id]);
		$this->finance_db->table(ASSET_TAXES)->insertBatch($asset_tax_data_arr);
	}
	
	public function fetchAssetTaxesDataViaAssetID($asset_id,$comp_id){
    	$query = $this->finance_db->table(ASSET_TAXES.' AT')
                                    ->select('AT.Tax,AT.TaxPercentage')
                                    ->join(ASSETS.' A','A.AssetID = AT.AssetID')
    					  		    ->getWhere(['AT.AssetID' => $asset_id,'A.CompID' => $comp_id])
    					  		    ->getResultArray();

    	return $query;
    }
    
    public function fetchAssetDepreciationActs($country_id){
        $query = $this->finance_db->table(ASSET_DEPRECIATION_ACTS_MASTER)
                                  ->select('AssetDepreciationActID,AssetDepreciationAct')
                                  ->getWhere(['CountryID' => $country_id])
                                  ->getResultArray();
        
        return $query;
    }
    
    public function fetchAssetDepreciationMethods(){
        $query = $this->finance_db->table(ASSET_DEPRECIATION_METHODS_MASTER)
                                  ->select('AssetDepreciationMethodID,AssetDepreciationMethod')
                                  ->get()
                                  ->getResultArray();
        
        return $query;
    }
}