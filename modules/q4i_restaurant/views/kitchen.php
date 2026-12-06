<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $active_nav = 'kitchen'; include(__DIR__ . '/partials/mode_banner.php'); ?>

            <div class="col-md-12 tw-mb-3">
                <div class="panel_s tw-mb-0" style="background:#0f172a;color:#fff;">
                    <div class="panel-body tw-flex tw-flex-wrap tw-justify-between tw-items-center">
                        <div class="btn-group btn-group-sm">
                            <?php foreach (['all' => 'All Stations', 'kitchen' => 'Main Kitchen', 'grill' => 'Grill & Suya', 'bar' => 'Bar & Drinks', 'bakery' => 'Bakery'] as $stKey => $stLabel) : ?>
                                <a href="<?= admin_url('q4i_restaurant/kitchen?station=' . $stKey); ?>"
                                   class="btn <?= $station === $stKey ? 'btn-primary' : 'btn-default'; ?>">
                                    <?= html_escape($stLabel); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="small">
                            Auto-refresh every <strong><?= (int) $settings['kds_refresh_seconds']; ?>s</strong>
                            &middot; Active Tickets: <strong id="q4i-kds-count"><?= count($tickets); ?></strong>
                            <button type="button" class="btn btn-info btn-xs tw-ml-2" onclick="window.location.reload()">
                                <i class="fa fa-refresh"></i> Refresh Now
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="q4i-kds-board">
                <?php if (empty($tickets)) : ?>
                    <div class="col-md-12">
                        <div class="panel_s">
                            <div class="panel-body text-center tw-py-12">
                                <i class="fa fa-check-circle fa-3x text-success tw-mb-3"></i>
                                <h4>Kitchen Queue Clear</h4>
                                <p class="text-muted">All active dishes and bar tickets have been completed.</p>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <?php foreach ($tickets as $tk) :
                        $mins = max(0, (int) floor((time() - strtotime($tk->kitchen_fired_at ?: $tk->created_at)) / 60));
                        $headerColor = '#0878F8';
                        if ($tk->status === 'pending_approval' || $tk->status === 'awaiting_payment') {
                            $headerColor = '#7c3aed';
                        } elseif ($tk->status === 'ready') {
                            $headerColor = '#10b981';
                        } elseif ($mins >= 20) {
                            $headerColor = '#dc2626';
                        } elseif ($mins >= 10) {
                            $headerColor = '#d97706';
                        }
                    ?>
                        <div class="col-md-4 col-sm-6 tw-mb-4">
                            <div class="panel_s tw-mb-0" style="border-top:5px solid <?= $headerColor; ?>;">
                                <div class="panel-body">
                                    <div class="tw-flex tw-justify-between tw-items-start tw-mb-2">
                                        <div>
                                            <span class="badge" style="background:<?= $headerColor; ?>;font-size:13px;">
                                                Token #<?= (int) $tk->token_number; ?>
                                            </span>
                                            <strong class="tw-ml-1"><?= html_escape($tk->order_number); ?></strong>
                                            <div class="small text-muted tw-mt-1">
                                                <?= $tk->table_name ? '<strong>' . html_escape($tk->table_name) . '</strong>' : ucfirst(str_replace('_', ' ', $tk->order_type)); ?>
                                                <?php if ($tk->customer_name) : ?> &middot; <?= html_escape($tk->customer_name); ?><?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="label label-default"><?= $mins; ?>m</span><br>
                                            <span class="label label-info tw-mt-1"><?= strtoupper(str_replace('_', ' ', $tk->status)); ?></span>
                                        </div>
                                    </div>

                                    <ul class="list-group tw-mb-3">
                                        <?php foreach ($tk->items as $it) : ?>
                                            <li class="list-group-item tw-py-2">
                                                <div class="tw-flex tw-justify-between">
                                                    <span><strong><?= (int) $it->qty; ?>x</strong> <?= html_escape($it->item_name); ?></span>
                                                    <span class="label label-default"><?= strtoupper($it->station); ?></span>
                                                </div>
                                                <?php if ($it->modifiers_text) : ?>
                                                    <div class="small text-primary">+ <?= html_escape($it->modifiers_text); ?></div>
                                                <?php endif; ?>
                                                <?php if ($it->kitchen_note) : ?>
                                                    <div class="small text-danger"><strong>Note:</strong> <?= html_escape($it->kitchen_note); ?></div>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>

                                    <div class="tw-flex tw-flex-wrap tw-gap-2">
                                        <?php if ($tk->status === 'pending_approval') : ?>
                                            <button type="button" class="btn btn-primary btn-sm tw-flex-1" onclick="q4iKdsAction(<?= (int) $tk->id; ?>, 'approve_fire')">
                                                <i class="fa fa-check"></i> Approve QR Order &amp; Fire
                                            </button>
                                        <?php elseif ($tk->status === 'awaiting_payment') : ?>
                                            <span class="text-warning small"><i class="fa fa-clock"></i> Waiting for guest online payment...</span>
                                        <?php elseif ($tk->status === 'queued') : ?>
                                            <button type="button" class="btn btn-warning btn-sm tw-flex-1" onclick="q4iKdsAction(<?= (int) $tk->id; ?>, 'preparing')">
                                                Start Cooking
                                            </button>
                                        <?php elseif ($tk->status === 'preparing') : ?>
                                            <button type="button" class="btn btn-success btn-sm tw-flex-1" onclick="q4iKdsAction(<?= (int) $tk->id; ?>, 'ready')">
                                                Mark Ready
                                            </button>
                                        <?php elseif ($tk->status === 'ready') : ?>
                                            <button type="button" class="btn btn-info btn-sm tw-flex-1" onclick="q4iKdsAction(<?= (int) $tk->id; ?>, 'served')">
                                                Mark Served
                                            </button>
                                        <?php endif; ?>

                                        <?php if (!empty($tk->customer_phone) && $tk->status === 'ready') :
                                            $waPhone = preg_replace('/[^0-9]/', '', $tk->customer_phone);
                                            $waMsg   = rawurlencode('Hello ' . ($tk->customer_name ?: 'Guest') . ', your order #' . $tk->order_number . ' (Token #' . $tk->token_number . ') is READY!');
                                        ?>
                                            <a href="https://wa.me/<?= $waPhone; ?>?text=<?= $waMsg; ?>" target="_blank" class="btn btn-success btn-sm" title="Notify on WhatsApp">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
const Q4I_KDS_STATION = <?= json_encode($station); ?>;
function q4iKdsAction(orderId, nextStatus) {
    $.post(admin_url + 'q4i_restaurant/kds_update', {
        order_id: orderId,
        status: nextStatus,
        station: Q4I_KDS_STATION === 'all' ? '' : Q4I_KDS_STATION
    }).done(function(res) {
        if (res.ok) window.location.reload();
        else alert_float('danger', res.message || 'Update failed');
    });
}
setTimeout(function() { window.location.reload(); }, <?= max(5, (int) $settings['kds_refresh_seconds']) * 1000; ?>);
</script>
