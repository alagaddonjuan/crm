<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_devagency/partials/mode_banner', ['active_nav' => 'assets']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-globe text-primary"></i> Track Domain / SSL / Hosting</h4>
                        <?= form_open(admin_url('q4i_devagency/save_asset')); ?>
                            <div class="form-group">
                                <label>Client *</label>
                                <select name="agency_client_id" class="form-control" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->company_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Type</label>
                                        <select name="asset_type" class="form-control">
                                            <option value="domain">Domain Name</option>
                                            <option value="hosting">Cloud / Shared Hosting</option>
                                            <option value="ssl">SSL Certificate</option>
                                            <option value="saas_license">SaaS / Plugin License</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6"><div class="form-group"><label>Expiry Date *</label><input type="date" name="expiry_date" class="form-control" required></div></div>
                            </div>
                            <div class="form-group"><label>Domain / Server Name *</label><input type="text" name="asset_name" class="form-control" placeholder="e.g., acmeclient.com.ng" required></div>
                            <div class="form-group"><label>Registrar / Provider</label><input type="text" name="provider" value="Namecheap / AWS" class="form-control"></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Agency Cost</label><input type="number" step="0.01" name="cost_price" value="25000" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Client Renewal Price</label><input type="number" step="0.01" name="client_renewal_price" value="45000" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Add to Expiry Radar</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Domain, SSL &amp; Hosting Expiry Radar</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Asset / Provider</th>
                                        <th>Client</th>
                                        <th>Expiry Alert</th>
                                        <th>Client Fee</th>
                                        <th>Renewal Billing</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($assets)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No domains or servers tracked yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($assets as $as) : ?>
                                        <?php
                                        $badge = 'success';
                                        if ($as->expiry_bucket === 'expired') {
                                            $badge = 'danger';
                                        } elseif ($as->expiry_bucket === 'expiring_30d') {
                                            $badge = 'warning';
                                        } elseif ($as->expiry_bucket === 'expiring_60d') {
                                            $badge = 'info';
                                        }
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($as->asset_name); ?></strong><br>
                                                <small class="text-muted"><?= html_escape(strtoupper($as->asset_type)); ?> · <?= html_escape($as->provider); ?></small>
                                            </td>
                                            <td><?= html_escape($as->company_name); ?></td>
                                            <td>
                                                <strong><?= html_escape($as->expiry_date); ?></strong><br>
                                                <span class="label label-<?= $badge; ?>"><?= (int) $as->days_remaining; ?> days left</span>
                                            </td>
                                            <td><?= q4i_devagency_money($as->client_renewal_price); ?></td>
                                            <td>
                                                <?php if ((int) $as->perfex_invoice_id > 0) : ?>
                                                    <span class="label label-info">Invoiced (#<?= (int) $as->perfex_invoice_id; ?>)</span>
                                                <?php else : ?>
                                                    <a href="<?= admin_url('q4i_devagency/invoice_asset/' . (int) $as->id); ?>" class="btn btn-primary btn-xs">Create Renewal Invoice</a>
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
