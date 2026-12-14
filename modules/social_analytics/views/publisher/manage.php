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
                            <i class="fa fa-paper-plane mright5" style="color:#6366f1;"></i>
                            AI Content Studio, Post Creator &amp; Auto-Poster
                        </h4>
                        <div class="small" style="color:#64748b; margin-top:3px;">
                            Auto-generate promotional write-ups, 1080&times;1080 HD image posters &amp; animated promotional videos for any niche, or schedule auto-posting.
                        </div>
                    </div>
                    <div class="form-inline" style="display:flex; align-items:center; gap:8px;">
                        <label class="small mright5" style="color:#334155;">Workspace:</label>
                        <select class="selectpicker" data-width="220px" onchange="window.location.href='<?php echo admin_url('social_analytics/publisher'); ?>?workspace_id=' + this.value;">
                            <option value="">All Workspaces</option>
                            <?php if (!empty($workspaces)) {
                                foreach ($workspaces as $ws) { ?>
                                    <option value="<?php echo (int)$ws['id']; ?>" <?php echo ((string)($selected_workspace ?? '') === (string)$ws['id'] ? 'selected' : ''); ?>>
                                        <?php echo html_escape($ws['name']); ?>
                                    </option>
                                <?php }
                            } ?>
                        </select>
                        <a href="<?php echo admin_url('social_analytics/ads'); ?>" class="btn btn-warning btn-sm">
                            <i class="fa fa-bullhorn mright5"></i>Run Ads
                        </a>
                        <a href="<?php echo admin_url('social_analytics/guide'); ?>" class="btn btn-default btn-sm">
                            <i class="fa fa-question-circle mright5"></i>How to Use
                        </a>
                        <a href="<?php echo admin_url('social_analytics/overview'); ?>" class="btn btn-default btn-sm">
                            <i class="fa fa-line-chart mright5"></i>Overview
                        </a>
                    </div>
                </div>

                <!-- AI NICHE CONTENT, PROMOTIONAL IMAGE & VIDEO STUDIO -->
                <div class="panel_s sa-surface-panel mbot20" style="border-top: 4px solid #0ea5e9 !important;">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; border-bottom:1px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
                            <div>
                                <h4 class="bold no-margin">
                                    <i class="fa fa-magic mright5" style="color:#0ea5e9;"></i>
                                    AI Niche Promotional Content, Image &amp; Video Studio
                                </h4>
                                <p class="small text-muted no-margin mtop5">
                                    Pick any industry or type a custom niche to instantly generate promotional copy, a downloadable 1080&times;1080 poster image, and a 4-scene animated promotional video reel.
                                </p>
                            </div>
                            <span class="label label-info" id="sa_studio_provider_badge">Ready &middot; Smart Niche Engine</span>
                        </div>

                        <div class="row">
                            <div class="col-md-3 col-sm-6">
                                <div class="form-group">
                                    <label for="sa_niche_preset" class="control-label">Niche / Industry</label>
                                    <select id="sa_niche_preset" class="form-control" onchange="if(this.value==='__custom__'){$('#sa_custom_niche_wrap').removeClass('hide');}else{$('#sa_custom_niche_wrap').addClass('hide');}">
                                        <option value="Tech & SaaS">Tech &amp; SaaS Automation</option>
                                        <option value="Real Estate & Property Investment">Real Estate &amp; Property</option>
                                        <option value="Ecommerce & Retail">E-Commerce &amp; Retail</option>
                                        <option value="Finance & Business Consulting">Finance &amp; Consulting</option>
                                        <option value="Health & Fitness Wellness">Health &amp; Wellness</option>
                                        <option value="Education & Online Coaching">Education &amp; Coaching</option>
                                        <option value="Logistics & B2B Supply Chain">Logistics &amp; B2B Services</option>
                                        <option value="__custom__">+ Type Any Custom Niche...</option>
                                    </select>
                                </div>
                                <div class="form-group hide" id="sa_custom_niche_wrap">
                                    <input type="text" id="sa_custom_niche" class="form-control" placeholder="e.g., Solar Energy, Luxury Fashion, Dental Clinic">
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="form-group">
                                    <label for="sa_niche_topic" class="control-label">Promo Topic / Product / Offer</label>
                                    <input type="text" id="sa_niche_topic" class="form-control" placeholder="e.g., 30% Launch Discount or Free Audit">
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4">
                                <div class="form-group">
                                    <label for="sa_niche_goal" class="control-label">Campaign Goal</label>
                                    <select id="sa_niche_goal" class="form-control">
                                        <option value="lead_generation">Lead Generation</option>
                                        <option value="product_promo">Product Promotion</option>
                                        <option value="brand_awareness">Brand Awareness</option>
                                        <option value="engagement">Viral Engagement</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4">
                                <div class="form-group">
                                    <label for="sa_niche_tone" class="control-label">Tone</label>
                                    <select id="sa_niche_tone" class="form-control">
                                        <option value="professional">Executive / Pro</option>
                                        <option value="viral">Bold / Scroll-Stop</option>
                                        <option value="urgent_offer">Urgent Promo</option>
                                        <option value="storytelling">Storytelling</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4">
                                <div class="form-group">
                                    <label for="sa_niche_brand" class="control-label">Brand &amp; CTA URL</label>
                                    <input type="text" id="sa_niche_brand" class="form-control mbot5" value="Q4 International" placeholder="Brand Name">
                                    <input type="url" id="sa_niche_cta_url" class="form-control" placeholder="https://your-offer-link.com">
                                </div>
                            </div>
                        </div>

                        <div class="mbot15">
                            <button type="button" id="sa_generate_studio_btn" class="btn btn-primary" style="background:#0ea5e9; border-color:#0ea5e9;" onclick="saGenerateNicheStudio();">
                                <i class="fa fa-bolt mright5"></i>Auto-Generate Write-Ups, Promo Poster &amp; Video
                            </button>
                            <span class="small text-muted mleft10">Generates social copy, ad copy, a 1080&times;1080 poster image, and a 4-scene animated promotional video you can download or attach directly.</span>
                        </div>

                        <!-- Studio Tabs -->
                        <ul class="nav nav-tabs" role="tablist">
                            <li role="presentation" class="active"><a href="#studio_tab_copy" role="tab" data-toggle="tab"><i class="fa fa-file-text-o mright5"></i>1. Write-Ups &amp; Ad Copy</a></li>
                            <li role="presentation"><a href="#studio_tab_image" role="tab" data-toggle="tab"><i class="fa fa-picture-o mright5"></i>2. HD Image Poster Maker (1080&times;1080)</a></li>
                            <li role="presentation"><a href="#studio_tab_video" role="tab" data-toggle="tab"><i class="fa fa-film mright5"></i>3. Quick Slide Video Maker</a></li>
                            <li role="presentation"><a href="#studio_tab_ai_video" role="tab" data-toggle="tab"><i class="fa fa-video-camera mright5" style="color:#6366f1;"></i>4. AI Cinematic Video (Gemini Omni)</a></li>
                        </ul>

                        <div class="tab-content" style="padding-top:15px;">
                            <!-- Tab 1: Write-ups -->
                            <div role="tabpanel" class="tab-pane active" id="studio_tab_copy">
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="control-label">Full Promotional Post (Facebook / Instagram / LinkedIn)</label>
                                        <textarea id="sa_out_long_caption" class="form-control" rows="6" placeholder="Click Auto-Generate above to produce your tailored promotional post..."></textarea>
                                        <button type="button" class="btn btn-success btn-xs mtop5" onclick="saSendToComposer($('#sa_out_long_caption').val(), 'post');">
                                            <i class="fa fa-arrow-down mright5"></i>Use Long Copy in Post Composer
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="control-label">Short Hook Post (X / Threads &le; 275 chars)</label>
                                        <textarea id="sa_out_short_caption" class="form-control mbot10" rows="3" placeholder="Short high-impact hook appears here..."></textarea>
                                        <button type="button" class="btn btn-info btn-xs mbot10" onclick="saSendToComposer($('#sa_out_short_caption').val(), 'post');">
                                            <i class="fa fa-arrow-down mright5"></i>Use Short Hook in Post Composer
                                        </button>
                                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px;">
                                            <strong class="small" style="color:#0f172a;">Paid Ad Copy Preview:</strong>
                                            <div id="sa_out_ad_preview" class="small text-muted mtop5">Headline &amp; ad primary text will appear here after generation.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab 2: 1080x1080 Image Poster Maker -->
                            <div role="tabpanel" class="tab-pane" id="studio_tab_image">
                                <div class="row">
                                    <div class="col-md-5 text-center">
                                        <canvas id="sa_poster_canvas" width="1080" height="1080" style="width:100%; max-width:360px; height:auto; border-radius:8px; border:1px solid #cbd5e1; box-shadow:0 4px 12px rgba(15,23,42,0.12);"></canvas>
                                    </div>
                                    <div class="col-md-7">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="small">Color Theme</label>
                                                    <select id="sa_poster_palette" class="form-control" onchange="saDrawPosterCanvas();">
                                                        <option value="indigo">Midnight Indigo</option>
                                                        <option value="emerald">Emerald Growth</option>
                                                        <option value="sunset">Sunset Viral</option>
                                                        <option value="gold">Executive Gold</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="small">Top Badge</label>
                                                    <input type="text" id="sa_poster_badge" class="form-control" value="FEATURED PROMOTION" oninput="saDrawPosterCanvas();">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label class="small">Poster Headline</label>
                                            <input type="text" id="sa_poster_headline" class="form-control" value="Scale Your Business Faster This Quarter" oninput="saDrawPosterCanvas();">
                                        </div>
                                        <div class="form-group">
                                            <label class="small">Subheadline &amp; Call-To-Action Button</label>
                                            <div class="row">
                                                <div class="col-md-7">
                                                    <input type="text" id="sa_poster_sub" class="form-control" value="Proven strategy, consistent growth &amp; measurable CRM ROI." oninput="saDrawPosterCanvas();">
                                                </div>
                                                <div class="col-md-5">
                                                    <input type="text" id="sa_poster_cta" class="form-control" value="GET STARTED TODAY" oninput="saDrawPosterCanvas();">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-default btn-sm" onclick="saDownloadPosterPNG();">
                                                <i class="fa fa-download mright5"></i>Download HD PNG (1080&times;1080)
                                            </button>
                                            <button type="button" id="sa_attach_poster_btn" class="btn btn-primary btn-sm" onclick="saAttachCanvasImageToPost();">
                                                <i class="fa fa-paperclip mright5"></i>Attach Poster to Post Composer
                                            </button>
                                        </div>
                                        <div id="sa_poster_upload_status" class="small text-muted mtop10"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab 3: Animated Promo Video / Reel Maker -->
                            <div role="tabpanel" class="tab-pane" id="studio_tab_video">
                                <div class="row">
                                    <div class="col-md-5 text-center">
                                        <canvas id="sa_video_canvas" width="720" height="720" style="width:100%; max-width:340px; height:auto; border-radius:8px; border:1px solid #cbd5e1; background:#0f172a; box-shadow:0 4px 12px rgba(15,23,42,0.18);"></canvas>
                                    </div>
                                    <div class="col-md-7">
                                        <h5 class="bold no-margin mbot10">4-Scene Animated Promo Video / Reel (12 sec)</h5>
                                        <p class="small text-muted">
                                            Preview your animated multi-scene promotional video right in the browser, export as a downloadable <code>.webm</code> video file, or upload &amp; attach directly to your Social Post.
                                        </p>
                                        <div id="sa_video_scenes_list" class="mbot15" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px; max-height:175px; overflow:auto;">
                                            <div class="small text-muted">Click <strong>Auto-Generate Write-Ups, Promo Poster &amp; Video</strong> above or preview the default storyboard below.</div>
                                        </div>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-info btn-sm" onclick="saPreviewPromoVideo();">
                                                <i class="fa fa-play mright5"></i>Play / Preview Video
                                            </button>
                                            <button type="button" id="sa_export_video_btn" class="btn btn-default btn-sm" onclick="saRecordPromoVideo(false);">
                                                <i class="fa fa-download mright5"></i>Export &amp; Download Video (.webm)
                                            </button>
                                            <button type="button" id="sa_attach_video_btn" class="btn btn-primary btn-sm" onclick="saRecordPromoVideo(true);">
                                                <i class="fa fa-paperclip mright5"></i>Render &amp; Attach Video to Post
                                            </button>
                                        </div>
                                        <div id="sa_video_export_status" class="small text-muted mtop10"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab 4: Real AI Cinematic Video Studio (Gemini Omni 1.2 Flash) -->
                            <div role="tabpanel" class="tab-pane" id="studio_tab_ai_video">
                                <div class="row">
                                    <div class="col-md-5">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="small">Aspect Ratio</label>
                                                    <select id="sa_ai_vid_aspect" class="form-control">
                                                        <option value="9:16" selected>9:16 Vertical (Reels / TikTok / Story)</option>
                                                        <option value="16:9">16:9 Widescreen (LinkedIn / FB / YT)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label class="small">Duration</label>
                                                    <select id="sa_ai_vid_duration" class="form-control">
                                                        <option value="5">5 sec</option>
                                                        <option value="8" selected>8 sec</option>
                                                        <option value="10">10 sec</option>
                                                        <option value="15">15 sec</option>
                                                        <option value="20">20 sec (AI Extend)</option>
                                                        <option value="25">25 sec (AI Extend)</option>
                                                        <option value="30">30 sec (3-Turn AI Extend)</option>
                                                        <option value="45">45 sec (2-Scene Stitch*)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label class="small">Quality</label>
                                                    <select id="sa_ai_vid_resolution" class="form-control">
                                                        <option value="720p" selected>720p</option>
                                                        <option value="1080p">1080p</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label class="small">Reference / Starting Frame Image URL <span class="text-muted">(Optional)</span></label>
                                            <div class="input-group">
                                                <input type="url" id="sa_ai_vid_ref_image" class="form-control input-sm" placeholder="Optional product/poster image URL">
                                                <span class="input-group-btn">
                                                    <button type="button" class="btn btn-default btn-sm" onclick="if($('#sa_media_url').val()){$('#sa_ai_vid_ref_image').val($('#sa_media_url').val());alert_float('info','Loaded Composer image reference.');}else{alert_float('warning','Attach a poster/image in Composer first.');}">Use Attached</button>
                                                </span>
                                            </div>
                                        </div>
                                        <div id="sa_ai_vid_player_wrap" class="text-center hide" style="background:#0f172a; border-radius:8px; padding:8px;">
                                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; padding:0 2px;">
                                                <span class="label label-info" id="sa_ai_vid_duration_badge">8s generated</span>
                                                <span class="small" style="color:#cbd5e1;" id="sa_ai_vid_extend_cap_hint">Omni max: 30s continuous</span>
                                            </div>
                                            <video id="sa_ai_vid_preview" controls style="width:100%; max-height:250px; border-radius:6px;"></video>
                                            <div id="sa_ai_vid_extend_box" class="hide" style="background:rgba(255,255,255,0.06); border:1px solid rgba(148,163,184,0.25); border-radius:6px; padding:8px; margin-top:8px; text-align:left;">
                                                <label class="small" style="color:#e2e8f0; margin-bottom:4px; display:block;">Extend This Scene Further (up to 30s)</label>
                                                <input type="text" id="sa_ai_vid_extend_prompt" class="form-control input-sm mbot5" placeholder="What happens next? e.g. Customer pays smoothly &amp; smiles at camera">
                                                <div style="display:flex; gap:6px; align-items:center;">
                                                    <select id="sa_ai_vid_extend_sec" class="form-control input-sm" style="width:110px;">
                                                        <option value="5">+5 sec</option>
                                                        <option value="8">+8 sec</option>
                                                        <option value="10" selected>+10 sec</option>
                                                    </select>
                                                    <button type="button" id="sa_ai_vid_extend_btn" class="btn btn-info btn-sm" style="flex:1;" onclick="saExtendLastAiVideo();">
                                                        <i class="fa fa-plus-circle mright5"></i>Extend Video Scene
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="mtop10">
                                                <button type="button" id="sa_attach_ai_vid_btn" class="btn btn-success btn-sm btn-block" onclick="saAttachGeneratedAiVideo();">
                                                    <i class="fa fa-paperclip mright5"></i>Attach Cinematic AI Video to Post Composer
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-7">
                                        <div class="row">
                                            <div class="col-md-7">
                                                <div class="form-group">
                                                    <label class="small">Describe Your Scene / Offer Idea</label>
                                                    <input type="text" id="sa_ai_vid_idea" class="form-control" placeholder="e.g., Confident business owner receiving instant SMS payment alerts at a modern cafe">
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label class="small">Audio / Music Style Cue</label>
                                                    <input type="text" id="sa_ai_vid_music_mood" class="form-control" value="Upbeat modern commercial groove, crisp ambient sound" placeholder="e.g., energetic Afrobeats synth groove">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:5px;">
                                                <label class="small bold no-margin">Cinematic Prompt <span class="text-muted">(Review/edit before generating)</span></label>
                                                <button type="button" id="sa_ai_director_btn" class="btn btn-default btn-xs" onclick="saBuildDirectorPrompt();">
                                                    <i class="fa fa-magic mright5" style="color:#6366f1;"></i>AI Director: Expand Into Cinematic Shot Prompt
                                                </button>
                                            </div>
                                            <textarea id="sa_ai_vid_prompt" class="form-control" rows="4" placeholder="Click 'AI Director: Expand Into Cinematic Shot Prompt' above or write your full cinematic prompt (camera angle, lighting, motion, audio)..."></textarea>
                                        </div>
                                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                            <button type="button" id="sa_generate_ai_vid_btn" class="btn btn-primary" style="background:#6366f1; border-color:#6366f1;" onclick="saStartAiVideoGeneration();">
                                                <i class="fa fa-film mright5"></i>Generate Real AI Video (Gemini Omni 1.2)
                                            </button>
                                            <span class="small text-muted">Generates MP4 with AI audio. 20s–30s automatically chains Gemini Omni extension turns; *45s combines 2 scenes (requires server FFmpeg).</span>
                                        </div>
                                        <div id="sa_ai_vid_status" class="small mtop10 text-muted"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- LEFT COLUMN: Post Creator & Smart Composer -->
                    <div class="col-md-7">
                        <div class="panel_s sa-surface-panel">
                            <div class="panel-body">
                                <h4 class="bold no-margin mbot15" style="border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                                    <i class="fa fa-pencil-square-o text-info mright5"></i>Create &amp; Publish Social Post
                                </h4>

                                <?php echo form_open(admin_url('social_analytics/save_post'), ['id' => 'sa-publisher-form']); ?>
                                    <input type="hidden" name="workspace_id" value="<?php echo html_escape($selected_workspace ?? ''); ?>">

                                    <!-- Target Connected Social Accounts -->
                                    <div class="form-group">
                                        <label class="control-label">
                                            Select Target Connected Accounts <span class="text-danger">*</span>
                                        </label>
                                        <?php if (!empty($accounts)) { ?>
                                            <div class="sa-account-check-grid">
                                                <?php foreach ($accounts as $acc) {
                                                    $is_checked = ($prefill_platform !== '' && strtolower($acc['platform']) === $prefill_platform)
                                                        || ($prefill_platform === '' && count($accounts) <= 3);
                                                ?>
                                                    <label class="sa-account-check-item">
                                                        <input type="checkbox" name="account_ids[]" value="<?php echo (int)$acc['id']; ?>" <?php echo $is_checked ? 'checked' : ''; ?>>
                                                        <?php echo function_exists('sa_platform_badge') ? sa_platform_badge($acc['platform'], false, 12) : strtoupper(html_escape($acc['platform'])); ?>
                                                        <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                                            <?php echo html_escape($acc['account_name']); ?>
                                                        </span>
                                                    </label>
                                                <?php } ?>
                                            </div>
                                        <?php } else { ?>
                                            <div class="alert alert-warning">
                                                No connected social accounts found. <a href="<?php echo admin_url('social_analytics/accounts'); ?>">Connect a social account first</a>.
                                            </div>
                                        <?php } ?>
                                    </div>

                                    <!-- Analytics-Driven Quick Templates -->
                                    <?php if (!empty($recommendations)) { ?>
                                        <div class="form-group">
                                            <label class="control-label">
                                                <i class="fa fa-magic mright5" style="color:#6366f1;"></i>Smart Templates From Your Analytics
                                            </label>
                                            <div>
                                                <?php foreach ($recommendations as $idx => $rec) { ?>
                                                    <button type="button" class="sa-template-chip"
                                                            data-caption="<?php echo html_escape($rec['suggested_caption'] ?? ''); ?>"
                                                            data-type="<?php echo html_escape($rec['suggested_type'] ?? 'post'); ?>"
                                                            onclick="saApplyTemplate(this);">
                                                        <i class="fa fa-bolt mright5"></i><?php echo html_escape($rec['category'] ?? ('Idea #' . ($idx + 1))); ?>
                                                    </button>
                                                <?php } ?>
                                                <button type="button" class="sa-template-chip" onclick="saAppendHashtags();">
                                                    <i class="fa fa-hashtag mright5"></i>+ Growth Hashtags
                                                </button>
                                            </div>
                                        </div>
                                    <?php } ?>

                                    <!-- Caption / Post Content -->
                                    <div class="form-group">
                                        <label for="sa_post_caption" class="control-label">Post Content / Caption <span class="text-danger">*</span></label>
                                        <textarea name="caption" id="sa_post_caption" rows="5" class="form-control" required placeholder="Write engaging copy for Facebook, Instagram, Threads, LinkedIn, TikTok, or X..."><?php echo html_escape($prefill_caption); ?></textarea>
                                        <div class="small text-muted mtop5" style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                                            <span>Tip: Start with a clear hook. Long posts are auto-fitted cleanly for Threads (500) &amp; X (280).</span>
                                            <span id="sa_char_counter">0 chars</span>
                                        </div>
                                    </div>

                                    <input type="hidden" name="media_urls" id="sa_media_urls_json" value="[]">

                                    <div class="row">
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label for="sa_post_type" class="control-label">Post Format</label>
                                                <select name="post_type" id="sa_post_type" class="selectpicker" data-width="100%" onchange="saUpdateFormatHint();">
                                                    <option value="post" <?php echo ($prefill_type === 'post' ? 'selected' : ''); ?>>Page / Feed Post (Text or Link)</option>
                                                    <option value="image" <?php echo ($prefill_type === 'image' ? 'selected' : ''); ?>>Single Photo Post (Inline Image)</option>
                                                    <option value="carousel" <?php echo ($prefill_type === 'carousel' ? 'selected' : ''); ?>>Multi-Photo Carousel (Up to 5 Photos)</option>
                                                    <option value="video" <?php echo ($prefill_type === 'video' ? 'selected' : ''); ?>>Standard Video Post (MP4)</option>
                                                    <option value="reel" <?php echo ($prefill_type === 'reel' ? 'selected' : ''); ?>>Reel / Short Vertical Video</option>
                                                    <option value="story" <?php echo ($prefill_type === 'story' ? 'selected' : ''); ?>>Story / Status (24h FB &amp; IG Story)</option>
                                                </select>
                                                <div id="sa_post_format_hint" class="small text-muted mtop5"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-7">
                                            <div class="form-group">
                                                <label for="sa_media_url" class="control-label">Attach Media <small class="text-muted">(Upload up to 5 Photos + Video or Paste URL)</small></label>
                                                <div class="input-group mbot5">
                                                    <input type="url" name="media_url" id="sa_media_url" class="form-control" placeholder="https://yourdomain.com/uploads/promo-banner.jpg">
                                                    <span class="input-group-btn">
                                                        <button type="button" class="btn btn-default" onclick="saAddUrlFromInput();" title="Add this URL to Multi-Media Tray">
                                                            <i class="fa fa-plus"></i> Add
                                                        </button>
                                                    </span>
                                                </div>
                                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                                    <input type="file" id="sa_composer_file_picker" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm" class="hide" onchange="saUploadComposerFiles(this);">
                                                    <button type="button" id="sa_upload_media_btn" class="btn btn-info btn-xs" onclick="$('#sa_composer_file_picker').click();">
                                                        <i class="fa fa-cloud-upload mright5"></i>Upload Photos (Up to 5) / Video
                                                    </button>
                                                    <span id="sa_composer_upload_status" class="small text-muted">Supports JPG, PNG, WEBP, MP4, MOV (auto-converts PNG for IG/TikTok).</span>
                                                </div>
                                                <div id="sa_media_tray" class="mtop10 hide" style="display:flex; flex-wrap:wrap; gap:8px;"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Music, Separate Audio, IG Reels Audio & TikTok Draft Panel -->
                                    <div class="panel panel-default mbot15" style="background:#f8fafc; border-color:#dbe4f0;">
                                        <div class="panel-heading" style="background:#eef2ff; border-color:#dbe4f0; padding:8px 14px;">
                                            <a data-toggle="collapse" href="#sa_audio_options_collapse" style="color:#1e293b; font-weight:600; display:flex; align-items:center; justify-content:space-between; text-decoration:none;">
                                                <span><i class="fa fa-music mright5" style="color:#6366f1;"></i>Music, Reels Trending Audio &amp; TikTok Draft Mode <small class="text-muted">(Optional)</small></span>
                                                <i class="fa fa-chevron-down"></i>
                                            </a>
                                        </div>
                                        <div id="sa_audio_options_collapse" class="panel-collapse collapse in">
                                            <div class="panel-body" style="padding:12px 14px;">
                                                <!-- Separate Audio Track & Video/Image Mixer -->
                                                <div class="form-group mbot10">
                                                    <label class="small bold">1. Separate Audio Track / Sound Spooler <span class="text-muted">(For merging music onto LinkedIn, Facebook, TikTok &amp; Video/Poster)</span></label>
                                                    <div class="input-group mbot5">
                                                        <input type="url" name="audio_url" id="sa_audio_url" class="form-control input-sm" placeholder="Audio URL (.mp3/.wav/.m4a), remote track URL, or upload below">
                                                        <span class="input-group-btn">
                                                            <button type="button" class="btn btn-default btn-sm" id="sa_spool_audio_btn" onclick="saSpoolRemoteAudio();" title="Download audio or extract sound from direct video URL">
                                                                <i class="fa fa-cloud-download mright5"></i>Spool Audio
                                                            </button>
                                                        </span>
                                                    </div>
                                                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                                        <input type="file" id="sa_audio_file_picker" accept="audio/*,video/mp4,video/quicktime,video/webm" class="hide" onchange="saUploadSeparateAudio(this);">
                                                        <button type="button" id="sa_upload_audio_btn" class="btn btn-default btn-xs" onclick="$('#sa_audio_file_picker').click();">
                                                            <i class="fa fa-upload mright5"></i>Upload .mp3 / .wav / TikTok .mp4
                                                        </button>
                                                        <div class="input-group input-group-xs" style="max-width:300px; display:inline-flex;">
                                                            <input type="text" id="sa_ai_music_prompt" class="form-control input-sm" style="height:24px; font-size:11px;" placeholder="AI music vibe (e.g. upbeat Afrobeats groove)">
                                                            <span class="input-group-btn">
                                                                <button type="button" id="sa_gen_music_btn" class="btn btn-primary btn-xs" onclick="saGenerateAiMusicTrack();" title="Generate original music with Gemini Lyria">
                                                                    <i class="fa fa-magic mright5"></i>AI Music
                                                                </button>
                                                            </span>
                                                        </div>
                                                        <button type="button" id="sa_mix_audio_video_btn" class="btn btn-success btn-xs" onclick="saMixAudioIntoAttachedMedia();">
                                                            <i class="fa fa-sliders mright5"></i>Mix Audio Into Attached Video / Poster
                                                        </button>
                                                    </div>
                                                    <audio id="sa_audio_player" controls class="hide mtop5" style="width:100%; height:34px;"></audio>
                                                    <div id="sa_audio_status" class="small text-muted mtop5">Note: Mix Audio bakes your soundtrack into the video file so LinkedIn, Facebook, Threads &amp; TikTok play it natively.</div>
                                                </div>

                                                <hr style="margin:10px 0;">

                                                <!-- Instagram Reels Audio API Picker (/ig_audio) -->
                                                <input type="hidden" name="ig_audio_id" id="sa_ig_audio_id" value="">
                                                <input type="hidden" name="ig_audio_title" id="sa_ig_audio_title" value="">
                                                <input type="hidden" name="ig_audio_artist" id="sa_ig_audio_artist" value="">
                                                <div class="form-group mbot10">
                                                    <label class="small bold">2. Instagram Reels Licensed Audio Library <span class="text-muted">(Meta <code>/ig_audio</code> &mdash; leave search blank for Trending!)</span></label>
                                                    <div class="row">
                                                        <div class="col-sm-5">
                                                            <input type="text" id="sa_ig_audio_query" class="form-control input-sm" placeholder="Search song/artist or leave blank for Trending">
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <select id="sa_ig_audio_type" class="form-control input-sm">
                                                                <option value="music">Licensed Music</option>
                                                                <option value="original_sound">Original Sounds</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <button type="button" id="sa_ig_audio_search_btn" class="btn btn-info btn-sm btn-block" onclick="saSearchInstagramAudio();">
                                                                <i class="fa fa-search mright5"></i>Load / Trending IG Audio
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div id="sa_ig_audio_selected_box" class="alert alert-success hide mtop5 mbot5" style="padding:6px 10px;">
                                                        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                                            <span class="small"><i class="fa fa-check-circle mright5"></i>Selected IG Reel Audio: <strong id="sa_ig_audio_selected_label"></strong></span>
                                                            <div class="form-inline" style="display:flex; align-items:center; gap:6px;">
                                                                <label class="small no-margin">Music %:</label>
                                                                <input type="number" name="ig_audio_volume" id="sa_ig_audio_volume" value="80" min="1" max="100" class="form-control input-sm" style="width:58px; height:24px;">
                                                                <label class="small no-margin">Video %:</label>
                                                                <input type="number" name="ig_video_volume" id="sa_ig_video_volume" value="100" min="0" max="100" class="form-control input-sm" style="width:58px; height:24px;">
                                                                <button type="button" class="btn btn-xs btn-default" onclick="saClearInstagramAudio();">&times;</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div id="sa_ig_audio_results" class="hide mtop5" style="max-height:190px; overflow:auto; border:1px solid #cbd5e1; border-radius:6px; background:#fff; padding:6px;"></div>
                                                </div>

                                                <hr style="margin:10px 0;">

                                                <!-- TikTok Draft Mode Toggle -->
                                                <div class="checkbox checkbox-primary no-margin">
                                                    <input type="checkbox" name="tiktok_draft_mode" id="sa_tiktok_draft_mode" value="1">
                                                    <label for="sa_tiktok_draft_mode" class="small">
                                                        <strong>3. TikTok Draft / Inbox Mode:</strong> Send TikTok video to your TikTok Inbox Drafts instead of auto-posting live (recommended when you want to pick a copyrighted viral TikTok sound inside the TikTok app before posting).
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Publishing Mode Selection -->
                                    <div class="form-group" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px 15px;">
                                        <label class="control-label mbot10">Publishing Mode &amp; Schedule</label>
                                        <div class="row">
                                            <div class="col-md-12 mbot10">
                                                <label class="radio-inline" style="font-weight:600; color:#0f172a;">
                                                    <input type="radio" name="publish_mode" value="immediate" checked onchange="saToggleScheduleBox(this.value);">
                                                    Publish Immediately (Live API)
                                                </label>
                                                <label class="radio-inline" style="font-weight:600; color:#0f172a;">
                                                    <input type="radio" name="publish_mode" value="scheduled" onchange="saToggleScheduleBox(this.value);">
                                                    Schedule Specific Date &amp; Time
                                                </label>
                                                <label class="radio-inline" style="font-weight:600; color:#4338ca;">
                                                    <input type="radio" name="publish_mode" value="auto_queue" onchange="saToggleScheduleBox(this.value);">
                                                    Add to Auto-Poster Queue (Next Optimal Slot)
                                                </label>
                                            </div>

                                            <?php
                                            $default_dt = date('Y-m-d\TH:i', strtotime('today ' . ($prefill_time ?: '14:00')));
                                            if (strtotime(str_replace('T', ' ', $default_dt)) <= time()) {
                                                $default_dt = date('Y-m-d\TH:i', strtotime('tomorrow ' . ($prefill_time ?: '14:00')));
                                            }
                                            ?>
                                            <div class="col-md-6 hide" id="sa_schedule_dt_box">
                                                <label for="sa_scheduled_at" class="small">Scheduled Date &amp; Time <span class="label label-info">Peak: <?php echo html_escape($prefill_time); ?></span></label>
                                                <input type="datetime-local" name="scheduled_at" id="sa_scheduled_at" class="form-control" value="<?php echo html_escape($default_dt); ?>">
                                            </div>
                                            <div class="col-md-6 mtop10">
                                                <div class="checkbox checkbox-primary no-margin">
                                                    <input type="checkbox" name="is_evergreen" id="sa_is_evergreen" value="1" checked>
                                                    <label for="sa_is_evergreen">Allow Auto-Poster to recycle as Evergreen content</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <button type="submit" class="btn btn-primary btn-lg" id="sa_publish_submit_btn" style="background:#6366f1; border-color:#6366f1;">
                                            <i class="fa fa-paper-plane mright5"></i>Publish / Queue Post
                                        </button>
                                    </div>
                                <?php echo form_close(); ?>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Auto-Poster Automation Engine -->
                    <?php
                    $apSummary      = $autoposter_summary ?? ['queued_count' => 0, 'scheduled_count' => 0, 'pending_count' => 0, 'active_workspaces' => []];
                    $currentWsInt   = (int)($selected_workspace ?? 0);
                    $otherActiveWs  = array_values(array_filter($apSummary['active_workspaces'] ?? [], function ($w) use ($currentWsInt) {
                        return (int)$w !== $currentWsInt;
                    }));
                    ?>
                    <div class="col-md-5">
                        <div class="panel_s sa-surface-panel" style="border-top: 4px solid #6366f1 !important;">
                            <div class="panel-body">
                                <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f1f5f9; padding-bottom:10px; margin-bottom:15px;">
                                    <h4 class="bold no-margin">
                                        <i class="fa fa-cogs mright5" style="color:#6366f1;"></i>Auto-Poster Automation
                                    </h4>
                                    <div>
                                        <?php if (!empty($autoposter_config['enabled'])) { ?>
                                            <span class="label label-success">AUTO-POSTER ACTIVE</span>
                                        <?php } else { ?>
                                            <span class="label label-default" style="background:#e2e8f0; color:#475569;">PAUSED</span>
                                        <?php } ?>
                                        <?php if ((int)$apSummary['pending_count'] > 0) { ?>
                                            <span class="label label-warning mleft5"><?php echo (int)$apSummary['pending_count']; ?> PENDING</span>
                                        <?php } ?>
                                    </div>
                                </div>

                                <?php if (!empty($otherActiveWs)) { ?>
                                    <div class="alert alert-warning" style="padding:10px 12px; font-size:12px;">
                                        <strong><i class="fa fa-exclamation-triangle mright5"></i>Notice:</strong> Auto-Poster is still <strong>ACTIVE</strong> on another workspace configuration (ID: <?php echo html_escape(implode(', ', $otherActiveWs)); ?>). Use <strong>Stop All &amp; Clear Queue</strong> below to pause every workspace immediately.
                                    </div>
                                <?php } ?>

                                <?php if (empty($autoposter_config['enabled']) && (int)$apSummary['queued_count'] > 0) { ?>
                                    <div class="alert alert-info" style="padding:10px 12px; font-size:12px;">
                                        <i class="fa fa-pause-circle mright5"></i>Auto-Poster is paused, so <strong><?php echo (int)$apSummary['queued_count']; ?></strong> queued post(s) will stay stopped unless you clear them or re-enable Auto-Posting.
                                    </div>
                                <?php } ?>

                                <?php echo form_open(admin_url('social_analytics/save_autoposter_settings')); ?>
                                    <input type="hidden" name="workspace_id" value="<?php echo $currentWsInt; ?>">

                                    <div class="form-group">
                                        <div class="checkbox checkbox-primary">
                                            <input type="checkbox" name="enabled" id="ap_enabled" value="1" <?php echo !empty($autoposter_config['enabled']) ? 'checked' : ''; ?>>
                                            <label for="ap_enabled" style="font-weight:700;">Enable Automated Cron Auto-Posting</label>
                                        </div>
                                        <p class="small text-muted">
                                            When active, Perfex Cron automatically publishes queued &amp; scheduled posts during your peak time slots.
                                        </p>
                                    </div>

                                    <div class="form-group">
                                        <label for="ap_daily_slots" class="control-label">Optimal Daily Posting Slots (24h, comma-separated)</label>
                                        <input type="text" name="daily_slots" id="ap_daily_slots" class="form-control" value="<?php echo html_escape($autoposter_config['daily_slots'] ?? '09:00, 14:00, 18:00'); ?>" placeholder="09:00, 14:00, 18:00">
                                    </div>

                                    <div class="form-group">
                                        <div class="checkbox checkbox-primary">
                                            <input type="checkbox" name="evergreen_recycle" id="ap_evergreen" value="1" <?php echo !empty($autoposter_config['evergreen_recycle']) ? 'checked' : ''; ?>>
                                            <label for="ap_evergreen" style="font-weight:600;">Auto-Recycle Top Analytics Posts When Queue Is Empty</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="checkbox checkbox-danger">
                                            <input type="checkbox" name="clear_queue" id="ap_clear_queue" value="1">
                                            <label for="ap_clear_queue" class="small text-muted">Clear existing <strong>QUEUED</strong> posts when saving as Paused</label>
                                        </div>
                                    </div>

                                    <?php if (!empty($accounts)) { ?>
                                        <div class="form-group">
                                            <label class="control-label">Default Evergreen Auto-Post Channels</label>
                                            <select name="target_accounts[]" class="selectpicker" multiple data-width="100%" data-actions-box="true" title="Select default auto-poster channels">
                                                <?php
                                                $saved_targets = $autoposter_config['target_accounts'] ?? [];
                                                foreach ($accounts as $acc) {
                                                    $sel = in_array((int)$acc['id'], array_map('intval', $saved_targets), true) ? 'selected' : '';
                                                ?>
                                                    <option value="<?php echo (int)$acc['id']; ?>" <?php echo $sel; ?>>
                                                        <?php echo ucfirst($acc['platform']) . ' — ' . html_escape($acc['account_name']); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    <?php } ?>

                                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-top:15px;">
                                        <button type="submit" class="btn btn-info">
                                            <i class="fa fa-save mright5"></i>Save Auto-Poster Rules
                                        </button>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            <a href="<?php echo admin_url('social_analytics/pause_all_and_clear_queue' . ($currentWsInt > 0 ? '?workspace_id=' . $currentWsInt : '')); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Pause Auto-Poster across ALL workspaces and remove all pending queued/scheduled posts?');">
                                                <i class="fa fa-stop-circle mright5"></i>Stop All &amp; Clear Queue
                                            </a>
                                            <a href="<?php echo admin_url('social_analytics/run_autoposter_now'); ?>" class="btn btn-success btn-sm">
                                                <i class="fa fa-play mright5"></i>Run Queue Now
                                            </a>
                                        </div>
                                    </div>
                                <?php echo form_close(); ?>

                                <hr>
                                <div class="small text-muted">
                                    <strong>API Notes:</strong>
                                    LinkedIn uploads photos natively inline (single image, Multi-Photo Carousel, or MP4 video).
                                    Facebook &amp; Instagram support Page/Feed Posts, Multi-Photo Carousels (up to 5+ photos), Reels, and 24h Stories/Status.
                                    Threads auto-fits text &le; 500 chars &amp; carousels. TikTok publishes uploaded Videos &amp; JPEG Carousels (re-authorize TikTok for <code>video.publish</code>).
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BOTTOM PANEL: Scheduled, Auto-Queue & Published Posts Table -->
                <div class="panel_s sa-surface-panel mtop10">
                    <div class="panel-body">
                        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                            <h4 class="bold no-margin">
                                <i class="fa fa-calendar-check-o text-info mright5"></i>Scheduled, Auto-Poster Queue &amp; Published History
                            </h4>
                            <?php if ((int)$apSummary['pending_count'] > 0) { ?>
                                <a href="<?php echo admin_url('social_analytics/clear_pending_queue' . ($currentWsInt > 0 ? '?workspace_id=' . $currentWsInt : '')); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete all <?php echo (int)$apSummary['pending_count']; ?> pending queued/scheduled post(s)? Published history will stay intact.');">
                                    <i class="fa fa-trash mright5"></i>Clear Pending Queue (<?php echo (int)$apSummary['pending_count']; ?>)
                                </a>
                            <?php } ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="5" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Channel</th>
                                        <th>Account</th>
                                        <th>Post Content</th>
                                        <th>Mode</th>
                                        <th>Scheduled / Published</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($scheduled_posts)) {
                                        foreach ($scheduled_posts as $sp) {
                                            $st = $sp['status'] ?? 'scheduled';
                                            $badge_cls = ($st === 'published') ? 'label-success' : (($st === 'failed') ? 'label-danger' : (($st === 'queued') ? 'label-primary' : 'label-info'));
                                    ?>
                                        <tr>
                                            <td><?php echo function_exists('sa_platform_badge') ? sa_platform_badge($sp['platform']) : ucfirst(html_escape($sp['platform'])); ?></td>
                                            <td><strong><?php echo html_escape($sp['account_name'] ?? ('#' . $sp['account_id'])); ?></strong></td>
                                            <td>
                                                <div><?php echo html_escape(mb_strimwidth((string)$sp['caption'], 0, 95, '...')); ?></div>
                                                <?php if (!empty($sp['error_message'])) { ?>
                                                    <div class="small text-danger mtop5"><i class="fa fa-exclamation-triangle mright5"></i><?php echo html_escape($sp['error_message']); ?></div>
                                                <?php } ?>
                                                <?php if (!empty($sp['external_post_id'])) { ?>
                                                    <div class="small text-muted">Remote ID: <code><?php echo html_escape($sp['external_post_id']); ?></code></div>
                                                <?php } ?>
                                            </td>
                                            <td>
                                                <span class="label label-default" style="background:#e2e8f0; color:#334155;">
                                                    <?php echo strtoupper(str_replace('_', ' ', html_escape($sp['publish_mode']))); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo !empty($sp['published_at']) ? _dt($sp['published_at']) : (!empty($sp['scheduled_at']) ? _dt($sp['scheduled_at']) : '-'); ?>
                                            </td>
                                            <td><span class="label <?php echo $badge_cls; ?>"><?php echo strtoupper(html_escape($st)); ?></span></td>
                                            <td>
                                                <div class="btn-group">
                                                    <?php if ($st === 'failed') { ?>
                                                        <a href="<?php echo admin_url('social_analytics/accounts?platform=' . urlencode((string)$sp['platform'])); ?>" class="btn btn-warning btn-xs" title="Fix / Re-authorize Channel">
                                                            <i class="fa fa-key"></i>
                                                        </a>
                                                    <?php } ?>
                                                    <?php if ($st !== 'published') { ?>
                                                        <a href="<?php echo admin_url('social_analytics/publish_queued_now/' . (int)$sp['id']); ?>" class="btn btn-success btn-xs" title="Publish Now">
                                                            <i class="fa fa-paper-plane"></i>
                                                        </a>
                                                    <?php } ?>
                                                    <a href="<?php echo admin_url('social_analytics/delete_scheduled_post/' . (int)$sp['id']); ?>" class="btn btn-danger btn-xs _delete" onclick="return confirm('Delete this post entry?');" title="Delete">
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
    var saMediaTray = [];

    function saSyncMediaTrayInputs() {
        var urls = [];
        for (var i = 0; i < saMediaTray.length; i++) {
            urls.push(saMediaTray[i].url);
        }
        $('#sa_media_urls_json').val(JSON.stringify(urls));
        if (urls.length > 0 && $.trim($('#sa_media_url').val()) === '') {
            $('#sa_media_url').val(urls[0]);
        } else if (urls.length === 0) {
            $('#sa_media_url').val('');
        }
        saRenderMediaTray();
    }

    function saRenderMediaTray() {
        var box = $('#sa_media_tray');
        if (!saMediaTray.length) {
            box.addClass('hide').empty();
            return;
        }
        box.removeClass('hide').empty();
        $.each(saMediaTray, function(idx, item) {
            var card = $('<div style="position:relative; width:84px; height:84px; border:1px solid #cbd5e1; border-radius:6px; overflow:hidden; background:#0f172a; display:flex; align-items:center; justify-content:center;"></div>');
            if (item.kind === 'video') {
                card.append('<div style="color:#fff; text-align:center; padding:6px;"><i class="fa fa-film fa-lg"></i><div style="font-size:10px; margin-top:4px;">VIDEO</div></div>');
            } else {
                card.append($('<img style="width:100%; height:100%; object-fit:cover;">').attr('src', item.url));
            }
            var rm = $('<button type="button" class="btn btn-danger btn-xs" style="position:absolute; top:2px; right:2px; padding:1px 5px; line-height:1.2;" title="Remove">&times;</button>');
            rm.on('click', function() {
                saMediaTray.splice(idx, 1);
                if (saMediaTray.length > 0) {
                    $('#sa_media_url').val(saMediaTray[0].url);
                } else {
                    $('#sa_media_url').val('');
                }
                saSyncMediaTrayInputs();
            });
            card.append(rm);
            box.append(card);
        });
    }

    function saDetectKindFromUrl(url) {
        return /\.(mp4|mov|m4v|webm|avi)(\?|$)/i.test(String(url || '')) ? 'video' : 'image';
    }

    function saAddMediaItem(url, kind, autoChooseType) {
        url = $.trim(String(url || ''));
        if (!url) return;
        kind = kind || saDetectKindFromUrl(url);
        for (var i = 0; i < saMediaTray.length; i++) {
            if (saMediaTray[i].url === url) return;
        }
        saMediaTray.push({ url: url, kind: kind });
        $('#sa_media_url').val(saMediaTray[0].url);
        saSyncMediaTrayInputs();

        if (autoChooseType !== false) {
            var imgCount = 0, vidCount = 0;
            for (var j = 0; j < saMediaTray.length; j++) {
                if (saMediaTray[j].kind === 'video') vidCount++;
                else imgCount++;
            }
            var curFmt = $('#sa_post_type').val();
            if (curFmt !== 'story' && curFmt !== 'reel') {
                if (imgCount >= 2) {
                    $('#sa_post_type').val('carousel').selectpicker('refresh');
                } else if (vidCount > 0 && imgCount === 0) {
                    $('#sa_post_type').val('video').selectpicker('refresh');
                } else if (imgCount === 1 && vidCount === 0) {
                    $('#sa_post_type').val('image').selectpicker('refresh');
                }
                saUpdateFormatHint();
            }
        }
    }

    function saAddUrlFromInput() {
        var u = $.trim($('#sa_media_url').val());
        if (!u) {
            alert_float('warning', 'Paste an image, video, or article URL first.');
            return;
        }
        saAddMediaItem(u, saDetectKindFromUrl(u), true);
        alert_float('info', 'Added media URL to post tray (' + saMediaTray.length + ' attached).');
    }

    function saUploadComposerFiles(input) {
        var files = input.files;
        if (!files || !files.length) return;
        var formData = new FormData();
        var count = Math.min(files.length, 6);
        for (var i = 0; i < count; i++) {
            formData.append('media_files[]', files[i]);
        }
        <?php if ($this->security->get_csrf_token_name()) { ?>
        var csrfName = '<?php echo $this->security->get_csrf_token_name(); ?>';
        var domToken = $('#sa-publisher-form input[name="' + csrfName + '"]').first().val() || $('input[name="' + csrfName + '"]').first().val();
        formData.append(csrfName, domToken || '<?php echo $this->security->get_csrf_hash(); ?>');
        <?php } ?>

        $('#sa_upload_media_btn').prop('disabled', true);
        $('#sa_composer_upload_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Uploading ' + count + ' file(s)...');
        $.ajax({
            url: '<?php echo admin_url('social_analytics/upload_composer_media_ajax'); ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                $('#sa_upload_media_btn').prop('disabled', false);
                input.value = '';
                if (res && res.success && res.files && res.files.length) {
                    $.each(res.files, function(_, f) {
                        saAddMediaItem(f.url, f.kind, true);
                    });
                    $('#sa_composer_upload_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>' + res.message + '</span>');
                    alert_float('success', res.message);
                } else {
                    var msg = (res && res.message) ? res.message : 'Upload failed.';
                    $('#sa_composer_upload_status').html('<span class="text-danger">' + msg + '</span>');
                    alert_float('danger', msg);
                }
            },
            error: function() {
                $('#sa_upload_media_btn').prop('disabled', false);
                input.value = '';
                $('#sa_composer_upload_status').html('<span class="text-danger">Upload request failed on server.</span>');
            }
        });
    }

    function saUpdateFormatHint() {
        var fmt = $('#sa_post_type').val();
        var hints = {
            post: 'Publishes a normal Page/Feed post (or link preview if an external link is attached).',
            image: 'Uploads 1 photo inline (native photo on LinkedIn, Facebook, Instagram, Threads, TikTok).',
            carousel: 'Multi-Photo Carousel: attach 2-5 photos (plus optional MP4 video). Native carousel on IG/Threads/LinkedIn & gallery on Facebook.',
            video: 'Publishes an MP4 Video natively on Facebook, LinkedIn, TikTok, Threads & IG Reels.',
            reel: 'Vertical Short Video (Reel) on Instagram, Facebook Reels & TikTok; video post on LinkedIn.',
            story: '24-Hour Story / Status on Facebook Page & Instagram Stories (requires photo or MP4 video).'
        };
        $('#sa_post_format_hint').text(hints[fmt] || '');
    }

    function saUpdateCharCounter() {
        var len = ($('#sa_post_caption').val() || '').length;
        var extra = [];
        extra.push(len > 280 ? '<span class="text-warning">X: ' + len + '/280 (auto-fit)</span>' : 'X: ' + len + '/280');
        extra.push(len > 500 ? '<span class="text-warning">Threads: ' + len + '/500 (auto-fit)</span>' : 'Threads: ' + len + '/500');
        $('#sa_char_counter').html(len + ' chars &middot; ' + extra.join(' &middot; '));
    }

    function saToggleScheduleBox(mode) {
        if (mode === 'scheduled') {
            $('#sa_schedule_dt_box').removeClass('hide');
            $('#sa_publish_submit_btn').html('<i class="fa fa-clock-o mright5"></i>Schedule Post');
        } else if (mode === 'auto_queue') {
            $('#sa_schedule_dt_box').addClass('hide');
            $('#sa_publish_submit_btn').html('<i class="fa fa-cogs mright5"></i>Add to Auto-Poster Queue');
        } else {
            $('#sa_schedule_dt_box').addClass('hide');
            $('#sa_publish_submit_btn').html('<i class="fa fa-paper-plane mright5"></i>Publish Now');
        }
    }

    function saApplyTemplate(btn) {
        var $btn = $(btn);
        var cap  = $btn.attr('data-caption') || '';
        var type = $btn.attr('data-type') || 'post';
        if (cap !== '') {
            $('#sa_post_caption').val(cap);
            saUpdateCharCounter();
        }
        if ($('#sa_post_type option[value="' + type + '"]').length) {
            $('#sa_post_type').val(type).selectpicker('refresh');
        }
        alert_float('info', 'Analytics recommendation loaded into your post composer.');
    }

    function saAppendHashtags() {
        var box = $('#sa_post_caption');
        var cur = $.trim(box.val());
        var tags = '#Q4International #Growth #BusinessTips #SocialStrategy';
        if (cur.indexOf('#Q4International') === -1) {
            box.val((cur !== '' ? cur + '\n\n' : '') + tags);
            saUpdateCharCounter();
        }
    }

    var saCurrentBundle = null;
    var saVideoTimer = null;

    function saBuildCsrfPayload(obj) {
        <?php if ($this->security->get_csrf_token_name()) { ?>
        var csrfName = '<?php echo $this->security->get_csrf_token_name(); ?>';
        var domToken = $('input[name="' + csrfName + '"]').first().val();
        obj[csrfName] = domToken || '<?php echo $this->security->get_csrf_hash(); ?>';
        <?php } ?>
        return obj;
    }

    function saGetPosterData() {
        var brand = $.trim($('#sa_niche_brand').val()) || 'Q4 INTERNATIONAL';
        return {
            palette: $('#sa_poster_palette').val() || 'indigo',
            badge: $('#sa_poster_badge').val() || 'FEATURED PROMOTION',
            headline: $('#sa_poster_headline').val() || 'Scale Your Business Faster This Quarter',
            sub: $('#sa_poster_sub').val() || 'Proven strategy, consistent growth & measurable ROI.',
            cta: $('#sa_poster_cta').val() || 'GET STARTED TODAY',
            brand: brand.toUpperCase()
        };
    }

    function saPaletteColors(name) {
        var themes = {
            indigo:  { bg1: '#0f172a', bg2: '#312e81', accent: '#38bdf8', badgeBg: '#0ea5e9', ctaBg: '#6366f1', text: '#ffffff', sub: '#cbd5e1' },
            emerald: { bg1: '#022c22', bg2: '#065f46', accent: '#34d399', badgeBg: '#10b981', ctaBg: '#059669', text: '#ffffff', sub: '#d1fae5' },
            sunset:  { bg1: '#3b0764', bg2: '#be185d', accent: '#fbbf24', badgeBg: '#f97316', ctaBg: '#f43f5e', text: '#ffffff', sub: '#fce7f3' },
            gold:    { bg1: '#18181b', bg2: '#422006', accent: '#facc15', badgeBg: '#ca8a04', ctaBg: '#eab308', text: '#ffffff', sub: '#fef08a' }
        };
        return themes[name] || themes.indigo;
    }

    function saWrapCanvasText(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
        var words = String(text || '').split(/\s+/);
        var line = '';
        var lines = [];
        for (var i = 0; i < words.length; i++) {
            var testLine = line + (line ? ' ' : '') + words[i];
            if (ctx.measureText(testLine).width > maxWidth && line !== '') {
                lines.push(line);
                line = words[i];
            } else {
                line = testLine;
            }
        }
        if (line !== '') {
            lines.push(line);
        }
        if (maxLines && lines.length > maxLines) {
            lines = lines.slice(0, maxLines);
            lines[maxLines - 1] = lines[maxLines - 1].replace(/\s*\S+$/, '') + '...';
        }
        for (var j = 0; j < lines.length; j++) {
            ctx.fillText(lines[j], x, y + j * lineHeight);
        }
        return y + lines.length * lineHeight;
    }

    function saRoundRect(ctx, x, y, w, h, r, fillStyle, strokeStyle) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
        if (fillStyle) {
            ctx.fillStyle = fillStyle;
            ctx.fill();
        }
        if (strokeStyle) {
            ctx.strokeStyle = strokeStyle;
            ctx.lineWidth = 3;
            ctx.stroke();
        }
    }

    function saDrawPosterCanvas() {
        var canvas = document.getElementById('sa_poster_canvas');
        if (!canvas || !canvas.getContext) return;
        var ctx = canvas.getContext('2d');
        var W = canvas.width, H = canvas.height;
        var d = saGetPosterData();
        var t = saPaletteColors(d.palette);

        var grad = ctx.createLinearGradient(0, 0, W, H);
        grad.addColorStop(0, t.bg1);
        grad.addColorStop(1, t.bg2);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);

        // Decorative geometric glow circles
        ctx.save();
        ctx.globalAlpha = 0.16;
        ctx.fillStyle = t.accent;
        ctx.beginPath();
        ctx.arc(W * 0.85, H * 0.18, 220, 0, Math.PI * 2);
        ctx.fill();
        ctx.beginPath();
        ctx.arc(W * 0.14, H * 0.88, 190, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        // Outer glass frame
        saRoundRect(ctx, 56, 56, W - 112, H - 112, 34, 'rgba(255,255,255,0.05)', 'rgba(255,255,255,0.18)');

        // Top Badge
        ctx.font = 'bold 28px Arial, sans-serif';
        var bw = Math.min(W - 220, ctx.measureText(d.badge).width + 72);
        saRoundRect(ctx, 108, 120, bw, 62, 31, t.badgeBg);
        ctx.fillStyle = '#ffffff';
        ctx.textBaseline = 'middle';
        ctx.fillText(d.badge, 144, 151);

        // Headline
        ctx.textBaseline = 'top';
        ctx.fillStyle = t.text;
        ctx.font = 'bold 68px Arial, sans-serif';
        var nextY = saWrapCanvasText(ctx, d.headline, 108, 235, W - 216, 82, 4);

        // Subheadline
        ctx.fillStyle = t.sub;
        ctx.font = '34px Arial, sans-serif';
        nextY = saWrapCanvasText(ctx, d.sub, 108, nextY + 26, W - 216, 46, 3);

        // Highlight bullets from generated bundle if available
        var bullets = [];
        if (saCurrentBundle && saCurrentBundle.image_poster) {
            var p = saCurrentBundle.image_poster;
            if (p.bullet_1) bullets.push(p.bullet_1);
            if (p.bullet_2) bullets.push(p.bullet_2);
            if (p.bullet_3) bullets.push(p.bullet_3);
        } else {
            bullets = ['Targeted Promotional Strategy', 'Built-In Lead Capture & UTM Tracking', 'Consistent Multi-Platform Presence'];
        }
        var bY = Math.max(nextY + 24, 585);
        ctx.font = '600 28px Arial, sans-serif';
        for (var i = 0; i < bullets.length && bY < 790; i++) {
            ctx.fillStyle = t.accent;
            ctx.fillText('✔', 108, bY);
            ctx.fillStyle = '#f8fafc';
            ctx.fillText(String(bullets[i]).slice(0, 48), 152, bY);
            bY += 54;
        }

        // Bottom CTA Button
        saRoundRect(ctx, 108, 845, 520, 88, 18, t.ctaBg);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 32px Arial, sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(d.cta + '  →', 148, 889);

        // Brand footer
        ctx.fillStyle = 'rgba(255,255,255,0.72)';
        ctx.font = 'bold 26px Arial, sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(d.brand, 108, 978);
    }

    function saDownloadPosterPNG() {
        saDrawPosterCanvas();
        var canvas = document.getElementById('sa_poster_canvas');
        var a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = 'promo-poster-' + Date.now() + '.png';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    function saAttachCanvasImageToPost() {
        saDrawPosterCanvas();
        var canvas = document.getElementById('sa_poster_canvas');
        var dataUrl = canvas.toDataURL('image/jpeg', 0.92);
        $('#sa_attach_poster_btn').prop('disabled', true);
        $('#sa_poster_upload_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Saving 1080&times;1080 JPEG poster to your server...');

        $.post('<?php echo admin_url('social_analytics/upload_generated_media_ajax'); ?>', saBuildCsrfPayload({
            data_url: dataUrl,
            media_type: 'image'
        }), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            $('#sa_attach_poster_btn').prop('disabled', false);
            if (res && res.success && res.url) {
                saAddMediaItem(res.url, 'image', true);
                $('#sa_poster_upload_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>Attached to Post Composer: <code>' + res.filename + '</code></span>');
                alert_float('success', 'HD Promo Poster attached to your Post Composer!');
            } else {
                $('#sa_poster_upload_status').html('<span class="text-danger">' + (res && res.message ? res.message : 'Upload failed.') + '</span>');
            }
        });
    }

    function saGetVideoScenes() {
        if (saCurrentBundle && Array.isArray(saCurrentBundle.video_scenes) && saCurrentBundle.video_scenes.length) {
            return saCurrentBundle.video_scenes;
        }
        var brand = $.trim($('#sa_niche_brand').val()) || 'Q4 International';
        return [
            { tag: 'SCENE 1 · HOOK', title: 'Transform Your Growth Today', subtitle: $('#sa_niche_topic').val() || 'Data-Driven Social Marketing', duration_sec: 3 },
            { tag: 'SCENE 2 · VALUE', title: 'Consistent High-Impact Reach', subtitle: 'Automated multi-channel publishing & analytics', duration_sec: 3 },
            { tag: 'SCENE 3 · PROOF', title: 'Convert Attention Into Leads', subtitle: 'Track real ROI directly inside Perfex CRM', duration_sec: 3 },
            { tag: 'SCENE 4 · OFFER', title: $('#sa_poster_cta').val() || 'GET STARTED TODAY', subtitle: brand + ' · Link in Bio or DM Us', duration_sec: 3 }
        ];
    }

    function saDrawVideoFrame(sceneIndex, sceneProgress, totalProgress) {
        var canvas = document.getElementById('sa_video_canvas');
        if (!canvas || !canvas.getContext) return;
        var ctx = canvas.getContext('2d');
        var W = canvas.width, H = canvas.height;
        var scenes = saGetVideoScenes();
        var s = scenes[sceneIndex % scenes.length];
        var theme = saPaletteColors($('#sa_poster_palette').val() || 'indigo');
        var brand = ($.trim($('#sa_niche_brand').val()) || 'Q4 INTERNATIONAL').toUpperCase();

        var grad = ctx.createLinearGradient(0, 0, W, H);
        grad.addColorStop(0, theme.bg1);
        grad.addColorStop(1, theme.bg2);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);

        // Animated pulse circle
        var pulse = Math.sin(totalProgress * Math.PI * 6) * 24;
        ctx.save();
        ctx.globalAlpha = 0.2;
        ctx.fillStyle = theme.accent;
        ctx.beginPath();
        ctx.arc(W * 0.82, H * 0.22, 130 + pulse, 0, Math.PI * 2);
        ctx.fill();
        ctx.beginPath();
        ctx.arc(W * 0.18, H * 0.8, 110 - pulse * 0.6, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        // Entrance slide & fade animation
        var ease = Math.min(1, sceneProgress * 2.5);
        var slideY = (1 - ease) * 32;
        ctx.save();
        ctx.globalAlpha = Math.max(0.15, ease);

        saRoundRect(ctx, 44, 44, W - 88, H - 88, 26, 'rgba(15,23,42,0.42)', 'rgba(255,255,255,0.2)');

        // Scene tag badge
        saRoundRect(ctx, 84, 96 + slideY, 270, 44, 22, theme.badgeBg);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 20px Arial, sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(String(s.tag || ('SCENE ' + (sceneIndex + 1))).slice(0, 26), 108, 118 + slideY);

        // Scene title
        ctx.textBaseline = 'top';
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 48px Arial, sans-serif';
        var ny = saWrapCanvasText(ctx, s.title || '', 84, 185 + slideY, W - 168, 58, 4);

        // Scene subtitle
        ctx.fillStyle = theme.sub;
        ctx.font = '28px Arial, sans-serif';
        saWrapCanvasText(ctx, s.subtitle || '', 84, ny + 26, W - 168, 38, 3);

        ctx.restore();

        // Footer brand & bottom progress bar
        ctx.fillStyle = '#e2e8f0';
        ctx.font = 'bold 20px Arial, sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(brand, 84, H - 102);

        saRoundRect(ctx, 84, H - 72, W - 168, 12, 6, 'rgba(255,255,255,0.18)');
        saRoundRect(ctx, 84, H - 72, Math.max(24, (W - 168) * Math.min(1, totalProgress)), 12, 6, theme.accent);
    }

    function saRenderSceneList() {
        var scenes = saGetVideoScenes();
        var html = '';
        for (var i = 0; i < scenes.length; i++) {
            html += '<div style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">'
                + '<span class="label label-info mright5">' + (scenes[i].tag || ('Scene ' + (i + 1))) + '</span>'
                + '<strong style="color:#0f172a;">' + $('<div/>').text(scenes[i].title || '').html() + '</strong>'
                + '<div class="small text-muted">' + $('<div/>').text(scenes[i].subtitle || '').html() + '</div>'
                + '</div>';
        }
        $('#sa_video_scenes_list').html(html);
    }

    function saPreviewPromoVideo(onComplete) {
        if (saVideoTimer) {
            clearInterval(saVideoTimer);
            saVideoTimer = null;
        }
        saRenderSceneList();
        var totalMs = 8000;
        var fpsMs = 33;
        var start = Date.now();
        var scenes = saGetVideoScenes();
        var sceneMs = totalMs / scenes.length;

        saVideoTimer = setInterval(function() {
            var elapsed = Date.now() - start;
            var totalProg = Math.min(1, elapsed / totalMs);
            var idx = Math.min(scenes.length - 1, Math.floor(elapsed / sceneMs));
            var sceneProg = (elapsed % sceneMs) / sceneMs;
            saDrawVideoFrame(idx, sceneProg, totalProg);
            if (elapsed >= totalMs) {
                clearInterval(saVideoTimer);
                saVideoTimer = null;
                if (typeof onComplete === 'function') onComplete();
            }
        }, fpsMs);
    }

    function saRecordPromoVideo(attachToPost) {
        var canvas = document.getElementById('sa_video_canvas');
        if (!canvas || typeof canvas.captureStream !== 'function' || typeof MediaRecorder === 'undefined') {
            alert_float('warning', 'Your browser does not support in-browser WebM video recording. Please use Chrome or Edge.');
            return;
        }

        var mime = 'video/webm';
        var ext = 'webm';
        if (MediaRecorder.isTypeSupported('video/mp4;codecs=avc1')) {
            mime = 'video/mp4;codecs=avc1';
            ext = 'mp4';
        } else if (MediaRecorder.isTypeSupported('video/mp4')) {
            mime = 'video/mp4';
            ext = 'mp4';
        } else if (MediaRecorder.isTypeSupported('video/webm;codecs=vp9')) {
            mime = 'video/webm;codecs=vp9';
        }
        var stream = canvas.captureStream(30);
        var chunks = [];
        var recorder = new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: 2500000 });

        $('#sa_export_video_btn, #sa_attach_video_btn').prop('disabled', true);
        $('#sa_video_export_status').html('<i class="fa fa-circle text-danger mright5"></i>Rendering 8-second HD animated promotional video (' + ext.toUpperCase() + ')... Please wait.');

        recorder.ondataavailable = function(e) {
            if (e.data && e.data.size > 0) chunks.push(e.data);
        };
        recorder.onstop = function() {
            var blob = new Blob(chunks, { type: ext === 'mp4' ? 'video/mp4' : 'video/webm' });
            if (!attachToPost) {
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = 'promo-reel-' + Date.now() + '.' + ext;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                setTimeout(function() { URL.revokeObjectURL(url); }, 2000);
                $('#sa_export_video_btn, #sa_attach_video_btn').prop('disabled', false);
                $('#sa_video_export_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>Promo video downloaded!</span>');
                return;
            }

            $('#sa_video_export_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Uploading rendered video to your server...');
            var reader = new FileReader();
            reader.onloadend = function() {
                $.post('<?php echo admin_url('social_analytics/upload_generated_media_ajax'); ?>', saBuildCsrfPayload({
                    data_url: reader.result,
                    media_type: 'video'
                }), function(res) {
                    if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
                    $('#sa_export_video_btn, #sa_attach_video_btn').prop('disabled', false);
                    if (res && res.success && res.url) {
                        saAddMediaItem(res.url, 'video', true);
                        $('#sa_video_export_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>Video attached to Post Composer: <code>' + res.filename + '</code></span>');
                        alert_float('success', 'Animated Promo Video attached to your Post Composer!');
                    } else {
                        $('#sa_video_export_status').html('<span class="text-danger">' + (res && res.message ? res.message : 'Video upload failed.') + '</span>');
                    }
                });
            };
            reader.readAsDataURL(blob);
        };

        recorder.start(200);
        saPreviewPromoVideo(function() {
            setTimeout(function() {
                if (recorder.state === 'recording') recorder.stop();
            }, 150);
        });
    }

    function saSendToComposer(text, postType) {
        if ($.trim(text) === '') {
            alert_float('warning', 'Generate niche content first before sending to Composer.');
            return;
        }
        $('#sa_post_caption').val(text);
        saUpdateCharCounter();
        if (postType && $('#sa_post_type option[value="' + postType + '"]').length) {
            $('#sa_post_type').val(postType).selectpicker('refresh');
        }
        $('html, body').animate({ scrollTop: $('#sa-publisher-form').offset().top - 80 }, 350);
        alert_float('success', 'Promotional write-up loaded into Post Composer!');
    }

    function saGenerateNicheStudio() {
        var preset = $('#sa_niche_preset').val();
        var customNiche = $.trim($('#sa_custom_niche').val());
        var niche = (preset === '__custom__' && customNiche !== '') ? customNiche : (preset === '__custom__' ? 'Digital Business' : preset);
        var payload = saBuildCsrfPayload({
            niche: niche,
            custom_niche: customNiche,
            topic: $.trim($('#sa_niche_topic').val()),
            goal: $('#sa_niche_goal').val(),
            tone: $('#sa_niche_tone').val(),
            brand_name: $.trim($('#sa_niche_brand').val()) || 'Q4 International',
            cta_url: $.trim($('#sa_niche_cta_url').val())
        });

        $('#sa_generate_studio_btn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin mright5"></i>Generating Content Kit...');
        $.post('<?php echo admin_url('social_analytics/generate_content_ajax'); ?>', payload, function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            $('#sa_generate_studio_btn').prop('disabled', false).html('<i class="fa fa-bolt mright5"></i>Auto-Generate Write-Ups, Promo Poster &amp; Video');

            if (res && res.success && res.bundle) {
                saCurrentBundle = res.bundle;
                $('#sa_studio_provider_badge').text('Generated · ' + (res.provider || 'Smart Niche Engine'));
                $('#sa_out_long_caption').val(res.bundle.long_caption || '');
                $('#sa_out_short_caption').val(res.bundle.short_caption || '');

                var ad = res.bundle.ad_copy || {};
                $('#sa_out_ad_preview').html(
                    '<div><strong>Headline:</strong> ' + $('<div/>').text(ad.headline || '').html() + '</div>'
                    + '<div><strong>Primary Copy:</strong> ' + $('<div/>').text(ad.primary_text || '').html() + '</div>'
                    + '<div><strong>CTA:</strong> <code>' + $('<div/>').text(ad.cta_type || 'LEARN_MORE').html() + '</code></div>'
                );

                var p = res.bundle.image_poster || {};
                if (p.palette) $('#sa_poster_palette').val(p.palette);
                if (p.badge) $('#sa_poster_badge').val(p.badge);
                if (p.headline) $('#sa_poster_headline').val(p.headline);
                if (p.subheadline) $('#sa_poster_sub').val(p.subheadline);
                if (p.cta_text) $('#sa_poster_cta').val(p.cta_text);

                saDrawPosterCanvas();
                saRenderSceneList();
                saDrawVideoFrame(0, 1, 0.25);

                // Also pre-fill Composer if empty
                if ($.trim($('#sa_post_caption').val()) === '') {
                    $('#sa_post_caption').val(res.bundle.long_caption || '');
                    saUpdateCharCounter();
                }

                alert_float('success', 'Complete promotional kit generated for ' + res.niche + '!');
            } else {
                alert_float('danger', 'Could not generate niche promotional content.');
            }
        });
    }

    var saAiVideoPollTimer = null;
    var saLastAiVideoUrl = '';
    var saLastAiInteractionId = '';
    var saLastAiTotalSec = 0;
    var saAiPipeline = null;

    function saBuildDirectorPrompt() {
        var idea = $.trim($('#sa_ai_vid_idea').val()) || $.trim($('#sa_niche_topic').val()) || $.trim($('#sa_post_caption').val()).slice(0, 140);
        var btn = $('#sa_ai_director_btn');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mright5"></i>Writing Prompt...');
        $.post('<?php echo admin_url('social_analytics/ai_director_prompt_ajax'); ?>', saBuildCsrfPayload({
            idea: idea,
            brand_name: $.trim($('#sa_niche_brand').val()) || 'Q4 International',
            aspect_ratio: $('#sa_ai_vid_aspect').val(),
            duration: $('#sa_ai_vid_duration').val(),
            music_mood: $.trim($('#sa_ai_vid_music_mood').val())
        }), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            btn.prop('disabled', false).html('<i class="fa fa-magic mright5" style="color:#6366f1;"></i>AI Director: Expand Into Cinematic Shot Prompt');
            if (res && res.success && res.prompt) {
                $('#sa_ai_vid_prompt').val(res.prompt);
                alert_float('success', 'Cinematic prompt prepared (' + (res.provider || 'AI') + '). Edit if needed, then click Generate Real AI Video!');
            } else {
                alert_float('danger', (res && res.message) ? res.message : 'Could not build director prompt.');
            }
        });
    }

    function saSetAiVideoBusy(isBusy, labelText) {
        var genBtn = $('#sa_generate_ai_vid_btn');
        var extBtn = $('#sa_ai_vid_extend_btn');
        if (isBusy) {
            genBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mright5"></i>' + (labelText || 'Rendering...'));
            extBtn.prop('disabled', true);
        } else {
            genBtn.prop('disabled', false).html('<i class="fa fa-film mright5"></i>Generate Real AI Video (Gemini Omni 1.2)');
            extBtn.prop('disabled', false).html('<i class="fa fa-plus-circle mright5"></i>Extend Video Scene');
        }
    }

    function saShowAiVideoResult(url, filename, interactionId, totalSec) {
        saLastAiVideoUrl = url || '';
        saLastAiInteractionId = interactionId || '';
        saLastAiTotalSec = parseInt(totalSec || 0, 10);

        $('#sa_ai_vid_preview').attr('src', saLastAiVideoUrl);
        $('#sa_ai_vid_player_wrap').removeClass('hide');
        $('#sa_ai_vid_duration_badge').text((saLastAiTotalSec > 0 ? (saLastAiTotalSec + 's generated') : 'AI Video ready'));

        var rem = Math.max(0, 30 - saLastAiTotalSec);
        if (saLastAiInteractionId && rem >= 3) {
            $('#sa_ai_vid_extend_box').removeClass('hide');
            $('#sa_ai_vid_extend_cap_hint').text('Can extend +' + rem + 's more (30s Omni max)');
            $('#sa_ai_vid_extend_sec option').each(function() {
                var v = parseInt($(this).val(), 10);
                $(this).prop('disabled', v > rem);
            });
            if (parseInt($('#sa_ai_vid_extend_sec').val(), 10) > rem) {
                var best = rem >= 8 ? '8' : (rem >= 5 ? '5' : String(rem));
                if (!$('#sa_ai_vid_extend_sec option[value="' + best + '"]').length) {
                    $('#sa_ai_vid_extend_sec').append($('<option>', { value: rem, text: '+' + rem + ' sec' }));
                }
                $('#sa_ai_vid_extend_sec').val(String(best));
            }
        } else {
            $('#sa_ai_vid_extend_box').addClass('hide');
            $('#sa_ai_vid_extend_cap_hint').text(saLastAiTotalSec >= 30 ? 'Max 30s Gemini continuous reach achieved' : 'Omni max: 30s continuous');
        }
    }

    function saBuildAiVideoPlan(targetSec) {
        var t = parseInt(targetSec || 8, 10);
        if (t <= 15) {
            return [{ duration: t, extend: false, scene: 1 }];
        }
        if (t === 20) {
            return [
                { duration: 10, extend: false, scene: 1 },
                { duration: 10, extend: true, scene: 1 }
            ];
        }
        if (t === 25) {
            return [
                { duration: 15, extend: false, scene: 1 },
                { duration: 10, extend: true, scene: 1 }
            ];
        }
        if (t === 30) {
            return [
                { duration: 15, extend: false, scene: 1 },
                { duration: 8, extend: true, scene: 1 },
                { duration: 7, extend: true, scene: 1 }
            ];
        }
        // 45s 2-scene commercial: Scene 1 (23s) + Scene 2 (22s), stitched via FFmpeg if installed
        return [
            { duration: 15, extend: false, scene: 1 },
            { duration: 8, extend: true, scene: 1 },
            { duration: 15, extend: false, scene: 2, freshScene: true },
            { duration: 7, extend: true, scene: 2 }
        ];
    }

    function saHandleAiStepSuccess(res) {
        var pipe = saAiPipeline;
        if (!pipe) {
            saSetAiVideoBusy(false);
            saShowAiVideoResult(res.url, res.filename, res.interaction_id || '', res.duration_sec || 0);
            $('#sa_ai_vid_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>Cinematic AI Video Ready: <code>' + (res.filename || 'ai_video.mp4') + '</code></span>');
            alert_float('success', 'Real AI Cinematic Video finished rendering!');
            return;
        }

        var step = pipe.steps[pipe.index];
        pipe.sceneDuration += parseInt(step.duration || 0, 10);
        pipe.totalDone += parseInt(step.duration || 0, 10);
        pipe.lastUrl = res.url;
        pipe.lastInteractionId = res.interaction_id || '';
        pipe.sceneUrls[step.scene] = res.url;

        // Immediately expose latest valid render in preview
        saShowAiVideoResult(res.url, res.filename, pipe.lastInteractionId, pipe.sceneDuration);

        if (pipe.index + 1 < pipe.steps.length) {
            pipe.index += 1;
            var nextStep = pipe.steps[pipe.index];
            if (nextStep.freshScene) {
                pipe.sceneDuration = 0;
                pipe.lastInteractionId = '';
            }
            saRunNextAiPipelineStep();
            return;
        }

        // All Omni steps finished; check if multi-scene stitch (>30s) is needed
        var orderedScenes = [];
        if (pipe.sceneUrls[1]) orderedScenes.push(pipe.sceneUrls[1]);
        if (pipe.sceneUrls[2]) orderedScenes.push(pipe.sceneUrls[2]);

        if (orderedScenes.length >= 2) {
            $('#sa_ai_vid_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Combining ' + orderedScenes.length + ' extended scenes (~' + pipe.totalDone + 's) into one MP4...');
            $.post('<?php echo admin_url('social_analytics/stitch_ai_videos_ajax'); ?>', saBuildCsrfPayload({
                video_urls: orderedScenes
            }), function(sres) {
                if (typeof sres === 'string') { try { sres = JSON.parse(sres); } catch (e) {} }
                saSetAiVideoBusy(false);
                if (sres && sres.success && sres.url) {
                    saShowAiVideoResult(sres.url, sres.filename, '', pipe.totalDone);
                    $('#sa_ai_vid_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>' + pipe.totalDone + 's Multi-Scene AI Video Ready: <code>' + (sres.filename || 'commercial.mp4') + '</code></span>');
                    alert_float('success', sres.message || ('Combined ' + pipe.totalDone + 's commercial!'));
                } else {
                    var warn = (sres && sres.message) ? sres.message : 'Clips saved separately.';
                    $('#sa_ai_vid_status').html('<span class="text-warning"><i class="fa fa-info-circle mright5"></i>' + $('<div/>').text(warn).html() + '</span>');
                    alert_float('warning', warn);
                }
                saAiPipeline = null;
            });
            return;
        }

        saSetAiVideoBusy(false);
        $('#sa_ai_vid_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>' + pipe.totalDone + 's Cinematic AI Video Ready: <code>' + (res.filename || 'ai_video.mp4') + '</code></span>');
        alert_float('success', pipe.totalDone + 's AI Cinematic Video finished rendering!');
        saAiPipeline = null;
    }

    function saPollAiVideoJob(interactionId, tries) {
        if (tries > 72) {
            saAiPipeline = null;
            saSetAiVideoBusy(false);
            $('#sa_ai_vid_status').html('<span class="text-danger">Timed out waiting for Gemini Omni video after 6 minutes.</span>');
            return;
        }
        $.post('<?php echo admin_url('social_analytics/poll_ai_video_ajax'); ?>', saBuildCsrfPayload({
            interaction_id: interactionId
        }), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            if (res && res.success && res.status === 'completed' && res.url) {
                saHandleAiStepSuccess(res);
            } else if (res && res.success && (res.status === 'in_progress' || res.status === 'queued')) {
                var prefix = saAiPipeline ? ('Part ' + (saAiPipeline.index + 1) + '/' + saAiPipeline.steps.length + ': ') : '';
                $('#sa_ai_vid_status').html('<i class="fa fa-spinner fa-spin mright5"></i>' + prefix + 'Rendering cinematic AI video (' + res.status + ', check #' + (tries + 1) + ')... Please keep this tab open.');
                saAiVideoPollTimer = setTimeout(function() {
                    saPollAiVideoJob(interactionId, tries + 1);
                }, 5000);
            } else {
                var partialNote = (saAiPipeline && saAiPipeline.lastUrl) ? ' (Earlier ' + saAiPipeline.sceneDuration + 's clip is preserved in preview.)' : '';
                saAiPipeline = null;
                saSetAiVideoBusy(false);
                var msg = ((res && res.message) ? res.message : 'AI video rendering failed.') + partialNote;
                $('#sa_ai_vid_status').html('<span class="text-danger">' + $('<div/>').text(msg).html() + '</span>');
                alert_float('danger', msg);
            }
        });
    }

    function saRunNextAiPipelineStep() {
        var pipe = saAiPipeline;
        if (!pipe) return;
        var step = pipe.steps[pipe.index];
        var stepNum = pipe.index + 1;
        var totalSteps = pipe.steps.length;

        var stepPrompt = pipe.basePrompt;
        if (step.extend) {
            stepPrompt = 'Continue this video seamlessly without cutting away, smoothly advancing the story, motion, and closing action: ' + pipe.basePrompt;
        } else if (step.freshScene) {
            stepPrompt = 'Second commercial scene continuing the same brand aesthetic, lighting, and tone — highlight clear product results and confident call to action: ' + pipe.basePrompt;
        }

        saSetAiVideoBusy(true, 'Part ' + stepNum + '/' + totalSteps + '...');
        $('#sa_ai_vid_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Part ' + stepNum + '/' + totalSteps + ': ' + (step.extend ? ('Extending +' + step.duration + 's...') : ('Generating ' + step.duration + 's base scene...')));

        var payload = {
            prompt: stepPrompt,
            aspect_ratio: pipe.aspectRatio,
            duration: step.duration,
            resolution: pipe.resolution,
            reference_image_url: step.extend ? '' : pipe.refImage,
            previous_interaction_id: step.extend ? pipe.lastInteractionId : ''
        };

        $.post('<?php echo admin_url('social_analytics/start_ai_video_ajax'); ?>', saBuildCsrfPayload(payload), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            if (res && res.success && res.status === 'completed' && res.url) {
                saHandleAiStepSuccess(res);
            } else if (res && res.success && res.interaction_id) {
                saPollAiVideoJob(res.interaction_id, 0);
            } else {
                var partialNote = pipe.lastUrl ? ' (Earlier ' + pipe.sceneDuration + 's clip is preserved in preview.)' : '';
                saAiPipeline = null;
                saSetAiVideoBusy(false);
                var msg = ((res && res.message) ? res.message : 'Could not start AI video step.') + partialNote;
                $('#sa_ai_vid_status').html('<span class="text-danger">' + $('<div/>').text(msg).html() + '</span>');
                alert_float('danger', msg);
            }
        });
    }

    function saStartAiVideoGeneration() {
        var prompt = $.trim($('#sa_ai_vid_prompt').val());
        if (!prompt) {
            alert_float('warning', 'Write a cinematic prompt or click "AI Director" first.');
            return;
        }
        if (saAiVideoPollTimer) {
            clearTimeout(saAiVideoPollTimer);
            saAiVideoPollTimer = null;
        }
        var targetSec = parseInt($('#sa_ai_vid_duration').val() || '8', 10);
        saAiPipeline = {
            basePrompt: prompt,
            aspectRatio: $('#sa_ai_vid_aspect').val(),
            resolution: $('#sa_ai_vid_resolution').val(),
            refImage: $.trim($('#sa_ai_vid_ref_image').val()),
            steps: saBuildAiVideoPlan(targetSec),
            index: 0,
            sceneDuration: 0,
            totalDone: 0,
            lastUrl: '',
            lastInteractionId: '',
            sceneUrls: {}
        };
        saRunNextAiPipelineStep();
    }

    function saExtendLastAiVideo() {
        if (!saLastAiInteractionId) {
            alert_float('warning', 'Generate a cinematic clip first before extending it.');
            return;
        }
        var rem = Math.max(0, 30 - saLastAiTotalSec);
        if (rem < 3) {
            alert_float('warning', 'This video already reached the 30s continuous Gemini Omni limit. Select 45s or attach another scene.');
            return;
        }
        if (saAiVideoPollTimer) {
            clearTimeout(saAiVideoPollTimer);
            saAiVideoPollTimer = null;
        }
        var addSec = Math.min(rem, Math.max(3, parseInt($('#sa_ai_vid_extend_sec').val() || '10', 10)));
        var extPrompt = $.trim($('#sa_ai_vid_extend_prompt').val()) || 'Continue the scene smoothly with engaging motion, smiling reactions, and confident closing framing.';
        saAiPipeline = {
            basePrompt: extPrompt,
            aspectRatio: $('#sa_ai_vid_aspect').val(),
            resolution: $('#sa_ai_vid_resolution').val(),
            refImage: '',
            steps: [{ duration: addSec, extend: true, scene: 1 }],
            index: 0,
            sceneDuration: saLastAiTotalSec,
            totalDone: saLastAiTotalSec,
            lastUrl: saLastAiVideoUrl,
            lastInteractionId: saLastAiInteractionId,
            sceneUrls: { 1: saLastAiVideoUrl }
        };
        saRunNextAiPipelineStep();
    }

    function saAttachGeneratedAiVideo() {
        if (!saLastAiVideoUrl) return;
        saAddMediaItem(saLastAiVideoUrl, 'video', false);
        var fmt = $('#sa_ai_vid_aspect').val() === '9:16' ? 'reel' : 'video';
        $('#sa_post_type').val(fmt).selectpicker('refresh');
        saUpdateFormatHint();
        $('html, body').animate({ scrollTop: $('#sa-publisher-form').offset().top - 80 }, 350);
        alert_float('success', 'Cinematic AI Video attached to Post Composer!');
    }

    function saSetAudioTrack(url, msg) {
        $('#sa_audio_url').val(url || '');
        if (url) {
            $('#sa_audio_player').attr('src', url).removeClass('hide');
        } else {
            $('#sa_audio_player').addClass('hide').removeAttr('src');
        }
        if (msg) {
            $('#sa_audio_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>' + $('<div/>').text(msg).html() + '</span>');
        }
    }

    function saUploadSeparateAudio(input) {
        var files = input.files;
        if (!files || !files.length) return;
        var fd = new FormData();
        fd.append('media_files[]', files[0]);
        <?php if ($this->security->get_csrf_token_name()) { ?>
        var csrfName = '<?php echo $this->security->get_csrf_token_name(); ?>';
        var domToken = $('#sa-publisher-form input[name="' + csrfName + '"]').first().val() || $('input[name="' + csrfName + '"]').first().val();
        fd.append(csrfName, domToken || '<?php echo $this->security->get_csrf_hash(); ?>');
        <?php } ?>
        $('#sa_upload_audio_btn').prop('disabled', true);
        $('#sa_audio_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Uploading audio/video file...');
        $.ajax({
            url: '<?php echo admin_url('social_analytics/upload_composer_media_ajax'); ?>',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                $('#sa_upload_audio_btn').prop('disabled', false);
                input.value = '';
                if (res && res.success && res.files && res.files.length) {
                    var f = res.files[0];
                    if (f.kind === 'video') {
                        // Try server FFmpeg audio extraction cleanly; if not installed keep URL for browser WebAudio extractor
                        $.post('<?php echo admin_url('social_analytics/spool_audio_asset_ajax'); ?>', saBuildCsrfPayload({
                            url: f.url,
                            label: 'tiktok_clip'
                        }), function(sres) {
                            if (typeof sres === 'string') { try { sres = JSON.parse(sres); } catch (e) {} }
                            var chosen = (sres && sres.success && sres.url) ? sres.url : f.url;
                            saSetAudioTrack(chosen, 'Audio loaded from clip (' + f.filename + '). Click "Mix Audio Into Attached Video / Poster" to bake sound in.');
                            alert_float('success', 'Uploaded clip audio source!');
                        });
                    } else {
                        saSetAudioTrack(f.url, 'Uploaded audio track: ' + f.filename);
                        alert_float('success', 'Audio track attached!');
                    }
                } else {
                    var err = (res && res.message) ? res.message : 'Upload failed.';
                    $('#sa_audio_status').html('<span class="text-danger">' + $('<div/>').text(err).html() + '</span>');
                    alert_float('danger', err);
                }
            },
            error: function() {
                $('#sa_upload_audio_btn').prop('disabled', false);
                input.value = '';
                $('#sa_audio_status').html('<span class="text-danger">Upload request failed.</span>');
            }
        });
    }

    function saSpoolRemoteAudio() {
        var u = $.trim($('#sa_audio_url').val());
        if (!u) {
            alert_float('warning', 'Paste a direct .mp3/.wav/.mp4 URL first.');
            return;
        }
        $('#sa_spool_audio_btn').prop('disabled', true);
        $('#sa_audio_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Spooling media onto server...');
        $.post('<?php echo admin_url('social_analytics/spool_audio_asset_ajax'); ?>', saBuildCsrfPayload({
            url: u,
            label: 'spooled_audio'
        }), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            $('#sa_spool_audio_btn').prop('disabled', false);
            if (res && res.success && res.url) {
                saSetAudioTrack(res.url, res.message || 'Audio spooled!');
                alert_float('success', res.message || 'Audio cached locally.');
            } else {
                var msg = (res && res.message) ? res.message : 'Could not spool audio from URL.';
                $('#sa_audio_status').html('<span class="text-danger">' + $('<div/>').text(msg).html() + '</span>');
                alert_float('warning', msg);
            }
        });
    }

    function saGenerateAiMusicTrack() {
        var vibe = $.trim($('#sa_ai_music_prompt').val()) || 'Upbeat modern commercial Afrobeats groove with clean warm synth bass';
        $('#sa_gen_music_btn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
        $('#sa_audio_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Generating custom AI soundtrack via Gemini Lyria (~15-30s)...');
        $.post('<?php echo admin_url('social_analytics/generate_ai_music_ajax'); ?>', saBuildCsrfPayload({
            prompt: vibe
        }), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            $('#sa_gen_music_btn').prop('disabled', false).html('<i class="fa fa-magic mright5"></i>AI Music');
            if (res && res.success && res.url) {
                saSetAudioTrack(res.url, res.message || ('Generated AI music (' + (res.filename || 'track.mp3') + ')'));
                alert_float('success', res.message || 'AI background music generated!');
            } else {
                var err = (res && res.message) ? res.message : 'AI music generation failed.';
                $('#sa_audio_status').html('<span class="text-danger">' + $('<div/>').text(err).html() + '</span>');
                alert_float('danger', err);
            }
        });
    }

    function saSearchInstagramAudio() {
        var accId = $('#sa-publisher-form input[name="account_ids[]"]:checked').first().val() || 0;
        var btn = $('#sa_ig_audio_search_btn');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mright5"></i>Searching...');
        $.post('<?php echo admin_url('social_analytics/search_instagram_audio_ajax'); ?>', saBuildCsrfPayload({
            account_id: accId,
            query: $.trim($('#sa_ig_audio_query').val()),
            audio_type: $('#sa_ig_audio_type').val()
        }), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            btn.prop('disabled', false).html('<i class="fa fa-search mright5"></i>Load / Trending IG Audio');
            var box = $('#sa_ig_audio_results');
            box.empty().removeClass('hide');
            if (res && res.success && res.tracks && res.tracks.length) {
                $.each(res.tracks, function(_, tr) {
                    var row = $('<div style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px; border-bottom:1px solid #f1f5f9;"></div>');
                    var meta = $('<div style="min-width:0; flex:1;"></div>');
                    meta.append($('<div class="small bold" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>').text(tr.title + ' — ' + tr.artist + (tr.duration_sec ? (' (' + tr.duration_sec + 's)') : '')));
                    if (tr.download_url) {
                        meta.append($('<audio controls preload="none" style="height:26px; width:100%; max-width:260px; margin-top:3px;"></audio>').attr('src', tr.download_url));
                    }
                    var btns = $('<div style="display:flex; gap:4px; flex-shrink:0;"></div>');
                    var bIg = $('<button type="button" class="btn btn-primary btn-xs">Use on IG Reel</button>').on('click', function() {
                        $('#sa_ig_audio_id').val(tr.audio_id);
                        $('#sa_ig_audio_title').val(tr.title);
                        $('#sa_ig_audio_artist').val(tr.artist);
                        $('#sa_ig_audio_selected_label').text(tr.title + ' — ' + tr.artist);
                        $('#sa_ig_audio_selected_box').removeClass('hide');
                        $('#sa_post_type').val('reel').selectpicker('refresh');
                        saUpdateFormatHint();
                        alert_float('success', 'Instagram Reel audio attached: ' + tr.title);
                    });
                    btns.append(bIg);
                    if (tr.download_url) {
                        var bAll = $('<button type="button" class="btn btn-success btn-xs" title="Cache this audio track locally to mix into videos for LinkedIn/FB/TikTok">Use for All</button>').on('click', function() {
                            $('#sa_audio_url').val(tr.download_url);
                            saSpoolRemoteAudio();
                        });
                        btns.append(bAll);
                    }
                    row.append(meta).append(btns);
                    box.append(row);
                });
            } else {
                var err = (res && res.message) ? res.message : 'No Instagram tracks returned.';
                box.html('<div class="small text-danger" style="padding:6px;">' + $('<div/>').text(err).html() + '</div>');
            }
        });
    }

    function saClearInstagramAudio() {
        $('#sa_ig_audio_id, #sa_ig_audio_title, #sa_ig_audio_artist').val('');
        $('#sa_ig_audio_selected_box').addClass('hide');
    }

    function saMixAudioIntoAttachedMedia() {
        var audioUrl = $.trim($('#sa_audio_url').val());
        var mediaUrl = saMediaTray.length ? saMediaTray[0].url : $.trim($('#sa_media_url').val());
        if (!mediaUrl) {
            alert_float('warning', 'Attach an Image Poster or Video first in Composer.');
            return;
        }
        if (!audioUrl) {
            alert_float('warning', 'Upload, generate (AI Music), or spool an audio track first.');
            return;
        }
        var audioVol = parseInt($('#sa_ig_audio_volume').val() || '80', 10);
        var videoVol = parseInt($('#sa_ig_video_volume').val() || '100', 10);
        var btn = $('#sa_mix_audio_video_btn');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mright5"></i>Mixing...');
        $('#sa_audio_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Merging audio track into media...');

        $.post('<?php echo admin_url('social_analytics/mux_video_audio_ajax'); ?>', saBuildCsrfPayload({
            media_url: mediaUrl,
            audio_url: audioUrl,
            audio_volume: audioVol,
            video_volume: videoVol
        }), function(res) {
            if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) {} }
            if (res && res.success && res.url) {
                btn.prop('disabled', false).html('<i class="fa fa-sliders mright5"></i>Mix Audio Into Attached Video / Poster');
                saMediaTray = [{ url: res.url, kind: 'video' }];
                $('#sa_media_url').val(res.url);
                saSyncMediaTrayInputs();
                $('#sa_post_type').val('reel').selectpicker('refresh');
                saUpdateFormatHint();
                $('#sa_audio_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>' + res.message + '</span>');
                alert_float('success', res.message);
            } else if (res && res.use_browser_mixer) {
                saBrowserMixMediaWithAudio(mediaUrl, audioUrl, audioVol, videoVol, function() {
                    btn.prop('disabled', false).html('<i class="fa fa-sliders mright5"></i>Mix Audio Into Attached Video / Poster');
                });
            } else {
                btn.prop('disabled', false).html('<i class="fa fa-sliders mright5"></i>Mix Audio Into Attached Video / Poster');
                var err = (res && res.message) ? res.message : 'Mixing failed.';
                $('#sa_audio_status').html('<span class="text-danger">' + $('<div/>').text(err).html() + '</span>');
                alert_float('danger', err);
            }
        });
    }

    function saBrowserMixMediaWithAudio(mediaUrl, audioUrl, audioVol, videoVol, onDone) {
        if (typeof MediaRecorder === 'undefined' || (!window.AudioContext && !window.webkitAudioContext)) {
            $('#sa_audio_status').html('<span class="text-danger">Your browser cannot mix audio/video locally and FFmpeg is not installed on the server.</span>');
            if (onDone) onDone();
            return;
        }
        var isImg = !/\.(mp4|mov|m4v|webm|avi)(\?|$)/i.test(mediaUrl);
        var AudioCtx = window.AudioContext || window.webkitAudioContext;
        var actx = new AudioCtx();
        var canvas = document.createElement('canvas');
        canvas.width = 720;
        canvas.height = 1280;
        var ctx = canvas.getContext('2d');

        $('#sa_audio_status').html('<i class="fa fa-spinner fa-spin mright5"></i>Decoding audio &amp; preparing browser mixer (up to 12s)...');
        fetch(audioUrl).then(function(r) {
            if (!r.ok) throw new Error('Audio URL could not be fetched directly; click Spool Audio first.');
            return r.arrayBuffer();
        }).then(function(buf) {
            return actx.decodeAudioData(buf);
        }).then(function(decodedAudio) {
            var dest = actx.createMediaStreamDestination();
            var srcNode = actx.createBufferSource();
            srcNode.buffer = decodedAudio;
            srcNode.loop = true;
            var gain = actx.createGain();
            gain.gain.value = Math.max(0.05, Math.min(1.5, audioVol / 100));
            srcNode.connect(gain).connect(dest);

            var finishUpload = function(chunks, ext) {
                var blob = new Blob(chunks, { type: ext === 'mp4' ? 'video/mp4' : 'video/webm' });
                var reader = new FileReader();
                reader.onloadend = function() {
                    $.post('<?php echo admin_url('social_analytics/upload_generated_media_ajax'); ?>', saBuildCsrfPayload({
                        data_url: reader.result,
                        media_type: 'video'
                    }), function(up) {
                        if (typeof up === 'string') { try { up = JSON.parse(up); } catch (e) {} }
                        try { actx.close(); } catch (e) {}
                        if (up && up.success && up.url) {
                            saMediaTray = [{ url: up.url, kind: 'video' }];
                            $('#sa_media_url').val(up.url);
                            saSyncMediaTrayInputs();
                            $('#sa_post_type').val('reel').selectpicker('refresh');
                            saUpdateFormatHint();
                            $('#sa_audio_status').html('<span class="text-success"><i class="fa fa-check-circle mright5"></i>Mixed Audio+Video attached: <code>' + up.filename + '</code></span>');
                            alert_float('success', 'Mixed video with audio attached to Composer!');
                        } else {
                            $('#sa_audio_status').html('<span class="text-danger">Failed saving mixed video.</span>');
                        }
                        if (onDone) onDone();
                    });
                };
                reader.readAsDataURL(blob);
            };

            var mime = MediaRecorder.isTypeSupported('video/mp4;codecs=avc1,mp4a.40.2')
                ? 'video/mp4;codecs=avc1,mp4a.40.2'
                : (MediaRecorder.isTypeSupported('video/webm;codecs=vp8,opus') ? 'video/webm;codecs=vp8,opus' : 'video/webm');
            var ext = mime.indexOf('mp4') !== -1 ? 'mp4' : 'webm';

            var runMixLoop = function(drawFn, durationMs) {
                var stream = new MediaStream(canvas.captureStream(30).getVideoTracks().concat(dest.stream.getAudioTracks()));
                var chunks = [];
                var rec = new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: 2500000 });
                rec.ondataavailable = function(e) { if (e.data && e.data.size > 0) chunks.push(e.data); };
                rec.onstop = function() { finishUpload(chunks, ext); };
                srcNode.start(0);
                rec.start(200);
                var startTs = Date.now();
                var iv = setInterval(function() {
                    var el = Date.now() - startTs;
                    drawFn(Math.min(1, el / durationMs));
                    if (el >= durationMs) {
                        clearInterval(iv);
                        try { srcNode.stop(); } catch (e) {}
                        if (rec.state === 'recording') rec.stop();
                    }
                }, 33);
            };

            if (isImg) {
                var img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = function() {
                    canvas.width = 1080;
                    canvas.height = 1080;
                    var durMs = Math.min(12000, Math.max(5000, Math.round(decodedAudio.duration * 1000)));
                    runMixLoop(function(p) {
                        var scale = 1.0 + p * 0.08;
                        var dw = canvas.width * scale, dh = canvas.height * scale;
                        ctx.fillStyle = '#0f172a';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);
                        ctx.drawImage(img, (canvas.width - dw) / 2, (canvas.height - dh) / 2, dw, dh);
                    }, durMs);
                };
                img.onerror = function() {
                    $('#sa_audio_status').html('<span class="text-danger">Could not render poster image in browser mixer.</span>');
                    if (onDone) onDone();
                };
                img.src = mediaUrl;
            } else {
                var vid = document.createElement('video');
                vid.crossOrigin = 'anonymous';
                vid.muted = (videoVol <= 5);
                vid.playsInline = true;
                vid.onloadedmetadata = function() {
                    canvas.width = vid.videoWidth || 720;
                    canvas.height = vid.videoHeight || 1280;
                    var durMs = Math.min(15000, Math.max(4000, Math.round((vid.duration || 8) * 1000)));
                    vid.play();
                    runMixLoop(function() {
                        ctx.drawImage(vid, 0, 0, canvas.width, canvas.height);
                    }, durMs);
                };
                vid.onerror = function() {
                    $('#sa_audio_status').html('<span class="text-danger">Could not decode video in browser mixer.</span>');
                    if (onDone) onDone();
                };
                vid.src = mediaUrl;
            }
        }).catch(function(err) {
            try { actx.close(); } catch (e) {}
            $('#sa_audio_status').html('<span class="text-danger">' + $('<div/>').text(err.message || 'Audio mix error').html() + '</span>');
            if (onDone) onDone();
        });
    }

    $(function() {
        $('#sa_post_caption').on('input keyup', saUpdateCharCounter);
        saUpdateCharCounter();
        saUpdateFormatHint();
        saDrawPosterCanvas();
        saRenderSceneList();
        saDrawVideoFrame(0, 1, 0.25);
    });
</script>
</body>
</html>

