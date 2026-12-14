<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php echo form_open_multipart($this->uri->uri_string(), ['id' => 'mailbox-compose-form']); ?>

<?php
$to           = '';
$cc           = '';
$bcc          = '';
$subject      = '';
$body         = '';
$scheduled_at = '';
if (isset($mail)) {
    $to           = (string)($mail->to ?? '');
    $cc           = (string)($mail->cc ?? '');
    $bcc          = (string)($mail->bcc ?? '');
    $subject      = (string)($mail->subject ?? '');
    $body         = (string)($mail->body ?? '');
    $scheduled_at = !empty($mail->scheduled_at) ? (is_object($mail->scheduled_at) ? $mail->scheduled_at->format('Y-m-d H:i') : date('Y-m-d H:i', strtotime($mail->scheduled_at))) : '';
}

$CI = &get_instance();
$myid = (int)get_staff_user_id();
$currentuser = $CI->db->select('mail_signature')->from(db_prefix() . 'staff')->where('staffid', $myid)->get()->row();
$mail_signature = $currentuser ? mailbox_normalize_outgoing_html((string)$currentuser->mail_signature) : '';
$ai_enabled = get_option('mailbox_ai_enabled') === '1';

$initial_compose_body = $body !== '' ? $body : '<p><br></p>';
if ($mail_signature !== '' && !isset($mail)) {
    $initial_compose_body .= '<div class="mailbox-sig-wrap">' . $mail_signature . '</div>';
}
?>
<script>var mailboxStaffSignature = <?php echo json_encode($mail_signature ?: ''); ?>;</script>

