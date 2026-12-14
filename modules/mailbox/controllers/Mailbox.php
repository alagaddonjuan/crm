<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Maibox Controller.
 */
class Mailbox extends AdminController
{
    /**
     * Controler __construct function to initialize options.
     */
    public function __construct()
    {
        try {
            parent::__construct();
            $this->load->model('mailbox_model');
            $this->load->model('emails_model');
        } catch (Exception $e) {
            throw $e; // Re-throw to let CodeIgniter handle it
        } catch (Error $e) {
            throw $e; // Re-throw to let CodeIgniter handle it
        }
    }

    /**
     * Test endpoint to check if module is loading
     */
    public function test()
    {
        echo json_encode([
            'status' => 'ok',
            'message' => 'Mailbox module is loading correctly',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        die();
    }

    /**
     * Go to Mailbox home page.
     *
     * @return view
     */
    public function index()
    {
        try {
            $data['title'] = _l('mailbox');
            $data['bodyclass'] = 'mailbox mailbox-emails';
            $group         = !$this->input->get('group') ? 'inbox' : $this->input->get('group');
            $data['group'] = $group;

            $data['clients']            = $this->mailbox_model->select_client();
            $data['leads']              = $this->mailbox_model->select_lead();
            $data['tickets']            = $this->mailbox_model->select_ticket();
            $data['contacts']           = $this->mailbox_model->select_contact();
            $data['staffs']             = $this->mailbox_model->select_staff();

            // Load rules if rules group
            if ($group == 'rules' && $this->db->table_exists(db_prefix() . 'mail_rules')) {
                $data['rules'] = $this->mailbox_model->get_rules(get_staff_user_id());
            }

            $this->load->view('mailbox', $data);

        } catch (Exception $e) {
            show_error('Mailbox Error: ' . $e->getMessage() . '<br><br>File: ' . $e->getFile() . '<br>Line: ' . $e->getLine() . '<br><br><pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>', 500, 'Mailbox Module Error');
        } catch (Error $e) {
            show_error('Mailbox Fatal Error: ' . $e->getMessage() . '<br><br>File: ' . $e->getFile() . '<br>Line: ' . $e->getLine() . '<br><br><pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>', 500, 'Mailbox Module Fatal Error');
        } catch (Throwable $e) {
            show_error('Mailbox Throwable Error: ' . $e->getMessage() . '<br><br>File: ' . $e->getFile() . '<br>Line: ' . $e->getLine() . '<br><br><pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>', 500, 'Mailbox Module Throwable Error');
        }
    }

    /**
     * User configuration page
     * Separate from main mailbox view
     */
    /**
     * Clear OAuth credentials
     */
    public function clear_oauth_credentials()
    {
        $staffId = get_staff_user_id();

        $updateData = [
            'oauth_client_id' => null,
            'oauth_client_secret' => null,
            'oauth_tenant_id' => null,
            'oauth_provider' => null,
            'oauth_access_token' => null,
            'oauth_refresh_token' => null,
            'oauth_token_expires_at' => null
        ];

        $this->db->where('staffid', $staffId);
        $result = $this->db->update(db_prefix() . 'staff', $updateData);

        if ($result) {
            log_activity('OAuth credentials cleared for staff: ' . $staffId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    /**
     * User configuration page
     * Separate from main mailbox view
     */
    public function config()
    {
        $data['title'] = _l('mailbox_config');
        $data['bodyclass'] = 'mailbox mailbox-config';

        if ($this->input->post()) {
            $current_staff_id = get_staff_user_id();
            // Debug logs removed to minimize activity log noise

            $this->load->model('staff_model');

            // Prepare update data
            $updateData = [];

            // Handle password if provided
            if (!empty($this->input->post('mail_password'))) {
                $updateData['mail_password'] = encrypt_mail_password($this->input->post('mail_password'));
            }

            // Handle signature (false parameter preserves full HTML formatting)
            if ($this->input->post('mail_signature') !== null) {
                $updateData['mail_signature'] = $this->input->post('mail_signature', false);
            }

            // Handle IMAP configuration (only for password auth)
            if ($this->input->post('auth_method') === 'password') {
                if ($this->input->post('imap_server') !== null) {
                    $updateData['imap_server'] = trim($this->input->post('imap_server'));
                }

                if ($this->input->post('imap_port') !== null) {
                    $updateData['imap_port'] = (int) $this->input->post('imap_port');
                }

                if ($this->input->post('imap_encryption') !== null) {
                    $updateData['imap_encryption'] = $this->input->post('imap_encryption');
                }

                // Handle SMTP configuration (for sending emails)
                if ($this->input->post('smtp_host') !== null) {
                    $updateData['smtp_host'] = trim($this->input->post('smtp_host'));
                }

                if ($this->input->post('smtp_port') !== null) {
                    $updateData['smtp_port'] = (int) $this->input->post('smtp_port');
                }

                if ($this->input->post('smtp_encryption') !== null) {
                    $updateData['smtp_encryption'] = $this->input->post('smtp_encryption');
                }

                if ($this->input->post('smtp_username') !== null) {
                    $updateData['smtp_username'] = trim($this->input->post('smtp_username'));
                }

                if ($this->input->post('smtp_password') !== null && $this->input->post('smtp_password') !== '') {
                    $updateData['smtp_password'] = encrypt_mail_password($this->input->post('smtp_password'));
                } elseif (!empty($updateData['mail_password'])) {
                    $existing_staff = $this->staff_model->get($current_staff_id);
                    if (empty($existing_staff->smtp_password)) {
                        $updateData['smtp_password'] = $updateData['mail_password'];
                    }
                }
            }

            // Handle IMAP folder mappings (applies to both password and OAuth)
            $folder_fields = ['imap_folder_scan', 'imap_sent_folder', 'imap_draft_folder', 'imap_trash_folder', 'imap_spam_folder', 'imap_archive_folder'];
            foreach ($folder_fields as $field) {
                if ($this->input->post($field) !== null) {
                    $updateData[$field] = trim($this->input->post($field));
                }
            }

            // Handle import preferences (applies to both password and OAuth)
            if ($this->input->post('only_loop_on_unseen_emails') !== null) {
                $updateData['only_loop_on_unseen_emails'] = $this->input->post('only_loop_on_unseen_emails');
            }

            // Handle HTML rendering preference (applies to both password and OAuth)
            if ($this->input->post('enable_html') !== null) {
                $updateData['enable_html'] = $this->input->post('enable_html');
            }

            // Handle sync read status to server (applies to both password and OAuth)
            if ($this->input->post('sync_read_status_to_server') !== null) {
                $updateData['sync_read_status_to_server'] = $this->input->post('sync_read_status_to_server');
            }

            // Handle OAuth credentials (if OAuth method is selected)
            if ($this->input->post('auth_method') === 'oauth2') {
                $selected_provider = $this->input->post('oauth_provider_selected');
                // OAuth method selected (debug logs removed for cleaner activity log)

                if ($selected_provider === 'gmail' || $selected_provider === 'outlook') {
                    // Generic OAuth credentials (same field names for both providers)
                    $client_id = $this->input->post('oauth_client_id');
                    $client_secret = $this->input->post('oauth_client_secret');

                    if (!empty($client_id)) {
                        $updateData['oauth_client_id'] = encrypt_mail_password($client_id);
                    }
                    if (!empty($client_secret)) {
                        $updateData['oauth_client_secret'] = encrypt_mail_password($client_secret);
                    }

                    // Outlook-specific: Tenant ID
                    if ($selected_provider === 'outlook' && !empty($this->input->post('oauth_tenant_id'))) {
                        $updateData['oauth_tenant_id'] = $this->input->post('oauth_tenant_id');
                    }

                    // DON'T set oauth_provider here - it will be set AFTER successful OAuth authorization
                    // This prevents showing "Connected" status before tokens are obtained
                }
            }

            // Handle auth_method - only update if OAuth is not connected or password is being set
            $staff = $this->staff_model->get(get_staff_user_id());
            if (empty($staff->oauth_provider) || !empty($this->input->post('mail_password'))) {
                if ($this->input->post('auth_method') !== null) {
                    $updateData['auth_method'] = $this->input->post('auth_method');
                }
            }

            // Update using model method
            if (!empty($updateData)) {
                // Debug logs removed to minimize activity log noise

                $res = $this->mailbox_model->update_config($updateData, $current_staff_id);

                if ($res) {
                    // Database update successful (verification logs removed)

                    // Verify the save by re-fetching the staff record
                    $this->load->model('staff_model');
                    $verified_staff = $this->staff_model->get($current_staff_id);

                    $has_client_id = !empty($verified_staff->oauth_client_id);
                    $has_secret = !empty($verified_staff->oauth_client_secret);

                    set_alert('success', _l('mailbox_email_config_successfully'));

                    // If OAuth credentials were saved, redirect to OAuth authorization
                    $selected_provider = $this->input->post('oauth_provider_selected');
                    if ($this->input->post('auth_method') === 'oauth2'
                        && !empty($selected_provider)
                        && (!empty($updateData['oauth_client_id']) || !empty($updateData['oauth_client_secret']))) {
                        $redirect_url = admin_url('mailbox/oauth/authorize?provider=' . $selected_provider);
                        redirect($redirect_url);
                    } else {
                        redirect(admin_url('mailbox/config'));
                    }
                } else {
                    // Update failed
                    set_alert('danger', 'Failed to save mailbox configuration. Please check the Activity Log for details.');
                    redirect(admin_url('mailbox/config'));
                }
            } else {
                // No data to update (log removed for cleaner activity log)
            }
        }

        $this->load->model('staff_model');
        $data['member'] = $this->staff_model->get(get_staff_user_id());
        $this->load->view('mailbox/mailbox_config', $data);
    }

    /**
     * Go to Compose Form.
     *
     * @param int $outbox_id
     *
     * @return view
     */
    public function compose($outbox_id = null)
    {
        $data['title'] = _l('mailbox');
        $group         = 'compose';
        $data['group'] = $group;
        if ($this->input->post()) {
            $data            = $this->input->post();
            if ($this->input->post('body', false) !== null) {
                $data['body'] = $this->input->post('body', false);
            }
            $id              = $this->mailbox_model->add($data, get_staff_user_id(), $outbox_id);
            if ($id) {
                if ('draft' == $this->input->post('sendmail')) {
                    set_alert('success', _l('mailbox_email_draft_successfully', $id));
                    redirect(admin_url('mailbox?group=draft'));
                } else {
                    if (!empty($this->mailbox_model->last_send_error)) {
                        set_alert('warning', 'Email saved to Sent folder, but outgoing delivery reported an issue: ' . $this->mailbox_model->last_send_error);
                    } else {
                        set_alert('success', _l('mailbox_email_sent_successfully', $id));
                    }
                    redirect(admin_url('mailbox?group=sent'));
                }
            } else {
                set_alert('danger', 'Failed to send or save email. Please check recipients and mail configuration.');
            }
        }

		$data['email_templates'] = $this->emails_model->get([
            'language' => 'english',
            'type' => 'mailbox',
            'active' => true,
        ]);

        if (isset($outbox_id)) {
            $mail                   = $this->mailbox_model->get($outbox_id, 'outbox');
            $data['mail']           = $mail;
            $data['outbox_id']      = $outbox_id;
        }
        $data['clients']            = $this->mailbox_model->select_client();
        $data['leads']              = $this->mailbox_model->select_lead();
        $data['tickets']            = $this->mailbox_model->select_ticket();
        $data['contacts']           = $this->mailbox_model->select_contact();
        $data['staffs']             = $this->mailbox_model->select_staff();
        $this->load->view('mailbox', $data);
    }

    /**
     * Get list email to dislay on datagrid.
     *
     * @param string $group
     *
     * @return
     */
    public function table($group = 'inbox')
    {
        if ($this->input->is_ajax_request()) {
            if ('sent' == $group || 'draft' == $group || 'scheduled' == $group) {
                $this->app->get_table_data(module_views_path('mailbox', 'table_outbox'), [
                    'group' => $group,
                ]);
            } else {
                $this->app->get_table_data(module_views_path('mailbox', 'table'), [
                    'group' => $group,
                ]);
            }
        }
    }

    /**
     * Get list email for preview pane (limited columns).
     *
     * @param string $group
     *
     * @return
     */
    public function table_preview($group = 'inbox')
    {
        if ($this->input->is_ajax_request()) {
            if ('sent' == $group || 'draft' == $group || 'scheduled' == $group) {
                // For sent/draft/scheduled, use regular table (preview pane not typically used)
                $this->app->get_table_data(module_views_path('mailbox', 'table_outbox'), [
                    'group' => $group,
                ]);
            } else {
                $this->app->get_table_data(module_views_path('mailbox', 'table_preview'), [
                    'group' => $group,
                ]);
            }
        }
    }

    /**
     * Go to Inbox Page.
     *
     * @param int $id
     *
     * @return view
     */
    public function inbox($id)
    {
        $inbox = $this->mailbox_model->get($id, 'inbox');

        // ALWAYS mark as read in single view (user explicitly clicked to open it)
        // Single view = intentional action, should always mark as read
        if ($inbox->read == 0) {
            $this->mailbox_model->update_field('detail', 'read', 1, $id, 'inbox');
        }

        $data['title']          = $inbox->subject;
        $group                  = 'detail';
        $data['group']          = $group;
        $data['mailbox']        = $inbox;
        $data['type']           = 'inbox';

        // Get attachments from database
        $attachments = $this->mailbox_model->get_mail_attachment($id, 'inbox');
        $data['attachments'] = $attachments;

        // Log for debugging
        if (empty($attachments) && isset($inbox->has_attachment) && $inbox->has_attachment > 0) {
            log_activity('Warning: Email ID ' . $id . ' has has_attachment=1 but no attachment records found in database', null);
        } elseif (!empty($attachments)) {
            log_activity('Found ' . count($attachments) . ' attachment(s) for email ID: ' . $id, null);
        }

        $data['clients']        = $this->mailbox_model->select_client();
        $data['leads']          = $this->mailbox_model->select_lead();
        $data['tickets']        = $this->mailbox_model->select_ticket();
        $data['contacts']       = $this->mailbox_model->select_contact();
        $data['staffs']         = $this->mailbox_model->select_staff();
        $data['mailbox_id']     = $id;
        $data['bodyclass']      = 'mailbox mailbox-emails mailbox-detail dynamic-create-groups';

        $this->mailbox_model->check_mailbox($id, 'inbox');

        $this->load->view('mailbox', $data);
    }

    /**
     * Go to Outbox Page.
     *
     * @param int $id
     *
     * @return view
     */
    public function outbox($id)
    {
        $outbox                 = $this->mailbox_model->get($id, 'outbox');
        $data['title']          = $outbox->subject;
        $group                  = 'detail';
        $data['group']          = $group;
        $data['mailbox']        = $outbox;
        $data['type']           = 'outbox';
        $data['attachments']    = $this->mailbox_model->get_mail_attachment($id, 'outbox');
        $data['leads']          = $this->mailbox_model->select_lead();
        $data['tickets']        = $this->mailbox_model->select_ticket();
        $data['contacts']       = $this->mailbox_model->select_contact();
        $data['staffs']         = $this->mailbox_model->select_staff();
        $data['mailbox_id']     = $id;
        $data['bodyclass']      = 'mailbox mailbox-emails mailbox-detail dynamic-create-groups';

        $this->mailbox_model->check_mailbox($id, 'outbox');

        $this->load->view('mailbox', $data);
    }

    /**
     * update email status.
     *
     * @return json
     */
    public function update_field()
    {
        if ($this->input->post()) {
            $group  = $this->input->post('group');
            $action = $this->input->post('action');
            $value  = $this->input->post('value');
            $id     = $this->input->post('id');
            $type   = $this->input->post('type');

            // Handle snooze action (special case - datetime value)
            if ('snooze' == $action) {
                $snooze_datetime = $this->input->post('snooze_datetime');
                if (!empty($snooze_datetime)) {
                    $arr_id = explode(',', $id);
                    foreach ($arr_id as $mail_id) {
                        if (strlen(trim($mail_id)) > 0) {
                            $this->db->where('id', $mail_id);
                            $this->db->update(db_prefix() . 'mail_'.$type, [
                                'snoozed_until' => $snooze_datetime,
                            ]);
                        }
                    }
                    $res = true;
                    $message = _l('mailbox_snooze').' '._l('mailbox_success');
                } else {
                    // Un-snooze (clear snoozed_until)
                    $arr_id = explode(',', $id);
                    foreach ($arr_id as $mail_id) {
                        if (strlen(trim($mail_id)) > 0) {
                            $this->db->where('id', $mail_id);
                            $this->db->update(db_prefix() . 'mail_'.$type, [
                                'snoozed_until' => null,
                            ]);
                        }
                    }
                    $res = true;
                    $message = _l('mailbox_unsnooze').' '._l('mailbox_success');
                }
            } else {
                // Handle other actions
                // Toggle behavior for starred/important, but NOT for read/trash
                // Read action should respect the value sent (for auto-mark on preview/single view)
                if ('trash' != $action && 'read' != $action) {
                    // Toggle for starred, important, etc.
                    if (1 == $value) {
                        $value = 0;
                    } else {
                        $value = 1;
                    }
                }
                // For 'read' action, use the value as-is (1 = read, 0 = unread)
                // This allows auto-mark on preview/single view to work correctly
                $res     = $this->mailbox_model->update_field($group, $action, $value, $id, $type);
                $message = _l('mailbox_'.$action).' '._l('mailbox_success');
            }

            if (false == $res) {
                $message = _l('mailbox_'.$action).' '._l('mailbox_fail');
            }
          
            echo json_encode([
                'success' => $res,
                'message' => $message,
            ]);
        }
    }

    /**
     * Get all emails in a thread (for expand/collapse functionality)
     *
     * @return json
     */
    public function get_thread_emails()
    {
        $thread_id = $this->input->post('thread_id');
        $group = $this->input->post('group') ?: 'inbox';

        if (empty($thread_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Thread ID required'
            ]);
            return;
        }

        // Check if threading is enabled
        $threading_enabled = $this->db->field_exists('thread_id', db_prefix() . 'mail_inbox')
            && ('1' == get_option('mailbox_threading_enabled'));

        if (!$threading_enabled) {
            echo json_encode([
                'success' => false,
                'message' => 'Threading not enabled'
            ]);
            return;
        }

        // Build WHERE conditions based on group
        $this->db->where('thread_id', $thread_id);
        $this->db->where('to_staff_id', get_staff_user_id());

        // Apply group filters
        if ($group == 'trash') {
            $this->db->where('trash', 1);
        } else if ($group == 'starred') {
            $this->db->where('stared', 1);
            $this->db->where('trash', 0);
        } else if ($group == 'sent') {
            $this->db->where('read', 1);
            $this->db->where('trash', 0);
        } else if ($group == 'archived') {
            if ($this->db->field_exists('archived', db_prefix() . 'mail_inbox')) {
                $this->db->where('archived', 1);
            }
        } else if ($group == 'snoozed') {
            if ($this->db->field_exists('snoozed_until', db_prefix() . 'mail_inbox')) {
                $this->db->where('snoozed_until IS NOT NULL AND snoozed_until > NOW()');
            }
        } else {
            // inbox or other - exclude trash
            $this->db->where('trash', 0);
        }

        // Order by date
        $this->db->order_by('date_received', 'ASC');

        $emails = $this->db->get(db_prefix() . 'mail_inbox')->result_array();

        // Format emails for display
        $formatted_emails = [];
        foreach ($emails as $email) {
            $formatted_emails[] = [
                'id' => $email['id'],
                'sender_name' => $email['sender_name'],
                'subject' => $email['subject'],
                'body' => text_limiter(clear_textarea_breaks($email['body']), 6, '...'),
                'date_received' => format_mailbox_date($email['date_received']),
                'read' => $email['read'],
                'stared' => $email['stared'],
                'important' => $email['important'],
                'has_attachment' => $email['has_attachment'],
                'in_reply_to' => isset($email['in_reply_to']) ? $email['in_reply_to'] : null,
            ];
        }

        echo json_encode([
            'success' => true,
            'emails' => $formatted_emails,
            'count' => count($formatted_emails)
        ]);
    }

    /**
     * Action for reply, reply all and forward.
     *
     * @param int    $id
     * @param string $method
     * @param string $type
     *
     * @return view
     */
    public function reply($id, $method = 'reply', $type = 'inbox')
    {
        $mail          = $this->mailbox_model->get($id, $type);
        $data['title'] = _l('mailbox');
        $group         = 'compose';
        $data['group'] = $group;
        if ($this->input->post()) {
            $data                  = $this->input->post();
            if ($this->input->post('body', false) !== null) {
                $data['body'] = $this->input->post('body', false);
            }
            $data['reply_from_id'] = $id;
            $data['reply_type']    = $type;
            $id                    = $this->mailbox_model->add($data, get_staff_user_id());
            if ($id) {
                if (!empty($this->mailbox_model->last_send_error)) {
                    set_alert('warning', 'Reply saved to Sent folder, but outgoing delivery reported an issue: ' . $this->mailbox_model->last_send_error);
                } else {
                    set_alert('success', _l('mailbox_email_sent_successfully', $id));
                }
                redirect(admin_url('mailbox?group=sent'));
            } else {
                set_alert('danger', 'Failed to send reply. Please check recipients and mail configuration.');
            }
        }
        $data['attachments'] = $this->mailbox_model->get_mail_attachment($id, $type);
        $data['group']       = $group;
        $data['type']        = 'reply';
        $data['action_type'] = $type;
        $data['method']      = $method;
        $data['mail']        = $mail;

        // Load email templates for reply/forward
        $data['email_templates'] = $this->emails_model->get([
            'language' => 'english',
            'type' => 'mailbox',
            'active' => true,
        ]);

        $this->load->view('mailbox', $data);
    }


    public function trust_sender_images()
    {
        if (!$this->input->is_ajax_request() && !$this->input->post()) {
            show_404();
            return;
        }
        $sender_email = trim((string)$this->input->post('sender_email'));
        $trust_domain = ($this->input->post('trust_domain') === '1');
        $staff_id     = (int)get_staff_user_id();

        if ($sender_email === '' || strpos($sender_email, '@') === false) {
            echo json_encode(['success' => false, 'message' => 'Invalid sender email address.']);
            return;
        }

        $saved = mailbox_add_trusted_sender($sender_email, $staff_id, $trust_domain);
        echo json_encode([
            'success' => $saved,
            'message' => $saved
                ? 'Images from ' . htmlspecialchars($sender_email, ENT_QUOTES, 'UTF-8') . ' will now always load automatically.'
                : 'Could not save trusted sender preference.',
        ]);
    }

    /**
     * Assign leads
     *
     * @return redirect
     */
    public function conversationLead() {
        if ($this->input->post()) {
            $data = $this->input->post();
            $this->load->model('mailbox_model');
            $leadData = $this->mailbox_model->conversation($data);
            if ($leadData) {
                set_alert('success', _l('lead_assign_successfully'));
                redirect(admin_url('mailbox/outbox/'.$data['mailbox_id']));
            }
        }
    }

    public function conversationLead_inbox() {
        if ($this->input->post()) {
            $data = $this->input->post();
            $this->load->model('mailbox_model');
            $leadData = $this->mailbox_model->conversation_inbox($data);
            if ($leadData) {
                set_alert('success', _l('lead_assign_successfully'));
                redirect(admin_url('mailbox/inbox/'.$data['mailbox_id']));
            }
        }
    }

    public function delete_mail_conversation() {
        if ($this->input->post()) {
           $result =  $this->mailbox_model->delete_mail_conversation($this->input->post('id'));
            if ($result) {
                echo json_encode(['data' => $result, 'message' => _l("delete_successfully")]); die();
            } else {
                echo json_encode(['error' => 'Mail Conversation has not delete']); die();
            }
        }
    }

    /**
     * Assign tickets
     *
     * @return redirect
     */
    public function conversationTicket() {
        if ($this->input->post()) {
            $data = $this->input->post();
            $this->load->model('mailbox_model');
            $ticketData = $this->mailbox_model->conversationTicket($data);
            if ($ticketData) {
                set_alert('success', _l('ticket_assign_successfully'));
            } else {
                set_alert('danger', _l('ticket_alrady_assign'));
            }
            redirect(admin_url('mailbox/'.$data['type'].'/'.$data['mailbox_id']));
        }
    }

    /**
     * Create task from email
     */
    public function assign_task()
    {
        $mail = $this->mailbox_model->get($this->input->post('mailbox_id'), $this->input->post('type'));

        // Retrieve the email subject and body from GET parameters
        $email_subject = $mail->subject; // Get the email subject from the URL query string
        $email_body = $mail->body; // Get the email body from the URL query string

        // Check if both subject and body are present
        if (empty($email_subject) || empty($email_body)) {
            set_alert('danger', 'Email subject or body is missing');
            redirect(admin_url('mailbox'));
        }

        // Get the current staff ID (the person performing the action)
        $staff_id = get_staff_user_id(); // This retrieves the logged-in staff user ID

        $this->db->where("id", $mail->taskid);
        $task = $this->db->get(db_prefix() . 'tasks')->row();

        if (!$task) {
            // Prepare task data using email subject as name and email body as description
            $task_data = [
                'name' => $email_subject, // Set task name as the email subject
                'startdate' => date('Y-m-d'), // Set start date as today's date
                'duedate' => null, // Set start date as today's date
                'description' => $email_body, // Set task description as the email body
            ];

            // Insert the task into the database and get the task ID
            $task_id = $this->tasks_model->add($task_data);

            // Insert the task into the task_assigned table (assign it to the current staff)
            $this->db->insert(db_prefix() . 'task_assigned', [
                'taskid'        => $task_id,
                'staffid'       => $this->input->post('select_customer'), // Assign to the current staff member performing the action
                'assigned_from' => $staff_id, // This also uses the current staff member as the one assigning
            ]);

            $this->db->where('id', $mail->id);
            $this->db->update(db_prefix() . 'mail_'.$this->input->post('type'), [
                'taskid' => $task_id,
            ]);

            // Optionally, return a success message and redirect
            set_alert('success', 'Email has been converted successfully to Task');
            redirect(admin_url('tasks')); // Redirect to the task list page
        }

        set_alert('danger', 'Email has been already converted to Task');
        redirect(admin_url('mailbox/'.$this->input->post('type').'/'.$this->input->post('mailbox_id')));
    }

    public function get_recipients() {
        $post_data = $this->input->post();
        $keyword = '';
        if (isset($post_data['keyword'])) {
            $keyword = $post_data['keyword'];
        }
        echo json_encode($this->mailbox_model->search_contacts($keyword));
        die();
    }

    public function contacts() {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path('mailbox', 'contacts/table'));
        }

        $data['title'] = _l('contacts');
        $data['bodyclass'] = 'mailbox mailbox-contacts';
        $this->load->view('contacts/index', $data);
    }

    public function form_contact($contact_id = '') {
		$customer_id = $data['customer_id'] = $this->input->post('customer_id', '');
		$contact_id = $data['contactid'] = $contact_id ? $contact_id : '';

		$data['customers'] = $this->clients_model->get();

		if (staff_cant('view', 'customers'))
		{
			if (!is_customer_admin($customer_id))
			{
				echo _l('access_denied');
				die;
			}
		}
		if (is_automatic_calling_codes_enabled())
		{
			$clientCountryId = $this->db->select('country')->where('userid', $customer_id)->get('clients')->row()->country ?? null;
			$clientCountry = get_country($clientCountryId);
			$callingCode = $clientCountry ? '+' . ltrim($clientCountry->calling_code, '+') : null;
		} else {
			$callingCode = null;
		}
		if ($this->input->post())
		{
			$data = $this->input->post();
			$data['password'] = $this->input->post('password', false);
			if ($callingCode && !empty($data['phonenumber']) && $data['phonenumber'] == $callingCode)
			{
				$data['phonenumber'] = '';
			}
			unset($data['customer_id']);
			unset($data['contactid']);
			if ($contact_id == '')
			{
				if (staff_cant('create', 'customers'))
				{
					if (!is_customer_admin($customer_id))
					{
						header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad error');
						echo json_encode(['success' => false, 'message' => _l('access_denied') , ]);
						die;
					}
				}
				$id = $this->clients_model->add_contact($data, $customer_id);
				$message = '';
				$success = false;
				if ($id)
				{
					handle_contact_profile_image_upload($id);
					$success = true;
					$message = _l('added_successfully', _l('contact'));
				}
				echo json_encode(['success' => $success, 'message' => $message, 'has_primary_contact' => (total_rows(db_prefix() . 'contacts', ['userid' => $customer_id, 'is_primary' => 1]) > 0 ? true : false) , 'is_individual' => is_empty_customer_company($customer_id) && total_rows(db_prefix() . 'contacts', ['userid' => $customer_id]) == 1, ]);
				die;
			}
			if (staff_cant('edit', 'customers'))
			{
				if (!is_customer_admin($customer_id))
				{
					header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad error');
					echo json_encode(['success' => false, 'message' => _l('access_denied') , ]);
					die;
				}
			}
			$original_contact = $this->clients_model->get_contact($contact_id);
			$success = $this->clients_model->update_contact($data, $contact_id);
			$message = '';
			$proposal_warning = false;
			$original_email = '';
			$updated = false;
			if (is_array($success))
			{
				if (isset($success['set_password_email_sent']))
				{
					$message = _l('set_password_email_sent_to_client');
				} else if (isset($success['set_password_email_sent_and_profile_updated']))
				{
					$updated = true;
					$message = _l('set_password_email_sent_to_client_and_profile_updated');
				}
			} else {
				if ($success == true)
				{
					$updated = true;
					$message = _l('updated_successfully', _l('contact'));
				}
			}
			if (handle_contact_profile_image_upload($contact_id) && !$updated)
			{
				$message = _l('updated_successfully', _l('contact'));
				$success = true;
			}
			if ($updated == true)
			{
				$contact = $this->clients_model->get_contact($contact_id);
				if (total_rows(db_prefix() . 'proposals', ['rel_type' => 'customer', 'rel_id' => $contact->userid, 'email' => $original_contact->email, ]) > 0 && ($original_contact->email != $contact->email))
				{
					$proposal_warning = true;
					$original_email = $original_contact->email;
				}
			}
			echo json_encode(['success' => $success, 'proposal_warning' => $proposal_warning, 'message' => $message, 'original_email' => $original_email, 'has_primary_contact' => (total_rows(db_prefix() . 'contacts', ['userid' => $customer_id, 'is_primary' => 1]) > 0 ? true : false) , ]);
			die;
		}
		$data['calling_code'] = $callingCode;
		if ($contact_id == '')
		{
			$title = _l('add_new', _l('contact'));
		} else {
			$data['contact'] = $this->clients_model->get_contact($contact_id);
			if (!$data['contact'])
			{
				header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad error');
				echo json_encode(['success' => false, 'message' => 'Contact Not Found', ]);
				die;
			}
			$title = $data['contact']->firstname . ' ' . $data['contact']->lastname;
		}
		$data['customer_permissions'] = get_contact_permissions();
		$data['title'] = $title;
		$this->load->view('mailbox/contacts/modal', $data);
    }

    public function tags() {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path('mailbox', 'tags/table'));
        }

        $data['title'] = _l('mailbox_tags');
        $data['bodyclass'] = 'mailbox mailbox-tags';
        $this->load->view('tags/index', $data);
    }

