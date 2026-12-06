<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'reservations'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">All Reservations &amp; Guest Folios</h4>
                            <div class="btn-group btn-group-xs">
                                <a href="<?= admin_url('q4i_hotel/reservations'); ?>" class="btn <?= $filter_status === '' ? 'btn-primary' : 'btn-default'; ?>">All</a>
                                <a href="<?= admin_url('q4i_hotel/reservations?status=confirmed'); ?>" class="btn <?= $filter_status === 'confirmed' ? 'btn-primary' : 'btn-default'; ?>">Confirmed</a>
                                <a href="<?= admin_url('q4i_hotel/reservations?status=checked_in'); ?>" class="btn <?= $filter_status === 'checked_in' ? 'btn-primary' : 'btn-default'; ?>">Checked-In</a>
                                <a href="<?= admin_url('q4i_hotel/reservations?status=checked_out'); ?>" class="btn <?= $filter_status === 'checked_out' ? 'btn-primary' : 'btn-default'; ?>">Checked-Out</a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Booking</th><th>Guest</th><th>Room / Type</th><th>Dates (Nights)</th><th>Status</th><th>Folio / Balance</th><th>Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reservations as $r) :
                                        $bal = max(0, (float) $r->total_bill - (float) $r->paid_amount);
                                    ?>
                                        <tr>
                                            <td><strong><?= html_escape($r->res_code); ?></strong><br><small class="text-muted"><?= ucfirst(str_replace('_', ' ', $r->booking_source)); ?></small></td>
                                            <td><?= html_escape($r->guest_name); ?><br><small class="text-muted"><?= html_escape($r->guest_phone); ?></small></td>
                                            <td>Rm <strong><?= html_escape($r->room_number ?: 'Auto'); ?></strong><br><small><?= html_escape($r->room_type_name); ?></small></td>
                                            <td><?= html_escape($r->check_in_date); ?> → <?= html_escape($r->check_out_date); ?> (<?= (int) $r->nights; ?>n)</td>
                                            <td><span class="label label-info"><?= strtoupper(str_replace('_', ' ', $r->status)); ?></span></td>
                                            <td><strong><?= q4i_hotel_money($r->total_bill); ?></strong><br><small class="<?= $bal > 0 ? 'text-danger' : 'text-success'; ?>">Due: <?= q4i_hotel_money($bal); ?></small></td>
                                            <td><a href="<?= admin_url('q4i_hotel/folio/' . (int) $r->id); ?>" class="btn btn-primary btn-xs">Open Folio</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
