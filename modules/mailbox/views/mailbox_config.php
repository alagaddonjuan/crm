<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>
<div id="wrapper" class="mailbox-module-page">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin"><?php echo _l('mailbox_config'); ?></h4>
                        <hr class="hr-panel-heading" />
                        
<?php echo form_open_multipart(admin_url('mailbox/config'), ['id'=>'mailbox-config-form']); ?>

<!-- SECTION 1: Email & Authentication Method -->
<div class="row">
    <div class="col-md-12">
        <h4 class="bold"><i class="fa fa-user"></i> <?php echo _l('staff_add_edit_email'); ?> & <?php echo _l('mailbox_auth_method'); ?></h4>
        <p class="text-muted"><?php echo _l('mailbox_user_pass_instructions'); ?></p>
    </div>
    <div class="col-md-6">
        <?php $value = (isset($member) ? $member->email : ''); ?>
        <?php echo render_input('email', 'staff_add_edit_email', $value, 'email', ['autocomplete'=>'off', 'readonly'=>'readonly']); ?>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="auth_method" class="control-label"><?php echo _l('mailbox_auth_method'); ?></label>
            <?php 
            $auth_method = isset($member) && isset($member->auth_method) ? $member->auth_method : 'password';
            ?>
            <select name="auth_method" id="auth_method" class="selectpicker" data-width="100%" onchange="toggleAuthMethod()">
                <option value="password" <?php echo $auth_method == 'password' ? 'selected' : ''; ?>><?php echo _l('mailbox_auth_password'); ?></option>
                <option value="oauth2" <?php echo $auth_method == 'oauth2' ? 'selected' : ''; ?>><?php echo _l('mailbox_auth_oauth2'); ?></option>
            </select>
        </div>
    </div>
</div>

<!-- SECTION 2A: Password Authentication Settings -->
<div id="password_auth_section" style="<?php echo $auth_method == 'oauth2' ? 'display:none;' : ''; ?>">
    <hr style="margin: 30px 0;">
    <div class="row">
        <div class="col-md-12">
            <h4 class="bold"><i class="fa fa-lock"></i> <?php echo _l('mailbox_email_password'); ?></h4>
        </div>
        <div class="col-md-6">
            <label for="mail_password" class="control-label"><?php echo _l('mailbox_email_password'); ?></label>
            <div class="input-group">
                <input type="password" class="form-control password" name="mail_password" value="" autocomplete="new-password" placeholder="<?php echo isset($member->mail_password) && !empty($member->mail_password) ? _l('mailbox_leave_blank_keep_password') : _l('mailbox_enter_password'); ?>">
                <span class="input-group-addon">
                    <a href="#mail_password" class="show_password" onclick="showPassword('mail_password'); return false;"><i class="fa-solid fa-eye"></i></a>
                </span>
            </div>
            <?php if (isset($member->mail_password) && !empty($member->mail_password)): ?>
                <small class="text-muted"><i class="fa fa-check-circle text-success"></i> <?php echo _l('mailbox_password_saved'); ?></small>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- IMAP Server Configuration -->
    <hr style="margin: 30px 0;">
    <div class="row">
        <div class="col-md-12">
            <h4 class="bold"><i class="fa fa-server"></i> <?php echo _l('mailbox_imap_configuration'); ?></h4>
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> 
                <?php echo _l('mailbox_imap_config_instructions'); ?>
            </div>
        </div>
        <div class="col-md-6">
            <?php 
            $imap_server_value = isset($member->imap_server) && !empty($member->imap_server) ? $member->imap_server : get_option('mailbox_imap_server'); 
            echo render_input('imap_server', 'mailbox_imap_server', $imap_server_value, 'text', [
                'placeholder' => 'imap.gmail.com, outlook.office365.com, mail.company.com'
            ]); 
            ?>
        </div>
        <div class="col-md-3">
            <?php 
            $imap_port_value = isset($member->imap_port) && !empty($member->imap_port) ? $member->imap_port : (get_option('mailbox_encryption') == 'ssl' ? 993 : 143); 
            echo render_input('imap_port', 'mailbox_imap_port', $imap_port_value, 'number', [
                'min' => 1,
                'max' => 65535
            ]); 
            ?>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="imap_encryption" class="control-label"><?php echo _l('mailbox_encryption'); ?></label>
                <?php 
                $imap_encryption_value = isset($member->imap_encryption) && !empty($member->imap_encryption) ? $member->imap_encryption : get_option('mailbox_encryption');
                ?>
                <select name="imap_encryption" id="imap_encryption" class="selectpicker" data-width="100%">
                    <option value="ssl" <?php echo $imap_encryption_value == 'ssl' ? 'selected' : ''; ?>>SSL (Port 993)</option>
                    <option value="tls" <?php echo $imap_encryption_value == 'tls' ? 'selected' : ''; ?>>TLS/STARTTLS (Port 143)</option>
                    <option value="none" <?php echo empty($imap_encryption_value) || $imap_encryption_value == 'none' ? 'selected' : ''; ?>>None (Port 143)</option>
                </select>
            </div>
        </div>
        <div class="col-md-12">
            <p class="text-muted">
                <small>
                    <strong><?php echo _l('mailbox_common_imap_servers'); ?>:</strong><br>
                    • Gmail: <code>imap.gmail.com:993</code> (SSL)<br>
                    • Outlook/Office365: <code>outlook.office365.com:993</code> (SSL)<br>
                    • Yahoo: <code>imap.mail.yahoo.com:993</code> (SSL)
                </small>
            </p>
            <div style="margin-top: 12px;">
                <button type="button" class="btn btn-info" id="btn-test-imap-section" onclick="testImapConnection()">
                    <i class="fa fa-plug"></i> Test IMAP Connection
                </button>
            </div>
        </div>
    </div>
    
    <!-- SMTP Server Configuration (for sending emails) -->
    <hr style="margin: 30px 0;">
    <div class="row">
        <div class="col-md-12">
            <h4 class="bold"><i class="fa fa-paper-plane"></i> <?php echo _l('mailbox_smtp_configuration'); ?></h4>
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> 
                <?php echo _l('mailbox_smtp_config_instructions'); ?>
            </div>
        </div>
        <div class="col-md-6">
            <?php 
            $smtp_host_value = isset($member->smtp_host) && !empty($member->smtp_host) ? $member->smtp_host : ''; 
            echo render_input('smtp_host', 'mailbox_smtp_server', $smtp_host_value, 'text', [
                'placeholder' => 'smtp.gmail.com, smtp.office365.com, mail.company.com'
            ]); 
            ?>
        </div>
        <div class="col-md-3">
            <?php 
            $smtp_port_value = isset($member->smtp_port) && !empty($member->smtp_port) ? $member->smtp_port : 587; 
            echo render_input('smtp_port', 'mailbox_smtp_port', $smtp_port_value, 'number', [
                'min' => 1,
                'max' => 65535
            ]); 
            ?>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="smtp_encryption" class="control-label"><?php echo _l('mailbox_encryption'); ?></label>
                <?php 
                $smtp_encryption_value = isset($member->smtp_encryption) && !empty($member->smtp_encryption) ? $member->smtp_encryption : 'tls';
                ?>
                <select name="smtp_encryption" id="smtp_encryption" class="selectpicker" data-width="100%">
                    <option value="none" <?php echo empty($smtp_encryption_value) || $smtp_encryption_value == 'none' ? 'selected' : ''; ?>>None (Port 587 / 25)</option>
                    <option value="tls" <?php echo $smtp_encryption_value == 'tls' ? 'selected' : ''; ?>>TLS/STARTTLS (Port 587)</option>
                    <option value="ssl" <?php echo $smtp_encryption_value == 'ssl' ? 'selected' : ''; ?>>SSL (Port 465)</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <?php 
            $smtp_username_value = isset($member->smtp_username) && !empty($member->smtp_username) ? $member->smtp_username : ''; 
            echo render_input('smtp_username', 'mailbox_smtp_username', $smtp_username_value, 'text', [
                'placeholder' => 'your.email@example.com'
            ]); 
            ?>
        </div>
        <div class="col-md-6">
            <?php 
            $smtp_password_placeholder = isset($member->smtp_password) && !empty($member->smtp_password) ? _l('mailbox_leave_blank_keep_password') : '••••••••••';
            echo render_input('smtp_password', 'mailbox_smtp_password', '', 'password', [
                'placeholder' => $smtp_password_placeholder
            ]); 
            ?>
            <?php if (isset($member->smtp_password) && !empty($member->smtp_password)): ?>
                <small class="text-muted"><i class="fa fa-check-circle text-success"></i> <?php echo _l('mailbox_password_saved'); ?></small>
            <?php endif; ?>
        </div>
        <div class="col-md-12">
            <p class="text-muted">
                <small>
                    <strong><?php echo _l('mailbox_common_smtp_servers'); ?>:</strong><br>
                    • Gmail: <code>smtp.gmail.com:587</code> (TLS)<br>
                    • Outlook/Office365: <code>smtp.office365.com:587</code> (TLS)<br>
                    • Yahoo: <code>smtp.mail.yahoo.com:465</code> (SSL)
                </small>
            </p>
            <div style="margin-top: 12px;">
                <button type="button" class="btn btn-info" id="btn-test-smtp-section" onclick="testSmtpConnection()">
                    <i class="fa fa-paper-plane"></i> Test SMTP Connection & Send Test Email
                </button>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 2B: OAuth Authentication Settings -->
