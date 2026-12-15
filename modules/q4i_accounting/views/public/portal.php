<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($client->entity_name); ?> — Tax Compliance &amp; Client Collaboration Portal</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding-bottom: 40px; }
        .top { background: linear-gradient(135deg, #134e4a, #0D9488); color: #fff; padding: 22px 16px; text-align: center; }
        .wrap { max-width: 780px; margin: 16px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(15,23,42,0.04); }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #ccfbf1; color: #115e59; }
        .pill-warn { background: #fef3c7; color: #92400e; }
        .pill-danger { background: #fee2e2; color: #991b1b; }
        .btn { display: inline-block; padding: 8px 13px; border: none; border-radius: 8px; background: #0D9488; color: #fff; text-decoration: none; font-weight: 700; font-size: 13px; cursor: pointer; }
        input[type=file], input[type=text], textarea { width: 100%; box-sizing: border-box; margin: 6px 0; font-size: 13px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:12px;opacity:0.9;"><?= html_escape($company_name); ?> · Client Collaboration &amp; Compliance Portal</div>
        <h2 style="margin:4px 0;"><?= html_escape($client->entity_name); ?></h2>
        <div style="font-size:13px;opacity:0.9;">TIN: <?= html_escape($client->tin_number ?: 'Pending'); ?> · RC: <?= html_escape($client->rc_number ?: '-'); ?></div>
    </div>

    <div class="wrap">
        <?php if (!empty($_GET['uploaded'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Submitted!</strong> Your document / clarification response has been recorded for your engagement team.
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

        <!-- Monthly Document & Tax Info Checklists -->
        <?php if (!empty($client->portal_checklists)) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Monthly Document &amp; Tax Information Checklist</h4>
            <?php foreach ($client->portal_checklists as $chk) : ?>
                <div style="padding:12px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;">
                        <strong><?= html_escape($chk->title ?: $chk->period_label); ?> (<?= html_escape($chk->period_label); ?>)</strong>
                        <span class="pill <?= (int) $chk->is_resolved ? '' : 'pill-warn'; ?>"><?= (int) $chk->is_resolved ? 'SUBMITTED' : 'PENDING CLIENT'; ?></span>
                    </div>
                    <div style="font-size:13px;color:#475569;margin:4px 0;"><?= html_escape($chk->message); ?></div>
                    <?php if (!(int) $chk->is_resolved && $chk->author_type === 'staff') : ?>
                        <?= form_open_multipart(site_url('tax/portal_note')); ?>
                            <input type="hidden" name="portal_token" value="<?= html_escape($client->portal_token); ?>">
                            <input type="hidden" name="item_type" value="checklist_item">
                            <input type="hidden" name="period_label" value="<?= html_escape($chk->period_label); ?>">
                            <input type="hidden" name="title" value="Re: <?= html_escape($chk->title); ?>">
                            <input type="hidden" name="resolve_note_id" value="<?= (int) $chk->id; ?>">
                            <input type="text" name="message" placeholder="Add brief note or confirmation..." required>
                            <input type="file" name="note_file" accept=".pdf,.xlsx,.xls,.csv,.png,.jpg,.jpeg,.webp">
                            <button type="submit" class="btn">Upload Checklist Document</button>
                        <?= form_close(); ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Transaction-Level Clarification Threads -->
        <div class="card">
            <h4 style="margin:0 0 10px;">Transaction Clarification Threads &amp; Receipt Drop</h4>
            <?php if (!empty($client->portal_threads)) : ?>
                <?php foreach ($client->portal_threads as $th) : ?>
                    <div style="padding:12px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;background:<?= $th->author_type === 'staff' && !(int) $th->is_resolved ? '#fffbeb' : '#fff'; ?>;">
                        <div style="display:flex;justify-content:space-between;">
                            <strong><?= html_escape($th->title ?: 'Transaction Query'); ?></strong>
                            <span class="pill <?= (int) $th->is_resolved ? '' : 'pill-warn'; ?>"><?= (int) $th->is_resolved ? 'RESOLVED' : 'NEEDS REPLY'; ?></span>
                        </div>
                        <?php if (!empty($th->bank_narration)) : ?>
                            <div style="font-size:12px;background:#f1f5f9;padding:6px 8px;border-radius:6px;margin:6px 0;">
                                <strong>Bank Row:</strong> <?= html_escape($th->bank_txn_date); ?> · <?= html_escape($th->bank_narration); ?> (<?= (float) $th->bank_in > 0 ? '+' . number_format((float) $th->bank_in, 2) : '-' . number_format((float) $th->bank_out, 2); ?>)
                            </div>
                        <?php endif; ?>
                        <div style="font-size:13px;margin:4px 0;"><strong><?= html_escape($th->author_name); ?>:</strong> <?= html_escape($th->message); ?></div>
                        <?php if ($th->author_type === 'staff' && !(int) $th->is_resolved) : ?>
                            <?= form_open_multipart(site_url('tax/portal_note')); ?>
                                <input type="hidden" name="portal_token" value="<?= html_escape($client->portal_token); ?>">
                                <input type="hidden" name="item_type" value="clarification">
                                <input type="hidden" name="linked_bank_txn_id" value="<?= (int) $th->linked_bank_txn_id; ?>">
                                <input type="hidden" name="title" value="Re: <?= html_escape($th->title); ?>">
                                <input type="hidden" name="resolve_note_id" value="<?= (int) $th->id; ?>">
                                <input type="text" name="message" placeholder="Explain this transaction..." required>
                                <input type="file" name="note_file" accept=".pdf,.png,.jpg,.jpeg,.webp">
                                <button type="submit" class="btn">Reply &amp; Attach Receipt</button>
                            <?= form_close(); ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <p style="font-size:13px;color:#64748b;margin-bottom:8px;">No flagged transactions awaiting clarification. Need to upload a receipt?</p>
            <?php endif; ?>

            <?= form_open_multipart(site_url('tax/portal_note')); ?>
                <input type="hidden" name="portal_token" value="<?= html_escape($client->portal_token); ?>">
                <input type="hidden" name="item_type" value="clarification">
                <input type="hidden" name="title" value="Direct Client Document / Receipt Submission">
                <input type="text" name="message" placeholder="Note for your accountant (e.g. Diesel receipts for Apr)..." required>
                <input type="file" name="note_file" accept=".pdf,.xlsx,.xls,.csv,.png,.jpg,.jpeg,.webp">
                <button type="submit" class="btn">Send to Accountant</button>
            <?= form_close(); ?>
        </div>

        <!-- TIN / TCC Vault Expiry Status -->
        <?php if (!empty($client->tcc_vault)) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Archived Tax Certificates &amp; TCC Status</h4>
            <?php foreach ($client->tcc_vault as $vd) : ?>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                    <span><strong><?= html_escape($vd->doc_type); ?></strong> (<?= html_escape($vd->reference_no ?: $vd->tax_authority); ?>)</span>
                    <span class="pill <?= $vd->live_status === 'expired' ? 'pill-danger' : ($vd->live_status === 'expiring_soon' ? 'pill-warn' : ''); ?>">
                        <?= html_escape($vd->expiry_date ?: 'No Expiry'); ?> · <?= html_escape(strtoupper($vd->live_status)); ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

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
