<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$activeNav = $active_nav ?? '';
?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#581c87;">
                <i class="fa fa-martini-glass-citrus tw-mr-2 text-primary"></i><?= html_escape($title ?? _l('q4i_lounge')); ?>
            </h4>
            <span class="label label-primary" style="background:#7C3AED;">Mode: <?= html_escape(strtoupper(str_replace('_', ' ', $settings['mode']))); ?></span>
            <?php if ($settings['enable_bottle_custody']) : ?><span class="label label-info">Bottle Vault ON</span><?php endif; ?>
            <?php if ($settings['enable_events']) : ?><span class="label label-success">QR Events ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_lounge/tabs'); ?>" class="btn <?= $activeNav === 'tabs' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-champagne-glasses"></i> VIP Tabs
            </a>
            <?php if ($settings['enable_bottle_custody']) : ?>
                <a href="<?= admin_url('q4i_lounge/bottles'); ?>" class="btn <?= $activeNav === 'bottles' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-vault"></i> Bottle Vault
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_shift_variance']) : ?>
                <a href="<?= admin_url('q4i_lounge/shifts'); ?>" class="btn <?= $activeNav === 'shifts' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-scale-balanced"></i> Shift Variance
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_promoters']) : ?>
                <a href="<?= admin_url('q4i_lounge/promoters'); ?>" class="btn <?= $activeNav === 'promoters' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-user-tie"></i> Promoters
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_events']) : ?>
                <a href="<?= admin_url('q4i_lounge/events'); ?>" class="btn <?= $activeNav === 'events' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-qrcode"></i> Events &amp; Gate
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_lounge')) : ?>
                <a href="<?= admin_url('q4i_lounge/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_lounge'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #7C3AED;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#581c87;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> <?= _l('q4i_lng_onboarding_title'); ?>
            </h4>
            <p class="text-muted tw-mb-3"><?= _l('q4i_lng_onboarding_desc'); ?></p>
            <div class="row">
                <?php foreach (q4i_lounge_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#faf5ff;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_lounge/apply_preset'), ['style' => 'margin:0;']); ?>
                                <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                    <?= _l('q4i_lng_apply_preset'); ?>
                                </button>
                            <?= form_close(); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
