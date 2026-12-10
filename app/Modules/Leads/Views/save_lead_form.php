<div class="row">
<div class="col-md-12">
      <div class="box box-success">
            <?php echo form_open_multipart('',['id' => 'create_lead_form']); ?>
            <div class="box-header">
          <h3 class="box-title"><?php echo(!empty($lead_form_id))?'Edit':'Create'; ?> Form</h3>
          <a href="<?php echo base_url('manage-lead-forms'); ?>" class="btn btn-primary pull-right">Manage Lead Forms</a>
      </div>
      <div class="box-body">
            <div class="row">
                  <div class="col-md-4">
                        <div class="form-group">
                              <label for="FormName">Form Name <span class="text-danger">*</span></label>
                              <input type="text" name="FormName" value="<?php echo set_value('FormName'); ?>" class="form-control">
                              <span class="text-danger"><?php echo validation_show_error('FormName'); ?></span>
                        </div>
                  </div>
                  <div class="col-md-4">
                        <div class="form-group">
                              <label for="ExpiryDate">Expiry Date</label>
                              <input type="text" name="ExpiryDate" value="<?php echo set_value('ExpiryDate'); ?>" class="form-control daterangepicker" data-min-date="<?php echo date('Y-m-d'); ?>">
                              <span class="text-danger"><?php echo validation_show_error('ExpiryDate'); ?></span>
                        </div>
                  </div>
                  <div class="col-md-4">
                        <label for="">&nbsp;</label> <br>
                        <button type="button" class="btn btn-success pull-right add-form-field">Add Field</button>
                  </div>
            </div>
            <br>
            <div class="row">
                  <div class="col-md-12">
                        <?php $questions = ['Business Name','Country','State','City','Industry','Role','Requirement']; ?>
                        <div class="table-responsive">
                              <table class="table table-bordered table-striped table-responsive">
                                    <tr>
                                          <th>Sr</th>
                                          <th>Questions</th>
                                          <th>Mandatory</th>
                                    </tr>
                                    <tr>
                                          <td>1</td>
                                          <td>
                                                <input type="checkbox" value="" checked disabled> Name
                                          </td>
                                          <td>Yes</td>
                                    </tr>
                                    <tr>
                                          <td>2</td>
                                          <td>
                                                <input type="checkbox" value="" checked disabled> Email ID/Contact No
                                          </td>
                                          <td>Yes</td>
                                    </tr>
                                    <?php for($i=0;$i<count($questions);$i++){ ?>
                                          <tr>
                                                <td><?php echo $i+3; ?></td>
                                                <td>
                                                      <input type="checkbox" name="Question[]" value="<?php echo esc($questions[$i]); ?>" <?php echo(!empty($_POST['Question']) && in_array($questions[$i],$_POST['Question']))?'checked':''; ?> class="lead-question" > <?php echo esc($questions[$i]); ?>
                                                </td>
                                                <td class="mandatory-container"></td>
                                          </tr>
                                    <?php } ?>
                              </table>
                        </div>
                  </div>
            </div>

            <div id="additional-lead-form-fields"></div>

      </div>
      <div class="box-footer">
            <center>
                  <button type="submit" class="btn btn-success">Save Form</button>
                  <button type="button" class="btn btn-success pull-right add-form-field">Add Field</button>
            </center>
            <div class="clearfix"></div>
      </div>
            <?php echo form_close(); ?>
      </div>
</div>
</div>