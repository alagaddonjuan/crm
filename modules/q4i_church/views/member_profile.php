<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_church/partials/mode_banner', ['active_nav' => 'members']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-top:3px solid #7C3AED;">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
                            <div>
                                <h3 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= html_escape($member->full_name); ?> <small class="text-muted">(<?= html_escape($member->member_code); ?>)</small></h3>
                                <p class="tw-mb-0 text-muted">
                                    Stage: <strong><?= html_escape(ucwords(str_replace('_', ' ', $member->membership_stage))); ?></strong> ·
                                    Campus: <?= html_escape($member->campus_name); ?> ·
                                    Cell/Team: <?= html_escape($member->group_name ?: 'None'); ?>
                                </p>
                            </div>
                            <a href="<?= site_url('church/portal/' . $member->portal_token); ?>" target="_blank" class="btn btn-info btn-sm">
                                <i class="fa fa-qrcode"></i> Member Giving &amp; QR Portal
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Pastoral Care &amp; First-Timer Follow-Up</h4>
                        <?= form_open(admin_url('q4i_church/log_followup')); ?>
                            <input type="hidden" name="member_id" value="<?= (int) $member->id; ?>">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contact Channel</label>
                                        <select name="channel" class="form-control">
                                            <option value="Phone / WhatsApp">Phone / WhatsApp</option>
                                            <option value="Home Visit">Home / Cell Visit</option>
                                            <option value="Pastoral Desk">Pastoral Counseling Desk</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Advance Stage To</label>
                                        <select name="new_stage" class="form-control">
                                            <option value="">-- Keep Current --</option>
                                            <option value="member">Assimilated Member</option>
                                            <option value="worker">Foundation School / Worker</option>
                                            <option value="minister">Minister</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group"><label>Care Notes *</label><textarea name="notes" rows="2" class="form-control" required></textarea></div>
                            <button type="submit" class="btn btn-primary">Record Follow-Up</button>
                        <?= form_close(); ?>

                        <hr>
                        <?php foreach ($member->followups as $fu) : ?>
                            <div class="small tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape(substr($fu->created_at, 0, 16)); ?></strong> (<?= html_escape($fu->channel); ?>): <?= html_escape($fu->notes); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Member Tithes, Pledges &amp; Statement</h4>
                        <?php foreach ($member->pledges as $pl) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:6px;padding:10px;margin-bottom:8px;">
                                <strong><?= html_escape($pl->campaign_name); ?></strong> (<?= (float) $pl->progress_pct; ?>% fulfilled)<br>
                                <small>Paid <?= q4i_church_money($pl->paid_amount); ?> / Target <?= q4i_church_money($pl->target_amount); ?></small>
                            </div>
                        <?php endforeach; ?>

                        <table class="table table-condensed table-striped tw-mt-3">
                            <thead><tr><th>Receipt</th><th>Category</th><th>Amount</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($member->giving as $gv) : ?>
                                    <tr>
                                        <td><?= html_escape($gv->receipt_code); ?></td>
                                        <td><?= html_escape($gv->giving_category); ?></td>
                                        <td><?= q4i_church_money($gv->amount); ?></td>
                                        <td><span class="label label-<?= $gv->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape($gv->payment_status); ?></span></td>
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
