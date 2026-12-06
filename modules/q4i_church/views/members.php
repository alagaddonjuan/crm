<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_church/partials/mode_banner', ['active_nav' => 'members']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-user-plus text-primary"></i> Register Member / First-Timer</h4>
                        <?= form_open(admin_url('q4i_church/save_member')); ?>
                            <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Phone / WhatsApp</label><input type="text" name="phone" class="form-control"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Email</label><input type="email" name="email" class="form-control"></div></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Stage</label>
                                        <select name="membership_stage" class="form-control">
                                            <option value="first_timer">First-Timer Guest</option>
                                            <option value="new_convert">New Convert</option>
                                            <option value="member" selected>Full Member</option>
                                            <option value="worker">Ministry Worker</option>
                                            <option value="minister">Pastor / Minister</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Cell / Team</label>
                                        <select name="group_id" class="form-control">
                                            <option value="0">-- Unassigned --</option>
                                            <?php foreach ($groups as $g) : ?>
                                                <option value="<?= (int) $g->id; ?>"><?= html_escape($g->name); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <?php if ($settings['enable_campuses']) : ?>
                            <div class="form-group">
                                <label>Campus / Branch</label>
                                <select name="campus_id" class="form-control">
                                    <?php foreach ($campuses as $cp) : ?>
                                        <option value="<?= (int) $cp->id; ?>"><?= html_escape($cp->name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="form-group"><label>Prayer Request / Notes</label><textarea name="prayer_request" rows="2" class="form-control"></textarea></div>
                            <button type="submit" class="btn btn-primary btn-block">Save Member Profile</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3 tw-gap-2">
                            <h4 class="tw-my-0 tw-font-bold">Congregation &amp; First-Timer Directory</h4>
                            <div class="tw-flex tw-gap-2">
                                <a href="<?= admin_url('q4i_church/members'); ?>" class="btn btn-xs <?= $filter_stage === '' ? 'btn-primary' : 'btn-default'; ?>">All</a>
                                <a href="<?= admin_url('q4i_church/members?stage=first_timer'); ?>" class="btn btn-xs <?= $filter_stage === 'first_timer' ? 'btn-warning' : 'btn-default'; ?>">First-Timers</a>
                                <a href="<?= admin_url('q4i_church/members?stage=member'); ?>" class="btn btn-xs <?= $filter_stage === 'member' ? 'btn-success' : 'btn-default'; ?>">Members</a>
                                <a href="<?= admin_url('q4i_church/members?stage=worker'); ?>" class="btn btn-xs <?= $filter_stage === 'worker' ? 'btn-info' : 'btn-default'; ?>">Workers</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Member</th><th>Stage</th><th>Cell / Campus</th><th>Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($members)) : ?>
                                        <tr><td colspan="4" class="text-center text-muted">No church members or first-timers recorded yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($members as $m) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= html_escape($m->full_name); ?></strong><br>
                                                <small class="text-muted"><?= html_escape($m->member_code); ?> · <?= html_escape($m->phone ?: $m->email); ?></small>
                                            </td>
                                            <td><span class="label label-<?= $m->membership_stage === 'first_timer' ? 'warning' : 'info'; ?>"><?= html_escape(ucwords(str_replace('_', ' ', $m->membership_stage))); ?></span></td>
                                            <td class="small"><?= html_escape($m->group_name ?: 'Unassigned'); ?><br><span class="text-muted"><?= html_escape($m->campus_name); ?></span></td>
                                            <td>
                                                <a href="<?= admin_url('q4i_church/member/' . (int) $m->id); ?>" class="btn btn-primary btn-xs">Follow-Up &amp; Giving</a>
                                                <a href="<?= site_url('church/portal/' . $m->portal_token); ?>" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-qrcode"></i> Portal</a>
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
