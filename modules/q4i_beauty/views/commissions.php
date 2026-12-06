<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_beauty/partials/mode_banner', ['active_nav' => 'commissions']); ?>

            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Stylist Commission &amp; Tips Ledger</h4>
                            <div class="btn-group btn-group-sm">
                                <a href="<?= admin_url('q4i_beauty/commissions'); ?>" class="btn <?= $filter_status === '' ? 'btn-primary' : 'btn-default'; ?>">All</a>
                                <a href="<?= admin_url('q4i_beauty/commissions?status=pending'); ?>" class="btn <?= $filter_status === 'pending' ? 'btn-warning' : 'btn-default'; ?>">Pending Payout</a>
                                <a href="<?= admin_url('q4i_beauty/commissions?status=paid'); ?>" class="btn <?= $filter_status === 'paid' ? 'btn-success' : 'btn-default'; ?>">Paid</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Ticket</th>
                                        <th>Stylist / MUA</th>
                                        <th>Service Revenue</th>
                                        <th>Commission</th>
                                        <th>Tips (100%)</th>
                                        <th>Total Due</th>
                                        <th>Payout</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($commissions)) : ?>
                                        <tr><td colspan="7" class="text-center text-muted">No commission records yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($commissions as $cm) : ?>
                                        <tr>
                                            <td><strong><?= html_escape($cm->ticket_code); ?></strong><br><small class="text-muted"><?= html_escape(substr($cm->ticket_date, 0, 10)); ?></small></td>
                                            <td><strong><?= html_escape($cm->stylist_name); ?></strong></td>
                                            <td><?= q4i_beauty_money($cm->service_revenue); ?></td>
                                            <td><?= q4i_beauty_money($cm->commission_amount); ?> (<?= (float) $cm->commission_pct; ?>%)</td>
                                            <td><?= q4i_beauty_money($cm->tip_amount); ?></td>
                                            <td><strong><?= q4i_beauty_money($cm->total_due); ?></strong></td>
                                            <td>
                                                <?php if ($cm->payout_status === 'paid') : ?>
                                                    <span class="label label-success">PAID</span>
                                                <?php else : ?>
                                                    <a href="<?= admin_url('q4i_beauty/pay_commission/' . (int) $cm->id); ?>" class="btn btn-success btn-xs">Mark Paid</a>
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
