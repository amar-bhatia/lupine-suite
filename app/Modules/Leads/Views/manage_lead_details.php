<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <div class="box-header">
                <h3 class="box-title">Manage Lead Details</h3>
                <a href="<?php echo base_url('manage-leads'); ?>" class="btn btn-primary pull-right">Manage Leads</a>
                <input type="hidden" id="lead-id" value="<?php echo esc($lead_id); ?>">
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-3">
                        <?php echo view('\Modules\Leads\Views\lead_details_navigation'); ?>
                    </div>
                    <div class="col-md-9 lead-tab-details">
                        <h4>Profile Details</h4>
                        <hr>
                        <table class="table table-bordered table-striped">
                            <tr>
                                <th>Business Name</th>
                                <td><?php echo esc($lead_profile_details['BusinessName']) ?></td>
                            </tr>
                            <tr>
                                <th>Role</th>
                                <td><?php echo esc($lead_profile_details['Role']) ?></td>
                            </tr>
                            <tr>
                                <th>Contact Name</th>
                                <td><?php echo esc($lead_profile_details['ContactName']); ?></td>
                            </tr>
                            <tr>
                                <th>Contact No</th>
                                <td><?php echo esc($lead_profile_details['ContactNo']); ?></td>
                            </tr>
                            <tr>
                                <th>Email ID</th>
                                <td><?php echo esc($lead_profile_details['EmailID']); ?></td>
                            </tr>
                            <tr>
                                <th>Lead Value</th>
                                <td><?php echo esc($lead_profile_details['LeadValue']); ?></td>
                            </tr>
                            <tr>
                                <th>Website</th>
                                <td>
                                    <?php  if(!empty($lead_profile_details['Website'])){ ?>
                                        <a href="<?php echo(substr($lead_profile_details['Website'], 0, 7) == "http://" || substr($lead_profile_details['Website'], 0, 8) == "https://")?esc($lead_profile_details['Website']):esc('//'.$lead_profile_details['Website']); ?>" target="_blank"><?php echo esc($lead_profile_details['Website']); ?></a>
                                    <?php } ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Country</th>
                                <td><?php echo($lead_profile_details['CountryName'])?esc($lead_profile_details['CountryName']):''; ?></td>
                            </tr>
                            <tr>
                                <th>State</th>
                                <td><?php echo($lead_profile_details['StateName'])?esc($lead_profile_details['StateName']):''; ?></td>
                            </tr>
                            <tr>
                                <th>City</th>
                                <td><?php echo($lead_profile_details['CityName'])?esc($lead_profile_details['CityName']):''; ?></td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td><?php echo($lead_profile_details['Address'])?esc($lead_profile_details['Address']):''; ?></td>
                            </tr>
                            <tr>
                                <th>Source</th>
                                <td><?php echo esc($lead_profile_details['Source']); ?></td>
                            </tr>
                            <tr>
                                <th>Industry</th>
                                <td><?php echo esc($lead_profile_details['BusinessIndustry']); ?></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><?php echo esc($lead_profile_details['LeadStatus']); ?></td>
                            </tr>
                            <tr>
                                <th>Requirement</th>
                                <td><?php echo safe_html($lead_profile_details['Requirement']); ?></td>
                            </tr>
                            <?php 
                                if(!empty($lead_form_details)){
                                    for($i=0;$i<count($lead_form_details);$i++){
                            ?>
                                <tr>
                                    <th><?php echo esc($lead_form_details[$i]['Question']); ?></th>
                                    <td><?php echo esc($lead_form_details[$i]['Data']); ?></td>
                                </tr>
                            <?php } } ?>
                            <tr>
                                <td colspan="2">
                                    <?php if(!empty($lead_profile_details['Name'])){ ?>
                                        <i>Created By <?php echo esc($lead_profile_details['Name']); ?> on <?php echo esc($lead_profile_details['AddedDate']); ?></i>
                                    <?php }else{ ?>
                                        <i>Form filled by lead on <?php echo esc($lead_profile_details['AddedDate']); ?></i>
                                    <?php } ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>