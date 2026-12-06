<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'wards'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="row tw-mb-3">
                    <?php foreach ($wards as $w) : ?>
                        <div class="col-sm-6 tw-mb-2">
                            <div class="panel_s tw-mb-0"><div class="panel-body">
                                <h5 class="tw-mt-0 tw-font-bold"><?= html_escape($w->name); ?></h5>
                                <div>Occupancy: <strong><?= (int) $w->occupied_beds; ?> / <?= (int) $w->total_beds; ?> beds</strong></div>
                                <small class="text-muted">Bed Rate: <?= q4i_clinic_money($w->daily_bed_rate); ?> / day</small>
                            </div></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Inpatient Admissions</h4>
                        <table class="table table-striped">
                            <thead><tr><th>Code / Patient</th><th>Ward &amp; Bed</th><th>Admitted</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($admissions as $a) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($a->admission_code); ?></strong><br><small><?= html_escape($a->patient_name); ?> (<?= html_escape($a->mrn); ?>)</small></td>
                                        <td><?= html_escape($a->ward_name); ?><br><span class="label label-info"><?= html_escape($a->bed_label); ?></span></td>
                                        <td><?= date('d M H:i', strtotime($a->admitted_at)); ?></td>
                                        <td><span class="label <?= $a->status === 'admitted' ? 'label-primary' : 'label-default'; ?>"><?= strtoupper($a->status); ?></span></td>
                                        <td>
                                            <?php if ($a->status === 'admitted') : ?>
                                                <?= form_open(admin_url('q4i_clinic/discharge_patient/' . (int) $a->id), ['class' => 'tw-flex tw-gap-1']); ?>
                                                    <input type="text" name="discharge_summary" class="form-control input-sm" placeholder="Discharge note">
                                                    <button type="submit" class="btn btn-success btn-xs">Discharge</button>
                                                <?= form_close(); ?>
                                            <?php else : ?>
                                                <small class="text-muted"><?= date('d M', strtotime($a->discharged_at)); ?></small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Admit Patient to Ward Bed</h4>
                        <?= form_open(admin_url('q4i_clinic/admit_patient')); ?>
                        <div class="form-group">
                            <label>Patient *</label>
                            <select name="patient_id" class="form-control selectpicker" data-live-search="true" required>
                                <?php foreach ($patients as $pt) : ?>
                                    <option value="<?= (int) $pt->id; ?>"><?= html_escape($pt->full_name . ' (' . $pt->mrn . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Ward *</label>
                            <select name="ward_id" class="form-control">
                                <?php foreach ($wards as $w) : ?>
                                    <option value="<?= (int) $w->id; ?>"><?= html_escape($w->name); ?> (<?= (int) ($w->total_beds - $w->occupied_beds); ?> beds free)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group"><label>Bed Label *</label><input type="text" name="bed_label" class="form-control" value="Bed 1" required></div>
                        <div class="form-group">
                            <label>Attending Doctor</label>
                            <select name="doctor_id" class="form-control">
                                <?php foreach ($doctors as $d) : ?>
                                    <option value="<?= (int) $d->id; ?>"><?= html_escape($d->full_name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Admit Patient</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
