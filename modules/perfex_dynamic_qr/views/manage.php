<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<script src="https://unpkg.com/qr-code-styling@1.5.0/lib/qr-code-styling.js"></script>

<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="_buttons tw-mb-4 flex items-center justify-between">
                    <a href="<?php echo admin_url('perfex_dynamic_qr/dynamic_qr/create?type=marketing'); ?>" class="btn btn-primary mright5">
                        <i class="fa-solid fa-plus tw-mr-1"></i> New Marketing Dynamic QR
                    </a>
                    <a href="<?php echo admin_url('perfex_dynamic_qr/dynamic_qr/staff_cards'); ?>" class="btn btn-default">
                        <i class="fa-solid fa-id-card tw-mr-1"></i> View Staff NFC Cards
                    </a>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin font-bold text-lg"><i class="fa-solid fa-qrcode tw-mr-2 text-primary"></i> Dynamic QR Codes & Tracking</h4>
                        <p class="text-muted text-sm tw-mb-4">Each QR code encodes a permanent short link. You can change where it points (website, call, WhatsApp, email) anytime without reprinting physical codes.</p>
                        <hr class="hr-panel-heading" />

                        <div class="table-responsive">
                            <table class="table dt-table" data-order-col="4" data-order-type="desc">
                                <thead>
                                    <tr>
                                        <th>Title & Type</th>
                                        <th>Dynamic Short Link</th>
                                        <th>Action on Scan</th>
                                        <th>Total Scans</th>
                                        <th>Created</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($qrs as $qr) { 
                                        $full_qr_url = site_url('perfex_dynamic_qr/qr/' . $qr['slug']);
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo html_escape($qr['title']); ?></strong>
                                            <br>
                                            <span class="label <?php echo $qr['type'] === 'staff' ? 'label-info' : 'label-success'; ?>">
                                                <?php echo $qr['type'] === 'staff' ? '<i class="fa fa-user"></i> Staff Card' : '<i class="fa fa-bullhorn"></i> Marketing'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <code class="text-primary font-bold"><?php echo $full_qr_url; ?></code>
                                            <button type="button" class="btn btn-xs btn-default copy-btn" onclick="copyToClipboard('<?php echo $full_qr_url; ?>')" title="Copy Link">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </td>
                                        <td>
                                            <?php if ($qr['type'] === 'marketing') { 
                                                $t = $qr['target_url'];
                                                if (strpos($t, 'tel:') === 0) {
                                                    echo '<span class="label label-info"><i class="fa fa-phone"></i> Call: ' . html_escape(substr($t, 4)) . '</span>';
                                                } elseif (strpos($t, 'mailto:') === 0) {
                                                    echo '<span class="label label-warning"><i class="fa fa-envelope"></i> Email: ' . html_escape(explode('?', substr($t, 7))[0]) . '</span>';
                                                } elseif (strpos($t, 'wa.me') !== false) {
                                                    echo '<span class="label label-success"><i class="fa-brands fa-whatsapp"></i> WhatsApp</span>';
                                                } elseif (strpos($t, 'sms:') === 0) {
                                                    echo '<span class="label label-primary"><i class="fa fa-comment"></i> SMS</span>';
                                                } else {
                                            ?>
                                                <a href="<?php echo html_escape($qr['target_url']); ?>" target="_blank" class="tw-truncate block tw-max-w-xs">
                                                    <i class="fa fa-globe tw-mr-1"></i> <?php echo html_escape($qr['target_url']); ?> <i class="fa fa-external-link"></i>
                                                </a>
                                            <?php } } else { ?>
                                                <span class="text-muted"><i class="fa fa-id-card"></i> Digital Business Card</span>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary font-bold"><?php echo (int) $qr['total_scans']; ?></span>
                                        </td>
                                        <td><?php echo _dt($qr['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo admin_url('perfex_dynamic_qr/dynamic_qr/change_qr_status/' . $qr['id'] . '/' . ($qr['is_active'] ? 0 : 1)); ?>" title="Click to toggle Active/Inactive">
                                                <span class="label <?php echo $qr['is_active'] ? 'label-success' : 'label-danger'; ?>" style="cursor: pointer;">
                                                    <?php echo $qr['is_active'] ? '<i class="fa fa-check"></i> Active' : '<i class="fa fa-pause"></i> Inactive'; ?>
                                                </span>
                                            </a>
                                        </td>
                                        <td>
                                            <!-- View QR Code in Modal -->
                                            <button type="button" class="btn btn-info btn-icon" onclick="openQrModal(<?php echo (int) $qr['id']; ?>)" title="View & Download QR Code">
                                                <i class="fa fa-qrcode"></i>
                                            </button>
                                            <a href="<?php echo admin_url('perfex_dynamic_qr/dynamic_qr/edit/' . $qr['id']); ?>" class="btn btn-default btn-icon" title="Edit Destination or Styling">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                            <?php if (has_permission('dynamic_qr', '', 'delete')) { ?>
                                            <a href="<?php echo admin_url('perfex_dynamic_qr/dynamic_qr/delete/' . $qr['id']); ?>" class="btn btn-danger btn-icon _delete" title="Delete">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SINGLE REUSABLE VIEW MODAL PLACED OUTSIDE #wrapper FOR PERFECT Z-INDEX STACKING -->
<div class="modal fade" id="modal_view_qr" tabindex="-1" role="dialog" style="z-index: 1060;">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content" style="border-radius: 16px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.4);">
            <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 16px 20px;">
                <button type="button" class="close" data-dismiss="modal" style="font-size: 24px; line-height: 1;">&times;</button>
                <h4 class="modal-title font-bold text-base" style="margin: 0; display: flex; items-center: center;">
                    <i class="fa-solid fa-qrcode text-primary mright5"></i>
                    <span id="modal_qr_title">QR Code Preview</span>
                    <span id="modal_qr_badge" class="label label-success mleft10" style="font-size: 11px;">Marketing</span>
                </h4>
            </div>
            <div class="modal-body text-center" style="padding: 24px;">
                <!-- QR Code Canvas -->
                <div id="modal_qr_canvas" style="display: inline-block; padding: 16px; background: #fff; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 16px;">
                    <!-- Rendered by QRCodeStyling -->
                </div>

                <div style="margin-bottom: 16px;">
                    <p class="text-muted text-xs font-bold" style="margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">Permanent Dynamic Short Link:</p>
                    <div style="display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <code id="modal_qr_link" class="text-primary font-bold" style="font-size: 13px; background: #eef2ff; padding: 6px 12px; border-radius: 8px; border: 1px solid #c7d2fe; word-break: break-all;"></code>
                        <button type="button" class="btn btn-default btn-sm" onclick="copyCurrentModalLink()" title="Copy Link">
                            <i class="fa-regular fa-copy"></i> Copy
                        </button>
                    </div>
                </div>

                <div class="well well-sm text-left text-xs" style="margin-bottom: 0; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; padding: 12px 16px;">
                    <div style="margin-bottom: 6px;"><strong>Action on Scan:</strong> <span id="modal_qr_action" style="word-break: break-all;"></span></div>
                    <div><strong>Total Recorded Scans:</strong> <span id="modal_qr_scans" class="badge badge-primary font-bold" style="font-size: 11px;">0</span></div>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 20px;">
                <button type="button" class="btn btn-success" id="modal_btn_download_png">
                    <i class="fa fa-download tw-mr-1"></i> Download PNG
                </button>
                <button type="button" class="btn btn-default" id="modal_btn_download_svg">
                    <i class="fa fa-file-code-o tw-mr-1"></i> Vector SVG
                </button>
                <a href="#" id="modal_btn_test_scan" target="_blank" class="btn btn-info">
                    <i class="fa fa-external-link tw-mr-1"></i> Test Live Scan
                </a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentActiveQrInstance = null;
let currentModalUrl = '';

const qrDataMap = {
    <?php foreach ($qrs as $qr) { 
        $styling = !empty($qr['qr_styling']) ? json_decode($qr['qr_styling'], true) : [];
        $logo = !empty($qr['logo_path']) ? base_url($qr['logo_path']) : '';
        $dotColor = $styling['dotColor'] ?? '#4f46e5';
        $cornerColor = $styling['cornerColor'] ?? '#06b6d4';
        $bgColor = $styling['bgColor'] ?? '#ffffff';
        $dotStyle = $styling['dotStyle'] ?? 'rounded';
        $full_qr_url = site_url('perfex_dynamic_qr/qr/' . $qr['slug']);
        $action_label = $qr['target_url'] ?: 'Staff Digital Business Card';
    ?>
    <?php echo $qr['id']; ?>: {
        id: <?php echo (int) $qr['id']; ?>,
        title: <?php echo json_encode($qr['title']); ?>,
        type: <?php echo json_encode($qr['type']); ?>,
        slug: <?php echo json_encode($qr['slug']); ?>,
        url: <?php echo json_encode($full_qr_url); ?>,
        action: <?php echo json_encode($action_label); ?>,
        scans: <?php echo (int) $qr['total_scans']; ?>,
        logo: <?php echo json_encode($logo); ?>,
        dotColor: <?php echo json_encode($dotColor); ?>,
        cornerColor: <?php echo json_encode($cornerColor); ?>,
        bgColor: <?php echo json_encode($bgColor); ?>,
        dotStyle: <?php echo json_encode($dotStyle); ?>
    },
    <?php } ?>
};

function openQrModal(id) {
    const data = qrDataMap[id];
    if (!data) return;

    // Populate Modal Data
    document.getElementById('modal_qr_title').textContent = data.title;
    const badge = document.getElementById('modal_qr_badge');
    if (data.type === 'staff') {
        badge.className = 'label label-info mleft10';
        badge.textContent = 'Staff Card';
    } else {
        badge.className = 'label label-success mleft10';
        badge.textContent = 'Marketing QR';
    }

    currentModalUrl = data.url;
    document.getElementById('modal_qr_link').textContent = data.url;
    document.getElementById('modal_qr_action').textContent = data.action;
    document.getElementById('modal_qr_scans').textContent = data.scans;
    document.getElementById('modal_btn_test_scan').href = data.url;

    // Set Download callbacks
    document.getElementById('modal_btn_download_png').onclick = function() {
        if (currentActiveQrInstance) {
            currentActiveQrInstance.download({ name: data.slug || ('qr-' + id), extension: 'png' });
        }
    };
    document.getElementById('modal_btn_download_svg').onclick = function() {
        if (currentActiveQrInstance) {
            currentActiveQrInstance.download({ name: data.slug || ('qr-' + id), extension: 'svg' });
        }
    };

    // Render Canvas
    const container = document.getElementById('modal_qr_canvas');
    container.innerHTML = '';
    currentActiveQrInstance = new QRCodeStyling({
        width: 250,
        height: 250,
        type: 'svg',
        data: data.url,
        image: data.logo || '',
        dotsOptions: {
            color: data.dotColor,
            type: data.dotStyle
        },
        backgroundOptions: {
            color: data.bgColor
        },
        cornersSquareOptions: {
            color: data.cornerColor,
            type: 'extra-rounded'
        },
        cornersDotOptions: {
            color: data.cornerColor,
            type: 'dot'
        },
        imageOptions: {
            crossOrigin: 'anonymous',
            margin: 5,
            imageSize: 0.35
        },
        qrOptions: {
            errorCorrectionLevel: 'H'
        }
    });
    currentActiveQrInstance.append(container);

    // Ensure modal is attached directly to <body> to avoid stacking context / backdrop trapping
    $('#modal_view_qr').appendTo('body').modal('show');
}

function copyCurrentModalLink() {
    if (currentModalUrl) {
        copyToClipboard(currentModalUrl);
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        alert_float('success', 'Dynamic URL copied! Encoded into QR and ready for NFC Tools.');
    });
}
</script>
<?php init_tail(); ?>
