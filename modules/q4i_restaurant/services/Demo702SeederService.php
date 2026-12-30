<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/BranchFinanceService.php';
require_once __DIR__ . '/LoanAmortizationService.php';

/**
 * 702 Restaurant & Lounge Demo Seeder, Tour Definition, Reset & Public Showcase Service.
 *
 * - Provides deterministic, idempotent 702 demo records (NGN ₦) across every table in q4i_restaurant
 * - Safely removes ONLY 702-marked demo rows on reset
 * - Provides a read-only showcase payload for the shareable /demo/702 public interactive presentation
 */
class Demo702SeederService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    public function __construct($CI = null)
    {
        if ((!$CI || (class_exists('CI_Model', false) && $CI instanceof CI_Model)) && function_exists('get_instance')) {
            $this->CI = get_instance();
        } else {
            $this->CI = $CI;
        }
        if ($this->CI && is_object($this->CI)) {
            if (isset($this->CI->db) && is_object($this->CI->db)) {
                $this->db = $this->CI->db;
            } elseif (method_exists($this->CI, '__get')) {
                $this->db = $this->CI->db;
            } else {
                $this->db = null;
            }
        } else {
            $this->db = null;
        }
    }

    /**
     * Safe URL helper wrapper for CLI unit checks without full CI URL bootstrap.
     *
     * @param string $path
     * @return string
     */
    protected function adminUrl($path)
    {
        return function_exists('admin_url') ? admin_url($path) : '/admin/' . ltrim($path, '/');
    }

    /**
     * Safe site_url wrapper for CLI unit checks.
     *
     * @param string $path
     * @return string
     */
    protected function siteUrl($path)
    {
        return function_exists('site_url') ? site_url($path) : '/' . ltrim($path, '/');
    }

    /**
     * Ordered 14-step live walkthrough covering all 13 q4i_restaurant admin screens + Public QR Menu.
     *
     * @return array
     */
    public function getDemoTourSteps()
    {
        return [
            [
                'key'           => 'executive',
                'step'          => 1,
                'title'         => 'Executive & AI Hub',
                'slice'         => 'Slice R4',
                'role'          => 'MD / Owner',
                'icon'          => 'fa-robot',
                'url'           => $this->adminUrl('q4i_restaurant/executive'),
                'talking_point' => 'Single-screen MD command center: group sales & profit across all branches, 702 AI Ops Advisor, waiter sales/rating leaderboard, 3-star guest recovery cases, and Nigerian NRS B2C/B2B E-Invoicing readiness.',
                'highlights'    => [
                    'Live group MTD Net Sales, Operating Profit, Imprest Float & Active Debt',
                    'Hybrid AI Ops Advisor (BYOK or Managed Credits) grounded in real branch anomalies',
                    'Automatic ≤3-star QR review escalation + NRS B2C summary & B2B ≥₦50k IRN queue',
                ],
            ],
            [
                'key'           => 'branches',
                'step'          => 2,
                'title'         => 'Branches & Comparative P&L',
                'slice'         => 'Slice R1',
                'role'          => 'MD / Owner & Accountant',
                'icon'          => 'fa-code-branch',
                'url'           => $this->adminUrl('q4i_restaurant/branches'),
                'talking_point' => 'Unlimited branch cost centers (not hardcoded to 2). Central Strong Room hub sits beside 702 Lekki Phase 1 and 702 Victoria Island Lounge with per-branch consumption tax, GPS geofence, Wi-Fi IP, and comparative P&L.',
                'highlights'    => [
                    'Add a 3rd, 4th, or 20th outlet dynamically with auto-provisioned imprest wallet',
                    'Side-by-side Revenue, COGS, Petty Expenses, Consumption Tax & Net Profit',
                    'Per-outlet GPS radius (150m) & allowed Wi-Fi IP for anti-buddy clock-ins',
                ],
            ],
            [
                'key'           => 'pos',
                'step'          => 3,
                'title'         => 'Touchscreen POS & Offline PWA',
                'slice'         => 'Core + R3',
                'role'          => 'Cashier & Waiter',
                'icon'          => 'fa-cash-register',
                'url'           => $this->adminUrl('q4i_restaurant/pos'),
                'talking_point' => 'Built for busy Lagos service: Counter, Dine-In Table, Takeaway, Delivery, and VIP Open Tabs with live split billing, modifiers, and browser-based Offline PWA order queueing when internet drops.',
                'highlights'    => [
                    'Multi-channel order entry with instant Service Charge, VAT & Consumption Tax math',
                    'Append extra rounds to open Dine-In tables or VIP bottle tabs',
                    'Offline PWA badge queues orders locally and syncs automatically on reconnect',
                ],
            ],
            [
                'key'           => 'tables',
                'step'          => 4,
                'title'         => 'Floor Table Map & Printable QR',
                'slice'         => 'Core',
                'role'          => 'Floor Supervisor & Host',
                'icon'          => 'fa-table-cells',
                'url'           => $this->adminUrl('q4i_restaurant/tables'),
                'talking_point' => 'Visual dining hall and VIP cabana layout showing occupied tables, running tab balances, VIP minimum-spend thresholds, and one-click printable QR table tents.',
                'highlights'    => [
                    'Color-coded zone map (Main Dining Hall vs VIP Lounge & Cabanas)',
                    'Minimum-spend tracking on VIP Booths & Cabanas',
                    'Unique tamper-proof QR token per table for instant self-ordering',
                ],
            ],
            [
                'key'           => 'public_qr',
                'step'          => 5,
                'title'         => 'Live Guest QR Digital Menu',
                'slice'         => 'Core + R4',
                'role'          => 'Guest / Diner',
                'icon'          => 'fa-qrcode',
                'url'           => $this->siteUrl('dine'),
                'external'      => true,
                'talking_point' => 'No app download required. Guests scan at the table to browse the 702 menu, order straight to the kitchen (or pay online first), track live prep status, and leave Food/Service/Ambience star ratings.',
                'highlights'    => [
                    'Configurable View-Only, Pay-Later, or Pay-Before-Kitchen checkout modes',
                    'Live order tracker + post-meal 3-star feedback recovery coupon loop',
                    'Mobile-first fast checkout synced directly to KDS stations',
                ],
            ],
            [
                'key'           => 'kitchen',
                'step'          => 6,
                'title'         => 'Kitchen Display System (KDS)',
                'slice'         => 'Core',
                'role'          => 'Head Chef & Grill/Bar Staff',
                'icon'          => 'fa-fire-burner',
                'url'           => $this->adminUrl('q4i_restaurant/kitchen'),
                'talking_point' => 'Smart ticket routing separates every order automatically between Main Kitchen, Grill & Suya, and VIP Bar stations with live prep timers and one-tap bump statuses.',
                'highlights'    => [
                    'Station filtering so Grill, Kitchen & Bar only see their own items',
                    'Real-time Queued → Cooking → Ready → Served workflow',
                    'Auto-refreshing screen optimized for kitchen tablets & wall monitors',
                ],
            ],
            [
                'key'           => 'orders',
                'step'          => 7,
                'title'         => 'Orders, Split Bills & Void PIN',
                'slice'         => 'Core + R3',
                'role'          => 'Cashier & Branch Manager',
                'icon'          => 'fa-receipt',
                'url'           => $this->adminUrl('q4i_restaurant/orders'),
                'talking_point' => 'Complete audit trail of every open, paid, and cancelled bill. Supports split-tender payments (Cash + POS + Transfer), printable thermal receipts, Perfex Invoice sync, and Manager Void PIN protection.',
                'highlights'    => [
                    'Split bill settlement across Cash, POS Card, and Bank Transfer',
                    'No silent deletions: cancelling an order requires a Manager Void PIN & reason',
                    'One-click sync to Perfex Invoices for corporate B2B clients',
                ],
            ],
            [
                'key'           => 'menu',
                'step'          => 8,
                'title'         => 'Menu Engineering & Recipe BOM',
                'slice'         => 'Core + R2',
                'role'          => 'Operations Head & Chef',
                'icon'          => 'fa-book-open',
                'url'           => $this->adminUrl('q4i_restaurant/menu'),
                'talking_point' => 'Manage dish pricing, modifiers (spice levels, add-ons), bottle-service flags, simple dish portion counts with low-stock warnings, and exact ingredient Bill-of-Materials (BOM) recipes.',
                'highlights'    => [
                    'Per-item selling price vs landed recipe COGS for margin visibility',
                    'Quick Out-of-Stock toggle + low-portion threshold alerts',
                    'Link ingredients to warehouse items for automatic fractional deduction',
                ],
            ],
            [
                'key'           => 'petty_cash',
                'step'          => 9,
                'title'         => 'Zero-Trust Petty Cash Imprest',
                'slice'         => 'Slice R1',
                'role'          => 'Branch Mgr, Ops & MD',
                'icon'          => 'fa-wallet',
                'url'           => $this->adminUrl('q4i_restaurant/petty_cash'),
                'talking_point' => 'Eliminates cash leakage with ₦200k branch float wallets, 3-tier approvals (Tier 1 ≤₦10k, Tier 2 ≤₦100k, Tier 3 >₦100k/Capex), open-voucher requester locks, mandatory receipt retirement, and cross-branch diesel price anomaly alerts.',
                'highlights'    => [
                    'Live +22.9% diesel price variance alert comparing Lekki vs VI sibling branch',
                    'Blocks repeat cash requests until previous receipts & unused change return',
                    'Full lifecycle posts balanced journals straight into the General Ledger',
                ],
            ],
            [
                'key'           => 'supply_chain',
                'step'          => 10,
                'title'         => 'Strong Room, Blind Count & Yield',
                'slice'         => 'Slice R2',
                'role'          => 'Storekeeper & Ops Head',
                'icon'          => 'fa-boxes-stacked',
                'url'           => $this->adminUrl('q4i_restaurant/supply_chain'),
                'talking_point' => 'Protects central commissary stock: storekeepers perform blind counts without seeing ordered qty or unit cost, kitchen records butcher yield/shrinkage, FEFO highlights batches expiring in 7 days, and inter-branch waybills track transit loss.',
                'highlights'    => [
                    'Multi-UOM converter: buy in 50kg Bags, count in Bags, deduct in Grams',
                    'Butcher Yield log tracks Raw Weight → Usable kg vs Waste/Shrinkage %',
                    'Inter-Branch Waybills with in-transit tracking & Kitchen WIP issuance',
                ],
            ],
            [
                'key'           => 'night_audit',
                'step'          => 11,
                'title'         => 'Night Audit, Loans & Depreciation',
                'slice'         => 'Slice R1',
                'role'          => 'Branch Mgr & Accountant',
                'icon'          => 'fa-moon',
                'url'           => $this->adminUrl('q4i_restaurant/night_audit'),
                'talking_point' => 'One-click daily Cash-Up reconciles physical cash and POS slips against system expectations, posts balanced GL revenue/tax journals, converts shortages automatically into cashier IOUs, and tracks loan amortization + asset depreciation.',
                'highlights'    => [
                    'Shortage-to-IOU link holds cashiers accountable via Payroll integration',
                    '6:00 AM MD Morning Brief summarizes yesterday’s sales, variances & alerts',
                    'Built-in Bank Loan & Staff Advance amortization schedule + monthly depreciation',
                ],
            ],
            [
                'key'           => 'operations_hr',
                'step'          => 12,
                'title'         => 'Clock-In, Fleet COD & HR Strikes',
                'slice'         => 'Slice R3',
                'role'          => 'HR, Dispatcher & Staff',
                'icon'          => 'fa-user-shield',
                'url'           => $this->adminUrl('q4i_restaurant/operations_hr'),
                'talking_point' => 'Stops buddy-punching with camera selfie + GPS geofence + branch Wi-Fi verification. Riders cannot clock out with unremitted Cash-On-Delivery orders, and HR runs a formal 3-strike query & right-of-reply workflow.',
                'highlights'    => [
                    'Verified branch selfie/GPS/Wi-Fi shift clock-in & clock-out logs',
                    'Delivery fleet tracking with hard COD clock-out gate (₦48,500 unremitted demo)',
                    'Formal Queries, Strike Points (3-strike alert), Staff Reply & Payroll deductions',
                ],
            ],
            [
                'key'           => 'reports',
                'step'          => 13,
                'title'         => 'Shift Z-Report & Sales Analytics',
                'slice'         => 'Core',
                'role'          => 'Branch Mgr & MD',
                'icon'          => 'fa-chart-pie',
                'url'           => $this->adminUrl('q4i_restaurant/reports'),
                'talking_point' => 'Instant shift-end Z-Report breaking down gross sales, collections, open tabs, VAT, service charge, payment methods, channel mix, top-selling dishes, and low-stock dish alerts.',
                'highlights'    => [
                    'Channel mix: Dine-In vs VIP Tabs vs QR Self-Order vs Delivery vs Counter',
                    'Tender reconciliation across Cash, POS Card, and Bank Transfer',
                    'Top 10 dishes & automatic low-portion stock alert panel',
                ],
            ],
            [
                'key'           => 'settings',
                'step'          => 14,
                'title'         => 'Operating Modes, Taxes & RBAC',
                'slice'         => 'Core',
                'role'          => 'Admin & MD / Owner',
                'icon'          => 'fa-sliders',
                'url'           => $this->adminUrl('q4i_restaurant/settings'),
                'talking_point' => 'Switch seamlessly between Quick Counter, Full Dine-In, and Restaurant + VIP Lounge presets without losing sales or menu data. Configure QR ordering behavior, service charge, VAT, and 5 granular RBAC staff roles.',
                'highlights'    => [
                    '3 one-click industry presets tailored to venue complexity',
                    'Flexible QR ordering, standalone vs Perfex Invoice sync & BOM stock mode',
                    '5 dedicated roles: MD/Owner, Ops Head, Branch Mgr, Storekeeper & Accountant',
                ],
            ],
        ];
    }

    /**
     * Check whether the 702 demo dataset currently exists in the database.
     *
     * @return bool
     */
    public function is702DemoSeeded()
    {
        if (!$this->db) {
            return false;
        }
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'q4i_rest_branches')) {
            return false;
        }
        $row = $this->db->where('branch_code', '702_LEKKI')->get($p . 'q4i_rest_branches')->row();
        return (bool) $row;
    }

    /**
     * Idempotently seed realistic "702 Restaurant & Lounge" demo records (NGN ₦).
     *
     * @param int $staffId
     * @return array Summary of created/existing record counts
     */
    public function seed702DemoData($staffId = 0)
    {
        if (!$this->db) {
            throw new \RuntimeException('Database connection is not available.');
        }

        if (!function_exists('q4i_restaurant_ensure_schema')) {
            require_once dirname(__DIR__) . '/helpers/q4i_restaurant_helper.php';
        }
        q4i_restaurant_ensure_schema($this->CI);

        $p       = db_prefix();
        $now     = date('Y-m-d H:i:s');
        $created = [];
        $skipped = [];

        $track = function ($key, $didInsert) use (&$created, &$skipped) {
            if ($didInsert) {
                $created[$key] = ($created[$key] ?? 0) + 1;
            } else {
                $skipped[$key] = ($skipped[$key] ?? 0) + 1;
            }
        };

        // Resolve up to 3 active staff IDs for realistic leaderboards & workflows
        $staffIds = [];
        if ($this->db->table_exists($p . 'staff')) {
            $staffRows = $this->db->select('staffid')->where('active', 1)->order_by('staffid', 'ASC')->limit(3)->get($p . 'staff')->result();
            foreach ($staffRows as $sr) {
                $staffIds[] = (int) $sr->staffid;
            }
        }
        $primaryStaff = (int) ($staffId > 0 ? $staffId : ($staffIds[0] ?? 1));
        if (empty($staffIds)) {
            $staffIds = [$primaryStaff];
        }
        $staff1 = $staffIds[0] ?? $primaryStaff;
        $staff2 = $staffIds[1] ?? $staff1;
        $staff3 = $staffIds[2] ?? $staff1;

        // Resolve up to 3 warehouse commodity IDs from Perfex items table (or fallback IDs)
        $itemIds = [];
        if ($this->db->table_exists($p . 'items')) {
            $itemRows = $this->db->select('id')->order_by('id', 'ASC')->limit(3)->get($p . 'items')->result();
            foreach ($itemRows as $ir) {
                $itemIds[] = (int) $ir->id;
            }
        }
        $cidRice = $itemIds[0] ?? 97021;
        $cidBeef = $itemIds[1] ?? 97022;
        $cidOil  = $itemIds[2] ?? 97023;

        // 1. Branches + Petty Cash Imprest Wallets
        $branchDefs = [
            [
                'branch_code'         => '702_HUB',
                'name'                => '702 Central Strong Room (Hub)',
                'is_hub_strong_room'  => 1,
                'address'             => 'Plot 14, Lekki-Epe Central Commissary, Lagos',
                'allowed_wifi_ips'    => '197.210.70.1,127.0.0.1',
                'latitude'            => 6.45300000,
                'longitude'           => 3.51200000,
                'geofence_meters'     => 150,
                'consumption_tax_pct' => 0.00,
                'float_limit'         => 500000.00,
                'current_balance'     => 415000.00,
                'low_threshold'       => 50000.00,
            ],
            [
                'branch_code'         => '702_LEKKI',
                'name'                => '702 Lekki Phase 1 Flagship',
                'is_hub_strong_room'  => 0,
                'address'             => '18 Admiralty Way, Lekki Phase 1, Lagos',
                'allowed_wifi_ips'    => '197.210.70.2,127.0.0.1',
                'latitude'            => 6.44780000,
                'longitude'           => 3.47230000,
                'geofence_meters'     => 150,
                'consumption_tax_pct' => 5.00,
                'float_limit'         => 200000.00,
                'current_balance'     => 148500.00,
                'low_threshold'       => 20000.00,
            ],
            [
                'branch_code'         => '702_VI',
                'name'                => '702 Victoria Island Lounge',
                'is_hub_strong_room'  => 0,
                'address'             => '702 Adeola Odeku Street, Victoria Island, Lagos',
                'allowed_wifi_ips'    => '197.210.70.3,127.0.0.1',
                'latitude'            => 6.42810000,
                'longitude'           => 3.42190000,
                'geofence_meters'     => 150,
                'consumption_tax_pct' => 5.00,
                'float_limit'         => 200000.00,
                'current_balance'     => 172400.00,
                'low_threshold'       => 20000.00,
            ],
        ];

        $branchMap = [];
        foreach ($branchDefs as $bd) {
            $existing = $this->db->where('branch_code', $bd['branch_code'])->get($p . 'q4i_rest_branches')->row();
            if ($existing) {
                $bid = (int) $existing->id;
                $track('branches', false);
            } else {
                $this->db->insert($p . 'q4i_rest_branches', [
                    'branch_code'         => $bd['branch_code'],
                    'name'                => $bd['name'],
                    'is_hub_strong_room'  => $bd['is_hub_strong_room'],
                    'address'             => $bd['address'],
                    'allowed_wifi_ips'    => $bd['allowed_wifi_ips'],
                    'latitude'            => $bd['latitude'],
                    'longitude'           => $bd['longitude'],
                    'geofence_meters'     => $bd['geofence_meters'],
                    'consumption_tax_pct' => $bd['consumption_tax_pct'],
                    'is_active'           => 1,
                    'created_at'          => $now,
                ]);
                $bid = (int) $this->db->insert_id();
                $track('branches', true);
            }
            $branchMap[$bd['branch_code']] = $bid;

            if ($bid > 0 && $this->db->table_exists($p . 'q4i_rest_petty_wlt')) {
                $wlt = $this->db->where('branch_id', $bid)->get($p . 'q4i_rest_petty_wlt')->row();
                if (!$wlt) {
                    $this->db->insert($p . 'q4i_rest_petty_wlt', [
                        'branch_id'       => $bid,
                        'float_limit'     => $bd['float_limit'],
                        'current_balance' => $bd['current_balance'],
                        'low_threshold'   => $bd['low_threshold'],
                        'updated_at'      => $now,
                    ]);
                }
            }
        }

        $hubId   = $branchMap['702_HUB'];
        $lekkiId = $branchMap['702_LEKKI'];
        $viId    = $branchMap['702_VI'];

        // 2. Zones & Tables
        $zoneDefs = [
            ['name' => '702 Main Dining Hall', 'description' => 'Air-conditioned flagship dining room', 'zone_type' => 'dining', 'sort_order' => 10],
            ['name' => '702 VIP Lounge & Cabanas', 'description' => 'Private VIP booths with bottle-service min-spend', 'zone_type' => 'vip_lounge', 'sort_order' => 11],
        ];
        $zoneMap = [];
        foreach ($zoneDefs as $zd) {
            $exZone = $this->db->where('name', $zd['name'])->get($p . 'q4i_rest_zones')->row();
            if ($exZone) {
                $zoneMap[$zd['name']] = (int) $exZone->id;
                $track('zones', false);
            } else {
                $zd['is_active']  = 1;
                $zd['created_at'] = $now;
                $this->db->insert($p . 'q4i_rest_zones', $zd);
                $zoneMap[$zd['name']] = (int) $this->db->insert_id();
                $track('zones', true);
            }
        }

        $mainZoneId = $zoneMap['702 Main Dining Hall'];
        $vipZoneId  = $zoneMap['702 VIP Lounge & Cabanas'];

        $tableDefs = [
            ['zone_id' => $mainZoneId, 'table_code' => '702-T1',   'name' => 'Table 1 (Window)',  'seats' => 4,  'min_spend' => 0.00,      'qr_token' => '702-t1-demo',   'status' => 'occupied',  'sort_order' => 10],
            ['zone_id' => $mainZoneId, 'table_code' => '702-T2',   'name' => 'Table 2 (Center)',  'seats' => 4,  'min_spend' => 0.00,      'qr_token' => '702-t2-demo',   'status' => 'available', 'sort_order' => 11],
            ['zone_id' => $mainZoneId, 'table_code' => '702-T3',   'name' => 'Table 3 (Family)',  'seats' => 6,  'min_spend' => 0.00,      'qr_token' => '702-t3-demo',   'status' => 'available', 'sort_order' => 12],
            ['zone_id' => $mainZoneId, 'table_code' => '702-T4',   'name' => 'Table 4 (Terrace)', 'seats' => 4,  'min_spend' => 0.00,      'qr_token' => '702-t4-demo',   'status' => 'occupied',  'sort_order' => 13],
            ['zone_id' => $vipZoneId,  'table_code' => '702-VIP1', 'name' => 'VIP Cabana 1',      'seats' => 8,  'min_spend' => 150000.00, 'qr_token' => '702-vip1-demo', 'status' => 'occupied',  'sort_order' => 14],
            ['zone_id' => $vipZoneId,  'table_code' => '702-VIP2', 'name' => 'VIP Lounge Booth',  'seats' => 10, 'min_spend' => 250000.00, 'qr_token' => '702-vip2-demo', 'status' => 'available', 'sort_order' => 15],
        ];
        $tableMap = [];
        foreach ($tableDefs as $td) {
            $exTbl = $this->db->where('qr_token', $td['qr_token'])->get($p . 'q4i_rest_tables')->row();
            if ($exTbl) {
                $tableMap[$td['qr_token']] = (int) $exTbl->id;
                $track('tables', false);
            } else {
                $td['created_at'] = $now;
                $this->db->insert($p . 'q4i_rest_tables', $td);
                $tableMap[$td['qr_token']] = (int) $this->db->insert_id();
                $track('tables', true);
            }
        }

        // 3. Categories & 8 Menu Items
        $catDefs = [
            ['name' => '702 Signature Mains', 'slug' => '702-signature-mains', 'default_station' => 'kitchen', 'icon' => 'fa-utensils',            'sort_order' => 10],
            ['name' => '702 Grill & Suya',    'slug' => '702-grill-suya',      'default_station' => 'grill',   'icon' => 'fa-fire',                'sort_order' => 11],
            ['name' => '702 VIP Bar & Drinks','slug' => '702-vip-bar',         'default_station' => 'bar',     'icon' => 'fa-martini-glass-citrus','sort_order' => 12],
            ['name' => '702 Starters & Sides','slug' => '702-starters',        'default_station' => 'kitchen', 'icon' => 'fa-bowl-food',           'sort_order' => 13],
        ];
        $catMap = [];
        foreach ($catDefs as $cd) {
            $exCat = $this->db->where('slug', $cd['slug'])->get($p . 'q4i_rest_categories')->row();
            if ($exCat) {
                $catMap[$cd['slug']] = (int) $exCat->id;
                $track('categories', false);
            } else {
                $cd['is_active'] = 1;
                $this->db->insert($p . 'q4i_rest_categories', $cd);
                $catMap[$cd['slug']] = (int) $this->db->insert_id();
                $track('categories', true);
            }
        }

        $menuDefs = [
            [
                'category_id'         => $catMap['702-signature-mains'],
                'name'                => '702 Smoky Party Jollof & Grilled Chicken',
                'sku'                 => '702-SKU-01',
                'description'         => 'Firewood-smoked Lagos party Jollof served with char-grilled quarter chicken, fried dodo & house coleslaw.',
                'price'               => 11500.00,
                'cost_price'          => 4800.00,
                'station'             => 'kitchen',
                'prep_minutes'        => 18,
                'track_portion_stock' => 1,
                'portion_stock'       => 42,
                'low_stock_threshold' => 8,
                'is_bottle_eligible'  => 0,
                'dietary_tags'        => 'Signature, Best Seller',
                'modifiers_json'      => json_encode([
                    ['name' => 'Spice Level', 'options' => [['label' => 'Mild', 'price' => 0], ['label' => 'Lagos Hot', 'price' => 0]]],
                    ['name' => 'Add-On', 'options' => [['label' => 'Extra Dodo', 'price' => 2000], ['label' => 'Extra Chicken Wing', 'price' => 3500]]],
                ]),
                'sort_order'          => 10,
            ],
            [
                'category_id'         => $catMap['702-grill-suya'],
                'name'                => 'Charcoal Peppered Croaker & Yam Fries',
                'sku'                 => '702-SKU-02',
                'description'         => 'Whole Atlantic croaker slow-grilled over charcoal, glazed in spicy pepper sauce with crisp yam chips.',
                'price'               => 24500.00,
                'cost_price'          => 11200.00,
                'station'             => 'grill',
                'prep_minutes'        => 25,
                'track_portion_stock' => 1,
                'portion_stock'       => 3, // Intentionally low to light up Z-Report low-stock alert!
                'low_stock_threshold' => 6,
                'is_bottle_eligible'  => 0,
                'dietary_tags'        => 'Fresh Grill, Chef Pick',
                'modifiers_json'      => null,
                'sort_order'          => 11,
            ],
            [
                'category_id'         => $catMap['702-grill-suya'],
                'name'                => '702 Signature Mixed Suya Platter',
                'sku'                 => '702-SKU-03',
                'description'         => 'Beef fillet, chicken thigh & ram suya dusted in roasted yaji spice, red onions, cabbage & tomatoes.',
                'price'               => 18500.00,
                'cost_price'          => 8400.00,
                'station'             => 'grill',
                'prep_minutes'        => 16,
                'track_portion_stock' => 1,
                'portion_stock'       => 28,
                'low_stock_threshold' => 6,
                'is_bottle_eligible'  => 0,
                'dietary_tags'        => 'Sharing, Spicy',
                'modifiers_json'      => null,
                'sort_order'          => 12,
            ],
            [
                'category_id'         => $catMap['702-signature-mains'],
                'name'                => 'Seafood Okra & Pounded Yam',
                'sku'                 => '702-SKU-04',
                'description'         => 'Rich lagoon-style okra loaded with jumbo prawns, calamari, fresh fish & periwinkle alongside smooth pounded yam.',
                'price'               => 19500.00,
                'cost_price'          => 8900.00,
                'station'             => 'kitchen',
                'prep_minutes'        => 20,
                'track_portion_stock' => 1,
                'portion_stock'       => 19,
                'low_stock_threshold' => 5,
                'is_bottle_eligible'  => 0,
                'dietary_tags'        => 'Native Special',
                'modifiers_json'      => null,
                'sort_order'          => 13,
            ],
            [
                'category_id'         => $catMap['702-vip-bar'],
                'name'                => '702 Chapman Royale Pitcher',
                'sku'                 => '702-SKU-05',
                'description'         => 'House signature citrus & hibiscus Chapman pitcher garnished with cucumber ribbon and fresh orange.',
                'price'               => 7500.00,
                'cost_price'          => 2100.00,
                'station'             => 'bar',
                'prep_minutes'        => 5,
                'track_portion_stock' => 1,
                'portion_stock'       => 55,
                'low_stock_threshold' => 10,
                'is_bottle_eligible'  => 0,
                'dietary_tags'        => 'Non-Alcoholic, Mocktail',
                'modifiers_json'      => null,
                'sort_order'          => 14,
            ],
            [
                'category_id'         => $catMap['702-vip-bar'],
                'name'                => 'Hennessy VSOP VIP Bottle Service',
                'sku'                 => '702-SKU-06',
                'description'         => '70cl Hennessy VSOP presented with chilled mixers, ice bucket & sparklers for VIP lounge booths.',
                'price'               => 145000.00,
                'cost_price'          => 96000.00,
                'station'             => 'bar',
                'prep_minutes'        => 4,
                'track_portion_stock' => 1,
                'portion_stock'       => 11,
                'low_stock_threshold' => 4,
                'is_bottle_eligible'  => 1,
                'dietary_tags'        => 'VIP Bottle Service',
                'modifiers_json'      => null,
                'sort_order'          => 15,
            ],
            [
                'category_id'         => $catMap['702-grill-suya'],
                'name'                => 'Spicy Goat Meat Asun',
                'sku'                 => '702-SKU-07',
                'description'         => 'Smoky chopped grilled goat meat tossed in habanero, green bell peppers & caramelized onions.',
                'price'               => 12500.00,
                'cost_price'          => 5800.00,
                'station'             => 'grill',
                'prep_minutes'        => 14,
                'track_portion_stock' => 1,
                'portion_stock'       => 24,
                'low_stock_threshold' => 6,
                'is_bottle_eligible'  => 0,
                'dietary_tags'        => 'Spicy, Lounge Favorite',
                'modifiers_json'      => null,
                'sort_order'          => 16,
            ],
            [
                'category_id'         => $catMap['702-starters'],
                'name'                => 'Plantain & Gizzard Skewers (Gizdodo)',
                'sku'                 => '702-SKU-08',
                'description'         => 'Sweet fried plantain cubes glazed with braised peppered chicken gizzard in bell-pepper reduction.',
                'price'               => 9500.00,
                'cost_price'          => 4100.00,
                'station'             => 'kitchen',
                'prep_minutes'        => 12,
                'track_portion_stock' => 1,
                'portion_stock'       => 30,
                'low_stock_threshold' => 6,
                'is_bottle_eligible'  => 0,
                'dietary_tags'        => 'Starter, Popular',
                'modifiers_json'      => null,
                'sort_order'          => 17,
            ],
        ];

        $menuMap = [];
        foreach ($menuDefs as $md) {
            $exMenu = $this->db->where('sku', $md['sku'])->get($p . 'q4i_rest_menu_items')->row();
            if ($exMenu) {
                $menuMap[$md['sku']] = (int) $exMenu->id;
                $track('menu_items', false);
            } else {
                $md['is_available'] = 1;
                $md['show_on_qr']   = 1;
                $md['created_at']   = $now;
                $this->db->insert($p . 'q4i_rest_menu_items', $md);
                $menuMap[$md['sku']] = (int) $this->db->insert_id();
                $track('menu_items', true);
            }
        }

        // 4. Orders, Order Items & Split Payments
        $orderDefs = [
            [
                'order_number'        => 'ORD-702-1001',
                'order_hash'          => 'hash-702-1001',
                'branch_id'           => $lekkiId,
                'token_number'        => 101,
                'order_type'          => 'dine_in',
                'source'              => 'pos',
                'is_b2c_retail'       => 1,
                'table_id'            => $tableMap['702-t2-demo'] ?? 0,
                'staff_id'            => $staff1,
                'customer_name'       => 'Amaka Okafor',
                'customer_phone'      => '+2348031110702',
                'guest_count'         => 3,
                'status'              => 'closed',
                'payment_status'      => 'paid',
                'subtotal'            => 46500.00,
                'service_charge_percent' => 5.00,
                'service_charge_amount'  => 2325.00,
                'vat_percent'         => 7.50,
                'vat_amount'          => 3487.50,
                'consumption_tax_amt' => 2187.50,
                'total'               => 54500.00,
                'paid_amount'         => 54500.00,
                'notes'               => 'Split bill paid half Cash, half POS Card.',
                'created_at'          => date('Y-m-d H:i:s', strtotime('-3 hours')),
                'closed_at'           => date('Y-m-d H:i:s', strtotime('-2 hours')),
                'items' => [
                    ['sku' => '702-SKU-01', 'name' => '702 Smoky Party Jollof & Grilled Chicken', 'station' => 'kitchen', 'price' => 11500.00, 'qty' => 2, 'kds_status' => 'served'],
                    ['sku' => '702-SKU-03', 'name' => '702 Signature Mixed Suya Platter', 'station' => 'grill', 'price' => 18500.00, 'qty' => 1, 'kds_status' => 'served'],
                    ['sku' => '702-SKU-05', 'name' => '702 Chapman Royale Pitcher', 'station' => 'bar', 'price' => 7500.00, 'qty' => 1, 'kds_status' => 'served'],
                ],
                'payments' => [
                    ['split_label' => 'Split 1 (Cash)', 'payment_method' => 'cash', 'amount' => 24500.00, 'reference' => 'CASH-702-1001'],
                    ['split_label' => 'Split 2 (POS Card)', 'payment_method' => 'pos_card', 'amount' => 30000.00, 'reference' => 'POS-702-1001'],
                ],
            ],
            [
                'order_number'        => 'ORD-702-1002',
                'order_hash'          => 'hash-702-1002',
                'branch_id'           => $viId,
                'token_number'        => 102,
                'order_type'          => 'vip_tab',
                'source'              => 'vip_tab',
                'is_b2c_retail'       => 0, // Corporate hosting >= NGN 50k -> NRS B2B IRN ready!
                'table_id'            => $tableMap['702-vip1-demo'] ?? 0,
                'tab_label'           => 'Vanguard Tech Corporate Hosting',
                'min_spend'           => 150000.00,
                'staff_id'            => $staff2,
                'customer_name'       => 'Chinedu Eze (Vanguard Tech Ltd)',
                'customer_phone'      => '+2348092220702',
                'guest_count'         => 6,
                'status'              => 'closed',
                'payment_status'      => 'paid',
                'subtotal'            => 188000.00,
                'service_charge_percent' => 10.00,
                'service_charge_amount'  => 18800.00,
                'vat_percent'         => 7.50,
                'vat_amount'          => 14100.00,
                'consumption_tax_amt' => 9400.00,
                'total'               => 230300.00,
                'paid_amount'         => 230300.00,
                'notes'               => 'Corporate VIP table — NRS B2B Invoice requested.',
                'created_at'          => date('Y-m-d H:i:s', strtotime('-4 hours')),
                'closed_at'           => date('Y-m-d H:i:s', strtotime('-1 hour')),
                'items' => [
                    ['sku' => '702-SKU-06', 'name' => 'Hennessy VSOP VIP Bottle Service', 'station' => 'bar', 'price' => 145000.00, 'qty' => 1, 'kds_status' => 'served'],
                    ['sku' => '702-SKU-02', 'name' => 'Charcoal Peppered Croaker & Yam Fries', 'station' => 'grill', 'price' => 24500.00, 'qty' => 1, 'kds_status' => 'served'],
                    ['sku' => '702-SKU-03', 'name' => '702 Signature Mixed Suya Platter', 'station' => 'grill', 'price' => 18500.00, 'qty' => 1, 'kds_status' => 'served'],
                ],
                'payments' => [
                    ['split_label' => 'Corporate Transfer', 'payment_method' => 'bank_transfer', 'amount' => 230300.00, 'reference' => 'GTB-702-1002'],
                ],
            ],
            [
                'order_number'        => 'ORD-702-1003',
                'order_hash'          => 'hash-702-1003',
                'branch_id'           => $lekkiId,
                'token_number'        => 103,
                'order_type'          => 'dine_in',
                'source'              => 'pos',
                'is_b2c_retail'       => 1,
                'table_id'            => $tableMap['702-t1-demo'] ?? 0,
                'staff_id'            => $staff1,
                'customer_name'       => 'Table 1 Guests',
                'customer_phone'      => '+2348023330702',
                'guest_count'         => 4,
                'status'              => 'cooking',
                'payment_status'      => 'unpaid',
                'subtotal'            => 51000.00,
                'service_charge_percent' => 5.00,
                'service_charge_amount'  => 2550.00,
                'vat_percent'         => 7.50,
                'vat_amount'          => 3825.00,
                'consumption_tax_amt' => 2550.00,
                'total'               => 59925.00,
                'paid_amount'         => 0.00,
                'notes'               => 'Active KDS multi-station ticket (Kitchen + Grill + Bar).',
                'kitchen_fired_at'    => date('Y-m-d H:i:s', strtotime('-14 minutes')),
                'created_at'          => date('Y-m-d H:i:s', strtotime('-15 minutes')),
                'items' => [
                    ['sku' => '702-SKU-04', 'name' => 'Seafood Okra & Pounded Yam', 'station' => 'kitchen', 'price' => 19500.00, 'qty' => 1, 'kds_status' => 'cooking'],
                    ['sku' => '702-SKU-02', 'name' => 'Charcoal Peppered Croaker & Yam Fries', 'station' => 'grill', 'price' => 24500.00, 'qty' => 1, 'kds_status' => 'cooking'],
                    ['sku' => '702-SKU-05', 'name' => '702 Chapman Royale Pitcher', 'station' => 'bar', 'price' => 7500.00, 'qty' => 1, 'kds_status' => 'ready'],
                ],
                'payments' => [],
            ],
            [
                'order_number'        => 'ORD-702-1004',
                'order_hash'          => 'hash-702-1004',
                'branch_id'           => $viId,
                'token_number'        => 104,
                'order_type'          => 'qr_table',
                'source'              => 'qr_diner',
                'is_b2c_retail'       => 1,
                'table_id'            => $tableMap['702-t4-demo'] ?? 0,
                'staff_id'            => $staff2,
                'customer_name'       => 'Tunde Adeyemi (QR Guest)',
                'customer_phone'      => '+2348184440702',
                'guest_count'         => 2,
                'status'              => 'queued',
                'payment_status'      => 'unpaid',
                'subtotal'            => 22000.00,
                'service_charge_percent' => 5.00,
                'service_charge_amount'  => 1100.00,
                'vat_percent'         => 7.50,
                'vat_amount'          => 1650.00,
                'consumption_tax_amt' => 1100.00,
                'total'               => 25850.00,
                'paid_amount'         => 0.00,
                'notes'               => 'Ordered directly via Table 4 QR menu — extra spicy.',
                'created_at'          => date('Y-m-d H:i:s', strtotime('-5 minutes')),
                'items' => [
                    ['sku' => '702-SKU-07', 'name' => 'Spicy Goat Meat Asun', 'station' => 'grill', 'price' => 12500.00, 'qty' => 1, 'kds_status' => 'queued'],
                    ['sku' => '702-SKU-08', 'name' => 'Plantain & Gizzard Skewers (Gizdodo)', 'station' => 'kitchen', 'price' => 9500.00, 'qty' => 1, 'kds_status' => 'queued'],
                ],
                'payments' => [],
            ],
            [
                'order_number'        => 'ORD-702-1005',
                'order_hash'          => 'hash-702-1005',
                'branch_id'           => $lekkiId,
                'token_number'        => 105,
                'order_type'          => 'delivery',
                'source'              => 'pos',
                'is_b2c_retail'       => 1,
                'table_id'            => 0,
                'staff_id'            => $staff3,
                'customer_name'       => 'Seyi Balogun',
                'customer_phone'      => '+2348055550702',
                'delivery_address'    => '42 Freedom Way, Lekki Phase 1, Lagos',
                'guest_count'         => 1,
                'status'              => 'ready',
                'payment_status'      => 'unpaid',
                'subtotal'            => 41500.00,
                'service_charge_percent' => 0.00,
                'service_charge_amount'  => 0.00,
                'vat_percent'         => 7.50,
                'vat_amount'          => 3112.50,
                'consumption_tax_amt' => 3887.50,
                'total'               => 48500.00,
                'paid_amount'         => 0.00,
                'notes'               => 'COD Delivery assigned to rider 702-BIKE-01.',
                'created_at'          => date('Y-m-d H:i:s', strtotime('-42 minutes')),
                'ready_at'            => date('Y-m-d H:i:s', strtotime('-20 minutes')),
                'items' => [
                    ['sku' => '702-SKU-01', 'name' => '702 Smoky Party Jollof & Grilled Chicken', 'station' => 'kitchen', 'price' => 11500.00, 'qty' => 2, 'kds_status' => 'ready'],
                    ['sku' => '702-SKU-03', 'name' => '702 Signature Mixed Suya Platter', 'station' => 'grill', 'price' => 18500.00, 'qty' => 1, 'kds_status' => 'ready'],
                ],
                'payments' => [],
            ],
            [
                'order_number'        => 'ORD-702-1006',
                'order_hash'          => 'hash-702-1006',
                'branch_id'           => $lekkiId,
                'token_number'        => 106,
                'order_type'          => 'counter',
                'source'              => 'pos',
                'is_b2c_retail'       => 1,
                'table_id'            => 0,
                'staff_id'            => $staff3,
                'customer_name'       => 'Walk-in Guest (Void Demo)',
                'customer_phone'      => '+2348066660702',
                'guest_count'         => 1,
                'status'              => 'cancelled',
                'payment_status'      => 'unpaid',
                'subtotal'            => 11500.00,
                'service_charge_percent' => 0.00,
                'service_charge_amount'  => 0.00,
                'vat_percent'         => 7.50,
                'vat_amount'          => 862.50,
                'consumption_tax_amt' => 575.00,
                'total'               => 12937.50,
                'paid_amount'         => 0.00,
                'void_reason'         => 'Guest switched table order before firing',
                'void_approved_by'    => $primaryStaff,
                'notes'               => 'Cancelled cleanly using Manager Void PIN audit.',
                'created_at'          => date('Y-m-d H:i:s', strtotime('-95 minutes')),
                'items' => [
                    ['sku' => '702-SKU-01', 'name' => '702 Smoky Party Jollof & Grilled Chicken', 'station' => 'kitchen', 'price' => 11500.00, 'qty' => 1, 'kds_status' => 'cancelled'],
                ],
                'payments' => [],
            ],
        ];

        $orderMap = [];
        foreach ($orderDefs as $od) {
            $exOrd = $this->db->where('order_number', $od['order_number'])->get($p . 'q4i_rest_orders')->row();
            if ($exOrd) {
                $orderMap[$od['order_number']] = (int) $exOrd->id;
                $track('orders', false);
                continue;
            }
            $ordItems    = $od['items'];
            $ordPayments = $od['payments'];
            unset($od['items'], $od['payments']);
            $od['updated_at'] = $now;

            $this->db->insert($p . 'q4i_rest_orders', $od);
            $oid = (int) $this->db->insert_id();
            $orderMap[$od['order_number']] = $oid;
            $track('orders', true);

            foreach ($ordItems as $oi) {
                $this->db->insert($p . 'q4i_rest_order_items', [
                    'order_id'     => $oid,
                    'menu_item_id' => $menuMap[$oi['sku']] ?? 0,
                    'item_name'    => $oi['name'],
                    'station'      => $oi['station'],
                    'unit_price'   => $oi['price'],
                    'qty'          => $oi['qty'],
                    'line_total'   => $oi['price'] * $oi['qty'],
                    'kds_status'   => $oi['kds_status'],
                    'created_at'   => $od['created_at'],
                ]);
            }
            foreach ($ordPayments as $op) {
                $this->db->insert($p . 'q4i_rest_order_payments', [
                    'order_id'       => $oid,
                    'split_label'    => $op['split_label'],
                    'payment_method' => $op['payment_method'],
                    'amount'         => $op['amount'],
                    'reference'      => $op['reference'],
                    'recorded_by'    => $od['staff_id'],
                    'paid_at'        => $od['closed_at'] ?? $now,
                ]);
            }
        }

        // 5. Petty Cash Requisitions (Zero-Trust Imprest + Diesel Price Anomaly)
        $pcDefs = [
            [
                'req_code'           => 'PC-702-001',
                'branch_id'          => $viId,
                'requester_staff_id' => $staff2,
                'category'           => 'Diesel & Generator Fuel',
                'purpose'            => '20L AGO diesel for VIP Lounge backup generator',
                'unit_qty'           => 20.00,
                'requested_amount'   => 23600.00,
                'is_capex'           => 0,
                'required_tier'      => 2,
                'status'             => 'closed',
                'actual_spent'       => 23600.00,
                'change_returned'    => 0.00,
                'approved_by'        => $primaryStaff,
                'disbursed_by'       => $primaryStaff,
                'closed_by'          => $primaryStaff,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-2 days')),
            ],
            [
                'req_code'           => 'PC-702-002',
                'branch_id'          => $lekkiId,
                'requester_staff_id' => $staff1,
                'category'           => 'Diesel & Generator Fuel',
                'purpose'            => '20L emergency diesel purchase — flagged vs VI sibling rate',
                'unit_qty'           => 20.00,
                'requested_amount'   => 29000.00,
                'is_capex'           => 0,
                'required_tier'      => 2,
                'status'             => 'pending_approval',
                'actual_spent'       => 0.00,
                'change_returned'    => 0.00,
                'anomaly_note'       => 'PRICE ANOMALY: NGN 1,450.00/unit is +22.9% above sibling branch average (NGN 1,180.00/unit).',
                'created_at'         => date('Y-m-d H:i:s', strtotime('-6 hours')),
            ],
            [
                'req_code'           => 'PC-702-003',
                'branch_id'          => $lekkiId,
                'requester_staff_id' => $staff3,
                'category'           => 'Emergency Ingredients',
                'purpose'            => 'Urgent fresh habanero peppers & lime restock',
                'unit_qty'           => 1.00,
                'requested_amount'   => 8500.00,
                'is_capex'           => 0,
                'required_tier'      => 1,
                'status'             => 'change_due',
                'actual_spent'       => 7200.00,
                'change_returned'    => 1300.00,
                'approved_by'        => $primaryStaff,
                'disbursed_by'       => $primaryStaff,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-3 hours')),
            ],
            [
                'req_code'           => 'PC-702-004',
                'branch_id'          => $hubId,
                'requester_staff_id' => $staff2,
                'category'           => 'Repairs & Maintenance',
                'purpose'            => 'Strong Room Cold-Room Compressor Overhaul',
                'unit_qty'           => 1.00,
                'requested_amount'   => 185000.00,
                'is_capex'           => 1,
                'required_tier'      => 3,
                'status'             => 'pending_approval',
                'actual_spent'       => 0.00,
                'change_returned'    => 0.00,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-1 hour')),
            ],
        ];
        foreach ($pcDefs as $pc) {
            if ($this->db->where('req_code', $pc['req_code'])->get($p . 'q4i_rest_petty_req')->row()) {
                $track('petty_cash', false);
            } else {
                $this->db->insert($p . 'q4i_rest_petty_req', $pc);
                $track('petty_cash', true);
            }
        }

        // 6. Night Audits & Loans (using LoanAmortizationService::buildSchedule)
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $twoDaysAgo = date('Y-m-d', strtotime('-2 days'));
        $auditDefs = [
            [
                'audit_date'            => $yesterday,
                'branch_id'             => $lekkiId,
                'cashier_staff_id'      => $staff1,
                'expected_cash'         => 185000.00,
                'expected_pos_transfer' => 642500.00,
                'counted_cash'          => 185000.00,
                'counted_pos_slips'     => 642500.00,
                'cash_variance'         => 0.00,
                'status'                => 'closed',
                'morning_brief_sent'    => 1,
                'notes'                 => 'Clean zero-variance cash-up — Lekki Phase 1 shift closed.',
                'created_at'            => $yesterday . ' 23:45:00',
            ],
            [
                'audit_date'            => $twoDaysAgo,
                'branch_id'             => $viId,
                'cashier_staff_id'      => $staff2,
                'expected_cash'         => 210000.00,
                'expected_pos_transfer' => 980000.00,
                'counted_cash'          => 205500.00,
                'counted_pos_slips'     => 980000.00,
                'cash_variance'         => -4500.00,
                'status'                => 'closed',
                'morning_brief_sent'    => 1,
                'notes'                 => 'Shortage of NGN 4,500 logged for cashier IOU payroll deduction review.',
                'created_at'            => $twoDaysAgo . ' 23:52:00',
            ],
        ];
        foreach ($auditDefs as $ad) {
            $exAud = $this->db->where('branch_id', $ad['branch_id'])->where('audit_date', $ad['audit_date'])->get($p . 'q4i_rest_night_aud')->row();
            if ($exAud) {
                $track('night_audits', false);
            } else {
                $this->db->insert($p . 'q4i_rest_night_aud', $ad);
                $track('night_audits', true);
            }
        }

        $loanSvc  = new LoanAmortizationService($this->CI);
        $loanDefs = [
            [
                'branch_id'         => 0,
                'loan_type'         => 'bank_loan',
                'lender_or_staff'   => '[702 Demo] Providus Bank — Kitchen Equipment Facility',
                'staff_id'          => 0,
                'principal_amount'  => 4500000.00,
                'interest_rate_pct' => 18.00,
                'tenor_months'      => 24,
                'start_date'        => date('Y-m-d', strtotime('-2 months')),
            ],
            [
                'branch_id'         => $lekkiId,
                'loan_type'         => 'staff_advance',
                'lender_or_staff'   => '[702 Demo] Head Chef — Staff Salary Advance',
                'staff_id'          => $staff1,
                'principal_amount'  => 150000.00,
                'interest_rate_pct' => 0.00,
                'tenor_months'      => 3,
                'start_date'        => date('Y-m-d', strtotime('-1 month')),
            ],
        ];
        foreach ($loanDefs as $ld) {
            if ($this->db->where('lender_or_staff', $ld['lender_or_staff'])->get($p . 'q4i_rest_loans')->row()) {
                $track('loans', false);
                continue;
            }
            $calc = $loanSvc->buildSchedule($ld['principal_amount'], $ld['interest_rate_pct'], $ld['tenor_months'], $ld['start_date']);
            $this->db->insert($p . 'q4i_rest_loans', [
                'branch_id'             => $ld['branch_id'],
                'loan_type'             => $ld['loan_type'],
                'lender_or_staff'       => $ld['lender_or_staff'],
                'staff_id'              => $ld['staff_id'],
                'principal_amount'      => number_format($ld['principal_amount'], 2, '.', ''),
                'interest_rate_pct'     => number_format($ld['interest_rate_pct'], 2, '.', ''),
                'tenor_months'          => $ld['tenor_months'],
                'start_date'            => $ld['start_date'],
                'outstanding_principal' => number_format($ld['principal_amount'], 2, '.', ''),
                'monthly_payment'       => number_format($calc['monthly_payment'], 2, '.', ''),
                'schedule_json'         => json_encode($calc['schedule']),
                'accrued_months'        => 0,
                'status'                => 'active',
                'created_at'            => $now,
            ]);
            $track('loans', true);
        }

        // 7. Multi-UOM Rules, Strong Room Procurements & Inter-Branch Waybills
        $uomDefs = [
            ['commodity_id' => $cidRice, 'buying_unit_name' => '50kg Bag',    'counting_unit_name' => 'Bag',    'recipe_unit_name' => 'Grams', 'buy_to_recipe_factor' => 50000.0000, 'count_to_recipe_factor' => 50000.0000, 'agreed_vendor_price' => 86000.00],
            ['commodity_id' => $cidBeef, 'buying_unit_name' => '25kg Carton', 'counting_unit_name' => 'Carton', 'recipe_unit_name' => 'Grams', 'buy_to_recipe_factor' => 25000.0000, 'count_to_recipe_factor' => 25000.0000, 'agreed_vendor_price' => 112500.00],
            ['commodity_id' => $cidOil,  'buying_unit_name' => '25L Keg',     'counting_unit_name' => 'Keg',    'recipe_unit_name' => 'ml',    'buy_to_recipe_factor' => 25000.0000, 'count_to_recipe_factor' => 25000.0000, 'agreed_vendor_price' => 54000.00],
        ];
        foreach ($uomDefs as $ud) {
            if ($this->db->where('commodity_id', $ud['commodity_id'])->get($p . 'q4i_rest_units')->row()) {
                $track('uom_rules', false);
            } else {
                $this->db->insert($p . 'q4i_rest_units', $ud);
                $track('uom_rules', true);
            }
        }

        $procDefs = [
            [
                'batch_code'         => 'BAT-702-BEEF-01',
                'branch_id'          => $hubId,
                'commodity_id'       => $cidBeef,
                'vendor_name'        => 'Lekki Agro Cold Store',
                'step_stage'         => 'yield_logged',
                'urgency'            => 'normal',
                'purpose'            => 'Suya & Asun prime beef trimming batch (74% yield)',
                'ordered_qty'        => 25.0000,
                'blind_received_qty' => 25.0000,
                'unit_cost'          => 4500.00,
                'raw_weight_kg'      => 25.0000,
                'usable_yield_kg'    => 18.5000,
                'waste_loss_kg'      => 6.5000,
                'yield_pct'          => 74.00,
                'expiry_date'        => date('Y-m-d', strtotime('+4 days')), // FEFO 7-day alert!
                'requested_by'       => $staff2,
                'approved_by'        => $primaryStaff,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-2 days')),
            ],
            [
                'batch_code'         => 'BAT-702-RICE-01',
                'branch_id'          => $hubId,
                'commodity_id'       => $cidRice,
                'vendor_name'        => 'Mile 12 Parboiled Rice Distributors',
                'step_stage'         => 'approved',
                'urgency'            => 'normal',
                'purpose'            => 'Weekly 50kg long-grain Jollof rice stock — awaiting blind count',
                'ordered_qty'        => 12.0000,
                'blind_received_qty' => 0.0000,
                'unit_cost'          => 86000.00,
                'expiry_date'        => date('Y-m-d', strtotime('+180 days')),
                'requested_by'       => $staff2,
                'approved_by'        => $primaryStaff,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-1 day')),
            ],
            [
                'batch_code'         => 'BAT-702-FISH-01',
                'branch_id'          => $hubId,
                'commodity_id'       => $cidOil,
                'vendor_name'        => 'Epe Atlantic Fisheries & Oil Hub',
                'step_stage'         => 'requested',
                'urgency'            => 'urgent',
                'purpose'            => 'Weekend croaker grill & vegetable oil top-up — pending Ops approval',
                'ordered_qty'        => 8.0000,
                'blind_received_qty' => 0.0000,
                'unit_cost'          => 54000.00,
                'expiry_date'        => date('Y-m-d', strtotime('+21 days')),
                'requested_by'       => $staff3,
                'approved_by'        => 0,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-4 hours')),
            ],
        ];
        foreach ($procDefs as $pr) {
            if ($this->db->where('batch_code', $pr['batch_code'])->get($p . 'q4i_rest_procure')->row()) {
                $track('procurements', false);
            } else {
                $this->db->insert($p . 'q4i_rest_procure', $pr);
                $track('procurements', true);
            }
        }

        $xferDefs = [
            [
                'waybill_no'     => 'WB-702-001',
                'from_branch_id' => $hubId,
                'to_branch_id'   => $lekkiId,
                'status'         => 'received',
                'transfer_value' => 258000.00,
                'requested_by'   => $staff1,
                'approved_by'    => $primaryStaff,
                'issued_by'      => $staff2,
                'received_by'    => $staff1,
                'issued_at'      => date('Y-m-d H:i:s', strtotime('-1 day')),
                'received_at'    => date('Y-m-d H:i:s', strtotime('-20 hours')),
                'created_at'     => date('Y-m-d H:i:s', strtotime('-1 day')),
                'line'           => ['commodity_id' => $cidRice, 'unit_cost' => 86000.0000, 'qty_requested' => 3, 'qty_approved' => 3, 'qty_issued' => 3, 'qty_received' => 3, 'transit_loss_qty' => 0],
            ],
            [
                'waybill_no'     => 'WB-702-002',
                'from_branch_id' => $hubId,
                'to_branch_id'   => $viId,
                'status'         => 'in_transit',
                'transfer_value' => 225000.00,
                'requested_by'   => $staff2,
                'approved_by'    => $primaryStaff,
                'issued_by'      => $staff3,
                'issued_at'      => date('Y-m-d H:i:s', strtotime('-2 hours')),
                'created_at'     => date('Y-m-d H:i:s', strtotime('-3 hours')),
                'line'           => ['commodity_id' => $cidBeef, 'unit_cost' => 112500.0000, 'qty_requested' => 2, 'qty_approved' => 2, 'qty_issued' => 2, 'qty_received' => 0, 'transit_loss_qty' => 0],
            ],
        ];
        foreach ($xferDefs as $xd) {
            if ($this->db->where('waybill_no', $xd['waybill_no'])->get($p . 'q4i_rest_transfers')->row()) {
                $track('waybills', false);
                continue;
            }
            $line = $xd['line'];
            unset($xd['line']);
            $this->db->insert($p . 'q4i_rest_transfers', $xd);
            $tid = (int) $this->db->insert_id();
            $line['transfer_id'] = $tid;
            $this->db->insert($p . 'q4i_rest_xfer_items', $line);
            $track('waybills', true);
        }

        // 8. Clock-Ins, Delivery Fleet, Rider COD Gate & HR 3-Strike Records
        if (!$this->db->where('photo_path', '[702-demo-verified]')->get($p . 'q4i_rest_clocks')->row()) {
            $clockDefs = [
                ['staff_id' => $staff1, 'branch_id' => $lekkiId, 'wifi_ip' => '197.210.70.2', 'geofence_ok' => 1, 'cod_block_checked' => 1, 'photo_path' => '[702-demo-verified]', 'created_at' => date('Y-m-d 08:54:00')],
                ['staff_id' => $staff2, 'branch_id' => $viId,    'wifi_ip' => '197.210.70.3', 'geofence_ok' => 1, 'cod_block_checked' => 1, 'photo_path' => '[702-demo-verified]', 'created_at' => date('Y-m-d 09:02:00')],
            ];
            foreach ($clockDefs as $cl) {
                $this->db->insert($p . 'q4i_rest_clocks', $cl);
                $track('clocks', true);
            }
        } else {
            $track('clocks', false);
        }

        $vehDefs = [
            ['branch_id' => $lekkiId, 'plate_or_code' => '702-BIKE-01', 'fleet_type' => 'internal_bike', 'rider_staff_id' => $staff3, 'fuel_and_repair_mtd' => 38500.00, 'is_active' => 1],
            ['branch_id' => $hubId,   'plate_or_code' => '702-VAN-01',  'fleet_type' => 'cold_van',      'rider_staff_id' => $staff2, 'fuel_and_repair_mtd' => 142000.00,'is_active' => 1],
        ];
        $vehMap = [];
        foreach ($vehDefs as $vd) {
            $exVeh = $this->db->where('plate_or_code', $vd['plate_or_code'])->get($p . 'q4i_rest_vehicles')->row();
            if ($exVeh) {
                $vehMap[$vd['plate_or_code']] = (int) $exVeh->id;
                $track('vehicles', false);
            } else {
                $this->db->insert($p . 'q4i_rest_vehicles', $vd);
                $vehMap[$vd['plate_or_code']] = (int) $this->db->insert_id();
                $track('vehicles', true);
            }
        }

        $ord1001 = $orderMap['ORD-702-1001'] ?? 0;
        $ord1005 = $orderMap['ORD-702-1005'] ?? 0;
        if ($ord1001 > 0 && !$this->db->where('order_id', $ord1001)->get($p . 'q4i_rest_dispatch')->row()) {
            $this->db->insert($p . 'q4i_rest_dispatch', [
                'order_id'       => $ord1001,
                'branch_id'      => $lekkiId,
                'vehicle_id'     => $vehMap['702-BIKE-01'] ?? 0,
                'rider_staff_id' => $staff3,
                'delivery_fee'   => 2500.00,
                'cod_expected'   => 24500.00,
                'cod_remitted'   => 24500.00,
                'cod_status'     => 'settled',
                'settled_by'     => $primaryStaff,
                'dispatched_at'  => date('Y-m-d H:i:s', strtotime('-3 hours')),
                'delivered_at'   => date('Y-m-d H:i:s', strtotime('-2 hours 20 minutes')),
            ]);
            $track('dispatches', true);
        }
        if ($ord1005 > 0 && !$this->db->where('order_id', $ord1005)->get($p . 'q4i_rest_dispatch')->row()) {
            $this->db->insert($p . 'q4i_rest_dispatch', [
                'order_id'       => $ord1005,
                'branch_id'      => $lekkiId,
                'vehicle_id'     => $vehMap['702-BIKE-01'] ?? 0,
                'rider_staff_id' => $staff3,
                'delivery_fee'   => 3000.00,
                'cod_expected'   => 48500.00,
                'cod_remitted'   => 0.00,
                'cod_status'     => 'pending_remittance',
                'settled_by'     => 0,
                'dispatched_at'  => date('Y-m-d H:i:s', strtotime('-25 minutes')),
            ]);
            $track('dispatches', true);
        }

        $hrDefs = [
            [
                'staff_id'         => $staff3,
                'branch_id'        => $lekkiId,
                'record_type'      => 'query',
                'reason'           => '[702 Demo] Late morning shift arrival (28 mins after 09:00 AM briefing).',
                'staff_reply'      => null,
                'deduction_amount' => 0.00,
                'strike_points'    => 1,
                'status'           => 'open',
                'created_at'       => date('Y-m-d H:i:s', strtotime('-1 day')),
            ],
            [
                'staff_id'         => $staff2,
                'branch_id'        => $viId,
                'record_type'      => 'warning',
                'reason'           => '[702 Demo] Repeated till shortage variance exceeding NGN 3,000 tolerance.',
                'staff_reply'      => 'Acknowledged — requested dual recount at shift handover going forward.',
                'deduction_amount' => 5000.00,
                'strike_points'    => 2,
                'status'           => 'replied',
                'created_at'       => date('Y-m-d H:i:s', strtotime('-3 days')),
            ],
        ];
        foreach ($hrDefs as $hr) {
            if ($this->db->where('reason', $hr['reason'])->get($p . 'q4i_rest_hr_strikes')->row()) {
                $track('hr_strikes', false);
            } else {
                $this->db->insert($p . 'q4i_rest_hr_strikes', $hr);
                $track('hr_strikes', true);
            }
        }

        // 9. Guest Feedback & 3-Star Recovery Escalation
        $ord1002 = $orderMap['ORD-702-1002'] ?? 0;
        $ord1006 = $orderMap['ORD-702-1006'] ?? 0;
        $fbDefs  = [
            [
                'order_id'           => $ord1001,
                'branch_id'          => $lekkiId,
                'waiter_staff_id'    => $staff1,
                'customer_phone'     => '+2348031110702',
                'rating_food'        => 5,
                'rating_service'     => 5,
                'rating_ambience'    => 5,
                'avg_rating'         => 5.00,
                'comment'            => 'Best smoky Jollof in Lekki Phase 1! Fast table service.',
                'sentiment'          => 'positive',
                'ticket_status'      => 'none',
                'reward_coupon_code' => null,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-1 hour 40 minutes')),
            ],
            [
                'order_id'           => $ord1002,
                'branch_id'          => $viId,
                'waiter_staff_id'    => $staff2,
                'customer_phone'     => '+2348092220702',
                'rating_food'        => 5,
                'rating_service'     => 5,
                'rating_ambience'    => 4,
                'avg_rating'         => 4.67,
                'comment'            => 'VIP Cabana bottle service was smooth for our corporate guests.',
                'sentiment'          => 'positive',
                'ticket_status'      => 'none',
                'reward_coupon_code' => null,
                'created_at'         => date('Y-m-d H:i:s', strtotime('-55 minutes')),
            ],
            [
                'order_id'           => $ord1006,
                'branch_id'          => $lekkiId,
                'waiter_staff_id'    => $staff3,
                'customer_phone'     => '+2348066660702',
                'rating_food'        => 3,
                'rating_service'     => 2,
                'rating_ambience'    => 2,
                'avg_rating'         => 2.33,
                'comment'            => 'Wait time at counter during peak lunch was longer than expected.',
                'sentiment'          => 'negative',
                'ticket_status'      => 'escalated',
                'reward_coupon_code' => 'CARE-702VIP',
                'escalated_at'       => date('Y-m-d H:i:s', strtotime('-40 minutes')),
                'created_at'         => date('Y-m-d H:i:s', strtotime('-40 minutes')),
            ],
        ];
        foreach ($fbDefs as $fb) {
            if ($fb['order_id'] <= 0) {
                continue;
            }
            if ($this->db->where('order_id', $fb['order_id'])->get($p . 'q4i_rest_feedback')->row()) {
                $track('feedback', false);
            } else {
                $this->db->insert($p . 'q4i_rest_feedback', $fb);
                $track('feedback', true);
            }
        }

        // Apply Restaurant + VIP Lounge operating preset if onboarding not done yet
        if (function_exists('get_option') && get_option('q4i_rest_onboarding_done') != '1' && function_exists('q4i_restaurant_apply_preset')) {
            q4i_restaurant_apply_preset('restaurant_lounge');
        }
        if (function_exists('update_option')) {
            update_option('q4i_rest_702_demo_seeded', '1');
        }

        return [
            'ok'      => true,
            'created' => $created,
            'skipped' => $skipped,
            'summary' => sprintf(
                '702 Restaurant & Lounge demo ready (%d new record(s) added, %d already present).',
                array_sum($created),
                array_sum($skipped)
            ),
        ];
    }

    /**
     * Remove ONLY deterministic 702 demo records (child tables first for integrity).
     *
     * @return array
     */
    public function clear702DemoData()
    {
        if (!$this->db) {
            throw new \RuntimeException('Database connection is not available.');
        }
        $p       = db_prefix();
        $deleted = [];

        // Gather 702 order IDs first
        $orderIds = [];
        if ($this->db->table_exists($p . 'q4i_rest_orders')) {
            $rows = $this->db->like('order_number', 'ORD-702-', 'after')->select('id')->get($p . 'q4i_rest_orders')->result();
            foreach ($rows as $r) {
                $orderIds[] = (int) $r->id;
            }
        }

        // Child rows tied to 702 orders
        if (!empty($orderIds)) {
            foreach (['q4i_rest_feedback', 'q4i_rest_dispatch', 'q4i_rest_order_payments', 'q4i_rest_order_items', 'q4i_rest_stock_logs'] as $childTbl) {
                if ($this->db->table_exists($p . $childTbl)) {
                    $this->db->where_in('order_id', $orderIds)->delete($p . $childTbl);
                    $deleted[$childTbl] = $this->db->affected_rows();
                }
            }
        }
        if ($this->db->table_exists($p . 'q4i_rest_feedback')) {
            $this->db->like('reward_coupon_code', 'CARE-702', 'after')->delete($p . 'q4i_rest_feedback');
        }
        if ($this->db->table_exists($p . 'q4i_rest_orders')) {
            $this->db->like('order_number', 'ORD-702-', 'after')->delete($p . 'q4i_rest_orders');
            $deleted['orders'] = $this->db->affected_rows();
        }

        // Vehicles & Clocks & HR Strikes
        if ($this->db->table_exists($p . 'q4i_rest_vehicles')) {
            $this->db->group_start()
                ->like('plate_or_code', '702-BIKE-', 'after')
                ->or_like('plate_or_code', '702-VAN-', 'after')
                ->group_end()
                ->delete($p . 'q4i_rest_vehicles');
            $deleted['vehicles'] = $this->db->affected_rows();
        }
        if ($this->db->table_exists($p . 'q4i_rest_clocks')) {
            $this->db->where('photo_path', '[702-demo-verified]')->delete($p . 'q4i_rest_clocks');
            $deleted['clocks'] = $this->db->affected_rows();
        }
        if ($this->db->table_exists($p . 'q4i_rest_hr_strikes')) {
            $this->db->like('reason', '[702 Demo]', 'after')->delete($p . 'q4i_rest_hr_strikes');
            $deleted['hr_strikes'] = $this->db->affected_rows();
        }

        // Waybills (items first)
        if ($this->db->table_exists($p . 'q4i_rest_transfers')) {
            $xRows = $this->db->like('waybill_no', 'WB-702-', 'after')->select('id')->get($p . 'q4i_rest_transfers')->result();
            $xIds  = array_map(function ($r) {
                return (int) $r->id;
            }, $xRows);
            if (!empty($xIds) && $this->db->table_exists($p . 'q4i_rest_xfer_items')) {
                $this->db->where_in('transfer_id', $xIds)->delete($p . 'q4i_rest_xfer_items');
            }
            $this->db->like('waybill_no', 'WB-702-', 'after')->delete($p . 'q4i_rest_transfers');
            $deleted['waybills'] = $this->db->affected_rows();
        }

        // Procurement & Petty Cash & Loans
        if ($this->db->table_exists($p . 'q4i_rest_procure')) {
            $this->db->like('batch_code', 'BAT-702-', 'after')->delete($p . 'q4i_rest_procure');
            $deleted['procurements'] = $this->db->affected_rows();
        }
        if ($this->db->table_exists($p . 'q4i_rest_petty_req')) {
            $this->db->like('req_code', 'PC-702-', 'after')->delete($p . 'q4i_rest_petty_req');
            $deleted['petty_cash'] = $this->db->affected_rows();
        }
        if ($this->db->table_exists($p . 'q4i_rest_loans')) {
            $this->db->like('lender_or_staff', '[702 Demo]', 'after')->delete($p . 'q4i_rest_loans');
            $deleted['loans'] = $this->db->affected_rows();
        }

        // Branches, Night Audits & Imprest Wallets
        $branchIds = [];
        if ($this->db->table_exists($p . 'q4i_rest_branches')) {
            $bRows = $this->db->where_in('branch_code', ['702_HUB', '702_LEKKI', '702_VI'])->select('id')->get($p . 'q4i_rest_branches')->result();
            foreach ($bRows as $br) {
                $branchIds[] = (int) $br->id;
            }
        }
        if (!empty($branchIds)) {
            if ($this->db->table_exists($p . 'q4i_rest_night_aud')) {
                $this->db->where_in('branch_id', $branchIds)->delete($p . 'q4i_rest_night_aud');
                $deleted['night_audits'] = $this->db->affected_rows();
            }
            if ($this->db->table_exists($p . 'q4i_rest_petty_wlt')) {
                $this->db->where_in('branch_id', $branchIds)->delete($p . 'q4i_rest_petty_wlt');
                $deleted['wallets'] = $this->db->affected_rows();
            }
            if ($this->db->table_exists($p . 'q4i_rest_branches')) {
                $this->db->where_in('id', $branchIds)->delete($p . 'q4i_rest_branches');
                $deleted['branches'] = $this->db->affected_rows();
            }
        }

        // Menu Items & Categories & Tables & Zones
        if ($this->db->table_exists($p . 'q4i_rest_menu_items')) {
            $this->db->like('sku', '702-SKU-', 'after')->delete($p . 'q4i_rest_menu_items');
            $deleted['menu_items'] = $this->db->affected_rows();
        }
        if ($this->db->table_exists($p . 'q4i_rest_categories')) {
            $this->db->like('slug', '702-', 'after')->delete($p . 'q4i_rest_categories');
            $deleted['categories'] = $this->db->affected_rows();
        }
        if ($this->db->table_exists($p . 'q4i_rest_tables')) {
            $this->db->group_start()
                ->like('qr_token', '702-t', 'after')
                ->or_like('qr_token', '702-vip', 'after')
                ->group_end()
                ->delete($p . 'q4i_rest_tables');
            $deleted['tables'] = $this->db->affected_rows();
        }
        if ($this->db->table_exists($p . 'q4i_rest_zones')) {
            $this->db->where_in('name', ['702 Main Dining Hall', '702 VIP Lounge & Cabanas'])->delete($p . 'q4i_rest_zones');
            $deleted['zones'] = $this->db->affected_rows();
        }

        if (function_exists('update_option')) {
            update_option('q4i_rest_702_demo_seeded', '0');
        }

        return [
            'ok'      => true,
            'deleted' => $deleted,
            'summary' => 'All 702 Restaurant & Lounge demo records were removed cleanly.',
        ];
    }

    /**
     * Strictly read-only showcase payload for /demo/702 public interactive presentation.
     * Never writes to the database and works gracefully even on an empty tenant DB.
     *
     * @return array
     */
    public function getShowcasePayload()
    {
        $isSeeded   = false;
        $liveQrUrl  = $this->siteUrl('dine');
        $liveVipUrl = $this->siteUrl('dine');

        if ($this->db) {
            $p = db_prefix();
            if ($this->db->table_exists($p . 'q4i_rest_branches')) {
                $isSeeded = (bool) $this->db->where('branch_code', '702_LEKKI')->get($p . 'q4i_rest_branches')->row();
            }
            if ($this->db->table_exists($p . 'q4i_rest_tables')) {
                $t1 = $this->db->select('qr_token')->where('qr_token', '702-t1-demo')->get($p . 'q4i_rest_tables')->row();
                if ($t1 && !empty($t1->qr_token)) {
                    $liveQrUrl = $this->siteUrl('dine/' . $t1->qr_token);
                }
                $vip = $this->db->select('qr_token')->where('qr_token', '702-vip1-demo')->get($p . 'q4i_rest_tables')->row();
                if ($vip && !empty($vip->qr_token)) {
                    $liveVipUrl = $this->siteUrl('dine/' . $vip->qr_token);
                }
            }
        }

        return [
            'brand' => [
                'name'         => '702 Restaurant & Lounge',
                'short_name'   => '702',
                'currency'     => 'NGN',
                'symbol'       => '₦',
                'location'     => 'Lagos, Nigeria (Lekki Phase 1 · Victoria Island · Central Hub)',
                'tagline'      => 'Full Hospitality Operating System — Built for Multi-Branch Control, Zero Leakage & Executive Visibility',
                'date_label'   => date('F Y'),
                'is_seeded'    => $isSeeded,
                'live_qr_url'  => $liveQrUrl,
                'live_vip_url' => $liveVipUrl,
            ],
            'group_kpis' => [
                'mtd_net_sales'     => 18450000,
                'operating_profit'  => 6215000,
                'profit_margin_pct' => 33.7,
                'imprest_on_hand'   => 735900,
                'active_debt'       => 4650000,
                'next_30d_due'      => 274628,
                'avg_guest_rating'  => 4.5,
                'open_escalations'  => 1,
                'open_orders_count' => 3,
                'low_stock_alerts'  => 1,
                'fefo_alerts'       => 1,
            ],
            'branches' => [
                [
                    'code'                => '702_HUB',
                    'name'                => '702 Central Strong Room (Hub)',
                    'is_hub'              => true,
                    'address'             => 'Plot 14, Lekki-Epe Central Commissary, Lagos',
                    'wifi_ip'             => '197.210.70.1',
                    'geofence_m'          => 150,
                    'consumption_tax_pct' => 0.0,
                    'float_limit'         => 500000,
                    'imprest_balance'     => 415000,
                    'net_sales'           => 0,
                    'cogs'                => 0,
                    'petty_expenses'      => 185000,
                    'consumption_tax'     => 0,
                    'net_profit'          => -185000,
                    'margin_pct'          => 0.0,
                    'role_note'           => 'Central bulk procurement, blind receiving, butcher yield & inter-branch waybill dispatch.',
                ],
                [
                    'code'                => '702_LEKKI',
                    'name'                => '702 Lekki Phase 1 Flagship',
                    'is_hub'              => false,
                    'address'             => '18 Admiralty Way, Lekki Phase 1, Lagos',
                    'wifi_ip'             => '197.210.70.2',
                    'geofence_m'          => 150,
                    'consumption_tax_pct' => 5.0,
                    'float_limit'         => 200000,
                    'imprest_balance'     => 148500,
                    'net_sales'           => 8620000,
                    'cogs'                => 3792800,
                    'petty_expenses'      => 684000,
                    'consumption_tax'     => 431000,
                    'net_profit'          => 4143200,
                    'margin_pct'          => 48.1,
                    'role_note'           => 'High-volume family dining, takeaway counter, delivery bike COD hub & main kitchen.',
                ],
                [
                    'code'                => '702_VI',
                    'name'                => '702 Victoria Island Lounge',
                    'is_hub'              => false,
                    'address'             => '702 Adeola Odeku Street, Victoria Island, Lagos',
                    'wifi_ip'             => '197.210.70.3',
                    'geofence_m'          => 150,
                    'consumption_tax_pct' => 5.0,
                    'float_limit'         => 200000,
                    'imprest_balance'     => 172400,
                    'net_sales'           => 9830000,
                    'cogs'                => 4915000,
                    'petty_expenses'      => 812000,
                    'consumption_tax'     => 491500,
                    'net_profit'          => 4103000,
                    'margin_pct'          => 41.7,
                    'role_note'           => 'Corporate hosting, VIP cabanas, Hennessy bottle service & late-night grill lounge.',
                ],
            ],
            'menu' => [
                ['sku' => '702-SKU-01', 'name' => '702 Smoky Party Jollof & Grilled Chicken', 'category' => 'Signature Mains', 'station' => 'kitchen', 'price' => 11500,  'cost' => 4800,  'stock' => 42, 'low' => 8,  'prep' => 18, 'tag' => 'Best Seller',        'recipe_g' => 250, 'uom_idx' => 0],
                ['sku' => '702-SKU-02', 'name' => 'Charcoal Peppered Croaker & Yam Fries',    'category' => 'Grill & Suya',    'station' => 'grill',   'price' => 24500,  'cost' => 11200, 'stock' => 3,  'low' => 6,  'prep' => 25, 'tag' => 'Low Stock Alert',    'recipe_g' => 400, 'uom_idx' => 2],
                ['sku' => '702-SKU-03', 'name' => '702 Signature Mixed Suya Platter',         'category' => 'Grill & Suya',    'station' => 'grill',   'price' => 18500,  'cost' => 8400,  'stock' => 28, 'low' => 6,  'prep' => 16, 'tag' => 'Sharing Plate',      'recipe_g' => 350, 'uom_idx' => 1],
                ['sku' => '702-SKU-04', 'name' => 'Seafood Okra & Pounded Yam',               'category' => 'Signature Mains', 'station' => 'kitchen', 'price' => 19500,  'cost' => 8900,  'stock' => 19, 'low' => 5,  'prep' => 20, 'tag' => 'Native Special',     'recipe_g' => 300, 'uom_idx' => 2],
                ['sku' => '702-SKU-05', 'name' => '702 Chapman Royale Pitcher',               'category' => 'VIP Bar',         'station' => 'bar',     'price' => 7500,   'cost' => 2100,  'stock' => 55, 'low' => 10, 'prep' => 5,  'tag' => 'High Margin',        'recipe_g' => 120, 'uom_idx' => 2],
                ['sku' => '702-SKU-06', 'name' => 'Hennessy VSOP VIP Bottle Service',         'category' => 'VIP Bar',         'station' => 'bar',     'price' => 145000, 'cost' => 96000, 'stock' => 11, 'low' => 4,  'prep' => 4,  'tag' => 'Bottle Service',     'recipe_g' => 700, 'uom_idx' => 2],
                ['sku' => '702-SKU-07', 'name' => 'Spicy Goat Meat Asun',                     'category' => 'Grill & Suya',    'station' => 'grill',   'price' => 12500,  'cost' => 5800,  'stock' => 24, 'low' => 6,  'prep' => 14, 'tag' => 'Lounge Favorite',    'recipe_g' => 280, 'uom_idx' => 1],
                ['sku' => '702-SKU-08', 'name' => 'Plantain & Gizzard Skewers (Gizdodo)',     'category' => 'Starters',        'station' => 'kitchen', 'price' => 9500,   'cost' => 4100,  'stock' => 30, 'low' => 6,  'prep' => 12, 'tag' => 'Popular Starter',    'recipe_g' => 200, 'uom_idx' => 2],
            ],
            'uom_rules' => [
                ['ingredient' => 'Long-Grain Parboiled Rice', 'buy_unit' => '50kg Bag',    'count_unit' => 'Bag',    'recipe_unit' => 'Grams', 'factor' => 50000, 'agreed_price' => 86000],
                ['ingredient' => 'Prime Beef (Suya / Asun)',  'buy_unit' => '25kg Carton', 'count_unit' => 'Carton', 'recipe_unit' => 'Grams', 'factor' => 25000, 'agreed_price' => 112500],
                ['ingredient' => 'Refined Vegetable Oil',     'buy_unit' => '25L Keg',     'count_unit' => 'Keg',    'recipe_unit' => 'ml',    'factor' => 25000, 'agreed_price' => 54000],
            ],
            'tables' => [
                ['code' => '702-T1',   'name' => 'Table 1 (Window)',  'zone' => 'Main Dining Hall',      'seats' => 4,  'min_spend' => 0,      'current_spend' => 59925,  'status' => 'occupied',  'order_no' => 'ORD-702-1003', 'token' => '702-t1-demo'],
                ['code' => '702-T2',   'name' => 'Table 2 (Center)',  'zone' => 'Main Dining Hall',      'seats' => 4,  'min_spend' => 0,      'current_spend' => 0,      'status' => 'available', 'order_no' => null,           'token' => '702-t2-demo'],
                ['code' => '702-T3',   'name' => 'Table 3 (Family)',  'zone' => 'Main Dining Hall',      'seats' => 6,  'min_spend' => 0,      'current_spend' => 0,      'status' => 'available', 'order_no' => null,           'token' => '702-t3-demo'],
                ['code' => '702-T4',   'name' => 'Table 4 (Terrace)', 'zone' => 'Main Dining Hall',      'seats' => 4,  'min_spend' => 0,      'current_spend' => 25850,  'status' => 'occupied',  'order_no' => 'ORD-702-1004', 'token' => '702-t4-demo'],
                ['code' => '702-VIP1', 'name' => 'VIP Cabana 1',      'zone' => 'VIP Lounge & Cabanas',  'seats' => 8,  'min_spend' => 150000, 'current_spend' => 230300, 'status' => 'occupied',  'order_no' => 'ORD-702-1002', 'token' => '702-vip1-demo'],
                ['code' => '702-VIP2', 'name' => 'VIP Lounge Booth',  'zone' => 'VIP Lounge & Cabanas',  'seats' => 10, 'min_spend' => 250000, 'current_spend' => 95000,  'status' => 'reserved',  'order_no' => null,           'token' => '702-vip2-demo'],
            ],
            'kds_tickets' => [
                ['id' => 'KDS-1', 'order_no' => 'ORD-702-1003', 'table' => 'Table 1 · Lekki', 'station' => 'kitchen', 'item' => '1× Seafood Okra & Pounded Yam',          'note' => 'Serve hot, light oil',    'mins' => 14, 'status' => 'cooking'],
                ['id' => 'KDS-2', 'order_no' => 'ORD-702-1003', 'table' => 'Table 1 · Lekki', 'station' => 'grill',   'item' => '1× Charcoal Peppered Croaker & Yam Fries','note' => 'Extra pepper glaze',      'mins' => 14, 'status' => 'cooking'],
                ['id' => 'KDS-3', 'order_no' => 'ORD-702-1003', 'table' => 'Table 1 · Lekki', 'station' => 'bar',     'item' => '1× 702 Chapman Royale Pitcher',          'note' => 'With extra cucumber ice', 'mins' => 4,  'status' => 'ready'],
                ['id' => 'KDS-4', 'order_no' => 'ORD-702-1004', 'table' => 'Table 4 · VI QR', 'station' => 'grill',   'item' => '1× Spicy Goat Meat Asun',                'note' => 'QR Order — Lagos hot',    'mins' => 5,  'status' => 'queued'],
                ['id' => 'KDS-5', 'order_no' => 'ORD-702-1004', 'table' => 'Table 4 · VI QR', 'station' => 'kitchen', 'item' => '1× Plantain & Gizzard Skewers (Gizdodo)','note' => 'QR Order — no onions',    'mins' => 5,  'status' => 'queued'],
                ['id' => 'KDS-6', 'order_no' => 'ORD-702-1005', 'table' => 'Delivery COD',    'station' => 'grill',   'item' => '1× 702 Signature Mixed Suya Platter',    'note' => 'Seal in foil for bike',   'mins' => 22, 'status' => 'ready'],
            ],
            'petty_cash' => [
                ['code' => 'PC-702-001', 'branch' => 'VI Lounge',    'category' => 'Diesel & Generator Fuel', 'qty' => 20, 'amount' => 23600,  'actual' => 23600, 'change' => 0,    'tier' => 2, 'status' => 'closed',           'purpose' => '20L AGO diesel (₦1,180/L benchmark)',                   'anomaly' => null],
                ['code' => 'PC-702-002', 'branch' => 'Lekki Flagship','category' => 'Diesel & Generator Fuel','qty' => 20, 'amount' => 29000,  'actual' => 0,     'change' => 0,    'tier' => 2, 'status' => 'pending_approval', 'purpose' => '20L emergency diesel purchase',                         'anomaly' => 'PRICE ANOMALY: ₦1,450/L is +22.9% above VI sibling branch (₦1,180/L)'],
                ['code' => 'PC-702-003', 'branch' => 'Lekki Flagship','category' => 'Emergency Ingredients',  'qty' => 1,  'amount' => 8500,   'actual' => 7200,  'change' => 1300, 'tier' => 1, 'status' => 'change_due',       'purpose' => 'Fresh habanero & lime restock (requester locked)',      'anomaly' => null],
                ['code' => 'PC-702-004', 'branch' => 'Strong Room',  'category' => 'Repairs & Maintenance',   'qty' => 1,  'amount' => 185000, 'actual' => 0,     'change' => 0,    'tier' => 3, 'status' => 'pending_approval', 'purpose' => 'Cold-Room Compressor Overhaul (Capex → MD approval)',    'anomaly' => null],
            ],
            'procurements' => [
                ['batch' => 'BAT-702-BEEF-01', 'item' => 'Prime Beef (Suya/Asun)',     'vendor' => 'Lekki Agro Cold Store',            'stage' => 'yield_logged', 'ordered_qty' => 25, 'received_qty' => 25, 'unit_cost' => 4500,  'raw_kg' => 25, 'usable_kg' => 18.5, 'waste_kg' => 6.5, 'yield_pct' => 74.0, 'expiry' => date('Y-m-d', strtotime('+4 days')),   'fefo_alert' => true],
                ['batch' => 'BAT-702-RICE-01', 'item' => '50kg Parboiled Rice Bags',   'vendor' => 'Mile 12 Distributors',             'stage' => 'approved',     'ordered_qty' => 12, 'received_qty' => 0,  'unit_cost' => 86000, 'raw_kg' => 0,  'usable_kg' => 0,    'waste_kg' => 0,   'yield_pct' => 0,    'expiry' => date('Y-m-d', strtotime('+180 days')), 'fefo_alert' => false],
                ['batch' => 'BAT-702-FISH-01', 'item' => 'Vegetable Oil 25L Kegs',     'vendor' => 'Epe Atlantic Fisheries & Oil Hub', 'stage' => 'requested',    'ordered_qty' => 8,  'received_qty' => 0,  'unit_cost' => 54000, 'raw_kg' => 0,  'usable_kg' => 0,    'waste_kg' => 0,   'yield_pct' => 0,    'expiry' => date('Y-m-d', strtotime('+21 days')),  'fefo_alert' => false],
            ],
            'waybills' => [
                ['waybill_no' => 'WB-702-001', 'from' => 'Strong Room Hub', 'to' => 'Lekki Flagship', 'item' => '3× 50kg Rice Bags',   'value' => 258000, 'issued' => 3, 'received' => 3, 'loss' => 0, 'status' => 'received'],
                ['waybill_no' => 'WB-702-002', 'from' => 'Strong Room Hub', 'to' => 'VI Lounge',      'item' => '2× 25kg Beef Cartons','value' => 225000, 'issued' => 2, 'received' => 0, 'loss' => 0, 'status' => 'in_transit'],
            ],
            'night_audits' => [
                [
                    'date'          => date('Y-m-d', strtotime('-1 day')),
                    'branch'        => '702 Lekki Phase 1 Flagship',
                    'cashier'       => 'Amaka (Lead Cashier)',
                    'expected_cash' => 185000,
                    'counted_cash'  => 185000,
                    'expected_pos'  => 642500,
                    'counted_pos'   => 642500,
                    'variance'      => 0,
                    'gl_ref'        => 'JRN-702-0841',
                    'iou_status'    => 'None required — balanced',
                ],
                [
                    'date'          => date('Y-m-d', strtotime('-2 days')),
                    'branch'        => '702 Victoria Island Lounge',
                    'cashier'       => 'Kemi (Night Cashier)',
                    'expected_cash' => 210000,
                    'counted_cash'  => 205500,
                    'expected_pos'  => 980000,
                    'counted_pos'   => 980000,
                    'variance'      => -4500,
                    'gl_ref'        => 'JRN-702-0837',
                    'iou_status'    => 'Auto-posted Staff IOU #42 (Payroll link)',
                ],
            ],
            'morning_brief' => [
                'subject' => '6:00 AM MD Morning Brief — 702 Restaurant & Lounge',
                'sales'   => 1817500,
                'cash_up' => 'Lekki balanced (₦0 variance) · VI prior shift shortage (-₦4,500 logged to IOU)',
                'alerts'  => [
                    'Diesel anomaly flagged on PC-702-002 (₦1,450/L vs ₦1,180/L sibling rate)',
                    'FEFO Expiry warning: BAT-702-BEEF-01 expires in 4 days',
                    '1 escalated 2.3-star guest recovery ticket (Coupon CARE-702VIP issued)',
                ],
            ],
            'loans' => [
                ['name' => 'Providus Bank — Kitchen Equipment Facility', 'type' => 'Bank Loan',     'principal' => 4500000, 'rate' => 18.0, 'tenor' => 24, 'monthly' => 224628, 'outstanding' => 4500000],
                ['name' => 'Head Chef — Staff Salary Advance',         'type' => 'Staff Advance', 'principal' => 150000,  'rate' => 0.0,  'tenor' => 3,  'monthly' => 50000,  'outstanding' => 150000],
            ],
            'clocks' => [
                ['staff' => 'Amaka O.',   'role' => 'Branch Cashier', 'branch' => 'Lekki Flagship', 'time' => '08:54 AM', 'ip' => '197.210.70.2', 'gps' => '32m inside 150m', 'photo' => 'Verified Selfie', 'status' => 'On Shift'],
                ['staff' => 'Chinedu E.', 'role' => 'VIP Supervisor', 'branch' => 'VI Lounge',      'time' => '09:02 AM', 'ip' => '197.210.70.3', 'gps' => '18m inside 150m', 'photo' => 'Verified Selfie', 'status' => 'On Shift'],
                ['staff' => 'Ibrahim S.', 'role' => 'Dispatch Rider', 'branch' => 'Lekki Flagship', 'time' => '09:28 AM', 'ip' => '197.210.70.2', 'gps' => '45m inside 150m', 'photo' => 'Verified Selfie', 'status' => 'COD Blocked'],
            ],
            'vehicles' => [
                ['code' => '702-BIKE-01', 'type' => 'Internal Dispatch Bike', 'branch' => 'Lekki Flagship', 'rider' => 'Ibrahim S.', 'mtd_cost' => 38500,  'status' => 'Out on Delivery'],
                ['code' => '702-VAN-01',  'type' => 'Cold-Chain Supply Van',  'branch' => 'Strong Room',    'rider' => 'Emeka D.',   'mtd_cost' => 142000, 'status' => 'In Transit (WB-702-002)'],
            ],
            'dispatches' => [
                ['order_no' => 'ORD-702-1001', 'customer' => 'Amaka Okafor', 'vehicle' => '702-BIKE-01', 'fee' => 2500, 'cod_expected' => 24500, 'cod_remitted' => 24500, 'status' => 'settled'],
                ['order_no' => 'ORD-702-1005', 'customer' => 'Seyi Balogun', 'vehicle' => '702-BIKE-01', 'fee' => 3000, 'cod_expected' => 48500, 'cod_remitted' => 0,     'status' => 'pending_remittance'],
            ],
            'hr_strikes' => [
                ['staff' => 'Ibrahim S.', 'branch' => 'Lekki Flagship', 'type' => 'Query',   'points' => 1, 'deduction' => 0,    'reason' => 'Late morning shift arrival (28 mins after 09:00 AM briefing).',       'reply' => 'Awaiting staff reply',                                                'status' => 'open'],
                ['staff' => 'Kemi A.',    'branch' => 'VI Lounge',      'type' => 'Warning', 'points' => 2, 'deduction' => 5000, 'reason' => 'Repeated till shortage variance exceeding ₦3,000 tolerance.',         'reply' => 'Acknowledged — requested dual recount at shift handover going forward.','status' => 'replied'],
            ],
            'leaderboard' => [
                ['name' => 'Chinedu E. (VI Lounge)',   'orders' => 64, 'sales' => 4120000, 'avg_rating' => 4.8],
                ['name' => 'Amaka O. (Lekki Flagship)','orders' => 81, 'sales' => 3640000, 'avg_rating' => 4.9],
                ['name' => 'Ibrahim S. (Counter/Del)', 'orders' => 47, 'sales' => 1180000, 'avg_rating' => 3.7],
            ],
            'feedback' => [
                ['id' => 'FB-1', 'order_no' => 'ORD-702-1001', 'branch' => 'Lekki Flagship', 'food' => 5, 'service' => 5, 'ambience' => 5, 'avg' => 5.00, 'comment' => 'Best smoky Jollof in Lekki Phase 1! Fast table service.',              'status' => 'none',      'coupon' => null],
                ['id' => 'FB-2', 'order_no' => 'ORD-702-1002', 'branch' => 'VI Lounge',      'food' => 5, 'service' => 5, 'ambience' => 4, 'avg' => 4.67, 'comment' => 'VIP Cabana bottle service was smooth for our corporate guests.',       'status' => 'none',      'coupon' => null],
                ['id' => 'FB-3', 'order_no' => 'ORD-702-1006', 'branch' => 'Lekki Flagship', 'food' => 3, 'service' => 2, 'ambience' => 2, 'avg' => 2.33, 'comment' => 'Wait time at counter during peak lunch was longer than expected.',     'status' => 'escalated', 'coupon' => 'CARE-702VIP'],
            ],
            'nrs_summary' => [
                'b2c_count'         => 189,
                'b2c_retail_total'  => 14820000,
                'b2b_count'         => 14,
                'b2b_invoice_total' => 3630000,
                'b2b_ready_note'    => 'Orders ≥ ₦50,000 for corporate guests are auto-flagged for Perfex Invoice sync & NRS IRN E-Invoicing.',
            ],
            'rbac_roles' => [
                ['role' => 'MD / Owner',       'branches' => 'All Branches',     'petty_cap' => 'Unlimited / Tier-3 Capex', 'cost_prices' => 'Full Visibility',   'night_audit' => 'Approve & Brief', 'void_pin' => 'Yes'],
                ['role' => 'Operations Head',  'branches' => 'All Branches',     'petty_cap' => 'Tier-2 ≤ ₦100,000',        'cost_prices' => 'Full Visibility',   'night_audit' => 'Review All',      'void_pin' => 'Yes'],
                ['role' => 'Branch Manager',   'branches' => 'Assigned Outlet',  'petty_cap' => 'Tier-1 ≤ ₦10,000',         'cost_prices' => 'Outlet Only',       'night_audit' => 'Close Cash-Up',   'void_pin' => 'Yes'],
                ['role' => 'Storekeeper',      'branches' => 'Strong Room/Store','petty_cap' => 'Request Only',             'cost_prices' => 'BLIND (Hidden)',    'night_audit' => 'No',              'void_pin' => 'No'],
                ['role' => 'Accountant',       'branches' => 'All Branches',     'petty_cap' => 'Close Change Loop',        'cost_prices' => 'Full + GL Journals','night_audit' => 'GL Reconcile',    'void_pin' => 'No'],
            ],
            'presets' => [
                ['key' => 'counter_fast',      'title' => 'Mode 1: Quick Counter / Fast-Food',   'badge' => 'Fast Service',   'desc' => 'High-speed counter POS with queue tokens (#01, #02), view-only QR menu, thermal receipts, and simple dish portion counts.'],
                ['key' => 'dine_in',           'title' => 'Mode 2: Full Dine-In Restaurant',     'badge' => 'Most Popular',   'desc' => 'Visual floor map, waiter split bills, Kitchen Display (KDS), QR self-order (pay waiter), and Perfex Invoice sync.'],
                ['key' => 'restaurant_lounge', 'title' => 'Mode 3: Restaurant & VIP Lounge',     'badge' => 'Active for 702', 'desc' => 'Multi-station routing (Kitchen/Grill/Bar), VIP tabs & min-spend, QR pay-before-kitchen, and Warehouse recipe BOM deduction.'],
            ],
            'ai_scenarios' => [
                [
                    'prompt'   => 'Which branch has abnormal diesel spend?',
                    'keywords' => ['diesel', 'fuel', 'petty', 'anomaly', 'leak'],
                    'answer'   => "ALERT — Cross-Branch Diesel Anomaly Detected:\n• Lekki Flagship (PC-702-002): 20L requested at ₦1,450/L (₦29,000 total).\n• VI Lounge benchmark (PC-702-001): 20L settled at ₦1,180/L (₦23,600 total).\n• Variance: +22.9% above sibling branch average (+₦5,400 excess on one fill).\nRecommendation: Hold Tier-2 Ops approval pending verified fuel station receipt.",
                ],
                [
                    'prompt'   => 'How is our kitchen yield & expiry risk?',
                    'keywords' => ['yield', 'waste', 'shrink', 'expiry', 'fefo', 'beef', 'stock', 'strong'],
                    'answer'   => "Strong Room & Kitchen Yield Briefing:\n• BAT-702-BEEF-01 (Prime Beef): 25.0 kg raw → 18.5 kg usable (74.0% yield, 6.5 kg trim/waste).\n• FEFO Expiry Alert: Batch expires in 4 days — prioritize for weekend Suya & Asun specials at VI & Lekki.\n• Menu Alert: Charcoal Peppered Croaker has only 3 portions left (below threshold of 6).",
                ],
                [
                    'prompt'   => 'Summarize loans, cash variances & profit.',
                    'keywords' => ['loan', 'debt', 'profit', 'margin', 'variance', 'shortage', 'sales', 'p&l'],
                    'answer'   => "Group Financial Health (MTD):\n• Net Sales: ₦18,450,000 (Lekki ₦8.62M · VI ₦9.83M)\n• Net Operating Profit: ₦6,215,000 (33.7% margin after COGS & petty spend)\n• Active Debt: ₦4,650,000 | Next 30-Day Repayment Due: ₦274,628 (Providus ₦224,628 + Advance ₦50,000)\n• Night Audit: Lekki balanced (₦0); VI prior shift had -₦4,500 shortage auto-logged to Cashier IOU #42.",
                ],
                [
                    'prompt'   => 'Any urgent guest feedback or HR issues?',
                    'keywords' => ['feedback', 'review', 'star', 'hr', 'rider', 'cod', 'strike', 'staff'],
                    'answer'   => "Guest & Accountability Alerts:\n• 1 Escalated Case (FB-3, Lekki): 2.33★ avg rating on counter wait time. Coupon CARE-702VIP auto-generated.\n• Rider COD Gate: Ibrahim S. (702-BIKE-01) is blocked from clocking out until ₦48,500 COD on ORD-702-1005 is remitted.\n• HR Strikes: 1 open query (1 pt) awaiting reply; 1 replied warning (2 pts, ₦5,000 payroll deduction).",
                ],
            ],
            'checklist' => [
                ['id' => 'chk-1',  'label' => 'Unlimited multi-branch setup (Strong Room Hub + Lekki + VI)'],
                ['id' => 'chk-2',  'label' => 'Per-branch comparative P&L & Consumption Tax reporting'],
                ['id' => 'chk-3',  'label' => 'Touchscreen POS (Counter, Dine-In, Takeaway, Delivery, VIP Tabs)'],
                ['id' => 'chk-4',  'label' => 'Split billing across Cash, POS Card & Bank Transfer'],
                ['id' => 'chk-5',  'label' => 'Offline PWA order queue with automatic reconnect sync'],
                ['id' => 'chk-6',  'label' => 'Manager Void PIN required before cancelling any order'],
                ['id' => 'chk-7',  'label' => 'Visual floor map, VIP min-spend & printable table QR codes'],
                ['id' => 'chk-8',  'label' => 'Multi-station KDS routing (Main Kitchen / Grill / Bar)'],
                ['id' => 'chk-9',  'label' => 'Zero-trust petty cash (3-tier approvals, lock & diesel anomaly alert)'],
                ['id' => 'chk-10', 'label' => 'Strong Room blind-count receiving (hides qty & cost from storekeeper)'],
                ['id' => 'chk-11', 'label' => 'Multi-UOM Bulk-to-Grams BOM converter, Butcher Yield & FEFO expiry alerts'],
                ['id' => 'chk-12', 'label' => 'Night Audit cash-up → GL journals, shortage IOU & loan amortization'],
                ['id' => 'chk-13', 'label' => 'Anti-buddy camera/GPS/Wi-Fi clock-in, Rider COD gate & 3-strike HR'],
                ['id' => 'chk-14', 'label' => 'AI Ops Advisor, 3-star QR feedback recovery & NRS B2C/B2B E-Invoicing'],
            ],
            'tour_steps' => $this->getDemoTourSteps(),
        ];
    }
}
