<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_DEVAGENCY_DB_VERSION', '1.0.0');

/**
 * 3-Mode Web Developers & Digital Agencies Onboarding Presets.
 *
 * @return array
 */
function q4i_devagency_presets()
{
    return [
        'freelance_web_studio' => [
            'key'         => 'freelance_web_studio',
            'title'       => _l('q4i_dev_preset_solo_title'),
            'description' => _l('q4i_dev_preset_solo_desc'),
            'badge'       => 'Freelance Dev / Web Designer',
            'color'       => '#0EA5E9',
            'settings'    => [
                'q4i_dev_active_preset'     => 'freelance_web_studio',
                'q4i_dev_practice_mode'     => 'freelance',
                'q4i_dev_enable_retainers'  => '0',
                'q4i_dev_enable_change_req' => '1',
                'q4i_dev_enable_uat_portal' => '1',
                'q4i_dev_enable_vault'      => '1',
            ],
        ],
        'retainer_web_agency' => [
            'key'         => 'retainer_web_agency',
            'title'       => _l('q4i_dev_preset_retainer_title'),
            'description' => _l('q4i_dev_preset_retainer_desc'),
            'badge'       => 'Most Popular — Agency + Care Plans',
            'color'       => '#6366F1',
            'settings'    => [
                'q4i_dev_active_preset'     => 'retainer_web_agency',
                'q4i_dev_practice_mode'     => 'agency',
                'q4i_dev_enable_retainers'  => '1',
                'q4i_dev_enable_change_req' => '1',
                'q4i_dev_enable_uat_portal' => '1',
                'q4i_dev_enable_vault'      => '1',
            ],
        ],
        'full_software_house' => [
            'key'         => 'full_software_house',
            'title'       => _l('q4i_dev_preset_studio_title'),
            'description' => _l('q4i_dev_preset_studio_desc'),
            'badge'       => 'Full Software Studio + UAT + Retainers',
            'color'       => '#10B981',
            'settings'    => [
                'q4i_dev_active_preset'     => 'full_software_house',
                'q4i_dev_practice_mode'     => 'studio',
                'q4i_dev_enable_retainers'  => '1',
                'q4i_dev_enable_change_req' => '1',
                'q4i_dev_enable_uat_portal' => '1',
                'q4i_dev_enable_vault'      => '1',
            ],
        ],
    ];
}

function q4i_devagency_get_settings()
{
    return [
        'active_preset'     => get_option('q4i_dev_active_preset') ?: 'retainer_web_agency',
        'practice_mode'     => get_option('q4i_dev_practice_mode') ?: 'agency',
        'enable_retainers'  => get_option('q4i_dev_enable_retainers') !== '0',
        'enable_change_req' => get_option('q4i_dev_enable_change_req') !== '0',
        'enable_uat_portal' => get_option('q4i_dev_enable_uat_portal') !== '0',
        'enable_vault'      => get_option('q4i_dev_enable_vault') !== '0',
        'onboarding_done'   => get_option('q4i_dev_onboarding_done') == '1',
    ];
}

function q4i_devagency_apply_preset($presetKey)
{
    $presets = q4i_devagency_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_dev_onboarding_done', '1');
    hooks()->do_action('q4i_devagency_preset_applied', $presetKey);
    return true;
}

/**
 * Derive domain/hosting/SSL expiry health status cleanly.
 *
 * @param string      $expiryDate Y-m-d
 * @param string|null $referenceDate Y-m-d override for deterministic tests
 * @return array
 */
function q4i_devagency_compute_expiry_status($expiryDate, $referenceDate = null)
{
    $refTs = $referenceDate ? strtotime($referenceDate . ' 00:00:00') : strtotime(date('Y-m-d') . ' 00:00:00');
    $expTs = strtotime(substr((string) $expiryDate, 0, 10) . ' 00:00:00');
    if ($expTs === false) {
        return ['days_remaining' => 0, 'bucket' => 'unknown'];
    }
    $days = (int) floor(($expTs - $refTs) / 86400);
    if ($days < 0) {
        $bucket = 'expired';
    } elseif ($days <= 30) {
        $bucket = 'expiring_30d';
    } elseif ($days <= 60) {
        $bucket = 'expiring_60d';
    } else {
        $bucket = 'healthy';
    }
    return ['days_remaining' => $days, 'bucket' => $bucket];
}

/**
 * Pure retainer usage & overage calculation.
 *
 * @param float $includedHours
 * @param float $hoursUsed
 * @param float $overageRate
 * @return array
 */
