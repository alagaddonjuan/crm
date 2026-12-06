<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <!-- Affiliate Global Program Settings -->
            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-semibold"><i class="fa fa-cog tw-mr-1"></i> <?= _l('perfex_saas_q4i_aff_settings'); ?></h4>
                        <hr />
                        <?= form_open(admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates/save_settings')); ?>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" name="q4i_saas_affiliate_enabled" id="aff_enabled" value="1" <?= get_option('q4i_saas_affiliate_enabled') != '0' ? 'checked' : ''; ?>>
                            <label for="aff_enabled"><?= _l('perfex_saas_q4i_aff_enable'); ?></label>
                        </div>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" name="q4i_saas_affiliate_recurring" id="aff_recurring" value="1" <?= get_option('q4i_saas_affiliate_recurring') == '1' ? 'checked' : ''; ?>>
                            <label for="aff_recurring"><?= _l('perfex_saas_q4i_aff_recurring_comm'); ?></label>
                        </div>
                        <div class="checkbox checkbox-primary mbot15">
                            <input type="checkbox" name="q4i_saas_affiliate_auto_apply" id="aff_auto_apply" value="1" <?= get_option('q4i_saas_affiliate_auto_apply') == '1' ? 'checked' : ''; ?>>
                            <label for="aff_auto_apply"><?= _l('perfex_saas_q4i_aff_auto_apply'); ?></label>
                        </div>
                        <div class="form-group">
                            <label><?= _l('perfex_saas_q4i_aff_comm_type'); ?></label>
                            <select name="q4i_saas_affiliate_commission_type" class="form-control">
                                <option value="percent" <?= get_option('q4i_saas_affiliate_commission_type') !== 'fixed' ? 'selected' : ''; ?>><?= _l('perfex_saas_q4i_percent'); ?> (%)</option>
                                <option value="fixed" <?= get_option('q4i_saas_affiliate_commission_type') === 'fixed' ? 'selected' : ''; ?>><?= _l('perfex_saas_q4i_fixed'); ?> (<?= html_escape($currency->name); ?>)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><?= _l('perfex_saas_q4i_aff_comm_rate'); ?></label>
                            <input type="number" step="0.01" min="0" name="q4i_saas_affiliate_commission_rate" class="form-control" value="<?= html_escape(get_option('q4i_saas_affiliate_commission_rate') ?: '20'); ?>">
                        </div>
                        <div class="form-group">
                            <label><?= _l('perfex_saas_q4i_aff_min_payout'); ?> (<?= html_escape($currency->name); ?>)</label>
                            <input type="number" step="0.01" min="0" name="q4i_saas_affiliate_min_payout" class="form-control" value="<?= html_escape(get_option('q4i_saas_affiliate_min_payout') ?: '5000'); ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><?= _l('submit'); ?></button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Payout Requests Queue -->
            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-semibold"><i class="fa fa-money-bill tw-mr-1"></i> <?= _l('perfex_saas_q4i_aff_payout_requests'); ?></h4>
                        <div class="table-responsive">
                            <table class="table dt-table">
                                <thead>
                                    <tr>
                                        <th><?= _l('perfex_saas_customer'); ?></th>
                                        <th><?= _l('perfex_saas_price'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_aff_method'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_aff_bank_details'); ?></th>
                                        <th><?= _l('perfex_saas_company_status'); ?></th>
                                        <th><?= _l('perfex_saas_options'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payouts as $p) : ?>
                                        <tr>
                                            <td><?= html_escape($p->company ?: ('Client #' . $p->clientid)); ?></td>
                                            <td><strong><?= app_format_money($p->amount, $currency); ?></strong></td>
                                            <td><?= $p->payout_method === 'invoice_credit' ? _l('perfex_saas_q4i_aff_invoice_credit') : _l('perfex_saas_q4i_aff_bank_transfer'); ?></td>
                                            <td><small><?= html_escape($p->bank_details); ?></small></td>
                                            <td>
                                                <span class="label <?= $p->status === 'approved' ? 'label-success' : ($p->status === 'declined' ? 'label-danger' : 'label-warning'); ?>">
                                                    <?= ucfirst($p->status); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($p->status === 'pending') : ?>
                                                    <?= form_open(admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates/payout_action/' . $p->id . '/approve'), ['style' => 'display:inline;']); ?>
                                                    <button type="submit" class="btn btn-success btn-xs" onclick="return confirm('Approve payout?')"><?= _l('perfex_saas_q4i_approve'); ?></button>
                                                    <?= form_close(); ?>
                                                    <?= form_open(admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates/payout_action/' . $p->id . '/decline'), ['style' => 'display:inline;']); ?>
                                                    <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Decline and refund balance?')"><?= _l('perfex_saas_q4i_decline'); ?></button>
                                                    <?= form_close(); ?>
                                                <?php else : ?>
                                                    <small class="text-muted"><?= $p->processed_at ? _dt($p->processed_at) : '-'; ?></small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Affiliate Partners Table -->
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-semibold"><i class="fa fa-handshake tw-mr-1"></i> <?= _l('perfex_saas_q4i_affiliates'); ?></h4>
                        <div class="table-responsive">
                            <table class="table dt-table">
                                <thead>
                                    <tr>
                                        <th><?= _l('perfex_saas_customer'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_aff_code'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_aff_comm_rate'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_aff_balance'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_aff_total_earned'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_aff_withdrawn'); ?></th>
                                        <th><?= _l('perfex_saas_company_status'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($affiliates as $aff) : ?>
                                        <tr>
                                            <td><?= html_escape($aff->company ?: ('Client #' . $aff->clientid)); ?></td>
                                            <td><code><?= html_escape($aff->referral_code); ?></code></td>
                                            <td><?= $aff->commission_type === 'percent' ? $aff->commission_rate . '%' : app_format_money($aff->commission_rate, $currency); ?></td>
                                            <td><strong class="text-success"><?= app_format_money($aff->balance, $currency); ?></strong></td>
                                            <td><?= app_format_money($aff->total_earned, $currency); ?></td>
                                            <td><?= app_format_money($aff->total_withdrawn, $currency); ?></td>
                                            <td>
                                                <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates/toggle_affiliate/' . $aff->id); ?>">
                                                    <span class="label <?= (int) $aff->status === 1 ? 'label-success' : 'label-danger'; ?>">
                                                        <?= (int) $aff->status === 1 ? _l('perfex_saas_active') : _l('perfex_saas_inactive'); ?>
                                                    </span>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
