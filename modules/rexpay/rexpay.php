<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Q4I RexPay
Description: RexPay (Global Accelerex) online payment gateway for Q4I CRM & SaaS invoices.
Author: Q4 International Ltd
Author URI: https://q4iltd.com
Version: 1.0.0
Requires at least: 2.3.*
*/

define('REXPAY_MODULE_NAME', 'rexpay');

register_payment_gateway('rexpay_gateway', REXPAY_MODULE_NAME);
register_language_files(REXPAY_MODULE_NAME, [REXPAY_MODULE_NAME]);

hooks()->add_filter('app_csrf_exclude_uris', 'rexpay_exclude_csrf_uris');
hooks()->add_action('before_render_payment_gateway_settings', 'rexpay_gateway_settings_notice');

/**
 * Exclude RexPay server-to-server webhook endpoint from CSRF verification.
 *
 * @param array $urls
 * @return array
 */
function rexpay_exclude_csrf_uris($urls)
{
    $urls[] = 'rexpay/webhook';

    return $urls;
}

/**
 * Display setup guidance and optional webhook URL on the RexPay gateway settings screen.
 *
 * @param array $gateway
 * @return void
 */
function rexpay_gateway_settings_notice($gateway)
{
    if (($gateway['id'] ?? '') !== 'rexpay') {
        return;
    }

    $webhookUrl = html_escape(site_url('rexpay/webhook'));
    echo '<div class="alert alert-info mbot15">';
    echo '<strong>' . _l('rexpay_settings_info_title') . '</strong><br />';
    echo _l('rexpay_settings_info_desc') . '<br />';
    echo '<strong>' . _l('rexpay_webhook_url_label') . ':</strong> <code>' . $webhookUrl . '</code>';
    echo '</div>';
}
