<?php echo form_open_multipart('',['id' => 'asset-form']); ?>
<div class="row">
	<div class="col-md-12">
		<div class="box box-success">
			<div class="box-header with-border">
				<h3 class="box-title pull-left"><?php echo(!empty($link_source))?'Add Matching Entry':((empty($asset_id))?'Add':'Edit').' Asset'; ?></h3>
				<a href="<?php echo base_url('manage-assets'); ?>" class="btn btn-primary pull-right">Manage Assets</a>
			</div>
			<div class="box-body">
					    <?php if(!empty($parent_asset)){ ?>
					    <div class="callout callout-info">
					        <p>This is a <b>component</b> of <a href="<?php echo base_url('asset/'.(int)$parent_id); ?>"><?php echo esc($parent_asset['AssetName']); ?></a> (Schedule II: a significant part with a different useful life is depreciated separately). Enter the cost of the part only; its cost comes out of the parent's, so nothing is counted twice. Up to <b><?php echo esc(inr_format($parent_room)); ?></b> is still available in the parent. Choose the class and type that match the component's own useful life.</p>
					    </div>
					    <?php } ?>
				    <?php if(!empty($link_source)){ ?>
				    <div class="callout callout-info">
				        <p>Adding the <b><?php echo ((int)$locked_act === 1) ? 'Income Tax Act (tax)' : 'Companies Act (book)'; ?></b> entry for <b><?php echo esc($link_source['AssetName']); ?></b> (<?php echo esc($link_source['AssetCode']); ?>). The purchase details are copied from the other entry and stay in step; choose the class and type under this Act.</p>
				    </div>
				    <?php }elseif(!empty($linked_asset)){ ?>
				    <div class="callout callout-info">
				        <p>Linked with the <b><?php echo esc($linked_asset['AssetDepreciationAct']); ?></b> entry <a href="<?php echo base_url('edit-asset/'.$linked_asset['AssetID']); ?>"><?php echo esc($linked_asset['AssetCode']); ?></a>. Name, code, location, vendor, dates and cost are kept the same on both when you save. <a href="<?php echo base_url('depreciation-register'); ?>">See both in the register</a>.</p>
				    </div>
				    <?php }elseif(!empty($asset_id)){ ?>
				    <div class="callout callout-warning">
				        <p>This asset is entered under one Act only. <a href="<?php echo base_url('add-linked-asset/'.$asset_id); ?>">Add the matching entry under the other Act</a> to see book and tax depreciation together.</p>
				    </div>
				    <?php } ?>
			    <div class="row">
			        <div class="col-md-4">
						<div class="form-group">
							<label for="ServiceTaxIdentificationNumber">Your GST No.
								<a href="<?php echo base_url('add-company-service-tax'); ?>" target="_blank">Add GST Details</a>
							</label>
							<select name="ServiceTaxIdentificationNumber" id="ServiceTaxIdentificationNumber" class="form-control">
								<option value="">Select Address</option>
								<?php for($i=0;$i<count($company_service_tax_master);$i++){ ?>
									<option value="<?php echo esc($company_service_tax_master[$i]['ServiceTaxIdentificationNumber']); ?>" <?php echo($company_service_tax_master[$i]['ServiceTaxIdentificationNumber'] == set_value('ServiceTaxIdentificationNumber'))?'selected':''; ?> >
										<?php echo esc($company_service_tax_master[$i]['ServiceTaxIdentificationNumber']); ?>
									</option>
								<?php } ?>
							</select>
							<span class="text-danger"><?php echo validation_show_error('ServiceTaxIdentificationNumber'); ?></span>
						</div>
					</div>
					
					<div class="col-md-4">
						<input type="hidden" name="allVendorsOffset" id="allVendorsOffset" value="30">
						<div class="form-group">
							<label for="VendorID">Select Vendor <span class="text-danger">*</span> <a href="<?php echo base_url('add-vendor'); ?>" target="_blank">Add Vendor</a> </label>

							<div class="vendors-container">
			                    <select name="VendorID" id="VendorID" class="form-control bs_multiselect" data-vendor_id="<?php echo set_value('VendorID'); ?>">
			                        <option value="">Select Vendor</option>
			                        <?php for($i=0;$i<count($vendors);$i++){ ?>
			                            <option value="<?php echo esc($vendors[$i]['VendorID']); ?>" <?php echo($vendors[$i]['VendorID'] == set_value('VendorID'))?'selected':''; ?> >
			                                <?php echo esc($vendors[$i]['VendorName']); ?>
			                            </option>
			                        <?php } ?>
			                    </select>
			                </div>
							
							<span class="text-danger"><?php echo validation_show_error('VendorID'); ?></span>
						</div>
					</div>
					
					<div class="col-md-4">
						<div class="form-group">
							<label for="VendorServiceTaxIdentificationNumber">Select Vendor GSTIN <a href="javascript:void(0)" class="add-vendor-service-tax-no">Add GSTIN</a></label>
							<div class="expense-heading-container">
								<select name="VendorServiceTaxIdentificationNumber" id="VendorServiceTaxIdentificationNumber" class="form-control" data-selected_vendor_service_tax_identification_number="<?php echo set_value('VendorServiceTaxIdentificationNumber'); ?>">
									<option value="">Select Vendor GSTIN</option>
								</select>
								<span class="text-danger"><?php echo validation_show_error('VendorServiceTaxIdentificationNumber'); ?></span>
							</div>
						</div>
					</div>
			    </div>
			    <div class="row">
			        <div class="col-md-4">
					    <div class="form-group">
					        <label for="InvoiceDate">Invoice Date</label>
					        <input type="text" name="InvoiceDate" value="<?php echo set_value('InvoiceDate'); ?>" id="InvoiceDate" class="form-control daterangepicker">
					        <span class="text-danger"><?php echo validation_show_error('InvoiceDate'); ?></span>
					    </div>
					</div>
					
				    <div class="col-md-4">
					    <div class="form-group">
					        <label for="TotalInvoiceAmt">Cost of Asset</label>
					        <div class="input-group">
                  	            <span class="input-group-addon"><i class="fa fa-inr"></i></span>
                                <input type="text" name="TotalInvoiceAmt" value="<?php echo set_value('TotalInvoiceAmt'); ?>" id="TotalInvoiceAmt" class="form-control">
                            </div>
                            <span class="help-block">Amount to depreciate: the invoice value without any GST you claim as input credit (<?php echo esc(\App\Libraries\Tax_refs::short('actual_cost')); ?>).</span>
                            <span class="text-danger"><?php echo validation_show_error('TotalInvoiceAmt'); ?></span>
					    </div>
					</div>
					
					<div class="col-md-4">
					    <div class="form-group">
					        <label for="AssetDepreciationActID">Depreciation Under (Act) <span class="text-danger">*</span> </label>
					        <select name="AssetDepreciationActID" id="AssetDepreciationActID" class="form-control" <?php echo($locked_act !== '')?'disabled':''; ?>>
					            <option value="">Select Asset Depreciation Under</option>
					            <?php for($i=0;$i<count($asset_depreciation_acts);$i++){ ?>
					            <option value="<?php echo esc($asset_depreciation_acts[$i]['AssetDepreciationActID']); ?>" <?php echo(set_value('AssetDepreciationActID') == $asset_depreciation_acts[$i]['AssetDepreciationActID'])?'selected':''; ?> ><?php echo esc($asset_depreciation_acts[$i]['AssetDepreciationAct']); ?></option>
					            <?php } ?>
					        </select>
						        <?php if($locked_act !== ''){ ?>
						        <input type="hidden" name="AssetDepreciationActID" value="<?php echo esc($locked_act); ?>">
						        <span class="help-block">The Act of a linked entry is fixed.</span>
						        <?php }elseif(empty($asset_id)){ ?>
						        <div class="checkbox">
						            <label><input type="checkbox" name="CreateLinkedEntry" value="1" <?php echo(set_value('CreateLinkedEntry') == '1')?'checked':''; ?>> Then add the matching entry under the other Act (book &harr; tax)</label>
						        </div>
						        <?php } ?>
					    </div>
					</div>
			    </div>

				    <div class="row">
				        <div class="col-md-4">
						    <div class="form-group">
						        <label for="PutToUseDate">Date put to use</label>
						        <input type="text" name="PutToUseDate" value="<?php echo set_value('PutToUseDate'); ?>" id="PutToUseDate" class="form-control daterangepicker" placeholder="Same as invoice date">
						        <span class="help-block">Depreciation starts on this date (available for use). Leave blank to use the invoice date.</span>
							        <div class="checkbox">
							            <label><input type="checkbox" name="IsCWIP" value="1" <?php echo(set_value('IsCWIP') == '1')?'checked':''; ?>> Not yet put to use (capital work in progress): no depreciation until you capitalise it</label>
							        </div>
						        <span class="text-danger"><?php echo validation_show_error('PutToUseDate'); ?></span>
						    </div>
						</div>
						<div class="col-md-4 it-only hide">
	<div class="form-group">
		<label for="BusinessUsePercent">Used for business</label>
		<div class="input-group">
			<input type="text" name="BusinessUsePercent" value="<?php echo set_value('BusinessUsePercent') !== '' ? esc(set_value('BusinessUsePercent')) : '100'; ?>" id="BusinessUsePercent" class="form-control">
			<span class="input-group-addon">%</span>
		</div>
		<span class="help-block">Cars and other assets also used personally: depreciation for the personal share is not allowed (<?php echo esc(\App\Libraries\Tax_refs::short('personal_use')); ?>). 100 = wholly business.</span>
		<span class="text-danger"><?php echo validation_show_error('BusinessUsePercent'); ?></span>
	</div>
