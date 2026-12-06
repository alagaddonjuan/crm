<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Lounge_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_lounge/q4i_lounge');
        $this->load->model('q4i_lounge/q4i_lounge_model', 'lng_model');
    }

    /**
     * Public Upcoming Lounge Events & VIP Table Reservation Showcase (/lounge).
     *
     * @return void
     */
    public function index()
    {
        $data['events']       = $this->lng_model->get_events(true);
        $data['settings']     = q4i_lounge_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Lounge';
        $this->load->view('q4i_lounge/public/events', $data);
    }

    /**
     * Public Event Detail & Online Ticket / VIP Booth Booking Page (/lounge/event/{slug}).
     *
     * @param string $slug
     * @return void
     */
    public function event($slug = '')
    {
        $event = $this->lng_model->get_event_by_slug($slug);
        if (!$event || !(int) $event->is_active) {
            show_404();
        }
        $data['event']        = $event;
        $data['company_name'] = get_option('companyname') ?: 'Q4I Lounge';
        $data['promo_code']   = strtoupper(trim((string) $this->input->get('ref', true)));
        $this->load->view('q4i_lounge/public/event_detail', $data);
    }

    /**
     * Public Guest Ticket & VIP Booth Checkout (/lounge/book_pass).
     *
     * @return void
     */
    public function book_pass()
    {
        if (!$this->input->post()) {
            show_404();
        }

        try {
            $post = $this->input->post(null, true);
            $pass = $this->lng_model->create_event_pass([
                'event_id'       => (int) ($post['event_id'] ?? 0),
                'tier'           => $post['tier'] ?? 'regular',
                'guest_name'     => $post['guest_name'] ?? '',
                'guest_phone'    => $post['guest_phone'] ?? '',
                'guest_email'    => $post['guest_email'] ?? '',
                'qty'            => (int) ($post['qty'] ?? 1),
                'promo_code'     => $post['promo_code'] ?? '',
                'create_invoice' => true,
            ]);

            if ($pass->payment_status === 'unpaid' && (int) $pass->perfex_invoice_id > 0 && !empty($pass->invoice_hash)) {
                redirect(site_url('invoice/' . (int) $pass->perfex_invoice_id . '/' . $pass->invoice_hash));
                return;
            }

            redirect(site_url('lounge/pass/' . $pass->pass_token));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('lounge'));
        }
    }

    /**
     * Guest Digital QR Gate Pass (/lounge/pass/{pass_token}).
     *
     * @param string $token
     * @return void
     */
    public function pass($token = '')
    {
        $pass = $this->lng_model->get_pass_by_token($token);
        if (!$pass) {
            show_404();
        }
        $data['pass']         = $pass;
        $data['company_name'] = get_option('companyname') ?: 'Q4I Lounge';
        $this->load->view('q4i_lounge/public/pass_card', $data);
    }

    /**
     * Guest Digital VIP Bottle Custody Claim Card (/lounge/bottle/{claim_token}).
     *
     * @param string $token
     * @return void
     */
    public function bottle($token = '')
    {
        $bottle = $this->lng_model->get_bottle_by_token($token);
        if (!$bottle) {
            show_404();
        }
        $data['bottle']       = $bottle;
        $data['company_name'] = get_option('companyname') ?: 'Q4I Lounge';
        $this->load->view('q4i_lounge/public/bottle_card', $data);
    }
}
