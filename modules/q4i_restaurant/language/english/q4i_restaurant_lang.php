<?php

defined('BASEPATH') or exit('No direct script access allowed');

$lang['q4i_restaurant']                       = 'Restaurant & Kitchen';
$lang['q4i_rest_pos']                         = 'POS Terminal';
$lang['q4i_rest_tables']                      = 'Tables & QR Map';
$lang['q4i_rest_kitchen']                     = 'Kitchen Display (KDS)';
$lang['q4i_rest_orders']                      = 'Orders & Bills';
$lang['q4i_rest_menu']                        = 'Menu & Recipes';
$lang['q4i_rest_reports']                     = 'Shift Z-Report';
$lang['q4i_rest_branches']                    = 'Branches & Finance';
$lang['q4i_rest_petty_cash']                  = 'Petty Cash Imprest';
$lang['q4i_rest_night_audit']                 = 'Night Audit & Loans';
$lang['q4i_rest_supply_chain']                = 'Strong Room & Stock';
$lang['q4i_rest_operations_hr']               = 'Clock-In, Fleet & HR';
$lang['q4i_rest_executive']                   = 'Executive & AI Hub';
$lang['q4i_rest_settings']                    = 'Operating Mode & Setup';
$lang['q4i_rest_demo_hub']                    = '702 Demo Hub';
$lang['q4i_rest_perm_branch_mgr']             = 'Branch Manager (Tier-1 Cash <= ₦10k, Night Audit, Void PIN)';
$lang['q4i_rest_perm_ops']                    = 'Operations Head (Tier-2 Cash <= ₦100k, Stock Approvals)';
$lang['q4i_rest_perm_md']                     = 'MD / Owner (All Branches, Tier-3 Capex, Full P&L)';
$lang['q4i_rest_perm_storekeeper']            = 'Storekeeper (Blind Counts & Requests, No Cost Price)';
$lang['q4i_rest_perm_accountant']             = 'Accountant (Close Cash Change Loop, GL & Payroll Link)';

// Operating Modes & Presets
$lang['q4i_rest_preset_counter_title']        = 'Mode 1: Quick Counter / Fast-Food';
$lang['q4i_rest_preset_counter_desc']         = 'High-speed counter POS with queue tokens (#01, #02), view-only QR menu, standalone thermal receipts, and simple portion counts.';
$lang['q4i_rest_preset_dine_in_title']        = 'Mode 2: Full Dine-In Restaurant';
$lang['q4i_rest_preset_dine_in_desc']         = 'Visual floor/table map, split bills, Kitchen Display (KDS), QR table self-ordering (pay waiter/counter), and Perfex Invoice sync.';
$lang['q4i_rest_preset_lounge_title']         = 'Mode 3: Restaurant & VIP Lounge Ready';
$lang['q4i_rest_preset_lounge_desc']          = 'Multi-station routing (Kitchen/Bar/Grill), VIP open tabs & min-spend, QR pay-before-kitchen online checkout, and Warehouse recipe BOM deduction.';

$lang['q4i_rest_venue_mode']                  = 'Venue & Operations Mode';
$lang['q4i_rest_venue_counter']               = 'Counter / Fast-Food POS (hide floor table map)';
$lang['q4i_rest_venue_dine_in']               = 'Full Dine-In Restaurant (Floor Map, Waiters & Split Bills)';
$lang['q4i_rest_venue_lounge_ready']          = 'Restaurant + VIP Lounge Ready (Multi-Station, Tabs & Bottle Hooks)';

$lang['q4i_rest_qr_mode']                     = 'Public QR Table Menu Behavior';
$lang['q4i_rest_qr_view_only']                = 'View-Only Digital Menu (staff punch all orders)';
$lang['q4i_rest_qr_self_order_pay_later']     = 'QR Self-Order → Waiter/Kitchen Queue (Pay Later)';
$lang['q4i_rest_qr_pay_before_kitchen']       = 'QR Self-Order + Instant Online Payment Before Kitchen Fires';

$lang['q4i_rest_billing_mode']                = 'Billing & Accounting Mode';
$lang['q4i_rest_billing_standalone']          = 'Fast Standalone POS Receipts (Shift Z-Report summary)';
$lang['q4i_rest_billing_invoice_sync']        = 'Auto-Sync Closed Orders to Perfex Invoices & Payments';

$lang['q4i_rest_stock_mode']                  = 'Kitchen & Stock Tracking Mode';
$lang['q4i_rest_stock_dish_portion']          = 'Simple Dish Portion Count & Quick Out-of-Stock Toggle';
$lang['q4i_rest_stock_warehouse_bom']         = 'Warehouse Ingredient Recipe (BOM) Deduction';

// Onboarding & UI Strings
$lang['q4i_rest_onboarding_banner_title']     = 'Choose Your Restaurant Operating Profile';
$lang['q4i_rest_onboarding_banner_desc']      = 'Pick the preset that matches how your business runs today. You can customize or upgrade anytime in Restaurant Settings without losing sales or menu data.';
$lang['q4i_rest_apply_preset']                = 'Activate This Mode';
$lang['q4i_rest_preset_applied']              = 'Restaurant operating mode updated successfully.';
$lang['q4i_rest_saved']                       = 'Saved successfully.';
$lang['q4i_rest_permission_denied']           = 'You do not have permission to perform this restaurant action.';
$lang['q4i_rest_order_created']               = 'Order #%s created successfully.';
$lang['q4i_rest_payment_recorded']            = 'Payment recorded successfully.';
$lang['q4i_rest_kds_updated']                 = 'Kitchen ticket updated.';
$lang['q4i_rest_qr_disabled_ordering']        = 'Direct QR ordering is disabled. Please ask a waiter to place your order.';
$lang['q4i_rest_empty_cart']                  = 'Please add at least one menu item before submitting.';
