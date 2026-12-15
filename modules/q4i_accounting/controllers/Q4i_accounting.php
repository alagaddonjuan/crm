<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_accounting extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $this->load->helper('q4i_accounting/q4i_accounting');
        $this->load->model('q4i_accounting/q4i_accounting_model', 'acc_model');
    }

    public function index()
    {
        return $this->filings();
    }

    public function filings()
    {
        $status = trim((string) $this->input->get('status', true));
        $data['title']         = _l('q4i_acc_filings');
        $data['settings']      = q4i_accounting_get_settings();
        $data['filings']       = $this->acc_model->get_filings($status);
        $data['clients']       = $this->acc_model->get_acc_clients();
        $data['filter_status'] = $status;
        $this->load->view('q4i_accounting/filings', $data);
    }

    public function add_filing()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $f = $this->acc_model->add_filing($this->input->post(null, true));
            set_alert('success', 'Compliance filing #' . $f->filing_code . ' added to radar.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/filings'));
    }

    public function mark_filed()
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $this->acc_model->mark_filing_submitted(
            (int) $this->input->post('filing_id'),
            $this->input->post('receipt_reference', true)
        );
        set_alert('success', 'Statutory filing marked Filed with receipt reference.');
        redirect(admin_url('q4i_accounting/filings'));
    }

    public function bill_filing($filingId)
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $invId = $this->acc_model->bill_filing_service((int) $filingId);
            set_alert('success', 'Generated Perfex Filing Invoice #' . $invId . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/filings'));
    }

    public function clients()
    {
        $search = trim((string) $this->input->get('q', true));
        $data['title']    = _l('q4i_acc_clients');
        $data['settings'] = q4i_accounting_get_settings();
        $data['clients']  = $this->acc_model->get_acc_clients($search);
        $data['search']   = $search;
        $this->load->view('q4i_accounting/clients', $data);
    }

    public function save_client()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $cl = $this->acc_model->save_acc_client($this->input->post(null, true));
            set_alert('success', 'Client Entity ' . $cl->entity_name . ' (' . $cl->entity_code . ') saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/clients'));
    }

    public function computations()
    {
        $clients        = $this->acc_model->get_acc_clients();
        $activeClientId = q4i_accounting_resolve_active_client_id($clients);
        $taxSvc         = $this->acc_model->tax_engine();
        $pullGl         = (int) $this->input->get('pull_gl') === 1;
        $glBaseline     = ($pullGl && $activeClientId > 0)
            ? $taxSvc->extractBaselineFromGl($activeClientId)
            : ['turnover' => 45000000, 'assessable_profit' => 9500000, 'fixed_assets_value' => 18000000, 'vatable_sales' => 45000000, 'input_vat' => 1200000, 'wht_credit_notes' => 0];

        $payePreview = null;
        if ($this->input->get('paye_gross') !== null) {
            $payePreview = $taxSvc->computePaye2026(
                (float) $this->input->get('paye_gross'),
                (float) $this->input->get('paye_rent'),
                (float) ($this->input->get('paye_pension') !== '' ? $this->input->get('paye_pension') : 8.0),
                (float) ($this->input->get('paye_nhf') !== '' ? $this->input->get('paye_nhf') : 2.5)
            );
        }

        $data['title']            = _l('q4i_acc_computations');
        $data['settings']         = q4i_accounting_get_settings();
        $data['computations']     = $this->acc_model->get_computations();
        $data['clients']          = $clients;
        $data['active_client_id'] = $activeClientId;
        $data['gl_baseline']      = $glBaseline;
        $data['tax_rules']        = $taxSvc->getRuleSet('NTA_2026');
        $data['tcc_vault']        = $taxSvc->getVaultDocuments($activeClientId);
        $data['paye_preview']     = $payePreview;
        $this->load->view('q4i_accounting/computations', $data);
    }

    public function upload_tcc_vault()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        if (empty($_FILES['vault_file']['name'])) {
            set_alert('warning', 'Please attach the TIN/TCC certificate or WHT credit note.');
            redirect(admin_url('q4i_accounting/computations?client_id=' . $clientId . '#tab_vault'));
        }
        $ext = strtolower(pathinfo((string) $_FILES['vault_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true)) {
            set_alert('danger', 'Allowed certificate formats: PDF, PNG, JPG.');
            redirect(admin_url('q4i_accounting/computations?client_id=' . $clientId . '#tab_vault'));
        }
        $dir      = q4i_accounting_upload_path('vault');
        $fileName = 'tcc_' . $clientId . '_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
        if (@move_uploaded_file($_FILES['vault_file']['tmp_name'], $dir . $fileName)) {
            try {
                $this->acc_model->tax_engine()->addVaultDocument($clientId, $post, $fileName);
                set_alert('success', 'Tax certificate uploaded to TCC Vault.');
            } catch (\Throwable $e) {
                set_alert('danger', $e->getMessage());
            }
        }
        redirect(admin_url('q4i_accounting/computations?client_id=' . $clientId . '#tab_vault'));
    }

    public function save_tax_rules()
    {
        if (!is_admin() && staff_cant('partner_approve', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $this->acc_model->tax_engine()->updateRuleSet($this->input->post(null, true), 'NTA_2026');
            set_alert('success', '2026 NTA statutory thresholds and rates updated.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/computations#tab_rules'));
    }

    public function save_computation()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $wk = $this->acc_model->save_tax_computation($this->input->post(null, true));
            set_alert('success', 'Tax Worksheet #' . $wk->worksheet_code . ' saved (Total Tax: ' . q4i_accounting_money($wk->total_tax_liability) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/computations'));
    }

    public function engagements()
    {
        $data['title']       = _l('q4i_acc_engagements');
        $data['settings']    = q4i_accounting_get_settings();
        $data['engagements'] = $this->acc_model->get_engagements();
        $data['clients']     = $this->acc_model->get_acc_clients();
        $this->load->view('q4i_accounting/engagements', $data);
    }

    public function create_engagement()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $eng = $this->acc_model->create_engagement($this->input->post(null, true));
            set_alert('success', 'Audit Engagement #' . $eng->engagement_code . ' opened.');
            redirect(admin_url('q4i_accounting/engagement/' . (int) $eng->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_accounting/engagements'));
        }
    }

    public function engagement($engId)
    {
        $eng = $this->acc_model->get_engagement_detail((int) $engId);
        if (!$eng) {
            show_404();
        }
        $data['title']      = $eng->title . ' (' . $eng->engagement_code . ')';
        $data['settings']   = q4i_accounting_get_settings();
        $data['engagement'] = $eng;
        $this->load->view('q4i_accounting/engagement_detail', $data);
    }

    public function add_workpaper()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post  = $this->input->post(null, true);
        $engId = (int) ($post['engagement_id'] ?? 0);
        try {
            $this->acc_model->add_workpaper($post);
            set_alert('success', 'Audit Workpaper & PBC request added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/engagement/' . $engId));
    }

    public function review_workpaper($wpId, $engId, $stage = 'prepared')
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $staff = function_exists('get_staff_full_name') ? get_staff_full_name() : 'Audit Reviewer';
            $this->acc_model->advance_workpaper_review((int) $wpId, $stage, $staff);
            set_alert('success', 'Workpaper stage advanced to ' . strtoupper($stage) . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/engagement/' . (int) $engId));
    }

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $data['title']    = _l('q4i_acc_settings');
        $data['settings'] = q4i_accounting_get_settings();
        $data['presets']  = q4i_accounting_presets();
        $this->load->view('q4i_accounting/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $key = trim((string) $this->input->post('preset_key', true));
        if (q4i_accounting_apply_preset($key)) {
            set_alert('success', 'Accounting / Audit practice profile switched.');
        } else {
            set_alert('danger', 'Unknown preset key.');
        }
        redirect(admin_url('q4i_accounting/settings'));
    }

    /* =========================================================================
     * MULTI-CLIENT IFRS GENERAL LEDGER, COA, JOURNALS & PERIOD LOCK
     * ====================================================================== */

    public function ledger()
    {
        $clients         = $this->acc_model->get_acc_clients();
        $activeClientId  = q4i_accounting_resolve_active_client_id($clients);
        $dateFrom        = trim((string) $this->input->get('date_from', true));
        $dateTo          = trim((string) $this->input->get('date_to', true));
        $costCenter      = trim((string) $this->input->get('cost_center', true));
        $ledgerSvc       = $this->acc_model->ledger();

        $data['title']            = _l('q4i_acc_ledger');
        $data['settings']         = q4i_accounting_get_settings();
        $data['clients']          = $clients;
        $data['active_client_id'] = $activeClientId;
        $data['date_from']        = $dateFrom;
        $data['date_to']          = $dateTo;
        $data['cost_center']      = $costCenter;
        $data['accounts']         = $activeClientId > 0 ? $ledgerSvc->getClientCoa($activeClientId) : [];
        $data['journals']         = $activeClientId > 0 ? $ledgerSvc->getJournals($activeClientId, ['cost_center' => $costCenter]) : [];
        $data['periods']          = $activeClientId > 0 ? $ledgerSvc->getPeriods($activeClientId) : [];
        $data['summary']          = $activeClientId > 0
            ? $ledgerSvc->getFinancialSummary($activeClientId, $dateFrom, $dateTo, $costCenter)
            : ['revenue' => 0, 'cogs' => 0, 'gross_profit' => 0, 'expenses' => 0, 'net_profit' => 0, 'assets' => 0, 'liabilities' => 0, 'equity' => 0, 'trial_balance' => ['rows' => [], 'total_debit' => 0, 'total_credit' => 0, 'balanced' => true]];

        $this->load->view('q4i_accounting/ledger', $data);
    }

    public function seed_coa()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->post('acc_client_id');
        $template = trim((string) $this->input->post('template', true)) ?: 'trading_sme';
        try {
            $added = $this->acc_model->ledger()->seedClientCoa($clientId, $template);
            set_alert('success', $added > 0 ? "Seeded {$added} IFRS/SME Chart of Accounts codes." : 'COA already populated for this entity.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId . '#tab_coa'));
    }

    public function save_account()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        try {
            $acc = $this->acc_model->ledger()->saveAccount($clientId, $post);
            set_alert('success', 'Account ' . $acc->code . ' — ' . $acc->name . ' saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId . '#tab_coa'));
    }

    public function create_journal()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        $canPost  = is_admin() || staff_can('partner_approve', Q4I_ACCOUNTING_MODULE_NAME);

        $lineAccounts = (array) ($post['line_account_id'] ?? []);
        $lineDebits   = (array) ($post['line_debit'] ?? []);
        $lineCredits  = (array) ($post['line_credit'] ?? []);
        $lineMemos    = (array) ($post['line_memo'] ?? []);

        $lines = [];
        foreach ($lineAccounts as $idx => $acctId) {
            $lines[] = [
                'account_id' => (int) $acctId,
                'debit'      => (float) ($lineDebits[$idx] ?? 0),
                'credit'     => (float) ($lineCredits[$idx] ?? 0),
                'memo'       => trim((string) ($lineMemos[$idx] ?? '')),
            ];
        }

        $submitMode = trim((string) ($post['submit_mode'] ?? 'draft'));
        $header     = [
            'entry_date'       => $post['entry_date'] ?? date('Y-m-d'),
            'narration'        => $post['narration'] ?? '',
            'reference'        => $post['reference'] ?? '',
            'cost_center_code' => $post['cost_center_code'] ?? 'HQ',
            'currency_code'    => $post['currency_code'] ?? 'NGN',
            'fx_rate'          => $post['fx_rate'] ?? 1,
            'source_type'      => 'manual',
            'review_stage'     => ($submitMode === 'submit') ? 'maker_submitted' : 'draft',
            'post_immediately' => ($submitMode === 'post' && $canPost),
        ];

        try {
            $j = $this->acc_model->ledger()->createJournal($clientId, $header, $lines);
            set_alert('success', 'Journal ' . $j->journal_no . ' saved (' . strtoupper($j->review_stage) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId . '#tab_journals'));
    }

    public function advance_journal($journalId, $stage = 'maker_submitted')
    {
        $clientId = (int) $this->input->get('client_id');
        if ($stage === 'posted' && !is_admin() && staff_cant('partner_approve', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        } elseif ($stage === 'checker_reviewed' && !is_admin() && staff_cant('check_review', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        } elseif (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }

        try {
            $j = $this->acc_model->ledger()->advanceJournalStage((int) $journalId, $stage);
            set_alert('success', 'Journal ' . $j->journal_no . ' advanced to ' . strtoupper($j->review_stage) . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId . '#tab_journals'));
    }

    public function reverse_journal()
    {
        if (!is_admin() && staff_cant('partner_approve', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $journalId = (int) $this->input->post('journal_id');
        $clientId  = (int) $this->input->post('acc_client_id');
        $reason    = trim((string) $this->input->post('reason', true)) ?: 'Partner Reversal Adjustment';
        $revDate   = trim((string) $this->input->post('reversal_date', true)) ?: date('Y-m-d');
        try {
            $rev = $this->acc_model->ledger()->reverseJournal($journalId, $reason, $revDate);
            set_alert('success', 'Reversal Journal ' . $rev->journal_no . ' posted cleanly.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId . '#tab_journals'));
    }

    public function period_status($periodId, $status = 'locked')
    {
        if (!is_admin() && staff_cant('partner_approve', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->get('client_id');
        try {
            $p = $this->acc_model->ledger()->setPeriodStatus((int) $periodId, $status);
            set_alert('success', 'Period ' . $p->period_code . ' marked ' . strtoupper($p->status) . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId . '#tab_periods'));
    }

    /* =========================================================================
     * CAMA 2020 GOVERNANCE & IMMUTABLE AUDIT LOG ("BLACK BOX")
     * ====================================================================== */

    public function governance()
    {
        $clients        = $this->acc_model->get_acc_clients();
        $activeClientId = (int) $this->input->get('client_id');
        $entityFilter   = trim((string) $this->input->get('entity_table', true));

        $data['title']            = _l('q4i_acc_governance');
        $data['settings']         = q4i_accounting_get_settings();
        $data['clients']          = $clients;
        $data['active_client_id'] = $activeClientId;
        $data['entity_filter']    = $entityFilter;
        $data['cama_tasks']       = $this->acc_model->get_cama_tasks($activeClientId);
        $data['audit_logs']       = $this->acc_model->audit()->getLogs($activeClientId, ['entity_table' => $entityFilter], 150);
        $this->load->view('q4i_accounting/governance', $data);
    }

    public function save_cama_task()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $t = $this->acc_model->save_cama_task($this->input->post(null, true));
            set_alert('success', 'Governance task scheduled (' . $t->obligation_type . ' — ' . $t->period_label . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/governance'));
    }

    public function advance_cama_task($taskId, $status = 'making')
    {
        if (in_array($status, ['partner_approved', 'filed'], true) && !is_admin() && staff_cant('partner_approve', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        } elseif ($status === 'checking' && !is_admin() && staff_cant('check_review', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        } elseif (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        try {
            $t = $this->acc_model->advance_cama_task((int) $taskId, $status);
            set_alert('success', 'Governance status updated to ' . strtoupper($t->status) . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/governance'));
    }

    /* =========================================================================
     * SHARED AI BYOK & TOKEN WALLET MANAGEMENT
     * ====================================================================== */

    public function ai_credits()
    {
        if (!is_admin() && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $walletSvc = $this->acc_model->ai_wallet();
        $data['title']    = _l('q4i_acc_ai_credits');
        $data['settings'] = q4i_accounting_get_settings();
        $data['wallet']   = $walletSvc->getWallet();
        $data['txns']     = $walletSvc->getTransactions();
        $data['packs']    = AiWalletService::creditPacks();
        $data['byok_masked'] = !empty($data['wallet']->byok_encrypted_key)
            ? q4i_acc_mask_secret(q4i_acc_decrypt_secret($data['wallet']->byok_encrypted_key))
            : '';
        $this->load->view('q4i_accounting/ai_credits', $data);
    }

    public function save_ai_settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $mode = trim((string) $this->input->post('ai_mode', true));
        $key  = trim((string) $this->input->post('byok_api_key', true));
        try {
            $this->acc_model->ai_wallet()->updateAiMode($mode, $key);
            set_alert('success', 'AI Token & Provider mode updated securely.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ai_credits'));
    }

    public function buy_ai_credits()
    {
        if (!is_admin() && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $packKey = trim((string) $this->input->post('pack_key', true));
        try {
            $walletSvc = $this->acc_model->ai_wallet();
            $wallet    = $walletSvc->getWallet();

            if (function_exists('perfex_saas_is_tenant') && perfex_saas_is_tenant() && function_exists('perfex_saas_default_base_url')) {
                $tenant   = perfex_saas_tenant();
                $clientId = $tenant && !empty($tenant->clientid) ? (int) $tenant->clientid : (int) $wallet->clientid;
                $slug     = $walletSvc->resolveTenantSlug();
                $ts       = time();
                $secret   = defined('APP_ENC_KEY') && APP_ENC_KEY !== '' ? APP_ENC_KEY : 'q4i_saas_topup_hmac';
                $sig      = hash_hmac('sha256', "{$wallet->id}|{$clientId}|{$packKey}|{$slug}|{$ts}", $secret);
                $url      = rtrim((string) perfex_saas_default_base_url(), '/') . '/tax/ai_topup?' . http_build_query([
                    'w'   => (int) $wallet->id,
                    'c'   => $clientId,
                    'p'   => $packKey,
                    's'   => $slug,
                    't'   => $ts,
                    'sig' => $sig,
                ]);
                redirect($url);
                return;
            }

            $res = $walletSvc->createTopupInvoice($packKey);
            set_alert('success', 'AI Token Top-Up Invoice #' . $res['invoice_id'] . ' created. Credits post automatically upon payment.');
            redirect(admin_url('invoices/list_invoices/' . (int) $res['invoice_id']));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_accounting/ai_credits'));
        }
    }

    /* =========================================================================
     * SLICE 2: SMART EXCEL / BANK MAPPER, OCR PIPELINE & 3-WAY BANK RECONCILIATION
     * ====================================================================== */

    public function ingestion()
    {
        $clients        = $this->acc_model->get_acc_clients();
        $activeClientId = q4i_accounting_resolve_active_client_id($clients);
        $excelSvc       = $this->acc_model->excel();
        $accounts       = $activeClientId > 0 ? $this->acc_model->ledger()->getClientCoa($activeClientId) : [];
        $bankAccounts   = array_values(array_filter($accounts, static function ($a) {
            return (int) $a->is_bank_account === 1 || ($a->sub_type ?? '') === 'cash_bank';
        }));

        $stagedRel  = trim((string) $this->session->userdata('q4i_staged_import_path'));
        $stagedName = trim((string) $this->session->userdata('q4i_staged_import_name'));
        $preview    = null;
        if ($stagedRel !== '') {
            $abs = rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . ltrim($stagedRel, '/');
            if (file_exists($abs)) {
                try {
                    $preview = $excelSvc->inspectSpreadsheet($abs);
                } catch (\Throwable $e) {
                    $preview = null;
                }
            }
        }

        $data['title']            = _l('q4i_acc_ingestion');
        $data['settings']         = q4i_accounting_get_settings();
        $data['clients']          = $clients;
        $data['active_client_id'] = $activeClientId;
        $data['accounts']         = $accounts;
        $data['bank_accounts']    = $bankAccounts;
        $data['profiles']         = $activeClientId > 0 ? $excelSvc->getMappingProfiles($activeClientId) : [];
        $data['imports']          = $activeClientId > 0 ? $excelSvc->getImports($activeClientId) : [];
        $data['rules']            = $activeClientId > 0 ? $excelSvc->getActiveRules($activeClientId) : [];
        $data['staged_rel']       = $stagedRel;
        $data['staged_name']      = $stagedName;
        $data['preview']          = $preview;
        $this->load->view('q4i_accounting/ingestion', $data);
    }

    public function preview_excel()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->post('acc_client_id');
        if (empty($_FILES['statement_file']['name'])) {
            set_alert('warning', 'Choose an Excel (.xlsx/.xls) or CSV statement file.');
            redirect(admin_url('q4i_accounting/ingestion?client_id=' . $clientId));
        }

        $origName = (string) $_FILES['statement_file']['name'];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            set_alert('danger', 'Unsupported file format. Please upload .xlsx, .xls, or .csv.');
            redirect(admin_url('q4i_accounting/ingestion?client_id=' . $clientId));
        }

        $destDir  = q4i_accounting_upload_path('imports');
        $fileName = 'stmt_' . $clientId . '_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
        $absPath  = $destDir . $fileName;
        if (!@move_uploaded_file($_FILES['statement_file']['tmp_name'], $absPath)) {
            set_alert('danger', 'Failed to store uploaded spreadsheet.');
            redirect(admin_url('q4i_accounting/ingestion?client_id=' . $clientId));
        }

        $relPath = str_ireplace(str_replace('\\', '/', FCPATH), '', str_replace('\\', '/', $absPath));
        $this->session->set_userdata('q4i_staged_import_path', $relPath);
        $this->session->set_userdata('q4i_staged_import_name', $origName);

        // If user already chose an existing mapping profile on Step 1 upload, import right away
        $existingProfileId = (int) $this->input->post('existing_profile_id');
        $bankAccountId     = (int) $this->input->post('bank_account_id');
        if ($existingProfileId > 0 && $bankAccountId > 0) {
            try {
                $imp = $this->acc_model->excel()->queueImport($clientId, $bankAccountId, $existingProfileId, $absPath, $origName);
                $this->session->unset_userdata('q4i_staged_import_path');
                $this->session->unset_userdata('q4i_staged_import_name');
                set_alert('success', "Imported {$imp->processed_rows} rows ({$imp->duplicate_rows} duplicates skipped). Status: " . strtoupper($imp->job_status));
            } catch (\Throwable $e) {
                set_alert('danger', $e->getMessage());
            }
        } else {
            set_alert('info', 'File loaded below. Confirm your column mapping and click Save Profile & Import.');
        }
        redirect(admin_url('q4i_accounting/ingestion?client_id=' . $clientId));
    }

    public function run_excel_import()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post          = $this->input->post(null, true);
        $clientId      = (int) ($post['acc_client_id'] ?? 0);
        $bankAccountId = (int) ($post['bank_account_id'] ?? 0);
        $relPath       = trim((string) ($post['staged_rel'] ?? $this->session->userdata('q4i_staged_import_path')));
        $origName      = trim((string) ($post['staged_name'] ?? $this->session->userdata('q4i_staged_import_name'))) ?: basename($relPath);
        $absPath       = rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . ltrim($relPath, '/');

        try {
            $excelSvc = $this->acc_model->excel();
            $profileId = (int) ($post['profile_id'] ?? 0);
            if ($profileId <= 0) {
                $prof = $excelSvc->saveMappingProfile($clientId, $post);
                $profileId = (int) $prof->id;
            }
            $imp = $excelSvc->queueImport($clientId, $bankAccountId, $profileId, $absPath, $origName);
            $this->session->unset_userdata('q4i_staged_import_path');
            $this->session->unset_userdata('q4i_staged_import_name');
            set_alert('success', "Import Job #{$imp->id}: {$imp->processed_rows}/{$imp->total_rows} rows processed, {$imp->duplicate_rows} duplicates blocked.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ingestion?client_id=' . $clientId));
    }

    public function process_import_now($importId)
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->get('client_id');
        try {
            $imp = $this->acc_model->excel()->processImportChunk((int) $importId, 2500);
            if ($imp) {
                set_alert('success', "Processed chunk: {$imp->processed_rows}/{$imp->total_rows} (" . strtoupper($imp->job_status) . ').');
            }
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ingestion?client_id=' . $clientId));
    }

    public function save_rec_rule()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        try {
            $this->acc_model->excel()->saveRule(
                $clientId,
                $post['pattern'] ?? '',
                (int) ($post['target_account_id'] ?? 0),
                $post['direction'] ?? 'both',
                $post['tax_code'] ?? ''
            );
            set_alert('success', 'Auto-categorization rule saved cleanly.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ingestion?client_id=' . $clientId));
    }

    public function ocr()
    {
        $clients        = $this->acc_model->get_acc_clients();
        $activeClientId = q4i_accounting_resolve_active_client_id($clients);
        $ocrSvc         = $this->acc_model->ocr();
        $docs           = $activeClientId > 0 ? $ocrSvc->getDocuments($activeClientId) : [];
        $reqDocId       = (int) $this->input->get('doc_id');
        $activeDoc      = null;

        foreach ($docs as $d) {
            if ($reqDocId > 0 && (int) $d->id === $reqDocId) {
                $activeDoc = $d;
                break;
            }
            if ($activeDoc === null && $d->ocr_status !== 'posted') {
                $activeDoc = $d;
            }
        }
        if ($activeDoc === null && !empty($docs)) {
            $activeDoc = $docs[0];
        }

        $data['title']            = _l('q4i_acc_ocr');
        $data['settings']         = q4i_accounting_get_settings();
        $data['clients']          = $clients;
        $data['active_client_id'] = $activeClientId;
        $data['docs']             = $docs;
        $data['active_doc']       = $activeDoc;
        $data['accounts']         = $activeClientId > 0 ? $this->acc_model->ledger()->getClientCoa($activeClientId) : [];
        $data['wallet']           = $this->acc_model->ai_wallet()->getWallet();
        $this->load->view('q4i_accounting/ocr', $data);
    }

    public function upload_ocr_docs()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->post('acc_client_id');
        $channel  = trim((string) $this->input->post('source_channel', true)) ?: 'upload';
        $autoAi   = !empty($this->input->post('run_ai_immediately'));

        if (empty($_FILES['ocr_files']['name'][0])) {
            set_alert('warning', 'Select one or more receipt images or PDFs.');
            redirect(admin_url('q4i_accounting/ocr?client_id=' . $clientId));
        }

        $ocrDir   = q4i_accounting_upload_path('ocr');
        $ocrSvc   = $this->acc_model->ocr();
        $count    = 0;
        $firstId  = 0;
        $aiErrors = [];

        foreach ((array) $_FILES['ocr_files']['name'] as $idx => $origName) {
            $tmp = $_FILES['ocr_files']['tmp_name'][$idx] ?? '';
            $ext = strtolower(pathinfo((string) $origName, PATHINFO_EXTENSION));
            if ($tmp === '' || !in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp'], true)) {
                continue;
            }
            $fileName = 'ocr_' . $clientId . '_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
            $absPath  = $ocrDir . $fileName;
            if (@move_uploaded_file($tmp, $absPath)) {
                $doc = $ocrSvc->enqueueDocument($clientId, $absPath, '', $channel);
                $count++;
                if ($firstId === 0) {
                    $firstId = (int) $doc->id;
                }
                if ($autoAi && $doc->ocr_status === 'queued') {
                    try {
                        $ocrSvc->extractWithAi((int) $doc->id);
                    } catch (\Throwable $e) {
                        $aiErrors[] = $e->getMessage();
                    }
                }
            }
        }

        if (!empty($aiErrors)) {
            set_alert('warning', "Uploaded {$count} document(s). AI note: " . $aiErrors[0]);
        } else {
            set_alert('success', "Queued {$count} receipt/invoice document(s) cleanly.");
        }
        redirect(admin_url('q4i_accounting/ocr?client_id=' . $clientId . ($firstId > 0 ? '&doc_id=' . $firstId : '')));
    }

    public function scan_mailbox_ocr()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->get('client_id');
        try {
            $cnt = $this->acc_model->ocr()->ingestFromMailbox($clientId, 25);
            set_alert('success', "Scanned CRM Mailbox: {$cnt} new forwarded receipt/invoice attachment(s) queued.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ocr?client_id=' . $clientId));
    }

    public function run_ocr_extract($docId)
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->get('client_id');
        try {
            $doc = $this->acc_model->ocr()->extractWithAi((int) $docId);
            $clientId = (int) $doc->acc_client_id;
            set_alert('success', 'AI extracted fields from ' . ($doc->vendor_name ?: 'document') . '. Review & post below.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ocr?client_id=' . $clientId . '&doc_id=' . (int) $docId));
    }

    public function post_ocr_voucher()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $docId    = (int) ($post['doc_id'] ?? 0);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        $canPost  = is_admin() || staff_can('partner_approve', Q4I_ACCOUNTING_MODULE_NAME) || staff_can('edit', Q4I_ACCOUNTING_MODULE_NAME);
        if (!$canPost) {
            $post['review_stage'] = 'maker_submitted';
        }
        try {
            $res = $this->acc_model->ocr()->verifyAndPostVoucher($docId, $post);
            set_alert('success', 'Voucher posted as Journal ' . $res['journal']->journal_no . ' with permanent source link.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/ocr?client_id=' . $clientId . '&doc_id=' . $docId));
    }

    public function reconcile()
    {
        $clients        = $this->acc_model->get_acc_clients();
        $activeClientId = q4i_accounting_resolve_active_client_id($clients);
        $queueFilter    = trim((string) $this->input->get('queue', true)) ?: 'amber_suggested';
        $bankAcctId     = (int) $this->input->get('bank_account_id');
        $recSvc         = $this->acc_model->reconcile();
        $accounts       = $activeClientId > 0 ? $this->acc_model->ledger()->getClientCoa($activeClientId) : [];

        $data['title']            = _l('q4i_acc_reconcile');
        $data['settings']         = q4i_accounting_get_settings();
        $data['clients']          = $clients;
        $data['active_client_id'] = $activeClientId;
        $data['queue_filter']     = $queueFilter;
        $data['bank_account_id']  = $bankAcctId;
        $data['accounts']         = $accounts;
        $data['queue_summary']    = $activeClientId > 0 ? $recSvc->getQueueSummary($activeClientId) : [];
        $data['txns']             = $activeClientId > 0 ? $recSvc->getQueueTransactions($activeClientId, $queueFilter, $bankAcctId) : [];
        $this->load->view('q4i_accounting/reconcile', $data);
    }

    public function run_match()
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->get('client_id');
        try {
            $res = $this->acc_model->reconcile()->runThreeWayMatch($clientId);
            set_alert('success', "3-Way Matching complete: {$res['green']} Green Auto, {$res['amber']} Amber Suggested, {$res['red']} Red Unmatched.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/reconcile?client_id=' . $clientId));
    }

    public function bulk_confirm_green()
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('check_review', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->post('acc_client_id');
        $ids      = (array) $this->input->post('txn_ids');
        $confirmed = $this->acc_model->reconcile()->bulkConfirmGreen($clientId, $ids);
        set_alert('success', "Bulk confirmed {$confirmed} Green matched bank transaction(s).");
        redirect(admin_url('q4i_accounting/reconcile?client_id=' . $clientId . '&queue=confirmed'));
    }

    public function confirm_rec_match($txnId)
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('check_review', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->get('client_id');
        $this->acc_model->reconcile()->confirmMatch((int) $txnId);
        set_alert('success', 'Bank transaction marked Confirmed & Reconciled.');
        redirect(admin_url('q4i_accounting/reconcile?client_id=' . $clientId . '&queue=confirmed'));
    }

    public function post_rec_adjustment()
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        try {
            $j = $this->acc_model->reconcile()->postAdjustmentFromTxn(
                (int) ($post['txn_id'] ?? 0),
                (int) ($post['target_account_id'] ?? 0),
                $post['cost_center_code'] ?? 'HQ',
                $post['learn_keyword'] ?? ''
            );
            set_alert('success', 'Posted reconciliation adjustment journal ' . $j->journal_no . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/reconcile?client_id=' . $clientId . '&queue=red_unmatched'));
    }

    /* =========================================================================
     * SLICE 3: CREDIT APPRAISALS, FEASIBILITY MODELER, EXPORTS & PORTAL THREADS
     * ====================================================================== */

    public function advisory()
    {
        $clients        = $this->acc_model->get_acc_clients();
        $activeClientId = q4i_accounting_resolve_active_client_id($clients);
        $advSvc         = $this->acc_model->advisory();
        $models         = $activeClientId > 0 ? $advSvc->getModels($activeClientId) : [];

        $data['title']            = _l('q4i_acc_advisory');
        $data['settings']         = q4i_accounting_get_settings();
        $data['clients']          = $clients;
        $data['active_client_id'] = $activeClientId;
        $data['credit_packs']     = array_values(array_filter($models, static function ($m) { return $m->model_type === 'credit_pack'; }));
        $data['feasibilities']    = array_values(array_filter($models, static function ($m) { return $m->model_type === 'feasibility'; }));
        $data['portal_notes']     = $activeClientId > 0 ? $this->acc_model->get_portal_notes($activeClientId) : [];
        $data['gl_summary']       = $activeClientId > 0 ? $this->acc_model->ledger()->getFinancialSummary($activeClientId) : null;
        $this->load->view('q4i_accounting/advisory', $data);
    }

    public function save_credit_pack()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        try {
            $m = $this->acc_model->advisory()->generateCreditPack($clientId, $post);
            set_alert('success', 'Lender Credit Appraisal Pack "' . $m->title . '" compiled from comparative financials.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/advisory?client_id=' . $clientId . '#tab_credit'));
    }

    public function save_feasibility()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        try {
            $m = $this->acc_model->advisory()->generateFeasibilityModel($clientId, $post);
            set_alert('success', 'Feasibility Model saved (NPV: ' . q4i_accounting_money($m->npv) . ' • IRR: ' . number_format((float) $m->irr_pct, 2) . '%).');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_accounting/advisory?client_id=' . $clientId . '#tab_feasibility'));
    }

    public function export_xlsx()
    {
        $clientId = (int) $this->input->get('client_id');
        $dateFrom = trim((string) $this->input->get('date_from', true));
        $dateTo   = trim((string) $this->input->get('date_to', true));
        if ($clientId <= 0) {
            set_alert('warning', 'Select a client entity first.');
            redirect(admin_url('q4i_accounting/ledger'));
        }
        try {
            $path = $this->acc_model->exporter()->exportLiveFormulaPackXlsx($clientId, $dateFrom, $dateTo);
            $this->streamAndCleanupFile($path, basename($path), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId));
        }
    }

    public function export_binder()
    {
        $clientId = (int) $this->input->get('client_id');
        $dateFrom = trim((string) $this->input->get('date_from', true));
        $dateTo   = trim((string) $this->input->get('date_to', true));
        if ($clientId <= 0) {
            set_alert('warning', 'Select a client entity first.');
            redirect(admin_url('q4i_accounting/ledger'));
        }
        try {
            $path = $this->acc_model->exporter()->exportAuditWorkingPaperBinderZip($clientId, $dateFrom, $dateTo);
            $this->streamAndCleanupFile($path, basename($path), 'application/zip');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_accounting/ledger?client_id=' . $clientId));
        }
    }

    public function ask_client_portal()
    {
        if (staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $post     = $this->input->post(null, true);
        $clientId = (int) ($post['acc_client_id'] ?? 0);
        try {
            $this->acc_model->add_portal_note([
                'acc_client_id'      => $clientId,
                'period_label'       => $post['period_label'] ?? date('M Y'),
                'item_type'          => $post['item_type'] ?? 'clarification',
                'title'              => $post['title'] ?? 'Transaction Clarification Required',
                'linked_bank_txn_id' => (int) ($post['linked_bank_txn_id'] ?? 0),
                'author_type'        => 'staff',
                'author_name'        => function_exists('get_staff_full_name') ? get_staff_full_name() : 'Accountant',
                'message'            => $post['message'] ?? '',
            ]);
            set_alert('success', 'Posted clarification request to Client Collaboration Portal.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        $ret = trim((string) ($post['return_to'] ?? 'advisory'));
        redirect(admin_url('q4i_accounting/' . $ret . '?client_id=' . $clientId . '#tab_portal'));
    }

    public function resolve_portal_note($noteId)
    {
        if (staff_cant('edit', Q4I_ACCOUNTING_MODULE_NAME) && staff_cant('create', Q4I_ACCOUNTING_MODULE_NAME)) {
            access_denied(Q4I_ACCOUNTING_MODULE_NAME);
        }
        $clientId = (int) $this->input->get('client_id');
        $this->acc_model->resolve_portal_note((int) $noteId);
        set_alert('success', 'Portal item marked Resolved.');
        redirect(admin_url('q4i_accounting/advisory?client_id=' . $clientId . '#tab_portal'));
    }

    protected function streamAndCleanupFile($absPath, $downloadName, $mime)
    {
        if (!file_exists($absPath)) {
            throw new \RuntimeException('Export file was not generated.');
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $downloadName) . '"');
        header('Content-Length: ' . filesize($absPath));
        readfile($absPath);
        @unlink($absPath);
        exit;
    }
}
