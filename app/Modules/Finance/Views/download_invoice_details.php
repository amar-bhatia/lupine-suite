<?php
/* Tax invoice PDF (TCPDF HTML). Amounts use Indian digit grouping; GST is summarised HSN-wise as the GST return expects. */
$money = function($v){ return inr_format($v, 2, false); };

/* ---- Per-line taxable value and tax heads ---- */
$heads_order = ['CGST', 'SGST', 'UTGST', 'IGST', 'CESS'];
$pct_by_detail = [];
foreach($invoice_details_tax_data as $tax_row){
    $head = strtoupper(trim((string)$tax_row['Tax']));
    if(!isset($pct_by_detail[$tax_row['InvoiceDetailID']][$head])){ $pct_by_detail[$tax_row['InvoiceDetailID']][$head] = 0; }
    $pct_by_detail[$tax_row['InvoiceDetailID']][$head] += (float)$tax_row['TaxPercentage'];
}

$pre_tax_total_amount = 0;
$post_tax_total_amount = 0;
$total_tax_amount = 0;
$head_totals = [];
$hsn_summary = [];
$line_taxable = [];

foreach($invoice_details_data as $i => $line){
    $qty = (!empty($line['Quantity'])) ? $line['Quantity'] : 1;
    $taxable = $line['PricePerUnit'] * $qty;
    $taxable = round($taxable - ($taxable * $line['Discount'] / 100), 2, PHP_ROUND_HALF_DOWN);
    $line_taxable[$i] = $taxable;

    $pre_tax_total_amount += $taxable;
    $post_tax_total_amount += $line['TotalAmount'];

    $line_pcts = $pct_by_detail[$line['InvoiceDetailID']] ?? [];
    $line_rate = array_sum($line_pcts);

    $key = $line['HSN'].'|'.$line_rate;
    if(!isset($hsn_summary[$key])){ $hsn_summary[$key] = ['HSN' => $line['HSN'], 'rate' => $line_rate, 'taxable' => 0, 'heads' => []]; }
    $hsn_summary[$key]['taxable'] += $taxable;

    foreach($line_pcts as $head => $pct){
        if($pct <= 0){ continue; }   /* a 0% head (e.g. blank cess) adds nothing to print */
        $amt = round($taxable * $pct / 100, 2, PHP_ROUND_HALF_DOWN);
        if(!isset($hsn_summary[$key]['heads'][$head])){ $hsn_summary[$key]['heads'][$head] = ['pct' => $pct, 'amt' => 0]; }
        $hsn_summary[$key]['heads'][$head]['amt'] += $amt;
        $head_totals[$head] = ($head_totals[$head] ?? 0) + $amt;
        $total_tax_amount += $amt;
    }
}

$present_heads = array_values(array_unique(array_merge(array_intersect($heads_order, array_keys($head_totals)), array_diff(array_keys($head_totals), $heads_order))));

$invoice_additional_charges = 0;
foreach($invoice_additional_charges_data as $charge){ $invoice_additional_charges += $charge['Additionalcharge']; }

$grand_total = round($post_tax_total_amount + $invoice_additional_charges, 2);

