<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Dynamic QR Code & NFC Digital Business Cards
Description: Create custom-branded dynamic QR codes for marketing campaigns & staff NFC digital business cards with automatic 2-way lead capture into Perfex CRM.
Version: 1.0.0
Requires at least: 2.3.0
Author: Michael
Author URI: https://crm.q4iltd.com
*/

define('PERFEX_DYNAMIC_QR_MODULE_NAME', 'perfex_dynamic_qr');

// Register activation and deactivation hooks
register_activation_hook(PERFEX_DYNAMIC_QR_MODULE_NAME, 'perfex_dynamic_qr_activation_hook');
register_deactivation_hook(PERFEX_DYNAMIC_QR_MODULE_NAME, 'perfex_dynamic_qr_deactivation_hook');

/**
 * Module Activation Hook
 */
function perfex_dynamic_qr_activation_hook()
{
    $CI = &get_instance();
    require_once(__DIR__ . '/install.php');
}

/**
 * Module Deactivation Hook
 */
function perfex_dynamic_qr_deactivation_hook()
{
    // Clean up or temporary disable tasks if needed
}

// Register language files
register_language_files(PERFEX_DYNAMIC_QR_MODULE_NAME, [PERFEX_DYNAMIC_QR_MODULE_NAME]);

// Hook into Perfex CRM admin menu initialization
hooks()->add_action('admin_init', 'perfex_dynamic_qr_init_menu_items');

/**
 * Init dynamic QR module menu items in setup or main menu
 */
function perfex_dynamic_qr_init_menu_items()
{
    $CI = &get_instance();

    if (has_permission('dynamic_qr', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('dynamic-qr-menu', [
            'name'     => 'Dynamic QR & NFC',
            'icon'     => 'fa-solid fa-qrcode',
            'position' => 32,
        ]);

        $CI->app_menu->add_sidebar_children_item('dynamic-qr-menu', [
            'slug'     => 'dynamic-qr-all',
            'name'     => 'All QR Codes',
            'href'     => admin_url('perfex_dynamic_qr/dynamic_qr'),
            'position' => 1,
        ]);

        $CI->app_menu->add_sidebar_children_item('dynamic-qr-menu', [
            'slug'     => 'dynamic-qr-create-marketing',
            'name'     => 'New Marketing QR',
            'href'     => admin_url('perfex_dynamic_qr/dynamic_qr/create?type=marketing'),
            'position' => 2,
        ]);

        $CI->app_menu->add_sidebar_children_item('dynamic-qr-menu', [
            'slug'     => 'dynamic-qr-staff-cards',
            'name'     => 'Staff NFC Cards',
            'href'     => admin_url('perfex_dynamic_qr/dynamic_qr/staff_cards'),
            'position' => 3,
        ]);
    }
}

// Register custom permissions in Perfex CRM
hooks()->add_action('admin_init', 'perfex_dynamic_qr_permissions');

function perfex_dynamic_qr_permissions()
{
    $capabilities = [];
    $capabilities['capabilities'] = [
        'view'   => _l('permission_view') . '(' . _l('permission_global') . ')',
        'create' => _l('permission_create'),
        'edit'   => _l('permission_edit'),
        'delete' => _l('permission_delete'),
    ];

    register_staff_capabilities('dynamic_qr', $capabilities, 'Dynamic QR & NFC');
}
