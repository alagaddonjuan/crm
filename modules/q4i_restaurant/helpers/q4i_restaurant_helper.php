<?php

defined('BASEPATH') or exit('No direct script access allowed');

defined('Q4I_RESTAURANT_MODULE_NAME') or define('Q4I_RESTAURANT_MODULE_NAME', 'q4i_restaurant');
define('Q4I_RESTAURANT_DB_VERSION', '2.0.0');

/**
 * Available 1-click industry presets covering Counter Fast-Food,
 * Full Dine-In Restaurant, and Restaurant + VIP Lounge Ready.
 *
 * @return array
 */
function q4i_restaurant_presets()
{
    return [
        'counter_fast' => [
            'key'          => 'counter_fast',
            'title'        => _l('q4i_rest_preset_counter_title'),
            'description'  => _l('q4i_rest_preset_counter_desc'),
            'badge'        => 'Fast-Food / Shawarma / Bakery',
            'icon'         => 'fa-bolt',
            'color'        => '#0878F8',
            'settings'     => [
                'q4i_rest_active_preset'     => 'counter_fast',
                'q4i_rest_venue_mode'        => 'counter',
                'q4i_rest_qr_mode'           => 'view_only',
                'q4i_rest_billing_mode'      => 'pos_standalone',
                'q4i_rest_stock_mode'        => 'dish_portion',
                'q4i_rest_qr_require_approval' => '0',
                'q4i_rest_enable_takeaway'   => '1',
                'q4i_rest_enable_split_bill' => '0',
                'q4i_rest_service_charge_pct'=> '0',
            ],
        ],
        'dine_in' => [
            'key'          => 'dine_in',
            'title'        => _l('q4i_rest_preset_dine_in_title'),
            'description'  => _l('q4i_rest_preset_dine_in_desc'),
            'badge'        => 'Most Popular — Bistro / Restaurant',
            'icon'         => 'fa-utensils',
            'color'        => '#10B981',
            'settings'     => [
                'q4i_rest_active_preset'     => 'dine_in',
                'q4i_rest_venue_mode'        => 'dine_in',
                'q4i_rest_qr_mode'           => 'self_order_pay_later',
                'q4i_rest_billing_mode'      => 'invoice_sync',
                'q4i_rest_stock_mode'        => 'dish_portion',
                'q4i_rest_qr_require_approval' => '1',
                'q4i_rest_enable_takeaway'   => '1',
                'q4i_rest_enable_split_bill' => '1',
                'q4i_rest_service_charge_pct'=> '5',
            ],
        ],
        'restaurant_lounge' => [
            'key'          => 'restaurant_lounge',
            'title'        => _l('q4i_rest_preset_lounge_title'),
            'description'  => _l('q4i_rest_preset_lounge_desc'),
            'badge'        => 'Multi-Station + Lounge Ready',
            'icon'         => 'fa-martini-glass-citrus',
            'color'        => '#7C3AED',
            'settings'     => [
                'q4i_rest_active_preset'     => 'restaurant_lounge',
                'q4i_rest_venue_mode'        => 'lounge_ready',
                'q4i_rest_qr_mode'           => 'pay_before_kitchen',
                'q4i_rest_billing_mode'      => 'invoice_sync',
                'q4i_rest_stock_mode'        => 'warehouse_bom',
                'q4i_rest_qr_require_approval' => '0',
                'q4i_rest_enable_takeaway'   => '1',
                'q4i_rest_enable_split_bill' => '1',
                'q4i_rest_service_charge_pct'=> '10',
            ],
        ],
    ];
}

/**
 * Retrieve normalized Q4I Restaurant operating settings.
 *
 * @return array
 */
function q4i_restaurant_get_settings()
{
    return [
        'active_preset'         => get_option('q4i_rest_active_preset') ?: 'dine_in',
        'venue_mode'            => get_option('q4i_rest_venue_mode') ?: 'dine_in',
        'qr_mode'               => get_option('q4i_rest_qr_mode') ?: 'self_order_pay_later',
        'billing_mode'          => get_option('q4i_rest_billing_mode') ?: 'invoice_sync',
        'stock_mode'            => get_option('q4i_rest_stock_mode') ?: 'dish_portion',
        'qr_require_approval'   => get_option('q4i_rest_qr_require_approval') !== '0',
        'enable_takeaway'       => get_option('q4i_rest_enable_takeaway') !== '0',
        'enable_split_bill'     => get_option('q4i_rest_enable_split_bill') !== '0',
        'service_charge_pct'    => (float) (get_option('q4i_rest_service_charge_pct') !== '' ? get_option('q4i_rest_service_charge_pct') : 0),
        'vat_pct'               => (float) (get_option('q4i_rest_vat_pct') !== '' ? get_option('q4i_rest_vat_pct') : 7.5),
        'kds_refresh_seconds'   => max(5, (int) (get_option('q4i_rest_kds_refresh_seconds') ?: 12)),
        'walkin_client_id'      => (int) get_option('q4i_rest_walkin_client_id'),
        'receipt_footer'        => get_option('q4i_rest_receipt_footer') ?: 'Thank you for dining with us!',
        'onboarding_done'       => get_option('q4i_rest_onboarding_done') == '1',
    ];
}

