<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->helper('q4i_physio/q4i_physio');

q4i_physio_install_schema($CI);
q4i_physio_seed_defaults($CI);
