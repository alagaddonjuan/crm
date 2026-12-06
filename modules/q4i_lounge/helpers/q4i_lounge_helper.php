<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_LOUNGE_DB_VERSION', '1.0.0');

/**
 * Return the 3 configurable operating presets for Lounge / Bar / Nightlife tenants.
 *
 * @return array
 */
function q4i_lounge_presets()
{
    return [
        'bar_tab_express' => [
            'key'         => 'bar_tab_express',
            'title'       => _l('q4i_lng_preset_express_title'),
            'description' => _l('q4i_lng_preset_express_desc'),
            'badge'       => 'Cocktail Bar / Pub / Grill',
            'color'       => '#0878F8',
            'settings'    => [
                'q4i_lng_active_preset'         => 'bar_tab_express',
                'q4i_lng_mode'                  => 'bar_express',
                'q4i_lng_enable_bottle_custody' => '0',
                'q4i_lng_enable_promoters'      => '0',
                'q4i_lng_enable_events'         => '0',
                'q4i_lng_enable_shift_variance' => '1',
                'q4i_lng_bottle_expiry_days'    => '30',
            ],
        ],
        'vip_bottle_lounge' => [
            'key'         => 'vip_bottle_lounge',
            'title'       => _l('q4i_lng_preset_vip_title'),
            'description' => _l('q4i_lng_preset_vip_desc'),
            'badge'       => 'Most Popular — VIP Bottle Lounge',
            'color'       => '#7C3AED',
            'settings'    => [
                'q4i_lng_active_preset'         => 'vip_bottle_lounge',
                'q4i_lng_mode'                  => 'vip_lounge',
                'q4i_lng_enable_bottle_custody' => '1',
                'q4i_lng_enable_promoters'      => '1',
                'q4i_lng_enable_events'         => '0',
                'q4i_lng_enable_shift_variance' => '1',
                'q4i_lng_bottle_expiry_days'    => '30',
            ],
        ],
        'nightclub_events' => [
            'key'         => 'nightclub_events',
            'title'       => _l('q4i_lng_preset_club_title'),
            'description' => _l('q4i_lng_preset_club_desc'),
            'badge'       => 'Nightclub + Promoters + QR Gate',
            'color'       => '#DB2777',
            'settings'    => [
                'q4i_lng_active_preset'         => 'nightclub_events',
                'q4i_lng_mode'                  => 'nightclub',
                'q4i_lng_enable_bottle_custody' => '1',
                'q4i_lng_enable_promoters'      => '1',
                'q4i_lng_enable_events'         => '1',
                'q4i_lng_enable_shift_variance' => '1',
                'q4i_lng_bottle_expiry_days'    => '45',
            ],
        ],
    ];
}

function q4i_lounge_get_settings()
{
    return [
        'active_preset'         => get_option('q4i_lng_active_preset') ?: 'vip_bottle_lounge',
        'mode'                  => get_option('q4i_lng_mode') ?: 'vip_lounge',
        'enable_bottle_custody' => get_option('q4i_lng_enable_bottle_custody') !== '0',
        'enable_promoters'      => get_option('q4i_lng_enable_promoters') !== '0',
        'enable_events'         => get_option('q4i_lng_enable_events') !== '0',
        'enable_shift_variance' => get_option('q4i_lng_enable_shift_variance') !== '0',
        'bottle_expiry_days'    => max(1, (int) (get_option('q4i_lng_bottle_expiry_days') ?: 30)),
        'default_promoter_pct'  => (float) (get_option('q4i_lng_default_promoter_pct') !== '' ? get_option('q4i_lng_default_promoter_pct') : 10),
        'walkin_client_id'      => (int) get_option('q4i_lng_walkin_client_id'),
        'onboarding_done'       => get_option('q4i_lng_onboarding_done') == '1',
    ];
}

function q4i_lounge_apply_preset($presetKey)
{
    $presets = q4i_lounge_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_lng_onboarding_done', '1');
    hooks()->do_action('q4i_lounge_preset_applied', $presetKey);
    return true;
}

