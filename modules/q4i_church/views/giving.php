<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_church/partials/mode_banner', ['active_nav' => 'giving']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-hand-holding-heart text-primary"></i> Record Tithe, Offering or Seed</h4>
                        <?= form_open(admin_url('q4i_church/record_giving')); ?>
                            <div class="form-group">
                                <label>Member (or enter Donor Name below)</label>
                                <select name="member_id" class="selectpicker" data-width="100%" data-live-search="true">
                                    <option value="0">-- Guest / Custom Donor --</option>
                                    <?php foreach ($members as $m) : ?>
                                        <option value="<?= (int) $m->id; ?>"><?= html_escape($m->full_name); ?> (<?= html_escape($m->member_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Donor Name (if Guest)</label><input type="text" name="donor_name" class="form-control"></div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Category</label>
                                        <select name="giving_category" class="form-control">
                                            <option value="Tithe">Tithe</option>
                                            <option value="Offering">Sunday Offering</option>
                                            <option value="Thanksgiving Seed">Thanksgiving Seed</option>
                                            <option value="Building Project">Building Fund</option>
                                            <option value="Missions &amp; Welfare">Missions &amp; Welfare</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6"><div class="form-group"><label>Amount *</label><input type="number" step="0.01" name="amount" class="form-control" required></div></div>
                            </div>
                            <?php if ($settings['enable_pledges'] && !empty($pledges)) : ?>
                            <div class="form-group">
                                <label>Apply Toward Pledge (Optional)</label>
                                <select name="pledge_id" class="form-control">
                                    <option value="0">-- Direct Gift (Not a Pledge) --</option>
                                    <?php foreach ($pledges as $pl) : ?>
                                        <option value="<?= (int) $pl->id; ?>"><?= html_escape($pl->donor_name); ?> — <?= html_escape($pl->campaign_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <label>Method</label>
                                <select name="payment_method" class="form-control">
                                    <option value="bank_transfer">Bank Transfer / POS (Settled)</option>
                                    <option value="cash">Cash Envelope (Settled)</option>
                                    <option value="online">Generate Paystack / RexPay Payment Link</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Record Giving</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <?php if ($settings['enable_pledges']) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Record New Building / Harvest Pledge</h4>
                        <?= form_open(admin_url('q4i_church/create_pledge')); ?>
                            <div class="form-group"><label>Donor Name *</label><input type="text" name="donor_name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-7"><div class="form-group"><label>Campaign *</label><input type="text" name="campaign_name" value="Sanctuary Building Fund" class="form-control" required></div></div>
                                <div class="col-md-5"><div class="form-group"><label>Target *</label><input type="number" step="0.01" name="target_amount" value="500000" class="form-control" required></div></div>
                            </div>
                            <button type="submit" class="btn btn-default btn-block">Create Pledge Card</button>
                        <?= form_close(); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-8">
                <?php if ($settings['enable_pledges'] && !empty($pledges)) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Building &amp; Project Pledges</h4>
                        <?php foreach ($pledges as $pl) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:6px;padding:10px;margin-bottom:8px;">
                                <div class="tw-flex tw-justify-between">
                                    <strong><?= html_escape($pl->donor_name); ?> — <?= html_escape($pl->campaign_name); ?></strong>
                                    <span class="label label-<?= $pl->status === 'fulfilled' ? 'success' : 'info'; ?>"><?= (float) $pl->progress_pct; ?>%</span>
                                </div>
                                <small class="text-muted">Paid <?= q4i_church_money($pl->paid_amount); ?> / Target <?= q4i_church_money($pl->target_amount); ?> (Balance: <?= q4i_church_money($pl->remaining_amount); ?>)</small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Tithe, Offering &amp; Online Giving Ledger</h4>
                        <table class="table table-striped">
                            <thead><tr><th>Receipt</th><th>Donor / Category</th><th>Amount</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php if (empty($giving)) : ?>
                                    <tr><td colspan="4" class="text-center text-muted">No giving records yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($giving as $gv) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($gv->receipt_code); ?></strong><br><small class="text-muted"><?= html_escape($gv->given_date); ?></small></td>
                                        <td><?= html_escape($gv->donor_name); ?><br><small class="text-muted"><?= html_escape($gv->giving_category); ?> · <?= html_escape($gv->campus_name); ?></small></td>
                                        <td><strong><?= q4i_church_money($gv->amount); ?></strong></td>
                                        <td><span class="label label-<?= $gv->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($gv->payment_status)); ?></span></td>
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
<?php init_tail(); ?>
</body>
</html>
