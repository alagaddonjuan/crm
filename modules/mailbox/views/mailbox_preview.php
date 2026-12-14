<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="email-preview">
    <div class="email-header">
        <h4 class="mb-0"><?php echo htmlspecialchars($mailbox->subject); ?></h4>
        <div class="email-meta mt-2">
            <?php 
            // For inbox, show from; for outbox, show the sender
            if ($type == 'inbox') {
                $from_email = isset($mailbox->from_email) ? $mailbox->from_email : '';
                echo '<p class="mb-1"><strong>' . _l('mailbox_from') . ':</strong> ' . htmlspecialchars($mailbox->sender_name);
                if (!empty($from_email)) {
                    echo ' <span class="text-muted">(' . htmlspecialchars($from_email) . ')</span>';
                }
                echo '</p>';
            } else {
                // For outbox, show the sender (staff member)
                echo '<p class="mb-1"><strong>' . _l('mailbox_from') . ':</strong> ' . htmlspecialchars($mailbox->sender_name) . '</p>';
            }
            ?>
            <p class="mb-1"><strong><?php echo _l('mailbox_to'); ?>:</strong> <?php echo htmlspecialchars($mailbox->to); ?></p>
            <?php if (!empty($mailbox->cc)) { ?>
                <p class="mb-1"><strong>CC:</strong> <?php echo htmlspecialchars($mailbox->cc); ?></p>
            <?php } ?>
            <p class="mb-1"><strong><?php echo _l('mailbox_date'); ?>:</strong> 
                <?php 
                // Show appropriate date based on type
                if ($type == 'outbox') {
                    $date_field = !empty($mailbox->date_sent) ? $mailbox->date_sent : 
                                  (!empty($mailbox->updated_at) ? $mailbox->updated_at : 
                                   (isset($mailbox->created_at) ? $mailbox->created_at : ''));
                } else {
                    $date_field = isset($mailbox->date_received) ? $mailbox->date_received : '';
                }
                if (!empty($date_field)) {
                    echo date('d/m/Y H:i', strtotime($date_field));
                } else {
                    echo '-';
                }
                ?>
            </p>
        </div>
        <div class="email-actions mt-3">
            <?php 
            // Determine correct URL based on type and if it's a draft
            $is_draft = isset($mailbox->draft) && $mailbox->draft == 1;
            if ($is_draft) {
                $view_url = admin_url('mailbox/compose/'.$mailbox->id);
            } else {
                $view_url = ($type == 'outbox') ? admin_url('mailbox/outbox/'.$mailbox->id) : admin_url('mailbox/inbox/'.$mailbox->id);
            }
            $reply_url = admin_url('mailbox/reply/'.$mailbox->id.'/reply/'.$type);
            $replyall_url = admin_url('mailbox/reply/'.$mailbox->id.'/replyall/'.$type);
            $forward_url = admin_url('mailbox/reply/'.$mailbox->id.'/forward/'.$type);
            ?>
            <a href="<?php echo $view_url; ?>" class="btn btn-sm btn-primary mr-2">
                <i class="fa fa-external-link"></i> <?php echo $is_draft ? _l('mailbox_edit') : _l('mailbox_open_full'); ?>
            </a>
            <?php if (!$is_draft) { ?>
            <button type="button" class="btn btn-sm btn-success mr-2" onclick="openConvertLeadModal(<?php echo $mailbox->id; ?>, '<?php echo $type; ?>');" style="background: linear-gradient(135deg, #10b981, #059669); border: none; font-weight: 500;" data-toggle="tooltip" title="<?php echo _l('mailbox_convert_to_lead'); ?>">
                <i class="fa fa-user-plus"></i> <?php echo _l('mailbox_convert_to_lead_short'); ?>
            </button>
            <button type="button" class="btn btn-sm btn-warning mr-2" onclick="openConvertTicketModal(<?php echo $mailbox->id; ?>, '<?php echo $type; ?>');" style="background: linear-gradient(135deg, #f59e0b, #d97706); border: none; font-weight: 500; color: #fff;" data-toggle="tooltip" title="<?php echo _l('mailbox_convert_to_ticket'); ?>">
                <i class="fa fa-ticket"></i> <?php echo _l('mailbox_convert_to_ticket_short'); ?>
            </button>
            <?php if (get_option('mailbox_ai_enabled') === '1') { ?>
            <button type="button" class="btn btn-sm btn-default mr-2" onclick="mailboxAi.summarizeEmail(<?php echo $mailbox->id; ?>, '<?php echo $type; ?>', '#ai-preview-summary-container');" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-weight: 500;" data-toggle="tooltip" title="<?php echo _l('mailbox_ai_summarize'); ?>">
                <i class="fa fa-magic"></i> <?php echo _l('mailbox_ai_summarize'); ?>
            </button>
            <?php } ?>
            <a href="<?php echo $reply_url; ?>" class="btn btn-sm btn-primary mr-2" data-toggle="tooltip" title="<?php echo _l('mailbox_reply'); ?>">
                <i class="fa fa-reply"></i> <?php echo _l('mailbox_reply'); ?>
            </a>
            <a href="<?php echo $replyall_url; ?>" class="btn btn-sm btn-info mr-2" data-toggle="tooltip" title="<?php echo _l('mailbox_reply_all'); ?>">
                <i class="fa fa-reply-all"></i> <?php echo _l('mailbox_reply_all'); ?>
            </a>
            <a href="<?php echo $forward_url; ?>" class="btn btn-sm btn-secondary mr-2" data-toggle="tooltip" title="<?php echo _l('mailbox_forward'); ?>">
                <i class="fa fa-share"></i> <?php echo _l('mailbox_forward'); ?>
            </a>
            <?php } ?>
        </div>
    </div>
    
    <hr>
    <div id="ai-preview-summary-container" style="display:none; margin-bottom: 15px;"></div>
    <div class="email-body">
        <?php
        $preview_frame_id   = 'mailbox_preview_frame_' . (int)$mailbox->id;
        $preview_meta       = [];
        $preview_sender     = ($type === 'outbox') ? (string)get_staff_email_by_id((int)($mailbox->sender_staff_id ?? 0)) : (string)($mailbox->from_email ?? '');
        $preview_frame_html = render_mailbox_isolated_body(
            $mailbox->body,
            get_staff_user_id(),
            ['id' => $preview_frame_id],
            [
                'mail_id'      => $mailbox->id,
                'type'         => $type,
                'attachments'  => isset($attachments) && is_array($attachments) ? $attachments : [],
                'sender_email' => $preview_sender,
                'show_images'  => ($type === 'outbox'),
            ],
            $preview_meta
        );
        echo render_mailbox_image_trust_banner($preview_meta, $preview_frame_id);
        echo $preview_frame_html;
        ?>
    </div>
    <?php
    if (!empty($attachments) && is_array($attachments)) {
        echo '<hr>' . render_mailbox_attachments_grid(
            $attachments,
            $mailbox->id,
            $type,
            $preview_meta['inline_files'] ?? [],
            $mailbox->has_attachment ?? 0
        );
    }
    ?>
</div>

<style>
.email-preview {
    max-height: 600px;
    overflow-y: auto;
}
.email-preview .email-body {
    max-height: 400px;
    overflow-y: auto;
}
.table-mailbox tbody tr.selected {
    background-color: #f0f0f0;
}
</style>
