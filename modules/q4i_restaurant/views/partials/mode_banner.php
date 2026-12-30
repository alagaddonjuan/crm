<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$activeNav   = $active_nav ?? '';
$venueMode   = $settings['venue_mode'] ?? 'dine_in';
$qrMode      = $settings['qr_mode'] ?? 'self_order_pay_later';
$billingMode = $settings['billing_mode'] ?? 'invoice_sync';
$stockMode   = $settings['stock_mode'] ?? 'dish_portion';
?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#0B3A75;">
                <i class="fa fa-utensils tw-mr-2 text-primary"></i><?= html_escape($title ?? _l('q4i_restaurant')); ?>
            </h4>
            <?php
            $bannerCI = &get_instance();
            $bannerBranches = isset($branches) ? $branches : ($bannerCI->db->table_exists(db_prefix() . 'q4i_rest_branches')
                ? $bannerCI->db->where('is_active', 1)->order_by('is_hub_strong_room', 'ASC')->order_by('id', 'ASC')->get(db_prefix() . 'q4i_rest_branches')->result()
                : []);
            $bannerActiveId = isset($active_branch_id) ? (int) $active_branch_id : q4i_restaurant_resolve_active_branch_id($bannerBranches);
            ?>
            <?php if (!empty($bannerBranches)) : ?>
                <select class="form-control input-sm" style="width:auto;display:inline-block;height:26px;padding:2px 8px;font-size:12px;font-weight:600;"
                        onchange="window.location='<?= admin_url('q4i_restaurant/switch_branch/'); ?>' + this.value;">
                    <?php foreach ($bannerBranches as $bOpt) : ?>
                        <option value="<?= (int) $bOpt->id; ?>" <?= (int) $bOpt->id === $bannerActiveId ? 'selected' : ''; ?>>
                            Branch: <?= html_escape($bOpt->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <span class="label label-info">Venue: <?= html_escape(strtoupper(str_replace('_', ' ', $venueMode))); ?></span>
            <span class="label label-primary">QR: <?= html_escape(strtoupper(str_replace('_', ' ', $qrMode))); ?></span>
            <span class="label label-success"><?= $billingMode === 'invoice_sync' ? 'Invoice Sync' : 'Standalone POS'; ?></span>
            <span class="label label-default"><?= $stockMode === 'warehouse_bom' ? 'Warehouse BOM' : 'Portion Stock'; ?></span>
            <span id="q4i-pwa-status-badge" class="label label-success">POS ONLINE (PWA)</span>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= admin_url('q4i_restaurant/pos'); ?>" class="btn <?= $activeNav === 'pos' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-cash-register"></i> <?= _l('q4i_rest_pos'); ?>
            </a>
            <?php if ($venueMode !== 'counter') : ?>
                <a href="<?= admin_url('q4i_restaurant/tables'); ?>" class="btn <?= $activeNav === 'tables' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-table-cells"></i> <?= _l('q4i_rest_tables'); ?>
                </a>
            <?php endif; ?>
            <a href="<?= admin_url('q4i_restaurant/kitchen'); ?>" class="btn <?= $activeNav === 'kitchen' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-fire"></i> <?= _l('q4i_rest_kitchen'); ?>
            </a>
            <a href="<?= admin_url('q4i_restaurant/orders'); ?>" class="btn <?= $activeNav === 'orders' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-receipt"></i> <?= _l('q4i_rest_orders'); ?>
            </a>
            <a href="<?= admin_url('q4i_restaurant/menu'); ?>" class="btn <?= $activeNav === 'menu' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-book-open"></i> <?= _l('q4i_rest_menu'); ?>
            </a>
            <a href="<?= admin_url('q4i_restaurant/reports'); ?>" class="btn <?= $activeNav === 'reports' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-chart-pie"></i> Z-Report
            </a>
            <a href="<?= admin_url('q4i_restaurant/branches'); ?>" class="btn <?= $activeNav === 'branches' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-code-branch"></i> Branches &amp; P&amp;L
            </a>
            <a href="<?= admin_url('q4i_restaurant/petty_cash'); ?>" class="btn <?= $activeNav === 'petty_cash' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-wallet"></i> Petty Cash
            </a>
            <a href="<?= admin_url('q4i_restaurant/night_audit'); ?>" class="btn <?= $activeNav === 'night_audit' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-moon"></i> Night Audit
            </a>
            <a href="<?= admin_url('q4i_restaurant/supply_chain'); ?>" class="btn <?= $activeNav === 'supply_chain' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-boxes-stacked"></i> Strong Room &amp; Stock
            </a>
            <a href="<?= admin_url('q4i_restaurant/operations_hr'); ?>" class="btn <?= $activeNav === 'operations_hr' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-user-shield"></i> Clock-In, Fleet &amp; HR
            </a>
            <a href="<?= admin_url('q4i_restaurant/executive'); ?>" class="btn <?= $activeNav === 'executive' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-robot"></i> Executive &amp; AI Hub
            </a>
            <?php if (is_admin() || staff_can('edit', 'q4i_restaurant')) : ?>
                <a href="<?= admin_url('q4i_restaurant/settings'); ?>" class="btn <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
            <a href="<?= admin_url('q4i_restaurant/demo_hub'); ?>" class="btn <?= $activeNav === 'demo_hub' ? 'btn-warning' : 'btn-default'; ?>">
                <i class="fa fa-display"></i> 702 Demo
            </a>
        </div>
    </div>
</div>

<?php include(__DIR__ . '/demo_702_tour_bar.php'); ?>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_restaurant'))) : ?>
<div class="col-md-12 tw-mb-4" id="q4i-rest-onboarding-banner">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #0878F8;">
        <div class="panel-body">
            <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-mb-3">
                <div>
                    <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#0B3A75;">
                        <i class="fa fa-wand-magic-sparkles text-primary tw-mr-2"></i><?= _l('q4i_rest_onboarding_banner_title'); ?>
                    </h4>
                    <p class="text-muted tw-mb-0"><?= _l('q4i_rest_onboarding_banner_desc'); ?></p>
                </div>
                <a href="<?= admin_url('q4i_restaurant/settings'); ?>" class="btn btn-default btn-xs">
                    Advanced Custom Rules <i class="fa fa-arrow-right"></i>
                </a>
            </div>
            <div class="row">
                <?php foreach (q4i_restaurant_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#f8fafc;height:100%;">
                            <span class="label label-primary tw-mb-2" style="background:<?= html_escape($preset['color']); ?>;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-mt-1 tw-mb-1 tw-font-bold"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_restaurant/apply_preset'), ['style' => 'margin:0;']); ?>
                                <input type="hidden" name="preset" value="<?= html_escape($key); ?>">
                                <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                    <i class="fa fa-check"></i> <?= _l('q4i_rest_apply_preset'); ?>
                                </button>
                            <?= form_close(); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
