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

function _d702_icon($name, $size = 16, $extra = '') {
    $s = (int) $size;
    $p = [
        'chef_hat' => '<path d="M6 13.87A4 4 0 0 1 7.41 6a5.11 5.11 0 0 1 1.05-1.54 5 5 0 0 1 7.08 0A5.11 5.11 0 0 1 16.59 6 4 4 0 0 1 18 13.87V21H6Z"/><line x1="6" y1="17" x2="18" y2="17"/>',
        'cloche'   => '<path d="M2 17h20"/><path d="M4 17a8 8 0 0 1 16 0"/><circle cx="12" cy="7" r="1.5"/>',
        'flame'    => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        'cocktail' => '<path d="M8 22h8"/><path d="M12 11v11"/><path d="m19 3-7 8-7-8Z"/>',
        'utensils' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        'pot'      => '<path d="M2 12h20"/><path d="M20 12v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8"/><path d="m4 8 16-4"/><path d="m8.86 6.78-.45-1.81a2 2 0 0 1 1.45-2.43l1.94-.48a2 2 0 0 1 2.43 1.46l.45 1.8"/>',
        'cleaver'  => '<path d="m14.5 12.5-8 8a2.119 2.119 0 1 1-3-3l8-8"/><path d="m16 16 6-6"/><path d="m8 8 6-6"/><path d="m9 7 8 8"/><path d="m21 11-8-8"/>',
        'bell'     => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'wallet'   => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'moon'     => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'scooter'  => '<circle cx="18.5" cy="17.5" r="3.5"/><circle cx="5.5" cy="17.5" r="3.5"/><circle cx="15" cy="5" r="1"/><path d="M12 17.5V14l-3-3 4-3 2 3h2"/>',
        'branch'   => '<line x1="6" y1="3" x2="6" y2="15"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'check'    => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'spark'    => '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>',
    ];
    $d = $p[$name] ?? $p['cloche'];
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;' . $extra . '">' . $d . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($brand['name']); ?> — Executive Interactive Demo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --obsidian: #070B14;
            --obsidian-soft: #0B1221;
            --navy: #0F1B33;
            --navy-mid: #162644;
            --gold: #D4AF37;
            --gold-light: #F3D37A;
            --gold-deep: #A67C00;
            --gold-tint: rgba(212, 175, 55, 0.14);
            --blue: #2563EB;
            --blue-bright: #3B82F6;
            --emerald: #10B981;
            --emerald-dark: #059669;
            --emerald-bg: #ECFDF5;
            --amber: #D97706;
            --amber-bg: #FFFBEB;
            --crimson: #E11D48;
            --crimson-bg: #FFF1F2;
            --bg: #F4F6FA;
            --card: #FFFFFF;
            --ink: #0B1221;
            --slate: #475569;
            --muted: #64748B;
            --border: rgba(15, 23, 42, 0.08);
            --border-strong: rgba(15, 23, 42, 0.14);
            --radius: 16px;
            --radius-sm: 10px;
            --shadow: 0 12px 32px -12px rgba(10, 20, 45, 0.09), 0 2px 6px rgba(10, 20, 45, 0.03);
            --shadow-hover: 0 18px 38px -14px rgba(10, 20, 45, 0.16);
            --font-serif: "Playfair Display", Georgia, serif;
            --font-sans: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --font-mono: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: var(--font-sans);
            background:
                radial-gradient(circle at 12% 0%, rgba(212, 175, 55, 0.06), transparent 36%),
                radial-gradient(circle at 92% 8%, rgba(37, 99, 235, 0.05), transparent 32%),
                var(--bg);
            color: var(--ink);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--blue); text-decoration: none; }
        .mono { font-family: var(--font-mono); font-variant-numeric: tabular-nums; }
        .serif { font-family: var(--font-serif); }

        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.55); }
            50% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
        }
        @keyframes pulseUrgent {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.55; }
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ========== STICKY OBSIDIAN HEADER ========== */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background:
                radial-gradient(ellipse at 18% -30%, rgba(212, 175, 55, 0.18), transparent 55%),
                linear-gradient(135deg, var(--obsidian) 0%, var(--navy) 65%, #13223F 100%);
            color: #fff;
            border-bottom: 1px solid rgba(212, 175, 55, 0.42);
            box-shadow: 0 12px 32px rgba(7, 11, 20, 0.36);
            backdrop-filter: blur(12px);
        }
        .topbar-inner {
            max-width: 1500px;
            margin: 0 auto;
            padding: 13px 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: center;
            justify-content: space-between;
        }
        .brand-wrap { display: flex; align-items: center; gap: 14px; }
        .crest {
            width: 48px; height: 48px; border-radius: 14px;
            background: linear-gradient(145deg, #16233E, #080E1B);
            border: 1.5px solid var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.16), inset 0 1px 0 rgba(243, 211, 122, 0.35);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .crest-num { font-family: var(--font-serif); font-size: 17px; font-weight: 700; color: var(--gold-light); line-height: 1; letter-spacing: 0.4px; }
        .crest-sub { font-size: 6.5px; letter-spacing: 1.6px; color: rgba(243, 211, 122, 0.8); font-weight: 700; margin-top: 2px; }
        .brand-title { font-family: var(--font-serif); font-size: 20px; font-weight: 700; margin: 0; letter-spacing: 0.1px; color: #fff; }
        .brand-sub { font-size: 11.5px; color: rgba(226, 232, 240, 0.78); display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 2px; }
        .live-dot {
            display: inline-block; width: 7px; height: 7px; border-radius: 50%;
            background: var(--emerald); animation: pulseGlow 2s infinite; margin-right: 4px;
        }

        /* ========== PILLS & BUTTONS ========== */
        .pill {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 999px;
            font-size: 11px; font-weight: 700; letter-spacing: 0.25px;
            vertical-align: middle; white-space: nowrap;
        }
        .pill-gold { background: linear-gradient(135deg, rgba(212,175,55,0.22), rgba(243,211,122,0.16)); color: var(--gold-light); border: 1px solid rgba(212,175,55,0.45); }
        .pill-gold-solid { background: linear-gradient(135deg, #D4AF37, #B8911E); color: #070B14; }
        .pill-blue { background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; }
        .pill-green { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }
        .pill-amber { background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; }
        .pill-red { background: #FFF1F2; color: #BE123C; border: 1px solid #FECDD3; }
        .pill-slate { background: #F1F5F9; color: #334155; border: 1px solid #E2E8F0; }
        .pill-dark { background: rgba(255,255,255,0.1); color: #E2E8F0; border: 1px solid rgba(255,255,255,0.18); }

        .topbar-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            border: 1px solid var(--border-strong); background: #fff; color: var(--ink);
            padding: 8px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 700;
            font-family: var(--font-sans);
            cursor: pointer; transition: all 0.16s ease;
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px -6px rgba(10, 20, 45, 0.18); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-primary { background: linear-gradient(135deg, #2563EB, #1D4ED8); border-color: #1D4ED8; color: #fff; }
        .btn-navy { background: linear-gradient(135deg, var(--navy), var(--obsidian-soft)); border-color: var(--navy); color: #fff; }
        .btn-gold { background: linear-gradient(135deg, #E5C158, #C99E26); border-color: #B88F1D; color: #070B14; }
        .btn-green { background: linear-gradient(135deg, #10B981, #059669); border-color: #059669; color: #fff; }
        .btn-red { background: linear-gradient(135deg, #F43F5E, #BE123C); border-color: #BE123C; color: #fff; }
        .btn-ghost { background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.22); color: #F8FAFC; }
        .btn-ghost:hover { background: rgba(255,255,255,0.16); }
        .btn-sm { padding: 6px 11px; font-size: 12px; border-radius: 8px; }
        .btn-xs { padding: 3px 8px; font-size: 11px; border-radius: 6px; }

        /* ========== ROLE LENS BAR ========== */
        .lens-strip {
            background: rgba(7, 11, 20, 0.52);
            border-top: 1px solid rgba(255,255,255,0.07);
        }
        .lens-inner {
            max-width: 1500px; margin: 0 auto; padding: 8px 24px;
            display: flex; align-items: center; gap: 8px; overflow-x: auto;
        }
        .lens-label { font-size: 10.5px; text-transform: uppercase; letter-spacing: 1px; color: var(--gold-light); font-weight: 700; white-space: nowrap; margin-right: 4px; }
        .lens-btn {
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.14);
            color: rgba(226,232,240,0.88); padding: 4px 12px; border-radius: 999px;
            font-size: 11.5px; font-weight: 600; font-family: var(--font-sans);
            cursor: pointer; white-space: nowrap; transition: all 0.15s ease;
        }
        .lens-btn:hover { border-color: rgba(212,175,55,0.5); color: #fff; }
        .lens-btn.active { background: linear-gradient(135deg, #F3D37A, #D4AF37); color: #070B14; border-color: #D4AF37; font-weight: 800; }

        /* ========== LAYOUT SHELL ========== */
        .shell {
            max-width: 1500px; margin: 0 auto; padding: 24px;
            display: grid; grid-template-columns: 284px minmax(0, 1fr); gap: 24px;
            align-items: start;
        }
        .sidebar {
            position: sticky; top: 124px;
            background: var(--card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 16px;
            box-shadow: var(--shadow);
        }
        .prog-wrap { margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid var(--border); }
        .prog-head { display: flex; justify-content: space-between; font-size: 12px; font-weight: 800; color: var(--navy); margin-bottom: 8px; }
        .prog-bar { height: 7px; background: #E2E8F0; border-radius: 999px; overflow: hidden; }
        .prog-fill { height: 100%; background: linear-gradient(90deg, var(--gold-deep), var(--gold), var(--emerald)); width: 8%; transition: width 0.3s ease; border-radius: 999px; }

        .nav-list { display: flex; flex-direction: column; gap: 4px; }
        .nav-item {
            width: 100%; text-align: left; background: transparent;
            border: 1px solid transparent; border-radius: 10px;
            padding: 8px 10px; font-size: 12.5px; color: var(--slate);
            font-family: var(--font-sans);
            display: flex; align-items: center; gap: 10px; cursor: pointer;
            transition: all 0.14s ease;
        }
        .nav-item:hover { background: #F8FAFC; border-color: var(--border); color: var(--ink); }
        .nav-item.active {
            background: linear-gradient(135deg, #0B1221, #162644);
            border-color: rgba(212, 175, 55, 0.55);
            color: #fff; font-weight: 700;
            box-shadow: 0 8px 20px -10px rgba(11, 18, 33, 0.5);
        }
        .nav-item.dimmed { opacity: 0.3; }
        .nav-num {
            width: 24px; height: 24px; border-radius: 7px; font-size: 11px; font-weight: 800;
            font-family: var(--font-mono);
            background: #F1F5F9; color: var(--muted); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .nav-item.active .nav-num { background: linear-gradient(135deg, #F3D37A, #D4AF37); color: #070B14; }
        .nav-item.visited .nav-num { background: var(--emerald-bg); color: var(--emerald-dark); }
        .nav-meta { display: flex; flex-direction: column; min-width: 0; }
        .nav-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .nav-slice { font-size: 10px; opacity: 0.68; font-weight: 600; }

        /* ========== MODULE STAGE ========== */
        .stage { min-width: 0; }
        .module-view { display: none; }
        .module-view.active { display: block; animation: fadeUp 0.24s ease; }

        /* Obsidian Executive Hero */
        .hero-banner {
            position: relative; overflow: hidden;
            background:
                radial-gradient(ellipse at 86% 18%, rgba(212, 175, 55, 0.22), transparent 52%),
                radial-gradient(ellipse at 8% 100%, rgba(59, 130, 246, 0.16), transparent 55%),
                linear-gradient(135deg, #070B14 0%, #0F1B33 62%, #18294A 100%);
            color: #fff; border-radius: 20px; padding: 28px 30px; margin-bottom: 20px;
            border: 1px solid rgba(212, 175, 55, 0.35);
            box-shadow: 0 24px 50px -20px rgba(7, 11, 20, 0.45);
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 20px;
        }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 7px;
            font-size: 10.5px; letter-spacing: 1.5px; text-transform: uppercase;
            color: var(--gold-light); font-weight: 800; margin-bottom: 10px;
        }
        .hero-banner h2 {
            font-family: var(--font-serif); font-size: 30px; font-weight: 700;
            margin: 0 0 8px; line-height: 1.15; letter-spacing: -0.2px;
        }
        .hero-banner p { margin: 0; font-size: 13.5px; color: rgba(226, 232, 240, 0.82); max-width: 640px; }
        .hero-stats { display: flex; gap: 12px; flex-wrap: wrap; }
        .glass-stat {
            background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.14);
            backdrop-filter: blur(8px); border-radius: 14px; padding: 13px 16px; min-width: 132px;
        }
        .glass-stat .gs-lbl { font-size: 10px; letter-spacing: 0.9px; text-transform: uppercase; color: rgba(226,232,240,0.7); font-weight: 700; }
        .glass-stat .gs-val { font-family: var(--font-mono); font-size: 19px; font-weight: 700; color: var(--gold-light); margin-top: 3px; }

        .mod-header {
            background: var(--card); border: 1px solid var(--border);
            border-top: 3px solid var(--gold); border-radius: var(--radius);
            padding: 20px 24px; margin-bottom: 18px;
            box-shadow: var(--shadow);
            display: flex; flex-wrap: wrap; justify-content: space-between; gap: 14px; align-items: center;
        }
        .mod-header h2 { font-family: var(--font-serif); margin: 6px 0 4px; font-size: 24px; color: var(--navy); letter-spacing: -0.2px; }
        .mod-header p { margin: 0; font-size: 13.5px; color: var(--muted); max-width: 790px; }
        .mod-head-wrap { display: flex; align-items: flex-start; gap: 14px; }
        .mod-icon-badge {
            width: 46px; height: 46px; border-radius: 13px; flex-shrink: 0;
            background: linear-gradient(145deg, #070B14, #162644);
            border: 1.5px solid var(--gold); color: var(--gold-light);
            display: inline-flex; align-items: center; justify-content: center;
            box-shadow: 0 8px 18px -8px rgba(7, 11, 20, 0.42);
            margin-top: 2px;
        }
        .hero-watermark {
            position: absolute; right: 24px; bottom: -26px; opacity: 0.08;
            color: var(--gold-light); pointer-events: none;
        }
        .kitchen-strip {
            display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px;
        }
        .k-chip {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
            background: rgba(255,255,255,0.07); border: 1px solid rgba(212,175,55,0.28);
            color: rgba(248, 250, 252, 0.9);
        }
        .k-chip svg { color: var(--gold-light); }
        .pos-cat-btn { display: inline-flex; align-items: center; gap: 5px; }
        .table-icon-badge {
            width: 30px; height: 30px; border-radius: 9px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(15, 27, 51, 0.06); color: var(--navy); flex-shrink: 0;
        }
        .vip-tier .table-icon-badge { background: rgba(212, 175, 55, 0.16); color: var(--gold-light); border: 1px solid rgba(212, 175, 55, 0.4); }
        .nav-num { width: 26px; height: 26px; }
        .card h3 > span { display: inline-flex; align-items: center; gap: 7px; }

        .card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 20px; margin-bottom: 18px;
            box-shadow: var(--shadow);
        }
        .card h3 {
            margin: 0 0 12px; font-size: 15.5px; font-weight: 800; color: var(--navy);
            display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;
        }
        .card-sub { margin: -6px 0 14px; font-size: 12.5px; color: var(--muted); }

        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-bottom: 18px; }
        .grid-pos { display: grid; grid-template-columns: minmax(0, 1.48fr) minmax(320px, 1fr); gap: 18px; }

        /* ========== KPI CARDS ========== */
        .kpi {
            position: relative; overflow: hidden;
            background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
            padding: 18px; box-shadow: var(--shadow); transition: transform 0.16s ease, box-shadow 0.16s ease;
        }
        .kpi:hover { transform: translateY(-2px); box-shadow: var(--shadow-hover); }
        .kpi::before {
            content: ""; position: absolute; left: 0; right: 0; top: 0; height: 3px;
            background: linear-gradient(90deg, var(--gold), var(--gold-light));
        }
        .kpi.kpi-green::before { background: linear-gradient(90deg, var(--emerald-dark), #34D399); }
        .kpi.kpi-blue::before { background: linear-gradient(90deg, #1D4ED8, #60A5FA); }
        .kpi.kpi-red::before { background: linear-gradient(90deg, var(--crimson), #FB7185); }
        .kpi-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
        .kpi-icon {
            width: 34px; height: 34px; border-radius: 10px; background: #F8FAFC;
            border: 1px solid var(--border); display: inline-flex; align-items: center; justify-content: center;
            color: var(--navy);
        }
        .kpi-lbl { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: var(--muted); letter-spacing: 0.65px; }
        .kpi-val { font-family: var(--font-mono); font-size: 24px; font-weight: 700; color: var(--navy); margin: 2px 0 4px; letter-spacing: -0.6px; }
        .kpi-val.green { color: var(--emerald-dark); }
        .kpi-val.red { color: var(--crimson); }
        .kpi-val.gold { color: var(--gold-deep); }
        .kpi-note { font-size: 12px; color: var(--muted); }

        /* ========== TABLES ========== */
        .tbl-wrap { overflow-x: auto; border-radius: 10px; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; font-size: 13px; background: #fff; }
        th, td { padding: 11px 13px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: middle; }
        th { background: #F8FAFC; color: #334155; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.55px; font-weight: 800; }
        tbody tr:hover { background: #FAFCFF; }
        tr:last-child td { border-bottom: none; }
        .num { text-align: right; font-family: var(--font-mono); font-variant-numeric: tabular-nums; }

        /* ========== ALERTS ========== */
        .alert-box {
            padding: 13px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 14px;
            border: 1px solid transparent; display: block;
        }
        .alert-warn { background: #FFFBEB; border-color: #FCD34D; color: #92400E; }
        .alert-red { background: #FFF1F2; border-color: #FDA4AF; color: #9F1239; }
        .alert-green { background: #ECFDF5; border-color: #6EE7B7; color: #065F46; }
        .alert-blue { background: #EFF6FF; border-color: #93C5FD; color: #1E3A8A; }

        .form-ctrl {
            width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1;
            border-radius: 10px; font-size: 13.5px; font-family: var(--font-sans);
            background: #fff; color: var(--ink); transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-ctrl:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2); }
        .form-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

        /* ========== DARK OBSIDIAN AI CONSOLE ========== */
        .ai-console {
            background:
                radial-gradient(ellipse at 100% 0%, rgba(212, 175, 55, 0.12), transparent 48%),
                linear-gradient(155deg, #070B14 0%, #0D1629 100%);
            border: 1px solid rgba(212, 175, 55, 0.35);
            color: #F8FAFC;
        }
        .ai-console h3 { color: #fff; }
        .ai-console .card-sub { color: rgba(203, 213, 225, 0.78); }
        .ai-console .form-ctrl {
            background: rgba(255,255,255,0.06); border-color: rgba(255,255,255,0.16); color: #fff;
        }
        .ai-console .form-ctrl::placeholder { color: rgba(148, 163, 184, 0.8); }
        .ai-output {
            margin-top: 14px; padding: 15px 17px; border-radius: 12px;
            background: rgba(15, 27, 51, 0.78); border: 1px solid rgba(212, 175, 55, 0.26);
            white-space: pre-line; font-size: 12.8px; line-height: 1.6;
            font-family: var(--font-mono); color: #E2E8F0;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.04);
        }
        .chip {
            display: inline-block; background: rgba(212, 175, 55, 0.12);
            border: 1px solid rgba(212, 175, 55, 0.38); color: var(--gold-light);
            padding: 6px 11px; border-radius: 999px; font-size: 11.5px; font-weight: 600;
            font-family: var(--font-sans);
            cursor: pointer; margin: 0 6px 7px 0; transition: all 0.15s ease;
        }
        .chip:hover { background: var(--gold); color: #070B14; }

        /* ========== MODERN IPAD POS ========== */
        .pos-cats { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
        .pos-cat-btn {
            padding: 5px 12px; border-radius: 999px; border: 1px solid var(--border-strong);
            background: #F8FAFC; color: var(--slate); font-size: 12px; font-weight: 700;
            cursor: pointer; transition: all 0.14s ease;
        }
        .pos-cat-btn.active { background: var(--navy); border-color: var(--navy); color: var(--gold-light); }
        .pos-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px; }
        .pos-tile {
            border: 1px solid var(--border-strong); border-radius: 13px; padding: 14px;
            background: linear-gradient(180deg, #FFFFFF, #FAFBFD); text-align: left;
            cursor: pointer; transition: all 0.15s ease; font-family: var(--font-sans);
            display: flex; flex-direction: column; justify-content: space-between; min-height: 92px;
        }
        .pos-tile:hover { border-color: var(--gold); transform: translateY(-2px); box-shadow: 0 10px 24px -10px rgba(10, 20, 45, 0.18); }
        .pos-tile-name { font-weight: 800; font-size: 13.5px; color: var(--ink); margin-bottom: 8px; line-height: 1.3; }
        .pos-tile-meta { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
        .pos-price { font-family: var(--font-mono); font-weight: 700; color: var(--navy); font-size: 14.5px; }
        .st-dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; margin-right: 4px; }
        .st-kitchen { background: #3B82F6; }
        .st-grill { background: #F97316; }
        .st-bar { background: #A855F7; }

        /* Dark Obsidian Receipt Panel */
        .receipt-panel {
            background: linear-gradient(160deg, #070B14 0%, #0F1B33 100%);
            border: 1px solid rgba(212, 175, 55, 0.35);
            color: #F8FAFC;
        }
        .receipt-panel h3 { color: #fff; }
        .receipt-panel .form-ctrl { background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.2); color: #fff; }
        .receipt-panel select option { color: #0F172A; background: #fff; }
        .cart-line {
            display: flex; justify-content: space-between; align-items: center;
            padding: 9px 0; border-bottom: 1px dashed rgba(255,255,255,0.14); font-size: 12.8px; gap: 8px;
        }
        .receipt-panel .btn-qty {
            background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.2); color: #fff;
        }
        .sum-row { display: flex; justify-content: space-between; font-size: 13px; padding: 3.5px 0; color: var(--slate); }
        .receipt-panel .sum-row { color: rgba(226, 232, 240, 0.82); font-family: var(--font-mono); font-size: 12.5px; }
        .sum-total { font-size: 17px; font-weight: 800; color: var(--navy); border-top: 2px solid var(--border); margin-top: 8px; padding-top: 9px; font-family: var(--font-mono); }
        .receipt-panel .sum-total { color: var(--gold-light); border-top-color: rgba(212, 175, 55, 0.38); }
        .split-box {
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.14);
            border-radius: 10px; padding: 11px 12px; margin: 13px 0;
        }

        /* ========== ARCHITECTURAL FLOOR MAP ========== */
        .table-card {
            border: 1.5px solid var(--border-strong); border-radius: 15px; padding: 16px;
            background: #fff; cursor: pointer; transition: all 0.16s ease;
            box-shadow: var(--shadow);
        }
        .table-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-hover); }
        .table-card.occupied { border-color: rgba(217, 119, 6, 0.5); background: linear-gradient(180deg, #FFFDF5, #FFFBEB); }
        .table-card.available { border-color: rgba(16, 185, 129, 0.45); background: linear-gradient(180deg, #F8FFFC, #ECFDF5); }
        .table-card.reserved { border-color: rgba(59, 130, 246, 0.45); background: linear-gradient(180deg, #F8FAFF, #EFF6FF); }
        .table-card.vip-tier {
            background: linear-gradient(150deg, #0B1221, #192948); color: #fff;
            border: 1.5px solid var(--gold);
        }
        .table-card.vip-tier .tc-sub { color: rgba(226,232,240,0.72); }
        .table-card.vip-tier .tc-spend { color: var(--gold-light); }
        .meter { height: 7px; background: rgba(148, 163, 184, 0.25); border-radius: 999px; overflow: hidden; margin-top: 6px; }
        .meter > div { height: 100%; background: var(--blue); border-radius: 999px; }

        /* ========== DARK KDS BOARD ========== */
        .kds-board {
            background: #070B14; border-radius: 18px; padding: 18px;
            border: 1px solid rgba(212, 175, 55, 0.28);
            box-shadow: 0 20px 45px -20px rgba(7, 11, 20, 0.55);
        }
        .kds-card {
            background: #101A2F; border: 1px solid rgba(255,255,255,0.08);
            border-top: 4px solid #3B82F6; border-radius: 12px; padding: 15px; color: #F8FAFC;
        }
        .kds-card.queued { border-top-color: #F59E0B; }
        .kds-card.cooking { border-top-color: #3B82F6; }
        .kds-card.ready { border-top-color: #10B981; }
        .kds-card.served { border-top-color: #475569; opacity: 0.55; }
        .kds-urgent { color: #FB7185 !important; animation: pulseUrgent 1.4s infinite; }

        /* ========== BLIND REDACTION ========== */
        .masked {
            background: repeating-linear-gradient(-45deg, #1E293B, #1E293B 6px, #334155 6px, #334155 12px);
            color: #FDE68A; padding: 3px 9px; border-radius: 6px;
            font-size: 10.5px; font-weight: 800; letter-spacing: 0.7px; font-family: var(--font-mono);
        }

        /* ========== YIELD BAR ========== */
        .yield-bar { display: flex; height: 32px; border-radius: 10px; overflow: hidden; font-size: 12px; font-weight: 800; color: #fff; margin: 12px 0; box-shadow: inset 0 1px 2px rgba(0,0,0,0.18); }
        .yield-usable { background: linear-gradient(90deg, #059669, #10B981); display: flex; align-items: center; justify-content: center; }
        .yield-waste { background: linear-gradient(90deg, #E11D48, #F43F5E); display: flex; align-items: center; justify-content: center; }

        /* ========== 6AM BRIEF CARD ========== */
        .brief-card { padding: 0; overflow: hidden; border: 1px solid rgba(212, 175, 55, 0.35); }
        .brief-head {
            background: linear-gradient(135deg, #070B14, #14223D); color: #fff;
            padding: 16px 20px; border-bottom: 2px solid var(--gold);
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;
        }
        .brief-body { padding: 18px 20px; background: linear-gradient(180deg, #FFFFFF, #F8FAFC); }

        /* ========== COD GATE ========== */
        .cod-locked { border: 2px solid #F43F5E; background: linear-gradient(180deg, #FFF1F2, #FFFFFF); }
        .cod-unlocked { border: 2px solid #10B981; background: linear-gradient(180deg, #ECFDF5, #FFFFFF); }

        /* ========== CHECKLIST ========== */
        .chk-item {
            display: flex; gap: 12px; align-items: center; padding: 12px 14px;
            border: 1px solid var(--border-strong); border-radius: 10px; margin-bottom: 8px;
            background: #fff; cursor: pointer; font-size: 13.5px; transition: all 0.14s ease;
        }
        .chk-item:hover { border-color: var(--gold); }
        .chk-item.checked { background: var(--emerald-bg); border-color: #6EE7B7; }
        .chk-item input { width: 18px; height: 18px; cursor: pointer; accent-color: var(--emerald-dark); }

        /* ========== FOOTER TOUR NAV ========== */
        .tour-footer {
            background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
            padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;
            gap: 12px; flex-wrap: wrap; margin-top: 10px; box-shadow: var(--shadow);
        }

        /* ========== MODAL ========== */
        .modal-bg {
            position: fixed; inset: 0; background: rgba(7, 11, 20, 0.7); backdrop-filter: blur(6px);
            display: none; align-items: center; justify-content: center; z-index: 999; padding: 16px;
        }
        .modal-bg.open { display: flex; }
        .modal-card {
            background: #fff; border-radius: 18px; max-width: 450px; width: 100%;
            padding: 24px; border-top: 4px solid var(--crimson);
            box-shadow: 0 30px 70px rgba(7, 11, 20, 0.45);
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 1040px) {
            .shell { grid-template-columns: 1fr; padding: 16px; }
            .sidebar { position: static; }
            .nav-list { flex-direction: row; overflow-x: auto; padding-bottom: 6px; }
            .nav-item { width: auto; flex-shrink: 0; }
            .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-3, .grid-2, .grid-pos { grid-template-columns: 1fr; }
        }
        @media (max-width: 580px) {
            .grid-4, .pos-grid { grid-template-columns: 1fr; }
            .hero-banner { padding: 20px; }
            .hero-banner h2 { font-size: 24px; }
        }

        /* ========== PRINT PDF SUMMARY ========== */
        @media print {
            .topbar, .sidebar, .tour-footer, .no-print { display: none !important; }
            body { background: #fff !important; }
            .shell { display: block; padding: 0; }
            .module-view { display: none !important; }
            #mod-12 { display: block !important; }
            .card, .mod-header { box-shadow: none !important; border-color: #CBD5E1 !important; break-inside: avoid; }
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <div class="brand-wrap">
            <div class="crest">
                <?= _d702_icon('chef_hat', 15, 'color:#F3D37A;margin-bottom:1px;'); ?>
                <span class="crest-num" style="font-size:14px;">702</span>
                <span class="crest-sub">LAGOS</span>
            </div>
            <div>
                <h1 class="brand-title"><?= html_escape($brand['name']); ?></h1>
                <div class="brand-sub">
                    <span><span class="live-dot"></span>Interactive Executive Presentation</span>
                    <span class="pill pill-gold"><?= html_escape($brand['currency']); ?> (<?= html_escape($brand['symbol']); ?>) · Multi-Branch OS</span>
                    <?php if (!empty($brand['is_seeded'])) : ?>
                        <span class="pill pill-green">Live CRM Seeded</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="topbar-actions">
            <a href="<?= html_escape($public_qr_url); ?>" target="_blank" class="btn btn-gold btn-sm">Open Live QR Menu</a>
            <?php if (!empty($is_staff)) : ?>
                <a href="<?= html_escape($live_hub_url); ?>" class="btn btn-ghost btn-sm">CRM Demo Hub</a>
                <a href="<?= html_escape($live_tour_url); ?>" class="btn btn-primary btn-sm">Launch Guided Tour</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="lens-strip">
        <div class="lens-inner">
            <span class="lens-label">Role Lens</span>
            <button type="button" class="lens-btn active" onclick="filterLens('all', this)">All 12 Modules</button>
            <button type="button" class="lens-btn" onclick="filterLens('md', this)">MD / Owner</button>
            <button type="button" class="lens-btn" onclick="filterLens('mgr', this)">Branch Manager</button>
            <button type="button" class="lens-btn" onclick="filterLens('floor', this)">Floor &amp; Kitchen</button>
            <button type="button" class="lens-btn" onclick="filterLens('store', this)">Storekeeper (Blind)</button>
            <button type="button" class="lens-btn" onclick="filterLens('guest', this)">Guest / Diner</button>
        </div>
    </div>
</header>

<div class="shell">
    <!-- Sticky Chapter Sidebar -->
    <aside class="sidebar">
        <div class="prog-wrap">
            <div class="prog-head">
                <span>Walkthrough Progress</span>
                <span class="mono" id="prog-text">1 / 12</span>
            </div>
            <div class="prog-bar"><div class="prog-fill" id="prog-fill"></div></div>
        </div>
        <nav class="nav-list" id="sidebar-nav">
            <?php
            $chapters = [
                1  => ['name' => 'Executive & AI Advisor',   'slice' => '01 · Slice R4',  'roles' => 'all md',                       'icon' => 'spark'],
                2  => ['name' => 'Branches & P&L',           'slice' => '02 · Slice R1',  'roles' => 'all md mgr',                   'icon' => 'branch'],
                3  => ['name' => 'POS & Offline PWA',        'slice' => '03 · Core + R3', 'roles' => 'all mgr floor',                'icon' => 'utensils'],
                4  => ['name' => 'Floor Map & QR Menu',      'slice' => '04 · Core + R4', 'roles' => 'all mgr floor guest',          'icon' => 'cloche'],
                5  => ['name' => 'Multi-Station KDS',        'slice' => '05 · Core',      'roles' => 'all floor',                    'icon' => 'flame'],
                6  => ['name' => 'Menu & Recipe BOM',        'slice' => '06 · Core + R2', 'roles' => 'all md mgr floor',             'icon' => 'pot'],
                7  => ['name' => 'Petty Cash Imprest',       'slice' => '07 · Slice R1',  'roles' => 'all md mgr',                   'icon' => 'wallet'],
                8  => ['name' => 'Strong Room & Yield',      'slice' => '08 · Slice R2',  'roles' => 'all md mgr store',             'icon' => 'cleaver'],
                9  => ['name' => 'Night Audit & Loans',      'slice' => '09 · Slice R1',  'roles' => 'all md mgr',                   'icon' => 'moon'],
                10 => ['name' => 'Clock-In, Fleet & HR',     'slice' => '10 · Slice R3',  'roles' => 'all md mgr floor',             'icon' => 'scooter'],
                11 => ['name' => 'RBAC & Operating Modes',   'slice' => '11 · Core',      'roles' => 'all md mgr store',             'icon' => 'shield'],
                12 => ['name' => '702 Sign-Off Checklist',   'slice' => '12 · Review',    'roles' => 'all md mgr floor store guest', 'icon' => 'check'],
            ];
            foreach ($chapters as $num => $ch) :
            ?>
                <button type="button" class="nav-item <?= $num === 1 ? 'active visited' : ''; ?>"
                        data-step="<?= $num; ?>" data-roles="<?= html_escape($ch['roles']); ?>"
                        onclick="goStep(<?= $num; ?>)">
                    <span class="nav-num"><?= _d702_icon($ch['icon'], 14); ?></span>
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
            <div class="hero-banner">
                <div class="hero-watermark"><?= _d702_icon('cloche', 165); ?></div>
                <div style="position:relative;z-index:1;">
                    <div class="hero-eyebrow"><span class="live-dot"></span><?= _d702_icon('chef_hat', 13); ?> <?= html_escape($brand['location']); ?></div>
                    <h2>Welcome, 702 Hospitality Leadership</h2>
                    <p>Explore every workflow engineered for your multi-branch restaurant, VIP lounge, and central Strong Room — with zero-trust cash controls, blind receiving, offline-ready POS, and an AI Operations Copilot.</p>
                    <div class="kitchen-strip">
                        <span class="k-chip"><?= _d702_icon('chef_hat', 13); ?> Main Kitchen</span>
                        <span class="k-chip"><?= _d702_icon('flame', 13); ?> Grill &amp; Suya Pit</span>
                        <span class="k-chip"><?= _d702_icon('cocktail', 13); ?> VIP Bar &amp; Lounge</span>
                        <span class="k-chip"><?= _d702_icon('cleaver', 13); ?> Strong Room &amp; Yield</span>
                    </div>
                    <div class="form-row" style="margin-top:16px;">
                        <button type="button" class="btn btn-gold btn-sm" onclick="goStep(3)">Try Live POS Sandbox →</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="goStep(8)">Test Blind Storekeeper Mode</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="goStep(12)">Sign-Off Checklist</button>
                    </div>
                </div>
                <div class="hero-stats">
                    <div class="glass-stat"><div class="gs-lbl">Modules Ready</div><div class="gs-val">12 / 12</div></div>
                    <div class="glass-stat"><div class="gs-lbl">Branches Modeled</div><div class="gs-val">Hub + 2</div></div>
                    <div class="glass-stat"><div class="gs-lbl">Net Margin MTD</div><div class="gs-val"><?= html_escape($kpis['profit_margin_pct']); ?>%</div></div>
                </div>
            </div>

            <div class="grid-4">
                <div class="kpi">
                    <div class="kpi-top">
                        <span class="kpi-lbl">Group MTD Net Sales</span>
                        <span class="kpi-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
                    </div>
                    <div class="kpi-val"><?= _d702_n($kpis['mtd_net_sales']); ?></div>
                    <div class="kpi-note">Lekki ₦8.62M · VI ₦9.83M</div>
                </div>
                <div class="kpi kpi-green">
                    <div class="kpi-top">
                        <span class="kpi-lbl">Operating Profit</span>
                        <span class="kpi-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></span>
                    </div>
                    <div class="kpi-val green"><?= _d702_n($kpis['operating_profit']); ?></div>
                    <div class="kpi-note"><?= html_escape($kpis['profit_margin_pct']); ?>% net after COGS &amp; petty</div>
                </div>
                <div class="kpi kpi-blue">
                    <div class="kpi-top">
                        <span class="kpi-lbl">Imprest Float On Hand</span>
                        <span class="kpi-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span>
                    </div>
                    <div class="kpi-val"><?= _d702_n($kpis['imprest_on_hand']); ?></div>
                    <div class="kpi-note">Across Hub + 2 outlets</div>
                </div>
                <div class="kpi kpi-red">
                    <div class="kpi-top">
                        <span class="kpi-lbl">Active Debt (30d Due)</span>
                        <span class="kpi-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#E11D48" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
                    </div>
                    <div class="kpi-val gold"><?= _d702_n($kpis['active_debt']); ?></div>
                    <div class="kpi-note">Next 30d: <?= _d702_n($kpis['next_30d_due']); ?></div>
                </div>
            </div>

            <div class="grid-2">
                <div class="card ai-console">
                    <h3>
                        <span><span class="live-dot"></span>702 AI Operations Copilot</span>
                        <span class="pill pill-gold">BYOK · Managed Credits</span>
                    </h3>
                    <p class="card-sub">Select a briefing prompt or ask your own question (diesel, yield, loans, feedback) to inspect live executive intelligence.</p>
                    <div>
                        <?php foreach ($aiScenarios as $idx => $sc) : ?>
                            <button type="button" class="chip" onclick="runAiPrompt(<?= $idx; ?>)"><?= html_escape($sc['prompt']); ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-row" style="margin-top:8px;">
                        <input type="text" id="ai-input" class="form-ctrl" style="flex:1;" placeholder="Ask about diesel anomaly, beef yield, profit, or rider COD...">
                        <button type="button" class="btn btn-gold" onclick="runCustomAi()">Ask Copilot</button>
                    </div>
                    <div class="ai-output" id="ai-output"><?= html_escape($aiScenarios[0]['answer']); ?></div>
                </div>

                <div class="card">
                    <h3>
                        <span>Waiter Sales &amp; Satisfaction Leaderboard</span>
                        <span class="pill pill-green">Avg <?= html_escape($kpis['avg_guest_rating']); ?> ★</span>
                    </h3>
                    <div class="tbl-wrap">
                        <table>
                            <thead><tr><th>Staff / Outlet</th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Rating</th></tr></thead>
                            <tbody>
                                <?php foreach ($leaderboard as $lb) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($lb['name']); ?></strong></td>
                                        <td class="num"><?= (int) $lb['orders']; ?></td>
                                        <td class="num"><?= _d702_n($lb['sales']); ?></td>
                                        <td class="num"><span class="pill <?= $lb['avg_rating'] >= 4.5 ? 'pill-green' : 'pill-amber'; ?>"><?= number_format($lb['avg_rating'], 1); ?> ★</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <h3 style="margin-top:20px;"><span>NRS E-Invoicing Compliance (Nigeria)</span><span class="pill pill-blue">Fiscal Ready</span></h3>
                    <div class="grid-2" style="margin-bottom:0;">
                        <div style="background:#F8FAFC;border:1px solid var(--border-strong);border-radius:12px;padding:13px;">
                            <div class="kpi-lbl">B2C Retail Summary</div>
                            <div class="mono" style="font-size:19px;font-weight:700;color:var(--navy);margin:3px 0;"><?= _d702_n($nrs['b2c_retail_total']); ?></div>
                            <div class="kpi-note"><?= (int) $nrs['b2c_count']; ?> consolidated daily tickets</div>
                        </div>
                        <div style="background:linear-gradient(135deg,#0B1221,#162644);border:1px solid rgba(212,175,55,0.4);border-radius:12px;padding:13px;color:#fff;">
                            <div class="kpi-lbl" style="color:var(--gold-light);">B2B ≥ ₦50k IRN Ready</div>
                            <div class="mono" style="font-size:19px;font-weight:700;color:#fff;margin:3px 0;"><?= _d702_n($nrs['b2b_invoice_total']); ?></div>
                            <div class="kpi-note" style="color:rgba(226,232,240,0.72);"><?= (int) $nrs['b2b_count']; ?> corporate invoices queued</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3><span>Guest QR Feedback &amp; Automatic ≤3-Star Recovery Loop</span><span class="pill pill-red">1 Active Escalation</span></h3>
                <p class="card-sub">Every low rating (≤3.0★) automatically opens an urgent complaint case and issues a personalized recovery coupon.</p>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Order / Branch</th><th>Ratings (F/S/A)</th><th>Guest Comment</th><th>Recovery Coupon</th><th>Status / Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($feedback as $fb) : ?>
                                <tr>
                                    <td><strong><?= html_escape($fb['order_no']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($fb['branch']); ?></small></td>
                                    <td class="mono"><?= (int) $fb['food']; ?>/<?= (int) $fb['service']; ?>/<?= (int) $fb['ambience']; ?> (<strong><?= number_format($fb['avg'], 2); ?>★</strong>)</td>
                                    <td><?= html_escape($fb['comment']); ?></td>
                                    <td><?= $fb['coupon'] ? '<span class="pill pill-amber mono">' . html_escape($fb['coupon']) . '</span>' : '<span style="color:var(--muted);">—</span>'; ?></td>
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
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('branch', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 02 · Slice R1</span>
                        <h2>Unlimited Multi-Branch Cost Centers &amp; Comparative P&amp;L</h2>
                        <p>Scale seamlessly beyond 2 outlets — add Strong Room hubs, lounges, or cloud kitchens dynamically. Every outlet tracks its own P&amp;L, consumption tax, imprest wallet, GPS geofence, and approved Wi-Fi IP.</p>
                    </div>
                </div>
            </div>

            <div class="grid-3">
                <?php foreach ($branches as $br) : ?>
                    <div class="card" style="margin-bottom:0;border-top:4px solid <?= $br['is_hub'] ? 'var(--gold)' : 'var(--blue)'; ?>;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <span class="pill <?= $br['is_hub'] ? 'pill-amber' : 'pill-blue'; ?>"><?= $br['is_hub'] ? 'CENTRAL HUB' : 'OPERATING OUTLET'; ?></span>
                            <code class="mono" style="font-size:11px;color:var(--muted);"><?= html_escape($br['code']); ?></code>
                        </div>
                        <h3 style="margin-bottom:4px;font-family:var(--font-serif);font-size:18px;"><?= html_escape($br['name']); ?></h3>
                        <p class="card-sub" style="margin-bottom:12px;"><?= html_escape($br['address']); ?></p>
                        <div class="sum-row"><span>MTD Net Sales</span><strong class="mono"><?= _d702_n($br['net_sales']); ?></strong></div>
                        <div class="sum-row"><span>Recipe COGS</span><span class="mono"><?= _d702_n($br['cogs']); ?></span></div>
                        <div class="sum-row"><span>Petty Expenses</span><span class="mono"><?= _d702_n($br['petty_expenses']); ?></span></div>
                        <div class="sum-row"><span>Consumption Tax (<?= $br['consumption_tax_pct']; ?>%)</span><span class="mono"><?= _d702_n($br['consumption_tax']); ?></span></div>
                        <div class="sum-row sum-total">
                            <span>Net Profit</span>
                            <span style="color:<?= $br['net_profit'] >= 0 ? 'var(--emerald-dark)' : 'var(--crimson)'; ?>;"><?= _d702_n($br['net_profit']); ?></span>
                        </div>
                        <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);font-size:12px;color:var(--muted);">
                            <div><strong>Imprest Wallet:</strong> <span class="mono"><?= _d702_n($br['imprest_balance']); ?> / <?= _d702_n($br['float_limit']); ?></span></div>
                            <div><strong>Anti-Buddy Guard:</strong> Wi-Fi <code class="mono"><?= html_escape($br['wifi_ip']); ?></code> · GPS <?= (int) $br['geofence_m']; ?>m</div>
                            <div style="margin-top:5px;"><?= html_escape($br['role_note']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <h3><span>Side-by-Side Branch Comparison Matrix</span></h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Branch</th><th class="num">Net Sales</th><th class="num">COGS</th><th class="num">Petty Spend</th><th class="num">Cons. Tax</th><th class="num">Net Profit</th><th class="num">Margin</th></tr></thead>
                        <tbody>
                            <?php foreach ($branches as $br) : ?>
                                <tr>
                                    <td><strong><?= html_escape($br['name']); ?></strong></td>
                                    <td class="num"><?= _d702_n($br['net_sales']); ?></td>
                                    <td class="num"><?= _d702_n($br['cogs']); ?></td>
                                    <td class="num"><?= _d702_n($br['petty_expenses']); ?></td>
                                    <td class="num"><?= _d702_n($br['consumption_tax']); ?></td>
                                    <td class="num" style="font-weight:800;color:<?= $br['net_profit'] >= 0 ? 'var(--emerald-dark)' : 'var(--crimson)'; ?>;"><?= _d702_n($br['net_profit']); ?></td>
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
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('utensils', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 03 · Core + Slice R3</span>
                        <h2>Touchscreen POS Terminal, Split Bill, Void PIN &amp; Offline PWA</h2>
                        <p>Tap 702 dishes to build a live ticket, switch channels, split the bill 2–4 ways, test Manager Void PIN (<code class="mono">1234</code>), or drop the internet to watch Offline PWA queueing &amp; auto-sync.</p>
                    </div>
                </div>
                <div class="form-row">
                    <span id="pwa-badge" class="pill pill-green"><span class="live-dot"></span>POS ONLINE (PWA)</span>
                    <button type="button" class="btn btn-sm btn-navy" id="pwa-toggle-btn" onclick="toggleOfflinePwa()">Simulate Internet Drop</button>
                </div>
            </div>

            <div id="pwa-queue-bar" class="alert-box alert-warn" style="display:none;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <span><strong>Offline PWA Queue Active:</strong> <span class="mono" id="pwa-queue-count">0</span> order(s) safely saved on device storage awaiting network reconnect.</span>
                <button type="button" class="btn btn-green btn-sm" onclick="reconnectAndSyncPwa()">Reconnect &amp; Auto-Sync Queue</button>
            </div>

            <div class="grid-pos">
                <div class="card">
                    <h3><span>702 Menu Catalog</span><span class="pill pill-amber">NGN (₦) · Touch Ready</span></h3>
                    <div class="pos-cats" id="pos-cats">
                        <button type="button" class="pos-cat-btn active" onclick="filterPosCat('all', this)"><?= _d702_icon('utensils', 13); ?> All Items</button>
                        <button type="button" class="pos-cat-btn" onclick="filterPosCat('Signature Mains', this)"><?= _d702_icon('chef_hat', 13); ?> Signature Mains</button>
                        <button type="button" class="pos-cat-btn" onclick="filterPosCat('Grill & Suya', this)"><?= _d702_icon('flame', 13); ?> Grill &amp; Suya</button>
                        <button type="button" class="pos-cat-btn" onclick="filterPosCat('VIP Bar', this)"><?= _d702_icon('cocktail', 13); ?> VIP Bar</button>
                        <button type="button" class="pos-cat-btn" onclick="filterPosCat('Starters', this)"><?= _d702_icon('cloche', 13); ?> Starters</button>
                    </div>
                    <div class="pos-grid" id="pos-tiles"></div>
                </div>

                <div class="card receipt-panel">
                    <h3>
                        <span>Active Guest Ticket</span>
                        <select id="pos-channel" class="form-ctrl" style="width:auto;padding:4px 9px;font-size:11.5px;" onchange="renderCart()">
                            <option value="dine_in">Dine-In (5% Svc)</option>
                            <option value="vip_tab">VIP Tab (10% Svc)</option>
                            <option value="counter">Counter (0% Svc)</option>
                            <option value="delivery">Delivery COD (0% Svc)</option>
                        </select>
                    </h3>
                    <div id="pos-cart-lines" style="min-height:120px;">
                        <p style="color:rgba(203,213,225,0.65);font-size:13px;text-align:center;padding:28px 0;">Tap any dish on the left to build a live ticket.</p>
                    </div>
                    <div style="margin-top:12px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.14);">
                        <div class="sum-row"><span>Subtotal</span><span id="sum-sub">₦0</span></div>
                        <div class="sum-row"><span>Service Charge (<span id="sum-svc-pct">5</span>%)</span><span id="sum-svc">₦0</span></div>
                        <div class="sum-row"><span>VAT (7.5%)</span><span id="sum-vat">₦0</span></div>
                        <div class="sum-row"><span>Lagos Cons. Tax (5%)</span><span id="sum-cons">₦0</span></div>
                        <div class="sum-row sum-total"><span>Total Due</span><span id="sum-total">₦0</span></div>
                    </div>

                    <div class="split-box">
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;">
                            <label><strong>Split Bill Calculator</strong></label>
                            <select id="split-ways" class="form-ctrl" style="width:auto;padding:3px 8px;font-size:11.5px;" onchange="renderCart()">
                                <option value="1">Full Bill (1 Payer)</option>
                                <option value="2">Split 2 Ways</option>
                                <option value="3">Split 3 Ways</option>
                                <option value="4">Split 4 Ways</option>
                            </select>
                        </div>
                        <div class="mono" id="split-result" style="font-size:13px;font-weight:700;color:var(--gold-light);margin-top:6px;">Full amount: ₦0</div>
                    </div>

                    <div class="form-row">
                        <button type="button" class="btn btn-gold" style="flex:1;" onclick="submitPosOrder()">Fire Order &amp; Settle</button>
                        <button type="button" class="btn btn-red btn-sm" onclick="openVoidModal()">Void (PIN)</button>
                    </div>
                    <div id="pos-feedback" style="margin-top:10px;"></div>
                </div>
            </div>
        </section>

        <!-- ================= MODULE 4: FLOOR MAP & QR ================= -->
        <section class="module-view" id="mod-4">
            <div class="mod-header">
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('cloche', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 04 · Core + Slice R4</span>
                        <h2>Architectural Floor Map, VIP Min-Spend &amp; Public QR Menu</h2>
                        <p>Monitor live occupied tables, open tabs, and VIP Cabana minimum-spend progress in real time. Guests scan the table QR code directly with zero app download.</p>
                    </div>
                </div>
                <a href="<?= html_escape($public_qr_url); ?>" target="_blank" class="btn btn-gold">Open Live /dine QR Menu →</a>
            </div>

            <div class="card">
                <h3>
                    <span>Configurable QR Ordering Mode</span>
                    <div class="form-row">
                        <button type="button" class="btn btn-sm btn-navy qr-mode-btn" onclick="setQrMode('view_only', this)">View-Only Menu</button>
                        <button type="button" class="btn btn-sm qr-mode-btn" onclick="setQrMode('pay_later', this)">Self-Order (Pay Later)</button>
                        <button type="button" class="btn btn-sm qr-mode-btn" onclick="setQrMode('pay_first', this)">Pay Before Kitchen</button>
                    </div>
                </h3>
                <div class="alert-box alert-blue" id="qr-mode-desc" style="margin-bottom:0;">
                    <strong>Active QR Mode — View-Only:</strong> Guests browse luxury menu photos, dietary tags &amp; prices on their phone; waiters punch orders into the POS.
                </div>
            </div>

            <div class="grid-3">
                <?php foreach ($tables as $t) :
                    $isVip = stripos($t['zone'], 'VIP') !== false;
                    $pct   = $t['min_spend'] > 0 ? min(100, round(($t['current_spend'] / $t['min_spend']) * 100)) : 0;
                ?>
                    <div class="table-card <?= html_escape($t['status']); ?> <?= $isVip ? 'vip-tier' : ''; ?>"
                         onclick="selectDemoTable('<?= html_escape($t['code']); ?>', '<?= html_escape($t['name']); ?>', '<?= html_escape($t['status']); ?>', <?= (int) $t['current_spend']; ?>, '<?= html_escape($t['order_no'] ?: ''); ?>', '<?= html_escape($t['token']); ?>')">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span class="table-icon-badge"><?= _d702_icon($isVip ? 'cocktail' : 'utensils', 15); ?></span>
                                <strong class="mono"><?= html_escape($t['code']); ?></strong>
                            </div>
                            <span class="pill <?= $isVip ? 'pill-gold' : ($t['status'] === 'occupied' ? 'pill-amber' : ($t['status'] === 'available' ? 'pill-green' : 'pill-blue')); ?>"><?= strtoupper(html_escape($t['status'])); ?></span>
                        </div>
                        <div class="serif" style="font-size:18px;font-weight:700;margin:6px 0 2px;"><?= html_escape($t['name']); ?></div>
                        <div class="tc-sub" style="font-size:12px;color:var(--muted);"><?= html_escape($t['zone']); ?> · <?= (int) $t['seats']; ?> seats</div>
                        <?php if ($t['current_spend'] > 0) : ?>
                            <div class="tc-spend mono" style="margin-top:10px;font-size:14px;font-weight:700;">Running Tab: <?= _d702_n($t['current_spend']); ?></div>
                        <?php endif; ?>
                        <?php if ($t['min_spend'] > 0) : ?>
                            <div class="tc-sub" style="font-size:11px;margin-top:5px;">VIP Min Spend: <?= _d702_n($t['min_spend']); ?> (<?= $pct; ?>%)</div>
                            <div class="meter"><div style="width:<?= $pct; ?>%;background:<?= $pct >= 100 ? '#10B981' : '#D4AF37'; ?>;"></div></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card" id="table-detail-card">
                <h3><span>Selected Table Preview</span></h3>
                <p style="margin:0;font-size:13.5px;color:var(--muted);">Click any dining table or VIP Cabana above to inspect its QR token, live tab summary, and diner menu link.</p>
            </div>
        </section>

        <!-- ================= MODULE 5: MULTI-STATION KDS ================= -->
        <section class="module-view" id="mod-5">
            <div class="mod-header">
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('flame', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 05 · Core</span>
                        <h2>Multi-Station Kitchen Display System (KDS)</h2>
                        <p>High-contrast wall-tablet display splitting orders automatically across Main Kitchen, Grill &amp; Suya, and VIP Bar stations. Click any button to advance ticket statuses.</p>
                    </div>
                </div>
                <div class="form-row">
                    <button type="button" class="btn btn-sm btn-navy kds-filt" onclick="filterKds('all', this)">All Stations</button>
                    <button type="button" class="btn btn-sm kds-filt" onclick="filterKds('kitchen', this)">Kitchen</button>
                    <button type="button" class="btn btn-sm kds-filt" onclick="filterKds('grill', this)">Grill &amp; Suya</button>
                    <button type="button" class="btn btn-sm kds-filt" onclick="filterKds('bar', this)">VIP Bar</button>
                </div>
            </div>
            <div class="kds-board">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:8px;color:#fff;">
                    <div style="font-size:12px;font-weight:700;letter-spacing:0.8px;color:var(--gold-light);display:inline-flex;align-items:center;gap:6px;"><span class="live-dot"></span><?= _d702_icon('bell', 14); ?> <?= _d702_icon('flame', 14); ?> LIVE STATION MONITOR — 702 KITCHEN &amp; LOUNGE</div>
                    <span class="pill pill-dark mono">AUTO-REFRESH: 12s</span>
                </div>
                <div class="grid-3" id="kds-grid" style="margin-bottom:0;"></div>
            </div>
        </section>

        <!-- ================= MODULE 6: MENU & MULTI-UOM BOM ================= -->
        <section class="module-view" id="mod-6">
            <div class="mod-header">
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('pot', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 06 · Core + Slice R2</span>
                        <h2>Menu Engineering &amp; Multi-UOM Bulk-to-Grams BOM Calculator</h2>
                        <p>True landed gross margins across all 8 signature 702 dishes, plus an interactive recipe converter turning bulk 50kg bags &amp; 25L kegs into exact per-portion gram deductions.</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3><span><?= _d702_icon('pot', 17, 'color:#B88F1D;'); ?> Interactive Bulk-to-Recipe Cost &amp; Deduction Calculator</span><span class="pill pill-green">Zero Rounding Drift</span></h3>
                <div class="grid-3" style="margin-bottom:12px;">
                    <div>
                        <label style="font-size:11.5px;font-weight:800;text-transform:uppercase;color:var(--muted);">Ingredient Bulk Rule</label>
                        <select id="bom-uom" class="form-ctrl" onchange="calcBom()" style="margin-top:4px;">
                            <?php foreach ($uomRules as $idx => $u) : ?>
                                <option value="<?= $idx; ?>"><?= html_escape($u['ingredient']); ?> (1 <?= html_escape($u['buy_unit']); ?> = <?= number_format($u['factor']); ?> <?= html_escape($u['recipe_unit']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:11.5px;font-weight:800;text-transform:uppercase;color:var(--muted);">Portion Qty (Grams / ml)</label>
                        <input type="number" id="bom-qty" class="form-ctrl mono" value="250" min="10" step="10" oninput="calcBom()" style="margin-top:4px;">
                    </div>
                    <div>
                        <label style="font-size:11.5px;font-weight:800;text-transform:uppercase;color:var(--muted);">Portions Sold in Shift</label>
                        <input type="number" id="bom-portions" class="form-ctrl mono" value="40" min="1" step="1" oninput="calcBom()" style="margin-top:4px;">
                    </div>
                </div>
                <div class="alert-box alert-green mono" id="bom-output" style="margin-bottom:0;font-size:12.5px;"></div>
            </div>

            <div class="card">
                <h3><span>702 Signature Menu &amp; Gross Margin Matrix</span></h3>
                <div class="tbl-wrap">
                    <table>
                        <thead><tr><th>Dish</th><th>Station</th><th class="num">Sell Price</th><th class="num">Recipe Cost</th><th class="num">Gross Margin</th><th class="num">Portions Left</th></tr></thead>
                        <tbody>
                            <?php foreach ($menu as $m) :
                                $margin = $m['price'] > 0 ? round((($m['price'] - $m['cost']) / $m['price']) * 100, 1) : 0;
                                $isLow  = $m['stock'] <= $m['low'];
                            ?>
                                <tr>
                                    <td><strong><?= html_escape($m['name']); ?></strong><br><small class="mono" style="color:var(--muted);"><?= html_escape($m['sku']); ?> · <?= html_escape($m['category']); ?></small></td>
                                    <td><span class="pill pill-slate"><span class="st-dot st-<?= html_escape($m['station']); ?>"></span><?= strtoupper(html_escape($m['station'])); ?></span></td>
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
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('wallet', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 07 · Slice R1</span>
                        <h2>Zero-Trust Petty Cash Imprest Control</h2>
                        <p>Eliminates silent cash leakage with per-branch ₦200k imprest float wallets, 3-tier approvals, open-voucher requester locks, mandatory receipt retirement, and cross-branch diesel price anomaly alerts.</p>
                    </div>
                </div>
            </div>

            <div class="grid-3">
                <div class="kpi kpi-green"><div class="kpi-lbl">Tier 1 · Branch Manager</div><div class="kpi-val">≤ ₦10,000</div><div class="kpi-note">Daily urgent kitchen/cleaning spend</div></div>
                <div class="kpi kpi-blue"><div class="kpi-lbl">Tier 2 · Operations Head</div><div class="kpi-val">≤ ₦100,000</div><div class="kpi-note">Diesel, gas &amp; supplier runs</div></div>
                <div class="kpi"><div class="kpi-lbl">Tier 3 · MD / Owner</div><div class="kpi-val gold">&gt; ₦100,000</div><div class="kpi-note">Capex, equipment &amp; major repairs</div></div>
            </div>

            <div class="alert-box alert-red">
                <strong>LIVE CROSS-BRANCH PRICE ANOMALY DETECTED (PC-702-002):</strong>
                Lekki Flagship requested 20L Diesel at <strong class="mono">₦1,450/L</strong> — that is <strong>+22.9% higher</strong> than Victoria Island Lounge’s settled benchmark of <strong class="mono">₦1,180/L</strong> (<span class="mono">+₦5,400</span> excess on a single fill).
            </div>

            <div class="card">
                <h3><span>Live Requisition Lifecycle (Click “Advance Stage” to Simulate)</span></h3>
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
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('cleaver', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 08 · Slice R2</span>
                        <h2>Central Strong Room, Blind-Count Receiving &amp; Butcher Yield</h2>
                        <p>Switch between <strong>MD / Owner View</strong> and <strong>Storekeeper (Blind) View</strong> to watch ordered quantities &amp; unit costs become redacted so staff must count physically.</p>
                    </div>
                </div>
                <div class="form-row">
                    <button type="button" class="btn btn-sm btn-navy" id="blind-off-btn" onclick="setBlindMode(false)">MD / Owner View</button>
                    <button type="button" class="btn btn-sm" id="blind-on-btn" onclick="setBlindMode(true)">Storekeeper (Blind) View</button>
                </div>
            </div>

            <div id="blind-mode-banner" class="alert-box alert-red" style="display:none;">
                <strong>BLIND RECEIVING ENFORCED:</strong> Ordered quantities and vendor unit costs are completely redacted from the Storekeeper screen — staff must enter physical scale counts honestly.
            </div>

            <div class="alert-box alert-warn">
                <strong>FEFO EXPIRY ALERT (Next 7 Days):</strong>
                Batch <code class="mono">BAT-702-BEEF-01</code> (Prime Beef — 18.5 kg usable after trim) expires in <strong>4 days</strong>. System prioritizes it first for weekend Suya &amp; Asun prep.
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
                    <h3><span><?= _d702_icon('cleaver', 17, 'color:#B88F1D;'); ?> Kitchen Butcher Yield &amp; Shrinkage</span><span class="pill pill-green">74.0% Usable</span></h3>
                    <p class="card-sub">Tracks trimming loss automatically (<code class="mono">BAT-702-BEEF-01</code>) so leadership sees true landed cost per usable kg.</p>
                    <div class="yield-bar">
                        <div class="yield-usable" style="width:74%;">18.5 kg Usable (74%)</div>
                        <div class="yield-waste" style="width:26%;">6.5 kg Waste</div>
                    </div>
                    <div class="sum-row"><span>Raw Weight Purchased</span><strong class="mono">25.0 kg (₦112,500)</strong></div>
                    <div class="sum-row"><span>Effective Cost per Raw kg</span><span class="mono">₦4,500 / kg</span></div>
                    <div class="sum-row sum-total"><span>True Cost per Usable kg</span><span style="color:var(--gold-deep);">₦6,081 / kg</span></div>
                </div>

                <div class="card">
                    <h3><span>Inter-Branch Waybills &amp; Kitchen WIP</span></h3>
                    <div class="tbl-wrap">
                        <table>
                            <thead><tr><th>Waybill</th><th>Route</th><th>Items</th><th class="num">Value</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($waybills as $wb) : ?>
                                    <tr>
                                        <td><strong class="mono"><?= html_escape($wb['waybill_no']); ?></strong></td>
                                        <td><?= html_escape($wb['from']); ?> → <?= html_escape($wb['to']); ?></td>
                                        <td><?= html_escape($wb['item']); ?></td>
                                        <td class="num"><?= _d702_n($wb['value']); ?></td>
                                        <td><span class="pill <?= $wb['status'] === 'received' ? 'pill-green' : 'pill-amber'; ?>"><?= strtoupper(str_replace('_', ' ', html_escape($wb['status']))); ?></span></td>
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
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('moon', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 09 · Slice R1</span>
                        <h2>Blind Night Audit (“Cash-Up”), Shortage IOU, Morning Brief &amp; Loans</h2>
                        <p>One-click shift close reconciles physical cash &amp; POS slips, posts balanced IFRS journals, auto-converts shortages to cashier payroll IOUs, and dispatches the 6:00 AM MD Morning Brief.</p>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <?php foreach ($audits as $na) : ?>
                    <div class="card" style="margin-bottom:0;border-top:4px solid <?= $na['variance'] < 0 ? 'var(--crimson)' : 'var(--emerald)'; ?>;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <strong class="serif" style="font-size:17px;"><?= html_escape($na['branch']); ?></strong>
                            <span class="pill <?= $na['variance'] < 0 ? 'pill-red' : 'pill-green'; ?>"><?= $na['variance'] < 0 ? 'SHORTAGE: ' . _d702_n($na['variance']) : 'BALANCED (₦0)'; ?></span>
                        </div>
                        <div style="font-size:12px;color:var(--muted);margin:4px 0 12px;">Audit Date: <span class="mono"><?= html_escape($na['date']); ?></span> · Cashier: <?= html_escape($na['cashier']); ?></div>
                        <div class="sum-row"><span>Expected Cash</span><span class="mono"><?= _d702_n($na['expected_cash']); ?></span></div>
                        <div class="sum-row"><span>Counted Cash</span><strong class="mono"><?= _d702_n($na['counted_cash']); ?></strong></div>
                        <div class="sum-row"><span>POS &amp; Transfers</span><span class="mono"><?= _d702_n($na['counted_pos']); ?> / <?= _d702_n($na['expected_pos']); ?></span></div>
                        <div class="sum-row sum-total"><span>GL Journal Ref</span><span style="color:var(--blue);"><?= html_escape($na['gl_ref']); ?></span></div>
                        <div style="font-size:12px;margin-top:8px;color:<?= $na['variance'] < 0 ? 'var(--crimson)' : 'var(--emerald-dark)'; ?>;"><strong>Staff IOU:</strong> <?= html_escape($na['iou_status']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="grid-2">
                <div class="card brief-card">
                    <div class="brief-head">
                        <div>
                            <div style="font-size:10px;letter-spacing:1.3px;text-transform:uppercase;color:var(--gold-light);font-weight:800;">06:00 WAT · AUTO-DELIVERED TO MD</div>
                            <div class="serif" style="font-size:17px;font-weight:700;margin-top:2px;"><?= html_escape($brief['subject']); ?></div>
                        </div>
                        <span class="pill pill-gold">Daily Digest</span>
                    </div>
                    <div class="brief-body">
                        <div class="sum-row"><span>Yesterday Group Sales</span><strong class="mono" style="font-size:16px;color:var(--navy);"><?= _d702_n($brief['sales']); ?></strong></div>
                        <div style="font-size:12.5px;margin:8px 0;color:#334155;"><strong>Cash-Up:</strong> <?= html_escape($brief['cash_up']); ?></div>
                        <ul style="margin:10px 0 0;padding-left:18px;font-size:12.5px;color:#334155;">
                            <?php foreach ($brief['alerts'] as $al) : ?>
                                <li style="margin-bottom:5px;"><?= html_escape($al); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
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
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('scooter', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 10 · Slice R3</span>
                        <h2>Anti-Buddy Clock-In, Fleet COD Gate &amp; HR 3-Strike Discipline</h2>
                        <p>Camera selfie + GPS geofence + branch Wi-Fi verification stops buddy-punching. Test the live <strong>Rider Clock-Out COD Gate</strong> below — Ibrahim is blocked until ₦48,500 is remitted.</p>
                    </div>
                </div>
            </div>

            <div class="card cod-locked" id="cod-gate-card">
                <h3>
                    <span>Interactive Rider Clock-Out COD Gate Simulator</span>
                    <span id="cod-gate-pill" class="pill pill-red">LOCKED — ₦48,500 UNREMITTED</span>
                </h3>
                <p class="card-sub" style="color:#475569;">Dispatch Rider: <strong>Ibrahim S. (702-BIKE-01)</strong> · Active Order: <code class="mono">ORD-702-1005</code> (Seyi Balogun)</p>
                <div class="form-row">
                    <button type="button" class="btn btn-red" onclick="attemptRiderClockOut()">Attempt Shift Clock-Out</button>
                    <button type="button" class="btn btn-green" id="settle-cod-btn" onclick="settleDemoCod()">Settle ₦48,500 COD Remittance</button>
                </div>
                <div id="cod-gate-msg" style="margin-top:12px;"></div>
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
                                        <td><small><?= html_escape($cl['gps']); ?><br>IP: <code class="mono"><?= html_escape($cl['ip']); ?></code></small></td>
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
                                        <td><strong class="mono"><?= html_escape($v['code']); ?></strong><br><small style="color:var(--muted);"><?= html_escape($v['type']); ?></small></td>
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
                                    <td><span class="pill <?= $st['type'] === 'Warning' ? 'pill-red' : 'pill-amber'; ?>"><?= html_escape($st['type']); ?></span></td>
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
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('shield', 21); ?></span>
                    <div>
                        <span class="pill pill-blue">Module 11 · Core</span>
                        <h2>5-Role RBAC Permissions &amp; 3 One-Click Operating Modes</h2>
                        <p>Strict segregation of duties protects cash and stock from fraud while letting 702 switch seamlessly between Quick Counter, Full Dine-In, and Restaurant + VIP Lounge modes without losing data.</p>
                    </div>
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
                    <div class="card" style="margin-bottom:0;<?= $isActive ? 'background:linear-gradient(155deg,#0B1221,#162644);color:#fff;border:1.5px solid var(--gold);' : ''; ?>">
                        <span class="pill <?= $isActive ? 'pill-gold' : 'pill-slate'; ?>"><?= html_escape($pr['badge']); ?></span>
                        <h3 class="serif" style="margin-top:10px;font-size:19px;<?= $isActive ? 'color:#fff;' : ''; ?>"><?= html_escape($pr['title']); ?></h3>
                        <p style="font-size:13px;color:<?= $isActive ? 'rgba(226,232,240,0.82)' : 'var(--muted)'; ?>;margin:0;"><?= html_escape($pr['desc']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ================= MODULE 12: 702 SIGN-OFF CHECKLIST ================= -->
        <section class="module-view" id="mod-12">
            <div class="mod-header">
                <div class="mod-head-wrap">
                    <span class="mod-icon-badge"><?= _d702_icon('check', 21); ?></span>
                    <div>
                        <span class="pill pill-green">Module 12 · Client Sign-Off</span>
                        <h2>702 Restaurant &amp; Lounge — Review &amp; Sign-Off Checklist</h2>
                        <p>Verify each built capability during your walkthrough with 702. Progress and feedback notes auto-save locally and export cleanly as a printable PDF summary.</p>
                    </div>
                </div>
                <button type="button" class="btn btn-gold no-print" onclick="window.print()">Print / Save PDF Summary</button>
            </div>

            <div class="card">
                <h3>
                    <span>Built Requirements Verification</span>
                    <span class="pill pill-blue mono" id="chk-count">0 / 14 Verified</span>
                </h3>
                <div class="prog-bar" style="margin-bottom:16px;"><div class="prog-fill" id="chk-fill" style="width:0%;"></div></div>
                <div id="chk-list">
                    <?php foreach ($checklist as $ci) : ?>
                        <label class="chk-item" id="lbl-<?= html_escape($ci['id']); ?>">
                            <input type="checkbox" class="signoff-chk" data-id="<?= html_escape($ci['id']); ?>" onchange="saveChecklist()">
                            <span><?= html_escape($ci['label']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top:16px;">
                    <label style="font-size:12px;font-weight:800;text-transform:uppercase;color:var(--muted);display:block;margin-bottom:6px;">702 Review Notes / Requested Adjustments</label>
                    <textarea id="signoff-notes" class="form-ctrl" rows="4" placeholder="Record custom workflows, menu categories, receipt branding, or target go-live dates..." oninput="saveNotes()"></textarea>
                </div>
                <div class="no-print" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-green btn-sm" onclick="checkAllSignoff(true)">Mark All 14 Verified</button>
                    <button type="button" class="btn btn-sm" onclick="checkAllSignoff(false)">Reset Checklist</button>
                </div>
            </div>
        </section>

        <!-- Bottom Prev / Next Tour Bar -->
        <div class="tour-footer no-print">
            <button type="button" class="btn" id="prev-btn" onclick="stepDelta(-1)">← Previous Module</button>
            <div style="font-size:13px;font-weight:800;color:var(--navy);" id="footer-step-label">View 1 of 12 — Executive &amp; AI Advisor</div>
            <button type="button" class="btn btn-navy" id="next-btn" onclick="stepDelta(1)">Next Module →</button>
        </div>
    </main>
</div>

<!-- Manager Void PIN Modal -->
<div class="modal-bg" id="void-modal">
    <div class="modal-card">
        <h3 class="serif" style="margin:0 0 6px;color:var(--navy);font-size:21px;">Manager Void PIN Required</h3>
        <p style="font-size:13px;color:var(--muted);margin:0 0 14px;">No order can ever be silently deleted. Enter demo Manager PIN (<code class="mono">1234</code>) and a mandatory audit reason to void the ticket.</p>
        <input type="password" id="void-pin-input" class="form-ctrl mono" placeholder="Enter PIN (demo: 1234)" style="margin-bottom:10px;">
        <input type="text" id="void-reason-input" class="form-ctrl" placeholder="Reason (e.g. Guest switched order before firing)" style="margin-bottom:12px;">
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
let posCat = 'all';
let isOffline = false;
let offlineQueue = [];
let kdsFilter = 'all';
let blindMode = false;
let codSettled = false;

const money = v => '₦' + Number(v || 0).toLocaleString('en-NG', { maximumFractionDigits: 0 });
const esc = s => String(s || '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
const KITCHEN_ICONS = {
    kitchen: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M6 13.87A4 4 0 0 1 7.41 6a5.11 5.11 0 0 1 1.05-1.54 5 5 0 0 1 7.08 0A5.11 5.11 0 0 1 16.59 6 4 4 0 0 1 18 13.87V21H6Z"/><line x1="6" y1="17" x2="18" y2="17"/></svg>',
    grill: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>',
    bar: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M8 22h8"/><path d="M12 11v11"/><path d="m19 3-7 8-7-8Z"/></svg>'
};
const stIcon = st => KITCHEN_ICONS[st] || KITCHEN_ICONS.kitchen;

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

    document.getElementById('prog-text').textContent = visited.size + ' / ' + TOTAL_STEPS;
    document.getElementById('prog-fill').style.width = Math.round((visited.size / TOTAL_STEPS) * 100) + '%';
    document.getElementById('footer-step-label').textContent = 'View ' + step + ' of ' + TOTAL_STEPS + ' — ' + label;
    document.getElementById('prev-btn').disabled = step === 1;
    document.getElementById('next-btn').textContent = step === TOTAL_STEPS ? 'Back to View 1 ↺' : 'Next Module →';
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
    const out = document.getElementById('ai-output');
    out.style.opacity = '0.4';
    setTimeout(() => { out.textContent = sc.answer; out.style.opacity = '1'; }, 120);
}
function runCustomAi() {
    const q = (document.getElementById('ai-input').value || '').toLowerCase().trim();
    if (!q) return;
    const match = D702.ai_scenarios.find(sc => sc.keywords.some(k => q.includes(k))) || D702.ai_scenarios[2];
    const out = document.getElementById('ai-output');
    out.style.opacity = '0.4';
    setTimeout(() => {
        out.textContent = 'Query: "' + document.getElementById('ai-input').value + '"\n\n' + match.answer;
        out.style.opacity = '1';
    }, 120);
}
function resolveDemoFeedback(id) {
    const b = document.getElementById('fb-badge-' + id);
    const btn = document.getElementById('fb-btn-' + id);
    if (b) { b.className = 'pill pill-green'; b.textContent = 'Resolved'; }
    if (btn) btn.remove();
}

/* ---- Module 3: POS + Category Filters + Split Bill + Offline PWA + Void PIN ---- */
function filterPosCat(cat, btn) {
    posCat = cat;
    document.querySelectorAll('.pos-cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    renderPosTiles();
}
function renderPosTiles() {
    const host = document.getElementById('pos-tiles');
    const list = D702.menu.filter(m => posCat === 'all' || m.category === posCat);
    host.innerHTML = list.map(m => `
        <button type="button" class="pos-tile" onclick="addToCart('${esc(m.sku)}')">
            <div class="pos-tile-name" style="display:flex;align-items:flex-start;gap:7px;">
                <span style="color:${m.station === 'grill' ? '#EA580C' : (m.station === 'bar' ? '#9333EA' : '#2563EB')};margin-top:2px;">${stIcon(m.station)}</span>
                <span>${esc(m.name)}</span>
            </div>
            <div class="pos-tile-meta">
                <span class="pos-price">${money(m.price)}</span>
                <span class="pill ${m.stock <= m.low ? 'pill-red' : 'pill-slate'}"><span class="st-dot st-${esc(m.station)}"></span>${m.stock} left</span>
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
        host.innerHTML = '<p style="color:rgba(203,213,225,0.65);font-size:13px;text-align:center;padding:28px 0;">Tap any dish on the left to build a live ticket.</p>';
    } else {
        host.innerHTML = lines.map(l => `
            <div class="cart-line">
                <div style="flex:1;"><strong>${esc(l.item.name)}</strong><br><small style="color:rgba(203,213,225,0.65);">${money(l.item.price)} each</small></div>
                <div style="display:flex;align-items:center;gap:5px;">
                    <button type="button" class="btn btn-xs btn-qty" onclick="chQty('${esc(l.item.sku)}', -1)">−</button>
                    <strong class="mono">${l.qty}</strong>
                    <button type="button" class="btn btn-xs btn-qty" onclick="chQty('${esc(l.item.sku)}', 1)">+</button>
                </div>
                <div class="mono" style="min-width:78px;text-align:right;font-weight:700;color:var(--gold-light);">${money(l.item.price * l.qty)}</div>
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
    badge.innerHTML = isOffline ? 'OFFLINE PWA MODE' : '<span class="live-dot"></span>POS ONLINE (PWA)';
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
        fb.innerHTML = '<div class="alert-box alert-warn" style="margin:0;"><strong>Queued Offline (' + ordNo + '):</strong> ' + money(t.total) + ' saved safely on device. Will auto-sync on reconnect.</div>';
    } else {
        fb.innerHTML = '<div class="alert-box alert-green" style="margin:0;"><strong>Order Fired (' + ordNo + '):</strong> ' + money(t.total) + ' routed to Kitchen/Grill/Bar KDS.</div>';
    }
    cart = {}; renderCart(); updatePwaBar();
}
function reconnectAndSyncPwa() {
    const count = offlineQueue.length;
    isOffline = false; offlineQueue = [];
    document.getElementById('pwa-badge').className = 'pill pill-green';
    document.getElementById('pwa-badge').innerHTML = '<span class="live-dot"></span>POS ONLINE (PWA)';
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
    document.getElementById('pos-feedback').innerHTML = '<div class="alert-box alert-blue" style="margin:0;"><strong>Void Authorized (Audit Logged):</strong> Reason — “' + esc(reason) + '”.</div>';
}

/* ---- Module 4: Floor Map & QR Mode ---- */
function setQrMode(mode, btn) {
    document.querySelectorAll('.qr-mode-btn').forEach(b => b.classList.remove('btn-navy'));
    btn.classList.add('btn-navy');
    const texts = {
        view_only: '<strong>Active QR Mode — View-Only:</strong> Guests browse luxury menu photos, dietary tags &amp; prices on their phone; waiters punch orders into the POS.',
        pay_later: '<strong>Active QR Mode — Self-Order (Pay Later):</strong> Table orders flow directly into the waiter/KDS queue; guests settle at the table or counter after dining.',
        pay_first: '<strong>Active QR Mode — Pay Before Kitchen:</strong> Guest pays online via Paystack/RexPay/Flutterwave/Stripe before the kitchen ticket automatically fires.'
    };
    document.getElementById('qr-mode-desc').innerHTML = texts[mode];
}
function selectDemoTable(code, name, status, spend, orderNo, token) {
    document.getElementById('table-detail-card').innerHTML = `
        <h3><span>${esc(code)} — ${esc(name)}</span><span class="pill pill-blue">${status.toUpperCase()}</span></h3>
        <div class="sum-row"><span>QR Token</span><code class="mono">${esc(token)}</code></div>
        <div class="sum-row"><span>Active Order</span><strong class="mono">${orderNo ? esc(orderNo) : 'None (Ready to Seat)'}</strong></div>
        <div class="sum-row"><span>Running Spend</span><strong class="mono">${money(spend)}</strong></div>
        <div style="margin-top:12px;"><a href="${esc(D702.live_qr_url)}" target="_blank" class="btn btn-gold btn-sm">Preview Live Diner QR Menu →</a></div>`;
}

/* ---- Module 5: Dark KDS Monitor ---- */
function filterKds(station, btn) {
    kdsFilter = station;
    document.querySelectorAll('.kds-filt').forEach(b => b.classList.remove('btn-navy'));
    btn.classList.add('btn-navy');
    renderKds();
}
function advanceKds(id) {
    const t = D702.kds_tickets.find(x => x.id === id);
    if (!t) return;
    const seq = ['queued', 'cooking', 'ready', 'served'];
    t.status = seq[(seq.indexOf(t.status) + 1) % seq.length];
    renderKds();
}
function renderKds() {
    const host = document.getElementById('kds-grid');
    const items = D702.kds_tickets.filter(t => kdsFilter === 'all' || t.station === kdsFilter);
    const nextLbl = { queued: 'Start Cooking', cooking: 'Mark Ready', ready: 'Bump / Served', served: 'Reset Ticket' };
    host.innerHTML = items.map(t => `
        <div class="kds-card ${t.status}">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <span class="pill pill-dark" style="color:${t.station === 'grill' ? '#FDBA74' : (t.station === 'bar' ? '#E9D5FF' : '#93C5FD')};">${stIcon(t.station)}${t.station.toUpperCase()}</span>
                <span class="mono ${t.mins >= 15 && t.status !== 'served' ? 'kds-urgent' : ''}" style="font-size:12px;font-weight:700;color:#CBD5E1;">${t.mins}m</span>
            </div>
            <div class="mono" style="font-size:11.5px;color:#94A3B8;">${esc(t.order_no)} · <strong style="color:#E2E8F0;">${esc(t.table)}</strong></div>
            <div style="font-size:15px;font-weight:700;margin:8px 0 5px;color:#fff;">${esc(t.item)}</div>
            <div style="font-size:12px;color:#94A3B8;margin-bottom:12px;">Note: ${esc(t.note)}</div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                <span class="pill ${t.status === 'ready' ? 'pill-green' : (t.status === 'queued' ? 'pill-amber' : (t.status === 'cooking' ? 'pill-blue' : 'pill-dark'))}">${t.status.toUpperCase()}</span>
                <button type="button" class="btn btn-xs btn-gold" onclick="advanceKds('${t.id}')">${nextLbl[t.status]}</button>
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
        '<strong>Formula Output:</strong> ' + qty + ' ' + esc(u.recipe_unit) + ' = <strong>' + fracPerPortion.toFixed(6) + ' ' + esc(u.buy_unit) +
        '</strong>/portion (<strong>' + money(costPerPortion) + '</strong> COGS). Selling <strong>' + portions + '</strong> portions deducts <strong>' +
        totalBags.toFixed(4) + ' ' + esc(u.buy_unit) + '</strong> = <strong>' + money(totalCost) + '</strong> total inventory draw.';
}

/* ---- Module 7: Petty Cash Stepper ---- */
function advancePetty(code) {
    const p = D702.petty_cash.find(x => x.code === code);
    if (!p) return;
    const seq = ['pending_approval', 'approved', 'disbursed', 'change_due', 'closed'];
    p.status = seq[(seq.indexOf(p.status) + 1) % seq.length];
    renderPetty();
}
function renderPetty() {
    const badge = { pending_approval: 'pill-amber', approved: 'pill-blue', disbursed: 'pill-blue', change_due: 'pill-red', closed: 'pill-green' };
    document.getElementById('petty-tbody').innerHTML = D702.petty_cash.map(p => `
        <tr>
            <td><strong class="mono">${esc(p.code)}</strong><br><small style="color:var(--muted);">${esc(p.branch)}</small></td>
            <td><strong>${esc(p.category)}</strong><br><small style="color:var(--muted);">${esc(p.purpose)}</small>${p.anomaly ? '<br><span class="pill pill-red" style="margin-top:4px;">' + esc(p.anomaly) + '</span>' : ''}</td>
            <td class="num"><strong>${money(p.amount)}</strong>${p.change > 0 ? '<br><small style="color:var(--crimson);">Change due: ' + money(p.change) + '</small>' : ''}</td>
            <td><span class="pill pill-slate">Tier ${p.tier}</span></td>
            <td><span class="pill ${badge[p.status]}">${p.status.replace('_', ' ').toUpperCase()}</span></td>
            <td><button type="button" class="btn btn-xs btn-navy" onclick="advancePetty('${esc(p.code)}')">Advance Stage</button></td>
        </tr>`).join('');
}

/* ---- Module 8: Blind Receiving Toggle ---- */
function setBlindMode(on) {
    blindMode = on;
    document.getElementById('blind-off-btn').classList.toggle('btn-navy', !on);
    document.getElementById('blind-on-btn').classList.toggle('btn-red', on);
    document.getElementById('blind-mode-banner').style.display = on ? 'block' : 'none';
    const pill = document.getElementById('blind-status-pill');
    pill.className = on ? 'pill pill-red' : 'pill pill-green';
    pill.textContent = on ? 'Blind Mode: Qty & Costs Redacted' : 'MD View: Full Costs Visible';
    renderProcure();
}
function renderProcure() {
    document.getElementById('procure-tbody').innerHTML = D702.procurements.map(pr => `
        <tr>
            <td><strong class="mono">${esc(pr.batch)}</strong><br><small style="color:var(--muted);">${esc(pr.vendor)}</small></td>
            <td><strong>${esc(pr.item)}</strong></td>
            <td class="num">${blindMode ? '<span class="masked">REDACTED</span>' : pr.ordered_qty}</td>
            <td class="num">${blindMode ? '<span class="masked">MASKED</span>' : money(pr.unit_cost)}</td>
            <td class="num"><strong>${pr.received_qty > 0 ? pr.received_qty : 'Pending'}</strong></td>
            <td>${pr.fefo_alert ? '<span class="pill pill-red mono">EXP ' + esc(pr.expiry) + '</span>' : '<span class="mono">' + esc(pr.expiry) + '</span>'}</td>
            <td><span class="pill pill-blue">${pr.stage.replace('_', ' ').toUpperCase()}</span></td>
        </tr>`).join('');
}

/* ---- Module 10: Rider COD Gate ---- */
function attemptRiderClockOut() {
    const msg = document.getElementById('cod-gate-msg');
    if (!codSettled) {
        msg.innerHTML = '<div class="alert-box alert-red" style="margin:0;"><strong>CLOCK-OUT BLOCKED:</strong> Rider Ibrahim S. has <strong class="mono">₦48,500</strong> unremitted Cash-On-Delivery on <code class="mono">ORD-702-1005</code>. Cashier must verify remittance before shift closes.</div>';
    } else {
        msg.innerHTML = '<div class="alert-box alert-green" style="margin:0;"><strong>CLOCK-OUT APPROVED:</strong> Zero unremitted COD remaining. Shift hours logged cleanly to Payroll.</div>';
    }
}
function settleDemoCod() {
    codSettled = true;
    document.getElementById('cod-gate-card').className = 'card cod-unlocked';
    const pill = document.getElementById('cod-gate-pill');
    pill.className = 'pill pill-green';
    pill.textContent = 'UNLOCKED — ₦48,500 SETTLED';
    document.getElementById('settle-cod-btn').disabled = true;
    document.getElementById('cod-gate-msg').innerHTML = '<div class="alert-box alert-blue" style="margin:0;">Cash remittance of <strong class="mono">₦48,500</strong> confirmed. Now click <strong>Attempt Shift Clock-Out</strong> to verify unlock!</div>';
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
        document.getElementById('prog-text').textContent = visited.size + ' / ' + TOTAL_STEPS;
        document.getElementById('prog-fill').style.width = Math.round((visited.size / TOTAL_STEPS) * 100) + '%';
    } catch (e) {}
})();
</script>
</body>
</html>
