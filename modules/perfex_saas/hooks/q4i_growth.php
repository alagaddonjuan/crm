<?php

defined('BASEPATH') or exit('No direct script access allowed');

if ($is_tenant) {
    // Guided 4-Step Tenant Onboarding Wizard for newly provisioned workspaces
    $onboardingAllowed = function_exists('perfex_saas_tenant_get_super_option')
        ? perfex_saas_tenant_get_super_option('q4i_saas_onboarding_enabled')
        : '1';
    if (is_admin() && get_option('q4i_tenant_onboarding_completed') != '1' && $onboardingAllowed !== '0') {
        hooks()->add_action('before_start_render_dashboard_content', 'perfex_saas_q4i_render_tenant_onboarding', 5);
    }

    function perfex_saas_q4i_render_tenant_onboarding()
    {
        $CI = &get_instance();
        $CI->load->view(PERFEX_SAAS_MODULE_NAME . '/tenant_admin/onboarding_wizard', []);
    }

    return;
}

// =========================================================================
// MASTER CRM / SUPERADMIN / CLIENT PORTAL GROWTH HOOKS
// =========================================================================

// Capture ?ref=CODE and ?coupon=CODE parameters immediately on request bootstrap
perfex_saas_growth_capture_tracking_params();

// Load growth model & ensure tables exist on demand
$CI->load->model(PERFEX_SAAS_MODULE_NAME . '/' . PERFEX_SAAS_MODULE_NAME . '_growth_model');

// Add SuperAdmin Growth Sidebar Items (Analytics, Coupons, Affiliates)
hooks()->add_action('admin_init', 'perfex_saas_q4i_growth_admin_menu', 15);
function perfex_saas_q4i_growth_admin_menu()
{
    if (
        !staff_can('view', 'perfex_saas_dashboard') &&
        !staff_can('view', 'perfex_saas_packages') &&
        !staff_can('view', 'perfex_saas_settings')
    ) {
        return;
    }

    $CI = &get_instance();

    $CI->app_menu->add_sidebar_children_item(PERFEX_SAAS_MODULE_WHITELABEL_NAME, [
        'slug'     => PERFEX_SAAS_MODULE_WHITELABEL_NAME . '_analytics',
        'name'     => _l('perfex_saas_q4i_analytics'),
        'icon'     => 'fa fa-chart-line',
        'href'     => admin_url(PERFEX_SAAS_ROUTE_NAME . '/analytics'),
        'position' => 2,
    ]);

    if (staff_can('view', 'perfex_saas_packages')) {
        $CI->app_menu->add_sidebar_children_item(PERFEX_SAAS_MODULE_WHITELABEL_NAME, [
            'slug'     => PERFEX_SAAS_MODULE_WHITELABEL_NAME . '_coupons',
            'name'     => _l('perfex_saas_q4i_coupons'),
            'icon'     => 'fa fa-ticket',
            'href'     => admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons'),
            'position' => 7,
        ]);
    }

    if (staff_can('view', 'perfex_saas_settings') || staff_can('view', 'perfex_saas_packages')) {
        $CI->app_menu->add_sidebar_children_item(PERFEX_SAAS_MODULE_WHITELABEL_NAME, [
            'slug'     => PERFEX_SAAS_MODULE_WHITELABEL_NAME . '_affiliates',
            'name'     => _l('perfex_saas_q4i_affiliates'),
            'icon'     => 'fa fa-handshake',
            'href'     => admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates'),
            'position' => 12,
        ]);
    }
}

