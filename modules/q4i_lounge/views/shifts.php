<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'shifts'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <?php if ($active_shift) : ?>
                            <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                                <div>
                                    <h4 class="tw-my-0 tw-font-bold">
                                        Shift #<?= html_escape($active_shift->shift_code); ?> — <?= html_escape($active_shift->bartender_name); ?>
                                    </h4>
                                    <small class="text-muted"><?= html_escape($active_shift->bar_station); ?> · Opened <?= date('d M H:i', strtotime($active_shift->opened_at)); ?></small>
                                </div>
                                <div class="tw-flex tw-gap-2">
                                    <?php if ($rest_available && $active_shift->status === 'open') : ?>
                                        <a href="<?= admin_url('q4i_lounge/sync_shift_sales/' . (int) $active_shift->id); ?>" class="btn btn-info btn-xs">
                                            <i class="fa fa-refresh"></i> Sync POS Bar Sales
                                        </a>
                                    <?php endif; ?>
                                    <span class="label <?= $active_shift->status === 'open' ? 'label-success' : 'label-default'; ?>"><?= strtoupper($active_shift->status); ?></span>
                                </div>
                            </div>

                            <?= form_open(admin_url('q4i_lounge/close_shift/' . (int) $active_shift->id)); ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed">
                                    <thead>
                                        <tr>
                                            <th>Bottle / Drink</th>
                                            <th>Price</th>
                                            <th>Opening</th>
                                            <th>Restocked</th>
                                            <th>POS Sold</th>
                                            <th>Expected</th>
                                            <th>Actual Count</th>
                                            <th>Variance Value</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($active_shift->items as $it) : ?>
                                            <tr>
                                                <td>
                                                    <input type="hidden" name="item_id[]" value="<?= (int) $it->id; ?>">
                                                    <strong><?= html_escape($it->drink_name); ?></strong>
                                                </td>
                                                <td><?= q4i_lounge_money($it->unit_price); ?></td>
                                                <td><input type="number" step="0.1" name="opening_qty[]" class="form-control input-sm" style="width:70px;" value="<?= (float) $it->opening_qty; ?>"></td>
                                                <td><input type="number" step="0.1" name="added_qty[]" class="form-control input-sm" style="width:70px;" value="<?= (float) $it->added_qty; ?>"></td>
                                                <td><input type="number" step="0.1" name="pos_sold_qty[]" class="form-control input-sm" style="width:70px;" value="<?= (float) $it->pos_sold_qty; ?>"></td>
                                                <td><strong><?= (float) $it->expected_closing; ?></strong></td>
                                                <td><input type="number" step="0.1" name="actual_closing[]" class="form-control input-sm" style="width:75px;" value="<?= (float) $it->actual_closing; ?>"></td>
                                                <td>
                                                    <span class="<?= (float) $it->variance_value < 0 ? 'text-danger tw-font-bold' : 'text-success'; ?>">
                                                        <?= q4i_lounge_money($it->variance_value); ?> (<?= (float) $it->variance_qty; ?>)
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="row tw-mt-3">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Actual Drawer Cash Counted</label>
                                        <input type="number" step="0.01" name="cash_counted" class="form-control" value="<?= (float) $active_shift->cash_counted; ?>">
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label>Audit / Breakage Notes</label>
                                        <input type="text" name="notes" class="form-control" value="<?= html_escape($active_shift->notes); ?>" placeholder="Comp pours, broken glass, etc.">
                                    </div>
                                </div>
                            </div>

                            <div class="tw-flex tw-justify-between tw-items-center">
                                <div>
                                    Net Stock Variance Value:
                                    <strong class="<?= (float) $active_shift->variance_value < 0 ? 'text-danger' : 'text-success'; ?>">
                                        <?= q4i_lounge_money($active_shift->variance_value); ?>
                                    </strong>
                                </div>
                                <button type="submit" class="btn btn-primary">Calculate Variance &amp; Close Shift</button>
                            </div>
                            <?= form_close(); ?>
                        <?php else : ?>
                            <p class="text-muted text-center tw-py-8">No bartender shift opened yet. Open a shift on the right to start pour-variance tracking.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Open New Bar Shift</h4>
                        <?= form_open(admin_url('q4i_lounge/open_shift')); ?>
                        <div class="form-group">
                            <label>Bartender Name *</label>
                            <input type="text" name="bartender_name" class="form-control" placeholder="e.g. Chinedu" required>
                        </div>
                        <div class="form-group">
                            <label>Bar Station</label>
                            <input type="text" name="bar_station" class="form-control" value="Main Bar">
                        </div>
                        <p class="small text-muted">
                            <?= $rest_available ? 'Active Bar drinks from Q4I Restaurant auto-load on shift open.' : 'Add starter bottle/drink rows below or enter opening bottles.'; ?>
                        </p>
                        <div class="row tw-mb-2">
                            <div class="col-xs-5"><input type="text" name="drink_name[]" class="form-control input-sm" placeholder="Custom Bottle (opt)"></div>
                            <div class="col-xs-3"><input type="number" step="0.1" name="opening_qty[]" class="form-control input-sm" placeholder="Qty"></div>
                            <div class="col-xs-4"><input type="number" step="100" name="unit_price[]" class="form-control input-sm" placeholder="Price"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-play"></i> Start Shift</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h5 class="tw-mt-0 tw-font-bold">Recent Bar Shifts</h5>
                        <ul class="list-group tw-mb-0">
                            <?php foreach ($shifts as $sh) : ?>
                                <li class="list-group-item">
                                    <a href="<?= admin_url('q4i_lounge/shifts?shift_id=' . (int) $sh->id); ?>">
                                        <strong><?= html_escape($sh->shift_code); ?></strong> — <?= html_escape($sh->bartender_name); ?>
                                    </a>
                                    <span class="label <?= $sh->status === 'open' ? 'label-success' : 'label-default'; ?> pull-right"><?= strtoupper($sh->status); ?></span>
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
