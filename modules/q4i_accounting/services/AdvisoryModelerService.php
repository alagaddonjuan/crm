<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/AuditLogService.php';
require_once __DIR__ . '/LedgerService.php';

/**
 * Financial Services (Lender Credit Appraisal Packaging) & Investment Advice (3-5 Yr Feasibility Modeler).
 * Pulls live comparative financials from GL or builds projected scenarios from scratch with Break-Even, Payback, NPV & IRR.
 */
class AdvisoryModelerService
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
     * Build and save a Lender / Bank Credit Appraisal Pack with multi-year comparative financials & underwriting ratios.
     *
     * @param int   $accClientId
     * @param array $input
     * @param int   $staffId
     * @return object
     */
    public function generateCreditPack($accClientId, array $input, $staffId = 0)
    {
        $accClientId = (int) $accClientId;
        if ($accClientId <= 0) {
            throw new \InvalidArgumentException('Valid client entity is required.');
        }

        $title        = trim((string) ($input['title'] ?? 'Commercial Facility Credit Appraisal Pack'));
        $facilityAmt  = max(0.0, (float) ($input['facility_amount'] ?? 50000000));
        $interestPct  = max(0.0, (float) ($input['interest_rate_pct'] ?? 24.0));
        $tenorMonths  = max(1, (int) ($input['tenor_months'] ?? 36));
        $annualDebtSvc = $this->estimateAnnualDebtService($facilityAmt, $interestPct, $tenorMonths);

        // Multi-year comparative historical periods (either supplied or auto-extracted from current year GL + fallback prior year)
        $years = !empty($input['years']) && is_array($input['years'])
            ? $input['years']
            : $this->extractComparativeYears($accClientId, $input);

        $ratios = [];
        foreach ($years as $yrLabel => $yr) {
            $rev      = (float) ($yr['revenue'] ?? 0);
            $cogs     = (float) ($yr['cogs'] ?? 0);
            $opex     = (float) ($yr['opex'] ?? 0);
            $depr     = (float) ($yr['depreciation'] ?? 0);
            $intExp   = max(0.0, (float) ($yr['interest_expense'] ?? ($annualDebtSvc * 0.45)));
            $ebitda   = round($rev - $cogs - $opex + $depr, 2);
            $ebit     = round($ebitda - $depr, 2);
            $netProf  = round($ebit - $intExp, 2);

            $currAssets = (float) ($yr['current_assets'] ?? 0);
            $inventory  = (float) ($yr['inventory'] ?? 0);
            $currLiab   = max(1.0, (float) ($yr['current_liabilities'] ?? 1));
            $totalDebt  = (float) ($yr['total_debt'] ?? $currLiab);
            $equity     = max(1.0, (float) ($yr['equity'] ?? 1));

            $curRatio   = round($currAssets / $currLiab, 2);
            $quickRatio = round(max(0.0, $currAssets - $inventory) / $currLiab, 2);
            $gearing    = round(($totalDebt + $facilityAmt) / ($equity), 2);
            $intCover   = $intExp > 0 ? round($ebit / $intExp, 2) : 99.0;
            $dscr       = $annualDebtSvc > 0 ? round($ebitda / $annualDebtSvc, 2) : 0.0;

            $ratios[$yrLabel] = [
                'revenue'           => $rev,
                'ebitda'            => $ebitda,
                'net_profit'        => $netProf,
                'gross_margin_pct'  => $rev > 0 ? round((($rev - $cogs) / $rev) * 100, 2) : 0.0,
                'net_margin_pct'    => $rev > 0 ? round(($netProf / $rev) * 100, 2) : 0.0,
                'current_ratio'     => $curRatio,
                'quick_ratio'       => $quickRatio,
                'debt_to_equity'    => $gearing,
                'interest_cover'    => $intCover,
                'dscr'              => $dscr,
                'underwriting_flag' => $dscr >= 1.35 && $curRatio >= 1.10 ? 'BANKABLE (STRONG)' : ($dscr >= 1.00 ? 'BORDERLINE (COLLATERAL ADVISED)' : 'HIGH RISK (RESTRUCTURE)'),
            ];
        }

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }
        $p = db_prefix();
        $this->db->insert($p . 'q4i_acc_advisory', [
            'acc_client_id'    => $accClientId,
            'model_type'       => 'credit_pack',
            'title'            => substr($title, 0, 180),
            'horizon_years'    => count($years),
            'assumptions_json' => json_encode([
                'facility_amount'     => $facilityAmt,
                'interest_rate_pct'   => $interestPct,
                'tenor_months'        => $tenorMonths,
                'annual_debt_service' => $annualDebtSvc,
            ]),
            'financials_json'  => json_encode($years),
            'ratios_json'      => json_encode($ratios),
            'created_by'       => $staffId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $id  = (int) $this->db->insert_id();
        $row = $this->db->where('id', $id)->get($p . 'q4i_acc_advisory')->row();
        $this->audit->record($accClientId, 'q4i_acc_advisory', $id, 'create_credit_pack', null, ['title' => $title, 'facility' => $facilityAmt], $staffId);
        return $row;
    }

    /**
     * Build 3-to-5 year Investment Feasibility & Sensitivity Model (Base / Best / Worst)
     * calculating Break-Even Revenue, Payback Months, NPV, and IRR.
     *
     * @param int   $accClientId
     * @param array $input
     * @param int   $staffId
     * @return object
     */
    public function generateFeasibilityModel($accClientId, array $input, $staffId = 0)
    {
        $accClientId = (int) $accClientId;
        if ($accClientId <= 0) {
            throw new \InvalidArgumentException('Valid client entity is required.');
        }

        $title        = trim((string) ($input['title'] ?? 'Expansion Feasibility & Capital Viability Model'));
        $horizon      = max(3, min(5, (int) ($input['horizon_years'] ?? 5)));
        $initialCapex = max(1.0, (float) ($input['initial_capex'] ?? 25000000));
        $y1Rev        = max(0.0, (float) ($input['year1_revenue'] ?? 40000000));
        $growthPct    = (float) ($input['annual_growth_pct'] ?? 20.0);
        $cogsPct      = min(95.0, max(0.0, (float) ($input['cogs_pct'] ?? 55.0)));
        $fixedOpexY1  = max(0.0, (float) ($input['year1_fixed_opex'] ?? 8000000));
        $opexEscPct   = (float) ($input['opex_escalation_pct'] ?? 8.0);
        $taxPct       = min(50.0, max(0.0, (float) ($input['effective_tax_pct'] ?? 30.0)));
        $waccPct      = max(1.0, (float) ($input['discount_rate_wacc_pct'] ?? 22.0));

        // Optional: pull Year 1 baseline directly from GL if requested
        if (!empty($input['seed_from_gl'])) {
            $fin = $this->ledger->getFinancialSummary($accClientId);
            if ($fin['revenue'] > 0) {
                $y1Rev       = (float) $fin['revenue'];
                $cogsPct     = round(((float) $fin['cogs'] / max(1.0, $y1Rev)) * 100, 2);
                $fixedOpexY1 = max(0.0, (float) $fin['expenses']);
            }
        }

        $scenarios = [
            'base'  => $this->projectScenario($horizon, $initialCapex, $y1Rev, $growthPct, $cogsPct, $fixedOpexY1, $opexEscPct, $taxPct, $waccPct, 1.00, 1.00),
            'best'  => $this->projectScenario($horizon, $initialCapex, $y1Rev, $growthPct + 5.0, max(1.0, $cogsPct - 4.0), $fixedOpexY1 * 0.95, $opexEscPct, $taxPct, $waccPct, 1.15, 0.95),
            'worst' => $this->projectScenario($horizon, $initialCapex, $y1Rev, max(-10.0, $growthPct - 8.0), min(90.0, $cogsPct + 5.0), $fixedOpexY1 * 1.10, $opexEscPct + 3.0, $taxPct, $waccPct, 0.85, 1.10),
        ];

        $base = $scenarios['base'];
        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        $p = db_prefix();
        $this->db->insert($p . 'q4i_acc_advisory', [
            'acc_client_id'     => $accClientId,
            'model_type'        => 'feasibility',
            'title'             => substr($title, 0, 180),
            'horizon_years'     => $horizon,
            'assumptions_json'  => json_encode([
                'initial_capex'          => $initialCapex,
                'year1_revenue'          => $y1Rev,
                'annual_growth_pct'      => $growthPct,
                'cogs_pct'               => $cogsPct,
                'year1_fixed_opex'       => $fixedOpexY1,
                'opex_escalation_pct'    => $opexEscPct,
                'effective_tax_pct'      => $taxPct,
                'discount_rate_wacc_pct' => $waccPct,
            ]),
            'financials_json'   => json_encode($base['years']),
            'scenarios_json'    => json_encode($scenarios),
            'npv'               => $base['npv'],
            'irr_pct'           => $base['irr_pct'],
            'payback_months'    => $base['payback_months'],
            'breakeven_revenue' => $base['breakeven_revenue_y1'],
            'created_by'        => $staffId,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $id  = (int) $this->db->insert_id();
        $row = $this->db->where('id', $id)->get($p . 'q4i_acc_advisory')->row();
        $this->audit->record($accClientId, 'q4i_acc_advisory', $id, 'create_feasibility_model', null, [
            'title' => $title,
            'npv'   => $base['npv'],
            'irr'   => $base['irr_pct'],
        ], $staffId);
        return $row;
    }

    protected function projectScenario($horizon, $capex, $y1Rev, $growthPct, $cogsPct, $fixedOpexY1, $opexEscPct, $taxPct, $waccPct, $revMult, $costMult)
    {
        $years         = [];
        $cashflows     = [-$capex];
        $cumCash       = -$capex;
        $paybackMonths = null;
        $deprPerYr     = round($capex / $horizon, 2);

        for ($t = 1; $t <= $horizon; $t++) {
            $rev   = round(($y1Rev * $revMult) * pow(1 + ($growthPct / 100), $t - 1), 2);
            $cogs  = round($rev * (($cogsPct / 100) * $costMult), 2);
            $gp    = round($rev - $cogs, 2);
            $opex  = round(($fixedOpexY1 * $costMult) * pow(1 + ($opexEscPct / 100), $t - 1), 2);
            $ebitda= round($gp - $opex, 2);
            $ebt   = round($ebitda - $deprPerYr, 2);
            $tax   = $ebt > 0 ? round($ebt * ($taxPct / 100), 2) : 0.0;
            $pat   = round($ebt - $tax, 2);
            $fcf   = round($ebitda - $tax, 2); // add back non-cash depreciation

            $prevCum = $cumCash;
            $cumCash = round($cumCash + $fcf, 2);
            if ($paybackMonths === null && $cumCash >= 0 && $fcf > 0) {
                $fraction      = abs($prevCum) / $fcf;
                $paybackMonths = round((($t - 1) + $fraction) * 12, 1);
            }

            $cashflows[] = $fcf;
            $years['Year ' . $t] = [
                'revenue'             => $rev,
                'cogs'                => $cogs,
                'gross_profit'        => $gp,
                'fixed_opex'          => $opex,
                'ebitda'              => $ebitda,
                'depreciation'        => $deprPerYr,
                'tax'                 => $tax,
                'net_profit'          => $pat,
                'free_cash_flow'      => $fcf,
                'cumulative_cash_flow'=> $cumCash,
            ];
        }

        $npv         = $this->computeNpv($waccPct / 100, $cashflows);
        $irrPct      = $this->computeIrrPct($cashflows);
        $gmRatioY1   = max(0.01, 1.0 - (($cogsPct / 100) * $costMult));
        $beRevY1     = round(($fixedOpexY1 * $costMult) / $gmRatioY1, 2);

        return [
            'years'                => $years,
            'npv'                  => $npv,
            'irr_pct'              => $irrPct,
            'payback_months'       => $paybackMonths,
            'breakeven_revenue_y1' => $beRevY1,
        ];
    }

    public function computeNpv($rateDecimal, array $cashflows)
    {
        $npv = 0.0;
        foreach ($cashflows as $t => $cf) {
            $npv += ((float) $cf) / pow(1.0 + $rateDecimal, $t);
        }
        return round($npv, 2);
    }

    /**
     * Robust bisection IRR solver across [-0.90 .. +5.00] returning annualized percentage.
     *
     * @param array $cashflows
     * @return float|null
     */
    public function computeIrrPct(array $cashflows)
    {
        $hasNeg = false;
        $hasPos = false;
        foreach ($cashflows as $cf) {
            if ($cf < 0) { $hasNeg = true; }
            if ($cf > 0) { $hasPos = true; }
        }
        if (!$hasNeg || !$hasPos) {
            return null;
        }

        $low  = -0.90;
        $high = 5.00;
        $fLow = $this->rawNpv($low, $cashflows);
        $fHi  = $this->rawNpv($high, $cashflows);

        if ($fLow * $fHi > 0) {
            return $fHi > 0 ? 500.0 : -90.0;
        }

        for ($iter = 0; $iter < 80; $iter++) {
            $mid  = ($low + $high) / 2.0;
            $fMid = $this->rawNpv($mid, $cashflows);
            if (abs($fMid) < 0.01) {
                return round($mid * 100, 2);
            }
            if (($fLow < 0 && $fMid < 0) || ($fLow > 0 && $fMid > 0)) {
                $low  = $mid;
                $fLow = $fMid;
            } else {
                $high = $mid;
            }
        }
        return round((($low + $high) / 2.0) * 100, 2);
    }

    protected function rawNpv($r, array $cashflows)
    {
        $sum = 0.0;
        foreach ($cashflows as $t => $cf) {
            $sum += ((float) $cf) / pow(1.0 + $r, $t);
        }
        return $sum;
    }

    protected function estimateAnnualDebtService($principal, $annualRatePct, $tenorMonths)
    {
        $r = ($annualRatePct / 100) / 12;
        if ($r <= 0.0) {
            return round(($principal / max(1, $tenorMonths)) * 12, 2);
        }
        $pmt = $principal * ($r * pow(1 + $r, $tenorMonths)) / (pow(1 + $r, $tenorMonths) - 1);
        return round($pmt * 12, 2);
    }

    protected function extractComparativeYears($accClientId, array $input)
    {
        $curYear = date('Y');
        $curFin  = $this->ledger->getFinancialSummary($accClientId, $curYear . '-01-01', $curYear . '-12-31');
        $rev     = (float) ($input['current_revenue'] ?? $curFin['revenue']);
        $cogs    = (float) ($input['current_cogs'] ?? $curFin['cogs']);
        $opex    = (float) ($input['current_opex'] ?? $curFin['expenses']);
        $ca      = (float) ($input['current_assets'] ?? max(1.0, $curFin['assets'] * 0.65));
        $inv     = (float) ($input['inventory'] ?? max(0.0, $curFin['assets'] * 0.20));
        $cl      = (float) ($input['current_liabilities'] ?? max(1.0, $curFin['liabilities'] * 0.70));
        $eq      = (float) ($input['equity'] ?? max(1.0, $curFin['equity']));

        $prevYear = (string) ((int) $curYear - 1);
        $prevFin  = $this->ledger->getFinancialSummary($accClientId, $prevYear . '-01-01', $prevYear . '-12-31');

        return [
            'FY ' . $prevYear => [
                'revenue'             => $prevFin['revenue'] > 0 ? (float) $prevFin['revenue'] : round($rev * 0.85, 2),
                'cogs'                => $prevFin['cogs'] > 0 ? (float) $prevFin['cogs'] : round($cogs * 0.85, 2),
                'opex'                => $prevFin['expenses'] > 0 ? (float) $prevFin['expenses'] : round($opex * 0.88, 2),
                'depreciation'        => round($ca * 0.05, 2),
                'current_assets'      => round($ca * 0.88, 2),
                'inventory'           => round($inv * 0.90, 2),
                'current_liabilities' => round($cl * 0.92, 2),
                'total_debt'          => round($cl * 1.10, 2),
                'equity'              => round($eq * 0.90, 2),
            ],
            'FY ' . $curYear => [
                'revenue'             => $rev,
                'cogs'                => $cogs,
                'opex'                => $opex,
                'depreciation'        => round($ca * 0.05, 2),
                'current_assets'      => $ca,
                'inventory'           => $inv,
                'current_liabilities' => $cl,
                'total_debt'          => $cl,
                'equity'              => $eq,
            ],
        ];
    }

    public function getModels($accClientId = 0, $modelType = '')
    {
        $p = db_prefix();
        $this->db->select('m.*, cl.entity_name');
        $this->db->from($p . 'q4i_acc_advisory AS m');
        $this->db->join($p . 'q4i_acc_clients AS cl', 'cl.id = m.acc_client_id', 'left');
        if ((int) $accClientId > 0) {
            $this->db->where('m.acc_client_id', (int) $accClientId);
        }
        if ($modelType !== '') {
            $this->db->where('m.model_type', $modelType);
        }
        return $this->db->order_by('m.id', 'DESC')->limit(100)->get()->result();
    }
}
