<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Configure safe Q4I SaaS defaults and protect pre-existing master CRM clients
 * from unexpected SaaS onboarding/trials when activating on an existing CRM.
 *
 * @return void
 */
function perfex_saas_q4i_configure_defaults()
{
    $CI = &get_instance();

    $defaults = [
        'perfex_saas_enable_auto_trial'                => '1',
        'perfex_saas_autocreate_first_company'         => '1',
        'perfex_saas_enable_package_grouping'          => '1',
        'perfex_saas_enable_deploy_splash_screen'      => '1',
        'perfex_saas_deploy_splash_screen_theme'       => 'verbose',
        'perfex_saas_enable_client_bridge'             => '1',
        'perfex_saas_enable_instance_switch'           => '1',
        'perfex_saas_enable_tenant_admin_modules_page' => '1',
        'perfex_saas_reserved_slugs'                   => 'www,app,api,admin,crm,mail,webmail,cpanel,ussd,billing,q4,q4i,support,help,docs,demo,master,controller,staff,clients',
    ];

    foreach ($defaults as $key => $value) {
        if ($key === 'perfex_saas_reserved_slugs') {
            $current = trim((string) get_option($key));
            if ($current === '' || $current === 'www,app,deal,controller,master,ww3,hack') {
                update_option($key, $value);
            }
            continue;
        }

        if (get_option($key) === '' || get_option($key) === false) {
            update_option($key, $value);
        }
    }

    // Protect existing master CRM clients on first-time SaaS activation so they keep their normal /clients portal.
    $packagesTable = perfex_saas_table('packages');
    $hasPackages   = $CI->db->table_exists($packagesTable) && $CI->db->count_all_results($packagesTable) > 0;
    $currentMode   = (string) get_option('perfex_saas_client_restriction_mode');

    if (!$hasPackages && $currentMode === '' && $CI->db->table_exists(db_prefix() . 'clients')) {
        $rows = $CI->db->select('userid')->get(db_prefix() . 'clients')->result_array();
        if (!empty($rows)) {
            $existingIds = array_map(static function ($row) {
                return (string) $row['userid'];
            }, $rows);
            update_option('perfex_saas_client_restriction_mode', 'exclusive');
            update_option('perfex_saas_restricted_clients_id', json_encode($existingIds));
        }
    }
}

/**
 * Return Q4I NGN starter package definitions (Starter, SME Growth, Agency)
 * with Paystack, Flutterwave (Rave), RexPay, and Stripe enabled.
 *
 * @return array
 */
