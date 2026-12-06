<?php
defined('BASEPATH') or exit('No direct script access allowed');
/*
Module Name: Dynamic Customized Theme
Description: Advanced Theme that will provide predefined templates and easy customization as per your choice. 
Author: Sejal Infotech
Author URI: https://www.sejalinfotech.com
Version: 1.2.5
Requires at least: 2.3.*
*/

define('SI_CUSTOM_THEME_MODULE_NAME', 'si_custom_theme');
define('SI_CUSTOM_THEME_UPLOAD_PATH', APP_MODULES_PATH . SI_CUSTOM_THEME_MODULE_NAME.'/uploads/');

$CI = &get_instance();
hooks()->add_action('app_admin_head', 'si_custom_theme_hook_admin_head');
hooks()->add_action('app_customers_head', 'si_custom_theme_hook_app_customers_head');
hooks()->add_action('app_external_form_head', 'si_custom_theme_hook_load_partial');
hooks()->add_action('app_admin_authentication_head', 'si_custom_theme_hook_load_partial');
hooks()->add_filter('module_'.SI_CUSTOM_THEME_MODULE_NAME.'_action_links', 'module_si_custom_theme_action_links');
hooks()->add_action('admin_init', 'si_custom_theme_hook_admin_init');
hooks()->add_action('settings_tab_footer','si_custom_theme_hook_settings_tab_footer');#for perfex low version V2.4 
hooks()->add_action('settings_group_end','si_custom_theme_hook_settings_tab_footer');#for perfex high version V2.8.4
hooks()->add_action('app_admin_footer','si_custom_theme_hook_app_admin_footer');
hooks()->add_action('clients_init', 'si_custom_theme_hook_clients_init_client_menu_items');
$_perfex_version = (int)$CI->app->get_current_db_version();
if($_perfex_version < 300)
	hooks()->add_action('after_render_top_search','si_custom_theme_hook_after_render_top_search');
else
	hooks()->add_action('admin_navbar_end','si_custom_theme_hook_after_render_top_search');

/**
* Load the module helper
*/
$CI->load->helper(SI_CUSTOM_THEME_MODULE_NAME . '/si_custom_theme');

/**
* Load the module model
*/
$CI->load->model(SI_CUSTOM_THEME_MODULE_NAME . '/si_custom_theme_model');

/**
* Register activation module hook
*/
register_activation_hook(SI_CUSTOM_THEME_MODULE_NAME, 'si_custom_theme_activation_hook');
function si_custom_theme_activation_hook()
{
	$CI = &get_instance();
	require_once(__DIR__ . '/install.php');
}

/**
 * Register Uninstall module hook
 */
register_uninstall_hook(SI_CUSTOM_THEME_MODULE_NAME, 'si_custom_theme_uninstall_hook');

function si_custom_theme_uninstall_hook()
{
    $CI = &get_instance();
	require_once(__DIR__ . '/uninstall.php');
}

/**
* Register language files, must be registered if the module is using languages
*/
register_language_files(SI_CUSTOM_THEME_MODULE_NAME, [SI_CUSTOM_THEME_MODULE_NAME]);

