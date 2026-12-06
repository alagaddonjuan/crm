<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_devagency/partials/mode_banner', ['active_nav' => 'projects']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-plus-circle text-primary"></i> New Web / Software Build</h4>
                        <?= form_open(admin_url('q4i_devagency/save_project')); ?>
                            <div class="form-group">
                                <label>Existing Agency Client (leave blank to add New)</label>
                                <select name="agency_client_id" class="selectpicker" data-width="100%" data-live-search="true">
                                    <option value="0">-- Register New Client Below --</option>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->company_name); ?> (<?= html_escape($cl->account_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>New Client Company</label><input type="text" name="company_name" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Project Title *</label><input type="text" name="title" class="form-control" placeholder="e.g., Corporate Website &amp; Booking Portal" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Stack</label><input type="text" name="tech_stack" value="Next.js / Laravel" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Contract Value</label><input type="number" step="0.01" name="contract_value" value="850000" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Staging URL</label><input type="url" name="staging_url" class="form-control" placeholder="https://staging.client.com"></div>
                            <div class="form-group"><label>Production URL</label><input type="url" name="production_url" class="form-control" placeholder="https://client.com"></div>
                            <button type="submit" class="btn btn-primary btn-block">Launch Project Workspace</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Client Software &amp; Web Projects</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Project &amp; Client</th>
                                        <th>Environments</th>
                                        <th>Contract</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($projects)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No web or software projects created yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($projects as $pr) : ?>
                                        <tr>
                                            <td><span class="label label-default"><?= html_escape($pr->project_code); ?></span></td>
                                            <td>
                                                <a href="<?= admin_url('q4i_devagency/project/' . (int) $pr->id); ?>"><strong><?= html_escape($pr->title); ?></strong></a><br>
                                                <small class="text-muted"><?= html_escape($pr->company_name); ?> · <?= html_escape($pr->tech_stack); ?></small>
                                            </td>
                                            <td class="small">
                                                <?php if (!empty($pr->staging_url)) : ?><a href="<?= html_escape($pr->staging_url); ?>" target="_blank" class="label label-info">Staging</a> <?php endif; ?>
                                                <?php if (!empty($pr->production_url)) : ?><a href="<?= html_escape($pr->production_url); ?>" target="_blank" class="label label-success">Live</a><?php endif; ?>
                                            </td>
                                            <td><?= q4i_devagency_money($pr->contract_value); ?></td>
                                            <td>
                                                <a href="<?= admin_url('q4i_devagency/project/' . (int) $pr->id); ?>" class="btn btn-primary btn-xs">Workspace</a>
                                                <a href="<?= site_url('agency/portal/' . $pr->portal_token); ?>" target="_blank" class="btn btn-default btn-xs">UAT Portal</a>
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
