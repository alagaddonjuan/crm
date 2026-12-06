<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_CHURCH_DB_VERSION', '1.0.0');

/**
 * 3-Mode Church & Ministry Onboarding Presets.
 *
 * @return array
 */
function q4i_church_presets()
{
    return [
        'fellowship_parish' => [
            'key'         => 'fellowship_parish',
            'title'       => _l('q4i_chr_preset_parish_title'),
            'description' => _l('q4i_chr_preset_parish_desc'),
            'badge'       => 'Local Parish / Church Plant',
            'color'       => '#0878F8',
            'settings'    => [
                'q4i_chr_active_preset'       => 'fellowship_parish',
                'q4i_chr_practice_mode'       => 'parish',
                'q4i_chr_enable_groups'       => '0',
                'q4i_chr_enable_checkin'      => '0',
                'q4i_chr_enable_pledges'      => '1',
                'q4i_chr_enable_campuses'     => '0',
                'q4i_chr_enable_public_give'  => '1',
            ],
        ],
        'growing_ministry' => [
            'key'         => 'growing_ministry',
            'title'       => _l('q4i_chr_preset_growing_title'),
            'description' => _l('q4i_chr_preset_growing_desc'),
            'badge'       => 'Most Popular — Cells + Child QR Safety',
            'color'       => '#7C3AED',
            'settings'    => [
                'q4i_chr_active_preset'       => 'growing_ministry',
                'q4i_chr_practice_mode'       => 'ministry',
                'q4i_chr_enable_groups'       => '1',
                'q4i_chr_enable_checkin'      => '1',
                'q4i_chr_enable_pledges'      => '1',
                'q4i_chr_enable_campuses'     => '0',
                'q4i_chr_enable_public_give'  => '1',
            ],
        ],
        'multi_campus_cathedral' => [
            'key'         => 'multi_campus_cathedral',
            'title'       => _l('q4i_chr_preset_cathedral_title'),
            'description' => _l('q4i_chr_preset_cathedral_desc'),
            'badge'       => 'Multi-Campus Ministry / Denomination HQ',
            'color'       => '#D97706',
            'settings'    => [
                'q4i_chr_active_preset'       => 'multi_campus_cathedral',
                'q4i_chr_practice_mode'       => 'cathedral',
                'q4i_chr_enable_groups'       => '1',
                'q4i_chr_enable_checkin'      => '1',
                'q4i_chr_enable_pledges'      => '1',
                'q4i_chr_enable_campuses'     => '1',
                'q4i_chr_enable_public_give'  => '1',
            ],
        ],
    ];
}

function q4i_church_get_settings()
{
    return [
        'active_preset'      => get_option('q4i_chr_active_preset') ?: 'growing_ministry',
        'practice_mode'      => get_option('q4i_chr_practice_mode') ?: 'ministry',
        'enable_groups'      => get_option('q4i_chr_enable_groups') !== '0',
        'enable_checkin'     => get_option('q4i_chr_enable_checkin') !== '0',
        'enable_pledges'     => get_option('q4i_chr_enable_pledges') !== '0',
        'enable_campuses'    => get_option('q4i_chr_enable_campuses') === '1',
        'enable_public_give' => get_option('q4i_chr_enable_public_give') !== '0',
        'onboarding_done'    => get_option('q4i_chr_onboarding_done') == '1',
    ];
}

function q4i_church_apply_preset($presetKey)
{
    $presets = q4i_church_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_chr_onboarding_done', '1');
    hooks()->do_action('q4i_church_preset_applied', $presetKey);
    return true;
}

/**
 * Pure attendance tally across service demographic sections.
 *
 * @param int $men
 * @param int $women
 * @param int $children
 * @param int $firstTimers
 * @return int
 */
function q4i_church_compute_attendance_total($men, $women, $children, $firstTimers = 0)
{
    return max(0, (int) $men) + max(0, (int) $women) + max(0, (int) $children) + max(0, (int) $firstTimers);
}

/**
 * Pure building fund / seed pledge balance math.
 *
 * @param float $targetAmount
 * @param float $paidAmount
 * @return array
 */
