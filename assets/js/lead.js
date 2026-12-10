$(document).on('click','.delete-lead', function(){
    var lead_id = $(this).attr('data-lead_id');

     swal({
    title: "Are you sure?",
    text: "This data will be deleted permanently from the database!",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, your lead is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-lead/'+lead_id);
    } else {
      swal("Your lead's data is safe!");
    }
  });
});

$(document).ready(function(){
  if($('.call-tab-details .timeline').length > 0){
    $('.call-tab-details .timeline').empty();
    fetchCallLogs();
  }
});

function fetchCallLogs(offset = 0){
  var lead_id = $('#lead-id').val();
  var loaded_offset = parseInt($('.load-previous-calls').attr('data-offset'));
  var privilege = $('body').attr('data-privilege');

  $.ajax({
    url: base_url('api/leads/get_call_logs'),
    data:{
      'lead_id':lead_id,
      'offset':offset
    },
    type:"GET",
    dataType:"json",
    success:function(response){
        var html = '';
        var loaded_data = response.data.count - loaded_offset;
        if(loaded_data > 0){
          $('.load-previous-calls').removeClass('hide');
        }else{
          $('.load-previous-calls').addClass('hide');
        }


        $.each(response.data.data, function(index, item){
          var call_type_icon = (item.CallType == 'Incoming')?'<i class="fa fa-arrow-left bg-blue"></i>':'<i class="fa fa-arrow-right bg-blue"></i>';

          var delete_timeline_btn = '';
          if(privilege == 'Admin'){
            delete_timeline_btn += '<button type="button" class="btn btn-danger btn-xs delete-timeline" data-call_log_id="'+item.CallLogID+'"><i class="fa fa-trash"></i></button>';
          }

          html += '<li class="time-label call-log'+item.CallLogID+'"><span class="bg-red">'+item.CallDate+'</span></li><li class="call-log'+item.CallLogID+'">'+call_type_icon+'<div class="timeline-item"><h3 class="timeline-header"><a href="#">'+escapeHtml(item.LeadName)+'</a></h3><div class="timeline-body"><p><b>Call Type:</b> '+escapeHtml(item.CallType)+'</p><p><b>Call Status:</b> '+escapeHtml(item.CallStatus)+'</p><p><b>Description:</b> '+escapeHtml(item.Description)+'</p><p><i>created by '+escapeHtml(item.Name)+' on '+item.AddedDate+'</i></p></div><div class="timeline-footer">'+delete_timeline_btn+'</div></div></li>';
        });

        if($('.end-timeline').length == 0){
          html += '<li class="end-timeline"><i class="fa fa-clock-o bg-gray"></i></li>';
          $('.call-tab-details .timeline').append(html);
        }else{
          $('.call-tab-details .end-timeline').before(html);
        }

     },
     error: function(response){
         $('#call-log-error').html(response.responseJSON.msg);
     }
  });
}

$(document).on('click','.load-previous-calls', function(){
  var offset = parseInt($('.load-previous-calls').attr('data-offset'));
  $('.load-previous-calls').attr('data-offset',offset + 10);
  fetchCallLogs(offset);
});

$(document).on('click','.call-tab-details .delete-timeline', function(){
  var call_log_id = $(this).attr('data-call_log_id');
  var here = $(this);
  $.ajax({
    url: base_url('api/leads/delete_call_logs'),
    data:{
      'call_log_id':call_log_id
    },
    type:"POST",
    dataType:"json",
    beforeSend: function(){
      $('.overlay-wrapper').removeClass('hide');
      $('.loader').addClass('breathing-animation');
    },
    success:function(response){
      $('.call-log'+call_log_id).remove();
    },
    error: function(response){
      alert(response.responseJSON.msg);
    },
    complete: function(){
      $('.overlay-wrapper').addClass('hide');
      $('.loader').removeClass('breathing-animation');
    }
  });
});

if($('.lead-table').length > 0){
  $( document ).ajaxComplete(function() {
    $('.lead-status.Hot').closest('tr').addClass('bg-red');
    $('.lead-status.Not-Interested').closest('tr').addClass('bg-navy');
  });
}

