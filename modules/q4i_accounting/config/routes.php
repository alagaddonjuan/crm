<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Client Tax Filing Status & Audit PBC Document Upload Portal (multi-tenant safe)
$route['tax']               = 'q4i_accounting/accounting_public/index';
$route['tax/portal/(:any)'] = 'q4i_accounting/accounting_public/portal/$1';
$route['tax/upload_pbc']    = 'q4i_accounting/accounting_public/upload_pbc';
$route['tax/portal_note']   = 'q4i_accounting/accounting_public/portal_note';
$route['tax/ai_topup']      = 'q4i_accounting/accounting_public/ai_topup';
