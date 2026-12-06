<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_physio/partials/mode_banner', ['active_nav' => 'schedule']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-plus-circle text-success"></i> Book Treatment Session</h4>
                        <?= form_open(admin_url('q4i_physio/create_appointment')); ?>
                            <div class="form-group">
                                <label>Existing Patient (leave blank for New Walk-In)</label>
                                <select name="patient_id" class="selectpicker" data-width="100%" data-live-search="true">
                                    <option value="0">-- Register New Walk-In Below --</option>
                                    <?php foreach ($patients as $pt) : ?>
                                        <option value="<?= (int) $pt->id; ?>"><?= html_escape($pt->full_name); ?> (<?= html_escape($pt->patient_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>New Patient Name</label><input type="text" name="full_name" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div></div>
                            </div>
                            <div class="form-group">
                                <label>Active Rehab Case (Optional)</label>
                                <select name="case_id" class="form-control">
                                    <option value="0">-- None / Initial Assessment --</option>
                                    <?php foreach ($cases as $c) : ?>
                                        <option value="<?= (int) $c->id; ?>"><?= html_escape($c->patient_name); ?> — <?= html_escape($c->title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Physiotherapist *</label>
                                <select name="therapist_id" class="form-control" required>
                                    <?php foreach ($therapists as $th) : ?>
                                        <option value="<?= (int) $th->id; ?>"><?= html_escape($th->full_name); ?> (<?= html_escape($th->treatment_bay); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if ($settings['enable_modalities'] && !empty($modalities)) : ?>
                            <div class="form-group">
                                <label>Equipment / Modality Bay</label>
                                <select name="modality_id" class="form-control">
                                    <option value="0">-- Manual Therapy Only --</option>
                                    <?php foreach ($modalities as $m) : ?>
                                        <option value="<?= (int) $m->id; ?>"><?= html_escape($m->name); ?> [<?= html_escape($m->bay_code); ?>]</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Date *</label><input type="date" name="appt_date" class="form-control" value="<?= html_escape($filter_date); ?>" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Time Slot *</label><input type="time" name="appt_time" class="form-control" value="10:00" required></div></div>
                            </div>
                            <div class="form-group">
                                <label>Session Focus / Notes</label>
                                <input type="text" name="notes" class="form-control" placeholder="e.g., Post-op ACL mobilization + TENS">
                            </div>
                            <button type="submit" class="btn btn-success btn-block">Confirm Booking</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Rehab Sessions — <?= html_escape($filter_date); ?></h4>
                            <form method="get" class="form-inline">
                                <input type="date" name="date" class="form-control input-sm" value="<?= html_escape($filter_date); ?>">
                                <select name="status" class="form-control input-sm">
                                    <option value="">All Statuses</option>
                                    <?php foreach (['scheduled', 'checked_in', 'in_session', 'completed', 'cancelled'] as $st) : ?>
                                        <option value="<?= $st; ?>" <?= $filter_status === $st ? 'selected' : ''; ?>><?= ucwords(str_replace('_', ' ', $st)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-default btn-sm">Filter</button>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Time / Code</th>
                                        <th>Patient &amp; Case</th>
                                        <th>Therapist &amp; Bay</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($appointments)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No physio appointments scheduled for this filter.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($appointments as $a) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($a->appt_time); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($a->appt_code); ?></small>
                                            </td>
                                            <td>
                                                <a href="<?= admin_url('q4i_physio/patient_case/' . (int) $a->patient_id . '?appt_id=' . (int) $a->id); ?>">
                                                    <strong><?= html_escape($a->patient_name); ?></strong>
                                                </a><br>
                                                <small class="text-muted"><?= html_escape($a->case_title ?: 'Initial Intake'); ?> <?= $a->body_region ? '· ' . html_escape($a->body_region) : ''; ?></small>
                                            </td>
                                            <td>
                                                <?= html_escape($a->therapist_name ?: '-'); ?>
                                                <?php if (!empty($a->modality_name)) : ?>
                                                    <br><span class="label label-info"><?= html_escape($a->modality_name); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="label label-default"><?= html_escape(ucwords(str_replace('_', ' ', $a->status))); ?></span></td>
                                            <td>
                                                <a href="<?= admin_url('q4i_physio/patient_case/' . (int) $a->patient_id . '?appt_id=' . (int) $a->id . ($a->case_id ? '&case_id=' . (int) $a->case_id : '')); ?>" class="btn btn-success btn-xs">
                                                    Open Case &amp; Log Session
                                                </a>
                                                <?= form_open(admin_url('q4i_physio/update_appointment_status'), ['style' => 'display:inline-block;margin-top:4px;']); ?>
                                                    <input type="hidden" name="appt_id" value="<?= (int) $a->id; ?>">
                                                    <select name="status" class="form-control input-sm" onchange="this.form.submit()" style="width:auto;display:inline-block;">
                                                        <?php foreach (['scheduled', 'checked_in', 'in_session', 'completed', 'cancelled'] as $st) : ?>
                                                            <option value="<?= $st; ?>" <?= $a->status === $st ? 'selected' : ''; ?>><?= ucwords(str_replace('_', ' ', $st)); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                <?= form_close(); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