<div class="gmail-composer-card">
    <div class="gmail-composer-header">
        <div class="gmail-composer-title">
            <span class="gmail-mode-pill"><i class="fa fa-edit"></i> <?php echo isset($mail) ? _l('mailbox_draft') : _l('mailbox_compose'); ?></span>
            <span class="gmail-header-subj"><?php echo $subject !== '' ? htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') : 'New Message'; ?></span>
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
                <button type="button" class="btn btn-xs btn-info gmail-ai-btn" onclick="mailboxAi.openDraftModal();">
                    <i class="fa fa-pencil-square-o"></i> <?php echo _l('mailbox_ai_draft'); ?>
                </button>
            <?php } ?>
            <a href="<?php echo admin_url('mailbox'); ?>" class="btn btn-xs btn-default" title="<?php echo _l('cancel'); ?>">
                <i class="fa fa-times"></i>
            </a>
        </div>
    </div>

    <div class="gmail-field-list">
        <div class="gmail-field-row email-autocomplete">
            <label for="to" class="gmail-field-lbl"><?php echo _l('mailbox_to'); ?></label>
            <input type="text" id="to" name="to" class="gmail-field-input" value="<?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Recipients (comma or semicolon separated)">
            <div class="gmail-toggle-pills">
                <button type="button" class="btn-link" onclick="$('#compose_cc_row').slideToggle(120);">Cc</button>
                <button type="button" class="btn-link" onclick="$('#compose_bcc_row').slideToggle(120);">Bcc</button>
            </div>
        </div>

        <div class="gmail-field-row email-autocomplete" id="compose_cc_row" style="<?php echo $cc !== '' ? '' : 'display:none;'; ?>">
            <label for="cc" class="gmail-field-lbl">Cc</label>
            <input type="text" id="cc" name="cc" class="gmail-field-input" value="<?php echo htmlspecialchars($cc, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Cc recipients">
        </div>

        <div class="gmail-field-row email-autocomplete" id="compose_bcc_row" style="<?php echo $bcc !== '' ? '' : 'display:none;'; ?>">
            <label for="bcc" class="gmail-field-lbl">Bcc</label>
            <input type="text" id="bcc" name="bcc" class="gmail-field-input" value="<?php echo htmlspecialchars($bcc, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Bcc recipients">
        </div>

        <div class="gmail-field-row">
            <label for="subject" class="gmail-field-lbl"><?php echo _l('mailbox_subject'); ?></label>
            <input type="text" id="subject" name="subject" class="gmail-field-input gmail-subject-input" value="<?php echo htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Subject">
        </div>
    </div>

    <div class="gmail-editor-area">
        <?php echo render_textarea('body', '', $initial_compose_body, [], [], '', 'tinymce-manual mailbox-tinymce'); ?>
    </div>

    <div class="gmail-attach-zone" data-attach-container>
        <div class="gmail-attach-chips"></div>
        <div class="gmail-file-inputs" style="display:none;">
            <input type="file" extension="<?php echo str_replace('.', '', get_option('ticket_attachments_file_extensions')); ?>" filesize="<?php echo file_upload_max_size(); ?>" class="gmail-multi-file-input" name="attachments[]" multiple accept="<?php echo get_ticket_form_accepted_mimes(); ?>">
        </div>
    </div>

    <div id="compose_schedule_row" class="gmail-schedule-box" style="<?php echo $scheduled_at !== '' ? '' : 'display:none;'; ?>">
        <?php echo render_datetime_input('scheduled_at', 'mailbox_scheduled_at', $scheduled_at); ?>
    </div>

    <input type="hidden" name="sendmail" id="mb_compose_sendmail" value="outbox">
    <div class="gmail-composer-footer">
        <div class="gmail-footer-left">
            <button type="submit" data-sendmail-val="outbox" autocomplete="off" data-form="#mailbox-compose-form" data-loading-text="<?php echo _l('wait_text'); ?>" class="btn btn-primary gmail-send-pill">
                <i class="fa fa-paper-plane"></i> <?php echo _l('mailbox_send'); ?>
            </button>
            <button type="button" class="btn btn-default btn-sm gmail-attach-trigger" onclick="$(this).closest('form').find('.gmail-multi-file-input').trigger('click');">
                <i class="fa fa-paperclip"></i> Attach files
            </button>
            <button type="button" class="btn btn-default btn-sm" onclick="$('#compose_schedule_row').slideToggle(120);">
                <i class="fa fa-clock-o"></i> Schedule
            </button>
            <?php if (!isset($mail)) { ?>
                <button type="submit" data-sendmail-val="draft" autocomplete="off" data-form="#mailbox-compose-form" data-loading-text="<?php echo _l('wait_text'); ?>" class="btn btn-default btn-sm">
                    <i class="fa fa-save"></i> <?php echo _l('mailbox_save_draft'); ?>
                </button>
            <?php } ?>
            <?php if (isset($mail) && !$mail->draft) { ?>
                <a class="btn btn-default btn-sm" type="button" data-toggle="modal" data-target="#customers_item_modal"><i class="fa fa-user"></i> <?php echo _l('assign_customers'); ?></a>
                <a class="btn btn-default btn-sm" type="button" href="<?= admin_url('mailbox/insert_task_data'); ?>"><i class="fa fa-life-ring"></i> <?php echo _l('assign_task'); ?></a>
                <button class="btn btn-default btn-sm" type="button" data-toggle="modal" data-target="#sales_item_modal"><i class="fa fa-bullhorn"></i> <?php echo _l('assign_to_leads'); ?></button>
                <button class="btn btn-default btn-sm" type="button" data-toggle="modal" data-target="#ticket_item_modal"><i class="fa fa-life-ring"></i> <?php echo _l('assign_to_tickets'); ?></button>
            <?php } ?>
        </div>
        <a href="<?php echo admin_url('mailbox'); ?>" class="btn btn-link text-danger btn-sm">
            <i class="fa fa-trash"></i> Discard
        </a>
    </div>
</div>
<?php echo form_close(); ?>

