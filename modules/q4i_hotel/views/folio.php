<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$stayPassUrl = site_url('stay/pass/' . $res->res_token);
$waPhone     = preg_replace('/[^0-9]/', '', (string) $res->guest_phone);
$waMsg       = rawurlencode('Welcome to ' . (get_option('companyname') ?: 'Q4I Hospitality') . ', ' . $res->guest_name . '! Your Booking #' . $res->res_code . ' (Room ' . ($res->room_number ?: 'TBA') . '). Wi-Fi: ' . ($res->wifi_ssid ?: '-') . ' / Pass: ' . ($res->wifi_password ?: '-') . ($res->door_code ? ' | Door PIN: ' . $res->door_code : '') . ' | Digital Pass: ' . $stayPassUrl);
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'reservations'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <!-- LEFT: Folio Ledger & Actions -->
            <div class="col-md-8">
                <div class="panel_s tw-mb-4">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-start tw-mb-3">
                            <div>
                                <h4 class="tw-mt-0 tw-mb-1 tw-font-bold">
                                    <?= html_escape($res->guest_name); ?>
                                    <span class="label label-info tw-ml-1"><?= html_escape($res->res_code); ?></span>
                                    <span class="label <?= $res->status === 'checked_in' ? 'label-primary' : ($res->status === 'checked_out' ? 'label-default' : 'label-success'); ?>">
                                        <?= strtoupper(str_replace('_', ' ', $res->status)); ?>
                                    </span>
                                </h4>
                                <div class="small text-muted">
                                    <?= html_escape($res->room_type_name); ?> &middot; Room/Unit: <strong><?= html_escape($res->room_number ?: 'Unassigned'); ?></strong>
                                    &middot; <?= html_escape($res->check_in_date); ?> to <?= html_escape($res->check_out_date); ?> (<?= (int) $res->nights; ?> nights)
                                </div>
                            </div>
                            <div class="tw-flex tw-gap-2">
                                <a href="<?= html_escape($stayPassUrl); ?>" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-qrcode"></i> Guest Stay Pass</a>
                                <?php if ($waPhone !== '') : ?>
                                    <a href="https://wa.me/<?= $waPhone; ?>?text=<?= $waMsg; ?>" target="_blank" class="btn btn-success btn-xs"><i class="fa-brands fa-whatsapp"></i> Send Wi-Fi &amp; Pass</a>
                                <?php endif; ?>
                                <?php if ((int) $res->perfex_invoice_id > 0) : ?>
                                    <a href="<?= admin_url('invoices/list_invoices/' . (int) $res->perfex_invoice_id); ?>" class="btn btn-info btn-xs">CRM Invoice</a>
                                <?php else : ?>
                                    <a href="<?= admin_url('q4i_hotel/sync_invoice/' . (int) $res->id); ?>" class="btn btn-info btn-xs">Create CRM Invoice</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Folio Line Items -->
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Qty</th><th>Unit Rate</th><th class="text-right">Total</th></tr></thead>
                                <tbody>
                                    <?php foreach ($res->folio_items as $fi) : ?>
                                        <tr>
                                            <td><?= html_escape($fi->charge_date); ?></td>
                                            <td><span class="label label-default"><?= strtoupper(str_replace('_', ' ', $fi->charge_type)); ?></span></td>
                                            <td><?= html_escape($fi->description); ?></td>
                                            <td><?= (float) $fi->qty; ?></td>
                                            <td><?= q4i_hotel_money($fi->unit_price); ?></td>
                                            <td class="text-right"><strong><?= q4i_hotel_money($fi->line_total); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr><td colspan="5" class="text-right">Room + Cleaning + Extras Subtotal</td><td class="text-right"><strong><?= q4i_hotel_money($res->room_total + $res->cleaning_fee + $res->extras_total); ?></strong></td></tr>
                                    <tr><td colspan="5" class="text-right">Hospitality VAT (<?= (float) $res->vat_percent; ?>%)</td><td class="text-right"><?= q4i_hotel_money($res->vat_amount); ?></td></tr>
                                    <tr><td colspan="5" class="text-right tw-font-bold">Total Guest Folio</td><td class="text-right tw-font-bold text-primary"><?= q4i_hotel_money($res->total_bill); ?></td></tr>
                                    <tr><td colspan="5" class="text-right">Total Folio Paid</td><td class="text-right text-success"><strong><?= q4i_hotel_money($res->paid_amount); ?></strong></td></tr>
                                    <tr><td colspan="5" class="text-right"><strong>Balance Due</strong></td><td class="text-right"><strong class="<?= $res->balance_due > 0 ? 'text-danger' : 'text-success'; ?>"><?= q4i_hotel_money($res->balance_due); ?></strong></td></tr>
                                </tfoot>
                            </table>
                        </div>

                        <?php if ($res->status === 'checked_in' && $settings['enable_folio_bridge']) : ?>
                            <div class="well tw-mt-3 tw-mb-0" style="background:#f8fafc;">
                                <h5 class="tw-mt-0 tw-font-bold text-primary"><i class="fa fa-link"></i> Charge Unpaid Restaurant Orders or VIP Lounge Tabs to This Room</h5>
                                <div class="row">
                                    <?php if ($rest_ready) : ?>
                                        <div class="col-md-6">
                                            <?= form_open(admin_url('q4i_hotel/charge_rest_order/' . (int) $res->id), ['class' => 'tw-flex tw-gap-2']); ?>
                                                <select name="rest_order_id" class="form-control input-sm">
                                                    <option value="">-- Open Restaurant Order --</option>
                                                    <?php foreach ($open_rest_orders as $ro) : ?>
                                                        <option value="<?= (int) $ro->id; ?>">#<?= html_escape($ro->order_number); ?> — <?= html_escape($ro->customer_name); ?> (<?= q4i_hotel_money($ro->total - $ro->paid_amount); ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-primary btn-sm">Post Order</button>
                                            <?= form_close(); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($lng_ready) : ?>
                                        <div class="col-md-6">
                                            <?= form_open(admin_url('q4i_hotel/charge_lounge_tab/' . (int) $res->id), ['class' => 'tw-flex tw-gap-2']); ?>
                                                <select name="lounge_tab_id" class="form-control input-sm">
                                                    <option value="">-- Open VIP Lounge Tab --</option>
                                                    <?php foreach ($open_lounge_tabs as $lt) : ?>
                                                        <option value="<?= (int) $lt->id; ?>">#<?= html_escape($lt->tab_code); ?> — <?= html_escape($lt->guest_name); ?> (<?= q4i_hotel_money($lt->current_spend); ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-info btn-sm">Post Tab</button>
                                            <?= form_close(); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Payments & Caution Ledger -->
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-font-bold">Folio Payments &amp; Caution Deposit History</h4>
                        <table class="table table-condensed">
                            <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Ref / Note</th><th class="text-right">Amount</th></tr></thead>
                            <tbody>
                                <?php foreach ($res->payments as $pm) : ?>
                                    <tr>
                                        <td><?= date('d M H:i', strtotime($pm->paid_at)); ?></td>
                                        <td><span class="label label-default"><?= strtoupper(str_replace('_', ' ', $pm->payment_type)); ?></span></td>
                                        <td><?= strtoupper($pm->payment_method); ?></td>
                                        <td><?= html_escape($pm->reference . ' ' . $pm->note); ?></td>
                                        <td class="text-right"><strong><?= q4i_hotel_money($pm->amount); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Check-In / Check-Out / Add Charge / Payment -->
            <div class="col-md-4">
                <?php if (in_array($res->status, ['confirmed', 'pending_payment'], true)) : ?>
                    <div class="panel_s tw-mb-4" style="border-top:4px solid #10B981;">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-font-bold">Guest Check-In &amp; ID Capture</h4>
                            <?= form_open_multipart(admin_url('q4i_hotel/check_in/' . (int) $res->id)); ?>
                            <div class="form-group">
                                <label>Confirm Room / Unit</label>
                                <select name="room_id" class="form-control">
                                    <?php foreach ($rooms as $rm) : ?>
                                        <option value="<?= (int) $rm->id; ?>" <?= (int) $res->room_id === (int) $rm->id ? 'selected' : ''; ?>>
                                            Rm <?= html_escape($rm->room_number); ?> (<?= html_escape($rm->housekeeping_status); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-xs-5"><div class="form-group"><label>ID Type</label><select name="guest_id_type" class="form-control"><option value="NIN">NIN</option><option value="Passport">Passport</option><option value="Drivers License">Driver's License</option></select></div></div>
                                <div class="col-xs-7"><div class="form-group"><label>ID Number</label><input type="text" name="guest_id_number" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Upload ID Scan (Optional)</label><input type="file" name="guest_id_image" class="form-control"></div>
                            <button type="submit" class="btn btn-success btn-block"><i class="fa fa-key"></i> Check-In Guest Now</button>
                            <?= form_close(); ?>
                        </div>
                    </div>
                <?php elseif ($res->status === 'checked_in') : ?>
                    <div class="panel_s tw-mb-4" style="border-top:4px solid #0878F8;">
                        <div class="panel-body">
                            <h4 class="tw-mt-0 tw-font-bold">Checkout &amp; Room Turnover</h4>
                            <?= form_open(admin_url('q4i_hotel/check_out/' . (int) $res->id)); ?>
                            <?php if ($res->balance_due > 0) : ?>
                                <div class="checkbox checkbox-danger">
                                    <input type="checkbox" id="q4i_allow_unpaid" name="allow_unpaid" value="1">
                                    <label for="q4i_allow_unpaid">Allow unpaid checkout (Corporate Credit)</label>
                                </div>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-right-from-bracket"></i> Complete Guest Check-Out</button>
                            <?= form_close(); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ((float) $res->caution_deposit > 0) : ?>
                    <div class="panel_s tw-mb-4">
                        <div class="panel-body">
                            <h5 class="tw-mt-0 tw-font-bold">Caution Deposit: <?= q4i_hotel_money($res->caution_deposit); ?> (<?= strtoupper($res->caution_status); ?>)</h5>
                            <?php if ($res->caution_status === 'pending') : ?>
                                <?= form_open(admin_url('q4i_hotel/record_payment/' . (int) $res->id)); ?>
                                    <input type="hidden" name="payment_type" value="caution_deposit">
                                    <input type="hidden" name="amount" value="<?= (float) $res->caution_deposit; ?>">
                                    <select name="payment_method" class="form-control input-sm tw-mb-2"><option value="bank_transfer">Bank Transfer</option><option value="pos_card">POS Card</option><option value="cash">Cash</option></select>
                                    <button type="submit" class="btn btn-warning btn-sm btn-block">Collect Caution Deposit</button>
                                <?= form_close(); ?>
                            <?php elseif ($res->caution_status === 'held') : ?>
                                <?= form_open(admin_url('q4i_hotel/settle_caution/' . (int) $res->id)); ?>
                                    <input type="number" step="100" min="0" name="damage_deduction" class="form-control input-sm tw-mb-2" value="0" placeholder="Damage Deduction (0 = Full Refund)">
                                    <input type="text" name="damage_note" class="form-control input-sm tw-mb-2" placeholder="Damage / broken item note (opt)">
                                    <button type="submit" class="btn btn-info btn-sm btn-block">Refund / Settle Caution</button>
                                <?= form_close(); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!in_array($res->status, ['checked_out', 'cancelled'], true)) : ?>
                    <div class="panel_s tw-mb-4">
                        <div class="panel-body">
                            <h5 class="tw-mt-0 tw-font-bold">Post Room / Extra Charge</h5>
                            <?= form_open(admin_url('q4i_hotel/add_charge/' . (int) $res->id)); ?>
                            <div class="form-group">
                                <select name="charge_type" class="form-control input-sm">
                                    <option value="minibar">Minibar / Room Drinks</option>
                                    <option value="laundry">Laundry Service</option>
                                    <option value="airport_pickup">Airport Pickup / Chauffeur</option>
                                    <option value="late_checkout">Late Checkout Fee</option>
                                    <option value="discount">Courtesy Discount (-)</option>
                                </select>
                            </div>
                            <input type="text" name="description" class="form-control input-sm tw-mb-2" placeholder="Description" required>
                            <div class="row tw-mb-2">
                                <div class="col-xs-5"><input type="number" step="0.1" name="qty" class="form-control input-sm" value="1"></div>
                                <div class="col-xs-7"><input type="number" step="100" name="unit_price" class="form-control input-sm" placeholder="Unit Amount" required></div>
                            </div>
                            <button type="submit" class="btn btn-default btn-sm btn-block">Add Charge to Folio</button>
                            <?= form_close(); ?>
                        </div>
                    </div>

                    <div class="panel_s">
                        <div class="panel-body">
                            <h5 class="tw-mt-0 tw-font-bold">Record Folio Payment</h5>
                            <?= form_open(admin_url('q4i_hotel/record_payment/' . (int) $res->id)); ?>
                            <input type="hidden" name="payment_type" value="folio_payment">
                            <div class="form-group">
                                <select name="payment_method" class="form-control input-sm">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="pos_card">POS Card</option>
                                    <option value="cash">Cash</option>
                                    <option value="paystack">Paystack</option>
                                    <option value="rexpay">RexPay</option>
                                    <option value="rave">Flutterwave</option>
                                </select>
                            </div>
                            <input type="number" step="0.01" name="amount" class="form-control input-sm tw-mb-2" value="<?= (float) $res->balance_due; ?>" required>
                            <input type="text" name="reference" class="form-control input-sm tw-mb-2" placeholder="Transfer / POS ref">
                            <div class="checkbox checkbox-primary"><input type="checkbox" id="q4i_sync_pm" name="sync_invoice" value="1" checked><label for="q4i_sync_pm">Sync payment to CRM Invoice</label></div>
                            <button type="submit" class="btn btn-success btn-sm btn-block">Record Payment</button>
                            <?= form_close(); ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
