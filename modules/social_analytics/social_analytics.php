<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Advanced Social Media Analytics
Module URI: https://q4iltd.com
Description: Comprehensive social media analytics, reporting, and dashboard for Perfex CRM across Facebook, Instagram, TikTok, X, and YouTube.
Version: 1.0.0
Requires at least: 2.3.*
Author: Michael Alaga
Author URI: https://q4iltd.com
*/

define('SOCIAL_ANALYTICS_MODULE_NAME', 'social_analytics');

// Safe fallback for character limiter
if (!function_exists('character_limiter')) {
    function character_limiter($str, $n = 500, $end_char = '&#8230;')
    {
        if (mb_strlen($str) <= $n) {
            return $str;
        }
        return mb_substr($str, 0, $n) . $end_char;
    }
}

// Register activation hook
register_activation_hook(SOCIAL_ANALYTICS_MODULE_NAME, 'social_analytics_activation_hook');

function social_analytics_activation_hook()
{
    $CI = &get_instance();
    require_once(__DIR__ . '/install.php');
}

// Register language files
register_language_files(SOCIAL_ANALYTICS_MODULE_NAME, [SOCIAL_ANALYTICS_MODULE_NAME]);

// Register staff permissions
hooks()->add_action('admin_init', 'social_analytics_init_permissions');

function social_analytics_init_permissions()
{
    $capabilities = [];
    $capabilities['capabilities'] = [
        'view'     => _l('permission_view') . ' (' . _l('permission_global') . ')',
        'view_own' => _l('permission_view_own'),
        'create'   => _l('permission_create'),
        'edit'     => _l('permission_edit'),
        'delete'   => _l('permission_delete'),
        'import'   => _l('sa_permission_import'),
        'sync'     => _l('sa_permission_sync'),
    ];
    register_staff_capabilities('social_analytics', $capabilities, _l('social_analytics'));
}

// Register admin sidebar menus
hooks()->add_action('admin_init', 'social_analytics_init_menu_items');

function social_analytics_init_menu_items()
{
    $CI = &get_instance();

    if (has_permission('social_analytics', '', 'view') || has_permission('social_analytics', '', 'view_own')) {
        // Parent sidebar menu item
        $CI->app_menu->add_sidebar_menu_item('social-analytics', [
            'slug'     => 'social-analytics',
            'name'     => _l('sa_menu_title'),
            'icon'     => 'fa fa-line-chart',
            'position' => 30,
        ]);

        // 1. Overview Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-overview',
            'name'     => _l('sa_menu_overview'),
            'href'     => admin_url('social_analytics/overview'),
            'position' => 5,
        ]);

        // 1b. Post Creator & Auto-Poster
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-publisher',
            'name'     => 'Create & Auto-Post',
            'href'     => admin_url('social_analytics/publisher'),
            'position' => 6,
        ]);

        // 1c. Ad Campaigns Manager
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-ads',
            'name'     => 'Ad Campaigns Manager',
            'href'     => admin_url('social_analytics/ads'),
            'position' => 7,
        ]);

        // 1d. How to Use Guide
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-guide',
            'name'     => 'How to Use Guide',
            'href'     => admin_url('social_analytics/guide'),
            'position' => 8,
        ]);

        // 2. Facebook Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-facebook',
            'name'     => _l('sa_menu_facebook'),
            'href'     => admin_url('social_analytics/platform/facebook'),
            'position' => 10,
        ]);

        // 3. Instagram Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-instagram',
            'name'     => _l('sa_menu_instagram'),
            'href'     => admin_url('social_analytics/platform/instagram'),
            'position' => 15,
        ]);

        // 4. TikTok Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-tiktok',
            'name'     => _l('sa_menu_tiktok'),
            'href'     => admin_url('social_analytics/platform/tiktok'),
            'position' => 20,
        ]);

        // 5. X Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-x',
            'name'     => _l('sa_menu_x'),
            'href'     => admin_url('social_analytics/platform/x'),
            'position' => 25,
        ]);

        // 6. YouTube Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-youtube',
            'name'     => _l('sa_menu_youtube'),
            'href'     => admin_url('social_analytics/platform/youtube'),
            'position' => 30,
        ]);

        // 7. LinkedIn Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-linkedin',
            'name'     => _l('sa_menu_linkedin'),
            'href'     => admin_url('social_analytics/platform/linkedin'),
            'position' => 32,
        ]);

        // 8. Threads Analytics
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-threads',
            'name'     => _l('sa_menu_threads'),
            'href'     => admin_url('social_analytics/platform/threads'),
            'position' => 34,
        ]);

        // 9. Workspaces Management
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-workspaces',
            'name'     => _l('sa_menu_workspaces'),
            'href'     => admin_url('social_analytics/workspaces'),
            'position' => 35,
        ]);

        // 8. Social Accounts
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-accounts',
            'name'     => _l('sa_menu_accounts'),
            'href'     => admin_url('social_analytics/accounts'),
            'position' => 40,
        ]);

        // 9. Raw Data Management
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-raw-data',
            'name'     => _l('sa_menu_raw_data'),
            'href'     => admin_url('social_analytics/raw_data'),
            'position' => 45,
        ]);

        // 10. Settings
        $CI->app_menu->add_sidebar_children_item('social-analytics', [
            'slug'     => 'social-analytics-settings',
            'name'     => _l('sa_menu_settings'),
            'href'     => admin_url('social_analytics/settings'),
            'position' => 50,
        ]);
    }
}

