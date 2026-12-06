<?php defined('BASEPATH') or exit('No direct script access allowed');

class Sa_reports_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get scheduled reports
     *
     * @param string|int $id
     * @return array|object|null
     */
    public function get_reports($id = '')
    {
        $this->db->select(db_prefix() . 'sa_scheduled_reports.*, ' . db_prefix() . 'sa_workspaces.name as workspace_name');
        $this->db->from(db_prefix() . 'sa_scheduled_reports');
        $this->db->join(db_prefix() . 'sa_workspaces', db_prefix() . 'sa_workspaces.id = ' . db_prefix() . 'sa_scheduled_reports.workspace_id', 'left');

        if (!empty($id)) {
            $this->db->where(db_prefix() . 'sa_scheduled_reports.id', $id);
            $report = $this->db->get()->row();
            if ($report) {
                $report->recipients        = !empty($report->recipients) ? json_decode($report->recipients, true) : [];
                $report->include_platforms = !empty($report->include_platforms) ? json_decode($report->include_platforms, true) : [];
            }
            return $report;
        }

        $this->db->order_by(db_prefix() . 'sa_scheduled_reports.created_at', 'DESC');
        $reports = $this->db->get()->result_array();

        foreach ($reports as &$r) {
            $r['recipients']        = !empty($r['recipients']) ? json_decode($r['recipients'], true) : [];
            $r['include_platforms'] = !empty($r['include_platforms']) ? json_decode($r['include_platforms'], true) : [];
        }

        return $reports;
    }

    /**
     * Add scheduled report
     *
     * @param array $data
     * @return int|false
     */
    public function add_report($data)
    {
        $recipients = !empty($data['recipients']) ? array_filter(array_map('trim', explode(',', $data['recipients']))) : [];
        $platforms  = !empty($data['include_platforms']) ? $data['include_platforms'] : ['facebook', 'instagram', 'tiktok', 'x', 'youtube'];

        $insert_data = [
            'workspace_id'      => (int)$data['workspace_id'],
            'name'              => trim($data['name']),
            'frequency'         => in_array($data['frequency'] ?? '', ['weekly', 'monthly']) ? $data['frequency'] : 'weekly',
            'format'            => in_array($data['format'] ?? '', ['html', 'pdf']) ? $data['format'] : 'html',
            'recipients'        => json_encode($recipients),
            'include_platforms' => json_encode($platforms),
            'status'            => !empty($data['status']) ? $data['status'] : 'active',
            'next_run_at'       => date('Y-m-d 08:00:00', strtotime('+1 week')),
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        $this->db->insert(db_prefix() . 'sa_scheduled_reports', $insert_data);
        return $this->db->insert_id();
    }

    /**
     * Update scheduled report
     *
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update_report($id, $data)
    {
        $recipients = !empty($data['recipients']) ? array_filter(array_map('trim', explode(',', $data['recipients']))) : [];
        $platforms  = !empty($data['include_platforms']) ? $data['include_platforms'] : ['facebook', 'instagram', 'tiktok', 'x', 'youtube'];

        $update_data = [
            'workspace_id'      => (int)$data['workspace_id'],
            'name'              => trim($data['name']),
            'frequency'         => in_array($data['frequency'] ?? '', ['weekly', 'monthly']) ? $data['frequency'] : 'weekly',
            'format'            => in_array($data['format'] ?? '', ['html', 'pdf']) ? $data['format'] : 'html',
            'recipients'        => json_encode($recipients),
            'include_platforms' => json_encode($platforms),
            'status'            => !empty($data['status']) ? $data['status'] : 'active',
        ];

        $this->db->where('id', $id);
        $this->db->update(db_prefix() . 'sa_scheduled_reports', $update_data);
        return true;
    }

    /**
     * Delete scheduled report
     *
     * @param int $id
     * @return bool
     */
    public function delete_report($id)
    {
        $this->db->where('id', $id)->delete(db_prefix() . 'sa_scheduled_reports');
        return $this->db->affected_rows() > 0;
    }

    /**
     * Get recent sync audit logs
     *
     * @param int $limit
     * @return array
     */
    public function get_sync_logs($limit = 100)
    {
        $this->db->select(db_prefix() . 'sa_sync_logs.*, ' . db_prefix() . 'sa_accounts.account_name, ' . db_prefix() . 'sa_workspaces.name as workspace_name');
        $this->db->from(db_prefix() . 'sa_sync_logs');
        $this->db->join(db_prefix() . 'sa_accounts', db_prefix() . 'sa_accounts.id = ' . db_prefix() . 'sa_sync_logs.account_id', 'left');
        $this->db->join(db_prefix() . 'sa_workspaces', db_prefix() . 'sa_workspaces.id = ' . db_prefix() . 'sa_sync_logs.workspace_id', 'left');
        $this->db->order_by('executed_at', 'DESC');
        $this->db->limit($limit);

        return $this->db->get()->result_array();
    }
}