/**
 * Create all Q4I Lounge database tables idempotently using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_lounge_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_lng_promoters' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_promoters` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(150) NOT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `promo_code` varchar(40) NOT NULL,
            `commission_percent` decimal(6,2) NOT NULL DEFAULT '10.00',
            `per_checkin_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `staff_id` int NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `promo_code` (`promo_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_lng_tabs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_tabs` (
            `id` int NOT NULL AUTO_INCREMENT,
            `tab_code` varchar(40) NOT NULL,
            `rest_order_id` int NOT NULL DEFAULT '0',
            `rest_table_id` int NOT NULL DEFAULT '0',
            `promoter_id` int NOT NULL DEFAULT '0',
            `guest_name` varchar(150) NOT NULL,
            `guest_phone` varchar(60) DEFAULT NULL,
            `booth_label` varchar(100) DEFAULT NULL,
            `min_spend` decimal(15,2) NOT NULL DEFAULT '0.00',
            `current_spend` decimal(15,2) NOT NULL DEFAULT '0.00',
            `deposit_paid` decimal(15,2) NOT NULL DEFAULT '0.00',
            `card_hold_ref` varchar(100) DEFAULT NULL,
            `commission_percent` decimal(6,2) NOT NULL DEFAULT '0.00',
            `commission_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `commission_paid` tinyint(1) NOT NULL DEFAULT '0',
            `status` varchar(30) NOT NULL DEFAULT 'open',
            `notes` text,
            `opened_at` datetime DEFAULT NULL,
            `closed_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `tab_code` (`tab_code`),
            KEY `rest_order_id` (`rest_order_id`),
            KEY `promoter_id` (`promoter_id`),
            KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_lng_bottles' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_bottles` (
            `id` int NOT NULL AUTO_INCREMENT,
            `custody_code` varchar(40) NOT NULL,
            `claim_token` varchar(64) NOT NULL,
            `claim_pin` varchar(20) NOT NULL,
            `bottle_name` varchar(160) NOT NULL,
            `rest_menu_item_id` int NOT NULL DEFAULT '0',
            `rest_order_id` int NOT NULL DEFAULT '0',
            `owner_name` varchar(150) NOT NULL,
            `owner_phone` varchar(60) DEFAULT NULL,
            `locker_slot` varchar(40) DEFAULT NULL,
            `volume_ml` int NOT NULL DEFAULT '750',
            `remaining_ml` int NOT NULL DEFAULT '750',
            `percent_remaining` int NOT NULL DEFAULT '100',
            `status` varchar(30) NOT NULL DEFAULT 'stored',
            `expires_at` date DEFAULT NULL,
            `last_served_at` datetime DEFAULT NULL,
            `stored_by` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `custody_code` (`custody_code`),
            UNIQUE KEY `claim_token` (`claim_token`),
            KEY `status` (`status`),
            KEY `owner_phone` (`owner_phone`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_lng_bottle_logs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_bottle_logs` (
            `id` int NOT NULL AUTO_INCREMENT,
            `bottle_id` int NOT NULL,
            `action` varchar(40) NOT NULL,
            `ml_delta` int NOT NULL DEFAULT '0',
            `remaining_ml_after` int NOT NULL DEFAULT '0',
            `table_label` varchar(100) DEFAULT NULL,
            `staff_id` int NOT NULL DEFAULT '0',
            `note` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `bottle_id` (`bottle_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_lng_bar_shifts' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_bar_shifts` (
            `id` int NOT NULL AUTO_INCREMENT,
            `shift_code` varchar(40) NOT NULL,
            `bar_station` varchar(60) NOT NULL DEFAULT 'Main Bar',
            `bartender_staff_id` int NOT NULL DEFAULT '0',
            `bartender_name` varchar(120) NOT NULL,
            `shift_date` date NOT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'open',
            `cash_expected` decimal(15,2) NOT NULL DEFAULT '0.00',
            `cash_counted` decimal(15,2) NOT NULL DEFAULT '0.00',
            `variance_value` decimal(15,2) NOT NULL DEFAULT '0.00',
            `notes` text,
            `opened_at` datetime DEFAULT NULL,
            `closed_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `shift_code` (`shift_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_lng_bar_shift_items' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_bar_shift_items` (
            `id` int NOT NULL AUTO_INCREMENT,
            `shift_id` int NOT NULL,
            `drink_name` varchar(160) NOT NULL,
            `rest_menu_item_id` int NOT NULL DEFAULT '0',
            `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `opening_qty` decimal(10,2) NOT NULL DEFAULT '0.00',
            `added_qty` decimal(10,2) NOT NULL DEFAULT '0.00',
            `pos_sold_qty` decimal(10,2) NOT NULL DEFAULT '0.00',
            `expected_closing` decimal(10,2) NOT NULL DEFAULT '0.00',
            `actual_closing` decimal(10,2) NOT NULL DEFAULT '0.00',
            `variance_qty` decimal(10,2) NOT NULL DEFAULT '0.00',
            `variance_value` decimal(15,2) NOT NULL DEFAULT '0.00',
            PRIMARY KEY (`id`),
            KEY `shift_id` (`shift_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_lng_events' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_events` (
            `id` int NOT NULL AUTO_INCREMENT,
            `title` varchar(180) NOT NULL,
            `slug` varchar(180) NOT NULL,
            `event_date` datetime NOT NULL,
            `venue_area` varchar(150) DEFAULT NULL,
            `description` text,
            `ticket_price` decimal(15,2) NOT NULL DEFAULT '5000.00',
            `vip_price` decimal(15,2) NOT NULL DEFAULT '25000.00',
            `table_package_price` decimal(15,2) NOT NULL DEFAULT '150000.00',
            `capacity` int NOT NULL DEFAULT '200',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `banner_image` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_lng_event_passes' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_lng_event_passes` (
            `id` int NOT NULL AUTO_INCREMENT,
            `event_id` int NOT NULL,
            `pass_code` varchar(40) NOT NULL,
            `pass_token` varchar(64) NOT NULL,
            `tier` varchar(30) NOT NULL DEFAULT 'regular',
            `guest_name` varchar(150) NOT NULL,
            `guest_phone` varchar(60) DEFAULT NULL,
            `guest_email` varchar(150) DEFAULT NULL,
            `qty` int NOT NULL DEFAULT '1',
            `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `total_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `promoter_id` int NOT NULL DEFAULT '0',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `checkin_status` varchar(30) NOT NULL DEFAULT 'not_checked_in',
            `checked_in_at` datetime DEFAULT NULL,
            `checked_in_by` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `pass_code` (`pass_code`),
            UNIQUE KEY `pass_token` (`pass_token`),
            KEY `event_id` (`event_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_lounge_db_version', Q4I_LOUNGE_DB_VERSION);
}

/**
 * Idempotently seed default options, a starter VIP Host/Promoter, and an example weekend event.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_lounge_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaults = [
        'q4i_lng_active_preset'         => 'vip_bottle_lounge',
        'q4i_lng_mode'                  => 'vip_lounge',
        'q4i_lng_enable_bottle_custody' => '1',
        'q4i_lng_enable_promoters'      => '1',
        'q4i_lng_enable_events'         => '1',
        'q4i_lng_enable_shift_variance' => '1',
        'q4i_lng_bottle_expiry_days'    => '30',
        'q4i_lng_default_promoter_pct'  => '10',
        'q4i_lng_onboarding_done'       => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }

    $now = date('Y-m-d H:i:s');
    if ($CI->db->count_all_results($p . 'q4i_lng_promoters') === 0) {
        $CI->db->insert($p . 'q4i_lng_promoters', [
            'name'               => 'House VIP Host',
            'phone'              => '',
            'promo_code'         => 'Q4VIP',
            'commission_percent' => 10.00,
            'per_checkin_fee'    => 1000.00,
            'is_active'          => 1,
            'created_at'         => $now,
        ]);
    }

    if ($CI->db->count_all_results($p . 'q4i_lng_events') === 0) {
        $CI->db->insert($p . 'q4i_lng_events', [
            'title'               => 'Friday Afro-Luxe VIP Night',
            'slug'                => 'friday-afro-luxe-vip-night',
            'event_date'          => date('Y-m-d 22:00:00', strtotime('next friday')),
            'venue_area'          => 'VIP Terrace & Main Lounge',
            'description'         => 'Live DJ set, bottle service, and VIP booth reservations.',
            'ticket_price'        => 10000.00,
            'vip_price'           => 35000.00,
            'table_package_price' => 250000.00,
            'capacity'            => 200,
            'is_active'           => 1,
            'created_at'          => $now,
        ]);
    }
}

/**
 * Pure shift pour-variance computation helper.
 * Negative variance_qty indicates missing/over-poured stock.
 *
 * @param float $opening
 * @param float $added
 * @param float $posSold
 * @param float $actualClosing
 * @param float $unitPrice
 * @return array
 */
