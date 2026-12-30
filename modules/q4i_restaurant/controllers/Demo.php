<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Public, shareable, read-only interactive demo showcase for 702 Restaurant & Lounge.
 * Accessible at /demo/702 and /dine/demo-702 without requiring CRM login credentials.
 */
class Demo extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_restaurant/q4i_restaurant');
        $this->load->model('q4i_restaurant/q4i_restaurant_model', 'rest_model');
    }

    /**
     * Render the 12-module interactive presentation view for 702 Restaurant & Lounge.
     *
     * @return void
     */
    public function index()
    {
        $payload = $this->rest_model->demo_702()->getShowcasePayload();
        $isStaff = function_exists('is_staff_logged_in') && is_staff_logged_in();

        $data = [
            'payload'       => $payload,
            'is_staff'      => $isStaff,
            'live_hub_url'  => admin_url('q4i_restaurant/demo_hub'),
            'live_tour_url' => admin_url('q4i_restaurant/toggle_702_tour/1'),
            'public_qr_url' => $payload['brand']['live_qr_url'] ?? site_url('dine'),
        ];

        $this->load->view('q4i_restaurant/public/demo_702', $data);
    }
}
