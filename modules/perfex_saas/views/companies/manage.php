<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2 tw-mb-2 sm:tw-mb-4">
                    <div>
                        <?php if (staff_can('create', 'perfex_saas_companies')) { ?>
                        <a href="<?php echo admin_url(PERFEX_SAAS_ROUTE_NAME . '/companies/create'); ?>" class="btn btn-primary">
                            <i class="fa-regular fa-plus tw-mr-1"></i>
                            <?php echo _l('perfex_saas_new_company'); ?>
                        </a>
                        <?php } ?>
                    </div>
                    <a href="<?php echo admin_url(PERFEX_SAAS_ROUTE_NAME . '/guide'); ?>" class="btn btn-default btn-sm">
                        <i class="fa fa-book tw-mr-1"></i> <?php echo _l('perfex_saas_q4i_manual_menu'); ?>
                    </a>
                </div>
                <div class="panel_s tenants-table">
                    <div class="panel-body panel-table-full">
                        <?php render_datatable([
                            _l('perfex_saas_name'),
                            _l('perfex_saas_clients_list_company'),
                            _l('perfex_saas_company_status'),
                            _l('perfex_saas_subscription'),
                            _l('perfex_saas_data_location'),
                            _l('perfex_saas_modules'),
                            _l('perfex_saas_date_created'),
                            _l('perfex_saas_options'),
                        ], 'companies'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    "use strict";
    $(function() {
        initDataTable('.table-companies', window.location.href, undefined, [5], undefined, [6, "desc"]);
    });
</script>
</body>

</html>