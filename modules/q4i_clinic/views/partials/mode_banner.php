<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#1e3a8a;">
                <i class="fa fa-stethoscope tw-mr-2 text-primary"></i><?= html_escape($title ?? _l('q4i_clinic')); ?>
            </h4>
            <span class="label label-primary">Mode: <?= html_escape(strtoupper($settings['practice_mode'])); ?></span>
            <?php if ($settings['enable_hmo']) : ?><span class="label label-info">HMO Split Billing ON</span><?php endif; ?>
            <?php if ($settings['enable_wards']) : ?><span class="label label-success">Wards ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_clinic/queue'); ?>" class="btn <?= $activeNav === 'queue' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-clipboard-list"></i> OPD Queue
            </a>
            <a href="<?= admin_url('q4i_clinic/patients'); ?>" class="btn <?= $activeNav === 'patients' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-user-injured"></i> Patients &amp; EMR
            </a>
            <?php if ($settings['enable_pharmacy'] || $settings['enable_lab']) : ?>
                <a href="<?= admin_url('q4i_clinic/pharmacy_lab'); ?>" class="btn <?= $activeNav === 'pharmacy_lab' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-flask-vial"></i> Pharmacy &amp; Lab
                </a>
            <?php endif; ?>
            <a href="<?= admin_url('q4i_clinic/billing'); ?>" class="btn <?= $activeNav === 'billing' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-file-medical"></i> Billing &amp; HMO
            </a>
            <?php if ($settings['enable_wards']) : ?>
                <a href="<?= admin_url('q4i_clinic/wards'); ?>" class="btn <?= $activeNav === 'wards' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-procedures"></i> Wards
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_public_book']) : ?>
                <a href="<?= site_url('clinic'); ?>" target="_blank" class="btn btn-info">
                    <i class="fa fa-external-link"></i> Patient Booking
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_clinic')) : ?>
                <a href="<?= admin_url('q4i_clinic/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_clinic'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #0878F8;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#1e3a8a;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> <?= _l('q4i_cln_onboarding_title'); ?>
            </h4>
            <p class="text-muted tw-mb-3"><?= _l('q4i_cln_onboarding_desc'); ?></p>
            <div class="row">
                <?php foreach (q4i_clinic_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#eff6ff;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_clinic/apply_preset'), ['style' => 'margin:0;']); ?>
                                <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                    <?= _l('q4i_cln_apply_preset'); ?>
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
