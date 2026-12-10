<?php
/* Delivery challan PDF (TCPDF HTML): goods moved with value and GST rate shown; Indian grouping and rupee sign. */
$money = function($v){ return inr_format($v, 2, false); };
$rate_txt = function($p){ return rtrim(rtrim(number_format((float)$p, 2, '.', ''), '0'), '.').'%'; };

$taxable_total = 0;
$line_total_sum = 0;
$taxable_by_line = [];
foreach($delivery_challan_details_data as $i => $row){
    $qty = (!empty($row['Quantity'])) ? $row['Quantity'] : 1;
    $taxable = $row['PricePerUnit'] * $qty;
    $taxable = round($taxable - ($taxable * (float)$row['Discount'] / 100), 2, PHP_ROUND_HALF_DOWN);
    $taxable_by_line[$i] = $taxable;
    $taxable_total += $taxable;
    $line_total_sum += $row['TotalAmount'];
}
$tax_total = round($line_total_sum - $taxable_total, 2);

$additional_total = 0;
if(!empty($delivery_challan_additional_charges_data)){
    foreach($delivery_challan_additional_charges_data as $charge){ $additional_total += $charge['Additionalcharge']; }
}
$challan_total = round($line_total_sum + $additional_total, 2);

$firm_type = ($delivery_challan_data['FirmType'] != 'NA') ? $delivery_challan_data['FirmType'] : '';
$client_firm_type = ($delivery_challan_data['client_FirmType'] != 'NA') ? $delivery_challan_data['client_FirmType'] : '';
$company_label = trim($delivery_challan_data['CompName'].' '.$firm_type);
?>
<html>
    <head></head>
    <body>
        <?php if(!empty($delivery_challan_data['CompLogoPath'])){ ?>
            <img src="<?php echo file_url($delivery_challan_data['CompLogoPath']); ?>" alt="<?php echo esc($delivery_challan_data['CompName']) ?> Logo" class="img-responsive" width="150" style="float: left;">
        <?php } ?>
        <br>
        <table border="0" cellpadding="1" cellspacing="0" style="width: 100%;">
            <tr>
                <th align="left"><b><?php echo esc($company_label); ?></b></th>
                <th align="right"><b>DELIVERY CHALLAN</b></th>
            </tr>
            <tr>
                <td>
                    <?php echo esc($delivery_challan_data['CompanyAddress']); ?><br>
                    <?php if(!empty($delivery_challan_data['CompanyServiceTaxIdentificationNumber'])){ ?><b>GSTIN:</b> <?php echo esc($delivery_challan_data['CompanyServiceTaxIdentificationNumber']); ?><br><?php } ?>
                    <b>Contact No:</b> <?php echo esc($delivery_challan_data['CompanyContactNumber']); ?>
                </td>
                <td align="right">
                    <?php if(!empty($delivery_challan_data['PurchaseOrderNo'])){ ?>
                    <b>PO No:</b> <?php echo esc($delivery_challan_data['PurchaseOrderNo']); ?> <br>
                    <?php } ?>
                    <b>Challan No:</b> <?php echo esc($delivery_challan_data['ChallanNo']); ?><br>
                    <b>Delivery Date:</b> <?php echo date('d-m-Y', strtotime($delivery_challan_data['DeliveryDate'])); ?>
                </td>
            </tr>
        </table>
        <p>&nbsp;</p>
        <table border="0" cellpadding="1" cellspacing="0" style="width:100%;">
            <tr>
                <th><b>Ship To:</b></th>
                <th align="right"><b>Contact No:</b> <?php echo esc($delivery_challan_data['ClientContactNo']); ?></th>
            </tr>
            <tr>
                <td><b><?php echo esc(trim(str_replace('~d','',$delivery_challan_data['ClientName']).' '.$client_firm_type)); ?></b>,<br><?php echo esc(!empty($delivery_challan_data['ClientShippingAddress']) ? $delivery_challan_data['ClientShippingAddress'] : $delivery_challan_data['ClientBillingAddress']); ?></td>
                <td align="right"><?php if(!empty($delivery_challan_data['ClientServiceTaxIdentificationNumber'])){ ?><b>Customer GSTIN:</b> <?php echo esc($delivery_challan_data['ClientServiceTaxIdentificationNumber']); ?><?php } ?></td>
            </tr>
        </table>
        <p>&nbsp;</p>
        <table border="1" cellpadding="2" cellspacing="0" style="width:100%; text-align:center;">
            <tr>
                <th width="5%"><b>#</b></th>
                <th width="27%"><b>Particulars</b></th>
                <th width="11%"><b>HSN/SAC</b></th>
                <th width="12%"><b>Qty</b></th>
                <th width="15%"><b>Rate (&#8377;)</b></th>
                <th width="18%"><b>Taxable Value (&#8377;)</b></th>
                <th width="12%"><b>GST %</b></th>
            </tr>
            <?php foreach($delivery_challan_details_data as $i => $row){ ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td align="left"><?php echo esc($row['Particular']); ?></td>
                <td><?php echo esc($row['HSN']); ?></td>
                <td><?php echo (!empty($row['Quantity'])) ? esc($row['Quantity'].' '.$row['UOM']) : 'NA'; ?></td>
                <td align="right"><?php echo $money($row['PricePerUnit']); ?></td>
                <td align="right"><?php echo $money($taxable_by_line[$i]); ?></td>
                <td><?php echo $rate_txt(!empty($row['TotalTaxPercentage']) ? $row['TotalTaxPercentage'] : 0); ?></td>
            </tr>
            <?php } ?>
        </table>

        <?php if(!empty($delivery_challan_data['CustomerNotes'])){ ?>
            <p><b>Notes:</b> <?php echo esc($delivery_challan_data['CustomerNotes']); ?></p>
        <?php }else{ echo "<br>"; } ?>

        <table border="0" cellpadding="3" cellspacing="0" style="width:100%;">
            <tr>
                <td width="46%" valign="top">
                    <b>Value in words:</b><br>
                    <?php echo esc(inr_amount_in_words($challan_total)); ?>
                </td>
                <td width="54%" valign="top">
                    <table border="1" cellpadding="3" cellspacing="0" style="width:100%;">
                        <tr><td>Total Taxable Value</td><td align="right">&#8377; <?php echo $money($taxable_total); ?></td></tr>
                        <tr><td>GST</td><td align="right">&#8377; <?php echo $money($tax_total); ?></td></tr>
                        <?php if(!empty($delivery_challan_additional_charges_data)){ foreach($delivery_challan_additional_charges_data as $charge){ ?>
                        <tr><td><?php echo esc($charge['AdditionalChargeType']); ?></td><td align="right">&#8377; <?php echo $money($charge['Additionalcharge']); ?></td></tr>
                        <?php } } ?>
                        <tr><td><b>Total Value</b></td><td align="right"><b>&#8377; <?php echo $money($challan_total); ?></b></td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <br><br>
        <table>
            <tr>
                <th>
                    <?php if(!empty($delivery_challan_data['SignatureImgPath'])){ ?>
                    <img src="<?php echo file_url($delivery_challan_data['SignatureImgPath']); ?>" alt="" width="160">
                    <?php } else { echo "<br><br><br><br><br>"; } ?>
                    <hr>
                    Authorised Signature
                </th>
                <th>&nbsp;</th>
                <th>
                    <?php if(!empty($delivery_challan_data['SignatureImgPath'])){ ?><br><br><br><br><br><?php } ?>
                    <hr>
                    Receiver's Signature
                </th>
            </tr>
        </table>
        <p>&nbsp;</p>
        <table border="1" cellpadding="5" cellspacing="0">
            <tr>
                <td style="text-align:center;">This is a computer generated delivery challan.</td>
            </tr>
        </table>
    </body>
</html>
