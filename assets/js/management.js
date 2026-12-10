$(document).on('click','.delete-role', function(){
    var role_id = $(this).attr('data-role_id');

     swal({
    title: "Are you sure?",
    text: "This role will be deleted permanently.",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, role is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-role/'+role_id);
    } else {
      swal("Your role's data is safe!");
    }
  });
});

$(document).on('click','.delete-industry', function(){
    var industry_id = $(this).attr('data-industry_id');

     swal({
    title: "Are you sure?",
    text: "This industry will be deleted permanently.",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, industry is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-industry/'+industry_id);
    } else {
      swal("Your industry's data is safe!");
    }
  });
});

$(document).on('click','.delete-service', function(){
    var service_id = $(this).attr('data-service_id');

     swal({
    title: "Are you sure?",
    text: "This service will be deleted permanently.",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, service is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-service/'+service_id);
    } else {
      swal("Your service data is safe!");
    }
  });
});

$(document).on('click','.delete-uom', function(){
    var uom_id = $(this).attr('data-uom_id');

     swal({
    title: "Are you sure?",
    text: "This UOM will be deleted permanently.",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, UOM is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-uom/'+uom_id);
    } else {
      swal("Your UOM's data is safe!");
    }
  });
});

$(document).on('click','.delete-asset-class', function(){
  var asset_class_id = $(this).attr('data-asset_class_id');

  swal({
    title: "Are you sure?",
    text: "This Asset Class will be deleted permanently.",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, Asset Class is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-asset-class/'+asset_class_id);
    } else {
      swal("Your Asset Class data is safe!");
    }
  });
});

$(document).on('click','.delete-asset-type', function(){
  var asset_type_id = $(this).attr('data-asset_type_id');

  swal({
    title: "Are you sure?",
    text: "This Asset Type will be deleted permanently.",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, Asset Type is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-asset-type/'+asset_type_id);
    } else {
      swal("Your Asset Type data is safe!");
    }
  });
});


/* ===================== Asset form: Act -> class -> type -> depreciation schedule =====================
   Rates, lives and the schedule itself come from the server (api/management/depreciation_schedule),
   so the screen can never disagree with what is saved. */
var ACT_INCOME_TAX = '1', ACT_COMPANIES = '2';
var assetKeepSavedValues = false;   /* true while an existing asset is being loaded: its saved life/residual must not be overwritten by type defaults */

function assetShowError(index, message){
  var target = $('#'+index+'-field');
  if(target.length === 0){ target = $('#'+index); }
  target.after('<span class="text-danger">'+escapeHtml(message)+'</span>');
}

function toggleAssetActFields(){
  var act = $('#AssetDepreciationActID').val();
  $('.ca-only').toggleClass('hide', act !== ACT_COMPANIES);
  $('.it-only').toggleClass('hide', act !== ACT_INCOME_TAX);
  toggleAssetTypeFlags();
}

/* shift loading / additional depreciation only apply to some asset types */
function toggleAssetTypeFlags(){
  var act = $('#AssetDepreciationActID').val();
  var option = $('#AssetTypeID option:selected');
  $('.shift-container').toggleClass('hide', !(act === ACT_COMPANIES && option.attr('data-shift') === '1'));
  $('.additional-container').toggleClass('hide', !(act === ACT_INCOME_TAX && option.attr('data-additional') === '1'));
  if(option.attr('data-shift') !== '1'){ $('#ShiftType').val('Single'); }
  if(option.attr('data-additional') !== '1'){ $('#AdditionalDepreciation').prop('checked', false); }
}

function loadAssetClasses(selected_class_id){
  var act_id = $('#AssetDepreciationActID').val();
  $('#AssetClassID option:gt(0)').remove();
  $('#AssetTypeID option:gt(0)').remove();
  if(act_id === ''){ return; }

  $.ajax({
    url: base_url('api/management/get_depreciation_act_asset_classes?AssetDepreciationActID='+act_id),
    type: "GET",
    dataType: "json",
    success: function (response) {
      var html = '';
      $.each(response.data, function(index, item){
        html += '<option value="'+item.AssetClassID+'">'+escapeHtml(item.AssetClass)+'</option>';
      });
      $('#AssetClassID').append(html);

      if(selected_class_id != '' && selected_class_id != undefined){
        $('#AssetClassID').val(selected_class_id).trigger('change');
      }
    }
  });
}

function loadAssetTypes(class_id, selected_type_id){
  $('#AssetTypeID option:gt(0)').remove();
  if(class_id === '' || class_id == null){ return; }

  $.ajax({
    url: base_url('api/management/get_asset_class_type'),
    data: {'AssetClassID': class_id},
    type: "GET",
    dataType: "json",
    success: function (response) {
      var html = '';
      $.each(response.data, function(index, item){
        html += '<option value="'+item.AssetTypeID+'" data-useful_life="'+(item.UsefulLife == null ? '' : item.UsefulLife)+'" data-residual="'+(item.ResidualPercentage == null ? '' : item.ResidualPercentage)+'" data-shift="'+item.AllowsShiftLoading+'" data-additional="'+item.AllowsAdditionalDepreciation+'">'+escapeHtml(item.AssetType)+'</option>';
      });
      $('#AssetTypeID').append(html);

      if(selected_type_id != '' && selected_type_id != undefined){
        $('#AssetTypeID').val(selected_type_id).trigger('change');
      }
    },
    error: function(response){
      swal((response.responseJSON && response.responseJSON.msg) ? response.responseJSON.msg : 'Could not load the asset types.','', "error");
    }
  });
}

