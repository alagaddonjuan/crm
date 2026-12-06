<?php

defined('BASEPATH') or exit('No direct script access allowed');

if ($is_tenant) {
    return;
}

require_once __DIR__ . '/../helpers/perfex_saas_landing_helper.php';

// Capture ?industry=<slug> from landing page links cleanly across auth redirects
if (isset($CI) && isset($CI->input) && isset($CI->session)) {
    $industryParam = trim((string) $CI->input->get('industry', true));
    if ($industryParam !== '' && preg_match('/^[a-z0-9_]{2,40}$/i', $industryParam)) {
        $CI->session->set_userdata('q4i_preferred_vertical', strtolower($industryParam));
    }

    $postedIndustry = trim((string) $CI->input->post('q4i_preferred_vertical', true));
    if ($postedIndustry !== '' && preg_match('/^[a-z0-9_]{2,40}$/i', $postedIndustry)) {
        $CI->session->set_userdata('q4i_preferred_vertical', strtolower($postedIndustry));
    }
}

// Save chosen vertical onto newly registered client metadata
hooks()->add_action('after_client_created', 'perfex_saas_q4i_save_preferred_vertical_on_signup', 20);
function perfex_saas_q4i_save_preferred_vertical_on_signup($payload)
{
    $clientId = is_array($payload) ? (int) ($payload['id'] ?? 0) : (int) $payload;
    if ($clientId <= 0) {
        return;
    }

    $CI = &get_instance();
    $vertical = trim((string) $CI->input->post('q4i_preferred_vertical', true));
    if ($vertical === '' && isset($CI->session)) {
        $vertical = (string) $CI->session->userdata('q4i_preferred_vertical');
    }

    if ($vertical !== '' && preg_match('/^[a-z0-9_]{2,40}$/i', $vertical)) {
        perfex_saas_get_or_save_client_metadata($clientId, ['preferred_vertical' => strtolower($vertical)]);
    }
}

// Apply dark Q4I Auth skin and matching top links on Master Portal login/register/password pages
hooks()->add_action('app_customers_head', function () {
    $CI = &get_instance();
    if (!isset($CI->router) || $CI->router->fetch_class() !== 'authentication') {
        return;
    }

    $cssUrl = perfex_saas_q4i_landing_asset('css/q4i-auth.css') . '?v=1';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . PHP_EOL;
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . PHP_EOL;
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Urbanist:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap">' . PHP_EOL;
    echo '<link rel="stylesheet" href="' . $cssUrl . '">' . PHP_EOL;
    echo '<script>document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("q4i-auth-skin");});</script>' . PHP_EOL;
});

hooks()->add_action('customers_init', function () {
    $CI = &get_instance();
    if (!is_client_logged_in() && isset($CI->router) && $CI->router->fetch_class() === 'authentication') {
        $navItems = [
            'q4i_home'       => ['name' => 'Home',       'href' => site_url('/'),           'position' => 1],
            'q4i_features'   => ['name' => 'Features',   'href' => site_url('features'),    'position' => 2],
            'q4i_industries' => ['name' => 'Industries', 'href' => site_url('industries'),  'position' => 3],
            'q4i_pricing'    => ['name' => 'Pricing',    'href' => site_url('pricing'),     'position' => 4],
            'q4i_contact'    => ['name' => 'Contact',    'href' => site_url('contact'),     'position' => 5],
        ];
        foreach ($navItems as $slug => $item) {
            add_theme_menu_item($slug, $item);
        }
    }
});
