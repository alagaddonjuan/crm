<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Creator & Media Studio
Module URI: https://q4iltd.com
Description: Configurable Content Creator, Influencer, Podcast & Media Production Studio OS with Live Media Kit & Rate Card + Brand Inquiry Pipeline, 50/50 Sponsorship Invoicing, Talent Agency Payout Splits, Client Cut-Review & Timestamped Revision Portal, and Interval-Guarded Studio/Gear Bookings for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_CREATOR_MODULE_NAME', 'q4i_creator');

register_activation_hook(Q4I_CREATOR_MODULE_NAME, 'q4i_creator_activation_hook');
register_deactivation_hook(Q4I_CREATOR_MODULE_NAME, 'q4i_creator_deactivation_hook');

function q4i_creator_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_creator_deactivation_hook()
{
    // Preserve media kits, brand sponsorship deals, cut revisions, and studio bookings safely
}

$CI = &get_instance();
$CI->load->helper(Q4I_CREATOR_MODULE_NAME . '/q4i_creator');

register_language_files(Q4I_CREATOR_MODULE_NAME, [Q4I_CREATOR_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_creator_permissions');
hooks()->add_action('admin_init', 'q4i_creator_init_menu_items', 15);
hooks()->add_action('after_payment_added', 'q4i_creator_handle_invoice_payment');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_creator_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_creator_save_saas_onboarding_profile');

function q4i_creator_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_CREATOR_MODULE_NAME, $capabilities, _l('q4i_creator'));
}

function q4i_creator_init_menu_items()
{
    if (staff_cant('view', Q4I_CREATOR_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_creator_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-creator-menu', [
        'name'     => _l('q4i_creator'),
        'icon'     => 'fa fa-video',
        'position' => 35,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-creator-menu', [
        'slug'     => 'q4i-crt-deals',
        'name'     => _l('q4i_crt_deals'),
        'icon'     => 'fa fa-bullhorn',
        'href'     => admin_url('q4i_creator/deals'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-creator-menu', [
        'slug'     => 'q4i-crt-creators',
        'name'     => _l('q4i_crt_creators'),
        'icon'     => 'fa fa-star',
        'href'     => admin_url('q4i_creator/creators'),
        'position' => 2,
    ]);

    if ($settings['enable_gear_booking']) {
        $CI->app_menu->add_sidebar_children_item('q4i-creator-menu', [
            'slug'     => 'q4i-crt-studio',
            'name'     => _l('q4i_crt_studio'),
            'icon'     => 'fa fa-microphone-lines',
            'href'     => admin_url('q4i_creator/studio'),
            'position' => 3,
        ]);
    }

    if ($settings['enable_talent_split']) {
        $CI->app_menu->add_sidebar_children_item('q4i-creator-menu', [
            'slug'     => 'q4i-crt-payouts',
            'name'     => _l('q4i_crt_payouts'),
            'icon'     => 'fa fa-wallet',
            'href'     => admin_url('q4i_creator/payouts'),
            'position' => 4,
        ]);
    }

    if (is_admin() || staff_can('edit', Q4I_CREATOR_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-creator-menu', [
            'slug'     => 'q4i-crt-settings',
            'name'     => _l('q4i_crt_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_creator/settings'),
            'position' => 5,
        ]);
    }
}

function q4i_creator_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_CREATOR_MODULE_NAME . '/q4i_creator_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_creator_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

function q4i_creator_render_saas_onboarding_profile()
{
    $presets = q4i_creator_presets();
    $active  = get_option('q4i_crt_active_preset') ?: 'production_studio';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#fffbeb;border:1px solid #fde68a;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#92400e;"><i class="fa fa-video tw-mr-1 text-warning"></i> Content Creator &amp; Media Studio Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick your creator workflow (Solo Influencer/UGC, Production &amp; Podcast Studio, or Talent Management Agency).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#F59E0B' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_crt_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_creator_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_crt_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_creator_apply_preset($presetKey);
    }
}
