<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Hotel & Short-Let Direct Booking & Guest Digital Stay Pass routes
$route['stay']              = 'q4i_hotel/stay_public/index';
$route['stay/book']         = 'q4i_hotel/stay_public/book';
$route['stay/pass/(:any)']  = 'q4i_hotel/stay_public/pass/$1';
