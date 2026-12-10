<?php 
    $btn_class = '';
    $datatable_hide_class = '';
    if($subscription_time_left['years'] >= 0 && $subscription_time_left['months'] >= 0 && $subscription_time_left['days'] <= 0 && $subscription_time_left['hours'] <= 0 && $subscription_time_left['minutes'] <= 0 && $subscription_time_left['seconds'] <= 0){
        $btn_class .= 'disabled';
        $datatable_hide_class = 'datatable-hide-search';
    }
?>

<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <div class="box-header">
                <h3 class="box-title">Meetings (<?php echo esc($lead_details['BusinessName']); ?>)</h3>
                <div class="pull-right">
                    <button class="btn btn-success <?php echo $btn_class; ?> " data-toggle="modal" data-target="#savemeetingModal"><i class="fa fa-plus"></i> Add New Meeting</button>
                    <a href="<?php echo base_url('manage-leads'); ?>" class="btn btn-primary">Manage Leads</a>
                </div>
            </div>
            <div class="box-body">
                <input type="hidden" id="lead-id" value="<?php echo esc($lead_id); ?>">
                <div class="row">
                    <div class="col-md-3">
                        <?php echo view('\Modules\Leads\Views\lead_details_navigation'); ?>
                    </div>
                    <div class="col-md-9 meeting-tab-details">
                        <h4>Meeting History</h4>
                        <hr>
                        <p id="meeting-log-error"></p>
                        <ul class="timeline">

                        </ul>
                        <br>
                        <center>
                            <button type="button" class="btn btn-info load-previous-meetings hide" data-offset="10">Load previous</button>
                        </center>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if($subscription_time_left['years'] >= 0 && $subscription_time_left['months'] >= 0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){ ?>
<!-- Save meeting Modal -->
<div id="savemeetingModal" class="modal fade <?php echo(!empty(validation_errors()))?'show-modal':''; ?>" role="dialog">
  <div class="modal-dialog">
    <?php echo form_open_multipart('',['id' => 'save_lead_meeting']); ?>
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Add Meeting</h4>
      </div>
      <div class="modal-body">
        <div class="row">
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="MeetingDate">Meeting Date <span class="text-danger">*</span></label>
                    <input type="text" name="MeetingDate" class="form-control daterangepicker" data-time-picker="true">
                    <span class="text-danger"><?php echo validation_show_error('MeetingDate'); ?></span>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="Description">Description <span class="text-danger">*</span></label>
                    <textarea name="Description" id="Description" cols="30" rows="3" class="form-control"><?php echo set_value('Description'); ?></textarea>
                    <span class="text-danger"><?php echo validation_show_error('Description'); ?></span>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="MeetingLocationID">Meeting Location <span class="text-danger">*</span></label>
                    <select name="MeetingLocationID" id="MeetingLocationID" class="form-control">
                        <?php for($i=0;$i<count($meeting_types);$i++){ ?>
                            <option value="<?php echo esc($meeting_types[$i]['MeetingLocationID']); ?>" <?php echo($meeting_types[$i]['MeetingLocationID'] == set_value('MeetingLocationID'))?'selected':''; ?> >
                                <?php echo esc($meeting_types[$i]['MeetingLocation']); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <span class="text-danger"><?php echo validation_show_error('MeetingLocationID'); ?></span>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="MeetingStatusID">Meeting Status <span class="text-danger">*</span></label>
                    <select name="MeetingStatusID" id="MeetingStatusID" class="form-control">
                        <option value="">Select meeting status</option>
                        <?php for($i=0;$i<count($meeting_statuses);$i++){ ?>
                            <option value="<?php echo esc($meeting_statuses[$i]['MeetingStatusID']); ?>" <?php echo($meeting_statuses[$i]['MeetingStatusID'] == set_value('MeetingStatusID'))?'selected':''; ?> >
                                <?php echo esc($meeting_statuses[$i]['MeetingStatus']); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <span class="text-danger"><?php echo validation_show_error('MeetingStatusID'); ?></span>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Save</button>
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
    <?php echo form_close(); ?>
  </div>
</div>
<?php } ?>