<?php
$num = function($v){ return esc(inr_format($v, 2, false)); };
$cols = ['gross_open','additions','revaluation','disposals','gross_close','dep_open','dep_charge','impairment','dep_disposal','dep_close','nbv_open','nbv_close'];
$fy_label = \App\Libraries\Depreciation::fyLabel($fy);
?>
<div class="depreciation-register-page asset-page">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<?php echo view('\Modules\Finance\Views\asset_report_nav',['title' => 'Depreciation Register','subtitle' => 'Companies Act, Schedule II (book)','current' => 'depreciation-register','fy' => $fy,'fy_options' => $fy_options,'export' => true]); ?>
				<div class="box-body">
					<?php if(empty($lines)){ ?>
						<p class="text-muted">No book assets were in use in FY <?php echo esc($fy_label); ?>. <a href="<?php echo base_url('add-asset'); ?>">Add an asset</a>.</p>
					<?php }else{ ?>
					<div class="table-responsive">
						<table class="table table-bordered table-striped table-condensed">
							<thead>
								<tr>
									<th rowspan="2">Asset</th>
									<th rowspan="2">Method</th>
									<th colspan="5" class="text-center">Gross block</th>
									<th colspan="5" class="text-center">Accumulated depreciation and impairment</th>
									<th colspan="2" class="text-center">Net block</th>
								</tr>
								<tr>
									<th class="text-right">Opening</th><th class="text-right">Additions</th><th class="text-right">Revaluation</th><th class="text-right">Disposals</th><th class="text-right">Closing</th>
									<th class="text-right">Opening</th><th class="text-right">Charge</th><th class="text-right">Impairment</th><th class="text-right">On disposals</th><th class="text-right">Closing</th>
									<th class="text-right">Opening</th><th class="text-right">Closing</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach($lines as $l){ ?>
								<tr>
									<td>
										<?php echo !empty($l['ParentAssetID']) ? '<small class="text-muted">&#8627;</small> ' : ''; ?>
										<a href="<?php echo base_url('asset/'.(int)$l['AssetID']); ?>"><?php echo esc($l['AssetName']); ?></a>
										<small class="text-muted"><?php echo esc($l['AssetCode']); ?></small><br>
										<small class="text-muted"><?php echo esc($l['AssetClass']); ?></small>
										<?php if($l['status'] === 'Disposed'){ ?> <span class="label label-default">disposed</span><?php } ?>
									</td>
									<td><?php echo esc($l['Method']); ?><?php echo((float)$l['Rate'] > 0) ? '<br><small class="text-muted">'.esc($l['Rate']).'%</small>' : ''; ?></td>
									<?php foreach($cols as $c){ ?><td class="text-right"><?php echo $num($l[$c]); ?></td><?php } ?>
								</tr>
								<?php } ?>
								<tr>
									<th colspan="2" class="text-right">Total</th>
									<?php foreach($cols as $c){ ?><th class="text-right"><?php echo $num($totals[$c]); ?></th><?php } ?>
								</tr>
							</tbody>
						</table>
					</div>
					<?php } ?>

					<?php if(!empty($disposals)){ ?>
					<h4>Disposals in FY <?php echo esc($fy_label); ?></h4>
					<div class="table-responsive">
						<table class="table table-bordered table-striped table-condensed">
							<thead><tr><th>Asset</th><th>Date</th><th>How</th><th class="text-right">Proceeds</th><th class="text-right">Expenses</th><th class="text-right">Net block at disposal</th><th class="text-right">Profit / (loss)</th></tr></thead>
							<tbody>
								<?php $pl = 0; foreach($disposals as $d){ $pl += $d['profit_loss']; ?>
								<tr>
									<td><a href="<?php echo base_url('asset/'.(int)$d['AssetID']); ?>"><?php echo esc($d['AssetName']); ?></a> <small class="text-muted"><?php echo esc($d['AssetCode']); ?></small></td>
									<td><?php echo esc(date('d-m-Y',strtotime($d['date']))); ?></td>
									<td><?php echo esc($d['type']); ?><?php echo !empty($d['party']) ? ' <small class="text-muted">to '.esc($d['party']).'</small>' : ''; ?></td>
									<td class="text-right"><?php echo $num($d['proceeds']); ?></td>
									<td class="text-right"><?php echo $num($d['expenses']); ?></td>
									<td class="text-right"><?php echo $num($d['nbv']); ?></td>
									<td class="text-right <?php echo($d['profit_loss'] < 0)?'text-red':'text-green'; ?>"><?php echo $num($d['profit_loss']); ?></td>
								</tr>
								<?php } ?>
								<tr><th colspan="6" class="text-right">Net profit / (loss) on disposal of fixed assets (book)</th><th class="text-right"><?php echo $num($pl); ?></th></tr>
							</tbody>
						</table>
					</div>
					<?php } ?>

					<h4>Income tax side, same year</h4>
					<p>
						Tax depreciation (all blocks): <b><?php echo esc(inr_format($tax_totals['depreciation'])); ?></b>
						(of which additional: <?php echo esc(inr_format($tax_totals['additional'])); ?>) &middot; WDV on 31 March: <b><?php echo esc(inr_format($tax_totals['closing'])); ?></b>
						<?php if($tax_totals['deemed_gain'] != 0 || $tax_totals['gain_loss'] != 0){ ?> &middot; short-term capital gain / (loss) from block sales: <b><?php echo esc(inr_format($tax_totals['deemed_gain'] + $tax_totals['gain_loss'])); ?></b><?php } ?>
						&middot; <a href="<?php echo base_url('tax-depreciation?fy='.(int)$fy); ?>">block-wise statement</a>
					</p>

					<h4>Deferred tax on depreciation</h4>
					<form method="get" action="<?php echo base_url('depreciation-register'); ?>" class="form-inline">
						<input type="hidden" name="fy" value="<?php echo (int)$fy; ?>">
						<label for="taxrate">Tax rate</label>
						<div class="input-group"><input type="text" name="taxrate" id="taxrate" value="<?php echo esc($dt_rate); ?>" class="form-control" size="6"><span class="input-group-addon">%</span></div>
						<button type="submit" class="btn btn-default">Apply</button>
						<span class="help-block">Default is the rate in <a href="<?php echo base_url('asset-settings'); ?>">asset settings</a> (<?php echo esc($settings['DeferredTaxRate']); ?>%).</span>
					</form>
					<div class="table-responsive">
						<table class="table table-bordered table-condensed" style="max-width:720px">
							<thead><tr><th></th><th class="text-right">1 April</th><th class="text-right">31 March</th></tr></thead>
							<tbody>
								<tr><td>Book net block of depreciable assets</td><td class="text-right"><?php echo $num($book_nbv_open); ?></td><td class="text-right"><?php echo $num($book_nbv_close); ?></td></tr>
								<tr><td>Tax written down value (all blocks)</td><td class="text-right"><?php echo $num($tax_open_wdv); ?></td><td class="text-right"><?php echo $num($tax_totals['closing']); ?></td></tr>
								<tr><td>Timing difference (book less tax)</td><td class="text-right"><?php echo $num($dt_open['difference']); ?></td><td class="text-right"><?php echo $num($dt_close['difference']); ?></td></tr>
								<tr><th>Deferred tax <?php echo esc(strtolower($dt_close['type'])); ?> at <?php echo esc($dt_rate); ?>%</th><th class="text-right"><?php echo $num(abs($dt_open['amount'])); ?> <?php echo esc(substr($dt_open['type'],0,1) === 'L' ? 'DTL' : 'DTA'); ?></th><th class="text-right"><?php echo $num(abs($dt_close['amount'])); ?> <?php echo esc(substr($dt_close['type'],0,1) === 'L' ? 'DTL' : 'DTA'); ?></th></tr>
								<tr><td>Charge / (credit) to the profit and loss account for the year</td><td></td><td class="text-right"><?php echo $num($dt_close['amount'] - $dt_open['amount']); ?></td></tr>
							</tbody>
						</table>
					</div>
					<?php if($book_assets !== $tax_asset_count && $tax_asset_count > 0 || $tax_asset_count === 0){ ?>
					<div class="callout callout-warning">
						<p>You have <?php echo (int)$book_assets; ?> depreciable asset(s) on the Companies Act books and <?php echo (int)$tax_asset_count; ?> on the Income Tax Act books. Deferred tax compares the two, so it is only reliable when every depreciable asset is entered under both Acts (use "add the matching entry").</p>
					</div>
					<?php } ?>

					<p class="text-muted">
						Depreciation runs by days from the date put to use to the date of disposal, both days counted. Additions, revaluations, impairments and revised lives are applied prospectively over the remaining life.
						Land is not depreciated; capital work in progress starts when you put it to use. Components are shown under their own class.
					</p>
				</div>
			</div>
		</div>
	</div>
</div>
