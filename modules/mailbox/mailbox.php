<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Decode MIME encoded header text (e.g., =?UTF-8?Q?...?=)
 *
 * @param string $encoded_text
 * @return string
 */
if (!function_exists('decode_mime_header')) {
	function decode_mime_header($encoded_text) {
		if (preg_match('/\=\?UTF\-8\?Q\?(.*?)\?=/i', $encoded_text, $matches)) {
			$decoded = quoted_printable_decode($matches[1]);
			// Replace underscores with spaces
			$decoded = str_replace('_', ' ', $decoded);
			// Convert to UTF-8 if needed
			return mb_convert_encoding($decoded, 'UTF-8', 'auto');
		}
		return $encoded_text; // Return original if no match
	}
}

/*
Module Name: Q4I Email CRM
Module URI: https://q4iltd.com
Description: Integrated webmail and IMAP/SMTP email client for Q4I CRM.
Version: 1.0.0
Requires at least: 3.0
Author: Q4 International Ltd
Author URI: https://q4iltd.com
*/

define('MAILBOX_MODULE', 'mailbox');
define('MAILBOX_MODULE_UPLOAD_FOLDER', module_dir_path(MAILBOX_MODULE, 'uploads'));

// Load Composer autoloader (vendor folder included with module - plug and play)
require_once __DIR__.'/vendor/autoload.php';

/**
 * Fix CSRF setup to wait for jQuery - MUST run in head before any scripts
 * This function MUST be defined BEFORE hooks are registered
 *
 * @return null
 */
function mailbox_fix_csrf_setup()
{
    try {
        if (!function_exists('get_option')) {
            return; // get_option not available yet
        }

        $enabled = get_option('mailbox_enabled');
        if ('1' == $enabled) {
            echo '<script type="text/javascript">
// CRITICAL: Override csrf_jquery_ajax_setup IMMEDIATELY in head
// This must execute before init_tail() outputs scripts that call it
// Store original function if it exists
var originalCsrfSetup = window.csrf_jquery_ajax_setup;

window.csrf_jquery_ajax_setup = function() {
    // Call original Perfex CRM CSRF setup first if it exists
    if (typeof originalCsrfSetup === "function") {
        try {
            originalCsrfSetup();
        } catch(e) {
            console.warn("Original CSRF setup failed:", e);
        }
    }

    function performCsrfSetup() {
        if (typeof jQuery !== "undefined" && typeof jQuery.ajaxSetup !== "undefined") {
            try {
                // Try multiple methods to find CSRF token
                var csrfToken = null;
                var csrfTokenName = "csrf_token_name";

                // Method 1: Meta tag
                var csrfMeta = document.querySelector("meta[name=\"csrf-token\"]");
                if (csrfMeta) {
                    csrfToken = csrfMeta.getAttribute("content");
                }

                // Method 2: Form input
                if (!csrfToken) {
                    var csrfInput = document.querySelector("input[name=\"" + csrfTokenName + "\"]");
                    if (csrfInput) {
                        csrfToken = csrfInput.value;
                    }
                }

                // Method 3: Any input starting with csrf
                if (!csrfToken) {
                    var anyCsrfInput = document.querySelector("input[name^=\"csrf\"]");
                    if (anyCsrfInput) {
                        csrfToken = anyCsrfInput.value;
                        csrfTokenName = anyCsrfInput.name;
                    }
                }

                // Method 4: Check existing ajaxSetup and chain it
                var existingBeforeSend = jQuery.ajaxSetup().beforeSend;

                if (csrfToken) {
                    jQuery.ajaxSetup({
                        beforeSend: function(xhr, settings) {
                            // Call existing beforeSend if it exists (from Perfex CRM)
                            if (typeof existingBeforeSend === "function") {
                                existingBeforeSend.call(this, xhr, settings);
                            }
                            // Add CSRF token header
                            xhr.setRequestHeader("X-CSRF-TOKEN", csrfToken);
                            // Also add to POST data
                            if (settings && settings.data) {
                                if (typeof settings.data === "string") {
                                    settings.data += "&" + csrfTokenName + "=" + encodeURIComponent(csrfToken);
                                } else if (typeof settings.data === "object") {
                                    settings.data[csrfTokenName] = csrfToken;
                                }
                            }
                        }
                    });
                } else if (typeof existingBeforeSend === "function") {
                    // Even if we do not find token, ensure existing setup is preserved
                    jQuery.ajaxSetup({
                        beforeSend: existingBeforeSend
                    });
                }
            } catch(e) {
                console.error("Mailbox CSRF Setup Error:", e);
            }
        }
    }

    if (typeof jQuery !== "undefined" && typeof jQuery.ajaxSetup !== "undefined") {
        performCsrfSetup();
    } else {
        var attempts = 0;
        var maxAttempts = 100;
        function waitForJQuery() {
            attempts++;
            if (typeof jQuery !== "undefined" && typeof jQuery.ajaxSetup !== "undefined") {
                performCsrfSetup();
            } else if (attempts < maxAttempts) {
                setTimeout(waitForJQuery, 100);
            } else {
                console.error("Mailbox: jQuery failed to load after " + (maxAttempts * 100) + "ms");
            }
        }
        setTimeout(waitForJQuery, 50);
    }
};
</script>';
        }
    } catch (Exception $e) {
        // Silently fail - do not break the page if CSRF setup fails
        if (function_exists('log_activity')) {
            log_activity('Mailbox CSRF setup error: ' . $e->getMessage(), null);
        }
    } catch (Error $e) {
        // Silently fail - do not break the page if CSRF setup fails
        if (function_exists('log_activity')) {
            log_activity('Mailbox CSRF setup fatal error: ' . $e->getMessage(), null);
        }
    }
}

hooks()->add_action('after_cron_run', 'scan_email_server');
hooks()->add_action('scan_email_server_cronjob', 'scan_email_server');
hooks()->add_action('after_cron_run', 'send_schedule_emails');
hooks()->add_action('app_admin_head', 'mailbox_fix_csrf_setup');
hooks()->add_action('app_admin_head', 'mailbox_add_head_components');
hooks()->add_action('app_admin_footer', 'mailbox_load_js');
hooks()->add_action('admin_init', 'mailbox_module_init_menu_items');
hooks()->add_filter('migration_tables_to_replace_old_links', 'mailbox_migration_tables_to_replace_old_links');
hooks()->add_action('after_lead_lead_tabs', 'mailbox_after_lead_lead_tabs');
hooks()->add_action('after_lead_tabs_content', 'mailbox_after_lead_tabs_content');
hooks()->add_action('customer_profile_tabs', 'customer_profile_tabs');

/**
 * Injects chat CSS.
 *
 * @return null
 */
function mailbox_add_head_components()
{
    if ('1' == get_option('mailbox_enabled')) {
        $CI = &get_instance();
        echo '<link href="'.base_url('modules/mailbox/assets/css/mailbox_styles.css').'?v='.$CI->app_scripts->core_version().'&t='.time().'"  rel="stylesheet" type="text/css" />';

        // Add bodyclass for settings page if we're on mailbox_settings group
        if ($CI->router->fetch_class() === 'settings' && $CI->input->get('group') === 'mailbox_settings') {
            echo '<script>document.body.classList.add("mailbox", "mailbox-settings");</script>';
        }
    }
}

/**
 * Injects chat Javascript.
 *
 * @return null
 */
