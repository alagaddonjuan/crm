<?php

defined('BASEPATH') or exit('No direct script access allowed');

define('Q4I_PHYSIO_DB_VERSION', '1.0.0');

/**
 * 3-Mode Physiotherapy & Rehab Practice Onboarding Presets.
 *
 * @return array
 */
function q4i_physio_presets()
{
    return [
        'solo_physio' => [
            'key'         => 'solo_physio',
            'title'       => _l('q4i_phy_preset_solo_title'),
            'description' => _l('q4i_phy_preset_solo_desc'),
            'badge'       => 'Solo Physio / Mobile Home Care',
            'color'       => '#0878F8',
            'settings'    => [
                'q4i_phy_active_preset'      => 'solo_physio',
                'q4i_phy_practice_mode'      => 'solo',
                'q4i_phy_enable_packages'    => '0',
                'q4i_phy_enable_hep'         => '1',
                'q4i_phy_enable_modalities'  => '0',
                'q4i_phy_enable_corporate'   => '0',
                'q4i_phy_enable_public_book' => '1',
            ],
        ],
        'rehab_studio' => [
            'key'         => 'rehab_studio',
            'title'       => _l('q4i_phy_preset_studio_title'),
            'description' => _l('q4i_phy_preset_studio_desc'),
            'badge'       => 'Most Popular — Session Packs + HEP Portal',
            'color'       => '#10B981',
            'settings'    => [
                'q4i_phy_active_preset'      => 'rehab_studio',
                'q4i_phy_practice_mode'      => 'studio',
                'q4i_phy_enable_packages'    => '1',
                'q4i_phy_enable_hep'         => '1',
                'q4i_phy_enable_modalities'  => '0',
                'q4i_phy_enable_corporate'   => '0',
                'q4i_phy_enable_public_book' => '1',
            ],
        ],
        'sports_rehab_center' => [
            'key'         => 'sports_rehab_center',
            'title'       => _l('q4i_phy_preset_center_title'),
            'description' => _l('q4i_phy_preset_center_desc'),
            'badge'       => 'Full Sports Med Center + Equipment Bays + HMO',
            'color'       => '#7C3AED',
            'settings'    => [
                'q4i_phy_active_preset'      => 'sports_rehab_center',
                'q4i_phy_practice_mode'      => 'center',
                'q4i_phy_enable_packages'    => '1',
                'q4i_phy_enable_hep'         => '1',
                'q4i_phy_enable_modalities'  => '1',
                'q4i_phy_enable_corporate'   => '1',
                'q4i_phy_enable_public_book' => '1',
            ],
        ],
    ];
}

function q4i_physio_get_settings()
{
    return [
        'active_preset'      => get_option('q4i_phy_active_preset') ?: 'rehab_studio',
        'practice_mode'      => get_option('q4i_phy_practice_mode') ?: 'studio',
        'enable_packages'    => get_option('q4i_phy_enable_packages') !== '0',
        'enable_hep'         => get_option('q4i_phy_enable_hep') !== '0',
        'enable_modalities'  => get_option('q4i_phy_enable_modalities') === '1',
        'enable_corporate'   => get_option('q4i_phy_enable_corporate') === '1',
        'enable_public_book' => get_option('q4i_phy_enable_public_book') !== '0',
        'walkin_client_id'   => (int) get_option('q4i_phy_walkin_client_id'),
        'onboarding_done'    => get_option('q4i_phy_onboarding_done') == '1',
    ];
}

function q4i_physio_apply_preset($presetKey)
{
    $presets = q4i_physio_presets();
    if (!isset($presets[$presetKey])) {
        return false;
    }
    foreach ($presets[$presetKey]['settings'] as $k => $v) {
        update_option($k, (string) $v);
    }
    update_option('q4i_phy_onboarding_done', '1');
    hooks()->do_action('q4i_physio_preset_applied', $presetKey);
    return true;
}

/**
 * Pure session package credit balance calculation.
 *
 * @param int $sessionsTotal
 * @param int $sessionsUsed
 * @return array
 */
