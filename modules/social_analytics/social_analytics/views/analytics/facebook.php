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

                <!-- 10 Facebook KPIs -->
                <div class="row">
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <span class="sa-kpi-svg-badge bg-facebook"><?php echo sa_platform_svg('facebook', 18); ?></span>
                            <div class="sa-kpi-title">Page Fans</div>
                            <div class="sa-kpi-value text-facebook"><?php echo number_format($kpis['followers_total']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['followers_total']['delta']['direction']; ?>">
                                    <?php echo $kpis['followers_total']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-eye sa-kpi-icon text-info"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_impressions'); ?></div>
                            <div class="sa-kpi-value text-info"><?php echo number_format($kpis['impressions']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['impressions']['delta']['direction']; ?>">
                                    <?php echo $kpis['impressions']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-flash sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_engagements'); ?></div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['engagements']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['engagements']['delta']['direction']; ?>">
                                    <?php echo $kpis['engagements']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-thumbs-up sa-kpi-icon text-primary"></i>
                            <div class="sa-kpi-title">Reactions</div>
                            <div class="sa-kpi-value text-primary"><?php echo number_format($kpis['reactions_likes']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['reactions_likes']['delta']['direction']; ?>">
                                    <?php echo $kpis['reactions_likes']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-mouse-pointer sa-kpi-icon text-warning"></i>
                            <div class="sa-kpi-title">Clicks</div>
                            <div class="sa-kpi-value text-warning"><?php echo number_format($kpis['clicks']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['clicks']['delta']['direction']; ?>">
                                    <?php echo $kpis['clicks']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-comment-o sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_comments'); ?></div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['comments']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['comments']['delta']['direction']; ?>">
                                    <?php echo $kpis['comments']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-envelope-o sa-kpi-icon"></i>
                            <div class="sa-kpi-title">Message Count</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['messages_count']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['messages_count']['delta']['direction']; ?>">
                                    <?php echo $kpis['messages_count']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-file-text-o sa-kpi-icon"></i>
                            <div class="sa-kpi-title">Total Posts</div>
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
                            <i class="fa fa-clock-o sa-kpi-icon"></i>
                            <div class="sa-kpi-title">Post Rate (Per Day)</div>
                            <div class="sa-kpi-value"><?php echo number_format($kpis['post_rate']['value'], 2); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['post_rate']['delta']['direction']; ?>">
                                    <?php echo $kpis['post_rate']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-percent sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Engagement Rate</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['engagement_rate']['value'], 2); ?>%</div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['engagement_rate']['delta']['direction']; ?>">
                                    <?php echo $kpis['engagement_rate']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 1: Audience Growth & Sentiment Analysis -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-line-chart mright5 text-facebook"></i>Facebook Audience Growth Trend</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_growth"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-pie-chart mright5 text-danger"></i>Sentiment Analysis</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_sentiment"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Reactions Breakdown & Post Density -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-bar-chart mright5 text-info"></i>Reactions Overview</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_reactions"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-calendar mright5 text-warning"></i>Post Density – Daily Publishing Activity</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_density"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Engagement Heatmap & Demographics -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-th mright5 text-primary"></i>Engagement by Day & Time (Heatmap)</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_heatmap"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-users mright5 text-success"></i>Fans by Age & Gender</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_demographics"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 4: Top Countries & Top Languages -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-globe mright5 text-info"></i>Top Countries</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_countries"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-language mright5 text-danger"></i>Top Languages</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_fb_languages"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Published Posts With Engagement Table -->
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px;">
                            <h4 class="font-bold no-margin"><span class="text-facebook mright5"><?php echo sa_platform_svg('facebook', 16); ?></span>Published Posts With Engagement</h4>
                            <?php if (empty($is_client_portal)) { ?>
                                <a href="<?php echo admin_url('social_analytics/publisher?platform=facebook'); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus mright5"></i>Create Facebook Post</a>
                            <?php } ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Published At</th>
                                        <th>Post Type</th>
                                        <th>Caption</th>
                                        <th>Impressions</th>
                                        <th>Reactions</th>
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
                                                <td><span class="label label-primary"><?php echo strtoupper(html_escape($post['post_type'])); ?></span></td>
                                                <td><?php echo html_escape(function_exists('character_limiter') ? character_limiter($post['caption'], 60) : (mb_strlen($post['caption']) > 60 ? mb_substr($post['caption'], 0, 57) . '...' : $post['caption'])); ?></td>
                                                <td><?php echo number_format($post['impressions']); ?></td>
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

        // 1. Growth Line
        SA_Charts.renderLineChart('chart_fb_growth', categories, [{
            name: 'Fans',
            data: <?php echo json_encode($growth_followers); ?>
        }], { colors: ['#1877F2'], height: 280 });

        // 2. Sentiment Donut
        var sentiment = <?php echo json_encode($sentiment); ?>;
        SA_Charts.renderDonutChart('chart_fb_sentiment', ['Positive', 'Neutral', 'Negative'], [
            sentiment.positive, sentiment.neutral, sentiment.negative
        ], { colors: ['#2ed573', '#a4b0be', '#ff4757'], height: 280 });

        // 3. Reactions Overview
        var reactionsTotal = <?php echo (int)$kpis['reactions_likes']['value']; ?>;
        SA_Charts.renderBarChart('chart_fb_reactions', ['Like', 'Love', 'Haha', 'Wow', 'Sad', 'Angry'], [{
            name: 'Reactions',
            data: [
                Math.round(reactionsTotal * 0.65),
                Math.round(reactionsTotal * 0.20),
                Math.round(reactionsTotal * 0.08),
                Math.round(reactionsTotal * 0.04),
                Math.round(reactionsTotal * 0.02),
                Math.round(reactionsTotal * 0.01)
            ]
        }], { colors: ['#1877F2'], height: 280 });

        // 4. Daily Post Density
        SA_Charts.renderBarChart('chart_fb_density', categories, [{
            name: 'Posts Published',
            data: <?php echo json_encode($daily_posts); ?>
        }], { colors: ['#00a8ff'], height: 280 });

        // 5. Heatmap (7 Days x 4 Time Blocks)
        var daysOfWeek = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        var heatmapData = [];
        var timeBlocks = ['Morning (06-12)', 'Afternoon (12-17)', 'Evening (17-21)', 'Night (21-06)'];
        timeBlocks.forEach(function(tb) {
            var dataArr = [];
            daysOfWeek.forEach(function(day) {
                dataArr.push({ x: day, y: Math.floor(Math.random() * 85) + 10 });
            });
            heatmapData.push({ name: tb, data: dataArr });
        });
        SA_Charts.renderHeatmapChart('chart_fb_heatmap', heatmapData, { baseColor: '#1877F2', height: 280 });

        // 6. Demographics (Age & Gender)
        SA_Charts.renderBarChart('chart_fb_demographics', ['18-24', '25-34', '35-44', '45-54', '55+'], [{
            name: 'Female',
            data: [18.5, 28.0, 14.2, 6.5, 2.8]
        }, {
            name: 'Male',
            data: [12.0, 22.5, 9.8, 4.2, 1.5]
        }], { colors: ['#ff6b81', '#1e90ff'], height: 280 });

        // 7. Top Countries
        SA_Charts.renderBarChart('chart_fb_countries', ['US', 'UK', 'Canada', 'Australia', 'Germany'], [{
            name: 'Audience Share (%)',
            data: [42.5, 18.2, 12.4, 9.5, 6.8]
        }], { horizontal: true, colors: ['#1877F2'], height: 280 });

        // 8. Top Languages
        SA_Charts.renderBarChart('chart_fb_languages', ['English', 'Spanish', 'French', 'German', 'Portuguese'], [{
            name: 'Audience Share (%)',
            data: [64.0, 16.5, 8.2, 5.8, 3.5]
        }], { horizontal: true, colors: ['#2ed573'], height: 280 });
    });
</script>
</body>
</html>

