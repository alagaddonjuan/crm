<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<script src="https://unpkg.com/qr-code-styling@1.5.0/lib/qr-code-styling.js"></script>

<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin font-bold text-lg"><i class="fa-solid fa-wand-magic-sparkles text-primary tw-mr-2"></i> <?php echo isset($qr) ? 'Edit Dynamic QR Code' : 'New Dynamic QR Code'; ?></h4>
                        <hr class="hr-panel-heading" />

                        <?php echo form_open_multipart(current_url(), ['id' => 'qr-form']); ?>
                            
                            <div class="form-group">
                                <label for="title" class="control-label font-bold"><span class="text-danger">*</span> Title / Campaign Name</label>
                                <input type="text" id="title" name="title" class="form-control" value="<?php echo isset($qr) ? html_escape($qr->title) : ''; ?>" required placeholder="e.g. Website Link, Promo Banner, WhatsApp Support, etc." oninput="handleTitleInput(event)">
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="slug" class="control-label font-bold"><span class="text-danger">*</span> Short URL Slug (Auto-generated)</label>
                                        <div class="input-group">
                                            <span class="input-group-addon"><?php echo site_url('perfex_dynamic_qr/qr/'); ?></span>
                                            <input type="text" id="slug" name="slug" class="form-control" value="<?php echo isset($qr) ? html_escape($qr->slug) : ''; ?>" <?php echo isset($qr) ? 'readonly' : ''; ?> required placeholder="auto-generated" oninput="slugManuallyEdited = true; renderLiveQR();">
                                            <?php if (!isset($qr)) { ?>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default" onclick="generateRandomSlug()" title="Generate random short code">
                                                    <i class="fa fa-refresh"></i> Auto
                                                </button>
                                            </span>
                                            <?php } ?>
                                        </div>
                                        <small class="text-muted">Auto-generates as you type the title. This permanent link is encoded into the QR code.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="type" class="control-label font-bold">QR Mode</label>
                                        <select id="type" name="type" class="selectpicker" data-width="100%" <?php echo isset($qr) ? 'disabled' : ''; ?> onchange="toggleQrType()">
                                            <option value="marketing" <?php echo (isset($qr) && $qr->type === 'marketing') ? 'selected' : ''; ?>>Marketing / Custom Action</option>
                                            <option value="staff" <?php echo (isset($qr) && $qr->type === 'staff') ? 'selected' : ''; ?>>Staff NFC Business Card</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- MARKETING / ACTION TYPE SECTION -->
                            <div id="marketing_action_wrapper" class="tw-bg-neutral-50 tw-p-4 tw-rounded-xl tw-border tw-border-neutral-200 tw-mb-4">
                                <label class="control-label font-bold tw-mb-2 block"><span class="text-danger">*</span> What should happen when scanned?</label>
                                
                                <!-- Action Selector Buttons -->
                                <div class="btn-group btn-group-justified tw-mb-4" id="action-type-selector">
                                    <a href="javascript:void(0)" class="btn btn-default active" id="btn-act-url" onclick="selectActionType('url')">
                                        <i class="fa fa-globe"></i> Website URL
                                    </a>
                                    <a href="javascript:void(0)" class="btn btn-default" id="btn-act-call" onclick="selectActionType('call')">
                                        <i class="fa fa-phone"></i> Phone Call
                                    </a>
                                    <a href="javascript:void(0)" class="btn btn-default" id="btn-act-whatsapp" onclick="selectActionType('whatsapp')">
                                        <i class="fa-brands fa-whatsapp text-success"></i> WhatsApp
                                    </a>
                                    <a href="javascript:void(0)" class="btn btn-default" id="btn-act-email" onclick="selectActionType('email')">
                                        <i class="fa fa-envelope"></i> Email
                                    </a>
                                    <a href="javascript:void(0)" class="btn btn-default" id="btn-act-sms" onclick="selectActionType('sms')">
                                        <i class="fa fa-comment"></i> SMS
                                    </a>
                                </div>

                                <!-- 1. Website URL Sub-form -->
                                <div id="form-act-url" class="action-subform">
                                    <label class="control-label">Destination Website URL</label>
                                    <input type="text" id="input_web_url" class="form-control" placeholder="https://example.com" oninput="compileTargetUrl()">
                                    <small class="text-muted">Enter any external website, landing page, or promotional link.</small>
                                </div>

                                <!-- 2. Phone Call Sub-form -->
                                <div id="form-act-call" class="action-subform hidden">
                                    <label class="control-label">Phone Number to Call</label>
                                    <div class="input-group">
                                        <span class="input-group-addon"><i class="fa fa-phone"></i></span>
                                        <input type="tel" id="input_call_number" class="form-control" placeholder="+1234567890" oninput="compileTargetUrl()">
                                    </div>
                                    <small class="text-muted">Scanning directly opens the phone's native dialer ready to call.</small>
                                </div>

                                <!-- 3. WhatsApp Sub-form -->
                                <div id="form-act-whatsapp" class="action-subform hidden">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="control-label">WhatsApp Number (with country code)</label>
                                            <input type="tel" id="input_wa_number" class="form-control" placeholder="e.g. 15551234567" oninput="compileTargetUrl()">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="control-label">Pre-filled Message (Optional)</label>
                                            <input type="text" id="input_wa_message" class="form-control" placeholder="Hello! I would like more information..." oninput="compileTargetUrl()">
                                        </div>
                                    </div>
                                    <small class="text-muted">Directly launches WhatsApp chat with your number and message.</small>
                                </div>

                                <!-- 4. Email Sub-form -->
                                <div id="form-act-email" class="action-subform hidden">
                                    <div class="form-group tw-mb-2">
                                        <label class="control-label">Recipient Email Address</label>
                                        <input type="email" id="input_email_to" class="form-control" placeholder="info@example.com" oninput="compileTargetUrl()">
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="control-label">Subject (Optional)</label>
                                            <input type="text" id="input_email_subject" class="form-control" placeholder="Inquiry from QR" oninput="compileTargetUrl()">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="control-label">Body / Message (Optional)</label>
                                            <input type="text" id="input_email_body" class="form-control" placeholder="Hi, I am contacting you regarding..." oninput="compileTargetUrl()">
                                        </div>
                                    </div>
                                </div>

                                <!-- 5. SMS Sub-form -->
                                <div id="form-act-sms" class="action-subform hidden">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="control-label">SMS Phone Number</label>
                                            <input type="tel" id="input_sms_number" class="form-control" placeholder="+1234567890" oninput="compileTargetUrl()">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="control-label">Pre-filled SMS Text (Optional)</label>
                                            <input type="text" id="input_sms_body" class="form-control" placeholder="Special Offer Promo Code" oninput="compileTargetUrl()">
                                        </div>
                                    </div>
                                </div>

                                <!-- Hidden or Compiled target_url field -->
                                <div class="tw-mt-3">
                                    <label class="text-xs text-muted font-bold">Resolved Action Value:</label>
                                    <input type="text" id="target_url" name="target_url" class="form-control font-mono text-xs" value="<?php echo isset($qr) ? html_escape($qr->target_url) : ''; ?>" readonly>
                                </div>
                            </div>

                            <h5 class="font-bold tw-mt-6 tw-mb-3"><i class="fa-solid fa-palette text-primary tw-mr-1"></i> Visual Branding & Logo</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="control-label">Center Logo or Picture</label>
                                        <input type="file" name="logo" id="logo_input" class="form-control" accept="image/*" onchange="previewLogo(event)">
                                        <?php if (isset($qr) && !empty($qr->logo_path)) { ?>
                                            <div class="tw-mt-2 flex items-center gap-2">
                                                <img src="<?php echo base_url($qr->logo_path); ?>" class="tw-w-10 tw-h-10 tw-rounded border" id="existing_logo_img">
                                                <label><input type="checkbox" name="remove_logo" value="1"> Remove Logo</label>
                                            </div>
                                        <?php } ?>
                                        <small class="text-muted">High Error Correction (Level H - 30%) ensures full readability.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="dot_style" class="control-label">Dot Shape Pattern</label>
                                        <select id="dot_style" name="dot_style" class="selectpicker" data-width="100%" onchange="renderLiveQR()">
                                            <option value="rounded">Rounded</option>
                                            <option value="dots">Dots</option>
                                            <option value="classy">Classy</option>
                                            <option value="square">Standard Square</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="control-label">Dot Color</label>
                                        <input type="color" id="dot_color" name="dot_color" class="form-control" value="#4f46e5" onchange="renderLiveQR()">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="control-label">Corner Eye Color</label>
                                        <input type="color" id="corner_color" name="corner_color" class="form-control" value="#06b6d4" onchange="renderLiveQR()">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="control-label">Background Color</label>
                                        <input type="color" id="bg_color" name="bg_color" class="form-control" value="#ffffff" onchange="renderLiveQR()">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group tw-mt-4">
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" name="is_active" id="is_active" value="1" <?php echo (!isset($qr) || $qr->is_active == 1) ? 'checked' : ''; ?>>
                                    <label for="is_active" class="font-bold">Active (Enable scanning / redirection)</label>
                                </div>
                                <small class="text-muted">Keep this checked so visitors can scan and reach your destination.</small>
                            </div>

                            <hr class="hr-panel-heading" />
                            <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Save Dynamic QR Code</button>
                            <a href="<?php echo admin_url('perfex_dynamic_qr/dynamic_qr'); ?>" class="btn btn-default">Cancel</a>
                        <?php echo form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Live Preview Column -->
            <div class="col-md-5">
                <div class="panel_s text-center">
                    <div class="panel-body">
                        <h4 class="font-bold text-base"><i class="fa fa-qrcode text-primary tw-mr-1"></i> Live High-Res Preview</h4>
                        <p class="text-muted text-xs">Scan with your smartphone to verify instant scannability.</p>
                        
                        <div class="tw-p-4 tw-inline-block tw-bg-white tw-rounded-xl tw-shadow-md tw-my-4" id="qr-preview-box">
                            <!-- qr-code-styling renders here -->
                        </div>

                        <div class="tw-mt-4">
                            <button type="button" class="btn btn-success" onclick="downloadPreviewQR('png')">
                                <i class="fa fa-download tw-mr-1"></i> Download High-Res PNG
                            </button>
                            <button type="button" class="btn btn-default" onclick="downloadPreviewQR('svg')">
                                <i class="fa fa-file-code-o tw-mr-1"></i> Vector SVG
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentAction = 'url';
let qrStylingInstance = null;
let uploadedLogoDataUrl = null;
let slugManuallyEdited = <?php echo isset($qr) ? 'true' : 'false'; ?>;

