<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/AuditLogService.php';
require_once __DIR__ . '/LedgerService.php';

/**
 * 2026 Nigeria Tax Act (NTA / NRS) Statutory Tax Engine & TIN/TCC Vault.
 * Config-driven via q4i_acc_tax_rules so Partners update statutory brackets/rates
 * without code changes.
 */
class NtaTaxEngine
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
     * Load active statutory tax rules (defaults safely if DB row is missing in tests).
     *
     * @param string $ruleCode
     * @return object
     */
    public function getRuleSet($ruleCode = 'NTA_2026')
    {
        $p   = db_prefix();
        $row = $this->db->where('rule_code', $ruleCode)->get($p . 'q4i_acc_tax_rules')->row();
        if ($row) {
            $row->paye_bands = json_decode((string) $row->paye_bands_json, true) ?: [];
            $row->wht_rates  = json_decode((string) $row->wht_rates_json, true) ?: [];
            return $row;
        }
        return (object) [
            'rule_code'             => 'NTA_2026',
            'vat_rate_pct'          => 7.50,
            'dev_levy_pct'          => 4.00,
            'cit_standard_pct'      => 30.00,
            'small_co_turnover_cap' => 50000000.00,
            'small_co_asset_cap'    => 250000000.00,
            'paye_exempt_annual'    => 800000.00,
            'paye_bands'            => [
                ['cap' => 800000,   'rate' => 0.0,  'label' => 'First ₦800,000 Exempt'],
                ['cap' => 2200000,  'rate' => 15.0, 'label' => 'Next ₦2,200,000 @ 15%'],
                ['cap' => 9000000,  'rate' => 18.0, 'label' => 'Next ₦9,000,000 @ 18%'],
                ['cap' => 13000000, 'rate' => 21.0, 'label' => 'Next ₦13,000,000 @ 21%'],
                ['cap' => 25000000, 'rate' => 23.0, 'label' => 'Next ₦25,000,000 @ 23%'],
                ['cap' => null,     'rate' => 25.0, 'label' => 'Above ₦50,000,000 @ 25%'],
            ],
            'wht_rates' => [
                'dividend_interest_rent' => 10.0,
                'consultancy_technical'  => 10.0,
                'construction_contract'  => 5.0,
                'supply_goods'           => 2.0,
                'directors_fees'         => 10.0,
            ],
        ];
    }

    public function updateRuleSet(array $post, $ruleCode = 'NTA_2026')
    {
        $p      = db_prefix();
        $exists = $this->db->where('rule_code', $ruleCode)->get($p . 'q4i_acc_tax_rules')->row();
        $data   = [
            'vat_rate_pct'          => round(max(0.0, (float) ($post['vat_rate_pct'] ?? 7.5)), 2),
            'dev_levy_pct'          => round(max(0.0, (float) ($post['dev_levy_pct'] ?? 4.0)), 2),
            'cit_standard_pct'      => round(max(0.0, (float) ($post['cit_standard_pct'] ?? 30.0)), 2),
            'small_co_turnover_cap' => round(max(0.0, (float) ($post['small_co_turnover_cap'] ?? 50000000)), 2),
            'small_co_asset_cap'    => round(max(0.0, (float) ($post['small_co_asset_cap'] ?? 250000000)), 2),
            'paye_exempt_annual'    => round(max(0.0, (float) ($post['paye_exempt_annual'] ?? 800000)), 2),
        ];
        if ($exists) {
            $this->db->where('id', (int) $exists->id)->update($p . 'q4i_acc_tax_rules', $data);
            $after = $this->getRuleSet($ruleCode);
            $this->audit->record(0, 'q4i_acc_tax_rules', (int) $exists->id, 'update_tax_rules', $exists, $after);
            return $after;
        }
        return $this->getRuleSet($ruleCode);
    }

    /**
     * Pull client turnover, assessable profit, fixed assets, and VAT figures directly from posted GL accounts.
     *
     * @param int    $accClientId
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    public function extractBaselineFromGl($accClientId, $dateFrom = '', $dateTo = '')
    {
        $fin = $this->ledger->getFinancialSummary($accClientId, $dateFrom, $dateTo);
        $fixedAssets = 0.0;
        $inputVat    = 0.0;
        $outputVat   = 0.0;
        $whtCredit   = 0.0;

        foreach ($fin['trial_balance']['rows'] as $r) {
            $sub = '';
            $acct = $this->db->select('sub_type')->where('id', (int) $r->id)->get(db_prefix() . 'q4i_acc_accounts')->row();
            if ($acct) {
                $sub = (string) ($acct->sub_type ?? '');
            }
            if ($sub === 'fixed_asset' || $r->code === '1500') {
                $fixedAssets += max(0.0, (float) $r->debit - (float) $r->credit);
            } elseif ($sub === 'vat_input' || $r->code === '1300') {
                $inputVat += max(0.0, (float) $r->debit - (float) $r->credit);
            } elseif ($sub === 'vat_output' || $r->code === '2100') {
                $outputVat += max(0.0, (float) $r->credit - (float) $r->debit);
            } elseif ($sub === 'wht' && $r->account_type === 'asset') {
                $whtCredit += max(0.0, (float) $r->debit - (float) $r->credit);
            }
        }

        return [
            'turnover'           => round(max(0.0, (float) $fin['revenue']), 2),
            'assessable_profit'  => round(max(0.0, (float) $fin['net_profit']), 2),
            'fixed_assets_value' => round($fixedAssets, 2),
            'vatable_sales'      => round(max(0.0, (float) $fin['revenue']), 2),
            'input_vat'          => round($inputVat, 2),
            'gl_output_vat'      => round($outputVat, 2),
            'wht_credit_notes'   => round($whtCredit, 2),
        ];
    }

    /**
     * Compute 2026 Nigeria Tax Act (NTA) Corporate Income Tax, 4% Unified Development Levy,
     * Small Company 0% vs 30% CIT Alerting, VAT Input Recovery, WHT Net, and PAYE.
     *
     * @param array $input
     * @return array
     */
    public function computeNta2026(array $input)
    {
        $rules = $this->getRuleSet('NTA_2026');

        $turnover     = max(0.0, round((float) ($input['turnover'] ?? 0), 2));
        $profit       = max(0.0, round((float) ($input['assessable_profit'] ?? 0), 2));
        $fixedAssets  = max(0.0, round((float) ($input['fixed_assets_value'] ?? 0), 2));
        $vatableSales = max(0.0, round((float) ($input['vatable_sales'] ?? 0), 2));
        $vatRate      = isset($input['vat_rate']) && $input['vat_rate'] !== '' ? (float) $input['vat_rate'] : (float) $rules->vat_rate_pct;

        // 2026 NTA Expanded Input VAT Recovery breakdown (services + goods + qualifying capital assets)
        $inputVatGoods   = max(0.0, round((float) ($input['input_vat_goods'] ?? ($input['input_vat'] ?? 0)), 2));
        $inputVatSvc     = max(0.0, round((float) ($input['input_vat_services'] ?? 0), 2));
        $inputVatCapex   = max(0.0, round((float) ($input['input_vat_capex'] ?? 0), 2));
        $totalInputVat   = round($inputVatGoods + $inputVatSvc + $inputVatCapex, 2);

        $outputVat = round($vatableSales * (max(0.0, $vatRate) / 100), 2);
        $netVat    = round($outputVat - $totalInputVat, 2);

        $turnoverCap = (float) $rules->small_co_turnover_cap;
        $assetCap    = (float) $rules->small_co_asset_cap;
        $isSmall     = ($turnover <= $turnoverCap) && ($fixedAssets <= $assetCap);

        $citOverride = isset($input['cit_override_pct']) && $input['cit_override_pct'] !== '' ? (float) $input['cit_override_pct'] : null;
        if ($citOverride !== null) {
            $citPct = min(100.0, max(0.0, $citOverride));
            $tier   = 'custom';
            $devPct = ($citPct > 0.0) ? (float) $rules->dev_levy_pct : 0.0;
        } elseif ($isSmall) {
            $citPct = 0.0;
            $devPct = 0.0;
            $tier   = 'nta_small_exempt';
        } else {
            $citPct = (float) $rules->cit_standard_pct;
            $devPct = (float) $rules->dev_levy_pct;
            $tier   = 'nta_standard_30';
        }

        // Threshold alerts for Small Company 0% vs 30% transition risk
        $alerts = [];
        if ($isSmall && $turnoverCap > 0 && ($turnover / $turnoverCap) >= 0.85) {
            $alerts[] = 'Approaching NTA Small Company Turnover Ceiling (' . round(($turnover / $turnoverCap) * 100, 1) . '% of threshold). Exceeding triggers 30% CIT + 4% Development Levy.';
        }
        if ($isSmall && $assetCap > 0 && ($fixedAssets / $assetCap) >= 0.85) {
            $alerts[] = 'Approaching NTA Small Company Fixed Asset Ceiling (' . round(($fixedAssets / $assetCap) * 100, 1) . '% of asset cap).';
        }
        if (!$isSmall) {
            $alerts[] = 'Exceeds NTA Small Company thresholds — subject to ' . $citPct . '% CIT + ' . $devPct . '% Unified Development Levy.';
        }

        $citPayable     = round($profit * ($citPct / 100), 2);
        $devLevyPayable = round($profit * ($devPct / 100), 2);
        $payePayable    = max(0.0, round((float) ($input['paye_payable'] ?? 0), 2));
        $whtDeducted    = max(0.0, round((float) ($input['wht_deducted'] ?? 0), 2));
        $whtCredits     = max(0.0, round((float) ($input['wht_credit_notes'] ?? 0), 2));
        $citAfterWht    = max(0.0, round($citPayable - $whtCredits, 2));
        $totalTax       = round(max(0.0, $netVat) + $citAfterWht + $devLevyPayable + $payePayable + $whtDeducted, 2);

        return [
            'tax_regime'              => 'NTA_2026',
            'turnover'                => $turnover,
            'assessable_profit'       => $profit,
            'fixed_assets_value'      => $fixedAssets,
            'company_tier'            => $tier,
            'cit_rate_pct'            => $citPct,
            'cit_payable'             => $citPayable,
            'cit_net_after_wht_credit'=> $citAfterWht,
            'wht_credits_applied'     => $whtCredits,
            'edt_payable'             => 0.00, // Superseded by 4% Development Levy under NTA 2026
            'dev_levy_pct'            => $devPct,
            'dev_levy_payable'        => $devLevyPayable,
            'output_vat'              => $outputVat,
            'input_vat'               => $totalInputVat,
            'net_vat_payable'         => $netVat,
            'paye_payable'            => $payePayable,
            'wht_net_payable'         => $whtDeducted,
            'total_tax_liability'     => $totalTax,
            'threshold_alerts'        => $alerts,
            'input_vat_recovery'      => [
                'goods'    => $inputVatGoods,
                'services' => $inputVatSvc,
                'capex'    => $inputVatCapex,
                'total'    => $totalInputVat,
            ],
        ];
    }

    /**
     * 2026 PAYE Calculator incorporating statutory Pension/NHF deductions,
     * Rent Relief (20% of annual rent capped at NGN 500,000), and NGN 800,000 exempt band.
     *
     * @param float $grossAnnual
     * @param float $annualRentPaid
     * @param float $pensionPct
     * @param float $nhfPct
     * @return array
     */
    public function computePaye2026($grossAnnual, $annualRentPaid = 0.0, $pensionPct = 8.0, $nhfPct = 2.5)
    {
        $gross      = max(0.0, (float) $grossAnnual);
        $pension    = round($gross * (max(0.0, (float) $pensionPct) / 100), 2);
        $nhf        = round($gross * (max(0.0, (float) $nhfPct) / 100), 2);
        $rentRelief = round(min(500000.0, max(0.0, (float) $annualRentPaid) * 0.20), 2);

        $chargeable = max(0.0, round($gross - $pension - $nhf - $rentRelief, 2));
        $rules      = $this->getRuleSet('NTA_2026');
        $remaining  = $chargeable;
        $taxAnnual  = 0.0;
        $breakdown  = [];

        foreach ($rules->paye_bands as $band) {
            if ($remaining <= 0.0) {
                break;
            }
            $cap   = $band['cap'] !== null ? (float) $band['cap'] : null;
            $slice = ($cap === null) ? $remaining : min($remaining, $cap);
            $rate  = (float) $band['rate'];
            $tax   = round($slice * ($rate / 100), 2);
            $taxAnnual = round($taxAnnual + $tax, 2);
            $breakdown[] = [
                'label'   => $band['label'] ?? "{$rate}%",
                'taxable' => $slice,
                'rate'    => $rate,
                'tax'     => $tax,
            ];
            $remaining = round($remaining - $slice, 2);
        }

        return [
            'gross_annual'      => $gross,
            'pension_deduction' => $pension,
            'nhf_deduction'     => $nhf,
            'rent_relief'       => $rentRelief,
            'chargeable_income' => $chargeable,
            'annual_paye'       => $taxAnnual,
            'monthly_paye'      => round($taxAnnual / 12, 2),
            'effective_rate_pct'=> $gross > 0 ? round(($taxAnnual / $gross) * 100, 2) : 0.0,
            'breakdown'         => $breakdown,
        ];
    }

    /**
     * Save or inspect Client TIN, TCC, VAT, CAC Annual Return & WHT Credit Note Vault documents.
     */
    public function addVaultDocument($accClientId, array $data, $filePath, $staffId = 0)
    {
        $accClientId = (int) $accClientId;
        if ($accClientId <= 0 || trim((string) $filePath) === '') {
            throw new \InvalidArgumentException('Client entity and document file are required.');
        }

        $expiryDate = !empty($data['expiry_date']) ? substr((string) $data['expiry_date'], 0, 10) : null;
        $status     = $this->classifyExpiryStatus($expiryDate);
        $p          = db_prefix();

        $this->db->insert($p . 'q4i_acc_tcc_vault', [
            'acc_client_id' => $accClientId,
            'doc_type'      => strtoupper(substr(trim((string) ($data['doc_type'] ?? 'TCC')), 0, 40)),
            'reference_no'  => substr(trim((string) ($data['reference_no'] ?? '')), 0, 100) ?: null,
            'tax_authority' => substr(trim((string) ($data['tax_authority'] ?? 'NRS')), 0, 80) ?: 'NRS',
            'issue_date'    => !empty($data['issue_date']) ? substr((string) $data['issue_date'], 0, 10) : null,
            'expiry_date'   => $expiryDate,
            'file_path'     => substr((string) $filePath, 0, 255),
            'status'        => $status,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $id  = (int) $this->db->insert_id();
        $row = $this->db->where('id', $id)->get($p . 'q4i_acc_tcc_vault')->row();
        $this->audit->record($accClientId, 'q4i_acc_tcc_vault', $id, 'upload_tcc_vault', null, $row, $staffId);
        return $row;
    }

    public function getVaultDocuments($accClientId = 0)
    {
        $p = db_prefix();
        $this->db->select('v.*, cl.entity_name, cl.tin_number');
        $this->db->from($p . 'q4i_acc_tcc_vault AS v');
        $this->db->join($p . 'q4i_acc_clients AS cl', 'cl.id = v.acc_client_id', 'left');
        if ((int) $accClientId > 0) {
            $this->db->where('v.acc_client_id', (int) $accClientId);
        }
        $rows = $this->db->order_by('v.expiry_date', 'ASC')->order_by('v.id', 'DESC')->get()->result();
        foreach ($rows as $r) {
            $r->live_status = $this->classifyExpiryStatus($r->expiry_date);
        }
        return $rows;
    }

    public function scanExpiringVaultDocs($alertDays = 30)
    {
        $p   = db_prefix();
        $cut = date('Y-m-d', strtotime('+' . max(1, (int) $alertDays) . ' days'));
        $rows = $this->db->where('expiry_date IS NOT NULL', null)
            ->where('expiry_date <=', $cut)
            ->where('alert_sent_at IS NULL', null)
            ->get($p . 'q4i_acc_tcc_vault')
            ->result();

        $flagged = 0;
        $now     = date('Y-m-d H:i:s');
        foreach ($rows as $r) {
            $live = $this->classifyExpiryStatus($r->expiry_date, null, $alertDays);
            $this->db->where('id', (int) $r->id)->update($p . 'q4i_acc_tcc_vault', [
                'status'        => $live,
                'alert_sent_at' => $now,
            ]);
            $flagged++;
        }
        return $flagged;
    }

    public function classifyExpiryStatus($expiryDate, $referenceDate = null, $soonDays = 30)
    {
        if (empty($expiryDate)) {
            return 'valid';
        }
        $refTs = $referenceDate ? strtotime($referenceDate . ' 00:00:00') : strtotime(date('Y-m-d') . ' 00:00:00');
        $expTs = strtotime(substr((string) $expiryDate, 0, 10) . ' 00:00:00');
        if ($expTs === false) {
            return 'valid';
        }
        $days = (int) floor(($expTs - $refTs) / 86400);
        if ($days < 0) {
            return 'expired';
        }
        if ($days <= $soonDays) {
            return 'expiring_soon';
        }
        return 'valid';
    }
}
