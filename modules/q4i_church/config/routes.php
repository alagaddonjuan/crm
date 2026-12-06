<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Church Online Giving, First-Timer Connect Card & Member QR Portal (multi-tenant safe)
$route['church']               = 'q4i_church/church_public/index';
$route['church/give']          = 'q4i_church/church_public/give';
$route['church/first_timer']   = 'q4i_church/church_public/first_timer';
$route['church/portal/(:any)'] = 'q4i_church/church_public/portal/$1';
