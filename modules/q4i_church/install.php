<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->helper('q4i_church/q4i_church');

q4i_church_install_schema($CI);
q4i_church_seed_defaults($CI);