// Attribute Affiliate Referral on new client signup
hooks()->add_action('after_client_created', 'perfex_saas_q4i_attribute_referral_on_signup');
function perfex_saas_q4i_attribute_referral_on_signup($payload)
{
    $clientId = is_array($payload) ? (int) ($payload['id'] ?? 0) : (int) $payload;
    if ($clientId <= 0) {
        return;
    }

    $refCode = trim((string) $CI->input->post('q4i_referral_code', true));
    if ($refCode === '') {
        $refCode = perfex_saas_growth_get_captured_referral_code();
    }
    if ($refCode !== '') {
        $CI->load->model(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_growth_model');
        $CI->perfex_saas_growth_model->attribute_referral($clientId, $refCode);
    }

    $couponPost = strtoupper(trim((string) $CI->input->post('q4i_coupon_code', true)));
    if ($couponPost !== '' && preg_match('/^[A-Za-z0-9_-]{2,64}$/', $couponPost)) {
        if (isset($CI->session)) {
            $CI->session->set_userdata('q4i_saas_coupon_code', $couponPost);
        }
        perfex_saas_get_or_save_client_metadata($clientId, ['active_coupon_code' => $couponPost]);
    }
}

// Apply active coupon (or reset single-use coupon on recurring renewal) before invoice insert
hooks()->add_filter('before_invoice_added', 'perfex_saas_q4i_before_invoice_added', 10, 1);
function perfex_saas_q4i_before_invoice_added($hookData)
{
    $data  = $hookData['data'] ?? [];
    $items = $hookData['items'] ?? [];

    if (!perfex_saas_growth_is_saas_invoice($data)) {
        return $hookData;
    }

    $CI = &get_instance();
    $CI->load->model(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_growth_model');
    $growth = $CI->perfex_saas_growth_model;

    // 1. Recurring child invoice: strip discount if parent used a one-time coupon
    if (!empty($data['is_recurring_from'])) {
        $parentRedemption = $growth->get_invoice_redemption((int) $data['is_recurring_from']);
        if ($parentRedemption && $parentRedemption->duration === 'once') {
            $subtotal = (float) ($data['subtotal'] ?? 0);
            $taxTotal = 0.0;
            foreach ($items as $item) {
                $itemTotal = (float) ($item['qty'] ?? 1) * (float) ($item['rate'] ?? 0);
                if (!empty($item['taxname']) && is_array($item['taxname'])) {
                    foreach ($item['taxname'] as $taxStr) {
                        $parts = explode('|', (string) $taxStr);
                        $rate  = (float) end($parts);
                        $taxTotal += ($itemTotal * $rate) / 100;
                    }
                }
            }
            $data['discount_percent'] = 0;
            $data['discount_total']   = 0;
            $data['discount_type']    = '';
            $data['total']            = round($subtotal + $taxTotal + (float) ($data['adjustment'] ?? 0), 2);
        }
        return ['data' => $data, 'items' => $items];
    }

    // 2. New SaaS subscription invoice: check pending coupon code
    $clientId = (int) ($data['clientid'] ?? 0);
    if ($clientId <= 0 || !empty($data['discount_total'])) {
        return $hookData;
    }

    $code = '';
    if (isset($CI->session) && $CI->session->userdata('q4i_saas_coupon_code')) {
        $code = (string) $CI->session->userdata('q4i_saas_coupon_code');
    }
    if ($code === '') {
        $meta = (object) perfex_saas_get_or_save_client_metadata($clientId);
        $code = (string) ($meta->active_coupon_code ?? '');
    }

    if ($code === '') {
        return $hookData;
    }

    $pkgCol    = perfex_saas_column('packageid');
    $packageId = !empty($data[$pkgCol]) ? (int) $data[$pkgCol] : null;
    $check     = $growth->validate_coupon($code, $packageId, $clientId);

    if (!$check['valid']) {
        return $hookData;
    }

    $coupon   = $check['coupon'];
    $subtotal = (float) ($data['subtotal'] ?? 0);
    $discount = $growth->calculate_coupon_discount($coupon, $subtotal);

    if ($discount <= 0 || $subtotal <= 0) {
        return $hookData;
    }

    $rawTax = 0.0;
    foreach ($items as $item) {
        $itemTotal = (float) ($item['qty'] ?? 1) * (float) ($item['rate'] ?? 0);
        if (!empty($item['taxname']) && is_array($item['taxname'])) {
            foreach ($item['taxname'] as $taxStr) {
                $parts = explode('|', (string) $taxStr);
                $rate  = (float) end($parts);
                $rawTax += ($itemTotal * $rate) / 100;
            }
        }
    }

    $taxMultiplier = max(0.0, ($subtotal - $discount) / $subtotal);
    $scaledTax     = round($rawTax * $taxMultiplier, 2);
    $newTotal      = max(0.0, round(($subtotal - $discount) + $scaledTax + (float) ($data['adjustment'] ?? 0), 2));

    $data['discount_type']    = 'before_tax';
    $data['discount_percent'] = $coupon->discount_type === 'percent' ? (float) $coupon->discount_value : 0;
    $data['discount_total']   = $discount;
    $data['total']            = $newTotal;
    if ($newTotal <= 0) {
        $data['status'] = Invoices_model::STATUS_PAID;
    }

    $GLOBALS['q4i_saas_pending_coupon_redemption'] = [
        'coupon_id' => (int) $coupon->id,
        'clientid'  => $clientId,
        'discount'  => $discount,
        'recurring' => $coupon->duration === 'recurring' ? 1 : 0,
    ];

    return ['data' => $data, 'items' => $items];
}

// Record coupon redemption & optional affiliate wallet auto-credit after invoice is created
hooks()->add_action('after_invoice_added', 'perfex_saas_q4i_after_invoice_added');
function perfex_saas_q4i_after_invoice_added($invoiceId)
{
    $invoiceId = (int) $invoiceId;
    if ($invoiceId <= 0) {
        return;
    }

    $CI = &get_instance();
    $CI->load->model([PERFEX_SAAS_MODULE_NAME . '/perfex_saas_growth_model', 'invoices_model']);
    $growth = $CI->perfex_saas_growth_model;

    if (!empty($GLOBALS['q4i_saas_pending_coupon_redemption'])) {
        $pending = $GLOBALS['q4i_saas_pending_coupon_redemption'];
        unset($GLOBALS['q4i_saas_pending_coupon_redemption']);

        $growth->record_coupon_redemption(
            $pending['coupon_id'],
            $pending['clientid'],
            $invoiceId,
            $pending['discount'],
            $pending['recurring']
        );

        if (isset($CI->session)) {
            $CI->session->unset_userdata('q4i_saas_coupon_code');
        }
        perfex_saas_get_or_save_client_metadata($pending['clientid'], ['active_coupon_code' => '']);
    }

    if (get_option('q4i_saas_affiliate_auto_apply') == '1') {
        $inv = $CI->invoices_model->get($invoiceId);
        if ($inv && perfex_saas_growth_is_saas_invoice($inv) && (int) $inv->status !== Invoices_model::STATUS_PAID) {
            $growth->apply_credit_to_invoice((int) $inv->clientid, $invoiceId);
        }
    }
}

// Log recurring coupon usage when Cron generates a renewed subscription invoice
hooks()->add_action('after_recurring_invoice_created', 'perfex_saas_q4i_after_recurring_invoice_created');
function perfex_saas_q4i_after_recurring_invoice_created($payload)
{
    $originalId = (int) ($payload['original_invoice']['id'] ?? 0);
    $newId      = (int) ($payload['new_invoice_id'] ?? 0);

    if ($originalId <= 0 || $newId <= 0) {
        return;
    }

    $CI = &get_instance();
    $CI->load->model([PERFEX_SAAS_MODULE_NAME . '/perfex_saas_growth_model', 'invoices_model']);
    $growth = $CI->perfex_saas_growth_model;

    $parentRedemption = $growth->get_invoice_redemption($originalId);
    if ($parentRedemption && $parentRedemption->duration === 'recurring') {
        $newInv = $CI->invoices_model->get($newId);
        if ($newInv && (float) $newInv->discount_total > 0) {
            $growth->record_coupon_redemption(
                (int) $parentRedemption->coupon_id,
                (int) $newInv->clientid,
                $newId,
                (float) $newInv->discount_total,
                1
            );
        }
    }
}

// Credit affiliate commission whenever a SaaS invoice payment completes
hooks()->add_action('after_payment_added', 'perfex_saas_q4i_after_payment_added');
function perfex_saas_q4i_after_payment_added($paymentId)
{
    $paymentId = (int) $paymentId;
    if ($paymentId <= 0) {
        return;
    }

    $CI      = &get_instance();
    $payment = $CI->db->where('id', $paymentId)->get(db_prefix() . 'invoicepaymentrecords')->row();
    if (!$payment || empty($payment->invoiceid)) {
        return;
    }

    $CI->load->model(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_growth_model');
    $CI->perfex_saas_growth_model->process_invoice_commission((int) $payment->invoiceid, $paymentId);

    // Fulfill any prepaid Q4I AI Token Pack invoice on Master automatically
    $aiServiceFile = FCPATH . 'modules/q4i_accounting/services/AiWalletService.php';
    if (file_exists($aiServiceFile)) {
        require_once $aiServiceFile;
        $aiWallet = new AiWalletService($CI);
        $aiWallet->fulfillTopupByInvoice((int) $payment->invoiceid);
    }
}

// Add Referrals & Wallet menu item in Client Portal
if ($is_client && perfex_saas_client_can_use_saas() && get_option('q4i_saas_affiliate_enabled') != '0') {
    hooks()->add_action('clients_init', 'perfex_saas_q4i_client_growth_menu');
    function perfex_saas_q4i_client_growth_menu()
    {
        if (is_client_logged_in() && perfex_saas_contact_can_manage_subscription()) {
            add_theme_menu_item('q4i_referrals', [
                'name'     => _l('perfex_saas_q4i_aff_portal_menu'),
                'href'     => site_url('clients/saas_growth/affiliate'),
                'position' => 0,
            ]);
        }
    }
}
