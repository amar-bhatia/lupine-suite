function sumParticular(here){
	var total = 0;
	var grand_total = 0;
	var total_deductible_percentage = 0;
	var total_particular_amt = 0;
	var total_particular_amt_post_tax = 0;
	var total_additional_charges = 0;

	$('.charge').each(function(){
		total_additional_charges += ($(this).val() != '')?parseFloat($(this).val()):0;
	});

	$('.total').each(function(){
		var uom = $(this).parent().parent().parent().parent().parent().find('.uom').val();
		if(uom != ''){
			var qty = $(this).parent().parent().parent().parent().parent().find('.qty').val();
				qty = (qty != '')?parseFloat(qty):0;
		}else{
			var qty = 1;
		}

		var price_per_unit = $(this).parent().parent().parent().parent().parent().find('.price-per-unit').val();
		var price_per_unit = (price_per_unit)?parseFloat(price_per_unit):0;
		var discount = $(this).parent().parent().parent().parent().parent().find('.discount').val();
		var discount = (discount)?parseFloat(discount):0;
		var amount = qty * price_per_unit;

		var discounted_price = 0;
		if(discount != 0){
			var discounted_price = amount * discount / 100;
			amount = amount - discounted_price;
		}

		var tax = 0;

		$(this).parent().parent().parent().parent().parent().find('.tax-percentage').each(function(){
		if($(this).val() != ''){
				tax += parseFloat($(this).val());
			}
		});

		var tax_percentage_amount = amount * tax / 100;
		var post_tax_total = amount + tax_percentage_amount;

		$(this).parent().parent().parent().parent().parent().find('.amount').val(amount.toFixed(2));

		$(this).val(post_tax_total.toFixed(2));

		var total_amount = ($(this).val() != '')?parseFloat($(this).val()):0;
		total_particular_amt += amount;
		total_particular_amt_post_tax += total_amount;
		grand_total += total_amount;
	});

	$('.deductible-percentage').each(function(){
		if($(this).val() != ''){
			total_deductible_percentage += parseFloat($(this).val());
		}
	});

	grand_total += total_additional_charges;

	if(total_deductible_percentage != '' && total_deductible_percentage > 0){
		var amount_deductible_at_source = total_particular_amt *total_deductible_percentage/100;
	}else{
		amount_deductible_at_source = 0;
	}

	var receivable_amt = (grand_total - amount_deductible_at_source);

	$('#grandTotal').val(grand_total.toFixed(2));
	$('.total-particular-amt-post-tax').html(total_particular_amt_post_tax.toFixed(2));
	$('.total-bill-amt').html(grand_total.toFixed(2));
	$('.total-deductible-amt').html(amount_deductible_at_source.toFixed(2));
	$('.total-receivable-amt').html(receivable_amt.toFixed(2));
}

$(document).on('keyup','.qty,.price-per-unit,.tax-percentage,.discount', function(){
	if($(this).hasClass('tax-percentage')){
		sumParticular($(this).parent().parent().parent().parent().parent().parent().parent().parent().parent());
	}else{
		sumParticular($(this).parent().parent().parent().parent());
	}
});

$(document).on('change', '.qty,.price-per-unit,.tax-percentage,.discount', function(){
	$(this).trigger('keyup');
});

$(document).on('click','.add-particular', function(){
	var particular_count = parseInt($('.remove-particular-btn-container').length);
	var billing_detail_count = particular_count + 1;
	var particular_tax_key = Math.floor(1000 + Math.random() * 9000);
	var particulars = $('.particular-container .particular-selector:eq(0)').html();
	var particulars_html = '<select name="Particular[]" id="particular-'+particular_tax_key+'" class="form-control particular-selector bs_multiselect">'+particulars+'</select>';

	var uom = $('.particular-container .uom:eq(0)').html();
	var uom_html = '<select name="UOM[]" id="uom-'+particular_tax_key+'" class="form-control uom">'+uom+'</select>';

	var html = '<div class="panel panel-default"> <div class="panel-heading"> <h4 class="pull-left">Detail '+billing_detail_count+'</h4> <div class="pull-right"><button type="button" class="btn btn-success pull-left add-particular">Add Particular</button><div class="remove-particular-btn-container pull-left"></div></div> <div class="clearfix"></div> </div> <div class="panel-body"> <div class="row"> <div class="col-md-4"> <input type="hidden" name="ParticularTaxKey[]" value="'+particular_tax_key+'" class="particular-tax-key"> <div class="form-group"> <label for="">Particular <span class="text-danger">*</span> <a href="javascript:void(0)" data-toggle="modal" data-target="#saveItemModal">Add Item</a> </label></label> '+particulars_html+'<input type="hidden" name="ItemType[]" class="item-type"><input type="hidden" name="ItemCategory[]" class="item-category"></div> </div> <div class="col-md-2"> <div class="form-group"><label for="">HSN/SAC <span class="text-danger">*</span></label> <input type="text" name="HSN[]" value="" id="hsn-'+particular_tax_key+'" class="form-control hsn-code"> </div> </div> <div class="col-md-2"> <div class="form-group"> <label for="">Quantity <span class="text-danger">*</span></label> <input type="text" name="Quantity[]" value="" id="qty-'+particular_tax_key+'" min="1" class="form-control qty"> </div> </div> <div class="col-md-2"><div class="form-group"><label>UOM</label>'+uom_html+'</div></div> <div class="col-md-2"> <div class="form-group"> <label for="">Price per unit <span class="text-danger">*</span></label> <input type="text" name="PricePerUnit[]" value="" id="price-per-unit-'+particular_tax_key+'" min="1" class="form-control price-per-unit"> </div> </div> <div class="clearfix"></div> <div class="col-md-2"> <div class="form-group"> <label for="">Amount</label> <input type="text" name="Amount[]" readonly value="" class="form-control amount"> </div> </div> <div class="col-md-4"><div class="form-group"><label for="Discount">Discount (%)</label><input type="text" class="form-control discount" name="Discount[]" placeholder="Discount"></div></div> </div> <br> <div class="row"><div class="col-md-6"> <div class="panel panel-default"> <div class="panel-heading"> <h4 class="pull-left">Taxes (Detail '+billing_detail_count+') </h4> <button type="button" class="btn bg-olive pull-right add-tax">Add</button> <div class="clearfix"></div> </div> <div class="panel-body"> <div class="row tax-container"> <div class="col-md-5 col-xs-4"> <div class="form-group"> <label for="">Tax Name</label> <input type="text" name="Tax['+particular_tax_key+'][]" value="" id="tax-'+particular_tax_key+'" class="tax form-control"> </div> </div> <div class="col-md-5 col-xs-6"> <label for="">Tax Rate (%)</label> <div class="form-group"> <div class="input-group"> <input type="text" name="TaxPercentage['+particular_tax_key+'][]" value="" id="tax-percentage-'+particular_tax_key+'" class="form-control tax-percentage"> <span class="input-group-addon">%</span> </div> </div> </div> <div class="col-md-2 col-xs-1"><div class="form-group remove-tax-btn-container"></div></div> </div> </div> </div> </div><div class="col-md-4"> <div class="form-group"><label for="SerialNo">Serial No</label><input type="text" name="SerialNo[]" value="" class="form-control"></div> <div class="form-group"><div class="input-group"> <span class="input-group-addon">Total</span> <input type="text" name="Total" value="" readonly id="Total" class="form-control total"> </div></div> </div> </div> </div> </div>';
	
	$('.particular-container').append(html);
	initInvoiceTaxPanels();
	$("particular-"+particular_tax_key).val('');
	bs_multiselect_init();
	if($('.expense-heading-container .remove-particular-btn').length == 0 || $('.expense-heading-container .remove-particular-btn-container').length > 1){
		var button_html = '<button type="button" class="btn btn-danger pull-right remove-particular-btn">Remove</button>';
		$('.remove-particular-btn-container').html(button_html);
	}
});

$(document).on('click','.remove-particular-btn', function(){
	$(this).parent().parent().parent().parent().remove();
	if($('.remove-particular-btn').length == 1){
		$('.remove-particular-btn').remove();
	}

	sumParticular($(this).parent().parent().parent().parent());
});

$(document).on('click','.add-tax', function(){
	var random_id = Math.floor(1000 + Math.random() * 9000);

	var particular_tax_key = $(this).parent().parent().parent().parent().parent().find('.particular-tax-key').val();
	var tax_name_html = (particular_tax_key != undefined)?'['+particular_tax_key+']':'';
	
	var html = '<div class="row tax-container"><div class="col-md-5 col-sm-5 col-xs-12"><div class="form-group"> <label> Tax Name</label><input type="text" name="Tax'+tax_name_html+'[]" id="tax-'+random_id+'" placeholder="E.g: GST" class="tax form-control"></div></div><div class="col-md-5 col-sm-5 col-xs-12"><div class="form-group"><label> Tax Rate (%)</label> <div class="input-group"> <input type="text" name="TaxPercentage'+tax_name_html+'[]" value="" placeholder="E.g: 18" id="tax-percentage-'+random_id+'" class="form-control tax-percentage"> <span class="input-group-addon">%</span> </div></div></div> <div class="col-md-2 col-sm-2 col-xs-12"> <div class="form-group remove-tax-btn-container"></div> </div> </div>';
	$(this).parent().parent().find('.panel-body').append(html);

	if($(this).parent().parent().find('.remove-tax-btn-container').length > 1){
		var button_html = '<label for="">&nbsp;</label> <br> <button type="button" class="btn btn-danger btn-xs btn-block remove-tax-btn" data-particular_tax_key="'+particular_tax_key+'"><i class="fa fa-minus hidden-xs"></i><span class="hidden-lg hidden-md hidden-sm">Remove</span></button>';
		$(this).parent().parent().find('.remove-tax-btn-container').html(button_html);
	}
});

$(document).on('click','.remove-tax-btn', function(){
	var particular_tax_key = $(this).attr('data-particular_tax_key');
	$(this).parent().parent().parent().remove();

	sumParticular($('.remove-tax-btn[data-particular_tax_key="'+particular_tax_key+'"]').parent().parent().parent().parent().parent().parent().parent().parent());

	if($('.remove-tax-btn[data-particular_tax_key="'+particular_tax_key+'"]').length <= 1){
		$('.remove-tax-btn[data-particular_tax_key="'+particular_tax_key+'"]').parent().empty();
	}	
});

$(document).on('click','.delete-invoice', function(){
    var invoice_id = $(this).attr('data-invoice_id');

 	swal({
	    title: "Are you sure?",
	    text: "This will be permanently deleted from our system.!",
	    icon: "warning",
	    buttons: true,
	    dangerMode: true,
	  }).then((willDelete) => {
	    if (willDelete) {
	      swal("Please wait, your invoice is being deleted!", {
	        icon: "info",
	      });

	      window.location.href = base_url('delete-invoice/'+invoice_id);
	    } else {
	      swal("Your invoice is safe!");
	    }
  	});
});

