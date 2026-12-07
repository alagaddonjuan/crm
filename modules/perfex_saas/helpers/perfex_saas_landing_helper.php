<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Return public base URL for Q4I landing assets.
 *
 * @param string $path
 * @return string
 */
function perfex_saas_q4i_landing_asset($path = '')
{
    $cleanPath = ltrim((string) $path, '/');
    return rtrim(base_url('modules/' . PERFEX_SAAS_MODULE_NAME . '/assets/landing/' . $cleanPath), '/');
}

/**
 * Resolve Q4I landing brand details from Perfex CRM options with clean defaults.
 *
 * @return array
 */
function perfex_saas_q4i_landing_brand()
{
    $companyName = trim((string) get_option('companyname'));
    if ($companyName === '' || stripos($companyName, 'perfex') !== false) {
        $companyName = 'Q4I CRM';
    }

    $legalName = 'Q4I Limited';
    $vatNumber = 'VAT Number: 31592617';
    $phone     = trim((string) get_option('company_phonenumber'));
    if ($phone === '') {
        $phone = '+234 800 744 276';
    }

    $email = trim((string) get_option('smtp_email'));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = 'support@q4iltd.com';
    }

    $offices = [
        [
            'label' => 'Nigeria Offices',
            'lines' => [
                '10, Dolo Oyekan Street, Lekki 1, Lagos.',
                '215/219 Ikorodu Road, Obanikoro',
            ],
        ],
        [
            'label' => 'US Office',
            'lines' => [
                '800 Ingleside Avenue, Suite C2, Catonsville MD 21228',
            ],
        ],
    ];
    $address = '10, Dolo Oyekan Street, Lekki 1, Lagos. | 215/219 Ikorodu Road, Obanikoro | 800 Ingleside Avenue, Suite C2, Catonsville MD 21228';

    $uploadedLogo = trim((string) get_option('company_logo'));
    $logoUrl = ($uploadedLogo !== '' && is_file(FCPATH . 'uploads/company/' . $uploadedLogo))
        ? base_url('uploads/company/' . $uploadedLogo)
        : perfex_saas_q4i_landing_asset('images/q4i-logo.svg');

    $favicon = trim((string) get_option('favicon'));
    $faviconUrl = ($favicon !== '' && is_file(FCPATH . 'uploads/company/' . $favicon))
        ? base_url('uploads/company/' . $favicon)
        : perfex_saas_q4i_landing_asset('images/favicon.png');

    $socials = [
        ['label' => 'Facebook',  'icon' => 'fa-brands fa-facebook-f', 'url' => '#'],
        ['label' => 'Instagram', 'icon' => 'fa-brands fa-instagram',  'url' => '#'],
        ['label' => 'LinkedIn',  'icon' => 'fa-brands fa-linkedin-in','url' => '#'],
        ['label' => 'X / Social','icon' => 'fa-brands fa-x-twitter',  'url' => '#'],
    ];

    return [
        'brand_name'    => $companyName,
        'legal_name'    => $legalName,
        'vat_number'    => $vatNumber,
        'tagline'       => 'All-in-One Cloud CRM & Business Operations for Modern Enterprises',
        'phone'         => $phone,
        'phone_href'    => 'tel:' . preg_replace('/[^0-9+]/', '', $phone),
        'email'         => $email,
        'offices'       => $offices,
        'address'       => $address,
        'office_hours'  => 'Mon - Fri, 08:30 AM - 05:30 PM WAT',
        'socials'       => $socials,
        'logo_url'      => $logoUrl,
        'fallback_logo' => perfex_saas_q4i_landing_asset('images/q4i-logo.svg'),
        'icon_url'      => perfex_saas_q4i_landing_asset('images/q4i-icon.svg'),
        'favicon_url'   => $faviconUrl,
        'preview_image' => perfex_saas_q4i_landing_asset('images/banner/banner-one-thumb.png'),
        'website'       => rtrim(site_url(), '/'),
    ];
}

