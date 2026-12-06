<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'reports'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12 tw-mb-3">
                <form method="get" class="form-inline">
                    <label class="tw-mr-2">Period:</label>
                    <input type="date" name="date_from" class="form-control input-sm" value="<?= html_escape($report['date_from']); ?>">
                    <input type="date" name="date_to" class="form-control input-sm" value="<?= html_escape($report['date_to']); ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Run Z-Report</button>
                    <button type="button" class="btn btn-default btn-sm" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
                </form>
            </div>

            <!-- KPI Cards -->
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="text-muted small">GROSS SALES (<?= (int) $report['total_orders']; ?> orders)</span>
                    <h3 class="tw-my-1 tw-font-bold text-primary"><?= q4i_restaurant_money($report['gross_sales']); ?></h3>
                    <small class="text-muted">Avg Ticket: <?= q4i_restaurant_money($report['avg_ticket']); ?></small>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="text-muted small">CASH &amp; DIGITAL COLLECTED</span>
                    <h3 class="tw-my-1 tw-font-bold text-success"><?= q4i_restaurant_money($report['total_collected']); ?></h3>
                    <small class="text-muted">Verified settlements</small>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="text-muted small">UNPAID / OPEN TABS</span>
                    <h3 class="tw-my-1 tw-font-bold text-warning"><?= q4i_restaurant_money($report['open_tabs_amount']); ?></h3>
                    <small class="text-muted">Pending table settlements</small>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0"><div class="panel-body">
                    <span class="text-muted small">VAT &amp; SERVICE CHARGE</span>
                    <h3 class="tw-my-1 tw-font-bold"><?= q4i_restaurant_money($report['total_vat'] + $report['total_service_charge']); ?></h3>
                    <small class="text-muted">VAT <?= q4i_restaurant_money($report['total_vat']); ?> · SC <?= q4i_restaurant_money($report['total_service_charge']); ?></small>
                </div></div>
            </div>

            <div class="col-md-6 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Sales by Payment Tender</h4>
                        <table class="table table-bordered">
                            <thead><tr><th>Method</th><th>Transactions</th><th>Total Collected</th></tr></thead>
                            <tbody>
                                <?php if (empty($report['by_payment_method'])) : ?>
                                    <tr><td colspan="3" class="text-muted text-center">No payments recorded in this period.</td></tr>
                                <?php else : foreach ($report['by_payment_method'] as $pm) : ?>
                                    <tr>
                                        <td><strong><?= strtoupper(str_replace('_', ' ', $pm->payment_method)); ?></strong></td>
                                        <td><?= (int) $pm->tx_count; ?></td>
                                        <td><?= q4i_restaurant_money($pm->total_amount); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>

                        <h5 class="tw-font-bold tw-mt-4">Sales by Order Channel</h5>
                        <table class="table table-condensed">
                            <thead><tr><th>Channel</th><th>Orders</th><th>Total</th></tr></thead>
                            <tbody>
                                <?php foreach ($report['by_channel'] as $ch => $stats) : ?>
                                    <tr>
                                        <td><?= ucfirst(str_replace('_', ' ', $ch)); ?></td>
                                        <td><?= (int) $stats['count']; ?></td>
                                        <td><?= q4i_restaurant_money($stats['total']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Top Selling Dishes</h4>
                        <table class="table table-striped">
                            <thead><tr><th>Dish / Item</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
                            <tbody>
                                <?php if (empty($report['top_dishes'])) : ?>
                                    <tr><td colspan="3" class="text-muted text-center">No dishes sold yet in this window.</td></tr>
                                <?php else : foreach ($report['top_dishes'] as $td) : ?>
                                    <tr>
                                        <td><?= html_escape($td->item_name); ?></td>
                                        <td><span class="label label-primary"><?= (int) $td->qty_sold; ?></span></td>
                                        <td><?= q4i_restaurant_money($td->revenue); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>

                        <?php if (!empty($report['low_stock_items'])) : ?>
                            <h5 class="tw-font-bold text-danger tw-mt-4">Low / Exhausted Portion Stock</h5>
                            <ul class="list-group tw-mb-0">
                                <?php foreach ($report['low_stock_items'] as $ls) : ?>
                                    <li class="list-group-item tw-flex tw-justify-between">
                                        <span><?= html_escape($ls->name); ?></span>
                                        <span class="label label-danger"><?= (int) $ls->portion_stock; ?> left</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
