<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'operations_hr'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- LEFT: ANTI-BUDDY CAMERA + GPS + WI-FI CLOCK-IN / CLOCK-OUT -->
            <div class="col-md-5 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-camera text-primary tw-mr-1"></i>Anti-Buddy Camera &amp; GPS Shift Clock-In
                        </h4>
                        <?php if ($pending_cod['pending_balance'] > 0.01) : ?>
                            <div class="alert alert-danger">
                                <strong>COD Clock-Out Lock Active:</strong> You have <?= q4i_restaurant_money($pending_cod['pending_balance']); ?> unremitted Cash-on-Delivery across <?= (int) $pending_cod['trip_count']; ?> trip(s).
                            </div>
                        <?php endif; ?>

                        <div class="tw-mb-2 text-center" style="background:#0f172a;border-radius:8px;overflow:hidden;padding:6px;">
                            <video id="q4iClockVideo" autoplay muted playsinline style="width:100%;max-height:200px;object-fit:cover;border-radius:6px;"></video>
                            <canvas id="q4iClockCanvas" width="480" height="360" style="display:none;"></canvas>
                            <img id="q4iClockPreview" src="" alt="" style="display:none;width:100%;max-height:180px;object-fit:cover;border-radius:6px;margin-top:6px;">
                        </div>
                        <div class="tw-flex tw-gap-2 tw-mb-3">
                            <button type="button" class="btn btn-default btn-sm tw-flex-1" onclick="q4iStartWebcam()"><i class="fa fa-video"></i> Enable Camera</button>
                            <button type="button" class="btn btn-info btn-sm tw-flex-1" onclick="q4iCaptureSelfie()"><i class="fa fa-camera"></i> Capture Selfie</button>
                        </div>

                        <?= form_open(admin_url('q4i_restaurant/clock_in'), ['id' => 'q4iClockInForm']); ?>
                            <input type="hidden" name="photo_base64" id="q4iClockPhotoB64">
                            <input type="hidden" name="latitude" id="q4iClockLat">
                            <input type="hidden" name="longitude" id="q4iClockLng">
                            <div class="form-group">
                                <label>Work Branch *</label>
                                <select name="branch_id" class="form-control" required>
                                    <?php foreach ($branches as $b) : ?>
                                        <option value="<?= (int) $b->id; ?>" <?= (int) $b->id === (int) $active_branch_id ? 'selected' : ''; ?>>
                                            <?= html_escape($b->name); ?> (<?= html_escape($b->branch_code); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="small text-muted tw-mb-2" id="q4iGeoStatus">GPS location pending — click Clock In to attach coordinates &amp; IP.</div>
                            <button type="button" class="btn btn-success btn-block" onclick="q4iSubmitClockIn()">
                                <i class="fa fa-fingerprint"></i> Verify Location &amp; Clock In Now
                            </button>
                        <?= form_close(); ?>

                        <?= form_open(admin_url('q4i_restaurant/clock_out'), ['class' => 'tw-mt-2']); ?>
                            <button type="submit" class="btn btn-warning btn-block">
                                <i class="fa fa-right-from-bracket"></i> Clock Out (Checks Rider COD Gate)
                            </button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <!-- HR QUERIES, STRIKES & PAYROLL DEDUCTION -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-gavel text-danger tw-mr-1"></i>Issue Staff Query / Strike / Payroll Deduction
                        </h4>
                        <?= form_open(admin_url('q4i_restaurant/issue_hr_record')); ?>
                            <div class="form-group">
                                <label>Staff Member *</label>
                                <select name="staff_id" class="form-control" required>
                                    <?php foreach ($staff_list as $st) : ?>
                                        <option value="<?= (int) $st->staffid; ?>"><?= html_escape($st->firstname . ' ' . $st->lastname); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-xs-4 form-group">
                                    <label>Branch</label>
                                    <select name="branch_id" class="form-control input-sm">
                                        <?php foreach ($branches as $b) : ?>
                                            <option value="<?= (int) $b->id; ?>"><?= html_escape($b->branch_code); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-xs-4 form-group">
                                    <label>Type</label>
                                    <select name="record_type" class="form-control input-sm">
                                        <option value="query">Written Query</option>
                                        <option value="strike">Strike Notice</option>
                                        <option value="shortage">Stock/Cash Shortage</option>
                                        <option value="late_penalty">Lateness Penalty</option>
                                    </select>
                                </div>
                                <div class="col-xs-4 form-group">
                                    <label>Strike Pts</label>
                                    <input type="number" name="strike_points" class="form-control input-sm" value="1" min="0" max="3">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Payroll Deduction Amount (NGN &rarr; hrp_ious)</label>
                                <input type="number" step="0.01" name="deduction_amount" class="form-control input-sm" value="0">
                            </div>
                            <div class="form-group">
                                <label>Reason / Incident Details *</label>
                                <input type="text" name="reason" class="form-control input-sm" required placeholder="e.g. Unexplained broken tableware / Late clock-in">
                            </div>
                            <button type="submit" class="btn btn-danger btn-sm btn-block">Issue Record &amp; Sync HR Payroll</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- RIGHT: FLEET, DISPATCH COD GATE, CLOCK LOGS & HR STRIKE LOG -->
            <div class="col-md-7 tw-mb-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">
                            <i class="fa fa-motorcycle text-primary tw-mr-1"></i>Rider Fleet &amp; Cash-on-Delivery (COD) Gate
                        </h4>
                        <div class="row">
                            <div class="col-md-6">
                                <?= form_open(admin_url('q4i_restaurant/save_vehicle'), ['class' => 'well well-sm']); ?>
                                    <strong class="small">Register Fleet Bike / Car / 3PL Rider</strong>
                                    <div class="row tw-mt-1">
                                        <div class="col-xs-6"><input type="text" name="plate_or_code" class="form-control input-sm" placeholder="Plate e.g. LND-402" required></div>
                                        <div class="col-xs-6">
                                            <select name="rider_staff_id" class="form-control input-sm">
                                                <?php foreach ($staff_list as $st) : ?>
                                                    <option value="<?= (int) $st->staffid; ?>"><?= html_escape($st->firstname . ' ' . $st->lastname); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-default btn-xs tw-mt-2">Add Fleet Unit</button>
                                <?= form_close(); ?>
                            </div>
                            <div class="col-md-6">
                                <?= form_open(admin_url('q4i_restaurant/dispatch_order'), ['class' => 'well well-sm']); ?>
                                    <strong class="small">Assign Order to Rider</strong>
                                    <input type="hidden" name="branch_id" value="<?= (int) $active_branch_id; ?>">
                                    <div class="row tw-mt-1">
                                        <div class="col-xs-6">
                                            <select name="order_id" class="form-control input-sm" required>
                                                <?php foreach ($open_orders as $oo) : ?>
                                                    <option value="<?= (int) $oo->id; ?>"><?= html_escape($oo->order_number); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-xs-6">
                                            <select name="rider_staff_id" class="form-control input-sm" required>
                                                <?php foreach ($staff_list as $st) : ?>
                                                    <option value="<?= (int) $st->staffid; ?>"><?= html_escape($st->firstname . ' ' . $st->lastname); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row tw-mt-1">
                                        <div class="col-xs-6"><input type="number" step="0.01" name="cod_expected" class="form-control input-sm" placeholder="COD Expected NGN" value="0"></div>
                                        <div class="col-xs-6"><button type="submit" class="btn btn-primary btn-sm btn-block">Dispatch</button></div>
                                    </div>
                                <?= form_close(); ?>
                            </div>
                        </div>

                        <?php if (!empty($dispatches)) : ?>
                            <table class="table table-bordered table-condensed tw-mt-2">
                                <thead><tr><th>Order / Rider</th><th class="text-right">COD Expected</th><th class="text-right">Remitted</th><th>Status / Clear Cash</th></tr></thead>
                                <tbody>
                                    <?php foreach ($dispatches as $dp) : ?>
                                        <tr>
                                            <td>Order #<?= (int) $dp->order_id; ?> &middot; Rider #<?= (int) $dp->rider_staff_id; ?> <small class="text-muted"><?= html_escape($dp->plate_or_code); ?></small></td>
                                            <td class="text-right"><?= q4i_restaurant_money($dp->cod_expected); ?></td>
                                            <td class="text-right"><?= q4i_restaurant_money($dp->cod_remitted); ?></td>
                                            <td>
                                                <span class="label label-<?= $dp->cod_status === 'settled' ? 'success' : ($dp->cod_status === 'shortage' ? 'danger' : 'warning'); ?>">
                                                    <?= strtoupper($dp->cod_status); ?>
                                                </span>
                                                <?php if ($dp->cod_status === 'pending_remittance') : ?>
                                                    <?= form_open(admin_url('q4i_restaurant/settle_rider_cod/' . (int) $dp->id), ['class' => 'form-inline tw-mt-1']); ?>
                                                        <input type="number" step="0.01" name="cod_remitted" class="form-control input-sm" style="width:95px;" value="<?= (float) $dp->cod_expected; ?>">
                                                        <button type="submit" class="btn btn-xs btn-success">Clear COD</button>
                                                    <?= form_close(); ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- HR QUERIES & STRIKE POINTS LOG -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold" style="color:#0B3A75;">Staff Queries, Strike Points &amp; Right-of-Reply</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed">
                                <thead><tr><th>Staff / Branch</th><th>Type / Pts</th><th>Reason &amp; Deduction</th><th>Reply / Status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($hr_records as $hr) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape(trim(($hr->firstname ?? '') . ' ' . ($hr->lastname ?? '')) ?: 'Staff #' . $hr->staff_id); ?></strong>
                                                <br><small class="text-muted"><?= html_escape($hr->branch_name); ?></small>
                                            </td>
                                            <td>
                                                <span class="label label-<?= (int) $hr->strike_points > 0 ? 'danger' : 'info'; ?>">
                                                    <?= strtoupper($hr->record_type); ?> (+<?= (int) $hr->strike_points; ?>)
                                                </span>
                                            </td>
                                            <td>
                                                <?= html_escape($hr->reason); ?>
                                                <?php if ((float) $hr->deduction_amount > 0) : ?>
                                                    <div class="small text-danger">Deduction: <?= q4i_restaurant_money($hr->deduction_amount); ?> (IOU #<?= (int) $hr->hrp_iou_id; ?>)</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($hr->staff_reply)) : ?>
                                                    <div class="small text-info">Reply: <?= html_escape($hr->staff_reply); ?></div>
                                                <?php elseif ((int) $hr->staff_id === (int) get_staff_user_id()) : ?>
                                                    <?= form_open(admin_url('q4i_restaurant/reply_hr_record/' . (int) $hr->id)); ?>
                                                        <input type="text" name="staff_reply" class="form-control input-sm tw-mb-1" placeholder="Write explanation..." required>
                                                        <button type="submit" class="btn btn-xs btn-default">Submit Reply</button>
                                                    <?= form_close(); ?>
                                                <?php else : ?>
                                                    <span class="label label-default"><?= strtoupper($hr->status); ?></span>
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
<script>
let q4iCamStream = null;
function q4iStartWebcam() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert_float('warning', 'Camera API unavailable on this browser context.');
        return;
    }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
        .then(function(stream) {
            q4iCamStream = stream;
            document.getElementById('q4iClockVideo').srcObject = stream;
        })
        .catch(function(err) {
            alert_float('danger', 'Camera permission denied: ' + err.message);
        });
}
function q4iCaptureSelfie() {
    const v = document.getElementById('q4iClockVideo');
    const c = document.getElementById('q4iClockCanvas');
    if (!v.videoWidth) { alert_float('warning', 'Enable Camera first.'); return; }
    c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
    const dataUrl = c.toDataURL('image/jpeg', 0.82);
    document.getElementById('q4iClockPhotoB64').value = dataUrl;
    const img = document.getElementById('q4iClockPreview');
    img.src = dataUrl;
    img.style.display = 'block';
}
function q4iSubmitClockIn() {
    const form = document.getElementById('q4iClockInForm');
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                document.getElementById('q4iClockLat').value = pos.coords.latitude;
                document.getElementById('q4iClockLng').value = pos.coords.longitude;
                document.getElementById('q4iGeoStatus').textContent = 'GPS locked (' + pos.coords.latitude.toFixed(5) + ', ' + pos.coords.longitude.toFixed(5) + ')';
                form.submit();
            },
            function() { form.submit(); },
            { enableHighAccuracy: true, timeout: 4000 }
        );
    } else {
        form.submit();
    }
}
</script>
