<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_HOTEL_DB_VERSION', '1.0.0');

/**
 * 3-Mode Hospitality Onboarding Presets covering Short-Lets, Boutique Hotels, and Full Resorts.
 *
 * @return array
 */
function q4i_hotel_presets()
{
    return [
        'shortlet_apartments' => [
            'key'         => 'shortlet_apartments',
            'title'       => _l('q4i_htl_preset_shortlet_title'),
            'description' => _l('q4i_htl_preset_shortlet_desc'),
            'badge'       => 'Short-Let / Airbnb / Serviced Flats',
            'color'       => '#0878F8',
            'settings'    => [
                'q4i_htl_active_preset'           => 'shortlet_apartments',
                'q4i_htl_property_mode'           => 'shortlet',
                'q4i_htl_enable_housekeeping'     => '1',
                'q4i_htl_enable_folio_bridge'     => '0',
                'q4i_htl_enable_public_booking'   => '1',
                'q4i_htl_require_caution_deposit' => '1',
                'q4i_htl_default_caution_deposit' => '50000',
                'q4i_htl_default_cleaning_fee'    => '15000',
                'q4i_htl_weekend_multiplier_pct'  => '15',
            ],
        ],
        'boutique_hotel' => [
            'key'         => 'boutique_hotel',
            'title'       => _l('q4i_htl_preset_hotel_title'),
            'description' => _l('q4i_htl_preset_hotel_desc'),
            'badge'       => 'Most Popular — Boutique Hotel',
            'color'       => '#10B981',
            'settings'    => [
                'q4i_htl_active_preset'           => 'boutique_hotel',
                'q4i_htl_property_mode'           => 'hotel',
                'q4i_htl_enable_housekeeping'     => '1',
                'q4i_htl_enable_folio_bridge'     => '0',
                'q4i_htl_enable_public_booking'   => '1',
                'q4i_htl_require_caution_deposit' => '0',
                'q4i_htl_default_caution_deposit' => '0',
                'q4i_htl_default_cleaning_fee'    => '0',
                'q4i_htl_weekend_multiplier_pct'  => '10',
            ],
        ],
        'full_resort_lounge' => [
            'key'         => 'full_resort_lounge',
            'title'       => _l('q4i_htl_preset_resort_title'),
            'description' => _l('q4i_htl_preset_resort_desc'),
            'badge'       => 'Full Hotel + Restaurant + VIP Lounge',
            'color'       => '#7C3AED',
            'settings'    => [
                'q4i_htl_active_preset'           => 'full_resort_lounge',
                'q4i_htl_property_mode'           => 'resort_lounge',
                'q4i_htl_enable_housekeeping'     => '1',
                'q4i_htl_enable_folio_bridge'     => '1',
                'q4i_htl_enable_public_booking'   => '1',
                'q4i_htl_require_caution_deposit' => '1',
                'q4i_htl_default_caution_deposit' => '25000',
                'q4i_htl_default_cleaning_fee'    => '0',
                'q4i_htl_weekend_multiplier_pct'  => '20',
            ],
        ],
    ];
}

function q4i_hotel_get_settings()
{
    return [
        'active_preset'           => get_option('q4i_htl_active_preset') ?: 'boutique_hotel',
        'property_mode'           => get_option('q4i_htl_property_mode') ?: 'hotel',
        'enable_housekeeping'     => get_option('q4i_htl_enable_housekeeping') !== '0',
        'enable_folio_bridge'     => get_option('q4i_htl_enable_folio_bridge') === '1',
        'enable_public_booking'   => get_option('q4i_htl_enable_public_booking') !== '0',
        'require_caution_deposit' => get_option('q4i_htl_require_caution_deposit') === '1',
        'default_caution_deposit' => (float) (get_option('q4i_htl_default_caution_deposit') ?: 0),
        'default_cleaning_fee'    => (float) (get_option('q4i_htl_default_cleaning_fee') ?: 0),
        'weekend_multiplier_pct'  => (float) (get_option('q4i_htl_weekend_multiplier_pct') !== '' ? get_option('q4i_htl_weekend_multiplier_pct') : 10),
        'vat_pct'                 => (float) (get_option('q4i_htl_vat_pct') !== '' ? get_option('q4i_htl_vat_pct') : 7.5),
        'check_in_time'           => get_option('q4i_htl_check_in_time') ?: '14:00',
        'check_out_time'          => get_option('q4i_htl_check_out_time') ?: '12:00',
        'walkin_client_id'        => (int) get_option('q4i_htl_walkin_client_id'),
        'onboarding_done'         => get_option('q4i_htl_onboarding_done') == '1',
    ];
}

