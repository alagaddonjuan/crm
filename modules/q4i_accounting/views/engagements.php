<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'engagements']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-folder-plus text-primary"></i> Open Audit / Advisory Engagement</h4>
                        <?= form_open(admin_url('q4i_accounting/create_engagement')); ?>
                            <div class="form-group">
                                <label>Client Entity *</label>
                                <select name="acc_client_id" class="form-control" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->entity_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Engagement Title *</label><input type="text" name="title" placeholder="FY <?= date('Y'); ?> Statutory Financial Audit" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Type</label><input type="text" name="engagement_type" value="Statutory Audit" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Fiscal Year</label><input type="text" name="fiscal_year" value="<?= date('Y'); ?>" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Engagement Partner</label><input type="text" name="lead_partner" value="Managing Partner FCA" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Fee Amount</label><input type="number" step="0.01" name="fee_amount" value="750000" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Create Engagement &amp; Invoice</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Audit &amp; Assurance Engagements</h4>
                        <table class="table table-striped">
                            <thead>
                                <tr><th>Code / Title</th><th>Client Entity</th><th>Partner</th><th>Fee / Paid</th><th>Workpapers</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($engagements)) : ?>
                                    <tr><td colspan="5" class="text-center text-muted">No engagements opened yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($engagements as $e) : ?>
                                    <tr>
                                        <td><a href="<?= admin_url('q4i_accounting/engagement/' . (int) $e->id); ?>"><strong><?= html_escape($e->title); ?></strong></a><br><small class="text-muted"><?= html_escape($e->engagement_code); ?></small></td>
                                        <td><?= html_escape($e->entity_name); ?></td>
                                        <td><?= html_escape($e->lead_partner); ?></td>
                                        <td><?= q4i_accounting_money($e->fee_amount); ?><br><span class="label label-<?= $e->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape($e->payment_status); ?></span></td>
                                        <td><a href="<?= admin_url('q4i_accounting/engagement/' . (int) $e->id); ?>" class="btn btn-primary btn-xs">Workpapers &amp; PBC</a></td>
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
