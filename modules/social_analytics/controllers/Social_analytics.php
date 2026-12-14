<?php defined('BASEPATH') or exit('No direct script access allowed');

class Social_analytics extends AdminController
{
    public function __construct()
    {
        parent::__construct();

        if (!is_admin() && !has_permission('social_analytics', '', 'view') && !has_permission('social_analytics', '', 'view_own')) {
            access_denied('social_analytics');
        }

        $this->load->model('social_analytics/social_analytics_model');
        $this->load->model('social_analytics/sa_analytics_model');
        $this->load->helper('text');
    }

    /**
     * Module index entry point
     */
    public function index()
    {
        redirect(admin_url('social_analytics/overview'));
    }

    /**
     * Cross-Channel Overview Dashboard
     */
    public function overview()
    {
        $workspace_id = $this->input->get('workspace_id') ?: null;
        $range        = $this->input->get('range') ?: 'last_30_days';
        $from_date    = $this->input->get('from_date') ?: '';
        $to_date      = $this->input->get('to_date') ?: '';

        $analytics = $this->sa_analytics_model->get_overview_analytics($workspace_id, $range, $from_date, $to_date);

        $data = array_merge($analytics, [
            'title'              => _l('sa_menu_overview'),
            'workspaces'         => $this->social_analytics_model->get_workspaces(),
            'selected_workspace' => $workspace_id,
            'selected_range'     => $range,
            'from_date'          => $from_date,
            'to_date'            => $to_date,
        ]);

        $this->load->view('social_analytics/analytics/overview', $data);
    }

    /**
     * White-Label PDF Executive Report Export
     */
    public function export_pdf()
    {
        $workspace_id = $this->input->get('workspace_id') ?: null;
        $range        = $this->input->get('range') ?: 'last_30_days';
        $from_date    = $this->input->get('from_date') ?: '';
        $to_date      = $this->input->get('to_date') ?: '';

        $analytics = $this->sa_analytics_model->get_overview_analytics($workspace_id, $range, $from_date, $to_date);

        $this->load->library('social_analytics/sa_pdf_report', $analytics);
        echo $this->sa_pdf_report->get_html();
        exit;
    }

    /* =========================================================================
     * WORKSPACES MANAGEMENT
     * ========================================================================= */

    /**
     * Workspaces Management List View
     */
    public function workspaces()
    {
        $data['title']         = _l('sa_menu_workspaces');
        $data['workspaces']    = $this->social_analytics_model->get_workspaces();
        $data['clients']       = $this->social_analytics_model->get_clients();
        $data['staff_members'] = $this->social_analytics_model->get_staff_members();
        $this->load->view('social_analytics/workspaces/manage', $data);
    }

    /**
     * Add or Edit Workspace handler
     *
     * @param string|int $id
     */
    public function workspace($id = '')
    {
        if ($this->input->post()) {
            $post_data = $this->input->post();
            $workspace_id = !empty($post_data['id']) ? $post_data['id'] : $id;

            if (empty($workspace_id)) {
                if (!has_permission('social_analytics', '', 'create')) {
                    access_denied('social_analytics');
                }

                $insert_id = $this->social_analytics_model->add_workspace($post_data);
                if ($insert_id) {
                    set_alert('success', _l('sa_workspace_created_success'));
                }
            } else {
                if (!has_permission('social_analytics', '', 'edit')) {
                    access_denied('social_analytics');
                }

                $success = $this->social_analytics_model->update_workspace($workspace_id, $post_data);
                if ($success) {
                    set_alert('success', _l('sa_workspace_updated_success'));
                }
            }

            redirect(admin_url('social_analytics/workspaces'));
        }
    }

    /**
     * AJAX fetch single workspace data for modal editing
     *
     * @param int $id
     */
    public function get_workspace_ajax($id)
    {
        $workspace = $this->social_analytics_model->get_workspace($id);

        if (!$workspace) {
            echo json_encode(['success' => false, 'message' => _l('sa_workspace_not_found')]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'data'    => $workspace,
        ]);
        exit;
    }

    /**
     * Delete Workspace
     *
     * @param int $id
     */
    public function delete_workspace($id)
    {
        if (!has_permission('social_analytics', '', 'delete')) {
            access_denied('social_analytics');
        }

        $success = $this->social_analytics_model->delete_workspace($id);
        if ($success) {
            set_alert('success', _l('sa_workspace_deleted_success'));
        }

        redirect(admin_url('social_analytics/workspaces'));
    }

    /**
     * Toggle Workspace Status via AJAX
     *
     * @param int $id
     * @param string $status
     */
    public function change_workspace_status($id, $status)
    {
        if (!has_permission('social_analytics', '', 'edit')) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }

