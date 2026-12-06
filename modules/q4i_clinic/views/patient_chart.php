<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'patients'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- Patient Profile Banner -->
            <div class="col-md-12 tw-mb-4">
                <div class="panel_s tw-mb-0" style="border-left:5px solid #0878F8;">
                    <div class="panel-body tw-flex tw-flex-wrap tw-justify-between tw-items-center">
                        <div>
                            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= html_escape($patient->full_name); ?> <span class="label label-primary"><?= html_escape($patient->mrn); ?></span></h4>
                            <div class="small text-muted">
                                Gender: <strong><?= ucfirst($patient->gender); ?></strong> &middot;
                                Blood/Genotype: <strong><?= html_escape(($patient->blood_group ?: '-') . '/' . ($patient->genotype ?: '-')); ?></strong> &middot;
                                Allergies: <strong class="text-danger"><?= html_escape($patient->allergies ?: 'None reported'); ?></strong> &middot;
                                HMO: <strong><?= html_escape($patient->hmo_name ?: 'Self-Pay'); ?></strong>
                            </div>
                        </div>
                        <a href="<?= admin_url('q4i_clinic/patients'); ?>" class="btn btn-default btn-xs">Back to Patients</a>
                    </div>
                </div>
            </div>

            <!-- LEFT: New Clinical Encounter (Vitals + SOAP + Rx + Lab + Auto-Bill) -->
            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Record Vitals, Consultation (SOAP), Prescriptions &amp; Lab</h4>
                        <?= form_open(admin_url('q4i_clinic/save_encounter')); ?>
                        <input type="hidden" name="patient_id" value="<?= (int) $patient->id; ?>">
                        <input type="hidden" name="appointment_id" value="<?= (int) $appointment_id; ?>">

                        <div class="form-group">
                            <label>Attending Doctor / Practitioner *</label>
                            <select name="doctor_id" class="form-control">
                                <?php foreach ($doctors as $dr) : ?>
                                    <option value="<?= (int) $dr->id; ?>"><?= html_escape($dr->full_name); ?> (<?= html_escape($dr->specialty); ?> · <?= q4i_clinic_money($dr->consultation_fee); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Triage Vitals -->
                        <div class="row">
                            <div class="col-xs-2"><div class="form-group"><label class="small">Temp (°C)</label><input type="text" name="temp_c" class="form-control input-sm" placeholder="36.8"></div></div>
                            <div class="col-xs-2"><div class="form-group"><label class="small">BP Sys</label><input type="number" name="bp_systolic" class="form-control input-sm" placeholder="120"></div></div>
                            <div class="col-xs-2"><div class="form-group"><label class="small">BP Dia</label><input type="number" name="bp_diastolic" class="form-control input-sm" placeholder="80"></div></div>
                            <div class="col-xs-2"><div class="form-group"><label class="small">Pulse</label><input type="number" name="pulse_bpm" class="form-control input-sm" placeholder="76"></div></div>
                            <div class="col-xs-2"><div class="form-group"><label class="small">Wt (kg)</label><input type="text" name="weight_kg" class="form-control input-sm" placeholder="72"></div></div>
                            <div class="col-xs-2"><div class="form-group"><label class="small">SpO2 %</label><input type="text" name="spo2_pct" class="form-control input-sm" placeholder="98"></div></div>
                        </div>

                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label>Subjective (Symptoms &amp; History)</label><textarea name="subjective_notes" class="form-control" rows="2"></textarea></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Objective (Physical Exam)</label><textarea name="objective_notes" class="form-control" rows="2"></textarea></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label>Assessment / Diagnosis *</label><textarea name="assessment_diagnosis" class="form-control" rows="2" required></textarea></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Plan / Follow-up Notes</label><textarea name="plan_notes" class="form-control" rows="2"></textarea></div></div>
                        </div>

                        <?php if ($settings['enable_pharmacy']) : ?>
                        <hr>
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                            <h5 class="tw-my-0 tw-font-bold">E-Prescriptions (Rx)</h5>
                            <button type="button" class="btn btn-default btn-xs" onclick="q4iAddRxRow()">+ Add Drug</button>
                        </div>
                        <div id="q4iRxRows"></div>
                        <?php endif; ?>

                        <?php if ($settings['enable_lab']) : ?>
                        <hr>
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                            <h5 class="tw-my-0 tw-font-bold">Lab &amp; Imaging Orders</h5>
                            <button type="button" class="btn btn-default btn-xs" onclick="q4iAddLabRow()">+ Add Test / Scan</button>
                        </div>
                        <div id="q4iLabRows"></div>
                        <?php endif; ?>

                        <hr>
                        <div class="row tw-items-center">
                            <div class="col-sm-6">
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="q4i_cln_autobill" name="auto_generate_bill" value="1" checked>
                                    <label for="q4i_cln_autobill">Auto-generate Visit Bill &amp; HMO Split Invoice</label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <?php if ($settings['enable_hmo'] && (int) $patient->hmo_id > 0) : ?>
                                    <input type="text" name="hmo_auth_code" class="form-control input-sm" placeholder="HMO Auth Code (Optional)">
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block tw-mt-3"><i class="fa fa-save"></i> Save Consultation &amp; Orders</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Encounter History, Labs, Rx & Bills -->
            <div class="col-md-5">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Past Consultations &amp; Diagnoses</h4>
                        <?php if (empty($patient->encounters)) : ?>
                            <p class="text-muted small">No prior clinical visits recorded.</p>
                        <?php else : foreach ($patient->encounters as $e) : ?>
                            <div class="tw-p-2 tw-mb-2" style="border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;">
                                <div class="tw-flex tw-justify-between small">
                                    <strong><?= html_escape($e->encounter_code); ?></strong>
                                    <span class="text-muted"><?= date('d M Y', strtotime($e->visit_date)); ?></span>
                                </div>
                                <div class="small"><strong>Dx:</strong> <?= html_escape($e->assessment_diagnosis); ?></div>
                                <?php if ($e->bp_systolic) : ?>
                                    <div class="small text-muted">Vitals: <?= html_escape($e->temp_c); ?>°C · BP <?= (int) $e->bp_systolic; ?>/<?= (int) $e->bp_diastolic; ?> · Pulse <?= (int) $e->pulse_bpm; ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Patient Lab Reports &amp; Visit Bills</h4>
                        <?php foreach ($patient->lab_orders as $lo) : ?>
                            <div class="small tw-py-1" style="border-bottom:1px solid #f1f5f9;">
                                <strong><?= html_escape($lo->test_name); ?></strong> — <span class="label label-info"><?= strtoupper($lo->status); ?></span>
                                <?php if ($lo->result_summary) : ?><div><?= html_escape($lo->result_summary); ?></div><?php endif; ?>
                                <?php if (!empty($lo->result_file_url)) : ?><a href="<?= html_escape($lo->result_file_url); ?>" target="_blank">Download Lab PDF/Image</a><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php foreach ($patient->bills as $b) : ?>
                            <div class="small tw-py-2" style="border-bottom:1px solid #f1f5f9;">
                                <strong><?= html_escape($b->bill_number); ?></strong>: Gross <?= q4i_clinic_money($b->gross_total); ?>
                                (Patient: <?= q4i_clinic_money($b->patient_share_amount); ?> · HMO: <?= q4i_clinic_money($b->hmo_share_amount); ?>)
                                <span class="label <?= $b->patient_payment_status === 'paid' ? 'label-success' : 'label-warning'; ?> pull-right"><?= strtoupper($b->patient_payment_status); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
const Q4I_WH_DRUGS = <?= json_encode($warehouse_drugs); ?>;
function q4iAddRxRow() {
    let whSelect = '<select name="rx_warehouse_item_id[]" class="form-control input-sm" onchange="q4iFillDrug(this)"><option value="0">-- Free Text / Select Drug --</option>';
    Q4I_WH_DRUGS.forEach(d => {
        whSelect += '<option value="' + d.id + '" data-name="' + $('<div>').text(d.description).html() + '" data-rate="' + (d.rate || 0) + '">' + $('<div>').text(d.description).html() + '</option>';
    });
    whSelect += '</select>';
    const html = '<div class="row tw-mb-2 q4i-rx-row">' +
        '<div class="col-xs-12 tw-mb-1">' + whSelect + '</div>' +
        '<div class="col-xs-4"><input type="text" name="rx_drug_name[]" class="form-control input-sm q4i-drug-name" placeholder="Drug Name"></div>' +
        '<div class="col-xs-3"><input type="text" name="rx_dosage[]" class="form-control input-sm" placeholder="500mg BD x5d"></div>' +
        '<div class="col-xs-2"><input type="number" min="1" name="rx_qty[]" class="form-control input-sm" value="1"></div>' +
        '<div class="col-xs-2"><input type="number" step="50" name="rx_unit_price[]" class="form-control input-sm q4i-drug-rate" value="0" placeholder="Price"></div>' +
        '<div class="col-xs-1"><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest(\'.q4i-rx-row\').remove()">&times;</button></div>' +
        '</div>';
    $('#q4iRxRows').append(html);
}
function q4iFillDrug(sel) {
    const $opt = $(sel).find('option:selected');
    const $row = $(sel).closest('.q4i-rx-row');
    if ($opt.val() !== '0') {
        $row.find('.q4i-drug-name').val($opt.data('name'));
        $row.find('.q4i-drug-rate').val($opt.data('rate'));
    }
}
function q4iAddLabRow() {
    const html = '<div class="row tw-mb-2 q4i-lab-row">' +
        '<div class="col-xs-5"><input type="text" name="lab_test_name[]" class="form-control input-sm" placeholder="e.g. Malaria RDT / FBC"></div>' +
        '<div class="col-xs-3"><select name="lab_category[]" class="form-control input-sm"><option value="Laboratory">Laboratory</option><option value="Radiology">Radiology</option><option value="Screening">Screening</option></select></div>' +
        '<div class="col-xs-3"><input type="number" step="100" name="lab_price[]" class="form-control input-sm" value="5000" placeholder="Price"></div>' +
        '<div class="col-xs-1"><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest(\'.q4i-lab-row\').remove()">&times;</button></div>' +
        '</div>';
    $('#q4iLabRows').append(html);
}
</script>
