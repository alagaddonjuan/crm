<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_BEAUTY_DB_VERSION', '1.0.0');

/**
 * 3-Mode Salon, Barbershop, Beautician & Med-Spa Onboarding Presets.
 *
 * @return array
 */
function q4i_beauty_presets()
{
    return [
        'solo_artist' => [
            'key'         => 'solo_artist',
            'title'       => _l('q4i_bty_preset_solo_title'),
            'description' => _l('q4i_bty_preset_solo_desc'),
            'badge'       => 'Solo Artist / MUA / Lash & Nail Studio',
            'color'       => '#EC4899',
            'settings'    => [
                'q4i_bty_active_preset'      => 'solo_artist',
                'q4i_bty_practice_mode'      => 'solo',
                'q4i_bty_enable_commissions' => '0',
                'q4i_bty_enable_packages'    => '0',
                'q4i_bty_enable_retail'      => '0',
                'q4i_bty_enable_loyalty'     => '1',
                'q4i_bty_enable_public_book' => '1',
            ],
        ],
        'multi_chair_salon' => [
            'key'         => 'multi_chair_salon',
            'title'       => _l('q4i_bty_preset_salon_title'),
            'description' => _l('q4i_bty_preset_salon_desc'),
            'badge'       => 'Most Popular — Multi-Chair + Commissions',
            'color'       => '#8B5CF6',
            'settings'    => [
                'q4i_bty_active_preset'      => 'multi_chair_salon',
                'q4i_bty_practice_mode'      => 'salon',
                'q4i_bty_enable_commissions' => '1',
                'q4i_bty_enable_packages'    => '1',
                'q4i_bty_enable_retail'      => '0',
                'q4i_bty_enable_loyalty'     => '1',
                'q4i_bty_enable_public_book' => '1',
            ],
        ],
        'luxury_medspa' => [
            'key'         => 'luxury_medspa',
            'title'       => _l('q4i_bty_preset_spa_title'),
            'description' => _l('q4i_bty_preset_spa_desc'),
            'badge'       => 'Full Med-Spa + Retail Stock + Bridal Packs',
            'color'       => '#0EA5E9',
            'settings'    => [
                'q4i_bty_active_preset'      => 'luxury_medspa',
                'q4i_bty_practice_mode'      => 'medspa',
                'q4i_bty_enable_commissions' => '1',
                'q4i_bty_enable_packages'    => '1',
                'q4i_bty_enable_retail'      => '1',
                'q4i_bty_enable_loyalty'     => '1',
                'q4i_bty_enable_public_book' => '1',
            ],
        ],
    ];
}

function q4i_beauty_get_settings()
{
    return [
        'active_preset'      => get_option('q4i_bty_active_preset') ?: 'multi_chair_salon',
        'practice_mode'      => get_option('q4i_bty_practice_mode') ?: 'salon',
        'enable_commissions' => get_option('q4i_bty_enable_commissions') !== '0',
        'enable_packages'    => get_option('q4i_bty_enable_packages') !== '0',
        'enable_retail'      => get_option('q4i_bty_enable_retail') === '1',
        'enable_loyalty'     => get_option('q4i_bty_enable_loyalty') !== '0',
        'enable_public_book' => get_option('q4i_bty_enable_public_book') !== '0',
        'onboarding_done'    => get_option('q4i_bty_onboarding_done') == '1',
    ];
}

function q4i_beauty_apply_preset($presetKey)
{
    $presets = q4i_beauty_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_bty_onboarding_done', '1');
    hooks()->do_action('q4i_beauty_preset_applied', $presetKey);
    return true;
}

/**
 * Pure booking deposit split calculation.
 *
 * @param float $servicePrice
 * @param float $depositPct
 * @return array
 */
function q4i_beauty_compute_deposit($servicePrice, $depositPct)
{
    $price = max(0.0, round((float) $servicePrice, 2));
    $pct   = min(100.0, max(0.0, (float) $depositPct));
    $dep   = round($price * ($pct / 100), 2);
    $bal   = max(0.0, round($price - $dep, 2));

    return [
        'service_price'   => $price,
        'deposit_pct'     => $pct,
        'deposit_amount'  => $dep,
        'balance_amount'  => $bal,
    ];
}

/**
 * Pure stylist vs house commission split calculation (tips belong 100% to stylist).
 *
 * @param float $serviceRevenue
 * @param float $commissionPct
 * @param float $tipAmount
 * @return array
 */
function q4i_beauty_compute_commission($serviceRevenue, $commissionPct, $tipAmount = 0.0)
{
    $rev  = max(0.0, round((float) $serviceRevenue, 2));
    $pct  = min(100.0, max(0.0, (float) $commissionPct));
    $tip  = max(0.0, round((float) $tipAmount, 2));

    $comm  = round($rev * ($pct / 100), 2);
    $house = max(0.0, round($rev - $comm, 2));

    return [
        'service_revenue'   => $rev,
        'commission_pct'    => $pct,
        'commission_amount' => $comm,
        'house_share'       => $house,
        'tip_amount'        => $tip,
        'stylist_total_due' => round($comm + $tip, 2),
    ];
}

