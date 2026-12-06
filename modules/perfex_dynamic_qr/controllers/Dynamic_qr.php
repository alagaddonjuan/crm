<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dynamic_qr extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('dynamic_qr_model');

        if (!has_permission('dynamic_qr', '', 'view')) {
            access_denied('Dynamic QR');
        }
    }

    /**
     * List all dynamic QR codes
     */
    public function index()
    {
        $data['title'] = 'Dynamic QR Codes & NFC Hub';
        $data['qrs']   = $this->dynamic_qr_model->get();
        $this->render_view('manage', $data);
    }

    /**
     * Create new dynamic QR code (Marketing or Custom)
     */
    public function create()
    {
        if (!has_permission('dynamic_qr', '', 'create')) {
            access_denied('Dynamic QR Create');
        }

        if ($this->input->post()) {
            $insert_data = [
                'title'      => $this->input->post('title'),
                'slug'       => $this->input->post('slug'),
                'type'       => $this->input->post('type') ?: 'marketing',
                'target_url' => $this->input->post('target_url'),
                'staff_id'   => $this->input->post('staff_id') ?: null,
                'is_active'  => $this->input->post('is_active') !== null ? (int)$this->input->post('is_active') : 1,
                'qr_styling' => [
                    'dotColor'    => $this->input->post('dot_color') ?: '#4f46e5',
                    'cornerColor' => $this->input->post('corner_color') ?: '#06b6d4',
                    'bgColor'     => $this->input->post('bg_color') ?: '#ffffff',
                    'dotStyle'    => $this->input->post('dot_style') ?: 'rounded',
                ],
            ];

            // Handle custom logo upload if provided
            if (isset($_FILES['logo']) && !empty($_FILES['logo']['name'])) {
                $upload_path = get_upload_path_by_type('dynamic_qr');
                $config['upload_path']   = $upload_path;
                $config['allowed_types'] = 'png|jpg|jpeg|svg|webp';
                $config['max_size']      = 2048; // 2MB
                $config['encrypt_name']  = true;

                $this->load->library('upload', $config);
                if ($this->upload->do_upload('logo')) {
                    $upload_data = $this->upload->data();
                    $insert_data['logo_path'] = 'uploads/dynamic_qr/' . $upload_data['file_name'];
                }
            }

            $id = $this->dynamic_qr_model->add($insert_data);
            if ($id) {
                set_alert('success', 'Dynamic QR Code created successfully!');
                redirect(admin_url('perfex_dynamic_qr/dynamic_qr'));
            }
        }

        $this->load->model('staff_model');
        $data['staff_members'] = $this->staff_model->get('', ['active' => 1]);
        $data['title'] = 'Create Dynamic QR Code';
        $this->render_view('create', $data);
    }

    /**
     * Edit existing QR destination URL or styling without changing the printed QR code
     */
    public function edit($id)
    {
        if (!has_permission('dynamic_qr', '', 'edit')) {
            access_denied('Dynamic QR Edit');
        }

        $qr = $this->dynamic_qr_model->get($id);
        if (!$qr) {
            blank_page('QR Code Not Found');
        }

        if ($this->input->post()) {
            $update_data = [
                'title'      => $this->input->post('title'),
                'target_url' => $this->input->post('target_url'),
                'is_active'  => $this->input->post('is_active') !== null ? (int)$this->input->post('is_active') : 1,
                'qr_styling' => [
                    'dotColor'    => $this->input->post('dot_color') ?: '#4f46e5',
                    'cornerColor' => $this->input->post('corner_color') ?: '#06b6d4',
                    'bgColor'     => $this->input->post('bg_color') ?: '#ffffff',
                    'dotStyle'    => $this->input->post('dot_style') ?: 'rounded',
                ],
            ];

            if ($this->input->post('remove_logo')) {
                if (!empty($qr->logo_path) && file_exists(FCPATH . $qr->logo_path)) {
                    unlink(FCPATH . $qr->logo_path);
                }
                $update_data['logo_path'] = null;
            }

            if (isset($_FILES['logo']) && !empty($_FILES['logo']['name'])) {
                $upload_path = get_upload_path_by_type('dynamic_qr');
                $config['upload_path']   = $upload_path;
                $config['allowed_types'] = 'png|jpg|jpeg|svg|webp';
                $config['max_size']      = 2048;
                $config['encrypt_name']  = true;

                $this->load->library('upload', $config);
                if ($this->upload->do_upload('logo')) {
                    $upload_data = $this->upload->data();
                    $update_data['logo_path'] = 'uploads/dynamic_qr/' . $upload_data['file_name'];
                }
            }

            $success = $this->dynamic_qr_model->update($update_data, $id);
            if ($success) {
                set_alert('success', 'Dynamic QR Code updated. All printed codes and NFC tags reflect changes immediately.');
            }
            redirect(admin_url('perfex_dynamic_qr/dynamic_qr'));
        }

        $this->load->model('staff_model');
        $data['qr'] = $qr;
        $data['staff_members'] = $this->staff_model->get('', ['active' => 1]);
        $data['title'] = 'Edit Dynamic QR Code: ' . $qr->title;
        $this->render_view('create', $data);
    }

    /**
     * 1-Click status toggle: Active / Inactive
     */
    public function change_qr_status($id, $status)
    {
        if (!has_permission('dynamic_qr', '', 'edit')) {
            access_denied('Dynamic QR Edit');
        }

        $this->dynamic_qr_model->update(['is_active' => (int) $status], $id);
        set_alert('success', 'QR Code status changed to ' . ((int)$status === 1 ? 'Active' : 'Inactive') . '.');
        redirect(admin_url('perfex_dynamic_qr/dynamic_qr'));
    }

    /**
     * Overview of all Staff NFC Business Cards
     */
    public function staff_cards()
    {
        $this->load->model('staff_model');
        $staff = $this->staff_model->get('', ['active' => 1]);

        $staff_cards = [];
        foreach ($staff as $member) {
            $qr = $this->dynamic_qr_model->get_or_create_staff_card($member['staffid']);
            $staff_cards[] = [
                'staff' => $member,
                'qr'    => $qr,
            ];
        }

        $data['title']       = 'Staff NFC Digital Business Cards';
        $data['staff_cards'] = $staff_cards;
        $this->render_view('staff_cards', $data);
    }

    /**
     * Delete QR code
     */
    public function delete($id)
    {
        if (!has_permission('dynamic_qr', '', 'delete')) {
            access_denied('Dynamic QR Delete');
        }

        if ($this->dynamic_qr_model->delete($id)) {
            set_alert('success', 'Dynamic QR Code deleted successfully.');
        } else {
            set_alert('warning', 'Could not delete Dynamic QR Code.');
        }

        redirect(admin_url('perfex_dynamic_qr/dynamic_qr'));
    }

    /**
     * Universal view renderer
     */
    private function render_view($view, $data = [])
    {
        try {
            $this->load->view($view, $data);
        } catch (Exception $e) {
            $this->load->view('perfex_dynamic_qr/' . $view, $data);
        }
    }
}