function q4i_church_compute_pledge_progress($targetAmount, $paidAmount)
{
    $target    = max(0.0, round((float) $targetAmount, 2));
    $paid      = max(0.0, round((float) $paidAmount, 2));
    $remaining = max(0.0, round($target - $paid, 2));
    $pct       = $target > 0 ? min(100.0, round(($paid / $target) * 100, 1)) : 0.0;

    return [
        'target_amount'    => $target,
        'paid_amount'      => $paid,
        'remaining_amount' => $remaining,
        'progress_pct'     => $pct,
    ];
}

/**
 * Idempotently create all Q4I Church & Ministry tables using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_church_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_chr_campuses' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_campuses` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(150) NOT NULL,
            `campus_code` varchar(40) NOT NULL,
            `city_address` varchar(200) DEFAULT NULL,
            `lead_pastor` varchar(150) DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `campus_code` (`campus_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_chr_groups' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_groups` (
            `id` int NOT NULL AUTO_INCREMENT,
            `campus_id` int NOT NULL DEFAULT '1',
            `name` varchar(150) NOT NULL,
            `group_type` varchar(60) NOT NULL DEFAULT 'Cell Fellowship',
            `leader_name` varchar(140) DEFAULT NULL,
            `meeting_schedule` varchar(140) DEFAULT 'Wednesdays 6:00 PM',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_chr_members' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_members` (
            `id` int NOT NULL AUTO_INCREMENT,
            `member_code` varchar(40) NOT NULL,
            `portal_token` varchar(64) NOT NULL,
            `clientid` int NOT NULL DEFAULT '0',
            `campus_id` int NOT NULL DEFAULT '1',
            `group_id` int NOT NULL DEFAULT '0',
            `full_name` varchar(160) NOT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `gender` varchar(20) NOT NULL DEFAULT 'unknown',
            `membership_stage` varchar(40) NOT NULL DEFAULT 'member',
            `family_head_name` varchar(150) DEFAULT NULL,
            `prayer_request` text,
            `baptized` tinyint(1) NOT NULL DEFAULT '0',
            `joined_date` date DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `member_code` (`member_code`),
            UNIQUE KEY `portal_token` (`portal_token`),
            KEY `campus_id` (`campus_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_chr_followups' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_followups` (
            `id` int NOT NULL AUTO_INCREMENT,
            `member_id` int NOT NULL,
            `channel` varchar(40) NOT NULL DEFAULT 'Phone / WhatsApp',
            `notes` text NOT NULL,
            `next_action_date` date DEFAULT NULL,
            `logged_by` int NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `member_id` (`member_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_chr_services' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_services` (
            `id` int NOT NULL AUTO_INCREMENT,
            `service_code` varchar(40) NOT NULL,
            `campus_id` int NOT NULL DEFAULT '1',
            `service_name` varchar(160) NOT NULL,
            `service_date` date NOT NULL,
            `speaker_name` varchar(140) DEFAULT NULL,
            `sermon_title` varchar(180) DEFAULT NULL,
            `men_count` int NOT NULL DEFAULT '0',
            `women_count` int NOT NULL DEFAULT '0',
            `children_count` int NOT NULL DEFAULT '0',
            `first_timers_count` int NOT NULL DEFAULT '0',
            `total_attendance` int NOT NULL DEFAULT '0',
            `cash_offering_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `service_code` (`service_code`),
            KEY `service_date` (`service_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_chr_checkins' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_checkins` (
            `id` int NOT NULL AUTO_INCREMENT,
            `checkin_code` varchar(40) NOT NULL,
            `service_id` int NOT NULL DEFAULT '0',
            `campus_id` int NOT NULL DEFAULT '1',
            `member_id` int NOT NULL DEFAULT '0',
            `person_name` varchar(160) NOT NULL,
            `guardian_name` varchar(160) DEFAULT NULL,
            `guardian_phone` varchar(60) DEFAULT NULL,
            `is_child` tinyint(1) NOT NULL DEFAULT '0',
            `classroom` varchar(100) DEFAULT 'Main Sanctuary',
            `security_pin` varchar(12) NOT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'checked_in',
            `checked_in_at` datetime NOT NULL,
            `checked_out_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `checkin_code` (`checkin_code`),
            KEY `service_id` (`service_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_chr_pledges' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_pledges` (
            `id` int NOT NULL AUTO_INCREMENT,
            `pledge_code` varchar(40) NOT NULL,
            `campus_id` int NOT NULL DEFAULT '1',
            `member_id` int NOT NULL DEFAULT '0',
            `donor_name` varchar(160) NOT NULL,
            `campaign_name` varchar(180) NOT NULL,
            `target_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `status` varchar(30) NOT NULL DEFAULT 'active',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `pledge_code` (`pledge_code`),
            KEY `member_id` (`member_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_chr_giving' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_chr_giving` (
            `id` int NOT NULL AUTO_INCREMENT,
            `receipt_code` varchar(40) NOT NULL,
            `campus_id` int NOT NULL DEFAULT '1',
            `member_id` int NOT NULL DEFAULT '0',
            `pledge_id` int NOT NULL DEFAULT '0',
            `donor_name` varchar(160) NOT NULL,
            `donor_phone` varchar(60) DEFAULT NULL,
            `giving_category` varchar(80) NOT NULL DEFAULT 'Tithe',
            `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_method` varchar(40) NOT NULL DEFAULT 'online',
            `payment_status` varchar(30) NOT NULL DEFAULT 'pending',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `given_date` date NOT NULL,
            `notes` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `receipt_code` (`receipt_code`),
            KEY `member_id` (`member_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_church_db_version', Q4I_CHURCH_DB_VERSION);
}

/**
 * Idempotently seed starter Church Campus, Cell Groups, and Volunteer Ministries.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_church_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaults = [
        'q4i_chr_active_preset'      => 'growing_ministry',
        'q4i_chr_practice_mode'      => 'ministry',
        'q4i_chr_enable_groups'      => '1',
        'q4i_chr_enable_checkin'     => '1',
        'q4i_chr_enable_pledges'     => '1',
        'q4i_chr_enable_campuses'    => '0',
        'q4i_chr_enable_public_give' => '1',
        'q4i_chr_onboarding_done'    => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }

    if ($CI->db->count_all_results($p . 'q4i_chr_campuses') === 0) {
        $CI->db->insert($p . 'q4i_chr_campuses', [
            'name'         => 'Main Sanctuary (HQ)',
            'campus_code'  => 'HQ-MAIN',
            'city_address' => 'Victoria Island, Lagos',
            'lead_pastor'  => 'Senior Pastor',
            'is_active'    => 1,
        ]);
        $campusId = (int) $CI->db->insert_id();
    } else {
        $first    = $CI->db->order_by('id', 'ASC')->limit(1)->get($p . 'q4i_chr_campuses')->row();
        $campusId = $first ? (int) $first->id : 1;
    }

    if ($CI->db->count_all_results($p . 'q4i_chr_groups') === 0) {
        $groups = [
            ['campus_id' => $campusId, 'name' => 'Victoria Island Home Cell', 'group_type' => 'Cell Fellowship', 'leader_name' => 'Deaconess Grace', 'meeting_schedule' => 'Wednesdays 6:30 PM', 'is_active' => 1],
            ['campus_id' => $campusId, 'name' => 'Sanctuary Choir & Worship', 'group_type' => 'Ministry Team',   'leader_name' => 'Minister David',  'meeting_schedule' => 'Saturdays 4:00 PM',  'is_active' => 1],
            ['campus_id' => $campusId, 'name' => 'Kingdom Kids Teachers',     'group_type' => 'Ministry Team',   'leader_name' => 'Sis. Joy',        'meeting_schedule' => 'Sundays 7:30 AM',    'is_active' => 1],
        ];
        foreach ($groups as $g) {
            $CI->db->insert($p . 'q4i_chr_groups', $g);
        }
    }
}

function q4i_church_render_qr_svg($url, $size = 4)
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

function q4i_church_money($amount)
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