$(document).on('click','.print', function(){
	var convertMeToImg = $('#invoiceDiv')[0];

	html2canvas(convertMeToImg).then(function(canvas) {
	    // $('#resultsDiv').append(canvas);
	    saveAs(canvas.toDataURL(), 'invoice.png');
	});
});

function saveAs(uri, filename) {

    var link = document.createElement('a');

    if (typeof link.download === 'string') {

        link.href = uri;
        link.download = filename;

        //Firefox requires the link to be in the body
        document.body.appendChild(link);

        //simulate click
        link.click();

        //remove the link when done
        document.body.removeChild(link);

    } else {

        window.open(uri);

    }
}

$('#ClientInvoiceDate.daterangepicker,#InvoiceDateFrom').on('apply.daterangepicker', function(ev, picker) {
    var invoice_date_from = picker.startDate.format('YYYY-MM-DD');
    var invoice_date_to = moment(invoice_date_from, "YYYY-MM-DD").format('YYYY-MM-DD');
    
    $('#ClientInvoiceDueDate.daterangepicker,#InvoiceDateTo.daterangepicker').val(invoice_date_to).attr('data-min-date',invoice_date_to);
    daterangepicker('#ClientInvoiceDueDate.daterangepicker,#InvoiceDateTo.daterangepicker');
});

$(document).on('click','.amount-filter-box', function(){
	var filter = $(this).attr('data-filter');
	$('#amountFilter').val(filter);
	$('#form-filter-btn').trigger('click');
});

$(document).on('click','.add-item-tax', function(){
	var html = '<div class="row"><div class="col-md-5 col-xs-4"><div class="form-group"> <label>Tax Name</label><input type="text" name="Tax[]" placeholder="E.g: GST" class="form-control tax-field"></div></div><div class="col-md-5 col-xs-6"><div class="form-group"><label>Tax Rate(%)</label> <div class="input-group"> <input type="text" name="TaxPercentage[]" value="" class="form-control tax-percentage tax-percentage-field"> <span class="input-group-addon">%</span> </div></div></div> <div class="col-md-2 col-xs-1"> <div class="form-group remove-item-tax-btn-container"></div> </div> </div>';
	$(this).parent().parent().find('.panel-body').append(html);

	if($(this).parent().parent().find('.remove-item-tax-btn-container').length > 1){
		var button_html = '<label for="">&nbsp;</label> <br> <button type="button" class="btn btn-danger btn-xs remove-item-tax-btn"><i class="fa fa-minus"></i></button>';
		$(this).parent().parent().find('.remove-item-tax-btn-container').html(button_html);
	}
});

$(document).on('click','.remove-item-tax-btn', function(){
	if($('.remove-item-tax-btn').length > 1){
		$(this).parent().parent().parent().remove();
	}

	if($('.remove-item-tax-btn').length <= 1){
		$('.remove-item-tax-btn').parent().empty();
	}	
});

$(document).on('click','.save-item', function(){
 	var form_data = $('#saveItemModal #itemForm').serializeArray();
 	var here = $(this);

 	$('#saveItemModal .modal-body .text-danger').empty();

 	$.ajax({
        url: base_url('api/item/save_item'),
        data: form_data,
        type: "POST",
        dataType: "json",
        beforeSend: function(){
        	here.html('Saving...').removeClass('btn-success save-item').addClass('btn-default');
        },
        error: function(response){
        	var err = response.responseJSON.err;

        	if(err != undefined && err != ''){
        		$.each(err, function(index, item){
        			var error_html = '<span class="text-danger">'+escapeHtml(item)+'</span>';
        			$('#'+index+'-field').after(error_html);
        		});

        		var tax_error_html = '<span class="text-danger">Tax field is required</span>';
        		$('#saveItemModal .modal-body .panel-body input[name="Tax[]"]').each(function(index){
        			if(err['Tax.'+index]){
        				$(this).after(tax_error_html);
        			}
        		});

        		var tax_percentage_error_html = '<span class="text-danger">Tax Rate field is required</span>';
        		$('#saveItemModal .modal-body .panel-body input[name="TaxPercentage[]"]').each(function(index){
        			if(err['TaxPercentage.'+index]){
        				$(this).parent().after(tax_percentage_error_html);
        			}
        		});

        	}else{
        		swal(response.responseJSON.msg,'', "error");
        	}

        	here.html('Save').removeClass('btn-default').addClass('save-item btn-success');
        },
        success: function (response) {
        	var item_name = $('#saveItemModal .modal-body #Item-field').val();
        	var item_price = $('#saveItemModal .modal-body #Price-field').val();
        	var item_buying_price = $('#saveItemModal .modal-body #BuyingPrice-field').val();
        	var item_hsn = $('#saveItemModal .modal-body #HSN-field').val();
        	var taxes = $('#saveItemModal .tax-field').map(function(){
        	    var tax_name = $(this).val();
		 		var tax_percentage = $(this).parent().parent().parent().find('.tax-percentage-field').val()
		 		
		 		if(tax_name != '' && tax_percentage != ''){
		 		    return tax_name+':'+tax_percentage;   
		 		}
		 	}).get().join('|');
		 	var item_barcode_no = $('#saveItemModal .modal-body #BarcodeNo-field').val();
		 	
		 	var item_name_html = '<option value="'+escapeHtml(item_name)+'" data-price="'+escapeHtml(item_price)+'" data-buying_price="'+escapeHtml(item_buying_price)+'" data-hsn="'+escapeHtml(item_hsn)+'" data-taxes="'+escapeHtml(taxes)+'" data-barcode_no="'+escapeHtml(item_barcode_no)+'">'+escapeHtml(item_name)+'</option>';

		 	$('.particular-container .particular-selector,.po-particular-container .po-particular-selector').append(item_name_html);

		 	var container_html = '<li><a tabinde="0"><label class="radio" title="'+escapeHtml(item_name)+'"><input type="radio" value="'+escapeHtml(item_name)+'" data-price="'+escapeHtml(item_price)+'" data-buying_price="'+escapeHtml(item_buying_price)+'" data-hsn="'+escapeHtml(item_hsn)+'" data-taxes="'+escapeHtml(taxes)+'" data-barcode_no="'+escapeHtml(item_barcode_no)+'" data-item_qty="0">'+escapeHtml(item_name)+'</label></a></li>';

		 	$('.particular-container .multiselect-container,.po-particular-container .multiselect-container').append(container_html);

        	$("#saveItemModal").modal("hide");
        	$('#saveItemModal .modal-body .panel-body .row:gt(0)').remove();
 			$('#saveItemModal .form-control').val('');
 			here.html('Save').removeClass('btn-default').addClass('save-item btn-success');
        	swal(response.msg,'', "success");
        }
    });
});

$(document).on('change','.particular-selector', function(){
	var here = $(this);
	var particular = $(this).val();
	var particular_id = $(this).attr('id');
	var company_gst_no = $('#CompanyServiceTaxIdentificationNumber').val();
	var customer_gst = $('#ClientServiceTaxIdentificationNumber').val();
	var vendor_gst = $('#VendorServiceTaxIdentificationNumber').val();

	company_gst_no = (company_gst_no != '' && company_gst_no != null)?company_gst_no.slice(0, 2):'';
	customer_gst = (customer_gst != '' && customer_gst != null)?customer_gst.slice(0, 2):'';
	vendor_gst = (vendor_gst != '' && vendor_gst != null)?vendor_gst.slice(0, 2):'';


	if($(this).val() != ''){
		$('.particular-selector').each(function(){
			if($(this).val() == particular && $(this).attr('id') != particular_id){
				here.val('');
				
				$('#'+particular_id+'.bs_multiselect').multiselect('destroy');
				bs_multiselect_init('#'+particular_id+'.bs_multiselect');

				swal('Duplicate particular selected','This item has already been selected. Please update the qty if you need to.', "error");
				return false;
			}	
		});
	}

	var item = $(this).find(':selected').html();
	var item_qty = $(this).find('option:selected').attr('data-item_qty');
	var item_type = $(this).find(':selected').attr('data-item_type');
	var item_category = $(this).find(':selected').attr('data-item_category');
	var uom = $(this).find(':selected').attr('data-uom');
	var barcode_no = $(this).find(':selected').attr('data-barcode_no');
	var buying_price = $(this).find(':selected').attr('data-buying_price');
	var price = $(this).find(':selected').attr('data-price');
	var hsn = $(this).find(':selected').attr('data-hsn');
	var taxes = $(this).find(':selected').attr('data-taxes');
	var taxes_arr = (taxes != undefined && taxes != '')?taxes.split('|'):[];
	var active_detail_section = $(this).parent().parent().parent().parent().parent();

	/* India GST: the item carries ONE rate; the split (CGST+SGST / UTGST / IGST) comes from the two states. */
	applyGstToSection(active_detail_section, gstRateFromTaxStrings(taxes_arr), cessRateFromTaxStrings(taxes_arr));

	if(uom == '' || uom == null){
		active_detail_section.find('.qty').attr('readonly',true).trigger('change');
	}else{
		active_detail_section.find('.qty').attr('readonly',false).trigger('change');
	}

	if(item_type != 'Good'){
		active_detail_section.find('.qty').val('').removeAttr('max').trigger('change');	
	}else{
		active_detail_section.find('.qty').attr({'max':item_qty,'readonly':false});
	}

	active_detail_section.find('.item').val(item);
	active_detail_section.find('.item-type').val(item_type);
	active_detail_section.find('.item-category').val(item_category);
	active_detail_section.find('.uom').val(uom);
	$('.uom-display').html(uom);
	active_detail_section.find('.barcode-no').val(barcode_no);
	active_detail_section.find('.buying-price').val(buying_price);
	active_detail_section.find('.price-per-unit').val(price);
	active_detail_section.find('.hsn-code').val(hsn);
	active_detail_section.find('.price-per-unit').trigger('change');
});

