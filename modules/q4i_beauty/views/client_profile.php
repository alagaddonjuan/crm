<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_beauty/partials/mode_banner', ['active_nav' => 'clients']); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="border-top:3px solid #EC4899;">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
                            <div>
                                <h3 class="tw-mt-0 tw-mb-1 tw-font-bold"><?= html_escape($client->full_name); ?> <small class="text-muted">(<?= html_escape($client->beauty_code); ?>)</small></h3>
                                <p class="tw-mb-0 text-muted">
                                    <?= html_escape($client->phone ?: 'No phone'); ?> · <?= html_escape($client->skin_hair_type ?: 'Beauty Profile'); ?>
                                    <?php if (!empty($client->allergies_sensitivities)) : ?>
                                        · <span class="text-danger"><strong>Allergy Flag:</strong> <?= html_escape($client->allergies_sensitivities); ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="tw-flex tw-gap-2 tw-items-center">
                                <span class="label label-success" style="font-size:13px;padding:6px 10px;"><?= (int) $client->loyalty_points; ?> Loyalty Points</span>
                                <a href="<?= site_url('beauty/pass/' . $client->portal_token); ?>" target="_blank" class="btn btn-info btn-sm">
                                    <i class="fa fa-qrcode"></i> Open QR VIP Pass
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-palette text-primary"></i> Record Hair Dye, Skincare or Foundation Formula</h4>
                        <?= form_open_multipart(admin_url('q4i_beauty/add_formula')); ?>
                            <input type="hidden" name="client_id" value="<?= (int) $client->id; ?>">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label>Category</label>
                                        <select name="category" class="form-control">
                                            <option value="Hair Color / Dye Mix">Hair Color / Dye Mix</option>
                                            <option value="Foundation &amp; Glam Shade">Foundation &amp; Glam Shade</option>
                                            <option value="Skincare / Peel Protocol">Skincare / Peel Protocol</option>
                                            <option value="Lash / Brow Curl Map">Lash / Brow Curl Map</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Stylist / Aesthetician</label>
                                        <select name="stylist_id" class="form-control">
                                            <?php foreach ($stylists as $st) : ?>
                                                <option value="<?= (int) $st->id; ?>"><?= html_escape($st->full_name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Patch Test OK?</label>
                                        <select name="patch_test_ok" class="form-control">
                                            <option value="1">Yes (Cleared)</option>
                                            <option value="0">Caution / Reaction</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group"><label>Exact Formula / Shade / Curl Notes *</label><textarea name="formula_notes" rows="2" class="form-control" required placeholder="e.g., 30g 6N + 10g Copper 6.45 + 20vol developer 25mins; Foundation: Fenty 420"></textarea></div>
                            <div class="form-group"><label>Before / After Look Photo (Optional)</label><input type="file" name="look_photo" class="form-control"></div>
                            <button type="submit" class="btn btn-primary">Save Formula Entry</button>
                        <?= form_close(); ?>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Saved Lookbook &amp; Formulations (<?= count($client->formulas); ?>)</h4>
                        <?php if (empty($client->formulas)) : ?>
                            <p class="text-muted small">No formulations recorded yet.</p>
                        <?php endif; ?>
                        <?php foreach ($client->formulas as $fm) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;margin-bottom:10px;">
                                <div class="tw-flex tw-justify-between">
                                    <strong><?= html_escape($fm->category); ?></strong>
                                    <span class="label label-<?= $fm->patch_test_ok ? 'success' : 'danger'; ?>"><?= $fm->patch_test_ok ? 'Patch Cleared' : 'Sensitivity Note'; ?></span>
                                </div>
                                <div class="small text-muted tw-mb-1"><?= html_escape(substr($fm->created_at, 0, 16)); ?> · <?= html_escape($fm->stylist_name ?: 'Staff'); ?></div>
                                <p class="tw-mb-1"><?= nl2br(html_escape($fm->formula_notes)); ?></p>
                                <?php if (!empty($fm->look_photo_url)) : ?>
                                    <a href="<?= html_escape($fm->look_photo_url); ?>" target="_blank" class="btn btn-default btn-xs">View Before/After Photo</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <?php if ($settings['enable_packages']) : ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold">Bridal &amp; Spa Packages</h4>
                        <?php foreach ($client->packages as $cp) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:6px;padding:10px;margin-bottom:8px;">
                                <div class="tw-flex tw-justify-between">
                                    <strong><?= html_escape($cp->package_name); ?></strong>
                                    <span class="label label-success"><?= (int) $cp->visits_remaining; ?> / <?= (int) $cp->visits_total; ?> visits</span>
                                </div>
                                <div class="small text-muted"><?= html_escape($cp->enrollment_code); ?> · <?= html_escape($cp->payment_status); ?> · Expires <?= html_escape($cp->expires_at); ?></div>
                            </div>
                        <?php endforeach; ?>
                        <?= form_open(admin_url('q4i_beauty/enroll_package')); ?>
                            <input type="hidden" name="client_id" value="<?= (int) $client->id; ?>">
                            <input type="hidden" name="return_profile" value="1">
                            <div class="input-group">
                                <select name="package_id" class="form-control input-sm">
                                    <?php foreach ($packages as $pk) : ?>
                                        <option value="<?= (int) $pk->id; ?>"><?= html_escape($pk->name); ?> (<?= q4i_beauty_money($pk->price); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="input-group-btn"><button type="submit" class="btn btn-primary btn-sm">Enroll</button></span>
                            </div>
                        <?= form_close(); ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold">Recent Visits &amp; Tickets</h4>
                        <?php foreach ($client->tickets as $tk) : ?>
                            <div class="small tw-mb-2" style="border-bottom:1px solid #f1f5f9;padding-bottom:6px;">
                                <strong><?= html_escape($tk->ticket_code); ?></strong> — Net: <?= q4i_beauty_money($tk->net_payable); ?>
                                <span class="label label-<?= $tk->payment_status === 'paid' ? 'success' : 'warning'; ?>"><?= html_escape($tk->payment_status); ?></span>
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