function perfex_saas_q4i_starter_package_definitions()
{
    $paymentModes = ['paystack', 'rave', 'rexpay', 'stripe'];

    $starterModules = [
        'exports',
        'goals',
        'surveys',
        'perfex_dynamic_qr',
        'si_custom_theme',
        'whatsapp_chat',
    ];

    $growthModules = array_merge($starterModules, [
        'si_custom_status',
        'prchat',
        'mailbox',
        'hr_payroll',
        'warehouse',
        'styleflow',
        'einvoice',
        'advanced_task_status_manager',
    ]);

    $agencyModules = array_merge($growthModules, [
        'hrm',
        'assetcentral',
        'social_analytics',
        'spreadsheet_online',
        'openai',
        'q4i_restaurant',
        'q4i_lounge',
        'q4i_hotel',
        'q4i_clinic',
        'q4i_physio',
        'q4i_beauty',
        'q4i_devagency',
        'q4i_creator',
        'q4i_accounting',
        'q4i_church',
    ]);

    return [
        [
            'name'          => 'Starter',
            'slug'          => 'starter',
            'description'   => '<p>Ideal for freelancers, consultants, and micro-businesses launching with Q4I CRM.</p>',
            'price'         => 15000.00,
            'bill_interval' => '',
            'is_default'    => 1,
            'is_private'    => 0,
            'db_scheme'     => 'multitenancy',
            'db_pools'      => '',
            'status'        => 1,
            'trial_period'  => 14,
            'modules'       => $starterModules,
            'metadata'      => [
                'priority'                  => 30,
                'client_theme'              => 'single',
                'enable_subdomain'          => '1',
                'enable_custom_domain'      => '',
                'autoapprove_custom_domain' => '',
                'is_liftetime_deal'         => '',
                'allow_customization'       => 'yes',
                'show_modules_list'         => 'yes_4',
                'show_limits_on_package'    => 'yes_2',
                'dashboard_quota_visibility'=> 'limited-only',
                'max_instance_limit'        => 1,
                'resource_limit_period'     => 'lifetime',
                'storage_limit'             => [
                    'size'       => 1024,
                    'unit'       => 'MB',
                    'unit_price' => '',
                ],
                'limitations'               => [
                    'staff'       => 3,
                    'clients'     => 50,
                    'contacts'    => 100,
                    'contracts'   => 25,
                    'invoices'    => 100,
                    'estimates'   => 100,
                    'creditnotes' => 50,
                    'proposals'   => 50,
                    'projects'    => 15,
                    'tasks'       => 200,
                    'tickets'     => 100,
                    'leads'       => 250,
                    'items'       => 100,
                ],
                'invoice'                   => [
                    'recurring'             => '1',
                    'repeat_every_custom'   => '1',
                    'repeat_type_custom'    => 'day',
                    'allowed_payment_modes' => $paymentModes,
                ],
            ],
        ],
        [
            'name'          => 'SME Growth',
            'slug'          => 'sme-growth',
            'description'   => '<p>Built for growing Nigerian SMEs needing Payroll, Inventory, Email CRM, WhatsApp &amp; AI Chat.</p>',
            'price'         => 35000.00,
            'bill_interval' => '',
            'is_default'    => 0,
            'is_private'    => 0,
            'db_scheme'     => 'multitenancy',
            'db_pools'      => '',
            'status'        => 1,
            'trial_period'  => 14,
            'modules'       => $growthModules,
            'metadata'      => [
                'priority'                  => 20,
                'client_theme'              => 'single',
                'enable_subdomain'          => '1',
                'enable_custom_domain'      => '1',
                'autoapprove_custom_domain' => '',
                'is_liftetime_deal'         => '',
                'allow_customization'       => 'yes',
                'show_modules_list'         => 'yes_4',
                'show_limits_on_package'    => 'yes_2',
                'dashboard_quota_visibility'=> 'limited-only',
                'max_instance_limit'        => 1,
                'resource_limit_period'     => 'lifetime',
                'storage_limit'             => [
                    'size'       => 5120,
                    'unit'       => 'MB',
                    'unit_price' => '',
                ],
                'limitations'               => [
                    'staff'       => 15,
                    'clients'     => 500,
                    'contacts'    => 1000,
                    'contracts'   => 250,
                    'invoices'    => 1000,
                    'estimates'   => 1000,
                    'creditnotes' => 500,
                    'proposals'   => 500,
                    'projects'    => 100,
                    'tasks'       => 2000,
                    'tickets'     => 1000,
                    'leads'       => 2500,
                    'items'       => 1000,
                ],
                'invoice'                   => [
                    'recurring'             => '1',
                    'repeat_every_custom'   => '1',
                    'repeat_type_custom'    => 'day',
                    'allowed_payment_modes' => $paymentModes,
                ],
            ],
        ],
        [
            'name'          => 'Agency',
            'slug'          => 'agency',
            'description'   => '<p>Full-suite multi-workspace plan for agencies, accounting firms, and multi-branch teams.</p>',
            'price'         => 75000.00,
            'bill_interval' => '',
            'is_default'    => 0,
            'is_private'    => 0,
            'db_scheme'     => 'multitenancy',
            'db_pools'      => '',
            'status'        => 1,
            'trial_period'  => 14,
            'modules'       => $agencyModules,
            'metadata'      => [
                'priority'                  => 10,
                'client_theme'              => 'agency',
                'enable_subdomain'          => '1',
                'enable_custom_domain'      => '1',
                'autoapprove_custom_domain' => '',
                'is_liftetime_deal'         => '',
                'allow_customization'       => 'yes',
                'show_modules_list'         => 'yes_4',
                'show_limits_on_package'    => 'yes_2',
                'dashboard_quota_visibility'=> 'limited-only',
                'max_instance_limit'        => 3,
                'resource_limit_period'     => 'lifetime',
                'storage_limit'             => [
                    'size'       => 20480,
                    'unit'       => 'MB',
                    'unit_price' => '',
                ],
                'limitations'               => [
                    'staff'       => 50,
                    'clients'     => -1,
                    'contacts'    => -1,
                    'contracts'   => -1,
                    'invoices'    => -1,
                    'estimates'   => -1,
                    'creditnotes' => -1,
                    'proposals'   => -1,
                    'projects'    => -1,
                    'tasks'       => -1,
                    'tickets'     => -1,
                    'leads'       => -1,
                    'items'       => -1,
                ],
                'invoice'                   => [
                    'recurring'             => '1',
                    'repeat_every_custom'   => '1',
                    'repeat_type_custom'    => 'day',
                    'allowed_payment_modes' => $paymentModes,
                ],
            ],
        ],
    ];
}

