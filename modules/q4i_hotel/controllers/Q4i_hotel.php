<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_hotel extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        $this->load->helper('q4i_hotel/q4i_hotel');
        $this->load->model('q4i_hotel/q4i_hotel_model', 'htl_model');
    }

    public function index()
    {
        return $this->desk();
    }

    /**
     * Visual Front Desk Calendar Tape Chart & Quick Booking.
     *
     * @return void
     */
    public function desk()
    {
        $start = trim((string) $this->input->get('start', true)) ?: date('Y-m-d');
        $data['title']      = _l('q4i_htl_desk');
        $data['settings']   = q4i_hotel_get_settings();
        $data['tape']       = $this->htl_model->get_tape_chart_data($start, 10);
        $data['start_date'] = $start;
        $data['room_types'] = $this->htl_model->get_room_types(true);
        $data['rooms']      = $this->htl_model->get_rooms();
        $data['arrivals']   = $this->htl_model->get_reservations('confirmed');
        $data['in_house']   = $this->htl_model->get_reservations('checked_in');
        $this->load->view('q4i_hotel/desk', $data);
    }

    public function reservations()
    {
        $status = trim((string) $this->input->get('status', true));
        $data['title']         = _l('q4i_htl_reservations');
        $data['settings']      = q4i_hotel_get_settings();
        $data['reservations']  = $this->htl_model->get_reservations($status);
        $data['room_types']    = $this->htl_model->get_room_types(true);
        $data['rooms']         = $this->htl_model->get_rooms();
        $data['filter_status'] = $status;
        $this->load->view('q4i_hotel/reservations', $data);
    }

    public function create_reservation()
    {
        if (staff_cant('create', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $res = $this->htl_model->create_reservation($post);
            set_alert('success', 'Reservation #' . $res->res_code . ' created.');
            redirect(admin_url('q4i_hotel/folio/' . (int) $res->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_hotel/desk'));
        }
    }

    public function folio($resId)
    {
        $res = $this->htl_model->get_reservation((int) $resId);
        if (!$res) {
            show_404();
        }
        $data['title']      = 'Guest Folio #' . $res->res_code;
        $data['settings']   = q4i_hotel_get_settings();
        $data['res']        = $res;
        $data['rooms']      = $this->htl_model->get_rooms((int) $res->room_type_id);
        $data['rest_ready'] = q4i_hotel_restaurant_available();
        $data['lng_ready']  = q4i_hotel_lounge_available();
        $data['open_rest_orders'] = $data['rest_ready'] ? $this->htl_model->get_open_restaurant_orders_for_folio() : [];
        $data['open_lounge_tabs'] = $data['lng_ready'] ? $this->htl_model->get_open_lounge_tabs_for_folio() : [];
        $this->load->view('q4i_hotel/folio', $data);
    }

    public function check_in($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $post   = $this->input->post(null, true);
            $idFile = $this->handle_upload('guest_id_image', 'guest_ids');
            $this->htl_model->check_in((int) $resId, (int) ($post['room_id'] ?? 0), $post, $idFile);
            set_alert('success', 'Guest checked in and room marked occupied.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    public function check_out($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $allowUnpaid = !empty($this->input->post('allow_unpaid'));
            $this->htl_model->check_out((int) $resId, $allowUnpaid);
            set_alert('success', 'Guest checked out. Housekeeping turnover task automatically created.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    public function cancel_reservation($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        $this->htl_model->cancel_reservation((int) $resId);
        set_alert('success', 'Reservation cancelled.');
        redirect(admin_url('q4i_hotel/reservations'));
    }

    public function add_charge($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $this->htl_model->add_folio_charge((int) $resId, $this->input->post(null, true));
            set_alert('success', 'Folio charge posted.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    public function record_payment($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $this->htl_model->record_payment((int) $resId, $this->input->post(null, true));
            set_alert('success', 'Payment recorded on guest folio.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    public function settle_caution($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $this->htl_model->settle_caution_deposit(
                (int) $resId,
                (float) ($post['damage_deduction'] ?? 0),
                (string) ($post['refund_method'] ?? 'bank_transfer'),
                (string) ($post['damage_note'] ?? '')
            );
            set_alert('success', 'Caution deposit settled cleanly.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    public function charge_rest_order($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $restOrderId = (int) $this->input->post('rest_order_id');
            $this->htl_model->charge_restaurant_order_to_room((int) $resId, $restOrderId);
            set_alert('success', 'Restaurant order transferred onto guest room folio.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    public function charge_lounge_tab($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $tabId = (int) $this->input->post('lounge_tab_id');
            $this->htl_model->charge_lounge_tab_to_room((int) $resId, $tabId);
            set_alert('success', 'Lounge VIP tab transferred onto guest room folio.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    public function sync_invoice($resId)
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        $inv = $this->htl_model->sync_perfex_invoice((int) $resId);
        set_alert($inv ? 'success' : 'danger', $inv ? ('Linked Perfex Invoice ' . format_invoice_number($inv->id)) : 'Could not create invoice.');
        redirect(admin_url('q4i_hotel/folio/' . (int) $resId));
    }

    /* =========================================================================
     * ROOM TYPES, ROOMS & HOUSEKEEPING BOARD
     * ====================================================================== */

    public function rooms()
    {
        $data['title']      = _l('q4i_htl_rooms');
        $data['settings']   = q4i_hotel_get_settings();
        $data['room_types'] = $this->htl_model->get_room_types();
        $data['rooms']      = $this->htl_model->get_rooms();
        $this->load->view('q4i_hotel/rooms', $data);
    }

    public function save_room_type()
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $img = $this->handle_upload('image', 'rooms');
            $this->htl_model->save_room_type($this->input->post(null, true), $img);
            set_alert('success', _l('q4i_htl_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/rooms'));
    }

    public function save_room()
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        try {
            $this->htl_model->save_room($this->input->post(null, true));
            set_alert('success', _l('q4i_htl_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_hotel/rooms'));
    }

    public function housekeeping()
    {
        $data['title']    = _l('q4i_htl_housekeeping');
        $data['settings'] = q4i_hotel_get_settings();
        $data['rooms']    = $this->htl_model->get_rooms();
        $data['logs']     = $this->htl_model->get_housekeeping_tasks();
        $this->load->view('q4i_hotel/housekeeping', $data);
    }

    public function update_hk_status()
    {
        if (staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        $post = $this->input->post(null, true);
        $this->htl_model->update_room_housekeeping(
            (int) ($post['room_id'] ?? 0),
            (string) ($post['housekeeping_status'] ?? 'clean'),
            (string) ($post['assigned_staff_name'] ?? ''),
            (string) ($post['notes'] ?? '')
        );
        set_alert('success', 'Room housekeeping status updated.');
        redirect(admin_url('q4i_hotel/housekeeping'));
    }

    /* =========================================================================
     * SETTINGS & 3-MODE PRESETS
     * ====================================================================== */

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        if ($this->input->post()) {
            $post = $this->input->post(null, true);
            $keys = [
                'q4i_htl_property_mode',
                'q4i_htl_enable_housekeeping',
                'q4i_htl_enable_folio_bridge',
                'q4i_htl_enable_public_booking',
                'q4i_htl_require_caution_deposit',
                'q4i_htl_default_caution_deposit',
                'q4i_htl_default_cleaning_fee',
                'q4i_htl_weekend_multiplier_pct',
                'q4i_htl_vat_pct',
                'q4i_htl_check_in_time',
                'q4i_htl_check_out_time',
                'q4i_htl_walkin_client_id',
            ];
            foreach ($keys as $k) {
                update_option($k, isset($post[$k]) ? trim((string) $post[$k]) : '0');
            }
            update_option('q4i_htl_active_preset', 'custom');
            update_option('q4i_htl_onboarding_done', '1');
            set_alert('success', _l('q4i_htl_saved'));
            redirect(admin_url('q4i_hotel/settings'));
        }

        $data['title']      = _l('q4i_htl_settings');
        $data['settings']   = q4i_hotel_get_settings();
        $data['presets']    = q4i_hotel_presets();
        $data['rest_ready'] = q4i_hotel_restaurant_available();
        $data['lng_ready']  = q4i_hotel_lounge_available();
        $data['clients']    = $this->db->select('userid, company')->where('active', 1)->order_by('company', 'ASC')->limit(200)->get(db_prefix() . 'clients')->result();
        $this->load->view('q4i_hotel/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_HOTEL_MODULE_NAME)) {
            access_denied(Q4I_HOTEL_MODULE_NAME);
        }
        $preset = trim((string) $this->input->post('preset', true));
        $ok = q4i_hotel_apply_preset($preset);
        set_alert($ok ? 'success' : 'danger', $ok ? _l('q4i_htl_saved') : 'Unknown preset.');
        redirect(admin_url('q4i_hotel/desk'));
    }

    private function handle_upload($fieldName, $subdir)
    {
        if (empty($_FILES[$fieldName]['name']) || (int) ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $dir = q4i_hotel_upload_path($subdir);
        $ext = strtolower(pathinfo((string) $_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            throw new \RuntimeException('Allowed file formats: JPG, PNG, WEBP, PDF.');
        }
        $filename = $subdir . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dir . $filename)) {
            throw new \RuntimeException('Failed to upload file.');
        }
        return $filename;
    }
}
