<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<link rel="stylesheet" type="text/css" href="<?php echo module_dir_url('social_analytics', 'assets/css/social_analytics.css'); ?>?v=2.2">

<div id="wrapper">
    <div class="content">
        <div class="row">
            <!-- Left Tabs Navigation -->
            <div class="col-md-3">
                <ul class="nav navbar-pills navbar-pills-flat nav-tabs nav-stacked" id="sa-settings-tabs" role="tablist">
                    <li role="presentation" class="<?php echo ($active_tab === 'general' ? 'active' : ''); ?>">
                        <a href="#tab_general" class="sa-tab-nav-btn" data-tab-name="general" aria-controls="tab_general" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge gen"><i class="fa fa-cogs"></i></span>
                            <span class="font-medium"><?php echo _l('sa_settings_general'); ?></span>
                        </a>
                    </li>
                    <li role="presentation" class="<?php echo ($active_tab === 'facebook' ? 'active' : ''); ?>">
                        <a href="#tab_facebook" class="sa-tab-nav-btn" data-tab-name="facebook" aria-controls="tab_facebook" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge fb"><?php echo sa_platform_svg('facebook', 13); ?></span>
                            <span class="font-medium"><?php echo _l('sa_settings_facebook'); ?></span>
                        </a>
                    </li>
                    <li role="presentation" class="<?php echo ($active_tab === 'instagram' ? 'active' : ''); ?>">
                        <a href="#tab_instagram" class="sa-tab-nav-btn" data-tab-name="instagram" aria-controls="tab_instagram" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge ig"><?php echo sa_platform_svg('instagram', 13); ?></span>
                            <span class="font-medium"><?php echo _l('sa_settings_instagram'); ?></span>
                        </a>
                    </li>
                    <li role="presentation" class="<?php echo ($active_tab === 'threads' ? 'active' : ''); ?>">
                        <a href="#tab_threads" class="sa-tab-nav-btn" data-tab-name="threads" aria-controls="tab_threads" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge th"><?php echo sa_platform_svg('threads', 13); ?></span>
                            <span class="font-medium"><?php echo _l('sa_settings_threads'); ?></span>
                        </a>
                    </li>
                    <li role="presentation" class="<?php echo ($active_tab === 'tiktok' ? 'active' : ''); ?>">
                        <a href="#tab_tiktok" class="sa-tab-nav-btn" data-tab-name="tiktok" aria-controls="tab_tiktok" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge tt"><?php echo sa_platform_svg('tiktok', 13); ?></span>
                            <span class="font-medium"><?php echo _l('sa_settings_tiktok'); ?></span>
                        </a>
                    </li>
                    <li role="presentation" class="<?php echo ($active_tab === 'x' ? 'active' : ''); ?>">
                        <a href="#tab_x" class="sa-tab-nav-btn" data-tab-name="x" aria-controls="tab_x" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge x"><?php echo sa_platform_svg('x', 13); ?></span>
                            <span class="font-medium"><?php echo _l('sa_settings_x'); ?></span>
                        </a>
                    </li>
                    <li role="presentation" class="<?php echo ($active_tab === 'youtube' ? 'active' : ''); ?>">
                        <a href="#tab_youtube" class="sa-tab-nav-btn" data-tab-name="youtube" aria-controls="tab_youtube" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge yt"><?php echo sa_platform_svg('youtube', 13); ?></span>
                            <span class="font-medium"><?php echo _l('sa_settings_youtube'); ?></span>
                        </a>
                    </li>
                    <li role="presentation" class="<?php echo ($active_tab === 'linkedin' ? 'active' : ''); ?>">
                        <a href="#tab_linkedin" class="sa-tab-nav-btn" data-tab-name="linkedin" aria-controls="tab_linkedin" role="tab" data-toggle="tab">
                            <span class="sa-platform-badge li"><?php echo sa_platform_svg('linkedin', 13); ?></span>
                            <span class="font-medium"><?php echo _l('sa_settings_linkedin'); ?></span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Tab Panes Container -->
            <div class="col-md-9">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tab-content">

                            <!-- ========================================== -->
                            <!-- 1. GENERAL & SYNC TAB                      -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'general' ? 'active' : ''); ?>" id="tab_general">
                                <h4><i class="fa fa-cogs text-info mright5"></i><?php echo _l('sa_settings_general'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="general">

                                <div class="form-group">
                                    <label for="sa_cron_sync_interval" class="control-label"><?php echo _l('sa_settings_cron_interval'); ?></label>
                                    <select name="sa_cron_sync_interval" id="sa_cron_sync_interval" class="selectpicker" data-width="100%">
                                        <option value="hourly" <?php echo (($settings['sa_cron_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                        <option value="every_6h" <?php echo (($settings['sa_cron_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                        <option value="every_12h" <?php echo (($settings['sa_cron_sync_interval'] ?? '') === 'every_12h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_12h'); ?></option>
                                        <option value="daily" <?php echo (($settings['sa_cron_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="sa_default_date_range" class="control-label"><?php echo _l('sa_settings_default_range'); ?></label>
                                    <select name="sa_default_date_range" id="sa_default_date_range" class="selectpicker" data-width="100%">
                                        <option value="last_7_days" <?php echo (($settings['sa_default_date_range'] ?? '') === 'last_7_days' ? 'selected' : ''); ?>><?php echo _l('sa_range_last_7_days'); ?></option>
                                        <option value="last_30_days" <?php echo (($settings['sa_default_date_range'] ?? '') === 'last_30_days' ? 'selected' : ''); ?>><?php echo _l('sa_range_last_30_days'); ?></option>
                                        <option value="last_90_days" <?php echo (($settings['sa_default_date_range'] ?? '') === 'last_90_days' ? 'selected' : ''); ?>><?php echo _l('sa_range_last_90_days'); ?></option>
                                        <option value="this_month" <?php echo (($settings['sa_default_date_range'] ?? '') === 'this_month' ? 'selected' : ''); ?>><?php echo _l('sa_range_this_month'); ?></option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="sa_aggregator_api_key" class="control-label"><?php echo _l('sa_settings_aggregator_key'); ?></label>
                                    <input type="password" id="sa_aggregator_api_key" name="sa_aggregator_api_key" class="form-control" value="<?php echo html_escape($settings['sa_aggregator_api_key'] ?? ''); ?>" placeholder="API Token for external data aggregation fallback">
                                </div>

                                <hr />
                                <h5 class="bold mbot10"><i class="fa fa-magic mright5" style="color:#6366f1;"></i>AI Content &amp; Creative Studio Keys <small class="text-muted">(Optional — built-in Smart Niche Engine works without any key)</small></h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_openai_api_key" class="control-label">OpenAI API Key (Optional)</label>
                                            <input type="password" id="sa_openai_api_key" name="sa_openai_api_key" class="form-control" value="<?php echo html_escape($settings['sa_openai_api_key'] ?? ''); ?>" placeholder="sk-...">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_gemini_api_key" class="control-label">Google Gemini API Key <small class="text-muted">(Copy, Omni Video &amp; Lyria Music)</small></label>
                                            <input type="password" id="sa_gemini_api_key" name="sa_gemini_api_key" class="form-control" value="<?php echo html_escape($settings['sa_gemini_api_key'] ?? ''); ?>" placeholder="AIza...">
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- ========================================== -->
                            <!-- 2. FACEBOOK API TAB                        -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'facebook' ? 'active' : ''); ?>" id="tab_facebook">
                                <h4><i class="fa fa-facebook-square text-primary mright5"></i><?php echo _l('sa_settings_facebook'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <!-- Guide Card -->
                                <div class="sa-guide-card">
                                    <div class="guide-header">
                                        <h5 class="guide-title"><i class="fa fa-book text-info mright5"></i> How to Get Meta / Facebook API Credentials</h5>
                                        <a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary">
                                            <i class="fa fa-external-link mright5"></i> Meta Developer Portal
                                        </a>
                                    </div>
                                    <ol class="sa-guide-steps">
                                        <li>Log in to <strong>Meta for Developers</strong> and click <strong>Create App</strong>.</li>
                                        <li>Select <strong>Other</strong> &rarr; <strong>Business</strong> (or Consumer) as the App Type.</li>
                                        <li>In the App Dashboard, add <strong>Facebook Login for Business</strong> &amp; <strong>Pages API</strong> use case and enable permissions: <code>pages_show_list</code>, <code>business_management</code>, <code>pages_read_engagement</code>, <code>pages_manage_posts</code>, <code>instagram_basic</code>, <code>instagram_content_publish</code>, and <code>read_insights</code>.</li>
                                        <li><strong>Recommended for Business Apps:</strong> Go to <strong>Facebook Login for Business &rarr; Configurations &rarr; + Create configuration</strong>, choose <strong>User access token</strong> (60 days), select all Facebook &amp; Instagram Page permissions, and paste the <strong>Configuration ID</strong> below.</li>
                                        <li>When authorizing, Meta first prompts <em>"Continue as [Your Name]?"</em> (your Page Admin login), then Step 2 lets you choose your <strong>Business Portfolio &amp; Pages</strong>.</li>
                                        <li>Navigate to <strong>Facebook Login for Business &rarr; Settings</strong>, and paste the <strong>OAuth Redirect URI</strong> below into <strong>Valid OAuth Redirect URIs</strong>.</li>
                                        <li>Go to <strong>App Settings &rarr; Basic</strong>, copy your <strong>App ID</strong> and <strong>App Secret</strong>, and paste them into the fields below.</li>
                                    </ol>
                                </div>

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="facebook">

                                <div class="form-group">
                                    <label for="sa_facebook_app_id" class="control-label"><?php echo _l('sa_settings_app_id'); ?></label>
                                    <input type="text" id="sa_facebook_app_id" name="sa_facebook_app_id" class="form-control" value="<?php echo html_escape($settings['sa_facebook_app_id'] ?? ''); ?>" placeholder="Meta App ID">
                                </div>

                                <div class="form-group">
                                    <label for="sa_facebook_app_secret" class="control-label"><?php echo _l('sa_settings_app_secret'); ?></label>
                                    <input type="password" id="sa_facebook_app_secret" name="sa_facebook_app_secret" class="form-control" value="<?php echo html_escape($settings['sa_facebook_app_secret'] ?? ''); ?>" placeholder="Meta App Secret">
                                </div>

                                <div class="form-group">
                                    <label for="sa_facebook_config_id" class="control-label">Facebook Login for Business Configuration ID (<code>config_id</code>) <small class="text-muted">(Recommended for Business Apps &amp; Page Selector)</small></label>
                                    <input type="text" id="sa_facebook_config_id" name="sa_facebook_config_id" class="form-control" value="<?php echo html_escape($settings['sa_facebook_config_id'] ?? ''); ?>" placeholder="e.g. 1234567890123456 (Optional — fixes Page/Business permission prompts)">
                                    <p class="help-block small text-muted">If Meta only asks for your name &amp; profile picture instead of listing Businesses/Pages, create a Configuration in <strong>Meta App &rarr; Facebook Login for Business &rarr; Configurations</strong> and paste its ID here.</p>
                                </div>

                                <div class="form-group">
                                    <label for="sa_facebook_redirect_uri" class="control-label"><?php echo _l('sa_settings_redirect_uri'); ?></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_facebook_redirect_uri" name="sa_facebook_redirect_uri" class="form-control" readonly value="<?php echo html_escape($settings['sa_facebook_redirect_uri'] ?? site_url('social_analytics/oauth_callback/facebook')); ?>">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="navigator.clipboard.writeText($('#sa_facebook_redirect_uri').val()); alert_float('success', 'Copied Redirect URI to clipboard');"><i class="fa fa-copy"></i></button>
                                        </span>
                                    </div>
                                    <p class="help-block text-muted small"><?php echo _l('sa_settings_redirect_uri_help'); ?></p>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_facebook_api_tier" class="control-label"><?php echo _l('sa_settings_api_tier'); ?></label>
                                            <input type="text" id="sa_facebook_api_tier" name="sa_facebook_api_tier" class="form-control" value="<?php echo html_escape($settings['sa_facebook_api_tier'] ?? 'graph_v21'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_facebook_sync_interval" class="control-label"><?php echo _l('sa_settings_sync_interval'); ?></label>
                                            <select name="sa_facebook_sync_interval" id="sa_facebook_sync_interval" class="selectpicker" data-width="100%">
                                                <option value="hourly" <?php echo (($settings['sa_facebook_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                                <option value="every_6h" <?php echo (($settings['sa_facebook_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                                <option value="daily" <?php echo (($settings['sa_facebook_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="sa_facebook_ad_account_id" class="control-label">Meta Ad Account ID <small class="text-muted">(Optional — for Paid Ad Campaigns Manager)</small></label>
                                    <input type="text" id="sa_facebook_ad_account_id" name="sa_facebook_ad_account_id" class="form-control" value="<?php echo html_escape($settings['sa_facebook_ad_account_id'] ?? ''); ?>" placeholder="act_123456789012345">
                                    <p class="help-block small text-muted">Enter your Meta Ads Manager Ad Account ID (e.g. <code>act_123456789</code>) to sync campaigns &amp; ad insights directly from the Ad Campaigns Manager.</p>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- ========================================== -->
                            <!-- 3. INSTAGRAM API TAB                       -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'instagram' ? 'active' : ''); ?>" id="tab_instagram">
                                <h4><i class="fa fa-instagram text-danger mright5"></i><?php echo _l('sa_settings_instagram'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <!-- Guide Card -->
                                <div class="sa-guide-card">
                                    <div class="guide-header">
                                        <h5 class="guide-title"><i class="fa fa-book text-info mright5"></i> How to Get Instagram Graph API Credentials</h5>
                                        <a href="https://developers.facebook.com/docs/instagram-platform/instagram-graph-api/" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary">
                                            <i class="fa fa-external-link mright5"></i> Instagram API Docs
                                        </a>
                                    </div>
                                    <ol class="sa-guide-steps">
                                        <li>Instagram uses the <strong>Meta for Developers</strong> ecosystem. You can reuse your Facebook Meta App ID & Secret or create a separate App.</li>
                                        <li>Add the <strong>Instagram Graph API</strong> product to your App and enable permissions: <code>instagram_basic</code>, <code>instagram_content_publish</code>, and <code>instagram_manage_insights</code>.</li>
                                        <li>Under <strong>Facebook Login &rarr; Settings</strong>, add the <strong>Instagram OAuth Redirect URI</strong> below.</li>
                                        <li>Ensure the target Instagram Professional/Business account is connected to a Facebook Page managed by your user.</li>
                                    </ol>
                                </div>

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="instagram">

                                <div class="form-group">
                                    <label for="sa_instagram_app_id" class="control-label"><?php echo _l('sa_settings_app_id'); ?></label>
                                    <input type="text" id="sa_instagram_app_id" name="sa_instagram_app_id" class="form-control" value="<?php echo html_escape($settings['sa_instagram_app_id'] ?? ''); ?>" placeholder="Meta / Instagram App ID">
                                </div>

                                <div class="form-group">
                                    <label for="sa_instagram_app_secret" class="control-label"><?php echo _l('sa_settings_app_secret'); ?></label>
                                    <input type="password" id="sa_instagram_app_secret" name="sa_instagram_app_secret" class="form-control" value="<?php echo html_escape($settings['sa_instagram_app_secret'] ?? ''); ?>" placeholder="Meta / Instagram App Secret">
                                </div>

                                <div class="form-group">
                                    <label for="sa_instagram_redirect_uri" class="control-label"><?php echo _l('sa_settings_redirect_uri'); ?></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_instagram_redirect_uri" name="sa_instagram_redirect_uri" class="form-control" readonly value="<?php echo html_escape($settings['sa_instagram_redirect_uri'] ?? site_url('social_analytics/oauth_callback/instagram')); ?>">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="navigator.clipboard.writeText($('#sa_instagram_redirect_uri').val()); alert_float('success', 'Copied Redirect URI to clipboard');"><i class="fa fa-copy"></i></button>
                                        </span>
                                    </div>
                                    <p class="help-block text-muted small"><?php echo _l('sa_settings_redirect_uri_help'); ?></p>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_instagram_api_tier" class="control-label"><?php echo _l('sa_settings_api_tier'); ?></label>
                                            <input type="text" id="sa_instagram_api_tier" name="sa_instagram_api_tier" class="form-control" value="<?php echo html_escape($settings['sa_instagram_api_tier'] ?? 'graph_v21'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_instagram_sync_interval" class="control-label"><?php echo _l('sa_settings_sync_interval'); ?></label>
                                            <select name="sa_instagram_sync_interval" id="sa_instagram_sync_interval" class="selectpicker" data-width="100%">
                                                <option value="hourly" <?php echo (($settings['sa_instagram_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                                <option value="every_6h" <?php echo (($settings['sa_instagram_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                                <option value="daily" <?php echo (($settings['sa_instagram_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- ========================================== -->
                            <!-- 4. THREADS API TAB                         -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'threads' ? 'active' : ''); ?>" id="tab_threads">
                                <h4><i class="fa fa-at text-dark mright5"></i><?php echo _l('sa_settings_threads'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <!-- Guide Card -->
                                <div class="sa-guide-card">
                                    <div class="guide-header">
                                        <h5 class="guide-title"><i class="fa fa-book text-info mright5"></i> How to Get Meta Threads API Credentials</h5>
                                        <a href="https://developers.facebook.com/docs/threads/" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary">
                                            <i class="fa fa-external-link mright5"></i> Threads API Portal
                                        </a>
                                    </div>
                                    <ol class="sa-guide-steps">
                                        <li>Log in to <strong>Meta for Developers</strong> and select or create an App.</li>
                                        <li>Under <strong>Add Products</strong>, locate and add the <strong>Threads API</strong> product.</li>
                                        <li>Configure the <strong>Redirect Callback URLs</strong> by pasting the <strong>OAuth Redirect URI</strong> shown below.</li>
                                        <li>Request permissions: <code>threads_basic</code>, <code>threads_content_publish</code>, and <code>threads_read_replies</code>.</li>
                                        <li>Copy your Meta <strong>App ID</strong> and <strong>App Secret</strong> into the form below.</li>
                                    </ol>
                                </div>

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="threads">

                                <div class="form-group">
                                    <label for="sa_threads_app_id" class="control-label"><?php echo _l('sa_settings_app_id'); ?></label>
                                    <input type="text" id="sa_threads_app_id" name="sa_threads_app_id" class="form-control" value="<?php echo html_escape($settings['sa_threads_app_id'] ?? ''); ?>" placeholder="Threads / Meta App ID">
                                </div>

                                <div class="form-group">
                                    <label for="sa_threads_app_secret" class="control-label"><?php echo _l('sa_settings_app_secret'); ?></label>
                                    <input type="password" id="sa_threads_app_secret" name="sa_threads_app_secret" class="form-control" value="<?php echo html_escape($settings['sa_threads_app_secret'] ?? ''); ?>" placeholder="Threads / Meta App Secret">
                                </div>

                                <div class="form-group">
                                    <label for="sa_threads_redirect_uri" class="control-label"><?php echo _l('sa_settings_redirect_uri'); ?></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_threads_redirect_uri" name="sa_threads_redirect_uri" class="form-control" readonly value="<?php echo html_escape($settings['sa_threads_redirect_uri'] ?? site_url('social_analytics/oauth_callback/threads')); ?>">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="navigator.clipboard.writeText($('#sa_threads_redirect_uri').val()); alert_float('success', 'Copied Redirect URI to clipboard');"><i class="fa fa-copy"></i></button>
                                        </span>
                                    </div>
                                    <p class="help-block text-muted small"><?php echo _l('sa_settings_redirect_uri_help'); ?></p>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_threads_api_tier" class="control-label"><?php echo _l('sa_settings_api_tier'); ?></label>
                                            <input type="text" id="sa_threads_api_tier" name="sa_threads_api_tier" class="form-control" value="<?php echo html_escape($settings['sa_threads_api_tier'] ?? 'graph_v1'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_threads_sync_interval" class="control-label"><?php echo _l('sa_settings_sync_interval'); ?></label>
                                            <select name="sa_threads_sync_interval" id="sa_threads_sync_interval" class="selectpicker" data-width="100%">
                                                <option value="hourly" <?php echo (($settings['sa_threads_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                                <option value="every_6h" <?php echo (($settings['sa_threads_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                                <option value="daily" <?php echo (($settings['sa_threads_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- ========================================== -->
                            <!-- 5. TIKTOK API TAB                          -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'tiktok' ? 'active' : ''); ?>" id="tab_tiktok">
                                <h4><i class="fa fa-music text-info mright5"></i><?php echo _l('sa_settings_tiktok'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <!-- Guide Card -->
                                <div class="sa-guide-card">
                                    <div class="guide-header">
                                        <h5 class="guide-title"><i class="fa fa-book text-info mright5"></i> How to Get TikTok Developer Credentials</h5>
                                        <a href="https://developers.tiktok.com/" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary">
                                            <i class="fa fa-external-link mright5"></i> TikTok Developers
                                        </a>
                                    </div>
                                    <ol class="sa-guide-steps">
                                        <li>Log in to the <strong>TikTok for Developers Portal</strong>.</li>
                                        <li>Go to <strong>Manage Apps &rarr; Create App</strong> and set <strong>App name</strong> to <code>Q4I CRM</code> (must match the public site title, Privacy Policy, and Terms of Service). Set <strong>Website URL</strong> to <code>https://crm.q4iltd.com</code>, <strong>Privacy Policy URL</strong> to <code>https://crm.q4iltd.com/privacy-policy</code>, and <strong>Terms of Service URL</strong> to <code>https://crm.q4iltd.com/terms-of-service</code>.</li>
                                        <li>In your review notes &amp; demo video, clearly demonstrate that <strong>Q4I CRM</strong> is a <strong>public multi-tenant SaaS platform</strong> where external businesses register on <code>crm.q4iltd.com</code> and connect their own TikTok accounts (do <strong>not</strong> describe it as an internal company tool, or TikTok will reject it).</li>
                                        <li>Under <strong>Products</strong>, add <strong>Login Kit</strong> and <strong>Content Posting API</strong> (select only the scopes actually enabled in your approved app build). For Direct Post, complete <strong>Verify domain</strong> under Content Posting API.</li>
                                        <li>In the <strong>Redirect Domains / Redirect URI</strong> field, paste the <strong>OAuth Redirect URI</strong> shown below.</li>
                                        <li>Copy the generated <strong>Client Key</strong> (App ID) and <strong>Client Secret</strong> into the form below.</li>
                                    </ol>
                                </div>

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="tiktok">

                                <div class="form-group">
                                    <label for="sa_tiktok_app_id" class="control-label"><?php echo _l('sa_settings_app_id'); ?> (Client Key)</label>
                                    <input type="text" id="sa_tiktok_app_id" name="sa_tiktok_app_id" class="form-control" value="<?php echo html_escape($settings['sa_tiktok_app_id'] ?? ''); ?>" placeholder="TikTok Client Key">
                                </div>

                                <div class="form-group">
                                    <label for="sa_tiktok_app_secret" class="control-label"><?php echo _l('sa_settings_app_secret'); ?> (Client Secret)</label>
                                    <input type="password" id="sa_tiktok_app_secret" name="sa_tiktok_app_secret" class="form-control" value="<?php echo html_escape($settings['sa_tiktok_app_secret'] ?? ''); ?>" placeholder="TikTok Client Secret">
                                </div>

                                <div class="form-group">
                                    <label for="sa_tiktok_redirect_uri" class="control-label"><?php echo _l('sa_settings_redirect_uri'); ?></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_tiktok_redirect_uri" name="sa_tiktok_redirect_uri" class="form-control" readonly value="<?php echo html_escape($settings['sa_tiktok_redirect_uri'] ?? site_url('social_analytics/oauth_callback/tiktok')); ?>">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="navigator.clipboard.writeText($('#sa_tiktok_redirect_uri').val()); alert_float('success', 'Copied Redirect URI to clipboard');"><i class="fa fa-copy"></i></button>
                                        </span>
                                    </div>
                                    <p class="help-block text-muted small"><?php echo _l('sa_settings_redirect_uri_help'); ?></p>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_tiktok_api_tier" class="control-label"><?php echo _l('sa_settings_api_tier'); ?></label>
                                            <input type="text" id="sa_tiktok_api_tier" name="sa_tiktok_api_tier" class="form-control" value="<?php echo html_escape($settings['sa_tiktok_api_tier'] ?? 'display_api'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_tiktok_sync_interval" class="control-label"><?php echo _l('sa_settings_sync_interval'); ?></label>
                                            <select name="sa_tiktok_sync_interval" id="sa_tiktok_sync_interval" class="selectpicker" data-width="100%">
                                                <option value="hourly" <?php echo (($settings['sa_tiktok_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                                <option value="every_6h" <?php echo (($settings['sa_tiktok_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                                <option value="daily" <?php echo (($settings['sa_tiktok_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- ========================================== -->
                            <!-- 6. X (TWITTER) API TAB                     -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'x' ? 'active' : ''); ?>" id="tab_x">
                                <h4><b>𝕏</b> <?php echo _l('sa_settings_x'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <!-- Guide Card -->
                                <div class="sa-guide-card">
                                    <div class="guide-header">
                                        <h5 class="guide-title"><i class="fa fa-book text-info mright5"></i> How to Get X (Twitter) Developer Credentials</h5>
                                        <a href="https://developer.x.com/en/portal/dashboard" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary">
                                            <i class="fa fa-external-link mright5"></i> X Developer Portal
                                        </a>
                                    </div>
                                    <ol class="sa-guide-steps">
                                        <li>Sign in to the <strong>X Developer Portal</strong> with your developer account.</li>
                                        <li>Create a <strong>Project</strong> and link or generate a new <strong>App</strong>.</li>
                                        <li>Under <strong>User Authentication Settings</strong>, click <strong>Set Up</strong>:
                                            <br>&bull; Set App permissions to <strong>Read and write</strong> (required to publish Tweets).
                                            <br>&bull; Choose <strong>OAuth 2.0</strong> with <strong>Web App, Automated App or Bot</strong>.
                                            <br>&bull; Paste the <strong>OAuth Redirect URI</strong> below into <strong>Callback URI / Redirect URL</strong>.
                                            <br>&bull; Set Website URL to your CRM domain.
                                        </li>
                                        <li>Under <strong>Keys and Tokens &rarr; OAuth 2.0 Client ID and Client Secret</strong>, copy your <strong>Client ID</strong> and <strong>Client Secret</strong> below (App-Only Bearer Token works for reading metrics only, not posting).</li>
                                    </ol>
                                </div>

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="x">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_x_oauth2_client_id" class="control-label">OAuth 2.0 Client ID <small class="text-muted">(Recommended for Tweeting)</small></label>
                                            <input type="text" id="sa_x_oauth2_client_id" name="sa_x_oauth2_client_id" class="form-control" value="<?php echo html_escape($settings['sa_x_oauth2_client_id'] ?? ''); ?>" placeholder="OAuth 2.0 Client ID from Keys & Tokens">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_x_oauth2_client_secret" class="control-label">OAuth 2.0 Client Secret</label>
                                            <input type="password" id="sa_x_oauth2_client_secret" name="sa_x_oauth2_client_secret" class="form-control" value="<?php echo html_escape($settings['sa_x_oauth2_client_secret'] ?? ''); ?>" placeholder="OAuth 2.0 Client Secret">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="sa_x_api_key" class="control-label"><?php echo _l('sa_settings_app_id'); ?> / Consumer API Key <small class="text-muted">(Fallback if OAuth 2.0 Client ID above is blank)</small></label>
                                    <input type="text" id="sa_x_api_key" name="sa_x_api_key" class="form-control" value="<?php echo html_escape($settings['sa_x_api_key'] ?? ''); ?>" placeholder="Consumer API Key">
                                </div>

                                <div class="form-group">
                                    <label for="sa_x_api_secret" class="control-label"><?php echo _l('sa_settings_app_secret'); ?> / API Secret</label>
                                    <input type="password" id="sa_x_api_secret" name="sa_x_api_secret" class="form-control" value="<?php echo html_escape($settings['sa_x_api_secret'] ?? ''); ?>" placeholder="Consumer API Secret">
                                </div>

                                <div class="form-group">
                                    <label for="sa_x_bearer_token" class="control-label"><?php echo _l('sa_settings_bearer_token'); ?></label>
                                    <input type="password" id="sa_x_bearer_token" name="sa_x_bearer_token" class="form-control" value="<?php echo html_escape($settings['sa_x_bearer_token'] ?? ''); ?>" placeholder="App-only Bearer Token">
                                </div>

                                <div class="form-group">
                                    <label for="sa_x_redirect_uri" class="control-label"><?php echo _l('sa_settings_redirect_uri'); ?></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_x_redirect_uri" name="sa_x_redirect_uri" class="form-control" readonly value="<?php echo html_escape($settings['sa_x_redirect_uri'] ?? site_url('social_analytics/oauth_callback/x')); ?>">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="navigator.clipboard.writeText($('#sa_x_redirect_uri').val()); alert_float('success', 'Copied Redirect URI to clipboard');"><i class="fa fa-copy"></i></button>
                                        </span>
                                    </div>
                                    <p class="help-block text-muted small"><?php echo _l('sa_settings_redirect_uri_help'); ?></p>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_x_api_tier" class="control-label"><?php echo _l('sa_settings_api_tier'); ?></label>
                                            <select name="sa_x_api_tier" id="sa_x_api_tier" class="selectpicker" data-width="100%">
                                                <option value="free" <?php echo (($settings['sa_x_api_tier'] ?? '') === 'free' ? 'selected' : ''); ?>>Free</option>
                                                <option value="basic" <?php echo (($settings['sa_x_api_tier'] ?? '') === 'basic' ? 'selected' : ''); ?>>Basic</option>
                                                <option value="pro" <?php echo (($settings['sa_x_api_tier'] ?? '') === 'pro' ? 'selected' : ''); ?>>Pro</option>
                                                <option value="enterprise" <?php echo (($settings['sa_x_api_tier'] ?? '') === 'enterprise' ? 'selected' : ''); ?>>Enterprise</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_x_sync_interval" class="control-label"><?php echo _l('sa_settings_sync_interval'); ?></label>
                                            <select name="sa_x_sync_interval" id="sa_x_sync_interval" class="selectpicker" data-width="100%">
                                                <option value="hourly" <?php echo (($settings['sa_x_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                                <option value="every_6h" <?php echo (($settings['sa_x_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                                <option value="daily" <?php echo (($settings['sa_x_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- ========================================== -->
                            <!-- 7. YOUTUBE API TAB                         -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'youtube' ? 'active' : ''); ?>" id="tab_youtube">
                                <h4><i class="fa fa-youtube-play text-danger mright5"></i><?php echo _l('sa_settings_youtube'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <!-- Guide Card -->
                                <div class="sa-guide-card">
                                    <div class="guide-header">
                                        <h5 class="guide-title"><i class="fa fa-book text-info mright5"></i> How to Get Google Cloud / YouTube API Credentials</h5>
                                        <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary">
                                            <i class="fa fa-external-link mright5"></i> Google Cloud Console
                                        </a>
                                    </div>
                                    <ol class="sa-guide-steps">
                                        <li>Log in to <strong>Google Cloud Console</strong> and select or create a project.</li>
                                        <li>Go to <strong>APIs & Services &rarr; Library</strong>, search for <strong>YouTube Data API v3</strong>, and click <strong>Enable</strong>.</li>
                                        <li>Go to <strong>APIs & Services &rarr; Credentials &rarr; Create Credentials</strong>:
                                            <br>&bull; Select <strong>OAuth client ID</strong>.
                                            <br>&bull; Choose <strong>Web application</strong> as Application type.
                                            <br>&bull; Under <strong>Authorized redirect URIs</strong>, paste the <strong>OAuth Redirect URI</strong> shown below.
                                        </li>
                                        <li>Copy your <strong>Client ID</strong> and <strong>Client Secret</strong> into the fields below.</li>
                                        <li>Optional: Click <strong>Create Credentials &rarr; API key</strong> to generate a public key for channel lookups without OAuth.</li>
                                    </ol>
                                </div>

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="youtube">

                                <div class="form-group">
                                    <label for="sa_youtube_client_id" class="control-label"><?php echo _l('sa_settings_app_id'); ?> / Client ID</label>
                                    <input type="text" id="sa_youtube_client_id" name="sa_youtube_client_id" class="form-control" value="<?php echo html_escape($settings['sa_youtube_client_id'] ?? ''); ?>" placeholder="Google OAuth Client ID">
                                </div>

                                <div class="form-group">
                                    <label for="sa_youtube_client_secret" class="control-label"><?php echo _l('sa_settings_app_secret'); ?> / Client Secret</label>
                                    <input type="password" id="sa_youtube_client_secret" name="sa_youtube_client_secret" class="form-control" value="<?php echo html_escape($settings['sa_youtube_client_secret'] ?? ''); ?>" placeholder="Google OAuth Client Secret">
                                </div>

                                <div class="form-group">
                                    <label for="sa_youtube_api_key" class="control-label"><?php echo _l('sa_settings_api_key'); ?></label>
                                    <input type="password" id="sa_youtube_api_key" name="sa_youtube_api_key" class="form-control" value="<?php echo html_escape($settings['sa_youtube_api_key'] ?? ''); ?>" placeholder="YouTube Data API v3 Key">
                                </div>

                                <div class="form-group">
                                    <label for="sa_youtube_redirect_uri" class="control-label"><?php echo _l('sa_settings_redirect_uri'); ?></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_youtube_redirect_uri" name="sa_youtube_redirect_uri" class="form-control" readonly value="<?php echo html_escape($settings['sa_youtube_redirect_uri'] ?? site_url('social_analytics/oauth_callback/youtube')); ?>">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="navigator.clipboard.writeText($('#sa_youtube_redirect_uri').val()); alert_float('success', 'Copied Redirect URI to clipboard');"><i class="fa fa-copy"></i></button>
                                        </span>
                                    </div>
                                    <p class="help-block text-muted small"><?php echo _l('sa_settings_redirect_uri_help'); ?></p>
                                </div>

                                <div class="form-group">
                                    <label for="sa_youtube_sync_interval" class="control-label"><?php echo _l('sa_settings_sync_interval'); ?></label>
                                    <select name="sa_youtube_sync_interval" id="sa_youtube_sync_interval" class="selectpicker" data-width="100%">
                                        <option value="hourly" <?php echo (($settings['sa_youtube_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                        <option value="every_6h" <?php echo (($settings['sa_youtube_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                        <option value="daily" <?php echo (($settings['sa_youtube_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                    </select>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- ========================================== -->
                            <!-- 8. LINKEDIN API TAB                        -->
                            <!-- ========================================== -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'linkedin' ? 'active' : ''); ?>" id="tab_linkedin">
                                <h4><i class="fa fa-linkedin-square text-primary mright5"></i><?php echo _l('sa_settings_linkedin'); ?></h4>
                                <hr class="hr-panel-heading" />

                                <!-- Guide Card -->
                                <div class="sa-guide-card">
                                    <div class="guide-header">
                                        <h5 class="guide-title"><i class="fa fa-book text-info mright5"></i> How to Get LinkedIn Developer Credentials</h5>
                                        <a href="https://www.linkedin.com/developers/apps" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary">
                                            <i class="fa fa-external-link mright5"></i> LinkedIn Developer Portal
                                        </a>
                                    </div>
                                    <ol class="sa-guide-steps">
                                        <li>Sign in to the <strong>LinkedIn Developer Portal</strong> and click <strong>Create App</strong>.</li>
                                        <li>Provide your App name, link your <strong>LinkedIn Company Page</strong>, and upload an app logo.</li>
                                        <li><strong>For Business / Company Pages (Recommended):</strong> LinkedIn requires <strong>Community Management API</strong> to be the <em>only</em> product on its own dedicated LinkedIn App (LinkedIn grays it out if OpenID or Share on LinkedIn is already added on the same app). Create a separate LinkedIn Developer App, request <strong>Community Management API</strong> as its sole product, copy its Client ID &amp; Secret below, and choose <strong>Company / Business Pages (Dedicated Community Management App)</strong>.</li>
                                        <li><strong>For Personal Profile Only:</strong> Keep <strong>Share on LinkedIn</strong> + <strong>Sign In with LinkedIn using OpenID Connect</strong> on your existing app, and choose <strong>Personal Profile Only</strong> below.</li>
                                        <li>Go to the <strong>Auth</strong> tab, and under <strong>Authorized redirect URLs for your app</strong>, add the <strong>OAuth Redirect URI</strong> shown below.</li>
                                        <li>Under <strong>Application credentials</strong>, copy your <strong>Client ID</strong> and <strong>Primary Client Secret</strong> into the fields below.</li>
                                    </ol>
                                </div>

                                <?php echo form_open(admin_url('social_analytics/settings')); ?>
                                <input type="hidden" name="platform_tab" value="linkedin">

                                <div class="form-group">
                                    <label for="sa_linkedin_account_mode" class="control-label">Connection Mode (Business Page vs Personal Profile)</label>
                                    <select name="sa_linkedin_account_mode" id="sa_linkedin_account_mode" class="selectpicker" data-width="100%">
                                        <option value="organization_only" <?php echo (($settings['sa_linkedin_account_mode'] ?? 'organization_only') === 'organization_only' || ($settings['sa_linkedin_account_mode'] ?? '') === 'organization_auto' ? 'selected' : ''); ?>>Company / Business Pages (Dedicated Community Management API App — Recommended)</option>
                                        <option value="personal_only" <?php echo (($settings['sa_linkedin_account_mode'] ?? '') === 'personal_only' ? 'selected' : ''); ?>>Personal Profile Only (OpenID + Share on LinkedIn App)</option>
                                    </select>
                                    <p class="help-block small text-muted">Important: A Community Management API app must NOT request OpenID/Member scopes; selecting the first option requests strictly Company Page scopes (<code>rw_organization_admin w_organization_social r_organization_social</code>).</p>
                                </div>

                                <div class="form-group">
                                    <label for="sa_linkedin_client_id" class="control-label"><?php echo _l('sa_settings_app_id'); ?> / Client ID</label>
                                    <input type="text" id="sa_linkedin_client_id" name="sa_linkedin_client_id" class="form-control" value="<?php echo html_escape($settings['sa_linkedin_client_id'] ?? ''); ?>" placeholder="LinkedIn Client ID">
                                </div>

                                <div class="form-group">
                                    <label for="sa_linkedin_client_secret" class="control-label"><?php echo _l('sa_settings_app_secret'); ?> / Client Secret</label>
                                    <input type="password" id="sa_linkedin_client_secret" name="sa_linkedin_client_secret" class="form-control" value="<?php echo html_escape($settings['sa_linkedin_client_secret'] ?? ''); ?>" placeholder="LinkedIn Primary Client Secret">
                                </div>

                                <div class="form-group">
                                    <label for="sa_linkedin_custom_scopes" class="control-label">Custom OAuth Scopes Override <small class="text-muted">(Optional — leave blank for default)</small></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_linkedin_custom_scopes" name="sa_linkedin_custom_scopes" class="form-control" value="<?php echo html_escape($settings['sa_linkedin_custom_scopes'] ?? ''); ?>" placeholder="Leave blank for default: rw_organization_admin w_organization_social r_organization_social">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="$('#sa_linkedin_custom_scopes').val(''); alert_float('info', 'Cleared override. Click Save below to use the 3 core Company Page scopes.');" title="Clear override (Recommended)">Clear (Default)</button>
                                            <button class="btn btn-default" type="button" onclick="$('#sa_linkedin_custom_scopes').val('rw_organization_admin r_organization_social w_organization_social');" title="Fill strictly 3 core Company Page scopes">3 Core Org Scopes</button>
                                        </span>
                                    </div>
                                    <p class="help-block small text-danger"><strong>Important:</strong> Leave this blank (recommended) or use ONLY Company Page scopes (<code>rw_organization_admin w_organization_social r_organization_social</code>). Do <strong>NOT</strong> paste all 12 member/basicprofile scopes (like <code>r_basicprofile</code>, <code>r_member_postAnalytics</code>, or <code>w_member_social</code>) — mixing member scopes can trigger <code>unauthorized_scope_error</code> (&ldquo;Bummer, something went wrong&rdquo;).</p>
                                </div>

                                <div class="form-group">
                                    <label for="sa_linkedin_redirect_uri" class="control-label"><?php echo _l('sa_settings_redirect_uri'); ?></label>
                                    <div class="input-group">
                                        <input type="text" id="sa_linkedin_redirect_uri" name="sa_linkedin_redirect_uri" class="form-control" readonly value="<?php echo html_escape($settings['sa_linkedin_redirect_uri'] ?? site_url('social_analytics/oauth_callback/linkedin')); ?>">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" onclick="navigator.clipboard.writeText($('#sa_linkedin_redirect_uri').val()); alert_float('success', 'Copied Redirect URI to clipboard');"><i class="fa fa-copy"></i></button>
                                        </span>
                                    </div>
                                    <p class="help-block text-muted small"><?php echo _l('sa_settings_redirect_uri_help'); ?></p>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_linkedin_api_tier" class="control-label"><?php echo _l('sa_settings_api_tier'); ?></label>
                                            <input type="text" id="sa_linkedin_api_tier" name="sa_linkedin_api_tier" class="form-control" value="<?php echo html_escape($settings['sa_linkedin_api_tier'] ?? 'v2'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sa_linkedin_sync_interval" class="control-label"><?php echo _l('sa_settings_sync_interval'); ?></label>
                                            <select name="sa_linkedin_sync_interval" id="sa_linkedin_sync_interval" class="selectpicker" data-width="100%">
                                                <option value="hourly" <?php echo (($settings['sa_linkedin_sync_interval'] ?? '') === 'hourly' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_hourly'); ?></option>
                                                <option value="every_6h" <?php echo (($settings['sa_linkedin_sync_interval'] ?? '') === 'every_6h' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_every_6h'); ?></option>
                                                <option value="daily" <?php echo (($settings['sa_linkedin_sync_interval'] ?? '') === 'daily' ? 'selected' : ''); ?>><?php echo _l('sa_settings_sync_daily'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-info"><?php echo _l('save'); ?></button>
                                <?php echo form_close(); ?>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>

<script>
$(function() {
    // Robust Tab Switching & URL Persistence
    $('.sa-tab-nav-btn').on('click', function(e) {
        e.preventDefault();
        var $this = $(this);
        var targetPane = $this.attr('href');
        var tabName = $this.attr('data-tab-name');

        // Toggle nav tabs
        $('#sa-settings-tabs li').removeClass('active');
        $this.closest('li').addClass('active');

        // Toggle panes
        $('.tab-content .tab-pane').removeClass('active');
        $(targetPane).addClass('active');

        // Update URL state without page reload
        if (window.history && window.history.replaceState) {
            var url = new URL(window.location.href);
            url.searchParams.set('tab', tabName);
            window.history.replaceState(null, '', url.toString());
        }
    });

    // Auto-select tab if specified in URL query
    var urlParams = new URLSearchParams(window.location.search);
    var requestedTab = urlParams.get('tab');
    if (requestedTab) {
        var $targetBtn = $('.sa-tab-nav-btn[data-tab-name="' + requestedTab + '"]');
        if ($targetBtn.length) {
            $targetBtn.trigger('click');
        }
    }
});
</script>
