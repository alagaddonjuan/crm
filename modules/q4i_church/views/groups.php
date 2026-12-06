<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_church/partials/mode_banner', ['active_nav' => 'groups']); ?>

            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">Add Home Cell or Ministry Department</h4>
                        <?= form_open(admin_url('q4i_church/save_group')); ?>
                            <div class="form-group"><label>Unit / Cell Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Type</label>
                                        <select name="group_type" class="form-control">
                                            <option value="Cell Fellowship">Home Cell Fellowship</option>
                                            <option value="Ministry Team">Service / Ministry Team</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6"><div class="form-group"><label>Leader Name</label><input type="text" name="leader_name" class="form-control"></div></div>
                            </div>
                            <div class="form-group"><label>Meeting Schedule</label><input type="text" name="meeting_schedule" value="Wednesdays 6:30 PM" class="form-control"></div>
                            <button type="submit" class="btn btn-primary btn-block">Save Group</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">House Fellowships &amp; Serving Units</h4>
                        <table class="table table-striped">
                            <thead><tr><th>Name</th><th>Category</th><th>Leader</th><th>Schedule</th><th>Campus</th></tr></thead>
                            <tbody>
                                <?php foreach ($groups as $g) : ?>
                                    <tr>
                                        <td><strong><?= html_escape($g->name); ?></strong></td>
                                        <td><span class="label label-info"><?= html_escape($g->group_type); ?></span></td>
                                        <td><?= html_escape($g->leader_name); ?></td>
                                        <td class="small"><?= html_escape($g->meeting_schedule); ?></td>
                                        <td class="small text-muted"><?= html_escape($g->campus_name); ?></td>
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
