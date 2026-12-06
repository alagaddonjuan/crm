<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($deal->campaign_title); ?> — Client Cut Review &amp; Approval</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding-bottom: 40px; }
        .top { background: linear-gradient(135deg, #92400e, #F59E0B); color: #fff; padding: 22px 16px; text-align: center; }
        .wrap { max-width: 720px; margin: 16px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(15,23,42,0.04); }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #92400e; }
        .btn { display: inline-block; padding: 9px 14px; border: none; border-radius: 8px; background: #0EA5E9; color: #fff; text-decoration: none; font-weight: 700; font-size: 13px; cursor: pointer; }
        .btn-green { background: #10B981; }
        input, textarea { width: 100%; box-sizing: border-box; padding: 9px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 8px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:12px;opacity:0.9;"><?= html_escape($company_name); ?> · Campaign Review Portal</div>
        <h2 style="margin:4px 0;"><?= html_escape($deal->campaign_title); ?></h2>
        <div style="font-size:13px;opacity:0.9;"><?= html_escape($deal->brand_name); ?> · <?= html_escape($deal->deal_code); ?></div>
    </div>

    <div class="wrap">
        <?php if (!empty($_GET['submitted'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Brief Received!</strong> Bookmark this portal to review video drafts, leave timecode notes, and pay invoices online.
            </div>
        <?php endif; ?>
        <?php if (!empty($_GET['approved'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Deliverable Approved!</strong> Final balance invoice status has been updated below.
            </div>
        <?php endif; ?>
        <?php if (!empty($_GET['noted'])) : ?>
            <div class="card" style="background:#dbeafe;border-color:#93c5fd;color:#1e40af;">
                <strong>Timecode Note Saved!</strong> The editor has received your revision timestamp.
            </div>
        <?php endif; ?>

        <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
            <div>
                <div class="pill">Stage: <?= html_escape(strtoupper($deal->stage)); ?></div>
                <div style="margin-top:8px;font-size:14px;">
                    Deal Total: <strong><?= q4i_creator_money($deal->deal_total); ?></strong> · Paid: <strong><?= q4i_creator_money($deal->paid_amount); ?></strong>
                </div>
                <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
                    <?php if ((int) $deal->deposit_invoice_id > 0 && !empty($deal->deposit_invoice_hash) && $deal->payment_status === 'unpaid') : ?>
                        <a class="btn" href="<?= site_url('invoice/' . (int) $deal->deposit_invoice_id . '/' . $deal->deposit_invoice_hash); ?>">Pay Deposit Invoice</a>
                    <?php endif; ?>
                    <?php if ((int) $deal->balance_invoice_id > 0 && !empty($deal->balance_invoice_hash) && $deal->payment_status !== 'paid') : ?>
                        <a class="btn btn-green" href="<?= site_url('invoice/' . (int) $deal->balance_invoice_id . '/' . $deal->balance_invoice_hash); ?>">Pay Final Balance Invoice</a>
                    <?php endif; ?>
                </div>
            </div>
            <div><?= q4i_creator_render_qr_svg(site_url('creator/review/' . $deal->review_token), 3); ?></div>
        </div>

        <div class="card">
            <h4 style="margin:0 0 10px;">Campaign Cuts &amp; Deliverables</h4>
            <?php if (empty($deal->deliverables)) : ?>
                <p style="font-size:13px;color:#64748b;">No draft cuts uploaded yet.</p>
            <?php endif; ?>
            <?php foreach ($deal->deliverables as $del) : ?>
                <div style="padding:12px;border:1px solid #f1f5f9;border-radius:10px;margin-bottom:12px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <strong><?= html_escape($del->title); ?> (<?= html_escape($del->platform); ?>)</strong>
                        <span class="pill"><?= html_escape(strtoupper($del->client_status)); ?></span>
                    </div>
                    <div style="margin:8px 0;">
                        <?php if (!empty($del->preview_url)) : ?><a class="btn" href="<?= html_escape($del->preview_url); ?>" target="_blank">Watch Draft Link</a> <?php endif; ?>
                        <?php if (!empty($del->preview_file_url)) : ?><a class="btn" href="<?= html_escape($del->preview_file_url); ?>" target="_blank">Open Uploaded Cut</a> <?php endif; ?>
                        <?php if ($del->client_status !== 'approved') : ?>
                            <?= form_open(site_url('creator/approve_deliverable'), ['style' => 'display:inline;']); ?>
                                <input type="hidden" name="review_token" value="<?= html_escape($deal->review_token); ?>">
                                <input type="hidden" name="deliverable_id" value="<?= (int) $del->id; ?>">
                                <button type="submit" class="btn btn-green">Approve Final Cut</button>
                            <?= form_close(); ?>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($del->revisions)) : ?>
                        <div style="background:#f8fafc;padding:8px;border-radius:6px;margin-bottom:8px;">
                            <?php foreach ($del->revisions as $rev) : ?>
                                <div style="font-size:12px;margin-bottom:3px;"><code>[<?= html_escape($rev->timecode); ?>]</code> <?= html_escape($rev->comment_text); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($del->client_status !== 'approved') : ?>
                        <?= form_open(site_url('creator/add_revision')); ?>
                            <input type="hidden" name="review_token" value="<?= html_escape($deal->review_token); ?>">
                            <input type="hidden" name="deliverable_id" value="<?= (int) $del->id; ?>">
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="timecode" placeholder="00:42" style="width:90px;" required>
                                <input type="text" name="comment_text" placeholder="Leave frame feedback or edit request..." required>
                            </div>
                            <button type="submit" class="btn" style="background:#64748B;">Post Timecode Feedback</button>
                        <?= form_close(); ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
