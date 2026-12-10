<?php

namespace App\Libraries;

/* Depreciation schedules for the two Acts an Indian business reports under. Pure logic: no database, no request.
   Every figure the asset screens, the schedule page and the depreciation register show comes from here.

   COMPANIES ACT, 2013, SCHEDULE II (book depreciation)
   - Useful life in years comes from Part C of the Schedule (asset type master) and may be changed by the company (with disclosure).
   - Residual value: not more than 5% of cost (0% for intangibles, which follow AS 26 / Ind AS 38).
   - Straight line: (cost - residual) / life.  Written down value: rate = 1 - residual^(1/life), the usual derivation of the WDV rate.
   - Depreciation starts on the date the asset is available for use; the first year is charged pro rata by days.
   - Plant and machinery used double / triple shift: depreciation is increased by 50% / 100% for the extra shift.
   - The final year writes the asset down exactly to its residual value.

   INCOME TAX ACT (tax depreciation, Income-tax Rules Appendix I)
   - Written down value method at the block rate in the asset type master.
   - Asset used for less than 180 days in the year of acquisition: half the normal rate that year.
   - Additional depreciation (new plant and machinery of a manufacturer / generator): 20% of cost in the year of acquisition,
     only 10% if used for less than 180 days, the other 10% in the next year.
   - A payment made in cash above Rs 10,000 is not part of the actual cost.
   - Tax depreciation is really worked on the whole block, not asset by asset: this schedule is the asset's indicative share.

   The Acts' own section numbers changed with the Income-tax Act, 2025; this class names the rules instead. */
class Depreciation {

    const ACT_INCOME_TAX = 1;      /* asset_depreciation_acts_master.AssetDepreciationActID */
    const ACT_COMPANIES  = 2;
    const METHOD_SLM     = 1;      /* asset_depreciation_methods_master.AssetDepreciationMethodID */
    const METHOD_WDV     = 2;

    const MAX_RESIDUAL_PCT      = 5.0;
    const IT_HALF_RATE_DAYS     = 180;
    const IT_ADDITIONAL_PCT     = 20.0;
    const IT_CASH_LIMIT         = 10000;
    const IT_DEFAULT_HORIZON    = 20;   /* years shown for a never-ending WDV schedule */

    /* Companies Act straight-line rate in % for a life (years) and residual % of cost. */
    public static function slmRate($life, $residual_pct = 5.0){
        return ($life > 0) ? round((1 - $residual_pct / 100) / $life * 100, 2) : 0.0;
    }

    /* Companies Act WDV rate in %: 1 - residual^(1/life). Not defined for a nil residual, so the caller must use SLM. */
    public static function wdvRate($life, $residual_pct = 5.0){
        if($life <= 0 || $residual_pct <= 0){ return 0.0; }
        return round((1 - pow($residual_pct / 100, 1 / $life)) * 100, 2);
    }

    /* Start year of the Indian financial year (April - March) containing $date. */
    public static function fyStartYear($date){
        $t = strtotime($date);
        return ((int)date('n', $t) >= 4) ? (int)date('Y', $t) : (int)date('Y', $t) - 1;
    }

    public static function fyLabel($start_year){
        return $start_year.'-'.substr((string)($start_year + 1), 2);
    }

    public static function daysInFy($start_year){
        return (int)((strtotime(($start_year + 1).'-03-31') - strtotime($start_year.'-04-01')) / 86400) + 1;
    }

    /* Days the asset is in use in its first financial year (put-to-use date to 31 March, both ends counted). */
    public static function firstYearDays($put_to_use){
        $fy = self::fyStartYear($put_to_use);
        return (int)((strtotime(($fy + 1).'-03-31') - strtotime($put_to_use)) / 86400) + 1;
    }

    /* Cost the Income Tax Act accepts: cash paid above Rs 10,000 is ignored. */
    public static function incomeTaxCost($cost, $cash_paid = 0){
        return ($cash_paid > self::IT_CASH_LIMIT) ? max(0, $cost - $cash_paid) : $cost;
    }

    /* $a: act_id, cost, put_to_use (Y-m-d), method (1 SLM / 2 WDV), rate (% for IT), life (years), residual_pct,
       shift (Single|Double|Triple), additional (bool), cash_paid, horizon (years, optional).
       Returns rows: fy_start, fy, days, opening, depreciation, additional, closing, note. */
    public static function schedule(array $a){
        $cost = round((float)($a['cost'] ?? 0), 2);
        $date = $a['put_to_use'] ?? '';
        if($cost <= 0 || $date === '' || strtotime($date) === false){ return []; }

        return ((int)($a['act_id'] ?? 0) === self::ACT_INCOME_TAX) ? self::incomeTax($a, $cost, $date) : self::companiesAct($a, $cost, $date);
    }

