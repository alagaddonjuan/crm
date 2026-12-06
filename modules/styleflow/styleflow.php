<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Invoice Templates
Description: Customizable, modern invoice templates and styling studio for Q4I CRM.
Version: 1.0.0
Author: Q4 International Ltd
Author URI: https://q4iltd.com
Requires at least: 1.0.*
*/

define('STYLEFLOW_MODULE_NAME', 'styleflow');

hooks()->add_action('admin_init', 'styleflow_module_init_menu_items');
hooks()->add_action('admin_init', 'styleflow_permissions');

/**
 * Load the module helper
 */
$CI = &get_instance();
$CI->load->helper(STYLEFLOW_MODULE_NAME . '/styleflow');

function styleflow_permissions()
{
    $capabilities = [];

    $capabilities['capabilities'] = [
        'view' => _l('permission_view'),
        'edit' => _l('permission_edit')
    ];
    register_staff_capabilities('styleflow', $capabilities, _l('styleflow'));
}

/**
 * Register activation module hook
 */
register_activation_hook(STYLEFLOW_MODULE_NAME, 'styleflow_module_activation_hook');

function styleflow_module_activation_hook()
{
    $CI = &get_instance();
    require_once(__DIR__ . '/install.php');
}

/**
 * Register language files, must be registered if the module is using languages
 */
register_language_files(STYLEFLOW_MODULE_NAME, [STYLEFLOW_MODULE_NAME]);

/**
 * Init module menu items in setup in admin_init hook
 * @return null
 */
function styleflow_module_init_menu_items()
{
    $CI = &get_instance();

    if (has_permission('styleflow', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('styleflow', [
            'slug' => 'styleflow',
            'name' => _l('styleflow'),
            'position' => 6,
            'icon' => 'fas fa-palette',
            'href' => admin_url('styleflow/manage_invoice_templates')
        ]);
    }
}

function styleflow_appint(){	//Nulled	
}
function styleflow_preactivate($module_name){	//Nulled	
}
function styleflow_predeactivate($module_name){	//Nulled	
}
function styleflow_uninstall($module_name){	//Nulled	
}