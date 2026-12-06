<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'billing'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Patient Visit Bills &amp; HMO Split Claims</h4>
                            <div class="btn-group btn-group-xs">
                                <a href="<?= admin_url('q4i_clinic/billing'); ?>" class="btn <?= $claim_filter === '' ? 'btn-primary' : 'btn-default'; ?>">All Bills</a>
                                <a href="<?= admin_url('q4i_clinic/billing?claim_status=pending_claim'); ?>" class="btn <?= $claim_filter === 'pending_claim' ? 'btn-primary' : 'btn-default'; ?>">Pending HMO Claims</a>
                                <a href="<?= admin_url('q4i_clinic/billing?claim_status=submitted'); ?>" class="btn <?= $claim_filter === 'submitted' ? 'btn-primary' : 'btn-default'; ?>">Submitted Claims</a>
                            </div>
                        </div>

                        <?= form_open(admin_url('q4i_clinic/submit_hmo_batch')); ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Sel</th><th>Bill / Patient</th><th>Gross</th><th>HMO Split</th><th>Patient Co-Pay</th><th>Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bills as $b) :
                                        $patDue = max(0, (float) $b->patient_share_amount - (float) $b->patient_paid_amount);
                                    ?>
                                        <tr>
                                            <td>
                                                <?php if ($b->hmo_claim_status === 'pending_claim') : ?>
                                                    <input type="checkbox" name="bill_ids[]" value="<?= (int) $b->id; ?>">
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= html_escape($b->bill_number); ?></strong><br>
                                                <small><?= html_escape($b->patient_name); ?> (<?= html_escape($b->mrn); ?>)</small>
                                            </td>
                                            <td><strong><?= q4i_clinic_money($b->gross_total); ?></strong></td>
                                            <td>
                                                <?php if ((float) $b->hmo_share_amount > 0) : ?>
                                                    <strong><?= q4i_clinic_money($b->hmo_share_amount); ?></strong> (<?= (float) $b->hmo_coverage_pct; ?>%)<br>
                                                    <small><?= html_escape($b->hmo_name); ?> · <span class="label label-info"><?= strtoupper($b->hmo_claim_status); ?></span></small>
                                                <?php else : ?>
                                                    <span class="text-muted small">Self-Pay</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= q4i_clinic_money($b->patient_share_amount); ?></strong><br>
                                                <span class="label <?= $b->patient_payment_status === 'paid' ? 'label-success' : 'label-warning'; ?>"><?= strtoupper($b->patient_payment_status); ?></span>
                                            </td>
                                            <td class="tw-whitespace-nowrap">
                                                <?php if ($patDue > 0) : ?>
                                                    <button type="button" class="btn btn-success btn-xs" onclick="q4iClnPay(<?= (int) $b->id; ?>, <?= $patDue; ?>)">Pay Co-Pay</button>
                                                <?php endif; ?>
                                                <?php if ((int) $b->patient_perfex_invoice_id > 0) : ?>
                                                    <a href="<?= admin_url('invoices/list_invoices/' . (int) $b->patient_perfex_invoice_id); ?>" class="btn btn-default btn-xs">CRM Inv</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($settings['enable_hmo']) : ?>
                        <div class="tw-flex tw-flex-wrap tw-gap-2 tw-items-center tw-mt-3" style="border-top:1px solid #e2e8f0;padding-top:10px;">
                            <strong>Batch Selected Pending Claims to HMO Invoice:</strong>
                            <select name="hmo_id" class="form-control input-sm" style="width:220px;">
                                <?php foreach ($hmos as $h) : ?>
                                    <option value="<?= (int) $h->id; ?>"><?= html_escape($h->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm">Generate Consolidated HMO Invoice</button>
                        </div>
                        <?php endif; ?>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <?php if ($settings['enable_hmo']) : ?>
            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Register HMO / Insurance Partner</h4>
                        <?= form_open(admin_url('q4i_clinic/save_hmo')); ?>
                        <div class="form-group"><label>HMO Provider Name *</label><input type="text" name="name" class="form-control" placeholder="e.g. Leadway Health" required></div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Short Code *</label><input type="text" name="code" class="form-control" placeholder="LEADWAY" required></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Default Coverage %</label><input type="number" step="1" max="100" name="default_coverage_pct" class="form-control" value="80"></div></div>
                        </div>
                        <div class="form-group">
                            <label>Linked Perfex Client (Optional)</label>
                            <select name="billing_client_id" class="form-control selectpicker" data-live-search="true">
                                <option value="0">Auto-create HMO Corporate Client</option>
                                <?php foreach ($clients as $c) : ?>
                                    <option value="<?= (int) $c->userid; ?>"><?= html_escape($c->company); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Save HMO Partner</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="q4iClnPayModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <form method="post" id="q4iClnPayForm" action="">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Record Patient Co-Pay</h4></div>
                <div class="modal-body">
                    <div class="form-group"><label>Method</label><select name="payment_method" class="form-control"><option value="cash">Cash</option><option value="pos_card">POS Card</option><option value="bank_transfer">Bank Transfer</option><option value="paystack">Paystack</option><option value="rexpay">RexPay</option></select></div>
                    <div class="form-group"><label>Amount</label><input type="number" step="0.01" name="amount" id="q4iClnPayAmt" class="form-control" required></div>
                    <div class="form-group"><label>Reference</label><input type="text" name="reference" class="form-control"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-success btn-block">Confirm Co-Pay Payment</button></div>
            </form>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
function q4iClnPay(billId, due) {
    $('#q4iClnPayForm').attr('action', admin_url + 'q4i_clinic/record_patient_payment/' + billId);
    $('#q4iClnPayAmt').val(Number(due).toFixed(2));
    $('#q4iClnPayModal').modal('show');
}
</script>
