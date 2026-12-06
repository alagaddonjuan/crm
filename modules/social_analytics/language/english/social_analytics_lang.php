<?php defined('BASEPATH') or exit('No direct script access allowed');

// Module & General Navigation
$lang['social_analytics']                   = 'Social Media Analytics';
$lang['sa_menu_title']                      = 'Social Analytics';
$lang['sa_menu_overview']                   = 'Overview Analytics';
$lang['sa_menu_facebook']                   = 'Facebook Analytics';
$lang['sa_menu_instagram']                  = 'Instagram Analytics';
$lang['sa_menu_tiktok']                     = 'TikTok Analytics';
$lang['sa_menu_x']                          = 'X Analytics';
$lang['sa_menu_youtube']                    = 'YouTube Analytics';
$lang['sa_menu_linkedin']                   = 'LinkedIn Analytics';
$lang['sa_menu_threads']                    = 'Threads Analytics';
$lang['sa_menu_workspaces']                 = 'Workspaces Management';
$lang['sa_menu_accounts']                   = 'Social Accounts';
$lang['sa_menu_raw_data']                   = 'Raw Data Management';
$lang['sa_menu_settings']                   = 'Settings';
$lang['sa_client_portal_title']             = 'Social Media Analytics';

// Permissions
$lang['sa_permission_import']              = 'Import Data';
$lang['sa_permission_sync']                = 'Trigger Sync';

// Workspaces
$lang['sa_workspaces']                      = 'Workspaces';
$lang['sa_workspace']                       = 'Workspace';
$lang['sa_new_workspace']                   = 'New Workspace';
$lang['sa_edit_workspace']                  = 'Edit Workspace';
$lang['sa_workspace_name']                  = 'Workspace Name';
$lang['sa_workspace_client']                = 'Assigned Client';
$lang['sa_workspace_staff']                 = 'Assigned Staff Members';
$lang['sa_workspace_description']           = 'Description / Notes';
$lang['sa_workspace_status']                = 'Status';
$lang['sa_workspace_status_active']         = 'Active';
$lang['sa_workspace_status_inactive']       = 'Inactive';
$lang['sa_workspace_connected_accounts']   = 'Connected Accounts';
$lang['sa_workspace_created_at']           = 'Created At';
$lang['sa_workspace_actions']              = 'Actions';
$lang['sa_workspace_reporting_params']     = 'Reporting Parameters';
$lang['sa_workspace_timezone']             = 'Reporting Timezone';
$lang['sa_workspace_currency']             = 'Currency Symbol / Code';
$lang['sa_workspace_default_range']        = 'Default Date Range';
$lang['sa_workspace_target_engagement']    = 'Target Engagement Rate (%)';
$lang['sa_workspace_created_success']      = 'Workspace created successfully.';
$lang['sa_workspace_updated_success']      = 'Workspace updated successfully.';
$lang['sa_workspace_deleted_success']      = 'Workspace and associated assets deleted successfully.';
$lang['sa_workspace_delete_confirm']      = 'Are you sure you want to delete this workspace? All connected accounts, metrics, posts, and demographics will be removed permanently.';
$lang['sa_workspace_select_client']        = 'Select Client (Leave blank for internal workspace)';
$lang['sa_workspace_not_found']            = 'Workspace not found.';
$lang['sa_workspace_status_changed']       = 'Workspace status updated successfully.';

// Settings & Platforms
$lang['sa_settings_title']                 = 'Social Media Analytics Settings';
$lang['sa_settings_general']               = 'General & Sync';
$lang['sa_settings_facebook']              = 'Facebook API';
$lang['sa_settings_instagram']             = 'Instagram API';
$lang['sa_settings_tiktok']                = 'TikTok API';
$lang['sa_settings_x']                     = 'X (Twitter) API';
$lang['sa_settings_youtube']               = 'YouTube API';
$lang['sa_settings_linkedin']              = 'LinkedIn API';
$lang['sa_settings_threads']               = 'Threads API';

