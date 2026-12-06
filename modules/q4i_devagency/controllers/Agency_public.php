<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Agency_public extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_devagency/q4i_devagency');
        $this->load->model('q4i_devagency/q4i_devagency_model', 'dev_model');
    }

    public function index()
    {
        $data['company_name'] = get_option('companyname') ?: 'Q4I Digital Studio';
        $this->load->view('q4i_devagency/public/landing', $data);
    }

    /**
     * Public Client Staging UAT, Milestone Sign-Off & Change Request Portal (/agency/portal/{token}).
     *
     * @param string $token
     * @return void
     */
    public function portal($token = '')
    {
        $project = $this->dev_model->get_project_by_portal_token($token);
        if (!$project) {
            show_404();
        }
        $data['project']      = $project;
        $data['settings']     = q4i_devagency_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Digital Studio';
        $this->load->view('q4i_devagency/public/portal', $data);
    }

    public function approve_milestone()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $token = trim((string) $this->input->post('portal_token', true));
        $pr    = $this->dev_model->get_project_by_portal_token($token);
        if (!$pr) {
            show_404();
        }
        $msId = (int) $this->input->post('milestone_id');
        $name = trim((string) $this->input->post('approver_name', true)) ?: ($pr->contact_name ?: $pr->company_name);
        $this->dev_model->approve_milestone_uat($msId, $name);
        redirect(site_url('agency/portal/' . $pr->portal_token . '?approved=ms'));
    }

    public function approve_cr()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $token = trim((string) $this->input->post('portal_token', true));
        $pr    = $this->dev_model->get_project_by_portal_token($token);
        if (!$pr) {
            show_404();
        }
        $crId = (int) $this->input->post('cr_id');
        $this->dev_model->approve_change_request($crId);
        redirect(site_url('agency/portal/' . $pr->portal_token . '?approved=cr'));
    }

    public function report_bug()
    {
        if (!$this->input->post()) {
            show_404();
        }
        $post  = $this->input->post(null, true);
        $token = trim((string) ($post['portal_token'] ?? ''));
        $pr    = $this->dev_model->get_project_by_portal_token($token);
        if (!$pr) {
            show_404();
        }

        $post['project_id'] = (int) $pr->id;
        if (!empty($_FILES['screenshot']['name'])) {
            $destDir = q4i_devagency_upload_path('bugs');
            $ext     = strtolower(pathinfo($_FILES['screenshot']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $fileName = 'uat_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
                if (@move_uploaded_file($_FILES['screenshot']['tmp_name'], $destDir . $fileName)) {
                    $post['screenshot_file'] = $fileName;
                }
            }
        }
        $this->dev_model->report_bug($post);
        redirect(site_url('agency/portal/' . $pr->portal_token . '?bug=1'));
    }
}
