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

                <!-- 8 X (Twitter) KPIs -->
                <div class="row">
                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <span class="sa-kpi-svg-badge bg-x"><?php echo sa_platform_svg('x', 18); ?></span>
                            <div class="sa-kpi-title">Total Followers</div>
                            <div class="sa-kpi-value text-x"><?php echo number_format($kpis['followers_total']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['followers_total']['delta']['direction']; ?>">
                                    <?php echo $kpis['followers_total']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-user-plus sa-kpi-icon text-info"></i>
                            <div class="sa-kpi-title">Following</div>
                            <div class="sa-kpi-value text-info"><?php echo number_format($kpis['following_total']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['following_total']['delta']['direction']; ?>">
                                    <?php echo $kpis['following_total']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-percent sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Followers/Following Ratio</div>
                            <?php
                            $ratio = ($kpis['following_total']['value'] > 0) ? round($kpis['followers_total']['value'] / $kpis['following_total']['value'], 1) : $kpis['followers_total']['value'];
                            ?>
                            <div class="sa-kpi-value text-success"><?php echo $ratio; ?>x</div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-up">Healthy</span> community ratio
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-at sa-kpi-icon text-warning"></i>
                            <div class="sa-kpi-title">Mentions & Awareness</div>
                            <div class="sa-kpi-value text-warning"><?php echo number_format($kpis['mentions_count']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['mentions_count']['delta']['direction']; ?>">
                                    <?php echo $kpis['mentions_count']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-pencil sa-kpi-icon"></i>
                            <div class="sa-kpi-title">Posts (Tweets)</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['posts_published']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['posts_published']['delta']['direction']; ?>">
                                    <?php echo $kpis['posts_published']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-retweet sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Retweets / Reposts</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['shares_retweets']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['shares_retweets']['delta']['direction']; ?>">
                                    <?php echo $kpis['shares_retweets']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-flash sa-kpi-icon text-primary"></i>
                            <div class="sa-kpi-title">Total Engagement</div>
                            <div class="sa-kpi-value text-primary"><?php echo number_format($kpis['engagements']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['engagements']['delta']['direction']; ?>">
                                    <?php echo $kpis['engagements']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-line-chart sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title">Engagement Rate</div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['engagement_rate']['value'], 2); ?>%</div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['engagement_rate']['delta']['direction']; ?>">
                                    <?php echo $kpis['engagement_rate']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 1: Audience Growth & Engagement Trend -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-line-chart mright5 text-x"></i>X Audience Growth</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_x_growth"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-area-chart mright5 text-info"></i>Total Engagement Trend</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_x_engagement"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Post Density - Daily -->
                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <h4 class="sa-chart-title"><i class="fa fa-bar-chart mright5 text-x"></i>Post Density – Daily Publishing Activity</h4>
                    </div>
                    <div class="sa-chart-body">
                        <div id="chart_x_density"></div>
                    </div>
                </div>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Published Posts With Engagement Table -->
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px;">
                            <h4 class="font-bold no-margin"><span class="text-x mright5"><?php echo sa_platform_svg('x', 16); ?></span>Published Posts (Tweets) With Engagement</h4>
                            <?php if (empty($is_client_portal)) { ?>
                                <a href="<?php echo admin_url('social_analytics/publisher?platform=x'); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus mright5"></i>Create X Post</a>
                            <?php } ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Published At</th>
                                        <th>Post Text</th>
                                        <th>Impressions</th>
                                        <th>Likes</th>
                                        <th>Retweets</th>
                                        <th>Replies</th>
                                        <th>Eng. Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($posts)) {
                                        foreach ($posts as $post) { ?>
                                            <tr>
                                                <td><?php echo _dt($post['published_at']); ?></td>
                                                <td><?php echo html_escape(function_exists('character_limiter') ? character_limiter($post['caption'], 80) : (mb_strlen($post['caption']) > 80 ? mb_substr($post['caption'], 0, 77) . '...' : $post['caption'])); ?></td>
                                                <td><?php echo number_format($post['impressions']); ?></td>
                                                <td><?php echo number_format($post['likes']); ?></td>
                                                <td><?php echo number_format($post['shares']); ?></td>
                                                <td><?php echo number_format($post['comments']); ?></td>
                                                <td><span class="label label-success"><?php echo number_format($post['engagement_rate'], 2); ?>%</span></td>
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
        var categories = <?php echo json_encode($daily_categories); ?>;

        // 1. Growth Line
        SA_Charts.renderLineChart('chart_x_growth', categories, [{
            name: 'Followers',
            data: <?php echo json_encode($growth_followers); ?>
        }], { colors: ['#1DA1F2'], height: 280 });

        // 2. Engagement Trend Area
        SA_Charts.renderAreaChart('chart_x_engagement', categories, [{
            name: 'Engagements',
            data: <?php echo json_encode($daily_engagements); ?>
        }], { colors: ['#00a8ff'], height: 280 });

        // 3. Post Density Bar
        SA_Charts.renderBarChart('chart_x_density', categories, [{
            name: 'Posts Published',
            data: <?php echo json_encode($daily_posts); ?>
        }], { colors: ['#1DA1F2'], height: 280 });
    });
</script>
</body>
</html>

