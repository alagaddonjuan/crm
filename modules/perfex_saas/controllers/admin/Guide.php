<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Guide extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('currencies_model');
        $this->load->helper(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_landing');
    }

    /**
     * Display the Q4I CRM & SaaS Admin Setup Manual and live readiness checklist.
     *
     * @return void
     */
    public function index()
    {
        $hasAccess = is_admin()
            || staff_can('view', 'perfex_saas_dashboard')
            || staff_can('view', 'perfex_saas_packages')
            || staff_can('view', 'perfex_saas_companies')
            || staff_can('view', 'perfex_saas_api_user')
            || staff_can('view', 'perfex_saas_settings');

        if (!$hasAccess) {
            return access_denied('perfex_saas_settings');
        }

        $currency        = function_exists('get_base_currency') ? get_base_currency() : null;
        $companyName     = trim((string) get_option('companyname'));
        $uploadedLogo    = trim((string) get_option('company_logo'));
        $smtpHost        = trim((string) get_option('smtp_host'));
        $smtpEmail       = trim((string) get_option('smtp_email'));
        $packages        = $this->perfex_saas_model->packages();
        $publicPackages  = array_filter($packages, static function ($pkg) {
            return empty($pkg->is_private) && (!isset($pkg->status) || (int) $pkg->status === 1);
        });
        $gatewayStatus   = function_exists('perfex_saas_q4i_payment_gateway_status')
            ? perfex_saas_q4i_payment_gateway_status()
            : [];
        $readyGateways   = array_filter($gatewayStatus, static function ($gw) {
            return !empty($gw['ready']);
        });
        $lastCronRun     = (int) $this->perfex_saas_cron_model->get_settings('cron_last_success_runtime');
        $cronHealthy     = $lastCronRun > 0 && (time() - $lastCronRun) <= (60 * 60 * 24);
        $hasRobotsTxt    = is_file(FCPATH . 'robots.txt');
        $hasOgImage      = trim((string) get_option('q4i_seo_og_image')) !== ''
            || is_file(FCPATH . 'modules/' . PERFEX_SAAS_MODULE_NAME . '/assets/landing/images/q4i-og-share.png');
        $hasTaxRate      = $this->db->table_exists(db_prefix() . 'taxes')
            ? $this->db->where('taxrate', 7.5)->count_all_results(db_prefix() . 'taxes') > 0
            : false;

        $data = [
            'title'            => _l('perfex_saas_q4i_manual_title'),
            'active_tab'       => (string) ($this->input->get('tab', true) ?: 'checklist'),
            'currency'         => $currency,
            'company_name'     => $companyName,
            'has_logo'         => $uploadedLogo !== '' && is_file(FCPATH . 'uploads/company/' . $uploadedLogo),
            'has_smtp'         => $smtpHost !== '' && $smtpEmail !== '',
            'smtp_email'       => $smtpEmail,
            'package_count'    => count($publicPackages),
            'total_packages'   => count($packages),
            'gateway_status'   => $gatewayStatus,
            'ready_gw_count'   => count($readyGateways),
            'allow_register'   => get_option('allow_registration') == '1',
            'auto_trial'       => get_option('perfex_saas_enable_auto_trial') == '1',
            'autocreate_first' => get_option('perfex_saas_autocreate_first_company') == '1',
            'cron_healthy'     => $cronHealthy,
            'last_cron_run'    => $lastCronRun,
            'has_robots'       => $hasRobotsTxt,
            'has_og_image'     => $hasOgImage,
            'has_vat_rate'     => $hasTaxRate,
            'google_verif'     => trim((string) get_option('q4i_seo_google_verification')),
            'bing_verif'       => trim((string) get_option('q4i_seo_bing_verification')),
            'default_host'     => function_exists('perfex_saas_get_saas_default_host') ? perfex_saas_get_saas_default_host() : 'q4iltd.com',
            'tenant_host'      => function_exists('perfex_saas_get_saas_tenant_host') ? perfex_saas_get_saas_tenant_host() : (function_exists('perfex_saas_get_saas_default_host') ? perfex_saas_get_saas_default_host() : 'q4iltd.com'),
            'is_super_admin'   => is_admin(),
            'can_settings'     => staff_can('view', 'perfex_saas_settings'),
            'can_packages'     => staff_can('view', 'perfex_saas_packages'),
            'can_companies'    => staff_can('view', 'perfex_saas_companies'),
        ];

        $this->load->view('guide/index', $data);
    }
}
