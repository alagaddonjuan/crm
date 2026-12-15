<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/AuditLogService.php';

/**
 * Multi-Client IFRS Double-Entry General Ledger Service.
 * Designed with cost_center_code support so Stage 2 Restaurant Branches share this exact GL engine.
 */
class LedgerService
{
    /** @var object */
    protected $db;

    /** @var AuditLogService */
    protected $audit;

    public function __construct($db = null)
    {
        if ($db) {
            $this->db = $db;
        } else {
            $CI = &get_instance();
            $this->db = $CI->db;
        }
        $this->audit = new AuditLogService($this->db);
        if (!function_exists('q4i_accounting_coa_templates')) {
            require_once dirname(__DIR__) . '/helpers/q4i_accounting_helper.php';
        }
    }

    /**
     * Idempotently seed a standardized IFRS/SME Chart of Accounts for a specific client entity.
     *
     * @param int    $accClientId
     * @param string $template
     * @return int Number of accounts created
     */
    public function seedClientCoa($accClientId, $template = 'trading_sme')
    {
        $accClientId = (int) $accClientId;
        if ($accClientId <= 0) {
            throw new \InvalidArgumentException('Valid client entity is required to seed COA.');
        }

        $p     = db_prefix();
        $tbl   = $p . 'q4i_acc_accounts';
        $rows  = q4i_accounting_coa_templates($template);
        $added = 0;
        $now   = date('Y-m-d H:i:s');

        foreach ($rows as $r) {
            $exists = $this->db->select('id')
                ->where('acc_client_id', $accClientId)
                ->where('code', $r[0])
                ->get($tbl)
                ->row();
            if (!$exists) {
                $this->db->insert($tbl, [
                    'acc_client_id'    => $accClientId,
                    'code'             => $r[0],
                    'name'             => $r[1],
                    'account_type'     => $r[2],
                    'sub_type'         => $r[3],
                    'currency_code'    => 'NGN',
                    'default_tax_code' => $r[5] !== '' ? $r[5] : null,
                    'is_bank_account'  => (int) $r[4],
                    'is_active'        => 1,
                    'created_at'       => $now,
                ]);
                $added++;
            }
        }

        if ($added > 0) {
            $this->audit->record($accClientId, 'q4i_acc_accounts', $accClientId, 'seed_coa', null, [
                'template' => $template,
                'added'    => $added,
            ]);
        }
        return $added;
    }

    public function getClientCoa($accClientId, $activeOnly = true)
    {
        $tbl = db_prefix() . 'q4i_acc_accounts';
        $this->db->where('acc_client_id', (int) $accClientId);
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('code', 'ASC')->get($tbl)->result();
    }

    public function saveAccount($accClientId, array $data)
    {
        $accClientId = (int) $accClientId;
        $code        = strtoupper(trim((string) ($data['code'] ?? '')));
        $name        = trim((string) ($data['name'] ?? ''));
        $type        = trim((string) ($data['account_type'] ?? 'expense'));
        $allowedType = ['asset', 'liability', 'equity', 'revenue', 'cogs', 'expense'];

        if ($accClientId <= 0 || $code === '' || $name === '' || !in_array($type, $allowedType, true)) {
            throw new \InvalidArgumentException('Client, Account Code, Name, and valid Account Type are required.');
        }

        $tbl = db_prefix() . 'q4i_acc_accounts';
        $row = [
            'acc_client_id'    => $accClientId,
            'code'             => $code,
            'name'             => $name,
            'account_type'     => $type,
            'sub_type'         => trim((string) ($data['sub_type'] ?? '')) ?: null,
            'currency_code'    => strtoupper(substr(trim((string) ($data['currency_code'] ?? 'NGN')), 0, 3)) ?: 'NGN',
            'default_tax_code' => trim((string) ($data['default_tax_code'] ?? '')) ?: null,
            'is_bank_account'  => !empty($data['is_bank_account']) ? 1 : 0,
            'is_active'        => 1,
        ];

        $existing = $this->db->where('acc_client_id', $accClientId)->where('code', $code)->get($tbl)->row();
        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update($tbl, $row);
            $updated = $this->db->where('id', (int) $existing->id)->get($tbl)->row();
            $this->audit->record($accClientId, 'q4i_acc_accounts', (int) $existing->id, 'update_account', $existing, $updated);
            return $updated;
        }

