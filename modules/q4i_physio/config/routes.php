<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Physiotherapy Self-Booking & Patient Home Exercise QR Portal (multi-tenant safe)
$route['physio']                = 'q4i_physio/physio_public/index';
$route['physio/book']           = 'q4i_physio/physio_public/book';
$route['physio/portal/(:any)']  = 'q4i_physio/physio_public/portal/$1';
$route['physio/log_home']       = 'q4i_physio/physio_public/log_home';
