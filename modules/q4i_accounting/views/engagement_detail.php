<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'engagements']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-top:3px solid #1E293B;">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
                            <div>
                                <h3 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= html_escape($engagement->title); ?> <small class="text-muted">(<?= html_escape($engagement->engagement_code); ?>)</small></h3>
                                <p class="tw-mb-0 text-muted">Entity: <strong><?= html_escape($engagement->entity_name); ?></strong> · Partner: <?= html_escape($engagement->lead_partner); ?> · Fee: <?= q4i_accounting_money($engagement->fee_amount); ?> (<?= html_escape(strtoupper($engagement->payment_status)); ?>)</p>
                            </div>
                            <a href="<?= site_url('tax/portal/' . $engagement->portal_token); ?>" target="_blank" class="btn btn-info btn-sm">
                                <i class="fa fa-qrcode"></i> Client PBC Upload Portal
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Request PBC Document / Add Workpaper</h4>
                        <?= form_open(admin_url('q4i_accounting/add_workpaper')); ?>
                            <input type="hidden" name="engagement_id" value="<?= (int) $engagement->id; ?>">
                            <div class="form-group"><label>Workpaper Ref *</label><input type="text" name="ref_code" value="WP-A10" class="form-control" required></div>
                            <div class="form-group"><label>Audit Area / Schedule Title *</label><input type="text" name="title" placeholder="Cash &amp; Bank Statements (12 Months)" class="form-control" required></div>
                            <div class="form-group"><label>PBC Instructions for Client</label><textarea name="pbc_request_notes" rows="2" class="form-control" placeholder="Upload signed bank confirmations and Zenith/GTB PDFs"></textarea></div>
                            <button type="submit" class="btn btn-primary btn-block">Add PBC Request</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Audit Workpapers &amp; Maker-Checker Sign-Off</h4>
                        <table class="table table-striped">
                            <thead>
                                <tr><th>Ref / Schedule</th><th>Client PBC Upload</th><th>Stage</th><th>Maker-Checker Action</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($engagement->workpapers)) : ?>
                                    <tr><td colspan="4" class="text-center text-muted">No PBC requests or audit workpapers added yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($engagement->workpapers as $wp) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($wp->ref_code); ?>: <?= html_escape($wp->title); ?></strong><br><small class="text-muted"><?= html_escape($wp->pbc_request_notes); ?></small></td>
                                        <td>
                                            <?php if (!empty($wp->uploaded_file_url)) : ?>
                                                <a href="<?= html_escape($wp->uploaded_file_url); ?>" target="_blank" class="btn btn-default btn-xs">Download Client File</a>
                                            <?php else : ?>
                                                <span class="text-muted small">Awaiting Client Upload</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="label label-<?= $wp->review_stage === 'partner_signed' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($wp->review_stage)); ?></span>
                                            <?php if (!empty($wp->partner_signed_by)) : ?><br><small class="text-success">Signed: <?= html_escape($wp->partner_signed_by); ?></small><?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($wp->review_stage === 'pbc_pending' || $wp->review_stage === 'client_submitted') : ?>
                                                <a href="<?= admin_url('q4i_accounting/review_workpaper/' . (int) $wp->id . '/' . (int) $engagement->id . '/prepared'); ?>" class="btn btn-info btn-xs">Mark Prepared</a>
                                            <?php endif; ?>
                                            <?php if ($wp->review_stage !== 'partner_signed' && $wp->review_stage !== 'pbc_pending') : ?>
                                                <a href="<?= admin_url('q4i_accounting/review_workpaper/' . (int) $wp->id . '/' . (int) $engagement->id . '/partner_signed'); ?>" class="btn btn-success btn-xs">Partner Sign-Off</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
