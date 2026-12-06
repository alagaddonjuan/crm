<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Church & Ministry Suite
Module URI: https://q4iltd.com
Description: Configurable Church, Parish & Multi-Campus Ministry Management System with First-Timer Follow-Up Pipeline, Sunday/Midweek Service Attendance & Offering Ledger, Child Safe PIN/QR Check-In Security Tags, Cell Fellowships & Ministry Teams, Building Fund Pledges, and Paystack/RexPay Online Tithe & Giving Portal for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_CHURCH_MODULE_NAME', 'q4i_church');

register_activation_hook(Q4I_CHURCH_MODULE_NAME, 'q4i_church_activation_hook');
register_deactivation_hook(Q4I_CHURCH_MODULE_NAME, 'q4i_church_deactivation_hook');

function q4i_church_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_church_deactivation_hook()
{
    // Preserve member records, child safety logs, pledges, and tithe receipts safely
}

$CI = &get_instance();
$CI->load->helper(Q4I_CHURCH_MODULE_NAME . '/q4i_church');

register_language_files(Q4I_CHURCH_MODULE_NAME, [Q4I_CHURCH_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_church_permissions');
hooks()->add_action('admin_init', 'q4i_church_init_menu_items', 15);
hooks()->add_action('after_payment_added', 'q4i_church_handle_invoice_payment');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_church_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_church_save_saas_onboarding_profile');

function q4i_church_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_CHURCH_MODULE_NAME, $capabilities, _l('q4i_church'));
}

function q4i_church_init_menu_items()
{
    if (staff_cant('view', Q4I_CHURCH_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_church_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-church-menu', [
        'name'     => _l('q4i_church'),
        'icon'     => 'fa fa-church',
        'position' => 37,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-church-menu', [
        'slug'     => 'q4i-chr-members',
        'name'     => _l('q4i_chr_members'),
        'icon'     => 'fa fa-users',
        'href'     => admin_url('q4i_church/members'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-church-menu', [
        'slug'     => 'q4i-chr-services',
        'name'     => _l('q4i_chr_services'),
        'icon'     => 'fa fa-clipboard-user',
        'href'     => admin_url('q4i_church/services'),
        'position' => 2,
    ]);

    if ($settings['enable_groups']) {
        $CI->app_menu->add_sidebar_children_item('q4i-church-menu', [
            'slug'     => 'q4i-chr-groups',
            'name'     => _l('q4i_chr_groups'),
            'icon'     => 'fa fa-people-group',
            'href'     => admin_url('q4i_church/groups'),
            'position' => 3,
        ]);
    }

    $CI->app_menu->add_sidebar_children_item('q4i-church-menu', [
        'slug'     => 'q4i-chr-giving',
        'name'     => _l('q4i_chr_giving'),
        'icon'     => 'fa fa-hand-holding-heart',
        'href'     => admin_url('q4i_church/giving'),
        'position' => 4,
    ]);

    if (is_admin() || staff_can('edit', Q4I_CHURCH_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-church-menu', [
            'slug'     => 'q4i-chr-settings',
            'name'     => _l('q4i_chr_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_church/settings'),
            'position' => 5,
        ]);
    }
}

function q4i_church_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_CHURCH_MODULE_NAME . '/q4i_church_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_church_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

function q4i_church_render_saas_onboarding_profile()
{
    $presets = q4i_church_presets();
    $active  = get_option('q4i_chr_active_preset') ?: 'growing_ministry';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#f5f3ff;border:1px solid #ddd6fe;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#4c1d95;"><i class="fa fa-church tw-mr-1 text-primary"></i> Church &amp; Ministry Operating Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Optional — pick your ministry structure if running a church (Parish, Growing Ministry + Kid Check-In, or Multi-Campus HQ).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#7C3AED' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_chr_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_church_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_chr_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_church_apply_preset($presetKey);
    }
}
