<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Physio & Rehab Tracker
Module URI: https://q4iltd.com
Description: Configurable Physiotherapy, Chiropractor & Sports Rehabilitation System with Musculoskeletal Case EMR, Longitudinal Pain VAS & Joint ROM Charts, Prepaid Session Packages, Equipment Modality Booking Guards, Home Exercise Programs (HEP) QR Portal, and HMO Split Claims for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_PHYSIO_MODULE_NAME', 'q4i_physio');

register_activation_hook(Q4I_PHYSIO_MODULE_NAME, 'q4i_physio_activation_hook');
register_deactivation_hook(Q4I_PHYSIO_MODULE_NAME, 'q4i_physio_deactivation_hook');

function q4i_physio_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_physio_deactivation_hook()
{
    // Preserve rehab cases, session progress logs, and prepaid package balances safely
}

$CI = &get_instance();
$CI->load->helper(Q4I_PHYSIO_MODULE_NAME . '/q4i_physio');

register_language_files(Q4I_PHYSIO_MODULE_NAME, [Q4I_PHYSIO_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_physio_permissions');
hooks()->add_action('admin_init', 'q4i_physio_init_menu_items', 15);
hooks()->add_action('after_payment_added', 'q4i_physio_handle_invoice_payment');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_physio_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_physio_save_saas_onboarding_profile');

function q4i_physio_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_PHYSIO_MODULE_NAME, $capabilities, _l('q4i_physio'));
}

function q4i_physio_init_menu_items()
{
    if (staff_cant('view', Q4I_PHYSIO_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_physio_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-physio-menu', [
        'name'     => _l('q4i_physio'),
        'icon'     => 'fa fa-person-walking-with-cane',
        'position' => 32,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-physio-menu', [
        'slug'     => 'q4i-phy-schedule',
        'name'     => _l('q4i_phy_schedule'),
        'icon'     => 'fa fa-calendar-check',
        'href'     => admin_url('q4i_physio/schedule'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-physio-menu', [
        'slug'     => 'q4i-phy-patients',
        'name'     => _l('q4i_phy_patients_cases'),
        'icon'     => 'fa fa-notes-medical',
        'href'     => admin_url('q4i_physio/patients'),
        'position' => 2,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-physio-menu', [
        'slug'     => 'q4i-phy-packages',
        'name'     => _l('q4i_phy_packages_billing'),
        'icon'     => 'fa fa-layer-group',
        'href'     => admin_url('q4i_physio/packages'),
        'position' => 3,
    ]);

    if ($settings['enable_hep']) {
        $CI->app_menu->add_sidebar_children_item('q4i-physio-menu', [
            'slug'     => 'q4i-phy-exercises',
            'name'     => _l('q4i_phy_exercises'),
            'icon'     => 'fa fa-dumbbell',
            'href'     => admin_url('q4i_physio/exercises'),
            'position' => 4,
        ]);
    }

    if ($settings['enable_modalities']) {
        $CI->app_menu->add_sidebar_children_item('q4i-physio-menu', [
            'slug'     => 'q4i-phy-modalities',
            'name'     => _l('q4i_phy_modalities'),
            'icon'     => 'fa fa-wave-square',
            'href'     => admin_url('q4i_physio/modalities'),
            'position' => 5,
        ]);
    }

    if (is_admin() || staff_can('edit', Q4I_PHYSIO_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-physio-menu', [
            'slug'     => 'q4i-phy-settings',
            'name'     => _l('q4i_phy_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_physio/settings'),
            'position' => 6,
        ]);
    }
}

function q4i_physio_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_PHYSIO_MODULE_NAME . '/q4i_physio_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_physio_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

function q4i_physio_render_saas_onboarding_profile()
{
    $presets = q4i_physio_presets();
    $active  = get_option('q4i_phy_active_preset') ?: 'rehab_studio';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#ecfdf5;border:1px solid #a7f3d0;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#065f46;"><i class="fa fa-person-walking-with-cane tw-mr-1 text-success"></i> Physiotherapy &amp; Rehab Operating Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick your practice model (Solo Physio, Multi-Therapist + Session Packs &amp; HEP, or Full Sports Rehab Center).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#10B981' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_phy_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_physio_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_phy_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_physio_apply_preset($presetKey);
    }
}
