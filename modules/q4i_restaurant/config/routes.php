<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public shareable 702 Restaurant & Lounge interactive demo (MUST stay above dine/(:any))
$route['demo/702']                   = 'q4i_restaurant/demo/index';
$route['dine/demo-702']              = 'q4i_restaurant/demo/index';

// Public digital menu and QR table ordering routes (tenant-safe across path, subdomain, and custom domain)
$route['dine']                       = 'q4i_restaurant/menu/index';
$route['dine/order/(:any)']         = 'q4i_restaurant/menu/status/$1';
$route['dine/submit_feedback/(:any)']= 'q4i_restaurant/menu/submit_feedback/$1';
$route['dine/submit_order']         = 'q4i_restaurant/menu/submit_order';
$route['dine/pay_order/(:any)']     = 'q4i_restaurant/menu/pay_order/$1';
$route['dine/(:any)']               = 'q4i_restaurant/menu/table/$1';
