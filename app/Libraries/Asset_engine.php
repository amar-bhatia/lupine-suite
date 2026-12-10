<?php

namespace App\Libraries;

/* The fixed-asset engine: everything that happens to an asset after it is bought, under both Acts.
   Pure logic (no database, no request): the controller feeds it asset rows and event rows and prints what it returns.
   Depreciation.php stays the home of the basic rate / first-year maths; this class adds the life-cycle on top of it.

   BOOK (Companies Act 2013, Schedule II; AS 6 / AS 10 / AS 26 / AS 28, Ind AS 16 / 36 / 38 follow the same mechanics)
   - One ledger per asset, one row per financial year (April - March): gross block, accumulated depreciation and impairment, net block.
   - The asset is run as a chain of "segments". A segment starts with a carrying amount, a residual amount and a remaining life; it is
     closed and a new one opened by every event that changes one of them (capex, revaluation, impairment, life revision, opening balance).
     Depreciation is therefore always: (carrying amount - residual) over the remaining life, prospectively (AS 6 para 21 and 22).
   - Day-count: a part-year is days / days-in-that-financial-year; the day of acquisition and the day of disposal are both counted.
   - An asset with no events gives exactly the figures Depreciation::schedule() gives (checked by the test script in the scratchpad).
   - Not depreciated: freehold land, capital work in progress (no put-to-use date yet), anything after disposal.
   - Low-value policy (company setting): assets costing no more than the limit are written off completely in the year put to use.

   INCOME TAX (Income-tax Rules, Appendix I; computed per BLOCK of assets, as the return does)
   - Block = asset class + rate. WDV of the block = opening + additions - sale proceeds; depreciation = rate x (WDV used the whole year)
     + half the rate x (additions used less than 180 days). Additional depreciation is claimed on eligible additions
     (20%, or 10% + 10% next year if used under 180 days) and is switched off under the concessional regimes.
   - Sale proceeds larger than the block (opening + additions) are a short-term capital gain (deemed, sec. 50) and the block becomes nil;
     when the last asset of a block goes and something is left over, that is a short-term capital loss and no depreciation is allowed.
   - The columns follow ITR Schedule DPM / DOA / DEP / DCG and Form 3CD clause 18.

   Section numbers moved with the Income-tax Act, 2025: the code names the rules, and the references shown to users (2025 section, with the 1961 one in brackets) live in Tax_refs.php. */
class Asset_engine {

    const EV_CAPEX      = 'Capex';
    const EV_REVAL      = 'Revaluation';
    const EV_IMPAIR     = 'Impairment';
    const EV_IMPAIR_REV = 'ImpairmentReversal';
    const EV_LIFE       = 'LifeRevision';
    const EV_OPENING    = 'OpeningBalance';
    const EV_DISPOSAL   = 'Disposal';

    const REGIME_NORMAL = 'Normal';
    const REGIME_BAA    = '115BAA';
    const REGIME_BAB    = '115BAB';

    const HORIZON_MAX   = 100;

    public static function eventTypes(){
        return [
            self::EV_CAPEX => 'Addition / capital expenditure',
            self::EV_REVAL => 'Revaluation',
            self::EV_IMPAIR => 'Impairment loss',
            self::EV_IMPAIR_REV => 'Reversal of impairment',
            self::EV_LIFE => 'Revision of useful life / residual value / method',
            self::EV_OPENING => 'Opening balance (asset brought forward)',
            self::EV_DISPOSAL => 'Disposal (sale, scrap, write-off, transfer, loss)',
        ];
    }

    /* Events that exist on both books: mirrored on the linked entry. */
    public static function sharedEventTypes(){ return [self::EV_CAPEX, self::EV_DISPOSAL]; }

    /* Events that only the Companies Act cares about (the tax block ignores them). */
    public static function bookOnlyEventTypes(){ return [self::EV_REVAL, self::EV_IMPAIR, self::EV_IMPAIR_REV, self::EV_LIFE]; }

    private static function daysInFy($start_year){ return Depreciation::daysInFy($start_year); }

    private static function r($x){ return round((float)$x, 2); }
    private static function fmt($x){ return number_format((float)$x, 2); }

    /* Events sorted by date, then by id, so two events on the same day apply in the order they were entered. */
    private static function sortEvents(array $events){
        usort($events, function($a, $b){
            $c = strcmp($a['EventDate'], $b['EventDate']);
            return ($c !== 0) ? $c : ((int)($a['EventID'] ?? 0) <=> (int)($b['EventID'] ?? 0));
        });
        return $events;
    }

