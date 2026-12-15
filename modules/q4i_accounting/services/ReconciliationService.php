<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/AuditLogService.php';
require_once __DIR__ . '/LedgerService.php';
require_once __DIR__ . '/ExcelIngestionService.php';

/**
 * Three-Way Automated Bank Reconciliation & Exception Queue Engine.
 * Cross-matches imported bank statement rows against General Ledger journals
 * and verified OCR receipts/invoices into Green / Amber / Red queues.
 */
class ReconciliationService
{
    /** @var object */
    protected $db;

    /** @var AuditLogService */
    protected $audit;

    /** @var LedgerService */
    protected $ledger;

    public function __construct($db = null)
    {
        if ($db) {
            $this->db = $db;
        } else {
            $CI = &get_instance();
            $this->db = $CI->db;
        }
        $this->audit  = new AuditLogService($this->db);
        $this->ledger = new LedgerService($this->db);
    }

    /**
     * Execute 3-Way Match scoring across unmatched bank transactions for a client entity.
     *
     * @param int $accClientId
     * @param int $bankAccountId 0 = all bank accounts for client
     * @param int $toleranceDays Date proximity window (default +-5 days)
     * @return array ['green' => int, 'amber' => int, 'red' => int]
     */
    public function runThreeWayMatch($accClientId, $bankAccountId = 0, $toleranceDays = 5)
    {
        $p = db_prefix();
        $this->db->where('acc_client_id', (int) $accClientId);
        if ((int) $bankAccountId > 0) {
            $this->db->where('bank_account_id', (int) $bankAccountId);
        }
        $this->db->where_in('rec_queue', ['green_auto', 'amber_suggested', 'red_unmatched']);
        $txns = $this->db->order_by('txn_date', 'ASC')->get($p . 'q4i_acc_bank_txns')->result();

        if (empty($txns)) {
            return ['green' => 0, 'amber' => 0, 'red' => 0];
        }

        // Candidate posted/reviewed GL bank lines not yet reconciled
        $this->db->select('jl.id AS jline_id, jl.journal_id, jl.account_id, jl.base_debit, jl.base_credit, jl.source_doc_id, j.entry_date, j.narration, j.reference');
        $this->db->from($p . 'q4i_acc_jlines AS jl');
        $this->db->join($p . 'q4i_acc_journals AS j', 'j.id = jl.journal_id', 'inner');
        $this->db->where('j.acc_client_id', (int) $accClientId);
        $this->db->where_in('j.review_stage', ['checker_reviewed', 'posted']);
        $this->db->where('jl.bank_txn_id', 0);
        if ((int) $bankAccountId > 0) {
            $this->db->where('jl.account_id', (int) $bankAccountId);
        }
        $glLines = $this->db->get()->result();

        // Candidate OCR documents (useful for flagging bank outflows backed by uploaded receipts even before posting)
        $ocrDocs = $this->db->where('acc_client_id', (int) $accClientId)
            ->where_in('ocr_status', ['extracted', 'verified', 'posted'])
            ->get($p . 'q4i_acc_ocr_docs')
            ->result();

        $usedJournalLines = [];
        $usedOcrDocs      = [];
        $counts           = ['green' => 0, 'amber' => 0, 'red' => 0];

        foreach ($txns as $tx) {
            $isIn    = (float) $tx->money_in > 0;
            $txAmt   = $isIn ? (float) $tx->money_in : (float) $tx->money_out;
            $txTs    = strtotime($tx->txn_date);
            $bestJ   = null;
            $bestDay = 999;

            foreach ($glLines as $gl) {
                if (isset($usedJournalLines[$gl->jline_id]) || (int) $gl->account_id !== (int) $tx->bank_account_id) {
                    continue;
                }
                $glAmt = $isIn ? (float) $gl->base_debit : (float) $gl->base_credit;
                if (abs($txAmt - $glAmt) > 0.01) {
                    continue;
                }
                $dayDiff = (int) round(abs($txTs - strtotime($gl->entry_date)) / 86400);
                if ($dayDiff <= $toleranceDays && $dayDiff < $bestDay) {
                    $bestJ   = $gl;
                    $bestDay = $dayDiff;
                }
            }

            if ($bestJ) {
                $usedJournalLines[$bestJ->jline_id] = true;
                $queue = ($bestDay <= 3) ? 'green_auto' : 'amber_suggested';
                $conf  = ($bestDay === 0) ? 100.00 : (($bestDay <= 3) ? 95.00 : 82.00);
                $ocrId = (int) $bestJ->source_doc_id;
                $this->db->where('id', (int) $tx->id)->update($p . 'q4i_acc_bank_txns', [
                    'rec_queue'          => $queue,
                    'matched_journal_id' => (int) $bestJ->journal_id,
                    'matched_ocr_doc_id' => $ocrId,
                    'match_confidence'   => $conf,
                ]);
                $counts[$queue === 'green_auto' ? 'green' : 'amber']++;
                continue;
            }

            // Try matching against an OCR receipt/invoice by exact total + date proximity + fuzzy vendor token
            $bestOcr = null;
            if (!$isIn) {
                foreach ($ocrDocs as $doc) {
                    if (isset($usedOcrDocs[$doc->id])) {
                        continue;
                    }
                    $netOut = max(0.0, (float) $doc->total_amount - (float) $doc->wht_amount);
                    if (abs($txAmt - (float) $doc->total_amount) > 0.05 && abs($txAmt - $netOut) > 0.05) {
                        continue;
                    }
                    $dayDiff = $doc->doc_date ? (int) round(abs($txTs - strtotime($doc->doc_date)) / 86400) : 0;
                    if ($dayDiff <= $toleranceDays && $this->fuzzyVendorHit($tx->narration, $doc->vendor_name)) {
                        $bestOcr = $doc;
                        break;
                    }
                }
            }

            if ($bestOcr) {
                $usedOcrDocs[$bestOcr->id] = true;
                $this->db->where('id', (int) $tx->id)->update($p . 'q4i_acc_bank_txns', [
                    'rec_queue'          => 'amber_suggested',
                    'matched_journal_id' => (int) $bestOcr->posted_journal_id,
                    'matched_ocr_doc_id' => (int) $bestOcr->id,
                    'match_confidence'   => 78.00,
                ]);
                $counts['amber']++;
                continue;
            }

            // Preserve rule-suggested amber items when already scored by ingestion engine
            if ((int) $tx->suggested_account_id > 0) {
                $this->db->where('id', (int) $tx->id)->update($p . 'q4i_acc_bank_txns', [
                    'rec_queue'        => 'amber_suggested',
                    'match_confidence' => 75.00,
                ]);
                $counts['amber']++;
            } else {
                $this->db->where('id', (int) $tx->id)->update($p . 'q4i_acc_bank_txns', [
                    'rec_queue'        => 'red_unmatched',
                    'match_confidence' => 0.00,
                ]);
                $counts['red']++;
            }
        }

        return $counts;
    }

