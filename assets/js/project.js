$(document).on('click','.delete-project', function(){
    var project_id = $(this).attr('data-project_id');

     swal({
    title: "Are you sure?",
    text: "The tasks associated with this project will be deleted permanently too!",
    icon: "warning",
    buttons: true,
    dangerMode: true,
  })
  .then((willDelete) => {
    if (willDelete) {
      swal("Please wait, your project is being deleted!", {
        icon: "info",
      });

      window.location.href = base_url('delete-project/'+project_id);
    } else {
      swal("Your project is safe!");
    }
  });
});

$("#save-project-form").validate({
    ignore:[],
    rules: {
        'Project':{
          required: function() 
          {
          	return CKEDITOR.instances.Project.getData() == ''
          }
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