    /* =============================================================================================================
       BOOK LEDGER (Companies Act)
       $asset:  TotalInvoiceAmt (cost), PutToUseDate (null = capital work in progress), IsDepreciable (0 = land), UsefulLife,
                ResidualPercentage, AssetDepreciationMethodID, ShiftType, ComponentCost (cost carved out into components)
       $events: rows of asset_events (EventType, EventDate, Amount, NewLife, NewResidualAmount, NewMethodID, Proceeds ...)
       $o:      to_fy (last financial year start year to produce, default the current one), low_value_limit
       Returns rows keyed by fy_start, in order; each row:
         fy_start, fy, status (Active|Disposed|CWIP), days,
         gross_open, additions, revaluation, disposals, gross_close,
         dep_open, dep_charge, dep_disposal, impairment (loss less reversal this year), dep_close  (accumulated depreciation and impairment),
         nbv_open, nbv_close, notes[], disposal (null | date,type,proceeds,expenses,nbv,profit_loss)
       Identity: gross_close - dep_close = nbv_close, for every row.
       ============================================================================================================= */
    public static function bookLedger(array $asset, array $events, array $o = []){
        $cost = self::r(((float)($asset['TotalInvoiceAmt'] ?? 0)) - ((float)($asset['ComponentCost'] ?? 0)));
        $date = $asset['PutToUseDate'] ?? '';
        $to_fy = isset($o['to_fy']) ? (int)$o['to_fy'] : Depreciation::fyStartYear(date('Y-m-d'));
        if($cost <= 0 || $date === '' || $date === null || strtotime($date) === false){ return []; }

        $events = self::sortEvents($events);
        $depreciable = !isset($asset['IsDepreciable']) || (int)$asset['IsDepreciable'] === 1;
        $life0 = (float)($asset['UsefulLife'] ?? 0);
        if($depreciable && $life0 <= 0){ $depreciable = false; }
        $residual_pct = ($asset['ResidualPercentage'] === null || ($asset['ResidualPercentage'] ?? '') === '') ? Depreciation::MAX_RESIDUAL_PCT : (float)$asset['ResidualPercentage'];
        $residual_pct = min(Depreciation::MAX_RESIDUAL_PCT, max(0, $residual_pct));
        $method = ((int)($asset['AssetDepreciationMethodID'] ?? 1) === Depreciation::METHOD_WDV && $residual_pct > 0) ? Depreciation::METHOD_WDV : Depreciation::METHOD_SLM;
        $shift = $asset['ShiftType'] ?? 'Single';
        $mult = ($shift === 'Triple') ? 2.0 : (($shift === 'Double') ? 1.5 : 1.0);
        $low_limit = (float)($o['low_value_limit'] ?? 0);
        $low_value = ($depreciable && $low_limit > 0 && $cost <= $low_limit);

        /* The opening-balance event (the latest one) replaces everything that happened before it. */
        $opening = null;
        foreach($events as $e){ if($e['EventType'] === self::EV_OPENING){ $opening = $e; } }

        $first_fy = Depreciation::fyStartYear($date);
        $state = [
            'gross' => $cost, 'acc' => 0.0, 'residual' => self::r($cost * $residual_pct / 100), 'life_left' => $life0, 'elapsed' => 0.0,
            'seg_nbv' => $cost, 'method' => $method, 'rate' => 0.0, 'disposed' => false, 'impair_total' => 0.0, 'impair_reversed' => 0.0,
            'fully_next' => false, 'mult' => $mult,
        ];
        if(!$depreciable){ $state['residual'] = $cost; }
        $started = false;       /* gross block has been counted as an addition */

        if($opening !== null){
            $of = Depreciation::fyStartYear($opening['EventDate']);
            $first_fy = $of;
            $w = self::r($opening['Amount']);
            $gross = $cost;
            foreach($events as $e){ if($e['EventType'] === self::EV_CAPEX && $e['EventDate'] < $opening['EventDate']){ $gross += self::r($e['Amount']); } }
            $state['gross'] = self::r($gross);
            $state['acc'] = max(0, self::r($gross - $w));
            if($depreciable){
                $left = ($opening['NewLife'] !== null && $opening['NewLife'] !== '' && (float)$opening['NewLife'] > 0) ? (float)$opening['NewLife'] : max(0, $life0 - ((strtotime($opening['EventDate']) - strtotime($date)) / 86400 / 365.25));
                $state['life_left'] = $left;
                $res = ($opening['NewResidualAmount'] !== null && $opening['NewResidualAmount'] !== '') ? self::r($opening['NewResidualAmount']) : self::r($gross * $residual_pct / 100);
                $state['residual'] = min($res, $w);
            }else{
                $state['residual'] = $w;
            }
            $state['seg_nbv'] = $w;
            $state['elapsed'] = 0.0;
            $started = true;       /* b/f: already in the opening gross block, not an addition of the year */
            $events = array_values(array_filter($events, function($e) use ($opening){
                return !($e['EventType'] === self::EV_OPENING) && $e['EventDate'] >= $opening['EventDate'];
            }));
            if(!empty($opening['NewMethodID'])){
                $state['method'] = ((int)$opening['NewMethodID'] === Depreciation::METHOD_WDV && $state['residual'] > 0) ? Depreciation::METHOD_WDV : Depreciation::METHOD_SLM;
            }
        }
        self::resetSegment($state, $depreciable, ($opening === null) ? $residual_pct / 100 : null);   /* the first segment uses the exact residual % (no rounding of the residual amount) */

        $rows = [];
        $disposal_info = null;
        for($fy = $first_fy; $fy <= $to_fy && count($rows) < self::HORIZON_MAX; $fy++){
            $fy_from = $fy.'-04-01';
            $fy_to = ($fy + 1).'-03-31';
            $dfy = self::daysInFy($fy);
            $row = ['fy_start' => $fy, 'fy' => Depreciation::fyLabel($fy), 'status' => 'Active', 'days' => 0,
                    'gross_open' => self::r($state['disposed'] ? 0 : $state['gross']), 'additions' => 0.0, 'revaluation' => 0.0, 'disposals' => 0.0, 'gross_close' => 0.0,
                    'dep_open' => self::r($state['disposed'] ? 0 : $state['acc']), 'dep_charge' => 0.0, 'dep_disposal' => 0.0, 'impairment' => 0.0, 'dep_close' => 0.0,
                    'nbv_open' => 0.0, 'nbv_close' => 0.0, 'notes' => [], 'disposal' => null];

            if($state['disposed']){
                $row['status'] = 'Disposed';
                $rows[] = $row;
                continue;
            }

            /* cursor = first day not yet charged in this year */
            $cursor = $fy_from;
            if(!$started && $date >= $fy_from && $date <= $fy_to){
                $cursor = $date;
                $row['additions'] = self::r($row['additions'] + $state['gross']);
                $row['gross_open'] = 0.0;
                $row['dep_open'] = 0.0;
                $started = true;
                $row['days'] = (int)((strtotime($fy_to) - strtotime($date)) / 86400) + 1;
                if($row['days'] < $dfy){ $row['notes'][] = 'Pro rata from '.date('d-m-Y', strtotime($date)).' ('.$row['days'].' days)'; }
                if($low_value){ $state['fully_next'] = true; $row['notes'][] = 'Low-value asset: written off in the year put to use'; }
            }else{
                $row['days'] = $dfy;
            }

            $year_events = array_values(array_filter($events, function($e) use ($fy_from, $fy_to){ return $e['EventDate'] >= $fy_from && $e['EventDate'] <= $fy_to; }));
            $disposed_now = false;

            foreach($year_events as $e){
                $ed = $e['EventDate'];
                $is_disposal = ($e['EventType'] === self::EV_DISPOSAL);
                /* charge from the cursor to the day before the event (to the event day itself for a disposal) */
                $until = $is_disposal ? $ed : date('Y-m-d', strtotime($ed.' -1 day'));
                if($until >= $cursor){
                    $n = (int)((strtotime($until) - strtotime($cursor)) / 86400) + 1;
                    $row['dep_charge'] = self::r($row['dep_charge'] + self::charge($state, $depreciable, $n / $dfy, $row['notes']));
                    $cursor = date('Y-m-d', strtotime($until.' +1 day'));
                }

                switch($e['EventType']){
                    case self::EV_CAPEX:
                        $a = self::r($e['Amount']);
                        if($a > 0){
                            $left = (!empty($e['NewLife']) && (float)$e['NewLife'] > 0) ? (float)$e['NewLife'] : max(0, $state['life_left'] - $state['elapsed']);
                            $nbv = self::nbv($state);
                            $state['gross'] = self::r($state['gross'] + $a);
                            $row['additions'] = self::r($row['additions'] + $a);
                            $state['life_left'] = $left; $state['elapsed'] = 0.0;
                            $state['seg_nbv'] = self::r($nbv + $a);
                            $state['residual'] = $depreciable ? self::r($state['residual'] + $a * $residual_pct / 100) : $state['seg_nbv'];
                            if($depreciable && $left <= 0){ $row['notes'][] = 'Addition on a fully depreciated asset: no life left, enter a revised life'; }
                            self::resetSegment($state, $depreciable);
                            $row['notes'][] = 'Addition '.date('d-m-Y', strtotime($ed));
                        }
                        break;

                    case self::EV_REVAL:
                        $v = self::r($e['Amount']);
                        $nbv = self::nbv($state);
                        $surplus = self::r($v - $nbv);
                        $state['gross'] = self::r($state['gross'] + $surplus);
                        $row['revaluation'] = self::r($row['revaluation'] + $surplus);
                        $left = (!empty($e['NewLife']) && (float)$e['NewLife'] > 0) ? (float)$e['NewLife'] : max(0, $state['life_left'] - $state['elapsed']);
                        $state['life_left'] = $left; $state['elapsed'] = 0.0;
                        $state['seg_nbv'] = $v;
                        $state['residual'] = $depreciable ? min($state['residual'], $v) : $v;
                        self::resetSegment($state, $depreciable);
                        $row['notes'][] = 'Revalued to '.self::fmt($v).' on '.date('d-m-Y', strtotime($ed));
                        break;

                    case self::EV_IMPAIR:
                        $a = min(self::r($e['Amount']), max(0, self::nbv($state)));
                        if($a < self::r($e['Amount'])){ $row['notes'][] = 'Impairment limited to the carrying amount ('.self::fmt($a).')'; }
                        if($a > 0){
                            $nbv = self::nbv($state);
                            $state['acc'] = self::r($state['acc'] + $a);
                            $state['impair_total'] = self::r($state['impair_total'] + $a);
                            $row['impairment'] = self::r($row['impairment'] + $a);
                            $left = max(0, $state['life_left'] - $state['elapsed']);
                            $state['life_left'] = $left; $state['elapsed'] = 0.0;
                            $state['seg_nbv'] = self::r($nbv - $a);
                            $state['residual'] = min($state['residual'], $state['seg_nbv']);
                            self::resetSegment($state, $depreciable);
                            $row['notes'][] = 'Impairment loss '.self::fmt($a).' on '.date('d-m-Y', strtotime($ed));
                        }
                        break;

                    case self::EV_IMPAIR_REV:
                        $open_imp = self::r($state['impair_total'] - $state['impair_reversed']);
                        $a = min(self::r($e['Amount']), max(0, $open_imp));
                        if($a < self::r($e['Amount'])){ $row['notes'][] = 'Reversal limited to the impairment still on the asset ('.self::fmt($a).')'; }
                        if($a > 0){
                            $nbv = self::nbv($state);
                            $state['acc'] = self::r($state['acc'] - $a);
                            $state['impair_reversed'] = self::r($state['impair_reversed'] + $a);
                            $row['impairment'] = self::r($row['impairment'] - $a);
                            $left = max(0, $state['life_left'] - $state['elapsed']);
                            $state['life_left'] = $left; $state['elapsed'] = 0.0;
                            $state['seg_nbv'] = self::r($nbv + $a);
                            self::resetSegment($state, $depreciable);
                            $row['notes'][] = 'Impairment reversed '.self::fmt($a).' on '.date('d-m-Y', strtotime($ed));
                        }
                        break;

                    case self::EV_LIFE:
                        $nbv = self::nbv($state);
                        $left = (!empty($e['NewLife']) && (float)$e['NewLife'] > 0) ? (float)$e['NewLife'] : max(0, $state['life_left'] - $state['elapsed']);
                        $state['life_left'] = $left; $state['elapsed'] = 0.0;
                        $state['seg_nbv'] = $nbv;
                        if($e['NewResidualAmount'] !== null && $e['NewResidualAmount'] !== ''){
                            $state['residual'] = $depreciable ? min(self::r($e['NewResidualAmount']), $nbv) : $nbv;
                        }
                        if(!empty($e['NewMethodID'])){
                            $state['method'] = ((int)$e['NewMethodID'] === Depreciation::METHOD_WDV && $state['residual'] > 0) ? Depreciation::METHOD_WDV : Depreciation::METHOD_SLM;
                        }
                        self::resetSegment($state, $depreciable);
                        $row['notes'][] = 'Life / residual / method revised on '.date('d-m-Y', strtotime($ed));
                        break;

                    case self::EV_DISPOSAL:
                        $nbv = self::nbv($state);
                        $proceeds = self::r($e['Amount']);
                        $expenses = self::r($e['ExpensesOnSale'] ?? 0);
                        $row['disposals'] = self::r($state['gross']);
                        $row['dep_disposal'] = self::r($state['acc']);
                        $row['disposal'] = ['date' => $ed, 'type' => $e['DisposalType'] ?? 'Sale', 'proceeds' => $proceeds, 'expenses' => $expenses,
                                            'nbv' => self::r($nbv), 'profit_loss' => self::r($proceeds - $expenses - $nbv), 'party' => $e['Party'] ?? ''];
                        $state['disposed'] = true;
                        $disposed_now = true;
                        $row['notes'][] = ($e['DisposalType'] ?? 'Sale').' on '.date('d-m-Y', strtotime($ed));
                        break;
                }
                if($disposed_now){ break; }
            }

            if($disposed_now){
                $row['gross_close'] = 0.0;
                $row['dep_close'] = 0.0;
                $row['status'] = 'Disposed';
            }else{
                if($cursor <= $fy_to){
                    $n = (int)((strtotime($fy_to) - strtotime($cursor)) / 86400) + 1;
                    $row['dep_charge'] = self::r($row['dep_charge'] + self::charge($state, $depreciable, $n / $dfy, $row['notes']));
                }
                $row['gross_close'] = self::r($state['gross']);
                $row['dep_close'] = self::r($state['acc']);
            }

            $row['nbv_open'] = self::r($row['gross_open'] - $row['dep_open']);
            $row['nbv_close'] = self::r($row['gross_close'] - $row['dep_close']);
            $row['notes'] = array_values(array_unique($row['notes']));
            $rows[] = $row;
        }

        return $rows;
    }

