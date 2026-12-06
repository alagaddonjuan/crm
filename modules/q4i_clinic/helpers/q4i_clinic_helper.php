<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_CLINIC_DB_VERSION', '1.0.0');

/**
 * 3-Mode Medical Practice Onboarding Presets.
 *
 * @return array
 */
function q4i_clinic_presets()
{
    return [
        'solo_clinic' => [
            'key'         => 'solo_clinic',
            'title'       => _l('q4i_cln_preset_solo_title'),
            'description' => _l('q4i_cln_preset_solo_desc'),
            'badge'       => 'Private Clinic / Dental / Optical',
            'color'       => '#0878F8',
            'settings'    => [
                'q4i_cln_active_preset'     => 'solo_clinic',
                'q4i_cln_practice_mode'     => 'solo',
                'q4i_cln_enable_pharmacy'   => '0',
                'q4i_cln_enable_lab'        => '0',
                'q4i_cln_enable_hmo'        => '0',
                'q4i_cln_enable_wards'      => '0',
                'q4i_cln_dispense_mode'     => 'manual_rx',
                'q4i_cln_enable_public_book'=> '1',
            ],
        ],
        'polyclinic_pharmacy' => [
            'key'         => 'polyclinic_pharmacy',
            'title'       => _l('q4i_cln_preset_poly_title'),
            'description' => _l('q4i_cln_preset_poly_desc'),
            'badge'       => 'Most Popular — Clinic + Lab + Pharmacy',
            'color'       => '#10B981',
            'settings'    => [
                'q4i_cln_active_preset'     => 'polyclinic_pharmacy',
                'q4i_cln_practice_mode'     => 'polyclinic',
                'q4i_cln_enable_pharmacy'   => '1',
                'q4i_cln_enable_lab'        => '1',
                'q4i_cln_enable_hmo'        => '0',
                'q4i_cln_enable_wards'      => '0',
                'q4i_cln_dispense_mode'     => 'warehouse_pharmacy',
                'q4i_cln_enable_public_book'=> '1',
            ],
        ],
        'hospital_hmo' => [
            'key'         => 'hospital_hmo',
            'title'       => _l('q4i_cln_preset_hosp_title'),
            'description' => _l('q4i_cln_preset_hosp_desc'),
            'badge'       => 'Full Hospital + HMO + Inpatient Wards',
            'color'       => '#7C3AED',
            'settings'    => [
                'q4i_cln_active_preset'     => 'hospital_hmo',
                'q4i_cln_practice_mode'     => 'hospital',
                'q4i_cln_enable_pharmacy'   => '1',
                'q4i_cln_enable_lab'        => '1',
                'q4i_cln_enable_hmo'        => '1',
                'q4i_cln_enable_wards'      => '1',
                'q4i_cln_dispense_mode'     => 'warehouse_pharmacy',
                'q4i_cln_enable_public_book'=> '1',
            ],
        ],
    ];
}

function q4i_clinic_get_settings()
{
    return [
        'active_preset'      => get_option('q4i_cln_active_preset') ?: 'polyclinic_pharmacy',
        'practice_mode'      => get_option('q4i_cln_practice_mode') ?: 'polyclinic',
        'enable_pharmacy'    => get_option('q4i_cln_enable_pharmacy') !== '0',
        'enable_lab'         => get_option('q4i_cln_enable_lab') !== '0',
        'enable_hmo'         => get_option('q4i_cln_enable_hmo') === '1',
        'enable_wards'       => get_option('q4i_cln_enable_wards') === '1',
        'dispense_mode'      => get_option('q4i_cln_dispense_mode') ?: 'warehouse_pharmacy',
        'enable_public_book' => get_option('q4i_cln_enable_public_book') !== '0',
        'walkin_client_id'   => (int) get_option('q4i_cln_walkin_client_id'),
        'onboarding_done'    => get_option('q4i_cln_onboarding_done') == '1',
    ];
}

function q4i_clinic_apply_preset($presetKey)
{
    $presets = q4i_clinic_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_cln_onboarding_done', '1');
    hooks()->do_action('q4i_clinic_preset_applied', $presetKey);
    return true;
}

/**
 * Pure HMO vs Patient split billing math ensuring zero rounding penny loss.
 *
 * @param float $grossTotal
 * @param float $hmoCoveragePct
 * @return array
 */
function q4i_clinic_compute_hmo_split($grossTotal, $hmoCoveragePct)
{
    $gross = max(0.0, round((float) $grossTotal, 2));
    $pct   = min(100.0, max(0.0, (float) $hmoCoveragePct));

    $hmoShare     = round($gross * ($pct / 100), 2);
    $patientShare = max(0.0, round($gross - $hmoShare, 2));

    return [
        'gross_total'          => $gross,
        'hmo_coverage_pct'     => $pct,
        'hmo_share_amount'     => $hmoShare,
        'patient_share_amount' => $patientShare,
    ];
}

