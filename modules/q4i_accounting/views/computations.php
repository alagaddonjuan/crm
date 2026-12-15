<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'computations']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #0878F8;">
                    <div class="panel-body">
                        <form method="get" action="<?= admin_url('q4i_accounting/computations'); ?>" class="row">
                            <div class="col-md-5">
                                <label class="small text-muted">Active Client Entity</label>
                                <select name="client_id" class="selectpicker" data-width="100%" data-live-search="true" onchange="this.form.submit();">
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>" <?= ((int) $cl->id === (int) $active_client_id) ? 'selected' : ''; ?>>
                                            <?= html_escape($cl->entity_name); ?> (<?= html_escape($cl->tin_number ?: $cl->entity_code); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-7 text-right" style="padding-top:20px;">
                                <?php if ((int) $active_client_id > 0) : ?>
                                    <a href="<?= admin_url('q4i_accounting/computations?client_id=' . (int) $active_client_id . '&pull_gl=1'); ?>" class="btn btn-info btn-sm">
                                        <i class="fa fa-database"></i> Pull Live Figures from Posted GL
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="active"><a href="#tab_nta" data-toggle="tab"><i class="fa fa-calculator"></i> 2026 NTA VAT / CIT / 4% Dev Levy</a></li>
                            <li><a href="#tab_paye" data-toggle="tab"><i class="fa fa-users"></i> 2026 PAYE &amp; Rent Relief</a></li>
                            <li><a href="#tab_vault" data-toggle="tab"><i class="fa fa-vault"></i> TIN / TCC &amp; WHT Vault (<?= count($tcc_vault); ?>)</a></li>
                            <?php if (is_admin() || staff_can('partner_approve', 'q4i_accounting')) : ?>
                                <li><a href="#tab_rules" data-toggle="tab"><i class="fa fa-sliders"></i> Statutory Threshold Rules</a></li>
                            <?php endif; ?>
                        </ul>

                        <div class="tab-content tw-mt-3">
                            <!-- TAB 1: 2026 NTA TAX ENGINE -->
                            <div role="tabpanel" class="tab-pane active" id="tab_nta">
                                <div class="row">
                                    <div class="col-md-5">
                                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">2026 Nigeria Tax Act Worksheet</h4>
                                        <?= form_open(admin_url('q4i_accounting/save_computation')); ?>
                                            <div class="row">
                                                <div class="col-md-7">
                                                    <div class="form-group">
                                                        <label>Client Entity *</label>
                                                        <select name="acc_client_id" class="form-control" required>
                                                            <?php foreach ($clients as $cl) : ?>
                                                                <option value="<?= (int) $cl->id; ?>" <?= ((int) $cl->id === (int) $active_client_id) ? 'selected' : ''; ?>><?= html_escape($cl->entity_name); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label>Tax Regime</label>
                                                        <select name="tax_regime" class="form-control">
                                                            <option value="NTA_2026" selected>2026 NTA (NRS)</option>
                                                            <option value="FINANCE_ACT_LEGACY">Legacy Finance Act</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6"><div class="form-group"><label>Period *</label><input type="text" name="period_label" value="FY <?= date('Y'); ?>" class="form-control" required></div></div>
                                                <div class="col-md-6"><div class="form-group"><label>Fixed Assets Gross Value</label><input type="number" step="0.01" name="fixed_assets_value" value="<?= number_format((float) ($gl_baseline['fixed_assets_value'] ?? 18000000), 2, '.', ''); ?>" class="form-control"></div></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6"><div class="form-group"><label>Annual Turnover</label><input type="number" step="0.01" name="turnover" value="<?= number_format((float) ($gl_baseline['turnover'] ?? 45000000), 2, '.', ''); ?>" class="form-control" required></div></div>
                                                <div class="col-md-6"><div class="form-group"><label>Assessable Profit</label><input type="number" step="0.01" name="assessable_profit" value="<?= number_format((float) ($gl_baseline['assessable_profit'] ?? 9500000), 2, '.', ''); ?>" class="form-control" required></div></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6"><div class="form-group"><label>Vatable Sales (7.5% Output)</label><input type="number" step="0.01" name="vatable_sales" value="<?= number_format((float) ($gl_baseline['vatable_sales'] ?? 45000000), 2, '.', ''); ?>" class="form-control"></div></div>
                                                <div class="col-md-6"><div class="form-group"><label>Input VAT (Goods/Inventory)</label><input type="number" step="0.01" name="input_vat_goods" value="<?= number_format((float) ($gl_baseline['input_vat'] ?? 1200000), 2, '.', ''); ?>" class="form-control"></div></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6"><div class="form-group"><label>Input VAT (Qualifying Services)</label><input type="number" step="0.01" name="input_vat_services" value="0" class="form-control"></div></div>
                                                <div class="col-md-6"><div class="form-group"><label>Input VAT (Capital / Fixed Assets)</label><input type="number" step="0.01" name="input_vat_capex" value="0" class="form-control"></div></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-4"><div class="form-group"><label>PAYE Liability</label><input type="number" step="0.01" name="paye_payable" value="0" class="form-control"></div></div>
                                                <div class="col-md-4"><div class="form-group"><label>WHT Deducted</label><input type="number" step="0.01" name="wht_deducted" value="0" class="form-control"></div></div>
                                                <div class="col-md-4"><div class="form-group"><label>WHT Credit Offset</label><input type="number" step="0.01" name="wht_credit_notes" value="<?= number_format((float) ($gl_baseline['wht_credit_notes'] ?? 0), 2, '.', ''); ?>" class="form-control"></div></div>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-block">Calculate &amp; Save NTA Tax Schedule</button>
                                        <?= form_close(); ?>
                                    </div>

                                    <div class="col-md-7">
                                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Saved Tax Computations</h4>
                                        <div class="table-responsive">
                                            <table class="table table-striped table-condensed">
                                                <thead><tr><th>Worksheet &amp; Regime</th><th>Threshold / Tier</th><th>CIT &amp; 4% Dev Levy</th><th>Net VAT &amp; PAYE</th><th>Total Tax Due</th></tr></thead>
                                                <tbody>
                                                    <?php if (empty($computations)) : ?>
                                                        <tr><td colspan="5" class="text-center text-muted">No tax computation worksheets saved yet.</td></tr>
                                                    <?php endif; ?>
                                                    <?php foreach ($computations as $wk) : ?>
                                                        <tr>
                                                            <td><strong><?= html_escape($wk->worksheet_code); ?></strong> <span class="label label-default"><?= html_escape($wk->tax_regime ?? 'LEGACY'); ?></span><br><small class="text-muted"><?= html_escape($wk->entity_name); ?> · <?= html_escape($wk->period_label); ?></small></td>
                                                            <td><span class="label label-<?= strpos((string) $wk->company_tier, 'exempt') !== false ? 'success' : 'info'; ?>"><?= html_escape($wk->company_tier); ?></span><br><small>Turnover: <?= q4i_accounting_money($wk->turnover); ?></small></td>
                                                            <td>CIT (<?= (float) $wk->cit_rate_pct; ?>%): <?= q4i_accounting_money($wk->cit_payable); ?><br><small>Dev Levy / EDT: <?= q4i_accounting_money(($wk->dev_levy_payable ?? 0) > 0 ? $wk->dev_levy_payable : $wk->edt_payable); ?></small></td>
                                                            <td>VAT: <?= q4i_accounting_money($wk->net_vat_payable); ?><br><small>PAYE: <?= q4i_accounting_money($wk->paye_payable ?? 0); ?></small></td>
                                                            <td><strong><?= q4i_accounting_money($wk->total_tax_liability); ?></strong></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: 2026 PAYE & RENT RELIEF -->
                            <div role="tabpanel" class="tab-pane" id="tab_paye">
                                <div class="row">
                                    <div class="col-md-5">
                                        <h4 class="tw-mt-0 tw-font-bold">2026 PAYE Calculator (₦800k Exemption + Rent Relief)</h4>
                                        <form method="get" action="<?= admin_url('q4i_accounting/computations'); ?>#tab_paye">
                                            <input type="hidden" name="client_id" value="<?= (int) $active_client_id; ?>">
                                            <div class="form-group"><label>Gross Annual Salary (NGN) *</label><input type="number" step="0.01" name="paye_gross" value="<?= html_escape($this->input->get('paye_gross') ?: '6000000'); ?>" class="form-control" required></div>
                                            <div class="form-group"><label>Annual Rent Paid (20% Relief capped at ₦500,000)</label><input type="number" step="0.01" name="paye_rent" value="<?= html_escape($this->input->get('paye_rent') ?: '2000000'); ?>" class="form-control"></div>
                                            <div class="row">
                                                <div class="col-md-6"><div class="form-group"><label>Employee Pension %</label><input type="number" step="0.5" name="paye_pension" value="<?= html_escape($this->input->get('paye_pension') ?: '8.0'); ?>" class="form-control"></div></div>
                                                <div class="col-md-6"><div class="form-group"><label>NHF %</label><input type="number" step="0.5" name="paye_nhf" value="<?= html_escape($this->input->get('paye_nhf') ?: '2.5'); ?>" class="form-control"></div></div>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-block">Compute 2026 PAYE Schedule</button>
                                        </form>
                                    </div>
                                    <div class="col-md-7">
                                        <?php if (!empty($paye_preview)) : ?>
                                            <div class="well" style="background:#f0fdfa;">
                                                <h4 class="tw-mt-0 tw-font-bold text-success">Monthly PAYE: <?= q4i_accounting_money($paye_preview['monthly_paye']); ?> <small class="text-muted">(Annual: <?= q4i_accounting_money($paye_preview['annual_paye']); ?> | Eff: <?= $paye_preview['effective_rate_pct']; ?>%)</small></h4>
                                                <p class="small">Pension Deducted: <strong><?= q4i_accounting_money($paye_preview['pension_deduction']); ?></strong> • NHF: <strong><?= q4i_accounting_money($paye_preview['nhf_deduction']); ?></strong> • Rent Relief: <strong><?= q4i_accounting_money($paye_preview['rent_relief']); ?></strong> • Chargeable Income: <strong><?= q4i_accounting_money($paye_preview['chargeable_income']); ?></strong></p>
                                                <table class="table table-condensed table-bordered" style="background:#fff;">
                                                    <thead><tr><th>Band</th><th class="text-right">Taxable Slice</th><th class="text-right">Rate %</th><th class="text-right">Tax</th></tr></thead>
                                                    <tbody>
                                                        <?php foreach ($paye_preview['breakdown'] as $bd) : ?>
                                                            <tr><td><?= html_escape($bd['label']); ?></td><td class="text-right"><?= number_format($bd['taxable'], 2); ?></td><td class="text-right"><?= $bd['rate']; ?>%</td><td class="text-right"><?= number_format($bd['tax'], 2); ?></td></tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php else : ?>
                                            <div class="alert alert-info">Enter salary &amp; rent figures on the left to generate a live 2026 NTA PAYE breakdown.</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: TIN / TCC VAULT -->
                            <div role="tabpanel" class="tab-pane" id="tab_vault">
                                <div class="row">
                                    <div class="col-md-4">
                                        <h4 class="tw-mt-0 tw-font-bold">Archive Statutory Certificate / TCC</h4>
                                        <?= form_open_multipart(admin_url('q4i_accounting/upload_tcc_vault')); ?>
                                            <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                            <div class="form-group"><label>Document Type</label>
                                                <select name="doc_type" class="form-control">
                                                    <option value="TCC">Tax Clearance Certificate (TCC)</option>
                                                    <option value="NRS_TIN_CERT">NRS / JTB TIN Certificate</option>
                                                    <option value="VAT_CERT">VAT Registration Certificate</option>
                                                    <option value="WHT_CREDIT">WHT Credit Note</option>
                                                    <option value="CAC_RETURN">CAC Annual Return Receipt</option>
                                                </select>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6"><div class="form-group"><label>Cert / Ref No</label><input type="text" name="reference_no" class="form-control"></div></div>
                                                <div class="col-md-6"><div class="form-group"><label>Authority</label><input type="text" name="tax_authority" value="NRS" class="form-control"></div></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6"><div class="form-group"><label>Issue Date</label><input type="date" name="issue_date" class="form-control"></div></div>
                                                <div class="col-md-6"><div class="form-group"><label>Expiry Date</label><input type="date" name="expiry_date" class="form-control"></div></div>
                                            </div>
                                            <div class="form-group"><label>Certificate File (PDF/JPG/PNG) *</label><input type="file" name="vault_file" accept=".pdf,.png,.jpg,.jpeg" class="form-control" required></div>
                                            <button type="submit" class="btn btn-primary btn-block">Save to Tax Vault</button>
                                        <?= form_close(); ?>
                                    </div>
                                    <div class="col-md-8">
                                        <h4 class="tw-mt-0 tw-font-bold">Client TIN, TCC &amp; Credit Note Vault</h4>
                                        <table class="table table-striped">
                                            <thead><tr><th>Type &amp; Entity</th><th>Authority / Ref</th><th>Expiry &amp; Alert</th><th>File</th></tr></thead>
                                            <tbody>
                                                <?php if (empty($tcc_vault)) : ?>
                                                    <tr><td colspan="4" class="text-center text-muted">No certificates archived yet.</td></tr>
                                                <?php endif; ?>
                                                <?php foreach ($tcc_vault as $vd) : ?>
                                                    <tr>
                                                        <td><strong><?= html_escape($vd->doc_type); ?></strong><br><small class="text-muted"><?= html_escape($vd->entity_name); ?></small></td>
                                                        <td><?= html_escape($vd->tax_authority); ?> • <code><?= html_escape($vd->reference_no ?: '-'); ?></code></td>
                                                        <td><?= html_escape($vd->expiry_date ?: 'No Expiry'); ?> <span class="label label-<?= $vd->live_status === 'expired' ? 'danger' : ($vd->live_status === 'expiring_soon' ? 'warning' : 'success'); ?>"><?= html_escape(strtoupper($vd->live_status)); ?></span></td>
                                                        <td><a href="<?= html_escape(q4i_accounting_upload_url($vd->file_path, 'vault')); ?>" target="_blank" class="btn btn-xs btn-default">View Cert</a></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 4: CONFIGURABLE TAX RULES -->
                            <?php if (is_admin() || staff_can('partner_approve', 'q4i_accounting')) : ?>
                                <div role="tabpanel" class="tab-pane" id="tab_rules">
                                    <h4 class="tw-mt-0 tw-font-bold">Configure Active 2026 Nigeria Tax Act Parameters</h4>
                                    <p class="small text-muted">Update statutory caps or rates whenever NRS circulars or Finance Acts change—zero code rewrites needed.</p>
                                    <?= form_open(admin_url('q4i_accounting/save_tax_rules'), ['class' => 'row']); ?>
                                        <div class="col-md-3"><div class="form-group"><label>VAT Rate %</label><input type="number" step="0.01" name="vat_rate_pct" value="<?= (float) $tax_rules->vat_rate_pct; ?>" class="form-control"></div></div>
                                        <div class="col-md-3"><div class="form-group"><label>Unified Dev Levy %</label><input type="number" step="0.01" name="dev_levy_pct" value="<?= (float) $tax_rules->dev_levy_pct; ?>" class="form-control"></div></div>
                                        <div class="col-md-3"><div class="form-group"><label>Standard CIT Rate %</label><input type="number" step="0.01" name="cit_standard_pct" value="<?= (float) $tax_rules->cit_standard_pct; ?>" class="form-control"></div></div>
                                        <div class="col-md-3"><div class="form-group"><label>PAYE 0% Annual Exempt</label><input type="number" step="0.01" name="paye_exempt_annual" value="<?= (float) $tax_rules->paye_exempt_annual; ?>" class="form-control"></div></div>
                                        <div class="col-md-4"><div class="form-group"><label>Small Co Turnover Cap (NGN)</label><input type="number" step="0.01" name="small_co_turnover_cap" value="<?= (float) $tax_rules->small_co_turnover_cap; ?>" class="form-control"></div></div>
                                        <div class="col-md-4"><div class="form-group"><label>Small Co Fixed Asset Cap (NGN)</label><input type="number" step="0.01" name="small_co_asset_cap" value="<?= (float) $tax_rules->small_co_asset_cap; ?>" class="form-control"></div></div>
                                        <div class="col-md-4" style="padding-top:24px;"><button type="submit" class="btn btn-success btn-block">Save Statutory Parameters</button></div>
                                    <?= form_close(); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash && typeof jQuery !== 'undefined') {
        var $tab = jQuery('.nav-tabs a[href="' + window.location.hash + '"]');
        if ($tab.length) { $tab.tab('show'); }
    }
});
</script>
<?php init_tail(); ?>
</body>
</html>
