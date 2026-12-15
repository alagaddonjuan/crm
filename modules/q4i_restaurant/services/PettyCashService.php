<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/BranchFinanceService.php';

/**
 * Zero-Trust Petty Cash Imprest Control Service:
 * - Per-branch Imprest Float Wallet (₦200k default, dynamic)
 * - Open Requisition Lock per requester (prevents hoarding cash before returning change/receipts)
 * - 3-Tier Approvals (Tier 1 <= ₦10k Branch Mgr | Tier 2 <= ₦100k Ops | Tier 3 > ₦100k or Capex MD)
 * - Cross-Branch Unit Price Leakage Detector (flags e.g. Diesel priced >12% above sibling branches)
 * - Mandatory Receipt Upload (OCR bridge) OR Manager Waiver
 * - Unused Change Loop -> Wallet Refund + Balanced GL Posting
 */
class PettyCashService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    /** @var BranchFinanceService */
    protected $branchFin;

    public function __construct($CI = null)
    {
        $this->CI        = $CI ?: get_instance();
        $this->db        = $this->CI->db;
        $this->branchFin = new BranchFinanceService($this->CI);
    }

    public function getWallet($branchId)
    {
        $branchId = (int) $branchId;
        $tbl      = db_prefix() . 'q4i_rest_petty_wlt';
        $wallet   = $this->db->where('branch_id', $branchId)->get($tbl)->row();
        if (!$wallet) {
            $now = date('Y-m-d H:i:s');
            $this->db->insert($tbl, [
                'branch_id'       => $branchId,
                'float_limit'     => 200000.00,
                'current_balance' => 200000.00,
                'low_threshold'   => 20000.00,
                'updated_at'      => $now,
            ]);
            $wallet = $this->db->where('branch_id', $branchId)->get($tbl)->row();
        }
        if ($wallet) {
            $wallet->reimbursement_needed = max(0.0, round((float) $wallet->float_limit - (float) $wallet->current_balance, 2));
            $wallet->is_low_alert         = ((float) $wallet->current_balance <= (float) $wallet->low_threshold);
        }
        return $wallet;
    }

    public function replenishWallet($branchId, $topUpAmount, $newFloatLimit = null)
    {
        $wallet  = $this->getWallet($branchId);
        $topUp   = max(0.0, round((float) $topUpAmount, 2));
        $limit   = $newFloatLimit !== null ? max(0.0, round((float) $newFloatLimit, 2)) : (float) $wallet->float_limit;
        $newBal  = round((float) $wallet->current_balance + $topUp, 2);

        $this->db->where('id', (int) $wallet->id)->update(db_prefix() . 'q4i_rest_petty_wlt', [
            'float_limit'     => number_format($limit, 2, '.', ''),
            'current_balance' => number_format($newBal, 2, '.', ''),
            'low_threshold'   => number_format(round($limit * 0.10, 2), 2, '.', ''),
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);

        return $this->getWallet($branchId);
    }

    /**
     * Determine 3-Tier Approval Requirement.
     *
     * @param float $amount
     * @param bool  $isCapex
     * @return int 1 | 2 | 3
     */
    public function resolveRequiredTier($amount, $isCapex = false)
    {
        $amt = round((float) $amount, 2);
        if ($isCapex || $amt > 100000.00) {
            return 3;
        }
        if ($amt > 10000.00) {
            return 2;
        }
        return 1;
    }

    /**
     * Compare unit cost against recent 30-day sibling branches' requisitions in the same category.
     *
     * @param int    $branchId
     * @param string $category
     * @param float  $requestedAmount
     * @param float  $unitQty
     * @return string|null
     */
    public function detectCrossBranchPriceAnomaly($branchId, $category, $requestedAmount, $unitQty)
    {
        $qty = max(1.0, (float) $unitQty);
        $cur = round((float) $requestedAmount / $qty, 2);
        $p   = db_prefix();
        $cat = strtolower(trim((string) $category));
        if ($cat === '' || $cur <= 0) {
            return null;
        }

        $since = date('Y-m-d 00:00:00', strtotime('-30 days'));
        $rows  = $this->db->select('requested_amount, actual_spent, unit_qty, status')
            ->where('branch_id !=', (int) $branchId)
            ->where("LOWER(category) =", $cat)
            ->where_in('status', ['approved', 'disbursed', 'change_due', 'ready_to_close', 'closed'])
            ->where('created_at >=', $since)
            ->get($p . 'q4i_rest_petty_req')
            ->result();

        if (empty($rows)) {
            return null;
        }

        $unitSum = 0.0;
        $cnt     = 0;
        foreach ($rows as $r) {
            $rQty = max(1.0, (float) $r->unit_qty);
            $amt  = ($r->status === 'closed' && (float) $r->actual_spent > 0) ? (float) $r->actual_spent : (float) $r->requested_amount;
            if ($amt > 0) {
                $unitSum += ($amt / $rQty);
                $cnt++;
            }
        }
        if ($cnt === 0) {
            return null;
        }

        $siblingAvg = round($unitSum / $cnt, 2);
        if ($siblingAvg > 0 && $cur > ($siblingAvg * 1.12)) {
            $pctOver = round((($cur - $siblingAvg) / $siblingAvg) * 100, 1);
            return sprintf(
                'Price Leakage Alert: NGN %s/unit is %.1f%% above sibling branch avg (NGN %s/unit).',
                number_format($cur, 2),
                $pctOver,
                number_format($siblingAvg, 2)
            );
        }
        return null;
    }

    /**
     * Submit a petty cash requisition while enforcing Open-Requisition Lock per requester.
     *
     * @param int   $branchId
     * @param array $data
     * @param int   $requesterId
     * @return object
     */
    public function submitRequisition($branchId, array $data, $requesterId = 0)
    {
        $branch = $this->branchFin->getBranch($branchId);
        if (!$branch) {
            throw new \InvalidArgumentException('Branch not found.');
        }

        if ($requesterId <= 0 && function_exists('get_staff_user_id')) {
            $requesterId = (int) get_staff_user_id();
        }
        if ($requesterId <= 0) {
            throw new \InvalidArgumentException('Requester staff ID is required.');
        }

        $p      = db_prefix();
        $reqTbl = $p . 'q4i_rest_petty_req';

        // Zero-Trust Rule: Block new requests if requester holds any unsettled approved/disbursed/change_due voucher
        $open = $this->db->where('requester_staff_id', $requesterId)
            ->where_in('status', ['approved', 'disbursed', 'change_due', 'ready_to_close'])
            ->order_by('id', 'DESC')
            ->get($reqTbl)
            ->row();
        if ($open) {
            throw new \RuntimeException(
                "Open Requisition Lock: Please settle/close active voucher {$open->req_code} ({$open->status}) before requesting new petty cash."
            );
        }

        $category = trim((string) ($data['category'] ?? 'General Operations'));
        $purpose  = trim((string) ($data['purpose'] ?? ''));
        $unitQty  = max(1.0, round((float) ($data['unit_qty'] ?? 1.0), 2));
        $amount   = round((float) ($data['requested_amount'] ?? 0), 2);
        $isCapex  = !empty($data['is_capex']) ? 1 : 0;

        if ($amount <= 0) {
            throw new \InvalidArgumentException('Requested amount must be greater than zero.');
        }

        $tier    = $this->resolveRequiredTier($amount, (bool) $isCapex);
        $anomaly = $this->detectCrossBranchPriceAnomaly((int) $branchId, $category, $amount, $unitQty);
        $reqCode = 'PC-' . $branch->branch_code . '-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $this->db->insert($reqTbl, [
            'req_code'           => substr($reqCode, 0, 40),
            'branch_id'          => (int) $branchId,
            'requester_staff_id' => $requesterId,
            'category'           => substr($category, 0, 80),
            'purpose'            => $purpose !== '' ? substr($purpose, 0, 255) : null,
            'unit_qty'           => number_format($unitQty, 2, '.', ''),
            'requested_amount'   => number_format($amount, 2, '.', ''),
            'is_capex'           => $isCapex,
            'required_tier'      => $tier,
            'status'             => 'pending_approval',
            'anomaly_note'       => $anomaly ? substr($anomaly, 0, 255) : null,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->getRequisition($id);
    }

    public function getRequisition($reqId)
    {
        $p = db_prefix();
        $this->db->select('r.*, b.name AS branch_name, b.branch_code, b.acc_client_id');
        $this->db->from($p . 'q4i_rest_petty_req AS r');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = r.branch_id', 'left');
        $this->db->where('r.id', (int) $reqId);
        return $this->db->get()->row();
    }

    public function getRequisitions($branchId = 0, $status = '', $limit = 80)
    {
        $p = db_prefix();
        $this->db->select('r.*, b.name AS branch_name, b.branch_code');
        $this->db->from($p . 'q4i_rest_petty_req AS r');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = r.branch_id', 'left');
        if ($branchId > 0) {
            $this->db->where('r.branch_id', (int) $branchId);
        }
        if ($status !== '') {
            $this->db->where('r.status', $status);
        }
        return $this->db->order_by('r.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    /**
     * Step 2 of 4: Tier-enforced Approval.
     *
     * @param int $reqId
     * @param int $approverId
     * @param int $approverTierAuthority 1=Branch Mgr, 2=Ops, 3=MD/Owner
     * @return object
     */
    public function approveRequisition($reqId, $approverId, $approverTierAuthority = 1)
    {
        $req = $this->getRequisition($reqId);
        if (!$req) {
            throw new \InvalidArgumentException('Requisition not found.');
        }
        if ($req->status !== 'pending_approval') {
            throw new \RuntimeException("Cannot approve requisition {$req->req_code} from status '{$req->status}'.");
        }
        if ((int) $approverTierAuthority < (int) $req->required_tier) {
            throw new \RuntimeException(
                "Insufficient approval authority: Requisition {$req->req_code} requires Tier {$req->required_tier} sign-off."
            );
        }

        $this->db->where('id', (int) $req->id)->update(db_prefix() . 'q4i_rest_petty_req', [
            'status'      => 'approved',
            'approved_by' => (int) $approverId,
        ]);

        return $this->getRequisition($req->id);
    }

    /**
     * Step 3 of 4: Cashier Disbursement from Branch Imprest Wallet (atomic float deduction).
     *
     * @param int $reqId
     * @param int $cashierId
     * @return object
     */
    public function disburseCash($reqId, $cashierId)
    {
        $req = $this->getRequisition($reqId);
        if (!$req) {
            throw new \InvalidArgumentException('Requisition not found.');
        }
        if ($req->status !== 'approved') {
            throw new \RuntimeException("Requisition {$req->req_code} must be approved before cash disbursement.");
        }

        $wallet = $this->getWallet((int) $req->branch_id);
        $amt    = round((float) $req->requested_amount, 2);
        if ((float) $wallet->current_balance < $amt) {
            throw new \RuntimeException(
                sprintf(
                    'Insufficient branch imprest balance (NGN %s available vs NGN %s requested). Please replenish imprest wallet first.',
                    number_format((float) $wallet->current_balance, 2),
                    number_format($amt, 2)
                )
            );
        }

        $this->db->trans_begin();
        try {
            $newBal = round((float) $wallet->current_balance - $amt, 2);
            $this->db->where('id', (int) $wallet->id)->update(db_prefix() . 'q4i_rest_petty_wlt', [
                'current_balance' => number_format($newBal, 2, '.', ''),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
            $this->db->where('id', (int) $req->id)->update(db_prefix() . 'q4i_rest_petty_req', [
                'status'       => 'disbursed',
                'disbursed_by' => (int) $cashierId,
            ]);
            $this->db->trans_commit();
        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }

        return $this->getRequisition($req->id);
    }

    /**
     * Step 4a: Submit actual spend + Receipt photo OR Manager Waiver (for vendor without printed receipt).
     * Calculates unused change returned and holds voucher in 'change_due' until Cashier/Accountant settles.
     *
     * @param int    $reqId
     * @param float  $actualSpent
     * @param string $evidenceFile Relative/absolute file path if uploaded
     * @param int    $waiverManagerId
     * @return object
     */
    public function submitActualSpendAndEvidence($reqId, $actualSpent, $evidenceFile = '', $waiverManagerId = 0)
    {
        $req = $this->getRequisition($reqId);
        if (!$req) {
            throw new \InvalidArgumentException('Requisition not found.');
        }
        if (!in_array($req->status, ['disbursed', 'change_due'], true)) {
            throw new \RuntimeException("Requisition {$req->req_code} is not awaiting retirement/evidence.");
        }

        $spent        = round((float) $actualSpent, 2);
        $disbursed    = round((float) $req->requested_amount, 2);
        $evidenceFile = trim((string) $evidenceFile);
        $waiverMgr    = (int) $waiverManagerId;

        if ($spent < 0 || $spent > $disbursed) {
            throw new \InvalidArgumentException('Actual spent must be between 0 and disbursed amount.');
        }
        if ($spent > 0 && $evidenceFile === '' && $waiverMgr <= 0) {
            throw new \RuntimeException('Evidence Required: Upload receipt/video proof OR obtain Manager No-Receipt Waiver sign-off.');
        }

        $ocrDocId = (int) $req->ocr_doc_id;
        if ($evidenceFile !== '' && (int) $req->acc_client_id > 0) {
            $ocrDocId = $this->tryEnqueueEvidenceToOcr((int) $req->acc_client_id, $evidenceFile);
        }

        $changeDue = round($disbursed - $spent, 2);
        $nextState = ($changeDue > 0.009) ? 'change_due' : 'ready_to_close';

        $this->db->where('id', (int) $req->id)->update(db_prefix() . 'q4i_rest_petty_req', [
            'actual_spent'     => number_format($spent, 2, '.', ''),
            'change_returned'  => number_format($changeDue, 2, '.', ''),
            'evidence_file'    => $evidenceFile !== '' ? substr($evidenceFile, 0, 255) : $req->evidence_file,
            'ocr_doc_id'       => $ocrDocId,
            'waiver_signed_by' => $waiverMgr,
            'status'           => $nextState,
        ]);

        return $this->getRequisition($req->id);
    }

    /**
     * Step 4b: Cashier/Accountant confirms change physically returned (refunding Imprest Wallet),
     * posts balanced Expense vs Cash GL journal, and unlocks requester for future requests.
     *
     * @param int    $reqId
     * @param int    $closedByStaffId
     * @param string $expenseAccountCode Override COA code (auto-mapped from category if omitted)
     * @return object
     */
    public function closeRequisitionAndPost($reqId, $closedByStaffId, $expenseAccountCode = '')
    {
        $req = $this->getRequisition($reqId);
        if (!$req) {
            throw new \InvalidArgumentException('Requisition not found.');
        }
        if (!in_array($req->status, ['change_due', 'ready_to_close'], true)) {
            throw new \RuntimeException("Submit actual spend & evidence/waiver before closing requisition {$req->req_code}.");
        }

        $spent    = round((float) $req->actual_spent, 2);
        $change   = round((float) $req->change_returned, 2);
        $acctCode = $expenseAccountCode !== '' ? $expenseAccountCode : $this->mapCategoryToExpenseAccountCode($req->category);

        $this->db->trans_begin();
        try {
            if ($change > 0) {
                $wallet = $this->getWallet((int) $req->branch_id);
                $newBal = round((float) $wallet->current_balance + $change, 2);
                $this->db->where('id', (int) $wallet->id)->update(db_prefix() . 'q4i_rest_petty_wlt', [
                    'current_balance' => number_format($newBal, 2, '.', ''),
                    'updated_at'      => date('Y-m-d H:i:s'),
                ]);
            }

            $journalId = 0;
            if ($spent > 0) {
                $journalId = $this->postPettyCashGlJournal($req, $spent, $acctCode, (int) $closedByStaffId);
            }

            $this->db->where('id', (int) $req->id)->update(db_prefix() . 'q4i_rest_petty_req', [
                'status'        => 'closed',
                'closed_by'     => (int) $closedByStaffId,
                'gl_journal_id' => $journalId,
            ]);

            $this->db->trans_commit();
        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }

        return $this->getRequisition($req->id);
    }

    protected function postPettyCashGlJournal($req, $spentAmount, $expenseCode, $staffId)
    {
        $accId      = (int) ($req->acc_client_id ?: $this->branchFin->ensureHospitalityLedgerClient());
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        $p          = db_prefix();
        if ($accId <= 0 || !file_exists($ledgerFile) || !$this->db->table_exists($p . 'q4i_acc_journals')) {
            return 0;
        }
        require_once $ledgerFile;

        $expAcct  = $this->branchFin->getAccountIdByCode($accId, $expenseCode)
            ?: $this->branchFin->getAccountIdByCode($accId, '6020');
        $cashAcct = $this->branchFin->getAccountIdByCode($accId, '1010');
        if (!$expAcct || !$cashAcct) {
            return 0;
        }

        $ledger  = new LedgerService($this->db);
        $journal = $ledger->createJournal($accId, [
            'entry_date'       => date('Y-m-d'),
            'narration'        => "Petty Cash Retirement ({$req->req_code} - {$req->category})",
            'reference'        => $req->req_code,
            'cost_center_code' => $req->branch_code ?: 'HQ',
            'source_type'      => 'petty_cash',
            'source_id'        => (int) $req->id,
            'post_immediately' => true,
        ], [
            ['account_id' => $expAcct, 'debit' => $spentAmount, 'credit' => 0, 'memo' => $req->purpose ?: $req->category],
            ['account_id' => $cashAcct, 'debit' => 0, 'credit' => $spentAmount, 'memo' => 'Imprest Petty Cash Imprest Deduction'],
        ], $staffId);

        return (int) ($journal->id ?? 0);
    }

    protected function mapCategoryToExpenseAccountCode($category)
    {
        $c = strtolower((string) $category);
        if (strpos($c, 'repair') !== false || strpos($c, 'maint') !== false) {
            return '6050';
        }
        if (strpos($c, 'ingredient') !== false || strpos($c, 'protein') !== false || strpos($c, 'market') !== false) {
            return '5010';
        }
        return '6020';
    }

    protected function tryEnqueueEvidenceToOcr($accClientId, $evidencePath)
    {
        $ocrFile = FCPATH . 'modules/q4i_accounting/services/OcrPipelineService.php';
        if (!file_exists($ocrFile) || !$this->db->table_exists(db_prefix() . 'q4i_acc_ocr_docs')) {
            return 0;
        }
        $fullPath = file_exists($evidencePath) ? $evidencePath : (FCPATH . ltrim(str_replace('\\', '/', $evidencePath), '/'));
        if (!file_exists($fullPath)) {
            return 0;
        }
        try {
            require_once $ocrFile;
            $ocr = new OcrPipelineService($this->CI);
            $doc = $ocr->enqueueDocument($accClientId, $fullPath, '', 'petty_cash');
            return (int) ($doc->id ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
