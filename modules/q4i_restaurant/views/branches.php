<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'branches'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12 tw-mb-3">
                <form method="get" class="form-inline">
                    <label class="tw-mr-2"><strong>P&amp;L Period:</strong></label>
                    <input type="date" name="date_from" class="form-control input-sm" value="<?= html_escape($date_from); ?>">
                    <input type="date" name="date_to" class="form-control input-sm" value="<?= html_escape($date_to); ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Compare Branches</button>
                </form>
            </div>

            <!-- Side-by-Side Unlimited Branch P&L Comparison -->
            <div class="col-md-12 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-chart-line text-primary tw-mr-2"></i>Branch Cost-Center Performance &amp; Diesel/Overhead Control
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Branch (Cost Center)</th>
                                        <th class="text-right">Orders</th>
                                        <th class="text-right">Net Sales</th>
                                        <th class="text-right">Est. COGS (%)</th>
                                        <th class="text-right">Petty Spend</th>
                                        <th class="text-right">Diesel % vs Group</th>
                                        <th class="text-right">Net Operating Profit</th>
                                        <th class="text-right">Imprest Float</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($comparison)) : ?>
                                        <tr><td colspan="9" class="text-center text-muted">No operating branches found yet. Add a branch below.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($comparison as $row) : $b = $row['branch']; ?>
                                            <tr>
                                                <td>
                                                    <strong><?= html_escape($b->name); ?></strong>
                                                    <br><small class="text-muted"><code><?= html_escape($b->branch_code); ?></code> · Cons Tax: <?= number_format((float) $b->consumption_tax_pct, 1); ?>%</small>
                                                </td>
                                                <td class="text-right"><?= (int) $row['order_count']; ?></td>
                                                <td class="text-right"><?= q4i_restaurant_money($row['net_sales']); ?></td>
                                                <td class="text-right">
                                                    <?= q4i_restaurant_money($row['estimated_cogs']); ?>
                                                    <small class="text-muted">(<?= number_format($row['cogs_pct_of_sales'], 1); ?>%)</small>
                                                </td>
                                                <td class="text-right"><?= q4i_restaurant_money($row['petty_expenses_total']); ?></td>
                                                <td class="text-right">
                                                    <?= number_format($row['diesel_pct_of_sales'], 2); ?>%
                                                    <?php if (!empty($row['diesel_anomaly_flag'])) : ?>
                                                        <span class="label label-danger" title="Above group avg <?= number_format($row['group_avg_diesel_pct'], 2); ?>%">HIGH</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-right">
                                                    <strong class="<?= $row['net_operating_profit'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                                        <?= q4i_restaurant_money($row['net_operating_profit']); ?>
                                                    </strong>
                                                </td>
                                                <td class="text-right">
                                                    <?= q4i_restaurant_money($b->imprest_balance); ?>
                                                    <br><small class="text-muted">/ <?= q4i_restaurant_money($b->float_limit); ?></small>
                                                </td>
                                                <td class="text-center">
                                                    <a href="<?= admin_url('q4i_restaurant/switch_branch/' . (int) $b->id); ?>" class="btn btn-xs btn-info">
                                                        Set Active
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unlimited Dynamic Branch Registry & Add New Branch Form -->
            <div class="col-md-5 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-plus-circle text-success tw-mr-1"></i>Add / Update Branch Cost Center
                        </h4>
                        <?= form_open(admin_url('q4i_restaurant/save_branch')); ?>
                            <div class="form-group">
                                <label>Branch Name *</label>
                                <input type="text" name="name" class="form-control" required placeholder="e.g. Victoria Island Express / Abuja Wuse">
                            </div>
                            <div class="row">
                                <div class="col-xs-6 form-group">
                                    <label>Cost-Center Code</label>
                                    <input type="text" name="branch_code" class="form-control" placeholder="Auto from name (e.g. VI_EXP)">
                                </div>
                                <div class="col-xs-6 form-group">
                                    <label>State Consumption Tax (%)</label>
                                    <input type="number" step="0.01" name="consumption_tax_pct" class="form-control" value="5.00">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-xs-6 form-group">
                                    <label>Imprest Petty Cash Float (NGN)</label>
                                    <input type="number" step="1000" name="float_limit" class="form-control" value="200000">
                                </div>
                                <div class="col-xs-6 form-group">
                                    <label>Geofence Radius (meters)</label>
                                    <input type="number" name="geofence_meters" class="form-control" value="150">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-xs-6 form-group">
                                    <label>Latitude</label>
                                    <input type="text" name="latitude" class="form-control" placeholder="e.g. 6.4281">
                                </div>
                                <div class="col-xs-6 form-group">
                                    <label>Longitude</label>
                                    <input type="text" name="longitude" class="form-control" placeholder="e.g. 3.4219">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Approved Branch Wi-Fi IPs (comma-separated)</label>
                                <input type="text" name="allowed_wifi_ips" class="form-control" placeholder="Optional router static IP(s)">
                            </div>
                            <div class="form-group">
                                <label>Street Address</label>
                                <input type="text" name="address" class="form-control" placeholder="Physical restaurant / kitchen address">
                            </div>
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" id="is_hub_strong_room" name="is_hub_strong_room" value="1">
                                <label for="is_hub_strong_room">Central Hub / Strong Room (Procurement &amp; Cold Storage, Non-POS)</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block tw-mt-3">Save Branch &amp; Provision Wallet</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-7 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-building text-primary tw-mr-1"></i>Configured Locations (Unlimited Scaling)
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-condensed table-hover">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Branch Name</th>
                                        <th>Role</th>
                                        <th>Stores (Main / WIP)</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($branches as $br) : ?>
                                        <tr>
                                            <td><code><?= html_escape($br->branch_code); ?></code></td>
                                            <td>
                                                <strong><?= html_escape($br->name); ?></strong>
                                                <?php if (!empty($br->address)) : ?>
                                                    <br><small class="text-muted"><?= html_escape($br->address); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($br->is_hub_strong_room) : ?>
                                                    <span class="label label-warning">Central Strong Room</span>
                                                <?php else : ?>
                                                    <span class="label label-info">Sales Outlet</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><small>Main #<?= (int) $br->warehouse_id; ?> / WIP #<?= (int) $br->wip_warehouse_id; ?></small></td>
                                            <td>
                                                <span class="label label-<?= $br->is_active ? 'success' : 'default'; ?>">
                                                    <?= $br->is_active ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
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
