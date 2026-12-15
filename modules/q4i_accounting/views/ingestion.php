<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'ingestion']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #0878F8;">
                    <div class="panel-body">
                        <form method="get" action="<?= admin_url('q4i_accounting/ingestion'); ?>" class="row">
                            <div class="col-md-5">
                                <label class="small text-muted">Active Client Workspace</label>
                                <select name="client_id" class="selectpicker" data-width="100%" data-live-search="true" onchange="this.form.submit();">
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>" <?= ((int) $cl->id === (int) $active_client_id) ? 'selected' : ''; ?>>
                                            <?= html_escape($cl->entity_name); ?> (<?= html_escape($cl->entity_code); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-7" style="padding-top:22px;">
                                <span class="text-muted small"><i class="fa fa-info-circle text-info"></i> Zero-template ingestion adapts to any client Excel/CSV export, blocks duplicate rows via SHA-256 hashing, and detects running-balance gaps.</span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php if ((int) $active_client_id <= 0) : ?>
                <div class="col-md-12"><div class="panel_s"><div class="panel-body text-center">Onboard a client entity and seed its Chart of Accounts before importing statements.</div></div></div>
            <?php else : ?>
                <!-- Upload / Preview Column -->
                <div class="col-md-5">
                    <div class="panel_s">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-file-excel text-success"></i> Upload Client Excel / CSV Statement</h4>
                            <?php if (empty($bank_accounts)) : ?>
                                <div class="alert alert-warning">No Bank GL accounts found yet for this client. <a href="<?= admin_url('q4i_accounting/ledger?client_id=' . (int) $active_client_id . '#tab_coa'); ?>">Seed COA in GL &rarr;</a></div>
                            <?php endif; ?>
                            <?= form_open_multipart(admin_url('q4i_accounting/preview_excel')); ?>
                                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                <div class="form-group">
                                    <label>Target Bank / Cash Ledger Account *</label>
                                    <select name="bank_account_id" class="form-control" required>
                                        <?php foreach ($bank_accounts as $ba) : ?>
                                            <option value="<?= (int) $ba->id; ?>"><?= html_escape($ba->code . ' — ' . $ba->name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Use Saved Mapping Profile (Optional — skips Step 2)</label>
                                    <select name="existing_profile_id" class="form-control">
                                        <option value="0">-- Map Columns Visually (New Layout) --</option>
                                        <?php foreach ($profiles as $prof) : ?>
                                            <option value="<?= (int) $prof->id; ?>"><?= html_escape($prof->profile_name); ?> (Hdr Row <?= (int) $prof->header_row_index; ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Spreadsheet File (.xlsx, .xls, .csv) *</label>
                                    <input type="file" name="statement_file" accept=".xlsx,.xls,.csv" class="form-control" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-upload"></i> Upload &amp; Inspect Columns</button>
                            <?= form_close(); ?>
                        </div>
                    </div>

                    <!-- Auto-Categorization Rules -->
                    <div class="panel_s">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-mb-2 tw-font-bold"><i class="fa fa-robot text-info"></i> Auto-Categorization Rules</h4>
                            <?= form_open(admin_url('q4i_accounting/save_rec_rule'), ['class' => 'tw-mb-3']); ?>
                                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                <div class="row">
                                    <div class="col-md-5"><input type="text" name="pattern" class="form-control input-sm" placeholder="Keyword (e.g. SMS ALERT, EMTL)" required></div>
                                    <div class="col-md-4">
                                        <select name="target_account_id" class="form-control input-sm" required>
                                            <option value="">-- Target Account --</option>
                                            <?php foreach ($accounts as $a) : ?>
                                                <option value="<?= (int) $a->id; ?>"><?= html_escape($a->code . ' ' . $a->name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3"><button type="submit" class="btn btn-info btn-sm btn-block">Add Rule</button></div>
                                </div>
                            <?= form_close(); ?>
                            <div class="table-responsive" style="max-height:210px;overflow-y:auto;">
                                <table class="table table-condensed table-striped">
                                    <thead><tr><th>Keyword Pattern</th><th>Direction</th><th>Hits</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($rules)) : ?>
                                            <tr><td colspan="3" class="text-muted text-center">No rules yet.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($rules as $rl) : ?>
                                            <tr><td><code><?= html_escape($rl->pattern); ?></code></td><td><?= html_escape(strtoupper($rl->direction)); ?></td><td><?= (int) $rl->hit_count; ?></td></tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Visual Mapper OR Import Jobs & Gap Warnings -->
                <div class="col-md-7">
                    <?php if (!empty($preview)) : ?>
                        <?php
                        $hdrIdx  = (int) ($preview['suggested_header_row'] ?? 1);
                        $hdrCols = $preview['preview_rows'][$hdrIdx - 1] ?? ($preview['preview_rows'][0] ?? []);
                        $sMap    = $preview['suggested_map'] ?? [];
                        ?>
                        <div class="panel_s" style="border-left:4px solid #10B981;">
                            <div class="panel-body">
                                <h4 class="tw-mt-0 tw-mb-2 tw-font-bold text-success"><i class="fa fa-table-columns"></i> Visual Column Mapper: <?= html_escape($staged_name); ?></h4>
                                <?= form_open(admin_url('q4i_accounting/run_excel_import')); ?>
                                    <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                    <input type="hidden" name="staged_rel" value="<?= html_escape($staged_rel); ?>">
                                    <input type="hidden" name="staged_name" value="<?= html_escape($staged_name); ?>">

                                    <div class="row">
                                        <div class="col-md-5"><div class="form-group"><label>Save Profile As *</label><input type="text" name="profile_name" class="form-control input-sm" value="Bank Layout <?= date('M Y'); ?>" required></div></div>
                                        <div class="col-md-4">
                                            <div class="form-group"><label>Target Bank GL *</label>
                                                <select name="bank_account_id" class="form-control input-sm" required>
                                                    <?php foreach ($bank_accounts as $ba) : ?>
                                                        <option value="<?= (int) $ba->id; ?>"><?= html_escape($ba->code . ' — ' . $ba->name); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-3"><div class="form-group"><label>Header Row #</label><input type="number" min="1" name="header_row_index" value="<?= $hdrIdx; ?>" class="form-control input-sm"></div></div>
                                    </div>

                                    <div class="row">
                                        <?php
                                        $mapFields = [
                                            'col_date'          => ['Date *', $sMap['date'] ?? -1],
                                            'col_narration'     => ['Narration *', $sMap['narration'] ?? -1],
                                            'col_reference'     => ['Reference', $sMap['reference'] ?? -1],
                                            'col_money_in'      => ['Money In (Credit)', $sMap['money_in'] ?? -1],
                                            'col_money_out'     => ['Money Out (Debit)', $sMap['money_out'] ?? -1],
                                            'col_signed_amount' => ['OR Signed Amount', $sMap['signed_amount'] ?? -1],
                                            'col_balance'       => ['Running Balance', $sMap['balance'] ?? -1],
                                        ];
                                        foreach ($mapFields as $fName => [$fLabel, $fSel]) :
                                        ?>
                                            <div class="col-md-4"><div class="form-group">
                                                <label class="small"><?= html_escape($fLabel); ?></label>
                                                <select name="<?= $fName; ?>" class="form-control input-sm">
                                                    <option value="-1">-- Not Mapped --</option>
                                                    <?php foreach ($hdrCols as $cIdx => $cText) : ?>
                                                        <option value="<?= (int) $cIdx; ?>" <?= ((int) $cIdx === (int) $fSel) ? 'selected' : ''; ?>>
                                                            Col <?= (int) ($cIdx + 1); ?>: <?= html_escape($cText ?: '(Blank)'); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div></div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="table-responsive tw-mb-3" style="max-height:190px;overflow:auto;">
                                        <table class="table table-bordered table-condensed small">
                                            <?php foreach ($preview['preview_rows'] as $rIdx => $rVals) : ?>
                                                <tr style="<?= ($rIdx + 1) === $hdrIdx ? 'background:#ecfdf5;font-weight:bold;' : ''; ?>">
                                                    <td>#<?= (int) ($rIdx + 1); ?></td>
                                                    <?php foreach ($rVals as $cell) : ?>
                                                        <td><?= html_escape(mb_strimwidth((string) $cell, 0, 28, '..')); ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </table>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-block"><i class="fa fa-check-circle"></i> Save Mapping Profile &amp; Run Ingestion</button>
                                <?= form_close(); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="panel_s">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Statement Import Jobs &amp; Integrity Diagnostics</h4>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead><tr><th>File &amp; Date</th><th>Progress</th><th>Duplicates Blocked</th><th>Balance Gaps</th><th>Action</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($imports)) : ?>
                                            <tr><td colspan="5" class="text-center text-muted">No Excel or CSV statements imported for this client yet.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($imports as $imp) : ?>
                                            <?php $gaps = json_decode((string) $imp->gap_warnings_json, true) ?: []; ?>
                                            <tr>
                                                <td><strong><?= html_escape($imp->file_name); ?></strong><br><small class="text-muted"><?= html_escape($imp->created_at); ?></small></td>
                                                <td>
                                                    <strong><?= (int) $imp->processed_rows; ?> / <?= (int) $imp->total_rows; ?></strong><br>
                                                    <span class="label label-<?= $imp->job_status === 'completed' ? 'success' : ($imp->job_status === 'failed' ? 'danger' : 'warning'); ?>"><?= html_escape(strtoupper($imp->job_status)); ?></span>
                                                </td>
                                                <td><span class="badge"><?= (int) $imp->duplicate_rows; ?></span></td>
                                                <td>
                                                    <?php if (empty($gaps)) : ?>
                                                        <span class="label label-success">Continuity OK</span>
                                                    <?php else : ?>
                                                        <span class="label label-danger"><?= count($gaps); ?> Gap(s) Flagged</span>
                                                        <div class="small text-danger tw-mt-1">Row <?= (int) ($gaps[0]['row_number'] ?? 0); ?>: Exp <?= number_format((float) ($gaps[0]['expected_balance'] ?? 0), 2); ?> vs <?= number_format((float) ($gaps[0]['actual_balance'] ?? 0), 2); ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (in_array($imp->job_status, ['queued', 'processing'], true)) : ?>
                                                        <a href="<?= admin_url('q4i_accounting/process_import_now/' . (int) $imp->id . '?client_id=' . (int) $active_client_id); ?>" class="btn btn-xs btn-warning">Process Next Batch</a>
                                                    <?php else : ?>
                                                        <a href="<?= admin_url('q4i_accounting/reconcile?client_id=' . (int) $active_client_id); ?>" class="btn btn-xs btn-info">Open Rec Queue &rarr;</a>
                                                    <?php endif; ?>
                                                </td>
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
