<?php defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

// 1. sa_workspaces Table
if (!$CI->db->table_exists(db_prefix() . 'sa_workspaces')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_workspaces` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(191) NOT NULL,
        `client_id` INT(11) NOT NULL DEFAULT 0,
        `description` TEXT NULL,
        `reporting_params` LONGTEXT NULL,
        `staff_members` LONGTEXT NULL,
        `status` VARCHAR(50) NOT NULL DEFAULT "active",
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_client_id` (`client_id`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

// 2. sa_accounts Table
if (!$CI->db->table_exists(db_prefix() . 'sa_accounts')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_accounts` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `workspace_id` INT(11) NOT NULL,
        `platform` VARCHAR(50) NOT NULL,
        `account_name` VARCHAR(191) NOT NULL,
        `account_external_id` VARCHAR(191) NOT NULL,
        `access_token` TEXT NULL,
        `refresh_token` TEXT NULL,
        `token_expires_at` DATETIME NULL,
        `posting_schedule` LONGTEXT NULL,
        `sync_status` VARCHAR(50) NOT NULL DEFAULT "idle",
        `last_sync_at` DATETIME NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_workspace_id` (`workspace_id`),
        KEY `idx_platform` (`platform`),
        KEY `idx_account_external_id` (`account_external_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
} else {
    // Ensure platform column supports all platforms including linkedin & threads
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'sa_accounts` MODIFY COLUMN `platform` VARCHAR(50) NOT NULL;');
}

// 3. sa_daily_metrics Table
if (!$CI->db->table_exists(db_prefix() . 'sa_daily_metrics')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_daily_metrics` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `account_id` INT(11) NOT NULL,
        `workspace_id` INT(11) NOT NULL,
        `platform` VARCHAR(50) NOT NULL,
        `metric_date` DATE NOT NULL,
        `followers_total` BIGINT(20) NOT NULL DEFAULT 0,
        `followers_gained` INT(11) NOT NULL DEFAULT 0,
        `followers_lost` INT(11) NOT NULL DEFAULT 0,
        `following_total` BIGINT(20) NOT NULL DEFAULT 0,
        `impressions` BIGINT(20) NOT NULL DEFAULT 0,
        `views` BIGINT(20) NOT NULL DEFAULT 0,
        `watch_time_minutes` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `engagements_total` BIGINT(20) NOT NULL DEFAULT 0,
        `reactions_likes` BIGINT(20) NOT NULL DEFAULT 0,
        `dislikes` BIGINT(20) NOT NULL DEFAULT 0,
        `comments` BIGINT(20) NOT NULL DEFAULT 0,
        `shares_retweets` BIGINT(20) NOT NULL DEFAULT 0,
        `clicks` BIGINT(20) NOT NULL DEFAULT 0,
        `profile_actions` BIGINT(20) NOT NULL DEFAULT 0,
        `messages_count` BIGINT(20) NOT NULL DEFAULT 0,
        `mentions_count` BIGINT(20) NOT NULL DEFAULT 0,
        `posts_published` INT(11) NOT NULL DEFAULT 0,
        `platform_extra_metrics` LONGTEXT NULL,
        `source` ENUM("api","import","manual") NOT NULL DEFAULT "api",
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_account_date` (`account_id`, `metric_date`),
        KEY `idx_workspace_date` (`workspace_id`, `metric_date`),
        KEY `idx_platform_date` (`platform`, `metric_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

// 4. sa_posts Table
if (!$CI->db->table_exists(db_prefix() . 'sa_posts')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_posts` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `account_id` INT(11) NOT NULL,
        `workspace_id` INT(11) NOT NULL,
        `platform` VARCHAR(50) NOT NULL,
        `external_post_id` VARCHAR(191) NOT NULL,
        `post_type` VARCHAR(50) NOT NULL DEFAULT "post",
        `caption` LONGTEXT NULL,
        `published_at` DATETIME NULL,
        `impressions` BIGINT(20) NOT NULL DEFAULT 0,
        `views` BIGINT(20) NOT NULL DEFAULT 0,
        `likes` BIGINT(20) NOT NULL DEFAULT 0,
        `dislikes` BIGINT(20) NOT NULL DEFAULT 0,
        `comments` BIGINT(20) NOT NULL DEFAULT 0,
        `shares` BIGINT(20) NOT NULL DEFAULT 0,
        `clicks` BIGINT(20) NOT NULL DEFAULT 0,
        `engagement_rate` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
        `sentiment` ENUM("positive","neutral","negative") NOT NULL DEFAULT "neutral",
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_account_id` (`account_id`),
        KEY `idx_workspace_id` (`workspace_id`),
        KEY `idx_external_post_id` (`external_post_id`),
        KEY `idx_published_at` (`published_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

// 5. sa_demographics Table
if (!$CI->db->table_exists(db_prefix() . 'sa_demographics')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_demographics` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `account_id` INT(11) NOT NULL,
        `workspace_id` INT(11) NOT NULL,
        `platform` VARCHAR(50) NOT NULL,
        `recorded_date` DATE NOT NULL,
        `dimension_type` ENUM("age","gender","country","language","device") NOT NULL,
        `dimension_key` VARCHAR(100) NOT NULL,
        `metric_value` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `audience_type` ENUM("follower","viewer") NOT NULL DEFAULT "follower",
        PRIMARY KEY (`id`),
        KEY `idx_account_dim` (`account_id`, `dimension_type`, `recorded_date`),
        KEY `idx_workspace_dim` (`workspace_id`, `dimension_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

// 6. sa_settings Table
if (!$CI->db->table_exists(db_prefix() . 'sa_settings')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_settings` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `setting_key` VARCHAR(191) NOT NULL,
        `setting_value` LONGTEXT NULL,
        `platform` VARCHAR(50) NOT NULL DEFAULT "general",
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_setting_key` (`setting_key`),
        KEY `idx_platform` (`platform`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

// 7. sa_scheduled_reports Table
if (!$CI->db->table_exists(db_prefix() . 'sa_scheduled_reports')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_scheduled_reports` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `workspace_id` INT(11) NOT NULL,
        `name` VARCHAR(191) NOT NULL,
        `frequency` ENUM("weekly","monthly") NOT NULL DEFAULT "weekly",
        `format` ENUM("html","pdf") NOT NULL DEFAULT "html",
        `recipients` LONGTEXT NOT NULL,
        `include_platforms` LONGTEXT NOT NULL,
        `status` ENUM("active","inactive") NOT NULL DEFAULT "active",
        `last_sent_at` DATETIME NULL,
        `next_run_at` DATETIME NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_workspace_id` (`workspace_id`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

// 8. sa_sync_logs Table
if (!$CI->db->table_exists(db_prefix() . 'sa_sync_logs')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sa_sync_logs` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `account_id` INT(11) NOT NULL,
        `workspace_id` INT(11) NOT NULL,
        `platform` VARCHAR(50) NOT NULL,
        `sync_type` ENUM("cron","manual","import") NOT NULL DEFAULT "cron",
        `status` ENUM("success","warning","error") NOT NULL DEFAULT "success",
        `records_processed` INT(11) NOT NULL DEFAULT 0,
        `message` TEXT NULL,
        `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_account_id` (`account_id`),
        KEY `idx_workspace_id` (`workspace_id`),
        KEY `idx_platform` (`platform`),
        KEY `idx_status` (`status`),
        KEY `idx_executed_at` (`executed_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

// Default Seed Settings for Platforms and General Sync
$default_settings = [
    // General
    ['setting_key' => 'sa_cron_sync_interval', 'setting_value' => 'hourly', 'platform' => 'general'],
    ['setting_key' => 'sa_aggregator_api_key', 'setting_value' => '', 'platform' => 'general'],
    ['setting_key' => 'sa_default_date_range', 'setting_value' => 'last_30_days', 'platform' => 'general'],

    // Facebook
    ['setting_key' => 'sa_facebook_app_id', 'setting_value' => '', 'platform' => 'facebook'],
    ['setting_key' => 'sa_facebook_app_secret', 'setting_value' => '', 'platform' => 'facebook'],
    ['setting_key' => 'sa_facebook_redirect_uri', 'setting_value' => site_url('social_analytics/oauth_callback/facebook'), 'platform' => 'facebook'],
    ['setting_key' => 'sa_facebook_api_tier', 'setting_value' => 'graph_v21', 'platform' => 'facebook'],
    ['setting_key' => 'sa_facebook_sync_interval', 'setting_value' => 'every_6h', 'platform' => 'facebook'],

    // Instagram
    ['setting_key' => 'sa_instagram_app_id', 'setting_value' => '', 'platform' => 'instagram'],
    ['setting_key' => 'sa_instagram_app_secret', 'setting_value' => '', 'platform' => 'instagram'],
    ['setting_key' => 'sa_instagram_redirect_uri', 'setting_value' => site_url('social_analytics/oauth_callback/instagram'), 'platform' => 'instagram'],
    ['setting_key' => 'sa_instagram_api_tier', 'setting_value' => 'graph_v21', 'platform' => 'instagram'],
    ['setting_key' => 'sa_instagram_sync_interval', 'setting_value' => 'every_6h', 'platform' => 'instagram'],

    // TikTok
    ['setting_key' => 'sa_tiktok_app_id', 'setting_value' => '', 'platform' => 'tiktok'],
    ['setting_key' => 'sa_tiktok_app_secret', 'setting_value' => '', 'platform' => 'tiktok'],
    ['setting_key' => 'sa_tiktok_redirect_uri', 'setting_value' => site_url('social_analytics/oauth_callback/tiktok'), 'platform' => 'tiktok'],
    ['setting_key' => 'sa_tiktok_api_tier', 'setting_value' => 'display_api', 'platform' => 'tiktok'],
    ['setting_key' => 'sa_tiktok_sync_interval', 'setting_value' => 'every_6h', 'platform' => 'tiktok'],

    // X (Twitter)
    ['setting_key' => 'sa_x_api_key', 'setting_value' => '', 'platform' => 'x'],
    ['setting_key' => 'sa_x_api_secret', 'setting_value' => '', 'platform' => 'x'],
    ['setting_key' => 'sa_x_bearer_token', 'setting_value' => '', 'platform' => 'x'],
    ['setting_key' => 'sa_x_redirect_uri', 'setting_value' => site_url('social_analytics/oauth_callback/x'), 'platform' => 'x'],
    ['setting_key' => 'sa_x_api_tier', 'setting_value' => 'basic', 'platform' => 'x'],
    ['setting_key' => 'sa_x_sync_interval', 'setting_value' => 'every_6h', 'platform' => 'x'],

    // YouTube
    ['setting_key' => 'sa_youtube_client_id', 'setting_value' => '', 'platform' => 'youtube'],
    ['setting_key' => 'sa_youtube_client_secret', 'setting_value' => '', 'platform' => 'youtube'],
    ['setting_key' => 'sa_youtube_api_key', 'setting_value' => '', 'platform' => 'youtube'],
    ['setting_key' => 'sa_youtube_redirect_uri', 'setting_value' => site_url('social_analytics/oauth_callback/youtube'), 'platform' => 'youtube'],
    ['setting_key' => 'sa_youtube_sync_interval', 'setting_value' => 'every_6h', 'platform' => 'youtube'],

    // LinkedIn
    ['setting_key' => 'sa_linkedin_client_id', 'setting_value' => '', 'platform' => 'linkedin'],
    ['setting_key' => 'sa_linkedin_client_secret', 'setting_value' => '', 'platform' => 'linkedin'],
    ['setting_key' => 'sa_linkedin_redirect_uri', 'setting_value' => site_url('social_analytics/oauth_callback/linkedin'), 'platform' => 'linkedin'],
    ['setting_key' => 'sa_linkedin_api_tier', 'setting_value' => 'v2', 'platform' => 'linkedin'],
    ['setting_key' => 'sa_linkedin_sync_interval', 'setting_value' => 'every_6h', 'platform' => 'linkedin'],

    // Threads
    ['setting_key' => 'sa_threads_app_id', 'setting_value' => '', 'platform' => 'threads'],
    ['setting_key' => 'sa_threads_app_secret', 'setting_value' => '', 'platform' => 'threads'],
    ['setting_key' => 'sa_threads_redirect_uri', 'setting_value' => site_url('social_analytics/oauth_callback/threads'), 'platform' => 'threads'],
    ['setting_key' => 'sa_threads_api_tier', 'setting_value' => 'graph_v1', 'platform' => 'threads'],
    ['setting_key' => 'sa_threads_sync_interval', 'setting_value' => 'every_6h', 'platform' => 'threads'],
];

foreach ($default_settings as $setting) {
    $exists = $CI->db->where('setting_key', $setting['setting_key'])
                     ->count_all_results(db_prefix() . 'sa_settings') > 0;
    if (!$exists) {
        $CI->db->insert(db_prefix() . 'sa_settings', $setting);
    }
}

