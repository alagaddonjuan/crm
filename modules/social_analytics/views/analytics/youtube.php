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

                <!-- 9 YouTube KPIs -->
                <div class="row">
                    <div class="col-md-4 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <span class="sa-kpi-svg-badge bg-youtube"><?php echo sa_platform_svg('youtube', 18); ?></span>
                            <div class="sa-kpi-title">Subscribers</div>
                            <div class="sa-kpi-value text-youtube"><?php echo number_format($kpis['followers_total']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['followers_total']['delta']['direction']; ?>">
                                    <?php echo $kpis['followers_total']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-user-plus sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title">Net Subscribers</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['net_followers']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['net_followers']['delta']['direction']; ?>">
                                    <?php echo $kpis['net_followers']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-clock-o sa-kpi-icon text-warning"></i>
                            <div class="sa-kpi-title">Watch Time (Minutes)</div>
                            <div class="sa-kpi-value text-warning"><?php echo number_format($kpis['watch_time_minutes']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['watch_time_minutes']['delta']['direction']; ?>">
                                    <?php echo $kpis['watch_time_minutes']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-eye sa-kpi-icon text-info"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_views'); ?></div>
                            <div class="sa-kpi-value text-info"><?php echo number_format($kpis['views']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['views']['delta']['direction']; ?>">
                                    <?php echo $kpis['views']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-video-camera sa-kpi-icon"></i>
                            <div class="sa-kpi-title">Videos Published</div>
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
                            <i class="fa fa-thumbs-up sa-kpi-icon text-primary"></i>
                            <div class="sa-kpi-title">Likes</div>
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
                            <i class="fa fa-thumbs-down sa-kpi-icon text-danger"></i>
                            <div class="sa-kpi-title">Dislikes</div>
                            <div class="sa-kpi-value text-danger"><?php echo number_format($kpis['dislikes']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['dislikes']['delta']['direction']; ?>">
                                    <?php echo $kpis['dislikes']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-comment-o sa-kpi-icon text-info"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_comments'); ?></div>
                            <div class="sa-kpi-value text-info"><?php echo number_format($kpis['comments']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['comments']['delta']['direction']; ?>">
                                    <?php echo $kpis['comments']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <i class="fa fa-share sa-kpi-icon text-success"></i>
                            <div class="sa-kpi-title"><?php echo _l('sa_shares'); ?></div>
                            <div class="sa-kpi-value text-success"><?php echo number_format($kpis['shares_retweets']['value']); ?></div>
                            <div class="sa-kpi-subtext">
                                <span class="sa-delta-chip sa-delta-<?php echo $kpis['shares_retweets']['delta']['direction']; ?>">
                                    <?php echo $kpis['shares_retweets']['delta']['formatted']; ?>
                                </span> vs prev
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 1: Daily Video Views Graph & Likes vs Dislikes Ratio -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-area-chart mright5 text-youtube"></i>Daily Video Views Graph</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_yt_views"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-thumbs-up mright5 text-primary"></i>Likes vs Dislikes Ratio</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_yt_ratio"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Viewer Age/Gender & Viewer Device Demographics -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-users mright5 text-info"></i>Viewer Age & Gender Distribution</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_yt_demographics"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="sa-chart-card">
                            <div class="sa-chart-header">
                                <h4 class="sa-chart-title"><i class="fa fa-laptop mright5 text-warning"></i>Viewer Device Breakdown</h4>
                            </div>
                            <div class="sa-chart-body">
                                <div id="chart_yt_device"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Viewer Country Breakdown -->
                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <h4 class="sa-chart-title"><i class="fa fa-globe mright5 text-success"></i>Viewer Demographics – Top Countries</h4>
                    </div>
                    <div class="sa-chart-body">
                        <div id="chart_yt_country"></div>
                    </div>
                </div>

                <!-- Smart Analytics Recommendations -->
                <?php $this->load->view('social_analytics/analytics/recommendations_panel'); ?>

                <!-- Published YouTube Videos Table -->
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px;">
                            <h4 class="font-bold no-margin"><span class="text-youtube mright5"><?php echo sa_platform_svg('youtube', 16); ?></span>Published YouTube Videos</h4>
                            <?php if (empty($is_client_portal)) { ?>
                                <a href="<?php echo admin_url('social_analytics/publisher?platform=youtube'); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus mright5"></i>Create Video Post</a>
                            <?php } ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Published At</th>
                                        <th>Video Title / Caption</th>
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
                                                <td><?php echo html_escape(function_exists('character_limiter') ? character_limiter($post['caption'], 80) : (mb_strlen($post['caption']) > 80 ? mb_substr($post['caption'], 0, 77) . '...' : $post['caption'])); ?></td>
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

        // 1. Daily Views Area
        SA_Charts.renderAreaChart('chart_yt_views', categories, [{
            name: 'Video Views',
            data: <?php echo json_encode($daily_views); ?>
        }], { colors: ['#FF0000'], height: 280 });

        // 2. Likes vs Dislikes Ratio
        var likes = <?php echo (int)$kpis['reactions_likes']['value']; ?>;
        var dislikes = <?php echo (int)$kpis['dislikes']['value']; ?>;
        SA_Charts.renderDonutChart('chart_yt_ratio', ['Likes', 'Dislikes'], [
            likes > 0 ? likes : 100, dislikes > 0 ? dislikes : 2
        ], { colors: ['#2ed573', '#ff4757'], height: 280, totalLabel: 'Rating' });

        // 3. Age & Gender
        SA_Charts.renderBarChart('chart_yt_demographics', ['13-17', '18-24', '25-34', '35-44', '45-54', '55+'], [{
            name: 'Male',
            data: [5.2, 24.5, 38.2, 18.0, 9.5, 4.6]
        }, {
            name: 'Female',
            data: [4.1, 19.8, 42.5, 21.2, 8.4, 4.0]
        }], { colors: ['#1e90ff', '#ff6b81'], height: 280 });

        // 4. Viewer Devices
        SA_Charts.renderDonutChart('chart_yt_device', ['Mobile Phone', 'Desktop / Laptop', 'Connected TV', 'Tablet'], [
            58.2, 24.5, 12.8, 4.5
        ], { colors: ['#FF0000', '#2f3542', '#747d8c', '#a4b0be'], height: 280 });

        // 5. Viewer Country
        SA_Charts.renderBarChart('chart_yt_country', ['United States', 'India', 'United Kingdom', 'Canada', 'Germany', 'Japan'], [{
            name: 'Views Share (%)',
            data: [36.5, 18.2, 12.4, 8.6, 6.2, 4.8]
        }], { horizontal: true, colors: ['#FF0000'], height: 260 });
    });
</script>
</body>
</html>