<div id="oauth_auth_section" style="<?php echo $auth_method == 'password' ? 'display:none;' : ''; ?>">
    <?php if (isset($member) && isset($member->oauth_provider) && !empty($member->oauth_provider)): ?>
        <!-- OAuth Connected -->
        <hr style="margin: 30px 0;">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-success" style="display: flex; align-items: center; justify-content: space-between;">
                    <span>
                        <i class="fa-solid fa-check-circle"></i> 
                        <?php echo _l('mailbox_oauth_connected', ucfirst($member->oauth_provider)); ?>
                    </span>
                    <button type="button" class="btn btn-sm btn-danger" onclick="disconnectOAuth()">
                        <i class="fa fa-unlink"></i> <?php echo _l('mailbox_oauth_disconnect'); ?>
                    </button>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- OAuth Not Connected - Show Credentials Form -->
        <hr style="margin: 30px 0;">
        
        <?php 
        // Check if credentials are already saved (but not connected yet)
        $has_saved_credentials = !empty($member->oauth_client_id) && !empty($member->oauth_client_secret);
        ?>
        
        <?php if ($has_saved_credentials): ?>
            <!-- Credentials are saved, show Connect button -->
            <div class="row">
                <div class="col-md-12">
                    <div class="alert alert-success">
                        <i class="fa fa-check-circle"></i> 
                        <strong>OAuth credentials saved!</strong> Click the button below to connect your email account.
                    </div>
                    <a href="<?php echo admin_url('mailbox/oauth/authorize?provider=gmail'); ?>" class="btn btn-lg btn-success">
                        <i class="fa-brands fa-google"></i> Connect Gmail
                    </a>
                    <a href="<?php echo admin_url('mailbox/oauth/authorize?provider=outlook'); ?>" class="btn btn-lg btn-primary">
                        <i class="fa-brands fa-microsoft"></i> Connect Outlook
                    </a>
                    <hr style="margin: 20px 0;">
                    <p class="text-muted"><small>Or update your credentials below:</small></p>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-12">
                <h4 class="bold"><i class="fa fa-key"></i> <?php echo _l('mailbox_oauth_credentials'); ?></h4>
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> 
                    <?php echo _l('mailbox_oauth_credentials_instructions'); ?>
                </div>
            </div>
        </div>
        
        <!-- Provider Selection -->
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="oauth_provider_select" class="control-label">Select OAuth Provider</label>
                    <select id="oauth_provider_select" name="oauth_provider_selected" class="selectpicker" data-width="100%" onchange="toggleOAuthProvider()">
                        <option value="">-- Select Your Email Provider --</option>
                        <option value="gmail"><i class="fa-brands fa-google"></i> Gmail (Personal & Workspace accounts)</option>
                        <option value="outlook"><i class="fa-brands fa-microsoft"></i> Outlook (Microsoft 365)</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- OAuth Setup Instructions -->
        <div id="oauth_instructions" class="row" style="display:none; margin-top: 20px;">
            <div class="col-md-12">
                <div class="alert alert-warning">
                    <h4 style="margin-top: 0;"><i class="fa fa-graduation-cap"></i> Quick Start Guide</h4>
                    <p>You need to create an OAuth application to use this authentication method. Follow the provider-specific instructions below.</p>
                    <p><strong>After setup:</strong></p>
                    <ol>
                        <li>Save your credentials below</li>
                        <li>Click the "Connect [Provider]" button that will appear</li>
                        <li>Authorize access to your email</li>
                    </ol>
                </div>
            </div>
        </div>
        
        <!-- Gmail OAuth Credentials -->
        <div id="gmail_oauth_section" style="display:none;">
            <div class="row">
                <div class="col-md-12">
                    <h5 class="bold"><i class="fa-brands fa-google"></i> Gmail OAuth Credentials</h5>
                </div>
                <div class="col-md-6">
                    <?php 
                    // Pre-fill with saved credentials if they exist (and not already connected)
                    $saved_client_id = '';
                    if (isset($member->oauth_client_id) && !empty($member->oauth_client_id) && empty($member->oauth_provider)) {
                        $saved_client_id = decrypt_mail_password($member->oauth_client_id);
                    }
                    echo render_input('oauth_client_id', 'mailbox_gmail_client_id', $saved_client_id, 'text', ['placeholder' => 'Your Google Cloud Client ID']); 
                    ?>
                </div>
                <div class="col-md-6">
                    <?php 
                    $saved_client_secret = '';
                    if (isset($member->oauth_client_secret) && !empty($member->oauth_client_secret) && empty($member->oauth_provider)) {
                        $saved_client_secret = decrypt_mail_password($member->oauth_client_secret);
                    }
                    echo render_input('oauth_client_secret', 'mailbox_gmail_client_secret', $saved_client_secret, 'password', ['placeholder' => 'Your Google Cloud Client Secret']); 
                    ?>
                </div>
                <div class="col-md-12">
                    <div class="alert alert-warning">
                        <strong><i class="fa fa-exclamation-triangle"></i> IMPORTANT: Token Expiry for Unverified Apps</strong>
                        <p style="margin-top: 10px;">
                            <strong>Google's Limitation (Not Ours):</strong> If your OAuth app is in <strong>"Testing" mode</strong> (not published/verified), 
                            <strong>refresh tokens expire after 7 days</strong>. This is a Google Cloud Platform policy, not a limitation of this mailbox module.
                        </p>
                        <p><strong>Solutions:</strong></p>
                        <ul style="margin-bottom: 0;">
                            <li><strong>Free Personal Use:</strong> Add your email to "Test users" in OAuth consent screen. You'll need to re-authenticate every 7 days.</li>
                            <li><strong>Production/Verified App:</strong> Complete Google's app verification process. Tokens won't expire (recommended for business use).</li>
                            <li><strong>Paid Google Workspace:</strong> Workspace admins can mark the app as "Internal" - no expiry for organization users.</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-info">
                        <strong><i class="fa fa-info-circle"></i> Gmail OAuth Setup:</strong>
                        <ol style="margin-top: 10px; margin-bottom: 0;">
                            <li>Go to <a href="https://console.cloud.google.com/apis/credentials" target="_blank"><strong>Google Cloud Console - Credentials</strong></a></li>
                            <li>Create a new project or select existing one</li>
                            <li>Click <strong>"Create Credentials"</strong> → <strong>"OAuth client ID"</strong></li>
                            <li>Application type: <strong>Web application</strong></li>
                            <li>Add redirect URI: <code><?php echo admin_url('mailbox/oauth/callback?provider=gmail'); ?></code></li>
                            <li>Copy the Client ID and Secret to the fields above</li>
                            <li>Enable <strong>Gmail API</strong> in <a href="https://console.cloud.google.com/apis/library/gmail.googleapis.com" target="_blank">API Library</a></li>
                            <li><strong>Important:</strong> Go to <strong>"OAuth consent screen"</strong>:
                                <ul>
                                    <li><strong>Personal/Free:</strong> Set to "Testing" and add your email to "Test users"</li>
                                    <li><strong>Business:</strong> Publish the app or set as "Internal" (Workspace only)</li>
                                </ul>
                            </li>
                            <li><strong>Save</strong> this config page</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Outlook OAuth Credentials -->
        <div id="outlook_oauth_section" style="display:none;">
            <div class="row">
                <div class="col-md-12">
                    <h5 class="bold"><i class="fa-brands fa-microsoft"></i> Outlook OAuth Credentials</h5>
                </div>
                <div class="col-md-6">
                    <?php 
                    // Pre-fill with saved credentials if they exist (and not already connected)
                    $saved_client_id = '';
                    if (isset($member->oauth_client_id) && !empty($member->oauth_client_id) && empty($member->oauth_provider)) {
                        $saved_client_id = decrypt_mail_password($member->oauth_client_id);
                    }
                    echo render_input('oauth_client_id', 'mailbox_outlook_client_id', $saved_client_id, 'text', ['placeholder' => 'Your Azure Application (Client) ID']); 
                    ?>
                </div>
                <div class="col-md-6">
                    <?php 
                    $saved_client_secret = '';
                    if (isset($member->oauth_client_secret) && !empty($member->oauth_client_secret) && empty($member->oauth_provider)) {
                        $saved_client_secret = decrypt_mail_password($member->oauth_client_secret);
                    }
                    echo render_input('oauth_client_secret', 'mailbox_outlook_client_secret', $saved_client_secret, 'password', ['placeholder' => 'Your Azure Client Secret Value']); 
                    ?>
                </div>
                <div class="col-md-6">
                    <?php 
                    $saved_tenant_id = 'common';
                    if (isset($member->oauth_tenant_id) && !empty($member->oauth_tenant_id)) {
                        $saved_tenant_id = $member->oauth_tenant_id;
                    }
                    echo render_input('oauth_tenant_id', 'mailbox_outlook_tenant_id', $saved_tenant_id, 'text', ['placeholder' => 'common (or your Tenant ID)']); 
                    ?>
                </div>
                <div class="col-md-12">
                    <div class="alert alert-warning">
                        <strong><i class="fa fa-exclamation-triangle"></i> Azure AD Tenant Required:</strong>
                        <p style="margin-top: 10px;">Personal Microsoft accounts (@hotmail.com, @outlook.com) cannot create app registrations. Get a FREE Azure account at <a href="https://azure.microsoft.com/free/" target="_blank">azure.microsoft.com/free</a></p>
                    </div>
                    
                    <div class="alert alert-info" style="background-color: #e8f4fd; border-color: #bee5eb;">
                        <strong><i class="fa fa-clock"></i> Microsoft OAuth Token Policy</strong>
                        <p style="margin-top: 10px;">
                            <strong>Good News:</strong> Microsoft refresh tokens are generally <strong>long-lived</strong> and don't have the same 7-day expiry issue as Google's testing apps.
                        </p>
                        <p><strong>Token Validity:</strong></p>
                        <ul style="margin-bottom: 0;">
                            <li><strong>Personal Accounts:</strong> Refresh tokens remain valid until explicitly revoked or after extended inactivity (90+ days)</li>
                            <li><strong>Microsoft 365 Business:</strong> Tokens are long-lived by default. Admin policies may enforce session timeouts.</li>
                            <li><strong>Conditional Access:</strong> If your organization uses Conditional Access policies, re-authentication may be required based on admin settings.</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-info">
                        <strong><i class="fa fa-info-circle"></i> Outlook OAuth Setup:</strong>
                        <ol style="margin-top: 10px; margin-bottom: 0;">
                            <li>Go to <a href="https://portal.azure.com/#view/Microsoft_AAD_RegisteredApps/ApplicationsListBlade" target="_blank"><strong>Azure Portal - App Registrations</strong></a></li>
                            <li>Click <strong>"New registration"</strong></li>
                            <li>Name: <code>Perfex Mailbox</code> | Account type: <strong>All directories + personal</strong></li>
                            <li>Add redirect URI (Web): <code><?php echo admin_url('mailbox/oauth/callback?provider=outlook'); ?></code></li>
                            <li>Copy the <strong>Application (client) ID</strong></li>
                            <li>Go to <strong>"Certificates & secrets"</strong> → Create secret → Copy the <strong>Value</strong></li>
                            <li>Go to <strong>"API permissions"</strong> → Add: <code>Mail.ReadWrite</code>, <code>Mail.Send</code>, <code>IMAP.AccessAsUser.All</code>, <code>offline_access</code></li>
                            <li><strong>Grant admin consent</strong> if available (ensures smooth operation)</li>
                            <li><strong>Save</strong> this config page</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- SECTION 3: Email Signature (Corporate Standard & Builder) -->
