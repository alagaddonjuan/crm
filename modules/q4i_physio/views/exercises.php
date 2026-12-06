<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_physio/partials/mode_banner', ['active_nav' => 'exercises']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-plus-circle text-info"></i> Add Exercise to HEP Library</h4>
                        <?= form_open(admin_url('q4i_physio/save_exercise')); ?>
                            <div class="form-group"><label>Exercise Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="form-group"><label>Body Region</label><input type="text" name="body_region" value="Knee" class="form-control"></div>
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>Sets</label><input type="number" name="default_sets" value="3" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Reps</label><input type="number" name="default_reps" value="12" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Hold (s)</label><input type="number" name="hold_seconds" value="5" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Patient Instructions</label><textarea name="instructions" rows="3" class="form-control"></textarea></div>
                            <div class="form-group"><label>Reference Video URL (Optional)</label><input type="url" name="video_url" class="form-control"></div>
                            <button type="submit" class="btn btn-info btn-block">Save Exercise</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Home Exercise Program (HEP) Library</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Exercise</th>
                                        <th>Region</th>
                                        <th>Dosage</th>
                                        <th>Instructions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($exercises as $ex) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($ex->name); ?></strong></td>
                                            <td><span class="label label-default"><?= html_escape($ex->body_region); ?></span></td>
                                            <td><?= (int) $ex->default_sets; ?>×<?= (int) $ex->default_reps; ?> (<?= (int) $ex->hold_seconds; ?>s hold)</td>
                                            <td class="small text-muted"><?= html_escape($ex->instructions); ?></td>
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
