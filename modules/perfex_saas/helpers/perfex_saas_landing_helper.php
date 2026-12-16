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
    if ($companyName === '' || stripos($companyName, 'perfex') !== false || stripos($companyName, 'q4i') !== false) {
        $companyName = 'Q4I CRM';
    }

    $legalName = 'Q4I Limited';
    $vatNumber = 'VAT Number: 31592617';
    $phone     = '+234 904 022 5843';

    $email = trim((string) get_option('smtp_email'));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = 'support@q4iltd.com';
    }

    $offices = [
        [
            'label' => 'Nigeria Offices (Lagos)',
            'lines' => [
                '10, Dolo Oyekan Street, Lekki 1, Lagos.',
                '215/219 Ikorodu Road, Obanikoro, Lagos',
            ],
        ],
        [
            'label' => 'US Office',
            'lines' => [
                '800 Ingleside Avenue, Suite C2, Catonsville MD 21228',
            ],
        ],
    ];
    $address = '10, Dolo Oyekan Street, Lekki 1, Lagos. | 215/219 Ikorodu Road, Obanikoro, Lagos | 800 Ingleside Avenue, Suite C2, Catonsville MD 21228';

    $uploadedLogo = trim((string) get_option('company_logo'));
    $hasUploaded  = ($uploadedLogo !== '' && is_file(FCPATH . 'uploads/company/' . $uploadedLogo));
    $logoUrl = $hasUploaded
        ? base_url('uploads/company/' . $uploadedLogo)
        : perfex_saas_q4i_landing_asset('images/q4i-logo.svg');
    $loaderLogoUrl = $hasUploaded
        ? $logoUrl
        : perfex_saas_q4i_landing_asset('images/q4i-icon.png');

    $favicon = trim((string) get_option('favicon'));
    $faviconUrl = ($favicon !== '' && is_file(FCPATH . 'uploads/company/' . $favicon))
        ? base_url('uploads/company/' . $favicon)
        : perfex_saas_q4i_landing_asset('images/favicon.png');

    $socials = [
        ['label' => 'Facebook',  'icon' => 'fa-brands fa-facebook-f',  'url' => 'https://www.facebook.com/share/17V6EsfSdJ/'],
        ['label' => 'Instagram', 'icon' => 'fa-brands fa-instagram',   'url' => 'https://www.instagram.com/q4international?igsh=MXh1N3BneXZiODhlMQ=='],
        ['label' => 'Threads',   'icon' => 'fa-brands fa-threads',     'url' => 'https://www.threads.com/@q4international'],
        ['label' => 'TikTok',    'icon' => 'fa-brands fa-tiktok',      'url' => 'https://www.tiktok.com/@q4ilimited?_r=1&_t=ZS-9C1DRntt3cS'],
        ['label' => 'LinkedIn',  'icon' => 'fa-brands fa-linkedin-in', 'url' => 'https://www.linkedin.com/company/q4iltd'],
    ];

    $customOgImage = function_exists('get_option') ? trim((string) get_option('q4i_seo_og_image')) : '';
    $previewImage  = $customOgImage !== ''
        ? $customOgImage
        : perfex_saas_q4i_landing_asset('images/q4i-og-share.png');

    return [
        'brand_name'     => $companyName,
        'legal_name'     => $legalName,
        'vat_number'     => $vatNumber,
        'tagline'        => 'All-in-One Cloud CRM & Business Operations for Modern Enterprises',
        'phone'          => $phone,
        'phone_href'     => 'tel:' . preg_replace('/[^0-9+]/', '', $phone),
        'email'          => $email,
        'offices'        => $offices,
        'address'        => $address,
        'office_hours'   => 'Mon - Fri, 08:30 AM - 05:30 PM WAT',
        'socials'        => $socials,
        'logo_url'       => $logoUrl,
        'loader_logo_url'=> $loaderLogoUrl,
        'fallback_logo'  => perfex_saas_q4i_landing_asset('images/q4i-logo.svg'),
        'icon_url'       => perfex_saas_q4i_landing_asset('images/q4i-icon.png'),
        'favicon_url'    => $faviconUrl,
        'preview_image'  => $previewImage,
        'preview_width'  => 1200,
        'preview_height' => 630,
        'website'        => rtrim(site_url(), '/'),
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
            'badge'    => 'Food & Multi-Branch ERP',
            'name'     => 'Restaurants, Cloud Kitchens & QSR',
            'icon'     => 'fa-regular fa-utensils',
            'summary'  => 'Run offline-ready PWA POS, Strong Room blind receiving, butcher yield tracking, zero-trust petty cash & 1-click night audit GL.',
            'features' => ['Offline PWA POS, KDS & QR Dining', 'Strong Room, Yield & Waybill Stock', 'Zero-Trust Petty Cash, Night Audit & AI'],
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
            'badge'    => 'IFRS GL & Tax Audit',
            'name'     => 'Accounting, Tax & Audit Firms',
            'icon'     => 'fa-regular fa-calculator',
            'summary'  => 'Run multi-client IFRS general ledgers, AI receipt OCR, 3-way bank reconciliation, 2026 NTA tax computation & client PBC portals.',
            'features' => ['IFRS Double-Entry GL & Excel/OCR', '2026 NTA Tax Engine & TCC Vault', 'Credit Packs, Audit Binder & Portal'],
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
            'description' => 'Activate multi-branch Restaurant ERP, IFRS Accounting & Tax, clinics, salons, hotels, agencies, creator studios, or churches inside one workspace.',
            'active'      => false,
            'icon'        => 'fa-regular fa-layer-group',
        ],
        [
            'title'       => 'WhatsApp, Mailbox & Hybrid AI Copilots',
            'description' => 'Accelerate work with AI Receipt OCR, Mailbox drafting & Executive Copilots powered by your own API key (BYOK) or prepaid AI credits.',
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
 * Return CRM customer cards & vertical showcase slides for the testimonial carousel.
 * Slides 1-3 highlight real Q4I CRM customers (Modern Lottery, Johnson Gibbs, Cygeis);
 * Slides 4-6 showcase core industry suites so Swiper 11 loop mode always has >= 4 slides.
 *
 * @return array
 */
function perfex_saas_q4i_landing_testimonials()
{
    return [
        [
            'company'     => 'Modern Lottery',
            'brand_logo'  => 'images/customers/modern-lottery.png',
            'monogram'    => 'ML',
            'accent'      => '#0EA960',
            'sector'      => 'Enterprise CRM Customer',
            'sector_icon' => 'fa-regular fa-building',
            'quote'       => 'Powering centralized customer operations, partner communications, and team workflow tracking inside one unified Q4I CRM portal.',
            'author'      => 'Modern Lottery',
            'role'        => 'Enterprise CRM Customer',
            'brand'       => 'images/customers/modern-lottery.png',
            'avatar'      => 'images/testimonial/user-1.png',
        ],
        [
            'company'     => 'Johnson Gibbs',
            'brand_logo'  => '',
            'monogram'    => 'JG',
            'accent'      => '#1D4ED8',
            'sector'      => 'Enterprise CRM Customer',
            'sector_icon' => 'fa-regular fa-building',
            'quote'       => 'Streamlining client engagement, matter tracking, invoicing, and multi-team collaboration inside a dedicated Q4I CRM workspace.',
            'author'      => 'Johnson Gibbs',
            'role'        => 'Enterprise CRM Customer',
            'brand'       => 'images/testimonial/brand-2.png',
            'avatar'      => 'images/testimonial/user-2.png',
        ],
        [
            'company'     => 'Cygeis',
            'brand_logo'  => '',
            'monogram'    => 'CG',
            'accent'      => '#4642FC',
            'sector'      => 'Enterprise CRM Customer',
            'sector_icon' => 'fa-regular fa-building',
            'quote'       => 'Unifying client account management, automated billing workflows, and service delivery oversight on Q4I CRM.',
            'author'      => 'Cygeis',
            'role'        => 'Enterprise CRM Customer',
            'brand'       => 'images/testimonial/brand-3.png',
            'avatar'      => 'images/testimonial/user-3.png',
        ],
        [
            'sector'      => 'Hospitality & QSR',
            'sector_icon' => 'fa-regular fa-utensils',
            'quote'       => 'Run multi-branch offline PWA POS, kitchen display screens (KDS), Strong Room yield tracking, petty cash controls, and 1-click night audit GL.',
            'author'      => 'Q4I Restaurant ERP',
            'role'        => 'Built-In Hospitality & Multi-Branch Suite',
            'brand'       => 'images/testimonial/brand-4.png',
            'avatar'      => 'images/testimonial/user-4.png',
        ],
        [
            'sector'      => 'Accounting, Tax & Audit',
            'sector_icon' => 'fa-regular fa-calculator',
            'quote'       => 'Manage multi-client IFRS general ledgers, AI receipt OCR, 3-way bank reconciliation, 2026 NTA tax computation, and client PBC document vaults.',
            'author'      => 'Q4I Accounting Suite',
            'role'        => 'Built-In IFRS GL & Audit Practice Engine',
            'brand'       => 'images/testimonial/brand-5.png',
            'avatar'      => 'images/testimonial/user-5.png',
        ],
        [
            'sector'      => 'Healthcare, Salons & Agencies',
            'sector_icon' => 'fa-regular fa-layer-group',
            'quote'       => 'Coordinate outpatient EMR queues, Paystack/Flutterwave/RexPay deposits, domain expiry radar, and AI copilots from one isolated cloud tenant.',
            'author'      => 'Q4I Vertical Suites',
            'role'        => 'Clinics, Salons, Agencies & Ministries',
            'brand'       => 'images/testimonial/brand-6.png',
            'avatar'      => 'images/testimonial/user-6.png',
        ],
    ];
}

/**
 * Render sharp brand badges for Paystack, Flutterwave, and RexPay using official logos.
 *
 * @return string
 */
function perfex_saas_q4i_landing_gateway_badges_html()
{
    $paystack = '<span class="q4i-gw-pill" title="Paystack">'
        . '<svg width="88" height="20" viewBox="0 0 116 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Paystack">'
        . '<rect x="1" y="4" width="13" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<rect x="1" y="8.4" width="15" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<rect x="1" y="12.8" width="11" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<rect x="1" y="17.2" width="7" height="2.6" rx="1.3" fill="#00C3F7"/>'
        . '<text x="21" y="17" fill="#011B33" font-family="Urbanist, Inter, sans-serif" font-size="14.5" font-weight="800" letter-spacing="-0.02em">paystack</text>'
        . '</svg></span>';

    $flutterwaveUrl = html_escape(perfex_saas_q4i_landing_asset('images/gateways/flutterwave-logo.png'));
    $flutterwave = '<span class="q4i-gw-pill q4i-gw-fw" title="Flutterwave" aria-label="Flutterwave">'
        . '<img src="' . $flutterwaveUrl . '" alt="Flutterwave" />'
        . '<span>Flutterwave</span>'
        . '</span>';

    $rexpayUrl = html_escape(perfex_saas_q4i_landing_asset('images/gateways/rexpay-logo.png'));
    $rexpay = '<span class="q4i-gw-pill q4i-gw-rexpay" title="RexPay" aria-label="RexPay">'
        . '<img src="' . $rexpayUrl . '" alt="RexPay" />'
        . '</span>';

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
            'answer'   => 'Yes. You can start on Starter or SME Growth and upgrade to Agency anytime to unlock multi-branch workspaces (up to 3 instances) and all 10 specialized industry suites—including Multi-Branch Restaurant ERP and IFRS Accounting & Tax—without migrating data.',
        ],
        [
            'question' => 'What makes the Multi-Branch Restaurant ERP and Accounting suites different?',
            'answer'   => 'The Restaurant ERP ships with offline-ready PWA POS, Kitchen Display (KDS), Strong Room blind receiving, butcher yield tracking, zero-trust petty cash, and 1-click night audit GL posting. Our Accounting suite adds multi-client IFRS general ledgers, AI receipt OCR, 3-way bank reconciliation, 2026 NTA tax computation, audit binders, and a client PBC portal.',
        ],
        [
            'question' => 'How do AI features, receipt OCR, and token billing work?',
            'answer'   => 'Tenants can bring their own Gemini/OpenAI API key (BYOK) for zero-markup AI execution across Receipt OCR, Mailbox Drafting, and Executive Copilots, or purchase prepaid Q4I AI credit packs directly from their workspace.',
        ],
        [
            'question' => 'Can I use my own company domain name instead of a subdomain?',
            'answer'   => 'Subdomains (e.g. yourcompany.q4iltd.com) are included on every plan, while SME Growth, Agency, and Enterprise plans also support mapping your own custom business domain directly to your branded CRM portal.',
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
            'description' => trim(html_entity_decode(strip_tags((string) ($pkg->description ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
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

    // Ensure at most one plan card renders as the featured ("Most Popular") plan
    $featuredIndex = null;
    foreach ($formatted as $idx => $item) {
        if (($item['slug'] ?? '') === 'sme-growth') {
            $featuredIndex = $idx;
            break;
        }
    }
    if ($featuredIndex === null) {
        foreach ($formatted as $idx => $item) {
            if (!empty($item['is_default']) && count($formatted) > 1) {
                $featuredIndex = $idx;
                break;
            }
        }
    }
    foreach ($formatted as $idx => &$item) {
        $item['featured'] = ($featuredIndex !== null && $idx === $featuredIndex);
    }
    unset($item);

    return $formatted;
}

/**
 * Resolve page-specific SEO metadata (title, description, canonical, robots, OG, Twitter).
 *
 * @param string $pageKey
 * @param array  $brand
 * @param array  $context
 * @return array
 */
function perfex_saas_q4i_landing_seo($pageKey, array $brand, array $context = [])
{
    $brandName   = $brand['brand_name'] ?? 'Q4I CRM';
    $legalName   = $brand['legal_name'] ?? 'Q4I Limited';
    $customSite  = function_exists('get_option') ? trim((string) get_option('q4i_seo_site_title')) : '';
    $customDesc  = function_exists('get_option') ? trim((string) get_option('q4i_seo_default_description')) : '';
    $customKw    = function_exists('get_option') ? trim((string) get_option('q4i_seo_default_keywords')) : '';
    $googleVerif = function_exists('get_option') ? trim((string) get_option('q4i_seo_google_verification')) : '';
    $bingVerif   = function_exists('get_option') ? trim((string) get_option('q4i_seo_bing_verification')) : '';

    $homeTitle = $customSite !== ''
        ? $customSite
        : ($brandName . ' — Cloud CRM, Paystack Billing & 10 Industry Suites | ' . $legalName);

    $homeDesc = $customDesc !== ''
        ? $customDesc
        : 'All-in-one cloud CRM & multi-industry SaaS platform by ' . $legalName . '. Accept Paystack, Flutterwave & RexPay payments, run offline Restaurant ERP POS, IFRS Accounting & 2026 NTA Tax, AI OCR, HR payroll & 10 specialized suites. Start a 14-day free trial.';

    $baseKeywords = $customKw !== ''
        ? $customKw
        : 'Q4I CRM, cloud CRM Nigeria, multi-industry CRM SaaS, Paystack billing CRM, Flutterwave invoicing, RexPay CRM, offline restaurant POS ERP, IFRS accounting software Nigeria, 2026 NTA tax calculator, hotel PMS Nigeria, clinic EMR SaaS, HR payroll CRM';

    $indexRobots   = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
    $noindexRobots = 'noindex, nofollow';

    $pages = [
        'home' => [
            'title'       => $homeTitle,
            'description' => $homeDesc,
            'keywords'    => $baseKeywords,
            'canonical'   => site_url('/'),
            'robots'      => $indexRobots,
        ],
        'features' => [
            'title'       => 'Platform Features — Sales CRM, Billing, Offline POS, IFRS GL & AI | ' . $brandName,
            'description' => 'Explore ' . $brandName . ' capabilities: sales & deal pipelines, Paystack, Flutterwave & RexPay invoicing, multi-branch Restaurant ERP & Offline PWA POS, IFRS Accounting & 2026 NTA Tax, Hybrid BYOK/Prepaid AI Copilots, HR payroll & custom domains.',
            'keywords'    => 'CRM features, automated invoicing Nigeria, Paystack Flutterwave RexPay CRM, offline PWA POS, IFRS general ledger CRM, hybrid BYOK AI credits, HR payroll inventory CRM, ' . $baseKeywords,
            'canonical'   => site_url('features'),
            'robots'      => $indexRobots,
        ],
        'industries' => [
            'title'       => '10 Industry CRM Suites — Restaurant ERP, IFRS Accounting, Clinics & More | ' . $brandName,
            'description' => 'Launch vertical suites for multi-branch restaurants (Offline POS, Strong Room, Yield & Night Audit), accounting & audit firms (IFRS GL, AI OCR, 2026 NTA Tax & PBC portal), lounges, hotels, clinics & EMR, salons, agencies, creators, and churches.',
            'keywords'    => 'multi-branch restaurant ERP Nigeria, offline PWA POS CRM, IFRS accounting practice CRM, 2026 NTA tax audit software, hotel PMS CRM, hospital EMR software Nigeria, salon booking CRM, web agency CRM, church administration software',
            'canonical'   => site_url('industries'),
            'robots'      => $indexRobots,
        ],
        'pricing' => [
            'title'       => 'SaaS Pricing Plans — Starter, SME Growth & Agency (14-Day Trial) | ' . $brandName,
            'description' => 'Transparent CRM pricing built for growing Nigerian and global teams. Start a 14-day free trial on Starter, SME Growth, or Agency with NGN & multi-currency Paystack, Flutterwave & RexPay billing.',
            'keywords'    => 'CRM pricing Nigeria, Naira SaaS CRM plans, SME CRM pricing, 14 day free trial CRM, ' . $baseKeywords,
            'canonical'   => site_url('pricing'),
            'robots'      => $indexRobots,
        ],
        'about' => [
            'title'       => 'About ' . $legalName . ' — Multi-Sector Cloud CRM (Lagos & Maryland) | ' . $brandName,
            'description' => 'Built by ' . $legalName . ' with offices in Lagos, Nigeria (Lekki Phase 1 & Obanikoro) and Catonsville, Maryland USA to unify client CRM, billing, payroll, and industry workflows.',
            'keywords'    => 'Q4I Limited, Q4I International CRM, SaaS software Lagos Nigeria, CRM company Maryland USA',
            'canonical'   => site_url('about'),
            'robots'      => $indexRobots,
        ],
        'faq' => [
            'title'       => 'Frequently Asked Questions — Trials, Payments & Custom Domains | ' . $brandName,
            'description' => 'Get answers on launching an isolated ' . $brandName . ' workspace, Paystack/Flutterwave/RexPay billing, custom domains, data security, and plan upgrades.',
            'keywords'    => 'Q4I CRM FAQ, CRM free trial FAQ, Paystack Flutterwave SaaS billing, custom domain CRM',
            'canonical'   => site_url('faq'),
            'robots'      => $indexRobots,
        ],
        'guide' => [
            'title'       => 'CRM User Guide & Complete Documentation — Every Module & Workflow | ' . $brandName,
            'description' => 'Comprehensive step-by-step documentation for ' . $brandName . ': setup, Paystack/Flutterwave/RexPay billing, Mailbox & WhatsApp, Social Publishing, HR Payroll, IFRS Accounting & 2026 NTA Tax, Multi-Branch Restaurant Offline POS, and self-service troubleshooting.',
            'keywords'    => 'Q4I CRM user guide, Q4I CRM documentation, IFRS accounting tutorial, restaurant POS manual, Paystack CRM setup, TikTok OAuth CRM guide',
            'canonical'   => site_url('guide'),
            'robots'      => $indexRobots,
        ],
        'contact' => [
            'title'       => 'Contact Sales & Onboarding (Nigeria & US Offices) | ' . $brandName,
            'description' => 'Reach ' . $legalName . ' in Lagos (Lekki 1 & Obanikoro) or Catonsville MD USA for enterprise CRM onboarding, industry suite demos, or support.',
            'keywords'    => 'contact Q4I CRM, Q4I Limited Lagos address, Q4I Limited Maryland office, CRM onboarding support',
            'canonical'   => site_url('contact'),
            'robots'      => $indexRobots,
        ],
        'terms' => [
            'title'       => 'Terms of Service — ' . $brandName . ' | ' . $legalName,
            'description' => 'Terms of Service governing public subscriptions, workspace hosting, billing, connected social accounts (including TikTok), and acceptable use on ' . $brandName . ' operated by ' . $legalName . '.',
            'keywords'    => 'Q4I CRM terms of service, Q4I Limited terms and conditions, TikTok integration terms',
            'canonical'   => site_url('terms-of-service'),
            'robots'      => 'index, follow',
        ],
        'privacy' => [
            'title'       => 'Privacy Policy — ' . $brandName . ' | ' . $legalName,
            'description' => 'Learn how ' . $brandName . ' (operated by ' . $legalName . ') collects, isolates, protects, and processes workspace data and customer-authorized TikTok and social API integrations.',
            'keywords'    => 'Q4I CRM privacy policy, NDPR data protection CRM, SaaS tenant isolation privacy, TikTok OAuth privacy',
            'canonical'   => site_url('privacy-policy'),
            'robots'      => 'index, follow',
        ],
        'register' => [
            'title'       => 'Start Your 14-Day Free Trial — Create Workspace | ' . $brandName,
            'description' => 'Create your ' . $brandName . ' account and provision an isolated multi-industry CRM workspace with Paystack, Flutterwave & RexPay billing in under 60 seconds.',
            'keywords'    => 'register Q4I CRM, start CRM free trial, create Q4I workspace',
            'canonical'   => site_url('authentication/register'),
            'robots'      => 'index, follow',
        ],
        'login' => [
            'title'       => 'Client Login | ' . $brandName,
            'description' => 'Sign in to manage your ' . $brandName . ' workspace, subscription billing, and team portal.',
            'keywords'    => '',
            'canonical'   => site_url('authentication/login'),
            'robots'      => $noindexRobots,
        ],
        'forgot_password' => [
            'title'       => 'Reset Password | ' . $brandName,
            'description' => 'Request a password reset link for your ' . $brandName . ' client portal account.',
            'keywords'    => '',
            'canonical'   => site_url('authentication/forgot_password'),
            'robots'      => $noindexRobots,
        ],
        'reset_password' => [
            'title'       => 'Set New Password | ' . $brandName,
            'description' => 'Set a new password for your ' . $brandName . ' client portal account.',
            'keywords'    => '',
            'canonical'   => site_url('authentication/login'),
            'robots'      => $noindexRobots,
        ],
    ];

    $meta = $pages[$pageKey] ?? $pages['home'];
    if (!empty($context['page_title']) && !in_array($pageKey, ['home'], true)) {
        if (isset($pages[$pageKey]['title'])) {
            $meta['title'] = $pages[$pageKey]['title'];
        } else {
            $meta['title'] = trim((string) $context['page_title']) . ' | ' . $brandName;
        }
    }

    return [
        'page_key'            => $pageKey,
        'title'               => $meta['title'],
        'description'         => $meta['description'],
        'keywords'            => $meta['keywords'],
        'canonical'           => $meta['canonical'],
        'robots'              => $meta['robots'],
        'og_type'             => 'website',
        'og_image'            => $brand['preview_image'],
        'og_width'            => (int) ($brand['preview_width'] ?? 1200),
        'og_height'           => (int) ($brand['preview_height'] ?? 630),
        'og_alt'              => $brandName . ' — Multi-Industry Cloud CRM & SaaS Platform',
        'google_verification' => $googleVerif,
        'bing_verification'   => $bingVerif,
        'is_indexable'        => strpos($meta['robots'], 'noindex') === false,
    ];
}

/**
 * Build Schema.org JSON-LD @graph string for search engines and AI discovery.
 *
 * @param string $pageKey
 * @param array  $brand
 * @param array  $seo
 * @param array  $context
 * @return string
 */
function perfex_saas_q4i_landing_schema_json($pageKey, array $brand, array $seo, array $context = [])
{
    if (empty($seo['is_indexable'])) {
        return '';
    }

    $baseUrl  = rtrim(site_url('/'), '/') . '/';
    $orgId    = $baseUrl . '#organization';
    $siteId   = $baseUrl . '#website';
    $appId    = $baseUrl . '#software';
    $sameAs   = array_values(array_filter(array_column($brand['socials'] ?? [], 'url')));

    $locations = [
        [
            '@type'   => 'Place',
            'name'    => 'Q4I Limited — Lekki Phase 1 Office',
            'address' => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => '10, Dolo Oyekan Street, Lekki 1',
                'addressLocality' => 'Lagos',
                'addressRegion'   => 'LA',
                'addressCountry'  => 'NG',
            ],
        ],
        [
            '@type'   => 'Place',
            'name'    => 'Q4I Limited — Obanikoro Office',
            'address' => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => '215/219 Ikorodu Road, Obanikoro, Lagos',
                'addressLocality' => 'Lagos',
                'addressRegion'   => 'LA',
                'addressCountry'  => 'NG',
            ],
        ],
        [
            '@type'   => 'Place',
            'name'    => 'Q4I Limited — US Office',
            'address' => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => '800 Ingleside Avenue, Suite C2',
                'addressLocality' => 'Catonsville',
                'addressRegion'   => 'MD',
                'postalCode'      => '21228',
                'addressCountry'  => 'US',
            ],
        ],
    ];

    $graph = [
        [
            '@type'         => 'Organization',
            '@id'           => $orgId,
            'name'          => $brand['legal_name'],
            'alternateName' => $brand['brand_name'],
            'url'           => $baseUrl,
            'logo'          => [
                '@type' => 'ImageObject',
                'url'   => $brand['logo_url'],
            ],
            'email'         => $brand['email'],
            'telephone'     => $brand['phone'],
            'vatID'         => '31592617',
            'sameAs'        => $sameAs,
            'location'      => $locations,
        ],
        [
            '@type'     => 'WebSite',
            '@id'       => $siteId,
            'name'      => $brand['brand_name'],
            'url'       => $baseUrl,
            'publisher' => ['@id' => $orgId],
            'inLanguage'=> 'en',
        ],
        [
            '@type'       => 'WebPage',
            '@id'         => $seo['canonical'],
            'url'         => $seo['canonical'],
            'name'        => $seo['title'],
            'description' => $seo['description'],
            'isPartOf'    => ['@id' => $siteId],
            'about'       => ['@id' => $orgId],
            'inLanguage'  => 'en',
        ],
    ];

    if (!empty($context['breadcrumb_title'])) {
        $graph[] = [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type'    => 'ListItem',
                    'position' => 1,
                    'name'     => 'Home',
                    'item'     => $baseUrl,
                ],
                [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => (string) $context['breadcrumb_title'],
                    'item'     => $seo['canonical'],
                ],
            ],
        ];
    }

    if (in_array($pageKey, ['home', 'features', 'industries', 'pricing'], true)) {
        $currencyCode = 'NGN';
        if (function_exists('get_base_currency')) {
            $curr = get_base_currency();
            if (!empty($curr->name)) {
                $currencyCode = strtoupper((string) $curr->name);
            }
        }

        $offers = [];
        foreach ((array) ($context['packages'] ?? []) as $pkg) {
            $numericPrice = (float) preg_replace('/[^0-9.]/', '', (string) ($pkg['price'] ?? '0'));
            $offers[] = [
                '@type'         => 'Offer',
                'name'          => (string) ($pkg['name'] ?? ''),
                'description'   => (string) ($pkg['description'] ?? ''),
                'price'         => $numericPrice > 0 ? number_format($numericPrice, 2, '.', '') : '0.00',
                'priceCurrency' => $currencyCode,
                'url'           => (string) ($pkg['cta_url'] ?? site_url('pricing')),
                'availability'  => 'https://schema.org/InStock',
            ];
        }

        $softwareNode = [
            '@type'               => 'SoftwareApplication',
            '@id'                 => $appId,
            'name'                => $brand['brand_name'],
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem'     => 'Web',
            'url'                 => $baseUrl,
            'image'               => $seo['og_image'],
            'description'         => $seo['description'],
            'provider'            => ['@id' => $orgId],
            'featureList'         => [
                'Lead, Deal & Client CRM',
                'Paystack, Flutterwave & RexPay Billing',
                '10 Built-In Industry Suites',
                'Multi-Branch Restaurant ERP & Offline PWA POS',
                'IFRS Accounting, 2026 NTA Tax & AI Receipt OCR',
                'WhatsApp, Shared Mailbox & Hybrid AI Copilots (BYOK & Credits)',
                'HR, Payroll & Inventory Control',
                'Dedicated Subdomains & Custom Domains',
            ],
        ];
        if (!empty($offers)) {
            $softwareNode['offers'] = count($offers) === 1 ? $offers[0] : $offers;
        }
        $graph[] = $softwareNode;
    }

    if (in_array($pageKey, ['home', 'faq'], true) && !empty($context['faqs'])) {
        $faqEntities = [];
        foreach ((array) $context['faqs'] as $faqItem) {
            if (empty($faqItem['question']) || empty($faqItem['answer'])) {
                continue;
            }
            $faqEntities[] = [
                '@type'          => 'Question',
                'name'           => (string) $faqItem['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text'  => (string) $faqItem['answer'],
                ],
            ];
        }
        if (!empty($faqEntities)) {
            $graph[] = [
                '@type'      => 'FAQPage',
                'mainEntity' => $faqEntities,
            ];
        }
    }

    if ($pageKey === 'industries' && !empty($context['industries'])) {
        $industryItems = [];
        foreach (array_values((array) $context['industries']) as $idx => $suite) {
            $industryItems[] = [
                '@type'       => 'ListItem',
                'position'    => $idx + 1,
                'name'        => (string) ($suite['name'] ?? ''),
                'description' => (string) ($suite['summary'] ?? ''),
            ];
        }
        if (!empty($industryItems)) {
            $graph[] = [
                '@type'           => 'ItemList',
                'name'            => 'Q4I CRM 10 Built-In Industry Suites',
                'itemListElement' => $industryItems,
            ];
        }
    }

    $json = json_encode(
        [
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        ],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
    );

    return $json !== false ? $json : '';
}
