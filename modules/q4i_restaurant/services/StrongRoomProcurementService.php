<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/BranchFinanceService.php';

/**
 * Central Strong Room Hub, Multi-UOM Bulk-to-Grams Engine, Blind-Count Receiving,
 * Vendor Price Variance Guard, Kitchen Butcher Yield/Shrinkage & FEFO Expiry Alerts.
 */
class StrongRoomProcurementService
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

    /* =========================================================================
     * MULTI-UOM CONVERSIONS (BULK BUYING -> COUNTING -> RECIPE GRAMS/ML)
     * ====================================================================== */

    public function saveUnitMapping($commodityId, array $data)
    {
        $commodityId = (int) $commodityId;
        if ($commodityId <= 0) {
            throw new \InvalidArgumentException('Valid warehouse commodity ID is required.');
        }

        $p      = db_prefix();
        $tbl    = $p . 'q4i_rest_units';
        $payload = [
            'commodity_id'           => $commodityId,
            'buying_unit_name'       => substr(trim((string) ($data['buying_unit_name'] ?? '50kg Bag')), 0, 40) ?: '50kg Bag',
            'counting_unit_name'     => substr(trim((string) ($data['counting_unit_name'] ?? 'Bag')), 0, 40) ?: 'Bag',
            'recipe_unit_name'       => substr(trim((string) ($data['recipe_unit_name'] ?? 'Grams')), 0, 40) ?: 'Grams',
            'buy_to_recipe_factor'   => number_format(max(0.0001, (float) ($data['buy_to_recipe_factor'] ?? 50000)), 4, '.', ''),
            'count_to_recipe_factor' => number_format(max(0.0001, (float) ($data['count_to_recipe_factor'] ?? ($data['buy_to_recipe_factor'] ?? 50000))), 4, '.', ''),
            'agreed_vendor_price'    => number_format(max(0.0, (float) ($data['agreed_vendor_price'] ?? 0)), 2, '.', ''),
        ];

        $existing = $this->db->where('commodity_id', $commodityId)->get($tbl)->row();
        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update($tbl, $payload);
        } else {
            $this->db->insert($tbl, $payload);
        }
        return $this->getUnitMapping($commodityId);
    }

    public function getUnitMapping($commodityId)
    {
        return $this->db->where('commodity_id', (int) $commodityId)
            ->get(db_prefix() . 'q4i_rest_units')
            ->row();
    }

    public function getAllUnitMappings()
    {
        $p        = db_prefix();
        $hasItems = $this->db->table_exists($p . 'items');
        $this->db->select($hasItems ? 'u.*, i.description AS item_name, i.commodity_code' : 'u.*');
        $this->db->from($p . 'q4i_rest_units AS u');
        if ($hasItems) {
            $this->db->join($p . 'items AS i', 'i.id = u.commodity_id', 'left');
        }
        return $this->db->order_by('u.id', 'DESC')->get()->result();
    }

    /**
     * Convert a portion recipe quantity (e.g. 250 Grams) into Bulk Stock units (e.g. 0.005000 Bags)
     * without decimal(16,4) truncation issues.
     *
     * @param int   $commodityId
     * @param float $recipeQty
     * @return float
     */
    public function convertRecipeToStockUnits($commodityId, $recipeQty)
    {
        $qty = max(0.0, (float) $recipeQty);
        if ($qty <= 0) {
            return 0.0;
        }
        $uom = $this->getUnitMapping($commodityId);
        if ($uom && (float) $uom->buy_to_recipe_factor > 0) {
            return round($qty / (float) $uom->buy_to_recipe_factor, 6);
        }
        return round($qty, 4);
    }

    /**
     * Compute true landed recipe COGS for a menu dish based on its linked ingredients
     * and bulk agreed/unit prices. Optionally updates q4i_rest_menu_items.cost_price.
     *
     * @param int  $menuItemId
     * @param bool $syncToMenuItem
     * @return float
     */
    public function computeDishRecipeCost($menuItemId, $syncToMenuItem = true)
    {
        $p       = db_prefix();
        $recipes = $this->db->where('menu_item_id', (int) $menuItemId)->get($p . 'q4i_rest_recipes')->result();
        $total   = 0.0;

        foreach ($recipes as $rec) {
            $uom       = $this->getUnitMapping((int) $rec->warehouse_item_id);
            $unitPrice = $uom ? (float) $uom->agreed_vendor_price : 0.0;
            if ($unitPrice <= 0 && $this->db->table_exists($p . 'items')) {
                $it = $this->db->select('rate')->where('id', (int) $rec->warehouse_item_id)->get($p . 'items')->row();
                $unitPrice = $it ? (float) $it->rate : 0.0;
            }
            $stockNeeded = $this->convertRecipeToStockUnits((int) $rec->warehouse_item_id, (float) $rec->qty_per_portion);
            $total = round($total + ($stockNeeded * $unitPrice), 4);
        }

        $roundedCost = round($total, 2);
        if ($syncToMenuItem && $this->db->table_exists($p . 'q4i_rest_menu_items')) {
            $this->db->where('id', (int) $menuItemId)->update($p . 'q4i_rest_menu_items', [
                'cost_price' => number_format($roundedCost, 2, '.', ''),
            ]);
        }
        return $roundedCost;
    }

    /* =========================================================================
     * CENTRAL STRONG ROOM PROCUREMENT & BLIND-COUNT RECEIVING
     * ====================================================================== */

    public function getDefaultStrongRoomId()
    {
        $row = $this->db->where('is_hub_strong_room', 1)
            ->where('is_active', 1)
            ->order_by('id', 'ASC')
            ->get(db_prefix() . 'q4i_rest_branches')
            ->row();
        if ($row) {
            return (int) $row->id;
        }
        $any = $this->db->where('is_active', 1)->order_by('id', 'ASC')->get(db_prefix() . 'q4i_rest_branches')->row();
        return $any ? (int) $any->id : 0;
    }

    /**
     * Request bulk purchase into Central Strong Room Hub (or branch).
     *
     * @param int   $branchId 0 -> auto Strong Room Hub
     * @param array $data
     * @param int   $staffId
     * @return object
     */
    public function createProcurementOrder($branchId, array $data, $staffId = 0)
    {
        $branchId    = $branchId > 0 ? (int) $branchId : $this->getDefaultStrongRoomId();
        $branch      = $this->branchFin->getBranch($branchId);
        $commodityId = (int) ($data['commodity_id'] ?? 0);
        $orderedQty  = round((float) ($data['ordered_qty'] ?? 0), 4);
        $unitCost    = max(0.0, round((float) ($data['unit_cost'] ?? 0), 2));
        $urgency     = ($data['urgency'] ?? 'normal') === 'urgent' ? 'urgent' : 'normal';

        if (!$branch || $commodityId <= 0 || $orderedQty <= 0) {
            throw new \InvalidArgumentException('Valid receiving hub/branch, commodity, and ordered quantity are required.');
        }

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        $uom    = $this->getUnitMapping($commodityId);
        $agreed = $uom ? (float) $uom->agreed_vendor_price : 0.0;
        $purpose = trim((string) ($data['purpose'] ?? ''));

        $priceWarning = null;
        if ($agreed > 0 && $unitCost > ($agreed * 1.05)) {
            $pct = round((($unitCost - $agreed) / $agreed) * 100, 1);
            $priceWarning = "PRICE VARIANCE ALERT: Quoted NGN " . number_format($unitCost, 2) . " is {$pct}% above agreed vendor contract (NGN " . number_format($agreed, 2) . ").";
            $purpose = ($purpose !== '' ? $purpose . ' | ' : '') . $priceWarning;
        }

        $code = 'PO-' . $branch->branch_code . '-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $this->db->insert(db_prefix() . 'q4i_rest_procure', [
            'batch_code'   => substr($code, 0, 40),
            'branch_id'    => $branchId,
            'commodity_id' => $commodityId,
            'vendor_name'  => substr(trim((string) ($data['vendor_name'] ?? '')), 0, 160) ?: null,
            'step_stage'   => 'requested',
            'urgency'      => $urgency,
            'purpose'      => $purpose !== '' ? substr($purpose, 0, 255) : null,
            'ordered_qty'  => number_format($orderedQty, 4, '.', ''),
            'unit_cost'    => number_format($unitCost, 2, '.', ''),
            'requested_by' => $staffId,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $batch = $this->getProcurement((int) $this->db->insert_id());
        if ($batch) {
            $batch->price_alert = $priceWarning;
        }
        return $batch;
    }

    public function approveProcurement($procId, $approverId = 0)
    {
        $proc = $this->getProcurement($procId);
        if (!$proc) {
            throw new \InvalidArgumentException('Procurement batch not found.');
        }
        if ($proc->step_stage !== 'requested') {
            throw new \RuntimeException("Batch {$proc->batch_code} cannot be approved from stage '{$proc->step_stage}'.");
        }
        if ($approverId <= 0 && function_exists('get_staff_user_id')) {
            $approverId = (int) get_staff_user_id();
        }
        $this->db->where('id', (int) $proc->id)->update(db_prefix() . 'q4i_rest_procure', [
            'step_stage'  => 'approved',
            'approved_by' => $approverId,
        ]);
        return $this->getProcurement($proc->id);
    }

    /**
     * Blind-Count Receiving into Strong Room Warehouse:
     * Storekeeper enters exact physical count; stock increments by blind count (not PO qty),
     * flags short delivery / vendor price creep, and posts Inventory Asset DR / AP CR to GL.
     *
     * @param int         $procId
     * @param float       $blindCountedQty
     * @param string|null $expiryDate Y-m-d
     * @param int         $staffId
     * @return object
     */
    public function receiveBlindCount($procId, $blindCountedQty, $expiryDate = null, $staffId = 0)
    {
        $proc = $this->getProcurement($procId);
        if (!$proc) {
            throw new \InvalidArgumentException('Procurement batch not found.');
        }
        if (!in_array($proc->step_stage, ['approved', 'requested'], true)) {
            throw new \RuntimeException("Batch {$proc->batch_code} has already been received.");
        }
        $counted = round((float) $blindCountedQty, 4);
        if ($counted < 0) {
            throw new \InvalidArgumentException('Blind counted quantity cannot be negative.');
        }

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }
        $branch = $this->branchFin->getBranch((int) $proc->branch_id);
        $exp    = ($expiryDate && strtotime($expiryDate) !== false) ? substr($expiryDate, 0, 10) : null;

        $this->db->trans_begin();
        try {
            $this->db->where('id', (int) $proc->id)->update(db_prefix() . 'q4i_rest_procure', [
                'step_stage'         => 'received_blind',
                'blind_received_qty' => number_format($counted, 4, '.', ''),
                'expiry_date'        => $exp,
            ]);

            if ($branch && (int) $branch->warehouse_id > 0 && $counted > 0) {
                $this->adjustWarehouseStock((int) $proc->commodity_id, (int) $branch->warehouse_id, $counted, "Blind Receive {$proc->batch_code}", 1);
            }

            $totalVal = round($counted * (float) $proc->unit_cost, 2);
            if ($totalVal > 0 && $branch) {
                $this->postProcurementGrnJournal($branch, $proc, $totalVal, $staffId);
            }

            $this->db->trans_commit();
        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }

        $updated = $this->getProcurement($proc->id);
        if ($updated) {
            $updated->count_variance = round($counted - (float) $proc->ordered_qty, 4);
        }
        return $updated;
    }

    /**
     * Record Butcher/Kitchen Yield & Trimming Shrinkage on raw batch (e.g. 50kg carcass -> 34kg edible = 68% yield).
     *
     * @param int   $procId
     * @param float $rawWeightKg
     * @param float $usableYieldKg
     * @return object
     */
    public function recordKitchenYield($procId, $rawWeightKg, $usableYieldKg)
    {
        $proc = $this->getProcurement($procId);
        if (!$proc) {
            throw new \InvalidArgumentException('Procurement batch not found.');
        }
        $raw    = round((float) $rawWeightKg, 4);
        $usable = round((float) $usableYieldKg, 4);
        if ($raw <= 0 || $usable < 0 || $usable > $raw) {
            throw new \InvalidArgumentException('Usable yield weight must be between 0 and raw weight.');
        }

        $waste    = round($raw - $usable, 4);
        $yieldPct = round(($usable / $raw) * 100, 2);

        $this->db->where('id', (int) $proc->id)->update(db_prefix() . 'q4i_rest_procure', [
            'raw_weight_kg'   => number_format($raw, 4, '.', ''),
            'usable_yield_kg' => number_format($usable, 4, '.', ''),
            'waste_loss_kg'   => number_format($waste, 4, '.', ''),
            'yield_pct'       => number_format($yieldPct, 2, '.', ''),
            'step_stage'      => 'yield_processed',
        ]);

        $res = $this->getProcurement($proc->id);
        if ($res) {
            $batchTotalVal = round(((float) $proc->blind_received_qty ?: (float) $proc->ordered_qty) * (float) $proc->unit_cost, 2);
            $res->effective_usable_unit_cost = ($usable > 0 && $batchTotalVal > 0) ? round($batchTotalVal / $usable, 2) : 0.0;
            $res->high_shrinkage_alert       = ($yieldPct < 65.0);
        }
        return $res;
    }

    public function getProcurement($procId)
    {
        $p    = db_prefix();
        $cols = 'pr.*, b.name AS branch_name, b.branch_code';
        $hasItems = $this->db->table_exists($p . 'items');
        if ($hasItems) {
            $cols .= ', i.description AS item_name, i.commodity_code';
        }
        $this->db->select($cols);
        $this->db->from($p . 'q4i_rest_procure AS pr');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = pr.branch_id', 'left');
        if ($hasItems) {
            $this->db->join($p . 'items AS i', 'i.id = pr.commodity_id', 'left');
        }
        $this->db->where('pr.id', (int) $procId);
        return $this->db->get()->row();
    }

    public function getProcurements($branchId = 0, $limit = 60)
    {
        $p    = db_prefix();
        $cols = 'pr.*, b.name AS branch_name, b.branch_code';
        $hasItems = $this->db->table_exists($p . 'items');
        if ($hasItems) {
            $cols .= ', i.description AS item_name';
        }
        $this->db->select($cols);
        $this->db->from($p . 'q4i_rest_procure AS pr');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = pr.branch_id', 'left');
        if ($hasItems) {
            $this->db->join($p . 'items AS i', 'i.id = pr.commodity_id', 'left');
        }
        if ($branchId > 0) {
            $this->db->where('pr.branch_id', (int) $branchId);
        }
        return $this->db->order_by('pr.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    /**
     * FIFO / FEFO Perishable Expiry Alert list.
     *
     * @param int $withinDays
     * @return array
     */
    public function getExpiringBatches($withinDays = 7)
    {
        $p        = db_prefix();
        $cutoff   = date('Y-m-d', strtotime('+' . max(1, (int) $withinDays) . ' days'));
        $cols     = 'pr.*, b.name AS branch_name';
        $hasItems = $this->db->table_exists($p . 'items');
        if ($hasItems) {
            $cols .= ', i.description AS item_name';
        }
        $this->db->select($cols);
        $this->db->from($p . 'q4i_rest_procure AS pr');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = pr.branch_id', 'left');
        if ($hasItems) {
            $this->db->join($p . 'items AS i', 'i.id = pr.commodity_id', 'left');
        }
        $this->db->where('pr.expiry_date IS NOT NULL', null);
        $this->db->where('pr.expiry_date <=', $cutoff);
        $this->db->where_in('pr.step_stage', ['received_blind', 'yield_processed', 'stocked']);
        return $this->db->order_by('pr.expiry_date', 'ASC')->get()->result();
    }

    public function adjustWarehouseStock($commodityId, $warehouseId, $deltaQty, $note = '', $txType = 1)
    {
        $p      = db_prefix();
        $invTbl = $p . 'inventory_manage';
        if (!$this->db->table_exists($invTbl) || $commodityId <= 0 || $warehouseId <= 0) {
            return;
        }

        $row = $this->db->where('commodity_id', (int) $commodityId)
            ->where('warehouse_id', (int) $warehouseId)
            ->get($invTbl)
            ->row();

        $cur = $row ? (float) $row->inventory_number : 0.0;
        $new = round($cur + (float) $deltaQty, 4);
        if ($new < 0) {
            throw new \RuntimeException(
                sprintf('Insufficient stock in warehouse #%d for item #%d (available: %.4f, required: %.4f).', $warehouseId, $commodityId, $cur, abs($deltaQty))
            );
        }

        if ($row) {
            $this->db->where('id', (int) $row->id)->update($invTbl, ['inventory_number' => (string) $new]);
        } else {
            $this->db->insert($invTbl, [
                'warehouse_id'     => (int) $warehouseId,
                'commodity_id'     => (int) $commodityId,
                'inventory_number' => (string) $new,
            ]);
        }

        if ($this->db->table_exists($p . 'goods_transaction_detail')) {
            $this->db->insert($p . 'goods_transaction_detail', [
                'goods_receipt_id' => 0,
                'goods_id'         => (int) $commodityId,
                'quantity'         => (string) abs($deltaQty),
                'date_add'         => date('Y-m-d H:i:s'),
                'commodity_id'     => (int) $commodityId,
                'warehouse_id'     => (int) $warehouseId,
                'note'             => $note,
                'status'           => (int) $txType,
            ]);
        }
    }

    protected function postProcurementGrnJournal($branch, $proc, $totalVal, $staffId)
    {
        $accId      = (int) ($branch->acc_client_id ?: $this->branchFin->ensureHospitalityLedgerClient());
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        $p          = db_prefix();
        if ($accId <= 0 || !file_exists($ledgerFile) || !$this->db->table_exists($p . 'q4i_acc_journals')) {
            return 0;
        }
        require_once $ledgerFile;

        $invAcct = $this->branchFin->getAccountIdByCode($accId, '1200');
        $apAcct  = $this->branchFin->getAccountIdByCode($accId, '2010');
        if (!$invAcct || !$apAcct) {
            return 0;
        }

        $ledger  = new LedgerService($this->db);
        $journal = $ledger->createJournal($accId, [
            'entry_date'       => date('Y-m-d'),
            'narration'        => "Blind Goods Receipt ({$proc->batch_code} - {$branch->branch_code})",
            'reference'        => $proc->batch_code,
            'cost_center_code' => $branch->branch_code,
            'source_type'      => 'procurement_grn',
            'source_id'        => (int) $proc->id,
            'post_immediately' => true,
        ], [
            ['account_id' => $invAcct, 'debit' => $totalVal, 'credit' => 0, 'memo' => "Stock Received: {$proc->batch_code}"],
            ['account_id' => $apAcct, 'debit' => 0, 'credit' => $totalVal, 'memo' => "Supplier GRN Accrual: " . ($proc->vendor_name ?: 'Vendor')],
        ], $staffId);

        return (int) ($journal->id ?? 0);
    }
}
