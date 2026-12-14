<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Get staff id by email.
 *
 * @param string $email
 *
 * @return string staff id
 */
function get_staff_id_by_email($email)
{
    $CI = &get_instance();

    $staff = $CI->app_object_cache->get('staff-id-by-email-'.$email);

    if (!$staff) {
        $CI->db->where('email', $email);
        $q = $CI->db->select('staffid')->from(db_prefix().'staff')->get();
        $staff = ($q && is_object($q)) ? $q->row() : null;
        $CI->app_object_cache->add('staff-id-by-email-'.$email, $staff);
    }

    return ($staff && isset($staff->staffid)) ? $staff->staffid : 0;
}

/**
 * Format date for mailbox list view (Gmail-style)
 * - Today: Show only time (15:27)
 * - Last 7 days: Show day name (Tue, Wed)
 * - Older: Show short date (19/01, 18/01)
 * - Same year: Don't show year
 * - Different year: Show year (19/01/2025)
 *
 * @param string $datetime MySQL datetime string (2026-01-19 15:27:15)
 * @return string Formatted date
 */
function format_mailbox_date($datetime)
{
    if (empty($datetime) || $datetime == '0000-00-00 00:00:00') {
        return '-';
    }
    
    $date = strtotime($datetime);
    $now = time();
    $diff = $now - $date;
    
    // Today: Show only time (e.g., "15:27")
    if (date('Y-m-d', $date) == date('Y-m-d', $now)) {
        return date('H:i', $date);
    }
    
    // Yesterday: Show "Yesterday"
    $yesterday = strtotime('-1 day', $now);
    if (date('Y-m-d', $date) == date('Y-m-d', $yesterday)) {
        return 'Yesterday';
    }
    
    // Last 7 days: Show day name (e.g., "Mon", "Tue")
    if ($diff < 7 * 24 * 60 * 60) {
        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        return $days[date('w', $date)];
    }
    
    // Same year: Show short date without year (e.g., "19/01")
    if (date('Y', $date) == date('Y', $now)) {
        return date('d/m', $date);
    }
    
    // Different year: Show full short date with year (e.g., "19/01/2025")
    return date('d/m/Y', $date);
}

/**
 * Generate thread ID for email threading
 *
 * @param string $messageId
 * @param string $inReplyTo
 * @param string $references
 * @param string $subject
 * @param int $staffId
 * @return string
 */
function generate_thread_id($messageId, $inReplyTo, $references, $subject, $staffId)
{
    $CI = &get_instance();
    
    // If we have in_reply_to or references, use them to find the parent thread
    if (!empty($inReplyTo)) {
        // Find parent email by message_id
        $CI->db->where('message_id', $inReplyTo);
        $CI->db->where('to_staff_id', $staffId);
        $q = $CI->db->get(db_prefix() . 'mail_inbox');
        $parent = ($q && is_object($q)) ? $q->row() : null;
        if ($parent && !empty($parent->thread_id)) {
            return $parent->thread_id;
        }
    }
    
    // Check references for thread
    if (!empty($references)) {
        $refIds = explode(' ', trim($references));
        foreach ($refIds as $refId) {
            $refId = trim($refId);
            if (empty($refId)) continue;
            
            $CI->db->where('message_id', $refId);
            $CI->db->where('to_staff_id', $staffId);
            $q = $CI->db->get(db_prefix() . 'mail_inbox');
            $parent = ($q && is_object($q)) ? $q->row() : null;
            if ($parent && !empty($parent->thread_id)) {
                return $parent->thread_id;
            }
        }
    }
    
    // If this is a reply, try to find thread by normalized subject
    $normalized_subject = normalize_email_subject($subject);
    if (!empty($normalized_subject)) {
        $CI->db->where('to_staff_id', $staffId);
        $CI->db->group_start();
        $CI->db->like('subject', $normalized_subject, 'after');
        $CI->db->or_like('subject', 'Re: ' . $normalized_subject, 'after');
        $CI->db->or_like('subject', 'RE: ' . $normalized_subject, 'after');
        $CI->db->group_end();
        $q = $CI->db->get(db_prefix() . 'mail_inbox');
        $existing = ($q && is_object($q)) ? $q->row() : null;
        if ($existing && !empty($existing->thread_id)) {
            return $existing->thread_id;
        }
    }
    
    // Generate new thread ID based on message_id or normalized subject
    if (!empty($messageId)) {
        return md5($messageId . $staffId);
    }
    
    return md5($normalized_subject . $staffId);
}

/**
 * Normalize email subject for threading
 *
 * @param string $subject
 * @return string
 */
function normalize_email_subject($subject)
{
    // Remove Re:, Fwd:, Fw: prefixes and normalize whitespace
    $normalized = preg_replace('/^(re|fwd?|fw):\s*/i', '', $subject);
    $normalized = trim($normalized);
    return strtolower($normalized);
}

/**
 * Get staff email by id.
 *
 * @param string $email
 *
 * @return string staff id
 */
function get_staff_email_by_id($id)
{
    $CI = &get_instance();

    $staff = $CI->app_object_cache->get('staff-email-by-id-'.$id);

    if (!$staff) {
        $CI->db->where('staffid', $id);
        $staff = $CI->db->select('email')->from(db_prefix().'staff')->get()->row();
        $CI->app_object_cache->add('staff-email-by-id-'.$id, $staff);
    }

    return $staff ? $staff->email : '';
}

/**
 * Encrypt mail password for secure storage
 *
 * @param string $password
 *
 * @return string encrypted password
 */
function encrypt_mail_password($password)
{
    if (empty($password)) {
        return '';
    }

    $key = get_option('mailbox_encryption_key');
    if (empty($key)) {
        // Generate key if not exists
        $key = bin2hex(random_bytes(32));
        add_option('mailbox_encryption_key', $key);
    }

    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('AES-256-CBC'));
    $encrypted = openssl_encrypt($password, 'AES-256-CBC', hex2bin($key), 0, $iv);
    
    return base64_encode($encrypted . '::' . bin2hex($iv));
}

/**
 * Decrypt mail password
 *
 * @param string $encrypted
 *
 * @return string decrypted password
 */
function decrypt_mail_password($encrypted)
{
    if (empty($encrypted)) {
        return '';
    }

    $key = get_option('mailbox_encryption_key');
    if (empty($key)) {
        // Backward compatibility: if no key exists, assume it's plain text
        return $encrypted;
    }

    try {
        $data = base64_decode($encrypted);
        
        // Check if :: exists in decoded data (our encryption format)
        if (strpos($data, '::') === false) {
            // Backward compatibility: old format or plain text
            return $encrypted;
        }
        
        list($encrypted_data, $iv_hex) = explode('::', $data, 2);
        $iv = hex2bin($iv_hex);
        $decrypted = openssl_decrypt($encrypted_data, 'AES-256-CBC', hex2bin($key), 0, $iv);
        
        if ($decrypted === false) {
            // Decryption failed, return original
            return $encrypted;
        }
        
        return $decrypted;
    } catch (Exception $e) {
        // If decryption fails, return original (might be plain text)
        return $encrypted;
    } catch (Throwable $e) {
        return $encrypted;
    }
}

/**
 * Check for outbox attachment after inserting outbox to database.
 *
 * @param mixed $outbox_id
 *
 * @return mixed false if no attachment || array uploaded attachments
 */
function handle_mail_attachments($mail_id, $type = 'inbox', $index_name = 'attachments', $method='move')
{
    $path           = MAILBOX_MODULE_UPLOAD_FOLDER.'/'.$type.'/'.$mail_id.'/';

    $uploaded_files = [];

    if (isset($_FILES[$index_name])) {
        _file_attachments_index_fix($index_name);

        for ($i = 0; $i < count($_FILES[$index_name]['name']); ++$i) {
            hooks()->do_action('before_upload_outbox_attachment', $mail_id);
            if ($i <= 100) {
                // Get the temp file path
                $tmpFilePath = $_FILES[$index_name]['tmp_name'][$i];
                // Make sure we have a filepath
                if (!empty($tmpFilePath) && '' != $tmpFilePath) {
                    // Getting file extension
                    $extension          = strtolower(pathinfo($_FILES[$index_name]['name'][$i], PATHINFO_EXTENSION));
                    $allowed_extensions = explode(',', get_option('allowed_files'));
                    $allowed_extensions = array_map('trim', $allowed_extensions);
                    // Check for all cases if this extension is allowed
                    if (!in_array('.'.$extension, $allowed_extensions)) {
                        continue;
                    }
                    _maybe_create_upload_path($path);
                    $filename    = unique_filename($path, $_FILES[$index_name]['name'][$i]);
                    $filename    = str_replace(' ', '_', $filename);
                    $newFilePath = $path.$filename;
                    // Upload the file into the temp dir
                    if ('copy' == $method) {
                        if (copy($tmpFilePath, $newFilePath)) {
                            array_push($uploaded_files, [
                                    'file_name'  => $filename,
                                    'file_type'  => $_FILES[$index_name]['type'][$i],
                                    ]);
                        }
                    } else {
                        if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                            array_push($uploaded_files, [
                                    'file_name'  => $filename,
                                    'file_type'  => $_FILES[$index_name]['type'][$i],
                                    ]);
                        }
                    }
                }
            }
        }
    }
    if (count($uploaded_files) > 0) {
        return $uploaded_files;
    }

    return false;
}

/**
 * text limiter.
 *
 * @param string $str
 * @param int    $limit
 * @param string $end_char
 *
 * @return string
 */
function text_limiter($str, $limit = 100, $end_char = '&#8230;')
{
    if ('' === trim($str)) {
        return $str;
    }

    preg_match('/^\s*+(?:\S++\s*+){1,'.(int) $limit.'}/', $str, $matches);

    if (strlen($str) === strlen($matches[0])) {
        $end_char = '';
    }

    return rtrim($matches[0]).$end_char;
}

/**
 * Check whether column exists in a table
 * Custom function because Codeigniter is caching the tables and this is causing issues in migrations.
 *
 * @param string $column column name to check
 * @param string $table  table name to check
 *
 * @return bool
 */
function column_exists($column, $table)
{
    if (!startsWith($table, db_prefix())) {
        $table = db_prefix().$table;
    }

    $result = get_instance()->db->query('SHOW COLUMNS FROM '.$table." LIKE '".$column."';")->row();

    return (bool) $result;
}

/**
 * prepare imap email body html.
 *
 * @param string $body
 * @param int|null $staff_id Optional staff ID to check per-staff HTML preference
 *
 * @return string
 */
function prepare_imap_email_body_html($body, $staff_id = null)
{
    if (empty($body)) {
        return '';
    }
    
    // Trim message
    $body = trim($body);
    
    // Check if HTML is enabled (per-staff preference)
    $html_enabled = true; // Default to enabled
    if ($staff_id !== null) {
        static $staff_html_cache = [];
        if (array_key_exists($staff_id, $staff_html_cache)) {
            $html_enabled = $staff_html_cache[$staff_id];
        } else {
            $CI = &get_instance();
            if ($CI->db->field_exists('enable_html', db_prefix() . 'staff')) {
                $CI->db->select('enable_html');
                $CI->db->from(db_prefix() . 'staff');
                $CI->db->where('staffid', $staff_id);
                $q = $CI->db->get();
                $staff_setting = ($q && is_object($q)) ? $q->row() : null;
                if ($staff_setting && isset($staff_setting->enable_html) && $staff_setting->enable_html !== null) {
                    $html_enabled = ($staff_setting->enable_html == 1);
                }
            }
            $staff_html_cache[$staff_id] = $html_enabled;
        }
    }
    
    if ($html_enabled) {
        // HTML is enabled - sanitize but preserve HTML structure
        // Remove dangerous scripts and event handlers
        // Note: PHP preg_replace doesn't support 'g' flag, it replaces all by default
        $body = preg_replace('/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/is', '', $body);
        $body = preg_replace('/<iframe\b[^<]*(?:(?!<\/iframe>)<[^<]*)*<\/iframe>/is', '', $body);
        $body = preg_replace('/\son\w+\s*=\s*["\'][^"\']*["\']/i', '', $body);
        $body = preg_replace('/\son\w+\s*=\s*[^\s>]*/i', '', $body);
        $body = preg_replace('/javascript:/i', '', $body);
        
        // Allow CSS in <style> tags but sanitize
        // Note: Perfex CRM may strip style tags in views, but we'll preserve them here
    } else {
        // HTML is disabled - strip all HTML tags and convert to plain text
        $body = str_replace('&nbsp;', ' ', $body);
        
        // Remove style tags and their content (CSS)
        $body = preg_replace('/<style\b[^<]*(?:(?!<\/style>)<[^<]*)*<\/style>/is', '', $body);
        
        // Strip unwanted tags while allowing specific safe tags
        // We are only allowing a limited set of tags to prevent XSS attacks
        $allowed_tags = '<br><a><p><b><i><u><strong><em><ul><ol><li><blockquote><span><div><hr>';
        $body = strip_tags($body, $allowed_tags);

        // Remove dangerous inline event handlers or scripts
        $body = preg_replace('/<[^>]+(on\w+|javascript:|data:|<script|<iframe)[^>]*>/i', '', $body);
        
        // Remove any remaining style attributes
        $body = preg_replace('/\s*style\s*=\s*["\'][^"\']*["\']/i', '', $body);

        // Normalize new lines (convert them to <br> tags)
        $body = preg_replace("/[\r\n]+/", "\n", $body);
        $body = preg_replace('/\n(\s*\n)+/', '<br />', $body);
        $body = preg_replace('/\n/', '<br>', $body);
    }

    return $body;
}

