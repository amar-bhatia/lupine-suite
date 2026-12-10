<?php
$is_it = ((int)$asset['AssetDepreciationActID'] === \App\Libraries\Depreciation::ACT_INCOME_TAX);
$has_additional = false;
foreach($rows as $r){ if($r['additional'] > 0){ $has_additional = true; } }
$total_dep = 0;
foreach($rows as $r){ $total_dep += $r['depreciation'] + $r['additional']; }
$method_name = $is_it ? 'Written down value (block rate)' : (((int)$asset['AssetDepreciationMethodID'] === \App\Libraries\Depreciation::METHOD_WDV) ? 'Written down value' : 'Straight line');
?>
<div class="row">
	<div class="col-md-12">
		<div class="box box-success">
			<div class="box-header with-border">
				<h3 class="box-title pull-left">Depreciation schedule: <?php echo esc($asset['AssetName']); ?> <small><?php echo esc($asset['AssetCode']); ?></small></h3>
				<a href="<?php echo base_url('manage-assets'); ?>" class="btn btn-primary pull-right">Manage Assets</a>
			</div>
			<div class="box-body">
				<div class="row">
					<div class="col-md-6">
						<table class="table table-bordered">
							<tr><th width="40%">Depreciation under</th><td><?php echo esc($asset['AssetDepreciationAct']); ?></td></tr>
							<tr><th>Class / type</th><td><?php echo esc($asset['AssetClass']); ?> / <?php echo esc($asset['AssetType']); ?></td></tr>
							<tr><th>Method</th><td><?php echo esc($method_name); ?></td></tr>
							<tr><th>Rate</th><td><?php echo esc($asset['DepreciationPercentage']); ?>%</td></tr>
							<?php if(!$is_it){ ?>
							<tr><th>Useful life</th><td><?php echo esc(rtrim(rtrim(number_format((float)$asset['UsefulLife'], 1, '.', ''), '0'), '.')); ?> years</td></tr>
							<tr><th>Residual value</th><td><?php echo esc(rtrim(rtrim(number_format((float)($asset['ResidualPercentage'] ?? 5), 2, '.', ''), '0'), '.')); ?>% of cost</td></tr>
							<?php if(($asset['ShiftType'] ?? 'Single') !== 'Single'){ ?><tr><th>Shift</th><td><?php echo esc($asset['ShiftType']); ?> shift</td></tr><?php } ?>
							<?php } ?>
						</table>
					</div>
					<div class="col-md-6">
						<table class="table table-bordered">
							<tr><th width="40%">Cost</th><td><?php echo esc(inr_format($asset['TotalInvoiceAmt'])); ?></td></tr>
							<tr><th>Invoice date</th><td><?php echo date('d-m-Y', strtotime($asset['InvoiceDate'])); ?></td></tr>
							<tr><th>Put to use</th><td><?php echo date('d-m-Y', strtotime($asset['PutToUseDate'])); ?></td></tr>
							<?php if($is_it && (float)$asset['CashPaidAmount'] > 10000){ ?><tr><th>Cash paid</th><td><?php echo esc(inr_format($asset['CashPaidAmount'])); ?> <small class="text-muted">(excluded from cost)</small></td></tr><?php } ?>
							<?php if($is_it && !empty($asset['AdditionalDepreciation'])){ ?><tr><th>Additional depreciation</th><td>Claimed (20% of cost)</td></tr><?php } ?>
							<tr><th>Total depreciation shown</th><td><?php echo esc(inr_format($total_dep)); ?></td></tr>
						</table>
					</div>
				</div>

				<?php if(empty($rows)){ ?>
					<p class="text-muted">No schedule could be worked out: check the cost, date put to use and useful life on the asset.</p>
				<?php }else{ ?>
				<div class="table-responsive">
					<table class="table table-bordered table-striped">
						<thead>
							<tr>
								<th>Financial year</th>
								<th class="text-right">Days in use</th>
								<th class="text-right">Opening value</th>
								<th class="text-right">Depreciation</th>
								<?php if($has_additional){ ?><th class="text-right">Additional depreciation</th><?php } ?>
								<th class="text-right">Closing value</th>
								<th>Note</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach($rows as $r){ ?>
							<tr>
								<td><?php echo esc($r['fy']); ?></td>
								<td class="text-right"><?php echo esc($r['days']); ?></td>
								<td class="text-right"><?php echo esc(inr_format($r['opening'])); ?></td>
								<td class="text-right"><?php echo esc(inr_format($r['depreciation'])); ?></td>
								<?php if($has_additional){ ?><td class="text-right"><?php echo esc(inr_format($r['additional'])); ?></td><?php } ?>
								<td class="text-right"><?php echo esc(inr_format($r['closing'])); ?></td>
								<td><small><?php echo esc($r['note']); ?></small></td>
							</tr>
							<?php } ?>
						</tbody>
					</table>
				</div>
				<?php } ?>

				<p class="text-muted">
					<?php if($is_it){ ?>
					Income tax depreciation is worked on the whole block of assets, not asset by asset: this schedule is the asset's indicative share. It continues until the written down value is nil, so only the first 30 years are shown.
					<?php }else{ ?>
					Schedule II: depreciation runs from the date the asset is available for use, pro rata by days in the first year, down to the residual value. Disposals and revaluations are not tracked here.
					<?php } ?>
				</p>
			</div>
		</div>
	</div>
</div>
