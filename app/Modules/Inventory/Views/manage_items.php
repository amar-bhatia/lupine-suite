<?php 
    $btn_class = '';
    $datatable_hide_class = '';
    if($subscription_time_left['years'] <=0 && $subscription_time_left['months'] <=0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
        $btn_class .= 'disabled';
        $datatable_hide_class = 'datatable-hide-search';
    }
?>

<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <div class="box-header">
                <h3 class="pull-left box-title">Manage Items</h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('add-item'); ?>" class="btn btn-success <?php echo $btn_class; ?>">Add Item</a>
                    <button type="button" class="btn bg-maroon <?php echo $btn_class; ?>" data-toggle="modal" data-target="#importItemsModal">Import Items</button>
                </div>
            </div>
            <div class="box-body">
                <div class="dataTables_wrapper form-inline dt-bootstrap table-responsive <?php echo $datatable_hide_class; ?>">
                    <table class="table table-bordered table-hover dataTable shadow commonDataTable" data-url="<?php echo base_url('api/item/get_items') ?>" data-responsive="true">
                        <thead>
                            <tr>
                                <th data-sortable="false">Sr.</th>
                                <th id="Item">Item</th>
                                <th id="UOM">UOM</th>
                                <th id="ItemType">Type</th>
                                <th id="ItemCategory">Category</th>
                                <th id="BarcodeNo">Barcode No</th>
                                <th id="BuyingPrice">Buying Price</th>
                                <th id="Price">Selling Price</th>
                                <th id="taxes">Taxes</th>
                                <th id="HSN">HSN/SAC</th>
                                <?php 
                                    if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0 && $user_data['Privilege'] == 'Admin'){
                                ?>
                                <th data-render="true" data-render_html="<a href='<?php echo base_url('edit-item/'); ?>{ItemID}' class='btn btn-warning btn-xs' title='edit'><i class='fa fa-edit'></i></a> <button data-item_id='{ItemID}' class='btn btn-danger btn-xs delete-item' title='delete'><i class='fa fa-trash'></i></button>" data-sortable="false">Action</th>
                                <?php } ?>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if($subscription_time_left['years'] >= 0 && $subscription_time_left['months'] >= 0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){ ?>
<div id="importItemsModal" class="modal fade" role="dialog">
  <div class="modal-dialog modal-sm">
    <?php echo form_open_multipart('upload-items'); ?>
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Import Items</h4>
      </div>
      <div class="modal-body">
        <div class="form-group">
            <input type="hidden" name="NA" value="NA">
            <label for="">Items Excel <span class="text-danger">*</span> [max 2mb] [xlsx,xls,csv] </label>
            <input type="file" name="ItemsExcel">
            <span class="text-danger"><?php echo validation_show_error('ItemsExcel'); ?></span>
        </div>
      </div>
      <div class="modal-footer">
        <a href="<?php echo base_url('assets/samples/item-import-sample.xlsx'); ?>" download class="btn btn-info pull-left">Download format</a>
        <button type="submit" class="btn btn-success">Import</button>
      </div>
    </div>
    <?php echo form_close(); ?>
  </div>
</div>
<?php } ?>