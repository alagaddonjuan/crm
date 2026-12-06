<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_accounting extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $this->load->helper('q4i_accounting/q4i_accounting');
        $this->load->model('q4i_accounting/q4i_accounting_model', 'acc_model');
    }

    public function index()
    {
        return $this->filings();
    }

    public function filings()
    {
        $status = trim((string) $this->input->get('status', true));
        $data['title']         = _l('q4i_acc_filings');
        $data['settings']      = q4i_accounting_get_settings();
        $data['filings']       = $this->acc_model->get_filings($status);
        $data['clients']       = $this->acc_model->get_acc_clients();
        $data['filter_status'] = $status;
        $this->load->view('q4i_accounting/filings', $data);
    }

    public function add_filing()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $f = $this->acc_model->add_filing($this->input->post(null, true));
            set_alert('success', 'Compliance filing #' . $f->filing_code . ' added to radar.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/filings'));
    }

    public function mark_filed()
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $this->acc_model->mark_filing_submitted(
            (int) $this->input->post('filing_id'),
            $this->input->post('receipt_reference', true)
        );
        set_alert('success', 'Statutory filing marked Filed with receipt reference.');
        redirect(admin_url('q4i_accounting/filings'));
    }

    public function bill_filing($filingId)
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $invId = $this->acc_model->bill_filing_service((int) $filingId);
            set_alert('success', 'Generated Perfex Filing Invoice #' . $invId . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/filings'));
    }

    public function clients()
    {
        $search = trim((string) $this->input->get('q', true));
        $data['title']    = _l('q4i_acc_clients');
        $data['settings'] = q4i_accounting_get_settings();
        $data['clients']  = $this->acc_model->get_acc_clients($search);
        $data['search']   = $search;
        $this->load->view('q4i_accounting/clients', $data);
    }

    public function save_client()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $cl = $this->acc_model->save_acc_client($this->input->post(null, true));
            set_alert('success', 'Client Entity ' . $cl->entity_name . ' (' . $cl->entity_code . ') saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/clients'));
    }

    public function computations()
    {
        $data['title']        = _l('q4i_acc_computations');
        $data['settings']     = q4i_accounting_get_settings();
        $data['computations'] = $this->acc_model->get_computations();
        $data['clients']      = $this->acc_model->get_acc_clients();
        $this->load->view('q4i_accounting/computations', $data);
    }

    public function save_computation()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $wk = $this->acc_model->save_tax_computation($this->input->post(null, true));
            set_alert('success', 'Tax Worksheet #' . $wk->worksheet_code . ' saved (Total Tax: ' . q4i_accounting_money($wk->total_tax_liability) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/computations'));
    }

    public function engagements()
    {
        $data['title']       = _l('q4i_acc_engagements');
        $data['settings']    = q4i_accounting_get_settings();
        $data['engagements'] = $this->acc_model->get_engagements();
        $data['clients']     = $this->acc_model->get_acc_clients();
        $this->load->view('q4i_accounting/engagements', $data);
    }

    public function create_engagement()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $eng = $this->acc_model->create_engagement($this->input->post(null, true));
            set_alert('success', 'Audit Engagement #' . $eng->engagement_code . ' opened.');
            redirect(admin_url('q4i_accounting/engagement/' . (int) $eng->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_accounting/engagements'));
        }
    }

    public function engagement($engId)
    {
        $eng = $this->acc_model->get_engagement_detail((int) $engId);
        if (!$eng) {
            show_404();
        }
        $data['title']      = $eng->title . ' (' . $eng->engagement_code . ')';
        $data['settings']   = q4i_accounting_get_settings();
        $data['engagement'] = $eng;
        $this->load->view('q4i_accounting/engagement_detail', $data);
    }

    public function add_workpaper()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post  = $this->input->post(null, true);
        $engId = (int) ($post['engagement_id'] ?? 0);
        try {
            $this->acc_model->add_workpaper($post);
            set_alert('success', 'Audit Workpaper & PBC request added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/engagement/' . $engId));
    }

    public function review_workpaper($wpId, $engId, $stage = 'prepared')
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $staff = function_exists('get_staff_full_name') ? get_staff_full_name() : 'Audit Reviewer';
            $this->acc_model->advance_workpaper_review((int) $wpId, $stage, $staff);
            set_alert('success', 'Workpaper stage advanced to ' . strtoupper($stage) . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/engagement/' . (int) $engId));
    }

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $data['title']    = _l('q4i_acc_settings');
        $data['settings'] = q4i_accounting_get_settings();
        $data['presets']  = q4i_accounting_presets();
        $this->load->view('q4i_accounting/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $key = trim((string) $this->input->post('preset_key', true));
        if (q4i_accounting_apply_preset($key)) {
            set_alert('success', 'Accounting / Audit practice profile switched.');
        } else {
            set_alert('danger', 'Unknown preset key.');
        }
        redirect(admin_url('q4i_accounting/settings'));
    }
}
