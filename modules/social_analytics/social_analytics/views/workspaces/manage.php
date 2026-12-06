<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="_buttons">
                            <?php if (has_permission('social_analytics', '', 'create')) { ?>
                                <a href="#" onclick="new_workspace(); return false;" class="btn btn-info pull-left display-block mbot15">
                                    <i class="fa fa-plus mright5"></i><?php echo _l('sa_new_workspace'); ?>
                                </a>
                            <?php } ?>
                            <span class="pull-right text-muted small" style="margin-top:8px;">Build 1.0.3</span>
                            <div class="clearfix"></div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <style>
                            .sa-badge-internal { background-color: #64748b !important; color: #ffffff !important; padding: 4px 8px; border-radius: 4px; font-weight: 600; display: inline-block; font-size: 11px; }
                            .sa-badge-active { background-color: #10b981 !important; color: #ffffff !important; padding: 4px 8px; border-radius: 4px; font-weight: 600; display: inline-block; font-size: 11px; }
                            .sa-badge-inactive { background-color: #ef4444 !important; color: #ffffff !important; padding: 4px 8px; border-radius: 4px; font-weight: 600; display: inline-block; font-size: 11px; }
                            .sa-badge-accounts { background-color: #3b82f6 !important; color: #ffffff !important; padding: 4px 10px; border-radius: 12px; font-weight: 600; display: inline-block; font-size: 12px; }
                            .sa-badge-staff { background-color: #0284c7 !important; color: #ffffff !important; padding: 4px 8px; border-radius: 4px; font-weight: 600; display: inline-block; font-size: 11px; }
                            .table-workspaces td { vertical-align: middle !important; }
                        </style>

                        <div class="table-responsive">
                            <table class="table dt-table table-workspaces" data-order-col="5" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th><?php echo _l('sa_workspace_name'); ?></th>
                                        <th><?php echo _l('sa_workspace_client'); ?></th>
                                        <th><?php echo _l('sa_workspace_connected_accounts'); ?></th>
                                        <th><?php echo _l('sa_workspace_staff'); ?></th>
                                        <th><?php echo _l('sa_workspace_status'); ?></th>
                                        <th><?php echo _l('sa_workspace_created_at'); ?></th>
                                        <th><?php echo _l('sa_workspace_actions'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($workspaces)) {
                                        $sa_can_edit   = has_permission('social_analytics', '', 'edit');
                                        $sa_can_delete = has_permission('social_analytics', '', 'delete');
                                        foreach ($workspaces as $workspace) {
                                            // Build every cell in plain PHP first so a single failure can never truncate the page
                                            $cells = array_fill(0, 7, '');
                                            try {
                                                $ws_id   = (int)($workspace['id'] ?? 0);
                                                $ws_name = htmlspecialchars((string)($workspace['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                                                $desc    = trim((string)($workspace['description'] ?? ''));
                                                if (strlen($desc) > 60) {
                                                    $desc = substr($desc, 0, 57) . '...';
                                                }

                                                $cells[0] = '<strong><a href="#" onclick="edit_workspace(' . $ws_id . '); return false;">' . $ws_name . '</a></strong>'
                                                    . ($desc !== '' ? '<div class="text-muted small">' . htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') . '</div>' : '');

                                                if (!empty($workspace['client_company'])) {
                                                    $cells[1] = '<a href="' . admin_url('clients/client/' . (int)$workspace['client_id']) . '">' . htmlspecialchars($workspace['client_company'], ENT_QUOTES, 'UTF-8') . '</a>';
                                                } else {
                                                    $cells[1] = '<span class="label sa-badge-internal">Internal</span>';
                                                }

                                                $cells[2] = '<span class="badge sa-badge-accounts">' . (int)($workspace['total_accounts'] ?? 0) . '</span>';

                                                $staff = $workspace['staff_members'] ?? [];
                                                if (is_string($staff)) {
                                                    $staff = json_decode($staff, true);
                                                }
                                                $staff_count = is_array($staff) ? count($staff) : 0;
                                                $cells[3] = $staff_count > 0
                                                    ? '<span class="label sa-badge-staff">' . $staff_count . ' Staff</span>'
                                                    : '<span class="text-muted">None</span>';

                                                $cells[4] = (($workspace['status'] ?? 'active') === 'active')
                                                    ? '<span class="label sa-badge-active">Active</span>'
                                                    : '<span class="label sa-badge-inactive">Inactive</span>';

                                                $created  = (string)($workspace['created_at'] ?? '');
                                                $cells[5] = $created !== '' ? '<span data-order="' . htmlspecialchars($created, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(date('Y-m-d H:i', strtotime($created)), ENT_QUOTES, 'UTF-8') . '</span>' : '-';

                                                $actions = '<div class="btn-group">';
                                                if ($sa_can_edit) {
                                                    $actions .= '<a href="#" onclick="edit_workspace(' . $ws_id . '); return false;" class="btn btn-default btn-icon" title="Edit"><i class="fa fa-pencil"></i></a>';
                                                }
                                                if ($sa_can_delete) {
                                                    $actions .= '<a href="' . admin_url('social_analytics/delete_workspace/' . $ws_id) . '" class="btn btn-danger btn-icon" onclick="return confirm(\'Delete this workspace?\');" title="Delete"><i class="fa fa-remove"></i></a>';
                                                }
                                                $actions .= '</div>';
                                                $cells[6] = $actions;
                                            } catch (\Throwable $e) {
                                                $cells[1] = '<span class="text-danger small"><strong>Render error:</strong> ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars(basename($e->getFile()), ENT_QUOTES, 'UTF-8') . ':' . $e->getLine() . ')</span>';
                                            }
                                            echo '<tr>';
                                            foreach ($cells as $cell) {
                                                echo '<td>' . $cell . '</td>';
                                            }
                                            echo '</tr>';
                                        }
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

<?php $this->load->view('social_analytics/workspaces/workspace_modal'); ?>

<?php init_tail(); ?>

<script>
    function new_workspace() {
        $('#workspace_modal').modal('show');
        $('.add-title').removeClass('hide');
        $('.edit-title').addClass('hide');
        $('#workspace_form')[0].reset();
        $('#workspace_id').val('');
        $('#client_id').val('').selectpicker('refresh');
        $('#staff_members').val([]).selectpicker('refresh');
        $('#status').val('active').selectpicker('refresh');
        $('#default_range').val('last_30_days').selectpicker('refresh');
    }

    function edit_workspace(id) {
        $.ajax({
            url: admin_url + 'social_analytics/get_workspace_ajax/' + id,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data) {
                    var data = response.data;
                    $('#workspace_modal').modal('show');
                    $('.add-title').addClass('hide');
                    $('.edit-title').removeClass('hide');

                    $('#workspace_id').val(data.id);
                    $('#name').val(data.name);
                    $('#description').val(data.description);
                    $('#client_id').val(data.client_id).selectpicker('refresh');
                    $('#status').val(data.status).selectpicker('refresh');

                    if (data.staff_members) {
                        $('#staff_members').val(data.staff_members).selectpicker('refresh');
                    } else {
                        $('#staff_members').val([]).selectpicker('refresh');
                    }

                    if (data.reporting_params) {
                        $('#currency').val(data.reporting_params.currency || 'USD');
                        $('#timezone').val(data.reporting_params.timezone || 'UTC');
                        $('#default_range').val(data.reporting_params.default_range || 'last_30_days').selectpicker('refresh');
                        $('#target_engagement').val(data.reporting_params.target_engagement || '3.50');
                    }

                } else {
                    alert_float('danger', response.message || 'Error loading workspace');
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

