<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_physio/partials/mode_banner', ['active_nav' => 'patients']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-user-plus text-success"></i> New Patient &amp; Injury Intake</h4>
                        <?= form_open(admin_url('q4i_physio/save_patient')); ?>
                            <div class="form-group"><label>Patient Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Email</label><input type="email" name="email" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Occupation / Sport</label><input type="text" name="occupation_sport" class="form-control" placeholder="e.g., Footballer, Banker"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Precautions / Flags</label><input type="text" name="medical_precautions" class="form-control" placeholder="e.g., Pacemaker, Post-op"></div></div>
                            </div>
                            <?php if ($settings['enable_corporate']) : ?>
                            <div class="row">
                                <div class="col-md-7">
                                    <div class="form-group">
                                        <label>HMO / Corporate Sponsor</label>
                                        <select name="sponsor_id" class="form-control">
                                            <option value="0">Self-Pay</option>
                                            <?php foreach ($sponsors as $sp) : ?>
                                                <option value="<?= (int) $sp->id; ?>"><?= html_escape($sp->name); ?> (<?= (float) $sp->default_coverage_pct; ?>%)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-5"><div class="form-group"><label>Member ID</label><input type="text" name="sponsor_member_id" class="form-control"></div></div>
                            </div>
                            <?php endif; ?>

                            <hr class="tw-my-3">
                            <h5 class="tw-font-bold tw-mt-0">Open Initial Rehab Case</h5>
                            <div class="form-group"><label>Injury / Diagnosis Title</label><input type="text" name="case_title" class="form-control" placeholder="e.g., Right Knee ACL Post-Op Rehab"></div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Body Region</label>
                                        <select name="body_region" class="form-control">
                                            <?php foreach (['Lumbar Spine', 'Cervical Spine', 'Knee', 'Shoulder', 'Ankle / Foot', 'Hip / Pelvis', 'Neuro / Stroke', 'Sports General'] as $reg) : ?>
                                                <option value="<?= html_escape($reg); ?>"><?= html_escape($reg); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Lead Therapist</label>
                                        <select name="therapist_id" class="form-control">
                                            <?php foreach ($therapists as $th) : ?>
                                                <option value="<?= (int) $th->id; ?>"><?= html_escape($th->full_name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>Pain VAS (0-10)</label><input type="number" name="baseline_pain_vas" min="0" max="10" value="6" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Baseline ROM (°)</label><input type="number" name="baseline_rom_deg" min="0" value="75" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Target ROM (°)</label><input type="number" name="target_rom_deg" min="0" value="130" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Functional Goal</label><input type="text" name="rehab_goal" class="form-control" placeholder="Pain-free jogging within 8 weeks"></div>
                            <button type="submit" class="btn btn-success btn-block">Save Patient &amp; Open Rehab Chart</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Physio Patient Directory</h4>
                            <form method="get" class="form-inline">
                                <input type="text" name="q" class="form-control input-sm" value="<?= html_escape($search); ?>" placeholder="Search name, PHY code, phone...">
                                <button type="submit" class="btn btn-default btn-sm">Search</button>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Patient</th>
                                        <th>Occupation / Precautions</th>
                                        <th>Sponsor</th>
                                        <th>Chart &amp; QR Portal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($patients)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No patients registered yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($patients as $pt) : ?>
                                        <tr>
                                            <td><span class="label label-default"><?= html_escape($pt->patient_code); ?></span></td>
                                            <td>
                                                <strong><?= html_escape($pt->full_name); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($pt->phone ?: $pt->email); ?></small>
                                            </td>
                                            <td>
                                                <?= html_escape($pt->occupation_sport ?: '-'); ?>
                                                <?php if (!empty($pt->medical_precautions)) : ?>
                                                    <br><span class="text-danger small"><i class="fa fa-triangle-exclamation"></i> <?= html_escape($pt->medical_precautions); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= html_escape($pt->sponsor_name ?: 'Self-Pay'); ?></td>
                                            <td>
                                                <a href="<?= admin_url('q4i_physio/patient_case/' . (int) $pt->id); ?>" class="btn btn-success btn-xs">
                                                    <i class="fa fa-chart-line"></i> Open Case &amp; ROM
                                                </a>
                                                <a href="<?= site_url('physio/portal/' . $pt->portal_token); ?>" target="_blank" class="btn btn-default btn-xs" title="Patient HEP QR Portal">
                                                    <i class="fa fa-qrcode"></i> Portal
                                                </a>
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
