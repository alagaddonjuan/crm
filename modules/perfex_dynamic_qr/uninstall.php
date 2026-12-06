<?php
defined('BASEPATH') or exit('No direct script access allowed');

// To retain user data when upgrading or uninstalling, table drops can be commented out.
// If complete removal is desired:
/*
$CI = &get_instance();
$CI->db->query('DROP TABLE IF EXISTS `' . db_prefix() . 'dynamic_qr_scans`;');
$CI->db->query('DROP TABLE IF EXISTS `' . db_prefix() . 'dynamic_qrs`;');
*/
