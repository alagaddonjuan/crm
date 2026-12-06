<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Patient Appointment Booking & OPD Queue Ticket Pass (multi-tenant safe)
$route['clinic']                  = 'q4i_clinic/clinic_public/index';
$route['clinic/book']             = 'q4i_clinic/clinic_public/book';
$route['clinic/ticket/(:any)']    = 'q4i_clinic/clinic_public/ticket/$1';
