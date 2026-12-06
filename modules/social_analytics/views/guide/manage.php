<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<link rel="stylesheet" href="<?php echo module_dir_url('social_analytics', 'assets/css/social_analytics.css'); ?>?v=2.2">

<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">

                <!-- Hero Banner -->
                <div class="sa-filter-bar" style="border-left:4px solid #6366f1; padding:20px 24px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:14px;">
                        <div>
                            <h3 class="bold no-margin" style="color:#0f172a;">
                                <i class="fa fa-graduation-cap mright5" style="color:#6366f1;"></i>
                                Complete User Guide: How to Use Social Analytics &amp; Growth Suite
                            </h3>
                            <p class="no-margin mtop5" style="color:#475569; font-size:14px;">
                                Step-by-step walkthrough for new team members — from connecting accounts to generating AI niche content, auto-posting, running ads, and reading ROI analytics.
                            </p>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="<?php echo admin_url('social_analytics/accounts'); ?>" class="btn btn-primary btn-sm"><i class="fa fa-plug mright5"></i>Connect Accounts</a>
                            <a href="<?php echo admin_url('social_analytics/publisher'); ?>" class="btn btn-info btn-sm"><i class="fa fa-magic mright5"></i>Open Content Studio</a>
                            <a href="<?php echo admin_url('social_analytics/ads'); ?>" class="btn btn-warning btn-sm"><i class="fa fa-bullhorn mright5"></i>Run Ads</a>
                        </div>
                    </div>
                </div>

                <!-- Live Quick-Start Setup Checklist -->
                <div class="panel_s sa-surface-panel">
                    <div class="panel-body">
                        <h4 class="bold no-margin mbot15"><i class="fa fa-check-square-o text-success mright5"></i>Your Live Onboarding Checklist</h4>
                        <div class="row">
                            <div class="col-md-3 col-sm-6">
                                <div class="sa-kpi-card" style="margin-bottom:10px; border-left:4px solid <?php echo $workspaces_count > 0 ? '#10b981' : '#f59e0b'; ?>;">
                                    <div class="sa-kpi-title">Step 1 &middot; Workspaces</div>
                                    <div class="sa-kpi-value" style="font-size:20px;"><?php echo $workspaces_count > 0 ? 'Ready (' . (int)$workspaces_count . ')' : 'Not Set'; ?></div>
                                    <p class="small text-muted mbot5">Group social channels under a brand or CRM Client.</p>
                                    <a href="<?php echo admin_url('social_analytics/workspaces'); ?>" class="btn btn-xs btn-default">Manage Workspaces &rarr;</a>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="sa-kpi-card" style="margin-bottom:10px; border-left:4px solid <?php echo $accounts_count > 0 ? '#10b981' : '#f59e0b'; ?>;">
                                    <div class="sa-kpi-title">Step 2 &middot; Social Accounts</div>
                                    <div class="sa-kpi-value" style="font-size:20px;"><?php echo (int)$accounts_count; ?> Connected</div>
                                    <p class="small text-muted mbot5">Link Facebook, Instagram, Threads, LinkedIn, X, TikTok &amp; YouTube.</p>
                                    <a href="<?php echo admin_url('social_analytics/accounts'); ?>" class="btn btn-xs btn-default">Connect Channels &rarr;</a>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="sa-kpi-card" style="margin-bottom:10px; border-left:4px solid <?php echo $posts_count > 0 ? '#10b981' : '#0ea5e9'; ?>;">
                                    <div class="sa-kpi-title">Step 3 &middot; Content &amp; Auto-Post</div>
                                    <div class="sa-kpi-value" style="font-size:20px;"><?php echo (int)$posts_count; ?> Queued/Sent</div>
                                    <p class="small text-muted mbot5">Generate write-ups, posters, videos &amp; schedule posts.</p>
                                    <a href="<?php echo admin_url('social_analytics/publisher'); ?>" class="btn btn-xs btn-default">Open Studio &rarr;</a>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="sa-kpi-card" style="margin-bottom:10px; border-left:4px solid <?php echo $ads_count > 0 ? '#10b981' : '#f59e0b'; ?>;">
                                    <div class="sa-kpi-title">Step 4 &middot; Paid Ad Campaigns</div>
                                    <div class="sa-kpi-value" style="font-size:20px;"><?php echo (int)$ads_count; ?> Campaigns</div>
                                    <p class="small text-muted mbot5">Launch ads &amp; track UTM CRM leads and ROAS.</p>
                                    <a href="<?php echo admin_url('social_analytics/ads'); ?>" class="btn btn-xs btn-default">Open Ad Manager &rarr;</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Step-by-Step Guide Sections -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel_s sa-surface-panel">
                            <div class="panel-body">
                                <h4 class="bold text-primary no-margin mbot10">1. Organizing Brands with Workspaces</h4>
                                <p>Every social media project starts inside a <strong>Workspace</strong> (e.g., <em>Q4 Brands</em>). Workspaces keep analytics, posts, and client reporting cleanly separated:</p>
                                <ol style="padding-left:18px; line-height:1.7;">
                                    <li>Open <strong>Social Analytics &rarr; Workspaces Management</strong>.</li>
                                    <li>Click <strong>+ New Workspace</strong>, name your brand/project, and optionally link a <strong>Perfex CRM Client</strong>.</li>
                                    <li>Linking a CRM Client automatically unlocks lead attribution, paid invoice revenue tracking, and the Client Portal dashboard.</li>
                                </ol>

                                <hr />
                                <h4 class="bold text-primary no-margin mbot10">2. Connecting Social Media Accounts</h4>
                                <p>You can connect <strong>Facebook Pages</strong>, <strong>Instagram Business</strong>, <strong>Threads</strong>, <strong>X (Twitter)</strong>, <strong>LinkedIn</strong>, <strong>TikTok</strong>, and <strong>YouTube</strong>:</p>
                                <ol style="padding-left:18px; line-height:1.7;">
                                    <li>First save your developer App IDs/Secrets once in <strong>Social Analytics &rarr; Settings</strong> (each tab has a step-by-step setup guide and copyable Redirect URI).</li>
                                    <li>Open <strong>Social Analytics &rarr; Social Accounts</strong> and click <strong>+ Connect Social Account</strong>.</li>
                                    <li>Pick your Workspace and click the <strong>1-Click OAuth Connect</strong> button (recommended), or paste credentials manually.</li>
                                    <li>Click the blue <span class="label label-info"><i class="fa fa-refresh"></i> Sync</span> button anytime to pull fresh followers, posts, impressions, and engagements.</li>
                                </ol>

                                <hr />
                                <h4 class="bold text-primary no-margin mbot10">3. Reading Analytics &amp; Smart Recommendations</h4>
                                <ul style="padding-left:18px; line-height:1.7;">
                                    <li><strong>Overview Analytics:</strong> Shows combined reach, engagements, CRM Attributed Leads, Invoiced Revenue, Platform Breakdown cards, and Account Comparison Matrix across all connected networks.</li>
                                    <li><strong>Platform Pages (Facebook, Instagram, Threads, X, LinkedIn, TikTok, YouTube):</strong> Deep-dive KPIs, trend charts, audience demographics, and per-post metrics.</li>
                                    <li><strong>Smart Analytics Recommendations:</strong> Every dashboard analyzes your engagement rate, top post type, and top performing channel to suggest what to publish next — click <strong>Create Recommended Post</strong> to pre-fill the Composer in one click!</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="panel_s sa-surface-panel">
                            <div class="panel-body">
                                <h4 class="bold" style="color:#0ea5e9; margin-top:0; margin-bottom:10px;">4. AI Niche Content, Image Poster &amp; Video Studio</h4>
                                <p>Go to <strong>Social Analytics &rarr; Create &amp; Auto-Post</strong> to generate complete promotional campaigns for <strong>any niche</strong>:</p>
                                <ol style="padding-left:18px; line-height:1.7;">
                                    <li>Choose an industry preset or pick <strong>+ Type Any Custom Niche</strong> (e.g., <em>Solar Energy</em>, <em>Real Estate</em>, <em>FinTech</em>).</li>
                                    <li>Enter your promotional offer/topic, campaign goal, tone, brand name, and CTA link, then click <strong>Auto-Generate Write-Ups, Promo Poster &amp; Video</strong>.</li>
                                    <li><strong>Tab 1 (Write-Ups &amp; Ad Copy):</strong> Copy or send either the long post or short Threads/X hook straight into the Post Composer.</li>
                                    <li><strong>Tab 2 (1080&times;1080 Poster Maker):</strong> Customize colors and text live, click <strong>Download HD PNG</strong> or <strong>Attach Poster to Post Composer</strong> (automatically hosts it on your server and sets the media URL for Instagram/Facebook!).</li>
                                    <li><strong>Tab 3 (Animated Video / Reel Maker):</strong> Preview the 4-scene animated promotional video, export as a downloadable <code>.webm</code> video, or click <strong>Render &amp; Attach Video to Post</strong>.</li>
                                    <li><em>Bonus:</em> Want GPT-4o or Gemini AI copywriting? Paste an optional OpenAI or Gemini API key inside <strong>Settings &rarr; General Settings</strong>!</li>
                                </ol>

                                <hr />
                                <h4 class="bold" style="color:#6366f1; margin-top:0; margin-bottom:10px;">5. Scheduling &amp; Automated Auto-Poster</h4>
                                <ul style="padding-left:18px; line-height:1.7;">
                                    <li><strong>Publish Immediately:</strong> Sends live posts directly to connected Facebook, Instagram, Threads, X, and LinkedIn accounts.</li>
                                    <li><strong>Schedule Date &amp; Time / Auto-Poster Queue:</strong> Pick a custom time OR choose <strong>Add to Auto-Poster Queue</strong> to automatically slot posts at peak hours (e.g., <code>09:00, 14:00, 18:00</code>).</li>
                                    <li><strong>Evergreen Recycling:</strong> Turn on <em>Enable Automated Cron Auto-Posting</em> on the right panel of <strong>Create &amp; Auto-Post</strong> so Perfex Cron automatically publishes queued content and recycles top performers when your queue empties.</li>
                                </ul>

                                <hr />
                                <h4 class="bold text-warning no-margin mbot10">6. Running Paid Ads &amp; Troubleshooting</h4>
                                <ul style="padding-left:18px; line-height:1.7;">
                                    <li><strong>Ad Campaigns Manager:</strong> Click <strong>Ad Campaigns Manager</strong> in the sidebar to create paid campaigns, auto-generate ad copy from any niche, attach posters/videos, build UTM-tracked landing links for CRM lead attribution, and optionally sync live with your Meta Ad Account ID.</li>
                                    <li><strong>Instagram Media Requirement:</strong> Instagram API requires a public Image or Video URL on every post — always attach a poster from Studio or enter an image URL before publishing to Instagram.</li>
                                    <li><strong>Zero Data After Connect?</strong> Click the Sync icon on the Social Accounts page, or verify your App permissions inside Settings for Threads/X insights scopes.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>
</body>
</html>

