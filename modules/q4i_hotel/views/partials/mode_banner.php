<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#065f46;">
                <i class="fa fa-bed tw-mr-2 text-success"></i><?= html_escape($title ?? _l('q4i_hotel')); ?>
            </h4>
            <span class="label label-success">Mode: <?= html_escape(strtoupper(str_replace('_', ' ', $settings['property_mode']))); ?></span>
            <?php if ($settings['enable_folio_bridge']) : ?><span class="label label-primary">Rest/Lounge Folio Bridge ON</span><?php endif; ?>
            <?php if ($settings['require_caution_deposit']) : ?><span class="label label-warning">Caution Deposit ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_hotel/desk'); ?>" class="btn <?= $activeNav === 'desk' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-calendar-days"></i> Front Desk
            </a>
            <a href="<?= admin_url('q4i_hotel/reservations'); ?>" class="btn <?= $activeNav === 'reservations' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-file-invoice-dollar"></i> Reservations
            </a>
            <a href="<?= admin_url('q4i_hotel/rooms'); ?>" class="btn <?= $activeNav === 'rooms' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-door-open"></i> Rooms &amp; Units
            </a>
            <?php if ($settings['enable_housekeeping']) : ?>
                <a href="<?= admin_url('q4i_hotel/housekeeping'); ?>" class="btn <?= $activeNav === 'housekeeping' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-broom"></i> Housekeeping
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_public_booking']) : ?>
                <a href="<?= site_url('stay'); ?>" target="_blank" class="btn btn-info">
                    <i class="fa fa-external-link"></i> Direct Booking
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_hotel')) : ?>
                <a href="<?= admin_url('q4i_hotel/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_hotel'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #10B981;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#065f46;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> <?= _l('q4i_htl_onboarding_title'); ?>
            </h4>
            <p class="text-muted tw-mb-3"><?= _l('q4i_htl_onboarding_desc'); ?></p>
            <div class="row">
                <?php foreach (q4i_hotel_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#f0fdf4;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_hotel/apply_preset'), ['style' => 'margin:0;']); ?>
                                <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                    <?= _l('q4i_htl_apply_preset'); ?>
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