function q4i_physio_compute_package_credit($sessionsTotal, $sessionsUsed)
{
    $total     = max(0, (int) $sessionsTotal);
    $used      = min($total, max(0, (int) $sessionsUsed));
    $remaining = max(0, $total - $used);
    $pct       = $total > 0 ? round(($used / $total) * 100, 1) : 0.0;

    return [
        'sessions_total'     => $total,
        'sessions_used'      => $used,
        'sessions_remaining' => $remaining,
        'utilization_pct'    => $pct,
    ];
}

/**
 * Pure HMO / Corporate Sponsor vs Patient split billing math.
 *
 * @param float $grossTotal
 * @param float $sponsorCoveragePct
 * @return array
 */
function q4i_physio_compute_split($grossTotal, $sponsorCoveragePct)
{
    $gross = max(0.0, round((float) $grossTotal, 2));
    $pct   = min(100.0, max(0.0, (float) $sponsorCoveragePct));

    $sponsorShare = round($gross * ($pct / 100), 2);
    $patientShare = max(0.0, round($gross - $sponsorShare, 2));

    return [
        'gross_total'          => $gross,
        'sponsor_coverage_pct' => $pct,
        'sponsor_share_amount' => $sponsorShare,
        'patient_share_amount' => $patientShare,
    ];
}

/**
 * Idempotently create all Q4I Physiotherapy & Rehab tables using tenant db_prefix().
 *
 * @param object|null $CI
 * @return void
 */
