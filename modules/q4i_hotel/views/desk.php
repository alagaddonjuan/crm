<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'desk'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- Tape Chart Availability Grid -->
            <div class="col-md-8">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">10-Day Room &amp; Unit Tape Chart</h4>
                            <form method="get" class="form-inline">
                                <input type="date" name="start" class="form-control input-sm" value="<?= html_escape($start_date); ?>">
                                <button type="submit" class="btn btn-default btn-sm">Go</button>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed">
                                <thead>
                                    <tr>
                                        <th style="min-width:130px;">Room / Unit</th>
                                        <?php foreach ($tape['dates'] as $d) : ?>
                                            <th class="text-center small <?= in_array(date('N', strtotime($d)), [5, 6]) ? 'bg-warning' : ''; ?>">
                                                <?= date('D', strtotime($d)); ?><br><?= date('d M', strtotime($d)); ?>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tape['rooms'] as $rm) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($rm->room_number); ?></strong>
                                                <span class="label <?= $rm->housekeeping_status === 'clean' ? 'label-success' : ($rm->housekeeping_status === 'dirty' ? 'label-danger' : 'label-warning'); ?> pull-right">
                                                    <?= strtoupper(substr($rm->housekeeping_status, 0, 5)); ?>
                                                </span><br>
                                                <small class="text-muted"><?= html_escape($rm->type_name); ?></small>
                                            </td>
                                            <?php foreach ($tape['dates'] as $d) :
                                                $bk = $tape['grid'][(int) $rm->id][$d] ?? null;
                                            ?>
                                                <?php if ($bk) :
                                                    $cellBg = $bk->status === 'checked_in' ? '#0878F8' : ($bk->status === 'pending_payment' ? '#f59e0b' : '#10b981');
                                                ?>
                                                    <td class="text-center" style="background:<?= $cellBg; ?>;color:#fff;padding:4px;">
                                                        <a href="<?= admin_url('q4i_hotel/folio/' . (int) $bk->id); ?>" style="color:#fff;font-size:11px;display:block;font-weight:700;" title="<?= html_escape($bk->guest_name . ' (' . $bk->res_code . ')'); ?>">
                                                            <?= html_escape(substr($bk->guest_name, 0, 8)); ?>
                                                        </a>
                                                    </td>
                                                <?php else : ?>
                                                    <td class="text-center small text-muted" style="background:#f8fafc;">·</td>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- In-House & Arrivals -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel_s">
                            <div class="panel-body">
                                <h5 class="tw-mt-0 tw-font-bold text-primary">Currently In-House (<?= count($in_house); ?>)</h5>
                                <?php foreach ($in_house as $ih) : ?>
                                    <div class="tw-flex tw-justify-between tw-items-center tw-py-2" style="border-bottom:1px solid #f1f5f9;">
                                        <div>
                                            <strong>Room <?= html_escape($ih->room_number); ?></strong> — <?= html_escape($ih->guest_name); ?><br>
                                            <small class="text-muted">Out: <?= html_escape($ih->check_out_date); ?> · Bal: <?= q4i_hotel_money(max(0, $ih->total_bill - $ih->paid_amount)); ?></small>
                                        </div>
                                        <a href="<?= admin_url('q4i_hotel/folio/' . (int) $ih->id); ?>" class="btn btn-primary btn-xs">Folio / Out</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="panel_s">
                            <div class="panel-body">
                                <h5 class="tw-mt-0 tw-font-bold text-success">Confirmed Arrivals (<?= count($arrivals); ?>)</h5>
                                <?php foreach ($arrivals as $ar) : ?>
                                    <div class="tw-flex tw-justify-between tw-items-center tw-py-2" style="border-bottom:1px solid #f1f5f9;">
                                        <div>
                                            <strong><?= html_escape($ar->guest_name); ?></strong> (Rm <?= html_escape($ar->room_number ?: 'Auto'); ?>)<br>
                                            <small class="text-muted"><?= html_escape($ar->check_in_date); ?> → <?= html_escape($ar->check_out_date); ?></small>
                                        </div>
                                        <a href="<?= admin_url('q4i_hotel/folio/' . (int) $ar->id); ?>" class="btn btn-success btn-xs">Check-In</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Walk-In / New Reservation Panel -->
            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">New Reservation / Walk-In</h4>
                        <?= form_open(admin_url('q4i_hotel/create_reservation')); ?>
                        <div class="form-group">
                            <label>Guest Full Name *</label>
                            <input type="text" name="guest_name" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>WhatsApp / Phone</label><input type="text" name="guest_phone" class="form-control" placeholder="080..."></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Email</label><input type="email" name="guest_email" class="form-control"></div></div>
                        </div>
                        <div class="form-group">
                            <label>Room Category / Short-Let Unit *</label>
                            <select name="room_type_id" class="form-control" required>
                                <?php foreach ($room_types as $rt) : ?>
                                    <option value="<?= (int) $rt->id; ?>"><?= html_escape($rt->name); ?> (<?= q4i_hotel_money($rt->base_rate); ?>/night)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Specific Room (Leave Auto to pick next free room)</label>
                            <select name="room_id" class="form-control">
                                <option value="0">Auto-assign Available Unit</option>
                                <?php foreach ($rooms as $rm) : ?>
                                    <option value="<?= (int) $rm->id; ?>">Rm <?= html_escape($rm->room_number); ?> (<?= html_escape($rm->type_name); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Check-In *</label><input type="date" name="check_in_date" class="form-control" value="<?= date('Y-m-d'); ?>" required></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Check-Out *</label><input type="date" name="check_out_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')); ?>" required></div></div>
                        </div>
                        <div class="form-group">
                            <label>Booking Channel</label>
                            <select name="booking_source" class="form-control">
                                <option value="front_desk">Front Desk / Direct</option>
                                <option value="walk_in">Walk-In</option>
                                <option value="corporate">Corporate Account</option>
                                <option value="airbnb">Airbnb / OTA</option>
                                <option value="booking_com">Booking.com</option>
                            </select>
                        </div>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" id="q4i_htl_imm_ci" name="immediate_checkin" value="1">
                            <label for="q4i_htl_imm_ci">Check-In Guest Immediately (Walk-In)</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Book &amp; Open Folio</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