/**
 * Process email rules for a newly inserted email
 *
 * @param int $email_id
 * @param array $email_data (from, subject, body, to, etc.)
 * @param int $staff_id
 * @return void
 */
/**
 * Process mailbox rules for a newly received email
 * This is the main function that should be called after an email is inserted
 *
 * @param int $email_id
 * @param int $staff_id
 * @param string $type ('inbox' or 'outbox')
 * @return void
 */
function process_mailbox_rules($email_id, $staff_id, $type = 'inbox')
{
    $CI = &get_instance();
    
    // Check if rules table exists
    if (!$CI->db->table_exists(db_prefix() . 'mail_rules')) {
        return;
    }
    
    // Load mailbox model if not already loaded
    if (!isset($CI->mailbox_model)) {
        $CI->load->model('mailbox_model');
    }
    
    // Get enabled rules for this staff member
    $rules = $CI->mailbox_model->get_rules($staff_id);
    if (empty($rules)) {
        return;
    }
    
    // Filter only enabled rules
    $enabled_rules = array_filter($rules, function($rule) {
        return isset($rule['enabled']) && $rule['enabled'] == 1;
    });
    
    if (empty($enabled_rules)) {
        return;
    }
    
    // Get email data
    $email = $CI->mailbox_model->get($email_id, $type);
    if (!$email) {
        log_activity('Email not found for rule processing. ID: ' . $email_id . ', Type: ' . $type, null);
        return;
    }
    
    // Processing rules (log removed to minimize activity log noise)
    
    // Process each rule
    foreach ($enabled_rules as $rule) {
        $conditions = json_decode($rule['conditions'], true);
        $actions = json_decode($rule['actions'], true);
        
        if (empty($conditions) || empty($actions)) {
            continue;
        }
        
        // Check if all conditions match
        $match = true;
        foreach ($conditions as $condition) {
            $field = isset($condition['field']) ? $condition['field'] : '';
            $operator = isset($condition['operator']) ? $condition['operator'] : '';
            $value = isset($condition['value']) ? strtolower(trim($condition['value'])) : '';
            
            if (empty($field) || empty($operator) || empty($value)) {
                $match = false;
                break;
            }
            
            // Get email field value
            $email_field_value = '';
            switch ($field) {
                case 'from':
                    $email_field_value = strtolower(isset($email->from_email) ? $email->from_email : (isset($email->sender_name) ? $email->sender_name : ''));
                    break;
                case 'subject':
                    $email_field_value = strtolower(isset($email->subject) ? $email->subject : '');
                    break;
                case 'body':
                    $email_field_value = strtolower(isset($email->body) ? strip_tags($email->body) : '');
                    break;
                case 'to':
                    $email_field_value = strtolower(isset($email->to) ? $email->to : '');
                    break;
            }
            
            // Check condition
            $condition_met = false;
            switch ($operator) {
                case 'contains':
                    $condition_met = (strpos($email_field_value, $value) !== false);
                    break;
                case 'not_contains':
                    $condition_met = (strpos($email_field_value, $value) === false);
                    break;
                case 'equals':
                    $condition_met = ($email_field_value === $value);
                    break;
                case 'starts_with':
                    $condition_met = (strpos($email_field_value, $value) === 0);
                    break;
                case 'ends_with':
                    $condition_met = (substr($email_field_value, -strlen($value)) === $value);
                    break;
            }
            
            if (!$condition_met) {
                $match = false;
                break;
            }
        }
        
        // If all conditions match, execute actions
        if ($match) {
            log_activity('Rule matched: ' . $rule['name'] . ' (Rule ID: ' . $rule['id'] . ') for email ID: ' . $email_id, null);
            
            foreach ($actions as $action) {
                $action_type = isset($action['type']) ? $action['type'] : '';
                $action_value = isset($action['value']) ? $action['value'] : '';
                
                if (empty($action_type)) {
                    continue;
                }
                
                switch ($action_type) {
                    case 'move_to_folder':
                        $update_data = ['folder' => $action_value];
                        if ($action_value === 'archive') {
                            $update_data['archived'] = 1;
                            $update_data['trash'] = 0;
                        } elseif ($action_value === 'trash') {
                            $update_data['trash'] = 1;
                            $update_data['archived'] = 0;
                        } else {
                            $update_data['archived'] = 0;
                            $update_data['trash'] = 0;
                        }
                        
                        // Map system folder to IMAP folder if possible
                        if (function_exists('get_mailbox_folders_to_sync')) {
                            $folders = get_mailbox_folders_to_sync();
                            $imap_folder_map = array_flip($folders);
                            if (isset($imap_folder_map[$action_value])) {
                                $update_data['imap_folder'] = $imap_folder_map[$action_value];
                            }
                        }
                        
                        $CI->db->where('id', $email_id);
                        $CI->db->update(db_prefix() . 'mail_' . $type, $update_data);
                        log_activity('Action: Moved email ID ' . $email_id . ' to folder: ' . $action_value, null);
                        break;
                        
                    case 'mark_as_read':
                        $CI->db->where('id', $email_id);
                        $CI->db->update(db_prefix() . 'mail_' . $type, ['read' => 1]);
                        log_activity('Action: Marked email ID ' . $email_id . ' as read', null);
                        break;
                        
                    case 'mark_as_important':
                        $CI->db->where('id', $email_id);
                        $CI->db->update(db_prefix() . 'mail_' . $type, ['important' => 1]);
                        log_activity('Action: Marked email ID ' . $email_id . ' as important', null);
                        break;
                        
                    case 'add_tag':
                        if (!empty($action_value)) {
                            $CI->mailbox_model->update_mail_tag($email_id, $action_value, $type);
                            log_activity('Action: Added tag ID ' . $action_value . ' to email ID ' . $email_id, null);
                        }
                        break;
                        
                    case 'delete':
                    case 'delete_email':
                        $CI->db->where('id', $email_id);
                        $CI->db->update(db_prefix() . 'mail_' . $type, ['trash' => 1]);
                        log_activity('Action: Deleted email ID ' . $email_id, null);
                        break;
                }
            }
            
            // Stop processing after first matching rule (can be changed to continue)
            break;
        }
    }
}

/**
 * Legacy function name for backward compatibility
 * @deprecated Use process_mailbox_rules() instead
 */
function process_email_rules($email_id, $email_data, $staff_id)
{
    $CI = &get_instance();
    
    // Check if rules table exists
    if (!$CI->db->table_exists(db_prefix() . 'mail_rules')) {
        return;
    }
    
    // Load mailbox model if not already loaded
    if (!isset($CI->mailbox_model)) {
        $CI->load->model('mailbox_model');
    }
    
    // Get enabled rules for this staff member
    $rules = $CI->mailbox_model->get_enabled_rules($staff_id);
    
    if (empty($rules)) {
        return;
    }
    
    // Process each rule in order
    foreach ($rules as $rule) {
        $conditions = json_decode($rule['conditions'], true);
        $actions = json_decode($rule['actions'], true);
        
        if (!is_array($conditions) || !is_array($actions)) {
            continue;
        }
        
        // Check if all conditions match
        $conditions_match = true;
        foreach ($conditions as $condition) {
            if (!isset($condition['field']) || !isset($condition['operator']) || !isset($condition['value'])) {
                $conditions_match = false;
                break;
            }
            
            $field = $condition['field'];
            $operator = $condition['operator'];
            $value = strtolower(trim($condition['value']));
            
            // Get field value from email data
            $field_value = '';
            switch ($field) {
                case 'from':
                    $field_value = strtolower(isset($email_data['from_email']) ? $email_data['from_email'] : (isset($email_data['from']) ? $email_data['from'] : ''));
                    break;
                case 'subject':
                    $field_value = strtolower(isset($email_data['subject']) ? $email_data['subject'] : '');
                    break;
                case 'body':
                    $field_value = strtolower(isset($email_data['body']) ? strip_tags($email_data['body']) : '');
                    break;
                case 'to':
                    $field_value = strtolower(isset($email_data['to']) ? $email_data['to'] : '');
                    break;
            }
            
            // Check condition
            $match = false;
            switch ($operator) {
                case 'contains':
                    $match = strpos($field_value, $value) !== false;
                    break;
                case 'not_contains':
                    $match = strpos($field_value, $value) === false;
                    break;
                case 'equals':
                    $match = $field_value == $value;
                    break;
                case 'starts_with':
                    $match = strpos($field_value, $value) === 0;
                    break;
                case 'ends_with':
                    $match = substr($field_value, -strlen($value)) === $value;
                    break;
            }
            
            if (!$match) {
                $conditions_match = false;
                break;
            }
        }
        
        // If conditions match, execute actions
        if ($conditions_match) {
            foreach ($actions as $action) {
                if (!isset($action['type'])) {
                    continue;
                }
                
                switch ($action['type']) {
                    case 'move_to_folder':
                        $folder = isset($action['value']) ? $action['value'] : '';
                        if ($folder == 'archive') {
                            $CI->db->where('id', $email_id);
                            $CI->db->update(db_prefix() . 'mail_inbox', ['archived' => 1]);
                        } elseif ($folder == 'trash') {
                            $CI->db->where('id', $email_id);
                            $CI->db->update(db_prefix() . 'mail_inbox', ['trash' => 1]);
                        }
                        break;
                    case 'mark_as_read':
                        $CI->db->where('id', $email_id);
                        $CI->db->update(db_prefix() . 'mail_inbox', ['read' => 1]);
                        break;
                    case 'mark_as_important':
                        $CI->db->where('id', $email_id);
                        $CI->db->update(db_prefix() . 'mail_inbox', ['important' => 1]);
                        break;
                    case 'add_tag':
                        $tag_id = isset($action['value']) ? (int)$action['value'] : 0;
                        if ($tag_id > 0) {
                            $CI->db->where('id', $email_id);
                            $CI->db->update(db_prefix() . 'mail_inbox', ['tagid' => $tag_id]);
                        }
                        break;
                    case 'delete':
                        $CI->db->where('id', $email_id);
                        $CI->db->update(db_prefix() . 'mail_inbox', ['trash' => 1]);
                        break;
                }
            }
            
            // Log rule execution
            log_activity('Email rule executed: ' . $rule['name'] . ' (Rule ID: ' . $rule['id'] . ', Email ID: ' . $email_id . ')', null);
            
            // Stop processing further rules if rule matched (optional - can be changed to continue)
            // break; // Uncomment to stop after first matching rule
        }
    }
}

/**
 * Get email attachments.
 *
 * @param int    $mail_id
 * @param string $type
 *
 * @return array
 */
function get_mail_attachment($mail_id, $type='inbox')
{
    $CI = &get_instance();
    $CI->db->where('mail_id', $mail_id);
    $CI->db->where('type', $type);

    return  $CI->db->get(db_prefix().'mail_attachment')->result_array();
}

