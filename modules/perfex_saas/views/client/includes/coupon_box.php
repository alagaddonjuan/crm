<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$CI = &get_instance();
if (perfex_saas_is_tenant() || !is_client_logged_in()) {
    return;
}

$clientId   = (int) get_client_user_id();
$CI->load->model(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_growth_model');
$growth     = $CI->perfex_saas_growth_model;
$currency   = get_base_currency();
$meta       = (object) perfex_saas_get_or_save_client_metadata($clientId);
$savedCode  = $CI->session->userdata('q4i_saas_coupon_code') ?: ($meta->active_coupon_code ?? '');
$affiliate  = get_option('q4i_saas_affiliate_enabled') != '0' ? $growth->get_or_create_affiliate($clientId) : null;
$redemption = (!empty($invoice->id) && empty($invoice->on_trial)) ? $growth->get_invoice_redemption((int) $invoice->id) : null;
$redirectTo = $redirect_url ?? current_full_url();
?>

<div class="panel_s tw-mb-4 tw-mt-4">
    <div class="panel-body">
        <div class="row tw-flex tw-flex-wrap tw-items-center">
            <div class="col-md-7 tw-mb-2">
                <?php if ($redemption) : ?>
                    <div class="alert alert-success tw-mb-0">
                        <i class="fa fa-ticket tw-mr-1"></i>
                        <?= _l('perfex_saas_q4i_coupon_active_on_invoice', [$redemption->code, app_format_money($redemption->discount_amount, $currency)]); ?>
                    </div>
                <?php elseif (!empty($savedCode)) : ?>
                    <div class="alert alert-info tw-mb-0 tw-flex tw-justify-between tw-items-center">
                        <span>
                            <i class="fa fa-ticket tw-mr-1"></i>
                            <?= _l('perfex_saas_q4i_coupon_queued', html_escape($savedCode)); ?>
                        </span>
                        <a href="<?= site_url('clients/saas_growth/remove_coupon?redirect_url=' . rawurlencode($redirectTo)); ?>" class="btn btn-xs btn-default">
                            <?= _l('perfex_saas_remove'); ?>
                        </a>
                    </div>
                <?php else : ?>
                    <?= form_open(site_url('clients/saas_growth/apply_coupon'), ['class' => 'tw-mb-0']); ?>
                    <input type="hidden" name="redirect_url" value="<?= html_escape($redirectTo); ?>" />
                    <label class="control-label tw-mb-1"><?= _l('perfex_saas_q4i_have_coupon'); ?></label>
                    <div class="input-group">
                        <input type="text" name="coupon_code" class="form-control text-uppercase" placeholder="<?= _l('perfex_saas_q4i_enter_coupon_code'); ?>" required>
                        <span class="input-group-btn">
                            <button type="submit" class="btn btn-primary"><?= _l('perfex_saas_q4i_apply_coupon'); ?></button>
                        </span>
                    </div>
                    <?= form_close(); ?>
                <?php endif; ?>
            </div>

            <?php if ($affiliate) : ?>
            <div class="col-md-5 tw-mb-2 text-right">
                <div class="tw-bg-neutral-100 tw-p-3 tw-rounded tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
                    <div class="text-left">
                        <small class="text-muted tw-block"><?= _l('perfex_saas_q4i_aff_balance'); ?></small>
                        <strong class="text-success"><?= app_format_money($affiliate->balance, $currency); ?></strong>
                    </div>
                    <div class="tw-flex tw-gap-2">
                        <?php if (!empty($invoice->id) && empty($invoice->on_trial) && !in_array((int) $invoice->status, [2, 5], true) && (float) $affiliate->balance > 0) : ?>
                            <?= form_open(site_url('clients/saas_growth/apply_credit'), ['style' => 'display:inline;']); ?>
                            <input type="hidden" name="redirect_url" value="<?= html_escape($redirectTo); ?>" />
                            <button type="submit" class="btn btn-success btn-xs"><?= _l('perfex_saas_q4i_aff_apply_credit_btn'); ?></button>
                            <?= form_close(); ?>
                        <?php endif; ?>
                        <a href="<?= site_url('clients/saas_growth/affiliate'); ?>" class="btn btn-default btn-xs">
                            <i class="fa fa-handshake"></i> <?= _l('perfex_saas_q4i_aff_portal_menu'); ?>
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
