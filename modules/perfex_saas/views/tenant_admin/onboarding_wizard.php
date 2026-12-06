<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$CI = &get_instance();
$companyName  = get_option('companyname');
$companyPhone = get_option('invoice_company_phonenumber');
$companyAddr  = get_option('invoice_company_address');
$waNumber     = get_option('whatsapp_chat_clients_and_admin_area');

$themes = [];
if ($CI->db->table_exists(db_prefix() . 'si_custom_theme_list')) {
    $themes = $CI->db->select('id, theme_name')->get(db_prefix() . 'si_custom_theme_list')->result();
}
$selectedTheme = get_option('si_custom_theme_default_theme');
?>

<div class="col-md-12 tw-mb-4" id="q4i-onboarding-wizard-card">
    <div class="panel_s" style="border-top: 4px solid #0878F8;">
        <div class="panel-body">
            <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                <div>
                    <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#0B3A75;">
                        <i class="fa fa-rocket tw-mr-2 text-primary"></i><?= _l('perfex_saas_q4i_onboard_title'); ?>
                    </h4>
                    <p class="text-muted tw-mb-0"><?= _l('perfex_saas_q4i_onboard_subtitle'); ?></p>
                </div>
                <a href="<?= admin_url('apps/onboarding/dismiss'); ?>" class="btn btn-default btn-xs">
                    <i class="fa fa-times"></i> <?= _l('perfex_saas_q4i_onboard_dismiss'); ?>
                </a>
            </div>

            <!-- Step Pills -->
            <ul class="nav nav-pills nav-justified tw-mb-4" id="q4i-wizard-tabs">
                <li class="active"><a href="#q4i-step-1" data-toggle="tab">1. <?= _l('perfex_saas_q4i_onboard_step1'); ?></a></li>
                <li><a href="#q4i-step-2" data-toggle="tab">2. <?= _l('perfex_saas_q4i_onboard_step2'); ?></a></li>
                <li><a href="#q4i-step-3" data-toggle="tab">3. <?= _l('perfex_saas_q4i_onboard_step3'); ?></a></li>
                <li><a href="#q4i-step-4" data-toggle="tab">4. <?= _l('perfex_saas_q4i_onboard_step4'); ?></a></li>
            </ul>

            <div class="tab-content">
                <!-- Step 1: Business Profile & Nigerian Defaults -->
                <div class="tab-pane active" id="q4i-step-1">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label><?= _l('settings_general_company_name'); ?></label>
                                <input type="text" id="q4i_ob_companyname" class="form-control" value="<?= html_escape($companyName); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label><?= _l('settings_sales_company_phonenumber'); ?></label>
                                <input type="text" id="q4i_ob_phone" class="form-control" value="<?= html_escape($companyPhone); ?>" placeholder="+2348012345678">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label><?= _l('settings_sales_address'); ?></label>
                                <input type="text" id="q4i_ob_address" class="form-control" value="<?= html_escape($companyAddr); ?>" placeholder="Lagos, Nigeria">
                            </div>
                        </div>
                    </div>
                    <div class="checkbox checkbox-primary mbot15">
                        <input type="checkbox" id="q4i_ob_ngn_vat" value="1" checked>
                        <label for="q4i_ob_ngn_vat"><?= _l('perfex_saas_q4i_onboard_apply_ngn_vat'); ?></label>
                    </div>
                    <?php hooks()->do_action('q4i_onboarding_wizard_step_1_extra'); ?>
                    <button type="button" class="btn btn-primary" onclick="q4iSaveOnboardingStep(1, 2)">
                        <?= _l('perfex_saas_q4i_onboard_save_next'); ?> <i class="fa fa-arrow-right"></i>
                    </button>
                </div>

                <!-- Step 2: Brand Theme -->
                <div class="tab-pane" id="q4i-step-2">
                    <?php if (!empty($themes)) : ?>
                        <div class="form-group">
                            <label><?= _l('perfex_saas_q4i_onboard_choose_theme'); ?></label>
                            <select id="q4i_ob_theme" class="form-control">
                                <?php foreach ($themes as $t) : ?>
                                    <option value="<?= (int) $t->id; ?>" <?= (string) $t->id === (string) $selectedTheme ? 'selected' : ''; ?>>
                                        <?= html_escape($t->theme_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else : ?>
                        <p class="text-muted"><?= _l('perfex_saas_q4i_onboard_logo_hint'); ?>
                            <a href="<?= admin_url('settings?group=company'); ?>" target="_blank"><?= _l('settings_company'); ?></a>
                        </p>
                    <?php endif; ?>
                    <button type="button" class="btn btn-default" onclick="q4iGoStep(1)"><?= _l('perfex_saas_q4i_back'); ?></button>
                    <button type="button" class="btn btn-primary" onclick="q4iSaveOnboardingStep(2, 3)">
                        <?= _l('perfex_saas_q4i_onboard_save_next'); ?> <i class="fa fa-arrow-right"></i>
                    </button>
                </div>

                <!-- Step 3: Payments & WhatsApp -->
                <div class="tab-pane" id="q4i-step-3">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><?= _l('perfex_saas_q4i_onboard_whatsapp'); ?></label>
                                <input type="text" id="q4i_ob_whatsapp" class="form-control" value="<?= html_escape($waNumber); ?>" placeholder="+2348012345678">
                                <small class="text-muted"><?= _l('perfex_saas_q4i_onboard_whatsapp_hint'); ?></small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label><?= _l('settings_sales_heading_gateways'); ?></label>
                            <div class="well tw-mb-2">
                                <p class="tw-mb-2"><?= _l('perfex_saas_q4i_onboard_gateways_hint'); ?></p>
                                <a href="<?= admin_url('settings?group=payment_gateways'); ?>" target="_blank" class="btn btn-info btn-sm">
                                    <i class="fa fa-credit-card"></i> <?= _l('perfex_saas_q4i_onboard_configure_gateways'); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-default" onclick="q4iGoStep(2)"><?= _l('perfex_saas_q4i_back'); ?></button>
                    <button type="button" class="btn btn-primary" onclick="q4iSaveOnboardingStep(3, 4)">
                        <?= _l('perfex_saas_q4i_onboard_save_next'); ?> <i class="fa fa-arrow-right"></i>
                    </button>
                </div>

                <!-- Step 4: Invite Team & Launch -->
                <div class="tab-pane" id="q4i-step-4">
                    <p><?= _l('perfex_saas_q4i_onboard_ready_desc'); ?></p>
                    <div class="tw-flex tw-flex-wrap tw-gap-2 tw-mb-4">
                        <a href="<?= admin_url('staff/member'); ?>" class="btn btn-default"><i class="fa fa-user-plus"></i> <?= _l('new_staff'); ?></a>
                        <a href="<?= admin_url('clients/client'); ?>" class="btn btn-default"><i class="fa fa-building"></i> <?= _l('new_client'); ?></a>
                        <a href="<?= admin_url('invoices/invoice'); ?>" class="btn btn-default"><i class="fa fa-file-invoice"></i> <?= _l('create_new_invoice'); ?></a>
                    </div>
                    <button type="button" class="btn btn-default" onclick="q4iGoStep(3)"><?= _l('perfex_saas_q4i_back'); ?></button>
                    <button type="button" class="btn btn-success" onclick="q4iSaveOnboardingStep(4, 0)">
                        <i class="fa fa-check"></i> <?= _l('perfex_saas_q4i_onboard_finish'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function q4iGoStep(step) {
    $('#q4i-wizard-tabs a[href="#q4i-step-' + step + '"]').tab('show');
}
function q4iSaveOnboardingStep(step, nextStep) {
    var payload = { step: step };
    if (step === 1) {
        payload.companyname = $('#q4i_ob_companyname').val();
        payload.company_phonenumber = $('#q4i_ob_phone').val();
        payload.company_address = $('#q4i_ob_address').val();
        payload.apply_ngn_vat = $('#q4i_ob_ngn_vat').is(':checked') ? 1 : 0;
        var restPreset = $('input[name="q4i_rest_preset_choice"]:checked').val();
        if (restPreset) {
            payload.q4i_rest_preset = restPreset;
        }
        var lngPreset = $('input[name="q4i_lng_preset_choice"]:checked').val();
        if (lngPreset) {
            payload.q4i_lng_preset = lngPreset;
        }
        var htlPreset = $('input[name="q4i_htl_preset_choice"]:checked').val();
        if (htlPreset) {
            payload.q4i_htl_preset = htlPreset;
        }
        var clnPreset = $('input[name="q4i_cln_preset_choice"]:checked').val();
        if (clnPreset) {
            payload.q4i_cln_preset = clnPreset;
        }
        var phyPreset = $('input[name="q4i_phy_preset_choice"]:checked').val();
        if (phyPreset) {
            payload.q4i_phy_preset = phyPreset;
        }
        var btyPreset = $('input[name="q4i_bty_preset_choice"]:checked').val();
        if (btyPreset) {
            payload.q4i_bty_preset = btyPreset;
        }
        var devPreset = $('input[name="q4i_dev_preset_choice"]:checked').val();
        if (devPreset) {
            payload.q4i_dev_preset = devPreset;
        }
        var crtPreset = $('input[name="q4i_crt_preset_choice"]:checked').val();
        if (crtPreset) {
            payload.q4i_crt_preset = crtPreset;
        }
        var accPreset = $('input[name="q4i_acc_preset_choice"]:checked').val();
        if (accPreset) {
            payload.q4i_acc_preset = accPreset;
        }
        var chrPreset = $('input[name="q4i_chr_preset_choice"]:checked').val();
        if (chrPreset) {
            payload.q4i_chr_preset = chrPreset;
        }
    } else if (step === 2) {
        payload.theme_id = $('#q4i_ob_theme').val() || '';
    } else if (step === 3) {
        payload.whatsapp_number = $('#q4i_ob_whatsapp').val();
    }

    $.post(admin_url + 'apps/onboarding/save_step', payload).done(function() {
        if (nextStep > 0) {
            q4iGoStep(nextStep);
        } else {
            $('#q4i-onboarding-wizard-card').fadeOut(300, function() { $(this).remove(); });
            alert_float('success', '<?= _l('perfex_saas_q4i_onboard_completed_msg'); ?>');
        }
    });
}
</script>
