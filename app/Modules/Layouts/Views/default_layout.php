<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Lupin Suite - <?php echo ucwords(str_replace('-',' ', service('router')->getMatchedRoute()[0])); ?> </title>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <!-- Bootstrap 3.3.7 -->
  <link rel="stylesheet" href="<?php echo base_url('assets/') ?>css/bootstrap.min.css">
  
  <!-- iCheck for checkboxes and radio inputs -->
  <link rel="stylesheet" href="<?php echo base_url('assets/') ?>plugins/icheck/skins/all.css">
  <!-- Bootstrap Multiselect -->
  <link rel="stylesheet" href="<?php echo base_url('assets/'); ?>css/bootstrap-multiselect.css">
  <!-- Bootstrap Daterangepicker -->
  <link rel="stylesheet" href="<?php echo base_url('assets/'); ?>css/daterangepicker.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="<?php echo base_url('assets/') ?>css/font-awesome.min.css">

  <!-- Datatables -->
  <link rel="stylesheet" href="<?php echo base_url('assets/') ?>css/dataTables.bootstrap.min.css">
  <link rel="stylesheet" href="<?php echo base_url('assets/'); ?>css/responsive.dataTables.min.css">
  
  <!-- Theme style -->
  <link rel="stylesheet" href="<?php echo base_url('assets/') ?>css/AdminLTE.min.css">
  <!-- AdminLTE Skins. Choose a skin from the css/skins
       folder instead of downloading all of them to reduce the load. -->
  <link rel="stylesheet" href="<?php echo base_url('assets/') ?>css/skins/_all-skins.min.css">

  <link rel="stylesheet" href="<?php echo base_url('assets/css/brain.css'); ?>">
  <!-- Custom CSS Below common CSS Starts -->
  <?php if(isset($add_bel_global_css)){
    if(is_array($add_bel_global_css)) {
      for ($i=0; $i <count($add_bel_global_css) ; $i++) { 
  ?>
    <link rel="stylesheet" href="<?php echo esc($add_bel_global_css[$i]); ?>">
  <?php 
    } 
  }
  else { 
  ?>
    <link rel="stylesheet" href="<?php echo esc($add_bel_global_css); ?>">
  <?php 
      }
    } 
  ?>

  <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
  <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
  <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
  <![endif]-->

  <!-- Google Font -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">
</head>
<body class="hold-transition skin-blue sidebar-mini" data-base_url="<?php echo base_url(); ?>" data-privilege="<?php echo session()->get('user_data')['Privilege']; ?>">

<input type="hidden" id="push-token" value="<?php echo(!empty($user_data['push_token']))?esc($user_data['push_token']):''; ?>">

