<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="panel_s">
    <div class="panel-body">
        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-4">
            <div>
                <h3 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= _l('perfex_saas_q4i_aff_portal_title'); ?></h3>
                <p class="text-muted tw-mb-0"><?= _l('perfex_saas_q4i_aff_portal_subtitle', $affiliate->commission_type === 'percent' ? $affiliate->commission_rate . '%' : app_format_money($affiliate->commission_rate, $currency)); ?></p>
            </div>
            <a href="<?= site_url('clients?companies'); ?>" class="btn btn-default btn-sm"><?= _l('perfex_saas_client_menu_companies'); ?></a>
        </div>

        <!-- Referral Link Bar -->
        <div class="well tw-bg-neutral-50 tw-border tw-rounded-lg">
            <label class="bold"><?= _l('perfex_saas_q4i_aff_your_link'); ?></label>
            <div class="input-group">
                <input type="text" class="form-control" id="q4i-ref-link" readonly value="<?= html_escape($referral_link); ?>">
                <span class="input-group-btn">
                    <button type="button" class="btn btn-primary" onclick="navigator.clipboard.writeText(document.getElementById('q4i-ref-link').value); alert('Referral link copied!');">
                        <i class="fa fa-copy"></i> <?= _l('perfex_saas_copy_to_clipboard'); ?>
                    </button>
                </span>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row tw-mb-4">
            <div class="col-md-4">
                <div class="panel_s tw-border tw-mb-2">
                    <div class="panel-body text-center">
                        <span class="text-muted"><?= _l('perfex_saas_q4i_aff_balance'); ?></span>
                        <h3 class="text-success tw-font-bold tw-my-1"><?= app_format_money($affiliate->balance, $currency); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel_s tw-border tw-mb-2">
                    <div class="panel-body text-center">
                        <span class="text-muted"><?= _l('perfex_saas_q4i_aff_total_earned'); ?></span>
                        <h3 class="text-primary tw-font-bold tw-my-1"><?= app_format_money($affiliate->total_earned, $currency); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel_s tw-border tw-mb-2">
                    <div class="panel-body text-center">
                        <span class="text-muted"><?= _l('perfex_saas_q4i_aff_total_referrals'); ?></span>
                        <h3 class="tw-font-bold tw-my-1"><?= count($referrals); ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Apply Credit & Request Bank Payout -->
            <div class="col-md-6">
                <div class="panel_s tw-border">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-semibold"><?= _l('perfex_saas_q4i_aff_use_balance'); ?></h4>

                        <?php if ($invoice && empty($invoice->on_trial) && !in_array((int) $invoice->status, [2, 5], true) && (float) $affiliate->balance > 0) : ?>
                            <div class="alert alert-info">
                                <?= _l('perfex_saas_q4i_aff_open_invoice_hint', format_invoice_number($invoice->id)); ?>
                                <?= form_open(site_url('clients/saas_growth/apply_credit'), ['style' => 'margin-top:8px;']); ?>
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fa fa-check"></i> <?= _l('perfex_saas_q4i_aff_apply_credit_btn'); ?>
                                </button>
                                <?= form_close(); ?>
                            </div>
                        <?php endif; ?>

                        <?= form_open(site_url('clients/saas_growth/request_payout')); ?>
                        <div class="form-group">
                            <label><?= _l('perfex_saas_q4i_aff_withdraw_amount'); ?> (Min: <?= app_format_money($min_payout, $currency); ?>)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="<?= $min_payout; ?>" max="<?= (float) $affiliate->balance; ?>" name="amount" class="form-control" value="<?= (float) $affiliate->balance >= $min_payout ? (float) $affiliate->balance : ''; ?>" required>
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-primary" <?= (float) $affiliate->balance < $min_payout ? 'disabled' : ''; ?>>
                                        <?= _l('perfex_saas_q4i_aff_request_payout'); ?>
                                    </button>
                                </span>
                            </div>
                        </div>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Nigerian Bank Account Settings -->
            <div class="col-md-6">
                <div class="panel_s tw-border">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-semibold"><?= _l('perfex_saas_q4i_aff_bank_details'); ?></h4>
                        <?= form_open(site_url('clients/saas_growth/save_bank')); ?>
                        <div class="form-group">
                            <label><?= _l('perfex_saas_q4i_aff_bank_name'); ?></label>
                            <input type="text" name="bank_name" class="form-control" value="<?= html_escape($affiliate->bank_name ?? ''); ?>" placeholder="e.g. GTBank / Access Bank / Zenith" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><?= _l('perfex_saas_q4i_aff_account_number'); ?></label>
                                    <input type="text" name="account_number" class="form-control" value="<?= html_escape($affiliate->account_number ?? ''); ?>" maxlength="20" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><?= _l('perfex_saas_q4i_aff_account_name'); ?></label>
                                    <input type="text" name="account_name" class="form-control" value="<?= html_escape($affiliate->account_name ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-default"><?= _l('submit'); ?></button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Referrals & Payout History -->
        <div class="row tw-mt-4">
            <div class="col-md-6">
                <h4 class="tw-font-semibold"><?= _l('perfex_saas_q4i_aff_referred_users'); ?></h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th><?= _l('perfex_saas_company'); ?></th>
                                <th><?= _l('perfex_saas_company_status'); ?></th>
                                <th><?= _l('perfex_saas_date_created'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($referrals)) : ?>
                                <tr><td colspan="3" class="text-center text-muted"><?= _l('perfex_saas_empty_data'); ?></td></tr>
                            <?php else : foreach ($referrals as $r) : ?>
                                <tr>
                                    <td><?= html_escape($r->company ?: ('Account #' . $r->referred_clientid)); ?></td>
                                    <td><span class="label <?= $r->status === 'converted' ? 'label-success' : 'label-default'; ?>"><?= ucfirst($r->status); ?></span></td>
                                    <td><?= _dt($r->created_at); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <h4 class="tw-font-semibold"><?= _l('perfex_saas_q4i_aff_payout_history'); ?></h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th><?= _l('perfex_saas_price'); ?></th>
                                <th><?= _l('perfex_saas_q4i_aff_method'); ?></th>
                                <th><?= _l('perfex_saas_company_status'); ?></th>
                                <th><?= _l('perfex_saas_date_created'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payouts)) : ?>
                                <tr><td colspan="4" class="text-center text-muted"><?= _l('perfex_saas_empty_data'); ?></td></tr>
                            <?php else : foreach ($payouts as $p) : ?>
                                <tr>
                                    <td><?= app_format_money($p->amount, $currency); ?></td>
                                    <td><?= $p->payout_method === 'invoice_credit' ? _l('perfex_saas_q4i_aff_invoice_credit') : _l('perfex_saas_q4i_aff_bank_transfer'); ?></td>
                                    <td><span class="label <?= $p->status === 'approved' ? 'label-success' : ($p->status === 'declined' ? 'label-danger' : 'label-warning'); ?>"><?= ucfirst($p->status); ?></span></td>
                                    <td><?= _dt($p->requested_at); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