$(document).ready(function(){
  if($('.meeting-tab-details .timeline').length > 0){
    $('.meeting-tab-details .timeline').empty();
    fetchMeetingLogs();
  }
});

function fetchMeetingLogs(offset = 0){
  var lead_id = $('#lead-id').val();
  var loaded_offset = parseInt($('.load-previous-meetings').attr('data-offset'));
  var privilege = $('body').attr('data-privilege');

  $.ajax({
    url: base_url('api/leads/get_meeting_logs'),
    data:{
      'lead_id':lead_id,
      'offset':offset
    },
    type:"GET",
    dataType:"json",
    success:function(response){
        var html = '';
        var loaded_data = response.data.count - loaded_offset;
        if(loaded_data > 0){
          $('.load-previous-meetings').removeClass('hide');
        }else{
          $('.load-previous-meetings').addClass('hide');
        }


        $.each(response.data.data, function(index, item){

          var delete_timeline_btn = '';
          if(privilege == 'Admin'){
            delete_timeline_btn += '<button type="button" class="btn btn-danger btn-xs delete-timeline" data-meeting_log_id="'+item.MeetingLogID+'"><i class="fa fa-trash"></i></button>';
          }

          html += '<li class="time-label meeting-log'+item.MeetingLogID+'"><span class="bg-red">'+item.MeetingDate+'</span></li><li class="meeting-log'+item.MeetingLogID+'"><div class="timeline-item"><h3 class="timeline-header"><a href="#">'+escapeHtml(item.LeadName)+'</a></h3><div class="timeline-body"><p><b>Meeting location:</b> '+escapeHtml(item.MeetingLocation)+'</p><p><b>Meeting Status:</b> '+escapeHtml(item.MeetingStatus)+'</p><p><b>Description:</b> '+escapeHtml(item.Description)+'</p><p><i>created by '+escapeHtml(item.Name)+' on '+item.AddedDate+'</i></p></div><div class="timeline-footer">'+delete_timeline_btn+'</div></div></li>';
        });

        if($('.end-timeline').length == 0){
          html += '<li class="end-timeline"><i class="fa fa-clock-o bg-gray"></i></li>';
          $('.meeting-tab-details .timeline').append(html);
        }else{
          $('.meeting-tab-details .end-timeline').before(html);
        }

     },
     error: function(response){
         $('#meeting-log-error').html(response.responseJSON.msg);
     }
  });
}

$(document).on('click','.meeting-tab-details .delete-timeline', function(){
  var meeting_log_id = $(this).attr('data-meeting_log_id');
  var here = $(this);
  $.ajax({
    url: base_url('api/leads/delete_meeting_logs'),
    data:{
      'meeting_log_id':meeting_log_id
    },
    type:"POST",
    dataType:"json",
    beforeSend: function(){
      $('.overlay-wrapper').removeClass('hide');
      $('.loader').addClass('breathing-animation');
    },
    success:function(response){
      $('.meeting-log'+meeting_log_id).remove();
    },
    error: function(response){
      alert(response.responseJSON.msg);
    },
    complete: function(){
      $('.overlay-wrapper').addClass('hide');
      $('.loader').removeClass('breathing-animation');
    }
  });
});