/**
 * Apply one of the 3 named onboarding presets.
 *
 * @param string $presetKey
 * @return bool
 */
function q4i_restaurant_apply_preset($presetKey)
{
    $presets = q4i_restaurant_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }

    foreach ($presets[$presetKey]['settings'] as $optKey => $optVal) {
        update_option($optKey, (string) $optVal);
    }
    update_option('q4i_rest_onboarding_done', '1');

    hooks()->do_action('q4i_restaurant_preset_applied', $presetKey);

    return true;
}

/**
 * Create all Q4I Restaurant database tables idempotently with tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_restaurant_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_rest_zones' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_zones` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `description` varchar(255) DEFAULT NULL,
            `zone_type` varchar(40) NOT NULL DEFAULT 'dining',
            `sort_order` int NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_tables' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_tables` (
            `id` int NOT NULL AUTO_INCREMENT,
            `zone_id` int NOT NULL DEFAULT '0',
            `table_code` varchar(40) NOT NULL,
            `name` varchar(100) NOT NULL,
            `seats` int NOT NULL DEFAULT '4',
            `min_spend` decimal(15,2) NOT NULL DEFAULT '0.00',
            `qr_token` varchar(64) NOT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'available',
            `sort_order` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `qr_token` (`qr_token`),
            KEY `zone_id` (`zone_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_categories' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_categories` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(120) NOT NULL,
            `slug` varchar(140) DEFAULT NULL,
            `description` varchar(255) DEFAULT NULL,
            `default_station` varchar(30) NOT NULL DEFAULT 'kitchen',
            `icon` varchar(60) DEFAULT 'fa-utensils',
            `sort_order` int NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_menu_items' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_menu_items` (
            `id` int NOT NULL AUTO_INCREMENT,
            `category_id` int NOT NULL,
            `name` varchar(160) NOT NULL,
            `sku` varchar(60) DEFAULT NULL,
            `description` text,
            `price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `cost_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `station` varchar(30) NOT NULL DEFAULT 'kitchen',
            `prep_minutes` int NOT NULL DEFAULT '15',
            `track_portion_stock` tinyint(1) NOT NULL DEFAULT '0',
            `portion_stock` int NOT NULL DEFAULT '0',
            `low_stock_threshold` int NOT NULL DEFAULT '5',
            `is_available` tinyint(1) NOT NULL DEFAULT '1',
            `show_on_qr` tinyint(1) NOT NULL DEFAULT '1',
            `is_bottle_eligible` tinyint(1) NOT NULL DEFAULT '0',
            `dietary_tags` varchar(150) DEFAULT NULL,
            `modifiers_json` text,
            `image` varchar(255) DEFAULT NULL,
            `sort_order` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `category_id` (`category_id`),
            KEY `station` (`station`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_recipes' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_recipes` (
            `id` int NOT NULL AUTO_INCREMENT,
            `menu_item_id` int NOT NULL,
            `warehouse_item_id` int NOT NULL,
            `warehouse_id` int NOT NULL DEFAULT '0',
            `qty_per_portion` decimal(15,4) NOT NULL DEFAULT '1.0000',
            `unit_label` varchar(40) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `menu_item_id` (`menu_item_id`),
            KEY `warehouse_item_id` (`warehouse_item_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_orders' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_orders` (
            `id` int NOT NULL AUTO_INCREMENT,
            `order_number` varchar(40) NOT NULL,
            `order_hash` varchar(64) NOT NULL,
            `token_number` int NOT NULL DEFAULT '0',
            `order_type` varchar(30) NOT NULL DEFAULT 'counter',
            `source` varchar(30) NOT NULL DEFAULT 'pos',
            `table_id` int NOT NULL DEFAULT '0',
            `tab_label` varchar(120) DEFAULT NULL,
            `min_spend` decimal(15,2) NOT NULL DEFAULT '0.00',
            `clientid` int NOT NULL DEFAULT '0',
            `staff_id` int NOT NULL DEFAULT '0',
            `customer_name` varchar(150) DEFAULT NULL,
            `customer_phone` varchar(60) DEFAULT NULL,
            `delivery_address` varchar(255) DEFAULT NULL,
            `guest_count` int NOT NULL DEFAULT '1',
            `status` varchar(30) NOT NULL DEFAULT 'queued',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
            `discount_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `service_charge_percent` decimal(6,2) NOT NULL DEFAULT '0.00',
            `service_charge_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `vat_percent` decimal(6,2) NOT NULL DEFAULT '0.00',
            `vat_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `notes` text,
            `kitchen_fired_at` datetime DEFAULT NULL,
            `ready_at` datetime DEFAULT NULL,
            `closed_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `order_number` (`order_number`),
            UNIQUE KEY `order_hash` (`order_hash`),
            KEY `status` (`status`),
            KEY `table_id` (`table_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_order_items' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_order_items` (
            `id` int NOT NULL AUTO_INCREMENT,
            `order_id` int NOT NULL,
            `menu_item_id` int NOT NULL,
            `item_name` varchar(180) NOT NULL,
            `station` varchar(30) NOT NULL DEFAULT 'kitchen',
            `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `qty` int NOT NULL DEFAULT '1',
            `line_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `modifiers_json` text,
            `modifiers_text` varchar(255) DEFAULT NULL,
            `kitchen_note` varchar(255) DEFAULT NULL,
            `kds_status` varchar(30) NOT NULL DEFAULT 'queued',
            `split_group` int NOT NULL DEFAULT '1',
            `stock_deducted` tinyint(1) NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `order_id` (`order_id`),
            KEY `station` (`station`),
            KEY `kds_status` (`kds_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_order_payments' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_order_payments` (
            `id` int NOT NULL AUTO_INCREMENT,
            `order_id` int NOT NULL,
            `split_label` varchar(80) DEFAULT NULL,
            `payment_method` varchar(50) NOT NULL,
            `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `reference` varchar(120) DEFAULT NULL,
            `perfex_payment_id` int NOT NULL DEFAULT '0',
            `recorded_by` int NOT NULL DEFAULT '0',
            `note` varchar(255) DEFAULT NULL,
            `paid_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `order_id` (`order_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_stock_logs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_stock_logs` (
            `id` int NOT NULL AUTO_INCREMENT,
            `order_id` int NOT NULL,
            `order_item_id` int NOT NULL,
            `menu_item_id` int NOT NULL,
            `deduction_type` varchar(30) NOT NULL,
            `warehouse_item_id` int NOT NULL DEFAULT '0',
            `warehouse_id` int NOT NULL DEFAULT '0',
            `qty_deducted` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `notes` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `order_id` (`order_id`),
            KEY `menu_item_id` (`menu_item_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_branches' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_branches` (
            `id` int NOT NULL AUTO_INCREMENT,
            `branch_code` varchar(30) NOT NULL,
            `name` varchar(120) NOT NULL,
            `is_hub_strong_room` tinyint(1) NOT NULL DEFAULT '0',
            `warehouse_id` int NOT NULL DEFAULT '0',
            `wip_warehouse_id` int NOT NULL DEFAULT '0',
            `acc_client_id` int NOT NULL DEFAULT '0',
            `address` varchar(255) DEFAULT NULL,
            `allowed_wifi_ips` varchar(255) DEFAULT NULL,
            `latitude` decimal(10,8) DEFAULT NULL,
            `longitude` decimal(11,8) DEFAULT NULL,
            `geofence_meters` int NOT NULL DEFAULT '150',
            `consumption_tax_pct` decimal(5,2) NOT NULL DEFAULT '0.00',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_branch_code` (`branch_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_units' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_units` (
            `id` int NOT NULL AUTO_INCREMENT,
            `commodity_id` int NOT NULL,
            `buying_unit_name` varchar(40) NOT NULL DEFAULT '50kg Bag',
            `counting_unit_name` varchar(40) NOT NULL DEFAULT 'Bag',
            `recipe_unit_name` varchar(40) NOT NULL DEFAULT 'Grams',
            `buy_to_recipe_factor` decimal(16,4) NOT NULL DEFAULT '50000.0000',
            `count_to_recipe_factor` decimal(16,4) NOT NULL DEFAULT '50000.0000',
            `agreed_vendor_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_commodity` (`commodity_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_procure' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_procure` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `batch_code` varchar(40) NOT NULL,
            `branch_id` int NOT NULL,
            `commodity_id` int NOT NULL,
            `vendor_name` varchar(160) DEFAULT NULL,
            `step_stage` varchar(30) NOT NULL DEFAULT 'requested',
            `urgency` varchar(20) NOT NULL DEFAULT 'normal',
            `purpose` varchar(255) DEFAULT NULL,
            `ordered_qty` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `blind_received_qty` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `unit_cost` decimal(15,2) NOT NULL DEFAULT '0.00',
            `raw_weight_kg` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `usable_yield_kg` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `waste_loss_kg` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `yield_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
            `expiry_date` date DEFAULT NULL,
            `requested_by` int NOT NULL DEFAULT '0',
            `approved_by` int NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_batch_code` (`batch_code`),
            KEY `idx_stage` (`step_stage`, `expiry_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_transfers' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_transfers` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `waybill_no` varchar(40) NOT NULL,
            `from_branch_id` int NOT NULL,
            `to_branch_id` int NOT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'requested',
            `transfer_value` decimal(15,2) NOT NULL DEFAULT '0.00',
            `gl_journal_id` bigint NOT NULL DEFAULT '0',
            `requested_by` int NOT NULL DEFAULT '0',
            `approved_by` int NOT NULL DEFAULT '0',
            `issued_by` int NOT NULL DEFAULT '0',
            `received_by` int NOT NULL DEFAULT '0',
            `issued_at` datetime DEFAULT NULL,
            `received_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_waybill` (`waybill_no`),
            KEY `idx_branches_status` (`to_branch_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_xfer_items' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_xfer_items` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `transfer_id` bigint NOT NULL,
            `commodity_id` int NOT NULL,
            `unit_cost` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `qty_requested` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `qty_approved` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `qty_issued` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `qty_received` decimal(15,4) NOT NULL DEFAULT '0.0000',
            `transit_loss_qty` decimal(15,4) NOT NULL DEFAULT '0.0000',
            PRIMARY KEY (`id`),
            KEY `idx_transfer` (`transfer_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_petty_wlt' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_petty_wlt` (
            `id` int NOT NULL AUTO_INCREMENT,
            `branch_id` int NOT NULL,
            `float_limit` decimal(15,2) NOT NULL DEFAULT '200000.00',
            `current_balance` decimal(15,2) NOT NULL DEFAULT '200000.00',
            `low_threshold` decimal(15,2) NOT NULL DEFAULT '20000.00',
            `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_branch_wallet` (`branch_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_petty_req' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_petty_req` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `req_code` varchar(40) NOT NULL,
            `branch_id` int NOT NULL,
            `requester_staff_id` int NOT NULL,
            `category` varchar(80) NOT NULL,
            `purpose` varchar(255) DEFAULT NULL,
            `unit_qty` decimal(12,2) NOT NULL DEFAULT '1.00',
            `requested_amount` decimal(15,2) NOT NULL,
            `is_capex` tinyint(1) NOT NULL DEFAULT '0',
            `required_tier` tinyint NOT NULL DEFAULT '1',
            `status` varchar(30) NOT NULL DEFAULT 'pending_approval',
            `actual_spent` decimal(15,2) NOT NULL DEFAULT '0.00',
            `change_returned` decimal(15,2) NOT NULL DEFAULT '0.00',
            `evidence_file` varchar(255) DEFAULT NULL,
            `ocr_doc_id` bigint NOT NULL DEFAULT '0',
            `waiver_signed_by` int NOT NULL DEFAULT '0',
            `approved_by` int NOT NULL DEFAULT '0',
            `disbursed_by` int NOT NULL DEFAULT '0',
            `closed_by` int NOT NULL DEFAULT '0',
            `gl_journal_id` bigint NOT NULL DEFAULT '0',
            `anomaly_note` varchar(255) DEFAULT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_req_code` (`req_code`),
            KEY `idx_requester_status` (`requester_staff_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_night_aud' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_night_aud` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `audit_date` date NOT NULL,
            `branch_id` int NOT NULL,
            `cashier_staff_id` int NOT NULL,
            `expected_cash` decimal(15,2) NOT NULL DEFAULT '0.00',
            `expected_pos_transfer` decimal(15,2) NOT NULL DEFAULT '0.00',
            `counted_cash` decimal(15,2) NOT NULL DEFAULT '0.00',
            `counted_pos_slips` decimal(15,2) NOT NULL DEFAULT '0.00',
            `cash_variance` decimal(15,2) NOT NULL DEFAULT '0.00',
            `hrp_iou_id` int NOT NULL DEFAULT '0',
            `gl_journal_id` bigint NOT NULL DEFAULT '0',
            `status` varchar(25) NOT NULL DEFAULT 'closed',
            `morning_brief_sent` tinyint(1) NOT NULL DEFAULT '0',
            `notes` text,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_branch_date` (`branch_id`, `audit_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_loans' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_loans` (
            `id` int NOT NULL AUTO_INCREMENT,
            `branch_id` int NOT NULL DEFAULT '0',
            `loan_type` varchar(20) NOT NULL DEFAULT 'bank_loan',
            `lender_or_staff` varchar(160) NOT NULL,
            `staff_id` int NOT NULL DEFAULT '0',
            `principal_amount` decimal(15,2) NOT NULL,
            `interest_rate_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
            `tenor_months` int NOT NULL DEFAULT '12',
            `start_date` date NOT NULL,
            `outstanding_principal` decimal(15,2) NOT NULL,
            `monthly_payment` decimal(15,2) NOT NULL,
            `schedule_json` mediumtext NOT NULL,
            `accrued_months` int NOT NULL DEFAULT '0',
            `status` varchar(20) NOT NULL DEFAULT 'active',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_feedback' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_feedback` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `order_id` bigint NOT NULL,
            `branch_id` int NOT NULL DEFAULT '0',
            `waiter_staff_id` int NOT NULL DEFAULT '0',
            `customer_phone` varchar(60) DEFAULT NULL,
            `rating_food` tinyint NOT NULL,
            `rating_service` tinyint NOT NULL,
            `rating_ambience` tinyint NOT NULL,
            `avg_rating` decimal(3,2) NOT NULL,
            `comment` text,
            `sentiment` varchar(20) NOT NULL DEFAULT 'neutral',
            `ticket_status` varchar(25) NOT NULL DEFAULT 'none',
            `reward_coupon_code` varchar(30) DEFAULT NULL,
            `escalated_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_branch_rating` (`branch_id`, `avg_rating`, `ticket_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_vehicles' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_vehicles` (
            `id` int NOT NULL AUTO_INCREMENT,
            `branch_id` int NOT NULL DEFAULT '0',
            `plate_or_code` varchar(50) NOT NULL,
            `fleet_type` varchar(25) NOT NULL DEFAULT 'internal_bike',
            `rider_staff_id` int NOT NULL DEFAULT '0',
            `fuel_and_repair_mtd` decimal(15,2) NOT NULL DEFAULT '0.00',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_dispatch' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_dispatch` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `order_id` bigint NOT NULL,
            `branch_id` int NOT NULL DEFAULT '0',
            `vehicle_id` int NOT NULL DEFAULT '0',
            `rider_staff_id` int NOT NULL DEFAULT '0',
            `delivery_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `cod_expected` decimal(15,2) NOT NULL DEFAULT '0.00',
            `cod_remitted` decimal(15,2) NOT NULL DEFAULT '0.00',
            `cod_status` varchar(25) NOT NULL DEFAULT 'na',
            `settled_by` int NOT NULL DEFAULT '0',
            `dispatched_at` datetime NOT NULL,
            `delivered_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_rider_cod` (`rider_staff_id`, `cod_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_clocks' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_clocks` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `staff_id` int NOT NULL,
            `branch_id` int NOT NULL,
            `attendance_log_id` int NOT NULL DEFAULT '0',
            `photo_path` varchar(255) DEFAULT NULL,
            `wifi_ip` varchar(45) DEFAULT NULL,
            `geofence_ok` tinyint(1) NOT NULL DEFAULT '1',
            `cod_block_checked` tinyint(1) NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_staff_branch` (`staff_id`, `branch_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_rest_hr_strikes' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_rest_hr_strikes` (
            `id` int NOT NULL AUTO_INCREMENT,
            `staff_id` int NOT NULL,
            `branch_id` int NOT NULL DEFAULT '0',
            `record_type` varchar(25) NOT NULL,
            `reason` text NOT NULL,
            `staff_reply` text,
            `deduction_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `hrp_iou_id` int NOT NULL DEFAULT '0',
            `strike_points` tinyint NOT NULL DEFAULT '0',
            `status` varchar(20) NOT NULL DEFAULT 'open',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_staff_type` (`staff_id`, `record_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $tableSuffix => $sql) {
        if (!$CI->db->table_exists($p . $tableSuffix)) {
            $CI->db->query($sql);
        }
    }

    // Light non-breaking extensions to existing q4i_rest_orders & q4i_rest_recipes
    $ordersTbl = $p . 'q4i_rest_orders';
    if ($CI->db->table_exists($ordersTbl)) {
        $ordCols = [
            'branch_id'           => "ADD COLUMN `branch_id` int NOT NULL DEFAULT '1' AFTER `id`",
            'client_order_uuid'   => "ADD COLUMN `client_order_uuid` varchar(64) DEFAULT NULL AFTER `order_hash`",
            'consumption_tax_amt' => "ADD COLUMN `consumption_tax_amt` decimal(15,2) NOT NULL DEFAULT '0.00' AFTER `vat_amount`",
            'is_b2c_retail'       => "ADD COLUMN `is_b2c_retail` tinyint(1) NOT NULL DEFAULT '0' AFTER `source`",
            'void_reason'         => "ADD COLUMN `void_reason` varchar(255) DEFAULT NULL AFTER `notes`",
            'void_approved_by'    => "ADD COLUMN `void_approved_by` int NOT NULL DEFAULT '0' AFTER `void_reason`",
        ];
        foreach ($ordCols as $col => $ddl) {
            if (!$CI->db->field_exists($col, $ordersTbl)) {
                $CI->db->query("ALTER TABLE `{$ordersTbl}` {$ddl}");
            }
        }
    }

    $recTbl = $p . 'q4i_rest_recipes';
    if ($CI->db->table_exists($recTbl)) {
        if (!$CI->db->field_exists('input_unit_id', $recTbl)) {
            $CI->db->query("ALTER TABLE `{$recTbl}` ADD COLUMN `input_unit_id` int NOT NULL DEFAULT '0' AFTER `warehouse_id`");
        }
        if (!$CI->db->field_exists('conversion_factor', $recTbl)) {
            $CI->db->query("ALTER TABLE `{$recTbl}` ADD COLUMN `conversion_factor` decimal(16,4) NOT NULL DEFAULT '1.0000' AFTER `qty_per_portion`");
        }
    }

    update_option('q4i_restaurant_db_version', Q4I_RESTAURANT_DB_VERSION);
}

function q4i_restaurant_ensure_schema($CI = null)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    if ((!$CI || (class_exists('CI_Model', false) && $CI instanceof CI_Model)) && function_exists('get_instance')) {
        $CI = &get_instance();
    }
    $db = null;
    if ($CI && is_object($CI)) {
        if (isset($CI->db) && is_object($CI->db)) {
            $db = $CI->db;
        } elseif (method_exists($CI, '__get')) {
            $db = $CI->db;
        }
    }
    if (!$db) {
        return;
    }
    $checked = true;
    $p = db_prefix();
    if (get_option('q4i_restaurant_db_version') !== Q4I_RESTAURANT_DB_VERSION
        || !$db->table_exists($p . 'q4i_rest_branches')
        || !$db->table_exists($p . 'q4i_rest_categories')
        || !$db->table_exists($p . 'q4i_rest_loans')
        || !$db->table_exists($p . 'q4i_rest_feedback')
        || !$db->table_exists($p . 'q4i_rest_petty_req')
        || ($db->table_exists($p . 'q4i_rest_orders') && !$db->field_exists('consumption_tax_amt', $p . 'q4i_rest_orders'))) {
        q4i_restaurant_install_schema($CI);
        q4i_restaurant_seed_defaults($CI);
    }
}

function q4i_restaurant_resolve_active_branch_id(array $branches = [])
{
    $CI  = &get_instance();
    $req = (int) $CI->input->get('branch_id');
    if ($req > 0 && isset($CI->session)) {
        $CI->session->set_userdata('q4i_rest_active_branch_id', $req);
        return $req;
    }
    $sess = isset($CI->session) ? (int) $CI->session->userdata('q4i_rest_active_branch_id') : 0;
    if ($sess > 0) {
        if (empty($branches)) {
            return $sess;
        }
        foreach ($branches as $b) {
            if ((int) $b->id === $sess) {
                return $sess;
            }
        }
    }
    foreach ($branches as $b) {
        if (empty($b->is_hub_strong_room)) {
            return (int) $b->id;
        }
    }
    return !empty($branches) ? (int) $branches[0]->id : 0;
}

/**
 * Seed default options, starter zones/tables, and Nigerian-friendly starter menu
 * when tables are empty (idempotent).
 *
 * @param object|null $CI
 * @return void
 */
