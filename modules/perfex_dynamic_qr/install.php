<?php
defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

// 1. Create table for dynamic QR records
if (!$CI->db->table_exists(db_prefix() . 'dynamic_qrs')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . "dynamic_qrs` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `slug` VARCHAR(64) NOT NULL,
      `type` ENUM('marketing', 'staff') NOT NULL DEFAULT 'marketing',
      `staff_id` INT(11) DEFAULT NULL,
      `title` VARCHAR(191) NOT NULL,
      `target_url` TEXT DEFAULT NULL,
      `logo_path` VARCHAR(255) DEFAULT NULL,
      `qr_styling` LONGTEXT DEFAULT NULL,
      `total_scans` INT(11) NOT NULL DEFAULT 0,
      `is_active` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` DATETIME NOT NULL,
      `updated_at` DATETIME NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `slug_unique` (`slug`),
      KEY `staff_id_idx` (`staff_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ';');
}

// 2. Create table for scan analytics
if (!$CI->db->table_exists(db_prefix() . 'dynamic_qr_scans')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . "dynamic_qr_scans` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `qr_id` INT(11) NOT NULL,
      `ip_address` VARCHAR(45) DEFAULT NULL,
      `user_agent` TEXT DEFAULT NULL,
      `device_type` VARCHAR(30) DEFAULT 'Unknown',
      `scanned_at` DATETIME NOT NULL,
      PRIMARY KEY (`id`),
      KEY `qr_id_idx` (`qr_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ';');
}

// 3. Ensure a lead source for "NFC / QR Card" exists in Perfex CRM
$CI->db->where('name', 'NFC / QR Business Card');
$existing_source = $CI->db->get(db_prefix() . 'leads_sources')->row();
if (!$existing_source) {
    $CI->db->insert(db_prefix() . 'leads_sources', [
        'name' => 'NFC / QR Business Card'
    ]);
}

// 4. Ensure upload folder exists for custom QR logos
$upload_dir = get_upload_path_by_type('dynamic_qr');
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// 5. Ensure existing records default to active
if ($CI->db->table_exists(db_prefix() . 'dynamic_qrs')) {
    $CI->db->query('UPDATE `' . db_prefix() . 'dynamic_qrs` SET `is_active` = 1 WHERE `is_active` = 0 OR `is_active` IS NULL;');
}