function fetchEmployees(offset = 0){
  var logged_in_user_id = $('#LoggedInRegisteredUserID').val();
  var assigned_registered_user_id = $('#AssignedRegisteredUserID').val();

  if(assigned_registered_user_id != ''){
    var assign_lead_title = 'Assign New User';
  }else{
    var assign_lead_title = 'Assign a User';
  }

  $('#changeAssigneeModal .modal-title').html(assign_lead_title);

  $.ajax({
    url: base_url('api/registered_users/get_registered_users'),
    data:{
      'offset':offset,
      'sSearch':$('#employees-search-bar').val()
    },
    type:"GET",
    dataType:"json",
    beforeSend: function(){
        $('.overlay-wrapper').removeClass('hide');
        $('.loader').addClass('breathing-animation');
    },
    success:function(response){
        if(response.recordsTotal == 0){
          $('.search-employees-container,#assignEmployeesModal .modal-footer').addClass('hide');
          var html = '<div class="col-md-12"><p class="text-center">No Employee found in the system</p></div>';
          $('.employee-person-container').html(html);
        }else{
          var html = '';
          var total_employees = parseInt(response.recordsTotal);
          var next_offset = parseInt($('.employee-user-navigation.next').attr('data-offset'));
          var prev_offset = parseInt($('.employee-user-navigation.prev').attr('data-offset'));

          if(prev_offset == 0 && next_offset == 10){
            $('.employee-user-navigation.prev').addClass('hide')
          }else{
            $('.employee-user-navigation.prev').removeClass('hide')
          }

          if(total_employees > 1 && (next_offset < total_employees) ){
            $('.employee-user-navigation.next').removeClass('hide')
          }else{
            $('.employee-user-navigation.next').addClass('hide')
          }

          $.each(response.data, function(index, item){
            var assign_employee_button = '';
            if(assigned_registered_user_id != undefined && assigned_registered_user_id != '' && assigned_registered_user_id == item.ID){
              assign_employee_button = 'Assigned';
            }else{
              assign_employee_button += '<button type="button" data-registered_user_id="'+item.ID+'" data-employee_name="'+escapeHtml(item.Name)+'" class="btn btn-success btn-block assign-employee">Assign</button>';
            }

            var employee_name = (logged_in_user_id == item.ID)?item.Name+' (Self)':item.Name;

            html += '<div class="col-md-4"><div class="panel panel-default"><div class="panel-body"><p><b>'+escapeHtml(employee_name)+'</b></p><p>'+escapeHtml(item.EmailID)+'</p><p>'+escapeHtml(item.Gender)+'</p></div><div class="panel-footer">'+assign_employee_button+'</div></div></div>';
          });

          $('.employee-person-container').html(html);
          $('.search-employee-container,#assignEmployeeModal .modal-footer').removeClass('hide');
        }
    },
    complete: function(){
        $('.overlay-wrapper').addClass('hide');
        $('.loader').removeClass('breathing-animation');
    },
  });
}

$(document).on('click','.fetch-employees', function(){
  var assigned_registered_user_id = $(this).attr('data-assigned_registered_user_id');
  var lead_id = $(this).attr('data-lead_id');

  $('#selectedLeadID').val(lead_id);

  if(assigned_registered_user_id != undefined){
    $('#AssignedRegisteredUserID').val(assigned_registered_user_id);
  }else{
    $('#AssignedRegisteredUserID').val('');
  }
  fetchEmployees();
});

$(document).on('click','.employee-user-navigation.next', function(){
  var offset = parseInt($(this).attr('data-offset'));
  var prev_offset = offset - 10;
  var next_offset = offset + 10;

  $(this).attr('data-offset',next_offset);
  $('.employee-user-navigation.prev').attr('data-offset',prev_offset);
  fetchEmployees(offset);
});

$(document).on('click','.employee-user-navigation.prev', function(){
  var offset = parseInt($(this).attr('data-offset'));
  var next_offset_pre_set = parseInt($('.employee-user-navigation.next').attr('data-offset'));
  var prev_offset = (offset != 0)?next_offset_pre_set - offset:'0';
  var next_offset = offset + 10;

  $(this).attr('data-offset',prev_offset);
  $('.employee-user-navigation.next').attr('data-offset',next_offset);
  fetchEmployees(offset);
});

$(document).on('click','.search-employees', function(){
  $('.employee-user-navigation.prev').attr('data-offset',0);
  $('.employee-user-navigation.next').attr('data-offset',6);
  fetchEmployees();
});

$(document).on('keypress','#employees-search-bar', function(e){
  var key = e.which;
  if(key == 13)  // the enter key code
  {
    $('.search-employees').trigger('click');
    return false;  
  }
});

