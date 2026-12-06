<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Beauty_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_beauty/q4i_beauty');
        $this->load->model('q4i_beauty/q4i_beauty_model', 'bty_model');
    }

    /**
     * Public Salon / Spa Booking Page (/beauty).
     *
     * @return void
     */
    public function index()
    {
        $settings = q4i_beauty_get_settings();
        if (!$settings['enable_public_book']) {
            show_404();
        }
        $data['settings']     = $settings;
        $data['services']     = $this->bty_model->get_services(true);
        $data['stylists']     = $this->bty_model->get_stylists(true);
        $data['rooms']        = $this->bty_model->get_rooms(true);
        $data['company_name'] = get_option('companyname') ?: 'Q4I Glam & Spa Studio';
        $this->load->view('q4i_beauty/public/book', $data);
    }

    public function book()
    {
        if (!$this->input->post()) {
            show_404();
        }
        try {
            $post = $this->input->post(null, true);
            $cl   = $this->bty_model->save_client($post);
            $post['client_id'] = (int) $cl->id;
            $this->bty_model->create_appointment($post);
            redirect(site_url('beauty/pass/' . $cl->portal_token . '?booked=1'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('beauty'));
        }
    }

    /**
     * Public Client QR VIP Beauty & Loyalty Pass (/beauty/pass/{token}).
     *
     * @param string $token
     * @return void
     */
    public function pass($token = '')
    {
        $client = $this->bty_model->get_client_by_portal_token($token);
        if (!$client) {
            show_404();
        }
        $data['client']       = $client;
        $data['settings']     = q4i_beauty_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Glam & Spa Studio';
        $this->load->view('q4i_beauty/public/pass', $data);
    }
}
