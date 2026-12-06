<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($member->full_name); ?> — Member Portal</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f5f3ff; color: #0f172a; padding-bottom: 40px; }
        .top { background: linear-gradient(135deg, #4c1d95, #7C3AED); color: #fff; padding: 22px 16px; text-align: center; }
        .wrap { max-width: 640px; margin: 16px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #ddd6fe; border-radius: 14px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(76,29,149,0.05); }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #ede9fe; color: #5b21b6; }
        .btn { display: inline-block; padding: 8px 13px; border-radius: 8px; background: #7C3AED; color: #fff; text-decoration: none; font-weight: 700; font-size: 13px; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:12px;opacity:0.9;"><?= html_escape($company_name); ?> · Member Portal</div>
        <h2 style="margin:4px 0;"><?= html_escape($member->full_name); ?></h2>
        <div style="font-size:13px;opacity:0.9;"><?= html_escape($member->member_code); ?> · <?= html_escape($member->campus_name); ?></div>
    </div>

    <div class="wrap">
        <?php if (!empty($_GET['welcome'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Welcome to Family!</strong> Thank you for worshipping with us today. Our pastoral care team will connect with you shortly.
            </div>
        <?php endif; ?>

        <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
            <div>
                <div class="pill"><?= html_escape(ucwords(str_replace('_', ' ', $member->membership_stage))); ?></div>
                <div style="margin-top:8px;font-size:14px;">Cell / Unit: <strong><?= html_escape($member->group_name ?: 'Unassigned'); ?></strong></div>
                <?php if (!empty($member->meeting_schedule)) : ?>
                    <div style="font-size:12px;color:#475569;"><?= html_escape($member->meeting_schedule); ?></div>
                <?php endif; ?>
            </div>
            <div><?= q4i_church_render_qr_svg(site_url('church/portal/' . $member->portal_token), 3); ?></div>
        </div>

        <?php if (!empty($member->pledges)) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Your Project Pledges</h4>
            <?php foreach ($member->pledges as $pl) : ?>
                <div style="padding:10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;">
                        <strong><?= html_escape($pl->campaign_name); ?></strong>
                        <span class="pill"><?= (float) $pl->progress_pct; ?>%</span>
                    </div>
                    <div style="font-size:12px;color:#475569;margin-top:4px;">Paid <?= q4i_church_money($pl->paid_amount); ?> / Target <?= q4i_church_money($pl->target_amount); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h4 style="margin:0;">Recent Tithes &amp; Offerings</h4>
                <a class="btn" href="<?= site_url('church'); ?>">Give Online</a>
            </div>
            <?php if (empty($member->giving)) : ?>
                <p style="font-size:13px;color:#64748b;">No giving receipts logged yet.</p>
            <?php endif; ?>
            <?php foreach ($member->giving as $gv) : ?>
                <div style="padding:8px;border-bottom:1px solid #f1f5f9;font-size:13px;">
                    <strong><?= html_escape($gv->giving_category); ?></strong> — <?= q4i_church_money($gv->amount); ?>
                    <span class="pill" style="float:right;"><?= html_escape(strtoupper($gv->payment_status)); ?></span>
                    <div style="font-size:12px;color:#64748b;"><?= html_escape($gv->receipt_code); ?> · <?= html_escape($gv->given_date); ?></div>
                    <?php if ($gv->payment_status !== 'paid' && !empty($gv->perfex_invoice_id) && !empty($gv->invoice_hash)) : ?>
                        <a class="btn" style="margin-top:6px;" href="<?= site_url('invoice/' . (int) $gv->perfex_invoice_id . '/' . $gv->invoice_hash); ?>">Complete Payment Online</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
