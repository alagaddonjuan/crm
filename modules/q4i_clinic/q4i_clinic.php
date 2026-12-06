<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Clinic & EMR Lite
Module URI: https://q4iltd.com
Description: Configurable Clinics, Medical Practices & Hospitals EMR with OPD Queue, Triage Vitals, SOAP Notes, E-Prescriptions (Warehouse Pharmacy Linked), Lab Result Uploads, Inpatient Wards, and HMO Split Billing for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_CLINIC_MODULE_NAME', 'q4i_clinic');

register_activation_hook(Q4I_CLINIC_MODULE_NAME, 'q4i_clinic_activation_hook');
register_deactivation_hook(Q4I_CLINIC_MODULE_NAME, 'q4i_clinic_deactivation_hook');

function q4i_clinic_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_clinic_deactivation_hook()
{
    // Preserve EMR records, prescriptions, and HMO claims safely
}

$CI = &get_instance();
$CI->load->helper(Q4I_CLINIC_MODULE_NAME . '/q4i_clinic');

register_language_files(Q4I_CLINIC_MODULE_NAME, [Q4I_CLINIC_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_clinic_permissions');
hooks()->add_action('admin_init', 'q4i_clinic_init_menu_items', 15);
hooks()->add_action('after_payment_added', 'q4i_clinic_handle_invoice_payment');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_clinic_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_clinic_save_saas_onboarding_profile');

function q4i_clinic_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'   => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create' => _l('permission_create'),
            'edit'   => _l('permission_edit'),
            'delete' => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_CLINIC_MODULE_NAME, $capabilities, _l('q4i_clinic'));
}

function q4i_clinic_init_menu_items()
{
    if (staff_cant('view', Q4I_CLINIC_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_clinic_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-clinic-menu', [
        'name'     => _l('q4i_clinic'),
        'icon'     => 'fa fa-stethoscope',
        'position' => 31,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-clinic-menu', [
        'slug'     => 'q4i-cln-queue',
        'name'     => _l('q4i_cln_queue'),
        'icon'     => 'fa fa-clipboard-list',
        'href'     => admin_url('q4i_clinic/queue'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-clinic-menu', [
        'slug'     => 'q4i-cln-patients',
        'name'     => _l('q4i_cln_patients'),
        'icon'     => 'fa fa-user-injured',
        'href'     => admin_url('q4i_clinic/patients'),
        'position' => 2,
    ]);

    if ($settings['enable_pharmacy'] || $settings['enable_lab']) {
        $CI->app_menu->add_sidebar_children_item('q4i-clinic-menu', [
            'slug'     => 'q4i-cln-pharm-lab',
            'name'     => _l('q4i_cln_pharmacy_lab'),
            'icon'     => 'fa fa-flask-vial',
            'href'     => admin_url('q4i_clinic/pharmacy_lab'),
            'position' => 3,
        ]);
    }

    $CI->app_menu->add_sidebar_children_item('q4i-clinic-menu', [
        'slug'     => 'q4i-cln-billing',
        'name'     => _l('q4i_cln_billing_hmo'),
        'icon'     => 'fa fa-file-medical',
        'href'     => admin_url('q4i_clinic/billing'),
        'position' => 4,
    ]);

    if ($settings['enable_wards']) {
        $CI->app_menu->add_sidebar_children_item('q4i-clinic-menu', [
            'slug'     => 'q4i-cln-wards',
            'name'     => _l('q4i_cln_wards'),
            'icon'     => 'fa fa-procedures',
            'href'     => admin_url('q4i_clinic/wards'),
            'position' => 5,
        ]);
    }

    if (is_admin() || staff_can('edit', Q4I_CLINIC_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-clinic-menu', [
            'slug'     => 'q4i-cln-settings',
            'name'     => _l('q4i_cln_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_clinic/settings'),
            'position' => 6,
        ]);
    }
}

function q4i_clinic_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_CLINIC_MODULE_NAME . '/q4i_clinic_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_clinic_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

function q4i_clinic_render_saas_onboarding_profile()
{
    $presets = q4i_clinic_presets();
    $active  = get_option('q4i_cln_active_preset') ?: 'polyclinic_pharmacy';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#eff6ff;border:1px solid #bfdbfe;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#1e3a8a;"><i class="fa fa-stethoscope tw-mr-1 text-primary"></i> Clinic &amp; Hospital Operating Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick your practice model (Solo Doctor, Polyclinic + Lab/Pharmacy, or Full Hospital + HMO &amp; Wards).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#0878F8' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_cln_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_clinic_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_cln_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_clinic_apply_preset($presetKey);
    }
}
