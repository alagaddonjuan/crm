<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_devagency/partials/mode_banner', ['active_nav' => 'projects']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-top:3px solid #6366F1;">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
                            <div>
                                <h3 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= html_escape($project->title); ?> <small class="text-muted">(<?= html_escape($project->project_code); ?>)</small></h3>
                                <p class="tw-mb-0 text-muted">
                                    Client: <strong><?= html_escape($project->company_name); ?></strong> · Stack: <?= html_escape($project->tech_stack); ?>
                                    <?php if (!empty($project->staging_url)) : ?> · <a href="<?= html_escape($project->staging_url); ?>" target="_blank">Open Staging</a><?php endif; ?>
                                    <?php if (!empty($project->production_url)) : ?> · <a href="<?= html_escape($project->production_url); ?>" target="_blank">Open Live</a><?php endif; ?>
                                </p>
                            </div>
                            <a href="<?= site_url('agency/portal/' . $project->portal_token); ?>" target="_blank" class="btn btn-info btn-sm">
                                <i class="fa fa-up-right-from-square"></i> Client Staging &amp; UAT Portal
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Milestones & UAT Sign-off -> Invoice -->
            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Project Milestones (Gated UAT Invoice Trigger)</h4>
                        <table class="table table-condensed table-striped">
                            <thead>
                                <tr>
                                    <th># / Deliverable</th>
                                    <th>Amount</th>
                                    <th>UAT &amp; Billing</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($project->milestones)) : ?>
                                    <tr><td colspan="4" class="text-center text-muted">No milestones added yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($project->milestones as $ms) : ?>
                                    <tr>
                                        <td>
                                            <strong>M<?= (int) $ms->milestone_order; ?>: <?= html_escape($ms->title); ?></strong><br>
                                            <small class="text-muted"><?= html_escape($ms->deliverables); ?> · Due <?= html_escape($ms->due_date); ?></small>
                                        </td>
                                        <td><?= q4i_devagency_money($ms->amount); ?></td>
                                        <td>
                                            <span class="label label-<?= $ms->uat_status === 'client_approved' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($ms->uat_status)); ?></span><br>
                                            <small class="text-muted"><?= html_escape($ms->payment_status); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($ms->uat_status !== 'client_approved') : ?>
                                                <a href="<?= admin_url('q4i_devagency/approve_milestone/' . (int) $ms->id . '/' . (int) $project->id); ?>" class="btn btn-success btn-xs">Mark Approved &amp; Bill</a>
                                            <?php elseif ((int) $ms->perfex_invoice_id > 0 && !empty($ms->invoice_hash)) : ?>
                                                <a href="<?= site_url('invoice/' . (int) $ms->perfex_invoice_id . '/' . $ms->invoice_hash); ?>" target="_blank" class="btn btn-default btn-xs">View Invoice</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <?= form_open(admin_url('q4i_devagency/add_milestone'), ['style' => 'border-top:1px solid #f1f5f9;padding-top:12px;']); ?>
                            <input type="hidden" name="project_id" value="<?= (int) $project->id; ?>">
                            <div class="row">
                                <div class="col-md-5"><input type="text" name="title" class="form-control input-sm" placeholder="Milestone Title *" required></div>
                                <div class="col-md-3"><input type="number" step="0.01" name="amount" class="form-control input-sm" placeholder="Amount"></div>
                                <div class="col-md-2"><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')); ?>" class="form-control input-sm"></div>
                                <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm btn-block">+ Add</button></div>
                            </div>
                        <?= form_close(); ?>
                    </div>
                </div>

                <!-- UAT Bug & QA Feedback Queue -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Staging UAT Bug Tracker (<?= count($project->bugs); ?>)</h4>
                        <table class="table table-condensed table-striped">
                            <thead>
                                <tr><th>Code / Issue</th><th>Severity</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($project->bugs)) : ?>
                                    <tr><td colspan="3" class="text-center text-muted">No UAT bugs reported yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($project->bugs as $bg) : ?>
                                    <tr>
                                        <td>
                                            <strong><?= html_escape($bg->bug_code); ?>: <?= html_escape($bg->title); ?></strong>
                                            <?php if (!empty($bg->description)) : ?><div class="small text-muted"><?= html_escape($bg->description); ?></div><?php endif; ?>
                                            <?php if (!empty($bg->screenshot_url)) : ?><a href="<?= html_escape($bg->screenshot_url); ?>" target="_blank" class="btn btn-default btn-xs">Screenshot</a><?php endif; ?>
                                        </td>
                                        <td><span class="label label-<?= $bg->severity === 'critical' ? 'danger' : 'info'; ?>"><?= html_escape($bg->severity); ?></span></td>
                                        <td>
                                            <?= form_open(admin_url('q4i_devagency/update_bug/' . (int) $bg->id . '/' . (int) $project->id)); ?>
                                                <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                                                    <?php foreach (['open', 'in_progress', 'fixed_in_staging', 'verified'] as $st) : ?>
                                                        <option value="<?= $st; ?>" <?= $bg->status === $st ? 'selected' : ''; ?>><?= ucwords(str_replace('_', ' ', $st)); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?= form_close(); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Anti-Scope-Creep Change Requests & Client Infra -->
            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold"><i class="fa fa-shield-halved text-warning"></i> Scope-Creep Change Requests</h4>
                        <?php foreach ($project->change_requests as $cr) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:6px;padding:10px;margin-bottom:8px;">
                                <div class="tw-flex tw-justify-between">
                                    <strong><?= html_escape($cr->cr_code); ?>: <?= html_escape($cr->title); ?></strong>
                                    <span class="label label-<?= $cr->status === 'approved' ? 'success' : 'warning'; ?>"><?= html_escape($cr->status); ?></span>
                                </div>
                                <div class="small text-muted tw-mb-1"><?= (float) $cr->extra_hours; ?> hrs · Quote: <strong><?= q4i_devagency_money($cr->fee_amount); ?></strong> (<?= html_escape($cr->payment_status); ?>)</div>
                                <?php if ($cr->status !== 'approved') : ?>
                                    <a href="<?= admin_url('q4i_devagency/approve_cr/' . (int) $cr->id . '/' . (int) $project->id); ?>" class="btn btn-success btn-xs">Approve &amp; Generate CR Invoice</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <?= form_open(admin_url('q4i_devagency/add_change_request')); ?>
                            <input type="hidden" name="project_id" value="<?= (int) $project->id; ?>">
                            <div class="form-group"><label>Out-of-Scope Feature *</label><input type="text" name="title" class="form-control input-sm" placeholder="e.g., Extra WhatsApp Webhook Integration" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Extra Hours</label><input type="number" step="0.5" name="extra_hours" value="4" class="form-control input-sm"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Quoted Fee</label><input type="number" step="0.01" name="fee_amount" value="75000" class="form-control input-sm"></div></div>
                            </div>
                            <button type="submit" class="btn btn-warning btn-sm btn-block">Quote Change Request</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold">Client Domains &amp; Encrypted Vault Summary</h4>
                        <?php foreach ($project->assets as $as) : ?>
                            <div class="small tw-mb-1"><strong><?= html_escape($as->asset_name); ?></strong> (<?= html_escape($as->asset_type); ?>) — Exp: <?= html_escape($as->expiry_date); ?></div>
                        <?php endforeach; ?>
                        <a href="<?= admin_url('q4i_devagency/vault?reveal=1'); ?>" class="btn btn-default btn-xs tw-mt-2">Open Credential Vault (<?= count($project->vault); ?> entries)</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