// API Setup Guides
$lang['sa_guide_title']                     = 'How to Obtain API Credentials';
$lang['sa_guide_portal_btn']                = 'Open Developer Portal';
$lang['sa_guide_quick_steps']               = 'Setup Instructions';

// Settings Form Fields
$lang['sa_settings_app_id']                = 'App ID / Client Key';
$lang['sa_settings_app_secret']            = 'App Secret / Client Secret';
$lang['sa_settings_redirect_uri']          = 'OAuth Redirect URI';
$lang['sa_settings_redirect_uri_help']     = 'Copy this URI and add it to your app configuration in the developer portal.';
$lang['sa_settings_api_tier']              = 'API Access Tier / Environment';
$lang['sa_settings_api_key']               = 'Public API Key';
$lang['sa_settings_bearer_token']          = 'Bearer Token';
$lang['sa_settings_sync_interval']         = 'Auto-Sync Frequency';
$lang['sa_settings_sync_hourly']           = 'Every Hour';
$lang['sa_settings_sync_every_6h']         = 'Every 6 Hours';
$lang['sa_settings_sync_every_12h']        = 'Every 12 Hours';
$lang['sa_settings_sync_daily']            = 'Once Daily';
$lang['sa_settings_cron_interval']         = 'Cron Execution Frequency';
$lang['sa_settings_aggregator_key']        = 'Aggregator / External API Key (Optional)';
$lang['sa_settings_default_range']         = 'Global Default Date Range';
$lang['sa_settings_updated']               = 'Platform settings saved successfully.';

// Date Range Helpers
$lang['sa_range_last_7_days']              = 'Last 7 Days';
$lang['sa_range_last_30_days']             = 'Last 30 Days';
$lang['sa_range_last_90_days']             = 'Last 90 Days';
$lang['sa_range_this_month']               = 'This Month';
$lang['sa_range_last_month']               = 'Last Month';
$lang['sa_range_this_year']                = 'This Year';

// Accounts & Raw Data & Overview Stubs
$lang['sa_accounts_title']                 = 'Connected Social Accounts';
$lang['sa_accounts_subtitle']              = 'Manage OAuth credentials, accounts connection status, and automated sync.';
$lang['sa_raw_data_title']                 = 'Raw Data Management';
$lang['sa_raw_data_subtitle']              = 'Inspect normalized records, verify ingested metrics, or trigger ad-hoc imports.';
$lang['sa_overview_title']                 = 'Cross-Channel Analytics Overview';
$lang['sa_overview_subtitle']              = 'Aggregated performance metrics across all connected social channels.';
$lang['sa_overview_total_followers']       = 'Total Audience';
$lang['sa_overview_total_impressions']     = 'Total Impressions';
$lang['sa_overview_total_engagements']     = 'Total Engagements';
$lang['sa_overview_avg_engagement_rate']   = 'Avg Engagement Rate';
$lang['sa_platform_overview']              = 'Platform Performance Breakdown';
$lang['sa_recent_workspaces']              = 'Active Workspaces';


// Social Accounts Management (Feature 8)
$lang['sa_account']                        = 'Social Account';
$lang['sa_new_account']                    = 'Connect Social Account';
$lang['sa_edit_account']                   = 'Edit Social Account';
$lang['sa_account_name']                   = 'Account Name / Handle';
$lang['sa_account_platform']               = 'Platform';
$lang['sa_account_external_id']            = 'External Account ID / Handle';
$lang['sa_account_access_token']           = 'Access Token (Optional / Manual)';
$lang['sa_account_refresh_token']          = 'Refresh Token';
$lang['sa_account_token_expiry']           = 'Token Expiry Date';
$lang['sa_account_sync_status']            = 'Sync Status';
$lang['sa_account_last_sync']              = 'Last Synchronized';
$lang['sa_account_created_success']        = 'Social account connected successfully.';
$lang['sa_account_updated_success']        = 'Social account updated successfully.';
$lang['sa_account_deleted_success']        = 'Social account disconnected and deleted.';
$lang['sa_account_delete_confirm']         = 'Are you sure you want to disconnect this account? All associated metrics and posts will be deleted.';
$lang['sa_account_test_connection']        = 'Test Connection';
$lang['sa_account_sync_now']               = 'Sync Now';
$lang['sa_account_syncing']                = 'Syncing...';
$lang['sa_sync_completed_success']         = 'Account synchronized successfully.';
$lang['sa_all_platforms']                  = 'All Platforms';
$lang['sa_filter_by_workspace']            = 'Filter by Workspace';
$lang['sa_oauth_connect_help']             = 'Or authorize directly via platform OAuth:';
$lang['sa_oauth_authorize_button']         = 'Authorize via OAuth';
$lang['sa_posting_frequency']              = 'Expected Posting Frequency';
$lang['sa_preferred_hours']                = 'Preferred Posting Hours';
$lang['sa_auto_sync']                      = 'Enable Automated Background Sync';
$lang['sa_account_not_found']              = 'Social account not found.';

