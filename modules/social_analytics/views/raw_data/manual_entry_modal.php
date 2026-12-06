<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="modal fade" id="manual_entry_modal" tabindex="-1" role="dialog" aria-labelledby="manualEntryModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="manualEntryModalLabel">
                    <i class="fa fa-pencil-square-o mright5 text-info"></i><?php echo _l('sa_add_manual_entry'); ?>
                </h4>
            </div>

            <?php echo form_open(admin_url('social_analytics/add_manual_entry'), ['id' => 'manual_entry_form']); ?>
            <input type="hidden" name="platform" value="<?php echo html_escape($platform); ?>">

            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="manual_entry_type" class="control-label"><small class="req text-danger">* </small>Entry Category</label>
                            <select name="entry_type" id="manual_entry_type" class="selectpicker" data-width="100%" onchange="switch_entry_type(this.value);">
                                <option value="metric" selected><?php echo _l('sa_raw_data_metrics_tab'); ?></option>
                                <option value="post"><?php echo _l('sa_raw_data_posts_tab'); ?></option>
                                <option value="demographic"><?php echo _l('sa_raw_data_demographics_tab'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="manual_account_id" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_select_account'); ?></label>
                            <select name="account_id" id="manual_account_id" class="selectpicker" data-width="100%" data-live-search="true" required="required">
                                <option value=""><?php echo _l('sa_select_account'); ?></option>
                                <?php if (!empty($accounts)) {
                                    foreach ($accounts as $acc) { ?>
                                        <option value="<?php echo (int)$acc['id']; ?>"><?php echo html_escape($acc['account_name'] . ' (' . $acc['account_external_id'] . ')'); ?></option>
                                    <?php }
                                } ?>
                            </select>
                        </div>
                    </div>
                </div>

                <hr class="hr-panel-heading" />

                <!-- SECTION 1: DAILY METRIC FIELDS -->
                <div id="section_metric">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="metric_date" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_metric_date'); ?></label>
                                <input type="date" id="metric_date" name="metric_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required="required">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="followers_total" class="control-label"><?php echo _l('sa_overview_total_followers'); ?></label>
                                <input type="number" id="followers_total" name="followers_total" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="followers_gained" class="control-label">Followers Gained / Lost</label>
                                <div class="row">
                                    <div class="col-xs-6"><input type="number" name="followers_gained" class="form-control" placeholder="+ Gain" value="0"></div>
                                    <div class="col-xs-6"><input type="number" name="followers_lost" class="form-control" placeholder="- Loss" value="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="impressions" class="control-label"><?php echo _l('sa_impressions'); ?></label>
                                <input type="number" id="impressions" name="impressions" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="views" class="control-label"><?php echo _l('sa_views'); ?></label>
                                <input type="number" id="views" name="views" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="watch_time_minutes" class="control-label"><?php echo _l('sa_watch_time'); ?></label>
                                <input type="number" step="0.01" id="watch_time_minutes" name="watch_time_minutes" class="form-control" value="0.00">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="reactions_likes" class="control-label"><?php echo _l('sa_likes'); ?></label>
                                <input type="number" id="reactions_likes" name="reactions_likes" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="comments" class="control-label"><?php echo _l('sa_comments'); ?></label>
                                <input type="number" id="comments" name="comments" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="shares_retweets" class="control-label"><?php echo _l('sa_shares'); ?></label>
                                <input type="number" id="shares_retweets" name="shares_retweets" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="clicks" class="control-label"><?php echo _l('sa_clicks'); ?></label>
                                <input type="number" id="clicks" name="clicks" class="form-control" value="0">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="profile_actions" class="control-label"><?php echo _l('sa_profile_actions'); ?></label>
                                <input type="number" id="profile_actions" name="profile_actions" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="messages_count" class="control-label"><?php echo _l('sa_messages'); ?></label>
                                <input type="number" id="messages_count" name="messages_count" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="posts_published" class="control-label"><?php echo _l('sa_posts_published'); ?></label>
                                <input type="number" id="posts_published" name="posts_published" class="form-control" value="1">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: POST FIELDS -->
                <div id="section_post" class="hide">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="external_post_id" class="control-label">External Post ID / URL</label>
                                <input type="text" id="external_post_id" name="external_post_id" class="form-control" placeholder="e.g. 1792849102847">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="post_type" class="control-label"><?php echo _l('sa_post_type'); ?></label>
                                <select name="post_type" id="post_type" class="selectpicker" data-width="100%">
                                    <option value="post">Standard Post</option>
                                    <option value="reel">Reel / Short</option>
                                    <option value="video">Video</option>
                                    <option value="story">Story</option>
                                    <option value="image">Image / Carousel</option>
                                    <option value="text">Text / Tweet</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="sentiment" class="control-label"><?php echo _l('sa_sentiment'); ?></label>
                                <select name="sentiment" id="sentiment" class="selectpicker" data-width="100%">
                                    <option value="positive">Positive</option>
                                    <option value="neutral" selected>Neutral</option>
                                    <option value="negative">Negative</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="caption" class="control-label"><?php echo _l('sa_caption'); ?></label>
                        <textarea id="caption" name="caption" class="form-control" rows="3" placeholder="Post caption, hashtags, and text..."></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="p_impressions" class="control-label"><?php echo _l('sa_impressions'); ?></label>
                                <input type="number" id="p_impressions" name="impressions" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="p_likes" class="control-label"><?php echo _l('sa_likes'); ?></label>
                                <input type="number" id="p_likes" name="likes" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="p_comments" class="control-label"><?php echo _l('sa_comments'); ?></label>
                                <input type="number" id="p_comments" name="comments" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="p_shares" class="control-label"><?php echo _l('sa_shares'); ?></label>
                                <input type="number" id="p_shares" name="shares" class="form-control" value="0">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: DEMOGRAPHIC FIELDS -->
                <div id="section_demographic" class="hide">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="recorded_date" class="control-label"><small class="req text-danger">* </small>Recorded Date</label>
                                <input type="date" id="recorded_date" name="recorded_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dimension_type" class="control-label">Dimension Type</label>
                                <select name="dimension_type" id="dimension_type" class="selectpicker" data-width="100%">
                                    <option value="age">Age Bracket</option>
                                    <option value="gender">Gender</option>
                                    <option value="country">Country</option>
                                    <option value="language">Language</option>
                                    <option value="device">Device</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="audience_type" class="control-label">Audience Focus</label>
                                <select name="audience_type" id="audience_type" class="selectpicker" data-width="100%">
                                    <option value="follower">Followers</option>
                                    <option value="viewer">Viewers / Reach</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dimension_key" class="control-label"><small class="req text-danger">* </small>Dimension Key</label>
                                <input type="text" id="dimension_key" name="dimension_key" class="form-control" placeholder="e.g. 18-24, female, US, iOS, en">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="metric_value" class="control-label"><small class="req text-danger">* </small>Percentage / Value (%)</label>
                                <input type="number" step="0.01" id="metric_value" name="metric_value" class="form-control" placeholder="e.g. 42.50">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-info"><?php echo _l('submit'); ?></button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script>
    function switch_entry_type(type) {
        $('#section_metric').addClass('hide');
        $('#section_post').addClass('hide');
        $('#section_demographic').addClass('hide');

        if (type === 'metric') {
            $('#section_metric').removeClass('hide');
        } else if (type === 'post') {
            $('#section_post').removeClass('hide');
        } else if (type === 'demographic') {
            $('#section_demographic').removeClass('hide');
        }
    }
</script>

