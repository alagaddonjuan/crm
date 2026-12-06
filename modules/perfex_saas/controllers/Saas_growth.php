<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Saas_growth extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        if (perfex_saas_is_tenant() || !is_client_logged_in() || !perfex_saas_client_can_use_saas()) {
            redirect(site_url('clients'));
        }
        $this->load->model('perfex_saas/perfex_saas_growth_model');
    }

    /**
     * Apply a coupon code to the current unpaid SaaS invoice or save for upcoming checkout.
     *
     * @return void
     */
    public function apply_coupon()
    {
        $clientId = (int) get_client_user_id();
        $code     = strtoupper(trim((string) $this->input->post('coupon_code', true)));
        $redirect = $this->input->post('redirect_url', true) ?: site_url('clients?subscription');

        if ($code === '') {
            set_alert('warning', _l('perfex_saas_q4i_coupon_invalid'));
            redirect($redirect);
            return;
        }

        $invoice = $this->perfex_saas_model->get_company_invoice($clientId);
        if ($invoice && !empty($invoice->id) && empty($invoice->on_trial) && !in_array((int) $invoice->status, [2, 5], true)) {
            $res = $this->perfex_saas_growth_model->apply_coupon_to_invoice((int) $invoice->id, $code, $clientId);
            set_alert($res['ok'] ? 'success' : 'danger', $res['message']);
            redirect($redirect);
            return;
        }

        $check = $this->perfex_saas_growth_model->validate_coupon($code, null, $clientId);
        if (!$check['valid']) {
            set_alert('danger', $check['error']);
            redirect($redirect);
            return;
        }

        $this->session->set_userdata('q4i_saas_coupon_code', $check['coupon']->code);
        perfex_saas_get_or_save_client_metadata($clientId, ['active_coupon_code' => $check['coupon']->code]);
        set_alert('success', _l('perfex_saas_q4i_coupon_saved_for_checkout', $check['coupon']->code));
        redirect($redirect);
    }

    public function remove_coupon()
    {
        $clientId = (int) get_client_user_id();
        $redirect = $this->input->get('redirect_url', true) ?: site_url('clients?subscription');

        $this->session->unset_userdata('q4i_saas_coupon_code');
        perfex_saas_get_or_save_client_metadata($clientId, ['active_coupon_code' => '']);
        set_alert('info', _l('perfex_saas_q4i_coupon_removed'));
        redirect($redirect);
    }

    /**
     * Client Portal Affiliate & Referral Wallet Dashboard.
     *
     * @return void
     */
    public function affiliate()
    {
        $clientId = (int) get_client_user_id();
        $details  = $this->perfex_saas_growth_model->get_client_affiliate_details($clientId);
        $invoice  = $this->perfex_saas_model->get_company_invoice($clientId);

        $data['title']          = _l('perfex_saas_q4i_aff_portal_title');
        $data['affiliate']      = $details['affiliate'];
        $data['referrals']      = $details['referrals'];
        $data['commissions']    = $details['commissions'];
        $data['payouts']        = $details['payouts'];
        $data['invoice']        = $invoice;
        $data['currency']       = get_base_currency();
        $data['min_payout']     = (float) (get_option('q4i_saas_affiliate_min_payout') ?: 5000);
        $data['referral_link']  = site_url('authentication/register?ref=' . $details['affiliate']->referral_code);

        $this->data($data);
        $this->view('client/affiliate');
        $this->layout();
    }

    public function save_bank()
    {
        if ($this->input->post()) {
            $clientId = (int) get_client_user_id();
            $this->perfex_saas_growth_model->update_affiliate_bank($clientId, $this->input->post(null, true));
            set_alert('success', _l('updated_successfully', _l('perfex_saas_q4i_aff_bank_details')));
        }

        redirect(site_url('clients/saas_growth/affiliate'));
    }

    public function apply_credit()
    {
        $clientId = (int) get_client_user_id();
        $invoice  = $this->perfex_saas_model->get_company_invoice($clientId);
        $redirect = $this->input->post('redirect_url', true) ?: site_url('clients/saas_growth/affiliate');

        if (!$invoice || empty($invoice->id) || !empty($invoice->on_trial)) {
            set_alert('warning', _l('perfex_saas_q4i_coupon_invoice_ineligible'));
            redirect($redirect);
            return;
        }

        $res = $this->perfex_saas_growth_model->apply_credit_to_invoice($clientId, (int) $invoice->id);
        set_alert($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect($redirect);
    }

    public function request_payout()
    {
        if ($this->input->post()) {
            $clientId = (int) get_client_user_id();
            $amount   = (float) $this->input->post('amount', true);
            $res      = $this->perfex_saas_growth_model->request_payout($clientId, $amount);
            set_alert($res['ok'] ? 'success' : 'danger', $res['message']);
        }

        redirect(site_url('clients/saas_growth/affiliate'));
    }
}
