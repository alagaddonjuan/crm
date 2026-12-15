<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'orders'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <form method="get" class="form-inline tw-mb-4">
                            <input type="date" name="date_from" class="form-control input-sm" value="<?= html_escape($date_from); ?>">
                            <input type="date" name="date_to" class="form-control input-sm" value="<?= html_escape($date_to); ?>">
                            <select name="status" class="form-control input-sm">
                                <option value="">All Statuses</option>
                                <?php foreach (['pending_approval', 'awaiting_payment', 'queued', 'preparing', 'ready', 'served', 'closed', 'cancelled'] as $st) : ?>
                                    <option value="<?= $st; ?>" <?= $filter_status === $st ? 'selected' : ''; ?>><?= ucfirst(str_replace('_', ' ', $st)); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Order / Token</th>
                                        <th>Channel / Table</th>
                                        <th>Guest</th>
                                        <th>Kitchen Status</th>
                                        <th>Total</th>
                                        <th>Paid / Status</th>
                                        <th>CRM Invoice</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $o) :
                                        $bal = max(0, (float) $o->total - (float) $o->paid_amount);
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($o->order_number); ?></strong><br>
                                                <small class="text-muted">Token #<?= (int) $o->token_number; ?> · <?= date('d M H:i', strtotime($o->created_at)); ?></small>
                                            </td>
                                            <td>
                                                <?= ucfirst(str_replace('_', ' ', $o->order_type)); ?>
                                                <?= $o->table_name ? '<br><span class="label label-info">' . html_escape($o->table_name) . '</span>' : ''; ?>
                                            </td>
                                            <td><?= html_escape($o->customer_name ?: 'Walk-in'); ?></td>
                                            <td><span class="label label-default"><?= strtoupper(str_replace('_', ' ', $o->status)); ?></span></td>
                                            <td><strong><?= q4i_restaurant_money($o->total); ?></strong></td>
                                            <td>
                                                <?= q4i_restaurant_money($o->paid_amount); ?>
                                                <span class="label <?= $o->payment_status === 'paid' ? 'label-success' : ($o->payment_status === 'partial' ? 'label-warning' : 'label-danger'); ?>">
                                                    <?= strtoupper($o->payment_status); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ((int) $o->perfex_invoice_id > 0) : ?>
                                                    <a href="<?= admin_url('invoices/list_invoices/' . (int) $o->perfex_invoice_id); ?>" class="btn btn-default btn-xs">
                                                        <?= format_invoice_number($o->perfex_invoice_id); ?>
                                                    </a>
                                                <?php elseif ($settings['billing_mode'] === 'invoice_sync') : ?>
                                                    <a href="<?= admin_url('q4i_restaurant/sync_invoice/' . (int) $o->id); ?>" class="btn btn-info btn-xs">Sync Invoice</a>
                                                <?php else : ?>
                                                    <span class="text-muted small">Standalone POS</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="tw-whitespace-nowrap">
                                                <?php if ($bal > 0 && $o->status !== 'cancelled') : ?>
                                                    <button type="button" class="btn btn-success btn-xs" onclick="q4iOrderSettle(<?= (int) $o->id; ?>, <?= $bal; ?>)">
                                                        Settle (<?= q4i_restaurant_money($bal); ?>)
                                                    </button>
                                                <?php endif; ?>
                                                <a href="<?= admin_url('q4i_restaurant/pos?order_id=' . (int) $o->id); ?>" class="btn btn-default btn-xs">POS</a>
                                                <a href="<?= admin_url('q4i_restaurant/receipt/' . (int) $o->id); ?>" target="_blank" class="btn btn-default btn-xs">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                                <?php if ($o->status !== 'cancelled') : ?>
                                                    <button type="button" class="btn btn-danger btn-xs" onclick="q4iOpenVoidModal(<?= (int) $o->id; ?>, '<?= html_escape($o->order_number); ?>')" title="Void w/ Manager PIN">
                                                        <i class="fa fa-ban"></i>
                                                    </button>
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
        </div>
    </div>
</div>

<div class="modal fade" id="q4iOrdersPayModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Record Order Payment</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="q4iOpOrderId">
                <div class="form-group">
                    <label>Payment Method</label>
                    <select id="q4iOpMethod" class="form-control">
                        <option value="cash">Cash</option>
                        <option value="pos_card">POS Card</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="paystack">Paystack</option>
                        <option value="rexpay">RexPay</option>
                        <option value="rave">Flutterwave (Rave)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" step="0.01" id="q4iOpAmount" class="form-control">
                </div>
                <div class="form-group">
                    <label>Reference / Split Note</label>
                    <input type="text" id="q4iOpRef" class="form-control" placeholder="Optional reference">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success btn-block" onclick="q4iSubmitOrderPayment()">Record Payment</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="q4iVoidPinModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <?= form_open(admin_url('q4i_restaurant/void_order')); ?>
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-lock text-danger"></i> Void Order <span id="q4iVoidOrderLabel"></span></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" name="order_id" id="q4iVoidOrderId">
                <div class="form-group">
                    <label>Manager Void PIN *</label>
                    <input type="password" name="void_pin" class="form-control" required autocomplete="off" placeholder="Enter PIN">
                </div>
                <div class="form-group">
                    <label>Mandatory Reason *</label>
                    <input type="text" name="void_reason" class="form-control" required placeholder="e.g. Wrong kitchen ticket">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-danger btn-block">Authorize &amp; Void Order</button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
function q4iOpenVoidModal(id, orderNo) {
    $('#q4iVoidOrderId').val(id);
    $('#q4iVoidOrderLabel').text(orderNo);
    $('#q4iVoidPinModal').modal('show');
}
function q4iOrderSettle(id, bal) {
    $('#q4iOpOrderId').val(id);
    $('#q4iOpAmount').val(Number(bal).toFixed(2));
    $('#q4iOrdersPayModal').modal('show');
}
function q4iSubmitOrderPayment() {
    const id = $('#q4iOpOrderId').val();
    $.post(admin_url + 'q4i_restaurant/record_payment/' + id, {
        amount: $('#q4iOpAmount').val(),
        payment_method: $('#q4iOpMethod').val(),
        reference: $('#q4iOpRef').val(),
        close_on_paid: 1
    }).done(function(res) {
        if (res.ok) window.location.reload();
        else alert_float('danger', res.message || 'Error');
    });
}
</script>
