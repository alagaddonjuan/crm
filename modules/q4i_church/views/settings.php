<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_church/partials/mode_banner', ['active_nav' => 'settings']); ?>

            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">1-Click Church &amp; Ministry Mode Switcher</h4>
                        <div class="row">
                            <?php foreach ($presets as $key => $preset) : ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:2px solid <?= ($settings['active_preset'] === $key) ? '#7C3AED' : '#e2e8f0'; ?>;border-radius:8px;padding:14px;background:#fff;">
                                        <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;"><?= html_escape($preset['badge']); ?></span>
                                        <h5 class="tw-font-bold tw-mt-2 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                                        <p class="small text-muted tw-mb-3" style="min-height:46px;"><?= html_escape($preset['description']); ?></p>
                                        <?= form_open(admin_url('q4i_church/apply_preset')); ?>
                                            <input type="hidden" name="preset_key" value="<?= html_escape($key); ?>">
                                            <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-default'; ?> btn-block">
                                                <?= ($settings['active_preset'] === $key) ? 'Active Mode' : 'Switch to This Mode'; ?>
                                            </button>
                                        <?= form_close(); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Campuses &amp; Parishes</h4>
                        <?php foreach ($campuses as $cp) : ?>
                            <div class="tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape($cp->name); ?></strong> (<?= html_escape($cp->campus_code); ?>)<br>
                                <small class="text-muted"><?= html_escape($cp->city_address); ?> · <?= html_escape($cp->lead_pastor); ?></small>
                            </div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_church/save_campus')); ?>
                            <div class="form-group tw-mt-3"><label>Campus / Branch Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Campus Code *</label><input type="text" name="campus_code" placeholder="ISLAND-02" class="form-control" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Lead Pastor</label><input type="text" name="lead_pastor" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm btn-block">Add Campus Branch</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