function q4i_restaurant_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaultOptions = [
        'q4i_rest_active_preset'       => 'dine_in',
        'q4i_rest_venue_mode'          => 'dine_in',
        'q4i_rest_qr_mode'             => 'self_order_pay_later',
        'q4i_rest_billing_mode'        => 'invoice_sync',
        'q4i_rest_stock_mode'          => 'dish_portion',
        'q4i_rest_qr_require_approval' => '1',
        'q4i_rest_enable_takeaway'     => '1',
        'q4i_rest_enable_split_bill'   => '1',
        'q4i_rest_service_charge_pct'  => '5',
        'q4i_rest_vat_pct'             => '7.5',
        'q4i_rest_kds_refresh_seconds' => '12',
        'q4i_rest_receipt_footer'      => 'Thank you for dining with us!',
        'q4i_rest_onboarding_done'     => '0',
    ];

    foreach ($defaultOptions as $k => $v) {
        add_option($k, $v);
    }

    $now = date('Y-m-d H:i:s');

    if ($CI->db->count_all_results($p . 'q4i_rest_zones') === 0) {
        $CI->db->insert($p . 'q4i_rest_zones', [
            'name'        => 'Main Dining',
            'description' => 'Primary indoor dining tables',
            'zone_type'   => 'dining',
            'sort_order'  => 1,
            'is_active'   => 1,
            'created_at'  => $now,
        ]);
        $mainZoneId = (int) $CI->db->insert_id();

        $CI->db->insert($p . 'q4i_rest_zones', [
            'name'        => 'VIP Lounge & Patio',
            'description' => 'VIP booths and outdoor terrace tables',
            'zone_type'   => 'vip_lounge',
            'sort_order'  => 2,
            'is_active'   => 1,
            'created_at'  => $now,
        ]);
        $vipZoneId = (int) $CI->db->insert_id();

        $starterTables = [
            ['zone_id' => $mainZoneId, 'table_code' => 'T1', 'name' => 'Table 1', 'seats' => 4, 'min_spend' => 0, 'sort_order' => 1],
            ['zone_id' => $mainZoneId, 'table_code' => 'T2', 'name' => 'Table 2', 'seats' => 4, 'min_spend' => 0, 'sort_order' => 2],
            ['zone_id' => $mainZoneId, 'table_code' => 'T3', 'name' => 'Table 3', 'seats' => 6, 'min_spend' => 0, 'sort_order' => 3],
            ['zone_id' => $vipZoneId,  'table_code' => 'VIP1', 'name' => 'VIP Booth 1', 'seats' => 8, 'min_spend' => 100000, 'sort_order' => 4],
        ];
        foreach ($starterTables as $tbl) {
            $tbl['qr_token'] = strtolower($tbl['table_code']) . '-' . bin2hex(random_bytes(4));
            $tbl['status'] = 'available';
            $tbl['created_at'] = $now;
            $CI->db->insert($p . 'q4i_rest_tables', $tbl);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_rest_categories') === 0) {
        $cats = [
            ['name' => 'Main Kitchen', 'slug' => 'main-kitchen', 'default_station' => 'kitchen', 'icon' => 'fa-utensils', 'sort_order' => 1],
            ['name' => 'Grill & Suya', 'slug' => 'grill-suya', 'default_station' => 'grill', 'icon' => 'fa-fire', 'sort_order' => 2],
            ['name' => 'Drinks & Bar', 'slug' => 'drinks-bar', 'default_station' => 'bar', 'icon' => 'fa-martini-glass-citrus', 'sort_order' => 3],
        ];
        $catIds = [];
        foreach ($cats as $c) {
            $c['is_active'] = 1;
            $CI->db->insert($p . 'q4i_rest_categories', $c);
            $catIds[$c['slug']] = (int) $CI->db->insert_id();
        }

        $sampleItems = [
            [
                'category_id'    => $catIds['main-kitchen'],
                'name'           => 'Smoky Party Jollof & Grilled Chicken',
                'sku'            => 'Q4R-JOL-01',
                'description'    => 'Classic firewood smoky Jollof rice with spiced quarter chicken and fried plantain.',
                'price'          => 8500.00,
                'cost_price'     => 4200.00,
                'station'        => 'kitchen',
                'prep_minutes'   => 18,
                'dietary_tags'   => 'Signature, Spicy',
                'modifiers_json' => json_encode([
                    ['name' => 'Spice Level', 'options' => [['label' => 'Mild', 'price' => 0], ['label' => 'Hot', 'price' => 0]]],
                    ['name' => 'Add-On', 'options' => [['label' => 'Extra Plantain', 'price' => 1500], ['label' => 'Coleslaw', 'price' => 1000]]],
                ]),
                'sort_order'     => 1,
            ],
            [
                'category_id'    => $catIds['grill-suya'],
                'name'           => 'Peppered Croaker & Yam Fries',
                'sku'            => 'Q4R-GRL-01',
                'description'    => 'Charcoal-grilled whole croaker glazed in house pepper sauce with crispy yam chips.',
                'price'          => 16500.00,
                'cost_price'     => 9000.00,
                'station'        => 'grill',
                'prep_minutes'   => 25,
                'dietary_tags'   => 'Fresh Grill',
                'modifiers_json' => null,
                'sort_order'     => 2,
            ],
            [
                'category_id'    => $catIds['drinks-bar'],
                'name'           => 'Chapman Classic Pitcher',
                'sku'            => 'Q4R-BAR-01',
                'description'    => 'Chilled citrus Chapman garnished with cucumber and fresh orange.',
                'price'          => 4500.00,
                'cost_price'     => 1600.00,
                'station'        => 'bar',
                'prep_minutes'   => 5,
                'is_bottle_eligible' => 1,
                'dietary_tags'   => 'Non-Alcoholic',
                'modifiers_json' => null,
                'sort_order'     => 3,
            ],
        ];
        foreach ($sampleItems as $item) {
            $item['is_available'] = 1;
            $item['show_on_qr'] = 1;
            $item['created_at'] = $now;
            $CI->db->insert($p . 'q4i_rest_menu_items', $item);
        }
    }

    // Seed unlimited branch structure with 1 Hub (Strong Room) + 1 Main Branch if empty
    if ($CI->db->table_exists($p . 'q4i_rest_branches') && $CI->db->count_all_results($p . 'q4i_rest_branches') === 0) {
        $starterBranches = [
            ['branch_code' => 'STRONG_ROOM', 'name' => 'Central Strong Room (Hub)', 'is_hub_strong_room' => 1, 'consumption_tax_pct' => 0.00],
            ['branch_code' => 'MAIN_BRANCH', 'name' => 'Flagship Dining Branch', 'is_hub_strong_room' => 0, 'consumption_tax_pct' => 5.00],
        ];
        foreach ($starterBranches as $br) {
            $br['is_active']  = 1;
            $br['created_at'] = $now;
            $CI->db->insert($p . 'q4i_rest_branches', $br);
            $bid = (int) $CI->db->insert_id();
            if ($bid > 0 && $CI->db->table_exists($p . 'q4i_rest_petty_wlt')) {
                $CI->db->insert($p . 'q4i_rest_petty_wlt', [
                    'branch_id'       => $bid,
                    'float_limit'     => 200000.00,
                    'current_balance' => 200000.00,
                    'low_threshold'   => 20000.00,
                    'updated_at'      => $now,
                ]);
            }
        }
    }
}