/**
 * Get email tags.
 *
 * @param int    $active
 * @param string $type
 *
 * @return array
 */
function get_mail_tags($active = true)
{
    $CI = &get_instance();
    if ($active == true) {
        $CI->db->where('active', true);
    } else if ($active == false) {
        $CI->db->where('active', false);
    }

    return  $CI->db->get(db_prefix().'mail_tags')->result_array();
}

/**
 * Get email tags.
 *
 * @param int    $active
 * @param string $type
 *
 * @return array
 */
function get_mail_templates($active = true)
{
    $CI = &get_instance();
    $CI->db->where('language', 'english');
    if ($active == true) {
        $CI->db->where('active', true);
    } else if ($active == false) {
        $CI->db->where('active', false);
    }

    return $CI->db->get(db_prefix().'emailtemplates')->result_array();
}

function mailbox_get_leads($mailbox_id, $type = 'inbox', $is_string = true) {
    $lead_names = [];
    $lead_ids = [];
    $CI = &get_instance();
    $CI->db->where($type . '_id', $mailbox_id);
    $mail_conversations = $CI->db->get(db_prefix().'mail_conversation')->result_array();
    foreach ($mail_conversations as $mail_conversation) {
        $CI->db->where('id', $mail_conversation['lead_id']);
        $lead = $CI->db->get(db_prefix().'leads')->row();
        if ($lead) {
            if (!in_array($lead->name, $lead_names)) {
                $lead_names[] = $lead->name;
            }
            if (!in_array($lead->id, $lead_ids)) {
                $lead_ids[] = $lead->id;
            }
        }
    }
    if ($is_string) {
        return implode(", ", $lead_names);
    }
    return $lead_ids;
}

function mailbox_get_client_companies($mailbox_id, $type = 'inbox', $is_string = true) {
    $client_compaies = [];
    $client_ids = [];
    $CI = &get_instance();
    $CI->db->where($type . '_id', $mailbox_id);
    $mail_clients = $CI->db->get(db_prefix().'mail_clients')->result_array();
    foreach ($mail_clients as $mail_client) {
        $CI->db->where('userid', $mail_client['client_id']);
        $client = $CI->db->get(db_prefix().'clients')->row();
        if ($client) {
            if (!in_array($client->company, $client_compaies)) {
                $client_compaies[] = $client->company;
            }
            if (!in_array($client->userid, $client_ids)) {
                $client_ids[] = $client->userid;
            }
        }
    }
    if ($is_string) {
        return implode(", ", $client_compaies);
    }
    return $client_ids;
}

/**
 * Get folders to sync for multi-folder synchronization
 *
 * @param array|null $staff Optional staff record to check per-staff folder settings
 * @return array Array of [imap_folder => system_folder] mappings
 */
function get_mailbox_folders_to_sync($staff = null)
{
    $folders = [];
    
    // Always sync INBOX (prefer per-staff imap_folder_scan if set, then global option, then 'INBOX')
    $inbox_folder = (!empty($staff['imap_folder_scan']))
        ? trim($staff['imap_folder_scan'])
        : (get_option('mailbox_folder_scan') ?: 'INBOX');
    if (empty($inbox_folder)) {
        $inbox_folder = 'INBOX';
    }
    $folders[$inbox_folder] = 'inbox';
    
    // Get folder mappings from per-staff or global settings
    $sent_folder = !empty($staff['imap_sent_folder']) ? trim($staff['imap_sent_folder']) : get_option('mailbox_imap_sent_folder');
    if (!empty($sent_folder)) {
        $folders[$sent_folder] = 'sent';
    }
    
    $draft_folder = !empty($staff['imap_draft_folder']) ? trim($staff['imap_draft_folder']) : get_option('mailbox_imap_draft_folder');
    if (!empty($draft_folder)) {
        $folders[$draft_folder] = 'drafts';
    }
    
    $trash_folder = !empty($staff['imap_trash_folder']) ? trim($staff['imap_trash_folder']) : get_option('mailbox_imap_trash_folder');
    if (!empty($trash_folder)) {
        $folders[$trash_folder] = 'trash';
    }
    
    $spam_folder = !empty($staff['imap_spam_folder']) ? trim($staff['imap_spam_folder']) : get_option('mailbox_imap_spam_folder');
    if (!empty($spam_folder)) {
        $folders[$spam_folder] = 'spam';
    }
    
    $archive_folder = !empty($staff['imap_archive_folder']) ? trim($staff['imap_archive_folder']) : get_option('mailbox_imap_archive_folder');
    if (!empty($archive_folder)) {
        $folders[$archive_folder] = 'archive';
    }
    
    return $folders;
}

/**
 * Get last UID for a folder sync
 *
 * @param int $staff_id
 * @param string $folder_name
 * @return int
 */
