<?php 
    $btn_class = '';
    $datatable_hide_class = '';
    if($subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
        $btn_class .= 'disabled';
        $datatable_hide_class = 'datatable-hide-search';
    }
?>

<div class="row">
    <div class="col-md-12">
        <?php echo form_open('',['id' => 'lead-quotation-form']); ?>
        <div class="box box-success">
            <div class="box-header">
                <?php 
                    $lead_contact_name = $lead_details['ContactName'];
                    $lead_business_name = (!empty($lead_details['BusinessName']))?' from '.$lead_details['BusinessName']:'';
                ?>
                <h3 class="box-title">Send quotation to (<span class="lead-heading"><?php echo esc($lead_contact_name.$lead_business_name); ?></span>) </h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('manage-quotations/'.$lead_id); ?>" class="btn btn-success"> Manage Quotations</a>
                    <a href="<?php echo base_url('manage-leads'); ?>" class="btn btn-primary">Manage Leads</a>
                </div>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-2">
                        <?php echo view('\Modules\Leads\Views\lead_details_navigation'); ?>
                    </div>
                    <div class="col-md-10">
                        <div class="box box-success">
                            <div class="box-header">
                                <h3 class="box-title pull-left">Create Quotation</h3>
                            </div>
                            <div class="box-body particular-container">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="CompBillingAddress">Your Billing Address <span class="text-danger">*</span> <a href="<?php echo base_url('add-company-service-tax'); ?>" target="_blank">Add Billing Address</a> </label>
                                            <select name="CompBillingAddress" id="CompBillingAddress" class="form-control bs_multiselect">
                                                <option value="">Select Your Billing Address</option>
                                                <?php for($i=0;$i<count($company_service_tax_master);$i++){ ?>
                                                    <option value="<?php echo esc($company_service_tax_master[$i]['RegisteredAddress']); ?>" data-service_tax_type="<?php echo esc($company_service_tax_master[$i]['ServiceTaxType']); ?>" data-service_tax_type_id="<?php echo esc($company_service_tax_master[$i]['ServiceTaxTypeID']); ?>" data-tax_identification="<?php echo esc($company_service_tax_master[$i]['ServiceTaxIdentificationNumber']); ?>" <?php echo($company_service_tax_master[$i]['RegisteredAddress'] == set_value('CompBillingAddress'))?'selected':''; ?> >
                                                        <?php echo esc($company_service_tax_master[$i]['RegisteredAddress']); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                            <span class="text-danger"><?php echo validation_show_error('CompBillingAddress'); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label for="">&nbsp;</label>
                                        <input type="text" name="BarcodeNo" value="" id="BarcodeNo" class="form-control bg-yellow pull-right" placeholder="Barcode No" autofocus>
                                        <p>Press enter, If you are entering the barcode manually</p>
                                    </div>
                                </div>
                                <br>
                                <?php 
                                    $bill_particulars_count = (!empty($_POST['Particular']))?count($_POST['Particular']):1; 
                                    for($i=0;$i<$bill_particulars_count;$i++){
                                        $random_particular_tax_key = (!empty($_POST['ParticularTaxKey']))?$_POST['ParticularTaxKey'][$i]:mt_rand(1897,2022);
                                        $qty = (!empty(set_value('Quantity['.$i.']')))?set_value('Quantity['.$i.']'):0;
                                        $price_per_unit = (!empty(set_value('PricePerUnit['.$i.']')) && is_numeric(set_value('PricePerUnit['.$i.']')))?set_value('PricePerUnit['.$i.']'):0;

                                        if(set_value('ItemType['.$i.']') == 'Good'){
                                            $total_price = $qty * $price_per_unit;
                                        }else{
                                            $total_price = $price_per_unit;
                                        }

                                ?>
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h4 class="pull-left">Detail <?php echo $i+1; ?> </h4>
                                        <div class="pull-right">
                                            <button type="button" class="btn bg-olive pull-left add-particular">Add Particular</button>
                                            <div class="remove-particular-btn-container pull-right"></div>
                                        </div>
                                        <div class="clearfix"></div>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <input type="hidden" name="ParticularTaxKey[]" value="<?php echo $random_particular_tax_key; ?>" class="particular-tax-key">
                                                <div class="form-group">
                                                    <label for="">Particular <span class="text-danger">*</span> <a href="javascript:void(0)" data-toggle="modal" data-target="#saveItemModal">Add Item</a> </label>
                                                    
                                                    <select name="Particular[]" id="particluar-<?php echo $random_particular_tax_key; ?>" class="form-control particular-selector bs_multiselect">
                                                        <option value="">Select Item</option>
                                                        <?php 
                                                            for($j=0;$j<count($items);$j++){ 
                                                        ?>
                                                            <option value="<?php echo esc($items[$j]['Item']); ?>" <?php echo($items[$j]['Item'] == set_value('Particular['.$i.']'))?'selected':''; ; ?> data-price="<?php echo esc($items[$j]['Price']); ?>" data-hsn="<?php echo esc($items[$j]['HSN']); ?>" data-taxes="<?php echo esc($items[$j]['taxes']); ?>" data-barcode_no="<?php echo esc($items[$j]['BarcodeNo']); ?>" data-item_type="<?php echo esc($items[$j]['ItemType']); ?>" data-uom="<?php echo esc($items[$j]['UOM']); ?>" >
                                                                <?php echo esc($items[$j]['Item']); ?> 
                                                            </option>
                                                        <?php } ?>
                                                    </select>
                                                    <span class="text-danger"><?php echo validation_show_error('Particular.'.$i); ?></span>
                                                    <input type="hidden" name="ItemType[]" value="<?php echo set_value('ItemType['.$i.']'); ?>" class="item-type">
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label for="">HSN/SAC <span class="text-danger">*</span></label>
                                                    <input type="text" name="HSN[]" value="<?php echo set_value('HSN['.$i.']'); ?>" id="hsn-<?php echo $random_particular_tax_key; ?>" class="form-control hsn-code">
                                                    <span class="text-danger"><?php echo validation_show_error('HSN.'.$i); ?></span>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label for="">Quantity <span class="text-danger">*</span></label>
                                                    <input type="text" name="Quantity[]" value="<?php echo set_value('Quantity['.$i.']'); ?>" min="1" id="qty-<?php echo $random_particular_tax_key; ?>" class="form-control qty" <?php echo(set_value('ItemType['.$i.']') != 'Good')?'readonly':''; ?> >
                                                    <span class="text-danger"><?php echo validation_show_error('Quantity.'.$i); ?></span>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label for="">UOM</label>
                                                    <select name="UOM[]" id="uom-<?php echo $random_particular_tax_key; ?>" class="form-control uom">
                                                        <option value="">Select UOM</option>
                                                        <?php for ($j=0; $j <count($uom) ; $j++) { ?><option value="<?php echo esc($uom[$j]['UOM']); ?>" <?php echo($uom[$j]['UOM'] == set_value('UOM['.$i.']'))?'selected':''; ?> ><?php echo esc($uom[$j]['UOM']); ?></option><?php } ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label for="">Price per unit<span class="text-danger">*</span></label>
                                                    <input type="text" name="PricePerUnit[]" value="<?php echo set_value('PricePerUnit['.$i.']'); ?>" min="1" id="price-per-unit-<?php echo $random_particular_tax_key; ?>" class="form-control price-per-unit">
                                                    <span class="text-danger"><?php echo validation_show_error('PricePerUnit.'.$i); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="">Amount</label>
                                                    <input type="text" name="Amount[]" readonly value="<?php echo set_value('Amount['.$i.']'); ?>" class="form-control amount">
                                                </div>
                                            </div>
                                        </div>
                                        <br>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="panel panel-default">
                                                    <div class="panel-heading">
                                                        <h4 class="pull-left">Taxes (Detail <?php echo $i+1; ?>) </h4>
                                                        <button type="button" class="btn bg-olive pull-right add-tax">Add</button>
                                                        <div class="clearfix"></div>
                                                    </div>
                                                    <div class="panel-body">
                                                        <?php 
                                                            $tax_count = (!empty($_POST['Tax'][$random_particular_tax_key]))?count($_POST['Tax'][$random_particular_tax_key]):1;
                                                            $tax_percentage_total = 0;
                                                            for($j = 0;$j<$tax_count;$j++){
                                                                $tax_percentage_total += (is_numeric(set_value('TaxPercentage['.$random_particular_tax_key.']['.$j.']')) && set_value('TaxPercentage['.$random_particular_tax_key.']['.$j.']'))?set_value('TaxPercentage['.$random_particular_tax_key.']['.$j.']'):0;
                                                        ?>
                                                        <div class="row tax-container">
                                                            <div class="col-md-5 col-sm-5 col-xs-12">
                                                                <div class="form-group">
                                                                    <label for="">Tax Name <span class="text-danger">*</span></label>
                                                                    <input type="text" name="Tax[<?php echo $random_particular_tax_key; ?>][]" value="<?php echo set_value('Tax['.$random_particular_tax_key.']['.$j.']'); ?>" required id="tax-<?php echo $random_particular_tax_key; ?>" class="tax form-control" placeholder="E.g: GST">
                                                                    <span class="text-danger"><?php echo validation_show_error('Tax.'.$random_particular_tax_key.'.'.$j); ?></span>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-5 col-sm-5 col-xs-12">
                                                                <label for="">Tax Rate (%) <span class="text-danger">*</span></label>
                                                                <div class="form-group">
                                                                    <div class="input-group">
                                                                        <input type="text" name="TaxPercentage[<?php echo $random_particular_tax_key; ?>][]" value="<?php echo set_value('TaxPercentage['.$random_particular_tax_key.']['.$j.']'); ?>" required id="tax-percentage-<?php echo $random_particular_tax_key; ?>" class="form-control tax-percentage">
                                                                        <span class="input-group-addon">%</span>
                                                                    </div>
                                                                    <span class="text-danger"><?php echo validation_show_error('TaxPercentage.'.$random_particular_tax_key.'.'.$j); ?></span>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2 col-sm-2 col-xs-12">
                                                                <div class="form-group remove-tax-btn-container">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php } ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="input-group">
                                                    <span class="input-group-addon">Total</span>
                                                    <?php
                                                        $tax_percentage_amount = $total_price * $tax_percentage_total / 100;
                                                        $total_bill = $total_price + $tax_percentage_amount;
                                                    ?>
                                                    <input type="text" name="Total" value="<?php echo round($total_bill,2); ?>" readonly id="Total" class="form-control total">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                            </div>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="pull-left">Additional Charges </h4>
                                                <button type="button" class="btn bg-olive pull-right add-charges">Add</button>
                                                <div class="clearfix"></div>
                                            </div>
                                            <div class="panel-body">
                                                <?php 
                                                    $additional_charge_count = (!empty($_POST['AdditionalChargeType']))?count($_POST['AdditionalChargeType']):1;
                                                    for($j = 0;$j<$additional_charge_count;$j++){
                                                ?>
                                                <div class="row charge-container">
                                                    <div class="col-md-5 col-sm-5 col-xs-12">
                                                        <div class="form-group">
                                                            <label for="">Charge Type</label>
                                                            <input type="text" name="AdditionalChargeType[]" value="<?php echo set_value('AdditionalChargeType['.$j.']'); ?>" id="AdditionalChargeType-<?php echo $j; ?>" class="charge-type form-control" placeholder="E.g: Shipping">
                                                            <span class="text-danger"><?php echo validation_show_error('AdditionalChargeType.'.$j); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-5 col-sm-5 col-xs-12">
                                                        <label for="">Rate </label>
                                                        <div class="form-group">
                                                            <input type="text" name="AdditionalCharge[]" value="<?php echo set_value('AdditionalCharge['.$j.']'); ?>" id="charge-<?php echo $j; ?>" class="form-control charge">
                                                            <span class="text-danger"><?php echo validation_show_error('AdditionalCharge.'.$j); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-2 col-sm-2 col-xs-12">
                                                        <div class="form-group remove-charge-btn-container">
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <div class="input-group">
                                                <span class="input-group-addon">Grand Total</span>
                                                <input type="text" name="grandTotal" value="<?php echo set_value('grandTotal') ?>" readonly id="grandTotal" class="form-control grand-total">
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <?php $invoice_terms_and_conditions = (!empty($invoice_settings_details['TermsAndConditions']))?$invoice_settings_details['TermsAndConditions']:''; ?>
                                            <label for="TermsAndConditions">Terms & Conditions</label>
                                            <textarea name="TermsAndConditions" id="TermsAndConditions" cols="30" rows="6" class="form-control"><?php echo(!empty($_POST['TermsAndConditions']))?set_value('TermsAndConditions'):$invoice_terms_and_conditions; ?></textarea>
                                            <span class="text-danger"><?php echo validation_show_error('TermsAndConditions'); ?></span>
                                        </div>
                                        <div class="form-group">
                                            <label for="Notes">Notes</label>
                                            <textarea name="Notes" id="Notes" cols="30" rows="6" class="form-control"><?php echo set_value('Notes'); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    
                                </div>
                            </div>
                            <div class="box-footer">
                                <center>
                                    <button type="submit" class="btn btn-success">Save</button>
                                </center>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<?php echo view('\Modules\Finance\Views\add_item_modal'); ?>