function q4i_hotel_apply_preset($presetKey)
{
    $presets = q4i_hotel_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_htl_onboarding_done', '1');
    hooks()->do_action('q4i_hotel_preset_applied', $presetKey);
    return true;
}

/**
 * Pure stay pricing calculator handling weekday vs Friday/Saturday weekend rates.
 *
 * @param string $checkIn Y-m-d
 * @param string $checkOut Y-m-d
 * @param float $baseRate
 * @param float|null $explicitWeekendRate
 * @param float $weekendMultiplierPct
 * @return array ['nights' => int, 'room_total' => float, 'nightly_rate_avg' => float, 'breakdown' => array]
 */
function q4i_hotel_compute_stay_pricing($checkIn, $checkOut, $baseRate, $explicitWeekendRate = null, $weekendMultiplierPct = 0.0)
{
    $start = new \DateTime(date('Y-m-d', strtotime($checkIn)));
    $end   = new \DateTime(date('Y-m-d', strtotime($checkOut)));
    if ($end <= $start) {
        throw new \InvalidArgumentException('Check-out date must be after check-in date.');
    }

    $base       = max(0.0, (float) $baseRate);
    $weekend    = ($explicitWeekendRate !== null && (float) $explicitWeekendRate > 0)
        ? (float) $explicitWeekendRate
        : round($base * (1 + (max(0.0, (float) $weekendMultiplierPct) / 100)), 2);

    $nights     = 0;
    $roomTotal  = 0.0;
    $breakdown  = [];
    $cursor     = clone $start;

    while ($cursor < $end) {
        $dow = (int) $cursor->format('N'); // 5 = Friday, 6 = Saturday
        $isWeekend = ($dow === 5 || $dow === 6);
        $rate = $isWeekend ? $weekend : $base;
        $roomTotal += $rate;
        $nights++;
        $breakdown[] = [
            'date'       => $cursor->format('Y-m-d'),
            'is_weekend' => $isWeekend,
            'rate'       => $rate,
        ];
        $cursor->modify('+1 day');
    }

    $roomTotal = round($roomTotal, 2);
    return [
        'nights'           => $nights,
        'room_total'       => $roomTotal,
        'nightly_rate_avg' => $nights > 0 ? round($roomTotal / $nights, 2) : $base,
        'breakdown'        => $breakdown,
    ];
}