$(document).on('change','#AssetDepreciationActID', function(){
  $('.yoy-depreciation-table').empty();
  $('#DepreciationPercentage').val('');
  toggleAssetActFields();

  var saved_class_id = $('#AssetClassID').attr('data-selected_asset_class_id');
  $('#AssetClassID').attr('data-selected_asset_class_id','');
  loadAssetClasses(saved_class_id);
});

$(document).on('change','#AssetClassID', function(){
  var class_id = $(this).val();
  var saved_type_id = $('#AssetTypeID').attr('data-selected_asset_type_id');

  $('#AssetClassText').val($(this).find('option:selected').html());
  $('#AssetClassID-field').val(class_id);
  $('#DepreciationPercentage').val('');
  $('.yoy-depreciation-table').empty();

  if(saved_type_id != '' && saved_type_id != undefined){ assetKeepSavedValues = true; }
  $('#AssetTypeID').attr('data-selected_asset_type_id','');
  loadAssetTypes(class_id, saved_type_id);
});

$(document).on('change','#AssetTypeID', function(){
  var option = $(this).find('option:selected');

  if(assetKeepSavedValues){
    assetKeepSavedValues = false;   /* editing an asset: keep the life / residual it was saved with */
    if($('#UsefulLife').val() === ''){ $('#UsefulLife').val(option.attr('data-useful_life')); }
    if($('#ResidualPercentage').val() === ''){ $('#ResidualPercentage').val(option.attr('data-residual')); }
  }else{
    $('#UsefulLife').val(option.attr('data-useful_life'));
    $('#ResidualPercentage').val(option.attr('data-residual'));
  }

  toggleAssetTypeFlags();
  depreciateAsset();
});

/* ---- custom asset class / type (company specific) ---- */
$(document).on('show.bs.modal','#saveAssetTypeModal', function(){
  var act = $('#AssetDepreciationActID').val();
  $('#saveAssetTypeModal .ca-type-field').toggleClass('hide', act !== ACT_COMPANIES);
  $('#saveAssetTypeModal .it-type-field').toggleClass('hide', act !== ACT_INCOME_TAX);
});

$(document).on('click','.save-asset-type', function(){
  var form_data = $('#saveAssetTypeModal #assetTypeForm').serializeArray();
  var here = $(this);

  $('#saveAssetTypeModal .modal-body .text-danger').remove();

  $.ajax({
        url: base_url('api/management/save_asset_type'),
        data: form_data,
        type: "POST",
        dataType: "json",
        beforeSend: function(){
          here.html('Saving...').removeClass('btn-success save-asset-type').addClass('btn-default');
        },
        error: function(response){
          var err = response.responseJSON ? response.responseJSON.err : '';

          if(err != undefined && err != ''){
            $.each(err, function(index, item){ assetShowError(index, item); });
          }else{
            swal((response.responseJSON && response.responseJSON.msg) ? response.responseJSON.msg : 'Could not save the asset type.','', "error");
          }

          here.html('Save').removeClass('btn-default').addClass('save-asset-type btn-success');
        },
        success: function (response) {
          $("#saveAssetTypeModal").modal("hide");
          $('#saveAssetTypeModal input[type=text]:not([readonly])').val('');
          $('#ResidualPercentage-field').val('5');
          here.html('Save').removeClass('btn-default').addClass('save-asset-type btn-success');
          loadAssetTypes($('#AssetClassID').val(), response.data);
          swal(response.msg,'', "success");
        }
    });
});

$(document).on('click','.save-asset-class', function(){
  var form_data = $('#saveAssetClassModal #assetClassForm').serializeArray();
  var here = $(this);

  $('#saveAssetClassModal .modal-body .text-danger').remove();

  $.ajax({
        url: base_url('api/management/save_asset_class'),
        data: form_data,
        type: "POST",
        dataType: "json",
        beforeSend: function(){
          here.html('Saving...').removeClass('btn-success save-asset-class').addClass('btn-default');
        },
        error: function(response){
          var err = response.responseJSON ? response.responseJSON.err : '';

          if(err != undefined && err != ''){
            $.each(err, function(index, item){ assetShowError(index, item); });
          }else{
            swal((response.responseJSON && response.responseJSON.msg) ? response.responseJSON.msg : 'Could not save the asset class.','', "error");
          }

          here.html('Save').removeClass('btn-default').addClass('save-asset-class btn-success');
        },
        success: function (response) {
          $("#saveAssetClassModal").modal("hide");
          $('#saveAssetClassModal .form-control').val('');
          here.html('Save').removeClass('btn-default').addClass('save-asset-class btn-success');
          loadAssetClasses(response.data);
          swal(response.msg,'', "success");
        }
    });
});

$('#AssetDepreciationActID').trigger('change');
