<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'supply_chain'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <?php if (!empty($expiring_batches)) : ?>
                <div class="col-md-12 tw-mb-3">
                    <div class="alert alert-warning tw-mb-0">
                        <strong><i class="fa fa-clock tw-mr-1"></i>FEFO Expiry Alert (Next 7 Days):</strong>
                        <?php foreach ($expiring_batches as $eb) : ?>
                            <span class="label label-danger tw-mr-1">
                                <?= html_escape($eb->batch_code); ?> (<?= html_escape($eb->item_name ?: '#' . $eb->commodity_id); ?>) Exp: <?= html_escape($eb->expiry_date); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- PROCUREMENT & BLIND-COUNT RECEIVING + KITCHEN YIELD -->
            <div class="col-md-4 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-truck-loading text-primary tw-mr-1"></i>Strong Room Purchase Request
                        </h4>
                        <?= form_open(admin_url('q4i_restaurant/create_procure')); ?>
                            <div class="form-group">
                                <label>Receiving Location (Strong Room Hub / Branch) *</label>
                                <select name="branch_id" class="form-control" required>
                                    <?php foreach ($branches as $b) : ?>
                                        <option value="<?= (int) $b->id; ?>" <?= $b->is_hub_strong_room ? 'selected' : ''; ?>>
                                            <?= html_escape($b->name); ?> (<?= html_escape($b->branch_code); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Warehouse Commodity *</label>
                                <select name="commodity_id" class="form-control" required>
                                    <option value="">-- Select Stock Item --</option>
                                    <?php foreach ($warehouse_items as $wi) : ?>
                                        <option value="<?= (int) $wi->id; ?>"><?= html_escape($wi->description); ?> (<?= html_escape($wi->commodity_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-xs-6 form-group">
                                    <label>Ordered Qty *</label>
                                    <input type="number" step="0.01" name="ordered_qty" class="form-control" required min="0.01">
                                </div>
                                <div class="col-xs-6 form-group">
                                    <label>Unit Cost (NGN)</label>
                                    <input type="number" step="0.01" name="unit_cost" class="form-control" value="0">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-xs-7 form-group">
                                    <label>Vendor / Market Supplier</label>
                                    <input type="text" name="vendor_name" class="form-control" placeholder="e.g. Mile 12 Agro Hub">
                                </div>
                                <div class="col-xs-5 form-group">
                                    <label>Urgency</label>
                                    <select name="urgency" class="form-control">
                                        <option value="normal">Normal</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Notes / Justification</label>
                                <input type="text" name="purpose" class="form-control" placeholder="Weekly hub replenishment">
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Submit Purchase Batch</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <!-- MULTI-UOM CONVERSION CONFIG -->
                <?php if (!$hide_cost_blind) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-scale-balanced text-success tw-mr-1"></i>Bulk-to-Recipe Unit Converter
                        </h4>
                        <p class="small text-muted">Converts Buying Units (e.g. 50kg Bag) into exact Recipe Units (50,000 Grams) for automatic BOM COGS &amp; stock deduction.</p>
                        <?= form_open(admin_url('q4i_restaurant/save_uom_rule')); ?>
                            <div class="form-group">
                                <label>Ingredient *</label>
                                <select name="commodity_id" class="form-control input-sm" required>
                                    <?php foreach ($warehouse_items as $wi) : ?>
                                        <option value="<?= (int) $wi->id; ?>"><?= html_escape($wi->description); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-xs-4 form-group"><label>Buy Unit</label><input type="text" name="buying_unit_name" class="form-control input-sm" value="50kg Bag"></div>
                                <div class="col-xs-4 form-group"><label>Count Unit</label><input type="text" name="counting_unit_name" class="form-control input-sm" value="Bag"></div>
                                <div class="col-xs-4 form-group"><label>Recipe Unit</label><input type="text" name="recipe_unit_name" class="form-control input-sm" value="Grams"></div>
                            </div>
                            <div class="row">
                                <div class="col-xs-6 form-group"><label>Recipe Units / Buy Unit *</label><input type="number" step="0.01" name="buy_to_recipe_factor" class="form-control input-sm" value="50000"></div>
                                <div class="col-xs-6 form-group"><label>Agreed Contract Price</label><input type="number" step="0.01" name="agreed_vendor_price" class="form-control input-sm" value="0"></div>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm btn-block">Save UOM &amp; Contract Price</button>
                        <?= form_close(); ?>

                        <?php if (!empty($unit_mappings)) : ?>
                            <table class="table table-condensed tw-mt-3">
                                <thead><tr><th>Item</th><th>Rule</th><th class="text-right">Agreed Cost</th></tr></thead>
                                <tbody>
                                    <?php foreach ($unit_mappings as $um) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($um->item_name ?: '#' . $um->commodity_id); ?></strong></td>
                                            <td><small>1 <?= html_escape($um->buying_unit_name); ?> = <?= number_format((float) $um->buy_to_recipe_factor, 0); ?> <?= html_escape($um->recipe_unit_name); ?></small></td>
                                            <td class="text-right"><?= q4i_restaurant_money($um->agreed_vendor_price); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT COLUMN: BLIND RECEIVING, KITCHEN YIELD & INTER-BRANCH WAYBILLS -->
            <div class="col-md-8 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            Procurement Batches, Blind Receiving &amp; Butcher/Kitchen Yield
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed">
                                <thead>
                                    <tr>
                                        <th>Batch / Hub</th>
                                        <th>Item / Vendor</th>
                                        <?php if (!$hide_cost_blind) : ?><th class="text-right">Ordered / Cost</th><?php endif; ?>
                                        <th>Received / Yield</th>
                                        <th>Workflow Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($procurements)) : ?>
                                        <tr><td colspan="<?= $hide_cost_blind ? 4 : 5; ?>" class="text-center text-muted">No procurement batches yet.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($procurements as $pr) : ?>
                                            <tr>
                                                <td>
                                                    <strong><?= html_escape($pr->batch_code); ?></strong>
                                                    <br><small class="text-muted"><?= html_escape($pr->branch_name); ?></small>
                                                    <br><span class="label label-info"><?= html_escape(strtoupper($pr->step_stage)); ?></span>
                                                </td>
                                                <td>
                                                    <strong><?= html_escape($pr->item_name ?: 'Item #' . $pr->commodity_id); ?></strong>
                                                    <br><small class="text-muted"><?= html_escape($pr->vendor_name ?: 'Direct Supplier'); ?></small>
                                                    <?php if (!empty($pr->purpose) && stripos($pr->purpose, 'PRICE VARIANCE') !== false) : ?>
                                                        <div class="text-danger small"><strong><?= html_escape($pr->purpose); ?></strong></div>
                                                    <?php endif; ?>
                                                </td>
                                                <?php if (!$hide_cost_blind) : ?>
                                                    <td class="text-right">
                                                        <?= number_format((float) $pr->ordered_qty, 2); ?>
                                                        <br><small><?= q4i_restaurant_money($pr->unit_cost); ?>/u</small>
                                                    </td>
                                                <?php endif; ?>
                                                <td>
                                                    Blind Count: <strong><?= number_format((float) $pr->blind_received_qty, 2); ?></strong>
                                                    <?php if (!empty($pr->expiry_date)) : ?>
                                                        <br><small class="text-warning">Exp: <?= html_escape($pr->expiry_date); ?></small>
                                                    <?php endif; ?>
                                                    <?php if ((float) $pr->raw_weight_kg > 0) : ?>
                                                        <br><small class="text-success">Yield: <?= number_format((float) $pr->yield_pct, 1); ?>% (<?= number_format((float) $pr->usable_yield_kg, 2); ?>/<?= number_format((float) $pr->raw_weight_kg, 2); ?> kg)</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($pr->step_stage === 'requested' && !$hide_cost_blind) : ?>
                                                        <?= form_open(admin_url('q4i_restaurant/approve_procure/' . (int) $pr->id), ['class' => 'tw-mb-1']); ?>
                                                            <button type="submit" class="btn btn-xs btn-info">Approve PO</button>
                                                        <?= form_close(); ?>
                                                    <?php elseif (in_array($pr->step_stage, ['approved', 'requested'], true)) : ?>
                                                        <?= form_open(admin_url('q4i_restaurant/receive_blind_procure/' . (int) $pr->id), ['class' => 'tw-mb-1']); ?>
                                                            <input type="number" step="0.01" name="blind_received_qty" class="form-control input-sm tw-mb-1" required placeholder="Physical Blind Count">
                                                            <input type="date" name="expiry_date" class="form-control input-sm tw-mb-1" title="Expiry Date">
                                                            <button type="submit" class="btn btn-xs btn-primary btn-block">Confirm Blind Receive</button>
                                                        <?= form_close(); ?>
                                                    <?php elseif ($pr->step_stage === 'received_blind') : ?>
                                                        <?= form_open(admin_url('q4i_restaurant/record_kitchen_yield/' . (int) $pr->id)); ?>
                                                            <input type="number" step="0.01" name="raw_weight_kg" class="form-control input-sm tw-mb-1" placeholder="Raw Kg" required>
                                                            <input type="number" step="0.01" name="usable_yield_kg" class="form-control input-sm tw-mb-1" placeholder="Usable Yield Kg" required>
                                                            <button type="submit" class="btn btn-xs btn-success btn-block">Log Prep Yield</button>
                                                        <?= form_close(); ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- INTER-BRANCH WAYBILL TRANSFERS & MAIN-TO-WIP ISSUE -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-route text-primary tw-mr-1"></i>Inter-Branch Waybill Transfers (Strong Room &harr; Branches)
                        </h4>
                        <?= form_open(admin_url('q4i_restaurant/create_waybill'), ['class' => 'well well-sm']); ?>
                            <div class="row">
                                <div class="col-sm-3">
                                    <label class="small">From Branch/Hub</label>
                                    <select name="from_branch_id" class="form-control input-sm" required>
                                        <?php foreach ($branches as $b) : ?>
                                            <option value="<?= (int) $b->id; ?>" <?= $b->is_hub_strong_room ? 'selected' : ''; ?>><?= html_escape($b->name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-3">
                                    <label class="small">To Destination</label>
                                    <select name="to_branch_id" class="form-control input-sm" required>
                                        <?php foreach ($branches as $b) : if ($b->is_hub_strong_room) continue; ?>
                                            <option value="<?= (int) $b->id; ?>"><?= html_escape($b->name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-3">
                                    <label class="small">Item</label>
                                    <select name="commodity_id" class="form-control input-sm" required>
                                        <?php foreach ($warehouse_items as $wi) : ?>
                                            <option value="<?= (int) $wi->id; ?>"><?= html_escape($wi->description); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-1">
                                    <label class="small">Qty</label>
                                    <input type="number" step="0.01" name="qty_requested" class="form-control input-sm" required min="0.01">
                                </div>
                                <div class="col-sm-2 tw-pt-4">
                                    <button type="submit" class="btn btn-primary btn-sm btn-block tw-mt-1">Issue Request</button>
                                </div>
                            </div>
                        <?= form_close(); ?>

                        <?php if (!empty($transfers)) : ?>
                            <table class="table table-bordered table-condensed">
                                <thead><tr><th>Waybill</th><th>Route</th><th class="text-right">Value</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($transfers as $tr) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($tr->waybill_no); ?></strong></td>
                                            <td><code><?= html_escape($tr->from_code); ?></code> &rarr; <code><?= html_escape($tr->to_code); ?></code></td>
                                            <td class="text-right"><?= q4i_restaurant_money($tr->transfer_value); ?></td>
                                            <td>
                                                <span class="label label-<?= $tr->status === 'received' ? 'success' : ($tr->status === 'disputed' ? 'danger' : 'warning'); ?>">
                                                    <?= html_escape(strtoupper($tr->status)); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($tr->status === 'requested') : ?>
                                                    <?= form_open(admin_url('q4i_restaurant/approve_waybill/' . (int) $tr->id)); ?>
                                                        <button type="submit" class="btn btn-xs btn-info">Approve</button>
                                                    <?= form_close(); ?>
                                                <?php elseif ($tr->status === 'approved') : ?>
                                                    <?= form_open(admin_url('q4i_restaurant/issue_waybill/' . (int) $tr->id)); ?>
                                                        <button type="submit" class="btn btn-xs btn-warning">Dispatch Waybill</button>
                                                    <?= form_close(); ?>
                                                <?php elseif ($tr->status === 'in_transit') : ?>
                                                    <?= form_open(admin_url('q4i_restaurant/receive_waybill/' . (int) $tr->id)); ?>
                                                        <button type="submit" class="btn btn-xs btn-success">Confirm Full Receipt &amp; Post GL</button>
                                                    <?= form_close(); ?>
                                                <?php elseif ((int) $tr->gl_journal_id > 0) : ?>
                                                    <small class="text-muted">GL #<?= (int) $tr->gl_journal_id; ?></small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                        <hr>
                        <h5 class="tw-font-bold">Daily Kitchen Prep Issue (Branch Main Store &rarr; Kitchen WIP Store)</h5>
                        <?= form_open(admin_url('q4i_restaurant/issue_to_wip'), ['class' => 'form-inline']); ?>
                            <select name="branch_id" class="form-control input-sm" required>
                                <?php foreach ($branches as $b) : if ($b->is_hub_strong_room) continue; ?>
                                    <option value="<?= (int) $b->id; ?>"><?= html_escape($b->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="commodity_id" class="form-control input-sm" required>
                                <?php foreach ($warehouse_items as $wi) : ?>
                                    <option value="<?= (int) $wi->id; ?>"><?= html_escape($wi->description); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" step="0.01" name="qty" class="form-control input-sm" placeholder="Qty" required min="0.01">
                            <button type="submit" class="btn btn-default btn-sm">Transfer to Kitchen WIP</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
