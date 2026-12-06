<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'settings'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-1 tw-font-bold">1-Click Practice Operating Presets</h4>
                        <p class="text-muted tw-mb-3">Pick Solo Practice, Multi-Doctor Clinic + Pharmacy/Lab, or Full Hospital + HMO &amp; Wards.</p>
                        <div class="row">
                            <?php foreach ($presets as $key => $preset) :
                                $isCurrent = ($settings['active_preset'] === $key);
                            ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:2px solid <?= $isCurrent ? html_escape($preset['color']) : '#e2e8f0'; ?>;border-radius:10px;padding:16px;background:<?= $isCurrent ? '#eff6ff' : '#fff'; ?>;">
                                        <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;"><?= html_escape($preset['badge']); ?></span>
                                        <h5 class="tw-font-bold tw-mt-2 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                                        <p class="small text-muted" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                                        <?= form_open(admin_url('q4i_clinic/apply_preset')); ?>
                                            <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                            <button type="submit" class="btn btn-sm <?= $isCurrent ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                                <?= $isCurrent ? 'Currently Active' : _l('q4i_cln_apply_preset'); ?>
                                            </button>
                                        <?= form_close(); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Clinic Modules &amp; Billing Options</h4>
                        <?= form_open(admin_url('q4i_clinic/settings')); ?>
                        <div class="form-group">
                            <label>Practice Mode</label>
                            <select name="q4i_cln_practice_mode" class="form-control">
                                <option value="solo" <?= $settings['practice_mode'] === 'solo' ? 'selected' : ''; ?>>Solo Clinic / Specialist Room</option>
                                <option value="polyclinic" <?= $settings['practice_mode'] === 'polyclinic' ? 'selected' : ''; ?>>Polyclinic + Lab + Pharmacy</option>
                                <option value="hospital" <?= $settings['practice_mode'] === 'hospital' ? 'selected' : ''; ?>>Full Hospital + Wards + HMO Claims</option>
                            </select>
                        </div>
                        <div class="checkbox checkbox-primary"><input type="checkbox" id="q4i_cln_enable_pharmacy" name="q4i_cln_enable_pharmacy" value="1" <?= $settings['enable_pharmacy'] ? 'checked' : ''; ?>><label for="q4i_cln_enable_pharmacy">Enable E-Prescriptions &amp; Pharmacy Queue</label></div>
                        <div class="checkbox checkbox-primary"><input type="checkbox" id="q4i_cln_enable_lab" name="q4i_cln_enable_lab" value="1" <?= $settings['enable_lab'] ? 'checked' : ''; ?>><label for="q4i_cln_enable_lab">Enable In-House Lab &amp; Radiology Uploads</label></div>
                        <div class="checkbox checkbox-primary"><input type="checkbox" id="q4i_cln_enable_hmo" name="q4i_cln_enable_hmo" value="1" <?= $settings['enable_hmo'] ? 'checked' : ''; ?>><label for="q4i_cln_enable_hmo">Enable HMO / Insurance Split Billing &amp; Batch Claims</label></div>
                        <div class="checkbox checkbox-primary"><input type="checkbox" id="q4i_cln_enable_wards" name="q4i_cln_enable_wards" value="1" <?= $settings['enable_wards'] ? 'checked' : ''; ?>><label for="q4i_cln_enable_wards">Enable Inpatient Wards &amp; Bed Admissions</label></div>
                        <div class="checkbox checkbox-primary"><input type="checkbox" id="q4i_cln_enable_public_book" name="q4i_cln_enable_public_book" value="1" <?= $settings['enable_public_book'] ? 'checked' : ''; ?>><label for="q4i_cln_enable_public_book">Enable Public Appointment Portal (<code><?= html_escape(site_url('clinic')); ?></code>)</label></div>
                        <div class="form-group tw-mt-3">
                            <label>Dispensary Stock Mode</label>
                            <select name="q4i_cln_dispense_mode" class="form-control">
                                <option value="manual_rx" <?= $settings['dispense_mode'] === 'manual_rx' ? 'selected' : ''; ?>>Prescription Tracking Only (No Stock Deduction)</option>
                                <option value="warehouse_pharmacy" <?= $settings['dispense_mode'] === 'warehouse_pharmacy' ? 'selected' : ''; ?>>Auto-Deduct Warehouse Pharmacy Inventory on Dispense</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Clinic Settings</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Doctors &amp; Practitioners</h4>
                        <?= form_open(admin_url('q4i_clinic/save_doctor')); ?>
                        <div class="form-group"><label>Doctor Name *</label><input type="text" name="full_name" class="form-control" placeholder="Dr. Chika Okeke" required></div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Specialty</label><input type="text" name="specialty" class="form-control" value="General Practice"></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Consult Fee</label><input type="number" name="consultation_fee" class="form-control" value="15000"></div></div>
                        </div>
                        <button type="submit" class="btn btn-default btn-block">Add Practitioner</button>
                        <?= form_close(); ?>

                        <ul class="list-group tw-mt-3 tw-mb-0">
                            <?php foreach ($doctors as $dr) : ?>
                                <li class="list-group-item small"><strong><?= html_escape($dr->full_name); ?></strong> (<?= html_escape($dr->specialty); ?>) — <?= q4i_clinic_money($dr->consultation_fee); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
