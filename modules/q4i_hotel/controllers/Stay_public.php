<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Stay_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_hotel/q4i_hotel');
        $this->load->model('q4i_hotel/q4i_hotel_model', 'htl_model');
    }

    /**
     * Public Rooms & Short-Let Units Booking Storefront (/stay).
     *
     * @return void
     */
    public function index()
    {
        $settings = q4i_hotel_get_settings();
        if (!$settings['enable_public_booking']) {
            show_404();
        }

        $checkIn  = trim((string) $this->input->get('check_in', true)) ?: date('Y-m-d');
        $checkOut = trim((string) $this->input->get('check_out', true)) ?: date('Y-m-d', strtotime('+1 day'));
        if (strtotime($checkOut) <= strtotime($checkIn)) {
            $checkOut = date('Y-m-d', strtotime($checkIn . ' +1 day'));
        }

        $roomTypes = $this->htl_model->get_room_types(true);
        foreach ($roomTypes as $rt) {
            $free = $this->htl_model->get_available_rooms((int) $rt->id, $checkIn, $checkOut);
            $rt->available_units = count($free);
            $rt->quote = q4i_hotel_compute_stay_pricing(
                $checkIn,
                $checkOut,
                (float) $rt->base_rate,
                $rt->weekend_rate !== null ? (float) $rt->weekend_rate : null,
                $settings['weekend_multiplier_pct']
            );
        }

        $data['room_types']   = $roomTypes;
        $data['check_in']     = $checkIn;
        $data['check_out']    = $checkOut;
        $data['settings']     = $settings;
        $data['company_name'] = get_option('companyname') ?: 'Q4I Hospitality';
        $this->load->view('q4i_hotel/public/book', $data);
    }

    /**
     * Submit Public Direct Stay Reservation & Redirect to Online Checkout (/stay/book).
     *
     * @return void
     */
    public function book()
    {
        if (!$this->input->post()) {
            show_404();
        }

        try {
            $post = $this->input->post(null, true);
            $res  = $this->htl_model->create_reservation([
                'booking_source'         => 'online_booking',
                'room_type_id'           => (int) ($post['room_type_id'] ?? 0),
                'check_in_date'          => $post['check_in_date'] ?? date('Y-m-d'),
                'check_out_date'         => $post['check_out_date'] ?? date('Y-m-d', strtotime('+1 day')),
                'guest_name'             => $post['guest_name'] ?? '',
                'guest_phone'            => $post['guest_phone'] ?? '',
                'guest_email'            => $post['guest_email'] ?? '',
                'adults'                 => (int) ($post['adults'] ?? 1),
                'special_requests'       => $post['special_requests'] ?? '',
                'require_online_payment' => true,
            ]);

            if ((int) $res->perfex_invoice_id > 0 && !empty($res->invoice_hash)) {
                redirect(site_url('invoice/' . (int) $res->perfex_invoice_id . '/' . $res->invoice_hash));
                return;
            }
            redirect(site_url('stay/pass/' . $res->res_token));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('stay'));
        }
    }

    /**
     * Guest Digital Stay Pass, Wi-Fi / Door Code & Live Folio (/stay/pass/{res_token}).
     *
     * @param string $token
     * @return void
     */
    public function pass($token = '')
    {
        $res = $this->htl_model->get_reservation_by_token($token);
        if (!$res) {
            show_404();
        }
        $data['res']          = $res;
        $data['settings']     = q4i_hotel_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Hospitality';
        $this->load->view('q4i_hotel/public/pass', $data);
    }
}
