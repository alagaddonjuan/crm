<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $activeNav = $active_nav ?? ''; ?>
<div class="col-md-12 tw-mb-3">
    <div class="tw-flex tw-flex-wrap tw-justify-between tw-items-center tw-gap-2">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
            <h4 class="tw-my-0 tw-font-bold" style="color:#134e4a;">
                <i class="fa fa-calculator tw-mr-2 text-info"></i><?= html_escape($title ?? _l('q4i_accounting')); ?>
            </h4>
            <span class="label" style="background:#0D9488;color:#fff;">Mode: <?= html_escape(strtoupper($settings['practice_mode'])); ?></span>
            <?php if ($settings['enable_tax_calc']) : ?><span class="label label-primary">Tax Engine ON</span><?php endif; ?>
            <?php if ($settings['enable_audit_workpapers']) : ?><span class="label label-default">Audit PBC ON</span><?php endif; ?>
        </div>

        <div class="tw-flex tw-flex-wrap tw-gap-1">
            <a href="<?= admin_url('q4i_accounting/ledger'); ?>" class="btn btn-xs <?= $activeNav === 'ledger' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-book"></i> GL &amp; COA
            </a>
            <a href="<?= admin_url('q4i_accounting/ingestion'); ?>" class="btn btn-xs <?= $activeNav === 'ingestion' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-file-excel"></i> Excel Mapper
            </a>
            <a href="<?= admin_url('q4i_accounting/ocr'); ?>" class="btn btn-xs <?= $activeNav === 'ocr' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-camera"></i> Receipt OCR
            </a>
            <a href="<?= admin_url('q4i_accounting/reconcile'); ?>" class="btn btn-xs <?= $activeNav === 'reconcile' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-code-compare"></i> Bank Rec
            </a>
            <a href="<?= admin_url('q4i_accounting/filings'); ?>" class="btn btn-xs <?= $activeNav === 'filings' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-calendar-check"></i> Tax Radar
            </a>
            <a href="<?= admin_url('q4i_accounting/clients'); ?>" class="btn btn-xs <?= $activeNav === 'clients' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-building"></i> Entities
            </a>
            <?php if ($settings['enable_tax_calc']) : ?>
                <a href="<?= admin_url('q4i_accounting/computations'); ?>" class="btn btn-xs <?= $activeNav === 'computations' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-file-invoice-dollar"></i> 2026 Tax &amp; TCC
                </a>
            <?php endif; ?>
            <a href="<?= admin_url('q4i_accounting/advisory'); ?>" class="btn btn-xs <?= $activeNav === 'advisory' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-chart-line"></i> Credit &amp; Advisory
            </a>
            <?php if ($settings['enable_audit_workpapers']) : ?>
                <a href="<?= admin_url('q4i_accounting/engagements'); ?>" class="btn btn-xs <?= $activeNav === 'engagements' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-folder-open"></i> Audit &amp; PBC
                </a>
            <?php endif; ?>
            <a href="<?= admin_url('q4i_accounting/governance'); ?>" class="btn btn-xs <?= $activeNav === 'governance' ? 'btn-primary' : 'btn-default'; ?>">
                <i class="fa fa-shield-halved"></i> CAMA &amp; Audit
            </a>
            <?php if (is_admin() || staff_can('edit', 'q4i_accounting')) : ?>
                <a href="<?= admin_url('q4i_accounting/ai_credits'); ?>" class="btn btn-xs <?= $activeNav === 'ai_credits' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-coins"></i> AI Tokens
                </a>
                <a href="<?= admin_url('q4i_accounting/settings'); ?>" class="btn btn-xs <?= $activeNav === 'settings' ? 'btn-primary' : 'btn-default'; ?>">
                    <i class="fa fa-sliders"></i> Setup
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (empty($settings['onboarding_done']) && (is_admin() || staff_can('edit', 'q4i_accounting'))) : ?>
<div class="col-md-12 tw-mb-4">
    <div class="panel_s tw-mb-0" style="border-left:4px solid #0D9488;">
        <div class="panel-body">
            <h4 class="tw-mt-0 tw-mb-1 tw-font-bold" style="color:#134e4a;">
                <i class="fa fa-wand-magic-sparkles tw-mr-1"></i> Choose Your Accounting, Tax &amp; Audit Operating Profile
            </h4>
            <p class="text-muted tw-mb-3">Select how your practice operates (switchable anytime in Setup).</p>
            <div class="row">
                <?php foreach (q4i_accounting_presets() as $key => $preset) : ?>
                    <div class="col-md-4 tw-mb-2">
                        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#f0fdfa;height:100%;">
                            <span class="label" style="background:<?= html_escape($preset['color']); ?>;color:#fff;display:inline-block;margin-bottom:6px;">
                                <?= html_escape($preset['badge']); ?>
                            </span>
                            <h5 class="tw-font-bold tw-mt-1 tw-mb-1"><?= html_escape($preset['title']); ?></h5>
                            <p class="small text-muted tw-mb-3" style="min-height:48px;"><?= html_escape($preset['description']); ?></p>
                            <?= form_open(admin_url('q4i_accounting/apply_preset'), ['style' => 'margin:0;']); ?>
                                <input type="hidden" name="preset_key" value="<?= html_escape($key); ?>">
                                <button type="submit" class="btn btn-sm <?= ($settings['active_preset'] === $key) ? 'btn-success' : 'btn-primary'; ?> btn-block">
                                    Activate Profile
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
