<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($project->title); ?> — Staging UAT &amp; Sign-Off Portal</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding-bottom: 40px; }
        .top { background: linear-gradient(135deg, #312e81, #6366F1); color: #fff; padding: 22px 16px; text-align: center; }
        .wrap { max-width: 720px; margin: 16px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(49,46,129,0.05); }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #e0e7ff; color: #3730a3; }
        .btn { display: inline-block; padding: 9px 14px; border: none; border-radius: 8px; background: #6366F1; color: #fff; text-decoration: none; font-weight: 700; font-size: 13px; cursor: pointer; }
        .btn-green { background: #10B981; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 9px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 10px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:12px;opacity:0.9;"><?= html_escape($company_name); ?> · Client UAT Portal</div>
        <h2 style="margin:4px 0;"><?= html_escape($project->title); ?></h2>
        <div style="font-size:13px;opacity:0.9;"><?= html_escape($project->company_name); ?> · <?= html_escape($project->project_code); ?></div>
    </div>

    <div class="wrap">
        <?php if (!empty($_GET['approved'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Thank You!</strong> Your sign-off has been recorded and the corresponding invoice is ready below.
            </div>
        <?php endif; ?>
        <?php if (!empty($_GET['bug'])) : ?>
            <div class="card" style="background:#dbeafe;border-color:#93c5fd;color:#1e40af;">
                <strong>UAT Issue Logged!</strong> Our engineering team has received your feedback and screenshot.
            </div>
        <?php endif; ?>

        <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
            <div>
                <div class="pill"><?= html_escape($project->tech_stack); ?></div>
                <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
                    <?php if (!empty($project->staging_url)) : ?>
                        <a class="btn" href="<?= html_escape($project->staging_url); ?>" target="_blank">Open Staging Preview</a>
                    <?php endif; ?>
                    <?php if (!empty($project->production_url)) : ?>
                        <a class="btn btn-green" href="<?= html_escape($project->production_url); ?>" target="_blank">Open Live Site</a>
                    <?php endif; ?>
                </div>
            </div>
            <div><?= q4i_devagency_render_qr_svg(site_url('agency/portal/' . $project->portal_token), 3); ?></div>
        </div>

        <div class="card">
            <h4 style="margin:0 0 10px;">Milestones &amp; Client Sign-Off</h4>
            <?php foreach ($project->milestones as $ms) : ?>
                <div style="padding:12px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                        <strong>M<?= (int) $ms->milestone_order; ?>: <?= html_escape($ms->title); ?> — <?= q4i_devagency_money($ms->amount); ?></strong>
                        <span class="pill"><?= html_escape(strtoupper($ms->uat_status)); ?></span>
                    </div>
                    <div style="font-size:13px;color:#475569;margin:4px 0 8px;"><?= html_escape($ms->deliverables); ?> (Due <?= html_escape($ms->due_date); ?>)</div>
                    <?php if ($ms->uat_status !== 'client_approved') : ?>
                        <?= form_open(site_url('agency/approve_milestone'), ['style' => 'display:inline;']); ?>
                            <input type="hidden" name="portal_token" value="<?= html_escape($project->portal_token); ?>">
                            <input type="hidden" name="milestone_id" value="<?= (int) $ms->id; ?>">
                            <button type="submit" class="btn btn-green">Approve Milestone (UAT Sign-Off)</button>
                        <?= form_close(); ?>
                    <?php elseif ((int) $ms->perfex_invoice_id > 0 && !empty($ms->invoice_hash) && $ms->payment_status !== 'paid') : ?>
                        <a class="btn" href="<?= site_url('invoice/' . (int) $ms->perfex_invoice_id . '/' . $ms->invoice_hash); ?>">Pay Milestone Invoice Online</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($project->change_requests)) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Requested Feature Additions (Change Requests)</h4>
            <?php foreach ($project->change_requests as $cr) : ?>
                <div style="padding:12px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;">
                        <strong><?= html_escape($cr->cr_code); ?>: <?= html_escape($cr->title); ?></strong>
                        <strong><?= q4i_devagency_money($cr->fee_amount); ?></strong>
                    </div>
                    <div style="font-size:12px;color:#64748b;margin:4px 0 8px;"><?= (float) $cr->extra_hours; ?> hrs · Status: <?= html_escape(strtoupper($cr->status)); ?></div>
                    <?php if ($cr->status !== 'approved') : ?>
                        <?= form_open(site_url('agency/approve_cr'), ['style' => 'display:inline;']); ?>
                            <input type="hidden" name="portal_token" value="<?= html_escape($project->portal_token); ?>">
                            <input type="hidden" name="cr_id" value="<?= (int) $cr->id; ?>">
                            <button type="submit" class="btn">Approve Quote &amp; Unlock Build</button>
                        <?= form_close(); ?>
                    <?php elseif ((int) $cr->perfex_invoice_id > 0 && !empty($cr->invoice_hash) && $cr->payment_status !== 'paid') : ?>
                        <a class="btn" href="<?= site_url('invoice/' . (int) $cr->perfex_invoice_id . '/' . $cr->invoice_hash); ?>">Pay Change Request Invoice</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="card">
            <h4 style="margin:0 0 10px;">Report Staging Bug / UAT Feedback</h4>
            <?= form_open_multipart(site_url('agency/report_bug')); ?>
                <input type="hidden" name="portal_token" value="<?= html_escape($project->portal_token); ?>">
                <label style="font-size:13px;font-weight:600;">Issue Summary *</label><input type="text" name="title" required placeholder="e.g., Mobile menu overlaps hero headline">
                <label style="font-size:13px;font-weight:600;">Severity</label>
                <select name="severity">
                    <option value="normal">Normal</option>
                    <option value="high">High (Broken Flow)</option>
                    <option value="critical">Critical Blocker</option>
                    <option value="cosmetic">Cosmetic / Text</option>
                </select>
                <label style="font-size:13px;font-weight:600;">Details / Page URL</label><textarea name="description" rows="2"></textarea>
                <label style="font-size:13px;font-weight:600;">Attach Screenshot (Optional)</label><input type="file" name="screenshot">
                <button type="submit" class="btn" style="width:100%;">Submit UAT Issue</button>
            <?= form_close(); ?>
        </div>
    </div>
</body>
</html>
