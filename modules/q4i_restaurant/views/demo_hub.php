<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'demo_hub'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- Shareable Public Demo Link Card -->
            <div class="col-md-7 tw-mb-4">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #D97706;">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                            <h4 class="tw-my-0 tw-font-bold" style="color:#0B3A75;">
                                <i class="fa fa-share-nodes text-warning tw-mr-1"></i>Shareable No-Login Demo Link for 702
                            </h4>
                            <span class="label label-warning">PUBLIC · NO LOGIN</span>
                        </div>
                        <p class="text-muted small">
                            Send this URL directly to 702 so she can interactively explore all 12 built modules (AI Advisor, P&amp;L, POS + Offline PWA, Floor Map, KDS, BOM Calculator, Petty Cash Anomaly, Blind Strong Room, Night Audit, Rider COD Gate, RBAC &amp; Sign-Off Checklist) from any phone or laptop.
                        </p>
                        <div class="input-group tw-mb-3">
                            <input type="text" id="q4i-702-share-url" class="form-control" readonly value="<?= html_escape($public_demo_url); ?>">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" onclick="q4iCopy702Url()">
                                    <i class="fa fa-copy"></i> Copy Link
                                </button>
                            </span>
                        </div>
                        <div class="tw-flex tw-flex-wrap tw-gap-2">
                            <a href="<?= html_escape($public_demo_url); ?>" target="_blank" class="btn btn-warning btn-sm">
                                <i class="fa fa-external-link"></i> Open Public Demo Showcase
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
                        <small id="q4i-702-copy-msg" class="text-success tw-block tw-mt-2" style="display:none;">
                            <i class="fa fa-check"></i> Public demo link copied to clipboard!
                        </small>
                    </div>
                </div>
            </div>

            <!-- Live Workspace Dataset & Guided Tour Controls -->
            <div class="col-md-5 tw-mb-4">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #0878F8;">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                            <h4 class="tw-my-0 tw-font-bold" style="color:#0B3A75;">
                                <i class="fa fa-database text-primary tw-mr-1"></i>Live CRM Demo Data
                            </h4>
                            <span class="label <?= $is_seeded ? 'label-success' : 'label-default'; ?>">
                                <?= $is_seeded ? '702 DATA SEEDED' : 'NOT SEEDED YET'; ?>
                            </span>
                        </div>
                        <p class="text-muted small">
                            Loads realistic NGN (₦) records for <strong>702 Central Strong Room, Lekki Flagship &amp; VI Lounge</strong> across every live screen. Idempotent &amp; cleanly removable with one click.
                        </p>

                        <?php if ($can_manage_seed) : ?>
                            <div class="tw-flex tw-flex-wrap tw-gap-2 tw-mb-3">
                                <?= form_open(admin_url('q4i_restaurant/seed_702_demo'), ['style' => 'margin:0;']); ?>
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fa fa-bolt"></i> <?= $is_seeded ? 'Refresh 702 Demo Data' : 'Load 702 Demo Data'; ?>
                                    </button>
                                <?= form_close(); ?>

                                <?php if ($is_seeded) : ?>
                                    <?= form_open(admin_url('q4i_restaurant/reset_702_demo'), ['style' => 'margin:0;', 'onsubmit' => "return confirm('Remove all deterministic 702 demo records? Your own live records will stay untouched.');"]); ?>
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fa fa-trash"></i> Remove 702 Demo Data
                                        </button>
                                    <?= form_close(); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="tw-pt-2" style="border-top:1px solid #e2e8f0;">
                            <?php if ($tour_active) : ?>
                                <a href="<?= admin_url('q4i_restaurant/toggle_702_tour/0'); ?>" class="btn btn-default btn-sm btn-block">
                                    <i class="fa fa-stop-circle text-danger"></i> Exit Guided Live Tour Bar
                                </a>
                            <?php else : ?>
                                <a href="<?= admin_url('q4i_restaurant/toggle_702_tour/1'); ?>" class="btn btn-primary btn-sm btn-block">
                                    <i class="fa fa-route"></i> Launch Guided Live Walkthrough (14 Steps)
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Complete 14-Step Live Screen Directory -->
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                            <div>
                                <h4 class="tw-my-0 tw-font-bold" style="color:#0B3A75;">
                                    <i class="fa fa-list-check text-primary tw-mr-1"></i>Complete 14-Step Live CRM Walkthrough Directory
                                </h4>
                                <p class="text-muted small tw-mb-0">Click any screen below to jump straight into the live module with the 702 Guided Tour Banner enabled.</p>
                            </div>
                            <span class="label label-info"><?= count($tour_steps); ?> Live Screens</span>
                        </div>

                        <div class="row">
                            <?php foreach ($tour_steps as $st) :
                                $isExt = !empty($st['external']);
                                $href  = $isExt ? $st['url'] : admin_url('q4i_restaurant/toggle_702_tour/1?next=' . urlencode($st['key']));
                            ?>
                                <div class="col-md-4 col-sm-6 tw-mb-3">
                                    <div style="border:1px solid #e2e8f0;border-radius:10px;padding:14px;background:#f8fafc;height:100%;display:flex;flex-direction:column;justify-content:space-between;">
                                        <div>
                                            <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                                                <span class="label label-primary">Step <?= (int) $st['step']; ?></span>
                                                <span class="label label-default"><?= html_escape($st['slice']); ?></span>
                                            </div>
                                            <h5 class="tw-mt-1 tw-mb-1 tw-font-bold" style="color:#0B3A75;">
                                                <i class="fa <?= html_escape($st['icon']); ?> tw-mr-1 text-primary"></i><?= html_escape($st['title']); ?>
                                            </h5>
                                            <div class="small text-muted tw-mb-2"><strong>Role:</strong> <?= html_escape($st['role']); ?></div>
                                            <p class="small tw-mb-2" style="color:#334155;"><?= html_escape($st['talking_point']); ?></p>
                                            <ul class="small tw-pl-4 tw-mb-3" style="color:#475569;">
                                                <?php foreach ($st['highlights'] as $hl) : ?>
                                                    <li><?= html_escape($hl); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                        <a href="<?= html_escape($href); ?>" <?= $isExt ? 'target="_blank"' : ''; ?> class="btn btn-sm btn-primary btn-block">
                                            Open Screen <?= $isExt ? '(New Tab)' : '(with Tour Bar)'; ?> <i class="fa fa-arrow-right tw-ml-1"></i>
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
