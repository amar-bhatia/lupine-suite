$("#debit-note-form").validate({
    ignore:[],
    rules: {
        "CompanyServiceTaxIdentificationNumber":{
            required: true,
        },
        "VendorID":{
            required: true,
        },
        "VendorBillingCountryID":{
            required: true,
        },
        "VendorBillingStateID":{
            required: true,
        },
        "DebitNoteDate":{
            required: true,
        },
        "PaymentStatus":{
            required: true,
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
        },
        'PaidAmount[]':{
            number: true
        },
        'TaxType[]':{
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

$(document).on('click','.delete-debit-note', function(){
    var debit_note_id = $(this).attr('data-debit_note_id');

    swal({
        title: "Are you sure?",
        text: "This will be permanently deleted from our system.!",
        icon: "warning",
        buttons: true,
        dangerMode: true,
      }).then((willDelete) => {
        if (willDelete) {
          swal("Please wait, your debit note is being deleted!", {
            icon: "info",
          });

          window.location.href = base_url('delete-debit-note/'+debit_note_id);
        } else {
          swal("Your debit note is safe!");
        }
    });
});

$(document).on('click','.filter-debit-note', function(){
    var params = $('#form-filter').serialize();
    var export_debit_note_url = $('.export-debit-note').attr('href');
        export_debit_note_url = export_debit_note_url.replace(/\?.*/g,"$'");
    $('.export-debit-note').attr('href',export_debit_note_url+'?'+params);
});

$(document).on('click','.add-debit-note-particular', function(){
    var particular_count = parseInt($('.remove-particular-btn-container').length);
    var billing_detail_count = particular_count + 1;
    var particular_tax_key = Math.floor(1000 + Math.random() * 9000);
    var particulars = $('.particular-container .particular-selector:eq(0)').html();
    var particulars_html = '<select name="Particular[]" id="particular-'+particular_tax_key+'" class="form-control particular-selector bs_multiselect">'+particulars+'</select>';

    var html = '<div class="panel panel-default"> <div class="panel-heading"> <h4 class="pull-left">Detail '+billing_detail_count+'</h4> <div class="pull-right"><button type="button" class="btn btn-success pull-left add-debit-note-particular">Add Particular</button><div class="remove-particular-btn-container pull-left"></div></div> <div class="clearfix"></div> </div> <div class="panel-body"> <div class="row"> <div class="col-md-4"> <input type="hidden" name="ParticularTaxKey[]" value="'+particular_tax_key+'" class="particular-tax-key"> <div class="form-group"> <label for="">Particular <span class="text-danger">*</span> <a href="javascript:void(0)" data-toggle="modal" data-target="#saveItemModal">Add Item</a> </label></label> '+particulars_html+'<input type="hidden" name="ItemType[]" class="item-type"><input type="hidden" name="ItemCategory[]" class="item-category"></div> </div>  <div class="col-md-2"> <div class="form-group"> <label for="">HSN/SAC <span class="text-danger">*</span></label> <input type="text" name="HSN[]" value="" id="hsn-'+particular_tax_key+'" class="form-control hsn-code"> </div> </div> <div class="col-md-2"> <div class="form-group"> <label for="">Quantity <span class="text-danger">*</span></label> <input type="text" name="Quantity[]" value="" id="qty-'+particular_tax_key+'" min="1" class="form-control qty"> </div> </div> <div class="col-md-2"> <div class="form-group"> <label for="">Price per unit <span class="text-danger">*</span></label> <input type="text" name="PricePerUnit[]" value="" id="price-per-unit-'+particular_tax_key+'" min="1" class="form-control price-per-unit"> </div> </div> <div class="col-md-2"> <div class="form-group"> <label for="">Amount</label> <input type="text" name="Amount[]" readonly value="" class="form-control amount"> </div> </div> <div class="clearfix"></div> <div class="col-md-4"><div class="form-group"><label for="Discount">Discount (%)</label><input type="text" class="form-control discount" name="Discount[]" placeholder="Discount"></div></div> </div> <br> <div class="row"><div class="col-md-6"> <div class="panel panel-default"> <div class="panel-heading"> <h4 class="pull-left">Taxes <input type="radio" name="TaxType['+particular_tax_key+']" value="Buying" checked> On Buying <input type="radio" name="TaxType['+particular_tax_key+']" value="RCM"> RCM  (Detail '+billing_detail_count+') </h4> <button type="button" class="btn bg-olive pull-right add-tax">Add</button> <div class="clearfix"></div> </div> <div class="panel-body"> <div class="row"> <div class="col-md-5 col-xs-4"> <div class="form-group"> <label for="">Tax Name <span class="text-danger">*</span></label> <input type="text" name="Tax['+particular_tax_key+'][]" value="" id="tax-'+particular_tax_key+'" required class="tax form-control"> </div> </div> <div class="col-md-5 col-xs-6"> <label for="">Tax Rate (%) <span class="text-danger">*</span></label> <div class="form-group"> <div class="input-group"> <input type="text" name="TaxPercentage['+particular_tax_key+'][]" value="" id="tax-percentage-'+particular_tax_key+'" required class="form-control tax-percentage"> <span class="input-group-addon">%</span> </div> </div> </div> <div class="col-md-2 col-xs-1"><div class="form-group remove-tax-btn-container"></div></div> </div> </div> </div> </div><div class="col-md-4"> <div class="form-group"><label for="SerialNo">Serial No</label><input type="text" name="SerialNo[]" value="" class="form-control"></div> <div class="form-group"><div class="input-group"> <span class="input-group-addon">Total</span> <input type="text" name="Total" value="" readonly id="Total" class="form-control total"> </div></div> </div> </div> </div> </div>';
    
    $('.particular-container').append(html);
    $("particular-"+particular_tax_key).val('');
    bs_multiselect_init();
    if($('.expense-heading-container .remove-particular-btn').length == 0 || $('.expense-heading-container .remove-particular-btn-container').length > 1){
        var button_html = '<button type="button" class="btn btn-danger pull-right remove-particular-btn">Remove</button>';
        $('.remove-particular-btn-container').html(button_html);
    }
});