$(document).on('change','#ClientID', function(){
	var client_id = $(this).val();
	var client_service_tax_identification_number = $(this).attr('data-client_service_tax_identification_number');
	var client_project = $(this).attr('data-selected_project');

	$('#ClientServiceTaxIdentificationNumber.bs_multiselect').empty().multiselect('destroy');
	$('#ClientBillingCountryID').val('');
   	$('#ClientBillingCountryID.bs_multiselect').multiselect('destroy');
   	bs_multiselect_init('#ClientBillingCountryID.bs_multiselect');
   	$('#ClientBillingCountryID').trigger('change');

	$('.add-client-service-tax-no').attr({
		'href':base_url('add-client-service-tax/'+client_id),
		'target':'_blank'
	});

	$.ajax({
        url: base_url('api/clients/get_client_data'),
        data: {
        	'ClientID':client_id
        },
        type: "GET",
        dataType: "json",
        beforeSend: function(){
        	
        },
        success: function(response){
        	var client_data = response.data.client_data;
        	var client_service_tax_data = response.data.client_service_taxes;
        	var client_projects_data = response.data.client_projects;

        	$('#ClientContactNo').val(client_data.ClientUserContactNo);
        	
        	var client_service_tax_html = '<option value="">Select GSTIN</option>';
        	$.each(client_service_tax_data, function(index,item){
        		client_service_tax_html += '<option value="'+escapeHtml(item.ServiceTaxNumber)+'" data-service_tax_type_id="'+item.ServiceTaxTypeID+'" data-service_tax_type="'+escapeHtml(item.ServiceTaxType)+'" data-billing_country_id="'+item.BillingCountryID+'" data-billing_state_id="'+item.BillingStateID+'" data-billing_address="'+escapeHtml(item.BillingAddress)+'">'+escapeHtml(item.ServiceTaxNumber)+'('+escapeHtml(item.Label)+')</option>';
        	});

        	$('#ClientServiceTaxIdentificationNumber').html(client_service_tax_html).val(client_service_tax_identification_number);
        	$('#ClientServiceTaxIdentificationNumber').trigger('change');
        	bs_multiselect_init('#ClientServiceTaxIdentificationNumber.bs_multiselect');
        	
        	var client_project_html = '<option value="">Select Client Project</option>';
        	
        	$.each(client_projects_data, function(index,item){
        		client_project_html += '<option value="'+item.ProjectID+'">'+escapeHtml(item.Project)+'</option>';
        	});
        	
        	$('#ProjectID').html(client_project_html).val(client_project);
        }
    });
});

$('#ClientID').trigger('change');

$("#invoice-form").validate({
  	ignore:[],
  	rules: {
      	"CompanyAddress": {
          	required: true,
      	},
      	"ClientID":{
        	required: true,
      	},
      	"ClientContactNo":{
	        required: true,
	        digits:true
      	},
      	'ClientInvoiceDate':{
	        required: true,
      	},
      	'ClientInvoiceDueDate':{
	        required: true,
      	},
      	'ClientBillingCountryID':{
	        required: true
      	},
      	'ClientBillingStateID':{
	        required: true
      	},
      	'ClientBillingAddress':{
	        required: true
      	},
      	'Particular[]':{
	        required: true
      	},
      	'Quantity[]':{
      		decimal:true,
	        required: function(e){
	        	var qtyElement = e;
			  	let parentElement = qtyElement;
			  	for (let i = 0; i < 4; i++) {
				    // Move up four levels in the DOM tree to reach the desired parent
				    parentElement = parentElement.parentElement;
				    if (!parentElement) {
				      // If there are less than four parent elements, break the loop
				      console.error('Parent element not found.');
				      break;
				    }
			  	}

			  	var particular_selector = parentElement.querySelector('.particular-selector');
			  	var selected_particular_option = particular_selector.options[particular_selector.selectedIndex];
			  	var selected_particular_type = selected_particular_option.getAttribute('data-item_type');

	        	if(selected_particular_type == 'Good'){
	        		return true;
	        	}else{
	        		return e.value;
	        	}
	        },
	        max: function(e){
	        	var qtyElement = e;
			  	let parentElement = qtyElement;
			  	for (let i = 0; i < 4; i++) {
				    // Move up four levels in the DOM tree to reach the desired parent
				    parentElement = parentElement.parentElement;
				    if (!parentElement) {
				      // If there are less than four parent elements, break the loop
				      console.error('Parent element not found.');
				      break;
				    }
			  	}

			  	var particular_selector = parentElement.querySelector('.particular-selector');
			  	var selected_particular_option = particular_selector.options[particular_selector.selectedIndex];
			  	var selected_particular_type = selected_particular_option.getAttribute('data-item_type');



                if(selected_particular_type != 'Good'){
                	// alert('1');
                 //    return true;
                }else{
                    return parseInt(e.getAttribute('max'));
                }
            }
      	},
      	'HSN[]':{
	        required: true
      	},
      	'PricePerUnit[]':{
	        required: true
      	},
      	'PaidAmount[]':{
	        number: true
      	}
  	},
  	messages: {
      	"ClientContactNo": {
          	digits: "Contact number should be numeric"
      	}
  	},
  	submitHandler: function (form) {
      	$('.overlay-wrapper').removeClass('hide');
      	$('.loader').addClass('breathing-animation');
      	form.submit();
  	},
  	errorPlacement: function(error, element) {
        // Add the `help-block` class to the error element
    	error.addClass("help-block");
    	if (element.prop("type") === "checkbox") {
            error.insertAfter(element.parent("label"));
    	}else if (element.hasClass('bs_multiselect')) {

            error.insertAfter(element.next('.btn-group'))
    	}else if(element.parent().hasClass('input-group')){
    		error.insertAfter(element.parent())
    	} else {
			error.insertAfter(element);
		}
    }
});

$("#lead-quotation-form").validate({
  	ignore:[],
  	rules: {
  		'CompBillingAddress':{
  			required: true
  		},
      	'Particular[]':{
	        required: true
      	},
      	'Quantity[]':{
	        decimal:true,
	        required: function(e){
	        	if(!e.hasAttribute('readonly')){
	        		return true;
	        	}else{
	        		return e.value;
	        	}
	        }
      	},
      	'HSN[]':{
	        required: true
      	},
      	'PricePerUnit[]':{
	        required: true
      	}
  	},
  	messages: {
      	
  	},
  	submitHandler: function (form) {
      	$('.overlay-wrapper').removeClass('hide');
      	$('.loader').addClass('breathing-animation');
      	form.submit();
  	},
  	errorPlacement: function(error, element) {
        // Add the `help-block` class to the error element
    	error.addClass("help-block");
    	if (element.prop("type") === "checkbox") {
            error.insertAfter(element.parent("label"));
    	}else if (element.hasClass('bs_multiselect')) {

            error.insertAfter(element.next('.btn-group'))
    	}else if(element.parent().hasClass('input-group')){
    		error.insertAfter(element.parent())
    	} else {
			error.insertAfter(element);
		}
    }
});

$(document).on('click','.add-charges', function(){
	var random_id = Math.floor(1000 + Math.random() * 9000);
	
	var html = '<div class="row charge-container"><div class="col-md-5 col-sm-5 col-xs-12"><div class="form-group"> <label> Charge Type</label><input type="text" name="AdditionalChargeType[]" id="AdditionalChargeType-'+random_id+'" required placeholder="E.g: Shipping" class="charge-type form-control"></div></div><div class="col-md-5 col-sm-5 col-xs-12"><div class="form-group"><label>Rate</label>  <input type="text" name="AdditionalCharge[]" value="" id="charge-'+random_id+'" required class="form-control charge"></div></div> <div class="col-md-2 col-sm-2 col-xs-12"> <div class="form-group remove-charge-btn-container"></div> </div> </div>';
	$(this).parent().parent().find('.panel-body').append(html);

	if($(this).parent().parent().find('.remove-charge-btn-container').length > 1){
		var button_html = '<label for="">&nbsp;</label> <br> <button type="button" class="btn btn-danger btn-xs btn-block remove-charge-btn"><i class="fa fa-minus hidden-xs"></i><span class="hidden-lg hidden-md hidden-sm">Remove</span></button>';
		$(this).parent().parent().find('.remove-charge-btn-container').html(button_html);
	}
});

$(document).on('click','.remove-charge-btn', function(){
	$(this).parent().parent().parent().remove();

	sumParticular($('.remove-charge-btn').parent().parent().parent().parent().parent().parent().parent().parent());

	if($('.remove-charge-btn').length <= 1){
		$('.remove-charge-btn').parent().empty();
	}	
});

$(document).on('keyup','.charge', function(){
	sumParticular($(this).parent().parent().parent().parent().parent().parent().parent().parent().parent());
});

/* choosing the nature of payment fills the usual TDS rate (still editable); "None" clears it */
$(document).on('change','.deductible-nature', function(){
	var rate = $(this).find(':selected').attr('data-rate');
	var field = $(this).closest('.deductible-container').find('.deductible-percentage');
	if($(this).val() === ''){ field.val(''); }
	else if(rate !== undefined && parseFloat(rate) > 0){ field.val(rate); }
	field.trigger('keyup');
});

$(document).on('click','.add-deductible', function(){
	var random_id = Math.floor(1000 + Math.random() * 9000);
	
	var html = '<div class="row deductible-container"><div class="col-md-5 col-sm-5 col-xs-12"><div class="form-group"> <label> Deductible type</label><input type="text" name="DeductibleType[]" id="deductible-'+random_id+'" required placeholder="E.g: TDS" class="form-control"></div></div><div class="col-md-5 col-sm-5 col-xs-12"><div class="form-group"><label> Deductible Percentage</label> <div class="input-group"> <input type="text" name="DeductiblePercentage[]" value="" placeholder="E.g: 10" id="deductible-percentage-'+random_id+'" required class="form-control deductible-percentage"> <span class="input-group-addon">%</span> </div></div></div> <div class="col-md-2 col-sm-2 col-xs-12"> <div class="form-group remove-deductible-btn-container"></div> </div> </div>';
	$(this).parent().parent().find('.panel-body').append(html);


	if($(this).parent().parent().find('.remove-deductible-btn-container').length > 1){
		var button_html = '<label for="">&nbsp;</label> <br> <button type="button" class="btn btn-danger btn-xs btn-block remove-deductible-btn"><i class="fa fa-minus hidden-xs"></i><span class="hidden-lg hidden-md hidden-sm">Remove</span></button>';
		$(this).parent().parent().find('.remove-deductible-btn-container').html(button_html);
	}
});

$(document).on('click','.remove-deductible-btn', function(){
	$(this).parent().parent().parent().remove();

	sumParticular($(this).parent().parent().parent().parent().parent().parent().parent().parent());

	if($('.remove-deductible-btn').length <= 1){
		$('.remove-deductible-btn').parent().empty();
	}	
});

$(document).on('keyup','.deductible-percentage', function(){
	var total_deductible_percentage = 0;
	var total_particular_amt = 0;
	var total_bill_amount = 0;
	var total_additional_charges = 0;

	$('.charge').each(function(){
		total_additional_charges += ($(this).val() != '')?parseFloat($(this).val()):0;
	});

	$('.deductible-percentage').each(function(){
		if($(this).val() != ''){
			total_deductible_percentage += parseFloat($(this).val());
		}
	});

	$('.amount').each(function(){
		total_particular_amt += parseFloat($(this).val());
	});

	$('.total').each(function(){
		total_bill_amount += parseFloat($(this).val());
	});

	if(total_deductible_percentage > 0){
		var amount_deductible_at_source = total_particular_amt*total_deductible_percentage/100;
	}else{
		var amount_deductible_at_source = 0;
	}

	var receivable_amt = (total_bill_amount - amount_deductible_at_source) + total_additional_charges;

	$('.total-bill-amt').html(total_bill_amount.toFixed(2));
	$('.total-deductible-amt').html(amount_deductible_at_source.toFixed(2));
	$('.total-receivable-amt').html(receivable_amt.toFixed(2));

});

