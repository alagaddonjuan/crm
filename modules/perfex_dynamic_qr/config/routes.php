<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Public route for short dynamic QR & NFC links:
// e.g., https://yourcrm.com/q/sarah-smith or https://yourcrm.com/q/summer-promo
$route['q/exchange_contact'] = 'perfex_dynamic_qr/qr/exchange_contact';
$route['q/vcard/(:any)']     = 'perfex_dynamic_qr/qr/vcard/$1';
$route['q/(:any)']           = 'perfex_dynamic_qr/qr/route/$1';
