<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_CREATOR_DB_VERSION', '1.0.0');

/**
 * 3-Mode Content Creator, Podcast Studio & Talent Agency Presets.
 *
 * @return array
 */
function q4i_creator_presets()
{
    return [
        'solo_influencer' => [
            'key'         => 'solo_influencer',
            'title'       => _l('q4i_crt_preset_solo_title'),
            'description' => _l('q4i_crt_preset_solo_desc'),
            'badge'       => 'Solo Creator / Influencer / UGC',
            'color'       => '#F59E0B',
            'settings'    => [
                'q4i_crt_active_preset'       => 'solo_influencer',
                'q4i_crt_practice_mode'       => 'solo',
                'q4i_crt_enable_gear_booking' => '0',
                'q4i_crt_enable_cut_review'   => '1',
                'q4i_crt_enable_talent_split' => '0',
                'q4i_crt_enable_mediakit'     => '1',
            ],
        ],
        'production_studio' => [
            'key'         => 'production_studio',
            'title'       => _l('q4i_crt_preset_studio_title'),
            'description' => _l('q4i_crt_preset_studio_desc'),
            'badge'       => 'Most Popular — Studio Gear + Client Review',
            'color'       => '#EF4444',
            'settings'    => [
                'q4i_crt_active_preset'       => 'production_studio',
                'q4i_crt_practice_mode'       => 'studio',
                'q4i_crt_enable_gear_booking' => '1',
                'q4i_crt_enable_cut_review'   => '1',
                'q4i_crt_enable_talent_split' => '0',
                'q4i_crt_enable_mediakit'     => '1',
            ],
        ],
        'talent_mgmt_agency' => [
            'key'         => 'talent_mgmt_agency',
            'title'       => _l('q4i_crt_preset_mcn_title'),
            'description' => _l('q4i_crt_preset_mcn_desc'),
            'badge'       => 'Full Talent Agency + Splits + Studio',
            'color'       => '#8B5CF6',
            'settings'    => [
                'q4i_crt_active_preset'       => 'talent_mgmt_agency',
                'q4i_crt_practice_mode'       => 'agency',
                'q4i_crt_enable_gear_booking' => '1',
                'q4i_crt_enable_cut_review'   => '1',
                'q4i_crt_enable_talent_split' => '1',
                'q4i_crt_enable_mediakit'     => '1',
            ],
        ],
    ];
}

function q4i_creator_get_settings()
{
    return [
        'active_preset'       => get_option('q4i_crt_active_preset') ?: 'production_studio',
        'practice_mode'       => get_option('q4i_crt_practice_mode') ?: 'studio',
        'enable_gear_booking' => get_option('q4i_crt_enable_gear_booking') !== '0',
        'enable_cut_review'   => get_option('q4i_crt_enable_cut_review') !== '0',
        'enable_talent_split' => get_option('q4i_crt_enable_talent_split') === '1',
        'enable_mediakit'     => get_option('q4i_crt_enable_mediakit') !== '0',
        'onboarding_done'     => get_option('q4i_crt_onboarding_done') == '1',
    ];
}

function q4i_creator_apply_preset($presetKey)
{
    $presets = q4i_creator_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_crt_onboarding_done', '1');
    hooks()->do_action('q4i_creator_preset_applied', $presetKey);
    return true;
}

/**
 * Pure Sponsorship Deal deposit/balance & Talent Agency management split calculation.
 *
 * @param float $dealTotal
 * @param float $depositPct
 * @param float $agencyPct
 * @return array
 */
function q4i_creator_compute_deal_split($dealTotal, $depositPct = 50.0, $agencyPct = 20.0)
{
    $gross      = max(0.0, round((float) $dealTotal, 2));
    $depPct     = min(100.0, max(0.0, (float) $depositPct));
    $mgtPct     = min(100.0, max(0.0, (float) $agencyPct));

    $deposit    = round($gross * ($depPct / 100), 2);
    $balance    = max(0.0, round($gross - $deposit, 2));
    $agencyFee  = round($gross * ($mgtPct / 100), 2);
    $creatorNet = max(0.0, round($gross - $agencyFee, 2));

    return [
        'deal_total'         => $gross,
        'deposit_pct'        => $depPct,
        'deposit_amount'     => $deposit,
        'balance_amount'     => $balance,
        'agency_pct'         => $mgtPct,
        'agency_fee_amount'  => $agencyFee,
        'creator_net_amount' => $creatorNet,
    ];
}

/**
 * Pure interval overlap helper for Studio Rooms & Camera Kits (HH:MM).
 *
 * @param string $startA
 * @param string $endA
 * @param string $startB
 * @param string $endB
 * @return bool
 */
function q4i_creator_intervals_overlap($startA, $endA, $startB, $endB)
{
    return ($startA < $endB) && ($endA > $startB);
}

