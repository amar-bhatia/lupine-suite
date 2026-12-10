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
                <h3 class="box-title">Manage Lead Forms</h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('create-lead-form'); ?>" class="btn btn-primary <?php echo $btn_class; ?>">Create Lead Form</a>
                </div>
            </div>
            <div class="box-body">
                <div class="dataTables_wrapper form-inline dt-bootstrap <?php echo $datatable_hide_class; ?>">
                    <table class="table table-bordered table-hover dataTable shadow commonDataTable lead-table" data-url="<?php echo base_url('api/leads/get_lead_forms') ?>" data-responsive="true">
                        <thead>
                            <tr>
                                <th data-sortable="false">Sr.</th>
                                <th id="FormName">Form Name</th>
                                <th id="FormKey">Form Key</th>
                                <th id="ExpiryDate">Expiry Date</th>

                                <?php 
                                    $action_btn = '';
                                    if($subscription_time_left['years'] >= 0 && $subscription_time_left['months'] >= 0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){
                                        $action_btn .= "<button data-lead_form_id='{LeadFormID}' class='btn btn-danger btn-xs delete-lead-form' title='delete'><i class='fa fa-trash'></i></button>";
                                    }
                                ?>

                                <th data-render="true" data-render_html="<a href='<?php echo base_url('manage-leads'); ?>?lead_form_id={LeadFormID}' title='View form details' class='btn btn-info btn-xs'><i class='fa fa-eye'></i></a> <button type='button' title='Share Lead Form' class='btn btn-primary btn-xs share-lead-form' data-toggle='modal' data-target='#leadFormModal' data-form_key='{FormKey}' ><i class='fa fa-share-alt'></i></button> <?php echo $action_btn; ?>">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lead Form Modal -->
<div id="leadFormModal" class="modal fade" role="dialog">
  <div class="modal-dialog">

    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Share Lead</h4>
      </div>
      <div class="modal-body">
        <ul class="nav nav-tabs">
          <li class="active"><a data-loader="false" data-toggle="tab" href="#sharable">Sharable Form</a></li>
          <li><a data-loader="false" data-toggle="tab" href="#embed">Website Embed</a></li>
        </ul>

        <div class="tab-content">
          <div id="sharable" class="tab-pane fade in active">
            <h3>Share following link to your contacts</h3>
            <p class="lead-form-link"></p>
          </div>
          <div id="embed" class="tab-pane fade">
            <h3>Past the following code in your website</h3>
            <p class="lead-form-iframe"></p>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>

  </div>
</div>