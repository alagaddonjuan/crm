<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Return structured comprehensive documentation chapters for Q4I CRM's public Help & User Guide.
 * Every module, screen, navigation path, workflow, and self-service troubleshooting check
 * matches actual Q4I CRM capabilities so customers and staff can resolve daily tasks independently.
 *
 * @return array
 */
function perfex_saas_q4i_landing_guide_sections()
{
    return [
        [
            'id'      => 'getting-started',
            'badge'       => 'Chapter 1',
            'short_title' => 'Workspaces & Domains',
            'icon'    => 'fa-regular fa-rocket',
            'title'   => 'Getting Started, Workspaces & Domains',
            'summary' => 'Launch your workspace, sign in to Staff vs. Client portals, invite team members with role permissions, and map custom domains.',
            'items'   => [
                [
                    'title'   => 'Launching a New Workspace & 14-Day Free Trial',
                    'path'    => 'Public Landing -> Start Free Trial (/authentication/register)',
                    'summary' => 'Provision an isolated database, workspace URL, and chosen industry suite in under 60 seconds.',
                    'steps'   => [
                        'Click Start Free Trial and select a plan (Starter, SME Growth, Agency, or Lifetime/Enterprise) plus your primary industry vertical.',
                        'Enter your organization name, preferred subdomain (e.g. yourcompany.q4iltd.com), administrator email, and password.',
                        'Wait for automatic provisioning to complete; your workspace Admin dashboard opens at yourcompany.q4iltd.com/admin while customer portals live at /clients.',
                    ],
                    'tip'     => 'Subdomains are ready immediately over HTTPS. Start with your primary vertical—Agency plans allow switching or unlocking up to 3 workspaces and all 10 suites.',
                ],
                [
                    'title'   => 'Company Profile, Logo, Currency & Email (SMTP) Setup',
                    'path'    => 'CRM Admin -> Setup -> Settings -> Company / Finance / Email',
                    'summary' => 'Configure your company name, invoice logo, default currency (NGN, USD, GBP), and outbound transactional SMTP so invoices and alerts deliver reliably.',
                    'steps'   => [
                        'Open Setup -> Settings -> Company to upload your Company Logo (light header/PDFs), Company Logo Dark (dark navbar), Favicon, legal address, phone, and VAT/TIN.',
                        'Under Setup -> Settings -> Finance -> Currencies, verify NGN (or your base currency) is marked as Default.',
                        'Under Setup -> Settings -> Email, enter your SMTP host, port, TLS/SSL mode, email address, and password, then click Send Test Email to verify delivery before emailing customers.',
                    ],
                    'tip'     => 'Never leave SMTP unconfigured on a new tenant—invoice PDFs, password resets, and task notifications rely on a working SMTP configuration.',
                ],
                [
                    'title'   => 'Staff Accounts, Roles & Hiding Extra Sidebar Menus',
                    'path'    => 'CRM Admin -> Setup -> Staff & Setup -> Roles',
                    'summary' => 'Prevent staff confusion by giving each role access only to the modules they use daily.',
                    'steps'   => [
                        'Create department roles in Setup -> Roles (e.g., Cashier, Kitchen Chef, Accountant, Audit Partner, Sales Rep, Support Agent).',
                        'Tick only the View, Create, Edit, Approve, or Delete permissions needed for that role.',
                        'Add staff members under Setup -> Staff and assign each person a role; administrators see everything while regular staff only see modules permitted by their role.',
                    ],
                    'tip'     => 'Use Staff Roles rather than making everyone an Administrator—Accounting Audit Sign-Off and Restaurant Cash Controls enforce maker-checker separation based on these roles.',
                ],
                [
                    'title'   => 'Linking a Custom Business Domain',
                    'path'    => 'Client Portal -> Workspace Settings -> Custom Domain',
                    'summary' => 'Replace yourcompany.q4iltd.com with your own domain (e.g. crm.yourbusiness.com or app.yourbusiness.com) on SME Growth and Agency plans.',
                    'steps'   => [
                        'In your domain registrar DNS panel, add an A Record pointing to the server IP address shown in your portal, or a CNAME pointing crm/app to your workspace subdomain.',
                        'Wait for DNS propagation (usually 10–60 minutes, up to 24 hours globally).',
                        'Save the custom domain in your Client Portal and wait for automatic/admin approval and SSL activation.',
                    ],
                    'tip'     => 'Disable Cloudflare orange-cloud proxying until initial SSL validation completes if your registrar uses proxied DNS.',
                ],
            ],
        ],
        [
            'id'      => 'core-crm',
            'badge'       => 'Chapter 2',
            'short_title' => 'Core CRM & Support',
            'icon'    => 'fa-regular fa-users',
            'title'   => 'Core CRM: Leads, Clients, Sales, Projects & Support',
            'summary' => 'Daily operating methods for capturing leads, converting proposals and estimates into paid invoices, managing projects/tasks, and running customer support.',
            'items'   => [
                [
                    'title'   => 'Leads Pipeline, Kanban View & Web-to-Lead Forms',
                    'path'    => 'Sidebar -> Leads & Setup -> Leads -> Web to Lead',
                    'summary' => 'Track every prospect from initial inquiry to qualified customer without losing follow-ups.',
                    'steps'   => [
                        'Add inquiries manually in Leads -> New Lead or import CSV spreadsheets in Leads -> Import Leads.',
                        'Toggle the Kanban icon to drag leads visually across custom statuses (New, Contacted, Proposal Sent, Won).',
                        'Build public Web-to-Lead embed forms under Setup -> Leads -> Web to Lead so website visitors drop directly into your CRM pipeline.',
                        'Open any qualified lead and click Convert to Customer once they are ready for proposals or invoicing.',
                    ],
                    'tip'     => 'Use Custom Pipeline Statuses (si_custom_status) to tailor stage names and colors to your business sales funnel.',
                ],
                [
                    'title'   => 'Customers, Contacts & Portal Access',
                    'path'    => 'Sidebar -> Customers',
                    'summary' => 'Maintain a 360-degree record of every organization, contact person, invoice balance, project, contract, and support ticket.',
                    'steps'   => [
                        'Click Customers -> New Customer to store billing/shipping details, tax/VAT number, currency, and customer group.',
                        'Inside the Contacts tab of a customer profile, add one or more contacts and choose which Portal permissions (Invoices, Projects, Tickets, Proposals) they can view when logging in at /clients.',
                        'Switch between Profile tabs (Notes, Vault, Invoices, Payments, Estimates, Subscriptions, Expenses, Tasks) for full account visibility.',
                    ],
                    'tip'     => 'Use Statement inside a customer profile to generate and email a full running ledger PDF of invoices and payments.',
                ],
                [
                    'title'   => 'Proposals -> Estimates -> Invoices -> Subscriptions & Credit Notes',
                    'path'    => 'Sidebar -> Sales & Sidebar -> Subscriptions',
                    'summary' => 'Move smoothly from pitch to collected revenue with automated numbering, tax lines, and online payment links.',
                    'steps'   => [
                        'Create a Proposal with rich scope descriptions and line items; customers can accept and sign directly from their public link.',
                        'Click Convert -> Estimate or Convert -> Invoice to pull all line items across with one click—no re-typing.',
                        'Configure Recurring Invoices (weekly, monthly, yearly) or Stripe/Paystack Subscriptions for retainer billing.',
                        'Issue Credit Notes for refunds/adjustments and apply them cleanly against open invoices.',
                    ],
                    'tip'     => 'Pre-save frequently sold products and services under Sales -> Items so staff insert standardized prices and VAT rates instantly.',
                ],
                [
                    'title'   => 'Contracts, Projects, Tasks, Support Tickets & Knowledge Base',
                    'path'    => 'Sidebar -> Contracts / Projects / Tasks / Support / Knowledge Base',
                    'summary' => 'Deliver client projects on time, track staff timesheets, collect e-signatures, and deflect repeat customer questions.',
                    'steps'   => [
                        'Contracts: Send digital agreements with expiration reminders and built-in e-signature capture.',
                        'Projects & Tasks: Break deliverables into Milestones and Tasks, assign staff followers, log billable timers, and attach files.',
                        'Support Tickets: Enable email-to-ticket piping under Setup -> Support -> Departments or let clients log tickets from /clients.',
                        'Knowledge Base & Surveys: Publish public/internal help articles in Knowledge Base and send post-delivery feedback forms via Surveys.',
                    ],
                    'tip'     => 'Use Goals (Revenue & KPI Goals) to monitor monthly sales targets and Exports (Data Exports) to extract CSV/PDF reports anytime.',
                ],
            ],
        ],
        [
            'id'      => 'billing-payments',
            'badge'       => 'Chapter 3',
            'short_title' => 'Billing & E-Invoicing',
            'icon'    => 'fa-regular fa-credit-card',
            'title'   => 'Payment Gateways, Expenses & Electronic Invoicing',
            'summary' => 'Accept NGN & multi-currency online payments via Paystack, Flutterwave, RexPay, and Stripe while tracking business expenses.',
            'items'   => [
                [
                    'title'   => 'Configuring Paystack, Flutterwave (Rave), RexPay & Stripe',
                    'path'    => 'Setup -> Settings -> Payment Gateways',
                    'summary' => 'Enable instant card, bank transfer, USSD, and wallet checkout directly on invoices, deposits, and booking pages.',
                    'steps'   => [
                        'Open Setup -> Settings -> Payment Gateways and choose the tab for Paystack, Flutterwave (Rave), RexPay, or Stripe.',
                        'Paste your Live Secret Key and Public Key from your payment provider dashboard, set Active = Yes, and select accepted currencies (e.g. NGN, USD).',
                        'Copy any webhook URL displayed on the gateway tab back into your payment provider dashboard for automatic instant settlement marking.',
                        'Verify on an existing invoice: select the allowed payment modes under Invoice Payment Modes and click View Invoice as Client to confirm the Pay Now button appears.',
                    ],
                    'tip'     => 'Test with gateway Test/Sandbox keys on a dummy ₦500 invoice first, then switch to Live keys before inviting customers.',
                ],
                [
                    'title'   => 'Expenses, Recurring Bills & E-Invoicing (Q4I e-Invoice)',
                    'path'    => 'Sidebar -> Expenses & Setup -> Settings -> E-Invoice',
                    'summary' => 'Record vendor receipts, billable project expenses, and compliant structured e-invoices.',
                    'steps'   => [
                        'Log supplier bills under Expenses -> Record Expense, attach receipt scans, and mark expenses as Billable to re-invoice the client directly.',
                        'Use Q4I e-Invoice tools when structured machine-readable invoice formats or FIRS/tax export payloads are required by enterprise or statutory buyers.',
                    ],
                    'tip'     => 'If you also enable Q4I Accounting, Tax & Audit, you can scan expense receipts automatically with AI OCR instead of typing line items.',
                ],
            ],
        ],
        [
            'id'      => 'comms-office',
            'badge'       => 'Chapter 4',
            'short_title' => 'Email, WhatsApp & Sheets',
            'icon'    => 'fa-regular fa-comments',
            'title'   => 'Email CRM, WhatsApp, Team Chat, Cloud Sheets & QR Tools',
            'summary' => 'Run staff inbox/SMTP email with AI drafting, live WhatsApp conversations, internal team messaging, spreadsheets, assets, and dynamic QR/API tools.',
            'items'   => [
                [
                    'title'   => 'Q4I Email CRM (Mailbox) — Setup, Threading & AI Drafting',
                    'path'    => 'Sidebar -> Mailbox -> Settings / Inbox / Compose',
                    'summary' => 'Read, reply, reply-all, attach files, assign emails to Leads/Customers/Tasks, and draft replies with AI inside the CRM.',
                    'steps'   => [
                        'Open Mailbox -> Settings and enter your personal or department IMAP host (port 993 SSL), SMTP host (port 465/587), username, and app password.',
                        'Click Test Connection, save settings, and click Sync Emails to pull recent folders.',
                        'Open any thread to read rich HTML emails safely, toggle Trust External Images when viewing remote logos, use Reply / Reply All / Forward, or click AI Summary / AI Draft to generate replies.',
                        'Assign incoming customer threads directly to a Customer, Lead, Task, or Ticket using the panel actions at the bottom of the email view.',
                    ],
                    'tip'     => 'Set up your personal HTML Email Signature under Mailbox -> Settings and keep external signature banner images hosted on HTTPS with absolute URLs.',
                ],
                [
                    'title'   => 'Q4I WhatsApp Chat & Internal Team Chat (prchat)',
                    'path'    => 'Sidebar -> WhatsApp / Chat Icon',
                    'summary' => 'Respond to customers on WhatsApp inside the CRM and collaborate privately across internal staff channels.',
                    'steps'   => [
                        'Configure your WhatsApp Cloud API / provider credentials in WhatsApp settings and assign staff permissions for viewing/replying.',
                        'Use Team Chat (Q4 Chat / prchat) for real-time 1-on-1 staff messages, department channels, file sharing, and quick announcements without cluttering external emails.',
                    ],
                    'tip'     => 'Keep internal discussions in Team Chat or Task Comments so customer email threads remain clean.',
                ],
                [
                    'title'   => 'Cloud Spreadsheets, Dynamic QR/NFC, Assets & Comms API Bridge',
                    'path'    => 'Sidebar -> Spreadsheet Online / Dynamic QR & NFC / AssetCentral / Q4I API',
                    'summary' => 'Replace scattered Google Sheets, asset trackers, static QR codes, and external USSD/portal connectors.',
                    'steps'   => [
                        'Cloud Spreadsheets (spreadsheet_online): Create shared workbooks, share view/edit permissions with selected staff/clients, and organize folders.',
                        'Fixed Assets (AssetCentral): Track company laptops, kitchen equipment, vehicles, serial numbers, check-outs, and audits.',
                        'Dynamic QR & NFC: Create editable short links and printable QR codes whose destination URL can be updated later without reprinting flyers.',
                        'Q4I Comms API Bridge (q4i_api): Generate authenticated REST API keys for external USSD menus, custom checkout portals, and billing lookups.',
                    ],
                    'tip'     => 'Review API credentials regularly under Q4I API and rotate keys immediately if an external integration is decommissioned.',
                ],
            ],
        ],
        [
            'id'      => 'social-publishing',
            'badge'       => 'Chapter 5',
            'short_title' => 'Social & AI Video',
            'icon'    => 'fa-regular fa-share-nodes',
            'title'   => 'Social Media Publisher, AI Video & Analytics',
            'summary' => 'Connect Facebook, Instagram, Threads, TikTok, X, YouTube & LinkedIn to publish posts/carousels/videos, track growth KPIs, and generate AI campaigns.',
            'items'   => [
                [
                    'title'   => 'Connecting Social Accounts via OAuth',
                    'path'    => 'Sidebar -> Social Analytics -> Settings & Accounts',
                    'summary' => 'Link client or brand social channels using official API integrations in one workspace.',
                    'steps'   => [
                        'Open Social Analytics -> Settings, choose the platform tab (Facebook, Instagram, Threads, TikTok, X, YouTube, LinkedIn), and enter your App Client ID/Key, Secret, and exact Redirect URI shown.',
                        'Go to Social Analytics -> Accounts -> Connect Account, authorize the workspace permissions, and select which Pages/Profiles to monitor.',
                        'Schedule automated metric syncs or trigger manual sync anytime; expiring OAuth tokens refresh automatically via cron.',
                    ],
                    'tip'     => 'For TikTok Content Posting API, remember to verify your domain inside TikTok Developers if using Direct Post photo/video publishing, or connect Read-Only Analytics first while review completes.',
                ],
                [
                    'title'   => 'AI Post & Video Composer, Audio Mixing & Inbox Draft Mode',
                    'path'    => 'Sidebar -> Social Analytics -> Publisher',
                    'summary' => 'Create captions, multi-photo carousels, Reels/Shorts, and TikTok videos from one screen—either publish immediately, schedule, or queue carefully.',
                    'steps'   => [
                        'Choose target connected accounts and pick your post format (Standard Post, Single Image, Multi-Photo Carousel, Video, Reel, or Story).',
                        'Use the AI Post Generator or AI Video workflow to craft captions, scripts, and audio mixes synced to your brand offer.',
                        'For TikTok, optionally enable TikTok Draft / Inbox Mode to push the rendered video privately into your TikTok app Inbox so you can add trending sounds manually before publishing.',
                        'To pause or cancel automated repeat/scheduled campaigns, open the Publisher Scheduled/Queue list and mark inactive or delete pending jobs.',
                    ],
                    'tip'     => 'Always check platform preview character limits (e.g. Threads <= 500 chars) before queuing cross-channel campaigns.',
                ],
            ],
        ],
        [
            'id'      => 'hr-inventory',
            'badge'       => 'Chapter 6',
            'short_title' => 'HR, Payroll & Stock',
            'icon'    => 'fa-regular fa-boxes-stacked',
            'title'   => 'HR, Attendance, Payroll & Warehouse Inventory',
            'summary' => 'Onboard employees, record attendance/leave, run monthly payroll with deductions, and manage stock batches across warehouses.',
            'items'   => [
                [
                    'title'   => 'Employee Onboarding, Attendance & Payroll Runs (hrm / hr_payroll)',
                    'path'    => 'Sidebar -> HRM / HR Payroll',
                    'summary' => 'Manage contracts, hybrid/remote attendance, leave approvals, salary structures, statutory PAYE/Pension deductions, and monthly payslips.',
                    'steps'   => [
                        'Create staff employment profiles, bank details, salaries, and tax IDs in HRM & HR Payroll -> Employees.',
                        'Review daily Clock-In / Attendance logs and approve employee Leave Requests before payroll cutoff.',
                        'Under HR Payroll -> Payslips, generate the monthly payroll run, verify allowances/deductions, confirm payment, and release downloadable payslips.',
                    ],
                    'tip'     => 'On Restaurant setups, staff clock-in times inside Restaurant Operations HR can link with payroll reviews and shift schedules.',
                ],
                [
                    'title'   => 'Warehouse Stock, Import/Export & Loss Adjustments (warehouse)',
                    'path'    => 'Sidebar -> Inventory (Warehouse)',
                    'summary' => 'Track SKUs, warehouses, purchase receipts, stock issues, transfers, and inventory audits.',
                    'steps'   => [
                        'Define Commodity Groups, Units of Measure, and Warehouses under Inventory -> Settings.',
                        'Import opening stock balances via Excel or record Goods Received Notes when supplier shipments arrive.',
                        'Record Stock Loss & Adjustments with approval notes for damaged or expired stock.',
                    ],
                    'tip'     => 'Activate Warehouse Ingredient Recipe (BOM) mode in Restaurant Settings to deduct raw inventory automatically every time a plated dish sells on POS.',
                ],
            ],
        ],
        [
            'id'      => 'accounting-suite',
            'badge'       => 'Chapter 7',
            'short_title' => 'Accounting, Tax & Audit',
            'icon'    => 'fa-regular fa-calculator',
            'title'   => 'Accounting, Tax & Audit Practice Suite (q4i_accounting)',
            'summary' => 'End-to-end guide for multi-client IFRS general ledgers, Excel statement mapping, AI receipt OCR, 3-way bank reconciliation, 2026 NTA tax computation, audit workpapers & client PBC portals.',
            'items'   => [
                [
                    'title'   => 'Firm Operating Modes & Hybrid AI Tokens (BYOK vs. Credits)',
                    'path'    => 'Accounting, Tax & Audit -> Firm Modes & Setup / AI Tokens & BYOK',
                    'summary' => 'Tailor sidebar complexity to your practice model and choose how AI features run.',
                    'steps'   => [
                        'Open Firm Modes & Setup (/admin/q4i_accounting/settings) and select Mode 1 (Solo Bookkeeper), Mode 2 (Tax Consultancy Firm), or Mode 3 (Full Statutory Audit Firm ICAN/ACCA to reveal Audit & PBC Workpapers).',
                        'Open AI Tokens & BYOK (/admin/q4i_accounting/ai_credits): either enter your own Google Gemini / OpenAI API key for zero-markup execution, or click Buy Credit Pack to pay via Perfex invoice and top up Managed AI Credits.',
                    ],
                    'tip'     => 'Low-balance alerts appear automatically when Managed Credits drop below your configured threshold.',
                ],
                [
                    'title'   => 'Client Entities, TIN/CAC Vault & Public PBC Client Portal',
                    'path'    => 'Accounting -> Client Entities & TINs & Public URL (/tax/portal/<token>)',
                    'summary' => 'Manage multiple client companies inside one practice portal and let clients upload documents securely without full admin logins.',
                    'steps'   => [
                        'Add each client under Client Entities & TINs with TIN, RC Number, Tax Office, Turnover Tier, Fiscal Year-End, and monthly retainer.',
                        'Copy the generated unique Client Portal link (/tax/portal/<token>) and share it with the client (or print/share via QR).',
                        'Clients use that portal to view upcoming tax filings, upload PBC audit documents/PDFs directly, and send notes to their engagement team.',
                    ],
                    'tip'     => 'Partner reviewers can inspect client-uploaded files and resolve portal notes from Audit & PBC Workpapers.',
                ],
                [
                    'title'   => 'IFRS General Ledger, COA & Maker-Checker Journals',
                    'path'    => 'Accounting -> General Ledger & COA',
                    'summary' => 'Enforce clean double-entry accounting with period locking and three-stage journal approval.',
                    'steps'   => [
                        'Select an active Client Entity and click Seed Default IFRS Chart of Accounts (Assets, Liabilities, Equity, Revenue, Expenses), or add custom GL accounts.',
                        'Post a Draft Journal ensuring total Debits equal Credits, then advance through Maker Submitted -> Checker Reviewed -> Partner Approved.',
                        'Lock closed financial periods (Lock Period) to prevent backdated edits once statements are finalized.',
                    ],
                    'tip'     => 'Only reverse approved journals via Reversal Journal (never delete posted audit history).',
                ],
                [
                    'title'   => 'Bank & Excel Mapper, AI Receipt OCR & 3-Way Bank Reconciliation',
                    'path'    => 'Accounting -> Bank & Excel Mapper / Receipt & Invoice OCR / Bank Rec Queue',
                    'summary' => 'Ingest statements, digitize paper receipts with AI, and reconcile cashbooks in seconds.',
                    'steps'   => [
                        'Excel Mapper: Upload client .xlsx or .csv bank statements, preview detected columns (Date, Description, Debit, Credit, Reference), save reusable mapping rules, and import batches.',
                        'Receipt OCR: Upload photos/PDFs, capture straight from mobile camera, or click Pull Mailbox Forwarded Receipts. Run AI Extraction to parse vendor, TIN, VAT/WHT, net/gross totals, and post to a GL voucher.',
                        'Bank Rec Queue: Run Auto-Match against open invoices/journals, Bulk Confirm exact Green matches, and post bank charges or interest as reconciling adjustments.',
                    ],
                    'tip'     => 'Standardize recurring bank fee descriptions in Reconciliation Rules so future monthly imports auto-categorize cleanly.',
                ],
                [
                    'title'   => '2026 NTA Tax Engine, Compliance Radar, Credit Packs & Audit Binder',
                    'path'    => 'Accounting -> 2026 NTA Tax & TCC / Tax Radar / Credit & Feasibility / Audit & PBC / CAMA Log',
                    'summary' => 'Compute Nigerian taxes under 2026 Nigeria Tax Act (NTA) bands, track statutory deadlines, model loans/feasibility, and export complete audit binders.',
                    'steps'   => [
                        '2026 NTA Tax & TCC: Compute CIT, VAT, WHT, and PIT under seeded NTA 2026 bands (first ₦800k exempt up to 25% top band) and archive Tax Clearance Certificates in the TCC Vault.',
                        'Tax Radar: Log monthly VAT/PAYE/WHT/CIT deadlines, convert filing retainers into Perfex Invoices, and mark Filed with TaxPro-Max receipt references.',
                        'Credit & Feasibility: Build bankable cashflow/credit pack schedules and export formatted .xlsx workbooks.',
                        'Audit Binder & CAMA Log: Manage PBC workpaper checklists (Prepared -> Checked -> Partner Signed Off), export a full .zip Audit Binder, and review immutable compliance logs under CAMA & Audit Log.',
                    ],
                    'tip'     => 'Use Maker / Checker / Partner Approver role capabilities in Setup -> Roles so junior preparers cannot self-approve final audit sign-offs.',
                ],
            ],
        ],
        [
            'id'      => 'restaurant-erp',
            'badge'       => 'Chapter 8',
            'short_title' => 'Restaurant & POS ERP',
            'icon'    => 'fa-regular fa-utensils',
            'title'   => 'Restaurant & Multi-Branch Hospitality ERP (q4i_restaurant)',
            'summary' => 'Complete operations manual covering Offline PWA POS, Tables & Public QR Dining, KDS, Multi-Branch Strong Room & Yield, Petty Cash Imprest, Night Audit GL, Rider COD & Executive AI.',
            'items'   => [
                [
                    'title'   => 'Venue Modes, QR Behavior & Multi-Branch Switching',
                    'path'    => 'Restaurant & Kitchen -> Operating Mode & Setup / Branches & Finance',
                    'summary' => 'Adapt the interface in 1 click to Counter Fast-Food, Full Dine-In, or Restaurant + VIP Lounge, and switch outlets live.',
                    'steps'   => [
                        'Open Operating Mode & Setup (/admin/q4i_restaurant/settings) to select Venue Mode (Counter / Dine-In / Lounge Ready), QR Menu mode (View-Only, Pay Waiter Later, or Instant Pay-Before-Kitchen), Billing Mode (Standalone or Perfex Invoice Sync), and Stock Mode (Simple Portion vs. Warehouse BOM).',
                        'Open Branches & Finance to manage multiple branches plus the central Hub Strong Room.',
                        'Use the Branch dropdown in the top banner on any Restaurant screen to switch active branch context immediately.',
                    ],
                    'tip'     => 'In Counter mode, the floor table map is hidden automatically to keep fast-food checkout clutter-free.',
                ],
                [
                    'title'   => 'Touch POS Terminal & Offline PWA Mode',
                    'path'    => 'Restaurant & Kitchen -> POS Terminal (/admin/q4i_restaurant/pos)',
                    'summary' => 'Take orders rapidly by category/station, split payments across Cash/POS/Transfer, and keep selling even when internet drops.',
                    'steps'   => [
                        'Filter dishes by category or prep station (Kitchen, Grill, Bar, Bakery), tap items into the ticket, assign a Table or Takeaway/Delivery customer, and fire to Kitchen or Settle Payment.',
                        'Supports partial/split payments (e.g. half Cash + half Bank Transfer/POS) and Manager Void PIN protection on canceled items.',
                        'Offline PWA: When internet disconnects, the top badge flips offline and orders queue safely in browser IndexedDB storage; once connectivity returns, queued orders sync automatically to the CRM.',
                    ],
                    'tip'     => 'Install the POS page as an app shortcut from Chrome/Edge on counter tablets for full-screen kiosk speed.',
                ],
                [
                    'title'   => 'Floor Tables, Public QR Self-Ordering (/dine) & Kitchen Display (KDS)',
                    'path'    => 'Restaurant -> Tables & QR Map / Kitchen Display (KDS) & Public URL (/dine)',
                    'summary' => 'Print table QR cards, accept direct table orders, fire live tickets to prep stations, and catch bad dining feedback instantly.',
                    'steps'   => [
                        'Configure zones (Main Dining, Patio, VIP Lounge, Bar) and tables under Tables & QR Map, then click Print QR to generate table tent cards.',
                        'Guests scan a table QR (/dine/<table>) to browse live menu availability, place self-orders (or pay online via Paystack/Flutterwave/RexPay before kitchen firing), and track real-time order progress (/dine/order/<hash>).',
                        'Kitchen Display (KDS) refreshes live tickets per station; chefs click Start Preparing -> Ready -> Served.',
                        'When a guest submits 1–3 star feedback after dining, an urgent escalation alert routes straight to Executive & AI Hub for manager recovery.',
                    ],
                    'tip'     => 'Toggle out-of-stock dishes instantly under Menu & Recipes so guests never order unavailable plates via QR.',
                ],
                [
                    'title'   => 'Strong Room Procurement, Blind Receiving, Butcher Yield & Waybills',
                    'path'    => 'Restaurant -> Strong Room & Stock (/admin/q4i_restaurant/supply_chain)',
                    'summary' => 'Eliminate kitchen/store pilferage with blind counts, bulk UoM conversion, butcher yield tracking, and multi-branch dispatch waybills.',
                    'steps'   => [
                        'Define Bulk UoM rules (e.g. 1 Carton = 24 Packs = 50kg) for accurate costing.',
                        'Create a Supplier Procurement -> Ops Approve -> Storekeeper Blind Receive (storekeeper enters counted physical quantity without seeing supplier invoice prices to catch short deliveries).',
                        'Record Kitchen / Butcher Yield on raw proteins/ingredients to track usable weight vs. trim/waste loss.',
                        'Move stock between Hub Strong Room and branches via tracked Inter-Branch Waybills (Create -> Approve -> Issue -> Branch Receive).',
                    ],
                    'tip'     => 'Assign the Storekeeper capability to inventory staff so cost prices remain hidden on blind counts.',
                ],
                [
                    'title'   => 'Zero-Trust Petty Cash Imprest & 1-Click Night Audit GL',
                    'path'    => 'Restaurant -> Petty Cash Imprest / Night Audit & Loans',
                    'summary' => 'Stop cash leakage with tiered approvals, change-return verification, automated night audit reconciliation, and loan amortization.',
                    'steps'   => [
                        'Petty Cash Imprest: Replenish branch float, submit expense request (Tier-1 Branch Mgr <= ₦10k, Tier-2 Ops Head <= ₦100k, Tier-3 MD), Disburse Cash -> Upload Receipt/Photo & Return Unspent Change -> Accountant Close Loop.',
                        'Night Audit & Loans: At shift/day close, verify POS terminal batch totals against Cash/Transfer/Card sales, review Shift Z-Report, and click Close Night Audit to lock day totals (and auto-post revenue/COGS entries to Accounting GL when active).',
                        'Track equipment loans, monthly interest accruals, and asset depreciation runs right inside Night Audit & Loans.',
                    ],
                    'tip'     => 'Enforce the 4-stage loop so no petty cash request sits unsettled without a physical receipt photo.',
                ],
                [
                    'title'   => 'Staff Clock-In, Delivery Rider COD & Executive AI Hub',
                    'path'    => 'Restaurant -> Clock-In, Fleet & HR / Executive & AI Hub',
                    'summary' => 'Track attendance, dispatch own riders with Cash-on-Delivery accountability, view cross-branch P&L, and ask the AI Advisor.',
                    'steps'   => [
                        'Operations HR: Staff clock in/out by branch, log HR disciplinary/performance notes with staff reply tracking, dispatch delivery orders to named vehicles/riders, and settle Rider COD collected.',
                        'Executive & AI Hub: Compare Net Sales, COGS, Operating Profit, and Imprest Float across all outlets, monitor Waiter Leaderboard and escalated <=3-star guest feedback, run NRS B2C/B2B sync, and query Ask AI Advisor (powered by your BYOK or Managed Credit wallet).',
                    ],
                    'tip'     => 'Grant MD / Owner permission only to directors so group-wide branch P&L remains restricted.',
                ],
            ],
        ],
        [
            'id'      => 'vertical-suites',
            'badge'       => 'Chapter 9',
            'short_title' => '8 Industry Suites',
            'icon'    => 'fa-regular fa-layer-group',
            'title'   => 'Using All 8 Additional Industry Suites',
            'summary' => 'Quick-start workflows for Lounge, Hotel PMS, Clinic EMR, Physiotherapy, Salon & Beauty, Dev Agency, Creator Studio, and Church Administration.',
            'items'   => [
                [
                    'title'   => 'Lounges, Bars & VIP Clubs (q4i_lounge) + Hotels & Short-Lets (q4i_hotel)',
                    'path'    => 'Sidebar -> Lounge & VIP Tabs & Hospitality / Hotel PMS',
                    'summary' => 'Manage VIP bottle vaults, table minimum spend, shift pour-variance audits, hotel rooms, housekeeping, and guest room folios.',
                    'steps'   => [
                        'Lounge Suite: Check customer bottles in/out of the VIP Bottle Custody Vault, open Minimum-Spend VIP Tabs, assign Promoter Commission splits, scan Event QR Gate Passes, and reconcile Bartender Shift Pour-Variance.',
                        'Hotel PMS: Track Room Availability on the Front Desk Calendar, check guests in/out, update Housekeeping cleaning boards, hold refundable Caution Deposits, take Direct Public Bookings, and charge Restaurant/Lounge tabs straight to a guest Room Folio.',
                    ],
                    'tip'     => 'Hotels operating a restaurant/lounge on-site can bridge dining tabs directly into checkout folios.',
                ],
                [
                    'title'   => 'Hospitals & Outpatient Clinics (q4i_clinic) + Physiotherapy (q4i_physio)',
                    'path'    => 'Sidebar -> Clinic & EMR / Physio & Rehab',
                    'summary' => 'Digitize OPD queues, SOAP notes, e-prescriptions, lab uploads, HMO split claims, and rehab ROM tracking.',
                    'steps'   => [
                        'Clinic EMR: Register arriving patients into the OPD Triage Queue, record vitals, write doctor SOAP consultation notes, issue Warehouse-linked E-Prescriptions, attach Lab Results, manage Inpatient Wards, and split bills between Patient Co-Pay & HMO.',
                        'Physio & Rehab: Open musculoskeletal case records, plot longitudinal Pain VAS & Joint ROM progress charts, deduct visits from Prepaid Session Packs, guard equipment bay scheduling conflicts, and share Home Exercise Programs (HEP) via patient QR codes.',
                    ],
                    'tip'     => 'Strictly separate Doctor, Pharmacist, Nurse, and Billing staff permissions under Setup -> Roles.',
                ],
                [
                    'title'   => 'Salons, Spas & Beauty Studios (q4i_beauty)',
                    'path'    => 'Sidebar -> Salon & Spa Suite',
                    'summary' => 'Prevent weekend no-shows with deposits, guard chair calendars, compute stylist commissions, and store color formulas.',
                    'steps'   => [
                        'Create stylist schedules and enable chair/room overlap guards.',
                        'Collect mandatory booking deposits online via Paystack/Flutterwave/RexPay when confirming appointments or Bridal Packages.',
                        'Save client hair/skin formulas with before/after photos, sell retail beauty products from stock, and generate automated Stylist Commission payouts.',
                    ],
                    'tip'     => 'Issue VIP Loyalty QR Passes to repeat members for fast chair check-in.',
                ],
                [
                    'title'   => 'Web Dev Agencies (q4i_devagency) + Creators & Media Studios (q4i_creator)',
                    'path'    => 'Sidebar -> Dev & Agency Suite / Creator Studio',
                    'summary' => 'Never miss client domain renewals, encrypt credentials cleanly, manage client UAT & sponsorship splits, and book studio gear.',
                    'steps'   => [
                        'Dev Agency: Register client domains, hosting, and SSL expiry dates on the Renewal Radar (with auto-renewal invoices), store server/API credentials in the AES-256 Encrypted Vault, log Change Requests before expanding scope, track Care-Plan retainer hours, and collect formal Client UAT sign-offs.',
                        'Creator & Media Studio: Publish Live Media Kits & Rate Cards, capture brand sponsorship inquiries, auto-invoice 50/50 upfront/completion milestones, calculate Talent Agency Payout Splits, collect timestamped Client Cut-Review feedback, and book studio rooms/cameras without double-booking.',
                    ],
                    'tip'     => 'Always require AES-256 Vault permission separately from standard Project View access.',
                ],
                [
                    'title'   => 'Churches & Ministry Administration (q4i_church)',
                    'path'    => 'Sidebar -> Church & Ministry Suite',
                    'summary' => 'Assimilate first-timers, keep kids ministry secure, track service attendance, and accept online tithes and pledges.',
                    'steps'   => [
                        'Log visitors into the First-Timer Follow-Up Pipeline and assign them to Cell Fellowships and Ministry Teams.',
                        'Print matching parent/child 4-Digit PIN/QR Security Tags during Sunday Children Check-In so pickup requires exact PIN verification.',
                        'Record Sunday/Midweek attendance counts, manage Building Fund Pledges, and enable online tithe/offering giving via Paystack/RexPay/Flutterwave.',
                    ],
                    'tip'     => 'Delegate Child Check-In and Cell Leader roles without exposing confidential church financial ledgers.',
                ],
            ],
        ],
        [
            'id'      => 'troubleshooting',
            'badge'       => 'Chapter 10',
            'short_title' => 'Troubleshooting',
            'icon'    => 'fa-regular fa-screwdriver-wrench',
            'title'   => 'Self-Service Troubleshooting & Daily Checks',
            'summary' => 'Fix common issues yourself in minutes—missing menus, emails not arriving, OAuth callbacks, custom domains, offline POS sync, and server cron.',
            'items'   => [
                [
                    'title'   => 'Staff Member Cannot See a Module or Sees "Access Denied"',
                    'path'    => 'Setup -> Staff / Setup -> Roles / SaaS Packages',
                    'summary' => 'Every module menu respects both tenant package assignment and staff role permissions.',
                    'steps'   => [
                        'Check Setup -> Staff -> Edit Staff -> Permissions (or Setup -> Roles) and verify View/Create/Edit is checked for that module.',
                        'On a SaaS tenant workspace, verify in Q4I SaaS -> Packages (Master Admin) that the company\'s active plan includes that module slug (for example q4i_restaurant or q4i_accounting).',
                        'Save and ask the user to log out and back in or press Ctrl + Shift + R.',
                    ],
                    'tip'     => 'Hidden menus in Q4I CRM are almost always intentional role security—grant the narrowest permission needed.',
                ],
                [
                    'title'   => 'Emails Not Sending, Delayed, or Showing Old Tasks',
                    'path'    => 'Setup -> Settings -> Email & Server Cron Configuration',
                    'summary' => 'Verify transactional SMTP credentials and confirm your server cron runs safely without triggering duplicate old queues.',
                    'steps'   => [
                        'Run Setup -> Settings -> Email -> Send Test Email to rule out SMTP password or firewall port blocks.',
                        'Confirm your server crontab calls Perfex cron once every 5 minutes using PHP CLI or curl to /cron/index.',
                        'If Mail/Mailbox displays broken remote images in incoming emails, click Trust Images / Load Remote Content on the email viewer header.',
                    ],
                    'tip'     => 'Check Setup -> Settings -> Cron Job -> Last Cron Run timestamp—if blank or days old, verify your VPS cron command.',
                ],
                [
                    'title'   => 'Offline POS Orders Queued, AI Credits Low, or Social OAuth Error',
                    'path'    => 'POS Top Banner / Accounting AI Tokens / Social Analytics Settings',
                    'summary' => 'Quick remedies for field operations, AI OCR quotas, and OAuth token expiries.',
                    'steps'   => [
                        'Offline POS Orders: When internet reconnects, confirm the POS top bar badge reads POS ONLINE (PWA); pending IndexedDB orders sync automatically—avoid clearing browser site data before syncing.',
                        'AI OCR / Advisor Disabled: Check Accounting -> AI Tokens & BYOK to either enter a valid Gemini/OpenAI BYOK key or top up Managed Credits.',
                        'Social OAuth Rejection: Confirm the exact Callback/Redirect URI shown inside Social Analytics -> Settings is whitelisted character-for-character on Meta/TikTok/Google/LinkedIn/X developer portals.',
                    ],
                    'tip'     => 'Bookmark https://crm.q4iltd.com/guide or click CRM User Guide in your admin sidebar anytime for quick reference.',
                ],
            ],
        ],
    ];
}
