<?php

defined('BASEPATH') or exit('No direct script access allowed');

$aColumns = [
    db_prefix() . 'mail_outbox.id',
    db_prefix() . 'mail_tags.name as tag_name',
    db_prefix() . 'mail_outbox.to',
    db_prefix() . 'mail_outbox.subject',
    db_prefix() . 'mail_outbox.body',
    db_prefix() . 'mail_outbox.assigned_clients',
    db_prefix() . 'mail_outbox.scheduled_at',
    db_prefix() . 'mail_outbox.date_sent'
];

$sIndexColumn = 'id';
$sTable       = db_prefix() . 'mail_outbox';

$join = [
    'LEFT JOIN ' . db_prefix() . 'mail_tags ON ' . db_prefix() . 'mail_tags.id = ' . db_prefix() . 'mail_outbox.tagid',
    'LEFT JOIN ' . db_prefix() . 'emailtemplates ON ' . db_prefix() . 'emailtemplates.emailtemplateid = ' . db_prefix() . 'mail_outbox.templateid'
];
$where = [];
array_push($where, 'AND trash = 0');
if ($group == 'draft') {
    array_push($where, ' AND draft = 1');
} elseif ($group == 'scheduled') {
    array_push($where, ' AND scheduled_status = "Scheduled"');
} else {
    // For 'sent' group: show normal sent emails AND successfully sent scheduled emails
    array_push($where, ' AND draft = 0');
    if ($group != 'scheduled') {
        array_push($where, ' AND (scheduled_status IS NULL OR scheduled_status = "" OR scheduled_status = "Sent")');
    }
}
array_push($where, ' AND sender_staff_id = '.get_staff_user_id());
$group_by = ' GROUP BY ' . db_prefix() . 'mail_outbox.id';
// Check if timestamp columns exist
$CI = &get_instance();
$additional_fields = [
    db_prefix() . 'mail_outbox.id',
    db_prefix() . 'mail_outbox.stared',
    db_prefix() . 'mail_outbox.important',
    db_prefix() . 'mail_outbox.has_attachment',
    db_prefix() . 'mail_tags.color as tag_color',
    db_prefix() . 'mail_outbox.to',
    db_prefix() . 'mail_outbox.subject',
    db_prefix() . 'mail_outbox.body',
    db_prefix() . 'mail_outbox.assigned_clients',
    db_prefix() . 'mail_outbox.scheduled_at',
    db_prefix() . 'mail_outbox.date_sent'
];

// Add timestamp fields and draft status if they exist
if ($CI->db->field_exists('created_at', db_prefix() . 'mail_outbox')) {
    $additional_fields[] = db_prefix() . 'mail_outbox.created_at';
}
if ($CI->db->field_exists('updated_at', db_prefix() . 'mail_outbox')) {
    $additional_fields[] = db_prefix() . 'mail_outbox.updated_at';
}
$additional_fields[] = db_prefix() . 'mail_outbox.draft';

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, $additional_fields, $group_by, [3]);