    public function form_tag($tag_id = '') {
		$tag_id = $data['tag_id'] = $tag_id ? $tag_id : '';

		if ($this->input->post())
		{
			$data = $this->input->post();
            if (isset($data['active'])) {
                $data['active'] = 1;
            } else {
                $data['active'] = 0;
            }
			if ($tag_id == '')
			{
				$id = $this->mailbox_model->add_tag($data, $tag_id);
				$message = '';
				$success = false;
				if ($id)
				{
					$success = true;
					$message = _l('added_successfully', _l('mailbox_tag'));
				}
				echo json_encode(['success' => $success, 'message' => $message ]);
				die;
			}
			$original_tag = $this->mailbox_model->get_tag($tag_id);
			$success = $this->mailbox_model->update_tag($data, $tag_id);
            $message = _l('updated_successfully', _l('mailbox_tag'));
			echo json_encode(['success' => $success, 'message' => $message ]);
			die;
		}
		if ($tag_id == '')
		{
			$title = _l('add_new', _l('mailbox_tag'));
		} else {
			$data['tag'] = $this->mailbox_model->get_tag($tag_id);
			if (!$data['tag'])
			{
				header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad error');
				echo json_encode(['success' => false, 'message' => 'Tag Not Found', ]);
				die;
			}
			$title = $data['tag']->name;
		}
		$data['title'] = $title;
		$this->load->view('mailbox/tags/modal', $data);
    }

