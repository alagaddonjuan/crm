<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<link rel="stylesheet" href="<?php echo module_dir_url('social_analytics', 'assets/css/social_analytics.css'); ?>?v=2.2">

<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">

                <!-- Header Bar -->
                <div class="sa-filter-bar" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
                    <div>
                        <h4 class="bold no-margin" style="color:#0f172a;">
                            <i class="fa fa-bullhorn mright5 text-warning"></i>
                            Paid Ad Campaigns Manager &amp; UTM Attribution
                        </h4>
                        <div class="small" style="color:#64748b; margin-top:3px;">
                            Launch, budget, track, and auto-attribute social media ad campaigns directly to Perfex CRM Leads &amp; Revenue.
                        </div>
                    </div>
                    <div class="form-inline" style="display:flex; align-items:center; gap:8px;">
                        <select class="selectpicker" data-width="220px" onchange="window.location.href='<?php echo admin_url('social_analytics/ads'); ?>?workspace_id=' + this.value;">
                            <option value="">All Workspaces</option>
                            <?php if (!empty($workspaces)) {
                                foreach ($workspaces as $ws) { ?>
                                    <option value="<?php echo (int)$ws['id']; ?>" <?php echo ((string)($selected_workspace ?? '') === (string)$ws['id'] ? 'selected' : ''); ?>>
                                        <?php echo html_escape($ws['name']); ?>
                                    </option>
                                <?php }
                            } ?>
                        </select>
                        <a href="<?php echo admin_url('social_analytics/publisher'); ?>" class="btn btn-info btn-sm">
                            <i class="fa fa-magic mright5"></i>Create Poster / Video Creative
                        </a>
                        <a href="<?php echo admin_url('social_analytics/settings?tab=facebook'); ?>" class="btn btn-default btn-sm">
                            <i class="fa fa-cog mright5"></i>Meta Ad Account Settings
                        </a>
                    </div>
                </div>

                <?php if (empty($ad_account_id)) { ?>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle mright5"></i>
                        <strong>Meta Ads Manager Sync Tip:</strong> Campaigns you create here automatically generate UTM attribution links to capture Leads inside Perfex CRM. To also push &amp; pull live Meta Ads spend directly, enter your <strong>Meta Ad Account ID</strong> (e.g. <code>act_123456789</code>) in <a href="<?php echo admin_url('social_analytics/settings?tab=facebook'); ?>">Settings &rarr; Facebook API</a>.
                    </div>
                <?php } ?>

                <!-- KPI Summary Row -->
                <div class="row">
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <div class="sa-kpi-title">Active Ads</div>
                            <div class="sa-kpi-value text-success"><?php echo (int)($kpis['active_campaigns'] ?? 0); ?></div>
                            <div class="sa-kpi-subtext">of <?php echo (int)($kpis['total_campaigns'] ?? 0); ?> campaigns</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <div class="sa-kpi-title">Total Spend</div>
                            <div class="sa-kpi-value">$<?php echo number_format((float)($kpis['total_spend'] ?? 0), 2); ?></div>
                            <div class="sa-kpi-subtext">Tracked budget</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <div class="sa-kpi-title">Impressions</div>
                            <div class="sa-kpi-value text-info"><?php echo number_format((int)($kpis['total_impressions'] ?? 0)); ?></div>
                            <div class="sa-kpi-subtext">Paid reach</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <div class="sa-kpi-title">Link Clicks</div>
                            <div class="sa-kpi-value"><?php echo number_format((int)($kpis['total_clicks'] ?? 0)); ?></div>
                            <div class="sa-kpi-subtext">Avg CTR <?php echo number_format((float)($kpis['avg_ctr'] ?? 0), 2); ?>%</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <div class="sa-kpi-title">CRM Leads</div>
                            <div class="sa-kpi-value text-primary"><?php echo number_format((int)($kpis['total_leads'] ?? 0)); ?></div>
                            <div class="sa-kpi-subtext">UTM attributed</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-xs-6">
                        <div class="sa-kpi-card">
                            <div class="sa-kpi-title">Ad ROAS</div>
                            <div class="sa-kpi-value text-success"><?php echo number_format((float)($kpis['roas'] ?? 0), 2); ?>x</div>
                            <div class="sa-kpi-subtext">Return on ad spend</div>
                        </div>
                    </div>
                </div>

                <!-- Launch Ad Campaign Form -->
                <div class="panel_s sa-surface-panel" style="border-top: 4px solid #f59e0b !important;">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; border-bottom:1px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
                            <h4 class="bold no-margin"><i class="fa fa-plus-circle text-warning mright5"></i>Create &amp; Launch Ad Campaign</h4>
                            <div class="form-inline" style="display:flex; gap:6px; align-items:center;">
                                <input type="text" id="sa_ad_ai_niche" class="form-control input-sm" placeholder="Enter Niche (e.g., Real Estate)">
                                <button type="button" class="btn btn-info btn-sm" onclick="saAutofillAdCreative();">
                                    <i class="fa fa-magic mright5"></i>AI Fill Ad Copy From Niche
                                </button>
                            </div>
                        </div>

                        <?php echo form_open(admin_url('social_analytics/save_ad_campaign')); ?>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="sa_ad_name" class="control-label">Campaign Name <span class="text-danger">*</span></label>
                                        <input type="text" name="campaign_name" id="sa_ad_name" class="form-control" required placeholder="e.g., Q4 Lead Magnet Promo">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="sa_ad_account" class="control-label">Connected Ad Channel</label>
                                        <select name="account_id" id="sa_ad_account" class="selectpicker" data-width="100%">
                                            <option value="0">General / Multi-Channel Campaign</option>
                                            <?php if (!empty($accounts)) {
                                                foreach ($accounts as $acc) { ?>
                                                    <option value="<?php echo (int)$acc['id']; ?>">
                                                        <?php echo ucfirst(html_escape($acc['platform'])) . ' — ' . html_escape($acc['account_name']); ?>
                                                    </option>
                                                <?php }
                                            } ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="sa_ad_objective" class="control-label">Objective</label>
                                        <select name="objective" id="sa_ad_objective" class="selectpicker" data-width="100%">
                                            <option value="LEADS">Lead Generation</option>
                                            <option value="TRAFFIC">Website Traffic</option>
                                            <option value="SALES">Conversions / Sales</option>
                                            <option value="ENGAGEMENT">Post Engagement</option>
                                            <option value="AWARENESS">Brand Awareness</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="sa_ad_daily_budget" class="control-label">Daily Budget ($)</label>
                                        <input type="number" step="0.01" min="1" name="daily_budget" id="sa_ad_daily_budget" class="form-control" value="25.00">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="sa_ad_niche" class="control-label">Niche / Vertical</label>
                                        <input type="text" name="niche" id="sa_ad_niche" class="form-control" placeholder="e.g., Tech & SaaS">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="sa_ad_headline" class="control-label">Ad Headline</label>
                                        <input type="text" name="ad_headline" id="sa_ad_headline" class="form-control" placeholder="Short, punchy benefit-driven headline">
                                    </div>
                                    <div class="form-group">
                                        <label for="sa_ad_audience" class="control-label">Target Audience &amp; Locations</label>
                                        <input type="text" name="target_audience" id="sa_ad_audience" class="form-control" placeholder="Ages 25-54, Business Owners, US/UK/NG/CA">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="sa_ad_primary_text" class="control-label">Primary Ad Copy</label>
                                        <textarea name="ad_primary_text" id="sa_ad_primary_text" rows="4" class="form-control" placeholder="Compelling offer copy that drives clicks or instant lead forms..."></textarea>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="sa_ad_dest_url" class="control-label">Destination Landing URL <small class="text-muted">(Auto-tagged with UTMs)</small></label>
                                        <input type="url" name="destination_url" id="sa_ad_dest_url" class="form-control" placeholder="https://yourdomain.com/offer">
                                    </div>
                                    <div class="row">
                                        <div class="col-md-7">
                                            <div class="form-group">
                                                <label for="sa_ad_media_url" class="control-label">Ad Creative URL</label>
                                                <input type="url" name="media_url" id="sa_ad_media_url" class="form-control" placeholder="Paste poster/video URL from Studio">
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label for="sa_ad_cta" class="control-label">CTA Button</label>
                                                <select name="ad_cta" id="sa_ad_cta" class="form-control">
                                                    <option value="LEARN_MORE">Learn More</option>
                                                    <option value="SIGN_UP">Sign Up</option>
                                                    <option value="SHOP_NOW">Shop Now</option>
                                                    <option value="BOOK_NOW">Book Now</option>
                                                    <option value="CONTACT_US">Contact Us</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fa fa-rocket mright5"></i>Launch Ad Campaign &amp; Generate UTM Link
                                </button>
                            </div>
                        <?php echo form_close(); ?>
                    </div>
                </div>

                <!-- Campaigns Table -->
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">
                        <h4 class="bold no-margin mbot15"><i class="fa fa-list mright5 text-info"></i>Active &amp; Historical Ad Campaigns</h4>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Campaign</th>
                                        <th>Channel</th>
                                        <th>Objective</th>
                                        <th>Daily Budget</th>
                                        <th>Spend</th>
                                        <th>Impressions</th>
                                        <th>Clicks</th>
                                        <th>CRM Leads</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($campaigns)) {
                                        foreach ($campaigns as $c) {
                                            $is_active = ($c['status'] === 'active');
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo html_escape($c['campaign_name']); ?></strong>
                                                <?php if (!empty($c['niche'])) { ?>
                                                    <div class="small text-muted">Niche: <?php echo html_escape($c['niche']); ?></div>
                                                <?php } ?>
                                                <?php if (!empty($c['destination_url'])) { ?>
                                                    <div class="small text-muted" style="max-width:260px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                                        <i class="fa fa-link mright5"></i><?php echo html_escape($c['destination_url']); ?>
                                                    </div>
                                                <?php } ?>
                                            </td>
                                            <td><?php echo function_exists('sa_platform_badge') ? sa_platform_badge($c['platform']) : ucfirst(html_escape($c['platform'])); ?></td>
                                            <td><span class="label label-info"><?php echo html_escape($c['objective']); ?></span></td>
                                            <td>$<?php echo number_format((float)$c['daily_budget'], 2); ?>/day</td>
                                            <td>$<?php echo number_format((float)$c['spend'], 2); ?></td>
                                            <td><?php echo number_format((int)$c['impressions']); ?></td>
                                            <td><?php echo number_format((int)$c['clicks']); ?></td>
                                            <td><strong><?php echo (int)$c['leads_count']; ?></strong></td>
                                            <td>
                                                <span class="label <?php echo $is_active ? 'label-success' : 'label-default'; ?>">
                                                    <?php echo strtoupper(html_escape($c['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <a href="<?php echo admin_url('social_analytics/ad_status/' . (int)$c['id'] . '/' . ($is_active ? 'paused' : 'active')); ?>" class="btn btn-default btn-xs" title="<?php echo $is_active ? 'Pause' : 'Resume'; ?>">
                                                        <i class="fa <?php echo $is_active ? 'fa-pause' : 'fa-play'; ?>"></i>
                                                    </a>
                                                    <a href="<?php echo admin_url('social_analytics/sync_ad/' . (int)$c['id']); ?>" class="btn btn-info btn-xs" title="Sync Metrics & Leads">
                                                        <i class="fa fa-refresh"></i>
                                                    </a>
                                                    <a href="<?php echo admin_url('social_analytics/delete_ad/' . (int)$c['id']); ?>" class="btn btn-danger btn-xs _delete" onclick="return confirm('Delete this ad campaign?');" title="Delete">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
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

<?php init_tail(); ?>
<script>
function saAutofillAdCreative() {
    var niche = $.trim($('#sa_ad_ai_niche').val() || $('#sa_ad_niche').val() || 'Business & Growth');
    var payload = {
        niche: niche,
        topic: $.trim($('#sa_ad_name').val()) || ('Limited ' + niche + ' Offer'),
        goal: 'lead_generation',
        tone: 'urgent_offer',
        brand_name: 'Q4 International'
    };
    <?php if ($this->security->get_csrf_token_name()) { ?>
    payload['<?php echo $this->security->get_csrf_token_name(); ?>'] = '<?php echo $this->security->get_csrf_hash(); ?>';
    <?php } ?>

    $.post('<?php echo admin_url('social_analytics/generate_content_ajax'); ?>', payload, function(res) {
        if (typeof res === 'string') {
            try { res = JSON.parse(res); } catch (e) {}
        }
        if (res && res.success && res.bundle && res.bundle.ad_copy) {
            var ad = res.bundle.ad_copy;
            $('#sa_ad_niche').val(niche);
            $('#sa_ad_headline').val(ad.headline || '');
            $('#sa_ad_primary_text').val(ad.primary_text || '');
            if ($('#sa_ad_name').val() === '') {
                $('#sa_ad_name').val(niche + ' Lead Campaign');
            }
            if (ad.cta_type && $('#sa_ad_cta option[value="' + ad.cta_type + '"]').length) {
                $('#sa_ad_cta').val(ad.cta_type);
            }
            alert_float('success', 'Generated high-converting ad copy for ' + niche + '!');
        } else {
            alert_float('warning', 'Could not generate ad copy right now.');
        }
    });
}
</script>
</body>
</html>

