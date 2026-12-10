<?php

namespace App\Libraries;

/* Section references for the fixed-asset screens: Income-tax Act, 2025 (in force from 1 April 2026) with the Income-tax Act, 1961 section in brackets.
   One place, so a renumbering or amendment is a one-line change.

   The 2025 Act sections were read from the Act's own text (ICAI's copy "Income-tax Act 2025 including tabular mapping of sections", Sept 2025):
     33   Deduction for depreciation: (1)(b) intangibles, (3)(a) block rate, (3)(b) partly personal use, (4) half rate under 180 days,
          (8)-(9) additional depreciation, (11) unabsorbed depreciation carried forward (subject to 112(3))
     39   Computation of actual cost: (1)(b) GST credit claimed, (2) payments above Rs 10,000 in a day not by specified banking / online mode
     41   Written down value: (1)(c) block of assets formula [(A-D)+B-C]-E
     74   Special provision for capital gains on depreciable assets: (2) excess over WDV + additions + transfer expenses
     112  Carry forward and set off of business loss: (3) business loss is set off before unabsorbed depreciation
     200 / 201  Concessional regimes (1961: 115BAA / 115BAB); 205(1)(a) = 33(8), the additional depreciation they exclude
   The 1961 side is from the 1961 Act itself. The Act's parallel-section column in the ICAI PDF is misaligned in text form, so it was not used.
   Anything not listed here is deliberately not cited. */
class Tax_refs {

    /* key => [2025 Act, 1961 Act, what it covers] */
    const REFS = [
        'block_rate'      => ['33(3)(a)',             '32(1)',        'depreciation at the block rate on written down value'],
        'intangible'      => ['33(1)(b)',             '32(1)(ii)',    'depreciation on intangible assets'],
        'half_rate'       => ['33(4)',                '32(1)',        'half the rate if used for less than 180 days'],
        'additional'      => ['33(8) and (9)',        '32(1)(iia)',   'additional depreciation on new plant and machinery'],
        'unabsorbed'      => ['33(11)',               '32(2)',        'unabsorbed depreciation carried forward'],
        'personal_use'    => ['33(3)(b)',             '38(2)',        'depreciation restricted for personal use'],
        'actual_cost'     => ['39(1)',                '43(1)',        'actual cost, less GST credit, subsidies and costs met by others'],
        'cash_payment'    => ['39(2)',                '43(1)',        'payments above Rs 10,000 in a day not by banking or online mode are left out of cost'],
        'wdv_block'       => ['41(1)(c)',             '43(6)',        'written down value of a block of assets'],
        'block_sale_gain' => ['74(2)',                '50',           'capital gain when sale proceeds exceed the block'],
        'business_loss'   => ['112',                  '72',           'carry forward of business loss, set off before unabsorbed depreciation (112(3))'],
        'regime_baa'      => ['200',                  '115BAA',       'concessional tax rate for domestic companies'],
        'regime_bab'      => ['201',                  '115BAB',       'concessional tax rate for new manufacturing companies'],
        'regime_excluded' => ['205(1)(a)',            '115BAA(2)',    'additional depreciation (33(8)) is not allowed under the concessional regimes'],
        'regime_forfeit'  => ['200(1)(b), (c) and (3)', '115BAA(2) and (3)', 'unabsorbed depreciation due to the excluded deductions is not set off and is treated as given full effect'],
    ];

    /* "section 33(3)(a) of the Income-tax Act, 2025 (section 32(1) of the 1961 Act)", plain text (the caller escapes it). */
    public static function cite($key, $long = true){
        if(!isset(self::REFS[$key])){ return ''; }
        list($new, $old) = self::REFS[$key];
        return $long ? 'section '.$new.' of the Income-tax Act, 2025 (section '.$old.' of the 1961 Act)'
                     : 's.'.$new.' (1961: s.'.$old.')';
    }

    /* Short form for a label or help text: "s.33(3)(a) (1961: s.32(1))". */
    public static function short($key){ return self::cite($key, false); }

    /* The regime key for a TaxRegime setting value. */
    public static function regimeKey($regime){ return ($regime === 'Normal') ? '' : (($regime === '115BAB') ? 'regime_bab' : 'regime_baa'); }
}
