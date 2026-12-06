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

                <!-- 9 TikTok KPIs -->
                <div class="row">
                    <div class="col-md-4 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <span class="sa-kpi-svg-badge bg-tiktok" style="color:#25F4EE;"><?php echo sa_platform_svg('tiktok', 18); ?></span>
                            <div class="sa-kpi-title">Followers</div>
                            <div class="sa-kpi-value text-tiktok"><?php echo number_format($kpis['followers_total']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['followers_total']['delta']['direction']; ?>">
                                    <?php echo $kpis['followers_total']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-4 col-xs-6">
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

                    <div class="col-md-4 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-line-chart sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Net Followers</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['net_followers']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['net_followers']['delta']['direction']; ?>">
                                    <?php echo $kpis['net_followers']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-video-camera sa-kpi-icon"></i>
                            <div class="sa-kpi-title">Videos</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['posts_published']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['posts_published']['delta']['direction']; ?>">
                                    <?php echo $kpis['posts_published']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-play sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title">Video Views</div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['views']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['views']['delta']['direction']; ?>">
                                    <?php echo $kpis['views']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-flash sa-kpi-icon text-primary"></i>
                            <div class="sa-kpi-title">Engagements</div>
                            <div class="sa-kpi-value text-primary"><?php echo number_format($kpis['engagements']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['engagements']['delta']['direction']; ?>">
                                    <?php echo $kpis['engagements']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-heart sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title">Likes</div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['reactions_likes']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['reactions_likes']['delta']['direction']; ?>">
                                    <?php echo $kpis['reactions_likes']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-share sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Shares</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['shares_retweets']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['shares_retweets']['delta']['direction']; ?>">
                                    <?php echo $kpis['shares_retweets']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-comment sa-kpi-icon text-warning"></i>
                            <div class="sa-kpi-title">Comments</div>
                            <div class="sa-kpi-value text-warning"><?php echo number_format($kpis['comments']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['comments']['delta']['direction']; ?>">
                                    <?php echo $kpis['comments']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 1: Video Views Trend & Engagement Activity -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-area-chart mright5 text-danger"></i>TikTok Video Views Trend</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_tt_views"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-pie-chart mright5 text-info"></i>Engagement Activity Breakdown</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_tt_activity"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Posting Pattern vs Engagement Analysis (Combo Chart) -->
                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <h4 class="sa-chart-title"><i class="fa fa-bar-chart mright5 text-tiktok"></i>Daily Posting Pattern vs. Engagement Rate Analysis</h4>
                        <p class="sa-chart-subtitle">Evaluate correlation between video publishing cadence and audience interaction %</p>
                    </div>
                    <div class="sa-chart-body">
                        <div id="chart_tt_combo"></div>
                    </div>
                </div>

                <!-- Row 3: Demographics (Country & Gender) -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-globe mright5 text-info"></i>Followers by Country</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_tt_country"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-venus-mars mright5 text-danger"></i>Followers by Gender</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_tt_gender"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Published TikTok Videos Table -->
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px;">
                            <h4 class="font-bold no-margin"><span class="text-tiktok mright5"><?php echo sa_platform_svg('tiktok', 16); ?></span>Published TikTok Videos</h4>
                            <?php if (empty($is_client_portal)) { ?>
                                <a href="<?php echo admin_url('social_analytics/publisher?platform=tiktok'); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus mright5"></i>Create TikTok Post</a>
                            <?php } ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Published At</th>
                                        <th>Video Caption</th>
                                        <th>Views</th>
                                        <th>Likes</th>
                                        <th>Comments</th>
                                        <th>Shares</th>
                                        <th>Eng. Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($posts)) {
                                        foreach ($posts as $post) { ?>
                                            <tr>
                                                <td><?php echo _dt($post['published_at']); ?></td>
                                                <td><?php echo html_escape(function_exists('character_limiter') ? character_limiter($post['caption'], 60) : (mb_strlen($post['caption']) > 60 ? mb_substr($post['caption'], 0, 57) . '...' : $post['caption'])); ?></td>
                                                <td><strong><?php echo number_format($post['views']); ?></strong></td>
                                                <td><?php echo number_format($post['likes']); ?></td>
                                                <td><?php echo number_format($post['comments']); ?></td>
                                                <td><?php echo number_format($post['shares']); ?></td>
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

        // 1. Views Trend
        SA_Charts.renderAreaChart('chart_tt_views', categories, [{
            name: 'Video Views',
            data: <?php echo json_encode($daily_views); ?>
        }], { colors: ['#ff0050'], height: 280 });

        // 2. Activity Breakdown
        var likes = <?php echo (int)$kpis['reactions_likes']['value']; ?>;
        var shares = <?php echo (int)$kpis['shares_retweets']['value']; ?>;
        var comments = <?php echo (int)$kpis['comments']['value']; ?>;
        SA_Charts.renderDonutChart('chart_tt_activity', ['Likes', 'Shares', 'Comments'], [
            likes, shares, comments
        ], { colors: ['#ff0050', '#00f2fe', '#feca57'], height: 280 });

        // 3. Dual-Axis Combo Chart
        SA_Charts.renderComboChart('chart_tt_combo', categories,
            'Videos Published', <?php echo json_encode($daily_posts); ?>,
            'Engagement Rate (%)', <?php echo json_encode($daily_eng_rates); ?>,
            { colors: ['#000000', '#00f2fe'], height: 320 }
        );

        // 4. Followers by Country
        SA_Charts.renderBarChart('chart_tt_country', ['United States', 'United Kingdom', 'Canada', 'France', 'Australia'], [{
            name: 'Audience Share (%)',
            data: [44.0, 19.5, 13.0, 8.5, 7.0]
        }], { horizontal: true, colors: ['#00f2fe'], height: 280 });

        // 5. Followers by Gender
        SA_Charts.renderDonutChart('chart_tt_gender', ['Female', 'Male'], [
            62, 38
        ], { colors: ['#ff6b81', '#1e90ff'], height: 280 });
    });
</script>
</body>
</html>

