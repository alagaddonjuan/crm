<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#831843;">
                <i class="fa fa-spa tw-mr-2 text-danger"></i><?= html_escape($title ?? _l('q4i_beauty')); ?>
            </h4>
            <span class="label" style="background:#EC4899;color:#fff;">Mode: <?= html_escape(strtoupper($settings['practice_mode'])); ?></span>
            <?php if ($settings['enable_commissions']) : ?><span class="label label-primary">Commissions ON</span><?php endif; ?>
            <?php if ($settings['enable_packages']) : ?><span class="label label-success">Bridal/Spa Packs ON</span><?php endif; ?>
            <?php if ($settings['enable_retail']) : ?><span class="label label-info">Retail Stock ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_beauty/calendar'); ?>" class="btn <?= $activeNav === 'calendar' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-calendar-days"></i> Bookings
            </a>
            <a href="<?= admin_url('q4i_beauty/clients'); ?>" class="btn <?= $activeNav === 'clients' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-face-smile-beam"></i> Clients &amp; Formulas
            </a>
            <a href="<?= admin_url('q4i_beauty/pos'); ?>" class="btn <?= $activeNav === 'pos' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-cash-register"></i> POS &amp; Packs
            </a>
            <?php if ($settings['enable_commissions']) : ?>
                <a href="<?= admin_url('q4i_beauty/commissions'); ?>" class="btn <?= $activeNav === 'commissions' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-hand-holding-dollar"></i> Commissions
                </a>
            <?php endif; ?>
            <?php if ($settings['enable_public_book']) : ?>
                <a href="<?= site_url('beauty'); ?>" target="_blank" class="btn btn-info">
                    <i class="fa fa-external-link"></i> Booking Page
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_beauty')) : ?>
                <a href="<?= admin_url('q4i_beauty/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_beauty'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #EC4899;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#831843;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> Choose Your Salon / Spa Operating Profile
            </h4>
            <p class="text-muted tw-mb-3">Select how your beauty business operates (you can switch anytime in Setup).</p>
            <div class="row">
                <?php foreach (q4i_beauty_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#fdf2f8;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_beauty/apply_preset'), ['style' => 'margin:0;']); ?>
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
