<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_physio/partials/mode_banner', ['active_nav' => 'settings']); ?>

            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">1-Click Physio Practice Mode Switcher</h4>
                        <div class="row">
                            <?php foreach ($presets as $key => $preset) : ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:2px solid <?= ($settings['active_preset'] === $key) ? '#10B981' : '#e2e8f0'; ?>;border-radius:8px;padding:14px;background:#fff;">
                                        <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;"><?= html_escape($preset['badge']); ?></span>
                                        <h5 class="tw-font-bold tw-mt-2 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                                        <p class="small text-muted tw-mb-3" style="min-height:46px;"><?= html_escape($preset['description']); ?></p>
                                        <?= form_open(admin_url('q4i_physio/apply_preset')); ?>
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

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Therapists Roster</h4>
                        <?php foreach ($therapists as $th) : ?>
                            <div class="tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape($th->full_name); ?></strong><br>
                                <small class="text-muted"><?= html_escape($th->specialty); ?> · <?= q4i_physio_money($th->session_fee); ?> · <?= html_escape($th->treatment_bay); ?></small>
                            </div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_physio/save_therapist')); ?>
                            <div class="form-group tw-mt-3"><label>Therapist Name *</label><input type="text" name="full_name" class="form-control" required></div>
                            <div class="form-group"><label>Specialty</label><input type="text" name="specialty" value="Orthopedic & Sports Physio" class="form-control"></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Session Fee</label><input type="number" step="0.01" name="session_fee" value="15000" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Bay / Room</label><input type="text" name="treatment_bay" value="Rehab Bay 2" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm btn-block">Add Physiotherapist</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Session Package Plans</h4>
                        <?php foreach ($package_plans as $pl) : ?>
                            <div class="tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape($pl->name); ?></strong><br>
                                <small class="text-muted"><?= (int) $pl->session_count; ?> Sessions · <?= q4i_physio_money($pl->price); ?> · Valid <?= (int) $pl->validity_days; ?> days</small>
                            </div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_physio/save_package_template')); ?>
                            <div class="form-group tw-mt-3"><label>Plan Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>Sessions</label><input type="number" name="session_count" value="8" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Price</label><input type="number" step="0.01" name="price" value="95000" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Days</label><input type="number" name="validity_days" value="90" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm btn-block">Add Package Plan</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">HMO &amp; Corporate Sponsors</h4>
                        <?php foreach ($sponsors as $sp) : ?>
                            <div class="tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape($sp->name); ?></strong> (<?= html_escape($sp->code); ?>)<br>
                                <small class="text-muted"><?= html_escape(strtoupper($sp->sponsor_type)); ?> · Default Coverage: <?= (float) $sp->default_coverage_pct; ?>%</small>
                            </div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_physio/save_sponsor')); ?>
                            <div class="form-group tw-mt-3"><label>Sponsor / HMO Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Code *</label><input type="text" name="code" class="form-control" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Coverage %</label><input type="number" step="0.1" name="default_coverage_pct" value="80" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-default btn-sm btn-block">Add Sponsor</button>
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
