<?php
/* Credit note PDF (TCPDF HTML): Indian grouping, GSTIN/PAN, place of supply, HSN-wise tax summary, amount in words. */
$money = function($v){ return inr_format($v, 2, false); };

$lines = [];
foreach($credit_note_details as $i => $row){
    $qty = $row['Qty'];
    $taxable = round((!empty($qty) ? $row['PricePerUnit'] * $qty : $row['PricePerUnit']), 2, PHP_ROUND_HALF_DOWN);
    $heads = pdf_parse_tax_string($row['taxes']);
    $lines[$i] = ['hsn' => $row['HSN'], 'taxable' => $taxable, 'heads' => $heads];
}
$summary_html = pdf_hsn_tax_summary($lines, $totals);

$firm_type = (!empty($credit_note_data['FirmType']) && $credit_note_data['FirmType'] != 'NA') ? $credit_note_data['FirmType'] : '';
$client_firm_type = (!empty($credit_note_data['client_FirmType']) && $credit_note_data['client_FirmType'] != 'NA') ? $credit_note_data['client_FirmType'] : '';
$company_label = trim($credit_note_data['CompanyName'].' '.$firm_type);
$credits_remaining = ($credit_note_data['PaymentStatus'] == 'Unpaid') ? $credit_note_data['PayableAmount'] : 0;
?>
<html>
    <head></head>
    <body>
        <?php if(!empty($credit_note_data['CompLogoPath'])){ ?>
        <img src="<?php echo file_url($credit_note_data['CompLogoPath']); ?>" alt="<?php echo esc($credit_note_data['CompanyName']) ?> Logo" class="img-responsive" width="150">
        <?php } ?>
        <br>
        <table border="0" cellpadding="1" cellspacing="0" style="width: 100%;">
            <tr>
                <th align="left"><b><?php echo esc($company_label); ?></b></th>
                <th align="right"><b>CREDIT NOTE</b></th>
            </tr>
            <tr>
                <td>
                    <?php echo esc($credit_note_data['CompanyAddress']); ?><br>
                    <?php if(!empty($credit_note_data['CompanyServiceTaxIdentificationNumber'])){ ?><b>GSTIN:</b> <?php echo esc($credit_note_data['CompanyServiceTaxIdentificationNumber']); ?><br><?php } ?>
                    <?php if(!empty($credit_note_data['CompanyTaxIdentificationNumber'])){ ?><b>PAN:</b> <?php echo esc($credit_note_data['CompanyTaxIdentificationNumber']); ?><br><?php } ?>
                    <b>Contact No:</b> <?php echo esc($credit_note_data['CompanyContactNumber']); ?>
                </td>
                <td style="text-align: right;">
                    <b>Credit Note No:</b> <?php echo esc($credit_note_data['CreditNoteNo']); ?><br>
                    <b>Credit Note Date:</b> <?php echo date('d-m-Y', strtotime($credit_note_data['CreditNoteDate'])); ?><br>
                    <b>Original Invoice No:</b> <?php echo esc($credit_note_data['InvoiceNo']); ?><br>
                    <?php if(!empty($credit_note_data['ClientInvoiceDate'])){ ?><b>Original Invoice Date:</b> <?php echo date('d-m-Y', strtotime($credit_note_data['ClientInvoiceDate'])); ?><br><?php } ?>
                    <?php if(!empty($place_of_supply)){ ?><b>Place of Supply:</b> <?php echo esc($place_of_supply); ?><?php } ?>
                </td>
            </tr>
        </table>
        <br>
        <hr>
        <p>&nbsp;</p>
        <table border="0" cellpadding="1" cellspacing="0" style="width:100%;">
            <tr>
                <th><b>Customer:</b></th>
                <th style="text-align: right;"><?php if(!empty($credit_note_data['Reason'])){ ?><b>Reason:</b> <?php echo esc($credit_note_data['Reason']); ?><?php } ?></th>
            </tr>
            <tr>
                <td><b><?php echo esc(trim(str_replace('~d','',$credit_note_data['ClientName']).' '.$client_firm_type)); ?></b>,<br><?php echo esc($credit_note_data['ClientBillingAddress']); ?><br><?php echo esc($credit_note_data['ClientContactNo']); ?></td>
                <td style="text-align: right;">
                    <?php if(!empty($credit_note_data['ClientServiceTaxIdentificationNumber'])){ ?><b>Customer GSTIN:</b> <?php echo esc($credit_note_data['ClientServiceTaxIdentificationNumber']); ?><br><?php } ?>
                    <?php if(!empty($credit_note_data['ClientPAN'])){ ?><b>Customer PAN:</b> <?php echo esc($credit_note_data['ClientPAN']); ?><?php } ?>
                </td>
            </tr>
        </table>
        <br>

        <table border="1" cellpadding="2" cellspacing="0" style="width:100%; text-align:center;">
            <tr>
                <th width="5%"><b>#</b></th>
                <th width="25%"><b>Particulars</b></th>
                <th width="10%"><b>HSN/SAC</b></th>
                <th width="9%"><b>Qty</b></th>
                <th width="13%"><b>Rate (&#8377;)</b></th>
                <th width="15%"><b>Taxable Value (&#8377;)</b></th>
                <th width="9%"><b>GST %</b></th>
                <th width="14%"><b>Total (&#8377;)</b></th>
            </tr>
            <?php foreach($credit_note_details as $i => $row){
                $heads = $lines[$i]['heads'];
                $line_tax = 0;
                foreach($heads as $pct){ if($pct > 0){ $line_tax += round($lines[$i]['taxable'] * $pct / 100, 2, PHP_ROUND_HALF_DOWN); } }
            ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td align="left"><?php echo esc($row['Particular']); ?></td>
                <td><?php echo esc($row['HSN']); ?></td>
                <td><?php echo (!empty($row['Qty'])) ? esc($row['Qty']) : 'NA'; ?></td>
                <td align="right"><?php echo $money($row['PricePerUnit']); ?></td>
                <td align="right"><?php echo $money($lines[$i]['taxable']); ?></td>
                <td><?php echo esc(rtrim(rtrim(number_format(array_sum($heads), 2, '.', ''), '0'), '.')); ?>%</td>
                <td align="right"><?php echo $money($lines[$i]['taxable'] + $line_tax); ?></td>
            </tr>
            <?php } ?>
        </table>
        <p>&nbsp;</p>
        <?php echo $summary_html; ?>
        <p>&nbsp;</p>
        <table border="0" cellpadding="3" cellspacing="0" style="width:100%;">
            <tr>
                <td width="46%" valign="top">
                    <b>Amount in words:</b><br>
                    <?php echo esc(inr_amount_in_words($credit_note_data['PayableAmount'])); ?>
                    <br><br>
                    For <b><?php echo esc($company_label); ?></b><br>
                    <?php if(!empty($credit_note_data['SignatureImgPath'])){ ?>
                    <img src="<?php echo file_url($credit_note_data['SignatureImgPath']); ?>" alt="" width="140">
                    <?php } else { echo "<br><br><br>"; } ?>
                    <br>Authorised Signatory
                </td>
                <td width="54%" valign="top">
                    <table border="1" cellpadding="3" cellspacing="0" style="width:100%;">
                        <tr><td>Total Taxable Value</td><td align="right">&#8377; <?php echo $money($totals['taxable']); ?></td></tr>
                        <?php foreach($totals['heads'] as $head => $amt){ ?>
                        <tr><td><?php echo esc($head); ?></td><td align="right">&#8377; <?php echo $money($amt); ?></td></tr>
                        <?php } ?>
                        <tr><td><b>Credit Note Total</b></td><td align="right"><b>&#8377; <?php echo $money($credit_note_data['PayableAmount']); ?></b></td></tr>
                        <tr><td>Credits Remaining</td><td align="right">&#8377; <?php echo $money($credits_remaining); ?></td></tr>
                    </table>
                </td>
            </tr>
        </table>
        <br>
        <hr>
        <p style="text-align:center;">This is a computer generated credit note and does not require a signature.</p>
    </body>
</html>
