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

    /**
     * Master-context HMAC-verified AI Credit Pack checkout endpoint for SaaS tenants (/tax/ai_topup).
     *
     * @return void
     */
    public function ai_topup()
    {
        if (function_exists('perfex_saas_is_tenant') && perfex_saas_is_tenant()) {
            show_404();
        }
        $walletId = (int) $this->input->get('w');
        $clientId = (int) $this->input->get('c');
        $packKey  = trim((string) $this->input->get('p', true));
        $slug     = trim((string) $this->input->get('s', true));
        $ts       = (int) $this->input->get('t');
        $sig      = trim((string) $this->input->get('sig', true));

        $secret   = defined('APP_ENC_KEY') && APP_ENC_KEY !== '' ? APP_ENC_KEY : 'q4i_saas_topup_hmac';
        $expected = hash_hmac('sha256', "{$walletId}|{$clientId}|{$packKey}|{$slug}|{$ts}", $secret);
        if (!hash_equals($expected, $sig) || abs(time() - $ts) > 900 || $walletId <= 0 || $clientId <= 0) {
            show_error('Invalid or expired AI token checkout request.', 403);
        }

        $res = $this->acc_model->ai_wallet()->createTopupInvoice($packKey, $clientId, $slug);
        $this->load->model('invoices_model');
        $inv = $this->invoices_model->get((int) $res['invoice_id']);
        if ($inv && !empty($inv->hash)) {
            redirect(site_url('invoice/' . (int) $inv->id . '/' . $inv->hash));
        }
        redirect(site_url('clients/invoices'));
    }
}
