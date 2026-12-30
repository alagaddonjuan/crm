<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'executive'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <?php
            $totSales = 0.0; $totProfit = 0.0; $totImprest = 0.0;
            foreach ($comparison as $c) {
                $totSales   += (float) ($c['net_sales'] ?? 0);
                $totProfit  += (float) ($c['net_operating_profit'] ?? 0);
                $totImprest += (float) ($c['branch']->imprest_balance ?? 0);
            }
            ?>

            <!-- EXECUTIVE GROUP KPI STRIP -->
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="small text-muted">GROUP MTD NET SALES</span>
                    <h3 class="tw-my-1 tw-font-bold text-primary"><?= q4i_restaurant_money($totSales); ?></h3>
                    <small class="text-muted"><?= count($comparison); ?> operating outlet(s)</small>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="small text-muted">GROUP OPERATING PROFIT</span>
                    <h3 class="tw-my-1 tw-font-bold <?= $totProfit >= 0 ? 'text-success' : 'text-danger'; ?>"><?= q4i_restaurant_money($totProfit); ?></h3>
                    <small class="text-muted">After COGS &amp; Petty Expenses</small>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="small text-muted">TOTAL IMPREST FLOAT ON HAND</span>
                    <h3 class="tw-my-1 tw-font-bold text-info"><?= q4i_restaurant_money($totImprest); ?></h3>
                    <small class="text-muted">Across branch petty wallets</small>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="small text-muted">ACTIVE LOANS (NEXT 30D DUE)</span>
                    <h3 class="tw-my-1 tw-font-bold text-warning"><?= q4i_restaurant_money($loan_summary['total_outstanding'] ?? 0); ?></h3>
                    <small class="text-muted">Due 30d: <?= q4i_restaurant_money($loan_summary['next_30d_repayment_due'] ?? 0); ?></small>
                </div></div>
            </div>

            <!-- AI OPERATIONS COPILOT + SHARED HYBRID WALLET -->
            <div class="col-md-6 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                            <h4 class="tw-my-0 tw-font-bold" style="color:#0B3A75;">
                                <i class="fa fa-robot text-primary tw-mr-1"></i>AI Operations Copilot
                            </h4>
                            <?php if ($ai_wallet) : ?>
                                <span class="label label-info">
                                    <?= $ai_wallet->ai_mode === 'managed_credits' ? 'AI Credits: ' . number_format((float) $ai_wallet->credit_balance, 1) : 'BYOK (' . strtoupper($ai_wallet->ai_mode) . ')'; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="small text-muted">
                            Analyzes live multi-branch P&amp;L, diesel anomalies, kitchen shrinkage, expiry batches, loans &amp; reviews.
                            <?php if ($has_acc_module) : ?>
                                <a href="<?= admin_url('q4i_accounting/ai_wallet'); ?>" target="_blank">Manage BYOK Key / Buy AI Credits &rarr;</a>
                            <?php endif; ?>
                        </p>

                        <?= form_open(admin_url('q4i_restaurant/ask_ai_advisor')); ?>
                            <div class="input-group">
                                <input type="text" name="question" class="form-control" required
                                       placeholder="e.g. Which branch has abnormal diesel spend or margin leakage this month?">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-wand-magic-sparkles"></i> Ask AI</button>
                                </span>
                            </div>
                        <?= form_close(); ?>

                        <?php if (!empty($ai_reply['answer'])) : ?>
                            <div class="well well-sm tw-mt-3 tw-mb-0" style="background:#f8fafc;white-space:pre-line;">
                                <div class="small text-muted tw-mb-1">
                                    Mode: <strong><?= html_escape($ai_reply['mode']); ?></strong>
                                    <?php if ((float) ($ai_reply['credits_charged'] ?? 0) > 0) : ?>
                                        &middot; Credits Charged: <?= number_format((float) $ai_reply['credits_charged'], 2); ?>
                                    <?php endif; ?>
                                </div>
                                <?= html_escape($ai_reply['answer']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- WAITER SALES & RATING LEADERBOARD -->
            <div class="col-md-6 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-trophy text-warning tw-mr-1"></i>Waiter Sales &amp; Satisfaction Leaderboard (MTD)
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-condensed table-hover">
                                <thead>
                                    <tr><th>Waiter</th><th class="text-right">Orders</th><th class="text-right">Total Sales</th><th class="text-right">Avg Ticket</th><th class="text-center">Rating</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($leaderboard)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No attributed staff orders yet this month.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($leaderboard as $w) : ?>
                                            <tr>
                                                <td><strong><?= html_escape($w['staff_name']); ?></strong></td>
                                                <td class="text-right"><?= (int) $w['orders_served']; ?></td>
                                                <td class="text-right"><?= q4i_restaurant_money($w['total_sales']); ?></td>
                                                <td class="text-right"><?= q4i_restaurant_money($w['avg_ticket']); ?></td>
                                                <td class="text-center">
                                                    <?php if ($w['avg_rating'] !== null) : ?>
                                                        <span class="label label-<?= $w['avg_rating'] >= 4.0 ? 'success' : ($w['avg_rating'] <= 3.0 ? 'danger' : 'warning'); ?>">
                                                            <?= number_format($w['avg_rating'], 1); ?> &#9733; (<?= (int) $w['rating_count']; ?>)
                                                        </span>
                                                    <?php else : ?>
                                                        <small class="text-muted">--</small>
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

            <!-- GUEST FEEDBACK & 3-STAR URGENT RECOVERY QUEUE -->
            <div class="col-md-6 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-star-half-stroke text-danger tw-mr-1"></i>Guest Reviews &amp; 3-Star Recovery Escalations
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-condensed table-bordered">
                                <thead><tr><th>Order / Branch</th><th>Rating</th><th>Comment / Coupon</th><th>Status</th></tr></thead>
                                <tbody>
                                    <?php if (empty($feedback_rows)) : ?>
                                        <tr><td colspan="4" class="text-center text-muted">No diner ratings recorded yet.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($feedback_rows as $fb) : ?>
                                            <tr>
                                                <td><strong><?= html_escape($fb->order_number); ?></strong><br><small class="text-muted"><?= html_escape($fb->branch_name); ?></small></td>
                                                <td>
                                                    <span class="label label-<?= $fb->sentiment === 'positive' ? 'success' : ($fb->sentiment === 'negative' ? 'danger' : 'warning'); ?>">
                                                        <?= number_format((float) $fb->avg_rating, 1); ?> / 5
                                                    </span>
                                                </td>
                                                <td>
                                                    <?= html_escape($fb->comment ?: 'No comment'); ?>
                                                    <?php if (!empty($fb->reward_coupon_code)) : ?>
                                                        <br><small class="text-danger">Gift Code: <code><?= html_escape($fb->reward_coupon_code); ?></code></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($fb->ticket_status === 'escalated') : ?>
                                                        <?= form_open(admin_url('q4i_restaurant/resolve_feedback/' . (int) $fb->id)); ?>
                                                            <button type="submit" class="btn btn-xs btn-danger">Mark Resolved</button>
                                                        <?= form_close(); ?>
                                                    <?php else : ?>
                                                        <span class="label label-default"><?= strtoupper($fb->ticket_status); ?></span>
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

            <!-- NIGERIAN NRS E-INVOICING COMPLIANCE (B2C CONSOLIDATED vs B2B >= ₦50k) -->
            <div class="col-md-6 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold" style="color:#0B3A75;">
                                <i class="fa fa-file-invoice text-success tw-mr-1"></i>NRS E-Invoicing Compliance (<?= html_escape($nrs_summary['date'] ?? $nrs_date); ?>)
                            </h4>
                            <form method="get" class="form-inline">
                                <input type="date" name="nrs_date" class="form-control input-sm" value="<?= html_escape($nrs_date); ?>" onchange="this.form.submit()">
                            </form>
                        </div>

                        <strong class="small text-muted">B2C DAILY CONSOLIDATED RETAIL SUMMARY (&lt; NGN 50,000)</strong>
                        <table class="table table-condensed table-bordered tw-mt-1 tw-mb-3">
                            <thead><tr><th>Fiscal Batch Ref</th><th>Tickets</th><th class="text-right">VAT 7.5%</th><th class="text-right">Gross Total</th></tr></thead>
                            <tbody>
                                <?php if (empty($nrs_summary['b2c_summaries'])) : ?>
                                    <tr><td colspan="4" class="text-center text-muted">No B2C retail orders on this date.</td></tr>
                                <?php else : ?>
                                    <?php foreach (($nrs_summary['b2c_summaries'] ?? []) as $b2c) : ?>
                                        <tr>
                                            <td><code><?= html_escape($b2c['fiscal_batch_ref']); ?></code></td>
                                            <td><?= (int) $b2c['ticket_count']; ?></td>
                                            <td class="text-right"><?= q4i_restaurant_money($b2c['vat_amount']); ?></td>
                                            <td class="text-right"><strong><?= q4i_restaurant_money($b2c['gross_total']); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <strong class="small text-muted">B2B / HIGH-VALUE (&ge; NGN 50,000) INDIVIDUAL IRN QUEUE</strong>
                        <table class="table table-condensed table-bordered tw-mt-1">
                            <thead><tr><th>Order</th><th class="text-right">Total</th><th>NRS Status</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php if (empty($nrs_summary['b2b_invoices'])) : ?>
                                    <tr><td colspan="4" class="text-center text-muted">No qualifying B2B orders on this date.</td></tr>
                                <?php else : ?>
                                    <?php foreach (($nrs_summary['b2b_invoices'] ?? []) as $b2b) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($b2b['order_number']); ?></strong><br><small><?= html_escape($b2b['customer_name']); ?></small></td>
                                            <td class="text-right"><?= q4i_restaurant_money($b2b['total']); ?></td>
                                            <td><span class="label label-<?= $b2b['perfex_invoice_id'] > 0 ? 'success' : 'warning'; ?>"><?= html_escape($b2b['nrs_status']); ?></span></td>
                                            <td>
                                                <?php if ($b2b['perfex_invoice_id'] > 0) : ?>
                                                    <a href="<?= admin_url('invoices/list_invoices/' . (int) $b2b['perfex_invoice_id']); ?>" class="btn btn-xs btn-default">View Invoice</a>
                                                <?php else : ?>
                                                    <?= form_open(admin_url('q4i_restaurant/sync_nrs_b2b_invoice/' . (int) $b2b['order_id'])); ?>
                                                        <button type="submit" class="btn btn-xs btn-info">Sync IRN Invoice</button>
                                                    <?= form_close(); ?>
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
<?php init_tail(); ?>
