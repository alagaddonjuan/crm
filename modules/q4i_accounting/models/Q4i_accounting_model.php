<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_accounting_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_accounting/q4i_accounting');
        q4i_accounting_ensure_schema($this);
    }

    /* =========================================================================
     * CLIENT ENTITIES, TIN / CAC REGISTRY & PORTAL
     * ====================================================================== */

    public function get_acc_clients($search = '')
    {
        $t = db_prefix() . 'q4i_acc_clients';
        if ($search !== '') {
            $s = $this->db->escape_like_str($search);
            $this->db->where("(entity_name LIKE '%{$s}%' OR tin_number LIKE '%{$s}%' OR entity_code LIKE '%{$s}%')");
        }
        return $this->db->order_by('entity_name', 'ASC')->limit(200)->get($t)->result();
    }

    public function save_acc_client($data)
    {
        $p    = db_prefix();
        $name = trim((string) ($data['entity_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Client entity / company name is required.');
        }

        $row = [
            'entity_name'          => $name,
            'tin_number'           => strtoupper(trim((string) ($data['tin_number'] ?? ''))),
            'rc_number'            => strtoupper(trim((string) ($data['rc_number'] ?? ''))),
            'tax_office'           => trim((string) ($data['tax_office'] ?? 'FIRS / State IRS')),
            'turnover_tier'        => trim((string) ($data['turnover_tier'] ?? 'medium')),
            'fiscal_year_end'      => trim((string) ($data['fiscal_year_end'] ?? '12-31')),
            'contact_name'         => trim((string) ($data['contact_name'] ?? '')),
            'phone'                => trim((string) ($data['phone'] ?? '')),
            'email'                => trim((string) ($data['email'] ?? '')),
            'monthly_retainer_fee' => max(0.0, (float) ($data['monthly_retainer_fee'] ?? 100000)),
        ];

        if (!empty($data['id'])) {
            $id = (int) $data['id'];
            $this->db->where('id', $id)->update($p . 'q4i_acc_clients', $row);
            return $this->db->where('id', $id)->get($p . 'q4i_acc_clients')->row();
        }

        $row['entity_code']  = 'ENT-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $row['portal_token'] = bin2hex(random_bytes(8));
        $row['created_at']   = date('Y-m-d H:i:s');
        $this->db->insert($p . 'q4i_acc_clients', $row);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_acc_clients')->row();
    }

    public function get_client_portal_data($accClientId)
    {
        $p  = db_prefix();
        $cl = $this->db->where('id', (int) $accClientId)->get($p . 'q4i_acc_clients')->row();
        if (!$cl) {
            return null;
        }

        $this->db->select('f.*, inv.hash AS invoice_hash');
        $this->db->from($p . 'q4i_acc_filings AS f');
        $this->db->join($p . 'invoices AS inv', 'inv.id = f.perfex_invoice_id', 'left');
        $this->db->where('f.acc_client_id', (int) $cl->id);
        $cl->filings = $this->db->order_by('f.due_date', 'ASC')->get()->result();
        foreach ($cl->filings as $f) {
            $alert            = q4i_accounting_compute_filing_alert($f->due_date, $f->status);
            $f->alert_bucket  = $alert['bucket'];
            $f->days_remaining= $alert['days_remaining'];
        }

        $this->db->select('e.*, inv.hash AS invoice_hash');
        $this->db->from($p . 'q4i_acc_engagements AS e');
        $this->db->join($p . 'invoices AS inv', 'inv.id = e.perfex_invoice_id', 'left');
        $this->db->where('e.acc_client_id', (int) $cl->id);
        $cl->engagements = $this->db->order_by('e.id', 'DESC')->get()->result();

        $cl->workpapers = $this->db->where('acc_client_id', (int) $cl->id)->order_by('id', 'ASC')->get($p . 'q4i_acc_workpapers')->result();
        foreach ($cl->workpapers as $wp) {
            $wp->uploaded_file_url = !empty($wp->uploaded_file) ? q4i_accounting_upload_url($wp->uploaded_file, 'pbc') : '';
        }

        $cl->computations = $this->db->where('acc_client_id', (int) $cl->id)->order_by('id', 'DESC')->limit(10)->get($p . 'q4i_acc_tax_computations')->result();
        $cl->tcc_vault    = $this->tax_engine()->getVaultDocuments((int) $cl->id);
        $cl->portal_checklists = $this->get_portal_notes((int) $cl->id, 'checklist_item');
        $cl->portal_threads    = $this->get_portal_notes((int) $cl->id, 'clarification');

        return $cl;
    }

    public function get_client_by_portal_token($token)
    {
        $row = $this->db->select('id')->where('portal_token', trim((string) $token))->get(db_prefix() . 'q4i_acc_clients')->row();
        if (!$row) {
            return null;
        }
        return $this->get_client_portal_data((int) $row->id);
    }

    /* =========================================================================
     * STATUTORY TAX & CAC COMPLIANCE RADAR
     * ====================================================================== */

    public function get_filings($status = '')
    {
        $p = db_prefix();
        $this->db->select('f.*, cl.entity_name, cl.tin_number, cl.portal_token');
        $this->db->from($p . 'q4i_acc_filings AS f');
        $this->db->join($p . 'q4i_acc_clients AS cl', 'cl.id = f.acc_client_id', 'left');
        if ($status !== '') {
            $this->db->where('f.status', $status);
        }
        $rows = $this->db->order_by('f.due_date', 'ASC')->order_by('f.id', 'DESC')->limit(200)->get()->result();
        foreach ($rows as $row) {
            $alert               = q4i_accounting_compute_filing_alert($row->due_date, $row->status);
            $row->alert_bucket   = $alert['bucket'];
            $row->days_remaining = $alert['days_remaining'];
        }
        return $rows;
    }

    public function add_filing($data)
    {
        $accClientId = (int) ($data['acc_client_id'] ?? 0);
        $taxType     = trim((string) ($data['tax_type'] ?? 'FIRS VAT'));
        $period      = trim((string) ($data['period_label'] ?? date('M Y')));
        if ($accClientId <= 0 || $taxType === '') {
            throw new \InvalidArgumentException('Client entity and tax/compliance type are required.');
        }

        $code = 'TAX-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert(db_prefix() . 'q4i_acc_filings', [
            'filing_code'         => $code,
            'acc_client_id'       => $accClientId,
            'tax_type'            => $taxType,
            'period_label'        => $period,
            'due_date'            => !empty($data['due_date']) ? $data['due_date'] : date('Y-m-21'),
            'assessed_tax_amount' => max(0.0, (float) ($data['assessed_tax_amount'] ?? 0)),
            'service_fee'         => max(0.0, (float) ($data['service_fee'] ?? 0)),
            'status'              => 'pending',
            'payment_status'      => 'unbilled',
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_acc_filings')->row();
    }

    public function mark_filing_submitted($filingId, $receiptRef)
    {
        $this->db->where('id', (int) $filingId)->update(db_prefix() . 'q4i_acc_filings', [
            'status'            => 'filed',
            'receipt_reference' => trim((string) $receiptRef),
            'filed_at'          => date('Y-m-d H:i:s'),
        ]);
        return $this->db->where('id', (int) $filingId)->get(db_prefix() . 'q4i_acc_filings')->row();
    }

    public function bill_filing_service($filingId)
    {
        $p = db_prefix();
        $f = $this->db->where('id', (int) $filingId)->get($p . 'q4i_acc_filings')->row();
        if (!$f) {
            throw new \RuntimeException('Filing entry not found.');
        }
        if ((int) $f->perfex_invoice_id > 0) {
            return (int) $f->perfex_invoice_id;
        }
        if ((float) $f->service_fee <= 0) {
            throw new \RuntimeException('Filing service fee must exceed zero to generate an invoice.');
        }
        $crmClientId = $this->resolve_acc_crm_client((int) $f->acc_client_id);
        $invId       = $this->create_perfex_invoice(
            $crmClientId,
            (float) $f->service_fee,
            $f->tax_type . ' Filing Fee (' . $f->period_label . ')',
            'Statutory Compliance #' . $f->filing_code . ' | Assessed Tax: ' . q4i_accounting_money($f->assessed_tax_amount)
        );
        if ($invId > 0) {
            $this->db->where('id', (int) $f->id)->update($p . 'q4i_acc_filings', [
                'perfex_invoice_id' => $invId,
                'payment_status'    => 'invoiced',
            ]);
        }
        return (int) $invId;
    }

    /* =========================================================================
     * TAX COMPUTATION WORKSHEETS (VAT / CIT / EDT)
     * ====================================================================== */

    public function get_computations()
    {
        $p = db_prefix();
        $this->db->select('tc.*, cl.entity_name, cl.tin_number');
        $this->db->from($p . 'q4i_acc_tax_computations AS tc');
        $this->db->join($p . 'q4i_acc_clients AS cl', 'cl.id = tc.acc_client_id', 'left');
        return $this->db->order_by('tc.id', 'DESC')->limit(100)->get()->result();
    }

    public function save_tax_computation($data)
    {
        $accClientId = (int) ($data['acc_client_id'] ?? 0);
        if ($accClientId <= 0) {
            throw new \InvalidArgumentException('Client entity is required for tax worksheet.');
        }

        $regime = trim((string) ($data['tax_regime'] ?? 'NTA_2026')) ?: 'NTA_2026';
        $p      = db_prefix();

        if ($regime === 'FINANCE_ACT_LEGACY') {
            $calc = q4i_accounting_compute_vat_cit(
                (float) ($data['turnover'] ?? 0),
                (float) ($data['assessable_profit'] ?? 0),
                (float) ($data['vatable_sales'] ?? 0),
                (float) ($data['input_vat'] ?? 0),
                isset($data['vat_rate']) && $data['vat_rate'] !== '' ? (float) $data['vat_rate'] : 7.5,
                $data['cit_override_pct'] ?? null,
                isset($data['edt_rate']) && $data['edt_rate'] !== '' ? (float) $data['edt_rate'] : 3.0
            );
            $fixedAssets = (float) ($data['fixed_assets_value'] ?? 0);
            $devLevy     = 0.0;
            $payePay     = 0.0;
            $whtPay      = 0.0;
            $recJson     = null;
        } else {
            $calc        = $this->tax_engine()->computeNta2026($data);
            $fixedAssets = $calc['fixed_assets_value'];
            $devLevy     = $calc['dev_levy_payable'];
            $payePay     = $calc['paye_payable'];
            $whtPay      = $calc['wht_net_payable'];
            $recJson     = json_encode($calc['input_vat_recovery']);
        }

        $code = 'WKS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert($p . 'q4i_acc_tax_computations', [
            'worksheet_code'          => $code,
            'acc_client_id'           => $accClientId,
            'period_label'            => trim((string) ($data['period_label'] ?? 'FY ' . date('Y'))),
            'tax_regime'              => $regime,
            'turnover'                => $calc['turnover'],
            'assessable_profit'       => $calc['assessable_profit'],
            'fixed_assets_value'      => $fixedAssets,
            'company_tier'            => $calc['company_tier'],
            'cit_rate_pct'            => $calc['cit_rate_pct'],
            'cit_payable'             => $calc['cit_payable'],
            'edt_payable'             => $calc['edt_payable'],
            'dev_levy_payable'        => $devLevy,
            'paye_payable'            => $payePay,
            'wht_net_payable'         => $whtPay,
            'input_vat_recovery_json' => $recJson,
            'output_vat'              => $calc['output_vat'],
            'input_vat'               => $calc['input_vat'],
            'net_vat_payable'         => $calc['net_vat_payable'],
            'total_tax_liability'     => $calc['total_tax_liability'],
            'notes'                   => trim((string) ($data['notes'] ?? '')),
            'created_at'              => date('Y-m-d H:i:s'),
        ]);

        $id  = (int) $this->db->insert_id();
        $row = $this->db->where('id', $id)->get($p . 'q4i_acc_tax_computations')->row();
        $this->audit()->record($accClientId, 'q4i_acc_tax_computations', $id, 'save_tax_' . $regime, null, $row);
        return $row;
    }

    /* =========================================================================
     * AUDIT ENGAGEMENTS, CLIENT PBC UPLOADS & PARTNER MAKER-CHECKER SIGN-OFF
     * ====================================================================== */

    public function get_engagements()
    {
        $p = db_prefix();
        $this->db->select('e.*, cl.entity_name, cl.portal_token');
        $this->db->from($p . 'q4i_acc_engagements AS e');
        $this->db->join($p . 'q4i_acc_clients AS cl', 'cl.id = e.acc_client_id', 'left');
        return $this->db->order_by('e.id', 'DESC')->limit(150)->get()->result();
    }

    public function create_engagement($data)
    {
        $p           = db_prefix();
        $accClientId = (int) ($data['acc_client_id'] ?? 0);
        $title       = trim((string) ($data['title'] ?? ''));
        if ($accClientId <= 0 || $title === '') {
            throw new \InvalidArgumentException('Client entity and Engagement title are required.');
        }

        $code = 'ENG-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $fee  = max(0.0, (float) ($data['fee_amount'] ?? 0));

        $this->db->insert($p . 'q4i_acc_engagements', [
            'engagement_code' => $code,
            'acc_client_id'   => $accClientId,
            'title'           => $title,
            'engagement_type' => trim((string) ($data['engagement_type'] ?? 'Statutory Audit')),
            'fiscal_year'     => trim((string) ($data['fiscal_year'] ?? date('Y'))),
            'lead_partner'    => trim((string) ($data['lead_partner'] ?? 'Engagement Partner')),
            'fee_amount'      => $fee,
            'paid_amount'     => 0.00,
            'payment_status'  => $fee <= 0 ? 'paid' : 'unpaid',
            'status'          => 'in_progress',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $engId = (int) $this->db->insert_id();

        if ($fee > 0) {
            $crmClientId = $this->resolve_acc_crm_client($accClientId);
            $invId       = $this->create_perfex_invoice($crmClientId, $fee, $title . ' (#' . $code . ')', trim((string) ($data['engagement_type'] ?? 'Audit')) . ' Fee');
            if ($invId > 0) {
                $this->db->where('id', $engId)->update($p . 'q4i_acc_engagements', ['perfex_invoice_id' => $invId]);
            }
        }

        return $this->get_engagement_detail($engId);
    }

    public function get_engagement_detail($engId)
    {
        $p = db_prefix();
        $this->db->select('e.*, cl.entity_name, cl.tin_number, cl.portal_token, inv.hash AS invoice_hash');
        $this->db->from($p . 'q4i_acc_engagements AS e');
        $this->db->join($p . 'q4i_acc_clients AS cl', 'cl.id = e.acc_client_id', 'left');
        $this->db->join($p . 'invoices AS inv', 'inv.id = e.perfex_invoice_id', 'left');
        $this->db->where('e.id', (int) $engId);
        $eng = $this->db->get()->row();
        if (!$eng) {
            return null;
        }

        $eng->workpapers = $this->db->where('engagement_id', (int) $eng->id)->order_by('id', 'ASC')->get($p . 'q4i_acc_workpapers')->result();
        foreach ($eng->workpapers as $wp) {
            $wp->uploaded_file_url = !empty($wp->uploaded_file) ? q4i_accounting_upload_url($wp->uploaded_file, 'pbc') : '';
        }
        return $eng;
    }

    public function add_workpaper($data)
    {
        $p     = db_prefix();
        $engId = (int) ($data['engagement_id'] ?? 0);
        $eng   = $this->db->where('id', $engId)->get($p . 'q4i_acc_engagements')->row();
        if (!$eng) {
            throw new \RuntimeException('Audit engagement not found.');
        }

        $this->db->insert($p . 'q4i_acc_workpapers', [
            'engagement_id'     => $engId,
            'acc_client_id'     => (int) $eng->acc_client_id,
            'ref_code'          => strtoupper(trim((string) ($data['ref_code'] ?? 'WP-100'))),
            'title'             => trim((string) ($data['title'] ?? '')),
            'pbc_request_notes' => trim((string) ($data['pbc_request_notes'] ?? '')),
            'review_stage'      => 'pbc_pending',
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function submit_pbc_file($wpId, $fileName)
    {
        $this->db->where('id', (int) $wpId)->update(db_prefix() . 'q4i_acc_workpapers', [
            'uploaded_file' => $fileName,
            'uploaded_at'   => date('Y-m-d H:i:s'),
            'review_stage'  => 'client_submitted',
        ]);
        return $this->db->where('id', (int) $wpId)->get(db_prefix() . 'q4i_acc_workpapers')->row();
    }

    public function advance_workpaper_review($wpId, $stage, $reviewerName = 'Audit Staff')
    {
        $p  = db_prefix();
        $wp = $this->db->where('id', (int) $wpId)->get($p . 'q4i_acc_workpapers')->row();
        if (!$wp) {
            throw new \RuntimeException('Audit workpaper not found.');
        }

        $allowed = ['prepared', 'partner_signed'];
        if (!in_array($stage, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid review stage.');
        }

        if ($stage === 'prepared') {
            $this->db->where('id', (int) $wp->id)->update($p . 'q4i_acc_workpapers', [
                'review_stage' => 'prepared',
                'prepared_by'  => trim((string) $reviewerName),
            ]);
        } elseif ($stage === 'partner_signed') {
            if ($wp->review_stage === 'pbc_pending') {
                throw new \RuntimeException('Partner cannot sign off workpaper before client PBC submission or audit preparation.');
            }
            if ($wp->review_stage === 'partner_signed') {
                return $wp; // idempotent lock
            }
            $this->db->where('id', (int) $wp->id)->update($p . 'q4i_acc_workpapers', [
                'review_stage'      => 'partner_signed',
                'partner_signed_by' => trim((string) $reviewerName) ?: 'Engagement Partner',
                'partner_signed_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->db->where('id', (int) $wp->id)->get($p . 'q4i_acc_workpapers')->row();
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment = null)
    {
        $p     = db_prefix();
        $invId = (int) $invoiceId;
        $amt   = $payment && isset($payment->amount) ? (float) $payment->amount : 0.0;

        $f = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_acc_filings')->row();
        if ($f) {
            $this->db->where('id', (int) $f->id)->update($p . 'q4i_acc_filings', ['payment_status' => 'paid']);
        }

        $eng = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_acc_engagements')->row();
        if ($eng) {
            $newPaid = round((float) $eng->paid_amount + ($amt > 0 ? $amt : (float) $eng->fee_amount), 2);
            $this->db->where('id', (int) $eng->id)->update($p . 'q4i_acc_engagements', [
                'paid_amount'    => $newPaid,
                'payment_status' => $newPaid >= ((float) $eng->fee_amount - 0.01) ? 'paid' : 'partial',
            ]);
        }
    }

    /* =========================================================================
     * INTERNAL PERFEX INVOICE & CLIENT RESOLUTION
     * ====================================================================== */

    protected function create_perfex_invoice($crmClientId, $total, $title, $longDesc = '')
    {
        $this->load->model('invoices_model');
        $this->load->model('payment_modes_model');

        $activeModes = array_column($this->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }

        $currency   = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId = $currency ? (int) $currency->id : 1;
        $nextNumber = (int) (get_option('next_invoice_number') ?: 1);

        return (int) $this->invoices_model->add([
            'clientid'              => (int) $crmClientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d', strtotime('+7 days')),
            'currency'              => $currencyId,
            'subtotal'              => round((float) $total, 2),
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => round((float) $total, 2),
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'            => 1,
                'description'      => $title,
                'long_description' => $longDesc,
                'qty'              => 1,
                'unit'             => 'Engagement',
                'rate'             => round((float) $total, 2),
                'taxname'          => [],
            ]],
        ]);
    }

    protected function resolve_acc_crm_client($accClientId)
    {
        $p  = db_prefix();
        $cl = $this->db->where('id', (int) $accClientId)->get($p . 'q4i_acc_clients')->row();
        if (!$cl) {
            return 0;
        }
        if ((int) $cl->clientid > 0) {
            return (int) $cl->clientid;
        }

        $this->db->insert($p . 'clients', [
            'company'     => $cl->entity_name . ($cl->tin_number ? ' (TIN: ' . $cl->tin_number . ')' : ''),
            'phonenumber' => $cl->phone,
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $crmClientId = (int) $this->db->insert_id();
        if ($crmClientId > 0) {
            $this->db->where('id', (int) $cl->id)->update($p . 'q4i_acc_clients', ['clientid' => $crmClientId]);
        }
        return $crmClientId;
    }

    /* =========================================================================
     * V2 SERVICES: LEDGER, CAMA GOVERNANCE, AUDIT LOG & AI WALLET
     * ====================================================================== */

    /**
     * @return \LedgerService
     */
    public function ledger()
    {
        require_once dirname(__DIR__) . '/services/LedgerService.php';
        return new LedgerService($this->db);
    }

    /**
     * @return \AuditLogService
     */
    public function audit()
    {
        require_once dirname(__DIR__) . '/services/AuditLogService.php';
        return new AuditLogService($this->db);
    }

    /**
     * @return \AiWalletService
     */
    public function ai_wallet()
    {
        require_once dirname(__DIR__) . '/services/AiWalletService.php';
        return new AiWalletService($this);
    }

    /**
     * @return \ExcelIngestionService
     */
    public function excel()
    {
        require_once dirname(__DIR__) . '/services/ExcelIngestionService.php';
        return new ExcelIngestionService($this->db);
    }

    /**
     * @return \OcrPipelineService
     */
    public function ocr()
    {
        require_once dirname(__DIR__) . '/services/OcrPipelineService.php';
        return new OcrPipelineService($this);
    }

    /**
     * @return \ReconciliationService
     */
    public function reconcile()
    {
        require_once dirname(__DIR__) . '/services/ReconciliationService.php';
        return new ReconciliationService($this->db);
    }

    /**
     * @return \NtaTaxEngine
     */
    public function tax_engine()
    {
        require_once dirname(__DIR__) . '/services/NtaTaxEngine.php';
        return new NtaTaxEngine($this->db);
    }

    /**
     * @return \AdvisoryModelerService
     */
    public function advisory()
    {
        require_once dirname(__DIR__) . '/services/AdvisoryModelerService.php';
        return new AdvisoryModelerService($this->db);
    }

    /**
     * @return \AuditBinderExporter
     */
    public function exporter()
    {
        require_once dirname(__DIR__) . '/services/AuditBinderExporter.php';
        return new AuditBinderExporter($this->db);
    }

    public function get_portal_notes($accClientId, $itemType = '')
    {
        $p = db_prefix();
        $this->db->select('pn.*, bt.txn_date AS bank_txn_date, bt.narration AS bank_narration, bt.money_in AS bank_in, bt.money_out AS bank_out');
        $this->db->from($p . 'q4i_acc_portal_notes AS pn');
        $this->db->join($p . 'q4i_acc_bank_txns AS bt', 'bt.id = pn.linked_bank_txn_id', 'left');
        $this->db->where('pn.acc_client_id', (int) $accClientId);
        if ($itemType !== '') {
            $this->db->where('pn.item_type', $itemType);
        }
        return $this->db->order_by('pn.is_resolved', 'ASC')->order_by('pn.id', 'DESC')->limit(100)->get()->result();
    }

    public function add_portal_note(array $data)
    {
        $p           = db_prefix();
        $accClientId = (int) ($data['acc_client_id'] ?? 0);
        $msg         = trim((string) ($data['message'] ?? ''));
        if ($accClientId <= 0 || $msg === '') {
            throw new \InvalidArgumentException('Client entity and message are required.');
        }
        $this->db->insert($p . 'q4i_acc_portal_notes', [
            'acc_client_id'      => $accClientId,
            'period_label'       => substr(trim((string) ($data['period_label'] ?? date('M Y'))), 0, 30),
            'item_type'          => in_array(($data['item_type'] ?? ''), ['checklist_item', 'clarification'], true) ? $data['item_type'] : 'clarification',
            'title'              => substr(trim((string) ($data['title'] ?? '')), 0, 180) ?: null,
            'linked_bank_txn_id' => (int) ($data['linked_bank_txn_id'] ?? 0),
            'linked_ocr_doc_id'  => (int) ($data['linked_ocr_doc_id'] ?? 0),
            'author_type'        => ($data['author_type'] ?? 'staff') === 'client' ? 'client' : 'staff',
            'author_name'        => substr(trim((string) ($data['author_name'] ?? 'Practice Team')), 0, 140),
            'message'            => $msg,
            'attachment_file'    => trim((string) ($data['attachment_file'] ?? '')) ?: null,
            'is_resolved'        => 0,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_acc_portal_notes')->row();
    }

    public function resolve_portal_note($noteId)
    {
        $this->db->where('id', (int) $noteId)->update(db_prefix() . 'q4i_acc_portal_notes', ['is_resolved' => 1]);
    }

    public function get_cama_tasks($accClientId = 0, $status = '')
    {
        $p = db_prefix();
        $this->db->select('t.*, cl.entity_name, cl.rc_number, cl.entity_code');
        $this->db->from($p . 'q4i_acc_cama_tasks AS t');
        $this->db->join($p . 'q4i_acc_clients AS cl', 'cl.id = t.acc_client_id', 'left');
        if ((int) $accClientId > 0) {
            $this->db->where('t.acc_client_id', (int) $accClientId);
        }
        if ($status !== '') {
            $this->db->where('t.status', $status);
        }
        return $this->db->order_by('t.due_date', 'ASC')->limit(200)->get()->result();
    }

    public function save_cama_task(array $data)
    {
        $p           = db_prefix();
        $accClientId = (int) ($data['acc_client_id'] ?? 0);
        $obType      = trim((string) ($data['obligation_type'] ?? 'CAMA Annual Return'));
        $period      = trim((string) ($data['period_label'] ?? date('Y')));
        $dueDate     = substr((string) ($data['due_date'] ?? date('Y-m-d')), 0, 10);

        if ($accClientId <= 0 || $obType === '' || $period === '') {
            throw new \InvalidArgumentException('Client entity, obligation type, and period are required.');
        }

        $row = [
            'acc_client_id'     => $accClientId,
            'obligation_type'   => substr($obType, 0, 60),
            'period_label'      => substr($period, 0, 40),
            'due_date'          => $dueDate,
            'assigned_staff_id' => (int) ($data['assigned_staff_id'] ?? (function_exists('get_staff_user_id') ? get_staff_user_id() : 0)),
            'reviewer_staff_id' => (int) ($data['reviewer_staff_id'] ?? 0),
            'partner_staff_id'  => (int) ($data['partner_staff_id'] ?? 0),
            'status'            => 'not_started',
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        $this->db->insert($p . 'q4i_acc_cama_tasks', $row);
        $id = (int) $this->db->insert_id();
        $created = $this->db->where('id', $id)->get($p . 'q4i_acc_cama_tasks')->row();
        $this->audit()->record($accClientId, 'q4i_acc_cama_tasks', $id, 'create_cama_task', null, $created);
        return $created;
    }

    public function advance_cama_task($taskId, $newStatus, $staffId = 0)
    {
        $allowed = ['not_started', 'making', 'checking', 'partner_approved', 'filed'];
        if (!in_array($newStatus, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid governance status.');
        }
        $p    = db_prefix();
        $task = $this->db->where('id', (int) $taskId)->get($p . 'q4i_acc_cama_tasks')->row();
        if (!$task) {
            throw new \RuntimeException('Governance task not found.');
        }
        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }
        $update = ['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')];
        if ($newStatus === 'checking') {
            $update['reviewer_staff_id'] = $staffId;
        } elseif ($newStatus === 'partner_approved' || $newStatus === 'filed') {
            $update['partner_staff_id'] = $staffId;
        }
        $this->db->where('id', (int) $task->id)->update($p . 'q4i_acc_cama_tasks', $update);
        $after = $this->db->where('id', (int) $task->id)->get($p . 'q4i_acc_cama_tasks')->row();
        $this->audit()->record((int) $task->acc_client_id, 'q4i_acc_cama_tasks', (int) $task->id, 'cama_' . $newStatus, $task, $after, $staffId);
        return $after;
    }
}
