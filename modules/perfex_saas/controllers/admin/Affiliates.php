<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Affiliates extends AdminController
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
        if (!staff_can('view', 'perfex_saas_settings') && !staff_can('view', 'perfex_saas_packages')) {
            return access_denied('perfex_saas_settings');
        }

        $data['title']      = _l('perfex_saas_q4i_affiliates');
        $data['affiliates'] = $this->perfex_saas_growth_model->get_affiliates();
        $data['payouts']    = $this->perfex_saas_growth_model->get_all_payouts();
        $data['currency']   = get_base_currency();

        $this->load->view('affiliates/manage', $data);
    }

    public function save_settings()
    {
        if (!staff_can('edit', 'perfex_saas_settings')) {
            return access_denied('perfex_saas_settings');
        }

        if ($this->input->post()) {
            $post = $this->input->post(null, true);
            update_option('q4i_saas_affiliate_enabled', isset($post['q4i_saas_affiliate_enabled']) ? '1' : '0');
            update_option('q4i_saas_affiliate_commission_type', ($post['q4i_saas_affiliate_commission_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent');
            update_option('q4i_saas_affiliate_commission_rate', (string) max(0, (float) ($post['q4i_saas_affiliate_commission_rate'] ?? 20)));
            update_option('q4i_saas_affiliate_recurring', isset($post['q4i_saas_affiliate_recurring']) ? '1' : '0');
            update_option('q4i_saas_affiliate_min_payout', (string) max(0, (float) ($post['q4i_saas_affiliate_min_payout'] ?? 5000)));
            update_option('q4i_saas_affiliate_auto_apply', isset($post['q4i_saas_affiliate_auto_apply']) ? '1' : '0');

            set_alert('success', _l('settings_updated'));
        }

        return redirect(admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates'));
    }

    public function payout_action($id, $action)
    {
        if (!staff_can('edit', 'perfex_saas_settings')) {
            return access_denied('perfex_saas_settings');
        }

        if (!in_array($action, ['approve', 'decline'], true)) {
            return redirect(admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates'));
        }

        $note = trim((string) $this->input->post('admin_note', true));
        if ($this->perfex_saas_growth_model->process_payout((int) $id, $action, $note)) {
            set_alert('success', _l('updated_successfully', _l('perfex_saas_q4i_aff_payout')));
        } else {
            set_alert('danger', _l('perfex_saas_error_completing_action'));
        }

        return redirect(admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates'));
    }

    public function toggle_affiliate($id)
    {
        if (!staff_can('edit', 'perfex_saas_settings')) {
            return access_denied('perfex_saas_settings');
        }

        $aff = $this->db->where('id', (int) $id)->get(perfex_saas_table('affiliates'))->row();
        if ($aff) {
            $newStatus = (int) $aff->status === 1 ? 0 : 1;
            $this->db->where('id', (int) $id)->update(perfex_saas_table('affiliates'), ['status' => $newStatus]);
            set_alert('success', _l('updated_successfully', _l('perfex_saas_q4i_affiliates')));
        }

        return redirect(admin_url(PERFEX_SAAS_ROUTE_NAME . '/affiliates'));
    }
}
