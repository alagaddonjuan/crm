<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Version_110 extends App_module_migration
{
  public function up()
  {      
    $CI = &get_instance();
    
    // Add work_location to Perfex core taskstimers table
    if (!$CI->db->field_exists('work_location', db_prefix() . 'taskstimers')) { 
      $CI->db->query('ALTER TABLE `' . db_prefix() . "taskstimers`
        ADD COLUMN `work_location` VARCHAR(50) NULL DEFAULT 'Onsite';");
    }

    // Add onsite and remote tracking to payslip details
    if (!$CI->db->field_exists('total_onsite_task_hours', db_prefix() . 'hrp_payslip_details')) { 
      $CI->db->query('ALTER TABLE `' . db_prefix() . "hrp_payslip_details`
        ADD COLUMN `total_onsite_task_hours` DECIMAL(15,2) DEFAULT '0',
        ADD COLUMN `total_remote_task_hours` DECIMAL(15,2) DEFAULT '0';");
    }

    // Register the new columns into the payroll columns list
    $CI->load->helper('hr_payroll/hr_payroll');

    if (hr_payroll_payroll_column_exist('"total_onsite_task_hours"') == 0) {
      $CI->db->query('INSERT INTO `' . db_prefix() . 'hrp_payroll_columns` (`column_key`, `taking_method`, `function_name`, `value_related_to`, `display_with_staff`, `description`, `date_created`, `staff_id_created`, `order_display`, `is_edit`) VALUES ("Total onsite task hours", "system", "total_onsite_task_hours", "", "true", "Total onsite task hours", "'.date("Y-m-d H:i:s").'", "'.get_staff_user_id().'", "16", "no");');
    }

    if (hr_payroll_payroll_column_exist('"total_remote_task_hours"') == 0) {
      $CI->db->query('INSERT INTO `' . db_prefix() . 'hrp_payroll_columns` (`column_key`, `taking_method`, `function_name`, `value_related_to`, `display_with_staff`, `description`, `date_created`, `staff_id_created`, `order_display`, `is_edit`) VALUES ("Total remote task hours", "system", "total_remote_task_hours", "", "true", "Total remote task hours", "'.date("Y-m-d H:i:s").'", "'.get_staff_user_id().'", "16", "no");');
    }
  }
}