        $row['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($tbl, $row);
        $id = (int) $this->db->insert_id();
        $created = $this->db->where('id', $id)->get($tbl)->row();
        $this->audit->record($accClientId, 'q4i_acc_accounts', $id, 'create_account', null, $created);
        return $created;
    }

    /* =========================================================================
     * ACCOUNTING PERIODS & PERIOD LOCKING
     * ====================================================================== */

    public function getPeriods($accClientId)
    {
        return $this->db->where('acc_client_id', (int) $accClientId)
            ->order_by('period_code', 'DESC')
            ->get(db_prefix() . 'q4i_acc_periods')
            ->result();
    }

    public function ensurePeriodForDate($accClientId, $entryDate)
    {
        $ts = strtotime(substr((string) $entryDate, 0, 10));
        if ($ts === false) {
            throw new \InvalidArgumentException('Invalid journal entry date.');
        }

        $periodCode = date('Y-m', $ts);
        $tbl        = db_prefix() . 'q4i_acc_periods';
        $row        = $this->db->where('acc_client_id', (int) $accClientId)
            ->where('period_code', $periodCode)
            ->get($tbl)
            ->row();

        if ($row) {
            return $row;
        }

        $startDate = date('Y-m-01', $ts);
        $endDate   = date('Y-m-t', $ts);
        $this->db->insert($tbl, [
            'acc_client_id' => (int) $accClientId,
            'period_code'   => $periodCode,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'status'        => 'open',
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($tbl)->row();
    }

    public function setPeriodStatus($periodId, $status, $staffId = 0, $fxRates = [])
    {
        if (!in_array($status, ['open', 'in_review', 'locked'], true)) {
            throw new \InvalidArgumentException('Invalid period status.');
        }
        $tbl    = db_prefix() . 'q4i_acc_periods';
        $period = $this->db->where('id', (int) $periodId)->get($tbl)->row();
        if (!$period) {
            throw new \RuntimeException('Accounting period not found.');
        }
        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        $update = ['status' => $status];
        if (!empty($fxRates)) {
            $update['fx_rates_json'] = json_encode($fxRates);
        }
        if ($status === 'locked') {
            $update['locked_by'] = $staffId;
            $update['locked_at'] = date('Y-m-d H:i:s');
        }

        $this->db->where('id', (int) $period->id)->update($tbl, $update);
        $after = $this->db->where('id', (int) $period->id)->get($tbl)->row();
        $this->audit->record((int) $period->acc_client_id, 'q4i_acc_periods', (int) $period->id, 'period_' . $status, $period, $after, $staffId);
        return $after;
    }

    /* =========================================================================
     * ATOMIC DOUBLE-ENTRY JOURNAL POSTING, MAKER-CHECKER & REVERSALS
     * ====================================================================== */

    /**
     * Create a balanced double-entry journal inside an atomic DB transaction.
     *
     * @param int   $accClientId
     * @param array $header ['entry_date', 'narration', 'reference', 'cost_center_code', 'currency_code', 'fx_rate', 'source_type', 'source_id', 'post_immediately']
     * @param array $lines  [['account_id', 'debit', 'credit', 'memo', 'tax_code', 'source_doc_id', 'bank_txn_id', 'cost_center_code']]
     * @param int   $staffId
     * @return object Full journal with lines
     */
    public function createJournal($accClientId, array $header, array $lines, $staffId = 0)
    {
        $accClientId = (int) $accClientId;
        if ($accClientId <= 0) {
            throw new \InvalidArgumentException('Valid client entity is required.');
        }

        $entryDate = substr((string) ($header['entry_date'] ?? date('Y-m-d')), 0, 10);
        $narration = trim((string) ($header['narration'] ?? ''));
        if ($narration === '') {
            throw new \InvalidArgumentException('Journal narration is required.');
        }

        $period = $this->ensurePeriodForDate($accClientId, $entryDate);
        if ($period->status === 'locked') {
            throw new \RuntimeException('Period ' . $period->period_code . ' is locked. Post an Adjusting or Reversal journal into an open period instead.');
        }

        $currency = strtoupper(substr(trim((string) ($header['currency_code'] ?? 'NGN')), 0, 3)) ?: 'NGN';
        $fxRate   = max(0.000001, round((float) ($header['fx_rate'] ?? 1.0), 6));
        if ($currency === 'NGN') {
            $fxRate = 1.000000;
        }
        $defaultCostCenter = strtoupper(substr(trim((string) ($header['cost_center_code'] ?? 'HQ')), 0, 40)) ?: 'HQ';

        $normalizedLines = [];
        $sumBaseDebit    = 0.0;
        $sumBaseCredit   = 0.0;
        $p               = db_prefix();

        foreach ($lines as $line) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $debit     = max(0.0, round((float) ($line['debit'] ?? 0), 4));
            $credit    = max(0.0, round((float) ($line['credit'] ?? 0), 4));

            if ($accountId <= 0 || ($debit <= 0.0 && $credit <= 0.0)) {
                continue;
            }
            if ($debit > 0.0 && $credit > 0.0) {
                throw new \InvalidArgumentException('A single journal line cannot carry both Debit and Credit amounts.');
            }

            // Enforce strict Client Entity workspace isolation on every line account
            $acct = $this->db->select('id')
                ->where('id', $accountId)
                ->where('acc_client_id', $accClientId)
                ->get($p . 'q4i_acc_accounts')
                ->row();
            if (!$acct) {
                throw new \InvalidArgumentException("Account #{$accountId} does not belong to client entity #{$accClientId}.");
            }

            $baseDebit  = round($debit * $fxRate, 4);
            $baseCredit = round($credit * $fxRate, 4);
            $sumBaseDebit  = round($sumBaseDebit + $baseDebit, 4);
            $sumBaseCredit = round($sumBaseCredit + $baseCredit, 4);

            $normalizedLines[] = [
                'acc_client_id'    => $accClientId,
                'account_id'       => $accountId,
                'cost_center_code' => strtoupper(substr(trim((string) ($line['cost_center_code'] ?? $defaultCostCenter)), 0, 40)) ?: $defaultCostCenter,
                'debit'            => number_format($debit, 4, '.', ''),
                'credit'           => number_format($credit, 4, '.', ''),
                'base_debit'       => number_format($baseDebit, 4, '.', ''),
                'base_credit'      => number_format($baseCredit, 4, '.', ''),
                'tax_code'         => trim((string) ($line['tax_code'] ?? '')) ?: null,
                'source_doc_id'    => (int) ($line['source_doc_id'] ?? 0),
                'bank_txn_id'      => (int) ($line['bank_txn_id'] ?? 0),
                'memo'             => trim((string) ($line['memo'] ?? '')) ?: null,
            ];
        }

        if (count($normalizedLines) < 2) {
            throw new \InvalidArgumentException('Double-entry requires at least 2 balanced lines (Debit and Credit).');
        }
        if (abs($sumBaseDebit - $sumBaseCredit) > 0.0001 || $sumBaseDebit <= 0.0) {
            throw new \InvalidArgumentException(
                sprintf('Unbalanced journal rejected: Total Debits (%.4f) != Total Credits (%.4f).', $sumBaseDebit, $sumBaseCredit)
            );
        }

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        $postNow = !empty($header['post_immediately']);
        $stage   = $postNow ? 'posted' : (trim((string) ($header['review_stage'] ?? 'draft')) ?: 'draft');
        if (!in_array($stage, ['draft', 'maker_submitted', 'checker_reviewed', 'posted'], true)) {
            $stage = 'draft';
        }

        $now       = date('Y-m-d H:i:s');
        $journalNo = 'JRN-' . date('Ymd', strtotime($entryDate)) . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $this->db->trans_start();
        $this->db->insert($p . 'q4i_acc_journals', [
            'acc_client_id'     => $accClientId,
            'period_id'         => (int) $period->id,
            'journal_no'        => $journalNo,
            'entry_date'        => $entryDate,
            'cost_center_code'  => $defaultCostCenter,
            'source_type'       => substr(trim((string) ($header['source_type'] ?? 'manual')), 0, 30) ?: 'manual',
            'source_id'         => (int) ($header['source_id'] ?? 0),
            'reference'         => trim((string) ($header['reference'] ?? '')) ?: null,
            'narration'         => substr($narration, 0, 255),
            'currency_code'     => $currency,
            'fx_rate'           => number_format($fxRate, 6, '.', ''),
            'total_base_debit'  => number_format($sumBaseDebit, 4, '.', ''),
            'total_base_credit' => number_format($sumBaseCredit, 4, '.', ''),
            'review_stage'      => $stage,
            'reversal_of_id'    => (int) ($header['reversal_of_id'] ?? 0),
            'created_by'        => $staffId,
            'approved_by'       => $postNow ? $staffId : 0,
            'posted_at'         => $postNow ? $now : null,
            'created_at'        => $now,
        ]);
        $journalId = (int) $this->db->insert_id();

        foreach ($normalizedLines as &$nl) {
            $nl['journal_id'] = $journalId;
        }
        unset($nl);
        $this->db->insert_batch($p . 'q4i_acc_jlines', $normalizedLines);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false || $journalId <= 0) {
            throw new \RuntimeException('Database transaction failed while saving double-entry journal.');
        }

        $detail = $this->getJournalDetail($journalId, $accClientId);
        $this->audit->record($accClientId, 'q4i_acc_journals', $journalId, 'create_' . $stage, null, $detail, $staffId);
        return $detail;
    }