    /* Carrying amount now = gross - accumulated depreciation and impairment. */
    private static function nbv(array $s){ return self::r($s['gross'] - $s['acc']); }

    /* A new segment starts from the current carrying amount: fix the WDV rate for it. */
    private static function resetSegment(array &$s, $depreciable, $ratio = null){
        $s['rate'] = 0.0;
        if($depreciable && $s['method'] === Depreciation::METHOD_WDV && $s['life_left'] > 0 && $s['seg_nbv'] > 0 && $s['residual'] > 0 && $s['residual'] < $s['seg_nbv']){
            $s['rate'] = 1 - pow(($ratio !== null) ? $ratio : $s['residual'] / $s['seg_nbv'], 1 / $s['life_left']);
        }
    }

    /* Depreciation for a part of the year ($fraction of it) in the current segment. Updates the state, returns the charge. */
    private static function charge(array &$s, $depreciable, $fraction, array &$notes){
        if(!$depreciable || $s['disposed']){ return 0.0; }
        $nbv = self::nbv($s);
        $room = self::r($nbv - $s['residual']);
        if($room <= 0.004){ return 0.0; }

        if($s['fully_next']){
            $s['fully_next'] = false;
            $s['acc'] = self::r($s['acc'] + $nbv);
            $s['residual'] = 0.0;
            $s['life_left'] = 0.0;
            return self::r($nbv);
        }

        $left = $s['life_left'] - $s['elapsed'];
        if($left <= 1e-9){ return 0.0; }
        $take = min($fraction, $left);
        $last = ($s['elapsed'] + $take >= $s['life_left'] - 1e-9);
        $mult = $s['mult'];

        if($s['method'] === Depreciation::METHOD_WDV && $s['rate'] > 0){
            $dep = $nbv * $s['rate'] * $mult * $take;
        }else{
            $dep = (($s['seg_nbv'] - $s['residual']) / $s['life_left']) * $mult * $take;
        }
        $dep = self::r(min($dep, $room));
        if($last){ $dep = $room; }

        $s['elapsed'] += $take;
        $s['acc'] = self::r($s['acc'] + $dep);
        if($last){ $notes[] = 'Written down to residual value'; }
        return $dep;
    }