function q4i_lounge_compute_pour_variance($opening, $added, $posSold, $actualClosing, $unitPrice = 0.0)
{
    $open   = max(0.0, (float) $opening);
    $add    = max(0.0, (float) $added);
    $sold   = max(0.0, (float) $posSold);
    $actual = max(0.0, (float) $actualClosing);
    $price  = max(0.0, (float) $unitPrice);

    $expected   = round($open + $add - $sold, 2);
    $varQty     = round($actual - $expected, 2);
    $varValue   = round($varQty * $price, 2);

    return [
        'expected_closing' => $expected,
        'variance_qty'     => $varQty,
        'variance_value'   => $varValue,
    ];
}

function q4i_lounge_restaurant_available()
{
    $CI = &get_instance();
    $p = db_prefix();
    return $CI->db->table_exists($p . 'q4i_rest_orders') && $CI->db->table_exists($p . 'q4i_rest_tables');
}

function q4i_lounge_upload_path($subdir = 'events')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'events';
    $defaultPath = FCPATH . 'uploads/q4i_lounge/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_lounge_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_lounge_upload_url($filename, $subdir = 'events')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_lounge_upload_path($subdir);
    $rel = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_lounge_render_qr_svg($url, $size = 4)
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

function q4i_lounge_money($amount)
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
