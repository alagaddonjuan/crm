<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'computations']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-calculator text-primary"></i> Compute VAT, CIT &amp; EDT</h4>
                        <?= form_open(admin_url('q4i_accounting/save_computation')); ?>
                            <div class="form-group">
                                <label>Client Entity *</label>
                                <select name="acc_client_id" class="form-control" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->entity_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Period / Fiscal Year *</label><input type="text" name="period_label" value="FY <?= date('Y'); ?>" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Annual Turnover</label><input type="number" step="0.01" name="turnover" value="45000000" class="form-control" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Assessable Profit</label><input type="number" step="0.01" name="assessable_profit" value="9500000" class="form-control" required></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Vatable Sales</label><input type="number" step="0.01" name="vatable_sales" value="45000000" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Input VAT Credit</label><input type="number" step="0.01" name="input_vat" value="1200000" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>VAT %</label><input type="number" step="0.1" name="vat_rate" value="7.5" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>EDT %</label><input type="number" step="0.1" name="edt_rate" value="3.0" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>CIT Override</label><input type="number" step="0.1" name="cit_override_pct" placeholder="Auto" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Calculate &amp; Save Tax Worksheet</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Saved Client Tax Computation Worksheets</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Worksheet / Entity</th><th>Tier / Profit</th><th>CIT + EDT</th><th>Net VAT (7.5%)</th><th>Total Liability</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($computations)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No tax computation worksheets saved yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($computations as $wk) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($wk->worksheet_code); ?></strong><br><small class="text-muted"><?= html_escape($wk->entity_name); ?> · <?= html_escape($wk->period_label); ?></small></td>
                                            <td><span class="label label-info"><?= html_escape($wk->company_tier); ?></span><br><small>Profit: <?= q4i_accounting_money($wk->assessable_profit); ?></small></td>
                                            <td>CIT (<?= (float) $wk->cit_rate_pct; ?>%): <?= q4i_accounting_money($wk->cit_payable); ?><br><small>EDT: <?= q4i_accounting_money($wk->edt_payable); ?></small></td>
                                            <td><?= q4i_accounting_money($wk->net_vat_payable); ?></td>
                                            <td><strong><?= q4i_accounting_money($wk->total_tax_liability); ?></strong></td>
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
