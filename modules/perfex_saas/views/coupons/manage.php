<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="tw-flex tw-justify-between tw-items-center tw-mb-4">
                    <h4 class="tw-mt-0 tw-font-semibold tw-text-lg tw-text-neutral-700">
                        <i class="fa fa-ticket tw-mr-2 text-primary"></i><?= _l('perfex_saas_q4i_coupons'); ?>
                    </h4>
                    <button type="button" class="btn btn-primary" onclick="q4iOpenCouponModal()">
                        <i class="fa-regular fa-plus tw-mr-1"></i> <?= _l('perfex_saas_q4i_new_coupon'); ?>
                    </button>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="0" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th><?= _l('perfex_saas_q4i_coupon_code'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_discount'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_duration'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_usage'); ?></th>
                                        <th><?= _l('perfex_saas_q4i_expires_at'); ?></th>
                                        <th><?= _l('perfex_saas_company_status'); ?></th>
                                        <th><?= _l('perfex_saas_options'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($coupons as $c) : ?>
                                        <tr>
                                            <td><code><strong><?= html_escape($c->code); ?></strong></code></td>
                                            <td>
                                                <?= $c->discount_type === 'percent'
                                                    ? number_format((float) $c->discount_value, 2) . '%'
                                                    : app_format_money($c->discount_value, $currency); ?>
                                            </td>
                                            <td>
                                                <span class="label <?= $c->duration === 'recurring' ? 'label-info' : 'label-default'; ?>">
                                                    <?= $c->duration === 'recurring' ? _l('perfex_saas_q4i_duration_recurring') : _l('perfex_saas_q4i_duration_once'); ?>
                                                </span>
                                            </td>
                                            <td><?= (int) $c->used_count; ?> / <?= (int) $c->max_uses > 0 ? (int) $c->max_uses : _l('perfex_saas_unlimited'); ?></td>
                                            <td><?= $c->expires_at ? _d($c->expires_at) : _l('perfex_saas_q4i_never'); ?></td>
                                            <td>
                                                <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons/toggle/' . $c->id); ?>">
                                                    <span class="label <?= (int) $c->status === 1 ? 'label-success' : 'label-danger'; ?>">
                                                        <?= (int) $c->status === 1 ? _l('perfex_saas_active') : _l('perfex_saas_inactive'); ?>
                                                    </span>
                                                </a>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-default btn-xs"
                                                    onclick='q4iOpenCouponModal(<?= json_encode([
                                                        "id"             => (int) $c->id,
                                                        "code"           => $c->code,
                                                        "discount_type"  => $c->discount_type,
                                                        "discount_value" => $c->discount_value,
                                                        "duration"       => $c->duration,
                                                        "max_uses"       => (int) $c->max_uses,
                                                        "expires_at"     => $c->expires_at,
                                                        "package_ids"    => json_decode((string) $c->package_ids, true) ?: [],
                                                        "status"         => (int) $c->status,
                                                    ]); ?>)'>
                                                    <i class="fa fa-pen"></i>
                                                </button>
                                                <a href="<?= admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons/delete/' . $c->id); ?>" class="btn btn-danger btn-xs _delete">
                                                    <i class="fa fa-trash"></i>
                                                </a>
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

<div class="modal fade" id="q4iCouponModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?= form_open(admin_url(PERFEX_SAAS_ROUTE_NAME . '/coupons/save'), ['id' => 'q4i-coupon-form']); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="q4iCouponModalTitle"><?= _l('perfex_saas_q4i_new_coupon'); ?></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="coupon_id" value="">
                <div class="form-group">
                    <label for="coupon_code"><?= _l('perfex_saas_q4i_coupon_code'); ?></label>
                    <input type="text" class="form-control text-uppercase" name="code" id="coupon_code" placeholder="e.g. LAUNCH50" required>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="discount_type"><?= _l('perfex_saas_q4i_discount_type'); ?></label>
                            <select class="form-control" name="discount_type" id="discount_type">
                                <option value="percent"><?= _l('perfex_saas_q4i_percent'); ?> (%)</option>
                                <option value="fixed"><?= _l('perfex_saas_q4i_fixed'); ?> (<?= html_escape($currency->name); ?>)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="discount_value"><?= _l('perfex_saas_q4i_discount_value'); ?></label>
                            <input type="number" step="0.01" min="0.01" class="form-control" name="discount_value" id="discount_value" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="coupon_duration"><?= _l('perfex_saas_q4i_duration'); ?></label>
                            <select class="form-control" name="duration" id="coupon_duration">
                                <option value="once"><?= _l('perfex_saas_q4i_duration_once'); ?></option>
                                <option value="recurring"><?= _l('perfex_saas_q4i_duration_recurring'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="max_uses"><?= _l('perfex_saas_q4i_max_uses'); ?> (0 = <?= _l('perfex_saas_unlimited'); ?>)</label>
                            <input type="number" min="0" step="1" class="form-control" name="max_uses" id="max_uses" value="0">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="expires_at"><?= _l('perfex_saas_q4i_expires_at'); ?></label>
                            <input type="date" class="form-control" name="expires_at" id="expires_at">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="coupon_status"><?= _l('perfex_saas_company_status'); ?></label>
                            <select class="form-control" name="status" id="coupon_status">
                                <option value="1"><?= _l('perfex_saas_active'); ?></option>
                                <option value="0"><?= _l('perfex_saas_inactive'); ?></option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="package_ids"><?= _l('perfex_saas_q4i_coupon_packages_hint'); ?></label>
                    <select class="form-control selectpicker" name="package_ids[]" id="package_ids" multiple data-width="100%" data-none-selected-text="<?= _l('perfex_saas_q4i_all_packages'); ?>">
                        <?php foreach ($packages as $pkg) : ?>
                            <option value="<?= (int) $pkg->id; ?>"><?= html_escape($pkg->name); ?> (<?= app_format_money($pkg->price, $currency); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?= _l('close'); ?></button>
                <button type="submit" class="btn btn-primary"><?= _l('submit'); ?></button>
            </div>
        </div>
        <?= form_close(); ?>
    </div>
</div>
<?php init_tail(); ?>
<script>
function q4iOpenCouponModal(data) {
    data = data || {};
    $('#coupon_id').val(data.id || '');
    $('#coupon_code').val(data.code || '');
    $('#discount_type').val(data.discount_type || 'percent');
    $('#discount_value').val(data.discount_value || '');
    $('#coupon_duration').val(data.duration || 'once');
    $('#max_uses').val(typeof data.max_uses !== 'undefined' ? data.max_uses : 0);
    $('#expires_at').val(data.expires_at || '');
    $('#coupon_status').val(typeof data.status !== 'undefined' ? data.status : 1);
    $('#package_ids').selectpicker('val', (data.package_ids || []).map(String));
    $('#q4iCouponModalTitle').text(data.id ? '<?= _l('perfex_saas_edit'); ?>' : '<?= _l('perfex_saas_q4i_new_coupon'); ?>');
    $('#q4iCouponModal').modal('show');
}
</script>
</body>
</html>
