<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<link rel="stylesheet" href="<?php echo module_dir_url('social_analytics', 'assets/css/social_analytics.css'); ?>">

<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h4 class="no-margin font-bold text-info">
                                    <i class="fa fa-history mright5"></i>Synchronization Audit Logs
                                </h4>
                                <p class="text-muted small mtop5">Diagnostic audit trail of all background cron synchronizations, manual sync triggers, and data imports.</p>
                            </div>
                            <div class="col-md-6 text-right">
                                <a href="<?php echo admin_url('social_analytics/reports'); ?>" class="btn btn-default">
                                    <i class="fa fa-arrow-left mright5"></i>Back to Scheduled Reports
                                </a>
                            </div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Timestamp</th>
                                        <th>Platform</th>
                                        <th>Account</th>
                                        <th>Sync Type</th>
                                        <th>Records</th>
                                        <th>Status</th>
                                        <th>Diagnostic Message</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($logs)) {
                                        foreach ($logs as $log) { ?>
                                            <tr>
                                                <td><?php echo _dt($log['executed_at']); ?></td>
                                                <td>
                                                    <span class="label label-default">
                                                        <?php echo ucfirst(html_escape($log['platform'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong><?php echo html_escape($log['account_name'] ?? ('Account #' . $log['account_id'])); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="label label-<?php echo ($log['sync_type'] === 'cron' ? 'info' : 'default'); ?>">
                                                        <?php echo strtoupper(html_escape($log['sync_type'])); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo number_format($log['records_processed']); ?></td>
                                                <td>
                                                    <?php if ($log['status'] === 'success') { ?>
                                                        <span class="label label-success"><i class="fa fa-check mright5"></i>Success</span>
                                                    <?php } elseif ($log['status'] === 'warning') { ?>
                                                        <span class="label label-warning"><i class="fa fa-exclamation-triangle mright5"></i>Warning</span>
                                                    <?php } else { ?>
                                                        <span class="label label-danger"><i class="fa fa-times mright5"></i>Error</span>
                                                    <?php } ?>
                                                </td>
                                                <td><small class="text-muted"><?php echo html_escape($log['message']); ?></small></td>
                                            </tr>
                                        <?php }
                                    } ?>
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

