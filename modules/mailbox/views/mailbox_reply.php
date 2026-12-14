<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php
$my_staff_id    = (int)get_staff_user_id();
$my_staff_email = strtolower(trim((string)get_staff_email_by_id($my_staff_id)));
$reply_ctx      = mailbox_compute_reply_context($mail, $action_type, $method, $my_staff_email);
$to             = $reply_ctx['to'];
$cc             = $reply_ctx['cc'];
$subject        = $reply_ctx['subject'];

$CI = &get_instance();
$current_staff  = $CI->db->select('mail_signature')->from(db_prefix() . 'staff')->where('staffid', $my_staff_id)->get()->row();
$mail_signature = $current_staff ? mailbox_normalize_outgoing_html((string)$current_staff->mail_signature) : '';
$ai_enabled     = get_option('mailbox_ai_enabled') === '1';

$orig_attachments = isset($attachments) && is_array($attachments) ? $attachments : [];
$quote_html       = mailbox_build_clean_quote_html($mail, $action_type, $method, $orig_attachments);
$quote_preview_id = 'mb_reply_quote_preview_' . (int)$mail->id;

$initial_editor_html = '<p><br></p>';
if ($mail_signature !== '') {
    $initial_editor_html .= '<div class="mailbox-sig-wrap">' . $mail_signature . '</div>';
}

$mode_badge = 'Reply';
$mode_icon  = 'fa-reply';
if ($method === 'replyall') {
    $mode_badge = _l('mailbox_reply_all');
    $mode_icon  = 'fa-reply-all';
} elseif ($method === 'forward') {
    $mode_badge = _l('mailbox_forward');
    $mode_icon  = 'fa-share';
} else {
    $mode_badge = _l('mailbox_reply');
}
?>

<?php echo form_open_multipart($this->uri->uri_string(), ['id' => 'mailbox-compose-form', 'class' => 'gmail-compose-form']); ?>
<?php echo form_hidden('reply_from_id', isset($mail->id) ? $mail->id : ''); ?>
<script>var mailboxStaffSignature = <?php echo json_encode($mail_signature ?: ''); ?>;</script>

