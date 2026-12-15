<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'petty_cash'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- Branch Switcher & Imprest Wallet KPIs -->
            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="small text-muted">ACTIVE BRANCH WALLET</label>
                                <div class="tw-flex tw-gap-2 tw-items-center">
                                    <form method="get" action="<?= admin_url('q4i_restaurant/petty_cash'); ?>" class="form-inline">
                                        <select name="branch_id" class="form-control input-sm" onchange="this.form.submit()">
                                            <?php foreach ($branches as $b) : ?>
                                                <option value="<?= (int) $b->id; ?>" <?= (int) $b->id === (int) $active_branch_id ? 'selected' : ''; ?>>
                                                    <?= html_escape($b->name); ?> (<?= html_escape($b->branch_code); ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </div>
                            </div>
                            <?php if ($wallet) : ?>
                            <div class="col-md-3">
                                <span class="small text-muted">CURRENT IMPREST BALANCE</span>
                                <h3 class="tw-my-1 tw-font-bold <?= $wallet->is_low_alert ? 'text-danger' : 'text-success'; ?>">
                                    <?= q4i_restaurant_money($wallet->current_balance); ?>
                                </h3>
                                <small class="text-muted">Float Cap: <?= q4i_restaurant_money($wallet->float_limit); ?></small>
                            </div>
                            <div class="col-md-2">
                                <span class="small text-muted">REIMBURSEMENT DUE</span>
                                <h3 class="tw-my-1 tw-font-bold text-warning"><?= q4i_restaurant_money($wallet->reimbursement_needed); ?></h3>
                                <small class="text-muted">Low alert &le; <?= q4i_restaurant_money($wallet->low_threshold); ?></small>
                            </div>
                            <div class="col-md-3">
                                <?php if (is_admin() || staff_can('md_owner', 'q4i_restaurant') || staff_can('accountant', 'q4i_restaurant')) : ?>
                                    <?= form_open(admin_url('q4i_restaurant/replenish_petty_wallet'), ['class' => 'form-inline tw-mt-3']); ?>
                                        <input type="hidden" name="branch_id" value="<?= (int) $active_branch_id; ?>">
                                        <input type="number" step="500" name="topup_amount" class="form-control input-sm" style="width:120px;" placeholder="Top-up NGN" value="<?= round((float) $wallet->reimbursement_needed, 2); ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Replenish</button>
                                    <?= form_close(); ?>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Left Column: Submit Zero-Trust Requisition -->
            <div class="col-md-4 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-lock text-primary tw-mr-1"></i>New Petty Cash Request
                        </h4>
                        <p class="small text-muted">
                            Zero-Trust Rules: Active vouchers with missing receipts or unreturned change automatically lock new requests.
                            Tier 1 &le; 10k (Mgr) · Tier 2 &le; 100k (Ops) · Tier 3 &gt; 100k / Capex (MD).
                        </p>
                        <?= form_open(admin_url('q4i_restaurant/submit_petty_req')); ?>
                            <input type="hidden" name="branch_id" value="<?= (int) $active_branch_id; ?>">
                            <div class="form-group">
                                <label>Expense Category *</label>
                                <select name="category" class="form-control" required>
                                    <option value="Diesel & Generator Fuel">Diesel &amp; Generator Fuel</option>
                                    <option value="Cooking Gas">Cooking Gas</option>
                                    <option value="Emergency Ingredients">Emergency Ingredients</option>
                                    <option value="Repairs & Maintenance">Repairs &amp; Maintenance</option>
                                    <option value="Dispatch Logistics">Dispatch Logistics</option>
                                    <option value="Cleaning & Misc">Cleaning &amp; Misc</option>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-xs-6 form-group">
                                    <label>Amount Requested (NGN) *</label>
                                    <input type="number" step="0.01" name="requested_amount" class="form-control" required min="1">
                                </div>
                                <div class="col-xs-6 form-group">
                                    <label>Qty Units (Liters/Kg/Pcs)</label>
                                    <input type="number" step="0.01" name="unit_qty" class="form-control" value="1" min="1">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Justification / Purpose *</label>
                                <input type="text" name="purpose" class="form-control" required placeholder="e.g. 100L Diesel top-up from certified station">
                            </div>
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" id="is_capex" name="is_capex" value="1">
                                <label for="is_capex">Capital / Equipment Purchase (Routes to Tier 3 MD)</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block tw-mt-3">Submit Requisition</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Voucher Lifecycle Queue -->
            <div class="col-md-8 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold" style="color:#0B3A75;">Petty Cash Requisition Queue</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>Voucher / Branch</th>
                                        <th>Category &amp; Qty</th>
                                        <th class="text-right">Requested</th>
                                        <th class="text-right">Spent / Change</th>
                                        <th>Status &amp; Controls</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($requisitions)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No petty cash vouchers recorded yet.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($requisitions as $r) : ?>
                                            <tr>
                                                <td>
                                                    <strong><?= html_escape($r->req_code); ?></strong>
                                                    <br><small class="text-muted"><?= html_escape($r->branch_name); ?> · Staff #<?= (int) $r->requester_staff_id; ?></small>
                                                    <br><span class="label label-default">Tier <?= (int) $r->required_tier; ?></span>
                                                    <?php if (!empty($r->anomaly_note)) : ?>
                                                        <div class="text-danger small tw-mt-1"><strong><i class="fa fa-triangle-exclamation"></i> <?= html_escape($r->anomaly_note); ?></strong></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?= html_escape($r->category); ?></strong> (Qty: <?= number_format((float) $r->unit_qty, 1); ?>)
                                                    <br><small class="text-muted"><?= html_escape($r->purpose); ?></small>
                                                </td>
                                                <td class="text-right"><strong><?= q4i_restaurant_money($r->requested_amount); ?></strong></td>
                                                <td class="text-right">
                                                    Spent: <?= q4i_restaurant_money($r->actual_spent); ?>
                                                    <br><small class="text-info">Change: <?= q4i_restaurant_money($r->change_returned); ?></small>
                                                </td>
                                                <td>
                                                    <span class="label label-<?= $r->status === 'closed' ? 'success' : ($r->status === 'change_due' ? 'danger' : 'warning'); ?>">
                                                        <?= html_escape(strtoupper($r->status)); ?>
                                                    </span>

                                                    <?php if ($r->status === 'pending_approval') : ?>
                                                        <?= form_open(admin_url('q4i_restaurant/approve_petty_req/' . (int) $r->id), ['class' => 'tw-mt-1']); ?>
                                                            <button type="submit" class="btn btn-xs btn-info">Approve (Tier <?= (int) $r->required_tier; ?>)</button>
                                                        <?= form_close(); ?>
                                                    <?php elseif ($r->status === 'approved') : ?>
                                                        <?= form_open(admin_url('q4i_restaurant/disburse_petty_req/' . (int) $r->id), ['class' => 'tw-mt-1']); ?>
                                                            <button type="submit" class="btn btn-xs btn-warning">Disburse Cash</button>
                                                        <?= form_close(); ?>
                                                    <?php elseif ($r->status === 'disbursed') : ?>
                                                        <?= form_open_multipart(admin_url('q4i_restaurant/settle_petty_evidence/' . (int) $r->id), ['class' => 'tw-mt-2']); ?>
                                                            <input type="number" step="0.01" name="actual_spent" class="form-control input-sm tw-mb-1" value="<?= (float) $r->requested_amount; ?>" required placeholder="Actual Spent">
                                                            <input type="file" name="evidence_file" class="tw-mb-1" style="font-size:11px;">
                                                            <label class="small"><input type="checkbox" name="manager_waiver" value="1"> Manager No-Receipt Waiver</label>
                                                            <button type="submit" class="btn btn-xs btn-primary btn-block">Submit Spend &amp; Receipt</button>
                                                        <?= form_close(); ?>
                                                    <?php elseif (in_array($r->status, ['change_due', 'ready_to_close'], true)) : ?>
                                                        <?= form_open(admin_url('q4i_restaurant/close_petty_req/' . (int) $r->id), ['class' => 'tw-mt-1']); ?>
                                                            <button type="submit" class="btn btn-xs btn-success">
                                                                Confirm Change &amp; Post GL
                                                            </button>
                                                        <?= form_close(); ?>
                                                    <?php elseif ($r->status === 'closed' && (int) $r->gl_journal_id > 0) : ?>
                                                        <div class="small text-muted tw-mt-1">GL #<?= (int) $r->gl_journal_id; ?></div>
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
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
