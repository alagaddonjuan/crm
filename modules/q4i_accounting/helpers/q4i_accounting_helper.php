<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_ACCOUNTING_DB_VERSION', '1.0.0');

/**
 * 3-Mode Accounting, Bookkeeping, Tax & Statutory Audit Presets.
 *
 * @return array
 */
function q4i_accounting_presets()
{
    return [
        'solo_bookkeeper' => [
            'key'         => 'solo_bookkeeper',
            'title'       => _l('q4i_acc_preset_book_title'),
            'description' => _l('q4i_acc_preset_book_desc'),
            'badge'       => 'Solo Bookkeeper / Monthly Accounts',
            'color'       => '#0D9488',
            'settings'    => [
                'q4i_acc_active_preset'          => 'solo_bookkeeper',
                'q4i_acc_practice_mode'          => 'bookkeeper',
                'q4i_acc_enable_tax_calc'        => '0',
                'q4i_acc_enable_cac_corporate'   => '0',
                'q4i_acc_enable_audit_workpapers'=> '0',
                'q4i_acc_enable_client_portal'   => '1',
            ],
        ],
        'tax_advisory_firm' => [
            'key'         => 'tax_advisory_firm',
            'title'       => _l('q4i_acc_preset_tax_title'),
            'description' => _l('q4i_acc_preset_tax_desc'),
            'badge'       => 'Most Popular — Tax & Compliance Practice',
            'color'       => '#0878F8',
            'settings'    => [
                'q4i_acc_active_preset'          => 'tax_advisory_firm',
                'q4i_acc_practice_mode'          => 'tax_firm',
                'q4i_acc_enable_tax_calc'        => '1',
                'q4i_acc_enable_cac_corporate'   => '1',
                'q4i_acc_enable_audit_workpapers'=> '0',
                'q4i_acc_enable_client_portal'   => '1',
            ],
        ],
        'audit_assurance_practice' => [
            'key'         => 'audit_assurance_practice',
            'title'       => _l('q4i_acc_preset_audit_title'),
            'description' => _l('q4i_acc_preset_audit_desc'),
            'badge'       => 'Full ICAN/ACCA Audit + PBC + Partner Sign-Off',
            'color'       => '#1E293B',
            'settings'    => [
                'q4i_acc_active_preset'          => 'audit_assurance_practice',
                'q4i_acc_practice_mode'          => 'audit',
                'q4i_acc_enable_tax_calc'        => '1',
                'q4i_acc_enable_cac_corporate'   => '1',
                'q4i_acc_enable_audit_workpapers'=> '1',
                'q4i_acc_enable_client_portal'   => '1',
            ],
        ],
    ];
}

function q4i_accounting_get_settings()
{
    return [
        'active_preset'           => get_option('q4i_acc_active_preset') ?: 'tax_advisory_firm',
        'practice_mode'           => get_option('q4i_acc_practice_mode') ?: 'tax_firm',
        'enable_tax_calc'         => get_option('q4i_acc_enable_tax_calc') !== '0',
        'enable_cac_corporate'    => get_option('q4i_acc_enable_cac_corporate') !== '0',
        'enable_audit_workpapers' => get_option('q4i_acc_enable_audit_workpapers') === '1',
        'enable_client_portal'    => get_option('q4i_acc_enable_client_portal') !== '0',
        'onboarding_done'         => get_option('q4i_acc_onboarding_done') == '1',
    ];
}

function q4i_accounting_apply_preset($presetKey)
{
    $presets = q4i_accounting_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_acc_onboarding_done', '1');
    hooks()->do_action('q4i_accounting_preset_applied', $presetKey);
    return true;
}

/**
 * Pure Nigerian Finance-Act & SME-aware VAT / CIT / EDT Tax Computation Math.
 *
 * @param float      $turnover
 * @param float      $assessableProfit
 * @param float      $vatableSales
 * @param float      $inputVat
 * @param float      $vatRate
 * @param float|null $citOverridePct
 * @param float      $edtRate
 * @return array
 */
