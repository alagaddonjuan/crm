<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_devagency extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        $this->load->helper('q4i_devagency/q4i_devagency');
        $this->load->model('q4i_devagency/q4i_devagency_model', 'dev_model');
    }

    public function index()
    {
        return $this->projects();
    }

    public function projects()
    {
        $status = trim((string) $this->input->get('status', true));
        $data['title']         = _l('q4i_dev_projects');
        $data['settings']      = q4i_devagency_get_settings();
        $data['projects']      = $this->dev_model->get_projects($status);
        $data['clients']       = $this->dev_model->get_agency_clients();
        $data['filter_status'] = $status;
        $this->load->view('q4i_devagency/projects', $data);
    }

    public function save_project()
    {
        if (staff_cant('create', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $pr = $this->dev_model->save_project($this->input->post(null, true));
            set_alert('success', 'Project #' . $pr->project_code . ' saved.');
            redirect(admin_url('q4i_devagency/project/' . (int) $pr->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_devagency/projects'));
        }
    }

    public function project($projectId)
    {
        $pr = $this->dev_model->get_project_workspace((int) $projectId);
        if (!$pr) {
            show_404();
        }
        $data['title']    = $pr->title . ' (' . $pr->project_code . ')';
        $data['settings'] = q4i_devagency_get_settings();
        $data['project']  = $pr;
        $this->load->view('q4i_devagency/project_workspace', $data);
    }

    public function add_milestone()
    {
        if (staff_cant('create', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        $post = $this->input->post(null, true);
        try {
            $this->dev_model->add_milestone($post);
            set_alert('success', 'Milestone added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/project/' . (int) ($post['project_id'] ?? 0)));
    }

    public function approve_milestone($milestoneId, $projectId)
    {
        if (staff_cant('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $this->dev_model->approve_milestone_uat((int) $milestoneId, 'Agency Admin Sign-Off');
            set_alert('success', 'Milestone marked UAT Approved & Invoice generated.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/project/' . (int) $projectId));
    }

    public function add_change_request()
    {
        if (staff_cant('create', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        $post = $this->input->post(null, true);
        try {
            $cr = $this->dev_model->add_change_request($post);
            set_alert('success', 'Scope-Creep Change Request #' . $cr->cr_code . ' logged for client approval.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/project/' . (int) ($post['project_id'] ?? 0)));
    }

    public function approve_cr($crId, $projectId)
    {
        if (staff_cant('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $this->dev_model->approve_change_request((int) $crId);
            set_alert('success', 'Change Request approved & billed to Perfex Invoice.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/project/' . (int) $projectId));
    }

    public function update_bug($bugId, $projectId)
    {
        if (staff_cant('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        $this->dev_model->update_bug_status((int) $bugId, trim((string) $this->input->post('status', true)));
        set_alert('success', 'Bug status updated.');
        redirect(admin_url('q4i_devagency/project/' . (int) $projectId));
    }

    public function assets()
    {
        $data['title']    = _l('q4i_dev_assets');
        $data['settings'] = q4i_devagency_get_settings();
        $data['assets']   = $this->dev_model->get_assets();
        $data['clients']  = $this->dev_model->get_agency_clients();
        $data['projects'] = $this->dev_model->get_projects();
        $this->load->view('q4i_devagency/assets', $data);
    }

    public function save_asset()
    {
        if (staff_cant('create', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $this->dev_model->save_asset($this->input->post(null, true));
            set_alert('success', 'Domain / Hosting / SSL asset added to Expiry Radar.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/assets'));
    }

    public function invoice_asset($assetId)
    {
        if (staff_cant('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $invId = $this->dev_model->generate_asset_renewal_invoice((int) $assetId);
            set_alert('success', 'Generated Perfex Renewal Invoice #' . $invId . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/assets'));
    }

    public function retainers()
    {
        $data['title']     = _l('q4i_dev_retainers');
        $data['settings']  = q4i_devagency_get_settings();
        $data['retainers'] = $this->dev_model->get_retainers();
        $data['clients']   = $this->dev_model->get_agency_clients();
        $data['projects']  = $this->dev_model->get_projects();
        $this->load->view('q4i_devagency/retainers', $data);
    }

    public function save_retainer()
    {
        if (staff_cant('create', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $rt = $this->dev_model->create_retainer($this->input->post(null, true));
            set_alert('success', 'Care Plan #' . $rt->retainer_code . ' created.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/retainers'));
    }

    public function log_work()
    {
        if (staff_cant('create', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $this->dev_model->log_retainer_work(
                (int) $post['retainer_id'],
                $post['task_summary'] ?? '',
                (float) ($post['hours_logged'] ?? 1)
            );
            set_alert('success', 'Support hours logged cleanly.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/retainers'));
    }

    public function bill_retainer($retainerId)
    {
        if (staff_cant('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $res = $this->dev_model->bill_retainer_cycle((int) $retainerId);
            set_alert('success', 'Generated Retainer Perfex Invoice #' . (int) $res['invoice_id'] . ' for ' . q4i_devagency_money($res['total']) . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/retainers'));
    }

    public function vault()
    {
        $reveal = $this->input->get('reveal') === '1' && (is_admin() || staff_can('edit', Q4I_DEVAGENCY_MODULE_NAME));
        $data['title']    = _l('q4i_dev_vault');
        $data['settings'] = q4i_devagency_get_settings();
        $data['entries']  = $this->dev_model->get_vault_entries(0, $reveal);
        $data['clients']  = $this->dev_model->get_agency_clients();
        $data['projects'] = $this->dev_model->get_projects();
        $data['revealed'] = $reveal;
        $this->load->view('q4i_devagency/vault', $data);
    }

    public function save_vault()
    {
        if (staff_cant('create', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        try {
            $this->dev_model->save_vault_entry($this->input->post(null, false));
            set_alert('success', 'Credential stored encrypted (AES-256-CBC).');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_devagency/vault'));
    }

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        $data['title']    = _l('q4i_dev_settings');
        $data['settings'] = q4i_devagency_get_settings();
        $data['presets']  = q4i_devagency_presets();
        $data['clients']  = $this->dev_model->get_agency_clients();
        $this->load->view('q4i_devagency/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_DEVAGENCY_MODULE_NAME)) {
            access_denied(Q4I_DEVAGENCY_MODULE_NAME);
        }
        $key = trim((string) $this->input->post('preset_key', true));
        if (q4i_devagency_apply_preset($key)) {
            set_alert('success', 'Dev & Agency workflow preset switched.');
        } else {
            set_alert('danger', 'Unknown preset key.');
        }
        redirect(admin_url('q4i_devagency/settings'));
    }
}
