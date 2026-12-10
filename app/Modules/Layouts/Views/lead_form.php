<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?php echo COMPANY_NAME; ?> | Lead Form</title>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <!-- Bootstrap 3.3.7 -->
  <link rel="stylesheet" href="<?php echo base_url('assets/'); ?>css/bootstrap.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="<?php echo base_url('assets/'); ?>css/font-awesome.min.css">
  <!-- Bootstrap Multiselect -->
  <link rel="stylesheet" href="<?php echo base_url('assets/'); ?>css/bootstrap-multiselect.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="<?php echo base_url('assets/'); ?>css/AdminLTE.min.css">

  <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
  <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
  <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
  <![endif]-->

  <!-- Google Font -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <style>
    .multiselect-native-select .btn-group,.multiselect-native-select .multiselect, .multiselect-container{
          width: 100%;
      }

      .multiselect-container {
          max-height: 151px;
          overflow-y: scroll;
      }

      .multiselect-native-select .multiselect {
          overflow: hidden;
          text-overflow: ellipsis;
    }
  </style>
</head>
<body class="hold-transition login-page" data-base_url="<?php echo base_url(); ?>">
<div class="login-box">
  <div class="login-logo">
      <b><?php echo esc($lead_details['FormName']); ?></b>
  </div>
  <!-- /.login-logo -->
  <div class="login-box-body">
    <?php 
        $flashdata = session()->getFlashdata('flashmsg');
        if(!empty($flashdata)){
    ?>
        <div class="alert alert-<?php echo ($flashdata['status'] == true)?'success':'danger'; ?>">
            <?php echo esc($flashdata['msg']); ?>
        </div>
    <?php } ?>

    <?php 
      echo form_open();
      for($i=0;$i<count($form_data);$i++){
        $form_name = str_replace(' ','',$form_data[$i]['Question']);
    ?>

      <?php if(!in_array($form_data[$i]['Question'], ['Country','State','City','Industry','Role','Requirement'])){ ?>
        <div class="form-group has-feedback">
          <label for="<?php echo esc($form_name); ?>"><?php echo esc($form_data[$i]['Question']); ?> <span class="text-danger"> <?php echo($form_data[$i]['Mandatory'] == 'yes')?'*':''; ?></span></label>
          <input type="text" name="<?php echo esc($form_name); ?>" value="<?php echo set_value($form_name); ?>" id="<?php echo esc($form_name); ?>" class="form-control" placeholder="<?php echo esc($form_data[$i]['Question']); ?>">
          <span class="text-danger"><?php echo validation_show_error($form_name); ?></span>
        </div>
      <?php } else{
        $countries_html = '';
        if($form_name == 'Country'){
          for($j=0;$j<count($countries);$j++){
            $selected = (set_value('Country') == $countries[$j]['CountryID'])?'selected':'';
            $countries_html .= '<option value="'.$countries[$j]['CountryID'].'" '.$selected.' >'.esc($countries[$j]['CountryName']).'</option>';
          }
        }

        $roles_html = '';
        if($form_name == 'Role'){
          for($j=0;$j<count($roles);$j++){
            $selected = (set_value('RoleID') == $roles[$j]['RoleID'])?'selected':'';
            $roles_html .= '<option value="'.$roles[$j]['RoleID'].'" '.$selected.' >'.esc($roles[$j]['Role']).'</option>';
          }
        }

        $industries_html = '';
        if($form_name == 'Industry'){
          for($j=0;$j<count($industries);$j++){
            $selected = (set_value('BusinessIndustryID') == $industries[$j]['BusinessIndustryID'])?'selected':'';
            $industries_html .= '<option value="'.$industries[$j]['BusinessIndustryID'].'" '.$selected.' >'.esc($industries[$j]['BusinessIndustry']).'</option>';
          }
        }

        $special_fields = ''; 
        switch ($form_name) {
          case 'Country':
            $special_fields = "<input type='hidden' name='Country' id='Country' class='country' value='101'>"; /* India only: no country dropdown */
            break;
          case 'State':
            $special_fields = "<select name='State' id='State' class='form-control state bs_multiselect' data-selected_state='".set_value('State')."'><option value=''>Select ".esc($form_data[$i]['Question'])."</option></select>";
            break;
          case 'City':
            $special_fields = "<select name='City' id='City' class='form-control city bs_multiselect' data-selected_city='".set_value('City')."'><option value=''>Select ".esc($form_data[$i]['Question'])."</option></select>";
            break;
          case 'Role':
            $special_fields = "<select name='Role' id='Role' class='form-control'><option value=''>Select ".esc($form_data[$i]['Question'])."</option>".$roles_html."</select>";
            break;
          case 'Industry':
            $special_fields = "<select name='Industry' id='Industry' class='form-control bs_multiselect'><option value=''>Select ".esc($form_data[$i]['Question'])."</option>".$industries_html."</select>";
            break;
          case 'Requirement':
            $special_fields = "<textarea name='".$form_name."' class='form-control' cols='30' rows='3'>".set_value($form_name)."</textarea>";
            break;
        }
      ?>
      <?php if($form_name == 'Country'){ echo $special_fields; }else{ ?>
        <div class="form-group">
          <label for="<?php echo str_replace(' ','',$form_name); ?>"><?php echo esc($form_data[$i]['Question']); ?> <span class="text-danger"> <?php echo($form_data[$i]['Mandatory'] == 'yes')?'*':''; ?></span></label>
          <?php echo $special_fields; ?>
          <span class="text-danger"><?php echo validation_show_error($form_name); ?></span>
        </div>
      <?php } ?>
      <?php } ?>

      <!-- <div class="row">
        <div class="col-md-12">
          By signing up you agree to all the <a href="<?php echo base_url('terms-and-condition') ?>">terms & conditions</a>.
          <br><br>
        </div>
      </div> -->
    <?php } ?>
      <div class="form-group">
        <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>"></div>
      </div>

      <div class="row">
        <div class="col-xs-12">
          <button type="submit" class="btn btn-success btn-block btn-flat">Submit</button>
        </div>
        <!-- /.col -->
      </div>
    <?php echo form_close(); ?>
  </div>
  <!-- /.login-box-body -->
  <p class="pull-right">Powered by <?php echo COMPANY_NAME; ?></p>
  <div class="clearfix"></div>
  <br>
  <center>
    <img src="<?php echo base_url('assets/img/logo.png'); ?>" width="150" alt="<?php echo COMPANY_NAME; ?> Logo">
  </center>

</div>
<!-- /.login-box -->
  
  <!-- jQuery 3 -->
  <script src="<?php echo base_url('assets/') ?>js/jquery.min.js"></script>
  <!-- Bootstrap 3.3.7 -->
  <script src="<?php echo base_url('assets/') ?>js/bootstrap.min.js"></script>
  <!-- Bootstrap Multiselect -->
  <script src="<?php echo base_url('assets/'); ?>js/bootstrap-multiselect.js"></script>

  <script src="<?php echo base_url('assets/'); ?>js/frontend.js"></script>
</body>
</html>