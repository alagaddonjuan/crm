<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_devagency/partials/mode_banner', ['active_nav' => 'vault']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-lock text-primary"></i> Store Credential (AES-256)</h4>
                        <?= form_open(admin_url('q4i_devagency/save_vault')); ?>
                            <div class="form-group">
                                <label>Client *</label>
                                <select name="agency_client_id" class="form-control" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->company_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-7"><div class="form-group"><label>Service / Server *</label><input type="text" name="service_label" placeholder="cPanel / AWS Root / WP Admin" class="form-control" required></div></div>
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label>Env</label>
                                        <select name="environment" class="form-control">
                                            <option value="production">Production</option>
                                            <option value="staging">Staging</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group"><label>Login URL</label><input type="url" name="login_url" class="form-control"></div>
                            <div class="form-group"><label>Username / Key ID</label><input type="text" name="username" class="form-control"></div>
                            <div class="form-group"><label>Password / Private Token *</label><input type="password" name="plain_secret" class="form-control" required></div>
                            <button type="submit" class="btn btn-primary btn-block">Encrypt &amp; Save to Vault</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Encrypted Client Credentials Vault</h4>
                            <a href="<?= admin_url('q4i_devagency/vault' . ($revealed ? '' : '?reveal=1')); ?>" class="btn btn-sm <?= $revealed ? 'btn-warning' : 'btn-default'; ?>">
                                <i class="fa fa-<?= $revealed ? 'eye-slash' : 'eye'; ?>"></i> <?= $revealed ? 'Mask Secrets' : 'Reveal Secrets'; ?>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Client / Service</th><th>Username</th><th>Secret (AES-256)</th><th>Env</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($entries)) : ?>
                                        <tr><td colspan="4" class="text-center text-muted">Vault is empty.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($entries as $e) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($e->service_label); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($e->company_name); ?></small>
                                            </td>
                                            <td><code><?= html_escape($e->username ?: '-'); ?></code></td>
                                            <td><code><?= html_escape($e->revealed_secret); ?></code></td>
                                            <td><span class="label label-<?= $e->environment === 'production' ? 'danger' : 'info'; ?>"><?= html_escape($e->environment); ?></span></td>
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
