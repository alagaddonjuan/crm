<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gate Pass <?= html_escape($pass->pass_code); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #0f172a; color: #0f172a; padding: 24px 14px; }
        .pass { max-width: 400px; margin: 0 auto; background: #fff; border-radius: 18px; padding: 24px 18px; text-align: center; box-shadow: 0 12px 30px rgba(0,0,0,0.35); }
        .badge { display: inline-block; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #fff; margin-bottom: 10px; }
        .qr-wrap { display: inline-block; padding: 12px; background: #fff; border: 2px solid #e2e8f0; border-radius: 12px; margin: 12px 0; }
        .pay-btn { display: block; background: #10b981; color: #fff; text-decoration: none; padding: 12px; border-radius: 10px; font-weight: 700; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="pass">
        <div style="font-size:12px;font-weight:700;color:#7c3aed;text-transform:uppercase;"><?= html_escape($company_name); ?></div>
        <h2 style="margin:4px 0 6px;"><?= html_escape($pass->event_title); ?></h2>
        <div style="font-size:13px;color:#64748b;margin-bottom:10px;"><?= date('D d M Y · H:i', strtotime($pass->event_date)); ?></div>

        <span class="badge" style="background:<?= $pass->payment_status === 'unpaid' ? '#dc2626' : '#10b981'; ?>;">
            <?= strtoupper($pass->tier); ?> x<?= (int) $pass->qty; ?> &middot; <?= strtoupper($pass->payment_status); ?>
        </span>

        <div class="qr-wrap">
            <?= q4i_lounge_render_qr_svg(site_url('lounge/pass/' . $pass->pass_token), 4); ?>
        </div>

        <div style="font-weight:800;font-size:18px;"><?= html_escape($pass->guest_name); ?></div>
        <div style="font-size:14px;color:#475569;margin-top:4px;">Code: <strong><?= html_escape($pass->pass_code); ?></strong></div>
        <div style="font-size:12px;color:#64748b;margin-top:6px;">
            Door Status: <strong><?= strtoupper(str_replace('_', ' ', $pass->checkin_status)); ?></strong>
        </div>

        <?php if ($pass->payment_status === 'unpaid' && (int) $pass->perfex_invoice_id > 0 && !empty($pass->invoice_hash)) : ?>
            <a href="<?= site_url('invoice/' . (int) $pass->perfex_invoice_id . '/' . $pass->invoice_hash); ?>" class="pay-btn">
                Complete Payment (<?= q4i_lounge_money($pass->total_amount); ?>) to Activate Pass
            </a>
        <?php endif; ?>
    </div>
</body>
</html>
