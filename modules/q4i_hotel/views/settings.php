<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'settings'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-1 tw-font-bold">1-Click Hospitality Operating Presets</h4>
                        <p class="text-muted tw-mb-3">Pick Short-Let, Boutique Hotel, or Full Hotel + Restaurant &amp; VIP Lounge.</p>
                        <div class="row">
                            <?php foreach ($presets as $key => $preset) :
                                $isCurrent = ($settings['active_preset'] === $key);
                            ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:2px solid <?= $isCurrent ? html_escape($preset['color']) : '#e2e8f0'; ?>;border-radius:10px;padding:16px;background:<?= $isCurrent ? '#f0fdf4' : '#fff'; ?>;">
                                        <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;"><?= html_escape($preset['badge']); ?></span>
                                        <h5 class="tw-font-bold tw-mt-2 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                                        <p class="small text-muted" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                                        <?= form_open(admin_url('q4i_hotel/apply_preset')); ?>
                                            <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                            <button type="submit" class="btn btn-sm <?= $isCurrent ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                                <?= $isCurrent ? 'Currently Active' : _l('q4i_htl_apply_preset'); ?>
                                            </button>
                                        <?= form_close(); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Hospitality Rules &amp; Bridge Settings</h4>
                        <?= form_open(admin_url('q4i_hotel/settings')); ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Property Mode</label>
                                    <select name="q4i_htl_property_mode" class="form-control">
                                        <option value="shortlet" <?= $settings['property_mode'] === 'shortlet' ? 'selected' : ''; ?>>Short-Let Apartments / Serviced Flats</option>
                                        <option value="hotel" <?= $settings['property_mode'] === 'hotel' ? 'selected' : ''; ?>>Boutique Hotel / Guest House</option>
                                        <option value="resort_lounge" <?= $settings['property_mode'] === 'resort_lounge' ? 'selected' : ''; ?>>Full Resort (Hotel + Restaurant + VIP Lounge)</option>
                                    </select>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_htl_enable_folio_bridge" name="q4i_htl_enable_folio_bridge" value="1" <?= $settings['enable_folio_bridge'] ? 'checked' : ''; ?>>
                                    <label for="q4i_htl_enable_folio_bridge">Enable Room Folio Bridge (Pull Restaurant &amp; VIP Lounge tabs onto Guest Room Folios)</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_htl_enable_housekeeping" name="q4i_htl_enable_housekeeping" value="1" <?= $settings['enable_housekeeping'] ? 'checked' : ''; ?>>
                                    <label for="q4i_htl_enable_housekeeping">Enable Housekeeping Turnover Board &amp; Auto Dirty Status on Checkout</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_htl_enable_public_booking" name="q4i_htl_enable_public_booking" value="1" <?= $settings['enable_public_booking'] ? 'checked' : ''; ?>>
                                    <label for="q4i_htl_enable_public_booking">Enable Public Direct Booking Page (<code><?= html_escape(site_url('stay')); ?></code>)</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_htl_require_caution_deposit" name="q4i_htl_require_caution_deposit" value="1" <?= $settings['require_caution_deposit'] ? 'checked' : ''; ?>>
                                    <label for="q4i_htl_require_caution_deposit">Require Refundable Caution / Security Deposit</label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-xs-4"><div class="form-group"><label>Weekend Surge %</label><input type="number" step="1" name="q4i_htl_weekend_multiplier_pct" class="form-control" value="<?= (float) $settings['weekend_multiplier_pct']; ?>"></div></div>
                                    <div class="col-xs-4"><div class="form-group"><label>VAT %</label><input type="number" step="0.1" name="q4i_htl_vat_pct" class="form-control" value="<?= (float) $settings['vat_pct']; ?>"></div></div>
                                    <div class="col-xs-4"><div class="form-group"><label>Default Cleaning Fee</label><input type="number" step="500" name="q4i_htl_default_cleaning_fee" class="form-control" value="<?= (float) $settings['default_cleaning_fee']; ?>"></div></div>
                                </div>
                                <div class="row">
                                    <div class="col-xs-4"><div class="form-group"><label>Default Caution Dep.</label><input type="number" step="1000" name="q4i_htl_default_caution_deposit" class="form-control" value="<?= (float) $settings['default_caution_deposit']; ?>"></div></div>
                                    <div class="col-xs-4"><div class="form-group"><label>Check-In Time</label><input type="text" name="q4i_htl_check_in_time" class="form-control" value="<?= html_escape($settings['check_in_time']); ?>"></div></div>
                                    <div class="col-xs-4"><div class="form-group"><label>Check-Out Time</label><input type="text" name="q4i_htl_check_out_time" class="form-control" value="<?= html_escape($settings['check_out_time']); ?>"></div></div>
                                </div>
                                <div class="form-group">
                                    <label>Default Walk-in Guest Client (for Folio CRM Invoices)</label>
                                    <select name="q4i_htl_walkin_client_id" class="form-control selectpicker" data-live-search="true">
                                        <option value="0">Auto-create "Hotel &amp; Short-Let Guest"</option>
                                        <?php foreach ($clients as $c) : ?>
                                            <option value="<?= (int) $c->userid; ?>" <?= (int) $settings['walkin_client_id'] === (int) $c->userid ? 'selected' : ''; ?>>
                                                <?= html_escape($c->company); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Hospitality Settings</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
