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
        <?php if(empty($datatable_hide_class)){ ?>

        <div class="box box-success">
            <form action="javascript:void(0)" id="form-filter">
                <div class="box-header">
                    <h3 class="box-title">Filters</h3>
                </div>    
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-3 col-xs-6">
                            <div class="form-group">
                                <label for="ExpiryDays">Items perishing in</label>
                                <select name="ExpiryDays" id="PerishingDays" class="form-control pull-right">
                                  <option value="">Select items perishing in</option>
                                  <?php
                                    $expiring_duration = (!empty($_GET['duration']))?$_GET['duration']:'';
                                    $prev_days_arr = ['7 days','14 days','28 days','30 days','3 months','6 months','1 year'];
                                    for($i=0;$i<count($prev_days_arr);$i++){
                                  ?>
                                  <option value="<?php echo esc($prev_days_arr[$i]); ?>" <?php echo($expiring_duration == $prev_days_arr[$i])?'selected':''; ?> > <?php echo esc($prev_days_arr[$i]); ?></option>
                                  <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 col-xs-6">
                            <div class="form-group">
                                <label for="VendorID">Select Vendor</label>
                                <select name="VendorID" id="VendorID" class="form-control">
                                    <option value="">Select Vendor</option>
                                    <?php for($i=0;$i<count($vendors);$i++){ ?>
                                    <option value="<?php echo esc($vendors[$i]['VendorID']); ?>"><?php echo esc($vendors[$i]['VendorName']); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <div class="pull-right">
                        <button type="button" id="form-reset-btn" class="btn btn-danger">Reset</button>
                        <button type="button" id="form-filter-btn" class="btn btn-warning filter-expiring-items">Filter</button>
                    </div>
                </div>
            </form>
        </div>

        <?php } ?>

        <div class="box box-success">
            <div class="box-header">
                <h3 class="pull-left box-title">View Perishing Items</h3>
                <a href="<?php echo base_url('export-expiring-items'); ?>" data-loader="false" class="btn btn-success pull-right export-excel">Export Perishing Items</a>
            </div>
            <div class="box-body">
                <div class="dataTables_wrapper form-inline dt-bootstrap table-responsive datatable-hide-search">
                    <table class="table table-bordered table-hover dataTable shadow commonDataTable" data-url="<?php echo base_url('api/stock/get_perishing_items') ?>" data-responsive="true">
                        <thead>
                            <tr>
                                <th data-sortable="false">Sr.</th>
                                <th id="Item">Item</th>
                                <th id="VendorName">Vendor</th>
                                <th id="BatchNo">Batch No</th>
                                <th id="RemainingQty">Perishable Units</th>
                                <th id="ManufacturingDate">Manufacturing Date</th>
                                <th data-render="true" data-render_html="{ExpiryDate} ({expiry_days_left} Days Left)">Perishes on</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>