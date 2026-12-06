<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <style>
                            .sa-table-scroll {
                                overflow-x: auto !important;
                                width: 100%;
                                -webkit-overflow-scrolling: touch;
                            }
                            .sa-fb-pages-table {
                                width: 100% !important;
                                table-layout: auto;
                                border-color: #334155 !important;
                            }
                            .sa-fb-pages-table thead th {
                                background-color: #0f172a !important;
                                color: #f8fafc !important;
                                border-color: #334155 !important;
                            }
                            .sa-fb-pages-table tbody tr {
                                background-color: #172133 !important;
                            }
                            .sa-fb-pages-table tbody tr:hover {
                                background-color: #1e293b !important;
                            }
                            .sa-fb-pages-table td,
                            .sa-fb-pages-table td strong {
                                color: #f8fafc !important;
                                border-color: #334155 !important;
                                vertical-align: middle !important;
                                word-break: break-word;
                            }
                            .sa-category-badge {
                                white-space: normal !important;
                                display: inline-block;
                                text-align: left;
                                line-height: 1.4;
                                max-width: 280px;
                                background-color: #475569 !important;
                                color: #ffffff !important;
                                padding: 4px 8px;
                            }
                            .sa-action-col {
                                width: 150px;
                                white-space: nowrap !important;
                            }
                            .sa-fb-rerequest-banner {
                                background-color: #0f2942 !important;
                                border: 1px solid #1d4ed8 !important;
                                color: #e2e8f0 !important;
                                border-radius: 6px;
                                padding: 15px;
                            }
                            .sa-fb-direct-card {
                                background-color: #172133 !important;
                                border: 1px solid #334155 !important;
                                color: #f8fafc !important;
                                border-radius: 6px;
                                padding: 15px;
                                margin-top: 20px;
                            }
                        </style>
                        <?php
                        $cur_platform = (!empty($platform) && $platform === 'instagram') ? 'instagram' : 'facebook';
                        $is_ig        = ($cur_platform === 'instagram');
                        ?>

                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="no-margin font-medium">
                                    <i class="fa <?php echo $is_ig ? 'fa-instagram text-danger' : 'fa-facebook-square text-primary'; ?> mright5"></i>
                                    <?php echo $is_ig ? 'Select Instagram Business Account to Connect' : 'Select Facebook Page to Connect'; ?>
                                </h4>
                                <p class="text-muted mtop5 no-margin">
                                    Target Workspace:
                                    <strong><?php echo html_escape($workspace_name ?? ('Workspace #' . (int)$workspace_id)); ?></strong>
                                </p>
                            </div>
                            <div class="col-md-4 text-right">
                                <a href="<?php echo admin_url('social_analytics/accounts?platform=' . $cur_platform); ?>" class="btn btn-default btn-sm">
                                    <i class="fa fa-arrow-left mright5"></i>Back to Social Accounts
                                </a>
                            </div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <div class="sa-fb-rerequest-banner mbot20">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5 class="no-margin" style="color:#ffffff !important;font-weight:600;">
                                        <i class="fa fa-briefcase mright5"></i><?php echo $is_ig ? 'Missing Linked Instagram Business Accounts?' : 'Missing Business Portfolio Pages (e.g. Q4I Limited)?'; ?>
                                    </h5>
                                    <ol class="mtop10 no-margin small" style="padding-left:18px;color:#e2e8f0;">
                                        <li>In the Meta popup, Step 1 asks <em>"Continue as [Your Name]?"</em> so Meta verifies you as a Business Page Admin — click <strong>Continue</strong>, then choose <strong>All Businesses / Q4 Business Portfolio</strong> on Step 2.</li>
                                        <li>Already clicked Continue once? Click <strong>Re-open Selection</strong>, choose <strong>"Edit previous settings"</strong>, and tick your <strong>Q4</strong> Page<?php echo $is_ig ? ' and its linked <strong>Instagram account</strong>' : ''; ?>.</li>
                                    </ol>
                                    <?php if (!empty($granted_permissions) && is_array($granted_permissions)) { ?>
                                        <div class="mtop10 small" style="color:#cbd5e1;">
                                            <strong>Granted Scopes:</strong>
                                            <?php foreach ($granted_permissions as $gp) { ?>
                                                <span class="label label-success" style="margin-right:4px;"><?php echo html_escape($gp); ?></span>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                    <?php if (isset($granted_permissions) && is_array($granted_permissions) && !in_array('pages_show_list', $granted_permissions, true)) { ?>
                                        <div class="alert alert-warning mtop10 no-margin" style="color:#1e293b;">
                                            <strong>Why only <code>public_profile</code> was granted:</strong> Your Meta App uses <em>Facebook Login for Business</em>, which strips direct <code>scope</code> requests unless a <strong>Configuration ID (<code>config_id</code>)</strong> is saved in <a href="<?php echo admin_url('social_analytics/settings?tab=facebook'); ?>">Settings &rarr; Facebook API</a> (or use the Analytics-Only Fallback button on the right).
                                        </div>
                                    <?php } ?>
                                </div>
                                <div class="col-md-4 text-right" style="padding-top:10px;">
                                    <a href="<?php echo admin_url('social_analytics/oauth_authorize/' . $cur_platform . '?workspace_id=' . (int)$workspace_id . '&rerequest=1'); ?>" class="btn btn-info btn-sm mbot5">
                                        <i class="fa fa-refresh mright5"></i><?php echo $is_ig ? 'Re-open Instagram &amp; Page Selection' : 'Re-open Facebook Page Selection'; ?><br><small>(Include Business Portfolio Pages)</small>
                                    </a>
                                    <br>
                                    <a href="<?php echo admin_url('social_analytics/oauth_authorize/' . $cur_platform . '?workspace_id=' . (int)$workspace_id . '&rerequest=1&basic_pages_only=1'); ?>" class="btn btn-default btn-xs">
                                        <i class="fa fa-shield mright5"></i>Try Basic Page Scopes Fallback
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="checkbox checkbox-primary mbot20">
                            <input type="checkbox" id="sa_replace_existing_toggle" checked>
                            <label for="sa_replace_existing_toggle">
                                <strong><?php echo $is_ig ? 'Replace existing Instagram account in this workspace' : 'Replace existing Facebook page in this workspace'; ?></strong>
                                <span class="text-muted small"><?php echo $is_ig ? '(recommended so your Q4 Instagram Business account replaces any previously linked account in this workspace)' : '(recommended so your Q4 Page replaces any previously linked personal page in this workspace)'; ?></span>
                            </label>
                        </div>

                        <?php if (!empty($pages) && is_array($pages)) { ?>
                            <div class="table-responsive sa-table-scroll">
                                <table class="table table-bordered sa-fb-pages-table">
                                    <thead>
                                        <tr>
                                            <th><?php echo $is_ig ? 'Instagram Account' : 'Page Name'; ?></th>
                                            <th><?php echo $is_ig ? 'IG Account ID' : 'Page ID'; ?></th>
                                            <th><?php echo $is_ig ? 'Linked Facebook Page' : 'Category / Portfolio'; ?></th>
                                            <th>Followers</th>
                                            <th class="text-right sa-action-col">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pages as $page) {
                                            $followers = (int)($page['followers_count'] ?? ($page['fan_count'] ?? 0));
                                            $category  = !empty($page['category']) ? $page['category'] : ($is_ig ? 'Instagram Business' : 'Facebook Page');
                                        ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo html_escape($page['name'] ?? ($is_ig ? 'Unnamed Instagram Account' : 'Unnamed Page')); ?></strong>
                                                </td>
                                                <td>
                                                    <code><?php echo html_escape($page['id'] ?? ''); ?></code>
                                                </td>
                                                <td>
                                                    <span class="label label-default sa-category-badge">
                                                        <?php echo html_escape($category); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong><?php echo number_format($followers); ?></strong>
                                                </td>
                                                <td class="text-right sa-action-col">
                                                    <?php echo form_open(admin_url('social_analytics/sa_oauth/save_selected_page'), ['class' => 'sa-select-page-form', 'style' => 'display:inline;']); ?>
                                                        <input type="hidden" name="workspace_id" value="<?php echo (int)$workspace_id; ?>">
                                                        <input type="hidden" name="platform" value="<?php echo html_escape($cur_platform); ?>">
                                                        <input type="hidden" name="page_id" value="<?php echo html_escape($page['id'] ?? ''); ?>">
                                                        <input type="hidden" name="page_name" value="<?php echo html_escape($page['name'] ?? ''); ?>">
                                                        <input type="hidden" name="encrypted_page_token" value="<?php echo html_escape($page['encrypted_page_token'] ?? ''); ?>">
                                                        <input type="hidden" name="replace_existing" class="sa-replace-existing-input" value="1">
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            <i class="fa fa-check mright5"></i><?php echo $is_ig ? 'Connect This Account' : 'Connect This Page'; ?>
                                                        </button>
                                                    <?php echo form_close(); ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } elseif ($is_ig) { ?>
                            <div class="sa-fb-rerequest-banner mbot20" style="background-color:#3b270c !important;border-color:#d97706 !important;">
                                <h5 class="no-margin" style="color:#fef3c7 !important;font-weight:600;">
                                    <i class="fa fa-exclamation-triangle mright5"></i>No Linked Instagram Professional Account Found Yet
                                </h5>
                                <p class="mtop10 small" style="color:#fde68a;">
                                    Meta Graph API only exposes an Instagram account here when:
                                </p>
                                <ol class="small mbot10" style="padding-left:18px;color:#fef3c7;">
                                    <li>Your Instagram account is switched to a <strong>Professional (Business or Creator)</strong> account (in Instagram App: Settings &amp; privacy &rarr; Account type and tools).</li>
                                    <li>It is linked to your <strong>Q4</strong> Facebook Page via <strong>Facebook Page Settings &rarr; Linked Accounts &rarr; Instagram</strong> or <strong>Meta Business Suite &rarr; Settings &rarr; Accounts &rarr; Instagram accounts</strong>.</li>
                                    <li>Both the Facebook Page and the Instagram account are ticked inside the Meta authorization popup (click <strong>Edit previous settings</strong> above if needed).</li>
                                </ol>
                            </div>

                            <?php if (!empty($fb_pages) && is_array($fb_pages)) { ?>
                                <h5 style="color:#f8fafc;font-weight:600;" class="mtop15 mbot10">
                                    <i class="fa fa-facebook-square text-primary mright5"></i>Check Discovered Facebook Pages for a Linked Instagram Account
                                </h5>
                                <div class="table-responsive sa-table-scroll mbot20">
                                    <table class="table table-bordered sa-fb-pages-table">
                                        <thead>
                                            <tr>
                                                <th>Facebook Page Name</th>
                                                <th>Page ID</th>
                                                <th>Category / Portfolio</th>
                                                <th class="text-right sa-action-col" style="width:230px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($fb_pages as $fb_page) { ?>
                                                <tr>
                                                    <td><strong><?php echo html_escape($fb_page['name'] ?? 'Unnamed Page'); ?></strong></td>
                                                    <td><code><?php echo html_escape($fb_page['id'] ?? ''); ?></code></td>
                                                    <td>
                                                        <span class="label label-default sa-category-badge">
                                                            <?php echo html_escape(!empty($fb_page['category']) ? $fb_page['category'] : 'Facebook Page'); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-right sa-action-col" style="width:230px;">
                                                        <?php echo form_open(admin_url('social_analytics/sa_oauth/connect_by_identifier'), ['style' => 'display:inline;']); ?>
                                                            <input type="hidden" name="workspace_id" value="<?php echo (int)$workspace_id; ?>">
                                                            <input type="hidden" name="platform" value="instagram">
                                                            <input type="hidden" name="page_identifier" value="<?php echo html_escape($fb_page['id'] ?? ''); ?>">
                                                            <input type="hidden" name="encrypted_user_token" value="<?php echo html_escape($encrypted_user_token ?? ''); ?>">
                                                            <input type="hidden" name="replace_existing" class="sa-replace-existing-input" value="1">
                                                            <button type="submit" class="btn btn-info btn-sm">
                                                                <i class="fa fa-instagram mright5"></i>Check &amp; Connect Linked IG
                                                            </button>
                                                        <?php echo form_close(); ?>
                                                    </td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="alert alert-warning">
                                <i class="fa fa-exclamation-triangle mright5"></i>
                                <strong>No Facebook Pages were returned for your account.</strong>
                                Click <strong>Re-open Facebook Page Selection (Include Business Portfolio Pages)</strong> above, click <strong>"Edit previous settings"</strong>, and select your Business Portfolio and Q4I Limited Page.
                            </div>
                        <?php } ?>

                        <div class="sa-fb-direct-card">
                            <h5 class="no-margin" style="color:#ffffff !important;font-weight:600;">
                                <i class="fa fa-link mright5"></i><?php echo $is_ig ? 'Direct Connect Instagram by Facebook Page ID, Page URL, or IG Account ID' : 'Direct Connect by Page ID or Facebook Page URL'; ?>
                            </h5>
                            <p class="mtop5 small" style="color:#cbd5e1;">
                                <?php if ($is_ig) { ?>
                                    Enter your <strong>Q4 Facebook Page ID</strong> (e.g. <code>746885385167446</code>), Facebook Page URL, or numeric <strong>Instagram Business Account ID</strong> to look up and connect the linked Instagram Business account.
                                <?php } else { ?>
                                    Know your <strong>Q4I Limited</strong> Page URL or numeric Page ID? Paste it below to look it up and connect it immediately using your active Facebook authorization.
                                <?php } ?>
                            </p>
                            <?php echo form_open(admin_url('social_analytics/sa_oauth/connect_by_identifier')); ?>
                                <input type="hidden" name="workspace_id" value="<?php echo (int)$workspace_id; ?>">
                                <input type="hidden" name="platform" value="<?php echo html_escape($cur_platform); ?>">
                                <input type="hidden" name="encrypted_user_token" value="<?php echo html_escape($encrypted_user_token ?? ''); ?>">
                                <input type="hidden" name="replace_existing" class="sa-replace-existing-input" value="1">
                                <div class="input-group mtop10">
                                    <input type="text" name="page_identifier" class="form-control" required placeholder="<?php echo $is_ig ? 'e.g. 746885385167446 or https://www.facebook.com/q4ilimited' : 'e.g. https://www.facebook.com/q4ilimited or 123456789012345'; ?>">
                                    <span class="input-group-btn">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fa fa-plug mright5"></i>Connect by ID / URL
                                        </button>
                                    </span>
                                </div>
                            <?php echo form_close(); ?>
                        </div>

                        <div class="sa-fb-rerequest-banner mtop20 no-margin">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5 class="no-margin" style="color:#ffffff !important;font-weight:600;">
                                        <i class="fa fa-question-circle mright5"></i><?php echo $is_ig ? "Don't see your Q4 Instagram account listed?" : "Don't see your Q4 Page listed?"; ?>
                                    </h5>
                                    <p class="mtop5 no-margin small" style="color:#e2e8f0;">
                                        Click <strong><?php echo $is_ig ? 'Re-open Instagram &amp; Page Selection' : 'Re-open Facebook Page Selection'; ?></strong>. Inside the Meta popup, click
                                        <strong>"Edit previous settings"</strong> (or <strong>"Edit access"</strong>), choose your Business Portfolio, tick
                                        <strong>Q4 / Q4I Limited</strong><?php echo $is_ig ? ' and its Instagram Business profile' : ''; ?>, and continue.
                                    </p>
                                </div>
                                <div class="col-md-4 text-right" style="padding-top:4px;">
                                    <a href="<?php echo admin_url('social_analytics/oauth_authorize/' . $cur_platform . '?workspace_id=' . (int)$workspace_id . '&rerequest=1'); ?>" class="btn btn-info btn-sm">
                                        <i class="fa fa-refresh mright5"></i><?php echo $is_ig ? 'Re-open Instagram &amp; Page Selection' : 'Re-open Facebook Page Selection'; ?><br><small>(Include Business Portfolio Pages)</small>
                                    </a>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    $(function() {
        $('#sa_replace_existing_toggle').on('change', function() {
            var val = $(this).is(':checked') ? '1' : '0';
            $('.sa-replace-existing-input').val(val);
        });
    });
</script>
</body>
</html>
