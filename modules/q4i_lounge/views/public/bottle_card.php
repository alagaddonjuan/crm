<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VIP Bottle Custody — <?= html_escape($bottle->custody_code); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #0f172a; color: #0f172a; padding: 24px 14px; }
        .card { max-width: 400px; margin: 0 auto; background: #fff; border-radius: 18px; padding: 24px 18px; text-align: center; }
        .bar-bg { width: 100%; height: 12px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin: 10px 0; }
        .bar-fill { height: 100%; background: linear-gradient(90deg, #7c3aed, #db2777); }
    </style>
</head>
<body>
    <div class="card">
        <div style="font-size:12px;font-weight:700;color:#7c3aed;text-transform:uppercase;"><?= html_escape($company_name); ?> · VIP Bottle Vault</div>
        <h2 style="margin:6px 0 4px;"><?= html_escape($bottle->bottle_name); ?></h2>
        <div style="font-size:13px;color:#64748b;margin-bottom:12px;">
            Owner: <strong><?= html_escape($bottle->owner_name); ?></strong> &middot; Locker: <strong><?= html_escape($bottle->locker_slot ?: $bottle->custody_code); ?></strong>
        </div>

        <div style="display:inline-block;padding:12px;border:1px solid #e2e8f0;border-radius:12px;">
            <?= q4i_lounge_render_qr_svg(site_url('lounge/bottle/' . $bottle->claim_token), 4); ?>
        </div>

        <div class="bar-bg"><div class="bar-fill" style="width:<?= (int) $bottle->percent_remaining; ?>%;"></div></div>
        <div style="font-weight:800;font-size:17px;color:#581c87;"><?= (int) $bottle->percent_remaining; ?>% Remaining (<?= (int) $bottle->remaining_ml; ?>ml)</div>
        <div style="font-size:13px;color:#475569;margin-top:8px;">
            Code: <strong><?= html_escape($bottle->custody_code); ?></strong> &middot; Status: <strong><?= strtoupper(str_replace('_', ' ', $bottle->status)); ?></strong>
        </div>
        <div style="font-size:12px;color:#64748b;margin-top:6px;">
            Present this QR &amp; your secret 4-digit PIN at the VIP bar to bring your bottle to your table.<br>
            Valid until: <strong><?= html_escape($bottle->expires_at); ?></strong>
        </div>
    </div>
</body>
</html>
