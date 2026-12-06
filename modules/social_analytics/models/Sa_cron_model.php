<?php defined('BASEPATH') or exit('No direct script access allowed');

class Sa_cron_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('social_analytics/social_analytics_model');
    }

    /**
     * Main background cron synchronization runner
     */
    public function run()
    {
        log_activity('Social Analytics Background Cron Sync Started');

        // 1. Fetch all accounts with auto_sync enabled
        $accounts = $this->db->get(db_prefix() . 'sa_accounts')->result();
        $synced_count = 0;

        foreach ($accounts as $account) {
            $schedule = !empty($account->posting_schedule) ? json_decode($account->posting_schedule, true) : [];
            $auto_sync = $schedule['auto_sync'] ?? 1;

            if (!$auto_sync) {
                continue;
            }

            // Auto-refresh expiring OAuth tokens (Threads, X, YouTube, TikTok, LinkedIn)
            if (method_exists($this->social_analytics_model, 'refresh_account_token')) {
                $account = $this->social_analytics_model->refresh_account_token($account);
            }

            // Check token expiration watchdog
            if (!empty($account->token_expires_at)) {
                $days_to_expire = (strtotime($account->token_expires_at) - time()) / 86400;
                if ($days_to_expire < 7) {
                    log_activity('Social Analytics: Access Token for Account #' . $account->id . ' (' . $account->platform . ') is expiring in ' . round($days_to_expire) . ' days.');
                }
            }

            // Execute platform sync driver
            $driver_class = 'Sa_' . $account->platform . '_sync';
            $driver_path  = module_dir_path('social_analytics', 'libraries/sync/' . $driver_class . '.php');

            if (file_exists($driver_path)) {
                $this->load->library('social_analytics/sync/' . $driver_class);
                $property_name = strtolower($driver_class);

                try {
                    $settings = $this->social_analytics_model->get_platform_settings($account->platform);
                    $result = $this->$property_name->sync($account, $settings);
                    if ($result['success']) {
                        $synced_count++;
                    }
                } catch (Exception $e) {
                    $this->db->insert(db_prefix() . 'sa_sync_logs', [
                        'account_id'        => $account->id,
                        'workspace_id'      => $account->workspace_id,
                        'platform'          => $account->platform,
                        'sync_type'         => 'cron',
                        'status'            => 'error',
                        'records_processed' => 0,
                        'message'           => 'Sync failed: ' . $e->getMessage(),
                        'executed_at'       => date('Y-m-d H:i:s'),
                    ]);
                }
            } else {
                try {
                    $result = $this->social_analytics_model->sync_account($account->id);
                    if (!empty($result['success'])) {
                        $synced_count++;
                    }
                } catch (Exception $e) {
                    $this->db->insert(db_prefix() . 'sa_sync_logs', [
                        'account_id'        => $account->id,
                        'workspace_id'      => $account->workspace_id,
                        'platform'          => $account->platform,
                        'sync_type'         => 'cron',
                        'status'            => 'error',
                        'records_processed' => 0,
                        'message'           => 'Sync failed: ' . $e->getMessage(),
                        'executed_at'       => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        log_activity('Social Analytics Background Cron Sync Completed [' . $synced_count . ' accounts synchronized]');

        // 2. Process scheduled posts & Auto-Poster queue
        $this->social_analytics_model->process_due_scheduled_posts(false);

        // 3. Dispatch any scheduled reports that are due
        $this->dispatch_due_reports();

        return $synced_count;
    }

    /**
     * Dispatch all scheduled reports that are due for delivery
     */
    public function dispatch_due_reports()
    {
        $now = date('Y-m-d H:i:s');
        $this->db->where('status', 'active');
        $this->db->group_start();
        $this->db->where('next_run_at <=', $now);
        $this->db->or_where('next_run_at IS NULL');
        $this->db->group_end();
        $due_reports = $this->db->get(db_prefix() . 'sa_scheduled_reports')->result_array();

        foreach ($due_reports as $report) {
            $this->dispatch_single_report($report);
        }
    }

    /**
     * Compile and dispatch a single report via Perfex CRM mail
     *
     * @param array $report
     * @return bool
     */
    public function dispatch_single_report($report)
    {
        $this->load->model('social_analytics/sa_analytics_model');
        $this->load->model('social_analytics/sa_reports_model');

        $workspace_id = !empty($report['workspace_id']) ? (int)$report['workspace_id'] : null;
        $range = ($report['frequency'] === 'monthly') ? 'last_30_days' : 'last_7_days';
        $analytics = $this->sa_analytics_model->get_overview_analytics($workspace_id, $range);

        $recipients = explode(',', $report['recipients']);
        $subject = 'Social Analytics Executive Briefing: ' . $report['name'];
        $message = '<h3>' . html_escape($report['name']) . '</h3>';
        $message .= '<p>Automated performance report for period: <strong>' . $range . '</strong></p>';
        $message .= '<ul>';
        $message .= '<li>Total Impressions: ' . number_format($analytics['kpis']['total_impressions']['value'] ?? 0) . '</li>';
        $message .= '<li>Total Engagements: ' . number_format($analytics['kpis']['total_reactions']['value'] ?? 0) . '</li>';
        $message .= '<li>Total Posts: ' . number_format($analytics['kpis']['total_posts']['value'] ?? 0) . '</li>';
        $message .= '</ul>';
        $message .= '<p><a href="' . admin_url('social_analytics/overview?workspace_id=' . $workspace_id) . '">View Full Interactive Dashboard in CRM</a></p>';

        foreach ($recipients as $email) {
            $email = trim($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                send_mail_template('social_analytics_scheduled_report', 'social_analytics', $email, [
                    'message' => $message,
                    'subject' => $subject,
                ]);
            }
        }

        // Calculate next run date
        $next_run = ($report['frequency'] === 'monthly')
            ? date('Y-m-d 08:00:00', strtotime('+1 month'))
            : date('Y-m-d 08:00:00', strtotime('+1 week'));

        $this->db->where('id', $report['id'])->update(db_prefix() . 'sa_scheduled_reports', [
            'last_sent_at' => date('Y-m-d H:i:s'),
            'next_run_at'  => $next_run,
        ]);

        return true;
    }
}

