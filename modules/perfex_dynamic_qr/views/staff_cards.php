<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin font-bold text-lg"><i class="fa-solid fa-id-card text-primary tw-mr-2"></i> Staff NFC Digital Business Cards</h4>
                        <p class="text-muted text-sm tw-mb-4">Each staff member has an individual dynamic link. Program this link into any standard NFC card (NTAG213/215/216) or print the QR on badges.</p>
                        <hr class="hr-panel-heading" />

                        <div class="row">
                            <?php foreach ($staff_cards as $item) { 
                                $staff = $item['staff'];
                                $qr = $item['qr'];
                                $card_url = site_url('perfex_dynamic_qr/qr/' . $qr->slug);
                            ?>
                            <div class="col-md-4 col-sm-6 tw-mb-6">
                                <div class="panel_s tw-border tw-border-solid tw-border-neutral-200 tw-rounded-xl tw-p-4 tw-shadow-sm hover:tw-shadow-md tw-transition-all">
                                    <div class="flex items-center gap-4">
                                        <?php echo staff_profile_image($staff['staffid'], ['tw-w-16 tw-h-16 tw-rounded-full tw-object-cover tw-border-2 tw-border-primary']); ?>
                                        <div>
                                            <h4 class="font-bold no-margin text-base"><?php echo html_escape($staff['firstname'] . ' ' . $staff['lastname']); ?></h4>
                                            <p class="text-muted text-xs"><?php echo !empty($staff['email']) ? html_escape($staff['email']) : 'No email'; ?></p>
                                            <span class="badge badge-info text-xs"><?php echo !empty($staff['phonenumber']) ? html_escape($staff['phonenumber']) : 'No phone'; ?></span>
                                        </div>
                                    </div>

                                    <hr class="tw-my-3">

                                    <div class="tw-bg-neutral-50 tw-p-2.5 tw-rounded tw-border tw-border-neutral-200 text-xs">
                                        <div class="text-muted tw-mb-1 font-bold">NFC & QR Direct Link:</div>
                                        <code class="tw-break-all text-primary font-bold"><?php echo $card_url; ?></code>
                                    </div>

                                    <div class="tw-mt-3 flex items-center justify-between">
                                        <span class="text-xs text-muted">Scans: <strong><?php echo (int) $qr->total_scans; ?></strong></span>
                                        <div class="btn-group">
                                            <a href="<?php echo $card_url; ?>" target="_blank" class="btn btn-default btn-xs" title="Preview Card">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                            <a href="<?php echo admin_url('perfex_dynamic_qr/dynamic_qr/edit/' . $qr->id); ?>" class="btn btn-default btn-xs" title="Customize Colors/Logo">
                                                <i class="fa fa-pencil"></i> Customize
                                            </a>
                                            <button type="button" class="btn btn-primary btn-xs" onclick="copyCardUrl('<?php echo $card_url; ?>')">
                                                <i class="fa-regular fa-copy"></i> Copy NFC URL
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php } ?>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function copyCardUrl(url) {
    navigator.clipboard.writeText(url).then(() => {
        alert_float('success', 'NFC URL copied! Open NFC Tools app on your smartphone, tap Write -> URL, and touch the physical card.');
    });
}
</script>
<?php init_tail(); ?>
