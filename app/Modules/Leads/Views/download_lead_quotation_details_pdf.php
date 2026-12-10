<?php
/* Quotation PDF (TCPDF HTML): Indian grouping, HSN-wise GST summary, amount in words. */
$money = function($v){ return inr_format($v, 2, false); };

$lines = [];
foreach($lead_quotation_details as $i => $row){
    $qty = (!empty($row['Quantity'])) ? $row['Quantity'] : 1;
    $lines[$i] = ['hsn' => $row['HSN'], 'taxable' => round($row['PricePerUnit'] * $qty, 2, PHP_ROUND_HALF_DOWN), 'heads' => pdf_parse_tax_string($row['taxes'])];
}
$summary_html = pdf_hsn_tax_summary($lines, $totals);

$additional_total = 0;
foreach($lead_quotation_additional_charges as $charge){ $additional_total += $charge['AdditionalCharge']; }
$company_label = trim($company_details['CompName'].' '.(($company_details['FirmType'] ?? 'NA') != 'NA' ? $company_details['FirmType'] : ''));
?>
<html>
	<head></head>
	<body>
	    <?php if(!empty($company_details['CompLogoPath'])){ ?>
            <img src="<?php echo file_url($company_details['CompLogoPath']); ?>" alt="<?php echo esc($company_details['CompName']) ?> Logo" class="img-responsive" width="150" style="float: left;">
        <?php } ?>
        <br>
		<table border="0" cellpadding="1" cellspacing="0" style="width: 100%;">
			<tr>
				<th align="left"><b><?php echo esc($company_label); ?></b></th>
				<th align="right"><b>QUOTATION</b></th>
			</tr>
			<tr>
				<td>
					<?php echo esc($lead_quotation_data['CompBillingAddress']); ?><br>
					<?php echo esc($company_details['ContactNo']); ?>
				</td>
				<td style="text-align: right;">
					<b>Quotation No:</b> <?php echo esc($lead_quotation_data['QuotationNo']); ?><br>
					<b>Quotation Date:</b> <?php echo date('d-m-Y', strtotime($lead_quotation_data['AddedDate'])); ?>
				</td>
			</tr>
		</table>
		<br>
		<hr>
		<p>&nbsp;</p>
        <table border="0" cellpadding="1" cellspacing="0" style="width:100%;">
            <tr>
                <th><b>To,</b></th>
                <th style="text-align:right;"><b>Contact No:</b> <?php echo esc($lead_data['ContactNo']); ?></th>
            </tr>
            <tr>
                <td><b><?php echo esc($lead_quotation_data['ContactName']); ?></b>,<br><?php echo esc($lead_quotation_data['BusinessName']); ?>,<br><?php echo esc($lead_data['Address']); ?></td>
                <td></td>
            </tr>
        </table>
        <br>
        <p>&nbsp;</p>
		<table border="1" cellpadding="2" cellspacing="0" style="width:100%; text-align:center;">
			<tr>
				<th width="5%"><b>#</b></th>
				<th width="27%"><b>Particulars</b></th>
				<th width="11%"><b>HSN/SAC</b></th>
				<th width="11%"><b>Qty</b></th>
				<th width="14%"><b>Rate (&#8377;)</b></th>
				<th width="16%"><b>Taxable Value (&#8377;)</b></th>
				<th width="16%"><b>Total (&#8377;)</b></th>
			</tr>
			<?php foreach($lead_quotation_details as $i => $row){ ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td align="left"><?php echo esc($row['Particular']); ?></td>
                <td><?php echo esc($row['HSN']); ?></td>
                <td><?php echo esc(trim($row['Quantity'].' '.$row['UOM'])); ?></td>
                <td align="right"><?php echo $money($row['PricePerUnit']); ?></td>
                <td align="right"><?php echo $money($lines[$i]['taxable']); ?></td>
                <td align="right"><?php echo $money($row['TotalAmount']); ?></td>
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
					<?php echo esc(inr_amount_in_words($lead_quotation_data['TotalPayableAmount'])); ?>
					<br><br>
					For <b><?php echo esc($company_label); ?></b><br><br><br>Authorised Signatory
				</td>
				<td width="54%" valign="top">
					<table border="1" cellpadding="3" cellspacing="0" style="width:100%;">
						<tr><td>Total Taxable Value</td><td align="right">&#8377; <?php echo $money($totals['taxable']); ?></td></tr>
						<?php foreach($totals['heads'] as $head => $amt){ ?>
						<tr><td><?php echo esc($head); ?></td><td align="right">&#8377; <?php echo $money($amt); ?></td></tr>
						<?php } ?>
						<?php foreach($lead_quotation_additional_charges as $charge){ ?>
						<tr><td><?php echo esc($charge['AdditionalChargeType']); ?></td><td align="right">&#8377; <?php echo $money($charge['AdditionalCharge']); ?></td></tr>
						<?php } ?>
						<tr><td><b>Quotation Total</b></td><td align="right"><b>&#8377; <?php echo $money($lead_quotation_data['TotalPayableAmount']); ?></b></td></tr>
					</table>
				</td>
			</tr>
		</table>
		<?php if(!empty($lead_quotation_data['TermsAndConditions'])){ ?>
		<p><b>Terms &amp; Conditions:</b><br><?php echo esc($lead_quotation_data['TermsAndConditions']); ?></p>
		<?php } ?>
		<?php if(!empty($lead_quotation_data['Notes'])){ ?>
		<p><b>Notes:</b> <?php echo esc($lead_quotation_data['Notes']); ?></p>
		<?php } ?>
		<p style="text-align:center;"><b><i>THANK YOU</i></b><br>This is a computer generated quotation and does not require a signature.</p>
	</body>
</html>
