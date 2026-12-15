<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$qSum = $queue_summary ?: [];
$cnt = static function ($k) use ($qSum) { return (int) ($qSum[$k]->cnt ?? 0); };
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'reconcile']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-left:4px solid #10B981;">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-5">
                                <form method="get" action="<?= admin_url('q4i_accounting/reconcile'); ?>">
                                    <input type="hidden" name="queue" value="<?= html_escape($queue_filter); ?>">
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
                            <div class="col-md-7 text-right" style="padding-top:20px;">
                                <?php if ((int) $active_client_id > 0) : ?>
                                    <a href="<?= admin_url('q4i_accounting/run_match?client_id=' . (int) $active_client_id); ?>" class="btn btn-info btn-sm">
                                        <i class="fa fa-rotate"></i> Run 3-Way Match Engine
                                    </a>
                                    <?php if ($cnt('green_auto') > 0) : ?>
                                        <?= form_open(admin_url('q4i_accounting/bulk_confirm_green'), ['style' => 'display:inline-block;margin-left:6px;']); ?>
                                            <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fa fa-check-double"></i> Bulk Confirm All Green (<?= $cnt('green_auto'); ?>)
                                            </button>
                                        <?= form_close(); ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ((int) $active_client_id > 0) : ?>
                <!-- Color-Coded Queue Switcher Cards -->
                <div class="col-md-12 tw-mb-3">
                    <div class="row">
                        <?php
                        $queues = [
                            'green_auto'      => ['Green Auto-Match', '#10B981'],
                            'amber_suggested' => ['Amber Suggested', '#F59E0B'],
                            'red_unmatched'   => ['Red Exceptions', '#EF4444'],
                            'confirmed'       => ['Confirmed Matches', '#0878F8'],
                            'adjusted'        => ['Direct Adjusted', '#64748B'],
                        ];
                        foreach ($queues as $qKey => [$qLabel, $qColor]) :
                            $activeCard = ($queue_filter === $qKey);
                        ?>
                            <div class="col-md-2 col-xs-6 tw-mb-2" style="width:20%;">
                                <a href="<?= admin_url('q4i_accounting/reconcile?client_id=' . (int) $active_client_id . '&queue=' . $qKey); ?>" style="text-decoration:none;display:block;">
                                    <div class="panel_s tw-mb-0" style="border-top:3px solid <?= $qColor; ?>;<?= $activeCard ? 'background:#f0fdfa;' : ''; ?>">
                                        <div class="panel-body tw-p-3">
                                            <span class="small text-muted"><?= html_escape($qLabel); ?></span>
                                            <h3 class="tw-my-1 tw-font-bold" style="color:<?= $qColor; ?>;"><?= $cnt($qKey); ?></h3>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Queue Table -->
                <div class="col-md-12">
                    <div class="panel_s">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Reconciliation Queue: <?= html_escape(strtoupper(str_replace('_', ' ', $queue_filter))); ?></h4>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead><tr><th>Date &amp; Bank</th><th>Narration &amp; Ref</th><th class="text-right">In (Debit)</th><th class="text-right">Out (Credit)</th><th>3-Way Evidence / Suggested GL</th><th>Action</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($txns)) : ?>
                                            <tr><td colspan="6" class="text-center text-muted">No transactions in this queue.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($txns as $tx) : ?>
                                            <tr>
                                                <td><strong><?= html_escape($tx->txn_date); ?></strong><br><small class="text-muted"><?= html_escape($tx->bank_name ?: 'Bank'); ?></small></td>
                                                <td style="max-width:340px;"><?= html_escape($tx->narration); ?><br><small class="text-muted"><?= $tx->reference ? 'Ref: ' . html_escape($tx->reference) : ''; ?></small></td>
                                                <td class="text-right text-success"><?= (float) $tx->money_in > 0 ? number_format((float) $tx->money_in, 2) : '-'; ?></td>
                                                <td class="text-right text-danger"><?= (float) $tx->money_out > 0 ? number_format((float) $tx->money_out, 2) : '-'; ?></td>
                                                <td>
                                                    <?php if ((int) $tx->matched_journal_id > 0) : ?>
                                                        <span class="label label-success">Journal #<?= (int) $tx->matched_journal_id; ?> (<?= number_format((float) $tx->match_confidence, 0); ?>%)</span>
                                                    <?php endif; ?>
                                                    <?php if ((int) $tx->matched_ocr_doc_id > 0) : ?>
                                                        <span class="label label-info">Receipt OCR #<?= (int) $tx->matched_ocr_doc_id; ?></span>
                                                    <?php endif; ?>
                                                    <?php if ((int) $tx->suggested_account_id > 0) : ?>
                                                        <div class="small text-primary tw-mt-1">Rule: <code><?= html_escape($tx->suggested_code . ' ' . $tx->suggested_name); ?></code></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (in_array($tx->rec_queue, ['green_auto', 'amber_suggested'], true) && (int) $tx->matched_journal_id > 0) : ?>
                                                        <a href="<?= admin_url('q4i_accounting/confirm_rec_match/' . (int) $tx->id . '?client_id=' . (int) $active_client_id); ?>" class="btn btn-xs btn-success">Confirm Match</a>
                                                    <?php endif; ?>
                                                    <?php if (!in_array($tx->rec_queue, ['confirmed', 'adjusted'], true)) : ?>
                                                        <button type="button" class="btn btn-xs btn-primary" onclick="q4iOpenAdjModal(<?= (int) $tx->id; ?>, '<?= html_escape(addslashes(substr($tx->narration, 0, 70))); ?>', <?= (int) $tx->suggested_account_id; ?>);">
                                                            Direct Adjustment
                                                        </button>
                                                        <button type="button" class="btn btn-xs btn-default" onclick="q4iOpenAskClientModal(<?= (int) $tx->id; ?>, '<?= html_escape(addslashes($tx->txn_date . ': ' . substr($tx->narration, 0, 70))); ?>');">
                                                            <i class="fa fa-comment-dots"></i> Ask Client
                                                        </button>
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

