<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->helper('q4i_devagency/q4i_devagency');

q4i_devagency_install_schema($CI);
q4i_devagency_seed_defaults($CI);
