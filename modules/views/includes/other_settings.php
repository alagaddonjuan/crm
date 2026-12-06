<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<hr />
<div class="row">
	<div class="col-md-6">
		<?php echo render_yes_no_option(SI_CUSTOM_THEME_MODULE_NAME.'_customer_login_header','si_ct_settings_customer_login_header'); ?>
	</div>
	<div class="col-md-6">
		<?php echo render_yes_no_option(SI_CUSTOM_THEME_MODULE_NAME.'_customer_login_footer','si_ct_settings_customer_login_footer'); ?>
	</div>
</div>
<hr />
<div class="row">
	<div class="col-md-6">
		<?php echo render_yes_no_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_staff_theme','si_ct_settings_enable_staff_theme'); ?>
	</div>
	<div class="col-md-6">
		<?php echo render_yes_no_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_client_theme','si_ct_settings_enable_client_theme'); ?>
	</div>
</div>
<hr />
<div class="row">
	<div class="col-md-6">
		<?php echo render_yes_no_option(SI_CUSTOM_THEME_MODULE_NAME.'_daily_rotation','si_ct_settings_daily_rotation'); ?>
	</div>
	<div class="col-md-6">
		<?php echo render_yes_no_option(SI_CUSTOM_THEME_MODULE_NAME.'_dynamic_logo','si_ct_settings_dynamic_logo'); ?>
	</div>
</div>
<hr />
<div class="row">
	<div class="col-md-4">
		<?php 
		$theme_list = $this->si_custom_theme_model->get_themes();
		echo render_select('settings['.SI_CUSTOM_THEME_MODULE_NAME.'_dark_mode_theme]',$theme_list,array('id','theme_name'),'si_ct_settings_dark_mode_theme',get_option(SI_CUSTOM_THEME_MODULE_NAME.'_dark_mode_theme'),array('data-none-selected-text'=>_l('dropdown_non_selected_tex')),array(),'no-margin');?>
	</div>
</div>	