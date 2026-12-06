<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_creator/partials/mode_banner', ['active_nav' => 'deals']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-top:3px solid #F59E0B;">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
                            <div>
                                <h3 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= html_escape($deal->campaign_title); ?> <small class="text-muted">(<?= html_escape($deal->deal_code); ?>)</small></h3>
                                <p class="tw-mb-0 text-muted">
                                    Brand: <strong><?= html_escape($deal->brand_name); ?></strong> · Creator: <?= html_escape($deal->creator_name); ?> · Value: <strong><?= q4i_creator_money($deal->deal_total); ?></strong> · Usage: <?= html_escape($deal->usage_rights_type); ?>
                                </p>
                            </div>
                            <div class="tw-flex tw-gap-2">
                                <?php if ((int) $deal->deposit_invoice_id <= 0 && (float) $deal->deposit_amount > 0) : ?>
                                    <a href="<?= admin_url('q4i_creator/issue_invoice/' . (int) $deal->id . '/deposit'); ?>" class="btn btn-primary btn-sm">Issue <?= (int) $deal->deposit_pct; ?>% Deposit Invoice</a>
                                <?php endif; ?>
                                <?php if ((int) $deal->balance_invoice_id <= 0 && (float) $deal->balance_amount > 0) : ?>
                                    <a href="<?= admin_url('q4i_creator/issue_invoice/' . (int) $deal->id . '/balance'); ?>" class="btn btn-success btn-sm">Issue Balance Invoice</a>
                                <?php endif; ?>
                                <a href="<?= site_url('creator/review/' . $deal->review_token); ?>" target="_blank" class="btn btn-info btn-sm">
                                    <i class="fa fa-qrcode"></i> Brand Cut-Review Portal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Deliverables, Draft Cuts &amp; Timestamped Feedback</h4>
                        <?php if (empty($deal->deliverables)) : ?>
                            <p class="text-muted small">No deliverables uploaded yet. Add a Reel, YouTube Cut, or UGC bundle on the right.</p>
                        <?php endif; ?>
                        <?php foreach ($deal->deliverables as $del) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;margin-bottom:10px;">
                                <div class="tw-flex tw-justify-between tw-items-center">
                                    <strong><?= html_escape($del->title); ?> (<?= html_escape($del->platform); ?>)</strong>
                                    <span class="label label-<?= $del->client_status === 'approved' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($del->client_status)); ?></span>
                                </div>
                                <div class="small text-muted tw-mb-2">Due <?= html_escape($del->due_date); ?> · Revisions: <?= (int) $del->revision_count; ?> / <?= (int) $del->max_revisions; ?></div>
                                <?php if (!empty($del->preview_url)) : ?><a href="<?= html_escape($del->preview_url); ?>" target="_blank" class="btn btn-default btn-xs">Open Video Link</a> <?php endif; ?>
                                <?php if (!empty($del->preview_file_url)) : ?><a href="<?= html_escape($del->preview_file_url); ?>" target="_blank" class="btn btn-default btn-xs">View Uploaded Cut</a> <?php endif; ?>
                                <?php if ($del->client_status !== 'approved') : ?>
                                    <a href="<?= admin_url('q4i_creator/approve_deliverable/' . (int) $del->id . '/' . (int) $deal->id); ?>" class="btn btn-success btn-xs">Mark Approved</a>
                                <?php endif; ?>
                                <?php if (!empty($del->revisions)) : ?>
                                    <div class="tw-mt-2" style="background:#f8fafc;padding:8px;border-radius:6px;">
                                        <div class="small tw-font-bold">Client Timecode Feedback:</div>
                                        <?php foreach ($del->revisions as $rev) : ?>
                                            <div class="small"><code>[<?= html_escape($rev->timecode); ?>]</code> <?= html_escape($rev->comment_text); ?> <span class="text-muted">— <?= html_escape($rev->author_name); ?></span></div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Upload Cut / Add Deliverable</h4>
                        <?= form_open_multipart(admin_url('q4i_creator/add_deliverable')); ?>
                            <input type="hidden" name="deal_id" value="<?= (int) $deal->id; ?>">
                            <div class="form-group"><label>Deliverable Title *</label><input type="text" name="title" placeholder="e.g., 60s Unboxing Reel Draft v1" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Platform</label>
                                        <select name="platform" class="form-control">
                                            <option value="Instagram">Instagram</option>
                                            <option value="YouTube">YouTube</option>
                                            <option value="TikTok">TikTok</option>
                                            <option value="Podcast / Audio">Podcast / Audio</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6"><div class="form-group"><label>Max Revisions</label><input type="number" name="max_revisions" value="2" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Unlisted Frame.io / Drive / YouTube URL</label><input type="url" name="preview_url" class="form-control"></div>
                            <div class="form-group"><label>Or Upload Preview Clip / Image</label><input type="file" name="preview_file" class="form-control"></div>
                            <button type="submit" class="btn btn-warning btn-block">Add Deliverable &amp; Notify Brand</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
