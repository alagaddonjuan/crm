<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$brand       = $payload['brand'];
$kpis        = $payload['group_kpis'];
$branches    = $payload['branches'];
$menu        = $payload['menu'];
$uomRules    = $payload['uom_rules'];
$tables      = $payload['tables'];
$kdsTickets  = $payload['kds_tickets'];
$pettyCash   = $payload['petty_cash'];
$procure     = $payload['procurements'];
$waybills    = $payload['waybills'];
$audits      = $payload['night_audits'];
$brief       = $payload['morning_brief'];
$loans       = $payload['loans'];
$clocks      = $payload['clocks'];
$vehicles    = $payload['vehicles'];
$dispatches  = $payload['dispatches'];
$strikes     = $payload['hr_strikes'];
$leaderboard = $payload['leaderboard'];
$feedback    = $payload['feedback'];
$nrs         = $payload['nrs_summary'];
$rbac        = $payload['rbac_roles'];
$presets     = $payload['presets'];
$aiScenarios = $payload['ai_scenarios'];
$checklist   = $payload['checklist'];

$jsonData = json_encode([
    'menu'         => $menu,
    'uom_rules'    => $uomRules,
    'tables'       => $tables,
    'kds_tickets'  => $kdsTickets,
    'petty_cash'   => $pettyCash,
    'procurements' => $procure,
    'ai_scenarios' => $aiScenarios,
    'dispatches'   => $dispatches,
    'feedback'     => $feedback,
    'live_qr_url'  => $public_qr_url,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

function _d702_n($val, $decimals = 0) {
    return '₦' . number_format((float) $val, $decimals);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($brand['name']); ?> — Interactive System Demo</title>
    <style>
        :root {
            --navy: #0B3A75;
            --navy-dark: #07264e;
            --blue: #0878F8;
            --gold: #D97706;
            --gold-bg: #FEF3C7;
            --green: #059669;
            --green-bg: #D1FAE5;
            --red: #DC2626;
            --red-bg: #FEE2E2;
            --bg: #F1F5F9;
            --card: #FFFFFF;
            --ink: #0F172A;
            --muted: #64748B;
            --border: #E2E8F0;
            --radius: 12px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.5;
        }
        a { color: var(--blue); text-decoration: none; }

        /* Sticky Top Presentation Bar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: linear-gradient(135deg, var(--navy-dark), var(--navy));
            color: #fff;
            border-bottom: 3px solid var(--gold);
            box-shadow: 0 4px 18px rgba(7, 38, 78, 0.22);
        }
        .topbar-inner {
            max-width: 1460px;
            margin: 0 auto;
            padding: 12px 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
        }
        .brand-wrap { display: flex; align-items: center; gap: 12px; }
        .brand-badge {
            width: 42px; height: 42px; border-radius: 10px;
            background: linear-gradient(135deg, #F59E0B, #B45309);
            display: flex; align-items: center; justify-content: center;
            font-weight: 900; font-size: 16px; color: #fff; letter-spacing: -0.5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.25);
        }
        .brand-title { font-size: 17px; font-weight: 800; margin: 0; letter-spacing: -0.2px; }
        .brand-sub { font-size: 12px; opacity: 0.85; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .pill {
            display: inline-block; padding: 2px 9px; border-radius: 999px;
            font-size: 11px; font-weight: 700; letter-spacing: 0.2px;
            vertical-align: middle;
        }
        .pill-gold { background: var(--gold); color: #fff; }
        .pill-blue { background: #DBEAFE; color: #1E40AF; }
        .pill-green { background: var(--green-bg); color: #065F46; }
        .pill-red { background: var(--red-bg); color: #991B1B; }
        .pill-slate { background: #E2E8F0; color: #334155; }
        .pill-dark { background: rgba(255,255,255,0.16); color: #fff; }
        .topbar-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            border: 1px solid var(--border); background: #fff; color: var(--ink);
            padding: 8px 13px; border-radius: 8px; font-size: 13px; font-weight: 600;
            cursor: pointer; transition: all 0.15s ease;
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(15,23,42,0.08); }
        .btn-primary { background: var(--blue); border-color: var(--blue); color: #fff; }
        .btn-navy { background: var(--navy); border-color: var(--navy); color: #fff; }
        .btn-gold { background: var(--gold); border-color: var(--gold); color: #fff; }
        .btn-green { background: var(--green); border-color: var(--green); color: #fff; }
        .btn-red { background: var(--red); border-color: var(--red); color: #fff; }
        .btn-ghost { background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.28); color: #fff; }
        .btn-ghost:hover { background: rgba(255,255,255,0.22); }
        .btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 6px; }
        .btn-xs { padding: 3px 8px; font-size: 11px; border-radius: 5px; }

        /* Role Lens Filter Strip */
        .lens-strip {
            background: rgba(0, 0, 0, 0.22);
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .lens-inner {
            max-width: 1460px; margin: 0 auto; padding: 7px 20px;
            display: flex; align-items: center; gap: 8px; overflow-x: auto;
        }
        .lens-label { font-size: 11px; text-transform: uppercase; opacity: 0.78; font-weight: 700; white-space: nowrap; }
        .lens-btn {
            background: transparent; border: 1px solid rgba(255,255,255,0.22);
            color: rgba(255,255,255,0.9); padding: 4px 11px; border-radius: 999px;
            font-size: 12px; font-weight: 600; cursor: pointer; white-space: nowrap;
        }
        .lens-btn.active { background: #fff; color: var(--navy); border-color: #fff; }

        /* Main Layout */
        .shell {
            max-width: 1460px; margin: 0 auto; padding: 20px;
            display: grid; grid-template-columns: 270px minmax(0, 1fr); gap: 20px;
            align-items: start;
        }
        .sidebar {
            position: sticky; top: 118px;
            background: var(--card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 14px;
            box-shadow: 0 2px 10px rgba(15,23,42,0.04);
        }
        .prog-wrap { margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--border); }
        .prog-head { display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; color: var(--navy); margin-bottom: 6px; }
        .prog-bar { height: 8px; background: #E2E8F0; border-radius: 999px; overflow: hidden; }
        .prog-fill { height: 100%; background: linear-gradient(90deg, var(--blue), var(--green)); width: 8%; transition: width 0.25s ease; }

        .nav-list { display: flex; flex-direction: column; gap: 4px; }
        .nav-item {
            width: 100%; text-align: left; background: transparent;
            border: 1px solid transparent; border-radius: 8px;
            padding: 8px 10px; font-size: 13px; color: var(--ink);
            display: flex; align-items: center; gap: 8px; cursor: pointer;
            transition: all 0.12s ease;
        }
        .nav-item:hover { background: #F8FAFC; border-color: var(--border); }
        .nav-item.active { background: #EFF6FF; border-color: #BFDBFE; color: var(--navy); font-weight: 700; }
        .nav-item.dimmed { opacity: 0.36; }
        .nav-num {
            width: 22px; height: 22px; border-radius: 6px; font-size: 11px; font-weight: 800;
            background: #F1F5F9; color: var(--muted); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .nav-item.active .nav-num { background: var(--blue); color: #fff; }
        .nav-item.visited .nav-num { background: var(--green-bg); color: var(--green); }
        .nav-meta { display: flex; flex-direction: column; min-width: 0; }
        .nav-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .nav-slice { font-size: 10px; color: var(--muted); font-weight: 600; }

        /* Content Panels */
        .stage { min-width: 0; }
        .module-view { display: none; }
        .module-view.active { display: block; animation: fadeUp 0.2s ease; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }

        .mod-header {
            background: var(--card); border: 1px solid var(--border);
            border-left: 5px solid var(--blue); border-radius: var(--radius);
            padding: 18px 22px; margin-bottom: 16px;
            display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: center;
        }
        .mod-header h2 { margin: 0 0 4px; font-size: 21px; color: var(--navy); }
        .mod-header p { margin: 0; font-size: 13.5px; color: var(--muted); max-width: 780px; }

        .card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 18px; margin-bottom: 16px;
            box-shadow: 0 1px 4px rgba(15,23,42,0.03);
        }
        .card h3 { margin: 0 0 10px; font-size: 15.5px; color: var(--navy); display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .card-sub { margin: -6px 0 12px; font-size: 12.5px; color: var(--muted); }

        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
        .grid-pos { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(300px, 1fr); gap: 16px; }

        .kpi {
            background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
            padding: 15px 16px;
        }
        .kpi-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--muted); letter-spacing: 0.4px; }
        .kpi-val { font-size: 24px; font-weight: 800; color: var(--navy); margin: 4px 0 2px; }
        .kpi-val.green { color: var(--green); }
        .kpi-val.red { color: var(--red); }
        .kpi-val.gold { color: var(--gold); }
        .kpi-note { font-size: 12px; color: var(--muted); }

        .tbl-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 9px 10px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: middle; }
        th { background: #F8FAFC; color: #334155; font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.3px; font-weight: 700; }
        tr:last-child td { border-bottom: none; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }

        .alert-box {
            padding: 11px 14px; border-radius: 9px; font-size: 13px; margin-bottom: 12px;
            border: 1px solid transparent;
        }
        .alert-warn { background: #FFFBEB; border-color: #FCD34D; color: #92400E; }
        .alert-red { background: #FEF2F2; border-color: #FCA5A5; color: #991B1B; }
        .alert-green { background: #ECFDF5; border-color: #6EE7B7; color: #065F46; }
        .alert-blue { background: #EFF6FF; border-color: #93C5FD; color: #1E3A8A; }

        .form-ctrl {
            width: 100%; padding: 8px 11px; border: 1px solid #CBD5E1;
            border-radius: 8px; font-size: 13.5px; font-family: inherit;
        }
        .form-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

        /* AI Box */
        .ai-output {
            margin-top: 12px; padding: 13px 15px; border-radius: 10px;
            background: #F8FAFC; border: 1px solid #CBD5E1;
            white-space: pre-line; font-size: 13px; color: #1E293B;
        }
        .chip {
            display: inline-block; background: #EFF6FF; border: 1px solid #BFDBFE; color: var(--navy);
            padding: 5px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;
            cursor: pointer; margin: 0 5px 6px 0;
        }
        .chip:hover { background: #DBEAFE; }

        /* POS Tiles */
        .pos-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .pos-tile {
            border: 1px solid var(--border); border-radius: 10px; padding: 12px;
            background: #fff; text-align: left; cursor: pointer; transition: all 0.14s ease;
        }
        .pos-tile:hover { border-color: var(--blue); background: #F8FAFC; transform: translateY(-1px); }
        .pos-tile-name { font-weight: 700; font-size: 13.5px; color: var(--ink); margin-bottom: 4px; }
        .pos-tile-meta { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: var(--muted); }
        .pos-price { font-weight: 800; color: var(--blue); font-size: 14px; }
        .cart-line { display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px dashed var(--border); font-size: 13px; gap: 8px; }
        .sum-row { display: flex; justify-content: space-between; font-size: 13px; padding: 3px 0; color: #334155; }
        .sum-total { font-size: 17px; font-weight: 800; color: var(--navy); border-top: 2px solid var(--border); margin-top: 6px; padding-top: 8px; }

        /* Floor Map */
        .table-card {
            border: 2px solid var(--border); border-radius: 12px; padding: 14px;
            background: #fff; cursor: pointer; transition: all 0.15s ease;
        }
        .table-card.occupied { border-color: #F59E0B; background: #FFFBEB; }
        .table-card.available { border-color: #10B981; background: #ECFDF5; }
        .table-card.reserved { border-color: #6366F1; background: #EEF2FF; }
        .meter { height: 7px; background: #E2E8F0; border-radius: 999px; overflow: hidden; margin-top: 6px; }
        .meter > div { height: 100%; background: var(--blue); border-radius: 999px; }

        /* KDS Ticket */
        .kds-card {
            border: 1px solid var(--border); border-top: 4px solid var(--blue);
            border-radius: 10px; padding: 13px; background: #fff;
        }
        .kds-card.queued { border-top-color: #F59E0B; }
        .kds-card.cooking { border-top-color: #0878F8; }
        .kds-card.ready { border-top-color: #059669; }
        .kds-card.served { border-top-color: #94A3B8; opacity: 0.65; }

        /* Blind Mask */
        .masked {
            background: #E2E8F0; color: #475569; padding: 2px 8px;
            border-radius: 5px; font-size: 11px; font-weight: 800; letter-spacing: 0.5px;
        }

        /* Yield Bar */
        .yield-bar { display: flex; height: 26px; border-radius: 8px; overflow: hidden; font-size: 12px; font-weight: 700; color: #fff; margin: 10px 0; }
        .yield-usable { background: var(--green); display: flex; align-items: center; justify-content: center; }
        .yield-waste { background: var(--red); display: flex; align-items: center; justify-content: center; }

        /* Stepper */
        .lifecycle { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .lc-step { padding: 5px 10px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #F1F5F9; color: var(--muted); border: 1px solid var(--border); }
        .lc-step.done { background: var(--green-bg); color: #065F46; border-color: #6EE7B7; }
        .lc-step.curr { background: #DBEAFE; color: #1E40AF; border-color: #60A5FA; }

        /* Bottom Prev/Next Tour Bar */
        .tour-footer {
            background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
            padding: 14px 18px; display: flex; justify-content: space-between; align-items: center;
            gap: 12px; flex-wrap: wrap; margin-top: 8px;
        }

        /* Checklist */
        .chk-item {
            display: flex; gap: 10px; align-items: center; padding: 10px 12px;
            border: 1px solid var(--border); border-radius: 8px; margin-bottom: 8px;
            background: #fff; cursor: pointer; font-size: 13.5px;
        }
        .chk-item.checked { background: #ECFDF5; border-color: #6EE7B7; }
        .chk-item input { width: 17px; height: 17px; cursor: pointer; }

        /* Modal */
        .modal-bg {
            position: fixed; inset: 0; background: rgba(15,23,42,0.58);
            display: none; align-items: center; justify-content: center; z-index: 999; padding: 16px;
        }
        .modal-bg.open { display: flex; }
        .modal-card {
            background: #fff; border-radius: 14px; max-width: 440px; width: 100%;
            padding: 20px; box-shadow: 0 20px 50px rgba(15,23,42,0.3);
        }

        /* Responsive */
        @media (max-width: 980px) {
            .shell { grid-template-columns: 1fr; }
            .sidebar { position: static; }
            .nav-list { flex-direction: row; overflow-x: auto; padding-bottom: 4px; }
            .nav-item { width: auto; flex-shrink: 0; }
            .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-3, .grid-2, .grid-pos { grid-template-columns: 1fr; }
        }
        @media (max-width: 560px) {
            .grid-4, .pos-grid { grid-template-columns: 1fr; }
            .topbar-inner { padding: 10px 12px; }
            .shell { padding: 12px; }
        }

        /* Print / Save PDF Summary */
        @media print {
            .topbar, .sidebar, .tour-footer, .no-print { display: none !important; }
            body { background: #fff; }
            .shell { display: block; padding: 0; }
            .module-view { display: none !important; }
            #mod-12 { display: block !important; }
            .card, .mod-header { box-shadow: none; border-color: #CBD5E1; break-inside: avoid; }
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <div class="brand-wrap">
            <div class="brand-badge">702</div>
            <div>
                <h1 class="brand-title"><?= html_escape($brand['name']); ?> — Interactive System Demo</h1>
                <div class="brand-sub">
                    <span><?= html_escape($brand['location']); ?></span>
                    <span class="pill pill-gold">Live Showcase · <?= html_escape($brand['currency']); ?> (<?= html_escape($brand['symbol']); ?>)</span>
                    <?php if (!empty($brand['is_seeded'])) : ?>
                        <span class="pill pill-green">CRM Seeded</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="topbar-actions">
            <a href="<?= html_escape($public_qr_url); ?>" target="_blank" class="btn btn-gold btn-sm">Open Live QR Menu</a>
            <?php if (!empty($is_staff)) : ?>
                <a href="<?= html_escape($live_hub_url); ?>" class="btn btn-ghost btn-sm">Open Live CRM Hub</a>
                <a href="<?= html_escape($live_tour_url); ?>" class="btn btn-primary btn-sm">Start Live Guided Tour</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="lens-strip">
        <div class="lens-inner">
            <span class="lens-label">Role Lens:</span>
            <button type="button" class="lens-btn active" onclick="filterLens('all', this)">All 12 Views</button>
            <button type="button" class="lens-btn" onclick="filterLens('md', this)">MD / Owner</button>
            <button type="button" class="lens-btn" onclick="filterLens('mgr', this)">Branch Manager</button>
            <button type="button" class="lens-btn" onclick="filterLens('floor', this)">Floor &amp; Kitchen</button>
            <button type="button" class="lens-btn" onclick="filterLens('store', this)">Storekeeper (Blind)</button>
            <button type="button" class="lens-btn" onclick="filterLens('guest', this)">Guest / Diner</button>
        </div>
    </div>
</header>

<div class="shell">
    <!-- Left Module Navigation -->
    <aside class="sidebar">
        <div class="prog-wrap">
            <div class="prog-head">
                <span>Demo Progress</span>
                <span id="prog-text">1 of 12 explored</span>
            </div>
            <div class="prog-bar"><div class="prog-fill" id="prog-fill"></div></div>
        </div>
        <nav class="nav-list" id="sidebar-nav">
            <?php
            $chapters = [
                1  => ['name' => 'Executive & AI Advisor',   'slice' => 'Slice R4',  'roles' => 'all md'],
                2  => ['name' => 'Branches & P&L',           'slice' => 'Slice R1',  'roles' => 'all md mgr'],
                3  => ['name' => 'POS & Offline PWA',        'slice' => 'Core + R3', 'roles' => 'all mgr floor'],
                4  => ['name' => 'Floor Map & QR Menu',      'slice' => 'Core + R4', 'roles' => 'all mgr floor guest'],
                5  => ['name' => 'Multi-Station KDS',        'slice' => 'Core',      'roles' => 'all floor'],
                6  => ['name' => 'Menu & Recipe BOM',        'slice' => 'Core + R2', 'roles' => 'all md mgr floor'],
                7  => ['name' => 'Petty Cash Imprest',       'slice' => 'Slice R1',  'roles' => 'all md mgr'],
                8  => ['name' => 'Strong Room & Yield',      'slice' => 'Slice R2',  'roles' => 'all md mgr store'],
                9  => ['name' => 'Night Audit & Loans',      'slice' => 'Slice R1',  'roles' => 'all md mgr'],
                10 => ['name' => 'Clock-In, Fleet & HR',     'slice' => 'Slice R3',  'roles' => 'all md mgr floor'],
                11 => ['name' => 'RBAC & Operating Modes',   'slice' => 'Core',      'roles' => 'all md mgr store'],
                12 => ['name' => '702 Sign-Off Checklist',   'slice' => 'Review',    'roles' => 'all md mgr floor store guest'],
            ];
            foreach ($chapters as $num => $ch) :
            ?>
                <button type="button" class="nav-item <?= $num === 1 ? 'active visited' : ''; ?>"
                        data-step="<?= $num; ?>" data-roles="<?= html_escape($ch['roles']); ?>"
                        onclick="goStep(<?= $num; ?>)">
                    <span class="nav-num"><?= $num; ?></span>
                    <span class="nav-meta">
                        <span class="nav-name"><?= html_escape($ch['name']); ?></span>
                        <span class="nav-slice"><?= html_escape($ch['slice']); ?></span>
                    </span>
                </button>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- Main Interactive Stage -->
    <main class="stage">

        <!-- ================= MODULE 1: EXECUTIVE & AI ADVISOR ================= -->
        <section class="module-view active" id="mod-1">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 1 of 12 · Slice R4</span>
                    <h2>Executive Command Hub &amp; 702 AI Ops Advisor</h2>
                    <p>One executive screen giving the MD real-time sales, profit, imprest cash, debt obligations, waiter satisfaction, 3-star complaint escalations, NRS E-Invoicing readiness, and an AI Operations Copilot.</p>
                </div>
                <span class="pill pill-gold">Interactive Sandbox</span>
            </div>

            <div class="grid-4">
                <div class="kpi">
                    <div class="kpi-lbl">Group MTD Net Sales</div>
                    <div class="kpi-val"><?= _d702_n($kpis['mtd_net_sales']); ?></div>
                    <div class="kpi-note">Lekki ₦8.62M · VI ₦9.83M</div>
                </div>
                <div class="kpi">
                    <div class="kpi-lbl">Operating Profit</div>
                    <div class="kpi-val green"><?= _d702_n($kpis['operating_profit']); ?></div>
                    <div class="kpi-note"><?= html_escape($kpis['profit_margin_pct']); ?>% net margin after COGS &amp; petty</div>
                </div>
                <div class="kpi">
                    <div class="kpi-lbl">Imprest Float On Hand</div>
                    <div class="kpi-val"><?= _d702_n($kpis['imprest_on_hand']); ?></div>
                    <div class="kpi-note">Across Strong Room + 2 outlets</div>
                </div>
                <div class="kpi">
                    <div class="kpi-lbl">Active Debt (30d Due)</div>
                    <div class="kpi-val gold"><?= _d702_n($kpis['active_debt']); ?></div>
                    <div class="kpi-note">Next 30d: <?= _d702_n($kpis['next_30d_due']); ?></div>
                </div>
            </div>

            <div class="grid-2">
                <div class="card">
                    <h3>
                        <span>702 AI Operations Copilot</span>
                        <span class="pill pill-blue">BYOK or Managed Credits</span>
                    </h3>
                    <p class="card-sub">Tap a quick question or type your own (e.g., diesel, yield, loans, feedback) to see live operational briefing responses.</p>
                    <div>
                        <?php foreach ($aiScenarios as $idx => $sc) : ?>
                            <button type="button" class="chip" onclick="runAiPrompt(<?= $idx; ?>)"><?= html_escape($sc['prompt']); ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-row" style="margin-top:8px;">
                        <input type="text" id="ai-input" class="form-ctrl" style="flex:1;" placeholder="Ask about diesel variance, beef yield, profit, or rider COD...">
                        <button type="button" class="btn btn-primary" onclick="runCustomAi()">Ask AI</button>
                    </div>
                    <div class="ai-output" id="ai-output"><?= html_escape($aiScenarios[0]['answer']); ?></div>
                </div>

                <div class="card">
                    <h3>
                        <span>Waiter Sales &amp; Rating Leaderboard (MTD)</span>
                        <span class="pill pill-green">Avg <?= html_escape($kpis['avg_guest_rating']); ?>★</span>
                    </h3>
                    <div class="tbl-wrap">
                        <table>
                            <thead><tr><th>Staff / Branch</th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Rating</th></tr></thead>
                            <tbody>
                                <?php foreach ($leaderboard as $lb) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($lb['name']); ?></strong></td>
                                        <td class="num"><?= (int) $lb['orders']; ?></td>
                                        <td class="num"><?= _d702_n($lb['sales']); ?></td>
                                        <td class="num"><span class="pill <?= $lb['avg_rating'] >= 4.5 ? 'pill-green' : 'pill-gold'; ?>"><?= number_format($lb['avg_rating'], 1); ?>★</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <h3 style="margin-top:18px;"><span>NRS E-Invoicing Readiness (Nigeria)</span></h3>
                    <div class="grid-2" style="margin-bottom:0;">
                        <div style="background:#F8FAFC;border:1px solid var(--border);border-radius:8px;padding:10px;">
                            <div class="kpi-lbl">B2C Retail Summary</div>
                            <div style="font-size:18px;font-weight:800;color:var(--navy);"><?= _d702_n($nrs['b2c_retail_total']); ?></div>
                            <div class="kpi-note"><?= (int) $nrs['b2c_count']; ?> consolidated tickets</div>
                        </div>
                        <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:10px;">
                            <div class="kpi-lbl">B2B ≥ ₦50k IRN Ready</div>
                            <div style="font-size:18px;font-weight:800;color:var(--blue);"><?= _d702_n($nrs['b2b_invoice_total']); ?></div>
                            <div class="kpi-note"><?= (int) $nrs['b2b_count']; ?> corporate invoices</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3><span>Guest QR Feedback &amp; Automatic ≤3-Star Recovery Loop</span></h3>
                <p class="card-sub">Every low rating (≤3.0★) automatically opens an urgent complaint case and issues a personalized recovery coupon.</p>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Order / Branch</th><th>Ratings (F/S/A)</th><th>Guest Comment</th><th>Recovery Coupon</th><th>Status / Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($feedback as $fb) : ?>
                                <tr>
                                    <td><strong><?= html_escape($fb['order_no']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($fb['branch']); ?></small></td>
                                    <td><?= (int) $fb['food']; ?>/<?= (int) $fb['service']; ?>/<?= (int) $fb['ambience']; ?> (<strong><?= number_format($fb['avg'], 2); ?>★</strong>)</td>
                                    <td><?= html_escape($fb['comment']); ?></td>
                                    <td><?= $fb['coupon'] ? '<span class="pill pill-gold">' . html_escape($fb['coupon']) . '</span>' : '<span style="color:var(--muted);">—</span>'; ?></td>
                                    <td>
                                        <?php if ($fb['status'] === 'escalated') : ?>
                                            <span id="fb-badge-<?= html_escape($fb['id']); ?>" class="pill pill-red">Escalated</span>
                                            <button type="button" id="fb-btn-<?= html_escape($fb['id']); ?>" class="btn btn-green btn-xs" onclick="resolveDemoFeedback('<?= html_escape($fb['id']); ?>')">Mark Resolved</button>
                                        <?php else : ?>
                                            <span class="pill pill-green">Positive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 2: MULTI-BRANCH P&L ================= -->
        <section class="module-view" id="mod-2">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 2 of 12 · Slice R1</span>
                    <h2>Unlimited Multi-Branch Cost Centers &amp; Comparative P&amp;L</h2>
                    <p>Not hardcoded to 2 outlets — add Strong Room hubs, restaurants, lounges, or cloud kitchens dynamically. Every outlet carries its own P&amp;L, consumption tax, imprest wallet, GPS geofence, and approved Wi-Fi IP.</p>
                </div>
            </div>

            <div class="grid-3">
                <?php foreach ($branches as $br) : ?>
                    <div class="card" style="margin-bottom:0;border-top:4px solid <?= $br['is_hub'] ? 'var(--gold)' : 'var(--blue)'; ?>;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                            <span class="pill <?= $br['is_hub'] ? 'pill-gold' : 'pill-blue'; ?>"><?= $br['is_hub'] ? 'CENTRAL HUB' : 'OPERATING OUTLET'; ?></span>
                            <code style="font-size:11px;color:var(--muted);"><?= html_escape($br['code']); ?></code>
                        </div>
                        <h3 style="margin-bottom:4px;"><?= html_escape($br['name']); ?></h3>
                        <p class="card-sub" style="margin-bottom:10px;"><?= html_escape($br['address']); ?></p>
                        <div class="sum-row"><span>MTD Net Sales</span><strong><?= _d702_n($br['net_sales']); ?></strong></div>
                        <div class="sum-row"><span>Recipe COGS</span><span><?= _d702_n($br['cogs']); ?></span></div>
                        <div class="sum-row"><span>Petty Expenses</span><span><?= _d702_n($br['petty_expenses']); ?></span></div>
                        <div class="sum-row"><span>Consumption Tax (<?= $br['consumption_tax_pct']; ?>%)</span><span><?= _d702_n($br['consumption_tax']); ?></span></div>
                        <div class="sum-row sum-total">
                            <span>Net Profit</span>
                            <span style="color:<?= $br['net_profit'] >= 0 ? 'var(--green)' : 'var(--red)'; ?>;"><?= _d702_n($br['net_profit']); ?></span>
                        </div>
                        <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border);font-size:12px;color:var(--muted);">
                            <div><strong>Imprest Wallet:</strong> <?= _d702_n($br['imprest_balance']); ?> / <?= _d702_n($br['float_limit']); ?></div>
                            <div><strong>Clock-In Guard:</strong> Wi-Fi <code><?= html_escape($br['wifi_ip']); ?></code> · GPS <?= (int) $br['geofence_m']; ?>m</div>
                            <div style="margin-top:4px;"><?= html_escape($br['role_note']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card" style="margin-top:16px;">
                <h3><span>Side-by-Side Branch Comparison Matrix</span></h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Branch</th><th class="num">Net Sales</th><th class="num">COGS</th><th class="num">Petty Spend</th><th class="num">Lagos Cons. Tax</th><th class="num">Net Profit</th><th class="num">Margin</th></tr></thead>
                        <tbody>
                            <?php foreach ($branches as $br) : ?>
                                <tr>
                                    <td><strong><?= html_escape($br['name']); ?></strong></td>
                                    <td class="num"><?= _d702_n($br['net_sales']); ?></td>
                                    <td class="num"><?= _d702_n($br['cogs']); ?></td>
                                    <td class="num"><?= _d702_n($br['petty_expenses']); ?></td>
                                    <td class="num"><?= _d702_n($br['consumption_tax']); ?></td>
                                    <td class="num" style="font-weight:800;color:<?= $br['net_profit'] >= 0 ? 'var(--green)' : 'var(--red)'; ?>;"><?= _d702_n($br['net_profit']); ?></td>
                                    <td class="num"><?= $br['is_hub'] ? 'Cost Center' : number_format($br['margin_pct'], 1) . '%'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 3: POS & OFFLINE PWA ================= -->
        <section class="module-view" id="mod-3">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 3 of 12 · Core + Slice R3</span>
                    <h2>Touchscreen POS Terminal, Split Bill, Void PIN &amp; Offline PWA</h2>
                    <p>Try adding 702 dishes to the cart, switching channels (Counter / Dine-In / VIP Tab), splitting the bill across 2–4 guests, testing Manager Void PIN (<code>1234</code>), or toggling Offline Mode to watch orders queue and auto-sync!</p>
                </div>
                <div class="form-row">
                    <span id="pwa-badge" class="pill pill-green">POS ONLINE (PWA)</span>
                    <button type="button" class="btn btn-sm" id="pwa-toggle-btn" onclick="toggleOfflinePwa()">Simulate Internet Drop</button>
                </div>
            </div>

            <div id="pwa-queue-bar" class="alert-box alert-warn" style="display:none;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <span><strong>Offline PWA Queue:</strong> <span id="pwa-queue-count">0</span> order(s) safely saved in local device storage waiting for network reconnect.</span>
                <button type="button" class="btn btn-green btn-sm" onclick="reconnectAndSyncPwa()">Reconnect &amp; Auto-Sync Queue</button>
            </div>

            <div class="grid-pos">
                <div class="card">
                    <h3><span>702 Menu Items (Tap to Add)</span><span class="pill pill-slate">NGN (₦)</span></h3>
                    <div class="pos-grid" id="pos-tiles"></div>
                </div>

                <div class="card">
                    <h3>
                        <span>Current Ticket</span>
                        <select id="pos-channel" class="form-ctrl" style="width:auto;padding:4px 8px;font-size:12px;" onchange="renderCart()">
                            <option value="dine_in">Dine-In Table (5% Svc)</option>
                            <option value="vip_tab">VIP Lounge Tab (10% Svc)</option>
                            <option value="counter">Counter / Takeaway (0% Svc)</option>
                            <option value="delivery">Delivery COD (0% Svc)</option>
                        </select>
                    </h3>
                    <div id="pos-cart-lines" style="min-height:110px;">
                        <p style="color:var(--muted);font-size:13px;text-align:center;padding:24px 0;">Tap any dish on the left to build a live order.</p>
                    </div>
                    <div style="margin-top:10px;padding-top:8px;border-top:1px solid var(--border);">
                        <div class="sum-row"><span>Subtotal</span><span id="sum-sub">₦0</span></div>
                        <div class="sum-row"><span>Service Charge (<span id="sum-svc-pct">5</span>%)</span><span id="sum-svc">₦0</span></div>
                        <div class="sum-row"><span>VAT (7.5%)</span><span id="sum-vat">₦0</span></div>
                        <div class="sum-row"><span>Lagos Consumption Tax (5%)</span><span id="sum-cons">₦0</span></div>
                        <div class="sum-row sum-total"><span>Total Due</span><span id="sum-total">₦0</span></div>
                    </div>

                    <div style="background:#F8FAFC;border:1px solid var(--border);border-radius:8px;padding:10px;margin:12px 0;">
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;">
                            <label><strong>Split Bill Calculator:</strong></label>
                            <select id="split-ways" class="form-ctrl" style="width:auto;padding:3px 8px;font-size:12px;" onchange="renderCart()">
                                <option value="1">Full Bill (1 Payer)</option>
                                <option value="2">Split 2 Ways</option>
                                <option value="3">Split 3 Ways</option>
                                <option value="4">Split 4 Ways</option>
                            </select>
                        </div>
                        <div id="split-result" style="font-size:13px;font-weight:700;color:var(--navy);margin-top:5px;">Full amount: ₦0</div>
                    </div>

                    <div class="form-row">
                        <button type="button" class="btn btn-green" style="flex:1;" onclick="submitPosOrder()">Fire Order &amp; Settle</button>
                        <button type="button" class="btn btn-red btn-sm" onclick="openVoidModal()">Void (PIN)</button>
                    </div>
                    <div id="pos-feedback" style="margin-top:10px;"></div>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 4: FLOOR MAP & QR ================= -->
        <section class="module-view" id="mod-4">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 4 of 12 · Core + Slice R4</span>
                    <h2>Visual Floor Map, VIP Min-Spend &amp; Public QR Table Ordering</h2>
                    <p>Hosts &amp; managers see occupied tables, live bills, and VIP Cabana minimum-spend progress in real time. Guests scan the table QR code with zero app installation.</p>
                </div>
                <a href="<?= html_escape($public_qr_url); ?>" target="_blank" class="btn btn-gold">Open Live /dine QR Menu →</a>
            </div>

            <div class="card">
                <h3>
                    <span>Configurable QR Ordering Mode</span>
                    <div class="form-row">
                        <button type="button" class="btn btn-sm btn-primary qr-mode-btn" onclick="setQrMode('view_only', this)">View-Only Menu</button>
                        <button type="button" class="btn btn-sm qr-mode-btn" onclick="setQrMode('pay_later', this)">Self-Order (Pay Later)</button>
                        <button type="button" class="btn btn-sm qr-mode-btn" onclick="setQrMode('pay_first', this)">Pay Before Kitchen</button>
                    </div>
                </h3>
                <div class="alert-box alert-blue" id="qr-mode-desc">
                    <strong>Active QR Mode — View-Only:</strong> Guests browse photos, dietary tags &amp; prices on their phone; waiters punch orders into the POS.
                </div>
            </div>

            <div class="grid-3">
                <?php foreach ($tables as $t) :
                    $pct = $t['min_spend'] > 0 ? min(100, round(($t['current_spend'] / $t['min_spend']) * 100)) : 0;
                ?>
                    <div class="table-card <?= html_escape($t['status']); ?>" onclick="selectDemoTable('<?= html_escape($t['code']); ?>', '<?= html_escape($t['name']); ?>', '<?= html_escape($t['status']); ?>', <?= (int) $t['current_spend']; ?>, '<?= html_escape($t['order_no'] ?: ''); ?>', '<?= html_escape($t['token']); ?>')">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <strong><?= html_escape($t['code']); ?></strong>
                            <span class="pill <?= $t['status'] === 'occupied' ? 'pill-gold' : ($t['status'] === 'available' ? 'pill-green' : 'pill-blue'); ?>"><?= strtoupper(html_escape($t['status'])); ?></span>
                        </div>
                        <div style="font-size:15px;font-weight:700;margin:4px 0 2px;"><?= html_escape($t['name']); ?></div>
                        <div style="font-size:12px;color:var(--muted);"><?= html_escape($t['zone']); ?> · <?= (int) $t['seats']; ?> seats</div>
                        <?php if ($t['current_spend'] > 0) : ?>
                            <div style="margin-top:8px;font-size:13px;font-weight:800;color:var(--navy);">Running Tab: <?= _d702_n($t['current_spend']); ?></div>
                        <?php endif; ?>
                        <?php if ($t['min_spend'] > 0) : ?>
                            <div style="font-size:11px;color:var(--muted);margin-top:4px;">VIP Min Spend: <?= _d702_n($t['min_spend']); ?> (<?= $pct; ?>%)</div>
                            <div class="meter"><div style="width:<?= $pct; ?>%;background:<?= $pct >= 100 ? 'var(--green)' : 'var(--gold)'; ?>;"></div></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card" id="table-detail-card">
                <h3><span>Selected Table Preview</span></h3>
                <p style="margin:0;font-size:13.5px;color:var(--muted);">Click any table above to inspect its QR token, live tab summary, and direct diner menu link.</p>
            </div>
        </section>

        <!-- ================= MODULE 5: MULTI-STATION KDS ================= -->
        <section class="module-view" id="mod-5">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 5 of 12 · Core</span>
                    <h2>Multi-Station Kitchen Display System (KDS)</h2>
                    <p>Every order automatically splits across Main Kitchen, Grill &amp; Suya, and VIP Bar stations so each team sees only what they prepare. Tap status buttons to advance live tickets.</p>
                </div>
                <div class="form-row">
                    <button type="button" class="btn btn-sm btn-primary kds-filt" onclick="filterKds('all', this)">All Stations</button>
                    <button type="button" class="btn btn-sm kds-filt" onclick="filterKds('kitchen', this)">Kitchen</button>
                    <button type="button" class="btn btn-sm kds-filt" onclick="filterKds('grill', this)">Grill &amp; Suya</button>
                    <button type="button" class="btn btn-sm kds-filt" onclick="filterKds('bar', this)">VIP Bar</button>
                </div>
            </div>
            <div class="grid-3" id="kds-grid"></div>
        </section>

        <!-- ================= MODULE 6: MENU & MULTI-UOM BOM ================= -->
        <section class="module-view" id="mod-6">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 6 of 12 · Core + Slice R2</span>
                    <h2>Menu Engineering &amp; Multi-UOM Bulk-to-Grams BOM Calculator</h2>
                    <p>See true gross margins across all 8 signature 702 dishes, plus an interactive recipe calculator that converts bulk purchases (50kg Bags / 25L Kegs) into exact per-portion gram deductions without rounding errors.</p>
                </div>
            </div>

            <div class="card">
                <h3><span>Interactive Bulk-to-Recipe Cost &amp; Stock Deduction Calculator</span></h3>
                <div class="grid-3" style="margin-bottom:8px;">
                    <div>
                        <label style="font-size:12px;font-weight:700;">Ingredient (Bulk Rule)</label>
                        <select id="bom-uom" class="form-ctrl" onchange="calcBom()">
                            <?php foreach ($uomRules as $idx => $u) : ?>
                                <option value="<?= $idx; ?>"><?= html_escape($u['ingredient']); ?> (1 <?= html_escape($u['buy_unit']); ?> = <?= number_format($u['factor']); ?> <?= html_escape($u['recipe_unit']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:700;">Portion Qty Used (Grams / ml)</label>
                        <input type="number" id="bom-qty" class="form-ctrl" value="250" min="10" step="10" oninput="calcBom()">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:700;">Portions Sold in Shift</label>
                        <input type="number" id="bom-portions" class="form-ctrl" value="40" min="1" step="1" oninput="calcBom()">
                    </div>
                </div>
                <div class="alert-box alert-green" id="bom-output" style="margin-bottom:0;"></div>
            </div>

            <div class="card">
                <h3><span>702 Signature Menu &amp; Gross Margin Table</span></h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Dish</th><th>Station</th><th class="num">Sell Price</th><th class="num">Recipe Cost</th><th class="num">Gross Margin</th><th class="num">Portions Left</th></tr></thead>
                        <tbody>
                            <?php foreach ($menu as $m) :
                                $margin = $m['price'] > 0 ? round((($m['price'] - $m['cost']) / $m['price']) * 100, 1) : 0;
                                $isLow  = $m['stock'] <= $m['low'];
                            ?>
                                <tr>
                                    <td><strong><?= html_escape($m['name']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($m['sku']); ?> · <?= html_escape($m['category']); ?></small></td>
                                    <td><span class="pill pill-slate"><?= strtoupper(html_escape($m['station'])); ?></span></td>
                                    <td class="num"><strong><?= _d702_n($m['price']); ?></strong></td>
                                    <td class="num"><?= _d702_n($m['cost']); ?></td>
                                    <td class="num"><span class="pill pill-green"><?= $margin; ?>%</span></td>
                                    <td class="num"><span class="pill <?= $isLow ? 'pill-red' : 'pill-slate'; ?>"><?= (int) $m['stock']; ?><?= $isLow ? ' LOW' : ''; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 7: PETTY CASH IMPREST ================= -->
        <section class="module-view" id="mod-7">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 7 of 12 · Slice R1</span>
                    <h2>Zero-Trust Petty Cash Imprest Control</h2>
                    <p>Stops silent cash leakage with per-branch ₦200k imprest float wallets, 3-tier approval caps, open-voucher requester locks, mandatory receipt retirement, and automatic cross-branch diesel price anomaly alerts.</p>
                </div>
            </div>

            <div class="grid-3">
                <div class="kpi"><div class="kpi-lbl">Tier 1 · Branch Manager</div><div class="kpi-val">≤ ₦10,000</div><div class="kpi-note">Daily urgent kitchen/cleaning spend</div></div>
                <div class="kpi"><div class="kpi-lbl">Tier 2 · Operations Head</div><div class="kpi-val">≤ ₦100,000</div><div class="kpi-note">Diesel, gas &amp; supplier runs</div></div>
                <div class="kpi"><div class="kpi-lbl">Tier 3 · MD / Owner</div><div class="kpi-val">&gt; ₦100,000 / Capex</div><div class="kpi-note">Equipment &amp; major repairs</div></div>
            </div>

            <div class="alert-box alert-red">
                <strong>LIVE CROSS-BRANCH PRICE ANOMALY DETECTED (PC-702-002):</strong>
                Lekki Flagship requested 20L Diesel at <strong>₦1,450/L</strong> — that is <strong>+22.9% higher</strong> than Victoria Island Lounge’s settled benchmark of <strong>₦1,180/L</strong> (+₦5,400 excess on one voucher).
            </div>

            <div class="card">
                <h3><span>Live Requisition Lifecycle (Click "Advance Stage" to Simulate)</span></h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Voucher / Branch</th><th>Category &amp; Purpose</th><th class="num">Requested</th><th>Tier</th><th>Status &amp; Control</th><th>Demo Action</th></tr></thead>
                        <tbody id="petty-tbody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 8: STRONG ROOM & BLIND RECEIVING ================= -->
        <section class="module-view" id="mod-8">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 8 of 12 · Slice R2</span>
                    <h2>Central Strong Room, Blind-Count Receiving &amp; Butcher Yield</h2>
                    <p>Toggle between <strong>MD / Owner View</strong> and <strong>Storekeeper (Blind) View</strong> to see how ordered quantities and unit costs are completely hidden during physical receiving so staff must count honestly.</p>
                </div>
                <div class="form-row">
                    <button type="button" class="btn btn-sm btn-primary" id="blind-off-btn" onclick="setBlindMode(false)">MD / Owner View</button>
                    <button type="button" class="btn btn-sm" id="blind-on-btn" onclick="setBlindMode(true)">Storekeeper (Blind) View</button>
                </div>
            </div>

            <div class="alert-box alert-warn">
                <strong>FEFO EXPIRY ALERT (Next 7 Days):</strong>
                Batch <code>BAT-702-BEEF-01</code> (Prime Beef — 18.5 kg usable after trim) expires in <strong>4 days</strong>. System prioritizes it first for Suya &amp; Asun prep.
            </div>

            <div class="card">
                <h3>
                    <span>Procurement &amp; Blind Receiving Batches</span>
                    <span id="blind-status-pill" class="pill pill-green">MD View: Full Costs Visible</span>
                </h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Batch / Vendor</th><th>Item</th><th class="num">Ordered Qty</th><th class="num">Unit Cost</th><th class="num">Blind Counted</th><th>Expiry (FEFO)</th><th>Stage</th></tr></thead>
                        <tbody id="procure-tbody"></tbody>
                    </table>
                </div>
            </div>

            <div class="grid-2">
                <div class="card">
                    <h3><span>Kitchen Butcher Yield &amp; Shrinkage (BAT-702-BEEF-01)</span><span class="pill pill-green">74.0% Usable</span></h3>
                    <p class="card-sub">Tracks trimming loss automatically so the MD sees true landed cost per usable kg of beef/fish.</p>
                    <div class="yield-bar">
                        <div class="yield-usable" style="width:74%;">18.5 kg Usable (74%)</div>
                        <div class="yield-waste" style="width:26%;">6.5 kg Waste</div>
                    </div>
                    <div class="sum-row"><span>Raw Weight Purchased</span><strong>25.0 kg (₦112,500)</strong></div>
                    <div class="sum-row"><span>Effective Cost per Raw kg</span><span>₦4,500 / kg</span></div>
                    <div class="sum-row sum-total"><span>True Cost per Usable kg</span><span style="color:var(--gold);">₦6,081 / kg</span></div>
                </div>

                <div class="card">
                    <h3><span>Inter-Branch Waybills &amp; Kitchen WIP</span></h3>
                    <div class="tbl-wrap">
                        <table>
                            <thead><tr><th>Waybill</th><th>Route</th><th>Items</th><th class="num">Value</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($waybills as $wb) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($wb['waybill_no']); ?></strong></td>
                                        <td><?= html_escape($wb['from']); ?> → <?= html_escape($wb['to']); ?></td>
                                        <td><?= html_escape($wb['item']); ?></td>
                                        <td class="num"><?= _d702_n($wb['value']); ?></td>
                                        <td><span class="pill <?= $wb['status'] === 'received' ? 'pill-green' : 'pill-gold'; ?>"><?= strtoupper(str_replace('_', ' ', html_escape($wb['status']))); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 9: NIGHT AUDIT & LOANS ================= -->
        <section class="module-view" id="mod-9">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 9 of 12 · Slice R1</span>
                    <h2>Blind Night Audit (“Cash-Up”), Shortage IOU, Morning Brief &amp; Loans</h2>
                    <p>One-click shift close reconciles physical cash and POS slips, posts balanced IFRS double-entry journals, automatically converts shortages into cashier payroll IOUs, and emails the 6:00 AM MD Morning Brief.</p>
                </div>
            </div>

            <div class="grid-2">
                <?php foreach ($audits as $na) : ?>
                    <div class="card" style="margin-bottom:0;border-top:4px solid <?= $na['variance'] < 0 ? 'var(--red)' : 'var(--green)'; ?>;">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <strong><?= html_escape($na['branch']); ?></strong>
                            <span class="pill <?= $na['variance'] < 0 ? 'pill-red' : 'pill-green'; ?>"><?= $na['variance'] < 0 ? 'SHORTAGE: ' . _d702_n($na['variance']) : 'BALANCED (₦0)'; ?></span>
                        </div>
                        <div style="font-size:12px;color:var(--muted);margin-bottom:10px;">Audit Date: <?= html_escape($na['date']); ?> · Cashier: <?= html_escape($na['cashier']); ?></div>
                        <div class="sum-row"><span>Expected Cash</span><span><?= _d702_n($na['expected_cash']); ?></span></div>
                        <div class="sum-row"><span>Counted Cash</span><strong><?= _d702_n($na['counted_cash']); ?></strong></div>
                        <div class="sum-row"><span>POS &amp; Transfers</span><span><?= _d702_n($na['counted_pos']); ?> / <?= _d702_n($na['expected_pos']); ?></span></div>
                        <div class="sum-row sum-total"><span>GL Journal Ref</span><span style="color:var(--blue);"><?= html_escape($na['gl_ref']); ?></span></div>
                        <div style="font-size:12px;margin-top:8px;color:<?= $na['variance'] < 0 ? 'var(--red)' : 'var(--green)'; ?>;"><strong>Staff IOU:</strong> <?= html_escape($na['iou_status']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="grid-2" style="margin-top:16px;">
                <div class="card" style="background:linear-gradient(135deg,#F8FAFC,#EFF6FF);border-color:#BFDBFE;">
                    <h3><span>6:00 AM MD Morning Brief Preview</span><span class="pill pill-blue">Auto-Dispatched</span></h3>
                    <p style="margin:0 0 6px;font-weight:700;color:var(--navy);"><?= html_escape($brief['subject']); ?></p>
                    <div class="sum-row"><span>Yesterday Group Sales</span><strong><?= _d702_n($brief['sales']); ?></strong></div>
                    <div style="font-size:12.5px;margin:6px 0;"><strong>Cash-Up:</strong> <?= html_escape($brief['cash_up']); ?></div>
                    <ul style="margin:8px 0 0;padding-left:18px;font-size:12.5px;color:#334155;">
                        <?php foreach ($brief['alerts'] as $al) : ?>
                            <li style="margin-bottom:4px;"><?= html_escape($al); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="card">
                    <h3><span>Active Loans &amp; Amortization Portfolio</span></h3>
                    <div class="tbl-wrap">
                        <table>
                            <thead><tr><th>Facility</th><th class="num">Principal</th><th class="num">Rate</th><th class="num">Monthly</th></tr></thead>
                            <tbody>
                                <?php foreach ($loans as $ln) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($ln['name']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($ln['type']); ?> · <?= (int) $ln['tenor']; ?> months</small></td>
                                        <td class="num"><?= _d702_n($ln['principal']); ?></td>
                                        <td class="num"><?= number_format($ln['rate'], 1); ?>%</td>
                                        <td class="num"><strong><?= _d702_n($ln['monthly']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 10: CLOCK-IN, FLEET COD & HR ================= -->
        <section class="module-view" id="mod-10">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 10 of 12 · Slice R3</span>
                    <h2>Anti-Buddy Clock-In, Fleet COD Gate &amp; HR 3-Strike Discipline</h2>
                    <p>Camera selfie + GPS geofence + branch Wi-Fi verification stops buddy-punching. Try the interactive <strong>Rider Clock-Out COD Gate</strong> below — Ibrahim cannot clock out until ₦48,500 is remitted!</p>
                </div>
            </div>

            <div class="card" id="cod-gate-card">
                <h3>
                    <span>Interactive Rider Clock-Out COD Gate Simulator</span>
                    <span id="cod-gate-pill" class="pill pill-red">BLOCKED — ₦48,500 UNREMITTED</span>
                </h3>
                <p class="card-sub">Dispatch Rider: <strong>Ibrahim S. (702-BIKE-01)</strong> · Active Order: <strong>ORD-702-1005 (Seyi Balogun)</strong></p>
                <div class="form-row">
                    <button type="button" class="btn btn-red" onclick="attemptRiderClockOut()">Attempt Shift Clock-Out</button>
                    <button type="button" class="btn btn-green" id="settle-cod-btn" onclick="settleDemoCod()">Settle ₦48,500 COD Remittance</button>
                </div>
                <div id="cod-gate-msg" style="margin-top:10px;"></div>
            </div>

            <div class="grid-2">
                <div class="card">
                    <h3><span>Verified Shift Clock-Ins (Selfie + GPS + Wi-Fi)</span></h3>
                    <div class="tbl-wrap">
                        <table>
                            <thead><tr><th>Staff</th><th>Branch</th><th>GPS / Wi-Fi</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($clocks as $cl) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($cl['staff']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($cl['role']); ?> · <?= html_escape($cl['time']); ?></small></td>
                                        <td><?= html_escape($cl['branch']); ?></td>
                                        <td><small><?= html_escape($cl['gps']); ?><br>IP: <code><?= html_escape($cl['ip']); ?></code></small></td>
                                        <td><span class="pill <?= $cl['status'] === 'On Shift' ? 'pill-green' : 'pill-red'; ?>"><?= html_escape($cl['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3><span>Delivery Fleet &amp; Cold-Chain Vehicles</span></h3>
                    <div class="tbl-wrap">
                        <table>
                            <thead><tr><th>Vehicle</th><th>Driver / Branch</th><th class="num">Fuel/Rep. MTD</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($vehicles as $v) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($v['code']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($v['type']); ?></small></td>
                                        <td><?= html_escape($v['rider']); ?><br><small style="color:var(--muted);"><?= html_escape($v['branch']); ?></small></td>
                                        <td class="num"><?= _d702_n($v['mtd_cost']); ?></td>
                                        <td><span class="pill pill-blue"><?= html_escape($v['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3><span>HR Queries, 3-Strike Points &amp; Staff Right-of-Reply</span></h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Staff / Branch</th><th>Type</th><th class="num">Strikes</th><th class="num">Deduction</th><th>Reason &amp; Right-of-Reply</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($strikes as $st) : ?>
                                <tr>
                                    <td><strong><?= html_escape($st['staff']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($st['branch']); ?></small></td>
                                    <td><span class="pill <?= $st['type'] === 'Warning' ? 'pill-red' : 'pill-gold'; ?>"><?= html_escape($st['type']); ?></span></td>
                                    <td class="num"><strong><?= (int) $st['points']; ?> / 3</strong></td>
                                    <td class="num"><?= _d702_n($st['deduction']); ?></td>
                                    <td><div><?= html_escape($st['reason']); ?></div><small style="color:var(--blue);"><em>Reply: <?= html_escape($st['reply']); ?></em></small></td>
                                    <td><span class="pill <?= $st['status'] === 'replied' ? 'pill-green' : 'pill-slate'; ?>"><?= strtoupper(html_escape($st['status'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 11: RBAC & PRESETS ================= -->
        <section class="module-view" id="mod-11">
            <div class="mod-header">
                <div>
                    <span class="pill pill-blue">Module 11 of 12 · Core</span>
                    <h2>5-Role RBAC Permissions &amp; 3 One-Click Operating Modes</h2>
                    <p>Strict segregation of duties protects cash and stock from fraud while allowing 702 to switch between Quick Counter, Full Dine-In, and Restaurant + VIP Lounge modes without losing any data.</p>
                </div>
            </div>

            <div class="card">
                <h3><span>Segregation of Duties — 5 Dedicated Hospitality Roles</span></h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Role</th><th>Branch Scope</th><th>Petty Cash Cap</th><th>Cost Price View</th><th>Night Audit</th><th>Void PIN</th></tr></thead>
                        <tbody>
                            <?php foreach ($rbac as $r) : ?>
                                <tr>
                                    <td><strong><?= html_escape($r['role']); ?></strong></td>
                                    <td><?= html_escape($r['branches']); ?></td>
                                    <td><?= html_escape($r['petty_cap']); ?></td>
                                    <td><span class="pill <?= strpos($r['cost_prices'], 'BLIND') !== false ? 'pill-red' : 'pill-green'; ?>"><?= html_escape($r['cost_prices']); ?></span></td>
                                    <td><?= html_escape($r['night_audit']); ?></td>
                                    <td><span class="pill <?= $r['void_pin'] === 'Yes' ? 'pill-blue' : 'pill-slate'; ?>"><?= html_escape($r['void_pin']); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid-3">
                <?php foreach ($presets as $pr) :
                    $isActive = $pr['key'] === 'restaurant_lounge';
                ?>
                    <div class="card" style="margin-bottom:0;border:2px solid <?= $isActive ? 'var(--gold)' : 'var(--border)'; ?>;">
                        <span class="pill <?= $isActive ? 'pill-gold' : 'pill-slate'; ?>"><?= html_escape($pr['badge']); ?></span>
                        <h3 style="margin-top:8px;"><?= html_escape($pr['title']); ?></h3>
                        <p style="font-size:13px;color:var(--muted);margin:0;"><?= html_escape($pr['desc']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ================= MODULE 12: 702 SIGN-OFF CHECKLIST ================= -->
        <section class="module-view" id="mod-12">
            <div class="mod-header">
                <div>
                    <span class="pill pill-green">Module 12 of 12 · Client Sign-Off</span>
                    <h2>702 Restaurant &amp; Lounge — Review &amp; Sign-Off Checklist</h2>
                    <p>Check off each built capability as you review it with 702. Progress and feedback notes are saved automatically in your browser, and you can print or save a clean PDF summary.</p>
                </div>
                <button type="button" class="btn btn-navy no-print" onclick="window.print()">Print / Save PDF Summary</button>
            </div>

            <div class="card">
                <h3>
                    <span>Built Requirements Verification</span>
                    <span class="pill pill-blue" id="chk-count">0 / 14 Verified</span>
                </h3>
                <div class="prog-bar" style="margin-bottom:14px;"><div class="prog-fill" id="chk-fill" style="width:0%;"></div></div>
                <div id="chk-list">
                    <?php foreach ($checklist as $ci) : ?>
                        <label class="chk-item" id="lbl-<?= html_escape($ci['id']); ?>">
                            <input type="checkbox" class="signoff-chk" data-id="<?= html_escape($ci['id']); ?>" onchange="saveChecklist()">
                            <span><?= html_escape($ci['label']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top:14px;">
                    <label style="font-size:12.5px;font-weight:700;display:block;margin-bottom:5px;">702 Review Notes / Requested Adjustments:</label>
                    <textarea id="signoff-notes" class="form-ctrl" rows="4" placeholder="Record any custom workflows, menu categories, receipt branding, or go-live dates..." oninput="saveNotes()"></textarea>
                </div>
                <div class="no-print" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-green btn-sm" onclick="checkAllSignoff(true)">Mark All 14 Verified</button>
                    <button type="button" class="btn btn-sm" onclick="checkAllSignoff(false)">Reset Checklist</button>
                </div>
            </div>
        </section>

        <!-- Bottom Prev / Next Tour Bar -->
        <div class="tour-footer no-print">
            <button type="button" class="btn" id="prev-btn" onclick="stepDelta(-1)">← Previous View</button>
            <div style="font-size:13px;font-weight:700;color:var(--navy);" id="footer-step-label">View 1 of 12 — Executive &amp; AI Advisor</div>
            <button type="button" class="btn btn-primary" id="next-btn" onclick="stepDelta(1)">Next View →</button>
        </div>
    </main>
</div>

<!-- Manager Void PIN Modal -->
<div class="modal-bg" id="void-modal">
    <div class="modal-card">
        <h3 style="margin-top:0;color:var(--navy);">Manager Void PIN Required</h3>
        <p style="font-size:13px;color:var(--muted);">No order can be silently deleted. Enter demo Manager PIN (<code>1234</code>) and a mandatory reason to void the current ticket.</p>
        <input type="password" id="void-pin-input" class="form-ctrl" placeholder="Enter PIN (try 1234)" style="margin-bottom:8px;">
        <input type="text" id="void-reason-input" class="form-ctrl" placeholder="Reason (e.g. Guest switched order before firing)" style="margin-bottom:10px;">
        <div id="void-modal-msg" style="margin-bottom:10px;"></div>
        <div class="form-row" style="justify-content:flex-end;">
            <button type="button" class="btn btn-sm" onclick="closeVoidModal()">Cancel</button>
            <button type="button" class="btn btn-red btn-sm" onclick="confirmDemoVoid()">Authorize Void</button>
        </div>
    </div>
</div>

<script>
const D702 = <?= $jsonData; ?>;
const TOTAL_STEPS = 12;
let currentStep = 1;
const visited = new Set([1]);
let cart = {};
let isOffline = false;
let offlineQueue = [];
let kdsFilter = 'all';
let blindMode = false;
let codSettled = false;

const money = v => '₦' + Number(v || 0).toLocaleString('en-NG', { maximumFractionDigits: 0 });
const esc = s => String(s || '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));

/* ---- Navigation & Role Lens ---- */
function goStep(step) {
    step = Math.max(1, Math.min(TOTAL_STEPS, Number(step)));
    currentStep = step;
    visited.add(step);

    document.querySelectorAll('.module-view').forEach(el => el.classList.remove('active'));
    document.getElementById('mod-' + step).classList.add('active');

    let label = '';
    document.querySelectorAll('.nav-item').forEach(btn => {
        const s = Number(btn.dataset.step);
        btn.classList.toggle('active', s === step);
        btn.classList.toggle('visited', visited.has(s) && s !== step);
        if (s === step) label = btn.querySelector('.nav-name').textContent;
    });

    document.getElementById('prog-text').textContent = visited.size + ' of ' + TOTAL_STEPS + ' explored';
    document.getElementById('prog-fill').style.width = Math.round((visited.size / TOTAL_STEPS) * 100) + '%';
    document.getElementById('footer-step-label').textContent = 'View ' + step + ' of ' + TOTAL_STEPS + ' — ' + label;
    document.getElementById('prev-btn').disabled = step === 1;
    document.getElementById('next-btn').textContent = step === TOTAL_STEPS ? 'Back to View 1 ↺' : 'Next View →';
    try { localStorage.setItem('q4i_702_visited', JSON.stringify(Array.from(visited))); } catch (e) {}
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function stepDelta(d) {
    if (currentStep === TOTAL_STEPS && d > 0) return goStep(1);
    goStep(currentStep + d);
}
function filterLens(role, btnEl) {
    document.querySelectorAll('.lens-btn').forEach(b => b.classList.remove('active'));
    btnEl.classList.add('active');
    document.querySelectorAll('.nav-item').forEach(item => {
        const roles = (item.dataset.roles || '').split(' ');
        item.classList.toggle('dimmed', role !== 'all' && !roles.includes(role));
    });
}

/* ---- Module 1: AI Copilot & Feedback ---- */
function runAiPrompt(idx) {
    const sc = D702.ai_scenarios[idx];
    if (!sc) return;
    document.getElementById('ai-input').value = sc.prompt;
    document.getElementById('ai-output').textContent = sc.answer;
}
function runCustomAi() {
    const q = (document.getElementById('ai-input').value || '').toLowerCase().trim();
    if (!q) return;
    const match = D702.ai_scenarios.find(sc => sc.keywords.some(k => q.includes(k))) || D702.ai_scenarios[2];
    document.getElementById('ai-output').textContent = 'Query: "' + document.getElementById('ai-input').value + '"\n\n' + match.answer;
}
function resolveDemoFeedback(id) {
    const b = document.getElementById('fb-badge-' + id);
    const btn = document.getElementById('fb-btn-' + id);
    if (b) { b.className = 'pill pill-green'; b.textContent = 'Resolved'; }
    if (btn) btn.remove();
}

/* ---- Module 3: POS + Split Bill + Offline PWA + Void PIN ---- */
function renderPosTiles() {
    const host = document.getElementById('pos-tiles');
    host.innerHTML = D702.menu.map(m => `
        <button type="button" class="pos-tile" onclick="addToCart('${esc(m.sku)}')">
            <div class="pos-tile-name">${esc(m.name)}</div>
            <div class="pos-tile-meta">
                <span class="pos-price">${money(m.price)}</span>
                <span class="pill ${m.stock <= m.low ? 'pill-red' : 'pill-slate'}">${m.station.toUpperCase()} · ${m.stock} left</span>
            </div>
        </button>`).join('');
}
function addToCart(sku) {
    const item = D702.menu.find(m => m.sku === sku);
    if (!item) return;
    if (!cart[sku]) cart[sku] = { item, qty: 0 };
    cart[sku].qty++;
    renderCart();
}
function chQty(sku, delta) {
    if (!cart[sku]) return;
    cart[sku].qty += delta;
    if (cart[sku].qty <= 0) delete cart[sku];
    renderCart();
}
function calcTotals() {
    const ch = document.getElementById('pos-channel').value;
    const svcPct = ch === 'vip_tab' ? 10 : (ch === 'dine_in' ? 5 : 0);
    let sub = 0;
    Object.values(cart).forEach(l => sub += l.item.price * l.qty);
    const svc = sub * (svcPct / 100);
    const vat = sub * 0.075;
    const cons = sub * 0.05;
    return { sub, svcPct, svc, vat, cons, total: sub + svc + vat + cons };
}
function renderCart() {
    const host = document.getElementById('pos-cart-lines');
    const lines = Object.values(cart);
    if (!lines.length) {
        host.innerHTML = '<p style="color:var(--muted);font-size:13px;text-align:center;padding:24px 0;">Tap any dish on the left to build a live order.</p>';
    } else {
        host.innerHTML = lines.map(l => `
            <div class="cart-line">
                <div style="flex:1;"><strong>${esc(l.item.name)}</strong><br><small style="color:var(--muted);">${money(l.item.price)} each</small></div>
                <div style="display:flex;align-items:center;gap:5px;">
                    <button type="button" class="btn btn-xs" onclick="chQty('${esc(l.item.sku)}', -1)">−</button>
                    <strong>${l.qty}</strong>
                    <button type="button" class="btn btn-xs" onclick="chQty('${esc(l.item.sku)}', 1)">+</button>
                </div>
                <div style="min-width:74px;text-align:right;font-weight:700;">${money(l.item.price * l.qty)}</div>
            </div>`).join('');
    }
    const t = calcTotals();
    document.getElementById('sum-sub').textContent = money(t.sub);
    document.getElementById('sum-svc-pct').textContent = t.svcPct;
    document.getElementById('sum-svc').textContent = money(t.svc);
    document.getElementById('sum-vat').textContent = money(t.vat);
    document.getElementById('sum-cons').textContent = money(t.cons);
    document.getElementById('sum-total').textContent = money(t.total);
    const ways = Number(document.getElementById('split-ways').value || 1);
    document.getElementById('split-result').textContent = ways === 1
        ? 'Full amount: ' + money(t.total)
        : ways + ' guests pay ' + money(t.total / ways) + ' each';
}
function toggleOfflinePwa() {
    isOffline = !isOffline;
    const badge = document.getElementById('pwa-badge');
    const btn = document.getElementById('pwa-toggle-btn');
    badge.className = isOffline ? 'pill pill-red' : 'pill pill-green';
    badge.textContent = isOffline ? 'OFFLINE PWA MODE' : 'POS ONLINE (PWA)';
    btn.textContent = isOffline ? 'Restore Internet' : 'Simulate Internet Drop';
    updatePwaBar();
}
function updatePwaBar() {
    const bar = document.getElementById('pwa-queue-bar');
    document.getElementById('pwa-queue-count').textContent = offlineQueue.length;
    bar.style.display = (isOffline || offlineQueue.length > 0) ? 'flex' : 'none';
}
function submitPosOrder() {
    const lines = Object.values(cart);
    const fb = document.getElementById('pos-feedback');
    if (!lines.length) { fb.innerHTML = '<div class="alert-box alert-warn" style="margin:0;">Add at least one item before firing the order.</div>'; return; }
    const t = calcTotals();
    const ordNo = 'DEMO-' + Math.floor(1000 + Math.random() * 8999);
    if (isOffline) {
        offlineQueue.push({ ordNo, total: t.total, items: lines.length });
        fb.innerHTML = '<div class="alert-box alert-warn" style="margin:0;"><strong>Queued Offline (' + ordNo + '):</strong> ' + money(t.total) + ' saved safely to device storage. It will sync when internet returns.</div>';
    } else {
        fb.innerHTML = '<div class="alert-box alert-green" style="margin:0;"><strong>Order Fired (' + ordNo + '):</strong> ' + money(t.total) + ' routed to Kitchen/Grill/Bar KDS &amp; Receipt ready.</div>';
    }
    cart = {}; renderCart(); updatePwaBar();
}
function reconnectAndSyncPwa() {
    const count = offlineQueue.length;
    isOffline = false; offlineQueue = [];
    document.getElementById('pwa-badge').className = 'pill pill-green';
    document.getElementById('pwa-badge').textContent = 'POS ONLINE (PWA)';
    document.getElementById('pwa-toggle-btn').textContent = 'Simulate Internet Drop';
    document.getElementById('pos-feedback').innerHTML = '<div class="alert-box alert-green" style="margin:0;"><strong>Auto-Sync Complete:</strong> ' + count + ' queued offline order(s) synced cleanly with zero duplicates!</div>';
    updatePwaBar();
}
function openVoidModal() { document.getElementById('void-modal-msg').innerHTML = ''; document.getElementById('void-modal').classList.add('open'); }
function closeVoidModal() { document.getElementById('void-modal').classList.remove('open'); }
function confirmDemoVoid() {
    const pin = document.getElementById('void-pin-input').value.trim();
    const reason = document.getElementById('void-reason-input').value.trim();
    const msg = document.getElementById('void-modal-msg');
    if (pin !== '1234') { msg.innerHTML = '<div class="alert-box alert-red" style="margin:0;">Invalid Manager PIN. Demo PIN is <strong>1234</strong>.</div>'; return; }
    if (!reason) { msg.innerHTML = '<div class="alert-box alert-warn" style="margin:0;">Mandatory void reason is required for the audit trail.</div>'; return; }
    cart = {}; renderCart(); closeVoidModal();
    document.getElementById('pos-feedback').innerHTML = '<div class="alert-box alert-blue" style="margin:0;"><strong>Void Authorized (Audit Logged):</strong> Reason — "' + esc(reason) + '".</div>';
}

/* ---- Module 4: Floor Map & QR Mode ---- */
function setQrMode(mode, btn) {
    document.querySelectorAll('.qr-mode-btn').forEach(b => b.classList.remove('btn-primary'));
    btn.classList.add('btn-primary');
    const texts = {
        view_only: '<strong>Active QR Mode — View-Only:</strong> Guests browse photos, dietary tags &amp; prices on their phone; waiters punch orders into the POS.',
        pay_later: '<strong>Active QR Mode — Self-Order (Pay Later):</strong> Table orders flow directly into the waiter/KDS queue; guests pay the waiter or counter after dining.',
        pay_first: '<strong>Active QR Mode — Pay Before Kitchen:</strong> Guest pays instantly online via Paystack/RexPay/Flutterwave/Stripe before the kitchen ticket automatically fires.'
    };
    document.getElementById('qr-mode-desc').innerHTML = texts[mode];
}
function selectDemoTable(code, name, status, spend, orderNo, token) {
    document.getElementById('table-detail-card').innerHTML = `
        <h3><span>${esc(code)} — ${esc(name)}</span><span class="pill pill-blue">${status.toUpperCase()}</span></h3>
        <div class="sum-row"><span>QR Token</span><code>${esc(token)}</code></div>
        <div class="sum-row"><span>Active Order</span><strong>${orderNo ? esc(orderNo) : 'None (Ready to Seat)'}</strong></div>
        <div class="sum-row"><span>Running Spend</span><strong>${money(spend)}</strong></div>
        <div style="margin-top:10px;"><a href="${esc(D702.live_qr_url)}" target="_blank" class="btn btn-gold btn-sm">Preview Live Diner QR Menu →</a></div>`;
}

/* ---- Module 5: KDS ---- */
function filterKds(station, btn) {
    kdsFilter = station;
    document.querySelectorAll('.kds-filt').forEach(b => b.classList.remove('btn-primary'));
    btn.classList.add('btn-primary');
    renderKds();
}
function advanceKds(id) {
    const t = D702.kds_tickets.find(x => x.id === id);
    if (!t) return;
    const seq = ['queued', 'cooking', 'ready', 'served'];
    const next = seq[(seq.indexOf(t.status) + 1) % seq.length];
    t.status = next;
    renderKds();
}
function renderKds() {
    const host = document.getElementById('kds-grid');
    const items = D702.kds_tickets.filter(t => kdsFilter === 'all' || t.station === kdsFilter);
    const nextLbl = { queued: 'Start Cooking', cooking: 'Mark Ready', ready: 'Bump / Served', served: 'Reset to Queued' };
    host.innerHTML = items.map(t => `
        <div class="kds-card ${t.status}">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <span class="pill pill-slate">${t.station.toUpperCase()}</span>
                <span style="font-size:12px;font-weight:700;color:${t.mins >= 15 ? 'var(--red)' : 'var(--muted)'};">⏱ ${t.mins} min</span>
            </div>
            <div style="font-size:12px;color:var(--muted);">${esc(t.order_no)} · <strong>${esc(t.table)}</strong></div>
            <div style="font-size:15px;font-weight:700;margin:6px 0 4px;">${esc(t.item)}</div>
            <div style="font-size:12px;color:var(--muted);margin-bottom:10px;">Note: ${esc(t.note)}</div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="pill ${t.status === 'ready' ? 'pill-green' : (t.status === 'queued' ? 'pill-gold' : (t.status === 'cooking' ? 'pill-blue' : 'pill-slate'))}">${t.status.toUpperCase()}</span>
                <button type="button" class="btn btn-sm btn-navy" onclick="advanceKds('${t.id}')">${nextLbl[t.status]}</button>
            </div>
        </div>`).join('');
}

/* ---- Module 6: BOM Calculator ---- */
function calcBom() {
    const u = D702.uom_rules[Number(document.getElementById('bom-uom').value || 0)];
    const qty = Math.max(1, Number(document.getElementById('bom-qty').value || 0));
    const portions = Math.max(1, Number(document.getElementById('bom-portions').value || 1));
    const fracPerPortion = qty / u.factor;
    const costPerPortion = fracPerPortion * u.agreed_price;
    const totalBags = fracPerPortion * portions;
    const totalCost = costPerPortion * portions;
    document.getElementById('bom-output').innerHTML =
        '<strong>Exact Formula Result:</strong> ' + qty + ' ' + esc(u.recipe_unit) + ' = <strong>' + fracPerPortion.toFixed(6) + ' ' + esc(u.buy_unit) +
        '</strong> per portion (<strong>' + money(costPerPortion) + '</strong> COGS). Selling <strong>' + portions + '</strong> portions deducts <strong>' +
        totalBags.toFixed(4) + ' ' + esc(u.buy_unit) + '</strong> totaling <strong>' + money(totalCost) + '</strong>.';
}

/* ---- Module 7: Petty Cash Stepper ---- */
function advancePetty(code) {
    const p = D702.petty_cash.find(x => x.code === code);
    if (!p) return;
    const seq = ['pending_approval', 'approved', 'disbursed', 'change_due', 'closed'];
    const i = seq.indexOf(p.status);
    p.status = seq[(i + 1) % seq.length];
    renderPetty();
}
function renderPetty() {
    const badge = { pending_approval: 'pill-gold', approved: 'pill-blue', disbursed: 'pill-blue', change_due: 'pill-red', closed: 'pill-green' };
    document.getElementById('petty-tbody').innerHTML = D702.petty_cash.map(p => `
        <tr>
            <td><strong>${esc(p.code)}</strong><br><small style="color:var(--muted);">${esc(p.branch)}</small></td>
            <td><strong>${esc(p.category)}</strong><br><small style="color:var(--muted);">${esc(p.purpose)}</small>${p.anomaly ? '<br><span class="pill pill-red" style="margin-top:4px;">' + esc(p.anomaly) + '</span>' : ''}</td>
            <td class="num"><strong>${money(p.amount)}</strong>${p.change > 0 ? '<br><small style="color:var(--red);">Change due: ' + money(p.change) + '</small>' : ''}</td>
            <td><span class="pill pill-slate">Tier ${p.tier}</span></td>
            <td><span class="pill ${badge[p.status]}">${p.status.replace('_', ' ').toUpperCase()}</span></td>
            <td><button type="button" class="btn btn-xs btn-primary" onclick="advancePetty('${esc(p.code)}')">Advance Stage</button></td>
        </tr>`).join('');
}

/* ---- Module 8: Blind Receiving Toggle ---- */
function setBlindMode(on) {
    blindMode = on;
    document.getElementById('blind-off-btn').classList.toggle('btn-primary', !on);
    document.getElementById('blind-on-btn').classList.toggle('btn-primary', on);
    const pill = document.getElementById('blind-status-pill');
    pill.className = on ? 'pill pill-red' : 'pill pill-green';
    pill.textContent = on ? 'Storekeeper Blind Mode: Qty & Costs MASKED' : 'MD View: Full Costs Visible';
    renderProcure();
}
function renderProcure() {
    document.getElementById('procure-tbody').innerHTML = D702.procurements.map(pr => `
        <tr>
            <td><strong>${esc(pr.batch)}</strong><br><small style="color:var(--muted);">${esc(pr.vendor)}</small></td>
            <td><strong>${esc(pr.item)}</strong></td>
            <td class="num">${blindMode ? '<span class="masked">HIDDEN</span>' : pr.ordered_qty}</td>
            <td class="num">${blindMode ? '<span class="masked">MASKED</span>' : money(pr.unit_cost)}</td>
            <td class="num"><strong>${pr.received_qty > 0 ? pr.received_qty : 'Pending'}</strong></td>
            <td>${pr.fefo_alert ? '<span class="pill pill-red">EXP ' + esc(pr.expiry) + '</span>' : esc(pr.expiry)}</td>
            <td><span class="pill pill-blue">${pr.stage.replace('_', ' ').toUpperCase()}</span></td>
        </tr>`).join('');
}

/* ---- Module 10: Rider COD Gate ---- */
function attemptRiderClockOut() {
    const msg = document.getElementById('cod-gate-msg');
    if (!codSettled) {
        msg.innerHTML = '<div class="alert-box alert-red" style="margin:0;"><strong>CLOCK-OUT BLOCKED:</strong> Rider Ibrahim S. has <strong>₦48,500</strong> unremitted Cash-On-Delivery on order <code>ORD-702-1005</code>. Cashier must confirm cash remittance before shift can close.</div>';
    } else {
        msg.innerHTML = '<div class="alert-box alert-green" style="margin:0;"><strong>CLOCK-OUT APPROVED:</strong> Zero unremitted COD remaining. Shift hours logged cleanly to Payroll.</div>';
    }
}
function settleDemoCod() {
    codSettled = true;
    const pill = document.getElementById('cod-gate-pill');
    pill.className = 'pill pill-green';
    pill.textContent = 'UNLOCKED — ₦48,500 SETTLED';
    document.getElementById('settle-cod-btn').disabled = true;
    document.getElementById('cod-gate-msg').innerHTML = '<div class="alert-box alert-blue" style="margin:0;">Cash remittance of <strong>₦48,500</strong> recorded. Now click <strong>Attempt Shift Clock-Out</strong> to verify unlock!</div>';
}

/* ---- Module 12: Persistent Checklist ---- */
function saveChecklist() {
    const state = {};
    let done = 0;
    document.querySelectorAll('.signoff-chk').forEach(cb => {
        state[cb.dataset.id] = cb.checked;
        if (cb.checked) done++;
        document.getElementById('lbl-' + cb.dataset.id).classList.toggle('checked', cb.checked);
    });
    document.getElementById('chk-count').textContent = done + ' / 14 Verified';
    document.getElementById('chk-fill').style.width = Math.round((done / 14) * 100) + '%';
    try { localStorage.setItem('q4i_702_checklist', JSON.stringify(state)); } catch (e) {}
}
function checkAllSignoff(flag) {
    document.querySelectorAll('.signoff-chk').forEach(cb => cb.checked = flag);
    saveChecklist();
}
function saveNotes() {
    try { localStorage.setItem('q4i_702_notes', document.getElementById('signoff-notes').value); } catch (e) {}
}

/* ---- Init ---- */
(function init() {
    renderPosTiles();
    renderCart();
    renderKds();
    calcBom();
    renderPetty();
    renderProcure();
    try {
        const savedChk = JSON.parse(localStorage.getItem('q4i_702_checklist') || '{}');
        document.querySelectorAll('.signoff-chk').forEach(cb => { if (savedChk[cb.dataset.id]) cb.checked = true; });
        saveChecklist();
        const savedNotes = localStorage.getItem('q4i_702_notes');
        if (savedNotes) document.getElementById('signoff-notes').value = savedNotes;
        const savedVis = JSON.parse(localStorage.getItem('q4i_702_visited') || '[1]');
        savedVis.forEach(v => visited.add(Number(v)));
        document.getElementById('prog-text').textContent = visited.size + ' of ' + TOTAL_STEPS + ' explored';
        document.getElementById('prog-fill').style.width = Math.round((visited.size / TOTAL_STEPS) * 100) + '%';
    } catch (e) {}
})();
</script>
</body>
</html>
