<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_ACCOUNTING_DB_VERSION', '2.0.0');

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

        'q4i_acc_accounts' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_accounts` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `code` varchar(30) NOT NULL,
            `name` varchar(160) NOT NULL,
            `account_type` varchar(30) NOT NULL,
            `sub_type` varchar(60) DEFAULT NULL,
            `parent_id` int NOT NULL DEFAULT '0',
            `currency_code` char(3) NOT NULL DEFAULT 'NGN',
            `default_tax_code` varchar(30) DEFAULT NULL,
            `is_bank_account` tinyint(1) NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_client_code` (`acc_client_id`, `code`),
            KEY `idx_client_type` (`acc_client_id`, `account_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_periods' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_periods` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `period_code` varchar(20) NOT NULL,
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `status` varchar(20) NOT NULL DEFAULT 'open',
            `fx_rates_json` text,
            `locked_by` int NOT NULL DEFAULT '0',
            `locked_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_client_period` (`acc_client_id`, `period_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_journals' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_journals` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `period_id` int NOT NULL,
            `journal_no` varchar(40) NOT NULL,
            `entry_date` date NOT NULL,
            `cost_center_code` varchar(40) NOT NULL DEFAULT 'HQ',
            `source_type` varchar(30) NOT NULL DEFAULT 'manual',
            `source_id` bigint NOT NULL DEFAULT '0',
            `reference` varchar(120) DEFAULT NULL,
            `narration` varchar(255) NOT NULL,
            `currency_code` char(3) NOT NULL DEFAULT 'NGN',
            `fx_rate` decimal(16,6) NOT NULL DEFAULT '1.000000',
            `total_base_debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `total_base_credit` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `review_stage` varchar(30) NOT NULL DEFAULT 'draft',
            `reversal_of_id` bigint NOT NULL DEFAULT '0',
            `created_by` int NOT NULL DEFAULT '0',
            `checked_by` int NOT NULL DEFAULT '0',
            `approved_by` int NOT NULL DEFAULT '0',
            `posted_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_client_jno` (`acc_client_id`, `journal_no`),
            KEY `idx_client_date_cc` (`acc_client_id`, `entry_date`, `cost_center_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_jlines' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_jlines` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `journal_id` bigint NOT NULL,
            `acc_client_id` int NOT NULL,
            `account_id` int NOT NULL,
            `cost_center_code` varchar(40) NOT NULL DEFAULT 'HQ',
            `debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `credit` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `base_debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `base_credit` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `tax_code` varchar(30) DEFAULT NULL,
            `source_doc_id` bigint NOT NULL DEFAULT '0',
            `bank_txn_id` bigint NOT NULL DEFAULT '0',
            `memo` varchar(255) DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_journal` (`journal_id`),
            KEY `idx_client_account` (`acc_client_id`, `account_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_map_profiles' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_map_profiles` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL DEFAULT '0',
            `profile_name` varchar(120) NOT NULL,
            `header_row_index` int NOT NULL DEFAULT '1',
            `date_format` varchar(30) NOT NULL DEFAULT 'd/m/Y',
            `column_map_json` text NOT NULL,
            `created_by` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_client` (`acc_client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_bank_imports' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_bank_imports` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `bank_account_id` int NOT NULL,
            `profile_id` int NOT NULL DEFAULT '0',
            `file_name` varchar(255) NOT NULL,
            `file_path` varchar(255) NOT NULL,
            `file_sha256` char(64) NOT NULL,
            `total_rows` int NOT NULL DEFAULT '0',
            `processed_rows` int NOT NULL DEFAULT '0',
            `duplicate_rows` int NOT NULL DEFAULT '0',
            `gap_warnings_json` mediumtext,
            `job_status` varchar(25) NOT NULL DEFAULT 'queued',
            `error_message` text,
            `uploaded_by` int NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_client_status` (`acc_client_id`, `job_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_bank_txns' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_bank_txns` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `import_id` int NOT NULL,
            `acc_client_id` int NOT NULL,
            `bank_account_id` int NOT NULL,
            `txn_date` date NOT NULL,
            `reference` varchar(120) DEFAULT NULL,
            `narration` varchar(500) NOT NULL,
            `money_in` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `money_out` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `running_balance` decimal(19,4) DEFAULT NULL,
            `row_sha256` char(64) NOT NULL,
            `rec_queue` varchar(25) NOT NULL DEFAULT 'red_unmatched',
            `suggested_account_id` int NOT NULL DEFAULT '0',
            `matched_journal_id` bigint NOT NULL DEFAULT '0',
            `matched_ocr_doc_id` bigint NOT NULL DEFAULT '0',
            `match_confidence` decimal(5,2) NOT NULL DEFAULT '0.00',
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_bank_row_hash` (`bank_account_id`, `row_sha256`),
            KEY `idx_rec_queue` (`acc_client_id`, `rec_queue`, `txn_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_rec_rules' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_rec_rules` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL DEFAULT '0',
            `pattern` varchar(180) NOT NULL,
            `match_type` varchar(20) NOT NULL DEFAULT 'contains',
            `direction` varchar(10) NOT NULL DEFAULT 'out',
            `target_account_id` int NOT NULL,
            `tax_code` varchar(30) DEFAULT NULL,
            `hit_count` int NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            KEY `idx_client` (`acc_client_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_ocr_docs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_ocr_docs` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `source_channel` varchar(30) NOT NULL DEFAULT 'upload',
            `mailbox_id` int NOT NULL DEFAULT '0',
            `file_path` varchar(255) NOT NULL,
            `mime_type` varchar(80) NOT NULL,
            `file_sha256` char(64) NOT NULL,
            `ocr_status` varchar(25) NOT NULL DEFAULT 'queued',
            `vendor_name` varchar(180) DEFAULT NULL,
            `vendor_tin` varchar(60) DEFAULT NULL,
            `invoice_number` varchar(80) DEFAULT NULL,
            `doc_date` date DEFAULT NULL,
            `currency_code` char(3) NOT NULL DEFAULT 'NGN',
            `subtotal` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `vat_amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `wht_amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `total_amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
            `raw_ai_json` mediumtext,
            `confidence_json` text,
            `posted_journal_id` bigint NOT NULL DEFAULT '0',
            `verified_by` int NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_client_status` (`acc_client_id`, `ocr_status`),
            KEY `idx_doc_hash` (`acc_client_id`, `file_sha256`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_tax_rules' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_tax_rules` (
            `id` int NOT NULL AUTO_INCREMENT,
            `rule_code` varchar(50) NOT NULL,
            `effective_from` date NOT NULL,
            `vat_rate_pct` decimal(5,2) NOT NULL DEFAULT '7.50',
            `dev_levy_pct` decimal(5,2) NOT NULL DEFAULT '4.00',
            `cit_standard_pct` decimal(5,2) NOT NULL DEFAULT '30.00',
            `small_co_turnover_cap` decimal(19,2) NOT NULL DEFAULT '50000000.00',
            `small_co_asset_cap` decimal(19,2) NOT NULL DEFAULT '250000000.00',
            `paye_exempt_annual` decimal(15,2) NOT NULL DEFAULT '800000.00',
            `paye_bands_json` text NOT NULL,
            `wht_rates_json` text NOT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_rule_code` (`rule_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_tcc_vault' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_tcc_vault` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `doc_type` varchar(40) NOT NULL,
            `reference_no` varchar(100) DEFAULT NULL,
            `tax_authority` varchar(80) NOT NULL DEFAULT 'NRS',
            `issue_date` date DEFAULT NULL,
            `expiry_date` date DEFAULT NULL,
            `file_path` varchar(255) NOT NULL,
            `status` varchar(25) NOT NULL DEFAULT 'valid',
            `alert_sent_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_client_expiry` (`acc_client_id`, `expiry_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_cama_tasks' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_cama_tasks` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `obligation_type` varchar(60) NOT NULL,
            `period_label` varchar(40) NOT NULL,
            `due_date` date NOT NULL,
            `assigned_staff_id` int NOT NULL DEFAULT '0',
            `reviewer_staff_id` int NOT NULL DEFAULT '0',
            `partner_staff_id` int NOT NULL DEFAULT '0',
            `status` varchar(30) NOT NULL DEFAULT 'not_started',
            `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_due_status` (`due_date`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_advisory' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_advisory` (
            `id` int NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `model_type` varchar(30) NOT NULL,
            `title` varchar(180) NOT NULL,
            `horizon_years` tinyint NOT NULL DEFAULT '3',
            `assumptions_json` mediumtext NOT NULL,
            `financials_json` mediumtext NOT NULL,
            `ratios_json` text,
            `scenarios_json` mediumtext,
            `npv` decimal(19,2) DEFAULT NULL,
            `irr_pct` decimal(8,2) DEFAULT NULL,
            `payback_months` decimal(8,2) DEFAULT NULL,
            `breakeven_revenue` decimal(19,2) DEFAULT NULL,
            `created_by` int NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_client_type` (`acc_client_id`, `model_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_portal_notes' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_portal_notes` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL,
            `period_label` varchar(30) NOT NULL,
            `item_type` varchar(30) NOT NULL DEFAULT 'clarification',
            `title` varchar(180) DEFAULT NULL,
            `linked_bank_txn_id` bigint NOT NULL DEFAULT '0',
            `linked_ocr_doc_id` bigint NOT NULL DEFAULT '0',
            `author_type` varchar(20) NOT NULL,
            `author_name` varchar(140) NOT NULL,
            `message` text NOT NULL,
            `attachment_file` varchar(255) DEFAULT NULL,
            `is_resolved` tinyint(1) NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_client_period` (`acc_client_id`, `period_label`, `is_resolved`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_acc_audit_log' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_acc_audit_log` (
            `id` bigint NOT NULL AUTO_INCREMENT,
            `acc_client_id` int NOT NULL DEFAULT '0',
            `staff_id` int NOT NULL DEFAULT '0',
            `actor_name` varchar(150) NOT NULL,
            `ip_address` varchar(45) NOT NULL,
            `entity_table` varchar(60) NOT NULL,
            `entity_id` bigint NOT NULL,
            `action` varchar(40) NOT NULL,
            `before_json` mediumtext,
            `after_json` mediumtext,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_client_entity` (`acc_client_id`, `entity_table`, `entity_id`),
            KEY `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    // Light non-breaking extensions to existing tax_computations table
    $taxCompTable = $p . 'q4i_acc_tax_computations';
    if ($CI->db->table_exists($taxCompTable)) {
        $extraCols = [
            'tax_regime'              => "ADD COLUMN `tax_regime` varchar(30) NOT NULL DEFAULT 'NTA_2026' AFTER `period_label`",
            'fixed_assets_value'      => "ADD COLUMN `fixed_assets_value` decimal(15,2) NOT NULL DEFAULT '0.00' AFTER `assessable_profit`",
            'dev_levy_payable'        => "ADD COLUMN `dev_levy_payable` decimal(15,2) NOT NULL DEFAULT '0.00' AFTER `edt_payable`",
            'paye_payable'            => "ADD COLUMN `paye_payable` decimal(15,2) NOT NULL DEFAULT '0.00' AFTER `dev_levy_payable`",
            'wht_net_payable'         => "ADD COLUMN `wht_net_payable` decimal(15,2) NOT NULL DEFAULT '0.00' AFTER `paye_payable`",
            'input_vat_recovery_json' => "ADD COLUMN `input_vat_recovery_json` text AFTER `wht_net_payable`",
        ];
        foreach ($extraCols as $col => $ddl) {
            if (!$CI->db->field_exists($col, $taxCompTable)) {
                $CI->db->query("ALTER TABLE `{$taxCompTable}` {$ddl}");
            }
        }
    }

    // Install Shared AI Wallet & Usage Ledger on Master DB (in SaaS mode) or Local DB
    q4i_ai_wallet_install_schema($CI);

    update_option('q4i_accounting_db_version', Q4I_ACCOUNTING_DB_VERSION);
}

/**
 * Install Master-level (or local standalone) AI BYOK & Prepaid Token Wallet tables.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_ai_wallet_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $isSaaSTenant = function_exists('perfex_saas_is_tenant') && perfex_saas_is_tenant();
    $mp = ($isSaaSTenant && function_exists('perfex_saas_master_db_prefix'))
        ? perfex_saas_master_db_prefix()
        : db_prefix();

    $walletSql = "CREATE TABLE IF NOT EXISTS `{$mp}q4i_ai_wallets` (
        `id` int NOT NULL AUTO_INCREMENT,
        `tenant_slug` varchar(64) NOT NULL DEFAULT 'default',
        `clientid` int NOT NULL DEFAULT '0',
        `ai_mode` varchar(25) NOT NULL DEFAULT 'managed_credits',
        `byok_encrypted_key` text,
        `credit_balance` decimal(14,2) NOT NULL DEFAULT '100.00',
        `lifetime_purchased` decimal(14,2) NOT NULL DEFAULT '0.00',
        `lifetime_used` decimal(14,2) NOT NULL DEFAULT '0.00',
        `low_alert_threshold` decimal(14,2) NOT NULL DEFAULT '20.00',
        `updated_at` datetime DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_tenant_slug` (`tenant_slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$charset};";

    $txnsSql = "CREATE TABLE IF NOT EXISTS `{$mp}q4i_ai_txns` (
        `id` bigint NOT NULL AUTO_INCREMENT,
        `wallet_id` int NOT NULL,
        `module_name` varchar(40) NOT NULL,
        `action_type` varchar(40) NOT NULL,
        `staff_id` int NOT NULL DEFAULT '0',
        `credits_delta` decimal(14,2) NOT NULL,
        `provider_tokens_in` int NOT NULL DEFAULT '0',
        `provider_tokens_out` int NOT NULL DEFAULT '0',
        `perfex_invoice_id` int NOT NULL DEFAULT '0',
        `reference` varchar(120) DEFAULT NULL,
        `created_at` datetime NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_wallet_created` (`wallet_id`, `created_at`),
        KEY `idx_invoice` (`perfex_invoice_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$charset};";

    if ($isSaaSTenant && function_exists('perfex_saas_raw_query') && function_exists('perfex_saas_master_dsn')) {
        perfex_saas_raw_query([$walletSql, $txnsSql], perfex_saas_master_dsn(), false, false);
    } else {
        if (!$CI->db->table_exists($mp . 'q4i_ai_wallets')) {
            $CI->db->query($walletSql);
        }
        if (!$CI->db->table_exists($mp . 'q4i_ai_txns')) {
            $CI->db->query($txnsSql);
        }
    }
}

/**
 * Seamlessly auto-upgrade schema whenever DB version is behind Q4I_ACCOUNTING_DB_VERSION.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_accounting_ensure_schema($CI = null)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    if (!$CI) {
        $CI = &get_instance();
    }
    if (!isset($CI->db)) {
        return;
    }
    if (get_option('q4i_accounting_db_version') !== Q4I_ACCOUNTING_DB_VERSION
        || !$CI->db->table_exists(db_prefix() . 'q4i_acc_journals')) {
        q4i_accounting_install_schema($CI);
        q4i_accounting_seed_defaults($CI);
    }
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

    // Seed NTA 2026 & Legacy Finance Act tax regimes idempotently
    $p = db_prefix();
    if ($CI->db->table_exists($p . 'q4i_acc_tax_rules')) {
        $ntaBands = json_encode([
            ['cap' => 800000,   'rate' => 0.0,  'label' => 'First ₦800,000 Exempt'],
            ['cap' => 2200000,  'rate' => 15.0, 'label' => 'Next ₦2,200,000 @ 15%'],
            ['cap' => 9000000,  'rate' => 18.0, 'label' => 'Next ₦9,000,000 @ 18%'],
            ['cap' => 13000000, 'rate' => 21.0, 'label' => 'Next ₦13,000,000 @ 21%'],
            ['cap' => 25000000, 'rate' => 23.0, 'label' => 'Next ₦25,000,000 @ 23%'],
            ['cap' => null,     'rate' => 25.0, 'label' => 'Above ₦50,000,000 @ 25%'],
        ]);
        $whtRates = json_encode([
            'dividend_interest_rent' => 10.0,
            'consultancy_technical'  => 10.0,
            'construction_contract'  => 5.0,
            'supply_goods'           => 2.0,
            'directors_fees'         => 10.0,
        ]);
        $existsNta = $CI->db->where('rule_code', 'NTA_2026')->get($p . 'q4i_acc_tax_rules')->row();
        if (!$existsNta) {
            $CI->db->insert($p . 'q4i_acc_tax_rules', [
                'rule_code'             => 'NTA_2026',
                'effective_from'        => '2026-01-01',
                'vat_rate_pct'          => 7.50,
                'dev_levy_pct'          => 4.00,
                'cit_standard_pct'      => 30.00,
                'small_co_turnover_cap' => 50000000.00,
                'small_co_asset_cap'    => 250000000.00,
                'paye_exempt_annual'    => 800000.00,
                'paye_bands_json'       => $ntaBands,
                'wht_rates_json'        => $whtRates,
                'is_active'             => 1,
            ]);
        }
    }
}

/**
 * Standard IFRS / SME Chart of Accounts Templates (for 1-click client onboarding & Restaurant Stage 2).
 *
 * @param string $industry
 * @return array
 */
function q4i_accounting_coa_templates($industry = 'trading_sme')
{
    $base = [
        ['1010', 'Cash on Hand / Petty Cash', 'asset', 'cash_bank', 0, ''],
        ['1020', 'Bank - Primary Operations (NGN)', 'asset', 'cash_bank', 1, ''],
        ['1030', 'Bank - FX Domiciliary (USD/GBP/EUR)', 'asset', 'cash_bank', 1, ''],
        ['1100', 'Accounts Receivable (Trade Debtors)', 'asset', 'ar', 0, ''],
        ['1200', 'Inventory / Stock Asset', 'asset', 'inventory', 0, ''],
        ['1300', 'Input VAT Recoverable', 'asset', 'vat_input', 0, 'VAT_7_5'],
        ['1310', 'WHT Credit Notes Receivable', 'asset', 'wht', 0, ''],
        ['1400', 'Prepayments & Advances', 'asset', 'prepayment', 0, ''],
        ['1500', 'Property, Plant & Equipment (Cost)', 'asset', 'fixed_asset', 0, ''],
        ['1590', 'Accumulated Depreciation', 'asset', 'accum_depr', 0, ''],
        ['2010', 'Accounts Payable (Trade Creditors)', 'liability', 'ap', 0, ''],
        ['2100', 'Output VAT Payable (NRS)', 'liability', 'vat_output', 0, 'VAT_7_5'],
        ['2110', 'WHT Payable (NRS / State IRS)', 'liability', 'wht', 0, ''],
        ['2120', 'PAYE & Pension Remittance Payable', 'liability', 'payroll_tax', 0, ''],
        ['2130', 'CIT & 4% Development Levy Payable', 'liability', 'cit_payable', 0, ''],
        ['2200', 'Accruals & Short-Term Loans', 'liability', 'loan', 0, ''],
        ['3000', 'Share Capital', 'equity', 'equity', 0, ''],
        ['3100', 'Retained Earnings', 'equity', 'retained_earnings', 0, ''],
        ['4000', 'Sales Revenue - Core Operations', 'revenue', 'operating_revenue', 0, 'VAT_7_5'],
        ['4100', 'Other Operating Income / FX Gain', 'revenue', 'other_income', 0, 'EXEMPT'],
        ['5000', 'Cost of Goods / Direct Purchases', 'cogs', 'direct_cogs', 0, 'VAT_7_5'],
        ['6010', 'Staff Salaries, Wages & Allowances', 'expense', 'payroll', 0, 'EXEMPT'],
        ['6020', 'Rent, Diesel, Power & Utilities', 'expense', 'overhead', 0, 'VAT_7_5'],
        ['6030', 'Bank Charges, SMS & Stamp Duties', 'expense', 'bank_fee', 0, 'EXEMPT'],
        ['6040', 'Professional, Audit & Advisory Fees', 'expense', 'professional', 0, 'WHT_10'],
        ['6050', 'Repairs & Maintenance', 'expense', 'maintenance', 0, 'VAT_7_5'],
        ['6090', 'Depreciation Expense', 'expense', 'depreciation', 0, 'EXEMPT'],
        ['6095', 'Realized / Unrealized FX Loss', 'expense', 'fx_loss', 0, 'EXEMPT'],
    ];

    if ($industry === 'hospitality_food') {
        $base[] = ['4010', 'Sales - Food (Kitchen)', 'revenue', 'food_sales', 0, 'VAT_7_5'];
        $base[] = ['4020', 'Sales - Beverage (Bar & Alcohol)', 'revenue', 'bev_sales', 0, 'VAT_7_5'];
        $base[] = ['4030', 'Delivery & Service Charge Revenue', 'revenue', 'delivery_fees', 0, 'VAT_7_5'];
        $base[] = ['2140', 'State Consumption Tax Payable (5%)', 'liability', 'consumption_tax', 0, ''];
        $base[] = ['5010', 'COGS - Perishables & Proteins', 'cogs', 'food_cogs', 0, 'EXEMPT'];
        $base[] = ['5020', 'COGS - Packaging & Disposables', 'cogs', 'packaging_cogs', 0, 'VAT_7_5'];
        $base[] = ['1150', 'Staff Cash Shortages / Rider COD Receivable', 'asset', 'staff_debt', 0, 'EXEMPT'];
    } elseif ($industry === 'professional_services') {
        $base[] = ['4010', 'Retainer & Advisory Fees', 'revenue', 'advisory_revenue', 0, 'VAT_7_5'];
        $base[] = ['4020', 'Audit & Tax Assurance Fees', 'revenue', 'audit_revenue', 0, 'VAT_7_5'];
    } elseif ($industry === 'ngo_nonprofit') {
        $base[] = ['4010', 'Grants & Donor Contributions', 'revenue', 'grants', 0, 'EXEMPT'];
        $base[] = ['6100', 'Program & Field Intervention Costs', 'expense', 'program', 0, 'EXEMPT'];
    }

    return $base;
}

/**
 * Persist and return the active Client Entity ID selected in the practice workspace.
 *
 * @param array $clients
 * @return int
 */
function q4i_accounting_resolve_active_client_id(array $clients = [])
{
    $CI = &get_instance();
    $req = (int) $CI->input->get('client_id');
    if ($req > 0 && isset($CI->session)) {
        $CI->session->set_userdata('q4i_acc_active_client_id', $req);
        return $req;
    }
    $sess = isset($CI->session) ? (int) $CI->session->userdata('q4i_acc_active_client_id') : 0;
    if ($sess > 0) {
        if (empty($clients)) {
            return $sess;
        }
        foreach ($clients as $c) {
            if ((int) $c->id === $sess) {
                return $sess;
            }
        }
    }
    return !empty($clients) ? (int) $clients[0]->id : 0;
}

/**
 * Encrypt / decrypt / mask tenant AI secrets cleanly without requiring external libs.
 *
 * @param string $plain
 * @return string
 */
function q4i_acc_encrypt_secret($plain)
{
    $plain = trim((string) $plain);
    if ($plain === '') {
        return '';
    }
    $CI = &get_instance();
    if (isset($CI->encryption) && method_exists($CI->encryption, 'encrypt')) {
        try {
            return 'ci:' . $CI->encryption->encrypt($plain);
        } catch (\Throwable $e) {
        }
    }
    $secret = defined('APP_ENC_KEY') && APP_ENC_KEY !== '' ? APP_ENC_KEY : 'q4i_acc_local_enc_fallback_2026';
    $key    = hash('sha256', $secret, true);
    $iv     = random_bytes(16);
    $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return 'aes:' . base64_encode($iv . $cipher);
}

/**
 * Decrypt an encrypted tenant secret.
 *
 * @param string $stored
 * @return string
 */
function q4i_acc_decrypt_secret($stored)
{
    $stored = trim((string) $stored);
    if ($stored === '') {
        return '';
    }
    if (strpos($stored, 'ci:') === 0) {
        $CI = &get_instance();
        if (isset($CI->encryption) && method_exists($CI->encryption, 'decrypt')) {
            try {
                return (string) $CI->encryption->decrypt(substr($stored, 3));
            } catch (\Throwable $e) {
                return '';
            }
        }
    }
    if (strpos($stored, 'aes:') === 0) {
        $raw = base64_decode(substr($stored, 4), true);
        if ($raw !== false && strlen($raw) > 16) {
            $secret = defined('APP_ENC_KEY') && APP_ENC_KEY !== '' ? APP_ENC_KEY : 'q4i_acc_local_enc_fallback_2026';
            $key    = hash('sha256', $secret, true);
            $iv     = substr($raw, 0, 16);
            $cipher = substr($raw, 16);
            $dec    = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            return $dec !== false ? $dec : '';
        }
    }
    return $stored;
}

/**
 * Mask an API key for UI display (never echo raw secret back to HTML).
 *
 * @param string $secret
 * @return string
 */
function q4i_acc_mask_secret($secret)
{
    $s = trim((string) $secret);
    $len = strlen($s);
    if ($len <= 8) {
        return $len > 0 ? str_repeat('*', $len) : '';
    }
    return substr($s, 0, 5) . str_repeat('*', max(4, $len - 9)) . substr($s, -4);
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
