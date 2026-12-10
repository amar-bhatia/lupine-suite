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
                <h3 class="box-title">Calls (<span class="lead-heading"><?php echo esc($lead_contact_name.$lead_business_name); ?></span>) </h3>
                <div class="pull-right">
                    <button class="btn btn-success <?php echo $btn_class; ?> " data-toggle="modal" data-target="#saveCallModal"><i class="fa fa-plus"></i> Add New Call</button>
                    <a href="<?php echo base_url('manage-leads'); ?>" class="btn btn-primary">Manage Leads</a>
                </div>
            </div>
            <div class="box-body">
                <input type="hidden" id="lead-id" value="<?php echo esc($lead_id); ?>">
                <div class="row">
                    <div class="col-md-3">
                        <?php echo view('\Modules\Leads\Views\lead_details_navigation'); ?>
                    </div>
                    <div class="col-md-9 call-tab-details">
                        <h4>Call History</h4>
                        <hr>
                        <p id="call-log-error"></p>
                        <ul class="timeline">

                        </ul>
                        <br>
                        <center>
                            <button type="button" class="btn btn-info load-previous-calls hide" data-offset="10">Load previous</button>
                        </center>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if($subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){ ?>
<!-- Save call Modal -->
<div id="saveCallModal" class="modal fade <?php echo(!empty(validation_errors()))?'show-modal':''; ?>" role="dialog">
  <div class="modal-dialog">
    <?php echo form_open_multipart('',['id' => 'save_lead_call']); ?>
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Add Call</h4>
      </div>
      <div class="modal-body">
        <div class="row">
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="CallDate">Call Date <span class="text-danger">*</span></label>
                    <input type="text" name="CallDate" value="<?php echo(set_value('CallDate'))?set_value('CallDate'):date('Y-m-d H:i'); ?>" class="form-control daterangepicker" data-time-picker="true">
                    <span class="text-danger"><?php echo validation_show_error('CallDate'); ?></span>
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
                    <label for="CallType">Call Type <span class="text-danger">*</span></label>
                    <select name="CallType" id="CallType" class="form-control">
                        <option value="Incoming" <?php echo(set_value('Incoming'))?'selected':''; ?> >Incoming</option>
                        <option value="Outgoing" <?php echo(set_value('Outgoing'))?'selected':''; ?> >Outgoing</option>
                    </select>
                    <span class="text-danger"><?php echo validation_show_error('CallType'); ?></span>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="CallStatusID">Call Status <span class="text-danger">*</span></label>
                    <select name="CallStatusID" id="CallStatusID" class="form-control">
                        <option value="">Select call status</option>
                        <?php for($i=0;$i<count($call_statuses);$i++){ ?>
                            <option value="<?php echo esc($call_statuses[$i]['CallStatusID']); ?>"><?php echo esc($call_statuses[$i]['CallStatus']); ?></option>
                        <?php } ?>
                    </select>
                    <span class="text-danger"><?php echo validation_show_error('CallStatusID'); ?></span>
                </div>
            </div>
        </div>
        <div id="callReminder" class="row hide">
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="CallReminderDate">Set Reminder Date</label>
                    <input type="text" name="CallReminderDate" value="<?php echo set_value('CallReminderDate'); ?>" id="CallReminderDate" class="form-control daterangepicker"  data-time-picker="true" data-min-date="<?php echo date('Y-m-d H:i'); ?>">
                    <span class="text-danger"><?php echo validation_show_error('CallReminderDate'); ?></span>
                </div>
            </div>
            <div class="col-xs-12">
                <div class="form-group">
                    <label for="CallTask">Reminder Message</label>
                    <textarea name="CallTask" id="CallTask" cols="30" rows="5" class="form-control"><?php echo set_value('CallTask'); ?></textarea>
                    <span class="text-danger"><?php echo validation_show_error('CallTask'); ?></span>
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