<?php
$num = function($v){ return esc(inr_format($v, 2, false)); };
$fy_label = \App\Libraries\Depreciation::fyLabel($fy);
?>
<div class="tax-depreciation-page asset-page">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-success">
				<?php echo view('\Modules\Finance\Views\asset_report_nav',['title' => 'Tax Depreciation','subtitle' => 'Income Tax Act, block of assets: FY '.$fy_label.' (AY '.((int)$fy + 1).'-'.substr((string)((int)$fy + 2),2).')','current' => 'tax-depreciation','fy' => $fy,'fy_options' => $fy_options,'export' => true]); ?>
				<div class="box-body">
					<?php if($settings['TaxRegime'] !== 'Normal'){ ?>
					<div class="callout callout-info"><p>Tax regime: <b>section <?php echo esc($settings['TaxRegime']); ?></b><?php echo !empty($regime_from) ? ' from FY '.esc(\App\Libraries\Depreciation::fyLabel($regime_from)) : ''; ?>. Additional depreciation is not claimed from that year<?php echo empty($regime_from) ? ' (no start year is set, so it applies to every year)' : ''; ?>. Change this in <a href="<?php echo base_url('asset-settings'); ?>">asset settings</a>.</p></div>
					<?php } ?>

					<?php if(empty($lines)){ ?>
						<p class="text-muted">There are no assets under the Income Tax Act in FY <?php echo esc($fy_label); ?>. Enter assets with "Depreciation under: Income Tax Act" (or add the matching entry to a Companies Act asset).</p>
					<?php }else{ ?>
					<div class="table-responsive">
						<table class="table table-bordered table-striped table-condensed">
							<thead>
								<tr>
									<th rowspan="2">Block of assets</th>
									<th rowspan="2" class="text-right">Rate</th>
									<th rowspan="2" class="text-right">WDV on 1 April</th>
									<th colspan="2" class="text-center">Additions</th>
									<th colspan="2" class="text-center">Sale proceeds</th>
									<th colspan="2" class="text-center">Depreciation on</th>
									<th colspan="3" class="text-center">Depreciation (block)</th>
									<th rowspan="2" class="text-right">Disallowed: personal use</th>
									<th rowspan="2" class="text-right">Allowable</th>
									<th rowspan="2" class="text-right">WDV on 31 March</th>
								</tr>
								<tr>
									<th class="text-right">180 days or more</th><th class="text-right">Under 180 days</th>
									<th class="text-right">Out of full-rate part</th><th class="text-right">Out of half-rate part</th>
									<th class="text-right">Full rate</th><th class="text-right">Half rate</th>
									<th class="text-right">Normal</th><th class="text-right">Additional</th><th class="text-right">Total</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach($lines as $l){ ?>
								<tr>
									<td><?php echo esc($l['class']); ?>
										<br><small class="text-muted"><?php echo (int)$l['assets']; ?> asset(s) at year end<?php
											$ns = []; foreach($l['asset_ids'] as $aid){ $ns[] = '<a href="'.base_url('asset/'.(int)$aid).'">'.esc($asset_names[$aid] ?? ('#'.$aid)).'</a>'; }
											echo !empty($ns) ? ': '.implode(', ',$ns) : ''; ?></small>
										<?php foreach($l['notes'] as $n){ echo '<br><small class="text-warning">'.esc($n).'</small>'; } ?>
									</td>
									<td class="text-right"><?php echo esc(rtrim(rtrim(number_format($l['rate'],2,'.',''),'0'),'.')); ?>%</td>
									<td class="text-right"><?php echo $num($l['opening']); ?></td>
									<td class="text-right"><?php echo $num($l['add_full']); ?></td>
									<td class="text-right"><?php echo $num($l['add_half']); ?></td>
									<td class="text-right"><?php echo $num($l['sale_full']); ?></td>
									<td class="text-right"><?php echo $num($l['sale_half']); ?></td>
									<td class="text-right"><?php echo $num($l['base_full']); ?></td>
									<td class="text-right"><?php echo $num($l['base_half']); ?></td>
									<td class="text-right"><?php echo $num($l['dep_full'] + $l['dep_half']); ?></td>
									<td class="text-right"><?php echo $num($l['additional']); ?></td>
									<td class="text-right"><b><?php echo $num($l['depreciation']); ?></b></td>
									<td class="text-right"><?php echo $num($l['personal_disallowed']); ?></td>
									<td class="text-right"><b><?php echo $num($l['allowable']); ?></b></td>
									<td class="text-right"><?php echo $num($l['closing']); ?></td>
								</tr>
								<?php } ?>
								<tr>
									<th colspan="2" class="text-right">Total</th>
									<th class="text-right"><?php echo $num($totals['opening']); ?></th>
									<th class="text-right"><?php echo $num($totals['add_full']); ?></th>
									<th class="text-right"><?php echo $num($totals['add_half']); ?></th>
									<th class="text-right"><?php echo $num($totals['sale_full']); ?></th>
									<th class="text-right"><?php echo $num($totals['sale_half']); ?></th>
									<th class="text-right"><?php echo $num($totals['base_full']); ?></th>
									<th class="text-right"><?php echo $num($totals['base_half']); ?></th>
									<th class="text-right"><?php echo $num($totals['dep_full'] + $totals['dep_half']); ?></th>
									<th class="text-right"><?php echo $num($totals['additional']); ?></th>
									<th class="text-right"><?php echo $num($totals['depreciation']); ?></th>
									<th class="text-right"><?php echo $num($totals['personal_disallowed']); ?></th>
									<th class="text-right"><?php echo $num($totals['allowable']); ?></th>
									<th class="text-right"><?php echo $num($totals['closing']); ?></th>
								</tr>
							</tbody>
						</table>
					</div>

					<?php
					$has_gain = false;
					foreach($lines as $l){ if($l['deemed_gain'] != 0 || $l['gain_loss'] != 0 || !empty($l['disposed'])){ $has_gain = true; } }
					if($has_gain){ ?>
					<h4>Sale of assets: capital gains (deemed short-term)</h4>
					<div class="table-responsive">
						<table class="table table-bordered table-condensed" style="max-width:900px">
							<thead><tr><th>Block</th><th class="text-right">Sale proceeds</th><th class="text-right">Expenses on transfer</th><th class="text-right">Excess of sale over block (gain)</th><th class="text-right">Block ceased: gain / (loss)</th></tr></thead>
							<tbody>
								<?php foreach($lines as $l){ if(empty($l['disposed']) && $l['deemed_gain'] == 0 && $l['gain_loss'] == 0){ continue; } ?>
								<tr>
									<td><?php echo esc($l['name']); ?></td>
									<td class="text-right"><?php echo $num($l['proceeds']); ?></td>
									<td class="text-right"><?php echo $num($l['expenses']); ?></td>
									<td class="text-right"><?php echo $num($l['deemed_gain']); ?></td>
									<td class="text-right"><?php echo $num($l['gain_loss']); ?></td>
								</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
					<?php } ?>
					<?php } ?>

					<h4>Unabsorbed depreciation carried forward</h4>
					<?php
					$cur = $tax_years[$fy] ?? null;
					$is_first = ($first_entered === null || $fy <= $first_entered);
					?>
					<p class="text-muted">Depreciation that the year's income cannot absorb is carried forward without time limit and added to the next year's depreciation. Enter the figures from your computation of income: the books cannot know them. Order of set-off: this year's depreciation, then business losses of earlier years, then brought-forward unabsorbed depreciation (<?php echo esc(\App\Libraries\Tax_refs::short('unabsorbed')); ?>; business loss first: <?php echo esc(\App\Libraries\Tax_refs::short('business_loss')); ?>). The 1961 Act let the carried-forward amount be set off against income of any head except salary; the 2025 Act's wording speaks of the profits and gains of the year, so if unsure enter the business profits.</p>
					<form method="post" action="<?php echo base_url('tax-depreciation-income'); ?>" class="form-inline">
						<input type="hidden" name="fy" value="<?php echo (int)$fy; ?>">
						<div class="form-group">
							<label for="IncomeBeforeDepreciation">Income before depreciation, FY <?php echo esc($fy_label); ?></label>
							<input type="text" name="IncomeBeforeDepreciation" id="IncomeBeforeDepreciation" value="<?php echo $cur ? esc($cur['income']) : ''; ?>" class="form-control" placeholder="all heads except salary; negative for a loss">
						</div>
						<div class="form-group">
							<label for="LossSetOff">Earlier business losses set off</label>
							<input type="text" name="LossSetOff" id="LossSetOff" value="<?php echo $cur ? esc($cur['loss']) : ''; ?>" class="form-control" placeholder="0">
						</div>
						<?php if(!empty($regime_from) && (int)$fy === (int)$regime_from){ ?>
						<div class="form-group">
							<label for="OpeningAdditionalPart">Of the b/f unabsorbed depreciation: due to additional depreciation</label>
							<input type="text" name="OpeningAdditionalPart" id="OpeningAdditionalPart" value="<?php echo $cur ? esc($cur['additional']) : ''; ?>" class="form-control" placeholder="0 (see Schedule UD of the last normal-regime return)">
						</div>
						<?php } ?>
						<?php if($is_first){ ?>
						<div class="form-group">
							<label for="OpeningUnabsorbed">Unabsorbed depreciation brought forward</label>
							<input type="text" name="OpeningUnabsorbed" id="OpeningUnabsorbed" value="<?php echo $cur ? esc($cur['opening']) : ''; ?>" class="form-control" placeholder="0">
						</div>
						<?php } ?>
						<button type="submit" class="btn btn-success">Save</button>
						<?php if($cur){ ?><button type="submit" name="Delete" value="1" class="btn btn-default" onclick="return confirm('Clear the figures for this year? Later years of the carry-forward will need re-entering.');">Clear</button><?php } ?>
					</form>
					<?php if(!empty($absorption)){ ?>
					<div class="table-responsive" style="margin-top:15px">
						<table class="table table-bordered table-condensed">
							<thead>
								<tr>
									<th>Financial year</th><th class="text-right">Income before depreciation</th><th class="text-right">Depreciation allowable</th>
									<th class="text-right">Absorbed this year</th><th class="text-right">Earlier losses set off</th>
									<th class="text-right">B/f unabsorbed</th><th class="text-right">Forfeited (115BAA / 115BAB)</th><th class="text-right">B/f absorbed</th><th class="text-right">Carried forward</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach($absorption as $a){ ?>
								<tr class="<?php echo($a['fy_start'] === (int)$fy)?'info':''; ?>">
									<td><?php echo esc($a['fy']); ?></td>
									<?php if($a['entered'] && $a['closing'] !== null){ ?>
									<td class="text-right"><?php echo $num($a['income']); ?></td>
									<td class="text-right"><?php echo $num($a['depreciation']); ?></td>
									<td class="text-right"><?php echo $num($a['absorbed_current']); ?></td>
									<td class="text-right"><?php echo $num($a['loss']); ?></td>
									<td class="text-right"><?php echo $num($a['opening']); ?></td>
									<td class="text-right"><?php echo($a['forfeited'] > 0) ? '<span class="text-red">'.$num($a['forfeited']).'</span>' : $num(0); ?></td>
									<td class="text-right"><?php echo $num($a['absorbed_bf']); ?></td>
									<td class="text-right"><b><?php echo $num($a['closing']); ?></b></td>
									<?php }else{ ?>
									<td colspan="8" class="text-warning"><?php echo esc($a['note']); ?> <small>Depreciation allowable: <?php echo $num($a['depreciation']); ?></small></td>
									<?php } ?>
								</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
					<?php
					$forfeited_total = 0; foreach($absorption as $a){ $forfeited_total += $a['forfeited']; }
					if($forfeited_total > 0){ ?>
					<div class="callout callout-warning">
						<p>Opting into section <?php echo esc($settings['TaxRegime']); ?> forfeited <b><?php echo esc(inr_format($forfeited_total)); ?></b> of unabsorbed additional depreciation: it can never be set off (<?php echo esc(\App\Libraries\Tax_refs::short('regime_forfeit')); ?>; additional depreciation is excluded by <?php echo esc(\App\Libraries\Tax_refs::short('regime_excluded')); ?>).
						<?php if($addback_allowed){ ?>The proviso to section 115BAA(3) of the 1961 Act adds the corresponding amount to the written down value of the block it belongs to on 1 April 2019. Assign it to blocks below.
						<?php }else{ ?>The WDV add-back was a transitional rule of the 1961 Act (proviso to section 115BAA(3)) tied to the option exercised for FY 2019-20 (AY 2020-21); section 200 of the 2025 Act has no such provision, and for an option taken later, commentary on CBDT Circular 29/2019 indicates no add-back is allowed, so the amount is simply lost. Confirm with your tax adviser.<?php } ?></p>
					</div>
					<?php if($addback_allowed && !empty($addback_blocks)){
						$assigned = array_sum($addback_values); ?>
					<form method="post" action="<?php echo base_url('tax-depreciation-addback'); ?>">
						<input type="hidden" name="fy" value="<?php echo (int)$fy; ?>">
						<table class="table table-bordered table-condensed" style="max-width:640px">
							<thead><tr><th>Block</th><th class="text-right">WDV add-back (1 April 2019)</th></tr></thead>
							<tbody>
								<?php foreach($addback_blocks as $bk => $bl){ ?>
								<tr><td><?php echo esc($bl['name']); ?></td><td><input type="text" name="AddBack[<?php echo esc($bk); ?>]" value="<?php echo isset($addback_values[$bk]) ? esc($addback_values[$bk]) : ''; ?>" class="form-control input-sm text-right" placeholder="0"></td></tr>
								<?php } ?>
								<tr><th class="text-right">Forfeited, to be assigned: <?php echo $num($forfeited_total); ?> (assigned so far: <?php echo $num($assigned); ?>)</th><td><button type="submit" class="btn btn-success btn-sm">Save add-back</button></td></tr>
							</tbody>
						</table>
					</form>
					<?php } ?>
					<?php }elseif($settings['TaxRegime'] !== 'Normal' && !empty($regime_from)){ ?>
					<p class="text-muted">Concessional regime from FY <?php echo esc(\App\Libraries\Depreciation::fyLabel($regime_from)); ?>. Enter the share of the brought-forward unabsorbed depreciation that came from additional depreciation on that year's row to apply the forfeiture.</p>
					<?php } ?>
					<?php } ?>

					<p class="text-muted"><b>Sections</b> (Income-tax Act, 2025; the 1961 Act in brackets): block rate <?php echo esc(\App\Libraries\Tax_refs::short('block_rate')); ?>; half rate under 180 days <?php echo esc(\App\Libraries\Tax_refs::short('half_rate')); ?>; additional depreciation <?php echo esc(\App\Libraries\Tax_refs::short('additional')); ?>; personal use <?php echo esc(\App\Libraries\Tax_refs::short('personal_use')); ?>; actual cost, GST credit and cash payments <?php echo esc(\App\Libraries\Tax_refs::short('actual_cost')); ?> and <?php echo esc(\App\Libraries\Tax_refs::short('cash_payment')); ?>; written down value of the block <?php echo esc(\App\Libraries\Tax_refs::short('wdv_block')); ?>; capital gain on sale of a block <?php echo esc(\App\Libraries\Tax_refs::short('block_sale_gain')); ?>; concessional regimes <?php echo esc(\App\Libraries\Tax_refs::short('regime_baa')); ?> and <?php echo esc(\App\Libraries\Tax_refs::short('regime_bab')); ?>.</p>
					<p class="text-muted">
						Layout follows ITR Schedule DPM / DOA / DEP / DCG and Form 3CD clause 18. Rules applied: sale proceeds reduce the block; if they exceed the block (opening WDV plus additions) the excess is a short-term capital gain and the block is nil;
						when the last asset of a block is sold, what is left is a short-term capital loss and no depreciation is allowed; assets used for under 180 days (to 31 March) get half the rate; cash payments above Rs 10,000 are not part of cost;
						GST you claim as input credit is not part of cost (enter the cost without it); depreciation on the personal-use share of an asset (set on the asset) is disallowed, while the block still reduces by the full depreciation. Confirm the rates and the regime against the current Income-tax Rules before filing.
					</p>
				</div>
			</div>
		</div>
	</div>
</div>
