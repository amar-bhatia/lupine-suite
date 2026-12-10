<div class="row">
	<div class="col-md-4">&nbsp;</div>
	<div class="col-md-4">
		<div class="box box-success">
			<?php echo form_open('',['id' => 'save_uom_form']); ?>
			<div class="box-header">
				<h3 class="box-title"><?php echo ($uom_id == 0)?'Add':'Edit'; ?> UOM</h3>
                <a href="<?php echo base_url('manage-uom'); ?>" class="btn btn-primary pull-right">Manage UOM</a>
			</div>
			<div class="box-body">
				<div class="row">
					<div class="col-md-12">
						<div class="form-group">
							<label for="UOM">UOM</label>
							<input type="text" name="UOM" value="<?php echo set_value('UOM'); ?>" required id="UOM" class="form-control">
							<span class="text-danger"><?php echo validation_show_error('UOM'); ?></span>
						</div>
					</div>
				</div>
			</div>
			<div class="box-footer">
				<button class="btn btn-success pull-right">Save</button>
			</div>
			<?php echo form_close(); ?>
		</div>
	</div>
</div>