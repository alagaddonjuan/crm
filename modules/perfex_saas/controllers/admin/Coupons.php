<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Coupons extends AdminController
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
        if (!staff_can('view', 'perfex_saas_packages')) {
            return access_denied('perfex_saas_packages');
        }

        $data['title']    = _l('perfex_saas_q4i_coupons');
        $data['coupons']  = $this->perfex_saas_growth_model->get_coupons();
        $data['packages'] = $this->perfex_saas_model->packages();
        $data['currency'] = get_base_currency();

        $this->load->view('coupons/manage', $data);
    }

    public function save()
    {
        if (!staff_can('edit', 'perfex_saas_packages') && !staff_can('create', 'perfex_saas_packages')) {
            return access_denied('perfex_saas_packages');
        }

        if ($this->input->post()) {
            $id   = (int) $this->input->post('id', true);
            $post = $this->input->post(null, true);
            $ok   = $this->perfex_saas_growth_model->save_coupon($post, $id);

            if ($ok) {
                set_alert('success', _l($id > 0 ? 'updated_successfully' : 'added_successfully', _l('perfex_saas_q4i_coupon')));
            } else {
                set_alert('danger', _l('perfex_saas_error_completing_action'));
            }
        }

        return redirect(admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons'));
    }

    public function toggle($id)
    {
        if (!staff_can('edit', 'perfex_saas_packages')) {
            return access_denied('perfex_saas_packages');
        }

        $coupon = $this->perfex_saas_growth_model->get_coupon((int) $id);
        if ($coupon) {
            $newStatus = (int) $coupon->status === 1 ? 0 : 1;
            $this->db->where('id', (int) $id)->update(perfex_saas_table('coupons'), ['status' => $newStatus]);
            set_alert('success', _l('updated_successfully', _l('perfex_saas_q4i_coupon')));
        }

        return redirect(admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons'));
    }

    public function delete($id)
    {
        if (!staff_can('delete', 'perfex_saas_packages')) {
            return access_denied('perfex_saas_packages');
        }

        if ($this->perfex_saas_growth_model->delete_coupon((int) $id)) {
            set_alert('success', _l('deleted', _l('perfex_saas_q4i_coupon')));
        }

        return redirect(admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons'));
    }
}
