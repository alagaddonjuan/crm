<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I Dine & Kitchen
Module URI: https://q4iltd.com
Description: Configurable Restaurant, Counter POS, Floor Table Map, Kitchen Display System (KDS), Public QR Ordering, Split Billing, and Warehouse BOM Suite for Q4I CRM & SaaS.
Version: 1.0.0
Requires at least: 3.0.*
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('Q4I_RESTAURANT_MODULE_NAME', 'q4i_restaurant');

register_activation_hook(Q4I_RESTAURANT_MODULE_NAME, 'q4i_restaurant_activation_hook');
register_deactivation_hook(Q4I_RESTAURANT_MODULE_NAME, 'q4i_restaurant_deactivation_hook');

function q4i_restaurant_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function q4i_restaurant_deactivation_hook()
{
    // Keep tenant data intact on module pause/deactivation
}

$CI = &get_instance();
$CI->load->helper(Q4I_RESTAURANT_MODULE_NAME . '/q4i_restaurant');

register_language_files(Q4I_RESTAURANT_MODULE_NAME, [Q4I_RESTAURANT_MODULE_NAME]);

hooks()->add_action('admin_init', 'q4i_restaurant_permissions');
hooks()->add_action('admin_init', 'q4i_restaurant_init_menu_items', 12);
hooks()->add_action('after_payment_added', 'q4i_restaurant_handle_invoice_payment');
hooks()->add_action('after_cron_run', 'q4i_restaurant_run_daily_finance_cron');
hooks()->add_action('q4i_onboarding_wizard_step_1_extra', 'q4i_restaurant_render_saas_onboarding_profile');
hooks()->add_action('q4i_onboarding_wizard_save_step_1', 'q4i_restaurant_save_saas_onboarding_profile');

/**
 * Register Q4I Restaurant RBAC capabilities.
 *
 * @return void
 */
function q4i_restaurant_permissions()
{
    $capabilities = [
        'capabilities' => [
            'view'           => _l('permission_view') . ' (' . _l('permission_global') . ')',
            'create'         => _l('permission_create'),
            'edit'           => _l('permission_edit'),
            'delete'         => _l('permission_delete'),
            'branch_manager' => _l('q4i_rest_perm_branch_mgr'),
            'ops_approver'   => _l('q4i_rest_perm_ops'),
            'md_owner'       => _l('q4i_rest_perm_md'),
            'storekeeper'    => _l('q4i_rest_perm_storekeeper'),
            'accountant'     => _l('q4i_rest_perm_accountant'),
        ],
    ];
    register_staff_capabilities(Q4I_RESTAURANT_MODULE_NAME, $capabilities, _l('q4i_restaurant'));
}

/**
 * Register mode-aware sidebar navigation under Q4I Restaurant.
 *
 * @return void
 */
function q4i_restaurant_init_menu_items()
{
    if (staff_cant('view', Q4I_RESTAURANT_MODULE_NAME)) {
        return;
    }

    $CI = &get_instance();
    $settings = q4i_restaurant_get_settings();
    $venueMode = $settings['venue_mode'] ?? 'dine_in';

    $CI->app_menu->add_sidebar_menu_item('q4i-restaurant-menu', [
        'name'     => _l('q4i_restaurant'),
        'icon'     => 'fa fa-utensils',
        'position' => 28,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-pos',
        'name'     => _l('q4i_rest_pos'),
        'icon'     => 'fa fa-cash-register',
        'href'     => admin_url('q4i_restaurant/pos'),
        'position' => 1,
    ]);

    if ($venueMode !== 'counter') {
        $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
            'slug'     => 'q4i-rest-tables',
            'name'     => _l('q4i_rest_tables'),
            'icon'     => 'fa fa-table-cells',
            'href'     => admin_url('q4i_restaurant/tables'),
            'position' => 2,
        ]);
    }

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-kitchen',
        'name'     => _l('q4i_rest_kitchen'),
        'icon'     => 'fa fa-fire-burner',
        'href'     => admin_url('q4i_restaurant/kitchen'),
        'position' => 3,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-orders',
        'name'     => _l('q4i_rest_orders'),
        'icon'     => 'fa fa-receipt',
        'href'     => admin_url('q4i_restaurant/orders'),
        'position' => 4,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-menu',
        'name'     => _l('q4i_rest_menu'),
        'icon'     => 'fa fa-book-open',
        'href'     => admin_url('q4i_restaurant/menu'),
        'position' => 5,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-reports',
        'name'     => _l('q4i_rest_reports'),
        'icon'     => 'fa fa-chart-pie',
        'href'     => admin_url('q4i_restaurant/reports'),
        'position' => 6,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-branches',
        'name'     => _l('q4i_rest_branches'),
        'icon'     => 'fa fa-code-branch',
        'href'     => admin_url('q4i_restaurant/branches'),
        'position' => 7,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-petty-cash',
        'name'     => _l('q4i_rest_petty_cash'),
        'icon'     => 'fa fa-wallet',
        'href'     => admin_url('q4i_restaurant/petty_cash'),
        'position' => 8,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-night-audit',
        'name'     => _l('q4i_rest_night_audit'),
        'icon'     => 'fa fa-moon',
        'href'     => admin_url('q4i_restaurant/night_audit'),
        'position' => 9,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-supply-chain',
        'name'     => _l('q4i_rest_supply_chain'),
        'icon'     => 'fa fa-boxes-stacked',
        'href'     => admin_url('q4i_restaurant/supply_chain'),
        'position' => 10,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-operations-hr',
        'name'     => _l('q4i_rest_operations_hr'),
        'icon'     => 'fa fa-user-shield',
        'href'     => admin_url('q4i_restaurant/operations_hr'),
        'position' => 11,
    ]);

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-executive',
        'name'     => _l('q4i_rest_executive'),
        'icon'     => 'fa fa-robot',
        'href'     => admin_url('q4i_restaurant/executive'),
        'position' => 12,
    ]);

    if (is_admin() || staff_can('edit', Q4I_RESTAURANT_MODULE_NAME)) {
        $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
            'slug'     => 'q4i-rest-settings',
            'name'     => _l('q4i_rest_settings'),
            'icon'     => 'fa fa-sliders',
            'href'     => admin_url('q4i_restaurant/settings'),
            'position' => 13,
        ]);
    }

    $CI->app_menu->add_sidebar_children_item('q4i-restaurant-menu', [
        'slug'     => 'q4i-rest-demo-hub',
        'name'     => _l('q4i_rest_demo_hub'),
        'icon'     => 'fa fa-display',
        'href'     => admin_url('q4i_restaurant/demo_hub'),
        'position' => 14,
    ]);
}

