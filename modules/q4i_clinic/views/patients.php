<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'patients'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <form method="get" class="form-inline tw-mb-4">
                            <input type="text" name="q" class="form-control input-sm" style="width:280px;" value="<?= html_escape($search); ?>" placeholder="Search by Name, MRN, or Phone...">
                            <button type="submit" class="btn btn-primary btn-sm">Search EMR</button>
                        </form>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>MRN</th><th>Patient Details</th><th>Blood / Genotype</th><th>HMO / Insurance</th><th>Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach ($patients as $pt) : ?>
                                        <tr>
                                            <td><code><?= html_escape($pt->mrn); ?></code></td>
                                            <td>
                                                <strong><?= html_escape($pt->full_name); ?></strong> (<?= ucfirst($pt->gender); ?>)<br>
                                                <small class="text-muted"><?= html_escape($pt->phone); ?></small>
                                            </td>
                                            <td class="small"><?= html_escape(($pt->blood_group ?: '-') . ' / ' . ($pt->genotype ?: '-')); ?></td>
                                            <td><?= $pt->hmo_name ? ('<span class="label label-info">' . html_escape($pt->hmo_name) . '</span><br><small>' . html_escape($pt->hmo_enrollee_id) . '</small>') : '<span class="text-muted small">Self-Pay</span>'; ?></td>
                                            <td><a href="<?= admin_url('q4i_clinic/patient_chart/' . (int) $pt->id); ?>" class="btn btn-primary btn-xs">Open EMR Chart</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Register New Patient (MRN)</h4>
                        <?= form_open(admin_url('q4i_clinic/save_patient')); ?>
                        <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Gender</label><select name="gender" class="form-control"><option value="female">Female</option><option value="male">Male</option></select></div></div>
                        </div>
                        <div class="row">
                            <div class="col-xs-4"><div class="form-group"><label>DOB</label><input type="date" name="date_of_birth" class="form-control"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>Blood Grp</label><input type="text" name="blood_group" class="form-control" placeholder="O+"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>Genotype</label><input type="text" name="genotype" class="form-control" placeholder="AA"></div></div>
                        </div>
                        <div class="form-group"><label>Known Allergies</label><input type="text" name="allergies" class="form-control" placeholder="e.g. Penicillin"></div>
                        <?php if ($settings['enable_hmo']) : ?>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>HMO Provider</label>
                                    <select name="hmo_id" class="form-control">
                                        <option value="0">Private / Self-Pay</option>
                                        <?php foreach ($hmos as $h) : ?>
                                            <option value="<?= (int) $h->id; ?>"><?= html_escape($h->name); ?> (<?= (float) $h->default_coverage_pct; ?>%)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-xs-6"><div class="form-group"><label>Enrollee ID</label><input type="text" name="hmo_enrollee_id" class="form-control"></div></div>
                        </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary btn-block">Create MRN &amp; Open Chart</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
