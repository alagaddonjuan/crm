<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_devagency_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_devagency/q4i_devagency');
    }

    /* =========================================================================
     * AGENCY CLIENTS & PROJECTS
     * ====================================================================== */

    public function get_agency_clients($search = '')
    {
        $t = db_prefix() . 'q4i_dev_clients';
        if ($search !== '') {
            $s = $this->db->escape_like_str($search);
            $this->db->where("(company_name LIKE '%{$s}%' OR account_code LIKE '%{$s}%' OR contact_name LIKE '%{$s}%')");
        }
        return $this->db->order_by('company_name', 'ASC')->limit(200)->get($t)->result();
    }

    public function save_agency_client($data)
    {
        $p = db_prefix();
        $company = trim((string) ($data['company_name'] ?? ''));
        if ($company === '') {
            throw new \InvalidArgumentException('Client company/brand name is required.');
        }

        $row = [
            'company_name' => $company,
            'contact_name' => trim((string) ($data['contact_name'] ?? '')),
            'phone'        => trim((string) ($data['phone'] ?? '')),
            'email'        => trim((string) ($data['email'] ?? '')),
        ];

        if (!empty($data['id'])) {
            $id = (int) $data['id'];
            $this->db->where('id', $id)->update($p . 'q4i_dev_clients', $row);
            return $this->db->where('id', $id)->get($p . 'q4i_dev_clients')->row();
        }

        $row['account_code'] = 'AGY-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $row['created_at']   = date('Y-m-d H:i:s');
        $this->db->insert($p . 'q4i_dev_clients', $row);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_dev_clients')->row();
    }

    public function get_projects($status = '')
    {
        $p = db_prefix();
        $this->db->select('pr.*, cl.company_name, cl.account_code');
        $this->db->from($p . 'q4i_dev_projects AS pr');
        $this->db->join($p . 'q4i_dev_clients AS cl', 'cl.id = pr.agency_client_id', 'left');
        if ($status !== '') {
            $this->db->where('pr.status', $status);
        }
        return $this->db->order_by('pr.id', 'DESC')->limit(150)->get()->result();
    }

    public function save_project($data)
    {
        $p               = db_prefix();
        $agencyClientId  = (int) ($data['agency_client_id'] ?? 0);
        if ($agencyClientId <= 0 && !empty($data['company_name'])) {
            $cl             = $this->save_agency_client($data);
            $agencyClientId = (int) $cl->id;
        }
        $title = trim((string) ($data['title'] ?? ''));
        if ($agencyClientId <= 0 || $title === '') {
            throw new \InvalidArgumentException('Client and Project title are required.');
        }

        $row = [
            'agency_client_id' => $agencyClientId,
            'title'            => $title,
            'project_type'     => trim((string) ($data['project_type'] ?? 'Web Application')),
            'tech_stack'       => trim((string) ($data['tech_stack'] ?? 'PHP / React / MySQL')),
            'staging_url'      => trim((string) ($data['staging_url'] ?? '')),
            'production_url'   => trim((string) ($data['production_url'] ?? '')),
            'repo_url'         => trim((string) ($data['repo_url'] ?? '')),
            'contract_value'   => max(0.0, (float) ($data['contract_value'] ?? 0)),
            'status'           => trim((string) ($data['status'] ?? 'active')),
        ];

        if (!empty($data['id'])) {
            $id = (int) $data['id'];
            $this->db->where('id', $id)->update($p . 'q4i_dev_projects', $row);
            return $this->db->where('id', $id)->get($p . 'q4i_dev_projects')->row();
        }

        $row['project_code'] = 'DEV-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $row['portal_token'] = bin2hex(random_bytes(8));
        $row['created_at']   = date('Y-m-d H:i:s');
        $this->db->insert($p . 'q4i_dev_projects', $row);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_dev_projects')->row();
    }

    public function get_project_workspace($projectId)
    {
        $p = db_prefix();
        $this->db->select('pr.*, cl.company_name, cl.account_code, cl.contact_name, cl.email AS client_email, cl.phone AS client_phone');
        $this->db->from($p . 'q4i_dev_projects AS pr');
        $this->db->join($p . 'q4i_dev_clients AS cl', 'cl.id = pr.agency_client_id', 'left');
        $this->db->where('pr.id', (int) $projectId);
        $pr = $this->db->get()->row();
        if (!$pr) {
            return null;
        }

        $this->db->select('m.*, inv.hash AS invoice_hash');
        $this->db->from($p . 'q4i_dev_milestones AS m');
        $this->db->join($p . 'invoices AS inv', 'inv.id = m.perfex_invoice_id', 'left');
        $this->db->where('m.project_id', (int) $pr->id);
        $pr->milestones = $this->db->order_by('m.milestone_order', 'ASC')->order_by('m.id', 'ASC')->get()->result();

        $this->db->select('cr.*, inv.hash AS invoice_hash');
        $this->db->from($p . 'q4i_dev_change_requests AS cr');
        $this->db->join($p . 'invoices AS inv', 'inv.id = cr.perfex_invoice_id', 'left');
        $this->db->where('cr.project_id', (int) $pr->id);
        $pr->change_requests = $this->db->order_by('cr.id', 'DESC')->get()->result();

        $pr->bugs = $this->db->where('project_id', (int) $pr->id)->order_by('id', 'DESC')->get($p . 'q4i_dev_bugs')->result();
        foreach ($pr->bugs as $b) {
            $b->screenshot_url = !empty($b->screenshot_file) ? q4i_devagency_upload_url($b->screenshot_file, 'bugs') : '';
        }

        $pr->assets = $this->get_assets((int) $pr->agency_client_id);
        $pr->vault  = $this->get_vault_entries((int) $pr->agency_client_id, false);

        return $pr;
    }

    public function get_project_by_portal_token($token)
    {
        $row = $this->db->select('id')->where('portal_token', trim((string) $token))->get(db_prefix() . 'q4i_dev_projects')->row();
        if (!$row) {
            return null;
        }
        return $this->get_project_workspace((int) $row->id);
    }

    /* =========================================================================
     * MILESTONES (GATED UAT APPROVAL -> INVOICE) & CHANGE REQUESTS
     * ====================================================================== */

    public function add_milestone($data)
    {
        $projectId = (int) ($data['project_id'] ?? 0);
        $title     = trim((string) ($data['title'] ?? ''));
        if ($projectId <= 0 || $title === '') {
            throw new \InvalidArgumentException('Project and Milestone title are required.');
        }

        $this->db->insert(db_prefix() . 'q4i_dev_milestones', [
            'project_id'      => $projectId,
            'milestone_order' => max(1, (int) ($data['milestone_order'] ?? 1)),
            'title'           => $title,
            'deliverables'    => trim((string) ($data['deliverables'] ?? '')),
            'due_date'        => !empty($data['due_date']) ? $data['due_date'] : date('Y-m-d', strtotime('+14 days')),
            'amount'          => max(0.0, (float) ($data['amount'] ?? 0)),
            'uat_status'      => trim((string) ($data['uat_status'] ?? 'ready_for_uat')),
            'payment_status'  => 'unbilled',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_dev_milestones')->row();
    }

    public function approve_milestone_uat($milestoneId, $approverName = 'Client')
    {
        $p  = db_prefix();
        $ms = $this->db->where('id', (int) $milestoneId)->get($p . 'q4i_dev_milestones')->row();
        if (!$ms) {
            throw new \RuntimeException('Milestone not found.');
        }
        if ($ms->uat_status === 'client_approved') {
            return $ms; // idempotent
        }

        $this->db->where('id', (int) $ms->id)->update($p . 'q4i_dev_milestones', [
            'uat_status'  => 'client_approved',
            'approved_by' => trim((string) $approverName) ?: 'Client Sign-Off',
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        if ((float) $ms->amount > 0 && (int) $ms->perfex_invoice_id <= 0) {
            $this->sync_milestone_invoice((int) $ms->id);
        }

        return $this->db->where('id', (int) $ms->id)->get($p . 'q4i_dev_milestones')->row();
    }

    protected function sync_milestone_invoice($milestoneId)
    {
        $p  = db_prefix();
        $ms = $this->db->where('id', (int) $milestoneId)->get($p . 'q4i_dev_milestones')->row();
        if (!$ms || (float) $ms->amount <= 0) {
            return null;
        }
        $pr = $this->db->where('id', (int) $ms->project_id)->get($p . 'q4i_dev_projects')->row();
        if (!$pr) {
            return null;
        }
        $crmClientId = $this->resolve_agency_crm_client((int) $pr->agency_client_id);
        if ($crmClientId <= 0) {
            return null;
        }

        $invId = $this->create_perfex_invoice(
            $crmClientId,
            (float) $ms->amount,
            'Milestone Approved: ' . $ms->title . ' (' . $pr->project_code . ')',
            'UAT Approved by ' . ($ms->approved_by ?: 'Client')
        );

        if ($invId) {
            $this->db->where('id', (int) $ms->id)->update($p . 'q4i_dev_milestones', [
                'perfex_invoice_id' => $invId,
                'payment_status'    => 'invoiced',
            ]);
        }
        return $invId;
    }

    public function add_change_request($data)
    {
        $projectId = (int) ($data['project_id'] ?? 0);
        $title     = trim((string) ($data['title'] ?? ''));
        if ($projectId <= 0 || $title === '') {
            throw new \InvalidArgumentException('Project and Change Request title are required.');
        }

        $code = 'CR-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert(db_prefix() . 'q4i_dev_change_requests', [
            'cr_code'     => $code,
            'project_id'  => $projectId,
            'title'       => $title,
            'description' => trim((string) ($data['description'] ?? '')),
            'extra_hours' => max(0.0, (float) ($data['extra_hours'] ?? 0)),
            'fee_amount'  => max(0.0, (float) ($data['fee_amount'] ?? 0)),
            'status'      => 'pending_client',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_dev_change_requests')->row();
    }

    public function approve_change_request($crId)
    {
        $p  = db_prefix();
        $cr = $this->db->where('id', (int) $crId)->get($p . 'q4i_dev_change_requests')->row();
        if (!$cr) {
            throw new \RuntimeException('Change request not found.');
        }
        if ($cr->status === 'approved') {
            return $cr; // idempotent
        }

        $this->db->where('id', (int) $cr->id)->update($p . 'q4i_dev_change_requests', [
            'status'      => 'approved',
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        if ((float) $cr->fee_amount > 0 && (int) $cr->perfex_invoice_id <= 0) {
            $pr = $this->db->where('id', (int) $cr->project_id)->get($p . 'q4i_dev_projects')->row();
            $crmClientId = $pr ? $this->resolve_agency_crm_client((int) $pr->agency_client_id) : 0;
            if ($crmClientId > 0) {
                $invId = $this->create_perfex_invoice(
                    $crmClientId,
                    (float) $cr->fee_amount,
                    'Change Request #' . $cr->cr_code . ': ' . $cr->title,
                    'Out-of-scope addition (' . (float) $cr->extra_hours . ' est. hours)'
                );
                if ($invId) {
                    $this->db->where('id', (int) $cr->id)->update($p . 'q4i_dev_change_requests', [
                        'perfex_invoice_id' => $invId,
                    ]);
                }
            }
        }

        return $this->db->where('id', (int) $cr->id)->get($p . 'q4i_dev_change_requests')->row();
    }

    /* =========================================================================
     * DOMAIN, SSL & HOSTING EXPIRY RADAR + AUTO-RENEWAL INVOICING
     * ====================================================================== */

    public function get_assets($agencyClientId = 0)
    {
        $p = db_prefix();
        $this->db->select('a.*, cl.company_name');
        $this->db->from($p . 'q4i_dev_assets AS a');
        $this->db->join($p . 'q4i_dev_clients AS cl', 'cl.id = a.agency_client_id', 'left');
        if ($agencyClientId > 0) {
            $this->db->where('a.agency_client_id', (int) $agencyClientId);
        }
        $rows = $this->db->order_by('a.expiry_date', 'ASC')->limit(200)->get()->result();
        foreach ($rows as $row) {
            $alert               = q4i_devagency_compute_expiry_status($row->expiry_date);
            $row->days_remaining = $alert['days_remaining'];
            $row->expiry_bucket  = $alert['bucket'];
        }
        return $rows;
    }

    public function save_asset($data)
    {
        $agencyClientId = (int) ($data['agency_client_id'] ?? 0);
        $assetName      = trim((string) ($data['asset_name'] ?? ''));
        if ($agencyClientId <= 0 || $assetName === '') {
            throw new \InvalidArgumentException('Client and domain/asset name are required.');
        }

        $row = [
            'agency_client_id'     => $agencyClientId,
            'project_id'           => (int) ($data['project_id'] ?? 0),
            'asset_type'           => trim((string) ($data['asset_type'] ?? 'domain')),
            'asset_name'           => $assetName,
            'provider'             => trim((string) ($data['provider'] ?? 'Namecheap / Cloudflare')),
            'expiry_date'          => !empty($data['expiry_date']) ? $data['expiry_date'] : date('Y-m-d', strtotime('+365 days')),
            'cost_price'           => max(0.0, (float) ($data['cost_price'] ?? 0)),
            'client_renewal_price' => max(0.0, (float) ($data['client_renewal_price'] ?? 0)),
            'renewal_status'       => trim((string) ($data['renewal_status'] ?? 'active')),
            'created_at'           => date('Y-m-d H:i:s'),
        ];

        $this->db->insert(db_prefix() . 'q4i_dev_assets', $row);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_dev_assets')->row();
    }

    public function generate_asset_renewal_invoice($assetId)
    {
        $p     = db_prefix();
        $asset = $this->db->where('id', (int) $assetId)->get($p . 'q4i_dev_assets')->row();
        if (!$asset) {
            throw new \RuntimeException('Asset not found.');
        }
        if ((int) $asset->perfex_invoice_id > 0) {
            return (int) $asset->perfex_invoice_id;
        }
        if ((float) $asset->client_renewal_price <= 0) {
            throw new \RuntimeException('Client renewal price must be above zero.');
        }
        $crmClientId = $this->resolve_agency_crm_client((int) $asset->agency_client_id);
        if ($crmClientId <= 0) {
            throw new \RuntimeException('Unable to resolve CRM client.');
        }

        $invId = $this->create_perfex_invoice(
            $crmClientId,
            (float) $asset->client_renewal_price,
            strtoupper($asset->asset_type) . ' Renewal: ' . $asset->asset_name,
            'Annual renewal (' . $asset->provider . ', currently expires ' . $asset->expiry_date . ')'
        );

        if ($invId) {
            $this->db->where('id', (int) $asset->id)->update($p . 'q4i_dev_assets', [
                'perfex_invoice_id' => $invId,
                'renewal_status'    => 'invoiced',
            ]);
        }
        return (int) $invId;
    }

    /* =========================================================================
     * AES-256 ENCRYPTED CREDENTIAL VAULT & UAT BUGS
     * ====================================================================== */

    public function save_vault_entry($data)
    {
        $agencyClientId = (int) ($data['agency_client_id'] ?? 0);
        $label          = trim((string) ($data['service_label'] ?? ''));
        $secret         = (string) ($data['plain_secret'] ?? '');
        if ($agencyClientId <= 0 || $label === '' || $secret === '') {
            throw new \InvalidArgumentException('Client, service label, and secret/password are required.');
        }

        $this->db->insert(db_prefix() . 'q4i_dev_vault', [
            'agency_client_id' => $agencyClientId,
            'project_id'       => (int) ($data['project_id'] ?? 0),
            'service_label'    => $label,
            'environment'      => trim((string) ($data['environment'] ?? 'production')),
            'login_url'        => trim((string) ($data['login_url'] ?? '')),
            'username'         => trim((string) ($data['username'] ?? '')),
            'encrypted_secret' => q4i_devagency_encrypt_secret($secret),
            'notes'            => trim((string) ($data['notes'] ?? '')),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function get_vault_entries($agencyClientId = 0, $decrypt = false)
    {
        $p = db_prefix();
        $this->db->select('v.*, cl.company_name');
        $this->db->from($p . 'q4i_dev_vault AS v');
        $this->db->join($p . 'q4i_dev_clients AS cl', 'cl.id = v.agency_client_id', 'left');
        if ($agencyClientId > 0) {
            $this->db->where('v.agency_client_id', (int) $agencyClientId);
        }
        $rows = $this->db->order_by('v.id', 'DESC')->limit(150)->get()->result();
        foreach ($rows as $r) {
            $r->revealed_secret = $decrypt ? q4i_devagency_decrypt_secret($r->encrypted_secret) : '••••••••';
        }
        return $rows;
    }

    public function report_bug($data)
    {
        $projectId = (int) ($data['project_id'] ?? 0);
        $title     = trim((string) ($data['title'] ?? ''));
        if ($projectId <= 0 || $title === '') {
            throw new \InvalidArgumentException('Project and bug summary are required.');
        }

        $code = 'BUG-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert(db_prefix() . 'q4i_dev_bugs', [
            'bug_code'        => $code,
            'project_id'      => $projectId,
            'milestone_id'    => (int) ($data['milestone_id'] ?? 0),
            'title'           => $title,
            'severity'        => trim((string) ($data['severity'] ?? 'normal')),
            'page_url'        => trim((string) ($data['page_url'] ?? '')),
            'description'     => trim((string) ($data['description'] ?? '')),
            'screenshot_file' => !empty($data['screenshot_file']) ? $data['screenshot_file'] : null,
            'status'          => 'open',
            'reported_by'     => trim((string) ($data['reported_by'] ?? 'Client UAT')),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_dev_bugs')->row();
    }

    public function update_bug_status($bugId, $status)
    {
        $allowed = ['open', 'in_progress', 'fixed_in_staging', 'verified'];
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid bug status.');
        }
        $this->db->where('id', (int) $bugId)->update(db_prefix() . 'q4i_dev_bugs', ['status' => $status]);
    }

    /* =========================================================================
     * CARE PLANS / MAINTENANCE RETAINERS & HOURS TRACKING
     * ====================================================================== */

    public function get_retainers()
    {
        $p = db_prefix();
        $this->db->select('rt.*, cl.company_name');
        $this->db->from($p . 'q4i_dev_retainers AS rt');
        $this->db->join($p . 'q4i_dev_clients AS cl', 'cl.id = rt.agency_client_id', 'left');
        $rows = $this->db->order_by('rt.id', 'DESC')->limit(150)->get()->result();
        foreach ($rows as $row) {
            $calc                 = q4i_devagency_compute_retainer_usage($row->included_hours, $row->hours_used, $row->overage_hourly_rate);
            $row->hours_remaining = $calc['hours_remaining'];
            $row->overage_hours   = $calc['overage_hours'];
            $row->overage_amount  = $calc['overage_amount'];
        }
        return $rows;
    }

    public function create_retainer($data)
    {
        $agencyClientId = (int) ($data['agency_client_id'] ?? 0);
        $planName       = trim((string) ($data['plan_name'] ?? ''));
        if ($agencyClientId <= 0 || $planName === '') {
            throw new \InvalidArgumentException('Client and Care Plan name are required.');
        }

        $code = 'RET-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert(db_prefix() . 'q4i_dev_retainers', [
            'retainer_code'       => $code,
            'agency_client_id'    => $agencyClientId,
            'project_id'          => (int) ($data['project_id'] ?? 0),
            'plan_name'           => $planName,
            'monthly_fee'         => max(0.0, (float) ($data['monthly_fee'] ?? 150000)),
            'included_hours'      => max(0.0, (float) ($data['included_hours'] ?? 10)),
            'hours_used'          => 0.00,
            'overage_hourly_rate' => max(0.0, (float) ($data['overage_hourly_rate'] ?? 20000)),
            'next_billing_date'   => !empty($data['next_billing_date']) ? $data['next_billing_date'] : date('Y-m-d', strtotime('+30 days')),
            'status'              => 'active',
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_dev_retainers')->row();
    }

    public function log_retainer_work($retainerId, $summary, $hours)
    {
        $p   = db_prefix();
        $hrs = max(0.25, round((float) $hours, 2));
        $rt  = $this->db->where('id', (int) $retainerId)->get($p . 'q4i_dev_retainers')->row();
        if (!$rt) {
            throw new \RuntimeException('Retainer plan not found.');
        }

        $this->db->trans_start();
        $this->db->insert($p . 'q4i_dev_worklogs', [
            'retainer_id'  => (int) $rt->id,
            'task_summary' => trim((string) $summary),
            'hours_logged' => $hrs,
            'logged_by'    => function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0,
            'logged_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->db->where('id', (int) $rt->id)->update($p . 'q4i_dev_retainers', [
            'hours_used' => round((float) $rt->hours_used + $hrs, 2),
        ]);
        $this->db->trans_complete();

        return $this->db->where('id', (int) $rt->id)->get($p . 'q4i_dev_retainers')->row();
    }

    public function bill_retainer_cycle($retainerId)
    {
        $p  = db_prefix();
        $rt = $this->db->where('id', (int) $retainerId)->get($p . 'q4i_dev_retainers')->row();
        if (!$rt) {
            throw new \RuntimeException('Retainer plan not found.');
        }
        $calc  = q4i_devagency_compute_retainer_usage($rt->included_hours, $rt->hours_used, $rt->overage_hourly_rate);
        $total = round((float) $rt->monthly_fee + $calc['overage_amount'], 2);

        $crmClientId = $this->resolve_agency_crm_client((int) $rt->agency_client_id);
        if ($crmClientId <= 0) {
            throw new \RuntimeException('Unable to resolve CRM client.');
        }

        $desc = 'Monthly Care Plan: ' . $rt->plan_name . ' (#' . $rt->retainer_code . ')';
        if ($calc['overage_hours'] > 0) {
            $desc .= ' + ' . $calc['overage_hours'] . 'h Overage';
        }
        $invId = $this->create_perfex_invoice($crmClientId, $total, $desc, 'Base ' . q4i_devagency_money($rt->monthly_fee) . ($calc['overage_amount'] > 0 ? ' + Overage ' . q4i_devagency_money($calc['overage_amount']) : ''));

        if ($invId) {
            $this->db->where('id', (int) $rt->id)->update($p . 'q4i_dev_retainers', [
                'perfex_invoice_id' => $invId,
                'payment_status'    => 'invoiced',
            ]);
        }
        return ['invoice_id' => (int) $invId, 'total' => $total, 'overage_amount' => $calc['overage_amount']];
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment = null)
    {
        $p     = db_prefix();
        $invId = (int) $invoiceId;

        $ms = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_dev_milestones')->row();
        if ($ms) {
            $this->db->where('id', (int) $ms->id)->update($p . 'q4i_dev_milestones', ['payment_status' => 'paid']);
        }

        $cr = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_dev_change_requests')->row();
        if ($cr) {
            $this->db->where('id', (int) $cr->id)->update($p . 'q4i_dev_change_requests', ['payment_status' => 'paid']);
        }

        $asset = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_dev_assets')->row();
        if ($asset) {
            $nextYear = date('Y-m-d', strtotime($asset->expiry_date . ' +1 year'));
            $this->db->where('id', (int) $asset->id)->update($p . 'q4i_dev_assets', [
                'expiry_date'       => $nextYear,
                'renewal_status'    => 'renewed',
                'perfex_invoice_id' => 0,
            ]);
        }

        $ret = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_dev_retainers')->row();
        if ($ret) {
            $nextMonth = date('Y-m-d', strtotime($ret->next_billing_date . ' +1 month'));
            $this->db->where('id', (int) $ret->id)->update($p . 'q4i_dev_retainers', [
                'hours_used'        => 0.00,
                'next_billing_date' => $nextMonth,
                'payment_status'    => 'paid',
                'perfex_invoice_id' => 0,
            ]);
        }
    }

    /* =========================================================================
     * INTERNAL PERFEX INVOICE & CLIENT RESOLUTION
     * ====================================================================== */

    protected function create_perfex_invoice($crmClientId, $total, $title, $longDesc = '')
    {
        $this->load->model('invoices_model');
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

        return (int) $this->invoices_model->add([
            'clientid'              => (int) $crmClientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d', strtotime('+7 days')),
            'currency'              => $currencyId,
            'subtotal'              => round((float) $total, 2),
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => round((float) $total, 2),
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'            => 1,
                'description'      => $title,
                'long_description' => $longDesc,
                'qty'              => 1,
                'unit'             => 'Service',
                'rate'             => round((float) $total, 2),
                'taxname'          => [],
            ]],
        ]);
    }

    protected function resolve_agency_crm_client($agencyClientId)
    {
        $p  = db_prefix();
        $cl = $this->db->where('id', (int) $agencyClientId)->get($p . 'q4i_dev_clients')->row();
        if (!$cl) {
            return 0;
        }
        if ((int) $cl->clientid > 0) {
            return (int) $cl->clientid;
        }

        $this->db->insert($p . 'clients', [
            'company'     => $cl->company_name . ' (' . $cl->account_code . ')',
            'phonenumber' => $cl->phone,
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $crmClientId = (int) $this->db->insert_id();
        if ($crmClientId > 0) {
            $this->db->where('id', (int) $cl->id)->update($p . 'q4i_dev_clients', ['clientid' => $crmClientId]);
        }
        return $crmClientId;
    }
}
