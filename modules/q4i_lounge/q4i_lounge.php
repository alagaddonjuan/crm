<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Lounge & VIP Tabs
Module URI: https://q4iltd.com
Description: VIP Bottle Custody Vault, Minimum-Spend Open Tabs, Bartender Shift Pour-Variance Audit, Promoter Commissions, and Nightclub Event QR Gate Passes for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_LOUNGE_MODULE_NAME', 'q4i_lounge');

register_activation_hook(Q4I_LOUNGE_MODULE_NAME, 'q4i_lounge_activation_hook');
register_deactivation_hook(Q4I_LOUNGE_MODULE_NAME, 'q4i_lounge_deactivation_hook');

function q4i_lounge_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_lounge_deactivation_hook()
{
    // Keep lounge tabs, bottle custody, and pass history safe on deactivation
}

$CI = &get_instance();
$CI->load->helper(Q4I_LOUNGE_MODULE_NAME . '/q4i_lounge');

register_language_files(Q4I_LOUNGE_MODULE_NAME, [Q4I_LOUNGE_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_lounge_permissions');
hooks()->add_action('admin_init', 'q4i_lounge_init_menu_items', 13);
hooks()->add_action('after_payment_added', 'q4i_lounge_handle_invoice_payment');
hooks()->add_action('q4i_restaurant_order_created', 'q4i_lounge_sync_restaurant_order');
hooks()->add_action('q4i_restaurant_order_closed', 'q4i_lounge_sync_restaurant_order');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_lounge_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_lounge_save_saas_onboarding_profile');

function q4i_lounge_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_LOUNGE_MODULE_NAME, $capabilities, _l('q4i_lounge'));
}

function q4i_lounge_init_menu_items()
{
    if (staff_cant('view', Q4I_LOUNGE_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_lounge_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-lounge-menu', [
        'name'     => _l('q4i_lounge'),
        'icon'     => 'fa fa-martini-glass-citrus',
        'position' => 29,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-lounge-menu', [
        'slug'     => 'q4i-lng-tabs',
        'name'     => _l('q4i_lng_tabs'),
        'icon'     => 'fa fa-champagne-glasses',
        'href'     => admin_url('q4i_lounge/tabs'),
        'position' => 1,
    ]);

    if ($settings['enable_bottle_custody']) {
        $CI->app_menu->add_sidebar_children_item('q4i-lounge-menu', [
            'slug'     => 'q4i-lng-bottles',
            'name'     => _l('q4i_lng_bottles'),
            'icon'     => 'fa fa-vault',
            'href'     => admin_url('q4i_lounge/bottles'),
            'position' => 2,
        ]);
    }

    if ($settings['enable_shift_variance']) {
        $CI->app_menu->add_sidebar_children_item('q4i-lounge-menu', [
            'slug'     => 'q4i-lng-shifts',
            'name'     => _l('q4i_lng_shifts'),
            'icon'     => 'fa fa-scale-balanced',
            'href'     => admin_url('q4i_lounge/shifts'),
            'position' => 3,
        ]);
    }

    if ($settings['enable_promoters']) {
        $CI->app_menu->add_sidebar_children_item('q4i-lounge-menu', [
            'slug'     => 'q4i-lng-promoters',
            'name'     => _l('q4i_lng_promoters'),
            'icon'     => 'fa fa-user-tie',
            'href'     => admin_url('q4i_lounge/promoters'),
            'position' => 4,
        ]);
    }

    if ($settings['enable_events']) {
        $CI->app_menu->add_sidebar_children_item('q4i-lounge-menu', [
            'slug'     => 'q4i-lng-events',
            'name'     => _l('q4i_lng_events'),
            'icon'     => 'fa fa-qrcode',
            'href'     => admin_url('q4i_lounge/events'),
            'position' => 5,
        ]);
    }

    if (is_admin() || staff_can('edit', Q4I_LOUNGE_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-lounge-menu', [
            'slug'     => 'q4i-lng-settings',
            'name'     => _l('q4i_lng_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_lounge/settings'),
            'position' => 6,
        ]);
    }
}

/**
 * Bridge Restaurant VIP/Bar orders straight into Lounge VIP Tabs.
 *
 * @param int $restOrderId
 * @return void
 */
function q4i_lounge_sync_restaurant_order($restOrderId)
{
    $CI = &get_instance();
    $CI->load->model(Q4I_LOUNGE_MODULE_NAME . '/q4i_lounge_model');
    $CI->q4i_lounge_model->sync_from_restaurant_order((int) $restOrderId);
}

/**
 * Auto-activate Event QR Gate Passes when their Perfex invoice is paid online.
 *
 * @param int $paymentId
 * @return void
 */
function q4i_lounge_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_LOUNGE_MODULE_NAME . '/q4i_lounge_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_lounge_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

/**
 * Inject Lounge Operating Profile picker into Q4I SaaS Onboarding Wizard Step 1.
 *
 * @return void
 */
function q4i_lounge_render_saas_onboarding_profile()
{
    $presets = q4i_lounge_presets();
    $active  = get_option('q4i_lng_active_preset') ?: 'vip_bottle_lounge';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#fdf4ff;border:1px solid #e9d5ff;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#581c87;"><i class="fa fa-martini-glass-citrus tw-mr-1 text-primary"></i> Lounge &amp; Nightlife Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick how your lounge operates (Bar Express, VIP Bottle Service, or Nightclub &amp; Events).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#7C3AED' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_lng_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_lounge_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_lng_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_lounge_apply_preset($presetKey);
    }
}
