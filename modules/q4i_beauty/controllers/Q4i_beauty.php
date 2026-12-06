<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_beauty extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        $this->load->helper('q4i_beauty/q4i_beauty');
        $this->load->model('q4i_beauty/q4i_beauty_model', 'bty_model');
    }

    public function index()
    {
        return $this->calendar();
    }

    public function calendar()
    {
        $date   = trim((string) $this->input->get('date', true)) ?: date('Y-m-d');
        $status = trim((string) $this->input->get('status', true));

        $data['title']        = _l('q4i_bty_calendar');
        $data['settings']     = q4i_beauty_get_settings();
        $data['appointments'] = $this->bty_model->get_appointments($date, $status);
        $data['clients']      = $this->bty_model->get_clients();
        $data['services']     = $this->bty_model->get_services(true);
        $data['stylists']     = $this->bty_model->get_stylists(true);
        $data['rooms']        = $this->bty_model->get_rooms(true);
        $data['filter_date']  = $date;
        $data['filter_status']= $status;
        $this->load->view('q4i_beauty/calendar', $data);
    }

    public function create_appointment()
    {
        if (staff_cant('create', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $appt = $this->bty_model->create_appointment($this->input->post(null, true));
            set_alert('success', 'Booking #' . $appt->appt_code . ' confirmed.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/calendar'));
    }

    public function update_appointment_status()
    {
        if (staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $this->bty_model->update_appointment_status(
                (int) $this->input->post('appt_id'),
                trim((string) $this->input->post('status', true))
            );
            set_alert('success', 'Booking status updated.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/calendar'));
    }

    public function clients()
    {
        $search = trim((string) $this->input->get('q', true));
        $data['title']    = _l('q4i_bty_clients');
        $data['settings'] = q4i_beauty_get_settings();
        $data['clients']  = $this->bty_model->get_clients($search);
        $data['search']   = $search;
        $this->load->view('q4i_beauty/clients', $data);
    }

    public function save_client()
    {
        if (staff_cant('create', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $cl = $this->bty_model->save_client($this->input->post(null, true));
            set_alert('success', 'Client ' . $cl->full_name . ' (' . $cl->beauty_code . ') saved.');
            redirect(admin_url('q4i_beauty/client_profile/' . (int) $cl->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_beauty/clients'));
        }
    }

    public function client_profile($clientId)
    {
        $client = $this->bty_model->get_client_profile((int) $clientId);
        if (!$client) {
            show_404();
        }
        $data['title']    = $client->full_name . ' (' . $client->beauty_code . ')';
        $data['settings'] = q4i_beauty_get_settings();
        $data['client']   = $client;
        $data['stylists'] = $this->bty_model->get_stylists(true);
        $data['packages'] = $this->bty_model->get_package_templates(true);
        $this->load->view('q4i_beauty/client_profile', $data);
    }

    public function add_formula()
    {
        if (staff_cant('create', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['client_id'] ?? 0);
        try {
            if (!empty($_FILES['look_photo']['name'])) {
                $destDir = q4i_beauty_upload_path('looks');
                $ext     = strtolower(pathinfo($_FILES['look_photo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                    $fileName = 'look_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
                    if (@move_uploaded_file($_FILES['look_photo']['tmp_name'], $destDir . $fileName)) {
                        $post['look_photo'] = $fileName;
                    }
                }
            }
            $this->bty_model->add_client_formula($post);
            set_alert('success', 'Beauty formulation & look entry saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/client_profile/' . $clientId));
    }

    public function pos()
    {
        $data['title']            = _l('q4i_bty_pos_packages');
        $data['settings']         = q4i_beauty_get_settings();
        $data['clients']          = $this->bty_model->get_clients();
        $data['services']         = $this->bty_model->get_services(true);
        $data['stylists']         = $this->bty_model->get_stylists(true);
        $data['retail_products']  = $this->bty_model->get_retail_products();
        $data['warehouse_ready']  = q4i_beauty_warehouse_available();
        $data['package_plans']    = $this->bty_model->get_package_templates(true);
        $data['client_packages']  = $this->bty_model->get_client_packages();
        $data['tickets']          = $this->bty_model->get_tickets();
        $data['prefill_appt_id']  = (int) $this->input->get('appt_id');
        $this->load->view('q4i_beauty/pos', $data);
    }

    public function record_checkout()
    {
        if (staff_cant('create', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $retail = [];
            foreach ((array) ($post['retail_item_id'] ?? []) as $idx => $itemId) {
                $retail[] = [
                    'warehouse_item_id' => (int) $itemId,
                    'qty'               => (int) ($post['retail_qty'][$idx] ?? 0),
                ];
            }
            $post['retail_items'] = $retail;

            $ticket = $this->bty_model->record_checkout($post);
            set_alert('success', 'Checkout #' . $ticket->ticket_code . ' recorded (Net ' . q4i_beauty_money($ticket->net_payable) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/pos'));
    }

    public function enroll_package()
    {
        if (staff_cant('create', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        $post = $this->input->post(null, true);
        try {
            $pack = $this->bty_model->enroll_client_package($post);
            set_alert('success', 'Client package #' . $pack->enrollment_code . ' enrolled.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        if (!empty($post['return_profile']) && !empty($post['client_id'])) {
            redirect(admin_url('q4i_beauty/client_profile/' . (int) $post['client_id']));
        }
        redirect(admin_url('q4i_beauty/pos'));
    }

    public function commissions()
    {
        $status = trim((string) $this->input->get('status', true));
        $data['title']         = _l('q4i_bty_commissions');
        $data['settings']      = q4i_beauty_get_settings();
        $data['commissions']   = $this->bty_model->get_commissions($status);
        $data['filter_status'] = $status;
        $this->load->view('q4i_beauty/commissions', $data);
    }

    public function pay_commission($commissionId)
    {
        if (!is_admin() && staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        $this->bty_model->mark_commission_paid((int) $commissionId);
        set_alert('success', 'Stylist commission marked paid.');
        redirect(admin_url('q4i_beauty/commissions'));
    }

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        $data['title']         = _l('q4i_bty_settings');
        $data['settings']      = q4i_beauty_get_settings();
        $data['presets']       = q4i_beauty_presets();
        $data['services']      = $this->bty_model->get_services(false);
        $data['stylists']      = $this->bty_model->get_stylists(false);
        $data['rooms']         = $this->bty_model->get_rooms(false);
        $data['package_plans'] = $this->bty_model->get_package_templates(false);
        $this->load->view('q4i_beauty/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        $key = trim((string) $this->input->post('preset_key', true));
        if (q4i_beauty_apply_preset($key)) {
            set_alert('success', 'Salon / Spa mode switched cleanly.');
        } else {
            set_alert('danger', 'Unknown preset mode.');
        }
        redirect(admin_url('q4i_beauty/settings'));
    }

    public function save_service()
    {
        if (!is_admin() && staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $this->bty_model->save_service($this->input->post(null, true));
            set_alert('success', 'Beauty service saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/settings'));
    }

    public function save_stylist()
    {
        if (!is_admin() && staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $this->bty_model->save_stylist($this->input->post(null, true));
            set_alert('success', 'Stylist / Specialist saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/settings'));
    }

    public function save_room()
    {
        if (!is_admin() && staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $this->bty_model->save_room($this->input->post(null, true));
            set_alert('success', 'Chair / Treatment room added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/settings'));
    }

    public function save_package_template()
    {
        if (!is_admin() && staff_cant('edit', Q4I_BEAUTY_MODULE_NAME)) {
            access_denied(Q4I_BEAUTY_MODULE_NAME);
        }
        try {
            $this->bty_model->save_package_template($this->input->post(null, true));
            set_alert('success', 'Bridal / Spa package plan saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_beauty/settings'));
    }
}
