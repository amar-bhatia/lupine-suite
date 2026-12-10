<div class="row">
	<div class="col-md-12">
		<div class="box box-success">
			<?php echo form_open_multipart('',['id' => 'save-project-form']); ?>
				<div class="box-header">
					<h3 class="box-title"><?php echo ($project_id == 0)?'Add':'Edit'; ?> Project</h3>
                	<a href="<?php echo base_url('manage-projects'); ?>" class="btn btn-primary pull-right">Manage Projects</a>
				</div>
				<div class="box-body">
					<div class="row">
						<input type="hidden" name="allClientsOffset" id="allClientsOffset" value="30">
						<div class="col-md-4">
							<div class="form-group">
								<label for="ClientID">Select Client <a href="<?php echo base_url('add-client'); ?>" target="_blank">Add Client</a>
								</label>
								<div class="clients-container">
									<select name="ClientID" id="ClientID" class="form-control bs_multiselect" data-client_name="<?php echo set_value('ClientID'); ?>">
										<option value="">Select Client</option>
										<?php for($i=0;$i<count($clients);$i++){ ?>
											<option value="<?php echo esc($clients[$i]['ClientID']); ?>" <?php echo($clients[$i]['ClientID'] == set_value('ClientID'))?'selected':''; ?> >
												<?php echo esc($clients[$i]['ClientName']); ?>
											</option>
										<?php } ?>
									</select>
								</div>
								<span class="text-danger"><?php echo validation_show_error('ClientID'); ?></span>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label for="Project">Project Name <span class="text-danger">*</span></label>
								<input type="text" name="Project" value="<?php echo set_value('Project'); ?>" id="Project" class="form-control">
								<span class="text-danger"><?php echo validation_show_error('Project'); ?></span>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label for="ProjectDesc">Project Description</label>
							</div>
							<textarea name="ProjectDesc" id="ProjectDesc" cols="30" rows="10" class="ckeditor"><?php echo set_value('ProjectDesc'); ?></textarea>
						</div>
					</div>
				</div>
				<div class="box-footer">
					<button type="submit" class="btn btn-success pull-right">Save Project</button>
				</div>			
			<?php echo form_close(); ?>
		</div>
	</div>
</div>