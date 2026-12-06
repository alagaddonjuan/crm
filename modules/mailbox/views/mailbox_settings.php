<?php defined('BASEPATH') or exit('No direct script access allowed');

// ADMIN ONLY - Check if user is admin
if (!is_admin()) {
    show_404();
    return;
}

$enabled      = get_option('mailbox_enabled');
$imap_server  = get_option('mailbox_imap_server');
$encryption   = get_option('mailbox_encryption');
$folder_scan  = get_option('mailbox_folder_scan');
$check_every  = get_option('mailbox_check_every');
$unseen_email = get_option('mailbox_only_loop_on_unseen_emails');
$enable_html  = get_option('mailbox_enable_html');

?>

<div class="row">
    <div class="col-md-12">
        <!-- Enable Mailbox module setting removed - use module activation/deactivation instead -->
        <?php 
        // Always ensure mailbox is enabled when settings are accessed
        if (get_option('mailbox_enabled') !== '1') {
            update_option('mailbox_enabled', '1');
        }
        ?>
        <?php $threading_enabled = get_option('mailbox_threading_enabled'); ?>
        <div class="form-group"> 
            <label for="mailbox_threading_enabled" class="control-label clearfix">
                <?php echo _l('mailbox_threading_enabled'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_threading_enabled_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_threading_enabled" name="settings[mailbox_threading_enabled]" value="1" <?php if ('1' == $threading_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_threading_enabled"><?php echo _l('settings_yes'); ?></label>
            </div> 
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_threading_enabled" name="settings[mailbox_threading_enabled]" value="0" <?php if ('0' == $threading_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_threading_enabled">
                    <?php echo _l('settings_no'); ?>
                </label>
            </div>
        </div> 
        <hr/>

		<?php echo render_input('settings[mailbox_check_every]', 'leads_email_integration_check_every', $check_every, 'number', ['min'=>hooks()->apply_filters('leads_email_integration_check_every', 3), 'data-ays-ignore'=>true]); ?>
        <hr/>
        <h4><?php echo _l('mailbox_feature_settings'); ?></h4>
        <p class="text-muted"><?php echo _l('mailbox_feature_settings_description'); ?></p>
        
        <?php 
        // Get options with defaults for smooth behavior
        $archive_enabled = get_option('mailbox_archive_enabled');
        if ($archive_enabled === '' || $archive_enabled === null) {
            $archive_enabled = '1'; // Enabled by default - useful feature
        }
        
        $snooze_enabled = get_option('mailbox_snooze_enabled');
        if ($snooze_enabled === '' || $snooze_enabled === null) {
            $snooze_enabled = '1'; // Enabled by default - useful feature
        }
        
        $keyboard_shortcuts_enabled = get_option('mailbox_keyboard_shortcuts_enabled');
        if ($keyboard_shortcuts_enabled === '' || $keyboard_shortcuts_enabled === null) {
            $keyboard_shortcuts_enabled = '1'; // Enabled by default - power users love shortcuts
        }
        
        $preview_pane_enabled = get_option('mailbox_preview_pane_enabled');
        if ($preview_pane_enabled === '' || $preview_pane_enabled === null) {
            $preview_pane_enabled = '0'; // Disabled by default - can be overwhelming, let users enable it
        }
        ?>
        
        <div class="form-group">
            <label for="mailbox_archive_enabled" class="control-label clearfix">
                <?php echo _l('mailbox_archive_enabled'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_archive_enabled_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_archive_enabled" name="settings[mailbox_archive_enabled]" value="1" <?php if ('1' == $archive_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_archive_enabled"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_archive_enabled" name="settings[mailbox_archive_enabled]" value="0" <?php if ('0' == $archive_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_archive_enabled"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        
        <div class="form-group">
            <label for="mailbox_snooze_enabled" class="control-label clearfix">
                <?php echo _l('mailbox_snooze_enabled'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_snooze_enabled_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_snooze_enabled" name="settings[mailbox_snooze_enabled]" value="1" <?php if ('1' == $snooze_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_snooze_enabled"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_snooze_enabled" name="settings[mailbox_snooze_enabled]" value="0" <?php if ('0' == $snooze_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_snooze_enabled"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        
        <div class="form-group">
            <label for="mailbox_keyboard_shortcuts_enabled" class="control-label clearfix">
                <?php echo _l('mailbox_keyboard_shortcuts_enabled'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_keyboard_shortcuts_enabled_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_keyboard_shortcuts_enabled" name="settings[mailbox_keyboard_shortcuts_enabled]" value="1" <?php if ('1' == $keyboard_shortcuts_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_keyboard_shortcuts_enabled"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_keyboard_shortcuts_enabled" name="settings[mailbox_keyboard_shortcuts_enabled]" value="0" <?php if ('0' == $keyboard_shortcuts_enabled) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_keyboard_shortcuts_enabled"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        
        <!-- Preview Pane Enable setting removed - now controlled by UI toggle button -->
        
        <?php 
        // Get options with defaults for smooth behavior
        $auto_mark_read = get_option('mailbox_auto_mark_read_on_preview');
        if ($auto_mark_read === '' || $auto_mark_read === null) {
            $auto_mark_read = '1'; // Enabled by default - smooth UX, marks as read when previewed
        }
        
        $default_preview = get_option('mailbox_default_preview_pane');
        if ($default_preview === '' || $default_preview === null) {
            $default_preview = '0'; // Disabled by default - matches preview_pane_enabled default
        }
        ?>
        <div class="form-group">
            <label for="mailbox_auto_mark_read_on_preview" class="control-label clearfix">
                <?php echo _l('mailbox_auto_mark_read_on_preview'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_auto_mark_read_on_preview_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_auto_mark_read_on_preview" name="settings[mailbox_auto_mark_read_on_preview]" value="1" <?php if ('1' == $auto_mark_read) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_auto_mark_read_on_preview"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_auto_mark_read_on_preview" name="settings[mailbox_auto_mark_read_on_preview]" value="0" <?php if ('0' == $auto_mark_read) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_auto_mark_read_on_preview"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        
        <!-- Default Preview Pane State removed - controlled by user's UI toggle preference -->
        
        <h4><?php echo _l('mailbox_sync_settings'); ?></h4>
        <p class="text-muted"><?php echo _l('mailbox_sync_settings_description'); ?></p>
        
        <?php 
        $max_emails = get_option('mailbox_max_emails_per_sync') ?: '0';
        $sync_timeout = get_option('mailbox_sync_timeout') ?: '300';
        ?>
        <?php echo render_input('settings[mailbox_max_emails_per_sync]', 'mailbox_max_emails_per_sync', $max_emails, 'number', ['min' => 0, 'data-ays-ignore' => true, 'placeholder' => '0 = unlimited']); ?>
        <p class="text-muted"><small><?php echo _l('mailbox_max_emails_per_sync_description'); ?></small></p>
        <br>
        <?php echo render_input('settings[mailbox_sync_timeout]', 'mailbox_sync_timeout', $sync_timeout, 'number', ['min' => 30, 'max' => 3600, 'data-ays-ignore' => true]); ?>
        <p class="text-muted"><small><?php echo _l('mailbox_sync_timeout_description'); ?></small></p>
        <hr/>
        
        <h4><?php echo _l('mailbox_ui_settings'); ?></h4>
        <p class="text-muted"><?php echo _l('mailbox_ui_settings_description'); ?></p>
        
        <?php 
        $items_per_page = get_option('mailbox_items_per_page') ?: '25';
        $auto_refresh = get_option('mailbox_auto_refresh_interval') ?: '0';
        $show_attachment_icons = get_option('mailbox_show_attachment_icons') ?: '1';
        $show_avatars = get_option('mailbox_show_avatar_images') ?: '1';
        ?>
        <!-- Emails per Page removed - controlled by DataTables page length dropdown -->
        <?php echo render_input('settings[mailbox_auto_refresh_interval]', 'mailbox_auto_refresh_interval', $auto_refresh, 'number', ['min' => 0, 'max' => 3600, 'data-ays-ignore' => true, 'placeholder' => '0 = disabled']); ?>
        <p class="text-muted"><small><?php echo _l('mailbox_auto_refresh_interval_description'); ?></small></p>
        <br>
        <!-- Show Attachment Icons removed - icons not properly supported -->
        <div class="form-group">
            <label for="mailbox_show_avatar_images" class="control-label clearfix">
                <?php echo _l('mailbox_show_avatar_images'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_show_avatar_images_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_show_avatar_images" name="settings[mailbox_show_avatar_images]" value="1" <?php if ('1' == $show_avatars) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_show_avatar_images"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_show_avatar_images" name="settings[mailbox_show_avatar_images]" value="0" <?php if ('0' == $show_avatars) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_show_avatar_images"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        
        <h4><?php echo _l('mailbox_advanced_features'); ?></h4>
        <p class="text-muted"><?php echo _l('mailbox_advanced_features_description'); ?></p>
        
        <?php 
        // Get settings - use proper null check (not ?:) because '0' is a valid value
        $enable_rules = get_option('mailbox_enable_rules');
        if ($enable_rules === '' || $enable_rules === false || $enable_rules === null) {
            $enable_rules = '1'; // Default: enabled
        }
        
        $enable_multiple_tags = get_option('mailbox_enable_multiple_tags');
        if ($enable_multiple_tags === '' || $enable_multiple_tags === false || $enable_multiple_tags === null) {
            $enable_multiple_tags = '1'; // Default: enabled
        }
        
        $enable_advanced_search = get_option('mailbox_enable_advanced_search');
        if ($enable_advanced_search === '' || $enable_advanced_search === false || $enable_advanced_search === null) {
            $enable_advanced_search = '1'; // Default: enabled
        }
        
        $enable_bulk_actions = get_option('mailbox_enable_bulk_actions');
        if ($enable_bulk_actions === '' || $enable_bulk_actions === false || $enable_bulk_actions === null) {
            $enable_bulk_actions = '1'; // Default: enabled
        }
        ?>
        <div class="form-group">
            <label for="mailbox_enable_rules" class="control-label clearfix">
                <?php echo _l('mailbox_enable_rules'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_enable_rules_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_enable_rules" name="settings[mailbox_enable_rules]" value="1" <?php if ('1' == $enable_rules) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_enable_rules"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_enable_rules" name="settings[mailbox_enable_rules]" value="0" <?php if ('0' == $enable_rules) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_enable_rules"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        <div class="form-group">
            <label for="mailbox_enable_multiple_tags" class="control-label clearfix">
                <?php echo _l('mailbox_enable_multiple_tags'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_enable_multiple_tags_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_enable_multiple_tags" name="settings[mailbox_enable_multiple_tags]" value="1" <?php if ('1' == $enable_multiple_tags) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_enable_multiple_tags"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_enable_multiple_tags" name="settings[mailbox_enable_multiple_tags]" value="0" <?php if ('0' == $enable_multiple_tags) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_enable_multiple_tags"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        <div class="form-group">
            <label for="mailbox_enable_advanced_search" class="control-label clearfix">
                <?php echo _l('mailbox_enable_advanced_search'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_enable_advanced_search_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_enable_advanced_search" name="settings[mailbox_enable_advanced_search]" value="1" <?php if ('1' == $enable_advanced_search) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_enable_advanced_search"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_enable_advanced_search" name="settings[mailbox_enable_advanced_search]" value="0" <?php if ('0' == $enable_advanced_search) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_enable_advanced_search"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>
        <div class="form-group">
            <label for="mailbox_enable_bulk_actions" class="control-label clearfix">
                <?php echo _l('mailbox_enable_bulk_actions'); ?>
            </label>
            <p class="text-muted"><?php echo _l('mailbox_enable_bulk_actions_description'); ?></p>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_1_mailbox_enable_bulk_actions" name="settings[mailbox_enable_bulk_actions]" value="1" <?php if ('1' == $enable_bulk_actions) { echo ' checked'; } ?>>
                <label for="y_opt_1_mailbox_enable_bulk_actions"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="y_opt_2_mailbox_enable_bulk_actions" name="settings[mailbox_enable_bulk_actions]" value="0" <?php if ('0' == $enable_bulk_actions) { echo ' checked'; } ?>>
                <label for="y_opt_2_mailbox_enable_bulk_actions"><?php echo _l('settings_no'); ?></label>
            </div>
        </div>
        <hr/>

        <!-- Q4I AI Assistant Settings -->
        <?php
        $ai_enabled         = get_option('mailbox_ai_enabled') ?: '0';
        $ai_provider        = get_option('mailbox_ai_provider') ?: 'gemini';
        $ai_api_key         = get_option('mailbox_ai_api_key') ?: '';
        $ai_model           = get_option('mailbox_ai_model') ?: 'gemini-1.5-flash';
        $ai_company_context = get_option('mailbox_ai_company_context');
        if (empty($ai_company_context)) {
            $ai_company_context = 'Q4I LTD is a professional international enterprise. Maintain high standards of professionalism, clarity, courtesy, and commercial acumen in all business communications.';
        }
        ?>
        <div class="panel panel-info" style="border-left: 4px solid #03a9f4; margin-top: 25px; margin-bottom: 25px;">
            <div class="panel-heading" style="background-color: #f7fafc; padding: 15px;">
                <h4 class="panel-title" style="font-weight: 600; color: #0288d1;">
                    <i class="fa fa-magic"></i> <?php echo _l('mailbox_ai_settings'); ?>
                </h4>
                <p class="text-muted mb-0" style="margin-top: 5px;"><?php echo _l('mailbox_ai_settings_description'); ?></p>
            </div>
            <div class="panel-body" style="padding: 20px;">
                <div class="form-group">
                    <label for="mailbox_ai_enabled" class="control-label clearfix">
                        <?php echo _l('mailbox_ai_enabled'); ?>
                    </label>
                    <p class="text-muted"><?php echo _l('mailbox_ai_enabled_description'); ?></p>
                    <div class="radio radio-primary radio-inline">
                        <input type="radio" id="y_opt_1_mailbox_ai_enabled" name="settings[mailbox_ai_enabled]" value="1" <?php if ('1' == $ai_enabled) { echo ' checked'; } ?>>
                        <label for="y_opt_1_mailbox_ai_enabled"><?php echo _l('settings_yes'); ?></label>
                    </div>
                    <div class="radio radio-primary radio-inline">
                        <input type="radio" id="y_opt_2_mailbox_ai_enabled" name="settings[mailbox_ai_enabled]" value="0" <?php if ('0' == $ai_enabled) { echo ' checked'; } ?>>
                        <label for="y_opt_2_mailbox_ai_enabled"><?php echo _l('settings_no'); ?></label>
                    </div>
                </div>
                <hr style="margin: 15px 0;" />

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="mailbox_ai_provider" class="control-label"><?php echo _l('mailbox_ai_provider'); ?></label>
                            <select name="settings[mailbox_ai_provider]" id="mailbox_ai_provider" class="form-control selectpicker">
                                <option value="gemini" <?php if ('gemini' === $ai_provider) echo 'selected'; ?>>Google Gemini (Recommended - Cost-efficient & Fast)</option>
                                <option value="openai" <?php if ('openai' === $ai_provider) echo 'selected'; ?>>OpenAI (ChatGPT)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="mailbox_ai_model" class="control-label"><?php echo _l('mailbox_ai_model'); ?></label>
                            <input type="text" id="mailbox_ai_model" name="settings[mailbox_ai_model]" class="form-control" value="<?php echo htmlspecialchars($ai_model); ?>" placeholder="e.g. gemini-1.5-flash, gemini-2.0-flash, gpt-4o-mini">
                            <small class="text-muted">For Gemini: <code>gemini-1.5-flash</code>, <code>gemini-2.0-flash</code>. For OpenAI: <code>gpt-4o-mini</code>, <code>gpt-4o</code>.</small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="mailbox_ai_api_key" class="control-label"><?php echo _l('mailbox_ai_api_key'); ?></label>
                            <div class="input-group">
                                <input type="password" id="mailbox_ai_api_key" name="settings[mailbox_ai_api_key]" class="form-control" value="<?php echo htmlspecialchars($ai_api_key); ?>" autocomplete="new-password" placeholder="Enter API Key (Google AI Studio or OpenAI API Key)">
                                <span class="input-group-btn">
                                    <button class="btn btn-default" type="button" onclick="var f=document.getElementById('mailbox_ai_api_key'); f.type = f.type==='password'?'text':'password'; this.querySelector('i').classList.toggle('fa-eye'); this.querySelector('i').classList.toggle('fa-eye-slash');">
                                        <i class="fa fa-eye"></i>
                                    </button>
                                    <button class="btn btn-info" type="button" id="btn-test-ai-connection" onclick="mailboxTestAiConnection();">
                                        <i class="fa fa-plug"></i> <?php echo _l('mailbox_ai_test_connection'); ?>
                                    </button>
                                </span>
                            </div>
                            <span id="ai-test-connection-result" style="display: block; margin-top: 8px; font-weight: 500;"></span>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="mailbox_ai_company_context" class="control-label"><?php echo _l('mailbox_ai_company_context'); ?></label>
                            <textarea id="mailbox_ai_company_context" name="settings[mailbox_ai_company_context]" class="form-control" rows="3"><?php echo htmlspecialchars($ai_company_context); ?></textarea>
                            <small class="text-muted"><?php echo _l('mailbox_ai_company_context_help'); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
        function mailboxTestAiConnection() {
            var btn = $('#btn-test-ai-connection');
            var resultSpan = $('#ai-test-connection-result');
            var provider = $('#mailbox_ai_provider').val();
            var apiKey = $('#mailbox_ai_api_key').val();
            var model = $('#mailbox_ai_model').val();

            if (!apiKey) {
                resultSpan.html('<span class="text-danger"><i class="fa fa-times-circle"></i> Please enter an API key first.</span>');
                return;
            }

            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Testing...');
            resultSpan.html('<span class="text-muted"><i class="fa fa-spinner fa-spin"></i> Connecting to ' + provider.toUpperCase() + '...</span>');

            $.post(admin_url + 'mailbox/ai_test_connection', {
                provider: provider,
                api_key: apiKey,
                model: model
            }, function(res) {
                btn.prop('disabled', false).html('<i class="fa fa-plug"></i> <?php echo _l("mailbox_ai_test_connection"); ?>');
                try {
                    var data = typeof res === 'object' ? res : JSON.parse(res);
                    if (data.success) {
                        resultSpan.html('<span class="text-success"><i class="fa fa-check-circle"></i> ' + data.message + '</span>');
                    } else {
                        resultSpan.html('<span class="text-danger"><i class="fa fa-times-circle"></i> ' + data.message + '</span>');
                    }
                } catch(e) {
                    resultSpan.html('<span class="text-danger"><i class="fa fa-times-circle"></i> Invalid server response.</span>');
                }
            }).fail(function() {
                btn.prop('disabled', false).html('<i class="fa fa-plug"></i> <?php echo _l("mailbox_ai_test_connection"); ?>');
                resultSpan.html('<span class="text-danger"><i class="fa fa-times-circle"></i> Request failed. Please check network/server logs.</span>');
            });
        }
        </script>
        <hr/>

        <!-- Q4I LTD Corporate Branding & Signature Defaults -->
        <?php
        $q4i_company_name   = get_option('mailbox_q4i_company_name') ?: 'Q4I LTD';
        $q4i_website        = get_option('mailbox_q4i_website') ?: 'https://www.q4iltd.com';
        $q4i_office_phone   = get_option('mailbox_q4i_office_phone') ?: '+44 (0) 20 8000 0000';
        $default_q4i_logo   = 'https://crm.q4iltd.com/modules/si_custom_theme/assets/images/q4i_logo_color.png';
        $q4i_company_logo   = get_option('mailbox_q4i_company_logo') ?: $default_q4i_logo;
        $default_q4i_banner = module_dir_url('mailbox', 'assets/images/q4i_services_banner.gif');
        $q4i_banner_gif     = get_option('mailbox_q4i_banner_gif') ?: $default_q4i_banner;
        $q4i_banner_url     = get_option('mailbox_q4i_banner_url') ?: $q4i_website;
        $q4i_disclaimer     = get_option('mailbox_q4i_disclaimer');
        if (empty($q4i_disclaimer)) {
            $q4i_disclaimer = 'CONFIDENTIALITY NOTICE: This transmission is intended only for the use of the addressee and may contain confidential or legally privileged information. If you are not the intended recipient, any disclosure, copying, distribution or use of the contents is strictly prohibited. If you have received this transmission in error, please immediately notify the sender and delete this message from your system. Q4I LTD accepts no liability for any damage caused by viruses transmitted by this email.';
        }
        ?>
        <div class="panel panel-default" style="border-left: 4px solid #0077b6; margin-top: 25px; margin-bottom: 25px;">
            <div class="panel-heading" style="background-color: #f7fafc; padding: 15px;">
                <h4 class="panel-title" style="font-weight: 600; color: #0077b6;">
                    <i class="fa fa-building"></i> Q4I LTD Corporate Branding & Signature Defaults
                </h4>
                <p class="text-muted mb-0" style="margin-top: 5px;">Manage company-wide default details used in the staff Corporate Signature Builder, promotional GIF banner, and dynamic email templates.</p>
            </div>
            <div class="panel-body" style="padding: 20px;">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="mailbox_q4i_company_name" class="control-label">Company Legal Name</label>
                            <input type="text" id="mailbox_q4i_company_name" name="settings[mailbox_q4i_company_name]" class="form-control" value="<?php echo htmlspecialchars($q4i_company_name); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="mailbox_q4i_website" class="control-label">Corporate Website</label>
                            <input type="text" id="mailbox_q4i_website" name="settings[mailbox_q4i_website]" class="form-control" value="<?php echo htmlspecialchars($q4i_website); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="mailbox_q4i_office_phone" class="control-label">Head Office Contact Number</label>
                            <input type="text" id="mailbox_q4i_office_phone" name="settings[mailbox_q4i_office_phone]" class="form-control" value="<?php echo htmlspecialchars($q4i_office_phone); ?>">
                        </div>
                    </div>
                </div>

                <div class="row" style="margin-top: 10px;">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="mailbox_q4i_company_logo" class="control-label">Corporate Logo URL</label>
                            <input type="text" id="mailbox_q4i_company_logo" name="settings[mailbox_q4i_company_logo]" class="form-control" value="<?php echo htmlspecialchars($q4i_company_logo); ?>" oninput="document.getElementById('q4i-logo-preview').src=this.value;">
                            <small class="text-muted">Displays in the signature header alongside staff name and designation. Defaults to module logo asset.</small>
                            <div style="margin-top: 8px; padding: 8px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 4px; display: inline-block;">
                                <img id="q4i-logo-preview" src="<?php echo htmlspecialchars($q4i_company_logo); ?>" alt="Logo Preview" style="max-height: 48px; max-width: 180px; display: block;" onerror="this.style.display='none';" onload="this.style.display='block';">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="mailbox_q4i_banner_url" class="control-label">Promotional Banner Destination Link</label>
                            <input type="text" id="mailbox_q4i_banner_url" name="settings[mailbox_q4i_banner_url]" class="form-control" value="<?php echo htmlspecialchars($q4i_banner_url); ?>">
                            <small class="text-muted">Webpage URL opened when clients click on the promotional services GIF banner.</small>
                        </div>
                    </div>
                </div>

                <div class="row" style="margin-top: 5px;">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="mailbox_q4i_banner_gif" class="control-label">Products & Services Promotional Banner GIF URL</label>
                            <input type="text" id="mailbox_q4i_banner_gif" name="settings[mailbox_q4i_banner_gif]" class="form-control" value="<?php echo htmlspecialchars($q4i_banner_gif); ?>" oninput="document.getElementById('q4i-banner-preview').src=this.value;">
                            <small class="text-muted">Animated or static GIF advertising products and services. Spans full width (580px) immediately before the confidentiality notice.</small>
                            <div style="margin-top: 8px; padding: 8px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 4px; max-width: 596px;">
                                <img id="q4i-banner-preview" src="<?php echo htmlspecialchars($q4i_banner_gif); ?>" alt="Banner Preview" style="max-width: 580px; width: 100%; height: auto; display: block; border-radius: 4px;" onerror="this.style.display='none';" onload="this.style.display='block';">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row" style="margin-top: 5px;">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="mailbox_q4i_disclaimer" class="control-label">Standard Legal & Confidentiality Disclaimer</label>
                            <textarea id="mailbox_q4i_disclaimer" name="settings[mailbox_q4i_disclaimer]" class="form-control" rows="3"><?php echo htmlspecialchars($q4i_disclaimer); ?></textarea>
                            <small class="text-muted">This disclaimer is appended to the bottom of all staff email signatures generated via the Q4I Corporate Signature Builder.</small>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info" style="margin-top: 15px; margin-bottom: 0; background-color: #f0f9ff; border-color: #b9e6fe; color: #026aa7;">
                    <i class="fa fa-info-circle"></i> <strong>Email Templates:</strong> You can manage and edit the preloaded business templates (Service Inquiries, Quotation Follow-ups, Kick-off, Reports, Invoices) in the <a href="<?php echo admin_url('mailbox/email_templates'); ?>" target="_blank" class="alert-link" style="text-decoration: underline;"><strong>Mailbox Email Templates Manager</strong></a>.
                </div>
            </div>
        </div>
        <hr/>
        
        <h4><i class="fa fa-clock"></i> <?php echo _l('mailbox_cron_job_required'); ?></h4>
        <div class="alert alert-warning">
            <p><strong><i class="fa fa-exclamation-triangle"></i> IMPORTANT:</strong> <?php echo _l('mailbox_cron_job_description'); ?></p>
            <p class="mtop15"><strong>Cron Command:</strong></p>
            <pre style="background: #f5f5f5; padding: 10px; border-radius: 4px; margin-bottom: 15px;"><code>*/5 * * * * php <?php echo FCPATH; ?>index.php cron/index</code></pre>
            <p class="text-muted"><small>This command should run every 5 minutes. Adjust the frequency based on your needs.</small></p>
            <div style="margin-top: 15px;">
                <a href="<?php echo admin_url('settings?group=cronjob'); ?>" class="btn btn-info">
                    <i class="fa fa-cog"></i> <?php echo _l('mailbox_cronjob_settings'); ?>
                </a>
                <button type="button" class="btn btn-primary" id="btn_manual_sync_settings" onclick="runSettingsManualSync(this);" style="margin-left: 10px;">
                    <i class="fa fa-refresh"></i> <?php echo _l('mailbox_run_manual_sync'); ?>
                </button>
            </div>
        </div>
    </div>
</div>
</div>

<script>
function runSettingsManualSync(btn) {
    var $btn = $(btn);
    var origHtml = $btn.html();
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Syncing emails...');
    $.get(admin_url + 'mailbox/manual_sync', function(response) {
        try {
            if (typeof response === 'string') {
                response = JSON.parse(response);
            }
            if (response.success) {
                alert_float('success', response.message);
            } else {
                alert_float('danger', response.message || 'Sync failed.');
            }
        } catch(e) {
            alert_float('success', 'Email sync completed.');
        }
    }).fail(function(xhr) {
        var msg = 'Failed to connect to email sync endpoint.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
            msg = xhr.responseJSON.message;
        } else if (xhr.responseText) {
            try {
                var parsed = JSON.parse(xhr.responseText);
                if (parsed.message) { msg = parsed.message; }
            } catch(e) {}
        }
        alert_float('danger', msg);
    }).always(function() {
        $btn.prop('disabled', false).html(origHtml);
    });
}
</script>