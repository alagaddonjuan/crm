<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'settings'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-1 tw-font-bold">1-Click Lounge Operating Presets</h4>
                        <p class="text-muted tw-mb-3">Pick the operating profile that matches your lounge today, or fine-tune modules below.</p>
                        <div class="row">
                            <?php foreach ($presets as $key => $preset) :
                                $isCurrent = ($settings['active_preset'] === $key);
                            ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:2px solid <?= $isCurrent ? html_escape($preset['color']) : '#e2e8f0'; ?>;border-radius:10px;padding:16px;background:<?= $isCurrent ? '#faf5ff' : '#fff'; ?>;">
                                        <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;"><?= html_escape($preset['badge']); ?></span>
                                        <h5 class="tw-font-bold tw-mt-2 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                                        <p class="small text-muted" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                                        <?= form_open(admin_url('q4i_lounge/apply_preset')); ?>
                                            <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                            <button type="submit" class="btn btn-sm <?= $isCurrent ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                                <?= $isCurrent ? 'Currently Active' : _l('q4i_lng_apply_preset'); ?>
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
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Lounge Feature Toggles &amp; Defaults</h4>
                        <?= form_open(admin_url('q4i_lounge/settings')); ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Operating Mode Label</label>
                                    <select name="q4i_lng_mode" class="form-control">
                                        <option value="bar_express" <?= $settings['mode'] === 'bar_express' ? 'selected' : ''; ?>>Cocktail Bar / Pub Express</option>
                                        <option value="vip_lounge" <?= $settings['mode'] === 'vip_lounge' ? 'selected' : ''; ?>>VIP Lounge &amp; Bottle Service</option>
                                        <option value="nightclub" <?= $settings['mode'] === 'nightclub' ? 'selected' : ''; ?>>Nightclub, Promoters &amp; Gate QR</option>
                                    </select>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_lng_enable_bottle_custody" name="q4i_lng_enable_bottle_custody" value="1" <?= $settings['enable_bottle_custody'] ? 'checked' : ''; ?>>
                                    <label for="q4i_lng_enable_bottle_custody">Enable VIP Bottle Custody Locker &amp; QR Claim Cards</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_lng_enable_shift_variance" name="q4i_lng_enable_shift_variance" value="1" <?= $settings['enable_shift_variance'] ? 'checked' : ''; ?>>
                                    <label for="q4i_lng_enable_shift_variance">Enable Bartender Shift Pour-Variance Audit</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_lng_enable_promoters" name="q4i_lng_enable_promoters" value="1" <?= $settings['enable_promoters'] ? 'checked' : ''; ?>>
                                    <label for="q4i_lng_enable_promoters">Enable Promoters &amp; Commission Tracking</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_lng_enable_events" name="q4i_lng_enable_events" value="1" <?= $settings['enable_events'] ? 'checked' : ''; ?>>
                                    <label for="q4i_lng_enable_events">Enable Nightclub Event Ticketing &amp; Bouncer QR Door Check-In</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Default Bottle Custody Expiry (Days)</label>
                                            <input type="number" min="1" name="q4i_lng_bottle_expiry_days" class="form-control" value="<?= (int) $settings['bottle_expiry_days']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Default Promoter Commission (%)</label>
                                            <input type="number" step="0.5" min="0" name="q4i_lng_default_promoter_pct" class="form-control" value="<?= (float) $settings['default_promoter_pct']; ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Default Walk-in Guest Client (for Online Event Pass Invoices)</label>
                                    <select name="q4i_lng_walkin_client_id" class="form-control selectpicker" data-live-search="true">
                                        <option value="0">Auto-create "Lounge VIP &amp; Event Guest"</option>
                                        <?php foreach ($clients as $c) : ?>
                                            <option value="<?= (int) $c->userid; ?>" <?= (int) $settings['walkin_client_id'] === (int) $c->userid ? 'selected' : ''; ?>>
                                                <?= html_escape($c->company); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Lounge Settings</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
