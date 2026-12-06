<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_physio_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_physio/q4i_physio');
    }

    /* =========================================================================
     * THERAPISTS, MODALITIES, PACKAGES, SPONSORS & EXERCISES
     * ====================================================================== */

    public function get_therapists($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_phy_therapists';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('full_name', 'ASC')->get($t)->result();
    }

    public function save_therapist($data)
    {
        $row = [
            'full_name'     => trim((string) ($data['full_name'] ?? '')),
            'specialty'     => trim((string) ($data['specialty'] ?? 'Musculoskeletal Physio')),
            'session_fee'   => max(0.0, (float) ($data['session_fee'] ?? 15000)),
            'treatment_bay' => trim((string) ($data['treatment_bay'] ?? 'Rehab Suite 1')),
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];
        if ($row['full_name'] === '') {
            throw new \InvalidArgumentException('Therapist name is required.');
        }
        $t = db_prefix() . 'q4i_phy_therapists';
        if (!empty($data['id'])) {
            $this->db->where('id', (int) $data['id'])->update($t, $row);
            return (int) $data['id'];
        }
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_modalities($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_phy_modalities';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('name', 'ASC')->get($t)->result();
    }

    public function save_modality($data)
    {
        $row = [
            'name'          => trim((string) ($data['name'] ?? '')),
            'bay_code'      => strtoupper(trim((string) ($data['bay_code'] ?? ''))),
            'category'      => trim((string) ($data['category'] ?? 'Electrotherapy')),
            'surcharge_fee' => max(0.0, (float) ($data['surcharge_fee'] ?? 0)),
            'status'        => trim((string) ($data['status'] ?? 'available')),
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];
        if ($row['name'] === '' || $row['bay_code'] === '') {
            throw new \InvalidArgumentException('Equipment name and bay code are required.');
        }
        $t = db_prefix() . 'q4i_phy_modalities';
        if (!empty($data['id'])) {
            $this->db->where('id', (int) $data['id'])->update($t, $row);
            return (int) $data['id'];
        }
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_package_templates($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_phy_packages';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('session_count', 'ASC')->get($t)->result();
    }

    public function save_package_template($data)
    {
        $row = [
            'name'          => trim((string) ($data['name'] ?? '')),
            'session_count' => max(1, (int) ($data['session_count'] ?? 6)),
            'price'         => max(0.0, (float) ($data['price'] ?? 0)),
            'validity_days' => max(1, (int) ($data['validity_days'] ?? 90)),
            'description'   => trim((string) ($data['description'] ?? '')),
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];
        if ($row['name'] === '') {
            throw new \InvalidArgumentException('Package template name is required.');
        }
        $t = db_prefix() . 'q4i_phy_packages';
        if (!empty($data['id'])) {
            $this->db->where('id', (int) $data['id'])->update($t, $row);
            return (int) $data['id'];
        }
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_sponsors($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_phy_sponsors';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('name', 'ASC')->get($t)->result();
    }

    public function save_sponsor($data)
    {
        $row = [
            'name'                 => trim((string) ($data['name'] ?? '')),
            'code'                 => strtoupper(trim((string) ($data['code'] ?? ''))),
            'sponsor_type'         => trim((string) ($data['sponsor_type'] ?? 'hmo')),
            'default_coverage_pct' => min(100.0, max(0.0, (float) ($data['default_coverage_pct'] ?? 80))),
            'contact_email'        => trim((string) ($data['contact_email'] ?? '')),
            'phone'                => trim((string) ($data['phone'] ?? '')),
            'is_active'            => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];
        if ($row['name'] === '' || $row['code'] === '') {
            throw new \InvalidArgumentException('Sponsor name and short code are required.');
        }
        $t = db_prefix() . 'q4i_phy_sponsors';
        if (!empty($data['id'])) {
            $this->db->where('id', (int) $data['id'])->update($t, $row);
            return (int) $data['id'];
        }
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_exercises($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_phy_exercises';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('body_region', 'ASC')->order_by('name', 'ASC')->get($t)->result();
    }

    public function save_exercise($data)
    {
        $row = [
            'name'         => trim((string) ($data['name'] ?? '')),
            'body_region'  => trim((string) ($data['body_region'] ?? 'General')),
            'default_sets' => max(1, (int) ($data['default_sets'] ?? 3)),
            'default_reps' => max(1, (int) ($data['default_reps'] ?? 10)),
            'hold_seconds' => max(0, (int) ($data['hold_seconds'] ?? 5)),
            'instructions' => trim((string) ($data['instructions'] ?? '')),
            'video_url'    => trim((string) ($data['video_url'] ?? '')),
            'is_active'    => 1,
        ];
        if ($row['name'] === '') {
            throw new \InvalidArgumentException('Exercise name is required.');
        }
        $t = db_prefix() . 'q4i_phy_exercises';
        if (!empty($data['id'])) {
            $this->db->where('id', (int) $data['id'])->update($t, $row);
            return (int) $data['id'];
        }
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    /* =========================================================================
     * PATIENTS, REHAB CASES & FULL LONGITUDINAL CHART
     * ====================================================================== */

    public function get_patients($search = '')
    {
        $p = db_prefix();
        $this->db->select('pt.*, sp.name AS sponsor_name, sp.default_coverage_pct');
        $this->db->from($p . 'q4i_phy_patients AS pt');
        $this->db->join($p . 'q4i_phy_sponsors AS sp', 'sp.id = pt.sponsor_id', 'left');
        if ($search !== '') {
            $s = $this->db->escape_like_str($search);
            $this->db->where("(pt.full_name LIKE '%{$s}%' OR pt.patient_code LIKE '%{$s}%' OR pt.phone LIKE '%{$s}%')");
        }
        return $this->db->order_by('pt.id', 'DESC')->limit(200)->get()->result();
    }

    public function save_patient($data)
    {
        $p = db_prefix();
        $fullName = trim((string) ($data['full_name'] ?? ''));
        if ($fullName === '') {
            throw new \InvalidArgumentException('Patient full name is required.');
        }

        $row = [
            'full_name'           => $fullName,
            'phone'               => trim((string) ($data['phone'] ?? '')),
            'email'               => trim((string) ($data['email'] ?? '')),
            'gender'              => trim((string) ($data['gender'] ?? 'unknown')),
            'date_of_birth'       => !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
            'occupation_sport'    => trim((string) ($data['occupation_sport'] ?? '')),
            'medical_precautions' => trim((string) ($data['medical_precautions'] ?? '')),
            'sponsor_id'          => (int) ($data['sponsor_id'] ?? 0),
            'sponsor_member_id'   => trim((string) ($data['sponsor_member_id'] ?? '')),
        ];

        if (!empty($data['id'])) {
            $id = (int) $data['id'];
            $this->db->where('id', $id)->update($p . 'q4i_phy_patients', $row);
            return $this->db->where('id', $id)->get($p . 'q4i_phy_patients')->row();
        }

        $row['patient_code'] = 'PHY-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $row['portal_token'] = bin2hex(random_bytes(8));
        $row['created_at']   = date('Y-m-d H:i:s');
        $this->db->insert($p . 'q4i_phy_patients', $row);
        $id = (int) $this->db->insert_id();

        return $this->db->where('id', $id)->get($p . 'q4i_phy_patients')->row();
    }

    public function create_rehab_case($data)
    {
        $p = db_prefix();
        $patientId = (int) ($data['patient_id'] ?? 0);
        $title     = trim((string) ($data['title'] ?? ''));
        if ($patientId <= 0 || $title === '') {
            throw new \InvalidArgumentException('Patient and rehab case diagnosis/title are required.');
        }

        $caseCode = 'REH-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert($p . 'q4i_phy_cases', [
            'case_code'            => $caseCode,
            'patient_id'           => $patientId,
            'therapist_id'         => (int) ($data['therapist_id'] ?? 0),
            'title'                => $title,
            'body_region'          => trim((string) ($data['body_region'] ?? 'Lumbar Spine')),
            'referring_doctor'     => trim((string) ($data['referring_doctor'] ?? '')),
            'injury_date'          => !empty($data['injury_date']) ? $data['injury_date'] : null,
            'baseline_pain_vas'    => min(10, max(0, (int) ($data['baseline_pain_vas'] ?? 6))),
            'baseline_rom_deg'     => max(0, (int) ($data['baseline_rom_deg'] ?? 0)),
            'target_rom_deg'       => max(0, (int) ($data['target_rom_deg'] ?? 120)),
            'primary_joint_metric' => trim((string) ($data['primary_joint_metric'] ?? 'Active ROM (Degrees)')),
            'rehab_goal'           => trim((string) ($data['rehab_goal'] ?? '')),
            'status'               => 'active',
            'created_at'           => date('Y-m-d H:i:s'),
        ]);

        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_phy_cases')->row();
    }

    public function get_cases_for_patient($patientId)
    {
        $p = db_prefix();
        $this->db->select('c.*, th.full_name AS therapist_name');
        $this->db->from($p . 'q4i_phy_cases AS c');
        $this->db->join($p . 'q4i_phy_therapists AS th', 'th.id = c.therapist_id', 'left');
        $this->db->where('c.patient_id', (int) $patientId);
        return $this->db->order_by('c.id', 'DESC')->get()->result();
    }

    public function get_all_active_cases()
    {
        $p = db_prefix();
        $this->db->select('c.*, pt.full_name AS patient_name, pt.patient_code, th.full_name AS therapist_name');
        $this->db->from($p . 'q4i_phy_cases AS c');
        $this->db->join($p . 'q4i_phy_patients AS pt', 'pt.id = c.patient_id', 'left');
        $this->db->join($p . 'q4i_phy_therapists AS th', 'th.id = c.therapist_id', 'left');
        $this->db->where('c.status', 'active');
        return $this->db->order_by('c.id', 'DESC')->limit(150)->get()->result();
    }

    public function get_patient_chart($patientId, $focusCaseId = 0)
    {
        $p = db_prefix();
        $this->db->select('pt.*, sp.name AS sponsor_name, sp.default_coverage_pct');
        $this->db->from($p . 'q4i_phy_patients AS pt');
        $this->db->join($p . 'q4i_phy_sponsors AS sp', 'sp.id = pt.sponsor_id', 'left');
        $this->db->where('pt.id', (int) $patientId);
        $pt = $this->db->get()->row();
        if (!$pt) {
            return null;
        }

        $pt->cases = $this->get_cases_for_patient($pt->id);
        $pt->active_case = null;
        foreach ($pt->cases as $c) {
            if ($focusCaseId > 0 && (int) $c->id === (int) $focusCaseId) {
                $pt->active_case = $c;
                break;
            }
            if (!$pt->active_case && $c->status === 'active') {
                $pt->active_case = $c;
            }
        }
        if (!$pt->active_case && !empty($pt->cases)) {
            $pt->active_case = $pt->cases[0];
        }

        // Chronological sessions for trend curve
        $this->db->select('s.*, th.full_name AS therapist_name, m.name AS modality_name');
        $this->db->from($p . 'q4i_phy_sessions AS s');
        $this->db->join($p . 'q4i_phy_therapists AS th', 'th.id = s.therapist_id', 'left');
        $this->db->join($p . 'q4i_phy_modalities AS m', 'm.id = s.modality_id', 'left');
        $this->db->where('s.patient_id', (int) $pt->id);
        if ($pt->active_case) {
            $this->db->where('s.case_id', (int) $pt->active_case->id);
        }
        $pt->sessions = $this->db->order_by('s.session_date', 'ASC')->order_by('s.id', 'ASC')->get()->result();
        foreach ($pt->sessions as $s) {
            $s->attachment_url = !empty($s->attachment_file) ? q4i_physio_upload_url($s->attachment_file, 'assessments') : '';
        }

        // Packages
        $pt->packages = $this->get_patient_packages($pt->id);

        // HEP Exercises
        $pt->hep_exercises = $pt->active_case ? $this->get_case_exercises((int) $pt->active_case->id) : [];

        // Home Compliance Logs
        $pt->home_logs = $this->db->where('patient_id', (int) $pt->id)->order_by('id', 'DESC')->limit(20)->get($p . 'q4i_phy_home_logs')->result();

        // Upcoming appointments
        $this->db->select('a.*, th.full_name AS therapist_name, m.name AS modality_name');
        $this->db->from($p . 'q4i_phy_appointments AS a');
        $this->db->join($p . 'q4i_phy_therapists AS th', 'th.id = a.therapist_id', 'left');
        $this->db->join($p . 'q4i_phy_modalities AS m', 'm.id = a.modality_id', 'left');
        $this->db->where('a.patient_id', (int) $pt->id);
        $this->db->where_in('a.status', ['scheduled', 'checked_in', 'in_session']);
        $pt->appointments = $this->db->order_by('a.appt_date', 'ASC')->order_by('a.appt_time', 'ASC')->get()->result();

        return $pt;
    }

    public function get_patient_by_portal_token($token)
    {
        $row = $this->db->select('id')->where('portal_token', trim((string) $token))->get(db_prefix() . 'q4i_phy_patients')->row();
        if (!$row) {
            return null;
        }
        return $this->get_patient_chart((int) $row->id);
    }

    /* =========================================================================
     * SCHEDULE & EQUIPMENT MODALITY DOUBLE-BOOKING GUARD
     * ====================================================================== */

    public function get_schedule($date = null, $status = '')
    {
        $p = db_prefix();
        $this->db->select('a.*, pt.patient_code, pt.full_name AS patient_name, pt.phone AS patient_phone, pt.portal_token, c.title AS case_title, c.body_region, th.full_name AS therapist_name, m.name AS modality_name, m.bay_code');
        $this->db->from($p . 'q4i_phy_appointments AS a');
        $this->db->join($p . 'q4i_phy_patients AS pt', 'pt.id = a.patient_id', 'left');
        $this->db->join($p . 'q4i_phy_cases AS c', 'c.id = a.case_id', 'left');
        $this->db->join($p . 'q4i_phy_therapists AS th', 'th.id = a.therapist_id', 'left');
        $this->db->join($p . 'q4i_phy_modalities AS m', 'm.id = a.modality_id', 'left');
        if ($date) {
            $this->db->where('a.appt_date', $date);
        }
        if ($status !== '') {
            $this->db->where('a.status', $status);
        }
        return $this->db->order_by('a.appt_date', 'ASC')->order_by('a.appt_time', 'ASC')->order_by('a.id', 'ASC')->limit(150)->get()->result();
    }

    public function create_appointment($data)
    {
        $p = db_prefix();
        $patientId = (int) ($data['patient_id'] ?? 0);
        if ($patientId <= 0) {
            $pt = $this->save_patient($data);
            $patientId = (int) $pt->id;
        }

        $apptDate    = !empty($data['appt_date']) ? $data['appt_date'] : date('Y-m-d');
        $apptTime    = trim((string) ($data['appt_time'] ?? '09:00'));
        $therapistId = (int) ($data['therapist_id'] ?? 0);
        $modalityId  = (int) ($data['modality_id'] ?? 0);
        $caseId      = (int) ($data['case_id'] ?? 0);

        if ($modalityId > 0) {
            $conflictMod = $this->db
                ->where('modality_id', $modalityId)
                ->where('appt_date', $apptDate)
                ->where('appt_time', $apptTime)
                ->where('status !=', 'cancelled')
                ->get($p . 'q4i_phy_appointments')
                ->row();
            if ($conflictMod) {
                throw new \RuntimeException('Equipment modality bay is already booked at ' . $apptTime . ' on ' . $apptDate . '.');
            }
        }

        if ($therapistId > 0) {
            $conflictTh = $this->db
                ->where('therapist_id', $therapistId)
                ->where('appt_date', $apptDate)
                ->where('appt_time', $apptTime)
                ->where('status !=', 'cancelled')
                ->get($p . 'q4i_phy_appointments')
                ->row();
            if ($conflictTh) {
                throw new \RuntimeException('Selected physiotherapist already has an appointment at ' . $apptTime . ' on ' . $apptDate . '.');
            }
        }

        $code = 'APT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert($p . 'q4i_phy_appointments', [
            'appt_code'    => $code,
            'patient_id'   => $patientId,
            'case_id'      => $caseId,
            'therapist_id' => $therapistId,
            'modality_id'  => $modalityId,
            'appt_date'    => $apptDate,
            'appt_time'    => $apptTime,
            'session_type' => trim((string) ($data['session_type'] ?? 'rehab_session')),
            'status'       => trim((string) ($data['status'] ?? 'scheduled')),
            'notes'        => trim((string) ($data['notes'] ?? '')),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_phy_appointments')->row();
    }

    public function update_appointment_status($apptId, $status)
    {
        $allowed = ['scheduled', 'checked_in', 'in_session', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid appointment status.');
        }
        $this->db->where('id', (int) $apptId)->update(db_prefix() . 'q4i_phy_appointments', ['status' => $status]);
    }

    /* =========================================================================
     * PREPAID PACKAGES, CREDIT DEDUCTION & PERFEX INVOICES / HMO SPLIT
     * ====================================================================== */

    public function get_patient_packages($patientId = 0)
    {
        $p = db_prefix();
        $this->db->select('pp.*, pt.full_name AS patient_name, pt.patient_code, sp.name AS sponsor_name');
        $this->db->from($p . 'q4i_phy_patient_packages AS pp');
        $this->db->join($p . 'q4i_phy_patients AS pt', 'pt.id = pp.patient_id', 'left');
        $this->db->join($p . 'q4i_phy_sponsors AS sp', 'sp.id = pp.sponsor_id', 'left');
        if ($patientId > 0) {
            $this->db->where('pp.patient_id', (int) $patientId);
        }
        $rows = $this->db->order_by('pp.id', 'DESC')->limit(150)->get()->result();
        foreach ($rows as $row) {
            $calc = q4i_physio_compute_package_credit((int) $row->sessions_total, (int) $row->sessions_used);
            $row->sessions_remaining = $calc['sessions_remaining'];
            $row->utilization_pct    = $calc['utilization_pct'];
        }
        return $rows;
    }

    public function get_patient_package($enrollmentId)
    {
        $p = db_prefix();
        $this->db->select('pp.*, pt.full_name AS patient_name, pt.patient_code, pt.phone AS patient_phone, pt.email AS patient_email, pt.clientid AS patient_clientid, sp.name AS sponsor_name');
        $this->db->from($p . 'q4i_phy_patient_packages AS pp');
        $this->db->join($p . 'q4i_phy_patients AS pt', 'pt.id = pp.patient_id', 'left');
        $this->db->join($p . 'q4i_phy_sponsors AS sp', 'sp.id = pp.sponsor_id', 'left');
        $this->db->where('pp.id', (int) $enrollmentId);
        $row = $this->db->get()->row();
        if ($row) {
            $calc = q4i_physio_compute_package_credit((int) $row->sessions_total, (int) $row->sessions_used);
            $row->sessions_remaining = $calc['sessions_remaining'];
            $row->utilization_pct    = $calc['utilization_pct'];
        }
        return $row;
    }

    public function enroll_patient_package($data)
    {
        $p = db_prefix();
        $settings  = q4i_physio_get_settings();
        $patientId = (int) ($data['patient_id'] ?? 0);
        $packageId = (int) ($data['package_id'] ?? 0);
        if ($patientId <= 0 || $packageId <= 0) {
            throw new \InvalidArgumentException('Patient and package plan are required.');
        }

        $pt  = $this->db->where('id', $patientId)->get($p . 'q4i_phy_patients')->row();
        $pkg = $this->db->where('id', $packageId)->get($p . 'q4i_phy_packages')->row();
        if (!$pt || !$pkg) {
            throw new \RuntimeException('Patient or package plan not found.');
        }

        $sponsorId   = (int) ($pt->sponsor_id ?? 0);
        $coveragePct = 0.0;
        if ($settings['enable_corporate'] && $sponsorId > 0) {
            $sp = $this->db->where('id', $sponsorId)->get($p . 'q4i_phy_sponsors')->row();
            if ($sp && (int) $sp->is_active === 1) {
                $coveragePct = isset($data['override_coverage_pct']) && $data['override_coverage_pct'] !== ''
                    ? (float) $data['override_coverage_pct']
                    : (float) $sp->default_coverage_pct;
            }
        }

        $split   = q4i_physio_compute_split((float) $pkg->price, $coveragePct);
        $code    = 'PKP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $expires = date('Y-m-d', strtotime('+' . max(1, (int) $pkg->validity_days) . ' days'));

        $this->db->insert($p . 'q4i_phy_patient_packages', [
            'enrollment_code'      => $code,
            'patient_id'           => $patientId,
            'package_id'           => $packageId,
            'case_id'              => (int) ($data['case_id'] ?? 0),
            'package_name'         => $pkg->name,
            'sessions_total'       => (int) $pkg->session_count,
            'sessions_used'        => 0,
            'gross_amount'         => $split['gross_total'],
            'sponsor_id'           => $sponsorId,
            'sponsor_coverage_pct' => $split['sponsor_coverage_pct'],
            'sponsor_share_amount' => $split['sponsor_share_amount'],
            'patient_share_amount' => $split['patient_share_amount'],
            'paid_amount'          => 0.00,
            'payment_status'       => $split['patient_share_amount'] <= 0 ? 'paid' : 'unpaid',
            'sponsor_claim_status' => $split['sponsor_share_amount'] > 0 ? 'pending_claim' : 'none',
            'expires_at'           => $expires,
            'status'               => 'active',
            'created_at'           => date('Y-m-d H:i:s'),
        ]);

        $enrollId = (int) $this->db->insert_id();
        if ($split['patient_share_amount'] > 0) {
            $this->sync_package_invoice($enrollId);
        }

        return $this->get_patient_package($enrollId);
    }

    public function sync_package_invoice($enrollmentId)
    {
        $pkg = $this->get_patient_package((int) $enrollmentId);
        if (!$pkg || (float) $pkg->patient_share_amount <= 0) {
            return null;
        }

        $this->load->model('invoices_model');
        if ((int) $pkg->perfex_invoice_id > 0) {
            $existing = $this->invoices_model->get((int) $pkg->perfex_invoice_id);
            if ($existing) {
                return $existing;
            }
        }

        $clientId = $this->resolve_physio_client_id((int) $pkg->patient_id);
        if ($clientId <= 0) {
            return null;
        }

        $activeModes = $this->get_active_payment_modes();
        $currency    = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId  = $currency ? (int) $currency->id : 1;
        $nextNumber  = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $clientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $pkg->patient_share_amount,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $pkg->patient_share_amount,
            'adjustment'            => 0,
            'billing_street'        => 'Rehab Package #' . $pkg->enrollment_code . ' (' . $pkg->patient_name . ')',
            'allowed_payment_modes' => $activeModes,
            'clientnote'            => 'Physio Session Package: ' . $pkg->package_name . ' (' . (int) $pkg->sessions_total . ' Sessions)',
            'newitems'              => [[
                'order'            => 1,
                'description'      => $pkg->package_name . ' — #' . $pkg->enrollment_code,
                'long_description' => (int) $pkg->sessions_total . ' Rehab Sessions (Valid until ' . $pkg->expires_at . ')',
                'qty'              => 1,
                'unit'             => 'Pack',
                'rate'             => (float) $pkg->patient_share_amount,
                'taxname'          => [],
            ]],
        ]);

        if ($invId) {
            $this->db->where('id', (int) $pkg->id)->update(db_prefix() . 'q4i_phy_patient_packages', [
                'perfex_invoice_id' => (int) $invId,
            ]);
            return $this->invoices_model->get((int) $invId);
        }
        return null;
    }

    public function record_package_payment($enrollmentId, $amount, $method = 'cash', $ref = '')
    {
        $pkg = $this->get_patient_package((int) $enrollmentId);
        if (!$pkg) {
            throw new \RuntimeException('Patient package enrollment not found.');
        }

        $payAmt = min(max(0.0, (float) $amount), max(0.0, (float) $pkg->patient_share_amount - (float) $pkg->paid_amount));
        if ($payAmt <= 0) {
            return $pkg;
        }

        if ((int) $pkg->perfex_invoice_id > 0 && $method !== 'perfex_webhook') {
            $this->load->model('payments_model');
            $this->payments_model->add([
                'invoiceid'     => (int) $pkg->perfex_invoice_id,
                'amount'        => $payAmt,
                'paymentmode'   => $method,
                'date'          => date('Y-m-d'),
                'transactionid' => $ref ?: ('PHY-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6))),
                'note'          => 'Physio Package Payment — ' . $pkg->enrollment_code,
            ]);
            return $this->get_patient_package($pkg->id);
        }

        $newPaid = round((float) $pkg->paid_amount + $payAmt, 2);
        $status  = $newPaid >= ((float) $pkg->patient_share_amount - 0.01) ? 'paid' : 'partial';

        $this->db->where('id', (int) $pkg->id)->update(db_prefix() . 'q4i_phy_patient_packages', [
            'paid_amount'    => $newPaid,
            'payment_status' => $status,
        ]);

        return $this->get_patient_package($pkg->id);
    }

    public function submit_sponsor_batch($sponsorId)
    {
        $p  = db_prefix();
        $sp = $this->db->where('id', (int) $sponsorId)->get($p . 'q4i_phy_sponsors')->row();
        if (!$sp) {
            throw new \RuntimeException('HMO / Corporate sponsor not found.');
        }

        $pending = $this->db
            ->select('pp.*, pt.full_name AS patient_name, pt.sponsor_member_id')
            ->from($p . 'q4i_phy_patient_packages AS pp')
            ->join($p . 'q4i_phy_patients AS pt', 'pt.id = pp.patient_id', 'left')
            ->where('pp.sponsor_id', (int) $sponsorId)
            ->where('pp.sponsor_share_amount >', 0)
            ->where('pp.sponsor_claim_status', 'pending_claim')
            ->get()
            ->result();

        if (empty($pending)) {
            throw new \RuntimeException('No pending HMO/corporate sponsor claims for ' . $sp->name . '.');
        }

        $clientId = $this->resolve_sponsor_client_id($sp);
        $this->load->model('invoices_model');
        $activeModes = $this->get_active_payment_modes();
        $currency    = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId  = $currency ? (int) $currency->id : 1;
        $nextNumber  = (int) (get_option('next_invoice_number') ?: 1);

        $newItems = [];
        $total    = 0.0;
        $order    = 1;
        foreach ($pending as $row) {
            $amt = (float) $row->sponsor_share_amount;
            $total += $amt;
            $newItems[] = [
                'order'            => $order++,
                'description'      => $row->package_name . ' — ' . ($row->patient_name ?: 'Patient') . ' (' . ($row->sponsor_member_id ?: $row->enrollment_code) . ')',
                'long_description' => 'Sponsor coverage ' . (float) $row->sponsor_coverage_pct . '%',
                'qty'              => 1,
                'unit'             => 'Claim',
                'rate'             => $amt,
                'taxname'          => [],
            ];
        }

        $invId = $this->invoices_model->add([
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
            'billing_street'        => 'Physio Sponsor Batch Claims — ' . $sp->name,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => $newItems,
        ]);

        if ($invId) {
            $ids = array_map(static function ($r) {
                return (int) $r->id;
            }, $pending);
            $this->db->where_in('id', $ids)->update($p . 'q4i_phy_patient_packages', [
                'sponsor_claim_status'      => 'submitted',
                'sponsor_perfex_invoice_id' => (int) $invId,
            ]);
        }

        return ['invoice_id' => (int) $invId, 'claims_count' => count($pending), 'total' => round($total, 2)];
    }

    /* =========================================================================
     * CLINICAL TREATMENT SESSION + ROM TRACKER + ATOMIC CREDIT DEDUCTION
     * ====================================================================== */

    public function record_session($data)
    {
        $p = db_prefix();
        $patientId = (int) ($data['patient_id'] ?? 0);
        $caseId    = (int) ($data['case_id'] ?? 0);
        if ($patientId <= 0 || $caseId <= 0) {
            throw new \InvalidArgumentException('Patient and Rehab Case are required to record a session.');
        }

        $therapistId      = (int) ($data['therapist_id'] ?? 0);
        $modalityId       = (int) ($data['modality_id'] ?? 0);
        $appointmentId    = (int) ($data['appointment_id'] ?? 0);
        $patientPackageId = (int) ($data['patient_package_id'] ?? 0);
        $sessionCode      = 'SES-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $now              = date('Y-m-d H:i:s');

        $this->db->trans_start();

        $packageDeducted = 0;
        $paymentStatus   = 'unpaid';
        $sessionFee      = 0.0;

        if ($patientPackageId > 0) {
            $pack = $this->db->where('id', $patientPackageId)->where('patient_id', $patientId)->get($p . 'q4i_phy_patient_packages')->row();
            if (!$pack || $pack->status !== 'active') {
                throw new \RuntimeException('Selected patient session package is not active.');
            }
            if ((int) $pack->sessions_used >= (int) $pack->sessions_total) {
                throw new \RuntimeException('Selected package #' . $pack->enrollment_code . ' has zero remaining session credits.');
            }
            if (!empty($pack->expires_at) && $pack->expires_at < date('Y-m-d')) {
                throw new \RuntimeException('Selected package #' . $pack->enrollment_code . ' expired on ' . $pack->expires_at . '.');
            }

            $newUsed   = (int) $pack->sessions_used + 1;
            $newStatus = ($newUsed >= (int) $pack->sessions_total) ? 'exhausted' : 'active';
            $this->db->where('id', (int) $pack->id)->update($p . 'q4i_phy_patient_packages', [
                'sessions_used' => $newUsed,
                'status'        => $newStatus,
            ]);
            $packageDeducted = 1;
            $paymentStatus   = 'package_covered';
        } else {
            // Pay-per-visit fee
            if ($therapistId > 0) {
                $th = $this->db->where('id', $therapistId)->get($p . 'q4i_phy_therapists')->row();
                if ($th) {
                    $sessionFee += (float) $th->session_fee;
                }
            }
            if ($modalityId > 0) {
                $mod = $this->db->where('id', $modalityId)->get($p . 'q4i_phy_modalities')->row();
                if ($mod) {
                    $sessionFee += (float) $mod->surcharge_fee;
                }
            }
            if (isset($data['session_fee']) && $data['session_fee'] !== '') {
                $sessionFee = max(0.0, (float) $data['session_fee']);
            }
            if ($sessionFee <= 0) {
                $paymentStatus = 'paid';
            }
        }

        $this->db->insert($p . 'q4i_phy_sessions', [
            'session_code'          => $sessionCode,
            'patient_id'            => $patientId,
            'case_id'               => $caseId,
            'appointment_id'        => $appointmentId,
            'therapist_id'          => $therapistId,
            'modality_id'           => $modalityId,
            'patient_package_id'    => $patientPackageId,
            'package_deducted'      => $packageDeducted,
            'session_date'          => !empty($data['session_date']) ? $data['session_date'] : $now,
            'pre_pain_vas'          => min(10, max(0, (int) ($data['pre_pain_vas'] ?? 5))),
            'post_pain_vas'         => min(10, max(0, (int) ($data['post_pain_vas'] ?? 3))),
            'measured_rom_deg'      => max(0, (int) ($data['measured_rom_deg'] ?? 0)),
            'muscle_strength_grade' => trim((string) ($data['muscle_strength_grade'] ?? '4/5')),
            'treatment_modalities'  => trim((string) ($data['treatment_modalities'] ?? '')),
            'subjective_notes'      => trim((string) ($data['subjective_notes'] ?? '')),
            'objective_notes'       => trim((string) ($data['objective_notes'] ?? '')),
            'plan_notes'            => trim((string) ($data['plan_notes'] ?? '')),
            'session_fee'           => round($sessionFee, 2),
            'payment_status'        => $paymentStatus,
            'attachment_file'       => !empty($data['attachment_file']) ? $data['attachment_file'] : null,
            'created_by'            => function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0,
            'created_at'            => $now,
        ]);

        $sessionId = (int) $this->db->insert_id();

        if ($appointmentId > 0) {
            $this->db->where('id', $appointmentId)->update($p . 'q4i_phy_appointments', ['status' => 'completed']);
        }

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            throw new \RuntimeException('Failed to record treatment session cleanly.');
        }

        if ($packageDeducted === 0 && $sessionFee > 0) {
            $this->sync_session_invoice($sessionId);
        }

        return $this->db->where('id', $sessionId)->get($p . 'q4i_phy_sessions')->row();
    }

    public function sync_session_invoice($sessionId)
    {
        $p = db_prefix();
        $s = $this->db->where('id', (int) $sessionId)->get($p . 'q4i_phy_sessions')->row();
        if (!$s || (float) $s->session_fee <= 0 || (int) $s->perfex_invoice_id > 0) {
            return null;
        }
        $clientId = $this->resolve_physio_client_id((int) $s->patient_id);
        if ($clientId <= 0) {
            return null;
        }

        $this->load->model('invoices_model');
        $activeModes = $this->get_active_payment_modes();
        $currency    = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId  = $currency ? (int) $currency->id : 1;
        $nextNumber  = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $clientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $s->session_fee,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $s->session_fee,
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'       => 1,
                'description' => 'Physiotherapy Treatment Session — #' . $s->session_code,
                'qty'         => 1,
                'unit'        => 'Session',
                'rate'        => (float) $s->session_fee,
                'taxname'     => [],
            ]],
        ]);

        if ($invId) {
            $this->db->where('id', (int) $s->id)->update($p . 'q4i_phy_sessions', ['perfex_invoice_id' => (int) $invId]);
            return $this->invoices_model->get((int) $invId);
        }
        return null;
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment = null)
    {
        $p     = db_prefix();
        $invId = (int) $invoiceId;
        $amt   = $payment && isset($payment->amount) ? (float) $payment->amount : 0.0;

        $pkg = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_phy_patient_packages')->row();
        if ($pkg && $amt > 0) {
            $this->record_package_payment((int) $pkg->id, $amt, 'perfex_webhook');
        }

        $claimRows = $this->db->where('sponsor_perfex_invoice_id', $invId)->get($p . 'q4i_phy_patient_packages')->result();
        if (!empty($claimRows)) {
            $this->db->where('sponsor_perfex_invoice_id', $invId)->update($p . 'q4i_phy_patient_packages', [
                'sponsor_claim_status' => 'settled',
            ]);
        }

        $ses = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_phy_sessions')->row();
        if ($ses) {
            $this->db->where('id', (int) $ses->id)->update($p . 'q4i_phy_sessions', [
                'payment_status' => 'paid',
            ]);
        }
    }

    /* =========================================================================
     * HOME EXERCISE PROGRAM (HEP) & PATIENT HOME COMPLIANCE LOGS
     * ====================================================================== */

    public function get_case_exercises($caseId)
    {
        $p = db_prefix();
        $this->db->select('ce.*, ex.name AS exercise_name, ex.body_region, ex.instructions, ex.video_url');
        $this->db->from($p . 'q4i_phy_case_exercises AS ce');
        $this->db->join($p . 'q4i_phy_exercises AS ex', 'ex.id = ce.exercise_id', 'left');
        $this->db->where('ce.case_id', (int) $caseId);
        $this->db->where('ce.is_active', 1);
        return $this->db->order_by('ce.id', 'ASC')->get()->result();
    }

    public function assign_case_exercise($data)
    {
        $caseId     = (int) ($data['case_id'] ?? 0);
        $patientId  = (int) ($data['patient_id'] ?? 0);
        $exerciseId = (int) ($data['exercise_id'] ?? 0);
        if ($caseId <= 0 || $patientId <= 0 || $exerciseId <= 0) {
            throw new \InvalidArgumentException('Rehab case, patient, and exercise are required.');
        }

        $this->db->insert(db_prefix() . 'q4i_phy_case_exercises', [
            'case_id'        => $caseId,
            'patient_id'     => $patientId,
            'exercise_id'    => $exerciseId,
            'sets'           => max(1, (int) ($data['sets'] ?? 3)),
            'reps'           => max(1, (int) ($data['reps'] ?? 10)),
            'hold_seconds'   => max(0, (int) ($data['hold_seconds'] ?? 5)),
            'frequency_text' => trim((string) ($data['frequency_text'] ?? 'Twice daily')),
            'therapist_cue'  => trim((string) ($data['therapist_cue'] ?? '')),
            'is_active'      => 1,
            'assigned_at'    => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function remove_case_exercise($id)
    {
        $this->db->where('id', (int) $id)->update(db_prefix() . 'q4i_phy_case_exercises', ['is_active' => 0]);
    }

    public function log_home_progress($patientId, $caseId, $painVas, $exercisesCompleted, $feedback = '')
    {
        $this->db->insert(db_prefix() . 'q4i_phy_home_logs', [
            'patient_id'          => (int) $patientId,
            'case_id'             => (int) $caseId,
            'home_pain_vas'       => min(10, max(0, (int) $painVas)),
            'exercises_completed' => max(0, (int) $exercisesCompleted),
            'patient_feedback'    => trim((string) $feedback),
            'logged_at'           => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    /* =========================================================================
     * INTERNAL CLIENT / PAYMENT MODE HELPERS
     * ====================================================================== */

    protected function get_active_payment_modes()
    {
        $this->load->model('payment_modes_model');
        $activeModes = array_column($this->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }
        return $activeModes;
    }

    protected function resolve_physio_client_id($patientId)
    {
        $p  = db_prefix();
        $pt = $this->db->where('id', (int) $patientId)->get($p . 'q4i_phy_patients')->row();
        if (!$pt) {
            return 0;
        }
        if ((int) $pt->clientid > 0) {
            return (int) $pt->clientid;
        }

        $this->db->insert($p . 'clients', [
            'company'     => $pt->full_name . ' (' . $pt->patient_code . ')',
            'phonenumber' => $pt->phone,
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $clientId = (int) $this->db->insert_id();
        if ($clientId > 0) {
            $this->db->where('id', (int) $pt->id)->update($p . 'q4i_phy_patients', ['clientid' => $clientId]);
        }
        return $clientId;
    }

    protected function resolve_sponsor_client_id($sponsor)
    {
        $p = db_prefix();
        if ((int) $sponsor->billing_client_id > 0) {
            return (int) $sponsor->billing_client_id;
        }
        $this->db->insert($p . 'clients', [
            'company'     => $sponsor->name . ' (' . $sponsor->code . ')',
            'phonenumber' => $sponsor->phone,
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $clientId = (int) $this->db->insert_id();
        if ($clientId > 0) {
            $this->db->where('id', (int) $sponsor->id)->update($p . 'q4i_phy_sponsors', ['billing_client_id' => $clientId]);
        }
        return $clientId;
    }
}