/**
 * Automatically advance QR Pay-Before-Kitchen orders to KDS when their Perfex invoice is paid
 * via Paystack, RexPay, Flutterwave Rave, or Stripe.
 *
 * @param int $paymentId
 * @return void
 */
function q4i_restaurant_handle_invoice_payment($paymentId)
{
    $CI = &get_instance();
    $CI->load->model('payments_model');
    $CI->load->model(Q4I_RESTAURANT_MODULE_NAME . '/q4i_restaurant_model');

    $payment = $CI->payments_model->get($paymentId);
    if ($payment && !empty($payment->invoiceid)) {
        $CI->q4i_restaurant_model->handle_perfex_invoice_paid((int) $payment->invoiceid, $payment);
    }
}

/**
 * Inject Restaurant 3-Mode Preset picker into the Q4I SaaS Onboarding Wizard Step 1.
 *
 * @return void
 */
function q4i_restaurant_render_saas_onboarding_profile()
{
    $presets = q4i_restaurant_presets();
    $active  = get_option('q4i_rest_active_preset') ?: 'dine_in';

    echo '<div class="well tw-mt-3 tw-mb-3" style="background:#f8fafc;border:1px solid #cbd5e1;">';
    echo '<h5 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#0B3A75;"><i class="fa fa-utensils tw-mr-1 text-primary"></i> Restaurant Operating Mode (1-Click Profile)</h5>';
    echo '<p class="text-muted small tw-mb-2">Pick how your restaurant operates today. You can customize QR ordering, receipts, and stock mode anytime in Restaurant Setup.</p>';
    echo '<div class="row">';
    foreach ($presets as $key => $preset) {
        $checked = ($active === $key) ? 'checked' : '';
        echo '<div class="col-md-4">';
        echo '<label style="display:block;border:1px solid ' . ($checked ? '#0878F8' : '#e2e8f0') . ';border-radius:8px;padding:10px;background:#fff;cursor:pointer;min-height:110px;">';
        echo '<input type="radio" name="q4i_rest_preset_choice" class="q4i-ob-rest-preset" value="' . html_escape($key) . '" ' . $checked . '> ';
        echo '<strong>' . html_escape($preset['title']) . '</strong>';
        echo '<div class="small text-muted tw-mt-1">' . html_escape($preset['description']) . '</div>';
        echo '</label>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

/**
 * Save Restaurant preset choice posted from the Q4I SaaS Onboarding Wizard Step 1.
 *
 * @param array $post
 * @return void
 */
function q4i_restaurant_save_saas_onboarding_profile($post)
{
    $presetKey = trim((string) ($post['q4i_rest_preset'] ?? ''));
    if ($presetKey !== '') {
        q4i_restaurant_apply_preset($presetKey);
    }
}

/**
 * Daily CRM Cron:
 * 1. Sends MD's 6:00 AM Morning Brief summary email once per day.
 * 2. Runs monthly fixed asset depreciation batch once per month when assetcentral + accounting are active.
 *
 * @return void
 */
function q4i_restaurant_run_daily_finance_cron()
{
    $CI = &get_instance();
    if (!isset($CI->db)) {
        return;
    }
    try {
        q4i_restaurant_ensure_schema($CI);
        require_once __DIR__ . '/services/BranchFinanceService.php';
        $fin = new BranchFinanceService($CI);
        if ((int) date('G') >= 6) {
            $fin->dispatchMorningBrief();
        }
        $fin->runMonthlyAssetDepreciation(date('Y-m'));
    } catch (\Throwable $e) {
        log_message('error', 'Q4I Restaurant Daily Finance Cron Error: ' . $e->getMessage());
    }
}
