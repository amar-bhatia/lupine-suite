<div class="row">
	<div class="col-md-12">
        <div class="box box-success">
        	<?php echo form_open('',['id' => 'vendor-service-tax-form']); ?>
        	<div class="box-header">
                <h3 class="box-title"><?php echo ($vendor_service_tax_id == 0)?'Add':'Edit'; ?> GSTIN</h3>
                <a href="<?php echo base_url('manage-vendor-service-taxes/'.$vendor_id); ?>" class="btn btn-success pull-right">Manage Vendor GSTINs</a>
            </div>
            <div class="box-body">
            	<div class="row">
            		<div class="col-md-4">
            			<div class="form-group">
            				<label for="Label">Label <span class="text-danger">*</span></label>
            				<input type="text" name="Label" value="<?php echo set_value('Label'); ?>" id="Label" class="form-control">
            				<span class="text-danger"><?php echo validation_show_error('Label'); ?></span>
            			</div>
            		</div>
            		<input type="hidden" name="ServiceTaxTypeID" value="2"> <!-- GST is the only tax type in the India edition -->
            		<div class="col-md-4">
            			<div class="form-group">
    					<label for="ServiceTaxNumber">GSTIN <span class="text-danger">*</span></label>
            				<input type="text" name="ServiceTaxNumber" value="<?php echo set_value('ServiceTaxNumber'); ?>" id="ServiceTaxNumber" class="form-control gstin-input" placeholder="27ABCDE1234F1Z5" maxlength="15" style="text-transform:uppercase">
            				<span class="text-danger"><?php echo validation_show_error('ServiceTaxNumber'); ?></span>
            			</div>
            		</div>
            	</div>
            	<div class="row">
            		<input type="hidden" name="BillingCountryID" value="101"> <!-- India -->
                      	<div class="col-md-4">
                			<div class="form-group">
                				<label for="BillingStateID">Select state <span class="text-danger">*</span></label>
                              	<select name="BillingStateID" id="BillingStateID" required class="form-control gst-state-select">
										<option value="">Select state</option>
										<?php foreach (india_states() as $state) { ?>
										<option value="<?php echo esc($state['StateID']); ?>" data-state_code="<?php echo esc($state['StateCode']); ?>" <?php echo($state['StateID'] == set_value('BillingStateID'))?'selected':''; ?>><?php echo esc($state['StateName']).' ('.esc($state['StateCode']).')'; ?></option>
										<?php } ?>
									</select>
                              	<span class="text-danger"><?php echo validation_show_error('BillingStateID'); ?></span>
                          	</div>
                		</div>
                		<div class="col-md-4">
                			<label for="BillingAddress">Billing Address <span class="text-danger">*</span> </label>
                			<textarea name="BillingAddress" id="BillingAddress" cols="30" rows="5" class="form-control"><?php echo set_value('BillingAddress'); ?></textarea>
                			<span class="text-danger"><?php echo validation_show_error('BillingAddress'); ?></span>
                		</div>
            	</div>
            </div>
            <div class="box-footer"><button type="submit" class="btn btn-success pull-right">Save</button></div>
        	<?php echo form_close(); ?>
        </div>
    </div>
</div>