<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dynamic_qr_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get single QR or list of all QRs
     */
    public function get($id = '')
    {
        if (is_numeric($id)) {
            $this->db->where('id', $id);
            return $this->db->get(db_prefix() . 'dynamic_qrs')->row();
        }

        $this->db->order_by('created_at', 'DESC');
        return $this->db->get(db_prefix() . 'dynamic_qrs')->result_array();
    }

    /**
     * Fetch QR by dynamic slug with smart fallbacks (exact, case-insensitive, suffix fallback)
     */
    public function get_by_slug($slug)
    {
        $slug = trim($slug);
        if (empty($slug)) {
            return null;
        }

        // 1. Exact match
        $this->db->where('slug', $slug);
        $row = $this->db->get(db_prefix() . 'dynamic_qrs')->row();
        if ($row) {
            return $row;
        }

        // 2. Case-insensitive match
        $this->db->where('LOWER(slug)', strtolower($slug));
        $row = $this->db->get(db_prefix() . 'dynamic_qrs')->row();
        if ($row) {
            return $row;
        }

        // 3. Smart fallback: check if suffixed version exists (e.g. "q4i" matches "q4i-1")
        $this->db->like('slug', $slug . '-', 'after');
        $this->db->order_by('id', 'DESC');
        $row = $this->db->get(db_prefix() . 'dynamic_qrs')->row();
        if ($row) {
            return $row;
        }

        return null;
    }

    /**
     * Get QR assigned to a staff member
     */
    public function get_by_staff_id($staff_id)
    {
        $this->db->where('staff_id', $staff_id);
        $this->db->where('type', 'staff');
        return $this->db->get(db_prefix() . 'dynamic_qrs')->row();
    }

    /**
     * Add new Dynamic QR record
     */
    public function add($data)
    {
        $data['slug'] = $this->generate_unique_slug($data['slug'] ?? $data['title']);
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $data['total_scans'] = 0;
        $data['is_active'] = isset($data['is_active']) ? (int) $data['is_active'] : 1;

        if (isset($data['qr_styling']) && is_array($data['qr_styling'])) {
            $data['qr_styling'] = json_encode($data['qr_styling']);
        }

        $this->db->insert(db_prefix() . 'dynamic_qrs', $data);
        $insert_id = $this->db->insert_id();

        if ($insert_id) {
            log_activity('New Dynamic QR Code Created [ID: ' . $insert_id . ', Slug: ' . $data['slug'] . ']');
        }

        return $insert_id;
    }

    /**
     * Update existing Dynamic QR record
     */
    public function update($data, $id)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');

        if (isset($data['qr_styling']) && is_array($data['qr_styling'])) {
            $data['qr_styling'] = json_encode($data['qr_styling']);
        }

        $this->db->where('id', $id);
        $this->db->update(db_prefix() . 'dynamic_qrs', $data);

        if ($this->db->affected_rows() > 0) {
            log_activity('Dynamic QR Code Updated [ID: ' . $id . ']');
            return true;
        }

        return false;
    }

    /**
     * Delete QR record and its scan logs
     */
    public function delete($id)
    {
        $qr = $this->get($id);
        if (!$qr) {
            return false;
        }

        // Delete logo file if custom uploaded
        if (!empty($qr->logo_path) && file_exists($qr->logo_path)) {
            unlink($qr->logo_path);
        }

        $this->db->where('qr_id', $id);
        $this->db->delete(db_prefix() . 'dynamic_qr_scans');

        $this->db->where('id', $id);
        $this->db->delete(db_prefix() . 'dynamic_qrs');

        log_activity('Dynamic QR Code Deleted [ID: ' . $id . ']');
        return true;
    }

    /**
     * Log scan event and increment counter
     */
    public function log_scan($qr_id)
    {
        // 1. Increment total scans
        $this->db->set('total_scans', 'total_scans+1', false);
        $this->db->where('id', $qr_id);
        $this->db->update(db_prefix() . 'dynamic_qrs');

        // 2. Detect basic device type
        $user_agent = $this->input->user_agent();
        $device = 'Desktop';
        if ($this->agent->is_mobile('iphone') || $this->agent->is_mobile('ipad')) {
            $device = 'iOS';
        } elseif ($this->agent->is_mobile('android')) {
            $device = 'Android';
        } elseif ($this->agent->is_mobile()) {
            $device = 'Mobile';
        }

        // 3. Insert scan log
        $this->db->insert(db_prefix() . 'dynamic_qr_scans', [
            'qr_id'       => $qr_id,
            'ip_address'  => $this->input->ip_address(),
            'user_agent'  => substr($user_agent, 0, 500),
            'device_type' => $device,
            'scanned_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Create or fetch NFC Business Card for a staff member
     */
    public function get_or_create_staff_card($staff_id)
    {
        $existing = $this->get_by_staff_id($staff_id);
        if ($existing) {
            return $existing;
        }

        $this->load->model('staff_model');
        $staff = $this->staff_model->get($staff_id);
        if (!$staff) {
            return false;
        }

        $slug_candidate = slug_it($staff->firstname . '-' . $staff->lastname);
        $unique_slug = $this->generate_unique_slug($slug_candidate);

        $data = [
            'slug'       => $unique_slug,
            'type'       => 'staff',
            'staff_id'   => $staff_id,
            'title'      => $staff->firstname . ' ' . $staff->lastname . ' - Digital Card',
            'target_url' => '',
            'is_active'  => 1,
            'qr_styling' => json_encode([
                'dotColor'    => '#4f46e5',
                'cornerColor' => '#06b6d4',
                'bgColor'     => '#ffffff',
                'dotStyle'    => 'rounded',
            ]),
        ];

        $insert_id = $this->add($data);
        return $this->get($insert_id);
    }

    /**
     * Helper to generate a clean, unique slug
     */
    private function generate_unique_slug($string, $id = 0)
    {
        $slug = slug_it($string);
        if (empty($slug)) {
            $slug = 'qr-' . substr(md5(uniqid(rand(), true)), 0, 6);
        }

        $i = 1;
        $base_slug = $slug;

        while (true) {
            $this->db->where('slug', $slug);
            if ($id > 0) {
                $this->db->where('id !=', $id);
            }
            $exists = $this->db->get(db_prefix() . 'dynamic_qrs')->num_rows();

            if ($exists == 0) {
                return $slug;
            }

            $slug = $base_slug . '-' . $i;
            $i++;
        }
    }
}
