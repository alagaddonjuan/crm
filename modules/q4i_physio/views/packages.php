<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_physio/partials/mode_banner', ['active_nav' => 'packages']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-layer-group text-success"></i> Sell / Enroll Session Package</h4>
                        <?= form_open(admin_url('q4i_physio/enroll_package')); ?>
                            <div class="form-group">
                                <label>Patient *</label>
                                <select name="patient_id" class="selectpicker" data-width="100%" data-live-search="true" required>
                                    <?php foreach ($patients as $pt) : ?>
                                        <option value="<?= (int) $pt->id; ?>"><?= html_escape($pt->full_name); ?> (<?= html_escape($pt->patient_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Package Plan *</label>
                                <select name="package_id" class="form-control" required>
                                    <?php foreach ($package_plans as $pl) : ?>
                                        <option value="<?= (int) $pl->id; ?>"><?= html_escape($pl->name); ?> (<?= (int) $pl->session_count; ?> Sessions — <?= q4i_physio_money($pl->price); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Link to Active Rehab Case (Optional)</label>
                                <select name="case_id" class="form-control">
                                    <option value="0">-- Any Case --</option>
                                    <?php foreach ($cases as $c) : ?>
                                        <option value="<?= (int) $c->id; ?>"><?= html_escape($c->patient_name); ?> — <?= html_escape($c->title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if ($settings['enable_corporate']) : ?>
                                <div class="form-group">
                                    <label>Override Sponsor Coverage % (Optional)</label>
                                    <input type="number" step="0.1" min="0" max="100" name="override_coverage_pct" class="form-control" placeholder="Leave blank for patient HMO default">
                                </div>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-success btn-block">Enroll &amp; Generate Perfex Invoice</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <?php if ($settings['enable_corporate'] && !empty($sponsors)) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold"><i class="fa fa-building-shield text-primary"></i> Submit Sponsor / HMO Claim Batch</h4>
                        <?= form_open(admin_url('q4i_physio/submit_sponsor_batch')); ?>
                            <div class="form-group">
                                <label>Select HMO / Corporate Sponsor</label>
                                <select name="sponsor_id" class="form-control" required>
                                    <?php foreach ($sponsors as $sp) : ?>
                                        <option value="<?= (int) $sp->id; ?>"><?= html_escape($sp->name); ?> (<?= (float) $sp->default_coverage_pct; ?>%)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Create Consolidated Sponsor Invoice</button>
                        <?= form_close(); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Patient Session Package Ledger</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Enrollment</th>
                                        <th>Patient</th>
                                        <th>Session Credits</th>
                                        <th>Financial Split</th>
                                        <th>Payment Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($patient_packages)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No session package enrollments yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($patient_packages as $pp) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($pp->enrollment_code); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($pp->package_name); ?></small><br>
                                                <span class="label label-<?= $pp->status === 'active' ? 'success' : 'default'; ?>"><?= html_escape($pp->status); ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= admin_url('q4i_physio/patient_case/' . (int) $pp->patient_id); ?>"><?= html_escape($pp->patient_name); ?></a>
                                                <?php if (!empty($pp->sponsor_name)) : ?><br><small class="text-info"><?= html_escape($pp->sponsor_name); ?></small><?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= (int) $pp->sessions_remaining; ?></strong> remaining / <?= (int) $pp->sessions_total; ?>
                                                <div class="progress tw-mb-1" style="height:6px;margin-top:4px;">
                                                    <div class="progress-bar progress-bar-success" style="width:<?= (float) $pp->utilization_pct; ?>%"></div>
                                                </div>
                                                <small class="text-muted">Expires <?= html_escape($pp->expires_at); ?></small>
                                            </td>
                                            <td>
                                                Gross: <?= q4i_physio_money($pp->gross_amount); ?><br>
                                                Patient: <strong><?= q4i_physio_money($pp->patient_share_amount); ?></strong>
                                                <?php if ((float) $pp->sponsor_share_amount > 0) : ?>
                                                    <br><small class="text-primary">Sponsor: <?= q4i_physio_money($pp->sponsor_share_amount); ?> (<?= html_escape($pp->sponsor_claim_status); ?>)</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="label label-<?= $pp->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($pp->payment_status)); ?></span>
                                                <?php if ($pp->payment_status !== 'paid' && (float) $pp->patient_share_amount > (float) $pp->paid_amount) : ?>
                                                    <?php $bal = round((float) $pp->patient_share_amount - (float) $pp->paid_amount, 2); ?>
                                                    <?= form_open(admin_url('q4i_physio/record_package_payment'), ['style' => 'margin-top:6px;']); ?>
                                                        <input type="hidden" name="enrollment_id" value="<?= (int) $pp->id; ?>">
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" step="0.01" name="amount" value="<?= $bal; ?>" class="form-control">
                                                            <span class="input-group-btn"><button type="submit" class="btn btn-success">Pay</button></span>
                                                        </div>
                                                    <?= form_close(); ?>
                                                <?php endif; ?>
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
