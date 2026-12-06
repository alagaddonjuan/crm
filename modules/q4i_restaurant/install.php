<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once(__DIR__ . '/helpers/q4i_restaurant_helper.php');

$CI = &get_instance();
q4i_restaurant_install_schema($CI);
q4i_restaurant_seed_defaults($CI);