/**
 * Idempotently create all Q4I Salon, Spa & Beautician tables using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_beauty_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_bty_services' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_services` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(160) NOT NULL,
            `category` varchar(80) NOT NULL DEFAULT 'Hair & Styling',
            `duration_min` int NOT NULL DEFAULT '60',
            `price` decimal(15,2) NOT NULL DEFAULT '15000.00',
            `deposit_pct` decimal(6,2) NOT NULL DEFAULT '30.00',
            `default_commission_pct` decimal(6,2) NOT NULL DEFAULT '40.00',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_stylists' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_stylists` (
            `id` int NOT NULL AUTO_INCREMENT,
            `staff_id` int NOT NULL DEFAULT '0',
            `full_name` varchar(150) NOT NULL,
            `specialty` varchar(120) NOT NULL DEFAULT 'Senior Stylist & MUA',
            `chair_label` varchar(60) DEFAULT 'Chair 1',
            `commission_pct` decimal(6,2) NOT NULL DEFAULT '40.00',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_rooms' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_rooms` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(120) NOT NULL,
            `room_code` varchar(40) NOT NULL,
            `room_type` varchar(60) NOT NULL DEFAULT 'Styling Chair',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `room_code` (`room_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_clients' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_clients` (
            `id` int NOT NULL AUTO_INCREMENT,
            `beauty_code` varchar(40) NOT NULL,
            `portal_token` varchar(64) NOT NULL,
            `clientid` int NOT NULL DEFAULT '0',
            `full_name` varchar(160) NOT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `skin_hair_type` varchar(120) DEFAULT NULL,
            `allergies_sensitivities` text,
            `loyalty_points` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `beauty_code` (`beauty_code`),
            UNIQUE KEY `portal_token` (`portal_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_packages' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_packages` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(150) NOT NULL,
            `visit_count` int NOT NULL DEFAULT '5',
            `price` decimal(15,2) NOT NULL DEFAULT '85000.00',
            `validity_days` int NOT NULL DEFAULT '90',
            `description` text,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_client_packages' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_client_packages` (
            `id` int NOT NULL AUTO_INCREMENT,
            `enrollment_code` varchar(40) NOT NULL,
            `client_id` int NOT NULL,
            `package_id` int NOT NULL,
            `package_name` varchar(150) NOT NULL,
            `visits_total` int NOT NULL DEFAULT '0',
            `visits_used` int NOT NULL DEFAULT '0',
            `price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `expires_at` date DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'active',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `enrollment_code` (`enrollment_code`),
            KEY `client_id` (`client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_appointments' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_appointments` (
            `id` int NOT NULL AUTO_INCREMENT,
            `appt_code` varchar(40) NOT NULL,
            `client_id` int NOT NULL,
            `service_id` int NOT NULL DEFAULT '0',
            `stylist_id` int NOT NULL DEFAULT '0',
            `room_id` int NOT NULL DEFAULT '0',
            `appt_date` date NOT NULL,
            `appt_time` varchar(20) NOT NULL DEFAULT '10:00',
            `service_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `deposit_due` decimal(15,2) NOT NULL DEFAULT '0.00',
            `deposit_paid` decimal(15,2) NOT NULL DEFAULT '0.00',
            `deposit_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `deposit_invoice_id` int NOT NULL DEFAULT '0',
            `status` varchar(30) NOT NULL DEFAULT 'booked',
            `notes` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `appt_code` (`appt_code`),
            KEY `appt_date` (`appt_date`),
            KEY `client_id` (`client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_tickets' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_tickets` (
            `id` int NOT NULL AUTO_INCREMENT,
            `ticket_code` varchar(40) NOT NULL,
            `client_id` int NOT NULL,
            `appointment_id` int NOT NULL DEFAULT '0',
            `service_id` int NOT NULL DEFAULT '0',
            `stylist_id` int NOT NULL DEFAULT '0',
            `client_package_id` int NOT NULL DEFAULT '0',
            `package_deducted` tinyint(1) NOT NULL DEFAULT '0',
            `service_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `retail_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `tip_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `deposit_applied` decimal(15,2) NOT NULL DEFAULT '0.00',
            `loyalty_discount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `net_payable` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `retail_items_json` text,
            `points_earned` int NOT NULL DEFAULT '0',
            `points_redeemed` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `ticket_code` (`ticket_code`),
            KEY `client_id` (`client_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_commissions' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_commissions` (
            `id` int NOT NULL AUTO_INCREMENT,
            `ticket_id` int NOT NULL,
            `stylist_id` int NOT NULL,
            `service_revenue` decimal(15,2) NOT NULL DEFAULT '0.00',
            `commission_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
            `commission_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `tip_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `total_due` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payout_status` varchar(30) NOT NULL DEFAULT 'pending',
            `paid_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `ticket_id` (`ticket_id`),
            KEY `stylist_id` (`stylist_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_bty_formulas' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_bty_formulas` (
            `id` int NOT NULL AUTO_INCREMENT,
            `client_id` int NOT NULL,
            `stylist_id` int NOT NULL DEFAULT '0',
            `category` varchar(80) NOT NULL DEFAULT 'Hair Color / Formulation',
            `formula_notes` text NOT NULL,
            `patch_test_ok` tinyint(1) NOT NULL DEFAULT '1',
            `look_photo` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `client_id` (`client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_beauty_db_version', Q4I_BEAUTY_DB_VERSION);
}

/**
 * Idempotently seed starter Beauty Services, Stylists, Chairs/Rooms, and Spa Packages.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_beauty_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaults = [
        'q4i_bty_active_preset'      => 'multi_chair_salon',
        'q4i_bty_practice_mode'      => 'salon',
        'q4i_bty_enable_commissions' => '1',
        'q4i_bty_enable_packages'    => '1',
        'q4i_bty_enable_retail'      => '0',
        'q4i_bty_enable_loyalty'     => '1',
        'q4i_bty_enable_public_book' => '1',
        'q4i_bty_onboarding_done'    => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }

    if ($CI->db->count_all_results($p . 'q4i_bty_services') === 0) {
        $services = [
            ['name' => 'Wig Install & Frontal Melt',      'category' => 'Hair & Styling',      'duration_min' => 90,  'price' => 25000.00, 'deposit_pct' => 40.00, 'default_commission_pct' => 40.00, 'is_active' => 1],
            ['name' => 'Knotless Box Braids (Mid-Back)',  'category' => 'Hair & Braiding',     'duration_min' => 180, 'price' => 35000.00, 'deposit_pct' => 30.00, 'default_commission_pct' => 45.00, 'is_active' => 1],
            ['name' => 'Signature Soft Glam Makeup',      'category' => 'Makeup & Bridal',     'duration_min' => 75,  'price' => 40000.00, 'deposit_pct' => 50.00, 'default_commission_pct' => 40.00, 'is_active' => 1],
            ['name' => 'Executive Cut & Hot Towel Shave', 'category' => 'Barbershop',          'duration_min' => 45,  'price' => 10000.00, 'deposit_pct' => 0.00,  'default_commission_pct' => 45.00, 'is_active' => 1],
            ['name' => 'HydraGlow Facial & Steam',        'category' => 'Facials & Med-Spa',   'duration_min' => 60,  'price' => 30000.00, 'deposit_pct' => 30.00, 'default_commission_pct' => 35.00, 'is_active' => 1],
        ];
        foreach ($services as $sv) {
            $CI->db->insert($p . 'q4i_bty_services', $sv);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_bty_stylists') === 0) {
        $CI->db->insert($p . 'q4i_bty_stylists', [
            'full_name'      => 'Amaka Lead Stylist & MUA',
            'specialty'      => 'Frontal Install & Bridal Glam',
            'chair_label'    => 'Glam Chair 1',
            'commission_pct' => 40.00,
            'is_active'      => 1,
        ]);
    }

    if ($CI->db->count_all_results($p . 'q4i_bty_rooms') === 0) {
        $rooms = [
            ['name' => 'Styling Chair 1',      'room_code' => 'CHR-01', 'room_type' => 'Hair Chair',    'is_active' => 1],
            ['name' => 'Aesthetic Spa Suite A','room_code' => 'SPA-A',  'room_type' => 'Treatment Room','is_active' => 1],
        ];
        foreach ($rooms as $r) {
            $CI->db->insert($p . 'q4i_bty_rooms', $r);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_bty_packages') === 0) {
        $packs = [
            ['name' => 'Bridal Trial + Wedding Morning Glam Pack', 'visit_count' => 2, 'price' => 140000.00, 'validity_days' => 180, 'description' => 'Trial glam consultation + full bridal party morning prep.', 'is_active' => 1],
            ['name' => '4-Session Monthly Facial Glow Membership', 'visit_count' => 4, 'price' => 100000.00, 'validity_days' => 90,  'description' => 'Four deep-cleanse HydraGlow facials spaced over 3 months.', 'is_active' => 1],
        ];
        foreach ($packs as $pk) {
            $CI->db->insert($p . 'q4i_bty_packages', $pk);
        }
    }
}

function q4i_beauty_warehouse_available()
{
    $CI = &get_instance();
    $p = db_prefix();
    return $CI->db->table_exists($p . 'items') && $CI->db->table_exists($p . 'inventory_manage');
}

function q4i_beauty_upload_path($subdir = 'looks')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'looks';
    $defaultPath = FCPATH . 'uploads/q4i_beauty/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_beauty_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_beauty_upload_url($filename, $subdir = 'looks')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_beauty_upload_path($subdir);
    $rel  = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_beauty_render_qr_svg($url, $size = 4)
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

function q4i_beauty_money($amount)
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