<hr style="margin: 30px 0;">
<div class="row">
    <div class="col-md-12">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 10px;">
            <h4 class="bold" style="margin: 0;"><i class="fa fa-pencil"></i> <?php echo _l('mailbox_email_signature'); ?></h4>
            <div class="btn-group">
                <button type="button" class="btn btn-info btn-sm" onclick="generateQ4iSignature();" style="background: linear-gradient(135deg, #0288d1, #005b9f); border: none; font-weight: 500;">
                    <i class="fa fa-magic"></i> Generate Q4I Corporate Signature
                </button>
                <button type="button" class="btn btn-default btn-sm" onclick="document.getElementById('mail_signature').value=''; updateSignaturePreview();">
                    <i class="fa fa-eraser"></i> Clear
                </button>
            </div>
        </div>
        <p class="text-muted"><small>Use the generator above to instantly create a standardized, responsive HTML email signature for Q4I LTD, or customize the HTML directly below.</small></p>

        <div class="form-group">
            <?php 
            $value = (isset($member) ? $member->mail_signature : '');
            if ($value === 'Sent from Perfex') {
                $value = '';
            }
            ?>
            <textarea id="mail_signature" name="mail_signature" class="form-control" rows="8" placeholder="Paste or edit HTML email signature here..."><?php echo htmlspecialchars($value); ?></textarea>
        </div>

        <!-- Live Preview Panel -->
        <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px; margin-top: 15px;">
            <div class="panel-heading" style="background: #f8fafc; padding: 10px 15px; font-weight: 600; font-size: 13px; color: #475569;">
                <i class="fa fa-eye"></i> Signature Live Preview
            </div>
            <div class="panel-body" id="signature-live-preview" style="background: #ffffff; padding: 20px; min-height: 80px; overflow-x: auto;">
                <?php echo !empty($value) ? $value : '<span class="text-muted" style="font-style: italic;">No signature set yet. Click "Generate Q4I Corporate Signature" above to generate one.</span>'; ?>
            </div>
        </div>
    </div>
