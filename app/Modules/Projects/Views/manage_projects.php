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
		<div class="box box-success">
			<div class="box-header">
				<h3 class="box-title">Manage Projects</h3>
				<?php if(session()->get('user_data')['Privilege'] == 'Admin'){ ?>
				<a href="<?php echo base_url('add-project'); ?>" class="btn btn-success pull-right <?php echo $btn_class; ?> ">Add Project</a>
				<?php } ?>
			</div>
		</div>
	</div>
</div>

<?php 
	if($subscription_time_left['years'] >=0 && $subscription_time_left['months'] >=0 && $subscription_time_left['days'] >= 0 && $subscription_time_left['hours'] >= 0 && $subscription_time_left['minutes'] >= 0 && $subscription_time_left['seconds'] > 0){
				?>

<?php } ?>


<div class="row">
	<div class="col-md-12">
		<div class="box box-success">
			<div class="box-body">
				<div class="dataTables_wrapper form-inline dt-bootstrap <?php echo $datatable_hide_class; ?>">
					<table class="table table-bordered table-hover dataTable shadow commonDataTable task-table" data-url="<?php echo base_url('api/projects/get_projects') ?>" data-responsive="true">
						<thead>
							<tr>
								<th data-sortable="false">Sr.</th>
								<th id="ClientName">Client Name</th>
								<th id="Project" data-sortable="false">Project</th>

								<?php
									$action = ''; 
									if(session()->get('user_data')['Privilege'] == 'Admin'){
										$action .= '<a href="'.base_url('edit-project/').'{ProjectID}" class="btn btn-warning btn-xs"><i class="fa fa-edit"></i></a> <button data-project_id="{ProjectID}" class="btn btn-danger btn-xs delete-project" title="delete"><i class="fa fa-trash"></i></button>';
									}
								?>
								
								<th data-render='true' data-render_html='<button type="button" class="btn btn-info btn-xs"><i class="fa fa-eye"></i></button> <?php echo esc($action); ?>' data-sortable="false">Action</th>

							</tr>
						</thead>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>