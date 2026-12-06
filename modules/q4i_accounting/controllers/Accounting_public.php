<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Accounting_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_accounting/q4i_accounting');
        $this->load->model('q4i_accounting/q4i_accounting_model', 'acc_model');
    }

    public function index()
    {
        $data['company_name'] = get_option('companyname') ?: 'Q4I Tax & Audit Advisory';
        $this->load->view('q4i_accounting/public/landing', $data);
    }

    /**
     * Public Client Tax Compliance & Audit PBC Upload Portal (/tax/portal/{token}).
     *
     * @param string $token
     * @return void
     */
    public function portal($token = '')
    {
        $client = $this->acc_model->get_client_by_portal_token($token);
        if (!$client) {
            show_404();
        }
        $data['client']       = $client;
        $data['settings']     = q4i_accounting_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Tax & Audit Advisory';
        $this->load->view('q4i_accounting/public/portal', $data);
    }

    public function upload_pbc()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $token = trim((string) $this->input->post('portal_token', true));
        $wpId  = (int) $this->input->post('workpaper_id');
        $cl    = $this->acc_model->get_client_by_portal_token($token);
        if (!$cl) {
            show_404();
        }

        if (!empty($_FILES['pbc_file']['name'])) {
            $destDir = q4i_accounting_upload_path('pbc');
            $ext     = strtolower(pathinfo($_FILES['pbc_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'xlsx', 'xls', 'csv', 'png', 'jpg', 'jpeg', 'zip'], true)) {
                $fileName = 'pbc_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
                if (@move_uploaded_file($_FILES['pbc_file']['tmp_name'], $destDir . $fileName)) {
                    $this->acc_model->submit_pbc_file($wpId, $fileName);
                }
            }
        }
        redirect(site_url('tax/portal/' . $cl->portal_token . '?uploaded=1'));
    }
}