</div>

<script>
function updateSignaturePreview() {
    var val = document.getElementById('mail_signature').value;
    var preview = document.getElementById('signature-live-preview');
    if (!val || val.trim() === '') {
        preview.innerHTML = '<span class="text-muted" style="font-style: italic;">No signature set yet. Click "Generate Q4I Corporate Signature" above to generate one.</span>';
    } else {
        preview.innerHTML = val;
    }
}

document.getElementById('mail_signature').addEventListener('input', updateSignaturePreview);

function generateQ4iSignature() {
    var staffName = <?php echo json_encode(isset($member) ? trim($member->firstname . ' ' . $member->lastname) : ''); ?>;
    var staffEmail = <?php echo json_encode(isset($member) ? trim($member->email) : ''); ?>;
    var staffPhone = <?php echo json_encode(isset($member) && !empty($member->phonenumber) ? trim($member->phonenumber) : ''); ?>;
    var companyName = <?php echo json_encode(get_option('mailbox_q4i_company_name') ?: 'Q4I LTD'); ?>;
    var companyWeb = <?php echo json_encode(get_option('mailbox_q4i_website') ?: 'https://www.q4iltd.com'); ?>;
    var companyPhone = <?php echo json_encode(get_option('mailbox_q4i_office_phone') ?: '+44 (0) 20 8000 0000'); ?>;
    var companyLogo = <?php echo json_encode(get_option('mailbox_q4i_company_logo') ?: 'https://crm.q4iltd.com/modules/si_custom_theme/assets/images/q4i_logo_color.png'); ?>;
    var bannerGif = <?php echo json_encode(get_option('mailbox_q4i_banner_gif') ?: module_dir_url('mailbox', 'assets/images/q4i_services_banner.gif')); ?>;
    var bannerUrl = <?php echo json_encode(get_option('mailbox_q4i_banner_url') ?: (get_option('mailbox_q4i_website') ?: 'https://www.q4iltd.com')); ?>;
    var disclaimer = <?php echo json_encode(get_option('mailbox_q4i_disclaimer') ?: 'CONFIDENTIALITY NOTICE: This transmission is intended only for the use of the addressee and may contain confidential or legally privileged information. If you are not the intended recipient, any disclosure, copying, distribution or use of the contents is strictly prohibited. If you have received this transmission in error, please immediately notify the sender and delete this message from your system. Q4I LTD accepts no liability for any damage caused by viruses transmitted by this email.'); ?>;

    var title = prompt("Enter your Job Title / Designation (e.g., Senior Quality Consultant, Technical Inspector, Operations Manager):", "Technical & Quality Specialist");
    if (title === null) return;

    if (!staffPhone) {
        staffPhone = prompt("Enter your Direct Contact Number (optional):", companyPhone) || companyPhone;
    }

    var cleanWeb = companyWeb.replace(/^https?:\/\//i, '');

    var signatureHtml = 
'<table cellpadding="0" cellspacing="0" border="0" style="font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.4; color: #333333; max-width: 580px; width: 100%; margin-top: 15px;">\n' +
'  <!-- Header: Corporate Logo with Staff Name & Designation beside it -->\n' +
'  <tr>\n' +
'    <td style="padding-bottom: 12px;">\n' +
'      <table cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">\n' +
'        <tr>\n' +
'          <td style="vertical-align: middle; padding-right: 15px;">\n' +
'            <a href="' + companyWeb + '" target="_blank" style="text-decoration: none; display: block;">\n' +
'              <img src="' + companyLogo + '" alt="' + companyName + '" width="93" height="50" style="height: 50px; width: auto; max-height: 50px; display: block; border: 0;" />\n' +
'            </a>\n' +
'          </td>\n' +
'          <td style="border-left: 2px solid #0077b6; padding-left: 15px; vertical-align: middle;">\n' +
'            <span style="font-size: 16px; font-weight: bold; color: #0d3b66; display: block; line-height: 1.2;">' + staffName + '</span>\n' +
'            <span style="font-size: 12.5px; color: #555555; font-style: italic; display: block; margin-top: 3px; line-height: 1.2;">' + title + '</span>\n' +
'          </td>\n' +
'        </tr>\n' +
'      </table>\n' +
'    </td>\n' +
'  </tr>\n' +
'  <!-- Contact Information Bar -->\n' +
'  <tr>\n' +
'    <td style="border-top: 2px solid #0077b6; padding-top: 10px; padding-bottom: 10px;">\n' +
'      <table cellpadding="0" cellspacing="0" border="0" style="font-size: 12px; color: #555555; width: 100%;">\n' +
'        <tr>\n' +
'          <td style="padding-right: 18px; vertical-align: top; width: 50%;">\n' +
'            <strong>Phone:</strong> <a href="tel:' + staffPhone + '" style="color: #0077b6; text-decoration: none;"><span style="color: #0077b6; text-decoration: none;">' + staffPhone + '</span></a><br>\n' +
'            <strong>Email:</strong> <a href="mailto:' + staffEmail + '" style="color: #0077b6; text-decoration: none;"><span style="color: #0077b6; text-decoration: none;">' + staffEmail + '</span></a>\n' +
'          </td>\n' +
'          <td style="border-left: 1px solid #e0e0e0; padding-left: 18px; vertical-align: top; width: 50%;">\n' +
'            <strong>Web:</strong> <a href="' + companyWeb + '" target="_blank" style="color: #0077b6; text-decoration: none;"><span style="color: #0077b6; text-decoration: none;">' + cleanWeb + '</span></a><br>\n' +
'            <strong>Office:</strong> <span style="color: #555555;">' + companyPhone + '</span>\n' +
'          </td>\n' +
'        </tr>\n' +
'      </table>\n' +
'    </td>\n' +
'  </tr>\n' +
'  <!-- Products & Services Promotional GIF Banner (Full width matching confidentiality notice) -->\n' +
'  <tr>\n' +
'    <td style="padding-top: 10px; padding-bottom: 12px; width: 100%;">\n' +
'      <a href="' + bannerUrl + '" target="_blank" style="text-decoration: none; display: block;">\n' +
'        <img src="' + bannerGif + '" alt="Our Products & Services - ' + companyName + '" width="580" style="width: 100%; max-width: 580px; height: auto; display: block; border: 0; border-radius: 4px;" />\n' +
'      </a>\n' +
'    </td>\n' +
'  </tr>\n' +
'  <!-- Confidentiality Notice -->\n' +
'  <tr>\n' +
'    <td style="padding-top: 8px; border-top: 1px dashed #dcdcdc; width: 100%;">\n' +
'      <span style="font-size: 10px; color: #888888; line-height: 1.35; display: block;">\n' +
'        ' + disclaimer + '\n' +
'      </span>\n' +
'    </td>\n' +
'  </tr>\n' +
'</table>';

    document.getElementById('mail_signature').value = signatureHtml;
    updateSignaturePreview();
}
</script>

<!-- SECTION 4: Personal Preferences (Always Visible) -->
<hr style="margin: 30px 0;">
<div class="row">
    <div class="col-md-12">
        <h4 class="bold"><i class="fa fa-cog"></i> <?php echo _l('mailbox_personal_preferences'); ?></h4>
    </div>
    
    <!-- Import Only Unread Emails -->
    <div class="col-md-6">
        <div class="form-group">
            <label for="only_loop_on_unseen_emails" class="control-label clearfix">
                <?php echo _l('mailbox_import_only_unread'); ?>
            </label>
            <p class="text-muted">
                <small>
                    <strong><?php echo _l('mailbox_import_only_unread_description'); ?></strong><br>
                    • <strong>Yes (Recommended):</strong> Only fetch unread emails. Prevents duplicates and reduces server load.<br>
                    • <strong>No:</strong> Import all emails (including read ones). Use this only for initial setup or migration.
                </small>
            </p>
            <?php 
            $only_unseen = isset($member->only_loop_on_unseen_emails) ? $member->only_loop_on_unseen_emails : '1';
            ?>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="only_unseen_yes" name="only_loop_on_unseen_emails" value="1" <?php echo $only_unseen == '1' ? 'checked' : ''; ?>>
                <label for="only_unseen_yes"><?php echo _l('settings_yes'); ?> (Recommended)</label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="only_unseen_no" name="only_loop_on_unseen_emails" value="0" <?php echo $only_unseen == '0' ? 'checked' : ''; ?>>
                <label for="only_unseen_no"><?php echo _l('settings_no'); ?> (Import All)</label>
            </div>
            <div class="alert alert-warning mtop10" style="padding: 8px 12px; font-size: 12px;">
                <i class="fa fa-info-circle"></i> <strong>Existing Emails Note:</strong> If your emails are already marked as read in webmail/cPanel, select <strong>No (Import All)</strong> or use the <strong>Import All Emails</strong> button below to pull them into your inbox.
            </div>
        </div>
    </div>
    
    <!-- Enable HTML Email Rendering -->
    <div class="col-md-6">
        <div class="form-group">
            <label for="enable_html" class="control-label clearfix">
                <?php echo _l('mailbox_enable_html_rendering'); ?>
            </label>
            <p class="text-muted">
                <small>
                    Display emails with HTML formatting, images, and styling. Disable to show plain text only.
                </small>
            </p>
            <?php 
            $enable_html = isset($member->enable_html) ? $member->enable_html : '1';
            ?>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="enable_html_yes" name="enable_html" value="1" <?php echo $enable_html == '1' ? 'checked' : ''; ?>>
                <label for="enable_html_yes"><?php echo _l('settings_yes'); ?></label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="enable_html_no" name="enable_html" value="0" <?php echo $enable_html == '0' ? 'checked' : ''; ?>>
                <label for="enable_html_no"><?php echo _l('settings_no'); ?> (Plain Text Only)</label>
            </div>
        </div>
    </div>
    
    <!-- Sync Read Status to IMAP Server -->
    <div class="col-md-6">
        <div class="form-group">
            <label for="sync_read_status_to_server" class="control-label clearfix">
                Sync Read Status to Email Server
            </label>
            <p class="text-muted">
                <small>
                    <strong>Mark emails as read on your email server when you read them in Perfex.</strong><br>
                    • <strong>Disabled (Default):</strong> Keeps your email unread on Gmail/Outlook when you read in Perfex. Faster performance.<br>
                    • <strong>Enabled:</strong> Marks as read on Gmail/Outlook too. Slower, but keeps all your devices in sync.
                </small>
            </p>
            <?php 
            $sync_read = isset($member->sync_read_status_to_server) ? $member->sync_read_status_to_server : '0';
            ?>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="sync_read_no" name="sync_read_status_to_server" value="0" <?php echo $sync_read == '0' ? 'checked' : ''; ?>>
                <label for="sync_read_no"><?php echo _l('settings_no'); ?> (Default - Faster)</label>
            </div>
            <div class="radio radio-primary radio-inline">
                <input type="radio" id="sync_read_yes" name="sync_read_status_to_server" value="1" <?php echo $sync_read == '1' ? 'checked' : ''; ?>>
                <label for="sync_read_yes"><?php echo _l('settings_yes'); ?> (Slower, Keeps Gmail/Outlook Synced)</label>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 5: IMAP Folder Mappings (Visible for ALL Auth Methods) -->
<div id="imap_folder_mappings_section">
    <hr style="margin: 30px 0;">
    <div class="row">
        <div class="col-md-12">
            <h4 class="bold"><i class="fa fa-folder"></i> <?php echo _l('mailbox_folder_mappings'); ?></h4>
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> 
                <?php echo _l('mailbox_folder_mappings_instructions'); ?>
            </div>
        </div>
        <div class="col-md-12">
            <?php 
            $folder_scan_value = isset($member->imap_folder_scan) && !empty($member->imap_folder_scan) ? $member->imap_folder_scan : 'INBOX'; 
            echo render_input('imap_folder_scan', 'leads_email_integration_folder', $folder_scan_value, 'text', [
                'placeholder' => 'INBOX'
            ]); 
            ?>
        </div>
        <div class="col-md-6">
            <?php 
            $sent_folder_value = isset($member->imap_sent_folder) && !empty($member->imap_sent_folder) ? $member->imap_sent_folder : ''; 
            echo render_input('imap_sent_folder', 'mailbox_imap_sent_folder', $sent_folder_value, 'text', [
                'placeholder' => 'Sent, Sent Items, INBOX/Sent'
            ]); 
            ?>
        </div>
        <div class="col-md-6">
            <?php 
            $draft_folder_value = isset($member->imap_draft_folder) && !empty($member->imap_draft_folder) ? $member->imap_draft_folder : ''; 
            echo render_input('imap_draft_folder', 'mailbox_imap_draft_folder', $draft_folder_value, 'text', [
                'placeholder' => 'Drafts, Draft, INBOX/Drafts'
            ]); 
            ?>
        </div>
        <div class="col-md-4">
            <?php 
            $trash_folder_value = isset($member->imap_trash_folder) && !empty($member->imap_trash_folder) ? $member->imap_trash_folder : ''; 
            echo render_input('imap_trash_folder', 'mailbox_imap_trash_folder', $trash_folder_value, 'text', [
                'placeholder' => 'Trash, Deleted Items'
            ]); 
            ?>
        </div>
        <div class="col-md-4">
            <?php 
            $spam_folder_value = isset($member->imap_spam_folder) && !empty($member->imap_spam_folder) ? $member->imap_spam_folder : ''; 
            echo render_input('imap_spam_folder', 'mailbox_imap_spam_folder', $spam_folder_value, 'text', [
                'placeholder' => 'Junk, Spam'
            ]); 
            ?>
        </div>
        <div class="col-md-4">
            <?php 
            $archive_folder_value = isset($member->imap_archive_folder) && !empty($member->imap_archive_folder) ? $member->imap_archive_folder : ''; 
            echo render_input('imap_archive_folder', 'mailbox_imap_archive_folder', $archive_folder_value, 'text', [
                'placeholder' => 'Archive'
            ]); 
            ?>
        </div>
    </div>
</div>

<!-- Save & Test Buttons -->
<div class="row">
    <div class="col-md-12">
        <hr style="margin: 30px 0;">
        <button type="submit" id="mailbox-config-submit" autocomplete="off" data-loading-text="<?php echo _l('wait_text'); ?>" class="btn btn-primary btn-lg">    
            <i class="fa fa-save"></i> <?php echo _l('save'); ?>
        </button>

        <button type="button" class="btn btn-info btn-lg" onclick="testImapConnection()" style="margin-left: 10px;">
            <i class="fa fa-plug"></i> Test IMAP Connection
        </button>

        <button type="button" class="btn btn-success btn-lg" onclick="testSmtpConnection()" style="margin-left: 10px;">
            <i class="fa fa-paper-plane"></i> Test SMTP Connection
        </button>

        <button type="button" class="btn btn-warning btn-lg" onclick="runImportAllFromConfig(this)" style="margin-left: 10px;" title="Import all existing emails from server into CRM inbox">
            <i class="fa fa-cloud-download"></i> Import All Emails
        </button>

        <button type="button" class="btn btn-lg" onclick="runSyncDiagnostics(this)" style="margin-left: 10px; background-color: #6366f1; color: #fff; border-color: #4f46e5;" title="Run step-by-step diagnostic test of email sync & import pipeline">
            <i class="fa fa-stethoscope"></i> Debug Sync & Import
        </button>
        
        <?php if (!empty($member->oauth_client_id) || !empty($member->oauth_client_secret)): ?>
            <button type="button" class="btn btn-danger btn-lg" onclick="clearOAuthCredentials()" style="margin-left: 10px;">
                <i class="fa fa-trash"></i> Clear OAuth Credentials
            </button>
        <?php endif; ?>
    </div>
</div>

<?php echo form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mailbox Diagnostics Modal -->
<div class="modal fade" id="mailboxTestModal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="mailboxTestModalTitle"><i class="fa fa-stethoscope"></i> Connection Diagnostics</h4>
            </div>
            <div class="modal-body">
                <div id="mailboxTestStatus" class="alert alert-info" style="font-weight: 500; font-size: 14px;">
                    <i class="fa fa-spinner fa-spin"></i> Initializing diagnostic test...
                </div>
                <div id="mailboxTestRecommendations" class="alert alert-warning" style="display:none; font-size: 13px;"></div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                    <label class="control-label bold" style="margin: 0;"><i class="fa fa-terminal"></i> Step-by-Step Diagnostic Log:</label>
                    <span id="diagnosticCopyFeedback" class="text-success" style="display:none; font-size: 12px;"><i class="fa fa-check"></i> Copied to clipboard!</span>
                </div>
                <pre id="mailboxTestLog" style="background: #111827; color: #4ade80; font-family: 'Consolas', 'Courier New', monospace; font-size: 12.5px; padding: 16px; border-radius: 6px; max-height: 420px; overflow-y: auto; white-space: pre-wrap; word-break: break-all; line-height: 1.5; border: 1px solid #374151;"></pre>
            </div>
            <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center;">
                <button type="button" class="btn btn-default" onclick="copyDiagnosticLog()">
                    <i class="fa fa-copy"></i> Copy Diagnostic Log
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>

<script>
function toggleAuthMethod() {
    var method = $('#auth_method').val();
    if (method === 'oauth2') {
        $('#password_auth_section').slideUp(300);
        $('#oauth_auth_section').slideDown(300);
    } else {
        $('#password_auth_section').slideDown(300);
        $('#oauth_auth_section').slideUp(300);
    }
}

function toggleOAuthProvider() {
    var provider = $('#oauth_provider_select').val();
    
    if (!provider) {
        $('#oauth_instructions, #gmail_oauth_section, #outlook_oauth_section').slideUp(300);
        // Disable all OAuth fields when no provider selected
        $('#gmail_oauth_section input, #outlook_oauth_section input').prop('disabled', true);
        return;
    }
    
    $('#oauth_instructions').slideDown(300);
    $('#gmail_oauth_section, #outlook_oauth_section').hide();
    
    if (provider === 'gmail') {
        // Enable Gmail fields, disable Outlook fields
        $('#gmail_oauth_section input').prop('disabled', false);
        $('#outlook_oauth_section input').prop('disabled', true);
        $('#gmail_oauth_section').slideDown(300);
    } else if (provider === 'outlook') {
        // Enable Outlook fields, disable Gmail fields
        $('#outlook_oauth_section input').prop('disabled', false);
        $('#gmail_oauth_section input').prop('disabled', true);
        $('#outlook_oauth_section').slideDown(300);
    }
}

// Auto-update port when encryption changes
$('#imap_encryption').on('change', function() {
    var encryption = $(this).val();
    var portField = $('input[name="imap_port"]');
    
    if (encryption === 'ssl' && (portField.val() == '' || portField.val() == '143')) {
        portField.val('993');
    } else if (encryption === 'tls' && (portField.val() == '' || portField.val() == '993')) {
        portField.val('143');
    }
});

function disconnectOAuth() {
    if (!confirm('Are you sure you want to disconnect your OAuth account?')) {
        return;
    }
    
    $.post('<?php echo admin_url('mailbox/oauth/disconnect'); ?>', function(response) {
        alert_float('success', 'OAuth account disconnected successfully');
        setTimeout(function() {
            window.location.reload();
        }, 500);
    }).fail(function() {
        alert_float('danger', 'Failed to disconnect OAuth account');
    });
}

function showPassword(inputName) {
    var input = $('input[name="' + inputName + '"]');
    var icon = $('a[href="#' + inputName + '"] i');
    
    if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        icon.removeClass('fa-eye').addClass('fa-eye-slash');
    } else {
        input.attr('type', 'password');
        icon.removeClass('fa-eye-slash').addClass('fa-eye');
    }
    return false;
}

