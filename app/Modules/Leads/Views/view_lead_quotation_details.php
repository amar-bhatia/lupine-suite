<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <div class="box-header">
                <?php 
                    $lead_contact_name = $lead_quotation_data['ContactName'];
                    $lead_business_name = (!empty($lead_quotation_data['BusinessName']))?' from '.$lead_quotation_data['BusinessName']:'';
                ?>
                <h3 class="box-title pull-left">Quotation sent to (<span class="lead-heading"><?php echo esc($lead_contact_name.$lead_business_name); ?></span>) </h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('manage-quotations/'.$lead_quotation_data['LeadID']); ?>" class="btn btn-success">Manage Quotations</a>
                    <button type="button" class="btn btn-info copy-quotation" data-clipboard-target=".quotation-data-table">Copy Quotation <i class="fa fa-copy" aria-hidden="true"></i></button>
                    <a href="<?php echo base_url('download-lead-quotation-pdf/'.$lead_quotation_id); ?>" class="btn btn-warning" download>Download Quotation</a>
                </div>
            </div>
            <div id="invoiceDiv" class="box-body quotation-data-table">
                <?php if(!empty($company_details['CompLogoPath'])){ ?>
                    <div class="row">
                        <div class="col-md-4">
                            <img src="<?php echo file_url($company_details['CompLogoPath']); ?>" alt="<?php echo esc($company_details['CompName']) ?> Logo" class="img-responsive" width="100" height="100">
                        </div>
                    </div>
                <?php } ?>
                <div class="row">
                    <div class="col-md-6">
                        <h5><strong><?php echo esc($company_details['CompName']); ?></strong></h5>
                        <p><?php echo esc($lead_quotation_data['CompBillingAddress']); ?></p>
                        <p><?php echo esc($company_details['ContactNo']); ?></p>
                    </div>
                    <div class="col-md-6 col-xs-6">
                        <div class="pull-right">
                            <h5><strong>Quotation</strong></h5>
                            <div class="clearfix"></div>
                            <p>
                                <b>Quotation No:</b> <?php echo esc($lead_quotation_data['QuotationNo']); ?><br>
                            </p>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <h5><strong>To,</strong></h5>
                        <b><?php echo esc($lead_quotation_data['ContactName']); ?></b><br>
                        <?php echo esc($lead_quotation_data['BusinessName']); ?>,<br>
                        <p><?php echo esc($lead_quotation_data['Address']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <div class="pull-right">
                            <h5><strong>Contact No: </strong> <?php echo esc($lead_quotation_data['ContactNo']); ?></h5>
                            <b>Quotation Date: </b> <?php echo esc($lead_quotation_data['AddedDate']); ?>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-xs-12">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <tr>
                                    <th>Sr</th>
                                    <th>Particular</th>
                                    <th>HSN/SAC</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th>Amt</th>
                                    <th>Taxes</th>
                                    <th>Total Tax Amount</th>
                                </tr>
                                <?php 
                                    $total_amt = 0;
                                    $total_taxable_amount = 0;

                                    for($i=0; $i<count($lead_quotation_details);$i++){
                                        $total_amt +=  $lead_quotation_details[$i]['TotalAmount'];
                                        $particular_amt = $lead_quotation_details[$i]['PricePerUnit'] * $lead_quotation_details[$i]['Quantity'];
                                        $tax_amount = $particular_amt*$lead_quotation_details[$i]['TotalTaxPercentage']/100;
                                        $total_taxable_amount += $tax_amount;
                                ?>
                                    <tr>
                                        <td><?php echo $i+1; ?></td>
                                        <td><?php echo esc($lead_quotation_details[$i]['Particular']); ?></td>
                                        <td><?php echo esc($lead_quotation_details[$i]['HSN']); ?></td>
                                        <td><?php echo esc($lead_quotation_details[$i]['Quantity'].' '.$lead_quotation_details[$i]['UOM']); ?></td>
                                        <td><?php echo esc($lead_quotation_details[$i]['PricePerUnit']); ?></td>
                                        <td><?php echo esc($particular_amt); ?></td>
                                        <td>
                                            <?php echo(!empty($lead_quotation_details[$i]['taxes']))?str_replace(',', '<br>', esc($lead_quotation_details[$i]['taxes'])):''; ?>
                                        </td>
                                        <td><?php echo round($tax_amount,2,PHP_ROUND_HALF_DOWN); ?></td>
                                    </tr>
                                <?php } ?>
                                <tr>
                                    <td colspan="7"><b class="pull-right">Taxable Amount</b></td>
                                    <td><?php echo round($total_taxable_amount,2,PHP_ROUND_HALF_DOWN); ?></td>
                                </tr>
                                
                                <?php if(!empty($lead_quotation_additional_charges)){ 
                                    for ($i=0; $i <count($lead_quotation_additional_charges); $i++) { ?>
                                      <tr>
                                          <td colspan="7">
                                              <b class="pull-right">
                                                  <?php echo esc($lead_quotation_additional_charges[$i]['AdditionalChargeType']); ?>
                                              </b>
                                          </td>
                                          <td><?php echo esc($lead_quotation_additional_charges[$i]['AdditionalCharge']); ?></td>
                                      </tr>  
                                <?php } ?>
                                <?php } ?>
                                <tr>
                                    <td colspan="7">
                                        <b class="pull-right">Total Amount</b>
                                    </td>
                                    <td><?php echo esc($lead_quotation_data['TotalPayableAmount']); ?></td>
                                </tr>
                                <?php if(!empty($lead_quotation_data['TermsAndConditions'])){ ?>
                                <tr>
                                    <td colspan="8">
                                        <b>Terms & Conditions:</b> <br>
                                        <?php echo esc($lead_quotation_data['TermsAndConditions']); ?>
                                    </td>
                                </tr>
                                <?php } ?>
                                <?php if($lead_quotation_data['Notes']){ ?>
                                <tr>
                                    <td><b>Notes:</b> <?php echo esc($lead_quotation_data['Notes']); ?></td>
                                </tr>
                                <?php } ?>
                                <tr>
                                    <td colspan="8" class="text-center"><i><b>THANK YOU</b></i></td>
                                </tr>
                            </table>  
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>