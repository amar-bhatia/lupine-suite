<?php
$num = function($v){ return esc(inr_format($v, 2, false)); };
$cols = ['gross_open','additions','revaluation','disposals','gross_close','dep_open','dep_charge','impairment','dep_disposal','dep_close','nbv_open','nbv_close'];
$fy_label = \App\Libraries\Depreciation::fyLabel($fy);
?>
<div class="fixed-asset-schedule-page asset-page">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<?php echo view('\Modules\Finance\Views\asset_report_nav',['title' => 'Fixed Asset Schedule','subtitle' => 'Schedule III, property, plant and equipment: FY '.$fy_label,'current' => 'fixed-asset-schedule','fy' => $fy,'fy_options' => $fy_options,'export' => true]); ?>
				<div class="box-body">
					<?php if(empty($classes)){ ?>
						<p class="text-muted">There are no Companies Act assets in FY <?php echo esc($fy_label); ?>. <a href="<?php echo base_url('add-asset'); ?>">Add an asset</a>.</p>
					<?php }else{ ?>
					<div class="table-responsive">
						<table class="table table-bordered table-striped table-condensed">
							<thead>
								<tr>
									<th rowspan="2">Class of asset</th>
									<th colspan="5" class="text-center">Gross block</th>
									<th colspan="5" class="text-center">Accumulated depreciation and impairment</th>
									<th colspan="2" class="text-center">Net block</th>
								</tr>
								<tr>
									<th class="text-right">1 April</th><th class="text-right">Additions</th><th class="text-right">Revaluation</th><th class="text-right">Disposals</th><th class="text-right">31 March</th>
									<th class="text-right">1 April</th><th class="text-right">Charge for the year</th><th class="text-right">Impairment (net)</th><th class="text-right">On disposals</th><th class="text-right">31 March</th>
									<th class="text-right">1 April</th><th class="text-right">31 March</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach($classes as $name => $c){ ?>
								<tr>
									<td><?php echo esc($name); ?> <small class="text-muted">(<?php echo (int)$c['count']; ?>)</small></td>
									<?php foreach($cols as $k){ ?><td class="text-right"><?php echo $num($c[$k]); ?></td><?php } ?>
								</tr>
								<?php } ?>
								<tr>
									<th class="text-right">Total</th>
									<?php foreach($cols as $k){ ?><th class="text-right"><?php echo $num($total[$k]); ?></th><?php } ?>
								</tr>
							</tbody>
						</table>
					</div>
					<?php } ?>

					<div class="row">
						<div class="col-md-6">
							<h4>Capital work-in-progress at 31 March <?php echo (int)$fy + 1; ?></h4>
							<?php if(empty($cwip)){ ?>
								<p class="text-muted">None.</p>
							<?php }else{ ?>
							<table class="table table-bordered table-condensed">
								<thead><tr><th>Asset</th><th>Invoice date</th><th class="text-right">Cost</th></tr></thead>
								<tbody>
									<?php foreach($cwip as $w){ ?>
									<tr><td><a href="<?php echo base_url('asset/'.(int)$w['AssetID']); ?>"><?php echo esc($w['AssetName']); ?></a> <small class="text-muted"><?php echo esc($w['AssetCode']); ?></small></td><td><?php echo esc(date('d-m-Y',strtotime($w['InvoiceDate']))); ?></td><td class="text-right"><?php echo $num($w['Amount']); ?></td></tr>
									<?php } ?>
									<tr><th colspan="2" class="text-right">Total</th><th class="text-right"><?php echo $num($cwip_total); ?></th></tr>
								</tbody>
							</table>
							<?php } ?>
						</div>
						<div class="col-md-6">
							<h4>Profit / (loss) on disposal of fixed assets</h4>
							<p class="lead <?php echo($profit_loss < 0)?'text-red':'text-green'; ?>"><?php echo esc(inr_format($profit_loss)); ?></p>
							<p class="text-muted">Proceeds less expenses on sale less the net block at the date of disposal, for assets disposed of in this year. Details are in the <a href="<?php echo base_url('depreciation-register?fy='.(int)$fy); ?>">depreciation register</a>.</p>
						</div>
					</div>

					<p class="text-muted">
						Checks: closing gross block = opening + additions + revaluation - disposals; closing accumulated depreciation = opening + charge + net impairment - amount on disposals; net block = gross block - accumulated depreciation.
						<?php if((float)$settings['LowValueLimit'] > 0){ ?>Assets costing up to <?php echo esc(inr_format($settings['LowValueLimit'])); ?> are written off in the year put to use (your asset setting).<?php } ?>
					</p>
				</div>
			</div>
		</div>
	</div>
</div>
