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
                            <span class="sa-kpi-svg-badge bg-threads"><?php echo sa_platform_svg('threads', 18); ?></span>
                            <div class="sa-kpi-title">Followers</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['followers_total']['value'] ?? 0); ?></div>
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
                            <div class="sa-kpi-title">Views</div>
                            <div class="sa-kpi-value text-info"><?php echo number_format(max((int)($kpis['views']['value'] ?? 0), (int)($kpis['impressions']['value'] ?? 0))); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['views']['delta']['direction'] ?? 'neutral'; ?>">
                                    <?php echo $kpis['views']['delta']['formatted'] ?? '+0.0%'; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-xs-12">
                        <div class="sa-kpi-card">
                            <i class="fa fa-heart-o sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title">Likes</div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['likes']['value'] ?? ($kpis['reactions_likes']['value'] ?? 0)); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['likes']['delta']['direction'] ?? ($kpis['reactions_likes']['delta']['direction'] ?? 'neutral'); ?>">
                                    <?php echo $kpis['likes']['delta']['formatted'] ?? ($kpis['reactions_likes']['delta']['formatted'] ?? '+0.0%'); ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-comment-o sa-kpi-icon text-primary"></i>
                            <div class="sa-kpi-title">Replies</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['comments']['value'] ?? 0); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['comments']['delta']['direction'] ?? 'neutral'; ?>">
                                    <?php echo $kpis['comments']['delta']['formatted'] ?? '+0.0%'; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-retweet sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Reposts & Quotes</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['shares']['value'] ?? ($kpis['shares_retweets']['value'] ?? 0)); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['shares']['delta']['direction'] ?? ($kpis['shares_retweets']['delta']['direction'] ?? 'neutral'); ?>">
                                    <?php echo $kpis['shares']['delta']['formatted'] ?? ($kpis['shares_retweets']['delta']['formatted'] ?? '+0.0%'); ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-4 col-xs-12">
                        <div class="sa-kpi-card">
                            <i class="fa fa-percent sa-kpi-icon text-warning"></i>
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
                                <h4 class="sa-chart-title"><i class="fa fa-line-chart text-dark mright5"></i> Threads Views Trend</h4>
                                <span class="sa-chart-subtitle">Daily reach and impression velocity</span>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart-threads-views"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-pie-chart text-dark mright5"></i> Engagement Composition</h4>
                                <span class="sa-chart-subtitle">Likes, replies & reposts</span>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart-threads-engagement"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Published Threads Table -->
                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <div>
                            <h4 class="sa-chart-title"><span class="text-threads mright5"><?php echo sa_platform_svg('threads', 16); ?></span> Published Threads</h4>
                            <span class="sa-chart-subtitle">Recent posts, likes, replies, and views</span>
                        </div>
                        <?php if (empty($is_client_portal)) { ?>
                            <a href="<?php echo admin_url('social_analytics/publisher?platform=threads'); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus mright5"></i>Create Thread</a>
                        <?php } ?>
                    </div>
                    <div class="panel-body no-padding">
                        <div class="table-responsive">
                            <table class="table table-hover dt-table" data-order-col="1" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Thread Text</th>
                                        <th>Published Date</th>
                                        <th>Views</th>
                                        <th>Likes</th>
                                        <th>Replies</th>
                                        <th>Reposts</th>
                                        <th>Engagement Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($posts)) {
                                        foreach ($posts as $post) { ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo html_escape(mb_strimwidth($post['caption'] ?: 'Thread #' . $post['id'], 0, 80, '...')); ?></strong>
                                                    <?php if (!empty($post['post_url'])) { ?>
                                                        <a href="<?php echo html_escape($post['post_url']); ?>" target="_blank" rel="noopener noreferrer" class="mleft5 text-muted"><i class="fa fa-external-link"></i></a>
                                                    <?php } ?>
                                                </td>
                                                <td><?php echo _dt($post['published_at']); ?></td>
                                                <td><?php echo number_format($post['impressions']); ?></td>
                                                <td><?php echo number_format($post['likes']); ?></td>
                                                <td><?php echo number_format($post['comments']); ?></td>
                                                <td><?php echo number_format($post['shares']); ?></td>
                                                <td><span class="label label-default"><?php echo number_format($post['engagement_rate'], 2); ?>%</span></td>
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
    var viewsData = <?php echo json_encode($daily_views ?? []); ?>;
    var impressionsData = <?php echo json_encode($daily_impressions ?? []); ?>;
    var engData = <?php echo json_encode($daily_engagements ?? []); ?>;

    var hasViews = viewsData.some(function(v) { return Number(v) > 0; });
    var primarySeries = hasViews ? viewsData : impressionsData;

    if (categories.length) {
        SA_Charts.renderAreaChart('chart-threads-views', categories, [
            { name: 'Views', data: primarySeries },
            { name: 'Engagements', data: engData }
        ], { colors: ['#101010', '#03a9f4'], height: 280 });
    } else {
        SA_Charts.renderAreaChart('chart-threads-views', ['No Data'], [
            { name: 'Views', data: [0] }
        ], { colors: ['#101010'], height: 280 });
    }

    var likes = <?php echo (int)($kpis['likes']['value'] ?? ($kpis['reactions_likes']['value'] ?? 0)); ?>;
    var replies = <?php echo (int)($kpis['comments']['value'] ?? 0); ?>;
    var reposts = <?php echo (int)($kpis['shares']['value'] ?? ($kpis['shares_retweets']['value'] ?? 0)); ?>;

    if (likes + replies + reposts > 0) {
        SA_Charts.renderDonutChart('chart-threads-engagement', ['Likes', 'Replies', 'Reposts'], [likes, replies, reposts], {
            colors: ['#e74c3c', '#3498db', '#2ecc71'],
            height: 280
        });
    } else {
        SA_Charts.renderDonutChart('chart-threads-engagement', ['Likes', 'Replies', 'Reposts'], [1, 1, 1], {
            colors: ['#cbd5e1', '#e2e8f0', '#f1f5f9'],
            height: 280
        });
    }
});
</script>
</body>
</html>

