<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'housekeeping'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Live Room &amp; Turnover Housekeeping Board</h4>
                        <div class="row">
                            <?php foreach ($rooms as $rm) :
                                $bg = $rm->housekeeping_status === 'clean' ? '#ecfdf5' : ($rm->housekeeping_status === 'dirty' ? '#fef2f2' : '#fffbeb');
                                $bd = $rm->housekeeping_status === 'clean' ? '#10b981' : ($rm->housekeeping_status === 'dirty' ? '#ef4444' : '#f59e0b');
                            ?>
                                <div class="col-sm-6 tw-mb-3">
                                    <div style="border:2px solid <?= $bd; ?>;background:<?= $bg; ?>;border-radius:10px;padding:12px;">
                                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                                            <strong><?= html_escape($rm->room_number); ?> <small class="text-muted">(<?= html_escape($rm->type_name); ?>)</small></strong>
                                            <span class="label <?= $rm->housekeeping_status === 'clean' ? 'label-success' : ($rm->housekeeping_status === 'dirty' ? 'label-danger' : 'label-warning'); ?>">
                                                <?= strtoupper(str_replace('_', ' ', $rm->housekeeping_status)); ?>
                                            </span>
                                        </div>
                                        <?= form_open(admin_url('q4i_hotel/update_hk_status'), ['class' => 'tw-flex tw-gap-1']); ?>
                                            <input type="hidden" name="room_id" value="<?= (int) $rm->id; ?>">
                                            <select name="housekeeping_status" class="form-control input-sm">
                                                <option value="clean" <?= $rm->housekeeping_status === 'clean' ? 'selected' : ''; ?>>Clean / Ready</option>
                                                <option value="dirty" <?= $rm->housekeeping_status === 'dirty' ? 'selected' : ''; ?>>Dirty / Turnover</option>
                                                <option value="inspecting" <?= $rm->housekeeping_status === 'inspecting' ? 'selected' : ''; ?>>Inspecting</option>
                                                <option value="out_of_order" <?= $rm->housekeeping_status === 'out_of_order' ? 'selected' : ''; ?>>Out of Order</option>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                        <?= form_close(); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Recent Turnover Tasks</h4>
                        <ul class="list-group tw-mb-0">
                            <?php foreach ($logs as $lg) : ?>
                                <li class="list-group-item small">
                                    <strong>Rm <?= html_escape($lg->room_number); ?></strong>
                                    <span class="label <?= $lg->status === 'completed' ? 'label-success' : 'label-warning'; ?> pull-right"><?= strtoupper($lg->status); ?></span><br>
                                    <?= html_escape($lg->notes); ?>
                                    <div class="text-muted"><?= date('d M H:i', strtotime($lg->created_at)); ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
