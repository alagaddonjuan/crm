<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_church extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        $this->load->helper('q4i_church/q4i_church');
        $this->load->model('q4i_church/q4i_church_model', 'chr_model');
    }

    public function index()
    {
        return $this->members();
    }

    public function members()
    {
        $stage  = trim((string) $this->input->get('stage', true));
        $search = trim((string) $this->input->get('q', true));

        $data['title']        = _l('q4i_chr_members');
        $data['settings']     = q4i_church_get_settings();
        $data['members']      = $this->chr_model->get_members($stage, $search);
        $data['campuses']     = $this->chr_model->get_campuses(true);
        $data['groups']       = $this->chr_model->get_groups(true);
        $data['filter_stage'] = $stage;
        $data['search']       = $search;
        $this->load->view('q4i_church/members', $data);
    }

    public function save_member()
    {
        if (staff_cant('create', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $m = $this->chr_model->save_member($this->input->post(null, true));
            set_alert('success', 'Member ' . $m->full_name . ' (' . $m->member_code . ') saved.');
            redirect(admin_url('q4i_church/member/' . (int) $m->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_church/members'));
        }
    }

    public function member($memberId)
    {
        $member = $this->chr_model->get_member_profile((int) $memberId);
        if (!$member) {
            show_404();
        }
        $data['title']    = $member->full_name . ' (' . $member->member_code . ')';
        $data['settings'] = q4i_church_get_settings();
        $data['member']   = $member;
        $this->load->view('q4i_church/member_profile', $data);
    }

    public function log_followup()
    {
        if (staff_cant('create', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $memberId = (int) ($post['member_id'] ?? 0);
        try {
            $this->chr_model->log_followup(
                $memberId,
                $post['channel'] ?? 'Phone / WhatsApp',
                $post['notes'] ?? '',
                $post['new_stage'] ?? ''
            );
            set_alert('success', 'Pastoral follow-up logged.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/member/' . $memberId));
    }

    public function services()
    {
        $data['title']    = _l('q4i_chr_services');
        $data['settings'] = q4i_church_get_settings();
        $data['services'] = $this->chr_model->get_services();
        $data['checkins'] = $this->chr_model->get_checkins();
        $data['campuses'] = $this->chr_model->get_campuses(true);
        $data['members']  = $this->chr_model->get_members();
        $this->load->view('q4i_church/services', $data);
    }

    public function log_service()
    {
        if (staff_cant('create', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $srv = $this->chr_model->log_service($this->input->post(null, true));
            set_alert('success', 'Service #' . $srv->service_code . ' logged (Total Attendance: ' . (int) $srv->total_attendance . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/services'));
    }

    public function checkin()
    {
        if (staff_cant('create', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $ck = $this->chr_model->check_in_person($this->input->post(null, true));
            set_alert('success', 'Badge #' . $ck->checkin_code . ' issued (Security Pickup PIN: ' . $ck->security_pin . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/services'));
    }

    public function checkout()
    {
        if (staff_cant('edit', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $this->chr_model->check_out_person(
                (int) $this->input->post('checkin_id'),
                $this->input->post('security_pin', true)
            );
            set_alert('success', 'Pickup verified cleanly.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/services'));
    }

    public function groups()
    {
        $data['title']    = _l('q4i_chr_groups');
        $data['settings'] = q4i_church_get_settings();
        $data['groups']   = $this->chr_model->get_groups(false);
        $data['campuses'] = $this->chr_model->get_campuses(true);
        $this->load->view('q4i_church/groups', $data);
    }

    public function save_group()
    {
        if (staff_cant('create', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $this->chr_model->save_group($this->input->post(null, true));
            set_alert('success', 'Cell group / ministry unit saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/groups'));
    }

    public function giving()
    {
        $data['title']    = _l('q4i_chr_giving');
        $data['settings'] = q4i_church_get_settings();
        $data['giving']   = $this->chr_model->get_giving();
        $data['pledges']  = $this->chr_model->get_pledges();
        $data['members']  = $this->chr_model->get_members();
        $data['campuses'] = $this->chr_model->get_campuses(true);
        $this->load->view('q4i_church/giving', $data);
    }

    public function record_giving()
    {
        if (staff_cant('create', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $gv = $this->chr_model->record_giving($this->input->post(null, true));
            set_alert('success', 'Giving Receipt #' . $gv->receipt_code . ' recorded (' . q4i_church_money($gv->amount) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/giving'));
    }

    public function create_pledge()
    {
        if (staff_cant('create', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $pl = $this->chr_model->create_pledge($this->input->post(null, true));
            set_alert('success', 'Building / Seed Pledge #' . $pl->pledge_code . ' recorded.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/giving'));
    }

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        $data['title']    = _l('q4i_chr_settings');
        $data['settings'] = q4i_church_get_settings();
        $data['presets']  = q4i_church_presets();
        $data['campuses'] = $this->chr_model->get_campuses(false);
        $this->load->view('q4i_church/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        $key = trim((string) $this->input->post('preset_key', true));
        if (q4i_church_apply_preset($key)) {
            set_alert('success', 'Church & Ministry operating profile switched.');
        } else {
            set_alert('danger', 'Unknown preset key.');
        }
        redirect(admin_url('q4i_church/settings'));
    }

    public function save_campus()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CHURCH_MODULE_NAME)) {
            access_denied(Q4I_CHURCH_MODULE_NAME);
        }
        try {
            $this->chr_model->save_campus($this->input->post(null, true));
            set_alert('success', 'Campus / parish branch added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_church/settings'));
    }
}
