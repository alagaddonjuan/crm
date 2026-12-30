<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$tourCI = &get_instance();
$tourParam = strtolower(trim((string) $tourCI->input->get('tour', true)));
if ($tourParam === '702' && isset($tourCI->session)) {
    $tourCI->session->set_userdata('q4i_702_tour_active', 1);
}
$tourIsActive = isset($tourCI->session) && (int) $tourCI->session->userdata('q4i_702_tour_active') === 1;
$tourCurrentNav = $active_nav ?? '';

if ($tourIsActive && $tourCurrentNav !== 'demo_hub') :
    require_once dirname(dirname(__DIR__)) . '/services/Demo702SeederService.php';
    $tourSvc   = new Demo702SeederService($tourCI);
    $allSteps  = $tourSvc->getDemoTourSteps();
    $adminSteps = array_values(array_filter($allSteps, function ($s) {
        return empty($s['external']);
    }));
    $curIdx = 0;
    foreach ($adminSteps as $i => $s) {
        if ($s['key'] === $tourCurrentNav) {
            $curIdx = $i;
            break;
        }
    }
    $curStep  = $adminSteps[$curIdx] ?? $adminSteps[0];
    $prevStep = $curIdx > 0 ? $adminSteps[$curIdx - 1] : null;
    $nextStep = $curIdx < count($adminSteps) - 1 ? $adminSteps[$curIdx + 1] : null;
?>
<div class="col-md-12 tw-mb-3" id="q4i-702-tour-bar">
    <div style="background:radial-gradient(ellipse at 92% 0%, rgba(212,175,55,0.22), transparent 55%), linear-gradient(135deg,#070B14 0%,#0F1B33 70%,#162644 100%);color:#fff;border-radius:12px;padding:13px 18px;border:1px solid rgba(212,175,55,0.4);border-left:4px solid #D4AF37;box-shadow:0 12px 26px -14px rgba(7,11,20,0.5);">
        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
            <div style="flex:1;min-width:260px;">
                <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2 tw-mb-1">
                    <span class="label" style="background:linear-gradient(135deg,#E5C158,#C99E26);color:#070B14;font-weight:800;letter-spacing:0.5px;">702 GUIDED TOUR</span>
                    <span style="font-size:13.5px;font-weight:800;color:#fff;">
                        Step <?= ($curIdx + 1); ?> of <?= count($adminSteps); ?>: <?= html_escape($curStep['title']); ?>
                    </span>
                    <span class="label" style="background:rgba(255,255,255,0.12);color:#F3D37A;border:1px solid rgba(212,175,55,0.35);"><?= html_escape($curStep['slice']); ?></span>
                </div>
                <div style="font-size:12px;color:rgba(226,232,240,0.88);line-height:1.45;">
                    <i class="fa fa-bullhorn tw-mr-1" style="color:#F3D37A;"></i>
                    <?= html_escape($curStep['talking_point']); ?>
                </div>
            </div>

            <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
                <?php if ($prevStep) : ?>
                    <a href="<?= html_escape($prevStep['url']); ?>" class="btn btn-xs" style="background:rgba(255,255,255,0.1);color:#fff;border-color:rgba(255,255,255,0.24);font-weight:700;">
                        &larr; Prev
                    </a>
                <?php endif; ?>

                <select class="form-control input-sm" style="width:auto;height:26px;padding:2px 8px;font-size:12px;color:#0B1221;font-weight:600;border-radius:6px;"
                        onchange="if(this.value) window.location=this.value;">
                    <?php foreach ($adminSteps as $idxOpt => $optStep) : ?>
                        <option value="<?= html_escape($optStep['url']); ?>" <?= $idxOpt === $curIdx ? 'selected' : ''; ?>>
                            <?= ($idxOpt + 1); ?>. <?= html_escape($optStep['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if ($nextStep) : ?>
                    <a href="<?= html_escape($nextStep['url']); ?>" class="btn btn-xs" style="background:linear-gradient(135deg,#E5C158,#C99E26);color:#070B14;border-color:#B88F1D;font-weight:800;">
                        Next &rarr;
                    </a>
                <?php endif; ?>

                <a href="<?= site_url('demo/702'); ?>" target="_blank" class="btn btn-xs" style="background:rgba(255,255,255,0.1);color:#F3D37A;border-color:rgba(212,175,55,0.4);font-weight:700;">
                    Public Demo
                </a>
                <a href="<?= site_url('dine'); ?>" target="_blank" class="btn btn-xs" style="background:rgba(255,255,255,0.1);color:#fff;border-color:rgba(255,255,255,0.24);font-weight:700;">
                    QR Menu
                </a>
                <a href="<?= admin_url('q4i_restaurant/toggle_702_tour/0'); ?>" class="btn btn-xs btn-danger" style="font-weight:700;">
                    Exit Tour
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
