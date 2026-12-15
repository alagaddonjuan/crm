<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'night_audit'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- One-Click Night Audit ("Cash Up") -->
            <div class="col-md-5 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-moon text-primary tw-mr-1"></i>One-Click Night Audit ("Cash Up")
                        </h4>
                        <form method="get" class="form-inline tw-mb-3">
                            <select name="branch_id" class="form-control input-sm" onchange="this.form.submit()">
                                <?php foreach ($branches as $b) : ?>
                                    <option value="<?= (int) $b->id; ?>" <?= (int) $b->id === (int) $active_branch_id ? 'selected' : ''; ?>>
                                        <?= html_escape($b->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="date" name="audit_date" class="form-control input-sm" value="<?= html_escape($audit_date); ?>" onchange="this.form.submit()">
                        </form>

                        <?php if (!empty($expected)) : ?>
                            <div class="well well-sm" style="background:#f8fafc;">
                                <div><strong>Expected Cash Drawer:</strong> <?= q4i_restaurant_money($expected['expected_cash']); ?></div>
                                <div><strong>Expected POS / Transfer:</strong> <?= q4i_restaurant_money($expected['expected_pos_transfer']); ?></div>
                                <div><strong>Est. Daily COGS:</strong> <?= q4i_restaurant_money($expected['estimated_cogs']); ?></div>
                            </div>
                        <?php endif; ?>

                        <?= form_open(admin_url('q4i_restaurant/close_night_audit')); ?>
                            <input type="hidden" name="branch_id" value="<?= (int) $active_branch_id; ?>">
                            <input type="hidden" name="audit_date" value="<?= html_escape($audit_date); ?>">
                            <div class="form-group">
                                <label>Shift Cashier (Accountable for Variance)</label>
                                <select name="cashier_staff_id" class="form-control">
                                    <?php foreach ($staff_list as $st) : ?>
                                        <option value="<?= (int) $st->staffid; ?>" <?= (int) $st->staffid === (int) get_staff_user_id() ? 'selected' : ''; ?>>
                                            <?= html_escape($st->firstname . ' ' . $st->lastname); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-xs-6 form-group">
                                    <label>Physical Cash Counted *</label>
                                    <input type="number" step="0.01" name="counted_cash" class="form-control" required value="<?= (float) ($expected['expected_cash'] ?? 0); ?>">
                                </div>
                                <div class="col-xs-6 form-group">
                                    <label>POS/Transfer Slips Total *</label>
                                    <input type="number" step="0.01" name="counted_pos_slips" class="form-control" required value="<?= (float) ($expected['expected_pos_transfer'] ?? 0); ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Manager Closing Notes</label>
                                <input type="text" name="notes" class="form-control" placeholder="Shift handoff notes">
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Close Shift, Post GL &amp; Log Any Shortage</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <!-- Monthly Asset Depreciation -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h5 class="tw-mt-0 tw-font-bold">Fixed Asset Depreciation (AssetCentral &rarr; GL)</h5>
                        <?= form_open(admin_url('q4i_restaurant/run_depreciation'), ['class' => 'form-inline']); ?>
                            <input type="month" name="month_code" class="form-control input-sm" value="<?= date('Y-m'); ?>">
                            <button type="submit" class="btn btn-default btn-sm">Post Monthly Depreciation</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Audit History, Loan Amortization & Morning Brief -->
            <div class="col-md-7 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">Closed Night Audits &amp; Staff Shortage IOUs</h4>
                        <div class="table-responsive">
                            <table class="table table-condensed table-bordered">
                                <thead>
                                    <tr>
                                        <th>Date / Branch</th>
                                        <th class="text-right">Expected Cash</th>
                                        <th class="text-right">Counted Cash</th>
                                        <th class="text-right">Variance</th>
                                        <th>GL / Staff IOU</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_audits)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No night audits closed yet.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($recent_audits as $na) : ?>
                                            <tr>
                                                <td><strong><?= html_escape($na->audit_date); ?></strong><br><small><?= html_escape($na->branch_name); ?></small></td>
                                                <td class="text-right"><?= q4i_restaurant_money($na->expected_cash); ?></td>
                                                <td class="text-right"><?= q4i_restaurant_money($na->counted_cash); ?></td>
                                                <td class="text-right">
                                                    <strong class="<?= (float) $na->cash_variance < 0 ? 'text-danger' : 'text-success'; ?>">
                                                        <?= q4i_restaurant_money($na->cash_variance); ?>
                                                    </strong>
                                                </td>
                                                <td>
                                                    GL #<?= (int) $na->gl_journal_id; ?>
                                                    <?php if ((int) $na->hrp_iou_id > 0) : ?>
                                                        <span class="label label-danger">IOU #<?= (int) $na->hrp_iou_id; ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Loans, Investor Notes & Staff Advances Portfolio -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">Loans, Investor Notes &amp; Advances</h4>
                        <div class="row tw-mb-3">
                            <div class="col-xs-4"><small class="text-muted">TOTAL OUTSTANDING</small><div class="tw-font-bold"><?= q4i_restaurant_money($loan_summary['total_outstanding']); ?></div></div>
                            <div class="col-xs-4"><small class="text-muted">NEXT 30D DUE</small><div class="tw-font-bold text-warning"><?= q4i_restaurant_money($loan_summary['next_30d_repayment_due']); ?></div></div>
                            <div class="col-xs-4"><small class="text-muted">WEIGHTED RATE</small><div class="tw-font-bold"><?= number_format($loan_summary['weighted_avg_interest_pct'], 2); ?>% p.a.</div></div>
                        </div>

                        <?= form_open(admin_url('q4i_restaurant/create_loan'), ['class' => 'well well-sm']); ?>
                            <div class="row">
                                <div class="col-sm-3"><input type="text" name="lender_or_staff" class="form-control input-sm" placeholder="Lender / Bank *" required></div>
                                <div class="col-sm-2">
                                    <select name="loan_type" class="form-control input-sm">
                                        <option value="bank_loan">Bank Loan</option>
                                        <option value="investor_note">Investor Note</option>
                                        <option value="staff_advance">Staff Advance</option>
                                    </select>
                                </div>
                                <div class="col-sm-2"><input type="number" name="principal_amount" class="form-control input-sm" placeholder="Principal *" required></div>
                                <div class="col-sm-2"><input type="number" step="0.1" name="interest_rate_pct" class="form-control input-sm" placeholder="Rate %" value="18"></div>
                                <div class="col-sm-1"><input type="number" name="tenor_months" class="form-control input-sm" value="12" title="Months"></div>
                                <div class="col-sm-2"><button type="submit" class="btn btn-primary btn-sm btn-block">Add Facility</button></div>
                            </div>
                        <?= form_close(); ?>

                        <?php if (!empty($loans)) : ?>
                            <table class="table table-condensed">
                                <thead><tr><th>Facility</th><th class="text-right">Principal</th><th class="text-right">Monthly Pay</th><th class="text-right">Outstanding</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($loans as $ln) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($ln->lender_or_staff); ?></strong><br><small><?= (int) $ln->accrued_months; ?>/<?= (int) $ln->tenor_months; ?> months</small></td>
                                            <td class="text-right"><?= q4i_restaurant_money($ln->principal_amount); ?></td>
                                            <td class="text-right"><?= q4i_restaurant_money($ln->monthly_payment); ?></td>
                                            <td class="text-right"><strong><?= q4i_restaurant_money($ln->outstanding_principal); ?></strong></td>
                                            <td>
                                                <?php if ($ln->status === 'active') : ?>
                                                    <?= form_open(admin_url('q4i_restaurant/accrue_loan_month/' . (int) $ln->id)); ?>
                                                        <button type="submit" class="btn btn-xs btn-success">Accrue Next Month</button>
                                                    <?= form_close(); ?>
                                                <?php else : ?>
                                                    <span class="label label-success">PAID OFF</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 6:00 AM MD Morning Brief Preview -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">6:00 AM MD Morning Brief Preview</h4>
                        <?= $morning_brief['html'] ?? '<p class="text-muted">No brief available.</p>'; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
