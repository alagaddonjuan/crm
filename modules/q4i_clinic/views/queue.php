<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'queue'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <form method="get" class="form-inline tw-mb-4">
                            <input type="date" name="date" class="form-control input-sm" value="<?= html_escape($filter_date); ?>">
                            <select name="status" class="form-control input-sm">
                                <option value="">All Queue Stages</option>
                                <?php foreach (['scheduled', 'waiting', 'vitals_taken', 'with_doctor', 'pharmacy_lab', 'completed'] as $qs) : ?>
                                    <option value="<?= $qs; ?>" <?= $filter_status === $qs ? 'selected' : ''; ?>><?= ucfirst(str_replace('_', ' ', $qs)); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm">Filter Queue</button>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Queue #</th><th>Patient / MRN</th><th>Doctor / Room</th><th>Complaint</th><th>Stage</th><th>Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($appointments)) : ?>
                                        <tr><td colspan="6" class="text-center text-muted tw-py-8">No appointments queued for this date yet.</td></tr>
                                    <?php else : foreach ($appointments as $ap) : ?>
                                        <tr>
                                            <td>
                                                <span class="badge" style="background:#0878F8;">#<?= (int) $ap->queue_number; ?></span><br>
                                                <small class="text-muted"><?= html_escape($ap->appt_time); ?></small>
                                            </td>
                                            <td>
                                                <strong><?= html_escape($ap->patient_name); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($ap->mrn); ?> <?= $ap->hmo_name ? '· ' . html_escape($ap->hmo_name) : ''; ?></small>
                                            </td>
                                            <td><?= html_escape($ap->doctor_name); ?><br><small class="text-muted"><?= html_escape($ap->room_label); ?></small></td>
                                            <td class="small"><?= html_escape($ap->chief_complaint); ?></td>
                                            <td>
                                                <?= form_open(admin_url('q4i_clinic/update_queue_status'), ['class' => 'tw-flex tw-gap-1']); ?>
                                                    <input type="hidden" name="appt_id" value="<?= (int) $ap->id; ?>">
                                                    <select name="queue_status" class="form-control input-sm" style="width:130px;">
                                                        <?php foreach (['scheduled', 'waiting', 'vitals_taken', 'with_doctor', 'pharmacy_lab', 'completed', 'cancelled'] as $st) : ?>
                                                            <option value="<?= $st; ?>" <?= $ap->queue_status === $st ? 'selected' : ''; ?>><?= ucfirst(str_replace('_', ' ', $st)); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-default btn-xs">Go</button>
                                                <?= form_close(); ?>
                                            </td>
                                            <td class="tw-whitespace-nowrap">
                                                <a href="<?= admin_url('q4i_clinic/patient_chart/' . (int) $ap->patient_id . '?appt_id=' . (int) $ap->id); ?>" class="btn btn-primary btn-xs">
                                                    Open EMR / Vitals
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Walk-In Triage / Book Appointment</h4>
                        <?= form_open(admin_url('q4i_clinic/create_appointment')); ?>
                        <div class="form-group">
                            <label>Existing Patient (or leave blank to quick-register below)</label>
                            <select name="patient_id" class="form-control selectpicker" data-live-search="true">
                                <option value="0">-- Register New Walk-In Patient --</option>
                                <?php foreach ($patients as $pt) : ?>
                                    <option value="<?= (int) $pt->id; ?>"><?= html_escape($pt->full_name . ' (' . $pt->mrn . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-xs-7"><div class="form-group"><label>New Patient Name</label><input type="text" name="full_name" class="form-control" placeholder="Full Name"></div></div>
                            <div class="col-xs-5"><div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" placeholder="080..."></div></div>
                        </div>
                        <div class="form-group">
                            <label>Practitioner / Doctor *</label>
                            <select name="doctor_id" class="form-control" required>
                                <?php foreach ($doctors as $dr) : ?>
                                    <option value="<?= (int) $dr->id; ?>"><?= html_escape($dr->full_name); ?> (<?= html_escape($dr->specialty); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Date</label><input type="date" name="appt_date" class="form-control" value="<?= date('Y-m-d'); ?>"></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Time</label><input type="time" name="appt_time" class="form-control" value="<?= date('H:i'); ?>"></div></div>
                        </div>
                        <div class="form-group">
                            <label>Chief Complaint / Visit Reason</label>
                            <input type="text" name="chief_complaint" class="form-control" placeholder="Fever, routine checkup, etc.">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Add to OPD Queue</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
