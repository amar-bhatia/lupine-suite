<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <?php echo form_open_multipart('',['id' => 'save_lead_form']); ?>
            <div class="box-header">
                <h3 class="box-title"><?php echo(!empty($lead_id))?'Edit':'Add'; ?> Lead</h3>
                <a href="<?php echo base_url('manage-leads'); ?>" class="btn btn-primary pull-right">Manage Leads</a>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ContactName">Contact Name <span class="text-danger">*</span></label>
                            <input type="text" name="ContactName" value="<?php echo set_value('ContactName'); ?>" class="form-control">
                            <span class="text-danger"><?php echo validation_show_error('ContactName'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="BusinessName">Business Name</label>
                            <input type="text" name="BusinessName" value="<?php echo set_value('BusinessName'); ?>" class="form-control">
                            <span class="text-danger"><?php echo validation_show_error('BusinessName'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="SourceID">Source <span class="text-danger">*</span></label>
                            <select name="SourceID" id="SourceID" class="form-control">
                                <option value="">Select a source</option>
                                <?php for($i=0;$i<count($sources);$i++){ ?>
                                    <option value="<?php echo esc($sources[$i]['SourceID']); ?>" <?php echo(set_value('SourceID') == $sources[$i]['SourceID'])?'selected':''; ?> >
                                        <?php echo esc($sources[$i]['Source']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <span class="text-danger"><?php echo validation_show_error('SourceID'); ?></span>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Contact Details <span class="text-danger">*</span></label>
                            <input type="text" name="ContactNo" id="ContactNo" class="form-control" value="<?php echo set_value('ContactNo'); ?>" placeholder="Contact No">
                            <span class="text-danger"><?php echo validation_show_error('ContactNo'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="EmailID">&nbsp;</label>
                            <input type="text" name="EmailID" value="<?php echo set_value('EmailID'); ?>" id="EmailID" class="form-control" placeholder="Email ID">
                            <span class="text-danger"><?php echo validation_show_error('EmailID'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="Website">Website</label>
                            <input type="text" name="Website" value="<?php echo set_value('Website'); ?>" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="row">
<input type="hidden" name="CountryID" id="CountryID" class="country" value="101"> <!-- India only -->
<div class="col-md-4">
                        <div class="form-group">
                            <label for="StateID">State</label>
                            <select name="StateID" class="form-control bs_multiselect state" data-non-selected-text="Select State" data-selected_state="<?php echo set_value('StateID'); ?>">
                                <option value="">Select State</option>
                            </select>
                            <span class="text-danger"><?php echo validation_show_error('StateID'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="CityID">City</label>
                            <select name="CityID" class="form-control bs_multiselect city" data-non-selected-text="Select City" data-selected_city="<?php echo set_value('CityID'); ?>">
                                <option value="">Select City</option>
                            </select>
                            <span class="text-danger"><?php echo validation_show_error('CityID'); ?></span>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="BusinessIndustryID">Industry <a href="javascript:void(0)" data-toggle="modal" data-target="#saveIndustryModal">Add Industry</a></label>
                            <select name="BusinessIndustryID" id="BusinessIndustryID" class="form-control bs_multiselect">
                                <option value="">Select Industry</option>
                                <?php for($i=0;$i<count($business_industries);$i++){ ?>
                                    <option value="<?php echo esc($business_industries[$i]['BusinessIndustryID']); ?>" <?php echo(set_value('BusinessIndustryID') == $business_industries[$i]['BusinessIndustryID'])?'selected':''; ?>>
                                        <?php echo esc($business_industries[$i]['BusinessIndustry']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <span class="text-danger"><?php echo validation_show_error('BusinessIndustryID'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="LeadStatusID">Status <span class="text-danger">*</span></label>
                            <select name="LeadStatusID" id="LeadStatusID" class="form-control">
                                <option value="">Select Status</option>
                                <?php for($i=0;$i<count($statuses);$i++){ ?>
                                <option value="<?php echo esc($statuses[$i]['LeadStatusID']) ?>" <?php echo(set_value('LeadStatusID') == $statuses[$i]['LeadStatusID'])?'selected':''; ?>><?php echo esc($statuses[$i]['LeadStatus']) ?></option>
                                <?php } ?>
                            </select>
                            <span class="text-danger"><?php echo validation_show_error('LeadStatusID'); ?></span>
                        </div>
                    </div>
                    <?php if(empty($lead_id)){ ?>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="LeadAssignedTo">Assign To</label>
                            <select name="LeadAssignedTo" id="LeadAssignedTo" class="form-control">
                                <option value="">Self (Default)</option>
                                <?php for($i=0;$i<count($employees);$i++){ ?>
                                <option value="<?php echo esc($employees[$i]['ID']); ?>" <?php echo(set_value('LeadAssignedTo') == $employees[$i]['ID'])?'selected':''; ?>><?php echo esc($employees[$i]['Name']) ?></option>
                                <?php } ?>
                            </select>
                            <span class="text-danger"><?php echo validation_show_error('LeadAssignedTo'); ?></span>
                        </div>
                    </div>
                    <?php } ?>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Lead Value</label>
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-bank"></i></span>
                                <input type="text" value="<?php echo set_value('LeadValue'); ?>" id="LeadValue" class="form-control" name="LeadValue" placeholder="Lead Value">
                            </div>
                            <span class="text-danger"><?php echo validation_show_error('LeadValue'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                          <label for="">Select Role <a href="javascript:void(0)"  data-toggle="modal" data-target="#saveRoleModal">Add Role</a></label>
                          <select name="RoleID" id="RoleID" class="form-control bs_multiselect">
                            <option value="">Select Role</option>
                            <?php for($i=0;$i<count($roles);$i++){ ?>
                              <option value="<?php echo esc($roles[$i]['RoleID']); ?>" <?php echo($roles[$i]['RoleID'] == set_value('RoleID'))?'selected':''; ?> >
                                <?php echo esc($roles[$i]['Role']) ?>
                              </option>
                            <?php } ?>
                          </select>
                          <span class="text-danger"><?php echo validation_show_error('RoleID'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="Address">Address</label>
                            <textarea name="Address" id="Address" cols="30" rows="5" class="form-control"><?php echo set_value('Address') ?></textarea>
                            <span class="text-danger"><?php echo validation_show_error('address'); ?></span>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <label for="Requirement">Requirement <span class="text-danger">*</span></label>
                        <textarea name="Requirement" id="Requirement" class="ckeditor" cols="30" rows="10"><?php echo set_value('Requirement'); ?></textarea>
                        <span class="text-danger"><?php echo validation_show_error('Requirement'); ?></span>
                    </div>
                </div>
            </div>
            <div class="box-footer">
                <button type="submit" class="btn btn-success pull-right">Save Lead</button>
            </div>
            <?php echo form_close() ?>
        </div>
    </div>
</div>