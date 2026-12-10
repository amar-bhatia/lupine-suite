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
                <h3 class="box-title">Add Lead</h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('add-lead'); ?>" class="btn btn-primary <?php echo $btn_class; ?>">Add Lead</a>
                    <button type="button" data-toggle="modal" data-target="#importLeadsModal" class="btn bg-maroon <?php echo $btn_class; ?>">Import Leads</button>
                    <a href="<?php echo base_url('export-leads'); ?>" download class="btn btn-info <?php echo $btn_class; ?>">Export Leads</a>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <?php 
                if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){
            ?>
            <div class="box-header">
                <form action="javascript:void(0)" id="form-filter">
                    <input type="hidden" name="LeadID" value="<?php echo(!empty($_GET['LeadID']))?esc($_GET['LeadID']):''; ?>">
                    <input type="hidden" name="LeadFormID" id="LeadFormID" value="<?php echo(!empty($_GET['lead_form_id']))?esc($_GET['lead_form_id']):''; ?>">
                    <div class="row">
                        <div class="col-md-3 col-xs-12">
                            <div class="form-group">
                                <label for="LeadStatusID">Lead Status</label>
                                <select name="LeadStatusID" id="LeadStatusID" class="form-control">
                                    <option value="">Select Lead Status</option>
                                    <?php for($i=0;$i<count($statuses);$i++){ ?>
                                        <option value="<?php echo esc($statuses[$i]['LeadStatusID']) ?>" <?php echo(!empty($_GET['LeadStatus']) && $_GET['LeadStatus'] == $statuses[$i]['LeadStatus'])?'selected':''; ?>><?php echo esc($statuses[$i]['LeadStatus']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-12">
                            <div class="form-group">
                                <label for="SourceID">Source <span class="text-danger">*</span></label>
                                <select name="SourceID" id="SourceID" class="form-control">
                                    <option value="">Select Source</option>
                                    <?php for($i=0;$i<count($sources);$i++){ ?>
                                        <option value="<?php echo esc($sources[$i]['SourceID']); ?>" <?php echo(set_value('SourceID') == $sources[$i]['SourceID'])?'selected':''; ?> >
                                            <?php echo esc($sources[$i]['Source']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-12">
                            <div class="form-group">
                                <label for="RoleID">Role</label>
                                <select name="RoleID" id="RoleID" class="form-control">
                                    <option value="">Select Role</option>
                                    <?php for($i=0;$i<count($roles);$i++){ ?>
                                      <option value="<?php echo esc($roles[$i]['RoleID']); ?>">
                                        <?php echo esc($roles[$i]['Role']) ?>
                                      </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 col-xs-12">
                            <div class="form-group">
                                <label for="LeadAssignedTo">Lead Assigned Status</label>
                                <select name="LeadAssignedTo" id="LeadAssignedTo" class="form-control">
                                    <option value="">Select Assigned Status</option>
                                    <option value="unassigned" <?php echo(!empty($_GET['LeadAssignedStatus']) && $_GET['LeadAssignedStatus'] == 'unassigned')?'selected':''; ?>>Unassigned</option>
                                    <option value="assigned" <?php echo(!empty($_GET['LeadAssignedStatus']) && $_GET['LeadAssignedStatus'] == 'assigned')?'selected':''; ?> >Assigned</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-12">
                            <label for="">&nbsp;</label>
                            <button type="button" id="form-filter-btn" class="btn btn-warning btn-block">Filter</button>
                        </div>
                    </div>
                </form>
            </div>
            <?php } ?>

            <div class="box-body">
                <div class="dataTables_wrapper form-inline dt-bootstrap <?php echo $datatable_hide_class; ?>">
                    <input type="hidden" id="AssignedRegisteredUserID" value="">
                    <input type="hidden" id="LoggedInRegisteredUserID" value="<?php echo esc($user_data['ID']); ?>">
                    <input type="hidden" id="selectedLeadID" value="">
                    <table class="table table-bordered table-hover dataTable shadow commonDataTable lead-table" data-url="<?php echo base_url('api/leads/get_leads') ?>" data-responsive="true">
                        <thead>
                            <tr>
                                <th>Sr.</th>
                                <th data-render="true" data-render_html="<span class='lead-status {lead_status_class}'>{BusinessName}</span>">Business Name</th>
                                <th id="ContactName">Contact Name</th>
                                <th id="Source">Source</th>
                                <th id="ContactNo">Contact No</th>
                                <th id="EmailID">Email ID</th>

                                <?php
                                    if($subscription_time_left['years'] >= 0 && $subscription_time_left['months'] >= 0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){

                                        $lead_assigned_cond['LeadAssignedToEmployee'] = [
                                            'null' => [
                                                'html' => '<button type="button" data-toggle="modal" data-target="#changeAssigneeModal" class="btn btn-success btn-xs fetch-employees" data-lead_id="{LeadID}">Assign</button>'
                                            ],
                                            'default' => [
                                                'html' => '<a href
                                    ="javascript:void(0)" data-toggle="modal" data-target="#changeAssigneeModal" class="fetch-employees" data-assigned_registered_user_id="{LeadAssignedTo}" data-lead_id="{LeadID}" >{LeadAssignedToEmployee}</a>'
                                            ]
                                        ];
                                    }else{
                                        $lead_assigned_cond['LeadAssignedToEmployee'] = [
                                            'null' => ['html' => 'Unassigned'],
                                            'default' => ['html' => '{LeadAssignedToEmployee}']
                                        ];
                                    }
                                ?>

                                <th data-condition_render='<?php echo json_encode($lead_assigned_cond); ?>'>Assigned to</th>
                                <?php 
                                    $action_btn = '';
                                    if($subscription_time_left['years'] >= 0 && $subscription_time_left['months'] >= 0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0 && $user_data['Privilege'] == 'Admin'){
                                        $action_btn .= "<a href='".base_url('edit-lead/')."{LeadID}' class='btn btn-warning btn-xs' title='edit'><i class='fa fa-edit'></i></a> <button data-lead_id='{LeadID}' class='btn btn-danger btn-xs delete-lead' title='delete'><i class='fa fa-trash'></i></button>";
                                    }
                                ?>

                                <th data-render="true" data-render_html="<a href='<?php echo base_url('manage-lead-details/'); ?>{LeadID}' title='Manage lead details' class='btn btn-info btn-xs'><i class='fa fa-cogs'></i></a> <?php echo $action_btn; ?>" data-sortable="false">Action</th>
                                <th id="LeadStatus" class="none">Status</th>
                                <th id="BusinessIndustry" class="none">Industry</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if($subscription_time_left['years'] >= 0 && $subscription_time_left['months'] >= 0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){ ?>
<!-- Save meeting Modal -->
<div id="changeAssigneeModal" class="modal fade" role="dialog">
  <div class="modal-dialog modal-lg">
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"></h4>
      </div>
      <div class="modal-body">
        <div class="row search-employees-container">
          <div class="col-md-6">&nbsp;</div>
          <div class="col-md-6 col-xs-12">
            <div class="form-group">
                <div class="input-group">
                  <input type="text" id="employees-search-bar" class="form-control" placeholder="Search employees">
                  <div class="input-group-btn">
                    <button class="btn btn-default search-employees" type="button">
                      <i class="glyphicon glyphicon-search"></i>
                    </button>
                  </div>
                </div>
              </div>
          </div>
        </div>
        <div class="row employee-person-container"></div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Save</button>
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div id="importLeadsModal" class="modal fade" role="dialog">
  <div class="modal-dialog modal-sm">
    <?php echo form_open_multipart(); ?>
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Import Leads</h4>
      </div>
      <div class="modal-body">
        <div class="form-group">
            <label for="">Lead Excel</label>
            <input type="file" name="LeadExcel">
            <span class="text-danger"><?php echo validation_show_error('LeadExcel'); ?></span>
        </div>
      </div>
      <div class="modal-footer">
        <a href="<?php echo base_url('assets/samples/lead-import-sample.xlsx'); ?>" download class="btn btn-info pull-left">Download format</a>
        <button type="submit" class="btn btn-success">Import</button>
      </div>
    </div>
    <?php echo form_close(); ?>
  </div>
</div>
<?php } ?>