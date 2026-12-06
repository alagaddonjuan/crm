<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Book Physiotherapy Session</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .hero { background: linear-gradient(135deg, #065f46, #10B981); color: #fff; padding: 28px 16px; text-align: center; }
        .card { max-width: 520px; margin: 20px auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(15,23,42,0.06); }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #334155; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .btn { width: 100%; padding: 13px; border: none; border-radius: 10px; background: #10B981; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="hero">
        <h1 style="margin:0 0 6px;"><?= html_escape($company_name); ?></h1>
        <div style="opacity:0.92;font-size:14px;">Book Your Physiotherapy Assessment &amp; Unlock Your QR Rehab Portal</div>
    </div>

    <div class="card">
        <?= form_open(site_url('physio/book')); ?>
            <label>Select Physiotherapist *</label>
            <select name="therapist_id" required>
                <?php foreach ($therapists as $th) : ?>
                    <option value="<?= (int) $th->id; ?>"><?= html_escape($th->full_name); ?> — <?= html_escape($th->specialty); ?> (<?= q4i_physio_money($th->session_fee); ?>)</option>
                <?php endforeach; ?>
            </select>
            <?php if ($settings['enable_modalities'] && !empty($modalities)) : ?>
                <label>Equipment / Modality Bay (Optional)</label>
                <select name="modality_id">
                    <option value="0">Standard Manual Physiotherapy</option>
                    <?php foreach ($modalities as $m) : ?>
                        <option value="<?= (int) $m->id; ?>"><?= html_escape($m->name); ?> (+<?= q4i_physio_money($m->surcharge_fee); ?>)</option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <div style="display:flex;gap:10px;">
                <div style="flex:1;"><label>Preferred Date *</label><input type="date" name="appt_date" value="<?= date('Y-m-d'); ?>" required></div>
                <div style="flex:1;"><label>Preferred Time *</label><input type="time" name="appt_time" value="10:00" required></div>
            </div>
            <label>Full Name *</label><input type="text" name="full_name" required>
            <label>Phone / WhatsApp *</label><input type="text" name="phone" placeholder="080..." required>
            <label>Injury / Pain Area *</label>
            <select name="body_region">
                <?php foreach (['Lumbar Spine', 'Cervical Spine', 'Knee', 'Shoulder', 'Ankle / Foot', 'Hip / Pelvis', 'Sports General'] as $reg) : ?>
                    <option value="<?= html_escape($reg); ?>"><?= html_escape($reg); ?></option>
                <?php endforeach; ?>
            </select>
            <label>Briefly Describe Your Injury or Pain</label>
            <input type="text" name="case_title" placeholder="e.g., Lower back stiffness / Runner's knee" required>
            <label>Current Pain Level (0 = None, 10 = Severe)</label>
            <input type="number" name="baseline_pain_vas" min="0" max="10" value="5">
            <button type="submit" class="btn">Confirm Session &amp; Open Rehab Pass</button>
        <?= form_close(); ?>
    </div>
</body>
</html>
