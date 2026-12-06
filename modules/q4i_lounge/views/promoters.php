<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'promoters'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">VIP Hosts &amp; Promoters Performance</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Host / Promo Code</th>
                                        <th>Rate / Door Fee</th>
                                        <th>VIP Tab Sales</th>
                                        <th>Unpaid Tab Comm</th>
                                        <th>Door Check-Ins Payout</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($promoters as $pr) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($pr->name); ?></strong><br>
                                                <code><?= html_escape($pr->promo_code); ?></code>
                                                <small class="text-muted tw-ml-1"><?= html_escape($pr->phone); ?></small><br>
                                                <small class="text-muted">Link: <code><?= html_escape(site_url('lounge?ref=' . $pr->promo_code)); ?></code></small>
                                            </td>
                                            <td>
                                                <?= (float) $pr->commission_percent; ?>% on VIP Tabs<br>
                                                <small><?= q4i_lounge_money($pr->per_checkin_fee); ?> / door check-in</small>
                                            </td>
                                            <td>
                                                <strong><?= q4i_lounge_money($pr->total_tab_sales); ?></strong><br>
                                                <small><?= (int) $pr->total_tabs; ?> VIP tabs</small>
                                            </td>
                                            <td><strong class="text-danger"><?= q4i_lounge_money($pr->unpaid_comm); ?></strong></td>
                                            <td>
                                                <strong><?= q4i_lounge_money($pr->door_payout); ?></strong><br>
                                                <small><?= (int) $pr->door_checkins; ?> checked in</small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Attributed VIP Tab Commissions Ledger</h4>
                        <table class="table table-condensed">
                            <thead><tr><th>Tab</th><th>Promoter</th><th>Tab Spend</th><th>Commission</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($tabs as $t) : if ((int) $t->promoter_id <= 0) continue; ?>
                                    <tr>
                                        <td><?= html_escape($t->tab_code); ?> — <?= html_escape($t->guest_name); ?></td>
                                        <td><?= html_escape($t->promoter_name); ?></td>
                                        <td><?= q4i_lounge_money($t->current_spend); ?></td>
                                        <td><strong><?= q4i_lounge_money($t->commission_amount); ?></strong></td>
                                        <td>
                                            <?php if ($t->commission_paid) : ?>
                                                <span class="label label-success">PAID</span>
                                            <?php else : ?>
                                                <a href="<?= admin_url('q4i_lounge/mark_commission_paid/' . (int) $t->id); ?>" class="btn btn-success btn-xs">Mark Paid</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Add Promoter / VIP Host</h4>
                        <?= form_open(admin_url('q4i_lounge/save_promoter')); ?>
                        <div class="form-group">
                            <label>Host / Promoter Name *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Promo Code *</label>
                                    <input type="text" name="promo_code" class="form-control" placeholder="SEYIVIP" required>
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Phone</label>
                                    <input type="text" name="phone" class="form-control" placeholder="080...">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Booth Sales %</label>
                                    <input type="number" step="0.5" min="0" name="commission_percent" class="form-control" value="<?= (float) $settings['default_promoter_pct']; ?>">
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Per Guest Door Fee</label>
                                    <input type="number" step="100" min="0" name="per_checkin_fee" class="form-control" value="1000">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Save Promoter</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
