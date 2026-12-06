<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>QR Table Tents — <?= html_escape($company_name); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; margin: 0; padding: 20px; color: #0f172a; }
        .no-print { text-align: center; margin-bottom: 20px; }
        .btn { padding: 10px 18px; border: none; border-radius: 8px; background: #0878F8; color: #fff; font-weight: 600; cursor: pointer; font-size: 14px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; max-width: 1100px; margin: 0 auto; }
        .tent { background: #fff; border: 2px solid #0B3A75; border-radius: 16px; padding: 22px 18px; text-align: center; page-break-inside: avoid; box-shadow: 0 6px 20px rgba(15,23,42,0.06); }
        .brand { font-size: 13px; text-transform: uppercase; letter-spacing: 1px; color: #0878F8; font-weight: 700; margin-bottom: 4px; }
        .tbl-name { font-size: 24px; font-weight: 800; color: #0B3A75; margin: 0 0 6px; }
        .subtitle { font-size: 13px; color: #475569; margin-bottom: 14px; }
        .qr-box { display: inline-block; padding: 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; }
        .url-text { font-size: 10px; color: #64748b; word-break: break-all; margin-top: 10px; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .tent { box-shadow: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()">Print / Save Table QR Tents as PDF</button>
    </div>
    <div class="grid">
        <?php foreach ($tables as $tbl) :
            $qrUrl = site_url('dine/' . $tbl->qr_token);
        ?>
            <div class="tent">
                <div class="brand"><?= html_escape($company_name); ?></div>
                <h2 class="tbl-name"><?= html_escape($tbl->name); ?></h2>
                <div class="subtitle">
                    <?php if ($settings['qr_mode'] === 'view_only') : ?>
                        Scan to View Our Digital Menu
                    <?php elseif ($settings['qr_mode'] === 'pay_before_kitchen') : ?>
                        Scan to Order &amp; Pay From Your Table
                    <?php else : ?>
                        Scan to Browse &amp; Order From Your Table
                    <?php endif; ?>
                </div>
                <div class="qr-box">
                    <?= q4i_restaurant_render_qr_svg($qrUrl, 4); ?>
                </div>
                <div class="url-text"><?= html_escape($qrUrl); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