/**
 * Return all 10 built Q4I industry vertical suites.
 *
 * @return array
 */
function perfex_saas_q4i_landing_industries()
{
    return [
        [
            'slug'     => 'q4i_restaurant',
            'badge'    => 'Food & Hospitality',
            'name'     => 'Restaurants & Cloud Kitchens',
            'icon'     => 'fa-regular fa-utensils',
            'summary'  => 'Run dine-in table maps, quick-service POS, and high-volume delivery dispatch with live kitchen routing.',
            'features' => ['Table & Waiter Order Flow', 'Real-Time Kitchen Display (KDS)', '3 Dedicated Onboarding Modes'],
        ],
        [
            'slug'     => 'q4i_lounge',
            'badge'    => 'Nightlife & VIP',
            'name'     => 'Lounges, Bars & VIP Clubs',
            'icon'     => 'fa-regular fa-martini-glass-citrus',
            'summary'  => 'Control VIP table minimums, bottle keep vaults, stock variance checks, promoter commissions, and QR entry.',
            'features' => ['Bottle Vault & Stock Variance', 'Promoter & Table Revenue Splits', 'QR Pass Entry Verification'],
        ],
        [
            'slug'     => 'q4i_hotel',
            'badge'    => 'Accommodation PMS',
            'name'     => 'Hotels, Resorts & Short-Lets',
            'icon'     => 'fa-regular fa-hotel',
            'summary'  => 'Manage room inventory, check-in/out, housekeeping tasks, and unified guest folios linked to Dine & Lounge.',
            'features' => ['Front Desk & Availability Calendar', 'Housekeeping & Maintenance Logs', 'Restaurant & Lounge Folio Bridge'],
        ],
        [
            'slug'     => 'q4i_clinic',
            'badge'    => 'Healthcare & EMR',
            'name'     => 'Hospitals & Outpatient Clinics',
            'icon'     => 'fa-regular fa-hospital',
            'summary'  => 'Streamline triage queue management, electronic consultations, lab/pharmacy orders, and HMO split billing.',
            'features' => ['OPD Triage & Consultation Queue', 'Lab Requests & Dispensary Flow', 'HMO Co-Pay & Claims Splitting'],
        ],
        [
            'slug'     => 'q4i_physio',
            'badge'    => 'Rehab & Therapy',
            'name'     => 'Physiotherapy & Rehab Clinics',
            'icon'     => 'fa-regular fa-heart-pulse',
            'summary'  => 'Track ROM and pain scores per session, manage therapy session packs, equipment bays, and home exercise QR portals.',
            'features' => ['ROM & Pain Score Charts', 'Prepaid Session Pack Tracking', 'Home Exercise Program (HEP) QR'],
        ],
        [
            'slug'     => 'q4i_beauty',
            'badge'    => 'Personal Care',
            'name'     => 'Salons, Spas & Beauty Studios',
            'icon'     => 'fa-regular fa-sparkles',
            'summary'  => 'Eliminate no-shows with deposit bookings, track color formulas, automate stylist commissions, and sell retail.',
            'features' => ['Deposit-Backed Chair Bookings', 'Client Formula & Service History', 'Stylist Commission & VIP Pass'],
        ],
        [
            'slug'     => 'q4i_devagency',
            'badge'    => 'Tech Agencies',
            'name'     => 'Web Dev & Digital Agencies',
            'icon'     => 'fa-regular fa-code',
            'summary'  => 'Monitor client domains and SSL expiry, encrypt credentials in an AES-256 vault, and enforce scope approvals.',
            'features' => ['Domain & SSL Expiry Radar', 'AES-256 Encrypted Client Vault', 'Change Requests & UAT Sign-Off'],
        ],
        [
            'slug'     => 'q4i_creator',
            'badge'    => 'Media & Production',
            'name'     => 'Content Creators & Media Studios',
            'icon'     => 'fa-regular fa-clapperboard',
            'summary'  => 'Pitch sponsors with dynamic media kits, review timestamped video cuts, book gear, and calculate talent splits.',
            'features' => ['Live Media Kits & Rate Cards', 'Client Cut Review & Approval', 'Studio Gear & Talent Splits'],
        ],
        [
            'slug'     => 'q4i_accounting',
            'badge'    => 'Finance & Practice',
            'name'     => 'Accounting, Tax & Audit Firms',
            'icon'     => 'fa-regular fa-calculator',
            'summary'  => 'Stay ahead of FIRS VAT/CIT/WHT statutory deadlines with automated checklists, PBC portals, and partner sign-off.',
            'features' => ['Nigerian Statutory Tax Radar', 'Client PBC Document Collection', 'Partner Audit Workpaper Sign-Off'],
        ],
        [
            'slug'     => 'q4i_church',
            'badge'    => 'Faith & Non-Profit',
            'name'     => 'Churches & Ministry Administration',
            'icon'     => 'fa-regular fa-church',
            'summary'  => 'Welcome first-timers with automated follow-up, protect kids ministry via PIN check-in, and track giving & pledges.',
            'features' => ['First-Timers & Cell Group Assimilation', 'Safe-Kids 4-Digit PIN Check-In', 'Online Giving, Tithes & Pledges'],
        ],
    ];
}