    /* ---------------------------------- Income Tax Act ---------------------------------- */
    private static function incomeTax(array $a, $cost, $date){
        $rate = max(0, (float)($a['rate'] ?? 0)) / 100;
        $horizon = (int)($a['horizon'] ?? self::IT_DEFAULT_HORIZON);
        $base = self::incomeTaxCost($cost, (float)($a['cash_paid'] ?? 0));
        $days1 = self::firstYearDays($date);
        $half = ($days1 < self::IT_HALF_RATE_DAYS);
        $extra = !empty($a['additional']);
        $fy = self::fyStartYear($date);

        $rows = [];
        $wdv = $base;
        $pending_additional = 0;

        for($i = 0; $i < $horizon && $wdv > 0.5; $i++){
            $open = $wdv;
            $note = '';

            if($i === 0){
                $dep = $open * $rate * ($half ? 0.5 : 1);
                $add = $extra ? $base * self::IT_ADDITIONAL_PCT / 100 * ($half ? 0.5 : 1) : 0;
                $pending_additional = ($extra && $half) ? $base * self::IT_ADDITIONAL_PCT / 100 * 0.5 : 0;
                if($half){ $note = 'Used under 180 days: half rate'; }
                if($base < $cost){ $note = trim($note.' Cash paid above Rs 10,000 excluded from cost'); }
            }else{
                $dep = $open * $rate;
                $add = $pending_additional;
                if($add > 0){ $note = 'Balance of additional depreciation'; }
                $pending_additional = 0;
            }

            $dep = round($dep, 2);
            $add = round($add, 2);
            if($dep + $add > $open){ $dep = round(max(0, $open - $add), 2); $add = round(min($add, $open), 2); }

            $wdv = round($open - $dep - $add, 2);
            $rows[] = ['fy_start' => $fy + $i, 'fy' => self::fyLabel($fy + $i), 'days' => ($i === 0) ? $days1 : self::daysInFy($fy + $i),
                       'opening' => $open, 'depreciation' => $dep, 'additional' => $add, 'closing' => $wdv, 'note' => $note];
        }

        return $rows;
    }

    /* ---------------------------------- Companies Act, Schedule II ---------------------------------- */
    private static function companiesAct(array $a, $cost, $date){
        $life = (float)($a['life'] ?? 0);
        if($life <= 0){ return []; }

        $residual_pct = min(self::MAX_RESIDUAL_PCT, max(0, (float)($a['residual_pct'] ?? self::MAX_RESIDUAL_PCT)));
        $residual = round($cost * $residual_pct / 100, 2);
        $depreciable = round($cost - $residual, 2);
        $method = ((int)($a['method'] ?? self::METHOD_SLM) === self::METHOD_WDV && $residual_pct > 0) ? self::METHOD_WDV : self::METHOD_SLM;
        $shift = $a['shift'] ?? 'Single';
        $mult = ($shift === 'Triple') ? 2.0 : (($shift === 'Double') ? 1.5 : 1.0);

        $slm_annual = $depreciable / $life;
        $wdv_rate = ($method === self::METHOD_WDV) ? (1 - pow($residual_pct / 100, 1 / $life)) : 0;

        $fy = self::fyStartYear($date);
        $rows = [];
        $wdv = $cost;
        $elapsed = 0.0;

        for($i = 0; $i < 100 && ($wdv - $residual) > 0.005 && $elapsed < $life - 1e-9; $i++){
            $open = $wdv;
            $days = ($i === 0) ? self::firstYearDays($date) : self::daysInFy($fy + $i);
            $fraction = ($i === 0) ? $days / self::daysInFy($fy) : 1.0;
            $fraction = min($fraction, $life - $elapsed);
            $last = ($elapsed + $fraction >= $life - 1e-9);

            if($method === self::METHOD_WDV){
                $dep = $last ? ($open - $residual) : $open * $wdv_rate * $mult * $fraction;
            }else{
                $dep = $slm_annual * $mult * $fraction;
            }

            $dep = round(min($dep, $open - $residual), 2);
            if($last){ $dep = round($open - $residual, 2); }

            $note = '';
            if($i === 0 && $fraction < 1){ $note = 'Pro rata from '.date('d-m-Y', strtotime($date)).' ('.$days.' days)'; }
            if($mult > 1){ $note = trim($note.' '.$shift.' shift: +'.(($mult - 1) * 100).'%'); }
            if($last){ $note = trim($note.' Written down to residual value'); }

            $wdv = round($open - $dep, 2);
            $elapsed += $fraction;
            $rows[] = ['fy_start' => $fy + $i, 'fy' => self::fyLabel($fy + $i), 'days' => $days,
                       'opening' => $open, 'depreciation' => $dep, 'additional' => 0, 'closing' => $wdv, 'note' => $note];
        }

        return $rows;
    }