function q4i_physio_install_schema($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $charset = $CI->db->char_set ?: 'utf8mb4';
    $p = db_prefix();

    $queries = [
        'q4i_phy_sponsors' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_sponsors` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(160) NOT NULL,
            `code` varchar(40) NOT NULL,
            `sponsor_type` varchar(40) NOT NULL DEFAULT 'hmo',
            `default_coverage_pct` decimal(6,2) NOT NULL DEFAULT '80.00',
            `contact_email` varchar(150) DEFAULT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `billing_client_id` int NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_patients' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_patients` (
            `id` int NOT NULL AUTO_INCREMENT,
            `patient_code` varchar(40) NOT NULL,
            `portal_token` varchar(64) NOT NULL,
            `clientid` int NOT NULL DEFAULT '0',
            `full_name` varchar(160) NOT NULL,
            `phone` varchar(60) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `gender` varchar(20) NOT NULL DEFAULT 'unknown',
            `date_of_birth` date DEFAULT NULL,
            `occupation_sport` varchar(120) DEFAULT NULL,
            `medical_precautions` text,
            `sponsor_id` int NOT NULL DEFAULT '0',
            `sponsor_member_id` varchar(100) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `patient_code` (`patient_code`),
            UNIQUE KEY `portal_token` (`portal_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_therapists' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_therapists` (
            `id` int NOT NULL AUTO_INCREMENT,
            `staff_id` int NOT NULL DEFAULT '0',
            `full_name` varchar(150) NOT NULL,
            `specialty` varchar(120) NOT NULL DEFAULT 'Musculoskeletal & Sports Physio',
            `session_fee` decimal(15,2) NOT NULL DEFAULT '15000.00',
            `treatment_bay` varchar(60) DEFAULT 'Rehab Bay 1',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_cases' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_cases` (
            `id` int NOT NULL AUTO_INCREMENT,
            `case_code` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `therapist_id` int NOT NULL DEFAULT '0',
            `title` varchar(180) NOT NULL,
            `body_region` varchar(80) NOT NULL DEFAULT 'Lumbar Spine',
            `referring_doctor` varchar(140) DEFAULT NULL,
            `injury_date` date DEFAULT NULL,
            `baseline_pain_vas` int NOT NULL DEFAULT '6',
            `baseline_rom_deg` int NOT NULL DEFAULT '0',
            `target_rom_deg` int NOT NULL DEFAULT '120',
            `primary_joint_metric` varchar(100) DEFAULT 'Active ROM (Degrees)',
            `rehab_goal` text,
            `status` varchar(30) NOT NULL DEFAULT 'active',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `case_code` (`case_code`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_packages' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_packages` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(150) NOT NULL,
            `session_count` int NOT NULL DEFAULT '6',
            `price` decimal(15,2) NOT NULL DEFAULT '75000.00',
            `validity_days` int NOT NULL DEFAULT '90',
            `description` text,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_patient_packages' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_patient_packages` (
            `id` int NOT NULL AUTO_INCREMENT,
            `enrollment_code` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `package_id` int NOT NULL,
            `case_id` int NOT NULL DEFAULT '0',
            `package_name` varchar(150) NOT NULL,
            `sessions_total` int NOT NULL DEFAULT '0',
            `sessions_used` int NOT NULL DEFAULT '0',
            `gross_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `sponsor_id` int NOT NULL DEFAULT '0',
            `sponsor_coverage_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
            `sponsor_share_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `patient_share_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
            `sponsor_claim_status` varchar(30) NOT NULL DEFAULT 'none',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `sponsor_perfex_invoice_id` int NOT NULL DEFAULT '0',
            `expires_at` date DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'active',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `enrollment_code` (`enrollment_code`),
            KEY `patient_id` (`patient_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_modalities' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_modalities` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(140) NOT NULL,
            `bay_code` varchar(40) NOT NULL,
            `category` varchar(80) NOT NULL DEFAULT 'Electrotherapy',
            `surcharge_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `status` varchar(30) NOT NULL DEFAULT 'available',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `bay_code` (`bay_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_appointments' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_appointments` (
            `id` int NOT NULL AUTO_INCREMENT,
            `appt_code` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `case_id` int NOT NULL DEFAULT '0',
            `therapist_id` int NOT NULL DEFAULT '0',
            `modality_id` int NOT NULL DEFAULT '0',
            `appt_date` date NOT NULL,
            `appt_time` varchar(20) NOT NULL DEFAULT '09:00',
            `session_type` varchar(40) NOT NULL DEFAULT 'rehab_session',
            `status` varchar(30) NOT NULL DEFAULT 'scheduled',
            `notes` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `appt_code` (`appt_code`),
            KEY `appt_date` (`appt_date`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_sessions' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_sessions` (
            `id` int NOT NULL AUTO_INCREMENT,
            `session_code` varchar(40) NOT NULL,
            `patient_id` int NOT NULL,
            `case_id` int NOT NULL,
            `appointment_id` int NOT NULL DEFAULT '0',
            `therapist_id` int NOT NULL DEFAULT '0',
            `modality_id` int NOT NULL DEFAULT '0',
            `patient_package_id` int NOT NULL DEFAULT '0',
            `package_deducted` tinyint(1) NOT NULL DEFAULT '0',
            `session_date` datetime NOT NULL,
            `pre_pain_vas` int NOT NULL DEFAULT '5',
            `post_pain_vas` int NOT NULL DEFAULT '3',
            `measured_rom_deg` int NOT NULL DEFAULT '0',
            `muscle_strength_grade` varchar(20) DEFAULT '4/5',
            `treatment_modalities` text,
            `subjective_notes` text,
            `objective_notes` text,
            `plan_notes` text,
            `session_fee` decimal(15,2) NOT NULL DEFAULT '0.00',
            `payment_status` varchar(30) NOT NULL DEFAULT 'package_covered',
            `perfex_invoice_id` int NOT NULL DEFAULT '0',
            `attachment_file` varchar(255) DEFAULT NULL,
            `created_by` int NOT NULL DEFAULT '0',
            `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `session_code` (`session_code`),
            KEY `patient_id` (`patient_id`),
            KEY `case_id` (`case_id`),
            KEY `perfex_invoice_id` (`perfex_invoice_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_exercises' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_exercises` (
            `id` int NOT NULL AUTO_INCREMENT,
            `name` varchar(150) NOT NULL,
            `body_region` varchar(80) NOT NULL DEFAULT 'General',
            `default_sets` int NOT NULL DEFAULT '3',
            `default_reps` int NOT NULL DEFAULT '10',
            `hold_seconds` int NOT NULL DEFAULT '5',
            `instructions` text,
            `video_url` varchar(255) DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_case_exercises' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_case_exercises` (
            `id` int NOT NULL AUTO_INCREMENT,
            `case_id` int NOT NULL,
            `patient_id` int NOT NULL,
            `exercise_id` int NOT NULL,
            `sets` int NOT NULL DEFAULT '3',
            `reps` int NOT NULL DEFAULT '10',
            `hold_seconds` int NOT NULL DEFAULT '5',
            `frequency_text` varchar(80) NOT NULL DEFAULT 'Twice daily',
            `therapist_cue` varchar(255) DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `assigned_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `case_id` (`case_id`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",

        'q4i_phy_home_logs' => "CREATE TABLE IF NOT EXISTS `{$p}q4i_phy_home_logs` (
            `id` int NOT NULL AUTO_INCREMENT,
            `patient_id` int NOT NULL,
            `case_id` int NOT NULL,
            `home_pain_vas` int NOT NULL DEFAULT '4',
            `exercises_completed` int NOT NULL DEFAULT '0',
            `patient_feedback` varchar(255) DEFAULT NULL,
            `logged_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `case_id` (`case_id`),
            KEY `patient_id` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
    ];

    foreach ($queries as $suffix => $sql) {
        if (!$CI->db->table_exists($p . $suffix)) {
            $CI->db->query($sql);
        }
    }

    update_option('q4i_physio_db_version', Q4I_PHYSIO_DB_VERSION);
}

/**
 * Seed default Physio presets, therapists, packages, equipment bays, exercises, and sponsors.
 *
 * @param object|null $CI
 * @return void
 */
function q4i_physio_seed_defaults($CI = null)
{
    if (!$CI) {
        $CI = &get_instance();
    }
    $p = db_prefix();

    $defaults = [
        'q4i_phy_active_preset'      => 'rehab_studio',
        'q4i_phy_practice_mode'      => 'studio',
        'q4i_phy_enable_packages'    => '1',
        'q4i_phy_enable_hep'         => '1',
        'q4i_phy_enable_modalities'  => '0',
        'q4i_phy_enable_corporate'   => '0',
        'q4i_phy_enable_public_book' => '1',
        'q4i_phy_onboarding_done'    => '0',
    ];
    foreach ($defaults as $k => $v) {
        add_option($k, $v);
    }

    if ($CI->db->count_all_results($p . 'q4i_phy_therapists') === 0) {
        $CI->db->insert($p . 'q4i_phy_therapists', [
            'full_name'     => 'PT. Chinedu Lead Physiotherapist',
            'specialty'     => 'Orthopedic & Sports Rehab',
            'session_fee'   => 15000.00,
            'treatment_bay' => 'Rehab Suite 1',
            'is_active'     => 1,
        ]);
    }

    if ($CI->db->count_all_results($p . 'q4i_phy_packages') === 0) {
        $packs = [
            ['name' => '6-Session Acute Recovery Pack', 'session_count' => 6,  'price' => 75000.00,  'validity_days' => 60,  'description' => 'Ideal for sprains, acute back stiffness, and neck tension.', 'is_active' => 1],
            ['name' => '10-Session Post-Op Rehab Pack', 'session_count' => 10, 'price' => 120000.00, 'validity_days' => 90,  'description' => 'Structured ACL, rotator cuff, and post-fracture mobility plan.', 'is_active' => 1],
            ['name' => '12-Session Spine & Sports Pack', 'session_count' => 12, 'price' => 138000.00, 'validity_days' => 120, 'description' => 'Full disc decompression, core stabilization & return-to-sport.', 'is_active' => 1],
        ];
        foreach ($packs as $pk) {
            $CI->db->insert($p . 'q4i_phy_packages', $pk);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_phy_modalities') === 0) {
        $bays = [
            ['name' => 'Shockwave Therapy Unit 1', 'bay_code' => 'ESWT-01', 'category' => 'Shockwave / Tendon', 'surcharge_fee' => 8000.00, 'status' => 'available', 'is_active' => 1],
            ['name' => 'Ultrasound + TENS Bay A',  'bay_code' => 'UST-A',   'category' => 'Electrotherapy',     'surcharge_fee' => 3000.00, 'status' => 'available', 'is_active' => 1],
            ['name' => 'Spinal Traction & Decompression', 'bay_code' => 'TRAC-01', 'category' => 'Spine Bay', 'surcharge_fee' => 5000.00, 'status' => 'available', 'is_active' => 1],
        ];
        foreach ($bays as $b) {
            $CI->db->insert($p . 'q4i_phy_modalities', $b);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_phy_exercises') === 0) {
        $exercises = [
            ['name' => 'Isometric Quad Sets',       'body_region' => 'Knee',          'default_sets' => 3, 'default_reps' => 12, 'hold_seconds' => 6, 'instructions' => 'Tighten front thigh muscle pushing back of knee gently into towel.', 'is_active' => 1],
            ['name' => 'Heel Slides (Supine ROM)',  'body_region' => 'Knee',          'default_sets' => 3, 'default_reps' => 15, 'hold_seconds' => 3, 'instructions' => 'Slowly slide heel toward buttock to pain-free limit, hold, and straighten.', 'is_active' => 1],
            ['name' => 'McKenzie Prone Press-Up',   'body_region' => 'Lumbar Spine',  'default_sets' => 3, 'default_reps' => 10, 'hold_seconds' => 5, 'instructions' => 'Keep hips relaxed on mat while pressing upper chest up with arms.', 'is_active' => 1],
            ['name' => 'Pendulum Codman Swings',    'body_region' => 'Shoulder',      'default_sets' => 2, 'default_reps' => 15, 'hold_seconds' => 0, 'instructions' => 'Lean forward supporting good arm on table and gently circle sore arm.', 'is_active' => 1],
            ['name' => 'Glute Bridge Isometric',    'body_region' => 'Hip / Lumbar',  'default_sets' => 3, 'default_reps' => 10, 'hold_seconds' => 5, 'instructions' => 'Squeeze glutes and lift hips level with knees without arching lower back.', 'is_active' => 1],
        ];
        foreach ($exercises as $ex) {
            $CI->db->insert($p . 'q4i_phy_exercises', $ex);
        }
    }

    if ($CI->db->count_all_results($p . 'q4i_phy_sponsors') === 0) {
        $sponsors = [
            ['name' => 'Reliance HMO (Physio Cover)', 'code' => 'REL-PHY', 'sponsor_type' => 'hmo', 'default_coverage_pct' => 80.00, 'is_active' => 1],
            ['name' => 'AXA Mansard Health',          'code' => 'AXA-PHY', 'sponsor_type' => 'hmo', 'default_coverage_pct' => 85.00, 'is_active' => 1],
        ];
        foreach ($sponsors as $sp) {
            $CI->db->insert($p . 'q4i_phy_sponsors', $sp);
        }
    }
}

function q4i_physio_upload_path($subdir = 'assessments')
{
    $subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $subdir) ?: 'assessments';
    $defaultPath = FCPATH . 'uploads/q4i_physio/' . $subdir . '/';
    $path = hooks()->apply_filters('get_upload_path_by_type', $defaultPath, 'q4i_physio_' . $subdir);
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

function q4i_physio_upload_url($filename, $subdir = 'assessments')
{
    if (empty($filename)) {
        return '';
    }
    $path = q4i_physio_upload_path($subdir);
    $rel  = str_ireplace(str_replace('\\', '/', FCPATH), '', $path);
    return base_url(ltrim($rel, '/') . ltrim((string) $filename, '/'));
}

function q4i_physio_render_qr_svg($url, $size = 4)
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
 * Render an offline crisp inline SVG Pain VAS & Joint ROM Progress Chart.
 *
 * @param array $sessions Ordered oldest -> newest
 * @param int   $targetRom
 * @return string
 */
function q4i_physio_render_progress_svg($sessions, $targetRom = 120)
{
    if (empty($sessions)) {
        return '<div class="text-muted small">Log 1 or more treatment sessions to generate Pain VAS &amp; ROM progression curve.</div>';
    }

    $w = 540;
    $h = 180;
    $padL = 38;
    $padR = 42;
    $padT = 20;
    $padB = 28;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;

    $maxRom = max(90, (int) $targetRom);
    foreach ($sessions as $s) {
        $maxRom = max($maxRom, (int) ($s->measured_rom_deg ?? 0));
    }

    $count = count($sessions);
    $stepX = $count > 1 ? ($plotW / ($count - 1)) : 0;

    $painPts = [];
    $romPts  = [];
    $labels  = [];

    foreach (array_values($sessions) as $idx => $s) {
        $x = $count > 1 ? ($padL + $idx * $stepX) : ($padL + $plotW / 2);
        $vas = min(10, max(0, (int) ($s->post_pain_vas ?? 5)));
        $rom = max(0, (int) ($s->measured_rom_deg ?? 0));

        $yPain = $padT + $plotH - (($vas / 10) * $plotH);
        $yRom  = $padT + $plotH - (($rom / $maxRom) * $plotH);

        $painPts[] = ['x' => round($x, 1), 'y' => round($yPain, 1), 'val' => $vas];
        $romPts[]  = ['x' => round($x, 1), 'y' => round($yRom, 1),  'val' => $rom];
        $labels[]  = ['x' => round($x, 1), 'label' => 'S' . ($idx + 1)];
    }

    $painPoly = implode(' ', array_map(static function ($pt) {
        return $pt['x'] . ',' . $pt['y'];
    }, $painPts));
    $romPoly = implode(' ', array_map(static function ($pt) {
        return $pt['x'] . ',' . $pt['y'];
    }, $romPts));

    $svg  = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" height="180" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">';
    // Horizontal reference grid lines
    for ($g = 0; $g <= 2; $g++) {
        $gy = round($padT + ($plotH * $g / 2), 1);
        $svg .= '<line x1="' . $padL . '" y1="' . $gy . '" x2="' . ($w - $padR) . '" y2="' . $gy . '" stroke="#e2e8f0" stroke-dasharray="3,3" />';
    }
    if ($count > 1) {
        $svg .= '<polyline fill="none" stroke="#EF4444" stroke-width="2.5" points="' . $painPoly . '" />';
        $svg .= '<polyline fill="none" stroke="#0878F8" stroke-width="2.5" points="' . $romPoly . '" />';
    }
    foreach ($painPts as $pt) {
        $svg .= '<circle cx="' . $pt['x'] . '" cy="' . $pt['y'] . '" r="4" fill="#EF4444" />';
        $svg .= '<text x="' . $pt['x'] . '" y="' . ($pt['y'] - 6) . '" font-size="10" fill="#B91C1C" text-anchor="middle">' . $pt['val'] . '</text>';
    }
    foreach ($romPts as $pt) {
        $svg .= '<circle cx="' . $pt['x'] . '" cy="' . $pt['y'] . '" r="4" fill="#0878F8" />';
        $svg .= '<text x="' . $pt['x'] . '" y="' . ($pt['y'] + 13) . '" font-size="10" fill="#1D4ED8" text-anchor="middle">' . $pt['val'] . '°</text>';
    }
    foreach ($labels as $lb) {
        $svg .= '<text x="' . $lb['x'] . '" y="' . ($h - 8) . '" font-size="10" fill="#64748B" text-anchor="middle">' . $lb['label'] . '</text>';
    }
    $svg .= '<text x="' . $padL . '" y="13" font-size="10" fill="#EF4444" font-weight="bold">● Pain VAS (0–10)</text>';
    $svg .= '<text x="' . ($padL + 115) . '" y="13" font-size="10" fill="#0878F8" font-weight="bold">● Joint ROM (°)</text>';
    $svg .= '</svg>';

    return $svg;
}

function q4i_physio_money($amount)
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
