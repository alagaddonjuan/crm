<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Multi-Branch Finance, Unlimited Cost-Center Management, One-Click Night Audit ("Cash-Up"),
 * Assetcentral Fixed-Asset Monthly Depreciation, and 6:00 AM MD Morning Brief Service.
 */
class BranchFinanceService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    public function __construct($CI = null)
    {
        $this->CI = $CI ?: get_instance();
        $this->db = $this->CI->db;
        if (!function_exists('q4i_restaurant_ensure_schema')) {
            require_once dirname(__DIR__) . '/helpers/q4i_restaurant_helper.php';
        }
        q4i_restaurant_ensure_schema($this->CI);
    }

    /* =========================================================================
     * UNLIMITED BRANCHES & COST CENTERS
     * ====================================================================== */

    /**
     * List all branches dynamically (never hardcoded to any fixed count).
     *
     * @param bool $activeOnly
     * @param bool $includeHub
     * @return array
     */
    public function getBranches($activeOnly = false, $includeHub = true)
    {
        $p = db_prefix();
        $this->db->select('b.*, COALESCE(w.float_limit, 0) AS float_limit, COALESCE(w.current_balance, 0) AS imprest_balance, COALESCE(w.low_threshold, 0) AS low_threshold');
        $this->db->from($p . 'q4i_rest_branches AS b');
        $this->db->join($p . 'q4i_rest_petty_wlt AS w', 'w.branch_id = b.id', 'left');
        if ($activeOnly) {
            $this->db->where('b.is_active', 1);
        }
        if (!$includeHub) {
            $this->db->where('b.is_hub_strong_room', 0);
        }
        $this->db->order_by('b.is_hub_strong_room', 'DESC')->order_by('b.id', 'ASC');
        return $this->db->get()->result();
    }

    public function getBranch($branchId)
    {
        $p = db_prefix();
        $this->db->select('b.*, COALESCE(w.float_limit, 0) AS float_limit, COALESCE(w.current_balance, 0) AS imprest_balance, COALESCE(w.low_threshold, 0) AS low_threshold');
        $this->db->from($p . 'q4i_rest_branches AS b');
        $this->db->join($p . 'q4i_rest_petty_wlt AS w', 'w.branch_id = b.id', 'left');
        $this->db->where('b.id', (int) $branchId);
        return $this->db->get()->row();
    }

    /**
     * Create or update a branch / cost center dynamically, auto-provisioning its
     * imprest petty cash wallet, shared GL hospitality client entity, and optional Perfex warehouses.
     *
     * @param array $data
     * @return object
     */
    public function saveBranch(array $data)
    {
        $id   = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Branch name is required.');
        }

        $rawCode = trim((string) ($data['branch_code'] ?? $name));
        $code    = strtoupper(preg_replace('/[^A-Z0-9]+/', '_', strtoupper($rawCode)));
        $code    = trim($code, '_');
        $code    = substr($code !== '' ? $code : 'BR_' . time(), 0, 30);

        $p          = db_prefix();
        $branchTbl  = $p . 'q4i_rest_branches';
        $dupQuery   = $this->db->where('branch_code', $code);
        if ($id > 0) {
            $dupQuery->where('id !=', $id);
        }
        if ($dupQuery->get($branchTbl)->row()) {
            $code = substr($code, 0, 24) . '_' . mt_rand(10, 99);
        }

        $accClientId = (int) ($data['acc_client_id'] ?? 0);
        if ($accClientId <= 0) {
            $accClientId = $this->ensureHospitalityLedgerClient();
        }

        $warehouseId    = (int) ($data['warehouse_id'] ?? 0);
        $wipWarehouseId = (int) ($data['wip_warehouse_id'] ?? 0);
        if ($warehouseId <= 0 && $this->db->table_exists($p . 'warehouse')) {
            $warehouseId = $this->provisionPerfexWarehouse($code . '_MAIN', $name . ' Main Store');
        }
        if ($wipWarehouseId <= 0 && empty($data['is_hub_strong_room']) && $this->db->table_exists($p . 'warehouse')) {
            $wipWarehouseId = $this->provisionPerfexWarehouse($code . '_WIP', $name . ' Kitchen WIP');
        }

        $payload = [
            'branch_code'         => $code,
            'name'                => $name,
            'is_hub_strong_room'  => !empty($data['is_hub_strong_room']) ? 1 : 0,
            'warehouse_id'        => $warehouseId,
            'wip_warehouse_id'    => $wipWarehouseId,
            'acc_client_id'       => $accClientId,
            'address'             => trim((string) ($data['address'] ?? '')) ?: null,
            'allowed_wifi_ips'    => trim((string) ($data['allowed_wifi_ips'] ?? '')) ?: null,
            'latitude'            => isset($data['latitude']) && $data['latitude'] !== '' ? round((float) $data['latitude'], 8) : null,
            'longitude'           => isset($data['longitude']) && $data['longitude'] !== '' ? round((float) $data['longitude'], 8) : null,
            'geofence_meters'     => max(25, (int) ($data['geofence_meters'] ?? 150)),
            'consumption_tax_pct' => max(0.0, round((float) ($data['consumption_tax_pct'] ?? 0.0), 2)),
            'is_active'           => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];

        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            $this->db->where('id', $id)->update($branchTbl, $payload);
        } else {
            $payload['created_at'] = $now;
            $this->db->insert($branchTbl, $payload);
            $id = (int) $this->db->insert_id();
        }

        // Ensure Imprest Petty Cash Wallet exists for the branch
        $floatLimit = isset($data['float_limit']) ? max(0.0, round((float) $data['float_limit'], 2)) : 200000.00;
        $wltTbl     = $p . 'q4i_rest_petty_wlt';
        $wallet     = $this->db->where('branch_id', $id)->get($wltTbl)->row();
        if (!$wallet) {
            $this->db->insert($wltTbl, [
                'branch_id'       => $id,
                'float_limit'     => $floatLimit,
                'current_balance' => $floatLimit,
                'low_threshold'   => round($floatLimit * 0.10, 2),
                'updated_at'      => $now,
            ]);
        } elseif (isset($data['float_limit'])) {
            $this->db->where('id', (int) $wallet->id)->update($wltTbl, [
                'float_limit'   => $floatLimit,
                'low_threshold' => round($floatLimit * 0.10, 2),
                'updated_at'    => $now,
            ]);
        }

        return $this->getBranch($id);
    }

    /**
     * Resolve or create the shared Hospitality Group Accounting Client + COA in q4i_accounting.
     *
     * @return int
     */
    public function ensureHospitalityLedgerClient()
    {
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        $p          = db_prefix();
        if (!file_exists($ledgerFile)
            || !$this->db->table_exists($p . 'q4i_acc_clients')
            || !$this->db->table_exists($p . 'q4i_acc_accounts')
            || !$this->db->table_exists($p . 'q4i_acc_audit_log')
            || !$this->db->table_exists($p . 'q4i_acc_journals')
            || !$this->db->table_exists($p . 'q4i_acc_jlines')
            || !$this->db->field_exists('entity_code', $p . 'q4i_acc_clients')) {
            return 0;
        }
        try {
            require_once $ledgerFile;

            $existing = $this->db->where('entity_code', 'REST_GROUP')->get($p . 'q4i_acc_clients')->row();
            if (!$existing) {
                $existing = $this->db->order_by('id', 'ASC')->get($p . 'q4i_acc_clients')->row();
            }
            $ledger = new LedgerService($this->db);

            if ($existing) {
                $accId = (int) $existing->id;
                $ledger->seedClientCoa($accId, 'hospitality_food');
                $ledger->saveAccount($accId, [
                    'code'         => '6060',
                    'name'         => 'Loan Interest & Finance Charges',
                    'account_type' => 'expense',
                    'sub_type'     => 'finance_cost',
                ]);
                return $accId;
            }

            $companyName = function_exists('get_option') ? (get_option('companyname') ?: 'Restaurant Group Operations') : 'Restaurant Group Operations';
            $this->db->insert($p . 'q4i_acc_clients', [
                'entity_code'          => 'REST_GROUP',
                'portal_token'         => bin2hex(random_bytes(16)),
                'clientid'             => 0,
                'entity_name'          => $companyName . ' (Hospitality)',
                'tax_office'           => 'NRS / State IRS',
                'turnover_tier'        => 'medium',
                'fiscal_year_end'      => '12-31',
                'monthly_retainer_fee' => 0.00,
                'created_at'           => date('Y-m-d H:i:s'),
            ]);
            $accId = (int) $this->db->insert_id();
            if ($accId > 0) {
                $ledger->seedClientCoa($accId, 'hospitality_food');
                $ledger->saveAccount($accId, [
                    'code'         => '6060',
                    'name'         => 'Loan Interest & Finance Charges',
                    'account_type' => 'expense',
                    'sub_type'     => 'finance_cost',
                ]);
            }
            return $accId;
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'q4i_restaurant ensureHospitalityLedgerClient: ' . $e->getMessage());
            }
            return 0;
        }
    }

    protected function provisionPerfexWarehouse($code, $name)
    {
        $tbl = db_prefix() . 'warehouse';
        if (!$this->db->table_exists($tbl)) {
            return 0;
        }
        $code = substr(strtoupper($code), 0, 50);
        $row  = $this->db->where('warehouse_code', $code)->get($tbl)->row();
        if ($row) {
            return (int) $row->warehouse_id;
        }
        $this->db->insert($tbl, [
            'warehouse_code' => $code,
            'warehouse_name' => substr($name, 0, 150),
            'display'        => 1,
            'order'          => 0,
        ]);
        return (int) $this->db->insert_id();
    }

    public function getAccountIdByCode($accClientId, $code)
    {
        $tbl = db_prefix() . 'q4i_acc_accounts';
        if ((int) $accClientId <= 0 || !$this->db->table_exists($tbl)) {
            return 0;
        }
        $row = $this->db->select('id')
            ->where('acc_client_id', (int) $accClientId)
            ->where('code', (string) $code)
            ->get($tbl)
            ->row();
        return $row ? (int) $row->id : 0;
    }

    /* =========================================================================
     * MULTI-BRANCH P&L & DIESEL / COST RATIO COMPARISON
     * ====================================================================== */

    /**
     * Compute operational + GL P&L for a specific branch cost center over a date range.
     *
     * @param int    $branchId
     * @param string $dateFrom Y-m-d
     * @param string $dateTo   Y-m-d
     * @return array
     */
    public function computeBranchPnl($branchId, $dateFrom = '', $dateTo = '')
    {
        $branch = $this->getBranch($branchId);
        if (!$branch) {
            throw new \InvalidArgumentException('Branch not found.');
        }

        $dateFrom = $dateFrom !== '' ? substr($dateFrom, 0, 10) : date('Y-m-01');
        $dateTo   = $dateTo !== '' ? substr($dateTo, 0, 10) : date('Y-m-d');
        $p        = db_prefix();

        $ordAgg = $this->db->select(
            'COUNT(id) AS order_count, COALESCE(SUM(subtotal - discount_amount), 0) AS net_sales, ' .
            'COALESCE(SUM(service_charge_amount), 0) AS service_charge, COALESCE(SUM(vat_amount), 0) AS vat_amount, ' .
            'COALESCE(SUM(consumption_tax_amt), 0) AS consumption_tax, COALESCE(SUM(total), 0) AS gross_billed, ' .
            'COALESCE(SUM(paid_amount), 0) AS collected_total',
            false
        )
            ->where('branch_id', (int) $branchId)
            ->where('status !=', 'cancelled')
            ->where('DATE(created_at) >=', $dateFrom)
            ->where('DATE(created_at) <=', $dateTo)
            ->get($p . 'q4i_rest_orders')
            ->row();

        $cogsRow = $this->db->select('COALESCE(SUM(oi.qty * COALESCE(m.cost_price, 0)), 0) AS est_cogs', false)
            ->from($p . 'q4i_rest_order_items AS oi')
            ->join($p . 'q4i_rest_orders AS o', 'o.id = oi.order_id', 'inner')
            ->join($p . 'q4i_rest_menu_items AS m', 'm.id = oi.menu_item_id', 'left')
            ->where('o.branch_id', (int) $branchId)
            ->where('o.status !=', 'cancelled')
            ->where('DATE(o.created_at) >=', $dateFrom)
            ->where('DATE(o.created_at) <=', $dateTo)
            ->get()
            ->row();

        $pettyRows = $this->db->select('category, COALESCE(SUM(actual_spent), 0) AS total_spent', false)
            ->where('branch_id', (int) $branchId)
            ->where('status', 'closed')
            ->where('DATE(created_at) >=', $dateFrom)
            ->where('DATE(created_at) <=', $dateTo)
            ->group_by('category')
            ->get($p . 'q4i_rest_petty_req')
            ->result();

        $pettyTotal  = 0.0;
        $dieselSpend = 0.0;
        $categories  = [];
        foreach ($pettyRows as $pr) {
            $amt = round((float) $pr->total_spent, 2);
            $cat = trim((string) $pr->category);
            $categories[$cat] = $amt;
            $pettyTotal = round($pettyTotal + $amt, 2);
            if (stripos($cat, 'diesel') !== false || stripos($cat, 'fuel') !== false || stripos($cat, 'gen') !== false) {
                $dieselSpend = round($dieselSpend + $amt, 2);
            }
        }

        $netSales    = round((float) ($ordAgg->net_sales ?? 0), 2);
        $estCogs     = round((float) ($cogsRow->est_cogs ?? 0), 2);
        $grossProfit = round($netSales - $estCogs, 2);
        $netProfit   = round($grossProfit - $pettyTotal, 2);
        $cogsPct     = $netSales > 0 ? round(($estCogs / $netSales) * 100, 2) : 0.0;
        $dieselPct   = $netSales > 0 ? round(($dieselSpend / $netSales) * 100, 2) : 0.0;

        $glSummary  = null;
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        try {
            $accId = (int) ($branch->acc_client_id ?: $this->ensureHospitalityLedgerClient());
            if ($accId > 0 && file_exists($ledgerFile) && $this->db->table_exists($p . 'q4i_acc_journals')) {
                require_once $ledgerFile;
                $ledger    = new LedgerService($this->db);
                $glSummary = $ledger->getFinancialSummary($accId, $dateFrom, $dateTo, $branch->branch_code);
            }
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'q4i_restaurant computeBranchPnl GL: ' . $e->getMessage());
            }
            $glSummary = null;
        }

        return [
            'branch'               => $branch,
            'date_from'            => $dateFrom,
            'date_to'              => $dateTo,
            'order_count'          => (int) ($ordAgg->order_count ?? 0),
            'net_sales'            => $netSales,
            'service_charge'       => round((float) ($ordAgg->service_charge ?? 0), 2),
            'vat_amount'           => round((float) ($ordAgg->vat_amount ?? 0), 2),
            'consumption_tax'      => round((float) ($ordAgg->consumption_tax ?? 0), 2),
            'gross_billed'         => round((float) ($ordAgg->gross_billed ?? 0), 2),
            'collected_total'      => round((float) ($ordAgg->collected_total ?? 0), 2),
            'estimated_cogs'       => $estCogs,
            'cogs_pct_of_sales'    => $cogsPct,
            'gross_profit'         => $grossProfit,
            'petty_expenses_total' => $pettyTotal,
            'expense_by_category'  => $categories,
            'diesel_spend'         => $dieselSpend,
            'diesel_pct_of_sales'  => $dieselPct,
            'net_operating_profit' => $netProfit,
            'gl_summary'           => $glSummary,
        ];
    }

    /**
     * Compare all active non-hub branches side by side and detect Diesel/Cost anomalies.
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    public function getGroupBranchComparison($dateFrom = '', $dateTo = '')
    {
        $branches = $this->getBranches(true, false);
        $cards    = [];
        $pctSum   = 0.0;
        $pctCount = 0;

        foreach ($branches as $b) {
            $pnl = $this->computeBranchPnl((int) $b->id, $dateFrom, $dateTo);
            $cards[(int) $b->id] = $pnl;
            if ($pnl['net_sales'] > 0) {
                $pctSum += $pnl['diesel_pct_of_sales'];
                $pctCount++;
            }
        }

        $avgDieselPct = $pctCount > 0 ? round($pctSum / $pctCount, 2) : 0.0;
        foreach ($cards as $id => $c) {
            $cards[$id]['group_avg_diesel_pct'] = $avgDieselPct;
            $cards[$id]['diesel_anomaly_flag']  = ($avgDieselPct > 0 && $c['diesel_pct_of_sales'] > round($avgDieselPct * 1.25, 2));
        }

        return array_values($cards);
    }

    /* =========================================================================
     * ONE-CLICK NIGHT AUDIT ("CASH UP") -> GL JOURNAL + STAFF SHORTAGE DEBT
     * ====================================================================== */

    public function getExpectedShiftTotals($branchId, $auditDate)
    {
        $branchId  = (int) $branchId;
        $auditDate = substr((string) $auditDate, 0, 10);
        $p         = db_prefix();

        $payments = $this->db->select('LOWER(p.payment_method) AS method, COALESCE(SUM(p.amount), 0) AS total_amt', false)
            ->from($p . 'q4i_rest_order_payments AS p')
            ->join($p . 'q4i_rest_orders AS o', 'o.id = p.order_id', 'inner')
            ->where('o.branch_id', $branchId)
            ->where('o.status !=', 'cancelled')
            ->where("DATE(COALESCE(p.paid_at, o.created_at)) =", $auditDate)
            ->group_by('LOWER(p.payment_method)')
            ->get()
            ->result();

        $expectedCash        = 0.0;
        $expectedPosTransfer = 0.0;
        foreach ($payments as $row) {
            $amt = round((float) $row->total_amt, 2);
            if ($row->method === 'cash') {
                $expectedCash = round($expectedCash + $amt, 2);
            } else {
                $expectedPosTransfer = round($expectedPosTransfer + $amt, 2);
            }
        }

        $ordAgg = $this->db->select(
            'COALESCE(SUM(subtotal - discount_amount), 0) AS net_sales, ' .
            'COALESCE(SUM(service_charge_amount), 0) AS service_charge, ' .
            'COALESCE(SUM(vat_amount), 0) AS vat_amount, ' .
            'COALESCE(SUM(consumption_tax_amt), 0) AS consumption_tax, ' .
            'COALESCE(SUM(total), 0) AS gross_billed',
            false
        )
            ->where('branch_id', $branchId)
            ->where('status !=', 'cancelled')
            ->where('DATE(created_at)', $auditDate)
            ->get($p . 'q4i_rest_orders')
            ->row();

        $cogsRow = $this->db->select('COALESCE(SUM(oi.qty * COALESCE(m.cost_price, 0)), 0) AS est_cogs', false)
            ->from($p . 'q4i_rest_order_items AS oi')
            ->join($p . 'q4i_rest_orders AS o', 'o.id = oi.order_id', 'inner')
            ->join($p . 'q4i_rest_menu_items AS m', 'm.id = oi.menu_item_id', 'left')
            ->where('o.branch_id', $branchId)
            ->where('o.status !=', 'cancelled')
            ->where('DATE(o.created_at)', $auditDate)
            ->get()
            ->row();

        return [
            'audit_date'            => $auditDate,
            'expected_cash'         => $expectedCash,
            'expected_pos_transfer' => $expectedPosTransfer,
            'net_sales'             => round((float) ($ordAgg->net_sales ?? 0), 2),
            'service_charge'        => round((float) ($ordAgg->service_charge ?? 0), 2),
            'vat_amount'            => round((float) ($ordAgg->vat_amount ?? 0), 2),
            'consumption_tax'       => round((float) ($ordAgg->consumption_tax ?? 0), 2),
            'gross_billed'          => round((float) ($ordAgg->gross_billed ?? 0), 2),
            'estimated_cogs'        => round((float) ($cogsRow->est_cogs ?? 0), 2),
        ];
    }

    /**
     * Close end-of-day Cash-Up Night Audit for a branch:
     * 1. Records expected vs counted Cash & POS slips.
     * 2. On Cash Shortage (< 0), creates hrp_ious staff debt + HR strike record automatically.
     * 3. Posts balanced double-entry Sales, Taxes, Cash/Shortage & COGS journal into Group GL tagged by branch_code.
     *
     * @param int   $branchId
     * @param array $input
     * @param int   $staffId
     * @return object
     */
    public function closeNightAudit($branchId, array $input, $staffId = 0)
    {
        $branch = $this->getBranch($branchId);
        if (!$branch) {
            throw new \InvalidArgumentException('Branch not found.');
        }

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }
        $cashierId = (int) ($input['cashier_staff_id'] ?? $staffId);
        $auditDate = !empty($input['audit_date']) ? substr((string) $input['audit_date'], 0, 10) : date('Y-m-d');
        $p         = db_prefix();
        $audTbl    = $p . 'q4i_rest_night_aud';

        $already = $this->db->where('branch_id', (int) $branchId)->where('audit_date', $auditDate)->get($audTbl)->row();
        if ($already) {
            throw new \RuntimeException("Night audit for {$branch->name} on {$auditDate} is already closed.");
        }

        $expected          = $this->getExpectedShiftTotals((int) $branchId, $auditDate);
        $countedCash       = max(0.0, round((float) ($input['counted_cash'] ?? 0), 2));
        $countedPosSlips   = max(0.0, round((float) ($input['counted_pos_slips'] ?? 0), 2));
        $cashVariance      = round($countedCash - $expected['expected_cash'], 2);
        $posVariance       = round($countedPosSlips - $expected['expected_pos_transfer'], 2);
        $notes             = trim((string) ($input['notes'] ?? ''));
        if (abs($posVariance) >= 0.01) {
            $notes .= ($notes !== '' ? ' | ' : '') . sprintf('POS/Transfer variance: %.2f', $posVariance);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->insert($audTbl, [
            'audit_date'            => $auditDate,
            'branch_id'             => (int) $branchId,
            'cashier_staff_id'      => $cashierId,
            'expected_cash'         => number_format($expected['expected_cash'], 2, '.', ''),
            'expected_pos_transfer' => number_format($expected['expected_pos_transfer'], 2, '.', ''),
            'counted_cash'          => number_format($countedCash, 2, '.', ''),
            'counted_pos_slips'     => number_format($countedPosSlips, 2, '.', ''),
            'cash_variance'         => number_format($cashVariance, 2, '.', ''),
            'hrp_iou_id'            => 0,
            'gl_journal_id'         => 0,
            'status'                => 'closed',
            'morning_brief_sent'    => 0,
            'notes'                 => $notes !== '' ? $notes : null,
            'created_at'            => $now,
        ]);
        $auditId = (int) $this->db->insert_id();

        $hrpIouId = 0;
        if ($cashVariance < -0.01 && $cashierId > 0) {
            $shortage = round(abs($cashVariance), 2);
            if ($this->db->table_exists($p . 'hrp_ious')) {
                $this->db->insert($p . 'hrp_ious', [
                    'staff_id'           => $cashierId,
                    'department_id'      => 0,
                    'monthly_salary'     => 0.00,
                    'max_allowed_amount' => $shortage,
                    'amount_requested'   => $shortage,
                    'amount_approved'    => $shortage,
                    'repayment_months'   => 1,
                    'monthly_deduction'  => $shortage,
                    'reason'             => "Night Audit Cash Shortage ({$branch->branch_code} - {$auditDate})",
                    'application_date'   => $auditDate,
                    'status'             => 'disbursed',
                    'amount_repaid'      => 0.00,
                    'outstanding_balance'=> $shortage,
                    'created_at'         => $now,
                ]);
                $hrpIouId = (int) $this->db->insert_id();
            }
            if ($this->db->table_exists($p . 'q4i_rest_hr_strikes')) {
                $this->db->insert($p . 'q4i_rest_hr_strikes', [
                    'staff_id'         => $cashierId,
                    'branch_id'        => (int) $branchId,
                    'record_type'      => 'cash_shortage',
                    'reason'           => "Cash-up shortage of NGN " . number_format($shortage, 2) . " on {$auditDate}",
                    'deduction_amount' => number_format($shortage, 2, '.', ''),
                    'hrp_iou_id'       => $hrpIouId,
                    'strike_points'    => 1,
                    'status'           => 'open',
                    'created_at'       => $now,
                ]);
            }
        }

        $glJournalId = $this->postNightAuditGlJournal($branch, $auditId, $auditDate, $expected, $countedCash, $countedPosSlips, $cashVariance, $staffId);

        $this->db->where('id', $auditId)->update($audTbl, [
            'hrp_iou_id'    => $hrpIouId,
            'gl_journal_id' => $glJournalId,
        ]);

        return $this->db->where('id', $auditId)->get($audTbl)->row();
    }

    protected function postNightAuditGlJournal($branch, $auditId, $auditDate, array $expected, $countedCash, $countedPosSlips, $cashVariance, $staffId)
    {
        $accId      = (int) ($branch->acc_client_id ?: $this->ensureHospitalityLedgerClient());
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        $p          = db_prefix();
        if ($accId <= 0 || !file_exists($ledgerFile) || !$this->db->table_exists($p . 'q4i_acc_journals')) {
            return 0;
        }
        require_once $ledgerFile;

        $cashAcct  = $this->getAccountIdByCode($accId, '1010');
        $bankAcct  = $this->getAccountIdByCode($accId, '1020');
        $debtAcct  = $this->getAccountIdByCode($accId, '1150') ?: $this->getAccountIdByCode($accId, '1100');
        $invAcct   = $this->getAccountIdByCode($accId, '1200');
        $vatAcct   = $this->getAccountIdByCode($accId, '2100');
        $consAcct  = $this->getAccountIdByCode($accId, '2140');
        $salesAcct = $this->getAccountIdByCode($accId, '4010') ?: $this->getAccountIdByCode($accId, '4000');
        $scAcct    = $this->getAccountIdByCode($accId, '4030') ?: $salesAcct;
        $otherAcct = $this->getAccountIdByCode($accId, '4100') ?: $salesAcct;
        $cogsAcct  = $this->getAccountIdByCode($accId, '5010') ?: $this->getAccountIdByCode($accId, '5000');

        if (!$cashAcct || !$bankAcct || !$salesAcct) {
            return 0;
        }

        $shortage       = $cashVariance < -0.01 ? round(abs($cashVariance), 2) : 0.0;
        $collectedPlus  = round($countedCash + $countedPosSlips + $shortage, 2);
        $grossExpected  = round($expected['expected_cash'] + $expected['expected_pos_transfer'], 2);

        $lines = [];
        if ($countedCash > 0) {
            $lines[] = ['account_id' => $cashAcct, 'debit' => $countedCash, 'credit' => 0, 'memo' => 'Counted Cash Drawer'];
        }
        if ($countedPosSlips > 0) {
            $lines[] = ['account_id' => $bankAcct, 'debit' => $countedPosSlips, 'credit' => 0, 'memo' => 'POS & Transfer Bank Settlement'];
        }
        if ($shortage > 0 && $debtAcct > 0) {
            $lines[] = ['account_id' => $debtAcct, 'debit' => $shortage, 'credit' => 0, 'memo' => 'Cashier Shortage IOU Receivable'];
        }

        if ($collectedPlus > 0) {
            // Allocate VAT, Consumption Tax & Service Charge only up to the reconciled collected amount
            $vatCredit  = min($collectedPlus, round((float) $expected['vat_amount'], 2));
            $rem        = round($collectedPlus - $vatCredit, 2);
            $consCredit = min($rem, round((float) $expected['consumption_tax'], 2));
            $rem        = round($rem - $consCredit, 2);
            $scCredit   = min($rem, round((float) $expected['service_charge'], 2));
            $rem        = round($rem - $scCredit, 2);

            $overage = 0.0;
            if ($collectedPlus > $grossExpected + 0.01 && $grossExpected > 0) {
                $overage = round($collectedPlus - $grossExpected, 2);
                if ($overage > $rem) {
                    $overage = $rem;
                }
                $rem = round($rem - $overage, 2);
            }

            if ($rem > 0) {
                $lines[] = ['account_id' => $salesAcct, 'debit' => 0, 'credit' => $rem, 'memo' => 'Daily Food & Bar Sales'];
            }
            if ($scCredit > 0 && $scAcct) {
                $lines[] = ['account_id' => $scAcct, 'debit' => 0, 'credit' => $scCredit, 'memo' => 'Service Charge & Delivery Fees'];
            }
            if ($vatCredit > 0 && $vatAcct) {
                $lines[] = ['account_id' => $vatAcct, 'debit' => 0, 'credit' => $vatCredit, 'memo' => 'Output VAT 7.5%'];
            }
            if ($consCredit > 0 && $consAcct) {
                $lines[] = ['account_id' => $consAcct, 'debit' => 0, 'credit' => $consCredit, 'memo' => 'State Consumption Tax'];
            }
            if ($overage > 0 && $otherAcct) {
                $lines[] = ['account_id' => $otherAcct, 'debit' => 0, 'credit' => $overage, 'memo' => 'Cash Over / Till Surplus'];
            }
        }

        $cogs = round((float) ($expected['estimated_cogs'] ?? 0), 2);
        if ($cogs > 0 && $cogsAcct && $invAcct) {
            $lines[] = ['account_id' => $cogsAcct, 'debit' => $cogs, 'credit' => 0, 'memo' => 'Daily Recipe Cost of Sales'];
            $lines[] = ['account_id' => $invAcct, 'debit' => 0, 'credit' => $cogs, 'memo' => 'Inventory Kitchen Consumption'];
        }

        if (count($lines) < 2) {
            return 0;
        }

        $ledger  = new LedgerService($this->db);
        $journal = $ledger->createJournal($accId, [
            'entry_date'       => $auditDate,
            'narration'        => "Night Audit Cash-Up: {$branch->name} ({$auditDate})",
            'reference'        => "NA-{$branch->branch_code}-{$auditDate}",
            'cost_center_code' => $branch->branch_code,
            'source_type'      => 'night_audit',
            'source_id'        => $auditId,
            'post_immediately' => true,
        ], $lines, $staffId);

        return (int) ($journal->id ?? 0);
    }

    public function getRecentNightAudits($branchId = 0, $limit = 30)
    {
        $p = db_prefix();
        $this->db->select('na.*, b.name AS branch_name, b.branch_code');
        $this->db->from($p . 'q4i_rest_night_aud AS na');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = na.branch_id', 'left');
        if ($branchId > 0) {
            $this->db->where('na.branch_id', (int) $branchId);
        }
        return $this->db->order_by('na.audit_date', 'DESC')->order_by('na.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    /* =========================================================================
     * ASSET CENTRAL FIXED ASSET MONTHLY DEPRECIATION -> GROUP GL
     * ====================================================================== */

    /**
     * Calculate & post monthly depreciation for active assetcentral_assets.
     *
     * @param string $monthCode YYYY-MM
     * @param int    $staffId
     * @return array
     */
    public function runMonthlyAssetDepreciation($monthCode = '', $staffId = 0)
    {
        $monthCode = preg_match('/^\d{4}-\d{2}$/', (string) $monthCode) ? $monthCode : date('Y-m');
        if (function_exists('get_option') && get_option('q4i_rest_last_depr_month') === $monthCode) {
            return ['status' => 'already_ran', 'month' => $monthCode, 'amount' => 0.0, 'journal_id' => 0];
        }

        $p         = db_prefix();
        $assetsTbl = $p . 'assetcentral_assets';
        if (!$this->db->table_exists($assetsTbl)) {
            return ['status' => 'no_assetcentral', 'month' => $monthCode, 'amount' => 0.0, 'journal_id' => 0];
        }

        $accId      = $this->ensureHospitalityLedgerClient();
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        if ($accId <= 0 || !file_exists($ledgerFile)) {
            return ['status' => 'no_ledger', 'month' => $monthCode, 'amount' => 0.0, 'journal_id' => 0];
        }
        require_once $ledgerFile;

        $deprExpAcct   = $this->getAccountIdByCode($accId, '6090');
        $accumDeprAcct = $this->getAccountIdByCode($accId, '1590');
        if (!$deprExpAcct || !$accumDeprAcct) {
            return ['status' => 'missing_accounts', 'month' => $monthCode, 'amount' => 0.0, 'journal_id' => 0];
        }

        $assets = $this->db->where('purchase_cost >', 0)
            ->where('depreciation_months >', 0)
            ->get($assetsTbl)
            ->result();

        $totalDepr = 0.0;
        $byLoc     = [];
        $branches  = $this->getBranches(false, true);
        $branchMap = [];
        foreach ($branches as $br) {
            $branchMap[(int) $br->id] = $br->branch_code;
        }

        foreach ($assets as $asset) {
            $cost     = (float) ($asset->purchase_cost ?? 0);
            $residual = (float) ($asset->residual_value ?? 0);
            $months   = (int) ($asset->depreciation_months ?? 0);
            $netBase  = max(0.0, $cost - $residual);
            if ($netBase <= 0 || $months <= 0) {
                continue;
            }
            $monthly = round($netBase / $months, 2);
            if ($monthly <= 0) {
                continue;
            }
            $locId  = (int) ($asset->location_id ?? 0);
            $cc     = $branchMap[$locId] ?? 'HQ';
            $byLoc[$cc] = round(($byLoc[$cc] ?? 0.0) + $monthly, 2);
            $totalDepr  = round($totalDepr + $monthly, 2);
        }

        if ($totalDepr <= 0) {
            return ['status' => 'nothing_to_depreciate', 'month' => $monthCode, 'amount' => 0.0, 'journal_id' => 0];
        }

        $lines = [];
        foreach ($byLoc as $cc => $amt) {
            $lines[] = [
                'account_id'       => $deprExpAcct,
                'cost_center_code' => $cc,
                'debit'            => $amt,
                'credit'           => 0,
                'memo'             => "Fixed Asset Depreciation ({$cc} - {$monthCode})",
            ];
        }
        $lines[] = [
            'account_id'       => $accumDeprAcct,
            'cost_center_code' => 'HQ',
            'debit'            => 0,
            'credit'           => $totalDepr,
            'memo'             => "Accumulated Depreciation ({$monthCode})",
        ];

        $entryDate = $monthCode . '-28';
        if (strtotime($monthCode . '-01') !== false) {
            $entryDate = date('Y-m-t', strtotime($monthCode . '-01'));
        }

        $ledger  = new LedgerService($this->db);
        $journal = $ledger->createJournal($accId, [
            'entry_date'       => $entryDate,
            'narration'        => "Monthly Kitchen & Equipment Depreciation ({$monthCode})",
            'reference'        => "DEPR-{$monthCode}",
            'cost_center_code' => 'HQ',
            'source_type'      => 'asset_depreciation',
            'source_id'        => 0,
            'post_immediately' => true,
        ], $lines, $staffId);

        if (function_exists('update_option')) {
            update_option('q4i_rest_last_depr_month', $monthCode);
        }

        return [
            'status'     => 'posted',
            'month'      => $monthCode,
            'amount'     => $totalDepr,
            'journal_id' => (int) ($journal->id ?? 0),
        ];
    }

    /* =========================================================================
     * 6:00 AM MD MORNING BRIEF COMPILER & CRON DISPATCHER
     * ====================================================================== */

    /**
     * Compile and optionally email the MD Consolidated Morning Brief across all active branches.
     *
     * @param string $targetDate Y-m-d (defaults to yesterday)
     * @param bool   $sendEmail
     * @return array
     */
    public function dispatchMorningBrief($targetDate = '', $sendEmail = true)
    {
        $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $targetDate)
            ? $targetDate
            : date('Y-m-d', strtotime('-1 day'));

        $branches     = $this->getBranches(true, false);
        $branchRows   = [];
        $totSales     = 0.0;
        $totCash      = 0.0;
        $totPos       = 0.0;
        $totPetty     = 0.0;
        $totShortage  = 0.0;
        $p            = db_prefix();

        foreach ($branches as $b) {
            $exp  = $this->getExpectedShiftTotals((int) $b->id, $targetDate);
            $na   = $this->db->where('branch_id', (int) $b->id)->where('audit_date', $targetDate)->get($p . 'q4i_rest_night_aud')->row();
            $req  = $this->db->select('COALESCE(SUM(actual_spent), 0) AS spent', false)
                ->where('branch_id', (int) $b->id)
                ->where('status', 'closed')
                ->where('DATE(created_at)', $targetDate)
                ->get($p . 'q4i_rest_petty_req')
                ->row();

            $shortage = ($na && (float) $na->cash_variance < 0) ? abs((float) $na->cash_variance) : 0.0;
            $petty    = round((float) ($req->spent ?? 0), 2);
            $sales    = round((float) $exp['gross_billed'], 2);

            $totSales    = round($totSales + $sales, 2);
            $totCash     = round($totCash + (float) $exp['expected_cash'], 2);
            $totPos      = round($totPos + (float) $exp['expected_pos_transfer'], 2);
            $totPetty    = round($totPetty + $petty, 2);
            $totShortage = round($totShortage + $shortage, 2);

            $branchRows[] = [
                'branch_id'       => (int) $b->id,
                'branch_code'     => $b->branch_code,
                'branch_name'     => $b->name,
                'gross_sales'     => $sales,
                'expected_cash'   => (float) $exp['expected_cash'],
                'expected_pos'    => (float) $exp['expected_pos_transfer'],
                'petty_spent'     => $petty,
                'imprest_balance' => (float) $b->imprest_balance,
                'cash_shortage'   => $shortage,
                'audit_status'    => $na ? $na->status : 'open',
            ];
        }

        $html = "<h3>Q4I Restaurant 6:00 AM MD Morning Brief — {$targetDate}</h3>";
        $html .= '<p><strong>Group Sales:</strong> NGN ' . number_format($totSales, 2) . ' | '
            . '<strong>Cash:</strong> NGN ' . number_format($totCash, 2) . ' | '
            . '<strong>POS/Transfer:</strong> NGN ' . number_format($totPos, 2) . ' | '
            . '<strong>Petty Cash Spent:</strong> NGN ' . number_format($totPetty, 2) . ' | '
            . '<strong>Cash Shortages:</strong> NGN ' . number_format($totShortage, 2) . '</p>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;">'
            . '<thead><tr><th>Branch</th><th>Gross Sales</th><th>Cash</th><th>POS/Transfer</th><th>Petty Spend</th><th>Imprest Bal</th><th>Shortage</th><th>Audit</th></tr></thead><tbody>';
        foreach ($branchRows as $r) {
            $html .= '<tr>'
                . '<td>' . htmlspecialchars($r['branch_name'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($r['branch_code'], ENT_QUOTES, 'UTF-8') . ')</td>'
                . '<td>' . number_format($r['gross_sales'], 2) . '</td>'
                . '<td>' . number_format($r['expected_cash'], 2) . '</td>'
                . '<td>' . number_format($r['expected_pos'], 2) . '</td>'
                . '<td>' . number_format($r['petty_spent'], 2) . '</td>'
                . '<td>' . number_format($r['imprest_balance'], 2) . '</td>'
                . '<td>' . number_format($r['cash_shortage'], 2) . '</td>'
                . '<td>' . strtoupper($r['audit_status']) . '</td>'
                . '</tr>';
        }
        $html .= '</tbody></table>';

        $emailed = 0;
        if ($sendEmail && (!function_exists('get_option') || get_option('q4i_rest_last_brief_date') !== $targetDate)) {
            if ($this->db->table_exists($p . 'staff') && isset($this->CI->email)) {
                $admins = $this->db->select('email')->where('admin', 1)->where('active', 1)->get($p . 'staff')->result();
                $from   = function_exists('get_option') ? (get_option('smtp_email') ?: 'noreply@localhost') : 'noreply@localhost';
                foreach ($admins as $adm) {
                    if (!empty($adm->email)) {
                        try {
                            $this->CI->email->clear();
                            $this->CI->email->from($from, 'Q4I Restaurant Brief');
                            $this->CI->email->to($adm->email);
                            $this->CI->email->subject("6:00 AM MD Morning Brief ({$targetDate}) — Sales: NGN " . number_format($totSales, 2));
                            $this->CI->email->message($html);
                            if (@$this->CI->email->send()) {
                                $emailed++;
                            }
                        } catch (\Throwable $e) {
                            // Ignore mail transport errors in headless/CLI runs
                        }
                    }
                }
            }
            if ($emailed > 0 && function_exists('update_option')) {
                update_option('q4i_rest_last_brief_date', $targetDate);
                $this->db->where('audit_date', $targetDate)->update($p . 'q4i_rest_night_aud', ['morning_brief_sent' => 1]);
            }
        }

        return [
            'target_date' => $targetDate,
            'totals'      => [
                'gross_sales'  => $totSales,
                'cash'         => $totCash,
                'pos_transfer' => $totPos,
                'petty_spent'  => $totPetty,
                'shortage'     => $totShortage,
            ],
            'branches'    => $branchRows,
            'html'        => $html,
            'emailed'     => $emailed,
        ];
    }
}
