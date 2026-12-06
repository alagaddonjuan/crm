<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_beauty/partials/mode_banner', ['active_nav' => 'pos']); ?>

            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-cash-register text-success"></i> Salon / Spa Checkout Ticket</h4>
                        <?= form_open(admin_url('q4i_beauty/record_checkout')); ?>
                            <input type="hidden" name="appointment_id" value="<?= (int) $prefill_appt_id; ?>">
                            <div class="form-group">
                                <label>Client *</label>
                                <select name="client_id" class="selectpicker" data-width="100%" data-live-search="true" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->full_name); ?> (<?= (int) $cl->loyalty_points; ?> pts)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Primary Service</label>
                                        <select name="service_id" class="form-control">
                                            <option value="0">-- Retail Only --</option>
                                            <?php foreach ($services as $sv) : ?>
                                                <option value="<?= (int) $sv->id; ?>"><?= html_escape($sv->name); ?> (<?= q4i_beauty_money($sv->price); ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Stylist (for Commission)</label>
                                        <select name="stylist_id" class="form-control">
                                            <option value="0">-- House / None --</option>
                                            <?php foreach ($stylists as $st) : ?>
                                                <option value="<?= (int) $st->id; ?>"><?= html_escape($st->full_name); ?> (<?= (float) $st->commission_pct; ?>%)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <?php if ($settings['enable_packages'] && !empty($client_packages)) : ?>
                            <div class="form-group">
                                <label>Redeem Client Prepaid Package Visit (Optional)</label>
                                <select name="client_package_id" class="form-control">
                                    <option value="0">-- Standard Paid Checkout --</option>
                                    <?php foreach ($client_packages as $cp) : ?>
                                        <?php if ($cp->status === 'active' && (int) $cp->visits_remaining > 0) : ?>
                                            <option value="<?= (int) $cp->id; ?>"><?= html_escape($cp->client_name); ?> — <?= html_escape($cp->package_name); ?> (<?= (int) $cp->visits_remaining; ?> left)</option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>

                            <?php if ($settings['enable_retail'] && $warehouse_ready && !empty($retail_products)) : ?>
                            <div class="form-group">
                                <label>Beauty Retail Product Add-On (Warehouse Linked)</label>
                                <div class="row">
                                    <div class="col-md-8">
                                        <select name="retail_item_id[]" class="form-control">
                                            <option value="0">-- None --</option>
                                            <?php foreach ($retail_products as $rp) : ?>
                                                <option value="<?= (int) $rp->id; ?>"><?= html_escape($rp->description); ?> (<?= q4i_beauty_money($rp->rate); ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4"><input type="number" name="retail_qty[]" value="1" min="0" class="form-control" placeholder="Qty"></div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Stylist Tip (100% to Stylist)</label><input type="number" step="0.01" name="tip_amount" value="0" class="form-control"></div></div>
                                <?php if ($settings['enable_loyalty']) : ?>
                                    <div class="col-md-6"><div class="form-group"><label>Redeem Loyalty Pts (1pt = ₦10)</label><input type="number" name="redeem_points" value="0" min="0" class="form-control"></div></div>
                                <?php endif; ?>
                            </div>
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" id="mark_paid_bty" name="mark_paid" value="1" checked>
                                <label for="mark_paid_bty">Mark Cash / POS Paid Immediately (Uncheck to generate Paystack/RexPay Invoice)</label>
                            </div>
                            <button type="submit" class="btn btn-success btn-block tw-mt-3">Complete Salon Checkout</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Recent POS Checkout Tickets</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Ticket</th>
                                        <th>Client</th>
                                        <th>Service / Retail</th>
                                        <th>Net Payable</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($tickets)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No checkout tickets yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($tickets as $tk) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($tk->ticket_code); ?></strong><br><small class="text-muted"><?= html_escape($tk->stylist_name ?: 'House'); ?></small></td>
                                            <td><?= html_escape($tk->client_name); ?></td>
                                            <td>
                                                <?= html_escape($tk->service_name ?: 'Retail / Custom'); ?>
                                                <?php if ((float) $tk->retail_amount > 0) : ?><br><small class="text-info">+ Retail <?= q4i_beauty_money($tk->retail_amount); ?></small><?php endif; ?>
                                                <?php if ((int) $tk->points_earned > 0) : ?><br><small class="text-success">+<?= (int) $tk->points_earned; ?> pts</small><?php endif; ?>
                                            </td>
                                            <td><strong><?= q4i_beauty_money($tk->net_payable); ?></strong></td>
                                            <td><span class="label label-<?= $tk->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($tk->payment_status)); ?></span></td>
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
