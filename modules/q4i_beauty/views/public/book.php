<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Book Beauty &amp; Spa Appointment</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #fdf2f8; color: #0f172a; }
        .hero { background: linear-gradient(135deg, #831843, #EC4899); color: #fff; padding: 28px 16px; text-align: center; }
        .card { max-width: 520px; margin: 20px auto; background: #fff; border: 1px solid #fbcfe8; border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(131,24,67,0.08); }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #334155; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .btn { width: 100%; padding: 13px; border: none; border-radius: 10px; background: #EC4899; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="hero">
        <h1 style="margin:0 0 6px;"><?= html_escape($company_name); ?></h1>
        <div style="opacity:0.92;font-size:14px;">Book Your Chair, Glam or Med-Spa Session &amp; Unlock Your QR VIP Pass</div>
    </div>

    <div class="card">
        <?= form_open(site_url('beauty/book')); ?>
            <label>Choose Service *</label>
            <select name="service_id" required>
                <?php foreach ($services as $sv) : ?>
                    <option value="<?= (int) $sv->id; ?>">
                        <?= html_escape($sv->name); ?> (<?= (int) $sv->duration_min; ?>m · <?= q4i_beauty_money($sv->price); ?><?= (float) $sv->deposit_pct > 0 ? ' · ' . (int) $sv->deposit_pct . '% deposit' : ''; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <label>Preferred Stylist / MUA *</label>
            <select name="stylist_id" required>
                <?php foreach ($stylists as $st) : ?>
                    <option value="<?= (int) $st->id; ?>"><?= html_escape($st->full_name); ?> — <?= html_escape($st->specialty); ?></option>
                <?php endforeach; ?>
            </select>
            <div style="display:flex;gap:10px;">
                <div style="flex:1;"><label>Preferred Date *</label><input type="date" name="appt_date" value="<?= date('Y-m-d'); ?>" required></div>
                <div style="flex:1;"><label>Time Slot *</label><input type="time" name="appt_time" value="11:00" required></div>
            </div>
            <label>Your Full Name *</label><input type="text" name="full_name" required>
            <label>Phone / WhatsApp *</label><input type="text" name="phone" placeholder="080..." required>
            <label>Skin / Hair Allergies or Notes (Optional)</label>
            <input type="text" name="allergies_sensitivities" placeholder="e.g., Sensitive scalp, latex allergy">
            <label>Style Inspiration / Notes</label>
            <textarea name="notes" rows="2" placeholder="Describe length, shade, or event time..."></textarea>
            <button type="submit" class="btn">Confirm Appointment &amp; Open VIP Pass</button>
        <?= form_close(); ?>
    </div>
</body>
</html>
