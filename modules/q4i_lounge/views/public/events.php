<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Nightlife &amp; Events</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #0f172a; color: #f8fafc; }
        .hero { background: linear-gradient(135deg, #581c87, #db2777); padding: 28px 18px; text-align: center; }
        .wrap { max-width: 780px; margin: 0 auto; padding: 18px; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 14px; overflow: hidden; margin-bottom: 16px; }
        .card img { width: 100%; max-height: 220px; object-fit: cover; }
        .card-body { padding: 16px; }
        .btn { display: inline-block; background: #db2777; color: #fff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="hero">
        <h1 style="margin:0 0 6px;"><?= html_escape($company_name); ?></h1>
        <div style="opacity:0.9;font-size:14px;">Upcoming VIP Nights, Bottle Service &amp; Gate Passes</div>
    </div>
    <div class="wrap">
        <?php foreach ($events as $ev) :
            $ref = !empty($_GET['ref']) ? ('?ref=' . urlencode($_GET['ref'])) : '';
        ?>
            <div class="card">
                <?php if (!empty($ev->banner_url)) : ?><img src="<?= html_escape($ev->banner_url); ?>" alt=""><?php endif; ?>
                <div class="card-body">
                    <h2 style="margin:0 0 6px;"><?= html_escape($ev->title); ?></h2>
                    <div style="color:#cbd5e1;font-size:13px;margin-bottom:8px;">
                        <?= date('D d M Y · H:i', strtotime($ev->event_date)); ?>
                        <?= $ev->venue_area ? ' · ' . html_escape($ev->venue_area) : ''; ?>
                    </div>
                    <p style="font-size:14px;color:#e2e8f0;margin:0 0 10px;"><?= html_escape($ev->description); ?></p>
                    <div style="font-size:13px;color:#38bdf8;font-weight:600;">
                        Regular <?= q4i_lounge_money($ev->ticket_price); ?> &middot; VIP <?= q4i_lounge_money($ev->vip_price); ?> &middot; VIP Table <?= q4i_lounge_money($ev->table_package_price); ?>
                    </div>
                    <a href="<?= site_url('lounge/event/' . $ev->slug . $ref); ?>" class="btn">Book Pass / Reserve VIP Table</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
