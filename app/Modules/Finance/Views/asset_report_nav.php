<?php
/* Title row shared by the asset reports: financial year picker, CSV, and links to the sibling reports.
   in: $title, $subtitle, $current (page slug), $fy, $fy_options (optional), $export (bool) */
$fy_label = function($y){ return $y.'-'.substr((string)($y + 1), 2); };
$pages = [
	'depreciation-register' => 'Depreciation Register',
	'fixed-asset-schedule' => 'Fixed Asset Schedule (Sch. III)',
	'tax-depreciation' => 'Tax Depreciation (Blocks)',
	'asset-verification' => 'Physical Verification',
	'asset-settings' => 'Settings',
];
?>
<div class="box-header with-border">
	<h3 class="box-title pull-left"><?php echo esc($title); ?> <small><?php echo esc($subtitle ?? ''); ?></small></h3>
	<?php if(!empty($fy_options)){ ?>
	<form method="get" action="<?php echo base_url($current); ?>" class="form-inline pull-right">
		<label for="fy">Financial year</label>
		<select name="fy" id="fy" class="form-control" onchange="this.form.submit()">
			<?php foreach($fy_options as $y){ ?>
			<option value="<?php echo (int)$y; ?>" <?php echo($y == $fy)?'selected':''; ?>>FY <?php echo $fy_label($y); ?> (Apr <?php echo (int)$y; ?> - Mar <?php echo (int)$y + 1; ?>)</option>
			<?php } ?>
		</select>
		<?php if(!empty($export)){ ?><a href="<?php echo base_url($current.'?fy='.(int)$fy.'&export=csv'); ?>" class="btn btn-default"><i class="fa fa-download"></i> CSV</a><?php } ?>
	</form>
	<?php } ?>
	<div class="clearfix"></div>
	<ul class="nav nav-pills" style="margin-top:10px">
		<?php foreach($pages as $slug => $label){ ?>
		<li class="<?php echo($slug === $current)?'active':''; ?>"><a href="<?php echo base_url($slug.(($slug !== $current && !empty($fy) && in_array($slug,['depreciation-register','fixed-asset-schedule','tax-depreciation'],true) && in_array($current,['depreciation-register','fixed-asset-schedule','tax-depreciation'],true))?'?fy='.(int)$fy:'')); ?>"><?php echo esc($label); ?></a></li>
		<?php } ?>
		<li><a href="<?php echo base_url('manage-assets'); ?>">All assets</a></li>
	</ul>
</div>
