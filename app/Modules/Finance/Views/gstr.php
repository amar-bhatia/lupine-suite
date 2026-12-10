<div class="row">
    <div class="col-md-12">
        <form action="javascript:void(0)" id="form-filter">
            <div class="box box-success">
            	<div class="box-header">
            		<h3 class="pull-left box-title">Filter</h3>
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
                                <label for="DateFrom">Date from <span class="text-danger">*</span></label>
                                <input type="text" name="DateFrom" id="DateFrom" data-max-date="<?php echo date('Y-m-d'); ?>" class="form-control daterangepicker">
                            </div>
                        </div>
                        <div class="col-md-3 col-xs-6">
                            <div class="form-group">
                                <label for="DateTo">Date to <span class="text-danger">*</span></label>
                                <input type="text" name="DateTo" id="DateTo" data-max-date="<?php echo date('Y-m-d'); ?>" class="form-control daterangepicker">
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-6">
                            <div class="form-group">
                                <label for="InvoiceType">Invoice Type</label>
                                <select name="InvoiceType" id="InvoiceType" class="form-control">
                                    <option value="">Show All</option>
                                    <option value="b2b">Regular B2B</option>
                                    <option value="b2c">B2C</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="button" id="form-filter-btn" class="btn btn-warning pull-right filter-gstr1">Filter</button>
                </div>
            </div>
        </form>
    </div>
</div>


<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <div class="box-header">
                <h3 class="pull-left box-title">GSTR Reports</h3>
                <div class="pull-right">
                    <a href="<?php echo base_url('export-gstr1-excel'); ?>" id="export-gstr1" class="btn btn-success export-excel" data-loader="false">Export GSTR-1</a>
                    <a href="<?php echo base_url('export-gstr3b-excel'); ?>" id="export-gstr3b" class="btn btn-success export-excel" data-loader="false">Export GSTR-3B</a>
                </div>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover dataTable shadow commonDataTable" data-url="<?php echo base_url('api/finance_reports/get_gstr1') ?>" data-responsive="true">
                        <thead>
                            <tr>
                                <th data-sortable="false">Sr.</th>
                                <th id="HSN" data-sortable="false">HSN</th>
                                <th id="ClientServiceTaxIdentificationNumber" data-sortable="false">Customer GST No.</th>
                                <th id="ClientName" data-sortable="false">Client Name</th>
                                <th id="ClientInvoiceDate" data-sortable="false">Invoice Date</th>
                                <th id="TotalAmount" data-sortable="false">Invoice Value</th>
                                <th id="place_of_supply" data-sortable="false">Place Of Supply</th>
                                <th id="invoice_type">Invoice Type</th>
                                <th id="TotalTaxPercentage" data-sortable="false">Rate</th>
                                <th id="taxable_value" data-sortable="false">Taxable Value</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>