<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'menu'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- Menu Dishes Table -->
            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Dishes, Drinks &amp; Kitchen Items</h4>
                            <button type="button" class="btn btn-primary btn-sm" onclick="q4iOpenNewItemModal()">
                                <i class="fa fa-plus"></i> Add Menu Item
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Dish / Item</th>
                                        <th>Category / Station</th>
                                        <th>Price</th>
                                        <th>Portions / Recipe</th>
                                        <th>Available</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $it) :
                                        $recs = $recipes_by_item[(int) $it->id] ?? [];
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="tw-flex tw-items-center tw-gap-2">
                                                    <?php if (!empty($it->image_url)) : ?>
                                                        <img src="<?= html_escape($it->image_url); ?>" alt="" style="width:42px;height:42px;object-fit:cover;border-radius:6px;">
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?= html_escape($it->name); ?></strong>
                                                        <?php if ($it->sku) : ?><br><small class="text-muted"><?= html_escape($it->sku); ?></small><?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?= html_escape($it->category_name ?: 'Uncategorized'); ?><br>
                                                <span class="label label-info"><?= strtoupper($it->station); ?></span>
                                            </td>
                                            <td><strong><?= q4i_restaurant_money($it->price); ?></strong></td>
                                            <td>
                                                <?php if ((int) $it->track_portion_stock === 1) : ?>
                                                    <span class="label <?= (int) $it->portion_stock <= (int) $it->low_stock_threshold ? 'label-danger' : 'label-default'; ?>">
                                                        <?= (int) $it->portion_stock; ?> portions
                                                    </span>
                                                <?php else : ?>
                                                    <span class="text-muted small">Unlimited</span>
                                                <?php endif; ?>
                                                <?php if (!empty($recs)) : ?>
                                                    <br><small class="text-success"><?= count($recs); ?> BOM ingredients</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button type="button"
                                                        class="btn btn-xs <?= (int) $it->is_available === 1 ? 'btn-success' : 'btn-default'; ?>"
                                                        onclick="q4iToggleAvail(<?= (int) $it->id; ?>, this)">
                                                    <?= (int) $it->is_available === 1 ? 'Available' : 'Sold Out'; ?>
                                                </button>
                                            </td>
                                            <td class="tw-whitespace-nowrap">
                                                <button type="button" class="btn btn-default btn-xs" onclick='q4iEditItem(<?= json_encode($it); ?>)'>
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                                <?php if ($warehouse_ready) : ?>
                                                    <button type="button" class="btn btn-info btn-xs" onclick='q4iOpenRecipeModal(<?= (int) $it->id; ?>, <?= json_encode($it->name); ?>, <?= json_encode($recs); ?>)' title="Warehouse Recipe BOM">
                                                        <i class="fa fa-cubes"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (staff_can('delete', 'q4i_restaurant')) : ?>
                                                    <a href="<?= admin_url('q4i_restaurant/delete_item/' . (int) $it->id); ?>" class="btn btn-danger btn-xs _delete">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Categories Sidebar -->
            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Menu Categories</h4>
                        <?= form_open(admin_url('q4i_restaurant/save_category')); ?>
                        <div class="form-group">
                            <label>Category Name *</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Soups & Swallow" required>
                        </div>
                        <div class="form-group">
                            <label>Default Kitchen Station</label>
                            <select name="default_station" class="form-control">
                                <option value="kitchen">Main Kitchen</option>
                                <option value="grill">Grill &amp; Suya</option>
                                <option value="bar">Bar &amp; Drinks</option>
                                <option value="bakery">Bakery</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-default btn-block"><i class="fa fa-plus"></i> Add Category</button>
                        <?= form_close(); ?>

                        <ul class="list-group tw-mt-4 tw-mb-0">
                            <?php foreach ($categories as $cat) : ?>
                                <li class="list-group-item tw-flex tw-justify-between tw-items-center">
                                    <span><?= html_escape($cat->name); ?></span>
                                    <span class="label label-info"><?= strtoupper($cat->default_station); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Menu Item Modal -->
