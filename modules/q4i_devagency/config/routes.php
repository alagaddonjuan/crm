<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Client Staging UAT, Milestone Sign-Off & Change Request Portal (multi-tenant safe)
$route['agency']                   = 'q4i_devagency/agency_public/index';
$route['agency/portal/(:any)']     = 'q4i_devagency/agency_public/portal/$1';
$route['agency/approve_milestone'] = 'q4i_devagency/agency_public/approve_milestone';
$route['agency/approve_cr']        = 'q4i_devagency/agency_public/approve_cr';
$route['agency/report_bug']        = 'q4i_devagency/agency_public/report_bug';
