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

                <!-- Top KPI Cards -->
                <div class="row">
                    <div class="col-md-4 col-sm-6 col-xs-12">
                        <div class="sa-kpi-card">
                            <span class="sa-kpi-svg-badge bg-linkedin"><?php echo sa_platform_svg('linkedin', 18); ?></span>
                            <div class="sa-kpi-title">Followers</div>
                            <div class="sa-kpi-value text-linkedin"><?php echo number_format($kpis['followers_total']['value'] ?? 0); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['followers_total']['delta']['direction'] ?? 'neutral'; ?>">
                                    <?php echo $kpis['followers_total']['delta']['formatted'] ?? '+0.0%'; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-xs-12">
                        <div class="sa-kpi-card">
                            <i class="fa fa-eye sa-kpi-icon text-info"></i>
                            <div class="sa-kpi-title">Impressions</div>
                            <div class="sa-kpi-value text-info"><?php echo number_format($kpis['impressions']['value'] ?? 0); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['impressions']['delta']['direction'] ?? 'neutral'; ?>">
                                    <?php echo $kpis['impressions']['delta']['formatted'] ?? '+0.0%'; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-xs-12">
                        <div class="sa-kpi-card">
                            <i class="fa fa-mouse-pointer sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Clicks & Traffic</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['clicks']['value'] ?? 0); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['clicks']['delta']['direction'] ?? 'neutral'; ?>">
                                    <?php echo $kpis['clicks']['delta']['formatted'] ?? '+0.0%'; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-thumbs-up sa-kpi-icon text-primary"></i>
                            <div class="sa-kpi-title">Reactions</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['likes']['value'] ?? ($kpis['reactions_likes']['value'] ?? 0)); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['likes']['delta']['direction'] ?? ($kpis['reactions_likes']['delta']['direction'] ?? 'neutral'); ?>">
                                    <?php echo $kpis['likes']['delta']['formatted'] ?? ($kpis['reactions_likes']['delta']['formatted'] ?? '+0.0%'); ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-comments-o sa-kpi-icon text-warning"></i>
                            <div class="sa-kpi-title">Comments</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['comments']['value'] ?? 0); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['comments']['delta']['direction'] ?? 'neutral'; ?>">
                                    <?php echo $kpis['comments']['delta']['formatted'] ?? '+0.0%'; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-share-alt sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Shares & Reposts</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['shares']['value'] ?? ($kpis['shares_retweets']['value'] ?? 0)); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['shares']['delta']['direction'] ?? ($kpis['shares_retweets']['delta']['direction'] ?? 'neutral'); ?>">
                                    <?php echo $kpis['shares']['delta']['formatted'] ?? ($kpis['shares_retweets']['delta']['formatted'] ?? '+0.0%'); ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-percent sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title">Engagement Rate</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['engagement_rate']['value'] ?? 0, 2); ?>%</div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['engagement_rate']['delta']['direction'] ?? 'neutral'; ?>">
                                    <?php echo $kpis['engagement_rate']['delta']['formatted'] ?? '+0.0%'; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-line-chart text-linkedin mright5"></i> Impressions & Engagement Trend</h4>
                                <span class="sa-chart-subtitle">Daily impressions and follower interactions</span>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart-linkedin-impressions"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-pie-chart text-info mright5"></i> Interactions Breakdown</h4>
                                <span class="sa-chart-subtitle">Reactions, comments, clicks & shares</span>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart-linkedin-interactions"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Published Posts Table -->
                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <div>
                            <h4 class="sa-chart-title"><span class="text-linkedin mright5"><?php echo sa_platform_svg('linkedin', 16); ?></span> Published Company Updates</h4>
                            <span class="sa-chart-subtitle">Recent posts, CTR, and total engagements</span>
                        </div>
                        <?php if (empty($is_client_portal)) { ?>
                            <a href="<?php echo admin_url('social_analytics/publisher?platform=linkedin'); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus mright5"></i>Create LinkedIn Post</a>
                        <?php } ?>
                    </div>
                    <div class="panel-body no-padding">
                        <div class="table-responsive">
                            <table class="table table-hover dt-table" data-order-col="1" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Update / Article</th>
                                        <th>Published Date</th>
                                        <th>Impressions</th>
                                        <th>Clicks</th>
                                        <th>Reactions</th>
                                        <th>Comments</th>
                                        <th>Engagement Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($posts)) {
                                        foreach ($posts as $post) { ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo html_escape(mb_strimwidth($post['caption'] ?: 'LinkedIn Update #' . $post['id'], 0, 80, '...')); ?></strong>
                                                    <?php if (!empty($post['post_url'])) { ?>
                                                        <a href="<?php echo html_escape($post['post_url']); ?>" target="_blank" rel="noopener noreferrer" class="mleft5 text-muted"><i class="fa fa-external-link"></i></a>
                                                    <?php } ?>
                                                </td>
                                                <td><?php echo _dt($post['published_at']); ?></td>
                                                <td><?php echo number_format($post['impressions']); ?></td>
                                                <td><?php echo number_format($post['clicks']); ?></td>
                                                <td><?php echo number_format($post['likes']); ?></td>
                                                <td><?php echo number_format($post['comments']); ?></td>
                                                <td><span class="label label-info"><?php echo number_format($post['engagement_rate'], 2); ?>%</span></td>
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
    var categories = <?php echo json_encode($daily_categories ?? []); ?>;
    var impressionsData = <?php echo json_encode($daily_impressions ?? []); ?>;
    var engData = <?php echo json_encode($daily_engagements ?? []); ?>;

    if (categories.length) {
        SA_Charts.renderAreaChart('chart-linkedin-impressions', categories, [
            { name: 'Impressions', data: impressionsData },
            { name: 'Engagements', data: engData }
        ], { colors: ['#0A66C2', '#00b4d8'], height: 280 });
    } else {
        SA_Charts.renderAreaChart('chart-linkedin-impressions', ['No Data'], [
            { name: 'Impressions', data: [0] }
        ], { colors: ['#0A66C2'], height: 280 });
    }

    var likes = <?php echo (int)($kpis['likes']['value'] ?? ($kpis['reactions_likes']['value'] ?? 0)); ?>;
    var comments = <?php echo (int)($kpis['comments']['value'] ?? 0); ?>;
    var shares = <?php echo (int)($kpis['shares']['value'] ?? ($kpis['shares_retweets']['value'] ?? 0)); ?>;
    var clicks = <?php echo (int)($kpis['clicks']['value'] ?? 0); ?>;

    if (likes + comments + shares + clicks > 0) {
        SA_Charts.renderDonutChart('chart-linkedin-interactions', ['Reactions', 'Comments', 'Shares', 'Clicks'], [likes, comments, shares, clicks], {
            colors: ['#0A66C2', '#f39c12', '#2ecc71', '#00b4d8'],
            height: 280
        });
    } else {
        SA_Charts.renderDonutChart('chart-linkedin-interactions', ['Reactions', 'Comments', 'Shares', 'Clicks'], [1, 1, 1, 1], {
            colors: ['#cbd5e1', '#e2e8f0', '#eef2f6', '#f8fafc'],
            height: 280
        });
    }
});
</script>
</body>
</html>

