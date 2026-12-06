<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->helper('q4i_beauty/q4i_beauty');

q4i_beauty_install_schema($CI);
q4i_beauty_seed_defaults($CI);
