<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'tables'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Live Floor &amp; Table Status</h4>
                            <div class="tw-flex tw-gap-2">
                                <a href="<?= site_url('dine'); ?>" target="_blank" class="btn btn-default btn-sm">
                                    <i class="fa fa-external-link"></i> General QR Menu
                                </a>
                                <a href="<?= admin_url('q4i_restaurant/print_qr'); ?>" target="_blank" class="btn btn-info btn-sm">
                                    <i class="fa fa-qrcode"></i> Print All Table QR Tents
                                </a>
                            </div>
                        </div>

                        <?php
                        $tablesByZone = [];
                        foreach ($tables as $tbl) {
                            $tablesByZone[$tbl->zone_name ?: 'General Floor'][] = $tbl;
                        }
                        ?>
                        <?php foreach ($tablesByZone as $zoneTitle => $zoneTables) : ?>
                            <h5 class="tw-font-bold tw-text-neutral-700 tw-mt-4 tw-mb-2" style="border-bottom:1px solid #e2e8f0;padding-bottom:6px;">
                                <?= html_escape($zoneTitle); ?>
                            </h5>
                            <div class="row">
                                <?php foreach ($zoneTables as $tbl) :
                                    $isOccupied = ($tbl->status === 'occupied' || !empty($tbl->active_order));
                                    $cardBorder = $isOccupied ? '#0878F8' : ($tbl->status === 'reserved' ? '#f59e0b' : '#10b981');
                                    $cardBg     = $isOccupied ? '#eff6ff' : ($tbl->status === 'reserved' ? '#fffbeb' : '#ecfdf5');
                                    $qrUrl      = site_url('dine/' . $tbl->qr_token);
                                ?>
                                    <div class="col-md-4 col-sm-6 tw-mb-3">
                                        <div style="border:2px solid <?= $cardBorder; ?>;background:<?= $cardBg; ?>;border-radius:10px;padding:12px;">
                                            <div class="tw-flex tw-justify-between tw-items-center">
                                                <strong><?= html_escape($tbl->name); ?> <small class="text-muted">(<?= html_escape($tbl->table_code); ?>)</small></strong>
                                                <span class="label <?= $isOccupied ? 'label-primary' : ($tbl->status === 'reserved' ? 'label-warning' : 'label-success'); ?>">
                                                    <?= $isOccupied ? 'Occupied' : ucfirst($tbl->status); ?>
                                                </span>
                                            </div>
                                            <div class="small text-muted tw-mt-1">
                                                <i class="fa fa-users"></i> <?= (int) $tbl->seats; ?> seats
                                                <?php if ((float) $tbl->min_spend > 0) : ?>
                                                    &middot; Min Spend: <strong><?= q4i_restaurant_money($tbl->min_spend); ?></strong>
                                                <?php endif; ?>
                                            </div>

                                            <?php if (!empty($tbl->active_order)) : ?>
                                                <div class="tw-mt-2 tw-p-2" style="background:#fff;border-radius:6px;border:1px solid #dbeafe;">
                                                    <div class="small"><strong>#<?= html_escape($tbl->active_order->order_number); ?></strong> (<?= ucfirst(str_replace('_', ' ', $tbl->active_order->status)); ?>)</div>
                                                    <div class="tw-font-bold text-primary"><?= q4i_restaurant_money($tbl->active_order->total); ?></div>
                                                </div>
                                                <div class="tw-flex tw-gap-1 tw-mt-2">
                                                    <a href="<?= admin_url('q4i_restaurant/pos?order_id=' . (int) $tbl->active_order->id); ?>" class="btn btn-primary btn-xs tw-flex-1">
                                                        Add / Settle
                                                    </a>
                                                    <a href="<?= admin_url('q4i_restaurant/receipt/' . (int) $tbl->active_order->id); ?>" target="_blank" class="btn btn-default btn-xs">
                                                        <i class="fa fa-print"></i>
                                                    </a>
                                                </div>
                                            <?php else : ?>
                                                <div class="tw-flex tw-gap-1 tw-mt-3">
                                                    <a href="<?= admin_url('q4i_restaurant/pos?table_id=' . (int) $tbl->id); ?>" class="btn btn-success btn-xs tw-flex-1">
                                                        <i class="fa fa-plus"></i> Open Table
                                                    </a>
                                                    <a href="<?= admin_url('q4i_restaurant/print_qr/' . (int) $tbl->id); ?>" target="_blank" class="btn btn-default btn-xs" title="Table QR">
                                                        <i class="fa fa-qrcode"></i>
                                                    </a>
                                                    <a href="<?= html_escape($qrUrl); ?>" target="_blank" class="btn btn-default btn-xs" title="Preview QR Menu">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <?php if (staff_can('delete', 'q4i_restaurant')) : ?>
                                                        <a href="<?= admin_url('q4i_restaurant/delete_table/' . (int) $tbl->id); ?>" class="btn btn-danger btn-xs _delete" title="Delete">
                                                            <i class="fa fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Add Table & Floor Zone Forms -->
            <div class="col-md-4">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Add / Update Table or VIP Booth</h4>
                        <?= form_open(admin_url('q4i_restaurant/save_table')); ?>
                        <div class="form-group">
                            <label>Floor / Zone</label>
                            <select name="zone_id" class="form-control">
                                <?php foreach ($zones as $z) : ?>
                                    <option value="<?= (int) $z->id; ?>"><?= html_escape($z->name); ?> (<?= html_escape($z->zone_type); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>Code *</label>
                                    <input type="text" name="table_code" class="form-control" placeholder="T4 / VIP2" required>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label>Display Name *</label>
                                    <input type="text" name="name" class="form-control" placeholder="Table 4" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Seats</label>
                                    <input type="number" min="1" name="seats" class="form-control" value="4">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>VIP Min Spend (0 = None)</label>
                                    <input type="number" step="100" min="0" name="min_spend" class="form-control" value="0">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Save Table &amp; Generate QR</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Add Floor / Zone</h4>
                        <?= form_open(admin_url('q4i_restaurant/save_zone')); ?>
                        <div class="form-group">
                            <label>Zone Name *</label>
                            <input type="text" name="name" class="form-control" placeholder="Rooftop Terrace / VIP" required>
                        </div>
                        <div class="form-group">
                            <label>Zone Type</label>
                            <select name="zone_type" class="form-control">
                                <option value="dining">Main Dining</option>
                                <option value="patio">Outdoor / Patio</option>
                                <option value="vip_lounge">VIP Lounge</option>
                                <option value="bar">Bar Counter</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-default btn-block">Add Zone</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