function clearOAuthCredentials() {
    if (!confirm('Are you sure you want to clear your OAuth credentials? You will need to re-enter them to use OAuth authentication.')) {
        return;
    }
    
    $.post('<?php echo admin_url("mailbox/clear_oauth_credentials"); ?>', function(response) {
        alert_float('success', 'OAuth credentials cleared successfully');
        setTimeout(function() {
            window.location.reload();
        }, 500);
    }).fail(function() {
        alert_float('danger', 'Failed to clear OAuth credentials');
    });
}

// Fix form submission issue
$(document).ready(function() {
    var $form = $('#mailbox-config-form');
    var $submitBtn = $('#mailbox-config-submit');
    var isSubmitting = false;
    
    console.log('[MAILBOX] Form initialized');
    
    // Intercept form submit to add debugging
    $form.on('submit', function(e) {
        console.log('[MAILBOX] Form submit event triggered');
        console.log('[MAILBOX] Form action:', $form.attr('action'));
        console.log('[MAILBOX] Form method:', $form.attr('method'));
        
        if (isSubmitting) {
            console.log('[MAILBOX] Already submitting, preventing double submit');
            e.preventDefault();
            return false;
        }
        
        // Ensure only the visible OAuth section's fields are enabled
        var authMethod = $('#auth_method').val();
        if (authMethod === 'oauth2') {
            var selectedProvider = $('#oauth_provider_select').val();
            console.log('[MAILBOX] OAuth mode, selected provider:', selectedProvider);
            
            if (selectedProvider === 'gmail') {
                $('#gmail_oauth_section input').prop('disabled', false);
                $('#outlook_oauth_section input').prop('disabled', true);
                console.log('[MAILBOX] Gmail fields enabled, Outlook disabled');
            } else if (selectedProvider === 'outlook') {
                $('#outlook_oauth_section input').prop('disabled', false);
                $('#gmail_oauth_section input').prop('disabled', true);
                console.log('[MAILBOX] Outlook fields enabled, Gmail disabled');
            }
        }
        
        // Check form validity (HTML5 validation)
        if ($form[0].checkValidity && !$form[0].checkValidity()) {
            console.log('[MAILBOX] Form validation failed!');
            console.log('[MAILBOX] Invalid fields:', $form.find(':invalid').map(function() {
                return this.name + ' (' + this.validationMessage + ')';
            }).get());
            return true; // Let browser show validation messages
        }
        
        isSubmitting = true;
        
        // Disable button and show loading text
        $submitBtn.prop('disabled', true);
        var loadingText = $submitBtn.data('loading-text') || 'Please Wait...';
        $submitBtn.html('<i class="fa fa-spinner fa-spin"></i> ' + loadingText);
        
        console.log('[MAILBOX] Form is valid, submitting...');
        console.log('[MAILBOX] OAuth Client ID field value:', $('input[name="oauth_client_id"]:enabled').val());
        console.log('[MAILBOX] OAuth Client Secret field value:', $('input[name="oauth_client_secret"]:enabled').val());
        
        // Force submit after a small delay to ensure all handlers run
        setTimeout(function() {
            console.log('[MAILBOX] Executing native submit');
            $form[0].submit();
        }, 100);
        
        // Prevent the default to allow our delayed submit
        e.preventDefault();
        return false;
    });
    
    // Debug button click
    $submitBtn.on('click', function(e) {
        console.log('[MAILBOX] Submit button clicked');
    });
    
    console.log('[MAILBOX] Selectpicker count: ' + $('.selectpicker').length);
});

