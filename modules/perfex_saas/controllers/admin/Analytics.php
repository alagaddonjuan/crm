<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Analytics extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (perfex_saas_is_tenant()) {
            show_404();
        }
        $this->load->model('perfex_saas/perfex_saas_growth_model');
    }

    public function index()
    {
        if (!staff_can('view', 'perfex_saas_dashboard') && !staff_can('view', 'perfex_saas_packages')) {
            return access_denied('perfex_saas_dashboard');
        }

        $data['title']     = _l('perfex_saas_q4i_analytics');
        $data['analytics'] = $this->perfex_saas_growth_model->get_analytics_summary();
        $data['currency']  = get_base_currency();

        $this->load->view('analytics/index', $data);
    }
}
