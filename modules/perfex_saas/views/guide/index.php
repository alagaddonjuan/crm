<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$tab = in_array($active_tab ?? 'checklist', ['checklist', 'settings', 'roles', 'seo', 'ops'], true)
    ? $active_tab
    : 'checklist';
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">

                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3">
                            <div>
                                <h3 class="tw-mt-0 tw-mb-1 tw-font-semibold">
                                    <i class="fa fa-book tw-mr-2 text-primary"></i><?= _l('perfex_saas_q4i_manual_title'); ?>
                                </h3>
                                <p class="text-muted tw-mb-0"><?= _l('perfex_saas_q4i_manual_subtitle'); ?></p>
                            </div>
                            <div class="tw-flex tw-flex-wrap tw-gap-2">
                                <?php if ($can_settings) : ?>
                                <a href="<?= admin_url('settings?group=' . PERFEX_SAAS_MODULE_WHITELABEL_NAME); ?>" class="btn btn-default btn-sm">
                                    <i class="fa fa-cog"></i> <?= _l('perfex_saas_settings'); ?>
                                </a>
                                <?php endif; ?>
                                <?php if ($can_packages) : ?>
                                <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/packages'); ?>" class="btn btn-primary btn-sm">
                                    <i class="fa fa-list"></i> <?= _l('perfex_saas_packages'); ?>
                                </a>
                                <?php endif; ?>
                                <a href="<?= function_exists('perfex_saas_default_base_url') ? perfex_saas_default_base_url('guide') : site_url('guide'); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-info btn-sm">
                                    <i class="fa fa-circle-question"></i> <?= _l('perfex_saas_q4i_public_guide_btn'); ?>
                                </a>
                                <a href="<?= site_url('/'); ?>" target="_blank" class="btn btn-success btn-sm">
                                    <i class="fa fa-external-link"></i> <?= _l('perfex_saas_q4i_seo_view_landing'); ?>
                                </a>
                            </div>
                        </div>

                        <hr />

                        <ul class="nav nav-tabs" role="tablist">
                            <li role="presentation" class="<?= $tab === 'checklist' ? 'active' : ''; ?>">
                                <a href="#q4i-tab-checklist" aria-controls="q4i-tab-checklist" role="tab" data-toggle="tab">
                                    <i class="fa fa-check-square tw-mr-1"></i> 1. Live Setup Checklist
                                </a>
                            </li>
                            <li role="presentation" class="<?= $tab === 'settings' ? 'active' : ''; ?>">
                                <a href="#q4i-tab-settings" aria-controls="q4i-tab-settings" role="tab" data-toggle="tab">
                                    <i class="fa fa-sliders tw-mr-1"></i> 2. Basic Settings &amp; Safety Rules
                                </a>
                            </li>
                            <li role="presentation" class="<?= $tab === 'roles' ? 'active' : ''; ?>">
                                <a href="#q4i-tab-roles" aria-controls="q4i-tab-roles" role="tab" data-toggle="tab">
                                    <i class="fa fa-user-shield tw-mr-1"></i> 3. Staff Access &amp; Sidebar Control
                                </a>
                            </li>
                            <li role="presentation" class="<?= $tab === 'seo' ? 'active' : ''; ?>">
                                <a href="#q4i-tab-seo" aria-controls="q4i-tab-seo" role="tab" data-toggle="tab">
                                    <i class="fa fa-search tw-mr-1"></i> 4. SEO &amp; Growth Guide
                                </a>
                            </li>
                            <li role="presentation" class="<?= $tab === 'ops' ? 'active' : ''; ?>">
                                <a href="#q4i-tab-ops" aria-controls="q4i-tab-ops" role="tab" data-toggle="tab">
                                    <i class="fa fa-server tw-mr-1"></i> 5. Daily Ops, DNS &amp; Cron
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content mtop20">

                            <!-- TAB 1: LIVE CHECKLIST -->
                            <div role="tabpanel" class="tab-pane <?= $tab === 'checklist' ? 'active' : ''; ?>" id="q4i-tab-checklist">
                                <div class="alert alert-info">
                                    <strong>Follow steps 1 to 6 in order.</strong> Items showing <span class="label label-warning">Needs Setup</span> have a button on the right that takes you straight to the exact page.
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th style="width:60px;">Step</th>
                                                <th style="width:240px;">Area</th>
                                                <th style="width:150px;">Current Status</th>
                                                <th>What to Verify</th>
                                                <th style="width:190px;">Quick Open</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><strong>#1</strong></td>
                                                <td><strong>Company Info &amp; Logo</strong></td>
                                                <td>
                                                    <?php if ($company_name !== '' && $has_logo) : ?>
                                                        <span class="label label-success">Configured</span>
                                                    <?php else : ?>
                                                        <span class="label label-warning">Check Logo/Name</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    Active Name: <code><?= html_escape($company_name ?: 'Not Set'); ?></code>.
                                                    Upload dark/light logos, favicon, and main phone number under <strong>Company Information</strong>.
                                                </td>
                                                <td>
                                                    <a href="<?= admin_url('settings?group=company'); ?>" class="btn btn-default btn-xs btn-block">Company Settings</a>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td><strong>#2</strong></td>
                                                <td><strong>Currency (NGN ₦) &amp; VAT</strong></td>
                                                <td>
                                                    <?php $isNgn = !empty($currency->name) && strtoupper($currency->name) === 'NGN'; ?>
                                                    <span class="label <?= $isNgn ? 'label-success' : 'label-info'; ?>">
                                                        Base: <?= html_escape($currency->name ?? 'N/A'); ?>
                                                    </span>
                                                    <?php if ($has_vat_rate) : ?>
                                                        <span class="label label-success tw-ml-1">7.5% VAT Ready</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    Confirm your default billing currency (<code>NGN</code>) and statutory tax rate (<code>7.5%</code> VAT if applicable). Note: <em>Each client tenant workspace configures its own business currency inside their tenant portal.</em>
                                                </td>
                                                <td>
                                                    <a href="<?= admin_url('currencies'); ?>" class="btn btn-default btn-xs btn-block">Currencies</a>
                                                    <a href="<?= admin_url('taxes'); ?>" class="btn btn-default btn-xs btn-block tw-mt-1">Tax Rates</a>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td><strong>#3</strong></td>
                                                <td><strong>SMTP Email Delivery</strong></td>
                                                <td>
                                                    <span class="label <?= $has_smtp ? 'label-success' : 'label-danger'; ?>">
                                                        <?= $has_smtp ? 'Configured' : 'Needs SMTP'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    Active sender: <code><?= html_escape($smtp_email ?: 'None'); ?></code>.
                                                    Required for workspace welcome emails, password resets, verification links, and recurring SaaS invoices. Always send a test email after saving.
                                                </td>
                                                <td>
                                                    <a href="<?= admin_url('settings?group=email'); ?>" class="btn btn-default btn-xs btn-block">Email Settings</a>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td><strong>#4</strong></td>
                                                <td><strong>Payment Gateways</strong></td>
                                                <td>
                                                    <span class="label <?= $ready_gw_count > 0 ? 'label-success' : 'label-warning'; ?>">
                                                        <?= (int) $ready_gw_count; ?> / <?= count($gateway_status); ?> Ready
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php foreach ($gateway_status as $gw) : ?>
                                                        <span class="label <?= $gw['ready'] ? 'label-success' : 'label-default'; ?> tw-mr-1">
                                                            <?= html_escape($gw['label']); ?>: <?= $gw['ready'] ? 'Ready' : ($gw['module_active'] ? 'Off in Settings' : 'Inactive'); ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                    <div class="tw-mt-1 text-muted">Enter your Live/Test Secret &amp; Public Keys and set <strong>Active = Yes</strong> for Paystack, Flutterwave (Rave), RexPay, or Stripe.</div>
                                                </td>
                                                <td>
                                                    <a href="<?= admin_url('settings?group=payment_gateways'); ?>" class="btn btn-primary btn-xs btn-block">Gateway Keys</a>
                                                    <a href="<?= admin_url('modules'); ?>" class="btn btn-default btn-xs btn-block tw-mt-1">Check Modules</a>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td><strong>#5</strong></td>
                                                <td><strong>SaaS Pricing Packages</strong></td>
                                                <td>
                                                    <span class="label <?= $package_count >= 3 ? 'label-success' : ($package_count > 0 ? 'label-warning' : 'label-danger'); ?>">
                                                        <?= (int) $package_count; ?> Public Active
                                                    </span>
                                                </td>
                                                <td>
                                                    Your public <code>/pricing</code> page displays active, non-private packages from <strong>Q4I SaaS &rarr; Packages</strong>. If only 1 plan appears online, open Packages and click <strong>Load Q4I NGN Starter Plans</strong> (Starter, SME Growth, Agency).
                                                </td>
                                                <td>
                                                    <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/packages'); ?>" class="btn btn-success btn-xs btn-block">Manage Packages</a>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td><strong>#6</strong></td>
                                                <td><strong>Trial, Registration &amp; Cron</strong></td>
                                                <td>
                                                    <span class="label <?= $allow_register && $auto_trial ? 'label-success' : 'label-warning'; ?>">
                                                        <?= $allow_register ? 'Signup Open' : 'Signup Closed'; ?>
                                                    </span>
                                                    <span class="label <?= $cron_healthy ? 'label-success' : 'label-danger'; ?> tw-ml-1">
                                                        <?= $cron_healthy ? 'Cron OK' : 'Check Cron'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong>Allow Registration</strong> must be <em>Yes</em> under Customers Settings. <strong>Auto Trial</strong> &amp; <strong>Auto-create First Company</strong> are recommended <em>Yes</em> in Q4I SaaS General Settings.
                                                </td>
                                                <td>
                                                    <a href="<?= admin_url('settings?group=customers'); ?>" class="btn btn-default btn-xs btn-block">Customer Signup</a>
                                                    <a href="<?= admin_url('settings?group=' . PERFEX_SAAS_MODULE_WHITELABEL_NAME); ?>" class="btn btn-default btn-xs btn-block tw-mt-1">SaaS Settings</a>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td><strong>#7</strong></td>
                                                <td><strong>SEO, Sitemap &amp; Verification</strong></td>
                                                <td>
                                                    <span class="label <?= $has_robots && $has_og_image ? 'label-success' : 'label-warning'; ?>">
                                                        <?= $has_robots && $has_og_image ? 'Core SEO Live' : 'Partial SEO'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <code>/robots.txt</code>, dynamic <code>/sitemap.xml</code>, Schema.org JSON-LD, and <code>1200x630</code> social preview card are active.
                                                    Google Verification: <code><?= $google_verif !== '' ? 'Added' : 'Not Added Yet'; ?></code> |
                                                    Bing Verification: <code><?= $bing_verif !== '' ? 'Added' : 'Not Added Yet'; ?></code>.
                                                </td>
                                                <td>
                                                    <a href="<?= admin_url('settings?group=' . PERFEX_SAAS_MODULE_WHITELABEL_NAME); ?>" class="btn btn-info btn-xs btn-block">Edit SEO Tab</a>
                                                    <a href="<?= site_url('sitemap.xml'); ?>" target="_blank" class="btn btn-default btn-xs btn-block tw-mt-1">Test Sitemap</a>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- TAB 2: BASIC SETTINGS & SAFETY RULES -->
                            <div role="tabpanel" class="tab-pane <?= $tab === 'settings' ? 'active' : ''; ?>" id="q4i-tab-settings">
                                <div class="row">
                                    <div class="col-md-7">
                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <strong>Where Essential Settings Live (Two Sections)</strong>
                                            </div>
                                            <div class="panel-body">
                                                <p class="text-muted">
                                                    When you click <strong>Setup &rarr; Settings</strong>, Perfex opens <strong>Q4I SaaS settings</strong> by default. Use the left-hand Settings menu inside that screen to switch between <strong>Core CRM</strong> settings and <strong>Q4I SaaS</strong> settings:
                                                </p>

                                                <h5 class="tw-font-semibold mtop15">A. Perfex Core Basic Settings (Left Settings Navigation)</h5>
                                                <ul class="list-group">
                                                    <li class="list-group-item">
                                                        <strong>Company Information</strong> &mdash; Business name, phone, VAT/Tax number, and Invoice/Document logo.
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Localization</strong> &mdash; Date format, timezone (e.g., <code>Africa/Lagos</code>), and default language.
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Customers</strong> &mdash; Turn on <em>Allow primary contact to manage company</em> &amp; <em>Allow customers to register</em>, and choose default country (Nigeria).
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Email</strong> &mdash; SMTP host, port, username, password, and test email tool.
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Payment Gateways</strong> &mdash; API keys and test/live toggle for Paystack, Flutterwave, RexPay, and Stripe.
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Google (reCAPTCHA)</strong> &mdash; Optional anti-spam protection keys for public login, registration, and contact forms.
                                                    </li>
                                                </ul>

                                                <h5 class="tw-font-semibold mtop20">B. Q4I SaaS Settings Tabs (Inside Q4I SaaS Settings)</h5>
                                                <ul class="list-group">
                                                    <li class="list-group-item">
                                                        <strong>General</strong> &mdash; Safe controls: <em>Enable auto trial</em>, <em>Auto-create first company on signup</em>, <em>Overdue invoice suspension rules</em>, <em>Subdomain/Custom domain inputs on signup</em>, and <em>Client bridge</em>. Leave <code>Landing page URL</code> empty to keep serving your native Q4I dark landing theme.
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>SEO &amp; Meta</strong> &mdash; Customize homepage SEO title, meta description, keywords, social share OG image, and Google/Bing verification tokens.
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Modules</strong> &mdash; Rename modules shown to customers or set add-on upsell prices when customers buy extra modules in their billing portal.
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Services &amp; Marketplace</strong> &mdash; Optional one-time add-on services (e.g., Custom Onboarding, Data Migration).
                                                    </li>
                                                    <li class="list-group-item">
                                                        <strong>Miscellaneous</strong> &mdash; Set a <em>Demo Instance</em> (auto-reset timer), custom domain setup guide text shown to tenants, and client restriction rules (protecting existing Master clients).
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-5">
                                        <div class="panel panel-danger">
                                            <div class="panel-heading">
                                                <strong><i class="fa fa-exclamation-triangle tw-mr-1"></i> Danger Zones &mdash; Do Not Change Without Need</strong>
                                            </div>
                                            <div class="panel-body">
                                                <p>These settings control low-level server architecture. Changing them on a live system can break tenant logins or database provisioning:</p>
                                                <ul class="tw-pl-4" style="line-height:1.7;">
                                                    <li>
                                                        <strong>Integrations (cPanel / Plesk / MySQL Root)</strong><br />
                                                        <small class="text-muted">Only change if you move hosting servers or switch from shared single-DB multitenancy to cPanel/MySQL-per-tenant databases.</small>
                                                    </li>
                                                    <li class="tw-mt-2">
                                                        <strong>Tenant Seed &rarr; Shared Tables &amp; Sensitive Options</strong><br />
                                                        <small class="text-muted">Controls what base data new workspaces copy on creation. Never uncheck core Perfex tables or check sensitive Master keys like SMTP passwords or Stripe secrets.</small>
                                                    </li>
                                                    <li class="tw-mt-2">
                                                        <strong>Alternative Base Host &amp; Tenant Route ID</strong><br />
