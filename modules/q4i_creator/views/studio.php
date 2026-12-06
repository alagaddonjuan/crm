<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_creator/partials/mode_banner', ['active_nav' => 'studio']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-calendar-plus text-info"></i> Book Studio Room / Camera Kit</h4>
                        <?= form_open(admin_url('q4i_creator/create_booking')); ?>
                            <div class="form-group">
                                <label>Room or Gear Kit *</label>
                                <select name="resource_id" class="form-control" required>
                                    <?php foreach ($resources as $r) : ?>
                                        <option value="<?= (int) $r->id; ?>"><?= html_escape($r->name); ?> (<?= q4i_creator_money($r->hourly_rate); ?>/hr)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Producer / Renter Name *</label><input type="text" name="client_name" class="form-control" required></div>
                            <div class="form-group"><label>Phone</label><input type="text" name="client_phone" class="form-control"></div>
                            <div class="form-group"><label>Date *</label><input type="date" name="booking_date" value="<?= html_escape($filter_date ?: date('Y-m-d')); ?>" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Start *</label><input type="time" name="start_time" value="10:00" class="form-control" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>End *</label><input type="time" name="end_time" value="12:00" class="form-control" required></div></div>
                            </div>
                            <button type="submit" class="btn btn-info btn-block">Reserve Slot &amp; Create Invoice</button>
                        <?= form_close(); ?>

                        <hr>
                        <h5 class="tw-font-bold">Add Room or Gear Kit</h5>
                        <?= form_open(admin_url('q4i_creator/save_resource')); ?>
                            <div class="row">
                                <div class="col-md-6"><input type="text" name="name" class="form-control input-sm" placeholder="Resource Name" required></div>
                                <div class="col-md-3"><input type="text" name="resource_code" class="form-control input-sm" placeholder="Code" required></div>
                                <div class="col-md-3"><input type="number" name="hourly_rate" value="30000" class="form-control input-sm"></div>
                            </div>
                            <button type="submit" class="btn btn-default btn-xs tw-mt-2 btn-block">Add Studio Resource</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Studio Room &amp; Equipment Calendar</h4>
                        <table class="table table-striped">
                            <thead>
                                <tr><th>Code / Resource</th><th>Renter</th><th>Date &amp; Window</th><th>Total Fee</th><th>Payment</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($bookings)) : ?>
                                    <tr><td colspan="5" class="text-center text-muted">No studio or gear bookings yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($bookings as $b) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($b->booking_code); ?></strong><br><small class="text-muted"><?= html_escape($b->resource_name); ?></small></td>
                                        <td><?= html_escape($b->client_name); ?></td>
                                        <td><?= html_escape($b->booking_date); ?><br><small><?= html_escape($b->start_time . ' – ' . $b->end_time); ?> (<?= (float) $b->hours_count; ?>h)</small></td>
                                        <td><?= q4i_creator_money($b->total_fee); ?></td>
                                        <td><span class="label label-<?= $b->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape(strtoupper($b->payment_status)); ?></span></td>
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