<!-- Direct Adjustment Modal -->
<div class="modal fade" id="q4iRecAdjModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open(admin_url('q4i_accounting/post_rec_adjustment')); ?>
                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                <input type="hidden" name="txn_id" id="q4i_adj_txn_id" value="0">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title tw-font-bold">Direct Bank Adjustment Posting</h4>
                </div>
                <div class="modal-body">
                    <p class="small text-muted" id="q4i_adj_narr"></p>
                    <div class="form-group">
                        <label>Offset GL Account (e.g. Bank Charges, Stamp Duty, Interest, FX) *</label>
                        <select name="target_account_id" id="q4i_adj_acct" class="form-control" required>
                            <option value="">-- Select Account --</option>
                            <?php foreach ($accounts as $a) : ?>
                                <option value="<?= (int) $a->id; ?>"><?= html_escape($a->code . ' — ' . $a->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-5"><div class="form-group"><label>Cost Center</label><input type="text" name="cost_center_code" value="HQ" class="form-control"></div></div>
                        <div class="col-md-7"><div class="form-group"><label>Auto-Learn Keyword for Future (Optional)</label><input type="text" name="learn_keyword" class="form-control" placeholder="e.g. SMS ALERT FEE"></div></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Post Balanced Adjustment &rarr;</button>
                </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<!-- Ask Client Clarification Modal -->
<div class="modal fade" id="q4iAskClientModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open(admin_url('q4i_accounting/ask_client_portal')); ?>
                <input type="hidden" name="acc_client_id" value="<?= (int) $active_client_id; ?>">
                <input type="hidden" name="linked_bank_txn_id" id="q4i_ask_txn_id" value="0">
                <input type="hidden" name="item_type" value="clarification">
                <input type="hidden" name="return_to" value="reconcile">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title tw-font-bold">Flag Transaction for Client Clarification</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group"><label>Transaction</label><input type="text" name="title" id="q4i_ask_title" class="form-control" required></div>
                    <div class="form-group"><label>Question for Client *</label><textarea name="message" class="form-control" rows="3" required placeholder="Please clarify what this payment/transfer was for and attach the supporting invoice or receipt."></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send to Client Portal &rarr;</button>
                </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<script>
function q4iOpenAdjModal(txnId, narr, suggestedAcctId) {
    document.getElementById('q4i_adj_txn_id').value = txnId;
    document.getElementById('q4i_adj_narr').textContent = narr;
    var sel = document.getElementById('q4i_adj_acct');
    if (suggestedAcctId > 0) sel.value = suggestedAcctId;
    $('#q4iRecAdjModal').modal('show');
}
function q4iOpenAskClientModal(txnId, title) {
    document.getElementById('q4i_ask_txn_id').value = txnId;
    document.getElementById('q4i_ask_title').value = title;
    $('#q4iAskClientModal').modal('show');
}
</script>
<?php init_tail(); ?>
</body>
</html>
