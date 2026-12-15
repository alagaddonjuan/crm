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
     * Client-side Transaction Clarification Thread reply & receipt/checklist upload (/tax/portal_note).
     *
     * @return void
     */
    public function portal_note()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $token = trim((string) $this->input->post('portal_token', true));
        $cl    = $this->acc_model->get_client_by_portal_token($token);
        if (!$cl) {
            show_404();
        }

        $savedFile = '';
        if (!empty($_FILES['note_file']['name'])) {
            $destDir = q4i_accounting_upload_path('ocr');
            $ext     = strtolower(pathinfo($_FILES['note_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'xlsx', 'xls', 'csv', 'png', 'jpg', 'jpeg', 'webp'], true)) {
                $fileName = 'portal_' . (int) $cl->id . '_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
                $absPath  = $destDir . $fileName;
                if (@move_uploaded_file($_FILES['note_file']['tmp_name'], $absPath)) {
                    $savedFile = $fileName;
                    if (in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp'], true)) {
                        try {
                            $this->acc_model->ocr()->enqueueDocument((int) $cl->id, $absPath, '', 'portal');
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }
        }

        $noteId = (int) $this->input->post('resolve_note_id');
        try {
            $this->acc_model->add_portal_note([
                'acc_client_id'      => (int) $cl->id,
                'period_label'       => trim((string) $this->input->post('period_label', true)) ?: date('M Y'),
                'item_type'          => trim((string) $this->input->post('item_type', true)) ?: 'clarification',
                'title'              => trim((string) $this->input->post('title', true)) ?: 'Client Clarification Reply',
                'linked_bank_txn_id' => (int) $this->input->post('linked_bank_txn_id'),
                'author_type'        => 'client',
                'author_name'        => $cl->contact_name ?: $cl->entity_name,
                'message'            => trim((string) $this->input->post('message', true)) ?: ($savedFile ? 'Uploaded supporting document.' : ''),
                'attachment_file'    => $savedFile,
            ]);
            if ($noteId > 0) {
                $this->acc_model->resolve_portal_note($noteId);
            }
        } catch (\Throwable $e) {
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