$('.deductible-percentage:eq(0)').trigger('keyup');


try{
	new Clipboard('.copy-quotation');
}catch(e){
	
}



$(document).on('click','.delete-expense', function(){
    var expense_id = $(this).attr('data-expense_id');

 	swal({
	    title: "Are you sure?",
	    text: "This will be permanently deleted from our system.!",
	    icon: "warning",
	    buttons: true,
	    dangerMode: true,
	  }).then((willDelete) => {
	    if (willDelete) {
	      swal("Please wait, your expense data is being deleted!", {
	        icon: "info",
	      });

	      window.location.href = base_url('delete-expense/'+expense_id);
	    } else {
	      swal("Your expense data is safe!");
	    }
  	});
});

$(document).on('click','.save-expense-heading', function(){
 	var form_data = $('#saveExpenseHeadingModal .form-control').serializeArray();
 	var here = $(this);

 	$('#saveExpenseHeadingModal .modal-body .text-danger').empty();

 	$.ajax({
        url: base_url('api/finance/save_expense_heading'),
        data: form_data,
        type: "POST",
        dataType: "json",
        beforeSend: function(){
        	here.html('Saving...').removeClass('btn-success save-expense-heading').addClass('btn-default');
        },
        error: function(response){
        	var err = response.responseJSON.err;

        	if(err != undefined && err != ''){
        		$.each(err, function(index, item){
        			var error_html = '<span class="text-danger">'+escapeHtml(item)+'</span>';
        			$('#'+index+'-field').after(error_html);
        		});
        	}else{
        		swal(response.responseJSON.msg,'', "error");
        	}

        	here.html('Save').removeClass('btn-default').addClass('save-expense-heading btn-success');
        },
        success: function (response) {
        	var expense_heading = $('#saveExpenseHeadingModal .modal-body #ExpenseHead-field').val();
        	var expense_master_id = response.data.ExpenseHeadMasterID;
		 	
		 	var expense_heading_html = '<option value="'+expense_master_id+'">'+escapeHtml(expense_heading)+'</option>';

		 	$('.expense-heading-container #ExpenseHeadMasterID').append(expense_heading_html);

		 	var container_html = '<li><a tabinde="0"><label class="radio" title="'+escapeHtml(expense_heading)+'"><input type="radio" value="'+expense_master_id+'">'+escapeHtml(expense_heading)+'</label></a></li>';

		 	$('.expense-heading-container .multiselect-container').append(container_html);

        	$("#saveExpenseHeadingModal").modal("hide");
        	$('#saveExpenseHeadingModal .modal-body .panel-body .row:gt(0)').remove();
 			$('#saveExpenseHeadingModal .form-control').val('');
 			here.html('Save').removeClass('btn-default').addClass('save-expense-heading btn-success');
        	swal(response.msg,'', "success");
        }
    });
});

$('#FromDate.daterangepicker').on('apply.daterangepicker', function(ev, picker) {
    var from_date = picker.startDate.format('YYYY-MM-DD');
    var to_date = moment(from_date, "YYYY-MM-DD").format('YYYY-MM-DD');

    $('#ToDate.daterangepicker').attr('data-min-date',to_date);
    daterangepicker('#ToDate.daterangepicker');
});

$(document).on('click','.fetch-reports', function(){
	if($('#FromDate').val() == '' && $('#ToDate').val() == ''){
		swal('Validation error','Please enter from date or to date.', "error");
		return false;
	}

	var form_data = $('#finance-report-filter .form-control').serializeArray();

	$.ajax({
        url: base_url('api/finance/get_reports'),
        data:form_data,
        type:"GET",
        dataType:"json",
        beforeSend: function(){
            $('.overlay-wrapper').removeClass('hide');
            $('.loader').addClass('breathing-animation');
        },
        success:function(response){
            var total_sales = (response.data.total_sales != '' && response.data.total_sales != null)?parseFloat(response.data.total_sales):0;
            var total_received = (response.data.total_received != '' && response.data.total_received != null)?parseFloat(response.data.total_received):0;
            var total_service_tax = (response.data.total_service_tax != '' && response.data.total_service_tax != null)?parseFloat(response.data.total_service_tax):0;
            var total_expenses = (response.data.expenses != '' && response.data.expenses != null)?parseFloat(response.data.expenses):0;
        	var profit = total_sales - total_service_tax - total_expenses;

            $('.total-sales-num').html(numberWithCommas(total_sales.toFixed(2)));
            $('.total-received-num').html(numberWithCommas(total_received.toFixed(2)));
            $('.total-service-tax-num').html(numberWithCommas(total_service_tax.toFixed(2)));
            $('.total-expense-num').html(numberWithCommas(total_expenses.toFixed(2)));
            $('.total-profit-num').html(numberWithCommas(profit.toFixed(2)));
        },
        error:function(response){
        	swal({
		        title: response.responseJSON.msg, 
		        html: true,
		        content: {
		          element: 'p',
		          attributes: {
		            innerHTML: response.responseJSON.error,
		          },
		        },
		        dangerMode: true,  
	      	});
        },
        complete: function(){
            $('.overlay-wrapper').addClass('hide');
            $('.loader').removeClass('breathing-animation');
        }
    });
});

// $("#expense-form").validate({
//   	ignore:[],
//   	rules: {
//       	'ExpenseHeadMasterID':{
// 	        required: true
//       	},
//       	'ExpenseDate':{
// 	        required: true
//       	},
//       	'ExpenseAmount':{
// 	        required: true,
// 	        decimal: true
//       	},
//       	'TaxableAmount':{
// 	        decimal: true
//       	},
//       	'AttachedDocumentPath':{
//       		filesize : 2, // here we are working with MB
//       	}
//   	},
//   	messages: {
      	
//   	},
//   	submitHandler: function (form) {
//       	$('.overlay-wrapper').removeClass('hide');
//       	$('.loader').addClass('breathing-animation');
//       	form.submit();
//   	},
//   	errorPlacement: function(error, element) {
//         // Add the `help-block` class to the error element
//     	error.addClass("help-block");
//     	if (element.prop("type") === "checkbox") {
//             error.insertAfter(element.parent("label"));
//     	}else if (element.hasClass('bs_multiselect')) {

//             error.insertAfter(element.next('.btn-group'))
//     	}else if(element.parent().hasClass('input-group')){
//     		error.insertAfter(element.parent())
//     	} else {
// 			error.insertAfter(element);
// 		}
//     }
// });

$("#tax-identification-form").validate({
  	ignore:[],
  	rules: {
      	'ServiceTaxTypeID':{
	        required: true
      	},
      	'TaxIdentificationNumber':{
	        required: true
      	},
      	'RegisteredAddress':{
	        required: true
      	}
  	},
  	messages: {
      	
  	},
  	submitHandler: function (form) {
      	$('.overlay-wrapper').removeClass('hide');
      	$('.loader').addClass('breathing-animation');
      	form.submit();
  	},
  	errorPlacement: function(error, element) {
        // Add the `help-block` class to the error element
    	error.addClass("help-block");
    	if (element.prop("type") === "checkbox") {
            error.insertAfter(element.parent("label"));
    	}else if (element.hasClass('bs_multiselect')) {

            error.insertAfter(element.next('.btn-group'))
    	}else if(element.parent().hasClass('input-group')){
    		error.insertAfter(element.parent())
    	} else {
			error.insertAfter(element);
		}
    }
});

$(document).on('click','.delete-tax-identification', function(){
    var company_service_tax_master_id = $(this).attr('data-company_service_tax_master_id');

 	swal({
	    title: "Are you sure?",
	    text: "This will be permanently deleted from our system.!",
	    icon: "warning",
	    buttons: true,
	    dangerMode: true,
	  }).then((willDelete) => {
	    if (willDelete) {
	      swal("Please wait, your GSTIN data is being deleted!", {
	        icon: "info",
	      });

	      window.location.href = base_url('delete-tax-identification/'+company_service_tax_master_id);
	    } else {
	      swal("Your GSTIN data is safe!");
	    }
  	});
});

$(document).on('change','#CompanyAddress', function(){
	var service_tax_type = $(this).find(':selected').attr('data-service_tax_type');
	var service_tax_type_id = $(this).find(':selected').attr('data-service_tax_type_id');
	var tax_identification_number = $(this).find(':selected').attr('data-tax_identification');

	$('#CompanyServiceTaxType').val(service_tax_type);
	$('#CompanyServiceTaxTypeID').val(service_tax_type_id);
	$('.CompanyServiceTaxIdentificationNumber').val(tax_identification_number);

	/* composition dealer: no GST on any line; otherwise re-split the lines already filled in */
	if(isCompositionCompany()){
		$('.particular-tax-key').each(function(){
			var section = $(this).closest('.panel-body');
			applyGstToSection(section, 0);
			section.find('.tax-percentage:first').trigger('change');
		});
	}else{
		refreshGstSplit();
	}
});

$('#CompanyAddress').trigger('change');

$(document).on('change','#ClientServiceTaxIdentificationNumber',function(){
	var service_tax_type = $(this).find(':selected').attr('data-service_tax_type');
	var service_tax_type_id = $(this).find(':selected').attr('data-service_tax_type_id');
	var billing_country_id = $(this).find(':selected').attr('data-billing_country_id');
	var billing_state_id = $(this).find(':selected').attr('data-billing_state_id');
	var billing_address = $(this).find(':selected').attr('data-billing_address');

	$('#ServiceTaxTypeID').val(service_tax_type_id);
	$('#ServiceTaxType').val(service_tax_type);
	$('#ClientBillingCountryID').val(billing_country_id);
	$('#ClientBillingCountryID.bs_multiselect').multiselect('destroy');
	bs_multiselect_init('#ClientBillingCountryID.bs_multiselect');
	$('#ClientBillingStateID').attr('data-selected_state',billing_state_id);
	$('#ClientBillingCountryID.country').trigger('change');
	$('#ClientBillingAddress').val(billing_address);
	$('.particular-selector').each(function(){
		$(this).trigger('change');
	});
});