    /**
     * Advance Maker -> Checker -> Partner Approver review stage.
     *
     * @param int    $journalId
     * @param string $targetStage
     * @param int    $staffId
     * @return object
     */
    public function advanceJournalStage($journalId, $targetStage, $staffId = 0)
    {
        $p       = db_prefix();
        $journal = $this->db->where('id', (int) $journalId)->get($p . 'q4i_acc_journals')->row();
        if (!$journal) {
            throw new \RuntimeException('Journal entry not found.');
        }
        $period = $this->db->where('id', (int) $journal->period_id)->get($p . 'q4i_acc_periods')->row();
        if ($period && $period->status === 'locked') {
            throw new \RuntimeException('Cannot modify or post a journal inside locked period ' . $period->period_code . '.');
        }
        if ($journal->review_stage === 'reversed') {
            throw new \RuntimeException('Reversed journals are immutable.');
        }
        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        $allowed = [
            'maker_submitted'  => ['review_stage' => 'maker_submitted'],
            'checker_reviewed' => ['review_stage' => 'checker_reviewed', 'checked_by' => $staffId],
            'posted'           => ['review_stage' => 'posted', 'approved_by' => $staffId, 'posted_at' => date('Y-m-d H:i:s')],
        ];
        if (!isset($allowed[$targetStage])) {
            throw new \InvalidArgumentException('Unsupported review transition.');
        }

        $before = clone $journal;
        $this->db->where('id', (int) $journal->id)->update($p . 'q4i_acc_journals', $allowed[$targetStage]);
        $after = $this->getJournalDetail((int) $journal->id, (int) $journal->acc_client_id);
        $this->audit->record((int) $journal->acc_client_id, 'q4i_acc_journals', (int) $journal->id, 'stage_' . $targetStage, $before, $after, $staffId);
        return $after;
    }