/**
 * Filter a module slug list down to modules present on disk.
 *
 * @param array $slugs
 * @return array
 */
function perfex_saas_q4i_filter_installed_modules(array $slugs)
{
    $modulesPath = defined('APP_MODULES_PATH') ? APP_MODULES_PATH : (FCPATH . 'modules/');
    return array_values(array_filter($slugs, static function ($slug) use ($modulesPath) {
        return is_dir($modulesPath . $slug);
    }));
}

/**
 * Idempotently seed the Q4I NGN starter packages into tblperfex_saas_packages.
 *
 * @param bool $force When true, inserts any missing starter slug even if other packages exist.
 * @return int Number of packages inserted.
 */
function perfex_saas_q4i_seed_starter_packages($force = false)
{
    $CI    = &get_instance();
    $table = perfex_saas_table('packages');

    if (!$CI->db->table_exists($table)) {
        return 0;
    }

    $existingCount = (int) $CI->db->count_all_results($table);
    if (!$force && $existingCount > 0) {
        return 0;
    }

    $hasDefault = $CI->db->where('is_default', 1)->count_all_results($table) > 0;
    $inserted   = 0;

    foreach (perfex_saas_q4i_starter_package_definitions() as $pkg) {
        $exists = $CI->db->where('slug', $pkg['slug'])->count_all_results($table) > 0;
        if ($exists) {
            continue;
        }

        if ($hasDefault && (int) $pkg['is_default'] === 1) {
            $pkg['is_default'] = 0;
        }

        $pkg['modules']  = json_encode(perfex_saas_q4i_filter_installed_modules($pkg['modules']));
        $pkg['metadata'] = json_encode($pkg['metadata']);

        if ($CI->db->insert($table, $pkg)) {
            $inserted++;
            if ((int) $pkg['is_default'] === 1) {
                $hasDefault = true;
            }
        }
    }

    return $inserted;
}

/**
 * Check readiness of Nigerian & USD payment gateways for Q4I SaaS packages.
 *
 * @return array
 */
function perfex_saas_q4i_payment_gateway_status()
{
    $CI = &get_instance();

    $gateways = [
        'paystack' => ['label' => 'Paystack (NGN)', 'is_module' => true],
        'rave'     => ['label' => 'Flutterwave / Rave (NGN)', 'is_module' => true],
        'rexpay'   => ['label' => 'RexPay (NGN/USD)', 'is_module' => true],
        'stripe'   => ['label' => 'Stripe Checkout (USD)', 'is_module' => false],
    ];

    $result = [];
    foreach ($gateways as $id => $meta) {
        $moduleActive = true;
        if ($meta['is_module'] && isset($CI->app_modules)) {
            $mod = $CI->app_modules->get($id);
            $moduleActive = !empty($mod['activated']);
        }

        $gatewayActive = get_option('paymentmethod_' . $id . '_active') == '1';
        $result[$id] = [
            'id'             => $id,
            'label'          => $meta['label'],
            'is_module'      => $meta['is_module'],
            'module_active'  => $moduleActive,
            'gateway_active' => $gatewayActive,
            'ready'          => $moduleActive && $gatewayActive,
        ];
    }

    return $result;
}

/**
 * Return active payment modes plus all registered online payment gateways
 * so editing a package never strips configured SaaS gateways that are not yet toggled active.
 *
 * @return array
 */
function perfex_saas_q4i_all_package_payment_modes()
{
    $CI = &get_instance();
    $CI->load->model('payment_modes_model');

    $modes    = $CI->payment_modes_model->get();
    $seenIds  = array_column($modes, 'id');
    $gateways = $CI->payment_modes_model->get_payment_gateways(true);

    foreach ($gateways as $gw) {
        if (!in_array($gw['id'], $seenIds, true)) {
            $gw['name'] .= ' (' . _l('perfex_saas_inactive') . ')';
            $modes[] = $gw;
        }
    }

    return $modes;
}

