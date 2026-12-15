<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/BranchFinanceService.php';
require_once __DIR__ . '/StrongRoomProcurementService.php';

/**
 * Inter-Branch & Strong-Room Waybill Stock Transfer Service:
 * - Supports Strong Room Hub -> Branch Main Store transfers AND Branch -> Branch transfers
 * - Multi-step Waybill lifecycle: Requested -> Approved -> Issued (In-Transit) -> Received (or Disputed)
 * - Captures physical qty_received vs qty_issued to flag Transit Loss / Pilferage
 * - Posts cross-cost-center GL reclassification (Cr From-Branch Inventory / Dr To-Branch Inventory + Transit Loss)
 * - Includes 1-click Branch Main Store -> Branch Kitchen WIP internal issuance
 */
class InterBranchTransferService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    /** @var BranchFinanceService */
    protected $branchFin;

    /** @var StrongRoomProcurementService */
    protected $procure;

    public function __construct($CI = null)
    {
        $this->CI        = $CI ?: get_instance();
        $this->db        = $this->CI->db;
        $this->branchFin = new BranchFinanceService($this->CI);
        $this->procure   = new StrongRoomProcurementService($this->CI);
    }

    public function createTransferRequest($fromBranchId, $toBranchId, array $items, $staffId = 0)
    {
        $fromId = (int) $fromBranchId;
        $toId   = (int) $toBranchId;
        if ($fromId <= 0 || $toId <= 0 || $fromId === $toId) {
            throw new \InvalidArgumentException('Distinct Source and Destination branches are required.');
        }

        $fromBr = $this->branchFin->getBranch($fromId);
        $toBr   = $this->branchFin->getBranch($toId);
        if (!$fromBr || !$toBr) {
            throw new \InvalidArgumentException('Source or Destination branch not found.');
        }

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        $cleanLines = [];
        $estValue   = 0.0;
        $p          = db_prefix();

        foreach ($items as $line) {
            $cid = (int) ($line['commodity_id'] ?? 0);
            $qty = round((float) ($line['qty_requested'] ?? 0), 4);
            if ($cid <= 0 || $qty <= 0) {
                continue;
            }
            $unitCost = isset($line['unit_cost']) ? (float) $line['unit_cost'] : 0.0;
            if ($unitCost <= 0) {
                $uom = $this->procure->getUnitMapping($cid);
                if ($uom && (float) $uom->agreed_vendor_price > 0) {
                    $unitCost = (float) $uom->agreed_vendor_price;
                } elseif ($this->db->table_exists($p . 'items')) {
                    $it = $this->db->select('rate')->where('id', $cid)->get($p . 'items')->row();
                    $unitCost = $it ? (float) $it->rate : 0.0;
                }
            }
            $estValue = round($estValue + ($qty * $unitCost), 2);
            $cleanLines[] = [
                'commodity_id'  => $cid,
                'unit_cost'     => number_format(max(0.0, $unitCost), 4, '.', ''),
                'qty_requested' => number_format($qty, 4, '.', ''),
                'qty_approved'  => number_format($qty, 4, '.', ''),
            ];
        }

        if (empty($cleanLines)) {
            throw new \InvalidArgumentException('At least one positive transfer item is required.');
        }

        $waybillNo = 'WB-' . $fromBr->branch_code . '-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert($p . 'q4i_rest_transfers', [
            'waybill_no'     => substr($waybillNo, 0, 40),
            'from_branch_id' => $fromId,
            'to_branch_id'   => $toId,
            'status'         => 'requested',
            'transfer_value' => number_format($estValue, 2, '.', ''),
            'requested_by'   => $staffId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $xferId = (int) $this->db->insert_id();

        foreach ($cleanLines as $cl) {
            $cl['transfer_id'] = $xferId;
            $this->db->insert($p . 'q4i_rest_xfer_items', $cl);
        }

        return $this->getTransfer($xferId);
    }

    public function approveTransfer($transferId, $approverId = 0, array $approvedQtys = [])
    {
        $xfer = $this->getTransfer($transferId);
        if (!$xfer) {
            throw new \InvalidArgumentException('Waybill transfer not found.');
        }
        if ($xfer->status !== 'requested') {
            throw new \RuntimeException("Waybill {$xfer->waybill_no} cannot be approved from '{$xfer->status}'.");
        }
        if ($approverId <= 0 && function_exists('get_staff_user_id')) {
            $approverId = (int) get_staff_user_id();
        }

        $p     = db_prefix();
        $value = 0.0;
        foreach ($xfer->items as $item) {
            $qtyApp = isset($approvedQtys[$item->id]) ? max(0.0, round((float) $approvedQtys[$item->id], 4)) : (float) $item->qty_approved;
            $this->db->where('id', (int) $item->id)->update($p . 'q4i_rest_xfer_items', [
                'qty_approved' => number_format($qtyApp, 4, '.', ''),
            ]);
            $value = round($value + ($qtyApp * (float) $item->unit_cost), 2);
        }

        $this->db->where('id', (int) $xfer->id)->update($p . 'q4i_rest_transfers', [
            'status'         => 'approved',
            'approved_by'    => $approverId,
            'transfer_value' => number_format($value, 2, '.', ''),
        ]);

        return $this->getTransfer($xfer->id);
    }

    /**
     * Dispatch / Issue Waybill goods out of Source Branch Warehouse -> In Transit.
     *
     * @param int $transferId
     * @param int $issuerId
     * @return object
     */
    public function issueTransfer($transferId, $issuerId = 0)
    {
        $xfer = $this->getTransfer($transferId);
        if (!$xfer) {
            throw new \InvalidArgumentException('Waybill transfer not found.');
        }
        if ($xfer->status !== 'approved') {
            throw new \RuntimeException("Waybill {$xfer->waybill_no} must be approved before dispatch.");
        }
        if ($issuerId <= 0 && function_exists('get_staff_user_id')) {
            $issuerId = (int) get_staff_user_id();
        }

        $fromBr = $this->branchFin->getBranch((int) $xfer->from_branch_id);
        $p      = db_prefix();

        $this->db->trans_begin();
        try {
            $issuedVal = 0.0;
            foreach ($xfer->items as $item) {
                $qtyIssue = (float) $item->qty_approved > 0 ? (float) $item->qty_approved : (float) $item->qty_requested;
                if ($qtyIssue <= 0) {
                    continue;
                }
                if ($fromBr && (int) $fromBr->warehouse_id > 0) {
                    $this->procure->adjustWarehouseStock((int) $item->commodity_id, (int) $fromBr->warehouse_id, -$qtyIssue, "Waybill Out {$xfer->waybill_no}", 2);
                }
                $this->db->where('id', (int) $item->id)->update($p . 'q4i_rest_xfer_items', [
                    'qty_issued' => number_format($qtyIssue, 4, '.', ''),
                ]);
                $issuedVal = round($issuedVal + ($qtyIssue * (float) $item->unit_cost), 2);
            }

            $this->db->where('id', (int) $xfer->id)->update($p . 'q4i_rest_transfers', [
                'status'         => 'in_transit',
                'transfer_value' => number_format($issuedVal, 2, '.', ''),
                'issued_by'      => $issuerId,
                'issued_at'      => date('Y-m-d H:i:s'),
            ]);
            $this->db->trans_commit();
        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }

        return $this->getTransfer($xfer->id);
    }

    /**
     * Receiving Branch Storekeeper confirms physical count -> credits Destination Warehouse,
     * logs any transit shrinkage/shortage, and posts Cost-Center Inventory Reclassification GL Journal.
     *
     * @param int   $transferId
     * @param array $receivedByItemId Map [xfer_item_id => qty_received] (empty = received in full)
     * @param int   $receiverId
     * @return object
     */
    public function receiveTransfer($transferId, array $receivedByItemId = [], $receiverId = 0)
    {
        $xfer = $this->getTransfer($transferId);
        if (!$xfer) {
            throw new \InvalidArgumentException('Waybill transfer not found.');
        }
        if ($xfer->status !== 'in_transit') {
            throw new \RuntimeException("Waybill {$xfer->waybill_no} is not in transit.");
        }
        if ($receiverId <= 0 && function_exists('get_staff_user_id')) {
            $receiverId = (int) get_staff_user_id();
        }

        $fromBr = $this->branchFin->getBranch((int) $xfer->from_branch_id);
        $toBr   = $this->branchFin->getBranch((int) $xfer->to_branch_id);
        $p      = db_prefix();

        $this->db->trans_begin();
        try {
            $totalIssuedVal   = 0.0;
            $totalReceivedVal = 0.0;
            $totalLossVal     = 0.0;
            $hasDiscrepancy   = false;

            foreach ($xfer->items as $item) {
                $issued = (float) $item->qty_issued;
                $recQty = isset($receivedByItemId[$item->id]) ? max(0.0, round((float) $receivedByItemId[$item->id], 4)) : $issued;
                $loss   = max(0.0, round($issued - $recQty, 4));
                if ($loss > 0.0001) {
                    $hasDiscrepancy = true;
                }

                if ($toBr && (int) $toBr->warehouse_id > 0 && $recQty > 0) {
                    $this->procure->adjustWarehouseStock((int) $item->commodity_id, (int) $toBr->warehouse_id, $recQty, "Waybill In {$xfer->waybill_no}", 1);
                }

                $this->db->where('id', (int) $item->id)->update($p . 'q4i_rest_xfer_items', [
                    'qty_received'     => number_format($recQty, 4, '.', ''),
                    'transit_loss_qty' => number_format($loss, 4, '.', ''),
                ]);

                $uc               = (float) $item->unit_cost;
                $totalIssuedVal   = round($totalIssuedVal + ($issued * $uc), 2);
                $totalReceivedVal = round($totalReceivedVal + ($recQty * $uc), 2);
                $totalLossVal     = round($totalLossVal + ($loss * $uc), 2);
            }

            $journalId = 0;
            if ($totalIssuedVal > 0 && $fromBr && $toBr) {
                $journalId = $this->postTransferGlJournal($xfer, $fromBr, $toBr, $totalIssuedVal, $totalReceivedVal, $totalLossVal, $receiverId);
            }

            $this->db->where('id', (int) $xfer->id)->update($p . 'q4i_rest_transfers', [
                'status'        => $hasDiscrepancy ? 'disputed' : 'received',
                'gl_journal_id' => $journalId,
                'received_by'   => $receiverId,
                'received_at'   => date('Y-m-d H:i:s'),
            ]);
            $this->db->trans_commit();
        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }

        return $this->getTransfer($xfer->id);
    }

    /**
     * 1-Click Internal Issue from Branch Main Store Lockup -> Branch Kitchen WIP Store.
     *
     * @param int   $branchId
     * @param int   $commodityId
     * @param float $qty
     * @param int   $staffId
     * @return bool
     */
    public function issueToKitchenWip($branchId, $commodityId, $qty, $staffId = 0)
    {
        $branch = $this->branchFin->getBranch($branchId);
        $qty    = round((float) $qty, 4);
        if (!$branch || $commodityId <= 0 || $qty <= 0) {
            throw new \InvalidArgumentException('Valid branch, commodity, and quantity are required.');
        }
        if ((int) $branch->warehouse_id <= 0 || (int) $branch->wip_warehouse_id <= 0) {
            throw new \RuntimeException("Branch {$branch->name} requires both Main Store and Kitchen WIP Store configured.");
        }

        $this->db->trans_begin();
        try {
            $this->procure->adjustWarehouseStock((int) $commodityId, (int) $branch->warehouse_id, -$qty, 'Issued to Kitchen WIP', 2);
            $this->procure->adjustWarehouseStock((int) $commodityId, (int) $branch->wip_warehouse_id, $qty, 'Received from Branch Main Store', 1);
            $this->db->trans_commit();
        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
        return true;
    }

    public function getTransfer($transferId)
    {
        $p = db_prefix();
        $this->db->select('t.*, bf.name AS from_branch_name, bf.branch_code AS from_code, bt.name AS to_branch_name, bt.branch_code AS to_code');
        $this->db->from($p . 'q4i_rest_transfers AS t');
        $this->db->join($p . 'q4i_rest_branches AS bf', 'bf.id = t.from_branch_id', 'left');
        $this->db->join($p . 'q4i_rest_branches AS bt', 'bt.id = t.to_branch_id', 'left');
        $this->db->where('t.id', (int) $transferId);
        $row = $this->db->get()->row();

        if ($row) {
            $hasItems = $this->db->table_exists($p . 'items');
            $xiCols   = 'xi.*' . ($hasItems ? ', i.description AS item_name, i.commodity_code' : '');
            $this->db->select($xiCols);
            $this->db->from($p . 'q4i_rest_xfer_items AS xi');
            if ($hasItems) {
                $this->db->join($p . 'items AS i', 'i.id = xi.commodity_id', 'left');
            }
            $this->db->where('xi.transfer_id', (int) $row->id);
            $row->items = $this->db->get()->result();
        }
        return $row;
    }

    public function getTransfers($limit = 50)
    {
        $p = db_prefix();
        $this->db->select('t.*, bf.name AS from_branch_name, bf.branch_code AS from_code, bt.name AS to_branch_name, bt.branch_code AS to_code');
        $this->db->from($p . 'q4i_rest_transfers AS t');
        $this->db->join($p . 'q4i_rest_branches AS bf', 'bf.id = t.from_branch_id', 'left');
        $this->db->join($p . 'q4i_rest_branches AS bt', 'bt.id = t.to_branch_id', 'left');
        return $this->db->order_by('t.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    protected function postTransferGlJournal($xfer, $fromBr, $toBr, $issuedVal, $receivedVal, $lossVal, $staffId)
    {
        $accId      = (int) ($toBr->acc_client_id ?: ($fromBr->acc_client_id ?: $this->branchFin->ensureHospitalityLedgerClient()));
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        $p          = db_prefix();
        if ($accId <= 0 || !file_exists($ledgerFile) || !$this->db->table_exists($p . 'q4i_acc_journals')) {
            return 0;
        }
        require_once $ledgerFile;

        $invAcct  = $this->branchFin->getAccountIdByCode($accId, '1200');
        $lossAcct = $this->branchFin->getAccountIdByCode($accId, '5010') ?: $this->branchFin->getAccountIdByCode($accId, '5000');
        if (!$invAcct) {
            return 0;
        }

        // Balance guaranteed even under rounding edge cases
        $creditIssued = round($receivedVal + $lossVal, 2);
        if ($creditIssued <= 0) {
            return 0;
        }

        $lines = [];
        if ($receivedVal > 0) {
            $lines[] = [
                'account_id'       => $invAcct,
                'cost_center_code' => $toBr->branch_code,
                'debit'            => $receivedVal,
                'credit'           => 0,
                'memo'             => "Waybill Stock Received ({$xfer->waybill_no})",
            ];
        }
        if ($lossVal > 0 && $lossAcct) {
            $lines[] = [
                'account_id'       => $lossAcct,
                'cost_center_code' => $toBr->branch_code,
                'debit'            => $lossVal,
                'credit'           => 0,
                'memo'             => "Inter-Branch Transit Loss / Shrinkage ({$xfer->waybill_no})",
            ];
        } elseif ($lossVal > 0 && !$lossAcct) {
            $creditIssued = $receivedVal;
        }

        $lines[] = [
            'account_id'       => $invAcct,
            'cost_center_code' => $fromBr->branch_code,
            'debit'            => 0,
            'credit'           => $creditIssued,
            'memo'             => "Waybill Issued to {$toBr->branch_code} ({$xfer->waybill_no})",
        ];

        if (count($lines) < 2) {
            return 0;
        }

        $ledger  = new LedgerService($this->db);
        $journal = $ledger->createJournal($accId, [
            'entry_date'       => date('Y-m-d'),
            'narration'        => "Inter-Branch Transfer {$xfer->waybill_no} ({$fromBr->branch_code} -> {$toBr->branch_code})",
            'reference'        => $xfer->waybill_no,
            'cost_center_code' => $toBr->branch_code,
            'source_type'      => 'inter_branch_transfer',
            'source_id'        => (int) $xfer->id,
            'post_immediately' => true,
        ], $lines, $staffId);

        return (int) ($journal->id ?? 0);
    }
}
