<div class="asset-verification-page asset-page">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<?php echo view('\Modules\Finance\Views\asset_report_nav',['title' => 'Physical Verification','subtitle' => 'Fixed asset register check (CARO 2020, clause 3(i)(b))','current' => 'asset-verification']); ?>
				<div class="box-body">
					<?php
					$due = 0; foreach($lines as $l){ if($l['Due']){ $due++; } }
					?>
					<p>
						<b><?php echo (int)$due; ?></b> of <?php echo count($lines); ?> asset(s) are due for verification (not verified in the last <?php echo (int)$months; ?> months).
						<a href="<?php echo base_url('asset-verification?export=csv'); ?>" class="btn btn-default btn-xs"><i class="fa fa-download"></i> CSV</a>
					</p>
					<div class="table-responsive">
						<table class="table table-bordered table-striped table-condensed">
							<thead><tr><th>Asset</th><th>Location / custodian</th><th>Last verified</th><th>Outcome</th><th>Verify now</th></tr></thead>
							<tbody>
								<?php foreach($lines as $l){ ?>
								<tr class="<?php echo $l['Due'] ? 'warning' : ''; ?>">
									<td><a href="<?php echo base_url('asset/'.(int)$l['AssetID']); ?>"><?php echo esc($l['AssetName']); ?></a> <small class="text-muted"><?php echo esc($l['AssetCode']); ?></small>
										<?php echo !empty($l['SerialNumber']) ? '<br><small class="text-muted">S/N '.esc($l['SerialNumber']).'</small>' : ''; ?></td>
									<td><?php echo esc($l['AssetLocation']); ?><?php echo !empty($l['Custodian']) ? '<br><small class="text-muted">'.esc($l['Custodian']).'</small>' : ''; ?></td>
									<td><?php echo !empty($l['Last']) ? esc(date('d-m-Y',strtotime($l['Last']['VerifiedOn']))).'<br><small class="text-muted">by '.esc($l['Last']['VerifiedBy']).'</small>' : '<span class="text-red">never</span>'; ?></td>
									<td><?php echo !empty($l['Last']) ? esc($l['Last']['Outcome']) : ''; ?></td>
									<td>
										<form method="post" action="<?php echo base_url('asset-verify/'.(int)$l['AssetID']); ?>" class="form-inline">
											<input type="hidden" name="Back" value="report">
											<input type="date" name="VerifiedOn" value="<?php echo esc($today); ?>" max="<?php echo esc($today); ?>" class="form-control input-sm" required>
											<input type="text" name="VerifiedBy" placeholder="Verified by" class="form-control input-sm" maxlength="100" required>
											<select name="Outcome" class="form-control input-sm">
												<?php foreach(['Found','Missing','Damaged','Idle','Obsolete'] as $o){ ?><option value="<?php echo $o; ?>"><?php echo $o; ?></option><?php } ?>
											</select>
											<button type="submit" class="btn btn-success btn-sm">Save</button>
										</form>
									</td>
								</tr>
								<?php } ?>
								<?php if(empty($lines)){ ?><tr><td colspan="5" class="text-muted">No assets to verify.</td></tr><?php } ?>
							</tbody>
						</table>
					</div>
					<p class="text-muted">An asset appears once (on its Companies Act entry). Assets that are disposed of or still capital work in progress are left out. An asset marked Missing, Damaged or Obsolete should be followed by an impairment or disposal entry on its card. The frequency is set in <a href="<?php echo base_url('asset-settings'); ?>">asset settings</a>.</p>
				</div>
			</div>
		</div>
	</div>
</div>
