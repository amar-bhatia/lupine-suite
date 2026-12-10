<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <?php echo form_open('',['id' => 'save-item-form']); ?>
            <div class="box-header">
                <h3 class="box-title"><?php echo(!empty($item_id))?'Edit':'Add'; ?> Item</h3>
                <a href="<?php echo base_url('manage-items'); ?>" class="btn btn-primary pull-right">Manage Items</a>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="Item">Item <span class="text-danger">*</span></label>
                            <input type="text" name="Item" value="<?php echo set_value('Item'); ?>" placeholder="Enter Item Name" class="form-control">
                            <span class="text-danger"><?php echo validation_show_error('Item'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="BuyingPrice">Buying Price Per Unit (Pre Tax) </label>
                            <input type="text" name="BuyingPrice" value="<?php echo set_value('BuyingPrice'); ?>" placeholder="Enter Item Price" class="form-control">
                            <span class="text-danger"><?php echo validation_show_error('BuyingPrice'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="Price">Selling Price Per Unit (Pre Tax) <span class="text-danger">*</span></label>
                            <input type="text" name="Price" value="<?php echo set_value('Price'); ?>" placeholder="Enter Item Price" class="form-control">
                            <span class="text-danger"><?php echo validation_show_error('Price'); ?></span>
                        </div>
                    </div>

                </div>
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Type <span class="text-danger">*</span></label> <br>
                            <input type="radio" name="ItemType" value="Good" id="Good" class="item-type" <?php echo(set_value('ItemType') == 'Good')?'checked':''; ?> > Good
                            <input type="radio" name="ItemType" value="Service" id="Service" class="item-type" <?php echo(set_value('ItemType') == 'Service')?'checked':''; ?> > Service <br>
                            <span class="text-danger"><?php echo validation_show_error('ItemType'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group perishable-box <?php echo(set_value('ItemType') != 'Good')?'hide':''; ?>">
                            <label>Is Perishable</label> <br>
                            <input type="radio" name="IsPerishable" value="1" <?php echo(set_value('IsPerishable') == "1")?'checked':'';  ?>> Yes
                            <input type="radio" name="IsPerishable" value="0" <?php echo(set_value('IsPerishable') == "0" || empty(set_value('IsPerishable')))?'checked':'';  ?>> No
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="HSN">HSN/SAC Code <span class="text-danger">*</span></label>
                            <input type="text" name="HSN" value="<?php echo set_value('HSN'); ?>" placeholder="Enter Item HSN/SAC Code" class="form-control">
                            <span class="text-danger"><?php echo validation_show_error('HSN'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="BarcodeNo">Barcode No</label>
                            <input type="text" name="BarcodeNo" value="<?php echo set_value('BarcodeNo'); ?>" placeholder="Enter Barcode No" class="form-control">
                            <span class="text-danger"><?php echo validation_show_error('BarcodeNo'); ?></span>
                        </div>
                    </div>

                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ItemCategoryMasterID">Item Category <a href="javascript:void(0)" data-toggle="modal" data-target="#itemCategoryModal">Add Category</a> </label>
                            <select name="ItemCategoryMasterID" id="ItemCategoryMasterID" class="form-control">
                                <option value="">Select Category</option>
                                <?php for ($i=0; $i <count($item_categories) ; $i++) { ?><option value="<?php echo esc($item_categories[$i]['ItemCategoryMasterID']); ?>" <?php echo(set_value('ItemCategoryMasterID') == $item_categories[$i]['ItemCategoryMasterID'])?'selected':''; ?> ><?php echo esc($item_categories[$i]['ItemCategory']); ?></option><?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="UOMID">Unit of Measurement <a href="javascript:void(0)" data-toggle="modal" data-target="#uomModal">Add UOM</a> </label>
                            <select name="UOMID" id="UOMID" class="form-control">
                                <option value="">Select UOM</option>
                                <?php for ($i=0; $i <count($uom) ; $i++) { ?><option value="<?php echo esc($uom[$i]['UOMID']); ?>" <?php echo(set_value('UOMID') == $uom[$i]['UOMID'])?'selected':''; ?> ><?php echo esc($uom[$i]['UOM']); ?></option><?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="pull-left">GST (On Selling)</h4>
                                <!-- <button type="button" class="btn bg-olive pull-right add-tax">Add</button> -->
                                <div class="clearfix"></div>
                            </div>
                            <div class="panel-body">
                                <?php
                                $gst_rate_options = [0,0.25,3,5,12,18,28,40];
                                $selected_gst_rate = (!empty($_POST['Tax']))?gst_total_rate($_POST['Tax'],$_POST['TaxPercentage']):null;
                                $selected_cess_rate = '';
                                if(!empty($_POST['Tax']) && is_array($_POST['Tax'])){
                                    foreach ($_POST['Tax'] as $tax_index => $tax_name) {
                                        if(strtoupper(trim((string)$tax_name)) === 'CESS'){ $selected_cess_rate = $_POST['TaxPercentage'][$tax_index] ?? ''; }
                                    }
                                }
                                if((float)$selected_cess_rate <= 0){ $selected_cess_rate = ''; }
                                ?>
                                <input type="hidden" name="Tax[]" value="GST">
                                <div class="form-group">
                                    <label for="GSTRate">GST Rate (%)</label>
                                    <select name="TaxPercentage[]" id="GSTRate" class="form-control">
                                        <?php foreach ($gst_rate_options as $gst_rate_option) { ?>
                                        <option value="<?php echo esc($gst_rate_option); ?>" <?php echo((float)$selected_gst_rate === (float)$gst_rate_option)?'selected':''; ?>><?php echo ($gst_rate_option == 0)?'0% (Nil / Exempt)':esc($gst_rate_option).'%'; ?></option>
                                        <?php } ?>
                                    </select>
                                    <span class="help-block">Split into CGST + SGST (same state) or IGST (other state) automatically on every bill.</span>
                                    <span class="text-danger"><?php echo validation_show_error('TaxPercentage.0'); ?></span>
                                </div>
                                <input type="hidden" name="Tax[]" value="CESS">
                                <div class="form-group">
                                    <label for="CessRate">Cess Rate (%) <small class="text-muted">only for cess goods (e.g. tobacco, pan masala)</small></label>
                                    <input type="text" name="TaxPercentage[]" id="CessRate" value="<?php echo esc($selected_cess_rate); ?>" placeholder="Leave blank if none" class="form-control">
                                    <span class="help-block">When set, the invoice adds this cess automatically for this item. Leave blank and no Cess row appears.</span>
                                    <span class="text-danger"><?php echo validation_show_error('TaxPercentage.1'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box-footer">
                <button type="submit" class="btn btn-success pull-right">Save</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="itemCategoryModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">

        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Add Category</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="ItemCategory">Category name</label>
                    <input type="text" id="ItemCategory" class="form-control" value="<?php echo set_value('ItemCategory'); ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success save-item-category">Save</button>
            </div>
        </div>

    </div>
</div>

<!-- Modal -->
<div id="uomModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">

        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Add UOM</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="UOM">UOM</label>
                    <input type="text" id="UOM" class="form-control" value="<?php echo set_value('UOM'); ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success save-uom">Save</button>
            </div>
        </div>

    </div>
</div>