    /**
     * One-click bulk confirm all Green (auto-matched) bank rows against their linked GL journals.
     *
     * @param int   $accClientId
     * @param array $txnIds Optional explicit subset (empty = all green rows for client)
     * @param int   $staffId
     * @return int Confirmed count
     */
    public function bulkConfirmGreen($accClientId, array $txnIds = [], $staffId = 0)
    {
        $p = db_prefix();
        $this->db->where('acc_client_id', (int) $accClientId)->where('rec_queue', 'green_auto');
        if (!empty($txnIds)) {
            $this->db->where_in('id', array_map('intval', $txnIds));
        }
        $rows = $this->db->get($p . 'q4i_acc_bank_txns')->result();
        $confirmed = 0;
        foreach ($rows as $row) {
            if ($this->confirmMatch((int) $row->id, (int) $row->matched_journal_id, (int) $row->matched_ocr_doc_id, $staffId)) {
                $confirmed++;
            }
        }
        return $confirmed;
    }

    public function confirmMatch($txnId, $journalId = 0, $ocrDocId = 0, $staffId = 0)
    {
        $p  = db_prefix();
        $tx = $this->db->where('id', (int) $txnId)->get($p . 'q4i_acc_bank_txns')->row();
        if (!$tx) {
            return false;
        }
        $jid = (int) ($journalId ?: $tx->matched_journal_id);
        $oid = (int) ($ocrDocId ?: $tx->matched_ocr_doc_id);

        $this->db->where('id', (int) $tx->id)->update($p . 'q4i_acc_bank_txns', [
            'rec_queue'          => 'confirmed',
            'matched_journal_id' => $jid,
            'matched_ocr_doc_id' => $oid,
        ]);

        if ($jid > 0) {
            $this->db->where('journal_id', $jid)
                ->where('account_id', (int) $tx->bank_account_id)
                ->update($p . 'q4i_acc_jlines', ['bank_txn_id' => (int) $tx->id]);
        }

        $this->audit->record((int) $tx->acc_client_id, 'q4i_acc_bank_txns', (int) $tx->id, 'confirm_rec', null, [
            'journal_id' => $jid,
            'ocr_doc_id' => $oid,
        ], $staffId);

        return true;
    }

