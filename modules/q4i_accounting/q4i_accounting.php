<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Accounting, Tax & Audit Suite
Module URI: https://q4iltd.com
Description: Configurable Bookkeeping, FIRS/State Tax Compliance & Statutory Audit Firm Suite with VAT/PAYE/WHT/CIT Deadline Radar, Finance-Act VAT/CIT/EDT Worksheets, Client PBC Document Upload QR Portal, Engagement Fee Invoicing, and Maker-Checker Partner Workpaper Sign-Off for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_ACCOUNTING_MODULE_NAME', 'q4i_accounting');

register_activation_hook(Q4I_ACCOUNTING_MODULE_NAME, 'q4i_accounting_activation_hook');
register_deactivation_hook(Q4I_ACCOUNTING_MODULE_NAME, 'q4i_accounting_deactivation_hook');

function q4i_accounting_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_accounting_deactivation_hook()
{
    // Preserve client TIN records, statutory filing logs, and signed audit workpapers safely
}

$CI = &get_instance();
$CI->load->helper(Q4I_ACCOUNTING_MODULE_NAME . '/q4i_accounting');

register_language_files(Q4I_ACCOUNTING_MODULE_NAME, [Q4I_ACCOUNTING_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_accounting_permissions');
hooks()->add_action('admin_init', 'q4i_accounting_init_menu_items', 15);
hooks()->add_action('after_payment_added', 'q4i_accounting_handle_invoice_payment');
hooks()->add_action('after_cron_run', 'q4i_accounting_run_background_pipelines');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_accounting_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_accounting_save_saas_onboarding_profile');

function q4i_accounting_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'            => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create'          => _l('permission_create'),
            'edit'            => _l('permission_edit'),
            'check_review'    => _l('q4i_acc_perm_check'),
            'partner_approve' => _l('q4i_acc_perm_approve'),
            'delete'          => _l('permission_delete'),
        ],
    ];
    register_staff_capabilities(Q4I_ACCOUNTING_MODULE_NAME, $capabilities, _l('q4i_accounting'));
}

function q4i_accounting_init_menu_items()
{
    if (staff_cant('view', Q4I_ACCOUNTING_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_accounting_get_settings();

    $CI->app_menu->add_sidebar_menu_item('q4i-accounting-menu', [
        'name'     => _l('q4i_accounting'),
        'icon'     => 'fa fa-calculator',
        'position' => 36,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-ledger',
        'name'     => _l('q4i_acc_ledger'),
        'icon'     => 'fa fa-book',
        'href'     => admin_url('q4i_accounting/ledger'),
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-ingestion',
        'name'     => _l('q4i_acc_ingestion'),
        'icon'     => 'fa fa-file-excel',
        'href'     => admin_url('q4i_accounting/ingestion'),
        'position' => 2,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-ocr',
        'name'     => _l('q4i_acc_ocr'),
        'icon'     => 'fa fa-camera',
        'href'     => admin_url('q4i_accounting/ocr'),
        'position' => 3,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-reconcile',
        'name'     => _l('q4i_acc_reconcile'),
        'icon'     => 'fa fa-code-compare',
        'href'     => admin_url('q4i_accounting/reconcile'),
        'position' => 4,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-filings',
        'name'     => _l('q4i_acc_filings'),
        'icon'     => 'fa fa-calendar-check',
        'href'     => admin_url('q4i_accounting/filings'),
        'position' => 5,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-clients',
        'name'     => _l('q4i_acc_clients'),
        'icon'     => 'fa fa-building',
        'href'     => admin_url('q4i_accounting/clients'),
        'position' => 6,
    ]);

    if ($settings['enable_tax_calc']) {
        $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
            'slug'     => 'q4i-acc-computations',
            'name'     => _l('q4i_acc_computations'),
            'icon'     => 'fa fa-file-invoice-dollar',
            'href'     => admin_url('q4i_accounting/computations'),
            'position' => 7,
        ]);
    }

    if ($settings['enable_audit_workpapers']) {
        $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
            'slug'     => 'q4i-acc-engagements',
            'name'     => _l('q4i_acc_engagements'),
            'icon'     => 'fa fa-folder-open',
            'href'     => admin_url('q4i_accounting/engagements'),
            'position' => 8,
        ]);
    }

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-advisory',
        'name'     => _l('q4i_acc_advisory'),
        'icon'     => 'fa fa-chart-line',
        'href'     => admin_url('q4i_accounting/advisory'),
        'position' => 8,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
        'slug'     => 'q4i-acc-governance',
        'name'     => _l('q4i_acc_governance'),
        'icon'     => 'fa fa-shield-halved',
        'href'     => admin_url('q4i_accounting/governance'),
        'position' => 9,
    ]);

    if (is_admin() || staff_can('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
            'slug'     => 'q4i-acc-ai-credits',
            'name'     => _l('q4i_acc_ai_credits'),
            'icon'     => 'fa fa-coins',
            'href'     => admin_url('q4i_accounting/ai_credits'),
            'position' => 10,
        ]);

        $CI->app_menu->add_sidebar_children_item('q4i-accounting-menu', [
            'slug'     => 'q4i-acc-settings',
            'name'     => _l('q4i_acc_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_accounting/settings'),
            'position' => 11,
        ]);
    }
}

function q4i_accounting_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_ACCOUNTING_MODULE_NAME . '/q4i_accounting_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_accounting_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
        $CI->q4i_accounting_model->ai_wallet()->fulfillTopupByInvoice((int) $payment->invoiceid);
    }
}

function q4i_accounting_render_saas_onboarding_profile()
{
    $presets = q4i_accounting_presets();
    $active  = get_option('q4i_acc_active_preset') ?: 'tax_advisory_firm';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#f0fdfa;border:1px solid #99f6e4;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#134e4a;"><i class="fa fa-calculator tw-mr-1 text-info"></i> Accounting, Tax &amp; Audit Practice Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick your practice model (Bookkeeper, Tax &amp; Compliance Firm, or Statutory Audit Firm).</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#0D9488' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_acc_preset_choice" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

function q4i_accounting_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_acc_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_accounting_apply_preset($presetKey);
    }
}

function q4i_accounting_run_background_pipelines()
{
    $CI = &get_instance();
    if (!isset($CI->db)) {
        return;
    }
    try {
        q4i_accounting_ensure_schema($CI);
        $CI->load->model(Q4I_ACCOUNTING_MODULE_NAME . '/q4i_accounting_model');
        $CI->q4i_accounting_model->excel()->processCronQueue();
        $CI->q4i_accounting_model->ocr()->ingestFromMailbox(0, 15);
        $CI->q4i_accounting_model->tax_engine()->scanExpiringVaultDocs(30);
    } catch (\Throwable $e) {
        log_message('error', 'Q4I Accounting Cron Pipeline Error: ' . $e->getMessage());
    }
}