/**
 * Return Q4I core CRM platform capabilities for home and features views.
 *
 * @return array
 */
function perfex_saas_q4i_landing_features()
{
    return [
        [
            'title'       => 'Lead, Deal & Client CRM',
            'description' => 'Capture website inquiries, track visual sales pipelines, send branded estimates, and convert prospects into recurring customers.',
            'active'      => false,
            'icon'        => 'fa-regular fa-users',
        ],
        [
            'slug'        => 'billing-gateways',
            'title'       => 'Paystack, Flutterwave & RexPay Billing',
            'description' => 'Accept NGN and multi-currency payments natively on invoices, deposits, subscriptions, and online giving portals.',
            'active'      => true,
            'icon'        => 'fa-regular fa-credit-card',
        ],
        [
            'title'       => '10 Built-In Industry Suites',
            'description' => 'Turn on hospitality, medical clinics, salons, tech agencies, creator studios, accounting firms, or church tools inside one workspace.',
            'active'      => false,
            'icon'        => 'fa-regular fa-layer-group',
        ],
        [
            'title'       => 'WhatsApp, Mailbox & AI Copilots',
            'description' => 'Respond faster across shared email inboxes, WhatsApp touchpoints, support tickets, and built-in AI assistance.',
            'active'      => false,
            'icon'        => 'fa-regular fa-comments',
        ],
        [
            'title'       => 'HR, Payroll & Inventory Control',
            'description' => 'Run staff attendance, monthly payroll runs, asset registers, and warehouse stock levels synced with client billing.',
            'active'      => false,
            'icon'        => 'fa-regular fa-boxes-stacked',
        ],
        [
            'title'       => 'Dedicated Subdomains & Custom Domains',
            'description' => 'Launch your workspace instantly at yourcompany.q4iltd.com or map your own verified custom business domain.',
            'active'      => false,
            'icon'        => 'fa-regular fa-globe',
        ],
    ];
}

/**
 * Return authentic African multi-industry customer testimonials.
 *
 * @return array
 */