$(document).on('click','.assign-employee', function(){
  var here = $(this);
  var registered_user_id = $(this).attr('data-registered_user_id');
  var employee_name = $(this).attr('data-employee_name');
  var lead_id = $('#selectedLeadID').val();

  if(!$('.lead-table').hasClass('no-change')){
    var assigned_to_html = '<a href="javascript:void(0)" data-toggle="modal" data-target="#changeAssigneeModal" class="fetch-employees" data-assigned_registered_user_id="'+registered_user_id+'" data-lead_id="'+lead_id+'" >'+escapeHtml(employee_name)+'</a>';
  }else{
    var assigned_to_html = 'Assigned';
  }

  $.ajax({
    url: base_url('api/leads/assign_lead'),
    data: {
      'registered_user_id':registered_user_id,
      'lead_id':lead_id
    },
    type:"POST",
    dataType:"json",
    beforeSend: function(){
        here.html('Assigning...').removeClass('assign-employee btn-success').addClass('btn-info');
    },
    success:function(response){
      $('.lead-table tbody .fetch-employees[data-lead_id="'+lead_id+'"]').parent().html(assigned_to_html);
      $("#changeAssigneeModal").modal("hide");
      swal(response.msg,'', "success");
    },
    error:function(response){
      swal(response.responseJSON.msg,'', "error");
      here.html('Assign').removeClass('btn-info').addClass('assign-employee btn-success');
    },
    complete: function(response){
      
    },
  });
});

$(document).on('click','.delete-lead-form', function(){
    var lead_form_id = $(this).attr('data-lead_form_id');

     swal({
    title: "Are you sure?",
    text: "Once deleted, you will not be able to restore the form.!",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, your lead is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-lead-form/'+lead_form_id);
    } else {
      swal("Your lead's data is safe!");
    }
  });
});

$(document).on('click','.share-lead-form', function(){
  var form_key = $(this).attr('data-form_key');
  var form_url = base_url('lead-form/'+form_key);
  var iframe_html = '<iframe src="'+form_url+'" width="250" height="350" frameborder="0"></iframe>';
  var iframe_html_encoded = iframe_html.replace(/[\u00A0-\u9999<>\&]/g, function(i) {
   return '&#'+i.charCodeAt(0)+';';
  });

  $('.lead-form-link').html(form_url);
  $('.lead-form-iframe').html(iframe_html_encoded);
});

$(document).on('change','#CallStatusID', function(){
  var selected_status = $(this).find('option:selected').text();
  if(selected_status == 'Call Next Time'){
    $('#callReminder').removeClass('hide');
  }else{
    $('#callReminder').addClass('hide');
  }
});

$('#CallReminderDate.daterangepicker').on('apply.daterangepicker', function(ev, picker) {
  var lead_data = $('.lead-heading').html();
  var msg = 'Call '+lead_data+' on '+$(this).val();
  var reminder_msg = ($('#CallTask').val() != '' && msg != '')?$('#CallTask').val()+' ':$('#CallTask').val();
  var description = ($('#Description').val() != '' && msg != '')?$('#Description').val()+' ':$('#Description').val();

  $('#CallTask').val(reminder_msg+msg);
  $('#Description').val(description+msg);
});

