<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Public Creator Media Kit, Sponsorship Inquiry & Client Cut-Review Portal (multi-tenant safe)
$route['creator']                     = 'q4i_creator/creator_public/index';
$route['creator/kit/(:any)']          = 'q4i_creator/creator_public/kit/$1';
$route['creator/inquire']             = 'q4i_creator/creator_public/inquire';
$route['creator/review/(:any)']       = 'q4i_creator/creator_public/review/$1';
$route['creator/add_revision']        = 'q4i_creator/creator_public/add_revision';
$route['creator/approve_deliverable'] = 'q4i_creator/creator_public/approve_deliverable';
