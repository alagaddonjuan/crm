<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once(__DIR__ . '/helpers/q4i_lounge_helper.php');

$CI = &get_instance();
q4i_lounge_install_schema($CI);
q4i_lounge_seed_defaults($CI);