    /**
     * Create an audit-safe Reversal Journal (swapping Debits and Credits) rather than deleting posted records.
     *
     * @param int    $journalId
     * @param string $reason
     * @param string $reversalDate
     * @param int    $staffId
     * @return object
     */
    public function reverseJournal($journalId, $reason = 'Audit Reversal', $reversalDate = '', $staffId = 0)
    {
        $p        = db_prefix();
        $original = $this->db->where('id', (int) $journalId)->get($p . 'q4i_acc_journals')->row();
        if (!$original) {
            throw new \RuntimeException('Original journal not found.');
        }
        if ($original->review_stage !== 'posted') {
            throw new \RuntimeException('Only posted journals require a reversal entry.');
        }

        $lines = $this->db->where('journal_id', (int) $original->id)->get($p . 'q4i_acc_jlines')->result();
        $revLines = [];
        foreach ($lines as $ln) {
            $revLines[] = [
                'account_id'       => (int) $ln->account_id,
                'cost_center_code' => $ln->cost_center_code,
                'debit'            => (float) $ln->credit,
                'credit'           => (float) $ln->debit,
                'tax_code'         => $ln->tax_code,
                'source_doc_id'    => (int) $ln->source_doc_id,
                'memo'             => 'Reversal of ' . $original->journal_no . ($ln->memo ? ': ' . $ln->memo : ''),
            ];
        }

        $useDate = $reversalDate !== '' ? $reversalDate : date('Y-m-d');
        $revHeader = [
            'entry_date'       => $useDate,
            'narration'        => 'REVERSAL [' . $original->journal_no . ']: ' . trim((string) $reason),
            'reference'        => 'REV-' . $original->journal_no,
            'cost_center_code' => $original->cost_center_code,
            'currency_code'    => $original->currency_code,
            'fx_rate'          => (float) $original->fx_rate,
            'source_type'      => 'reversal',
            'source_id'        => (int) $original->id,
            'reversal_of_id'   => (int) $original->id,
            'post_immediately' => true,
        ];

        $reversal = $this->createJournal((int) $original->acc_client_id, $revHeader, $revLines, $staffId);
        $this->db->where('id', (int) $original->id)->update($p . 'q4i_acc_journals', ['review_stage' => 'reversed']);
        $this->audit->record((int) $original->acc_client_id, 'q4i_acc_journals', (int) $original->id, 'marked_reversed', ['review_stage' => 'posted'], ['reversed_by_journal_id' => (int) $reversal->id], $staffId);
        return $reversal;
    }

