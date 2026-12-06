<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'pharmacy_lab'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <?php if ($settings['enable_pharmacy']) : ?>
            <div class="col-md-6">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Pharmacy E-Prescriptions Queue</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Patient</th><th>Medication</th><th>Qty</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $rx) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($rx->patient_name); ?></strong><br><small class="text-muted"><?= html_escape($rx->mrn); ?></small></td>
                                            <td><strong><?= html_escape($rx->drug_name); ?></strong><br><small class="text-muted"><?= html_escape($rx->dosage); ?></small></td>
                                            <td><?= (int) $rx->qty; ?></td>
                                            <td>
                                                <?php if ((int) $rx->dispensed === 1) : ?>
                                                    <span class="label label-success">Dispensed</span>
                                                <?php else : ?>
                                                    <a href="<?= admin_url('q4i_clinic/dispense_rx/' . (int) $rx->id); ?>" class="btn btn-primary btn-xs">
                                                        Dispense<?= $warehouse_ready && (int) $rx->warehouse_item_id > 0 ? ' &amp; Deduct Stock' : ''; ?>
                                                    </a>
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
            <?php endif; ?>

            <?php if ($settings['enable_lab']) : ?>
            <div class="col-md-6">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Laboratory &amp; Radiology Requests</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Patient</th><th>Test / Scan</th><th>Results</th></tr></thead>
                                <tbody>
                                    <?php foreach ($lab_orders as $lo) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($lo->patient_name); ?></strong><br><small class="text-muted"><?= html_escape($lo->mrn); ?></small></td>
                                            <td><strong><?= html_escape($lo->test_name); ?></strong><br><span class="label label-info"><?= strtoupper($lo->status); ?></span></td>
                                            <td>
                                                <?php if ($lo->status === 'completed') : ?>
                                                    <div class="small"><?= html_escape($lo->result_summary); ?></div>
                                                    <?php if (!empty($lo->result_file_url)) : ?><a href="<?= html_escape($lo->result_file_url); ?>" target="_blank" class="small">View File</a><?php endif; ?>
                                                <?php else : ?>
                                                    <?= form_open_multipart(admin_url('q4i_clinic/complete_lab/' . (int) $lo->id)); ?>
                                                        <input type="text" name="result_summary" class="form-control input-sm tw-mb-1" placeholder="Result summary..." required>
                                                        <input type="file" name="result_file" class="form-control input-sm tw-mb-1">
                                                        <button type="submit" class="btn btn-success btn-xs">Post Result</button>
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
            <?php endif; ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
