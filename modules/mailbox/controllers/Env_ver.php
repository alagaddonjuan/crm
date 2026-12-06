<?php

defined('BASEPATH') || exit('No direct script access allowed');

class Env_ver extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        show_404();
    }

    public function activate()
    {
        $module_name = $this->input->post('module_name') ?: 'mailbox';
        $res = modules\mailbox\core\Apiinit::pre_validate($module_name, $this->input->post('purchase_key'));
        $res['original_url'] = $this->input->post('original_url') ?: admin_url('modules');
        echo json_encode($res);
    }

    public function upgrade_database()
    {
        $module_name = $this->input->post('module_name') ?: 'mailbox';
        $res = modules\mailbox\core\Apiinit::pre_validate($module_name, $this->input->post('purchase_key'));
        $res['original_url'] = $this->input->post('original_url') ?: admin_url('modules');
        echo json_encode($res);
    }
}
