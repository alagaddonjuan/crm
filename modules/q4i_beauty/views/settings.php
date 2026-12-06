<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_beauty/partials/mode_banner', ['active_nav' => 'settings']); ?>

            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">1-Click Salon, Barbershop &amp; Med-Spa Mode Switcher</h4>
                        <div class="row">
                            <?php foreach ($presets as $key => $preset) : ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:2px solid <?= ($settings['active_preset'] === $key) ? '#EC4899' : '#e2e8f0'; ?>;border-radius:8px;padding:14px;background:#fff;">
                                        <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;"><?= html_escape($preset['badge']); ?></span>
                                        <h5 class="tw-font-bold tw-mt-2 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                                        <p class="small text-muted tw-mb-3" style="min-height:46px;"><?= html_escape($preset['description']); ?></p>
                                        <?= form_open(admin_url('q4i_beauty/apply_preset')); ?>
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
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Beauty Service Menu</h4>
                        <?php foreach ($services as $sv) : ?>
                            <div class="tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape($sv->name); ?></strong><br>
                                <small class="text-muted"><?= html_escape($sv->category); ?> · <?= q4i_beauty_money($sv->price); ?> · <?= (int) $sv->duration_min; ?>m · <?= (int) $sv->deposit_pct; ?>% deposit</small>
                            </div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_beauty/save_service')); ?>
                            <div class="form-group tw-mt-3"><label>Service Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Category</label><input type="text" name="category" value="Hair &amp; Styling" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Price</label><input type="number" step="0.01" name="price" value="20000" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Deposit %</label><input type="number" step="0.1" name="deposit_pct" value="30" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Duration (min)</label><input type="number" name="duration_min" value="60" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm btn-block">Add Service</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Stylists &amp; Commission %</h4>
                        <?php foreach ($stylists as $st) : ?>
                            <div class="tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape($st->full_name); ?></strong><br>
                                <small class="text-muted"><?= html_escape($st->specialty); ?> · <?= (float) $st->commission_pct; ?>% Commission · <?= html_escape($st->chair_label); ?></small>
                            </div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_beauty/save_stylist')); ?>
                            <div class="form-group tw-mt-3"><label>Stylist / MUA Name *</label><input type="text" name="full_name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Commission %</label><input type="number" step="0.1" name="commission_pct" value="40" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Chair / Room</label><input type="text" name="chair_label" value="Chair 2" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm btn-block">Add Stylist</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Chairs / Spa Rooms &amp; Packs</h4>
                        <?php foreach ($rooms as $rm) : ?>
                            <div class="tw-mb-1 small"><strong><?= html_escape($rm->room_code); ?></strong> — <?= html_escape($rm->name); ?> (<?= html_escape($rm->room_type); ?>)</div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_beauty/save_room'), ['style' => 'margin-top:10px;']); ?>
                            <div class="row">
                                <div class="col-md-6"><input type="text" name="name" class="form-control input-sm" placeholder="Room/Chair Name" required></div>
                                <div class="col-md-4"><input type="text" name="room_code" class="form-control input-sm" placeholder="Code" required></div>
                                <div class="col-md-2"><button type="submit" class="btn btn-default btn-sm">+</button></div>
                            </div>
                        <?= form_close(); ?>
                        <hr>
                        <h5 class="tw-font-bold">Bridal &amp; Spa Package Plans</h5>
                        <?php foreach ($package_plans as $pl) : ?>
                            <div class="small tw-mb-1"><strong><?= html_escape($pl->name); ?></strong> (<?= (int) $pl->visit_count; ?>x · <?= q4i_beauty_money($pl->price); ?>)</div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