function perfex_saas_q4i_landing_testimonials()
{
    return [
        [
            'quote'  => '"Moving our restaurant floor and cloud kitchen delivery onto Q4I cut order handoff errors and boosted daily table turnover within weeks."',
            'author' => 'Tunde Balogun',
            'role'   => 'Managing Partner, Lagos Bistro Group',
            'brand'  => 'images/testimonial/brand-1.png',
            'avatar' => 'images/testimonial/user-1.png',
        ],
        [
            'quote'  => '"We track outpatient queues, pharmacy prescriptions, and HMO split billing inside one portal instead of juggling three separate spreadsheets."',
            'author' => 'Dr. Amaka Okafor',
            'role'   => 'Medical Director, CareBridge Clinics',
            'brand'  => 'images/testimonial/brand-2.png',
            'avatar' => 'images/testimonial/user-2.png',
        ],
        [
            'quote'  => '"Our web agency uses Q4I\'s domain expiry radar, AES-256 vault, and client UAT portal every single day with zero credential leaks."',
            'author' => 'Chidi Nwachukwu',
            'role'   => 'Principal, NovaStack Digital',
            'brand'  => 'images/testimonial/brand-3.png',
            'avatar' => 'images/testimonial/user-3.png',
        ],
        [
            'quote'  => '"FIRS statutory tax checklists and client PBC document uploads keep our audit team ahead of every monthly VAT and CIT deadline."',
            'author' => 'Femi Adeyemi',
            'role'   => 'Audit Partner, Sterling & Co. Advisory',
            'brand'  => 'images/testimonial/brand-4.png',
            'avatar' => 'images/testimonial/user-4.png',
        ],
        [
            'quote'  => '"Prepaid deposit bookings paid straight through Paystack completely eliminated weekend salon no-shows across all three chairs."',
            'author' => 'Zainab Musa',
            'role'   => 'Founder, Silk & Glow Beauty Bar',
            'brand'  => 'images/testimonial/brand-5.png',
            'avatar' => 'images/testimonial/user-5.png',
        ],
        [
            'quote'  => '"First-timer assimilation workflows, cell group follow-up, and Safe-Kids PIN check-in gave our ministry team clarity every Sunday."',
            'author' => 'Pastor David Eze',
            'role'   => 'Executive Pastor, GracePoint Assembly',
            'brand'  => 'images/testimonial/brand-6.png',
            'avatar' => 'images/testimonial/user-6.png',
        ],
    ];
}

/**
 * Render sharp inline SVG brand badges for Paystack, Flutterwave, and RexPay.
 *
 * @return string
 */
function perfex_saas_q4i_landing_gateway_badges_html()
{
    $paystack = '<span class="q4i-gw-pill" title="Paystack">'
        . '<svg width="86" height="20" viewBox="0 0 112 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Paystack">'
        . '<rect x="1" y="4" width="13" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<rect x="1" y="8.4" width="15" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<rect x="1" y="12.8" width="11" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<rect x="1" y="17.2" width="7" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<text x="21" y="17" fill="#FFFFFF" font-family="Urbanist, Inter, sans-serif" font-size="14" font-weight="700" letter-spacing="-0.02em">Paystack</text>'
        . '</svg></span>';

    $flutterwave = '<span class="q4i-gw-pill" title="Flutterwave">'
        . '<svg width="102" height="20" viewBox="0 0 132 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Flutterwave">'
        . '<path d="M5 18C2.5 14 4.2 7.5 11.5 5C9.5 9.2 10.2 13 13 15.5C9.8 17.5 6.8 18.8 5 18Z" fill="#FB9129"/>'
        . '<path d="M9.5 19C8 14.8 10.6 9.5 17 7.8C14.8 11.5 15 15 17.4 17.2C14.5 19.2 11.2 19.8 9.5 19Z" fill="#00ABAB"/>'
        . '<text x="23" y="17" fill="#FFFFFF" font-family="Urbanist, Inter, sans-serif" font-size="14" font-weight="700" letter-spacing="-0.02em">Flutterwave</text>'
        . '</svg></span>';

    $rexpay = '<span class="q4i-gw-pill" title="RexPay">'
        . '<svg width="82" height="20" viewBox="0 0 108 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="RexPay">'
        . '<rect x="1" y="3" width="18" height="18" rx="5" fill="#10B981"/>'
        . '<path d="M6.2 16.5V7.5H10.5C12.3 7.5 13.4 8.5 13.4 10C13.4 11.2 12.6 12 11.4 12.3L13.7 16.5H11.6L9.5 12.6H8V16.5H6.2ZM8 11H10.2C11 11 11.5 10.6 11.5 10C11.5 9.4 11 9 10.2 9H8V11Z" fill="#050D14"/>'
        . '<text x="24" y="17" fill="#FFFFFF" font-family="Urbanist, Inter, sans-serif" font-size="14" font-weight="700" letter-spacing="-0.02em">RexPay</text>'
        . '</svg></span>';

    return '<div class="q4i-gateway-logos">' . $paystack . $flutterwave . $rexpay . '</div>';
}