function generateRandomSlug() {
    const chars = 'abcdefghjkmnpqrstuvwxyz23456789';
    let res = 'qr-';
    for (let i = 0; i < 5; i++) {
        res += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('slug').value = res;
    slugManuallyEdited = true;
    renderLiveQR();
}

function handleTitleInput(e) {
    if (!slugManuallyEdited) {
        let val = e.target.value.toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .trim()
            .replace(/[\s_-]+/g, '-');
        document.getElementById('slug').value = val || '';
        renderLiveQR();
    }
}

function selectActionType(type) {
    currentAction = type;
    
    // Update active button state
    ['url', 'call', 'whatsapp', 'email', 'sms'].forEach(act => {
        const btn = document.getElementById('btn-act-' + act);
        const form = document.getElementById('form-act-' + act);
        if (btn) btn.classList.remove('active', 'btn-primary');
        if (btn) btn.classList.add('btn-default');
        if (form) form.classList.add('hidden');
    });

    const activeBtn = document.getElementById('btn-act-' + type);
    const activeForm = document.getElementById('form-act-' + type);
    if (activeBtn) {
        activeBtn.classList.remove('btn-default');
        activeBtn.classList.add('active', 'btn-primary');
    }
    if (activeForm) {
        activeForm.classList.remove('hidden');
    }

    compileTargetUrl();
}

function compileTargetUrl() {
    let resolved = '';

    if (currentAction === 'url') {
        let val = document.getElementById('input_web_url').value.trim();
        resolved = val;
    } else if (currentAction === 'call') {
        let num = document.getElementById('input_call_number').value.trim();
        resolved = num ? ('tel:' + num.replace(/\s+/g, '')) : '';
    } else if (currentAction === 'whatsapp') {
        let num = document.getElementById('input_wa_number').value.replace(/[^0-9]/g, '');
        let msg = document.getElementById('input_wa_message').value.trim();
        if (num) {
            resolved = 'https://wa.me/' + num + (msg ? ('?text=' + encodeURIComponent(msg)) : '');
        }
    } else if (currentAction === 'email') {
        let email = document.getElementById('input_email_to').value.trim();
        let subj = document.getElementById('input_email_subject').value.trim();
        let body = document.getElementById('input_email_body').value.trim();
        if (email) {
            resolved = 'mailto:' + email;
            let params = [];
            if (subj) params.push('subject=' + encodeURIComponent(subj));
            if (body) params.push('body=' + encodeURIComponent(body));
            if (params.length > 0) resolved += '?' + params.join('&');
        }
    } else if (currentAction === 'sms') {
        let num = document.getElementById('input_sms_number').value.trim();
        let body = document.getElementById('input_sms_body').value.trim();
        if (num) {
            resolved = 'sms:' + num.replace(/\s+/g, '') + (body ? ('?body=' + encodeURIComponent(body)) : '');
        }
    }

    document.getElementById('target_url').value = resolved;
}

function parseExistingTargetUrl() {
    const raw = document.getElementById('target_url').value.trim();
    if (!raw) {
        selectActionType('url');
        return;
    }

    if (raw.startsWith('tel:')) {
        selectActionType('call');
        document.getElementById('input_call_number').value = raw.replace('tel:', '');
    } else if (raw.startsWith('mailto:')) {
        selectActionType('email');
        let parts = raw.replace('mailto:', '').split('?');
        document.getElementById('input_email_to').value = parts[0] || '';
        if (parts[1]) {
            let sp = new URLSearchParams(parts[1]);
            document.getElementById('input_email_subject').value = sp.get('subject') || '';
            document.getElementById('input_email_body').value = sp.get('body') || '';
        }
    } else if (raw.includes('wa.me/')) {
        selectActionType('whatsapp');
        try {
            let u = new URL(raw);
            let num = u.pathname.replace(/^\//, '');
            document.getElementById('input_wa_number').value = num;
            document.getElementById('input_wa_message').value = u.searchParams.get('text') || '';
        } catch (e) {
            document.getElementById('input_wa_number').value = raw.replace(/.*wa\.me\//, '');
        }
    } else if (raw.startsWith('sms:')) {
        selectActionType('sms');
        let parts = raw.replace('sms:', '').split('?');
        document.getElementById('input_sms_number').value = parts[0] || '';
        if (parts[1]) {
            let sp = new URLSearchParams(parts[1]);
            document.getElementById('input_sms_body').value = sp.get('body') || '';
        }
    } else {
        selectActionType('url');
        document.getElementById('input_web_url').value = raw;
    }
}

function toggleQrType() {
    const type = document.getElementById('type').value;
    const actionWrapper = document.getElementById('marketing_action_wrapper');
    if (type === 'staff') {
        actionWrapper.classList.add('hidden');
    } else {
        actionWrapper.classList.remove('hidden');
    }
}

function renderLiveQR() {
    const slug = document.getElementById('slug').value.trim() || 'demo';
    const dynamicUrl = '<?php echo site_url('perfex_dynamic_qr/qr/'); ?>' + slug;

    const dotColor = document.getElementById('dot_color').value;
    const cornerColor = document.getElementById('corner_color').value;
    const bgColor = document.getElementById('bg_color').value;
    const dotStyle = document.getElementById('dot_style').value;

    const container = document.getElementById('qr-preview-box');
    container.innerHTML = '';

    qrStylingInstance = new QRCodeStyling({
        width: 250,
        height: 250,
        type: 'svg',
        data: dynamicUrl,
        image: uploadedLogoDataUrl || '<?php echo isset($qr) && !empty($qr->logo_path) ? base_url($qr->logo_path) : ""; ?>',
        dotsOptions: {
            color: dotColor,
            type: dotStyle
        },
        backgroundOptions: {
            color: bgColor,
        },
        cornersSquareOptions: {
            color: cornerColor,
            type: 'extra-rounded'
        },
        cornersDotOptions: {
            color: cornerColor,
            type: 'dot'
        },
        imageOptions: {
            crossOrigin: 'anonymous',
            margin: 5,
            imageSize: 0.35
        },
        qrOptions: {
            errorCorrectionLevel: 'H'
        }
    });

    qrStylingInstance.append(container);
}

function previewLogo(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(evt) {
            uploadedLogoDataUrl = evt.target.result;
            renderLiveQR();
        };
        reader.readAsDataURL(file);
    }
}

function downloadPreviewQR(format) {
    if (qrStylingInstance) {
        const slug = document.getElementById('slug').value.trim() || 'dynamic-qr';
        qrStylingInstance.download({ name: slug, extension: format });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    parseExistingTargetUrl();
    toggleQrType();
    renderLiveQR();
    document.getElementById('slug').addEventListener('input', renderLiveQR);
});
</script>
<?php init_tail(); ?>
