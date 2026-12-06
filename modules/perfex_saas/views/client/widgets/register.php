<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Inject SaaS subdomain, custom domain, primary industry, coupon, and referral fields
 * into the master CRM registration form (/authentication/register).
 */
if ($CI->router->fetch_class() !== 'authentication' || $CI->router->fetch_method() !== 'register' || is_client_logged_in()) return;

$package = [];

// Check if we have selected plan in session
$package_slug = $CI->session->{perfex_saas_route_id_prefix('plan')} ?? '';
if (!empty($package_slug)) {
    $CI->db->where('slug', $package_slug);
    $package = $CI->perfex_saas_model->packages()[0] ?? [];
} else {
    // Use the default package
    $CI->db->where('is_default', 1);
    $package = $CI->perfex_saas_model->packages()[0] ?? [];
}

$can_use_subdomain = false;
$can_use_customdomain = false;
if (!empty($package)) {
    $package = (object)$package;
    $can_use_subdomain = (int)($package->metadata->enable_subdomain ?? 0) && (int)perfex_saas_get_options('perfex_saas_enable_subdomain_input_on_signup_form');
    $can_use_customdomain = (int)($package->metadata->enable_custom_domain ?? 0) && (int)perfex_saas_get_options('perfex_saas_enable_customdomain_input_on_signup_form');
}

$capturedRef      = function_exists('perfex_saas_growth_get_captured_referral_code') ? perfex_saas_growth_get_captured_referral_code() : '';
$capturedCoupon   = isset($CI->session) ? (string) $CI->session->userdata('q4i_saas_coupon_code') : '';
$capturedVertical = isset($CI->session) ? (string) $CI->session->userdata('q4i_preferred_vertical') : '';
if ($capturedVertical === '' && isset($CI->input)) {
    $capturedVertical = trim((string) $CI->input->get('industry', true));
}
$industryOptions = function_exists('perfex_saas_q4i_landing_industries') ? perfex_saas_q4i_landing_industries() : [];
?>

<?php if ($can_use_subdomain || $can_use_customdomain || !empty($industryOptions) || !empty($package)) : ?>

<!-- Container holding SaaS registration fields -->
<div class="form-group mtop15 register-saas-info-group" style="display: none;">
    <!-- slug -->
    <?= $can_use_subdomain ? render_input('slug', _l('perfex_saas_register_form_subdomain_id') . perfex_saas_form_label_hint('perfex_saas_create_company_slug_hint', perfex_saas_get_saas_default_host()), '', 'text', ['maxlength' => PERFEX_SAAS_MAX_SLUG_LENGTH], [], "text-left tw-mb-4 ", '') : ''; ?>

    <!-- custom domain -->
    <?= $can_use_customdomain ? render_input('custom_domain', _l('perfex_saas_register_form_custom_domain') . perfex_saas_form_label_hint('perfex_saas_custom_domain_hint'), '', 'text', [], [], "text-left tw-mb-4", '') : ''; ?>

    <?php if (!empty($package->slug)) : ?>
    <!-- package slug -->
    <input type="hidden" value="<?= e($package->slug); ?>" name="<?= perfex_saas_route_id_prefix('plan'); ?>" />
    <?php endif; ?>

    <?php if (!empty($industryOptions)) : ?>
    <div class="form-group text-left tw-mt-2 tw-mb-3">
        <label for="q4i_preferred_vertical" class="control-label">Primary Industry / Business Suite (Optional)</label>
        <select name="q4i_preferred_vertical" id="q4i_preferred_vertical" class="form-control">
            <option value="">General Business / Multi-Purpose CRM</option>
            <?php foreach ($industryOptions as $indOpt) : ?>
                <option value="<?= e($indOpt['slug']); ?>" <?= $capturedVertical === $indOpt['slug'] ? 'selected' : ''; ?>>
                    <?= e($indOpt['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>

    <div class="row tw-mt-2">
        <div class="col-md-6 tw-mb-2">
            <?= render_input('q4i_coupon_code', _l('perfex_saas_q4i_coupon_optional'), $capturedCoupon, 'text', ['placeholder' => 'e.g. LAUNCH50'], [], 'text-left'); ?>
        </div>
        <div class="col-md-6 tw-mb-2">
            <?= render_input('q4i_referral_code', _l('perfex_saas_q4i_ref_optional'), $capturedRef, 'text', ['placeholder' => 'e.g. Q4IXXXX'], [], 'text-left'); ?>
        </div>
    </div>
</div>

<!-- Widget javascript -->
<script>
function bindDomainInputToRegisterationForm() {
    $(".register-country-group, .register-zip-group").addClass('col-md-6 tw-pl-0');
    $(".register-city-group, .register-state-group").addClass('col-md-6 tw-pl-0 tw-pr-0');
    $(".register-saas-info-group").insertAfter($(".register-company-group"));
    $(".register-saas-info-group").show();
    if ($("input[name=slug]").length && typeof bindAndListenToSlugInput === 'function') {
        bindAndListenToSlugInput(".register-saas-info-group", "input[name=company]");
    }
}

setTimeout(bindDomainInputToRegisterationForm, 200);

window.addEventListener("DOMContentLoaded", () => {
    if (!$("form .register-saas-info-group").length) bindDomainInputToRegisterationForm();
});
</script>

<?php endif; ?>