    /* Turns what a user typed into the parameters that are actually allowed, using the asset type master ($type) as the limit.
       $in:   act_id, method, life, residual_pct, shift, additional, cash_paid, cost
       $type: UsefulLife, ResidualPercentage, AllowsAdditionalDepreciation, AllowsShiftLoading
       $it_rate: the type's Income Tax block rate (%), used only for the Income Tax Act.
       Returns act_id, method, rate (the rate shown on screen and stored), life, residual_pct, shift, additional, cash_paid. */
    public static function resolve(array $in, array $type, $it_rate = null){
        $act = ((int)($in['act_id'] ?? 0) === self::ACT_INCOME_TAX) ? self::ACT_INCOME_TAX : self::ACT_COMPANIES;
        $cost = max(0, (float)($in['cost'] ?? 0));

        if($act === self::ACT_INCOME_TAX){
            $cash = (float)($in['cash_paid'] ?? 0);
            return ['act_id' => $act, 'method' => self::METHOD_WDV, 'rate' => (float)$it_rate, 'life' => null, 'residual_pct' => null,
                    'shift' => 'Single', 'additional' => (!empty($type['AllowsAdditionalDepreciation']) && !empty($in['additional'])) ? 1 : 0,
                    'cash_paid' => min($cost, max(0, $cash))];
        }

        $life = (float)($in['life'] ?? 0);
        if($life <= 0 || $life > 100){ $life = (float)($type['UsefulLife'] ?? 0); }

        $residual = (isset($in['residual_pct']) && $in['residual_pct'] !== '' && is_numeric($in['residual_pct']))
            ? (float)$in['residual_pct'] : (float)($type['ResidualPercentage'] ?? self::MAX_RESIDUAL_PCT);
        $residual = min(self::MAX_RESIDUAL_PCT, max(0, $residual));
        if(isset($type['ResidualPercentage']) && (float)$type['ResidualPercentage'] <= 0){ $residual = 0.0; }   /* intangibles keep a nil residual */

        $method = ((int)($in['method'] ?? self::METHOD_SLM) === self::METHOD_WDV && $residual > 0) ? self::METHOD_WDV : self::METHOD_SLM;
        $shift = (!empty($type['AllowsShiftLoading']) && in_array(($in['shift'] ?? ''), ['Double', 'Triple'], true)) ? $in['shift'] : 'Single';
        $rate = ($method === self::METHOD_WDV) ? self::wdvRate($life, $residual) : self::slmRate($life, $residual);

        return ['act_id' => $act, 'method' => $method, 'rate' => $rate, 'life' => $life, 'residual_pct' => $residual,
                'shift' => $shift, 'additional' => 0, 'cash_paid' => 0];
    }

    /* Schedule for a saved asset row (see Assets_model::fetchAssetsForDepreciation). */
    public static function scheduleForAsset(array $asset, $horizon = null){
        $in = [
            'act_id' => (int)$asset['AssetDepreciationActID'],
            'cost' => (float)$asset['TotalInvoiceAmt'],
            'put_to_use' => $asset['PutToUseDate'],
            'method' => (int)$asset['AssetDepreciationMethodID'],
            'rate' => (float)$asset['DepreciationPercentage'],
            'life' => (float)$asset['UsefulLife'],
            'residual_pct' => ($asset['ResidualPercentage'] === null || $asset['ResidualPercentage'] === '') ? self::MAX_RESIDUAL_PCT : (float)$asset['ResidualPercentage'],
            'shift' => $asset['ShiftType'] ?? 'Single',
            'additional' => !empty($asset['AdditionalDepreciation']),
            'cash_paid' => (float)($asset['CashPaidAmount'] ?? 0),
        ];
        if($horizon !== null){ $in['horizon'] = $horizon; }
        return self::schedule($in);
    }

    /* Depreciation, opening and closing value of one asset in one financial year (start year), from its schedule rows. */
    public static function forFy(array $rows, $fy_start){
        foreach($rows as $r){
            if($r['fy_start'] === (int)$fy_start){ return $r; }
        }
        return null;
    }
}
