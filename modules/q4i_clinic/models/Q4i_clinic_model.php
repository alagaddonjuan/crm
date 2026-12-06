<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_clinic_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_clinic/q4i_clinic');
        $this->ensure_schema();
    }

    public function ensure_schema()
    {
        $p = db_prefix();
        if (
            get_option('q4i_clinic_db_version') === Q4I_CLINIC_DB_VERSION &&
            $this->db->table_exists($p . 'q4i_cln_patients')
        ) {
            return;
        }
        q4i_clinic_install_schema($this);
        q4i_clinic_seed_defaults($this);
    }

    /* =========================================================================
     * DOCTORS, HMOs & PATIENTS (MRN REGISTRY)
     * ====================================================================== */

    public function get_doctors($activeOnly = false)
    {
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('id', 'ASC');
        return $this->db->get(db_prefix() . 'q4i_cln_doctors')->result();
    }

    public function save_doctor(array $data)
    {
        $name = trim((string) ($data['full_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Doctor name is required.');
        }
        $payload = [
            'full_name'        => $name,
            'specialty'        => trim((string) ($data['specialty'] ?? 'General Practice')) ?: 'General Practice',
            'consultation_fee' => max(0.0, round((float) ($data['consultation_fee'] ?? 10000), 2)),
            'room_label'       => trim((string) ($data['room_label'] ?? 'Consult 1')),
            'is_active'        => 1,
        ];
        $this->db->insert(db_prefix() . 'q4i_cln_doctors', $payload);
        return (int) $this->db->insert_id();
    }

    public function get_hmos($activeOnly = false)
    {
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('name', 'ASC');
        return $this->db->get(db_prefix() . 'q4i_cln_hmos')->result();
    }

    public function save_hmo(array $data)
    {
        $name = trim((string) ($data['name'] ?? ''));
        $code = strtoupper(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($data['code'] ?? '')));
        if ($name === '' || $code === '') {
            throw new \InvalidArgumentException('HMO provider name and code are required.');
        }
        $payload = [
            'name'                 => $name,
            'code'                 => $code,
            'default_coverage_pct' => min(100.0, max(0.0, round((float) ($data['default_coverage_pct'] ?? 80), 2))),
            'contact_email'        => trim((string) ($data['contact_email'] ?? '')),
            'phone'                => trim((string) ($data['phone'] ?? '')),
            'billing_client_id'    => (int) ($data['billing_client_id'] ?? 0),
            'is_active'            => 1,
        ];
        $this->db->insert(db_prefix() . 'q4i_cln_hmos', $payload);
        return (int) $this->db->insert_id();
    }

    public function get_patients($search = '')
    {
        $p = db_prefix();
        $this->db->select('pt.*, h.name AS hmo_name, h.default_coverage_pct');
        $this->db->from($p . 'q4i_cln_patients AS pt');
        $this->db->join($p . 'q4i_cln_hmos AS h', 'h.id = pt.hmo_id', 'left');
        if ($search !== '') {
            $s = $this->db->escape_like_str($search);
            $this->db->group_start()
                ->where("pt.full_name LIKE '%{$s}%'", null, false)
                ->or_where("pt.mrn LIKE '%{$s}%'", null, false)
                ->or_where("pt.phone LIKE '%{$s}%'", null, false)
                ->group_end();
        }
        $this->db->order_by('pt.id', 'DESC')->limit(150);
        return $this->db->get()->result();
    }

    public function get_patient($id)
    {
        $p = db_prefix();
        return $this->db
            ->select('pt.*, h.name AS hmo_name, h.default_coverage_pct')
            ->from($p . 'q4i_cln_patients AS pt')
            ->join($p . 'q4i_cln_hmos AS h', 'h.id = pt.hmo_id', 'left')
            ->where('pt.id', (int) $id)
            ->get()
            ->row();
    }

    public function save_patient(array $data)
    {
        $id   = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['full_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Patient full name is required.');
        }

        $rawGender = (string) ($data['gender'] ?? 'unknown');
        $gender    = in_array($rawGender, ['male', 'female', 'other', 'unknown'], true) ? $rawGender : 'unknown';

        $payload = [
            'full_name'               => $name,
            'phone'                   => trim((string) ($data['phone'] ?? '')),
            'email'                   => trim((string) ($data['email'] ?? '')),
            'gender'                  => $gender,
            'date_of_birth'           => !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
            'blood_group'             => trim((string) ($data['blood_group'] ?? '')),
            'genotype'                => trim((string) ($data['genotype'] ?? '')),
            'allergies'               => trim((string) ($data['allergies'] ?? '')),
            'chronic_conditions'      => trim((string) ($data['chronic_conditions'] ?? '')),
            'emergency_contact_name'  => trim((string) ($data['emergency_contact_name'] ?? '')),
            'emergency_contact_phone' => trim((string) ($data['emergency_contact_phone'] ?? '')),
            'hmo_id'                  => (int) ($data['hmo_id'] ?? 0),
            'hmo_enrollee_id'         => trim((string) ($data['hmo_enrollee_id'] ?? '')),
            'hmo_plan_tier'           => trim((string) ($data['hmo_plan_tier'] ?? '')),
        ];

        $tbl = db_prefix() . 'q4i_cln_patients';
        if ($id > 0) {
            $this->db->where('id', $id)->update($tbl, $payload);
            return $this->get_patient($id);
        }

        $payload['mrn']          = 'MRN-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $payload['portal_token'] = bin2hex(random_bytes(14));
        $payload['created_at']   = date('Y-m-d H:i:s');
        $this->db->insert($tbl, $payload);
        return $this->get_patient((int) $this->db->insert_id());
    }

    public function get_patient_chart($patientId)
    {
        $patient = $this->get_patient((int) $patientId);
        if (!$patient) {
            return null;
        }
        $p = db_prefix();
        $patient->encounters = $this->db
            ->select('e.*, d.full_name AS doctor_name, d.specialty')
            ->from($p . 'q4i_cln_encounters AS e')
            ->join($p . 'q4i_cln_doctors AS d', 'd.id = e.doctor_id', 'left')
            ->where('e.patient_id', (int) $patientId)
            ->order_by('e.id', 'DESC')
            ->get()
            ->result();

        $patient->prescriptions = $this->db
            ->where('patient_id', (int) $patientId)
            ->order_by('id', 'DESC')
            ->get($p . 'q4i_cln_prescriptions')
            ->result();

        $patient->lab_orders = $this->db
            ->where('patient_id', (int) $patientId)
            ->order_by('id', 'DESC')
            ->get($p . 'q4i_cln_lab_orders')
            ->result();
        foreach ($patient->lab_orders as $lo) {
            $lo->result_file_url = !empty($lo->result_file) ? q4i_clinic_upload_url($lo->result_file, 'lab_results') : '';
        }

        $patient->bills = $this->db
            ->where('patient_id', (int) $patientId)
            ->order_by('id', 'DESC')
            ->get($p . 'q4i_cln_bills')
            ->result();

        $patient->admissions = $this->db
            ->select('a.*, w.name AS ward_name')
            ->from($p . 'q4i_cln_admissions AS a')
            ->join($p . 'q4i_cln_wards AS w', 'w.id = a.ward_id', 'left')
            ->where('a.patient_id', (int) $patientId)
            ->order_by('a.id', 'DESC')
            ->get()
            ->result();

        return $patient;
    }

    /* =========================================================================
     * APPOINTMENTS & LIVE OPD WAITING QUEUE
     * ====================================================================== */

    public function get_opd_queue($date = '', $status = '')
    {
        $p = db_prefix();
        $this->db->select('a.*, pt.mrn, pt.full_name AS patient_name, pt.phone AS patient_phone, h.name AS hmo_name, d.full_name AS doctor_name, d.room_label');
        $this->db->from($p . 'q4i_cln_appointments AS a');
        $this->db->join($p . 'q4i_cln_patients AS pt', 'pt.id = a.patient_id', 'left');
        $this->db->join($p . 'q4i_cln_hmos AS h', 'h.id = pt.hmo_id', 'left');
        $this->db->join($p . 'q4i_cln_doctors AS d', 'd.id = a.doctor_id', 'left');

        if ($date !== '') {
            $this->db->where('a.appt_date', $date);
        }
        if ($status !== '') {
            $this->db->where('a.queue_status', $status);
        }
        $this->db->order_by('a.appt_date', 'DESC')->order_by('a.queue_number', 'ASC')->limit(100);
        return $this->db->get()->result();
    }

    public function get_appointment_by_code($code)
    {
        $p = db_prefix();
        return $this->db
            ->select('a.*, pt.mrn, pt.full_name AS patient_name, pt.phone AS patient_phone, d.full_name AS doctor_name, d.specialty, d.room_label')
            ->from($p . 'q4i_cln_appointments AS a')
            ->join($p . 'q4i_cln_patients AS pt', 'pt.id = a.patient_id', 'left')
            ->join($p . 'q4i_cln_doctors AS d', 'd.id = a.doctor_id', 'left')
            ->where('a.appt_code', strtoupper(trim((string) $code)))
            ->get()
            ->row();
    }

    public function create_appointment(array $data)
    {
        $p         = db_prefix();
        $patientId = (int) ($data['patient_id'] ?? 0);

        // Allow public / walk-in quick patient creation inline
        if ($patientId <= 0 && !empty($data['full_name'])) {
            $pt = $this->save_patient($data);
            $patientId = (int) $pt->id;
        }
        if ($patientId <= 0) {
            throw new \InvalidArgumentException('Please select or register a patient.');
        }

        $apptDate = !empty($data['appt_date']) ? date('Y-m-d', strtotime((string) $data['appt_date'])) : date('Y-m-d');
        $maxRow   = $this->db->select_max('queue_number')->where('appt_date', $apptDate)->get($p . 'q4i_cln_appointments')->row();
        $qNum     = ((int) ($maxRow->queue_number ?? 0)) + 1;

        $rawVt   = (string) ($data['visit_type'] ?? 'walk_in');
        $vType   = in_array($rawVt, ['walk_in', 'scheduled', 'telehealth', 'follow_up', 'emergency'], true) ? $rawVt : 'walk_in';
        $rawQs   = (string) ($data['queue_status'] ?? ($vType === 'scheduled' ? 'scheduled' : 'waiting'));
        $qStatus = in_array($rawQs, ['scheduled', 'waiting', 'vitals_taken', 'with_doctor', 'pharmacy_lab', 'completed', 'cancelled', 'no_show'], true) ? $rawQs : 'waiting';

        $apptCode = 'APT-' . date('Ymd', strtotime($apptDate)) . '-' . str_pad((string) $qNum, 3, '0', STR_PAD_LEFT) . strtoupper(substr(bin2hex(random_bytes(1)), 0, 2));

        $this->db->insert($p . 'q4i_cln_appointments', [
            'appt_code'       => $apptCode,
            'patient_id'      => $patientId,
            'doctor_id'       => (int) ($data['doctor_id'] ?? 0),
            'appt_date'       => $apptDate,
            'appt_time'       => trim((string) ($data['appt_time'] ?? date('H:i'))),
            'visit_type'      => $vType,
            'queue_number'    => $qNum,
            'queue_status'    => $qStatus,
            'chief_complaint' => trim((string) ($data['chief_complaint'] ?? '')),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $appt = $this->get_appointment_by_code($apptCode);
        hooks()->do_action('q4i_clinic_appointment_booked', $appt);
        return $appt;
    }

    public function update_queue_status($apptId, $newStatus)
    {
        $raw = (string) $newStatus;
        if (!in_array($raw, ['scheduled', 'waiting', 'vitals_taken', 'with_doctor', 'pharmacy_lab', 'completed', 'cancelled', 'no_show'], true)) {
            return false;
        }
        $this->db->where('id', (int) $apptId)->update(db_prefix() . 'q4i_cln_appointments', ['queue_status' => $raw]);
        return true;
    }

    /* =========================================================================
     * CLINICAL ENCOUNTERS (VITALS, SOAP NOTES, E-PRESCRIPTIONS & LAB ORDERS)
     * ====================================================================== */

    public function save_encounter(array $data)
    {
        $patientId = (int) ($data['patient_id'] ?? 0);
        if ($patientId <= 0) {
            throw new \InvalidArgumentException('Patient ID is required.');
        }

        $p       = db_prefix();
        $now     = date('Y-m-d H:i:s');
        $encCode = 'ENC-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $apptId  = (int) ($data['appointment_id'] ?? 0);
        $staffId = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;

        $this->db->insert($p . 'q4i_cln_encounters', [
            'encounter_code'       => $encCode,
            'patient_id'           => $patientId,
            'appointment_id'       => $apptId,
            'doctor_id'            => (int) ($data['doctor_id'] ?? 0),
            'visit_date'           => $now,
            'temp_c'               => trim((string) ($data['temp_c'] ?? '')),
            'bp_systolic'          => !empty($data['bp_systolic']) ? (int) $data['bp_systolic'] : null,
            'bp_diastolic'         => !empty($data['bp_diastolic']) ? (int) $data['bp_diastolic'] : null,
            'pulse_bpm'            => !empty($data['pulse_bpm']) ? (int) $data['pulse_bpm'] : null,
            'weight_kg'            => trim((string) ($data['weight_kg'] ?? '')),
            'spo2_pct'             => trim((string) ($data['spo2_pct'] ?? '')),
            'subjective_notes'     => trim((string) ($data['subjective_notes'] ?? '')),
            'objective_notes'      => trim((string) ($data['objective_notes'] ?? '')),
            'assessment_diagnosis' => trim((string) ($data['assessment_diagnosis'] ?? '')),
            'plan_notes'           => trim((string) ($data['plan_notes'] ?? '')),
            'follow_up_date'       => !empty($data['follow_up_date']) ? $data['follow_up_date'] : null,
            'created_by'           => $staffId,
            'created_at'           => $now,
        ]);
        $encId = (int) $this->db->insert_id();

        $hasFollowUpOrders = false;
        foreach ((array) ($data['prescriptions'] ?? []) as $rx) {
            $drug = trim((string) ($rx['drug_name'] ?? ''));
            if ($drug === '') {
                continue;
            }
            $hasFollowUpOrders = true;
            $qty   = max(1, (int) ($rx['qty'] ?? 1));
            $price = max(0.0, round((float) ($rx['unit_price'] ?? 0), 2));
            $this->db->insert($p . 'q4i_cln_prescriptions', [
                'encounter_id'      => $encId,
                'patient_id'        => $patientId,
                'drug_name'         => $drug,
                'warehouse_item_id' => (int) ($rx['warehouse_item_id'] ?? 0),
                'dosage'            => trim((string) ($rx['dosage'] ?? '')),
                'frequency'         => trim((string) ($rx['frequency'] ?? '')),
                'qty'               => $qty,
                'unit_price'        => $price,
                'line_total'        => round($qty * $price, 2),
                'dispensed'         => 0,
                'created_at'        => $now,
            ]);
        }

        foreach ((array) ($data['lab_orders'] ?? []) as $lo) {
            $testName = trim((string) ($lo['test_name'] ?? ''));
            if ($testName === '') {
                continue;
            }
            $hasFollowUpOrders = true;
            $this->db->insert($p . 'q4i_cln_lab_orders', [
                'encounter_id' => $encId,
                'patient_id'   => $patientId,
                'test_name'    => $testName,
                'category'     => trim((string) ($lo['category'] ?? 'Laboratory')) ?: 'Laboratory',
                'price'        => max(0.0, round((float) ($lo['price'] ?? 0), 2)),
                'status'       => 'ordered',
                'created_at'   => $now,
            ]);
        }

        if ($apptId > 0) {
            $this->update_queue_status($apptId, $hasFollowUpOrders ? 'pharmacy_lab' : 'completed');
        }

        hooks()->do_action('q4i_clinic_encounter_created', $encId);

        return $this->get_encounter($encId);
    }

    public function get_encounter($encId)
    {
        $p = db_prefix();
        $enc = $this->db
            ->select('e.*, d.full_name AS doctor_name, d.consultation_fee, pt.full_name AS patient_name, pt.mrn, pt.hmo_id')
            ->from($p . 'q4i_cln_encounters AS e')
            ->join($p . 'q4i_cln_doctors AS d', 'd.id = e.doctor_id', 'left')
            ->join($p . 'q4i_cln_patients AS pt', 'pt.id = e.patient_id', 'left')
            ->where('e.id', (int) $encId)
            ->get()
            ->row();

        if ($enc) {
            $enc->prescriptions = $this->db->where('encounter_id', (int) $enc->id)->get($p . 'q4i_cln_prescriptions')->result();
            $enc->lab_orders    = $this->db->where('encounter_id', (int) $enc->id)->get($p . 'q4i_cln_lab_orders')->result();
        }
        return $enc;
    }

    /* =========================================================================
     * PHARMACY DISPENSING (WAREHOUSE STOCK LINK) & LAB RESULT UPLOADS
     * ====================================================================== */

    public function get_prescriptions($pendingOnly = false)
    {
        $p = db_prefix();
        $this->db->select('rx.*, pt.mrn, pt.full_name AS patient_name');
        $this->db->from($p . 'q4i_cln_prescriptions AS rx');
        $this->db->join($p . 'q4i_cln_patients AS pt', 'pt.id = rx.patient_id', 'left');
        if ($pendingOnly) {
            $this->db->where('rx.dispensed', 0);
        }
        $this->db->order_by('rx.id', 'DESC')->limit(120);
        return $this->db->get()->result();
    }

    public function dispense_prescription($rxId)
    {
        $p  = db_prefix();
        $rx = $this->db->where('id', (int) $rxId)->get($p . 'q4i_cln_prescriptions')->row();
        if (!$rx) {
            throw new \RuntimeException('Prescription line not found.');
        }
        if ((int) $rx->dispensed === 1) {
            return $rx; // idempotent
        }

        $settings = q4i_clinic_get_settings();
        if ($settings['dispense_mode'] === 'warehouse_pharmacy' && (int) $rx->warehouse_item_id > 0 && q4i_clinic_warehouse_available()) {
            $this->deduct_warehouse_drug((int) $rx->warehouse_item_id, (int) $rx->qty);
        }

        $this->db->where('id', (int) $rxId)->update($p . 'q4i_cln_prescriptions', [
            'dispensed'    => 1,
            'dispensed_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->db->where('id', (int) $rxId)->get($p . 'q4i_cln_prescriptions')->row();
    }

    private function deduct_warehouse_drug($commodityId, $qtyToDeduct)
    {
        $p = db_prefix();
        if ($qtyToDeduct <= 0 || !$this->db->table_exists($p . 'inventory_manage')) {
            return;
        }
        $rows = $this->db->where('commodity_id', (int) $commodityId)->order_by('id', 'ASC')->get($p . 'inventory_manage')->result();
        $rem  = (float) $qtyToDeduct;
        foreach ($rows as $r) {
            $avail = (float) ($r->inventory_number ?? 0);
            if ($avail <= 0) {
                continue;
            }
            $take = min($avail, $rem);
            $this->db->where('id', (int) $r->id)->update($p . 'inventory_manage', [
                'inventory_number' => (string) max(0.0, round($avail - $take, 2)),
            ]);
            $rem = round($rem - $take, 2);
            if ($rem <= 0) {
                break;
            }
        }
    }

    public function get_warehouse_drugs()
    {
        if (!q4i_clinic_warehouse_available()) {
            return [];
        }
        return $this->db->select('id, description, commodity_code, rate')->order_by('description', 'ASC')->get(db_prefix() . 'items')->result();
    }

    public function get_lab_orders($pendingOnly = false)
    {
        $p = db_prefix();
        $this->db->select('lo.*, pt.mrn, pt.full_name AS patient_name');
        $this->db->from($p . 'q4i_cln_lab_orders AS lo');
        $this->db->join($p . 'q4i_cln_patients AS pt', 'pt.id = lo.patient_id', 'left');
        if ($pendingOnly) {
            $this->db->where_in('lo.status', ['ordered', 'sample_collected']);
        }
        $this->db->order_by('lo.id', 'DESC')->limit(120);
        $rows = $this->db->get()->result();
        foreach ($rows as $row) {
            $row->result_file_url = !empty($row->result_file) ? q4i_clinic_upload_url($row->result_file, 'lab_results') : '';
        }
        return $rows;
    }

    public function complete_lab_order($labId, $summary, $resultFile = null)
    {
        $upd = [
            'status'         => 'completed',
            'result_summary' => trim((string) $summary),
            'reported_at'    => date('Y-m-d H:i:s'),
        ];
        if ($resultFile) {
            $upd['result_file'] = $resultFile;
        }
        $this->db->where('id', (int) $labId)->update(db_prefix() . 'q4i_cln_lab_orders', $upd);
    }

    /* =========================================================================
     * HMO / INSURANCE SPLIT BILLING & PERFEX INVOICE CLAIMS
     * ====================================================================== */

    public function create_bill_from_encounter($encounterId, $hmoAuthCode = '', $overrideCoveragePct = null)
    {
        $enc = $this->get_encounter((int) $encounterId);
        if (!$enc) {
            throw new \RuntimeException('Clinical encounter not found.');
        }

        $p        = db_prefix();
        $settings = q4i_clinic_get_settings();
        $lines    = [];
        $gross    = 0.0;

        $consultFee = max(0.0, (float) ($enc->consultation_fee ?? 0));
        if ($consultFee > 0) {
            $lines[] = ['description' => 'Consultation (' . ($enc->doctor_name ?: 'Doctor') . ')', 'qty' => 1, 'rate' => $consultFee, 'total' => $consultFee];
            $gross += $consultFee;
        }

        foreach ($enc->prescriptions as $rx) {
            if ((float) $rx->line_total > 0) {
                $lines[] = ['description' => 'Rx: ' . $rx->drug_name, 'qty' => (int) $rx->qty, 'rate' => (float) $rx->unit_price, 'total' => (float) $rx->line_total];
                $gross += (float) $rx->line_total;
            }
        }

        foreach ($enc->lab_orders as $lo) {
            if ((float) $lo->price > 0) {
                $lines[] = ['description' => $lo->category . ': ' . $lo->test_name, 'qty' => 1, 'rate' => (float) $lo->price, 'total' => (float) $lo->price];
                $gross += (float) $lo->price;
            }
        }

        $hmoId       = (int) ($enc->hmo_id ?? 0);
        $coveragePct = 0.0;
        if ($settings['enable_hmo'] && $hmoId > 0) {
            $hmo = $this->db->where('id', $hmoId)->get($p . 'q4i_cln_hmos')->row();
            if ($hmo && (int) $hmo->is_active === 1) {
                $coveragePct = ($overrideCoveragePct !== null && $overrideCoveragePct !== '')
                    ? (float) $overrideCoveragePct
                    : (float) $hmo->default_coverage_pct;
            }
        }

        $split      = q4i_clinic_compute_hmo_split($gross, $coveragePct);
        $billNumber = 'CLB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $now        = date('Y-m-d H:i:s');

        $this->db->insert($p . 'q4i_cln_bills', [
            'bill_number'            => $billNumber,
            'patient_id'             => (int) $enc->patient_id,
            'encounter_id'           => (int) $enc->id,
            'hmo_id'                 => $hmoId,
            'hmo_auth_code'          => trim((string) $hmoAuthCode),
            'gross_total'            => $split['gross_total'],
            'hmo_coverage_pct'       => $split['hmo_coverage_pct'],
            'hmo_share_amount'       => $split['hmo_share_amount'],
            'patient_share_amount'   => $split['patient_share_amount'],
            'patient_paid_amount'    => 0.00,
            'patient_payment_status' => $split['patient_share_amount'] <= 0 ? 'paid' : 'unpaid',
            'hmo_claim_status'       => $split['hmo_share_amount'] > 0 ? 'pending_claim' : 'none',
            'line_items_json'        => json_encode($lines),
            'created_at'             => $now,
        ]);

        $billId = (int) $this->db->insert_id();
        if ($split['patient_share_amount'] > 0) {
            $this->sync_patient_invoice($billId);
        }

        return $this->get_bill($billId);
    }

    public function sync_patient_invoice($billId)
    {
        $bill = $this->get_bill((int) $billId);
        if (!$bill || (float) $bill->patient_share_amount <= 0) {
            return null;
        }

        $this->load->model('invoices_model');
        if ((int) $bill->patient_perfex_invoice_id > 0) {
            $existing = $this->invoices_model->get((int) $bill->patient_perfex_invoice_id);
            if ($existing) {
                return $existing;
            }
        }

        $clientId = $this->resolve_clinic_client_id((int) $bill->patient_id);
        if ($clientId <= 0) {
            return null;
        }

        $this->load->model('payment_modes_model');
        $activeModes = array_column($this->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }

        $currency   = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId = $currency ? (int) $currency->id : 1;
        $nextNumber = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $clientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $bill->patient_share_amount,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $bill->patient_share_amount,
            'adjustment'            => 0,
            'billing_street'        => 'Clinic Bill #' . $bill->bill_number . ' (' . $bill->patient_name . ')',
            'allowed_payment_modes' => $activeModes,
            'clientnote'            => 'Patient Co-Pay / Visit Bill #' . $bill->bill_number . ($bill->hmo_coverage_pct > 0 ? ' (HMO Covered ' . (float) $bill->hmo_coverage_pct . '%)' : ''),
            'newitems'              => [[
                'order'            => 1,
                'description'      => 'Clinical Visit & Care Services — #' . $bill->bill_number,
                'long_description' => 'Patient Share (' . (100 - (float) $bill->hmo_coverage_pct) . '% of Gross ' . q4i_clinic_money($bill->gross_total) . ')',
                'qty'              => 1,
                'unit'             => 'Visit',
                'rate'             => (float) $bill->patient_share_amount,
                'taxname'          => [],
            ]],
        ]);

        if ($invId) {
            $this->db->where('id', (int) $bill->id)->update(db_prefix() . 'q4i_cln_bills', [
                'patient_perfex_invoice_id' => (int) $invId,
            ]);
            return $this->invoices_model->get((int) $invId);
        }
        return null;
    }

    public function record_patient_bill_payment($billId, $amount, $method = 'cash', $ref = '')
    {
        $bill = $this->get_bill((int) $billId);
        if (!$bill) {
            throw new \RuntimeException('Clinic bill not found.');
        }
        $amt = round((float) $amount, 2);
        if ($amt <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        if ((int) $bill->patient_perfex_invoice_id > 0) {
            $this->load->model('payments_model');
            $this->payments_model->add([
                'invoiceid'                  => (int) $bill->patient_perfex_invoice_id,
                'amount'                     => $amt,
                'paymentmode'                => $method,
                'transactionid'              => $ref,
                'note'                       => 'Clinic Co-Pay #' . $bill->bill_number,
                'do_not_redirect'            => true,
                'do_not_send_email_template' => true,
            ]);
        }

        $newPaid = round((float) $bill->patient_paid_amount + $amt, 2);
        $status  = $newPaid >= (float) $bill->patient_share_amount ? 'paid' : 'partial';

        $this->db->where('id', (int) $bill->id)->update(db_prefix() . 'q4i_cln_bills', [
            'patient_paid_amount'    => $newPaid,
            'patient_payment_status' => $status,
        ]);

        return $this->get_bill((int) $bill->id);
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'q4i_cln_bills')) {
            return;
        }
        $bill = $this->db->where('patient_perfex_invoice_id', (int) $invoiceId)->get($p . 'q4i_cln_bills')->row();
        if ($bill && $bill->patient_payment_status !== 'paid') {
            $newPaid = round((float) $bill->patient_paid_amount + (float) $payment->amount, 2);
            $status  = $newPaid >= (float) $bill->patient_share_amount ? 'paid' : 'partial';
            $this->db->where('id', (int) $bill->id)->update($p . 'q4i_cln_bills', [
                'patient_paid_amount'    => $newPaid,
                'patient_payment_status' => $status,
            ]);
        }

        // Also update HMO consolidated claims if paid against hmo_perfex_invoice_id
        $this->db->where('hmo_perfex_invoice_id', (int) $invoiceId)->update($p . 'q4i_cln_bills', ['hmo_claim_status' => 'paid']);
    }

    /**
     * Consolidate pending HMO claims into one submitted batch Perfex Invoice.
     *
     * @param int $hmoId
     * @param array $billIds
     * @return int Perfex Invoice ID (0 if HMO has no billing client yet)
     */
    public function submit_hmo_claim_batch($hmoId, array $billIds)
    {
        $p   = db_prefix();
        $hmo = $this->db->where('id', (int) $hmoId)->get($p . 'q4i_cln_hmos')->row();
        if (!$hmo || empty($billIds)) {
            throw new \InvalidArgumentException('Select an HMO provider and at least one pending claim.');
        }

        $ids   = array_values(array_unique(array_map('intval', $billIds)));
        $bills = $this->db->where('hmo_id', (int) $hmoId)->where_in('id', $ids)->where('hmo_claim_status', 'pending_claim')->get($p . 'q4i_cln_bills')->result();
        if (empty($bills)) {
            throw new \RuntimeException('No eligible pending HMO claims matched.');
        }

        $clientId = (int) $hmo->billing_client_id;
        if ($clientId <= 0) {
            $existing = $this->db->where('company', $hmo->name)->get($p . 'clients')->row();
            if ($existing) {
                $clientId = (int) $existing->userid;
            } else {
                $this->db->insert($p . 'clients', ['company' => $hmo->name, 'datecreated' => date('Y-m-d H:i:s'), 'active' => 1]);
                $clientId = (int) $this->db->insert_id();
            }
            $this->db->where('id', (int) $hmo->id)->update($p . 'q4i_cln_hmos', ['billing_client_id' => $clientId]);
        }

        $newItems = [];
        $total    = 0.0;
        $idx      = 1;
        foreach ($bills as $b) {
            $amt   = (float) $b->hmo_share_amount;
            $total += $amt;
            $newItems[] = [
                'order'            => $idx++,
                'description'      => 'HMO Claim #' . $b->bill_number . ($b->hmo_auth_code ? ' (Auth: ' . $b->hmo_auth_code . ')' : ''),
                'long_description' => 'Coverage ' . (float) $b->hmo_coverage_pct . '% of ' . q4i_clinic_money($b->gross_total),
                'qty'              => 1,
                'unit'             => 'Claim',
                'rate'             => $amt,
                'taxname'          => [],
            ];
        }

        $this->load->model('invoices_model');
        $currency   = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId = $currency ? (int) $currency->id : 1;
        $nextNumber = (int) (get_option('next_invoice_number') ?: 1);

        $invId = (int) $this->invoices_model->add([
            'clientid'              => $clientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d', strtotime('+30 days')),
            'currency'              => $currencyId,
            'subtotal'              => round($total, 2),
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => round($total, 2),
            'adjustment'            => 0,
            'billing_street'        => $hmo->name . ' Monthly Claims Batch',
            'allowed_payment_modes' => ['1', 'bank'],
            'clientnote'            => 'Consolidated HMO Claims (' . count($bills) . ' patient visits)',
            'newitems'              => $newItems,
        ]);

        $this->db->where_in('id', array_map(fn($x) => (int) $x->id, $bills))->update($p . 'q4i_cln_bills', [
            'hmo_claim_status'      => 'submitted',
            'hmo_perfex_invoice_id' => $invId,
        ]);

        return $invId;
    }

    private function resolve_clinic_client_id($patientId)
    {
        $configured = (int) get_option('q4i_cln_walkin_client_id');
        $clientsTbl = db_prefix() . 'clients';
        if ($configured > 0 && $this->db->where('userid', $configured)->count_all_results($clientsTbl) > 0) {
            return $configured;
        }
        $existing = $this->db->where('company', 'Clinic & Hospital Patient Billing')->get($clientsTbl)->row();
        if ($existing) {
            update_option('q4i_cln_walkin_client_id', (string) $existing->userid);
            return (int) $existing->userid;
        }
        $this->db->insert($clientsTbl, [
            'company'     => 'Clinic & Hospital Patient Billing',
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $newId = (int) $this->db->insert_id();
        if ($newId > 0) {
            update_option('q4i_cln_walkin_client_id', (string) $newId);
        }
        return $newId;
    }

    public function get_bill($billId)
    {
        $p = db_prefix();
        return $this->db
            ->select('b.*, pt.mrn, pt.full_name AS patient_name, h.name AS hmo_name')
            ->from($p . 'q4i_cln_bills AS b')
            ->join($p . 'q4i_cln_patients AS pt', 'pt.id = b.patient_id', 'left')
            ->join($p . 'q4i_cln_hmos AS h', 'h.id = b.hmo_id', 'left')
            ->where('b.id', (int) $billId)
            ->get()
            ->row();
    }

    public function get_bills($hmoClaimStatus = '')
    {
        $p = db_prefix();
        $this->db->select('b.*, pt.mrn, pt.full_name AS patient_name, h.name AS hmo_name');
        $this->db->from($p . 'q4i_cln_bills AS b');
        $this->db->join($p . 'q4i_cln_patients AS pt', 'pt.id = b.patient_id', 'left');
        $this->db->join($p . 'q4i_cln_hmos AS h', 'h.id = b.hmo_id', 'left');
        if ($hmoClaimStatus !== '') {
            $this->db->where('b.hmo_claim_status', $hmoClaimStatus);
        }
        $this->db->order_by('b.id', 'DESC')->limit(120);
        return $this->db->get()->result();
    }

    /* =========================================================================
     * INPATIENT WARDS & BED ADMISSIONS
     * ====================================================================== */

    public function get_wards()
    {
        $p     = db_prefix();
        $wards = $this->db->where('is_active', 1)->get($p . 'q4i_cln_wards')->result();
        foreach ($wards as $w) {
            $w->occupied_beds = (int) $this->db->where('ward_id', (int) $w->id)->where('status', 'admitted')->count_all_results($p . 'q4i_cln_admissions');
        }
        return $wards;
    }

    public function get_admissions($status = '')
    {
        $p = db_prefix();
        $this->db->select('a.*, pt.mrn, pt.full_name AS patient_name, w.name AS ward_name, w.daily_bed_rate, d.full_name AS doctor_name');
        $this->db->from($p . 'q4i_cln_admissions AS a');
        $this->db->join($p . 'q4i_cln_patients AS pt', 'pt.id = a.patient_id', 'left');
        $this->db->join($p . 'q4i_cln_wards AS w', 'w.id = a.ward_id', 'left');
        $this->db->join($p . 'q4i_cln_doctors AS d', 'd.id = a.doctor_id', 'left');
        if ($status !== '') {
            $this->db->where('a.status', $status);
        }
        $this->db->order_by('a.id', 'DESC')->limit(100);
        return $this->db->get()->result();
    }

    public function admit_patient(array $data)
    {
        $patientId = (int) ($data['patient_id'] ?? 0);
        $wardId    = (int) ($data['ward_id'] ?? 0);
        $bedLabel  = trim((string) ($data['bed_label'] ?? 'Bed 1'));
        if ($patientId <= 0 || $wardId <= 0) {
            throw new \InvalidArgumentException('Patient and Ward are required.');
        }

        $p = db_prefix();
        $ward = $this->db->where('id', $wardId)->get($p . 'q4i_cln_wards')->row();
        $occupied = (int) $this->db->where('ward_id', $wardId)->where('status', 'admitted')->count_all_results($p . 'q4i_cln_admissions');
        if ($ward && $occupied >= (int) $ward->total_beds) {
            throw new \RuntimeException('Selected ward is at full bed capacity.');
        }

        $code = 'ADM-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert($p . 'q4i_cln_admissions', [
            'admission_code' => $code,
            'patient_id'     => $patientId,
            'ward_id'        => $wardId,
            'bed_label'      => $bedLabel,
            'doctor_id'      => (int) ($data['doctor_id'] ?? 0),
            'admitted_at'    => date('Y-m-d H:i:s'),
            'status'         => 'admitted',
            'daily_notes'    => trim((string) ($data['daily_notes'] ?? '')),
        ]);
        return (int) $this->db->insert_id();
    }

    public function discharge_patient($admissionId, $summary = '')
    {
        $this->db->where('id', (int) $admissionId)->update(db_prefix() . 'q4i_cln_admissions', [
            'status'            => 'discharged',
            'discharged_at'     => date('Y-m-d H:i:s'),
            'discharge_summary' => trim((string) $summary),
        ]);
    }
}