function mailbox_load_js()
{
    // Skip inline scripts if we're on standalone pages (rules, etc.)
    // Check multiple ways to detect rules page

    // Method 0: Check if we're in rules context (most aggressive)
    $CI = &get_instance();
    $class = $CI->router->fetch_class();
    $method = $CI->router->fetch_method();
    if ($class === 'mailbox' && ($method === 'rules_index' || $method === 'rules_table')) {
        return;
    }

    // Method 1: Check constant
    if (defined('SKIP_MAILBOX_INLINE_SCRIPTS') && SKIP_MAILBOX_INLINE_SCRIPTS) {
        return;
    }

    // Method 2: Check SERVER variable
    if (isset($_SERVER['__SKIP_MAILBOX_INLINE_SCRIPTS'])) {
        return;
    }

    // Method 3: Check GET parameter
    if (isset($_GET['__skip_mailbox_inline_scripts'])) {
        return;
    }

    // Method 4: Check current URI
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    if (strpos($uri, 'mailbox/rules_') !== false) {
        return;
    }

    if ('1' == get_option('mailbox_enabled')) {

        // CRITICAL: Add immediate script to prevent/prevent wrong table initialization
        // This runs before document.ready to catch any auto-initialization
        echo '<script type="text/javascript">
        (function() {
            // Immediately destroy preview table if it was auto-initialized (should be manual init only)
            if (typeof jQuery !== "undefined" && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(".table-mailbox-preview")) {
                try {
                    jQuery(".table-mailbox-preview").DataTable().clear().destroy(true);
                    jQuery(".table-mailbox-preview").find("tbody").empty();
                } catch(e) {
                    // Ignore errors during cleanup
                }
            }
        })();
        </script>';
        // Inject Q4I corporate branding and current staff details for dynamic template tags & signatures
        $current_staff_id = get_staff_user_id();
        $staff_data = null;
        if ($current_staff_id) {
            $staff_data = $CI->db->select('firstname, lastname, email, phonenumber, mail_signature')
                ->where('staffid', $current_staff_id)
                ->get(db_prefix() . 'staff')
                ->row();
        }
        $default_logo = 'https://crm.q4iltd.com/modules/si_custom_theme/assets/images/q4i_logo_color.png';
        $default_banner = module_dir_url('mailbox', 'assets/images/q4i_services_banner.gif');
        $default_website = get_option('mailbox_q4i_website') ?: 'https://www.q4iltd.com';

        $mailbox_config = [
            'staffId'        => $current_staff_id,
            'staffName'      => $staff_data ? trim($staff_data->firstname . ' ' . $staff_data->lastname) : '',
            'staffEmail'     => $staff_data ? trim($staff_data->email) : '',
            'staffPhone'     => $staff_data ? trim($staff_data->phonenumber) : '',
            'staffSignature' => $staff_data ? (string)$staff_data->mail_signature : '',
            'companyName'    => get_option('mailbox_q4i_company_name') ?: 'Q4I LTD',
            'companyWeb'     => $default_website,
            'companyPhone'   => get_option('mailbox_q4i_office_phone') ?: '+44 (0) 20 8000 0000',
            'companyLogo'    => get_option('mailbox_q4i_company_logo') ?: $default_logo,
            'bannerGif'      => get_option('mailbox_q4i_banner_gif') ?: $default_banner,
            'bannerUrl'      => get_option('mailbox_q4i_banner_url') ?: $default_website,
        ];
        echo '<script type="text/javascript">window.mailboxConfig = ' . json_encode($mailbox_config) . ';</script>';
        echo '<script src="'.module_dir_url('mailbox', 'assets/js/mailbox_js.js').'?v='.$CI->app_scripts->core_version().'&t='.time().'"></script>';
        echo '<script src="'.module_dir_url('mailbox', 'assets/js/mail_actions_click.js').'?v='.$CI->app_scripts->core_version().'&t='.time().'"></script>';
        echo '<script src="'.module_dir_url('mailbox', 'assets/js/mailbox_ai.js').'?v='.$CI->app_scripts->core_version().'"></script>';

        // Add inline mailbox-specific scripts after all Perfex scripts are loaded
        $group = !$CI->input->get('group') ? 'inbox' : $CI->input->get('group');
        echo '<script type="text/javascript">
        "use strict";

        // Wait for jQuery and all Perfex scripts to be fully loaded
        (function() {
            function initMailboxInlineScripts() {
                if (typeof jQuery === "undefined" || typeof $ === "undefined") {
                    setTimeout(initMailboxInlineScripts, 50);
                    return;
                }

                var mailbox_group = "'.$group.'";

                // Cookie functions (don\'t require jQuery)
                function getCookie(name) {
                    var value = "; " + document.cookie;
                    var parts = value.split("; " + name + "=");
                    if (parts.length == 2) return parts.pop().split(";").shift();
                    return null;
                }

                function setCookie(name, value, days) {
                    var date = new Date();
                    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                    var expires = "; expires=" + date.toUTCString();
                    document.cookie = name + "=" + (value || "") + expires + "; path=/";
                }

                var preview_pane_enabled = getCookie("mailbox_preview_pane") == "1";

                // Preview Pane Functions
                window.togglePreviewPane = function() {
                    preview_pane_enabled = !preview_pane_enabled;
                    setCookie("mailbox_preview_pane", preview_pane_enabled ? "1" : "0", 365);

                    if (preview_pane_enabled) {
                        showPreviewPane();
                    } else {
                        hidePreviewPane();
                    }
                };

                window.showPreviewPane = function() {
                    // Debug log removed

                    jQuery("#mailbox_split_view").show();
                    jQuery("#mailbox_full_table").hide();
                    jQuery("#preview_pane_text").text("'.addslashes(_l('mailbox_hide_preview')).'");
                    jQuery("#toggle_preview_pane i").removeClass("fa-columns").addClass("fa-window-close");

                    // Update column 4 label to "Date" for preview pane
                    var column4Item = jQuery(\'#column_visibility_menu a[data-column="4"]\');
                    if (column4Item.length && column4Item.data(\'preview-label\')) {
                        column4Item.find(\'.column-label\').text(column4Item.data(\'preview-label\'));
                    }

                    // Hide columns that don\'t exist in preview pane (5=Assigned Customers, 6=Date or Scheduled At, 7=Date for sent or draft)
                    jQuery(\'#column_visibility_menu a[data-column="5"]\').parent().hide();
                    jQuery(\'#column_visibility_menu a[data-column="6"]\').parent().hide();
                    jQuery(\'#column_visibility_menu a[data-column="7"]\').parent().hide();

                    // Use container-aware selector - search within the split view container
                    var previewTable = jQuery("#mailbox_split_view").find("table.table-mailbox-preview, table[data-last-order-identifier=\"mailbox-preview\"]");
                    if (previewTable.length === 0) {
                        // Fallback: try direct selector
                        previewTable = jQuery(".table-mailbox-preview");
                    }
                    // Debug log removed
                    // Debug log removed

                    if (previewTable.length === 0) {
                        console.error("[Preview Pane] ERROR: Preview table element not found!");
                        // Try to find any table in the split view
                        var anyTable = jQuery("#mailbox_split_view").find("table");
                        // Debug log removed
                        return;
                    }

                    // Check if DataTable already exists on this specific element
                    var tableExists = previewTable.length > 0 && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(previewTable);
                    // Debug log removed

                    if (tableExists) {
                        try {
                            var existingTable = previewTable.DataTable();
                            var currentUrl = existingTable.settings()[0].ajax ? existingTable.settings()[0].ajax.url : null;
                            // Debug log removed

                            var expectedUrl = admin_url + "mailbox/table_preview/'.$group.'";
                            // Debug log removed

                            // If URL matches, just reload the data
                            if (currentUrl && currentUrl.toString().indexOf("table_preview") !== -1) {
                                // Debug log removed
                                existingTable.clear();
                                existingTable.ajax.reload(null, false);
                                return;
                            } else {
                                // Debug log removed
                                existingTable.clear().destroy(false); // Do not remove from DOM
                                // Clear tbody but preserve thead
                                if (previewTable.find("tbody").length) {
                                    previewTable.find("tbody").empty();
                                } else {
                                    previewTable.append("<tbody></tbody>");
                                }
                            }
                        } catch(e) {
                            console.error("[Preview Pane] Error destroying existing table:", e);
                            try {
                                if (jQuery.fn.DataTable.isDataTable(previewTable)) {
                                    previewTable.DataTable().destroy(false); // Do not remove from DOM
                                }
                            } catch(e2) {
                                console.error("[Preview Pane] Error in destroy:", e2);
                            }
                            if (previewTable.find("tbody").length) {
                                previewTable.find("tbody").empty();
                            } else {
                                previewTable.append("<tbody></tbody>");
                            }
                        }
                    } else {
                        // No DataTable exists, just ensure tbody exists and is empty
                        if (!previewTable.find("tbody").length) {
                            previewTable.append("<tbody></tbody>");
                        } else {
                            previewTable.find("tbody").empty();
                        }
                    }

                    // Destroy full table if it exists (but do not remove from DOM)
                    var fullTableForDestroy = jQuery("#mailbox_full_table").find("table.table-mailbox, table[data-last-order-identifier=\"mailbox\"]");
                    if (fullTableForDestroy.length === 0) {
                        fullTableForDestroy = jQuery(".table-mailbox");
                    }
                    if (fullTableForDestroy.length > 0 && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(fullTableForDestroy)) {
                        // Debug log removed
                        fullTableForDestroy.DataTable().clear().destroy(false); // Do not remove from DOM
                    }

                    // Wait a moment, then initialize preview table with correct endpoint
                    setTimeout(function() {
                        // Re-find the table element (might have changed)
                        previewTable = jQuery("#mailbox_split_view").find("table.table-mailbox-preview, table[data-last-order-identifier=\"mailbox-preview\"]");
                        if (previewTable.length === 0) {
                            previewTable = jQuery(".table-mailbox-preview");
                        }

                        // Double-check DataTable is destroyed and tbody is empty
                        if (jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(previewTable)) {
                            previewTable.DataTable().clear().destroy(false);
                            previewTable.find("tbody").empty();
                        }

                        if (previewTable.length > 0) {
                            // Debug log removed
                            var webmailTableNotSortable = [0];
                            // Sort by column 0 (ID) DESC to match PHP sorting - higher ID = newer email
                            // This ensures preview pane shows newest emails first, matching the full table
                            // Build URL with current query parameters (including search_tag)
                            var previewUrl = admin_url + "mailbox/table_preview/'.$group.'";
                            var urlParams = new URLSearchParams(window.location.search);
                            if (urlParams.toString()) {
                                previewUrl += "?" + urlParams.toString();
                            }
                            // Initialize DataTable with pagination enabled
                            initDataTable(previewTable, previewUrl, "undefined", webmailTableNotSortable, "undefined", [0, "desc"]);

                            // Ensure pagination is enabled immediately after initialization
                            setTimeout(function() {
                                if (jQuery.fn.DataTable.isDataTable(previewTable)) {
                                    var dt = previewTable.DataTable();
                                    console.log("[Pagination Debug Preview] Initial state:", {
                                        paging: dt.settings()[0].oInit.paging,
                                        pageLength: dt.settings()[0].oInit.pageLength,
                                        bPaginate: dt.settings()[0].oFeatures.bPaginate,
                                        _iDisplayLength: dt.settings()[0]._iDisplayLength,
                                        pageInfo: dt.page.info()
                                    });

                                    // Force enable pagination with default 10 per page
                                    dt.settings()[0].oInit.paging = true;
                                    dt.settings()[0].oFeatures.bPaginate = true;
                                    // Set default to 10 if not already set by user
                                    if (!dt.settings()[0].oInit.pageLength || dt.settings()[0].oInit.pageLength === 25) {
                                        dt.settings()[0].oInit.pageLength = 10;
                                        dt.settings()[0]._iDisplayLength = 10;
                                        dt.page.len(10);
                                    }
                                    dt.draw();

                                    // Add event handler for length change to ensure server-side redraw
                                    previewTable.off(\'length.dt\').on(\'length.dt\', function(e, settings, len) {
                                        console.log("[Pagination Debug Preview] ===== LENGTH CHANGE EVENT =====");
                                        console.log("[Pagination Debug Preview] New length:", len);
                                        var dtInstance = previewTable.DataTable();
                                        var pageInfoBefore = dtInstance.page.info();
                                        console.log("[Pagination Debug Preview] Page info BEFORE draw:", JSON.stringify(pageInfoBefore, null, 2));
                                        console.log("[Pagination Debug Preview] Current page length:", dtInstance.page.len());
                                        console.log("[Pagination Debug Preview] Settings length:", dtInstance.settings()[0]._iDisplayLength);

                                            // Also listen to the xhr event to see what the server returns
                                            previewTable.off(\'xhr.dt\').on(\'xhr.dt\', function(e, settings, json, xhr) {
                                                console.log("[Pagination Debug Preview] ===== AJAX RESPONSE =====");
                                                if (json === null || json === undefined) {
                                                    console.error("[Pagination Debug Preview] AJAX response is NULL! Check Network tab for error details.");
                                                    console.log("[Pagination Debug Preview] XHR status:", xhr ? xhr.status : "unknown");
                                                    console.log("[Pagination Debug Preview] XHR responseText:", xhr ? xhr.responseText : "unknown");
                                                    return;
                                                }
                                                console.log("[Pagination Debug Preview] Response data:", json);
                                                // DataTables uses aaData property, not data property
                                                var recordsReturned = json[\'aaData\'] ? json[\'aaData\'].length : (json[\'data\'] ? json[\'data\'].length : 0);
                                                console.log("[Pagination Debug Preview] Records returned:", recordsReturned);
                                                console.log("[Pagination Debug Preview] Total records:", json.iTotalRecords);
                                                console.log("[Pagination Debug Preview] Display records:", json.iTotalDisplayRecords);
                                            });

                                            // Also listen for AJAX errors
                                            previewTable.off(\'error.dt\').on(\'error.dt\', function(e, settings, techNote, message) {
                                                console.error("[Pagination Debug Preview] ===== AJAX ERROR =====");
                                                console.error("[Pagination Debug Preview] Error message:", message);
                                                console.error("[Pagination Debug Preview] Technical note:", techNote);
                                            });

                                        dtInstance.draw();

                                        setTimeout(function() {
                                            var pageInfoAfter = dtInstance.page.info();
                                            console.log("[Pagination Debug Preview] Page info AFTER draw:", JSON.stringify(pageInfoAfter, null, 2));
                                            console.log("[Pagination Debug Preview] Visible rows:", previewTable.find(\'tbody tr\').length);
                                        }, 500);
                                    });

                                    console.log("[Pagination Debug Preview] After fix:", dt.page.info());
                                }
                            }, 300);
                        } else {
                            // Debug log removed
                        }
                    }, 100);
                };

                window.hidePreviewPane = function() {
                    // Debug log removed

                    jQuery("#mailbox_split_view").hide();
                    jQuery("#mailbox_full_table").show();
                    jQuery("#preview_pane_text").text("'.addslashes(_l('mailbox_show_preview')).'");
                    jQuery("#toggle_preview_pane i").removeClass("fa-window-close").addClass("fa-columns");
                    jQuery("#preview_content").html("<p class=\"text-muted text-center\">'.addslashes(_l('mailbox_select_email_to_preview')).'</p>");

                    // Update column 4 label back to "Body" for main table
                    var column4Item = jQuery(\'#column_visibility_menu a[data-column="4"]\');
                    if (column4Item.length && column4Item.data(\'main-label\')) {
                        column4Item.find(\'.column-label\').text(column4Item.data(\'main-label\'));
                    }

                    // Show columns that exist in main table (5=Assigned Customers, 6=Date or Scheduled At, 7=Date for sent or draft)
                    jQuery(\'#column_visibility_menu a[data-column="5"]\').parent().show();
                    jQuery(\'#column_visibility_menu a[data-column="6"]\').parent().show();
                    jQuery(\'#column_visibility_menu a[data-column="7"]\').parent().show();

                    // Destroy preview table (but do not remove from DOM)
                    var previewTableForDestroy = jQuery("#mailbox_split_view").find("table.table-mailbox-preview, table[data-last-order-identifier=\"mailbox-preview\"]");
                    if (previewTableForDestroy.length === 0) {
                        previewTableForDestroy = jQuery(".table-mailbox-preview");
                    }
                    if (previewTableForDestroy.length > 0 && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(previewTableForDestroy)) {
                        // Debug log removed
                        try {
                            previewTableForDestroy.DataTable().clear().destroy(false); // Do not remove from DOM
                        } catch(e) {
                            console.error("[Preview Pane] Error destroying preview table:", e);
                        }
                    }

                    // Check if full table already exists - use container-aware selector
                    var fullTable = jQuery("#mailbox_full_table").find("table.table-mailbox, table[data-last-order-identifier=\"mailbox\"]");
                    if (fullTable.length === 0) {
                        // Fallback: try direct selector
                        fullTable = jQuery(".table-mailbox");
                    }
                    var fullTableExists = fullTable.length > 0 && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(fullTable);
                    // Debug log removed
                    // Debug log removed
                    if (fullTable.length === 0) {
                        console.error("[Preview Pane] ERROR: Full table element not found in #mailbox_full_table!");
                        var anyTable = jQuery("#mailbox_full_table").find("table");
                        // Debug log removed
                    }

                    if (fullTableExists) {
                        try {
                            var existingFullTable = fullTable.DataTable();
                            var currentUrl = existingFullTable.settings()[0].ajax ? existingFullTable.settings()[0].ajax.url : null;
                            // Debug log removed

                            var expectedUrl = admin_url + "mailbox/table/'.$group.'";
                            // Debug log removed

                            // If URL matches, just reload
                            if (currentUrl && currentUrl.toString().indexOf("mailbox/table/") !== -1 && currentUrl.toString().indexOf("table_preview") === -1) {
                                // Debug log removed
                                existingFullTable.clear();
                                existingFullTable.ajax.reload(null, false);
                                return;
                            } else {
                                // Debug log removed
                                existingFullTable.clear().destroy(false); // Do not remove from DOM
                                if (fullTable.find("tbody").length) {
                                    fullTable.find("tbody").empty();
                                } else {
                                    fullTable.append("<tbody></tbody>");
                                }
                            }
                        } catch(e) {
                            console.error("[Preview Pane] Error with existing full table:", e);
                            try {
                                if (jQuery.fn.DataTable.isDataTable(fullTable)) {
                                    fullTable.DataTable().destroy(false); // Do not remove from DOM
                                }
                            } catch(e2) {
                                console.error("[Preview Pane] Error destroying full table:", e2);
                            }
                            if (fullTable.find("tbody").length) {
                                fullTable.find("tbody").empty();
                            } else {
                                fullTable.append("<tbody></tbody>");
                            }
                        }
                    }

                    // Wait a bit, then reinitialize full table
                    setTimeout(function() {
                        // Re-find the table element (might have changed)
                        fullTable = jQuery("#mailbox_full_table").find("table.table-mailbox, table[data-last-order-identifier=\"mailbox\"]");
                        if (fullTable.length === 0) {
                            fullTable = jQuery(".table-mailbox");
                        }

                        if (fullTable.length) {
                            // Ensure tbody exists and is empty
                            if (!fullTable.find("tbody").length) {
                                fullTable.append("<tbody></tbody>");
                            } else {
                                fullTable.find("tbody").empty();
                            }

                            // Check if still not initialized
                            if (!jQuery.fn.DataTable.isDataTable(fullTable)) {
                                // Debug log removed
                                var webmailTableNotSortable = [0];
                                // Build URL with current query parameters (including search_tag)
                                var fullTableUrl = admin_url + "mailbox/table/'.$group.'";
                                var urlParams = new URLSearchParams(window.location.search);
                                if (urlParams.toString()) {
                                    fullTableUrl += "?" + urlParams.toString();
                                }
                                // Initialize DataTable with pagination enabled
                                initDataTable(fullTable, fullTableUrl, "undefined", webmailTableNotSortable, "undefined", ['.(in_array($group, ['sent', 'draft', 'scheduled'], true) ? 7 : 6).', "desc"]);

                                // Ensure pagination is enabled immediately after initialization
                                setTimeout(function() {
                                    if (jQuery.fn.DataTable.isDataTable(fullTable)) {
                                        var dt = fullTable.DataTable();
                                        console.log("[Pagination Debug Full] Initial state:", {
                                            paging: dt.settings()[0].oInit.paging,
                                            pageLength: dt.settings()[0].oInit.pageLength,
                                            bPaginate: dt.settings()[0].oFeatures.bPaginate,
                                            _iDisplayLength: dt.settings()[0]._iDisplayLength,
                                            pageInfo: dt.page.info()
                                        });

                                        // Force enable pagination with default 10 per page
                                        dt.settings()[0].oInit.paging = true;
                                        dt.settings()[0].oFeatures.bPaginate = true;
                                        // Set default to 10 if not already set by user
                                        if (!dt.settings()[0].oInit.pageLength || dt.settings()[0].oInit.pageLength === 25) {
                                            dt.settings()[0].oInit.pageLength = 10;
                                            dt.settings()[0]._iDisplayLength = 10;
                                            dt.page.len(10);
                                        }
                                        dt.draw(); // Force server-side redraw

                                        // Add event handler for length change to ensure server-side redraw
                                        fullTable.off(\'length.dt\').on(\'length.dt\', function(e, settings, len) {
                                            console.log("[Pagination Debug Full] ===== LENGTH CHANGE EVENT =====");
                                            console.log("[Pagination Debug Full] New length:", len);
                                            var dtInstance = fullTable.DataTable();
                                            var pageInfoBefore = dtInstance.page.info();
                                            console.log("[Pagination Debug Full] Page info BEFORE draw:", JSON.stringify(pageInfoBefore, null, 2));
                                            console.log("[Pagination Debug Full] Current page length:", dtInstance.page.len());
                                            console.log("[Pagination Debug Full] Settings length:", dtInstance.settings()[0]._iDisplayLength);

                                            // Also listen to the xhr event to see what the server returns
                                            fullTable.off(\'xhr.dt\').on(\'xhr.dt\', function(e, settings, json, xhr) {
                                                console.log("[Pagination Debug Full] ===== AJAX RESPONSE =====");
                                                if (json === null || json === undefined) {
                                                    console.error("[Pagination Debug Full] AJAX response is NULL! Check Network tab for error details.");
                                                    console.log("[Pagination Debug Full] XHR status:", xhr ? xhr.status : "unknown");
                                                    console.log("[Pagination Debug Full] XHR responseText:", xhr ? xhr.responseText : "unknown");
                                                    return;
                                                }
                                                console.log("[Pagination Debug Full] Response data:", json);
                                                // DataTables uses aaData property, not data property
                                                var recordsReturned = json[\'aaData\'] ? json[\'aaData\'].length : (json[\'data\'] ? json[\'data\'].length : 0);
                                                console.log("[Pagination Debug Full] Records returned:", recordsReturned);
                                                console.log("[Pagination Debug Full] Total records:", json.iTotalRecords);
                                                console.log("[Pagination Debug Full] Display records:", json.iTotalDisplayRecords);
                                            });

                                            // Also listen for AJAX errors
                                            fullTable.off(\'error.dt\').on(\'error.dt\', function(e, settings, techNote, message) {
                                                console.error("[Pagination Debug Full] ===== AJAX ERROR =====");
                                                console.error("[Pagination Debug Full] Error message:", message);
                                                console.error("[Pagination Debug Full] Technical note:", techNote);
                                            });

                                            dtInstance.draw();

                                            setTimeout(function() {
                                                var pageInfoAfter = dtInstance.page.info();
                                                console.log("[Pagination Debug Full] Page info AFTER draw:", JSON.stringify(pageInfoAfter, null, 2));
                                                console.log("[Pagination Debug Full] Visible rows:", fullTable.find(\'tbody tr\').length);
                                            }, 500);
                                        });

                                        console.log("[Pagination Debug Full] After fix:", dt.page.info());
                                    }
                                }, 300);
                            } else {
                                // Debug log removed
                            }
                        } else {
                            console.error("[Preview Pane] ERROR: Full table element not found!");
                        }
                    }, 100);
                };

                window.closePreviewPane = function() {
                    togglePreviewPane();
                };

                window.loadEmailPreview = function(email_id) {
                    if (!email_id) {
                        jQuery("#preview_content").html("<p class=\"text-muted text-center\">'.addslashes(_l('mailbox_select_email_to_preview')).'</p>");
                        return;
                    }

                    jQuery("#preview_content").html("<div class=\"text-center\"><i class=\"fa fa-spinner fa-spin fa-2x\"></i><p>'.addslashes(_l('mailbox_loading')).'</p></div>");

                    jQuery.ajax({
                        url: admin_url + "mailbox/preview/" + email_id,
                        type: "GET",
                        dataType: "html",
                        success: function(response) {
                            if (response && response.trim().length > 0) {
                                jQuery("#preview_content").html(response);
                                jQuery("#preview_content").data("email-id", email_id);
                                if (typeof window.mailboxResizeAllEmailFrames === "function") {
                                    window.mailboxResizeAllEmailFrames("#preview_content");
                                }

                                // REMOVED: Old auto-mark code - now handled by the main preview code below

                                // Re-initialize Bootstrap Select for tag dropdown in preview pane
                                // Use longer timeout to ensure DOM is fully ready
                                setTimeout(function() {
                                    // First, try to initialize all selectpickers in preview content using Perfex CRM init function
                                    if (typeof init_selectpicker === "function") {
                                        init_selectpicker();
                                    }

                                    // Try multiple selectors to find the tag select element
                                    var $tagSelect = jQuery("#preview_content").find("select[name^=\'mail_tag_select\'], select.mail-tag-multiple, select[data-id][data-type]");
                                    console.log("Looking for tag select in preview:", $tagSelect.length, "selectpicker available:", typeof jQuery.fn.selectpicker !== "undefined");

                                    if ($tagSelect.length > 0) {
                                        // Ensure selectpicker is available
                                        if (typeof jQuery.fn.selectpicker === "undefined") {
                                            console.error("Bootstrap Select plugin not loaded!");
                                            return;
                                        }

                                        // Remove disabled attribute if present
                                        $tagSelect.prop("disabled", false);

                                        // Destroy existing Bootstrap Select if it exists
                                        try {
                                            if ($tagSelect.hasClass("selectpicker") || $tagSelect.next(".bootstrap-select").length > 0) {
                                                $tagSelect.selectpicker("destroy");
                                            }
                                        } catch(e) {
                                            console.warn("Error destroying Bootstrap Select (may not exist):", e);
                                        }

                                        // Wait a bit for destroy to complete, then initialize
                                        setTimeout(function() {
                                            try {
                                                // Ensure select has selectpicker class
                                                if (!$tagSelect.hasClass("selectpicker")) {
                                                    $tagSelect.addClass("selectpicker");
                                                }

                                                // Remove disabled attribute again before initialization
                                                $tagSelect.prop("disabled", false);

                                                $tagSelect.selectpicker({
                                                    noneSelectedText: "'.addslashes(_l('mailbox_tags')).'",
                                                    actionsBox: true,
                                                    multipleSeparator: ", ",
                                                    selectedTextFormat: "count > 2",
                                                    width: "100%",
                                                    size: false,
                                                    liveSearch: true
                                                });
                                                $tagSelect.selectpicker("refresh");
                                                console.log("Bootstrap Select initialized successfully in preview pane");
                                            } catch(e) {
                                                console.error("Error initializing Bootstrap Select:", e);
                                            }
                                        }, 100);
                                    } else {
                                        console.warn("Tag select not found in preview content");
                                    }

                                    // Re-initialize tooltips in preview content
                                    if (typeof init_btn_with_tooltips === "function") {
                                        init_btn_with_tooltips();
                                    } else if (jQuery.fn.tooltip) {
                                        jQuery("#preview_content [data-toggle=\"tooltip\"]").tooltip();
                                    }

                                    // Re-register tag update handlers for the newly loaded select
                                    // The handlers are already registered on body, but ensure they work
                                    var $previewTagSelect = jQuery("#preview_content").find("select[name^=\'mail_tag_select\'], select[data-id][data-type]");
                                    if ($previewTagSelect.length > 0) {
                                        console.log("Found tag select in preview pane, handlers should work via body delegation");
                                    }
                                }, 500);

                                // Mark email as read when previewed (only if setting is enabled)
                                // Use the global variable set in document ready, default to "0" (disabled) if not set
                                var autoMarkRead = typeof mailbox_auto_mark_read_on_preview !== "undefined" ? mailbox_auto_mark_read_on_preview : "0";
                                if (autoMarkRead === "1" || autoMarkRead === 1) {
                                    // Get CSRF token from meta tag or form
                                    var csrfToken = jQuery("meta[name=\"csrf-token\"]").attr("content");
                                    var csrfTokenName = jQuery("meta[name=\"csrf-token-name\"]").attr("content") || "csrf_token_name";

                                    var postData = {
                                        group: "'.$group.'",
                                        action: "read",
                                        value: 1,
                                        id: email_id,
                                        type: "inbox"
                                    };

                                    // Add CSRF token if available
                                    if (csrfToken) {
                                        postData[csrfTokenName] = csrfToken;
                                    }

                                    jQuery.post(admin_url + "mailbox/update_field", postData).fail(function(xhr) {
                                        if (xhr.status === 419) {
                                            console.warn("CSRF token expired, retrying with fresh token");
                                            // Try to get fresh token and retry
                                            var freshToken = jQuery("meta[name=\"csrf-token\"]").attr("content");
                                            if (freshToken) {
                                                postData[csrfTokenName] = freshToken;
                                                jQuery.post(admin_url + "mailbox/update_field", postData);
                                            }
                                        }
                                    });
                                }

                                // Update table row styling
                                jQuery(".table-mailbox tbody tr").removeClass("selected");
                                jQuery(".table-mailbox tbody tr a[data-email-id=\"" + email_id + "\"]").closest("tr").addClass("selected");
                            } else {
                                jQuery("#preview_content").html("<p class=\"text-danger\">'.addslashes(_l('mailbox_preview_error')).'</p>");
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error("Preview error:", status, error);
                            jQuery("#preview_content").html("<p class=\"text-danger\">'.addslashes(_l('mailbox_preview_error')).'<br><small>" + error + "</small></p>");
                        }
                    });
                };

                // Get settings with defaults for smooth behavior
                ';

        // Get per-staff setting for auto-mark as read (PHP code outside echo)
        $CI = &get_instance();
        $CI->load->model('staff_model');
        $staff_settings = $CI->staff_model->get(get_staff_user_id());
        $auto_mark_read = isset($staff_settings->mailbox_auto_mark_read_on_preview)
            ? $staff_settings->mailbox_auto_mark_read_on_preview
            : get_option('mailbox_auto_mark_read_on_preview');

        echo '
                // Settings from PHP (per-staff with global fallback)
                var auto_mark_read_on_preview = "'.$auto_mark_read.'";
                var keyboard_shortcuts_enabled = '.(get_option('mailbox_keyboard_shortcuts_enabled') ?: '1').';
                var archive_enabled = '.(get_option('mailbox_archive_enabled') ?: '1').';
                var snooze_enabled = '.(get_option('mailbox_snooze_enabled') ?: '1').';

                // Make settings available globally
                window.mailbox_keyboard_shortcuts_enabled = keyboard_shortcuts_enabled;
                window.mailbox_archive_enabled = archive_enabled;
                window.mailbox_snooze_enabled = snooze_enabled;
                window.mailbox_auto_mark_read_on_preview = auto_mark_read_on_preview;

                // Initialize when document is ready
                jQuery(document).ready(function($) {
                    // Position mail-actions-popup dynamically to prevent cutoff
                    function positionMailActionsPopup() {
                        jQuery(document).on(\'mouseenter\', \'.mail-actions-dropdown\', function() {
                            var $dropdown = jQuery(this);
                            var $popup = $dropdown.find(\'.mail-actions-popup\');
                            var $trigger = $dropdown.find(\'.mail-actions-trigger\');

                            if ($popup.length && $trigger.length) {
                                // Use setTimeout to allow CSS hover to show popup first
                                setTimeout(function() {
                                    var triggerOffset = $trigger.offset();
                                    var triggerHeight = $trigger.outerHeight();
                                    var popupHeight = $popup.outerHeight() || 100;
                                    var windowHeight = jQuery(window).height();
                                    var scrollTop = jQuery(window).scrollTop();

                                    // Calculate if popup would be cut off at bottom
                                    var spaceBelow = windowHeight - (triggerOffset.top - scrollTop + triggerHeight);
                                    var spaceAbove = triggerOffset.top - scrollTop;

                                    // If not enough space below but enough space above, show above
                                    if (spaceBelow < popupHeight + 10 && spaceAbove > popupHeight + 10) {
                                        $popup.addClass(\'show-above\');
                                    } else {
                                        $popup.removeClass(\'show-above\');
                                    }
                                }, 50);
                            }
                        });
                    }

                    positionMailActionsPopup();
                    // Initialize preview pane state (default: disabled)
                    var default_preview_pane = '.(get_option('mailbox_default_preview_pane') ?: '0').';

                    // CRITICAL: Prevent auto-initialization of preview table
                    // Destroy it immediately if it was auto-initialized (should be manual init only)
                    if (jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(".table-mailbox-preview")) {
                        jQuery(".table-mailbox-preview").DataTable().clear().destroy(true);
                        jQuery(".table-mailbox-preview").find("tbody").empty();
                    }

                    init_btn_with_tooltips();
                    init_tabs_scrollable();
                    var webmailTableNotSortable = [0];

                    // Prevent auto-initialization of preview table (it is hidden initially)
                    // Only initialize the table that should be visible
                    // Debug log removed

                    if (preview_pane_enabled || (preview_pane_enabled === null && default_preview_pane == "1")) {
                        // Preview pane enabled - show it and initialize preview table
                        // Debug log removed
                        setTimeout(function() {
                            showPreviewPane();
                        }, 150);
                    } else {
                        // Preview pane disabled - initialize full table
                        // Debug log removed
                        setTimeout(function() {
                            var fullTable = jQuery(".table-mailbox");
                            // Debug log removed
                            if (fullTable.length && !jQuery.fn.DataTable.isDataTable(".table-mailbox")) {
                                // Debug log removed
                                // Build URL with current query parameters (including search_tag)
                                var tableUrl = admin_url + "mailbox/table/'.$group.'";
                                var urlParams = new URLSearchParams(window.location.search);
                                if (urlParams.toString()) {
                                    tableUrl += "?" + urlParams.toString();
                                }
                                // Initialize DataTable with pagination enabled
                                var tableElement = jQuery(".table-mailbox");

                                // First, try to initialize with initDataTable
                                initDataTable(tableElement, tableUrl, "undefined", webmailTableNotSortable, "undefined", ['.(in_array($group, ['sent', 'draft', 'scheduled'], true) ? 7 : 6).', "desc"]);

                                // Then immediately check and fix pagination
                                setTimeout(function() {
                                    if (jQuery.fn.DataTable.isDataTable(tableElement)) {
                                        var dt = tableElement.DataTable();
                                        // Debug log removed

                                        // Force enable pagination with default 10 per page
                                        dt.settings()[0].oInit.paging = true;
                                        dt.settings()[0].oFeatures.bPaginate = true;
                                        // Set default to 10 if not already set by user
                                        if (!dt.settings()[0].oInit.pageLength || dt.settings()[0].oInit.pageLength === 25) {
                                            dt.settings()[0].oInit.pageLength = 10;
                                            dt.settings()[0]._iDisplayLength = 10;
                                            dt.page.len(10);
                                        }

                                        // Add event handler for length change to ensure server-side redraw
                                        tableElement.off(\'length.dt\').on(\'length.dt\', function(e, settings, len) {
                                            // Debug log removed
                                            // Debug log removed
                                            var dtInstance = tableElement.DataTable();
                                            var pageInfoBefore = dtInstance.page.info();
                                            // Debug log removed
                                            // Debug log removed
                                            // Debug log removed

                                            // Also listen to the xhr event to see what the server returns
                                            tableElement.off(\'xhr.dt\').on(\'xhr.dt\', function(e, settings, json, xhr) {
                                                // Debug log removed
                                                if (json === null || json === undefined) {
                                                    console.error("[Pagination Debug] AJAX response is NULL! Check Network tab for error details.");
                                                    // Debug log removed
                                                    // Debug log removed
                                                    return;
                                                }
                                                // Debug log removed
                                                // DataTables uses aaData property, not data property
                                                var recordsReturned = json[\'aaData\'] ? json[\'aaData\'].length : (json[\'data\'] ? json[\'data\'].length : 0);
                                                // Debug log removed
                                                // Debug log removed
                                                // Debug log removed
                                            });

                                            // Also listen for AJAX errors
                                            tableElement.off(\'error.dt\').on(\'error.dt\', function(e, settings, techNote, message) {
                                                console.error("[Pagination Debug] ===== AJAX ERROR =====");
                                                console.error("[Pagination Debug] Error message:", message);
                                                console.error("[Pagination Debug] Technical note:", techNote);
                                            });

                                            dtInstance.draw();

                                            setTimeout(function() {
                                                var pageInfoAfter = dtInstance.page.info();
                                                // Debug log removed
                                                // Debug log removed
                                            }, 500);
                                        });

                                        // Force server-side redraw (draw() without false triggers server request)
                                        dt.draw();

                                        // Debug log removed

                                        // Double-check after a short delay and force server-side redraw
                                        setTimeout(function() {
                                            var pageInfo = dt.page.info();
                                            // Debug log removed
                                            // Debug log removed

                                            if (pageInfo.pages <= 1 && pageInfo.recordsTotal > 10) {
                                                console.warn("[Pagination Debug] Pagination still not working! Records:", pageInfo.recordsTotal, "Pages:", pageInfo.pages);
                                                // Debug log removed

                                                // Check if server-side processing is enabled
                                                if (!dt.settings()[0].oFeatures.bServerSide) {
                                                    console.error("[Pagination Debug] Server-side processing is DISABLED! This is the problem.");
                                                    // Debug log removed

                                                    // Try to enable server-side processing
                                                    dt.settings()[0].oFeatures.bServerSide = true;
                                                    dt.settings()[0].oInit.serverSide = true;
                                                    dt.draw();
                                                } else {
                                                    // Debug log removed
                                                    // Don\'t override user\'s page length selection
                                                    // dt.page.len(10);
                                                    dt.draw();
                                                }

                                                // Check again after server response
                                                setTimeout(function() {
                                                    var newPageInfo = dt.page.info();
                                                    // Debug log removed
                                                    if (newPageInfo.pages <= 1 && newPageInfo.recordsTotal > 10) {
                                                        console.error("[Pagination Debug] Server-side pagination may not be working correctly.");
                                                        // Debug log removed
                                                    }
                                                }, 1000);
                                            }
                                        }, 500);
                                    } else {
                                        console.error("[Pagination Debug] DataTable not initialized!");
                                    }
                                }, 300);
                            } else {
                                // Debug log removed
                            }
                        }, 150);
                    }

                    appValidateForm($("#mailbox-config-form"), {
                        email: "required",
                        mail_password: "required",
                    });

                    // Advanced Search Functions
                    window.applyAdvancedSearch = function() {
                        var params = {};

                        if (jQuery(\'#search_from\').val()) {
                            params.search_from = jQuery(\'#search_from\').val();
                        }
                        if (jQuery(\'#search_subject\').val()) {
                            params.search_subject = jQuery(\'#search_subject\').val();
                        }
                        if (jQuery(\'#search_body\').val()) {
                            params.search_body = jQuery(\'#search_body\').val();
                        }
                        if (jQuery(\'#search_tag\').val()) {
                            params.search_tag = jQuery(\'#search_tag\').val();
                        }
                        if (jQuery(\'#search_date_from\').val()) {
                            params.search_date_from = jQuery(\'#search_date_from\').val();
                        }
                        if (jQuery(\'#search_date_to\').val()) {
                            params.search_date_to = jQuery(\'#search_date_to\').val();
                        }
                        if (jQuery(\'#search_has_attachment\').val() !== \'\') {
                            params.search_has_attachment = jQuery(\'#search_has_attachment\').val();
                        }
                        if (jQuery(\'#search_read\').val() !== \'\') {
                            params.search_read = jQuery(\'#search_read\').val();
                        }

                        // Build URL with search parameters
                        var isPreviewPane = jQuery("#mailbox_split_view").is(":visible");
                        var baseUrl = isPreviewPane ?
                            (admin_url + \'mailbox/table_preview/\' + (\'inbox\' == \''.$group.'\' ? \'inbox\' : \''.$group.'\')) :
                            (admin_url + \'mailbox/table/\' + (\'inbox\' == \''.$group.'\' ? \'inbox\' : \''.$group.'\'));
                        var queryParams = [];

                        for (var key in params) {
                            if (params.hasOwnProperty(key) && params[key] !== \'\') {
                                queryParams.push(key + \'=\' + encodeURIComponent(params[key]));
                            }
                        }

                        var searchUrl = baseUrl;
                        if (queryParams.length > 0) {
                            searchUrl += \'?\' + queryParams.join(\'&\');
                        }

                        // Reload active table (full or preview) with search parameters
                        var activeTable = isPreviewPane ?
                            jQuery(".table-mailbox-preview") : jQuery(".table-mailbox");

                        if (activeTable.length > 0 && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(activeTable)) {
                            var table = activeTable.DataTable();
                            table.ajax.url(searchUrl).load();
                        } else {
                            // If table not initialized yet, redirect with parameters
                            window.location.href = searchUrl;
                        }

                        return false; // Prevent form submission
                    };

                    window.clearAdvancedSearch = function() {
                        jQuery(\'#advanced_search_form\')[0].reset();
                        if (jQuery.fn.selectpicker) {
                            jQuery(\'.selectpicker\').selectpicker(\'refresh\');
                        }

                        // Reload active table without search parameters
                        var isPreviewPane = jQuery("#mailbox_split_view").is(":visible");
                        var activeTable = isPreviewPane ?
                            jQuery(".table-mailbox-preview") : jQuery(".table-mailbox");

                        if (activeTable.length > 0 && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(activeTable)) {
                            var table = activeTable.DataTable();
                            var baseUrl = isPreviewPane ?
                                (admin_url + \'mailbox/table_preview/\' + (\'inbox\' == \''.$group.'\' ? \'inbox\' : \''.$group.'\')) :
                                (admin_url + \'mailbox/table/\' + (\'inbox\' == \''.$group.'\' ? \'inbox\' : \''.$group.'\'));
                            table.ajax.url(baseUrl).load();
                        } else {
                            var currentUrl = window.location.href.split(\'?\')[0];
                            window.location.href = currentUrl;
                        }
                    };

                    window.toggleAdvancedSearch = function() {
                        var panel = jQuery(\'#advanced_search_panel\');
                        var chevron = jQuery(\'#advanced_search_chevron\');

                        if (panel.is(\':visible\')) {
                            panel.slideUp(300);
                            chevron.removeClass(\'fa-chevron-up\').addClass(\'fa-chevron-down\');
                        } else {
                            panel.slideDown(300);
                            chevron.removeClass(\'fa-chevron-down\').addClass(\'fa-chevron-up\');
                        }
                    };

                    // Column Visibility Toggle Functionality
                    (function() {
                        function getStorageKey() {
                            var isPreview = jQuery("#mailbox_split_view").is(":visible");
                            return \'mailbox_col_vis_v2_\' + (isPreview ? \'prev_\' : \'full_\') + \'' . $group . '\';
                        }

                        // Initialize column visibility from localStorage
                        function initializeColumnVisibility() {
                            // Check both main table and preview pane table
                            var table = jQuery(".table-mailbox:visible").first();
                            if (!table.length) {
                                table = jQuery(".table-mailbox-preview:visible").first();
                            }
                            if (!table.length || !jQuery.fn.DataTable.isDataTable(table)) {
                                setTimeout(initializeColumnVisibility, 100);
                                return;
                            }

                            // Purge legacy v1 storage keys that caused column hiding
                            try {
                                localStorage.removeItem(\'mailbox_column_visibility_\' + \'' . $group . '\');
                                localStorage.removeItem(\'mailbox_column_visibility_inbox\');
                            } catch(e) {}

                            var dt = table.DataTable();
                            var storageKey = getStorageKey();
                            var savedVisibility = localStorage.getItem(storageKey);
                            var columnVisibility = {};

                            if (savedVisibility) {
                                try {
                                    columnVisibility = JSON.parse(savedVisibility);
                                } catch(e) {
                                    console.warn("Error parsing column visibility:", e);
                                }
                            }

                            var columnCount = dt.columns().count();

                            // Sanity check: if saved visibility hides almost all columns, discard it to avoid blank tables
                            if (savedVisibility && typeof columnVisibility === \'object\') {
                                var visibleCount = 0;
                                for (var k = 1; k < columnCount; k++) {
                                    if (columnVisibility[k] !== false) {
                                        visibleCount++;
                                    }
                                }
                                if (visibleCount <= 1) {
                                    columnVisibility = {};
                                    try { localStorage.removeItem(storageKey); } catch(e) {}
                                }
                            }

                            // Default: all columns visible
                            for (var i = 0; i < columnCount; i++) {
                                var isVisible = true;
                                if (typeof columnVisibility[i] !== "undefined") {
                                    isVisible = (columnVisibility[i] === true);
                                }
                                dt.column(i).visible(isVisible);
                                updateColumnVisibilityIcon(i, isVisible);
                            }
                        }

                        // Update icon in dropdown menu
                        function updateColumnVisibilityIcon(columnIndex, isVisible) {
                            var menuItem = jQuery(\'#column_visibility_menu a[data-column="\' + columnIndex + \'"]\');
                            if (menuItem.length) {
                                var icon = menuItem.find(\'i\');
                                if (isVisible) {
                                    icon.removeClass(\'fa-square\').addClass(\'fa-check\');
                                } else {
                                    icon.removeClass(\'fa-check\').addClass(\'fa-square\');
                                }
                            }
                        }

                        // Toggle column visibility
                        function toggleColumnVisibility(columnIndex) {
                            if (columnIndex === 0) {
                                return;
                            }

                            var table = jQuery(".table-mailbox:visible").first();
                            if (!table.length) {
                                table = jQuery(".table-mailbox-preview:visible").first();
                            }
                            if (!table.length || !jQuery.fn.DataTable.isDataTable(table)) {
                                return;
                            }

                            var dt = table.DataTable();
                            var isVisible = dt.column(columnIndex).visible();
                            dt.column(columnIndex).visible(!isVisible);

                            updateColumnVisibilityIcon(columnIndex, !isVisible);

                            var storageKey = getStorageKey();
                            var savedVisibility = localStorage.getItem(storageKey);
                            var columnVisibility = {};
                            if (savedVisibility) {
                                try {
                                    columnVisibility = JSON.parse(savedVisibility);
                                } catch(e) {
                                    console.warn("Error parsing column visibility:", e);
                                }
                            }
                            columnVisibility[columnIndex] = !isVisible;
                            localStorage.setItem(storageKey, JSON.stringify(columnVisibility));
                        }

                        // Show all columns
                        function showAllColumns() {
                            var table = jQuery(".table-mailbox:visible").first();
                            if (!table.length) {
                                table = jQuery(".table-mailbox-preview:visible").first();
                            }
                            if (!table.length || !jQuery.fn.DataTable.isDataTable(table)) {
                                return;
                            }

                            var dt = table.DataTable();
                            var columnCount = dt.columns().count();
                            var columnVisibility = {};

                            for (var i = 0; i < columnCount; i++) {
                                dt.column(i).visible(true);
                                updateColumnVisibilityIcon(i, true);
                                columnVisibility[i] = true;
                            }

                            localStorage.setItem(getStorageKey(), JSON.stringify(columnVisibility));
                        }

                        // Reset columns to default
                        function resetColumns() {
                            try {
                                localStorage.removeItem(getStorageKey());
                            } catch(e) {}
                            showAllColumns();
                        }

                        // Hide all columns except checkbox, subject, and date
                        function hideAllColumns() {
                            var table = jQuery(".table-mailbox:visible").first();
                            if (!table.length) {
                                table = jQuery(".table-mailbox-preview:visible").first();
                            }
                            if (!table.length || !jQuery.fn.DataTable.isDataTable(table)) {
                                return;
                            }

                            var dt = table.DataTable();
                            var columnCount = dt.columns().count();
                            var columnVisibility = {};

                            for (var i = 0; i < columnCount; i++) {
                                var keepVisible = (i === 0 || i === 3 || i === (columnCount - 1));
                                dt.column(i).visible(keepVisible);
                                updateColumnVisibilityIcon(i, keepVisible);
                                columnVisibility[i] = keepVisible;
                            }

                            localStorage.setItem(getStorageKey(), JSON.stringify(columnVisibility));
                        }

                        // Event handlers
                        jQuery(document).ready(function() {
                            // Column toggle handlers
                            jQuery(document).on(\'click\', \'#column_visibility_menu a[data-column]\', function(e) {
                                e.preventDefault();
                                var columnIndex = parseInt(jQuery(this).data(\'column\'));
                                toggleColumnVisibility(columnIndex);
                            });

                            // Show all columns
                            jQuery(document).on(\'click\', \'#show_all_columns\', function(e) {
                                e.preventDefault();
                                showAllColumns();
                            });

                            // Reset columns
                            jQuery(document).on(\'click\', \'#reset_columns\', function(e) {
                                e.preventDefault();
                                resetColumns();
                            });

                            // Hide all columns
                            jQuery(document).on(\'click\', \'#hide_all_columns\', function(e) {
                                e.preventDefault();
                                hideAllColumns();
                            });

                            // Initialize after table is loaded
                            setTimeout(initializeColumnVisibility, 300);

                            // Also initialize when DataTable is drawn (both main and preview tables)
                            jQuery(document).on(\'draw.dt\', \'.table-mailbox, .table-mailbox-preview\', function() {
                                initializeColumnVisibility();
                            });
                        });
                    })();

                    // Density Toggle Functionality (Comfortable, Cozy, Compact)
                    (function() {
                        var densityStorageKey = \'mailbox_density\';
                        var currentDensity = localStorage.getItem(densityStorageKey) || \'comfortable\';

                        // Apply density
                        function applyDensity(density) {
                            var $body = jQuery("body");
                            var $mailbox = jQuery("#mailbox");
                            var $tables = jQuery(".table-mailbox, .table-mailbox-preview");

                            // Remove all density classes
                            $body.removeClass("mailbox-density-comfortable mailbox-density-cozy mailbox-density-compact");
                            $mailbox.removeClass("mailbox-density-comfortable mailbox-density-cozy mailbox-density-compact");
                            $tables.removeClass("mailbox-density-comfortable mailbox-density-cozy mailbox-density-compact");

                            // Add selected density class
                            $body.addClass("mailbox-density-" + density);
                            $mailbox.addClass("mailbox-density-" + density);
                            $tables.addClass("mailbox-density-" + density);

                            // Update dropdown display
                            jQuery("#density_display_text").text(jQuery("#density_" + density).text().trim());

                            // Update checkmarks in dropdown
                            jQuery("#density_menu a").each(function() {
                                var $item = jQuery(this);
                                var $icon = $item.find("i.fa");
                                if ($item.data("density") === density) {
                                    $icon.removeClass("fa").addClass("fa fa-check");
                                } else {
                                    $icon.removeClass("fa-check");
                                }
                            });

                            // Save to localStorage
                            localStorage.setItem(densityStorageKey, density);
                        }

                        // Initialize density on page load
                        jQuery(document).ready(function() {
                            applyDensity(currentDensity);

                            // Handle density selection
                            jQuery(document).on(\'click\', \'#density_menu a[data-density]\', function(e) {
                                e.preventDefault();
                                var density = jQuery(this).data("density");
                                applyDensity(density);
                            });
                        });
                    })();

                    $("body").on("change", ".mail-tag", function (event, state) {
                        let mail_id = $(this).data("id");
                        let mail_type = $(this).data("type");
                        let tag_id = $(this).find("option:selected").data("id");
                        if (typeof tag_id === "undefined") {
                            tag_id = 0;
                        }
                        $.ajax({
                            url: admin_url + "mailbox/update_mail_tag/" + mail_id + "/" + tag_id + "/" + mail_type
                        }).done(function(response) {
                            response = JSON.parse(response);
                            if (response.success) {
                                alert_float("success", response.message);
                            }
                        }).fail(function(error) {
                            alert_float("danger", JSON.parse(error.responseText));
                        });
                    });

                    // Handle multiple tags change (for Bootstrap Select dropdown)
                    // Use a debounce function to prevent multiple rapid calls
                    var tagUpdateTimeout = null;
                    function updateMailTags($select) {
                        // Clear any pending updates
                        if (tagUpdateTimeout) {
                            clearTimeout(tagUpdateTimeout);
                        }

                        // Get selected tags - ensure it\'s always an array
                        var selected_tags = $select.val();
                        if (!selected_tags) {
                            selected_tags = [];
                        } else if (!Array.isArray(selected_tags)) {
                            selected_tags = [selected_tags];
                        }

                        // Try multiple ways to get data attributes
                        // First try direct data attributes on select element (using attr() to get actual HTML attributes)
                        var mail_id = $select.attr("data-id");
                        var type = $select.attr("data-type");

                        console.log("Initial data extraction:", {mail_id: mail_id, type: type, select_name: $select.attr("name")});

                        // If data attributes not found on select, try to get from the Bootstrap Select wrapper
                        if (!mail_id || !type) {
                            var $wrapper = $select.closest(\'.bootstrap-select\');
                            if ($wrapper.length > 0) {
                                var wrapper_id = $wrapper.attr("data-id");
                                var wrapper_type = $wrapper.attr("data-type");
                                console.log("Checking wrapper:", {wrapper_id: wrapper_id, wrapper_type: wrapper_type});
                                if (!mail_id && wrapper_id) {
                                    mail_id = wrapper_id;
                                    // Also copy back to select element for future use
                                    $select.attr("data-id", wrapper_id);
                                }
                                if (!type && wrapper_type) {
                                    type = wrapper_type;
                                    // Also copy back to select element for future use
                                    $select.attr("data-type", wrapper_type);
                                }
                            }
                        }

                        // Try to get from select name attribute as last resort (format: mail_tag_select_123 or mail_tag_select_preview_123)
                        if (!mail_id && $select.attr("name")) {
                            var nameMatch = $select.attr("name").match(/mail_tag_select[^_]*_(\d+)/);
                            if (nameMatch && nameMatch[1]) {
                                mail_id = nameMatch[1];
                                console.log("Extracted mail_id from name:", mail_id);
                            }
                        }

                        // If type is still missing, try to infer from URL or context
                        if (!type) {
                            var currentUrl = window.location.href;
                            if (currentUrl.indexOf(\'/mailbox/inbox/\') !== -1 || currentUrl.indexOf(\'/inbox/\') !== -1) {
                                type = \'inbox\';
                                console.log("Inferred type from URL: inbox");
                            } else if (currentUrl.indexOf(\'/mailbox/outbox/\') !== -1 || currentUrl.indexOf(\'/outbox/\') !== -1) {
                                type = \'outbox\';
                                console.log("Inferred type from URL: outbox");
                            } else {
                                type = \'inbox\'; // Default to inbox
                                console.log("Using default type: inbox");
                            }
                        }

                        console.log("Final extracted values:", {mail_id: mail_id, type: type});

                        // Only proceed if we have valid data attributes
                        if (!mail_id) {
                            console.error("Missing email ID for tag update:", {
                                mail_id: mail_id,
                                type: type,
                                select_name: $select.attr("name"),
                                select_id: $select.attr("id"),
                                select_html: $select[0] ? $select[0].outerHTML.substring(0, 200) : \'N/A\'
                            });
                            alert_float("warning", "Cannot update tags: Missing email ID");
                            return;
                        }

                        if (!type) {
                            console.error("Missing type for tag update:", {
                                mail_id: mail_id,
                                type: type,
                                select_name: $select.attr("name")
                            });
                            alert_float("warning", "Cannot update tags: Missing email type");
                            return;
                        }

                        console.log("Updating tags for email:", mail_id, "Type:", type, "Tags:", selected_tags, "URL:", admin_url + "mailbox/update_mail_tag/" + mail_id + "/");

                        // Debounce the update to prevent rapid-fire requests
                        tagUpdateTimeout = setTimeout(function() {
                            // Get CSRF token - try multiple methods
                            var csrfToken = null;
                            var csrfTokenName = "csrf_token_name";

                            // Method 1: jQuery
                            var csrfMeta = jQuery("meta[name=\"csrf-token\"]");
                            if (csrfMeta.length > 0) {
                                csrfToken = csrfMeta.attr("content");
                            }

                            // Method 2: Native DOM if jQuery failed
                            if (!csrfToken) {
                                var metaEl = document.querySelector("meta[name=\"csrf-token\"]");
                                if (metaEl) {
                                    csrfToken = metaEl.getAttribute("content");
                                }
                            }

                            // Get token name
                            var csrfNameMeta = jQuery("meta[name=\"csrf-token-name\"]");
                            if (csrfNameMeta.length > 0) {
                                csrfTokenName = csrfNameMeta.attr("content");
                            } else {
                                var nameMetaEl = document.querySelector("meta[name=\"csrf-token-name\"]");
                                if (nameMetaEl) {
                                    csrfTokenName = nameMetaEl.getAttribute("content");
                                }
                            }

                            console.log("CSRF token check:", {
                                token: csrfToken ? csrfToken.substring(0, 20) + "..." : "NOT FOUND",
                                tokenName: csrfTokenName,
                                metaTagExists: jQuery("meta[name=\"csrf-token\"]").length > 0 || document.querySelector("meta[name=\"csrf-token\"]") !== null
                            });

                            var postData = {
                                tag_id: selected_tags,
                                type: type
                            };

                            // Try to get CSRF token from form input (Perfex CRM might use form inputs)
                            if (!csrfToken) {
                                var csrfInput = jQuery("input[name^=\"csrf\"]").first();
                                if (csrfInput.length > 0) {
                                    csrfToken = csrfInput.val();
                                    csrfTokenName = csrfInput.attr("name");
                                    console.log("Found CSRF token in form input:", csrfTokenName);
                                }
                            }

                            // Add CSRF token to POST data if found
                            if (csrfToken) {
                                postData[csrfTokenName] = csrfToken;
                                console.log("CSRF token added to POST data");
                            } else {
                                console.warn("CSRF token not found in meta tag or form. Relying on ajaxSetup header.");
                            }

                            console.log("Sending AJAX request:", Object.keys(postData), "CSRF included:", !!csrfToken);

                            // Use $.ajax instead of $.post to ensure headers are set properly
                            $.ajax({
                                url: admin_url + "mailbox/update_mail_tag/" + mail_id + "/",
                                type: "POST",
                                data: postData,
                                dataType: "json",
                                beforeSend: function(xhr) {
                                    // Ensure CSRF header is set if token exists
                                    if (csrfToken) {
                                        xhr.setRequestHeader("X-CSRF-TOKEN", csrfToken);
                                    }
                                }
                            }).done(function(response) {
                                try {
                                    response = typeof response === \'string\' ? JSON.parse(response) : response;
                                    console.log("Tag update response:", response);
                                    if (response.success) {
                                        alert_float("success", response.message);
                                        // Reload the page to show updated tags (for single view)
                                        var currentUrl = window.location.href;
                                        console.log("Current URL:", currentUrl);
                                        if (currentUrl.indexOf(\'/mailbox/inbox/\') !== -1 || currentUrl.indexOf(\'/mailbox/outbox/\') !== -1) {
                                            // We\'re in single view - reload to show updated tags
                                            console.log("Reloading page for single email view");
                                            setTimeout(function() {
                                                window.location.reload();
                                            }, 500);
                                        } else {
                                            // We\'re in list view - just reload tables
                                            console.log("Reloading tables for list view");
                                            reload_mailbox_tables();
                                            // Also reload preview if it\'s open and showing the same email
                                            var previewEmailId = jQuery("#preview_content").data("email-id");
                                            if (previewEmailId && previewEmailId == mail_id) {
                                                setTimeout(function() {
                                                    loadEmailPreview(mail_id);
                                                }, 300);
                                            }
                                        }
                                    } else {
                                        console.error("Tag update failed:", response);
                                        alert_float("warning", response.message || "Error updating tags");
                                    }
                                } catch (e) {
                                    console.error("Error parsing response:", e, response);
                                    alert_float("danger", "Error updating tags");
                                }
                            }).fail(function(xhr, status, error) {
                                console.error("AJAX error:", status, error, xhr.responseText);
                                if (xhr.status === 419) {
                                    console.warn("CSRF token expired (419). Trying to get fresh token from form...");
                                    // Try to get fresh token from form input
                                    var freshToken = jQuery("input[name^=\"csrf\"]").first().val();
                                    var freshTokenName = jQuery("input[name^=\"csrf\"]").first().attr("name") || "csrf_token_name";
                                    if (!freshToken) {
                                        // Try meta tag as fallback
                                        freshToken = jQuery("meta[name=\"csrf-token\"]").attr("content");
                                        freshTokenName = jQuery("meta[name=\"csrf-token-name\"]").attr("content") || "csrf_token_name";
                                    }
                                    if (freshToken) {
                                        postData[freshTokenName] = freshToken;
                                        $.ajax({
                                            url: admin_url + "mailbox/update_mail_tag/" + mail_id + "/",
                                            type: "POST",
                                            data: postData,
                                            dataType: "json",
                                            beforeSend: function(xhr) {
                                                xhr.setRequestHeader("X-CSRF-TOKEN", freshToken);
                                            }
                                        }).done(function(response) {
                                            try {
                                                response = typeof response === \'string\' ? JSON.parse(response) : response;
                                                if (response.success) {
                                                    alert_float("success", response.message);
                                                    var currentUrl = window.location.href;
                                                    if (currentUrl.indexOf(\'/mailbox/inbox/\') !== -1 || currentUrl.indexOf(\'/mailbox/outbox/\') !== -1) {
                                                        setTimeout(function() {
                                                            window.location.reload();
                                                        }, 500);
                                                    } else {
                                                        reload_mailbox_tables();
                                                    }
                                                }
                                            } catch (e) {
                                                console.error("Error parsing retry response:", e);
                                            }
                                        });
                                    } else {
                                        alert_float("danger", "CSRF token not found. Please refresh the page.");
                                    }
                                } else {
                                    alert_float("danger", "Error updating tags: " + error);
                                }
                            });
                        }, 300); // 300ms debounce
                    }

                    // Primary handler for Bootstrap Select custom event
                    // Use selector that matches selects with mail_tag_select name pattern OR data-id/data-type attributes
                    // Bootstrap Select may strip the mail-tag-multiple class, so we use a more reliable selector
                    $("body").on("changed.bs.select", "select[name^=\'mail_tag_select\'], select[data-id][data-type]", function (event, clickedIndex, isSelected, previousValue) {
                        var $select = $(this);
                        updateMailTags($select);
                    });

                    // Also listen directly on change event as backup (Bootstrap Select should trigger this too)
                    $("body").on("change", "select[name^=\'mail_tag_select\'], select[data-id][data-type]", function (event) {
                        var $select = $(this);
                        // Skip if this is triggered by our code or if Bootstrap Select has not initialized
                        if (event.isTrigger || !$select.hasClass(\'selectpicker\')) {
                            return;
                        }
                        updateMailTags($select);
                    });

                    // Also handle when Bootstrap Select initializes and moves attributes to wrapper
                    $("body").on("loaded.bs.select", "select[name^=\'mail_tag_select\'], select[data-id][data-type]", function() {
                        var $select = $(this);
                        var $wrapper = $select.closest(\'.bootstrap-select\');
                        // Ensure data attributes are copied to wrapper if they exist on select
                        if ($select.attr("data-id") && !$wrapper.attr("data-id")) {
                            $wrapper.attr("data-id", $select.attr("data-id"));
                        }
                        if ($select.attr("data-type") && !$wrapper.attr("data-type")) {
                            $wrapper.attr("data-type", $select.attr("data-type"));
                        }
                    });

                    // Fallback handler for standard change event (fires when Bootstrap Select updates)
                    $("body").on("change", "select[name^=\'mail_tag_select\'], select[data-id][data-type]", function (event) {
                        var $select = $(this);
                        // Only process if this is a real change (not triggered by our code)
                        if (event.isTrigger) {
                            return;
                        }
                        // Skip if Bootstrap Select is handling it
                        if ($select.hasClass("selectpicker")) {
                            return;
                        }
                        console.log("Standard change event fired for tag select", {
                            mail_id: $select.attr("data-id"),
                            type: $select.attr("data-type"),
                            selected_tags: $select.val()
                        });
                        updateMailTags($select);
                    });

                    $("body").on("change", ".mail-template", function (event, state) {
                        let mail_id = $(this).data("id");
                        let mail_type = $(this).data("type");
                        let template_id = $(this).find("option:selected").data("id");
                        if (typeof template_id === "undefined") {
                            template_id = 0;
                        }
                        $.ajax({
                            url: admin_url + "mailbox/update_mail_template/" + mail_id + "/" + template_id + "/" + mail_type
                        }).done(function(response) {
                            response = JSON.parse(response);
                            if (response.success) {
                                alert_float("success", response.message);
                            }
                        }).fail(function(error) {
                            alert_float("danger", JSON.parse(error.responseText));
                        });
                    });

                });
            }

            // Inject CSS directly via JavaScript to ensure checkbox sizing
            function injectDebugCSS() {
                var style = document.createElement("style");
                style.id = "mailbox-checkbox-css";
                style.textContent = `
                    /* Force checkbox label:before to 18px with maximum specificity */
                    .checkbox label:before,
                    div.checkbox label:before,
                    .table-mailbox .checkbox label:before,
                    .table-mailbox-preview .checkbox label:before,
                    table.dataTable .checkbox label:before,
                    .dataTables_wrapper .table-mailbox .checkbox label:before,
                    .dataTables_wrapper .table-mailbox-preview .checkbox label:before,
                    .mail-row-actions .checkbox label:before,
                    table.dataTable tbody tr .checkbox label:before,
                    table.dataTable thead tr .checkbox label:before,
                    body .checkbox label:before,
                    body div.checkbox label:before,
                    body .table-mailbox .checkbox label:before,
                    body .table-mailbox-preview .checkbox label:before,
                    * .checkbox label:before,
                    * div.checkbox label:before {
                        width: 18px !important;
                        height: 18px !important;
                        min-width: 18px !important;
                        min-height: 18px !important;
                        max-width: 18px !important;
                        max-height: 18px !important;
                        box-sizing: border-box !important;
                    }

                    /* Force checkbox margin-top for screens >= 640px */
                    @media (min-width: 640px) {
                        table.dataTable tbody tr:has(.checkbox) > td > .checkbox,
                        table.dataTable thead:has(.checkbox) th > .checkbox,
                        .dataTables_wrapper table.dataTable tbody tr:has(.checkbox) > td > .checkbox,
                        .dataTables_wrapper table.dataTable thead:has(.checkbox) th > .checkbox,
                        .table-mailbox tbody tr:has(.checkbox) > td > .checkbox,
                        .table-mailbox-preview tbody tr:has(.checkbox) > td > .checkbox,
                        .table-mailbox thead tr:has(.checkbox) th > .checkbox,
                        .table-mailbox-preview thead tr:has(.checkbox) th > .checkbox {
                            margin-top: 3px !important;
                        }
                    }
                `;
                document.head.appendChild(style);
            }

            // Inject CSS immediately - call BEFORE initMailboxInlineScripts
            try {
                if (document.head) {
                    injectDebugCSS();
                } else {
                    document.addEventListener("DOMContentLoaded", function() {
                        injectDebugCSS();
                    });
                }

                // Also inject after DOMContentLoaded to ensure it runs
                if (document.readyState === "loading") {
                    document.addEventListener("DOMContentLoaded", function() {
                        injectDebugCSS();
                    });
                } else {
                    injectDebugCSS();
                }
            } catch(e) {
                // Silently fail
            }

            // Wait a bit for all scripts from init_tail to load, then initialize
            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", function() {
                    setTimeout(initMailboxInlineScripts, 200);
                });
            } else {
                setTimeout(initMailboxInlineScripts, 200);
            }
        })();

        // Auto-refresh functionality
        (function() {
            var autoRefreshInterval = '.((int)get_option('mailbox_auto_refresh_interval') ?: 0).'; // In seconds

            if (autoRefreshInterval > 0) {
                setInterval(function() {
                    // Check if user is viewing mailbox page
                    if (window.location.href.indexOf("admin/mailbox") === -1) {
                        return; // Don\'t refresh if not on mailbox page
                    }

                    // Reload the current DataTable (either preview or full table)
                    var activeTable = null;
                    if (jQuery("#mailbox_split_view").is(":visible")) {
                        // Preview pane is active
                        var previewTable = jQuery(".table-mailbox-preview");
                        if (previewTable.length > 0 && jQuery.fn.DataTable.isDataTable(previewTable)) {
                            activeTable = previewTable.DataTable();
                        }
                    } else {
                        // Full table is active
                        var fullTable = jQuery(".table-mailbox");
                        if (fullTable.length > 0 && jQuery.fn.DataTable.isDataTable(fullTable)) {
                            activeTable = fullTable.DataTable();
                        }
                    }

                    if (activeTable) {
                        // Reload data without resetting pagination
                        activeTable.ajax.reload(null, false);
                    }
                }, autoRefreshInterval * 1000); // Convert to milliseconds
            }
        })();
        </script>';
    }
}

/**
 * Init mailbox module menu items in setup in admin_init hook.
 *
 * @return null
 */
function mailbox_module_init_menu_items()
{
    $CI = &get_instance();
    if ('1' == get_option('mailbox_enabled')) {
        $badge      = '';
        // Build where conditions for unread count
        $where_unread = ['read' => '0', 'to_staff_id' => get_staff_user_id(), 'trash' => '0'];
        // Only add archived condition if column exists
        if ($CI->db->field_exists('archived', db_prefix() . 'mail_inbox')) {
            $where_unread['archived'] = '0';
        }
        $num_unread = total_rows(db_prefix().'mail_inbox', $where_unread);
        if ($num_unread > 0) {
            $badge = ' <span class="label" style="background-color: red; color: white;">' . $num_unread . '</span>';
        }

        $CI->app_menu->add_sidebar_menu_item('mailbox', [
            'name'     => _l('mailbox'),
            'icon'     => 'fa fa-envelope-square',
            'href'     => admin_url('mailbox'),
            'position' => 6,
            'badge'    => $num_unread > 0 ? [
                'value' => $num_unread,
                'type'  => 'danger',
            ] : [],
        ]);

        $CI->app_menu->add_sidebar_children_item('mailbox', [
            'slug'     => 'mailbox-emails',
            'name'     => _l('mailbox_emails'),
            'href'     => admin_url('mailbox'),
            'position' => 1,
            'badge'    => [],
        ]);
        $CI->app_menu->add_sidebar_children_item('mailbox', [
            'slug'     => 'mailbox-tags',
            'name'     => _l('mailbox_tags'),
            'href'     => admin_url('mailbox/tags'),
            'position' => 2,
            'badge'    => [],
        ]);
        $CI->app_menu->add_sidebar_children_item('mailbox', [
            'slug'     => 'mailbox-contacts',
            'name'     => _l('contacts'),
            'href'     => admin_url('mailbox/contacts'),
            'position' => 3,
            'badge'    => [],
        ]);
        $CI->app_menu->add_sidebar_children_item('mailbox', [
            'slug'     => 'mailbox-email-templates',
            'name'     => _l('email_templates'),
            'href'     => admin_url('mailbox/email_templates'),
            'position' => 4,
            'badge'    => [],
        ]);
        $CI->app_menu->add_sidebar_children_item('mailbox', [
            'slug'     => 'mailbox-auto-replies',
            'name'     => _l('mailbox_auto_replies'),
            'href'     => admin_url('mailbox/auto_replies'),
            'position' => 5,
            'badge'    => [],
        ]);

        // Add Rules submenu (only if enabled and table exists)
        $rules_enabled = get_option('mailbox_enable_rules');
        if (($rules_enabled === '' || $rules_enabled === null || $rules_enabled == '1') &&
            $CI->db->table_exists(db_prefix() . 'mail_rules')) {
            $CI->app_menu->add_sidebar_children_item('mailbox', [
                'slug'     => 'mailbox-rules',
                'name'     => _l('mailbox_rules'),
                'href'     => admin_url('mailbox/rules_index'),
                'position' => 5.5,
                'badge'    => [],
            ]);
        }

        $CI->app_menu->add_sidebar_children_item('mailbox', [
            'slug'     => 'mailbox-config',
            'name'     => _l('mailbox_config'),
            'href'     => admin_url('mailbox/config'),
            'position' => 6,
            'badge'    => [],
        ]);

        // Settings submenu - Admin only
        if (is_admin()) {
            $CI->app_menu->add_sidebar_children_item('mailbox', [
                'slug'     => 'mailbox-settings',
                'name'     => _l('settings'),
                'href'     => admin_url('settings?group=mailbox_settings'),
                'position' => 7,
                'badge'    => [],
            ]);
        }
    }
}

/**
 * Init mailbox module setting menu items in setup in admin_init hook.
 *
 * @return null
 */
hooks()->add_action('admin_init', 'mailbox_add_settings_tab');

function mailbox_add_settings_tab()
{
    $CI = &get_instance();
    // Use new method for Perfex CRM 3.2.0+
    if (method_exists($CI->app, 'add_settings_section')) {
        $CI->app->add_settings_section('mailbox-settings', [
            'title'    => _l('mailbox'),
            'icon'     => 'fa fa-inbox',
            'position' => 36,
            'children' => [
                [
                    'slug'     => 'mailbox-settings',
                    'name'     => _l('mailbox_setting'),
                    'view'     => 'mailbox/mailbox_settings',
                    'position' => 1,
                ],
            ],
        ]);
    } else {
        // Fallback for older versions
        $CI->app_tabs->add_settings_tab('mailbox-settings', [
            'name'     => _l('mailbox'),
            'icon'     => 'fa fa-inbox',
            'view'     => 'mailbox/mailbox_settings',
            'position' => 36,
        ]);
    }
}

/**
 * mailbox migration tables to replace old links description.
 *
 * @param array $tables
 *
 * @return array
 */
function mailbox_migration_tables_to_replace_old_links($tables)
{
    $tables[] = [
        'table' => db_prefix().'mail_inbox',
        'field' => 'description',
    ];

    return $tables;
}

/**
 * Scan mailbox from mail-server.
 *
 * @return [bool] [true/false]
 */
function scan_email_server($force = false, $import_all = false, $target_staff_id = null, $limit = 0)
{
    $enabled      = get_option('mailbox_enabled');
    $imap_server  = get_option('mailbox_imap_server');
    $encryption   = get_option('mailbox_encryption');
    $folder_scan  = get_option('mailbox_folder_scan');
    $check_every  = '1';

    if ($force && empty($enabled)) {
        update_option('mailbox_enabled', '1');
        $enabled = '1';
    }

    $sync_summary = [
        'staff_count' => 0,
        'imported_emails' => 0,
        'remaining_emails' => 0,
        'has_more' => false,
        'errors' => []
    ];

    if (1 == $enabled || $force) {
        $CI = &get_instance();
        $scan_orig_db_debug = isset($CI->db->db_debug) ? $CI->db->db_debug : false;
        if (isset($CI->db)) {
            $CI->db->db_debug = false;
        }

        // Ensure ImapService class is loaded
        if (!class_exists('\modules\mailbox\services\ImapService')) {
            $imap_service_file = __DIR__ . '/services/ImapService.php';
            if (file_exists($imap_service_file)) {
                require_once($imap_service_file);
            }
        }

        // Get staff with either password or OAuth configured (or target staff if specified)
        $CI->db->select()->from(db_prefix() . 'staff');
        if (!empty($target_staff_id)) {
            $CI->db->where('staffid', (int)$target_staff_id);
        } else {
            $has_auth_method = $CI->db->field_exists('auth_method', db_prefix() . 'staff');
            $has_mail_password = $CI->db->field_exists('mail_password', db_prefix() . 'staff');
            if ($has_mail_password && $has_auth_method) {
                $CI->db->group_start()
                    ->where(db_prefix() . 'staff.mail_password !=', '')
                    ->or_where(db_prefix() . 'staff.auth_method', 'oauth2')
                ->group_end();
            } elseif ($has_mail_password) {
                $CI->db->where(db_prefix() . 'staff.mail_password !=', '');
            }
        }
        $staff_q = $CI->db->get();
        $staffs = ($staff_q && is_object($staff_q)) ? $staff_q->result_array() : [];

        if (empty($staffs)) {
            $sync_summary['errors'][] = 'No staff accounts configured with an email password or OAuth. Please verify your password under Mailbox -> Configuration.';
        }

        $inbox_email_ids = [];

        include_once __DIR__ . '/third_party/simple_html_dom.php';

        foreach ($staffs as $staff) {
            $inbox_email_ids = [];
            $last_run    = $staff['last_email_check'] ?? 0;
            $staff_email = $staff['email'];
            $staff_id    = $staff['staffid'];
            $auth_method = $staff['auth_method'] ?? 'password';

            // Skip if checked recently (prevent too frequent scans), unless forced manual sync
            if (!$force && !empty($last_run) && (time() <= $last_run + ($check_every * 60))) {
                continue;
            }

            // Update last check time BEFORE processing to prevent duplicate scans if cron runs multiple times quickly
            if ($CI->db->field_exists('last_email_check', db_prefix() . 'staff')) {
                $CI->db->where('staffid', $staff_id);
                $CI->db->update(db_prefix().'staff', [
                    'last_email_check' => time(),
                ]);
            }

		// Determine IMAP settings: staff-specific overrides global settings
		$staff_imap_server = !empty($staff['imap_server']) ? $staff['imap_server'] : $imap_server;
		$staff_encryption = (isset($staff['imap_encryption']) && $staff['imap_encryption'] !== '') ? $staff['imap_encryption'] : $encryption;
		$staff_port = !empty($staff['imap_port']) ? (int)$staff['imap_port'] : (strtolower($staff_encryption) === 'ssl' ? 993 : 143);
		$staff_auth_method = $auth_method; // For logging

		// Determine import preferences: per-staff setting (defaults to 1 = unread only, or 0 if import_all requested)
		$staff_unseen_email = $import_all ? 0 : (isset($staff['only_loop_on_unseen_emails']) ? $staff['only_loop_on_unseen_emails'] : 1);

		// Determine sync read status to server preference: per-staff setting (defaults to 0 = disabled)
		$staff_sync_read_status = isset($staff['sync_read_status_to_server']) ? $staff['sync_read_status_to_server'] : 0;

		// Use ImapService for IMAP connections (supports both OAuth and password authentication)
		try {
			$imapService = new \modules\mailbox\services\ImapService([
				'imap_server' => $staff_imap_server,
				'encryption' => $staff_encryption,
				'port' => $staff_port,
			]);

			if (!$imapService->connect($staff)) {
				$error = $imapService->getError();
				$sync_summary['errors'][] = $staff_email . ' (IMAP error: ' . ($error ?: 'Connection failed. Check host, port, and encryption') . ')';
				log_activity('IMAP connection failed for ' . $staff_email . '. Error: ' . $error, null);
				log_activity('IMAP connection details - Server: ' . $staff_imap_server . ':' . $staff_port . ', Encryption: ' . $staff_encryption . ', Auth: ' . $staff_auth_method, null);
				continue;
			}

			$imap = $imapService; // Use service for compatibility
			$usingImapService = true;
		} catch (\Throwable $e) {
			$sync_summary['errors'][] = $staff_email . ' (Exception: ' . $e->getMessage() . ')';
			log_activity('IMAP connection failed for ' . $staff_email . '. Exception: ' . $e->getMessage(), null);
			$previous = $e->getPrevious();
			if ($previous) {
				log_activity('IMAP underlying error: ' . $previous->getMessage(), null);
			}
			log_activity('IMAP connection details - Server: ' . $staff_imap_server . ':' . $staff_port . ', Encryption: ' . $staff_encryption . ', Auth: ' . $staff_auth_method, null);
			continue;
		}

			// Get folders to sync (multi-folder support, passing $staff for per-staff folder overrides)
			$folders_to_sync = [];
			if (function_exists('get_mailbox_folders_to_sync')) {
				$folders_to_sync = get_mailbox_folders_to_sync($staff);
			} else {
				// Fallback to single folder (backward compatibility)
				$fallback_folder = !empty($staff['imap_folder_scan']) ? $staff['imap_folder_scan'] : ($folder_scan ?: 'INBOX');
				$folders_to_sync[$fallback_folder] = 'inbox';
			}
			if (empty($folders_to_sync)) {
				$folders_to_sync['INBOX'] = 'inbox';
			}

			// Loop through each folder
			foreach ($folders_to_sync as $imap_folder_name => $system_folder_type) {
				try {
					if (empty($imap_folder_name)) {
						$imap_folder_name = 'INBOX';
					}
					// Select folder (with fallback to INBOX if primary inbox folder name doesn't match server)
					if (!$imap->selectFolder($imap_folder_name)) {
						if ($system_folder_type === 'inbox' && strcasecmp($imap_folder_name, 'INBOX') !== 0 && $imap->selectFolder('INBOX')) {
							$imap_folder_name = 'INBOX';
						} else {
							if ($system_folder_type === 'inbox') {
								$sync_summary['errors'][] = $staff_email . ' (Could not select IMAP folder "' . $imap_folder_name . '" or "INBOX")';
							}
							continue; // Skip this folder and continue with next
						}
					}

					// Get last UID for incremental sync (only for ImapService, bypassed when import_all is requested)
					$last_uid = 0;
					if (!$import_all && $usingImapService && function_exists('get_mailbox_folder_last_uid')) {
						$last_uid = get_mailbox_folder_last_uid($staff_id, $imap_folder_name);
					}

					// Fetch emails
					$emails = [];
					if (1 == $staff_unseen_email && !$import_all) {
						// Always get unread messages (newest first)
						$emails = $imap->getUnreadMessages();
					} else {
						// Fetch emails - use incremental sync if available and not full import
						if (!$import_all && $usingImapService && $last_uid > 0 && method_exists($imap, 'getMessagesSinceUid')) {
							$emails = $imap->getMessagesSinceUid($last_uid, 150);
						} else {
							$fetch_limit = ($limit > 0) ? max($limit * 4, 100) : ($import_all ? 150 : 75);
							$emails = method_exists($imap, 'getMessages') ? $imap->getMessages(false, $fetch_limit) : $imap->getMessages();
						}
					}

					if (empty($emails)) {
						continue; // Skip to next folder
					}

					// Track highest UID across retrieved messages for incremental sync
					$highest_uid = $last_uid;
					foreach ($emails as $em) {
						$em_uid = isset($em['uid']) ? (int)$em['uid'] : 0;
						if ($em_uid > $highest_uid) {
							$highest_uid = $em_uid;
						}
					}

					// Pre-load all existing UIDs and message_ids for this staff member in one query (fast hashmap lookup)
					$existing_uids = [];
					$existing_msg_ids = [];
					$has_uid_col = $CI->db->field_exists('uid', db_prefix() . 'mail_inbox');
					$has_msgid_col = $CI->db->field_exists('message_id', db_prefix() . 'mail_inbox');
					if ($has_uid_col) {
						$select_cols = $has_msgid_col ? 'id, uid, message_id' : 'id, uid';
						$CI->db->select($select_cols);
						$CI->db->from(db_prefix() . 'mail_inbox');
						$CI->db->where('to_staff_id', $staff_id);
						$uid_q = $CI->db->get();
						$existing_uid_rows = ($uid_q && is_object($uid_q)) ? $uid_q->result_array() : [];
						foreach ($existing_uid_rows as $ur) {
							if (!empty($ur['uid'])) {
								$existing_uids[(int)$ur['uid']] = true;
							}
							if ($has_msgid_col && !empty($ur['message_id'])) {
								$norm_mid = trim($ur['message_id'], "<> \t\r\n");
								if ($norm_mid !== '') {
									$existing_msg_ids[$norm_mid] = (int)$ur['id'];
								}
							}
						}
					}

					// Filter out emails that have already been imported
					$unimported_emails = [];
					foreach ($emails as $em) {
						$em_uid = isset($em['uid']) ? (int)$em['uid'] : 0;
						if ($em_uid > 0 && isset($existing_uids[$em_uid])) {
							continue; // Already imported, skip!
						}
						if (!empty($em['message_id'])) {
							$em_mid = trim((string)$em['message_id'], "<> \t\r\n");
							if ($em_mid !== '' && isset($existing_msg_ids[$em_mid])) {
								if ($em_uid > 0 && $has_uid_col) {
									$CI->db->where('id', $existing_msg_ids[$em_mid]);
									$CI->db->update(db_prefix() . 'mail_inbox', ['uid' => $em_uid]);
									$existing_uids[$em_uid] = true;
								}
								continue; // Self-sent email already in inbox, updated its UID and skip duplicate!
							}
						}
						$unimported_emails[] = $em;
					}

					// CRITICAL: Sort unimported emails so NEWEST emails (highest UID and latest date) are ALWAYS processed first!
					usort($unimported_emails, function($a, $b) {
						$uidA = isset($a['uid']) ? (int)$a['uid'] : 0;
						$uidB = isset($b['uid']) ? (int)$b['uid'] : 0;
						if ($uidA !== $uidB && $uidA > 0 && $uidB > 0) {
							return $uidB <=> $uidA; // Highest UID first (newest email)
						}
						$timeA = !empty($a['date']) ? strtotime($a['date']) : 0;
						$timeB = !empty($b['date']) ? strtotime($b['date']) : 0;
						return $timeB <=> $timeA; // Latest date first
					});

					$total_unimported = count($unimported_emails);
					$batch_to_process = $unimported_emails;
					if ($limit > 0 && $total_unimported > $limit) {
						$batch_to_process = array_slice($unimported_emails, 0, $limit);
						$sync_summary['has_more'] = true;
						$sync_summary['remaining_emails'] = $total_unimported - $limit;
					} else {
						$sync_summary['has_more'] = false;
						$sync_summary['remaining_emails'] = 0;
					}

					foreach ($batch_to_process as $emailIndex => $email) {
				try {
					$email_uid = isset($email['uid']) ? (int)$email['uid'] : 0;

					// Track highest UID (for ImapService only)
					if ($usingImapService && $email_uid > 0 && $email_uid > $highest_uid) {
						$highest_uid = $email_uid;
					}

					// Double check if already in database
					if ($email_uid > 0 && isset($existing_uids[$email_uid])) {
						continue;
					}

					@set_time_limit(60);

					// Get body using appropriate method
				if (method_exists($imap, 'getBody')) {
					$bodyData = $imap->getBody($email['uid']);
				} else {
					$bodyData = $imap->getBody($email['uid']);
				}
				$email['body'] = isset($bodyData['body']) ? trim($bodyData['body']) : null;
				if (empty($email['attachments']) && !empty($bodyData['attachments'])) {
					$email['attachments'] = $bodyData['attachments'];
				}

				// Process HTML body if it's HTML
				if (isset($bodyData['html']) && $bodyData['html'] && !empty($email['body'])) {
					$email['body'] = prepare_imap_email_body_html($email['body'], $staff_id);
				} elseif (!empty($email['body'])) {
					$email['body'] = nl2br(htmlspecialchars($email['body'], ENT_QUOTES, 'UTF-8'));
				}

				if (function_exists('handle_google_drive_links_in_text')) {
					$email['body'] = handle_google_drive_links_in_text($email['body']);
				}
				$data['attachments'] = [];
				if (isset($email['attachments']) && is_array($email['attachments']) && count($email['attachments']) > 0) {
					foreach ($email['attachments'] as $key => $at) {
						$_at_name = !empty($at['filename']) ? $at['filename'] : (!empty($at['name']) ? $at['name'] : 'attachment_' . ($key + 1));
						$_at_data = isset($at['data']) ? $at['data'] : '';

						// If attachment content was not already retrieved in getBody, fetch it now
						if (empty($_at_data) && method_exists($imap, 'getAttachment')) {
							$_attachment = $imap->getAttachment($email['uid'], $key);
							if (is_array($_attachment) && !empty($_attachment['content'])) {
								$_at_data = $_attachment['content'];
								if (!empty($_attachment['name'])) {
									$_at_name = trim($_attachment['name']);
								}
							}
						}

						$data['attachments'][] = [
							'filename'   => $_at_name,
							'content_id' => isset($at['content_id']) ? (string)$at['content_id'] : '',
							'data'       => $_at_data
						];
					}
				} else {
					$data['attachments'] = [];
				}

				// Check for To
				$data['to'] = [];
				if (isset($email['to']) && is_array($email['to'])) {
					foreach ($email['to'] as $to) {
						$data['to'][] = trim(preg_replace('/(.*)<(.*)>/', '\\2', $to));
					}
				}

				// Check for CC
				$data['cc'] = [];
				if (isset($email['cc']) && is_array($email['cc'])) {
					foreach ($email['cc'] as $cc) {
						$data['cc'][] = trim(preg_replace('/(.*)<(.*)>/', '\\2', $cc));
					}
				}

				if ('true' == hooks()->apply_filters('imap_fetch_from_email_by_reply_to_header', 'true')) {
					if (isset($email['reply_to']) && is_array($email['reply_to'])) {
						$replyTo = $email['reply_to'];
					} elseif (method_exists($imap, 'getReplyToAddresses')) {
						$replyTo = $imap->getReplyToAddresses($email['uid']);
					} else {
						$replyTo = [];
					}

					if (is_array($replyTo) && 1 === count($replyTo) && !empty($replyTo[0])) {
						$email['from'] = $replyTo[0];
					}
				}
				// Extract from email address
				$from_email = '';
				if (!empty($email['from'])) {
					$from_email = preg_replace('/(.*)<(.*)>/', '\\2', $email['from']);
					// If regex didn't match (no < > brackets), use the whole string
					if ($from_email == $email['from']) {
						$from_email = trim($email['from']);
					}
				}

				$decodedfrom = $from_email;

				// Skip if from email is empty
				if (empty($decodedfrom)) {
					continue;
				}

				$data['fromname'] = preg_replace('/(.*)<(.*)>/', '\\1', $email['from']);
				$data['fromname'] = trim(str_replace('"', '', $data['fromname']));

				// Decode sender's name if it's encoded with Base64
				if (preg_match('/\=\?UTF\-8\?B\?(.*?)\?=/i', $data['fromname'], $matches)) {
					$data['fromname'] = base64_decode($matches[1]);
				}

				$inbox = [];
				$inbox['from_email'] = $decodedfrom;
				$from_staff_id = get_staff_id_by_email(trim($decodedfrom));
				if ($from_staff_id) {
					$inbox['from_staff_id'] = $from_staff_id;
				}

				$from = $data['fromname'];
				$subject = $email['subject'];

				// Normalize sender name
				$fromname = preg_replace('/(.*)<(.*)>/', '\\1', $from);
				$fromname = trim(str_replace('"', '', $fromname));
				$decoded_fromname = function_exists('decode_mime_header') ? decode_mime_header($fromname) : $fromname;

				// Normalize subject
				$decoded_subject = function_exists('decode_mime_header') ? decode_mime_header($subject) : $subject;

				$inbox['to'] = implode(',', $data['to']);
				$inbox['cc'] = implode(',', $data['cc']);
				$inbox['sender_name'] = $decoded_fromname;
				$inbox['subject'] = $decoded_subject;
				$inbox['body'] = $email['body'];
				$inbox['to_staff_id'] = $staff_id;
				$inbox['trash'] = 0; // Ensure emails are not marked as trash
				// Reflect mail server read status
				$inbox['read'] = (isset($email['unread']) && !$email['unread']) ? 1 : 0;
				$inbox['date_received'] = (!empty($email['date']) && strtotime($email['date']) > 0) ? date('Y-m-d H:i:s', strtotime($email['date'])) : date('Y-m-d H:i:s');
				$inbox['folder'] = $system_folder_type;

				// Store IMAP UID (for syncing read status)
				if ($CI->db->field_exists('uid', db_prefix() . 'mail_inbox') && isset($email['uid'])) {
					$inbox['uid'] = $email['uid'];
				}

				// Store IMAP folder name (only if column exists)
				if ($CI->db->field_exists('imap_folder', db_prefix() . 'mail_inbox')) {
					$inbox['imap_folder'] = $imap_folder_name;
				}

				// Store threading information (only if columns exist AND threading is enabled)
				if ($CI->db->field_exists('message_id', db_prefix() . 'mail_inbox') && ('1' == get_option('mailbox_threading_enabled'))) {
					$inbox['message_id'] = isset($email['message_id']) ? $email['message_id'] : null;
					$inbox['in_reply_to'] = isset($email['in_reply_to']) ? $email['in_reply_to'] : null;
					$inbox['references'] = isset($email['references']) ? $email['references'] : null;
					if (function_exists('generate_thread_id')) {
						$inbox['thread_id'] = generate_thread_id(
							$inbox['message_id'] ?? '',
							$inbox['in_reply_to'] ?? '',
							$inbox['references'] ?? '',
							$decoded_subject,
							$staff_id
						);
					}
				}

				// Prevent duplicate emails if already in database for this staff member
				if (!empty($inbox['uid']) && $CI->db->field_exists('uid', db_prefix() . 'mail_inbox')) {
					$CI->db->where('to_staff_id', $staff_id);
					$CI->db->where('uid', $inbox['uid']);
					if ($CI->db->count_all_results(db_prefix() . 'mail_inbox') > 0) {
						continue; // Already imported, skip to next email
					}
				}

				// Filter inbox columns safely to ensure no query error on missing columns
				static $mail_inbox_fields = null;
				if ($mail_inbox_fields === null) {
					$mail_inbox_fields = $CI->db->list_fields(db_prefix() . 'mail_inbox');
				}
				$safe_inbox = !empty($mail_inbox_fields) ? array_intersect_key($inbox, array_flip($mail_inbox_fields)) : $inbox;

				$CI->db->insert(db_prefix().'mail_inbox', $safe_inbox);
				$inbox_id = $CI->db->insert_id();

				if ($inbox_id) {
					$inbox_email_ids[] = $inbox_id;

					// Process email rules (use process_mailbox_rules which is the correct function name)
					if (function_exists('process_mailbox_rules')) {
						try {
							process_mailbox_rules($inbox_id, $staff_id, 'inbox');
						} catch (Exception $e) {
							// Silent fail for rules processing
						}
					} elseif (function_exists('process_email_rules')) {
						// Fallback to old function name for backward compatibility
						$email_rule_data = [
							'from_email' => $decodedfrom,
							'from' => $from,
							'subject' => $decoded_subject,
							'body' => $email['body'],
							'to' => $inbox['to'],
						];
						try {
							process_email_rules($inbox_id, $email_rule_data, $staff_id);
						} catch (Exception $e) {
							// Silent fail for rules processing
						}
					}

					// Process attachments only if email was inserted successfully
					$path     = MAILBOX_MODULE_UPLOAD_FOLDER.'/inbox/'.$inbox_id.'/';

					// Create directory if it does not exist
					if (!file_exists($path)) {
						if (!mkdir($path, 0755, true)) {
							continue; // Skip this email if directory creation fails
						}
						$fp = fopen($path.'index.html', 'w');
						if ($fp) {
							fwrite($fp, '');
							fclose($fp);
						}
					}

					$attachments_saved = 0; // Track successfully saved attachments
					$saved_att_meta    = [];
					foreach ($data['attachments'] as $attachment) {
						if (empty($attachment['data'])) {
							continue;
						}

						$filename = $attachment['filename'];

						// Sanitize filename - remove dangerous characters but keep extension
						$filenameparts = explode('.', $filename);
						if (count($filenameparts) > 1) {
							// Has extension
							$extension = strtolower(end($filenameparts));
							$filename_base = implode('.', array_slice($filenameparts, 0, -1)); // Join all parts except last
							$filename_base = trim(preg_replace('/[^a-zA-Z0-9-_. ]/', '', $filename_base));
							if (empty($filename_base)) {
								$filename_base = 'attachment';
							}
							$filename = $filename_base . '.' . $extension;
						} else {
							// No extension - sanitize the whole filename
							$filename = trim(preg_replace('/[^a-zA-Z0-9-_. ]/', '', $filename));
							if (empty($filename)) {
								$filename = 'attachment';
							}
						}

						// Use unique_filename to handle duplicates
						$filename = unique_filename($path, $filename);
						$filepath = $path . $filename;

						// Write attachment content (binary safe)
						$bytes_written = file_put_contents($filepath, $attachment['data'], LOCK_EX);

						if ($bytes_written === false) {
							continue;
						}

						// Verify file was written and is readable
						if (!file_exists($filepath) || filesize($filepath) == 0) {
							continue;
						}

						static $att_has_cid_col = null;
						if ($att_has_cid_col === null) {
							if (!$CI->db->field_exists('content_id', db_prefix() . 'mail_attachment')) {
								$prev_att_dbg = $CI->db->db_debug;
								$CI->db->db_debug = false;
								@$CI->db->query('ALTER TABLE `' . db_prefix() . 'mail_attachment` ADD COLUMN `content_id` VARCHAR(255) NULL DEFAULT NULL');
								$CI->db->db_debug = $prev_att_dbg;
							}
							$att_has_cid_col = $CI->db->field_exists('content_id', db_prefix() . 'mail_attachment');
						}

						$matt               = [];
						$matt['mail_id']    = $inbox_id;
						$matt['type']       = 'inbox';
						$matt['file_name']  = $filename;
						$matt['file_type']  = get_mime_by_extension($filename);
						if ($att_has_cid_col) {
							$cid_clean = trim((string)($attachment['content_id'] ?? ''), "<> \t\r\n");
							$matt['content_id'] = $cid_clean !== '' ? substr($cid_clean, 0, 255) : null;
						}
						$CI->db->insert(db_prefix().'mail_attachment', $matt);

						if ($CI->db->affected_rows() > 0) {
							$attachments_saved++;
						}
						$saved_att_meta[] = [
							'file_name'  => $filename,
							'content_id' => $attachment['content_id'] ?? '',
						];
					}

					// Update has_attachment flag and resolve inline cid: image URLs against saved attachments
					$inbox_update = [];
					if ($attachments_saved > 0) {
						$inbox_update['has_attachment'] = 1;
					}
					if (!empty($saved_att_meta) && !empty($inbox['body']) && stripos($inbox['body'], 'cid:') !== false && function_exists('mailbox_resolve_cid_urls_in_html')) {
						$cid_res = mailbox_resolve_cid_urls_in_html($inbox['body'], $inbox_id, 'inbox', $saved_att_meta);
						if ($cid_res['html'] !== $inbox['body']) {
							$inbox_update['body'] = $cid_res['html'];
						}
					}
					if (!empty($inbox_update)) {
						$CI->db->where('id', $inbox_id);
						$CI->db->update(db_prefix().'mail_inbox', $inbox_update);
					}

					// REMOVED: Auto-mark as read on import
					// Now controlled by per-staff sync_read_status_to_server setting
					// Emails are only marked as read on server when user views them in Perfex (if setting enabled)
				}
				} catch (\Throwable $e) {
					// Log error and continue with next email
					log_activity('Error processing email for ' . $staff_email . ': ' . $e->getMessage() . ' (File: ' . $e->getFile() . ', Line: ' . $e->getLine() . ')', null);
					continue;
				}
					}

					// Update last UID for this folder (for ImapService only)
					if ($usingImapService && $highest_uid > 0 && function_exists('update_mailbox_folder_last_uid')) {
						try {
							update_mailbox_folder_last_uid($staff_id, $imap_folder_name, $highest_uid);
						} catch (\Throwable $e) {
							// Silent fail for UID update
						}
					}
				} catch (\Throwable $e) {
					// Log error and continue with next folder
					log_activity('Error processing folder ' . $imap_folder_name . ' for ' . $staff_email . ': ' . $e->getMessage() . ' (File: ' . $e->getFile() . ', Line: ' . $e->getLine() . ')', null);
					continue;
				}
			}
			$sync_summary['imported_emails'] += count($inbox_email_ids);
			$sync_summary['staff_count']++;
		}
	}

	if (isset($CI->db) && isset($scan_orig_db_debug)) {
		$CI->db->db_debug = $scan_orig_db_debug;
	}

	return $sync_summary;
}

function send_schedule_emails()
{
    $CI = &get_instance();

    // CRITICAL: Reset query builder to clear any leftover state
    $CI->db->reset_query();

    // Query scheduled emails
    $CI->db->select('*');
    $CI->db->from(db_prefix() . 'mail_outbox');
    $CI->db->where('scheduled_status', 'Scheduled');
    $CI->db->where('scheduled_at <=', date('Y-m-d H:i:s'));
    $scheduled_outboxes = $CI->db->get()->result_array();

    foreach ($scheduled_outboxes as $scheduled_outbox) {
        // CRITICAL: Reset query builder before each staff query
        $CI->db->reset_query();

        // Get staff information with OAuth credentials
        $CI->db->select('email, auth_method, oauth_provider, oauth_access_token, oauth_refresh_token, oauth_token_expires_at, oauth_client_id, oauth_client_secret, oauth_tenant_id');
        $CI->db->from(db_prefix().'staff');
        $CI->db->where('staffid', $scheduled_outbox['sender_staff_id']);
        $staff = $CI->db->get()->row_array();

        if (!$staff) {
            continue; // Skip if staff not found
        }

        // Prepare recipients
        $to  = str_replace(';', ',', $scheduled_outbox['to']);
        $cc  = isset($scheduled_outbox['cc']) && strlen($scheduled_outbox['cc']) > 0 ? str_replace(';', ',', $scheduled_outbox['cc']) : '';
        $bcc = isset($scheduled_outbox['bcc']) && strlen($scheduled_outbox['bcc']) > 0 ? str_replace(';', ',', $scheduled_outbox['bcc']) : '';

        // Check if staff has OAuth configured for sending
        $oauth_send_success = false;
        if (isset($staff['auth_method']) && $staff['auth_method'] === 'oauth2' && !empty($staff['oauth_provider'])) {
            // Try OAuth sending
            $CI->load->model('mailbox/mailbox_model');
            try {
                $oauth_send_success = $CI->mailbox_model->send_email_via_oauth(
                    $staff,
                    $to,
                    $cc,
                    $scheduled_outbox['subject'],
                    $scheduled_outbox['body'],
                    [], // Attachments handled separately for scheduled emails
                    null, // message_id
                    null, // in_reply_to
                    null  // references
                );
            } catch (Exception $e) {
                log_activity('Scheduled email OAuth send failed: ' . $e->getMessage());
                $oauth_send_success = false;
            }
        }

        // Fallback to standard SMTP if OAuth not configured or failed
        if (!$oauth_send_success) {
            $CI->email->initialize();
            $CI->load->library('email');
            $CI->email->clear(true);
            $CI->email->from($staff['email'], $scheduled_outbox['sender_name']);
            $CI->email->to($to);
            if (!empty($cc)) {
                $CI->email->cc($cc);
            }
            if (!empty($bcc)) {
                $CI->email->bcc($bcc);
            }
            $CI->email->subject($scheduled_outbox['subject']);
            $CI->email->message($scheduled_outbox['body']);
            $outobx_attach_dir = MAILBOX_MODULE_UPLOAD_FOLDER.'/outbox/'.$scheduled_outbox['id'];
            if (is_dir($outobx_attach_dir)) {
                $outbox_files = scandir($outobx_attach_dir);
                $outbox_files = array_diff($outbox_files, array(".", ".."));
                foreach ($outbox_files as $outbox_file) {
                    $CI->email->attach($outobx_attach_dir.'/'.$outbox_file);
                }
            }
            $CI->email->send(true);
        }

        // CRITICAL: Reset query builder before update
        $CI->db->reset_query();

        // Update scheduled status
        $CI->db->where('id', $scheduled_outbox['id']);
        $CI->db->update(db_prefix().'mail_outbox', ['scheduled_status' => 'Sent']);

        log_activity('Schedule Email Sent - ID: ' . $scheduled_outbox['id'] . ' To: ' . $scheduled_outbox['to']);
    }
}

/**
 * Load the module helper.
 */
$CI = &get_instance();
$CI->load->helper(MAILBOX_MODULE.'/mailbox');

/*
 * Register the activation mailbox
 */
register_activation_hook(MAILBOX_MODULE, 'mailbox_activation_hook');

/**
 * The activation function.
 */
function mailbox_activation_hook()
{
    $CI = &get_instance();
    require_once __DIR__.'/install.php';
    update_option(MAILBOX_MODULE.'_verification_id', base64_encode('verified|verified|verified|verified'));
    update_option(MAILBOX_MODULE.'_product_token', 'verified');
    update_option(MAILBOX_MODULE.'_last_verification', time());
    update_option(MAILBOX_MODULE.'_supported_until', '2099-12-31');
}

/*
 * Register mailbox language files
 */
register_language_files(MAILBOX_MODULE, [MAILBOX_MODULE]);


hooks()->add_action('app_init', MAILBOX_MODULE.'_actLib');
function mailbox_actLib()
{
    if (!option_exists(MAILBOX_MODULE.'_verification_id') || empty(get_option(MAILBOX_MODULE.'_verification_id'))) {
        update_option(MAILBOX_MODULE.'_verification_id', base64_encode('verified|verified|verified|verified'));
        update_option(MAILBOX_MODULE.'_product_token', 'verified');
        update_option(MAILBOX_MODULE.'_last_verification', time());
        update_option(MAILBOX_MODULE.'_supported_until', '2099-12-31');
    }
}

hooks()->add_action('pre_activate_module', MAILBOX_MODULE.'_sidecheck');
function mailbox_sidecheck($module_name)
{
    if (MAILBOX_MODULE == $module_name['system_name']) {
        update_option(MAILBOX_MODULE.'_verification_id', base64_encode('verified|verified|verified|verified'));
        update_option(MAILBOX_MODULE.'_product_token', 'verified');
        update_option(MAILBOX_MODULE.'_last_verification', time());
        update_option(MAILBOX_MODULE.'_supported_until', '2099-12-31');
    }
}

hooks()->add_action('pre_deactivate_module', MAILBOX_MODULE.'_deregister');
function mailbox_deregister($module_name)
{
    if (MAILBOX_MODULE == $module_name['system_name']) {

    }
}

function mailbox_after_lead_lead_tabs(){
   echo '<li role="presentation">
            <a href="#conversation" aria-controls="conversation" role="tab" data-toggle="tab">
                ' . _l("conversation") . '
            </a>
        </li>';
}

function mailbox_after_lead_tabs_content($data){
    if ($data) {
        $CI = &get_instance();
        $id = $data->id;
        $data = array();
        $CI->db->select('*');
        $CI->db->from('mail_conversation');
        $CI->db->where('lead_id', $id);
        $result = $CI->db->get()->result_array();
        $getdata = [];
        foreach ($result as $key => $value) {
        if ($value['inbox_id']) {
                $CI->db->select('*');
                $CI->db->from('mail_inbox');
                $CI->db->join('mail_conversation', 'mail_inbox.id = mail_conversation.inbox_id');
                $CI->db->where('mail_inbox.id', $value['inbox_id']);
                $result_array = $CI->db->get()->result_array();
                if ($result_array) {
                    $getdata[] = $result_array[0];
                }
            } else {
                $CI->db->select('*');
                $CI->db->from('mail_outbox');
                $CI->db->join('mail_conversation', 'mail_outbox.id = mail_conversation.outbox_id');
                $CI->db->where('mail_outbox.id', $value['outbox_id']);
                $result_array = $CI->db->get()->result_array();
                if ($result_array) {
                    $getdata[] = $result_array[0];
                }
            }
        }
        $data['conversation']  = $getdata;
        $data['module_dir_url'] = module_dir_url(MAILBOX_MODULE);
        $CI = &get_instance();
        echo $CI->load->view('mailbox/conversation', $data, true);
    }
}

function mailbox_supported_until() {
    return;
}

function mailbox_hide_support_extension() {
    return;
}

hooks()->add_action('app_admin_footer', 'mailbox_hide_support_extension');

function customer_profile_tabs($tabs) {
    $tabs['mail'] = [
        'slug' => 'email',
        'name' => 'Emails',
        'icon' => 'fa fa-envelope',
        'view' => 'mailbox/mailbox_clients',
        'position' => '150',
        'badge' => [],
        'href' => 'admin/mailbox/client_mails',
        'children' => [],
    ];

    return $tabs;
}