function q4i_devagency_compute_retainer_usage($includedHours, $hoursUsed, $overageRate = 0.0)
{
    $inc   = max(0.0, round((float) $includedHours, 2));
    $used  = max(0.0, round((float) $hoursUsed, 2));
    $rate  = max(0.0, round((float) $overageRate, 2));

    $remaining = max(0.0, round($inc - $used, 2));
    $overage   = max(0.0, round($used - $inc, 2));
    $overAmt   = round($overage * $rate, 2);

    return [
        'included_hours'  => $inc,
        'hours_used'      => $used,
        'hours_remaining' => $remaining,
        'overage_hours'   => $overage,
        'overage_amount'  => $overAmt,
    ];
}

/**
 * AES-256-CBC secret encryption for the Agency Credential Vault.
 *
 * @param string $plaintext
 * @return string base64(iv . ciphertext)
 */
function q4i_devagency_encrypt_secret($plaintext)
{
    $plaintext = (string) $plaintext;
    if ($plaintext === '') {
        return '';
    }
    $secret = defined('APP_ENC_KEY') && APP_ENC_KEY ? APP_ENC_KEY : ('q4i_vault_' . db_prefix());
    $key    = hash('sha256', $secret, true);
    $ivLen  = openssl_cipher_iv_length('AES-256-CBC');
    $iv     = random_bytes($ivLen);
    $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return 'v1:' . base64_encode($iv . $cipher);
}

/**
 * AES-256-CBC secret decryption for the Agency Credential Vault.
 *
 * @param string $payload
 * @return string
 */
function q4i_devagency_decrypt_secret($payload)
{
    $payload = (string) $payload;
    if ($payload === '' || strpos($payload, 'v1:') !== 0) {
        return $payload;
    }
    $raw = base64_decode(substr($payload, 3), true);
    if ($raw === false) {
        return '';
    }
    $secret = defined('APP_ENC_KEY') && APP_ENC_KEY ? APP_ENC_KEY : ('q4i_vault_' . db_prefix());
    $key    = hash('sha256', $secret, true);
    $ivLen  = openssl_cipher_iv_length('AES-256-CBC');
    if (strlen($raw) <= $ivLen) {
        return '';
    }
    $iv     = substr($raw, 0, $ivLen);
    $cipher = substr($raw, $ivLen);
    $plain  = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $plain !== false ? $plain : '';
}

