<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Online Giving &amp; First-Timer Connect</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f5f3ff; color: #0f172a; padding-bottom: 40px; }
        .hero { background: linear-gradient(135deg, #4c1d95, #7C3AED); color: #fff; padding: 28px 16px; text-align: center; }
        .wrap { max-width: 900px; margin: 20px auto; padding: 0 14px; display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; }
        .card { background: #fff; border: 1px solid #ddd6fe; border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(76,29,149,0.06); }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #334155; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .btn { width: 100%; padding: 13px; border: none; border-radius: 10px; background: #7C3AED; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
        .btn-gold { background: #D97706; }
    </style>
</head>
<body>
    <div class="hero">
        <h1 style="margin:0 0 6px;"><?= html_escape($company_name); ?></h1>
        <div style="opacity:0.92;font-size:14px;">Give Tithes, Offerings &amp; Seeds Online or Fill Out Your First-Timer Welcome Card</div>
    </div>

    <div class="wrap">
        <div class="card">
            <h3 style="margin:0 0 12px;color:#4c1d95;">Give Online (Tithe, Offering, Project)</h3>
            <?= form_open(site_url('church/give')); ?>
                <?php if ($settings['enable_campuses']) : ?>
                    <label>Campus / Parish</label>
                    <select name="campus_id">
                        <?php foreach ($campuses as $cp) : ?>
                            <option value="<?= (int) $cp->id; ?>"><?= html_escape($cp->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <label>Category *</label>
                <select name="giving_category">
                    <option value="Tithe">Tithe</option>
                    <option value="Offering">Sunday Offering</option>
                    <option value="Thanksgiving Seed">Thanksgiving Seed</option>
                    <option value="Building Project">Sanctuary Building Project</option>
                    <option value="Missions &amp; Welfare">Missions &amp; Welfare</option>
                </select>
                <label>Amount *</label><input type="number" step="0.01" name="amount" placeholder="e.g., 25000" required>
                <label>Your Name *</label><input type="text" name="donor_name" required>
                <label>Phone / WhatsApp</label><input type="text" name="donor_phone" placeholder="080...">
                <label>Prayer / Dedication Note (Optional)</label><input type="text" name="notes">
                <button type="submit" class="btn">Give Now Online (Paystack / Card)</button>
            <?= form_close(); ?>
        </div>

        <div class="card">
            <h3 style="margin:0 0 12px;color:#92400e;">First-Timer Welcome Connect Card</h3>
            <?= form_open(site_url('church/first_timer')); ?>
                <label>Full Name *</label><input type="text" name="full_name" required>
                <label>Phone / WhatsApp *</label><input type="text" name="phone" placeholder="080..." required>
                <label>Email Address</label><input type="email" name="email">
                <?php if ($settings['enable_campuses']) : ?>
                    <label>Campus Visited</label>
                    <select name="campus_id">
                        <?php foreach ($campuses as $cp) : ?>
                            <option value="<?= (int) $cp->id; ?>"><?= html_escape($cp->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <label>How Can We Pray With You?</label>
                <textarea name="prayer_request" rows="3" placeholder="Share prayer needs or ask about joining a Home Cell..."></textarea>
                <button type="submit" class="btn btn-gold">Submit Welcome Card &amp; Get Member Pass</button>
            <?= form_close(); ?>
        </div>
    </div>
</body>
</html>
