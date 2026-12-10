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

		<?php if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){ ?>
        <div class="box box-success">
        	<form action="javascript:void(0)" id="form-filter">
        		<input type="hidden" name="ClientID" value="<?php echo esc($client_id) ?>" id="ClientID">
        		<div class="box-header">
                    <h3 class="box-title">Filters</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="CompanyGST">Your GSTIN
                                    <a href="<?php echo base_url('add-company-service-tax'); ?>" target="_blank">Add Billing Address</a>
                                </label>
                                <select name="CompanyGST" id="CompanyGST" class="form-control">
                                <?php for($i=0;$i<count($company_service_tax_master);$i++){ ?><option value="<?php echo esc($company_service_tax_master[$i]['ServiceTaxIdentificationNumber']); ?>"><?php echo esc($company_service_tax_master[$i]['ServiceTaxIdentificationNumber']); ?></option><?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 col-xs-6">
                            <div class="form-group">
                                <label for="DeliveryDateFrom">Delivery Date from</label>
                                <input type="text" name="DeliveryDateFrom" id="DeliveryDateFrom" class="form-control daterangepicker">
                            </div>
                        </div>
                        <div class="col-md-3 col-xs-6">
                            <div class="form-group">
                                <label for="DeliveryDateTo">Delivery Date to</label>
                                <input type="text" name="DeliveryDateTo" id="DeliveryDateTo" class="form-control daterangepicker">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <div class="pull-right">
                        <button type="button" id="form-reset-btn" class="btn btn-danger">Reset</button>
                        <button type="button" id="form-filter-btn" class="btn btn-warning filter-debit-note">Filter</button>
                    </div>
                </div>
        	</form>
        </div>
        <?php } ?>

		<div class="box box-success">
			<div class="box-header with-border">
				<h3 class="box-title pull-left">Manage Delivery Challans</h3>
				<div class="pull-right">
					<a href="<?php echo base_url('create-delivery-challan'); ?>" class="btn btn-success <?php echo $btn_class; ?>">Create Delivery Challan</a>
					<a href="<?php echo base_url('export-delivery-challans'); ?>" data-loader="false" class="btn btn-warning export-delivery-challans <?php echo $btn_class; ?>">Export Delivery Challans</a>
				</div>
			</div>
			<div class="box-body">
				<div class="dataTables_wrapper form-inline dt-bootstrap table-responsive <?php echo $datatable_hide_class; ?>">
                    <table class="table table-bordered table-hover dataTable shadow commonDataTable" data-url="<?php echo base_url('api/finance/get_delivery_challans') ?>">
                        <thead>
                            <tr>
                                <th data-sortable="false">Sr.</th>
                                <th id="CompanyServiceTaxIdentificationNumber" data-sortable="false">Your GSTIN</th>
                                <th id="ChallanNo">Challan No</th>
                                <th id="PurchaseOrderNo">PO No.</th>
                                <th id="ClientName">Client Name</th>
                                <th id="ClientServiceTaxIdentificationNumber" data-sortable="false">Client GSTIN</th>
                                <th id="DeliveryDate">Delivery Date</th>
                                <th id="TotalPayableAmount">Receivable Amount</th>
                                <th data-render="true" data-render_html='<a href="<?php echo base_url('view-challan-details/'); ?>{DeliveryChallanID}" title="View Debit Note Details" class="btn btn-info btn-xs"><i class="fa fa-eye"></i></a> <a href="<?php echo base_url('download-challan/'); ?>{DeliveryChallanID}" title="Download Challan" class="btn btn-info btn-xs" data-loader="false"><i class="fa fa-download"></i></a> <button type="button" title="Delete Delivery Challan" data-delivery_challan_id="{DeliveryChallanID}" class="btn btn-danger btn-xs delete-delivery-challan"><i class="fa fa-trash"></i></button>' data-sortable="false">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
			</div>
		</div>
	</div>
</div>