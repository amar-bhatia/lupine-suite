<?php

namespace App\Libraries;

/* Rule-based tax-planning suggestions for an Indian business, driven by what the company has recorded in this app.
   Pure logic, no database access: Finance\Tax_saver_controller feeds it the figures.

   This is tax AVOIDANCE only: every suggestion is a choice the law itself offers (a scheme, a threshold, a timing rule, a
   deduction). Nothing here suggests hiding income or inflating cost; the "red lines" block says so explicitly.

   KEEP THE NUMBERS BELOW CURRENT. They are statutory thresholds and rates; change them here (one place) when a Budget or
   GST Council meeting moves them. The Income-tax Act, 2025 (in force from 1 April 2026) renumbered the sections, so
   suggestions name the scheme instead of quoting section numbers. */
class Tax_advisor {

    const RULES_REVIEWED = 'June 2026';

    /* ---- GST ---- */
    const GST_REG_GOODS            = 4000000;     /* ₹40 lakh   (₹10 lakh in special-category states) */
    const GST_REG_SERVICES         = 2000000;     /* ₹20 lakh   (₹10 lakh in special-category states) */
    const GST_COMPOSITION          = 15000000;    /* ₹1.5 crore (₹75 lakh in special-category states) */
    const GST_COMPOSITION_SERVICES = 5000000;     /* ₹50 lakh: services-only composition */
    const GST_COMPOSITION_RATE     = 1.0;         /* % for traders / manufacturers */
    const GST_COMPOSITION_SERVICE_RATE = 6.0;     /* % for services-only composition */
    const GST_QRMP                 = 50000000;    /* ₹5 crore: quarterly return, monthly payment */
    const GST_ANNUAL_RETURN_OPTIONAL = 20000000;  /* ₹2 crore: GSTR-9 optional up to this */

    /* ---- Income tax ---- */
    const PRESUMPTIVE_BUSINESS         = 20000000;   /* ₹2 crore */
    const PRESUMPTIVE_BUSINESS_DIGITAL = 30000000;   /* ₹3 crore when cash receipts are 5% or less */
    const PRESUMPTIVE_PROFESSION       = 5000000;    /* ₹50 lakh */
    const PRESUMPTIVE_PROFESSION_DIGITAL = 7500000;  /* ₹75 lakh when cash receipts are 5% or less */
    const PRESUMPTIVE_RATE_DIGITAL     = 6.0;        /* % of turnover received through banking channels */
    const PRESUMPTIVE_RATE_OTHER       = 8.0;        /* % of turnover received otherwise */
    const PRESUMPTIVE_RATE_PROFESSION  = 50.0;       /* % of receipts */
    const TAX_AUDIT_BUSINESS           = 10000000;   /* ₹1 crore */
    const TAX_AUDIT_BUSINESS_DIGITAL   = 100000000;  /* ₹10 crore when cash receipts AND payments are 5% or less */
    const BUYER_TDS_TURNOVER           = 100000000;  /* ₹10 crore: buyer must deduct TDS on large purchases from one seller */
    const CASH_LIMIT_PCT               = 5.0;

    private $firm_map = [1 => 'company', 3 => 'company', 4 => 'company', 2 => 'llp', 5 => 'partnership', 6 => 'proprietor'];

    public function advise(array $m){
        $m = $this->derive($m);

        return [
            'm'           => $m,
            'outlook'     => $this->profitOutlook($m),
            'meters'      => $this->meters($m),
            'suggestions' => $this->suggestions($m),
            'redlines'    => $this->redLines(),
        ];
    }

    private function derive(array $m){
        $m['entity'] = $this->firm_map[(int)($m['firm_type_id'] ?? 0)] ?? 'unknown';
        $m['entity_label'] = ['company' => 'Company', 'llp' => 'LLP', 'partnership' => 'Partnership firm', 'proprietor' => 'Proprietorship', 'unknown' => 'Not set'][$m['entity']];

        $m['projected'] = ($m['in_progress'] && $m['days_elapsed'] >= 30)
            ? $m['turnover'] * 365 / $m['days_elapsed']
            : $m['turnover'];
        $m['projected_is_estimate'] = ($m['in_progress'] && $m['days_elapsed'] >= 30);
        $m['too_early'] = ($m['in_progress'] && $m['days_elapsed'] < 30);

        $m['has_data'] = ($m['turnover'] > 0 || $m['expenses'] > 0 || $m['purchases'] > 0);
        $gross_goods_services = max($m['turnover'], 0.01);
        $m['goods_share'] = min(1, max(0, $m['goods'] / $gross_goods_services));
        $m['services_only'] = ($m['turnover'] > 0 && $m['goods'] <= 0);
        $m['b2c_share'] = ($m['turnover'] > 0) ? min(1, $m['b2c'] / $m['turnover']) : 0;

        $m['cash_known'] = ($m['receipts_total'] > 0);
        $m['cash_pct'] = $m['cash_known'] ? ($m['receipts_cash'] / $m['receipts_total'] * 100) : 0;
        $m['cash_low'] = ($m['cash_known'] && $m['cash_pct'] <= self::CASH_LIMIT_PCT);

        $m['itc'] = $m['expense_gst'] + $m['purchase_gst'];
        $m['net_gst'] = $m['output_gst'] - $m['itc'];
        $m['est_profit'] = $m['turnover'] - $m['expenses'] - $m['purchases'];

        return $m;
    }