function getCsrfData() {
    var data = {};
    if (typeof csrfData !== 'undefined') {
        data[csrfData.formatted.csrf_token_name] = csrfData.formatted.csrf_hash;
    } else {
        var token = $('input[name="csrf_token_name"]').val() || $('meta[name="csrf-token"]').attr('content');
        if (token) {
            data['csrf_token_name'] = token;
        }
    }
    return data;
}

function testImapConnection() {
    $('#mailboxTestModalTitle').html('<i class="fa fa-plug text-info"></i> IMAP (Incoming Mail) Connection Test');
    $('#mailboxTestStatus').removeClass('alert-success alert-danger alert-warning').addClass('alert-info')
        .html('<i class="fa fa-spinner fa-spin"></i> Contacting IMAP mail server... Checking DNS, TCP port, SSL/TLS handshake and login credentials.');
    $('#mailboxTestRecommendations').hide().empty();
    $('#mailboxTestLog').text('Initiating IMAP connection test...\nPlease wait while testing socket reachability and authentication...\n');
    $('#mailboxTestModal').modal('show');

    var postData = getCsrfData();
    postData.imap_server = $('input[name="imap_server"]').val();
    postData.imap_port = $('input[name="imap_port"]').val();
    postData.imap_encryption = $('#imap_encryption').val();
    postData.email = $('input[name="email"]').val();
    postData.mail_password = $('input[name="mail_password"]').val();

    $.ajax({
        url: '<?php echo admin_url('mailbox/test_imap_connection'); ?>',
        type: 'POST',
        data: postData,
        dataType: 'json'
    }).done(function(response) {
        if (response.log && Array.isArray(response.log)) {
            $('#mailboxTestLog').text(response.log.join('\n'));
        }
        if (response.success) {
            $('#mailboxTestStatus').removeClass('alert-info alert-danger').addClass('alert-success')
                .html('<i class="fa fa-check-circle"></i> <strong>SUCCESS:</strong> ' + (response.message || 'IMAP connection and authentication succeeded!'));
        } else {
            $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
                .html('<i class="fa fa-times-circle"></i> <strong>ERROR:</strong> ' + (response.message || 'IMAP connection failed.'));
            if (response.recommendation) {
                $('#mailboxTestRecommendations').show().html('<strong><i class="fa fa-lightbulb-o"></i> Recommendation:</strong> ' + response.recommendation);
            }
        }
    }).fail(function(xhr) {
        $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
            .html('<i class="fa fa-exclamation-triangle"></i> <strong>HTTP Request Failed:</strong> Server returned HTTP ' + xhr.status + ' (' + xhr.statusText + ').');
        var errText = xhr.responseText ? xhr.responseText : 'No response body received from server.';
        $('#mailboxTestLog').text('HTTP Error ' + xhr.status + ':\n' + errText);
    });
}