/**
 * Return compact reusable SVG checkmark matching SaasLyn pricing & feature lists.
 *
 * @param string $circleFill
 * @return string
 */
function perfex_saas_q4i_landing_check_svg($circleFill = 'none')
{
    $stroke = $circleFill === 'none' ? 'stroke="currentColor"' : 'fill="white"';
    return '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">'
        . '<circle cx="10" cy="10" r="9.5" ' . $stroke . '/>'
        . '<path d="M6.2 10.3L8.8 12.9L13.9 7.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
}

/**
 * Return realistic Q4I CRM Frequently Asked Questions.
 *
 * @return array
 */
function perfex_saas_q4i_landing_faqs()
{
    return [
        [
            'question' => 'How quickly can my team launch a Q4I CRM workspace?',
            'answer'   => 'Sign up with your business name, pick a plan (including our 14-day free trial), choose your primary industry vertical, and your isolated cloud workspace deploys automatically in under 60 seconds.',
        ],
        [
            'question' => 'Which payment gateways are supported out of the box?',
            'answer'   => 'Q4I CRM supports Paystack, Flutterwave (Rave), RexPay, and Stripe for SaaS subscriptions as well as your own client invoices, bookings, and deposits.',
        ],
        [
            'question' => 'Is each business workspace isolated and secure?',
            'answer'   => 'Yes. Every tenant operates inside its own isolated database and file storage boundary under strict role-based staff permissions, encrypted credentials, and regular automated backups.',
        ],
        [
            'question' => 'Can I switch industries or upgrade plans as my business grows?',
            'answer'   => 'Yes. You can start on Starter or SME Growth and upgrade to Agency anytime to unlock multi-branch workspaces (up to 3 instances) and all 10 specialized industry suites without migrating data.',
        ],
        [
            'question' => 'Can I use my own company domain name instead of a subdomain?',
            'answer'   => 'Subdomains are available on every plan, while SME Growth and Agency plans also support mapping your own custom domain directly to your branded CRM portal.',
        ],
        [
            'question' => 'What happens when my 14-day free trial ends?',
            'answer'   => 'Nothing is lost. You simply settle your selected subscription invoice via Paystack, Flutterwave, RexPay, or card transfer to continue uninterrupted.',
        ],
    ];
}

/**
 * Map module slugs to readable display labels.
 *
 * @param string $slug
 * @param array  $registeredModules
 * @return string
 */