    /* Income tax (incl. 4% cess) on $profit. Individuals/firms of unknown type use the new-regime slabs; partnership and LLP pay a flat 30%;
       a company pays the concessional rate. Surcharge is applied without marginal relief, so treat the result as an estimate. */
    private function incomeTax($profit, $entity){
        if($profit <= 0){ return 0.0; }
        if($entity === 'company'){ return round($profit * 0.2517, 2); }
        if($entity === 'partnership' || $entity === 'llp'){
            $tax = $profit * 0.30;
            if($profit > 10000000){ $tax *= 1.12; }
            return round($tax * 1.04, 2);
        }
        /* new regime slabs: upper bound => rate */
        $slabs = [[400000, 0], [800000, 5], [1200000, 10], [1600000, 15], [2000000, 20], [2400000, 25], [PHP_INT_MAX, 30]];
        $tax = 0; $prev = 0;
        foreach($slabs as $sl){
            if($profit > $prev){ $tax += (min($profit, $sl[0]) - $prev) * $sl[1] / 100; }
            $prev = $sl[0];
        }
        if($profit <= 1200000){ $tax = 0; }                                   /* rebate: no tax up to 12 lakh */
        elseif($tax > $profit - 1200000){ $tax = $profit - 1200000; }         /* marginal relief just above 12 lakh */
        if($profit > 20000000){ $tax *= 1.25; }
        elseif($profit > 10000000){ $tax *= 1.15; }
        elseif($profit > 5000000){ $tax *= 1.10; }
        return round($tax * 1.04, 2);
    }

    /* "Profit you keep": an assumption-based comparison of the year as recorded against the same year if the quantifiable
       suggestions below are followed. Returns null when there is nothing to compare. */
    private function profitOutlook(array $m){
        if($m['too_early'] || !$m['has_data'] || $m['turnover'] <= 0){ return null; }

        $entity = $m['entity'];
        $p = $m['projected'];
        $scale = $m['projected_is_estimate'] ? $p / $m['turnover'] : 1;
        $profit = $m['est_profit'] * $scale;                       /* sales less recorded expenses and stock bought, for the full year */
        $dep = max((float)($m['it_depreciation'] ?? 0), 0);
        $base_taxable = max($profit - $dep, 0);
        $base_tax = $this->incomeTax($base_taxable, $entity);

        $levers = [];
        $opt_taxable = $base_taxable;
        $gst_saving = 0.0;

        $proprietorish = in_array($entity, ['proprietor', 'partnership'], true);
        $pres_limit = $m['cash_low'] ? self::PRESUMPTIVE_BUSINESS_DIGITAL : self::PRESUMPTIVE_BUSINESS;
        if($proprietorish && !$m['services_only'] && $p <= $pres_limit){
            $digital = $m['cash_known'] ? (1 - $m['receipts_cash'] / $m['receipts_total']) : 0;
            $rate = $m['cash_known'] ? ($digital * self::PRESUMPTIVE_RATE_DIGITAL + (1 - $digital) * self::PRESUMPTIVE_RATE_OTHER) : self::PRESUMPTIVE_RATE_OTHER;
            $deemed = $p * $rate / 100;
            $new_tax = $this->incomeTax($deemed, $entity);
            if($deemed < $base_taxable && $base_tax - $new_tax > 0){
                $levers[] = ['name' => 'Presumptive taxation', 'detail' => 'Profit declared at '.number_format($rate, 1).'% of turnover ('.inr_format($deemed, 0).') instead of '.inr_format($base_taxable, 0), 'saving' => $base_tax - $new_tax];
                $opt_taxable = $deemed;
            }
        }
        $opt_tax = $this->incomeTax($opt_taxable, $entity);

        $composition_ok = (
            ($m['services_only'] && $p <= self::GST_COMPOSITION_SERVICES) ||
            (!$m['services_only'] && $m['goods_share'] >= 0.9 && $p <= self::GST_COMPOSITION)
        );
        if($composition_ok){
            $rate = $m['services_only'] ? self::GST_COMPOSITION_SERVICE_RATE : self::GST_COMPOSITION_RATE;
            $current = max($m['net_gst'], 0) * $scale;
            $diff = $current - $p * $rate / 100;
            if($diff > 0){
                $gst_saving = $diff;
                $levers[] = ['name' => 'GST composition scheme', 'detail' => 'Flat '.$rate.'% of turnover ('.inr_format($p * $rate / 100, 0).') instead of about '.inr_format($current, 0).' net GST', 'saving' => $diff];
            }
        }

        $tax_saving = $base_tax - $opt_tax;
        return [
            'profit'        => $profit,
            'depreciation'  => $dep,
            'base_taxable'  => $base_taxable,
            'base_tax'      => $base_tax,
            'base_keep'     => $profit - $base_tax,
            'opt_taxable'   => $opt_taxable,
            'opt_tax'       => $opt_tax,
            'opt_keep'      => $profit - $opt_tax + $gst_saving,
            'tax_saving'    => $tax_saving,
            'gst_saving'    => $gst_saving,
            'levers'        => $levers,
            'estimated'     => $m['projected_is_estimate'],
        ];
    }

