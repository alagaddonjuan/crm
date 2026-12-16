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
     * Comprehensive CRM Help Center & Self-Service User Guide.
     *
     * @return void
     */
    public function guide()
    {
        $this->load->helper(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_guide');
        $this->render_landing('guide', [
            'page_title'       => 'CRM User Guide & Documentation',
            'breadcrumb_title' => 'Q4I CRM Help & User Guide',
            'active_nav'       => 'guide',
            'guide_sections'   => perfex_saas_q4i_landing_guide_sections(),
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
     * Q4I CRM Terms of Service (operated by Q4I Limited).
     *
     * @return void
     */
    public function terms()
    {
        $brand = perfex_saas_q4i_landing_brand();
        $this->render_landing('terms', [
            'page_title'       => $brand['brand_name'] . ' Terms of Service',
            'breadcrumb_title' => $brand['brand_name'] . ' Terms of Service',
            'active_nav'       => 'terms',
        ]);
    }

    /**
     * Q4I CRM Privacy Policy (operated by Q4I Limited).
     *
     * @return void
     */
    public function privacy()
    {
        $brand = perfex_saas_q4i_landing_brand();
        $this->render_landing('privacy', [
            'page_title'       => $brand['brand_name'] . ' Privacy Policy',
            'breadcrumb_title' => $brand['brand_name'] . ' Privacy Policy',
            'active_nav'       => 'privacy',
        ]);
    }

    /**
     * Serve dynamic XML sitemap for public landing and legal URLs.
     *
     * @return void
     */
    public function sitemap()
    {
        $today = gmdate('Y-m-d');
        $urls  = [
            ['loc' => site_url('/'),                     'changefreq' => 'weekly',  'priority' => '1.0'],
            ['loc' => site_url('features'),              'changefreq' => 'weekly',  'priority' => '0.9'],
            ['loc' => site_url('industries'),            'changefreq' => 'weekly',  'priority' => '0.9'],
            ['loc' => site_url('pricing'),               'changefreq' => 'daily',   'priority' => '0.9'],
            ['loc' => site_url('about'),                 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => site_url('faq'),                   'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => site_url('guide'),                 'changefreq' => 'weekly',  'priority' => '0.9'],
            ['loc' => site_url('contact'),               'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => site_url('authentication/register'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => site_url('terms-of-service'),      'changefreq' => 'yearly',  'priority' => '0.4'],
            ['loc' => site_url('privacy-policy'),        'changefreq' => 'yearly',  'priority' => '0.4'],
        ];

        $this->output->set_content_type('application/xml', 'utf-8');
        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;
        foreach ($urls as $item) {
            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($item['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $today . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>' . $item['changefreq'] . '</changefreq>' . PHP_EOL;
            $xml .= '    <priority>' . $item['priority'] . '</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }
        $xml .= '</urlset>' . PHP_EOL;

        $this->output->set_output($xml);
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

    /**
     * Branded SaasLyn client login portal on Master CRM.
     *
     * @return void
     */
    public function login()
    {
        if (is_client_logged_in()) {
            redirect(site_url('clients/'));
            return;
        }

        $this->load->library('form_validation');
        $this->load->model('authentication_model');

        $this->form_validation->set_rules('password', _l('clients_login_password'), 'required');
        $this->form_validation->set_rules('email', _l('clients_login_email'), 'trim|required|valid_email');

        if (function_exists('show_recaptcha_in_customers_area') && show_recaptcha_in_customers_area()) {
            $this->form_validation->set_rules('g-recaptcha-response', 'Captcha', 'callback_recaptcha');
        }

        if (strtoupper($this->input->method()) === 'POST' && $this->form_validation->run() !== false) {
            $success = $this->authentication_model->login(
                $this->input->post('email'),
                $this->input->post('password', false),
                $this->input->post('remember'),
                false
            );

            if (is_array($success) && isset($success['memberinactive'])) {
                set_alert('danger', _l('inactive_account'));
                redirect(site_url('authentication/login'));
                return;
            } elseif ($success == false) {
                set_alert('danger', _l('client_invalid_username_or_password'));
                redirect(site_url('authentication/login'));
                return;
            }

            if ($this->input->post('language') && $this->input->post('language') != '') {
                set_contact_language($this->input->post('language'));
            }

            $this->load->model('announcements_model');
            $this->announcements_model->set_announcements_as_read_except_last_one(get_contact_user_id());

            hooks()->do_action('after_contact_login');

            if (function_exists('maybe_redirect_to_previous_url')) {
                maybe_redirect_to_previous_url();
            }
            redirect(site_url('clients/'));
            return;
        }

        $this->render_landing('login', [
            'page_title'       => 'Client Login',
            'breadcrumb_title' => 'Login',
            'active_nav'       => 'login',
            'allow_register'   => get_option('allow_registration') == 1,
            'show_recaptcha'   => function_exists('show_recaptcha_in_customers_area') && show_recaptcha_in_customers_area(),
            'auth_alerts'      => $this->collect_auth_alerts(),
            'old_email'        => (string) $this->input->post('email', true),
        ]);
    }

    /**
     * Branded SaasLyn workspace registration portal on Master CRM.
     *
     * @return void
     */
    public function register()
    {
        if (get_option('allow_registration') != 1 || is_client_logged_in()) {
            redirect(site_url('clients/'));
            return;
        }

        $this->load->library('form_validation');
        $this->load->model('clients_model');

        $requiredFields = function_exists('get_required_fields_for_registration')
            ? get_required_fields_for_registration()
            : ['contact' => [], 'company' => []];

        $honeypot = get_option('enable_honeypot_spam_validation') == 1;
        $fields = [
            'firstname' => $honeypot ? 'firstnamemjxw' : 'firstname',
            'lastname'  => $honeypot ? 'lastnamemjxw' : 'lastname',
            'email'     => $honeypot ? 'emailmjxw' : 'email',
            'company'   => $honeypot ? 'companymjxw' : 'company',
        ];

        if (get_option('company_is_required') == 1) {
            $this->form_validation->set_rules($fields['company'], _l('client_company'), 'required');
        }

        $emailRules = 'trim|is_unique[' . db_prefix() . 'contacts.email]|valid_email';

        foreach (['contact', 'company'] as $fieldsKey) {
            if (empty($requiredFields[$fieldsKey])) {
                continue;
            }
            foreach ($requiredFields[$fieldsKey] as $key => $field) {
                $formKey = strafter($key, '_');
                if (isset($fields[$formKey])) {
                    $formKey = $fields[$formKey];
                }
                if ($key !== 'contact_email') {
                    if (!empty($field['is_required'])) {
                        $this->form_validation->set_rules($formKey, $field['label'], 'required');
                    }
                } else {
                    if (!empty($field['is_required'])) {
                        $emailRules .= '|required';
                    }
                    $this->form_validation->set_rules($formKey, $field['label'], $emailRules);
                }
            }
        }

        if (function_exists('is_gdpr') && is_gdpr() && get_option('gdpr_enable_terms_and_conditions') == 1) {
            $this->form_validation->set_rules(
                'accept_terms_and_conditions',
                _l('terms_and_conditions'),
                'required',
                ['required' => _l('terms_and_conditions_validation')]
            );
        }

        $this->form_validation->set_rules('password', _l('clients_register_password'), 'required');
        $this->form_validation->set_rules('passwordr', _l('clients_register_password_repeat'), 'required|matches[password]');

        if (function_exists('show_recaptcha_in_customers_area') && show_recaptcha_in_customers_area()) {
            $this->form_validation->set_rules('g-recaptcha-response', 'Captcha', 'callback_recaptcha');
        }

        $custom_fields = function_exists('get_custom_fields')
            ? get_custom_fields('customers', ['show_on_client_portal' => 1, 'required' => 1])
            : [];
        $custom_fields_contacts = function_exists('get_custom_fields')
            ? get_custom_fields('contacts', ['show_on_client_portal' => 1, 'required' => 1])
            : [];

        foreach ($custom_fields as $field) {
            $field_name = 'custom_fields[' . $field['fieldto'] . '][' . $field['id'] . ']';
            if ($field['type'] == 'checkbox' || $field['type'] == 'multiselect') {
                $field_name .= '[]';
            }
            $this->form_validation->set_rules($field_name, $field['name'], 'required');
        }
        foreach ($custom_fields_contacts as $field) {
            $field_name = 'custom_fields[' . $field['fieldto'] . '][' . $field['id'] . ']';
            if ($field['type'] == 'checkbox' || $field['type'] == 'multiselect') {
                $field_name .= '[]';
            }
            $this->form_validation->set_rules($field_name, $field['name'], 'required');
        }

        if (strtoupper($this->input->method()) === 'POST') {
            if ($honeypot && count(array_filter((array) $this->input->post(['email', 'firstname', 'lastname', 'company']))) > 0) {
                show_404();
                return;
            }

            if ($this->form_validation->run() !== false) {
                $data      = $this->input->post();
                $countryId = isset($data['country']) && is_numeric($data['country']) ? (int) $data['country'] : (int) get_option('customer_default_country');
                $contactPhone = (string) ($data['contact_phonenumber'] ?? '');

                if (function_exists('is_automatic_calling_codes_enabled') && is_automatic_calling_codes_enabled() && $contactPhone !== '') {
                    $customerCountry = get_country($countryId);
                    if ($customerCountry) {
                        $callingCode = '+' . ltrim($customerCountry->calling_code, '+');
                        if (startsWith($contactPhone, $customerCountry->calling_code)) {
                            $contactPhone = '+' . $contactPhone;
                        } elseif (!startsWith($contactPhone, $callingCode)) {
                            $contactPhone = $callingCode . $contactPhone;
                        }
                    }
                }

                if (!defined('CONTACT_REGISTERING')) {
                    define('CONTACT_REGISTERING', true);
                }

                $clientid = $this->clients_model->add([
                    'billing_street'      => (string) ($data['address'] ?? ''),
                    'billing_city'        => (string) ($data['city'] ?? ''),
                    'billing_state'       => (string) ($data['state'] ?? ''),
                    'billing_zip'         => (string) ($data['zip'] ?? ''),
                    'billing_country'     => $countryId,
                    'firstname'           => (string) ($data[$fields['firstname']] ?? ''),
                    'lastname'            => (string) ($data[$fields['lastname']] ?? ''),
                    'email'               => (string) ($data[$fields['email']] ?? ''),
                    'contact_phonenumber' => $contactPhone,
                    'website'             => (string) ($data['website'] ?? ''),
                    'title'               => (string) ($data['title'] ?? ''),
                    'password'            => (string) ($data['passwordr'] ?? ''),
                    'company'             => (string) ($data[$fields['company']] ?? ''),
                    'vat'                 => (string) ($data['vat'] ?? ''),
                    'phonenumber'         => (string) ($data['phonenumber'] ?? ''),
                    'country'             => $countryId,
                    'city'                => (string) ($data['city'] ?? ''),
                    'address'             => (string) ($data['address'] ?? ''),
                    'zip'                 => (string) ($data['zip'] ?? ''),
                    'state'               => (string) ($data['state'] ?? ''),
                    'custom_fields'       => isset($data['custom_fields']) && is_array($data['custom_fields']) ? $data['custom_fields'] : [],
                    'default_language'    => (get_contact_language() != '') ? get_contact_language() : get_option('active_language'),
                ], true);

                if ($clientid) {
                    hooks()->do_action('after_client_register', $clientid);

                    if (get_option('customers_register_require_confirmation') == '1') {
                        send_customer_registered_email_to_administrators($clientid);
                        $this->clients_model->require_confirmation($clientid);
                        set_alert('success', _l('customer_register_account_confirmation_approval_notice'));
                        redirect(site_url('authentication/login'));
                        return;
                    }

                    $this->load->model('authentication_model');
                    $logged_in = $this->authentication_model->login(
                        (string) ($data[$fields['email']] ?? ''),
                        $this->input->post('password', false),
                        false,
                        false
                    );

                    $redUrl = site_url('clients/');
                    if ($logged_in) {
                        hooks()->do_action('after_client_register_logged_in', $clientid);
                        set_alert('success', _l('clients_successfully_registered'));
                    } else {
                        set_alert('warning', _l('clients_account_created_but_not_logged_in'));
                        $redUrl = site_url('authentication/login');
                    }

                    send_customer_registered_email_to_administrators($clientid);
                    redirect($redUrl);
                    return;
                }
            }
        }

        $package     = [];
        $planParam   = perfex_saas_route_id_prefix('plan');
        $packageSlug = trim((string) ($this->input->get_post($planParam, true) ?: ($this->session->{$planParam} ?? '')));
        if ($packageSlug !== '') {
            $this->db->where('slug', $packageSlug);
            $package = $this->perfex_saas_model->packages()[0] ?? [];
        } else {
            $this->db->where('is_default', 1);
            $package = $this->perfex_saas_model->packages()[0] ?? [];
        }

        $canSubdomain    = false;
        $canCustomDomain = false;
        if (!empty($package)) {
            $package = (object) $package;
            $canSubdomain    = (int) ($package->metadata->enable_subdomain ?? 0) && (int) perfex_saas_get_options('perfex_saas_enable_subdomain_input_on_signup_form');
            $canCustomDomain = (int) ($package->metadata->enable_custom_domain ?? 0) && (int) perfex_saas_get_options('perfex_saas_enable_customdomain_input_on_signup_form');
        }

        $capturedVertical = trim((string) ($this->input->get_post('industry', true) ?: $this->input->post('q4i_preferred_vertical', true) ?: $this->session->userdata('q4i_preferred_vertical')));
        $capturedCoupon   = trim((string) ($this->input->post('q4i_coupon_code', true) ?: $this->session->userdata('q4i_saas_coupon_code')));
        $capturedRef      = trim((string) ($this->input->post('q4i_referral_code', true) ?: (function_exists('perfex_saas_growth_get_captured_referral_code') ? perfex_saas_growth_get_captured_referral_code() : '')));

        $this->render_landing('register', [
            'page_title'       => 'Create Account & Start Free Trial',
            'breadcrumb_title' => 'Sign Up',
            'active_nav'       => 'register',
            'requiredFields'   => $requiredFields,
            'honeypot'         => $honeypot,
            'fields'           => $fields,
            'package'          => $package,
            'plan_param'       => $planParam,
            'can_subdomain'    => $canSubdomain,
            'can_customdomain' => $canCustomDomain,
            'default_host'     => function_exists('perfex_saas_get_saas_tenant_host') ? perfex_saas_get_saas_tenant_host() : (function_exists('perfex_saas_get_saas_default_host') ? perfex_saas_get_saas_default_host() : 'q4iltd.com'),
            'industries'       => perfex_saas_q4i_landing_industries(),
            'capturedVertical' => $capturedVertical,
            'capturedCoupon'   => $capturedCoupon,
            'capturedRef'      => $capturedRef,
            'countries'        => function_exists('get_all_countries') ? get_all_countries() : [],
            'default_country'  => (int) get_option('customer_default_country'),
            'require_terms'    => function_exists('is_gdpr') && is_gdpr() && get_option('gdpr_enable_terms_and_conditions') == 1,
            'has_custom_fields'=> (!empty($custom_fields) || !empty($custom_fields_contacts)) && function_exists('render_custom_fields'),
            'show_recaptcha'   => function_exists('show_recaptcha_in_customers_area') && show_recaptcha_in_customers_area(),
            'auth_alerts'      => $this->collect_auth_alerts(),
        ]);
    }

    /**
     * Branded SaasLyn forgot password flow on Master CRM.
     *
     * @return void
     */
    public function forgot_password()
    {
        if (is_client_logged_in()) {
            redirect(site_url('clients/'));
            return;
        }

        $this->load->library('form_validation');
        $this->load->model('authentication_model');

        $this->form_validation->set_rules(
            'email',
            _l('customer_forgot_password_email'),
            'trim|required|valid_email|callback_contact_email_exists'
        );

        if (strtoupper($this->input->method()) === 'POST' && $this->form_validation->run() !== false) {
            $success = $this->authentication_model->forgot_password($this->input->post('email'));
            if (is_array($success) && isset($success['memberinactive'])) {
                set_alert('danger', _l('inactive_account'));
            } elseif ($success == true) {
                set_alert('success', _l('check_email_for_resetting_password'));
            } else {
                set_alert('danger', _l('error_setting_new_password_key'));
            }
            redirect(site_url('authentication/forgot_password'));
            return;
        }

        $this->render_landing('forgot_password', [
            'page_title'       => 'Forgot Password',
            'breadcrumb_title' => 'Reset Password',
            'active_nav'       => 'login',
            'auth_alerts'      => $this->collect_auth_alerts(),
            'old_email'        => (string) $this->input->post('email', true),
        ]);
    }

    /**
     * Branded SaasLyn password reset completion flow on Master CRM.
     *
     * @param int|string $staff
     * @param int|string $userid
     * @param string     $new_pass_key
     * @return void
     */
    public function reset_password($staff, $userid, $new_pass_key)
    {
        $this->load->library('form_validation');
        $this->load->model('authentication_model');

        if (!$this->authentication_model->can_reset_password($staff, $userid, $new_pass_key)) {
            set_alert('danger', _l('password_reset_key_expired'));
            redirect(site_url('authentication/login'));
            return;
        }

        $this->form_validation->set_rules('password', _l('customer_reset_password'), 'required');
        $this->form_validation->set_rules('passwordr', _l('customer_reset_password_repeat'), 'required|matches[password]');

        if (strtoupper($this->input->method()) === 'POST' && $this->form_validation->run() !== false) {
            hooks()->do_action('before_user_reset_password', [
                'staff'  => $staff,
                'userid' => $userid,
            ]);
            $success = $this->authentication_model->reset_password(
                0,
                $userid,
                $new_pass_key,
                $this->input->post('passwordr', false)
            );
            if (is_array($success) && !empty($success['expired'])) {
                set_alert('danger', _l('password_reset_key_expired'));
            } elseif ($success == true) {
                hooks()->do_action('after_user_reset_password', [
                    'staff'  => $staff,
                    'userid' => $userid,
                ]);
                set_alert('success', _l('password_reset_message'));
            } else {
                set_alert('danger', _l('password_reset_message_fail'));
            }
            redirect(site_url('authentication/login'));
            return;
        }

        $this->render_landing('reset_password', [
            'page_title'       => 'Set New Password',
            'breadcrumb_title' => 'Set New Password',
            'active_nav'       => 'login',
            'auth_alerts'      => $this->collect_auth_alerts(),
            'form_action'      => current_url(),
        ]);
    }

    /**
     * Form validation callback matching Perfex Authentication controller.
     *
     * @param string $email
     * @return bool
     */
    public function contact_email_exists($email = '')
    {
        $this->db->where('email', $email);
        $total_rows = $this->db->count_all_results(db_prefix() . 'contacts');
        if ($total_rows == 0) {
            $this->form_validation->set_message('contact_email_exists', _l('auth_reset_pass_email_not_found'));
            return false;
        }
        return true;
    }

    /**
     * Form validation callback for Google reCAPTCHA.
     *
     * @param string $str
     * @return bool
     */
    public function recaptcha($str = '')
    {
        return function_exists('do_recaptcha_validation') ? do_recaptcha_validation($str) : true;
    }

    /**
     * Collect flash alerts emitted by Perfex core auth helpers.
     *
     * @return array
     */
    private function collect_auth_alerts()
    {
        $alerts = [];
        foreach (['danger', 'warning', 'success', 'info'] as $type) {
            $msg = $this->session->flashdata('message-' . $type);
            if (!empty($msg)) {
                $alerts[] = [
                    'type'    => $type === 'success' ? 'success' : 'danger',
                    'message' => strip_tags((string) $msg),
                ];
            }
        }
        return $alerts;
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
        $brand   = perfex_saas_q4i_landing_brand();
        $seo     = perfex_saas_q4i_landing_seo($contentView, $brand, $data);
        $schema  = perfex_saas_q4i_landing_schema_json($contentView, $brand, $seo, $data);

        $viewData = array_merge([
            'brand'            => $brand,
            'seo'              => $seo,
            'schema_json'      => $schema,
            'page_title'       => $seo['title'],
            'breadcrumb_title' => '',
            'active_nav'       => '',
            'is_logged_in'     => is_client_logged_in() || is_staff_logged_in(),
            'dashboard_url'    => is_staff_logged_in() ? admin_url() : site_url('clients'),
            'register_url'     => perfex_saas_q4i_landing_register_url(),
            'login_url'        => site_url('authentication/login'),
            'content_key'      => $contentView,
            'content_view'     => 'perfex_saas/landing/' . $contentView,
        ], $data);
        $viewData['page_title'] = $seo['title'];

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
