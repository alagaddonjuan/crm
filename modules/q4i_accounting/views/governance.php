<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$canCreate  = is_admin() || staff_can('create', 'q4i_accounting');
$canCheck   = is_admin() || staff_can('check_review', 'q4i_accounting') || staff_can('edit', 'q4i_accounting');
$canApprove = is_admin() || staff_can('partner_approve', 'q4i_accounting');
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'governance']); ?>

            <!-- CAMA 2020 & Monthly Bookkeeping Scheduler -->
            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-calendar-check text-primary"></i> CAMA 2020 &amp; Deliverable Tracker</h4>
                        <?= form_open(admin_url('q4i_accounting/save_cama_task')); ?>
                            <div class="form-group">
                                <label>Client Entity *</label>
                                <select name="acc_client_id" class="selectpicker" data-width="100%" data-live-search="true" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->entity_name); ?> (<?= html_escape($cl->rc_number ?: $cl->entity_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Obligation / Practice Deliverable *</label>
                                <select name="obligation_type" class="form-control">
                                    <option value="CAMA 2020 Annual Return">CAMA 2020 CAC Annual Return</option>
                                    <option value="Monthly Bookkeeping Close">Monthly Bookkeeping &amp; Bank Rec</option>
                                    <option value="NRS VAT Input/Output Schedule">NRS Monthly VAT Schedule (21st)</option>
                                    <option value="2026 PAYE & 4% Dev Levy">PAYE &amp; 4% Development Levy Review</option>
                                    <option value="Audited Financial Statements">IFRS Statutory Audited Accounts</option>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Period *</label><input type="text" name="period_label" value="<?= date('M Y'); ?>" class="form-control" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Due Date *</label><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')); ?>" class="form-control" required></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block" <?= $canCreate ? '' : 'disabled'; ?>>Add Governance Obligation</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Maker-Checker-Approver CAMA Pipeline -->
            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Firm-Wide CAMA 2020 &amp; Peer-Review Queue</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Entity &amp; CAC</th><th>Deliverable &amp; Period</th><th>Due Date</th><th>Review Stage</th><th>Advance Workflow</th></tr></thead>
                                <tbody>
                                    <?php if (empty($cama_tasks)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No CAMA 2020 or monthly review deliverables scheduled yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($cama_tasks as $t) : ?>
                                        <?php
                                        $cls = 'default';
                                        if ($t->status === 'filed' || $t->status === 'partner_approved') { $cls = 'success'; }
                                        elseif ($t->status === 'checking') { $cls = 'info'; }
                                        elseif ($t->status === 'making') { $cls = 'warning'; }
                                        ?>
                                        <tr>
                                            <td><strong><?= html_escape($t->entity_name); ?></strong><br><small class="text-muted">RC: <?= html_escape($t->rc_number ?: $t->entity_code); ?></small></td>
                                            <td><?= html_escape($t->obligation_type); ?><br><small class="text-muted"><?= html_escape($t->period_label); ?></small></td>
                                            <td><?= html_escape($t->due_date); ?></td>
                                            <td><span class="label label-<?= $cls; ?>"><?= html_escape(strtoupper($t->status)); ?></span></td>
                                            <td>
                                                <?php if ($t->status === 'not_started' && $canCreate) : ?>
                                                    <a href="<?= admin_url('q4i_accounting/advance_cama_task/' . (int) $t->id . '/making'); ?>" class="btn btn-xs btn-warning">Start Maker Prep</a>
                                                <?php elseif ($t->status === 'making' && $canCheck) : ?>
                                                    <a href="<?= admin_url('q4i_accounting/advance_cama_task/' . (int) $t->id . '/checking'); ?>" class="btn btn-xs btn-info">Senior Check</a>
                                                <?php elseif ($t->status === 'checking' && $canApprove) : ?>
                                                    <a href="<?= admin_url('q4i_accounting/advance_cama_task/' . (int) $t->id . '/partner_approved'); ?>" class="btn btn-xs btn-success">Partner Approve</a>
                                                <?php elseif ($t->status === 'partner_approved' && $canApprove) : ?>
                                                    <a href="<?= admin_url('q4i_accounting/advance_cama_task/' . (int) $t->id . '/filed'); ?>" class="btn btn-xs btn-primary">Mark Filed ✔</a>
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

            <!-- Immutable Audit Trail ("Black Box") -->
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                            <div>
                                <h4 class="tw-my-0 tw-font-bold"><i class="fa fa-shield-halved text-danger"></i> Immutable Audit Trail ("Black Box")</h4>
                                <small class="text-muted">Append-only chronological record logging User ID, IP Address, Action, Before-Value, and After-Value.</small>
                            </div>
                            <form method="get" class="form-inline">
                                <select name="client_id" class="form-control input-sm">
                                    <option value="0">All Client Entities</option>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>" <?= ((int) $cl->id === (int) $active_client_id) ? 'selected' : ''; ?>><?= html_escape($cl->entity_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="entity_table" class="form-control input-sm">
                                    <option value="">All Tables</option>
                                    <option value="q4i_acc_journals" <?= $entity_filter === 'q4i_acc_journals' ? 'selected' : ''; ?>>Journals</option>
                                    <option value="q4i_acc_periods" <?= $entity_filter === 'q4i_acc_periods' ? 'selected' : ''; ?>>Period Locks</option>
                                    <option value="q4i_acc_accounts" <?= $entity_filter === 'q4i_acc_accounts' ? 'selected' : ''; ?>>Accounts / COA</option>
                                    <option value="q4i_acc_cama_tasks" <?= $entity_filter === 'q4i_acc_cama_tasks' ? 'selected' : ''; ?>>CAMA Governance</option>
                                </select>
                                <button type="submit" class="btn btn-default btn-sm">Filter</button>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-condensed">
                                <thead><tr><th>Timestamp</th><th>Actor &amp; IP</th><th>Table &amp; Record</th><th>Action</th><th>Before / After Snapshot</th></tr></thead>
                                <tbody>
                                    <?php if (empty($audit_logs)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No immutable audit events logged yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($audit_logs as $log) : ?>
                                        <tr>
                                            <td><small><?= html_escape($log->created_at); ?></small></td>
                                            <td><strong><?= html_escape($log->actor_name); ?></strong> (ID: <?= (int) $log->staff_id; ?>)<br><small class="text-muted">IP: <?= html_escape($log->ip_address); ?></small></td>
                                            <td><code><?= html_escape($log->entity_table); ?></code> #<?= (int) $log->entity_id; ?></td>
                                            <td><span class="label label-default"><?= html_escape(strtoupper($log->action)); ?></span></td>
                                            <td style="max-width:420px;">
                                                <?php if (!empty($log->before_json)) : ?>
                                                    <div class="small text-danger" style="word-break:break-all;"><strong>Before:</strong> <?= html_escape(mb_strimwidth($log->before_json, 0, 140, '...')); ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($log->after_json)) : ?>
                                                    <div class="small text-success" style="word-break:break-all;"><strong>After:</strong> <?= html_escape(mb_strimwidth($log->after_json, 0, 180, '...')); ?></div>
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
</div>
<?php init_tail(); ?>
</body>
</html>