$firm_type = ($invoice_data['FirmType'] != 'NA') ? $invoice_data['FirmType'] : '';
$client_firm_type = ($invoice_data['client_FirmType'] != 'NA') ? $invoice_data['client_FirmType'] : '';
$company_label = trim($invoice_data['CompanyName'].' '.$firm_type);
$is_bill_of_supply = (($invoice_data['DocumentType'] ?? '') === 'Bill of Supply');   /* composition-scheme GSTIN: no tax collected */
?>
<html>
    <head></head>
    <body>
        <?php if(!empty($comp_details['CompLogoPath'])){ ?>
            <img src="<?php echo file_url($comp_details['CompLogoPath']); ?>" alt="<?php echo esc($invoice_data['CompanyName']) ?> Logo" class="img-responsive" width="150" style="float: left;">
        <?php } ?>
        <br>
        <table border="0" cellpadding="1" cellspacing="0" style="width: 100%;">
            <tr>
                <th align="left"><b><?php echo esc($company_label); ?></b></th>
                <th align="right"><b><?php echo $is_bill_of_supply ? 'BILL OF SUPPLY' : 'TAX INVOICE'; ?></b></th>
            </tr>
            <tr>
                <td><?php echo esc($invoice_data['CompanyAddress']); ?></td>
                <td align="right">
                    <?php if(!empty($invoice_data['PurchaseOrderNo'])){ ?>
                    <b>PO No:</b> <?php echo esc($invoice_data['PurchaseOrderNo']); ?> <br>
                    <?php } ?>
                    <b>Invoice No:</b> <?php echo esc($invoice_data['InvoiceNo']); ?><br>
                    <b>Invoice Date:</b> <?php echo date('d-m-Y', strtotime($invoice_data['ClientInvoiceDate'])); ?><br>
                    <b>Due Date:</b> <?php echo date('d-m-Y', strtotime($invoice_data['ClientInvoiceDueDate'])); ?>
                </td>
            </tr>
            <tr>
                <td>
                    <?php if(!empty($invoice_data['CompanyServiceTaxIdentificationNumber'])){ ?><b>GSTIN:</b> <?php echo esc($invoice_data['CompanyServiceTaxIdentificationNumber']); ?><br><?php } ?>
                    <?php if(!empty($invoice_data['CompanyTaxIdentificationNumber'])){ ?><b>PAN:</b> <?php echo esc($invoice_data['CompanyTaxIdentificationNumber']); ?><br><?php } ?>
                    <b>Contact No:</b> <?php echo esc($invoice_data['CompanyContactNumber']); ?>
                </td>
                <td align="right">
                    <?php if(!empty($place_of_supply)){ ?><b>Place of Supply:</b> <?php echo esc($place_of_supply); ?><br><?php } ?>
                    <b>Reverse Charge:</b> No
                </td>
            </tr>
        </table>
        <p>&nbsp;</p>
        <table border="0" cellpadding="1" cellspacing="0" style="width:100%;">
            <tr>
                <th><?php if(!empty($invoice_data['ClientName'])){ ?><b>Bill To:</b><?php } ?></th>
                <?php if(!empty($invoice_data['ClientShippingAddress'])){ ?><th><b>Ship To:</b></th><?php } ?>
                <th align="right"><b>Contact No:</b> <?php echo esc($invoice_data['ClientContactNo']); ?></th>
            </tr>
            <tr>
                <td rowspan="3"><?php if(!empty($invoice_data['ClientName'])){ ?><b><?php echo esc(trim(str_replace('~d','',$invoice_data['ClientName']).' '.$client_firm_type)); ?></b>,<br><?php echo esc($invoice_data['ClientBillingAddress']); ?> <?php } ?> </td>
                <?php if(!empty($invoice_data['ClientShippingAddress'])){ ?><td rowspan="3"><b><?php echo esc(trim(str_replace('~d','',$invoice_data['ClientName']).' '.$client_firm_type)); ?></b>,<br><?php echo esc($invoice_data['ClientShippingAddress']); ?></td><?php } ?>
                <td align="right"><?php if(!empty($invoice_data['ClientServiceTaxIdentificationNumber'])){ ?><b>Customer GSTIN:</b> <?php echo esc($invoice_data['ClientServiceTaxIdentificationNumber']); ?><?php } ?></td>
            </tr>
            <tr>
                <td align="right"><?php if(!empty($invoice_data['TaxIdentificationNumber'])){ ?><b>Customer PAN:</b> <?php echo esc($invoice_data['TaxIdentificationNumber']); ?><?php } ?></td>
            </tr>
        </table>
        <p>&nbsp;</p>
        <table border="1" cellpadding="2" cellspacing="0" style="width:100%; text-align:center;">
            <tr>
                <th width="5%"><b>#</b></th>
                <th width="25%"><b>Particulars</b></th>
                <th width="10%"><b>HSN/SAC</b></th>
                <th width="11%"><b>Qty</b></th>
                <th width="13%"><b>Rate (&#8377;)</b></th>
                <th width="9%"><b>Disc.</b></th>
                <th width="15%"><b>Taxable Value (&#8377;)</b></th>
                <?php if(!$is_bill_of_supply){ ?><th width="12%"><b>GST %</b></th><?php } ?>
            </tr>
            <?php foreach($invoice_details_data as $i => $line){
                $line_rate = array_sum($pct_by_detail[$line['InvoiceDetailID']] ?? []);
            ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td align="left"><?php echo esc($line['Particular']); ?></td>
                <td><?php echo esc($line['HSN']); ?></td>
                <td><?php echo (!empty($line['Quantity'])) ? esc($line['Quantity'].' '.$line['UOM']) : 'NA'; ?></td>
                <td align="right"><?php echo $money($line['PricePerUnit']); ?></td>
                <td><?php echo (!empty($line['Discount'])) ? esc($line['Discount']).'%' : '-'; ?></td>
                <td align="right"><?php echo $money($line_taxable[$i]); ?></td>
                <?php if(!$is_bill_of_supply){ ?><td><?php echo esc(rtrim(rtrim(number_format($line_rate, 2, '.', ''), '0'), '.')); ?>%</td><?php } ?>
            </tr>
            <?php } ?>
        </table>

        <p>&nbsp;</p>
        <?php if(!empty($present_heads)){ ?>
        <b>HSN / SAC wise tax summary</b>
        <table border="1" cellpadding="2" cellspacing="0" style="width:100%; text-align:center; font-size: 8px;">
            <tr>
                <th rowspan="2"><b>HSN/SAC</b></th>
                <th rowspan="2"><b>Taxable Value</b></th>
                <?php foreach($present_heads as $head){ ?><th colspan="2"><b><?php echo esc($head); ?></b></th><?php } ?>
                <th rowspan="2"><b>Total Tax</b></th>
            </tr>
            <tr>
                <?php foreach($present_heads as $head){ ?><th><b>Rate</b></th><th><b>Amount</b></th><?php } ?>
            </tr>
            <?php foreach($hsn_summary as $row){
                $row_tax = 0;
            ?>
            <tr>
                <td><?php echo esc($row['HSN']); ?></td>
                <td align="right"><?php echo $money($row['taxable']); ?></td>
                <?php foreach($present_heads as $head){
                    $h = $row['heads'][$head] ?? null;
                    if($h){ $row_tax += $h['amt']; }
                ?>
                <td><?php echo $h ? esc(rtrim(rtrim(number_format($h['pct'], 2, '.', ''), '0'), '.')).'%' : '-'; ?></td>
                <td align="right"><?php echo $h ? $money($h['amt']) : '-'; ?></td>
                <?php } ?>
                <td align="right"><?php echo $money($row_tax); ?></td>
            </tr>
            <?php } ?>
            <tr>
                <td align="right"><b>Total</b></td>
                <td align="right"><b><?php echo $money($pre_tax_total_amount); ?></b></td>
                <?php foreach($present_heads as $head){ ?><td></td><td align="right"><b><?php echo $money($head_totals[$head]); ?></b></td><?php } ?>
                <td align="right"><b><?php echo $money($total_tax_amount); ?></b></td>
            </tr>
        </table>
        <?php } ?>

        <?php if(!empty($invoice_data['CustomerNotes'])){ ?>
            <p><b>Notes:</b> <?php echo esc($invoice_data['CustomerNotes']); ?></p>
        <?php }else{ echo "<br>"; } ?>
        <br>

        <table border="0" cellpadding="3" cellspacing="0" style="width:100%;">
            <tr>
                <td width="46%" valign="top">
                    <b>Amount in words:</b><br>
                    <?php echo esc(inr_amount_in_words($grand_total)); ?>
                    <br><br>
                    For <b><?php echo esc($company_label); ?></b><br>
                    <?php if(!empty($invoice_data['SignatureImgPath'])){ ?>
                    <img src="<?php echo file_url($invoice_data['SignatureImgPath']); ?>" alt="" width="140">
                    <?php } else { echo "<br><br><br>"; } ?>
                    <br>Authorised Signatory
                </td>
                <td width="54%" valign="top">
                    <table border="1" cellpadding="3" cellspacing="0" style="width:100%;">
                        <tr><td>Total Taxable Value</td><td align="right">&#8377; <?php echo $money($pre_tax_total_amount); ?></td></tr>
                        <?php foreach($present_heads as $head){ ?>
                        <tr><td><?php echo esc($head); ?></td><td align="right">&#8377; <?php echo $money($head_totals[$head]); ?></td></tr>
                        <?php } ?>
                        <?php foreach($invoice_additional_charges_data as $charge){ ?>
                        <tr><td><?php echo esc($charge['AdditionalChargeType']); ?></td><td align="right">&#8377; <?php echo $money($charge['Additionalcharge']); ?></td></tr>
                        <?php } ?>
                        <tr><td><b>Invoice Total</b></td><td align="right"><b>&#8377; <?php echo $money($grand_total); ?></b></td></tr>
                    </table>
                </td>
            </tr>
        </table>
        <p>&nbsp;</p>
        <table border="1" cellpadding="5" cellspacing="0">
            <tr>
                <th colspan="<?php echo(!empty($company_banking_details['QRCode']))?'3':'2'; ?>" style="text-align: center;">
                    <b>Payment Options</b>
                </th>
            </tr>
            <?php if(!empty($company_banking_details)){ ?>
            <tr>
                <th colspan="2" style="text-align:center;"><b>Account Details</b></th>
                <?php if(!empty($company_banking_details['QRCode'])){ ?>
                    <th style="text-align: center;"><b>UPI QR Code</b></th>
                <?php } ?>
            </tr>
            <tr>
                <td>Bank Name</td>
                <td><?php echo esc($company_banking_details['BankName']); ?></td>
                <?php if(!empty($company_banking_details['QRCode'])){ ?>
                <td rowspan="4" align="center"><img src="<?php echo file_url($company_banking_details['QRCode']); ?>" alt="" width="100">
                </td>
            <?php } ?>
            </tr>
            <tr>
               <td>A/c Holder Name</td>
               <td><?php echo esc($company_banking_details['AccountHolderName']); ?></td>
            </tr>
            <tr>
                <td>A/c No</td>
                <td><?php echo esc($company_banking_details['AccountNo']); ?></td>
            </tr>
            <tr>
                <td>IFSC</td>
                <td><?php echo esc($company_banking_details['BankIFSC']); ?></td>
            </tr>
            <?php } ?>
            <tr>
                <td colspan="3" style="text-align:center;"><?php if($is_bill_of_supply){ ?>Composition taxable person, not eligible to collect tax on supplies.<br><?php } ?>This is a computer generated <?php echo $is_bill_of_supply ? 'bill of supply' : 'invoice'; ?> and does not require a signature.</td>
            </tr>
        </table>
    </body>
</html>