// Register Client Portal navigation menu item
hooks()->add_action('clients_init', 'social_analytics_clients_init_menu');

function social_analytics_clients_init_menu()
{
    if (is_client_logged_in()) {
        $CI = &get_instance();
        $clientId = get_client_user_id();

        if ($CI->db->table_exists(db_prefix() . 'sa_workspaces')) {
            $hasActiveWorkspace = $CI->db->where('client_id', $clientId)
                                         ->where('status', 'active')
                                         ->count_all_results(db_prefix() . 'sa_workspaces') > 0;

            if ($hasActiveWorkspace) {
                add_theme_menu_item('social_analytics', [
                    'name'     => _l('sa_client_portal_title'),
                    'href'     => site_url('social_analytics/client'),
                    'position' => 15,
                    'icon'     => 'fa fa-line-chart',
                ]);
            }
        }
    }
}

// Register background cron task for automatic API syncing & token watchdog
hooks()->add_action('after_cron_run', 'social_analytics_cron_hook');

function social_analytics_cron_hook()
{
    $CI = &get_instance();
    if ($CI->db->table_exists(db_prefix() . 'sa_accounts')) {
        $CI->load->model('social_analytics/sa_cron_model');
        $CI->sa_cron_model->run();
    }
}

if (!function_exists('sa_platform_svg')) {
    /**
     * Render crisp inline SVG brand icons that work regardless of Font Awesome version.
     *
     * @param string $platform
     * @param int    $size
     * @param string $extra_class
     * @return string
     */
    function sa_platform_svg($platform, $size = 18, $extra_class = '')
    {
        $p = strtolower(trim((string)$platform));
        $s = (int)$size;
        $cls = trim('sa-svg-icon sa-svg-' . $p . ' ' . $extra_class);

        switch ($p) {
            case 'facebook':
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/></svg>';
            case 'instagram':
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>';
            case 'threads':
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.59 12c.025 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32l-1.757-1.182C8.089 6.666 9.812 5.958 11.79 5.958h.039c2.99.019 4.922 1.882 5.217 4.991.299.131.592.28.875.447 1.378.81 2.341 1.925 2.86 3.314.663 1.775.505 4.417-1.568 6.447-1.843 1.805-4.104 2.624-7.027 2.643zm-1.17-6.854c.064 1.163 1.24 1.376 1.946 1.338.878-.047 1.707-.372 2.275-1.08.431-.538.727-1.275.878-2.189-.83-.197-1.718-.282-2.616-.231-1.766.102-2.55.907-2.483 2.162z"/></svg>';
            case 'tiktok':
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/></svg>';
            case 'x':
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>';
            case 'youtube':
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>';
            case 'linkedin':
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>';
            default:
                return '<svg class="' . $cls . '" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>';
        }
    }
}

if (!function_exists('sa_platform_badge')) {
    /**
     * Render a high-contrast platform pill badge with inline SVG brand icon.
     *
     * @param string $platform
     * @param bool   $show_label
     * @param int    $icon_size
     * @return string
     */
    function sa_platform_badge($platform, $show_label = true, $icon_size = 13)
    {
        $p = strtolower(trim((string)$platform));
        $labels = [
            'facebook'  => 'Facebook',
            'instagram' => 'Instagram',
            'threads'   => 'Threads',
            'tiktok'    => 'TikTok',
            'x'         => 'X (Twitter)',
            'youtube'   => 'YouTube',
            'linkedin'  => 'LinkedIn',
        ];
        $label = $labels[$p] ?? ucfirst($p);
        $svg = sa_platform_svg($p, $icon_size);
        $text = $show_label ? '<span class="sa-pill-label">' . html_escape($label) . '</span>' : '';

        return '<span class="sa-platform-pill sa-pill-' . html_escape($p) . '">' . $svg . $text . '</span>';
    }
}