<div class="modal fade" id="customers_item_modal" tabindex="-1" role="dialog" aria-labelledby="customersItemModalLabel">
    <?php echo form_open_multipart(admin_url().'mailbox/assign_customers', ['id'=>'customer_assign_form']); ?>
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="customersItemModalLabel">
                    <span class="edit-title"><?php echo _l('assign_customers'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-warning affect-warning hide">
                            <?php echo _l('changing_items_affect_warning'); ?>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <div id="customers">
                                        <?php
                                            $selected = mailbox_get_client_companies(isset($outbox_id) ? $outbox_id : '', 'outbox', false);
                                            if (is_admin()) {
                                                echo render_select_with_input_group('select_customers[]', $clients, ['userid', 'company'], 'select_customers', $selected, '<div class="input-group-btn"><a href="#" class="btn btn-default" data-toggle="modal" data-target="#customer_group_modal"><i class="fa fa-plus"></i></a></div>', ['multiple' => true, 'data-actions-box' => true, 'required' => true], [], '', '', false);
                                            } else {
                                                echo render_select('select_customers[]', $clients, ['userid', 'company'], 'select_customers', $selected, ['multiple' => true, 'data-actions-box' => true, 'required' => true], [], '', '', false);
                                            }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="mailbox_id" value="<?php echo isset($outbox_id) ? $outbox_id : '' ?>" >
                        <div class="clearfix mbot15"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
            </div>
        </div>
    </div>
    <?php echo form_close(); ?>
</div>

<div class="modal fade" id="sales_item_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <?php echo form_open_multipart(admin_url().'mailbox/conversationLead', ['id'=>'lead_assign_form']); ?>
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="myModalLabel">
                    <span class="edit-title"><?php echo _l('assign_lead'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-warning affect-warning hide">
                            <?php echo _l('changing_items_affect_warning'); ?>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <div id="leads">
                                        <?php
                                            $selected = [];
                                            if (is_admin() || get_option('staff_members_create_inline_customer_groups') == '1') {
                                                echo render_select_with_input_group('select_lead[]', $leads, ['id', 'name'], 'select_lead', $selected, '<div class="input-group-btn"><a href="#" class="btn btn-default" data-toggle="modal" data-target="#customer_group_modal"><i class="fa fa-plus"></i></a></div>', ['multiple' => true, 'data-actions-box' => true, 'required' => true], [], '', '', false);
                                            } else {
                                                echo render_select('select_lead[]', $leads, ['id', 'name'], 'select_lead', $selected, ['multiple' => true, 'data-actions-box' => true, 'required' => true], [], '', '', false);
                                            }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="outbox_id" value="<?php echo isset($outbox_id) ? $outbox_id : '' ?>" >
                        <div class="clearfix mbot15"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
            </div>
        </div>
    </div>
    <?php echo form_close(); ?>
</div>

<div class="modal fade" id="ticket_item_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <?php echo form_open_multipart(admin_url().'mailbox/conversationTicket', ['id'=>'ticket_assign_form']); ?>
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="myModalLabel">
                    <span class="edit-title"><?php echo _l('assign_ticket'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-warning affect-warning hide">
                            <?php echo _l('changing_items_affect_warning'); ?>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <div id="tickets">
                                        <select id="clientid" name="select_customer[]" multiple="false" data-live-search="true" data-width="100%" class="ajax-search<?php if(isset($invoice) && empty($invoice->clientid)){echo ' customer-removed';} ?>" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
                                            <?php $selected = (isset($invoice) ? $invoice->clientid : '');

                                            if ($selected == '') {
                                                $selected = (isset($customer_id) ? $customer_id: '');
                                            }

                                            if ($selected != '') {
                                                $rel_data = get_relation_data('customer', $selected);
                                                $rel_val = get_relation_values($rel_data,'customer');
                                                echo '<option value="'.$rel_val['id'].'" selected>'.$rel_val['name'].'</option>';
                                            } ?>
							            </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="outbox_id" value="<?php echo isset($outbox_id) ? $outbox_id : '' ?>" >
                        <div class="clearfix mbot15"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
            </div>
        </div>
    </div>
    <?php echo form_close(); ?>
</div>

<div class="modal fade" id="task_item_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <?php echo form_open_multipart(admin_url().'mailbox/conversationTask', ['id'=>'task_assign_form']); ?>
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="myModalLabel">
                    <span class="edit-title"><?php echo _l('assign_task'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-warning affect-warning hide">
                            <?php echo _l('changing_items_affect_warning'); ?>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <div id="tasks">
							            <select id="clientid" name="select_customer[]" multiple="false" data-live-search="true" data-width="100%" class="ajax-search<?php if(isset($invoice) && empty($invoice->clientid)){echo ' customer-removed';} ?>" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
							                <?php $selected = (isset($invoice) ? $invoice->clientid : '');

                                            if ($selected == '') {
                                                $selected = (isset($customer_id) ? $customer_id: '');
                                            }

                                            if ($selected != '') {
                                                $rel_data = get_relation_data('customer', $selected);
                                                $rel_val = get_relation_values($rel_data,'customer');
                                                echo '<option value="'.$rel_val['id'].'" selected>'.$rel_val['name'].'</option>';
                                            } ?>
							            </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="outbox_id" value="<?php echo isset($outbox_id) ? $outbox_id : '' ?>" >
                        <div class="clearfix mbot15"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
            </div>
        </div>
    </div>
    <?php echo form_close(); ?>
</div>