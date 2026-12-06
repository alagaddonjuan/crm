<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#312e81;">
                <i class="fa fa-code tw-mr-2 text-primary"></i><?= html_escape($title ?? _l('q4i_devagency')); ?>
            </h4>
            <span class="label" style="background:#6366F1;color:#fff;">Mode: <?= html_escape(strtoupper($settings['practice_mode'])); ?></span>
            <?php if ($settings['enable_retainers']) : ?><span class="label label-success">Care Plans ON</span><?php endif; ?>
            <?php if ($settings['enable_vault']) : ?><span class="label label-info">AES-256 Vault ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_devagency/projects'); ?>" class="btn <?= $activeNav === 'projects' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-diagram-project"></i> Projects
            </a>
            <a href="<?= admin_url('q4i_devagency/assets'); ?>" class="btn <?= $activeNav === 'assets' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-globe"></i> Expiry Radar
            </a>
            <?php if ($settings['enable_retainers']) : ?>
                <a href="<?= admin_url('q4i_devagency/retainers'); ?>" class="btn <?= $activeNav === 'retainers' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-rotate"></i> Care Plans
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_vault']) : ?>
                <a href="<?= admin_url('q4i_devagency/vault'); ?>" class="btn <?= $activeNav === 'vault' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-key"></i> Vault
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_devagency')) : ?>
                <a href="<?= admin_url('q4i_devagency/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_devagency'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #6366F1;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#312e81;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> Choose Your Web Developer / Agency Operating Profile
            </h4>
            <p class="text-muted tw-mb-3">Pick how you deliver client software and websites (switchable anytime in Setup).</p>
            <div class="row">
                <?php foreach (q4i_devagency_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#eef2ff;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_devagency/apply_preset'), ['style' => 'margin:0;']); ?>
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
