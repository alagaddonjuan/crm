<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_beauty/partials/mode_banner', ['active_nav' => 'calendar']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-calendar-plus text-primary"></i> Book Salon / Glam Appointment</h4>
                        <?= form_open(admin_url('q4i_beauty/create_appointment')); ?>
                            <div class="form-group">
                                <label>Existing Client (leave blank for New Client)</label>
                                <select name="client_id" class="selectpicker" data-width="100%" data-live-search="true">
                                    <option value="0">-- Quick Register Walk-In Below --</option>
                                    <?php foreach ($clients as $cl) : ?>
                                        <option value="<?= (int) $cl->id; ?>"><?= html_escape($cl->full_name); ?> (<?= html_escape($cl->beauty_code); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>New Client Name</label><input type="text" name="full_name" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Phone / WhatsApp</label><input type="text" name="phone" class="form-control"></div></div>
                            </div>
                            <div class="form-group">
                                <label>Beauty Service *</label>
                                <select name="service_id" class="form-control" required>
                                    <?php foreach ($services as $sv) : ?>
                                        <option value="<?= (int) $sv->id; ?>"><?= html_escape($sv->name); ?> (<?= q4i_beauty_money($sv->price); ?> · <?= (int) $sv->deposit_pct; ?>% dep)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Stylist / MUA *</label>
                                        <select name="stylist_id" class="form-control" required>
                                            <?php foreach ($stylists as $st) : ?>
                                                <option value="<?= (int) $st->id; ?>"><?= html_escape($st->full_name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Chair / Spa Room</label>
                                        <select name="room_id" class="form-control">
                                            <option value="0">-- Any Chair --</option>
                                            <?php foreach ($rooms as $rm) : ?>
                                                <option value="<?= (int) $rm->id; ?>"><?= html_escape($rm->name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Date *</label><input type="date" name="appt_date" class="form-control" value="<?= html_escape($filter_date); ?>" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Time *</label><input type="time" name="appt_time" class="form-control" value="11:00" required></div></div>
                            </div>
                            <div class="form-group"><label>Look Notes</label><input type="text" name="notes" class="form-control" placeholder="e.g., 24-inch HD Lace + curls"></div>
                            <button type="submit" class="btn btn-primary btn-block">Confirm Booking &amp; Deposit Invoice</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Appointment Schedule — <?= html_escape($filter_date); ?></h4>
                            <form method="get" class="form-inline">
                                <input type="date" name="date" class="form-control input-sm" value="<?= html_escape($filter_date); ?>">
                                <select name="status" class="form-control input-sm">
                                    <option value="">All Statuses</option>
                                    <?php foreach (['booked', 'checked_in', 'in_chair', 'completed', 'cancelled', 'no_show'] as $st) : ?>
                                        <option value="<?= $st; ?>" <?= $filter_status === $st ? 'selected' : ''; ?>><?= ucwords(str_replace('_', ' ', $st)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-default btn-sm">Filter</button>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Time / Code</th>
                                        <th>Client &amp; Service</th>
                                        <th>Stylist &amp; Room</th>
                                        <th>Deposit</th>
                                        <th>Status &amp; Checkout</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($appointments)) : ?>
                                        <tr><td colspan="5" class="text-center text-muted">No beauty appointments scheduled for this filter.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($appointments as $a) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($a->appt_time); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($a->appt_code); ?></small>
                                            </td>
                                            <td>
                                                <a href="<?= admin_url('q4i_beauty/client_profile/' . (int) $a->client_id); ?>"><strong><?= html_escape($a->client_name); ?></strong></a><br>
                                                <small class="text-muted"><?= html_escape($a->service_name ?: 'Custom Service'); ?></small>
                                            </td>
                                            <td>
                                                <?= html_escape($a->stylist_name ?: '-'); ?>
                                                <?php if (!empty($a->room_name)) : ?><br><small class="text-muted"><?= html_escape($a->room_name); ?></small><?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((float) $a->deposit_due > 0) : ?>
                                                    <?= q4i_beauty_money($a->deposit_due); ?><br>
                                                    <span class="label label-<?= $a->deposit_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($a->deposit_status)); ?></span>
                                                <?php else : ?>
                                                    <span class="text-muted small">No Deposit</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="<?= admin_url('q4i_beauty/pos?appt_id=' . (int) $a->id); ?>" class="btn btn-success btn-xs">POS Checkout</a>
                                                <?= form_open(admin_url('q4i_beauty/update_appointment_status'), ['style' => 'display:inline-block;margin-top:4px;']); ?>
                                                    <input type="hidden" name="appt_id" value="<?= (int) $a->id; ?>">
                                                    <select name="status" class="form-control input-sm" onchange="this.form.submit()" style="width:auto;display:inline-block;">
                                                        <?php foreach (['booked', 'checked_in', 'in_chair', 'completed', 'cancelled', 'no_show'] as $st) : ?>
                                                            <option value="<?= $st; ?>" <?= $a->status === $st ? 'selected' : ''; ?>><?= ucwords(str_replace('_', ' ', $st)); ?></option>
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
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
