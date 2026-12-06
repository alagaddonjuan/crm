<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_beauty/partials/mode_banner', ['active_nav' => 'clients']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-user-plus text-primary"></i> Register Beauty Client</h4>
                        <?= form_open(admin_url('q4i_beauty/save_client')); ?>
                            <div class="form-group"><label>Client Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Email</label><input type="email" name="email" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Hair / Skin Type</label><input type="text" name="skin_hair_type" class="form-control" placeholder="e.g., 4C Low Porosity / Oily Skin"></div>
                            <div class="form-group"><label>Allergies &amp; Patch Test Flags</label><textarea name="allergies_sensitivities" rows="2" class="form-control" placeholder="e.g., Sensitive to lash glue fumes or peroxide"></textarea></div>
                            <button type="submit" class="btn btn-primary btn-block">Save Beauty Client</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">VIP Client Directory &amp; Loyalty Points</h4>
                            <form method="get" class="form-inline">
                                <input type="text" name="q" class="form-control input-sm" value="<?= html_escape($search); ?>" placeholder="Search name, BTY code, phone...">
                                <button type="submit" class="btn btn-default btn-sm">Search</button>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>VIP Code</th>
                                        <th>Client</th>
                                        <th>Skin / Hair Profile</th>
                                        <th>Loyalty Points</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($clients)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No beauty clients registered yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($clients as $cl) : ?>
                                        <tr>
                                            <td><span class="label label-default"><?= html_escape($cl->beauty_code); ?></span></td>
                                            <td>
                                                <strong><?= html_escape($cl->full_name); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($cl->phone ?: $cl->email); ?></small>
                                            </td>
                                            <td>
                                                <?= html_escape($cl->skin_hair_type ?: '-'); ?>
                                                <?php if (!empty($cl->allergies_sensitivities)) : ?>
                                                    <br><span class="text-danger small"><i class="fa fa-triangle-exclamation"></i> <?= html_escape($cl->allergies_sensitivities); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="label label-success"><?= (int) $cl->loyalty_points; ?> pts</span></td>
                                            <td>
                                                <a href="<?= admin_url('q4i_beauty/client_profile/' . (int) $cl->id); ?>" class="btn btn-primary btn-xs">Formulas &amp; Profile</a>
                                                <a href="<?= site_url('beauty/pass/' . $cl->portal_token); ?>" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-qrcode"></i> VIP Pass</a>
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
