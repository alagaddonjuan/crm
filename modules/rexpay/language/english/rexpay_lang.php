<?php

defined('BASEPATH') or exit('No direct script access allowed');

$lang['rexpay_gateway_name']             = 'RexPay (Global Accelerex)';
$lang['rexpay_username']                 = 'Live Username / Client ID';
$lang['rexpay_secret_key']               = 'Live Secret Key';
$lang['rexpay_test_username']            = 'Sandbox Username / Client ID';
$lang['rexpay_test_secret_key']          = 'Sandbox Secret Key';
$lang['rexpay_live_base_url']            = 'Live API Base URL';
$lang['rexpay_sandbox_base_url']         = 'Sandbox API Base URL';
$lang['rexpay_amount_in_kobo']           = 'Send amount in minor units (Kobo)';
$lang['rexpay_description_dashboard']    = 'Payment Description';
$lang['rexpay_settings_info_title']      = 'Q4I RexPay Configuration';
$lang['rexpay_settings_info_desc']       = 'Enter your Global Accelerex RexPay API credentials (Username/Client ID & Secret Key). Supports Card, Bank Transfer, and USSD for NGN & USD invoices.';
$lang['rexpay_webhook_url_label']        = 'Optional Webhook URL';
$lang['rexpay_missing_credentials']      = 'RexPay payment gateway credentials are not configured. Please contact support.';
$lang['rexpay_init_failed']              = 'Unable to initialize RexPay payment session. Please try again.';
$lang['rexpay_missing_reference']        = 'Payment reference was not supplied by RexPay.';
$lang['rexpay_verification_failed']      = 'RexPay transaction verification failed.';
$lang['rexpay_amount_currency_mismatch'] = 'Verified payment amount or currency does not match the invoice.';
