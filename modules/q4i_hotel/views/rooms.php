<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'rooms'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-7">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Room Categories &amp; Short-Let Unit Tiers</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Category</th><th>Weekday / Weekend</th><th>Cleaning / Caution</th><th>Units</th></tr></thead>
                                <tbody>
                                    <?php foreach ($room_types as $rt) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($rt->name); ?></strong> (Max <?= (int) $rt->max_guests; ?> guests)<br>
                                                <small class="text-muted"><?= html_escape(implode(', ', $rt->amenities)); ?></small>
                                            </td>
                                            <td>
                                                <?= q4i_hotel_money($rt->base_rate); ?> /night<br>
                                                <small class="text-muted">Wknd: <?= $rt->weekend_rate ? q4i_hotel_money($rt->weekend_rate) : ('+' . (float) $settings['weekend_multiplier_pct'] . '%'); ?></small>
                                            </td>
                                            <td class="small">Clean: <?= q4i_hotel_money($rt->cleaning_fee); ?><br>Caution: <?= q4i_hotel_money($rt->caution_deposit); ?></td>
                                            <td><span class="label label-primary"><?= (int) $rt->total_units; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Physical Rooms, Doors &amp; Wi-Fi Credentials</h4>
                        <div class="table-responsive">
                            <table class="table table-condensed">
                                <thead><tr><th>Room / Unit</th><th>Category</th><th>Wi-Fi / Smart Door Code</th><th>Status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($rooms as $rm) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($rm->room_number); ?></strong><br><small class="text-muted"><?= html_escape($rm->floor_label); ?></small></td>
                                            <td><?= html_escape($rm->type_name); ?></td>
                                            <td class="small">Wi-Fi: <?= html_escape($rm->wifi_ssid); ?> / <code><?= html_escape($rm->wifi_password); ?></code><br>Door PIN: <code><?= html_escape($rm->door_code); ?></code></td>
                                            <td>
                                                <span class="label label-info"><?= strtoupper($rm->occupancy_status); ?></span>
                                                <span class="label <?= $rm->housekeeping_status === 'clean' ? 'label-success' : 'label-danger'; ?>"><?= strtoupper($rm->housekeeping_status); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Add Room / Short-Let Unit</h4>
                        <?= form_open(admin_url('q4i_hotel/save_room')); ?>
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="room_type_id" class="form-control">
                                <?php foreach ($room_types as $rt) : ?>
                                    <option value="<?= (int) $rt->id; ?>"><?= html_escape($rt->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Room / Unit # *</label><input type="text" name="room_number" class="form-control" placeholder="103 / APT-B" required></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Floor / Wing</label><input type="text" name="floor_label" class="form-control" value="1st Floor"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-xs-4"><div class="form-group"><label>Wi-Fi SSID</label><input type="text" name="wifi_ssid" class="form-control" value="Q4I-Guest"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>Wi-Fi Pass</label><input type="text" name="wifi_password" class="form-control"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>Door PIN</label><input type="text" name="door_code" class="form-control" placeholder="1234#"></div></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Add Physical Room / Unit</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Create Room Tier / Short-Let Package</h4>
                        <?= form_open_multipart(admin_url('q4i_hotel/save_room_type')); ?>
                        <div class="form-group"><label>Tier Name *</label><input type="text" name="name" class="form-control" placeholder="2-Bed Short-Let Penthouse" required></div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Weekday Rate *</label><input type="number" name="base_rate" class="form-control" value="45000" required></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Weekend Rate (Opt)</label><input type="number" name="weekend_rate" class="form-control" placeholder="Auto % if empty"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-xs-4"><div class="form-group"><label>Cleaning Fee</label><input type="number" name="cleaning_fee" class="form-control" value="0"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>Caution Dep.</label><input type="number" name="caution_deposit" class="form-control" value="0"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>Max Guests</label><input type="number" name="max_guests" class="form-control" value="2"></div></div>
                        </div>
                        <div class="form-group"><label>Amenities (comma-separated)</label><input type="text" name="amenities" class="form-control" value="Wi-Fi, 24/7 Power, Smart TV, AC"></div>
                        <div class="form-group"><label>Room Photo (Optional)</label><input type="file" name="image" class="form-control" accept="image/*"></div>
                        <button type="submit" class="btn btn-default btn-block">Save Room Category</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
