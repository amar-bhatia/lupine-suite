<div class="asset-settings-page asset-page">
	<div class="row">
		<div class="col-md-8">
			<div class="box box-success">
				<?php echo view('\Modules\Finance\Views\asset_report_nav',['title' => 'Asset Settings','subtitle' => 'Choices that change the depreciation figures','current' => 'asset-settings']); ?>
				<form method="post" action="<?php echo base_url('asset-settings'); ?>">
					<div class="box-body">
						<div class="form-group">
							<label for="TaxRegime">Income tax regime of the company</label>
							<select name="TaxRegime" id="TaxRegime" class="form-control" <?php echo $is_admin ? '' : 'disabled'; ?>>
								<?php foreach(['Normal' => 'Normal provisions (additional depreciation allowed)','115BAA' => 'Section 200 of the 2025 Act / 115BAA (concessional rate: no additional depreciation)','115BAB' => 'Section 201 of the 2025 Act / 115BAB (new manufacturing companies: no additional depreciation)'] as $v => $label){ ?>
								<option value="<?php echo $v; ?>" <?php echo($settings['TaxRegime'] === $v)?'selected':''; ?>><?php echo esc($label); ?></option>
								<?php } ?>
							</select>
							<span class="help-block">Under the concessional regimes the extra first-year ("additional") depreciation on new plant and machinery is not allowed. Regular depreciation is. Changing this re-computes every year of the tax block statement. The option, once exercised, cannot be withdrawn (section 200(6) of the 2025 Act), so change it only to correct a mistake.</span>
						</div>
						<div class="form-group">
							<label for="RegimeFromFY">Concessional regime applies from</label>
							<select name="RegimeFromFY" id="RegimeFromFY" class="form-control" <?php echo $is_admin ? '' : 'disabled'; ?>>
								<option value="">Not applicable (normal provisions)</option>
								<?php for($y = (int)date('Y') + 1; $y >= 2019; $y--){ ?>
								<option value="<?php echo $y; ?>" <?php echo((string)$settings['RegimeFromFY'] === (string)$y)?'selected':''; ?>>FY <?php echo $y.'-'.substr((string)($y + 1),2); ?> (April <?php echo $y; ?>)</option>
								<?php } ?>
							</select>
							<span class="help-block">The first financial year the company is taxed under section 115BAA / 115BAB. Earlier years are worked under the normal provisions, with additional depreciation. Required when a concessional regime is chosen above.</span>
						</div>
						<div class="form-group">
							<label for="DeferredTaxRate">Deferred tax rate</label>
							<div class="input-group"><input type="text" name="DeferredTaxRate" id="DeferredTaxRate" value="<?php echo esc($settings['DeferredTaxRate']); ?>" class="form-control" <?php echo $is_admin ? '' : 'disabled'; ?>><span class="input-group-addon">%</span></div>
							<span class="help-block">The tax rate you expect to apply when the timing difference reverses (basic rate plus surcharge and cess). 25.17% suits a company under section 115BAA with the 10% surcharge.</span>
						</div>
						<div class="form-group">
							<label for="LowValueLimit">Low-value assets written off in the year of purchase</label>
							<div class="input-group"><span class="input-group-addon"><i class="fa fa-inr"></i></span><input type="text" name="LowValueLimit" id="LowValueLimit" value="<?php echo esc($settings['LowValueLimit']); ?>" class="form-control" <?php echo $is_admin ? '' : 'disabled'; ?>></div>
							<span class="help-block">Companies Act books only. An asset costing up to this amount is depreciated fully in the year it is put to use, as an immateriality policy (many companies use Rs 5,000). 0 switches it off. It does not apply to the Income Tax Act: those assets stay in their block.</span>
						</div>
						<div class="form-group">
							<label for="VerificationMonths">Physical verification every</label>
							<div class="input-group"><input type="text" name="VerificationMonths" id="VerificationMonths" value="<?php echo esc($settings['VerificationMonths']); ?>" class="form-control" <?php echo $is_admin ? '' : 'disabled'; ?>><span class="input-group-addon">months</span></div>
							<span class="help-block">An asset not verified within this many months shows as due.</span>
						</div>
					</div>
					<?php if($is_admin){ ?>
					<div class="box-footer"><button type="submit" class="btn btn-success pull-right">Save</button></div>
					<?php }else{ ?>
					<div class="box-footer"><span class="text-muted">Only an admin can change these settings.</span></div>
					<?php } ?>
				</form>
			</div>
		</div>
	</div>
</div>
