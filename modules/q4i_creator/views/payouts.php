<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_creator/partials/mode_banner', ['active_nav' => 'payouts']); ?>

            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Talent Management Agency Commission &amp; Creator Payouts</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Campaign</th>
                                        <th>Creator</th>
                                        <th>Gross Deal</th>
                                        <th>Agency Fee</th>
                                        <th>Creator Net</th>
                                        <th>Sponsor Payment</th>
                                        <th>Creator Payout</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($deals as $d) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($d->deal_code); ?></strong><br><small class="text-muted"><?= html_escape($d->brand_name); ?></small></td>
                                            <td><?= html_escape($d->creator_name); ?></td>
                                            <td><?= q4i_creator_money($d->deal_total); ?></td>
                                            <td><?= q4i_creator_money($d->agency_fee_amount); ?> (<?= (float) $d->agency_pct; ?>%)</td>
                                            <td><strong><?= q4i_creator_money($d->creator_net_amount); ?></strong></td>
                                            <td><span class="label label-<?= $d->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape($d->payment_status); ?></span></td>
                                            <td>
                                                <?php if ($d->creator_payout_status === 'paid') : ?>
                                                    <span class="label label-success">PAID</span>
                                                <?php else : ?>
                                                    <a href="<?= admin_url('q4i_creator/pay_creator/' . (int) $d->id); ?>" class="btn btn-success btn-xs">Mark Payout Sent</a>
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