    private function status($used){
        if($used >= 100){ return 'crossed'; }
        if($used >= 80){ return 'near'; }
        return 'within';
    }

    /* "Where you stand" table: the thresholds that change which rules apply to this business. */
    private function meters(array $m){
        $p = $m['projected'];
        $rows = [];
        $add = function($name, $limit, $note) use (&$rows, $p){
            $used = ($limit > 0) ? $p / $limit * 100 : 0;
            $rows[] = ['name' => $name, 'limit' => $limit, 'used' => $used, 'status' => $this->status($used), 'note' => $note];
        };

        $reg = $m['services_only'] ? self::GST_REG_SERVICES : self::GST_REG_GOODS;
        $add('GST registration', $reg, $m['services_only'] ? 'Services-only limit (₹10 lakh in special-category states)' : 'Goods limit (₹10 lakh in special-category states)');
        $add('GST composition scheme', $m['services_only'] ? self::GST_COMPOSITION_SERVICES : self::GST_COMPOSITION, 'Simplified, low-rate GST with no input credit');
        $add('Quarterly GST returns (QRMP)', self::GST_QRMP, 'File quarterly, pay monthly');

        if(in_array($m['entity'], ['proprietor', 'partnership', 'unknown'], true)){
            $add('Presumptive income tax (no books audit)', $m['cash_low'] ? self::PRESUMPTIVE_BUSINESS_DIGITAL : self::PRESUMPTIVE_BUSINESS, $m['cash_low'] ? 'Higher limit applies: cash receipts are within 5%' : 'Rises to ₹3 crore if cash receipts stay within 5%');
        }
        if($m['entity'] !== 'company' && $m['entity'] !== 'llp'){
            $add('Tax audit', $m['cash_low'] ? self::TAX_AUDIT_BUSINESS_DIGITAL : self::TAX_AUDIT_BUSINESS, $m['cash_low'] ? 'Higher limit holds only if cash payments are also within 5%' : 'Rises to ₹10 crore if cash receipts and payments stay within 5%');
        }
        $add('Buyer-side TDS on purchases', self::BUYER_TDS_TURNOVER, 'Applies to you as a buyer once last year\'s turnover passed this');

        return $rows;
    }

    private function nextAdvanceTaxDue(array $m){
        if(!$m['in_progress']){ return null; }
        $y = (int)substr($m['fy_start'], 0, 4);
        $dates = [[$y.'-06-15', 15], [$y.'-09-15', 45], [$y.'-12-15', 75], [($y + 1).'-03-15', 100]];
        foreach($dates as $d){
            if($d[0] >= $m['today']){ return ['date' => $d[0], 'cumulative' => $d[1]]; }
        }
        return null;
    }

