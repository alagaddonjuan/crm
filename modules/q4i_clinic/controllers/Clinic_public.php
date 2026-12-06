<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Clinic_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_clinic/q4i_clinic');
        $this->load->model('q4i_clinic/q4i_clinic_model', 'cln_model');
    }

    /**
     * Public Patient Appointment Self-Booking Portal (/clinic).
     *
     * @return void
     */
    public function index()
    {
        $settings = q4i_clinic_get_settings();
        if (!$settings['enable_public_book']) {
            show_404();
        }
        $data['settings']     = $settings;
        $data['doctors']      = $this->cln_model->get_doctors(true);
        $data['hmos']         = $this->cln_model->get_hmos(true);
        $data['company_name'] = get_option('companyname') ?: 'Q4I Clinic';
        $this->load->view('q4i_clinic/public/book', $data);
    }

    public function book()
    {
        if (!$this->input->post()) {
            show_404();
        }
        try {
            $post = $this->input->post(null, true);
            $post['visit_type']   = 'scheduled';
            $post['queue_status'] = 'scheduled';
            $appt = $this->cln_model->create_appointment($post);
            redirect(site_url('clinic/ticket/' . $appt->appt_code));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(site_url('clinic'));
        }
    }

    /**
     * Public Patient OPD Queue Ticket Pass (/clinic/ticket/{appt_code}).
     *
     * @param string $apptCode
     * @return void
     */
    public function ticket($apptCode = '')
    {
        $appt = $this->cln_model->get_appointment_by_code($apptCode);
        if (!$appt) {
            show_404();
        }
        $data['appt']         = $appt;
        $data['company_name'] = get_option('companyname') ?: 'Q4I Clinic';
        $this->load->view('q4i_clinic/public/ticket', $data);
    }
}