function testSmtpConnection() {
    var defaultRecipient = $('input[name="email"]').val() || '';
    var testEmail = prompt("Enter the email address where the test email should be sent:", defaultRecipient);
    if (testEmail === null) {
        return;
    }
    testEmail = testEmail.trim();
    if (!testEmail) {
        alert("Please enter a valid recipient email address.");
        return;
    }

    $('#mailboxTestModalTitle').html('<i class="fa fa-paper-plane text-success"></i> SMTP (Outgoing Mail) Connection Test');
    $('#mailboxTestStatus').removeClass('alert-success alert-danger alert-warning').addClass('alert-info')
        .html('<i class="fa fa-spinner fa-spin"></i> Contacting SMTP server and sending test email to <strong>' + testEmail + '</strong>... Please wait.');
    $('#mailboxTestRecommendations').hide().empty();
    $('#mailboxTestLog').text('Initiating SMTP test...\nRecipient: ' + testEmail + '\nConnecting to SMTP server and verifying credentials...\n');
    $('#mailboxTestModal').modal('show');

    var postData = getCsrfData();
    postData.smtp_host = $('input[name="smtp_host"]').val();
    postData.smtp_port = $('input[name="smtp_port"]').val();
    postData.smtp_encryption = $('#smtp_encryption').val();
    postData.smtp_username = $('input[name="smtp_username"]').val();
    postData.smtp_password = $('input[name="smtp_password"]').val();
    postData.test_email = testEmail;

    $.ajax({
        url: '<?php echo admin_url('mailbox/test_smtp_connection'); ?>',
        type: 'POST',
        data: postData,
        dataType: 'json'
    }).done(function(response) {
        if (response.log && Array.isArray(response.log)) {
            $('#mailboxTestLog').text(response.log.join('\n'));
        }
        if (response.success) {
            $('#mailboxTestStatus').removeClass('alert-info alert-danger').addClass('alert-success')
                .html('<i class="fa fa-check-circle"></i> <strong>SUCCESS:</strong> ' + (response.message || 'SMTP test email sent successfully!'));
        } else {
            $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
                .html('<i class="fa fa-times-circle"></i> <strong>ERROR:</strong> ' + (response.message || 'SMTP failed to send email.'));
        }
    }).fail(function(xhr) {
        $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
            .html('<i class="fa fa-exclamation-triangle"></i> <strong>HTTP Request Failed:</strong> Server returned HTTP ' + xhr.status + ' (' + xhr.statusText + ').');
        var errText = xhr.responseText ? xhr.responseText : 'No response body received from server.';
        $('#mailboxTestLog').text('HTTP Error ' + xhr.status + ':\n' + errText);
    });
}