    private function suggestions(array $m){
        $s = [];
        $add = function($priority, $category, $title, $why, array $actions, $saving = null, $watch = null) use (&$s){
            $s[] = ['priority' => $priority, 'category' => $category, 'title' => $title, 'why' => $why, 'actions' => $actions, 'saving' => $saving, 'watch' => $watch];
        };

        $p = $m['projected'];
        $entity = $m['entity'];
        $proprietorish = in_array($entity, ['proprietor', 'partnership'], true);   /* presumptive scheme is for resident individuals, HUF and firms other than LLP */

        if($m['too_early'] || !$m['has_data']){
            $add('info', 'Getting started',
                'Not enough data yet',
                'Suggestions are driven by your own invoices, expenses and receipts. There is too little recorded for this year so far, so only the standing checklist below applies.',
                ['Record every sale, purchase and expense as it happens: the advice sharpens with each entry.', 'Mark how each customer paid (cash, bank, card) on the receipt: several limits below depend on your cash share.']);
        }

        /* ---------------- GST ---------------- */

        $reg_limit = $m['services_only'] ? self::GST_REG_SERVICES : self::GST_REG_GOODS;
        if($m['turnover'] > 0 && $p < $reg_limit){
            $add('info', 'GST', 'Turnover is below the GST registration limit',
                'Your projected turnover of '.inr_format($p, 0).' is under '.inr_format($reg_limit, 0).'.',
                ['If you registered voluntarily and none of your customers need input credit, you may be able to surrender the registration and stop filing GST returns.',
                 'Registration stays compulsory for inter-state supply of goods, e-commerce selling and a few other cases, so check before cancelling.',
                 'If most of your customers are businesses that claim input credit, staying registered usually wins them over: keep it.'],
                null, 'Cancelling and re-registering later is possible but adds paperwork; decide on customer mix, not only the tax.');
        }

        $composition_ok = $m['turnover'] > 0 && (
            ($m['services_only'] && $p <= self::GST_COMPOSITION_SERVICES) ||
            (!$m['services_only'] && $m['goods_share'] >= 0.9 && $p <= self::GST_COMPOSITION)
        );
        if($composition_ok){
            $rate = $m['services_only'] ? self::GST_COMPOSITION_SERVICE_RATE : self::GST_COMPOSITION_RATE;
            $comp_tax = $p * $rate / 100;
            $current = max($m['net_gst'], 0);
            if($m['projected_is_estimate'] && $m['turnover'] > 0){ $current = max($m['net_gst'], 0) * $p / $m['turnover']; }
            $diff = $current - $comp_tax;
            $priority = ($m['b2c_share'] >= 0.6 && $diff > 0) ? 'high' : 'medium';
            $add($priority, 'GST', 'Check the GST composition scheme',
                'Projected turnover '.inr_format($p, 0).' is within the composition limit. Under it you pay a flat '.$rate.'% of turnover instead of output GST minus input credit.'
                .' At your recorded figures that is about '.inr_format($comp_tax, 0).' a year against about '.inr_format($current, 0).' of net GST now.'
                .($m['b2c_share'] > 0 ? ' About '.round($m['b2c_share'] * 100).'% of your sales are retail (POS), which suits the scheme.' : ''),
                ['Worth it mainly when most buyers are consumers and your purchases carry little GST.',
                 'You issue a Bill of Supply instead of a tax invoice, and cannot charge GST to customers.',
                 'Opt in by filing the intimation before the financial year starts (or within the window the GST portal allows).'],
                ($diff > 0) ? 'Possible saving ≈ '.inr_format($diff, 0).' a year (indicative)' : null,
                'You lose input tax credit, cannot sell inter-state or through e-commerce operators, and B2B customers cannot claim credit on your bills. If the saving above is zero or negative, stay on regular GST.');
        }

        if($m['turnover'] > 0 && $p <= self::GST_QRMP){
            $add('info', 'GST', 'File GST quarterly (QRMP scheme)',
                'Projected turnover is within ₹5 crore, so you may file GSTR-1 and GSTR-3B quarterly instead of monthly.',
                ['Choose the quarterly option on the GST portal; you still pay the tax every month (fixed-sum or self-assessment method).',
                 'Saves compliance cost and effort; a good fit when you have few B2B invoices.'],
                null, 'Customers who need your invoice in their GSTR-2B earlier should still get monthly uploads through the invoice furnishing facility.');
        }

        if($m['turnover'] > 0 && $p <= self::GST_ANNUAL_RETURN_OPTIONAL){
            $add('info', 'GST', 'Annual GST return may be optional',
                'For turnover up to ₹2 crore the annual return (GSTR-9) is optional.',
                ['Confirm the current-year notification before skipping it; if you skip, make sure your monthly/quarterly returns are fully reconciled.'], null, null);
        }

        if($m['itc'] > 0 || $m['expenses'] > 0){
            $add('high', 'GST', 'Claim every rupee of input tax credit you are entitled to',
                'Your recorded purchases and expenses carry about '.inr_format($m['itc'], 0).' of GST that can be set off against your output GST.',
                ['Match your purchase bills with GSTR-2B every month; claim only what appears there.',
                 'Always take the supplier\'s GSTIN on the bill and make sure it is in your name and GSTIN.',
                 'Last date to claim credit for a year: 30 November after that year ends, or the date you file the annual return, whichever is earlier. Do not let eligible credit lapse.',
                 'If a supplier has not been paid within 180 days, the credit must be reversed (re-claim it once you pay): track unpaid bills.'],
                null,
                'Credit is blocked for motor cars (with exceptions), food and beverages, club memberships, personal use and certain construction. Do not claim blocked credit.');
        }

        if($m['expenses'] > 0 && $m['expense_gst'] / max($m['expenses'], 1) < 0.05 && $m['expenses'] >= 0.05 * max($m['turnover'], 1)){
            $add('medium', 'GST', 'Most of your expenses carry no GST credit',
                'Only '.inr_format($m['expense_gst'], 0).' of GST appears on '.inr_format($m['expenses'], 0).' of recorded expenses.',
                ['Where there is a choice, buy from GST-registered suppliers and ask for a proper tax invoice.',
                 'For services from unregistered suppliers that fall under reverse charge, pay the GST yourself and claim it back: that is legal credit you may be missing.'],
                null, null);
        }

        if($m['itc'] > $m['output_gst'] && $m['output_gst'] > 0){
            $add('medium', 'GST', 'Input credit exceeds output GST',
                'Recorded credit ('.inr_format($m['itc'], 0).') is higher than GST charged on sales ('.inr_format($m['output_gst'], 0).').',
                ['The excess carries forward to later months automatically.',
                 'If it builds up because your inputs are taxed at a higher rate than your sales (inverted duty), or because you export, you may be able to claim a cash refund.'],
                null, 'Refund claims are scrutinised: keep invoices, e-way records and returns tidy.');
        }

        $add('info', 'GST', 'Issue credit notes on time',
            'A credit note for a discount or return lowers your output GST only if it is issued within the time limit: by 30 November after the financial year, or the annual return date, whichever is earlier.',
            ['Review returns and price adjustments before that date and raise credit notes in this app.'], null, null);

        /* ---------------- Income tax ---------------- */

        $pres_limit = $m['cash_low'] ? self::PRESUMPTIVE_BUSINESS_DIGITAL : self::PRESUMPTIVE_BUSINESS;
        if($proprietorish && $m['turnover'] > 0 && $p <= $pres_limit){
            $digital = $m['cash_known'] ? (1 - $m['receipts_cash'] / $m['receipts_total']) : 0;
            $rate = $m['cash_known'] ? ($digital * self::PRESUMPTIVE_RATE_DIGITAL + (1 - $digital) * self::PRESUMPTIVE_RATE_OTHER) : self::PRESUMPTIVE_RATE_OTHER;
            $presumptive_profit = $p * $rate / 100;
            $est = $m['projected_is_estimate'] && $m['turnover'] > 0 ? $m['est_profit'] * $p / $m['turnover'] : $m['est_profit'];
            $gain = $est - $presumptive_profit;
            /* A services-only business may be a notified profession (50% scheme, not this one), so never rank it "high" on the 6-8% maths. */
            $pres_priority = (!$m['services_only'] && $gain > 0 && $est > 0 && $gain > 0.15 * $presumptive_profit) ? 'high' : 'medium';
            $add($pres_priority, 'Income tax',
                'Presumptive taxation for small businesses',
                'Your projected turnover of '.inr_format($p, 0).' is within the '.inr_format($pres_limit, 0).' limit. You may declare profit at a flat '.number_format($rate, 1).'% of turnover ('.inr_format($presumptive_profit, 0).') without maintaining full books or getting an audit.'
                .' Your recorded figures suggest an actual profit of about '.inr_format($est, 0).'.',
                ['Compare the two: if your real profit margin is above '.number_format($rate, 1).'%, the scheme reduces your taxable income.',
                 'Receiving payments by bank/UPI/card instead of cash lowers the deemed rate to 6% on that part.',
                 'Only individuals, HUFs and partnership firms (not LLPs) can use it, and not for agency, commission or brokerage business.',
                 'Advance tax is a single payment by 15 March.'],
                ($gain > 0)
                    ? ($m['services_only'] ? 'If you are NOT a notified profession: ' : '').'taxable profit lower by about '.inr_format($gain, 0).' (indicative; tax saved is that amount × your tax rate)'
                    : 'At your recorded margin the scheme does not help: your actual profit is not above the deemed profit.',
                'Once you opt out, you cannot use the scheme for the next 5 years and, if your profit is below the deemed rate, a tax audit is required. Recorded expenses may also be incomplete, so treat the profit figure as a rough guide.');
        }

        if($proprietorish && $m['services_only'] && $m['turnover'] > 0){
            $prof_limit = $m['cash_low'] ? self::PRESUMPTIVE_PROFESSION_DIGITAL : self::PRESUMPTIVE_PROFESSION;
            if($p <= $prof_limit){
                $deemed = $p * self::PRESUMPTIVE_RATE_PROFESSION / 100;
                $add('info', 'Income tax', 'If you are a notified profession: 50% presumptive scheme',
                    'Doctors, lawyers, architects, chartered accountants, consultants, interior decorators and similar notified professions with receipts up to '.inr_format($prof_limit, 0).' may declare 50% of receipts ('.inr_format($deemed, 0).') as profit.',
                    ['Useful when your real costs are below half of receipts; no detailed books are needed.',
                     'The limit is ₹75 lakh when cash receipts are within 5% of the total.'],
                    null, 'Not for companies or LLPs, and the same 5-year lock-in and audit consequences as the business scheme apply if you opt out.');
            }
        }

        if($entity !== 'company' && $entity !== 'llp' && $m['turnover'] > 0){
            $audit_limit = $m['cash_low'] ? self::TAX_AUDIT_BUSINESS_DIGITAL : self::TAX_AUDIT_BUSINESS;
            $used = $p / $audit_limit * 100;
            if(!$m['cash_low'] && $p > self::TAX_AUDIT_BUSINESS && $p <= self::TAX_AUDIT_BUSINESS_DIGITAL){
                $add('high', 'Income tax', 'Keep cash within 5% to push the tax audit limit from ₹1 crore to ₹10 crore',
                    'Your projected turnover of '.inr_format($p, 0).' is above ₹1 crore, which normally triggers a tax audit'
                    .($m['cash_known'] ? ', and '.number_format($m['cash_pct'], 1).'% of your recorded receipts came in cash.' : '. No receipts are recorded yet, so your cash share is unknown.'),
                    ['If cash receipts AND cash payments are each 5% or less of the totals, the audit limit becomes ₹10 crore: moving customers to bank/UPI and paying suppliers by bank can avoid an audit and its fee.',
                     'Record the payment mode on every receipt so this can be tracked.'],
                    'Avoids a tax audit (audit fee and compliance effort)',
                    'Genuinely change how you receive and pay. Do not record cash sales as bank receipts: that is falsification, not planning.');
            }elseif($used >= 80 && $used < 100){
                $add('medium', 'Income tax', 'You are close to the tax audit limit',
                    'Projected turnover '.inr_format($p, 0).' is '.round($used).'% of the '.inr_format($audit_limit, 0).' limit.',
                    ['Plan the year knowing an audit becomes compulsory once you cross the limit.',
                     $m['cash_low'] ? 'Keep cash payments within 5% as well to retain the ₹10 crore limit.' : 'Moving receipts and payments to banking channels (cash within 5%) lifts the limit to ₹10 crore.',
                     'Never split or defer genuine sales just to stay under the limit; that is evasion.'],
                    null, null);
            }elseif($used >= 100){
                $add('info', 'Income tax', 'Tax audit applies at this turnover',
                    'Projected turnover is above the '.inr_format($audit_limit, 0).' audit limit.',
                    ['Appoint a chartered accountant early, and keep stock records, fixed-asset registers and TDS challans ready.',
                     'The audit report is due before the return, so start well ahead.'],
                    null, 'Missing a required audit attracts a penalty of 0.5% of turnover (capped at ₹1.5 lakh).');
            }
        }

        if($entity === 'company' || $entity === 'llp'){
            $add('info', 'Income tax', 'Statutory audit applies to your entity type',
                ($entity === 'company' ? 'Companies must have their accounts audited every year regardless of turnover.' : 'LLPs must be audited once turnover exceeds ₹40 lakh or contribution exceeds ₹25 lakh.'),
                ['Budget the audit fee and hold the books up to date through the year; it is cheaper than a rush at year end.'], null, null);
        }

        $y_end = new \DateTime($m['fy_end']);
        $cutoff = (clone $y_end)->modify('-179 days')->format('Y-m-d');
        $cutoff_pretty = date('j M Y', strtotime($cutoff));
        if($m['in_progress']){
            $before = ($m['today'] <= $cutoff);
            $add($before ? 'medium' : 'info', 'Income tax', 'Time capital purchases for depreciation',
                'You have recorded '.inr_format($m['asset_purchases'], 0).' of fixed-asset purchases this year.'
                .(($m['it_depreciation'] ?? 0) > 0 ? ' The assets entered under the Income Tax Act give about '.inr_format($m['it_depreciation'], 0).' of tax depreciation for the year (see the Depreciation Register).' : '')
                .' Depreciation is full-rate for assets put to use for 180 days or more in the year, and half for assets used less than that.',
                [$before
                    ? 'Buy and start using planned equipment by '.$cutoff_pretty.' for the full year\'s depreciation (computers and software are at the higher 40% block rate).'
                    : 'The '.$cutoff_pretty.' cut-off for full-year depreciation has passed: an asset bought and used before 31 March still earns half the rate, so defer only if you were going to buy in April anyway.',
                 'New plant and machinery used in manufacturing may also get additional first-year depreciation.',
                 'Pay for assets by bank: cash payments above ₹10,000 can be disallowed.',
                 'Take GST input credit on assets that are eligible.'],
                null, 'Buy what the business needs. Do not buy assets only to claim depreciation: the cash is gone, and you only save a fraction of its cost as tax.');
        }

        if($m['expenses'] > 0 || $m['purchases'] > 0){
            $add('medium', 'Income tax', 'Protect your expense deductions',
                'Some expenses are disallowed for a technical reason even though the money was really spent.',
                ['Cash: pay suppliers by bank, UPI or cheque. Cash payments above ₹10,000 a day to one person (₹35,000 for transport) can be disallowed.',
                 'TDS: where you are required to deduct tax (contractors, professionals, rent, commission), deduct and deposit it on time; otherwise 30% of that expense is disallowed. This applies to companies, firms, and proprietors who are subject to tax audit.',
                 'Small suppliers: pay micro and small enterprises within 45 days (or the agreed period, never more than 45); otherwise the expense is deductible only when actually paid. Ask suppliers for their Udyam number.',
                 'Keep a proper bill for every expense and avoid personal items in the business books.'],
                null, null);
        }

        if(($m['msme_spend'] ?? 0) > 0){
            $add('high', 'Compliance', 'Pay your micro and small suppliers within 45 days',
                inr_format($m['msme_spend'], 0).' of this year\'s purchases and expenses (from '.(int)$m['msme_vendors'].' vendor'.((int)$m['msme_vendors'] === 1 ? '' : 's').') are with vendors you marked as Micro or Small (Udyam).',
                ['Pay each bill within the agreed credit period, and never later than 45 days from acceptance of the goods or services.',
                 'If a bill is paid late, the cost is allowed as a deduction only in the year it is actually paid: paying before 31 March keeps it in this year.',
                 'The supplier can also charge compound interest at three times the bank rate on late payment.',
                 'Keep the written agreement (if credit longer than 15 days was agreed) and proof of the acceptance date.'],
                null, 'The rule covers only suppliers registered as Micro or Small enterprises: keep their Udyam details up to date on the vendor record.');
        }

        if($m['tds_credit'] > 0){
            $add('medium', 'Income tax', 'Make sure you get full credit for TDS deducted from you',
                'Customers deducted about '.inr_format($m['tds_credit'], 0).' of TDS from your invoices this year.',
                ['Check Form 26AS / AIS each quarter: credit appears only when the customer has deposited and reported it.',
                 'Chase customers whose deductions are missing; claim the credit in your return.',
                 'If TDS regularly exceeds your final tax, apply for a lower or nil deduction certificate so cash is not blocked.',
                 'Subtract this TDS from your advance tax payments.'],
                null, null);
        }

        $adv = $this->nextAdvanceTaxDue($m);
        if($adv && $m['turnover'] > 0 && $m['est_profit'] > 0){
            $presumptive_filer = $proprietorish && $p <= $pres_limit;
            $add('info', 'Income tax', 'Pay advance tax on time to avoid interest',
                'Estimated profit of '.inr_format($m['est_profit'], 0).' so far means advance tax is likely due if your final tax will exceed ₹10,000 after TDS.',
                [$presumptive_filer
                    ? 'If you use the presumptive scheme, the whole advance tax is due by 15 March.'
                    : 'Next instalment: '.date('j M Y', strtotime($adv['date'])).', bringing the total paid to at least '.$adv['cumulative'].'% of the year\'s tax. (Instalments: 15 Jun 15%, 15 Sep 45%, 15 Dec 75%, 15 Mar 100%.)',
                 'Interest is charged monthly on any shortfall, so a small top-up beats a penalty.'],
                null, null);
        }

        if($m['turnover'] > 0 && $m['est_profit'] < 0){
            $add('medium', 'Income tax', 'Carry forward your loss',
                'Recorded costs are higher than sales this year (indicative loss '.inr_format(abs($m['est_profit']), 0).').',
                ['File your return before the due date: a business loss can be carried forward for 8 years only if the return is filed on time.',
                 'Carried-forward losses reduce tax in later profitable years.'],
                null, 'Check that closing stock and all sales are recorded before concluding there is a loss.');
        }

        if($entity === 'partnership'){
            $add('medium', 'Structure', 'Use the partner salary and interest deductions in your deed',
                'A partnership firm can deduct reasonable remuneration to working partners and interest on partners\' capital, within limits, if the partnership deed authorises them.',
                ['Salary is limited to a share of book profit (broadly 90% of the first ₹6 lakh and 60% of the rest); interest is capped at 12% a year.',
                 'Make sure the deed names working partners and states the amount or method, and that it is registered or updated before the year starts.'],
                null, 'Excess over the limits is simply disallowed, so no benefit comes from paying more.');
        }

        if(in_array($entity, ['proprietor', 'partnership'], true) && max($m['est_profit'], 0) >= 2500000){
            $add('info', 'Structure', 'Compare your business structure at this profit level',
                'Your indicative profit is about '.inr_format($m['est_profit'], 0).'. Individuals pay slab rates reaching 30% (plus surcharge and cess), while a company can opt for a lower flat rate and an LLP pays a flat 30%.',
                ['Ask a chartered accountant to compare the total tax of staying as you are versus a company or LLP, including the tax on dividends or withdrawals and the extra compliance cost.',
                 'Conversion is usually worthwhile only when profit is well beyond what you need to draw each year.'],
                null, 'Do not convert for the tax rate alone: audit, ROC filing and compliance costs can outweigh the saving at moderate profits.');
        }

        if($entity === 'company'){
            $add('info', 'Structure', 'Confirm the lower company tax rate regime',
                'Domestic companies can opt for a concessional flat rate (about 25.17% including surcharge and cess) in exchange for giving up certain exemptions and incentives.',
                ['If you have not already opted in, compare it with the regular rate using your actual deductions; the option is irrevocable once taken.',
                 'If you are a DPIIT-recognised startup within its first 10 years and under ₹100 crore turnover, check the 3-year profit tax holiday.'],
                null, 'Verify the startup conditions and incorporation date limit with your advisor before relying on it.');
        }

        if($p > self::BUYER_TDS_TURNOVER){
            $add('medium', 'Compliance', 'You may have to deduct TDS on large purchases',
                'With turnover above ₹10 crore, buyers must deduct a small TDS (0.1%) on purchases from a single seller that exceed ₹50 lakh in the year.',
                ['Flag high-volume vendors in your vendor master and deduct on the excess over ₹50 lakh.',
                 'Missed deduction can lead to disallowance and interest.'],
                null, null);
        }

        $order = ['high' => 0, 'medium' => 1, 'info' => 2];
        usort($s, function($a, $b) use ($order){ return $order[$a['priority']] <=> $order[$b['priority']]; });

        return $s;
    }

    private function redLines(){
        return [
            'Splitting or delaying genuine invoices to stay under a threshold. Thresholds apply to actual turnover.',
            'Booking purchase bills from non-existent or non-operating suppliers, or claiming input credit without receiving the goods or services (fake credit). It leads to prosecution under GST law.',
            'Showing cash sales as bank receipts, or hiding cash sales, to meet a cash-share condition or lower income.',
            'Claiming personal or family spending as business expense, or inflating costs.',
            'Back-dating asset purchases or bills to claim depreciation in the wrong year.',
            'Not depositing TDS or GST you have already collected. That is treated far more seriously than late payment.',
        ];
    }
}
