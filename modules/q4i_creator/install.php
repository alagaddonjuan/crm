<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->helper('q4i_creator/q4i_creator');

q4i_creator_install_schema($CI);
q4i_creator_seed_defaults($CI);
