<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="modal fade" id="workspace_modal" tabindex="-1" role="dialog" aria-labelledby="workspaceModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="workspaceModalLabel">
                    <span class="add-title"><?php echo _l('sa_new_workspace'); ?></span>
                    <span class="edit-title hide"><?php echo _l('sa_edit_workspace'); ?></span>
                </h4>
            </div>

            <?php echo form_open(admin_url('social_analytics/workspace'), ['id' => 'workspace_form']); ?>
            <div class="modal-body">
                <input type="hidden" name="id" id="workspace_id" value="">

                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="name" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_workspace_name'); ?></label>
                            <input type="text" id="name" name="name" class="form-control" required="required" placeholder="e.g. Acme Corp Main Brands">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="status" class="control-label"><?php echo _l('sa_workspace_status'); ?></label>
                            <select name="status" id="status" class="selectpicker" data-width="100%">
                                <option value="active" selected><?php echo _l('sa_workspace_status_active'); ?></option>
                                <option value="inactive"><?php echo _l('sa_workspace_status_inactive'); ?></option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="client_id" class="control-label"><?php echo _l('sa_workspace_client'); ?></label>
                            <select name="client_id" id="client_id" class="selectpicker" data-width="100%" data-live-search="true" data-none-selected-text="<?php echo _l('sa_workspace_select_client'); ?>">
                                <option value=""><?php echo _l('sa_workspace_select_client'); ?></option>
                                <?php if (!empty($clients)) {
                                    foreach ($clients as $client) { ?>
                                        <option value="<?php echo (int)$client['userid']; ?>"><?php echo html_escape($client['company']); ?></option>
                                    <?php }
                                } ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="staff_members" class="control-label"><?php echo _l('sa_workspace_staff'); ?></label>
                            <select name="staff_members[]" id="staff_members" class="selectpicker" multiple="true" data-actions-box="true" data-width="100%" data-live-search="true">
                                <?php if (!empty($staff_members)) {
                                    foreach ($staff_members as $staff) { ?>
                                        <option value="<?php echo (int)$staff['staffid']; ?>"><?php echo html_escape($staff['firstname'] . ' ' . $staff['lastname']); ?></option>
                                    <?php }
                                } ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="control-label"><?php echo _l('sa_workspace_description'); ?></label>
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="<?php echo _l('sa_workspace_description'); ?>"></textarea>
                </div>

                <hr class="hr-panel-heading" />
                <h4 class="font-medium mbot15"><?php echo _l('sa_workspace_reporting_params'); ?></h4>

                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="currency" class="control-label"><?php echo _l('sa_workspace_currency'); ?></label>
                            <input type="text" id="currency" name="currency" class="form-control" value="USD">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="timezone" class="control-label"><?php echo _l('sa_workspace_timezone'); ?></label>
                            <input type="text" id="timezone" name="timezone" class="form-control" value="UTC" placeholder="e.g. America/New_York">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="default_range" class="control-label"><?php echo _l('sa_workspace_default_range'); ?></label>
                            <select name="default_range" id="default_range" class="selectpicker" data-width="100%">
                                <option value="last_7_days"><?php echo _l('sa_range_last_7_days'); ?></option>
                                <option value="last_30_days" selected><?php echo _l('sa_range_last_30_days'); ?></option>
                                <option value="last_90_days"><?php echo _l('sa_range_last_90_days'); ?></option>
                                <option value="this_month"><?php echo _l('sa_range_this_month'); ?></option>
                                <option value="last_month"><?php echo _l('sa_range_last_month'); ?></option>
                                <option value="this_year"><?php echo _l('sa_range_this_year'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="target_engagement" class="control-label"><?php echo _l('sa_workspace_target_engagement'); ?></label>
                            <input type="number" step="0.01" min="0" max="100" id="target_engagement" name="target_engagement" class="form-control" value="3.50">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-info"><?php echo _l('submit'); ?></button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