/**
 * Idempotently create all Q4I Web & Dev Agency tables using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_devagency_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_dev_clients' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_clients` (
            `id` int NOT NULL AUTO_INCREMENT,
            `account_code` varchar(40) NOT NULL,
            `clientid` int NOT NULL DEFAULT '0',
            `company_name` varchar(180) NOT NULL,
            `contact_name` varchar(150) DEFAULT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `account_code` (`account_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_projects' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_projects` (
            `id` int NOT NULL AUTO_INCREMENT,
            `project_code` varchar(40) NOT NULL,
            `portal_token` varchar(64) NOT NULL,
            `agency_client_id` int NOT NULL,
            `title` varchar(180) NOT NULL,
            `project_type` varchar(60) NOT NULL DEFAULT 'Web Application',
            `tech_stack` varchar(160) DEFAULT 'PHP / Laravel / React',
            `staging_url` varchar(255) DEFAULT NULL,
            `production_url` varchar(255) DEFAULT NULL,
            `repo_url` varchar(255) DEFAULT NULL,
            `contract_value` decimal(15,2) NOT NULL DEFAULT '0.00',
            `status` varchar(30) NOT NULL DEFAULT 'active',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `project_code` (`project_code`),
            UNIQUE KEY `portal_token` (`portal_token`),
            KEY `agency_client_id` (`agency_client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_milestones' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_milestones` (
            `id` int NOT NULL AUTO_INCREMENT,
            `project_id` int NOT NULL,
            `milestone_order` int NOT NULL DEFAULT '1',
            `title` varchar(180) NOT NULL,
            `deliverables` text,
            `due_date` date DEFAULT NULL,
            `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `uat_status` varchar(30) NOT NULL DEFAULT 'in_progress',
            `approved_by` varchar(140) DEFAULT NULL,
            `approved_at` datetime DEFAULT NULL,
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unbilled',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `project_id` (`project_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_change_requests' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_change_requests` (
            `id` int NOT NULL AUTO_INCREMENT,
            `cr_code` varchar(40) NOT NULL,
            `project_id` int NOT NULL,
            `title` varchar(180) NOT NULL,
            `description` text,
            `extra_hours` decimal(8,2) NOT NULL DEFAULT '0.00',
            `fee_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `status` varchar(30) NOT NULL DEFAULT 'pending_client',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `approved_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `cr_code` (`cr_code`),
            KEY `project_id` (`project_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_assets' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_assets` (
            `id` int NOT NULL AUTO_INCREMENT,
            `agency_client_id` int NOT NULL,
            `project_id` int NOT NULL DEFAULT '0',
            `asset_type` varchar(40) NOT NULL DEFAULT 'domain',
            `asset_name` varchar(180) NOT NULL,
            `provider` varchar(120) DEFAULT 'Namecheap / Cloudflare',
            `expiry_date` date NOT NULL,
            `cost_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `client_renewal_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `renewal_status` varchar(30) NOT NULL DEFAULT 'active',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `agency_client_id` (`agency_client_id`),
            KEY `expiry_date` (`expiry_date`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_vault' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_vault` (
            `id` int NOT NULL AUTO_INCREMENT,
            `agency_client_id` int NOT NULL,
            `project_id` int NOT NULL DEFAULT '0',
            `service_label` varchar(150) NOT NULL,
            `environment` varchar(40) NOT NULL DEFAULT 'production',
            `login_url` varchar(255) DEFAULT NULL,
            `username` varchar(150) DEFAULT NULL,
            `encrypted_secret` text NOT NULL,
            `notes` text,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `agency_client_id` (`agency_client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_retainers' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_retainers` (
            `id` int NOT NULL AUTO_INCREMENT,
            `retainer_code` varchar(40) NOT NULL,
            `agency_client_id` int NOT NULL,
            `project_id` int NOT NULL DEFAULT '0',
            `plan_name` varchar(160) NOT NULL,
            `monthly_fee` decimal(15,2) NOT NULL DEFAULT '150000.00',
            `included_hours` decimal(8,2) NOT NULL DEFAULT '10.00',
            `hours_used` decimal(8,2) NOT NULL DEFAULT '0.00',
            `overage_hourly_rate` decimal(15,2) NOT NULL DEFAULT '20000.00',
            `next_billing_date` date NOT NULL,
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `payment_status` varchar(30) NOT NULL DEFAULT 'active',
            `status` varchar(30) NOT NULL DEFAULT 'active',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `retainer_code` (`retainer_code`),
            KEY `agency_client_id` (`agency_client_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_worklogs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_worklogs` (
            `id` int NOT NULL AUTO_INCREMENT,
            `retainer_id` int NOT NULL,
            `task_summary` varchar(255) NOT NULL,
            `hours_logged` decimal(8,2) NOT NULL DEFAULT '1.00',
            `logged_by` int NOT NULL DEFAULT '0',
            `logged_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `retainer_id` (`retainer_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_dev_bugs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_dev_bugs` (
            `id` int NOT NULL AUTO_INCREMENT,
            `bug_code` varchar(40) NOT NULL,
            `project_id` int NOT NULL,
            `milestone_id` int NOT NULL DEFAULT '0',
            `title` varchar(180) NOT NULL,
            `severity` varchar(30) NOT NULL DEFAULT 'normal',
            `page_url` varchar(255) DEFAULT NULL,
            `description` text,
            `screenshot_file` varchar(255) DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'open',
            `reported_by` varchar(120) DEFAULT 'Client UAT',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `bug_code` (`bug_code`),
            KEY `project_id` (`project_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_devagency_db_version', Q4I_DEVAGENCY_DB_VERSION);
}

function q4i_devagency_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }

    $defaults = [
        'q4i_dev_active_preset'     => 'retainer_web_agency',
        'q4i_dev_practice_mode'     => 'agency',
        'q4i_dev_enable_retainers'  => '1',
        'q4i_dev_enable_change_req' => '1',
        'q4i_dev_enable_uat_portal' => '1',
        'q4i_dev_enable_vault'      => '1',
        'q4i_dev_onboarding_done'   => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }
}

function q4i_devagency_upload_path($subdir = 'bugs')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'bugs';
    $defaultPath = FCPATH . 'uploads/q4i_devagency/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_devagency_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_devagency_upload_url($filename, $subdir = 'bugs')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_devagency_upload_path($subdir);
    $rel  = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_devagency_render_qr_svg($url, $size = 4)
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

function q4i_devagency_money($amount)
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
