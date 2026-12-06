<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt #<?= html_escape($order->order_number); ?></title>
    <style>
        body { font-family: "Courier New", Courier, monospace; background: #f8fafc; margin: 0; padding: 20px; color: #111827; }
        .no-print { text-align: center; margin-bottom: 16px; font-family: sans-serif; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; background: #0878F8; color: #fff; cursor: pointer; font-weight: 600; }
        .ticket { width: 320px; max-width: 100%; margin: 0 auto; background: #fff; padding: 18px; border: 1px solid #e5e7eb; }
        .center { text-align: center; }
        .hr { border-top: 1px dashed #9ca3af; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        td, th { padding: 3px 0; vertical-align: top; }
        .right { text-align: right; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .ticket { border: none; width: 100%; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()">Print 80mm / A4 Receipt</button>
    </div>
    <div class="ticket">
        <div class="center">
            <strong style="font-size:16px;"><?= html_escape($company_name); ?></strong><br>
            <?php if ($company_addr) : ?><small><?= html_escape($company_addr); ?></small><br><?php endif; ?>
            <?php if ($company_phone) : ?><small><?= html_escape($company_phone); ?></small><br><?php endif; ?>
        </div>
        <div class="hr"></div>
        <div style="font-size:12px;">
            <div>Order: <strong><?= html_escape($order->order_number); ?></strong> (Token #<?= (int) $order->token_number; ?>)</div>
            <div>Date: <?= date('d M Y H:i', strtotime($order->created_at)); ?></div>
            <div>Type: <?= strtoupper(str_replace('_', ' ', $order->order_type)); ?><?= $order->table_name ? ' (' . html_escape($order->table_name) . ')' : ''; ?></div>
            <?php if ($order->customer_name) : ?><div>Guest: <?= html_escape($order->customer_name); ?></div><?php endif; ?>
        </div>
        <div class="hr"></div>
        <table>
            <thead>
                <tr>
                    <th align="left">Item</th>
                    <th class="right">Qty</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order->items as $it) :
                    if ($it->kds_status === 'cancelled') continue;
                ?>
                    <tr>
                        <td>
                            <?= html_escape($it->item_name); ?>
                            <?php if ($it->modifiers_text) : ?><br><small>(<?= html_escape($it->modifiers_text); ?>)</small><?php endif; ?>
                        </td>
                        <td class="right"><?= (int) $it->qty; ?></td>
                        <td class="right"><?= q4i_restaurant_money($it->line_total); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="hr"></div>
        <table>
            <tr><td>Subtotal</td><td class="right"><?= q4i_restaurant_money($order->subtotal); ?></td></tr>
            <?php if ((float) $order->discount_amount > 0) : ?>
                <tr><td>Discount</td><td class="right">-<?= q4i_restaurant_money($order->discount_amount); ?></td></tr>
            <?php endif; ?>
            <?php if ((float) $order->service_charge_amount > 0) : ?>
                <tr><td>Service Charge (<?= (float) $order->service_charge_percent; ?>%)</td><td class="right"><?= q4i_restaurant_money($order->service_charge_amount); ?></td></tr>
            <?php endif; ?>
            <?php if ((float) $order->vat_amount > 0) : ?>
                <tr><td>VAT (<?= (float) $order->vat_percent; ?>%)</td><td class="right"><?= q4i_restaurant_money($order->vat_amount); ?></td></tr>
            <?php endif; ?>
            <tr><td><strong>TOTAL</strong></td><td class="right"><strong><?= q4i_restaurant_money($order->total); ?></strong></td></tr>
            <tr><td>Paid</td><td class="right"><?= q4i_restaurant_money($order->paid_amount); ?></td></tr>
            <tr><td>Balance</td><td class="right"><?= q4i_restaurant_money($order->balance_due); ?></td></tr>
        </table>
        <?php if (!empty($order->payments)) : ?>
            <div class="hr"></div>
            <div style="font-size:11px;">
                <strong>Payments:</strong><br>
                <?php foreach ($order->payments as $pm) : ?>
                    <div><?= strtoupper($pm->payment_method); ?> (<?= html_escape($pm->split_label ?: 'Bill'); ?>): <?= q4i_restaurant_money($pm->amount); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="hr"></div>
        <div class="center" style="font-size:12px;">
            <?= html_escape($settings['receipt_footer']); ?>
        </div>
    </div>
</body>
</html>