/**
 * Idempotently create all Q4I Clinic / Hospital tables using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_clinic_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_cln_hmos' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_hmos` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(160) NOT NULL,
            `code` varchar(40) NOT NULL,
            `default_coverage_pct` decimal(6,2) NOT NULL DEFAULT '80.00',
            `contact_email` varchar(150) DEFAULT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `billing_client_id` int NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_patients' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_patients` (
            `id` int NOT NULL AUTO_INCREMENT,
            `mrn` varchar(40) NOT NULL,
            `portal_token` varchar(64) NOT NULL,
            `clientid` int NOT NULL DEFAULT '0',
            `full_name` varchar(160) NOT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `gender` varchar(20) NOT NULL DEFAULT 'unknown',
            `date_of_birth` date DEFAULT NULL,
            `blood_group` varchar(10) DEFAULT NULL,
            `genotype` varchar(10) DEFAULT NULL,
            `allergies` text,
            `chronic_conditions` text,
            `emergency_contact_name` varchar(150) DEFAULT NULL,
            `emergency_contact_phone` varchar(60) DEFAULT NULL,
            `hmo_id` int NOT NULL DEFAULT '0',
            `hmo_enrollee_id` varchar(100) DEFAULT NULL,
            `hmo_plan_tier` varchar(80) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `mrn` (`mrn`),
            UNIQUE KEY `portal_token` (`portal_token`),
            KEY `hmo_id` (`hmo_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_doctors' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_doctors` (
            `id` int NOT NULL AUTO_INCREMENT,
            `staff_id` int NOT NULL DEFAULT '0',
            `full_name` varchar(150) NOT NULL,
            `specialty` varchar(120) NOT NULL DEFAULT 'General Practice',
            `consultation_fee` decimal(15,2) NOT NULL DEFAULT '10000.00',
            `room_label` varchar(60) DEFAULT 'Consult 1',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_appointments' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_appointments` (
            `id` int NOT NULL AUTO_INCREMENT,
            `appt_code` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `doctor_id` int NOT NULL DEFAULT '0',
            `appt_date` date NOT NULL,
            `appt_time` varchar(20) NOT NULL DEFAULT '09:00',
            `visit_type` varchar(30) NOT NULL DEFAULT 'walk_in',
            `queue_number` int NOT NULL DEFAULT '0',
            `queue_status` varchar(30) NOT NULL DEFAULT 'waiting',
            `chief_complaint` varchar(255) DEFAULT NULL,
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `appt_code` (`appt_code`),
            KEY `appt_date` (`appt_date`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_encounters' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_encounters` (
            `id` int NOT NULL AUTO_INCREMENT,
            `encounter_code` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `appointment_id` int NOT NULL DEFAULT '0',
            `doctor_id` int NOT NULL DEFAULT '0',
            `visit_date` datetime NOT NULL,
            `temp_c` varchar(20) DEFAULT NULL,
            `bp_systolic` int DEFAULT NULL,
            `bp_diastolic` int DEFAULT NULL,
            `pulse_bpm` int DEFAULT NULL,
            `weight_kg` varchar(20) DEFAULT NULL,
            `spo2_pct` varchar(20) DEFAULT NULL,
            `subjective_notes` text,
            `objective_notes` text,
            `assessment_diagnosis` text,
            `plan_notes` text,
            `follow_up_date` date DEFAULT NULL,
            `created_by` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `encounter_code` (`encounter_code`),
            KEY `patient_id` (`patient_id`),
            KEY `appointment_id` (`appointment_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_prescriptions' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_prescriptions` (
            `id` int NOT NULL AUTO_INCREMENT,
            `encounter_id` int NOT NULL,
            `patient_id` int NOT NULL,
            `drug_name` varchar(180) NOT NULL,
            `warehouse_item_id` int NOT NULL DEFAULT '0',
            `dosage` varchar(100) DEFAULT NULL,
            `frequency` varchar(100) DEFAULT NULL,
            `qty` int NOT NULL DEFAULT '1',
            `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `line_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `dispensed` tinyint(1) NOT NULL DEFAULT '0',
            `dispensed_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `encounter_id` (`encounter_id`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_lab_orders' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_lab_orders` (
            `id` int NOT NULL AUTO_INCREMENT,
            `encounter_id` int NOT NULL,
            `patient_id` int NOT NULL,
            `test_name` varchar(180) NOT NULL,
            `category` varchar(60) NOT NULL DEFAULT 'Laboratory',
            `price` decimal(15,2) NOT NULL DEFAULT '0.00',
            `status` varchar(30) NOT NULL DEFAULT 'ordered',
            `result_summary` text,
            `result_file` varchar(255) DEFAULT NULL,
            `reported_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `encounter_id` (`encounter_id`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_bills' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_bills` (
            `id` int NOT NULL AUTO_INCREMENT,
            `bill_number` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `encounter_id` int NOT NULL DEFAULT '0',
            `hmo_id` int NOT NULL DEFAULT '0',
            `hmo_auth_code` varchar(100) DEFAULT NULL,
            `gross_total` decimal(15,2) NOT NULL DEFAULT '0.00',
            `hmo_coverage_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
            `hmo_share_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `patient_share_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `patient_paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `patient_payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `hmo_claim_status` varchar(30) NOT NULL DEFAULT 'none',
            `patient_perfex_invoice_id` int NOT NULL DEFAULT '0',
            `hmo_perfex_invoice_id` int NOT NULL DEFAULT '0',
            `line_items_json` text,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `bill_number` (`bill_number`),
            KEY `patient_id` (`patient_id`),
            KEY `hmo_id` (`hmo_id`),
            KEY `patient_perfex_invoice_id` (`patient_perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_wards' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_wards` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(120) NOT NULL,
            `total_beds` int NOT NULL DEFAULT '6',
            `daily_bed_rate` decimal(15,2) NOT NULL DEFAULT '25000.00',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_cln_admissions' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_cln_admissions` (
            `id` int NOT NULL AUTO_INCREMENT,
            `admission_code` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `ward_id` int NOT NULL,
            `bed_label` varchar(40) NOT NULL,
            `doctor_id` int NOT NULL DEFAULT '0',
            `admitted_at` datetime NOT NULL,
            `discharged_at` datetime DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'admitted',
            `daily_notes` text,
            `discharge_summary` text,
            PRIMARY KEY (`id`),
            UNIQUE KEY `admission_code` (`admission_code`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_clinic_db_version', Q4I_CLINIC_DB_VERSION);
}

/**
 * Idempotently seed default options, common Nigerian HMOs, starter Doctor, and starter Ward.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_clinic_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaults = [
        'q4i_cln_active_preset'      => 'polyclinic_pharmacy',
        'q4i_cln_practice_mode'      => 'polyclinic',
        'q4i_cln_enable_pharmacy'    => '1',
        'q4i_cln_enable_lab'         => '1',
        'q4i_cln_enable_hmo'         => '1',
        'q4i_cln_enable_wards'       => '1',
        'q4i_cln_dispense_mode'      => 'warehouse_pharmacy',
        'q4i_cln_enable_public_book' => '1',
        'q4i_cln_onboarding_done'    => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }

    if ($CI->db->count_all_results($p . 'q4i_cln_hmos') === 0) {
        $hmos = [
            ['name' => 'Reliance HMO', 'code' => 'RELIANCE', 'default_coverage_pct' => 90.00, 'is_active' => 1],
            ['name' => 'Hygeia HMO',   'code' => 'HYGEIA',   'default_coverage_pct' => 80.00, 'is_active' => 1],
            ['name' => 'AXA Mansard Health', 'code' => 'AXA', 'default_coverage_pct' => 85.00, 'is_active' => 1],
        ];
        foreach ($hmos as $h) {
            $CI->db->insert($p . 'q4i_cln_hmos', $h);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_cln_doctors') === 0) {
        $CI->db->insert($p . 'q4i_cln_doctors', [
            'full_name'        => 'Dr. Adewale Medical Officer',
            'specialty'        => 'General Practice / Family Medicine',
            'consultation_fee' => 10000.00,
            'room_label'       => 'Consult Room 1',
            'is_active'        => 1,
        ]);
    }

    if ($CI->db->count_all_results($p . 'q4i_cln_wards') === 0) {
        $CI->db->insert($p . 'q4i_cln_wards', [
            'name'           => 'General Observation & Private Ward',
            'total_beds'     => 8,
            'daily_bed_rate' => 25000.00,
            'is_active'      => 1,
        ]);
    }
}

function q4i_clinic_warehouse_available()
{
    $CI = &get_instance();
    $p = db_prefix();
    return $CI->db->table_exists($p . 'items') && $CI->db->table_exists($p . 'inventory_manage');
}

function q4i_clinic_upload_path($subdir = 'lab_results')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'lab_results';
    $defaultPath = FCPATH . 'uploads/q4i_clinic/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_clinic_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_clinic_upload_url($filename, $subdir = 'lab_results')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_clinic_upload_path($subdir);
    $rel  = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_clinic_render_qr_svg($url, $size = 4)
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

function q4i_clinic_money($amount)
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