<?php $active_tenant_host = $tenant_host ?? $default_host; ?>
                                                        <small class="text-muted">Changing these alters existing workspace URLs (<code>*.<?= html_escape($active_tenant_host); ?></code>). Set once before onboarding paying customers.</small>
                                                    </li>
                                                    <li class="tw-mt-2">
                                                        <strong>Single Package Mode</strong><br />
                                                        <small class="text-muted">Keep <strong>No</strong> if you sell tiered plans (Starter, SME Growth, Agency). Only use <em>Yes</em> for one-plan custom pricing setups.</small>
                                                    </li>
                                                    <li class="tw-mt-2">
                                                        <strong>Setup &rarr; Modules &rarr; Uninstall</strong><br />
                                                        <small class="text-danger">Never click <em>Uninstall</em> on Q4I SaaS in production—it wipes SaaS module tables. Only use <em>Activate / Deactivate</em> if troubleshooting.</small>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: STAFF ACCESS & ROLES -->
                            <div role="tabpanel" class="tab-pane <?= $tab === 'roles' ? 'active' : ''; ?>" id="q4i-tab-roles">
                                <div class="alert alert-success">
                                    <strong>Why do YOU see so many items on your left menu right now?</strong><br />
                                    As a <strong>Super Administrator</strong>, Perfex shows every active module automatically. <strong>Regular Staff members NEVER see those extra menus</strong> unless their Role explicitly ticks those permissions!
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="panel panel-primary">
                                            <div class="panel-heading">
                                                <strong>Role 1: Operations &amp; Support Staff</strong>
                                            </div>
                                            <div class="panel-body">
                                                <p class="text-muted">Best for customer support reps helping tenants set up their CRM.</p>
                                                <p><strong>Allow ONLY:</strong></p>
                                                <ul>
                                                    <li><code>Q4I SaaS Dashboard</code> &rarr; View</li>
                                                    <li><code>Q4I SaaS Companies</code> &rarr; View, Create, Edit</li>
                                                    <li><code>Customers</code> &rarr; View, Edit</li>
                                                    <li><code>Support Tickets</code> &rarr; View, Edit</li>
                                                    <li><code>Leads</code> &rarr; View, Edit</li>
                                                </ul>
                                                <p class="text-danger"><strong>Keep UNCHECKED:</strong></p>
                                                <ul class="tw-mb-0">
                                                    <li><code>Q4I SaaS Settings</code> &amp; <code>Packages</code></li>
                                                    <li><code>Settings</code>, <code>Modules</code>, <code>Staff/Roles</code></li>
                                                    <li>All 10 vertical modules (Restaurant, Clinic, etc.)</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="panel panel-info">
                                            <div class="panel-heading">
                                                <strong>Role 2: Billing &amp; Growth Manager</strong>
                                            </div>
                                            <div class="panel-body">
                                                <p class="text-muted">Best for finance/marketing staff handling plans, coupons, affiliates &amp; invoices.</p>
                                                <p><strong>Allow ONLY:</strong></p>
                                                <ul>
                                                    <li><code>Q4I SaaS Dashboard</code> &rarr; View (also unlocks SaaS Analytics)</li>
                                                    <li><code>Q4I SaaS Packages</code> &rarr; View, Create, Edit</li>
                                                    <li><code>Q4I SaaS Companies</code> &rarr; View</li>
                                                    <li><code>Invoices</code> &amp; <code>Payments</code> &rarr; View, Create, Edit</li>
                                                    <li><code>Customers</code> &amp; <code>Reports</code> &rarr; View</li>
                                                </ul>
                                                <p class="text-danger"><strong>Keep UNCHECKED:</strong></p>
                                                <ul class="tw-mb-0">
                                                    <li><code>Q4I SaaS Settings</code> (protects server/DB config &amp; SEO)</li>
                                                    <li><code>Q4I SaaS Companies</code> &rarr; Delete</li>
                                                    <li><code>Modules</code> &amp; <code>API User</code></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <strong>Role 3: Internal Company Staff (No SaaS)</strong>
                                            </div>
                                            <div class="panel-body">
                                                <p class="text-muted">Best for staff working on Q4I Limited's own internal CRM projects without seeing SaaS admin tools.</p>
                                                <p><strong>Allow ONLY:</strong></p>
                                                <ul>
                                                    <li><code>Projects</code>, <code>Tasks</code>, <code>Leads</code>, <code>Estimates</code>, <code>Expenses</code> as needed</li>
                                                    <li>Optional: <code>Q4I Chat</code> / <code>Mailbox</code></li>
                                                </ul>
                                                <p class="text-danger"><strong>Keep UNCHECKED:</strong></p>
                                                <ul class="tw-mb-0">
                                                    <li>ALL 5 <code>Q4I SaaS ...</code> permission groups &mdash; the entire Q4I SaaS menu will disappear for them!</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="panel panel-warning tw-mt-4">
                                    <div class="panel-body">
                                        <h5 class="tw-mt-0 tw-font-semibold">How to Clean Up Your Own Super Admin Sidebar Safely</h5>
                                        <ol class="tw-mb-2">
                                            <li>Open <a href="<?= admin_url('modules'); ?>"><strong>Setup &rarr; Modules</strong></a>.</li>
                                            <li>Click <strong>Deactivate</strong> (never Uninstall) on any of the 10 vertical modules (e.g. <em>Church, Clinic, Salon, Lounge</em>) that Q4I Limited does not need in your own Master Admin account. <strong>Subscribers still receive them inside their tenant workspaces</strong> whenever assigned to a SaaS Package.</li>
                                            <li>Use <a href="<?= admin_url('roles'); ?>"><strong>Setup &rarr; Roles</strong></a> and <a href="<?= admin_url('staff'); ?>"><strong>Setup &rarr; Staff</strong></a> to assign Roles #1, #2, or #3 above to team members. Ensure <em>Administrator</em> checkbox stays unchecked for delegated staff!</li>
                                        </ol>
                                        <div class="tw-flex tw-gap-2">
                                            <a href="<?= admin_url('roles'); ?>" class="btn btn-primary btn-xs">Open Setup &rarr; Roles</a>
                                            <a href="<?= admin_url('staff'); ?>" class="btn btn-default btn-xs">Open Setup &rarr; Staff</a>
                                            <a href="<?= admin_url('modules'); ?>" class="btn btn-default btn-xs">Open Setup &rarr; Modules</a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 4: SEO & GROWTH GUIDE -->
                            <div role="tabpanel" class="tab-pane <?= $tab === 'seo' ? 'active' : ''; ?>" id="q4i-tab-seo">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="panel panel-default">
                                            <div class="panel-heading"><strong>What Technical SEO Is Already Built In</strong></div>
                                            <div class="panel-body">
                                                <ul>
                                                    <li><strong>Clean Canonical URLs</strong> on every marketing &amp; legal page (automatically strips referral/UTM tracking query strings).</li>
                                                    <li><strong>Dynamic XML Sitemap</strong> at <a href="<?= site_url('sitemap.xml'); ?>" target="_blank"><code><?= html_escape(site_url('sitemap.xml')); ?></code></a>.</li>
                                                    <li><strong>Crawler Rules</strong> at <a href="<?= base_url('robots.txt'); ?>" target="_blank"><code><?= html_escape(base_url('robots.txt')); ?></code></a> (allows CSS/JS/OG images; blocks <code>/admin/</code>, <code>/clients/</code>, <code>/application/</code>, and password-reset tokens).</li>
                                                    <li><strong>Noindex Protection</strong> on <code>Login</code>, <code>Forgot Password</code>, and <code>Reset Password</code> pages so Google only indexes commercial pages.</li>
                                                    <li><strong>Schema.org JSON-LD Structured Data</strong> (<code>Organization</code> with Nigeria &amp; US offices + VAT 31592617 + 5 official social links, <code>SoftwareApplication</code> with live pricing offers, <code>FAQPage</code>, <code>ItemList</code> for all 10 industry suites, and <code>BreadcrumbList</code>).</li>
                                                    <li><strong>1200&times;630 Social Share Card</strong> for crisp WhatsApp, LinkedIn, Instagram/Threads, Facebook, and X previews.</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="panel panel-default">
                                            <div class="panel-heading"><strong>Submit Site to Google &amp; Bing (5 Minutes)</strong></div>
                                            <div class="panel-body">
                                                <ol>
                                                    <li>Go to <a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer">Google Search Console</a> and add URL prefix <code><?= html_escape(rtrim(site_url('/'), '/')); ?></code>.</li>
                                                    <li>Select <strong>HTML Tag</strong> verification and copy ONLY the token inside <code>content="..."</code>.</li>
                                                    <li>Open <a href="<?= admin_url('settings?group=' . PERFEX_SAAS_MODULE_WHITELABEL_NAME); ?>"><strong>Q4I SaaS &rarr; Settings &rarr; SEO &amp; Meta</strong></a>, paste the token into <strong>Google Verification Code</strong>, and click <strong>Save Settings</strong>.</li>
                                                    <li>Click <strong>Verify</strong> in Google Search Console, then open <strong>Sitemaps</strong> and submit: <code>sitemap.xml</code>.</li>
                                                    <li>Use <strong>Q4I SaaS &rarr; Coupons</strong> and <strong>Affiliates</strong> in the sidebar to run promo codes and partner commissions without editing code.</li>
                                                </ol>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 5: DAILY OPS, DNS & CRON -->
                            <div role="tabpanel" class="tab-pane <?= $tab === 'ops' ? 'active' : ''; ?>" id="q4i-tab-ops">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="panel panel-default">
                                            <div class="panel-heading"><strong>Common Daily Tasks</strong></div>
                                            <div class="panel-body">
                                                <ul>
                                                    <li><strong>Edit Plan Prices or Trial Days:</strong> Go to <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/packages'); ?>">Q4I SaaS &rarr; Packages</a> &rarr; Edit package &rarr; Save. The public pricing page updates immediately.</li>
                                                    <li><strong>View or Troubleshoot a Customer Workspace:</strong> Go to <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/companies'); ?>">Q4I SaaS &rarr; Tenants</a>. You can deploy pending workspaces, suspend overdue accounts, inspect their subdomain URL, or reset deployment state.</li>
                                                    <li><strong>Track MRR, Trials &amp; Churn:</strong> Go to <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/analytics'); ?>">Q4I SaaS &rarr; SaaS Analytics</a>.</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="panel panel-default">
                                            <div class="panel-heading"><strong>Server DNS, Wildcard SSL &amp; Cron Checklist</strong></div>
                                            <div class="panel-body">
                                                <ul>
<?php $active_tenant_host = $tenant_host ?? $default_host; ?>
                                                    <li><strong>Wildcard DNS:</strong> Ensure your DNS has an <code>A</code> record for <code>*.<?= html_escape($active_tenant_host); ?></code> pointing to your VPS IP so tenant subdomains (<code>company.<?= html_escape($active_tenant_host); ?></code>) resolve.</li>
                                                    <li><strong>Wildcard SSL:</strong> Issue a Let's Encrypt wildcard SSL certificate covering <code><?= html_escape($default_host); ?></code> and <code>*.<?= html_escape($active_tenant_host); ?></code> (usually requires DNS-01 verification).</li>
                                                    <li><strong>Cron Job (Required every 5 mins):</strong> Must run automatically on your VPS for auto-deployment, trial expiry emails, and recurring SaaS invoices:<br />
                                                        <code>*/5 * * * * php /var/www/q4iltd_com_usr/data/www/crm.q4iltd.com/index.php cron/index >/dev/null 2>&amp;1</code>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
