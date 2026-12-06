<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h3 class="no-margin font-bold text-info">
                                    <i class="fa fa-line-chart mright5"></i><?php echo html_escape($title ?? _l('sa_overview_title')); ?>
                                </h3>
                                <p class="text-muted mtop5"><?php echo _l('sa_overview_subtitle'); ?></p>
                            </div>
                            <div class="col-md-4 text-right">
                                <?php if (has_permission('social_analytics', '', 'create')) { ?>
                                    <a href="<?php echo admin_url('social_analytics/workspaces'); ?>" class="btn btn-info">
                                        <i class="fa fa-folder-open-o mright5"></i><?php echo _l('sa_menu_workspaces'); ?>
                                    </a>
                                <?php } ?>
                                <?php if (has_permission('social_analytics', '', 'edit') || is_admin()) { ?>
                                    <a href="<?php echo admin_url('social_analytics/settings'); ?>" class="btn btn-default">
                                        <i class="fa fa-cogs mright5"></i><?php echo _l('sa_menu_settings'); ?>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <!-- Overview Summary KPI Cards -->
                        <div class="row">
                            <div class="col-md-3 col-sm-6">
                                <div class="panel_s mbot15">
                                    <div class="panel-body bg-light text-center border-left-info">
                                        <h4 class="text-muted no-margin"><?php echo _l('sa_workspaces'); ?></h4>
                                        <h2 class="font-bold text-info no-margin mtop5"><?php echo count($workspaces ?? []); ?></h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="panel_s mbot15">
                                    <div class="panel-body bg-light text-center border-left-success">
                                        <h4 class="text-muted no-margin"><?php echo _l('sa_overview_total_followers'); ?></h4>
                                        <h2 class="font-bold text-success no-margin mtop5">0</h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="panel_s mbot15">
                                    <div class="panel-body bg-light text-center border-left-warning">
                                        <h4 class="text-muted no-margin"><?php echo _l('sa_overview_total_impressions'); ?></h4>
                                        <h2 class="font-bold text-warning no-margin mtop5">0</h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="panel_s mbot15">
                                    <div class="panel-body bg-light text-center border-left-danger">
                                        <h4 class="text-muted no-margin"><?php echo _l('sa_overview_avg_engagement_rate'); ?></h4>
                                        <h2 class="font-bold text-danger no-margin mtop5">0.00%</h2>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Platform Channels Navigation Grid -->
                        <h4 class="font-medium mtop15 mbot15"><?php echo _l('sa_platform_overview'); ?></h4>
                        <div class="row">
                            <div class="col-md-2 col-sm-4 col-xs-6 text-center mbot15">
                                <div class="thumbnail p15">
                                    <i class="fa fa-facebook-square fa-3x text-primary"></i>
                                    <h5 class="bold mtop10">Facebook</h5>
                                    <a href="<?php echo admin_url('social_analytics/platform/facebook'); ?>" class="btn btn-default btn-xs mtop5"><?php echo _l('view'); ?></a>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6 text-center mbot15">
                                <div class="thumbnail p15">
                                    <i class="fa fa-instagram fa-3x text-danger"></i>
                                    <h5 class="bold mtop10">Instagram</h5>
                                    <a href="<?php echo admin_url('social_analytics/platform/instagram'); ?>" class="btn btn-default btn-xs mtop5"><?php echo _l('view'); ?></a>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6 text-center mbot15">
                                <div class="thumbnail p15">
                                    <i class="fa fa-music fa-3x text-info"></i>
                                    <h5 class="bold mtop10">TikTok</h5>
                                    <a href="<?php echo admin_url('social_analytics/platform/tiktok'); ?>" class="btn btn-default btn-xs mtop5"><?php echo _l('view'); ?></a>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6 text-center mbot15">
                                <div class="thumbnail p15">
                                    <i class="fa fa-twitter fa-3x text-info"></i>
                                    <h5 class="bold mtop10">X (Twitter)</h5>
                                    <a href="<?php echo admin_url('social_analytics/platform/x'); ?>" class="btn btn-default btn-xs mtop5"><?php echo _l('view'); ?></a>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6 text-center mbot15">
                                <div class="thumbnail p15">
                                    <i class="fa fa-youtube-play fa-3x text-danger"></i>
                                    <h5 class="bold mtop10">YouTube</h5>
                                    <a href="<?php echo admin_url('social_analytics/platform/youtube'); ?>" class="btn btn-default btn-xs mtop5"><?php echo _l('view'); ?></a>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6 text-center mbot15">
                                <div class="thumbnail p15">
                                    <i class="fa fa-database fa-3x text-muted"></i>
                                    <h5 class="bold mtop10">Raw Data</h5>
                                    <a href="<?php echo admin_url('social_analytics/raw_data'); ?>" class="btn btn-default btn-xs mtop5"><?php echo _l('view'); ?></a>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>

