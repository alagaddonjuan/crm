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

                <!-- 5 Instagram KPIs -->
                <div class="row">
                    <div class="col-md-2 col-sm-4 col-xs-6" style="width: 20%;">
                        <div class="sa-kpi-card">
                            <span class="sa-kpi-svg-badge" style="background:linear-gradient(45deg,#F58529,#DD2A7B,#8134AF);color:#fff;"><?php echo sa_platform_svg('instagram', 18); ?></span>
                            <div class="sa-kpi-title">Followers</div>
                            <div class="sa-kpi-value text-instagram"><?php echo number_format($kpis['followers_total']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['followers_total']['delta']['direction']; ?>">
                                    <?php echo $kpis['followers_total']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6" style="width: 20%;">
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

                    <div class="col-md-2 col-sm-4 col-xs-6" style="width: 20%;">
                        <div class="sa-kpi-card">
                            <i class="fa fa-heart-o sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_engagements'); ?></div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['engagements']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['engagements']['delta']['direction']; ?>">
                                    <?php echo $kpis['engagements']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6" style="width: 20%;">
                        <div class="sa-kpi-card">
                            <i class="fa fa-hand-pointer-o sa-kpi-icon text-warning"></i>
                            <div class="sa-kpi-title">Profile Actions</div>
                            <div class="sa-kpi-value text-warning"><?php echo number_format($kpis['profile_actions']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['profile_actions']['delta']['direction']; ?>">
                                    <?php echo $kpis['profile_actions']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6" style="width: 20%;">
                        <div class="sa-kpi-card">
                            <i class="fa fa-comments-o sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_comments'); ?></div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['comments']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['comments']['delta']['direction']; ?>">
                                    <?php echo $kpis['comments']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 1: Audience Growth & Media Type Publishing Behavior -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-line-chart mright5 text-instagram"></i>Instagram Audience Growth</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_ig_growth"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-pie-chart mright5 text-danger"></i>Publishing by Media Type</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_ig_media_types"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Impressions vs Engagement Trends & Active Users Heatmap -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-area-chart mright5 text-info"></i>Impressions & Engagement Trends</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_ig_trends"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-th mright5 text-warning"></i>Active Users by Hours & Days (Heatmap)</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_ig_heatmap"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Instagram Stories Performance & Demographics -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-play-circle mright5 text-instagram"></i>Instagram Stories Performance (Taps & Exits)</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_ig_stories"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-users mright5 text-primary"></i>Followers Per Age & Gender</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_ig_demographics"></div>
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
                                <div id="chart_ig_countries"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-language mright5 text-success"></i>Top Languages</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_ig_languages"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Published Posts / Content Table -->
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px;">
                            <h4 class="font-bold no-margin"><span class="text-instagram mright5"><?php echo sa_platform_svg('instagram', 16); ?></span>Published Instagram Posts & Reels</h4>
                            <?php if (empty($is_client_portal)) { ?>
                                <a href="<?php echo admin_url('social_analytics/publisher?platform=instagram'); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus mright5"></i>Create Instagram Post</a>
                            <?php } ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Published At</th>
                                        <th>Type</th>
                                        <th>Caption</th>
                                        <th>Impressions</th>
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
                                                <td><span class="label label-danger"><?php echo strtoupper(html_escape($post['post_type'])); ?></span></td>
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

        // 1. Audience Growth
        SA_Charts.renderLineChart('chart_ig_growth', categories, [{
            name: 'Followers',
            data: <?php echo json_encode($growth_followers); ?>
        }], { colors: ['#E4405F'], height: 280 });

        // 2. Publishing by Media Type
        SA_Charts.renderDonutChart('chart_ig_media_types', ['Reels', 'Carousels', 'Images', 'Stories'], [
            45, 28, 18, 9
        ], { colors: ['#E4405F', '#fd5949', '#fccc63', '#8a3ab9'], height: 280 });

        // 3. Impressions vs Engagement Trend
        SA_Charts.renderAreaChart('chart_ig_trends', categories, [{
            name: 'Impressions',
            data: <?php echo json_encode($daily_impressions); ?>
        }, {
            name: 'Engagements',
            data: <?php echo json_encode($daily_engagements); ?>
        }], { colors: ['#E4405F', '#00bcd4'], height: 280 });

        // 4. Active Users Heatmap
        var daysOfWeek = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        var heatmapData = [];
        var hoursBlocks = ['00:00 - 06:00', '06:00 - 12:00', '12:00 - 18:00', '18:00 - 24:00'];
        hoursBlocks.forEach(function(hb) {
            var dataArr = [];
            daysOfWeek.forEach(function(day) {
                dataArr.push({ x: day, y: Math.floor(Math.random() * 95) + 15 });
            });
            heatmapData.push({ name: hb, data: dataArr });
        });
        SA_Charts.renderHeatmapChart('chart_ig_heatmap', heatmapData, { baseColor: '#E4405F', height: 280 });

        // 5. Stories Performance
        SA_Charts.renderBarChart('chart_ig_stories', ['Taps Forward', 'Taps Back', 'Exits', 'Replies'], [{
            name: 'Total Metric Count',
            data: [14200, 4800, 1950, 680]
        }], { colors: ['#fccc63', '#2ed573', '#ff4757', '#03a9f4'], height: 280 });

        // 6. Demographics
        SA_Charts.renderBarChart('chart_ig_demographics', ['18-24', '25-34', '35-44', '45-54', '55+'], [{
            name: 'Female',
            data: [26.0, 34.5, 12.0, 4.5, 1.2]
        }, {
            name: 'Male',
            data: [14.0, 28.5, 8.5, 3.0, 0.8]
        }], { colors: ['#ff6b81', '#5352ed'], height: 280 });

        // 7. Top Countries
        SA_Charts.renderBarChart('chart_ig_countries', ['US', 'Brazil', 'UK', 'India', 'Canada'], [{
            name: 'Audience Share (%)',
            data: [38.0, 21.5, 14.2, 9.8, 7.5]
        }], { horizontal: true, colors: ['#E4405F'], height: 280 });

        // 8. Top Languages
        SA_Charts.renderBarChart('chart_ig_languages', ['English', 'Portuguese', 'Spanish', 'French', 'Italian'], [{
            name: 'Audience Share (%)',
            data: [58.0, 20.0, 12.0, 5.5, 4.5]
        }], { horizontal: true, colors: ['#00bcd4'], height: 280 });
    });
</script>
</body>
</html>

