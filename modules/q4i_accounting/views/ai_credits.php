<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php $lowBal = ((float) $wallet->credit_balance <= (float) $wallet->low_alert_threshold) && $wallet->ai_mode === 'managed_credits'; ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <?php $this->load->view('q4i_accounting/partials/mode_banner', ['active_nav' => 'ai_credits']); ?>

            <?php if ($lowBal) : ?>
                <div class="col-md-12">
                    <div class="alert alert-warning">
                        <i class="fa fa-triangle-exclamation"></i> <strong>Low AI Credit Balance:</strong> You have <?= number_format((float) $wallet->credit_balance, 2); ?> credits remaining. Top up a pack below or enter your own Gemini / OpenAI API key.
                    </div>
                </div>
            <?php endif; ?>

            <!-- KPI Strip -->
            <div class="col-md-12 tw-mb-3">
                <div class="row">
                    <div class="col-md-3 col-xs-6 tw-mb-2"><div class="panel_s tw-mb-0"><div class="panel-body">
                        <span class="text-muted small">Active Execution Mode</span>
                        <h4 class="tw-my-1 tw-font-bold text-primary"><?= html_escape(strtoupper(str_replace('_', ' ', $wallet->ai_mode))); ?></h4>
                    </div></div></div>
                    <div class="col-md-3 col-xs-6 tw-mb-2"><div class="panel_s tw-mb-0"><div class="panel-body">
                        <span class="text-muted small">Prepaid Credit Balance</span>
                        <h4 class="tw-my-1 tw-font-bold text-success"><?= number_format((float) $wallet->credit_balance, 2); ?> Credits</h4>
                    </div></div></div>
                    <div class="col-md-3 col-xs-6 tw-mb-2"><div class="panel_s tw-mb-0"><div class="panel-body">
                        <span class="text-muted small">Lifetime Purchased</span>
                        <h4 class="tw-my-1 tw-font-bold"><?= number_format((float) $wallet->lifetime_purchased, 2); ?></h4>
                    </div></div></div>
                    <div class="col-md-3 col-xs-6 tw-mb-2"><div class="panel_s tw-mb-0"><div class="panel-body">
                        <span class="text-muted small">Lifetime Used (Managed)</span>
                        <h4 class="tw-my-1 tw-font-bold"><?= number_format((float) $wallet->lifetime_used, 2); ?></h4>
                    </div></div></div>
                </div>
            </div>

            <!-- Left: BYOK vs Managed Mode Configuration -->
            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-2 tw-font-bold"><i class="fa fa-key text-info"></i> AI Provider &amp; Own Token (BYOK)</h4>
                        <p class="small text-muted">Choose whether Receipt OCR, Statement Parsing, and Advisory AI run on Q4I prepaid credits or directly on your own Google Gemini / OpenAI API key.</p>
                        <?= form_open(admin_url('q4i_accounting/save_ai_settings')); ?>
                            <div class="form-group">
                                <label>AI Billing Mode</label>
                                <select name="ai_mode" id="q4i_ai_mode_select" class="form-control" onchange="document.getElementById('q4i_byok_key_wrap').style.display = (this.value === 'managed_credits' ? 'none' : 'block');">
                                    <option value="managed_credits" <?= $wallet->ai_mode === 'managed_credits' ? 'selected' : ''; ?>>Q4I Managed AI Credits (Pay-As-You-Go Wallet)</option>
                                    <option value="byok_gemini" <?= $wallet->ai_mode === 'byok_gemini' ? 'selected' : ''; ?>>Bring Your Own Key — Google Gemini API</option>
                                    <option value="byok_openai" <?= $wallet->ai_mode === 'byok_openai' ? 'selected' : ''; ?>>Bring Your Own Key — OpenAI API</option>
                                </select>
                            </div>
                            <div class="form-group" id="q4i_byok_key_wrap" style="display:<?= $wallet->ai_mode === 'managed_credits' ? 'none' : 'block'; ?>;">
                                <label>Client API Key (Stored AES/CI Encrypted)</label>
                                <input type="password" name="byok_api_key" class="form-control" autocomplete="new-password" placeholder="<?= $byok_masked !== '' ? 'Saved: ' . html_escape($byok_masked) . ' (leave blank to keep)' : 'Paste your Gemini AIza... or OpenAI sk-... key'; ?>">
                                <?php if ($byok_masked !== '') : ?>
                                    <small class="text-success">Stored Key: <code><?= html_escape($byok_masked); ?></code></small>
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Save AI Provider Mode</button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Right: Buy More AI Tokens -->
            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold"><i class="fa fa-cart-plus text-success"></i> Buy More AI Tokens / OCR Credits</h4>
                        <div class="row">
                            <?php foreach ($packs as $pKey => $pack) : ?>
                                <div class="col-md-4 tw-mb-2">
                                    <div style="border:1px solid #e2e8f0;border-radius:8px;padding:14px;background:#f8fafc;height:100%;">
                                        <span class="label label-info"><?= number_format($pack['credits'], 0); ?> Credits</span>
                                        <h4 class="tw-font-bold tw-mt-2 tw-mb-1"><?= q4i_accounting_money($pack['price_ngn']); ?></h4>
                                        <p class="small text-muted tw-mb-3" style="min-height:52px;"><?= html_escape($pack['description']); ?></p>
                                        <?= form_open(admin_url('q4i_accounting/buy_ai_credits'), ['style' => 'margin:0;']); ?>
                                            <input type="hidden" name="pack_key" value="<?= html_escape($pKey); ?>">
                                            <button type="submit" class="btn btn-success btn-sm btn-block">Buy Pack &rarr;</button>
                                        <?= form_close(); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Usage & Top-Up Ledger -->
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0 tw-mb-3 tw-font-bold">AI Token &amp; Credit Ledger</h4>
                        <div class="table-responsive">
                            <table class="table table-striped table-condensed">
                                <thead><tr><th>Date</th><th>Module</th><th>Action</th><th class="text-right">Credits Delta</th><th class="text-right">Tokens In/Out</th><th>Reference</th></tr></thead>
                                <tbody>
                                    <?php if (empty($txns)) : ?>
                                        <tr><td colspan="6" class="text-center text-muted">No AI credit transactions recorded yet.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($txns as $tx) : ?>
                                        <tr>
                                            <td><small><?= html_escape($tx->created_at); ?></small></td>
                                            <td><code><?= html_escape($tx->module_name); ?></code></td>
                                            <td><?= html_escape(strtoupper($tx->action_type)); ?></td>
                                            <td class="text-right">
                                                <strong class="<?= (float) $tx->credits_delta >= 0 ? 'text-success' : 'text-danger'; ?>">
                                                    <?= ((float) $tx->credits_delta >= 0 ? '+' : '') . number_format((float) $tx->credits_delta, 2); ?>
                                                </strong>
                                            </td>
                                            <td class="text-right"><?= (int) $tx->provider_tokens_in; ?> / <?= (int) $tx->provider_tokens_out; ?></td>
                                            <td><?= html_escape($tx->reference ?: '-'); ?></td>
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
<?php init_tail(); ?>
</body>
</html>
