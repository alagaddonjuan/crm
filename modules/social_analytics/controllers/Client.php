<?php defined('BASEPATH') or exit('No direct script access allowed');

class Client extends ClientsController
{
    protected $client_id;

    public function __construct()
    {
        parent::__construct();

        if (!is_client_logged_in()) {
            redirect_after_login_to_current_url();
            redirect(site_url('authentication/login'));
        }

        $this->client_id = (int)get_client_user_id();
        $this->load->model('social_analytics/social_analytics_model');
        $this->load->model('social_analytics/sa_analytics_model');
        $this->load->helper('text');
    }

    /**
     * Client Portal Analytics Dashboard
     *
     * @param string $page
     */
    public function index($page = 'overview')
    {
        $allowed_pages = ['overview', 'facebook', 'instagram', 'tiktok', 'x', 'youtube'];
        if (!in_array($page, $allowed_pages, true)) {
            $page = 'overview';
        }

        // Fetch workspaces strictly assigned to this logged-in client
        $workspaces = $this->social_analytics_model->get_workspaces_for_client($this->client_id);
        if (empty($workspaces)) {
            $data['title'] = _l('sa_client_portal_title');
            $this->data($data);
            $this->view('social_analytics/client_portal/no_workspaces');
            $this->layout();
            return;
        }

        $workspace_id = $this->input->get('workspace_id') ?: null;
        $account_id   = $this->input->get('account_id') ?: null;
        $range        = $this->input->get('range') ?: 'last_30_days';
        $from_date    = $this->input->get('from_date') ?: '';
        $to_date      = $this->input->get('to_date') ?: '';

        // Validate selected workspace belongs to this client
        if (!empty($workspace_id)) {
            $is_valid_workspace = false;
            foreach ($workspaces as $ws) {
                if ((int)$ws['id'] === (int)$workspace_id) {
                    $is_valid_workspace = true;
                    break;
                }
            }
            if (!$is_valid_workspace) {
                $workspace_id = null;
            }
        }

        if ($page === 'overview') {
            $analytics = $this->sa_analytics_model->get_overview_analytics(
                $workspace_id,
                $range,
                $from_date,
                $to_date,
                $this->client_id
            );
        } else {
            $analytics = $this->sa_analytics_model->get_platform_analytics(
                $page,
                $workspace_id,
                $account_id,
                $range,
                $from_date,
                $to_date,
                $this->client_id
            );
            $analytics['accounts'] = $this->social_analytics_model->get_accounts('', [
                'platform'     => $page,
                'workspace_id' => $workspace_id,
            ]);
        }

        $data = array_merge($analytics, [
            'title'              => _l('sa_client_portal_title') . ' - ' . ucfirst($page),
            'active_page'        => $page,
            'workspaces'         => $workspaces,
            'selected_workspace' => $workspace_id,
            'selected_account'   => $account_id,
            'selected_range'     => $range,
            'from_date'          => $from_date,
            'to_date'            => $to_date,
            'is_client_portal'   => true,
        ]);

        $this->data($data);
        $this->view('social_analytics/client_portal/index');
        $this->layout();
    }

    /**
     * Platform sub-routes
     */
    public function overview()
    {
        $this->index('overview');
    }

    public function facebook()
    {
        $this->index('facebook');
    }

    public function instagram()
    {
        $this->index('instagram');
    }

    public function tiktok()
    {
        $this->index('tiktok');
    }

    public function x()
    {
        $this->index('x');
    }

    public function youtube()
    {
        $this->index('youtube');
    }

    /**
     * Client Portal White-Label PDF Report Export
     */
    public function export_pdf()
    {
        $workspace_id = $this->input->get('workspace_id') ?: null;
        $range        = $this->input->get('range') ?: 'last_30_days';
        $from_date    = $this->input->get('from_date') ?: '';
        $to_date      = $this->input->get('to_date') ?: '';

        // Scoped strictly to client_id
        $analytics = $this->sa_analytics_model->get_overview_analytics($workspace_id, $range, $from_date, $to_date, $this->client_id);

        $this->load->library('social_analytics/sa_pdf_report', $analytics);
        echo $this->sa_pdf_report->get_html();
        exit;
    }
}

