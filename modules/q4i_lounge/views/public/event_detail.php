<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($event->title); ?> — <?= html_escape($company_name); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #0f172a; color: #f8fafc; padding: 20px 14px; }
        .card { max-width: 520px; margin: 0 auto; background: #1e293b; border: 1px solid #334155; border-radius: 16px; padding: 20px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #cbd5e1; }
        input, select { width: 100%; box-sizing: border-box; padding: 10px; border-radius: 8px; border: 1px solid #475569; background: #0f172a; color: #fff; margin-bottom: 12px; font-size: 14px; }
        .btn { width: 100%; border: none; padding: 13px; border-radius: 10px; background: linear-gradient(135deg, #7c3aed, #db2777); color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="card">
        <div style="font-size:12px;color:#a855f7;font-weight:700;text-transform:uppercase;"><?= html_escape($company_name); ?></div>
        <h2 style="margin:4px 0 6px;"><?= html_escape($event->title); ?></h2>
        <div style="font-size:13px;color:#94a3b8;margin-bottom:16px;">
            <?= date('D d M Y · H:i', strtotime($event->event_date)); ?>
            <?= $event->venue_area ? ' · ' . html_escape($event->venue_area) : ''; ?>
        </div>

        <?= form_open(site_url('lounge/book_pass')); ?>
            <input type="hidden" name="event_id" value="<?= (int) $event->id; ?>">
            <label>Select Pass / Table Tier</label>
            <select name="tier">
                <option value="regular">Regular Gate Pass — <?= q4i_lounge_money($event->ticket_price); ?></option>
                <option value="vip">VIP Fast-Track Pass — <?= q4i_lounge_money($event->vip_price); ?></option>
                <option value="table">VIP Booth / Table Package — <?= q4i_lounge_money($event->table_package_price); ?></option>
            </select>
            <label>Quantity</label>
            <input type="number" name="qty" min="1" value="1" required>
            <label>Full Name *</label>
            <input type="text" name="guest_name" required>
            <label>WhatsApp Phone</label>
            <input type="text" name="guest_phone" placeholder="080...">
            <label>Email Address</label>
            <input type="email" name="guest_email" placeholder="you@example.com">
            <label>Promoter / VIP Host Code (Optional)</label>
            <input type="text" name="promo_code" value="<?= html_escape($promo_code); ?>" placeholder="e.g. Q4VIP">
            <button type="submit" class="btn">Proceed to Secure Checkout</button>
        <?= form_close(); ?>
    </div>
</body>
</html>
