<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Church_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_church/q4i_church');
        $this->load->model('q4i_church/q4i_church_model', 'chr_model');
    }

    /**
     * Public Church Online Giving & First-Timer Welcome Card (/church).
     *
     * @return void
     */
    public function index()
    {
        $settings = q4i_church_get_settings();
        if (!$settings['enable_public_give']) {
            show_404();
        }
        $data['settings']     = $settings;
        $data['campuses']     = $this->chr_model->get_campuses(true);
        $data['company_name'] = get_option('companyname') ?: 'Q4I Living Word Ministry';
        $this->load->view('q4i_church/public/give', $data);
    }

    public function give()
    {
        if (!$this->input->post()) {
            show_404();
        }
        try {
            $post = $this->input->post(null, true);
            $post['payment_method'] = 'online';
            $gv = $this->chr_model->record_giving($post);
            if (!empty($gv->perfex_invoice_id) && !empty($gv->invoice_hash)) {
                redirect(site_url('invoice/' . (int) $gv->perfex_invoice_id . '/' . $gv->invoice_hash));
            }
            redirect(site_url('church?given=1'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('church'));
        }
    }

    public function first_timer()
    {
        if (!$this->input->post()) {
            show_404();
        }
        try {
            $post = $this->input->post(null, true);
            $post['membership_stage'] = 'first_timer';
            $m = $this->chr_model->save_member($post);
            redirect(site_url('church/portal/' . $m->portal_token . '?welcome=1'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('church'));
        }
    }

    /**
     * Public Member Giving Statement, Cell Info & Check-In QR Portal (/church/portal/{token}).
     *
     * @param string $token
     * @return void
     */
    public function portal($token = '')
    {
        $member = $this->chr_model->get_member_by_portal_token($token);
        if (!$member) {
            show_404();
        }
        $data['member']       = $member;
        $data['settings']     = q4i_church_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Living Word Ministry';
        $this->load->view('q4i_church/public/portal', $data);
    }
}
