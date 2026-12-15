<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'settings'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- 1-Click Operating Presets -->
            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-1 tw-font-bold">1-Click Operating Profile Presets</h4>
                        <p class="text-muted tw-mb-3">Pick the operating style that fits this restaurant today. Or mix &amp; match individual rules below.</p>
                        <div class="row">
                            <?php foreach ($presets as $key => $preset) :
                                $isCurrent = ($settings['active_preset'] === $key);
                            ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:2px solid <?= $isCurrent ? html_escape($preset['color']) : '#e2e8f0'; ?>;border-radius:10px;padding:16px;background:<?= $isCurrent ? '#f0f7ff' : '#fff'; ?>;">
                                        <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;">
                                            <?= html_escape($preset['badge']); ?>
                                        </span>
                                        <h5 class="tw-font-bold tw-mt-2 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                                        <p class="small text-muted" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                                        <?= form_open(admin_url('q4i_restaurant/apply_preset')); ?>
                                            <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                            <button type="submit" class="btn btn-sm <?= $isCurrent ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                                <?= $isCurrent ? 'Currently Active' : _l('q4i_rest_apply_preset'); ?>
                                            </button>
                                        <?= form_close(); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Granular Mix & Match Configuration -->
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Custom Operating Mode Rules (Mix &amp; Match)</h4>
                        <?= form_open(admin_url('q4i_restaurant/settings')); ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><?= _l('q4i_rest_venue_mode'); ?></label>
                                    <select name="q4i_rest_venue_mode" class="form-control">
                                        <option value="counter" <?= $settings['venue_mode'] === 'counter' ? 'selected' : ''; ?>><?= _l('q4i_rest_venue_counter'); ?></option>
                                        <option value="dine_in" <?= $settings['venue_mode'] === 'dine_in' ? 'selected' : ''; ?>><?= _l('q4i_rest_venue_dine_in'); ?></option>
                                        <option value="lounge_ready" <?= $settings['venue_mode'] === 'lounge_ready' ? 'selected' : ''; ?>><?= _l('q4i_rest_venue_lounge_ready'); ?></option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label><?= _l('q4i_rest_qr_mode'); ?></label>
                                    <select name="q4i_rest_qr_mode" class="form-control">
                                        <option value="view_only" <?= $settings['qr_mode'] === 'view_only' ? 'selected' : ''; ?>><?= _l('q4i_rest_qr_view_only'); ?></option>
                                        <option value="self_order_pay_later" <?= $settings['qr_mode'] === 'self_order_pay_later' ? 'selected' : ''; ?>><?= _l('q4i_rest_qr_self_order_pay_later'); ?></option>
                                        <option value="pay_before_kitchen" <?= $settings['qr_mode'] === 'pay_before_kitchen' ? 'selected' : ''; ?>><?= _l('q4i_rest_qr_pay_before_kitchen'); ?></option>
                                    </select>
                                    <small class="text-muted">Public Menu Link: <a href="<?= site_url('dine'); ?>" target="_blank"><code><?= site_url('dine'); ?></code></a></small>
                                </div>

                                <div class="form-group">
                                    <label><?= _l('q4i_rest_billing_mode'); ?></label>
                                    <select name="q4i_rest_billing_mode" class="form-control">
                                        <option value="pos_standalone" <?= $settings['billing_mode'] === 'pos_standalone' ? 'selected' : ''; ?>><?= _l('q4i_rest_billing_standalone'); ?></option>
                                        <option value="invoice_sync" <?= $settings['billing_mode'] === 'invoice_sync' ? 'selected' : ''; ?>><?= _l('q4i_rest_billing_invoice_sync'); ?></option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label><?= _l('q4i_rest_stock_mode'); ?></label>
                                    <select name="q4i_rest_stock_mode" class="form-control">
                                        <option value="dish_portion" <?= $settings['stock_mode'] === 'dish_portion' ? 'selected' : ''; ?>><?= _l('q4i_rest_stock_dish_portion'); ?></option>
                                        <option value="warehouse_bom" <?= $settings['stock_mode'] === 'warehouse_bom' ? 'selected' : ''; ?>><?= _l('q4i_rest_stock_warehouse_bom'); ?></option>
                                    </select>
                                    <?php if (!$warehouse_ready) : ?>
                                        <small class="text-warning"><i class="fa fa-exclamation-triangle"></i> Q4I Inventory &amp; Warehouse is not currently enabled on this workspace; portion tracking works independently.</small>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Service Charge (%)</label>
                                            <input type="number" step="0.1" min="0" name="q4i_rest_service_charge_pct" class="form-control" value="<?= html_escape($settings['service_charge_pct']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>VAT (%)</label>
                                            <input type="number" step="0.1" min="0" name="q4i_rest_vat_pct" class="form-control" value="<?= html_escape($settings['vat_pct']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>KDS Refresh (sec)</label>
                                            <input type="number" min="5" name="q4i_rest_kds_refresh_seconds" class="form-control" value="<?= (int) $settings['kds_refresh_seconds']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Default Walk-in CRM Customer (for Invoice Sync)</label>
                                    <select name="q4i_rest_walkin_client_id" class="form-control selectpicker" data-live-search="true">
                                        <option value="0">Auto-create "Walk-in Restaurant Guest"</option>
                                        <?php foreach ($clients as $c) : ?>
                                            <option value="<?= (int) $c->userid; ?>" <?= (int) $settings['walkin_client_id'] === (int) $c->userid ? 'selected' : ''; ?>>
                                                <?= html_escape($c->company); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_rest_qr_require_approval" name="q4i_rest_qr_require_approval" value="1" <?= $settings['qr_require_approval'] ? 'checked' : ''; ?>>
                                    <label for="q4i_rest_qr_require_approval">Require Waiter/Cashier approval on KDS before QR Pay-Later orders start cooking</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_rest_enable_takeaway" name="q4i_rest_enable_takeaway" value="1" <?= $settings['enable_takeaway'] ? 'checked' : ''; ?>>
                                    <label for="q4i_rest_enable_takeaway">Allow Takeaway &amp; Delivery orders</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_rest_enable_split_bill" name="q4i_rest_enable_split_bill" value="1" <?= $settings['enable_split_bill'] ? 'checked' : ''; ?>>
                                    <label for="q4i_rest_enable_split_bill">Enable Split-Bill &amp; Multi-Tender Settlement</label>
                                </div>

                                <div class="form-group tw-mt-3">
                                    <label>Receipt Footer Message</label>
                                    <input type="text" name="q4i_rest_receipt_footer" class="form-control" value="<?= html_escape($settings['receipt_footer']); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Manager Void PIN (4–8 digits, required to cancel POS orders)</label>
                                    <input type="password" name="q4i_rest_void_pin" class="form-control" autocomplete="new-password"
                                           placeholder="<?= get_option('q4i_rest_void_pin') !== '' ? '•••• (PIN Configured — leave blank to keep)' : 'Enter new Manager Void PIN (e.g. 4829)'; ?>">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Restaurant Rules</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