$("#save_lead_form").validate({
    ignore:[],
    rules: {
      'ContactName':{
        required: true
      },
      'SourceID':{
        required: true
      },
      'RoleID[]':{
        required: true
      },
      'EmailID':{
        required: function(){
          return $('#ContactNo').val() == '' && $('#EmailID').val() == ''
        },
      },
      'ContactNo':{
        required: function(){
          return $('#ContactNo').val() == '' && $('#EmailID').val() == ''
        },
        digits:true,
        minlength: 10,
        maxlength: 12
      },
      'CountryID':{
        required: true
      },
      'LeadStatusID':{
        required: true
      },
      'Requirement':{
        required: function(){
            return CKEDITOR.instances.Requirement.getData() == ''
        }
      }
    },
    messages: {
      'ContactNo':{
        minlength: "Please enter at least 10 numbers",
        maxlength: "Please do not enter more than 12 numbers"
      },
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

$("#create_lead_form").validate({
    ignore:[],
    rules: {
        'FormName':{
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

$(document).on('change','.lead-question', function(){
  if($(this).is(':checked')){
    var mandatory_html = '<select name="Mandatory[]" id="" class="form-control"><option value="yes">Yes</option><option value="no">No</option></select>';
    $(this).closest('tr').find('.mandatory-container').html(mandatory_html);
  }else{
    $(this).closest('tr').find('.mandatory-container').empty();
  }
})

function refreshLeadStatusOverview(){
  var lead_date = $('#lead-date-filter').val();
  var user_id = ($('#RegisteredUser').length > 0)?$('#RegisteredUser').val():0;
  var current_date = new Date();
  var selected_date = new Date(lead_date);
    
  // To calculate the time difference of two dates
  var difference_in_time = current_date.getTime() - selected_date.getTime();
    
  // To calculate the no. of days between two dates
  var difference_in_days = difference_in_time / (1000 * 3600 * 24);
      difference_in_days = Math.round(difference_in_days);

  $('#lead-calling-status-pie-chart-container').empty();
  $('#calling-status-table tr:gt(0)').remove();


  $.ajax({
    url: base_url('api/leads/get_lead_status_overview'),
    data:{
      'lead_date':lead_date,
      'user_id':user_id
    },
    type:"GET",
    dataType:"json",
    beforeSend: function(){
      $('.lead-status-container .div-loader').removeClass('hide');
    },
    success:function(response){

      var labels = [];
      var data = [];
      var chart_color = [];
      var calling_status_html = '';

      for (var i = 0; i < response.data.length; i++) {
        if(response.data[i].LeadStatus != null){
          labels.push(response.data[i].LeadStatus);
          data.push(response.data[i].total_leads_count);

          var total_leads_count = response.data[i].total_leads_count;
          var total_calls_count = response.data[i].total_call_logs_count;
          var total_value = response.data[i].LeadValue;
          var avg_value = parseFloat(total_value/difference_in_days);
              avg_value = avg_value.toFixed(2)

          calling_status_html += '<tr><td>'+escapeHtml(response.data[i].LeadStatus)+'</td><td>'+total_leads_count+'</td><td>'+total_calls_count+'</td><td>'+avg_value+'</td></tr>';

          switch(response.data[i].LeadStatus){
            case 'Hot':
              chart_color.push('#dd4b39');
              break;
            case 'Warm':
              chart_color.push('#f39c12');
              break;
            case 'Cold':
              chart_color.push('#0073b7');
              break;
            case 'Closed':
              chart_color.push('#00a65a');
              break;
            case 'Not Interested':
              chart_color.push('#3c3c3c');
              break;
          }
        }
      }

      $('#calling-status-table').append(calling_status_html);

      if(labels.length > 0){
        labels = JSON.stringify(labels);
        data = JSON.stringify(data);
        chart_color = JSON.stringify(chart_color);

        var json = '{"labels":'+labels+',"datasets":[{"backgroundColor":'+chart_color+',"data":'+data+'}]}';
        var canvas_html = "<canvas id='lead-calling-status-pie-chart' class='pieChart' data-chart_data='"+json+"' data-legend_position='bottom'></canvas>";

        $('#lead-calling-status-pie-chart-container').html(canvas_html);
        pieChart('#lead-calling-status-pie-chart');
      }

    },
    error: function(response){
      swal('An error occured. Please try again later!','', "error");
    },
    complete: function(response){
      $('.lead-status-container .div-loader').addClass('hide');
    }
  });
}

$(document).on('change','#lead-date-filter,#RegisteredUser', function(){
  refreshLeadStatusOverview();
});

$('#lead-date-filter').trigger('change');


$(document).on('click','.add-form-field', function(){
  var html = '<div class="row"> <div class="col-md-4 col-xs-6"> <div class="form-group"> <label for="">Field Name</label> <input type="text" name="Question[]" class="form-control"> </div> </div> <div class="col-md-4 col-xs-6"> <div class="form-group"> <label for="">Mandatory</label> <select name="Mandatory[]" class="form-control"> <option value="yes">Yes</option> <option value="no">No</option> </select> </div> </div> <div class="col-md-4 col-xs-12"> <label for="">&nbsp;</label><br> <button class="btn btn-danger btn-block remove-form-field">Remove</button> </div> </div>';
  $('#additional-lead-form-fields').append(html);
});

$(document).on('click','.remove-form-field', function(){
  $(this).parent().parent().remove();
});