/**
 * Pure calculation helper shared by POS, QR menu checkout, and invoice sync.
 *
 * @param array $lines Array of ['unit_price' => float, 'qty' => int]
 * @param float $discountAmount
 * @param float $serviceChargePct
 * @param float $vatPct
 * @return array
 */
function q4i_restaurant_calculate_totals(array $lines, $discountAmount = 0.0, $serviceChargePct = 0.0, $vatPct = 0.0, $consumptionTaxPct = 0.0)
{
    $subtotal = 0.0;
    foreach ($lines as $line) {
        $unit = max(0.0, (float) ($line['unit_price'] ?? 0));
        $qty  = max(1, (int) ($line['qty'] ?? 1));
        $subtotal += round($unit * $qty, 2);
    }

    $discount = min($subtotal, max(0.0, round((float) $discountAmount, 2)));
    $netAfterDiscount = max(0.0, round($subtotal - $discount, 2));

    $scPct = max(0.0, (float) $serviceChargePct);
    $scAmount = round($netAfterDiscount * ($scPct / 100), 2);

    $vatPercent = max(0.0, (float) $vatPct);
    $vatAmount = round($netAfterDiscount * ($vatPercent / 100), 2);

    $consPct = max(0.0, (float) $consumptionTaxPct);
    $consAmt = round($netAfterDiscount * ($consPct / 100), 2);

    $total = round($netAfterDiscount + $scAmount + $vatAmount + $consAmt, 2);

    return [
        'subtotal'              => $subtotal,
        'discount_amount'       => $discount,
        'service_charge_percent'=> $scPct,
        'service_charge_amount' => $scAmount,
        'vat_percent'           => $vatPercent,
        'vat_amount'            => $vatAmount,
        'consumption_tax_amt'   => $consAmt,
        'total'                 => $total,
    ];
}