    /**
     * Direct Adjustment Posting from the Bank Reconciliation Exception Queue
     * (e.g. bank charges, stamp duty/EMTL, interest income, FX gain/loss) + optional rule learning.
     *
     * @param int    $txnId
     * @param int    $targetAccountId
     * @param string $costCenter
     * @param string $learnKeyword
     * @param int    $staffId
     * @return object Posted adjustment journal
     */
    public function postAdjustmentFromTxn($txnId, $targetAccountId, $costCenter = 'HQ', $learnKeyword = '', $staffId = 0)
    {
        $p  = db_prefix();
        $tx = $this->db->where('id', (int) $txnId)->get($p . 'q4i_acc_bank_txns')->row();
        if (!$tx) {
            throw new \RuntimeException('Bank transaction not found.');
        }
        $targetAccountId = (int) $targetAccountId;
        if ($targetAccountId <= 0) {
            throw new \InvalidArgumentException('Select an offset Chart of Accounts ledger code.');
        }

        $isIn = (float) $tx->money_in > 0;
        $amt  = $isIn ? (float) $tx->money_in : (float) $tx->money_out;

        $lines = [
            [
                'account_id'    => (int) $tx->bank_account_id,
                'debit'         => $isIn ? $amt : 0,
                'credit'        => $isIn ? 0 : $amt,
                'source_doc_id' => (int) $tx->matched_ocr_doc_id,
                'bank_txn_id'   => (int) $tx->id,
                'memo'          => $tx->narration,
            ],
            [
                'account_id'    => $targetAccountId,
                'debit'         => $isIn ? 0 : $amt,
                'credit'        => $isIn ? $amt : 0,
                'source_doc_id' => (int) $tx->matched_ocr_doc_id,
                'bank_txn_id'   => (int) $tx->id,
                'memo'          => $tx->narration,
            ],
        ];

        $journal = $this->ledger->createJournal((int) $tx->acc_client_id, [
            'entry_date'       => $tx->txn_date,
            'narration'        => 'Bank Rec Adj: ' . substr($tx->narration, 0, 180),
            'reference'        => $tx->reference ?: ('BNK-' . (int) $tx->id),
            'cost_center_code' => $costCenter ?: 'HQ',
            'source_type'      => 'bank_rec',
            'source_id'        => (int) $tx->id,
            'post_immediately' => true,
        ], $lines, $staffId);

        $this->db->where('id', (int) $tx->id)->update($p . 'q4i_acc_bank_txns', [
            'rec_queue'            => 'adjusted',
            'suggested_account_id' => $targetAccountId,
            'matched_journal_id'   => (int) $journal->id,
            'match_confidence'     => 100.00,
        ]);

        if (trim((string) $learnKeyword) !== '') {
            (new ExcelIngestionService($this->db))->saveRule(
                (int) $tx->acc_client_id,
                trim((string) $learnKeyword),
                $targetAccountId,
                $isIn ? 'in' : 'out'
            );
        }

        return $journal;
    }

    public function getQueueTransactions($accClientId, $queueFilter = '', $bankAccountId = 0, $limit = 150)
    {
        $p = db_prefix();
        $this->db->select('t.*, acc.code AS suggested_code, acc.name AS suggested_name, bank.name AS bank_name');
        $this->db->from($p . 'q4i_acc_bank_txns AS t');
        $this->db->join($p . 'q4i_acc_accounts AS acc', 'acc.id = t.suggested_account_id', 'left');
        $this->db->join($p . 'q4i_acc_accounts AS bank', 'bank.id = t.bank_account_id', 'left');
        $this->db->where('t.acc_client_id', (int) $accClientId);
        if ($queueFilter !== '') {
            $this->db->where('t.rec_queue', $queueFilter);
        }
        if ((int) $bankAccountId > 0) {
            $this->db->where('t.bank_account_id', (int) $bankAccountId);
        }
        return $this->db->order_by('t.txn_date', 'DESC')->order_by('t.id', 'DESC')->limit($limit)->get()->result();
    }

    public function getQueueSummary($accClientId)
    {
        $p = db_prefix();
        $rows = $this->db->select('rec_queue, COUNT(*) AS cnt, COALESCE(SUM(money_in + money_out), 0) AS volume', false)
            ->where('acc_client_id', (int) $accClientId)
            ->group_by('rec_queue')
            ->get($p . 'q4i_acc_bank_txns')
            ->result();
        $map = [
            'green_auto'      => (object) ['cnt' => 0, 'volume' => 0.0],
            'amber_suggested' => (object) ['cnt' => 0, 'volume' => 0.0],
            'red_unmatched'   => (object) ['cnt' => 0, 'volume' => 0.0],
            'confirmed'       => (object) ['cnt' => 0, 'volume' => 0.0],
            'adjusted'        => (object) ['cnt' => 0, 'volume' => 0.0],
        ];
        foreach ($rows as $r) {
            $map[$r->rec_queue] = $r;
        }
        return $map;
    }

    protected function fuzzyVendorHit($narration, $vendorName)
    {
        $v = trim((string) $vendorName);
        if ($v === '') {
            return true; // fall back to exact amount + date proximity when vendor name unavailable
        }
        $tokens = preg_split('/[\s,.\-]+/', strtolower($v));
        foreach ($tokens as $tok) {
            if (strlen($tok) >= 3 && stripos((string) $narration, $tok) !== false) {
                return true;
            }
        }
        return false;
    }
}
