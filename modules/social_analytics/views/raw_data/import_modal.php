<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="modal fade" id="import_csv_modal" tabindex="-1" role="dialog" aria-labelledby="importCsvModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="importCsvModalLabel">
                    <i class="fa fa-upload mright5 text-info"></i><?php echo _l('sa_import_csv'); ?> - <?php echo ucfirst($platform); ?>
                </h4>
            </div>

            <?php echo form_open_multipart(admin_url('social_analytics/import_csv'), ['id' => 'import_csv_form']); ?>
            <div class="modal-body">
                <div class="alert alert-info">
                    <p><i class="fa fa-info-circle mright5"></i>Need a formatting reference? Download our pre-configured CSV template:</p>
                    <a href="<?php echo admin_url('social_analytics/download_sample_template/' . html_escape($platform) . '/daily_metrics'); ?>" id="download_sample_link" class="btn btn-default btn-xs mtop5">
                        <i class="fa fa-download mright5"></i><?php echo _l('sa_download_template'); ?> (.CSV)
                    </a>
                </div>

                <div class="form-group">
                    <label for="import_account_id" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_select_account'); ?></label>
                    <select name="account_id" id="import_account_id" class="selectpicker" data-width="100%" data-live-search="true" required="required">
                        <option value=""><?php echo _l('sa_select_account'); ?></option>
                        <?php if (!empty($accounts)) {
                            foreach ($accounts as $acc) { ?>
                                <option value="<?php echo (int)$acc['id']; ?>"><?php echo html_escape($acc['account_name'] . ' (' . $acc['account_external_id'] . ')'); ?></option>
                            <?php }
                        } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="import_data_type" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_data_type'); ?></label>
                    <select name="data_type" id="import_data_type" class="selectpicker" data-width="100%" onchange="update_sample_link(this.value);">
                        <option value="daily_metrics" selected><?php echo _l('sa_data_type_metrics'); ?></option>
                        <option value="posts"><?php echo _l('sa_data_type_posts'); ?></option>
                        <option value="demographics"><?php echo _l('sa_data_type_demographics'); ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="csv_file" class="control-label"><small class="req text-danger">* </small><?php echo _l('sa_csv_file'); ?></label>
                    <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv" required="required">
                    <p class="help-block text-muted small">Duplicate dates for the same account will be updated automatically (deduplicated).</p>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-info"><?php echo _l('sa_import_csv'); ?></button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script>
    function update_sample_link(dataType) {
        var baseUrl = '<?php echo admin_url('social_analytics/download_sample_template/' . html_escape($platform) . '/'); ?>';
        $('#download_sample_link').attr('href', baseUrl + dataType);
    }
</script>

