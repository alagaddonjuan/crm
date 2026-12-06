<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Creator_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_creator/q4i_creator');
        $this->load->model('q4i_creator/q4i_creator_model', 'crt_model');
    }

    public function index()
    {
        return $this->kit('');
    }

    /**
     * Public Creator Live Media Kit & Rate Card (/creator or /creator/kit/{slug}).
     *
     * @param string $slug
     * @return void
     */
    public function kit($slug = '')
    {
        $settings = q4i_creator_get_settings();
        if (!$settings['enable_mediakit']) {
            show_404();
        }
        $creator = $this->crt_model->get_creator_by_slug($slug);
        if (!$creator) {
            show_404();
        }
        $data['creator']      = $creator;
        $data['settings']     = $settings;
        $data['company_name'] = get_option('companyname') ?: $creator->display_name;
        $this->load->view('q4i_creator/public/mediakit', $data);
    }

    public function inquire()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $post = $this->input->post(null, true);
        try {
            $post['stage'] = 'inquiry';
            $deal = $this->crt_model->create_deal($post);
            redirect(site_url('creator/review/' . $deal->review_token . '?submitted=1'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('creator'));
        }
    }

    /**
     * Public Client Cut-Review & Timestamped Feedback Portal (/creator/review/{token}).
     *
     * @param string $token
     * @return void
     */
    public function review($token = '')
    {
        $deal = $this->crt_model->get_deal_by_review_token($token);
        if (!$deal) {
            show_404();
        }
        $data['deal']         = $deal;
        $data['settings']     = q4i_creator_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Creator Studio';
        $this->load->view('q4i_creator/public/review', $data);
    }

    public function add_revision()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $post  = $this->input->post(null, true);
        $token = trim((string) ($post['review_token'] ?? ''));
        $deal  = $this->crt_model->get_deal_by_review_token($token);
        if (!$deal) {
            show_404();
        }
        $this->crt_model->add_revision(
            (int) $post['deliverable_id'],
            $post['timecode'] ?? '00:00',
            $post['comment_text'] ?? '',
            $post['author_name'] ?? $deal->brand_name
        );
        redirect(site_url('creator/review/' . $deal->review_token . '?noted=1'));
    }

    public function approve_deliverable()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $post  = $this->input->post(null, true);
        $token = trim((string) ($post['review_token'] ?? ''));
        $deal  = $this->crt_model->get_deal_by_review_token($token);
        if (!$deal) {
            show_404();
        }
        $this->crt_model->approve_deliverable((int) $post['deliverable_id']);
        redirect(site_url('creator/review/' . $deal->review_token . '?approved=1'));
    }
}
