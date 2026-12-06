<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($client->entity_name); ?> — Tax Compliance &amp; PBC Portal</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding-bottom: 40px; }
        .top { background: linear-gradient(135deg, #134e4a, #0D9488); color: #fff; padding: 22px 16px; text-align: center; }
        .wrap { max-width: 720px; margin: 16px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(15,23,42,0.04); }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #ccfbf1; color: #115e59; }
        .btn { display: inline-block; padding: 8px 13px; border: none; border-radius: 8px; background: #0D9488; color: #fff; text-decoration: none; font-weight: 700; font-size: 13px; cursor: pointer; }
        input[type=file] { margin: 6px 0; font-size: 13px; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:12px;opacity:0.9;"><?= html_escape($company_name); ?> · Compliance &amp; Audit Portal</div>
        <h2 style="margin:4px 0;"><?= html_escape($client->entity_name); ?></h2>
        <div style="font-size:13px;opacity:0.9;">TIN: <?= html_escape($client->tin_number ?: 'Pending'); ?> · RC: <?= html_escape($client->rc_number ?: '-'); ?></div>
    </div>

    <div class="wrap">
        <?php if (!empty($_GET['uploaded'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Document Uploaded!</strong> Your PBC document / receipt has been encrypted into the engagement file for audit review.
            </div>
        <?php endif; ?>

        <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
            <div>
                <div class="pill"><?= html_escape($client->entity_code); ?></div>
                <div style="margin-top:8px;font-size:14px;">Tax Office: <strong><?= html_escape($client->tax_office); ?></strong></div>
                <div style="font-size:13px;color:#475569;">Turnover Tier: <?= html_escape(ucfirst($client->turnover_tier)); ?></div>
            </div>
            <div><?= q4i_accounting_render_qr_svg(site_url('tax/portal/' . $client->portal_token), 3); ?></div>
        </div>

        <?php if (!empty($client->workpapers)) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Prepared-By-Client (PBC) &amp; Receipt Requests</h4>
            <?php foreach ($client->workpapers as $wp) : ?>
                <div style="padding:12px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;">
                        <strong><?= html_escape($wp->ref_code); ?>: <?= html_escape($wp->title); ?></strong>
                        <span class="pill"><?= html_escape(strtoupper($wp->review_stage)); ?></span>
                    </div>
                    <?php if (!empty($wp->pbc_request_notes)) : ?><div style="font-size:12px;color:#475569;margin:4px 0;"><?= html_escape($wp->pbc_request_notes); ?></div><?php endif; ?>
                    <?php if (!empty($wp->uploaded_file_url)) : ?>
                        <div style="font-size:12px;color:#0f766e;">Submitted File: <a href="<?= html_escape($wp->uploaded_file_url); ?>" target="_blank">View Document</a></div>
                    <?php endif; ?>
                    <?php if ($wp->review_stage !== 'partner_signed') : ?>
                        <?= form_open_multipart(site_url('tax/upload_pbc')); ?>
                            <input type="hidden" name="portal_token" value="<?= html_escape($client->portal_token); ?>">
                            <input type="hidden" name="workpaper_id" value="<?= (int) $wp->id; ?>">
                            <input type="file" name="pbc_file" required>
                            <button type="submit" class="btn">Upload Schedule / Receipt</button>
                        <?= form_close(); ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="card">
            <h4 style="margin:0 0 10px;">Statutory Tax Filings &amp; Receipts</h4>
            <?php if (empty($client->filings)) : ?>
                <p style="font-size:13px;color:#64748b;">No filings scheduled yet.</p>
            <?php endif; ?>
            <?php foreach ($client->filings as $f) : ?>
                <div style="padding:10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;">
                        <strong><?= html_escape($f->tax_type); ?> (<?= html_escape($f->period_label); ?>)</strong>
                        <span class="pill"><?= html_escape(strtoupper($f->alert_bucket)); ?></span>
                    </div>
                    <div style="font-size:12px;color:#475569;margin-top:4px;">
                        Due: <?= html_escape($f->due_date); ?>
                        <?php if (!empty($f->receipt_reference)) : ?> · Receipt Ref: <strong><?= html_escape($f->receipt_reference); ?></strong><?php endif; ?>
                    </div>
                    <?php if ((int) $f->perfex_invoice_id > 0 && !empty($f->invoice_hash) && $f->payment_status !== 'paid') : ?>
                        <a class="btn" style="margin-top:6px;" href="<?= site_url('invoice/' . (int) $f->perfex_invoice_id . '/' . $f->invoice_hash); ?>">Pay Filing Fee Online</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