/**
 * Resolve tenant-safe upload path (integrates with perfex_saas get_upload_path_by_type filter).
 *
 * @param string $subdir
 * @return string
 */
function q4i_restaurant_upload_path($subdir = 'menu')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'menu';
    $defaultPath = FCPATH . 'uploads/q4i_restaurant/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_restaurant_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

/**
 * Resolve public URL for an uploaded dish image (SaaS tenant upload path aware).
 *
 * @param string $filename
 * @param string $subdir
 * @return string
 */
function q4i_restaurant_upload_url($filename, $subdir = 'menu')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_restaurant_upload_path($subdir);
    $rel = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    $rel = ltrim($rel, '/');
    return base_url($rel . ltrim((string) $filename, '/'));
}

/**
 * Generate offline SVG QR code markup via Perfex's built-in TCPDF 2D barcode class.
 *
 * @param string $url
 * @param int $size
 * @return string
 */
function q4i_restaurant_render_qr_svg($url, $size = 4)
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

/**
 * Format currency using active Perfex base currency safely in admin and public menu contexts.
 *
 * @param float|int|string $amount
 * @return string
 */
function q4i_restaurant_money($amount)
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

/**
 * Check if active Q4I Warehouse module tables exist on the current tenant DB.
 *
 * @return bool
 */
function q4i_restaurant_warehouse_available()
{
    $CI = &get_instance();
    $p = db_prefix();
    return $CI->db->table_exists($p . 'items') && $CI->db->table_exists($p . 'inventory_manage');
}
