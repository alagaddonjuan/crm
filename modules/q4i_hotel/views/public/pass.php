<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest Stay Pass #<?= html_escape($res->res_code); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #0f172a; color: #0f172a; padding: 24px 14px; }
        .card { max-width: 440px; margin: 0 auto; background: #fff; border-radius: 18px; padding: 24px 18px; text-align: center; }
        .badge { display: inline-block; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #fff; margin: 6px 0 12px; }
        .access-box { background: #f0fdf4; border: 1px solid #86efac; border-radius: 12px; padding: 12px; margin: 12px 0; text-align: left; font-size: 13px; }
        .btn { display: block; padding: 12px; border-radius: 10px; background: #10b981; color: #fff; text-decoration: none; font-weight: 700; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="card">
        <div style="font-size:12px;font-weight:700;color:#065f46;text-transform:uppercase;"><?= html_escape($company_name); ?></div>
        <h2 style="margin:4px 0 4px;">Stay #<?= html_escape($res->res_code); ?></h2>
        <div style="font-size:14px;color:#475569;"><?= html_escape($res->guest_name); ?> &middot; <?= html_escape($res->room_type_name); ?></div>
        <span class="badge" style="background:<?= $res->status === 'pending_payment' ? '#f59e0b' : '#10b981'; ?>;">
            <?= strtoupper(str_replace('_', ' ', $res->status)); ?> &middot; <?= strtoupper($res->payment_status); ?>
        </span>

        <div style="margin:10px 0;">
            <?= q4i_hotel_render_qr_svg(site_url('stay/pass/' . $res->res_token), 4); ?>
        </div>

        <div style="font-size:13px;color:#475569;">
            Room / Unit: <strong><?= html_escape($res->room_number ?: 'Assigned at Desk'); ?></strong><br>
            Check-In: <strong><?= html_escape($res->check_in_date); ?> (<?= html_escape($settings['check_in_time']); ?>)</strong> &middot;
            Check-Out: <strong><?= html_escape($res->check_out_date); ?> (<?= html_escape($settings['check_out_time']); ?>)</strong>
        </div>

        <?php if (in_array($res->status, ['confirmed', 'checked_in'], true) && ($res->wifi_ssid || $res->door_code)) : ?>
            <div class="access-box">
                <strong><i class="fa fa-key"></i> Room Access &amp; Wi-Fi Details</strong><br>
                <?php if ($res->door_code) : ?>Smart Lock / Door PIN: <code><?= html_escape($res->door_code); ?></code><br><?php endif; ?>
                <?php if ($res->wifi_ssid) : ?>Wi-Fi Network: <strong><?= html_escape($res->wifi_ssid); ?></strong> (Password: <code><?= html_escape($res->wifi_password); ?></code>)<?php endif; ?>
            </div>
        <?php endif; ?>

        <div style="margin-top:12px;font-size:14px;font-weight:700;">
            Folio Total: <?= q4i_hotel_money($res->total_bill); ?> &middot; Balance Due: <?= q4i_hotel_money($res->balance_due); ?>
        </div>

        <?php if ($res->balance_due > 0 && (int) $res->perfex_invoice_id > 0 && !empty($res->invoice_hash)) : ?>
            <a href="<?= site_url('invoice/' . (int) $res->perfex_invoice_id . '/' . $res->invoice_hash); ?>" class="btn">
                Pay <?= q4i_hotel_money($res->balance_due); ?> Online Now
            </a>
        <?php endif; ?>
    </div>
</body>
</html>
