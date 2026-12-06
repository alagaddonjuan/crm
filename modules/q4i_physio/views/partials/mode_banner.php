<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#065f46;">
                <i class="fa fa-person-walking-with-cane tw-mr-2 text-success"></i><?= html_escape($title ?? _l('q4i_physio')); ?>
            </h4>
            <span class="label label-success">Mode: <?= html_escape(strtoupper($settings['practice_mode'])); ?></span>
            <?php if ($settings['enable_packages']) : ?><span class="label label-primary">Session Packs ON</span><?php endif; ?>
            <?php if ($settings['enable_modalities']) : ?><span class="label label-info">Equipment Bays ON</span><?php endif; ?>
            <?php if ($settings['enable_corporate']) : ?><span class="label label-default">HMO Claims ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_physio/schedule'); ?>" class="btn <?= $activeNav === 'schedule' ? 'btn-success' : 'btn-default'; ?>">
                <i class="fa fa-calendar-check"></i> Schedule
            </a>
            <a href="<?= admin_url('q4i_physio/patients'); ?>" class="btn <?= $activeNav === 'patients' ? 'btn-success' : 'btn-default'; ?>">
                <i class="fa fa-notes-medical"></i> Patients &amp; Cases
            </a>
            <a href="<?= admin_url('q4i_physio/packages'); ?>" class="btn <?= $activeNav === 'packages' ? 'btn-success' : 'btn-default'; ?>">
                <i class="fa fa-layer-group"></i> Packages &amp; Billing
            </a>
            <?php if ($settings['enable_hep']) : ?>
                <a href="<?= admin_url('q4i_physio/exercises'); ?>" class="btn <?= $activeNav === 'exercises' ? 'btn-success' : 'btn-default'; ?>">
                    <i class="fa fa-dumbbell"></i> HEP Library
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_modalities']) : ?>
                <a href="<?= admin_url('q4i_physio/modalities'); ?>" class="btn <?= $activeNav === 'modalities' ? 'btn-success' : 'btn-default'; ?>">
                    <i class="fa fa-wave-square"></i> Equipment Bays
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_public_book']) : ?>
                <a href="<?= site_url('physio'); ?>" target="_blank" class="btn btn-info">
                    <i class="fa fa-external-link"></i> Self-Booking
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_physio')) : ?>
                <a href="<?= admin_url('q4i_physio/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-success' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_physio'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #10B981;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#065f46;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> Choose Your Physiotherapy Operating Profile
            </h4>
            <p class="text-muted tw-mb-3">Pick how your physiotherapy / rehab practice runs (you can switch modes anytime in Setup).</p>
            <div class="row">
                <?php foreach (q4i_physio_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#ecfdf5;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_physio/apply_preset'), ['style' => 'margin:0;']); ?>
                                <input type="hidden" name="preset_key" value="<?= html_escape($key); ?>">
                                <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-primary'; ?> btn-block">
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
