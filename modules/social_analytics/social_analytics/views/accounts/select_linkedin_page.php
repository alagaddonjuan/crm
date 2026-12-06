<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<link rel="stylesheet" href="<?php echo module_dir_url('social_analytics', 'assets/css/social_analytics.css'); ?>?v=2.2">

<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">

                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="bold no-margin">
                                    <i class="fa fa-linkedin-square text-primary mright5"></i>
                                    Select LinkedIn Business / Company Page to Connect
                                </h4>
                                <p class="text-muted mtop5 no-margin">
                                    Target Workspace:
                                    <strong><?php echo html_escape($workspace_name ?? ('Workspace #' . (int)$workspace_id)); ?></strong>
                                </p>
                            </div>
                            <div class="col-md-4 text-right">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=linkedin'); ?>" class="btn btn-default btn-sm">
                                    <i class="fa fa-arrow-left mright5"></i>Back to Social Accounts
                                </a>
                            </div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <?php if (!empty($org_pages) && is_array($org_pages)) { ?>
                            <div class="alert alert-success mbot20">
                                <i class="fa fa-check-circle mright5"></i>
                                Found <strong><?php echo count($org_pages); ?> LinkedIn Company Page(s)</strong> managed by your account. Click <strong>Connect Company Page</strong> below so analytics and posts target your Business Page instead of your personal profile.
                            </div>

                            <div class="checkbox checkbox-primary mbot15">
                                <input type="checkbox" id="sa_li_replace_toggle" checked onchange="$('.sa-li-replace-input').val(this.checked ? '1' : '0');">
                                <label for="sa_li_replace_toggle">
                                    <strong>Replace existing personal LinkedIn profile in this workspace</strong>
                                    <span class="text-muted small">(recommended so your Business Page replaces any personal profile connection)</span>
                                </label>
                            </div>

                            <div class="table-responsive mbot20">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Company Page Name</th>
                                            <th>Organization URN</th>
                                            <th>Vanity Handle</th>
                                            <th>Role</th>
                                            <th class="text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($org_pages as $org) { ?>
                                            <tr>
                                                <td><strong><?php echo html_escape($org['name']); ?></strong></td>
                                                <td><code><?php echo html_escape($org['urn']); ?></code></td>
                                                <td><?php echo !empty($org['vanity_name']) ? ('<code>' . html_escape($org['vanity_name']) . '</code>') : '-'; ?></td>
                                                <td><span class="label label-info"><?php echo html_escape($org['role'] ?? 'ADMINISTRATOR'); ?></span></td>
                                                <td class="text-right">
                                                    <?php echo form_open(admin_url('social_analytics/sa_oauth/save_selected_linkedin_page'), ['style' => 'display:inline;']); ?>
                                                        <input type="hidden" name="workspace_id" value="<?php echo (int)$workspace_id; ?>">
                                                        <input type="hidden" name="account_name" value="<?php echo html_escape($org['name']); ?>">
                                                        <input type="hidden" name="external_id" value="<?php echo html_escape($org['urn']); ?>">
                                                        <input type="hidden" name="encrypted_access_token" value="<?php echo html_escape($encrypted_access_token ?? ''); ?>">
                                                        <input type="hidden" name="encrypted_refresh_token" value="<?php echo html_escape($encrypted_refresh_token ?? ''); ?>">
                                                        <input type="hidden" name="token_expires_in" value="<?php echo (int)($token_expires_in ?? 0); ?>">
                                                        <input type="hidden" name="replace_existing" class="sa-li-replace-input" value="1">
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            <i class="fa fa-building mright5"></i>Connect Company Page
                                                        </button>
                                                    <?php echo form_close(); ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } else { ?>
                            <div class="alert alert-warning mbot20">
                                <h5 class="bold no-margin mbot5"><i class="fa fa-exclamation-triangle mright5"></i>No LinkedIn Company Pages Returned Automatically</h5>
                                <p class="small mbot5">
                                    LinkedIn only returns Company Pages (<code>urn:li:organization:...</code>) when your LinkedIn Developer App has the <strong>Community Management API</strong> product approved and granted (<code>rw_organization_admin</code>, <code>r_organization_social</code>, <code>w_organization_social</code>), AND your LinkedIn user has <strong>Super Admin</strong> access on the Company Page.
                                </p>
                                <?php if (!empty($org_api_error)) { ?>
                                    <div class="small text-danger"><strong>LinkedIn API Note:</strong> <?php echo html_escape($org_api_error); ?></div>
                                <?php } ?>
                            </div>
                        <?php } ?>

                        <!-- Direct Organization Lookup by Company URL or Numeric ID -->
                        <div class="well mbot20" style="background:#f8fafc; border:1px solid #e2e8f0;">
                            <h5 class="bold no-margin mbot5"><i class="fa fa-link mright5 text-primary"></i>Direct Connect by LinkedIn Company Page URL or Organization ID</h5>
                            <p class="small text-muted mbot10">
                                Know your Company Page URL (e.g. <code>https://www.linkedin.com/company/q4international</code>) or numeric Company ID (shown in your LinkedIn Admin URL: <code>linkedin.com/company/12345678/admin/</code>)? Paste it below to resolve and connect the Business Page directly.
                            </p>
                            <?php echo form_open(admin_url('social_analytics/sa_oauth/connect_linkedin_organization')); ?>
                                <input type="hidden" name="workspace_id" value="<?php echo (int)$workspace_id; ?>">
                                <input type="hidden" name="encrypted_access_token" value="<?php echo html_escape($encrypted_access_token ?? ''); ?>">
                                <input type="hidden" name="encrypted_refresh_token" value="<?php echo html_escape($encrypted_refresh_token ?? ''); ?>">
                                <input type="hidden" name="token_expires_in" value="<?php echo (int)($token_expires_in ?? 0); ?>">
                                <input type="hidden" name="replace_existing" class="sa-li-replace-input" value="1">
                                <div class="input-group">
                                    <input type="text" name="org_identifier" class="form-control" required placeholder="e.g. 12345678 or https://www.linkedin.com/company/your-company">
                                    <span class="input-group-btn">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fa fa-building mright5"></i>Resolve &amp; Connect Company Page
                                        </button>
                                    </span>
                                </div>
                            <?php echo form_close(); ?>
                        </div>

                        <?php if (!empty($personal_profile['external_id'])) { ?>
                            <div class="panel_s" style="border:1px solid #e2e8f0; background:#ffffff; margin-bottom:0;">
                                <div class="panel-body">
                                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                                        <div>
                                            <span class="label label-default">Personal Profile Fallback</span>
                                            <strong class="mleft5"><?php echo html_escape($personal_profile['account_name']); ?></strong>
                                            <code class="mleft5"><?php echo html_escape($personal_profile['external_id']); ?></code>
                                            <div class="small text-muted mtop5">Only connects your individual LinkedIn profile (not a Business/Company Page).</div>
                                        </div>
                                        <?php echo form_open(admin_url('social_analytics/sa_oauth/save_selected_linkedin_page'), ['style' => 'display:inline;']); ?>
                                            <input type="hidden" name="workspace_id" value="<?php echo (int)$workspace_id; ?>">
                                            <input type="hidden" name="account_name" value="<?php echo html_escape($personal_profile['account_name']); ?>">
                                            <input type="hidden" name="external_id" value="<?php echo html_escape($personal_profile['external_id']); ?>">
                                            <input type="hidden" name="encrypted_access_token" value="<?php echo html_escape($encrypted_access_token ?? ''); ?>">
                                            <input type="hidden" name="encrypted_refresh_token" value="<?php echo html_escape($encrypted_refresh_token ?? ''); ?>">
                                            <input type="hidden" name="token_expires_in" value="<?php echo (int)($token_expires_in ?? 0); ?>">
                                            <input type="hidden" name="replace_existing" value="1">
                                            <button type="submit" class="btn btn-default btn-sm">
                                                <i class="fa fa-user mright5"></i>Keep / Connect Personal Profile
                                            </button>
                                        <?php echo form_close(); ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>
</body>
</html>
