<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Book Your Stay</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .hero { background: linear-gradient(135deg, #065f46, #0878F8); color: #fff; padding: 28px 18px; text-align: center; }
        .wrap { max-width: 960px; margin: 0 auto; padding: 18px; }
        .search-bar { background: #fff; border-radius: 12px; padding: 14px; display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; box-shadow: 0 6px 20px rgba(15,23,42,0.06); margin-bottom: 18px; }
        .field { flex: 1; min-width: 150px; }
        label { display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px; }
        input, select { width: 100%; box-sizing: border-box; padding: 9px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; }
        .btn { background: #0878F8; color: #fff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 14px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; margin-bottom: 16px; display: flex; flex-wrap: wrap; }
        .card img { width: 260px; min-height: 190px; object-fit: cover; }
        .card-body { flex: 1; padding: 18px; min-width: 260px; }
        .amenity { display: inline-block; background: #f1f5f9; padding: 3px 9px; border-radius: 999px; font-size: 11px; margin: 2px; }
        .modal-bg { position: fixed; inset: 0; background: rgba(15,23,42,0.55); display: none; align-items: center; justify-content: center; padding: 14px; z-index: 99; }
        .modal-card { background: #fff; max-width: 460px; width: 100%; border-radius: 14px; padding: 20px; }
    </style>
</head>
<body>
    <div class="hero">
        <h1 style="margin:0 0 6px;"><?= html_escape($company_name); ?></h1>
        <div style="opacity:0.9;font-size:14px;">Book Rooms &amp; Serviced Short-Let Suites Directly</div>
    </div>

    <div class="wrap">
        <form method="get" class="search-bar">
            <div class="field"><label>Check-In Date</label><input type="date" name="check_in" value="<?= html_escape($check_in); ?>"></div>
            <div class="field"><label>Check-Out Date</label><input type="date" name="check_out" value="<?= html_escape($check_out); ?>"></div>
            <div><button type="submit" class="btn">Check Live Availability</button></div>
        </form>

        <?php foreach ($room_types as $rt) : ?>
            <div class="card">
                <?php if (!empty($rt->image_url)) : ?><img src="<?= html_escape($rt->image_url); ?>" alt=""><?php endif; ?>
                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                        <div>
                            <h3 style="margin:0 0 4px;"><?= html_escape($rt->name); ?></h3>
                            <div style="font-size:12px;color:#64748b;">Up to <?= (int) $rt->max_guests; ?> guests &middot; <strong><?= (int) $rt->available_units; ?> unit(s) free</strong></div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:18px;font-weight:800;color:#0878F8;"><?= q4i_hotel_money($rt->quote['room_total']); ?></div>
                            <div style="font-size:11px;color:#64748b;">for <?= (int) $rt->quote['nights']; ?> night(s)</div>
                        </div>
                    </div>
                    <p style="font-size:13px;color:#475569;margin:10px 0;"><?= html_escape($rt->description); ?></p>
                    <div style="margin-bottom:10px;">
                        <?php foreach ($rt->amenities as $am) : ?><span class="amenity"><?= html_escape($am); ?></span><?php endforeach; ?>
                    </div>
                    <?php if ($rt->available_units > 0) : ?>
                        <button type="button" class="btn" style="background:#10b981;" onclick='q4iOpenBook(<?= (int) $rt->id; ?>, <?= json_encode($rt->name); ?>, <?= json_encode(q4i_hotel_money($rt->quote['room_total'])); ?>)'>
                            Book Now &amp; Confirm Stay
                        </button>
                    <?php else : ?>
                        <span style="color:#dc2626;font-weight:700;font-size:13px;">Sold Out for Selected Dates</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="modal-bg" id="q4iBookModal">
        <div class="modal-card">
            <h3 style="margin:0 0 10px;" id="q4iBookTitle">Complete Reservation</h3>
            <?= form_open(site_url('stay/book')); ?>
                <input type="hidden" name="room_type_id" id="q4iBookTypeId">
                <input type="hidden" name="check_in_date" value="<?= html_escape($check_in); ?>">
                <input type="hidden" name="check_out_date" value="<?= html_escape($check_out); ?>">
                <div style="margin-bottom:10px;font-size:13px;color:#065f46;font-weight:700;">
                    Dates: <?= html_escape($check_in); ?> → <?= html_escape($check_out); ?> · Room Total: <span id="q4iBookTotal"></span>
                </div>
                <label>Your Full Name *</label><input type="text" name="guest_name" required>
                <label>WhatsApp / Phone *</label><input type="text" name="guest_phone" required>
                <label>Email Address</label><input type="email" name="guest_email">
                <label>Guests</label><input type="number" name="adults" min="1" value="1">
                <label>Special Requests</label><input type="text" name="special_requests" placeholder="Early check-in, airport pickup, etc.">
                <div style="display:flex;gap:8px;margin-top:8px;">
                    <button type="button" class="btn" style="background:#94a3b8;flex:1;" onclick="document.getElementById('q4iBookModal').style.display='none'">Cancel</button>
                    <button type="submit" class="btn" style="background:#10b981;flex:2;">Proceed to Payment</button>
                </div>
            <?= form_close(); ?>
        </div>
    </div>
    <script>
    function q4iOpenBook(id, name, totalStr) {
        document.getElementById('q4iBookTypeId').value = id;
        document.getElementById('q4iBookTitle').textContent = 'Reserve: ' + name;
        document.getElementById('q4iBookTotal').textContent = totalStr;
        document.getElementById('q4iBookModal').style.display = 'flex';
    }
    </script>
</body>
</html>
