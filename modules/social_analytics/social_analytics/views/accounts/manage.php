<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<link rel="stylesheet" href="<?php echo module_dir_url('social_analytics', 'assets/css/social_analytics.css'); ?>?v=2.2">
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <style>
                            .table.dt-table tbody td {
                                color: #e2e8f0 !important;
                                vertical-align: middle !important;
                            }
                            .table.dt-table tbody td a:not(.btn) {
                                color: #38bdf8 !important;
                                font-weight: 600;
                            }
                            .table.dt-table tbody td .label-default {
                                background-color: #334155 !important;
                                color: #f8fafc !important;
                                border: 1px solid #475569;
                            }
                        </style>
                        <!-- Top Action Bar & Filters -->
                        <div class="row">
                            <div class="col-md-6 col-xs-12">
                                <?php if (has_permission('social_analytics', '', 'create')) { ?>
                                    <a href="#" onclick="new_account(); return false;" class="btn btn-info mbot15 mright5">
                                        <i class="fa fa-plus mright5"></i><?php echo _l('sa_new_account'); ?>
                                    </a>
                                <?php } ?>
                                <a href="<?php echo admin_url('social_analytics/publisher'); ?>" class="btn btn-primary mbot15" style="background:#6366f1;border-color:#6366f1;">
                                    <i class="fa fa-paper-plane mright5"></i>Create &amp; Auto-Post
                                </a>
                            </div>
                            <div class="col-md-6 col-xs-12 text-right">
                                <!-- Filter by Workspace -->
                                <div class="form-inline mbot15">
                                    <label for="filter_workspace" class="mright5"><?php echo _l('sa_filter_by_workspace'); ?>:</label>
                                    <select id="filter_workspace" class="selectpicker" data-width="240px" onchange="window.location.href='<?php echo admin_url('social_analytics/accounts?platform=' . html_escape($selected_platform)); ?>&workspace_id=' + this.value;">
                                        <option value=""><?php echo _l('sa_workspaces'); ?> (<?php echo _l('all'); ?>)</option>
                                        <?php if (!empty($workspaces)) {
                                            foreach ($workspaces as $ws) { ?>
                                                <option value="<?php echo (int)$ws['id']; ?>" <?php echo ((string)$selected_workspace === (string)$ws['id'] ? 'selected' : ''); ?>>
                                                    <?php echo html_escape($ws['name']); ?>
                                                </option>
                                            <?php }
                                        } ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Platform Sub-Navigation Tabs -->
                        <ul class="nav nav-tabs mbot15" role="tablist">
                            <li role="presentation" class="<?php echo (empty($selected_platform) ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts' . (!empty($selected_workspace) ? '?workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <i class="fa fa-globe mright5"></i><?php echo _l('sa_all_platforms'); ?>
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($selected_platform === 'facebook' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=facebook' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <span class="text-facebook mright5"><?php echo sa_platform_svg('facebook', 14); ?></span>Facebook
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($selected_platform === 'instagram' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=instagram' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <span class="text-instagram mright5"><?php echo sa_platform_svg('instagram', 14); ?></span>Instagram
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($selected_platform === 'tiktok' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=tiktok' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <span class="text-info mright5"><?php echo sa_platform_svg('tiktok', 14); ?></span>TikTok
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($selected_platform === 'x' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=x' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <span class="text-x mright5"><?php echo sa_platform_svg('x', 14); ?></span>X (Twitter)
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($selected_platform === 'youtube' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=youtube' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <span class="text-youtube mright5"><?php echo sa_platform_svg('youtube', 14); ?></span>YouTube
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($selected_platform === 'linkedin' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=linkedin' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <span class="text-linkedin mright5"><?php echo sa_platform_svg('linkedin', 14); ?></span>LinkedIn
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo ($selected_platform === 'threads' ? 'active' : ''); ?>">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=threads' . (!empty($selected_workspace) ? '&workspace_id=' . (int)$selected_workspace : '')); ?>">
                                    <span class="mright5"><?php echo sa_platform_svg('threads', 14); ?></span>Threads
                                </a>
                            </li>
                        </ul>

                        <!-- Accounts DataTable -->
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="5" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th><?php echo _l('sa_account_name'); ?></th>
                                        <th><?php echo _l('sa_workspace'); ?></th>
                                        <th><?php echo _l('sa_account_platform'); ?></th>
                                        <th><?php echo _l('sa_account_external_id'); ?></th>
                                        <th><?php echo _l('sa_account_sync_status'); ?></th>
                                        <th><?php echo _l('sa_account_last_sync'); ?></th>
                                        <th><?php echo _l('actions'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($accounts)) {
                                        foreach ($accounts as $account) { ?>
                                            <tr id="account_row_<?php echo (int)$account['id']; ?>">
                                                <td>
                                                    <strong>
                                                        <a href="#" onclick="edit_account(<?php echo (int)$account['id']; ?>); return false;">
                                                            <?php echo html_escape($account['account_name']); ?>
                                                        </a>
                                                    </strong>
                                                </td>
                                                <td>
                                                    <span class="label label-default">
                                                        <i class="fa fa-folder-open-o mright5"></i><?php echo html_escape($account['workspace_name'] ?? 'None'); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo function_exists('sa_platform_badge') ? sa_platform_badge($account['platform']) : ucfirst(html_escape($account['platform'])); ?>
                                                </td>
                                                <td>
                                                    <code><?php echo html_escape($account['account_external_id']); ?></code>
                                                </td>
                                                <td>
                                                    <?php if ($account['sync_status'] === 'syncing') { ?>
                                                        <span class="label label-warning" id="status_badge_<?php echo (int)$account['id']; ?>"><i class="fa fa-refresh fa-spin mright5"></i><?php echo _l('sa_account_syncing'); ?></span>
                                                    <?php } else { ?>
                                                        <span class="label label-success" id="status_badge_<?php echo (int)$account['id']; ?>"><i class="fa fa-check mright5"></i>Idle</span>
                                                    <?php } ?>
                                                </td>
                                                <td id="sync_time_<?php echo (int)$account['id']; ?>">
                                                    <?php echo !empty($account['last_sync_at']) ? _dt($account['last_sync_at']) : '<span class="text-muted">Never</span>'; ?>
                                                    <?php
                                                    if (!empty($account['token_expires_at'])) {
                                                        $exp_ts = strtotime($account['token_expires_at']);
                                                        if ($exp_ts && $exp_ts <= time()) {
                                                            echo '<div class="small mtop5"><span class="label label-danger">Token Expired — Re-authorize</span></div>';
                                                        } elseif ($exp_ts && ($exp_ts - time()) < 7 * 86400) {
                                                            echo '<div class="small mtop5"><span class="label label-warning">Token Expiring Soon</span></div>';
                                                        }
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <?php
                                                        $reauth_url = admin_url('social_analytics/oauth_authorize/' . urlencode((string)$account['platform'])
                                                            . '?workspace_id=' . (int)$account['workspace_id']
                                                            . '&account_name=' . urlencode((string)$account['account_name'])
                                                            . '&account_external_id=' . urlencode((string)$account['account_external_id']));
                                                        ?>
                                                        <a href="<?php echo $reauth_url; ?>" class="btn btn-warning btn-icon" title="Re-authorize / Grant Publish Permissions">
                                                            <i class="fa fa-key"></i>
                                                        </a>

                                                        <button type="button" class="btn btn-default btn-icon" onclick="test_connection(<?php echo (int)$account['id']; ?>);" title="<?php echo _l('sa_account_test_connection'); ?>">
                                                            <i class="fa fa-plug"></i>
                                                        </button>

                                                        <?php if (has_permission('social_analytics', '', 'sync')) { ?>
                                                            <button type="button" class="btn btn-info btn-icon" id="sync_btn_<?php echo (int)$account['id']; ?>" onclick="trigger_sync(<?php echo (int)$account['id']; ?>);" title="<?php echo _l('sa_account_sync_now'); ?>">
                                                                <i class="fa fa-refresh"></i>
                                                            </button>
                                                        <?php } ?>

                                                        <?php if (has_permission('social_analytics', '', 'edit')) { ?>
                                                            <button type="button" class="btn btn-default btn-icon" onclick="edit_account(<?php echo (int)$account['id']; ?>);" title="<?php echo _l('edit'); ?>">
                                                                <i class="fa fa-pencil"></i>
                                                            </button>
                                                        <?php } ?>

                                                        <?php if (has_permission('social_analytics', '', 'delete')) { ?>
                                                            <a href="<?php echo admin_url('social_analytics/delete_account/' . (int)$account['id']); ?>" class="btn btn-danger btn-icon _delete" onclick="return confirm('<?php echo _l('sa_account_delete_confirm'); ?>');" title="<?php echo _l('delete'); ?>">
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

<?php $this->load->view('social_analytics/accounts/account_modal'); ?>

<?php init_tail(); ?>

<script>
    function toggle_linkedin_token_helper() {
        var platform = ($('#modal_platform').val() || '').toLowerCase();
        if (platform === 'linkedin') {
            $('#sa_linkedin_token_helper').removeClass('hide');
        } else {
            $('#sa_linkedin_token_helper').addClass('hide');
            $('#sa_li_discovered_pages_wrap').addClass('hide');
        }
    }

    function apply_discovered_linkedin_page() {
        var opt = $('#sa_li_discovered_pages_select option:selected');
        var urn = opt.val() || '';
        var name = opt.attr('data-name') || '';
        if (urn) {
            $('#modal_account_external_id').val(urn);
        }
        if (name) {
            $('#modal_account_name').val(name);
        }
    }

    function fetch_linkedin_pages_from_token() {
        var token = ($('#modal_access_token').val() || '').trim();
        var accountId = $('#account_id').val() || '';
        var orgLookup = ($('#sa_li_manual_org_lookup').val() || '').trim();
        if (!token && !accountId) {
            alert_float('warning', 'Paste your LinkedIn Access Token above first.');
            return;
        }
        var btn = $('#sa_li_fetch_orgs_btn');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mright5"></i>Fetching...');
        var payload = {
            access_token: token,
            account_id: accountId,
            org_identifier: orgLookup
        };
        <?php if ($this->security->get_csrf_token_name()) { ?>
        var csrfName = '<?php echo $this->security->get_csrf_token_name(); ?>';
        var domToken = $('#account_form input[name="' + csrfName + '"]').first().val() || $('input[name="' + csrfName + '"]').first().val();
        payload[csrfName] = domToken || '<?php echo $this->security->get_csrf_hash(); ?>';
        <?php } ?>
        $.ajax({
            url: admin_url + 'social_analytics/discover_linkedin_pages_ajax',
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fa fa-search mright5"></i>Fetch Company Pages');
                if (res && res.success && res.orgs && res.orgs.length > 0) {
                    var sel = $('#sa_li_discovered_pages_select');
                    sel.empty();
                    $.each(res.orgs, function(_, org) {
                        var label = org.name + ' (' + org.urn + ')';
                        sel.append($('<option></option>').val(org.urn).attr('data-name', org.name).text(label));
                    });
                    $('#sa_li_discovered_pages_wrap').removeClass('hide');
                    apply_discovered_linkedin_page();
                    alert_float('success', res.message || 'LinkedIn Company Page populated.');
                } else {
                    alert_float('danger', (res && res.message) ? res.message : 'No LinkedIn Company Pages found for this token.');
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fa fa-search mright5"></i>Fetch Company Pages');
                alert_float('danger', 'Server error while querying LinkedIn Company Pages.');
            }
        });
    }

    $(function() {
        $('#modal_platform').on('changed.bs.select change', toggle_linkedin_token_helper);
    });

    function initiate_oauth() {
        var ws_id = $('#modal_workspace_id').val();
        var platform = $('#modal_platform').val() || 'facebook';
        var account_name = $('#modal_account_name').val() || '';
        var external_id = $('#modal_account_external_id').val() || '';
        if (!ws_id) {
            alert_float('warning', 'Please select a Workspace first before authorizing.');
            return;
        }
        alert_float('info', 'Redirecting to ' + platform.toUpperCase() + ' OAuth authorization...');
        var qs = '?workspace_id=' + encodeURIComponent(ws_id)
               + '&account_name=' + encodeURIComponent(account_name)
               + '&account_external_id=' + encodeURIComponent(external_id);
        window.location.href = admin_url + 'social_analytics/oauth_authorize/' + platform + qs;
    }

    function new_account() {
        $('#account_modal').modal('show');
        $('.add-title').removeClass('hide');
        $('.edit-title').addClass('hide');
        $('#account_form')[0].reset();
        $('#account_id').val('');
        $('#modal_workspace_id').val('').selectpicker('refresh');
        $('#modal_platform').val('<?php echo !empty($selected_platform) ? $selected_platform : 'facebook'; ?>').selectpicker('refresh');
        $('#modal_posting_frequency').val('daily').selectpicker('refresh');
        $('#modal_auto_sync').prop('checked', true);
        $('#sa_li_discovered_pages_wrap').addClass('hide');
        toggle_linkedin_token_helper();
    }

    function edit_account(id) {
        $.ajax({
            url: admin_url + 'social_analytics/get_account_ajax/' + id,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data) {
                    var data = response.data;
                    $('#account_modal').modal('show');
                    $('.add-title').addClass('hide');
                    $('.edit-title').removeClass('hide');

                    $('#account_id').val(data.id);
                    $('#modal_workspace_id').val(data.workspace_id).selectpicker('refresh');
                    $('#modal_platform').val(data.platform).selectpicker('refresh');
                    $('#sa_li_discovered_pages_wrap').addClass('hide');
                    toggle_linkedin_token_helper();
                    $('#modal_account_name').val(data.account_name);
                    $('#modal_account_external_id').val(data.account_external_id);
                    $('#modal_access_token').val(data.access_token);
                    $('#modal_refresh_token').val(data.refresh_token);

                    if (data.token_expires_at) {
                        $('#modal_token_expires_at').val(data.token_expires_at.split(' ')[0]);
                    }

                    if (data.posting_schedule) {
                        $('#modal_posting_frequency').val(data.posting_schedule.frequency || 'daily').selectpicker('refresh');
                        $('#modal_preferred_hours').val(data.posting_schedule.preferred_hrs || '09:00,14:00,18:00');
                        $('#modal_auto_sync').prop('checked', data.posting_schedule.auto_sync == 1);
                    }
                } else {
                    alert_float('danger', response.message || 'Error fetching account');
                }
            },
            error: function() {
                alert_float('danger', 'Server communication error');
            }
        });
    }

    function test_connection(id) {
        alert_float('info', 'Testing API connectivity...');
        $.ajax({
            url: admin_url + 'social_analytics/test_account_connection/' + id,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    alert_float('success', res.message);
                } else {
                    alert_float('danger', res.message);
                }
            },
            error: function() {
                alert_float('danger', 'Connection test request failed');
            }
        });
    }

    function trigger_sync(id) {
        var btn = $('#sync_btn_' + id);
        btn.prop('disabled', true).find('i').addClass('fa-spin');
        $('#status_badge_' + id).removeClass('label-success').addClass('label-warning').html('<i class="fa fa-refresh fa-spin mright5"></i>Syncing...');

        $.ajax({
            url: admin_url + 'social_analytics/sync_account/' + id,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).find('i').removeClass('fa-spin');
                if (res.success) {
                    alert_float('success', res.message);
                    $('#status_badge_' + id).removeClass('label-warning').addClass('label-success').html('<i class="fa fa-check mright5"></i>Idle');
                    if (res.last_sync_at) {
                        $('#sync_time_' + id).html(res.last_sync_at);
                    }
                } else {
                    alert_float('danger', res.message);
                    $('#status_badge_' + id).removeClass('label-warning').addClass('label-danger').html('<i class="fa fa-exclamation-triangle mright5"></i>Error');
                }
            },
            error: function() {
                btn.prop('disabled', false).find('i').removeClass('fa-spin');
                alert_float('danger', 'Sync execution failed on server.');
            }
        });
    }
</script>
</body>
</html>

