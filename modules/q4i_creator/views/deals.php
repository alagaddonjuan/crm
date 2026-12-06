<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_creator/partials/mode_banner', ['active_nav' => 'deals']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-plus-circle text-warning"></i> New Brand Sponsorship / Campaign</h4>
                        <?= form_open(admin_url('q4i_creator/create_deal')); ?>
                            <div class="form-group">
                                <label>Talent / Creator *</label>
                                <select name="creator_id" class="form-control" required>
                                    <?php foreach ($creators as $cr) : ?>
                                        <option value="<?= (int) $cr->id; ?>"><?= html_escape($cr->display_name); ?> (<?= html_escape($cr->handle); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Brand / Sponsor Company *</label><input type="text" name="brand_name" class="form-control" placeholder="e.g., Paystack / Tecno" required></div>
                            <div class="form-group"><label>Campaign Title *</label><input type="text" name="campaign_title" class="form-control" placeholder="e.g., Q4 Holiday Gadget Unboxing Reel" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Deal Total</label><input type="number" step="0.01" name="deal_total" value="500000" class="form-control" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Deposit %</label><input type="number" step="1" min="0" max="100" name="deposit_pct" value="50" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Usage Rights</label>
                                        <select name="usage_rights_type" class="form-control">
                                            <option value="organic_only">Organic Post Only</option>
                                            <option value="30_days_whitelisting">30-Day Paid Whitelisting</option>
                                            <option value="90_days_paid_ads">90-Day Paid Ad Rights</option>
                                            <option value="perpetual">Perpetual Buyout</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6"><div class="form-group"><label>Go-Live Date</label><input type="date" name="go_live_date" value="<?= date('Y-m-d', strtotime('+14 days')); ?>" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-warning btn-block">Create Deal &amp; Client Review Portal</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Brand Deals &amp; Campaign Pipeline</h4>
                            <div class="btn-group btn-group-xs">
                                <a href="<?= admin_url('q4i_creator/deals'); ?>" class="btn <?= $filter_stage === '' ? 'btn-warning' : 'btn-default'; ?>">All</a>
                                <?php foreach (['inquiry', 'contracted', 'delivered', 'settled'] as $st) : ?>
                                    <a href="<?= admin_url('q4i_creator/deals?stage=' . $st); ?>" class="btn <?= $filter_stage === $st ? 'btn-warning' : 'btn-default'; ?>"><?= ucfirst($st); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Deal / Brand</th>
                                        <th>Creator</th>
                                        <th>Value &amp; Split</th>
                                        <th>Stage / Paid</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($deals)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No sponsorships or media campaigns yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($deals as $d) : ?>
                                        <tr>
                                            <td>
                                                <a href="<?= admin_url('q4i_creator/deal/' . (int) $d->id); ?>"><strong><?= html_escape($d->campaign_title); ?></strong></a><br>
                                                <small class="text-muted"><?= html_escape($d->deal_code); ?> · <?= html_escape($d->brand_name); ?></small>
                                            </td>
                                            <td><?= html_escape($d->creator_name); ?></td>
                                            <td>
                                                <strong><?= q4i_creator_money($d->deal_total); ?></strong>
                                                <?php if ((float) $d->agency_fee_amount > 0) : ?>
                                                    <br><small class="text-muted">Creator: <?= q4i_creator_money($d->creator_net_amount); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="label label-info"><?= html_escape(strtoupper($d->stage)); ?></span>
                                                <span class="label label-<?= $d->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape($d->payment_status); ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= admin_url('q4i_creator/deal/' . (int) $d->id); ?>" class="btn btn-warning btn-xs">Manage Cuts &amp; Billing</a>
                                                <a href="<?= site_url('creator/review/' . $d->review_token); ?>" target="_blank" class="btn btn-default btn-xs">Brand Review Link</a>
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
