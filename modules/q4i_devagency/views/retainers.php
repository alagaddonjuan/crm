<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_devagency/partials/mode_banner', ['active_nav' => 'retainers']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-rotate text-success"></i> Create Monthly Care Plan</h4>
                        <?= form_open(admin_url('q4i_devagency/save_retainer')); ?>
                            <div class="form-group">
                                <label>Client *</label>
                                <select name="agency_client_id" class="form-control" required>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->company_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Care Plan Title *</label><input type="text" name="plan_name" value="Pro Web Care &amp; Security Retainer" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Monthly Fee</label><input type="number" step="0.01" name="monthly_fee" value="150000" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Included Hours</label><input type="number" step="0.5" name="included_hours" value="10" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Overage Rate / Hr</label><input type="number" step="0.01" name="overage_hourly_rate" value="20000" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Next Cycle Date</label><input type="date" name="next_billing_date" value="<?= date('Y-m-d', strtotime('+30 days')); ?>" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-success btn-block">Start Retainer Plan</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Active Care Plans &amp; Support Hours</h4>
                        <?php if (empty($retainers)) : ?>
                            <p class="text-muted text-center">No retainer care plans created yet.</p>
                        <?php endif; ?>
                        <?php foreach ($retainers as $rt) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;margin-bottom:12px;">
                                <div class="tw-flex tw-justify-between tw-items-start">
                                    <div>
                                        <strong><?= html_escape($rt->plan_name); ?></strong> (<?= html_escape($rt->retainer_code); ?>)<br>
                                        <small class="text-muted"><?= html_escape($rt->company_name); ?> · Monthly: <?= q4i_devagency_money($rt->monthly_fee); ?> · Next Billing: <?= html_escape($rt->next_billing_date); ?></small>
                                    </div>
                                    <a href="<?= admin_url('q4i_devagency/bill_retainer/' . (int) $rt->id); ?>" class="btn btn-primary btn-xs">Generate Cycle Invoice</a>
                                </div>
                                <div class="tw-mt-2 small">
                                    Used: <strong><?= (float) $rt->hours_used; ?>h</strong> / <?= (float) $rt->included_hours; ?>h included
                                    <?php if ($rt->overage_hours > 0) : ?>
                                        · <span class="text-danger">Overage: <?= (float) $rt->overage_hours; ?>h (+<?= q4i_devagency_money($rt->overage_amount); ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <?= form_open(admin_url('q4i_devagency/log_work'), ['style' => 'margin-top:8px;']); ?>
                                    <input type="hidden" name="retainer_id" value="<?= (int) $rt->id; ?>">
                                    <div class="row">
                                        <div class="col-md-7"><input type="text" name="task_summary" class="form-control input-sm" placeholder="Task completed (e.g., Security patch + SEO audit)" required></div>
                                        <div class="col-md-3"><input type="number" step="0.25" name="hours_logged" value="1.5" class="form-control input-sm" required></div>
                                        <div class="col-md-2"><button type="submit" class="btn btn-default btn-sm btn-block">Log Hrs</button></div>
                                    </div>
                                <?= form_close(); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
