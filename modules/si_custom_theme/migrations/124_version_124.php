<?php
defined('BASEPATH') or exit('No direct script access allowed');
class Migration_Version_124 extends App_module_migration
{
	public function up()
	{  
		$CI = &get_instance();

		if(!$CI->db->field_exists('dark_mode',db_prefix() . 'si_custom_theme_staff')) {
			$CI->db->query('ALTER TABLE `' . db_prefix() . 'si_custom_theme_staff` 
							 ADD `dark_mode` int(11) NOT NULL DEFAULT "0" AFTER `staff_id`');
		}

		if(!$CI->db->field_exists('dark_mode',db_prefix() . 'si_custom_theme_client')) {
			$CI->db->query('ALTER TABLE `' . db_prefix() . 'si_custom_theme_client` 
							 ADD `dark_mode` int(11) NOT NULL DEFAULT "0" AFTER `contact_id`');
		}

		add_option(SI_CUSTOM_THEME_MODULE_NAME.'_dark_mode_theme', 2);
	}
}