<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Nightlife Events, VIP Pass & Bottle Custody Pass routes (multi-tenant safe)
$route['lounge']                = 'q4i_lounge/lounge_public/index';
$route['lounge/event/(:any)']   = 'q4i_lounge/lounge_public/event/$1';
$route['lounge/book_pass']      = 'q4i_lounge/lounge_public/book_pass';
$route['lounge/pass/(:any)']    = 'q4i_lounge/lounge_public/pass/$1';
$route['lounge/bottle/(:any)']  = 'q4i_lounge/lounge_public/bottle/$1';
