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
        <div class="box box-success">
            <div class="box-header">
                <?php 
                    $lead_contact_name = $lead_details['ContactName'];
                    $lead_business_name = (!empty($lead_details['BusinessName']))?' from '.$lead_details['BusinessName']:'';
                ?>
                <h3 class="box-title">Quotation sent to (<span class="lead-heading"><?php echo esc($lead_contact_name.$lead_business_name); ?></span>) </h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('add-quotation/'.$lead_id); ?>" class="btn btn-success <?php echo $btn_class; ?>"><i class="fa fa-plus"></i> Add New Quotation</a>
                    <a href="<?php echo base_url('manage-leads'); ?>" class="btn btn-primary">Manage Leads</a>
                </div>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-3">
                        <?php echo view('\Modules\Leads\Views\lead_details_navigation'); ?>
                    </div>
                    <div class="col-md-9">
                        <h4>Quotation History</h4>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-bordered table-responsive text-center">
                                <tr>
                                    <th>Quotation No</th>
                                    <th>Total Payable Amount</th>
                                    <th>Quoted By</th>
                                    <th>Created Date</th>
                                </tr>
                                <?php for($i=0;$i<count($quotation_list);$i++){ ?>
                                <tr>
                                    <td><a href="<?php echo base_url('view-lead-quotation-details/'.$quotation_list[$i]['LeadQuotationID']); ?>"><?php echo esc($quotation_list[$i]['QuotationNo']); ?></a></td>
                                    <td><?php echo esc($quotation_list[$i]['TotalPayableAmount']); ?></td>
                                    <td><?php echo esc($quotation_list[$i]['Name']); ?></td>
                                    <td><?php echo esc($quotation_list[$i]['AddedDate']); ?></td>
                                </tr>
                                <?php } ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>