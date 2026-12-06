<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-4">
                    <h4 class="tw-mt-0 tw-font-semibold tw-text-lg tw-text-neutral-700">
                        <i class="fa fa-chart-line tw-mr-2 text-primary"></i><?= _l('perfex_saas_q4i_analytics'); ?>
                    </h4>
                    <div class="tw-flex tw-gap-2">
                        <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/packages'); ?>" class="btn btn-default btn-sm"><?= _l('perfex_saas_packages'); ?></a>
                        <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/companies'); ?>" class="btn btn-default btn-sm"><?= _l('perfex_saas_tenants'); ?></a>
                        <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons'); ?>" class="btn btn-default btn-sm"><?= _l('perfex_saas_q4i_coupons'); ?></a>
                        <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates'); ?>" class="btn btn-default btn-sm"><?= _l('perfex_saas_q4i_affiliates'); ?></a>
                    </div>
                </div>
            </div>

            <!-- Primary KPI Cards -->
            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0">
                    <div class="panel-body">
                        <span class="text-muted tw-text-xs tw-uppercase tw-font-semibold"><?= _l('perfex_saas_q4i_mrr'); ?></span>
                        <h3 class="tw-my-1 tw-font-bold text-success"><?= app_format_money($analytics['mrr'], $currency); ?></h3>
                        <small class="text-muted"><?= _l('perfex_saas_q4i_arr'); ?>: <strong><?= app_format_money($analytics['arr'], $currency); ?></strong></small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0">
                    <div class="panel-body">
                        <span class="text-muted tw-text-xs tw-uppercase tw-font-semibold"><?= _l('perfex_saas_q4i_total_collected'); ?></span>
                        <h3 class="tw-my-1 tw-font-bold text-primary"><?= app_format_money($analytics['total_collected'], $currency); ?></h3>
                        <small class="text-muted"><?= _l('perfex_saas_q4i_arpu'); ?>: <strong><?= app_format_money($analytics['arpu'], $currency); ?></strong></small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0">
                    <div class="panel-body">
                        <span class="text-muted tw-text-xs tw-uppercase tw-font-semibold"><?= _l('perfex_saas_q4i_active_vs_trial'); ?></span>
                        <h3 class="tw-my-1 tw-font-bold"><?= (int) $analytics['active_paying']; ?> <small class="text-muted">/ <?= (int) $analytics['on_trial']; ?> <?= _l('perfex_saas_q4i_trials'); ?></small></h3>
                        <small class="text-muted"><?= _l('perfex_saas_q4i_trial_conversion'); ?>: <strong class="text-info"><?= $analytics['trial_conversion_rate']; ?>%</strong></small>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 tw-mb-4">
                <div class="panel_s tw-mb-0">
                    <div class="panel-body">
                        <span class="text-muted tw-text-xs tw-uppercase tw-font-semibold"><?= _l('perfex_saas_q4i_churn_rate'); ?></span>
                        <h3 class="tw-my-1 tw-font-bold <?= $analytics['churn_rate'] > 10 ? 'text-danger' : 'text-warning'; ?>"><?= $analytics['churn_rate']; ?>%</h3>
                        <small class="text-muted"><?= _l('perfex_saas_q4i_total_tenants'); ?>: <strong><?= (int) $analytics['total_tenants']; ?></strong> (<?= (int) $analytics['cancelled_subs']; ?> <?= _l('perfex_saas_q4i_cancelled'); ?>)</small>
                    </div>
                </div>
            </div>

            <!-- 6-Month Revenue & Signup Trend Chart -->
            <div class="col-md-8 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-4 tw-font-semibold"><?= _l('perfex_saas_q4i_revenue_signup_trend'); ?></h4>
                        <div style="height: 300px; position: relative;">
                            <canvas id="q4iSaasGrowthChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Growth & Retention Breakdown -->
            <div class="col-md-4 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-4 tw-font-semibold"><?= _l('perfex_saas_q4i_growth_breakdown'); ?></h4>
                        <ul class="list-group tw-mb-0">
                            <li class="list-group-item tw-flex tw-justify-between">
                                <span><?= _l('perfex_saas_q4i_active_workspaces'); ?></span>
                                <strong class="text-success"><?= (int) $analytics['active_tenants']; ?></strong>
                            </li>
                            <li class="list-group-item tw-flex tw-justify-between">
                                <span><?= _l('perfex_saas_q4i_overdue_subs'); ?></span>
                                <strong class="text-warning"><?= (int) $analytics['overdue_subs']; ?></strong>
                            </li>
                            <li class="list-group-item tw-flex tw-justify-between">
                                <span><?= _l('perfex_saas_q4i_coupon_redemptions'); ?> (<?= (int) $analytics['total_redemptions']; ?>)</span>
                                <strong><?= app_format_money($analytics['total_discounts_given'], $currency); ?></strong>
                            </li>
                            <li class="list-group-item tw-flex tw-justify-between">
                                <span><?= _l('perfex_saas_q4i_aff_commissions_total'); ?></span>
                                <strong><?= app_format_money($analytics['total_commissions'], $currency); ?></strong>
                            </li>
                            <li class="list-group-item tw-flex tw-justify-between">
                                <span><?= _l('perfex_saas_q4i_aff_pending_payouts'); ?></span>
                                <strong class="text-danger"><?= app_format_money($analytics['pending_payouts'], $currency); ?></strong>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Plan Performance Table -->
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-4 tw-font-semibold"><?= _l('perfex_saas_q4i_plan_performance'); ?></h4>
                        <div class="table-responsive">
                            <table class="table dt-table">
                                <thead>
                                    <tr>
                                        <th><?= _l('perfex_saas_package'); ?></th>
                                        <th><?= _l('perfex_saas_price'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_active_subscribers'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_mrr'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_total_collected'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($analytics['plan_breakdown'] as $plan) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($plan['name']); ?></strong></td>
                                            <td><?= app_format_money($plan['price'], $currency); ?></td>
                                            <td><?= (int) $plan['subscribers']; ?></td>
                                            <td class="text-success"><strong><?= app_format_money($plan['mrr'], $currency); ?></strong></td>
                                            <td><?= app_format_money($plan['collected'], $currency); ?></td>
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
<script>
document.addEventListener('DOMContentLoaded', function() {
    var canvas = document.getElementById('q4iSaasGrowthChart');
    if (!canvas || typeof Chart === 'undefined') return;

    var chartData = <?= json_encode($analytics['chart']); ?>;
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: '<?= _l('perfex_saas_q4i_revenue'); ?> (<?= html_escape($currency->name); ?>)',
                    data: chartData.revenue,
                    backgroundColor: 'rgba(8, 120, 248, 0.75)',
                    borderColor: '#0878F8',
                    borderWidth: 1,
                    yAxisID: 'y-rev'
                },
                {
                    label: '<?= _l('perfex_saas_q4i_new_tenants'); ?>',
                    data: chartData.signups,
                    type: 'line',
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.15)',
                    tension: 0.3,
                    fill: false,
                    yAxisID: 'y-signups'
                }
            ]
        },
        options: {
            maintainAspectRatio: false,
            scales: {
                yAxes: [
                    { id: 'y-rev', type: 'linear', position: 'left', ticks: { beginAtZero: true } },
                    { id: 'y-signups', type: 'linear', position: 'right', gridLines: { drawOnChartArea: false }, ticks: { beginAtZero: true, stepSize: 1 } }
                ]
            }
        }
    });
});
</script>
</body>
</html>
