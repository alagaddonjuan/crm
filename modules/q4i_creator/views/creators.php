<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_creator/partials/mode_banner', ['active_nav' => 'creators']); ?>

            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-star text-warning"></i> Add Creator Profile / Media Kit</h4>
                        <?= form_open(admin_url('q4i_creator/save_creator')); ?>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Creator Name *</label><input type="text" name="display_name" class="form-control" required></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Handle</label><input type="text" name="handle" placeholder="@creator" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>YouTube Subs</label><input type="number" name="youtube_subs" value="50000" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Instagram</label><input type="number" name="instagram_followers" value="120000" class="form-control"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>TikTok</label><input type="number" name="tiktok_followers" value="200000" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Niche</label><input type="text" name="niche" value="Lifestyle &amp; Tech" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Agency Mgt Split %</label><input type="number" step="0.5" name="agency_split_pct" value="20" class="form-control"></div></div>
                            </div>
                            <button type="submit" class="btn btn-warning btn-sm btn-block">Save Creator Media Kit</button>
                        <?= form_close(); ?>

                        <hr>
                        <h5 class="tw-font-bold">Add Sponsorship Rate Card Package</h5>
                        <?= form_open(admin_url('q4i_creator/save_ratecard')); ?>
                            <div class="form-group">
                                <label>Creator *</label>
                                <select name="creator_id" class="form-control">
                                    <?php foreach ($creators as $c) : ?>
                                        <option value="<?= (int) $c->id; ?>"><?= html_escape($c->display_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Package Name *</label><input type="text" name="package_name" class="form-control input-sm" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Rate</label><input type="number" step="0.01" name="rate" value="300000" class="form-control input-sm"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Rights Days</label><input type="number" name="usage_rights_days" value="30" class="form-control input-sm"></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm btn-block">Add Rate Card Item</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Creator Roster &amp; Live Media Kits</h4>
                        <?php foreach ($creators as $c) : ?>
                            <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;margin-bottom:10px;">
                                <div class="tw-flex tw-justify-between tw-items-center">
                                    <div>
                                        <strong><?= html_escape($c->display_name); ?></strong> (<?= html_escape($c->handle); ?>)<br>
                                        <small class="text-muted"><?= html_escape($c->niche); ?> · Reach: <strong><?= number_format((int) $c->total_reach); ?></strong> · Agency Split: <?= (float) $c->agency_split_pct; ?>%</small>
                                    </div>
                                    <a href="<?= site_url('creator/kit/' . $c->kit_slug); ?>" target="_blank" class="btn btn-info btn-xs">Open Live Media Kit</a>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <h5 class="tw-font-bold tw-mt-4">Published Rate Card Offerings</h5>
                        <table class="table table-condensed table-striped">
                            <thead><tr><th>Package</th><th>Platform</th><th>Rate</th></tr></thead>
                            <tbody>
                                <?php foreach ($ratecards as $rc) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($rc->package_name); ?></strong><br><small class="text-muted"><?= html_escape($rc->creator_name); ?></small></td>
                                        <td><?= html_escape($rc->platform); ?> (<?= (int) $rc->usage_rights_days; ?>d)</td>
                                        <td><?= q4i_creator_money($rc->rate); ?></td>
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
