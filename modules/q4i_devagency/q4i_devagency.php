<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Dev & Agency Suite
Module URI: https://q4iltd.com
Description: Configurable Web Developers, Software Houses & Digital Agency OS with Domain/SSL/Hosting Expiry Radar + Auto-Renewal Invoicing, Client UAT Milestone Sign-Off Portal, Scope-Creep Change Request Estimator, Monthly Care-Plan Retainer Hours Tracker, and AES-256 Encrypted Credential Vault for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_DEVAGENCY_MODULE_NAME', 'q4i_devagency');

register_activation_hook(Q4I_DEVAGENCY_MODULE_NAME, 'q4i_devagency_activation_hook');
register_deactivation_hook(Q4I_DEVAGENCY_MODULE_NAME, 'q4i_devagency_deactivation_hook');

function q4i_devagency_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_devagency_deactivation_hook()
{
    // Preserve projects, domain expiry radar, retainers, and encrypted credentials safely
}

$CI = &get_instance();
$CI->load->helper(Q4I_DEVAGENCY_MODULE_NAME . '/q4i_devagency');

register_language_files(Q4I_DEVAGENCY_MODULE_NAME, [Q4I_DEVAGENCY_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_devagency_permissions');
hooks()->add_action('admin_init', 'q4i_devagency_init_menu_items', 15);
hooks()->add_action('after_payment_added', 'q4i_devagency_handle_invoice_payment');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_devagency_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_devagency_save_saas_onboarding_profile');

function q4i_devagency_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_DEVAGENCY_MODULE_NAME, $capabilities, _l('q4i_devagency'));
}

function q4i_devagency_init_menu_items()
{
    if (staff_cant('view', Q4I_DEVAGENCY_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_devagency_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-devagency-menu', [
        'name'     => _l('q4i_devagency'),
        'icon'     => 'fa fa-code',
        'position' => 34,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-devagency-menu', [
        'slug'     => 'q4i-dev-projects',
        'name'     => _l('q4i_dev_projects'),
        'icon'     => 'fa fa-diagram-project',
        'href'     => admin_url('q4i_devagency/projects'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-devagency-menu', [
        'slug'     => 'q4i-dev-assets',
        'name'     => _l('q4i_dev_assets'),
        'icon'     => 'fa fa-globe',
        'href'     => admin_url('q4i_devagency/assets'),
        'position' => 2,
    ]);

    if ($settings['enable_retainers']) {
        $CI->app_menu->add_sidebar_children_item('q4i-devagency-menu', [
            'slug'     => 'q4i-dev-retainers',
            'name'     => _l('q4i_dev_retainers'),
            'icon'     => 'fa fa-rotate',
            'href'     => admin_url('q4i_devagency/retainers'),
            'position' => 3,
        ]);
    }

    if ($settings['enable_vault']) {
        $CI->app_menu->add_sidebar_children_item('q4i-devagency-menu', [
            'slug'     => 'q4i-dev-vault',
            'name'     => _l('q4i_dev_vault'),
            'icon'     => 'fa fa-key',
            'href'     => admin_url('q4i_devagency/vault'),
            'position' => 4,
        ]);
    }

    if (is_admin() || staff_can('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-devagency-menu', [
            'slug'     => 'q4i-dev-settings',
            'name'     => _l('q4i_dev_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_devagency/settings'),
            'position' => 5,
        ]);
    }
}

function q4i_devagency_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_DEVAGENCY_MODULE_NAME . '/q4i_devagency_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_devagency_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

function q4i_devagency_render_saas_onboarding_profile()
{
    $presets = q4i_devagency_presets();
    $active  = get_option('q4i_dev_active_preset') ?: 'retainer_web_agency';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#eef2ff;border:1px solid #c7d2fe;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#312e81;"><i class="fa fa-code tw-mr-1 text-primary"></i> Web Developer &amp; Digital Agency Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick your engineering workflow (Freelance Web Dev, Retainer Care-Plan Agency, or Full Software House + UAT).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#6366F1' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_dev_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_devagency_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_dev_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_devagency_apply_preset($presetKey);
    }
}