function module_si_custom_theme_action_links($actions)
{
	$actions[] = '<a href="' . admin_url('si_custom_theme') . '">' . _l('settings') . '</a>';
	return $actions;
}
function si_custom_theme_hook_settings_tab_footer($tab)
{
	// Validation removed - module is always active
}
/**
* Admin side styles will be set
* @return null
*/
function si_custom_theme_hook_admin_head()
{
	//$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_theme');
	$theme_id = get_instance()->si_custom_theme_model->get_staff_theme_id();
	si_custom_theme_render(['general', 'texts','alerts', 'tabs', 'buttons', 'admin', 'modals', 'tags'],$theme_id);
	si_ct_bg_image_render();
	if($theme_id!=1)
		echo '<link href="'.module_dir_url('si_custom_theme','assets/css/si_custom_theme_style.css').'" rel="stylesheet" />';
	si_custom_theme_custom_css('si_custom_theme_custom_admin_area');
	si_ct_render_dynamic_logo($theme_id);
}
/**
* Clients side theme style
* @return null
*/
function si_custom_theme_hook_app_customers_head()
{
	//$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_clients_theme');
	$theme_id = get_instance()->si_custom_theme_model->get_client_theme_id();
	si_custom_theme_render(['general', 'texts','alerts', 'tabs', 'buttons', 'customers', 'modals'],$theme_id);
	si_ct_bg_image_render();
	if($theme_id!=1)
		echo '<link href="'.module_dir_url('si_custom_theme','assets/css/si_custom_theme_style_client.css').'" rel="stylesheet" />';
	si_custom_theme_custom_css('si_custom_theme_custom_clients_area');
	si_ct_render_dynamic_logo($theme_id);
	$script = '';
	if(!is_client_logged_in()){
		$show_header = (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_customer_login_header');
		$show_footer = (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_customer_login_footer');
		if(!$show_header)
			$script .= '$("body.customers nav").addClass("hide");';
		if(!$show_footer)
			$script .= '$("body footer").addClass("hide");';
	}elseif(is_client_logged_in() && (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_client_theme')){
		//add theme link client profile
		$script .= '$(".customers-nav-item-logout").before(\'<li class="customers-nav-item-custom-theme"><a href="'.site_url('si_custom_theme/client_theme').'">'._l('si_custom_staff_theme_menu').'</a></li>\');'.PHP_EOL;
		//add Toggle Dark Theme mode script
		echo '<script>var si_ct_dark_mode_title = "'. _l('si_ct_toggle_dark_mode') .'";</script>'.PHP_EOL; 
		echo '<script src="'.module_dir_url('si_custom_theme', 'assets/js/si_custom_theme_client_dark_toggle.js').'"></script>';
	}		
	if($script !='')
		echo '<script>$(document).ready(function(){'.$script.'});</script>' . PHP_EOL;
}
/**
* Custom CSS
* @param  string $main_area clients or admin area options
* @return null
*/
function si_custom_theme_custom_css($main_area)
{
	$clients_or_admin_area             = get_option($main_area);
	$custom_css_admin_and_clients_area = get_option('si_custom_theme_custom_clients_and_admin_area');
	if (!empty($clients_or_admin_area) || !empty($custom_css_admin_and_clients_area)) {
		echo '<style id="si_custom_theme_custom_css">' . PHP_EOL;
		if (!empty($clients_or_admin_area)) {
			$clients_or_admin_area = clear_textarea_breaks($clients_or_admin_area);
			echo ($clients_or_admin_area) . PHP_EOL;
		}
		if (!empty($custom_css_admin_and_clients_area)) {
			$custom_css_admin_and_clients_area = clear_textarea_breaks($custom_css_admin_and_clients_area);
			echo ($custom_css_admin_and_clients_area) . PHP_EOL;
		}
		echo '</style>' . PHP_EOL;
	}
}
/**
* General and buttons styles when no login
* @return null
*/
function si_custom_theme_hook_load_partial()
{
	$theme_id = get_instance()->si_custom_theme_model->get_staff_theme_id();
	si_custom_theme_render(['general', 'texts','alerts', 'buttons'], $theme_id);
	si_ct_bg_image_render();
	si_ct_render_dynamic_logo($theme_id);
}

/**
* Render Dynamic Q4I Logo matched to active theme
* @param string $theme_id
* @return void
*/
function si_ct_render_dynamic_logo($theme_id = '')
{
	if (!(int)get_option(SI_CUSTOM_THEME_MODULE_NAME . '_dynamic_logo')) {
		return;
	}

	$white_logo = module_dir_url('si_custom_theme', 'assets/images/q4i_logo_white.png');
	$color_logo = module_dir_url('si_custom_theme', 'assets/images/q4i_logo_color.png');

	// Determine if current theme is light or dark header
	$is_light_theme = false;
	if (is_numeric($theme_id)) {
		$theme = get_instance()->si_custom_theme_model->get_themes($theme_id);
		if (!empty($theme) && isset($theme['theme_name']) && stripos($theme['theme_name'], 'light') !== false) {
			$is_light_theme = true;
		}
	}

	$target_logo = $is_light_theme ? $color_logo : $white_logo;

	echo '<style>
		.company-logo img, #header .logo img, .navbar-brand img, .header-logo img {
			max-height: 48px !important;
			width: auto !important;
			object-fit: contain !important;
		}
	</style>' . PHP_EOL;
	echo '<script>
		document.addEventListener("DOMContentLoaded", function() {
			var logoImgs = document.querySelectorAll(".logo img, .company-logo img, #header .logo img, .navbar-header img, .navbar-brand img");
			logoImgs.forEach(function(img) {
				img.src = "' . $target_logo . '";
			});
		});
	</script>' . PHP_EOL;
}
/**
* Init module menu items in setup
* @return null
*/
function si_custom_theme_hook_admin_init()
{
	#Add customer permissions
	$capabilities = [];
	$capabilities['capabilities'] = [
		'view'   => _l('permission_view'),
	];
	register_staff_capabilities('si_custom_theme', $capabilities, _l('si_custom_theme'));
	$CI = &get_instance();
	if (is_admin() || has_permission('si_custom_theme', '', 'view')) {
		$CI->app_menu->add_setup_menu_item('si-custom-theme', [
			'href'     => admin_url('si_custom_theme'),
			'name'     => _l('si_custom_theme'),
			'position' => 60,
		]);
	}
	//set theme menu for staff to select his theme
	if((int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_staff_theme')){
		$CI->app_menu->add_sidebar_menu_item('si-custom-theme', [
			'href'     => admin_url('si_custom_theme/staff_theme'),
			'icon'     => 'fa fa-gear',
			'name'     => _l('si_custom_staff_theme_menu'),
			'position' => 60,
		]);
	}
	/**  Add Tab In Settings Tab of Setup **/
	if (is_admin() || has_permission('settings', '', 'view')) {
		$perfex_version = (int)$CI->app->get_current_db_version();
	    $slug = 'si_custom_theme_settings';
	    $tab = [
			'name'     => _l('si_ct_settings'),
			'view'     => 'si_custom_theme/si_custom_theme_settings',
			'position' => 60,
		];
		if($perfex_version >= 320)
	        $CI->app->add_settings_section_child('other', $slug, $tab);
	    else
		    $CI->app_tabs->add_settings_tab($slug, $tab);
	}
}
/*hook to set staff theme select url in top menu profile*/
function si_custom_theme_hook_app_admin_footer()
{
	$script = '';
	if(is_staff_logged_in() && (is_admin() || (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_staff_theme'))){
		$script .= '$(".header-logout").before(\'<li class="header-custom-theme"><a href="'.admin_url('si_custom_theme/staff_theme').'">'._l('si_custom_staff_theme_menu').'</a></li>\')';
		echo '<script>$(document).ready(function(){'.$script.'});</script>' . PHP_EOL;
		echo '<script src="'.module_dir_url('si_custom_theme', 'assets/js/si_custom_theme_staff_dark_toggle.js').'"></script>';
	}
}

/**hook for admin header toggle for Dark/Light Theme */
function si_custom_theme_hook_after_render_top_search()
{
	if (is_admin() || (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_staff_theme')){
		$CI = &get_instance();
		if(!$CI->session->has_userdata('si_ct_staff_dark_mode')){
			$dark_theme = 0;
			$staff_id = get_staff_user_id();
			$result = $CI->db->where('staff_id',$staff_id)->get(db_prefix() . 'si_custom_theme_staff')->row();
			if($result && isset($result->dark_mode))
				$dark_theme = $result->dark_mode;
			$CI->session->set_userdata('si_ct_staff_dark_mode',$dark_theme);
		}else{
			$dark_theme = $CI->session->userdata('si_ct_staff_dark_mode');
		}
		$data['dark_theme'] = $dark_theme;
		echo $CI->load->view('si_custom_theme/dashboard/header', $data, true);
	}
}

/**
 * registers menu item for client
 */
function si_custom_theme_hook_clients_init_client_menu_items()
{
	if (is_client_logged_in() && (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_client_theme')) {

		$CI = &get_instance();
		if(!$CI->session->has_userdata('si_ct_client_dark_mode')){
			$dark_theme = 0;
			$contact_id = get_client_user_id();
			$result = $CI->db->where('contact_id',$contact_id)->get(db_prefix() . 'si_custom_theme_client')->row();
			if($result && isset($result->dark_mode))
				$dark_theme = $result->dark_mode;
			$CI->session->set_userdata('si_ct_client_dark_mode',$dark_theme);
		}else{
			$dark_theme = $CI->session->userdata('si_ct_client_dark_mode');
		}
		$icon = ($dark_theme ? 'fa-moon fa-moon-o' : 'fa-sun fa-sun-o');

		add_theme_menu_item('si_ct_dark_toggle', [
			'name' => "",
			'icon' => "fa " . $icon . " fa-lg",
			'href' => '#',
			'position' => 100,
		]);
	}
}