<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->helper('q4i_accounting/q4i_accounting');

q4i_accounting_install_schema($CI);
q4i_accounting_seed_defaults($CI);
