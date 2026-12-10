<div class="row">
	<div class="col-md-12">
        <div class="box box-success">
        	<?php echo form_open('',['id' => 'company-service-tax-form']); ?>
        	<div class="box-header">
                <h3 class="box-title"><?php echo ($company_service_tax_id == 0)?'Add':'Edit'; ?> Billing Address</h3>
                <a href="<?php echo base_url('manage-company-service-taxes'); ?>" class="btn btn-success pull-right"><?php echo ($company_service_tax_id == 0)?'Add':'Edit'; ?> Your Company's Billing Address</a>
            </div>
            <div class="box-body">
            	<div class="row">
            		<input type="hidden" name="ServiceTaxTypeID" value="2"> <!-- GST is the only tax type in the India edition -->
            		<div class="col-md-4">
            			<div class="form-group">
            				<label for="ServiceTaxIdentificationNumber">GSTIN <span class="text-danger">*</span></label>
            				<input type="text" name="ServiceTaxIdentificationNumber" value="<?php echo set_value('ServiceTaxIdentificationNumber'); ?>" id="ServiceTaxIdentificationNumber" class="form-control gstin-input" placeholder="27ABCDE1234F1Z5" maxlength="15" style="text-transform:uppercase">
            				<span class="text-danger"><?php echo validation_show_error('ServiceTaxIdentificationNumber'); ?></span>
            			</div>
            		</div>
            		<input type="hidden" name="BillingCountryID" value="101"> <!-- India -->
            	</div>
            	<div class="row">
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
            			<div class="checkbox">
            				<label><input type="checkbox" name="IsComposition" value="1" <?php echo(set_value('IsComposition') == '1')?'checked':''; ?>> This GSTIN is registered under the <b>Composition Scheme</b></label>
            			</div>
            			<span class="help-block">Composition dealers do not charge GST. Documents issued from this GSTIN are printed as a <b>Bill of Supply</b>, with no tax added.</span>
            		</div>
            		<div class="col-md-4">
            			<label for="RegisteredAddress">Billing Address <span class="text-danger">*</span> </label>
            			<textarea name="RegisteredAddress" id="RegisteredAddress" cols="30" rows="5" class="form-control"><?php echo set_value('RegisteredAddress'); ?></textarea>
            			<span class="text-danger"><?php echo validation_show_error('RegisteredAddress'); ?></span>
            		</div>
            	</div>
            </div>
            <div class="box-footer"><button type="submit" class="btn btn-success pull-right">Save</button></div>
        	<?php echo form_close(); ?>
        </div>
    </div>
</div>