/**
 * Create all Q4I Hotel & Short-Let database tables idempotently using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_hotel_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_htl_room_types' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_htl_room_types` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(140) NOT NULL,
            `slug` varchar(160) NOT NULL,
            `description` text,
            `base_rate` decimal(15,2) NOT NULL DEFAULT '35000.00',
            `weekend_rate` decimal(15,2) DEFAULT NULL,
            `cleaning_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `caution_deposit` decimal(15,2) NOT NULL DEFAULT '0.00',
            `max_guests` int NOT NULL DEFAULT '2',
            `amenities_json` text,
            `image` varchar(255) DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_htl_rooms' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_htl_rooms` (
            `id` int NOT NULL AUTO_INCREMENT,
            `room_type_id` int NOT NULL,
            `room_number` varchar(40) NOT NULL,
            `floor_label` varchar(60) DEFAULT '1st Floor',
            `wifi_ssid` varchar(100) DEFAULT NULL,
            `wifi_password` varchar(100) DEFAULT NULL,
            `door_code` varchar(60) DEFAULT NULL,
            `occupancy_status` varchar(30) NOT NULL DEFAULT 'available',
            `housekeeping_status` varchar(30) NOT NULL DEFAULT 'clean',
            `notes` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `room_number` (`room_number`),
            KEY `room_type_id` (`room_type_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_htl_reservations' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_htl_reservations` (
            `id` int NOT NULL AUTO_INCREMENT,
            `res_code` varchar(40) NOT NULL,
            `res_token` varchar(64) NOT NULL,
            `room_type_id` int NOT NULL,
            `room_id` int NOT NULL DEFAULT '0',
            `clientid` int NOT NULL DEFAULT '0',
            `booking_source` varchar(40) NOT NULL DEFAULT 'front_desk',
            `guest_name` varchar(160) NOT NULL,
            `guest_phone` varchar(60) DEFAULT NULL,
            `guest_email` varchar(160) DEFAULT NULL,
            `guest_id_type` varchar(40) DEFAULT NULL,
            `guest_id_number` varchar(100) DEFAULT NULL,
            `guest_id_image` varchar(255) DEFAULT NULL,
            `adults` int NOT NULL DEFAULT '1',
            `children` int NOT NULL DEFAULT '0',
            `check_in_date` date NOT NULL,
            `check_out_date` date NOT NULL,
            `nights` int NOT NULL DEFAULT '1',
            `nightly_rate_avg` decimal(15,2) NOT NULL DEFAULT '0.00',
            `room_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `cleaning_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `caution_deposit` decimal(15,2) NOT NULL DEFAULT '0.00',
            `caution_status` varchar(30) NOT NULL DEFAULT 'none',
            `extras_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `vat_percent` decimal(6,2) NOT NULL DEFAULT '7.50',
            `vat_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `total_bill` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `status` varchar(30) NOT NULL DEFAULT 'confirmed',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `special_requests` text,
            `actual_checked_in_at` datetime DEFAULT NULL,
            `actual_checked_out_at` datetime DEFAULT NULL,
            `created_by` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `res_code` (`res_code`),
            UNIQUE KEY `res_token` (`res_token`),
            KEY `room_id` (`room_id`),
            KEY `status` (`status`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`),
            KEY `dates` (`check_in_date`, `check_out_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_htl_folio_items' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_htl_folio_items` (
            `id` int NOT NULL AUTO_INCREMENT,
            `reservation_id` int NOT NULL,
            `charge_type` varchar(40) NOT NULL,
            `source_ref` varchar(80) DEFAULT NULL,
            `description` varchar(220) NOT NULL,
            `qty` decimal(10,2) NOT NULL DEFAULT '1.00',
            `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `line_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `charge_date` date NOT NULL,
            `posted_by` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `reservation_id` (`reservation_id`),
            KEY `source_ref` (`source_ref`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_htl_payments' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_htl_payments` (
            `id` int NOT NULL AUTO_INCREMENT,
            `reservation_id` int NOT NULL,
            `payment_type` varchar(30) NOT NULL DEFAULT 'folio_payment',
            `payment_method` varchar(50) NOT NULL,
            `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `reference` varchar(120) DEFAULT NULL,
            `perfex_payment_id` int NOT NULL DEFAULT '0',
            `recorded_by` int NOT NULL DEFAULT '0',
            `note` varchar(255) DEFAULT NULL,
            `paid_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `reservation_id` (`reservation_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_htl_housekeeping_logs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_htl_housekeeping_logs` (
            `id` int NOT NULL AUTO_INCREMENT,
            `room_id` int NOT NULL,
            `task_type` varchar(40) NOT NULL DEFAULT 'turnover',
            `status` varchar(30) NOT NULL DEFAULT 'pending',
            `assigned_staff_name` varchar(120) DEFAULT NULL,
            `notes` varchar(255) DEFAULT NULL,
            `completed_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `room_id` (`room_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_hotel_db_version', Q4I_HOTEL_DB_VERSION);
}

/**
 * Idempotently seed starter options, room tiers, and sample rooms/short-let unit.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_hotel_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaults = [
        'q4i_htl_active_preset'           => 'boutique_hotel',
        'q4i_htl_property_mode'           => 'hotel',
        'q4i_htl_enable_housekeeping'     => '1',
        'q4i_htl_enable_folio_bridge'     => '1',
        'q4i_htl_enable_public_booking'   => '1',
        'q4i_htl_require_caution_deposit' => '0',
        'q4i_htl_default_caution_deposit' => '0',
        'q4i_htl_default_cleaning_fee'    => '0',
        'q4i_htl_weekend_multiplier_pct'  => '10',
        'q4i_htl_vat_pct'                 => '7.5',
        'q4i_htl_check_in_time'           => '14:00',
        'q4i_htl_check_out_time'          => '12:00',
        'q4i_htl_onboarding_done'         => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }

    $now = date('Y-m-d H:i:s');
    if ($CI->db->count_all_results($p . 'q4i_htl_room_types') === 0) {
        $types = [
            [
                'name'            => 'Standard Executive Room',
                'slug'            => 'standard-executive',
                'description'     => 'En-suite king room with workspace desk, high-speed Wi-Fi, 24/7 power, and smart TV.',
                'base_rate'       => 45000.00,
                'weekend_rate'    => 52000.00,
                'cleaning_fee'    => 0.00,
                'caution_deposit' => 0.00,
                'max_guests'      => 2,
                'amenities_json'  => json_encode(['King Bed', 'Free Wi-Fi', '24/7 Power', 'Breakfast Option', 'Smart TV']),
            ],
            [
                'name'            => 'Luxury Short-Let Suite',
                'slug'            => 'luxury-short-let-suite',
                'description'     => 'Private serviced suite with full kitchen, living lounge, smart-lock entry, and pool access.',
                'base_rate'       => 85000.00,
                'weekend_rate'    => 100000.00,
                'cleaning_fee'    => 15000.00,
                'caution_deposit' => 50000.00,
                'max_guests'      => 4,
                'amenities_json'  => json_encode(['Full Kitchen', 'Living Room', 'Smart Lock', '24/7 Power', 'Pool Access']),
            ],
        ];
        $typeIds = [];
        foreach ($types as $tp) {
            $tp['is_active']  = 1;
            $tp['created_at'] = $now;
            $CI->db->insert($p . 'q4i_htl_room_types', $tp);
            $typeIds[$tp['slug']] = (int) $CI->db->insert_id();
        }

        $rooms = [
            ['room_type_id' => $typeIds['standard-executive'],    'room_number' => '101',   'floor_label' => '1st Floor', 'wifi_ssid' => 'Q4I-Guest-WiFi', 'wifi_password' => 'Welcome101', 'door_code' => '4501#'],
            ['room_type_id' => $typeIds['standard-executive'],    'room_number' => '102',   'floor_label' => '1st Floor', 'wifi_ssid' => 'Q4I-Guest-WiFi', 'wifi_password' => 'Welcome102', 'door_code' => '4502#'],
            ['room_type_id' => $typeIds['luxury-short-let-suite'],'room_number' => 'APT-A', 'floor_label' => 'Penthouse', 'wifi_ssid' => 'Q4I-Penthouse',  'wifi_password' => 'SuiteVip99', 'door_code' => '8891#'],
        ];
        foreach ($rooms as $rm) {
            $rm['occupancy_status']    = 'available';
            $rm['housekeeping_status'] = 'clean';
            $rm['created_at']          = $now;
            $CI->db->insert($p . 'q4i_htl_rooms', $rm);
        }
    }
}

function q4i_hotel_restaurant_available()
{
    $CI = &get_instance();
    return $CI->db->table_exists(db_prefix() . 'q4i_rest_orders');
}

function q4i_hotel_lounge_available()
{
    $CI = &get_instance();
    return $CI->db->table_exists(db_prefix() . 'q4i_lng_tabs');
}

function q4i_hotel_upload_path($subdir = 'rooms')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'rooms';
    $defaultPath = FCPATH . 'uploads/q4i_hotel/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_hotel_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_hotel_upload_url($filename, $subdir = 'rooms')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_hotel_upload_path($subdir);
    $rel  = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_hotel_render_qr_svg($url, $size = 4)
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

function q4i_hotel_money($amount)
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
