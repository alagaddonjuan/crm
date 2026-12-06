<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Physio_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_physio/q4i_physio');
        $this->load->model('q4i_physio/q4i_physio_model', 'phy_model');
    }

    /**
     * Public Physiotherapy Self-Booking Page (/physio).
     *
     * @return void
     */
    public function index()
    {
        $settings = q4i_physio_get_settings();
        if (!$settings['enable_public_book']) {
            show_404();
        }
        $data['settings']     = $settings;
        $data['therapists']   = $this->phy_model->get_therapists(true);
        $data['modalities']   = $this->phy_model->get_modalities(true);
        $data['company_name'] = get_option('companyname') ?: 'Q4I Physio & Rehab';
        $this->load->view('q4i_physio/public/book', $data);
    }

    public function book()
    {
        if (!$this->input->post()) {
            show_404();
        }
        try {
            $post = $this->input->post(null, true);
            $pt   = $this->phy_model->save_patient($post);
            $caseId = 0;
            if (!empty($post['case_title'])) {
                $case = $this->phy_model->create_rehab_case([
                    'patient_id'        => $pt->id,
                    'therapist_id'      => (int) ($post['therapist_id'] ?? 0),
                    'title'             => $post['case_title'],
                    'body_region'       => $post['body_region'] ?? 'Lumbar Spine',
                    'baseline_pain_vas' => (int) ($post['baseline_pain_vas'] ?? 5),
                ]);
                $caseId = (int) $case->id;
            }
            $post['patient_id'] = (int) $pt->id;
            $post['case_id']    = $caseId;
            $this->phy_model->create_appointment($post);
            redirect(site_url('physio/portal/' . $pt->portal_token . '?booked=1'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('physio'));
        }
    }

    /**
     * Patient Rehab Portal & Home Exercise Program QR Page (/physio/portal/{token}).
     *
     * @param string $token
     * @return void
     */
    public function portal($token = '')
    {
        $patient = $this->phy_model->get_patient_by_portal_token($token);
        if (!$patient) {
            show_404();
        }
        $data['patient']      = $patient;
        $data['settings']     = q4i_physio_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Physio & Rehab';
        $this->load->view('q4i_physio/public/portal', $data);
    }

    public function log_home()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $token = trim((string) $this->input->post('portal_token', true));
        $pt    = $this->phy_model->get_patient_by_portal_token($token);
        if (!$pt || !$pt->active_case) {
            show_404();
        }
        $this->phy_model->log_home_progress(
            (int) $pt->id,
            (int) $pt->active_case->id,
            (int) $this->input->post('home_pain_vas'),
            (int) $this->input->post('exercises_completed'),
            trim((string) $this->input->post('patient_feedback', true))
        );
        redirect(site_url('physio/portal/' . $pt->portal_token . '?logged=1'));
    }
}
