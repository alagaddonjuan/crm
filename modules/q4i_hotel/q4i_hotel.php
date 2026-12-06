<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Hospitality & PMS
Module URI: https://q4iltd.com
Description: Configurable Hotels, Guest Houses & Short-Let Apartments PMS with Visual Front Desk Calendar, Housekeeping Board, Caution Deposits, Public Direct Booking, and Restaurant/Lounge Room-Folio Bridge for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_HOTEL_MODULE_NAME', 'q4i_hotel');

register_activation_hook(Q4I_HOTEL_MODULE_NAME, 'q4i_hotel_activation_hook');
register_deactivation_hook(Q4I_HOTEL_MODULE_NAME, 'q4i_hotel_deactivation_hook');

function q4i_hotel_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_hotel_deactivation_hook()
{
    // Preserve guest reservations, folios, and room history on deactivation
}

$CI = &get_instance();
$CI->load->helper(Q4I_HOTEL_MODULE_NAME . '/q4i_hotel');

register_language_files(Q4I_HOTEL_MODULE_NAME, [Q4I_HOTEL_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_hotel_permissions');
hooks()->add_action('admin_init', 'q4i_hotel_init_menu_items', 14);
hooks()->add_action('after_payment_added', 'q4i_hotel_handle_invoice_payment');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_hotel_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_hotel_save_saas_onboarding_profile');

function q4i_hotel_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_HOTEL_MODULE_NAME, $capabilities, _l('q4i_hotel'));
}

function q4i_hotel_init_menu_items()
{
    if (staff_cant('view', Q4I_HOTEL_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_hotel_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-hotel-menu', [
        'name'     => _l('q4i_hotel'),
        'icon'     => 'fa fa-bed',
        'position' => 30,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-hotel-menu', [
        'slug'     => 'q4i-htl-desk',
        'name'     => _l('q4i_htl_desk'),
        'icon'     => 'fa fa-calendar-days',
        'href'     => admin_url('q4i_hotel/desk'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-hotel-menu', [
        'slug'     => 'q4i-htl-reservations',
        'name'     => _l('q4i_htl_reservations'),
        'icon'     => 'fa fa-file-invoice-dollar',
        'href'     => admin_url('q4i_hotel/reservations'),
        'position' => 2,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-hotel-menu', [
        'slug'     => 'q4i-htl-rooms',
        'name'     => _l('q4i_htl_rooms'),
        'icon'     => 'fa fa-door-open',
        'href'     => admin_url('q4i_hotel/rooms'),
        'position' => 3,
    ]);

    if ($settings['enable_housekeeping']) {
        $CI->app_menu->add_sidebar_children_item('q4i-hotel-menu', [
            'slug'     => 'q4i-htl-housekeeping',
            'name'     => _l('q4i_htl_housekeeping'),
            'icon'     => 'fa fa-broom',
            'href'     => admin_url('q4i_hotel/housekeeping'),
            'position' => 4,
        ]);
    }

    if (is_admin() || staff_can('edit', Q4I_HOTEL_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-hotel-menu', [
            'slug'     => 'q4i-htl-settings',
            'name'     => _l('q4i_htl_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_hotel/settings'),
            'position' => 5,
        ]);
    }
}

/**
 * Automatically confirm online hotel reservations and sync folio payments when paid via Perfex gateways.
 *
 * @param int $paymentId
 * @return void
 */
function q4i_hotel_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_HOTEL_MODULE_NAME . '/q4i_hotel_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_hotel_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

/**
 * Inject Hospitality Operating Mode picker into Q4I SaaS Onboarding Wizard Step 1.
 *
 * @return void
 */
function q4i_hotel_render_saas_onboarding_profile()
{
    $presets = q4i_hotel_presets();
    $active  = get_option('q4i_htl_active_preset') ?: 'boutique_hotel';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#065f46;"><i class="fa fa-bed tw-mr-1 text-success"></i> Hotel &amp; Short-Let Operating Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick your property style (Short-Let Apartments, Boutique Hotel, or Full Resort with Restaurant &amp; Lounge).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#10B981' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_htl_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_hotel_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_htl_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_hotel_apply_preset($presetKey);
    }
}