function get_mailbox_folder_last_uid($staff_id, $folder_name)
{
    $CI = &get_instance();
    
    // Auto-create table if it doesn't exist (with disabled db_debug to prevent 500 crash)
    if (!$CI->db->table_exists(db_prefix() . 'mail_folder_sync')) {
        $prev_debug = $CI->db->db_debug;
        $CI->db->db_debug = false;
        try {
            $CI->db->query('CREATE TABLE `' . db_prefix() . 'mail_folder_sync` (
                `id` INT PRIMARY KEY AUTO_INCREMENT,
                `staff_id` INT NOT NULL,
                `folder_name` VARCHAR(100) NOT NULL,
                `last_uid` INT DEFAULT 0,
                `last_sync` DATETIME DEFAULT NULL,
                `sync_enabled` TINYINT(1) DEFAULT 1,
                UNIQUE KEY `staff_folder` (`staff_id`, `folder_name`),
                INDEX `idx_staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
        } catch (\Throwable $e) {
            // Ignore error
        }
        $CI->db->db_debug = $prev_debug;
        
        // If still does not exist, safely return 0 without dying
        if (!$CI->db->table_exists(db_prefix() . 'mail_folder_sync')) {
            return 0;
        }
    }
    
    $CI->db->where('staff_id', (int)$staff_id);
    $CI->db->where('folder_name', $folder_name);
    $q = $CI->db->get(db_prefix() . 'mail_folder_sync');
    $result = ($q && is_object($q)) ? $q->row() : null;
    
    return ($result && isset($result->last_uid)) ? (int)$result->last_uid : 0;
}

/**
 * Update last UID for a folder sync
 *
 * @param int $staff_id
 * @param string $folder_name
 * @param int $last_uid
 * @return bool
 */
function update_mailbox_folder_last_uid($staff_id, $folder_name, $last_uid)
{
    $CI = &get_instance();
    
    // Auto-create table if it doesn't exist (with disabled db_debug to prevent 500 crash)
    if (!$CI->db->table_exists(db_prefix() . 'mail_folder_sync')) {
        $prev_debug = $CI->db->db_debug;
        $CI->db->db_debug = false;
        try {
            $CI->db->query('CREATE TABLE `' . db_prefix() . 'mail_folder_sync` (
                `id` INT PRIMARY KEY AUTO_INCREMENT,
                `staff_id` INT NOT NULL,
                `folder_name` VARCHAR(100) NOT NULL,
                `last_uid` INT DEFAULT 0,
                `last_sync` DATETIME DEFAULT NULL,
                `sync_enabled` TINYINT(1) DEFAULT 1,
                UNIQUE KEY `staff_folder` (`staff_id`, `folder_name`),
                INDEX `idx_staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
        } catch (\Throwable $e) {
            // Ignore error
        }
        $CI->db->db_debug = $prev_debug;
        
        // If still does not exist, safely return false without dying
        if (!$CI->db->table_exists(db_prefix() . 'mail_folder_sync')) {
            return false;
        }
    }
    
    // Check if record exists
    $CI->db->where('staff_id', (int)$staff_id);
    $CI->db->where('folder_name', $folder_name);
    $q = $CI->db->get(db_prefix() . 'mail_folder_sync');
    $exists = ($q && is_object($q)) ? $q->row() : null;
    
    $data = [
        'last_uid' => (int)$last_uid,
        'last_sync' => date('Y-m-d H:i:s'),
        'sync_enabled' => 1,
    ];
    
    if ($exists) {
        $CI->db->where('staff_id', (int)$staff_id);
        $CI->db->where('folder_name', $folder_name);
        return $CI->db->update(db_prefix() . 'mail_folder_sync', $data);
    } else {
        $data['staff_id'] = (int)$staff_id;
        $data['folder_name'] = $folder_name;
        return $CI->db->insert(db_prefix() . 'mail_folder_sync', $data);
    }
}

/**
 * Clean email HTML body into a single-line plain text snippet for table preview
 * Strips <style>, <script>, <head>, orphaned CSS rules, HTML tags, and decodes entities (&nbsp;, etc.)
 *
 * @param string $body
 * @param int $max_length
 * @return string
 */
function clean_mailbox_body_snippet($body, $max_length = 80)
{
    if (empty($body) || !is_string($body)) {
        return '';
    }

    // 1. Remove <head>, <style>, <script>, <xml>, and HTML comments with their inner content
    $text = preg_replace('/<(head|style|script|xml|title)\b[^>]*>.*?<\/\1>/is', ' ', $body);
    $text = preg_replace('/<!--.*?-->/s', ' ', $text);

    // 2. Replace block breaks with spaces before stripping tags so words don't concatenate
    $text = preg_replace('/<(br|p|div|tr|li|h[1-6]|blockquote)\b[^>]*>/i', ' ', $text);

    // 3. Strip all remaining HTML tags
    $text = strip_tags($text);

    // 4. Decode HTML entities (run twice to catch double-encoded entities like &amp;nbsp;)
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // 5. Replace literal &nbsp; or UTF-8 non-breaking spaces (\xC2\xA0) with normal space
    $text = str_replace(["\xC2\xA0", '&nbsp;', '&NBSP;'], ' ', $text);

    // 6. Remove leading/inline orphaned CSS rule blocks (e.g. "P {margin-top:0;margin-bottom:0;}")
    $text = preg_replace('/(?:^|\s)(?:[a-zA-Z0-9_.\-#*:@,\s]{1,50}\{[^{}]*\})+/s', ' ', $text);

    // 7. Normalize whitespace to a single space
    $text = trim(preg_replace('/\s+/u', ' ', $text));

    if ($max_length > 0 && mb_strlen($text, 'UTF-8') > $max_length) {
        return trim(mb_substr($text, 0, $max_length, 'UTF-8')) . '...';
    }

    return $text;
}

/**
 * Check whether HTML email rendering is enabled for the given staff user.
 *
 * @param int|null $staff_id
 * @return bool
 */
function mailbox_is_staff_html_enabled($staff_id = null)
{
    static $staff_html_cache = [];

    if ($staff_id === null && function_exists('get_staff_user_id')) {
        $staff_id = (int)get_staff_user_id();
    } else {
        $staff_id = (int)$staff_id;
    }

    if ($staff_id > 0 && array_key_exists($staff_id, $staff_html_cache)) {
        return $staff_html_cache[$staff_id];
    }

    $html_enabled = true;
    $CI = &get_instance();
    if ($staff_id > 0 && isset($CI->db) && $CI->db->field_exists('enable_html', db_prefix() . 'staff')) {
        $CI->db->select('enable_html');
        $CI->db->from(db_prefix() . 'staff');
        $CI->db->where('staffid', $staff_id);
        $q = $CI->db->get();
        $row = ($q && is_object($q)) ? $q->row() : null;
        if ($row && isset($row->enable_html) && $row->enable_html !== null) {
            $html_enabled = ((int)$row->enable_html === 1);
        }
    }

    if ($staff_id > 0) {
        $staff_html_cache[$staff_id] = $html_enabled;
    }

    return $html_enabled;
}

/**
 * Strip bogus <br> tags foster-parented inside table structure by legacy nl2br_save_html() conversions
 * and collapse excessive blank break clusters before corporate signature tables.
 *
 * @param string $html
 * @return string
 */
function mailbox_strip_legacy_foster_breaks($html)
{
    if (!is_string($html) || $html === '') {
        return '';
    }

    // Remove <br> tags sitting directly between structural table tags (e.g. <table><br><tbody><br><tr>)
    $html = preg_replace('/(<(?:table|thead|tbody|tfoot|tr)\b[^>]*>)\s*(?:<br\s*\/?>\s*)+/i', '$1', $html);
    $html = preg_replace('/(?:<br\s*\/?>\s*)+(<\/?(?:tr|thead|tbody|tfoot)\b)/i', '$1', $html);

    // Collapse runs of 3+ <br> tags directly before <table or inside top-level spacer gaps
    $html = preg_replace('/(?:<br\s*\/?>\s*){3,}(?=<table\b)/i', '<br><br>', $html);

    return $html;
}

/**
 * Normalize outgoing email HTML from TinyMCE/plain text without corrupting multi-line HTML tables.
 *
 * @param string $body
 * @return string
 */
function mailbox_normalize_outgoing_html($body)
{
    $raw = is_string($body) ? $body : '';
    if (trim($raw) === '') {
        return '';
    }

    // Plain-text body only: convert line breaks to <br>
    if (!preg_match('/<(?:p|div|br|table|tr|td|ul|ol|li|blockquote|pre|h[1-6]|a|img)\b/i', $raw)) {
        return nl2br($raw);
    }

    // Rich HTML from TinyMCE / signature builder: clean up newlines inside table tags instead of inserting <br>
    $clean = preg_replace('/(<(?:table|thead|tbody|tfoot|tr|td|th)\b[^>]*>)\s+/i', '$1', $raw);
    $clean = preg_replace('/\s+(<\/(?:table|thead|tbody|tfoot|tr|td|th)>)/i', '$1', $clean);
    $clean = mailbox_strip_legacy_foster_breaks($clean);
    if (function_exists('mailbox_heal_corporate_signature_images')) {
        $clean = mailbox_heal_corporate_signature_images($clean, false);
    }
    return $clean;
}

/**
 * Get the list of trusted image sender emails/domains for a staff user.
 *
 * @param int|null $staff_id
 * @return array
 */
function mailbox_get_trusted_senders($staff_id = null)
{
    if ($staff_id === null && function_exists('get_staff_user_id')) {
        $staff_id = (int)get_staff_user_id();
    } else {
        $staff_id = (int)$staff_id;
    }
    if ($staff_id <= 0 || !function_exists('get_option')) {
        return [];
    }

    $raw = get_option('mailbox_trusted_senders_staff_' . $staff_id);
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_values(array_unique(array_filter(array_map(function ($v) {
        return strtolower(trim((string)$v));
    }, $decoded))));
}

/**
 * Check whether external images from a sender email/domain should load automatically.
 *
 * @param string $sender_email
 * @param int|null $staff_id
 * @return bool
 */
function mailbox_is_sender_trusted($sender_email, $staff_id = null)
{
    if (function_exists('get_option') && get_option('mailbox_block_external_images') === '0') {
        return true;
    }

    $email = strtolower(trim((string)$sender_email));
    if (preg_match('/<([^>]+)>/', $email, $m)) {
        $email = strtolower(trim($m[1]));
    }
    if ($email === '' || strpos($email, '@') === false) {
        return false;
    }

    $trusted = mailbox_get_trusted_senders($staff_id);
    if (in_array($email, $trusted, true)) {
        return true;
    }

    $domain = '@' . substr(strrchr($email, '@'), 1);
    return in_array($domain, $trusted, true);
}

/**
 * Add a sender email or @domain to the staff user's trusted external image allowlist.
 *
 * @param string $sender_email
 * @param int|null $staff_id
 * @param bool $trust_domain
 * @return bool
 */
function mailbox_add_trusted_sender($sender_email, $staff_id = null, $trust_domain = false)
{
    if ($staff_id === null && function_exists('get_staff_user_id')) {
        $staff_id = (int)get_staff_user_id();
    } else {
        $staff_id = (int)$staff_id;
    }
    if ($staff_id <= 0 || !function_exists('update_option')) {
        return false;
    }

    $email = strtolower(trim((string)$sender_email));
    if (preg_match('/<([^>]+)>/', $email, $m)) {
        $email = strtolower(trim($m[1]));
    }
    if ($email === '' || strpos($email, '@') === false) {
        return false;
    }

    $entry = $trust_domain ? ('@' . substr(strrchr($email, '@'), 1)) : $email;
    $trusted = mailbox_get_trusted_senders($staff_id);
    if (!in_array($entry, $trusted, true)) {
        $trusted[] = $entry;
    }

    $opt_name = 'mailbox_trusted_senders_staff_' . $staff_id;
    if (function_exists('add_option') && function_exists('option_exists') && !option_exists($opt_name)) {
        add_option($opt_name, json_encode(array_values($trusted)), 0);
    }
    return (bool)update_option($opt_name, json_encode(array_values($trusted)));
}

/**
 * Resolve inline cid: URLs inside an email HTML body to saved attachment URLs.
 *
 * @param string $html
 * @param int $mail_id
 * @param string $type ('inbox' or 'outbox')
 * @param array $attachments
 * @return array ['html' => string, 'inline_files' => array]
 */
function mailbox_resolve_cid_urls_in_html($html, $mail_id, $type = 'inbox', array $attachments = [])
{
    $inline_files = [];
    $mail_id      = (int)$mail_id;
    $type         = ($type === 'outbox') ? 'outbox' : 'inbox';

    if (!is_string($html) || $html === '' || $mail_id <= 0 || empty($attachments) || stripos($html, 'cid:') === false) {
        return ['html' => (string)$html, 'inline_files' => []];
    }

    $base_upload_url = function_exists('module_dir_url')
        ? rtrim(module_dir_url(MAILBOX_MODULE), '/') . '/uploads/' . $type . '/' . $mail_id . '/'
        : 'modules/mailbox/uploads/' . $type . '/' . $mail_id . '/';

    $by_cid  = [];
    $by_name = [];
    $by_base = [];

    foreach ($attachments as $att) {
        $fname = trim((string)($att['file_name'] ?? ($att['filename'] ?? '')));
        if ($fname === '') {
            continue;
        }
        $cid = strtolower(trim((string)($att['content_id'] ?? ''), "<> \t\r\n"));
        if ($cid !== '') {
            $by_cid[$cid] = $fname;
            $cid_left = explode('@', $cid)[0];
            if ($cid_left !== '') {
                $by_cid[$cid_left] = $fname;
            }
        }
        $lower_fname = strtolower($fname);
        $by_name[$lower_fname] = $fname;
        $stem = strtolower(pathinfo($fname, PATHINFO_FILENAME));
        $ext  = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
        // Match unique_filename() suffixes like image001_1.jpg or image001-1.jpg
        $norm_stem = preg_replace('/[_-]\d+$/', '', $stem);
        $by_base[$stem . ($ext !== '' ? '.' . $ext : '')] = $fname;
        if ($norm_stem !== '') {
            $by_base[$norm_stem . ($ext !== '' ? '.' . $ext : '')] = $fname;
            if (!isset($by_base[$norm_stem])) {
                $by_base[$norm_stem] = $fname;
            }
        }
    }

    $resolved = preg_replace_callback('/\bcid:([^\s"\'<>)]+)/i', function ($m) use ($by_cid, $by_name, $by_base, $base_upload_url, &$inline_files) {
        $raw_cid = urldecode(trim((string)$m[1], "<> \t\r\n"));
        $lower   = strtolower($raw_cid);
        $left    = explode('@', $lower)[0];
        $matched = null;

        if (isset($by_cid[$lower])) {
            $matched = $by_cid[$lower];
        } elseif ($left !== '' && isset($by_cid[$left])) {
            $matched = $by_cid[$left];
        } elseif ($left !== '' && isset($by_name[$left])) {
            $matched = $by_name[$left];
        } elseif ($left !== '' && isset($by_base[$left])) {
            $matched = $by_base[$left];
        } else {
            // Try matching stem or fuzzy sanitized token (e.g. cid:ii_m9x...image001.jpg or cid:image001_png@...)
            $sanitized_left = preg_replace('/[^a-z0-9._-]/', '', $left);
            if ($sanitized_left !== '' && isset($by_name[$sanitized_left])) {
                $matched = $by_name[$sanitized_left];
            } elseif ($sanitized_left !== '' && isset($by_base[$sanitized_left])) {
                $matched = $by_base[$sanitized_left];
            } else {
                foreach ($by_name as $fname_lower => $orig_fname) {
                    $stem = pathinfo($fname_lower, PATHINFO_FILENAME);
                    if ($stem !== '' && strlen($stem) >= 4 && (strpos($lower, $fname_lower) !== false || strpos($lower, $stem) !== false)) {
                        $matched = $orig_fname;
                        break;
                    }
                }
            }
        }

        if ($matched === null) {
            return $m[0];
        }

        if (!in_array($matched, $inline_files, true)) {
            $inline_files[] = $matched;
        }
        return $base_upload_url . rawurlencode($matched);
    }, $html);

    return ['html' => $resolved, 'inline_files' => $inline_files];
}

/**
 * Heal Google Image Proxy URLs, stale HTTP/localhost module paths, and unattached
 * corporate signature image references in email HTML.
 *
 * @param string $html
 * @param bool $heal_external_broken
 * @return string
 */
function mailbox_heal_corporate_signature_images($html, $heal_external_broken = true)
{
    if (!is_string($html) || $html === '' || stripos($html, '<img') === false) {
        return (string)$html;
    }

    $local_url  = function_exists('base_url') ? rtrim((string)base_url(), '/') : '';
    $local_host = $local_url !== '' ? strtolower((string)parse_url($local_url, PHP_URL_HOST)) : '';
    $local_host = preg_replace('/^www\./', '', $local_host);
    $use_https  = (stripos($local_url, 'https://') === 0) || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    $base_domain = '';
    if ($local_host !== '' && preg_match('/([a-z0-9-]+\.[a-z]{2,})$/i', $local_host, $dm)) {
        $base_domain = strtolower($dm[1]);
    }

    $default_logo = function_exists('get_option') ? trim((string)get_option('mailbox_q4i_company_logo')) : '';
    if ($default_logo === '') {
        $default_logo = function_exists('module_dir_url')
            ? module_dir_url('si_custom_theme', 'assets/images/q4i_logo_color.png')
            : ($local_url !== '' ? $local_url . '/modules/si_custom_theme/assets/images/q4i_logo_color.png' : 'https://crm.q4iltd.com/modules/si_custom_theme/assets/images/q4i_logo_color.png');
    }
    $default_banner = function_exists('get_option') ? trim((string)get_option('mailbox_q4i_banner_gif')) : '';
    if ($default_banner === '') {
        $default_banner = function_exists('module_dir_url')
            ? module_dir_url(MAILBOX_MODULE, 'assets/images/q4i_services_banner.gif')
            : ($local_url !== '' ? $local_url . '/modules/mailbox/assets/images/q4i_services_banner.gif' : 'https://crm.q4iltd.com/modules/mailbox/assets/images/q4i_services_banner.gif');
    }
    if ($use_https) {
        if (stripos($default_logo, 'http://') === 0 && stripos($default_logo, 'localhost') === false) {
            $default_logo = 'https://' . substr($default_logo, 7);
        }
        if (stripos($default_banner, 'http://') === 0 && stripos($default_banner, 'localhost') === false) {
            $default_banner = 'https://' . substr($default_banner, 7);
        }
    }

    $company_name = function_exists('get_option') ? trim((string)get_option('mailbox_q4i_company_name')) : '';
    if ($company_name === '') {
        $company_name = 'Q4I LTD';
    }

    $html = preg_replace_callback('/<img\b([^>]*)>/is', function ($m) use ($local_url, $local_host, $base_domain, $use_https, $default_logo, $default_banner, $company_name, $heal_external_broken) {
        $attrs = $m[1];
        if (!preg_match('/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $sm)) {
            return $m[0];
        }
        $raw_src = trim($sm[1] !== '' ? $sm[1] : ($sm[2] !== '' ? $sm[2] : ($sm[3] ?? '')));
        $src     = html_entity_decode($raw_src, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $updated = $src;

        // 1. Unwrap Google Image Proxy URLs pointing back to CRM/corporate assets (#https://...)
        if (preg_match('~^https?://ci\d*\.googleusercontent\.com/[^#]+#(https?://.+)$~i', $updated, $gm)) {
            $inner = trim($gm[1]);
            $inner_host = strtolower((string)parse_url($inner, PHP_URL_HOST));
            $inner_host = preg_replace('/^www\./', '', $inner_host);
            $is_own = ($local_host !== '' && $inner_host === $local_host)
                || ($base_domain !== '' && ($inner_host === $base_domain || substr($inner_host, -strlen('.' . $base_domain)) === '.' . $base_domain))
                || stripos($inner, '/modules/mailbox/assets/images/') !== false
                || stripos($inner, '/modules/si_custom_theme/assets/images/') !== false;
            if ($is_own) {
                $updated = $inner;
            }
        }

        // 2. Repair localhost, relative, or http:// references to CRM module image assets
        if (preg_match('~^(?:https?://(?:localhost|127\.0\.0\.1)(?::\d+)?(?:/[^/]*)?|/)?/?modules/(mailbox|si_custom_theme)/assets/images/([^\s"\'<>?#]+)~i', $updated, $mm)) {
            $mod  = strtolower($mm[1]);
            $file = $mm[2];
            $updated = function_exists('module_dir_url')
                ? module_dir_url($mod, 'assets/images/' . $file)
                : ($local_url !== '' ? $local_url . '/modules/' . $mod . '/assets/images/' . $file : $updated);
        } elseif ($use_https && stripos($updated, 'http://') === 0) {
            $h = strtolower((string)parse_url($updated, PHP_URL_HOST));
            $h = preg_replace('/^www\./', '', $h);
            if (($local_host !== '' && $h === $local_host) || ($base_domain !== '' && ($h === $base_domain || substr($h, -strlen('.' . $base_domain)) === '.' . $base_domain))) {
                $updated = 'https://' . substr($updated, 7);
            }
        }

        // 3. Heal unresolved cid: or authenticated webmail image links inside Q4I corporate signatures
        if ($heal_external_broken) {
            $is_broken_ref = ($updated === ''
                || stripos($updated, 'cid:') === 0
                || preg_match('#^https?://mail\.google\.com/mail/#i', $updated)
                || preg_match('#^https?://outlook\.(?:live|office|office365)\.com/#i', $updated));
            if ($is_broken_ref) {
                $alt = '';
                if (preg_match('/\balt\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $am)) {
                    $alt = trim(html_entity_decode($am[1] !== '' ? $am[1] : ($am[2] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                }
                if ($alt !== '') {
                    if (stripos($alt, 'Our Products & Services') !== false || stripos($alt, 'q4i_services_banner') !== false) {
                        $updated = $default_banner;
                    } elseif (strcasecmp($alt, $company_name) === 0 || strcasecmp($alt, 'Q4I LTD') === 0 || strcasecmp($alt, 'Q4 International') === 0) {
                        $updated = $default_logo;
                    }
                }
            }
        }

        if ($updated === $src || $updated === '') {
            return $m[0];
        }

        $new_attrs = preg_replace(
            '/\bsrc\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i',
            'src="' . htmlspecialchars($updated, ENT_QUOTES, 'UTF-8') . '"',
            $attrs,
            1
        );
        return '<img' . $new_attrs . '>';
    }, $html);

    if ($heal_external_broken) {
        $html = preg_replace_callback(
            '/(<a\b[^>]*\bhref\s*=\s*(?:"https?:\/\/(?:www\.)?q4iltd\.com[^"]*"|\'https?:\/\/(?:www\.)?q4iltd\.com[^\']*\')[^>]*>\s*)<img\b([^>]*)>(\s*<\/a>)/is',
            function ($am) use ($default_logo, $default_banner) {
                $attrs = $am[2];
                if (!preg_match('/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $sm)) {
                    return $am[0];
                }
                $src = html_entity_decode(trim($sm[1] !== '' ? $sm[1] : ($sm[2] !== '' ? $sm[2] : ($sm[3] ?? ''))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $is_broken = ($src === ''
                    || stripos($src, 'cid:') === 0
                    || preg_match('#^https?://mail\.google\.com/mail/#i', $src)
                    || preg_match('#^https?://outlook\.(?:live|office|office365)\.com/#i', $src));
                if (!$is_broken) {
                    return $am[0];
                }
                $target = '';
                if (preg_match('/max-width\s*:\s*580px|width\s*=\s*["\']?580|width\s*:\s*100%/i', $attrs)) {
                    $target = $default_banner;
                } elseif (preg_match('/\bheight\s*=\s*["\']?(?:4[0-9]|5[0-9]|60)["\']?|max-height\s*:\s*50px|height\s*:\s*50px|\bwidth\s*=\s*["\']?9[0-5]["\']?/i', $attrs)) {
                    $target = $default_logo;
                }
                if ($target === '') {
                    return $am[0];
                }
                $new_attrs = preg_replace(
                    '/\bsrc\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i',
                    'src="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '"',
                    $attrs,
                    1
                );
                return $am[1] . '<img' . $new_attrs . '>' . $am[3];
            },
            $html
        );
    }

    return $html;
}

/**
 * Determine whether an image URL is external (non-CRM origin) and gate it when images are not trusted yet.
 *
 * @param string $html
 * @param bool $trust_external
 * @param int $blocked_count
 * @return string
 */
function mailbox_apply_external_image_trust($html, $trust_external = true, &$blocked_count = 0)
{
    $blocked_count = 0;
    if (!is_string($html) || $html === '' || $trust_external) {
        return (string)$html;
    }

    $local_host = '';
    if (function_exists('base_url')) {
        $local_host = strtolower((string)parse_url(base_url(), PHP_URL_HOST));
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $local_host = strtolower((string)preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']));
    }
    $local_host = preg_replace('/^www\./', '', $local_host);

    $base_domain = '';
    if ($local_host !== '' && preg_match('/([a-z0-9-]+\.[a-z]{2,})$/i', $local_host, $dm)) {
        $base_domain = strtolower($dm[1]);
    }

    $trusted_hosts = array_filter([$local_host, $base_domain]);
    if (function_exists('get_option')) {
        foreach (['mailbox_q4i_company_logo', 'mailbox_q4i_banner_gif'] as $opt) {
            $opt_url = trim((string)get_option($opt));
            if ($opt_url !== '') {
                $oh = strtolower((string)parse_url($opt_url, PHP_URL_HOST));
                $oh = preg_replace('/^www\./', '', $oh);
                if ($oh !== '') {
                    $trusted_hosts[] = $oh;
                }
            }
        }
    }
    $trusted_hosts = array_values(array_unique($trusted_hosts));

    $placeholder = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    return preg_replace_callback('/<img\b([^>]*)>/is', function ($m) use ($trusted_hosts, $base_domain, $placeholder, &$blocked_count) {
        $attrs = $m[1];
        if (!preg_match('/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $sm)) {
            return $m[0];
        }
        $src = trim($sm[1] !== '' ? $sm[1] : ($sm[2] !== '' ? $sm[2] : ($sm[3] ?? '')));
        if ($src === '' || stripos($src, 'data:') === 0 || stripos($src, 'cid:') === 0 || (strpos($src, '/') === 0 && strpos($src, '//') !== 0)) {
            return $m[0];
        }

        $is_external = false;
        if (preg_match('/^(?:https?:)?\/\//i', $src)) {
            $url_for_parse = (strpos($src, '//') === 0) ? ('https:' . $src) : $src;
            $img_host = strtolower((string)parse_url($url_for_parse, PHP_URL_HOST));
            $img_host = preg_replace('/^www\./', '', $img_host);
            $matches_trusted = in_array($img_host, $trusted_hosts, true)
                || ($base_domain !== '' && substr($img_host, -strlen('.' . $base_domain)) === '.' . $base_domain);
            if ($img_host !== '' && !$matches_trusted) {
                $is_external = true;
            }
        }

        if (!$is_external) {
            return $m[0];
        }

        $blocked_count++;
        $new_attrs = preg_replace('/\bsrc\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $attrs);
        $new_attrs .= ' src="' . $placeholder . '" data-mb-blocked-src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" data-mb-img-blocked="1"';
        return '<img' . $new_attrs . '>';
    }, $html);
}

/**
 * Sanitize and wrap an email body inside a self-contained HTML5 document for sandboxed iframe srcdoc rendering
 * so incoming email <style> rules (e.g. .content, .container, body) can never leak onto the CRM admin page.
 *
 * @param string $body
 * @param int|null $staff_id
 * @param array $context ['mail_id' => int, 'type' => string, 'attachments' => array, 'sender_email' => string, 'show_images' => bool]
 * @param array &$meta Output metadata ['blocked_external_count' => int, 'inline_files' => array, 'sender_email' => string, 'sender_trusted' => bool]
 * @return string
 */
function mailbox_prepare_isolated_email_html($body, $staff_id = null, $context = [], &$meta = [])
{
    $raw          = is_string($body) ? trim($body) : '';
    $html_enabled = mailbox_is_staff_html_enabled($staff_id);
    $mail_id      = isset($context['mail_id']) ? (int)$context['mail_id'] : 0;
    $type         = isset($context['type']) ? (string)$context['type'] : 'inbox';
    $attachments  = isset($context['attachments']) && is_array($context['attachments']) ? $context['attachments'] : [];
    $sender_email = trim((string)($context['sender_email'] ?? ''));

    // Strip active script/object vectors and meta redirects before extracting styles/body
    $clean = preg_replace('/<(script|iframe|object|embed|applet)\b[^>]*>.*?<\/\1>/is', '', $raw);
    $clean = preg_replace('/<(script|iframe|object|embed|applet)\b[^>]*\/?>/is', '', $clean);
    $clean = preg_replace('/<meta\b[^>]*http-equiv\s*=\s*["\']?refresh["\']?[^>]*>/is', '', $clean);
    $clean = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
    $clean = preg_replace('/javascript\s*:/i', '', $clean);

    $extracted_styles = '';
    $body_style_attr  = '';
    $inline_files     = [];
    $blocked_count    = 0;

    $sender_trusted = !empty($context['show_images'])
        || ($sender_email === '')
        || mailbox_is_sender_trusted($sender_email, $staff_id);

    if ($html_enabled) {
        if (preg_match_all('/<style\b[^>]*>.*?<\/style>/is', $clean, $style_matches)) {
            $extracted_styles = implode("\n", $style_matches[0]);
            $clean = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $clean);
        }

        // Remove outer document wrappers after extracting styles; keep quoted nested bodies intact
        $clean = preg_replace('/<!DOCTYPE[^>]*>/i', '', $clean);
        $clean = preg_replace('/<\/?(?:html|head)\b[^>]*>/i', '', $clean);
        $clean = preg_replace('/<(title|base|link|meta|xml)\b[^>]*>(?:.*?<\/\1>)?/is', '', $clean);

        // Only extract inner <body> when it wraps the ENTIRE message (never discard reply text above a quoted <body>!)
        if (preg_match('/^\s*<body\b([^>]*)>(.*)<\/body>\s*$/is', $clean, $body_match)) {
            $attrs = $body_match[1];
            $clean = $body_match[2];
            $inline_parts = [];
            if (preg_match('/style\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $sm)) {
                $inline_parts[] = rtrim(trim($sm[1] !== '' ? $sm[1] : $sm[2]), ';');
            }
            if (preg_match('/bgcolor\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $bm)) {
                $bg = $bm[1] !== '' ? $bm[1] : ($bm[2] !== '' ? $bm[2] : ($bm[3] ?? ''));
                if ($bg !== '') {
                    $inline_parts[] = 'background-color: ' . htmlspecialchars($bg, ENT_QUOTES, 'UTF-8');
                }
            }
            if (!empty($inline_parts)) {
                $body_style_attr = ' style="' . htmlspecialchars(implode('; ', array_filter($inline_parts)), ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        // Neutralize any nested <body>...</body> from quoted messages into safe <div> wrappers
        $clean = preg_replace('/<body\b([^>]*)>/is', '<div$1>', $clean);
        $clean = preg_replace('/<\/body\s*>/is', '</div>', $clean);

        if ($mail_id > 0 && !empty($attachments)) {
            $cid_res      = mailbox_resolve_cid_urls_in_html($clean, $mail_id, $type, $attachments);
            $clean        = $cid_res['html'];
            $inline_files = $cid_res['inline_files'];
        }

        $clean = mailbox_strip_legacy_foster_breaks($clean);
        $clean = mailbox_heal_corporate_signature_images($clean, true);

        if ($clean !== '' && !preg_match('/<(?:p|div|br|table|ul|ol|blockquote|pre|h[1-6])\b/i', $clean)) {
            $clean = nl2br($clean);
        }

        $clean = mailbox_apply_external_image_trust($clean, $sender_trusted, $blocked_count);
    } else {
        $clean = str_replace('&nbsp;', ' ', $clean);
        $clean = preg_replace('/<(style|head|title|base|link|meta)\b[^>]*>.*?<\/\1>/is', '', $clean);
        $clean = preg_replace('/<!DOCTYPE[^>]*>/i', '', $clean);
        $allowed_tags = '<br><a><p><b><i><u><strong><em><ul><ol><li><blockquote><span><div><hr>';
        $clean = strip_tags($clean, $allowed_tags);
        $clean = preg_replace('/\s*style\s*=\s*(?:"[^"]*"|\'[^\']*\')/i', '', $clean);
        $clean = preg_replace("/[\r\n]+/", "\n", $clean);
        $clean = preg_replace('/\n(\s*\n)+/', '<br />', $clean);
        $clean = preg_replace('/\n/', '<br>', $clean);
    }

    $meta = [
        'blocked_external_count' => $blocked_count,
        'inline_files'           => $inline_files,
        'sender_email'           => $sender_email,
        'sender_trusted'         => $sender_trusted,
    ];

    $base_styles = '<style>'
        . 'html, body { margin: 0; padding: 0; background: transparent; color: #1e293b; '
        . 'font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; '
        . 'font-size: 14px; line-height: 1.6; overflow-wrap: break-word; word-wrap: break-word; } '
        . 'img, video, svg { max-width: 100%; height: auto; } '
        . 'img[data-mb-img-blocked="1"] { display: none !important; } '
        . 'table { max-width: 100%; } '
        . 'pre, code { white-space: pre-wrap; word-break: break-word; max-width: 100%; } '
        . 'a { color: #2563eb; } '
        . '.mb-quote-toggle-btn { display: inline-flex; align-items: center; justify-content: center; margin: 10px 0 6px; padding: 2px 10px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f1f5f9; color: #475569; font-size: 13px; font-weight: 700; letter-spacing: 1px; cursor: pointer; line-height: 1.3; user-select: none; } '
        . '.mb-quote-toggle-btn:hover { background: #e2e8f0; color: #0f172a; } '
        . '.mb-broken-img-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 4px; background: #f8fafc; border: 1px dashed #cbd5e1; color: #64748b; font-size: 11px; }'
        . '</style>';

    // Applied last inside the isolated frame so email CSS cannot clip vertical height or create double scrollbars
    $frame_guard_styles = '<style>'
        . 'html { height: auto !important; min-height: 0 !important; overflow-x: auto !important; overflow-y: hidden !important; } '
        . 'body { height: auto !important; min-height: 0 !important; width: 100% !important; box-sizing: border-box !important; overflow-x: auto !important; overflow-y: hidden !important; }'
        . '</style>';

    return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><base target="_blank">'
        . $base_styles
        . $extracted_styles
        . $frame_guard_styles
        . '</head><body' . $body_style_attr . '>'
        . $clean
        . '</body></html>';
}

/**
 * Render an email body inside a sandboxed, auto-resizing iframe so its CSS stays isolated from the CRM UI.
 *
 * @param string $body
 * @param int|null $staff_id
 * @param array $attrs
 * @param array $context
 * @param array &$meta
 * @return string
 */
function render_mailbox_isolated_body($body, $staff_id = null, $attrs = [], $context = [], &$meta = [])
{
    $meta  = [];
    $doc   = mailbox_prepare_isolated_email_html($body, $staff_id, $context, $meta);
    $class = trim('mailbox-email-frame ' . (string)($attrs['class'] ?? ''));
    $id_str = !empty($attrs['id']) ? (string)$attrs['id'] : ('mb_frame_' . substr(md5(uniqid((string)mt_rand(), true)), 0, 8));

    return '<iframe id="' . htmlspecialchars($id_str, ENT_QUOTES, 'UTF-8') . '"'
        . ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"'
        . ' sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"'
        . ' onload="if (typeof window.mailboxResizeEmailFrame === \'function\') { window.mailboxResizeEmailFrame(this); }"'
        . ' srcdoc="' . htmlspecialchars($doc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
        . '></iframe>';
}

/**
 * Render Gmail-style external image trust bar when external remote images were blocked.
 *
 * @param array $meta
 * @param string $frame_id
 * @return string
 */
function render_mailbox_image_trust_banner(array $meta, $frame_id)
{
    $blocked = (int)($meta['blocked_external_count'] ?? 0);
    if ($blocked <= 0) {
        return '';
    }
    $sender = trim((string)($meta['sender_email'] ?? ''));
    $safe_frame = htmlspecialchars($frame_id, ENT_QUOTES, 'UTF-8');
    $safe_sender = htmlspecialchars($sender, ENT_QUOTES, 'UTF-8');

    $html = '<div class="mailbox-image-trust-bar" id="trust_bar_' . $safe_frame . '">';
    $html .= '<div class="trust-bar-info"><i class="fa fa-shield"></i> ';
    $html .= '<span>' . $blocked . ' external image' . ($blocked > 1 ? 's' : '') . ' hidden to protect your privacy.</span>';
    $html .= '</div>';
    $html .= '<div class="trust-bar-actions">';
    $html .= '<button type="button" class="btn btn-xs btn-default" onclick="mailboxShowImagesInFrame(\'' . $safe_frame . '\', this);"><i class="fa fa-image"></i> Display images below</button>';
    if ($sender !== '' && strpos($sender, '@') !== false) {
        $html .= '<button type="button" class="btn btn-xs btn-primary" onclick="mailboxTrustSenderAndShow(\'' . $safe_frame . '\', \'' . $safe_sender . '\', this);"><i class="fa fa-check-circle"></i> Always show from ' . $safe_sender . '</button>';
    }
    $html .= '</div></div>';

    return $html;
}

/**
 * Format file sizes cleanly into human-readable units.
 *
 * @param int $bytes
 * @return string
 */
function mailbox_format_bytes($bytes)
{
    $bytes = (int)$bytes;
    if ($bytes <= 0) {
        return '';
    }
    $units = ['B', 'KB', 'MB', 'GB'];
    $pow   = (int)floor(log($bytes, 1024));
    $pow   = min($pow, count($units) - 1);
    $val   = $bytes / pow(1024, $pow);
    return round($val, ($pow === 0 ? 0 : 1)) . ' ' . $units[$pow];
}

/**
 * Render Gmail-style attachment thumbnail/file cards with lightbox preview support
 * and separate collapsible inline embedded signature images.
 *
 * @param array $attachments
 * @param int $mail_id
 * @param string $type
 * @param array $inline_files
 * @param int $has_attachment_flag
 * @return string
 */
function render_mailbox_attachments_grid(array $attachments, $mail_id, $type = 'inbox', array $inline_files = [], $has_attachment_flag = 0)
{
    $mail_id = (int)$mail_id;
    $type    = ($type === 'outbox') ? 'outbox' : 'inbox';

    if (empty($attachments) && (int)$has_attachment_flag <= 0) {
        return '';
    }

    $regular_items = [];
    $inline_items  = [];
    $inline_lookup = array_flip(array_map('strtolower', $inline_files));

    foreach ($attachments as $att) {
        $fname = trim((string)($att['file_name'] ?? ''));
        if ($fname === '') {
            continue;
        }
        $att['_file_name'] = $fname;
        if (isset($inline_lookup[strtolower($fname)])) {
            $inline_items[] = $att;
        } else {
            $regular_items[] = $att;
        }
    }

    $build_card = function ($att) use ($mail_id, $type) {
        $fname = $att['_file_name'];
        $ext   = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
        $url   = module_dir_url(MAILBOX_MODULE) . 'uploads/' . $type . '/' . $mail_id . '/' . rawurlencode($fname);
        $disk  = rtrim(MAILBOX_MODULE_UPLOAD_FOLDER, '/\\') . '/' . $type . '/' . $mail_id . '/' . $fname;
        $size  = file_exists($disk) ? mailbox_format_bytes((int)@filesize($disk)) : '';
        $safe_name = htmlspecialchars($fname, ENT_QUOTES, 'UTF-8');
        $safe_url  = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

        $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true);
        $is_pdf = ($ext === 'pdf');

        $badge_map = [
            'pdf'  => ['label' => 'PDF',  'bg' => '#fee2e2', 'fg' => '#dc2626', 'icon' => 'fa-file-pdf-o'],
            'doc'  => ['label' => 'DOC',  'bg' => '#dbeafe', 'fg' => '#2563eb', 'icon' => 'fa-file-word-o'],
            'docx' => ['label' => 'DOCX', 'bg' => '#dbeafe', 'fg' => '#2563eb', 'icon' => 'fa-file-word-o'],
            'xls'  => ['label' => 'XLS',  'bg' => '#dcfce7', 'fg' => '#16a34a', 'icon' => 'fa-file-excel-o'],
            'xlsx' => ['label' => 'XLSX', 'bg' => '#dcfce7', 'fg' => '#16a34a', 'icon' => 'fa-file-excel-o'],
            'csv'  => ['label' => 'CSV',  'bg' => '#dcfce7', 'fg' => '#16a34a', 'icon' => 'fa-file-text-o'],
            'ppt'  => ['label' => 'PPT',  'bg' => '#ffedd5', 'fg' => '#ea580c', 'icon' => 'fa-file-powerpoint-o'],
            'pptx' => ['label' => 'PPTX', 'bg' => '#ffedd5', 'fg' => '#ea580c', 'icon' => 'fa-file-powerpoint-o'],
            'zip'  => ['label' => 'ZIP',  'bg' => '#fef3c7', 'fg' => '#d97706', 'icon' => 'fa-file-archive-o'],
            'rar'  => ['label' => 'RAR',  'bg' => '#fef3c7', 'fg' => '#d97706', 'icon' => 'fa-file-archive-o'],
        ];
        $badge = $badge_map[$ext] ?? ['label' => strtoupper($ext ?: 'FILE'), 'bg' => '#f1f5f9', 'fg' => '#475569', 'icon' => 'fa-file-o'];

        $card = '<div class="mailbox-attach-card" data-attachment-id="' . htmlspecialchars((string)($att['id'] ?? ''), ENT_QUOTES, 'UTF-8') . '">';
        if ($is_img) {
            $card .= '<a href="' . $safe_url . '" class="attach-preview-thumb attach-lightbox-trigger" data-preview-type="image" data-file-url="' . $safe_url . '" data-file-name="' . $safe_name . '" onclick="if(typeof window.mailboxOpenAttachmentModal===\'function\'){mailboxOpenAttachmentModal(\'' . $safe_url . '\',\'' . $safe_name . '\',\'image\');return false;}">'
                . '<img src="' . $safe_url . '" alt="' . $safe_name . '" loading="lazy">'
                . '</a>';
        } elseif ($is_pdf) {
            $card .= '<a href="' . $safe_url . '" target="_blank" class="attach-preview-icon" style="background:' . $badge['bg'] . '; color:' . $badge['fg'] . ';" onclick="if(typeof window.mailboxOpenAttachmentModal===\'function\'){mailboxOpenAttachmentModal(\'' . $safe_url . '\',\'' . $safe_name . '\',\'pdf\');return false;}">'
                . '<i class="fa ' . $badge['icon'] . '"></i><span>' . $badge['label'] . '</span>'
                . '</a>';
        } else {
            $card .= '<a href="' . $safe_url . '" target="_blank" download="' . $safe_name . '" class="attach-preview-icon" style="background:' . $badge['bg'] . '; color:' . $badge['fg'] . ';">'
                . '<i class="fa ' . $badge['icon'] . '"></i><span>' . $badge['label'] . '</span>'
                . '</a>';
        }

        $card .= '<div class="attach-card-footer">';
        $card .= '<div class="attach-card-meta">';
        $card .= '<a href="' . $safe_url . '" target="_blank" class="attach-card-name" title="' . $safe_name . '">' . $safe_name . '</a>';
        if ($size !== '') {
            $card .= '<span class="attach-card-size">' . $size . '</span>';
        }
        $card .= '</div>';
        $card .= '<a href="' . $safe_url . '" download="' . $safe_name . '" class="attach-download-btn" data-toggle="tooltip" title="Download"><i class="fa fa-download"></i></a>';
        $card .= '</div></div>';
        return $card;
    };

    $total_regular = count($regular_items);
    $total_inline  = count($inline_items);
    $out = '<div class="email-attch mailbox-attachments-section">';

    if ($total_regular > 0) {
        $out .= '<div class="mailbox-attach-header"><i class="fa fa-paperclip"></i> <strong>' . $total_regular . ' Attachment' . ($total_regular > 1 ? 's' : '') . '</strong></div>';
        $out .= '<div class="mailbox-attach-grid">';
        foreach ($regular_items as $att) {
            $out .= $build_card($att);
        }
        $out .= '</div>';
    } elseif ($total_inline === 0 && (int)$has_attachment_flag > 0) {
        $out .= '<p class="text-muted small">Attachments were flagged on this message, but no files were found on disk.</p>';
    }

    if ($total_inline > 0) {
        $inline_id = 'mb_inline_att_' . $type . '_' . $mail_id . '_' . substr(md5((string)mt_rand()), 0, 5);
        $out .= '<div class="mailbox-inline-attach-toggle">';
        $out .= '<button type="button" class="btn btn-xs btn-default" onclick="$(\'#' . $inline_id . '\').slideToggle(150);"><i class="fa fa-picture-o"></i> ' . $total_inline . ' embedded image' . ($total_inline > 1 ? 's' : '') . ' in email body (download / inspect)</button>';
        $out .= '<div id="' . $inline_id . '" class="mailbox-attach-grid mtop10" style="display:none;">';
        foreach ($inline_items as $att) {
            $out .= $build_card($att);
        }
        $out .= '</div></div>';
    }

    $out .= '</div>';
    return $out;
}

/**
 * Render staff profile photo or deterministic Gmail-style colorful initials avatar for external senders.
 *
 * @param int $staff_id
 * @param string $sender_name
 * @param string $from_email
 * @return string
 */
function mailbox_sender_avatar_html($staff_id, $sender_name, $from_email = '')
{
    $staff_id = (int)$staff_id;
    if ($staff_id > 0 && function_exists('staff_profile_image')) {
        return staff_profile_image($staff_id, ['mr-2 rounded-circle']);
    }

    $label = trim((string)$sender_name);
    if ($label === '') {
        $label = trim((string)$from_email);
    }
    $clean = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $label);
    $words = preg_split('/\s+/', trim($clean));
    $initials = '';
    if (!empty($words[0])) {
        $initials .= strtoupper(substr($words[0], 0, 1));
    }
    if (!empty($words[1])) {
        $initials .= strtoupper(substr($words[1], 0, 1));
    } elseif (!empty($words[0]) && strlen($words[0]) > 1) {
        $initials .= strtoupper(substr($words[0], 1, 1));
    }
    if ($initials === '') {
        $initials = '?';
    }

    $palette = ['#2563eb', '#0d9488', '#7c3aed', '#db2777', '#ea580c', '#0284c7', '#16a34a', '#4f46e5'];
    $color   = $palette[abs(crc32(strtolower($sender_name . '|' . $from_email))) % count($palette)];

    return '<span class="mailbox-initials-avatar" style="background:' . $color . ';">' . htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') . '</span>';
}

/**
 * Build a clean Gmail-style quoted thread block for reply/forward emails with CID resolution.
 *
 * @param object $mail
 * @param string $action_type
 * @param string $method
 * @param array $attachments
 * @return string
 */
function mailbox_build_clean_quote_html($mail, $action_type = 'inbox', $method = 'reply', array $attachments = [])
{
    if (!is_object($mail)) {
        return '';
    }
    $raw_body = (string)($mail->body ?? '');
    if (!empty($attachments) && isset($mail->id)) {
        $cid_res  = mailbox_resolve_cid_urls_in_html($raw_body, (int)$mail->id, $action_type, $attachments);
        $raw_body = $cid_res['html'];
    }
    $raw_body = mailbox_strip_legacy_foster_breaks($raw_body);
    $raw_body = mailbox_heal_corporate_signature_images($raw_body, true);
    // Strip document-level wrappers from quoted emails so replies never embed nested <html><body> documents
    $raw_body = preg_replace('/<!DOCTYPE[^>]*>/i', '', $raw_body);
    $raw_body = preg_replace('/<(head|title|meta|base|link|xml|script|iframe)\b[^>]*>.*?<\/\1>/is', '', $raw_body);
    $raw_body = preg_replace('/<(meta|base|link)\b[^>]*\/?>/is', '', $raw_body);
    $raw_body = preg_replace('/<\/?html\b[^>]*>/is', '', $raw_body);
    $raw_body = preg_replace('/<body\b([^>]*)>/is', '<div$1>', $raw_body);
    $raw_body = preg_replace('/<\/body\s*>/is', '</div>', $raw_body);

    $date_raw = ($action_type === 'outbox') ? ($mail->date_sent ?? '') : ($mail->date_received ?? '');
    $date_fmt = !empty($date_raw) ? date('D, M j, Y \a\t g:i A', strtotime($date_raw)) : '';
    $from_str = trim((string)($mail->sender_name ?? ''));
    if (!empty($mail->from_email)) {
        $from_str .= ($from_str !== '' ? ' ' : '') . '&lt;' . htmlspecialchars((string)$mail->from_email, ENT_QUOTES, 'UTF-8') . '&gt;';
    }

    if ($method === 'forward') {
        $hdr = '<div style="margin: 16px 0 8px; padding: 10px 12px; background: #f8fafc; border-left: 3px solid #cbd5e1; font-size: 12.5px; color: #475569;">'
            . '<strong>---------- Forwarded message ---------</strong><br>'
            . ($from_str !== '' ? '<strong>From:</strong> ' . $from_str . '<br>' : '')
            . ($date_fmt !== '' ? '<strong>Date:</strong> ' . htmlspecialchars($date_fmt, ENT_QUOTES, 'UTF-8') . '<br>' : '')
            . '<strong>Subject:</strong> ' . htmlspecialchars((string)($mail->subject ?? ''), ENT_QUOTES, 'UTF-8') . '<br>'
            . (!empty($mail->to) ? '<strong>To:</strong> ' . htmlspecialchars((string)$mail->to, ENT_QUOTES, 'UTF-8') . '<br>' : '')
            . (!empty($mail->cc) ? '<strong>Cc:</strong> ' . htmlspecialchars((string)$mail->cc, ENT_QUOTES, 'UTF-8') . '<br>' : '')
            . '</div>';
        return '<div class="gmail_quote">' . $hdr . '<div>' . $raw_body . '</div></div>';
    }

    $attr = 'On ' . ($date_fmt !== '' ? htmlspecialchars($date_fmt, ENT_QUOTES, 'UTF-8') . ', ' : '')
        . ($from_str !== '' ? $from_str : 'Sender')
        . ' wrote:';

    return '<div class="gmail_quote">'
        . '<div dir="ltr" class="gmail_attr" style="font-size: 12.5px; color: #64748b; margin-bottom: 6px;">' . $attr . '</div>'
        . '<blockquote class="gmail_quote" style="margin: 0 0 0 0.8ex; border-left: 2px solid #cbd5e1; padding-left: 12px; color: #334155;">'
        . $raw_body
        . '</blockquote></div>';
}

/**
 * Extract clean email list from raw To/Cc header string.
 *
 * @param string $raw_str
 * @param string $exclude_email
 * @return array
 */
function mailbox_extract_clean_emails($raw_str, $exclude_email = '')
{
    if (empty($raw_str)) {
        return [];
    }
    $parts = preg_split('/[;,]+/', (string)$raw_str);
    $list  = [];
    $ex    = strtolower(trim((string)$exclude_email));
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') {
            continue;
        }
        if (preg_match('/<([^>]+)>/', $p, $m)) {
            $p = trim($m[1]);
        }
        $p = trim($p, " \t\n\r\0\x0B\"'<>");
        if ($p !== '' && strpos($p, '@') !== false) {
            if ($ex !== '' && strtolower($p) === $ex) {
                continue;
            }
            $list[strtolower($p)] = $p;
        }
    }
    return array_values($list);
}

/**
 * Compute default To, Cc, and Subject for Reply / Reply All / Forward across inbox & outbox messages.
 *
 * @param object $mail
 * @param string $action_type
 * @param string $method
 * @param string $my_staff_email
 * @return array ['to' => string, 'cc' => string, 'subject' => string]
 */
function mailbox_compute_reply_context($mail, $action_type = 'inbox', $method = 'reply', $my_staff_email = '')
{
    $to      = '';
    $cc      = '';
    $subj    = trim((string)($mail->subject ?? ''));
    $subject = '';

    if ($action_type === 'inbox') {
        $clean_from   = mailbox_extract_clean_emails($mail->from_email ?? '');
        $primary_from = !empty($clean_from) ? $clean_from[0] : trim((string)($mail->from_email ?? ''));
        if ($method === 'reply') {
            $subject = (stripos($subj, 'RE:') === 0) ? $subj : 'RE: ' . $subj;
            $to      = $primary_from;
        } elseif ($method === 'replyall') {
            $subject = (stripos($subj, 'RE:') === 0) ? $subj : 'RE: ' . $subj;
            $all_to  = array_merge([$primary_from], mailbox_extract_clean_emails($mail->to ?? '', $my_staff_email));
            $to      = implode(';', array_values(array_unique(array_filter($all_to))));
            $cc      = implode(';', mailbox_extract_clean_emails($mail->cc ?? '', $my_staff_email));
        } else {
            $subject = (stripos($subj, 'FW:') === 0 || stripos($subj, 'Fwd:') === 0) ? $subj : 'FW: ' . $subj;
        }
    } else {
        if ($method === 'reply') {
            $subject = (stripos($subj, 'RE:') === 0) ? $subj : 'RE: ' . $subj;
            $to      = implode(';', mailbox_extract_clean_emails($mail->to ?? ''));
        } elseif ($method === 'replyall') {
            $subject = (stripos($subj, 'RE:') === 0) ? $subj : 'RE: ' . $subj;
            $to      = implode(';', mailbox_extract_clean_emails($mail->to ?? ''));
            $cc      = implode(';', mailbox_extract_clean_emails($mail->cc ?? '', $my_staff_email));
        } else {
            $subject = (stripos($subj, 'FW:') === 0 || stripos($subj, 'Fwd:') === 0) ? $subj : 'FW: ' . $subj;
        }
    }

    return ['to' => $to, 'cc' => $cc, 'subject' => $subject];
}

/**
 * Render clean Gmail-style sender header card with initials avatar and expandable recipient details.
 *
 * @param object $mailbox
 * @param string $type
 * @return string
 */
function render_mailbox_sender_card($mailbox, $type = 'inbox')
{
    $is_outbox   = ($type === 'outbox');
    $staff_id    = $is_outbox ? (int)($mailbox->sender_staff_id ?? 0) : (int)($mailbox->from_staff_id ?? 0);
    $from_email  = $is_outbox ? (string)get_staff_email_by_id($staff_id) : (string)($mailbox->from_email ?? '');
    $sender_name = trim((string)($mailbox->sender_name ?? '')) ?: $from_email;
    $date_raw    = $is_outbox ? ($mailbox->date_sent ?? '') : ($mailbox->date_received ?? '');
    $date_fmt    = !empty($date_raw) ? date('d/m/Y H:i', strtotime($date_raw)) : '-';
    $details_id  = 'mb_hdr_details_' . $type . '_' . (int)($mailbox->id ?? 0);

    $my_email    = strtolower(trim((string)get_staff_email_by_id(get_staff_user_id())));
    $to_list     = mailbox_extract_clean_emails($mailbox->to ?? '');
    $compact_to  = [];
    foreach ($to_list as $addr) {
        $compact_to[] = (strtolower($addr) === $my_email) ? 'me' : htmlspecialchars($addr, ENT_QUOTES, 'UTF-8');
    }
    $compact_summary = !empty($compact_to)
        ? ('to ' . implode(', ', array_slice($compact_to, 0, 2)) . (count($compact_to) > 2 ? ' +' . (count($compact_to) - 2) . ' more' : ''))
        : ('to ' . htmlspecialchars((string)($mailbox->to ?? ''), ENT_QUOTES, 'UTF-8'));
    if (!empty($mailbox->cc)) {
        $cc_count = count(mailbox_extract_clean_emails($mailbox->cc));
        $compact_summary .= ', cc: ' . $cc_count;
    }

    $html  = '<div class="email-media mailbox-sender-card">';
    $html .= '<div class="mailbox-sender-left">';
    $html .= '<div class="mailbox-sender-avatar">' . mailbox_sender_avatar_html($staff_id, $sender_name, $from_email) . '</div>';
    $html .= '<div class="mailbox-sender-info">';
    $html .= '<div class="mailbox-sender-title"><strong>' . htmlspecialchars($sender_name, ENT_QUOTES, 'UTF-8') . '</strong>';
    if ($from_email !== '') {
        $html .= ' <span class="mailbox-sender-email">&lt;' . htmlspecialchars($from_email, ENT_QUOTES, 'UTF-8') . '&gt;</span>';
    }
    $html .= '</div>';
    $html .= '<div class="mailbox-recipient-summary">'
        . '<span>' . $compact_summary . '</span>'
        . ' <button type="button" class="mailbox-meta-toggle-btn" onclick="$(\'#' . $details_id . '\').slideToggle(120);" title="Show message details">'
        . '<i class="fa fa-caret-down"></i></button>'
        . '</div>';
    $html .= '<div id="' . $details_id . '" class="mailbox-sender-details-panel" style="display:none;">'
        . '<div><span class="detail-lbl">from:</span> <span>' . htmlspecialchars($sender_name . ($from_email !== '' ? ' <' . $from_email . '>' : ''), ENT_QUOTES, 'UTF-8') . '</span></div>'
        . '<div><span class="detail-lbl">to:</span> <span>' . htmlspecialchars((string)($mailbox->to ?? ''), ENT_QUOTES, 'UTF-8') . '</span></div>'
        . (!empty($mailbox->cc) ? '<div><span class="detail-lbl">cc:</span> <span>' . htmlspecialchars((string)$mailbox->cc, ENT_QUOTES, 'UTF-8') . '</span></div>' : '')
        . '<div><span class="detail-lbl">date:</span> <span>' . htmlspecialchars($date_fmt, ENT_QUOTES, 'UTF-8') . '</span></div>'
        . '</div>';
    $html .= '</div></div>';
    $html .= '<div class="mailbox-sender-right"><span class="mailbox-date-badge"><i class="fa fa-calendar" style="margin-right:4px;color:#94a3b8;"></i>' . htmlspecialchars($date_fmt, ENT_QUOTES, 'UTF-8') . '</span></div>';
    $html .= '</div>';

    return $html;
}

/**
 * Render Gmail-style bottom Reply / Reply All / Forward bar and expandable inline Quick Reply box.
 *
 * @param object $mailbox
 * @param string $type
 * @param array $attachments
 * @return string
 */
function render_mailbox_quick_reply_bar($mailbox, $type = 'inbox', array $attachments = [])
{
    $mail_id   = (int)($mailbox->id ?? 0);
    $staff_id  = (int)get_staff_user_id();
    $my_email  = strtolower(trim((string)get_staff_email_by_id($staff_id)));
    $reply_ctx = mailbox_compute_reply_context($mailbox, $type, 'reply', $my_email);
    $all_ctx   = mailbox_compute_reply_context($mailbox, $type, 'replyall', $my_email);
    $quote     = mailbox_build_clean_quote_html($mailbox, $type, 'reply', $attachments);

    $CI = &get_instance();
    $staff_sig = '';
    if ($staff_id > 0 && isset($CI->db)) {
        $row = $CI->db->select('mail_signature')->from(db_prefix() . 'staff')->where('staffid', $staff_id)->get()->row();
        $staff_sig = $row ? mailbox_normalize_outgoing_html((string)$row->mail_signature) : '';
    }

    $reply_url    = admin_url('mailbox/reply/' . $mail_id . '/reply/' . $type);
    $replyall_url = admin_url('mailbox/reply/' . $mail_id . '/replyall/' . $type);
    $forward_url  = admin_url('mailbox/reply/' . $mail_id . '/forward/' . $type);
    $ai_enabled   = function_exists('get_option') && get_option('mailbox_ai_enabled') === '1';

    $out  = '<div class="mailbox-bottom-reply-wrap">';
    $out .= '<div class="mailbox-bottom-actions-bar" id="mailbox_bottom_actions_bar">';
    $out .= '<button type="button" class="btn btn-default mailbox-pill-btn" onclick="mailboxOpenQuickReply(\'reply\');"><i class="fa fa-reply"></i> ' . _l('mailbox_reply') . '</button>';
    $out .= '<button type="button" class="btn btn-default mailbox-pill-btn" onclick="mailboxOpenQuickReply(\'replyall\');"><i class="fa fa-reply-all"></i> ' . _l('mailbox_reply_all') . '</button>';
    $out .= '<a href="' . $forward_url . '" class="btn btn-default mailbox-pill-btn"><i class="fa fa-share"></i> ' . _l('mailbox_forward') . '</a>';
    $out .= '</div>';

    $out .= '<div class="mailbox-quick-reply-card" id="mailbox_quick_reply_card" style="display:none;"'
        . ' data-reply-to="' . htmlspecialchars($reply_ctx['to'], ENT_QUOTES, 'UTF-8') . '"'
        . ' data-reply-cc="' . htmlspecialchars($reply_ctx['cc'], ENT_QUOTES, 'UTF-8') . '"'
        . ' data-reply-subject="' . htmlspecialchars($reply_ctx['subject'], ENT_QUOTES, 'UTF-8') . '"'
        . ' data-reply-action="' . htmlspecialchars($reply_url, ENT_QUOTES, 'UTF-8') . '"'
        . ' data-replyall-to="' . htmlspecialchars($all_ctx['to'], ENT_QUOTES, 'UTF-8') . '"'
        . ' data-replyall-cc="' . htmlspecialchars($all_ctx['cc'], ENT_QUOTES, 'UTF-8') . '"'
        . ' data-replyall-subject="' . htmlspecialchars($all_ctx['subject'], ENT_QUOTES, 'UTF-8') . '"'
        . ' data-replyall-action="' . htmlspecialchars($replyall_url, ENT_QUOTES, 'UTF-8') . '">';

    $out .= form_open_multipart($reply_url, ['id' => 'mailbox-quick-reply-form']);
    $out .= form_hidden('reply_from_id', $mail_id);
    $out .= '<div class="quick-reply-header">';
    $out .= '<div class="quick-reply-title"><i class="fa fa-reply text-primary"></i> <span id="qr_mode_label">' . _l('mailbox_reply') . '</span></div>';
    $out .= '<div class="quick-reply-header-actions">';
    if ($ai_enabled) {
        $out .= '<button type="button" class="btn btn-xs btn-info" onclick="mailboxAi.openReplyModal(' . $mail_id . ', \'' . $type . '\', \'#quick_reply_editor\');"><i class="fa fa-magic"></i> ' . _l('mailbox_ai_reply') . '</button>';
    }
    $out .= '<a id="qr_popout_link" href="' . $reply_url . '" class="btn btn-xs btn-default" title="Open full composer"><i class="fa fa-expand"></i> Full composer</a>';
    $out .= '<button type="button" class="btn btn-xs btn-default" onclick="$(\'#mailbox_quick_reply_card\').slideUp(150); $(\'#mailbox_bottom_actions_bar\').fadeIn(150);" title="Close"><i class="fa fa-times"></i></button>';
    $out .= '</div></div>';

    $out .= '<div class="gmail-field-list">';
    $out .= '<div class="gmail-field-row email-autocomplete"><span class="gmail-field-lbl">To</span>'
        . '<input type="text" name="to" id="qr_to" class="gmail-field-input" value="' . htmlspecialchars($reply_ctx['to'], ENT_QUOTES, 'UTF-8') . '" placeholder="Recipients">'
        . '<div class="gmail-toggle-pills">'
        . '<button type="button" class="btn-link" onclick="$(\'#qr_cc_row\').slideToggle(120);">Cc</button>'
        . '<button type="button" class="btn-link" onclick="$(\'#qr_bcc_row\').slideToggle(120);">Bcc</button>'
        . '</div></div>';
    $out .= '<div class="gmail-field-row email-autocomplete" id="qr_cc_row" style="display:none;"><span class="gmail-field-lbl">Cc</span>'
        . '<input type="text" name="cc" id="qr_cc" class="gmail-field-input" value="" placeholder="Cc recipients"></div>';
    $out .= '<div class="gmail-field-row email-autocomplete" id="qr_bcc_row" style="display:none;"><span class="gmail-field-lbl">Bcc</span>'
        . '<input type="text" name="bcc" id="qr_bcc" class="gmail-field-input" value="" placeholder="Bcc recipients"></div>';
    $out .= '<input type="hidden" name="subject" id="qr_subject" value="' . htmlspecialchars($reply_ctx['subject'], ENT_QUOTES, 'UTF-8') . '">';
    $out .= '</div>';

    $out .= '<div class="quick-reply-editor-wrap">';
    $out .= '<div id="quick_reply_editor" class="quick-reply-editable" contenteditable="true" data-placeholder="Write your reply..."></div>';
    $out .= '<textarea name="body" id="qr_body_input" style="display:none;"></textarea>';
    $out .= '<textarea id="qr_signature_payload" style="display:none;">' . htmlspecialchars($staff_sig, ENT_QUOTES, 'UTF-8') . '</textarea>';
    $out .= '<textarea id="qr_quote_payload" style="display:none;">' . htmlspecialchars($quote, ENT_QUOTES, 'UTF-8') . '</textarea>';
    $out .= '</div>';

    $out .= '<div class="quick-reply-quote-bar">';
    $out .= '<label class="checkbox-inline small text-muted" style="margin:0;"><input type="checkbox" id="qr_include_quote" checked> Include previous message</label>';
    if ($staff_sig !== '') {
        $out .= '<label class="checkbox-inline small text-muted" style="margin:0 0 0 12px;"><input type="checkbox" id="qr_include_sig" checked> Append my signature</label>';
    }
    $out .= '</div>';

    $out .= '<div class="gmail-attach-zone mtop10" data-attach-container>';
    $out .= '<div class="gmail-attach-chips"></div>';
    $out .= '<div class="gmail-file-inputs" style="display:none;"><input type="file" name="attachments[]" multiple class="gmail-multi-file-input"></div>';
    $out .= '</div>';

    $out .= '<div class="quick-reply-footer">';
    $out .= '<div class="qr-footer-left">';
    $out .= '<button type="submit" autocomplete="off" data-form="#mailbox-quick-reply-form" data-loading-text="' . _l('wait_text') . '" class="btn btn-primary gmail-send-pill"><i class="fa fa-paper-plane"></i> ' . _l('mailbox_send') . '</button>';
    $out .= '<button type="button" class="btn btn-default btn-sm" onclick="$(this).closest(\'form\').find(\'.gmail-multi-file-input\').trigger(\'click\');"><i class="fa fa-paperclip"></i> Attach files</button>';
    $out .= '</div>';
    $out .= '<button type="button" class="btn btn-link text-danger btn-sm" onclick="$(\'#mailbox_quick_reply_card\').slideUp(150); $(\'#mailbox_bottom_actions_bar\').fadeIn(150);"><i class="fa fa-trash"></i> Discard</button>';
    $out .= '</div>';

    $out .= form_close();
    $out .= '</div></div>';

    return $out;
}
