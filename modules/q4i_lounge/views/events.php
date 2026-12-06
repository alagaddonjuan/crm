<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'events'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- Bouncer QR Door Check-In Scanner -->
            <div class="col-md-12 tw-mb-4">
                <div class="panel_s tw-mb-0" style="background:#0f172a;color:#fff;">
                    <div class="panel-body">
                        <div class="row tw-items-center">
                            <div class="col-md-5">
                                <h4 class="tw-mt-0 tw-mb-1 tw-font-bold text-white"><i class="fa fa-qrcode text-info tw-mr-2"></i>Door &amp; Bouncer QR Check-In Validator</h4>
                                <p class="small text-muted tw-mb-0">Scan guest QR pass with a USB/mobile scanner or type Pass Code (<code>Q4P-...</code>).</p>
                            </div>
                            <div class="col-md-5">
                                <input type="text" id="q4iGateCode" class="form-control" placeholder="Scan QR URL or enter Pass Code e.g. Q4P-9A21BC">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-success btn-block" onclick="q4iGateVerify()">Verify &amp; Admit</button>
                            </div>
                        </div>
                        <div id="q4iGateResult" class="tw-mt-3" style="display:none;padding:10px 14px;border-radius:8px;font-weight:700;"></div>
                    </div>
                </div>
            </div>

            <!-- Events List & Guest Passes -->
            <div class="col-md-8">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">Upcoming Nightlife Events</h4>
                            <a href="<?= site_url('lounge'); ?>" target="_blank" class="btn btn-info btn-xs">
                                <i class="fa fa-external-link"></i> Public Events Storefront
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Event &amp; Public Link</th><th>Tiers</th><th>Sold / Admitted</th></tr></thead>
                                <tbody>
                                    <?php foreach ($events as $ev) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($ev->title); ?></strong><br>
                                                <small class="text-muted"><?= date('D d M Y H:i', strtotime($ev->event_date)); ?> · <?= html_escape($ev->venue_area); ?></small><br>
                                                <a href="<?= site_url('lounge/event/' . $ev->slug); ?>" target="_blank" class="small">Open Booking Page</a>
                                            </td>
                                            <td class="small">
                                                Reg: <?= q4i_lounge_money($ev->ticket_price); ?><br>
                                                VIP: <?= q4i_lounge_money($ev->vip_price); ?><br>
                                                Table: <?= q4i_lounge_money($ev->table_package_price); ?>
                                            </td>
                                            <td>
                                                <strong><?= (int) $ev->passes_issued; ?></strong> issued<br>
                                                <span class="label label-success"><?= (int) $ev->checked_in; ?> checked in</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Issued Passes &amp; VIP Guest List</h4>
                        <div class="table-responsive">
                            <table class="table table-condensed">
                                <thead><tr><th>Pass Code</th><th>Guest</th><th>Event / Tier</th><th>Payment</th><th>Door Status</th><th>QR Pass</th></tr></thead>
                                <tbody>
                                    <?php foreach ($passes as $p) : ?>
                                        <tr>
                                            <td><code><?= html_escape($p->pass_code); ?></code></td>
                                            <td><?= html_escape($p->guest_name); ?><br><small class="text-muted"><?= html_escape($p->guest_phone); ?></small></td>
                                            <td><?= html_escape($p->event_title); ?><br><span class="label label-info"><?= strtoupper($p->tier); ?> x<?= (int) $p->qty; ?></span></td>
                                            <td><span class="label <?= $p->payment_status === 'unpaid' ? 'label-danger' : 'label-success'; ?>"><?= strtoupper($p->payment_status); ?></span></td>
                                            <td><span class="label <?= $p->checkin_status === 'checked_in' ? 'label-success' : 'label-default'; ?>"><?= strtoupper(str_replace('_', ' ', $p->checkin_status)); ?></span></td>
                                            <td><a href="<?= site_url('lounge/pass/' . $p->pass_token); ?>" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-qrcode"></i> View</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create Event & Issue Comp/Manual Pass -->
            <div class="col-md-4">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Issue VIP / Comp / Door Pass</h4>
                        <?= form_open(admin_url('q4i_lounge/issue_pass')); ?>
                        <div class="form-group">
                            <label>Event *</label>
                            <select name="event_id" class="form-control">
                                <?php foreach ($events as $ev) : ?>
                                    <option value="<?= (int) $ev->id; ?>"><?= html_escape($ev->title); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-xs-7">
                                <div class="form-group">
                                    <label>Guest Name *</label>
                                    <input type="text" name="guest_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-xs-5">
                                <div class="form-group">
                                    <label>Phone</label>
                                    <input type="text" name="guest_phone" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Tier</label>
                                    <select name="tier" class="form-control">
                                        <option value="regular">Regular</option>
                                        <option value="vip">VIP Pass</option>
                                        <option value="table">VIP Table Package</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Qty / Guests</label>
                                    <input type="number" min="1" name="qty" class="form-control" value="1">
                                </div>
                            </div>
                        </div>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" id="q4i_pass_comp" name="is_comp" value="1">
                            <label for="q4i_pass_comp">Complimentary VIP List (Free Entry)</label>
                        </div>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" id="q4i_pass_paid" name="mark_paid" value="1" checked>
                            <label for="q4i_pass_paid">Paid Cash/Transfer at Door (Activate Now)</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Generate QR Gate Pass</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Create New Event</h4>
                        <?= form_open_multipart(admin_url('q4i_lounge/save_event')); ?>
                        <div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
                        <div class="form-group"><label>Date &amp; Time *</label><input type="datetime-local" name="event_date" class="form-control" required></div>
                        <div class="row">
                            <div class="col-xs-4"><div class="form-group"><label>Regular</label><input type="number" name="ticket_price" class="form-control" value="10000"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>VIP</label><input type="number" name="vip_price" class="form-control" value="35000"></div></div>
                            <div class="col-xs-4"><div class="form-group"><label>Table</label><input type="number" name="table_package_price" class="form-control" value="250000"></div></div>
                        </div>
                        <div class="form-group"><label>Venue / Flyer Image</label><input type="file" name="banner_image" class="form-control" accept="image/*"></div>
                        <button type="submit" class="btn btn-default btn-block">Publish Event</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
function q4iGateVerify() {
    const code = ($('#q4iGateCode').val() || '').trim();
    if (!code) return;
    $.post(admin_url + 'q4i_lounge/checkin_pass', { code: code })
        .done(function(res) {
            $('#q4iGateResult').show().css({ background: '#10b981', color: '#fff' }).text(res.message);
            $('#q4iGateCode').val('').focus();
        })
        .fail(function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Verification error';
            $('#q4iGateResult').show().css({ background: '#dc2626', color: '#fff' }).text(msg);
        });
}
$('#q4iGateCode').on('keypress', function(e) { if (e.which === 13) q4iGateVerify(); });
</script>
