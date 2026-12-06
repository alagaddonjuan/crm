<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($creator->display_name); ?> — Media Kit &amp; Rate Card</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #fffbeb; color: #0f172a; padding-bottom: 40px; }
        .hero { background: linear-gradient(135deg, #92400e, #F59E0B); color: #fff; padding: 28px 16px; text-align: center; }
        .wrap { max-width: 720px; margin: 18px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #fde68a; border-radius: 14px; padding: 20px; margin-bottom: 14px; box-shadow: 0 6px 16px rgba(146,64,14,0.06); }
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; }
        .stat { background: #fef3c7; border-radius: 10px; padding: 12px; text-align: center; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 10px; font-size: 14px; }
        .btn { width: 100%; padding: 12px; border: none; border-radius: 10px; background: #F59E0B; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="hero">
        <div style="font-size:12px;opacity:0.9;">Verified Creator Media Kit · <?= html_escape($creator->handle); ?></div>
        <h1 style="margin:4px 0;"><?= html_escape($creator->display_name); ?></h1>
        <div style="font-size:14px;opacity:0.95;"><?= html_escape($creator->niche); ?></div>
    </div>

    <div class="wrap">
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:12px;">
                <p style="margin:0;color:#475569;flex:1;"><?= html_escape($creator->bio); ?></p>
                <div><?= q4i_creator_render_qr_svg(site_url('creator/kit/' . $creator->kit_slug), 3); ?></div>
            </div>
            <div class="stat-grid">
                <div class="stat"><div style="font-size:18px;font-weight:800;"><?= number_format((int) $creator->total_reach); ?></div><div style="font-size:12px;color:#78350f;">Total Reach</div></div>
                <div class="stat"><div style="font-size:18px;font-weight:800;"><?= number_format((int) $creator->youtube_subs); ?></div><div style="font-size:12px;color:#78350f;">YouTube</div></div>
                <div class="stat"><div style="font-size:18px;font-weight:800;"><?= number_format((int) $creator->instagram_followers); ?></div><div style="font-size:12px;color:#78350f;">Instagram</div></div>
                <div class="stat"><div style="font-size:18px;font-weight:800;"><?= (float) $creator->avg_engagement_pct; ?>%</div><div style="font-size:12px;color:#78350f;">Avg Engagement</div></div>
            </div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 12px;">Official Sponsorship Rate Card</h3>
            <?php foreach ($creator->ratecards as $rc) : ?>
                <div style="padding:12px;border:1px solid #f1f5f9;border-radius:10px;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                    <div>
                        <strong><?= html_escape($rc->package_name); ?></strong>
                        <div style="font-size:12px;color:#64748b;"><?= html_escape($rc->deliverables_desc); ?> · <?= (int) $rc->usage_rights_days; ?>-day rights</div>
                    </div>
                    <strong style="color:#92400e;font-size:16px;"><?= q4i_creator_money($rc->rate); ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <h3 style="margin:0 0 10px;">Book Sponsorship / Submit Campaign Brief</h3>
            <?= form_open(site_url('creator/inquire')); ?>
                <input type="hidden" name="creator_id" value="<?= (int) $creator->id; ?>">
                <label style="font-size:13px;font-weight:600;">Brand / Agency Name *</label><input type="text" name="brand_name" required>
                <div style="display:flex;gap:10px;">
                    <div style="flex:1;"><label style="font-size:13px;font-weight:600;">Contact Email</label><input type="email" name="contact_email"></div>
                    <div style="flex:1;"><label style="font-size:13px;font-weight:600;">Phone / WhatsApp</label><input type="text" name="contact_phone"></div>
                </div>
                <label style="font-size:13px;font-weight:600;">Campaign Title *</label><input type="text" name="campaign_title" placeholder="e.g., Product Launch TikTok Series" required>
                <div style="display:flex;gap:10px;">
                    <div style="flex:1;"><label style="font-size:13px;font-weight:600;">Proposed Budget</label><input type="number" step="0.01" name="deal_total" value="350000" required></div>
                    <div style="flex:1;"><label style="font-size:13px;font-weight:600;">Desired Go-Live Date</label><input type="date" name="go_live_date" value="<?= date('Y-m-d', strtotime('+14 days')); ?>"></div>
                </div>
                <label style="font-size:13px;font-weight:600;">Deliverables &amp; Creative Brief</label><textarea name="brief_notes" rows="3"></textarea>
                <button type="submit" class="btn">Submit Sponsorship Brief &amp; Get Tracking Portal</button>
            <?= form_close(); ?>
        </div>
    </div>
</body>
</html>