    /* The ledger row of one financial year, or null when the asset has no row for it (before it began). */
    public static function ledgerRow(array $rows, $fy_start){
        foreach($rows as $r){ if($r['fy_start'] === (int)$fy_start){ return $r; } }
        return null;
    }

    /* =============================================================================================================
       INCOME TAX BLOCKS
       $assets: rows of assets under the Income Tax Act: AssetID, AssetClassID, AssetClass, AssetType, DepreciationPercentage,
                TotalInvoiceAmt, CashPaidAmount, PutToUseDate, AdditionalDepreciation
       $events_by_asset: AssetID => events (only Capex, OpeningBalance and Disposal count here)
       $settings: TaxRegime
       $to_fy: last financial year (start year) to produce
       Returns ['blocks' => [fy_start => [ key => line ]], 'years' => [fy_start...]]. Use blockYear() for one year.
       A line: key, class, rate, assets (count at year end), opening, add_full, add_half, sale_full, sale_half, base_full, base_half,
               dep_full, dep_half, additional, depreciation, closing, deemed_gain, gain_loss (block ceased), proceeds, expenses, notes[]
       ============================================================================================================= */
    public static function taxBlocks(array $assets, array $events_by_asset, array $settings, $to_fy){
        $regime = $settings['TaxRegime'] ?? self::REGIME_NORMAL;
        $regime_from = (isset($settings['RegimeFromFY']) && $settings['RegimeFromFY'] !== '' && $settings['RegimeFromFY'] !== null) ? (int)$settings['RegimeFromFY'] : null;
        $regime_applies = function($fy) use ($regime, $regime_from){ return $regime !== self::REGIME_NORMAL && ($regime_from === null || $fy >= $regime_from); };

        /* one flat list of "facts" per asset: additions, sales, opening */
        $facts = [];     /* [asset_id][fy] => ['add' => [[amount,date,additional]], 'sale' => [[...]], 'open' => amount] */
        $meta = [];
        $first_fy = null;
        foreach($assets as $a){
            $id = (int)$a['AssetID'];
            $rate = (float)$a['DepreciationPercentage'];
            $key = (int)$a['AssetClassID'].'|'.number_format($rate, 2, '.', '');
            $meta[$id] = ['key' => $key, 'class' => $a['AssetClass'] ?? '', 'type' => $a['AssetType'] ?? '', 'rate' => $rate,
                          'additional' => !empty($a['AdditionalDepreciation']), 'use' => isset($a['BusinessUsePercent']) && $a['BusinessUsePercent'] !== '' ? min(100.0, max(0.0, (float)$a['BusinessUsePercent'])) : 100.0, 'acquired' => null, 'disposed_fy' => null, 'name' => $a['AssetName'] ?? ''];
            if(empty($a['PutToUseDate']) || strtotime($a['PutToUseDate']) === false){ continue; }

            $evs = self::sortEvents($events_by_asset[$id] ?? []);
            $opening = null;
            foreach($evs as $e){ if($e['EventType'] === self::EV_OPENING){ $opening = $e; } }

            $cost = Depreciation::incomeTaxCost((float)$a['TotalInvoiceAmt'], (float)($a['CashPaidAmount'] ?? 0));
            $acq_fy = Depreciation::fyStartYear($a['PutToUseDate']);
            if($opening !== null){
                $ofy = Depreciation::fyStartYear($opening['EventDate']);
                $facts[$id][$ofy]['open'] = self::r($opening['Amount']);
                $meta[$id]['acquired'] = $ofy;
                $first_fy = ($first_fy === null) ? $ofy : min($first_fy, $ofy);
            }else{
                $facts[$id][$acq_fy]['add'][] = ['amount' => $cost, 'date' => $a['PutToUseDate'], 'additional' => $meta[$id]['additional'], 'initial' => true];
                $meta[$id]['acquired'] = $acq_fy;
                $first_fy = ($first_fy === null) ? $acq_fy : min($first_fy, $acq_fy);
            }

            foreach($evs as $e){
                if($opening !== null && $e['EventDate'] < $opening['EventDate']){ continue; }
                $efy = Depreciation::fyStartYear($e['EventDate']);
                if($e['EventType'] === self::EV_CAPEX){
                    $amt = Depreciation::incomeTaxCost((float)$e['Amount'], (float)($e['CashPaid'] ?? 0));
                    $facts[$id][$efy]['add'][] = ['amount' => $amt, 'date' => $e['EventDate'], 'additional' => $meta[$id]['additional']];
                }elseif($e['EventType'] === self::EV_DISPOSAL){
                    $facts[$id][$efy]['sale'][] = ['amount' => self::r($e['Amount']), 'expenses' => self::r($e['ExpensesOnSale'] ?? 0), 'date' => $e['EventDate'], 'acq_fy' => $meta[$id]['acquired']];
                    $meta[$id]['disposed_fy'] = $efy;
                }
            }
        }
        if($first_fy === null){ return ['blocks' => [], 'years' => []]; }

        $blocks = [];       /* [fy][key] => line */
        $carry = [];        /* key => ['wdv' => closing WDV, 'pending' => additional depreciation due next year] */
        $pending_by_asset = [];   /* asset_id => additional depreciation still to claim next year */
        $awdv = [];               /* asset_id => the asset's share of its block's WDV (used only to split depreciation for personal use) */
        $years = [];

        for($fy = $first_fy; $fy <= (int)$to_fy; $fy++){
            $years[] = $fy;
            $addl_allowed = !$regime_applies($fy);   /* additional depreciation stops from the year the concessional regime starts */
            $per = [];   /* asset_id => this year's additions at full / half rate and additional depreciation */
            $fy_end = ($fy + 1).'-03-31';
            $lines = [];
            $touch = function($key) use (&$lines, $fy, &$carry, $meta){
                if(!isset($lines[$key])){
                    $m = null;
                    foreach($meta as $mm){ if($mm['key'] === $key){ $m = $mm; break; } }
                    $lines[$key] = ['key' => $key, 'class' => $m['class'], 'rate' => $m['rate'], 'fy_start' => $fy,
                        'opening' => self::r($carry[$key]['wdv'] ?? 0), 'add_full' => 0.0, 'add_half' => 0.0, 'sale_full' => 0.0, 'sale_half' => 0.0,
                        'expenses' => 0.0, 'additional_full' => 0.0, 'additional_half' => 0.0, 'additional_prior' => 0.0,
                        'assets' => 0, 'disposed' => 0, 'proceeds' => 0.0, 'notes' => [], 'asset_ids' => []];
                }
            };
            foreach($carry as $key => $c){ if($c['wdv'] > 0.004 || !empty($c['alive'])){ $touch($key); } }

            foreach($facts as $id => $by_fy){
                $key = $meta[$id]['key'];
                $f = $by_fy[$fy] ?? null;

                /* additional depreciation balance from last year */
                if(!empty($pending_by_asset[$id]) && $meta[$id]['disposed_fy'] !== null && $meta[$id]['disposed_fy'] < $fy){ $pending_by_asset[$id] = 0; }
                if(!empty($pending_by_asset[$id]) && $addl_allowed){
                    $touch($key);
                    $lines[$key]['additional_prior'] = self::r($lines[$key]['additional_prior'] + $pending_by_asset[$id]);
                    $per[$id]['ap'] = $pending_by_asset[$id];
                    $lines[$key]['notes'][] = 'Balance of additional depreciation from last year';
                    $pending_by_asset[$id] = 0;
                }

                if($f === null){ continue; }
                $touch($key);
                if(isset($f['open'])){ $lines[$key]['opening'] = self::r($lines[$key]['opening'] + $f['open']); $awdv[$id] = self::r(($awdv[$id] ?? 0) + $f['open']); }

                foreach(($f['add'] ?? []) as $ad){
                    $days = (int)((strtotime($fy_end) - strtotime($ad['date'])) / 86400) + 1;
                    $half = ($days < Depreciation::IT_HALF_RATE_DAYS);
                    if($half){ $lines[$key]['add_half'] = self::r($lines[$key]['add_half'] + $ad['amount']); }
                    else{ $lines[$key]['add_full'] = self::r($lines[$key]['add_full'] + $ad['amount']); }
                    $per[$id][$half ? 'half' : 'full'] = self::r(($per[$id][$half ? 'half' : 'full'] ?? 0) + $ad['amount']);

                    $sold_same_year = ($meta[$id]['disposed_fy'] === $fy);
                    if($ad['additional'] && $addl_allowed && !$sold_same_year){
                        $x = $ad['amount'] * Depreciation::IT_ADDITIONAL_PCT / 100;
                        if($half){
                            $lines[$key]['additional_half'] = self::r($lines[$key]['additional_half'] + $x / 2);
                            $per[$id]['ah'] = self::r(($per[$id]['ah'] ?? 0) + $x / 2);
                            $pending_by_asset[$id] = self::r(($pending_by_asset[$id] ?? 0) + $x / 2);
                        }else{
                            $lines[$key]['additional_full'] = self::r($lines[$key]['additional_full'] + $x);
                            $per[$id]['af'] = self::r(($per[$id]['af'] ?? 0) + $x);
                        }
                    }
                    if(!empty($ad['initial']) && $ad['additional'] && !$addl_allowed){ $lines[$key]['notes'][] = 'Additional depreciation is not allowed under the concessional regime ('.$regime.')'; }
                }

                foreach(($f['sale'] ?? []) as $sl){
                    $lines[$key]['proceeds'] = self::r(($lines[$key]['proceeds'] ?? 0) + $sl['amount']);
                    $lines[$key]['expenses'] = self::r($lines[$key]['expenses'] + $sl['expenses']);
                    $lines[$key]['disposed']++;
                    /* an asset bought and sold in the same year comes off the additions it went in with */
                    if($sl['acq_fy'] === $fy){
                        $acq_days = null;
                        foreach(($f['add'] ?? []) as $ad){ if(!empty($ad['initial'])){ $acq_days = (int)((strtotime($fy_end) - strtotime($ad['date'])) / 86400) + 1; } }
                        if($acq_days !== null && $acq_days < Depreciation::IT_HALF_RATE_DAYS){ $lines[$key]['sale_half'] = self::r($lines[$key]['sale_half'] + $sl['amount']); }
                        else{ $lines[$key]['sale_full'] = self::r($lines[$key]['sale_full'] + $sl['amount']); }
                    }else{
                        $lines[$key]['sale_full'] = self::r($lines[$key]['sale_full'] + $sl['amount']);
                    }
                }
            }

            /* assets alive at the end of the year, per block */
            foreach($meta as $id => $m){
                if($m['acquired'] === null || $m['acquired'] > $fy){ continue; }
                if($m['disposed_fy'] !== null && $m['disposed_fy'] <= $fy){ continue; }
                if(isset($lines[$m['key']])){ $lines[$m['key']]['assets']++; $lines[$m['key']]['asset_ids'][] = $id; }
                else{ $touch($m['key']); $lines[$m['key']]['assets']++; $lines[$m['key']]['asset_ids'][] = $id; }
            }

            foreach($lines as $key => &$L){
                $rate = $L['rate'] / 100;
                $L['proceeds'] = $L['proceeds'] ?? 0.0;
                /* 115BAA proviso: forfeited unabsorbed additional depreciation added back to this block's WDV (entered by the user, see the Tax Depreciation page) */
                $L['wdv_addback'] = self::r($settings['BlockAdjustments'][$fy][$key] ?? 0);
                if($L['wdv_addback'] > 0){ $L['opening'] = self::r($L['opening'] + $L['wdv_addback']); $L['notes'][] = 'WDV increased by '.self::fmt($L['wdv_addback']).' (forfeited unabsorbed additional depreciation, 115BAA)'; }
                $L['base_full'] = self::r($L['opening'] + $L['add_full'] - $L['sale_full']);
                $L['base_half'] = self::r($L['add_half'] - $L['sale_half']);
                $L['deemed_gain'] = 0.0;
                $L['gain_loss'] = 0.0;
                $L['ceased'] = false;

                if($L['base_half'] < 0){ $L['base_full'] = self::r($L['base_full'] + $L['base_half']); $L['base_half'] = 0.0; }
                if($L['base_full'] < 0){
                    $over = -$L['base_full'];
                    $take = min($over, $L['base_half']);
                    $L['base_half'] = self::r($L['base_half'] - $take);
                    $over = self::r($over - $take);
                    $L['base_full'] = 0.0;
                    if($over > 0){
                        $gain = self::r($over - $L['expenses']);
                        $L['deemed_gain'] = $gain;
                        $L['notes'][] = 'Sale proceeds exceed the block: short-term capital gain';
                    }
                }

                $block_ceases = ($L['assets'] === 0 && ($L['disposed'] > 0));
                $dep_full = $dep_half = $add_full_dep = $add_half_dep = $add_prior = 0.0;
                if($block_ceases){
                    /* last asset of the block gone: whatever is left is a short-term capital loss, and no depreciation */
                    $left = self::r($L['base_full'] + $L['base_half'] + $L['expenses']);
                    if($L['deemed_gain'] == 0 && $left != 0){
                        $L['gain_loss'] = -$left;
                        $L['notes'][] = ($left > 0) ? 'Block ceased: short-term capital loss' : 'Block ceased: short-term capital gain';
                    }
                    $L['ceased'] = true;
                    $L['base_full'] = $L['base_half'] = 0.0;
                }else{
                    $dep_full = self::r($L['base_full'] * $rate);
                    $dep_half = self::r($L['base_half'] * $rate / 2);
                    $add_full_dep = $L['additional_full'];
                    $add_half_dep = $L['additional_half'];
                    $add_prior = $L['additional_prior'];
                }
                $L['dep_full'] = $dep_full;
                $L['dep_half'] = $dep_half;
                $L['additional'] = self::r($add_full_dep + $add_half_dep + $add_prior);
                $total = self::r($dep_full + $dep_half + $L['additional']);
                $avail = self::r($L['base_full'] + $L['base_half']);
                if($total > $avail){ $L['additional'] = self::r(max(0, $avail - $dep_full - $dep_half)); $total = $avail; }
                $L['depreciation'] = $total;
                $L['closing'] = self::r($avail - $total);
                $L['rate_display'] = $L['rate'];
                $L['name'] = $L['class'].' @ '.rtrim(rtrim(number_format($L['rate'], 2, '.', ''), '0'), '.').'%';
                self::splitForPersonalUse($L, $key, $meta, $per, $awdv, $fy);
                $carry[$key] = ['wdv' => $L['closing'], 'alive' => ($L['assets'] > 0)];
            }
            unset($L);

            ksort($lines);
            $blocks[$fy] = $lines;
        }

        return ['blocks' => $blocks, 'years' => $years];
    }

