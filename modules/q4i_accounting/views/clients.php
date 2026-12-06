<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'clients']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-building text-info"></i> Onboard Client Entity</h4>
                        <?= form_open(admin_url('q4i_accounting/save_client')); ?>
                            <div class="form-group"><label>Registered Entity Name *</label><input type="text" name="entity_name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>FIRS / JTB TIN</label><input type="text" name="tin_number" class="form-control" placeholder="12345678-0001"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>CAC RC / BN No</label><input type="text" name="rc_number" class="form-control" placeholder="RC-1029384"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Turnover Tier</label>
                                        <select name="turnover_tier" class="form-control">
                                            <option value="small">Small (&le; ₦25M CIT Exempt)</option>
                                            <option value="medium" selected>Medium (₦25M–₦100M / 20%)</option>
                                            <option value="large">Large (&gt; ₦100M / 30%)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6"><div class="form-group"><label>Tax Office</label><input type="text" name="tax_office" value="FIRS MSTO Victoria Island" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Contact Name</label><input type="text" name="contact_name" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Save Entity &amp; Generate Tax Portal</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Registered Tax &amp; Audit Entities</h4>
                            <form method="get" class="form-inline">
                                <input type="text" name="q" class="form-control input-sm" value="<?= html_escape($search); ?>" placeholder="Search entity, TIN, ENT code...">
                                <button type="submit" class="btn btn-default btn-sm">Search</button>
                            </form>
                        </div>
                        <table class="table table-striped">
                            <thead>
                                <tr><th>Entity</th><th>TIN / CAC</th><th>Tax Office</th><th>Portal</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($clients)) : ?>
                                    <tr><td colspan="4" class="text-center text-muted">No corporate/SME tax entities onboarded yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($clients as $cl) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($cl->entity_name); ?></strong><br><small class="text-muted"><?= html_escape($cl->entity_code); ?></small></td>
                                        <td>TIN: <code><?= html_escape($cl->tin_number ?: '-'); ?></code><br><small>RC: <?= html_escape($cl->rc_number ?: '-'); ?></small></td>
                                        <td><?= html_escape($cl->tax_office); ?><br><small class="text-muted"><?= html_escape(ucfirst($cl->turnover_tier)); ?> Tier</small></td>
                                        <td><a href="<?= site_url('tax/portal/' . $cl->portal_token); ?>" target="_blank" class="btn btn-info btn-xs"><i class="fa fa-qrcode"></i> PBC &amp; Tax Portal</a></td>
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