<div class="gmail-composer-card">
    <div class="gmail-composer-header">
        <div class="gmail-composer-title">
            <span class="gmail-mode-pill"><i class="fa <?php echo $mode_icon; ?>"></i> <?php echo htmlspecialchars($mode_badge, ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="gmail-header-subj" title="<?php echo htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="gmail-composer-header-actions">
            <div class="gmail-template-picker" title="<?= _l('email_template'); ?>">
                <select name="templateid" data-live-search="true" id="templateid" class="selectpicker" data-width="190px" data-style="btn-default btn-xs" data-none-selected-text="<?= _l('email_template'); ?>">
                    <option value=""></option>
                    <?php foreach ($email_templates as $email_template) { ?>
                        <option value="<?= $email_template['emailtemplateid']; ?>" <?= isset($mail) && $mail->templateid == $email_template['emailtemplateid'] ? 'selected' : ''; ?>>
                            <?= e($email_template['name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <?php if ($ai_enabled) { ?>
                <button type="button" class="btn btn-xs btn-info gmail-ai-btn" onclick="mailboxAi.openReplyModal(<?php echo (int)$mail->id; ?>, '<?php echo htmlspecialchars($action_type, ENT_QUOTES, 'UTF-8'); ?>');">
                    <i class="fa fa-magic"></i> <?php echo _l('mailbox_ai_reply'); ?>
                </button>
            <?php } ?>
            <a href="<?php echo admin_url('mailbox?group=' . ($action_type === 'outbox' ? 'sent' : 'inbox')); ?>" class="btn btn-xs btn-default" title="<?php echo _l('cancel'); ?>">
                <i class="fa fa-times"></i>
            </a>
        </div>
    </div>

    <div class="gmail-field-list">
        <div class="gmail-field-row email-autocomplete">
            <label for="to" class="gmail-field-lbl"><?php echo _l('mailbox_to'); ?></label>
            <input type="text" id="to" name="to" class="gmail-field-input" value="<?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Recipients (comma or semicolon separated)">
            <div class="gmail-toggle-pills">
                <button type="button" class="btn-link" onclick="$('#reply_cc_row').slideToggle(120);">Cc</button>
                <button type="button" class="btn-link" onclick="$('#reply_bcc_row').slideToggle(120);">Bcc</button>
            </div>
        </div>

        <div class="gmail-field-row email-autocomplete" id="reply_cc_row" style="<?php echo $cc !== '' ? '' : 'display:none;'; ?>">
            <label for="cc" class="gmail-field-lbl">Cc</label>
            <input type="text" id="cc" name="cc" class="gmail-field-input" value="<?php echo htmlspecialchars($cc, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Cc recipients">
        </div>

        <div class="gmail-field-row email-autocomplete" id="reply_bcc_row" style="display:none;">
            <label for="bcc" class="gmail-field-lbl">Bcc</label>
            <input type="text" id="bcc" name="bcc" class="gmail-field-input" value="" placeholder="Bcc recipients">
        </div>

        <div class="gmail-field-row">
            <label for="subject" class="gmail-field-lbl"><?php echo _l('mailbox_subject'); ?></label>
            <input type="text" id="subject" name="subject" class="gmail-field-input gmail-subject-input" value="<?php echo htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
    </div>

    <div class="gmail-editor-area">
        <?php echo render_textarea('body', '', $initial_editor_html, [], [], '', 'tinymce-manual mailbox-tinymce'); ?>
    </div>

    <!-- Gmail-style Quoted History Toggle & Preview -->
    <div class="gmail-quoted-section" id="mailbox-quoted-section">
        <div class="gmail-quoted-bar">
            <button type="button" class="gmail-dots-btn" onclick="$('#<?php echo $quote_preview_id; ?>_wrap').slideToggle(140, function(){ if(typeof window.mailboxResizeAllEmailFrames === 'function'){ window.mailboxResizeAllEmailFrames(); } });" title="Show or hide quoted message">
                &bull;&bull;&bull;
            </button>
            <label class="checkbox-inline small text-muted" style="margin: 0 0 0 8px;">
                <input type="checkbox" id="mailbox_include_quoted" checked>
                <?php echo $method === 'forward' ? 'Include forwarded message' : 'Include previous message'; ?>
            </label>
            <button type="button" class="btn-link small text-primary mleft10" onclick="mailboxPullQuoteIntoEditor(this);" title="Insert the quoted message into the rich text editor so you can edit it directly">
                <i class="fa fa-pencil"></i> Edit quoted text inline
            </button>
        </div>

        <div id="<?php echo $quote_preview_id; ?>_wrap" class="gmail-quoted-preview-wrap" style="<?php echo $method === 'forward' ? '' : 'display:none;'; ?>">
            <?php
            $q_meta = [];
            echo render_mailbox_isolated_body(
                $quote_html,
                $my_staff_id,
                ['id' => $quote_preview_id],
                [
                    'mail_id'      => $mail->id,
                    'type'         => $action_type,
                    'attachments'  => $orig_attachments,
                    'sender_email' => $mail->from_email ?? '',
                    'show_images'  => true,
                ],
                $q_meta
            );
            ?>
        </div>
        <textarea id="mailbox_quoted_html_payload" style="display:none;"><?php echo htmlspecialchars($quote_html, ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <?php if ($method === 'forward' && !empty($orig_attachments)) { ?>
        <div class="gmail-forward-attachments">
            <div class="gmail-forward-att-title"><i class="fa fa-paperclip"></i> Original attachments to include when forwarding:</div>
            <div class="gmail-attach-chips">
                <?php foreach ($orig_attachments as $oa) {
                    $fn = trim((string)($oa['file_name'] ?? ''));
                    if ($fn === '') continue;
                    $safe_fn = htmlspecialchars($fn, ENT_QUOTES, 'UTF-8');
                ?>
                    <label class="gmail-attach-chip gmail-forward-chip">
                        <input type="checkbox" name="forward_attachments[]" value="<?php echo $safe_fn; ?>" checked>
                        <i class="<?php echo get_mime_class($oa['file_type'] ?? ''); ?>"></i>
                        <span><?php echo $safe_fn; ?></span>
                    </label>
                <?php } ?>
            </div>
        </div>
    <?php } ?>

    <div class="gmail-attach-zone" data-attach-container>
        <div class="gmail-attach-chips"></div>
        <div class="gmail-file-inputs" style="display:none;">
            <input type="file" extension="<?php echo str_replace('.', '', get_option('ticket_attachments_file_extensions')); ?>" filesize="<?php echo file_upload_max_size(); ?>" class="gmail-multi-file-input" name="attachments[]" multiple accept="<?php echo get_ticket_form_accepted_mimes(); ?>">
        </div>
    </div>

    <div class="gmail-composer-footer">
        <div class="gmail-footer-left">
            <button type="submit" autocomplete="off" data-form="#mailbox-compose-form" data-loading-text="<?php echo _l('wait_text'); ?>" class="btn btn-primary gmail-send-pill">
                <i class="fa fa-paper-plane"></i> <?php echo _l('mailbox_send'); ?>
            </button>
            <button type="button" class="btn btn-default btn-sm gmail-attach-trigger" onclick="$(this).closest('form').find('.gmail-multi-file-input').trigger('click');">
                <i class="fa fa-paperclip"></i> Attach files
            </button>
        </div>
        <a href="<?php echo admin_url('mailbox?group=' . ($action_type === 'outbox' ? 'sent' : 'inbox')); ?>" class="btn btn-link text-danger btn-sm">
            <i class="fa fa-trash"></i> Discard
        </a>
    </div>
</div>

<?php echo form_close(); ?>