function q4i_accounting_compute_vat_cit(
    $turnover,
    $assessableProfit,
    $vatableSales = 0.0,
    $inputVat = 0.0,
    $vatRate = 7.5,
    $citOverridePct = null,
    $edtRate = 3.0
) {
    $turn   = max(0.0, round((float) $turnover, 2));
    $profit = max(0.0, round((float) $assessableProfit, 2));
    $sales  = max(0.0, round((float) $vatableSales, 2));
    $inVat  = max(0.0, round((float) $inputVat, 2));

    $outputVat = round($sales * (max(0.0, (float) $vatRate) / 100), 2);
    $netVat    = round($outputVat - $inVat, 2);

    if ($citOverridePct !== null && $citOverridePct !== '') {
        $citPct = min(100.0, max(0.0, (float) $citOverridePct));
        $tier   = 'custom';
    } elseif ($turn <= 25000000.0) {
        $citPct = 0.0;
        $tier   = 'small_exempt';
    } elseif ($turn <= 100000000.0) {
        $citPct = 20.0;
        $tier   = 'medium_20';
    } else {
        $citPct = 30.0;
        $tier   = 'large_30';
    }

    $citTax = round($profit * ($citPct / 100), 2);
    $edtTax = ($tier === 'small_exempt') ? 0.0 : round($profit * (max(0.0, (float) $edtRate) / 100), 2);

    return [
        'turnover'           => $turn,
        'assessable_profit'  => $profit,
        'company_tier'       => $tier,
        'cit_rate_pct'       => $citPct,
        'cit_payable'        => $citTax,
        'edt_payable'        => $edtTax,
        'output_vat'         => $outputVat,
        'input_vat'          => $inVat,
        'net_vat_payable'    => $netVat,
        'total_tax_liability'=> round(max(0.0, $netVat) + $citTax + $edtTax, 2),
    ];
}

/**
 * Pure compliance filing deadline alert classification.
 *
 * @param string      $dueDate Y-m-d
 * @param string      $status
 * @param string|null $referenceDate Y-m-d override
 * @return array
 */
function q4i_accounting_compute_filing_alert($dueDate, $status, $referenceDate = null)
{
    if ($status === 'filed') {
        return ['days_remaining' => 0, 'bucket' => 'filed'];
    }
    $refTs = $referenceDate ? strtotime($referenceDate . ' 00:00:00') : strtotime(date('Y-m-d') . ' 00:00:00');
    $dueTs = strtotime(substr((string) $dueDate, 0, 10) . ' 00:00:00');
    if ($dueTs === false) {
        return ['days_remaining' => 0, 'bucket' => 'unknown'];
    }
    $days = (int) floor(($dueTs - $refTs) / 86400);
    if ($days < 0) {
        $bucket = 'overdue';
    } elseif ($days <= 7) {
        $bucket = 'due_7d';
    } elseif ($days <= 30) {
        $bucket = 'due_30d';
    } else {
        $bucket = 'upcoming';
    }
    return ['days_remaining' => $days, 'bucket' => $bucket];
}

