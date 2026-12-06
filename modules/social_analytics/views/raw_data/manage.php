<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <!-- Top Header Actions -->
                        <div class="row">
                            <div class="col-md-6 col-xs-12">
                                <h4 class="no-margin font-bold text-info">
                                    <i class="fa fa-database mright5"></i><?php echo _l('sa_raw_data_title'); ?>
                                </h4>
                                <p class="text-muted small mtop5"><?php echo _l('sa_raw_data_subtitle'); ?></p>
                            </div>
                            <div class="col-md-6 col-xs-12 text-right">
                                <?php if (has_permission('social_analytics', '', 'create')) { ?>
                                    <button type="button" class="btn btn-info" data-toggle="modal" data-target="#manual_entry_modal">
                                        <i class="fa fa-plus mright5"></i><?php echo _l('sa_add_manual_entry'); ?>
                                    </button>
                                <?php } ?>

                                <?php if (has_permission('social_analytics', '', 'import')) { ?>
                                    <button type="button" class="btn btn-default" data-toggle="modal" data-target="#import_csv_modal">
                                        <i class="fa fa-upload mright5"></i><?php echo _l('sa_import_csv'); ?>
                                    </button>
                                <?php } ?>

                                <?php if (is_admin()) { ?>
                                    <a href="<?php echo admin_url('social_analytics/seed_demo_data'); ?>" class="btn btn-warning" onclick="return confirm('<?php echo _l('sa_seed_demo_data_confirm'); ?>');">
                                        <i class="fa fa-magic mright5"></i><?php echo _l('sa_seed_demo_data'); ?>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <!-- Platform Sub-Navigation Tabs -->
                        <ul class="nav nav-tabs mbot15" role="tablist">
                            <li role="presentation" class="<?php echo ($platform === 'facebook' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/facebook?tab=' . html_escape($active_data_tab)); ?>">
                                    <i class="fa fa-facebook-square text-primary mright5"></i>Facebook
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($platform === 'instagram' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/instagram?tab=' . html_escape($active_data_tab)); ?>">
                                    <i class="fa fa-instagram text-danger mright5"></i>Instagram
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($platform === 'tiktok' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/tiktok?tab=' . html_escape($active_data_tab)); ?>">
                                    <i class="fa fa-music text-info mright5"></i>TikTok
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($platform === 'x' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/x?tab=' . html_escape($active_data_tab)); ?>">
                                    <i class="fa fa-twitter text-info mright5"></i>X (Twitter)
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($platform === 'youtube' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/youtube?tab=' . html_escape($active_data_tab)); ?>">
                                    <i class="fa fa-youtube-play text-danger mright5"></i>YouTube
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($platform === 'linkedin' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/linkedin?tab=' . html_escape($active_data_tab)); ?>">
                                    <i class="fa fa-linkedin-square text-primary mright5"></i>LinkedIn
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($platform === 'threads' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/threads?tab=' . html_escape($active_data_tab)); ?>">
                                    <i class="fa fa-at text-dark mright5"></i>Threads
                                </a>
                            </li>
                        </ul>

                        <!-- Filter Controls Bar -->
                        <div class="well well-sm bg-light mbot15">
                            <form method="get" action="<?php echo admin_url('social_analytics/raw_data/' . html_escape($platform)); ?>" class="form-inline">
                                <input type="hidden" name="tab" value="<?php echo html_escape($active_data_tab); ?>">

                                <div class="form-group mright10">
                                    <label class="mright5"><?php echo _l('sa_workspace'); ?>:</label>
                                    <select name="workspace_id" class="selectpicker" data-width="180px">
                                        <option value=""><?php echo _l('sa_workspaces'); ?> (<?php echo _l('all'); ?>)</option>
                                        <?php if (!empty($workspaces)) {
                                            foreach ($workspaces as $ws) { ?>
                                                <option value="<?php echo (int)$ws['id']; ?>" <?php echo ((string)$selected_workspace === (string)$ws['id'] ? 'selected' : ''); ?>>
                                                    <?php echo html_escape($ws['name']); ?>
                                                </option>
                                            <?php }
                                        } ?>
                                    </select>
                                </div>

                                <div class="form-group mright10">
                                    <label class="mright5"><?php echo _l('sa_account'); ?>:</label>
                                    <select name="account_id" class="selectpicker" data-width="200px">
                                        <option value=""><?php echo _l('sa_accounts_title'); ?> (<?php echo _l('all'); ?>)</option>
                                        <?php if (!empty($accounts)) {
                                            foreach ($accounts as $acc) { ?>
                                                <option value="<?php echo (int)$acc['id']; ?>" <?php echo ((string)$selected_account === (string)$acc['id'] ? 'selected' : ''); ?>>
                                                    <?php echo html_escape($acc['account_name']); ?>
                                                </option>
                                            <?php }
                                        } ?>
                                    </select>
                                </div>

                                <div class="form-group mright10">
                                    <label class="mright5">From:</label>
                                    <input type="date" name="from_date" class="form-control input-sm" value="<?php echo html_escape($from_date); ?>">
                                </div>

                                <div class="form-group mright10">
                                    <label class="mright5">To:</label>
                                    <input type="date" name="to_date" class="form-control input-sm" value="<?php echo html_escape($to_date); ?>">
                                </div>

                                <button type="submit" class="btn btn-default btn-sm"><i class="fa fa-filter mright5"></i>Filter</button>
                                <a href="<?php echo admin_url('social_analytics/raw_data/' . html_escape($platform) . '?tab=' . html_escape($active_data_tab)); ?>" class="btn btn-default btn-sm">Reset</a>
                            </form>
                        </div>

                        <!-- Data Tabs (Metrics vs Posts vs Demographics) -->
                        <ul class="nav nav-pills mbot15" role="tablist">
                            <li role="presentation" class="<?php echo ($active_data_tab === 'metrics' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/' . html_escape($platform) . '?tab=metrics' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <i class="fa fa-bar-chart mright5"></i><?php echo _l('sa_raw_data_metrics_tab'); ?>
                                    <span class="badge"><?php echo count($daily_metrics); ?></span>
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($active_data_tab === 'posts' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/' . html_escape($platform) . '?tab=posts' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <i class="fa fa-newspaper-o mright5"></i><?php echo _l('sa_raw_data_posts_tab'); ?>
                                    <span class="badge"><?php echo count($posts); ?></span>
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($active_data_tab === 'demographics' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/raw_data/' . html_escape($platform) . '?tab=demographics' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <i class="fa fa-users mright5"></i><?php echo _l('sa_raw_data_demographics_tab'); ?>
                                    <span class="badge"><?php echo count($demographics); ?></span>
                                </a>
                            </li>
                        </ul>

                        <!-- TAB 1: DAILY METRICS TABLE -->
                        <?php if ($active_data_tab === 'metrics') { ?>
                            <div class="table-responsive">
                                <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                    <thead>
                                        <tr>
                                            <th><?php echo _l('sa_metric_date'); ?></th>
                                            <th><?php echo _l('sa_account'); ?></th>
                                            <th><?php echo _l('sa_workspace'); ?></th>
                                            <th><?php echo _l('sa_overview_total_followers'); ?></th>
                                            <th><?php echo _l('sa_followers_net'); ?></th>
                                            <th><?php echo _l('sa_impressions'); ?></th>
                                            <th><?php echo _l('sa_views'); ?></th>
                                            <th><?php echo _l('sa_engagements'); ?></th>
                                            <th><?php echo _l('sa_likes'); ?></th>
                                            <th><?php echo _l('sa_comments'); ?></th>
                                            <th><?php echo _l('sa_shares'); ?></th>
                                            <th><?php echo _l('sa_source'); ?></th>
                                            <th><?php echo _l('actions'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($daily_metrics)) {
                                            foreach ($daily_metrics as $metric) { ?>
                                                <tr>
                                                    <td><strong><?php echo html_escape($metric['metric_date']); ?></strong></td>
                                                    <td><?php echo html_escape($metric['account_name']); ?></td>
                                                    <td><span class="label label-default"><?php echo html_escape($metric['workspace_name']); ?></span></td>
                                                    <td><?php echo number_format($metric['followers_total']); ?></td>
                                                    <td>
                                                        <?php
                                                        $net = $metric['followers_gained'] - $metric['followers_lost'];
                                                        if ($net > 0) {
                                                            echo '<span class="text-success bold">+' . number_format($net) . '</span>';
                                                        } elseif ($net < 0) {
                                                            echo '<span class="text-danger bold">' . number_format($net) . '</span>';
                                                        } else {
                                                            echo '<span class="text-muted">0</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td><?php echo number_format($metric['impressions']); ?></td>
                                                    <td><?php echo number_format($metric['views']); ?></td>
                                                    <td><strong><?php echo number_format($metric['engagements_total']); ?></strong></td>
                                                    <td><?php echo number_format($metric['reactions_likes']); ?></td>
                                                    <td><?php echo number_format($metric['comments']); ?></td>
                                                    <td><?php echo number_format($metric['shares_retweets']); ?></td>
                                                    <td>
                                                        <?php
                                                        if ($metric['source'] === 'api') {
                                                            echo '<span class="label label-success"><i class="fa fa-cloud mright5"></i>API</span>';
                                                        } elseif ($metric['source'] === 'import') {
                                                            echo '<span class="label label-info"><i class="fa fa-file-text-o mright5"></i>CSV</span>';
                                                        } else {
                                                            echo '<span class="label label-warning"><i class="fa fa-pencil mright5"></i>Manual</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php if (has_permission('social_analytics', '', 'delete')) { ?>
                                                            <a href="<?php echo admin_url('social_analytics/delete_raw_record/metric/' . (int)$metric['id'] . '?platform=' . html_escape($platform)); ?>" class="btn btn-danger btn-icon _delete" onclick="return confirm('Delete this daily metric?');">
                                                                <i class="fa fa-remove"></i>
                                                            </a>
                                                        <?php } ?>
                                                    </td>
                                                </tr>
                                            <?php }
                                        } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } ?>

                        <!-- TAB 2: POSTS TABLE -->
                        <?php if ($active_data_tab === 'posts') { ?>
                            <div class="table-responsive">
                                <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                    <thead>
                                        <tr>
                                            <th><?php echo _l('sa_published_at'); ?></th>
                                            <th><?php echo _l('sa_account'); ?></th>
                                            <th><?php echo _l('sa_post_type'); ?></th>
                                            <th><?php echo _l('sa_caption'); ?></th>
                                            <th><?php echo _l('sa_impressions'); ?></th>
                                            <th><?php echo _l('sa_views'); ?></th>
                                            <th><?php echo _l('sa_likes'); ?></th>
                                            <th><?php echo _l('sa_comments'); ?></th>
                                            <th><?php echo _l('sa_shares'); ?></th>
                                            <th><?php echo _l('sa_engagement_rate'); ?></th>
                                            <th><?php echo _l('sa_sentiment'); ?></th>
                                            <th><?php echo _l('actions'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($posts)) {
                                            foreach ($posts as $post) { ?>
                                                <tr>
                                                    <td><?php echo _dt($post['published_at']); ?></td>
                                                    <td><?php echo html_escape($post['account_name']); ?></td>
                                                    <td><span class="label label-primary"><?php echo strtoupper(html_escape($post['post_type'])); ?></span></td>
                                                    <td><?php echo html_escape(function_exists('character_limiter') ? character_limiter($post['caption'], 50) : (mb_strlen($post['caption']) > 50 ? mb_substr($post['caption'], 0, 47) . '...' : $post['caption'])); ?></td>
                                                    <td><?php echo number_format($post['impressions']); ?></td>
                                                    <td><?php echo number_format($post['views']); ?></td>
                                                    <td><?php echo number_format($post['likes']); ?></td>
                                                    <td><?php echo number_format($post['comments']); ?></td>
                                                    <td><?php echo number_format($post['shares']); ?></td>
                                                    <td><span class="label label-info"><?php echo number_format($post['engagement_rate'], 2); ?>%</span></td>
                                                    <td>
                                                        <?php
                                                        if ($post['sentiment'] === 'positive') {
                                                            echo '<span class="label label-success">Positive</span>';
                                                        } elseif ($post['sentiment'] === 'negative') {
                                                            echo '<span class="label label-danger">Negative</span>';
                                                        } else {
                                                            echo '<span class="label label-default">Neutral</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php if (has_permission('social_analytics', '', 'delete')) { ?>
                                                            <a href="<?php echo admin_url('social_analytics/delete_raw_record/post/' . (int)$post['id'] . '?platform=' . html_escape($platform)); ?>" class="btn btn-danger btn-icon _delete" onclick="return confirm('Delete this post?');">
                                                                <i class="fa fa-remove"></i>
                                                            </a>
                                                        <?php } ?>
                                                    </td>
                                                </tr>
                                            <?php }
                                        } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } ?>

                        <!-- TAB 3: DEMOGRAPHICS TABLE -->
                        <?php if ($active_data_tab === 'demographics') { ?>
                            <div class="table-responsive">
                                <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                    <thead>
                                        <tr>
                                            <th>Recorded Date</th>
                                            <th><?php echo _l('sa_account'); ?></th>
                                            <th>Dimension Type</th>
                                            <th>Dimension Key</th>
                                            <th>Value (%)</th>
                                            <th>Audience Focus</th>
                                            <th><?php echo _l('actions'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($demographics)) {
                                            foreach ($demographics as $demo) { ?>
                                                <tr>
                                                    <td><strong><?php echo html_escape($demo['recorded_date']); ?></strong></td>
                                                    <td><?php echo html_escape($demo['account_name']); ?></td>
                                                    <td><span class="label label-info"><?php echo ucfirst(html_escape($demo['dimension_type'])); ?></span></td>
                                                    <td><code><?php echo html_escape($demo['dimension_key']); ?></code></td>
                                                    <td><strong><?php echo number_format($demo['metric_value'], 2); ?>%</strong></td>
                                                    <td><span class="label label-default"><?php echo ucfirst(html_escape($demo['audience_type'])); ?></span></td>
                                                    <td>
                                                        <?php if (has_permission('social_analytics', '', 'delete')) { ?>
                                                            <a href="<?php echo admin_url('social_analytics/delete_raw_record/demographic/' . (int)$demo['id'] . '?platform=' . html_escape($platform)); ?>" class="btn btn-danger btn-icon _delete" onclick="return confirm('Delete this demographic record?');">
                                                                <i class="fa fa-remove"></i>
                                                            </a>
                                                        <?php } ?>
                                                    </td>
                                                </tr>
                                            <?php }
                                        } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('social_analytics/raw_data/manual_entry_modal'); ?>
<?php $this->load->view('social_analytics/raw_data/import_modal'); ?>

<?php init_tail(); ?>
</body>
</html>

