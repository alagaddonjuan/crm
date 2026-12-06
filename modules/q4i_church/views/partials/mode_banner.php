<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#4c1d95;">
                <i class="fa fa-church tw-mr-2 text-primary"></i><?= html_escape($title ?? _l('q4i_church')); ?>
            </h4>
            <span class="label" style="background:#7C3AED;color:#fff;">Mode: <?= html_escape(strtoupper($settings['practice_mode'])); ?></span>
            <?php if ($settings['enable_checkin']) : ?><span class="label label-info">Safe-Kids PIN ON</span><?php endif; ?>
            <?php if ($settings['enable_campuses']) : ?><span class="label label-warning">Multi-Campus ON</span><?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_church/members'); ?>" class="btn <?= $activeNav === 'members' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-users"></i> Members
            </a>
            <a href="<?= admin_url('q4i_church/services'); ?>" class="btn <?= $activeNav === 'services' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-clipboard-user"></i> Services &amp; Check-In
            </a>
            <?php if ($settings['enable_groups']) : ?>
                <a href="<?= admin_url('q4i_church/groups'); ?>" class="btn <?= $activeNav === 'groups' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-people-group"></i> Cells &amp; Teams
                </a>
            <?php endif; ?>
            <a href="<?= admin_url('q4i_church/giving'); ?>" class="btn <?= $activeNav === 'giving' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-hand-holding-heart"></i> Giving &amp; Pledges
            </a>
            <?php if ($settings['enable_public_give']) : ?>
                <a href="<?= site_url('church'); ?>" target="_blank" class="btn btn-info">
                    <i class="fa fa-external-link"></i> Giving &amp; Welcome Card
                </a>
            <?php endif; ?>
            <?php if (is_admin() || staff_can('edit', 'q4i_church')) : ?>
                <a href="<?= admin_url('q4i_church/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_church'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #7C3AED;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#4c1d95;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> Choose Your Church &amp; Ministry Operating Profile
            </h4>
            <p class="text-muted tw-mb-3">Pick how your ministry runs (you can switch anytime in Setup).</p>
            <div class="row">
                <?php foreach (q4i_church_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#f5f3ff;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_church/apply_preset'), ['style' => 'margin:0;']); ?>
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