$(document).on('change','#VendorID', function(){
	var vendor_id = $(this).val();
	var selected_vendor_service_tax_no = $('#VendorServiceTaxIdentificationNumber').attr('data-selected_vendor_service_tax_identification_number');
   	
   	var vendor_service_tax_html = '<option value="">'+$('#VendorServiceTaxIdentificationNumber option:first').html()+'</option>';

   	$('#VendorServiceTaxIdentificationNumber.bs_multiselect').empty().multiselect('destroy');

   	$('#VendorServiceTaxIdentificationNumber').val('');
   	$('#VendorServiceTaxIdentificationNumber').trigger('change');

   	$('.add-vendor-service-tax-no').attr({
   		'href':base_url('add-vendor-service-tax/'+vendor_id),
   		'target':'_blank'
   	});

	$.ajax({
        url: base_url('api/vendors/get_vendor_data'),
        data: {
        	'VendorID':vendor_id
        },
        type: "GET",
        dataType: "json",
        beforeSend: function(){
        	
        },
        success: function(response){
        	var vendor_data = response.data.vendor_data;
        	var vendor_service_tax_data = response.data.vendor_service_taxes;

        	$('#VendorContactNo').val(vendor_data.VendorUserContactNo);

        	$.each(vendor_service_tax_data, function(index,item){
        		vendor_service_tax_html += '<option value="'+escapeHtml(item.ServiceTaxNumber)+'" data-service_tax_type_id="'+item.ServiceTaxTypeID+'" data-service_tax_type="'+escapeHtml(item.ServiceTaxType)+'" data-billing_country_id="'+item.BillingCountryID+'" data-billing_state_id="'+item.BillingStateID+'" data-billing_address="'+escapeHtml(item.BillingAddress)+'" >'+escapeHtml(item.ServiceTaxNumber)+'('+escapeHtml(item.Label)+')</option>';
        	});

        	$('#VendorServiceTaxIdentificationNumber').html(vendor_service_tax_html);

        	if(selected_vendor_service_tax_no != undefined && selected_vendor_service_tax_no != ''){
        		$('#VendorServiceTaxIdentificationNumber').val(selected_vendor_service_tax_no);	
        	}

        	bs_multiselect_init('#VendorServiceTaxIdentificationNumber.bs_multiselect');
        }
    })
});

if($('#VendorID').val() != ''){
	$('#VendorID').trigger('change');
}

$(document).on('change','#VendorServiceTaxIdentificationNumber',function(){
	var service_tax_type = $(this).find(':selected').attr('data-service_tax_type');
	var service_tax_type_id = $(this).find(':selected').attr('data-service_tax_type_id');
	var billing_country_id = $(this).find(':selected').attr('data-billing_country_id');
	var billing_state_id = $(this).find(':selected').attr('data-billing_state_id');
	var billing_address = $(this).find(':selected').attr('data-billing_address');

	$('#ServiceTaxTypeID').val(service_tax_type_id);
	$('#ServiceTaxType').val(service_tax_type);
	$('#VendorBillingCountryID').val(billing_country_id);
	$('#VendorBillingCountryID.bs_multiselect').multiselect('destroy');
	bs_multiselect_init('#VendorBillingCountryID.bs_multiselect');
	$('#VendorBillingStateID').attr('data-selected_state',billing_state_id);
	$('#VendorBillingCountryID.country').trigger('change');
	$('#VendorBillingAddress').val(billing_address);
	$('.particular-selector').each(function(){
		$(this).trigger('change');
	});
});

$(document).on('click','.add-po-particular', function(){
	var particular_count = parseInt($('.remove-po-particular-btn-container').length);
	var billing_detail_count = particular_count + 1;
	var particular_tax_key = Math.floor(1000 + Math.random() * 9000);
	
	var particulars_html = '<input type="text" name="Particular[]" class="form-control">';

	var html = '<div class="panel panel-default"> <div class="panel-heading"> <h4 class="pull-left">Detail '+billing_detail_count+'</h4> <div class="pull-right"><button type="button" class="btn bg-olive add-po-particular pull-left">Add Particular</button> <div class="remove-po-particular-btn-container pull-left"></div></div> <div class="clearfix"></div> </div> <div class="panel-body"> <div class="row"> <div class="col-md-4"> <input type="hidden" name="ParticularTaxKey[]" value="'+particular_tax_key+'" class="particular-tax-key"> <div class="form-group"> <label for="">Particular <span class="text-danger">*</span> </label> '+particulars_html+' </div> </div> <div class="col-md-2"> <div class="form-group"> <label for="">Quantity <span class="text-danger">*</span></label> <input type="text" name="Quantity[]" value="" id="qty-'+particular_tax_key+'" min="1" class="form-control qty"> </div> </div>  </div> </div> </div> </div>';
	
	$('.po-particular-container').append(html);
	bs_multiselect_init();
	if($('.expense-heading-container .remove-po-particular-btn').length == 0 || $('.expense-heading-container .remove-po-particular-btn-container').length > 1){
		var button_html = '<button type="button" class="btn btn-danger remove-po-particular-btn">Remove</button>';
		$('.remove-po-particular-btn-container').html(button_html);
	}
});

$(document).on('click','.remove-po-particular-btn', function(){
	$(this).parent().parent().parent().parent().remove();
	if($('.remove-po-particular-btn').length == 1){
		$('.remove-po-particular-btn').remove();
	}

	sumParticular($(this).parent().parent().parent().parent());
});

$(document).on('change','.po-particular-selector', function(){
	var particular = $(this).val();
	var price = $(this).find(':selected').attr('data-buying_price');
	var hsn = $(this).find(':selected').attr('data-hsn');
	var taxes = $(this).find(':selected').attr('data-taxes');
	var taxes_arr = taxes.split('|');
	var item_type = $(this).find(':selected').attr('data-item_type');
	var uom = $(this).find(':selected').attr('data-uom');

	var active_detail_section = $(this).parent().parent().parent().parent().parent();
	$(active_detail_section).find('.tax-container:gt(0)').remove();

	if(uom == '' || uom == null){
		active_detail_section.find('.qty').attr('readonly',true).trigger('change');
	}else{
		active_detail_section.find('.qty').attr('readonly',false).trigger('change');
	}

	if(item_type != 'Good'){
		active_detail_section.find('.qty').val('').removeAttr('max').trigger('change');	
	}else{
		active_detail_section.find('.qty').attr('readonly',false);
	}

	for(var i=0;i<taxes_arr.length;i++){
		var tax_details_array = (taxes_arr[i].split(':'));
		
		if(i>0){
			$(active_detail_section).find('.add-tax').trigger('click');
		}
		
		active_detail_section.find('.tax:eq('+i+')').val(tax_details_array[0]);
		active_detail_section.find('.tax-percentage:eq('+i+')').val(tax_details_array[1]);
	}	

	active_detail_section.find('.price-per-unit').val(price);
	active_detail_section.find('.hsn-code').val(hsn);
	active_detail_section.find('.price-per-unit').trigger('change');
	active_detail_section.find('.item-type').val(item_type);
	active_detail_section.find('.uom').val(uom);
});

$(document).on('change','#ChangePurchaseOrderStatus', function(){
	var purchase_order_status = $(this).find(':selected').html();
	if(purchase_order_status != 'Canceled'){
		changePurchaseOrderStatus();
	}else{
		$("#purchaseOrderStatusModal").modal("show");
	}
});

function changePurchaseOrderStatus(){
	var purchase_order_status_id = $('#ChangePurchaseOrderStatus').val();
	var here = $(this);

	$.ajax({
        url: base_url('api/finance/update_purchase_order_status'),
        data: {
        	'PurchaseOrderID':$('#PurchaseOrderID').val(),
        	'PurchaseOrderStatusID':purchase_order_status_id,
        	'CancelationRemark': $('#CancelationRemark').val()
        },
        type: "POST",
        dataType: "json",
        beforeSend: function(){
        	$('.overlay-wrapper').removeClass('hide');
      		$('.loader').addClass('breathing-animation');
        },
        success: function(response){
        	swal(response.msg,'', "success");
        	$("#purchaseOrderStatusModal").modal("hide");
        },
        error: function(response){
        	$('#ChangePurchaseOrderStatus').val(response.responseJSON.data);
        	swal({
		        title: response.responseJSON.msg, 
		        html: true,
		        content: {
		          element: 'p',
		          attributes: {
		            innerHTML: response.responseJSON.error,
		          },
		        },
		        dangerMode: true,  
	      	});
        },
        complete: function(response){
        	$('.overlay-wrapper').addClass('hide');
      		$('.loader').removeClass('breathing-animation');
        }
    });
}

$("#po-setting-form").validate({
  	ignore:[],
  	rules: {
      	'PaymentTerms':{
	        required: true
      	}
  	},
  	messages: {
      	
  	},
  	submitHandler: function (form) {
      	$('.overlay-wrapper').removeClass('hide');
      	$('.loader').addClass('breathing-animation');
      	form.submit();
  	},
  	errorPlacement: function(error, element) {
        // Add the `help-block` class to the error element
    	error.addClass("help-block");
    	if (element.prop("type") === "checkbox") {
            error.insertAfter(element.parent("label"));
    	}else if (element.hasClass('bs_multiselect')) {

            error.insertAfter(element.next('.btn-group'))
    	}else if(element.parent().hasClass('input-group')){
    		error.insertAfter(element.parent())
    	} else {
			error.insertAfter(element);
		}
    }
});

$("#purchase-order-form").validate({
  	ignore:[],
  	rules: {
      	"CompanyAddress": {
          	required: true,
      	},
      	"VendorID":{
        	required: true,
      	},
      	"VendorContactNo":{
	        required: true,
	        digits:true
      	},
      	'DeliveryDate':{
	        required: true,
      	},
      	'PaymentTerms':{
	        required: true
      	},
      	'PurchaseOrderStatusID':{
	        required: true
      	},
      	'Particular[]':{
	        required: true
      	},
      	'Quantity[]':{
      		decimal:true,
	        required: function(e){
	        	if(!e.hasAttribute('readonly')){
	        		return true;
	        	}else{
	        		return e.value;
	        	}
	        }
      	}
  	},
  	messages: {
      	"VendorContactNo": {
          	digits: "Contact number should be numeric"
      	}
  	},
  	submitHandler: function (form) {
      	$('.overlay-wrapper').removeClass('hide');
      	$('.loader').addClass('breathing-animation');
      	form.submit();
  	},
  	errorPlacement: function(error, element) {
        // Add the `help-block` class to the error element
    	error.addClass("help-block");
    	if (element.prop("type") === "checkbox") {
            error.insertAfter(element.parent("label"));
    	}else if (element.hasClass('bs_multiselect')) {

            error.insertAfter(element.next('.btn-group'))
    	}else if(element.parent().hasClass('input-group')){
    		error.insertAfter(element.parent())
    	} else {
			error.insertAfter(element);
		}
    }
});

$(document).on('click','#save-cancelation-remark', function(){
	changePurchaseOrderStatus();
});

$(document).on('click','.amount-filter-box', function(){
	$('#form-filter-btn').trigger('click');
});

