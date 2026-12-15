<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'advisory']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #7C3AED;">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-5">
                                <form method="get" action="<?= admin_url('q4i_accounting/advisory'); ?>">
                                    <label class="small text-muted">Active Client Workspace</label>
                                    <select name="client_id" class="selectpicker" data-width="100%" data-live-search="true" onchange="this.form.submit();">
                                        <?php foreach ($clients as $cl) : ?>
                                            <option value="<?= (int) $cl->id; ?>" <?= ((int) $cl->id === (int) $active_client_id) ? 'selected' : ''; ?>>
                                                <?= html_escape($cl->entity_name); ?> (<?= html_escape($cl->entity_code); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </div>
                            <div class="col-md-7 text-right" style="padding-top:20px;">
                                <?php if ((int) $active_client_id > 0) : ?>
                                    <a href="<?= admin_url('q4i_accounting/export_xlsx?client_id=' . (int) $active_client_id); ?>" class="btn btn-success btn-sm">
                                        <i class="fa fa-file-excel"></i> Export Live-Formula .xlsx Pack
                                    </a>
                                    <a href="<?= admin_url('q4i_accounting/export_binder?client_id=' . (int) $active_client_id); ?>" class="btn btn-info btn-sm tw-ml-1">
                                        <i class="fa fa-file-zipper"></i> One-Click Audit Working Paper Binder (.zip)
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ((int) $active_client_id > 0) : ?>
                <div class="col-md-12">
                    <div class="panel_s">
                        <div class="panel-body">
                            <ul class="nav nav-tabs" role="tablist">
                                <li class="active"><a href="#tab_credit" data-toggle="tab"><i class="fa fa-landmark"></i> Credit Appraisal Packs (<?= count($credit_packs); ?>)</a></li>
                                <li><a href="#tab_feasibility" data-toggle="tab"><i class="fa fa-chart-line"></i> Feasibility &amp; NPV/IRR Modeler (<?= count($feasibilities); ?>)</a></li>
                                <li><a href="#tab_portal" data-toggle="tab"><i class="fa fa-comments"></i> Client Checklists &amp; Threads (<?= count($portal_notes); ?>)</a></li>
                            </ul>

                            <div class="tab-content tw-mt-3">
                                <!-- TAB 1: LENDER CREDIT APPRAISAL PACKS -->
                                <div role="tabpanel" class="tab-pane active" id="tab_credit">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <h4 class="tw-mt-0 tw-font-bold">Generate Credit Appraisal Pack</h4>
                                            <?= form_open(admin_url('q4i_accounting/save_credit_pack')); ?>
                                                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                                <div class="form-group"><label>Pack Title *</label><input type="text" name="title" value="BOI / Commercial Working Capital Facility" class="form-control" required></div>
                                                <div class="row">
                                                    <div class="col-md-6"><div class="form-group"><label>Proposed Facility (NGN)</label><input type="number" step="0.01" name="facility_amount" value="50000000" class="form-control"></div></div>
                                                    <div class="col-md-6"><div class="form-group"><label>Interest % p.a.</label><input type="number" step="0.1" name="interest_rate_pct" value="24.0" class="form-control"></div></div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6"><div class="form-group"><label>Tenor (Months)</label><input type="number" name="tenor_months" value="36" class="form-control"></div></div>
                                                    <div class="col-md-6"><div class="form-group"><label>Current Revenue (GL)</label><input type="number" step="0.01" name="current_revenue" value="<?= number_format((float) ($gl_summary['revenue'] ?? 120000000), 2, '.', ''); ?>" class="form-control"></div></div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6"><div class="form-group"><label>COGS</label><input type="number" step="0.01" name="current_cogs" value="<?= number_format((float) ($gl_summary['cogs'] ?? 65000000), 2, '.', ''); ?>" class="form-control"></div></div>
                                                    <div class="col-md-6"><div class="form-group"><label>OpEx</label><input type="number" step="0.01" name="current_opex" value="<?= number_format((float) ($gl_summary['expenses'] ?? 22000000), 2, '.', ''); ?>" class="form-control"></div></div>
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-block">Compile Credit Appraisal Pack</button>
                                            <?= form_close(); ?>
                                        </div>

                                        <div class="col-md-8">
                                            <h4 class="tw-mt-0 tw-font-bold">Underwriting Ratios &amp; DSCR Analysis</h4>
                                            <?php if (empty($credit_packs)) : ?>
                                                <div class="alert alert-info">Generate a Credit Pack on the left to compute Liquidity, Gearing, Interest Cover, and DSCR across comparative years.</div>
                                            <?php endif; ?>
                                            <?php foreach ($credit_packs as $cp) : ?>
                                                <?php
                                                $ratios   = json_decode((string) $cp->ratios_json, true) ?: [];
                                                $assump   = json_decode((string) $cp->assumptions_json, true) ?: [];
                                                ?>
                                                <div class="well" style="background:#f8fafc;">
                                                    <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                                                        <strong><?= html_escape($cp->title); ?></strong>
                                                        <span class="label label-info">Facility: <?= q4i_accounting_money($assump['facility_amount'] ?? 0); ?> @ <?= (float) ($assump['interest_rate_pct'] ?? 0); ?>%</span>
                                                    </div>
                                                    <div class="table-responsive">
                                                        <table class="table table-condensed table-bordered" style="background:#fff;">
                                                            <thead><tr><th>Year</th><th>EBITDA</th><th>Current / Quick</th><th>Gearing</th><th>Int. Cover</th><th>DSCR</th><th>Underwriting Flag</th></tr></thead>
                                                            <tbody>
                                                                <?php foreach ($ratios as $yr => $r) : ?>
                                                                    <tr>
                                                                        <td><strong><?= html_escape($yr); ?></strong></td>
                                                                        <td><?= q4i_accounting_money($r['ebitda']); ?></td>
                                                                        <td><?= $r['current_ratio']; ?>x / <?= $r['quick_ratio']; ?>x</td>
                                                                        <td><?= $r['debt_to_equity']; ?>x</td>
                                                                        <td><?= $r['interest_cover']; ?>x</td>
                                                                        <td><strong><?= $r['dscr']; ?>x</strong></td>
                                                                        <td><span class="label label-<?= strpos($r['underwriting_flag'], 'STRONG') !== false ? 'success' : (strpos($r['underwriting_flag'], 'BORDER') !== false ? 'warning' : 'danger'); ?>"><?= html_escape($r['underwriting_flag']); ?></span></td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 2: FEASIBILITY & SCENARIO MODELER -->
                                <div role="tabpanel" class="tab-pane" id="tab_feasibility">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <h4 class="tw-mt-0 tw-font-bold">3–5 Yr Feasibility &amp; Viability Modeler</h4>
                                            <?= form_open(admin_url('q4i_accounting/save_feasibility')); ?>
                                                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                                <div class="form-group"><label>Project / Expansion Title *</label><input type="text" name="title" value="New Branch / Production Line Expansion" class="form-control" required></div>
                                                <div class="row">
                                                    <div class="col-md-6"><div class="form-group"><label>Horizon (3-5 Yrs)</label><input type="number" min="3" max="5" name="horizon_years" value="5" class="form-control"></div></div>
                                                    <div class="col-md-6"><div class="form-group"><label>Initial Capex (NGN)</label><input type="number" step="0.01" name="initial_capex" value="30000000" class="form-control"></div></div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6"><div class="form-group"><label>Year 1 Revenue</label><input type="number" step="0.01" name="year1_revenue" value="48000000" class="form-control"></div></div>
                                                    <div class="col-md-6"><div class="form-group"><label>Annual Growth %</label><input type="number" step="0.5" name="annual_growth_pct" value="18.0" class="form-control"></div></div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6"><div class="form-group"><label>COGS % of Rev</label><input type="number" step="0.5" name="cogs_pct" value="52.0" class="form-control"></div></div>
                                                    <div class="col-md-6"><div class="form-group"><label>Year 1 Fixed OpEx</label><input type="number" step="0.01" name="year1_fixed_opex" value="9000000" class="form-control"></div></div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6"><div class="form-group"><label>Discount Rate (WACC %)</label><input type="number" step="0.5" name="discount_rate_wacc_pct" value="22.0" class="form-control"></div></div>
                                                    <div class="col-md-6"><div class="form-group"><label>Tax Rate %</label><input type="number" step="0.5" name="effective_tax_pct" value="30.0" class="form-control"></div></div>
                                                </div>
                                                <div class="checkbox"><label><input type="checkbox" name="seed_from_gl" value="1"> Pull Year 1 Revenue/COGS baseline from Client GL</label></div>
                                                <button type="submit" class="btn btn-primary btn-block">Run Sensitivity &amp; NPV/IRR</button>
                                            <?= form_close(); ?>
                                        </div>

                                        <div class="col-md-8">
                                            <h4 class="tw-mt-0 tw-font-bold">Capital Viability &amp; Scenario Outputs</h4>
                                            <?php if (empty($feasibilities)) : ?>
                                                <div class="alert alert-info">Run a feasibility projection on the left to compute Base / Best / Worst sensitivity, Break-Even Revenue, Payback Period, NPV, and IRR.</div>
                                            <?php endif; ?>
                                            <?php foreach ($feasibilities as $fm) : ?>
                                                <?php $scen = json_decode((string) $fm->scenarios_json, true) ?: []; ?>
                                                <div class="well" style="background:#f8fafc;">
                                                    <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                                                        <strong><?= html_escape($fm->title); ?> (<?= (int) $fm->horizon_years; ?>-Year Horizon)</strong>
                                                        <span class="label label-<?= ((float) $fm->npv >= 0) ? 'success' : 'danger'; ?>"><?= ((float) $fm->npv >= 0) ? 'VIABLE (POSITIVE NPV)' : 'NEGATIVE NPV'; ?></span>
                                                    </div>
                                                    <table class="table table-condensed table-bordered" style="background:#fff;">
                                                        <thead><tr><th>Scenario</th><th>Break-Even Rev/Yr</th><th>Payback (Months)</th><th>NPV (WACC)</th><th>IRR (%)</th></tr></thead>
                                                        <tbody>
                                                            <?php foreach (['base' => 'Base Case', 'best' => 'Best Case (+15%)', 'worst' => 'Worst Case (-15%)'] as $sk => $sLbl) : if (isset($scen[$sk])) : $sc = $scen[$sk]; ?>
                                                                <tr>
                                                                    <td><strong><?= $sLbl; ?></strong></td>
                                                                    <td><?= q4i_accounting_money($sc['breakeven_revenue_y1']); ?></td>
                                                                    <td><?= $sc['payback_months'] !== null ? $sc['payback_months'] . ' mos' : 'Beyond Horizon'; ?></td>
                                                                    <td class="<?= $sc['npv'] >= 0 ? 'text-success' : 'text-danger'; ?>"><strong><?= q4i_accounting_money($sc['npv']); ?></strong></td>
                                                                    <td><strong><?= $sc['irr_pct'] !== null ? $sc['irr_pct'] . '%' : 'N/A'; ?></strong></td>
                                                                </tr>
                                                            <?php endif; endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 3: CLIENT COLLABORATION PORTAL CHECKLISTS & THREADS -->
                                <div role="tabpanel" class="tab-pane" id="tab_portal">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <h4 class="tw-mt-0 tw-font-bold">Send Monthly Checklist / Clarification</h4>
                                            <?= form_open(admin_url('q4i_accounting/ask_client_portal')); ?>
                                                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                                <input type="hidden" name="return_to" value="advisory">
                                                <div class="form-group"><label>Type</label>
                                                    <select name="item_type" class="form-control">
                                                        <option value="checklist_item">Monthly Document Checklist Item</option>
                                                        <option value="clarification">Transaction / Tax Clarification</option>
                                                    </select>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-5"><div class="form-group"><label>Period</label><input type="text" name="period_label" value="<?= date('M Y'); ?>" class="form-control"></div></div>
                                                    <div class="col-md-7"><div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" placeholder="e.g. Monthly Bank Statement" required></div></div>
                                                </div>
                                                <div class="form-group"><label>Instructions / Question *</label><textarea name="message" class="form-control" rows="3" required></textarea></div>
                                                <button type="submit" class="btn btn-primary btn-block">Post to Branded Client Portal</button>
                                            <?= form_close(); ?>
                                        </div>
                                        <div class="col-md-8">
                                            <h4 class="tw-mt-0 tw-font-bold">Active Client Collaboration Threads</h4>
                                            <table class="table table-striped">
                                                <thead><tr><th>Period / Type</th><th>Message / Linked Bank Row</th><th>Author</th><th>Status</th></tr></thead>
                                                <tbody>
                                                    <?php if (empty($portal_notes)) : ?>
                                                        <tr><td colspan="4" class="text-center text-muted">No checklists or transaction threads opened yet.</td></tr>
                                                    <?php endif; ?>
                                                    <?php foreach ($portal_notes as $pn) : ?>
                                                        <tr>
                                                            <td><strong><?= html_escape($pn->period_label); ?></strong><br><span class="label label-default"><?= html_escape($pn->item_type); ?></span></td>
                                                            <td>
                                                                <?php if (!empty($pn->title)) : ?><strong><?= html_escape($pn->title); ?></strong><br><?php endif; ?>
                                                                <?= html_escape($pn->message); ?>
                                                                <?php if (!empty($pn->bank_narration)) : ?><div class="small text-info">Linked Txn: <?= html_escape($pn->bank_txn_date . ' • ' . $pn->bank_narration); ?></div><?php endif; ?>
                                                                <?php if (!empty($pn->attachment_file)) : ?><div class="small"><a href="<?= html_escape(q4i_accounting_upload_url($pn->attachment_file, 'ocr')); ?>" target="_blank">Client Attachment</a></div><?php endif; ?>
                                                            </td>
                                                            <td><?= html_escape($pn->author_name); ?> <small class="text-muted">(<?= html_escape($pn->author_type); ?>)</small></td>
                                                            <td>
                                                                <?php if ((int) $pn->is_resolved === 1) : ?>
                                                                    <span class="label label-success">Resolved</span>
                                                                <?php else : ?>
                                                                    <a href="<?= admin_url('q4i_accounting/resolve_portal_note/' . (int) $pn->id . '?client_id=' . (int) $active_client_id); ?>" class="btn btn-xs btn-success">Resolve</a>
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
            <?php endif; ?>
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
