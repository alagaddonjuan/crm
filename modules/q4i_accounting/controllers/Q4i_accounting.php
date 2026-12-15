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
        $data['title']        = _l('q4i_acc_computations');
        $data['settings']     = q4i_accounting_get_settings();
        $data['computations'] = $this->acc_model->get_computations();
        $data['clients']      = $this->acc_model->get_acc_clients();
        $this->load->view('q4i_accounting/computations', $data);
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
}
