<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_physio/partials/mode_banner', ['active_nav' => 'modalities']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-wave-square text-primary"></i> Add Equipment / Modality Bay</h4>
                        <?= form_open(admin_url('q4i_physio/save_modality')); ?>
                            <div class="form-group"><label>Equipment / Bay Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Bay Code *</label><input type="text" name="bay_code" class="form-control" placeholder="ESWT-02" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Category</label><input type="text" name="category" value="Electrotherapy" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Per-Session Surcharge Fee</label><input type="number" step="0.01" name="surcharge_fee" value="5000" class="form-control"></div>
                            <button type="submit" class="btn btn-primary btn-block">Add Modality Bay</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Rehab Equipment &amp; Modality Bays</h4>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Unit / Bay</th>
                                    <th>Category</th>
                                    <th>Surcharge</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($modalities as $m) : ?>
                                    <tr>
                                        <td><span class="label label-info"><?= html_escape($m->bay_code); ?></span></td>
                                        <td><strong><?= html_escape($m->name); ?></strong></td>
                                        <td><?= html_escape($m->category); ?></td>
                                        <td><?= q4i_physio_money($m->surcharge_fee); ?></td>
                                        <td><span class="label label-success"><?= html_escape($m->status); ?></span></td>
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
<?php init_tail(); ?>
</body>
</html>
