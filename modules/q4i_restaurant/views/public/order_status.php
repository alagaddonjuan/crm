<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?= html_escape($order->order_number); ?> — <?= html_escape($company_name); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding: 20px 14px; }
        .card { max-width: 520px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(15,23,42,0.06); }
        .token { display: inline-block; background: #eff6ff; color: #0878F8; font-weight: 800; padding: 6px 14px; border-radius: 999px; font-size: 14px; }
        .status-box { margin: 16px 0; padding: 14px; border-radius: 12px; background: #f1f5f9; font-weight: 700; text-align: center; font-size: 16px; color: #0B3A75; }
        .item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .btn { display: block; text-align: center; padding: 12px; border-radius: 10px; font-weight: 700; text-decoration: none; margin-top: 12px; }
        .btn-pay { background: #10b981; color: #fff; }
        .btn-back { background: #0878F8; color: #fff; }
    </style>
</head>
<body>
    <div class="card">
        <div style="text-align:center;">
            <div style="font-size:13px;color:#64748b;font-weight:600;"><?= html_escape($company_name); ?></div>
            <h2 style="margin:6px 0 10px;">Order #<?= html_escape($order->order_number); ?></h2>
            <span class="token">Token #<?= (int) $order->token_number; ?></span>
        </div>

        <div class="status-box" id="q4iOrderStatusBanner">
            <?php
            $labels = [
                'awaiting_payment' => 'Awaiting Online Payment Before Kitchen Starts',
                'pending_approval' => 'Sent to Waiter — Waiting Confirmation',
                'queued'           => 'Confirmed — In Kitchen Queue',
                'preparing'        => 'Chef Is Preparing Your Order',
                'ready'            => 'Your Order Is READY!',
                'served'           => 'Served — Enjoy Your Meal!',
                'closed'           => 'Order Completed',
            ];
            echo html_escape($labels[$order->status] ?? ucfirst($order->status));
            ?>
        </div>

        <?php if ($order->status === 'awaiting_payment' && (int) $order->perfex_invoice_id > 0 && !empty($order->invoice_hash)) : ?>
            <a href="<?= site_url('invoice/' . (int) $order->perfex_invoice_id . '/' . $order->invoice_hash); ?>" class="btn btn-pay">
                Pay <?= q4i_restaurant_money($order->balance_due); ?> Online Now
            </a>
        <?php endif; ?>

        <div style="margin-top:16px;">
            <?php foreach ($order->items as $it) : ?>
                <div class="item">
                    <span><strong><?= (int) $it->qty; ?>x</strong> <?= html_escape($it->item_name); ?></span>
                    <span><?= q4i_restaurant_money($it->line_total); ?></span>
                </div>
            <?php endforeach; ?>
            <div class="item" style="border-bottom:none;font-weight:800;font-size:16px;">
                <span>Total (<?= strtoupper($order->payment_status); ?>)</span>
                <span><?= q4i_restaurant_money($order->total); ?></span>
            </div>
        </div>

        <a href="<?= site_url('dine' . ($order->table_qr_token ? '/' . $order->table_qr_token : '')); ?>" class="btn btn-back">
            Back to Digital Menu
        </a>

        <!-- Diner Experience Feedback & 3-Star Recovery Loop -->
        <div style="margin-top:20px;padding-top:16px;border-top:1px solid #e2e8f0;">
            <?php if (!empty($feedback)) : ?>
                <div class="status-box" style="background:<?= $feedback->sentiment === 'negative' ? '#fef2f2' : '#ecfdf5'; ?>;color:<?= $feedback->sentiment === 'negative' ? '#991b1b' : '#065f46'; ?>;">
                    Thank You! You rated us <?= number_format((float) $feedback->avg_rating, 1); ?> / 5.0
                    <?php if (!empty($feedback->reward_coupon_code)) : ?>
                        <div style="margin-top:8px;font-size:13px;">
                            Recovery Gift Code: <code><?= html_escape($feedback->reward_coupon_code); ?></code> (A manager is reviewing your visit)
                        </div>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <h4 style="margin:0 0 10px;color:#0B3A75;">Rate Your Experience</h4>
                <form method="post" action="<?= site_url('dine/submit_feedback/' . $order->order_hash); ?>">
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:10px;">
                        <div>
                            <label style="font-size:12px;">Food (1-5)</label>
                            <select name="rating_food" style="width:100%;padding:6px;border-radius:8px;border:1px solid #cbd5e1;">
                                <option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Okay</option><option value="2">2 - Poor</option><option value="1">1 - Bad</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:12px;">Service</label>
                            <select name="rating_service" style="width:100%;padding:6px;border-radius:8px;border:1px solid #cbd5e1;">
                                <option value="5">5 - Fast</option><option value="4">4 - Good</option><option value="3">3 - Slow</option><option value="2">2 - Poor</option><option value="1">1 - Bad</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:12px;">Ambience</label>
                            <select name="rating_ambience" style="width:100%;padding:6px;border-radius:8px;border:1px solid #cbd5e1;">
                                <option value="5">5 - Great</option><option value="4">4 - Good</option><option value="3">3 - Fair</option><option value="2">2 - Poor</option><option value="1">1 - Bad</option>
                            </select>
                        </div>
                    </div>
                    <input type="text" name="customer_phone" value="<?= html_escape($order->customer_phone); ?>" placeholder="Phone / WhatsApp (for instant voucher)" style="width:100%;box-sizing:border-box;padding:8px;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:8px;">
                    <textarea name="comment" rows="2" placeholder="Tell us how your meal or service went..." style="width:100%;box-sizing:border-box;padding:8px;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:8px;"></textarea>
                    <button type="submit" class="btn btn-pay" style="width:100%;border:none;cursor:pointer;">Submit Feedback</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
    const statusMap = <?= json_encode($labels); ?>;
    setInterval(function() {
        fetch(window.location.pathname + '?json=1')
            .then(r => r.json())
            .then(d => {
                if (d && d.ok && d.status) {
                    const txt = statusMap[d.status] || d.status;
                    document.getElementById('q4iOrderStatusBanner').textContent = txt;
                }
            }).catch(() => {});
    }, 8000);
    </script>
</body>
</html>