$output  = $result['output'];
$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];
    $starred = "fa-star";
    $msg_starred = _l('mailbox_add_star');
    $important = "fa-bookmark";
    $msg_important = _l('mailbox_mark_as_important');
    if ($aRow['stared'] == 1) {
        $starred = "fa-star orange";
        $msg_starred = _l('mailbox_remove_star');
    }
    if ($aRow['important'] == 1) {
        $important = "fa fa-bookmark green";
        $msg_important = _l('mailbox_mark_as_not_important');
    }
    $has_attachment = "";
    if ($aRow['has_attachment'] > 0) {
        $has_attachment = '<i class="fa fa-paperclip pull-right" data-toggle="tooltip" title="'._l('mailbox_file_attachment').'" data-original-title="fa-paperclip"></i>';
    }
    if ($group == "draft") {
        $type = "outbox"; 
    } else {
        $type = "outbox"; // Sent emails use outbox type
    }

    $is_starred = ($aRow['stared'] == 1);
    $msg_starred = $is_starred ? _l('mailbox_remove_star') : _l('mailbox_add_star');
    $is_important = ($aRow['important'] == 1);
    $msg_important = $is_important ? _l('mailbox_mark_as_not_important') : _l('mailbox_mark_as_important');
    $starred_class = $is_starred ? "fa-star orange" : "fa-star";
    $important_class = $is_important ? "fa-bookmark green" : "fa-bookmark";

    // Actions button with hover popup
    $row_actions = '<div class="mail-row-actions">
                    <div class="checkbox mail-select-checkbox"><input type="checkbox" class="mail-checkbox" value="' . $aRow['id'] . '" data-mail-id="' . $aRow['id'] . '"><label></label></div>
                    <button type="button" class="mail-star-btn ' . ($is_starred ? 'is-starred' : '') . '" data-email-id="' . $aRow['id'] . '" data-stared="' . $aRow['stared'] . '" data-group="' . $group . '" data-type="' . $type . '" title="' . $msg_starred . '">
                        <i class="fa fa-star ' . ($is_starred ? 'text-warning' : 'mail-star-unstarred') . '"></i>
                    </button>
                    <div class="mail-actions-dropdown">
                        <button class="btn btn-xs btn-default mail-actions-trigger" type="button" data-toggle="tooltip" title="'. _l('mailbox_actions').'">
                            <i class="fa fa-ellipsis-v"></i>
                        </button>
                        <div class="mail-actions-popup">
                            <a class="mail-action-item" href="javascript:void(0);" data-toggle="tooltip" title="'. $msg_starred.'" onclick="update_field(\''.$group.'\',\'starred\','.$aRow['stared'].','.$aRow['id'].',\''.$type.'\'); return false;">
                                <i class="fa '.$starred_class.'"></i> <span>'. $msg_starred.'</span>
                            </a>
                            <a class="mail-action-item" href="javascript:void(0);" data-toggle="tooltip" title="'. $msg_important.'" onclick="update_field(\''.$group.'\',\'important\','.$aRow['important'].','.$aRow['id'].',\''.$type.'\'); return false;">
                                <i class="fa '.$important_class.'"></i> <span>'. $msg_important.'</span>
                            </a>
                            <a class="mail-action-item" href="javascript:void(0);" data-toggle="tooltip" title="'. _l('mailbox_delete').'" onclick="update_field(\''.$group.'\',\'trash\',1,'.$aRow['id'].',\''.$type.'\'); return false;">
                                <i class="fa fa-trash"></i> <span>'. _l('mailbox_delete').'</span>
                            </a>
                        </div>
                    </div>
                </div>';
    
    // Check if preview pane is enabled
    $preview_enabled = isset($_COOKIE['mailbox_preview_pane']) && $_COOKIE['mailbox_preview_pane'] == '1';
    if ($group == 'draft') {
        $click_action = $preview_enabled ? 'onclick="loadEmailPreview('.$aRow['id'].', \'outbox\'); return false;" href="#"' : 'href="'.admin_url().'mailbox/compose/'.$aRow['id'].'"';
    } else {
        $click_action = $preview_enabled ? 'onclick="loadEmailPreview('.$aRow['id'].', \'outbox\'); return false;" href="#"' : 'href="'.admin_url().'mailbox/outbox/'.$aRow['id'].'"';
    }
    $row_link_start = '<a ' . $click_action . ' class="mail-row-link" data-email-id="' . $aRow['id'] . '">';
    $row_link_end = '</a>';

    // Tag
    $tag_display = '';
    if (!empty($aRow['tag_name'])) {
        $tag_display = '<span class="label mailbox-tag-pill" style="color: #fff; background-color: ' . ($aRow['tag_color'] ?: '#999') . ';">' . htmlspecialchars($aRow['tag_name']) . '</span>';
    }

    // Recipient
    $to_name = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($aRow['to']), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

    // Subject
    $clean_subject = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($aRow['subject']), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($clean_subject === '') {
        $no_subj = _l('mailbox_no_subject');
        $clean_subject = '(' . (($no_subj === 'mailbox_no_subject' || empty($no_subj)) ? 'No Subject' : $no_subj) . ')';
    }

    // Body snippet
    if (function_exists('clean_mailbox_body_snippet')) {
        $snippet_text = clean_mailbox_body_snippet($aRow['body'], 80);
    } else {
        $clean_body = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('/<(style|script)\b[^>]*>.*?<\/\1>/is', ' ', $aRow['body'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $snippet_text = mb_substr($clean_body, 0, 80);
        if (mb_strlen($clean_body) > 80) {
            $snippet_text .= '...';
        }
    }

    // Assigned
    $assigned_clients = trim(preg_replace('/\s+/', ' ', strip_tags($aRow['assigned_clients'])));

    // Scheduled
    $scheduled_display = !empty($aRow['scheduled_at']) ? format_mailbox_date($aRow['scheduled_at']) : '';

    // Date
    if ($group == 'draft') {
        if (isset($aRow['created_at']) && !empty($aRow['created_at'])) {
            $date_display = format_mailbox_date($aRow['created_at']);
        } elseif (isset($aRow['updated_at']) && !empty($aRow['updated_at'])) {
            $date_display = format_mailbox_date($aRow['updated_at']);
        } elseif (!empty($aRow['date_sent'])) {
            $date_display = format_mailbox_date($aRow['date_sent']);
        } else {
            $date_display = '<span class="text-muted">Draft</span>';
        }
    } else {
        $date_display = !empty($aRow['date_sent']) ? format_mailbox_date($aRow['date_sent']) : '-';
    }
    
    $row[] = $row_actions;
    $row[] = $row_link_start . '<div class="mail-cell-tag">' . $tag_display . '</div>' . $row_link_end;
    $row[] = $row_link_start . '<div class="mail-cell-sender" title="' . htmlspecialchars($to_name) . '">' . htmlspecialchars($to_name) . '</div>' . $row_link_end;
    $row[] = $row_link_start . '<div class="mail-cell-subject" title="' . htmlspecialchars($clean_subject) . '">' . htmlspecialchars($clean_subject) . ($has_attachment ? ' ' . $has_attachment : '') . '</div>' . $row_link_end;
    $row[] = $row_link_start . '<div class="mail-cell-body text-muted" title="' . htmlspecialchars($snippet_text) . '">' . htmlspecialchars($snippet_text) . '</div>' . $row_link_end;
    $row[] = $row_link_start . '<div class="mail-cell-assigned" title="' . htmlspecialchars($assigned_clients) . '">' . htmlspecialchars($assigned_clients) . '</div>' . $row_link_end;
    $row[] = $row_link_start . '<div class="mail-cell-scheduled text-muted" title="' . htmlspecialchars($scheduled_display) . '">' . $scheduled_display . '</div>' . $row_link_end;
    $row[] = $row_link_start . '<div class="mail-cell-date text-right" title="' . strip_tags($date_display) . '">' . $date_display . '</div>' . $row_link_end;

    // Add CSS classes for starred and important emails
    $row_classes = ['mailbox-item-row'];
    if ($aRow['stared'] == 1) {
        $row_classes[] = 'mailbox-row-starred';
    }
    if ($aRow['important'] == 1) {
        $row_classes[] = 'mailbox-row-important';
    }
    $row['DT_RowClass'] = implode(' ', $row_classes);

    $output['aaData'][] = $row;
}