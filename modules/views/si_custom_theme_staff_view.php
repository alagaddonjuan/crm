<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<link href="<?php echo module_dir_url('si_custom_theme','assets/css/si_custom_theme_settings_style.css'); ?>" rel="stylesheet" />
<div id="wrapper">
	<div class="content">
		<div class="row">
			<div class="col-md-12">
				<div class="panel_s">
					<div class="panel-body">
						<h4><?php echo _l('si_ct_select_theme');?>
							<?php if (is_admin() || has_permission('si_custom_theme', '', 'view')) {?>
							<p class="pull-right mright30" data-toggle="tooltip" data-title="<?php echo _l('si_custom_theme') . ' ' . _l('settings');?>">
								<a href="<?php echo admin_url('si_custom_theme');?>"><i class="fa fa-gear fa-lg"></i></a>
							</p>
							<?php } ?>
						</h4>
						<hr class="hr-panel-heading"/>
						<?php echo form_open($this->uri->uri_string());?>
							<div class=" btn-bottom-toolbar text-right">
								<button class="btn btn-info"><?php echo _l('save'); ?></button>
							</div>
							<?php 
							$daily_rotation_enabled = (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_daily_rotation');
							$is_daily_checked = $daily_rotation_enabled && (!isset($personal_theme_id) || (int)$personal_theme_id === 0);
							?>
							<?php if($daily_rotation_enabled){?>
							<div class="setting-color">
								<label>
									<input type="radio" name="staff_theme" value="0" <?php if($is_daily_checked) echo 'checked';?>>
									<span class="icon-check"><i class="fa fa-check-circle"></i></span>
									<span class="split">
										<span class="color bg-q4i-navy"></span>
										<span class="color bg-q4i-blue"></span>
									</span>
									<span class="color bg-q4i-cyan"></span>
								</label>
								<p class="text-center"><strong><?php echo _l('si_ct_daily_rotation_title');?></strong></p>
							</div>
							<?php } ?>
							<?php foreach($theme_list as $theme){
								if ($daily_rotation_enabled) {
									$is_checked = (isset($personal_theme_id) && (int)$personal_theme_id > 0 && (int)$personal_theme_id === (int)$theme['id']);
								} else {
									$is_checked = (isset($personal_theme_id) && (int)$personal_theme_id > 0) ? ((int)$personal_theme_id === (int)$theme['id']) : ((int)$selected_theme === (int)$theme['id']);
								}
							?>
							<div class="setting-color">
								<?php if($theme['theme_type'] !== 'custom'){?>
								<label>
									<input type="radio" name="staff_theme" value="<?php echo ($theme['id'])?>" <?php if($is_checked) echo 'checked';?>>
									<span class="icon-check"><i class="fa fa-check-circle"></i></span>
									<span class="split">
										<span class="color <?php echo ($theme['class'][0])?>"></span>
										<span class="color <?php echo ($theme['class'][1])?>"></span>
									</span>
									<span class="color <?php echo ($theme['class'][2])?>"></span>
								</label>
								<?php }else{?>
								<label>
									<input type="radio" name="staff_theme" value="<?php echo ($theme['id'])?>" <?php if($is_checked) echo 'checked';?>>
									<span class="icon-check"><i class="fa fa-check-circle"></i></span>
									<span class="split">
										<span class="color <?php echo ($theme['class'][0] == 'bg-custom' ? $theme['class'][0] : '')?>" style="background-color:<?php echo ($theme['class'][0] !== 'bg-custom' ? $theme['class'][0] : '');?>;"></span>
										<span class="color <?php echo ($theme['class'][1] == 'bg-custom' ? $theme['class'][1] : '')?>" style="background-color:<?php echo ($theme['class'][1] !== 'bg-custom' ? $theme['class'][1] : '');?>;"></span>
									</span>
									<span class="color <?php echo ($theme['class'][2] == 'bg-custom' ? $theme['class'][2] : '')?>"  style="background-color:<?php echo ($theme['class'][2] !== 'bg-custom' ? $theme['class'][2] : '');?>;"></span>
								</label>
								<?php }?>
								<p class="text-center"><?php echo ($theme['theme_name']);?></p>
							</div>
						<?php }
						echo form_close();
						?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php init_tail(); ?>
<script>
$('input[name="staff_theme"]').on('change', function() {
	$.post(admin_url + 'si_custom_theme/staff_theme/get_theme', {
		theme:$('input[name="staff_theme"]:checked').val(),
	}).done(function(append_data) {
		$('.si_ct_temp_loaded').remove();
		$('.si_ct_loaded').remove();
		$("<style />", {
				class: 'si_ct_temp_loaded',
				type: 'text/css',
				html: append_data
			}).appendTo("head");
	});
});
</script>
</body>
</html>