	public function change_tag_status($id, $status)
	{
        if ($this->input->is_ajax_request())
        {
            return $this->mailbox_model->change_tag_status($id, $status);
        }
	}

    public function update_mail_tag($id, $tag_id = '', $type = 'outbox')
    {
        $message = _l('cant_find', _l('mailbox_tag'));
        $success = false;

        if ($id) {
            // Get type from POST data first (most reliable), then fall back to URL parameter, then default
            if ($this->input->post('type')) {
                $type = $this->input->post('type');
            } else if (!empty($type) && $type !== 'outbox') {
                // Use URL parameter if provided and not default
                $type = $type;
            } else {
                // Default to 'inbox' if not specified (more common case)
                $type = 'inbox';
            }

            $success = true;
            // Handle POST data (for multiple tags)
            if ($this->input->post('tag_id')) {
                $tag_id = $this->input->post('tag_id');
                // If it's an array, use it directly; otherwise convert to array
                if (!is_array($tag_id)) {
                    $tag_id = !empty($tag_id) ? [$tag_id] : [];
                }
            } else if (!empty($tag_id)) {
                // URL parameter: convert to array if not already
                $tag_id = is_array($tag_id) ? $tag_id : [$tag_id];
            } else {
                $tag_id = [];
            }

            $response = $this->mailbox_model->update_mail_tag($id, $tag_id, $type);
            if ($response) {
				$message = _l('updated_successfully', _l('mailbox_tag'));
            } else {
                // If update failed, set success to false
                $success = false;
            }
        }

        echo json_encode(['success' => $success, 'message' => $message, 'id' => $id, 'tag_id' => $tag_id, 'type' => $type ]);
        die;
    }

	public function delete_tag($id)
	{
		if (!$id)
		{
			redirect(admin_url('mailbox/tags'));
		}
		$response = $this->mailbox_model->delete_tag($id);
		if (is_array($response) && isset($response['referenced']))
		{
			set_alert('warning', _l('mailbox_tag_delete_transactions_warning', _l('mailbox_tags')));
		} else if ($response == true)
		{
			set_alert('success', _l('deleted', _l('mailbox_tag')));
		} else {
			set_alert('warning', _l('problem_deleting'));
		}
		redirect(admin_url('mailbox/tags'));
	}