</div>
<div class="col-md-4 it-only hide">
						    <div class="form-group">
						        <label for="CashPaidAmount">Paid in cash</label>
						        <div class="input-group">
	                  	            <span class="input-group-addon"><i class="fa fa-inr"></i></span>
	                                <input type="text" name="CashPaidAmount" value="<?php echo set_value('CashPaidAmount'); ?>" id="CashPaidAmount" class="form-control" placeholder="0">
	                            </div>
						        <span class="help-block">Cash payments above &#8377;10,000 are not part of the cost allowed for tax depreciation (<?php echo esc(\App\Libraries\Tax_refs::short('cash_payment')); ?>).</span>
						        <span class="text-danger"><?php echo validation_show_error('CashPaidAmount'); ?></span>
						    </div>
						</div>
				    </div>
			    
				<div class="row">
					<div class="col-md-4">
						<div class="form-group">
							<label for="AssetName">Asset Name <span class="text-danger">*</span></label>
							<input type="text" name="AssetName" value="<?php echo set_value('AssetName'); ?>" id="AssetName" class="form-control">
							<span class="text-danger"><?php echo validation_show_error('AssetName'); ?></span>
						</div>
					</div>
					
					<div class="col-md-4">
						<div class="form-group">
							<label for="AssetCode">Asset Code <span class="text-danger">*</span> </label>
							<input type="text" name="AssetCode" value="<?php echo set_value('AssetCode'); ?>" id="AssetCode" class="form-control">
							<span class="text-danger"><?php echo validation_show_error('AssetCode'); ?></span>
						</div>
					</div>

					<div class="col-md-4">
						<div class="form-group">
							<label for="AssetLocation">Asset Location <span class="text-danger">*</span> </label>
							<input type="text" name="AssetLocation" value="<?php echo set_value('AssetLocation'); ?>" id="AssetLocation" class="form-control">
							<span class="text-danger"><?php echo validation_show_error('AssetLocation'); ?></span>
						</div>
					</div>
				</div>

					<div class="row">
						<div class="col-md-2">
							<div class="form-group">
								<label for="Quantity">Quantity</label>
								<input type="text" name="Quantity" value="<?php echo set_value('Quantity') !== '' ? esc(set_value('Quantity')) : '1'; ?>" id="Quantity" class="form-control">
								<span class="text-danger"><?php echo validation_show_error('Quantity'); ?></span>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label for="SerialNumber">Serial / registration no.</label>
								<input type="text" name="SerialNumber" value="<?php echo esc(set_value('SerialNumber')); ?>" id="SerialNumber" class="form-control" maxlength="100">
								<span class="text-danger"><?php echo validation_show_error('SerialNumber'); ?></span>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label for="Custodian">Custodian</label>
								<input type="text" name="Custodian" value="<?php echo esc(set_value('Custodian')); ?>" id="Custodian" class="form-control" maxlength="100" placeholder="person or department">
								<span class="text-danger"><?php echo validation_show_error('Custodian'); ?></span>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label for="TitleDetails">Title deed / registration / policy</label>
								<input type="text" name="TitleDetails" value="<?php echo esc(set_value('TitleDetails')); ?>" id="TitleDetails" class="form-control" maxlength="255" placeholder="for land, buildings and vehicles">
								<span class="text-danger"><?php echo validation_show_error('TitleDetails'); ?></span>
							</div>
						</div>
					</div>

				<div class="row">
					<div class="col-md-4">
						<div class="form-group">
							<label for="AssetClassID">Asset Class <span class="text-danger">*</span> <a href="javascript:void(0)" data-toggle="modal" data-target="#saveAssetClassModal">Add Class</a> </label>
							<select name="AssetClassID" id="AssetClassID" class="form-control asset-class" data-selected_asset_class_id="<?php echo set_value('AssetClassID'); ?>">
								<option value="">Select Asset Class</option>
							</select>
							<span class="text-danger"><?php echo validation_show_error('AssetClassID'); ?></span>
						</div>
					</div>

					<div class="col-md-4">
						<div class="form-group">
							<label for="AssetTypeID">Asset Type <span class="text-danger">*</span> <a href="javascript:void(0)" data-toggle="modal" data-target="#saveAssetTypeModal">Add Asset Type</a> </label>
							<select name="AssetTypeID" id="AssetTypeID" class="form-control asset-type" data-selected_asset_type_id="<?php echo set_value('AssetTypeID'); ?>">
								<option value="">Select Asset Type</option>
							</select>
							<span class="text-danger"><?php echo validation_show_error('AssetTypeID'); ?></span>
						</div>
					</div>
					
					<div class="col-md-4 ca-only hide">
						    <div class="form-group">
						        <label for="ResidualPercentage">Residual value (% of cost)</label>
						        <div class="input-group">
						            <input type="text" name="ResidualPercentage" value="<?php echo set_value('ResidualPercentage'); ?>" id="ResidualPercentage" class="form-control" placeholder="5">
						            <span class="input-group-addon">%</span>
						        </div>
						        <span class="help-block">Schedule II: at most 5%. Intangible assets have none.</span>
						        <span class="text-danger"><?php echo validation_show_error('ResidualPercentage'); ?></span>
						    </div>
						</div>
				</div>

				<div class="row">
				    <div class="col-md-4 ca-only hide">
				        <div class="form-group">
			            <label for="AssetDepreciationMethodID">Depreciation Method</label>
				        <select name="AssetDepreciationMethodID" id="AssetDepreciationMethodID" class="form-control">
				            <?php 
				                $selected_depreciation_method = '';
				            for($i=0;$i<count($asset_depreciation_methods);$i++){ 
				                $selected_depreciation_method = ($asset_depreciation_methods[$i]['AssetDepreciationMethodID'] == set_value('AssetDepreciationMethodID'))?$asset_depreciation_methods[$i]['AssetDepreciationMethod']:'';
				            ?>
				            <option value="<?php echo esc($asset_depreciation_methods[$i]['AssetDepreciationMethodID']); ?>" <?php echo($asset_depreciation_methods[$i]['AssetDepreciationMethodID'] == set_value('AssetDepreciationMethodID'))?'selected':''; ?> ><?php echo esc($asset_depreciation_methods[$i]['AssetDepreciationMethod']); ?></option>
				            <?php } ?>
				        </select>
			            <span class="text-danger"><?php echo validation_show_error('AssetDepreciationMethodID'); ?></span>
				        </div>
				    </div>
				    
				    <div class="col-md-4">
				        <div class="form-group">
			            <label for="DepreciationPercentage">Depreciation Percentage</label>
				        	<div class="input-group">
				                <input type="text" name="DepreciationPercentage" value="<?php echo set_value('DepreciationPercentage'); ?>" id="DepreciationPercentage" class="form-control" disabled>
				                <span class="input-group-addon">%</span>
				        	</div>
			            <span class="text-danger"><?php echo validation_show_error('DepreciationPercentage'); ?></span>
				        </div>
				    </div>
				    
				    <div class="col-md-4 ca-only hide">
					    <div class="form-group">
					        <label for="UsefulLife">Useful Life</label>
					        <div class="input-group">
                                <input type="text" name="UsefulLife" value="<?php echo set_value('UsefulLife'); ?>" id="UsefulLife" class="form-control">
                                <span class="input-group-addon">Years</span>
                            </div>
					        <span class="text-danger"><?php echo validation_show_error('UsefulLife'); ?></span>
					    </div>
					</div>
				</div>
				
				<div class="row">
					    <div class="col-md-4 ca-only shift-container hide">
					        <div class="form-group">
					            <label for="ShiftType">Shifts worked (plant and machinery)</label>
					            <select name="ShiftType" id="ShiftType" class="form-control">
					                <?php foreach(['Single' => 'Single shift','Double' => 'Double shift (+50%)','Triple' => 'Triple shift (+100%)'] as $shift_value => $shift_label){ ?>
					                <option value="<?php echo $shift_value; ?>" <?php echo(set_value('ShiftType') == $shift_value)?'selected':''; ?>><?php echo $shift_label; ?></option>
					                <?php } ?>
					            </select>
					            <span class="help-block">Schedule II lives are for a single shift; extra shifts add to the charge.</span>
					        </div>
					    </div>
					    <div class="col-md-4 it-only additional-container hide">
					        <div class="form-group">
					            <label>Additional depreciation</label>
					            <div class="checkbox">
					                <label><input type="checkbox" name="AdditionalDepreciation" id="AdditionalDepreciation" value="1" <?php echo(set_value('AdditionalDepreciation') == '1')?'checked':''; ?>> New plant and machinery of a manufacturer or power generator: extra 20% of cost (<?php echo esc(\App\Libraries\Tax_refs::short('additional')); ?>)</label>
					            </div>
					            <span class="help-block">Only 10% in the first year if used under 180 days; the other 10% follows next year.</span>
					        </div>
					    </div>
					</div>

					<div class="row">
				    <div class="col-md-4">
				        <label for="InvoiceFilePath">Upload Invoice</label> <?php if(!empty(set_value('InvoiceFilePath'))){ ?>
				        <a href="<?php echo file_url(set_value('InvoiceFilePath')); ?>" target="_blank" class="btn btn-info btn-xs">
				            <i class="fa fa-download"></i>
				        </a> <br>
				        <b>[max 5MB | JPG | PNG | JPEG | JFIF | PDF]</b> <br>
				        <?php } ?> <br>
				        <input type="file" name="InvoiceFilePath"><br>
				        <span class="text-danger"><?php echo validation_show_error('InvoiceFilePath'); ?></span>
				    </div>
				    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="pull-left">Taxes</h4>
                                <!-- <button type="button" class="btn bg-olive pull-right add-tax">Add</button> -->
                                <div class="clearfix"></div>
                            </div>
                            <div class="panel-body">
                                <?php 
                                $tax_count = (!empty($_POST['Tax']))?count($_POST['Tax']):1;
                                $tax_types = ['CGST','UTGST','SGST','IGST'];
                                $tax_percentage_total = 0;
                                for($j = 0;$j<count($tax_types);$j++){
                                    $tax_percentage_total += (set_value('TaxPercentage['.$j.']') && is_numeric(set_value('TaxPercentage['.$j.']')))?set_value('TaxPercentage['.$j.']'):0;

                                    $tax_rate_value = '';
                                    if(!empty($_POST['Tax']) && in_array($tax_types[$j],$_POST['Tax'])){
                                        $tax_type_index = array_search($tax_types[$j],$_POST['Tax']);
                                        $tax_rate_value = set_value('TaxPercentage['.$tax_type_index.']');
                                    }
                                ?>
                                    <div class="row">
                                        <div class="col-md-5 col-xs-4">
                                            <div class="form-group">
                                                <label for="">Tax Name</label>
                                                <input type="text" name="Tax[]" value="<?php echo esc($tax_types[$j]); ?>" class="form-control" placeholder="E.g: GST" readonly>
                                                <span class="text-danger"><?php echo validation_show_error('Tax.'.$j); ?></span>
                                            </div>
                                        </div>
                                        <div class="col-md-5 col-xs-6">
                                            <label for="">Tax Rate (%)</label>
                                            <div class="form-group">
                                                <div class="input-group">
                                                    <input type="text" name="TaxPercentage[]" value="<?php echo esc($tax_rate_value); ?>" class="form-control tax-percentage">
                                                    <span class="input-group-addon">%</span>
                                                </div>  
                                            </div>
                                            <span class="text-danger"><?php echo validation_show_error('TaxPercentage.'.$j); ?></span>
                                        </div>
                                        <!-- <div class="col-md-2 col-xs-1">
                                            <div class="form-group remove-tax-btn-container">
                                                <?php if($tax_count > 1){ ?>
                                                    <label for="">&nbsp;</label> <br>
                                                    <button class="btn btn-danger btn-xs remove-tax-btn"><i class="fa fa-minus"></i></button>
                                                <?php } ?>
                                            </div>
                                        </div> -->
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="pull-left">YoY Depreciation</h4>
                                <div class="clearfix"></div>
                            </div>
                            <div class="panel-body">
                                <div class="yoy-depreciation-table"></div>
                            </div>
                        </div>
                    </div>
				</div>
			</div>
			<div class="box-footer">
				<button type="submit" class="btn btn-success pull-right">Save</button>
			</div>
		</div>
	</div>
</div>
<?php echo form_close(); ?>

<!-- Save Asset Class Modal -->
<div id="saveAssetClassModal" class="modal fade" role="dialog">
  <div class="modal-dialog modal-sm">
  	<form action="javascript:void(0)" id="assetClassForm" class="item-form">
	    <!-- Modal content-->
	    <div class="modal-content">
	      <div class="modal-header">
	        <button type="button" class="close" data-dismiss="modal">&times;</button>
	        <h4 class="modal-title">Add Asset Class</h4>
	      </div>
	      <div class="modal-body">
	        <div class="row">
	            <div class="col-md-12">
	                <div class="form-group">
	                    <label for="AssetDepreciationActID-field">Depreciation Under (Act) <span class="text-red">*</span> </label>
	                    <select name="AssetDepreciationActID" id="AssetDepreciationActID-field" class="form-control depreciation-under-act">
				            <option value="">Select Asset Depreciation Under</option>
				            <?php for($i=0;$i<count($asset_depreciation_acts);$i++){ ?><option value="<?php echo esc($asset_depreciation_acts[$i]['AssetDepreciationActID']); ?>"><?php echo esc($asset_depreciation_acts[$i]['AssetDepreciationAct']); ?></option><?php } ?>
				        </select>
	                </div>
	            </div>
	        </div>
	        <div class="row">
	        	<div class="col-md-12">
	        		<div class="form-group">
	        			<label for="AssetClass-field">Asset Class <span class="text-red">*</span> </label>
	        			<input type="text" name="AssetClass" value="" id="AssetClass-field" class="form-control">
	        		</div>
	        	</div>
	        </div>
	      </div>
	      <div class="modal-footer">
	        <button type="button" class="btn btn-success save-asset-class"> Save </button>
	      </div>
	    </div>
	</form>
  </div>
</div>

<!-- Save Asset Type Modal -->
<div id="saveAssetTypeModal" class="modal fade" role="dialog">
  <div class="modal-dialog modal-sm">
  	<form action="javascript:void(0)" id="assetTypeForm" class="item-form">
	    <!-- Modal content-->
	    <div class="modal-content">
	      <div class="modal-header">
	        <button type="button" class="close" data-dismiss="modal">&times;</button>
	        <h4 class="modal-title">Add Asset Type</h4>
	      </div>
	      <div class="modal-body">
	        <div class="row">
	        	<div class="col-md-12">
	        		<div class="form-group">
	        			<label for="">Asset Class <span class="text-red">*</span> </label>
	        			<input type="text" name="AssetClassText" value="" readonly id="AssetClassText" class="form-control">
	        			<input type="hidden" name="AssetClassID" value="" readonly id="AssetClassID-field">
	        		</div>
	        	</div>
	        	<div class="col-md-12">
	        		<div class="form-group">
	        			<label for="AssetType">Asset Type <span class="text-red">*</span> </label>
	        			<input type="text" name="AssetType" value="" id="AssetType-field" class="form-control">
	        		</div>
	        	</div>
	        	<div class="col-md-12 ca-type-field hide">
	        		<div class="form-group">
	        			<label for="UsefulLife-field">Useful life (years) <span class="text-red">*</span> </label>
	        			<input type="text" name="UsefulLife" value="" id="UsefulLife-field" class="form-control" placeholder="E.g: 10">
	        		</div>
	        		<div class="form-group">
	        			<label for="ResidualPercentage-field">Residual value (% of cost, max 5)</label>
	        			<input type="text" name="ResidualPercentage" value="5" id="ResidualPercentage-field" class="form-control">
	        		</div>
	        		<div class="checkbox"><label><input type="checkbox" name="AllowsShiftLoading" value="1"> Plant and machinery that can run extra shifts</label></div>
	        	</div>
	        	<div class="col-md-12 it-type-field hide">
	        		<div class="form-group">
	        			<label for="RateOfDepreciation-field">Block rate (WDV %) <span class="text-red">*</span> </label>
	        			<input type="text" name="RateOfDepreciation" value="" id="RateOfDepreciation-field" class="form-control" placeholder="E.g: 15">
	        		</div>
	        		<div class="checkbox"><label><input type="checkbox" name="AllowsAdditionalDepreciation" value="1"> Eligible for additional depreciation</label></div>
	        	</div>
	        </div>
	      </div>
	      <div class="modal-footer">
	        <button type="button" class="btn btn-success save-asset-type"> Save </button>
	      </div>
	    </div>
	</form>
  </div>
</div>