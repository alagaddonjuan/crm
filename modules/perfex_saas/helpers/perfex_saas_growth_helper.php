<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ensure all Q4I SaaS Growth Toolkit database tables and default options exist.
 *
 * @return void
 */
function perfex_saas_growth_ensure_tables()
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $CI      = &get_instance();
    $charset = $CI->db->char_set ?: 'utf8mb4';

    $couponsTable     = perfex_saas_table('coupons');
    $redemptionsTable = perfex_saas_table('coupon_redemptions');
    $affiliatesTable  = perfex_saas_table('affiliates');
    $referralsTable   = perfex_saas_table('affiliate_referrals');
    $commissionsTable = perfex_saas_table('affiliate_commissions');
    $payoutsTable     = perfex_saas_table('affiliate_payouts');

    if (!$CI->db->table_exists($couponsTable)) {
        $CI->db->query("CREATE TABLE IF NOT EXISTS `$couponsTable` (
            `id` int NOT NULL AUTO_INCREMENT,
            `code` varchar(64) NOT NULL,
            `discount_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
            `discount_value` decimal(10,2) NOT NULL DEFAULT '0.00',
            `duration` enum('once','recurring') NOT NULL DEFAULT 'once',
            `max_uses` int NOT NULL DEFAULT '0',
            `used_count` int NOT NULL DEFAULT '0',
            `package_ids` text,
            `expires_at` date DEFAULT NULL,
            `status` tinyint(1) NOT NULL DEFAULT '1',
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `q4i_coupon_code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset;");
    }

    if (!$CI->db->table_exists($redemptionsTable)) {
        $CI->db->query("CREATE TABLE IF NOT EXISTS `$redemptionsTable` (
            `id` int NOT NULL AUTO_INCREMENT,
            `coupon_id` int NOT NULL,
            `clientid` int NOT NULL,
            `invoice_id` int NOT NULL,
            `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
            `is_recurring` tinyint(1) NOT NULL DEFAULT '0',
            `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `q4i_coupon_invoice` (`coupon_id`, `invoice_id`),
            KEY `idx_redemption_client` (`clientid`),
            KEY `idx_redemption_invoice` (`invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset;");
    }

    if (!$CI->db->table_exists($affiliatesTable)) {
        $CI->db->query("CREATE TABLE IF NOT EXISTS `$affiliatesTable` (
            `id` int NOT NULL AUTO_INCREMENT,
            `clientid` int NOT NULL,
            `referral_code` varchar(32) NOT NULL,
            `commission_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
            `commission_rate` decimal(10,2) NOT NULL DEFAULT '20.00',
            `balance` decimal(12,2) NOT NULL DEFAULT '0.00',
            `total_earned` decimal(12,2) NOT NULL DEFAULT '0.00',
            `total_withdrawn` decimal(12,2) NOT NULL DEFAULT '0.00',
            `bank_name` varchar(120) DEFAULT NULL,
            `account_number` varchar(30) DEFAULT NULL,
            `account_name` varchar(150) DEFAULT NULL,
            `status` tinyint(1) NOT NULL DEFAULT '1',
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `q4i_aff_client` (`clientid`),
            UNIQUE KEY `q4i_aff_code` (`referral_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset;");
    }

    if (!$CI->db->table_exists($referralsTable)) {
        $CI->db->query("CREATE TABLE IF NOT EXISTS `$referralsTable` (
            `id` int NOT NULL AUTO_INCREMENT,
            `affiliate_id` int NOT NULL,
            `referred_clientid` int NOT NULL,
            `referral_code` varchar(32) NOT NULL,
            `status` enum('pending','converted') NOT NULL DEFAULT 'pending',
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `q4i_referred_client` (`referred_clientid`),
            KEY `idx_aff_ref` (`affiliate_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset;");
    }

    if (!$CI->db->table_exists($commissionsTable)) {
        $CI->db->query("CREATE TABLE IF NOT EXISTS `$commissionsTable` (
            `id` int NOT NULL AUTO_INCREMENT,
            `affiliate_id` int NOT NULL,
            `referred_clientid` int NOT NULL,
            `invoice_id` int NOT NULL,
            `invoice_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
            `commission_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
            `status` enum('approved','reversed') NOT NULL DEFAULT 'approved',
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `q4i_aff_invoice_comm` (`affiliate_id`, `invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset;");
    }

    if (!$CI->db->table_exists($payoutsTable)) {
        $CI->db->query("CREATE TABLE IF NOT EXISTS `$payoutsTable` (
            `id` int NOT NULL AUTO_INCREMENT,
            `affiliate_id` int NOT NULL,
            `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
            `payout_method` enum('invoice_credit','bank_transfer') NOT NULL DEFAULT 'bank_transfer',
            `bank_details` text,
            `status` enum('pending','approved','declined') NOT NULL DEFAULT 'pending',
            `admin_note` text,
            `requested_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `processed_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_payout_aff` (`affiliate_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset;");
    }

    $defaultOptions = [
        'q4i_saas_affiliate_enabled'         => '1',
        'q4i_saas_affiliate_commission_type' => 'percent',
        'q4i_saas_affiliate_commission_rate' => '20',
        'q4i_saas_affiliate_recurring'       => '1',
        'q4i_saas_affiliate_min_payout'      => '5000',
        'q4i_saas_affiliate_auto_apply'      => '0',
        'q4i_saas_onboarding_enabled'        => '1',
    ];

    foreach ($defaultOptions as $opt => $val) {
        if (get_option($opt) === '' || get_option($opt) === false) {
            add_option($opt, $val);
        }
    }
}

/**
 * Persist ?ref=CODE and ?coupon=CODE query parameters into session/cookie during visitor browsing.
 *
 * @return void
 */
function perfex_saas_growth_capture_tracking_params()
{
    $CI = &get_instance();
    if (!isset($CI->input, $CI->session)) {
        return;
    }

    $ref = trim((string) $CI->input->get('ref', true));
    if ($ref !== '' && preg_match('/^[A-Za-z0-9_-]{3,32}$/', $ref)) {
        $refUpper = strtoupper($ref);
        $CI->session->set_userdata('q4i_saas_ref_code', $refUpper);
        if (!headers_sent()) {
            setcookie('q4i_saas_ref', $refUpper, time() + (86400 * 30), '/', '', is_https(), true);
        }
    }

    $coupon = trim((string) $CI->input->get('coupon', true));
    if ($coupon !== '' && preg_match('/^[A-Za-z0-9_-]{2,64}$/', $coupon)) {
        $CI->session->set_userdata('q4i_saas_coupon_code', strtoupper($coupon));
    }
}

/**
 * Retrieve captured referral code from session or cookie.
 *
 * @return string
 */
function perfex_saas_growth_get_captured_referral_code(): string
{
    $CI   = &get_instance();
    $code = isset($CI->session) ? (string) $CI->session->userdata('q4i_saas_ref_code') : '';
    if ($code === '' && isset($_COOKIE['q4i_saas_ref'])) {
        $code = trim((string) $_COOKIE['q4i_saas_ref']);
    }

    return preg_match('/^[A-Za-z0-9_-]{3,32}$/', $code) ? strtoupper($code) : '';
}

/**
 * Normalize a package price to its monthly recurring equivalent (MRR).
 *
 * @param float $price
 * @param mixed $recurring
 * @param string $customType
 * @param mixed $repeatEveryCustom
 * @param bool $isLifetime
 * @return float
 */
function perfex_saas_growth_normalize_monthly_amount(
    float $price,
    $recurring,
    string $customType = 'month',
    $repeatEveryCustom = 1,
    bool $isLifetime = false
): float {
    if ($price <= 0 || $isLifetime) {
        return 0.0;
    }

    if ((string) $recurring === 'custom') {
        $every = max(1, (int) $repeatEveryCustom);
        switch (strtolower(trim($customType))) {
            case 'day':
                return round(($price * 30) / $every, 2);
            case 'week':
                return round(($price * 4.3333) / $every, 2);
            case 'year':
                return round($price / ($every * 12), 2);
            case 'month':
            default:
                return round($price / $every, 2);
        }
    }

    $months = max(1, (int) $recurring);
    return round($price / $months, 2);
}

/**
 * Check whether an invoice is a Q4I SaaS subscription invoice.
 *
 * @param object|array $invoice
 * @return bool
 */
function perfex_saas_growth_is_saas_invoice($invoice): bool
{
    $col = perfex_saas_column('packageid');
    if (is_array($invoice)) {
        if (!empty($invoice[$col])) {
            return true;
        }
        $parentId = (int) ($invoice['is_recurring_from'] ?? 0);
    } else {
        if (!empty($invoice->{$col})) {
            return true;
        }
        $parentId = (int) ($invoice->is_recurring_from ?? 0);
    }

    if ($parentId > 0) {
        $CI  = &get_instance();
        $row = $CI->db->select($col)
            ->where('id', $parentId)
            ->get(db_prefix() . 'invoices')
            ->row();
        return !empty($row->{$col});
    }

    return false;
}
