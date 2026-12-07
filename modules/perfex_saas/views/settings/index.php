<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>

<div class="alert alert-info tw-mb-4">
    <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-2">
        <div>
            <strong><i class="fa fa-book tw-mr-1"></i> <?= _l('perfex_saas_q4i_settings_help_title'); ?></strong>
            <span class="tw-ml-1"><?= _l('perfex_saas_q4i_settings_help_desc'); ?></span>
        </div>
        <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/guide'); ?>" class="btn btn-primary btn-xs">
            <i class="fa fa-book"></i> <?= _l('perfex_saas_q4i_manual_open_btn'); ?>
        </a>
    </div>
</div>

<div class="horizontal-scrollable-tabs panel-full-width-tabs">
    <div class="scroller arrow-left tw-mt-px"><i class="fa fa-angle-left"></i></div>
    <div class="scroller arrow-right tw-mt-px"><i class="fa fa-angle-right"></i></div>
    <div class="horizontal-tabs">
        <ul class="nav nav-tabs nav-tabs-horizontal" role="tablist">
            <?php
            // Define tab data as an array for better maintainability
            $tabs = [
                ['id' => 'general', 'label' => _l('settings_group_general')],
                ['id' => 'seo', 'label' => _l('perfex_saas_q4i_seo_settings_tab')],
                ['id' => 'tenants_seed', 'label' => _l('perfex_saas_tenants_seed')],
                ['id' => 'modules', 'label' => _l('perfex_saas_settings_modules')],
                ['id' => 'services', 'label' => _l('perfex_saas_settings_services')],
                ['id' => 'integrations', 'label' => _l('perfex_saas_settings_integrations')],
                ['id' => 'api', 'label' => _l('perfex_saas_api')],
                ['id' => 'miscellaneous', 'label' => _l('perfex_saas_settings_miscellaneous')],
            ];

            // Loop through the tabs to generate navigation
            foreach ($tabs as $tab) {
                $isActive = ($tab['id'] === 'general') ? 'active' : '';
            ?>
            <li role="presentation" class="<?php echo $isActive; ?>">
                <a href="#<?php echo $tab['id']; ?>" aria-controls="<?php echo $tab['id']; ?>" role="tab"
                    data-toggle="tab">
                    <?php echo $tab['label']; ?>
                </a>
            </li>
            <?php
            }
            ?>
        </ul>
    </div>
</div>

<div class="tab-content mtop30">
    <?php
    // Loop through the tab content files
    foreach ($tabs as $tab) {
        $tabId = $tab['id'];
        $tabFile = !empty($tab['file']) ? $tab['file'] : $tabId . '.php';
        $isActive = ($tabId === 'general') ? 'active' : '';
    ?>
    <div role="tabpanel" class="tab-pane <?php echo $isActive; ?>" id="<?php echo $tabId; ?>">
        <?php require($tabFile); ?>
    </div>
    <?php
    }
    ?>
</div>