<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2 tw-mb-4">
                    <div class="tw-flex tw-flex-wrap tw-gap-2">
                        <?php if (staff_can('create', 'perfex_saas_packages') && !empty($packages)) { ?>
                        <a href="<?php echo admin_url(PERFEX_SAAS_ROUTE_NAME . '/packages/create'); ?>"
                            class="btn btn-primary">
                            <i class="fa-regular fa-plus tw-mr-1"></i>
                            <?php echo _l('perfex_saas_new_package'); ?>
                        </a>
                        <?php } ?>
                        <?php if (staff_can('create', 'perfex_saas_packages') && empty($has_all_q4i_starters)) { ?>
                        <a href="<?php echo admin_url(PERFEX_SAAS_ROUTE_NAME . '/packages/seed_q4i_defaults'); ?>"
                            class="btn btn-success">
                            <i class="fa fa-magic tw-mr-1"></i>
                            <?php echo _l('perfex_saas_q4i_seed_starters_btn'); ?>
                        </a>
                        <?php } ?>
                    </div>
                    <a href="<?php echo admin_url(PERFEX_SAAS_ROUTE_NAME . '/guide'); ?>" class="btn btn-default btn-sm">
                        <i class="fa fa-book tw-mr-1"></i> <?php echo _l('perfex_saas_q4i_manual_menu'); ?>
                    </a>
                </div>

                <?php if (!empty($gateway_status)) : ?>
                <div class="panel_s tw-mb-4">
                    <div class="panel-body tw-py-3">
                        <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3">
                            <div>
                                <strong><?= _l('perfex_saas_q4i_gateway_readiness_title'); ?>:</strong>
                                <span class="text-muted tw-ml-1"><?= _l('perfex_saas_q4i_gateway_readiness_hint'); ?></span>
                            </div>
                            <div class="tw-flex tw-flex-wrap tw-gap-2 tw-items-center">
                                <?php foreach ($gateway_status as $gw) : ?>
                                    <span class="label <?= $gw['ready'] ? 'label-success' : 'label-warning'; ?>" style="padding:5px 8px;">
                                        <i class="fa <?= $gw['ready'] ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                                        <?= html_escape($gw['label']); ?>:
                                        <?= $gw['ready'] ? _l('perfex_saas_q4i_gateway_ready') : (!$gw['module_active'] ? _l('perfex_saas_q4i_gateway_module_inactive') : _l('perfex_saas_q4i_gateway_enable_in_settings')); ?>
                                    </span>
                                <?php endforeach; ?>
                                <a href="<?= admin_url('modules'); ?>" class="btn btn-default btn-xs"><?= _l('modules'); ?></a>
                                <a href="<?= admin_url('settings?group=payment_gateways'); ?>" class="btn btn-info btn-xs"><?= _l('settings_sales_heading_gateways'); ?></a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="panel_s">
                    <div class="panel-body panel-table-full">
                        <?php if (empty($packages)) : ?>
                        <?php if (staff_can('create', 'perfex_saas_packages')) { ?>
                        <div class="text-center">
                            <div class="tw-mb-4"><?= _l('perfex_saas_create_your_first_package'); ?></div>
                            <a href="<?php echo admin_url(PERFEX_SAAS_ROUTE_NAME . '/packages/create'); ?>"
                                class="btn btn-primary">
                                <i class="fa-regular fa-plus tw-mr-1"></i>
                                <?php echo _l('perfex_saas_new_package'); ?>
                            </a>
                        </div>
                        <?php } ?>
                        <?php endif ?>
                        <?php $this->view('packages/list'); ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>


<?php init_tail(); ?>
<?php get_instance()->load->view(PERFEX_SAAS_MODULE_NAME . '/includes/add_user_to_package_modal'); ?>
</body>

</html>