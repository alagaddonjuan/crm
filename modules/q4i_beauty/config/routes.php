<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Salon / Spa Booking & VIP Loyalty QR Pass (multi-tenant safe)
$route['beauty']             = 'q4i_beauty/beauty_public/index';
$route['beauty/book']        = 'q4i_beauty/beauty_public/book';
$route['beauty/pass/(:any)'] = 'q4i_beauty/beauty_public/pass/$1';
