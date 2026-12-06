<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#92400e;">
                <i class="fa fa-video tw-mr-2 text-warning"></i><?= html_escape($title ?? _l('q4i_creator')); ?>
            </h4>
            <span class="label label-warning">Mode: <?= html_escape(strtoupper($settings['practice_mode'])); ?></span>
            <?php if ($settings['enable_gear_booking']) : ?><span class="label label-info">Studio/Gear ON</span><?php endif; ?>
            <?php if ($settings['enable_talent_split']) : ?><span class="label label-primary">Agency Splits ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_creator/deals'); ?>" class="btn <?= $activeNav === 'deals' ? 'btn-warning' : 'btn-default'; ?>">
                <i class="fa fa-bullhorn"></i> Brand Deals
            </a>
            <a href="<?= admin_url('q4i_creator/creators'); ?>" class="btn <?= $activeNav === 'creators' ? 'btn-warning' : 'btn-default'; ?>">
                <i class="fa fa-star"></i> Media Kits &amp; Rates
            </a>
            <?php if ($settings['enable_gear_booking']) : ?>
                <a href="<?= admin_url('q4i_creator/studio'); ?>" class="btn <?= $activeNav === 'studio' ? 'btn-warning' : 'btn-default'; ?>">
                    <i class="fa fa-microphone-lines"></i> Studio &amp; Gear
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_talent_split']) : ?>
                <a href="<?= admin_url('q4i_creator/payouts'); ?>" class="btn <?= $activeNav === 'payouts' ? 'btn-warning' : 'btn-default'; ?>">
                    <i class="fa fa-wallet"></i> Payout Splits
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_mediakit']) : ?>
                <a href="<?= site_url('creator'); ?>" target="_blank" class="btn btn-info">
                    <i class="fa fa-external-link"></i> Live Media Kit
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_creator')) : ?>
                <a href="<?= admin_url('q4i_creator/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-warning' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_creator'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #F59E0B;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#92400e;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> Choose Your Creator / Media Studio Operating Mode
            </h4>
            <p class="text-muted tw-mb-3">Pick the workflow that matches your creative business (switchable anytime in Setup).</p>
            <div class="row">
                <?php foreach (q4i_creator_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#fffbeb;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_creator/apply_preset'), ['style' => 'margin:0;']); ?>
                                <input type="hidden" name="preset_key" value="<?= html_escape($key); ?>">
                                <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-warning'; ?> btn-block">
                                    Activate Profile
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
