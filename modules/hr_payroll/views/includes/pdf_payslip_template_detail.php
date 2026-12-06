<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>
<div id="wrapper">
	<div class="content">
		<div class="row">
			<?php 
				$template_id = '';

			 ?>
			<?php if(isset($pdf_payslip_template)){
				$template_id = $pdf_payslip_template->id;
			 ?>
				<div class="member">
					<?php echo form_hidden('isedit'); ?>
					<?php echo form_hidden('contractid',$pdf_payslip_template->id); ?>
				</div>
			<?php } ?>
			
			<?php echo form_open_multipart(admin_url('hr_payroll/payslip_pdf_template/'.$template_id),array('class'=>'pdf-payslip-template-form','autocomplete'=>'off')); ?>


			<div class="col-md-12" >
				<div class="panel_s">
					
					<div class="panel-body">

						<div class="row mb-5">
							<div class="col-md-12">
								<h4 class="no-margin"><?php echo new_html_entity_decode($title) ?></h4>
							</div>
						</div>

						<!-- start tab -->
						<div class="modal-body">

							<div class="tab-content">
								<!-- start general infor -->
								<div class="row">
								<h5 class="h5-color"><?php echo _l('general_info'); ?></h5>
								<hr class="hr-color">

									<?php 

									$name = (isset($pdf_payslip_template) ? $pdf_payslip_template->name : ''); 
									$payslip_template_id = isset($pdf_payslip_template) ? $pdf_payslip_template->payslip_template_id: '';

									?>

									<?php $attrs = (isset($pdf_payslip_template) ? array() : array('autofocus'=>true)); ?>

									<div class="row">
									<div class="col-md-6">
										<?php echo render_input('name','pdf_payslip_template',$name,'text',$attrs); ?>   
									</div>

									<div  class="col-md-6">
										<div class="form-group">
											<label><small class="req text-danger">* </small><?php echo _l('payslip_template'); ?></label>
											<select name="payslip_template_id" id="payslip_template_id" data-live-search="true" class="selectpicker" data-actions-box="true" data-width="100%" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
												<?php foreach($payslip_templates as $payslip_template) { 
													$selected = '';
													if(($payslip_template['id'] == $payslip_template_id)){
														$selected = 'selected';
													}

													?>
													<option value="<?php echo new_html_entity_decode($payslip_template['id']); ?>" <?php echo new_html_entity_decode($selected); ?>><?php echo new_html_entity_decode($payslip_template['templates_name']); ?></option>
												<?php } ?>
											</select>
										</div>
									</div>
									</div>

								</div>

								<div class="row">

									<h5 class="h5-color"><?php echo _l('pdf_payslip_template'); ?></h5>
									<hr class="hr-color">

									<div class="row">

										<div class="col-md-8">
											<?php 
											$can_edit = has_permission('hrp_setting', '', 'edit') || has_permission('hrp_setting', '', 'create') || is_admin();
											if(!$can_edit) { ?>
												<div class="alert alert-warning contract-edit-permissions">
													<?php echo _l('pdf_payslip_content_permission_edit_warning'); ?>
												</div>
											<?php } ?>

											<!-- Toolbar -->
											<div class="payslip-editor-toolbar mbot5" style="background: #f8fafc; border: 1px solid #d2d2d2; border-bottom: none; border-radius: 4px 4px 0 0; padding: 6px 10px; display: flex; flex-wrap: wrap; gap: 4px; align-items: center;">
												<div class="btn-group mright5" style="display: inline-block;">
													<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="font-weight: 600;">
														<i class="fa fa-magic"></i> Predefined Templates <span class="caret"></span>
													</button>
													<ul class="dropdown-menu">
														<li><a href="javascript:void(0)" onclick="load_predefined_template('corporate'); return false;"><b><i class="fa fa-star text-warning"></i> Modern Corporate (Recommended)</b></a></li>
														<li><a href="javascript:void(0)" onclick="load_predefined_template('detailed'); return false;"><i class="fa fa-clock-o text-info"></i> Executive Itemized (With Hours)</a></li>
														<li><a href="javascript:void(0)" onclick="load_predefined_template('minimalist'); return false;"><i class="fa fa-file-text-o text-muted"></i> Clean Minimalist</a></li>
													</ul>
												</div>
												<span style="border-left: 1px solid #d2d2d2; height: 18px; margin: 0 4px;"></span>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('bold')" title="Bold (Ctrl+B)"><i class="fa fa-bold"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('italic')" title="Italic (Ctrl+I)"><i class="fa fa-italic"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('underline')" title="Underline (Ctrl+U)"><i class="fa fa-underline"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('strikeThrough')" title="Strikethrough"><i class="fa fa-strikethrough"></i></button>
												<span style="border-left: 1px solid #d2d2d2; height: 18px; margin: 0 4px;"></span>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('justifyLeft')" title="Align Left"><i class="fa fa-align-left"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('justifyCenter')" title="Align Center"><i class="fa fa-align-center"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('justifyRight')" title="Align Right"><i class="fa fa-align-right"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('justifyFull')" title="Justify"><i class="fa fa-align-justify"></i></button>
												<span style="border-left: 1px solid #d2d2d2; height: 18px; margin: 0 4px;"></span>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('insertUnorderedList')" title="Bullet List"><i class="fa fa-list-ul"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('insertOrderedList')" title="Numbered List"><i class="fa fa-list-ol"></i></button>
												<span style="border-left: 1px solid #d2d2d2; height: 18px; margin: 0 4px;"></span>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('formatBlock', 'h2')" title="Heading 2"><b>H2</b></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('formatBlock', 'h3')" title="Heading 3"><b>H3</b></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('formatBlock', 'p')" title="Paragraph"><b>P</b></button>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('insertHorizontalRule')" title="Horizontal Line"><i class="fa fa-minus"></i></button>
												<button type="button" class="btn btn-default btn-xs" onclick="insert_editor_table()" title="Insert Table"><i class="fa fa-table"></i> Table</button>
												<span style="border-left: 1px solid #d2d2d2; height: 18px; margin: 0 4px;"></span>
												<button type="button" class="btn btn-default btn-xs" onclick="format_editor('removeFormat')" title="Clear Formatting"><i class="fa fa-eraser"></i></button>
												<button type="button" class="btn btn-default btn-xs" id="toggle_code_view_btn" onclick="toggle_editor_code_view()" title="HTML Source Code" style="margin-left: auto;"><i class="fa fa-code"></i> HTML</button>
											</div>

											<div id="payslip_template_editor" class="tc-content<?php if($can_edit){echo ' editable';} ?>"
												contenteditable="<?php echo $can_edit ? 'true' : 'false'; ?>"
												style="border:1px solid #d2d2d2; min-height:350px; max-height:650px; border-radius: 0 0 4px 4px; padding: 16px; background: #fff; font-size: 14px; line-height: 1.6; outline: none; overflow-y: auto;">
												<?php
												$template_content = isset($pdf_payslip_template) ? $pdf_payslip_template->content : '';
												$is_empty = empty($template_content) || trim(strip_tags($template_content)) === '';
												if($is_empty && $can_edit){ ?>
													<div class="template-starter-card" style="text-align: center; padding: 35px 20px; background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 6px; margin: 15px 0;">
														<h4 style="color: #1e293b; font-weight: 700; margin-bottom: 8px;"><i class="fa fa-file-text-o text-primary"></i> Choose a Ready-to-Use Payslip Template</h4>
														<p style="color: #64748b; font-size: 13px; max-width: 550px; margin: 0 auto 20px;">Get started immediately with a pre-formatted payslip layout containing all company headers, staff tables, and salary merge tags:</p>
														<div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">
															<button type="button" class="btn btn-primary btn-sm" onclick="load_predefined_template('corporate'); return false;"><i class="fa fa-star"></i> Load Modern Corporate</button>
															<button type="button" class="btn btn-info btn-sm" onclick="load_predefined_template('detailed'); return false;"><i class="fa fa-clock-o"></i> Load Executive (With Hours)</button>
															<button type="button" class="btn btn-default btn-sm" onclick="load_predefined_template('minimalist'); return false;"><i class="fa fa-file-text-o"></i> Load Clean Minimalist</button>
														</div>
													</div>
												<?php } else {
													echo $template_content;
												}
												?>
											</div>
											<textarea name="content" id="payslip_template_content" class="hide form-control" style="min-height: 350px; font-family: monospace; font-size: 13px;"><?php echo htmlspecialchars($template_content ?? ''); ?></textarea>
											<textarea name="mce_0" id="payslip_template_mce_0" class="hide"><?php echo htmlspecialchars($template_content ?? ''); ?></textarea>
										</div>

										<div class="col-md-4">
											<?php if(isset($pdf_payslip_merge_fields)){ ?>
												<p class="bold mtop10 text-right"><a href="#" onclick="slideToggle('.avilable_merge_fields'); return false;"><?php echo _l('available_merge_fields'); ?></a></p>
												<div class=" avilable_merge_fields mtop15 ">
													<div class="form-group" style="margin-bottom: 8px;">
														<input type="text" id="search_merge_fields" class="form-control" placeholder="Search merge fields..." style="font-size: 12px; height: 30px;">
													</div>
													<ul class="list-group" id="merge_fields_list" style="max-height: 480px; overflow-y: auto; margin-bottom: 0;">
														<?php
														foreach($pdf_payslip_merge_fields as $field){
															foreach($field as $f){
																echo '<li class="list-group-item merge-field-item" style="cursor: pointer; padding: 8px 10px; display: flex; justify-content: space-between; align-items: center;" data-key="'.htmlspecialchars($f['key']).'" title="Click to insert '.htmlspecialchars($f['key']).'">';
																echo '<span class="merge-field-name" style="font-size: 12px; font-weight: 600; color: #333;">'.htmlspecialchars($f['name']).'</span>';
																echo '<span class="label label-info merge-field-badge" style="font-family: monospace; font-size: 11px; padding: 3px 6px;">'.htmlspecialchars($f['key']).'</span>';
																echo '</li>';
															}
														}
														?>
													</ul>
												</div>
											<?php } ?>
										</div>

									</div>


								</div>

							</div>
						</div>

						<div class="modal-footer">
							<a href="<?php echo admin_url('hr_payroll/setting?group=pdf_payslip_template'); ?>"  class="btn btn-default mr-2 "><?php echo _l('hr_close'); ?></a>
							<?php if(has_permission('hrp_setting', '', 'create') || has_permission('hrp_setting', '', 'edit')){ ?>
								<button type="submit" class="btn btn-info"><?php echo _l('submit'); ?></button>

							<?php } ?>
						</div>

					</div>
				</div>
			</div>

			<?php echo form_close(); ?>
		</div>

	</div>
	<?php init_tail(); ?>
	<?php 
	require('modules/hr_payroll/assets/js/settings/pdf_payslip_template_js.php');
	?>

</body>
</html>
