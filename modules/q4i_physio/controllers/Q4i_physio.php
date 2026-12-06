<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_physio extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $this->load->helper('q4i_physio/q4i_physio');
        $this->load->model('q4i_physio/q4i_physio_model', 'phy_model');
    }

    public function index()
    {
        return $this->schedule();
    }

    /* =========================================================================
     * SESSION SCHEDULE & MODALITY BAY CALENDAR
     * ====================================================================== */

    public function schedule()
    {
        $date   = trim((string) $this->input->get('date', true)) ?: date('Y-m-d');
        $status = trim((string) $this->input->get('status', true));

        $data['title']        = _l('q4i_phy_schedule');
        $data['settings']     = q4i_physio_get_settings();
        $data['appointments'] = $this->phy_model->get_schedule($date, $status);
        $data['patients']     = $this->phy_model->get_patients();
        $data['cases']        = $this->phy_model->get_all_active_cases();
        $data['therapists']   = $this->phy_model->get_therapists(true);
        $data['modalities']   = $this->phy_model->get_modalities(true);
        $data['filter_date']  = $date;
        $data['filter_status']= $status;
        $this->load->view('q4i_physio/schedule', $data);
    }

    public function create_appointment()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $appt = $this->phy_model->create_appointment($this->input->post(null, true));
            set_alert('success', 'Session Appointment #' . $appt->appt_code . ' scheduled.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/schedule'));
    }

    public function update_appointment_status()
    {
        if (staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $apptId = (int) $this->input->post('appt_id');
            $status = trim((string) $this->input->post('status', true));
            $this->phy_model->update_appointment_status($apptId, $status);
            set_alert('success', 'Appointment status updated.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/schedule'));
    }

    /* =========================================================================
     * PATIENTS, REHAB CASES, LONGITUDINAL ROM TRACKER & HEP
     * ====================================================================== */

    public function patients()
    {
        $search = trim((string) $this->input->get('q', true));
        $data['title']      = _l('q4i_phy_patients_cases');
        $data['settings']   = q4i_physio_get_settings();
        $data['patients']   = $this->phy_model->get_patients($search);
        $data['sponsors']   = $this->phy_model->get_sponsors(true);
        $data['therapists'] = $this->phy_model->get_therapists(true);
        $data['search']     = $search;
        $this->load->view('q4i_physio/patients', $data);
    }

    public function save_patient()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $pt   = $this->phy_model->save_patient($post);
            if (!empty($post['case_title'])) {
                $this->phy_model->create_rehab_case([
                    'patient_id'        => $pt->id,
                    'therapist_id'      => (int) ($post['therapist_id'] ?? 0),
                    'title'             => $post['case_title'],
                    'body_region'       => $post['body_region'] ?? 'Lumbar Spine',
                    'baseline_pain_vas' => (int) ($post['baseline_pain_vas'] ?? 6),
                    'baseline_rom_deg'  => (int) ($post['baseline_rom_deg'] ?? 0),
                    'target_rom_deg'    => (int) ($post['target_rom_deg'] ?? 120),
                    'rehab_goal'        => $post['rehab_goal'] ?? '',
                ]);
            }
            set_alert('success', 'Physio Patient ' . $pt->full_name . ' (' . $pt->patient_code . ') saved.');
            redirect(admin_url('q4i_physio/patient_case/' . (int) $pt->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_physio/patients'));
        }
    }

    public function patient_case($patientId)
    {
        $focusCaseId = (int) $this->input->get('case_id');
        $patient     = $this->phy_model->get_patient_chart((int) $patientId, $focusCaseId);
        if (!$patient) {
            show_404();
        }

        $data['title']          = $patient->full_name . ' (' . $patient->patient_code . ')';
        $data['settings']       = q4i_physio_get_settings();
        $data['patient']        = $patient;
        $data['therapists']     = $this->phy_model->get_therapists(true);
        $data['modalities']     = $this->phy_model->get_modalities(true);
        $data['package_plans']  = $this->phy_model->get_package_templates(true);
        $data['exercises']      = $this->phy_model->get_exercises(true);
        $data['appointment_id'] = (int) $this->input->get('appt_id');
        $this->load->view('q4i_physio/patient_case', $data);
    }

    public function create_case()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $post      = $this->input->post(null, true);
        $patientId = (int) ($post['patient_id'] ?? 0);
        try {
            $case = $this->phy_model->create_rehab_case($post);
            set_alert('success', 'Rehab Case #' . $case->case_code . ' opened.');
            redirect(admin_url('q4i_physio/patient_case/' . $patientId . '?case_id=' . (int) $case->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_physio/patient_case/' . $patientId));
        }
    }

    public function record_session()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $post      = $this->input->post(null, true);
        $patientId = (int) ($post['patient_id'] ?? 0);
        try {
            if (!empty($_FILES['assessment_file']['name'])) {
                $destDir = q4i_physio_upload_path('assessments');
                $ext     = strtolower(pathinfo($_FILES['assessment_file']['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf', 'png', 'jpg', 'jpeg', 'webp'];
                if (in_array($ext, $allowed, true)) {
                    $fileName = 'phy_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
                    if (@move_uploaded_file($_FILES['assessment_file']['tmp_name'], $destDir . $fileName)) {
                        $post['attachment_file'] = $fileName;
                    }
                }
            }

            $ses = $this->phy_model->record_session($post);
            set_alert('success', 'Treatment Session #' . $ses->session_code . ' saved (ROM ' . (int) $ses->measured_rom_deg . '°, Post-Pain ' . (int) $ses->post_pain_vas . '/10).');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/patient_case/' . $patientId . '?case_id=' . (int) ($post['case_id'] ?? 0)));
    }

    public function assign_exercise()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $post      = $this->input->post(null, true);
        $patientId = (int) ($post['patient_id'] ?? 0);
        try {
            $this->phy_model->assign_case_exercise($post);
            set_alert('success', 'Exercise added to patient Home Exercise Program (HEP).');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/patient_case/' . $patientId . '?case_id=' . (int) ($post['case_id'] ?? 0)));
    }

    public function remove_case_exercise($id, $patientId, $caseId = 0)
    {
        if (staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $this->phy_model->remove_case_exercise((int) $id);
        set_alert('success', 'Exercise removed from HEP.');
        redirect(admin_url('q4i_physio/patient_case/' . (int) $patientId . '?case_id=' . (int) $caseId));
    }

    /* =========================================================================
     * PREPAID PACKAGES, BILLING & SPONSOR BATCH CLAIMS
     * ====================================================================== */

    public function packages()
    {
        $data['title']            = _l('q4i_phy_packages_billing');
        $data['settings']         = q4i_physio_get_settings();
        $data['patient_packages'] = $this->phy_model->get_patient_packages();
        $data['package_plans']    = $this->phy_model->get_package_templates(true);
        $data['patients']         = $this->phy_model->get_patients();
        $data['cases']            = $this->phy_model->get_all_active_cases();
        $data['sponsors']         = $this->phy_model->get_sponsors(true);
        $this->load->view('q4i_physio/packages', $data);
    }

    public function enroll_package()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $post = $this->input->post(null, true);
        try {
            $pack = $this->phy_model->enroll_patient_package($post);
            set_alert('success', 'Enrolled #' . $pack->enrollment_code . ' (' . (int) $pack->sessions_total . ' Sessions).');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        if (!empty($post['return_to_case']) && !empty($post['patient_id'])) {
            redirect(admin_url('q4i_physio/patient_case/' . (int) $post['patient_id']));
        }
        redirect(admin_url('q4i_physio/packages'));
    }

    public function record_package_payment()
    {
        if (staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $this->phy_model->record_package_payment(
                (int) $post['enrollment_id'],
                (float) $post['amount'],
                trim((string) ($post['method'] ?? 'cash'))
            );
            set_alert('success', 'Package payment recorded.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/packages'));
    }

    public function submit_sponsor_batch()
    {
        if (staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $sponsorId = (int) $this->input->post('sponsor_id');
            $res = $this->phy_model->submit_sponsor_batch($sponsorId);
            set_alert('success', 'Submitted ' . (int) $res['claims_count'] . ' sponsor claim(s) totaling ' . q4i_physio_money($res['total']) . ' on Perfex Invoice #' . (int) $res['invoice_id'] . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/packages'));
    }

    /* =========================================================================
     * EXERCISE LIBRARY, EQUIPMENT BAYS & PRESET SETTINGS
     * ====================================================================== */

    public function exercises()
    {
        $data['title']     = _l('q4i_phy_exercises');
        $data['settings']  = q4i_physio_get_settings();
        $data['exercises'] = $this->phy_model->get_exercises(false);
        $this->load->view('q4i_physio/exercises', $data);
    }

    public function save_exercise()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $this->phy_model->save_exercise($this->input->post(null, true));
            set_alert('success', 'Exercise saved to HEP library.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/exercises'));
    }

    public function modalities()
    {
        $data['title']      = _l('q4i_phy_modalities');
        $data['settings']   = q4i_physio_get_settings();
        $data['modalities'] = $this->phy_model->get_modalities(false);
        $this->load->view('q4i_physio/modalities', $data);
    }

    public function save_modality()
    {
        if (staff_cant('create', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $this->phy_model->save_modality($this->input->post(null, true));
            set_alert('success', 'Equipment modality bay saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/modalities'));
    }

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $data['title']         = _l('q4i_phy_settings');
        $data['settings']      = q4i_physio_get_settings();
        $data['presets']       = q4i_physio_presets();
        $data['therapists']    = $this->phy_model->get_therapists(false);
        $data['package_plans'] = $this->phy_model->get_package_templates(false);
        $data['sponsors']      = $this->phy_model->get_sponsors(false);
        $this->load->view('q4i_physio/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        $key = trim((string) $this->input->post('preset_key', true));
        if (q4i_physio_apply_preset($key)) {
            set_alert('success', 'Physio practice profile switched cleanly.');
        } else {
            set_alert('danger', 'Unknown preset key.');
        }
        redirect(admin_url('q4i_physio/settings'));
    }

    public function save_therapist()
    {
        if (!is_admin() && staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $this->phy_model->save_therapist($this->input->post(null, true));
            set_alert('success', 'Physiotherapist saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/settings'));
    }

    public function save_package_template()
    {
        if (!is_admin() && staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $this->phy_model->save_package_template($this->input->post(null, true));
            set_alert('success', 'Session package plan saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/settings'));
    }

    public function save_sponsor()
    {
        if (!is_admin() && staff_cant('edit', Q4I_PHYSIO_MODULE_NAME)) {
            access_denied(Q4I_PHYSIO_MODULE_NAME);
        }
        try {
            $this->phy_model->save_sponsor($this->input->post(null, true));
            set_alert('success', 'HMO / Corporate Sponsor saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_physio/settings'));
    }
}
