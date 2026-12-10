<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<style>
		th{
			font-weight: bold;
		}
	</style>
</head>
<body>
	<h3><?php echo esc($invoice_data['CompanyName'].' '.$invoice_data['FirmType']); ?>,</h3>
	<table border="1" cellspacing="1" cellpadding="5">
		<tr>
			<th colspan="2" style="text-align:center;"><b>Payment Receipt</b></th>
		</tr>
		<tr>
			<th>Receipt No</th>
			<td><?php echo esc($receipt_data['ReceiptNo']); ?></td>
		</tr>
		<tr>
			<th>Invoice No</th>
			<td><?php echo esc($receipt_data['InvoiceNo']); ?></td>
		</tr>
		<tr>
			<th>Receipt Date</th>
			<td><?php echo date('d-m-Y', strtotime($receipt_data['ReceiptDate'])); ?></td>
		</tr>
		<tr>
			<th>Payment Mode</th>
			<td><?php echo esc($receipt_data['PaymentMode']); ?></td>
		</tr>
		<tr>
			<th>Amount Received</th>
			<td>&#8377; <?php echo esc(inr_format($receipt_data['PaidAmount'], 2, false)); ?></td>
		</tr>
		<tr>
			<th>Amount Received in words</th>
			<td><?php echo esc(inr_amount_in_words($receipt_data['PaidAmount'])); ?></td>
		</tr>
	</table>
	<p>&nbsp;</p>

	<table border="0" cellpadding="1" cellspacing="1" width="300">
		<tr>
			<th align="left">Received From:</th>
		</tr>
		<tr>
			<td>
				<?php echo esc($receipt_data['ClientName']); ?>,
				<?php echo esc($receipt_data['ClientBillingAddress']); ?>
			</td>
		</tr>
	</table>
</body>
</html>