        $success = $this->social_analytics_model->change_workspace_status($id, $status);
        echo json_encode([
            'success' => $success,
            'message' => _l('sa_workspace_status_changed'),
        ]);
        exit;
    }

    /* =========================================================================
     * SOCIAL ACCOUNTS MANAGEMENT (FEATURE 8)
     * ========================================================================= */

    /**
     * Connected Social Accounts View
     */
    public function accounts()
    {
        $selected_platform  = $this->input->get('platform') ?: '';
        $selected_workspace = $this->input->get('workspace_id') ?: '';

        $filters = [];
        if (!empty($selected_platform)) {
            $filters['platform'] = $selected_platform;
        }
        if (!empty($selected_workspace)) {
            $filters['workspace_id'] = $selected_workspace;
        }

        $data['title']              = _l('sa_accounts_title');
        $data['selected_platform']  = $selected_platform;
        $data['selected_workspace'] = $selected_workspace;
        $data['accounts']           = $this->social_analytics_model->get_accounts('', $filters);
        $data['workspaces']         = $this->social_analytics_model->get_workspaces();

        $this->load->view('social_analytics/accounts/manage', $data);
    }

    /**
     * Add or Edit Social Account
     *
     * @param string|int $id
     */
    public function account($id = '')
    {
        if ($this->input->post()) {
            $post_data = $this->input->post();
            $account_id = !empty($post_data['id']) ? $post_data['id'] : $id;

            if (empty($account_id)) {
                if (!has_permission('social_analytics', '', 'create')) {
                    access_denied('social_analytics');
                }

                $insert_id = $this->social_analytics_model->add_account($post_data);
                if ($insert_id) {
                    set_alert('success', _l('sa_account_created_success'));
                }
            } else {
                if (!has_permission('social_analytics', '', 'edit')) {
                    access_denied('social_analytics');
                }

                $this->social_analytics_model->update_account($account_id, $post_data);
                set_alert('success', _l('sa_account_updated_success'));
            }

            $redirect_url = admin_url('social_analytics/accounts');
            if (!empty($post_data['platform'])) {
                $redirect_url .= '?platform=' . $post_data['platform'];
            }
            redirect($redirect_url);
        }
    }

    /**
     * AJAX fetch single account for editing modal
     *
     * @param int $id
     */
    public function get_account_ajax($id)
    {
        $account = $this->social_analytics_model->get_account($id);

        if (!$account) {
            echo json_encode(['success' => false, 'message' => _l('sa_account_not_found')]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'data'    => $account,
        ]);
        exit;
    }

    /**
     * OAuth Authorize Route Bridge
     *
     * @param string $platform
     */
    public function oauth_authorize($platform = 'facebook')
    {
        $qs = !empty($_SERVER['QUERY_STRING'])
            ? '?' . $_SERVER['QUERY_STRING']
            : (!empty($_GET) ? '?' . http_build_query($_GET, '', '&', PHP_QUERY_RFC3986) : '');
        redirect(admin_url('social_analytics/sa_oauth/authorize/' . $platform . $qs));
    }

    /**
     * OAuth Callback Route Bridge
     *
     * @param string $platform
     */
    public function oauth_callback($platform = 'facebook')
    {
        $qs = !empty($_SERVER['QUERY_STRING'])
            ? '?' . $_SERVER['QUERY_STRING']
            : (!empty($_GET) ? '?' . http_build_query($_GET, '', '&', PHP_QUERY_RFC3986) : '');
        redirect(admin_url('social_analytics/sa_oauth/callback/' . $platform . $qs));
    }

    /**
     * Discover LinkedIn Company Pages from a pasted/stored OAuth token (AJAX)
     */
    public function discover_linkedin_pages_ajax()
    {
        if (!is_admin() && !has_permission('social_analytics', '', 'view') && !has_permission('social_analytics', '', 'create') && !has_permission('social_analytics', '', 'edit')) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }

        $raw_token      = trim((string)$this->input->post('access_token'));
        $account_id     = (int)$this->input->post('account_id');
        $org_identifier = trim((string)$this->input->post('org_identifier'));

        $this->load->library('encryption');
        if ($raw_token === '' && $account_id > 0) {
            $acc = $this->social_analytics_model->get_account($account_id);
            if ($acc && !empty($acc->access_token)) {
                $raw_token = trim((string)$acc->access_token);
            }
        }

        if ($raw_token !== '') {
            $dec = $this->encryption->decrypt($raw_token);
            if ($dec !== false && $dec !== '') {
                $raw_token = $dec;
            }
        }

        if ($raw_token === '') {
            echo json_encode(['success' => false, 'message' => 'Paste an Access Token first before fetching LinkedIn Company Pages.']);
            exit;
        }

        $orgs  = [];
        $error = '';

        if ($org_identifier !== '') {
            $resolved = $this->social_analytics_model->resolve_linkedin_organization($raw_token, $org_identifier);
            if (!empty($resolved['org'])) {
                $orgs[] = $resolved['org'];
            } else {
                $error = (string)($resolved['error'] ?? '');
            }
        }

        if (empty($orgs)) {
            $discovery = $this->social_analytics_model->discover_linkedin_organizations($raw_token);
            $orgs      = $discovery['orgs'] ?? [];
            if ($error === '' && !empty($discovery['error'])) {
                $error = (string)$discovery['error'];
            }
        }

        if (!empty($orgs)) {
            echo json_encode([
                'success' => true,
                'orgs'    => $orgs,
                'message' => 'Found ' . count($orgs) . ' LinkedIn Company Page(s).',
            ]);
            exit;
        }

        $msg = 'No LinkedIn Company Pages were returned for this token.';
        if ($error !== '') {
            $msg .= ' LinkedIn API: ' . $error;
        } else {
            $msg .= ' Ensure the token includes rw_organization_admin or r_organization_social and you are an Admin of the Company Page.';
        }

        echo json_encode([
            'success' => false,
            'orgs'    => [],
            'message' => $msg,
        ]);
        exit;
    }

    /**
     * Delete / Disconnect Social Account
     *
     * @param int $id
     */
    public function delete_account($id)
    {
        if (!has_permission('social_analytics', '', 'delete')) {
            access_denied('social_analytics');
        }

        $success = $this->social_analytics_model->delete_account($id);
        if ($success) {
            set_alert('success', _l('sa_account_deleted_success'));
        }

        redirect(admin_url('social_analytics/accounts'));
    }

    /**
     * Test connection for an account (AJAX)
     *
     * @param int $id
     */
    public function test_account_connection($id)
    {
        $response = $this->social_analytics_model->test_account_connection($id);
        echo json_encode($response);
        exit;
    }

    /**
     * Synchronize a specific account
     *
     * @param int $id
     */
    public function sync_account($id)
    {
        if (!has_permission('social_analytics', '', 'sync')) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(['success' => false, 'message' => _l('access_denied')]);
                exit;
            }
            access_denied('social_analytics');
        }

        $result = $this->social_analytics_model->sync_account($id);

        if ($this->input->is_ajax_request()) {
            echo json_encode($result);
            exit;
        }

        set_alert('success', $result['message']);
        redirect(admin_url('social_analytics/accounts'));
    }

    /* =========================================================================
     * RAW DATA MANAGEMENT & DATA INGESTION (FEATURE 9)
     * ========================================================================= */

    /**
     * Raw Data Management View
     *
     * @param string $platform
     */
    public function raw_data($platform = 'facebook')
    {
        $allowed_platforms = ['facebook', 'instagram', 'threads', 'tiktok', 'x', 'youtube', 'linkedin'];
        if (!in_array($platform, $allowed_platforms, true)) {
            $platform = 'facebook';
        }

        $active_data_tab    = $this->input->get('tab') ?: 'metrics';
        $selected_workspace = $this->input->get('workspace_id') ?: '';
        $selected_account   = $this->input->get('account_id') ?: '';
        $from_date          = $this->input->get('from_date') ?: '';
        $to_date            = $this->input->get('to_date') ?: '';

        $filters = [
            'platform'     => $platform,
            'workspace_id' => $selected_workspace,
            'account_id'   => $selected_account,
            'from_date'    => $from_date,
            'to_date'      => $to_date,
        ];

        $data['title']              = _l('sa_raw_data_title');
        $data['platform']           = $platform;
        $data['active_data_tab']    = $active_data_tab;
        $data['selected_workspace'] = $selected_workspace;
        $data['selected_account']   = $selected_account;
        $data['from_date']          = $from_date;
        $data['to_date']            = $to_date;

        $data['workspaces']         = $this->social_analytics_model->get_workspaces();
        $data['accounts']           = $this->social_analytics_model->get_accounts('', ['platform' => $platform]);

        $data['daily_metrics']      = $this->social_analytics_model->get_daily_metrics($filters);
        $data['posts']              = $this->social_analytics_model->get_posts($filters);
        $data['demographics']       = $this->social_analytics_model->get_demographics($filters);

        $this->load->view('social_analytics/raw_data/manage', $data);
    }

    /**
     * Add manual raw data entry
     */
    public function add_manual_entry()
    {
        if (!has_permission('social_analytics', '', 'create')) {
            access_denied('social_analytics');
        }

        if ($this->input->post()) {
            $post_data = $this->input->post();
            $entry_type = $post_data['entry_type'] ?? 'metric';
            $platform = $post_data['platform'] ?? 'facebook';

            if ($entry_type === 'metric') {
                $this->social_analytics_model->add_manual_metric($post_data);
            } elseif ($entry_type === 'post') {
                $this->social_analytics_model->add_manual_post($post_data);
            } elseif ($entry_type === 'demographic') {
                $this->social_analytics_model->add_manual_demographic($post_data);
            }

            set_alert('success', _l('sa_entry_created_success'));
            redirect(admin_url('social_analytics/raw_data/' . $platform . '?tab=' . ($entry_type === 'metric' ? 'metrics' : ($entry_type === 'post' ? 'posts' : 'demographics'))));
        }
    }

    /**
     * CSV Raw Data Import handler
     */
    public function import_csv()
    {
        if (!has_permission('social_analytics', '', 'import')) {
            access_denied('social_analytics');
        }

        if ($this->input->post() && !empty($_FILES['csv_file']['tmp_name'])) {
            $this->load->library('social_analytics/sa_csv_importer');
            $account_id = (int)$this->input->post('account_id');
            $data_type  = $this->input->post('data_type') ?: 'daily_metrics';

            $account = $this->social_analytics_model->get_account($account_id);
            if (!$account) {
                set_alert('danger', _l('sa_account_not_found'));
                redirect(admin_url('social_analytics/raw_data'));
            }

            $res = $this->sa_csv_importer->import_csv(
                $_FILES['csv_file']['tmp_name'],
                $account->id,
                $account->workspace_id,
                $account->platform,
                $data_type
            );

            if ($res['success']) {
                $msg = sprintf(_l('sa_import_completed_success'), $res['imported'], $res['updated']);
                if (!empty($res['errors'])) {
                    $msg .= ' (' . count($res['errors']) . ' warning rows skipped)';
                }
                set_alert('success', $msg);
            } else {
                set_alert('danger', $res['message']);
            }

            redirect(admin_url('social_analytics/raw_data/' . $account->platform . '?tab=' . ($data_type === 'daily_metrics' ? 'metrics' : ($data_type === 'posts' ? 'posts' : 'demographics'))));
        }

        redirect(admin_url('social_analytics/raw_data'));
    }

    /**
     * Download sample CSV template
     *
     * @param string $platform
     * @param string $data_type
     */
    public function download_sample_template($platform = 'facebook', $data_type = 'daily_metrics')
    {
        $this->load->library('social_analytics/sa_csv_importer');
        $this->sa_csv_importer->download_sample_template($platform, $data_type);
    }

    /**
     * Seed Demo Data (Admin Only)
     */
    public function seed_demo_data()
    {
        if (!is_admin()) {
            access_denied('social_analytics');
        }

        $res = $this->social_analytics_model->seed_demo_data();
        set_alert('success', $res['message']);
        redirect(admin_url('social_analytics/raw_data'));
    }

    /**
     * Delete individual raw data record
     *
     * @param string $type
     * @param int $id
     */
    public function delete_raw_record($type, $id)
    {
        if (!has_permission('social_analytics', '', 'delete')) {
            access_denied('social_analytics');
        }

        $platform = $this->input->get('platform') ?: 'facebook';

        if ($type === 'metric') {
            $this->social_analytics_model->delete_daily_metric($id);
            set_alert('success', _l('sa_raw_metric_deleted'));
            redirect(admin_url('social_analytics/raw_data/' . $platform . '?tab=metrics'));
        } elseif ($type === 'post') {
            $this->social_analytics_model->delete_post($id);
            set_alert('success', _l('sa_raw_post_deleted'));
            redirect(admin_url('social_analytics/raw_data/' . $platform . '?tab=posts'));
        } elseif ($type === 'demographic') {
            $this->social_analytics_model->delete_demographic($id);
            set_alert('success', _l('sa_raw_demo_deleted'));
            redirect(admin_url('social_analytics/raw_data/' . $platform . '?tab=demographics'));
        }

        redirect(admin_url('social_analytics/raw_data/' . $platform));
    }

    /* =========================================================================
     * SETTINGS & PLATFORMS
     * ========================================================================= */

    /**
     * Platform & General API Settings
     */
    public function settings()
    {
        if (!has_permission('social_analytics', '', 'edit') && !is_admin()) {
            access_denied('social_analytics');
        }

        $active_tab = $this->input->get('tab') ?: 'general';

        if ($this->input->post()) {
            $post_data = $this->input->post();
            $target_platform = $post_data['platform_tab'] ?? 'general';
            unset($post_data['platform_tab']);

            $this->social_analytics_model->update_platform_settings($target_platform, $post_data);
            set_alert('success', _l('sa_settings_updated'));
            redirect(admin_url('social_analytics/settings?tab=' . $target_platform));
        }

        $data['title']      = _l('sa_settings_title');
        $data['active_tab'] = $active_tab;
        $data['settings']   = $this->social_analytics_model->get_platform_settings();

        $this->load->view('social_analytics/settings/manage', $data);
    }

    /**
     * Platform Analytics Views
     *
     * @param string $platform
     */
    public function platform($platform = 'facebook')
    {
        $allowed_platforms = ['facebook', 'instagram', 'threads', 'tiktok', 'x', 'youtube', 'linkedin'];
        if (!in_array($platform, $allowed_platforms, true)) {
            show_404();
        }

        $workspace_id = $this->input->get('workspace_id') ?: null;
        $account_id   = $this->input->get('account_id') ?: null;
        $range        = $this->input->get('range') ?: 'last_30_days';
        $from_date    = $this->input->get('from_date') ?: '';
        $to_date      = $this->input->get('to_date') ?: '';

        $analytics = $this->sa_analytics_model->get_platform_analytics($platform, $workspace_id, $account_id, $range, $from_date, $to_date);

        $data = array_merge($analytics, [
            'title'              => _l('sa_menu_' . $platform),
            'workspaces'         => $this->social_analytics_model->get_workspaces(),
            'accounts'           => $this->social_analytics_model->get_accounts('', ['platform' => $platform]),
            'selected_workspace' => $workspace_id,
            'selected_account'   => $account_id,
            'selected_range'     => $range,
            'from_date'          => $from_date,
            'to_date'            => $to_date,
        ]);

        $this->load->view('social_analytics/analytics/' . $platform, $data);
    }

    /**
     * Scheduled Reports Management
     */
    public function reports()
    {
        if (!has_permission('social_analytics', '', 'view') && !is_admin()) {
            access_denied('social_analytics');
        }

        $this->load->model('social_analytics/sa_reports_model');
        $data['title']      = 'Automated Scheduled Reports';
        $data['reports']    = $this->sa_reports_model->get_reports();
        $data['workspaces'] = $this->social_analytics_model->get_workspaces();

        $this->load->view('social_analytics/reports/manage', $data);
    }

    /**
     * Add or Update Scheduled Report
     */
    public function report($id = '')
    {
        $this->load->model('social_analytics/sa_reports_model');

        if ($this->input->post()) {
            $post_data = $this->input->post();
            $report_id = $post_data['id'] ?? '';
            unset($post_data['id']);

            if (empty($report_id)) {
                $inserted = $this->sa_reports_model->add_report($post_data);
                if ($inserted) {
                    set_alert('success', 'Scheduled report created successfully.');
                }
            } else {
                $updated = $this->sa_reports_model->update_report($report_id, $post_data);
                if ($updated) {
                    set_alert('success', 'Scheduled report updated successfully.');
                }
            }
            redirect(admin_url('social_analytics/reports'));
        }
    }

    /**
     * Fetch Single Report JSON for Edit Modal
     */
    public function get_report_ajax($id)
    {
        $this->load->model('social_analytics/sa_reports_model');
        $report = $this->sa_reports_model->get_reports($id);
        echo json_encode($report);
        exit;
    }

    /**
     * Delete Scheduled Report
     */
    public function delete_report($id)
    {
        if (!has_permission('social_analytics', '', 'delete') && !is_admin()) {
            access_denied('social_analytics');
        }

        $this->load->model('social_analytics/sa_reports_model');
        $deleted = $this->sa_reports_model->delete_report($id);
        if ($deleted) {
            set_alert('success', 'Scheduled report deleted successfully.');
        }
        redirect(admin_url('social_analytics/reports'));
    }

    /**
     * Send Report On-Demand
     */
    public function send_report_now($id)
    {
        $this->load->model('social_analytics/sa_reports_model');
        $report = $this->sa_reports_model->get_reports($id);
        if ($report) {
            $this->load->model('social_analytics/sa_cron_model');
            $sent = $this->sa_cron_model->dispatch_single_report($report);
            if ($sent) {
                set_alert('success', 'Report sent successfully to configured recipients.');
            } else {
                set_alert('warning', 'Report dispatched with notices. Check sync logs.');
            }
        }
        redirect(admin_url('social_analytics/reports'));
    }

    /**
     * Sync Audit Logs Trail
     */
    public function sync_logs()
    {
        if (!has_permission('social_analytics', '', 'view') && !is_admin()) {
            access_denied('social_analytics');
        }

        $this->load->model('social_analytics/sa_reports_model');
        $data['title'] = 'Sync Audit Logs';
        $data['logs']  = $this->sa_reports_model->get_sync_logs(200);

        $this->load->view('social_analytics/reports/sync_logs', $data);
    }

    /* =========================================================================
     * POST CREATOR, SCHEDULER & AUTO-POSTER
     * ========================================================================= */

    /**
     * Multi-channel Post Creator, Scheduler & Auto-Poster Dashboard
     */
    public function publisher()
    {
        $workspace_id = $this->input->get('workspace_id') ?: null;
        $pre_platform = strtolower(trim((string)($this->input->get('platform') ?: '')));
        $pre_type     = trim((string)($this->input->get('post_type') ?: 'post'));
        $pre_caption  = trim((string)($this->input->get('caption') ?: ''));
        $pre_time     = trim((string)($this->input->get('best_time') ?: '14:00'));

        $accounts = $this->social_analytics_model->get_accounts('', !empty($workspace_id) ? ['workspace_id' => $workspace_id] : []);
        $overview = $this->sa_analytics_model->get_overview_analytics($workspace_id, 'last_30_days');

        $data = [
            'title'              => 'Create & Auto-Post',
            'workspaces'         => $this->social_analytics_model->get_workspaces(),
            'accounts'           => $accounts,
            'selected_workspace' => $workspace_id,
            'prefill_platform'   => $pre_platform,
            'prefill_type'       => $pre_type,
            'prefill_caption'    => $pre_caption,
            'prefill_time'       => $pre_time,
            'recommendations'    => $overview['recommendations'] ?? [],
            'autoposter_config'  => $this->social_analytics_model->get_autoposter_config((int)$workspace_id),
            'autoposter_summary' => $this->social_analytics_model->get_autoposter_status_summary((int)$workspace_id),
            'scheduled_posts'    => $this->social_analytics_model->get_scheduled_posts(['workspace_id' => $workspace_id]),
        ];

        $this->load->view('social_analytics/publisher/manage', $data);
    }

    /**
     * Handle Post Creator submission (Publish Now, Schedule, or Auto-Poster Queue)
     */
    public function save_post()
    {
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            access_denied('social_analytics');
        }

        if ($this->input->post()) {
            $post_data = $this->input->post();
            $result    = $this->social_analytics_model->create_and_publish_posts($post_data);

            set_alert(!empty($result['success']) ? 'success' : 'danger', $result['message'] ?? 'Operation processed.');
        }

        $ws_id = $this->input->post('workspace_id') ?: '';
        redirect(admin_url('social_analytics/publisher' . ($ws_id !== '' ? '?workspace_id=' . (int)$ws_id : '')));
    }

    /**
     * Save Auto-Poster Automation Settings
     */
    public function save_autoposter_settings()
    {
        if (!has_permission('social_analytics', '', 'edit') && !is_admin()) {
            access_denied('social_analytics');
        }

        if ($this->input->post()) {
            $post_data = $this->input->post();
            $this->social_analytics_model->save_autoposter_config($post_data);
            set_alert('success', 'Auto-Poster automation rules saved successfully.');
        }

        $ws_id = $this->input->post('workspace_id') ?: '';
        redirect(admin_url('social_analytics/publisher' . ($ws_id !== '' ? '?workspace_id=' . (int)$ws_id : '')));
    }

    /**
     * Trigger Auto-Poster queue execution immediately
     */
    public function run_autoposter_now()
    {
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            access_denied('social_analytics');
        }

        $res = $this->social_analytics_model->process_due_scheduled_posts(true);
        $msg = 'Auto-Poster run complete: ' . (int)$res['published'] . ' post(s) published';
        if ((int)$res['failed'] > 0) {
            $msg .= ', ' . (int)$res['failed'] . ' notice(s)/failed (see status column)';
        }
        set_alert((int)$res['published'] > 0 ? 'success' : 'info', $msg . '.');
        redirect(admin_url('social_analytics/publisher'));
    }

    /**
     * Publish a single queued or failed scheduled post immediately
     *
     * @param int $id
     */
    public function publish_queued_now($id)
    {
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            access_denied('social_analytics');
        }

        $res = $this->social_analytics_model->publish_scheduled_post($id);
        set_alert(!empty($res['success']) ? 'success' : 'danger', $res['message'] ?? 'Publish processed.');
        redirect(admin_url('social_analytics/publisher'));
    }

    /**
     * Delete a scheduled/queued post item
     *
     * @param int $id
     */
    public function delete_scheduled_post($id)
    {
        if (!has_permission('social_analytics', '', 'delete') && !is_admin()) {
            access_denied('social_analytics');
        }

        $deleted = $this->social_analytics_model->delete_scheduled_post($id);
        if ($deleted) {
            set_alert('success', 'Scheduled post entry removed.');
        }
        $ws_id = $this->input->get('workspace_id');
        redirect(admin_url('social_analytics/publisher' . ($ws_id !== null && $ws_id !== '' ? '?workspace_id=' . (int)$ws_id : '')));
    }

    /**
     * Clear all pending queued/scheduled posts without deleting published history.
     */
    public function clear_pending_queue()
    {
        if (!has_permission('social_analytics', '', 'delete') && !has_permission('social_analytics', '', 'edit') && !is_admin()) {
            access_denied('social_analytics');
        }

        $ws_id   = (int)($this->input->get('workspace_id') ?: 0);
        $removed = $this->social_analytics_model->clear_pending_autoposter_queue($ws_id, ['queued', 'scheduled']);
        set_alert('success', $removed > 0 ? "Cleared {$removed} pending post(s) from Auto-Poster queue." : 'No pending queued/scheduled posts found.');
        redirect(admin_url('social_analytics/publisher' . ($ws_id > 0 ? '?workspace_id=' . $ws_id : '')));
    }

    /**
     * Emergency stop: pause Auto-Poster across ALL workspaces and clear pending queue.
     */
    public function pause_all_and_clear_queue()
    {
        if (!has_permission('social_analytics', '', 'edit') && !is_admin()) {
            access_denied('social_analytics');
        }

        $res = $this->social_analytics_model->pause_all_autoposters(true);
        set_alert(
            'success',
            'Auto-Poster paused across all workspace configs (' . (int)$res['paused_configs'] . ') and cleared ' . (int)$res['cleared_posts'] . ' pending queued post(s).'
        );
        $ws_id = (int)($this->input->get('workspace_id') ?: 0);
        redirect(admin_url('social_analytics/publisher' . ($ws_id > 0 ? '?workspace_id=' . $ws_id : '')));
    }

    /**
     * AJAX: Generate promotional write-ups, poster copy & 4-scene video storyboard for any niche.
     */
    public function generate_content_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'view') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }

        $res = $this->social_analytics_model->generate_niche_promotional_content($this->input->post() ?: []);
        echo json_encode($res);
        exit;
    }

    /**
     * AJAX: Save generated Canvas PNG Poster or WebM Promo Video into uploads/social_analytics/media.
     */
    public function upload_generated_media_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }

        $data_url   = $this->input->post('data_url', false);
        $media_type = $this->input->post('media_type') ?: 'image';
        $res        = $this->social_analytics_model->save_uploaded_media($data_url, $media_type);
        echo json_encode($res);
        exit;
    }

    /**
     * AJAX: Upload one or more local images/videos (up to 5 photos + video) from Post Composer.
     */
    public function upload_composer_media_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }

        if (empty($_FILES['media_files'])) {
            echo json_encode(['success' => false, 'message' => 'No media files received by server.']);
            exit;
        }

        $res = $this->social_analytics_model->save_composer_uploaded_files($_FILES['media_files']);
        echo json_encode($res);
        exit;
    }

    /**
     * AJAX: Expand brief topic into cinematic AI video prompt using Gemini 4.
     */
    public function ai_director_prompt_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'view') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        echo json_encode($this->social_analytics_model->generate_cinematic_director_prompt($this->input->post() ?: []));
        exit;
    }

    /**
     * AJAX: Start real AI cinematic video generation via Gemini Omni 1.2 Flash.
     */
    public function start_ai_video_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        echo json_encode($this->social_analytics_model->start_gemini_ai_video($this->input->post() ?: []));
        exit;
    }

    /**
     * AJAX: Poll an in-progress Gemini Omni AI video generation job and save MP4 when ready.
     */
    public function poll_ai_video_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        $interaction_id = trim((string)$this->input->post('interaction_id'));
        echo json_encode($this->social_analytics_model->poll_gemini_ai_video($interaction_id));
        exit;
    }

    /**
     * AJAX: Combine 2-4 generated AI MP4 clips into a single >30s commercial via FFmpeg when available.
     */
    public function stitch_ai_videos_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        $urls = $this->input->post('video_urls');
        if (!is_array($urls)) {
            $urls = [];
        }
        echo json_encode($this->social_analytics_model->stitch_ai_video_clips($urls));
        exit;
    }

    /**
     * AJAX: Generate original background music via Gemini Lyria AI.
     */
    public function generate_ai_music_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        echo json_encode($this->social_analytics_model->generate_gemini_ai_music($this->input->post() ?: []));
        exit;
    }

    /**
     * AJAX: Search or list trending Instagram Reels audio via Meta /ig_audio API.
     */
    public function search_instagram_audio_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'view') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        $account_id = (int)$this->input->post('account_id');
        $query      = (string)$this->input->post('query');
        $audio_type = (string)($this->input->post('audio_type') ?: 'music');
        echo json_encode($this->social_analytics_model->search_instagram_audio($account_id, $query, $audio_type));
        exit;
    }

    /**
     * AJAX: Spool/cache remote audio or extract audio from a video file into uploads/social_analytics/media/.
     */
    public function spool_audio_asset_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        $url   = (string)$this->input->post('url');
        $label = (string)($this->input->post('label') ?: 'spooled_audio');
        echo json_encode($this->social_analytics_model->spool_audio_asset($url, $label));
        exit;
    }

    /**
     * AJAX: Merge audio onto an attached video or image server-side (ffmpeg) or request browser mixing fallback.
     */
    public function mux_video_audio_ajax()
    {
        header('Content-Type: application/json');
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => _l('access_denied')]);
            exit;
        }
        $media_url = (string)$this->input->post('media_url');
        $audio_url = (string)$this->input->post('audio_url');
        $audio_vol = (int)($this->input->post('audio_volume') ?: 80);
        $video_vol = (int)($this->input->post('video_volume') ?: 100);
        echo json_encode($this->social_analytics_model->mux_video_with_audio_server($media_url, $audio_url, $audio_vol, $video_vol));
        exit;
    }

    /* =========================================================================
     * PAID AD CAMPAIGNS MANAGER & HOW-TO-USE USER GUIDE
     * ========================================================================= */

    /**
     * Paid Ad Campaigns Manager view
     */
    public function ads()
    {
        if (!has_permission('social_analytics', '', 'view') && !is_admin()) {
            access_denied('social_analytics');
        }

        $workspace_id = $this->input->get('workspace_id') ?: null;
        $data = [
            'title'              => 'Ad Campaigns Manager',
            'workspaces'         => $this->social_analytics_model->get_workspaces(),
            'accounts'           => $this->social_analytics_model->get_accounts('', !empty($workspace_id) ? ['workspace_id' => $workspace_id] : []),
            'selected_workspace' => $workspace_id,
            'campaigns'          => $this->social_analytics_model->get_ad_campaigns(['workspace_id' => $workspace_id]),
            'kpis'               => $this->social_analytics_model->get_ads_kpis($workspace_id),
            'ad_account_id'      => $this->social_analytics_model->get_setting('sa_facebook_ad_account_id', ''),
        ];

        $this->load->view('social_analytics/ads/manage', $data);
    }

    /**
     * Create / launch an ad campaign
     */
    public function save_ad_campaign()
    {
        if (!has_permission('social_analytics', '', 'create') && !is_admin()) {
            access_denied('social_analytics');
        }

        if ($this->input->post()) {
            $res = $this->social_analytics_model->save_ad_campaign($this->input->post());
            set_alert(!empty($res['success']) ? 'success' : 'danger', $res['message'] ?? 'Ad campaign processed.');
        }

        redirect(admin_url('social_analytics/ads'));
    }

    /**
     * Pause or activate an ad campaign
     *
     * @param int    $id
     * @param string $status
     */
    public function ad_status($id, $status = 'active')
    {
        if (!has_permission('social_analytics', '', 'edit') && !is_admin()) {
            access_denied('social_analytics');
        }

        $this->social_analytics_model->toggle_ad_campaign_status($id, $status);
        set_alert('success', 'Ad campaign status updated to ' . ($status === 'active' ? 'Active' : 'Paused') . '.');
        redirect(admin_url('social_analytics/ads'));
    }

    /**
     * Sync live ad metrics / UTM CRM lead count for an ad campaign
     *
     * @param int $id
     */
    public function sync_ad($id)
    {
        if (!has_permission('social_analytics', '', 'sync') && !is_admin()) {
            access_denied('social_analytics');
        }

        $res = $this->social_analytics_model->sync_ad_campaign($id);
        set_alert(!empty($res['success']) ? 'success' : 'warning', $res['message'] ?? 'Sync processed.');
        redirect(admin_url('social_analytics/ads'));
    }

    /**
     * Delete an ad campaign
     *
     * @param int $id
     */
    public function delete_ad($id)
    {
        if (!has_permission('social_analytics', '', 'delete') && !is_admin()) {
            access_denied('social_analytics');
        }

        if ($this->social_analytics_model->delete_ad_campaign($id)) {
            set_alert('success', 'Ad campaign deleted.');
        }
        redirect(admin_url('social_analytics/ads'));
    }

    /**
     * Explanatory How-To-Use Guide & Onboarding Walkthrough for New Users
     */
    public function guide()
    {
        if (!has_permission('social_analytics', '', 'view') && !has_permission('social_analytics', '', 'view_own') && !is_admin()) {
            access_denied('social_analytics');
        }

        $this->social_analytics_model->ensure_publisher_schema();
        $this->social_analytics_model->ensure_ads_schema();

        $workspaces_count = $this->db->count_all_results(db_prefix() . 'sa_workspaces');
        $accounts_count   = $this->db->count_all_results(db_prefix() . 'sa_accounts');
        $posts_count      = $this->db->count_all_results(db_prefix() . 'sa_scheduled_posts');
        $ads_count        = $this->db->count_all_results(db_prefix() . 'sa_ad_campaigns');

        $data = [
            'title'            => 'How to Use Social Analytics & Growth Suite',
            'workspaces_count' => $workspaces_count,
            'accounts_count'   => $accounts_count,
            'posts_count'      => $posts_count,
            'ads_count'        => $ads_count,
        ];

        $this->load->view('social_analytics/guide/manage', $data);
    }
}