    public function getJournals($accClientId, array $filters = [], $limit = 100)
    {
        $tbl = db_prefix() . 'q4i_acc_journals';
        $this->db->where('acc_client_id', (int) $accClientId);
        if (!empty($filters['stage'])) {
            $this->db->where('review_stage', $filters['stage']);
        }
        if (!empty($filters['cost_center'])) {
            $this->db->where('cost_center_code', $filters['cost_center']);
        }
        return $this->db->order_by('entry_date', 'DESC')->order_by('id', 'DESC')->limit($limit)->get($tbl)->result();
    }

    public function getJournalDetail($journalId, $accClientId = 0)
    {
        $p = db_prefix();
        $this->db->where('id', (int) $journalId);
        if ((int) $accClientId > 0) {
            $this->db->where('acc_client_id', (int) $accClientId);
        }
        $j = $this->db->get($p . 'q4i_acc_journals')->row();
        if (!$j) {
            return null;
        }
        $this->db->select('jl.*, acc.code AS account_code, acc.name AS account_name, acc.account_type');
        $this->db->from($p . 'q4i_acc_jlines AS jl');
        $this->db->join($p . 'q4i_acc_accounts AS acc', 'acc.id = jl.account_id', 'left');
        $this->db->where('jl.journal_id', (int) $j->id);
        $j->lines = $this->db->order_by('jl.id', 'ASC')->get()->result();
        return $j;
    }

    /* =========================================================================
     * REAL-TIME TRIAL BALANCE & FINANCIAL STATEMENTS FROM POSTED LEDGER
     * ====================================================================== */