/**
 * Idempotently create all Q4I Content Creator & Media Studio tables using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_creator_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_crt_creators' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_crt_creators` (
            `id` int NOT NULL AUTO_INCREMENT,
            `creator_code` varchar(40) NOT NULL,
            `kit_slug` varchar(100) NOT NULL,
            `display_name` varchar(160) NOT NULL,
            `handle` varchar(120) NOT NULL,
            `niche` varchar(120) NOT NULL DEFAULT 'Tech, Lifestyle & Video',
            `bio` text,
            `youtube_subs` int NOT NULL DEFAULT '0',
            `instagram_followers` int NOT NULL DEFAULT '0',
            `tiktok_followers` int NOT NULL DEFAULT '0',
            `avg_engagement_pct` decimal(5,2) NOT NULL DEFAULT '4.50',
            `agency_split_pct` decimal(6,2) NOT NULL DEFAULT '20.00',
            `email` varchar(150) DEFAULT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `creator_code` (`creator_code`),
            UNIQUE KEY `kit_slug` (`kit_slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_crt_ratecards' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_crt_ratecards` (
            `id` int NOT NULL AUTO_INCREMENT,
            `creator_id` int NOT NULL DEFAULT '0',
            `package_name` varchar(160) NOT NULL,
            `platform` varchar(60) NOT NULL DEFAULT 'Instagram / TikTok',
            `deliverables_desc` text,
            `rate` decimal(15,2) NOT NULL DEFAULT '250000.00',
            `usage_rights_days` int NOT NULL DEFAULT '30',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_crt_deals' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_crt_deals` (
            `id` int NOT NULL AUTO_INCREMENT,
            `deal_code` varchar(40) NOT NULL,
            `review_token` varchar(64) NOT NULL,
            `creator_id` int NOT NULL,
            `clientid` int NOT NULL DEFAULT '0',
            `brand_name` varchar(180) NOT NULL,
            `contact_email` varchar(150) DEFAULT NULL,
            `contact_phone` varchar(60) DEFAULT NULL,
            `campaign_title` varchar(180) NOT NULL,
            `stage` varchar(40) NOT NULL DEFAULT 'negotiating',
            `deal_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `deposit_pct` decimal(6,2) NOT NULL DEFAULT '50.00',
            `deposit_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `balance_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `agency_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
            `agency_fee_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `creator_net_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `creator_payout_status` varchar(30) NOT NULL DEFAULT 'pending',
            `deposit_invoice_id` int NOT NULL DEFAULT '0',
            `balance_invoice_id` int NOT NULL DEFAULT '0',
            `usage_rights_type` varchar(80) DEFAULT '30_days_whitelisting',
            `go_live_date` date DEFAULT NULL,
            `brief_notes` text,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `deal_code` (`deal_code`),
            UNIQUE KEY `review_token` (`review_token`),
            KEY `creator_id` (`creator_id`),
            KEY `deposit_invoice_id` (`deposit_invoice_id`),
            KEY `balance_invoice_id` (`balance_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_crt_deliverables' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_crt_deliverables` (
            `id` int NOT NULL AUTO_INCREMENT,
            `deal_id` int NOT NULL,
            `title` varchar(180) NOT NULL,
            `platform` varchar(60) NOT NULL DEFAULT 'YouTube',
            `due_date` date DEFAULT NULL,
            `preview_url` varchar(255) DEFAULT NULL,
            `preview_file` varchar(255) DEFAULT NULL,
            `revision_count` int NOT NULL DEFAULT '0',
            `max_revisions` int NOT NULL DEFAULT '2',
            `client_status` varchar(30) NOT NULL DEFAULT 'in_production',
            `approved_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `deal_id` (`deal_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_crt_revisions' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_crt_revisions` (
            `id` int NOT NULL AUTO_INCREMENT,
            `deliverable_id` int NOT NULL,
            `deal_id` int NOT NULL,
            `timecode` varchar(20) DEFAULT '00:00',
            `comment_text` text NOT NULL,
            `author_name` varchar(120) DEFAULT 'Brand Sponsor',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `deliverable_id` (`deliverable_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_crt_resources' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_crt_resources` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(150) NOT NULL,
            `resource_code` varchar(40) NOT NULL,
            `resource_type` varchar(60) NOT NULL DEFAULT 'Podcast Studio',
            `hourly_rate` decimal(15,2) NOT NULL DEFAULT '25000.00',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `resource_code` (`resource_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_crt_bookings' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_crt_bookings` (
            `id` int NOT NULL AUTO_INCREMENT,
            `booking_code` varchar(40) NOT NULL,
            `resource_id` int NOT NULL,
            `client_name` varchar(160) NOT NULL,
            `client_phone` varchar(60) DEFAULT NULL,
            `booking_date` date NOT NULL,
            `start_time` varchar(10) NOT NULL,
            `end_time` varchar(10) NOT NULL,
            `hours_count` decimal(6,2) NOT NULL DEFAULT '2.00',
            `total_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `status` varchar(30) NOT NULL DEFAULT 'confirmed',
            `notes` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `booking_code` (`booking_code`),
            KEY `resource_date` (`resource_id`, `booking_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_creator_db_version', Q4I_CREATOR_DB_VERSION);
}

/**
 * Idempotently seed default Creator, Rate Cards, and Studio/Gear resources.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_creator_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaults = [
        'q4i_crt_active_preset'       => 'production_studio',
        'q4i_crt_practice_mode'       => 'studio',
        'q4i_crt_enable_gear_booking' => '1',
        'q4i_crt_enable_cut_review'   => '1',
        'q4i_crt_enable_talent_split' => '0',
        'q4i_crt_enable_mediakit'     => '1',
        'q4i_crt_onboarding_done'     => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }

    if ($CI->db->count_all_results($p . 'q4i_crt_creators') === 0) {
        $CI->db->insert($p . 'q4i_crt_creators', [
            'creator_code'        => 'CRT-001',
            'kit_slug'            => 'tolu-creates',
            'display_name'        => 'Tolu Creates Studio',
            'handle'              => '@tolucreates',
            'niche'               => 'Tech Reviews, Lifestyle & SaaS Shorts',
            'bio'                 => 'High-converting tech storytelling, YouTube integrations & UGC brand campaigns.',
            'youtube_subs'        => 85000,
            'instagram_followers' => 140000,
            'tiktok_followers'    => 210000,
            'avg_engagement_pct'  => 5.40,
            'agency_split_pct'    => 20.00,
            'is_active'           => 1,
        ]);
        $creatorId = (int) $CI->db->insert_id();
    } else {
        $first     = $CI->db->order_by('id', 'ASC')->limit(1)->get($p . 'q4i_crt_creators')->row();
        $creatorId = $first ? (int) $first->id : 1;
    }

    if ($CI->db->count_all_results($p . 'q4i_crt_ratecards') === 0) {
        $cards = [
            ['creator_id' => $creatorId, 'package_name' => 'Instagram Reel + 3 Stories Bundle', 'platform' => 'Instagram', 'deliverables_desc' => '60s vertical reel + link sticker story frames', 'rate' => 350000.00, 'usage_rights_days' => 30, 'is_active' => 1],
            ['creator_id' => $creatorId, 'package_name' => 'Dedicated YouTube Integration (60s-90s)', 'platform' => 'YouTube', 'deliverables_desc' => 'Mid-roll sponsored integration + pinned link', 'rate' => 650000.00, 'usage_rights_days' => 60, 'is_active' => 1],
            ['creator_id' => $creatorId, 'package_name' => 'UGC Ad Pack (3 Hooks + Raw Files)', 'platform' => 'TikTok / Meta Ads', 'deliverables_desc' => 'Paid-ad ready 9:16 cuts with 90-day usage rights', 'rate' => 250000.00, 'usage_rights_days' => 90, 'is_active' => 1],
        ];
        foreach ($cards as $c) {
            $CI->db->insert($p . 'q4i_crt_ratecards', $c);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_crt_resources') === 0) {
        $resources = [
            ['name' => '4K Podcast & Video Room A', 'resource_code' => 'POD-A',  'resource_type' => 'Podcast Studio', 'hourly_rate' => 35000.00, 'is_active' => 1],
            ['name' => 'Sony FX3 Cinema + Aputure Kit', 'resource_code' => 'CAM-FX3','resource_type' => 'Camera Kit', 'hourly_rate' => 25000.00, 'is_active' => 1],
        ];
        foreach ($resources as $r) {
            $CI->db->insert($p . 'q4i_crt_resources', $r);
        }
    }
}

function q4i_creator_upload_path($subdir = 'previews')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'previews';
    $defaultPath = FCPATH . 'uploads/q4i_creator/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_creator_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_creator_upload_url($filename, $subdir = 'previews')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_creator_upload_path($subdir);
    $rel  = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_creator_render_qr_svg($url, $size = 4)
{
    $tcpdf2d = APPPATH . 'vendor/tecnickcom/tcpdf/tcpdf_barcodes_2d.php';
    if (!class_exists('TCPDF2DBarcode', false) && file_exists($tcpdf2d)) {
        require_once($tcpdf2d);
    }
    if (class_exists('TCPDF2DBarcode', false)) {
        $qr = new TCPDF2DBarcode($url, 'QRCODE,M');
        return $qr->getBarcodeSVGcode($size, $size, '#0F172A');
    }
    return '<div class="text-muted small">QR: ' . html_escape($url) . '</div>';
}

function q4i_creator_money($amount)
{
    $num = (float) $amount;
    if (function_exists('app_format_money') && function_exists('get_base_currency')) {
        $currency = get_base_currency();
        if ($currency) {
            return app_format_money($num, $currency);
        }
    }
    return '₦' . number_format($num, 2);
}
