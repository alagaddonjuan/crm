<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Book Appointment</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .hero { background: linear-gradient(135deg, #1e3a8a, #0878F8); color: #fff; padding: 28px 16px; text-align: center; }
        .card { max-width: 520px; margin: 20px auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(15,23,42,0.06); }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #334155; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .btn { width: 100%; padding: 13px; border: none; border-radius: 10px; background: #0878F8; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="hero">
        <h1 style="margin:0 0 6px;"><?= html_escape($company_name); ?></h1>
        <div style="opacity:0.9;font-size:14px;">Book Your Doctor Appointment &amp; Get Instant OPD Queue Ticket</div>
    </div>

    <div class="card">
        <?= form_open(site_url('clinic/book')); ?>
            <label>Select Practitioner / Department *</label>
            <select name="doctor_id" required>
                <?php foreach ($doctors as $dr) : ?>
                    <option value="<?= (int) $dr->id; ?>"><?= html_escape($dr->full_name); ?> — <?= html_escape($dr->specialty); ?> (<?= q4i_clinic_money($dr->consultation_fee); ?>)</option>
                <?php endforeach; ?>
            </select>
            <div style="display:flex;gap:10px;">
                <div style="flex:1;"><label>Preferred Date *</label><input type="date" name="appt_date" value="<?= date('Y-m-d'); ?>" required></div>
                <div style="flex:1;"><label>Preferred Time</label><input type="time" name="appt_time" value="10:00"></div>
            </div>
            <label>Patient Full Name *</label><input type="text" name="full_name" required>
            <label>Phone / WhatsApp Number *</label><input type="text" name="phone" placeholder="080..." required>
            <label>Email Address</label><input type="email" name="email">
            <?php if ($settings['enable_hmo']) : ?>
                <label>HMO / Insurance (Optional)</label>
                <select name="hmo_id">
                    <option value="0">Private / Self-Pay</option>
                    <?php foreach ($hmos as $h) : ?>
                        <option value="<?= (int) $h->id; ?>"><?= html_escape($h->name); ?></option>
                    <?php endforeach; ?>
                </select>
                <label>HMO Enrollee Number (Optional)</label><input type="text" name="hmo_enrollee_id">
            <?php endif; ?>
            <label>Reason for Visit / Chief Complaint</label>
            <textarea name="chief_complaint" rows="2" placeholder="Briefly describe symptoms or consultation need..."></textarea>
            <button type="submit" class="btn">Confirm Appointment &amp; Get Queue Pass</button>
        <?= form_close(); ?>
    </div>
</body>
</html>