function perfex_saas_q4i_landing_module_label($slug, array $registeredModules = [])
{
    $friendly = [
        'exports'                      => 'Data Exports',
        'goals'                        => 'Revenue & KPI Goals',
        'surveys'                      => 'Client Surveys',
        'perfex_dynamic_qr'            => 'Dynamic QR Generator',
        'si_custom_theme'              => 'Custom Portal Branding',
        'whatsapp_chat'                => 'WhatsApp Integration',
        'si_custom_status'             => 'Custom Pipeline Statuses',
        'prchat'                       => 'Internal Team Chat',
        'mailbox'                      => 'Built-In Webmail',
        'hr_payroll'                   => 'HR & Payroll',
        'warehouse'                    => 'Inventory & Warehouse',
        'styleflow'                    => 'Workflow Styling',
        'einvoice'                     => 'E-Invoicing & FIRS Ready',
        'advanced_task_status_manager' => 'Advanced Task Automation',
        'hrm'                          => 'Staff & Leave Management',
        'assetcentral'                 => 'Fixed Asset Tracking',
        'social_analytics'             => 'Social Analytics',
        'spreadsheet_online'           => 'Cloud Spreadsheets',
        'openai'                       => 'AI Writing & Assistant',
        'q4i_restaurant'               => 'Restaurant & Kitchen POS',
        'q4i_lounge'                   => 'Lounge & VIP Tab Suite',
        'q4i_hotel'                    => 'Hotel & Short-Let PMS',
        'q4i_clinic'                   => 'Hospital & Clinic EMR',
        'q4i_physio'                   => 'Physio & Rehab Suite',
        'q4i_beauty'                   => 'Salon, Spa & Beauty POS',
        'q4i_devagency'                => 'Dev & Digital Agency Suite',
        'q4i_creator'                  => 'Creator & Media Studio',
        'q4i_accounting'               => 'Accounting, Tax & Audit',
        'q4i_church'                   => 'Church & Ministry Suite',
    ];

    if (!empty($registeredModules[$slug]['custom_name'])) {
        return $registeredModules[$slug]['custom_name'];
    }
    if (isset($friendly[$slug])) {
        return $friendly[$slug];
    }

    return ucwords(str_replace('_', ' ', (string) $slug));
}

/**
 * Build signup URL preserving selected plan and optional industry code.
 *
 * @param string $packageSlug
 * @param string $industrySlug
 * @return string
 */
function perfex_saas_q4i_landing_register_url($packageSlug = '', $industrySlug = '')
{
    $params = [];
    if ($packageSlug !== '' && function_exists('perfex_saas_route_id_prefix')) {
        $params[perfex_saas_route_id_prefix('plan')] = $packageSlug;
    }
    if ($industrySlug !== '') {
        $params['industry'] = $industrySlug;
    }

    $base = site_url('authentication/register');
    return empty($params) ? $base : ($base . '?' . http_build_query($params));
}

/**
 * Load active public Q4I SaaS packages from DB (or clean starter preview if unseeded).
 *
 * @return array
 */
