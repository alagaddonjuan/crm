<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_church/partials/mode_banner', ['active_nav' => 'services']); ?>

            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-clipboard-user text-primary"></i> Log Worship Service Attendance</h4>
                        <?= form_open(admin_url('q4i_church/log_service')); ?>
                            <div class="row">
                                <div class="col-md-7"><div class="form-group"><label>Service Name *</label><input type="text" name="service_name" value="Sunday Celebratory Service" class="form-control" required></div></div>
                                <div class="col-md-5"><div class="form-group"><label>Date *</label><input type="date" name="service_date" value="<?= date('Y-m-d'); ?>" class="form-control" required></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-3"><div class="form-group"><label>Men</label><input type="number" name="men_count" value="120" class="form-control"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Women</label><input type="number" name="women_count" value="180" class="form-control"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Children</label><input type="number" name="children_count" value="75" class="form-control"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>1st Timers</label><input type="number" name="first_timers_count" value="14" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Preacher / Sermon</label><input type="text" name="sermon_title" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Cash Basket Offering</label><input type="number" step="0.01" name="cash_offering_total" value="0" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Save Service Tally</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <?php if ($settings['enable_checkin']) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-shield-halved text-info"></i> Safe-Kids &amp; Member Check-In</h4>
                        <?= form_open(admin_url('q4i_church/checkin')); ?>
                            <div class="form-group"><label>Child / Member Name *</label><input type="text" name="person_name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Parent / Guardian</label><input type="text" name="guardian_name" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Guardian Phone</label><input type="text" name="guardian_phone" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Classroom / Unit</label><input type="text" name="classroom" value="Kingdom Kids Class 1" class="form-control"></div></div>
                                <div class="col-md-6">
                                    <div class="checkbox checkbox-primary tw-mt-4">
                                        <input type="checkbox" id="is_child_chk" name="is_child" value="1" checked>
                                        <label for="is_child_chk">Requires Parent PIN Pickup</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-info btn-block">Issue Security Check-In Tag</button>
                        <?= form_close(); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Recent Service Headcounts</h4>
                        <table class="table table-condensed table-striped">
                            <thead><tr><th>Date / Service</th><th>Men / Women / Kids</th><th>1st Timers</th><th>Total</th></tr></thead>
                            <tbody>
                                <?php foreach ($services as $s) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($s->service_date); ?></strong> — <?= html_escape($s->service_name); ?></td>
                                        <td><?= (int) $s->men_count; ?> / <?= (int) $s->women_count; ?> / <?= (int) $s->children_count; ?></td>
                                        <td><span class="label label-warning"><?= (int) $s->first_timers_count; ?></span></td>
                                        <td><strong><?= (int) $s->total_attendance; ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if ($settings['enable_checkin']) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Active Kids Security Tags &amp; Pickup Verification</h4>
                        <table class="table table-condensed table-striped">
                            <thead><tr><th>Tag / Child</th><th>Parent</th><th>PIN</th><th>Pickup Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($checkins as $ck) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($ck->checkin_code); ?></strong> — <?= html_escape($ck->person_name); ?><br><small class="text-muted"><?= html_escape($ck->classroom); ?></small></td>
                                        <td class="small"><?= html_escape($ck->guardian_name ?: '-'); ?></td>
                                        <td><code><?= html_escape($ck->security_pin); ?></code></td>
                                        <td>
                                            <?php if ($ck->status === 'checked_in') : ?>
                                                <?= form_open(admin_url('q4i_church/checkout')); ?>
                                                    <input type="hidden" name="checkin_id" value="<?= (int) $ck->id; ?>">
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" name="security_pin" class="form-control" placeholder="PIN" required>
                                                        <span class="input-group-btn"><button type="submit" class="btn btn-success">Release</button></span>
                                                    </div>
                                                <?= form_close(); ?>
                                            <?php else : ?>
                                                <span class="label label-success">Picked Up</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
