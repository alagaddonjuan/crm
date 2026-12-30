<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'demo_hub'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- Luxury Obsidian Hero Header -->
            <div class="col-md-12 tw-mb-4">
                <div style="background:radial-gradient(ellipse at 90% 0%, rgba(212,175,55,0.22), transparent 50%), linear-gradient(135deg,#070B14 0%,#0F1B33 65%,#162644 100%);color:#fff;border-radius:16px;padding:24px 28px;border:1px solid rgba(212,175,55,0.4);box-shadow:0 18px 36px -18px rgba(7,11,20,0.48);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:18px;">
                    <div style="display:flex;align-items:center;gap:16px;min-width:260px;flex:1;">
                        <div style="width:54px;height:54px;border-radius:14px;background:rgba(255,255,255,0.06);border:1.5px solid #D4AF37;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 0 0 3px rgba(212,175,55,0.16);">
                            <span style="font-family:Georgia,serif;font-size:18px;font-weight:700;color:#F3D37A;line-height:1;">702</span>
                            <span style="font-size:7px;letter-spacing:1.4px;color:rgba(243,211,122,0.8);font-weight:700;margin-top:2px;">LAGOS</span>
                        </div>
                        <div>
                            <div style="font-size:10.5px;letter-spacing:1.4px;text-transform:uppercase;color:#F3D37A;font-weight:800;margin-bottom:4px;">702 Restaurant &amp; Lounge · Executive Demo Center</div>
                            <h3 style="margin:0 0 4px;color:#fff;font-weight:800;font-size:22px;">Present Every Built Capability — Live or No-Login</h3>
                            <p style="margin:0;color:rgba(226,232,240,0.78);font-size:13px;">Share the standalone Obsidian &amp; Gold interactive showcase link, or seed realistic NGN (₦) 702 records and walk through all 14 live CRM screens.</p>
                        </div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <span class="label" style="background:<?= $is_seeded ? '#059669' : 'rgba(255,255,255,0.14)'; ?>;color:#fff;padding:6px 12px;border-radius:999px;font-size:11px;letter-spacing:0.4px;">
                            <?= $is_seeded ? '702 DATA SEEDED' : 'NOT SEEDED YET'; ?>
                        </span>
                        <a href="<?= html_escape($public_demo_url); ?>" target="_blank" class="btn btn-sm" style="background:linear-gradient(135deg,#E5C158,#C99E26);border-color:#B88F1D;color:#070B14;font-weight:800;border-radius:9px;">
                            <i class="fa fa-external-link"></i> Open Public Showcase
                        </a>
                    </div>
                </div>
            </div>

            <!-- Shareable Public Demo Link Card -->
            <div class="col-md-7 tw-mb-4">
                <div class="panel_s tw-mb-0" style="border-radius:14px;border:1px solid rgba(15,23,42,0.08);border-top:3px solid #D4AF37;box-shadow:0 12px 28px -16px rgba(10,20,45,0.14);">
                    <div class="panel-body" style="padding:20px;">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                            <h4 class="tw-my-0 tw-font-bold" style="color:#0F1B33;">
                                <i class="fa fa-share-nodes tw-mr-1" style="color:#B88F1D;"></i>Shareable No-Login Demo Link for 702
                            </h4>
                            <span class="label" style="background:#FEF3C7;color:#92400E;border:1px solid #FDE68A;">PUBLIC · NO LOGIN</span>
                        </div>
                        <p class="text-muted small">
                            Send this link directly to 702 so she can interactively explore all 12 built modules (AI Advisor, P&amp;L, POS + Offline PWA, Floor Map, Dark KDS, BOM Calculator, Petty Cash Anomaly, Blind Strong Room, Night Audit, Rider COD Gate, RBAC &amp; Sign-Off Checklist).
                        </p>
                        <div class="input-group tw-mb-3">
                            <input type="text" id="q4i-702-share-url" class="form-control" style="font-family:monospace;font-size:13px;" readonly value="<?= html_escape($public_demo_url); ?>">
                            <span class="input-group-btn">
                                <button type="button" class="btn" style="background:#0F1B33;color:#F3D37A;border-color:#0F1B33;font-weight:700;" onclick="q4iCopy702Url()">
                                    <i class="fa fa-copy"></i> Copy Link
                                </button>
                            </span>
                        </div>
                        <div class="tw-flex tw-flex-wrap tw-gap-2">
                            <a href="<?= html_escape($public_demo_url); ?>" target="_blank" class="btn btn-sm" style="background:linear-gradient(135deg,#E5C158,#C99E26);border-color:#B88F1D;color:#070B14;font-weight:700;">
                                <i class="fa fa-display"></i> Open Public Demo Showcase
                            </a>
                            <a href="<?= html_escape($public_dine_url); ?>" target="_blank" class="btn btn-default btn-sm">
                                <i class="fa fa-qrcode"></i> Open Live QR Menu (/dine)
                            </a>
                            <?php if ($is_seeded && $public_vip_url !== $public_dine_url) : ?>
                                <a href="<?= html_escape($public_vip_url); ?>" target="_blank" class="btn btn-default btn-sm">
                                    <i class="fa fa-champagne-glasses"></i> Open VIP Cabana QR
                                </a>
                            <?php endif; ?>
                        </div>
                        <small id="q4i-702-copy-msg" class="text-success tw-block tw-mt-2" style="display:none;font-weight:700;">
                            <i class="fa fa-check-circle"></i> Public demo link copied to clipboard!
                        </small>
                    </div>
                </div>
            </div>

            <!-- Live Workspace Dataset & Guided Tour Controls -->
            <div class="col-md-5 tw-mb-4">
                <div class="panel_s tw-mb-0" style="border-radius:14px;border:1px solid rgba(15,23,42,0.08);border-top:3px solid #0F1B33;box-shadow:0 12px 28px -16px rgba(10,20,45,0.14);">
                    <div class="panel-body" style="padding:20px;">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                            <h4 class="tw-my-0 tw-font-bold" style="color:#0F1B33;">
                                <i class="fa fa-database text-primary tw-mr-1"></i>Live CRM Demo Data
                            </h4>
                            <span class="label <?= $is_seeded ? 'label-success' : 'label-default'; ?>">
                                <?= $is_seeded ? 'READY' : 'EMPTY'; ?>
                            </span>
                        </div>
                        <p class="text-muted small">
                            Loads realistic NGN (₦) records for <strong>702 Strong Room Hub, Lekki Flagship &amp; VI Lounge</strong> across every live screen. Idempotent &amp; cleanly removable with one click.
                        </p>

                        <?php if ($can_manage_seed) : ?>
                            <div class="tw-flex tw-flex-wrap tw-gap-2 tw-mb-3">
                                <?= form_open(admin_url('q4i_restaurant/seed_702_demo'), ['style' => 'margin:0;']); ?>
                                    <button type="submit" class="btn btn-success btn-sm" style="font-weight:700;">
                                        <i class="fa fa-bolt"></i> <?= $is_seeded ? 'Refresh 702 Demo Data' : 'Load 702 Demo Data'; ?>
                                    </button>
                                <?= form_close(); ?>

                                <?php if ($is_seeded) : ?>
                                    <?= form_open(admin_url('q4i_restaurant/reset_702_demo'), ['style' => 'margin:0;', 'onsubmit' => "return confirm('Remove all deterministic 702 demo records? Your own live records will stay untouched.');"]); ?>
                                        <button type="submit" class="btn btn-danger btn-sm" style="font-weight:700;">
                                            <i class="fa fa-trash"></i> Remove 702 Demo Data
                                        </button>
                                    <?= form_close(); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="tw-pt-3" style="border-top:1px solid #e2e8f0;">
                            <?php if ($tour_active) : ?>
                                <a href="<?= admin_url('q4i_restaurant/toggle_702_tour/0'); ?>" class="btn btn-default btn-sm btn-block" style="font-weight:700;">
                                    <i class="fa fa-stop-circle text-danger"></i> Exit Guided Live Tour Bar
                                </a>
                            <?php else : ?>
                                <a href="<?= admin_url('q4i_restaurant/toggle_702_tour/1'); ?>" class="btn btn-sm btn-block" style="background:linear-gradient(135deg,#0B1221,#162644);color:#F3D37A;border:1px solid #D4AF37;font-weight:800;">
                                    <i class="fa fa-route"></i> Launch Guided Live Walkthrough (14 Steps)
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Complete 14-Step Live Screen Directory -->
            <div class="col-md-12">
                <div class="panel_s" style="border-radius:14px;border:1px solid rgba(15,23,42,0.08);box-shadow:0 12px 28px -16px rgba(10,20,45,0.14);">
                    <div class="panel-body" style="padding:22px;">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                            <div>
                                <h4 class="tw-my-0 tw-font-bold" style="color:#0F1B33;">
                                    <i class="fa fa-list-check tw-mr-1" style="color:#B88F1D;"></i>Complete 14-Step Live CRM Walkthrough Directory
                                </h4>
                                <p class="text-muted small tw-mb-0">Click any screen below to jump straight into the live module with the Obsidian &amp; Gold Guided Tour Bar enabled.</p>
                            </div>
                            <span class="label" style="background:#0F1B33;color:#F3D37A;padding:5px 11px;border-radius:999px;"><?= count($tour_steps); ?> Live Screens</span>
                        </div>

                        <div class="row">
                            <?php foreach ($tour_steps as $st) :
                                $isExt = !empty($st['external']);
                                $href  = $isExt ? $st['url'] : admin_url('q4i_restaurant/toggle_702_tour/1?next=' . urlencode($st['key']));
                            ?>
                                <div class="col-md-4 col-sm-6 tw-mb-3">
                                    <div style="border:1px solid rgba(15,23,42,0.1);border-top:3px solid #D4AF37;border-radius:12px;padding:16px;background:#fff;height:100%;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 6px 18px -12px rgba(10,20,45,0.16);">
                                        <div>
                                            <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                                                <span class="label" style="background:#0F1B33;color:#F3D37A;font-family:monospace;">STEP <?= sprintf('%02d', (int) $st['step']); ?></span>
                                                <span class="label label-default"><?= html_escape($st['slice']); ?></span>
                                            </div>
                                            <h5 class="tw-mt-1 tw-mb-1 tw-font-bold" style="color:#0F1B33;font-size:14.5px;">
                                                <i class="fa <?= html_escape($st['icon']); ?> tw-mr-1" style="color:#B88F1D;"></i><?= html_escape($st['title']); ?>
                                            </h5>
                                            <div class="small text-muted tw-mb-2"><strong>Role:</strong> <?= html_escape($st['role']); ?></div>
                                            <p class="small tw-mb-2" style="color:#334155;line-height:1.45;"><?= html_escape($st['talking_point']); ?></p>
                                            <ul class="small tw-pl-4 tw-mb-3" style="color:#475569;">
                                                <?php foreach ($st['highlights'] as $hl) : ?>
                                                    <li style="margin-bottom:2px;"><?= html_escape($hl); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                        <a href="<?= html_escape($href); ?>" <?= $isExt ? 'target="_blank"' : ''; ?> class="btn btn-sm btn-block" style="background:linear-gradient(135deg,#0B1221,#162644);color:#fff;border:1px solid rgba(212,175,55,0.4);font-weight:700;border-radius:8px;">
                                            Open Screen <?= $isExt ? '(New Tab)' : '(with Tour Bar)'; ?> <i class="fa fa-arrow-right tw-ml-1" style="color:#F3D37A;"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function q4iCopy702Url() {
    var el = document.getElementById('q4i-702-share-url');
    if (!el) return;
    el.select();
    el.setSelectionRange(0, 99999);
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(el.value).catch(function(){ document.execCommand('copy'); });
    } else {
        document.execCommand('copy');
    }
    var msg = document.getElementById('q4i-702-copy-msg');
    if (msg) {
        msg.style.display = 'block';
        setTimeout(function(){ msg.style.display = 'none'; }, 3000);
    }
}
</script>
<?php init_tail(); ?>
