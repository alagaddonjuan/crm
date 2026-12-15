<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'ocr']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #0D9488;">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-5">
                                <form method="get" action="<?= admin_url('q4i_accounting/ocr'); ?>">
                                    <label class="small text-muted">Active Client Entity</label>
                                    <select name="client_id" class="selectpicker" data-width="100%" data-live-search="true" onchange="this.form.submit();">
                                        <?php foreach ($clients as $cl) : ?>
                                            <option value="<?= (int) $cl->id; ?>" <?= ((int) $cl->id === (int) $active_client_id) ? 'selected' : ''; ?>>
                                                <?= html_escape($cl->entity_name); ?> (<?= html_escape($cl->entity_code); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </div>
                            <div class="col-md-7 text-right" style="padding-top:18px;">
                                <span class="label label-info" style="font-size:12px;padding:6px 10px;">
                                    AI Mode: <?= html_escape(strtoupper(str_replace('_', ' ', $wallet->ai_mode))); ?>
                                    <?= $wallet->ai_mode === 'managed_credits' ? ' • ' . number_format((float) $wallet->credit_balance, 2) . ' Credits' : ' • Client BYOK Active'; ?>
                                </span>
                                <?php if ((int) $active_client_id > 0) : ?>
                                    <a href="<?= admin_url('q4i_accounting/scan_mailbox_ocr?client_id=' . (int) $active_client_id); ?>" class="btn btn-default btn-sm tw-ml-2">
                                        <i class="fa fa-envelope-open-text"></i> Pull Mailbox Forwarded Receipts
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ((int) $active_client_id <= 0) : ?>
                <div class="col-md-12"><div class="panel_s"><div class="panel-body text-center">Select or onboard a client entity first.</div></div></div>
            <?php else : ?>
                <!-- Bulk Upload & Mobile Camera Capture Bar -->
                <div class="col-md-12 tw-mb-3">
                    <div class="panel_s tw-mb-0">
                        <div class="panel-body">
                            <?= form_open_multipart(admin_url('q4i_accounting/upload_ocr_docs'), ['class' => 'row']); ?>
                                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                <div class="col-md-5">
                                    <label class="small">Bulk Receipts / Supplier Invoices (PDF, JPG, PNG, WEBP) or Camera</label>
                                    <input type="file" name="ocr_files[]" multiple accept="image/*,application/pdf" capture="environment" class="form-control input-sm" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="small">Channel</label>
                                    <select name="source_channel" class="form-control input-sm">
                                        <option value="upload">Web Bulk Upload</option>
                                        <option value="camera">Mobile Camera Scan</option>
                                    </select>
                                </div>
                                <div class="col-md-3" style="padding-top:24px;">
                                    <label class="checkbox-inline small"><input type="checkbox" name="run_ai_immediately" value="1" checked> Run AI Vision OCR Immediately</label>
                                </div>
                                <div class="col-md-2" style="padding-top:18px;">
                                    <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fa fa-cloud-arrow-up"></i> Upload Batch</button>
                                </div>
                            <?= form_close(); ?>
                        </div>
                    </div>
                </div>

                <!-- SPLIT-SCREEN VERIFICATION WORKSPACE -->
                <?php if (!empty($active_doc)) : ?>
                    <?php
                    $conf       = json_decode((string) ($active_doc->confidence_json ?? ''), true) ?: [];
                    $docUrl     = base_url(ltrim(str_replace('\\', '/', $active_doc->file_path), '/'));
                    $isPdf      = stripos((string) $active_doc->mime_type, 'pdf') !== false;
                    $lowBg      = static function ($field) use ($conf) {
                        return isset($conf[$field]) && (float) $conf[$field] < 0.80 ? 'border:2px solid #f59e0b;background:#fffbeb;' : '';
                    };
                    ?>
                    <div class="col-md-6">
                        <div class="panel_s" style="border-top:4px solid #0878F8;">
                            <div class="panel-body">
                                <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                                    <h4 class="tw-my-0 tw-font-bold">Split-Screen Verification (#<?= (int) $active_doc->id; ?>)</h4>
                                    <div>
                                        <span class="label label-<?= $active_doc->ocr_status === 'posted' ? 'success' : ($active_doc->ocr_status === 'extracted' ? 'info' : 'warning'); ?>">
                                            <?= html_escape(strtoupper($active_doc->ocr_status)); ?>
                                        </span>
                                        <a href="<?= admin_url('q4i_accounting/run_ocr_extract/' . (int) $active_doc->id . '?client_id=' . (int) $active_client_id); ?>" class="btn btn-xs btn-default tw-ml-1">
                                            <i class="fa fa-wand-magic-sparkles"></i> <?= $active_doc->ocr_status === 'queued' ? 'Run AI Extract (1 Credit)' : 'Re-Run OCR'; ?>
                                        </a>
                                    </div>
                                </div>

                                <?= form_open(admin_url('q4i_accounting/post_ocr_voucher')); ?>
                                    <input type="hidden" name="doc_id" value="<?= (int) $active_doc->id; ?>">
                                    <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">

                                    <div class="row">
                                        <div class="col-md-7"><div class="form-group"><label>Vendor / Supplier Name *</label><input type="text" name="vendor_name" class="form-control" style="<?= $lowBg('vendor_name'); ?>" value="<?= html_escape($active_doc->vendor_name ?: ''); ?>" required></div></div>
                                        <div class="col-md-5"><div class="form-group"><label>Vendor TIN</label><input type="text" name="vendor_tin" class="form-control" value="<?= html_escape($active_doc->vendor_tin ?: ''); ?>"></div></div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4"><div class="form-group"><label>Invoice / Receipt #</label><input type="text" name="invoice_number" class="form-control" value="<?= html_escape($active_doc->invoice_number ?: ''); ?>"></div></div>
                                        <div class="col-md-4"><div class="form-group"><label>Document Date *</label><input type="date" name="doc_date" class="form-control" style="<?= $lowBg('doc_date'); ?>" value="<?= html_escape($active_doc->doc_date ?: date('Y-m-d')); ?>" required></div></div>
                                        <div class="col-md-4"><div class="form-group"><label>Cost Center</label><input type="text" name="cost_center_code" class="form-control" value="HQ"></div></div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-3"><div class="form-group"><label>Subtotal</label><input type="number" step="0.01" name="subtotal" class="form-control" value="<?= number_format((float) $active_doc->subtotal, 2, '.', ''); ?>"></div></div>
                                        <div class="col-md-3"><div class="form-group"><label>VAT Amount</label><input type="number" step="0.01" name="vat_amount" class="form-control" style="<?= $lowBg('vat_amount'); ?>" value="<?= number_format((float) $active_doc->vat_amount, 2, '.', ''); ?>"></div></div>
                                        <div class="col-md-3"><div class="form-group"><label>WHT Deducted</label><input type="number" step="0.01" name="wht_amount" class="form-control" value="<?= number_format((float) $active_doc->wht_amount, 2, '.', ''); ?>"></div></div>
                                        <div class="col-md-3"><div class="form-group"><label>Total Gross *</label><input type="number" step="0.01" name="total_amount" class="form-control" style="<?= $lowBg('total_amount'); ?>" value="<?= number_format((float) $active_doc->total_amount, 2, '.', ''); ?>" required></div></div>
                                    </div>

                                    <hr class="tw-my-2">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group"><label>Debit Expense / Asset Account *</label>
                                                <select name="expense_account_id" class="selectpicker" data-width="100%" data-live-search="true" required>
                                                    <option value="">-- Select Expense/Asset --</option>
                                                    <?php foreach ($accounts as $a) : if (in_array($a->account_type, ['expense', 'cogs', 'asset'], true)) : ?>
                                                        <option value="<?= (int) $a->id; ?>"><?= html_escape($a->code . ' — ' . $a->name); ?></option>
                                                    <?php endif; endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group"><label>Credit Bank / Cash / Payable *</label>
                                                <select name="credit_account_id" class="selectpicker" data-width="100%" data-live-search="true" required>
                                                    <option value="">-- Select Bank/Cash/AP --</option>
                                                    <?php foreach ($accounts as $a) : if (in_array($a->sub_type, ['cash_bank', 'ap', 'loan'], true) || in_array($a->account_type, ['asset', 'liability'], true)) : ?>
                                                        <option value="<?= (int) $a->id; ?>"><?= html_escape($a->code . ' — ' . $a->name); ?></option>
                                                    <?php endif; endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group"><label>Input VAT Account (Optional)</label>
                                                <select name="vat_account_id" class="form-control input-sm">
                                                    <option value="0">-- Include VAT inside Expense --</option>
                                                    <?php foreach ($accounts as $a) : if ($a->sub_type === 'vat_input') : ?>
                                                        <option value="<?= (int) $a->id; ?>" selected><?= html_escape($a->code . ' — ' . $a->name); ?></option>
                                                    <?php endif; endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group"><label>WHT Payable Account (Optional)</label>
                                                <select name="wht_account_id" class="form-control input-sm">
                                                    <option value="0">-- No WHT Split --</option>
                                                    <?php foreach ($accounts as $a) : if ($a->sub_type === 'wht') : ?>
                                                        <option value="<?= (int) $a->id; ?>"><?= html_escape($a->code . ' — ' . $a->name); ?></option>
                                                    <?php endif; endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ((int) $active_doc->posted_journal_id > 0) : ?>
                                        <div class="alert alert-success tw-mb-0">
                                            <i class="fa fa-link"></i> Permanently vouched to Journal ID #<?= (int) $active_doc->posted_journal_id; ?>.
                                            <a href="<?= admin_url('q4i_accounting/ledger?client_id=' . (int) $active_client_id . '#tab_journals'); ?>" class="alert-link">View in GL &rarr;</a>
                                        </div>
                                    <?php else : ?>
                                        <button type="submit" class="btn btn-success btn-block"><i class="fa fa-check-double"></i> Verify &amp; Post Balanced Voucher to GL</button>
                                    <?php endif; ?>
                                <?= form_close(); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right Pane: High-Res Source Receipt / PDF Viewer -->
                    <div class="col-md-6">
                        <div class="panel_s">
                            <div class="panel-body">
                                <div class="tw-flex tw-justify-between tw-items-center tw-mb-2">
                                    <h5 class="tw-my-0 tw-font-bold">Original Source Document Preview</h5>
                                    <a href="<?= html_escape($docUrl); ?>" target="_blank" class="btn btn-xs btn-default"><i class="fa fa-external-link"></i> Open Full Resolution</a>
                                </div>
                                <div style="border:1px solid #e2e8f0;border-radius:6px;background:#f8fafc;height:520px;overflow:auto;display:flex;align-items:center;justify-content:center;">
                                    <?php if ($isPdf) : ?>
                                        <iframe src="<?= html_escape($docUrl); ?>" style="width:100%;height:100%;border:0;"></iframe>
                                    <?php else : ?>
                                        <img src="<?= html_escape($docUrl); ?>" alt="Receipt Preview" style="max-width:100%;max-height:100%;object-fit:contain;">
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Queue List -->
                <div class="col-md-12">
                    <div class="panel_s">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Client OCR Voucher Queue</h4>
                            <div class="table-responsive">
                                <table class="table table-striped table-condensed">
                                    <thead><tr><th>ID &amp; Channel</th><th>Vendor / Invoice #</th><th>Date</th><th class="text-right">VAT</th><th class="text-right">Total</th><th>Status</th><th>Action</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($docs)) : ?>
                                            <tr><td colspan="7" class="text-center text-muted">No receipts uploaded for OCR yet.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($docs as $d) : ?>
                                            <tr style="<?= (!empty($active_doc) && (int) $active_doc->id === (int) $d->id) ? 'background:#eff6ff;' : ''; ?>">
                                                <td>#<?= (int) $d->id; ?> <span class="label label-default"><?= html_escape($d->source_channel); ?></span></td>
                                                <td><strong><?= html_escape($d->vendor_name ?: '(Pending OCR)'); ?></strong> <?= $d->invoice_number ? '• #' . html_escape($d->invoice_number) : ''; ?></td>
                                                <td><?= html_escape($d->doc_date ?: '-'); ?></td>
                                                <td class="text-right"><?= number_format((float) $d->vat_amount, 2); ?></td>
                                                <td class="text-right"><strong><?= number_format((float) $d->total_amount, 2); ?></strong></td>
                                                <td><span class="label label-<?= $d->ocr_status === 'posted' ? 'success' : ($d->ocr_status === 'extracted' ? 'info' : 'warning'); ?>"><?= html_escape(strtoupper($d->ocr_status)); ?></span></td>
                                                <td><a href="<?= admin_url('q4i_accounting/ocr?client_id=' . (int) $active_client_id . '&doc_id=' . (int) $d->id); ?>" class="btn btn-xs btn-primary">Inspect / Verify</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
