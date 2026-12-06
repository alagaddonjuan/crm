<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_physio/partials/mode_banner', ['active_nav' => 'patients']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-top:3px solid #10B981;">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-3">
                            <div>
                                <h3 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= html_escape($patient->full_name); ?> <small class="text-muted">(<?= html_escape($patient->patient_code); ?>)</small></h3>
                                <p class="tw-mb-0 text-muted">
                                    <?= html_escape($patient->phone ?: 'No phone'); ?> · <?= html_escape($patient->occupation_sport ?: 'General Rehab'); ?>
                                    <?php if (!empty($patient->medical_precautions)) : ?>
                                        · <span class="text-danger"><strong>Flag:</strong> <?= html_escape($patient->medical_precautions); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($patient->sponsor_name)) : ?>
                                        · <span class="label label-info"><?= html_escape($patient->sponsor_name); ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="tw-flex tw-flex-wrap tw-gap-2 tw-items-center">
                                <?php if (!empty($patient->cases)) : ?>
                                    <form method="get" class="form-inline">
                                        <label class="small tw-mr-1">Active Case:</label>
                                        <select name="case_id" class="form-control input-sm" onchange="this.form.submit()">
                                            <?php foreach ($patient->cases as $c) : ?>
                                                <option value="<?= (int) $c->id; ?>" <?= ($patient->active_case && (int) $patient->active_case->id === (int) $c->id) ? 'selected' : ''; ?>>
                                                    <?= html_escape($c->case_code); ?> — <?= html_escape($c->title); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                <?php endif; ?>
                                <a href="<?= site_url('physio/portal/' . $patient->portal_token); ?>" target="_blank" class="btn btn-info btn-sm">
                                    <i class="fa fa-qrcode"></i> Patient HEP QR Portal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Left Column: Pain & ROM Progress + Session Logger + Active Packages -->
            <div class="col-md-7">
                <?php if ($patient->active_case) : ?>
                    <div class="panel_s">
                        <div class="panel-body">
                            <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                                <h4 class="tw-my-0 tw-font-bold">Pain VAS &amp; Joint ROM Progress — <?= html_escape($patient->active_case->title); ?></h4>
                                <span class="label label-primary">Target ROM: <?= (int) $patient->active_case->target_rom_deg; ?>°</span>
                            </div>
                            <p class="small text-muted tw-mb-2">
                                Region: <strong><?= html_escape($patient->active_case->body_region); ?></strong> ·
                                Baseline Pain: <strong><?= (int) $patient->active_case->baseline_pain_vas; ?>/10</strong> ·
                                Baseline ROM: <strong><?= (int) $patient->active_case->baseline_rom_deg; ?>°</strong>
                                <?php if (!empty($patient->active_case->rehab_goal)) : ?>
                                    · Goal: <?= html_escape($patient->active_case->rehab_goal); ?>
                                <?php endif; ?>
                            </p>
                            <?= q4i_physio_render_progress_svg($patient->sessions, (int) $patient->active_case->target_rom_deg); ?>
                        </div>
                    </div>

                    <div class="panel_s">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-stethoscope text-success"></i> Record Treatment Session (SOAP + ROM)</h4>
                            <?= form_open_multipart(admin_url('q4i_physio/record_session')); ?>
                                <input type="hidden" name="patient_id" value="<?= (int) $patient->id; ?>">
                                <input type="hidden" name="case_id" value="<?= (int) $patient->active_case->id; ?>">
                                <input type="hidden" name="appointment_id" value="<?= (int) $appointment_id; ?>">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Treating Physiotherapist *</label>
                                            <select name="therapist_id" class="form-control" required>
                                                <?php foreach ($therapists as $th) : ?>
                                                    <option value="<?= (int) $th->id; ?>"><?= html_escape($th->full_name); ?> (<?= q4i_physio_money($th->session_fee); ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Billing / Prepaid Session Package</label>
                                            <select name="patient_package_id" class="form-control">
                                                <option value="0">Pay-Per-Visit (Create Perfex Invoice)</option>
                                                <?php foreach ($patient->packages as $pk) : ?>
                                                    <?php if ($pk->status === 'active' && (int) $pk->sessions_remaining > 0) : ?>
                                                        <option value="<?= (int) $pk->id; ?>" selected>
                                                            Deduct from <?= html_escape($pk->package_name); ?> (<?= (int) $pk->sessions_remaining; ?> left)
                                                        </option>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3"><div class="form-group"><label>Pre-Pain VAS (0-10)</label><input type="number" name="pre_pain_vas" min="0" max="10" value="6" class="form-control" required></div></div>
                                    <div class="col-md-3"><div class="form-group"><label>Post-Pain VAS (0-10)</label><input type="number" name="post_pain_vas" min="0" max="10" value="3" class="form-control" required></div></div>
                                    <div class="col-md-3"><div class="form-group"><label>Measured ROM (°)</label><input type="number" name="measured_rom_deg" min="0" value="100" class="form-control" required></div></div>
                                    <div class="col-md-3"><div class="form-group"><label>Strength (MMT)</label><input type="text" name="muscle_strength_grade" value="4/5" class="form-control"></div></div>
                                </div>

                                <?php if ($settings['enable_modalities'] && !empty($modalities)) : ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Equipment Modality Used</label>
                                            <select name="modality_id" class="form-control">
                                                <option value="0">-- None / Manual Therapy --</option>
                                                <?php foreach ($modalities as $m) : ?>
                                                    <option value="<?= (int) $m->id; ?>"><?= html_escape($m->name); ?> (+<?= q4i_physio_money($m->surcharge_fee); ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group"><label>Interventions / Modalities Applied</label><input type="text" name="treatment_modalities" class="form-control" placeholder="Manual mobilization, Dry needling, TENS 20m"></div>
                                    </div>
                                </div>
                                <?php else : ?>
                                    <div class="form-group"><label>Interventions / Modalities Applied</label><input type="text" name="treatment_modalities" class="form-control" placeholder="Joint mobilization, Myofascial release, Stretch"></div>
                                <?php endif; ?>

                                <div class="row">
                                    <div class="col-md-6"><div class="form-group"><label>Subjective Notes</label><textarea name="subjective_notes" rows="2" class="form-control"></textarea></div></div>
                                    <div class="col-md-6"><div class="form-group"><label>Objective / Assessment Findings</label><textarea name="objective_notes" rows="2" class="form-control"></textarea></div></div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6"><div class="form-group"><label>Next Visit Plan</label><input type="text" name="plan_notes" class="form-control"></div></div>
                                    <div class="col-md-6"><div class="form-group"><label>Attach X-Ray / Gait PDF or Photo (Optional)</label><input type="file" name="assessment_file" class="form-control"></div></div>
                                </div>
                                <button type="submit" class="btn btn-success">Save Session &amp; Update ROM Curve</button>
                            <?= form_close(); ?>
                        </div>
                    </div>

                    <div class="panel_s">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Session History (<?= count($patient->sessions); ?>)</h4>
                            <div class="table-responsive">
                                <table class="table table-condensed table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date / Code</th>
                                            <th>VAS (Pre → Post)</th>
                                            <th>ROM / MMT</th>
                                            <th>Notes &amp; Billing</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($patient->sessions)) : ?>
                                            <tr><td colspan="4" class="text-center text-muted">No sessions recorded for this rehab case yet.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach (array_reverse($patient->sessions) as $s) : ?>
                                            <tr>
                                                <td><strong><?= html_escape(substr($s->session_date, 0, 10)); ?></strong><br><small class="text-muted"><?= html_escape($s->session_code); ?></small></td>
                                                <td><?= (int) $s->pre_pain_vas; ?>/10 → <strong class="text-success"><?= (int) $s->post_pain_vas; ?>/10</strong></td>
                                                <td><strong><?= (int) $s->measured_rom_deg; ?>°</strong><br><small><?= html_escape($s->muscle_strength_grade); ?></small></td>
                                                <td>
                                                    <?= html_escape($s->treatment_modalities ?: $s->objective_notes); ?>
                                                    <?php if ($s->package_deducted) : ?>
                                                        <br><span class="label label-primary">Package Credit Deducted</span>
                                                    <?php else : ?>
                                                        <br><span class="label label-default"><?= html_escape($s->payment_status); ?> (<?= q4i_physio_money($s->session_fee); ?>)</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($s->attachment_url)) : ?>
                                                        <a href="<?= html_escape($s->attachment_url); ?>" target="_blank" class="btn btn-default btn-xs">View File</a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="alert alert-info">Open a Rehab Case on the right to start charting Pain VAS, Joint ROM progress, and treatment sessions.</div>
                <?php endif; ?>
            </div>

            <!-- Right Column: HEP Prescription, Package Credits, New Rehab Case & Home Compliance -->
            <div class="col-md-5">
                <?php if ($settings['enable_hep'] && $patient->active_case) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold"><i class="fa fa-dumbbell text-info"></i> Home Exercise Program (HEP)</h4>
                        <?php if (!empty($patient->hep_exercises)) : ?>
                            <ul class="list-group tw-mb-3">
                                <?php foreach ($patient->hep_exercises as $he) : ?>
                                    <li class="list-group-item">
                                        <div class="tw-flex tw-justify-between tw-items-start">
                                            <div>
                                                <strong><?= html_escape($he->exercise_name); ?></strong>
                                                <div class="small text-muted"><?= (int) $he->sets; ?> sets × <?= (int) $he->reps; ?> reps (<?= (int) $he->hold_seconds; ?>s hold) · <?= html_escape($he->frequency_text); ?></div>
                                                <?php if (!empty($he->therapist_cue)) : ?><div class="small text-info"><?= html_escape($he->therapist_cue); ?></div><?php endif; ?>
                                            </div>
                                            <a href="<?= admin_url('q4i_physio/remove_case_exercise/' . (int) $he->id . '/' . (int) $patient->id . '/' . (int) $patient->active_case->id); ?>" class="text-danger small">Remove</a>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?= form_open(admin_url('q4i_physio/assign_exercise')); ?>
                            <input type="hidden" name="patient_id" value="<?= (int) $patient->id; ?>">
                            <input type="hidden" name="case_id" value="<?= (int) $patient->active_case->id; ?>">
                            <div class="form-group">
                                <label>Assign Exercise</label>
                                <select name="exercise_id" class="form-control" required>
                                    <?php foreach ($exercises as $ex) : ?>
                                        <option value="<?= (int) $ex->id; ?>"><?= html_escape($ex->name); ?> (<?= html_escape($ex->body_region); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>Sets</label><input type="number" name="sets" value="3" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Reps</label><input type="number" name="reps" value="10" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Hold (s)</label><input type="number" name="hold_seconds" value="5" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Frequency</label><input type="text" name="frequency_text" value="Twice daily" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Therapist Cue</label><input type="text" name="therapist_cue" placeholder="Stop if sharp pain" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-info btn-sm btn-block">Add Exercise to Patient Portal</button>
                        <?= form_close(); ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($settings['enable_packages']) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold"><i class="fa fa-layer-group text-primary"></i> Session Packages &amp; Balance</h4>
                        <?php foreach ($patient->packages as $pk) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:6px;padding:10px;margin-bottom:8px;">
                                <div class="tw-flex tw-justify-between">
                                    <strong><?= html_escape($pk->package_name); ?></strong>
                                    <span class="label label-<?= $pk->status === 'active' ? 'success' : 'default'; ?>"><?= (int) $pk->sessions_remaining; ?> / <?= (int) $pk->sessions_total; ?> left</span>
                                </div>
                                <div class="small text-muted">Code: <?= html_escape($pk->enrollment_code); ?> · Payment: <?= html_escape($pk->payment_status); ?> · Expires <?= html_escape($pk->expires_at); ?></div>
                            </div>
                        <?php endforeach; ?>

                        <?= form_open(admin_url('q4i_physio/enroll_package')); ?>
                            <input type="hidden" name="patient_id" value="<?= (int) $patient->id; ?>">
                            <input type="hidden" name="case_id" value="<?= $patient->active_case ? (int) $patient->active_case->id : 0; ?>">
                            <input type="hidden" name="return_to_case" value="1">
                            <div class="input-group">
                                <select name="package_id" class="form-control input-sm">
                                    <?php foreach ($package_plans as $pl) : ?>
                                        <option value="<?= (int) $pl->id; ?>"><?= html_escape($pl->name); ?> (<?= (int) $pl->session_count; ?>x · <?= q4i_physio_money($pl->price); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-primary btn-sm">Enroll Pack</button>
                                </span>
                            </div>
                        <?= form_close(); ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold"><i class="fa fa-mobile-screen text-success"></i> Patient Home Logs (<?= count($patient->home_logs); ?>)</h4>
                        <?php if (empty($patient->home_logs)) : ?>
                            <p class="small text-muted">No home exercise check-ins submitted yet.</p>
                        <?php else : ?>
                            <?php foreach ($patient->home_logs as $hl) : ?>
                                <div class="small tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                    <strong><?= html_escape(substr($hl->logged_at, 0, 16)); ?></strong> — Home Pain VAS: <strong><?= (int) $hl->home_pain_vas; ?>/10</strong> · Exercises Done: <?= (int) $hl->exercises_completed; ?>
                                    <?php if (!empty($hl->patient_feedback)) : ?><div class="text-muted"><?= html_escape($hl->patient_feedback); ?></div><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold">Open New Rehab Case</h4>
                        <?= form_open(admin_url('q4i_physio/create_case')); ?>
                            <input type="hidden" name="patient_id" value="<?= (int) $patient->id; ?>">
                            <div class="form-group"><label>Diagnosis / Episode *</label><input type="text" name="title" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Body Region</label><input type="text" name="body_region" value="Shoulder" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Target ROM (°)</label><input type="number" name="target_rom_deg" value="150" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-default btn-sm btn-block">Create Rehab Case</button>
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
