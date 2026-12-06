<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'filings']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-plus-circle text-info"></i> Schedule Statutory Return</h4>
                        <?= form_open(admin_url('q4i_accounting/add_filing')); ?>
                            <div class="form-group">
                                <label>Client Entity *</label>
                                <select name="acc_client_id" class="selectpicker" data-width="100%" data-live-search="true" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->entity_name); ?> (<?= html_escape($cl->tin_number ?: $cl->entity_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Return / Filing Type</label>
                                        <select name="tax_type" class="form-control">
                                            <option value="FIRS VAT (21st)">FIRS VAT (Monthly)</option>
                                            <option value="FIRS WHT (21st)">FIRS WHT Schedule</option>
                                            <option value="State PAYE (10th)">State IRS PAYE</option>
                                            <option value="CIT + EDT Annual">CIT &amp; EDT Annual</option>
                                            <option value="CAC Annual Return">CAC Annual Return</option>
                                            <option value="Monthly Bookkeeping">Monthly Bookkeeping</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6"><div class="form-group"><label>Period *</label><input type="text" name="period_label" value="<?= date('M Y'); ?>" class="form-control" required></div></div>
                            </div>
                            <div class="form-group"><label>Statutory Due Date *</label><input type="date" name="due_date" value="<?= date('Y-m-21'); ?>" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Tax Payable</label><input type="number" step="0.01" name="assessed_tax_amount" value="0" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Firm Service Fee</label><input type="number" step="0.01" name="service_fee" value="50000" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Add to Compliance Radar</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Tax &amp; Statutory Deadline Radar</h4>
                            <div class="btn-group btn-group-xs">
                                <a href="<?= admin_url('q4i_accounting/filings'); ?>" class="btn <?= $filter_status === '' ? 'btn-primary' : 'btn-default'; ?>">All</a>
                                <a href="<?= admin_url('q4i_accounting/filings?status=pending'); ?>" class="btn <?= $filter_status === 'pending' ? 'btn-warning' : 'btn-default'; ?>">Pending</a>
                                <a href="<?= admin_url('q4i_accounting/filings?status=filed'); ?>" class="btn <?= $filter_status === 'filed' ? 'btn-success' : 'btn-default'; ?>">Filed</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Return &amp; Entity</th><th>Deadline Risk</th><th>Tax / Fee</th><th>Action / Receipt</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($filings)) : ?>
                                        <tr><td colspan="4" class="text-center text-muted">No statutory filings scheduled yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($filings as $f) : ?>
                                        <?php
                                        $badge = 'info';
                                        if ($f->alert_bucket === 'filed') { $badge = 'success'; }
                                        elseif ($f->alert_bucket === 'overdue') { $badge = 'danger'; }
                                        elseif ($f->alert_bucket === 'due_7d') { $badge = 'warning'; }
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($f->tax_type); ?> — <?= html_escape($f->period_label); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($f->entity_name); ?> (TIN: <?= html_escape($f->tin_number ?: '-'); ?>)</small>
                                            </td>
                                            <td>
                                                <strong><?= html_escape($f->due_date); ?></strong><br>
                                                <span class="label label-<?= $badge; ?>"><?= html_escape(strtoupper($f->alert_bucket)); ?></span>
                                            </td>
                                            <td>
                                                Tax: <?= q4i_accounting_money($f->assessed_tax_amount); ?><br>
                                                <small>Fee: <?= q4i_accounting_money($f->service_fee); ?> (<?= html_escape($f->payment_status); ?>)</small>
                                            </td>
                                            <td>
                                                <?php if ((int) $f->perfex_invoice_id <= 0 && (float) $f->service_fee > 0) : ?>
                                                    <a href="<?= admin_url('q4i_accounting/bill_filing/' . (int) $f->id); ?>" class="btn btn-default btn-xs tw-mb-1">Bill Fee</a>
                                                <?php endif; ?>
                                                <?php if ($f->status !== 'filed') : ?>
                                                    <?= form_open(admin_url('q4i_accounting/mark_filed'), ['style' => 'margin-top:4px;']); ?>
                                                        <input type="hidden" name="filing_id" value="<?= (int) $f->id; ?>">
                                                        <div class="input-group input-group-sm">
                                                            <input type="text" name="receipt_reference" class="form-control" placeholder="TaxPro Ref #" required>
                                                            <span class="input-group-btn"><button type="submit" class="btn btn-success">Filed</button></span>
                                                        </div>
                                                    <?= form_close(); ?>
                                                <?php else : ?>
                                                    <span class="small text-success">Ref: <?= html_escape($f->receipt_reference); ?></span>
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
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
