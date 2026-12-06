<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="sa-filter-bar">
    <form method="get" action="" class="form-inline" id="sa-filter-form">
        <div class="row">
            <!-- Workspace Selector -->
            <div class="col-md-3 col-sm-6 mbot5">
                <div class="form-group" style="width: 100%;">
                    <label class="mright5 small text-muted"><i class="fa fa-folder-open-o mright5"></i><?php echo _l('sa_workspace'); ?>:</label>
                    <select name="workspace_id" class="selectpicker" data-width="100%" data-live-search="true" onchange="this.form.submit();">
                        <option value=""><?php echo _l('sa_workspaces'); ?> (<?php echo _l('all'); ?>)</option>
                        <?php if (!empty($workspaces)) {
                            foreach ($workspaces as $ws) { ?>
                                <option value="<?php echo (int)$ws['id']; ?>" <?php echo ((string)($selected_workspace ?? '') === (string)$ws['id'] ? 'selected' : ''); ?>>
                                    <?php echo html_escape($ws['name']); ?>
                                </option>
                            <?php }
                        } ?>
                    </select>
                </div>
            </div>

            <!-- Account Selector -->
            <?php if (isset($accounts)) { ?>
                <div class="col-md-3 col-sm-6 mbot5">
                    <div class="form-group" style="width: 100%;">
                        <label class="mright5 small text-muted"><i class="fa fa-user mright5"></i><?php echo _l('sa_account'); ?>:</label>
                        <select name="account_id" class="selectpicker" data-width="100%" data-live-search="true" onchange="this.form.submit();">
                            <option value=""><?php echo _l('sa_accounts_title'); ?> (<?php echo _l('all'); ?>)</option>
                            <?php if (!empty($accounts)) {
                                foreach ($accounts as $acc) { ?>
                                    <option value="<?php echo (int)$acc['id']; ?>" <?php echo ((string)($selected_account ?? '') === (string)$acc['id'] ? 'selected' : ''); ?>>
                                        <?php echo html_escape($acc['account_name'] . ' (' . $acc['account_external_id'] . ')'); ?>
                                    </option>
                                <?php }
                            } ?>
                        </select>
                    </div>
                </div>
            <?php } ?>

            <!-- Date Range Selector -->
            <div class="<?php echo isset($accounts) ? 'col-md-3' : 'col-md-4'; ?> col-sm-6 mbot5">
                <div class="form-group" style="width: 100%;">
                    <label class="mright5 small text-muted"><i class="fa fa-calendar mright5"></i>Date Range:</label>
                    <select name="range" id="filter_range" class="selectpicker" data-width="100%" onchange="toggle_custom_dates(this.value);">
                        <option value="last_7_days" <?php echo (($selected_range ?? 'last_30_days') === 'last_7_days' ? 'selected' : ''); ?>><?php echo _l('sa_range_last_7_days'); ?></option>
                        <option value="last_30_days" <?php echo (($selected_range ?? 'last_30_days') === 'last_30_days' ? 'selected' : ''); ?>><?php echo _l('sa_range_last_30_days'); ?></option>
                        <option value="last_90_days" <?php echo (($selected_range ?? 'last_30_days') === 'last_90_days' ? 'selected' : ''); ?>><?php echo _l('sa_range_last_90_days'); ?></option>
                        <option value="custom" <?php echo (($selected_range ?? '') === 'custom' ? 'selected' : ''); ?>>Custom Range</option>
                    </select>
                </div>
            </div>

            <!-- Custom Date Inputs & Action Buttons -->
            <div class="<?php echo isset($accounts) ? 'col-md-3' : 'col-md-5'; ?> col-sm-6 text-right mbot5">
                <div id="custom_date_wrapper" class="<?php echo (($selected_range ?? '') === 'custom' ? '' : 'hide'); ?> pull-left">
                    <input type="date" name="from_date" class="form-control input-sm mright5" style="width: 125px; display: inline-block;" value="<?php echo html_escape($from_date ?? ''); ?>">
                    <input type="date" name="to_date" class="form-control input-sm mright5" style="width: 125px; display: inline-block;" value="<?php echo html_escape($to_date ?? ''); ?>">
                </div>

                <button type="submit" class="btn btn-info btn-sm mtop5"><i class="fa fa-filter mright5"></i>Filter</button>
                <a href="<?php echo current_url(); ?>" class="btn btn-default btn-sm mtop5">Reset</a>
                <?php if (empty($is_client_portal)) { ?>
                    <a href="<?php echo admin_url('social_analytics/publisher' . (!empty($selected_workspace) ? '?workspace_id=' . (int)$selected_workspace : '')); ?>" class="btn btn-primary btn-sm mtop5" style="background: #6366f1; border-color: #6366f1;">
                        <i class="fa fa-paper-plane mright5"></i>Create / Auto-Post
                    </a>
                <?php } ?>
                <?php
                $pdf_base = (isset($is_client_portal) && $is_client_portal) ? site_url('social_analytics/client/export_pdf') : admin_url('social_analytics/export_pdf');
                $pdf_params = http_build_query([
                    'workspace_id' => $selected_workspace ?? '',
                    'account_id'   => $selected_account ?? '',
                    'range'        => $selected_range ?? 'last_30_days',
                    'from_date'    => $from_date ?? '',
                    'to_date'      => $to_date ?? '',
                ]);
                ?>
                <a href="<?php echo $pdf_base . '?' . $pdf_params; ?>" target="_blank" class="btn btn-success btn-sm mtop5">
                    <i class="fa fa-file-pdf-o mright5"></i>Export Executive PDF
                </a>
            </div>
        </div>
    </form>
</div>

<script>
    function toggle_custom_dates(val) {
        if (val === 'custom') {
            $('#custom_date_wrapper').removeClass('hide');
        } else {
            $('#custom_date_wrapper').addClass('hide');
            $('#sa-filter-form').submit();
        }
    }
</script>

