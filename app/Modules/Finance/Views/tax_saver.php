<?php
$m = $advice['m'];
$fy_label = function($y){ return $y.'-'.substr((string)($y + 1), 2); };
$priority_label = ['high' => 'Worth acting on', 'medium' => 'Review', 'info' => 'Good to know'];
$priority_class = ['high' => 'label-success', 'medium' => 'label-warning', 'info' => 'label-default'];
$status_label = ['within' => 'Below limit', 'near' => 'Close to limit', 'crossed' => 'Above limit'];
$status_class = ['within' => 'label-success', 'near' => 'label-warning', 'crossed' => 'label-info'];
?>
<div class="tax-saver-page">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<div class="box-header">
					<h3 class="box-title pull-left">Tax Saver <small>legal tax planning for your turnover</small></h3>
					<form method="get" action="<?php echo base_url('tax-saver'); ?>" class="form-inline pull-right">
						<label for="fy">Financial year</label>
						<select name="fy" id="fy" class="form-control" onchange="this.form.submit()">
							<?php foreach($fy_options as $y){ ?>
							<option value="<?php echo $y; ?>" <?php echo($y == $fy)?'selected':''; ?>>FY <?php echo $fy_label($y); ?> (Apr <?php echo $y; ?> - Mar <?php echo $y + 1; ?>)</option>
							<?php } ?>
						</select>
					</form>
				</div>
				<div class="box-body">
					<p class="text-muted">
						Built from what you have recorded in this app for <b>FY <?php echo $fy_label($fy); ?></b>
						<?php if($m['in_progress']){ ?>(year in progress: <?php echo $m['days_elapsed']; ?> of 365 days)<?php } ?>.
						Entity type: <b><?php echo esc($m['entity_label']); ?></b>.
						<?php if($m['entity'] === 'unknown'){ ?><a href="<?php echo base_url('edit-comp-details'); ?>">Set your firm type</a> for sharper advice.<?php } ?>
					</p>
					<div class="callout callout-warning tax-saver-disclaimer">
						<p><b>Planning aid, not tax advice.</b> Suggestions use the rules as we last reviewed them (<?php echo esc($rules_as_of); ?>) and only the figures recorded here, which may be incomplete.
						Thresholds, rates and section numbers change with each Budget and GST Council meeting, and the Income-tax Act, 2025 has renumbered sections. Confirm with your chartered accountant before acting.</p>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-md-3 col-sm-6 col-xs-12">
			<div class="info-box">
				<span class="info-box-icon bg-blue"><i class="fa fa-line-chart"></i></span>
				<div class="info-box-content">
					<span class="info-box-text">Turnover (net of credit notes)</span>
					<span class="info-box-number"><?php echo esc(inr_format($m['turnover'], 0)); ?></span>
					<?php if($m['projected_is_estimate']){ ?><span class="progress-description">Year-end estimate <?php echo esc(inr_format($m['projected'], 0)); ?></span><?php } ?>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-sm-6 col-xs-12">
			<div class="info-box">
				<span class="info-box-icon bg-green"><i class="fa fa-money"></i></span>
				<div class="info-box-content">
					<span class="info-box-text">Indicative profit</span>
					<span class="info-box-number"><?php echo esc(inr_format($m['est_profit'], 0)); ?></span>
					<span class="progress-description">Sales less recorded expenses and stock bought</span>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-sm-6 col-xs-12">
			<div class="info-box">
				<span class="info-box-icon bg-red"><i class="fa fa-file-text-o"></i></span>
				<div class="info-box-content">
					<span class="info-box-text">GST payable (output - credit)</span>
					<span class="info-box-number"><?php echo esc(inr_format($m['net_gst'], 0)); ?></span>
					<span class="progress-description">Output <?php echo esc(inr_format($m['output_gst'], 0)); ?> / Credit <?php echo esc(inr_format($m['itc'], 0)); ?></span>
				</div>
			</div>
		</div>
		<div class="col-md-3 col-sm-6 col-xs-12">
			<div class="info-box">
				<span class="info-box-icon bg-aqua"><i class="fa fa-credit-card"></i></span>
				<div class="info-box-content">
					<span class="info-box-text">Cash share of receipts</span>
					<span class="info-box-number"><?php echo ($m['cash_known'])?esc(number_format($m['cash_pct'], 1)).'%':'Not recorded'; ?></span>
					<span class="progress-description">TDS credit <?php echo esc(inr_format($m['tds_credit'], 0)); ?></span>
				</div>
			</div>
		</div>
	</div>

	<?php $o = $advice['outlook']; if($o){ ?>
	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<div class="box-header"><h3 class="box-title">Profit you keep after tax planning <small>an assumption, not a promise</small></h3></div>
				<div class="box-body">
					<div class="row">
						<div class="col-md-4 col-sm-6">
							<div class="info-box">
								<span class="info-box-icon bg-gray"><i class="fa fa-balance-scale"></i></span>
								<div class="info-box-content">
									<span class="info-box-text">Keep today (as recorded)</span>
									<span class="info-box-number"><?php echo esc(inr_format($o['base_keep'], 0)); ?></span>
									<span class="progress-description">Profit <?php echo esc(inr_format($o['profit'], 0)); ?> less income tax <?php echo esc(inr_format($o['base_tax'], 0)); ?></span>
								</div>
							</div>
						</div>
						<div class="col-md-4 col-sm-6">
							<div class="info-box">
								<span class="info-box-icon bg-green"><i class="fa fa-smile-o"></i></span>
								<div class="info-box-content">
									<span class="info-box-text">Keep after planning</span>
									<span class="info-box-number"><?php echo esc(inr_format($o['opt_keep'], 0)); ?></span>
									<span class="progress-description">Income tax <?php echo esc(inr_format($o['opt_tax'], 0)); ?><?php echo($o['gst_saving'] > 0)?' &middot; GST saved '.esc(inr_format($o['gst_saving'], 0)):''; ?></span>
								</div>
							</div>
						</div>
						<div class="col-md-4 col-sm-12">
							<div class="info-box">
								<span class="info-box-icon bg-aqua"><i class="fa fa-plus-circle"></i></span>
								<div class="info-box-content">
									<span class="info-box-text">Extra you could keep</span>
									<span class="info-box-number"><?php echo esc(inr_format(max($o['opt_keep'] - $o['base_keep'], 0), 0)); ?></span>
									<span class="progress-description"><?php echo($o['base_keep'] > 0)?esc(number_format(max($o['opt_keep'] - $o['base_keep'], 0) / $o['base_keep'] * 100, 1)).'% more than today':'&nbsp;'; ?></span>
								</div>
							</div>
						</div>
					</div>
					<?php if(!empty($o['levers'])){ ?>
					<table class="table table-bordered">
						<thead><tr><th>If you follow this</th><th>What changes</th><th class="text-right">Saving a year</th></tr></thead>
						<tbody>
						<?php foreach($o['levers'] as $lv){ ?>
							<tr><td><?php echo esc($lv['name']); ?></td><td><small><?php echo esc($lv['detail']); ?></small></td><td class="text-right"><?php echo esc(inr_format($lv['saving'], 0)); ?></td></tr>
						<?php } ?>
						</tbody>
					</table>
					<?php }else{ ?>
					<p class="text-muted">None of the suggestions below can be turned into a reliable saving from your recorded figures, so the two columns are equal. Keep recording sales, expenses and receipts to sharpen this.</p>
					<?php } ?>
					<p class="text-muted"><small>
						Assumes: <?php echo($o['estimated'])?'the rest of the year looks like the days recorded so far; ':''; ?>profit is sales less recorded expenses and stock bought<?php echo($o['depreciation'] > 0)?', less tax depreciation of '.esc(inr_format($o['depreciation'], 0)):''; ?>;
						income tax at current <?php echo esc(strtolower($m['entity_label'])); ?> rates, new regime for individuals, including 4% cess and surcharge without marginal relief;
						no other income or deductions; every suggestion above is applied and you qualify for it. Actual tax depends on your full return: confirm with your chartered accountant.
					</small></p>
				</div>
			</div>
		</div>
	</div>
	<?php } ?>

	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<div class="box-header"><h3 class="box-title">Where you stand</h3></div>
				<div class="box-body table-responsive">
					<table class="table table-bordered">
						<thead><tr><th>Limit that changes your rules</th><th class="text-right">Limit</th><th class="text-right">Your turnover (<?php echo ($m['projected_is_estimate'])?'projected':'actual'; ?>)</th><th>Status</th><th>Note</th></tr></thead>
						<tbody>
						<?php foreach($advice['meters'] as $row){ ?>
							<tr>
								<td><?php echo esc($row['name']); ?></td>
								<td class="text-right"><?php echo esc(inr_format($row['limit'], 0)); ?></td>
								<td class="text-right"><?php echo esc(inr_format($m['projected'], 0)); ?> <small class="text-muted">(<?php echo esc(round($row['used'])); ?>%)</small></td>
								<td><span class="label <?php echo $status_class[$row['status']]; ?>"><?php echo $status_label[$row['status']]; ?></span></td>
								<td><small><?php echo esc($row['note']); ?></small></td>
							</tr>
						<?php } ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-md-12">
			<h3 class="tax-saver-heading">Suggestions for you</h3>
			<?php foreach($advice['suggestions'] as $sg){ ?>
			<div class="box box-solid tax-saver-card tax-saver-<?php echo $sg['priority']; ?>">
				<div class="box-header with-border">
					<h4 class="box-title"><?php echo esc($sg['title']); ?></h4>
					<div class="box-tools pull-right">
						<span class="label label-primary"><?php echo esc($sg['category']); ?></span>
						<span class="label <?php echo $priority_class[$sg['priority']]; ?>"><?php echo $priority_label[$sg['priority']]; ?></span>
					</div>
				</div>
				<div class="box-body">
					<p><?php echo esc($sg['why']); ?></p>
					<?php if(!empty($sg['saving'])){ ?><p class="tax-saver-saving"><i class="fa fa-rupee"></i> <b><?php echo esc($sg['saving']); ?></b></p><?php } ?>
					<ul>
						<?php foreach($sg['actions'] as $action){ ?><li><?php echo esc($action); ?></li><?php } ?>
					</ul>
					<?php if(!empty($sg['watch'])){ ?><p class="text-muted"><i class="fa fa-exclamation-triangle"></i> <b>Watch out:</b> <?php echo esc($sg['watch']); ?></p><?php } ?>
				</div>
			</div>
			<?php } ?>
		</div>
	</div>

	<div class="row">
		<div class="col-md-12">
			<div class="box box-danger">
				<div class="box-header"><h3 class="box-title">Red lines: this is evasion, not planning</h3></div>
				<div class="box-body">
					<p>Tax avoidance uses the choices the law gives you. Tax evasion breaks the law and can bring penalties, prosecution and loss of GST registration. Never:</p>
					<ul>
						<?php foreach($advice['redlines'] as $line){ ?><li><?php echo esc($line); ?></li><?php } ?>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div>
