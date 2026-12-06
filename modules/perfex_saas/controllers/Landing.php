<?php

defined('BASEPATH') or exit('No direct script access allowed');

use Proxy\Http\Request;
use Proxy\Proxy;
use Proxy\Config;

class Landing extends ClientsController
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_model');
        $this->load->model('currencies_model');
        $this->load->helper(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_landing');
    }

    /**
     * Serve the active native Q4I landing page.
     *
     * @return void
     */
    public function index()
    {
        $this->check_for_redirection();

        $brand = perfex_saas_q4i_landing_brand();

        $this->render_landing('home', [
            'page_title'  => $brand['brand_name'] . ' — Cloud CRM & Multi-Industry Operating Platform',
            'active_nav'  => 'home',
            'packages'    => perfex_saas_q4i_landing_packages(),
            'features'    => perfex_saas_q4i_landing_features(),
            'industries'  => perfex_saas_q4i_landing_industries(),
            'faqs'        => array_slice(perfex_saas_q4i_landing_faqs(), 0, 4),
        ]);
    }

    /**
     * About Q4I page.
     *
     * @return void
     */
    public function about()
    {
        $this->render_landing('about', [
            'page_title'       => 'About Us',
            'breadcrumb_title' => 'About Q4I CRM',
            'active_nav'       => 'about',
            'features'         => perfex_saas_q4i_landing_features(),
            'industries'       => perfex_saas_q4i_landing_industries(),
        ]);
    }

    /**
     * Platform features page.
     *
     * @return void
     */
    public function features()
    {
        $this->render_landing('features', [
            'page_title'       => 'Platform Features',
            'breadcrumb_title' => 'Platform Features',
            'active_nav'       => 'features',
            'features'         => perfex_saas_q4i_landing_features(),
            'industries'       => perfex_saas_q4i_landing_industries(),
        ]);
    }

    /**
     * 10 Q4I vertical suites showcase page.
     *
     * @return void
     */
    public function industries()
    {
        $this->render_landing('industries', [
            'page_title'       => 'Industries & Vertical Suites',
            'breadcrumb_title' => '10 Built-In Industry Suites',
            'active_nav'       => 'industries',
            'industries'       => perfex_saas_q4i_landing_industries(),
            'packages'         => perfex_saas_q4i_landing_packages(),
        ]);
    }

    /**
     * Dynamic SaaS pricing page synced from DB packages.
     *
     * @return void
     */
    public function pricing()
    {
        $this->render_landing('pricing', [
            'page_title'       => 'Pricing Plans',
            'breadcrumb_title' => 'Transparent SaaS Pricing',
            'active_nav'       => 'pricing',
            'packages'         => perfex_saas_q4i_landing_packages(),
            'faqs'             => perfex_saas_q4i_landing_faqs(),
        ]);
    }

    /**
     * Frequently Asked Questions page.
     *
     * @return void
     */
    public function faq()
    {
        $this->render_landing('faq', [
            'page_title'       => 'Frequently Asked Questions',
            'breadcrumb_title' => 'Frequently Asked Questions',
            'active_nav'       => 'faq',
            'faqs'             => perfex_saas_q4i_landing_faqs(),
        ]);
    }

    /**
     * Contact & inquiry form (GET display + CSRF-protected POST lead capture).
     *
     * @return void
     */
    public function contact()
    {
        $feedback = null;

        if (strtoupper($this->input->method()) === 'POST') {
            $feedback = $this->handle_contact_submission();
            if ($feedback['ok']) {
                $this->session->set_flashdata('q4i_contact_success', $feedback['message']);
                redirect(site_url('contact'));
                return;
            }
        }

        $this->render_landing('contact', [
            'page_title'       => 'Contact Us',
            'breadcrumb_title' => 'Contact Our Team',
            'active_nav'       => 'contact',
            'industries'       => perfex_saas_q4i_landing_industries(),
            'flash_success'    => $this->session->flashdata('q4i_contact_success'),
            'form_error_msg'   => $feedback['message'] ?? '',
            'old_input'        => [
                'name'     => (string) $this->input->post('name', true),
                'email'    => (string) $this->input->post('email', true),
                'phone'    => (string) $this->input->post('phone', true),
                'company'  => (string) $this->input->post('company', true),
                'industry' => (string) $this->input->post('industry', true),
                'message'  => (string) $this->input->post('message', true),
            ],
        ]);
    }

    /**
     * Q4 International Ltd Terms & Conditions.
     *
     * @return void
     */
    public function terms()
    {
        $this->render_landing('terms', [
            'page_title'       => 'Terms & Conditions',
            'breadcrumb_title' => 'Terms & Conditions',
            'active_nav'       => 'terms',
        ]);
    }

    /**
     * Q4 International Ltd Privacy Policy.
     *
     * @return void
     */
    public function privacy()
    {
        $this->render_landing('privacy', [
            'page_title'       => 'Privacy Policy',
            'breadcrumb_title' => 'Privacy Policy',
            'active_nav'       => 'privacy',
        ]);
    }

    /**
     * Serve an external proxied landing page when configured on a separate host.
     *
     * @return void
     */
    public function proxy()
    {
        $this->check_for_redirection();

        $url = get_option('perfex_saas_landing_page_url');

        if ($url && $url !== base_url()) {
            if (get_option('perfex_saas_landing_page_url_mode') === 'redirection') {
                redirect($url);
            }
        }

        session_write_close();

        $proxy = new Proxy();

        $proxy->getEventDispatcher()->addListener('request.sent', function ($event) {
            if ($event['response']->getStatusCode() != 200) {
                show_error("Bad status code!", $event['response']->getStatusCode(), "Landing");
            }
        });

        $plugins = [
            'HeaderRewrite',
            'Stream',
            'Cookie',
        ];
        foreach ($plugins as $plugin) {
            $plugin_class = $plugin . 'Plugin';
            if (class_exists('\\Proxy\\Plugin\\' . $plugin_class)) {
                $plugin_class = '\\Proxy\\Plugin\\' . $plugin_class;
            }
            $proxy->addSubscriber(new $plugin_class());
        }

        $request = Request::createFromGlobals();
        $request->get->clear();

        if (isset($_GET['q'])) {
            $url = url_decrypt($_GET['q']);
        }

        $response = $proxy->forward($request, $url);
        $response->send();
    }

    public function show_404()
    {
        show_404();
    }

    /**
     * Shared view renderer for Q4I landing pages.
     *
     * @param string $contentView
     * @param array  $data
     * @return void
     */
    private function render_landing($contentView, array $data = [])
    {
        $brand = perfex_saas_q4i_landing_brand();

        $viewData = array_merge([
            'brand'            => $brand,
            'page_title'       => $brand['brand_name'],
            'breadcrumb_title' => '',
            'active_nav'       => '',
            'is_logged_in'     => is_client_logged_in() || is_staff_logged_in(),
            'dashboard_url'    => is_staff_logged_in() ? admin_url() : site_url('clients'),
            'register_url'     => perfex_saas_q4i_landing_register_url(),
            'login_url'        => site_url('authentication/login'),
            'content_view'     => 'perfex_saas/landing/' . $contentView,
        ], $data);

        $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/layout', $viewData);
    }

    /**
     * Validate contact submission and save it as a Perfex lead (with graceful email/log fallback).
     *
     * @return array
     */
    private function handle_contact_submission()
    {
        $name     = trim((string) $this->input->post('name', true));
        $email    = trim((string) $this->input->post('email', true));
        $phone    = trim((string) $this->input->post('phone', true));
        $company  = trim((string) $this->input->post('company', true));
        $industry = trim((string) $this->input->post('industry', true));
        $message  = trim((string) $this->input->post('message', true));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
            return [
                'ok'      => false,
                'message' => 'Please enter your full name, a valid email address, and your inquiry details.',
            ];
        }

        $description = "Source: Q4I Landing Contact Form\n";
        if ($industry !== '') {
            $description .= 'Industry Interest: ' . $industry . "\n";
        }
        $description .= "\n" . $message;

        $leadSaved = false;
        if (file_exists(APPPATH . 'models/Leads_model.php') && $this->db->table_exists(db_prefix() . 'leads')) {
            try {
                $this->load->model('leads_model');
                $statusRow = $this->db->select('id')->order_by('statusorder', 'ASC')->limit(1)->get(db_prefix() . 'leads_status')->row();
                $sourceRow = $this->db->select('id')->order_by('id', 'ASC')->limit(1)->get(db_prefix() . 'leads_sources')->row();

                $leadData = [
                    'name'        => $name,
                    'email'       => $email,
                    'phonenumber' => $phone,
                    'company'     => $company !== '' ? $company : $name,
                    'description' => $description,
                    'status'      => $statusRow ? (int) $statusRow->id : 1,
                    'source'      => $sourceRow ? (int) $sourceRow->id : 1,
                    'assigned'    => 0,
                    'dateadded'   => date('Y-m-d H:i:s'),
                    'is_public'   => 1,
                ];
                $leadId = $this->leads_model->add($leadData);
                $leadSaved = !empty($leadId);
            } catch (Throwable $e) {
                log_message('error', 'Q4I Landing lead creation failed: ' . $e->getMessage());
            }
        }

        if (!$leadSaved) {
            log_message('info', 'Q4I Landing inquiry from ' . $name . ' <' . $email . '>: ' . $description);
        }

        return [
            'ok'      => true,
            'message' => 'Thank you, ' . html_escape($name) . '. Our team has received your inquiry and will respond shortly.',
        ];
    }

    /**
     * Check if there is an active session and redirect to the dashboard if configured.
     *
     * @return void
     */
    private function check_for_redirection()
    {
        if (get_option('perfex_saas_force_redirect_to_dashboard') == "1") {
            if (is_client_logged_in()) {
                return redirect('clients');
            }

            if (is_staff_logged_in()) {
                return redirect('admin');
            }
        }
    }
}
