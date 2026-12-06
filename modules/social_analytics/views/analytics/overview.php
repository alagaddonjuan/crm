<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php if (empty($is_client_portal)) { init_head(); } ?>

<link rel="stylesheet" href="<?php echo module_dir_url('social_analytics', 'assets/css/social_analytics.css'); ?>?v=2.2">
<script src="<?php echo module_dir_url('social_analytics', 'assets/js/apexcharts.min.js'); ?>"></script>
<script src="<?php echo module_dir_url('social_analytics', 'assets/js/sa_charts.js'); ?>"></script>

<?php if (empty($is_client_portal)) { ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
<?php } ?>

                <!-- Top Filter Bar -->
                <?php $this->load->view('social_analytics/analytics/filter_bar'); ?>

                <!-- KPI Cards Grid -->
                <div class="row">
                    <!-- Total Posts -->
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-pencil-square-o sa-kpi-icon"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_posts_published'); ?></div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['total_posts']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['total_posts']['delta']['direction']; ?>">
                                    <?php echo $kpis['total_posts']['delta']['formatted']; ?>
                                </span>
                                <span>vs prev</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Reactions -->
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-heart-o sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_likes'); ?></div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['total_reactions']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['total_reactions']['delta']['direction']; ?>">
                                    <?php echo $kpis['total_reactions']['delta']['formatted']; ?>
                                </span>
                                <span>vs prev</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Shares -->
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-share-square-o sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_shares'); ?></div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['total_shares']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['total_shares']['delta']['direction']; ?>">
                                    <?php echo $kpis['total_shares']['delta']['formatted']; ?>
                                </span>
                                <span>vs prev</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Comments -->
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-comments-o sa-kpi-icon text-info"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_comments'); ?></div>
                            <div class="sa-kpi-value text-info"><?php echo number_format($kpis['total_comments']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['total_comments']['delta']['direction']; ?>">
                                    <?php echo $kpis['total_comments']['delta']['formatted']; ?>
                                </span>
                                <span>vs prev</span>
                            </div>
                        </div>
                    </div>

                    <!-- Engagement / Post Ratio -->
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-pie-chart sa-kpi-icon text-warning"></i>
                            <div class="sa-kpi-title">Eng. / Post Ratio</div>
                            <div class="sa-kpi-value text-warning"><?php echo number_format($kpis['eng_per_post']['value'], 1); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['eng_per_post']['delta']['direction']; ?>">
                                    <?php echo $kpis['eng_per_post']['delta']['formatted']; ?>
                                </span>
                                <span>vs prev</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Impressions -->
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-eye sa-kpi-icon text-primary"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_impressions'); ?></div>
                            <div class="sa-kpi-value text-primary"><?php echo number_format($kpis['total_impressions']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['total_impressions']['delta']['direction']; ?>">
                                    <?php echo $kpis['total_impressions']['delta']['formatted']; ?>
                                </span>
                                <span>vs prev</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Perfex CRM Lead & Revenue Attribution Card (Value-Add Feature 1) -->
                <?php if (isset($attribution)) { ?>
                    <div class="panel_s sa-surface-panel" style="border-left: 4px solid #22c55e !important;">
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-3 col-sm-6">
                                    <h4 class="bold text-success no-margin"><i class="fa fa-bullseye mright5"></i>CRM Attributed Leads</h4>
                                    <div class="sa-attr-number mtop5"><?php echo number_format($attribution['attributed_leads']); ?></div>
                                    <p class="text-muted small mtop5">Tracked via social campaign tags</p>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <h4 class="bold text-primary no-margin"><i class="fa fa-money mright5"></i>Attributed Invoiced Revenue</h4>
                                    <div class="sa-attr-number mtop5">$<?php echo number_format($attribution['attributed_revenue'], 2); ?></div>
                                    <p class="text-muted small mtop5">Closed invoices from workspace clients</p>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <h4 class="bold text-info no-margin"><i class="fa fa-exchange mright5"></i>Lead Conversion Rate</h4>
                                    <div class="sa-attr-number mtop5"><?php echo number_format($attribution['conversion_rate'], 1); ?>%</div>
                                    <p class="text-muted small mtop5">Leads converted to active paying deals</p>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <h4 class="bold text-warning no-margin"><i class="fa fa-line-chart mright5"></i>Estimated Campaign ROI</h4>
                                    <div class="sa-attr-number mtop5"><?php echo number_format($attribution['campaign_roi'], 1); ?>%</div>
                                    <p class="text-muted small mtop5">Social revenue vs estimated ad/time spend</p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Main Chart: Daily Impression & Engagement Trend -->
                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <div>
                            <h4 class="sa-chart-title"><i class="fa fa-area-chart mright5 text-info"></i>Daily Post Impression & Engagement Trend</h4>
                            <p class="sa-chart-subtitle">Aggregated reach and user interactions over the selected time window</p>
                        </div>
                    </div>
                    <div class="sa-chart-body">
                        <div id="chart_overview_trend"></div>
                    </div>
                </div>

                <!-- Platform Engagement Breakdown Cards -->
                <h4 class="sa-section-heading mbot15"><i class="fa fa-th-large mright5"></i>Platform Engagement Breakdown</h4>
                <div class="sa-breakdown-grid">
                    <?php
                    $platform_icons = [
                        'facebook'  => ['short' => 'fb', 'title' => 'Facebook'],
                        'instagram' => ['short' => 'ig', 'title' => 'Instagram'],
                        'threads'   => ['short' => 'th', 'title' => 'Threads'],
                        'tiktok'    => ['short' => 'tt', 'title' => 'TikTok'],
                        'x'         => ['short' => 'x',  'title' => 'X (Twitter)'],
                        'youtube'   => ['short' => 'yt', 'title' => 'YouTube'],
                        'linkedin'  => ['short' => 'li', 'title' => 'LinkedIn'],
                    ];

                    $breakdown_map = [];
                    foreach ($platform_breakdown as $pb) {
                        $breakdown_map[$pb['platform']] = $pb;
                    }

                    foreach ($platform_icons as $pkey => $pmeta) {
                        $pdata = $breakdown_map[$pkey] ?? ['platform_engagements' => 0, 'platform_impressions' => 0, 'platform_posts' => 0, 'platform_followers' => 0, 'connected_count' => 0];
                        $conn_cnt = (int)($connected_counts[$pkey] ?? ($pdata['connected_count'] ?? 0));
                        $card_href = empty($is_client_portal) ? admin_url('social_analytics/platform/' . $pkey) : '#';
                    ?>
                        <a href="<?php echo $card_href; ?>" style="text-decoration:none; display:block;">
                            <div class="sa-kpi-card text-center" style="padding: 16px 10px; <?php echo $conn_cnt > 0 ? 'border-bottom:3px solid #10b981;' : ''; ?>">
                                <div class="sa-brand-icon-circle <?php echo $pmeta['short']; ?>">
                                    <?php echo function_exists('sa_platform_svg') ? sa_platform_svg($pkey, 20) : ''; ?>
                                </div>
                                <h5 class="sa-breakdown-title mtop5 mbot5"><?php echo $pmeta['title']; ?></h5>
                                <div style="margin-bottom:6px;">
                                    <?php if ($conn_cnt > 0) { ?>
                                        <span class="label label-success" style="font-size:10px; background:#d1fae5; color:#065f46; border:1px solid #a7f3d0;">Connected (<?php echo $conn_cnt; ?>)</span>
                                    <?php } else { ?>
                                        <span class="label label-default" style="font-size:10px; background:#f1f5f9; color:#64748b;">Not Connected</span>
                                    <?php } ?>
                                </div>
                                <div class="sa-breakdown-count"><?php echo number_format($pdata['platform_engagements']); ?></div>
                                <div class="text-muted small">Engagements</div>
                                <div class="text-muted small mtop5"><?php echo number_format($pdata['platform_impressions']); ?> Imp. | <?php echo (int)$pdata['platform_posts']; ?> Posts</div>
                            </div>
                        </a>
                    <?php } ?>
                </div>

                <!-- Account Performance Comparison Matrix Table -->
                <div class="panel_s sa-surface-panel mtop15">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px;">
                            <h4 class="font-bold no-margin"><i class="fa fa-table mright5 text-info"></i>Account Performance Comparison Matrix</h4>
                            <?php if (empty($is_client_portal)) { ?>
                                <a href="<?php echo admin_url('social_analytics/publisher'); ?>" class="btn btn-primary btn-xs">
                                    <i class="fa fa-plus mright5"></i>Create Post
                                </a>
                            <?php } ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="5" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Account</th>
                                        <th>Platform</th>
                                        <th>Workspace</th>
                                        <th>Audience</th>
                                        <th>Impressions</th>
                                        <th>Engagements</th>
                                        <th>Engagement Rate</th>
                                        <th>Posts Published</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($account_comparison)) {
                                        foreach ($account_comparison as $acc) {
                                            $imp = (int)($acc['total_impressions'] ?? 0);
                                            $eng = (int)($acc['total_engagements'] ?? 0);
                                            $rate = ($imp > 0) ? round(($eng / $imp) * 100, 2) : 0;
                                    ?>
                                        <tr>
                                            <td><strong><?php echo html_escape($acc['account_name']); ?></strong> <small class="text-muted">(<?php echo html_escape($acc['account_external_id']); ?>)</small></td>
                                            <td><?php echo function_exists('sa_platform_badge') ? sa_platform_badge($acc['platform']) : ucfirst(html_escape($acc['platform'])); ?></td>
                                            <td><span class="label label-default" style="background:#e2e8f0;color:#0f172a;"><?php echo html_escape($acc['workspace_name']); ?></span></td>
                                            <td><?php echo number_format($acc['current_followers'] ?? 0); ?></td>
                                            <td><?php echo number_format($imp); ?></td>
                                            <td><strong><?php echo number_format($eng); ?></strong></td>
                                            <td><span class="label label-info"><?php echo number_format($rate, 2); ?>%</span></td>
                                            <td><?php echo (int)($acc['total_posts'] ?? 0); ?></td>
                                        </tr>
                                    <?php }
                                    } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

<?php if (empty($is_client_portal)) { ?>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<?php } ?>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var categories = <?php echo json_encode($chart_categories ?? []); ?>;
        var impressions = <?php echo json_encode($chart_impressions ?? []); ?>;
        var engagements = <?php echo json_encode($chart_engagements ?? []); ?>;

        SA_Charts.renderAreaChart('chart_overview_trend', categories, [{
            name: 'Impressions',
            data: impressions
        }, {
            name: 'Engagements',
            data: engagements
        }], {
            colors: ['#03a9f4', '#2ed573'],
            height: 320
        });
    });
</script>

