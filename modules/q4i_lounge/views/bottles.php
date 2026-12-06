<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'bottles'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-justify-between tw-items-center tw-mb-3">
                            <h4 class="tw-my-0 tw-font-bold">VIP Bottle Custody Vault</h4>
                            <div class="btn-group btn-group-xs">
                                <a href="<?= admin_url('q4i_lounge/bottles'); ?>" class="btn <?= $filter_status === '' ? 'btn-primary' : 'btn-default'; ?>">All</a>
                                <a href="<?= admin_url('q4i_lounge/bottles?status=stored'); ?>" class="btn <?= $filter_status === 'stored' ? 'btn-primary' : 'btn-default'; ?>">Stored</a>
                                <a href="<?= admin_url('q4i_lounge/bottles?status=checked_out_table'); ?>" class="btn <?= $filter_status === 'checked_out_table' ? 'btn-primary' : 'btn-default'; ?>">On Table</a>
                                <a href="<?= admin_url('q4i_lounge/bottles?status=empty'); ?>" class="btn <?= $filter_status === 'empty' ? 'btn-primary' : 'btn-default'; ?>">Finished</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Custody Code / Locker</th>
                                        <th>VIP Owner</th>
                                        <th>Bottle &amp; Level</th>
                                        <th>Expires / Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bottles as $b) :
                                        $claimUrl = site_url('lounge/bottle/' . $b->claim_token);
                                        $waPhone  = preg_replace('/[^0-9]/', '', (string) $b->owner_phone);
                                        $waText   = rawurlencode('Your VIP bottle (' . $b->bottle_name . ', ' . $b->percent_remaining . '% left) is safely stored at Locker ' . ($b->locker_slot ?: $b->custody_code) . '. Claim PIN: ' . $b->claim_pin . ' | Digital Pass: ' . $claimUrl);
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($b->custody_code); ?></strong><br>
                                                <small class="text-muted">Locker: <?= html_escape($b->locker_slot ?: 'General Vault'); ?> · PIN: <code><?= html_escape($b->claim_pin); ?></code></small>
                                            </td>
                                            <td>
                                                <strong><?= html_escape($b->owner_name); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($b->owner_phone); ?></small>
                                            </td>
                                            <td>
                                                <strong><?= html_escape($b->bottle_name); ?></strong><br>
                                                <div class="progress tw-mb-0 tw-mt-1" style="height:8px;width:120px;">
                                                    <div class="progress-bar progress-bar-info" style="width:<?= (int) $b->percent_remaining; ?>%;"></div>
                                                </div>
                                                <small><?= (int) $b->remaining_ml; ?>ml / <?= (int) $b->volume_ml; ?>ml (<?= (int) $b->percent_remaining; ?>%)</small>
                                            </td>
                                            <td>
                                                <span class="label <?= $b->status === 'stored' ? 'label-success' : ($b->status === 'checked_out_table' ? 'label-primary' : 'label-default'); ?>">
                                                    <?= strtoupper(str_replace('_', ' ', $b->status)); ?>
                                                </span><br>
                                                <small class="text-muted">Exp: <?= html_escape($b->expires_at); ?></small>
                                            </td>
                                            <td class="tw-whitespace-nowrap">
                                                <a href="<?= admin_url('q4i_lounge/bottles?bottle_id=' . (int) $b->id); ?>" class="btn btn-primary btn-xs">
                                                    Check-Out / Return
                                                </a>
                                                <a href="<?= html_escape($claimUrl); ?>" target="_blank" class="btn btn-default btn-xs" title="Guest Digital Pass">
                                                    <i class="fa fa-qrcode"></i>
                                                </a>
                                                <?php if ($waPhone !== '') : ?>
                                                    <a href="https://wa.me/<?= $waPhone; ?>?text=<?= $waText; ?>" target="_blank" class="btn btn-success btn-xs" title="Send Pass on WhatsApp">
                                                        <i class="fa-brands fa-whatsapp"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php if ($selected_bottle) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Manage Stored Bottle: <?= html_escape($selected_bottle->bottle_name); ?> (<?= html_escape($selected_bottle->custody_code); ?>)</h4>
                        <div class="row">
                            <?php if ($selected_bottle->status === 'stored') : ?>
                            <div class="col-md-6">
                                <?= form_open(admin_url('q4i_lounge/checkout_bottle/' . (int) $selected_bottle->id)); ?>
                                <h5>Check-Out to VIP Table (PIN Required)</h5>
                                <div class="form-group">
                                    <label>Guest Claim PIN *</label>
                                    <input type="text" name="claim_pin" class="form-control" placeholder="4-digit PIN" required>
                                </div>
                                <div class="form-group">
                                    <label>Delivering to Table / Booth</label>
                                    <input type="text" name="table_label" class="form-control" placeholder="VIP Booth 2">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Verify PIN &amp; Send to Table</button>
                                <?= form_close(); ?>
                            </div>
                            <?php endif; ?>

                            <div class="col-md-6">
                                <?= form_open(admin_url('q4i_lounge/return_bottle/' . (int) $selected_bottle->id)); ?>
                                <h5>Return Unfinished Bottle / Update Level</h5>
                                <div class="form-group">
                                    <label>Remaining mL (0 = Empty / Finished, Max <?= (int) $selected_bottle->volume_ml; ?>ml)</label>
                                    <input type="number" min="0" max="<?= (int) $selected_bottle->volume_ml; ?>" name="remaining_ml" class="form-control" value="<?= (int) $selected_bottle->remaining_ml; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Barman Note</label>
                                    <input type="text" name="note" class="form-control" placeholder="Returned from VIP Booth 2">
                                </div>
                                <button type="submit" class="btn btn-success btn-sm">Save Remaining Level</button>
                                <?= form_close(); ?>
                            </div>
                        </div>

                        <h5 class="tw-mt-4 tw-font-bold">Custody Audit History</h5>
                        <ul class="list-group tw-mb-0">
                            <?php foreach ($bottle_logs as $lg) : ?>
                                <li class="list-group-item small">
                                    <strong><?= strtoupper($lg->action); ?></strong>
                                    (Remaining: <?= (int) $lg->remaining_ml_after; ?>ml) — <?= html_escape($lg->note); ?>
                                    <span class="pull-right text-muted"><?= date('d M H:i', strtotime($lg->created_at)); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Store New VIP Bottle Form -->
            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Store VIP Bottle in Vault</h4>
                        <?= form_open(admin_url('q4i_lounge/store_bottle')); ?>
                        <div class="form-group">
                            <label>Bottle Name &amp; Size *</label>
                            <input type="text" name="bottle_name" class="form-control" placeholder="Hennessy VSOP 700ml" required>
                        </div>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>VIP Guest Name *</label>
                                    <input type="text" name="owner_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>WhatsApp / Phone</label>
                                    <input type="text" name="owner_phone" class="form-control" placeholder="080...">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-4">
                                <div class="form-group">
                                    <label>Full mL</label>
                                    <input type="number" name="volume_ml" class="form-control" value="750">
                                </div>
                            </div>
                            <div class="col-xs-4">
                                <div class="form-group">
                                    <label>Left mL</label>
                                    <input type="number" name="remaining_ml" class="form-control" value="500">
                                </div>
                            </div>
                            <div class="col-xs-4">
                                <div class="form-group">
                                    <label>Locker Slot</label>
                                    <input type="text" name="locker_slot" class="form-control" placeholder="A-12">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Custom Claim PIN (Leave blank to auto-generate 4-digit PIN)</label>
                            <input type="text" name="claim_pin" class="form-control" placeholder="Auto 4-digit PIN">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-lock"></i> Check Into Custody Vault</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