function copyDiagnosticLog() {
    var text = $('#mailboxTestLog').text();
    if (!text) return;
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function() {
            showCopyFeedback();
        }).catch(function() {
            fallbackCopy(text);
        });
    } else {
        fallbackCopy(text);
    }
}

function fallbackCopy(text) {
    var textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.left = "-999999px";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        document.execCommand('copy');
        showCopyFeedback();
    } catch (err) {
        alert("Could not copy log automatically. Please select the text and press Ctrl+C.");
    }
    document.body.removeChild(textArea);
}

function showCopyFeedback() {
    $('#diagnosticCopyFeedback').fadeIn(200);
    setTimeout(function() {
        $('#diagnosticCopyFeedback').fadeOut(400);
    }, 2500);
}

function runImportAllFromConfig(btn) {
    var $btn = $(btn);
    var origHtml = $btn.html();
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Importing...');

    $('#mailboxTestModalTitle').html('<i class="fa fa-cloud-download"></i> Importing Emails from Server');
    $('#mailboxTestRecommendations').hide();
    $('#mailboxTestStatus').removeClass('alert-danger alert-success').addClass('alert-info')
        .html('<i class="fa fa-spinner fa-spin"></i> Connecting to IMAP server and scanning emails... Please wait.');
    $('#mailboxTestLog').text('Connecting to IMAP server to scan and import emails...\n');
    $('#mailboxTestModal').modal('show');

    var totalImported = 0;
    var batchSize = 25;
    var batchNum = 1;

    function executeBatch() {
        var reqParams = {
            import_all: 1,
            limit: batchSize
        };
        if (batchNum === 1) {
            var srv = $('#imap_server').val();
            var prt = $('#imap_port').val();
            var enc = $('#imap_encryption').val() || $('input[name="imap_encryption"]:checked').val();
            var fld = $('#imap_folder_scan').val();
            var pwd = $('input[name="mail_password"]').val();
            var smtpHost = $('input[name="smtp_host"]').val();
            var smtpPort = $('input[name="smtp_port"]').val();
            var smtpEnc  = $('#smtp_encryption').val();
            var smtpUser = $('input[name="smtp_username"]').val();
            var smtpPass = $('input[name="smtp_password"]').val();
            if (srv !== undefined && srv !== '') reqParams.imap_server = srv;
            if (prt !== undefined && prt !== '') reqParams.imap_port = prt;
            if (enc !== undefined && enc !== '') reqParams.imap_encryption = enc;
            if (fld !== undefined && fld !== '') reqParams.imap_folder_scan = fld;
            if (pwd !== undefined && pwd !== '') reqParams.mail_password = pwd;
            if (smtpHost !== undefined && smtpHost !== '') reqParams.smtp_host = smtpHost;
            if (smtpPort !== undefined && smtpPort !== '') reqParams.smtp_port = smtpPort;
            if (smtpEnc !== undefined && smtpEnc !== '') reqParams.smtp_encryption = smtpEnc;
            if (smtpUser !== undefined && smtpUser !== '') reqParams.smtp_username = smtpUser;
            if (smtpPass !== undefined && smtpPass !== '') reqParams.smtp_password = smtpPass;
        }

        $.ajax({
            url: '<?php echo admin_url('mailbox/manual_sync'); ?>',
            type: 'GET',
            data: reqParams,
            dataType: 'json',
            timeout: 60000
        }).done(function(response) {
            if (typeof response === 'string') {
                try { response = JSON.parse(response); } catch(e) {}
            }

            if (response && response.success) {
                var imported = parseInt(response.imported_count) || 0;
                var remaining = parseInt(response.remaining) || 0;
                totalImported += imported;

                if (response.has_more) {
                    var statusText = '<i class="fa fa-spinner fa-spin"></i> <strong>Importing in progress:</strong> Imported ' + totalImported + ' emails (' + remaining + ' remaining)...';
                    $('#mailboxTestStatus').removeClass('alert-danger alert-success').addClass('alert-info').html(statusText);
                    $('#mailboxTestLog').append('Batch ' + batchNum + ': Imported ' + imported + ' emails. ' + remaining + ' emails remaining on server...\n');
                    batchNum++;
                    executeBatch();
                } else {
                    var finishMsg = totalImported > 0 
                        ? 'All emails imported successfully! (' + totalImported + ' total)' 
                        : (response.message || 'All emails on the server have already been imported.');
                    $('#mailboxTestStatus').removeClass('alert-info alert-danger').addClass('alert-success')
                        .html('<i class="fa fa-check-circle"></i> <strong>SUCCESS:</strong> ' + finishMsg);
                    $('#mailboxTestLog').append('\n=== Sync Complete! Total imported: ' + totalImported + ' ===\n' + finishMsg);
                    $btn.prop('disabled', false).html(origHtml);
                }
            } else {
                $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
                    .html('<i class="fa fa-times-circle"></i> <strong>ERROR:</strong> ' + ((response && response.message) ? response.message : 'Import failed.'));
                $('#mailboxTestLog').append('\nImport failed: ' + ((response && response.message) ? response.message : 'Unknown error') + '\n');
                $btn.prop('disabled', false).html(origHtml);
            }
        }).fail(function(xhr, status, error) {
            var msg = 'Failed to connect to email import endpoint.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            } else if (xhr.responseText && xhr.responseText.trim().length > 0) {
                try {
                    var parsed = JSON.parse(xhr.responseText);
                    if (parsed.message) { msg = parsed.message; }
                    else if (typeof parsed === 'string') { msg = parsed; }
                } catch(e) {
                    var temp = document.createElement('div');
                    temp.innerHTML = xhr.responseText;
                    var errText = temp.innerText || temp.textContent || '';
                    errText = errText.replace(/\s+/g, ' ').trim();
                    if (errText.length > 0) {
                        msg = errText.substring(0, 300);
                    } else {
                        msg = 'Server Error (HTTP ' + xhr.status + ')';
                    }
                }
            }
            if (status === 'timeout') {
                msg = 'Batch request timed out. Click "Import All Emails" again to resume where it left off.';
            }
            var logDetail = '\nStatus: ' + status + ' (HTTP ' + xhr.status + ' ' + (xhr.statusText || '') + ')\n';
            logDetail += 'Response:\n' + msg;
            $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
                .html('<i class="fa fa-exclamation-triangle"></i> <strong>HTTP ' + xhr.status + ':</strong> ' + (status === 'timeout' ? 'Batch timed out.' : (xhr.statusText || 'Request failed')));
            $('#mailboxTestLog').append(logDetail);
            $btn.prop('disabled', false).html(origHtml);
        });
    }

    executeBatch();
}
</script>