function perfex_saas_q4i_landing_packages()
{
    $CI = &get_instance();
    if (!isset($CI->perfex_saas_model)) {
        $CI->load->model(PERFEX_SAAS_MODULE_NAME . '/perfex_saas_model');
    }
    if (!isset($CI->currencies_model)) {
        $CI->load->model('currencies_model');
    }

    $currency = function_exists('get_base_currency') ? get_base_currency() : null;
    $registeredModules = method_exists($CI->perfex_saas_model, 'modules')
        ? (array) $CI->perfex_saas_model->modules()
        : [];

    $dbPackages = method_exists($CI->perfex_saas_model, 'packages')
        ? (array) $CI->perfex_saas_model->packages()
        : [];

    $isPreview = false;
    $rawPackages = [];

    foreach ($dbPackages as $pkg) {
        if (!empty($pkg->is_private) || (isset($pkg->status) && (int) $pkg->status === 0)) {
            continue;
        }
        $rawPackages[] = $pkg;
    }

    if (empty($rawPackages) && function_exists('perfex_saas_q4i_starter_package_definitions')) {
        $isPreview = true;
        foreach (perfex_saas_q4i_starter_package_definitions() as $def) {
            $rawPackages[] = json_decode(json_encode($def));
        }
    }

    // Sort lower priority value or lowest price cleanly
    usort($rawPackages, static function ($a, $b) {
        return ((float) ($a->price ?? 0)) <=> ((float) ($b->price ?? 0));
    });

    $formatted = [];
    foreach ($rawPackages as $pkg) {
        $meta = isset($pkg->metadata) ? $pkg->metadata : new stdClass();
        if (is_string($meta)) {
            $meta = json_decode($meta) ?: new stdClass();
        }
        $modules = isset($pkg->modules) ? $pkg->modules : [];
        if (is_string($modules)) {
            $modules = json_decode($modules, true) ?: [];
        }

        $invoiceMeta = $meta->invoice ?? new stdClass();
        $recurring   = (string) ($invoiceMeta->recurring ?? '1');
        $isLifetime  = !empty($meta->is_liftetime_deal);
        if ($isLifetime) {
            $periodLabel = 'lifetime';
        } elseif ($recurring === 'custom') {
            $every = max(1, (int) ($invoiceMeta->repeat_every_custom ?? 1));
            $unit  = (string) ($invoiceMeta->repeat_type_custom ?? 'month');
            $periodLabel = ($every > 1 ? $every . ' ' : '') . $unit . ($every > 1 ? 's' : '');
        } else {
            $months = max(1, (int) $recurring);
            $periodLabel = $months === 12 ? 'year' : ($months > 1 ? $months . ' months' : 'month');
        }

        $priceValue = (float) ($pkg->price ?? 0);
        if (function_exists('app_format_money') && !empty($currency)) {
            $formattedPrice = app_format_money($priceValue, $currency);
        } else {
            $formattedPrice = 'NGN ' . number_format($priceValue, 0);
        }

        $limits = (array) ($meta->limitations ?? []);
        $storageLimit = $meta->storage_limit ?? new stdClass();
        $storageSize  = (int) ($storageLimit->size ?? 0);
        $storageUnit  = (string) ($storageLimit->unit ?? 'MB');
        $maxInstances = max(1, (int) ($meta->max_instance_limit ?? 1));

        $highlights = [];
        if (isset($limits['staff'])) {
            $highlights[] = ((int) $limits['staff'] === -1 ? 'Unlimited' : $limits['staff']) . ' Staff Users';
        }
        if (isset($limits['clients'])) {
            $highlights[] = ((int) $limits['clients'] === -1 ? 'Unlimited' : $limits['clients']) . ' Client Accounts';
        }
        if ($storageSize !== 0) {
            $highlights[] = ($storageSize === -1 ? 'Unlimited' : $storageSize . ' ' . $storageUnit) . ' Cloud Storage';
        }
        $highlights[] = $maxInstances > 1 ? ('Up to ' . $maxInstances . ' Workspaces') : '1 Isolated Workspace';
        $highlights[] = !empty($meta->enable_custom_domain) ? 'Custom Domain + Subdomain' : 'Branded Subdomain Included';

        $cleanModules = array_values(array_filter(array_map(static function ($slug) {
            return trim((string) $slug);
        }, is_array($modules) ? $modules : [])));

        $moduleNames = [];
        foreach (array_slice($cleanModules, 0, 5) as $modSlug) {
            $label = trim((string) perfex_saas_q4i_landing_module_label($modSlug, $registeredModules));
            if ($label !== '') {
                $moduleNames[] = $label;
            }
        }
        $extraModuleCount = max(0, count($cleanModules) - count($moduleNames));
        if ($extraModuleCount > 0) {
            $moduleNames[] = '+' . $extraModuleCount . ' Additional Modules & Suites';
        }

        $trialDays = (int) ($pkg->trial_period ?? 0);
        $ctaLabel  = $trialDays > 0 ? ('Start ' . $trialDays . '-Day Free Trial') : 'Get Started';

        $formatted[] = [
            'name'        => (string) ($pkg->name ?? ''),
            'slug'        => (string) ($pkg->slug ?? ''),
            'description' => strip_tags((string) ($pkg->description ?? '')),
            'price'       => $formattedPrice,
            'period'      => $periodLabel,
            'trial_days'  => $trialDays,
            'is_default'  => !empty($pkg->is_default),
            'featured'    => ($pkg->slug ?? '') === 'sme-growth' || (!empty($pkg->is_default) && count($rawPackages) > 1),
            'highlights'  => array_values(array_filter(array_merge($highlights, $moduleNames), static function ($line) {
                return trim((string) $line) !== '';
            })),
            'cta_label'   => $ctaLabel,
            'cta_url'     => perfex_saas_q4i_landing_register_url($isPreview ? '' : (string) ($pkg->slug ?? '')),
            'is_preview'  => $isPreview,
        ];
    }

    return $formatted;
}