    /**
     * Compute real-time Trial Balance from posted/reversed base-NGN journal lines.
     *
     * @param int    $accClientId
     * @param string $dateFrom
     * @param string $dateTo
     * @param string $costCenter
     * @return array ['rows' => array, 'total_debit' => float, 'total_credit' => float, 'balanced' => bool]
     */
    public function getTrialBalance($accClientId, $dateFrom = '', $dateTo = '', $costCenter = '')
    {
        $p        = db_prefix();
        $accounts = $this->getClientCoa($accClientId, false);
        $rows     = [];
        $totDr    = 0.0;
        $totCr    = 0.0;

        foreach ($accounts as $r) {
            $rows[$r->id] = (object) [
                'id'           => (int) $r->id,
                'code'         => $r->code,
                'name'         => $r->name,
                'account_type' => $r->account_type,
                'debit'        => 0.0,
                'credit'       => 0.0,
                'net_balance'  => 0.0,
            ];
        }

        if (!empty($rows)) {
            $this->db->select('jl.account_id, SUM(jl.base_debit) AS dr, SUM(jl.base_credit) AS cr', false);
            $this->db->from($p . 'q4i_acc_jlines AS jl');
            $this->db->join($p . 'q4i_acc_journals AS j', 'j.id = jl.journal_id', 'inner');
            $this->db->where('j.acc_client_id', (int) $accClientId);
            $this->db->where_in('j.review_stage', ['posted', 'reversed']);
            if ($dateFrom !== '') {
                $this->db->where('j.entry_date >=', $dateFrom);
            }
            if ($dateTo !== '') {
                $this->db->where('j.entry_date <=', $dateTo);
            }
            if ($costCenter !== '') {
                $this->db->where('j.cost_center_code', $costCenter);
            }
            $this->db->group_by('jl.account_id');
            $sums = $this->db->get()->result();

            foreach ($sums as $s) {
                if (isset($rows[$s->account_id])) {
                    $dr = round((float) $s->dr, 4);
                    $cr = round((float) $s->cr, 4);
                    $rows[$s->account_id]->debit       = $dr;
                    $rows[$s->account_id]->credit      = $cr;
                    $rows[$s->account_id]->net_balance = round($dr - $cr, 4);
                    $totDr = round($totDr + $dr, 4);
                    $totCr = round($totCr + $cr, 4);
                }
            }
        }

        return [
            'rows'         => array_values($rows),
            'total_debit'  => $totDr,
            'total_credit' => $totCr,
            'balanced'     => abs($totDr - $totCr) <= 0.0001,
        ];
    }

    /**
     * Summarize P&L and Balance Sheet buckets from posted Trial Balance rows.
     *
     * @param int    $accClientId
     * @param string $dateFrom
     * @param string $dateTo
     * @param string $costCenter
     * @return array
     */
    public function getFinancialSummary($accClientId, $dateFrom = '', $dateTo = '', $costCenter = '')
    {
        $tb      = $this->getTrialBalance($accClientId, $dateFrom, $dateTo, $costCenter);
        $buckets = ['revenue' => 0.0, 'cogs' => 0.0, 'expense' => 0.0, 'asset' => 0.0, 'liability' => 0.0, 'equity' => 0.0];

        foreach ($tb['rows'] as $row) {
            if (in_array($row->account_type, ['revenue', 'liability', 'equity'], true)) {
                $buckets[$row->account_type] = round($buckets[$row->account_type] + ($row->credit - $row->debit), 4);
            } elseif (in_array($row->account_type, ['asset', 'cogs', 'expense'], true)) {
                $buckets[$row->account_type] = round($buckets[$row->account_type] + ($row->debit - $row->credit), 4);
            }
        }

        $grossProfit = round($buckets['revenue'] - $buckets['cogs'], 4);
        $netProfit   = round($grossProfit - $buckets['expense'], 4);

        return [
            'revenue'      => $buckets['revenue'],
            'cogs'         => $buckets['cogs'],
            'gross_profit' => $grossProfit,
            'expenses'     => $buckets['expense'],
            'net_profit'   => $netProfit,
            'assets'       => $buckets['asset'],
            'liabilities'  => $buckets['liability'],
            'equity'       => round($buckets['equity'] + $netProfit, 4),
            'trial_balance'=> $tb,
        ];
    }
}
