<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="modal fade" id="account_modal" tabindex="-1" role="dialog" aria-labelledby="accountModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="accountModalLabel">
                    <span class="add-title"><?php echo _l('sa_new_account'); ?></span>
                    <span class="edit-title hide"><?php echo _l('sa_edit_account'); ?></span>
                </h4>
            </div>

            <?php echo form_open(admin_url('social_analytics/account'), ['id' => 'account_form']); ?>
            <div class="modal-body">
                <input type="hidden" name="id" id="account_id" value="">

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_workspace_id" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_workspace'); ?></label>
                            <select name="workspace_id" id="modal_workspace_id" class="selectpicker" data-width="100%" data-live-search="true" required="required">
                                <option value=""><?php echo _l('dropdown_non_selected_tex'); ?></option>
                                <?php if (!empty($workspaces)) {
                                    foreach ($workspaces as $ws) { ?>
                                        <option value="<?php echo (int)$ws['id']; ?>"><?php echo html_escape($ws['name']); ?></option>
                                    <?php }
                                } ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_platform" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_account_platform'); ?></label>
                            <select name="platform" id="modal_platform" class="selectpicker" data-width="100%" required="required">
                                <option value="facebook">Facebook</option>
                                <option value="instagram">Instagram</option>
                                <option value="threads">Threads</option>
                                <option value="tiktok">TikTok</option>
                                <option value="x">X (Twitter)</option>
                                <option value="youtube">YouTube</option>
                                <option value="linkedin">LinkedIn</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_account_name" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_account_name'); ?></label>
                            <input type="text" id="modal_account_name" name="account_name" class="form-control" required="required" placeholder="e.g. Nike Global Instagram">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_account_external_id" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_account_external_id'); ?></label>
                            <input type="text" id="modal_account_external_id" name="account_external_id" class="form-control" required="required" placeholder="e.g. @nikestudio or 10482910492">
                        </div>
                    </div>
                </div>

                <!-- OAuth Quick Connect Callout -->
                <div class="alert alert-info">
                    <div class="row">
                        <div class="col-md-8">
                            <i class="fa fa-shield mright5"></i><strong><?php echo _l('sa_oauth_authorize_button'); ?>:</strong>
                            <p class="mtop5 small"><?php echo _l('sa_oauth_connect_help'); ?></p>
                        </div>
                        <div class="col-md-4 text-right">
                            <button type="button" class="btn btn-primary btn-sm mtop5" onclick="initiate_oauth();">
                                <i class="fa fa-external-link mright5"></i><?php echo _l('sa_oauth_authorize_button'); ?>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="modal_access_token" class="control-label"><?php echo _l('sa_account_access_token'); ?></label>
                    <textarea id="modal_access_token" name="access_token" class="form-control" rows="2" placeholder="Paste manual long-lived user/page access token or leave blank when using OAuth"></textarea>
                </div>

                <!-- LinkedIn Manual Token -> Company Page Auto-Fill -->
                <div id="sa_linkedin_token_helper" class="panel panel-default mbot15 hide" style="background:#f8fafc;border-color:#d8e3ef;">
                    <div class="panel-body" style="padding:12px;">
                        <p class="small mbot10">
                            <i class="fa fa-linkedin-square text-primary mright5"></i>
                            <strong>LinkedIn Token Generator Helper:</strong> If you generated a token in LinkedIn Developer Portal (<code>developers/tools/oauth</code>), paste it above and click <strong>Fetch Company Pages</strong> to auto-fill your Page Name &amp; Organization URN.
                        </p>
                        <div class="row">
                            <div class="col-md-7">
                                <input type="text" id="sa_li_manual_org_lookup" class="form-control input-sm" placeholder="Optional: LinkedIn Company URL or ID (e.g. q4-innovations)">
                            </div>
                            <div class="col-md-5 text-right">
                                <button type="button" class="btn btn-default btn-sm" id="sa_li_fetch_orgs_btn" onclick="fetch_linkedin_pages_from_token();">
                                    <i class="fa fa-search mright5"></i>Fetch Company Pages
                                </button>
                            </div>
                        </div>
                        <div id="sa_li_discovered_pages_wrap" class="mtop10 hide">
                            <label for="sa_li_discovered_pages_select" class="small text-muted">Select Discovered Company Page:</label>
                            <select id="sa_li_discovered_pages_select" class="form-control input-sm" onchange="apply_discovered_linkedin_page();"></select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_refresh_token" class="control-label"><?php echo _l('sa_account_refresh_token'); ?></label>
                            <input type="text" id="modal_refresh_token" name="refresh_token" class="form-control" placeholder="Optional OAuth Refresh Token">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_token_expires_at" class="control-label"><?php echo _l('sa_account_token_expiry'); ?></label>
                            <input type="date" id="modal_token_expires_at" name="token_expires_at" class="form-control">
                        </div>
                    </div>
                </div>

                <hr class="hr-panel-heading" />
                <h4 class="font-medium mbot15"><?php echo _l('sa_workspace_reporting_params'); ?></h4>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_posting_frequency" class="control-label"><?php echo _l('sa_posting_frequency'); ?></label>
                            <select name="posting_frequency" id="modal_posting_frequency" class="selectpicker" data-width="100%">
                                <option value="daily" selected>Daily</option>
                                <option value="multiple_daily">Multiple times per day</option>
                                <option value="weekly">2-3 times per week</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modal_preferred_hours" class="control-label"><?php echo _l('sa_preferred_hours'); ?></label>
                            <input type="text" id="modal_preferred_hours" name="preferred_hours" class="form-control" value="09:00,14:00,18:00" placeholder="e.g. 09:00,14:00,18:00">
                        </div>
                    </div>
                </div>

                <div class="checkbox checkbox-primary">
                    <input type="checkbox" name="auto_sync" id="modal_auto_sync" value="1" checked>
                    <label for="modal_auto_sync"><?php echo _l('sa_auto_sync'); ?></label>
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