$(document).on('click','#form-filter-btn', function(){
	var params = $('#form-filter').serialize();
	$('.export-excel').each(function(index, item){
		var export_excel_url = $(this).attr('href');
			export_excel_url = export_excel_url.replace(/\?.*/g,"$'");
		$(this).attr('href',export_excel_url+'?'+params);
	});
});

$(document).on('change','#financial-date-filter', function(){
	var invoice_date = $(this).val();
	$('#financials-pie-chart-container').empty();
	$.ajax({
        url: base_url('api/finance/get_sales_data'),
        data: {
        	'ClientInvoiceDate':invoice_date
        },
        type: "GET",
        dataType: "json",
        beforeSend: function(){
        	$('.received-outstanding-container .div-loader').removeClass('hide');
        },
        success: function(response){

        	var total_price = (response.data.total_price != null)?parseFloat(response.data.total_price):0;
        	var total_received = (response.data.total_received_amount != null)?parseFloat(response.data.total_received_amount):0;
        	var total_overdue = (response.data.overdues != null)?parseFloat(response.data.overdues):0;
        	var outstanding = (response.data.outstandings != null)?parseFloat(response.data.outstandings):0;

        	$('#financials-pie-chart-container').empty();
        	if(total_received > 0 || total_price > 0){
	          	

	       		var json = '{"labels":["Received","Outstanding","Overdue"],"datasets":[{"backgroundColor":["#00a65a","#f39c12","#dd4b39"],"data":["'+total_received+'",'+outstanding+',"'+total_overdue+'"]}]}';
				$('#financials-pie-chart').attr('data-chart_data',json);
				var canvas_html = "<canvas id='financials-pie-chart' class='pieChart' data-chart_data='"+json+"'></canvas>";

				$('#financials-pie-chart-container').html(canvas_html);
				pieChart('#financials-pie-chart');
        	}

        	$('.total-sales').html(numberWithCommas(total_price));
			$('.total-received').html(numberWithCommas(total_received));
			$('.total-outstanding').html(numberWithCommas(outstanding));
			$('.total-overdue').html(numberWithCommas(total_overdue));

        },
        complete: function(response){
        	$('.received-outstanding-container .div-loader').addClass('hide');
        }
    });
});

$('#financial-date-filter').trigger('change');

$(document).on('click', '.mail-invoice-btn', function(index, item){
	var here = $(this);
	CKEDITOR.instances.Content.updateElement();
	
	var form_data = $('#mailInvoiceModal #mailForm').serializeArray();

	$('#mailInvoiceModal .text-danger').remove();

	$.ajax({
        url: base_url('api/finance/mail_invoice'),
        data: form_data,
        type: "POST",
        dataType: "json",
        beforeSend: function(){
        	here.html('Sending mail...').removeClass('btn-success mail-invoice-btn').addClass('btn-default');
        },
        error: function(response){
        	var err = response.responseJSON.err;

        	if(err != undefined && err != ''){
        		$.each(err, function(index, item){
        			var error_html = '<span class="text-danger">'+escapeHtml(item)+'</span>';
        			$('#'+index).after(error_html);
        		});
        	}else{
        		swal(response.responseJSON.msg,response.responseJSON.error, "error");
        	}

        	here.html('Send Mail').removeClass('btn-default').addClass('mail-invoice-btn btn-success');
        },
        success: function (response) {
        	$('#mailInvoiceModal').modal('hide');
    		swal(response.msg,'', "success");
    		here.html('Send Mail').removeClass('btn-default').addClass('mail-invoice-btn btn-success');
        }
    });
});

$(document).on('keypress','#BarcodeNo', function(e){
	if(e.keyCode === 13){
        e.preventDefault(); // Ensure it is only this code that runs

        var barcode_no = $(this).val();

        /* Particular selector code for invoice starts */

		if($(this).val() != ''){
			var added_particular = 0;
			var out_of_stock = 0;
			var error = 0;
			$('.particular-selector').each(function(){
				var selected_particular = $(this).find("option[data-barcode_no='" + barcode_no + "']").val();

				if(selected_particular === undefined){
					swal('Item not found','Not item was found against the provided barcode','error');
					error = 1;
					return false;
				}

				var selected_particular_qty = parseInt($(this).find("option[data-barcode_no='" + barcode_no + "']").attr('data-item_qty'));

				if(selected_particular_qty == '0'){
					out_of_stock = 1;
					swal('Item out of stock',selected_particular+' is out of stock','error');
					return false;
				}

				if($(this).find('option:selected').val() == selected_particular){
					var qty = $(this).parent().parent().parent().parent().find('.qty').val();
						qty = (qty != '')?parseInt(qty):0;

					if(selected_particular_qty <= qty){
						swal('Item out of stock',selected_particular+' is out of stock','error');
						added_particular = 1;
						return false;
					}

					$(this).parent().parent().parent().parent().find('.qty').val(qty + 1).trigger('keyup');

					added_particular = 1;
					return false;
				} else if($(this).val() == '' && selected_particular != undefined){
					$(this).parent().parent().parent().parent().find('.qty').val('1');
					$(this).val(selected_particular).attr('selected',true).trigger('change');

					$(".bs_multiselect").multiselect("refresh");
					added_particular = 1;
					return false;
				}else{}
			});

			if(out_of_stock == 1 || error == 1){
				$(this).val('');
				return false;
			}

			if(added_particular == 0){
				$('.add-particular:eq(0)').trigger('click');

				var selected_particular = $('.particular-selector:last').find("option[data-barcode_no='" + barcode_no + "']").val();

				$(this).parent().parent().parent().find('.qty:last').val('1');

				$('.particular-selector:last').val(selected_particular).attr('selected',true).trigger('change');

				
				$(".bs_multiselect").multiselect("refresh");
			}
		}

		/* Particular selector code for invoice ends */

		$(this).val('');
    }
});


$(document).on('keypress','#po-BarcodeNo', function(e){
	if(e.keyCode === 13){
        e.preventDefault(); // Ensure it is only this code that runs

        var barcode_no = $(this).val();

        /* Particular selector code for invoice starts */

		if($(this).val() != ''){
			var added_particular = 0;
			var error = 0;
			$('.po-particular-selector').each(function(){
				var selected_particular = $(this).find("option[data-barcode_no='" + barcode_no + "']").val();
				var buying_price = $(this).find("option[data-barcode_no='" + barcode_no + "']").attr('data-buying_price');

				if(selected_particular === undefined){
					swal('Item not found','Not item was found against the provided barcode','error');
					error = 1;
					return false;
				}

				var selected_particular_qty = parseInt($(this).find("option[data-barcode_no='" + barcode_no + "']").attr('data-item_qty'));


				if($(this).find('option:selected').val() == selected_particular){
					var qty = $(this).parent().parent().parent().parent().find('.qty').val();
						qty = (qty != '')?parseInt(qty):0;
					$(this).parent().parent().parent().parent().find('.qty').val(qty + 1).trigger('change');

					added_particular = 1;
					return false;
				}else if($(this).val() == '' && selected_particular != undefined){
					$(this).val(selected_particular).attr('selected',true).trigger('change');
					$(this).parent().parent().parent().parent().find('.qty').val('1');
					$(this).parent().parent().parent().parent().find('.price-per-unit').val(buying_price);

					$(".bs_multiselect").multiselect("refresh");
					added_particular = 1;
					return false;
				}else{}
			});

			if(error == 1){
				$(this).val('');
				return false;
			}

			if(added_particular == 0){
				$('.add-po-particular:eq(0)').trigger('click');

				var selected_particular = $('.po-particular-selector:last').find("option[data-barcode_no='" + barcode_no + "']").val();
				$(this).parent().parent().parent().parent().find('.qty:last').val('1');

				$('.po-particular-selector:last').val(selected_particular).attr('selected',true).trigger('change');

				
				$(".bs_multiselect").multiselect("refresh");
			}
		}

		/* Particular selector code for invoice ends */

		$(this).val('');
    }
});

if($('.amount-filter-box').length > 0){
	$(document).ajaxComplete(function(event,xhr,options){
		if(xhr.responseJSON.total_sales != undefined){
			var total_sales = (xhr.responseJSON.total_sales.total_price != null)?parseFloat(xhr.responseJSON.total_sales.total_price):0;
			
			var received_amount = (xhr.responseJSON.total_sales.total_received_amount)?parseFloat(xhr.responseJSON.total_sales.total_received_amount):0;
			var outstanding_amount = (xhr.responseJSON.total_sales.outstandings)?parseFloat(xhr.responseJSON.total_sales.outstandings):0;
			var overdue_amount = (xhr.responseJSON.total_sales.overdues)?parseFloat(xhr.responseJSON.total_sales.overdues):0;

	  		$('.total-sales').html(numberWithCommas(total_sales.toFixed(2)));
	  		$('.received-amount').html(numberWithCommas(received_amount.toFixed(2)));
	  		$('.outstanding').html(numberWithCommas(outstanding_amount));
	  		$('.overdue').html(numberWithCommas(overdue_amount));
		}
	});
}

$(document).on('change','#item-expiry-filter', function(){
	var expiry_days = $(this).val();
	$.ajax({
        url: base_url('api/stock/get_expiring_items_count'),
        data: {
        	'ExpiryDays':expiry_days
        },
        type: "GET",
        dataType: "json",
        beforeSend: function(){
        	$('.expiring-items-container .div-loader').removeClass('hide');
        	$('.expiring-items-details-box, .perishing-items-details-box').addClass('hide');
        },
        success: function(response){
        	var expiring_items_count = (response.data.total_expiring_items_count != null)?parseInt(response.data.total_expiring_items_count):'0';
        	
        	var perishing_items_count = (response.data.total_perishing_items_count != null)?parseInt(response.data.total_perishing_items_count):'0';
        	
        	if(expiring_items_count > 0){
        		var expiring_items_url = base_url('view-expiring-items?duration='+expiry_days);
        	}else{
        		var expiring_items_url = 'javascript:void(0)';
        	}
        	
        	if(perishing_items_count > 0){
        		var perishing_items_url = base_url('view-perishing-items?duration='+expiry_days);
        	}else{
        		var perishing_items_url = 'javascript:void(0)';
        	}

        	$('#expiring-items-url').attr('href',expiring_items_url);
        	$('#expiring-items-count').html(expiring_items_count);
        	$('#perishing-items-url').attr('href',perishing_items_url);
        	$('#perishing-items-count').html(perishing_items_count);
        },
        error: function(response){
        	swal(response.responseJSON.msg,'', "error");
        },
        complete: function(){
        	$('.expiring-items-container .div-loader').addClass('hide');
        	$('.expiring-items-details-box,.perishing-items-details-box').removeClass('hide');
        }
    });
});

$('#item-expiry-filter').trigger('change');

