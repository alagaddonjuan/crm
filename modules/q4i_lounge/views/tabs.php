<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'tabs'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Open VIP Booths &amp; Bar Tabs</h4>
                            <div class="btn-group btn-group-xs">
                                <a href="<?= admin_url('q4i_lounge/tabs'); ?>" class="btn <?= $filter_status === '' ? 'btn-primary' : 'btn-default'; ?>">All</a>
                                <a href="<?= admin_url('q4i_lounge/tabs?status=open'); ?>" class="btn <?= $filter_status === 'open' ? 'btn-primary' : 'btn-default'; ?>">Open</a>
                                <a href="<?= admin_url('q4i_lounge/tabs?status=closed'); ?>" class="btn <?= $filter_status === 'closed' ? 'btn-primary' : 'btn-default'; ?>">Closed</a>
                            </div>
                        </div>

                        <?php if (empty($tabs)) : ?>
                            <p class="text-muted text-center tw-py-8">No VIP or Bar tabs logged yet. Open one on the right or punch a VIP Tab order in Restaurant POS.</p>
                        <?php else : ?>
                            <?php foreach ($tabs as $tab) : ?>
                                <div style="border:1px solid #e2e8f0;border-left:4px solid <?= $tab->status === 'open' ? '#7C3AED' : '#94a3b8'; ?>;border-radius:8px;padding:12px;margin-bottom:12px;background:#fff;">
                                    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-start tw-gap-2">
                                        <div>
                                            <strong style="font-size:15px;"><?= html_escape($tab->guest_name); ?></strong>
                                            <span class="label label-default tw-ml-1"><?= html_escape($tab->tab_code); ?></span>
                                            <?php if ($tab->booth_label) : ?><span class="label label-info"><?= html_escape($tab->booth_label); ?></span><?php endif; ?>
                                            <span class="label <?= $tab->status === 'open' ? 'label-success' : 'label-default'; ?>"><?= strtoupper($tab->status); ?></span>
                                            <div class="small text-muted tw-mt-1">
                                                Opened <?= date('d M H:i', strtotime($tab->opened_at)); ?>
                                                <?php if ($tab->card_hold_ref) : ?> · Hold Ref: <strong><?= html_escape($tab->card_hold_ref); ?></strong><?php endif; ?>
                                                <?php if ($tab->promoter_name) : ?> · Host: <strong><?= html_escape($tab->promoter_name); ?></strong> (<?= (float) $tab->commission_percent; ?>% = <?= q4i_lounge_money($tab->commission_amount); ?>)<?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div style="font-size:16px;font-weight:800;color:#581c87;"><?= q4i_lounge_money($tab->current_spend); ?></div>
                                            <small class="text-muted">Deposit/Paid: <?= q4i_lounge_money($tab->deposit_paid); ?></small>
                                        </div>
                                    </div>

                                    <?php if ((float) $tab->min_spend > 0) : ?>
                                        <div class="tw-mt-2">
                                            <div class="tw-flex tw-justify-between small">
                                                <span>VIP Minimum Spend: <strong><?= q4i_lounge_money($tab->min_spend); ?></strong></span>
                                                <span class="<?= $tab->min_spend_shortfall > 0 ? 'text-danger' : 'text-success'; ?>">
                                                    <?= $tab->min_spend_shortfall > 0 ? ('Shortfall: ' . q4i_lounge_money($tab->min_spend_shortfall)) : 'Minimum Spend Cleared!'; ?>
                                                </span>
                                            </div>
                                            <div class="progress tw-mb-1 tw-mt-1" style="height:8px;">
                                                <div class="progress-bar <?= $tab->min_spend_shortfall > 0 ? 'progress-bar-warning' : 'progress-bar-success'; ?>" style="width:<?= (int) $tab->min_spend_pct; ?>%;"></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($tab->status === 'open') : ?>
                                        <div class="tw-flex tw-flex-wrap tw-gap-2 tw-mt-2">
                                            <?= form_open(admin_url('q4i_lounge/add_tab_spend/' . (int) $tab->id), ['class' => 'form-inline']); ?>
                                                <input type="number" step="100" min="0" name="spend_amount" class="form-control input-xs" placeholder="+ Tab Spend" style="width:110px;">
                                                <input type="number" step="100" min="0" name="deposit_amount" class="form-control input-xs" placeholder="+ Deposit" style="width:100px;">
                                                <button type="submit" class="btn btn-primary btn-xs">Update Spend</button>
                                            <?= form_close(); ?>

                                            <?php if ($rest_available && (int) $tab->rest_order_id > 0) : ?>
                                                <a href="<?= admin_url('q4i_restaurant/pos?order_id=' . (int) $tab->rest_order_id); ?>" class="btn btn-info btn-xs">Open in POS</a>
                                            <?php endif; ?>
                                            <a href="<?= admin_url('q4i_lounge/close_tab/' . (int) $tab->id); ?>" class="btn btn-default btn-xs">Close Tab</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Open New VIP Booth / Bar Tab</h4>
                        <?= form_open(admin_url('q4i_lounge/open_tab')); ?>
                        <div class="form-group">
                            <label>Guest / VIP Name *</label>
                            <input type="text" name="guest_name" class="form-control" placeholder="e.g. Chief Ade's Table" required>
                        </div>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Guest WhatsApp</label>
                                    <input type="text" name="guest_phone" class="form-control" placeholder="080...">
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Booth / Bar Seat</label>
                                    <input type="text" name="booth_label" class="form-control" placeholder="VIP Booth 1">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Minimum Spend</label>
                                    <input type="number" step="500" min="0" name="min_spend" class="form-control" value="100000">
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Initial Deposit</label>
                                    <input type="number" step="500" min="0" name="deposit_paid" class="form-control" value="0">
                                </div>
                            </div>
                        </div>
                        <?php if ($settings['enable_promoters']) : ?>
                        <div class="form-group">
                            <label>Attributed Promoter / Host</label>
                            <select name="promoter_id" class="form-control">
                                <option value="0">-- Walk-In / Direct --</option>
                                <?php foreach ($promoters as $pr) : ?>
                                    <option value="<?= (int) $pr->id; ?>"><?= html_escape($pr->name); ?> (<?= html_escape($pr->promo_code); ?> · <?= (float) $pr->commission_percent; ?>%)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Card Hold / ID Ref (Optional)</label>
                            <input type="text" name="card_hold_ref" class="form-control" placeholder="Card last 4 / ID held at bar">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Open VIP Tab</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
