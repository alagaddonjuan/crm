<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$seoTitle       = get_option('q4i_seo_site_title');
$seoDesc        = get_option('q4i_seo_default_description');
$seoKeywords    = get_option('q4i_seo_default_keywords');
$seoOgImage     = get_option('q4i_seo_og_image');
$googleVerif    = get_option('q4i_seo_google_verification');
$bingVerif      = get_option('q4i_seo_bing_verification');
$defaultOgUrl   = base_url('modules/' . PERFEX_SAAS_MODULE_NAME . '/assets/landing/images/q4i-og-share.png');
?>
<div class="tw-flex tw-flex-col">
    <div class="alert alert-info">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-2">
            <div>
                <strong><i class="fa fa-search tw-mr-1"></i> <?= _l('perfex_saas_q4i_seo_banner_title'); ?></strong>
                <div class="tw-mt-1"><?= _l('perfex_saas_q4i_seo_banner_desc'); ?></div>
            </div>
            <div class="tw-flex tw-flex-wrap tw-gap-2">
                <a href="<?= site_url('/'); ?>" target="_blank" class="btn btn-default btn-xs">
                    <i class="fa fa-external-link"></i> <?= _l('perfex_saas_q4i_seo_view_landing'); ?>
                </a>
                <a href="<?= base_url('robots.txt'); ?>" target="_blank" class="btn btn-default btn-xs">
                    <i class="fa fa-file-text"></i> robots.txt
                </a>
                <a href="<?= site_url('sitemap.xml'); ?>" target="_blank" class="btn btn-primary btn-xs">
                    <i class="fa fa-sitemap"></i> sitemap.xml
                </a>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label for="q4i_seo_site_title" class="control-label">
            <?= _l('perfex_saas_q4i_seo_site_title_label'); ?>
        </label>
        <input
            type="text"
            id="q4i_seo_site_title"
            name="settings[q4i_seo_site_title]"
            class="form-control"
            value="<?= html_escape($seoTitle); ?>"
            placeholder="Q4I CRM — Cloud CRM, Paystack Billing & 10 Industry Suites | Q4I Limited"
        />
        <small class="text-muted"><?= _l('perfex_saas_q4i_seo_site_title_hint'); ?></small>
    </div>

    <div class="form-group">
        <label for="q4i_seo_default_description" class="control-label">
            <?= _l('perfex_saas_q4i_seo_default_desc_label'); ?>
        </label>
        <textarea
            id="q4i_seo_default_description"
            name="settings[q4i_seo_default_description]"
            rows="3"
            class="form-control"
            placeholder="All-in-one cloud CRM & multi-industry SaaS platform by Q4I Limited. Accept Paystack, Flutterwave & RexPay payments, run HR payroll, inventory & 10 specialized industry suites. Start a 14-day free trial."
        ><?= html_escape($seoDesc); ?></textarea>
        <small class="text-muted">
            <?= _l('perfex_saas_q4i_seo_default_desc_hint'); ?>
            (<span id="q4i-seo-desc-len"><?= strlen((string) $seoDesc); ?></span> chars)
        </small>
    </div>

    <div class="form-group">
        <label for="q4i_seo_default_keywords" class="control-label">
            <?= _l('perfex_saas_q4i_seo_keywords_label'); ?>
        </label>
        <input
            type="text"
            id="q4i_seo_default_keywords"
            name="settings[q4i_seo_default_keywords]"
            class="form-control"
            value="<?= html_escape($seoKeywords); ?>"
            placeholder="Q4I CRM, cloud CRM Nigeria, multi-industry CRM SaaS, Paystack billing CRM, Flutterwave invoicing, RexPay CRM"
        />
        <small class="text-muted"><?= _l('perfex_saas_q4i_seo_keywords_hint'); ?></small>
    </div>

    <div class="form-group">
        <label for="q4i_seo_og_image" class="control-label">
            <?= _l('perfex_saas_q4i_seo_og_image_label'); ?>
        </label>
        <input
            type="url"
            id="q4i_seo_og_image"
            name="settings[q4i_seo_og_image]"
            class="form-control"
            value="<?= html_escape($seoOgImage); ?>"
            placeholder="<?= html_escape($defaultOgUrl); ?>"
        />
        <small class="text-muted"><?= _l('perfex_saas_q4i_seo_og_image_hint', $defaultOgUrl); ?></small>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label for="q4i_seo_google_verification" class="control-label">
                    <?= _l('perfex_saas_q4i_seo_google_verif_label'); ?>
                </label>
                <input
                    type="text"
                    id="q4i_seo_google_verification"
                    name="settings[q4i_seo_google_verification]"
                    class="form-control"
                    value="<?= html_escape($googleVerif); ?>"
                    placeholder="e.g. abc123XYZ_google_verification_token"
                />
                <small class="text-muted"><?= _l('perfex_saas_q4i_seo_google_verif_hint'); ?></small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="q4i_seo_bing_verification" class="control-label">
                    <?= _l('perfex_saas_q4i_seo_bing_verif_label'); ?>
                </label>
                <input
                    type="text"
                    id="q4i_seo_bing_verification"
                    name="settings[q4i_seo_bing_verification]"
                    class="form-control"
                    value="<?= html_escape($bingVerif); ?>"
                    placeholder="e.g. 9A8B7C6D5E4F3A2B1C"
                />
                <small class="text-muted"><?= _l('perfex_saas_q4i_seo_bing_verif_hint'); ?></small>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var descEl = document.getElementById('q4i_seo_default_description');
    var countEl = document.getElementById('q4i-seo-desc-len');
    if (descEl && countEl) {
        descEl.addEventListener('input', function() {
            countEl.textContent = descEl.value.length;
        });
    }
});
</script>
