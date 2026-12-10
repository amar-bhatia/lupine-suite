<?php

namespace Modules\Finance\Controllers;

use \App\Libraries\Tax_advisor;

/* Tax Saver: turns this company's recorded turnover, purchases, expenses and receipts for an Indian financial year
   (1 April - 31 March) into legal tax-planning suggestions. Read-only: nothing is written to the database. */
class Tax_saver_controller extends \CodeIgniter\Controller {

    public function __construct(){
        $this->session = \Config\Services::session();
        $this->userdata = $this->session->get('user_data');
        $this->tax_saver_model = new \Modules\Finance\Models\Tax_saver_model();
    }

    /* Start year of the financial year that contains $date (FY 2026-27 starts 2026-04-01). */
    private function fyStartYear($date){
        $t = strtotime($date);
        return ((int)date('n', $t) >= 4) ? (int)date('Y', $t) : (int)date('Y', $t) - 1;
    }

    public function index(){
        $comp_id = $this->userdata['CompID'];
        $today = date('Y-m-d');
        $current_fy = $this->fyStartYear($today);

        $fy = (int)$this->request->getGet('fy');
        if($fy < $current_fy - 6 || $fy > $current_fy){ $fy = $current_fy; }

        $from = $fy.'-04-01';
        $to = ($fy + 1).'-03-31';
        $in_progress = ($fy === $current_fy);
        $days_elapsed = $in_progress ? max(1, (int)floor((strtotime($today) - strtotime($from)) / 86400) + 1) : 365;

        $m = $this->tax_saver_model;
        $turnover = $m->fetchTurnover($comp_id, $from, $to);
        $credit_notes = $m->fetchCreditNoteValue($comp_id, $from, $to);
        $expenses = $m->fetchExpenses($comp_id, $from, $to);
        $purchases = $m->fetchPurchases($comp_id, $from, $to);
        $receipts = $m->fetchReceipts($comp_id, $from, $to);
        $msme = $m->fetchMsmeSpend($comp_id, $from, $to);

        /* Tax depreciation for the year from the assets entered under the Income Tax Act: block-wise, the same engine as the Tax Depreciation report. */
        $assets_model = new \Modules\Finance\Models\Assets_model();
        $it_assets = [];
        foreach($assets_model->fetchAssetsForDepreciation($comp_id) as $asset){
            if((int)$asset['AssetDepreciationActID'] === \App\Libraries\Depreciation::ACT_INCOME_TAX && !empty($asset['PutToUseDate'])){ $it_assets[] = $asset; }
        }
        $it_blocks = \App\Libraries\Asset_engine::taxBlocks($it_assets, $assets_model->fetchEventsByAsset($comp_id), $assets_model->fetchSettings($comp_id), $fy);
        $it_depreciation = \App\Libraries\Asset_engine::blockTotals($it_blocks['blocks'][$fy] ?? [])['allowable'];

        $net_turnover = max($turnover['total'] - $credit_notes, 0);

        $advice = (new Tax_advisor())->advise([
            'fy_start'       => $from,
            'fy_end'         => $to,
            'today'          => $today,
            'in_progress'    => $in_progress,
            'days_elapsed'   => $days_elapsed,
            'firm_type_id'   => $m->fetchFirmTypeID($comp_id),
            'turnover'       => $net_turnover,
            'goods'          => min($turnover['goods'], $net_turnover),
            'b2c'            => min($turnover['b2c'], $net_turnover),
            'output_gst'     => $m->fetchOutputGst($comp_id, $from, $to),
            'expenses'       => $expenses['total'],
            'expense_gst'    => $expenses['gst'],
            'purchases'      => $purchases['total'],
            'purchase_gst'   => $purchases['gst'],
            'tds_credit'     => $m->fetchTdsCredit($comp_id, $from, $to),
            'asset_purchases'=> $m->fetchAssetPurchases($comp_id, $from, $to),
            'receipts_total' => $receipts['total'],
            'receipts_cash'  => $receipts['cash'],
            'it_depreciation'=> round($it_depreciation, 2),
            'msme_spend'     => $msme['total'],
            'msme_vendors'   => $msme['vendors'],
        ]);

        $first_invoice = $m->fetchFirstInvoiceDate($comp_id);
        $first_fy = ($first_invoice) ? $this->fyStartYear($first_invoice) : $current_fy;
        $fy_options = [];
        for($y = $current_fy; $y >= max($first_fy, $current_fy - 6); $y--){ $fy_options[] = $y; }

        return default_view('\Modules\Finance\Views\tax_saver', [
            'fy'          => $fy,
            'fy_options'  => $fy_options,
            'advice'      => $advice,
            'rules_as_of' => Tax_advisor::RULES_REVIEWED,
        ]);
    }
}
