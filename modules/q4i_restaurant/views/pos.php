<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$venueMode    = $settings['venue_mode'];
$isCounter    = ($venueMode === 'counter');
$isLoungeReady= ($venueMode === 'lounge_ready');
$defaultType  = $preselect_table_id > 0 ? 'dine_in' : ($isCounter ? 'counter' : 'dine_in');
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'pos'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- LEFT: Categories + Touch Dish Grid -->
            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="row tw-mb-3">
                            <div class="col-sm-7">
                                <input type="text" id="q4i-pos-search" class="form-control" placeholder="Search dishes, drinks, or SKU...">
                            </div>
                            <div class="col-sm-5">
                                <select id="q4i-pos-station" class="form-control">
                                    <option value="">All Stations</option>
                                    <option value="kitchen">Main Kitchen</option>
                                    <option value="grill">Grill &amp; Suya</option>
                                    <option value="bar">Bar &amp; Drinks</option>
                                    <option value="bakery">Bakery</option>
                                </select>
                            </div>
                        </div>

                        <!-- Category Pills -->
                        <div class="tw-flex tw-flex-wrap tw-gap-2 tw-mb-3" id="q4i-cat-pills">
                            <button type="button" class="btn btn-primary btn-xs q4i-cat-btn" data-cat="all">All Categories</button>
                            <?php foreach ($categories as $cat) : ?>
                                <button type="button" class="btn btn-default btn-xs q4i-cat-btn" data-cat="<?= (int) $cat->id; ?>">
                                    <i class="fa <?= html_escape($cat->icon ?: 'fa-utensils'); ?>"></i> <?= html_escape($cat->name); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Dish Cards Grid -->
                        <div class="row" id="q4i-pos-grid" style="max-height:680px;overflow-y:auto;">
                            <?php foreach ($items as $item) : ?>
                                <div class="col-sm-4 col-xs-6 tw-mb-3 q4i-dish-col"
                                     data-cat="<?= (int) $item->category_id; ?>"
                                     data-station="<?= html_escape($item->station); ?>"
                                     data-search="<?= html_escape(strtolower($item->name . ' ' . $item->sku)); ?>">
                                    <div class="q4i-dish-card"
                                         onclick='q4iPosSelectItem(<?= (int) $item->id; ?>)'
                                         style="border:1px solid #cbd5e1;border-radius:10px;padding:10px;background:#fff;cursor:pointer;height:100%;transition:0.15s;">
                                        <?php if (!empty($item->image_url)) : ?>
                                            <img src="<?= html_escape($item->image_url); ?>" alt="" style="width:100%;height:88px;object-fit:cover;border-radius:6px;margin-bottom:8px;">
                                        <?php else : ?>
                                            <div style="width:100%;height:60px;background:#f1f5f9;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#0878F8;font-size:20px;margin-bottom:8px;">
                                                <i class="fa <?= $item->station === 'bar' ? 'fa-martini-glass-citrus' : ($item->station === 'grill' ? 'fa-fire' : 'fa-utensils'); ?>"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="tw-font-bold small" style="line-height:1.25;min-height:32px;color:#0f172a;">
                                            <?= html_escape($item->name); ?>
                                        </div>
                                        <div class="tw-flex tw-justify-between tw-items-center tw-mt-2">
                                            <strong class="text-primary"><?= q4i_restaurant_money($item->price); ?></strong>
                                            <?php if ((int) $item->track_portion_stock === 1) : ?>
                                                <span class="label label-warning" title="Portions Left"><?= (int) $item->portion_stock; ?> left</span>
                                            <?php elseif (!empty($item->modifiers)) : ?>
                                                <span class="label label-info">Options</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Active Ticket / Cart & Open Tabs -->
            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <!-- Attach to Open Order OR New Ticket -->
                        <div class="form-group tw-mb-2">
                            <label class="small text-muted">Active Open Orders / Tabs (Optional — Add Round or Settle)</label>
                            <select id="q4i-open-order-switch" class="form-control input-sm" onchange="q4iSwitchOpenOrder(this.value)">
                                <option value="">+ New Order / Fresh Ticket</option>
                                <?php foreach ($open_orders as $oo) : ?>
                                    <option value="<?= (int) $oo->id; ?>" <?= ($active_order && (int) $active_order->id === (int) $oo->id) ? 'selected' : ''; ?>>
                                        #<?= html_escape($oo->order_number); ?>
                                        <?= $oo->table_name ? '— ' . html_escape($oo->table_name) : ($oo->tab_label ? '— ' . html_escape($oo->tab_label) : ''); ?>
                                        (<?= q4i_restaurant_money($oo->total); ?> | Due: <?= q4i_restaurant_money(max(0, $oo->total - $oo->paid_amount)); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($active_order) : ?>
                            <div class="alert alert-info tw-py-2 tw-mb-3">
                                <strong>Editing #<?= html_escape($active_order->order_number); ?></strong>
                                <?php if ($active_order->table_name) : ?> · <?= html_escape($active_order->table_name); ?><?php endif; ?>
                                <?php if ((float) $active_order->min_spend > 0) : ?>
                                    <br><small>VIP Minimum Spend: <?= q4i_restaurant_money($active_order->min_spend); ?></small>
                                <?php endif; ?>
                                <div class="tw-mt-1">
                                    Current Bill: <strong><?= q4i_restaurant_money($active_order->total); ?></strong>
                                    &middot; Paid: <strong><?= q4i_restaurant_money($active_order->paid_amount); ?></strong>
                                    &middot; Balance: <strong class="text-danger"><?= q4i_restaurant_money($active_order->balance_due); ?></strong>
                                </div>
                                <div class="tw-mt-2 tw-flex tw-gap-2">
                                    <button type="button" class="btn btn-success btn-xs" onclick="q4iOpenSettleModal(<?= (int) $active_order->id; ?>, <?= (float) $active_order->balance_due; ?>)">
                                        <i class="fa fa-money-bill"></i> Settle / Split Bill
                                    </button>
                                    <a href="<?= admin_url('q4i_restaurant/receipt/' . (int) $active_order->id); ?>" target="_blank" class="btn btn-default btn-xs">
                                        <i class="fa fa-print"></i> Receipt
                                    </a>
                                    <a href="<?= admin_url('q4i_restaurant/pos'); ?>" class="btn btn-default btn-xs">New Ticket</a>
                                </div>
                            </div>
                        <?php else : ?>
                            <!-- Order Type & Table / VIP Tab Details -->
                            <div class="row">
                                <div class="col-xs-6">
                                    <div class="form-group">
                                        <label class="small">Order Type</label>
                                        <select id="q4i-order-type" class="form-control input-sm" onchange="q4iToggleOrderFields()">
                                            <option value="counter" <?= $defaultType === 'counter' ? 'selected' : ''; ?>>Counter Pickup</option>
                                            <?php if (!$isCounter) : ?>
                                                <option value="dine_in" <?= $defaultType === 'dine_in' ? 'selected' : ''; ?>>Dine-In Table</option>
                                            <?php endif; ?>
                                            <?php if ($settings['enable_takeaway']) : ?>
                                                <option value="takeaway">Takeaway</option>
                                                <option value="delivery">Delivery</option>
                                            <?php endif; ?>
                                            <?php if ($isLoungeReady) : ?>
                                                <option value="vip_tab">VIP Open Tab</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>
                                <?php if (!$isCounter) : ?>
                                <div class="col-xs-6" id="q4i-table-select-wrap">
                                    <div class="form-group">
                                        <label class="small">Table / Booth</label>
                                        <select id="q4i-table-id" class="form-control input-sm">
                                            <option value="0">-- No Table --</option>
                                            <?php foreach ($tables as $t) : ?>
                                                <option value="<?= (int) $t->id; ?>" <?= $preselect_table_id === (int) $t->id ? 'selected' : ''; ?>>
                                                    <?= html_escape($t->name); ?> (<?= html_escape($t->status); ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" id="q4i-cust-name" class="form-control input-sm tw-mb-2" placeholder="Guest / Tab Name (optional)">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" id="q4i-cust-phone" class="form-control input-sm tw-mb-2" placeholder="Phone / WhatsApp (optional)">
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Cart Table -->
                        <div style="min-height:220px;max-height:300px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:8px;padding:8px;background:#f8fafc;" id="q4i-cart-list">
                            <p class="text-muted text-center tw-py-8" id="q4i-empty-cart-msg">Tap any dish or drink on the left to build the order.</p>
                        </div>

                        <!-- Totals Breakdown -->
                        <div class="tw-mt-3" style="border-top:1px dashed #cbd5e1;padding-top:10px;">
                            <div class="tw-flex tw-justify-between small tw-mb-1">
                                <span>Subtotal</span>
                                <strong id="q4i-sub-disp"><?= q4i_restaurant_money(0); ?></strong>
                            </div>
                            <div class="tw-flex tw-justify-between tw-items-center small tw-mb-1">
                                <span>Discount</span>
                                <input type="number" id="q4i-discount" class="form-control input-sm text-right" style="width:110px;" value="0" min="0" step="100" oninput="q4iRenderCart()">
                            </div>
                            <?php if ($settings['service_charge_pct'] > 0) : ?>
                            <div class="tw-flex tw-justify-between small text-muted tw-mb-1">
                                <span>Service Charge (<?= (float) $settings['service_charge_pct']; ?>%)</span>
                                <span id="q4i-sc-disp"><?= q4i_restaurant_money(0); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($settings['vat_pct'] > 0) : ?>
                            <div class="tw-flex tw-justify-between small text-muted tw-mb-1">
                                <span>VAT (<?= (float) $settings['vat_pct']; ?>%)</span>
                                <span id="q4i-vat-disp"><?= q4i_restaurant_money(0); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="tw-flex tw-justify-between tw-font-bold tw-text-lg tw-mt-2">
                                <span>Grand Total</span>
                                <span class="text-primary" id="q4i-total-disp"><?= q4i_restaurant_money(0); ?></span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="tw-mt-2 tw-flex tw-justify-between tw-items-center small text-muted">
                            <span>Offline Queue: <strong id="q4i-pwa-queue-count">0</strong> ticket(s)</span>
                            <button type="button" class="btn btn-xs btn-default" onclick="window.Q4iOfflinePOS && Q4iOfflinePOS.syncPendingOrders(admin_url + 'q4i_restaurant/create_order', (n) => { alert_float('success', n + ' offline order(s) synced!'); setTimeout(() => window.location.reload(), 500); })">
                                <i class="fa fa-rotate"></i> Sync Offline Orders
                            </button>
                        </div>
                        <div class="tw-mt-3 tw-flex tw-flex-wrap tw-gap-2">
                            <?php if ($active_order) : ?>
                                <button type="button" class="btn btn-primary btn-block" onclick="q4iSubmitAddRound(<?= (int) $active_order->id; ?>)">
                                    <i class="fa fa-plus-circle"></i> Send Additional Items to Kitchen
                                </button>
                            <?php else : ?>
                                <button type="button" class="btn btn-info tw-flex-1" onclick="q4iSubmitPosOrder(false)">
                                    <i class="fa fa-fire"></i> Fire to Kitchen (Pay Later)
                                </button>
                                <button type="button" class="btn btn-success tw-flex-1" onclick="q4iOpenInstantPay()">
                                    <i class="fa fa-check-circle"></i> Fire &amp; Settle Now
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modifier Selection Modal -->
<div class="modal fade" id="q4iModifierModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="q4iModItemTitle">Customize Item</h4>
            </div>
            <div class="modal-body" id="q4iModBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-block" onclick="q4iConfirmModifierItem()">Add to Order</button>
            </div>
        </div>
    </div>
</div>

<!-- Instant Settle / Split Bill Modal -->
<div class="modal fade" id="q4iSettleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-cash-register"></i> Settle / Split Payment</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="q4iSettleOrderId" value="0">
                <input type="hidden" id="q4iSettleMode" value="new">
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Payment Method</label>
                            <select id="q4iSettleMethod" class="form-control">
                                <option value="cash">Cash</option>
                                <option value="pos_card">POS Terminal (Card)</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="paystack">Paystack</option>
                                <option value="rexpay">RexPay</option>
                                <option value="rave">Flutterwave (Rave)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Amount to Pay</label>
                            <input type="number" step="0.01" min="1" id="q4iSettleAmount" class="form-control">
                        </div>
                    </div>
                </div>
                <?php if ($settings['enable_split_bill']) : ?>
                <div class="tw-mb-2">
                    <small class="text-muted">Quick Split:</small>
                    <button type="button" class="btn btn-default btn-xs" onclick="q4iApplySplitRatio(1)">Full</button>
                    <button type="button" class="btn btn-default btn-xs" onclick="q4iApplySplitRatio(2)">1/2 Split</button>
                    <button type="button" class="btn btn-default btn-xs" onclick="q4iApplySplitRatio(3)">1/3 Split</button>
                    <button type="button" class="btn btn-default btn-xs" onclick="q4iApplySplitRatio(4)">1/4 Split</button>
                </div>
                <?php endif; ?>
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Split / Guest Label</label>
                            <input type="text" id="q4iSettleSplitLabel" class="form-control" value="Full Bill">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>POS / Transfer Reference</label>
                            <input type="text" id="q4iSettleRef" class="form-control" placeholder="Optional ref">
                        </div>
                    </div>
                </div>
                <div class="checkbox checkbox-primary">
                    <input type="checkbox" id="q4iCloseOnPaid" checked>
                    <label for="q4iCloseOnPaid">Close table / mark order completed when balance reaches zero</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="q4iConfirmSettlement()">Confirm Payment</button>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
const Q4I_REST_ITEMS = <?= json_encode($items); ?>;
const Q4I_REST_SETTINGS = <?= json_encode($settings); ?>;
let q4iCart = [];
let q4iPendingModItem = null;
let q4iFullSettleBalance = 0;

function q4iMoney(n) {
    return '₦' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function q4iFilterDishes() {
    const q = ($('#q4i-pos-search').val() || '').toLowerCase().trim();
    const st = $('#q4i-pos-station').val() || '';
    const activeCat = $('#q4i-cat-pills .btn-primary').data('cat');
    $('.q4i-dish-col').each(function() {
        const $el = $(this);
        const matchCat = activeCat === 'all' || String($el.data('cat')) === String(activeCat);
        const matchSt = !st || String($el.data('station')) === st;
        const matchQ = !q || String($el.data('search')).indexOf(q) !== -1;
        $el.toggle(matchCat && matchSt && matchQ);
    });
}
$('#q4i-pos-search').on('input', q4iFilterDishes);
$('#q4i-pos-station').on('change', q4iFilterDishes);
$('#q4i-cat-pills .q4i-cat-btn').on('click', function() {
    $('#q4i-cat-pills .q4i-cat-btn').removeClass('btn-primary').addClass('btn-default');
    $(this).removeClass('btn-default').addClass('btn-primary');
    q4iFilterDishes();
});

function q4iPosSelectItem(itemId) {
    const item = Q4I_REST_ITEMS.find(x => Number(x.id) === Number(itemId));
    if (!item) return;

    if (item.modifiers && item.modifiers.length > 0) {
        q4iPendingModItem = item;
        $('#q4iModItemTitle').text(item.name + ' (' + q4iMoney(item.price) + ')');
        let html = '';
        item.modifiers.forEach((grp, gIdx) => {
            html += '<div class="form-group"><label>' + $('<div>').text(grp.name).html() + '</label>';
            (grp.options || []).forEach((opt, oIdx) => {
                const extra = Number(opt.price || 0);
                html += '<div class="radio radio-primary"><input type="radio" name="mod_grp_' + gIdx + '" id="m_' + gIdx + '_' + oIdx + '" value="' + oIdx + '" ' + (oIdx === 0 ? 'checked' : '') + '>';
                html += '<label for="m_' + gIdx + '_' + oIdx + '">' + $('<div>').text(opt.label).html() + (extra > 0 ? ' (+' + q4iMoney(extra) + ')' : '') + '</label></div>';
            });
            html += '</div>';
        });
        html += '<div class="form-group"><label>Kitchen Note</label><input type="text" id="q4iModNote" class="form-control" placeholder="e.g. Less oil, extra spicy"></div>';
        $('#q4iModBody').html(html);
        $('#q4iModifierModal').modal('show');
    } else {
        q4iPushCart(item, [], '');
    }
}

function q4iConfirmModifierItem() {
    if (!q4iPendingModItem) return;
    const chosen = [];
    (q4iPendingModItem.modifiers || []).forEach((grp, gIdx) => {
        const oIdx = Number($('input[name="mod_grp_' + gIdx + '"]:checked').val() || 0);
        const opt = (grp.options || [])[oIdx];
        if (opt) {
            chosen.push({ group: grp.name, label: opt.label, price: Number(opt.price || 0) });
        }
    });
    const note = ($('#q4iModNote').val() || '').trim();
    q4iPushCart(q4iPendingModItem, chosen, note);
    $('#q4iModifierModal').modal('hide');
}

function q4iPushCart(item, modifiers, note) {
    const key = item.id + '::' + JSON.stringify(modifiers) + '::' + note;
    const existing = q4iCart.find(c => c.key === key);
    if (existing) {
        existing.qty += 1;
    } else {
        let extra = 0;
        const labels = [];
        modifiers.forEach(m => { extra += Number(m.price || 0); labels.push(m.label); });
        q4iCart.push({
            key: key,
            menu_item_id: Number(item.id),
            name: item.name,
            unit_price: Number(item.price) + extra,
            qty: 1,
            modifiers: modifiers,
            modifiers_text: labels.join(', '),
            kitchen_note: note
        });
    }
    q4iRenderCart();
}

function q4iChangeQty(idx, delta) {
    if (!q4iCart[idx]) return;
    q4iCart[idx].qty += delta;
    if (q4iCart[idx].qty <= 0) q4iCart.splice(idx, 1);
    q4iRenderCart();
}

function q4iComputeTotals() {
    let sub = 0;
    q4iCart.forEach(c => { sub += c.unit_price * c.qty; });
    const disc = Math.min(sub, Math.max(0, Number($('#q4i-discount').val() || 0)));
    const net = Math.max(0, sub - disc);
    const oType = $('#q4i-order-type').val() || 'counter';
    const scPct = (oType === 'counter' || oType === 'takeaway') ? 0 : Number(Q4I_REST_SETTINGS.service_charge_pct || 0);
    const scAmt = Math.round(net * (scPct / 100) * 100) / 100;
    const vatPct = Number(Q4I_REST_SETTINGS.vat_pct || 0);
    const vatAmt = Math.round(net * (vatPct / 100) * 100) / 100;
    return { sub, disc, scAmt, vatAmt, total: Math.round((net + scAmt + vatAmt) * 100) / 100 };
}

function q4iRenderCart() {
    const $list = $('#q4i-cart-list');
    if (q4iCart.length === 0) {
        $list.html('<p class="text-muted text-center tw-py-8">Tap any dish or drink on the left to build the order.</p>');
    } else {
        let html = '';
        q4iCart.forEach((c, idx) => {
            html += '<div class="tw-flex tw-justify-between tw-items-center tw-mb-2 tw-pb-2" style="border-bottom:1px solid #e2e8f0;">';
            html += '<div style="max-width:58%;">';
            html += '<div class="tw-font-bold small">' + $('<div>').text(c.name).html() + '</div>';
            if (c.modifiers_text) html += '<div class="text-muted" style="font-size:11px;">' + $('<div>').text(c.modifiers_text).html() + '</div>';
            if (c.kitchen_note) html += '<div class="text-warning" style="font-size:11px;">Note: ' + $('<div>').text(c.kitchen_note).html() + '</div>';
            html += '<div class="small text-primary">' + q4iMoney(c.unit_price * c.qty) + '</div>';
            html += '</div>';
            html += '<div class="tw-flex tw-items-center tw-gap-1">';
            html += '<button type="button" class="btn btn-default btn-xs" onclick="q4iChangeQty(' + idx + ', -1)">-</button>';
            html += '<span class="tw-px-2 tw-font-bold">' + c.qty + '</span>';
            html += '<button type="button" class="btn btn-default btn-xs" onclick="q4iChangeQty(' + idx + ', 1)">+</button>';
            html += '</div></div>';
        });
        $list.html(html);
    }
    const t = q4iComputeTotals();
    $('#q4i-sub-disp').text(q4iMoney(t.sub));
    $('#q4i-sc-disp').text(q4iMoney(t.scAmt));
    $('#q4i-vat-disp').text(q4iMoney(t.vatAmt));
    $('#q4i-total-disp').text(q4iMoney(t.total));
}

function q4iSwitchOpenOrder(id) {
    if (!id) window.location.href = admin_url + 'q4i_restaurant/pos';
    else window.location.href = admin_url + 'q4i_restaurant/pos?order_id=' + id;
}

function q4iToggleOrderFields() {
    const oType = $('#q4i-order-type').val();
    $('#q4i-table-select-wrap').toggle(oType === 'dine_in' || oType === 'vip_tab');
    q4iRenderCart();
}

function q4iOpenInstantPay() {
    if (q4iCart.length === 0) { alert_float('warning', 'Add items to the cart first.'); return; }
    const t = q4iComputeTotals();
    q4iFullSettleBalance = t.total;
    $('#q4iSettleMode').val('new');
    $('#q4iSettleOrderId').val('0');
    $('#q4iSettleAmount').val(t.total.toFixed(2));
    $('#q4iSettleSplitLabel').val('Full Bill');
    $('#q4iSettleModal').modal('show');
}

function q4iOpenSettleModal(orderId, balance) {
    q4iFullSettleBalance = Number(balance || 0);
    $('#q4iSettleMode').val('existing');
    $('#q4iSettleOrderId').val(orderId);
    $('#q4iSettleAmount').val(q4iFullSettleBalance.toFixed(2));
    $('#q4iSettleSplitLabel').val('Full Bill');
    $('#q4iSettleModal').modal('show');
}

function q4iApplySplitRatio(parts) {
    const part = Math.round((q4iFullSettleBalance / parts) * 100) / 100;
    $('#q4iSettleAmount').val(part.toFixed(2));
    $('#q4iSettleSplitLabel').val(parts === 1 ? 'Full Bill' : 'Split 1/' + parts);
}

function q4iConfirmSettlement() {
    if ($('#q4iSettleMode').val() === 'new') {
        $('#q4iSettleModal').modal('hide');
        q4iSubmitPosOrder(true);
        return;
    }
    const orderId = $('#q4iSettleOrderId').val();
    $.post(admin_url + 'q4i_restaurant/record_payment/' + orderId, {
        amount: $('#q4iSettleAmount').val(),
        payment_method: $('#q4iSettleMethod').val(),
        split_label: $('#q4iSettleSplitLabel').val(),
        reference: $('#q4iSettleRef').val(),
        close_on_paid: $('#q4iCloseOnPaid').is(':checked') ? 1 : 0
    }).done(function(res) {
        if (res.ok) {
            alert_float('success', res.message);
            window.location.href = admin_url + 'q4i_restaurant/pos';
        } else {
            alert_float('danger', res.message || 'Payment error');
        }
    }).fail(function(xhr) {
        alert_float('danger', (xhr.responseJSON && xhr.responseJSON.message) || 'Payment failed');
    });
}

function q4iSubmitPosOrder(settleNow) {
    if (q4iCart.length === 0) { alert_float('warning', 'Please add at least one item.'); return; }
    const uuid = window.Q4iOfflinePOS ? Q4iOfflinePOS.generateUuid() : ('q4i-' + Date.now());
    const payload = {
        client_order_uuid: uuid,
        order_type: $('#q4i-order-type').val() || 'counter',
        table_id: $('#q4i-table-id').val() || 0,
        tab_label: $('#q4i-order-type').val() === 'vip_tab' ? ($('#q4i-cust-name').val() || 'VIP Tab') : '',
        customer_name: $('#q4i-cust-name').val() || 'Walk-in Guest',
        customer_phone: $('#q4i-cust-phone').val() || '',
        discount_amount: $('#q4i-discount').val() || 0,
        items: JSON.stringify(q4iCart),
        settle_now: settleNow ? 1 : 0,
        pay_amount: settleNow ? $('#q4iSettleAmount').val() : 0,
        payment_method: $('#q4iSettleMethod').val() || 'cash',
        payment_reference: $('#q4iSettleRef').val() || '',
        split_label: $('#q4iSettleSplitLabel').val() || 'Full Bill',
        close_on_paid: $('#q4iCloseOnPaid').is(':checked') ? 1 : 0
    };

    const queueLocally = function() {
        if (!window.Q4iOfflinePOS) {
            alert_float('danger', 'Network unreachable and offline queue unavailable.');
            return;
        }
        Q4iOfflinePOS.enqueueOrder(payload).then(() => {
            Q4iOfflinePOS.updateStatusBadge();
            alert_float('warning', 'Network offline — order saved safely to IndexedDB (' + uuid + ') and will auto-sync when online.');
            q4iCart = [];
            q4iRenderCart();
        });
    };

    if (!navigator.onLine) {
        queueLocally();
        return;
    }

    $.post(admin_url + 'q4i_restaurant/create_order', payload).done(function(res) {
        if (res.ok) {
            alert_float('success', res.message);
            q4iCart = [];
            q4iRenderCart();
            if (res.receipt_url && settleNow) window.open(res.receipt_url, '_blank');
            setTimeout(() => window.location.reload(), 600);
        } else {
            alert_float('danger', res.message || 'Could not create order');
        }
    }).fail(function(xhr) {
        if (xhr.status === 0) {
            queueLocally();
        } else {
            alert_float('danger', (xhr.responseJSON && xhr.responseJSON.message) || 'Request failed');
        }
    });
}

function q4iSubmitAddRound(orderId) {
    if (q4iCart.length === 0) { alert_float('warning', 'Select dishes/drinks to add.'); return; }
    $.post(admin_url + 'q4i_restaurant/add_to_order/' + orderId, {
        items: JSON.stringify(q4iCart)
    }).done(function(res) {
        if (res.ok) {
            alert_float('success', res.message);
            window.location.reload();
        } else {
            alert_float('danger', res.message);
        }
    });
}
q4iToggleOrderFields();
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= module_dir_url('q4i_restaurant', 'sw.js'); ?>').catch(() => {});
}
</script>
<link rel="manifest" href="<?= admin_url('q4i_restaurant/manifest'); ?>">
<script src="<?= module_dir_url('q4i_restaurant', 'assets/js/pos_offline_pwa.js'); ?>"></script>
