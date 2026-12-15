<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$canCreate  = is_admin() || staff_can('create', 'q4i_accounting');
$canCheck   = is_admin() || staff_can('check_review', 'q4i_accounting') || staff_can('edit', 'q4i_accounting');
$canApprove = is_admin() || staff_can('partner_approve', 'q4i_accounting');
$tb         = $summary['trial_balance'] ?? ['rows' => [], 'total_debit' => 0, 'total_credit' => 0, 'balanced' => true];
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'ledger']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #0878F8;">
                    <div class="panel-body">
                        <form method="get" action="<?= admin_url('q4i_accounting/ledger'); ?>" class="row">
                            <div class="col-md-4">
                                <label class="small text-muted">Active Client Workspace (Isolated GL)</label>
                                <select name="client_id" class="selectpicker" data-width="100%" data-live-search="true" onchange="this.form.submit();">
                                    <?php if (empty($clients)) : ?>
                                        <option value="0">-- No client entity onboarded --</option>
                                    <?php endif; ?>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>" <?= ((int) $cl->id === (int) $active_client_id) ? 'selected' : ''; ?>>
                                            <?= html_escape($cl->entity_name); ?> (<?= html_escape($cl->entity_code); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted">Cost Center</label>
                                <input type="text" name="cost_center" class="form-control input-sm" value="<?= html_escape($cost_center); ?>" placeholder="All (or HQ/Lekki)">
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted">From Date</label>
                                <input type="date" name="date_from" class="form-control input-sm" value="<?= html_escape($date_from); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted">To Date</label>
                                <input type="date" name="date_to" class="form-control input-sm" value="<?= html_escape($date_to); ?>">
                            </div>
                            <div class="col-md-2" style="padding-top:21px;">
                                <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fa fa-filter"></i> Filter GL</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php if ((int) $active_client_id <= 0) : ?>
                <div class="col-md-12">
                    <div class="panel_s">
                        <div class="panel-body text-center tw-py-8">
                            <h4>No Client Entity Selected</h4>
                            <p class="text-muted">Onboard a client company first to isolate its Chart of Accounts, General Ledger, and Periods.</p>
                            <a href="<?= admin_url('q4i_accounting/clients'); ?>" class="btn btn-primary"><i class="fa fa-plus"></i> Onboard Client Entity</a>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <!-- Real-Time Financial KPI Strip -->
                <div class="col-md-12 tw-mb-3">
                    <div class="row">
                        <div class="col-md-2 col-xs-6 tw-mb-2">
                            <div class="panel_s tw-mb-0"><div class="panel-body tw-p-3">
                                <span class="text-muted small">Revenue (Posted)</span>
                                <h4 class="tw-my-1 tw-font-bold text-primary"><?= q4i_accounting_money($summary['revenue']); ?></h4>
                            </div></div>
                        </div>
                        <div class="col-md-2 col-xs-6 tw-mb-2">
                            <div class="panel_s tw-mb-0"><div class="panel-body tw-p-3">
                                <span class="text-muted small">Gross Profit</span>
                                <h4 class="tw-my-1 tw-font-bold"><?= q4i_accounting_money($summary['gross_profit']); ?></h4>
                            </div></div>
                        </div>
                        <div class="col-md-2 col-xs-6 tw-mb-2">
                            <div class="panel_s tw-mb-0"><div class="panel-body tw-p-3">
                                <span class="text-muted small">Net Profit / (Loss)</span>
                                <h4 class="tw-my-1 tw-font-bold <?= $summary['net_profit'] >= 0 ? 'text-success' : 'text-danger'; ?>"><?= q4i_accounting_money($summary['net_profit']); ?></h4>
                            </div></div>
                        </div>
                        <div class="col-md-2 col-xs-6 tw-mb-2">
                            <div class="panel_s tw-mb-0"><div class="panel-body tw-p-3">
                                <span class="text-muted small">Total Assets</span>
                                <h4 class="tw-my-1 tw-font-bold"><?= q4i_accounting_money($summary['assets']); ?></h4>
                            </div></div>
                        </div>
                        <div class="col-md-2 col-xs-6 tw-mb-2">
                            <div class="panel_s tw-mb-0"><div class="panel-body tw-p-3">
                                <span class="text-muted small">Total Liabilities</span>
                                <h4 class="tw-my-1 tw-font-bold"><?= q4i_accounting_money($summary['liabilities']); ?></h4>
                            </div></div>
                        </div>
                        <div class="col-md-2 col-xs-6 tw-mb-2">
                            <div class="panel_s tw-mb-0"><div class="panel-body tw-p-3">
                                <span class="text-muted small">Ledger Integrity</span>
                                <h4 class="tw-my-1 tw-font-bold">
                                    <?= $tb['balanced'] ? '<span class="label label-success">BALANCED ✔</span>' : '<span class="label label-danger">UNBALANCED</span>'; ?>
                                </h4>
                            </div></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="panel_s">
                        <div class="panel-body">
                            <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                                <ul class="nav nav-tabs tw-mb-0" role="tablist">
                                    <li class="active"><a href="#tab_tb" data-toggle="tab"><i class="fa fa-scale-balanced"></i> Trial Balance</a></li>
                                    <li><a href="#tab_journals" data-toggle="tab"><i class="fa fa-list-check"></i> Double-Entry Journals (<?= count($journals); ?>)</a></li>
                                    <li><a href="#tab_coa" data-toggle="tab"><i class="fa fa-sitemap"></i> Chart of Accounts (<?= count($accounts); ?>)</a></li>
                                    <li><a href="#tab_periods" data-toggle="tab"><i class="fa fa-lock"></i> Period Locks (<?= count($periods); ?>)</a></li>
                                </ul>
                                <div class="tw-flex tw-gap-2">
                                    <a href="<?= admin_url('q4i_accounting/export_xlsx?client_id=' . (int) $active_client_id . '&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to)); ?>" class="btn btn-success btn-sm">
                                        <i class="fa fa-file-excel"></i> Live .xlsx Pack
                                    </a>
                                    <a href="<?= admin_url('q4i_accounting/export_binder?client_id=' . (int) $active_client_id . '&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to)); ?>" class="btn btn-info btn-sm">
                                        <i class="fa fa-file-zipper"></i> Audit Binder (.zip)
                                    </a>
                                    <?php if ($canCreate && !empty($accounts)) : ?>
                                        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#q4iNewJournalModal">
                                            <i class="fa fa-plus-circle"></i> New Double-Entry Journal
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="tab-content tw-mt-3">
                                <!-- TAB 1: TRIAL BALANCE -->
                                <div role="tabpanel" class="tab-pane active" id="tab_tb">
                                    <?php if (empty($tb['rows'])) : ?>
                                        <div class="alert alert-info">No Chart of Accounts seeded yet for this entity. Open the <strong>Chart of Accounts</strong> tab to 1-click seed an IFRS/SME template.</div>
                                    <?php else : ?>
                                        <div class="table-responsive">
                                            <table class="table table-striped table-condensed">
                                                <thead>
                                                    <tr><th>Code</th><th>Account Name</th><th>Type</th><th class="text-right">Debit (Base NGN)</th><th class="text-right">Credit (Base NGN)</th><th class="text-right">Net Balance</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($tb['rows'] as $row) : ?>
                                                        <tr>
                                                            <td><code><?= html_escape($row->code); ?></code></td>
                                                            <td><?= html_escape($row->name); ?></td>
                                                            <td><span class="label label-default"><?= html_escape(strtoupper($row->account_type)); ?></span></td>
                                                            <td class="text-right"><?= number_format((float) $row->debit, 2); ?></td>
                                                            <td class="text-right"><?= number_format((float) $row->credit, 2); ?></td>
                                                            <td class="text-right"><strong><?= number_format((float) $row->net_balance, 2); ?></strong></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                                <tfoot>
                                                    <tr style="background:#f8fafc;font-weight:bold;">
                                                        <td colspan="3">TOTALS (Posted &amp; Reversal Journals)</td>
                                                        <td class="text-right"><?= q4i_accounting_money($tb['total_debit']); ?></td>
                                                        <td class="text-right"><?= q4i_accounting_money($tb['total_credit']); ?></td>
                                                        <td class="text-right"><?= q4i_accounting_money((float) $tb['total_debit'] - (float) $tb['total_credit']); ?></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- TAB 2: JOURNALS (MAKER -> CHECKER -> APPROVER -> REVERSAL) -->
                                <div role="tabpanel" class="tab-pane" id="tab_journals">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr><th>Journal #</th><th>Date &amp; Cost Center</th><th>Narration / Currency</th><th class="text-right">Amount (NGN)</th><th>Review Stage</th><th>Actions</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($journals)) : ?>
                                                    <tr><td colspan="6" class="text-center text-muted">No journal entries recorded for this client yet.</td></tr>
                                                <?php endif; ?>
                                                <?php foreach ($journals as $j) : ?>
                                                    <?php
                                                    $stageCls = 'default';
                                                    if ($j->review_stage === 'posted') { $stageCls = 'success'; }
                                                    elseif ($j->review_stage === 'checker_reviewed') { $stageCls = 'info'; }
                                                    elseif ($j->review_stage === 'maker_submitted') { $stageCls = 'warning'; }
                                                    elseif ($j->review_stage === 'reversed') { $stageCls = 'danger'; }
                                                    ?>
                                                    <tr>
                                                        <td><strong><?= html_escape($j->journal_no); ?></strong><br><small class="text-muted"><?= html_escape($j->source_type); ?></small></td>
                                                        <td><?= html_escape($j->entry_date); ?><br><span class="label label-default"><?= html_escape($j->cost_center_code); ?></span></td>
                                                        <td><?= html_escape($j->narration); ?><br><small class="text-muted"><?= html_escape($j->currency_code); ?> @ <?= number_format((float) $j->fx_rate, 4); ?><?= $j->reference ? ' • Ref: ' . html_escape($j->reference) : ''; ?></small></td>
                                                        <td class="text-right"><strong><?= q4i_accounting_money($j->total_base_debit); ?></strong></td>
                                                        <td><span class="label label-<?= $stageCls; ?>"><?= html_escape(strtoupper($j->review_stage)); ?></span></td>
                                                        <td>
                                                            <?php if ($j->review_stage === 'draft' && $canCreate) : ?>
                                                                <a href="<?= admin_url('q4i_accounting/advance_journal/' . (int) $j->id . '/maker_submitted?client_id=' . (int) $active_client_id); ?>" class="btn btn-warning btn-xs">Submit to Checker</a>
                                                            <?php endif; ?>
                                                            <?php if ($j->review_stage === 'maker_submitted' && $canCheck) : ?>
                                                                <a href="<?= admin_url('q4i_accounting/advance_journal/' . (int) $j->id . '/checker_reviewed?client_id=' . (int) $active_client_id); ?>" class="btn btn-info btn-xs">Mark Checked</a>
                                                            <?php endif; ?>
                                                            <?php if (in_array($j->review_stage, ['draft', 'maker_submitted', 'checker_reviewed'], true) && $canApprove) : ?>
                                                                <a href="<?= admin_url('q4i_accounting/advance_journal/' . (int) $j->id . '/posted?client_id=' . (int) $active_client_id); ?>" class="btn btn-success btn-xs">Partner Post</a>
                                                            <?php endif; ?>
                                                            <?php if ($j->review_stage === 'posted' && $canApprove) : ?>
                                                                <button type="button" class="btn btn-danger btn-xs" onclick="q4iOpenReverseModal(<?= (int) $j->id; ?>, '<?= html_escape($j->journal_no); ?>');">Reverse</button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 3: CHART OF ACCOUNTS -->
                                <div role="tabpanel" class="tab-pane" id="tab_coa">
                                    <div class="row tw-mb-4">
                                        <div class="col-md-5">
                                            <div class="well tw-mb-0" style="background:#f8fafc;">
                                                <h5 class="tw-mt-0 tw-font-bold">1-Click IFRS / SME COA Seeder</h5>
                                                <?= form_open(admin_url('q4i_accounting/seed_coa'), ['class' => 'form-inline']); ?>
                                                    <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                                    <select name="template" class="form-control input-sm">
                                                        <option value="trading_sme">IFRS Trading / SME</option>
                                                        <option value="hospitality_food">Nigerian Hospitality &amp; Food</option>
                                                        <option value="professional_services">Professional / Advisory Firm</option>
                                                        <option value="ngo_nonprofit">NGO / Non-Profit</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-info btn-sm"><i class="fa fa-magic"></i> Seed COA</button>
                                                <?= form_close(); ?>
                                            </div>
                                        </div>
                                        <div class="col-md-7">
                                            <div class="well tw-mb-0" style="background:#f8fafc;">
                                                <h5 class="tw-mt-0 tw-font-bold">Add / Update Custom Account</h5>
                                                <?= form_open(admin_url('q4i_accounting/save_account'), ['class' => 'row']); ?>
                                                    <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                                    <div class="col-md-2"><input type="text" name="code" class="form-control input-sm" placeholder="Code" required></div>
                                                    <div class="col-md-4"><input type="text" name="name" class="form-control input-sm" placeholder="Account Name" required></div>
                                                    <div class="col-md-3">
                                                        <select name="account_type" class="form-control input-sm">
                                                            <option value="asset">Asset</option>
                                                            <option value="liability">Liability</option>
                                                            <option value="equity">Equity</option>
                                                            <option value="revenue">Revenue</option>
                                                            <option value="cogs">COGS</option>
                                                            <option value="expense">Expense</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-3"><button type="submit" class="btn btn-primary btn-sm btn-block">Save Account</button></div>
                                                <?= form_close(); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-condensed">
                                            <thead><tr><th>Code</th><th>Account Name</th><th>Type</th><th>Sub-Type</th><th>Tax Tag</th><th>Bank?</th></tr></thead>
                                            <tbody>
                                                <?php foreach ($accounts as $a) : ?>
                                                    <tr>
                                                        <td><code><?= html_escape($a->code); ?></code></td>
                                                        <td><?= html_escape($a->name); ?></td>
                                                        <td><?= html_escape(strtoupper($a->account_type)); ?></td>
                                                        <td><?= html_escape($a->sub_type ?: '-'); ?></td>
                                                        <td><?= html_escape($a->default_tax_code ?: '-'); ?></td>
                                                        <td><?= $a->is_bank_account ? '<span class="label label-info">Bank</span>' : '-'; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 4: PERIOD LOCKS -->
                                <div role="tabpanel" class="tab-pane" id="tab_periods">
                                    <p class="text-muted">Once a Partner locks a monthly period, all posted records become immutable—new edits are blocked and corrections require a linked Reversal journal in an open period.</p>
                                    <table class="table table-striped">
                                        <thead><tr><th>Period</th><th>Date Range</th><th>Status</th><th>Locked At</th><th>Action</th></tr></thead>
                                        <tbody>
                                            <?php if (empty($periods)) : ?>
                                                <tr><td colspan="5" class="text-center text-muted">Periods auto-create on the first journal entry date.</td></tr>
                                            <?php endif; ?>
                                            <?php foreach ($periods as $per) : ?>
                                                <tr>
                                                    <td><strong><?= html_escape($per->period_code); ?></strong></td>
                                                    <td><?= html_escape($per->start_date); ?> to <?= html_escape($per->end_date); ?></td>
                                                    <td>
                                                        <span class="label label-<?= $per->status === 'locked' ? 'danger' : ($per->status === 'in_review' ? 'warning' : 'success'); ?>">
                                                            <?= html_escape(strtoupper($per->status)); ?>
                                                        </span>
                                                    </td>
                                                    <td><?= html_escape($per->locked_at ?: '-'); ?></td>
                                                    <td>
                                                        <?php if ($canApprove) : ?>
                                                            <?php if ($per->status !== 'locked') : ?>
                                                                <a href="<?= admin_url('q4i_accounting/period_status/' . (int) $per->id . '/locked?client_id=' . (int) $active_client_id); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Lock period <?= html_escape($per->period_code); ?>? Historical records will become immutable.');"><i class="fa fa-lock"></i> Partner Lock</a>
                                                            <?php else : ?>
                                                                <a href="<?= admin_url('q4i_accounting/period_status/' . (int) $per->id . '/open?client_id=' . (int) $active_client_id); ?>" class="btn btn-default btn-xs">Re-open Period</a>
                                                            <?php endif; ?>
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
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- New Double-Entry Journal Modal -->
<div class="modal fade" id="q4iNewJournalModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <?= form_open(admin_url('q4i_accounting/create_journal'), ['id' => 'q4iJournalForm']); ?>
                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title tw-font-bold"><i class="fa fa-book text-primary"></i> Post Double-Entry Journal (DECIMAL 19,4 Fixed-Point)</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-3"><div class="form-group"><label>Entry Date *</label><input type="date" name="entry_date" value="<?= date('Y-m-d'); ?>" class="form-control" required></div></div>
                        <div class="col-md-3"><div class="form-group"><label>Cost Center</label><input type="text" name="cost_center_code" value="HQ" class="form-control" placeholder="HQ / Lekki"></div></div>
                        <div class="col-md-2">
                            <div class="form-group"><label>Currency</label>
                                <select name="currency_code" id="q4i_j_curr" class="form-control" onchange="document.getElementById('q4i_j_fx').value = (this.value === 'NGN' ? '1.0000' : document.getElementById('q4i_j_fx').value);">
                                    <option value="NGN">NGN</option><option value="USD">USD</option><option value="GBP">GBP</option><option value="EUR">EUR</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2"><div class="form-group"><label>FX Rate</label><input type="number" step="0.0001" name="fx_rate" id="q4i_j_fx" value="1.0000" class="form-control"></div></div>
                        <div class="col-md-2"><div class="form-group"><label>Ref #</label><input type="text" name="reference" class="form-control" placeholder="INV/PV"></div></div>
                    </div>
                    <div class="form-group"><label>Narration *</label><input type="text" name="narration" class="form-control" required placeholder="e.g. Monthly office rent accrual / Supplier settlement"></div>

                    <table class="table table-bordered table-condensed" id="q4iJournalLinesTbl">
                        <thead><tr><th style="width:38%;">Account</th><th style="width:18%;">Debit</th><th style="width:18%;">Credit</th><th>Line Memo</th><th style="width:40px;"></th></tr></thead>
                        <tbody>
                            <?php for ($i = 0; $i < 2; $i++) : ?>
                            <tr class="q4i-jline-row">
                                <td>
                                    <select name="line_account_id[]" class="form-control input-sm" required>
                                        <option value="">-- Select Account --</option>
                                        <?php foreach ($accounts as $a) : ?>
                                            <option value="<?= (int) $a->id; ?>"><?= html_escape($a->code . ' — ' . $a->name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" step="0.01" min="0" name="line_debit[]" class="form-control input-sm q4i-j-dr" value="0" oninput="q4iRecalcJournal();"></td>
                                <td><input type="number" step="0.01" min="0" name="line_credit[]" class="form-control input-sm q4i-j-cr" value="0" oninput="q4iRecalcJournal();"></td>
                                <td><input type="text" name="line_memo[]" class="form-control input-sm" placeholder="Optional detail"></td>
                                <td><button type="button" class="btn btn-xs btn-default" onclick="q4iRemoveLine(this);">&times;</button></td>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background:#f8fafc;">
                                <td><button type="button" class="btn btn-xs btn-info" onclick="q4iAddLine();"><i class="fa fa-plus"></i> Add Line</button></td>
                                <td><strong>Dr: <span id="q4iSumDr">0.00</span></strong></td>
                                <td><strong>Cr: <span id="q4iSumCr">0.00</span></strong></td>
                                <td colspan="2"><span id="q4iBalBadge" class="label label-warning">Enter balanced lines</span></td>
                            </tr>
                        </tfoot>
                    </table>

                    <div class="form-group tw-mb-0">
                        <label>Submission Workflow Action</label>
                        <select name="submit_mode" class="form-control">
                            <option value="draft">Save as Draft (Maker)</option>
                            <option value="submit">Submit for Checker Review</option>
                            <?php if ($canApprove) : ?>
                                <option value="post">Partner Post Immediately</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" id="q4iSubmitJBtn" class="btn btn-primary" disabled>Save Balanced Journal</button>
                </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<!-- Reverse Journal Modal -->
<div class="modal fade" id="q4iReverseModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open(admin_url('q4i_accounting/reverse_journal')); ?>
                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                <input type="hidden" name="journal_id" id="q4i_rev_jid" value="0">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title text-danger">Audit-Safe Reversal: <span id="q4i_rev_jno"></span></h4>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Posted records are never deleted. Reversing creates an equal and opposite mirror entry linked to this journal.</p>
                    <div class="form-group"><label>Reversal Date *</label><input type="date" name="reversal_date" value="<?= date('Y-m-d'); ?>" class="form-control" required></div>
                    <div class="form-group"><label>Audit Reason *</label><input type="text" name="reason" class="form-control" required placeholder="e.g. Wrong VAT code / duplicate entry"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Post Reversal Journal</button>
                </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<script>
function q4iRecalcJournal() {
    var dr = 0, cr = 0;
    document.querySelectorAll('.q4i-j-dr').forEach(function(el) { dr += parseFloat(el.value || 0); });
    document.querySelectorAll('.q4i-j-cr').forEach(function(el) { cr += parseFloat(el.value || 0); });
    document.getElementById('q4iSumDr').textContent = dr.toFixed(2);
    document.getElementById('q4iSumCr').textContent = cr.toFixed(2);
    var balanced = dr > 0 && Math.abs(dr - cr) < 0.001;
    var badge = document.getElementById('q4iBalBadge');
    badge.className = 'label ' + (balanced ? 'label-success' : 'label-danger');
    badge.textContent = balanced ? 'BALANCED ✔' : 'DIFF: ' + Math.abs(dr - cr).toFixed(2);
    document.getElementById('q4iSubmitJBtn').disabled = !balanced;
}
function q4iAddLine() {
    var tbody = document.querySelector('#q4iJournalLinesTbl tbody');
    var first = tbody.querySelector('.q4i-jline-row');
    var clone = first.cloneNode(true);
    clone.querySelectorAll('input').forEach(function(inp) { inp.value = (inp.type === 'number' ? '0' : ''); });
    tbody.appendChild(clone);
    q4iRecalcJournal();
}
function q4iRemoveLine(btn) {
    var tbody = document.querySelector('#q4iJournalLinesTbl tbody');
    if (tbody.querySelectorAll('.q4i-jline-row').length > 2) {
        btn.closest('tr').remove();
        q4iRecalcJournal();
    }
}
function q4iOpenReverseModal(id, jno) {
    document.getElementById('q4i_rev_jid').value = id;
    document.getElementById('q4i_rev_jno').textContent = jno;
    $('#q4iReverseModal').modal('show');
}
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash && typeof jQuery !== 'undefined') {
        var $tabLink = jQuery('.nav-tabs a[href="' + window.location.hash + '"]');
        if ($tabLink.length) { $tabLink.tab('show'); }
    }
});
</script>
<?php init_tail(); ?>
</body>
</html>