/**
 * Idempotently create all Q4I Accounting, Tax & Audit tables using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_accounting_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_acc_clients' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_clients` (
            `id` int NOT NULL AUTO_INCREMENT,
            `entity_code` varchar(40) NOT NULL,
            `portal_token` varchar(64) NOT NULL,
            `clientid` int NOT NULL DEFAULT '0',
            `entity_name` varchar(180) NOT NULL,
            `tin_number` varchar(80) DEFAULT NULL,
            `rc_number` varchar(80) DEFAULT NULL,
            `tax_office` varchar(120) DEFAULT 'FIRS / State IRS',
            `turnover_tier` varchar(40) NOT NULL DEFAULT 'medium',
            `fiscal_year_end` varchar(20) DEFAULT '12-31',
            `contact_name` varchar(150) DEFAULT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `monthly_retainer_fee` decimal(15,2) NOT NULL DEFAULT '100000.00',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `entity_code` (`entity_code`),
            UNIQUE KEY `portal_token` (`portal_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_filings' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_filings` (
            `id` int NOT NULL AUTO_INCREMENT,
            `filing_code` varchar(40) NOT NULL,
            `acc_client_id` int NOT NULL,
            `tax_type` varchar(60) NOT NULL DEFAULT 'FIRS VAT',
            `period_label` varchar(60) NOT NULL,
            `due_date` date NOT NULL,
            `assessed_tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `service_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `status` varchar(30) NOT NULL DEFAULT 'pending',
            `receipt_reference` varchar(120) DEFAULT NULL,
            `filed_at` datetime DEFAULT NULL,
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unbilled',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `filing_code` (`filing_code`),
            KEY `acc_client_id` (`acc_client_id`),
            KEY `due_date` (`due_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_tax_computations' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_tax_computations` (
            `id` int NOT NULL AUTO_INCREMENT,
            `worksheet_code` varchar(40) NOT NULL,
            `acc_client_id` int NOT NULL,
            `period_label` varchar(60) NOT NULL,
            `turnover` decimal(15,2) NOT NULL DEFAULT '0.00',
            `assessable_profit` decimal(15,2) NOT NULL DEFAULT '0.00',
            `company_tier` varchar(40) NOT NULL DEFAULT 'medium_20',
            `cit_rate_pct` decimal(6,2) NOT NULL DEFAULT '20.00',
            `cit_payable` decimal(15,2) NOT NULL DEFAULT '0.00',
            `edt_payable` decimal(15,2) NOT NULL DEFAULT '0.00',
            `output_vat` decimal(15,2) NOT NULL DEFAULT '0.00',
            `input_vat` decimal(15,2) NOT NULL DEFAULT '0.00',
            `net_vat_payable` decimal(15,2) NOT NULL DEFAULT '0.00',
            `total_tax_liability` decimal(15,2) NOT NULL DEFAULT '0.00',
            `notes` text,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `worksheet_code` (`worksheet_code`),
            KEY `acc_client_id` (`acc_client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_engagements' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_engagements` (
            `id` int NOT NULL AUTO_INCREMENT,
            `engagement_code` varchar(40) NOT NULL,
            `acc_client_id` int NOT NULL,
            `title` varchar(180) NOT NULL,
            `engagement_type` varchar(60) NOT NULL DEFAULT 'Statutory Audit',
            `fiscal_year` varchar(20) NOT NULL DEFAULT '2026',
            `lead_partner` varchar(150) DEFAULT 'Engagement Partner',
            `fee_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `status` varchar(30) NOT NULL DEFAULT 'in_progress',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `engagement_code` (`engagement_code`),
            KEY `acc_client_id` (`acc_client_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_workpapers' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_workpapers` (
            `id` int NOT NULL AUTO_INCREMENT,
            `engagement_id` int NOT NULL,
            `acc_client_id` int NOT NULL,
            `ref_code` varchar(40) NOT NULL,
            `title` varchar(180) NOT NULL,
            `pbc_request_notes` text,
            `uploaded_file` varchar(255) DEFAULT NULL,
            `uploaded_at` datetime DEFAULT NULL,
            `review_stage` varchar(30) NOT NULL DEFAULT 'pbc_pending',
            `prepared_by` varchar(140) DEFAULT NULL,
            `partner_signed_by` varchar(140) DEFAULT NULL,
            `partner_signed_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `engagement_id` (`engagement_id`),
            KEY `acc_client_id` (`acc_client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_accounting_db_version', Q4I_ACCOUNTING_DB_VERSION);
}

function q4i_accounting_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }

    $defaults = [
        'q4i_acc_active_preset'           => 'tax_advisory_firm',
        'q4i_acc_practice_mode'           => 'tax_firm',
        'q4i_acc_enable_tax_calc'         => '1',
        'q4i_acc_enable_cac_corporate'    => '1',
        'q4i_acc_enable_audit_workpapers' => '0',
        'q4i_acc_enable_client_portal'    => '1',
        'q4i_acc_onboarding_done'         => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }
}

function q4i_accounting_upload_path($subdir = 'pbc')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'pbc';
    $defaultPath = FCPATH . 'uploads/q4i_accounting/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_accounting_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_accounting_upload_url($filename, $subdir = 'pbc')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_accounting_upload_path($subdir);
    $rel  = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_accounting_render_qr_svg($url, $size = 4)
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

function q4i_accounting_money($amount)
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
