<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php echo form_open_multipart($this->uri->uri_string(), ['id' => 'mailbox-compose-form']); ?>

<div class="clearfix mtop20"></div>
<div class="row">
    <div class="col-md-12">
        <div class="form-group">
            <?php
            $to      = '';
            $cc      = '';
            $subject = '';
            $my_staff_email = strtolower(trim(get_staff_email_by_id(get_staff_user_id())));
            $extract_clean_emails = function($raw_str, $exclude_email = '') {
                if (empty($raw_str)) return [];
                $parts = preg_split('/[;,]+/', (string)$raw_str);
                $list = [];
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p === '') continue;
                    if (preg_match('/<([^>]+)>/', $p, $m)) {
                        $p = trim($m[1]);
                    }
                    $p = trim($p, " \t\n\r\0\x0B\"'<>");
                    if ($p !== '' && strpos($p, '@') !== false) {
                        if ($exclude_email !== '' && strtolower($p) === $exclude_email) {
                            continue;
                        }
                        $list[strtolower($p)] = $p;
                    }
                }
                return array_values($list);
            };
            if ('inbox' == $action_type) {
                $clean_from = $extract_clean_emails($mail->from_email ?? '');
                $primary_from = !empty($clean_from) ? $clean_from[0] : trim($mail->from_email ?? '');
                if ('reply' == $method) {
                    $subject = (stripos(trim($mail->subject), 'RE:') === 0) ? $mail->subject : 'RE: '.$mail->subject;
                    $to      = $primary_from;
                } else if ('replyall' == $method) {
                    $subject = (stripos(trim($mail->subject), 'RE:') === 0) ? $mail->subject : 'RE: '.$mail->subject;
                    $all_to  = array_merge([$primary_from], $extract_clean_emails($mail->to ?? '', $my_staff_email));
                    $to      = implode(';', array_values(array_unique(array_filter($all_to))));
                    $cc_list = $extract_clean_emails($mail->cc ?? '', $my_staff_email);
                    $cc      = implode(';', $cc_list);
                } else {
                    $subject = (stripos(trim($mail->subject), 'FW:') === 0 || stripos(trim($mail->subject), 'Fwd:') === 0) ? $mail->subject : 'FW: '.$mail->subject;
                    $mailid = $mail->id ?? preg_replace('/[^0-9.]+/', '', $_SERVER['REQUEST_URI']);
                    $data['attachments'] = $this->mailbox_model->get_mail_attachment($mailid, 'inbox');
                    if (!empty($data['attachments'])) {
                        $filename = $data['attachments']['0']['file_name'];
                        $attachment = base_url() . 'modules/mailbox/uploads/inbox/'.$mailid.'/'.$filename.'';
                    }
                }
            } else {
                if ('reply' == $method) {
                    $subject = (stripos(trim($mail->subject), 'RE:') === 0) ? $mail->subject : 'RE: '.$mail->subject;
                    $to      = implode(';', $extract_clean_emails($mail->to ?? ''));
                } else if ('replyall' == $method) {
                    $subject = (stripos(trim($mail->subject), 'RE:') === 0) ? $mail->subject : 'RE: '.$mail->subject;
                    $to      = implode(';', $extract_clean_emails($mail->to ?? ''));
                    $cc      = implode(';', $extract_clean_emails($mail->cc ?? '', $my_staff_email));
                } else {
                    $subject = (stripos(trim($mail->subject), 'FW:') === 0 || stripos(trim($mail->subject), 'Fwd:') === 0) ? $mail->subject : 'FW: '.$mail->subject;
                    $mailid = $mail->id ?? preg_replace('/[^0-9.]+/', '', $_SERVER['REQUEST_URI']);
                    $data['attachments'] = $this->mailbox_model->get_mail_attachment($mailid, 'outbox');
                    if (!empty($data['attachments'])) {
                        $filename = $data['attachments']['0']['file_name'];
                        $attachment = base_url() . 'modules/mailbox/uploads/outbox/'.$mailid.'/'.$filename.'';
                    }
                }
            }
        ?>
        <?php echo form_hidden('reply_from_id', isset($mail->id) ? $mail->id : ''); ?>
        <div class="form-group email-autocomplete" app-field-wrapper="to">
            <label for="to" class="control-label">
                <?php echo _l('mailbox_to'); ?>
                <i class="fa fa-question-circle" data-toggle="tooltip" title="<?php echo _l('mailbox_multi_email_split'); ?>" style="margin-left: 5px;"></i>
            </label>
            <input type="text" id="to" name="to" class="form-control" value="<?php echo htmlspecialchars($to); ?>">
        </div>
        <?php echo render_input('cc', 'CC', $cc); ?>
        <?php echo render_input('subject', 'mailbox_subject', $subject); ?>

        <div class="form-group select-placeholder">
            <label for="templateid" class="control-label"><?= _l('email_template'); ?></label>
            <select name="templateid" data-live-search="true" id="templateid" class="form-control selectpicker" data-none-selected-text="<?= _l('dropdown_non_selected_tex'); ?>">
                <option></option>
                <?php foreach ($email_templates as $email_template) { ?>
                    <option value="<?= $email_template['emailtemplateid']; ?>" <?= isset($mail) && $mail->templateid == $email_template['emailtemplateid'] ? 'selected' : ''; ?>>
                        <?= e($email_template['name']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        
        <?php
            $CI = &get_instance();
            $my_staff_id = get_staff_user_id();
            $CI->db->select('mail_signature')->from(db_prefix().'staff')->where('staffid', $my_staff_id);
            $current_staff = $CI->db->get()->row();
            $mail_signature = $current_staff ? $current_staff->mail_signature : '';
            $body = $mail->body;
            $attachmentlang = _l('mailbox_single_attachment');
            $ai_enabled = get_option('mailbox_ai_enabled') === '1';
        ?>
        <div class="clearfix mtop10 mbot10">
            <?php if ($ai_enabled) { ?>
                <button type="button" class="btn btn-info pull-right" onclick="mailboxAi.openReplyModal(<?php echo $mail->id; ?>, '<?php echo $action_type; ?>');" style="background: linear-gradient(135deg, #0288d1, #005b9f); border: none; font-weight: 500;">
                    <i class="fa fa-magic"></i> <?php echo _l('mailbox_ai_reply'); ?>
                </button>
            <?php } ?>
        </div>
        <script>var mailboxStaffSignature = <?php echo json_encode($mail_signature ?: ''); ?>;</script>
        <hr />
        <?php 
        if (!empty($attachment)) {
            if (!empty($mail_signature)) {
                echo render_textarea('body', '', '<br><br>---'.$body.'<br>'.$attachmentlang.': <a href="'.$attachment.'">'.$filename.'</a><br><br>'.$mail_signature, [], [], '', 'tinymce tinymce-reply');
            } else {
                echo render_textarea('body', '', '<br><br>---'.$body.'<br>'.$attachmentlang.': <a href="'.$attachment.'">'.$filename.'</a>', [], [], '', 'tinymce tinymce-reply');
            }
        }
        if (empty($attachment)) {
            if (!empty($mail_signature)) {
                echo render_textarea('body', '', '<br><br>---'.$body.'<br>'.$mail_signature, [], [], '', 'tinymce tinymce-reply');
            } else {
                echo render_textarea('body', '', '<br><br>---'.$body.'<br>', [], [], '', 'tinymce tinymce-reply');
            }
        }
        ?>  
        </div>
        <div class="attachments">
            <div class="attachment">
                <div class="mbot15">
                    <div class="form-group">
                        <label for="attachment" class="control-label"><?php echo _l('ticket_add_attachments'); ?></label>
                        <div class="input-group">
                            <input type="file" extension="<?php echo str_replace('.', '', get_option('ticket_attachments_file_extensions')); ?>" filesize="<?php echo file_upload_max_size(); ?>" class="form-control" name="attachments[0]" accept="<?php echo get_ticket_form_accepted_mimes(); ?>">
                            <span class="input-group-btn">
                                <button class="btn btn-success add_more_attachments p8-half" data-max="<?php echo get_option('maximum_allowed_ticket_attachments'); ?>" type="button"><i class="fa fa-plus"></i></button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="btn-group mbpull-left">
            <a href="<?php echo admin_url().'mailbox'; ?>" class="btn btn-warning close-send-template-modal"><?php echo _l('cancel'); ?></a>
        </div>

        <div class="pull-right">
            <button type="submit" autocomplete="off" data-loading-text="<?php echo _l('wait_text'); ?>" class="btn btn-info">
                <i class="fa fa-paper-plane menu-icon"></i>
                <?php echo _l('mailbox_send'); ?>
            </button>
        </div>
    </div>
</div>

<?php echo form_close(); ?>