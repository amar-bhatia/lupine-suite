<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <div class="box-header">
                <h3 class="pull-left box-title">Challan Details</h3>
                <div class="pull-right">
                    <button type="button" class="btn bg-blue invoice-modal-btn" data-toggle="modal" data-target="#mailDeliveryChallanModal">Mail Challan</button>
                    <a href="<?php echo base_url('download-challan/'.$delivery_challan_id); ?>" class="btn btn-warning" data-loader="false">Download Challan</a>
                    <a href="<?php echo base_url('manage-delivery-challans'); ?>" class="btn btn-info">Manage Challans</a>
                </div>
            </div>
            <div class="box-body pd-3" >
                <div id="invoiceDiv">
                    <?php if(!empty($company_banking_details['CompLogoPath'])){ ?>
                    <div class="row">
                        <div class="col-md-4">
                            <img src="<?php echo file_url($company_banking_details['CompLogoPath']); ?>" alt="<?php echo esc($delivery_challan_data['CompName']) ?> Logo" class="img-responsive" width="100" height="100">
                        </div>
                    </div>
                    <?php } ?>
                    <div class="row">
                        <div class="col-md-6 col-xs-6">
                            <h5><strong>
                                <?php $firm_type = ($delivery_challan_data['FirmType'] != 'NA')?$delivery_challan_data['FirmType']:'';
                                echo esc($delivery_challan_data['CompName'].' '.$firm_type); ?>
                            </strong></h5>
                            <p><?php echo esc($delivery_challan_data['CompanyAddress']); ?></p>
                            <p><?php echo esc($delivery_challan_data['CompanyContactNumber']); ?></p>
                        </div>

                        <div class="col-md-6 col-xs-6">
                            <div class="pull-right">
                                <h5><strong>Delivery Challan</strong></h5>
                                <div class="clearfix"></div>
                                <p>
                                    <?php if(!empty($delivery_challan_data['PurchaseOrderNo'])){ ?>
                                    <b>PO No:</b> <?php echo esc($delivery_challan_data['PurchaseOrderNo']); ?> <br>
                                    <?php } ?>
                                    <b>Challan No:</b> <?php echo esc($delivery_challan_data['ChallanNo']); ?><br>
                                    <?php if(!empty($delivery_challan_data['company_tax_type'])){ ?>
                                    <b><?php echo esc($delivery_challan_data['company_tax_type']); ?>:</b> <?php echo esc($delivery_challan_data['CompanyServiceTaxIdentificationNumber']); ?>
                                    <?php } ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="row pd-t-1">
                        <div class="col-md-3 col-xs-6">
                            <?php $client_firm_type = ($delivery_challan_data['client_FirmType'] != 'NA')?$delivery_challan_data['client_FirmType']:''; ?>
                            <p><b>Ship To:</b></p>
                            <p>
                                <?php echo esc(str_replace('~d','',$delivery_challan_data['ClientName']).' '.$client_firm_type); ?>,
                                <br>
                                <?php echo esc($delivery_challan_data['ClientShippingAddress']); ?>
                            </p>
                        </div>
                        <div class="col-md-3"></div>
                        <div class="clearfix hidden-lg"></div>
                        <div class="col-md-3 col-xs-6 text-right">
                            <p class="white">
                                <b>Contact No:</b> <br>
                                <b>Delivery Date:</b> <br>
                                <?php if(!empty($delivery_challan_data['ServiceTaxType'])){ ?>
                                    <b>Customer <?php echo esc($delivery_challan_data['ServiceTaxType']); ?>:</b>
                                <?php } ?>
                            </p>
                        </div>
                        <div class="col-md-3 col-xs-6 text-right">
                            <p class="">
                                <?php echo esc($delivery_challan_data['ClientContactNo']); ?> <br>
                                <?php echo date('d M Y',strtotime($delivery_challan_data['DeliveryDate'])); ?> <br>

                                <?php echo(!empty($delivery_challan_data['ServiceTaxType']))?esc($delivery_challan_data['ClientServiceTaxIdentificationNumber']):''; ?>
                            </p>
                        </div>
                    </div>

                    <br>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered billing-table">
                                    <tr>
                                        <th>Sr</th>
                                        <th>Particulars</th>
                                        <th>HSN/SAC</th>
                                        <th>Qty</th>
                                        <th>Price Per UOM</th>
                                        <th>Taxable Amount</th>
                                        <th>Discount</th>
                                        <th>Tax(%)</th>
                                        <th>Total Amount</th>
                                    </tr>
                                    <?php 
                                        $pre_tax_total_amount = 0;
                                        $post_tax_total_amount = 0;
                                        $total_paid_amount = 0;
                                        for($i=0;$i<count($delivery_challan_details_data);$i++){ 
                                    ?>
                                        <tr>
                                            <td><?php echo $i+1; ?></td>
                                            <td><?php echo esc($delivery_challan_details_data[$i]['Particular']); ?></td>
                                            <td><?php echo esc($delivery_challan_details_data[$i]['HSN']); ?></td>
                                            <td><?php echo(!empty($delivery_challan_details_data[$i]['Quantity']))?esc($delivery_challan_details_data[$i]['Quantity'].' '.$delivery_challan_details_data[$i]['UOM']):'NA'; ?></td>
                                            <td><?php echo esc($delivery_challan_details_data[$i]['PricePerUnit']); ?></td>
                                            <td>
                                                <?php 
                                                    if(!empty($delivery_challan_details_data[$i]['Quantity'])){
                                                        $pre_tax_amount = $delivery_challan_details_data[$i]['PricePerUnit'] * $delivery_challan_details_data[$i]['Quantity'];
                                                    }else{
                                                        $pre_tax_amount = $delivery_challan_details_data[$i]['PricePerUnit'];
                                                    }

                                                    $pre_tax_amount = $pre_tax_amount - ($pre_tax_amount * $delivery_challan_details_data[$i]['Discount'] / 100);

                                                    $pre_tax_total_amount += $pre_tax_amount;
                                                    echo round($pre_tax_amount,2,PHP_ROUND_HALF_DOWN); 
                                                ?>
                                            </td>
                                            <td>
                                                <?php echo esc($delivery_challan_details_data[$i]['Discount']); ?>%
                                            </td>
                                            <td>
                                                <?php echo(!empty($delivery_challan_details_data[$i]['TotalTaxPercentage']))?$delivery_challan_details_data[$i]['TotalTaxPercentage']:'0'; ?> %
                                            </td>
                                            <td>
                                                <?php 
                                                    $post_tax_total_amount += $delivery_challan_details_data[$i]['TotalAmount'];
                                                    echo esc($delivery_challan_details_data[$i]['TotalAmount']); 
                                                ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </table>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered taxes-table">
                                    <tr>
                                        <th>Sr</th>
                                        <th>Particulars</th>
                                        <th colspan="2" class="text-center">Taxes</th>
                                        <th>Tax Amount</th>
                                    </tr>
                                    <?php 
                                    $total_tax_percentage = 0;
                                    $total_tax_amount = 0;
                                    for($i=0;$i<count($delivery_challan_details_tax_data);$i++){ ?>
                                        <tr>
                                            <td><?php echo $i+1; ?></td>
                                            <td><?php echo esc($delivery_challan_details_tax_data[$i]['Particular']); ?></td>
                                            <td><?php echo esc($delivery_challan_details_tax_data[$i]['Tax']); ?></td>
                                            <td>
                                                <?php echo(!empty($delivery_challan_details_tax_data[$i]['TaxPercentage']))?$delivery_challan_details_tax_data[$i]['TaxPercentage'].'%':''; ?>
                                                    
                                            </td>
                                            <td>
                                                <?php 
                                                    if(!empty($delivery_challan_details_tax_data[$i]['TaxPercentage'])){

                                                        if(!empty($delivery_challan_details_tax_data[$i]['Quantity'])){

                                                            $total_amount = $delivery_challan_details_tax_data[$i]['PricePerUnit'] * $delivery_challan_details_tax_data[$i]['Quantity'];
                                                        }else{
                                                            $total_amount = $delivery_challan_details_tax_data[$i]['PricePerUnit'];
                                                        }


                                                        $total_amount = $total_amount - ($total_amount * $delivery_challan_details_tax_data[$i]['Discount'] / 100);
                                                       
                                                       $tax_amount = floatval($total_amount * $delivery_challan_details_tax_data[$i]['TaxPercentage'] / 100);

                                                       echo round($tax_amount,2,PHP_ROUND_HALF_DOWN);
                                                       $total_tax_amount += $tax_amount;
                                                    }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php 
                                        $total_tax_percentage += $delivery_challan_details_tax_data[$i]['TaxPercentage']; 
                                        } 
                                    ?>
                                    
                                    <tr>
                                        <td colspan="4" class="text-right">
                                            <b>Total Tax Amount</b>
                                        </td>
                                        <td>
                                            <b>
                                                <?php 
                                                    echo round($total_tax_amount,2,PHP_ROUND_HALF_DOWN);
                                                ?>
                                            </b>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <?php if(!empty($delivery_challan_data['CustomerNotes'])){ ?>
                    <div class="row">
                        <div class="col-md-12">
                            <b>Notes:</b> <?php echo esc($delivery_challan_data['CustomerNotes']); ?>
                        </div>
                    </div>
                    <?php } ?>

                    <hr>
                    <div class="row">
                        <div class="col-md-3 col-xs-12">
                            <?php if(!empty($delivery_challan_data['SignatureImgPath'])){ ?>
                            <img src="<?php echo file_url($delivery_challan_data['SignatureImgPath']); ?>" alt="" style="height: 100px;width: 100%;">
                            <?php }else{ ?>
                                <a href="<?php echo base_url('edit-comp-details'); ?>" class="btn btn-success btn-block" target="_blank">Add Signature</a>
                            <?php } ?>
                            <br>
                            <br>
                            <hr style="border: 1px solid #000;">
                        </div>
                        <div class="col-md-5">&nbsp;</div>
                        <div class="col-md-4 col-xs-12">
                            <div class="">
                                <table class="table table-bordered table-striped">
                                    <tr>
                                        <th colspan="2" class="text-center">Total</th>
                                    </tr>
                                    <tr>
                                        <td>Taxable Amount</td>
                                        <td><?php echo esc($pre_tax_total_amount); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Tax Amount</td>
                                        <td>
                                           <?php echo esc($total_tax_amount); ?>
                                        </td>
                                    </tr>
                                    <?php if(!empty($delivery_challan_additional_charges_data)){ 
                                        for($i=0;$i<count($delivery_challan_additional_charges_data);$i++){
                                    ?>
                                        <tr>
                                            <td><?php echo esc($delivery_challan_additional_charges_data[$i]['AdditionalChargeType']); ?></td>
                                            <td><?php echo esc($delivery_challan_additional_charges_data[$i]['Additionalcharge']); ?></td>
                                        </tr>
                                    <?php } } ?>
                                    <tr>
                                        <td>Total Amount</td>
                                        <td><?php echo esc($delivery_challan_data['TotalPayableAmount']); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <a href="<?php echo base_url('download-challan/'.$delivery_challan_id); ?>" download class="btn btn-warning pull-right">Download Challan</a>

            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="mailDeliveryChallanModal" class="modal fade" role="dialog">
  <div class="modal-dialog">

    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Add Receipents</h4>
      </div>
      <div class="modal-body">
        <form action="javascript:void(0)" id="mailForm">
            <input type="hidden" name="ChallanNo" id="ChallanNo" value="<?php echo esc($delivery_challan_data['ChallanNo']); ?>">
            <input type="hidden" name="DeliveryChallanID" id="DeliveryChallanID" value="<?php echo esc($delivery_challan_id); ?>">
            <div class="form-group">
                <label for="Recipents">Recipent</label>
                <input type="text" name="Recipents" value="<?php echo esc($delivery_challan_data['ClientUserEmailID']); ?>" id="Recipents" class="form-control">
                <span class="text-danger"><?php echo validation_show_error('Recipents'); ?></span>
            </div>
            <div class="form-group">
                <label for="CC">CC</label>
                <input type="text" name="CC" value="<?php echo set_value('CC'); ?>" id="CC" class="form-control">
                <span class="text-danger"><?php echo validation_show_error('CC'); ?></span>
            </div>
            <div class="form-group">
                <label for="BCC">BCC</label>
                <input type="text" name="BCC" value="<?php echo set_value('BCC'); ?>" id="BCC" class="form-control">
                <span class="text-danger"><?php echo validation_show_error('BCC'); ?></span>
            </div>
            <div class="form-group">
                <label for="Subject">Subject</label>
                <input type="text" name="Subject" value="Delivery Challan for Your Recent Shipment - <?php echo esc($delivery_challan_data['ClientName']); ?>" id="Subject" class="form-control">
                <span class="text-danger"><?php echo validation_show_error('Subject'); ?></span>
            </div>
            <div class="form-group">
                <label for="Content">Message</label>
                <textarea name="Content" id="Content" class="form-control ckeditor" cols="30" rows="10">Dear <?php echo(!empty($delivery_challan_data['ClientName']))?esc($delivery_challan_data['ClientName']):'Customer'; ?>, <br>

                            We hope this message finds you well. We are writing to inform you that your recent purchase with <?php echo esc($delivery_challan_data['CompName']); ?> has been successfully processed and is ready for delivery. We sincerely appreciate your business and trust that our products will meet your expectations.
                            
                            <br><br>
                            Attached, please find the delivery challan (Challan No: <?php echo esc($delivery_challan_data['ChallanNo']); ?>) outlining the details of this shipment. We kindly request you to review the document to ensure accuracy. Should you have any inquiries or require clarification about the contents of the delivery, please feel free to reach out to us at <?php echo esc($delivery_challan_data['EmailID'].'/'.$delivery_challan_data['CompanyContactNumber']); ?>
                            
                            <br><br>
                            
                            Delivery Challan Details:
                            
                            <ul>
                                <li>Delivery Date: <?php echo esc($delivery_challan_data['DeliveryDate']); ?></li>
                            </ul>

                            Once dispatched, you will receive a confirmation email with tracking details, allowing you to monitor the shipment's progress. <br><br>
                            
                            At <?php echo esc($delivery_challan_data['CompName']); ?>, customer satisfaction is our top priority, and we are committed to delivering a seamless experience. We appreciate your trust in our products and services.
                            <br><br>
                            
                            Thank you for choosing <?php echo esc($delivery_challan_data['CompName']); ?>. We look forward to serving you again in the future.
                            
                            <br><br>
                            Kind regards, <br>

                            <b>Your friends at <?php echo esc($delivery_challan_data['CompName']); ?></b></textarea>
                <span class="text-danger"><?php echo validation_show_error('Content'); ?></span>
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-success mail-delivery-challan-btn">Send Mail</button>
      </div>
    </div>

  </div>
</div>