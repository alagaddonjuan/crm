<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <!-- Top Header Actions -->
                        <div class="row">
                            <div class="col-md-6 col-xs-12">
                                <h4 class="no-margin font-bold text-info">
                                    <i class="fa fa-envelope-o mright5"></i>Automated Scheduled Reports
                                </h4>
                                <p class="text-muted small mtop5">Configure automated weekly or monthly executive reports emailed directly to clients and stakeholders.</p>
                            </div>
                            <div class="col-md-6 col-xs-12 text-right">
                                <?php if (has_permission('social_analytics', '', 'create')) { ?>
                                    <a href="#" onclick="new_report(); return false;" class="btn btn-info mbot15">
                                        <i class="fa fa-plus mright5"></i>New Scheduled Report
                                    </a>
                                <?php } ?>
                                <a href="<?php echo admin_url('social_analytics/sync_logs'); ?>" class="btn btn-default mbot15">
                                    <i class="fa fa-history mright5"></i>View Sync Audit Logs
                                </a>
                            </div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <!-- Scheduled Reports DataTable -->
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Report Name</th>
                                        <th>Workspace</th>
                                        <th>Cadence</th>
                                        <th>Format</th>
                                        <th>Recipients</th>
                                        <th>Last Sent</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($reports)) {
                                        foreach ($reports as $report) { ?>
                                            <tr>
                                                <td>
                                                    <strong>
                                                        <a href="#" onclick="edit_report(<?php echo (int)$report['id']; ?>); return false;">
                                                            <?php echo html_escape($report['name']); ?>
                                                        </a>
                                                    </strong>
                                                </td>
                                                <td>
                                                    <span class="label label-default">
                                                        <i class="fa fa-folder-open-o mright5"></i><?php echo html_escape($report['workspace_name'] ?? 'All Workspaces'); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="label label-info"><?php echo ucfirst(html_escape($report['frequency'])); ?></span>
                                                </td>
                                                <td>
                                                    <span class="label label-primary"><?php echo strtoupper(html_escape($report['format'])); ?></span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $recipients = !empty($report['recipients']) && is_array($report['recipients']) ? $report['recipients'] : [];
                                                    if (!empty($recipients)) {
                                                        echo '<span class="badge bg-blue" title="' . html_escape(implode(', ', $recipients)) . '">' . count($recipients) . ' Recipient(s)</span>';
                                                    } else {
                                                        echo '<span class="text-muted">None</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php echo !empty($report['last_sent_at']) ? _dt($report['last_sent_at']) : '<span class="text-muted">Never</span>'; ?>
                                                </td>
                                                <td>
                                                    <?php if ($report['status'] === 'active') { ?>
                                                        <span class="label label-success"><?php echo _l('sa_workspace_status_active'); ?></span>
                                                    <?php } else { ?>
                                                        <span class="label label-danger"><?php echo _l('sa_workspace_status_inactive'); ?></span>
                                                    <?php } ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="<?php echo admin_url('social_analytics/export_pdf?workspace_id=' . (int)$report['workspace_id']); ?>" target="_blank" class="btn btn-default btn-icon" title="Preview Report">
                                                            <i class="fa fa-eye"></i>
                                                        </a>

                                                        <a href="<?php echo admin_url('social_analytics/send_report_now/' . (int)$report['id']); ?>" class="btn btn-info btn-icon" title="Send Report Now" onclick="return confirm('Send this report now to all configured recipients?');">
                                                            <i class="fa fa-paper-plane"></i>
                                                        </a>

                                                        <?php if (has_permission('social_analytics', '', 'edit')) { ?>
                                                            <button type="button" class="btn btn-default btn-icon" onclick="edit_report(<?php echo (int)$report['id']; ?>);" title="<?php echo _l('edit'); ?>">
                                                                <i class="fa fa-pencil"></i>
                                                            </button>
                                                        <?php } ?>

                                                        <?php if (has_permission('social_analytics', '', 'delete')) { ?>
                                                            <a href="<?php echo admin_url('social_analytics/delete_report/' . (int)$report['id']); ?>" class="btn btn-danger btn-icon _delete" onclick="return confirm('Delete this scheduled report configuration?');" title="<?php echo _l('delete'); ?>">
                                                                <i class="fa fa-remove"></i>
                                                            </a>
                                                        <?php } ?>
                                                    </div>
                                                </td>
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

<?php $this->load->view('social_analytics/reports/report_modal'); ?>

<?php init_tail(); ?>

<script>
    function new_report() {
        $('#report_modal').modal('show');
        $('.add-title').removeClass('hide');
        $('.edit-title').addClass('hide');
        $('#report_form')[0].reset();
        $('#report_id').val('');
        $('#report_workspace_id').val('').selectpicker('refresh');
        $('#report_frequency').val('weekly').selectpicker('refresh');
        $('#report_format').val('html').selectpicker('refresh');
        $('#report_status').val('active').selectpicker('refresh');
        $('input[name="include_platforms[]"]').prop('checked', true);
    }

    function edit_report(id) {
        $.ajax({
            url: admin_url + 'social_analytics/get_report_ajax/' + id,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.success && res.data) {
                    var data = res.data;
                    $('#report_modal').modal('show');
                    $('.add-title').addClass('hide');
                    $('.edit-title').removeClass('hide');

                    $('#report_id').val(data.id);
                    $('#report_name').val(data.name);
                    $('#report_workspace_id').val(data.workspace_id).selectpicker('refresh');
                    $('#report_frequency').val(data.frequency).selectpicker('refresh');
                    $('#report_format').val(data.format).selectpicker('refresh');
                    $('#report_status').val(data.status).selectpicker('refresh');

                    if (data.recipients && Array.isArray(data.recipients)) {
                        $('#report_recipients').val(data.recipients.join(', '));
                    } else {
                        $('#report_recipients').val('');
                    }

                    $('input[name="include_platforms[]"]').prop('checked', false);
                    if (data.include_platforms && Array.isArray(data.include_platforms)) {
                        data.include_platforms.forEach(function(p) {
                            $('#p_' + (p === 'facebook' ? 'fb' : (p === 'instagram' ? 'ig' : (p === 'tiktok' ? 'tt' : (p === 'youtube' ? 'yt' : 'x'))))).prop('checked', true);
                        });
                    }
                } else {
                    alert_float('danger', 'Error loading scheduled report details');
                }
            },
            error: function() {
                alert_float('danger', 'Server communication error');
            }
        });
    }
</script>
</body>
</html>

