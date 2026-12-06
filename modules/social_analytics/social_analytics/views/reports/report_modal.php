<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="modal fade" id="report_modal" tabindex="-1" role="dialog" aria-labelledby="reportModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="reportModalLabel">
                    <span class="add-title"><i class="fa fa-envelope-o mright5 text-info"></i>New Scheduled Report</span>
                    <span class="edit-title hide"><i class="fa fa-pencil mright5 text-info"></i>Edit Scheduled Report</span>
                </h4>
            </div>

            <?php echo form_open(admin_url('social_analytics/report'), ['id' => 'report_form']); ?>
            <div class="modal-body">
                <input type="hidden" name="id" id="report_id" value="">

                <div class="row">
                    <div class="col-md-7">
                        <div class="form-group">
                            <label for="report_name" class="control-label"><small class="req text-danger">* </small>Report Title / Description</label>
                            <input type="text" id="report_name" name="name" class="form-control" required="required" placeholder="e.g. Weekly Executive Performance Briefing">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="form-group">
                            <label for="report_workspace_id" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_workspace'); ?></label>
                            <select name="workspace_id" id="report_workspace_id" class="selectpicker" data-width="100%" data-live-search="true" required="required">
                                <option value=""><?php echo _l('dropdown_non_selected_tex'); ?></option>
                                <?php if (!empty($workspaces)) {
                                    foreach ($workspaces as $ws) { ?>
                                        <option value="<?php echo (int)$ws['id']; ?>"><?php echo html_escape($ws['name']); ?></option>
                                    <?php }
                                } ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="report_frequency" class="control-label"><small class="req text-danger">* </small>Schedule Cadence</label>
                            <select name="frequency" id="report_frequency" class="selectpicker" data-width="100%">
                                <option value="weekly" selected>Every Week (Monday 08:00)</option>
                                <option value="monthly">Every Month (1st Day 08:00)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="report_format" class="control-label"><small class="req text-danger">* </small>Report Output Format</label>
                            <select name="format" id="report_format" class="selectpicker" data-width="100%">
                                <option value="html" selected>Interactive Branded HTML</option>
                                <option value="pdf">White-Label Executive PDF</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="report_status" class="control-label"><?php echo _l('sa_workspace_status'); ?></label>
                            <select name="status" id="report_status" class="selectpicker" data-width="100%">
                                <option value="active" selected><?php echo _l('sa_workspace_status_active'); ?></option>
                                <option value="inactive"><?php echo _l('sa_workspace_status_inactive'); ?></option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="report_recipients" class="control-label"><small class="req text-danger">* </small>Recipient Email Addresses (Comma Separated)</label>
                    <textarea id="report_recipients" name="recipients" class="form-control" rows="2" required="required" placeholder="e.g. client@brand.com, marketing@agency.com, executive@acme.com"></textarea>
                    <p class="help-block text-muted small">Notifications will be dispatched automatically via Perfex CRM's mailer during cron execution.</p>
                </div>

                <div class="form-group">
                    <label class="control-label">Included Social Platforms</label>
                    <div class="row">
                        <div class="col-md-2 col-xs-4">
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" name="include_platforms[]" value="facebook" id="p_fb" checked>
                                <label for="p_fb"><i class="fa fa-facebook-square text-primary mright5"></i>Facebook</label>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-4">
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" name="include_platforms[]" value="instagram" id="p_ig" checked>
                                <label for="p_ig"><i class="fa fa-instagram text-danger mright5"></i>Instagram</label>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-4">
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" name="include_platforms[]" value="tiktok" id="p_tt" checked>
                                <label for="p_tt"><i class="fa fa-music text-info mright5"></i>TikTok</label>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-4">
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" name="include_platforms[]" value="x" id="p_x" checked>
                                <label for="p_x"><i class="fa fa-twitter text-info mright5"></i>X</label>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-4">
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" name="include_platforms[]" value="youtube" id="p_yt" checked>
                                <label for="p_yt"><i class="fa fa-youtube-play text-danger mright5"></i>YouTube</label>
                            </div>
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