$(document).on('change','#ExpiryDays', function(){
	var expiry_days = $(this).val();
	$.ajax({
        url: base_url('api/stock/get_expiring_items_vendors'),
        data: {
        	'ExpiryDays':expiry_days
        },
        type: "GET",
        dataType: "json",
        beforeSend: function(){
        	$('.overlay-wrapper').removeClass('hide');
  			$('.loader').addClass('breathing-animation');
        },
        success: function(response){
        	var vendors_html = '<option value="">Select Vendor</option>';

        	$.each(response.data, function(index, item){
        		vendors_html += '<option value="'+item.VendorID+'">'+escapeHtml(item.VendorName)+'</option>';
        	});

        	$('#VendorID').html(vendors_html);
        },
        error: function(response){
        	swal(response.responseJSON.msg,'', "error");
        },
        complete: function(){
        	$('.overlay-wrapper').addClass('hide');
      		$('.loader').removeClass('breathing-animation');
        }
    });
});

$(document).on('click','#stock-return-btn', function(){
	var stock_inward_history_id = $(this).attr('data-stock_inward_history_id');
	var inward_date = $(this).attr('data-inward_date');

	$('#ReturnDate').attr('data-min-date',inward_date);
	$('#StockInwardHistoryID').val(stock_inward_history_id);

	daterangepicker('#ReturnDate.daterangepicker');
});

$(document).on('click','#return-expiring-stock-btn', function(){
	var here = $(this);
	var return_expiring_stock_form = $('#return-expiring-stock-form').serializeArray();

	$('#itemReturnModal .text-danger').remove();

	$.ajax({
        url: base_url('api/stock/save_returned_expiring_item'),
        data: return_expiring_stock_form,
        type: "POST",
        dataType: "json",
        beforeSend: function(){
        	here.removeAttr('id').removeClass('btn-success').addClass('btn-default').html('saving');
        },
        success: function(response){
        	$('#form-filter-btn').trigger('click');
        	$('#itemReturnModal').modal('hide');
    		swal(response.msg,'', "success");
        },
        error: function(response){
        	var err = response.responseJSON.err;
        	$.each(err, function(index, item){
    			var error_html = '<span class="text-danger">'+escapeHtml(item)+'</span>';
    			$('#'+index).after(error_html);
    		});
        },
        complete: function(response){
			here.attr('id','return-expiring-stock-btn').removeClass('btn-default').addClass('btn-success').html('save');
        }
    });
});

$('#ExpiryDate.daterangepicker').on('apply.daterangepicker', function(ev, picker) {
    var expiry_date = picker.startDate.format('YYYY-MM-DD');
    var expiry_reminder_date = moment(expiry_date, "YYYY-MM-DD").subtract(1, "days").format('YYYY-MM-DD');
    
    $('#ExpiryReminderDate.daterangepicker').val('').attr('data-max-date',expiry_reminder_date);
    daterangepicker('#ExpiryReminderDate.daterangepicker');
});

$(document).on('change','.uom', function(){
	var uom = $(this).val();
	var active_detail_section = $(this).parent().parent().parent().parent().parent();

	if(uom != '' && uom != null){
		$(active_detail_section).find('.qty').attr('readonly',false).trigger('change');
	}else{
		$(active_detail_section).find('.qty').attr('readonly',true).trigger('change');
	}
});

$(document).on('change','#PerishingDays', function(){
	var expiry_days = $(this).val();
	$.ajax({
        url: base_url('api/stock/get_perishing_items_vendors'),
        data: {
        	'ExpiryDays':expiry_days
        },
        type: "GET",
        dataType: "json",
        beforeSend: function(){
        	$('.overlay-wrapper').removeClass('hide');
  			$('.loader').addClass('breathing-animation');
        },
        success: function(response){
        	var vendors_html = '<option value="">Select Vendor</option>';

        	$.each(response.data, function(index, item){
        		vendors_html += '<option value="'+item.VendorID+'">'+escapeHtml(item.VendorName)+'</option>';
        	});

        	$('#VendorID').html(vendors_html);
        },
        error: function(response){
        	swal(response.responseJSON.msg,'', "error");
        },
        complete: function(){
        	$('.overlay-wrapper').addClass('hide');
      		$('.loader').removeClass('breathing-animation');
        }
    });
});

// $(document).on('change','#AssetClassID', function(){
// 	var asset_class_id = $(this).val();
// 	var asset_class_text = $(this).find('option:selected').text();
// 		asset_class_text = (asset_class_id != '')?asset_class_text:'';
	
// 	$('#AssetClassID-field').val(asset_class_id);
// 	$('#AssetClassText').val(asset_class_text);
// });

// $('#AssetClassID').trigger('change');

$(document).on('click','.delete-asset', function(){
    var asset_id = $(this).attr('data-asset_id');

 	swal({
	    title: "Are you sure?",
	    text: "This will be permanently deleted from our system.!",
	    icon: "warning",
	    buttons: true,
	    dangerMode: true,
	  }).then((willDelete) => {
	    if (willDelete) {
	      swal("Please wait, your asset is being deleted!", {
	        icon: "info",
	      });

	      window.location.href = base_url('delete-asset/'+asset_id);
	    } else {
	      swal("Your asset is safe!");
	    }
  	});
});

/* ===================== Asset depreciation preview =====================
   The schedule is worked out on the server (api/management/depreciation_schedule) with the same engine that is used
   when the asset is saved: Companies Act Schedule II (life, residual, pro rata, shifts) or Income Tax Act (block rate,
   180-day half rate, additional depreciation, cash payments). */
var depreciationRequest = null;
var depreciationTimer = null;

function depreciationMoney(value){
	var n = parseFloat(value);
	if(isNaN(n)){ return ''; }
	var parts = Math.abs(n).toFixed(2).split('.');
	var int = parts[0];
	if(int.length > 3){ int = int.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + int.slice(-3); }
	return (n < 0 ? '-' : '') + int + '.' + parts[1];
}

function depreciateAsset(){
	if($('.yoy-depreciation-table').length === 0){ return; }

	var data = {
		AssetDepreciationActID: $('#AssetDepreciationActID').val(),
		AssetTypeID: $('#AssetTypeID').val(),
		AssetDepreciationMethodID: $('#AssetDepreciationMethodID').val(),
		Cost: $('#TotalInvoiceAmt').val(),
		PutToUseDate: ($('#PutToUseDate').val() != '') ? $('#PutToUseDate').val() : $('#InvoiceDate').val(),
		UsefulLife: $('#UsefulLife').val(),
		ResidualPercentage: $('#ResidualPercentage').val(),
		ShiftType: $('#ShiftType').val(),
		AdditionalDepreciation: $('#AdditionalDepreciation').is(':checked') ? 1 : 0,
		CashPaidAmount: $('#CashPaidAmount').val()
	};

	if(!data.AssetDepreciationActID || !data.AssetTypeID || !data.Cost || !data.PutToUseDate){
		$('.yoy-depreciation-table').empty();
		return;
	}

	if(depreciationRequest){ depreciationRequest.abort(); }

	depreciationRequest = $.ajax({
		url: base_url('api/management/depreciation_schedule'),
		data: data,
		type: "GET",
		dataType: "json",
		success: function(response){
			if(!response.status){ $('.yoy-depreciation-table').empty(); return; }

			var info = response.data;
			$('#DepreciationPercentage').val(info.rate);

			if(info.rows.length === 0){ $('.yoy-depreciation-table').empty(); return; }

			var has_additional = false;
			$.each(info.rows, function(i, r){ if(parseFloat(r.additional) > 0){ has_additional = true; } });

			var html = '<div class="table-responsive"><table class="table table-bordered table-condensed"><tr><th>Financial year</th><th class="text-right">Depreciation</th>' + (has_additional ? '<th class="text-right">Additional</th>' : '') + '<th class="text-right">Closing value</th></tr>';
			$.each(info.rows, function(i, r){
				html += '<tr><td>' + escapeHtml(r.fy) + (r.note ? '<br><small class="text-muted">' + escapeHtml(r.note) + '</small>' : '') + '</td><td class="text-right">' + depreciationMoney(r.depreciation) + '</td>' + (has_additional ? '<td class="text-right">' + depreciationMoney(r.additional) + '</td>' : '') + '<td class="text-right">' + depreciationMoney(r.closing) + '</td></tr>';
			});
			html += '</table></div>';
			$('.yoy-depreciation-table').html(html);
		},
		error: function(xhr, status){ if(status !== 'abort'){ $('.yoy-depreciation-table').empty(); } }
	});
}

function depreciateAssetSoon(){
	clearTimeout(depreciationTimer);
	depreciationTimer = setTimeout(depreciateAsset, 300);
}

$(document).on('change','#AssetDepreciationMethodID,#TotalInvoiceAmt,#ShiftType,#AdditionalDepreciation', depreciateAsset);
$(document).on('keyup','#TotalInvoiceAmt,#UsefulLife,#ResidualPercentage,#CashPaidAmount', depreciateAssetSoon);
$(document).on('change','#UsefulLife,#ResidualPercentage,#CashPaidAmount,#PutToUseDate', depreciateAssetSoon);

$('#InvoiceDate.daterangepicker,#PutToUseDate.daterangepicker').on('apply.daterangepicker', function(ev, picker) {
	depreciateAsset();
});

$(document).on('click', '.mail-delivery-challan-btn', function(index, item){
	var here = $(this);
	CKEDITOR.instances.Content.updateElement();
	
	var form_data = $('#mailDeliveryChallanModal #mailForm').serializeArray();

	$('#mailDeliveryChallanModal .text-danger').remove();

	$.ajax({
        url: base_url('api/finance/mail_delivery_challan'),
        data: form_data,
        type: "POST",
        dataType: "json",
        beforeSend: function(){
        	here.html('Sending mail...').removeClass('btn-success mail-delivery-challan-btn').addClass('btn-default');
        },
        error: function(response){
        	var err = response.responseJSON.err;

        	if(err != undefined && err != ''){
        		$.each(err, function(index, item){
        			var error_html = '<span class="text-danger">'+escapeHtml(item)+'</span>';
        			$('#'+index).after(error_html);
        		});
        	}else{
        		swal(response.responseJSON.msg,response.responseJSON.error, "error");
        	}

        	here.html('Send Mail').removeClass('btn-default').addClass('mail-delivery-challan-btn btn-success');
        },
        success: function (response) {
        	$('#mailDeliveryChallanModal').modal('hide');
    		swal(response.msg,'', "success");
    		here.html('Send Mail').removeClass('btn-default').addClass('mail-delivery-challan-btn btn-success');
        }
    });
});

$(document).on('click','.delete-delivery-challan', function(){
    var challan_id = $(this).attr('data-delivery_challan_id');

 	swal({
	    title: "Are you sure?",
	    text: "This will be permanently deleted from our system.!",
	    icon: "warning",
	    buttons: true,
	    dangerMode: true,
	  }).then((willDelete) => {
	    if (willDelete) {
	      swal("Please wait, your delivery challan is being deleted!", {
	        icon: "info",
	      });

	      window.location.href = base_url('delete-challan/'+challan_id);
	    } else {
	      swal("Your challan is safe!");
	    }
  	});
});