    public function email_templates() {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path('mailbox', 'email_templates/table'));
        }

        $data['title'] = _l('email_templates');
        $data['bodyclass'] = 'mailbox mailbox-email-templates';
        $this->load->view('email_templates/index', $data);
    }

    public function get_email_template($email_template_id = '') {
        if ($this->input->is_ajax_request())
        {
            $email_template = $this->emails_model->get_email_template_by_id($email_template_id);
            echo json_encode($email_template);
            exit;
        }
    }

    public function form_email_template($email_template_id = '') {
		$email_template_id = $data['emailtemplateid'] = $email_template_id ? $email_template_id : '';

		if ($this->input->post())
		{
            if (staff_cant('edit', 'email_templates')) {
                access_denied('email_templates');
            }

            $bluk_data = $this->input->post();
            if (isset($bluk_data['plaintext'])) {
                $bluk_data['plaintext'] = 1;
            } else {
                $bluk_data['plaintext'] = 0;
            }

            if (isset($bluk_data['active'])) {
                $bluk_data['active'] = 1;
            } else {
                $bluk_data['active'] = 0;
            }

            if (isset($bluk_data['autoreply'])) {
                $bluk_data['autoreply'] = 1;
            } else {
                $bluk_data['autoreply'] = 0;
            }

            $data = [
                'type' => 'mailbox',
                'slug' => preg_replace("/\-+/i", "-", strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $bluk_data['name'])))),
                'language' => 'english',
                'name' => $bluk_data['name'],
                'subject' => $bluk_data['subject']['english'],
                'message' => $bluk_data['message']['english'],
                'plaintext' => $bluk_data['plaintext'],
                'active' => $bluk_data['active'],
            ];

			if ($email_template_id == '')
			{
				$message = '';
				$success = false;
                foreach ($bluk_data['subject'] as $lang => $subject) {
                    $data['subject'] = $bluk_data['subject'][$lang];
                    $data['message'] = $bluk_data['message'][$lang];
                    $data['language'] = $lang;
                    $id = $this->emails_model->add_template($data);
                    if ($id)
                    {
                        $success = true;
                        $message = _l('added_successfully', _l('email_template'));
                    }
                }
				echo json_encode(['success' => $success, 'message' => $message ]);
				die;
			}
            $email_template = $this->emails_model->get_email_template_by_id($email_template_id);
            foreach ($bluk_data['subject'] as $lang => $subject) {
                $data['subject'] = $bluk_data['subject'][$lang];
                $data['message'] = $bluk_data['message'][$lang];
                $data['language'] = $lang;
                $original_email_template = $this->emails_model->get([
                    'slug' => $email_template->slug,
                    'language' => $lang
                ], 'row');
                $success = $this->mailbox_model->update_email_template($data, $original_email_template->emailtemplateid);
            }
            $message = _l('updated_successfully', _l('email_template'));
            echo json_encode(['success' => $success, 'message' => $message ]);
			die;
		}
		if ($email_template_id == '')
		{
			$title = _l('add_new', _l('email_template'));
		} else {
			$data['email_template'] = $this->emails_model->get_email_template_by_id($email_template_id);
			if (!$data['email_template'])
			{
				header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad error');
				echo json_encode(['success' => false, 'message' => 'Email Template Not Found', ]);
				die;
			}
			$title = $data['email_template']->name;
		}

        $data['available_languages'] = $this->app->get_available_languages();
        if (($key = array_search('english', $data['available_languages'])) !== false) {
            unset($data['available_languages'][$key]);
        }
		$data['title'] = $title;
		$data['email_templates'] = $this->emails_model->get([
            'language' => 'english',
            'active' => true,
        ]);
		$this->load->view('mailbox/email_templates/modal', $data);
    }

	public function update_email_template_status($id, $status)
	{
        if ($this->input->is_ajax_request())
        {
            $this->mailbox_model->update_email_template_status($id, $status);
        }
	}

    public function update_mail_template($id, $template_id = '', $type = 'outbox')
    {
        $message = _l('cant_find', _l('email_template'));

        if ($id) {
            $success = true;
            $response = $this->mailbox_model->update_mail_template($id, $template_id, $type);
            if ($response) {
				$message = _l('updated_successfully', _l('email_template'));
            }
        }

        echo json_encode(['success' => $success, 'message' => $message, 'id' => $id, 'template_id' => $template_id, 'type' => $type ]);
        die;
    }

	public function delete_email_template($id)
	{
		if (!$id)
		{
			redirect(admin_url('mailbox/email_templates'));
		}
		$response = $this->mailbox_model->delete_email_templates($id);
		if (is_array($response) && isset($response['referenced']))
		{
			set_alert('warning', _l('mailbox_email_template_delete_transactions_warning', _l('mailbox_email_templates')));
		} else if ($response == true)
		{
			set_alert('success', _l('deleted', _l('email_template')));
		} else {
			set_alert('warning', _l('problem_deleting'));
		}
		redirect(admin_url('mailbox/email_templates'));
	}

    public function auto_replies() {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path('mailbox', 'auto_replies/table'));
        }

        $data['title'] = _l('mailbox_auto_replies');
        $data['bodyclass'] = 'mailbox mailbox-auto-replies';
        $this->load->view('auto_replies/index', $data);
    }

    public function form_auto_reply($auto_reply_id = '') {
		$auto_reply_id = $data['auto_reply_id'] = $auto_reply_id ? $auto_reply_id : '';

		if ($this->input->post())
		{
			$data = $this->input->post();
            if (isset($data['active'])) {
                $data['active'] = 1;
            } else {
                $data['active'] = 0;
            }
			if ($auto_reply_id == '')
			{
				$id = $this->mailbox_model->add_auto_reply($data, $auto_reply_id);
				$message = '';
				$success = false;
				if ($id)
				{
					$success = true;
					$message = _l('added_successfully', _l('mailbox_auto_reply'));
				}
				echo json_encode(['success' => $success, 'message' => $message ]);
				die;
			}
			$original_auto_reply = $this->mailbox_model->get_auto_reply($auto_reply_id);
			$success = $this->mailbox_model->update_auto_reply($data, $auto_reply_id);
            $message = _l('updated_successfully', _l('mailbox_auto_reply'));
			echo json_encode(['success' => $success, 'message' => $message ]);
			die;
		}
		if ($auto_reply_id == '')
		{
			$title = _l('add_new', _l('mailbox_auto_reply'));
		} else {
			$data['auto_reply'] = $this->mailbox_model->get_auto_reply($auto_reply_id);
			if (!$data['auto_reply'])
			{
				header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad error');
				echo json_encode(['success' => false, 'message' => 'Auto Reply Not Found', ]);
				die;
			}
			$title = $data['auto_reply']->name;
		}

		$data['email_templates'] = $this->emails_model->get([
            'language' => 'english',
            'active' => true,
            'type' => 'mailbox',
        ]);

		$data['title'] = $title;
		$this->load->view('mailbox/auto_replies/modal', $data);
    }

	public function change_auto_reply_status($id, $status)
	{
        if ($this->input->is_ajax_request())
        {
            return $this->mailbox_model->change_auto_reply_status($id, $status);
        }
	}

	public function delete_auto_reply($id)
	{
		if (!$id)
		{
			redirect(admin_url('mailbox/auto_replies'));
		}
		$response = $this->mailbox_model->delete_auto_reply($id);
		if (is_array($response) && isset($response['referenced']))
		{
			set_alert('warning', _l('mailbox_auto_reply_delete_transactions_warning', _l('mailbox_auto_replies')));
		} else if ($response == true)
		{
			set_alert('success', _l('deleted', _l('mailbox_auto_reply')));
		} else {
			set_alert('warning', _l('problem_deleting'));
		}
		redirect(admin_url('mailbox/auto_replies'));
	}

    /**
     * Assign customer from email
     */
    public function assign_email_to_customer()
    {
        // Retrieve the email subject and body from GET parameters
        $email_subject = $this->input->get('email_subject'); // Get the email subject from the URL query string
        $email_body = $this->input->get('email_body'); // Get the email body from the URL query string

        // Check if both subject and body are present
        if (empty($email_subject) || empty($email_body)) {
            set_alert('danger', 'Email subject or body is missing');
            redirect(admin_url('mailbox'));
        }

        // Get the current staff ID (the person performing the action)
        $staff_id = get_staff_user_id(); // This retrieves the logged-in staff user ID

        // Prepare task data using email subject as name and email body as description
        $task_data = [
            'name' => $email_subject, // Set task name as the email subject
            'startdate' => date('Y-m-d'), // Set start date as today's date
            'description' => $email_body, // Set task description as the email body
        ];

        // Insert the task into the database and get the task ID
        $task_id = $this->tasks_model->add($task_data);

        // Insert the task into the task_assigned table (assign it to the current staff)
        $this->db->insert(db_prefix() . 'task_assigned', [
            'taskid'        => $task_id,
            'staffid'       => $staff_id, // Assign to the current staff member performing the action
            'assigned_from' => $staff_id, // This also uses the current staff member as the one assigning
        ]);

        // Optionally, return a success message and redirect
        set_alert('success', 'Email has been converted successfully to Task');
        redirect(admin_url('tasks')); // Redirect to the task list page
    }

    /**
     * Assign customers
     *
     * @return redirect
     */
    public function assign_customers()
    {
        if ($this->input->post()) {
            $data = $this->input->post();
            $this->load->model('mailbox_model');
            $customerData = $this->mailbox_model->assign_customers($data);
            if ($customerData) {
                set_alert('success', _l('customers_assign_successfully'));
                redirect(admin_url('mailbox/'.$data['type'].'/'.$data['mailbox_id']));
            }
        }
    }

    public function unassign_customers()
    {
        if ($this->input->post()) {
            $data = $this->input->post();
            $this->load->model('mailbox_model');
            set_alert('success', _l('customers_unassign_successfully'));
            $success = $this->mailbox_model->unassign_customers($data);
        }

        echo json_encode(['success' => $success, 'message' => _l('customers_unassign_successfully'), 'id' => $data['mail_id'], 'client_id' => $data['client_id'], 'type' => $data['type'] ]);
        die;
    }

    public function table_client_emails($client_id = '')
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path('mailbox', 'table_client_emails'), ['client_id' => $client_id]);
        }
    }

    /**
     * OAuth authorization handler
     * Handles /admin/mailbox/oauth/authorize route
     * Updated to use per-staff OAuth credentials
     */
    public function oauth($action = 'authorize')
    {
        if ($action === 'authorize') {
            $provider = $this->input->get('provider');
            $staffId = get_staff_user_id();

            // Log that THIS method is being called (not the OAuth controller)
            log_activity('[MAILBOX] oauth() method called in Mailbox controller - Staff: ' . $staffId . ', Provider: ' . $provider);

            if (empty($provider)) {
                set_alert('danger', 'Provider not specified');
                redirect(admin_url('mailbox/config'));
            }

            try {
                // Fetch the CURRENT staff member's OAuth credentials (SAME as OAuth controller)
                $this->load->model('staff_model');
                $staff = $this->staff_model->get($staffId);

                if (empty($staff)) {
                    throw new Exception('Staff member not found');
                }

                log_activity('[MAILBOX] Fetching per-staff OAuth credentials for: ' . $staff->email);

                // Check if encrypted credentials exist
                if (empty($staff->oauth_client_id) || empty($staff->oauth_client_secret)) {
                    log_activity('[MAILBOX] ERROR: No encrypted OAuth credentials in database for staff: ' . $staffId);
                    throw new Exception('OAuth credentials not saved. Please save your Client ID and Secret first.');
                }

                log_activity('[MAILBOX] Encrypted credentials found - Client ID length: ' . strlen($staff->oauth_client_id));

                // Decrypt OAuth credentials
                $clientId = decrypt_mail_password($staff->oauth_client_id);
                $clientSecret = decrypt_mail_password($staff->oauth_client_secret);
                $tenantId = !empty($staff->oauth_tenant_id) ? $staff->oauth_tenant_id : null;

                log_activity('[MAILBOX] Decrypted credentials - Client ID length: ' . strlen($clientId) . ', Secret length: ' . strlen($clientSecret));

                if (empty($clientId) || empty($clientSecret)) {
                    log_activity('[MAILBOX] ERROR: Decryption returned empty values!');
                    throw new Exception('OAuth credential decryption failed. Please re-enter your Client ID and Secret.');
                }

                log_activity('[MAILBOX] Creating OAuth provider with per-staff credentials');

                $providerClass = 'modules\\mailbox\\services\\oauth\\' . ucfirst($provider) . 'OAuth';

                if (!class_exists($providerClass)) {
                    throw new Exception('OAuth provider not found: ' . $provider);
                }

                // Pass the staff member's decrypted credentials
                if ($provider === 'outlook') {
                    $oauth = new $providerClass($clientId, $clientSecret, $tenantId);
                } else {
                    $oauth = new $providerClass($clientId, $clientSecret);
                }

                $authUrl = $oauth->getAuthUrl();

                // Store provider and staff ID in session for callback
                $this->session->set_userdata('oauth_provider', $provider);
                $this->session->set_userdata('oauth_staff_id', $staffId);

                log_activity('[MAILBOX] Redirecting to OAuth provider authorization URL');
                redirect($authUrl);
            } catch (Exception $e) {
                log_activity('[MAILBOX] OAuth authorization error: ' . $e->getMessage());
                set_alert('danger', 'OAuth error: ' . $e->getMessage());
                redirect(admin_url('mailbox/config'));
            }
        } elseif ($action === 'callback') {
            $code = $this->input->get('code');
            $error = $this->input->get('error');
            $provider = $this->input->get('provider') ?: $this->session->userdata('oauth_provider');
            $staffId = $this->session->userdata('oauth_staff_id') ?: get_staff_user_id();

            log_activity('[MAILBOX] OAuth callback received - Provider: ' . $provider . ', Staff: ' . $staffId);

            if ($error) {
                log_activity('[MAILBOX] OAuth callback error: ' . $error);
                set_alert('danger', 'OAuth authorization failed: ' . $error);
                redirect(admin_url('mailbox/config'));
            }

            if (empty($code) || empty($provider)) {
                log_activity('[MAILBOX] OAuth callback - Missing code or provider');
                set_alert('danger', 'Invalid OAuth callback');
                redirect(admin_url('mailbox/config'));
            }

            try {
                // Fetch staff member's OAuth credentials (same as authorize)
                $this->load->model('staff_model');
                $staff = $this->staff_model->get($staffId);

                if (empty($staff)) {
                    throw new Exception('Staff member not found');
                }

                // Decrypt credentials
                $clientId = !empty($staff->oauth_client_id) ? decrypt_mail_password($staff->oauth_client_id) : null;
                $clientSecret = !empty($staff->oauth_client_secret) ? decrypt_mail_password($staff->oauth_client_secret) : null;
                $tenantId = !empty($staff->oauth_tenant_id) ? $staff->oauth_tenant_id : null;

                if (empty($clientId) || empty($clientSecret)) {
                    throw new Exception('OAuth credentials not found');
                }

                log_activity('[MAILBOX] Exchanging authorization code for tokens using per-staff credentials');

                $providerClass = 'modules\\mailbox\\services\\oauth\\' . ucfirst($provider) . 'OAuth';

                if (!class_exists($providerClass)) {
                    throw new Exception('OAuth provider not found: ' . $provider);
                }

                // Pass per-staff credentials
                if ($provider === 'outlook') {
                    $oauth = new $providerClass($clientId, $clientSecret, $tenantId);
                } else {
                    $oauth = new $providerClass($clientId, $clientSecret);
                }

                $tokens = $oauth->getAccessToken($code);

                if (empty($tokens['access_token'])) {
                    throw new Exception('Failed to get access token');
                }

                // Get staff email
                $this->load->model('staff_model');
                $staff = $this->staff_model->get($staffId);

                if (!$staff) {
                    throw new Exception('Staff member not found');
                }

                // Calculate token expiration time
                $expires_in = isset($tokens['expires_in']) ? (int)$tokens['expires_in'] : 3600;
                $expires_at = date('Y-m-d H:i:s', time() + $expires_in);

                // Save tokens to database
                $updateData = [
                    'auth_method' => 'oauth2',
                    'oauth_provider' => $provider,
                    'oauth_access_token' => encrypt_mail_password($tokens['access_token']),
                    'oauth_token_expires_at' => $expires_at
                ];

                // Save refresh token if provided
                if (isset($tokens['refresh_token']) && !empty($tokens['refresh_token'])) {
                    $updateData['oauth_refresh_token'] = encrypt_mail_password($tokens['refresh_token']);
                }

                $this->db->where('staffid', $staffId);
                $result = $this->db->update(db_prefix().'staff', $updateData);

                if (!$result) {
                    throw new Exception('Failed to save OAuth tokens to database');
                }

                // Clear session
                $this->session->unset_userdata('oauth_provider');

                set_alert('success', ucfirst($provider) . ' account connected successfully');
                log_activity('OAuth account connected: ' . $provider . ' for staff: ' . $staffId . ' (Email: ' . $staff->email . ')');

            } catch (Exception $e) {
                set_alert('danger', 'OAuth callback error: ' . $e->getMessage());
                log_activity('OAuth callback error: ' . $e->getMessage());
            }

            redirect(admin_url('mailbox?group=config'));
        } elseif ($action === 'disconnect') {
            $staffId = get_staff_user_id();

            $this->db->where('staffid', $staffId);
            $this->db->update(db_prefix().'staff', [
                'auth_method' => 'password',
                'oauth_provider' => null,
                'oauth_access_token' => null,
                'oauth_refresh_token' => null,
                'oauth_token_expires_at' => null
            ]);

            log_activity('OAuth account disconnected for staff: ' . $staffId);

            // If AJAX request, return success response
            if ($this->input->is_ajax_request()) {
                echo json_encode(['success' => true]);
                die();
            }

            set_alert('success', 'OAuth account disconnected successfully');
            redirect(admin_url('profile?tab=mailbox_config'));
        } else {
            show_404();
        }
    }

    /**
     * Email preview for preview pane
     */
    public function preview($id, $type = 'inbox')
    {
        try {
            // Handle both inbox and outbox
            $mailbox = $this->mailbox_model->get($id, $type);
            if (!$mailbox) {
                echo '<p class="text-danger">' . _l('mailbox_email_not_found') . '</p>';
                return;
            }

            // Auto-mark as read in preview pane if setting is enabled (inbox only)
            // This will also trigger IMAP sync if sync_read_status_to_server is enabled
            if ($type == 'inbox') {
                // Check staff's per-staff setting first, then fall back to global
                $staff_id = get_staff_user_id();
                $staff_settings = $this->staff_model->get($staff_id);
                $auto_mark_read = isset($staff_settings->mailbox_auto_mark_read_on_preview)
                    ? $staff_settings->mailbox_auto_mark_read_on_preview
                    : get_option('mailbox_auto_mark_read_on_preview');

                if ($auto_mark_read == '1' && $mailbox->read == 0) {
                    // This will also trigger IMAP sync if sync_read_status_to_server is enabled
                    $this->mailbox_model->update_field('detail', 'read', 1, $id, 'inbox');
                }
            }

            // Get attachments
            $attachments = $this->mailbox_model->get_mail_attachment($id, $type);

            $data['mailbox'] = $mailbox;
            $data['attachments'] = $attachments;
            $data['type'] = $type;

            $this->load->view('mailbox/mailbox_preview', $data);
        } catch (Exception $e) {
            if (function_exists('log_activity')) {
                log_activity('Mailbox preview() ERROR: ' . $e->getMessage(), null);
            }
            echo '<p class="text-danger">' . _l('mailbox_preview_error') . '</p>';
        }
    }

    /**
     * Rules management page (standalone, not part of main mailbox view)
     */
    public function rules_index()
    {
        if (!$this->db->table_exists(db_prefix() . 'mail_rules')) {
            show_404();
            return;
        }

        if (!get_option('mailbox_enable_rules') || get_option('mailbox_enable_rules') == '0') {
            show_404();
            return;
        }

        $data['title'] = _l('mailbox_rules');
        $data['bodyclass'] = 'mailbox mailbox-rules';
        $this->load->view('rules_manage', $data);
    }

    /**
     * Get rules table data
     */
    public function rules_table()
    {
        // Allow both AJAX and direct access for debugging
        if ($this->input->is_ajax_request() || $this->input->get('debug')) {
            try {
                // Set default DataTables parameters if testing with ?debug=1
                if ($this->input->get('debug') && !$this->input->get('draw')) {
                    $_GET['draw'] = 0;
                    $_GET['start'] = 0;
                    $_GET['length'] = 10;
                    $_GET['search'] = ['value' => '', 'regex' => false];
                }

                $this->app->get_table_data(module_views_path('mailbox', 'rules/table'));
            } catch (Exception $e) {
                echo json_encode([
                    'error' => true,
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        } else {
            // If accessed directly without AJAX, show debug info
            echo json_encode([
                'error' => true,
                'message' => 'This endpoint requires AJAX request. Add ?debug=1 to test.',
                'is_ajax' => $this->input->is_ajax_request(),
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
                'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown'
            ]);
        }
    }

    /**
     * Get single rule
     */
    public function rules_get($id)
    {
        $rule = $this->mailbox_model->get_rule($id, get_staff_user_id());
        if ($rule) {
            echo json_encode(['success' => true, 'rule' => $rule]);
        } else {
            echo json_encode(['success' => false, 'message' => _l('mailbox_rule_not_found')]);
        }
    }

    /**
     * Save rule
     */
    public function rules_save()
    {
        if ($this->input->post()) {
            $rule_id = $this->input->post('rule_id');
            $data = [
                'staff_id' => get_staff_user_id(),
                'name' => $this->input->post('rule_name'),
                'conditions' => json_encode($this->input->post('conditions')),
                'actions' => json_encode($this->input->post('actions')),
                'order' => (int)$this->input->post('rule_order'),
                'enabled' => $this->input->post('rule_enabled') ? 1 : 0,
            ];

            if ($rule_id) {
                $result = $this->mailbox_model->update_rule($rule_id, $data, get_staff_user_id());
                $message = $result ? _l('mailbox_rule_updated') : _l('mailbox_rule_update_failed');
            } else {
                $result = $this->mailbox_model->add_rule($data);
                $message = $result ? _l('mailbox_rule_created') : _l('mailbox_rule_create_failed');
            }

            echo json_encode([
                'success' => $result,
                'message' => $message,
            ]);
        }
    }

    /**
     * Delete rule
     */
    public function rules_delete($id)
    {
        $result = $this->mailbox_model->delete_rule($id, get_staff_user_id());
        $message = $result ? _l('mailbox_rule_deleted') : _l('mailbox_rule_delete_failed');

        echo json_encode([
            'success' => $result,
            'message' => $message,
        ]);
    }

    /**
     * Manual email sync endpoint for admin settings page
     * Triggers the scan_email_server hook with chunking and error safety
     */
    public function manual_sync()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        @ini_set('display_errors', '0');
        $prev_error_reporting = error_reporting(0);
        $__emergency_mem = str_repeat('x', 262144);
        $__json_sent = false;
        $jsonFlags = (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0)
                   | (defined('JSON_PARTIAL_OUTPUT_ON_ERROR') ? JSON_PARTIAL_OUTPUT_ON_ERROR : 0);

        ob_start(function($buffer) use (&$__emergency_mem, &$__json_sent, $jsonFlags) {
            $__emergency_mem = null;
            if ($__json_sent) {
                return $buffer;
            }
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR])) {
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=utf-8', true, 200);
                }
                $__json_sent = true;
                return json_encode([
                    'success' => false,
                    'message' => 'PHP Error: ' . $error['message'] . ' in ' . basename($error['file']) . ' on line ' . $error['line'],
                    'error_details' => $error
                ], $jsonFlags);
            }
            $trimmed = trim($buffer);
            if ($trimmed === '' || ($trimmed[0] !== '{' && $trimmed[0] !== '[')) {
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=utf-8', true, 200);
                }
                $__json_sent = true;
                $plain = trim(preg_replace('/\s+/', ' ', strip_tags($trimmed)));
                return json_encode([
                    'success' => false,
                    'message' => $plain !== '' ? ('Server Error: ' . substr($plain, 0, 300)) : 'Email sync terminated unexpectedly without output.'
                ], $jsonFlags);
            }
            return $buffer;
        });

        header('Content-Type: application/json; charset=utf-8', true, 200);

        $CI = &get_instance();
        $prev_db_debug = isset($CI->db->db_debug) ? $CI->db->db_debug : false;
        if (isset($CI->db)) {
            $CI->db->db_debug = false; // Prevent CodeIgniter from aborting with HTML 500 on any SQL issue
        }

        // Safety shutdown handler: catches ANY fatal error or unexpected exit and returns valid JSON
        register_shutdown_function(function() use ($CI, $prev_db_debug, &$__emergency_mem, &$__json_sent, $jsonFlags) {
            $__emergency_mem = null;
            if (isset($CI->db) && isset($prev_db_debug)) {
                $CI->db->db_debug = $prev_db_debug;
            }
            if ($__json_sent) {
                return;
            }
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR])) {
                $__json_sent = true;
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=utf-8', true, 200);
                }
                echo json_encode([
                    'success' => false,
                    'message' => 'PHP Fatal Error: ' . $error['message'] . ' in ' . basename($error['file']) . ' on line ' . $error['line'],
                    'error_details' => $error
                ], $jsonFlags);
            }
        });

        if (!is_staff_logged_in()) {
            $__json_sent = true;
            echo json_encode([
                'success' => false,
                'message' => 'Unauthorized. Please log in.'
            ], $jsonFlags);
            return;
        }

        @set_time_limit(180);
        @ini_set('max_execution_time', '180');
        @ini_set('memory_limit', '512M');

        try {
            // Ensure module main file is loaded reliably
            if (!function_exists('scan_email_server')) {
                $candidates = [
                    dirname(__DIR__) . '/mailbox.php',
                ];
                if (function_exists('module_dir_path')) {
                    $candidates[] = module_dir_path('mailbox') . 'mailbox.php';
                    $candidates[] = module_dir_path('email') . 'mailbox.php';
                }
                if (defined('APP_MODULES_PATH')) {
                    $candidates[] = APP_MODULES_PATH . 'mailbox/mailbox.php';
                    $candidates[] = APP_MODULES_PATH . 'email/mailbox.php';
                }
                foreach ($candidates as $candidate) {
                    if (!empty($candidate) && file_exists($candidate)) {
                        require_once($candidate);
                        break;
                    }
                }
            }

            $import_all = $this->input->get('import_all') == '1' || $this->input->post('import_all') == '1';
            // Default batch limit for import_all is 25 emails per batch to ensure fast response time
            $limit = (int)($this->input->get('limit') ?: $this->input->post('limit') ?: ($import_all ? 25 : 0));
            $staff_id = get_staff_user_id();

            // If live configuration parameters were passed from the Configuration form, persist them to staff record before syncing
            $live_imap_server = trim((string)($this->input->get('imap_server') ?? $this->input->post('imap_server') ?? ''));
            $live_imap_port = trim((string)($this->input->get('imap_port') ?? $this->input->post('imap_port') ?? ''));
            $live_imap_enc = $this->input->get('imap_encryption') ?? $this->input->post('imap_encryption');
            $live_folder = trim((string)($this->input->get('imap_folder_scan') ?? $this->input->post('imap_folder_scan') ?? ''));
            $live_pass = $this->input->get('mail_password') ?? $this->input->post('mail_password');
            $live_smtp_host = trim((string)($this->input->get('smtp_host') ?? $this->input->post('smtp_host') ?? ''));
            $live_smtp_port = trim((string)($this->input->get('smtp_port') ?? $this->input->post('smtp_port') ?? ''));
            $live_smtp_enc = $this->input->get('smtp_encryption') ?? $this->input->post('smtp_encryption');
            $live_smtp_user = trim((string)($this->input->get('smtp_username') ?? $this->input->post('smtp_username') ?? ''));
            $live_smtp_pass = $this->input->get('smtp_password') ?? $this->input->post('smtp_password');

            $staff_updates = [];
            if ($live_imap_server !== '') {
                $staff_updates['imap_server'] = $live_imap_server;
            }
            if ($live_imap_port !== '' && is_numeric($live_imap_port)) {
                $staff_updates['imap_port'] = (int)$live_imap_port;
            }
            if ($live_imap_enc !== null) {
                $staff_updates['imap_encryption'] = trim((string)$live_imap_enc);
            }
            if ($live_folder !== '') {
                $staff_updates['imap_folder_scan'] = $live_folder;
            }
            if ($live_pass !== null && $live_pass !== '' && function_exists('encrypt_mail_password')) {
                $staff_updates['mail_password'] = encrypt_mail_password($live_pass);
            }
            if ($live_smtp_host !== '') {
                $staff_updates['smtp_host'] = $live_smtp_host;
            }
            if ($live_smtp_port !== '' && is_numeric($live_smtp_port)) {
                $staff_updates['smtp_port'] = (int)$live_smtp_port;
            }
            if ($live_smtp_enc !== null && $live_smtp_enc !== '') {
                $staff_updates['smtp_encryption'] = trim((string)$live_smtp_enc);
            }
            if ($live_smtp_user !== '') {
                $staff_updates['smtp_username'] = $live_smtp_user;
            }
            if ($live_smtp_pass !== null && $live_smtp_pass !== '' && function_exists('encrypt_mail_password')) {
                $staff_updates['smtp_password'] = encrypt_mail_password($live_smtp_pass);
            }
            if (!empty($staff_updates) && $staff_id) {
                $staff_cols = $CI->db->list_fields(db_prefix() . 'staff');
                if (!empty($staff_cols)) {
                    $staff_updates = array_intersect_key($staff_updates, array_flip($staff_cols));
                }
                if (!empty($staff_updates)) {
                    $CI->db->where('staffid', $staff_id);
                    $CI->db->update(db_prefix() . 'staff', $staff_updates);
                }
            }

            $summary = null;
            if (function_exists('scan_email_server')) {
                $summary = scan_email_server(true, $import_all, $staff_id, $limit);
            } else {
                hooks()->do_action('scan_email_server_cronjob');
            }

            if (is_array($summary) && !empty($summary['errors']) && empty($summary['imported_emails'])) {
                $__json_sent = true;
                echo json_encode([
                    'success' => false,
                    'message' => 'IMAP Error: ' . implode(' | ', $summary['errors'])
                ], $jsonFlags);
                return;
            }

            $count = (is_array($summary) && isset($summary['imported_emails'])) ? (int)$summary['imported_emails'] : 0;
            $remaining = (is_array($summary) && isset($summary['remaining_emails'])) ? (int)$summary['remaining_emails'] : 0;
            $has_more = (is_array($summary) && !empty($summary['has_more']));

            if ($has_more) {
                $message = "Imported {$count} emails ({$remaining} remaining)...";
            } elseif ($count > 0) {
                $message = "Emails imported and synced successfully! ({$count} new email" . ($count > 1 ? 's' : '') . " imported)";
            } else {
                if ($import_all) {
                    $message = "Sync completed. All emails on the server have already been imported into your inbox.";
                } else {
                    $message = "Sync completed. No new unread emails found on your server. Click 'Import All Emails' to import historical messages.";
                }
            }

            $__json_sent = true;
            echo json_encode([
                'success' => true,
                'imported_count' => $count,
                'remaining' => $remaining,
                'has_more' => $has_more,
                'message' => $message
            ], $jsonFlags);
        } catch (\Throwable $e) {
            log_activity('Manual email sync failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $__json_sent = true;
            echo json_encode([
                'success' => false,
                'message' => 'Sync failed: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
            ], $jsonFlags);
        } finally {
            error_reporting($prev_error_reporting);
            if (isset($CI->db) && isset($prev_db_debug)) {
                $CI->db->db_debug = $prev_db_debug;
            }
        }
    }

    /**
     * Diagnostic tool: Test IMAP connection with detailed step-by-step logs
     */
    public function test_imap_connection()
    {
        header('Content-Type: application/json');

        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
            return;
        }

        @set_time_limit(30);

        $log = [];
        $log[] = '=== IMAP Diagnostic Test Started: ' . date('Y-m-d H:i:s') . ' ===';

        $staff_id = get_staff_user_id();
        $this->load->model('staff_model');
        $staff = (array)$this->staff_model->get($staff_id);

        // Parameters can come from POST (live form test) or fallback to saved staff record
        $host = trim($this->input->post('imap_server') ?? '');
        if (empty($host)) {
            $host = !empty($staff['imap_server']) ? $staff['imap_server'] : get_option('mailbox_imap_server');
        }

        $encryption = $this->input->post('imap_encryption');
        if ($encryption === null || $encryption === '') {
            $encryption = isset($staff['imap_encryption']) && $staff['imap_encryption'] !== '' ? $staff['imap_encryption'] : get_option('mailbox_encryption');
        }
        $encryption = (empty($encryption) || strtolower($encryption) === 'none' || $encryption === 'false') ? false : strtolower($encryption);

        $port = $this->input->post('imap_port');
        if (empty($port)) {
            $port = !empty($staff['imap_port']) ? $staff['imap_port'] : ($encryption === 'ssl' ? 993 : 143);
        }
        $port = (int)$port;

        $email = trim($this->input->post('email') ?? '');
        if (empty($email)) {
            $email = $staff['email'];
        }

        $password = $this->input->post('mail_password');
        if ($password === null || $password === '') {
            $password = !empty($staff['mail_password']) ? decrypt_mail_password($staff['mail_password']) : '';
        }

        $log[] = 'Target Server: ' . $host;
        $log[] = 'Port: ' . $port;
        $log[] = 'Encryption Mode: ' . ($encryption ? strtoupper($encryption) : 'NONE (Plain TCP)');
        $log[] = 'Username: ' . $email;
        $log[] = 'Password configured: ' . (!empty($password) ? 'YES (' . strlen($password) . ' chars)' : 'NO (Empty!)');

        if (empty($host)) {
            echo json_encode([
                'success' => false,
                'message' => 'IMAP Host is empty. Please enter an IMAP server address (e.g., mail.q4iltd.com or 127.0.0.1).',
                'log' => $log
            ]);
            return;
        }

        if (empty($password)) {
            echo json_encode([
                'success' => false,
                'message' => 'Email Password is empty. Please enter your email password.',
                'log' => $log
            ]);
            return;
        }

        // STEP 1: DNS Resolution
        $log[] = '---------------------------------------------';
        $log[] = 'Step 1: Resolving Hostname...';
        $ip = gethostbyname($host);
        if ($ip === $host && !filter_var($host, FILTER_VALIDATE_IP)) {
            $log[] = '[FAILED] Could not resolve host "' . $host . '" to an IP address.';
            echo json_encode([
                'success' => false,
                'message' => 'DNS resolution failed for ' . $host,
                'log' => $log
            ]);
            return;
        }
        $log[] = '[SUCCESS] Host ' . $host . ' resolved to IP: ' . $ip;

        // STEP 2: Socket Reachability Test
        $log[] = '---------------------------------------------';
        $log[] = 'Step 2: Testing TCP Network Socket Reachability (' . $ip . ':' . $port . ')...';
        $timeout = 10;
        $errno = 0;
        $errstr = '';

        $transport = ($encryption === 'ssl') ? 'ssl' : 'tcp';
        $socketAddress = $transport . '://' . $host . ':' . $port;

        $contextOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ];
        $context = stream_context_create($contextOptions);

        $startTime = microtime(true);
        $fp = @stream_socket_client($socketAddress, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        $latency = round((microtime(true) - $startTime) * 1000);

        if (!$fp) {
            $log[] = '[FAILED] Could not open socket to ' . $socketAddress . '.';
            $log[] = 'Error Code: ' . $errno . ' (' . $errstr . ')';
            $log[] = 'Latency: ' . $latency . 'ms';

            $recommendation = '';
            if ($errno == 10060 || $errno == 110 || strpos(strtolower($errstr), 'timed out') !== false) {
                $recommendation = 'The connection timed out. This means your hosting provider/firewall (CSF/iptables) is blocking outbound connections on port ' . $port . ' or loopback connections. Try using 127.0.0.1 on port 143 (Encryption: None).';
            } elseif ($errno == 10061 || $errno == 111 || strpos(strtolower($errstr), 'refused') !== false) {
                $recommendation = 'Connection was refused. The mail server (Dovecot) is not listening on port ' . $port . ' on this IP, or the service is stopped.';
            }

            echo json_encode([
                'success' => false,
                'message' => 'Socket connection failed: ' . ($errstr ?: 'Network connection timed out or refused') . ($recommendation ? ' - ' . $recommendation : ''),
                'log' => $log,
                'recommendation' => $recommendation
            ]);
            return;
        }

        $log[] = '[SUCCESS] TCP Connection established in ' . $latency . 'ms!';

        // STEP 3: Server Banner Greeting
        $log[] = '---------------------------------------------';
        $log[] = 'Step 3: Reading IMAP Server Welcome Banner...';
        stream_set_timeout($fp, 5);
        $banner = fgets($fp, 1024);
        if ($banner === false) {
            $log[] = '[WARNING] Connected to port, but no banner received within 5 seconds.';
        } else {
            $log[] = '[SERVER] ' . trim($banner);
        }

        // STEP 4: STARTTLS (if tls selected)
        if ($encryption === 'tls') {
            $log[] = '---------------------------------------------';
            $log[] = 'Step 4: Sending STARTTLS command...';
            fputs($fp, "A001 STARTTLS\r\n");
            $tlsReply = fgets($fp, 1024);
            $log[] = '[SERVER] ' . trim($tlsReply);
            if (strpos($tlsReply, 'OK') !== false) {
                $log[] = 'Negotiating TLS encryption...';
                $crypto = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto) {
                    $log[] = '[SUCCESS] TLS handshake negotiated successfully!';
                } else {
                    $log[] = '[FAILED] TLS crypto handshake failed.';
                }
            } else {
                $log[] = '[WARNING] Server did not accept STARTTLS command.';
            }
        }

        // STEP 5: Authentication Test
        $log[] = '---------------------------------------------';
        $log[] = 'Step 5: Testing IMAP Authentication (LOGIN)...';
        $quotedEmail = '"' . addcslashes($email, '\\"') . '"';
        $quotedPass = '"' . addcslashes($password, '\\"') . '"';
        fputs($fp, "A002 LOGIN " . $quotedEmail . " " . $quotedPass . "\r\n");

        $authReply = fgets($fp, 1024);
        $log[] = '[SERVER] ' . trim($authReply);

        $authSuccess = false;
        if (strpos($authReply, 'A002 OK') !== false) {
            $log[] = '[SUCCESS] Authentication successful for ' . $email . '!';
            $authSuccess = true;
        } elseif (strpos($authReply, 'A002 NO') !== false) {
            $log[] = '[FAILED] Authentication rejected by server: ' . trim($authReply);
            $log[] = 'Hint: Please check your cPanel/InterServer email address and password.';
        } else {
            $log[] = '[SERVER RESPONSE] ' . trim($authReply);
        }

        // STEP 6: Mailbox Check & Auto-Save Verified IMAP Settings
        if ($authSuccess) {
            $log[] = '---------------------------------------------';
            $log[] = 'Step 6: Selecting INBOX...';
            fputs($fp, "A003 SELECT INBOX\r\n");
            while ($line = fgets($fp, 1024)) {
                $log[] = '[SERVER] ' . trim($line);
                if (strpos($line, 'A003 OK') !== false || strpos($line, 'A003 NO') !== false || strpos($line, 'A003 BAD') !== false) {
                    break;
                }
            }
            fputs($fp, "A004 LOGOUT\r\n");

            // Auto-save verified working IMAP settings to current staff profile
            try {
                $saveImap = [
                    'imap_server' => $host,
                    'imap_port' => $port,
                    'imap_encryption' => $encryption ? $encryption : 'none',
                ];
                if (!empty($this->input->post('mail_password')) && function_exists('encrypt_mail_password')) {
                    $saveImap['mail_password'] = encrypt_mail_password($this->input->post('mail_password'));
                }
                $staffCols = $this->db->list_fields(db_prefix() . 'staff');
                if (!empty($staffCols)) {
                    $saveImap = array_intersect_key($saveImap, array_flip($staffCols));
                }
                if (!empty($saveImap)) {
                    $this->db->where('staffid', $staff_id);
                    $this->db->update(db_prefix() . 'staff', $saveImap);
                    $log[] = '[AUTO-SAVED] Verified IMAP configuration saved to your staff profile.';
                }
            } catch (\Throwable $e) {}
        }

        @fclose($fp);

        $log[] = '=============================================';
        $log[] = 'Diagnostic Test Complete: ' . ($authSuccess ? 'ALL PASSED!' : 'FAILED AT AUTHENTICATION');

        echo json_encode([
            'success' => $authSuccess,
            'message' => $authSuccess ? 'IMAP connection and authentication SUCCESSFUL!' : 'IMAP connected to port, but authentication failed: ' . trim($authReply),
            'log' => $log
        ]);
    }

    /**
     * Diagnostic tool: Test SMTP connection and optionally send a test email
     */
    public function test_smtp_connection()
    {
        header('Content-Type: application/json');

        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
            return;
        }

        @set_time_limit(30);

        $log = [];
        $log[] = '=== SMTP Diagnostic Test Started: ' . date('Y-m-d H:i:s') . ' ===';

        $staff_id = get_staff_user_id();
        $this->load->model('staff_model');
        $staff = (array)$this->staff_model->get($staff_id);

        // Determine settings: form POST -> staff DB -> global settings
        $smtp_host = trim($this->input->post('smtp_host') ?? '');
        $is_using_global = false;
        if (empty($smtp_host)) {
            $smtp_host = !empty($staff['smtp_host']) ? $staff['smtp_host'] : get_option('smtp_host');
            if (empty($staff['smtp_host'])) {
                $is_using_global = true;
            }
        }

        $smtp_port = $this->input->post('smtp_port');
        if (empty($smtp_port)) {
            $smtp_port = !empty($staff['smtp_port']) ? $staff['smtp_port'] : get_option('smtp_port');
        }
        $smtp_port = (int)($smtp_port ?: 587);

        $smtp_encryption = $this->input->post('smtp_encryption');
        if ($smtp_encryption === null || $smtp_encryption === '') {
            $smtp_encryption = !empty($staff['smtp_encryption']) ? $staff['smtp_encryption'] : get_option('smtp_encryption');
        }
        if (empty($smtp_encryption) || strtolower($smtp_encryption) === 'none' || $smtp_encryption === 'false') {
            $smtp_encryption = '';
        } else {
            $smtp_encryption = strtolower($smtp_encryption);
        }

        $smtp_username = trim($this->input->post('smtp_username') ?? '');
        if (empty($smtp_username)) {
            $smtp_username = !empty($staff['smtp_username']) ? $staff['smtp_username'] : (!empty($staff['email']) ? $staff['email'] : get_option('smtp_username'));
        }

        $smtp_password = $this->input->post('smtp_password');
        if ($smtp_password === null || $smtp_password === '') {
            if (!empty($staff['smtp_password'])) {
                $smtp_password = decrypt_mail_password($staff['smtp_password']);
            } elseif (!empty($staff['mail_password'])) {
                $smtp_password = decrypt_mail_password($staff['mail_password']);
            } else {
                $raw_global_password = get_option('smtp_password');
                $CI = &get_instance();
                $CI->load->library('encryption');
                $decrypted_global = $CI->encryption->decrypt($raw_global_password);
                $smtp_password = ($decrypted_global !== false && !empty($decrypted_global)) ? $decrypted_global : $raw_global_password;
            }
        }

        $test_email = trim($this->input->post('test_email') ?? '');
        if (empty($test_email)) {
            $test_email = $staff['email'];
        }

        $log[] = 'Mode: ' . ($is_using_global ? 'Perfex Global SMTP Settings' : 'Per-Staff SMTP Settings');
        $log[] = 'SMTP Host: ' . $smtp_host;
        $log[] = 'SMTP Port: ' . $smtp_port;
        $log[] = 'Encryption: ' . ($smtp_encryption ? strtoupper($smtp_encryption) : 'NONE (Plain TCP)');
        $log[] = 'Username: ' . $smtp_username;
        $log[] = 'Password configured: ' . (!empty($smtp_password) ? 'YES (' . strlen($smtp_password) . ' chars)' : 'NO (Empty!)');
        $log[] = 'Recipient for test email: ' . $test_email;

        if (empty($smtp_host)) {
            echo json_encode([
                'success' => false,
                'message' => 'SMTP Host is empty. Please enter an SMTP host or configure global settings in Setup -> Settings -> Email.',
                'log' => $log
            ]);
            return;
        }

        // Step 1: Raw Socket & SMTP Protocol Diagnostics
        $log[] = '---------------------------------------------';
        $log[] = 'Step 1: Testing Raw TCP Socket & Protocol (' . $smtp_host . ':' . $smtp_port . ')...';
        $timeout = 10;
        $errno = 0;
        $errstr = '';
        $transport = ($smtp_encryption === 'ssl') ? 'ssl' : 'tcp';
        $socketAddress = $transport . '://' . $smtp_host . ':' . $smtp_port;

        $contextOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ];
        $context = stream_context_create($contextOptions);
        $startTime = microtime(true);
        $fp = @stream_socket_client($socketAddress, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        $latency = round((microtime(true) - $startTime) * 1000);

        if (!$fp) {
            $log[] = '[FAILED] Could not connect to ' . $socketAddress . '.';
            $log[] = 'Error Code: ' . $errno . ' (' . $errstr . ')';
            echo json_encode([
                'success' => false,
                'message' => 'SMTP Socket Connection failed: ' . $errstr,
                'log' => $log
            ]);
            return;
        }

        $log[] = '[SUCCESS] Connected to SMTP port in ' . $latency . 'ms!';
        stream_set_timeout($fp, 5);
        $greeting = fgets($fp, 1024);
        $log[] = '[SERVER BANNER] ' . trim($greeting);

        // Send EHLO
        fputs($fp, "EHLO 127.0.0.1\r\n");
        $capabilities = [];
        while ($line = fgets($fp, 1024)) {
            $log[] = '[SERVER] ' . trim($line);
            $capabilities[] = trim($line);
            if (strlen($line) >= 4 && substr($line, 3, 1) === ' ') {
                break;
            }
        }

        $supportsStartTls = false;
        $supportsAuth = false;
        foreach ($capabilities as $cap) {
            if (stripos($cap, 'STARTTLS') !== false) {
                $supportsStartTls = true;
            }
            if (stripos($cap, 'AUTH') !== false) {
                $supportsAuth = true;
            }
        }

        // Test STARTTLS negotiation if TLS requested or needed for AUTH
        if ($smtp_encryption === 'tls' || ($supportsStartTls && !$supportsAuth)) {
            $log[] = 'Server requires or supports STARTTLS. Initiating TLS handshake...';
            fputs($fp, "STARTTLS\r\n");
            $tlsReply = fgets($fp, 1024);
            $log[] = '[SERVER] ' . trim($tlsReply);
            if (substr($tlsReply, 0, 3) === '220') {
                $crypto = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto) {
                    $log[] = '[SUCCESS] STARTTLS negotiated successfully (SSL peer verification bypassed)!';
                    // Send EHLO again after STARTTLS as required by SMTP RFC
                    fputs($fp, "EHLO 127.0.0.1\r\n");
                    $capabilities = [];
                    while ($line = fgets($fp, 1024)) {
                        $log[] = '[SERVER (TLS)] ' . trim($line);
                        $capabilities[] = trim($line);
                        if (strlen($line) >= 4 && substr($line, 3, 1) === ' ') {
                            break;
                        }
                    }
                } else {
                    $log[] = '[FAILED] STARTTLS stream encryption handshake failed.';
                }
            }
        }

        // Test Raw Authentication (AUTH LOGIN)
        if (!empty($smtp_username) && !empty($smtp_password)) {
            $log[] = 'Testing SMTP Authentication directly on socket...';
            fputs($fp, "AUTH LOGIN\r\n");
            $authReply = fgets($fp, 1024);
            $log[] = '[SERVER] ' . trim($authReply);
            if (substr($authReply, 0, 3) === '334') {
                fputs($fp, base64_encode($smtp_username) . "\r\n");
                $userReply = fgets($fp, 1024);
                $log[] = '[SERVER] ' . trim($userReply);
                if (substr($userReply, 0, 3) === '334') {
                    fputs($fp, base64_encode($smtp_password) . "\r\n");
                    $passReply = fgets($fp, 1024);
                    $log[] = '[SERVER] ' . trim($passReply);
                    if (substr($passReply, 0, 3) === '235') {
                        $log[] = '[SUCCESS] Raw SMTP Authentication Succeeded for ' . $smtp_username . '!';
                    } else {
                        $log[] = '[WARNING] Raw SMTP Authentication Rejected: ' . trim($passReply);
                    }
                }
            }
        }

        fputs($fp, "QUIT\r\n");
        @fclose($fp);

        // Step 2: Full Email Dispatch Test
        $log[] = '---------------------------------------------';
        $log[] = 'Step 2: Sending Test Email via Mailer Engine...';

        $config = [
            'protocol' => 'smtp',
            'smtp_host' => $smtp_host,
            'smtp_port' => $smtp_port,
            'smtp_user' => $smtp_username,
            'smtp_pass' => $smtp_password,
            'smtp_crypto' => $smtp_encryption,
            'mailtype' => 'html',
            'charset' => 'utf-8',
            'newline' => "\r\n",
            'smtp_options' => [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ],
        ];

        $this->load->library('email');
        $this->email->initialize($config);
        $this->email->clear(true);

        $phpmailerDebugLines = [];
        $phpmailerInstance = null;
        if (property_exists($this->email, 'phpmailer') && is_object($this->email->phpmailer)) {
            $phpmailerInstance = $this->email->phpmailer;
        } elseif (method_exists($this->email, 'get_phpmailer')) {
            $phpmailerInstance = $this->email->get_phpmailer();
        }

        if ($phpmailerInstance) {
            $phpmailerInstance->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ];
            $phpmailerInstance->SMTPDebug = 2;
            $phpmailerInstance->Debugoutput = function($str, $level) use (&$phpmailerDebugLines) {
                $trimmed = trim($str);
                if (!empty($trimmed)) {
                    $phpmailerDebugLines[] = $trimmed;
                }
            };
        }

        $from_email = $staff['email'];
        $global_email = get_option('smtp_email');
        if (empty($global_email)) {
            $global_email = get_option('smtp_username');
        }
        $reply_to = null;
        if (empty($staff['smtp_host']) && !empty($global_email) && strtolower($global_email) !== strtolower($from_email)) {
            $reply_to = $from_email;
            $from_email = $global_email;
        }

        $this->email->from($from_email, get_staff_full_name($staff_id));
        if ($reply_to) {
            $this->email->reply_to($reply_to, get_staff_full_name($staff_id));
        }
        $this->email->to($test_email);
        $this->email->subject('Mailbox Diagnostic SMTP Test - ' . date('Y-m-d H:i:s'));
        $this->email->message('<h3>Mailbox SMTP Test Email</h3><p>If you are reading this email, your SMTP configuration is <strong>100% working correctly</strong>!</p><p>Sent at: ' . date('Y-m-d H:i:s') . '<br>Sent via: ' . ($is_using_global ? 'Global SMTP' : 'Staff SMTP') . ' (' . $smtp_host . ':' . $smtp_port . ')</p>');

        $sent = $this->email->send(true);
        $debugger = $this->email->print_debugger();

        $log[] = '---------------------------------------------';
        $log[] = 'Step 3: Mailer Debugger Log:';

        if (!empty($phpmailerDebugLines)) {
            foreach ($phpmailerDebugLines as $pLine) {
                $log[] = '[PHPMailer] ' . $pLine;
            }
        }

        $debuggerLines = explode("\n", strip_tags($debugger));
        foreach ($debuggerLines as $dLine) {
            $trimmed = trim($dLine);
            if (!empty($trimmed)) {
                $log[] = $trimmed;
            }
        }

        $log[] = '=============================================';
        $log[] = 'SMTP Test Result: ' . ($sent ? 'EMAIL SENT SUCCESSFULLY!' : 'FAILED TO SEND EMAIL');

        if ($sent) {
            try {
                $saveSmtp = [
                    'smtp_host' => $smtp_host,
                    'smtp_port' => $smtp_port,
                    'smtp_encryption' => $smtp_encryption !== '' ? $smtp_encryption : 'none',
                    'smtp_username' => $smtp_username,
                ];
                if (!empty($smtp_password) && function_exists('encrypt_mail_password')) {
                    $saveSmtp['smtp_password'] = encrypt_mail_password($smtp_password);
                }
                $staffCols = $this->db->list_fields(db_prefix() . 'staff');
                if (!empty($staffCols)) {
                    $saveSmtp = array_intersect_key($saveSmtp, array_flip($staffCols));
                }
                if (!empty($saveSmtp)) {
                    $this->db->where('staffid', $staff_id);
                    $this->db->update(db_prefix() . 'staff', $saveSmtp);
                    $log[] = '[AUTO-SAVED] Verified SMTP configuration saved to your staff profile.';
                }
            } catch (\Throwable $e) {}
        }

        echo json_encode([
            'success' => $sent,
            'message' => $sent ? 'Test email was sent successfully to ' . $test_email . ' (and SMTP settings saved)!' : 'Failed to send test email. Check the detailed log below.',
            'log' => $log,
            'debug_raw' => strip_tags($debugger)
        ]);
    }

    /**
     * Diagnostic tool: Test Email Sync & Import with detailed step-by-step logs
     * Can be invoked directly via admin/mailbox/test_sync_debug
     */
    public function test_sync_debug()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        @ini_set('display_errors', '0');
        $prev_error_reporting = error_reporting(0);
        $__emergency_mem = str_repeat('x', 262144);
        $__json_sent = false;
        $jsonFlags = (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0)
                   | (defined('JSON_PARTIAL_OUTPUT_ON_ERROR') ? JSON_PARTIAL_OUTPUT_ON_ERROR : 0);

        ob_start(function($buffer) use (&$__emergency_mem, &$__json_sent, $jsonFlags) {
            $__emergency_mem = null;
            if ($__json_sent) {
                return $buffer;
            }
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR])) {
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=utf-8', true, 200);
                }
                $__json_sent = true;
                return json_encode([
                    'success' => false,
                    'message' => 'PHP Error: ' . $error['message'] . ' in ' . basename($error['file']) . ' on line ' . $error['line'],
                    'log' => ['[FATAL ERROR] ' . $error['message'] . ' in ' . basename($error['file']) . ':' . $error['line']]
                ], $jsonFlags);
            }
            return $buffer;
        });

        header('Content-Type: application/json; charset=utf-8', true, 200);

        if (!is_staff_logged_in()) {
            $__json_sent = true;
            echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.', 'log' => ['Unauthorized']], $jsonFlags);
            return;
        }

        @set_time_limit(120);
        @ini_set('max_execution_time', '120');
        @ini_set('memory_limit', '512M');

        $log = [];
        $log[] = '=== Email Sync & Import Diagnostic Test Started: ' . date('Y-m-d H:i:s') . ' ===';

        $CI = &get_instance();
        $prev_db_debug = isset($CI->db->db_debug) ? $CI->db->db_debug : false;
        if (isset($CI->db)) {
            $CI->db->db_debug = false;
        }

        try {
            // STEP 1: Verify Staff Record
            $log[] = '---------------------------------------------';
            $log[] = 'Step 1: Checking logged-in staff profile...';
            $staff_id = (int)get_staff_user_id();
            $this->load->model('staff_model');
            $staff = (array)$this->staff_model->get($staff_id);
            if (empty($staff)) {
                throw new \Exception('Could not retrieve staff details for Staff ID: ' . $staff_id);
            }
            $staff_email = $staff['email'] ?? '';
            $auth_method = $staff['auth_method'] ?? 'password';
            $log[] = "[PASS] Staff ID: {$staff_id} | Email: {$staff_email} | Auth Method: {$auth_method}";

            // STEP 2: Password & Encryption Key Verification
            $log[] = '---------------------------------------------';
            $log[] = 'Step 2: Checking email password & encryption key...';
            if ($auth_method === 'oauth2') {
                $log[] = '[INFO] OAuth2 authentication selected. Checking OAuth access token...';
                $token = !empty($staff['oauth_access_token']) ? decrypt_mail_password($staff['oauth_access_token']) : '';
                if (empty($token)) {
                    throw new \Exception('OAuth2 is selected but OAuth access token is empty. Please reconnect your email account in Mailbox -> Configuration.');
                }
                $log[] = '[PASS] OAuth access token present (length: ' . strlen($token) . ' chars).';
            } else {
                $raw_pass = $staff['mail_password'] ?? '';
                if (empty($raw_pass)) {
                    throw new \Exception('No email password found in your staff account. Please enter and save your email password in Mailbox -> Configuration.');
                }
                $log[] = '[INFO] Encrypted password found in database (' . strlen($raw_pass) . ' chars).';
                $decrypted = decrypt_mail_password($raw_pass);
                if (empty($decrypted)) {
                    throw new \Exception('Decrypted email password is empty. The CRM encryption key may have changed. Please re-enter and save your email password.');
                }
                $log[] = '[PASS] Password successfully decrypted (' . strlen($decrypted) . ' chars). Masked: ' . substr($decrypted, 0, 2) . '****';
            }

            // STEP 3: IMAP Configuration Resolution & DNS
            $log[] = '---------------------------------------------';
            $log[] = 'Step 3: Resolving IMAP server configuration...';
            $global_imap = get_option('mailbox_imap_server');
            $global_enc  = get_option('mailbox_encryption');
            $folder_scan = get_option('mailbox_folder_scan') ?: 'INBOX';

            $staff_imap = !empty($staff['imap_server']) ? $staff['imap_server'] : $global_imap;
            $staff_enc  = (isset($staff['imap_encryption']) && $staff['imap_encryption'] !== '') ? $staff['imap_encryption'] : $global_enc;
            $staff_port = !empty($staff['imap_port']) ? (int)$staff['imap_port'] : (strtolower($staff_enc) === 'ssl' ? 993 : 143);

            if (empty($staff_imap)) {
                throw new \Exception('IMAP server is empty. Please set an IMAP server (e.g., 127.0.0.1 or mail.q4iltd.com) in Mailbox -> Configuration.');
            }

            $log[] = "Target IMAP: {$staff_imap}:{$staff_port} | Encryption: " . ($staff_enc ? strtoupper($staff_enc) : 'NONE (Plain TCP)') . " | Folder: {$folder_scan}";

            $ip = gethostbyname($staff_imap);
            $log[] = "[PASS] Host {$staff_imap} resolved to IP: {$ip}";

            // STEP 4: Network Socket Reachability Test
            $log[] = '---------------------------------------------';
            $log[] = "Step 4: Testing TCP Socket connection to {$ip}:{$staff_port}...";
            $transport = (strtolower($staff_enc) === 'ssl') ? 'ssl' : 'tcp';
            $socketAddress = $transport . '://' . $staff_imap . ':' . $staff_port;
            $ctx = stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ]
            ]);
            $errno = 0;
            $errstr = '';
            $fp = @stream_socket_client($socketAddress, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
            if (!$fp) {
                throw new \Exception("Cannot open socket to {$socketAddress}: [{$errno}] {$errstr}");
            }
            $banner = fgets($fp, 512);
            $log[] = '[PASS] Socket connected successfully! Server banner: ' . trim($banner);
            fputs($fp, "A001 LOGOUT\r\n");
            @fclose($fp);

            // STEP 5: Loading Webklex PHP-IMAP Service & Library
            $log[] = '---------------------------------------------';
            $log[] = 'Step 5: Initializing Webklex PHP-IMAP Service...';
            if (!class_exists('\modules\mailbox\services\ImapService')) {
                $imap_file = dirname(__DIR__) . '/services/ImapService.php';
                if (!file_exists($imap_file)) {
                    throw new \Exception('ImapService.php not found at: ' . $imap_file);
                }
                require_once($imap_file);
            }
            $log[] = '[PASS] ImapService class loaded.';

            // Ensure ClientManager defaults are initialized
            if (class_exists('\Webklex\PHPIMAP\ClientManager')) {
                $configPath = dirname(__DIR__) . '/vendor/webklex/php-imap/src/config/imap.php';
                if (file_exists($configPath) && empty(\Webklex\PHPIMAP\ClientManager::$config)) {
                    \Webklex\PHPIMAP\ClientManager::$config = require $configPath;
                }
                $log[] = '[PASS] Webklex ClientManager verified. Message key option: ' . var_export(\Webklex\PHPIMAP\ClientManager::get('options.message_key'), true);
            }

            // STEP 6: ImapService Authentication Test
            $log[] = '---------------------------------------------';
            $log[] = 'Step 6: Authenticating via ImapService with staff credentials...';
            $imapService = new \modules\mailbox\services\ImapService([
                'imap_server' => $staff_imap,
                'encryption' => $staff_enc,
                'port' => $staff_port,
            ]);

            $connected = $imapService->connect($staff);
            if (!$connected) {
                $err = $imapService->getError();
                throw new \Exception('ImapService connection/authentication failed: ' . ($err ?: 'Check credentials and encryption.'));
            }
            $log[] = '[PASS] ImapService connected and authenticated successfully for ' . $staff_email . '!';

            // STEP 7: Folder Selection & Listing
            $log[] = '---------------------------------------------';
            $log[] = 'Step 7: Listing available IMAP folders on server...';
            $folders = $imapService->getFolders();
            $log[] = '[INFO] Available folders (' . count($folders) . '): ' . (empty($folders) ? 'None returned' : implode(', ', $folders));

            $selectTarget = $folder_scan ?: 'INBOX';
            $selected = $imapService->selectFolder($selectTarget);
            if (!$selected) {
                // Try fallback INBOX
                $selected = $imapService->selectFolder('INBOX');
                if (!$selected) {
                    throw new \Exception('Failed to select folder "' . $selectTarget . '" or "INBOX". Available folders: ' . implode(', ', $folders));
                }
                $selectTarget = 'INBOX';
            }
            $log[] = "[PASS] Folder selected: {$selectTarget}";

            // STEP 8: Message Query & Count Test
            $log[] = '---------------------------------------------';
            $log[] = 'Step 8: Querying messages in selected folder...';
            $allMessages = $imapService->getMessages(false);
            $totalCount = count($allMessages);
            $log[] = "[PASS] Total messages retrieved from {$selectTarget}: {$totalCount}";

            $unreadMessages = $imapService->getUnreadMessages(false);
            $unreadCount = count($unreadMessages);
            $log[] = "[PASS] Unread messages in {$selectTarget}: {$unreadCount}";

            // STEP 9: Test Reading One Message Header & Body (if messages exist)
            $log[] = '---------------------------------------------';
            $log[] = 'Step 9: Testing header & body retrieval for 1 sample message...';
            if ($totalCount > 0) {
                $sample = $allMessages[0];
                $sampleUid = $sample['uid'] ?? 0;
                $sampleSubject = $sample['subject'] ?? '(no subject)';
                $sampleFrom = $sample['from'] ?? '(unknown)';
                $log[] = "[INFO] Sample Email UID: {$sampleUid} | From: {$sampleFrom} | Subject: {$sampleSubject}";

                $bodyData = $imapService->getBody($sampleUid);
                $bodyLength = strlen($bodyData['body'] ?? '');
                $log[] = "[PASS] Body fetched successfully. Length: {$bodyLength} bytes | HTML: " . (!empty($bodyData['html']) ? 'YES' : 'NO');
            } else {
                $log[] = '[INFO] Mailbox folder is currently empty. No messages to inspect.';
            }

            // STEP 10: Database Schema & Insertion Readiness
            $log[] = '---------------------------------------------';
            $log[] = 'Step 10: Checking database tables and columns...';
            $tableInbox = db_prefix() . 'mail_inbox';
            if (!$CI->db->table_exists($tableInbox)) {
                throw new \Exception("Database table {$tableInbox} does not exist!");
            }
            $fields = $CI->db->list_fields($tableInbox);
            $log[] = "[PASS] Table {$tableInbox} exists with " . count($fields) . " columns.";

            $requiredColumns = ['id', 'from_email', 'fromname', 'subject', 'body', 'date_received', 'to_staff_id', 'uid'];
            $missing = array_diff($requiredColumns, $fields);
            if (!empty($missing)) {
                $log[] = '[WARNING] Missing columns in ' . $tableInbox . ': ' . implode(', ', $missing);
            } else {
                $log[] = '[PASS] All standard columns present in ' . $tableInbox . '.';
            }

            $imapService->close();

            $log[] = '=============================================';
            $log[] = 'ALL DIAGNOSTIC CHECKS PASSED 100%! Ready to Sync.';

            $__json_sent = true;
            echo json_encode([
                'success' => true,
                'message' => 'All 10 diagnostic checks passed! IMAP connection, folder selection, message reading, and database are 100% operational.',
                'log' => $log,
                'stats' => [
                    'total_messages' => $totalCount,
                    'unread_messages' => $unreadCount,
                    'selected_folder' => $selectTarget,
                    'folders_found' => count($folders)
                ]
            ], $jsonFlags);
        } catch (\Throwable $e) {
            $log[] = '---------------------------------------------';
            $log[] = '[ERROR] Exception Caught: ' . get_class($e);
            $log[] = 'Message: ' . $e->getMessage();
            $log[] = 'File: ' . basename($e->getFile()) . ':' . $e->getLine();
            $log[] = 'Full Trace:';
            $log[] = $e->getTraceAsString();
            $log[] = '=============================================';
            $log[] = 'DIAGNOSTIC TEST FAILED. See error message above.';

            $__json_sent = true;
            echo json_encode([
                'success' => false,
                'message' => 'Diagnostic test failed: ' . $e->getMessage(),
                'log' => $log,
                'error' => [
                    'class' => get_class($e),
                    'message' => $e->getMessage(),
                    'file' => basename($e->getFile()),
                    'line' => $e->getLine()
                ]
            ], $jsonFlags);
        } finally {
            error_reporting($prev_error_reporting);
            if (isset($CI->db) && isset($prev_db_debug)) {
                $CI->db->db_debug = $prev_db_debug;
            }
        }
    }

    /**
     * AI: Generate email reply
     */
    public function ai_generate_reply()
    {
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        try {
            $email_id     = (int)$this->input->post('email_id');
            $type         = $this->input->post('type') ?: 'inbox';
            $tone         = $this->input->post('tone') ?: 'professional';
            $instructions = $this->input->post('instructions') ?: '';

            if (!$email_id) {
                throw new Exception('Email ID is required.');
            }

            $email = $this->mailbox_model->get($email_id, $type);
            if (!$email) {
                throw new Exception('Email not found.');
            }

            $senderName = get_staff_full_name(get_staff_user_id());
            $result     = \modules\mailbox\services\AiService::generateReply((array)$email, $tone, $instructions, $senderName);

            echo json_encode($result);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * AI: Draft new email from prompt
     */
    public function ai_draft_email()
    {
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        try {
            $topic     = $this->input->post('topic');
            $tone      = $this->input->post('tone') ?: 'professional';
            $recipient = $this->input->post('recipient') ?: '';

            if (empty($topic)) {
                throw new Exception('Please enter what this email should be about.');
            }

            $senderName = get_staff_full_name(get_staff_user_id());
            $result     = \modules\mailbox\services\AiService::draftEmail($topic, $tone, $recipient, $senderName);

            echo json_encode($result);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * AI: Summarize email thread
     */
    public function ai_summarize()
    {
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        try {
            $email_id = (int)$this->input->post('email_id');
            $type     = $this->input->post('type') ?: 'inbox';

            if (!$email_id) {
                throw new Exception('Email ID is required.');
            }

            $email = $this->mailbox_model->get($email_id, $type);
            if (!$email) {
                throw new Exception('Email not found.');
            }

            $senderName = isset($email->sender_name) ? $email->sender_name : (isset($email->from_email) ? $email->from_email : '');
            $result     = \modules\mailbox\services\AiService::summarizeEmail($email->body, $email->subject, $senderName);

            echo json_encode($result);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * AI: Test Connection Endpoint (Admin only)
     */
    public function ai_test_connection()
    {
        if (!is_admin()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $provider = $this->input->post('provider');
        $apiKey   = $this->input->post('api_key');
        $model    = $this->input->post('model');

        $result = \modules\mailbox\services\AiService::testConnection($provider, $apiKey, $model);
        echo json_encode($result);
    }

    /**
     * AI: Extract Lead data from an email
     */
    public function ai_extract_lead()
    {
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        try {
            $email_id = (int)$this->input->post('email_id');
            $type     = $this->input->post('type') ?: 'inbox';

            if (!$email_id) {
                throw new Exception('Email ID is required.');
            }

            $email = $this->mailbox_model->get($email_id, $type);
            if (!$email) {
                throw new Exception('Email not found.');
            }

            $extracted = \modules\mailbox\services\AiService::extractLeadData((array)$email);

            // Fetch CRM statuses, sources, staff, countries
            $statuses  = $this->db->order_by('statusorder', 'ASC')->get(db_prefix() . 'leads_status')->result_array();
            $sources   = $this->db->get(db_prefix() . 'leads_sources')->result_array();
            $staff     = $this->db->select('staffid, firstname, lastname')->where('active', 1)->get(db_prefix() . 'staff')->result_array();
            $countries = $this->db->select('country_id, short_name')->get(db_prefix() . 'countries')->result_array();

            $attachments = $this->mailbox_model->get_mail_attachment($email_id, $type);

            echo json_encode([
                'success'          => true,
                'data'             => $extracted,
                'statuses'         => $statuses,
                'sources'          => $sources,
                'staff'            => $staff,
                'countries'        => $countries,
                'has_attachments'  => !empty($attachments),
                'attachment_count' => count($attachments),
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Create a new Perfex CRM Lead from email
     */
    public function create_lead_from_email()
    {
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        try {
            $mailbox_id = (int)$this->input->post('mailbox_id');
            $type       = $this->input->post('type') ?: 'inbox';
            $name       = trim($this->input->post('name'));
            $email      = trim($this->input->post('email'));

            if (empty($name)) {
                throw new Exception('Lead name is required.');
            }

            $current_staff_id = get_staff_user_id();
            $assigned = $this->input->post('assigned') ? (int)$this->input->post('assigned') : $current_staff_id;
            $status   = $this->input->post('status') ? (int)$this->input->post('status') : 1;
            $source   = $this->input->post('source') ? (int)$this->input->post('source') : 1;

            $leadData = [
                'name'         => $name,
                'title'        => $this->input->post('title') ?: '',
                'company'      => $this->input->post('company') ?: '',
                'description'  => $this->input->post('description') ?: '',
                'country'      => $this->input->post('country') ? (int)$this->input->post('country') : 0,
                'city'         => $this->input->post('city') ?: '',
                'address'      => $this->input->post('address') ?: '',
                'assigned'     => $assigned,
                'dateadded'    => date('Y-m-d H:i:s'),
                'from_form_id' => 0,
                'status'       => $status,
                'source'       => $source,
                'email'        => $email,
                'website'      => $this->input->post('website') ?: '',
                'phonenumber'  => $this->input->post('phonenumber') ?: '',
                'lead_value'   => $this->input->post('lead_value') ? (float)$this->input->post('lead_value') : null,
                'is_public'    => 0,
            ];

            // Use leads_model if available
            $lead_id = 0;
            $this->load->model('leads_model');
            if (isset($this->leads_model) && is_object($this->leads_model)) {
                $lead_id = $this->leads_model->add($leadData);
            }

            // Fallback direct insert
            if (!$lead_id) {
                $this->db->insert(db_prefix() . 'leads', $leadData);
                $lead_id = $this->db->insert_id();
            }

            if (!$lead_id) {
                throw new Exception('Could not create lead in database.');
            }

            // Link this lead to the email conversation in tblmail_conversation
            $col = ($type === 'outbox') ? 'outbox_id' : 'inbox_id';
            $exists = $this->db->where($col, $mailbox_id)->where('lead_id', $lead_id)->get(db_prefix() . 'mail_conversation')->row();
            if (!$exists) {
                $this->db->insert(db_prefix() . 'mail_conversation', [
                    $col      => $mailbox_id,
                    'lead_id' => $lead_id,
                ]);
            }

            // Log activity in CRM
            log_activity('Lead created from Mailbox email [Lead ID: ' . $lead_id . ', Name: ' . $name . ']');

            // Handle attachment copying if requested
            if ($this->input->post('copy_attachments') == '1') {
                $attachments = $this->mailbox_model->get_mail_attachment($mailbox_id, $type);
                if (!empty($attachments)) {
                    $lead_path = get_upload_path_by_type('lead') . $lead_id . '/';
                    _maybe_create_upload_path($lead_path);

                    foreach ($attachments as $at) {
                        $source_path = module_dir_path('mailbox', 'uploads/' . $type . '/' . $mailbox_id . '/' . $at['file_name']);
                        if (file_exists($source_path)) {
                            $dest_filename = unique_filename($lead_path, $at['file_name']);
                            if (copy($source_path, $lead_path . $dest_filename)) {
                                $this->db->insert(db_prefix() . 'files', [
                                    'rel_id'         => $lead_id,
                                    'rel_type'       => 'lead',
                                    'file_name'      => $dest_filename,
                                    'filetype'       => $at['file_type'],
                                    'dateadded'      => date('Y-m-d H:i:s'),
                                    'attachment_key' => md5(uniqid(rand(), true)),
                                ]);
                            }
                        }
                    }
                }
            }

            echo json_encode([
                'success'  => true,
                'lead_id'  => $lead_id,
                'lead_url' => admin_url('leads/index/' . $lead_id),
                'message'  => 'Lead created and linked to email successfully!',
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * AI: Extract Ticket data from an email
     */
    public function ai_extract_ticket()
    {
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        try {
            $email_id = (int)$this->input->post('email_id');
            $type     = $this->input->post('type') ?: 'inbox';

            if (!$email_id) {
                throw new Exception('Email ID is required.');
            }

            $email = $this->mailbox_model->get($email_id, $type);
            if (!$email) {
                throw new Exception('Email not found.');
            }

            $extracted = \modules\mailbox\services\AiService::extractTicketData((array)$email);

            // Fetch departments, priorities, services, staff
            $departments = $this->db->get(db_prefix() . 'departments')->result_array();
            $priorities  = $this->db->get(db_prefix() . 'priorities')->result_array();
            $services    = $this->db->get(db_prefix() . 'services')->result_array();
            $staff       = $this->db->select('staffid, firstname, lastname')->where('active', 1)->get(db_prefix() . 'staff')->result_array();

            // Check if from_email matches any existing contact/client
            $matchedContact = null;
            if (!empty($email->from_email)) {
                $contact = $this->db->select('id, userid, firstname, lastname, email')
                    ->where('email', $email->from_email)
                    ->get(db_prefix() . 'contacts')
                    ->row();

                if ($contact) {
                    $client = $this->db->select('company')->where('userid', $contact->userid)->get(db_prefix() . 'clients')->row();
                    $matchedContact = [
                        'contact_id'   => $contact->id,
                        'user_id'      => $contact->userid,
                        'contact_name' => trim($contact->firstname . ' ' . $contact->lastname),
                        'company'      => $client ? $client->company : '',
                    ];
                }
            }

            $attachments = $this->mailbox_model->get_mail_attachment($email_id, $type);

            echo json_encode([
                'success'          => true,
                'data'             => $extracted,
                'departments'      => $departments,
                'priorities'       => $priorities,
                'services'         => $services,
                'staff'            => $staff,
                'matched_contact'  => $matchedContact,
                'has_attachments'  => !empty($attachments),
                'attachment_count' => count($attachments),
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Create a new Perfex CRM Support/Service Ticket from email
     */
    public function create_ticket_from_email()
    {
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        try {
            $mailbox_id = (int)$this->input->post('mailbox_id');
            $type       = $this->input->post('type') ?: 'inbox';
            $subject    = trim($this->input->post('subject'));
            $message    = trim($this->input->post('message'));

            if (empty($subject)) {
                throw new Exception('Ticket subject is required.');
            }
            if (empty($message)) {
                throw new Exception('Ticket message body is required.');
            }

            $department = $this->input->post('department') ? (int)$this->input->post('department') : 1;
            $priority   = $this->input->post('priority') ? (int)$this->input->post('priority') : 2;
            $service    = $this->input->post('service') ? (int)$this->input->post('service') : null;
            $assigned   = $this->input->post('assigned') ? (int)$this->input->post('assigned') : get_staff_user_id();

            $userid    = $this->input->post('userid') ? (int)$this->input->post('userid') : 0;
            $contactid = $this->input->post('contactid') ? (int)$this->input->post('contactid') : 0;
            $name      = $this->input->post('name') ?: '';
            $email     = $this->input->post('email') ?: '';

            $ticketData = [
                'subject'    => $subject,
                'department' => $department,
                'priority'   => $priority,
                'service'    => $service,
                'message'    => $message,
                'assigned'   => $assigned,
                'status'     => 1, // Open
                'date'       => date('Y-m-d H:i:s'),
                'ticketkey'  => md5(uniqid(rand(), true)),
            ];

            if ($userid > 0 && $contactid > 0) {
                $ticketData['userid']    = $userid;
                $ticketData['contactid'] = $contactid;
            } else {
                $ticketData['name']  = $name;
                $ticketData['email'] = $email;
            }

            $ticket_id = 0;
            $this->load->model('tickets_model');
            if (isset($this->tickets_model) && is_object($this->tickets_model)) {
                $ticket_id = $this->tickets_model->add($ticketData);
            }

            // Fallback direct insert
            if (!$ticket_id) {
                $this->db->insert(db_prefix() . 'tickets', $ticketData);
                $ticket_id = $this->db->insert_id();
            }

            if (!$ticket_id) {
                throw new Exception('Could not create ticket in database.');
            }

            // Associate ticket ID with the email record
            $this->db->where('id', $mailbox_id)->update(db_prefix() . 'mail_' . $type, [
                'ticketid' => $ticket_id,
            ]);

            // Handle ticket attachments if requested
            if ($this->input->post('copy_attachments') == '1') {
                $attachments = $this->mailbox_model->get_mail_attachment($mailbox_id, $type);
                if (!empty($attachments)) {
                    $ticket_path = get_upload_path_by_type('ticket') . $ticket_id . '/';
                    _maybe_create_upload_path($ticket_path);

                    foreach ($attachments as $at) {
                        $source_path = module_dir_path('mailbox', 'uploads/' . $type . '/' . $mailbox_id . '/' . $at['file_name']);
                        if (file_exists($source_path)) {
                            $dest_filename = unique_filename($ticket_path, $at['file_name']);
                            if (copy($source_path, $ticket_path . $dest_filename)) {
                                $this->db->insert(db_prefix() . 'ticket_attachments', [
                                    'ticketid'  => $ticket_id,
                                    'file_name' => $dest_filename,
                                    'filetype'  => $at['file_type'],
                                    'dateadded' => date('Y-m-d H:i:s'),
                                ]);
                            }
                        }
                    }
                }
            }

            log_activity('Ticket created from Mailbox email [Ticket ID: ' . $ticket_id . ', Subject: ' . $subject . ']');

            echo json_encode([
                'success'    => true,
                'ticket_id'  => $ticket_id,
                'ticket_url' => admin_url('tickets/ticket/' . $ticket_id),
                'message'    => 'Support Ticket #' . $ticket_id . ' created successfully!',
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
