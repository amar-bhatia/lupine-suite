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
                <h3 class="pull-left box-title">Manage Assets</h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('depreciation-register'); ?>" class="btn btn-primary">Depreciation Register</a>
                    <a href="<?php echo base_url('fixed-asset-schedule'); ?>" class="btn btn-default">Fixed Asset Schedule</a>
                    <a href="<?php echo base_url('tax-depreciation'); ?>" class="btn btn-default">Tax Blocks</a>
                    <a href="<?php echo base_url('add-asset'); ?>" class="btn btn-success <?php echo $btn_class; ?>">Add Asset</a>
                </div>
            </div>
            <div class="box-body">
                <div class="dataTables_wrapper form-inline dt-bootstrap table-responsive">
                    <table class="table table-bordered table-hover dataTable shadow commonDataTable" data-url="<?php echo base_url('api/finance/get_assets') ?>" data-responsive="true">
                        <thead>
                            <tr>
                                <th data-sortable="false">Sr.</th>
                                <th id="AssetName">Asset</th>
                                <th id="AssetClass">Class</th>
                                <th id="AssetType">Type</th>
                                <th id="AssetCode">Code</th>
                                <th id="AssetLocation">Location</th>
                                <th id="VendorName">Vendor</th>
                                <th id="InvoiceDate">Invoice Date</th>
                                <th id="TotalInvoiceAmt">Invoice Amount</th>
                                <th id="DepreciationPercentage">Depreciation Percentage</th>
                                <th id="AssetDepreciationAct">Depreciation Under (Act)</th>
                                <th id="Name">Added By</th>

                                <?php 
                                    $action_btn = "<a href='".base_url('asset-depreciation/')."{AssetID}' class='btn btn-info btn-xs' title='depreciation schedule'><i class='fa fa-line-chart'></i></a> <a href='".base_url('edit-asset/')."{AssetID}' class='btn btn-warning btn-xs' title='edit'><i class='fa fa-edit'></i></a>";
                                    if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0 && session()->get('user_data')['Privilege'] == 'Admin'){
                                        $action_btn .= " <button data-asset_id='{AssetID}' class='btn btn-danger btn-xs delete-asset' title='delete'><i class='fa fa-trash'></i></button>";
                                ?>

                                <th data-render="true" data-render_html="<?php echo $action_btn; ?>" data-sortable="false">Action</th>
                                <?php } ?>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>