<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_clinic extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        $this->load->helper('q4i_clinic/q4i_clinic');
        $this->load->model('q4i_clinic/q4i_clinic_model', 'cln_model');
    }

    public function index()
    {
        return $this->queue();
    }

    /* =========================================================================
     * OPD WAITING QUEUE & APPOINTMENTS
     * ====================================================================== */

    public function queue()
    {
        $date   = trim((string) $this->input->get('date', true)) ?: date('Y-m-d');
        $status = trim((string) $this->input->get('status', true));

        $data['title']        = _l('q4i_cln_queue');
        $data['settings']     = q4i_clinic_get_settings();
        $data['appointments'] = $this->cln_model->get_opd_queue($date, $status);
        $data['patients']     = $this->cln_model->get_patients();
        $data['doctors']      = $this->cln_model->get_doctors(true);
        $data['hmos']         = $this->cln_model->get_hmos(true);
        $data['filter_date']  = $date;
        $data['filter_status']= $status;
        $this->load->view('q4i_clinic/queue', $data);
    }

    public function create_appointment()
    {
        if (staff_cant('create', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $appt = $this->cln_model->create_appointment($this->input->post(null, true));
            set_alert('success', 'Appointment #' . $appt->appt_code . ' added (Queue #' . (int) $appt->queue_number . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/queue'));
    }

    public function update_queue_status()
    {
        if (staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        $apptId = (int) $this->input->post('appt_id');
        $status = trim((string) $this->input->post('queue_status', true));
        $this->cln_model->update_queue_status($apptId, $status);
        set_alert('success', 'Queue status updated.');
        redirect(admin_url('q4i_clinic/queue'));
    }

    /* =========================================================================
     * PATIENTS, EMR CHARTS & CLINICAL ENCOUNTERS (SOAP + RX + LAB)
     * ====================================================================== */

    public function patients()
    {
        $search = trim((string) $this->input->get('q', true));
        $data['title']    = _l('q4i_cln_patients');
        $data['settings'] = q4i_clinic_get_settings();
        $data['patients'] = $this->cln_model->get_patients($search);
        $data['hmos']     = $this->cln_model->get_hmos(true);
        $data['search']   = $search;
        $this->load->view('q4i_clinic/patients', $data);
    }

    public function save_patient()
    {
        if (staff_cant('create', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $pt = $this->cln_model->save_patient($this->input->post(null, true));
            set_alert('success', 'Patient ' . $pt->full_name . ' (' . $pt->mrn . ') saved.');
            redirect(admin_url('q4i_clinic/patient_chart/' . (int) $pt->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_clinic/patients'));
        }
    }

    public function patient_chart($patientId)
    {
        $patient = $this->cln_model->get_patient_chart((int) $patientId);
        if (!$patient) {
            show_404();
        }
        $data['title']           = $patient->full_name . ' (' . $patient->mrn . ')';
        $data['settings']        = q4i_clinic_get_settings();
        $data['patient']         = $patient;
        $data['doctors']         = $this->cln_model->get_doctors(true);
        $data['appointment_id']  = (int) $this->input->get('appt_id');
        $data['warehouse_ready'] = q4i_clinic_warehouse_available();
        $data['warehouse_drugs'] = $this->cln_model->get_warehouse_drugs();
        $this->load->view('q4i_clinic/patient_chart', $data);
    }

    public function save_encounter()
    {
        if (staff_cant('create', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);

            $prescriptions = [];
            foreach ((array) ($post['rx_drug_name'] ?? []) as $i => $dName) {
                $prescriptions[] = [
                    'drug_name'         => $dName,
                    'warehouse_item_id' => (int) ($post['rx_warehouse_item_id'][$i] ?? 0),
                    'dosage'            => $post['rx_dosage'][$i] ?? '',
                    'frequency'         => $post['rx_frequency'][$i] ?? '',
                    'qty'               => (int) ($post['rx_qty'][$i] ?? 1),
                    'unit_price'        => (float) ($post['rx_unit_price'][$i] ?? 0),
                ];
            }

            $labOrders = [];
            foreach ((array) ($post['lab_test_name'] ?? []) as $i => $tName) {
                $labOrders[] = [
                    'test_name' => $tName,
                    'category'  => $post['lab_category'][$i] ?? 'Laboratory',
                    'price'     => (float) ($post['lab_price'][$i] ?? 0),
                ];
            }

            $post['prescriptions'] = $prescriptions;
            $post['lab_orders']    = $labOrders;

            $enc = $this->cln_model->save_encounter($post);
            if (!empty($post['auto_generate_bill'])) {
                $this->cln_model->create_bill_from_encounter((int) $enc->id, (string) ($post['hmo_auth_code'] ?? ''));
            }
            set_alert('success', 'Clinical Encounter #' . $enc->encounter_code . ' recorded.');
            redirect(admin_url('q4i_clinic/patient_chart/' . (int) $enc->patient_id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_clinic/patients'));
        }
    }

    /* =========================================================================
     * PHARMACY DISPENSING & LAB RESULT UPLOADS
     * ====================================================================== */

    public function pharmacy_lab()
    {
        $data['title']           = _l('q4i_cln_pharmacy_lab');
        $data['settings']        = q4i_clinic_get_settings();
        $data['prescriptions']   = $this->cln_model->get_prescriptions();
        $data['lab_orders']      = $this->cln_model->get_lab_orders();
        $data['warehouse_ready'] = q4i_clinic_warehouse_available();
        $this->load->view('q4i_clinic/pharmacy_lab', $data);
    }

    public function dispense_rx($rxId)
    {
        if (staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $rx = $this->cln_model->dispense_prescription((int) $rxId);
            set_alert('success', 'Dispensed ' . $rx->drug_name . ' cleanly.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/pharmacy_lab'));
    }

    public function complete_lab($labId)
    {
        if (staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $summary = trim((string) $this->input->post('result_summary', true));
            $file    = $this->handle_lab_upload();
            $this->cln_model->complete_lab_order((int) $labId, $summary, $file);
            set_alert('success', 'Lab order updated with results.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/pharmacy_lab'));
    }

    /* =========================================================================
     * BILLING & HMO SPLIT CLAIMS
     * ====================================================================== */

    public function billing()
    {
        $claimFilter = trim((string) $this->input->get('claim_status', true));
        $data['title']        = _l('q4i_cln_billing_hmo');
        $data['settings']     = q4i_clinic_get_settings();
        $data['bills']        = $this->cln_model->get_bills($claimFilter);
        $data['hmos']         = $this->cln_model->get_hmos();
        $data['claim_filter'] = $claimFilter;
        $data['clients']      = $this->db->select('userid, company')->where('active', 1)->order_by('company', 'ASC')->limit(200)->get(db_prefix() . 'clients')->result();
        $this->load->view('q4i_clinic/billing', $data);
    }

    public function generate_bill($encounterId)
    {
        if (staff_cant('create', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $auth = trim((string) $this->input->post('hmo_auth_code', true));
            $bill = $this->cln_model->create_bill_from_encounter((int) $encounterId, $auth);
            set_alert('success', 'Generated Bill #' . $bill->bill_number . ' (Patient: ' . q4i_clinic_money($bill->patient_share_amount) . ', HMO: ' . q4i_clinic_money($bill->hmo_share_amount) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/billing'));
    }

    public function record_patient_payment($billId)
    {
        if (staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $this->cln_model->record_patient_bill_payment(
                (int) $billId,
                (float) ($post['amount'] ?? 0),
                (string) ($post['payment_method'] ?? 'cash'),
                (string) ($post['reference'] ?? '')
            );
            set_alert('success', 'Patient co-pay recorded.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/billing'));
    }

    public function submit_hmo_batch()
    {
        if (staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $hmoId   = (int) $this->input->post('hmo_id');
            $billIds = (array) $this->input->post('bill_ids');
            $invId   = $this->cln_model->submit_hmo_claim_batch($hmoId, $billIds);
            set_alert('success', 'HMO Claim Batch submitted! Perfex Invoice ' . format_invoice_number($invId) . ' created.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/billing'));
    }

    public function save_hmo()
    {
        if (staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $this->cln_model->save_hmo($this->input->post(null, true));
            set_alert('success', _l('q4i_cln_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/billing'));
    }

    /* =========================================================================
     * INPATIENT WARDS & BED ADMISSIONS
     * ====================================================================== */

    public function wards()
    {
        $data['title']      = _l('q4i_cln_wards');
        $data['settings']   = q4i_clinic_get_settings();
        $data['wards']      = $this->cln_model->get_wards();
        $data['admissions'] = $this->cln_model->get_admissions();
        $data['patients']   = $this->cln_model->get_patients();
        $data['doctors']    = $this->cln_model->get_doctors(true);
        $this->load->view('q4i_clinic/wards', $data);
    }

    public function admit_patient()
    {
        if (staff_cant('create', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $this->cln_model->admit_patient($this->input->post(null, true));
            set_alert('success', 'Patient admitted to ward bed.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/wards'));
    }

    public function discharge_patient($admissionId)
    {
        if (staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        $summary = trim((string) $this->input->post('discharge_summary', true));
        $this->cln_model->discharge_patient((int) $admissionId, $summary);
        set_alert('success', 'Patient discharged and bed released.');
        redirect(admin_url('q4i_clinic/wards'));
    }

    /* =========================================================================
     * SETTINGS, DOCTORS & 3-MODE PRESETS
     * ====================================================================== */

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        if ($this->input->post()) {
            $post = $this->input->post(null, true);
            $keys = [
                'q4i_cln_practice_mode',
                'q4i_cln_enable_pharmacy',
                'q4i_cln_enable_lab',
                'q4i_cln_enable_hmo',
                'q4i_cln_enable_wards',
                'q4i_cln_dispense_mode',
                'q4i_cln_enable_public_book',
                'q4i_cln_walkin_client_id',
            ];
            foreach ($keys as $k) {
                update_option($k, isset($post[$k]) ? trim((string) $post[$k]) : '0');
            }
            update_option('q4i_cln_active_preset', 'custom');
            update_option('q4i_cln_onboarding_done', '1');
            set_alert('success', _l('q4i_cln_saved'));
            redirect(admin_url('q4i_clinic/settings'));
        }

        $data['title']           = _l('q4i_cln_settings');
        $data['settings']        = q4i_clinic_get_settings();
        $data['presets']         = q4i_clinic_presets();
        $data['doctors']         = $this->cln_model->get_doctors();
        $data['warehouse_ready'] = q4i_clinic_warehouse_available();
        $data['clients']         = $this->db->select('userid, company')->where('active', 1)->order_by('company', 'ASC')->limit(200)->get(db_prefix() . 'clients')->result();
        $this->load->view('q4i_clinic/settings', $data);
    }

    public function save_doctor()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        try {
            $this->cln_model->save_doctor($this->input->post(null, true));
            set_alert('success', 'Practitioner saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_clinic/settings'));
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CLINIC_MODULE_NAME)) {
            access_denied(Q4I_CLINIC_MODULE_NAME);
        }
        $preset = trim((string) $this->input->post('preset', true));
        $ok = q4i_clinic_apply_preset($preset);
        set_alert($ok ? 'success' : 'danger', $ok ? _l('q4i_cln_saved') : 'Unknown preset.');
        redirect(admin_url('q4i_clinic/queue'));
    }

    private function handle_lab_upload()
    {
        if (empty($_FILES['result_file']['name']) || (int) ($_FILES['result_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $dir = q4i_clinic_upload_path('lab_results');
        $ext = strtolower(pathinfo((string) $_FILES['result_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new \RuntimeException('Allowed lab report formats: PDF, JPG, PNG, WEBP.');
        }
        $filename = 'lab-' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($_FILES['result_file']['tmp_name'], $dir . $filename)) {
            throw new \RuntimeException('Failed to upload lab result.');
        }
        return $filename;
    }
}
