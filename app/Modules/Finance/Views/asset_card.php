<?php
$num = function($v){ return esc(inr_format($v, 2, false)); };
$money = function($v){ return esc(inr_format($v)); };
$date = function($d){ return !empty($d) ? esc(date('d-m-Y',strtotime($d))) : ''; };
$id = (int)$asset['AssetID'];
$act_label = $is_book ? 'Companies Act (book)' : 'Income Tax Act (tax)';
$depreciable = ((int)($asset['IsDepreciable'] ?? 1) === 1);
$cost_here = round((float)$asset['TotalInvoiceAmt'] - (float)$asset['ComponentCost'],2);
$status = !empty($disposal) ? 'Disposed' : (!empty($asset['IsCWIP']) ? 'Capital work in progress' : 'In use');
$status_class = !empty($disposal) ? 'default' : (!empty($asset['IsCWIP']) ? 'warning' : 'success');
$fy_label = function($y){ return \App\Libraries\Depreciation::fyLabel($y); };
?>
<div class="asset-card-page asset-page">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<div class="box-header with-border">
					<h3 class="box-title pull-left"><?php echo esc($asset['AssetName']); ?> <small><?php echo esc($asset['AssetCode']); ?></small>
						<span class="label label-info"><?php echo esc($act_label); ?></span>
						<span class="label label-<?php echo $status_class; ?>"><?php echo esc($status); ?></span>
					</h3>
					<div class="pull-right">
						<a href="<?php echo base_url('edit-asset/'.$id); ?>" class="btn btn-warning btn-sm"><i class="fa fa-edit"></i> Edit</a>
						<?php if($is_book && empty($asset['ParentAssetID']) && empty($disposal) && $depreciable){ ?>
						<a href="<?php echo base_url('add-component/'.$id); ?>" class="btn btn-default btn-sm" title="A significant part with a different useful life (Schedule II)"><i class="fa fa-puzzle-piece"></i> Add component</a>
						<?php } ?>
						<?php if(empty($asset['LinkedAssetID']) && empty($asset['ParentAssetID'])){ ?>
						<a href="<?php echo base_url('add-linked-asset/'.$id); ?>" class="btn btn-default btn-sm">Add matching <?php echo $is_book ? 'tax' : 'book'; ?> entry</a>
						<?php } ?>
						<a href="<?php echo base_url('manage-assets'); ?>" class="btn btn-primary btn-sm">Manage Assets</a>
					</div>
					<div class="clearfix"></div>
				</div>
				<div class="box-body">
					<div class="row">
						<div class="col-md-6">
							<table class="table table-condensed table-bordered">
								<tr><th style="width:38%">Class / type</th><td><?php echo esc($asset['AssetClass']); ?> / <?php echo esc($asset['AssetType']); ?></td></tr>
								<tr><th>Location</th><td><?php echo esc($asset['AssetLocation']); ?><?php echo !empty($asset['Custodian']) ? ' <small class="text-muted">&middot; custodian '.esc($asset['Custodian']).'</small>' : ''; ?></td></tr>
								<tr><th>Quantity / serial no.</th><td><?php echo esc(rtrim(rtrim(number_format((float)$asset['Quantity'],2,'.',''),'0'),'.')); ?><?php echo !empty($asset['SerialNumber']) ? ' &middot; '.esc($asset['SerialNumber']) : ''; ?></td></tr>
								<?php if(!empty($asset['TitleDetails'])){ ?><tr><th>Title / registration</th><td><?php echo esc($asset['TitleDetails']); ?></td></tr><?php } ?>
								<tr><th>Invoice date</th><td><?php echo $date($asset['InvoiceDate']); ?></td></tr>
								<tr><th>Put to use</th><td><?php echo !empty($asset['PutToUseDate']) ? $date($asset['PutToUseDate']) : '<span class="text-warning">not yet (capital work in progress)</span>'; ?></td></tr>
								<tr><th>Cost</th><td><?php echo $money($asset['TotalInvoiceAmt']); ?>
									<?php if((float)$asset['ComponentCost'] > 0){ ?><br><small class="text-muted">of which <?php echo $money($asset['ComponentCost']); ?> is carried in components; this asset itself: <?php echo $money($cost_here); ?></small><?php } ?>
									<?php if(!$is_book && (float)$asset['CashPaidAmount'] > \App\Libraries\Depreciation::IT_CASH_LIMIT){ ?><br><small class="text-muted">cash paid <?php echo $money($asset['CashPaidAmount']); ?>: excluded from tax cost</small><?php } ?></td></tr>
							</table>
						</div>
						<div class="col-md-6">
							<table class="table table-condensed table-bordered">
								<?php if($is_book){ ?>
								<tr><th style="width:38%">Method</th><td><?php echo !$depreciable ? 'Not depreciated' : (((int)$asset['AssetDepreciationMethodID'] === 2) ? 'Written down value' : 'Straight line'); ?><?php echo((float)$asset['DepreciationPercentage'] > 0) ? ' @ '.esc($asset['DepreciationPercentage']).'%' : ''; ?></td></tr>
								<?php if($depreciable){ ?>
								<tr><th>Useful life / residual</th><td><?php echo esc($asset['UsefulLife']); ?> years / <?php echo esc($asset['ResidualPercentage']); ?>% of cost</td></tr>
								<tr><th>Shifts</th><td><?php echo esc($asset['ShiftType']); ?></td></tr>
								<?php } ?>
								<?php }else{ ?>
								<tr><th style="width:38%">Block rate (WDV)</th><td><?php echo esc($asset['DepreciationPercentage']); ?>%</td></tr>
								<tr><th>Additional depreciation</th><td><?php echo !empty($asset['AdditionalDepreciation']) ? 'Claimed (if the regime allows)' : 'No'; ?></td></tr>
								<?php } ?>
								<?php if(!empty($linked_asset)){ ?>
								<tr><th>Linked entry</th><td><a href="<?php echo base_url('asset/'.(int)$linked_asset['AssetID']); ?>"><?php echo esc($linked_asset['AssetDepreciationAct']); ?>: <?php echo esc($linked_asset['AssetCode']); ?></a></td></tr>
								<?php } ?>
								<?php if(!empty($parent)){ ?>
								<tr><th>Component of</th><td><a href="<?php echo base_url('asset/'.(int)$asset['ParentAssetID']); ?>"><?php echo esc($parent['AssetName']); ?></a></td></tr>
								<?php } ?>
								<?php if(!empty($components)){ ?>
								<tr><th>Components</th><td><?php foreach($components as $c){ echo '<a href="'.base_url('asset/'.(int)$c['AssetID']).'">'.esc($c['AssetName']).'</a> ('.$money($c['TotalInvoiceAmt']).')<br>'; } ?></td></tr>
								<?php } ?>
								<?php if(!empty($disposal)){ ?>
								<tr><th>Disposed</th><td><?php echo $date($disposal['EventDate']); ?> (<?php echo esc($disposal['DisposalType']); ?>), proceeds <?php echo $money($disposal['Amount']); ?></td></tr>
								<?php } ?>
							</table>
						</div>
					</div>

					<?php if(!empty($asset['IsCWIP'])){ ?>
					<div class="callout callout-warning">
						<p>This asset is <b>capital work in progress</b>: it is not depreciated and shows under CWIP in the fixed asset schedule. Put it to use to start depreciation.</p>
						<form method="post" action="<?php echo base_url('asset-capitalise/'.$id); ?>" class="form-inline">
							<label for="cap-date">Date put to use</label>
							<input type="date" name="PutToUseDate" id="cap-date" class="form-control" min="<?php echo esc($asset['InvoiceDate']); ?>" max="<?php echo date('Y-m-d'); ?>" required>
							<button type="submit" class="btn btn-success">Capitalise</button>
						</form>
					</div>
					<?php } ?>

					<?php if($is_book && !empty($ledger)){ ?>
					<h4>Book depreciation, year by year</h4>
					<div class="table-responsive">
						<table class="table table-bordered table-condensed table-striped">
							<thead><tr><th>Financial year</th><th class="text-right">Gross block</th><th class="text-right">Additions / revaluation</th><th class="text-right">Depreciation</th><th class="text-right">Impairment</th><th class="text-right">Acc. depreciation</th><th class="text-right">Net block 1 April</th><th class="text-right">Net block 31 March</th><th>Notes</th></tr></thead>
							<tbody>
								<?php foreach($ledger as $r){ ?>
								<tr class="<?php echo($r['fy_start'] === $current_fy)?'info':''; ?>">
									<td><?php echo esc($r['fy']); ?><?php echo($r['fy_start'] === $current_fy)?' <small class="text-muted">(current)</small>':''; ?></td>
									<td class="text-right"><?php echo $num($r['gross_close']); ?></td>
									<td class="text-right"><?php echo $num($r['additions'] + $r['revaluation']); ?></td>
									<td class="text-right"><?php echo $num($r['dep_charge']); ?></td>
									<td class="text-right"><?php echo $num($r['impairment']); ?></td>
									<td class="text-right"><?php echo $num($r['dep_close']); ?></td>
									<td class="text-right"><?php echo $num($r['nbv_open']); ?></td>
									<td class="text-right"><?php echo $num($r['nbv_close']); ?></td>
									<td><small class="text-muted"><?php echo esc(implode('; ',$r['notes'])); ?></small>
										<?php if(!empty($r['disposal'])){ $d = $r['disposal']; ?><br><small><b>Disposal:</b> proceeds <?php echo $num($d['proceeds']); ?>, net block <?php echo $num($d['nbv']); ?>, <?php echo($d['profit_loss'] < 0)?'loss':'profit'; ?> <?php echo $num(abs($d['profit_loss'])); ?></small><?php } ?></td>
								</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
					<?php }elseif($is_book && empty($asset['IsCWIP'])){ ?>
					<p class="text-muted">No depreciation schedule: check the cost, the date put to use and the useful life.</p>
					<?php } ?>

					<?php if(!$is_book && !empty($block_rows)){ ?>
					<h4>Tax depreciation: the block this asset sits in</h4>
					<p class="text-muted">Income tax depreciation is worked on the whole block (<?php echo esc(\App\Libraries\Tax_refs::short('wdv_block')); ?>), not asset by asset. The block holds all assets under this class at <?php echo esc($asset['DepreciationPercentage']); ?>%.</p>
					<div class="table-responsive">
						<table class="table table-bordered table-condensed table-striped">
							<thead><tr><th>Financial year</th><th class="text-right">WDV 1 April</th><th class="text-right">Additions</th><th class="text-right">Sale proceeds</th><th class="text-right">Depreciation</th><th class="text-right">WDV 31 March</th><th>Notes</th></tr></thead>
							<tbody>
								<?php foreach($block_rows as $fy => $b){ ?>
								<tr class="<?php echo($fy === $current_fy)?'info':''; ?>">
									<td><a href="<?php echo base_url('tax-depreciation?fy='.(int)$fy); ?>"><?php echo esc($fy_label($fy)); ?></a></td>
									<td class="text-right"><?php echo $num($b['opening']); ?></td>
									<td class="text-right"><?php echo $num($b['add_full'] + $b['add_half']); ?></td>
									<td class="text-right"><?php echo $num($b['proceeds']); ?></td>
									<td class="text-right"><?php echo $num($b['depreciation']); ?></td>
									<td class="text-right"><?php echo $num($b['closing']); ?></td>
									<td><small class="text-muted"><?php echo esc(implode('; ',$b['notes'])); ?></small></td>
								</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
					<?php if(!empty($tax_schedule)){ ?>
					<details>
						<summary class="text-muted">This asset's own indicative share (as if it were alone in the block, no events)</summary>
						<table class="table table-bordered table-condensed" style="max-width:640px">
							<thead><tr><th>Financial year</th><th class="text-right">Depreciation</th><th class="text-right">Additional</th><th class="text-right">Closing value</th></tr></thead>
							<tbody>
								<?php foreach($tax_schedule as $r){ ?>
								<tr><td><?php echo esc($r['fy']); ?><?php echo !empty($r['note']) ? '<br><small class="text-muted">'.esc($r['note']).'</small>' : ''; ?></td><td class="text-right"><?php echo $num($r['depreciation']); ?></td><td class="text-right"><?php echo $num($r['additional']); ?></td><td class="text-right"><?php echo $num($r['closing']); ?></td></tr>
								<?php } ?>
							</tbody>
						</table>
					</details>
					<?php } ?>
					<?php } ?>

					<h4>What has happened to this asset</h4>
					<?php if(empty($events)){ ?>
						<p class="text-muted">Nothing yet beyond the purchase.</p>
					<?php }else{ ?>
					<div class="table-responsive">
						<table class="table table-bordered table-condensed">
							<thead><tr><th>Date</th><th>Event</th><th class="text-right">Amount</th><th>Details</th><th></th></tr></thead>
							<tbody>
								<?php $types = \App\Libraries\Asset_engine::eventTypes(); foreach($events as $e){ ?>
								<tr>
									<td><?php echo $date($e['EventDate']); ?></td>
									<td><?php echo esc($types[$e['EventType']] ?? $e['EventType']); ?><?php echo !empty($e['PairEventID']) ? ' <small class="text-muted" title="Also entered on the linked asset">&harr;</small>' : ''; ?></td>
									<td class="text-right"><?php echo $num($e['Amount']); ?></td>
									<td><small>
										<?php
										$bits = [];
										if(!empty($e['DisposalType'])){ $bits[] = esc($e['DisposalType']); }
										if(!empty($e['Party'])){ $bits[] = 'to/from '.esc($e['Party']); }
										if($e['NewLife'] !== null){ $bits[] = 'life '.esc($e['NewLife']).' yrs'; }
										if($e['NewResidualAmount'] !== null){ $bits[] = 'residual '.$num($e['NewResidualAmount']); }
										if(!empty($e['NewMethodID'])){ $bits[] = ((int)$e['NewMethodID'] === 2) ? 'WDV' : 'SLM'; }
										if((float)$e['CashPaid'] > 0){ $bits[] = 'cash '.$num($e['CashPaid']); }
										if((float)$e['ExpensesOnSale'] > 0){ $bits[] = 'expenses '.$num($e['ExpensesOnSale']); }
										if(!empty($e['Reference'])){ $bits[] = 'ref '.esc($e['Reference']); }
										if(!empty($e['Remarks'])){ $bits[] = esc($e['Remarks']); }
										echo implode(' &middot; ',$bits);
										?></small></td>
									<td class="text-right">
										<?php if($is_admin){ ?>
										<form method="post" action="<?php echo base_url('delete-asset-event/'.(int)$e['EventID']); ?>" onsubmit="return confirm('Delete this entry<?php echo !empty($e['PairEventID']) ? ' and its mirror on the linked asset' : ''; ?>? The depreciation will be recomputed without it.');" style="display:inline">
											<button type="submit" class="btn btn-danger btn-xs" title="delete"><i class="fa fa-trash"></i></button>
										</form>
										<?php } ?>
									</td>
								</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
					<?php } ?>

					<?php if(empty($disposal) && empty($asset['IsCWIP'])){ ?>
					<div class="panel panel-default">
						<div class="panel-heading"><b>Record an entry</b></div>
						<div class="panel-body">
							<form method="post" action="<?php echo base_url('asset-event/'.$id); ?>" id="asset-event-form" data-is_book="<?php echo $is_book ? 1 : 0; ?>">
								<div class="row">
									<div class="col-md-4">
										<div class="form-group">
											<label for="EventType">What happened</label>
											<select name="EventType" id="EventType" class="form-control" required>
												<option value="">Select</option>
												<?php foreach($event_types as $v => $label){ ?><option value="<?php echo esc($v); ?>"><?php echo esc($label); ?></option><?php } ?>
											</select>
										</div>
									</div>
									<div class="col-md-3">
										<div class="form-group">
											<label for="EventDate">Date</label>
											<input type="date" name="EventDate" id="EventDate" class="form-control" max="<?php echo date('Y-m-d'); ?>" required>
										</div>
									</div>
									<div class="col-md-3 ev-field" data-ev="Capex Revaluation Impairment ImpairmentReversal OpeningBalance Disposal">
										<div class="form-group">
											<label for="ev-amount" id="ev-amount-label">Amount</label>
											<input type="text" name="Amount" id="ev-amount" class="form-control" autocomplete="off">
											<span class="help-block" id="ev-amount-help"></span>
										</div>
									</div>
								</div>
								<div class="row">
									<div class="col-md-3 ev-field" data-ev="Disposal">
										<div class="form-group"><label for="DisposalType">How</label>
											<select name="DisposalType" id="DisposalType" class="form-control">
												<?php foreach(['Sale' => 'Sale','Scrap' => 'Scrapped (scrap value as proceeds)','WriteOff' => 'Written off','Transfer' => 'Transferred','LostOrStolen' => 'Lost or stolen'] as $v => $label){ ?><option value="<?php echo $v; ?>"><?php echo esc($label); ?></option><?php } ?>
											</select></div>
									</div>
									<div class="col-md-3 ev-field" data-ev="Disposal">
										<div class="form-group"><label for="ExpensesOnSale">Expenses on sale</label><input type="text" name="ExpensesOnSale" id="ExpensesOnSale" class="form-control" placeholder="0"></div>
									</div>
									<div class="col-md-3 ev-field" data-ev="Disposal Capex">
										<div class="form-group"><label for="Party">Buyer / seller</label><input type="text" name="Party" id="Party" class="form-control" maxlength="150"></div>
									</div>
									<?php if(!$is_book){ ?>
									<div class="col-md-3 ev-field" data-ev="Capex">
										<div class="form-group"><label for="CashPaid">Paid in cash</label><input type="text" name="CashPaid" id="CashPaid" class="form-control" placeholder="0"><span class="help-block">Above Rs 10,000 is excluded from tax cost.</span></div>
									</div>
									<?php } ?>
									<?php if($is_book){ ?>
									<div class="col-md-3 ev-field" data-ev="Capex Revaluation LifeRevision OpeningBalance">
										<div class="form-group"><label for="NewLife">Remaining useful life (years)</label><input type="text" name="NewLife" id="NewLife" class="form-control" placeholder="keep current"><span class="help-block" id="ev-life-help">Leave blank to carry on with the remaining life.</span></div>
									</div>
									<div class="col-md-3 ev-field" data-ev="LifeRevision OpeningBalance">
										<div class="form-group"><label for="NewResidualAmount">Residual value (amount)</label><input type="text" name="NewResidualAmount" id="NewResidualAmount" class="form-control" placeholder="keep current"></div>
									</div>
									<div class="col-md-3 ev-field" data-ev="LifeRevision OpeningBalance">
										<div class="form-group"><label for="NewMethodID">Method</label>
											<select name="NewMethodID" id="NewMethodID" class="form-control"><option value="">keep current</option>
												<?php foreach($asset_depreciation_methods as $m){ ?><option value="<?php echo (int)$m['AssetDepreciationMethodID']; ?>"><?php echo esc($m['AssetDepreciationMethod']); ?></option><?php } ?>
											</select></div>
									</div>
									<?php } ?>
									<div class="col-md-3 ev-field" data-ev="Capex Revaluation Impairment ImpairmentReversal LifeRevision OpeningBalance Disposal">
										<div class="form-group"><label for="Reference">Reference</label><input type="text" name="Reference" id="Reference" class="form-control" maxlength="100" placeholder="invoice / valuer report / board resolution"></div>
									</div>
								</div>
								<div class="form-group ev-field" data-ev="Capex Revaluation Impairment ImpairmentReversal LifeRevision OpeningBalance Disposal">
									<label for="Remarks">Remarks</label>
									<textarea name="Remarks" id="Remarks" class="form-control" rows="2"></textarea>
								</div>
								<div class="callout callout-info ev-help" id="ev-help" style="display:none"></div>
								<?php if(!empty($asset['LinkedAssetID'])){ ?><p class="text-muted">Additions and disposals are also entered on the linked <?php echo $is_book ? 'tax' : 'book'; ?> asset.</p><?php } ?>
								<button type="submit" class="btn btn-success">Save entry</button>
							</form>
						</div>
					</div>
					<?php } ?>

					<h4>Physical verification</h4>
					<?php if(!empty($verifications)){ ?>
					<div class="table-responsive">
						<table class="table table-bordered table-condensed">
							<thead><tr><th>Date</th><th>Verified by</th><th>Outcome</th><th>Location seen</th><th>Remarks</th><th></th></tr></thead>
							<tbody>
								<?php foreach($verifications as $v){ ?>
								<tr>
									<td><?php echo $date($v['VerifiedOn']); ?></td><td><?php echo esc($v['VerifiedBy']); ?></td><td><?php echo esc($v['Outcome']); ?></td><td><?php echo esc($v['LocationSeen']); ?></td><td><?php echo esc($v['Remarks']); ?></td>
									<td class="text-right"><?php if($is_admin){ ?>
										<form method="post" action="<?php echo base_url('delete-asset-verification/'.(int)$v['VerificationID']); ?>" onsubmit="return confirm('Delete this verification?');" style="display:inline"><input type="hidden" name="asset" value="<?php echo $id; ?>"><button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button></form>
									<?php } ?></td>
								</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
					<?php }else{ ?>
					<p class="text-muted">Never verified.</p>
					<?php } ?>
					<form method="post" action="<?php echo base_url('asset-verify/'.$id); ?>" class="form-inline">
						<input type="date" name="VerifiedOn" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" class="form-control input-sm" required>
						<input type="text" name="VerifiedBy" placeholder="Verified by" class="form-control input-sm" maxlength="100" required>
						<select name="Outcome" class="form-control input-sm"><?php foreach(['Found','Missing','Damaged','Idle','Obsolete'] as $o){ ?><option value="<?php echo $o; ?>"><?php echo $o; ?></option><?php } ?></select>
						<input type="text" name="LocationSeen" placeholder="Location seen" class="form-control input-sm" maxlength="255">
						<input type="text" name="Remarks" placeholder="Remarks" class="form-control input-sm" maxlength="500">
						<button type="submit" class="btn btn-success btn-sm">Record verification</button>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
