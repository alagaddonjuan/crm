<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Salon & Spa Suite
Module URI: https://q4iltd.com
Description: Configurable Hair Salon, Barbershop, Makeup Studio & Med-Spa Suite with Anti-No-Show Deposit Bookings, Chair/Room Conflict Guards, Stylist Commission Engine, Client Hair/Skin Formulas & Before/After Photos, Loyalty QR VIP Pass, Bridal Packages, and Warehouse Beauty Retail POS for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_BEAUTY_MODULE_NAME', 'q4i_beauty');

register_activation_hook(Q4I_BEAUTY_MODULE_NAME, 'q4i_beauty_activation_hook');
register_deactivation_hook(Q4I_BEAUTY_MODULE_NAME, 'q4i_beauty_deactivation_hook');

function q4i_beauty_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_beauty_deactivation_hook()
{
    // Preserve client beauty formulas, loyalty points, and commission history safely
}

$CI = &get_instance();
$CI->load->helper(Q4I_BEAUTY_MODULE_NAME . '/q4i_beauty');

register_language_files(Q4I_BEAUTY_MODULE_NAME, [Q4I_BEAUTY_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_beauty_permissions');
hooks()->add_action('admin_init', 'q4i_beauty_init_menu_items', 15);
hooks()->add_action('after_payment_added', 'q4i_beauty_handle_invoice_payment');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_beauty_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_beauty_save_saas_onboarding_profile');

function q4i_beauty_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_BEAUTY_MODULE_NAME, $capabilities, _l('q4i_beauty'));
}

function q4i_beauty_init_menu_items()
{
    if (staff_cant('view', Q4I_BEAUTY_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_beauty_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-beauty-menu', [
        'name'     => _l('q4i_beauty'),
        'icon'     => 'fa fa-spa',
        'position' => 33,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-beauty-menu', [
        'slug'     => 'q4i-bty-calendar',
        'name'     => _l('q4i_bty_calendar'),
        'icon'     => 'fa fa-calendar-days',
        'href'     => admin_url('q4i_beauty/calendar'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-beauty-menu', [
        'slug'     => 'q4i-bty-clients',
        'name'     => _l('q4i_bty_clients'),
        'icon'     => 'fa fa-face-smile-beam',
        'href'     => admin_url('q4i_beauty/clients'),
        'position' => 2,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-beauty-menu', [
        'slug'     => 'q4i-bty-pos',
        'name'     => _l('q4i_bty_pos_packages'),
        'icon'     => 'fa fa-cash-register',
        'href'     => admin_url('q4i_beauty/pos'),
        'position' => 3,
    ]);

    if ($settings['enable_commissions']) {
        $CI->app_menu->add_sidebar_children_item('q4i-beauty-menu', [
            'slug'     => 'q4i-bty-commissions',
            'name'     => _l('q4i_bty_commissions'),
            'icon'     => 'fa fa-hand-holding-dollar',
            'href'     => admin_url('q4i_beauty/commissions'),
            'position' => 4,
        ]);
    }

    if (is_admin() || staff_can('edit', Q4I_BEAUTY_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-beauty-menu', [
            'slug'     => 'q4i-bty-settings',
            'name'     => _l('q4i_bty_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_beauty/settings'),
            'position' => 5,
        ]);
    }
}

function q4i_beauty_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_BEAUTY_MODULE_NAME . '/q4i_beauty_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_beauty_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

function q4i_beauty_render_saas_onboarding_profile()
{
    $presets = q4i_beauty_presets();
    $active  = get_option('q4i_bty_active_preset') ?: 'multi_chair_salon';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#fdf2f8;border:1px solid #fbcfe8;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#831843;"><i class="fa fa-spa tw-mr-1 text-danger"></i> Salon, Barbershop &amp; Med-Spa Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick your beauty business model (Solo Stylist/MUA, Multi-Chair + Commissions, or Luxury Med-Spa + Retail).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#EC4899' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_bty_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_beauty_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_bty_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_beauty_apply_preset($presetKey);
    }
}