/* ===================== India GST (CGST + SGST / UTGST / IGST) =====================
   State code = first 2 digits of the GSTIN. Same state -> CGST+SGST (UTGST in UTs without a legislature),
   different state -> IGST. The server re-applies the same rule on save, so this is only the live preview. */
var GST_UTGST_CODES = ['04','26','31','35','38'];

function gstCodeOf(gstin){
	gstin = (gstin == null)?'':String(gstin).trim();
	return /^\d{2}/.test(gstin)?gstin.slice(0,2):'';
}

function gstContext(){
	var company = gstCodeOf($('#CompanyServiceTaxIdentificationNumber').val());
	var party = gstCodeOf($('#ClientServiceTaxIdentificationNumber').val());
	if(party === ''){ party = gstCodeOf($('#VendorServiceTaxIdentificationNumber').val()); }
	return {company: company, party: party};
}

/* ["GST:18"] or legacy ["CGST:9","SGST:9","IGST:18"] -> total rate (null when no GST rows) */
function gstRateFromTaxStrings(taxes_arr){
	var names = [], pcts = [];
	for(var i=0;i<taxes_arr.length;i++){
		var parts = taxes_arr[i].split(':');
		names.push(parts[0]); pcts.push(parts[1]);
	}
	return gstTotalRate(names, pcts);
}

/* ["GST:18","CESS:12"] -> the item's cess rate as a string ('' when the item has none) */
function cessRateFromTaxStrings(taxes_arr){
	var cess = 0;
	for(var i=0;i<taxes_arr.length;i++){
		var parts = taxes_arr[i].split(':');
		if(String(parts[0]).trim().toUpperCase() === 'CESS'){
			var pct = parseFloat(parts[1]);
			if(!isNaN(pct) && pct > 0){ cess = pct; }
		}
	}
	return (cess > 0)?String(cess):'';
}

function gstTotalRate(names, pcts){
	var gst = 0, igst = 0, local = 0, found = false;
	for(var i=0;i<names.length;i++){
		var pct = parseFloat(pcts[i]); if(isNaN(pct)){ pct = 0; }
		switch(String(names[i]).trim().toUpperCase()){
			case 'GST': gst += pct; found = true; break;
			case 'IGST': igst += pct; found = true; break;
			case 'CGST': case 'SGST': case 'UTGST': local += pct; found = true; break;
		}
	}
	return found?(gst + Math.max(igst, local)):null;
}

/* A company GSTIN under the composition scheme charges no GST (the document becomes a Bill of Supply). */
function isCompositionCompany(){
	return $('#CompanyAddress option:selected').attr('data-composition') === '1';
}

function gstSplit(rate){
	if(rate == null || rate <= 0 || isCompositionCompany()){ return []; }
	var ctx = gstContext();
	if(ctx.company !== '' && ctx.party !== '' && ctx.company !== ctx.party){
		return [{name: 'IGST', pct: rate}];
	}
	var half = Math.round(rate / 2 * 100) / 100;
	var rest = Math.round((rate - half) * 100) / 100;
	var second = (GST_UTGST_CODES.indexOf(ctx.company) !== -1)?'UTGST':'SGST';
	return [{name: 'CGST', pct: half}, {name: second, pct: rest}];
}

function applyGstToSection(section, rate, cess){
	if(isLockedTaxUi()){ invoiceSetGstRows(section, rate, cess); return; }

	section.find('.tax-container:gt(0)').remove();
	section.find('.tax-container input').val('').prop('required', !isCompositionCompany());

	var rows = gstSplit(rate);
	/* the item's cess (if any) rides along as one more row; none for a composition GSTIN */
	if(cess !== undefined && parseFloat(cess) > 0 && !isCompositionCompany()){ rows.push({name: 'CESS', pct: cess}); }
	for(var i=0;i<rows.length;i++){
		if(i > 0){ section.find('.add-tax').first().trigger('click'); }
		section.find('.tax:eq('+i+')').val(rows[i].name);
		section.find('.tax-percentage:eq('+i+')').val(rows[i].pct);
	}
}

/* Company / customer / vendor GSTIN changed: re-split the GST on every line that is already filled in. */
function refreshGstSplit(){
	$('.particular-tax-key').each(function(){
		var section = $(this).closest('.panel-body');
		var names = [], pcts = [], cess_now;
		section.find('.tax-container').each(function(){
			var n = $(this).find('.tax').val(), p = $(this).find('.tax-percentage').val();
			names.push(n);
			pcts.push(p);
			if(String(n).trim().toUpperCase() === 'CESS' && parseFloat(p) > 0){ cess_now = p; }
		});

		var rate = gstTotalRate(names, pcts);
		if(rate != null){
			applyGstToSection(section, rate, cess_now);
			section.find('.tax-percentage:first').trigger('change');
		}
	});
}

$(document).on('change', '#CompanyServiceTaxIdentificationNumber,#ClientServiceTaxIdentificationNumber,#VendorServiceTaxIdentificationNumber', function(){
	refreshGstSplit();
});


/* ===================== Create invoice: locked tax panel =====================
   Per line the GST rows (CGST+SGST / UTGST / IGST) are system-derived and read-only, followed by one editable Cess row.
   No Add / Remove buttons. Only active on the create-invoice form (data-tax_ui="locked"). */
function isLockedTaxUi(){
	return $('#invoice-form[data-tax_ui="locked"]').length > 0;
}

function lockedTaxRowHtml(key, name, pct, is_cess){
	/* Cess comes from the item master: read-only, and the row stays hidden unless the item carries a cess. */
	var rate_attrs = 'readonly';
	var hide_cess = is_cess && !(parseFloat(pct) > 0);
	return '<div class="row tax-container'+(is_cess ? ' cess-row' : '')+(hide_cess ? ' hide' : '')+'">' +
		'<div class="col-md-6 col-sm-6 col-xs-6"><div class="form-group"><label>'+(is_cess ? 'Cess' : 'Tax Name')+'</label>' +
		'<input type="text" name="Tax['+key+'][]" value="'+escapeHtml(name)+'" class="tax form-control" readonly></div></div>' +
		'<div class="col-md-6 col-sm-6 col-xs-6"><label>'+(is_cess ? 'Cess Rate (%)' : 'Tax Rate (%)')+'</label><div class="form-group"><div class="input-group">' +
		'<input type="text" name="TaxPercentage['+key+'][]" value="'+escapeHtml(pct)+'" class="form-control tax-percentage" '+rate_attrs+'>' +
		'<span class="input-group-addon">%</span></div></div></div></div>';
}

/* Rebuilds the GST rows for a detail section for the given total GST rate.
   cess: the item's cess rate when an item was just picked; undefined (GSTIN change) keeps the Cess row's current value. */
function invoiceSetGstRows(section, rate, cess){
	var key = section.find('.particular-tax-key').val();
	var panel_body = section.find('.tax-container').first().parent();
	if(cess === undefined){ cess = panel_body.find('.cess-row .tax-percentage').val() || ''; }

	var html = '';
	var rows = gstSplit(rate);
	for(var i=0;i<rows.length;i++){
		html += lockedTaxRowHtml(key, rows[i].name, rows[i].pct, false);
	}
	html += lockedTaxRowHtml(key, 'Cess', cess, true);

	panel_body.html(html);
}

/* Turns every detail's tax panel (server-rendered or newly added) into the locked layout, once. */
function initInvoiceTaxPanels(){
	if(!isLockedTaxUi()){ return; }

	$('#invoice-form .particular-tax-key').each(function(){
		var section = $(this).closest('.panel-body');
		var panel = section.find('.tax-container').first().closest('.panel');
		if(panel.length === 0 || panel.hasClass('tax-locked')){ return; }

		var names = [], pcts = [], cess = '';
		section.find('.tax-container').each(function(){
			var name = $(this).find('.tax').val(), pct = $(this).find('.tax-percentage').val();
			if(String(name).trim().toUpperCase() === 'CESS'){ cess = pct; }
			else if(name !== '' && pct !== ''){ names.push(name); pcts.push(pct); }
		});

		panel.addClass('tax-locked');
		panel.find('.add-tax').remove();

		var key = $(this).val();
		var html = '';
		for(var i=0;i<names.length;i++){ html += lockedTaxRowHtml(key, names[i], pcts[i], false); }
		html += lockedTaxRowHtml(key, 'Cess', cess, true);
		panel.find('.panel-body').html(html);
	});
}

$(function(){
	initInvoiceTaxPanels();
});


/* ===================== Asset card: the entry form shows only the fields an entry type needs ===================== */
var assetEventInfo = {
	Capex: {label: 'Cost of the addition', amount: 'Without any GST you claim as input credit. Depreciated over the remaining life from this date; under the Income Tax Act it joins the block as an addition.'},
	Revaluation: {label: 'Revalued amount (fair value)', amount: 'The new carrying amount of the asset. The difference to today\'s net block goes to the revaluation column; depreciation continues on the revalued amount.'},
	Impairment: {label: 'Impairment loss', amount: 'Carrying amount minus recoverable amount. Cannot be more than the net block.'},
	ImpairmentReversal: {label: 'Impairment reversed', amount: 'Cannot be more than the impairment still on the asset.'},
	OpeningBalance: {label: 'Net book value / WDV on 1 April', amount: 'For an asset bought before you started using this software: its value on 1 April of your first year. Depreciation starts again from there; earlier years are not computed.'},
	Disposal: {label: 'Sale proceeds', amount: 'Without GST. Scrap value for a scrapped asset; nil for a write-off. Book profit or loss and the income tax block adjustment are worked out from this.'}
};
var assetEventHelp = {
	LifeRevision: 'The remaining life, the residual value and the method can be revised. The change applies from this date onwards (prospectively); earlier years do not change.',
	Disposal: 'Depreciation is charged up to and including the date of disposal. Under the Income Tax Act the proceeds reduce the block; the profit or loss is shown only if the block ceases or the proceeds exceed it.'
};

function assetEventFields(){
	var t = $('#EventType').val();
	$('.ev-field').each(function(){
		var types = ' ' + $(this).attr('data-ev') + ' ';
		$(this).toggle(t !== '' && types.indexOf(' ' + t + ' ') > -1);
	});
	var info = assetEventInfo[t];
	$('#ev-amount-label').text(info ? info.label : 'Amount');
	$('#ev-amount-help').text(info ? info.amount : '');
	if(assetEventHelp[t]){ $('#ev-help').text(assetEventHelp[t]).show(); } else { $('#ev-help').hide(); }
}
$(document).on('change', '#EventType', assetEventFields);
$(function(){ if($('#EventType').length){ assetEventFields(); } });