<div class="modal fade" id="q4iItemModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <?= form_open_multipart(admin_url('q4i_restaurant/save_item')); ?>
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="q4iItemModalTitle">Add Menu Item</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="q4i_mi_id" value="0">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Dish / Drink Name *</label>
                            <input type="text" name="name" id="q4i_mi_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category_id" id="q4i_mi_category" class="form-control" required>
                                <?php foreach ($categories as $c) : ?>
                                    <option value="<?= (int) $c->id; ?>"><?= html_escape($c->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Station</label>
                            <select name="station" id="q4i_mi_station" class="form-control">
                                <option value="kitchen">Main Kitchen</option>
                                <option value="grill">Grill &amp; Suya</option>
                                <option value="bar">Bar &amp; Drinks</option>
                                <option value="bakery">Bakery</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Selling Price *</label>
                            <input type="number" step="0.01" min="0" name="price" id="q4i_mi_price" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Cost Price</label>
                            <input type="number" step="0.01" min="0" name="cost_price" id="q4i_mi_cost" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Prep Minutes</label>
                            <input type="number" min="1" name="prep_minutes" id="q4i_mi_prep" class="form-control" value="15">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>SKU</label>
                            <input type="text" name="sku" id="q4i_mi_sku" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="checkbox checkbox-primary tw-mt-4">
                            <input type="checkbox" name="track_portion_stock" id="q4i_mi_track" value="1">
                            <label for="q4i_mi_track">Track Daily Portion Stock</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Portions In Stock</label>
                            <input type="number" min="0" name="portion_stock" id="q4i_mi_stock" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Dish Image (Optional)</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" id="q4i_mi_desc" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Modifiers JSON (Optional — Protein / Spice Add-ons)</label>
                            <textarea name="modifiers_json" id="q4i_mi_mods" class="form-control" rows="2" placeholder='[{"name":"Spice","options":[{"label":"Mild","price":0},{"label":"Extra Hot","price":0}]}]'></textarea>
                        </div>
                    </div>
                </div>

                <div class="tw-flex tw-flex-wrap tw-gap-4">
                    <div class="checkbox checkbox-primary">
                        <input type="checkbox" name="is_available" id="q4i_mi_avail" value="1" checked>
                        <label for="q4i_mi_avail">Currently Available</label>
                    </div>
                    <div class="checkbox checkbox-primary">
                        <input type="checkbox" name="show_on_qr" id="q4i_mi_qr" value="1" checked>
                        <label for="q4i_mi_qr">Show on Public QR Menu</label>
                    </div>
                    <div class="checkbox checkbox-primary">
                        <input type="checkbox" name="is_bottle_eligible" id="q4i_mi_bottle" value="1">
                        <label for="q4i_mi_bottle">Lounge Bottle-Custody Eligible</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary">Save Menu Item</button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<?php if ($warehouse_ready) : ?>
<!-- Warehouse Ingredient Recipe BOM Modal -->
<div class="modal fade" id="q4iRecipeModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <?= form_open(admin_url('q4i_restaurant/save_recipe')); ?>
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Warehouse Ingredient Recipe (BOM) — <span id="q4iRecTitle"></span></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" name="menu_item_id" id="q4iRecItemId" value="0">
                <p class="small text-muted">Ingredients below auto-deduct from Q4I Warehouse whenever Warehouse BOM stock mode is active.</p>
                <div id="q4iRecipeRows"></div>
                <button type="button" class="btn btn-default btn-sm tw-mt-2" onclick="q4iAddRecipeRow()">
                    <i class="fa fa-plus"></i> Add Ingredient Row
                </button>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Save Recipe BOM</button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php init_tail(); ?>
<script>
const Q4I_WH_ITEMS = <?= json_encode($warehouse_items); ?>;
const Q4I_WH_LIST  = <?= json_encode($warehouses); ?>;

function q4iToggleAvail(id, btn) {
    $.post(admin_url + 'q4i_restaurant/toggle_availability/' + id, {}).done(function(res) {
        if (res.ok) {
            $(btn).toggleClass('btn-success', res.is_available === 1).toggleClass('btn-default', res.is_available !== 1)
                .text(res.is_available === 1 ? 'Available' : 'Sold Out');
        }
    });
}

function q4iOpenNewItemModal() {
    $('#q4iItemModalTitle').text('Add Menu Item');
    $('#q4i_mi_id').val(0);
    $('#q4i_mi_name, #q4i_mi_sku, #q4i_mi_desc, #q4i_mi_mods').val('');
    $('#q4i_mi_price').val('');
    $('#q4i_mi_cost, #q4i_mi_stock').val('0');
    $('#q4i_mi_prep').val('15');
    $('#q4i_mi_track, #q4i_mi_bottle').prop('checked', false);
    $('#q4i_mi_avail, #q4i_mi_qr').prop('checked', true);
    $('#q4iItemModal').modal('show');
}

function q4iEditItem(it) {
    $('#q4iItemModalTitle').text('Edit Menu Item');
    $('#q4i_mi_id').val(it.id);
    $('#q4i_mi_name').val(it.name);
    $('#q4i_mi_category').val(it.category_id);
    $('#q4i_mi_station').val(it.station);
    $('#q4i_mi_price').val(it.price);
    $('#q4i_mi_cost').val(it.cost_price);
    $('#q4i_mi_prep').val(it.prep_minutes);
    $('#q4i_mi_sku').val(it.sku || '');
    $('#q4i_mi_stock').val(it.portion_stock || 0);
    $('#q4i_mi_desc').val(it.description || '');
    $('#q4i_mi_mods').val(it.modifiers_json || '');
    $('#q4i_mi_track').prop('checked', Number(it.track_portion_stock) === 1);
    $('#q4i_mi_avail').prop('checked', Number(it.is_available) === 1);
    $('#q4i_mi_qr').prop('checked', Number(it.show_on_qr) === 1);
    $('#q4i_mi_bottle').prop('checked', Number(it.is_bottle_eligible) === 1);
    $('#q4iItemModal').modal('show');
}

function q4iOpenRecipeModal(itemId, itemName, existingRows) {
    $('#q4iRecTitle').text(itemName);
    $('#q4iRecItemId').val(itemId);
    $('#q4iRecipeRows').empty();
    if (existingRows && existingRows.length) {
        existingRows.forEach(r => q4iAddRecipeRow(r));
    } else {
        q4iAddRecipeRow({});
    }
    $('#q4iRecipeModal').modal('show');
}

function q4iAddRecipeRow(data) {
    data = data || {};
    let itemOpts = '<option value="0">-- Select Warehouse Item --</option>';
    Q4I_WH_ITEMS.forEach(w => {
        const sel = Number(w.id) === Number(data.warehouse_item_id || 0) ? 'selected' : '';
        itemOpts += '<option value="' + w.id + '" ' + sel + '>' + $('<div>').text(w.description).html() + '</option>';
    });
    let whOpts = '<option value="0">Auto (Any Warehouse)</option>';
    Q4I_WH_LIST.forEach(wh => {
        const sel = Number(wh.warehouse_id) === Number(data.warehouse_id || 0) ? 'selected' : '';
        whOpts += '<option value="' + wh.warehouse_id + '" ' + sel + '>' + $('<div>').text(wh.warehouse_name).html() + '</option>';
    });
    const html = '<div class="row tw-mb-2 q4i-rec-row">' +
        '<div class="col-sm-4"><select name="warehouse_item_id[]" class="form-control input-sm">' + itemOpts + '</select></div>' +
        '<div class="col-sm-3"><select name="warehouse_id[]" class="form-control input-sm">' + whOpts + '</select></div>' +
        '<div class="col-sm-2"><input type="number" step="0.0001" min="0" name="qty_per_portion[]" class="form-control input-sm" value="' + (data.qty_per_portion || '1.0000') + '" placeholder="Qty"></div>' +
        '<div class="col-sm-2"><input type="text" name="unit_label[]" class="form-control input-sm" value="' + $('<div>').text(data.unit_label || '').html() + '" placeholder="kg / ml / pc"></div>' +
        '<div class="col-sm-1"><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest(\'.q4i-rec-row\').remove()">&times;</button></div>' +
        '</div>';
    $('#q4iRecipeRows').append(html);
}
</script>