    /* Income-tax rules: depreciation on an asset used partly for personal purposes is disallowed in proportion (the block itself still
       goes down by the full depreciation). The block's depreciation is shared out between the assets still held, in proportion to what each
       contributes to the block's base; each asset's share of the closing WDV is carried to next year. Sets personal_disallowed and allowable. */
    private static function splitForPersonalUse(array &$L, $key, array $meta, array $per, array &$awdv, $fy){
        $L['personal_disallowed'] = 0.0;
        $members = [];
        foreach($meta as $id => $m){
            if($m['key'] !== $key || $m['acquired'] === null || $m['acquired'] > $fy){ continue; }
            if($m['disposed_fy'] !== null && $m['disposed_fy'] <= $fy){ $awdv[$id] = 0.0; continue; }
            $wf = ($awdv[$id] ?? 0) + ($per[$id]['full'] ?? 0);
            $wh = ($per[$id]['half'] ?? 0);
            $members[$id] = ['wf' => $wf, 'wh' => $wh, 'ad' => ($per[$id]['af'] ?? 0) + ($per[$id]['ah'] ?? 0) + ($per[$id]['ap'] ?? 0)];
        }
        if(!empty($L['ceased']) || empty($members)){
            foreach($members as $id => $x){ $awdv[$id] = 0.0; }
            $L['allowable'] = $L['depreciation'];
            return;
        }
        $sf = array_sum(array_column($members, 'wf'));
        $sh = array_sum(array_column($members, 'wh'));
        $sa = array_sum(array_column($members, 'ad'));
        $dep = []; $net = [];
        foreach($members as $id => $x){
            $d = ($sf > 0 ? $L['dep_full'] * $x['wf'] / $sf : 0) + ($sh > 0 ? $L['dep_half'] * $x['wh'] / $sh : 0) + ($sa > 0 ? $L['additional'] * $x['ad'] / $sa : 0);
            $dep[$id] = $d;
            $net[$id] = max(0, $x['wf'] + $x['wh'] - $d);
        }
        $sn = array_sum($net);
        $dis = 0.0;
        foreach($members as $id => $x){
            $dis += $dep[$id] * (100 - $meta[$id]['use']) / 100;
            $awdv[$id] = ($sn > 0) ? $L['closing'] * $net[$id] / $sn : 0.0;
        }
        $L['personal_disallowed'] = self::r($dis);
        $L['allowable'] = self::r($L['depreciation'] - $L['personal_disallowed']);
        if($L['personal_disallowed'] > 0){ $L['notes'][] = 'Depreciation on personal use disallowed: '.self::fmt($L['personal_disallowed']); }
    }