<div class="wrapper">
  <div class="overlay-wrapper hide">
       <div class="loader-wrapper">
          <img src="<?php echo base_url('assets/img/logo.png') ?>" alt="" class="img-responsive loader" style="background:#fff;border-radius:8px;padding:10px">
        </div>
       <!-- <p>Please, do not refresh or close the page</p> -->
  </div>

  <header class="main-header">

    <!-- Logo -->
    <a href="<?php echo base_url('dashboard'); ?>" class="logo">
      <!-- mini logo for sidebar mini 50x50 pixels -->
      <span class="logo-mini">
        <img src="<?php echo base_url('assets/img/logo-mini.jpg') ?>" alt="">
      </span>
      <!-- logo for regular state and mobile devices -->
      <span class="logo-lg">
        <img src="<?php echo base_url('assets/img/logo-light.png') ?>" alt="">
      </span>
    </a>

    <!-- Header Navbar: style can be found in header.less -->
    <nav class="navbar navbar-static-top">
      <!-- Sidebar toggle button-->
      <a href="#" class="sidebar-toggle hidden-lg hidden-md hidden-sm" data-toggle="push-menu" role="button">
        <span class="sr-only">Toggle navigation</span>
      </a>
      <!-- Navbar Right Menu Starts -->
      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          <li class="">
            <a href="javascript:void(0)"  data-toggle="modal" data-target="#createReminderModal">
              <span class="reminder-icon">
                <i class="fa fa-bell-o fa-stack-1x"></i>
                <i class="fa fa-plus-circle fa-stack-1x"></i>
              </span>
            </a>
          </li>
          <li class="">
            <a href="<?php echo base_url('help/'); ?>" target="_blank" title="Open the user guide (new tab)">
              <i class="fa fa-question-circle"></i> Help
            </a>
          </li>
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <span><?php echo esc($user_data['Name']); ?></span>
            </a>
            <ul class="dropdown-menu">
              <li class="user-header">
                <p><?php echo esc($user_data['Name']) ?>
                  <small>Member since <?php echo esc($user_data['InsertedDate']) ?></small>
                </p>
              </li>
              <!-- Menu Footer-->
              <li class="user-footer">
                <div class="pull-left">
                  <a href="<?php echo base_url('reset-password') ?>" class="btn btn-default btn-flat">Reset Password</a>
                </div>
                <div class="pull-right">
                  <a href="<?php echo base_url('logout') ?>" class="btn btn-default btn-flat">Sign out</a>
                </div>
              </li>
            </ul>
          </li>
        </ul>
      </div>
      <!-- Navbar Right Menu Ends -->
    </nav>
  </header>
  <!-- Left side column. contains the logo and sidebar -->
  <aside class="main-sidebar">
    <!-- sidebar: style can be found in sidebar.less -->
    <section class="sidebar">
        <form action="javascript:void(0)" method="get" class="sidebar-form">
            <input type="text" name="search" id="search-sidebar-items" class="form-control" placeholder="Search...">
        </form>
      <!-- sidebar menu: : style can be found in sidebar.less -->
      <ul class="sidebar-menu" data-widget="tree">
        <li class="header">MAIN NAVIGATION</li>
        <li>
          <a href="<?php echo base_url('dashboard'); ?>">
            <i class="fa fa-dashboard"></i> <span>Dashboard</span>
          </a>
        </li>
        <li class="treeview">
          <a href="javascript:void(0)">
            <i class="fa fa-user"></i> <span>Lead</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="<?php echo base_url('add-lead'); ?>"><i class="fa fa-circle-o"></i> Add Lead</a></li>
            <li><a href="<?php echo base_url('manage-leads'); ?>"><i class="fa fa-circle-o"></i> Manage Leads</a></li>
            <li><a href="<?php echo base_url('manage-lead-forms'); ?>"><i class="fa fa-circle-o"></i>Forms</a></li>
          </ul>
        </li>
        <li class="treeview">
          <a href="#">
            <i class="fa fa-users"></i>
            <span>Relationships</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <?php if(session()->get('user_data')['Privilege'] == 'Admin'){ ?>
            <li class="treeview">
              <a href="#">
                <i class="fa fa-circle-o"></i> 
                <span>Users</span>
                <span class="pull-right-container">
                  <i class="fa fa-angle-left pull-right"></i>
                </span>
              </a>
              <ul class="treeview-menu">
                <li><a href="<?php echo base_url('add-user'); ?>"><i class="fa fa-circle-o"></i> Add User</a></li>
                <li><a href="<?php echo base_url('manage-users'); ?>"><i class="fa fa-circle-o"></i> Manage Users</a></li>
              </ul>
            </li>
            <?php } ?>

            <li class="treeview">
              <a href="#">
                <i class="fa fa-circle-o"></i>
                <span>Clients</span>
                <span class="pull-right-container">
                  <i class="fa fa-angle-left pull-right"></i>
                </span>
              </a>
              <ul class="treeview-menu">
                <li><a href="<?php echo base_url('add-client'); ?>"><i class="fa fa-circle-o"></i> Add Client</a></li>
                <li><a href="<?php echo base_url('manage-clients'); ?>"><i class="fa fa-circle-o"></i> Manage Clients</a></li>
              </ul>
            </li>

            <li class="treeview">
              <a href="#">
                <i class="fa fa-circle-o"></i>
                <span>Vendors</span>
                <span class="pull-right-container">
                  <i class="fa fa-angle-left pull-right"></i>
                </span>
              </a>
              <ul class="treeview-menu">
                <li><a href="<?php echo base_url('add-vendor') ?>"><i class="fa fa-circle-o"></i> Add Vendor</a></li>
                <li><a href="<?php echo base_url('manage-vendors'); ?>"><i class="fa fa-circle-o"></i> Manage Vendors</a></li>
              </ul>
            </li>

          </ul>
        </li>
        
        <li class="treeview">
          <a href="javascript:void(0)">
            <i class="fa fa-list-alt"></i> <span>Projects</span>
            <span class="pull-right-container">
            <i class="fa fa-angle-left pull-right"></i>
          </span>
          </a>
          <ul class="treeview-menu">
            <?php if(session()->get('user_data')['Privilege'] == 'Admin'){ ?>
            <li>
              <a href="<?php echo base_url('add-project'); ?>">
                <i class="fa fa-circle-o"></i> <span>Add Project</span>
              </a>
            </li>
            <?php } ?>
            <li>
              <a href="<?php echo base_url('manage-projects'); ?>">
                <i class="fa fa-circle-o"></i> <span>Manage Projects</span>
              </a>
            </li>
          </ul>
        </li>
        
        <li class="treeview">
          <a href="#">
            <i class="fa fa-tag"></i>
            <span>Items</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="<?php echo base_url('add-item') ?>"><i class="fa fa-circle-o"></i> Add Item</a></li>
            <li><a href="<?php echo base_url('manage-items'); ?>"><i class="fa fa-circle-o"></i> Manage Items</a></li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Item Categories
                <span class="pull-right-container">
                  <i class="fa fa-angle-left pull-right"></i>
                </span>
              </a>
              <ul class="treeview-menu">
                <li>
                  <a href="<?php echo base_url('manage-item-categories'); ?>">
                    <i class="fa fa-circle-o"></i> 
                    <span>Manage Categories</span>
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('add-item-category'); ?>">
                    <i class="fa fa-circle-o"></i> 
                    <span>Add Category</span>
                  </a>
                </li>
              </ul>
            </li>
          </ul>
        </li>
        <li class="treeview">
          <a href="#">
            <i class="fa fa-cubes"></i>
            <span>Inventory</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="<?php echo base_url('add-stock') ?>"><i class="fa fa-circle-o"></i> Add Stock</a></li>
            <li><a href="<?php echo base_url('stock-inward-history') ?>"><i class="fa fa-circle-o"></i> Inward History</a></li>
            <li><a href="<?php echo base_url('stock-outward-history') ?>"><i class="fa fa-circle-o"></i> Outward History</a></li>
            <li><a href="<?php echo base_url('stock-inward-outward-report') ?>"><i class="fa fa-circle-o"></i> Inward/Outward Reports</a></li>
            <li class="treeview">
              <a href="#">
                <i class="fa fa-circle-o"></i> Expiring Stocks
                <span class="pull-right-container">
                  <i class="fa fa-angle-left pull-right"></i>
                </span>
              </a>
              <ul class="treeview-menu">
                <li>
                  <a href="<?php echo base_url('view-expiring-items') ?>"><i class="fa fa-circle-o"></i>View expiring Stocks</a>
                </li>
                <li>
                  <a href="<?php echo base_url('view-returned-expiring-items') ?>"><i class="fa fa-circle-o"></i>Returned expiring Stocks</a>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="#">
                <i class="fa fa-circle-o"></i> Perishable Stocks
                <span class="pull-right-container">
                  <i class="fa fa-angle-left pull-right"></i>
                </span>
              </a>
              <ul class="treeview-menu">
                <li>
                  <a href="<?php echo base_url('view-perishing-items') ?>"><i class="fa fa-circle-o"></i>View Perishing Stocks</a>
                </li>
                <li>
                  <a href="<?php echo base_url('view-perished-items') ?>"><i class="fa fa-circle-o"></i>View Perished Stocks</a>
                </li>
              </ul>
            </li>
          </ul>
        </li>
        <li>
          <a href="<?php echo base_url('pos'); ?>">
            <i class="fa fa-print" aria-hidden="true"></i>
            <span>Point of Sale</span>
          </a>
        </li>
        <li class="treeview">
          <a href="javascript:void(0)"> 
            <i class="fa fa-university"></i> 
            <span>Finance </span>
            <span class="pull-right-container">
                <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Delivery Challan
                <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="">
                  <a href="<?php echo base_url('create-delivery-challan'); ?>">
                    <i class="fa fa-circle-o"></i> Create Challan
                  </a>
                </li>
                <li class="">
                  <a href="<?php echo base_url('manage-delivery-challans'); ?>">
                    <i class="fa fa-circle-o"></i> Manage Challans
                  </a>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Assets
                <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="">
                  <a href="<?php echo base_url('add-asset'); ?>">
                    <i class="fa fa-circle-o"></i> Add Asset
                  </a>
                </li>
                <li class="">
                  <a href="<?php echo base_url('manage-assets'); ?>">
                    <i class="fa fa-circle-o"></i> Manage Assets
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('depreciation-register'); ?>">
                    <i class="fa fa-circle-o"></i> Depreciation Register
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('fixed-asset-schedule'); ?>">
                    <i class="fa fa-circle-o"></i> Fixed Asset Schedule
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('tax-depreciation'); ?>">
                    <i class="fa fa-circle-o"></i> Tax Depreciation (Blocks)
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('asset-verification'); ?>">
                    <i class="fa fa-circle-o"></i> Physical Verification
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('asset-settings'); ?>">
                    <i class="fa fa-circle-o"></i> Asset Settings
                  </a>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Purchase Order
                <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="">
                  <a href="<?php echo base_url('create-purchase-order'); ?>">
                    <i class="fa fa-circle-o"></i> Create
                  </a>
                </li>
                <li class="">
                  <a href="<?php echo base_url('manage-purchase-orders'); ?>">
                    <i class="fa fa-circle-o"></i> Manage
                  </a>
                </li>
                <li class="">
                  <a href="<?php echo base_url('edit-purchase-order-settings'); ?>">
                    <i class="fa fa-circle-o"></i> Settings <span class="text-danger"></span>
                  </a>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Invoice
                <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="">
                  <a href="<?php echo base_url('create-invoice'); ?>">
                    <i class="fa fa-circle-o"></i> Create
                  </a>
                </li>
                <li class="">
                  <a href="<?php echo base_url('manage-invoices'); ?>">
                    <i class="fa fa-circle-o"></i> Manage
                  </a>
                </li>
                <li class="">
                  <a href="<?php echo base_url('invoice-settings'); ?>">
                    <i class="fa fa-circle-o"></i> Settings
                  </a>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Sales Return
                <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="treeview">
                  <a href="javascript:void(0)">
                    <i class="fa fa-circle-o"></i> Credit Note
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                  </a>
                  <ul class="treeview-menu">
                    <li>
                      <a href="<?php echo base_url('create-credit-note'); ?>">
                        <i class="fa fa-circle-o"></i> Create
                      </a>
                    </li>
                    <li>
                      <a href="<?php echo base_url('manage-credit-notes'); ?>">
                        <i class="fa fa-circle-o"></i> Manage
                      </a>
                    </li>
                  </ul>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Expense
                <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="">
                  <a href="<?php echo base_url('add-expense'); ?>">
                    <i class="fa fa-circle-o"></i> Add Expense
                  </a>
                </li>
                <?php if(session()->get('user_data')['Privilege'] == 'Admin'){ ?>
                <li class="">
                  <a href="<?php echo base_url('view-expenses'); ?>">
                    <i class="fa fa-circle-o"></i> View Expenses
                  </a>
                </li>
                <?php } ?>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> Purchase Return
                <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="treeview">
                  <a href="javascript:void(0)">
                    <i class="fa fa-circle-o"></i> Debit Note
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                  </a>
                  <ul class="treeview-menu">
                    <li>
                      <a href="<?php echo base_url('create-debit-note'); ?>">
                        <i class="fa fa-circle-o"></i> Create
                      </a>
                    </li>
                    <li>
                      <a href="<?php echo base_url('manage-debit-notes'); ?>">
                        <i class="fa fa-circle-o"></i> Manage
                      </a>
                    </li>
                  </ul>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i>Your GSTIN <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li class="">
                  <a href="<?php echo base_url('add-company-service-tax'); ?>">
                    <i class="fa fa-circle-o"></i> Add GSTIN
                  </a>
                </li>
                <li class="">
                  <a href="<?php echo base_url('manage-company-service-taxes'); ?>">
                    <i class="fa fa-circle-o"></i> Manage GSTIN
                  </a>
                </li>
              </ul>
            </li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i>Reports <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
              </a>
              <ul class="treeview-menu">
                <li>
                  <a href="<?php echo base_url('financial-report'); ?>">
                    <i class="fa fa-circle-o"></i> Financial Report <span class="text-danger"><b></b></span>
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('gstr'); ?>">
                    <i class="fa fa-circle-o"></i> GSTR <span class="text-danger"><b></b></span>
                  </a>
                </li>
                <li>
                  <a href="<?php echo base_url('tax-saver'); ?>">
                    <i class="fa fa-circle-o"></i> Tax Saver
                  </a>
                </li>
              </ul>
            </li>
          </ul>
        </li>
        <li>
          <a href="<?php echo base_url('manage-reminders'); ?>">
            <i class="fa fa-clock-o"></i> 
            <span>Reminders</span>
          </a>
        </li>
        <li>
          <a href="<?php echo base_url('help/'); ?>" target="_blank">
            <i class="fa fa-question-circle"></i>
            <span>User Guide</span>
          </a>
        </li>
        <li class="treeview">
          <a href="#">
            <i class="fa fa-cogs"></i>
            <span>Settings</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <?php if(session()->get('user_data')['Privilege'] == 'Admin'){ ?>
            <li><a href="<?php echo base_url('edit-comp-details') ?>"><i class="fa fa-circle-o"></i> Company</a></li>
            <li class="treeview">
              <a href="javascript:void(0)">
                <i class="fa fa-circle-o"></i> 
                <span>Masters</span>
                <span class="pull-right-container">
                  <i class="fa fa-angle-left pull-right"></i>
                </span>
              </a>
              <ul class="treeview-menu">
                <li class="treeview">
                  <a href="javascript:void(0)">
                    <i class="fa fa-circle-o"></i> 
                    <span>Roles</span>
                    <span class="pull-right-container">
                      <i class="fa fa-angle-left pull-right"></i>
                    </span>  
                  </a>
                  <ul class="treeview-menu">
                    <li>
                      <a href="<?php echo base_url('manage-roles'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Manage Roles</span>
                      </a>
                    </li>
                    <li>
                      <a href="<?php echo base_url('add-role'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Add Role</span>
                      </a>
                    </li>
                  </ul>
                </li>
                <li class="treeview">
                  <a href="javascript:void(0)">
                    <i class="fa fa-circle-o"></i> 
                    <span>Industries</span>
                    <span class="pull-right-container">
                      <i class="fa fa-angle-left pull-right"></i>
                    </span>  
                  </a>
                  <ul class="treeview-menu">
                    <li>
                      <a href="<?php echo base_url('manage-industries'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Manage Industries</span>
                      </a>
                    </li>
                    <li>
                      <a href="<?php echo base_url('add-industry'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Add Industry</span>
                      </a>
                    </li>
                  </ul>
                </li>
                <li class="treeview">
                  <a href="javascript:void(0)">
                    <i class="fa fa-circle-o"></i> 
                    <span>Services</span>
                    <span class="pull-right-container">
                      <i class="fa fa-angle-left pull-right"></i>
                    </span>  
                  </a>
                  <ul class="treeview-menu">
                    <li>
                      <a href="<?php echo base_url('manage-services'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Manage Services</span>
                      </a>
                    </li>
                    <li>
                      <a href="<?php echo base_url('add-service'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Add Service</span>
                      </a>
                    </li>
                  </ul>
                </li>
                <li class="treeview">
                  <a href="javascript:void(0)">
                    <i class="fa fa-circle-o"></i> 
                    <span>UOM</span>
                    <span class="pull-right-container">
                      <i class="fa fa-angle-left pull-right"></i>
                    </span>  
                  </a>
                  <ul class="treeview-menu">
                    <li>
                      <a href="<?php echo base_url('manage-uoms'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Manage UOM</span>
                      </a>
                    </li>
                    <li>
                      <a href="<?php echo base_url('add-uom'); ?>">
                        <i class="fa fa-circle-o"></i> 
                        <span>Add UOM</span>
                      </a>
                    </li>
                  </ul>
                </li>
              </ul>
            </li>
            <?php } ?>
            <li><a href="<?php echo base_url('reset-password') ?>"><i class="fa fa-circle-o"></i> Reset Password</a></li>
          </ul>
        </li>
      </ul>
    </section>
    <!-- /.sidebar -->
    <div class="app-version">
      <b>Version</b> 2.7
    </div>
  </aside>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">

    <!-- Main content -->
    <section class="content">
      <?php if(session()->getFlashdata('flashmsg')){
        $response = session()->getFlashdata('flashmsg');
        $msg = $response['msg'];
      ?>
      <div class="panel <?php echo($response['status'] == true)?'panel-success':'panel-danger'; ?>">
        <div class="panel-heading"><?php echo esc($msg); ?></div>
      </div>
      <?php } ?>

      <?php 
        $error_flashdata = session()->getFlashdata('excel_err');
        if(!empty($error_flashdata)){ 
      ?>
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-danger">
                    <div class="panel-heading">
                        <h3 class="panel-title"><?php echo esc($error_flashdata['msg']); ?></h3>
                    </div>
                    <div class="panel-body">
                        <table class="table table-bordered table-striped bg-danger">
                            <tr>
                                <th>Sr</th>
                                <th>Error</th>
                            </tr>
                            <?php for ($i=0; $i <count($error_flashdata['data']) ; $i++) { ?>
                            <tr>
                                <td><?php echo $i+1; ?></td>
                                <td><?php echo esc($error_flashdata['data'][$i]['msg']); ?></td>
                            </tr>
                            <?php } ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
      <?php } ?>

      <?php 
        echo view($view); 
      ?>
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

  <?php if(!empty($roles)){ ?>
  <!-- Role Modal -->
  <div id="saveRoleModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">

      <!-- Modal content-->
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Add Role</h4>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label for="Role">Role</label>
                <input type="text" name="Role" id="Role" class="form-control">
                <span class="text-danger Role-error"></span>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-success save-role">Save</button>
        </div>
      </div>

    </div>
  </div>
  <?php } ?>

  <?php if(!empty($business_industries)){ ?>
  <!-- Role Modal -->
  <div id="saveIndustryModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">

      <!-- Modal content-->
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Add Industry</h4>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label for="BusinessIndustry">Business Industry</label>
                <input type="text" name="BusinessIndustry" id="BusinessIndustry" class="form-control">
                <span class="text-danger BusinessIndustry-error"></span>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-success save-industry">Save</button>
        </div>
      </div>

    </div>
  </div>
  <?php } ?>

  <footer class="main-footer">
    <strong>&copy; <?php echo date('Y'); ?> <?php echo esc(COMPANY_NAME); ?></strong>
  </footer>

  <!-- Control Sidebar -->
  
  <!-- /.control-sidebar -->
  <!-- Add the sidebar's background. This div must be placed
       immediately after the control sidebar -->