// Raw Data Management (Feature 9)
$lang['sa_raw_data_metrics_tab']           = 'Daily Metrics';
$lang['sa_raw_data_posts_tab']             = 'Posts & Content';
$lang['sa_raw_data_demographics_tab']      = 'Demographics';
$lang['sa_metric_date']                    = 'Metric Date';
$lang['sa_source']                         = 'Source';
$lang['sa_source_api']                     = 'API Sync';
$lang['sa_source_import']                  = 'CSV Import';
$lang['sa_source_manual']                  = 'Manual';
$lang['sa_followers_net']                  = 'Net Followers';
$lang['sa_impressions']                    = 'Impressions';
$lang['sa_views']                          = 'Views';
$lang['sa_engagements']                    = 'Engagements';
$lang['sa_engagement_rate']                = 'Engagement Rate';
$lang['sa_likes']                          = 'Likes / Reactions';
$lang['sa_comments']                       = 'Comments';
$lang['sa_shares']                         = 'Shares / Retweets';
$lang['sa_clicks']                         = 'Clicks';
$lang['sa_profile_actions']                = 'Profile Actions';
$lang['sa_messages']                       = 'Messages';
$lang['sa_mentions']                       = 'Mentions';
$lang['sa_posts_published']                = 'Posts Published';
$lang['sa_watch_time']                     = 'Watch Time (Min)';
$lang['sa_caption']                        = 'Caption';
$lang['sa_post_type']                      = 'Post Type';
$lang['sa_published_at']                   = 'Published At';
$lang['sa_sentiment']                      = 'Sentiment';
$lang['sa_add_manual_entry']               = 'Add Manual Entry';
$lang['sa_import_csv']                     = 'Import Raw Data (CSV)';
$lang['sa_download_template']              = 'Download Sample CSV';
$lang['sa_seed_demo_data']                 = 'Seed Demo Data';
$lang['sa_seed_demo_data_confirm']         = 'This will generate 30 days of realistic multi-platform metrics, posts, and demographics for testing. Continue?';
$lang['sa_entry_created_success']          = 'Manual entry recorded successfully.';
$lang['sa_import_completed_success']       = 'CSV import completed: %s records inserted, %s updated.';
$lang['sa_csv_file']                       = 'Select CSV File';
$lang['sa_select_account']                 = 'Select Social Account';
$lang['sa_data_type']                      = 'Data Type to Import';
$lang['sa_data_type_metrics']              = 'Daily Performance Metrics';
$lang['sa_data_type_posts']                = 'Post-Level Content & Metrics';
$lang['sa_data_type_demographics']         = 'Audience Demographics';
$lang['sa_raw_metric_deleted']             = 'Metric record deleted successfully.';
$lang['sa_raw_post_deleted']               = 'Post record deleted successfully.';
$lang['sa_raw_demo_deleted']               = 'Demographic record deleted successfully.';
$lang['sa_workspace_internal']            = 'Internal';
$lang['sa_oauth_authorize_button']        = 'Authorize via OAuth';
$lang['sa_oauth_connect_help']            = 'Click to redirect to platform login and securely authorize API access without manual tokens.';