    /* Totals of one year's blocks. */
    public static function blockTotals(array $lines){
        $t = ['opening' => 0, 'add_full' => 0, 'add_half' => 0, 'proceeds' => 0, 'depreciation' => 0, 'additional' => 0, 'closing' => 0, 'deemed_gain' => 0, 'gain_loss' => 0,
              'base_full' => 0, 'base_half' => 0, 'dep_full' => 0, 'dep_half' => 0, 'sale_full' => 0, 'sale_half' => 0, 'expenses' => 0, 'personal_disallowed' => 0, 'allowable' => 0, 'wdv_addback' => 0];
        foreach($lines as $l){ foreach($t as $k => $v){ $t[$k] = self::r($t[$k] + ($l[$k] ?? 0)); } }
        return $t;
    }

    /* Unabsorbed depreciation (sec 32(2) of the 1961 Act and its counterpart in the 2025 Act): depreciation the year's income could not absorb
       is carried forward without time limit and is added to the next year's depreciation.
       Order of set-off in a year: (1) the year's depreciation against income, (2) business losses of earlier years, (3) brought-forward unabsorbed depreciation.
       $inputs:    [fy_start => ['income' => income before depreciation (all heads except salary, may be negative), 'loss' => earlier business losses set off, 'opening' => b/f unabsorbed depreciation]]
                   'opening' is read for the first year entered only; later years chain from the previous closing.
       $allowable: [fy_start => allowable depreciation of the year (block depreciation less personal-use disallowance)]
       The chain stops at the first year with no income entered (closing = null), because carrying a figure over it would be a guess. */
    public static function absorption(array $inputs, array $allowable, $to_fy, $regime_from = null){
        if(empty($inputs)){ return []; }
        ksort($inputs);
        $first = (int)array_key_first($inputs);
        $rows = [];
        $u = null;
        $broken = false;
        for($fy = $first; $fy <= (int)$to_fy; $fy++){
            $d = self::r($allowable[$fy] ?? 0);
            $row = ['fy_start' => $fy, 'fy' => Depreciation::fyLabel($fy), 'entered' => isset($inputs[$fy]), 'depreciation' => $d, 'income' => null, 'loss' => 0.0,
                    'opening' => null, 'forfeited' => 0.0, 'absorbed_current' => 0.0, 'carried_current' => 0.0, 'absorbed_bf' => 0.0, 'closing' => null, 'note' => ''];
            if($broken || !isset($inputs[$fy])){
                $broken = true;
                $row['opening'] = $u;
                $row['note'] = 'Income not entered for this year: the carry-forward cannot be worked out from here.';
                $rows[$fy] = $row;
                continue;
            }
            $in = $inputs[$fy];
            if($u === null){ $u = self::r(max(0, (float)($in['opening'] ?? 0))); }
            /* Opting into the concessional regime (115BAA / 115BAB) forfeits the part of the unabsorbed depreciation that comes from additional depreciation.
               The amount comes from the earlier returns (it is typed on the row of the first year of the regime). */
            $opening_shown = $u;
            if($regime_from !== null && $fy === (int)$regime_from){
                $forfeit = self::r(min($u, max(0, (float)($in['additional'] ?? 0))));
                if($forfeit > 0){ $u = self::r($u - $forfeit); $row['forfeited'] = $forfeit; $row['note'] = 'Unabsorbed additional depreciation forfeited on opting into the concessional regime.'; }
            }
            $income = self::r($in['income'] ?? 0);
            $loss = self::r(max(0, (float)($in['loss'] ?? 0)));

            $absorbed_current = self::r(min($d, max(0, $income)));
            $carried_current = self::r($d - $absorbed_current);
            $after_current = max(0, $income - $d);
            $after_loss = self::r(max(0, $after_current - $loss));
            $absorbed_bf = self::r(min($u, $after_loss));

            $row['income'] = $income; $row['loss'] = $loss; $row['opening'] = $opening_shown;
            $row['absorbed_current'] = $absorbed_current; $row['carried_current'] = $carried_current; $row['absorbed_bf'] = $absorbed_bf;
            $u = self::r($u - $absorbed_bf + $carried_current);
            $row['closing'] = $u;
            $rows[$fy] = $row;
        }
        return $rows;
    }

    /* Deferred tax on the timing difference of depreciation (AS 22 / Ind AS 12): book carrying amount less tax WDV, at the tax rate.
       Positive = liability. Land and other non-depreciable assets are left out by the caller. */
    public static function deferredTax($book_nbv, $tax_wdv, $rate_pct){
        $diff = self::r($book_nbv - $tax_wdv);
        return ['difference' => $diff, 'amount' => self::r($diff * $rate_pct / 100), 'type' => ($diff >= 0) ? 'Liability' : 'Asset'];
    }
}