</div>
<!-- ./wrapper -->

<!-- Modal -->
<div id="createReminderModal" class="modal fade" role="dialog">
  <div class="modal-dialog modal-sm">

    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Create Reminder</h4>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="">Reminder Date & time</label>
              <input type="text" name="ReminderDate" id="ReminderDate" class="form-control daterangepicker" data-time-picker="true" data-min-date="<?php echo date('Y-m-d H:i'); ?>">
              <span class="ReminderDate-error text-danger"></span>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="Task">Task</label>
              <textarea name="Task" id="Task" class="form-control" cols="30" rows="5"></textarea>
              <span class="Task-error text-danger"></span>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-success save-reminder">Set Reminder</button>
      </div>
    </div>

  </div>
</div>

<!-- jQuery 3 -->
<script src="<?php echo base_url('assets/') ?>js/jquery.min.js"></script>
<!-- Jquery Mark -->
<script src="<?php echo base_url('assets/'); ?>js/jquery.mark.js"></script>
<!-- Bootstrap 3.3.7 -->
<script src="<?php echo base_url('assets/') ?>js/bootstrap.min.js"></script>
<!-- Bootstrap Multiselect -->
<script src="<?php echo base_url('assets/'); ?>js/bootstrap-multiselect.js"></script>
<!-- iCheck 1.0.1 -->
<script src="<?php echo base_url('assets/plugins/icheck/icheck.min.js'); ?>"></script>
<!-- Datatables -->
<script src="<?php echo base_url('assets/'); ?>js/jquery.dataTables.min.js"></script>
<script src="<?php echo base_url('assets/'); ?>js/dataTables.bootstrap.min.js"></script>
<script src="<?php echo base_url('assets/'); ?>js/datatables.mark.min.js"></script>
<script src="<?php echo base_url('assets/'); ?>js/dataTables.responsive.min.js"></script>
<!-- Dynamic datatable -->
<script src="<?php echo base_url('assets/'); ?>js/dynamic_datatable.js"></script>
<!-- Table Sorter -->
<script src="<?php echo base_url('assets/'); ?>js/jquery.tablesorter.min.js"></script>
<!-- Vakata JS Tree -->
<script src="<?php echo base_url('assets/plugins/vakata/jstree.min.js'); ?>"></script>
<!-- Chart JS -->
<script src="<?php echo base_url('assets/js/chart.js'); ?>"></script>
<!-- Seeet Alert -->
<script src="<?php echo base_url('assets/js/sweetalert.min.js'); ?>"></script>
<!-- moment JS -->
<script src="<?php echo base_url('assets/') ?>js/moment.min.js"></script>
<!-- Daterange picker -->
<script src="<?php echo base_url('assets/') ?>js/daterangepicker.js"></script>
<!-- AdminLTE App -->
<script src="<?php echo base_url('assets/') ?>js/adminlte.min.js"></script>
<!-- AdminLTE for demo purposes -->
<script src="<?php echo base_url('assets/') ?>js/demo.js"></script>
<!-- Star Rating JS -->
<script src="<?php echo base_url('assets/') ?>js/jquery.star-rating.js"></script>
<!-- Validate JS -->
<script src="<?php echo base_url('assets/js/jquery.validate.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/additional-methods.min.js'); ?>"></script>
<!-- Device UUID JS -->
<script src="<?php echo base_url('assets/js/device-uuid.min.js'); ?>"></script>
<!-- CK Editor -->
<script src="<?php echo base_url('assets/plugins/ckeditor/ckeditor.js'); ?>"></script>
<!-- Custom Javascript Above common JS Starts -->
<?php if(!empty($add_sup_cust_js)){
  if(is_array($add_sup_cust_js)) {
    for ($i=0; $i <count($add_sup_cust_js) ; $i++) { 
?>
  <script src="<?php echo esc($add_sup_cust_js[$i]); ?>"></script>
<?php 
  } 
}
else { 
?>
  <script src="<?php echo esc($add_sup_cust_js); ?>"></script>
<?php 
    }
  } 
?>
<!-- Custom Javascript Above common JS Ends -->

<!-- Global JS -->
<script src="<?php echo base_url('assets/js/custom.js'); ?>"></script>
<!-- Custom Javascript Below common JS Starts -->
<?php if(!empty($add_bel_global_js)){
  if(is_array($add_bel_global_js)) {
    for ($i=0; $i <count($add_bel_global_js) ; $i++) { 
?>
  <script src="<?php echo esc($add_bel_global_js[$i]); ?>"></script>
<?php 
  } 
}
else { 
?>
  <script src="<?php echo esc($add_bel_global_js); ?>"></script>
<?php 
    }
  } 
?>
<!-- Custom Javascript Below common JS Ends -->
</body>
</html>
